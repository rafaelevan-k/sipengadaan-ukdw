<?php

namespace App\Http\Requests\Procurement;

use App\Models\Pembelian;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertPurchaseRequest extends FormRequest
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
        $purchase = $this->route('pembelian');

        return [
            'pembelian_id' => ['prohibited'],
            'permohonan_id' => $purchase instanceof Pembelian
                ? ['prohibited']
                : ['required', 'integer', 'exists:permohonan_pengadaan,permohonan_id'],
            'supplier_id' => ['required', 'integer', 'exists:supplier,supplier_id'],
            'tgl_pesan' => ['required', 'date_format:Y-m-d'],
            'pembelian_status' => [
                'sometimes',
                'string',
                Rule::in([
                    'dipesan',
                    'diproses',
                    'barang_diterima',
                    'selesai',
                    'dibatalkan',
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pembelian_id.prohibited' => 'ID internal pembelian tidak boleh diisi atau diubah.',
            'permohonan_id.required' => 'Permohonan pengadaan wajib dipilih.',
            'permohonan_id.exists' => 'Permohonan pengadaan tidak ditemukan.',
            'permohonan_id.prohibited' => 'Permohonan pada PO yang sudah dibuat tidak dapat diubah.',
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'supplier_id.exists' => 'Supplier tidak ditemukan.',
            'tgl_pesan.required' => 'Tanggal pemesanan wajib diisi.',
            'tgl_pesan.date_format' => 'Tanggal pemesanan harus menggunakan format YYYY-MM-DD.',
            'pembelian_status.in' => 'Status PO tidak valid.',
        ];
    }
}
