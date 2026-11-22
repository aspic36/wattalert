<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminSimulatorActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('action') !== null) {
            $this->merge(['action' => $this->route('action')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['recharge', 'advance-day', 'force', 'reset', 'profile'])],
            'percent' => ['required_if:action,force', 'nullable', 'numeric', 'min:0', 'max:100'],
            'amount_kwh' => ['nullable', 'numeric', 'gt:0'],
            'profile' => ['required_if:action,profile', 'nullable', Rule::in(['low', 'medium', 'high'])],
            'evening_peak' => ['nullable', 'boolean'],
            'noise_pct' => ['nullable', 'integer', 'min:0', 'max:50'],
            'speed_factor' => ['nullable', 'integer', 'min:1', 'max:1440'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
