<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class UnitKerjaApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_unit_catalog_is_stored_in_the_role_table(): void
    {
        $this->assertFalse(Schema::hasTable('unit_kerja'));
        $this->assertDatabaseHas('role', [
            'kode_unit' => 'FK',
            'role_name' => 'Fakultas Kedokteran',
        ]);
    }

    public function test_public_endpoint_returns_the_requested_work_units_and_faculties(): void
    {
        $response = $this->getJson('/api/v1/unit-kerja')->assertOk();

        $names = collect($response->json('data'))
            ->pluck('name')
            ->all();

        foreach ([
            'Unit Marketing',
            'Unit Poliklinik',
            'Unit Perpustakaan',
            'Unit Pengembangan Institusi (UPI)',
            'IT Center',
            'Biro Administrasi Akademik (Biro I)',
            'Biro Kemahasiswaan, Alumni dan Pengembangan Karir (Biro III)',
            'Biro Kerjasama dan Relasi Publik (Biro IV)',
            'Biro Pengembangan Sumber Daya Manusia (PSDM)',
            'Pusat Pelatihan Bahasa (PPB)',
            'Lembaga Pengembangan Akademik dan Inovasi Pembelajaran (LPAIP)',
            'Lembaga Penelitian dan Pengabdian pada Masyarakat (LPPM)',
            'Lembaga Pelayanan Kerohanian, Konseling dan Spiritualitas Kampus',
            'Direktorat Penjaminan Mutu Institusi (InQA)',
            'Fakultas Bioteknologi',
            'Fakultas Arsitektur dan Desain',
            'Fakultas Kedokteran',
            'Fakultas Kependidikan dan Humaniora',
        ] as $name) {
            $this->assertContains($name, $names);
        }
    }

    public function test_registration_accepts_an_official_unit_name_and_stores_its_code(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'email' => 'pemohon.fakultas-kedokteran@example.test',
            'unit' => 'Fakultas Kedokteran',
            'password' => 'password-baru',
        ])->assertCreated();

        $this->assertDatabaseHas('users', [
            'email' => 'pemohon.fakultas-kedokteran@example.test',
            'unit_pemohon' => 'FK',
        ]);
    }
}
