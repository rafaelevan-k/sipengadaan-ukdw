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
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:72'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $username = $this->input('username', $this->input('nik'));

        if ($username !== null) {
            $this->merge(['username' => trim((string) $username)]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.required' => 'NIK wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ];
    }
}
