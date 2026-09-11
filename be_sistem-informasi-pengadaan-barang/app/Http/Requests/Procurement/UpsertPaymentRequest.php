<?php

namespace App\Http\Requests\Procurement;

use App\Models\Invoice;
use App\Models\Pembayaran;
use Closure;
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
        $payment = $this->route('pembayaran');
        $fileRules = [
            'file',
            'mimes:pdf',
            'mimetypes:application/pdf',
            'max:3072',
        ];

        return [
            'pembayaran_id' => ['prohibited'],
            'invoice_id' => ['required', 'integer', 'exists:invoice,invoice_id'],
            'pembayaran_jenis' => [
                'required',
                'string',
                Rule::in(['dp', 'pelunasan']),
            ],
            'pembayaran_jumlah' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $invoiceId = $this->input('invoice_id');

                    if (! is_numeric($invoiceId)) {
                        return;
                    }

                    $invoice = Invoice::query()->find((int) $invoiceId);

                    if ($invoice !== null && (float) $value > (float) $invoice->total) {
                        $fail('Nominal pembayaran tidak boleh melebihi total invoice.');
                    }
                },
            ],
            'pembayaran_tgl' => ['required', 'date_format:Y-m-d'],
            'pembayaran_status' => [
                'required',
                'string',
                Rule::in(['menunggu', 'diproses', 'berhasil', 'gagal']),
            ],
            'pembayaran_file' => $payment instanceof Pembayaran
                ? ['sometimes', ...$fileRules]
                : ['required', ...$fileRules],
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
            'pembayaran_jenis.in' => 'Jenis pembayaran hanya boleh DP atau pelunasan.',
            'pembayaran_tgl.date_format' => 'Tanggal pembayaran harus menggunakan format YYYY-MM-DD.',
            'pembayaran_status.in' => 'Status pembayaran tidak valid.',
            'pembayaran_file.required' => 'Bukti pembayaran wajib diunggah.',
            'pembayaran_file.file' => 'Bukti pembayaran harus berupa file.',
            'pembayaran_file.mimes' => 'Bukti pembayaran hanya boleh berformat PDF.',
            'pembayaran_file.mimetypes' => 'Bukti pembayaran harus berupa dokumen PDF yang valid.',
            'pembayaran_file.max' => 'Ukuran bukti pembayaran maksimal 3 MB.',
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
            $normalised === 'pelunasan' => 'pelunasan',
            default => $normalised,
        };
    }
}
