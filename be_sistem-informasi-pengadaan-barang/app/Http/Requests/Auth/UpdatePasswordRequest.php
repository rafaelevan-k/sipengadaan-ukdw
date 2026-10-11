<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'current_password' => [$this->user()?->password_reset_required ? 'nullable' : 'required', 'string', 'max:72'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->user()?->password_reset_required) {
                return;
            }
            if ($validator->errors()->has('current_password')) {
                return;
            }

            $user = $this->user();

            if (! $user instanceof User || ! Hash::check((string) $this->input('current_password'), $user->password)) {
                $validator->errors()->add(
                    'current_password',
                    'Kata sandi saat ini tidak sesuai.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal terdiri dari 8 karakter.',
            'password.max' => 'Kata sandi baru maksimal terdiri dari 72 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru belum sama.',
        ];
    }
}
