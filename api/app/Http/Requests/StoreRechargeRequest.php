<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRechargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount_kwh' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'recharged_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }
}
