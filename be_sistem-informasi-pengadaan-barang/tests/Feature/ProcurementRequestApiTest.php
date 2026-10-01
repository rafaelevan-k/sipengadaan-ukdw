<?php

namespace Tests\Feature;

use App\Models\ApprovalPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\KepalaBiro2RoleSeeder;
use Database\Seeders\UnitPemohonDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcurementRequestApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_unit_pemohon_can_create_a_request_with_details_and_attachment(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        Storage::fake('public');
        $user = $this->createUnitUser('FTI');

        $response = $this->post('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'nomor_tor_kas_bon_permintaan' => 'TOR/FTI/2035/001',
            'tanggal_tor_kas_bon_permintaan' => '2035-08-20',
            'kode_budget_coa' => '5211101',
            'nama_kegiatan' => 'Pengadaan perangkat laboratorium',
            'tanggal_dibutuhkan' => '2035-09-01',
            'tujuan_pengiriman' => 'Gedung Agape Lantai 3, Laboratorium FTI',
            'alasan' => 'Penambahan kebutuhan',
            'catatan' => 'Dibutuhkan sebelum kegiatan semester baru.',
            'detail_barang' => json_encode([
                [
                    'nama_barang' => 'Monitor Pengujian',
                    'kategori_barang' => 'peralatan',
                    'jumlah' => 2,
                    'satuan' => 'Unit',
                    'unit_desc' => 'Dell',
                    'vendor_rekomendasi_user' => 'PT Teknologi Nusantara',
                    'spesifikasi' => 'Monitor 24 inci dengan panel IPS.',
                    'harga_satuan' => 1_000_000,
                    'catatan' => 'Untuk laboratorium komputer.',
                ],
                [
                    'nama_barang' => 'Docking Station',
                    'kategori_barang' => 'peralatan',
                    'jumlah' => 1,
                    'satuan' => 'Buah',
                    'unit_desc' => 'UGREEN',
                    'vendor_rekomendasi_user' => 'PT Perangkat Nusantara',
                    'spesifikasi' => 'USB-C docking station dengan HDMI.',
                    'harga_satuan' => 2_500_000,
                ],
            ]),
            'lampiran_file' => UploadedFile::fake()->create(
                'proposal-pengadaan.pdf',
                100,
                'application/pdf'
            ),
        ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $user->user_id)
            ->assertJsonPath('data.unit', 'FTI')
            ->assertJsonPath('data.status_code', 'diajukan')
            ->assertJsonPath('data.prioritas_code', 'rendah')
            ->assertJsonPath('data.estimasi_anggaran', 4_500_000)
            ->assertJsonPath('data.nama_pengaju', 'Fakultas Teknologi Informasi')
            ->assertJsonPath('data.nomor_tor_kas_bon_permintaan', 'TOR/FTI/2035/001')
            ->assertJsonPath('data.detail_barang.0.kategori_barang', 'peralatan')
            ->assertJsonPath('data.detail_barang.0.satuan', 'Unit')
            ->assertJsonPath('data.detail_barang.0.unit_desc', 'Dell')
            ->assertJsonPath('data.detail_barang.0.subtotal', 2_000_000)
            ->assertJsonPath('data.detail_barang.0.harga_satuan', 1_000_000)
            ->assertJsonPath('data.detail_barang.1.satuan', 'Buah');

        $requestId = $response->json('data.permohonan_id');
        $request = PermohonanPengadaan::query()->findOrFail($requestId);

        $this->assertSame(
            'PP/2035/'.str_pad((string) $requestId, 4, '0', STR_PAD_LEFT),
            $response->json('data.nomor_surat_permintaan_pembelian')
        );
        $this->assertSame(
            '/api/v1/permohonan-pengadaan/'.$requestId.'/surat-permintaan-pembelian',
            $response->json('data.surat_permintaan_pembelian_url')
        );
        $this->assertSame($user->user_id, $request->user_id);
        $this->assertSame('FTI', $request->unit_pemohon);
        $this->assertSame('2035-08-20', $request->tgl_pengajuan?->toDateString());
        $this->assertSame('Dibutuhkan sebelum kegiatan semester baru.', $request->catatan);
        $this->assertSame('TOR/FTI/2035/001', $request->nomor_tor_kas_bon_permintaan);
        $this->assertNotNull($request->lampiran_file);
        $this->assertNotNull($request->surat_permintaan_pembelian_file);
        Storage::disk('public')->assertExists($request->lampiran_file);
        Storage::disk('public')->assertExists($request->surat_permintaan_pembelian_file);
        $this->assertStringStartsWith('%PDF-1.4', Storage::disk('public')->get($request->surat_permintaan_pembelian_file));
        $this->assertStringContainsString('PERMINTAAN PEMBELIAN', Storage::disk('public')->get($request->surat_permintaan_pembelian_file));

        $this->assertDatabaseHas('detail_barang_pengadaan', [
            'permohonan_id' => $requestId,
            'nama_barang' => 'Monitor Pengujian',
            'kategori_barang' => 'peralatan',
            'detail_jumlah' => 2,
            'harga_satuan' => 1_000_000,
            'satuan' => 'Unit',
        ]);
    }

    public function test_tor_date_cannot_be_after_today(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $user = $this->createUnitUser('FTI');

        $this->postJson('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'nomor_tor_kas_bon_permintaan' => 'TOR/FTI/2035/FUTURE',
            'tanggal_tor_kas_bon_permintaan' => '2035-08-26',
            'kode_budget_coa' => '5211101',
            'nama_kegiatan' => 'Pengajuan dengan tanggal surat masa depan',
            'tanggal_dibutuhkan' => '2035-08-27',
            'tujuan_pengiriman' => 'Gedung Agape',
            'alasan' => 'Barang baru',
            'detail_barang' => [[
                'nama_barang' => 'Barang Uji',
                'kategori_barang' => 'peralatan',
                'jumlah' => 1,
                'satuan' => 'Unit',
                'unit_desc' => 'Demo',
                'vendor_rekomendasi_user' => 'Vendor Uji',
                'spesifikasi' => 'Barang untuk pengujian validasi tanggal.',
                'harga_satuan' => 1_000_000,
            ]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal_tor_kas_bon_permintaan']);
    }

    public function test_each_procurement_item_requires_a_supported_category(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $user = $this->createUnitUser('FTI');

        $this->postJson('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'nomor_tor_kas_bon_permintaan' => 'TOR/FTI/2035/CATEGORY',
            'tanggal_tor_kas_bon_permintaan' => '2035-08-20',
            'kode_budget_coa' => '5211101',
            'nama_kegiatan' => 'Pengujian kategori barang wajib',
            'tanggal_dibutuhkan' => '2035-08-27',
            'tujuan_pengiriman' => 'Gedung Agape',
            'alasan' => 'Barang baru',
            'detail_barang' => [[
                'nama_barang' => 'Barang Tanpa Kategori',
                'jumlah' => 1,
                'satuan' => 'Unit',
                'unit_desc' => 'Demo',
                'vendor_rekomendasi_user' => 'Vendor Uji',
                'spesifikasi' => 'Barang untuk pengujian validasi kategori.',
                'harga_satuan' => 1_000_000,
            ]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['detail_barang.0.kategori_barang']);
    }

    public function test_each_procurement_item_requires_vendor_positive_price_and_supported_unit(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $user = $this->createUnitUser('FTI');

        $this->postJson('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'nomor_tor_kas_bon_permintaan' => 'TOR/FTI/2035/ITEM-REQUIRED',
            'tanggal_tor_kas_bon_permintaan' => '2035-08-20',
            'kode_budget_coa' => '5211101',
            'nama_kegiatan' => 'Pengujian detail barang wajib',
            'tanggal_dibutuhkan' => '2035-08-27',
            'tujuan_pengiriman' => 'Gedung Agape',
            'alasan' => 'Barang baru',
            'detail_barang' => [[
                'nama_barang' => 'Barang Uji Detail',
                'kategori_barang' => 'peralatan',
                'jumlah' => 1,
                'satuan' => 'Lisensi',
                'unit_desc' => 'Demo',
                'vendor_rekomendasi_user' => '',
                'spesifikasi' => 'Barang untuk pengujian validasi detail wajib.',
                'harga_satuan' => 0,
            ]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'detail_barang.0.satuan',
                'detail_barang.0.vendor_rekomendasi_user',
                'detail_barang.0.harga_satuan',
            ]);
    }

    public function test_each_procurement_item_rejects_negative_quantity_and_unit_price(): void
    {
        Carbon::setTestNow('2035-08-20 09:00:00');

        $user = $this->createUnitUser('NEGATIVE');

        $this->postJson('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'tgl_pengajuan' => '2035-08-20',
            'nomor_tor_kas_bon_permintaan' => 'TOR/NEGATIVE/001',
            'tanggal_tor_kas_bon_permintaan' => '2035-08-20',
            'kode_budget_coa' => 'COA-NEGATIVE-001',
            'nama_kegiatan' => 'Pengujian validasi nilai negatif',
            'tanggal_dibutuhkan' => '2035-08-27',
            'tujuan_pengiriman' => 'Gedung Agape',
            'alasan' => 'Barang baru',
            'detail_barang' => [[
                'nama_barang' => 'Barang Nilai Negatif',
                'kategori_barang' => 'peralatan',
                'jumlah' => -2,
                'satuan' => 'Unit',
                'unit_desc' => 'Demo',
                'vendor_rekomendasi_user' => 'Vendor Uji',
                'spesifikasi' => 'Barang untuk pengujian sanitasi nilai negatif.',
                'harga_satuan' => -1_000_000,
            ]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors([
                'detail_barang.0.jumlah',
                'detail_barang.0.harga_satuan',
            ]);
    }

    public function test_unit_pemohon_resubmission_after_head_revision_skips_logistics_verification(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        Storage::fake('public');
        $requester = $this->createUnitUser('REV-'.strtoupper(substr(uniqid(), -6)));
        $headRole = Role::query()->firstOrCreate(['role_name' => 'Kepala Biro 2']);
        $head = User::query()->create([
            'role_id' => $headRole->role_id,
            'email' => 'kepala-revisi-'.uniqid().'@example.test',
            'password' => 'password',
        ]);

        $created = $this->actingAs($requester)
            ->postJson('/api/v1/permohonan-pengadaan', [
                'nomor_tor_kas_bon_permintaan' => 'TOR/REV/2035/001',
                'tanggal_tor_kas_bon_permintaan' => '2035-08-20',
                'kode_budget_coa' => '5211101',
                'nama_kegiatan' => 'Pengadaan perangkat untuk direvisi',
                'tanggal_dibutuhkan' => '2035-09-01',
                'tujuan_pengiriman' => 'Laboratorium FTI',
                'alasan' => 'Barang baru',
                'detail_barang' => [[
                    'nama_barang' => 'Monitor Sebelum Revisi',
                    'kategori_barang' => 'peralatan',
                    'jumlah' => 1,
                    'satuan' => 'Unit',
                    'unit_desc' => 'Dell',
                    'vendor_rekomendasi_user' => 'Vendor Sebelum Revisi',
                    'spesifikasi' => 'Monitor 24 inci.',
                    'harga_satuan' => 2_000_000,
                ]],
            ])
            ->assertCreated();

        $request = PermohonanPengadaan::query()->findOrFail($created->json('data.permohonan_id'));
        $request->update(['permohonan_status' => 'menunggu_approval_kepala_biro_2']);
        ApprovalPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'user_id' => null,
            'approval_level' => ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2,
            'approval_status' => 'disetujui',
            'diputuskan_pada' => '2035-08-24 10:00:00',
        ]);

        $this->actingAs($head)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'revisi',
                'catatan' => 'Mohon lengkapi spesifikasi monitor dan sesuaikan jumlah kebutuhan.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'revisi_unit_pemohon');

        $this->actingAs($requester)
            ->putJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/revisi", [
                'nomor_tor_kas_bon_permintaan' => 'TOR/REV/2035/001-R1',
                'tanggal_tor_kas_bon_permintaan' => '2035-08-25',
                'kode_budget_coa' => '5211199',
                'nama_kegiatan' => 'Pengadaan perangkat setelah revisi',
                'tanggal_dibutuhkan' => '2035-09-02',
                'tujuan_pengiriman' => 'Ruang Riset FTI Setelah Revisi',
                'alasan' => 'Barang baru',
                'catatan' => 'Spesifikasi dan jumlah telah disesuaikan.',
                'detail_barang' => [[
                    'nama_barang' => 'Monitor Setelah Revisi',
                    'kategori_barang' => 'peralatan',
                    'jumlah' => 2,
                    'satuan' => 'Unit',
                    'unit_desc' => 'Dell',
                    'vendor_rekomendasi_user' => 'Vendor Setelah Revisi',
                    'spesifikasi' => 'Monitor 24 inci IPS dengan resolusi Full HD.',
                    'harga_satuan' => 2_500_000,
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_approval_kepala_biro_2')
            ->assertJsonPath('data.pendingDi', 'Kepala Biro 2')
            ->assertJsonPath('data.barang', 'Monitor Setelah Revisi')
            ->assertJsonPath('data.estimasi_anggaran', 5_000_000)
            ->assertJsonPath('data.nomor_tor_kas_bon_permintaan', 'TOR/REV/2035/001-R1')
            ->assertJsonPath('data.tanggal_tor_kas_bon_permintaan', '2035-08-25')
            ->assertJsonPath('data.kode_budget_coa', '5211199')
            ->assertJsonPath('data.nama_kegiatan', 'Pengadaan perangkat setelah revisi')
            ->assertJsonPath('data.tanggal_dibutuhkan', '2035-09-02')
            ->assertJsonPath('data.tujuan_pengiriman', 'Ruang Riset FTI Setelah Revisi');

        // The canonical detail response is used by Kepala Biro 2 and WR2
        // review modals, so it must return the revised request information.
        $this->actingAs($head)
            ->getJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}")
            ->assertOk()
            ->assertJsonPath('data.nomor_tor_kas_bon_permintaan', 'TOR/REV/2035/001-R1')
            ->assertJsonPath('data.tanggal_tor_kas_bon_permintaan', '2035-08-25')
            ->assertJsonPath('data.kode_budget_coa', '5211199')
            ->assertJsonPath('data.nama_kegiatan', 'Pengadaan perangkat setelah revisi')
            ->assertJsonPath('data.tanggal_dibutuhkan', '2035-09-02')
            ->assertJsonPath('data.tujuan_pengiriman', 'Ruang Riset FTI Setelah Revisi');

        // Unit Pemohon and WR2 own-submission screens read their status
        // collection, which must expose the same revised information.
        $this->actingAs($requester)
            ->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=aktif&limit=100')
            ->assertOk()
            ->assertJsonPath('data.0.nomor_tor_kas_bon_permintaan', 'TOR/REV/2035/001-R1')
            ->assertJsonPath('data.0.tanggal_tor_kas_bon_permintaan', '2035-08-25')
            ->assertJsonPath('data.0.kode_budget_coa', '5211199')
            ->assertJsonPath('data.0.nama_kegiatan', 'Pengadaan perangkat setelah revisi')
            ->assertJsonPath('data.0.tanggal_dibutuhkan', '2035-09-02')
            ->assertJsonPath('data.0.tujuan_pengiriman', 'Ruang Riset FTI Setelah Revisi');

        $this->assertDatabaseHas('approval_pengadaan', [
            'permohonan_id' => $request->permohonan_id,
            'approval_level' => ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2,
            'approval_status' => 'disetujui',
        ]);
        $this->assertSame(1, ApprovalPengadaan::query()
            ->where('permohonan_id', $request->permohonan_id)
            ->where('approval_level', ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2)
            ->count());

        $this->actingAs($head)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'disetujui');
    }

    public function test_damage_report_can_be_attached_to_the_same_unit_request(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        Storage::fake('public');
        $user = $this->createUnitUser('BAA');

        $request = $this->postJson('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'tgl_pengajuan' => '2035-08-25',
            'nomor_tor_kas_bon_permintaan' => 'TOR/BAA/2035/001',
            'tanggal_tor_kas_bon_permintaan' => '2035-08-20',
            'kode_budget_coa' => '5211101',
            'nama_kegiatan' => 'Pengadaan monitor administrasi',
            'tanggal_dibutuhkan' => '2035-08-30',
            'tujuan_pengiriman' => 'Ruang Administrasi BAA',
            'alasan' => 'Penggantian barang rusak',
            'detail_barang' => [[
                'nama_barang' => 'Monitor Pengganti',
                'kategori_barang' => 'peralatan',
                'jumlah' => 1,
                'satuan' => 'Unit',
                'unit_desc' => 'Dell',
                'vendor_rekomendasi_user' => 'Vendor Monitor',
                'spesifikasi' => 'Monitor pengganti untuk ruang administrasi.',
                'harga_satuan' => 3_000_000,
            ]],
        ])->assertCreated();

        $requestId = $request->json('data.permohonan_id');

        $this->post('/api/v1/laporan-kerusakan', [
            'user_id' => $user->user_id,
            'permohonan_id' => $requestId,
            'unit_pelapor' => 'Unit Lain Yang Tidak Boleh Dipakai',
            'nama_barang' => 'Monitor Lama',
            'lokasi' => 'Ruang Administrasi BAA',
            'deskripsi' => 'Panel monitor pecah dan tidak dapat digunakan.',
            'tgl_lapor' => '2035-08-25',
            'foto_file' => UploadedFile::fake()->create('monitor-rusak.jpg', 100, 'image/jpeg'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.permohonan_id', $requestId)
            ->assertJsonPath('data.unit', 'BAA');

        $this->assertDatabaseHas('laporan_kerusakan', [
            'permohonan_id' => $requestId,
            'user_id' => $user->user_id,
            'unit_pelapor' => 'BAA',
        ]);
    }

    public function test_generated_purchase_request_pdf_is_visible_to_logistics_and_head(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        Storage::fake('public');
        $user = $this->createUnitUser('PDF-'.strtoupper(substr(uniqid(), -6)));

        $response = $this->postJson('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'tgl_pengajuan' => '2035-08-25',
            'nomor_tor_kas_bon_permintaan' => 'TOR/PDF/2035/001',
            'tanggal_tor_kas_bon_permintaan' => '2035-08-20',
            'kode_budget_coa' => '5211101',
            'nama_kegiatan' => 'Pengujian Surat Permintaan Pembelian',
            'tanggal_dibutuhkan' => '2035-08-30',
            'tujuan_pengiriman' => 'Ruang Uji Biro 2',
            'alasan' => 'Barang baru',
            'detail_barang' => [[
                'nama_barang' => 'Laptop Uji',
                'kategori_barang' => 'peralatan',
                'jumlah' => 1,
                'satuan' => 'Unit',
                'unit_desc' => 'Lenovo',
                'vendor_rekomendasi_user' => 'Vendor Uji',
                'spesifikasi' => 'Laptop untuk pengujian alur PDF.',
                'harga_satuan' => 8_000_000,
            ]],
        ])->assertCreated();

        $requestId = $response->json('data.permohonan_id');

        foreach (['Unit Logistik & Inventaris', 'Kepala Biro 2'] as $roleName) {
            $role = Role::query()->firstOrCreate(['role_name' => $roleName]);
            $reviewer = User::query()->create([
                'role_id' => $role->role_id,
                'email' => strtolower(str_replace(' ', '-', $roleName)).'-'.uniqid().'@example.test',
                'password' => 'password',
            ]);

            $this->actingAs($reviewer)
                ->get('/api/v1/permohonan-pengadaan/'.$requestId.'/surat-permintaan-pembelian')
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
        }
    }

    public function test_request_cannot_be_created_for_an_account_without_a_unit_identity(): void
    {
        $role = Role::query()->create(['role_name' => 'Kepala Biro 2']);
        $user = User::query()->create([
            'role_id' => $role->role_id,
            'email' => 'kepala-request@example.test',
            'password' => 'password',
        ]);

        $this->postJson('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'tgl_pengajuan' => now()->toDateString(),
            'nomor_tor_kas_bon_permintaan' => 'TOR/INVALID/001',
            'tanggal_tor_kas_bon_permintaan' => now()->subDay()->toDateString(),
            'kode_budget_coa' => '5211101',
            'nama_kegiatan' => 'Pengadaan tidak valid',
            'tanggal_dibutuhkan' => now()->addDay()->toDateString(),
            'tujuan_pengiriman' => 'Unit tidak valid',
            'alasan' => 'Barang baru',
            'detail_barang' => [[
                'nama_barang' => 'Barang Tidak Valid',
                'kategori_barang' => 'peralatan',
                'jumlah' => 1,
                'satuan' => 'Unit',
                'unit_desc' => 'Demo',
                'vendor_rekomendasi_user' => 'Vendor Tidak Valid',
                'spesifikasi' => 'Tidak boleh dibuat oleh akun Biro 2.',
                'harga_satuan' => 1_000_000,
            ]],
        ])->assertStatus(409)
            ->assertJsonPath('message', 'Akun belum terhubung ke satu unit pemohon.');
    }

    public function test_unit_and_biro_two_seeders_can_be_run_separately(): void
    {
        $this->seed(UnitPemohonDemoSeeder::class);

        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('permohonan_pengadaan', 10);
        $this->assertDatabaseHas('supplier', [
            'supplier_name' => 'Supplier Demo Unit Pemohon',
        ]);
        $this->assertDatabaseHas('distribusi_barang', [
            'penerima' => 'BAA',
            'distribusi_status' => 'siap_distribusi',
        ]);
        $this->assertDatabaseHas('distribusi_barang', [
            'penerima' => 'Bagian Kemahasiswaan',
            'distribusi_status' => 'dikirim',
        ]);
        $this->assertDatabaseHas('distribusi_barang', [
            'penerima' => 'FTI',
            'distribusi_status' => 'diterima_unit',
        ]);
        $this->assertDatabaseMissing('users', [
            'email' => 'kepala.biro2@demo.sip-ukdw.test',
        ]);

        $unitUsers = User::query()->whereNotNull('unit_pemohon')->get();
        $this->assertCount(5, $unitUsers);

        $this->seed(UnitPemohonDemoSeeder::class);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseCount('permohonan_pengadaan', 10);

        $this->seed(KepalaBiro2RoleSeeder::class);
        $this->assertDatabaseHas('users', [
            'email' => 'kepalabiro2@sip.ukdw.ac.id',
            'unit_pemohon' => null,
        ]);
        $this->assertDatabaseCount('permohonan_pengadaan', 10);
    }

    private function createUnitUser(string $unit): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);

        return User::query()->create([
            'role_id' => $role->role_id,
            'unit_pemohon' => $unit,
            'email' => strtolower($unit).'-request@example.test',
            'password' => 'password',
        ]);
    }
}
