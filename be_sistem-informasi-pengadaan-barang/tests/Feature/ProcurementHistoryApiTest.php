<?php

namespace Tests\Feature;

use App\Models\ApprovalPengadaan;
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

class ProcurementHistoryApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_final_procurement_history_with_filters_and_pagination(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');

        $user = $this->createUser('history-list');
        $completed = $this->createRequest(
            $user,
            '2035-08-12',
            'selesai',
            'History list completed request',
            'Laptop History List API',
            'Unit Teknologi'
        );
        $this->completeRequest($completed, 'Peralatan TI', '2035-08-21');

        $rejected = $this->createRequest(
            $user,
            '2035-08-10',
            'ditolak',
            'History list rejected request',
            'Tablet History List API',
            'Unit Bisnis'
        );
        ApprovalPengadaan::query()->create([
            'permohonan_id' => $rejected->permohonan_id,
            'user_id' => $user->user_id,
            'approval_level' => ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
            'approval_status' => 'ditolak',
            'catatan' => 'Dokumen belum lengkap.',
            'perlu_approval_wr2' => false,
            'diputuskan_pada' => '2035-08-11 10:00:00',
        ]);

        $active = $this->createRequest(
            $user,
            '2035-08-09',
            'menunggu_verifikasi_biro_2',
            'History list active request',
            'Server History List API',
            'Unit Teknologi'
        );

        $response = $this->getJson(
            '/api/v1/riwayat-pengadaan?q=History%20list&tahun=2035&'.
            'status=selesai&kategori=peralatan_ti&per_page=1&page=1'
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
                        'supplier',
                        'kategori',
                        'status',
                        'status_code',
                        'status_filter',
                        'tglSelesai',
                        'tgl_selesai_iso',
                        'distribusi',
                    ],
                ],
                'meta' => [
                    'summary' => ['total', 'selesai', 'arsip', 'ditutup', 'ditolak'],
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
            ])
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $completed->permohonan_id)
            ->assertJsonPath('data.0.status', 'Selesai')
            ->assertJsonPath('data.0.status_filter', 'selesai')
            ->assertJsonPath('data.0.kategori_code', 'peralatan_ti')
            ->assertJsonPath('data.0.tgl_selesai_iso', '2035-08-21')
            ->assertJsonPath('data.0.distribusi', 'Selesai Diterima')
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('meta.pagination.per_page', 1);

        $this->assertSame(
            ['peralatan', 'perabotan', 'alat_tulis_kantor'],
            collect($response->json('meta.filters.categories'))->pluck('value')->all()
        );
        $this->assertSame(
            ['selesai', 'ditolak'],
            collect($response->json('meta.filters.statuses'))->pluck('value')->all()
        );

        $this->assertNotSame($rejected->permohonan_id, $response->json('data.0.permohonan_id'));
        $this->assertNotSame($active->permohonan_id, $response->json('data.0.permohonan_id'));

        $this->getJson('/api/v1/riwayat-pengadaan?q=History%20list&tahun=2035')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.summary.total', 2);
    }

    public function test_it_returns_actual_eight_stage_timeline_for_a_procurement_request(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');

        $user = $this->createUser('history-timeline');
        $request = $this->createRequest(
            $user,
            '2035-08-01',
            'selesai',
            'History timeline request',
            'Laptop History Timeline API',
            'Unit Teknologi'
        );

        ApprovalPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'user_id' => $user->user_id,
            'approval_level' => ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
            'approval_status' => 'disetujui',
            'catatan' => 'Permohonan telah diverifikasi.',
            'perlu_approval_wr2' => false,
            'diputuskan_pada' => '2035-08-03 10:00:00',
        ]);
        $this->completeRequest($request, 'Peralatan TI', '2035-08-21');

        $response = $this->getJson(
            "/api/v1/permohonan-pengadaan/{$request->permohonan_id}/timeline"
        )
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'permohonan_id',
                    'id',
                    'unit',
                    'barang',
                    'anggaran',
                    'supplier',
                    'status',
                    'status_code',
                    'timeline' => [
                        '*' => ['key', 'title', 'desc', 'date', 'date_iso', 'actor', 'done'],
                    ],
                ],
            ])
            ->assertJsonPath('data.permohonan_id', $request->permohonan_id)
            ->assertJsonPath('data.status', 'Selesai')
            ->assertJsonPath('data.timeline.0.title', 'Pengajuan Permohonan')
            ->assertJsonPath('data.timeline.1.title', 'Verifikasi Dokumen')
            ->assertJsonPath('data.timeline.2.title', 'Approval Wakil Rektor 2')
            ->assertJsonPath('data.timeline.7.title', 'Pengadaan Selesai');

        $this->assertCount(8, $response->json('data.timeline'));
        $this->assertTrue(collect($response->json('data.timeline'))->every(
            fn (array $step): bool => $step['done'] === true
        ));
        $this->assertSame('2035-08-21', $response->json('data.tgl_selesai_iso'));
    }

    public function test_it_resolves_stationery_categories_from_items_and_legacy_suppliers(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $user = $this->createUser('history-category');
        $marker = 'History category '.uniqid();

        $withoutSupplier = $this->createRequest(
            $user, '2035-08-12', 'ditolak', $marker.' without supplier', 'Kertas ATK', 'Unit ATK'
        );
        $withoutSupplier->detailBarangPengadaan()->update(['kategori_barang' => 'alat_tulis_kantor']);

        $generalSupplier = $this->createRequest(
            $user, '2035-08-13', 'selesai', $marker.' general supplier', 'Pena ATK', 'Unit ATK'
        );
        $generalSupplier->detailBarangPengadaan()->update(['kategori_barang' => 'alat_tulis_kantor']);
        $this->completeRequest($generalSupplier, 'Lainnya', '2035-08-21');

        $legacySupplier = $this->createRequest(
            $user, '2035-08-14', 'selesai', $marker.' legacy supplier', 'Buku ATK', 'Unit ATK'
        );
        $this->completeRequest($legacySupplier, 'ATK', '2035-08-21');

        $this->createRequest(
            $user, '2035-08-15', 'ditolak', $marker.' uncategorized', 'Tablet tanpa kategori', 'Unit ATK'
        );

        $response = $this->getJson(
            '/api/v1/riwayat-pengadaan?q='.urlencode($marker).'&tahun=2035&kategori=alat_tulis_kantor'
        )->assertOk()->assertJsonCount(3, 'data');

        foreach ($response->json('data') as $row) {
            $this->assertSame('alat_tulis_kantor', $row['kategori_code']);
            $this->assertSame('Alat Tulis Kantor', $row['kategori']);
        }

        $this->assertSame([
            ['value' => 'peralatan', 'label' => 'Peralatan'],
            ['value' => 'perabotan', 'label' => 'Perabotan'],
            ['value' => 'alat_tulis_kantor', 'label' => 'Alat Tulis Kantor'],
        ], $response->json('meta.filters.categories'));
    }

    private function createUser(string $suffix): User
    {
        $role = Role::query()->firstOrCreate([
            'role_name' => 'History API Role '.ucfirst($suffix),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'email' => $suffix.'-'.uniqid().'@example.test',
            'password' => 'password',
        ]);
    }

    private function createRequest(
        User $user,
        string $date,
        string $status,
        string $reason,
        string $item,
        string $unit
    ): PermohonanPengadaan {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => $unit,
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
            'spesifikasi' => 'Spesifikasi pengujian histori pengadaan.',
        ]);

        return $request;
    }

    private function completeRequest(
        PermohonanPengadaan $request,
        string $category,
        string $distributionDate
    ): void {
        $supplier = Supplier::query()->create([
            'supplier_name' => 'History Supplier '.uniqid(),
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => $category,
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-15',
            'pembelian_status' => 'selesai',
        ]);
        $invoice = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-HISTORY-'.uniqid(),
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
            'distribusi_tgl' => $distributionDate,
            'penerima' => $request->unit_pemohon,
            'distribusi_status' => 'diterima_unit',
        ]);
    }
}
