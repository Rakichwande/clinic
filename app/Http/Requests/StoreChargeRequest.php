<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreChargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('charges.create', $this->route('visit')) ?? false;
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
            'service_id' => [
                'required',
                'uuid',
                Rule::exists('services', 'id')
                    ->where('facility_id', $facilityId)
                    ->where('is_active', true)
                    ->where('category', 'consultation'),
            ],
        ];
    }
}
