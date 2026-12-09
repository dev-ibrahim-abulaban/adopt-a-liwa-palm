<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdoptionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'plan_id' => ['required', 'integer'],
            // Name and email come from the adopter's account.
            'visitor_phone' => ['nullable', 'string', 'max:40'],
            'gift_for' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            // Honeypot: real visitors leave it empty.
            'website' => ['prohibited'],
        ];
    }
}
