<?php

namespace Tests\Feature\Phase5;

use App\Models\User;
use App\Modules\Core\TenantContext;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLConnection;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLEventLog;
use App\Modules\Integrations\AiOSELL\Models\AiOSELLSyncLog;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLConnectionService;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLInventoryService;
use App\Modules\Integrations\AiOSELL\Services\AiOSELLReconciliationService;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Services\ReservationService;
use App\Modules\Rooms\Models\RoomType;
use Database\Seeders\Phase1Seeder;
use Database\Seeders\Phase2Seeder;
use Database\Seeders\Phase3Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AiOSELLTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private HotelProperty $property;

    private AiOSELLConnection $connection;

    private RoomType $type;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(Phase1Seeder::class);
        $this->seed(Phase2Seeder::class);
        $this->seed(Phase3Seeder::class);
        $this->owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
        $this->actingAs($this->owner);
        $this->property = HotelProperty::withoutGlobalScopes()->where('code', 'SUN1')->firstOrFail();
        $this->type = RoomType::withoutGlobalScopes()->where('property_id', $this->property->id)->firstOrFail();
        TenantContext::set($this->owner->tenant_id, $this->property->id);
        $this->get(route('dashboard'))->assertOk();

        $this->connection = app(AiOSELLConnectionService::class)->saveForProperty($this->property, [
            'external_property_id' => 'MOCK-PROP-1',
            'enabled' => true,
            'auto_sync_inventory' => false,
            'auto_sync_rates' => false,
        ], ['api_key' => 'secret-key-123', 'webhook_secret' => 'whsec-test']);
        $this->connection->update(['sync_settings' => array_merge($this->connection->sync_settings, ['sync_days' => 7])]);
        $this->connection = $this->connection->fresh();

        $svc = app(AiOSELLConnectionService::class);
        $svc->setMapping($this->connection, 'room_type', $this->type->id, 'EXT-DLX');
        $plan = RatePlan::withoutGlobalScopes()->where('property_id', $this->property->id)->first();
        if ($plan) {
            $svc->setMapping($this->connection, 'rate_plan', $plan->id, 'EXT-RATE');
        }
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'event_id' => 'evt-1',
            'event_type' => 'booking_created',
            'booking_id' => 'BK-AIOS-1',
            'property_id' => 'MOCK-PROP-1',
            'room_type_id' => 'EXT-DLX',
            'rate_plan_id' => 'EXT-RATE',
            'check_in' => '2026-06-10',
            'check_out' => '2026-06-12',
            'adults' => 2,
            'children' => 0,
            'rooms' => 1,
            'total_amount' => 7000,
            'guest' => ['first_name' => 'Ota', 'last_name' => 'Guest', 'mobile' => '9654321098', 'email' => 'ota@example.com'],
        ], $overrides);
    }

    private function postWebhook(array $payload)
    {
        $body = json_encode($payload);
        $signature = hash_hmac('sha256', $body, 'whsec-test');

        return $this->call('POST', '/webhooks/aiosell', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X-AIOSELL-SIGNATURE' => $signature,
        ], $body);
    }

    public function test_credentials_are_encrypted_at_rest(): void
    {
        $raw = DB::table('aiosell_connections')->value('credentials_encrypted');
        $this->assertStringNotContainsString('secret-key-123', $raw);
        $this->assertSame('secret-key-123', $this->connection->fresh()->credentials()['api_key'] ?? null);
    }

    public function test_webhook_creates_reservation(): void
    {
        $this->postWebhook($this->payload())->assertOk()->assertJson(['received' => true]);

        $reservation = Reservation::withoutGlobalScopes()->where('source', 'aiosell')->where('external_booking_id', 'BK-AIOS-1')->first();
        $this->assertNotNull($reservation);
        $this->assertSame('confirmed', $reservation->booking_status);
        $this->assertSame('2026-06-10', $reservation->arrival_date->toDateString());
        $this->assertDatabaseHas('aiosell_event_logs', ['external_booking_id' => 'BK-AIOS-1', 'status' => 'processed']);
    }

    public function test_duplicate_webhook_event_is_idempotent(): void
    {
        $this->postWebhook($this->payload())->assertOk();
        $this->postWebhook($this->payload())->assertOk();

        $this->assertSame(1, Reservation::withoutGlobalScopes()->where('source', 'aiosell')->where('external_booking_id', 'BK-AIOS-1')->count());
        $this->assertTrue(AiOSELLEventLog::withoutGlobalScopes()->where('external_event_id', 'evt-1')->where('status', 'duplicate')->exists());
    }

    public function test_duplicate_booking_with_new_event_id_does_not_double_book(): void
    {
        $this->postWebhook($this->payload())->assertOk();
        $this->postWebhook($this->payload(['event_id' => 'evt-2']))->assertOk();

        $this->assertSame(1, Reservation::withoutGlobalScopes()->where('external_booking_id', 'BK-AIOS-1')->count());
    }

    public function test_missing_room_mapping_creates_conflict_then_retry_succeeds(): void
    {
        $this->postWebhook($this->payload([
            'event_id' => 'evt-miss', 'booking_id' => 'BK-MISS-1', 'room_type_id' => 'EXT-UNKNOWN',
        ]))->assertOk();

        $this->assertSame(0, Reservation::withoutGlobalScopes()->where('external_booking_id', 'BK-MISS-1')->count());
        $this->assertDatabaseHas('aiosell_conflicts', ['conflict_type' => 'missing_room_mapping', 'status' => 'open']);
        $event = AiOSELLEventLog::withoutGlobalScopes()->where('external_booking_id', 'BK-MISS-1')->firstOrFail();
        $this->assertSame('conflict', $event->status);

        // Staff maps the room type, then retries the event.
        $otherType = RoomType::withoutGlobalScopes()->create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->property->id,
            'name' => 'Standard', 'code' => 'STD', 'base_rate' => 2500,
        ]);
        \App\Modules\Rooms\Models\Room::withoutGlobalScopes()->create([
            'tenant_id' => $this->owner->tenant_id, 'property_id' => $this->property->id,
            'room_type_id' => $otherType->id, 'room_number' => '501',
            'occupancy_status' => 'available', 'housekeeping_status' => 'ready', 'maintenance_status' => 'ok', 'is_active' => true,
        ]);
        app(AiOSELLConnectionService::class)->setMapping($this->connection, 'room_type', $otherType->id, 'EXT-UNKNOWN');
        $event->update(['status' => 'received']);
        app(\App\Modules\Integrations\AiOSELL\Services\AiOSELLReservationService::class)->process($event);

        $this->assertSame('processed', $event->fresh()->status);
        $this->assertSame(1, Reservation::withoutGlobalScopes()->where('external_booking_id', 'BK-MISS-1')->count());
    }

    public function test_modification_and_cancellation_webhooks(): void
    {
        $this->postWebhook($this->payload())->assertOk();

        $this->postWebhook($this->payload([
            'event_id' => 'evt-mod', 'event_type' => 'booking_modified',
            'check_in' => '2026-06-11', 'check_out' => '2026-06-14',
        ]))->assertOk();
        $reservation = Reservation::withoutGlobalScopes()->where('external_booking_id', 'BK-AIOS-1')->firstOrFail();
        $this->assertSame('2026-06-11', $reservation->arrival_date->toDateString());
        $this->assertSame('2026-06-14', $reservation->departure_date->toDateString());

        $this->postWebhook($this->payload([
            'event_id' => 'evt-cancel', 'event_type' => 'booking_cancelled',
        ]))->assertOk();
        $this->assertSame('cancelled', $reservation->fresh()->booking_status);
    }

    public function test_inventory_and_rate_sync_logs(): void
    {
        $inventory = app(AiOSELLInventoryService::class);
        $log = $inventory->syncInventory($this->connection);
        $this->assertSame('success', $log->status);
        $this->assertSame(7, $log->records_count); // 1 mapped room type × 7 days

        $rateLog = $inventory->syncRates($this->connection);
        $this->assertSame('success', $rateLog->status);
        $this->assertGreaterThan(0, $rateLog->records_count);
        $this->assertNotNull($this->connection->fresh()->last_inventory_sync_at);
    }

    public function test_reconciliation_creates_missing_bookings_once(): void
    {
        $this->connection->update(['sync_settings' => array_merge($this->connection->sync_settings, [
            'mock_bookings' => [$this->payload(['event_id' => 'evt-rec-1', 'booking_id' => 'BK-REC-1'])],
        ])]);

        $log = app(AiOSELLReconciliationService::class)->reconcile($this->connection->fresh());
        $this->assertSame(1, $log->details['created'] ?? 0);
        $this->assertSame(1, Reservation::withoutGlobalScopes()->where('external_booking_id', 'BK-REC-1')->count());

        $log2 = app(AiOSELLReconciliationService::class)->reconcile($this->connection->fresh());
        $this->assertSame(0, $log2->details['created'] ?? -1);
        $this->assertSame(1, Reservation::withoutGlobalScopes()->where('external_booking_id', 'BK-REC-1')->count());
    }

    public function test_auto_sync_trigger_on_reservation_create(): void
    {
        $this->connection->update(['sync_settings' => array_merge($this->connection->sync_settings, ['auto_sync_inventory' => true])]);
        $this->assertSame(0, AiOSELLSyncLog::withoutGlobalScopes()->where('sync_type', 'inventory')->count());

        app(ReservationService::class)->create([
            'first_name' => 'Trigger', 'mobile' => '9600000001', 'room_type_id' => $this->type->id,
            'arrival_date' => '2026-07-01', 'departure_date' => '2026-07-02',
            'adults' => 1, 'rooms_count' => 1, 'source' => 'walk_in', 'booking_status' => 'confirmed',
        ], $this->owner->tenant_id, $this->property->id, $this->owner->id);

        $this->assertTrue(AiOSELLSyncLog::withoutGlobalScopes()->where('sync_type', 'inventory')->where('status', 'success')->exists());
    }

    public function test_dashboard_and_permission_gate(): void
    {
        $this->get(route('channelmanager.index'))->assertOk()->assertSee('Channel Manager')->assertSee('mock');

        $role = \App\Modules\Roles\Models\Role::withoutGlobalScopes()->where('slug', 'receptionist')->firstOrFail();
        $staff = User::create([
            'tenant_id' => $this->owner->tenant_id, 'name' => 'Rec', 'email' => 'rec2@sunshine.test',
            'password' => 'password', 'status' => 'active',
        ]);
        $staff->roles()->attach($role->id, ['tenant_id' => $this->owner->tenant_id]);
        \App\Modules\Roles\Models\UserPropertyAccess::create([
            'user_id' => $staff->id, 'tenant_id' => $this->owner->tenant_id,
            'property_id' => $this->property->id, 'role_id' => $role->id,
        ]);
        $this->actingAs($staff)->withSession(['current_property_id' => $this->property->id]);
        $this->get(route('channelmanager.index'))->assertForbidden();
    }

    public function test_invalid_webhook_signature_is_rejected(): void
    {
        $body = json_encode($this->payload(['event_id' => 'evt-bad', 'booking_id' => 'BK-BAD-1']));
        $this->call('POST', '/webhooks/aiosell', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X-AIOSELL-SIGNATURE' => 'deadbeef',
        ], $body)->assertUnauthorized();
        $this->assertSame(0, Reservation::withoutGlobalScopes()->where('external_booking_id', 'BK-BAD-1')->count());
    }
}
