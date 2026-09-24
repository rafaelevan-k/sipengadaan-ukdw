<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:72'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email', $this->input('username'));

        if ($email !== null) {
            $this->merge(['email' => trim((string) $email)]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Email harus memiliki format yang valid.',
            'password.required' => 'Password wajib diisi.',
        ];
    }
}
