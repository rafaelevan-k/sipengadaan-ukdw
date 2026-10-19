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
        $banks = config('payment_banks');
        $bank = is_string($this->input('nama_bank')) ? ($banks[$this->input('nama_bank')] ?? null) : null;
        $minDigits = $bank['min_digits'] ?? 7;
        $maxDigits = $bank['max_digits'] ?? 20;
        $fileRules = [
            'file',
            'mimes:pdf',
            'mimetypes:application/pdf',
            'max:3072',
        ];

        return [
            'pembayaran_id' => ['prohibited'],
            'invoice_id' => ['required', 'integer', 'exists:invoice,invoice_id'],
            'nama_bank' => ['required', 'string', Rule::in(array_keys($banks))],
            'no_rekening' => [
                'bail', 'required', 'string',
                "regex:/\\A[0-9]{{$minDigits},{$maxDigits}}\\z/",
                'not_regex:/\A0+\z/',
            ],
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
            'nama_bank.required' => 'Nama bank wajib dipilih.',
            'nama_bank.in' => 'Pilih bank yang tersedia dalam daftar.',
            'no_rekening.required' => 'Nomor rekening wajib diisi.',
            'no_rekening.string' => 'Nomor rekening harus dikirim sebagai teks berisi angka.',
            'no_rekening.regex' => 'Nomor rekening harus berisi angka dengan panjang sesuai bank yang dipilih.',
            'no_rekening.not_regex' => 'Nomor rekening tidak boleh berisi angka nol saja.',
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
