<?php

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmDistributionReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Identity fields are temporary demo selectors while backend auth/RBAC is
     * not active. Once auth is enabled, the service prioritises the session.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,user_id'],
            'email' => ['sometimes', 'nullable', 'email', 'exists:users,email'],
        ];
    }
}
