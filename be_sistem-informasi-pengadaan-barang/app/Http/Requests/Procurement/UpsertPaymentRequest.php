<?php

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertPaymentRequest extends FormRequest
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
            'pembayaran_id' => ['prohibited'],
            'invoice_id' => ['required', 'integer', 'exists:invoice,invoice_id'],
            'pembayaran_jenis' => [
                'required',
                'string',
                Rule::in(['dp', 'termin', 'pelunasan']),
            ],
            'pembayaran_jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'pembayaran_tgl' => ['required', 'date_format:Y-m-d'],
            'pembayaran_status' => [
                'required',
                'string',
                Rule::in(['menunggu', 'diproses', 'berhasil', 'gagal']),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pembayaran_id.prohibited' => 'ID internal pembayaran tidak boleh diisi atau diubah.',
            'invoice_id.exists' => 'Invoice tidak ditemukan.',
            'pembayaran_jenis.in' => 'Jenis pembayaran harus DP, termin, atau pelunasan.',
            'pembayaran_tgl.date_format' => 'Tanggal pembayaran harus menggunakan format YYYY-MM-DD.',
            'pembayaran_status.in' => 'Status pembayaran tidak valid.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if ($this->filled('pembayaran_jenis')) {
            $payload['pembayaran_jenis'] = $this->normaliseType((string) $this->input('pembayaran_jenis'));
        }

        if ($this->filled('pembayaran_status')) {
            $payload['pembayaran_status'] = strtolower(trim((string) $this->input('pembayaran_status')));
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    private function normaliseType(string $type): string
    {
        $normalised = strtolower(trim($type));

        return match (true) {
            str_starts_with($normalised, 'dp') => 'dp',
            $normalised === 'termin' => 'termin',
            $normalised === 'pelunasan' => 'pelunasan',
            default => $normalised,
        };
    }
}
