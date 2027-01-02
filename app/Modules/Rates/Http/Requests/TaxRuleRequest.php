<?php

namespace App\Modules\Rates\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TaxRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasPermission('rates.manage');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'tax_type' => ['nullable', 'string', 'in:gst,vat,service_charge'],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'sac_code' => ['nullable', 'string', 'max:16'],
            'applies_to' => ['required', 'string', 'in:room,restaurant,all'],
            'amount_from' => ['nullable', 'numeric', 'min:0'],
            'amount_to' => ['nullable', 'numeric', 'min:0', 'gte:amount_from'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
