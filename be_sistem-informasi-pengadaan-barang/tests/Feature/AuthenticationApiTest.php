<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\AnggaranUnit;
use App\Models\ApprovalPengadaan;
use App\Models\DetailBarangPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthenticationApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware([
            Authenticate::class,
            EnsureUserHasRole::class,
        ]);
    }

    public function test_public_registration_creates_only_a_unit_pemohon_account(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'email' => 'pemohon.registrasi@example.test',
            'unit' => 'Biro2',
            'password' => 'password-baru',
            'role' => Role::KEPALA_BIRO_2,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.email', 'pemohon.registrasi@example.test')
            ->assertJsonPath('data.role_code', Role::UNIT_PEMOHON)
            ->assertJsonPath('data.home_path', '/unit-pemohon/ajukan-pengadaan');

        $user = User::query()->where('email', 'pemohon.registrasi@example.test')->firstOrFail();

        $this->assertSame(Role::UNIT_PEMOHON, $user->role?->code());
        $this->assertSame('Biro2', $user->unit_pemohon);
        $this->assertTrue(Hash::check('password-baru', $user->password));

        $this->postJson('/api/v1/auth/register', [
            'email' => 'pemohon.registrasi@example.test',
            'unit' => 'FT',
            'password' => 'password-baru',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->postJson('/api/v1/auth/register', [
            'email' => 'pemohon.unit-duplikat@example.test',
            'unit' => 'Biro2',
            'password' => 'password-baru',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['unit']);
    }

    public function test_login_me_and_logout_use_the_web_session_guard(): void
    {
        $user = $this->createAccount(Role::UNIT_KASIR, 'Kasir Autentikasi', '9100000002');

        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('data.user_id', $user->user_id)
            ->assertJsonPath('data.role_code', Role::UNIT_KASIR)
            ->assertJsonPath('data.home_path', '/biro2/kasir/dashboard');

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', $user->email);

        $this->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil.');

        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_logistics_home_path_uses_the_incoming_requests_page(): void
    {
        $logistics = $this->createAccount(
            Role::UNIT_LOGISTIK_INVENTARIS,
            'Logistik Autentikasi',
            '9100000008'
        );

        $this->actingAs($logistics)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.home_path', '/biro2/logistik/pengajuan-masuk');
    }

    public function test_krt_home_path_uses_the_incoming_damage_reports_page(): void
    {
        $krt = $this->createAccount(
            Role::UNIT_KRT,
            'KRT Autentikasi',
            '9100000019'
        );

        $this->actingAs($krt)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.home_path', '/krt/laporan-masuk');
    }

    public function test_role_middleware_allows_only_the_configured_role(): void
    {
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Auth', '9100000003');
        $unit = $this->createAccount(Role::UNIT_PEMOHON, 'Pemohon Auth', '9100000004');

        $this->actingAs($head)->getJson('/api/v1/anggaran')->assertOk();

        $this->actingAs($unit)
            ->getJson('/api/v1/anggaran')
            ->assertForbidden()
            ->assertJsonPath('role', Role::UNIT_PEMOHON);

        Auth::guard('web')->logout();

        $this->getJson('/api/v1/anggaran')->assertUnauthorized();
    }

    public function test_logistics_verifies_before_the_head_can_approve(): void
    {
        $logistics = $this->createAccount(
            Role::UNIT_LOGISTIK_INVENTARIS,
            'Logistik Auth',
            '9100000008'
        );
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Approval Auth', '9100000009');
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $this->createAccount(
                Role::UNIT_PEMOHON,
                'Pemohon Approval Auth',
                '9100000010',
                'Unit Approval Auth'
            )->user_id,
            'unit_pemohon' => 'Unit Approval Auth',
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Pengujian alur verifikasi Logistik sebelum approval Kepala Biro 2.',
            'estimasi_anggaran' => 2500000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ]);

        $this->actingAs($head)
            ->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->assertJsonPath('data.0.can_decide', false)
            ->assertJsonPath('data.0.decision_role', Role::UNIT_LOGISTIK_INVENTARIS);

        $this->actingAs($head)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertConflict();

        $this->actingAs($logistics)
            ->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->assertJsonPath('data.0.can_decide', true)
            ->assertJsonPath('data.0.decision_role', Role::UNIT_LOGISTIK_INVENTARIS);

        $this->actingAs($logistics)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
                'perlu_approval_wr2' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_approval_kepala_biro_2')
            ->assertJsonPath('data.approval.0.level', ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2)
            ->assertJsonPath('data.approval.0.level_code', 'verifikasi_biro_2')
            ->assertJsonPath('data.approval.0.perlu_approval_wr2', false);

        $this->assertDatabaseHas('approval_pengadaan', [
            'permohonan_id' => $request->permohonan_id,
            'user_id' => $logistics->user_id,
            'approval_level' => ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2,
            'approval_status' => 'disetujui',
            'perlu_approval_wr2' => 0,
        ]);

        $this->actingAs($logistics)
            ->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->assertJsonPath('data.0.can_decide', false)
            ->assertJsonPath('data.0.decision_role', Role::KEPALA_BIRO_2);

        $this->actingAs($logistics)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertConflict();

        $this->actingAs($head)
            ->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->assertJsonPath('data.0.can_decide', true)
            ->assertJsonPath('data.0.decision_role', Role::KEPALA_BIRO_2);

        $this->actingAs($head)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'disetujui');

        $this->assertDatabaseHas('approval_pengadaan', [
            'permohonan_id' => $request->permohonan_id,
            'user_id' => $head->user_id,
            'approval_level' => ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
            'approval_status' => 'disetujui',
        ]);

        $unverified = PermohonanPengadaan::query()->create([
            'user_id' => $request->user_id,
            'unit_pemohon' => 'Unit Approval Auth',
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Pengujian penolakan approval tanpa verifikasi Logistik.',
            'estimasi_anggaran' => 1500000,
            'prioritas' => 'rendah',
            'permohonan_status' => 'menunggu_approval_kepala_biro_2',
        ]);

        $this->actingAs($head)
            ->postJson("/api/v1/permohonan-pengadaan/{$unverified->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertConflict()
            ->assertJsonPath('message', 'Permohonan belum memiliki verifikasi Logistik yang disetujui.');
    }

    public function test_wr2_approval_queue_only_contains_high_value_requests(): void
    {
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Queue Auth', '9100000011');
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Queue Auth', '9100000012');
        $requester = $this->createAccount(
            Role::UNIT_PEMOHON,
            'Pemohon Queue Auth',
            '9100000013',
            'Unit Queue Auth'
        );

        $high = PermohonanPengadaan::query()->create([
            'user_id' => $requester->user_id,
            'unit_pemohon' => 'Unit Queue Auth',
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Permohonan yang harus masuk antrean WR2.',
            'estimasi_anggaran' => 100000001,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_approval_wr2',
        ]);
        PermohonanPengadaan::query()->create([
            'user_id' => $requester->user_id,
            'unit_pemohon' => 'Unit Queue Auth',
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Permohonan rendah yang tidak perlu WR2.',
            'estimasi_anggaran' => 100000000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'menunggu_approval_wr2',
        ]);

        $this->actingAs($wr2)
            ->getJson('/api/v1/permohonan-pengadaan?scope=approval_wr2&unit=Unit%20Queue%20Auth')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $high->permohonan_id)
            ->assertJsonPath('data.0.requires_wr2_approval', true)
            ->assertJsonPath('data.0.can_decide', true);

        $this->actingAs($wr2)
            ->getJson("/api/v1/permohonan-pengadaan/{$high->permohonan_id}")
            ->assertOk()
            ->assertJsonPath('data.requires_wr2_approval', true);

        $this->actingAs($head)
            ->getJson('/api/v1/permohonan-pengadaan?scope=approval_wr2&unit=Unit%20Queue%20Auth')
            ->assertForbidden();
    }

    public function test_requester_cannot_view_another_account_request(): void
    {
        $owner = $this->createAccount(Role::UNIT_PEMOHON, 'Pemilik Permohonan', '9100000005', 'Unit Pemilik Uji');
        $other = $this->createAccount(Role::UNIT_PEMOHON, 'Pemohon Lain', '9100000006', 'Unit Lain Uji');
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $owner->user_id,
            'unit_pemohon' => $owner->unit_pemohon,
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Pengujian pembatasan kepemilikan.',
            'estimasi_anggaran' => 1000000,
            'prioritas' => 'rendah',
            'permohonan_status' => 'diajukan',
        ]);
        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => 'Barang Uji',
            'detail_jumlah' => 1,
            'spesifikasi' => 'Spesifikasi uji.',
        ]);

        $this->actingAs($other)
            ->getJson('/api/v1/permohonan-pengadaan/'.$request->permohonan_id)
            ->assertForbidden();
    }

    public function test_wr2_cannot_self_approve_a_request_created_by_wr2(): void
    {
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Auth', '9100000007');
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $wr2->user_id,
            'unit_pemohon' => null,
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Pengujian larangan self approval WR2.',
            'estimasi_anggaran' => 1000000,
            'prioritas' => 'rendah',
            'permohonan_status' => 'menunggu_approval_wr2',
        ]);

        $this->actingAs($wr2)
            ->postJson('/api/v1/permohonan-pengadaan/'.$request->permohonan_id.'/approval', [
                'keputusan' => 'approve',
            ])
            ->assertConflict()
            ->assertJsonPath('message', 'WR2 tidak dapat melakukan self-approval atas permohonan yang dibuat sendiri.');
    }

    public function test_requesters_can_load_supplier_options_for_vendor_recommendations(): void
    {
        $supplier = Supplier::query()->create([
            'supplier_name' => 'Supplier Opsi Rekomendasi',
            'alamat' => 'Yogyakarta',
            'no_telp' => '0274-555123',
            'jenis_barang' => 'Peralatan',
        ]);
        $unitPemohon = $this->createAccount(
            Role::UNIT_PEMOHON,
            'Unit Pemohon Supplier Opsi',
            '9100000013',
            'UNIT-SUPPLIER-OPTIONS'
        );
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Supplier Opsi', '9100000018');

        foreach ([$unitPemohon, $wr2] as $requester) {
            $this->actingAs($requester)
                ->getJson('/api/v1/supplier/options')
                ->assertOk()
                ->assertJsonFragment([
                    'supplier_id' => $supplier->supplier_id,
                    'supplier_name' => 'Supplier Opsi Rekomendasi',
                    'jenis_barang' => 'Peralatan',
                ]);
        }
    }

    public function test_wr2_submission_uses_the_standard_request_letter_and_biro_two_queue(): void
    {
        Storage::fake('public');
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Pengaju', '9100000014');
        $wr2Budget = $this->createWr2Budget();
        $logistics = $this->createAccount(
            Role::UNIT_LOGISTIK_INVENTARIS,
            'Logistik Pengajuan WR2',
            '9100000015'
        );
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Pengajuan WR2', '9100000016');
        $torDate = now('Asia/Jakarta')->subDay()->toDateString();
        $neededDate = now('Asia/Jakarta')->addDays(7)->toDateString();

        $response = $this->actingAs($wr2)
            ->post('/api/v1/permohonan-pengadaan', [
                'jenis_nomor' => 'TOR',
                'tanggal_tor_kas_bon_permintaan' => $torDate,
                'kode_budget_coa' => '5211101',
                'nama_kegiatan' => 'Pengadaan perangkat rapat kerja WR2',
                'tanggal_dibutuhkan' => $neededDate,
                'tujuan_pengiriman' => 'Ruang Wakil Rektor 2',
                'alasan' => 'Kebutuhan kegiatan',
                'detail_barang' => json_encode([[
                    'nama_barang' => 'Layar Presentasi',
                    'kategori_barang' => 'peralatan',
                    'jumlah' => 1,
                    'satuan' => 'Unit',
                    'unit_desc' => 'Samsung',
                    'vendor_rekomendasi_user' => 'Vendor Presentasi',
                    'spesifikasi' => 'Layar 65 inci untuk rapat kerja.',
                    'harga_satuan' => 15_000_000,
                ]]),
            ], ['Accept' => 'application/json']);

        $response->assertCreated()
            ->assertJsonPath('data.user_id', $wr2->user_id)
            ->assertJsonPath('data.unit', 'Wakil Rektor 2')
            ->assertJsonPath('data.kode_budget_coa', $wr2Budget->anggaran_id.' (Wakil Rektor 2)')
            ->assertJsonPath('data.status_code', 'diajukan');

        $requestId = $response->json('data.permohonan_id');
        $this->assertMatchesRegularExpression(
            '#^TOR/WR2/'.now('Asia/Jakarta')->year.'/\d{3}$#',
            $response->json('data.nomor_tor_kas_bon_permintaan')
        );
        $response->assertJsonPath(
            'data.surat_permintaan_pembelian_url',
            '/api/v1/permohonan-pengadaan/'.$requestId.'/surat-permintaan-pembelian'
        );
        $request = PermohonanPengadaan::query()->findOrFail($requestId);
        $this->assertNotNull($request->surat_permintaan_pembelian_file);
        Storage::disk('public')->assertExists($request->surat_permintaan_pembelian_file);

        $logisticsRequests = $this->actingAs($logistics)
            ->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->json('data');
        $this->assertTrue(collect($logisticsRequests)->contains(
            fn (array $item): bool => (int) $item['permohonan_id'] === (int) $requestId
                && $item['can_decide'] === true
                && $item['decision_role'] === Role::UNIT_LOGISTIK_INVENTARIS
        ));

        $headRequests = $this->actingAs($head)
            ->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->json('data');
        $this->assertTrue(collect($headRequests)->contains(
            fn (array $item): bool => (int) $item['permohonan_id'] === (int) $requestId
                && $item['can_decide'] === false
                && $item['decision_role'] === Role::UNIT_LOGISTIK_INVENTARIS
        ));

        $this->actingAs($head)
            ->get('/api/v1/permohonan-pengadaan/'.$requestId.'/surat-permintaan-pembelian')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_wr2_can_resubmit_its_own_request_after_a_revision_is_requested(): void
    {
        Storage::fake('public');
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Revisi Pengajuan', '9100000019');
        $this->createWr2Budget();
        $logistics = $this->createAccount(
            Role::UNIT_LOGISTIK_INVENTARIS,
            'Logistik Revisi WR2',
            '9100000020'
        );
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Revisi WR2', '9100000021');
        $torDate = now('Asia/Jakarta')->subDay()->toDateString();
        $neededDate = now('Asia/Jakarta')->addDays(7)->toDateString();

        $created = $this->actingAs($wr2)
            ->postJson('/api/v1/permohonan-pengadaan', [
                'jenis_nomor' => 'TOR',
                'tanggal_tor_kas_bon_permintaan' => $torDate,
                'kode_budget_coa' => '5211101',
                'nama_kegiatan' => 'Pengadaan perangkat rapat setelah revisi',
                'tanggal_dibutuhkan' => $neededDate,
                'tujuan_pengiriman' => 'Ruang Wakil Rektor 2',
                'alasan' => 'Kebutuhan kegiatan',
                'detail_barang' => [[
                    'nama_barang' => 'Layar Presentasi Awal',
                    'kategori_barang' => 'peralatan',
                    'jumlah' => 1,
                    'satuan' => 'Unit',
                    'unit_desc' => 'Samsung',
                    'vendor_rekomendasi_user' => 'Vendor Presentasi',
                    'spesifikasi' => 'Layar presentasi 65 inci.',
                    'harga_satuan' => 15_000_000,
                ]],
            ])
            ->assertCreated();

        $requestId = $created->json('data.permohonan_id');

        $this->actingAs($logistics)
            ->postJson('/api/v1/permohonan-pengadaan/'.$requestId.'/approval', [
                'keputusan' => 'approve',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_approval_kepala_biro_2');

        $this->actingAs($head)
            ->postJson('/api/v1/permohonan-pengadaan/'.$requestId.'/approval', [
                'keputusan' => 'revisi',
                'catatan' => 'Mohon lengkapi spesifikasi layar dan jumlah barang.',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'revisi_unit_pemohon');

        $this->actingAs($wr2)
            ->putJson('/api/v1/permohonan-pengadaan/'.$requestId.'/revisi', [
                'jenis_nomor' => 'TOR',
                'tanggal_tor_kas_bon_permintaan' => now('Asia/Jakarta')->toDateString(),
                'kode_budget_coa' => '5211101',
                'nama_kegiatan' => 'Pengadaan perangkat rapat setelah revisi',
                'tanggal_dibutuhkan' => now('Asia/Jakarta')->addDays(8)->toDateString(),
                'tujuan_pengiriman' => 'Ruang Wakil Rektor 2',
                'alasan' => 'Kebutuhan kegiatan',
                'catatan' => 'Spesifikasi dan jumlah barang telah diperbarui.',
                'detail_barang' => [[
                    'nama_barang' => 'Layar Presentasi Revisi',
                    'kategori_barang' => 'peralatan',
                    'jumlah' => 2,
                    'satuan' => 'Unit',
                    'unit_desc' => 'Samsung',
                    'vendor_rekomendasi_user' => 'Vendor Presentasi',
                    'spesifikasi' => 'Layar presentasi 65 inci dengan resolusi 4K.',
                    'harga_satuan' => 16_000_000,
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('data.unit', 'Wakil Rektor 2')
            ->assertJsonPath('data.status_code', 'menunggu_approval_kepala_biro_2')
            ->assertJsonPath('data.pendingDi', 'Kepala Biro 2')
            ->assertJsonPath('data.barang', 'Layar Presentasi Revisi')
            ->assertJsonPath('data.estimasi_anggaran', 32_000_000);

        $this->assertDatabaseHas('detail_barang_pengadaan', [
            'permohonan_id' => $requestId,
            'nama_barang' => 'Layar Presentasi Revisi',
            'detail_jumlah' => 2,
            'harga_satuan' => 16_000_000,
        ]);
    }

    public function test_wr2_can_submit_a_damage_report_for_its_damaged_item_request(): void
    {
        Storage::fake('public');
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Kerusakan', '9100000017');
        $this->createWr2Budget();
        $torDate = now('Asia/Jakarta')->subDay()->toDateString();
        $neededDate = now('Asia/Jakarta')->addDays(7)->toDateString();

        $request = $this->actingAs($wr2)
            ->postJson('/api/v1/permohonan-pengadaan', [
                'jenis_nomor' => 'TOR',
                'tanggal_tor_kas_bon_permintaan' => $torDate,
                'kode_budget_coa' => '5211101',
                'nama_kegiatan' => 'Penggantian monitor ruang rapat WR2',
                'tanggal_dibutuhkan' => $neededDate,
                'tujuan_pengiriman' => 'Ruang Wakil Rektor 2',
                'alasan' => 'Penggantian barang rusak',
                'detail_barang' => [[
                    'nama_barang' => 'Monitor Pengganti',
                    'kategori_barang' => 'peralatan',
                    'jumlah' => 1,
                    'satuan' => 'Unit',
                    'unit_desc' => 'Dell',
                    'vendor_rekomendasi_user' => 'Vendor Monitor WR2',
                    'spesifikasi' => 'Monitor 27 inci untuk ruang rapat.',
                    'harga_satuan' => 8_000_000,
                ]],
            ])
            ->assertCreated();

        $requestId = $request->json('data.permohonan_id');

        $this->actingAs($wr2)
            ->post('/api/v1/laporan-kerusakan', [
                'permohonan_id' => $requestId,
                'unit_pelapor' => 'Wakil Rektor 2',
                'nama_barang' => 'Monitor Ruang Rapat WR2',
                'lokasi' => 'Ruang Wakil Rektor 2',
                'deskripsi' => 'Panel monitor tidak menampilkan gambar.',
                'tgl_lapor' => $torDate,
                'foto_file' => UploadedFile::fake()->create('monitor-wr2-rusak.jpg', 100, 'image/jpeg'),
            ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.permohonan_id', $requestId)
            ->assertJsonPath('data.unit', 'Wakil Rektor 2')
            ->assertJsonPath('data.diteruskan_ke_krt', true);

        $this->assertDatabaseHas('laporan_kerusakan', [
            'permohonan_id' => $requestId,
            'user_id' => $wr2->user_id,
            'unit_pelapor' => 'Wakil Rektor 2',
        ]);
    }

    public function test_authorized_signatories_can_manage_a_private_electronic_signature(): void
    {
        Storage::fake('local');
        $head = $this->createAccount(Role::KEPALA_BIRO_2, 'Kepala Signature', '9100000022');
        $nonSignatory = $this->createAccount(Role::UNIT_KASIR, 'Kasir Signature', '9100000023');

        $uploaded = $this->actingAs($head)
            ->post('/api/v1/auth/signature', [
                'signature' => UploadedFile::fake()->image('tanda-tangan.png', 420, 180),
            ]);

        $uploaded->assertOk()
            ->assertJsonPath('data.has_signature', true)
            ->assertJsonPath('data.signature_url', '/api/v1/auth/signature');

        $firstPath = $head->fresh()->tanda_tangan_file;
        $this->assertNotNull($firstPath);
        Storage::disk('local')->assertExists($firstPath);

        $this->actingAs($head)
            ->get('/api/v1/auth/signature')
            ->assertOk();

        $this->actingAs($head)
            ->post('/api/v1/auth/signature', [
                'signature' => UploadedFile::fake()->image('tanda-tangan-baru.png', 420, 180),
            ])
            ->assertOk();

        $newPath = $head->fresh()->tanda_tangan_file;
        $this->assertNotSame($firstPath, $newPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($newPath);

        $this->actingAs($head)
            ->deleteJson('/api/v1/auth/signature')
            ->assertOk()
            ->assertJsonPath('message', 'Tanda tangan elektronik berhasil dihapus.');

        $this->assertNull($head->fresh()->tanda_tangan_file);
        Storage::disk('local')->assertMissing($newPath);

        $this->actingAs($nonSignatory)
            ->post('/api/v1/auth/signature', [
                'signature' => UploadedFile::fake()->image('tidak-diizinkan.png', 420, 180),
            ])
            ->assertForbidden();
    }

    public function test_authenticated_accounts_can_change_their_password_after_verification(): void
    {
        $wr2 = $this->createAccount(Role::WAKIL_REKTOR_2, 'WR2 Password', '9100000024');
        $requester = $this->createAccount(Role::UNIT_PEMOHON, 'Pemohon Password', '9100000025');

        $this->actingAs($wr2)
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'password',
                'password' => 'password-baru-aman',
                'password_confirmation' => 'password-baru-aman',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('password-baru-aman', $wr2->fresh()->password));

        $this->actingAs($wr2->fresh())
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'kata-sandi-salah',
                'password' => 'password-baru-lain',
                'password_confirmation' => 'password-baru-lain',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);

        Auth::guard('web')->logout();
        $this->flushSession();
        $this->actingAs($requester)
            ->putJson('/api/v1/auth/password', [
                'current_password' => 'password',
                'password' => 'password-baru-pemohon',
                'password_confirmation' => 'password-baru-pemohon',
            ])
            ->assertOk();
    }

    private function createWr2Budget(): AnggaranUnit
    {
        return AnggaranUnit::query()->firstOrCreate(
            ['nama_unit' => 'Wakil Rektor 2', 'tahun_anggaran' => now('Asia/Jakarta')->year],
            [
                'total_anggaran' => 1_000_000_000,
                'total_permohonan' => 0,
                'total_disetujui' => 0,
                'realisasi_pembelian' => 0,
            ]
        );
    }

    private function createAccount(
        string $roleCode,
        string $name,
        string $identifier,
        ?string $unit = null,
    ): User {
        $role = Role::query()->firstOrCreate([
            'role_name' => Role::displayNameFor($roleCode),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'unit_pemohon' => $unit,
            'email' => strtolower(str_replace(' ', '-', $name)).'@auth.test',
            'password' => 'password',
        ]);
    }
}
