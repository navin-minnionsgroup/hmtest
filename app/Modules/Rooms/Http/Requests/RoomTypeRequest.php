<?php

namespace App\Modules\Rooms\Http\Requests;

use App\Modules\Core\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('rooms.view') || $this->user()->hasPermission('rooms.manage');
    }

    public function rules(): array
    {
        $propertyId = TenantContext::$propertyId;

        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:32', Rule::unique('room_types', 'code')->where('property_id', $propertyId)->ignore($this->route('room_type')?->id)],
            'description' => ['nullable', 'string'],
            'max_occupancy' => ['nullable', 'integer', 'min:1', 'max:20'],
            'adult_capacity' => ['nullable', 'integer', 'min:0'],
            'child_capacity' => ['nullable', 'integer', 'min:0'],
            'base_occupancy' => ['nullable', 'integer', 'min:0'],
            'bed_configuration' => ['nullable', 'string', 'max:120'],
            'base_rate' => ['nullable', 'numeric', 'min:0'],
            'extra_adult_charge' => ['nullable', 'numeric', 'min:0'],
            'extra_child_charge' => ['nullable', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
