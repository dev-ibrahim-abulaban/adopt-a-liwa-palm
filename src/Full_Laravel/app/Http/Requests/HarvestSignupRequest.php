<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class HarvestSignupRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'required_without:phone', 'email', 'max:200'],
            'phone' => ['nullable', 'required_without:email', 'string', 'max:40'],
            'guests' => ['required', 'integer', 'min:1', 'max:20'],
            'adoption' => ['nullable', 'string', 'max:64'],
            'website' => ['prohibited'],
        ];
    }
}
