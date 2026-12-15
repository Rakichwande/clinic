<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('visits.create', $this->route('patient')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $facilityId = $this->user()->facility_id;

        return [
            'payer_id' => [
                'nullable',
                'uuid',
                Rule::exists('payers', 'id')
                    ->where('facility_id', $facilityId)
                    ->where('is_active', true),
            ],
            'emergency' => ['required', 'boolean'],
            'service_id' => [
                'nullable',
                'uuid',
                Rule::exists('services', 'id')
                    ->where('facility_id', $facilityId)
                    ->where('is_active', true)
                    ->where('category', 'consultation'),
            ],
        ];
    }
}
