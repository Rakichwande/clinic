<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class SubmitLabReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order instanceof Order
            && ($this->user()?->can('laboratory.results.enter', $order) ?? false)
            && ($this->boolean('partial') || $this->user()->can('laboratory.results.approve', $order));
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'partial' => ['required', 'boolean'],
            'rows' => ['required', 'array', 'max:100'],
            'rows.*.component_id' => ['required', 'uuid', 'distinct'],
            'rows.*.value' => ['nullable', 'string', 'max:5000'],
            'rows.*.interpretation' => ['nullable', 'in:positive,negative,normal,low,high'],
            'rows.*.is_anomalous' => ['boolean'],
        ];
    }
}
