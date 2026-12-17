<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class IncomingRequestOrderingApiTest extends TestCase
{
    use DatabaseTransactions;

    private const MARKER = 'Pengujian urutan antrean';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware([Authenticate::class, EnsureUserHasRole::class]);
    }

    public function test_each_role_sees_requests_awaiting_its_action_first(): void
    {
        $author = $this->account(Role::UNIT_LOGISTIK_INVENTARIS);
        $ids = [];

        foreach ([
            'ditolak' => ['ditolak', '2030-07-01'],
            'dibatalkan' => ['dibatalkan', '2030-07-02'],
            'selesai_lama' => ['selesai', '2030-06-01'],
            'selesai_baru' => ['selesai', '2030-06-02'],
            'wr2' => ['menunggu_approval_wr2', '2030-05-01'],
            'kepala_biro' => ['menunggu_approval_kepala_biro_2', '2030-04-01'],
            'disetujui' => ['disetujui', '2030-03-02'],
            'diproses' => ['diproses_pembelian', '2030-03-01'],
            'revisi' => ['revisi_unit_pemohon', '2030-02-01'],
            'diajukan' => ['diajukan', '2030-01-02'],
            'verifikasi' => ['menunggu_verifikasi_biro_2', '2030-01-01'],
        ] as $key => [$status, $date]) {
            $ids[$key] = PermohonanPengadaan::query()->create([
                'user_id' => $author->user_id, 'unit_pemohon' => 'Unit Urutan',
                'tgl_pengajuan' => $date, 'alasan' => self::MARKER,
                'estimasi_anggaran' => 500000, 'prioritas' => 'rendah', 'permohonan_status' => $status,
            ])->permohonan_id;
        }

        // Logistik: Menunggu Verifikasi, Revisi, Pembelian, Pending Kepala Biro,
        // Pending WR2, lalu Selesai dan Ditolak. Default: terlama dulu di tiap kelompok.
        $this->actingAs($author);
        $this->assertSame($this->idsOf($ids, [
            'verifikasi', 'diajukan', 'revisi', 'diproses', 'disetujui', 'kepala_biro', 'wr2',
            'selesai_lama', 'selesai_baru', 'ditolak', 'dibatalkan',
        ]), $this->listedIds());

        // Urutan Terbaru membalik tanggal di tiap kelompok, kelompoknya tetap.
        $this->assertSame($this->idsOf($ids, [
            'diajukan', 'verifikasi', 'revisi', 'disetujui', 'diproses', 'kepala_biro', 'wr2',
            'selesai_baru', 'selesai_lama', 'dibatalkan', 'ditolak',
        ]), $this->listedIds('terbaru'));

        // Kepala Biro 2: Pending Kepala Biro paling atas, sisanya mengikuti urutan dasar.
        $this->actingAs($this->account(Role::KEPALA_BIRO_2));
        $this->assertSame($this->idsOf($ids, [
            'kepala_biro', 'verifikasi', 'diajukan', 'revisi', 'diproses', 'disetujui', 'wr2',
            'selesai_lama', 'selesai_baru', 'ditolak', 'dibatalkan',
        ]), $this->listedIds());

        $this->getJson('/api/v1/permohonan-pengadaan?urutan=acak')->assertUnprocessable();
    }

    /**
     * @param  array<string, int>  $ids
     * @param  array<int, string>  $keys
     * @return array<int, int>
     */
    private function idsOf(array $ids, array $keys): array
    {
        return array_map(fn (string $key): int => (int) $ids[$key], $keys);
    }

    /** @return array<int, int> */
    private function listedIds(?string $order = null): array
    {
        $url = '/api/v1/permohonan-pengadaan?limit=100&q='.urlencode(self::MARKER)
            .($order !== null ? '&urutan='.$order : '');

        return collect($this->getJson($url)
            ->assertOk()
            ->json('data'))
            ->pluck('permohonan_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private function account(string $code): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => Role::displayNameFor($code)]);

        return User::query()->create([
            'role_id' => $role->role_id, 'email' => uniqid('ordering-').'@example.test', 'password' => 'password',
        ]);
    }
}
