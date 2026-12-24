<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLabTestsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('orders.create', $this->route('visit')) ?? false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'service_ids' => ['required', 'array', 'min:1', 'max:30'],
            'service_ids.*' => [
                'required',
                'uuid',
                'distinct',
                Rule::exists('services', 'id')
                    ->where('facility_id', $this->user()->facility_id)
                    ->where('is_active', true)
                    ->where('category', 'laboratory'),
            ],
        ];
    }
}
