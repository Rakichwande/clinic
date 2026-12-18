<?php

namespace App\Http\Requests;

use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');
        $branchId = $this->session()->get('branch_id');

        return is_string($branchId)
            && $invoice instanceof Invoice
            && $invoice->branch_id === $branchId
            && ($this->user()?->can('billing.take_payment', $invoice) ?? false);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'method' => ['required', 'string', 'in:cash,mobile_money'],
            'currency' => ['required', 'string', 'in:SSP,USD'],
            'amount' => ['required', 'string', 'regex:/\A\d{1,10}(?:\.\d{1,2})?\z/'],
            'idempotency_key' => ['required', 'uuid'],
            'reference' => ['required_if:method,mobile_money', 'nullable', 'string', 'max:255'],
        ];
    }
}
