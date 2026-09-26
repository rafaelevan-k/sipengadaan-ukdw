<?php

namespace App\Http\Requests\Procurement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDamageReportRequest extends FormRequest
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
            'laporan_id' => ['prohibited'],
            'user_id' => ['nullable', 'integer', 'exists:users,user_id'],
            'permohonan_id' => ['sometimes', 'nullable', 'integer', 'exists:permohonan_pengadaan,permohonan_id'],
            'unit_pelapor' => ['required', 'string', 'max:150'],
            'nama_barang' => ['required', 'string', 'max:255'],
            'lokasi' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'tgl_lapor' => ['required', 'date_format:Y-m-d'],
            'urgensi' => [
                'nullable',
                'string',
                'required_without:permohonan_id',
                Rule::in(['rendah', 'normal', 'mendesak']),
            ],
            'foto_file' => [
                'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'unit_pelapor.required' => 'Unit pelapor wajib diisi.',
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'lokasi.required' => 'Lokasi barang wajib diisi.',
            'tgl_lapor.date_format' => 'Tanggal laporan harus menggunakan format YYYY-MM-DD.',
            'urgensi.required_without' => 'Urgensi wajib diisi untuk laporan yang tidak terhubung ke permohonan.',
            'urgensi.in' => 'Urgensi harus rendah, normal, atau mendesak.',
            'foto_file.required' => 'Foto bukti kerusakan wajib diunggah.',
            'foto_file.image' => 'Lampiran harus berupa gambar.',
            'foto_file.mimes' => 'Foto hanya boleh berformat JPG, JPEG, atau PNG.',
            'foto_file.max' => 'Ukuran foto maksimal 5 MB.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        if (! $this->filled('unit_pelapor') && $this->filled('unit')) {
            $payload['unit_pelapor'] = $this->input('unit');
        }

        if ($this->filled('urgensi')) {
            $urgency = strtolower(trim((string) $this->input('urgensi')));
            $payload['urgensi'] = match ($urgency) {
                'mendesak', 'urgent' => 'mendesak',
                'rendah', 'low' => 'rendah',
                default => $urgency,
            };
        }

        if ($payload !== []) {
            $this->merge($payload);
        }
    }
}
