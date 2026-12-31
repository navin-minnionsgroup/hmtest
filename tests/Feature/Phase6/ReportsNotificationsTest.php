<?php

namespace Tests\Feature\Phase6;

use App\Models\User;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Core\TenantContext;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Rates\Models\TaxRule;
use App\Modules\Reports\Services\ReportService;
use App\Modules\Reservations\Services\ReservationService;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Database\Seeders\Phase3Seeder;
use Database\Seeders\Phase6Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsNotificationsTest extends TestCase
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
        $this->seed(Phase6Seeder::class);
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
        $this->get(route('dashboard'))->assertOk();
    }

    private function completedStay(array $overrides = [])
    {
        $service = app(ReservationService::class);
        $arrival = now()->subDay();
        $reservation = $service->create(array_merge([
            'first_name' => 'Report', 'last_name' => 'Guest', 'mobile' => '9633333333',
            'email' => 'report-guest@example.com', 'state' => 'Rajasthan',
            'room_type_id' => $this->type->id,
            'arrival_date' => $arrival->toDateString(), 'departure_date' => now()->addDay()->toDateString(),
            'adults' => 2, 'rooms_count' => 1, 'source' => 'walk_in', 'booking_status' => 'confirmed',
        ], $overrides), $this->owner->tenant_id, $this->propertyId, $this->owner->id);
        $service->checkIn($reservation->fresh());
        $balance = (float) $reservation->folio->fresh()->balance_amount;
        app(PaymentService::class)->record($reservation->folio, $balance, 'cash', 'REP-1', $this->owner->id);
        $service->checkOut($reservation->fresh(), null, $this->owner->id);

        return $reservation->fresh();
    }

    public function test_report_metrics_occupancy_adr_revpar_and_gst(): void
    {
        $reservation = $this->completedStay();
        app(InvoiceService::class)->generateFromFolio($reservation->folio, $this->owner->id);

        $from = now()->subDay()->toDateString();
        $to = now()->toDateString();
        $report = app(ReportService::class)->build($this->propertyId, $from, $to);

        // 2 sold nights (yesterday + today) of 5 rooms × 2 days = 10 available → 20%.
        $this->assertSame(2, $report['sold_nights']);
        $this->assertEqualsWithDelta(20.0, $report['occupancy_percent'], 0.01);
        $this->assertEqualsWithDelta(7000.00, $report['room_revenue'], 0.01);
        $this->assertEqualsWithDelta(3500.00, $report['adr'], 0.01);
        $this->assertEqualsWithDelta(700.00, $report['revpar'], 0.01);
        $this->assertEqualsWithDelta(840.00, $report['gst']['total_tax'], 0.01);
        $this->assertEqualsWithDelta(420.00, $report['gst']['cgst'], 0.01);
        $this->assertTrue($report['collections'] >= 7840.00);
        $this->assertSame('Walk-in', $report['by_source'][0]['source'] ?? 'walk_in');
    }

    public function test_report_exports_csv_and_pdf(): void
    {
        $this->completedStay();
        $from = now()->subDay()->toDateString();
        $to = now()->toDateString();

        $csv = $this->get(route('reports.export', ['format' => 'csv', 'from' => $from, 'to' => $to]));
        $csv->assertOk();
        $this->assertStringContainsString('Occupancy %', $csv->streamedContent());

        $pdf = $this->get(route('reports.export', ['format' => 'pdf', 'from' => $from, 'to' => $to]));
        $pdf->assertOk();
        $this->assertStringContainsString('pdf', strtolower($pdf->headers->get('content-type')));
    }

    public function test_booking_and_payment_notifications_are_logged(): void
    {
        $service = app(ReservationService::class);
        $reservation = $service->create([
            'first_name' => 'Notify', 'mobile' => '9644444444', 'email' => 'notify@example.com',
            'room_type_id' => $this->type->id,
            'arrival_date' => now()->addDays(3)->toDateString(), 'departure_date' => now()->addDays(5)->toDateString(),
            'adults' => 1, 'rooms_count' => 1, 'source' => 'phone', 'booking_status' => 'confirmed',
            'advance_payment' => 1000, 'payment_method' => 'upi',
        ], $this->owner->tenant_id, $this->propertyId, $this->owner->id);

        $this->assertDatabaseHas('notification_logs', ['template' => 'booking_confirmation', 'channel' => 'email', 'status' => 'sent', 'guest_id' => $reservation->guest_id]);
        $this->assertDatabaseHas('notification_logs', ['template' => 'booking_confirmation', 'channel' => 'whatsapp', 'status' => 'sent']);
        $this->assertDatabaseHas('notification_logs', ['template' => 'payment_receipt', 'channel' => 'email', 'status' => 'sent']);
    }

    public function test_marketing_consent_gate_and_pre_arrival_reminder(): void
    {
        $service = app(ReservationService::class);
        $reservation = $service->create([
            'first_name' => 'Reminder', 'mobile' => '9655555555', 'email' => 'reminder@example.com',
            'room_type_id' => $this->type->id,
            'arrival_date' => now()->addDay()->toDateString(), 'departure_date' => now()->addDays(3)->toDateString(),
            'adults' => 1, 'rooms_count' => 1, 'source' => 'phone', 'booking_status' => 'confirmed',
        ], $this->owner->tenant_id, $this->propertyId, $this->owner->id);

        $notifications = app(NotificationService::class);
        // No marketing consent yet → reminder is skipped (logged).
        $notifications->sendPreArrivalReminders();
        $this->assertDatabaseHas('notification_logs', ['template' => 'pre_arrival_reminder', 'status' => 'skipped']);

        // Grant consent → reminder sends.
        $reservation->guest->update(['marketing_consent' => true]);
        $notifications->sendPreArrivalReminders();
        $this->assertDatabaseHas('notification_logs', ['template' => 'pre_arrival_reminder', 'channel' => 'email', 'status' => 'sent']);
    }

    public function test_reports_and_notifications_pages_render(): void
    {
        $this->completedStay();
        $this->withSession(['current_property_id' => $this->propertyId]);
        $this->get(route('reports.index'))->assertOk()->assertSee('Occupancy');
        $this->get(route('notifications.index'))->assertOk()->assertSee('booking confirmation');
    }
}
