<?php

namespace App\Http\Requests;

use App\Models\ClinicalEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClinicalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('consultations.record', $this->route('visit')) ?? false;
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'category' => ['required', Rule::in(ClinicalEntry::CATEGORIES)],
            'body' => ['required', 'string', 'max:2000'],
        ];
    }
}
