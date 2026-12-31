<?php

namespace App\Modules\Reservations\Http\Requests;

use App\Modules\Core\TenantContext;
use App\Modules\Reservations\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $reservation = $this->route('reservation');

        return $reservation instanceof Reservation
            ? $this->user()->can('update', $reservation)
            : $this->user()->can('create', Reservation::class);
    }

    public function rules(): array
    {
        $propertyId = TenantContext::$propertyId;

        return [
            'guest_id' => ['nullable', 'integer', Rule::exists('guests', 'id')->where('tenant_id', $this->user()->tenant_id)],
            'first_name' => ['nullable', 'required_without:guest_id', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'mobile' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:160'],
            'city' => ['nullable', 'string', 'max:80'],
            'room_type_id' => ['required', 'integer', Rule::exists('room_types', 'id')->where('tenant_id', $this->user()->tenant_id)->where('property_id', $propertyId)],
            'rate_plan_id' => ['nullable', 'integer', Rule::exists('rate_plans', 'id')->where('property_id', $propertyId)],
            'room_id' => ['nullable', 'integer', Rule::exists('rooms', 'id')->where('property_id', $propertyId)],
            'arrival_date' => ['required', 'date'],
            'departure_date' => ['required', 'date', 'after:arrival_date'],
            'adults' => ['required', 'integer', 'min:1'],
            'children' => ['nullable', 'integer', 'min:0'],
            'rooms_count' => ['required', 'integer', 'min:1', 'max:20'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'advance_payment' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', Rule::in(['cash', 'upi', 'credit_card', 'debit_card', 'bank_transfer', 'payment_gateway', 'corporate_credit'])],
            'payment_reference' => ['nullable', 'string', 'max:120'],
            'source' => ['required', Rule::in(array_keys(Reservation::SOURCES))],
            'external_booking_id' => ['nullable', 'string', 'max:120', Rule::unique('reservations', 'external_booking_id')->where('property_id', $propertyId)->where('source', $this->input('source'))->ignore($this->route('reservation')?->id)],
            'booking_status' => ['nullable', Rule::in(['pending', 'confirmed', 'on_hold'])],
            'special_requests' => ['nullable', 'string'],
            'internal_notes' => ['nullable', 'string'],
        ];
    }
}
