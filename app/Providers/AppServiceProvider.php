<?php

namespace App\Providers;

use App\Modules\Billing\Models\Folio;
use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Policies\BillingPolicy;
use App\Modules\Guests\Models\Guest;
use App\Modules\Guests\Policies\GuestPolicy;
use App\Modules\Housekeeping\Models\HousekeepingTask;
use App\Modules\Housekeeping\Policies\HousekeepingPolicy;
use App\Modules\Maintenance\Models\MaintenanceTicket;
use App\Modules\Maintenance\Policies\MaintenancePolicy;
use App\Modules\Notifications\Services\Channels\LogSmsProvider;
use App\Modules\Notifications\Services\Channels\LogWhatsAppProvider;
use App\Modules\Notifications\Services\Channels\SmsProvider;
use App\Modules\Notifications\Services\Channels\WhatsAppProvider;
use App\Modules\Properties\Models\HotelProperty;
use App\Modules\Properties\Policies\HotelPropertyPolicy;
use App\Modules\Rates\Models\RatePlan;
use App\Modules\Rates\Policies\RatePolicy;
use App\Modules\Reservations\Models\Reservation;
use App\Modules\Reservations\Policies\ReservationPolicy;
use App\Modules\Roles\Models\Role;
use App\Modules\Roles\Policies\RolePolicy;
use App\Modules\Rooms\Models\Room;
use App\Modules\Rooms\Policies\RoomPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            SmsProvider::class,
            LogSmsProvider::class
        );
        $this->app->bind(
            WhatsAppProvider::class,
            LogWhatsAppProvider::class
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(HotelProperty::class, HotelPropertyPolicy::class);
        Gate::policy(Room::class, RoomPolicy::class);
        Gate::policy(RatePlan::class, RatePolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Reservation::class, ReservationPolicy::class);
        Gate::policy(Guest::class, GuestPolicy::class);
        Gate::policy(HousekeepingTask::class, HousekeepingPolicy::class);
        Gate::policy(MaintenanceTicket::class, MaintenancePolicy::class);
        Gate::policy(Folio::class, BillingPolicy::class);
        Gate::policy(Invoice::class, BillingPolicy::class);
        Gate::before(fn ($user) => $user->is_saas_admin ? true : null);
    }
}
