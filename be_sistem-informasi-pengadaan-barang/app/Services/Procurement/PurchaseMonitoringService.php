<?php

namespace App\Services\Procurement;

use App\Models\ApprovalPengadaan;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Services\Audit\AuditLogService;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PurchaseMonitoringService
{
    private const STATUS_VARIANTS = [
        'menunggu_supplier' => ['menunggu_supplier', 'Menunggu Supplier'],
        'dipesan' => ['dipesan', 'Dipesan'],
        'diproses' => ['diproses', 'Diproses'],
        'barang_diterima' => ['barang_diterima', 'Barang Diterima'],
        'selesai' => ['selesai', 'Selesai'],
        'dibatalkan' => ['dibatalkan', 'Dibatalkan'],
    ];

    private const STATUS_BERJALAN = [
        'dipesan',
        'Dipesan',
        'diproses',
        'Diproses',
        'barang_diterima',
        'Barang Diterima',
    ];

    private const STATUS_SELESAI = ['selesai', 'Selesai'];

    private const STATUS_DIBATALKAN = ['dibatalkan', 'Dibatalkan'];

    private const REQUEST_STATUS_APPROVED = [
        'disetujui',
        'Disetujui',
        'diproses_pembelian',
        'Diproses Pembelian',
    ];

    private const REQUEST_STATUS_READY = [
        'disetujui',
        'diproses_pembelian',
    ];

    private const PURCHASE_STATUS_MUTABLE = [
        'dipesan',
        'diproses',
        'barang_diterima',
        'selesai',
        'dibatalkan',
    ];

    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly DistributionMonitoringService $distribution,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftar(array $filters = []): array
    {
        $forInvoice = filter_var($filters['for_invoice'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $rows = $forInvoice ? $this->invoiceRows($filters) : $this->rows($filters);
        $availableRequests = $forInvoice
            ? []
            : collect($rows)
                ->filter(fn (array $row): bool => $row['source'] === 'permohonan'
                    && ($row['can_create_po'] ?? false))
                ->values()
                ->all();
        $limit = min(max((int) ($filters['limit'] ?? 100), 1), 100);
        $pagination = $this->paginationFor(count($rows), $filters, $limit);
        $items = array_key_exists('page', $filters)
            ? array_slice($rows, ($pagination['current_page'] - 1) * $limit, $limit)
            : array_slice($rows, 0, $limit);

        return [
            'items' => $items,
            'meta' => [
                'summary' => $this->summary(),
                'total' => count($rows),
                'limit' => $limit,
                'pagination' => $pagination,
                'mode' => $forInvoice ? 'invoice_options' : 'monitoring',
                'available_requests' => $availableRequests,
                'statuses' => [
                    'menunggu_supplier' => 'Supplier Belum Dipilih',
                    'dipesan' => 'Berjalan',
                    'diproses' => 'Berjalan',
                    'barang_diterima' => 'Berjalan',
                    'selesai' => 'Selesai',
                    'dibatalkan' => 'Dibatalkan',
                ],
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Create a PO only after Logistics and Head of Bureau 2 have approved the
     * request. WR2 approval is additionally required when the stored budget
     * exceeds the server-side threshold.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Pembelian
    {
        return DB::transaction(function () use ($data): Pembelian {
            $request = PermohonanPengadaan::query()
                ->with(['approvalPengadaan', 'pembelian'])
                ->lockForUpdate()
                ->findOrFail((int) $data['permohonan_id']);

            $this->assertRequestReadyForPurchase($request);

            if ($request->pembelian()
                ->whereNotIn('pembelian_status', self::STATUS_DIBATALKAN)
                ->exists()) {
                throw new DomainException('Permohonan pengadaan ini sudah memiliki PO yang aktif.');
            }

            $purchase = Pembelian::query()->create([
                'permohonan_id' => $request->permohonan_id,
                'supplier_id' => (int) $data['supplier_id'],
                'tgl_pesan' => $data['tgl_pesan'],
                'pembelian_status' => $this->purchaseStatus($data['pembelian_status'] ?? 'dipesan'),
            ]);

            if ($request->statusNormal() === 'disetujui') {
                $request->update(['permohonan_status' => 'diproses_pembelian']);
            }

            $this->recordPurchaseAudit(
                $purchase,
                'create',
                'membuat PO untuk permohonan pengadaan'
            );
            $this->distribution->ensureCompletedPurchaseDistribution($purchase, true);

            return $purchase->load([
                'supplier',
                'permohonanPengadaan.user',
                'permohonanPengadaan.detailBarangPengadaan',
                'permohonanPengadaan.approvalPengadaan.user',
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Pembelian $purchase, array $data): Pembelian
    {
        return DB::transaction(function () use ($purchase, $data): Pembelian {
            $lockedPurchase = Pembelian::query()
                ->lockForUpdate()
                ->findOrFail($purchase->pembelian_id);

            $lockedPurchase->update([
                'supplier_id' => (int) $data['supplier_id'],
                'tgl_pesan' => $data['tgl_pesan'],
                'pembelian_status' => $this->purchaseStatus(
                    $data['pembelian_status'] ?? $lockedPurchase->pembelian_status
                ),
            ]);

            $this->recordPurchaseAudit(
                $lockedPurchase,
                'update',
                'memperbarui data PO'
            );
            $this->distribution->ensureCompletedPurchaseDistribution($lockedPurchase, true);

            return $lockedPurchase->load([
                'supplier',
                'permohonanPengadaan.user',
                'permohonanPengadaan.detailBarangPengadaan',
                'permohonanPengadaan.approvalPengadaan.user',
            ]);
        });
    }

    public function delete(Pembelian $purchase): void
    {
        DB::transaction(function () use ($purchase): void {
            $lockedPurchase = Pembelian::query()
                ->lockForUpdate()
                ->findOrFail($purchase->pembelian_id);

            if ($lockedPurchase->invoice()->exists() || $lockedPurchase->distribusiBarang()->exists()) {
                throw new DomainException(
                    'PO tidak dapat dihapus karena sudah memiliki invoice atau distribusi barang.'
                );
            }

            $request = $lockedPurchase->permohonanPengadaan()
                ->lockForUpdate()
                ->first();
            $reference = $this->purchaseCode($lockedPurchase->tgl_pesan, $lockedPurchase->pembelian_id);

            $lockedPurchase->delete();

            if ($request?->statusNormal() === 'diproses_pembelian'
                && ! $request->pembelian()
                    ->whereNotIn('pembelian_status', self::STATUS_DIBATALKAN)
                    ->exists()) {
                $request->update(['permohonan_status' => 'disetujui']);
            }

            $this->auditLog->record([
                'module' => 'pembelian',
                'action' => 'delete',
                'action_label' => 'menghapus PO',
                'reference' => $reference,
                'description' => $reference.' → PO dihapus',
            ]);
        });
    }

    /**
     * Return one purchase with the same shape used by the monitoring endpoint.
     *
     * @return array<string, mixed>
     */
    public function purchaseData(Pembelian $purchase): array
    {
        $row = $this->purchaseRow($purchase->load([
            'supplier',
            'permohonanPengadaan.user',
            'permohonanPengadaan.detailBarangPengadaan',
            'permohonanPengadaan.approvalPengadaan.user',
        ]));

        return array_diff_key($row, ['_sort_date' => true, '_sort_id' => true]);
    }

    private function assertRequestReadyForPurchase(PermohonanPengadaan $request): void
    {
        if (! in_array($request->statusNormal(), self::REQUEST_STATUS_READY, true)) {
            throw new DomainException(
                'PO hanya dapat dibuat setelah permohonan mendapatkan seluruh approval yang diperlukan.'
            );
        }

        $approvals = $request->approvalPengadaan;
        $logisticsApproval = $approvals->first(
            fn (ApprovalPengadaan $approval): bool => (int) $approval->approval_level
                === ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2
        );
        $headApproval = $approvals->first(
            fn (ApprovalPengadaan $approval): bool => (int) $approval->approval_level
                === ApprovalPengadaan::LEVEL_KEPALA_BIRO_2
        );
        $wr2Approval = $approvals->first(
            fn (ApprovalPengadaan $approval): bool => (int) $approval->approval_level
                === ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2
        );

        if (! $this->approvalIsApproved($logisticsApproval)) {
            throw new DomainException('PO belum dapat dibuat karena verifikasi Unit Logistik belum disetujui.');
        }

        if (! $this->approvalIsApproved($headApproval)) {
            throw new DomainException('PO belum dapat dibuat karena approval Kepala Biro 2 belum disetujui.');
        }

        if ($request->requiresWr2Approval() && ! $this->approvalIsApproved($wr2Approval)) {
            throw new DomainException('PO belum dapat dibuat karena approval Wakil Rektor 2 masih diperlukan.');
        }
    }

    private function approvalIsApproved(?ApprovalPengadaan $approval): bool
    {
        if ($approval === null) {
            return false;
        }

        return in_array(
            strtolower(trim(str_replace(' ', '_', (string) $approval->approval_status))),
            ['disetujui', 'approved'],
            true
        );
    }

    private function purchaseStatus(mixed $status): string
    {
        $normalised = $this->normaliseStatus((string) $status);

        if (! in_array($normalised, self::PURCHASE_STATUS_MUTABLE, true)) {
            throw new DomainException('Status PO tidak valid.');
        }

        return $normalised;
    }

    private function recordPurchaseAudit(Pembelian $purchase, string $action, string $actionLabel): void
    {
        $purchase->loadMissing('supplier');
        $reference = $this->purchaseCode($purchase->tgl_pesan, $purchase->pembelian_id);

        $this->auditLog->record([
            'module' => 'pembelian',
            'action' => $action,
            'action_label' => $actionLabel,
            'reference' => $reference,
            'description' => $reference.' → '.$purchase->supplier?->supplier_name,
        ]);
    }

    /**
     * Return only concrete purchases whose request has passed the approval
     * stage and can therefore be selected as an invoice source.
     *
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function invoiceRows(array $filters): array
    {
        return $this->purchaseQuery($filters, true)
            ->orderByDesc('tgl_pesan')
            ->orderByDesc('pembelian_id')
            ->get()
            ->map(fn (Pembelian $purchase): array => $this->purchaseRow($purchase))
            ->map(fn (array $row): array => array_diff_key($row, ['_sort_date' => true, '_sort_id' => true]))
            ->all();
    }

    /**
     * @return array<string, int>
     */
    private function summary(): array
    {
        $waitingSupplierRequests = PermohonanPengadaan::query()
            ->whereIn('permohonan_status', self::REQUEST_STATUS_APPROVED)
            ->whereDoesntHave(
                'pembelian',
                fn (Builder $purchase): Builder => $purchase
                    ->whereNotIn('pembelian_status', self::STATUS_DIBATALKAN)
            )
            ->count();
        $waitingSupplierPurchases = Pembelian::query()
            ->whereIn('pembelian_status', $this->statusVariants(['menunggu_supplier']))
            ->count();

        return [
            'supplier_belum_dipilih' => $waitingSupplierRequests + $waitingSupplierPurchases,
            'po_belum_dibuat' => $waitingSupplierRequests + $waitingSupplierPurchases,
            'pembelian_berjalan' => Pembelian::query()
                ->whereIn('pembelian_status', self::STATUS_BERJALAN)
                ->count(),
            'pembelian_selesai' => Pembelian::query()
                ->whereIn('pembelian_status', self::STATUS_SELESAI)
                ->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    private function rows(array $filters): array
    {
        $rows = $this->actualPurchaseRows($filters)
            ->concat($this->waitingSupplierRows($filters))
            ->all();

        usort($rows, function (array $left, array $right): int {
            $dateComparison = strcmp($right['_sort_date'], $left['_sort_date']);

            return $dateComparison !== 0
                ? $dateComparison
                : $right['_sort_id'] <=> $left['_sort_id'];
        });

        return array_map(
            fn (array $row): array => array_diff_key($row, ['_sort_date' => true, '_sort_id' => true]),
            $rows
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function actualPurchaseRows(array $filters): Collection
    {
        return $this->purchaseQuery($filters)
            ->get()
            ->map(fn (Pembelian $purchase): array => $this->purchaseRow($purchase));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function waitingSupplierRows(array $filters): Collection
    {
        if (! empty($filters['supplier_id'])) {
            return collect();
        }

        $query = PermohonanPengadaan::query()
            ->with(['user', 'detailBarangPengadaan', 'approvalPengadaan.user'])
            ->whereIn('permohonan_status', self::REQUEST_STATUS_APPROVED)
            ->whereDoesntHave(
                'pembelian',
                fn (Builder $purchase): Builder => $purchase
                    ->whereNotIn('pembelian_status', self::STATUS_DIBATALKAN)
            );

        $this->applySearchToRequestQuery($query, $filters['q'] ?? null);

        if (! empty($filters['status'])) {
            $status = $this->normaliseStatus((string) $filters['status']);

            if (! in_array($status, ['menunggu_supplier', 'disetujui', 'diproses_pembelian'], true)) {
                return collect();
            }

            if (in_array($status, ['disetujui', 'diproses_pembelian'], true)) {
                $query->whereIn(
                    'permohonan_status',
                    $status === 'disetujui'
                        ? ['disetujui', 'Disetujui']
                        : ['diproses_pembelian', 'Diproses Pembelian']
                );
            }
        }

        return $query
            ->get()
            ->map(fn (PermohonanPengadaan $request): array => $this->waitingSupplierRow($request));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function purchaseQuery(array $filters, bool $approvedRequestOnly = false): Builder
    {
        $query = Pembelian::query()
            ->with([
                'supplier',
                'permohonanPengadaan.user',
                'permohonanPengadaan.detailBarangPengadaan',
                'permohonanPengadaan.approvalPengadaan.user',
            ])
            ->whereNotIn('pembelian_status', self::STATUS_DIBATALKAN);

        if ($approvedRequestOnly) {
            $query->whereHas('permohonanPengadaan', fn (Builder $request): Builder => $request
                ->whereIn('permohonan_status', self::REQUEST_STATUS_APPROVED));
        }

        if (! empty($filters['supplier_id'])) {
            $query->where('supplier_id', (int) $filters['supplier_id']);
        }

        if (! empty($filters['status'])) {
            $status = $this->normaliseStatus((string) $filters['status']);

            if ($status === 'berjalan') {
                $query->whereIn('pembelian_status', self::STATUS_BERJALAN);
            } elseif (array_key_exists($status, self::STATUS_VARIANTS)) {
                $query->whereIn('pembelian_status', $this->statusVariants([$status]));
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $this->applySearchToPurchaseQuery($query, $filters['q'] ?? null);

        return $query;
    }

    private function purchaseRow(Pembelian $purchase): array
    {
        $request = $purchase->permohonanPengadaan;
        $status = $this->normaliseStatus((string) $purchase->pembelian_status);
        $waitingSupplier = $status === 'menunggu_supplier';
        $detail = $request?->detailBarangPengadaan->first();
        $date = $purchase->tgl_pesan;

        return [
            'pembelian_id' => $purchase->pembelian_id,
            'permohonan_id' => $purchase->permohonan_id,
            'id' => $this->purchaseCode($date, $purchase->pembelian_id),
            'supplier_id' => $waitingSupplier ? null : $purchase->supplier_id,
            'supplier_code' => $waitingSupplier ? null : $purchase->supplier?->kodeSupplier(),
            'supplier' => $waitingSupplier ? '—' : ($purchase->supplier?->supplier_name ?? '—'),
            'supplierType' => $waitingSupplier
                ? 'Belum ditentukan'
                : ($purchase->supplier?->jenis_barang ?? 'Lainnya'),
            'barang' => $detail?->nama_barang ?? 'Detail barang belum tersedia',
            'qty' => $detail ? $detail->detail_jumlah.' unit' : '—',
            'qty_value' => $detail?->detail_jumlah,
            'tanggal' => $date?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $date?->toDateString(),
            'statusPembelian' => $this->statusLabel($status),
            'statusPembelianCode' => $status,
            'statusPO' => $this->poStatusLabel($status),
            'statusPOCode' => $this->poStatusCode($status),
            'source' => 'pembelian',
            ...$this->requestMetadata($request),
            '_sort_date' => $date?->toDateString() ?? '',
            '_sort_id' => $purchase->pembelian_id,
        ];
    }

    private function waitingSupplierRow(PermohonanPengadaan $request): array
    {
        $detail = $request->detailBarangPengadaan->first();
        $date = $request->tgl_pengajuan;

        return [
            'pembelian_id' => null,
            'permohonan_id' => $request->permohonan_id,
            'id' => $this->purchaseCode($date, $request->permohonan_id),
            'supplier_id' => null,
            'supplier_code' => null,
            'supplier' => '—',
            'supplierType' => 'Belum ditentukan',
            'barang' => $detail?->nama_barang ?? 'Detail barang belum tersedia',
            'qty' => $detail ? $detail->detail_jumlah.' unit' : '—',
            'qty_value' => $detail?->detail_jumlah,
            'tanggal' => $date?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $date?->toDateString(),
            'statusPembelian' => 'Supplier Belum Dipilih',
            'statusPembelianCode' => 'menunggu_supplier',
            'statusPO' => 'Belum Dibuat',
            'statusPOCode' => 'belum_dibuat',
            'source' => 'permohonan',
            ...$this->requestMetadata($request),
            '_sort_date' => $date?->toDateString() ?? '',
            '_sort_id' => $request->permohonan_id,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function requestMetadata(?PermohonanPengadaan $request): array
    {
        if ($request === null) {
            return [
                'permohonan_code' => null,
                'unit_pemohon' => null,
                'nama_pengaju' => null,
                'alasan' => null,
                'estimasi_anggaran' => null,
                'tanggal_dibutuhkan_iso' => null,
                'approval' => [],
            ];
        }

        return [
            'permohonan_code' => $request->kodePermohonan(),
            'unit_pemohon' => $request->unit_pemohon ?: $request->user?->email,
            'nama_pengaju' => $request->rolePengaju(),
            'alasan' => $request->alasan,
            'estimasi_anggaran' => (int) $request->estimasi_anggaran,
            'tanggal_dibutuhkan_iso' => $request->tanggal_dibutuhkan?->toDateString(),
            'can_create_po' => $this->requestCanCreatePurchase($request),
            'approval' => $request->approvalPengadaan
                ->map(fn (ApprovalPengadaan $approval): array => [
                    'approval_id' => $approval->approval_id,
                    'level_label' => $approval->levelLabel(),
                    'status' => $approval->approval_status,
                    'pemberi_keputusan' => $approval->user?->email,
                    'catatan' => $approval->catatan,
                    'perlu_approval_wr2' => (int) $approval->approval_level === ApprovalPengadaan::LEVEL_KEPALA_BIRO_2
                        ? $request->requiresWr2Approval()
                        : (bool) $approval->perlu_approval_wr2,
                    'diputuskan_pada' => $approval->diputuskan_pada?->toIso8601String(),
                ])
                ->values()
                ->all(),
        ];
    }

    private function requestCanCreatePurchase(PermohonanPengadaan $request): bool
    {
        if (! in_array($request->statusNormal(), self::REQUEST_STATUS_READY, true)) {
            return false;
        }

        $approvals = $request->approvalPengadaan;
        $logisticsApproval = $approvals->first(
            fn (ApprovalPengadaan $approval): bool => (int) $approval->approval_level
                === ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2
        );
        $headApproval = $approvals->first(
            fn (ApprovalPengadaan $approval): bool => (int) $approval->approval_level
                === ApprovalPengadaan::LEVEL_KEPALA_BIRO_2
        );
        $wr2Approval = $approvals->first(
            fn (ApprovalPengadaan $approval): bool => (int) $approval->approval_level
                === ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2
        );

        return $this->approvalIsApproved($logisticsApproval)
            && $this->approvalIsApproved($headApproval)
            && (! $request->requiresWr2Approval() || $this->approvalIsApproved($wr2Approval));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applySearchToPurchaseQuery(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $possibleId = $this->extractId($search, 'PBL');

        $query->where(function (Builder $query) use ($search, $possibleId): void {
            $query
                ->whereHas('supplier', fn (Builder $supplier) => $supplier
                    ->where('supplier_name', 'like', "%{$search}%"))
                ->orWhereHas('permohonanPengadaan', function (Builder $request) use ($search): void {
                    $request
                        ->where('unit_pemohon', 'like', "%{$search}%")
                        ->orWhere('alasan', 'like', "%{$search}%")
                        ->orWhereHas('detailBarangPengadaan', fn (Builder $detail) => $detail
                            ->where('nama_barang', 'like', "%{$search}%"));
                });

            if ($possibleId !== null) {
                $query->orWhere('pembelian_id', $possibleId);
            }
        });
    }

    private function applySearchToRequestQuery(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $possibleId = $this->extractId($search, 'PBL');

        $query->where(function (Builder $query) use ($search, $possibleId): void {
            $query
                ->where('unit_pemohon', 'like', "%{$search}%")
                ->orWhere('alasan', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user) => $user
                    ->where('email', 'like', "%{$search}%"))
                ->orWhereHas('detailBarangPengadaan', fn (Builder $detail) => $detail
                    ->where('nama_barang', 'like', "%{$search}%"));

            if ($possibleId !== null) {
                $query->orWhere('permohonan_id', $possibleId);
            }
        });
    }

    private function normaliseStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'supplier belum dipilih', 'menunggu supplier', 'menunggu_supplier' => 'menunggu_supplier',
            'berjalan' => 'berjalan',
            'dipesan' => 'dipesan',
            'diproses' => 'diproses',
            'barang diterima', 'barang_diterima' => 'barang_diterima',
            'selesai' => 'selesai',
            'dibatalkan' => 'dibatalkan',
            'disetujui' => 'disetujui',
            'diproses pembelian', 'diproses_pembelian' => 'diproses_pembelian',
            default => str_replace(' ', '_', strtolower(trim($status))),
        };
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'menunggu_supplier' => 'Supplier Belum Dipilih',
            'dipesan', 'diproses', 'barang_diterima' => 'Berjalan',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function poStatusLabel(string $status): string
    {
        return match ($status) {
            'menunggu_supplier' => 'Belum Dibuat',
            'dipesan', 'diproses', 'barang_diterima' => 'PO Diterbitkan',
            'selesai' => 'PO Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => 'Belum Ditentukan',
        };
    }

    private function poStatusCode(string $status): string
    {
        return match ($status) {
            'menunggu_supplier' => 'belum_dibuat',
            'dipesan', 'diproses', 'barang_diterima' => 'diterbitkan',
            'selesai' => 'selesai',
            'dibatalkan' => 'dibatalkan',
            default => 'belum_ditentukan',
        };
    }

    private function purchaseCode(?CarbonInterface $date, int $id): string
    {
        return sprintf('PBL-%s-%04d', $date?->format('Y') ?? now()->format('Y'), $id);
    }

    /**
     * @param  array<int, string>  $statuses
     * @return array<int, string>
     */
    private function statusVariants(array $statuses): array
    {
        return collect($statuses)
            ->flatMap(fn (string $status): array => self::STATUS_VARIANTS[$status] ?? [$status])
            ->unique()
            ->values()
            ->all();
    }

    private function extractId(string $search, string $prefix): ?int
    {
        if (preg_match('/(?:'.preg_quote($prefix, '/').'\-\d{4}\-)?(\d+)$/i', $search, $matches) !== 1) {
            return null;
        }

        return (int) $matches[1];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{current_page: int, per_page: int, total: int, last_page: int, from: int|null, to: int|null}
     */
    private function paginationFor(int $total, array $filters, int $limit): array
    {
        $page = max((int) ($filters['page'] ?? 1), 1);
        $lastPage = max((int) ceil($total / $limit), 1);
        $currentPage = min($page, $lastPage);
        $from = $total > 0 ? (($currentPage - 1) * $limit) + 1 : null;
        $to = $total > 0 ? min($currentPage * $limit, $total) : null;

        return [
            'current_page' => $currentPage,
            'per_page' => $limit,
            'total' => $total,
            'last_page' => $lastPage,
            'from' => $from,
            'to' => $to,
        ];
    }
}
