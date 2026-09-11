<?php

namespace Database\Seeders;

use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

class UnitKerjaSeeder extends Seeder
{
    /**
     * The code values keep compatibility with existing users and requests;
     * the name values are the official labels shown in the registration form.
     *
     * @return array<int, array{kode_unit: string, nama_unit: string, urutan: int, aktif: bool}>
     */
    public static function definitions(): array
    {
        return [
            ['kode_unit' => 'UNIT_MARKETING', 'nama_unit' => 'Unit Marketing', 'urutan' => 10, 'aktif' => true],
            ['kode_unit' => 'UNIT_POLIKLINIK', 'nama_unit' => 'Unit Poliklinik', 'urutan' => 20, 'aktif' => true],
            ['kode_unit' => 'Perpustakaan', 'nama_unit' => 'Unit Perpustakaan', 'urutan' => 30, 'aktif' => true],
            ['kode_unit' => 'UPI', 'nama_unit' => 'Unit Pengembangan Institusi (UPI)', 'urutan' => 40, 'aktif' => true],
            ['kode_unit' => 'IT_CENTER', 'nama_unit' => 'IT Center', 'urutan' => 50, 'aktif' => true],
            ['kode_unit' => 'BAA', 'nama_unit' => 'Biro Administrasi Akademik (Biro I)', 'urutan' => 60, 'aktif' => true],
            ['kode_unit' => 'Bagian Kemahasiswaan', 'nama_unit' => 'Biro Kemahasiswaan, Alumni dan Pengembangan Karir (Biro III)', 'urutan' => 70, 'aktif' => true],
            ['kode_unit' => 'BIRO_IV', 'nama_unit' => 'Biro Kerjasama dan Relasi Publik (Biro IV)', 'urutan' => 80, 'aktif' => true],
            ['kode_unit' => 'PSDM', 'nama_unit' => 'Biro Pengembangan Sumber Daya Manusia (PSDM)', 'urutan' => 90, 'aktif' => true],
            ['kode_unit' => 'PPB', 'nama_unit' => 'Pusat Pelatihan Bahasa (PPB)', 'urutan' => 100, 'aktif' => true],
            ['kode_unit' => 'LPAIP', 'nama_unit' => 'Lembaga Pengembangan Akademik dan Inovasi Pembelajaran (LPAIP)', 'urutan' => 110, 'aktif' => true],
            ['kode_unit' => 'LPPM', 'nama_unit' => 'Lembaga Penelitian dan Pengabdian pada Masyarakat (LPPM)', 'urutan' => 120, 'aktif' => true],
            ['kode_unit' => 'LPKKS', 'nama_unit' => 'Lembaga Pelayanan Kerohanian, Konseling dan Spiritualitas Kampus', 'urutan' => 130, 'aktif' => true],
            ['kode_unit' => 'INQA', 'nama_unit' => 'Direktorat Penjaminan Mutu Institusi (InQA)', 'urutan' => 140, 'aktif' => true],
            ['kode_unit' => 'FBT', 'nama_unit' => 'Fakultas Bioteknologi', 'urutan' => 150, 'aktif' => true],
            ['kode_unit' => 'FAD', 'nama_unit' => 'Fakultas Arsitektur dan Desain', 'urutan' => 160, 'aktif' => true],
            ['kode_unit' => 'FK', 'nama_unit' => 'Fakultas Kedokteran', 'urutan' => 170, 'aktif' => true],
            ['kode_unit' => 'FKH', 'nama_unit' => 'Fakultas Kependidikan dan Humaniora', 'urutan' => 180, 'aktif' => true],

            // Existing registration codes remain available for backward compatibility.
            ['kode_unit' => 'FTI', 'nama_unit' => 'Fakultas Teknologi Informasi', 'urutan' => 910, 'aktif' => true],
            ['kode_unit' => 'FB', 'nama_unit' => 'Fakultas Bisnis', 'urutan' => 920, 'aktif' => true],
            ['kode_unit' => 'FT', 'nama_unit' => 'Fakultas Teologi', 'urutan' => 930, 'aktif' => true],
            ['kode_unit' => 'Biro2', 'nama_unit' => 'Biro 2 (Keuangan)', 'urutan' => 940, 'aktif' => true],
        ];
    }

    public function run(): void
    {
        foreach (self::definitions() as $definition) {
            UnitKerja::query()->updateOrCreate(
                ['kode_unit' => $definition['kode_unit']],
                [
                    'nama_unit' => $definition['nama_unit'],
                    'urutan' => $definition['urutan'],
                    'aktif' => $definition['aktif'],
                ]
            );
        }
    }
}
