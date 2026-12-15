<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('patients.create') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $trimmedValues = [];

        foreach (['name', 'national_id', 'phone', 'address'] as $field) {
            if (is_string($this->input($field))) {
                $trimmedValues[$field] = trim($this->input($field));
            }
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
            'name' => ['required', 'string', 'max:255'],
            'sex' => ['nullable', 'string', 'max:20'],
            'national_id' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'age_years' => ['nullable', 'integer', 'min:0', 'max:130'],
            'age_estimated' => ['sometimes', 'boolean'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
