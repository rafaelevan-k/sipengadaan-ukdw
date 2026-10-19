<?php

namespace App\Services\Procurement;

use App\Models\ApprovalPengadaan;
use App\Models\AuditLog;
use App\Models\LaporanKerusakan;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use App\Services\Identity\UnitPemohonIdentityService;
use App\Services\Identity\UnitProcurementAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UnitPemohonStatusService
{
    private const FINAL_STATUS_VARIANTS = [
        'selesai',
        'Selesai',
        'ditolak',
        'Ditolak',
        'dibatalkan',
        'Dibatalkan',
        'arsip',
        'Arsip',
        'ditutup',
        'Ditutup',
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const STATUS_VARIANTS = [
        'diajukan' => ['diajukan', 'Diajukan'],
        'menunggu_verifikasi_biro_2' => [
            'menunggu_verifikasi_biro_2',
            'Menunggu Verifikasi',
            'Menunggu Verifikasi Biro 2',
        ],
        'menunggu_approval_kepala_biro_2' => [
            'menunggu_approval_kepala_biro_2',
            'Pending Kepala Biro',
            'Pending Kepala Biro 2',
        ],
        'menunggu_approval_wr2' => ['menunggu_approval_wr2', 'Pending WR2'],
        'revisi_unit_pemohon' => ['revisi_unit_pemohon', 'Revisi', 'Revisi Unit Pemohon'],
        'disetujui' => ['disetujui', 'Disetujui'],
        'diproses_pembelian' => ['diproses_pembelian', 'Diproses Pembelian'],
        'selesai' => ['selesai', 'Selesai'],
        'ditolak' => ['ditolak', 'Ditolak'],
        'dibatalkan' => ['dibatalkan', 'Dibatalkan'],
        'arsip' => ['arsip', 'Arsip'],
        'ditutup' => ['ditutup', 'Ditutup'],
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const CATEGORY_SUPPLIER_VARIANTS = [
        'peralatan' => [
            'peralatan',
            'peralatan ti',
            'peralatan teknologi informasi',
            'peralatan laboratorium',
            'perlengkapan lab',
        ],
        'perabotan' => ['perabotan'],
        'alat_tulis_kantor' => ['atk', 'alat tulis kantor'],
    ];

    public function __construct(
        private readonly UnitPemohonIdentityService $identity,
        private readonly UnitProcurementAccessService $access,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftar(array $filters = []): array
    {
        $resolvedUser = $this->identity->resolve($filters);
        $user = $resolvedUser?->role?->code() === Role::WAKIL_REKTOR_2
            ? $this->identity->requireRequester($filters)
            : $this->identity->requireUnitPemohon($filters);
        $statusFilter = $this->normaliseStatusFilter($filters['status'] ?? 'aktif');
        $categoryFilter = $this->normaliseCategoryFilter($filters['kategori'] ?? null);
        $yearFilter = $this->normaliseYearFilter($filters['tahun'] ?? null);
        $query = $this->baseQuery($user);

        $this->applyStatusFilter($query, $statusFilter);
        $this->applySearch($query, $filters['q'] ?? null);
        $this->applyCategoryFilter($query, $categoryFilter);

        if ($yearFilter !== null) {
            $query->whereYear('tgl_pengajuan', $yearFilter);
        }

        $limit = min(max((int) ($filters['limit'] ?? 100), 1), 100);
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $limit));
        $page = min(max((int) ($filters['page'] ?? 1), 1), $lastPage);
        $activeTotal = (clone $query)
            ->whereNotIn('permohonan_status', self::FINAL_STATUS_VARIANTS)
            ->count();
        $requests = (clone $query)
            ->forPage($page, $limit)
            ->get();
        $receiptDates = $this->receiptDates($requests);
        $rows = $requests
            ->map(fn (PermohonanPengadaan $request): array => $this->row($request, $receiptDates) + [
                'can_revise' => (int) $request->user_id === (int) $user->user_id
                    && $request->statusNormal() === 'revisi_unit_pemohon',
            ])
            ->values();

        return [
            'items' => $rows->all(),
            'meta' => [
                'profile' => [
                    'user_id' => $user->user_id,
                    'name' => $user->email,
                    'unit' => $this->unitLabel($user->unit_pemohon ?: 'Wakil Rektor 2'),
                    'unit_code' => $user->unit_pemohon,
                ],
                'summary' => [
                    'total' => $total,
                    'aktif' => $activeTotal,
                ],
                'total' => $total,
                'limit' => $limit,
                'pagination' => [
                    'current_page' => $page,
                    'last_page' => $lastPage,
                    'per_page' => $limit,
                    'total' => $total,
                    'from' => $total === 0 ? null : (($page - 1) * $limit) + 1,
                    'to' => $total === 0 ? null : min($page * $limit, $total),
                ],
                'scope' => $this->access->scopeName($user),
                'status' => $statusFilter,
                'filters' => [
                    'years' => $this->availableYears($user),
                ],
                'statuses' => [
                    'diajukan' => 'Menunggu Verifikasi',
                    'menunggu_approval_kepala_biro_2' => 'Pending Kepala Biro',
                    'menunggu_approval_wr2' => 'Pending WR2',
                    'revisi_unit_pemohon' => 'Revisi Diminta',
                    'disetujui' => 'Disetujui',
                    'diproses_pembelian' => 'Diproses Pembelian',
                    'siap_distribusi' => 'Siap Distribusi',
                    'dikirim' => 'Dikirim',
                    'sedang_dalam_proses_distribusi' => 'Sedang Dalam Proses Distribusi',
                    'selesai' => 'Selesai',
                    'ditolak' => 'Ditolak',
                    'dibatalkan' => 'Dibatalkan',
                    'arsip' => 'Arsip',
                    'ditutup' => 'Ditutup',
                ],
                'query' => [
                    'q' => (string) ($filters['q'] ?? ''),
                    'status' => $statusFilter,
                    'kategori' => $categoryFilter ?? 'semua',
                    'tahun' => $yearFilter,
                    'page' => $page,
                ],
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    private function baseQuery(User $user): Builder
    {
        return $this->access->constrain(PermohonanPengadaan::query(), $user)
            ->with([
                'user.role',
                'detailBarangPengadaan',
                'approvalPengadaan.user',
                'laporanKerusakan.verifikasiKerusakan',
                'pembelian.supplier',
                'pembelian.invoice.pembayaran',
                'pembelian.distribusiBarang',
            ])
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('permohonan_id');
    }

    private function applyStatusFilter(Builder $query, string $status): void
    {
        if ($status === 'aktif') {
            $query->whereNotIn('permohonan_status', self::FINAL_STATUS_VARIANTS);

            return;
        }

        if ($status === 'riwayat') {
            $query->whereIn('permohonan_status', self::FINAL_STATUS_VARIANTS);

            return;
        }

        if ($status === 'semua') {
            return;
        }

        $query->whereIn('permohonan_status', $this->statusVariants($status));
    }

    private function applySearch(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $requestId = $this->extractId($search);

        $query->where(function (Builder $request) use ($search, $requestId): void {
            $request
                ->where('alasan', 'like', "%{$search}%")
                ->orWhere('unit_pemohon', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user): Builder => $user
                    ->where('email', 'like', "%{$search}%"))
                ->orWhereHas('detailBarangPengadaan', fn (Builder $detail): Builder => $detail
                    ->where('nama_barang', 'like', "%{$search}%"));

            if ($requestId !== null) {
                $request->orWhere('permohonan_id', $requestId);
            }
        });
    }

    private function applyCategoryFilter(Builder $query, ?string $category): void
    {
        if ($category === null) {
            return;
        }

        $variants = self::CATEGORY_SUPPLIER_VARIANTS[$category];
        $placeholders = implode(', ', array_fill(0, count($variants), '?'));

        $query->where(function (Builder $request) use ($category, $placeholders, $variants): void {
            $request
                ->whereHas(
                    'detailBarangPengadaan',
                    fn (Builder $detail): Builder => $detail->where('kategori_barang', $category)
                )
                ->orWhereHas(
                    'pembelian.supplier',
                    fn (Builder $supplier): Builder => $supplier
                        ->whereRaw("LOWER(TRIM(jenis_barang)) IN ({$placeholders})", $variants)
                );
        });
    }

    /** @return array<string, string> */
    private function receiptDates(Collection $requests): array
    {
        $keys = $requests->flatMap(fn ($request) => $request->pembelian)
            ->filter(fn ($purchase): bool => $this->normalisePurchaseStatus($purchase->pembelian_status) !== 'dibatalkan')
            ->flatMap(fn ($purchase) => $purchase->distribusiBarang)
            ->filter(fn ($distribution): bool => $this->normaliseDistributionStatus($distribution->distribusi_status) === 'diterima_unit')
            ->map(fn ($distribution): string => 'distribusi.terima.'.$distribution->distribusi_id);

        if ($keys->isEmpty()) {
            return [];
        }

        return AuditLog::query()->where('module', 'distribusi')->where('action', 'receive')
            ->where('status', AuditLog::STATUS_BERHASIL)->whereIn('event_key', $keys)
            ->get(['event_key', 'created_at'])
            ->filter(fn ($event): bool => $event->created_at !== null)
            ->mapWithKeys(fn ($event): array => [
                $event->event_key => $event->created_at->timezone('Asia/Jakarta')->toDateString(),
            ])->all();
    }

    /** @return array<string, mixed> */
    private function row(PermohonanPengadaan $request, array $receiptDates = []): array
    {
        $details = $request->detailBarangPengadaan;
        $mainItem = $details->first();
        $statusCode = $request->statusNormal();
        $activePurchases = $request->pembelian
            ->filter(fn ($item): bool => $this->normalisePurchaseStatus($item->pembelian_status) !== 'dibatalkan')
            ->values();
        $purchase = $activePurchases
            ->sortByDesc(fn ($item): int => $item->tgl_pesan?->getTimestamp() ?? 0)
            ->first();
        $purchaseStatus = $purchase
            ? $this->normalisePurchaseStatus($purchase->pembelian_status)
            : null;
        $distribution = $activePurchases
            ->flatMap(fn ($item) => $item->distribusiBarang)
            ->sortByDesc(fn ($item): int => $item->distribusi_tgl?->getTimestamp() ?? 0)
            ->first();
        $distributionStatus = $distribution
            ? $this->normaliseDistributionStatus($distribution->distribusi_status)
            : null;
        $approval = $request->approvalPengadaan
            ->sortByDesc(fn ($item): int => $item->diputuskan_pada?->getTimestamp() ?? $item->approval_id)
            ->first();
        $damageReport = $request->laporanKerusakan;
        $latestKrtVerification = $damageReport?->verifikasiKerusakan
            ?->sortByDesc('verifikasi_id')
            ->first();
        $automaticRejectionNote = $statusCode === 'ditolak'
            && $request->requiresKrtDamageVerification()
            && $damageReport?->statusNormal() === LaporanKerusakan::STATUS_TIDAK_RUSAK
            ? 'Permohonan ditolak otomatis karena Unit KRT menyatakan barang tidak rusak.'
                .(filled($latestKrtVerification?->catatan)
                    ? ' Catatan KRT: '.$latestKrtVerification->catatan
                    : '')
            : null;
        $approvalNote = $approval?->catatan ?? $automaticRejectionNote;
        $rejection = $request->approvalPengadaan
            ->filter(fn ($item): bool => strtolower(trim((string) $item->approval_status)) === 'ditolak')
            ->sortByDesc(fn ($item): int => $item->diputuskan_pada?->getTimestamp() ?? 0)->first();
        $rejectedDate = $statusCode === 'ditolak'
            ? ($rejection?->diputuskan_pada?->copy()->timezone('Asia/Jakarta')->toDateString()
                ?? ($automaticRejectionNote !== null ? $latestKrtVerification?->verifikasi_tgl?->toDateString() : null))
            : null;
        $completionDates = $activePurchases->flatMap(fn ($item) => $item->distribusiBarang)
            ->filter(fn ($item): bool => $this->normaliseDistributionStatus($item->distribusi_status) === 'diterima_unit')
            ->map(fn ($item): ?string => $receiptDates['distribusi.terima.'.$item->distribusi_id] ?? null);
        $completedDate = in_array($statusCode, ['selesai', 'arsip'], true)
            && $completionDates->isNotEmpty() && $completionDates->every(fn ($date): bool => $date !== null)
            ? $completionDates->sort()->last()
            : null;
        $unitCode = $request->unit_pemohon ?: $request->user?->unit_pemohon;
        $sla = $request->ringkasanSla();
        $isActive = ! in_array($statusCode, ['selesai', 'ditolak', 'dibatalkan', 'arsip', 'ditutup'], true);

        return [
            'permohonan_id' => $request->permohonan_id,
            'id' => $request->kodePermohonan(),
            'user_id' => $request->user_id,
            'unit' => $this->unitLabel($unitCode),
            'unit_code' => $unitCode,
            'pengaju' => $request->rolePengaju(),
            'nama_pengaju' => $request->rolePengaju(),
            'nomor_tor_kas_bon_permintaan' => $request->nomor_tor_kas_bon_permintaan,
            'tanggal_tor_kas_bon_permintaan' => $request->tanggal_tor_kas_bon_permintaan?->toDateString(),
            'kode_budget_coa' => $request->kode_budget_coa,
            'nama_kegiatan' => $request->nama_kegiatan,
            'tanggal_dibutuhkan' => $request->tanggal_dibutuhkan?->toDateString(),
            'tujuan_pengiriman' => $request->tujuan_pengiriman,
            'tanggal' => $request->tgl_pengajuan?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $request->tgl_pengajuan?->toDateString(),
            'tanggal_selesai' => $completedDate,
            'tanggal_ditolak' => $rejectedDate,
            'barang' => $mainItem?->nama_barang ?? 'Detail barang belum tersedia',
            'nama_barang' => $mainItem?->nama_barang,
            'qty' => $mainItem
                ? $mainItem->detail_jumlah.' '.($mainItem->satuan ?: 'Unit')
                : '—',
            'total_item' => $details->count(),
            'total_quantity' => (int) $details->sum('detail_jumlah'),
            'alasan' => $request->alasan,
            'catatan' => $request->catatan,
            'anggaran' => 'Rp '.number_format((int) $request->estimasi_anggaran, 0, ',', '.'),
            'estimasi_anggaran' => (int) $request->estimasi_anggaran,
            'requires_wr2_approval' => $request->requiresWr2Approval(),
            'prioritas' => ucfirst($request->prioritasNormal()),
            'prioritas_code' => $request->prioritasNormal(),
            'status' => $this->displayStatus($statusCode, $distributionStatus),
            'status_code' => $statusCode,
            'stage_code' => $distributionStatus ?: $statusCode,
            'pendingDi' => $this->pendingAt($request, $statusCode, $distributionStatus, $purchaseStatus),
            'pending_at' => $this->pendingAt($request, $statusCode, $distributionStatus, $purchaseStatus),
            'sla' => $sla['label'],
            'slaOverdue' => $sla['overdue'],
            'sla_hari' => $request->slaHari(),
            'sla_deadline' => $sla['deadline'],
            'sla_sisa_hari' => $sla['days_remaining'],
            'purchase_status' => $purchaseStatus,
            'distribution_status' => $distributionStatus,
            'approval_note' => $approvalNote,
            'catatan_biro' => $approvalNote,
            'is_active' => $isActive,
            'lampiran_file' => $request->lampiran_file,
            'lampiran_url' => $request->lampiran_file
                ? '/api/v1/permohonan-pengadaan/'.$request->permohonan_id.'/lampiran'
                : null,
            'surat_permintaan_pembelian_file' => $request->surat_permintaan_pembelian_file,
            'nomor_surat_permintaan_pembelian' => $request->nomorSuratPermintaanPembelian(),
            'surat_permintaan_pembelian_url' => $request->surat_permintaan_pembelian_file
                ? '/api/v1/permohonan-pengadaan/'.$request->permohonan_id.'/surat-permintaan-pembelian'
                : null,
            'detail_barang' => $details->map(fn ($detail): array => [
                'detail_id' => $detail->detail_id,
                'nama_barang' => $detail->nama_barang,
                'kategori_barang' => $detail->kategori_barang,
                'jumlah' => (int) $detail->detail_jumlah,
                'satuan' => $detail->satuan ?: 'Unit',
                'unit_desc' => $detail->unit_desc,
                'vendor_rekomendasi_user' => $detail->vendor_rekomendasi_user,
                'harga_satuan' => (int) $detail->harga_satuan,
                'subtotal' => (int) $detail->detail_jumlah * (int) $detail->harga_satuan,
                'spesifikasi' => $detail->spesifikasi,
                'catatan' => $detail->catatan,
            ])->values()->all(),
            'approval' => $request->approvalPengadaan->map(fn ($item): array => [
                'approval_id' => $item->approval_id,
                'level' => $item->approval_level,
                'level_code' => $item->levelCode(),
                'level_label' => $item->levelLabel(),
                'status' => $item->approval_status,
                'pemberi_keputusan' => $item->user?->email,
                'catatan' => $item->catatan,
                'perlu_approval_wr2' => (int) $item->approval_level === ApprovalPengadaan::LEVEL_KEPALA_BIRO_2
                    ? $request->requiresWr2Approval()
                    : (bool) $item->perlu_approval_wr2,
                'diputuskan_pada' => $item->diputuskan_pada?->toIso8601String(),
            ])->values()->all(),
            'pembelian' => $activePurchases
                ->map(fn (Pembelian $item): array => $this->purchaseRow($item))
                ->values()
                ->all(),
            'laporan_kerusakan' => $request->laporanKerusakan
                ? [
                    'laporan_id' => $request->laporanKerusakan->laporan_id,
                    'nama_barang' => $request->laporanKerusakan->nama_barang,
                    'lokasi' => $request->laporanKerusakan->lokasi,
                    'deskripsi' => $request->laporanKerusakan->deskripsi,
                    'tanggal' => $request->laporanKerusakan->tgl_lapor?->toDateString(),
                    'status_code' => $request->laporanKerusakan->statusNormal(),
                    'foto_url' => $request->laporanKerusakan->foto_file
                        ? '/api/v1/laporan-kerusakan/'.$request->laporanKerusakan->laporan_id.'/foto'
                        : null,
                ]
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function purchaseRow(Pembelian $purchase): array
    {
        return [
            'pembelian_id' => $purchase->pembelian_id,
            'tgl_pesan' => $purchase->tgl_pesan?->toDateString(),
            'status_code' => $this->normalisePurchaseStatus($purchase->pembelian_status),
            'supplier' => $purchase->supplier
                ? [
                    'supplier_id' => $purchase->supplier->supplier_id,
                    'kode' => $purchase->supplier->kodeSupplier(),
                    'nama' => $purchase->supplier->supplier_name,
                    'jenis_barang' => $purchase->supplier->jenis_barang,
                    'alamat' => $purchase->supplier->alamat,
                    'no_telp' => $purchase->supplier->no_telp,
                ]
                : null,
            'invoice' => $purchase->invoice->map(fn ($invoice): array => [
                'invoice_id' => $invoice->invoice_id,
                'nomor' => $invoice->invoice_nomor,
                'tanggal' => $invoice->tgl?->toDateString(),
                'total' => (float) $invoice->total,
                'invoice_file' => $invoice->invoice_file,
                'pembayaran' => $invoice->pembayaran->map(fn ($payment): array => [
                    'pembayaran_id' => $payment->pembayaran_id,
                    'jenis' => $payment->pembayaran_jenis,
                    'jumlah' => (float) $payment->pembayaran_jumlah,
                    'tanggal' => $payment->pembayaran_tgl?->toDateString(),
                    'status_code' => strtolower(trim((string) $payment->pembayaran_status)),
                ])->values()->all(),
            ])->values()->all(),
            'distribusi' => $purchase->distribusiBarang->map(fn ($distribution): array => [
                'distribusi_id' => $distribution->distribusi_id,
                'tanggal' => $distribution->distribusi_tgl?->toDateString(),
                'penerima' => $distribution->penerima,
                'status_code' => $this->normaliseDistributionStatus($distribution->distribusi_status),
            ])->values()->all(),
        ];
    }

    private function displayStatus(string $requestStatus, ?string $distributionStatus): string
    {
        return match ($distributionStatus) {
            'siap_distribusi' => 'Siap Distribusi',
            'dikirim' => 'Dikirim',
            'sedang_dalam_proses_distribusi' => 'Sedang Dalam Proses Distribusi',
            'diterima_unit' => 'Selesai',
            default => match ($requestStatus) {
                'diajukan', 'menunggu_verifikasi_biro_2' => 'Menunggu Verifikasi',
                'menunggu_approval_kepala_biro_2' => 'Pending Kepala Biro',
                'menunggu_approval_wr2' => 'Pending WR2',
                'revisi_unit_pemohon' => 'Revisi Diminta',
                'disetujui' => 'Disetujui',
                'diproses_pembelian' => 'Diproses Pembelian',
                'ditolak' => 'Ditolak',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
                'arsip' => 'Arsip',
                'ditutup' => 'Ditutup',
                default => ucfirst(str_replace('_', ' ', $requestStatus)),
            },
        };
    }

    private function pendingAt(
        PermohonanPengadaan $request,
        string $requestStatus,
        ?string $distributionStatus,
        ?string $purchaseStatus,
    ): string {
        return match (true) {
            $distributionStatus === 'siap_distribusi' => 'Gudang / Biro 2',
            in_array($distributionStatus, ['dikirim', 'sedang_dalam_proses_distribusi'], true) => 'Unit Pemohon',
            $distributionStatus === 'diterima_unit' => '—',
            in_array($requestStatus, ['diajukan', 'menunggu_verifikasi_biro_2'], true) => 'Biro 2',
            $requestStatus === 'menunggu_approval_kepala_biro_2' => 'Kepala Biro 2',
            $requestStatus === 'menunggu_approval_wr2' => 'Wakil Rektor 2',
            $requestStatus === 'revisi_unit_pemohon' => $this->revisionOwnerLabel($request),
            in_array($requestStatus, ['disetujui', 'diproses_pembelian'], true)
                || filled($purchaseStatus) => 'Tim Pembelian',
            default => '—',
        };
    }

    private function revisionOwnerLabel(PermohonanPengadaan $request): string
    {
        return $request->user?->role?->code() === Role::WAKIL_REKTOR_2
            ? 'Wakil Rektor 2'
            : 'Unit Pemohon';
    }

    private function normalisePurchaseStatus(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'menunggu supplier', 'menunggu_supplier' => 'menunggu_supplier',
            'dipesan' => 'dipesan',
            'diproses' => 'diproses',
            'barang diterima', 'barang_diterima' => 'barang_diterima',
            'selesai' => 'selesai',
            'dibatalkan' => 'dibatalkan',
            default => strtolower(str_replace(' ', '_', trim((string) $status))),
        };
    }

    private function normaliseDistributionStatus(?string $status): string
    {
        return match (strtolower(trim((string) $status))) {
            'sedang dalam proses distribusi', 'sedang_dalam_proses_distribusi' => 'sedang_dalam_proses_distribusi',
            default => strtolower(str_replace(' ', '_', trim((string) $status))),
        };
    }

    private function normaliseStatusFilter(mixed $status): string
    {
        $value = strtolower(trim((string) $status));

        return $value !== '' ? $value : 'aktif';
    }

    private function normaliseCategoryFilter(mixed $category): ?string
    {
        $value = strtolower(trim((string) $category));
        $value = preg_replace('/[^a-z0-9]+/i', '_', $value) ?? '';
        $value = trim($value, '_');

        return match ($value) {
            '', 'semua' => null,
            'peralatan',
            'peralatan_ti',
            'peralatan_teknologi_informasi',
            'peralatan_laboratorium',
            'perlengkapan_lab' => 'peralatan',
            'perabotan' => 'perabotan',
            'atk', 'alat_tulis_kantor' => 'alat_tulis_kantor',
            default => null,
        };
    }

    private function normaliseYearFilter(mixed $year): ?int
    {
        $value = filter_var($year, FILTER_VALIDATE_INT);

        return $value !== false && $value >= 2000 && $value <= 2100
            ? (int) $value
            : null;
    }

    /**
     * @return array<int, int>
     */
    private function availableYears(User $user): array
    {
        return $this->access->constrain(PermohonanPengadaan::query(), $user)
            ->whereNotNull('tgl_pengajuan')
            ->get(['permohonan_id', 'tgl_pengajuan'])
            ->map(fn (PermohonanPengadaan $request): ?int => $request->tgl_pengajuan?->year)
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function statusVariants(string $status): array
    {
        return self::STATUS_VARIANTS[$status] ?? [$status];
    }

    private function extractId(string $search): ?int
    {
        if (preg_match('/^PRM\-\d{4}\-(\d+)$/i', $search, $matches) === 1) {
            return (int) $matches[1];
        }

        return preg_match('/^\d+$/', $search) === 1 ? (int) $search : null;
    }

    private function unitLabel(?string $unitCode): string
    {
        return match (strtolower(trim((string) $unitCode))) {
            'fti', 'fakultas teknologi informasi' => 'Fakultas Teknologi Informasi',
            'fb', 'fakultas bisnis' => 'Fakultas Bisnis',
            'ft', 'fakultas teologi' => 'Fakultas Teologi',
            'biro2', 'biro 2', 'biro 2 (keuangan)' => 'Biro 2 (Keuangan)',
            default => $unitCode ?: 'Unit Pemohon',
        };
    }
}
