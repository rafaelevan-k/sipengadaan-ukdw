<?php

namespace App\Http\Requests\Anggaran;

use App\Models\AnggaranUnit;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpsertAnggaranUnitRequest extends FormRequest
{
    private const MAX_NOMINAL = 4_294_967_295;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $budget = $this->route('anggaranUnit');
        $uniqueUnitYear = Rule::unique('anggaran_unit', 'nama_unit')
            ->where(fn ($query) => $query->where('tahun_anggaran', $this->input('tahun_anggaran')));

        if ($budget instanceof AnggaranUnit) {
            $uniqueUnitYear->ignore($budget->anggaran_id, 'anggaran_id');
        }

        return [
            'nama_unit' => ['required', 'string', 'max:255', $uniqueUnitYear],
            'tahun_anggaran' => ['required', 'integer', 'between:2000,2100'],
            'total_anggaran' => $this->nominalRules(),
            'total_permohonan' => $this->nominalRules(),
            'total_disetujui' => [...$this->nominalRules(), 'lte:total_permohonan', 'lte:total_anggaran'],
            'realisasi_pembelian' => [...$this->nominalRules(), 'lte:total_disetujui'],
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private function nominalRules(): array
    {
        return [
            'required',
            'integer',
            'min:0',
            'max:'.self::MAX_NOMINAL,
            static function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_int($value)) {
                    $fail("Kolom {$attribute} harus dikirim sebagai integer JSON, bukan teks berformat.");
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_unit.unique' => 'Anggaran untuk unit dan tahun tersebut sudah tersedia.',
            '*.integer' => 'Nilai harus berupa bilangan bulat.',
            '*.min' => 'Nilai tidak boleh negatif.',
            'total_anggaran.max' => 'Nominal maksimal adalah Rp 4.294.967.295.',
            'total_permohonan.max' => 'Nominal maksimal adalah Rp 4.294.967.295.',
            'total_disetujui.max' => 'Nominal maksimal adalah Rp 4.294.967.295.',
            'realisasi_pembelian.max' => 'Nominal maksimal adalah Rp 4.294.967.295.',
            'total_disetujui.lte' => 'Total disetujui tidak boleh melebihi total permohonan atau total anggaran.',
            'realisasi_pembelian.lte' => 'Realisasi pembelian tidak boleh melebihi total yang disetujui.',
        ];
    }
}
