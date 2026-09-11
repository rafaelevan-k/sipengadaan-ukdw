<?php

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideIncomingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'keputusan' => ['required', Rule::in(['disetujui', 'ditolak', 'revisi'])],
            'user_id' => ['nullable', 'integer', 'exists:users,user_id'],
            'perlu_approval_wr2' => ['sometimes', 'boolean'],
            'catatan' => ['required_if:keputusan,ditolak', 'nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $decision = strtolower(trim((string) $this->input('keputusan')));

        $this->merge([
            'keputusan' => match ($decision) {
                'approve', 'setuju' => 'disetujui',
                'reject', 'tolak' => 'ditolak',
                'revision' => 'revisi',
                default => $decision,
            },
        ]);

        if (is_string($this->input('catatan'))) {
            $this->merge([
                'catatan' => trim($this->input('catatan')),
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keputusan.in' => 'Keputusan harus berupa approve, tolak, atau revisi.',
            'user_id.exists' => 'User pemberi keputusan tidak ditemukan.',
            'catatan.required' => 'Alasan penolakan wajib diisi.',
        ];
    }
}
