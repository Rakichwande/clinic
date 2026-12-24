<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CollectSampleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('laboratory.collect', $this->route('order')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'specimen' => ['nullable', 'string', 'max:60'],
            'collected_at' => ['nullable', 'date', 'before_or_equal:+5 minutes'],
            'received_at' => ['nullable', 'date', 'after_or_equal:collected_at'],
            'turnaround_time' => ['nullable', 'integer', 'min:1', 'max:10000', 'required_with:turnaround_unit'],
            'turnaround_unit' => ['nullable', 'in:minutes,hours,days', 'required_with:turnaround_time'],
            'condition' => ['nullable', 'string', 'max:120'],
            'tag' => ['nullable', 'string', 'max:60'],
        ];
    }
}
