<?php

namespace App\Http\Requests\Procurement;

use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertInvoiceRequest extends FormRequest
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
        $invoice = $this->route('invoice');
        $uniqueNumber = Rule::unique('invoice', 'invoice_nomor');
        $uniquePurchase = Rule::unique('invoice', 'pembelian_id');
        $fileRules = [
            'file',
            'mimes:pdf',
            'mimetypes:application/pdf',
            'max:3072',
        ];

        if ($invoice instanceof Invoice) {
            $uniqueNumber->ignore($invoice->invoice_id, 'invoice_id');
            $uniquePurchase->ignore($invoice->invoice_id, 'invoice_id');
        }

        return [
            'invoice_id' => ['prohibited'],
            'pembelian_id' => [
                'required',
                'integer',
                Rule::exists('pembelian', 'pembelian_id')
                    ->where(fn ($query) => $query->whereNotIn('pembelian_status', ['dibatalkan', 'Dibatalkan'])),
                $uniquePurchase,
            ],
            'invoice_nomor' => ['required', 'string', 'max:100', $uniqueNumber],
            'tgl' => ['required', 'date_format:Y-m-d'],
            'tgl_jatuh_tempo' => ['required', 'date_format:Y-m-d', 'after_or_equal:tgl'],
            'total' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'invoice_file' => $invoice instanceof Invoice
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
            'invoice_id.prohibited' => 'ID internal invoice tidak boleh diisi atau diubah.',
            'pembelian_id.exists' => 'Pembelian tidak ditemukan atau sudah dibatalkan.',
            'pembelian_id.unique' => 'Pembelian ini sudah memiliki invoice. Gunakan Edit Invoice untuk memperbarui invoice yang ada.',
            'invoice_nomor.unique' => 'Nomor invoice sudah terdaftar.',
            'tgl.date_format' => 'Tanggal upload invoice harus menggunakan format YYYY-MM-DD.',
            'tgl_jatuh_tempo.date_format' => 'Tanggal jatuh tempo harus menggunakan format YYYY-MM-DD.',
            'tgl_jatuh_tempo.after_or_equal' => 'Tanggal jatuh tempo tidak boleh sebelum tanggal upload invoice.',
            'total.decimal' => 'Total invoice maksimal memiliki dua angka desimal.',
            'invoice_file.required' => 'Lampiran invoice wajib diunggah.',
            'invoice_file.file' => 'Lampiran invoice harus berupa file.',
            'invoice_file.mimes' => 'Lampiran invoice hanya boleh berformat PDF.',
            'invoice_file.mimetypes' => 'Lampiran invoice harus berupa dokumen PDF yang valid.',
            'invoice_file.max' => 'Ukuran lampiran invoice maksimal 3 MB.',
        ];
    }
}
