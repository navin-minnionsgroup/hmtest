<?php

namespace App\Modules\Rates\Http\Requests;

use App\Modules\Core\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RatePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('rates.manage');
    }

    public function rules(): array
    {
        $propertyId = TenantContext::$propertyId;

        return [
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:32', Rule::unique('rate_plans', 'code')->where('property_id', $propertyId)->ignore($this->route('plan')?->id)],
            'room_type_id' => ['nullable', 'integer', Rule::exists('room_types', 'id')->where('property_id', $propertyId)],
            'meal_plan' => ['nullable', 'string', 'in:room_only,bed_and_breakfast,half_board,full_board,all_inclusive'],
            'is_refundable' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'cancellation_policy' => ['nullable', 'string'],
        ];
    }
}
