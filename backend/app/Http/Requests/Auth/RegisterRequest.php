<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{8,20}$/', Rule::unique('users', 'phone')],
            'password' => ['required', Password::min(8)],
            'locale' => ['nullable', Rule::in(config('deuxmers.locales'))],
            'country' => ['nullable', 'string', 'size:2'],
            'accept_terms' => ['accepted'],
            'marketing' => ['nullable', 'boolean'],
        ];
    }
}
