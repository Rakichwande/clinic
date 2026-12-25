<?php

namespace App\Http\Requests;

use App\Models\PatientMembership;
use App\Models\Payer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreVisitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('visits.create', $this->route('patient')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<mixed>|string>
     */
    /** Only an emergency is sent to triage from reception; everyone else waits on the queue. */
    protected function prepareForValidation(): void
    {
        if (! $this->boolean('emergency')) {
            $this->merge(['triage_room_id' => null]);
        }
    }

    public function rules(): array
    {
        $facilityId = $this->user()->facility_id;

        return [
            'payer_id' => [
                'nullable',
                'uuid',
                Rule::exists('payers', 'id')
                    ->where('facility_id', $facilityId)
                    ->where('is_active', true),
            ],
            'member_number' => ['nullable', 'string', 'max:100'],
            'emergency' => ['required', 'boolean'],
            'triage_room_id' => [
                'nullable',
                'uuid',
                Rule::exists('rooms', 'id')
                    ->where('facility_id', $facilityId)
                    ->where('branch_id', (string) $this->session()->get('branch_id'))
                    ->where('type', 'triage')
                    ->where('is_active', true),
            ],
            'service_id' => [
                'nullable',
                'uuid',
                Rule::exists('services', 'id')
                    ->where('facility_id', $facilityId)
                    ->where('is_active', true)
                    ->where('category', 'consultation'),
            ],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // Emergencies are never held up for paperwork.
                if (! $this->boolean('emergency') && ! $this->filled('member_number') && $this->filled('payer_id')
                    && Payer::query()->whereKey($this->input('payer_id'))->value('type') === 'sponsor'
                    && ! PatientMembership::query()
                        ->where('patient_id', $this->route('patient')->id)
                        ->where('payer_id', $this->input('payer_id'))
                        ->exists()) {
                    $validator->errors()->add('member_number', 'Enter the insurance member number.');
                }

                // An emergency must never sit unassigned where triage cannot see it.
                if ($this->boolean('emergency') && ! $this->filled('triage_room_id')) {
                    $validator->errors()->add('triage_room_id', 'Choose the triage room for an emergency.');
                }

                if ($validator->errors()->isNotEmpty() || $this->boolean('emergency') || $this->filled('service_id')) {
                    return;
                }

                $insured = $this->filled('payer_id') && Payer::query()
                    ->whereKey($this->input('payer_id'))
                    ->value('type') === 'sponsor';

                if (! $insured) {
                    $validator->errors()->add('service_id', 'Choose the consultation fee: cash patients pay it before triage.');
                }
            },
        ];
    }
}
