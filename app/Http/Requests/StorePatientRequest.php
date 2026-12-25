<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('patients.create') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $trimmedValues = [];

        foreach ([
            'name',
            'national_id',
            'phone',
            'address',
            'surname',
            'other_names',
            'id_type',
            'phone_alt',
            'nationality',
            'town',
            'occupation',
            'next_of_kin_name',
            'next_of_kin_phone',
            'next_of_kin_relationship',
            'notes',
            'member_number',
        ] as $field) {
            if (is_string($this->input($field))) {
                $trimmedValues[$field] = trim($this->input($field));
            }
        }

        $surname = $trimmedValues['surname'] ?? null;

        if (is_string($surname) && filled($surname)) {
            $otherNames = $trimmedValues['other_names'] ?? '';
            $trimmedValues['name'] = trim($otherNames.' '.$surname);
        }

        $this->merge($trimmedValues);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'surname' => ['required_without:name', 'nullable', 'string', 'max:100'],
            'other_names' => ['required_with:surname', 'nullable', 'string', 'max:150'],
            'name' => ['required', 'string', 'max:255'],
            'sex' => ['required', 'in:female,male,other'],
            'national_id' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['required_without:age_years', 'nullable', 'date', 'before_or_equal:today'],
            'age_years' => ['required_without:date_of_birth', 'nullable', 'integer', 'min:0', 'max:130'],
            'age_estimated' => ['sometimes', 'boolean'],
            'id_type' => ['nullable', 'in:national_id,passport,refugee_id,other'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone_alt' => ['nullable', 'string', 'max:50'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'town' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'next_of_kin_name' => ['nullable', 'string', 'max:255'],
            'next_of_kin_phone' => ['nullable', 'string', 'max:50'],
            'next_of_kin_relationship' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'payer_id' => ['nullable', 'required_with:member_number', 'uuid', Rule::exists('payers', 'id')
                ->where('facility_id', $this->user()->facility_id)->where('type', 'sponsor')->where('is_active', true)],
            'member_number' => ['nullable', 'required_with:payer_id', 'string', 'max:100'],
        ];
    }
}
