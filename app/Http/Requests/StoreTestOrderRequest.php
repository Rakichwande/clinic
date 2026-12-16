<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTestOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('orders.create', $this->route('visit')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'service_id' => [
                'required',
                'uuid',
                Rule::exists('services', 'id')
                    ->where('facility_id', $this->user()->facility_id)
                    ->where('is_active', true)
                    ->where('category', 'laboratory'),
            ],
            'clinical_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
