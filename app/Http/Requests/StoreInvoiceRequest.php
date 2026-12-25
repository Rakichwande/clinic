<?php

namespace App\Http\Requests;

use App\Models\Visit;
use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $visit = $this->route('visit');
        $branchId = $this->session()->get('branch_id');

        return is_string($branchId)
            && $visit instanceof Visit
            && $visit->branch_id === $branchId
            && ($this->user()?->can('billing.create_invoice', $visit) ?? false);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'selecting' => ['sometimes', 'boolean'],
            'charge_ids' => ['required_if:selecting,1', 'array', 'min:1'],
            'charge_ids.*' => ['uuid'],
            'claim_id' => ['nullable', 'string', 'max:100'],
            'currency' => ['required', 'string', 'in:SSP,USD'],
        ];
    }
}
