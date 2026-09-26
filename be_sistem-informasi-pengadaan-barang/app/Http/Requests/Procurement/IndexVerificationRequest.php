<?php

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'hasil' => [
                'nullable',
                'string',
                Rule::in(['rusak', 'tidak_rusak']),
            ],
            'periode' => ['nullable', 'date_format:Y-m'],
            'page' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->filled('hasil')) {
            $result = strtolower(trim((string) $this->input('hasil')));
            $payload['hasil'] = match ($result) {
                'terverifikasi rusak', 'terverifikasi_rusak' => 'rusak',
                'tidak rusak' => 'tidak_rusak',
                'perlu pengecekan ulang' => 'perlu_pengecekan_ulang',
                default => $result,
            };
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }
}
