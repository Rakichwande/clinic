<?php

return [
    /*
     * Add age bands with min_age_years, max_age_years, clinician approval
     * details, and per-vital min/max values. No clinical thresholds are assumed.
     *
     * TRIAGE_DEMO_RANGES=true loads placeholder adult ranges so that red flags
     * can be demonstrated locally. They are NOT clinically approved.
     */
    'vital_reference_ranges' => env('TRIAGE_DEMO_RANGES', false) && in_array(env('APP_ENV'), ['local', 'testing'], true)
        ? [[
            'min_age_years' => 18,
            'max_age_years' => null,
            'approved_by' => 'DEMO ONLY - not clinically approved',
            'approved_at' => 'DEMO ONLY',
            'vitals' => [
                'temperature_c' => ['min' => 36.0, 'max' => 37.5],
                'pulse_rate' => ['min' => 60, 'max' => 100],
                'respiratory_rate' => ['min' => 12, 'max' => 20],
                'systolic_bp' => ['min' => 90, 'max' => 139],
                'diastolic_bp' => ['min' => 60, 'max' => 89],
                'oxygen_saturation' => ['min' => 95],
            ],
        ]]
        : [],
];
