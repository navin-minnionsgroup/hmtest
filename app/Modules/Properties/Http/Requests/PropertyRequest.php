<?php

namespace App\Modules\Properties\Http\Requests;

use App\Modules\Properties\Models\HotelProperty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $property = $this->route('property');

        return $property instanceof HotelProperty
            ? $this->user()->can('update', $property)
            : $this->user()->can('create', HotelProperty::class);
    }

    public function rules(): array
    {
        $tenantId = $this->user()->tenant_id;

        return [
            'code' => ['required', 'string', 'max:32', Rule::unique('properties', 'code')->where('tenant_id', $tenantId)->ignore($this->route('property')?->id)],
            'name' => ['required', 'string', 'max:160'],
            'legal_name' => ['nullable', 'string', 'max:160'],
            'address_line1' => ['nullable', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:64'],
            'pin_code' => ['nullable', 'string', 'max:16'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:160'],
            'website' => ['nullable', 'string', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'pan' => ['nullable', 'string', 'max:16'],
            'currency' => ['nullable', 'string', 'size:3'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'invoice_prefix' => ['nullable', 'string', 'max:16'],
            'registration_details' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'settings.early_checkin_charge' => ['nullable', 'numeric', 'min:0'],
            'settings.late_checkout_charge' => ['nullable', 'numeric', 'min:0'],
            'settings.extra_adult_charge_default' => ['nullable', 'numeric', 'min:0'],
            'settings.extra_child_charge_default' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
