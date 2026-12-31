<?php

namespace Tests\Feature\Phase1;

use App\Models\User;
use App\Modules\Roles\Models\Role;
use App\Modules\Roles\Models\UserPropertyAccess;
use Database\Seeders\Phase1Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(Phase1Seeder::class);
    }

    public function test_login_and_dashboard(): void
    {
        $this->post(route('login.store'), ['email' => 'owner@sunshine.test', 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertOk()->assertSee('Hotel Sunshine');
    }

    public function test_registration_creates_tenant_and_redirects_to_wizard(): void
    {
        $this->post(route('register.store'), [
            'hotel_company' => 'New Hotels Co', 'name' => 'New Owner',
            'email' => 'new@owner.test', 'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('wizard.create'));

        $user = User::where('email', 'new@owner.test')->firstOrFail();
        $this->assertNotNull($user->tenant_id);
        $this->assertTrue($user->hasPermission('rooms.manage'));
    }

    public function test_receptionist_cannot_create_rooms_or_manage_staff(): void
    {
        $owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
        $receptionistRole = Role::withoutGlobalScopes()->where('slug', 'receptionist')->firstOrFail();
        $staff = User::create([
            'tenant_id' => $owner->tenant_id, 'name' => 'Receptionist One',
            'email' => 'rec@sunshine.test', 'password' => 'password', 'status' => 'active',
        ]);
        $staff->roles()->attach($receptionistRole->id, ['tenant_id' => $owner->tenant_id]);
        $propertyId = UserPropertyAccess::where('user_id', $owner->id)->value('property_id');
        UserPropertyAccess::create([
            'user_id' => $staff->id, 'tenant_id' => $owner->tenant_id,
            'property_id' => $propertyId, 'role_id' => $receptionistRole->id,
        ]);

        $this->actingAs($staff);
        $this->get(route('rooms.create'))->assertForbidden();
        $this->get(route('staff.index'))->assertForbidden();
        $this->get(route('rooms.index'))->assertOk();
    }

    public function test_owner_can_create_custom_role_and_assign_staff(): void
    {
        $owner = User::where('email', 'owner@sunshine.test')->firstOrFail();
        $this->actingAs($owner);

        $this->post(route('roles.store'), [
            'name' => 'Night Auditor', 'permissions' => ['rooms.view', 'reservations.view'],
        ])->assertRedirect(route('roles.index'));

        $role = Role::withoutGlobalScopes()->where('slug', 'night_auditor')->firstOrFail();
        $this->assertFalse($role->is_system);
        $this->assertTrue($role->permissions->pluck('slug')->contains('rooms.view'));

        $propertyId = UserPropertyAccess::where('user_id', $owner->id)->value('property_id');
        $this->post(route('staff.store'), [
            'name' => 'Night Auditor One', 'email' => 'night@sunshine.test', 'password' => 'password123',
            'role_id' => $role->id, 'property_ids' => [$propertyId], 'status' => 'active',
        ])->assertRedirect(route('staff.index'));

        $this->assertDatabaseHas('user_property_access', ['property_id' => $propertyId, 'role_id' => $role->id]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
