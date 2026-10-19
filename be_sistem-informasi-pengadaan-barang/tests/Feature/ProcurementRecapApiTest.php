<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\DetailBarangPengadaan;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ProcurementRecapApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware([Authenticate::class, EnsureUserHasRole::class]);
    }

    public function test_recap_contains_each_completed_item_and_matches_completed_report_scope(): void
    {
        $head = $this->account(Role::KEPALA_BIRO_2);
        $completed = $this->request($head, 'selesai', 'Recap Scope Completed');
        $this->request($head, 'ditolak', 'Recap Scope Rejected');
        $this->request($head, 'diproses_pembelian', 'Recap Scope In Progress');
        $this->request($head, 'arsip', 'Recap Scope Archived');
        $this->request($head, 'selesai', 'Recap Scope Missing PO', false);
        $cancelled = $this->request($head, 'selesai', 'Recap Scope Cancelled PO');
        $cancelled->pembelian()->update(['pembelian_status' => 'dibatalkan']);
        // A later cancelled PO must not replace the official supplier or duplicate item rows.
        $cancelledSupplier = $this->supplier('Supplier Cancelled Recap');
        Pembelian::query()->create([
            'permohonan_id' => $completed->permohonan_id,
            'supplier_id' => $cancelledSupplier->supplier_id,
            'tgl_pesan' => '2038-08-30', 'pembelian_status' => 'dibatalkan',
        ]);
        $this->actingAs($head);
        $response = $this->getJson('/api/v1/laporan/rekapitulasi?tahun=2038&q=Recap%20Scope&status=ditolak')
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.query.status', 'selesai');
        $items = $response->json('data');
        $this->assertSame([$completed->permohonan_id], array_values(array_unique(array_column($items, 'permohonan_id'))));
        $this->assertSame(['selesai', 'selesai'], array_column($items, 'status_code'));
        $this->assertSame([5_000_000, 250_000], array_column($items, 'harga_satuan'));
        $this->assertSame([10_000_000, 750_000], array_column($items, 'harga_total'));
        $this->assertSame(['peralatan', 'perabotan'], array_column($items, 'kategori_barang'));
        $this->assertSame('Kursi ergonomis', $items[1]['spesifikasi']);
        $this->assertSame($completed->pembelian()->where('pembelian_status', 'selesai')->first()->supplier->supplier_name, $items[0]['nama_supplier']);

        $reportIds = $this->getJson('/api/v1/laporan/pengadaan?tahun=2038&q=Recap%20Scope&status=selesai')
            ->assertOk()->json('data.*.permohonan_id');
        $this->assertEqualsCanonicalizing($reportIds, array_unique(array_column($items, 'permohonan_id')));
    }

    public function test_recap_supports_item_category_specification_unit_year_and_pagination_filters(): void
    {
        $head = $this->account(Role::KEPALA_BIRO_2);
        $request = $this->request($head, 'selesai', 'Recap Filters');
        $this->actingAs($head);
        $base = '/api/v1/laporan/rekapitulasi?tahun=2038&q=Recap%20Filters';
        $this->getJson($base.'&per_page=1&page=2')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('meta.pagination.total', 2)
            ->assertJsonPath('meta.pagination.current_page', 2)
            ->assertJsonPath('data.0.harga_total', 750_000);
        $this->getJson($base.'&kategori=perabotan&unit='.urlencode($request->unit_pemohon))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.kategori_label', 'Perabotan');
        $this->getJson('/api/v1/laporan/rekapitulasi?tahun=2038&q=ergonomis')
            ->assertOk()->assertJsonPath('data.0.permohonan_id', $request->permohonan_id);
        $this->getJson($base.'&unit=Unit%20Tidak%20Ada')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/laporan/rekapitulasi?tahun=2039&q=Recap%20Filters')
            ->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_recap_is_restricted_to_head_and_unauthenticated_requests_are_rejected(): void
    {
        foreach ([Role::UNIT_KASIR, Role::UNIT_LOGISTIK_INVENTARIS, Role::UNIT_PEMOHON, Role::WAKIL_REKTOR_2, Role::SUPER_ADMIN] as $code) {
            $this->actingAs($this->account($code))->getJson('/api/v1/laporan/rekapitulasi')->assertForbidden();
        }
        Auth::guard('web')->logout();
        $this->flushSession();
        $this->getJson('/api/v1/laporan/rekapitulasi')->assertUnauthorized();
    }

    private function account(string $code): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => Role::displayNameFor($code)]);
        return User::query()->create([
            'role_id' => $role->role_id, 'email' => uniqid('recap-').'@example.test', 'password' => 'password',
        ]);
    }

    private function supplier(string $name): Supplier
    {
        return Supplier::query()->create([
            'supplier_name' => $name.' '.uniqid(), 'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000', 'jenis_barang' => 'Peralatan TI',
        ]);
    }

    private function request(User $user, string $status, string $label, bool $withPo = true): PermohonanPengadaan
    {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id, 'unit_pemohon' => 'Unit '.$label,
            'tgl_pengajuan' => '2038-08-10', 'alasan' => $label,
            'estimasi_anggaran' => 99_000_000, 'prioritas' => 'sedang', 'permohonan_status' => $status,
        ]);
        foreach ([['Laptop '.$label, 'RAM 16 GB', 'peralatan', 2, 5_000_000], ['Kursi '.$label, 'Kursi ergonomis', 'perabotan', 3, 250_000]] as [$name, $spec, $category, $qty, $price]) {
            DetailBarangPengadaan::query()->create([
                'permohonan_id' => $request->permohonan_id, 'nama_barang' => $name,
                'spesifikasi' => $spec, 'kategori_barang' => $category,
                'detail_jumlah' => $qty, 'harga_satuan' => $price, 'satuan' => 'Unit',
            ]);
        }
        if ($withPo) {
            Pembelian::query()->create([
                'permohonan_id' => $request->permohonan_id, 'supplier_id' => $this->supplier('Supplier '.$label)->supplier_id,
                'tgl_pesan' => '2038-08-11', 'pembelian_status' => 'selesai',
            ]);
        }
        return $request;
    }
}
