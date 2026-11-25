<?php

namespace App\Http\Requests\Procurement;

use App\Models\User;
use App\Services\Identity\UnitPemohonIdentityService;
use App\Services\Procurement\RequestNumberingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Throwable;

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
        $today = now('Asia/Jakarta')->toDateString();
        // The TOR date decides the budget year a request is charged to. It is
        // limited to the current year so the generated number, the budget
        // code, the remaining-budget check and the budget recap all use the
        // same year.
        $startOfYear = now('Asia/Jakarta')->startOfYear()->toDateString();
        // Unit Pemohon and WR2 receive a generated number and a budget code
        // derived from their budget; only the number template (TOR/KAS) is
        // chosen. Any other requester would still have to send both values.
        $autoNumbered = $this->isAutoNumberedRequester();

        return [
            'user_id' => ['sometimes', 'nullable', 'integer', 'exists:users,user_id'],
            'email' => ['sometimes', 'nullable', 'email', 'exists:users,email'],
            'tgl_pengajuan' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$startOfYear, 'before_or_equal:'.$today],
            'jenis_nomor' => [
                Rule::requiredIf($autoNumbered),
                'nullable',
                'string',
                Rule::in(RequestNumberingService::JENIS),
            ],
            'nomor_tor_kas_bon_permintaan' => [Rule::requiredIf(! $autoNumbered), 'nullable', 'string', 'max:150'],
            'tanggal_tor_kas_bon_permintaan' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:'.$startOfYear,
                'before_or_equal:'.$today,
            ],
            'kode_budget_coa' => [Rule::requiredIf(! $autoNumbered), 'nullable', 'string', 'max:100'],
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'tanggal_dibutuhkan' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_tor_kas_bon_permintaan'],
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
            'detail_barang.*.kategori_barang' => [
                'required',
                'string',
                Rule::in(['peralatan', 'perabotan', 'alat_tulis_kantor']),
            ],
            'detail_barang.*.jumlah' => ['required', 'integer', 'min:1', 'max:1000000'],
            'detail_barang.*.unit_desc' => ['required', 'string', 'max:255'],
            'detail_barang.*.vendor_rekomendasi_user' => ['required', 'string', 'max:255'],
            'detail_barang.*.satuan' => [
                'required',
                'string',
                Rule::in(['Unit', 'Buah', 'Set', 'Paket', 'Rim']),
            ],
            'detail_barang.*.spesifikasi' => ['required', 'string', 'max:5000'],
            'detail_barang.*.harga_satuan' => [
                'required',
                'integer',
                'min:1',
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

        if ($this->filled('tanggal_tor_kas_bon_permintaan')) {
            $payload['tgl_pengajuan'] = $this->input('tanggal_tor_kas_bon_permintaan');
        }

        if (is_string($this->input('jenis_nomor'))) {
            $payload['jenis_nomor'] = strtoupper(trim($this->input('jenis_nomor')));
        }

        if (is_string($details)) {
            $decoded = json_decode($details, true);

            if (is_array($decoded)) {
                $payload['detail_barang'] = $decoded;
            }
        }

        if (! $this->filled('catatan') && $this->filled('catatan_umum')) {
            $payload['catatan'] = $this->input('catatan_umum');
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }

    private function isAutoNumberedRequester(): bool
    {
        try {
            $user = app(UnitPemohonIdentityService::class)->resolve([
                'user_id' => $this->input('user_id'),
                'email' => $this->input('email'),
            ]);
        } catch (Throwable) {
            return false;
        }

        return $user instanceof User && RequestNumberingService::supports($user);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $year = now('Asia/Jakarta')->year;
        $yearMessage = "Tanggal TOR/Kas Bon/Permintaan harus berada di tahun anggaran berjalan ({$year}).";

        return [
            'tgl_pengajuan.before_or_equal' => 'Tanggal surat/TOR tidak boleh melebihi hari ini.',
            'nomor_tor_kas_bon_permintaan.required' => 'Nomor TOR/Kas Bon/Permintaan wajib diisi.',
            'tanggal_tor_kas_bon_permintaan.required' => 'Tanggal TOR/Kas Bon/Permintaan wajib diisi.',
            'tanggal_tor_kas_bon_permintaan.before_or_equal' => 'Tanggal TOR/Kas Bon/Permintaan tidak boleh melebihi hari ini.',
            'tanggal_tor_kas_bon_permintaan.after_or_equal' => $yearMessage,
            'tgl_pengajuan.after_or_equal' => $yearMessage,
            'jenis_nomor.required' => 'Pilih template nomor (TOR atau KAS).',
            'jenis_nomor.in' => 'Template nomor harus TOR atau KAS.',
            'kode_budget_coa.required' => 'Kode Budget/COA wajib diisi.',
            'nama_kegiatan.required' => 'Nama kegiatan wajib diisi.',
            'tanggal_dibutuhkan.required' => 'Tanggal dibutuhkan wajib diisi.',
            'tanggal_dibutuhkan.after_or_equal' => 'Tanggal dibutuhkan tidak boleh sebelum tanggal surat/TOR.',
            'tujuan_pengiriman.required' => 'Tujuan pengiriman wajib diisi.',
            'alasan.in' => 'Alasan pengadaan tidak dikenali.',
            'lampiran_file.mimes' => 'Lampiran hanya boleh berupa PDF, DOC, DOCX, atau ZIP.',
            'lampiran_file.max' => 'Ukuran lampiran maksimal 10 MB.',
            'detail_barang.required' => 'Minimal satu detail barang wajib diisi.',
            'detail_barang.*.nama_barang.required' => 'Nama barang wajib diisi.',
            'detail_barang.*.kategori_barang.required' => 'Kategori barang wajib dipilih.',
            'detail_barang.*.kategori_barang.in' => 'Kategori barang tidak dikenali.',
            'detail_barang.*.jumlah.min' => 'Jumlah barang minimal 1.',
            'detail_barang.*.unit_desc.required' => 'Unit desc./merek barang wajib diisi.',
            'detail_barang.*.vendor_rekomendasi_user.required' => 'Vendor rekomendasi user wajib dipilih.',
            'detail_barang.*.vendor_rekomendasi_user.string' => 'Rekomendasi vendor harus berupa teks.',
            'detail_barang.*.satuan.in' => 'Satuan barang tidak dikenali.',
            'detail_barang.*.spesifikasi.required' => 'Spesifikasi barang wajib diisi.',
            'detail_barang.*.harga_satuan.required' => 'Estimasi harga satuan wajib diisi.',
            'detail_barang.*.harga_satuan.min' => 'Estimasi harga satuan minimal Rp 1.',
            'detail_barang.*.harga_satuan.integer' => 'Harga satuan harus berupa angka bulat.',
        ];
    }
}
