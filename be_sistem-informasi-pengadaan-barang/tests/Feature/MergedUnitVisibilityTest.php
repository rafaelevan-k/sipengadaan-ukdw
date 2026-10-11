<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureUserHasRole;
use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MergedUnitVisibilityTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withMiddleware([Authenticate::class, EnsureUserHasRole::class]);
        $this->admin = $this->account(null, Role::SUPER_ADMIN);
    }

    public function test_merger_shares_active_requests_history_dashboard_and_years_with_all_target_accounts(): void
    {
        $a = $this->unit('A');
        $b = $this->unit('B');
        $target = $this->unit('TARGET');
        $outside = $this->unit('OUTSIDE');
        $ownerA = $this->account($a);
        $ownerB = $this->account($b);
        $ownerTarget = $this->account($target);
        $outsider = $this->account($outside);
        $oldName = $a->role_name;
        $first = $this->procurement($ownerA, $oldName, 'revisi_unit_pemohon', '2034-01-01');
        $second = $this->procurement($ownerB, $b->kode_unit, 'selesai', '2035-01-01');
        $own = $this->procurement($ownerTarget, $target->kode_unit, 'revisi_unit_pemohon', '2036-01-01');
        $hidden = $this->procurement($outsider, $outside->kode_unit);

        $this->actingAs($ownerTarget)->getJson('/api/v1/permohonan-pengadaan/'.$first->permohonan_id)->assertForbidden();
        $this->getJson('/api/v1/dashboard/unit-pemohon')->assertJsonPath('data.summary.total_pengajuan', 1);
        $this->actingAs($this->admin)->patchJson('/api/v1/super-admin/units/'.$a->role_id, ['name' => 'Renamed source A'])->assertOk();
        $this->merge([$a, $b], $target);

        foreach ([$ownerTarget, $ownerA, $ownerB] as $viewer) {
            $viewer = $viewer->fresh();
            $this->actingAs($viewer);
            $this->getJson('/api/v1/dashboard/unit-pemohon')->assertOk()
                ->assertJsonPath('data.profile.unit_code', $target->kode_unit)
                ->assertJsonPath('data.summary.total_pengajuan', 3)
                ->assertJsonPath('data.summary.pengajuan_aktif', 2)
                ->assertJsonPath('data.summary.pengajuan_selesai', 1);
            $active = $this->getJson('/api/v1/permohonan-pengadaan')->assertOk()
                ->assertJsonPath('meta.scope', 'unit')->assertJsonPath('meta.total', 2)
                ->assertJsonPath('meta.filters.years', [2036, 2035, 2034]);
            $rows = collect($active->json('data'))->keyBy('permohonan_id');
            $this->assertSame((int) $viewer->user_id === (int) $ownerA->user_id, $rows[$first->permohonan_id]['can_revise']);
            $this->assertSame((int) $viewer->user_id === (int) $ownerTarget->user_id, $rows[$own->permohonan_id]['can_revise']);
            $this->getJson('/api/v1/permohonan-pengadaan?scope=saya&status=riwayat')->assertOk()
                ->assertJsonCount(1, 'data')->assertJsonPath('data.0.permohonan_id', $second->permohonan_id);
            $this->getJson('/api/v1/permohonan-pengadaan?status=semua&tahun=2034')->assertOk()
                ->assertJsonCount(1, 'data')->assertJsonPath('data.0.permohonan_id', $first->permohonan_id);
            $this->getJson('/api/v1/permohonan-pengadaan/'.$hidden->permohonan_id)->assertForbidden();
        }

        $this->assertSame($oldName, $first->fresh()->unit_pemohon);
        $this->assertSame($ownerA->user_id, $first->fresh()->user_id);
        $this->assertSame('revisi_unit_pemohon', $first->fresh()->permohonan_status);
        $this->assertSame($target->role_id, $ownerA->fresh()->unit_id);
        $this->actingAs($outsider)->getJson('/api/v1/permohonan-pengadaan/'.$first->permohonan_id)->assertForbidden();
    }

    public function test_chained_mergers_include_every_source_and_legacy_blank_snapshots_without_leaking_other_units(): void
    {
        $a = $this->unit('CHAIN_A');
        $b = $this->unit('CHAIN_B');
        $c = $this->unit('CHAIN_C');
        $outside = $this->unit('CHAIN_OUTSIDE');
        $ownerA = $this->account($a);
        $ownerB = $this->account($b);
        $viewer = $this->account($c);
        $outsider = $this->account($outside);
        $first = $this->procurement($ownerA, '  '.strtolower($a->kode_unit).'  ');
        $second = $this->procurement($ownerB, $b->role_name);
        $legacy = $this->procurement($ownerA, null);
        $blank = $this->procurement($ownerB, '   ');
        // An account move cannot overwrite an explicit historical unit.
        $hidden = $this->procurement($ownerA, $outside->kode_unit);
        $hiddenLegacy = $this->procurement($outsider, null);
        $this->merge([$a], $b);
        $this->merge([$b], $c);

        $this->actingAs($viewer)->getJson('/api/v1/permohonan-pengadaan?status=semua')
            ->assertOk()->assertJsonCount(4, 'data');
        foreach ([$first, $second, $legacy, $blank] as $visible) {
            $this->getJson('/api/v1/permohonan-pengadaan/'.$visible->permohonan_id)->assertOk();
        }
        foreach ([$hidden, $hiddenLegacy] as $invisible) {
            $this->getJson('/api/v1/permohonan-pengadaan/'.$invisible->permohonan_id)->assertForbidden();
        }
        $this->assertSame($c->role_id, $a->fresh()->merged_into_id);

        // Legacy accounts may still have only a unit string.
        DB::table('users')->where('user_id', $viewer->user_id)->update(['unit_id' => null]);
        $this->actingAs($viewer->fresh())->getJson('/api/v1/permohonan-pengadaan?status=semua')
            ->assertOk()->assertJsonCount(4, 'data');
    }

    public function test_shared_details_timeline_and_files_use_the_same_unit_boundary(): void
    {
        Storage::fake('public');
        $source = $this->unit('FILES_SOURCE');
        $target = $this->unit('FILES_TARGET');
        $outside = $this->unit('FILES_OUTSIDE');
        $owner = $this->account($source);
        $viewer = $this->account($target);
        $outsider = $this->account($outside);
        $procurement = $this->procurement($owner, $source->kode_unit);
        $hidden = $this->procurement($outsider, $outside->kode_unit);
        Storage::disk('public')->put('merger/attachment.pdf', '%PDF-1.4 test attachment');
        Storage::disk('public')->put('merger/request.pdf', '%PDF-1.4 test purchase request');
        foreach ([$procurement, $hidden] as $item) {
            $item->update(['lampiran_file' => 'merger/attachment.pdf', 'surat_permintaan_pembelian_file' => 'merger/request.pdf']);
        }
        $this->merge([$source], $target);
        $this->actingAs($viewer);
        foreach (['', '/timeline', '/lampiran', '/surat-permintaan-pembelian'] as $suffix) {
            $this->get('/api/v1/permohonan-pengadaan/'.$procurement->permohonan_id.$suffix)->assertOk();
            $this->getJson('/api/v1/permohonan-pengadaan/'.$hidden->permohonan_id.$suffix)->assertForbidden();
        }
    }

    public function test_distribution_lists_and_totals_are_shared_but_receipt_stays_with_the_request_author(): void
    {
        $source = $this->unit('DISTRIBUTION_SOURCE');
        $target = $this->unit('DISTRIBUTION_TARGET');
        $outside = $this->unit('DISTRIBUTION_OUTSIDE');
        $owner = $this->account($source);
        $viewer = $this->account($target);
        $outsider = $this->account($outside);
        $sourceRequest = $this->procurement($owner, $source->kode_unit);
        $sourceDistribution = $this->distribution($sourceRequest, 'dikirim');
        $ownRequest = $this->procurement($viewer, $target->kode_unit, 'selesai');
        $this->distribution($ownRequest, 'diterima_unit');
        $hiddenRequest = $this->procurement($outsider, $outside->kode_unit);
        $this->distribution($hiddenRequest, 'dikirim');
        $this->merge([$source], $target);

        $this->actingAs($viewer);
        $response = $this->getJson('/api/v1/distribusi-barang?scope=saya&user_id='.$outsider->user_id)->assertOk()
            ->assertJsonPath('meta.scope', 'unit')->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.summary.total', 2)->assertJsonPath('meta.summary.dikirim', 1)
            ->assertJsonPath('meta.summary.diterima_unit', 1);
        $row = collect($response->json('data'))->firstWhere('distribusi_id', $sourceDistribution->distribusi_id);
        $this->assertFalse($row['can_confirm_receipt']);
        $this->patchJson('/api/v1/distribusi-barang/'.$sourceDistribution->distribusi_id.'/terima')->assertStatus(409);
        $this->assertSame('dikirim', $sourceDistribution->fresh()->distribusi_status);

        $this->actingAs($owner->fresh());
        $response = $this->getJson('/api/v1/distribusi-barang')->assertOk()->assertJsonPath('meta.total', 2);
        $row = collect($response->json('data'))->firstWhere('distribusi_id', $sourceDistribution->distribusi_id);
        $this->assertTrue($row['can_confirm_receipt']);
        $this->patchJson('/api/v1/distribusi-barang/'.$sourceDistribution->distribusi_id.'/terima')->assertOk();
    }

    public function test_selectors_cannot_expand_access_and_wr2_retains_its_personal_view(): void
    {
        $unit = $this->unit('SELECTOR');
        $outside = $this->unit('SELECTOR_OUTSIDE');
        $viewer = $this->account($unit);
        $peer = $this->account($unit);
        $outsider = $this->account($outside);
        $own = $this->procurement($viewer, $unit->kode_unit);
        $shared = $this->procurement($peer, $unit->kode_unit);
        $hidden = $this->procurement($outsider, $outside->kode_unit);
        $this->actingAs($viewer);
        foreach (['', '&scope=saya&user_id='.$outsider->user_id, '&scope=saya&email='.$outsider->email.'&unit='.$outside->kode_unit] as $selector) {
            $response = $this->getJson('/api/v1/permohonan-pengadaan?status=semua'.$selector)->assertOk()->assertJsonCount(2, 'data');
            $this->assertEqualsCanonicalizing([$own->permohonan_id, $shared->permohonan_id], collect($response->json('data'))->pluck('permohonan_id')->all());
        }
        $this->getJson('/api/v1/dashboard/unit-pemohon?user_id='.$outsider->user_id)->assertJsonPath('data.summary.total_pengajuan', 2);
        $this->getJson('/api/v1/permohonan-pengadaan?scope=approval_wr2')->assertForbidden();
        $this->getJson('/api/v1/permohonan-pengadaan/'.$hidden->permohonan_id)->assertForbidden();

        $wr2 = $this->account($unit, Role::WAKIL_REKTOR_2);
        $personal = $this->procurement($wr2, $unit->kode_unit);
        $this->actingAs($wr2)->getJson('/api/v1/permohonan-pengadaan?status=semua')->assertOk()
            ->assertJsonPath('meta.scope', 'saya')->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.permohonan_id', $personal->permohonan_id);
        $this->getJson('/api/v1/permohonan-pengadaan/'.$shared->permohonan_id)->assertForbidden();
    }

    public function test_read_access_does_not_allow_revising_a_peer_request_or_spoofing_its_author(): void
    {
        $source = $this->unit('REVISION_SOURCE');
        $target = $this->unit('REVISION_TARGET');
        $author = $this->account($source);
        $viewer = $this->account($target);
        $request = $this->procurement($author, $source->kode_unit, 'revisi_unit_pemohon');
        $this->merge([$source], $target);
        $this->actingAs($viewer)->getJson('/api/v1/permohonan-pengadaan/'.$request->permohonan_id)
            ->assertOk()->assertJsonPath('data.can_revise', false);
        $payload = [
            'user_id' => $author->user_id, 'nomor_tor_kas_bon_permintaan' => 'TEST/MERGER',
            'tanggal_tor_kas_bon_permintaan' => now()->toDateString(), 'kode_budget_coa' => 'TEST',
            'nama_kegiatan' => 'Merger test', 'tanggal_dibutuhkan' => now()->addDay()->toDateString(),
            'tujuan_pengiriman' => 'Target unit', 'alasan' => 'Barang baru',
            'detail_barang' => [[
                'nama_barang' => 'Test item', 'kategori_barang' => 'peralatan', 'jumlah' => 1,
                'satuan' => 'Unit', 'unit_desc' => 'Test', 'vendor_rekomendasi_user' => 'Test vendor',
                'spesifikasi' => 'Test specification', 'harga_satuan' => 100000,
            ]],
        ];
        $this->putJson('/api/v1/permohonan-pengadaan/'.$request->permohonan_id.'/revisi', $payload)->assertStatus(409);
        $this->assertSame('revisi_unit_pemohon', $request->fresh()->permohonan_status);
        $this->actingAs($author->fresh())->getJson('/api/v1/permohonan-pengadaan/'.$request->permohonan_id)
            ->assertOk()->assertJsonPath('data.can_revise', true);
    }

    private function unit(string $suffix): Role
    {
        return Role::query()->create(['kode_unit' => 'MV_'.$suffix, 'role_name' => 'Visibility '.$suffix, 'aktif' => true]);
    }

    private function account(?Role $unit, string $code = Role::UNIT_PEMOHON): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => Role::displayNameFor($code)]);

        return User::factory()->create(['role_id' => $role->role_id, 'unit_id' => $unit?->role_id, 'unit_pemohon' => $unit?->kode_unit]);
    }

    private function procurement(User $author, ?string $snapshot, string $status = 'diajukan', string $date = '2036-01-01'): PermohonanPengadaan
    {
        $request = PermohonanPengadaan::query()->create([
            'user_id' => $author->user_id, 'unit_pemohon' => $snapshot, 'nama_pengaju' => $snapshot,
            'tgl_pengajuan' => $date, 'alasan' => 'Barang baru', 'estimasi_anggaran' => 100000,
            'prioritas' => 'rendah', 'permohonan_status' => $status,
        ]);
        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id, 'nama_barang' => 'Item '.$request->permohonan_id,
            'detail_jumlah' => 1, 'satuan' => 'Unit', 'spesifikasi' => 'Merger visibility test',
            'harga_satuan' => 100000, 'kategori_barang' => 'peralatan',
        ]);

        return $request;
    }

    private function distribution(PermohonanPengadaan $request, string $status): DistribusiBarang
    {
        $supplier = Supplier::query()->create(['supplier_name' => 'Visibility Supplier', 'alamat' => 'Yogyakarta', 'no_telp' => '000', 'jenis_barang' => 'Peralatan']);
        $purchase = Pembelian::query()->create(['permohonan_id' => $request->permohonan_id, 'supplier_id' => $supplier->supplier_id, 'tgl_pesan' => '2036-01-01', 'pembelian_status' => 'selesai']);

        return DistribusiBarang::query()->create(['pembelian_id' => $purchase->pembelian_id, 'distribusi_tgl' => '2036-01-02', 'penerima' => $request->unit_pemohon, 'distribusi_status' => $status]);
    }

    /** @param array<int, Role> $sources */
    private function merge(array $sources, Role $target): void
    {
        $this->actingAs($this->admin)->postJson('/api/v1/super-admin/units/merge', [
            'source_unit_ids' => array_map(fn (Role $unit): int => (int) $unit->role_id, $sources),
            'target_unit_id' => $target->role_id,
        ])->assertOk();
    }
}
