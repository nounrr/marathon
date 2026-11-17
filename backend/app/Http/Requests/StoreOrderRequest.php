<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:12'],
            'items.*.race_id' => ['required', 'string'],
            'items.*.participant_id' => ['required', 'string'],
            'items.*.tshirt_size' => ['nullable', Rule::in(['XS', 'S', 'M', 'L', 'XL', 'XXL', '6A', '8A', '10A', '12A'])],
            'items.*.target_time' => ['nullable', 'regex:/^\d{1,2}:[0-5]\d(:[0-5]\d)?$/'],
            'items.*.options' => ['nullable', 'array'],
            'items.*.options.*' => ['string'],
            'items.*.parental_consent' => ['nullable', 'boolean'],
            'items.*.parental_consent_name' => ['nullable', 'string', 'max:160'],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'accept_terms' => ['accepted'],
        ];
    }
}
