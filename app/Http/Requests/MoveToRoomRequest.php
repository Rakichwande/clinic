<?php

namespace App\Http\Requests;

use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MoveToRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return is_string($this->session()->get('branch_id'))
            && ($this->user()?->can('triage.record', $this->route('visit')) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $facilityId = $this->user()->facility_id;
        $branchId = $this->session()->get('branch_id');

        return [
            'room_id' => [
                'required',
                'uuid',
                Rule::exists('rooms', 'id')->where(
                    fn (QueryBuilder $query): QueryBuilder => $query
                        ->where('facility_id', $facilityId)
                        ->where('branch_id', $branchId)
                        ->where('type', 'consultation')
                        ->where('is_active', true),
                ),
            ],
        ];
    }
}
