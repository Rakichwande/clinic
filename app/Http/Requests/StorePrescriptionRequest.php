<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('prescriptions.create', $this->route('visit')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source' => ['required', 'in:stock,external'],
            'product_id' => [
                'exclude_unless:source,stock',
                'required',
                'uuid',
                Rule::exists('products', 'id')
                    ->where('facility_id', $this->user()->facility_id)
                    ->where('is_active', true),
            ],
            'external_name' => [
                'exclude_unless:source,external',
                'required',
                'string',
                'max:255',
            ],
            'dose' => ['required', 'string', 'max:100'],
            'route' => ['required', 'string', 'max:50'],
            'frequency' => ['required', 'string', 'max:100'],
            'duration' => ['required', 'string', 'max:100'],
            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
                'max:999999999.999',
            ],
            'instructions' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
