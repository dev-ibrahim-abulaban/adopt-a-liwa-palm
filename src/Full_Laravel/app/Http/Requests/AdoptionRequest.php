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
            'visitor_name' => ['required', 'string', 'max:120'],
            'visitor_email' => ['nullable', 'required_without:visitor_phone', 'email', 'max:200'],
            'visitor_phone' => ['nullable', 'required_without:visitor_email', 'string', 'max:40'],
            'gift_for' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            // Honeypot: real visitors leave it empty.
            'website' => ['prohibited'],
        ];
    }
}
