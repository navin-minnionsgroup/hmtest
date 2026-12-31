<?php

namespace App\Modules\Properties\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WizardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('settings.manage') && $this->user()->tenant_id;
    }

    public function rules(): array
    {
        return [
            // Step 1 — flat property fields (same names as the shared property form).
            'code' => ['required', 'string', 'max:32', Rule::unique('properties', 'code')->where('tenant_id', $this->user()->tenant_id)],
            'name' => ['required', 'string', 'max:160'],
            'legal_name' => ['nullable', 'string'],
            'address_line1' => ['nullable', 'string'],
            'address_line2' => ['nullable', 'string'],
            'city' => ['nullable', 'string'],
            'state' => ['nullable', 'string'],
            'pin_code' => ['nullable', 'string'],
            'country' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'email' => ['nullable', 'email'],
            'website' => ['nullable', 'string'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'pan' => ['nullable', 'string', 'max:16'],
            'currency' => ['nullable', 'string', 'size:3'],
            'timezone' => ['nullable', 'string'],
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'invoice_prefix' => ['nullable', 'string', 'max:16'],
            'registration_details' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'settings.early_checkin_charge' => ['nullable', 'numeric', 'min:0'],
            'settings.late_checkout_charge' => ['nullable', 'numeric', 'min:0'],
            'settings.extra_adult_charge_default' => ['nullable', 'numeric', 'min:0'],
            'settings.extra_child_charge_default' => ['nullable', 'numeric', 'min:0'],
            'settings.aiosell_settings.enabled' => ['nullable', 'boolean'],
            'settings.aiosell_settings.property_id' => ['nullable', 'string', 'max:120'],
            'room_types' => ['nullable', 'array'],
            'room_types.*.name' => ['nullable', 'string', 'max:120'],
            'room_types.*.code' => ['nullable', 'string', 'max:32'],
            'room_types.*.description' => ['nullable', 'string'],
            'room_types.*.max_occupancy' => ['nullable', 'integer', 'min:1'],
            'room_types.*.adult_capacity' => ['nullable', 'integer', 'min:0'],
            'room_types.*.child_capacity' => ['nullable', 'integer', 'min:0'],
            'room_types.*.base_occupancy' => ['nullable', 'integer', 'min:0'],
            'room_types.*.bed_configuration' => ['nullable', 'string'],
            'room_types.*.base_rate' => ['nullable', 'numeric', 'min:0'],
            'room_types.*.extra_adult_charge' => ['nullable', 'numeric', 'min:0'],
            'room_types.*.extra_child_charge' => ['nullable', 'numeric', 'min:0'],
            'rooms' => ['nullable', 'array'],
            'rooms.*.room_number' => ['nullable', 'string', 'max:32'],
            'rooms.*.room_type_code' => ['nullable', 'string'],
            'rooms.*.floor' => ['nullable', 'string', 'max:32'],
            'rooms.*.building' => ['nullable', 'string', 'max:64'],
            'taxes' => ['nullable', 'array'],
            'taxes.*.name' => ['nullable', 'string'],
            'taxes.*.rate_percent' => ['nullable', 'numeric', 'min:0'],
            'taxes.*.sac_code' => ['nullable', 'string'],
            'taxes.*.amount_from' => ['nullable', 'numeric', 'min:0'],
            'taxes.*.amount_to' => ['nullable', 'numeric', 'min:0'],
            'taxes.*.effective_from' => ['nullable', 'date'],
            'users' => ['nullable', 'array'],
            'users.*.name' => ['nullable', 'string'],
            'users.*.email' => ['nullable', 'email'],
            'users.*.password' => ['nullable', 'string', 'min:8'],
            'users.*.role_slug' => ['nullable', 'string', 'exists:roles,slug'],
        ];
    }
}
