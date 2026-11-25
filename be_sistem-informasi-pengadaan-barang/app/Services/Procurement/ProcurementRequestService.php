<?php

namespace App\Services\Procurement;

use App\Models\ApprovalPengadaan;
use App\Models\DetailBarangPengadaan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use App\Services\Identity\UnitPemohonIdentityService;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ProcurementRequestService
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly UnitPemohonIdentityService $identity,
        private readonly PurchaseRequestPdfService $purchaseRequestPdf,
        private readonly RequestNumberingService $numbering,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PermohonanPengadaan
    {
        $user = $this->identity->requireRequester($data);
        $requesterUnit = $user->unit_pemohon
            ?: ($user->role?->code() === Role::WAKIL_REKTOR_2 ? RequestNumberingService::WR2_UNIT_NAME : null);
        $attachmentPath = $this->storeAttachment($data['lampiran_file'] ?? null);
        $generatedPdfPath = null;
        $signatureSnapshotPath = null;

        try {
            return DB::transaction(function () use (
                $data,
                $user,
                $requesterUnit,
                $attachmentPath,
                &$generatedPdfPath,
                &$signatureSnapshotPath
            ): PermohonanPengadaan {
                $details = $data['detail_barang'];
                $estimatedBudget = $this->estimatedBudget($details);
                $reference = $this->referenceFields($user, $data, null, $estimatedBudget);

                $request = PermohonanPengadaan::query()->create([
                    'user_id' => $user->user_id,
                    'nama_pengaju' => Role::labelForUnit($requesterUnit)
                        ?? $user->role?->role_name
                        ?? 'Unit Pemohon',
                    'unit_pemohon' => $requesterUnit,
                    'tgl_pengajuan' => $data['tanggal_tor_kas_bon_permintaan'],
                    'alasan' => $data['alasan'],
                    'nomor_tor_kas_bon_permintaan' => $reference['nomor_tor_kas_bon_permintaan'],
                    'tanggal_tor_kas_bon_permintaan' => $data['tanggal_tor_kas_bon_permintaan'],
                    'kode_budget_coa' => $reference['kode_budget_coa'],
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

                $signatureSnapshotPath = $this->snapshotRequesterSignature($user, $request);

                if ($signatureSnapshotPath !== null) {
                    $request->forceFill([
                        'tanda_tangan_pemohon_file' => $signatureSnapshotPath,
                    ])->save();
                }

                foreach ($details as $detail) {
                    DetailBarangPengadaan::query()->create([
                        'permohonan_id' => $request->permohonan_id,
                        'nama_barang' => $detail['nama_barang'],
                        'kategori_barang' => $detail['kategori_barang'],
                        'detail_jumlah' => $detail['jumlah'],
                        'unit_desc' => $detail['unit_desc'],
                        'vendor_rekomendasi_user' => $detail['vendor_rekomendasi_user'],
                        'satuan' => $detail['satuan'],
                        'harga_satuan' => $detail['harga_satuan'],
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

            if ($signatureSnapshotPath !== null) {
                Storage::disk('local')->delete($signatureSnapshotPath);
            }

            throw $exception;
        }
    }

    /**
     * Update a request that has been returned to its owner for revision and
     * resubmit it to the same stage that requested the revision. In
     * particular, a revision requested by Kepala Biro 2 returns directly to
     * the Kepala Biro 2 queue without repeating the Logistics verification.
     *
     * @param  array<string, mixed>  $data
     */
    public function revise(PermohonanPengadaan $request, array $data): PermohonanPengadaan
    {
        $user = $this->identity->requireRequester($data);
        $newAttachmentPath = $this->storeAttachment($data['lampiran_file'] ?? null);
        $replacedAttachmentPath = null;
        $newSignatureSnapshotPath = null;
        $replacedSignatureSnapshotPath = null;

        try {
            $revised = DB::transaction(function () use (
                $request,
                $data,
                $user,
                $newAttachmentPath,
                &$replacedAttachmentPath,
                &$newSignatureSnapshotPath,
                &$replacedSignatureSnapshotPath
            ): PermohonanPengadaan {
                $lockedRequest = PermohonanPengadaan::query()
                    ->lockForUpdate()
                    ->findOrFail($request->permohonan_id);

                if ((int) $lockedRequest->user_id !== (int) $user->user_id) {
                    throw new DomainException('Permohonan hanya dapat direvisi oleh akun pemiliknya.');
                }

                if ($lockedRequest->statusNormal() !== 'revisi_unit_pemohon') {
                    throw new DomainException('Hanya permohonan berstatus revisi yang dapat dikirim ulang.');
                }

                $nextStatus = $this->revisionResubmissionStatus($lockedRequest);
                $details = $data['detail_barang'];
                $estimatedBudget = $this->estimatedBudget($details);
                $reference = $this->referenceFields($user, $data, $lockedRequest, $estimatedBudget);
                $replacedAttachmentPath = $lockedRequest->lampiran_file;
                $replacedSignatureSnapshotPath = $lockedRequest->tanda_tangan_pemohon_file;
                $newSignatureSnapshotPath = $this->snapshotRequesterSignature($user, $lockedRequest);

                $lockedRequest->update([
                    'tgl_pengajuan' => $data['tanggal_tor_kas_bon_permintaan'],
                    'alasan' => $data['alasan'],
                    'nomor_tor_kas_bon_permintaan' => $reference['nomor_tor_kas_bon_permintaan'],
                    'tanggal_tor_kas_bon_permintaan' => $data['tanggal_tor_kas_bon_permintaan'],
                    'kode_budget_coa' => $reference['kode_budget_coa'],
                    'nama_kegiatan' => $data['nama_kegiatan'],
                    'tanggal_dibutuhkan' => $data['tanggal_dibutuhkan'],
                    'tujuan_pengiriman' => $data['tujuan_pengiriman'],
                    'catatan' => $data['catatan'] ?? null,
                    'estimasi_anggaran' => $estimatedBudget,
                    'prioritas' => PermohonanPengadaan::prioritasDariTanggalKebutuhan(
                        $data['tanggal_dibutuhkan']
                    ),
                    'permohonan_status' => $nextStatus,
                    'lampiran_file' => $newAttachmentPath ?? $lockedRequest->lampiran_file,
                    'tanda_tangan_pemohon_file' => $newSignatureSnapshotPath,
                ]);

                $lockedRequest->detailBarangPengadaan()->delete();

                foreach ($details as $detail) {
                    DetailBarangPengadaan::query()->create([
                        'permohonan_id' => $lockedRequest->permohonan_id,
                        'nama_barang' => $detail['nama_barang'],
                        'kategori_barang' => $detail['kategori_barang'],
                        'detail_jumlah' => $detail['jumlah'],
                        'unit_desc' => $detail['unit_desc'],
                        'vendor_rekomendasi_user' => $detail['vendor_rekomendasi_user'],
                        'satuan' => $detail['satuan'],
                        'harga_satuan' => $detail['harga_satuan'],
                        'spesifikasi' => $detail['spesifikasi'],
                        'catatan' => $detail['catatan'] ?? null,
                    ]);
                }

                $lockedRequest->load(['user', 'detailBarangPengadaan']);
                $generatedPdfPath = $this->purchaseRequestPdf->store($lockedRequest);
                $lockedRequest->forceFill([
                    'surat_permintaan_pembelian_file' => $generatedPdfPath,
                ])->save();

                $this->auditLog->record([
                    'user_id' => $user->user_id,
                    'actor_name' => $user->email,
                    'actor_role' => $user->role?->role_name ?? 'Unit Pemohon',
                    'module' => 'permohonan',
                    'action' => 'submit',
                    'action_label' => 'mengirim ulang permohonan hasil revisi',
                    'reference' => $lockedRequest->kodePermohonan(),
                    'description' => $lockedRequest->kodePermohonan().' â†’ '.$nextStatus,
                ]);

                return $lockedRequest->refresh()->load([
                    'user.role',
                    'detailBarangPengadaan',
                    'approvalPengadaan.user',
                    'laporanKerusakan',
                ]);
            });

            if ($newAttachmentPath !== null
                && $replacedAttachmentPath !== null
                && $replacedAttachmentPath !== $newAttachmentPath) {
                Storage::disk('public')->delete($replacedAttachmentPath);
            }

            if ($replacedSignatureSnapshotPath !== null
                && $replacedSignatureSnapshotPath !== $newSignatureSnapshotPath) {
                Storage::disk('local')->delete($replacedSignatureSnapshotPath);
            }

            return $revised;
        } catch (Throwable $exception) {
            if ($newAttachmentPath !== null) {
                Storage::disk('public')->delete($newAttachmentPath);
            }

            if ($newSignatureSnapshotPath !== null) {
                Storage::disk('local')->delete($newSignatureSnapshotPath);
            }

            throw $exception;
        }
    }

    /**
     * Unit Pemohon and WR2 references are generated (TOR/KAS template) and
     * the budget code comes from the budget set by Kepala Biro 2. Direct
     * service calls without a template (seeders and fixtures) may still pass
     * explicit values; HTTP requests always require jenis_nomor during
     * validation.
     *
     * @param  array<string, mixed>  $data
     * @return array{nomor_tor_kas_bon_permintaan: string, kode_budget_coa: string}
     */
    private function referenceFields(
        User $user,
        array $data,
        ?PermohonanPengadaan $existing = null,
        int $estimatedBudget = 0,
    ): array {
        if (RequestNumberingService::supports($user) && filled($data['jenis_nomor'] ?? null)) {
            // Number, budget code and budget check use the current year, so
            // the TOR date (which the budget recap groups by) must match it.
            $currentYear = (int) now('Asia/Jakarta')->year;
            if ((int) substr((string) $data['tanggal_tor_kas_bon_permintaan'], 0, 4) !== $currentYear) {
                throw new DomainException(
                    "Tanggal TOR/Kas Bon/Permintaan harus berada di tahun anggaran berjalan ({$currentYear})."
                );
            }

            return $this->numbering->assign(
                $user,
                (string) ($data['jenis_nomor'] ?? ''),
                $existing,
                $estimatedBudget,
            );
        }

        return [
            'nomor_tor_kas_bon_permintaan' => (string) $data['nomor_tor_kas_bon_permintaan'],
            'kode_budget_coa' => (string) $data['kode_budget_coa'],
        ];
    }

    private function revisionResubmissionStatus(PermohonanPengadaan $request): string
    {
        $revision = ApprovalPengadaan::query()
            ->lockForUpdate()
            ->where('permohonan_id', $request->permohonan_id)
            ->whereRaw('LOWER(approval_status) = ?', ['revisi'])
            ->orderByDesc('diputuskan_pada')
            ->orderByDesc('approval_id')
            ->first();

        if ($revision === null) {
            throw new DomainException('Sumber permintaan revisi tidak ditemukan.');
        }

        return match ((int) $revision->approval_level) {
            ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2 => 'menunggu_verifikasi_biro_2',
            ApprovalPengadaan::LEVEL_KEPALA_BIRO_2 => 'menunggu_approval_kepala_biro_2',
            ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2 => 'menunggu_approval_wr2',
            default => throw new DomainException('Tahap permintaan revisi tidak valid.'),
        };
    }

    private function storeAttachment(mixed $attachment): ?string
    {
        if (! $attachment instanceof UploadedFile) {
            return null;
        }

        return $attachment->store('procurement-requests', 'public');
    }

    private function snapshotRequesterSignature(
        User $user,
        PermohonanPengadaan $request,
    ): ?string {
        $sourcePath = trim((string) $user->tanda_tangan_file);

        if ($sourcePath === '') {
            return null;
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($sourcePath)) {
            return null;
        }

        $extension = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
        $extension = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)
            ? $extension
            : 'png';
        $snapshotPath = sprintf(
            'procurement-requests/requester-signatures/%d/%s.%s',
            $request->permohonan_id,
            Str::uuid()->toString(),
            $extension
        );

        try {
            return $disk->copy($sourcePath, $snapshotPath) ? $snapshotPath : null;
        } catch (Throwable) {
            return null;
        }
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
