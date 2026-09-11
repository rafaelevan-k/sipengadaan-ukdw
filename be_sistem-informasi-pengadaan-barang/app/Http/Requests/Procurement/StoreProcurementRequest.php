<?php

namespace App\Http\Requests\Procurement;

use App\Models\PermohonanPengadaan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProcurementRequest extends FormRequest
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
            'user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,user_id'],
            'email' => ['sometimes', 'nullable', 'email', 'exists:users,email'],
            'nama_pengaju' => ['required', 'string', 'max:255'],
            'tgl_pengajuan' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nomor_tor_kas_bon_permintaan' => ['required', 'string', 'max:150'],
            'tanggal_tor_kas_bon_permintaan' => ['required', 'date_format:Y-m-d'],
            'kode_budget_coa' => ['required', 'string', 'max:100'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'tanggal_dibutuhkan' => ['required', 'date_format:Y-m-d', 'after_or_equal:tgl_pengajuan'],
            'tujuan_pengiriman' => ['required', 'string', 'max:255'],
            'alasan' => [
                'required',
                'string',
                Rule::in([
                    'Barang baru',
                    'Penambahan kebutuhan',
                    'Penggantian barang rusak',
                    'Kebutuhan kegiatan',
                    'Lainnya',
                ]),
            ],
            'prioritas' => [
                'required',
                Rule::in(array_keys(PermohonanPengadaan::SLA_HARI)),
            ],
            'catatan' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'lampiran_file' => [
                'sometimes',
                'nullable',
                'file',
                'mimes:pdf,doc,docx,zip',
                'max:10240',
            ],
            'detail_barang' => ['required', 'array', 'min:1', 'max:50'],
            'detail_barang.*.nama_barang' => ['required', 'string', 'max:255'],
            'detail_barang.*.jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
            'detail_barang.*.unit_desc' => ['required', 'string', 'max:255'],
            'detail_barang.*.vendor_rekomendasi_user' => ['sometimes', 'nullable', 'string', 'max:255'],
            'detail_barang.*.satuan' => [
                'required',
                'string',
                Rule::in(['Unit', 'Buah', 'Set', 'Paket', 'Rim', 'Lisensi']),
            ],
            'detail_barang.*.spesifikasi' => ['required', 'string', 'max:5000'],
            'detail_barang.*.harga_satuan' => [
                'sometimes',
                'nullable',
                'integer',
                'min:0',
                'max:999999999999',
            ],
            'detail_barang.*.catatan' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'unit_pemohon' => ['prohibited'],
            'permohonan_id' => ['prohibited'],
            'permohonan_status' => ['prohibited'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];
        $details = $this->input('detail_barang');

        if (is_string($details)) {
            $decoded = json_decode($details, true);

            if (is_array($decoded)) {
                $payload['detail_barang'] = $decoded;
            }
        }

        if ($this->filled('prioritas')) {
            $priority = strtolower(trim((string) $this->input('prioritas')));
            $payload['prioritas'] = match ($priority) {
                'normal', 'medium', 'sedang' => 'sedang',
                'mendesak', 'urgent', 'high', 'tinggi' => 'tinggi',
                'rendah', 'low' => 'rendah',
                default => $priority,
            };
        }

        if (! $this->filled('catatan') && $this->filled('catatan_umum')) {
            $payload['catatan'] = $this->input('catatan_umum');
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_pengaju.required' => 'Nama pengaju wajib diisi.',
            'tgl_pengajuan.before_or_equal' => 'Tanggal pengajuan tidak boleh melebihi hari ini.',
            'nomor_tor_kas_bon_permintaan.required' => 'Nomor TOR/Kas Bon/Permintaan wajib diisi.',
            'tanggal_tor_kas_bon_permintaan.required' => 'Tanggal TOR/Kas Bon/Permintaan wajib diisi.',
            'kode_budget_coa.required' => 'Kode Budget/COA wajib diisi.',
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'tanggal_dibutuhkan.required' => 'Tanggal dibutuhkan wajib diisi.',
            'tanggal_dibutuhkan.after_or_equal' => 'Tanggal dibutuhkan tidak boleh sebelum tanggal pengajuan.',
            'tujuan_pengiriman.required' => 'Tujuan pengiriman wajib diisi.',
            'alasan.in' => 'Alasan pengadaan tidak dikenali.',
            'prioritas.in' => 'Prioritas harus rendah, sedang, atau tinggi.',
            'lampiran_file.mimes' => 'Lampiran hanya boleh berupa PDF, DOC, DOCX, atau ZIP.',
            'lampiran_file.max' => 'Ukuran lampiran maksimal 10 MB.',
            'detail_barang.required' => 'Minimal satu detail barang wajib diisi.',
            'detail_barang.*.nama_barang.required' => 'Nama barang wajib diisi.',
            'detail_barang.*.jumlah.min' => 'Jumlah barang minimal 1.',
            'detail_barang.*.unit_desc.required' => 'Unit desc./merek barang wajib diisi.',
            'detail_barang.*.vendor_rekomendasi_user.string' => 'Rekomendasi vendor harus berupa teks.',
            'detail_barang.*.satuan.in' => 'Satuan barang tidak dikenali.',
            'detail_barang.*.spesifikasi.required' => 'Spesifikasi barang wajib diisi.',
            'detail_barang.*.harga_satuan.integer' => 'Harga satuan harus berupa angka bulat.',
        ];
    }
}
