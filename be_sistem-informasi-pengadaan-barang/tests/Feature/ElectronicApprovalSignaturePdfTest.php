<?php

namespace Tests\Feature;

use App\Models\ApprovalPengadaan;
use App\Models\DetailBarangPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ElectronicApprovalSignaturePdfTest extends TestCase
{
    use DatabaseTransactions;

    public function test_approval_pdf_uses_immutable_head_and_wr2_signature_snapshots(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $requester = $this->createUser('Unit Pemohon');
        $logistics = $this->createUser('Unit Logistik & Inventaris');
        $head = $this->createUser('Kepala Biro 2');
        $wr2 = $this->createUser('Wakil Rektor 2');
        $headSignaturePath = 'electronic-signatures/'.$head->user_id.'/head.png';
        $wr2SignaturePath = 'electronic-signatures/'.$wr2->user_id.'/wr2.png';

        Storage::disk('local')->put($headSignaturePath, $this->signaturePng(22, 87, 56));
        Storage::disk('local')->put($wr2SignaturePath, $this->signaturePng(126, 39, 39));
        $head->forceFill(['tanda_tangan_file' => $headSignaturePath])->save();
        $wr2->forceFill(['tanda_tangan_file' => $wr2SignaturePath])->save();

        $request = PermohonanPengadaan::query()->create([
            'user_id' => $requester->user_id,
            'unit_pemohon' => 'Unit Pengujian Tanda Tangan',
            'tgl_pengajuan' => now()->toDateString(),
            'alasan' => 'Pengujian tanda tangan elektronik pada surat permintaan pembelian.',
            'estimasi_anggaran' => 150_000_000,
            'prioritas' => 'tinggi',
            'permohonan_status' => 'menunggu_approval_kepala_biro_2',
        ]);
        DetailBarangPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'nama_barang' => 'Perangkat pengujian tanda tangan',
            'detail_jumlah' => 1,
            'spesifikasi' => 'Dipakai untuk memastikan tanda tangan masuk ke PDF.',
            'harga_satuan' => 150_000_000,
        ]);
        ApprovalPengadaan::query()->create([
            'permohonan_id' => $request->permohonan_id,
            'user_id' => $logistics->user_id,
            'approval_level' => ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2,
            'approval_status' => 'disetujui',
            'perlu_approval_wr2' => false,
            'diputuskan_pada' => now(),
        ]);

        $this->actingAs($head)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'menunggu_approval_wr2');

        $headApproval = ApprovalPengadaan::query()
            ->where('permohonan_id', $request->permohonan_id)
            ->where('approval_level', ApprovalPengadaan::LEVEL_KEPALA_BIRO_2)
            ->firstOrFail();

        $this->assertNotNull($headApproval->tanda_tangan_file);
        $this->assertNotSame($headSignaturePath, $headApproval->tanda_tangan_file);
        Storage::disk('local')->assertExists($headApproval->tanda_tangan_file);

        // Updating or removing an account signature must not alter the
        // signature that the first approver already placed on this letter.
        Storage::disk('local')->delete($headSignaturePath);
        $head->forceFill(['tanda_tangan_file' => null])->save();

        $this->actingAs($wr2)
            ->postJson("/api/v1/permohonan-pengadaan/{$request->permohonan_id}/approval", [
                'keputusan' => 'approve',
            ])
            ->assertOk()
            ->assertJsonPath('data.status_code', 'disetujui');

        $request->refresh();

        $this->assertNotNull($request->surat_permintaan_pembelian_file);
        Storage::disk('public')->assertExists($request->surat_permintaan_pembelian_file);

        $pdf = Storage::disk('public')->get($request->surat_permintaan_pembelian_file);

        $this->assertSame(2, substr_count($pdf, '/Subtype /Image'));
        $this->assertStringContainsString('/Im1 Do', $pdf);
        $this->assertStringContainsString('/Im2 Do', $pdf);
        $this->assertStringNotContainsString('(Diverifikasi,)', $pdf);
        $this->assertStringContainsString('(User Vendor)', $pdf);
        $this->assertStringContainsString('(Rekomendasi)', $pdf);
    }

    private function createUser(string $roleName): User
    {
        $role = Role::query()->firstOrCreate(['role_name' => $roleName]);

        return User::query()->create([
            'role_id' => $role->role_id,
            'email' => strtolower(str_replace(' ', '.', $roleName)).'.'.uniqid().'@example.test',
            'password' => 'password',
        ]);
    }

    private function signaturePng(int $red, int $green, int $blue): string
    {
        $image = imagecreatetruecolor(360, 120);
        $background = imagecolorallocate($image, 255, 255, 255);
        $ink = imagecolorallocate($image, $red, $green, $blue);
        imagefill($image, 0, 0, $background);
        imageline($image, 30, 86, 135, 35, $ink);
        imageline($image, 135, 35, 210, 87, $ink);
        imageline($image, 210, 87, 320, 42, $ink);

        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return is_string($png) ? $png : '';
    }
}
