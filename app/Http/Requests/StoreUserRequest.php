<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('username'))) {
            $this->merge(['username' => Str::lower(trim($this->input('username')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $facilityId = $this->user()->facility_id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9_.-]+$/',
                Rule::unique('users', 'username')->where('facility_id', $facilityId),
            ],
            'email' => ['nullable', 'email', 'max:255'],
            'role_id' => [
                'required',
                'uuid',
                Rule::exists('roles', 'id')->where(function ($query) use ($facilityId): void {
                    $query->where('facility_id', $facilityId);

                    if (! $this->user()->isAdmin()) {
                        $query->where('name', '!=', Role::ADMIN);
                    }
                }),
            ],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'password_confirmation' => ['required', 'string'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
