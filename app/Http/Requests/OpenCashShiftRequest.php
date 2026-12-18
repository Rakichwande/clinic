<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpenCashShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('billing.shift.open') ?? false;
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'opening_ssp' => ['required', 'string', 'regex:/\A\d{1,10}(?:\.\d{1,2})?\z/'],
            'opening_usd' => ['required', 'string', 'regex:/\A\d{1,10}(?:\.\d{1,2})?\z/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
