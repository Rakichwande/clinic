<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreConsultationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('consultations.record', $this->route('visit')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'history' => ['nullable', 'string', 'max:5000'],
            'examination' => ['nullable', 'string', 'max:5000'],
            'assessment' => ['nullable', 'string', 'max:5000'],
            'plan' => ['nullable', 'string', 'max:5000'],
            'diagnoses' => ['sometimes', 'array', 'max:10'],
            'diagnoses.*' => ['required', 'array:diagnosis,icd_code,type'],
            'diagnoses.*.diagnosis' => ['required', 'string', 'max:1000'],
            'diagnoses.*.icd_code' => ['nullable', 'string', Rule::exists('icd11_codes', 'code')],
            'diagnoses.*.type' => ['required', 'in:provisional,confirmed'],
        ];
    }
}
