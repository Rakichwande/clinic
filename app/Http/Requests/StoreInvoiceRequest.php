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
            'currency' => ['required', 'string', 'in:SSP,USD'],
        ];
    }
}
