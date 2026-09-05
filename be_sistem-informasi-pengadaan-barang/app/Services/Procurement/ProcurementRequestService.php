<?php

namespace App\Services\Procurement;

use App\Models\DetailBarangPengadaan;
use App\Models\PermohonanPengadaan;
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
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PermohonanPengadaan
    {
        $user = $this->identity->requireUnitPemohon($data);
        $attachmentPath = $this->storeAttachment($data['lampiran_file'] ?? null);

        try {
            return DB::transaction(function () use ($data, $user, $attachmentPath): PermohonanPengadaan {
                $details = $data['detail_barang'];
                $estimatedBudget = $this->estimatedBudget($details);

                $request = PermohonanPengadaan::query()->create([
                    'user_id' => $user->user_id,
                    'unit_pemohon' => $user->unit_pemohon,
                    'tgl_pengajuan' => $data['tgl_pengajuan'],
                    'alasan' => $data['alasan'],
                    'catatan' => $data['catatan'] ?? null,
                    'estimasi_anggaran' => $estimatedBudget,
                    'prioritas' => $data['prioritas'],
                    'permohonan_status' => 'diajukan',
                    'lampiran_file' => $attachmentPath,
                ]);

                foreach ($details as $detail) {
                    DetailBarangPengadaan::query()->create([
                        'permohonan_id' => $request->permohonan_id,
                        'nama_barang' => $detail['nama_barang'],
                        'detail_jumlah' => $detail['jumlah'],
                        'satuan' => $detail['satuan'],
                        'harga_satuan' => $detail['harga_satuan'] ?? 0,
                        'spesifikasi' => $detail['spesifikasi'],
                        'catatan' => $detail['catatan'] ?? null,
                    ]);
                }

                $this->auditLog->record([
                    'user_id' => $user->user_id,
                    'actor_name' => $user->user_name,
                    'actor_role' => 'Unit Pemohon',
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
