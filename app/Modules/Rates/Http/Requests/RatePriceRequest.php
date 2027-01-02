<?php

namespace App\Modules\Rates\Http\Requests;

use App\Modules\Core\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RatePriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('rates.manage');
    }

    public function rules(): array
    {
        $propertyId = TenantContext::$propertyId;

        return [
            'rate_plan_id' => ['required', 'integer', Rule::exists('rate_plans', 'id')->where('property_id', $propertyId)],
            'room_type_id' => ['required', 'integer', Rule::exists('room_types', 'id')->where('property_id', $propertyId)],
            'valid_from' => ['required', 'date'],
            'valid_to' => ['required', 'date', 'after_or_equal:valid_from'],
            'amount' => ['required', 'numeric', 'min:0'],
        ];
    }
}
