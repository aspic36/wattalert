<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMeterRequest extends FormRequest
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
            'meter_number' => ['required', 'string', 'max:20', 'unique:meters,meter_number', 'regex:/^[0-9]{6,20}$/'],
            'label' => ['required', 'string', 'max:100'],
            'usage_type' => ['required', Rule::in(['domicile', 'boutique', 'restaurant', 'atelier', 'autre'])],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('meter_number')) {
            $this->merge([
                'meter_number' => preg_replace('/[\s.-]/', '', (string) $this->input('meter_number')),
            ]);
        }
    }
}
