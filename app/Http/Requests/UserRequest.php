<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $target = $this->route('user');
        $isUpdate = $target instanceof User;

        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required', 'email:rfc', 'max:190',
                Rule::unique('users', 'email')->ignore($isUpdate ? $target->id : null),
            ],
            'role' => ['required', Rule::enum(Role::class)],
            'is_active' => ['required', 'boolean'],
            'password' => [$isUpdate ? 'nullable' : 'required', 'string', Password::min(8)],
            // Resepsionis wajib punya minimal satu properti.
            'property_ids' => [
                Rule::requiredIf(fn () => $this->input('role') === Role::Resepsionis->value),
                'array',
            ],
            'property_ids.*' => ['integer', Rule::exists('properties', 'id')],
        ];
    }

    /** @return array<int, \Closure(Validator): void> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $target = $this->route('user');

                // Cegah owner mengunci dirinya sendiri.
                if ($target instanceof User && $target->is($this->user())) {
                    if ($this->input('role') !== Role::Owner->value) {
                        $validator->errors()->add('role', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
                    }
                    if (! $this->boolean('is_active')) {
                        $validator->errors()->add('is_active', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
                    }
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'email' => 'email',
            'role' => 'peran',
            'password' => 'kata sandi',
            'property_ids' => 'properti',
        ];
    }
}
