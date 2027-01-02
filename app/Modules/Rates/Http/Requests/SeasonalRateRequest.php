<?php

namespace App\Modules\Rates\Http\Requests;

use App\Modules\Core\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SeasonalRateRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'adjustment_percent' => ['required', 'numeric', 'min:-90', 'max:500'],
        ];
    }
}
