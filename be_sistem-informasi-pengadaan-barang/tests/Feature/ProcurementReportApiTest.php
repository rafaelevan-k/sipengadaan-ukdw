<?php

namespace Tests\Feature;

use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProcurementReportApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_the_archive_analytics_contract_and_real_procurement_row(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');

        $user = $this->createUser('archive-contract');
        $request = $this->createRequest(
            $user,
            '2035-08-12',
            'selesai',
            'Archive Contract API',
            'Laptop Arsip Kontrak API',
            'Peralatan TI'
        );
        $supplier = $this->createSupplier('Archive Contract Supplier', 'Peralatan TI');
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-15',
            'pembelian_status' => 'selesai',
        ]);
        $invoice = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-ARCHIVE-CONTRACT-API',
            'tgl' => '2035-08-17',
            'total' => 20_000_000,
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'pelunasan',
            'pembayaran_jumlah' => 20_000_000,
            'pembayaran_tgl' => '2035-08-19',
            'pembayaran_status' => 'berhasil',
        ]);
        DistribusiBarang::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'distribusi_tgl' => '2035-08-21',
            'penerima' => 'Unit Archive Contract API',
            'distribusi_status' => 'diterima_unit',
        ]);

        $response = $this->getJson(
            '/api/v1/laporan/pengadaan?tahun=2035&q=Archive%20Contract%20API'
        )
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'permohonan_id',
                        'id',
                        'unit',
                        'barang',
                        'qty',
                        'anggaran',
                        'total_realisasi',
                        'supplier',
                        'kategori',
                        'status',
                        'status_code',
                        'tglSelesai',
                        'distribusi',
                        'timeline' => [
                            '*' => ['key', 'title', 'desc', 'date', 'date_iso', 'actor', 'done'],
                        ],
                    ],
                ],
                'meta' => [
                    'summary' => [
                        'total_nilai_pengadaan',
                        'total_nilai_pengadaan_label',
                        'total_anggaran_disetujui',
                        'total_anggaran_disetujui_label',
                        'total_item_selesai',
                        'total_pengadaan_ditolak',
                        'total_pengadaan',
                        'periode',
                    ],
                    'analytics' => [
                        'cards' => [
                            '*' => ['key', 'title', 'value', 'value_numeric', 'trend', 'trend_up'],
                        ],
                        'top_units',
                        'categories',
                        'total_items',
                        'total_records',
                        'monthly_trend',
                        'period',
                        'previous_period',
                    ],
                    'filters' => ['years', 'categories', 'statuses'],
                    'pagination' => [
                        'current_page',
                        'per_page',
                        'total',
                        'last_page',
                        'from',
                        'to',
                    ],
                    'query' => ['q', 'tahun', 'kategori', 'status'],
                    'generated_at',
                ],
            ]);

        $this->assertSame(1, $response->json('meta.pagination.total'));
        $this->assertSame('Selesai', $response->json('data.0.status'));
        $this->assertSame('Peralatan TI', $response->json('data.0.kategori'));
        $this->assertSame('Rp 20.000.000', $response->json('data.0.total_realisasi'));
        $this->assertSame('2035-08-21', $response->json('data.0.tgl_selesai_iso'));
        $this->assertCount(8, $response->json('data.0.timeline'));
    }

    public function test_it_supports_year_status_category_search_and_pagination_filters(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');

        $user = $this->createUser('archive-filter');
        $completed = $this->createRequest(
            $user,
            '2034-02-10',
            'selesai',
            'Archive Filter API Completed',
            'Meja Arsip Filter API',
            'Perabotan'
        );
        $pending = $this->createRequest(
            $user,
            '2034-02-11',
            'menunggu_verifikasi_biro_2',
            'Archive Filter API Pending',
            'Server Arsip Filter API',
            'Peralatan TI'
        );
        $supplier = $this->createSupplier('Archive Filter Supplier', 'Perabotan');

        Pembelian::query()->create([
            'permohonan_id' => $completed->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2034-02-12',
            'pembelian_status' => 'selesai',
        ]);

        $response = $this->getJson(
            '/api/v1/laporan/pengadaan?tahun=2034&status=selesai&kategori=perabotan&'.
            'q=Archive%20Filter%20API&per_page=1&page=1'
        )
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $completed->permohonan_id)
            ->assertJsonPath('data.0.status_filter', 'selesai')
            ->assertJsonPath('data.0.kategori_code', 'perabotan')
            ->assertJsonPath('meta.pagination.current_page', 1)
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonPath('meta.pagination.total', 1);

        $this->assertNotSame($completed->permohonan_id, $pending->permohonan_id);
        $this->assertSame('2034', (string) $response->json('data.0.tahun'));
    }

    private function createUser(string $suffix): User
    {
        $role = Role::query()->firstOrCreate([
            'role_name' => 'Archive API Role '.ucfirst($suffix),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => 'Archive API User '.ucfirst($suffix),
            'email' => $suffix.'-'.uniqid().'@example.test',
            'password' => 'password',
        ]);
    }

    private function createSupplier(string $name, string $category): Supplier
    {
        return Supplier::query()->create([
            'supplier_name' => $name.' '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => $category,
        ]);
    }

    private function createRequest(
        User $user,
        string $date,
        string $status,
        string $reason,
        string $item,
        string $category
    ): PermohonanPengadaan {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => 'Unit '.$category,
            'tgl_pengajuan' => $date,
            'alasan' => $reason,
            'estimasi_anggaran' => 20_000_000,
            'prioritas' => 'sedang',
            'permohonan_status' => $status,
        ]);

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => $item,
            'detail_jumlah' => 4,
            'spesifikasi' => 'Spesifikasi pengujian arsip pengadaan.',
        ]);

        return $request;
    }
}
