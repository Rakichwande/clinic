<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreVitalsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('triage.record', $this->route('visit')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'temperature_c' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'pulse_rate' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'respiratory_rate' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'systolic_bp' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'diastolic_bp' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'oxygen_saturation' => ['nullable', 'integer', 'min:0', 'max:100'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'height_cm' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'pain_score' => ['nullable', 'integer', 'min:0', 'max:10'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $measurements = [
                    'temperature_c',
                    'pulse_rate',
                    'respiratory_rate',
                    'systolic_bp',
                    'diastolic_bp',
                    'oxygen_saturation',
                    'weight_kg',
                    'height_cm',
                    'pain_score',
                ];

                foreach ($measurements as $measurement) {
                    if ($this->filled($measurement)) {
                        return;
                    }
                }

                $validator->errors()->add('vitals', 'Record at least one vital measurement.');
            },
        ];
    }
}
