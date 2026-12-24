<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTriageProcedureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('triage.record', $this->route('visit')) ?? false;
    }

    /** @return array<string, array<mixed>|string> */
    public function rules(): array
    {
        return [
            'service_id' => ['required', 'uuid'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
