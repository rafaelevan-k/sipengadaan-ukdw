<?php

namespace App\Services\Procurement;

use App\Models\DetailBarangPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Services\Audit\AuditLogService;
use App\Services\Identity\UnitPemohonIdentityService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ProcurementRequestService
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly UnitPemohonIdentityService $identity,
        private readonly PurchaseRequestPdfService $purchaseRequestPdf,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PermohonanPengadaan
    {
        $user = $this->identity->requireRequester($data);
        $requesterUnit = $user->unit_pemohon
            ?: ($user->role?->code() === Role::WAKIL_REKTOR_2 ? 'Wakil Rektor 2' : null);
        $attachmentPath = $this->storeAttachment($data['lampiran_file'] ?? null);
        $generatedPdfPath = null;

        try {
            return DB::transaction(function () use ($data, $user, $requesterUnit, $attachmentPath, &$generatedPdfPath): PermohonanPengadaan {
                $details = $data['detail_barang'];
                $estimatedBudget = $this->estimatedBudget($details);

                $request = PermohonanPengadaan::query()->create([
                    'user_id' => $user->user_id,
                    'nama_pengaju' => Role::labelForUnit($requesterUnit)
                        ?? $user->role?->role_name
                        ?? 'Unit Pemohon',
                    'unit_pemohon' => $requesterUnit,
                    'tgl_pengajuan' => $data['tanggal_tor_kas_bon_permintaan'],
                    'alasan' => $data['alasan'],
                    'nomor_tor_kas_bon_permintaan' => $data['nomor_tor_kas_bon_permintaan'],
                    'tanggal_tor_kas_bon_permintaan' => $data['tanggal_tor_kas_bon_permintaan'],
                    'kode_budget_coa' => $data['kode_budget_coa'],
                    'nama_kegiatan' => $data['nama_kegiatan'],
                    'tanggal_dibutuhkan' => $data['tanggal_dibutuhkan'],
                    'tujuan_pengiriman' => $data['tujuan_pengiriman'],
                    'catatan' => $data['catatan'] ?? null,
                    'estimasi_anggaran' => $estimatedBudget,
                    'prioritas' => PermohonanPengadaan::prioritasDariTanggalKebutuhan(
                        $data['tanggal_dibutuhkan']
                    ),
                    'permohonan_status' => 'diajukan',
                    'lampiran_file' => $attachmentPath,
                ]);

                foreach ($details as $detail) {
                    DetailBarangPengadaan::query()->create([
                        'permohonan_id' => $request->permohonan_id,
                        'nama_barang' => $detail['nama_barang'],
                        'detail_jumlah' => $detail['jumlah'],
                        'unit_desc' => $detail['unit_desc'],
                        'vendor_rekomendasi_user' => $detail['vendor_rekomendasi_user'] ?? null,
                        'satuan' => $detail['satuan'],
                        'harga_satuan' => $detail['harga_satuan'] ?? 0,
                        'spesifikasi' => $detail['spesifikasi'],
                        'catatan' => $detail['catatan'] ?? null,
                    ]);
                }

                $request->load(['user', 'detailBarangPengadaan']);
                $generatedPdfPath = $this->purchaseRequestPdf->store($request);
                $request->forceFill([
                    'surat_permintaan_pembelian_file' => $generatedPdfPath,
                ])->save();

                $this->auditLog->record([
                    'user_id' => $user->user_id,
                    'actor_name' => $user->email,
                    'actor_role' => $user->role?->role_name ?? 'Unit Pemohon',
                    'module' => 'permohonan',
                    'action' => 'submit',
                    'action_label' => 'mengajukan permohonan pengadaan baru',
                    'reference' => $request->kodePermohonan(),
                    'description' => $request->kodePermohonan().' → '.$request->unit_pemohon,
                ]);

                return $request->load([
                    'user.role',
                    'detailBarangPengadaan',
                    'approvalPengadaan.user',
                    'laporanKerusakan',
                ]);
            });
        } catch (Throwable $exception) {
            if ($attachmentPath !== null) {
                Storage::disk('public')->delete($attachmentPath);
            }

            if ($generatedPdfPath !== null) {
                Storage::disk('public')->delete($generatedPdfPath);
            }

            throw $exception;
        }
    }

    private function storeAttachment(mixed $attachment): ?string
    {
        if (! $attachment instanceof UploadedFile) {
            return null;
        }

        return $attachment->store('procurement-requests', 'public');
    }

    /**
     * @param  array<int, array<string, mixed>>  $details
     */
    private function estimatedBudget(array $details): int
    {
        return array_reduce(
            $details,
            fn (int $total, array $detail): int => $total + (
                (int) $detail['jumlah'] * (int) ($detail['harga_satuan'] ?? 0)
            ),
            0
        );
    }
}
