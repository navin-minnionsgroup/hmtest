<?php

namespace Tests\Feature\Phase4;

use App\Models\User;
use App\Modules\Billing\Models\FinancialTransaction;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Services\CashierShiftService;
use App\Modules\Billing\Services\FolioService;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Core\TenantContext;
use App\Modules\Integrations\Payments\PaymentGateway;
use App\Modules\Rates\Models\TaxRule;
use App\Modules\Reservations\Services\ReservationService;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Database\Seeders\Phase3Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private RoomType $type;

    private int $propertyId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(Phase1Seeder::class);
        $this->seed(Phase2Seeder::class);
        $this->seed(Phase3Seeder::class);
        $this->owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
        $this->actingAs($this->owner);
        $this->type = RoomType::withoutGlobalScopes()->where('code', 'DLX')->firstOrFail();
        $this->propertyId = $this->type->property_id;
        TenantContext::set($this->owner->tenant_id, $this->propertyId);

        TaxRule::withoutGlobalScopes()->create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->propertyId,
            'name' => 'GST 12%', 'tax_type' => 'gst', 'rate_percent' => 12,
            'sac_code' => '996311', 'applies_to' => 'room', 'effective_from' => '2020-01-01', 'is_active' => true,
        ]);
        TaxRule::withoutGlobalScopes()->create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->propertyId,
            'name' => 'GST Restaurant 5%', 'tax_type' => 'gst', 'rate_percent' => 5,
            'sac_code' => '996331', 'applies_to' => 'restaurant', 'effective_from' => '2020-01-01', 'is_active' => true,
        ]);
    }

    private function bookFolio(array $overrides = [])
    {
        $reservation = app(ReservationService::class)->create(array_merge([
            'first_name' => 'Asha', 'mobile' => '9812345678', 'state' => 'Rajasthan',
            'room_type_id' => $this->type->id,
            'arrival_date' => '2026-05-10', 'departure_date' => '2026-05-12',
            'adults' => 2, 'children' => 0, 'rooms_count' => 1,
            'source' => 'walk_in', 'booking_status' => 'confirmed',
        ], $overrides), $this->owner->tenant_id, $this->propertyId, $this->owner->id);

        return [$reservation, $reservation->folio];
    }

    public function test_room_charge_includes_gst_and_ledger_entry(): void
    {
        [, $folio] = $this->bookFolio();
        // 2 nights × ₹3500 = ₹7000 taxable + 12% GST ₹840 = ₹7840.
        $this->assertEqualsWithDelta(7840.00, (float) $folio->fresh()->balance_amount, 0.01);
        $this->assertDatabaseHas('financial_transactions', ['folio_id' => $folio->id, 'transaction_type' => 'charge', 'amount' => 7840]);
    }

    public function test_manual_charge_computes_intrastate_cgst_sgst(): void
    {
        [, $folio] = $this->bookFolio();
        $item = app(FolioService::class)->addCharge($folio, 'laundry', 'Laundry', 2, 500, 'room', $this->owner->id);
        $this->assertEqualsWithDelta(1120.00, (float) $item->amount, 0.01);
        $this->assertEqualsWithDelta(120.00, (float) $item->tax_amount, 0.01);

        $invoice = app(InvoiceService::class)->generateFromFolio($folio, $this->owner->id);
        $laundryLine = $invoice->items->firstWhere('description', 'Laundry');
        $this->assertEqualsWithDelta(60.00, (float) $laundryLine->cgst_amount, 0.01);
        $this->assertEqualsWithDelta(60.00, (float) $laundryLine->sgst_amount, 0.01);
        $this->assertEqualsWithDelta(0.00, (float) $laundryLine->igst_amount, 0.01);
    }

    public function test_ledger_is_immutable(): void
    {
        [, $folio] = $this->bookFolio();
        $entry = FinancialTransaction::withoutGlobalScopes()->where('folio_id', $folio->id)->firstOrFail();

        try {
            $entry->update(['amount' => 1]);
            $this->fail('Expected immutability exception on update.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }
        try {
            $entry->delete();
            $this->fail('Expected immutability exception on delete.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }
    }

    public function test_payment_and_refund_flow(): void
    {
        [, $folio] = $this->bookFolio();
        $payments = app(PaymentService::class);

        $payment = $payments->record($folio, 4000, 'upi', 'UPI-123', $this->owner->id);
        $this->assertEqualsWithDelta(3840.00, (float) $folio->fresh()->balance_amount, 0.01);

        // Overpayment rejected.
        try {
            $payments->record($folio, 99999, 'cash', null, $this->owner->id);
            $this->fail('Expected overpayment validation.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }

        $refund = $payments->refund($payment, 1000, 'upi', 'Guest cancelled extra night', $this->owner->id, $this->owner->id);
        $this->assertSame('completed', $refund->status);
        $this->assertEqualsWithDelta(4840.00, (float) $folio->fresh()->balance_amount, 0.01);
        $this->assertDatabaseHas('financial_transactions', ['folio_id' => $folio->id, 'transaction_type' => 'refund', 'refund_id' => $refund->id]);

        // Over-refund rejected.
        try {
            $payments->refund($payment, 99999, 'upi', 'x', $this->owner->id, $this->owner->id);
            $this->fail('Expected over-refund validation.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('amount', $e->errors());
        }
    }

    public function test_invoice_generation_numbering_and_duplicate_guard(): void
    {
        [, $folio] = $this->bookFolio();
        app(PaymentService::class)->record($folio, 7840, 'cash', 'CASH-1', $this->owner->id);

        $invoice = app(InvoiceService::class)->generateFromFolio($folio, $this->owner->id);
        $this->assertMatchesRegularExpression('#^SUN/\d{4}-\d{2}/0001$#', $invoice->invoice_number);
        $this->assertEqualsWithDelta(7000.00, (float) $invoice->taxable_amount, 0.01);
        $this->assertEqualsWithDelta(840.00, (float) $invoice->total_tax, 0.01);
        $this->assertEqualsWithDelta(7840.00, (float) $invoice->grand_total, 0.01);
        $this->assertSame('paid', $invoice->status);

        try {
            app(InvoiceService::class)->generateFromFolio($folio, $this->owner->id);
            $this->fail('Expected duplicate invoice validation.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('invoice', $e->errors());
        }
    }

    public function test_interstate_invoice_uses_igst(): void
    {
        [, $folio] = $this->bookFolio(['first_name' => 'GujaratGuest', 'mobile' => '9898989898', 'state' => 'Gujarat']);
        $invoice = app(InvoiceService::class)->generateFromFolio($folio, $this->owner->id);
        $this->assertEqualsWithDelta(840.00, (float) $invoice->igst_amount, 0.01);
        $this->assertEqualsWithDelta(0.00, (float) $invoice->cgst_amount, 0.01);
    }

    public function test_credit_and_debit_notes_adjust_folio(): void
    {
        [, $folio] = $this->bookFolio();
        $invoices = app(InvoiceService::class);
        $invoice = $invoices->generateFromFolio($folio, $this->owner->id);
        $balanceBefore = (float) $folio->fresh()->balance_amount;

        $credit = $invoices->creditNote($invoice, 1000, 'Goodwill adjustment', $this->owner->id);
        $this->assertSame('credit_note', $credit->invoice_type);
        $this->assertEqualsWithDelta(-1120.00, (float) $credit->grand_total, 0.01);
        $this->assertEqualsWithDelta($balanceBefore - 1120.00, (float) $folio->fresh()->balance_amount, 0.01);

        $debit = $invoices->debitNote($invoice, 500, 'Minibar oversight', $this->owner->id);
        $this->assertEqualsWithDelta(560.00, (float) $debit->grand_total, 0.01);
        $this->assertEqualsWithDelta($balanceBefore - 560.00, (float) $folio->fresh()->balance_amount, 0.01);
    }

    public function test_advance_receipt(): void
    {
        [, $folio] = $this->bookFolio();
        $payment = app(PaymentService::class)->record($folio, 2000, 'upi', 'ADV-1', $this->owner->id);
        $receipt = app(InvoiceService::class)->advanceReceipt($payment, $this->owner->id);
        $this->assertSame('advance_receipt', $receipt->invoice_type);
        $this->assertEqualsWithDelta(2000.00, (float) $receipt->grand_total, 0.01);
        $this->assertSame('paid', $receipt->status);
    }

    public function test_cashier_shift_expected_cash_and_single_open_guard(): void
    {
        [, $folio] = $this->bookFolio();
        $shifts = app(CashierShiftService::class);
        $shift = $shifts->open($this->owner->tenant_id, $this->propertyId, $this->owner->id, 1000);

        try {
            $shifts->open($this->owner->tenant_id, $this->propertyId, $this->owner->id, 0);
            $this->fail('Expected duplicate open shift validation.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('shift', $e->errors());
        }

        $this->actingAs($this->owner);
        app(PaymentService::class)->record($folio, 2000, 'cash', 'C1', $this->owner->id);
        app(PaymentService::class)->record($folio, 1000, 'upi', 'U1', $this->owner->id);

        $closed = $shifts->close($shift, 2950);
        $this->assertEqualsWithDelta(3000.00, (float) $closed->expected_cash, 0.01);
        $this->assertEqualsWithDelta(-50.00, (float) $closed->variance, 0.01);
    }

    public function test_gateway_payment_requires_verified_webhook(): void
    {
        [, $folio] = $this->bookFolio();
        $payments = app(PaymentService::class);
        $gateway = new FakeGateway();

        $pending = $payments->initiateGatewayPayment($folio, 3000, $gateway, $this->owner->id);
        $this->assertSame('pending', $pending->status);
        $this->assertEqualsWithDelta(7840.00, (float) $folio->fresh()->balance_amount, 0.01);

        $verified = $payments->verifyGatewayWebhook($pending->id, $gateway, ['verified' => true, 'gateway_txn_id' => 'pay_123']);
        $this->assertSame('success', $verified->status);
        $this->assertEqualsWithDelta(4840.00, (float) $folio->fresh()->balance_amount, 0.01);

        $pending2 = $payments->initiateGatewayPayment($folio, 1000, $gateway, $this->owner->id);
        try {
            $payments->verifyGatewayWebhook($pending2->id, $gateway, ['verified' => false]);
            $this->fail('Expected webhook verification failure.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('signature', $e->errors());
        }
    }

    public function test_http_billing_invoice_pdf_and_isolation(): void
    {
        [, $folio] = $this->bookFolio();
        $this->withSession(['current_property_id' => $this->propertyId]);

        $this->get(route('billing.index'))->assertOk()->assertSee('GST this FY');
        $this->get(route('billing.folio', $folio))->assertOk()->assertSee($folio->folio_number);

        $invoice = app(InvoiceService::class)->generateFromFolio($folio, $this->owner->id);
        $response = $this->get(route('invoices.pdf', $invoice));
        $response->assertOk();
        $this->assertStringContainsString('pdf', strtolower($response->headers->get('content-type')));
        $this->get(route('invoices.show', $invoice))->assertOk()->assertSee($invoice->invoice_number);

        // Foreign invoice is invisible (tenant scope → 404).
        $otherTenant = \App\Modules\SaaS\Models\Tenant::create(['code' => 'DEL', 'name' => 'Delhi Hotels', 'status' => 'active']);
        $foreign = Invoice::withoutGlobalScopes()->create([
            'tenant_id' => $otherTenant->id, 'property_id' => $this->propertyId,
            'invoice_number' => 'XX/2026-27/9999', 'invoice_type' => 'tax_invoice', 'financial_year' => '2026-27',
            'invoice_date' => now()->toDateString(), 'grand_total' => 100, 'status' => 'issued',
        ]);
        $this->get(route('invoices.show', $foreign))->assertNotFound();
    }

    public function test_refund_requires_permission_via_http(): void
    {
        [, $folio] = $this->bookFolio();
        $payment = app(PaymentService::class)->record($folio, 1000, 'cash', 'C9', $this->owner->id);

        // Cashier role: can record payments but cannot approve refunds.
        $cashierRole = \App\Modules\Roles\Models\Role::withoutGlobalScopes()->where('slug', 'cashier')->firstOrFail();
        $cashier = User::create([
            'tenant_id' => $this->owner->tenant_id, 'name' => 'Cashier One', 'email' => 'cashier@sunshine.test',
            'password' => 'password', 'status' => 'active',
        ]);
        $cashier->roles()->attach($cashierRole->id, ['tenant_id' => $this->owner->tenant_id]);
        \App\Modules\Roles\Models\UserPropertyAccess::create([
            'user_id' => $cashier->id, 'tenant_id' => $this->owner->tenant_id,
            'property_id' => $this->propertyId, 'role_id' => $cashierRole->id,
        ]);

        $this->actingAs($cashier)->withSession(['current_property_id' => $this->propertyId]);
        $this->post(route('billing.refund', $payment), [
            'amount' => 500, 'refund_method' => 'cash', 'reason' => 'test',
        ])->assertForbidden();
    }
}

class FakeGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'fake';
    }

    public function charge(float $amount, string $reference, array $metadata = []): array
    {
        return ['success' => true, 'reference' => $reference, 'message' => null];
    }

    public function verifyWebhook(array $payload, ?string $signature = null): bool
    {
        return ($payload['verified'] ?? false) === true;
    }

    public function refund(float $amount, string $reference, array $metadata = []): array
    {
        return ['success' => true, 'reference' => $reference, 'message' => null];
    }
}
