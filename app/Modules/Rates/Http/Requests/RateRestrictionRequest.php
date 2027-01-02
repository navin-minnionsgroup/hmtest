<?php

namespace App\Modules\Rates\Http\Requests;

use App\Modules\Core\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RateRestrictionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('rates.manage');
    }

    public function rules(): array
    {
        $propertyId = TenantContext::$propertyId;

        return [
            'rate_plan_id' => ['nullable', 'integer', Rule::exists('rate_plans', 'id')->where('property_id', $propertyId)],
            'room_type_id' => ['nullable', 'integer', Rule::exists('room_types', 'id')->where('property_id', $propertyId)],
            'applies_on' => ['required', 'date'],
            'stop_sell' => ['nullable', 'boolean'],
            'closed_on_arrival' => ['nullable', 'boolean'],
            'closed_on_departure' => ['nullable', 'boolean'],
            'min_stay' => ['nullable', 'integer', 'min:1', 'max:365'],
            'max_stay' => ['nullable', 'integer', 'min:1', 'max:365', 'gte:min_stay'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if (! $this->boolean('stop_sell') && ! $this->boolean('closed_on_arrival')
                && ! $this->boolean('closed_on_departure') && blank($this->input('min_stay'))
                && blank($this->input('max_stay'))) {
                $validator->errors()->add('applies_on', 'Set at least one restriction (stop-sell, closed arrival/departure, min/max stay).');
            }
        });
    }
}
