<?php

namespace App\Http\Requests\Auth;

use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RegisterRequest extends FormRequest
{
    /**
     * Existing demo data uses display names while the final registration form
     * sends short unit codes. Treat both representations as one unit.
     *
     * @var array<string, array<int, string>>
     */
    private const UNIT_ALIASES = [
        'FTI' => ['FTI', 'Fakultas Teknologi Informasi'],
        'FB' => ['FB', 'Fakultas Bisnis'],
        'FT' => ['FT', 'Fakultas Teologi'],
        'Biro2' => ['Biro2', 'Biro 2', 'Biro 2 (Keuangan)'],
        'BAA' => ['BAA', 'Biro Administrasi Akademik', 'Biro Administrasi Akademik (Biro I)'],
        'Perpustakaan' => ['Perpustakaan', 'Unit Perpustakaan'],
        'Bagian Kemahasiswaan' => [
            'Bagian Kemahasiswaan',
            'Biro Kemahasiswaan, Alumni dan Pengembangan Karir (Biro III)',
        ],
    ];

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
            'nama' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._\/-]+$/', Rule::unique('users', 'nik')],
            'unit' => [
                'required',
                'string',
                Rule::exists('unit_kerja', 'kode_unit')->where(
                    static fn ($query) => $query->where('aktif', true)
                ),
            ],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        foreach (['nama', 'nik', 'unit'] as $field) {
            if ($this->has($field)) {
                $payload[$field] = trim((string) $this->input($field));
            }
        }

        if ($payload !== []) {
            $this->merge($payload);
        }

        $unit = $payload['unit'] ?? null;

        if ($unit !== null) {
            $unitRecord = UnitKerja::query()
                ->aktif()
                ->where(static function ($query) use ($unit): void {
                    $query->where('kode_unit', $unit)
                        ->orWhere('nama_unit', $unit);
                })
                ->first();

            if ($unitRecord !== null) {
                $this->merge(['unit' => $unitRecord->kode_unit]);
            }
        }
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $unit = (string) $this->input('unit');

            if ($validator->errors()->has('unit')) {
                return;
            }

            $unitRecord = UnitKerja::query()
                ->aktif()
                ->where('kode_unit', $unit)
                ->first();

            if ($unitRecord === null) {
                return;
            }

            $knownValues = array_unique([
                $unit,
                $unitRecord->nama_unit,
                ...(self::UNIT_ALIASES[$unit] ?? []),
            ]);

            if (User::query()->whereIn('unit_pemohon', $knownValues)->exists()) {
                $validator->errors()->add(
                    'unit',
                    'Unit pemohon tersebut sudah memiliki akun terdaftar.'
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.regex' => 'NIK hanya boleh berisi huruf, angka, titik, garis bawah, atau garis miring.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'unit.required' => 'Unit kerja wajib dipilih.',
            'unit.exists' => 'Unit kerja tidak tersedia pada formulir registrasi.',
            'password.min' => 'Password minimal terdiri dari 8 karakter.',
        ];
    }
}
