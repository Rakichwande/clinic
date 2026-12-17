<?php

namespace App\Http\Requests;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLabResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order instanceof Order
            && ($this->user()?->can('laboratory.results.enter', $order) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $order = $this->route('order');
        $user = $this->user();

        if (! $order instanceof Order || ! $user instanceof User) {
            return [];
        }

        return [
            'component_id' => [
                'required',
                'uuid',
                Rule::exists('test_components', 'id')
                    ->where('facility_id', $user->facility_id)
                    ->where('service_id', $order->service_id)
                    ->where('is_active', true),
            ],
            'result_value' => ['required', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
