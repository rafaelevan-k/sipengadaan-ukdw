<?php

namespace Tests\Feature;

use App\Models\ApprovalPengadaan;
use App\Models\AuditLog;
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
use Illuminate\Support\Str;
use Tests\TestCase;

class UnitPemohonStatusApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_only_active_requests_for_one_unit_account_with_process_details(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $suffix = Str::lower(Str::random(8));
        $unitRole = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
        $reviewerRole = Role::query()->firstOrCreate(['role_name' => 'Kepala Biro 2']);

        $user = $this->createUser($unitRole, 'Pemohon Status '.$suffix, 'unit-status-a-'.$suffix.'@example.test', 'UNIT-STATUS-A-'.$suffix);
        $otherUser = $this->createUser($unitRole, 'Pemohon Lain '.$suffix, 'unit-status-b-'.$suffix.'@example.test', 'UNIT-STATUS-B-'.$suffix);
        $reviewer = $this->createUser($reviewerRole, 'Reviewer Status '.$suffix, 'reviewer-status-'.$suffix.'@example.test');

        $revision = $this->createRequest($user, [
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2035-08-23',
            'permohonan_status' => 'revisi_unit_pemohon',
        ], [
            [
                'nama_barang' => 'Monitor Status',
                'kategori_barang' => 'perabotan',
                'jumlah' => 2,
                'harga_satuan' => 2_500_000,
            ],
            ['nama_barang' => 'Kabel HDMI Status', 'jumlah' => 3, 'harga_satuan' => 50_000],
        ]);
        ApprovalPengadaan::query()->create([
            'permohonan_id' => $revision->permohonan_id,
            'user_id' => $reviewer->user_id,
            'approval_level' => ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
            'approval_status' => 'revisi',
            'catatan' => 'Mohon lengkapi spesifikasi barang.',
            'diputuskan_pada' => '2035-08-24 10:00:00',
        ]);

        $ready = $this->createRequest($user, [
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2035-08-22',
            'permohonan_status' => 'diproses_pembelian',
        ], [
            ['nama_barang' => 'Printer Status', 'jumlah' => 1, 'harga_satuan' => 3_000_000],
        ]);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Status '.$suffix,
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-000000',
            'jenis_barang' => 'Peralatan TI',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $ready->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-23',
            'pembelian_status' => 'diproses',
        ]);
        $invoice = Invoice::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'invoice_nomor' => 'INV-STATUS-'.$suffix,
            'tgl' => '2035-08-24',
            'total' => 3_000_000,
            'invoice_file' => 'demo/invoice-status.pdf',
        ]);
        Pembayaran::query()->create([
            'invoice_id' => $invoice->invoice_id,
            'pembayaran_jenis' => 'dp',
            'pembayaran_jumlah' => 1_000_000,
            'pembayaran_tgl' => '2035-08-24',
            'pembayaran_status' => 'berhasil',
        ]);
        DistribusiBarang::query()->create([
            'pembelian_id' => $purchase->pembelian_id,
            'distribusi_tgl' => '2035-08-24',
            'penerima' => $user->unit_pemohon,
            'distribusi_status' => 'siap_distribusi',
        ]);

        $cancelledPurchase = Pembelian::query()->create([
            'permohonan_id' => $ready->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-25',
            'pembelian_status' => 'dibatalkan',
        ]);
        DistribusiBarang::query()->create([
            'pembelian_id' => $cancelledPurchase->pembelian_id,
            'distribusi_tgl' => '2035-08-25',
            'penerima' => $user->unit_pemohon,
            'distribusi_status' => 'dikirim',
        ]);

        $completed = $this->createRequest($user, [
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2035-08-10',
            'permohonan_status' => 'selesai',
        ], [
            ['nama_barang' => 'Kursi Status Selesai', 'jumlah' => 1, 'harga_satuan' => 1_000_000],
        ]);
        $this->createRequest($otherUser, [
            'unit_pemohon' => $otherUser->unit_pemohon,
            'tgl_pengajuan' => '2035-08-24',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], [
            ['nama_barang' => 'Jangan Tampil Status', 'jumlah' => 1, 'harga_satuan' => 1_000_000],
        ]);

        $response = $this->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=aktif&user_id='.$user->user_id)
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'permohonan_id',
                        'id',
                        'unit',
                        'pengaju',
                        'barang',
                        'total_item',
                        'total_quantity',
                        'status',
                        'status_code',
                        'pendingDi',
                        'pending_at',
                        'estimasi_anggaran',
                        'detail_barang',
                        'approval',
                        'pembelian',
                        'laporan_kerusakan',
                    ],
                ],
                'meta' => [
                    'profile',
                    'summary',
                    'total',
                    'limit',
                    'scope',
                    'status',
                    'statuses',
                    'generated_at',
                ],
            ])
            ->assertJsonPath('meta.profile.user_id', $user->user_id)
            ->assertJsonPath('meta.profile.unit_code', $user->unit_pemohon)
            ->assertJsonPath('meta.scope', 'saya')
            ->assertJsonPath('meta.status', 'aktif')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.total', 2)
            ->assertJsonPath('meta.summary.aktif', 2)
            ->assertJsonCount(2, 'data');

        $items = collect($response->json('data'))->keyBy('permohonan_id')->all();

        $this->assertArrayHasKey($revision->permohonan_id, $items);
        $this->assertArrayHasKey($ready->permohonan_id, $items);
        $this->assertArrayNotHasKey($completed->permohonan_id, $items);
        $this->assertSame('Revisi Diminta', $items[$revision->permohonan_id]['status']);
        $this->assertSame('Unit Pemohon', $items[$revision->permohonan_id]['pendingDi']);
        $this->assertSame('Mohon lengkapi spesifikasi barang.', $items[$revision->permohonan_id]['catatan_biro']);
        $this->assertSame(2, $items[$revision->permohonan_id]['total_item']);
        $this->assertSame(5, $items[$revision->permohonan_id]['total_quantity']);
        $this->assertSame('Monitor Status', $items[$revision->permohonan_id]['detail_barang'][0]['nama_barang']);
        $this->assertSame('perabotan', $items[$revision->permohonan_id]['detail_barang'][0]['kategori_barang']);
        $this->assertSame('Siap Distribusi', $items[$ready->permohonan_id]['status']);
        $this->assertSame('Gudang / Biro 2', $items[$ready->permohonan_id]['pendingDi']);
        $this->assertSame('siap_distribusi', $items[$ready->permohonan_id]['distribution_status']);
        $this->assertCount(1, $items[$ready->permohonan_id]['pembelian']);
        $this->assertSame('diproses', $items[$ready->permohonan_id]['pembelian'][0]['status_code']);
        $this->assertSame('Supplier Status '.$suffix, $items[$ready->permohonan_id]['pembelian'][0]['supplier']['nama']);
        $this->assertCount(1, $items[$ready->permohonan_id]['pembelian'][0]['invoice']);
        $this->assertSame('dp', $items[$ready->permohonan_id]['pembelian'][0]['invoice'][0]['pembayaran'][0]['jenis']);
        $this->assertNotContains('Jangan Tampil Status', collect($items)->pluck('barang')->all());

        $this->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=aktif&kategori=peralatan&user_id='.$user->user_id)
            ->assertOk()
            ->assertJsonPath('meta.query.kategori', 'peralatan')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.permohonan_id', $ready->permohonan_id);

        $this->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=aktif&kategori=perabotan&user_id='.$user->user_id)
            ->assertOk()
            ->assertJsonPath('meta.query.kategori', 'perabotan')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.permohonan_id', $revision->permohonan_id);
    }

    public function test_it_supports_riwayat_filter_and_server_side_search_for_the_same_account(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $suffix = Str::lower(Str::random(8));
        $role = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
        $user = $this->createUser($role, 'Pemohon Filter '.$suffix, 'unit-filter-'.$suffix.'@example.test', 'UNIT-FILTER-'.$suffix);

        $active = $this->createRequest($user, [
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2035-08-23',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], [
            ['nama_barang' => 'Laptop Aktif Status', 'jumlah' => 1],
        ]);
        $completed = $this->createRequest($user, [
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2035-08-10',
            'permohonan_status' => 'ditolak',
        ], [
            ['nama_barang' => 'Laptop Riwayat Status', 'jumlah' => 1],
        ]);
        ApprovalPengadaan::query()->create([
            'permohonan_id' => $completed->permohonan_id,
            'user_id' => null,
            'approval_level' => ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
            'approval_status' => 'ditolak',
            'catatan' => 'Anggaran tidak tersedia pada periode pengajuan.',
            'diputuskan_pada' => '2035-08-11 10:00:00',
        ]);
        $cancelled = $this->createRequest($user, [
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2035-08-09',
            'permohonan_status' => 'dibatalkan',
        ], [
            ['nama_barang' => 'Laptop Dibatalkan Status', 'jumlah' => 1],
        ]);
        $this->createRequest($user, [
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2034-08-09',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], [
            ['nama_barang' => 'Laptop Periode Sebelumnya', 'jumlah' => 1],
        ]);

        $historyResponse = $this->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=riwayat&user_id='.$user->user_id)
            ->assertOk()
            ->assertJsonPath('meta.status', 'riwayat')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonCount(2, 'data');

        $historyItems = collect($historyResponse->json('data'))->keyBy('permohonan_id');
        $this->assertSame('Ditolak', $historyItems[$completed->permohonan_id]['status']);
        $this->assertSame('2035-08-11', $historyItems[$completed->permohonan_id]['tanggal_ditolak']);
        $this->assertNull($historyItems[$completed->permohonan_id]['tanggal_selesai']);
        $this->assertSame(
            'Anggaran tidak tersedia pada periode pengajuan.',
            $historyItems[$completed->permohonan_id]['catatan_biro']
        );
        $this->assertSame('Dibatalkan', $historyItems[$cancelled->permohonan_id]['status']);

        $this->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=aktif&q=Laptop%20Aktif&user_id='.$user->user_id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.permohonan_id', $active->permohonan_id);

        $this->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=semua&tahun=2035&user_id='.$user->user_id)
            ->assertOk()
            ->assertJsonPath('meta.query.tahun', 2035)
            ->assertJsonPath('meta.filters.years.0', 2035)
            ->assertJsonPath('meta.filters.years.1', 2034)
            ->assertJsonPath('meta.total', 3);
    }

    public function test_history_completion_date_uses_latest_receipt_confirmation_in_jakarta_and_keeps_missing_dates_null(): void
    {
        $suffix = Str::lower(Str::random(8));
        $role = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
        $user = $this->createUser($role, 'Riwayat Tanggal '.$suffix, 'history-date-'.$suffix.'@example.test', 'UNIT-HISTORY-'.$suffix);
        $request = $this->createRequest($user, ['permohonan_status' => 'selesai'], [
            ['nama_barang' => 'Meja Riwayat', 'kategori_barang' => 'perabotan'],
            ['nama_barang' => 'Laptop Riwayat', 'kategori_barang' => 'peralatan'],
        ]);
        $legacy = $this->createRequest($user, ['permohonan_status' => 'selesai'], [
            ['nama_barang' => 'Barang Riwayat Lama'],
        ]);
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Riwayat '.$suffix,
            'alamat' => 'Yogyakarta', 'no_telp' => '0274-000000', 'jenis_barang' => 'Perabotan',
        ]);
        $purchase = Pembelian::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => '2035-08-21', 'pembelian_status' => 'selesai',
        ]);
        foreach (['2035-08-25 10:00:00', '2035-08-27 18:00:00'] as $receivedAt) {
            $distribution = DistribusiBarang::query()->create([
                'pembelian_id' => $purchase->pembelian_id,
                'distribusi_tgl' => '2035-08-22',
                'penerima' => $user->unit_pemohon,
                'distribusi_status' => 'diterima_unit',
            ]);
            AuditLog::query()->create([
                'module' => 'distribusi', 'action' => 'receive',
                'actor_name' => $user->email, 'actor_role' => 'Unit Pemohon',
                'action_label' => 'Mengonfirmasi penerimaan', 'status' => 'berhasil',
                'reference' => 'DST-'.$distribution->distribusi_id, 'description' => 'Barang diterima.',
                'event_key' => 'distribusi.terima.'.$distribution->distribusi_id, 'created_at' => $receivedAt,
            ]);
        }

        $items = collect($this->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=riwayat&user_id='.$user->user_id)
            ->assertOk()->json('data'))->keyBy('permohonan_id');
        $this->assertSame('2035-08-28', $items[$request->permohonan_id]['tanggal_selesai']);
        $this->assertNull($items[$request->permohonan_id]['tanggal_ditolak']);
        $this->assertSame('perabotan', $items[$request->permohonan_id]['detail_barang'][0]['kategori_barang']);
        $this->assertSame($supplier->supplier_name, $items[$request->permohonan_id]['pembelian'][0]['supplier']['nama']);
        $this->assertNull($items[$legacy->permohonan_id]['tanggal_selesai']);
        $this->assertNull($items[$legacy->permohonan_id]['tanggal_ditolak']);
    }

    public function test_wr2_only_receives_its_own_paginated_submissions(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $suffix = Str::lower(Str::random(8));
        $role = Role::query()->firstOrCreate(['role_name' => 'Wakil Rektor 2']);
        $wr2 = $this->createUser($role, 'WR2 Pengajuan '.$suffix, 'wr2-pengajuan-'.$suffix.'@example.test');
        $otherWr2 = $this->createUser($role, 'WR2 Lain '.$suffix, 'wr2-lain-'.$suffix.'@example.test');

        $olderRequest = $this->createRequest($wr2, [
            'tgl_pengajuan' => '2035-08-23',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], [
            ['nama_barang' => 'Laptop Pengajuan WR2 Lama', 'jumlah' => 1],
        ]);
        $this->createRequest($wr2, [
            'tgl_pengajuan' => '2035-08-24',
            'permohonan_status' => 'menunggu_approval_kepala_biro_2',
        ], [
            ['nama_barang' => 'Laptop Pengajuan WR2 Baru', 'jumlah' => 1],
        ]);
        $foreignRequest = $this->createRequest($otherWr2, [
            'tgl_pengajuan' => '2035-08-25',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], [
            ['nama_barang' => 'Laptop Pengajuan WR2 Bukan Milik Saya', 'jumlah' => 1],
        ]);

        $response = $this->actingAs($wr2)
            ->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=semua&q=Pengajuan%20WR2&page=2&limit=1')
            ->assertOk()
            ->assertJsonPath('meta.profile.user_id', $wr2->user_id)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.pagination.current_page', 2)
            ->assertJsonPath('meta.pagination.last_page', 2)
            ->assertJsonPath('meta.pagination.per_page', 1)
            ->assertJsonPath('meta.pagination.from', 2)
            ->assertJsonPath('meta.pagination.to', 2)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $olderRequest->permohonan_id);

        $this->assertNotSame($foreignRequest->permohonan_id, $response->json('data.0.permohonan_id'));
    }

    public function test_wr2_revision_is_pending_at_wr2(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $suffix = Str::lower(Str::random(8));
        $role = Role::query()->firstOrCreate(['role_name' => 'Wakil Rektor 2']);
        $wr2 = $this->createUser($role, 'WR2 Revisi '.$suffix, 'wr2-revisi-'.$suffix.'@example.test');
        $revision = $this->createRequest($wr2, [
            'unit_pemohon' => 'Wakil Rektor 2',
            'tgl_pengajuan' => '2035-08-25',
            'permohonan_status' => 'revisi_unit_pemohon',
        ], [
            ['nama_barang' => 'Layar Presentasi Revisi WR2', 'jumlah' => 1],
        ]);

        $this->actingAs($wr2)
            ->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=semua')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $revision->permohonan_id)
            ->assertJsonPath('data.0.pendingDi', 'Wakil Rektor 2')
            ->assertJsonPath('data.0.pending_at', 'Wakil Rektor 2');
    }

    public function test_it_rejects_a_scoped_account_that_is_not_a_unit_pemohon(): void
    {
        $suffix = Str::lower(Str::random(8));
        $role = Role::query()->firstOrCreate(['role_name' => 'Kepala Biro 2']);
        $user = $this->createUser($role, 'Bukan Pemohon '.$suffix, 'bukan-pemohon-'.$suffix.'@example.test', 'UNIT-INVALID-'.$suffix);

        $this->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=aktif&user_id='.$user->user_id)
            ->assertStatus(409)
            ->assertJsonPath('message', 'Akun tidak memiliki role Unit Pemohon.');
    }

    private function createUser(Role $role, string $name, string $email, ?string $unit = null): User
    {
        return User::query()->create([
            'role_id' => $role->role_id,
            'unit_pemohon' => $unit,
            'email' => $email,
            'password' => 'password',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array<string, mixed>>  $items
     */
    private function createRequest(User $user, array $attributes, array $items): PermohonanPengadaan
    {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            'unit_pemohon' => $user->unit_pemohon,
            'tgl_pengajuan' => '2035-08-20',
            'alasan' => 'Kebutuhan pengadaan untuk pengujian status Unit Pemohon.',
            'catatan' => 'Catatan pengujian status.',
            'estimasi_anggaran' => collect($items)->sum(fn (array $item): int => (int) ($item['jumlah'] ?? 1) * (int) ($item['harga_satuan'] ?? 0)),
            'prioritas' => 'sedang',
            'permohonan_status' => 'diajukan',
            ...$attributes,
        ]);

        foreach ($items as $item) {
            DetailBarangPengadaan::query()->create([
                'permohonan_id' => $request->permohonan_id,
                'nama_barang' => $item['nama_barang'],
                'kategori_barang' => $item['kategori_barang'] ?? null,
                'detail_jumlah' => $item['jumlah'] ?? 1,
                'satuan' => $item['satuan'] ?? 'Unit',
                'harga_satuan' => $item['harga_satuan'] ?? 0,
                'spesifikasi' => $item['spesifikasi'] ?? 'Spesifikasi pengujian status Unit Pemohon.',
                'catatan' => $item['catatan'] ?? null,
            ]);
        }

        return $request;
    }
}
