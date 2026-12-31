<?php

namespace App\Modules\Guests\Http\Requests;

use App\Modules\Guests\Models\Guest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $guest = $this->route('guest');

        return $guest instanceof Guest
            ? $this->user()->can('update', $guest)
            : $this->user()->can('create', Guest::class);
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['nullable', 'string', 'max:120'],
            'mobile' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:160'],
            'address_line1' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'max:64'],
            'nationality' => ['nullable', 'string', 'max:64'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'preferences' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'corporate_affiliation' => ['nullable', 'string', 'max:160'],
            'guest_type' => ['nullable', Rule::in(['individual', 'corporate', 'agent'])],
        ];
    }
}
