<?php

namespace App\Http\Requests\Procurement;

use App\Models\PermohonanPengadaan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexIncomingRequest extends FormRequest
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
            'scope' => ['sometimes', Rule::in(['saya', 'approval_wr2'])],
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'tahun' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'unit' => ['nullable', 'string', 'max:150'],
            'user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,user_id'],
            'email' => ['sometimes', 'nullable', 'email', 'exists:users,email'],
            'prioritas' => [
                'nullable',
                Rule::in(array_keys(PermohonanPengadaan::SLA_HARI)),
            ],
            'urutan' => ['nullable', Rule::in(['terlama', 'terbaru'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('prioritas')) {
            $this->merge([
                'prioritas' => strtolower(trim((string) $this->input('prioritas'))),
            ]);
        }

        if ($this->filled('kategori')) {
            $this->merge([
                'kategori' => strtolower(trim((string) $this->input('kategori'))),
            ]);
        }
    }
}
