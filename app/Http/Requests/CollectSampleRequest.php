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
        return [];
    }
}
