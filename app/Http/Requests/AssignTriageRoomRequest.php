<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AssignTriageRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return is_string($this->session()->get('branch_id'))
            && ($this->user()?->can('queue.send', $this->route('visit')) ?? false);
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'room_id' => ['present', 'nullable', 'uuid'],
            'skip_reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
