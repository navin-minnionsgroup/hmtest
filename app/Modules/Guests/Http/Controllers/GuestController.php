<?php

namespace App\Modules\Guests\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Billing\Models\Payment;
use App\Modules\Core\Services\AuditService;
use App\Modules\Guests\Http\Requests\GuestRequest;
use App\Modules\Guests\Models\Guest;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Guest::class);
        $guests = Guest::query()
            ->withCount('reservations')
            ->when($request->filled('search'), fn ($q) => $q->where(function ($w) use ($request) {
                $s = $request->input('search');
                $w->where('first_name', 'like', "%{$s}%")
                    ->orWhere('last_name', 'like', "%{$s}%")
                    ->orWhere('mobile', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            }))
            ->when($request->filled('type'), fn ($q) => $q->where('guest_type', $request->input('type')))
            ->when($request->boolean('blacklisted'), fn ($q) => $q->where('is_blacklisted', true))
            ->when($request->boolean('repeat'), fn ($q) => $q->has('reservations', '>=', 2))
            ->latest('updated_at')
            ->paginate(15)->withQueryString();

        return view('guests.index', compact('guests'));
    }

    public function create(): View
    {
        $this->authorize('create', Guest::class);

        return view('guests.create');
    }

    public function store(GuestRequest $request): RedirectResponse
    {
        $guest = Guest::create(array_merge($request->validated(), ['tenant_id' => auth()->user()->tenant_id]));

        return redirect()->route('guests.show', $guest)->with('status', 'Guest profile created.');
    }

    public function show(Guest $guest): View
    {
        $this->authorize('view', $guest);
        $guest->load(['communications']);
        $reservations = Reservation::with(['roomType', 'reservationRooms.room'])
            ->where('guest_id', $guest->id)
            ->latest('arrival_date')->get();
        $payments = Payment::whereIn('reservation_id', $reservations->pluck('id'))->latest()->get();
        $totalSpent = (float) $payments->where('status', 'success')->sum('amount');
        $lifetimeNights = (int) $reservations->where('booking_status', 'checked_out')->sum('nights');

        return view('guests.show', compact('guest', 'reservations', 'payments', 'totalSpent', 'lifetimeNights'));
    }

    public function edit(Guest $guest): View
    {
        $this->authorize('update', $guest);

        return view('guests.edit', compact('guest'));
    }

    public function update(GuestRequest $request, Guest $guest): RedirectResponse
    {
        $this->authorize('update', $guest);
        $guest->update($request->validated());

        return redirect()->route('guests.show', $guest)->with('status', 'Guest profile updated.');
    }

    public function destroy(Guest $guest): RedirectResponse
    {
        $this->authorize('delete', $guest);
        $guest->delete();

        return redirect()->route('guests.index')->with('status', 'Guest profile deleted.');
    }

    public function toggleBlacklist(Request $request, Guest $guest): RedirectResponse
    {
        $this->authorize('blacklist', $guest);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $old = $guest->is_blacklisted;
        $guest->update([
            'is_blacklisted' => ! $old,
            'blacklist_reason' => ! $old ? ($data['reason'] ?? null) : null,
        ]);
        AuditService::log($guest->is_blacklisted ? 'guest_blacklisted' : 'guest_unblacklisted', $guest, ['is_blacklisted' => $old], ['is_blacklisted' => $guest->is_blacklisted, 'reason' => $data['reason'] ?? null]);

        return back()->with('status', $guest->is_blacklisted ? 'Guest marked as restricted/blacklisted.' : 'Guest restriction removed.');
    }

    public function storeCommunication(Request $request, Guest $guest): RedirectResponse
    {
        $this->authorize('view', $guest);
        $data = $request->validate([
            'channel' => ['required', \Illuminate\Validation\Rule::in(['call', 'email', 'sms', 'whatsapp', 'note'])],
            'direction' => ['nullable', \Illuminate\Validation\Rule::in(['inbound', 'outbound'])],
            'subject' => ['nullable', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:2000'],
        ]);
        $guest->communications()->create(array_merge($data, [
            'tenant_id' => $guest->tenant_id, 'property_id' => \App\Modules\Core\TenantContext::$propertyId,
            'direction' => $data['direction'] ?? 'outbound', 'status' => 'logged', 'created_by' => auth()->id(),
        ]));

        return back()->with('status', 'Communication logged.');
    }
}
