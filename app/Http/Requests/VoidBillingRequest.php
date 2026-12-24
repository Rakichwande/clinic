<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VoidBillingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active === true
            && $this->user()->hasPermissionTo('billing.void_item');
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'max:1000']];
    }
}
