<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAlertSettingsRequest extends FormRequest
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
            'info_pct' => ['required', 'integer', 'min:6', 'max:99'],
            'warning_pct' => ['required', 'integer', 'min:5', 'max:98'],
            'urgent_pct' => ['required', 'integer', 'min:2', 'max:97'],
            'critical_pct' => ['required', 'integer', 'min:1', 'max:96'],
            'daily_reminder_time' => ['required', 'date_format:H:i'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $values = [
                    'info_pct' => $this->integer('info_pct'),
                    'warning_pct' => $this->integer('warning_pct'),
                    'urgent_pct' => $this->integer('urgent_pct'),
                    'critical_pct' => $this->integer('critical_pct'),
                ];

                if (! ($values['info_pct'] > $values['warning_pct']
                    && $values['warning_pct'] > $values['urgent_pct']
                    && $values['urgent_pct'] > $values['critical_pct'])) {
                    $validator->errors()->add(
                        'thresholds',
                        'Les seuils doivent être décroissants : information > avertissement > urgent > critique.',
                    );
                }
            },
        ];
    }
}
