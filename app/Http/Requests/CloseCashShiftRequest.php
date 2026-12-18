<?php

namespace App\Http\Requests;

use App\Models\CashShift;
use Illuminate\Foundation\Http\FormRequest;

class CloseCashShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shift = $this->route('shift');
        $branchId = $this->session()->get('branch_id');

        return is_string($branchId)
            && $shift instanceof CashShift
            && $shift->branch_id === $branchId
            && ($this->user()?->can('billing.shift.close') ?? false);
    }

    /**
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'counted_ssp' => ['required', 'string', 'regex:/\A\d{1,10}(?:\.\d{1,2})?\z/'],
            'counted_usd' => ['required', 'string', 'regex:/\A\d{1,10}(?:\.\d{1,2})?\z/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
