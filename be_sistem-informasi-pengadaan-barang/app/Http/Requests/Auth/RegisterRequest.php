<?php

namespace App\Http\Requests\Auth;

use App\Models\Role;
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
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'unit' => [
                'required',
                'string',
                Rule::exists('role', 'kode_unit')->where(
                    static fn ($query) => $query
                        ->whereNotNull('kode_unit')
                        ->where('aktif', true)
                ),
            ],
            'password' => ['required', 'string', 'min:8', 'max:72'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        foreach (['email', 'unit'] as $field) {
            if ($this->has($field)) {
                $payload[$field] = trim((string) $this->input($field));
            }
        }

        if ($payload !== []) {
            $this->merge($payload);
        }

        $unit = $payload['unit'] ?? null;

        if ($unit !== null) {
            $unitRecord = Role::query()
                ->unit()
                ->aktif()
                ->where(static function ($query) use ($unit): void {
                    $query->where('kode_unit', $unit)
                        ->orWhere('role_name', $unit);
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

            $unitRecord = Role::query()
                ->unit()
                ->aktif()
                ->where('kode_unit', $unit)
                ->first();

            if ($unitRecord === null) {
                return;
            }

            $knownValues = array_unique([
                $unit,
                $unitRecord->role_name,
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
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Email harus memiliki format yang valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'unit.required' => 'Unit kerja wajib dipilih.',
            'unit.exists' => 'Unit kerja tidak tersedia pada formulir registrasi.',
            'password.min' => 'Password minimal terdiri dari 8 karakter.',
        ];
    }
}
