<?php

namespace App\Modules\Rooms\Http\Requests;

use App\Modules\Core\TenantContext;
use App\Modules\Rooms\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        $room = $this->route('room');
        if ($room instanceof Room) {
            return $this->user()->can('update', $room);
        }

        return $this->user()->hasPermission('rooms.manage');
    }

    public function rules(): array
    {
        $propertyId = TenantContext::$propertyId ?? $this->input('property_id');

        return [
            'room_type_id' => ['required', 'integer', Rule::exists('room_types', 'id')->where('tenant_id', $this->user()->tenant_id)->where('property_id', $propertyId)],
            'room_number' => ['required', 'string', 'max:32', Rule::unique('rooms', 'room_number')->where('property_id', $propertyId)->ignore($this->route('room')?->id)],
            'floor' => ['nullable', 'string', 'max:32'],
            'building' => ['nullable', 'string', 'max:64'],
            'occupancy_status' => ['nullable', Rule::in(Room::OCCUPANCY_STATUSES)],
            'housekeeping_status' => ['nullable', Rule::in(Room::HOUSEKEEPING_STATUSES)],
            'maintenance_status' => ['nullable', Rule::in(['ok', 'out_of_order', 'under_maintenance'])],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
