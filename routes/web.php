<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Modules\Billing\Http\Controllers\BillingController;
use App\Modules\Billing\Http\Controllers\InvoiceController;
use App\Modules\Expenses\Http\Controllers\ExpenseController;
use App\Modules\FrontDesk\Http\Controllers\FrontDeskController;
use App\Modules\Guests\Http\Controllers\GuestController;
use App\Modules\Housekeeping\Http\Controllers\HousekeepingController;
use App\Modules\Integrations\AiOSELL\Controllers\AiOSELLWebhookController;
use App\Modules\Integrations\AiOSELL\Controllers\ChannelManagerController;
use App\Modules\Maintenance\Http\Controllers\MaintenanceController;
use App\Modules\Notifications\Http\Controllers\NotificationController;
use App\Modules\Properties\Http\Controllers\PropertyController;
use App\Modules\Properties\Http\Controllers\WizardController;
use App\Modules\Rates\Http\Controllers\RateCalendarController;
use App\Modules\Rates\Http\Controllers\RatePlanController;
use App\Modules\Rates\Http\Controllers\TaxRuleController;
use App\Modules\Reports\Controllers\ReportController;
use App\Modules\Reservations\Http\Controllers\CalendarController;
use App\Modules\Reservations\Http\Controllers\ReservationController;
use App\Modules\Restaurants\Http\Controllers\RestaurantController;
use App\Modules\Roles\Http\Controllers\RoleController;
use App\Modules\Rooms\Http\Controllers\RoomController;
use App\Modules\Rooms\Http\Controllers\RoomTypeController;
use App\Modules\Users\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Phase 5 — AiOSELL inbound webhook (unauthenticated, signature-verified when configured)
Route::post('/webhooks/aiosell', AiOSELLWebhookController::class)->middleware('throttle:120,1')->name('webhooks.aiosell');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Property setup wizard (Phase 1, spec §5)
    Route::get('/properties/wizard', [WizardController::class, 'create'])->name('wizard.create');
    Route::post('/properties/wizard', [WizardController::class, 'store'])->name('wizard.store');

    Route::post('/properties/{property}/switch', [PropertyController::class, 'switch'])->name('properties.switch')->whereNumber('property');
    Route::resource('properties', PropertyController::class)->except(['show']);

    Route::post('/rooms/{room}/status', [RoomController::class, 'updateStatus'])->name('rooms.status')->whereNumber('room');
    // Phase 2 — reservations, calendar, front desk
    Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::get('/front-desk', [FrontDeskController::class, 'index'])->name('frontdesk.index');
    Route::get('/reservations/availability', [ReservationController::class, 'availability'])->name('reservations.availability');
    Route::post('/reservations/{reservation}/confirm', [ReservationController::class, 'confirm'])->name('reservations.confirm');
    Route::post('/reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::post('/reservations/{reservation}/no-show', [ReservationController::class, 'noShow'])->name('reservations.noshow');
    Route::post('/reservations/{reservation}/check-in', [ReservationController::class, 'checkIn'])->name('reservations.checkin');
    Route::post('/reservations/{reservation}/check-out', [ReservationController::class, 'checkOut'])->name('reservations.checkout');
    Route::post('/reservations/{reservation}/assign-room', [ReservationController::class, 'assignRoom'])->name('reservations.assign-room');
    Route::post('/reservations/{reservation}/notes', [ReservationController::class, 'addNote'])->name('reservations.notes');
    Route::post('/reservations/{reservation}/move', [ReservationController::class, 'move'])->name('reservations.move');
    Route::resource('reservations', ReservationController::class);

    // Phase 3 — guests CRM, housekeeping, maintenance
    Route::post('/guests/{guest}/blacklist', [GuestController::class, 'toggleBlacklist'])->name('guests.blacklist');
    Route::post('/guests/{guest}/communications', [GuestController::class, 'storeCommunication'])->name('guests.communications.store');
    Route::resource('guests', GuestController::class);

    Route::get('/housekeeping/lost-found', [HousekeepingController::class, 'lostFound'])->name('housekeeping.lostfound');
    Route::post('/housekeeping/lost-found', [HousekeepingController::class, 'storeLostFound'])->name('housekeeping.lostfound.store');
    Route::put('/housekeeping/lost-found/{item}', [HousekeepingController::class, 'updateLostFound'])->name('housekeeping.lostfound.update');
    Route::get('/housekeeping/linen', [HousekeepingController::class, 'linen'])->name('housekeeping.linen');
    Route::post('/housekeeping/linen', [HousekeepingController::class, 'storeLinen'])->name('housekeeping.linen.store');
    Route::put('/housekeeping/linen/{linen}', [HousekeepingController::class, 'updateLinen'])->name('housekeeping.linen.update');
    Route::post('/housekeeping/tasks', [HousekeepingController::class, 'createTask'])->name('housekeeping.tasks.store');
    Route::get('/housekeeping', [HousekeepingController::class, 'index'])->name('housekeeping.index');
    Route::get('/housekeeping/{task}', [HousekeepingController::class, 'show'])->name('housekeeping.show');
    Route::post('/housekeeping/{task}/assign', [HousekeepingController::class, 'assign'])->name('housekeeping.assign');
    Route::post('/housekeeping/{task}/start', [HousekeepingController::class, 'start'])->name('housekeeping.start');
    Route::post('/housekeeping/{task}/cleaned', [HousekeepingController::class, 'cleaned'])->name('housekeeping.cleaned');
    Route::post('/housekeeping/{task}/inspect', [HousekeepingController::class, 'inspect'])->name('housekeeping.inspect');
    Route::post('/housekeeping/{task}/reject', [HousekeepingController::class, 'reject'])->name('housekeeping.reject');
    Route::post('/housekeeping/{task}/ready', [HousekeepingController::class, 'ready'])->name('housekeeping.ready');
    Route::post('/housekeeping/{task}/checklist', [HousekeepingController::class, 'toggleChecklist'])->name('housekeeping.checklist');

    Route::post('/maintenance/{ticket}/assign', [MaintenanceController::class, 'assign'])->name('maintenance.assign');
    Route::post('/maintenance/{ticket}/complete', [MaintenanceController::class, 'complete'])->name('maintenance.complete');
    Route::post('/maintenance/{ticket}/out-of-order', [MaintenanceController::class, 'markRoomOutOfOrder'])->name('maintenance.out-of-order');
    Route::resource('maintenance', MaintenanceController::class)->parameters(['maintenance' => 'ticket']);

    // Phase 4 — billing, folios, invoices, cashier shifts
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::get('/billing/folios/{folio}', [BillingController::class, 'folio'])->name('billing.folio');
    Route::post('/billing/folios/{folio}/charges', [BillingController::class, 'addCharge'])->name('billing.charges.store');
    Route::post('/billing/folios/{folio}/payments', [BillingController::class, 'recordPayment'])->name('billing.payments.store');
    Route::post('/billing/folios/{folio}/invoice', [BillingController::class, 'generateInvoice'])->name('billing.invoice.generate');
    Route::post('/billing/payments/{payment}/refund', [BillingController::class, 'refund'])->name('billing.refund');
    Route::post('/billing/payments/{payment}/advance-receipt', [InvoiceController::class, 'advanceReceipt'])->name('billing.advance-receipt');
    Route::get('/billing/payments', [BillingController::class, 'payments'])->name('billing.payments');
    Route::post('/billing/shifts/open', [BillingController::class, 'openShift'])->name('billing.shifts.open');
    Route::post('/billing/shifts/{shift}/close', [BillingController::class, 'closeShift'])->name('billing.shifts.close');
    Route::get('/billing/shifts', [BillingController::class, 'shifts'])->name('billing.shifts');

    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::post('/invoices/{invoice}/email', [InvoiceController::class, 'email'])->name('invoices.email');
    Route::post('/invoices/{invoice}/credit-note', [InvoiceController::class, 'creditNote'])->name('invoices.credit-note');
    Route::post('/invoices/{invoice}/debit-note', [InvoiceController::class, 'debitNote'])->name('invoices.debit-note');

    // Phase 5 — AiOSELL channel manager
    Route::get('/channel-manager', [ChannelManagerController::class, 'index'])->name('channelmanager.index');
    Route::post('/channel-manager/connection', [ChannelManagerController::class, 'saveConnection'])->name('channelmanager.connection.save');
    Route::post('/channel-manager/test', [ChannelManagerController::class, 'testConnection'])->name('channelmanager.test');
    Route::get('/channel-manager/mappings', [ChannelManagerController::class, 'mappings'])->name('channelmanager.mappings');
    Route::post('/channel-manager/mappings', [ChannelManagerController::class, 'saveMapping'])->name('channelmanager.mappings.save');
    Route::post('/channel-manager/sync-inventory', [ChannelManagerController::class, 'syncInventory'])->name('channelmanager.sync-inventory');
    Route::post('/channel-manager/sync-rates', [ChannelManagerController::class, 'syncRates'])->name('channelmanager.sync-rates');
    Route::post('/channel-manager/reconcile', [ChannelManagerController::class, 'reconcile'])->name('channelmanager.reconcile');
    Route::post('/channel-manager/events/{event}/retry', [ChannelManagerController::class, 'retryEvent'])->name('channelmanager.events.retry');
    Route::post('/channel-manager/conflicts/{conflict}/resolve', [ChannelManagerController::class, 'resolveConflict'])->name('channelmanager.conflicts.resolve');

    // Phase 6 — restaurant POS, expenses, reports, notifications
    Route::get('/restaurant', [RestaurantController::class, 'index'])->name('restaurant.index');
    Route::post('/restaurant/orders', [RestaurantController::class, 'storeOrder'])->name('restaurant.orders.store');
    Route::get('/restaurant/orders', [RestaurantController::class, 'orders'])->name('restaurant.orders');
    Route::get('/restaurant/orders/{order}', [RestaurantController::class, 'showOrder'])->name('restaurant.orders.show');
    Route::get('/restaurant/orders/{order}/kot', [RestaurantController::class, 'kot'])->name('restaurant.kot');
    Route::post('/restaurant/orders/{order}/status', [RestaurantController::class, 'updateStatus'])->name('restaurant.orders.status');
    Route::post('/restaurant/orders/{order}/settle', [RestaurantController::class, 'settle'])->name('restaurant.orders.settle');
    Route::get('/restaurant/menu', [RestaurantController::class, 'menu'])->name('restaurant.menu');
    Route::post('/restaurant/outlets', [RestaurantController::class, 'storeOutlet'])->name('restaurant.outlets.store');
    Route::post('/restaurant/tables', [RestaurantController::class, 'storeTable'])->name('restaurant.tables.store');
    Route::post('/restaurant/categories', [RestaurantController::class, 'storeCategory'])->name('restaurant.categories.store');
    Route::post('/restaurant/items', [RestaurantController::class, 'storeItem'])->name('restaurant.items.store');
    Route::put('/restaurant/items/{item}', [RestaurantController::class, 'updateItem'])->name('restaurant.items.update');

    Route::post('/expenses/{expense}/approve', [ExpenseController::class, 'approve'])->name('expenses.approve');
    Route::post('/expenses/{expense}/reject', [ExpenseController::class, 'reject'])->name('expenses.reject');
    Route::post('/expenses/categories', [ExpenseController::class, 'storeCategory'])->name('expenses.categories.store');
    Route::post('/expenses/vendors', [ExpenseController::class, 'storeVendor'])->name('expenses.vendors.store');
    Route::resource('expenses', ExpenseController::class)->except(['show'])->parameters(['expenses' => 'expense']);

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/reminders', [NotificationController::class, 'sendReminders'])->name('notifications.reminders');

    // Phase 7 — rates & revenue: plans, nightly calendar, seasonal adjustments,
    // restrictions (stop-sell/min-stay/CTA/CTD) enforced at booking, tax rules
    Route::get('/rates/calendar', [RateCalendarController::class, 'index'])->name('rates.calendar');
    Route::post('/rates/calendar/prices', [RateCalendarController::class, 'storePrice'])->name('rates.prices.store');
    Route::delete('/rates/prices/{price}', [RateCalendarController::class, 'destroyPrice'])->name('rates.prices.destroy')->whereNumber('price');
    Route::post('/rates/calendar/seasonal', [RateCalendarController::class, 'storeSeasonal'])->name('rates.seasonal.store');
    Route::delete('/rates/seasonal/{seasonal}', [RateCalendarController::class, 'destroySeasonal'])->name('rates.seasonal.destroy')->whereNumber('seasonal');
    Route::post('/rates/calendar/restrictions', [RateCalendarController::class, 'storeRestriction'])->name('rates.restrictions.store');
    Route::delete('/rates/restrictions/{restriction}', [RateCalendarController::class, 'destroyRestriction'])->name('rates.restrictions.destroy')->whereNumber('restriction');
    Route::resource('rate-plans', RatePlanController::class)->except(['show'])->parameters(['rate-plans' => 'plan']);
    Route::resource('tax-rules', TaxRuleController::class)->except(['show']);

    Route::resource('rooms', RoomController::class)->except(['show']);

    Route::resource('room-types', RoomTypeController::class)->except(['show']);

    Route::resource('staff', StaffController::class)->except(['show'])->parameters(['staff' => 'user']);
    Route::resource('roles', RoleController::class)->except(['show', 'destroy']);
});

Route::get('/health', function () {
    return response()->json([
        'status' => 'server is healthy!!!',
    ], 200);
});

Route::get('/db', function () {
    try {
        DB::connection()->getPdo();

        return response()->json([
            'status' => 'db connected!!',
            'database' => DB::connection()->getDatabaseName(),
        ], 200);
    } catch (Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'Database connection failed',
        ], 503);
    }
});

Route::get('/clear-config', function () {

    Artisan::call('config:clear');

    return nl2br("Config cleared:\n".Artisan::output());
});

// 2. Run Migrations
Route::get('/run-migrate', function () {
    abort_unless(request('key') === 'my-secret-key', 403, 'Unauthorized');

    Artisan::call('migrate', ['--force' => true]);

    return nl2br("Migrations completed:\n".Artisan::output());
});

// 3. Run Seeders
Route::get('/run-seed', function () {

    Artisan::call('db:seed', ['--force' => true]);

    return nl2br("Seeding completed:\n".Artisan::output());
});
