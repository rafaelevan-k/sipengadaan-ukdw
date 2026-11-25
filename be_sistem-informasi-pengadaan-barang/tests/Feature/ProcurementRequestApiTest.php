<?php

namespace Tests\Feature;

use App\Models\AnggaranUnit;
use App\Models\ApprovalPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\KepalaBiro2RoleSeeder;
use Database\Seeders\UnitPemohonAccountSeeder;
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
            'jenis_nomor' => 'TOR',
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
            ->assertJsonPath('data.kode_budget_coa', $this->budgetFor('FTI', 2035)->anggaran_id.' (Fakultas Teknologi Informasi)')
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
            'jenis_nomor' => 'TOR',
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

    public function test_tor_date_must_be_in_the_current_budget_year(): void
    {
        Carbon::setTestNow('2036-01-05 09:00:00');
        $user = $this->createUnitUser('YEAR-'.strtoupper(substr(uniqid(), -6)), budgetYear: 2036);

        // A December TOR submitted in January would be charged to last year's
        // budget while getting this year's number and budget code.
        $this->actingAs($user)
            ->postJson('/api/v1/permohonan-pengadaan', $this->minimalPayload([
                'jenis_nomor' => 'TOR',
                'tanggal_tor_kas_bon_permintaan' => '2035-12-28',
                'tanggal_dibutuhkan' => '2036-01-20',
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tanggal_tor_kas_bon_permintaan'])
            ->assertJsonPath(
                'errors.tanggal_tor_kas_bon_permintaan.0',
                'Tanggal TOR/Kas Bon/Permintaan harus berada di tahun anggaran berjalan (2036).'
            );

        $created = $this->actingAs($user)
            ->postJson('/api/v1/permohonan-pengadaan', $this->minimalPayload([
                'jenis_nomor' => 'TOR',
                'tanggal_tor_kas_bon_permintaan' => '2036-01-01',
                'tanggal_dibutuhkan' => '2036-01-20',
            ]))
            ->assertCreated()
            ->assertJsonPath('data.nomor_tor_kas_bon_permintaan', 'TOR/'.$user->unit_pemohon.'/2036/001')
            ->assertJsonPath('data.kode_budget_coa', $this->budgetFor($user->unit_pemohon, 2036)->anggaran_id
                .' ('.$user->unit_pemohon.')');

        $request = PermohonanPengadaan::query()->findOrFail($created->json('data.permohonan_id'));
        $this->assertSame(2036, $request->tgl_pengajuan?->year);
    }

    public function test_each_procurement_item_requires_a_supported_category(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $user = $this->createUnitUser('FTI');

        $this->postJson('/api/v1/permohonan-pengadaan', [
            'user_id' => $user->user_id,
            'jenis_nomor' => 'TOR',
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
            'jenis_nomor' => 'TOR',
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
            'jenis_nomor' => 'TOR',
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
                'jenis_nomor' => 'TOR',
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
        $generatedNumber = 'TOR/'.$requester->unit_pemohon.'/2035/001';
        $budgetCode = $this->expectedBudgetCode($requester->unit_pemohon);
        $this->assertSame($generatedNumber, $request->nomor_tor_kas_bon_permintaan);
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
                'jenis_nomor' => 'TOR',
                'tanggal_tor_kas_bon_permintaan' => '2035-08-25',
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
            ->assertJsonPath('data.nomor_tor_kas_bon_permintaan', $generatedNumber)
            ->assertJsonPath('data.tanggal_tor_kas_bon_permintaan', '2035-08-25')
            ->assertJsonPath('data.kode_budget_coa', $budgetCode)
            ->assertJsonPath('data.nama_kegiatan', 'Pengadaan perangkat setelah revisi')
            ->assertJsonPath('data.tanggal_dibutuhkan', '2035-09-02')
            ->assertJsonPath('data.tujuan_pengiriman', 'Ruang Riset FTI Setelah Revisi');

        // The canonical detail response is used by Kepala Biro 2 and WR2
        // review modals, so it must return the revised request information.
        $this->actingAs($head)
            ->getJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}")
            ->assertOk()
            ->assertJsonPath('data.nomor_tor_kas_bon_permintaan', $generatedNumber)
            ->assertJsonPath('data.tanggal_tor_kas_bon_permintaan', '2035-08-25')
            ->assertJsonPath('data.kode_budget_coa', $budgetCode)
            ->assertJsonPath('data.nama_kegiatan', 'Pengadaan perangkat setelah revisi')
            ->assertJsonPath('data.tanggal_dibutuhkan', '2035-09-02')
            ->assertJsonPath('data.tujuan_pengiriman', 'Ruang Riset FTI Setelah Revisi');

        // Unit Pemohon and WR2 own-submission screens read their status
        // collection, which must expose the same revised information.
        $this->actingAs($requester)
            ->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=aktif&limit=100')
            ->assertOk()
            ->assertJsonPath('data.0.nomor_tor_kas_bon_permintaan', $generatedNumber)
            ->assertJsonPath('data.0.tanggal_tor_kas_bon_permintaan', '2035-08-25')
            ->assertJsonPath('data.0.kode_budget_coa', $budgetCode)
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
            'jenis_nomor' => 'TOR',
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
            'jenis_nomor' => 'TOR',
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
        $this->seed(UnitPemohonAccountSeeder::class);

        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseCount('permohonan_pengadaan', 0);
        $this->assertDatabaseCount('supplier', 0);
        $this->assertDatabaseCount('distribusi_barang', 0);
        $this->assertDatabaseMissing('users', [
            'email' => 'kepala.biro2@demo.sip-ukdw.test',
        ]);

        $unitUsers = User::query()->whereHas('role', fn ($query) => $query->where('role_name', 'Unit Pemohon'))->get();
        $this->assertCount(5, $unitUsers);

        $this->seed(UnitPemohonAccountSeeder::class);
        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseCount('permohonan_pengadaan', 0);

        $this->seed(KepalaBiro2RoleSeeder::class);
        $this->assertDatabaseHas('users', [
            'email' => 'kepalabiro2@sip.ukdw.ac.id',
            'unit_pemohon' => null,
        ]);
        $this->assertDatabaseCount('permohonan_pengadaan', 0);
    }

    public function test_tor_and_kas_numbers_use_independent_sequences_and_budget_code(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        Storage::fake('public');
        $user = $this->createUnitUser('SEQ-'.strtoupper(substr(uniqid(), -6)));
        $unit = $user->unit_pemohon;
        $budgetCode = $this->expectedBudgetCode($unit);

        $this->actingAs($user)
            ->getJson('/api/v1/permohonan-pengadaan/penomoran-otomatis')
            ->assertOk()
            ->assertJsonPath('data.nomor.TOR', "TOR/{$unit}/2035/001")
            ->assertJsonPath('data.nomor.KAS', "KAS/{$unit}/2035/001")
            ->assertJsonPath('data.kode_budget_coa', $budgetCode);

        $numbers = [];
        foreach (['TOR', 'TOR', 'KAS', 'TOR', 'KAS'] as $jenis) {
            $numbers[] = $this->actingAs($user)
                ->postJson('/api/v1/permohonan-pengadaan', $this->minimalPayload([
                    'jenis_nomor' => $jenis,
                    // Client-supplied values are ignored for Unit Pemohon.
                    'nomor_tor_kas_bon_permintaan' => 'MANUAL/001',
                    'kode_budget_coa' => 'MANUAL-COA',
                ]))
                ->assertCreated()
                ->assertJsonPath('data.kode_budget_coa', $budgetCode)
                ->json('data.nomor_tor_kas_bon_permintaan');
        }

        $this->assertSame([
            "TOR/{$unit}/2035/001",
            "TOR/{$unit}/2035/002",
            "KAS/{$unit}/2035/001",
            "TOR/{$unit}/2035/003",
            "KAS/{$unit}/2035/002",
        ], $numbers);

        $this->actingAs($user)
            ->getJson('/api/v1/permohonan-pengadaan/penomoran-otomatis')
            ->assertOk()
            ->assertJsonPath('data.nomor.TOR', "TOR/{$unit}/2035/004")
            ->assertJsonPath('data.nomor.KAS', "KAS/{$unit}/2035/003");
    }

    public function test_unit_pemohon_must_choose_a_number_template(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        $user = $this->createUnitUser('FTI');

        $this->actingAs($user)
            ->postJson('/api/v1/permohonan-pengadaan', $this->minimalPayload(['jenis_nomor' => 'SPJ']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['jenis_nomor'])
            ->assertJsonMissingValidationErrors(['nomor_tor_kas_bon_permintaan', 'kode_budget_coa']);
    }

    public function test_request_is_rejected_when_unit_budget_is_not_set_for_the_year(): void
    {
        Carbon::setTestNow('2036-01-05 09:00:00');
        $user = $this->createUnitUser('NOBUDGET-'.strtoupper(substr(uniqid(), -6)), budgetYear: null);

        $this->actingAs($user)
            ->getJson('/api/v1/permohonan-pengadaan/penomoran-otomatis')
            ->assertOk()
            ->assertJsonPath('data.kode_budget_coa', null);

        $this->actingAs($user)
            ->postJson('/api/v1/permohonan-pengadaan', $this->minimalPayload([
                'jenis_nomor' => 'KAS',
                'tanggal_tor_kas_bon_permintaan' => '2036-01-05',
                'tanggal_dibutuhkan' => '2036-01-20',
            ]))
            ->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Anggaran unit untuk tahun 2036 belum ditetapkan oleh Kepala Biro 2, sehingga Kode Budget/COA belum tersedia.'
            );
    }

    public function test_request_exceeding_remaining_unit_budget_is_rejected(): void
    {
        Carbon::setTestNow('2035-08-25 09:00:00');
        Storage::fake('public');
        $user = $this->createUnitUser('LIMIT-'.strtoupper(substr(uniqid(), -6)), budgetYear: null);
        $budget = $this->budgetFor($user->unit_pemohon, 2035);
        $budget->forceFill(['total_anggaran' => 5_000_000])->save();
        $item = fn (int $price): array => [[
            'nama_barang' => 'Barang Uji Anggaran',
            'kategori_barang' => 'peralatan',
            'jumlah' => 1,
            'satuan' => 'Unit',
            'unit_desc' => 'Demo',
            'vendor_rekomendasi_user' => 'Vendor Uji',
            'spesifikasi' => 'Barang untuk pengujian batas anggaran.',
            'harga_satuan' => $price,
        ]];

        $this->actingAs($user)
            ->getJson('/api/v1/permohonan-pengadaan/penomoran-otomatis')
            ->assertOk()
            ->assertJsonPath('data.anggaran.sisa_anggaran', 5_000_000);

        $this->actingAs($user)
            ->postJson('/api/v1/permohonan-pengadaan', $this->minimalPayload([
                'jenis_nomor' => 'TOR',
                'detail_barang' => $item(5_000_001),
            ]))
            ->assertStatus(409)
            ->assertJsonPath(
                'message',
                'Estimasi pengajuan Rp 5.000.001 melebihi sisa anggaran unit tahun 2035 sebesar Rp 5.000.000.'
            );
        $this->assertSame(0, PermohonanPengadaan::query()->where('user_id', $user->user_id)->count());

        // A request equal to the remaining budget is still allowed.
        $this->actingAs($user)
            ->postJson('/api/v1/permohonan-pengadaan', $this->minimalPayload([
                'jenis_nomor' => 'TOR',
                'detail_barang' => $item(5_000_000),
            ]))
            ->assertCreated()
            ->assertJsonPath('data.nomor_tor_kas_bon_permintaan', 'TOR/'.$user->unit_pemohon.'/2035/001');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function minimalPayload(array $overrides = []): array
    {
        return [
            'tanggal_tor_kas_bon_permintaan' => '2035-08-20',
            'nama_kegiatan' => 'Pengujian penomoran otomatis',
            'tanggal_dibutuhkan' => '2035-09-01',
            'tujuan_pengiriman' => 'Gedung Agape',
            'alasan' => 'Barang baru',
            'detail_barang' => [[
                'nama_barang' => 'Barang Uji Penomoran',
                'kategori_barang' => 'peralatan',
                'jumlah' => 1,
                'satuan' => 'Unit',
                'unit_desc' => 'Demo',
                'vendor_rekomendasi_user' => 'Vendor Uji',
                'spesifikasi' => 'Barang untuk pengujian penomoran.',
                'harga_satuan' => 1_000_000,
            ]],
            ...$overrides,
        ];
    }

    private function expectedBudgetCode(string $unit): string
    {
        $budget = $this->budgetFor($unit, 2035);

        return $budget->anggaran_id.' ('.(Role::labelForUnit($budget->nama_unit) ?? $budget->nama_unit).')';
    }

    private function budgetFor(string $unit, int $year): AnggaranUnit
    {
        return AnggaranUnit::query()->firstOrCreate(
            ['nama_unit' => $unit, 'tahun_anggaran' => $year],
            [
                'total_anggaran' => 500_000_000,
                'total_permohonan' => 0,
                'total_disetujui' => 0,
                'realisasi_pembelian' => 0,
            ]
        );
    }

    private function createUnitUser(string $unit, ?int $budgetYear = 2035): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);

        if ($budgetYear !== null) {
            $this->budgetFor($unit, $budgetYear);
        }

        return User::query()->create([
            'role_id' => $role->role_id,
            'unit_pemohon' => $unit,
            'email' => strtolower($unit).'-request@example.test',
            'password' => 'password',
        ]);
    }
}
