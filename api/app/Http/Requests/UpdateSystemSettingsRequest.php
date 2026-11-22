<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSystemSettingsRequest extends FormRequest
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
            'info_pct' => ['sometimes', 'integer', 'min:51', 'max:99'],
            'warning_pct' => ['sometimes', 'integer', 'min:11', 'max:49'],
            'urgent_pct' => ['sometimes', 'integer', 'min:6', 'max:24'],
            'critical_pct' => ['sometimes', 'integer', 'min:1', 'max:5'],
            'daily_reminder_time' => ['sometimes', 'date_format:H:i'],
            'forecast_window_days' => ['sometimes', Rule::in([7, 14, 30])],
            'sync_frequency_minutes' => ['sometimes', 'integer', 'min:1', 'max:1440'],
            'simulation_profile' => ['sometimes', Rule::in(['low', 'medium', 'high'])],
            'notifications_enabled' => ['sometimes', 'boolean'],
            'show_simulation_badge' => ['sometimes', 'boolean'],
            'firebase_project_id' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
