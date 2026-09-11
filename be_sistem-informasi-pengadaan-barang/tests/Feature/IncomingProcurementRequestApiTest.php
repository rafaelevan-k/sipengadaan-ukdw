<?php

namespace Tests\Feature;

use App\Models\ApprovalPengadaan;
use App\Models\DetailBarangPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class IncomingProcurementRequestApiTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_returns_incoming_requests_matching_the_existing_frontend_contract(): void
    {
        Carbon::setTestNow('2026-08-25 10:00:00');
        $user = $this->createUser('Pemohon Pengajuan Masuk');
        $unit = 'Unit Pengujian Pengajuan Masuk';

        $high = $this->createRequest($user, [
            'unit_pemohon' => $unit,
            'tgl_pengajuan' => '2026-08-23',
            'alasan' => 'Pengadaan server untuk pengujian API',
            'estimasi_anggaran' => 145000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Server Dell PowerEdge', 2);

        $low = $this->createRequest($user, [
            'unit_pemohon' => $unit,
            'tgl_pengajuan' => '2026-08-20',
            'alasan' => 'Pengadaan printer untuk pengujian API',
            'estimasi_anggaran' => 3500000,
            'prioritas' => 'rendah',
            'permohonan_status' => 'menunggu_approval_kepala_biro_2',
        ], 'Printer Epson', 1);

        $response = $this->getJson('/api/v1/permohonan-pengadaan?unit='.urlencode($unit))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.sla_rules.rendah', 7)
            ->assertJsonPath('meta.sla_rules.sedang', 5)
            ->assertJsonPath('meta.sla_rules.tinggi', 2);

        $data = collect($response->json('data'))->keyBy('permohonan_id');
        $highData = $data->get($high->permohonan_id);
        $lowData = $data->get($low->permohonan_id);

        $this->assertSame($high->kodePermohonan(), $highData['id']);
        $this->assertSame('Server Dell PowerEdge', $highData['barang']);
        $this->assertSame('2 Unit', $highData['qty']);
        $this->assertSame('Rp 145.000.000', $highData['anggaran']);
        $this->assertSame('Tinggi', $highData['prioritas']);
        $this->assertSame('Menunggu Verifikasi', $highData['status']);
        $this->assertSame('Biro 2', $highData['pendingDi']);
        $this->assertSame('Jatuh tempo hari ini', $highData['sla']);
        $this->assertFalse($highData['slaOverdue']);
        $this->assertSame('2 hari tersisa', $lowData['sla']);
        $this->assertSame(7, $lowData['sla_hari']);

        $response->assertJsonFragment([
            'id' => $high->kodePermohonan(),
            'stage' => 'Verif. Biro 2',
            'sla' => 'Jatuh Tempo Hari Ini',
        ]);
    }

    public function test_it_supports_search_priority_filter_and_request_detail(): void
    {
        Carbon::setTestNow('2026-08-25 10:00:00');
        $user = $this->createUser('Pemohon Filter Pengajuan');
        $request = $this->createRequest($user, [
            'unit_pemohon' => 'Unit Filter Pengajuan',
            'tgl_pengajuan' => '2026-08-24',
            'alasan' => 'Pengujian pencarian pengajuan',
            'estimasi_anggaran' => 25000000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Proyektor Unik Pengujian', 4);

        $this->getJson('/api/v1/permohonan-pengadaan?q=Proyektor%20Unik&prioritas=Sedang')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $request->permohonan_id)
            ->assertJsonPath('data.0.sla_hari', 5)
            ->assertJsonPath('data.0.sla_deadline', '2026-08-29')
            ->assertJsonPath('data.0.sla', '4 hari tersisa');

        $this->getJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}")
            ->assertOk()
            ->assertJsonPath('data.detail_barang.0.nama_barang', 'Proyektor Unik Pengujian')
            ->assertJsonPath('data.detail_barang.0.jumlah', 4);

        $this->getJson('/api/v1/permohonan-pengadaan?prioritas=darurat')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['prioritas']);
    }

    public function test_it_marks_an_active_request_as_overdue_after_its_priority_sla(): void
    {
        Carbon::setTestNow('2026-08-25 10:00:00');
        $user = $this->createUser('Pemohon SLA Terlambat');
        $request = $this->createRequest($user, [
            'unit_pemohon' => 'Unit SLA Terlambat',
            'tgl_pengajuan' => '2026-08-22',
            'alasan' => 'Pengujian permohonan yang melewati SLA',
            'estimasi_anggaran' => 50000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Perangkat SLA Terlambat', 1);

        $this->getJson('/api/v1/permohonan-pengadaan?unit=Unit%20SLA%20Terlambat')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $request->permohonan_id)
            ->assertJsonPath('data.0.sla_hari', 2)
            ->assertJsonPath('data.0.sla_deadline', '2026-08-24')
            ->assertJsonPath('data.0.sla_sisa_hari', -1)
            ->assertJsonPath('data.0.slaOverdue', true)
            ->assertJsonPath('data.0.sla', 'Melewati SLA 1 hari');
    }

    public function test_urgent_items_are_limited_to_three_and_prioritise_sla_then_latest_submission(): void
    {
        Carbon::setTestNow('2026-08-25 10:00:00');
        $user = $this->createUser('Pemohon Urgent Panel');

        $mostOverdue = $this->createRequest($user, [
            'unit_pemohon' => 'Unit Urgent A',
            'tgl_pengajuan' => '2026-08-20',
            'alasan' => 'Permohonan urgent A',
            'estimasi_anggaran' => 10000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Urgent A', 1);

        $secondMostOverdue = $this->createRequest($user, [
            'unit_pemohon' => 'Unit Urgent B',
            'tgl_pengajuan' => '2026-08-21',
            'alasan' => 'Permohonan urgent B',
            'estimasi_anggaran' => 11000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Urgent B', 1);

        $sameDeadlineOlder = $this->createRequest($user, [
            'unit_pemohon' => 'Unit Urgent C',
            'tgl_pengajuan' => '2026-08-20',
            'alasan' => 'Permohonan urgent C',
            'estimasi_anggaran' => 12000000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Urgent C', 1);

        $sameDeadlineLatest = $this->createRequest($user, [
            'unit_pemohon' => 'Unit Urgent D',
            'tgl_pengajuan' => '2026-08-23',
            'alasan' => 'Permohonan urgent D',
            'estimasi_anggaran' => 13000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Urgent D', 1);

        $latestLessUrgent = $this->createRequest($user, [
            'unit_pemohon' => 'Unit Urgent E',
            'tgl_pengajuan' => '2026-08-24',
            'alasan' => 'Permohonan urgent E',
            'estimasi_anggaran' => 14000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Urgent E', 1);

        $urgentItems = $this->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->json('meta.urgent_items');

        $this->assertCount(3, $urgentItems);
        $this->assertSame([
            $mostOverdue->kodePermohonan(),
            $secondMostOverdue->kodePermohonan(),
            $sameDeadlineLatest->kodePermohonan(),
        ], collect($urgentItems)->pluck('id')->all());
        $this->assertNotContains($sameDeadlineOlder->kodePermohonan(), collect($urgentItems)->pluck('id')->all());
        $this->assertNotContains($latestLessUrgent->kodePermohonan(), collect($urgentItems)->pluck('id')->all());
    }

    public function test_urgent_panel_excludes_requests_with_activity_and_refreshes_after_approval(): void
    {
        Carbon::setTestNow('2026-08-25 10:00:00');
        $user = $this->createUser('Pemohon Activity Panel');

        $approved = $this->createRequest($user, [
            'unit_pemohon' => 'Unit Sudah Diproses',
            'tgl_pengajuan' => '2026-08-10',
            'alasan' => 'Permohonan sudah memiliki aktivitas approval',
            'estimasi_anggaran' => 15000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Sudah Diproses', 1);

        ApprovalPengadaan::query()->create([
            'permohonan_id' => $approved->permohonan_id,
            'user_id' => null,
            'approval_level' => ApprovalPengadaan::LEVEL_KEPALA_BIRO_2,
            'approval_status' => 'disetujui',
            'catatan' => 'Aktivitas demo.',
            'perlu_approval_wr2' => false,
            'diputuskan_pada' => now(),
        ]);

        $alreadyChecked = $this->createRequest($user, [
            'unit_pemohon' => 'Unit Sudah Dicek',
            'tgl_pengajuan' => '2026-08-11',
            'alasan' => 'Permohonan sudah berada di tahap approval',
            'estimasi_anggaran' => 16000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_approval_kepala_biro_2',
        ], 'Barang Sudah Dicek', 1);

        $untouched = $this->createRequest($user, [
            'unit_pemohon' => 'Unit Belum Diproses',
            'tgl_pengajuan' => '2026-08-24',
            'alasan' => 'Permohonan belum memiliki aktivitas',
            'estimasi_anggaran' => 17000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Belum Diproses', 1);

        $beforeApproval = $this->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->json('meta.urgent_items');
        $beforeIds = collect($beforeApproval)->pluck('id')->all();

        $this->assertContains($untouched->kodePermohonan(), $beforeIds);
        $this->assertNotContains($approved->kodePermohonan(), $beforeIds);
        $this->assertNotContains($alreadyChecked->kodePermohonan(), $beforeIds);

        $this->postJson("/api/v1/permohonan-pengadaan/{$untouched->permohonan_id}/approval", [
            'keputusan' => 'approve',
        ])->assertOk();

        $afterApproval = $this->getJson('/api/v1/permohonan-pengadaan')
            ->assertOk()
            ->json('meta.urgent_items');

        $this->assertNotContains($untouched->kodePermohonan(), collect($afterApproval)->pluck('id')->all());
    }

    public function test_head_of_bureau_can_approve_reject_or_request_revision(): void
    {
        Carbon::setTestNow('2026-08-25 10:00:00');
        $requester = $this->createUser('Pemohon Keputusan');
        $approved = $this->createRequest($requester, [
            'unit_pemohon' => 'Unit Approval',
            'tgl_pengajuan' => '2026-08-25',
            'alasan' => 'Permohonan untuk diteruskan ke WR2',
            'estimasi_anggaran' => 300000000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_approval_kepala_biro_2',
        ], 'Server Approval', 1);

        $this->postJson("/api/v1/permohonan-pengadaan/{$approved->permohonan_id}/approval", [
            'keputusan' => 'approve',
            'perlu_approval_wr2' => true,
            'catatan' => 'Nilai pengadaan memerlukan keputusan WR2.',
        ])->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_approval_wr2')
            ->assertJsonPath('data.status', 'Pending WR2')
            ->assertJsonPath('data.approval.0.status', 'disetujui')
            ->assertJsonPath('data.approval.0.perlu_approval_wr2', true);

        $this->assertDatabaseHas('approval_pengadaan', [
            'permohonan_id' => $approved->permohonan_id,
            'user_id' => null,
            'approval_level' => 1,
            'approval_status' => 'disetujui',
            'perlu_approval_wr2' => 1,
        ]);

        $this->postJson("/api/v1/permohonan-pengadaan/{$approved->permohonan_id}/approval", [
            'keputusan' => 'tolak',
            'catatan' => 'Permohonan tidak dapat diproses pada tahap ini.',
        ])->assertConflict();

        $rejected = $this->createRequest($requester, [
            'unit_pemohon' => 'Unit Penolakan',
            'tgl_pengajuan' => '2026-08-25',
            'alasan' => 'Permohonan untuk ditolak',
            'estimasi_anggaran' => 1000000,
            'prioritas' => 'rendah',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Penolakan', 1);

        $this->postJson("/api/v1/permohonan-pengadaan/{$rejected->permohonan_id}/approval", [
            'keputusan' => 'tolak',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['catatan']);

        $this->postJson("/api/v1/permohonan-pengadaan/{$rejected->permohonan_id}/approval", [
            'keputusan' => 'tolak',
            'catatan' => 'Dokumen tidak memenuhi kebutuhan.',
        ])->assertOk()
            ->assertJsonPath('data.status_code', 'ditolak')
            ->assertJsonPath('data.status', 'Ditolak')
            ->assertJsonPath('data.approval.0.catatan', 'Dokumen tidak memenuhi kebutuhan.');

        $this->assertDatabaseHas('approval_pengadaan', [
            'permohonan_id' => $rejected->permohonan_id,
            'approval_status' => 'ditolak',
            'catatan' => 'Dokumen tidak memenuhi kebutuhan.',
        ]);

        $revision = $this->createRequest($requester, [
            'unit_pemohon' => 'Unit Revisi',
            'tgl_pengajuan' => '2026-08-25',
            'alasan' => 'Permohonan untuk direvisi',
            'estimasi_anggaran' => 2000000,
            'prioritas' => 'sedang',
            'permohonan_status' => 'menunggu_verifikasi_biro_2',
        ], 'Barang Revisi', 1);

        $this->postJson("/api/v1/permohonan-pengadaan/{$revision->permohonan_id}/approval", [
            'keputusan' => 'revisi',
        ])->assertOk()
            ->assertJsonPath('data.status_code', 'revisi_unit_pemohon')
            ->assertJsonPath('data.sla', 'Menunggu revisi');
    }

    private function createUser(string $name): User
    {
        $role = Role::query()->create([
            'role_name' => $name.' Role '.uniqid(),
        ]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'user_name' => $name,
            'email' => uniqid('incoming-request-', true).'@example.test',
            'password' => 'password',
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createRequest(
        User $user,
        array $attributes,
        string $itemName,
        int $quantity
    ): PermohonanPengadaan {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $user->user_id,
            ...$attributes,
        ]);

        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => $itemName,
            'detail_jumlah' => $quantity,
            'spesifikasi' => 'Spesifikasi pengujian API pengajuan masuk.',
        ]);

        return $request;
    }
}
