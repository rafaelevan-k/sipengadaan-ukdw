<?php

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyDamageReportRequest extends FormRequest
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
            'verifikasi_id' => ['prohibited'],
            'user_id' => ['nullable', 'integer', 'exists:users,user_id'],
            'hasil' => [
                'required',
                'string',
                Rule::in(['rusak', 'tidak_rusak', 'perlu_pengecekan_ulang']),
            ],
            'catatan' => ['required', 'string', 'max:5000'],
            'verifikasi_tgl' => ['required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'verifikasi_id.prohibited' => 'ID internal verifikasi tidak boleh diisi.',
            'hasil.in' => 'Hasil verifikasi tidak valid.',
            'catatan.required' => 'Catatan verifikasi wajib diisi.',
            'verifikasi_tgl.date_format' => 'Tanggal verifikasi harus menggunakan format YYYY-MM-DD.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->filled('hasil')) {
            $result = strtolower(trim((string) $this->input('hasil')));
            $payload['hasil'] = match ($result) {
                'rusak', 'terverifikasi rusak', 'terverifikasi_rusak' => 'rusak',
                'tidak rusak', 'tidak_rusak' => 'tidak_rusak',
                'perlu pengecekan ulang', 'perlu_pengecekan_ulang' => 'perlu_pengecekan_ulang',
                default => $result,
            };
        }

        if (! $this->filled('verifikasi_tgl') && $this->filled('tanggalVerifikasi')) {
            $payload['verifikasi_tgl'] = $this->input('tanggalVerifikasi');
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }
}
