<?php

namespace App\Modules\Restaurants\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Payment;
use App\Modules\Core\TenantContext;
use App\Modules\Restaurants\Models\MenuCategory;
use App\Modules\Restaurants\Models\MenuItem;
use App\Modules\Restaurants\Models\Outlet;
use App\Modules\Restaurants\Models\RestaurantOrder;
use App\Modules\Restaurants\Models\RestaurantTable;
use App\Modules\Restaurants\Services\RestaurantService;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function __construct(private RestaurantService $service) {}

    public function index(): View
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $outlets = Outlet::where('is_active', true)->get();
        $outlet = $outlets->first();
        $items = $outlet ? MenuItem::with('category')->where('outlet_id', $outlet->id)->where('is_available', true)->orderBy('name')->get() : collect();
        $categories = $outlet ? MenuCategory::where('outlet_id', $outlet->id)->where('is_active', true)->orderBy('sort_order')->get() : collect();
        $tables = $outlet ? RestaurantTable::where('outlet_id', $outlet->id)->where('is_active', true)->orderBy('name')->get() : collect();
        $checkedIn = Reservation::with('guest')->where('booking_status', 'checked_in')->get();
        $openOrders = RestaurantOrder::with(['items', 'outlet', 'table'])->whereNotIn('status', ['billed', 'cancelled'])->latest()->take(10)->get();

        return view('restaurant.index', compact('outlets', 'outlet', 'items', 'categories', 'tables', 'checkedIn', 'openOrders'));
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $isRoomCharge = $request->input('order_type') === 'room_charge';
        abort_if($isRoomCharge && ! auth()->user()->hasPermission('restaurant.post_to_room'), 403);

        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'restaurant_table_id' => ['nullable', 'exists:restaurant_tables,id'],
            'reservation_id' => ['nullable', 'exists:reservations,id'],
            'order_type' => ['required', Rule::in(['dine_in', 'room_charge', 'takeaway'])],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.menu_item_id' => ['required', 'exists:menu_items,id'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ]);

        $order = $this->service->createOrder($data, auth()->user()->tenant_id, TenantContext::$propertyId, auth()->id());

        return redirect()->route('restaurant.orders.show', $order)->with('status', "Order {$order->order_number} created (KOT ".($order->status).').');
    }

    public function orders(Request $request): View
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $orders = RestaurantOrder::with(['outlet', 'table', 'reservation.guest'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('created_at', $request->input('date')))
            ->latest()->paginate(20)->withQueryString();

        return view('restaurant.orders', compact('orders'));
    }

    public function showOrder(RestaurantOrder $order): View
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $order->load(['items', 'outlet', 'table', 'reservation.guest', 'folio']);

        return view('restaurant.show', compact('order'));
    }

    public function kot(RestaurantOrder $order): View
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $order->load(['items', 'outlet', 'table']);

        return view('restaurant.kot', compact('order'));
    }

    public function updateStatus(Request $request, RestaurantOrder $order): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $data = $request->validate(['status' => ['required', Rule::in(RestaurantOrder::STATUSES)]]);
        $this->service->advanceStatus($order, $data['status']);

        return back()->with('status', 'Order status updated.');
    }

    public function settle(Request $request, RestaurantOrder $order): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(Payment::METHODS)],
        ]);
        $this->service->settleWithPayment($order, $data['payment_method'], auth()->id());

        return back()->with('status', 'Order billed and settled.');
    }

    // --- Menu / outlet / table management -----------------------------------

    public function menu(): View
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $outlets = Outlet::withCount(['menuItems', 'tables'])->get();
        $items = MenuItem::with(['category', 'outlet'])->latest()->paginate(20);
        $categories = MenuCategory::orderBy('sort_order')->get();
        $tables = RestaurantTable::with('outlet')->orderBy('name')->get();

        return view('restaurant.menu', compact('outlets', 'items', 'categories', 'tables'));
    }

    public function storeOutlet(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'outlet_type' => ['nullable', 'in:restaurant,bar,cafe,room_service'],
            'default_tax_percent' => ['nullable', 'numeric', 'min:0'],
        ]);
        Outlet::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id, 'property_id' => TenantContext::$propertyId, 'is_active' => true,
        ]));

        return back()->with('status', 'Outlet created.');
    }

    public function storeTable(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'name' => ['required', 'string', 'max:32'],
            'capacity' => ['nullable', 'integer', 'min:1'],
        ]);
        RestaurantTable::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id, 'property_id' => TenantContext::$propertyId,
            'status' => 'available', 'is_active' => true, 'capacity' => $data['capacity'] ?? 2,
        ]));

        return back()->with('status', 'Table created.');
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $data = $request->validate([
            'outlet_id' => ['nullable', 'exists:outlets,id'],
            'name' => ['required', 'string', 'max:120'],
        ]);
        MenuCategory::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id, 'property_id' => TenantContext::$propertyId, 'is_active' => true,
        ]));

        return back()->with('status', 'Category created.');
    }

    public function storeItem(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $data = $request->validate([
            'outlet_id' => ['required', 'exists:outlets,id'],
            'menu_category_id' => ['nullable', 'exists:menu_categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'tax_percent' => ['nullable', 'numeric', 'min:0'],
            'item_type' => ['nullable', 'in:food,beverage'],
            'is_veg' => ['nullable', 'boolean'],
        ]);
        MenuItem::create(array_merge($data, [
            'tenant_id' => auth()->user()->tenant_id, 'property_id' => TenantContext::$propertyId,
            'is_veg' => $request->boolean('is_veg', true), 'is_available' => true,
        ]));

        return back()->with('status', 'Menu item created.');
    }

    public function updateItem(Request $request, MenuItem $item): RedirectResponse
    {
        abort_unless(auth()->user()->hasPermission('restaurant.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'price' => ['required', 'numeric', 'min:0'],
            'tax_percent' => ['nullable', 'numeric', 'min:0'],
            'is_available' => ['nullable', 'boolean'],
        ]);
        $data['is_available'] = $request->boolean('is_available');
        $item->update($data);

        return back()->with('status', 'Menu item updated.');
    }
}
