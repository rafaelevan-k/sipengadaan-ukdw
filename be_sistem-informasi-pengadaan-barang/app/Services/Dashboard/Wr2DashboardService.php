<?php

namespace App\Services\Dashboard;

use App\Models\PermohonanPengadaan;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class Wr2DashboardService
{
    private const PREVIEW_LIMIT = 5;

    private const UNIT_LIMIT = 4;

    /**
     * The dashboard reads both the current machine values and the legacy
     * labels that may still exist in the database.
     *
     * @var array<string, array<int, string>>
     */
    private const REQUEST_STATUS_VARIANTS = [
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
        'menunggu_approval_wr2' => [
            'menunggu_approval_wr2',
            'Pending WR2',
            'Menunggu Approval WR2',
        ],
        'revisi_unit_pemohon' => [
            'revisi_unit_pemohon',
            'Revisi',
            'Revisi Unit Pemohon',
        ],
        'disetujui' => ['disetujui', 'Disetujui'],
        'diproses_pembelian' => ['diproses_pembelian', 'Diproses Pembelian'],
        'selesai' => ['selesai', 'Selesai'],
        'ditolak' => ['ditolak', 'Ditolak'],
        'dibatalkan' => ['dibatalkan', 'Dibatalkan'],
    ];

    private const APPROVED_STATUSES = [
        'disetujui',
        'diproses_pembelian',
        'selesai',
    ];

    private const PENDING_STATUSES = [
        'diajukan',
        'menunggu_verifikasi_biro_2',
        'menunggu_approval_kepala_biro_2',
        'menunggu_approval_wr2',
        'revisi_unit_pemohon',
    ];

    private const REJECTED_STATUSES = [
        'ditolak',
        'dibatalkan',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getDashboard(array $filters = []): array
    {
        $year = (int) ($filters['tahun'] ?? now()->year);
        $today = now()->startOfDay();
        $requests = $this->requestsForYear($year);
        $pendingWr2 = $this->pendingWr2Requests();
        $preview = $pendingWr2->take(self::PREVIEW_LIMIT);

        return [
            'summary' => $this->summary($year, $requests, $pendingWr2, $preview, $today),
            'budget_summary' => $this->budgetSummary($requests),
            'unit_spendings' => $this->unitSpendings($requests),
            'period' => [
                'year' => $year,
                'label' => (string) $year,
            ],
            'capabilities' => [
                'approval_queue' => true,
                'budget_summary' => true,
                'unit_spendings' => true,
                'year_filter' => true,
            ],
        ];
    }

    /**
     * @return Collection<int, PermohonanPengadaan>
     */
    private function requestsForYear(int $year): Collection
    {
        return PermohonanPengadaan::query()
            ->whereYear('tgl_pengajuan', $year)
            ->with('user')
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('permohonan_id')
            ->get();
    }

    /**
     * The queue is intentionally not limited by year: an active approval must
     * remain visible even when its request was submitted in a prior year.
     *
     * @return Collection<int, PermohonanPengadaan>
     */
    private function pendingWr2Requests(): Collection
    {
        return PermohonanPengadaan::query()
            ->whereIn(
                'permohonan_status',
                $this->statusVariants(['menunggu_approval_wr2'])
            )
            ->where('estimasi_anggaran', '>', PermohonanPengadaan::WR2_APPROVAL_THRESHOLD)
            ->with('user')
            ->orderByDesc('tgl_pengajuan')
            ->orderByDesc('permohonan_id')
            ->get();
    }

    /**
     * @param  Collection<int, PermohonanPengadaan>  $requests
     * @param  Collection<int, PermohonanPengadaan>  $pendingWr2
     * @param  Collection<int, PermohonanPengadaan>  $preview
     * @return array<string, int|string>
     */
    private function summary(
        int $year,
        Collection $requests,
        Collection $pendingWr2,
        Collection $preview,
        CarbonInterface $today,
    ): array {
        $pendingValue = $this->amount($pendingWr2);
        $previewValue = $this->amount($preview);

        return [
            'pending_approval_count' => $pendingWr2->count(),
            'pending_approval_value' => $pendingValue,
            'pending_approval_value_label' => $this->moneyLabel($pendingValue),
            'preview_approval_count' => $preview->count(),
            'preview_approval_value' => $previewValue,
            'preview_approval_value_label' => $this->moneyLabel($previewValue),
            'sla_attention_count' => $this->slaAttentionCount($preview, $today),
            'sla_attention_total' => $this->slaAttentionCount($pendingWr2, $today),
            'approval_threshold' => PermohonanPengadaan::WR2_APPROVAL_THRESHOLD,
            'approved_count' => $this->countByStatuses($requests, self::APPROVED_STATUSES),
            'rejected_count' => $this->countByStatuses($requests, self::REJECTED_STATUSES),
            'revision_count' => $this->countByStatuses($requests, ['revisi_unit_pemohon']),
            'year' => $year,
        ];
    }

    /**
     * @param  Collection<int, PermohonanPengadaan>  $requests
     * @return array<int, array<string, int|string>>
     */
    private function budgetSummary(Collection $requests): array
    {
        $groups = [
            'approved' => [
                'statuses' => self::APPROVED_STATUSES,
                'label' => 'Anggaran disetujui',
                'note' => 'Realisasi pengadaan yang telah mendapatkan keputusan.',
            ],
            'pending' => [
                'statuses' => self::PENDING_STATUSES,
                'label' => 'Menunggu keputusan',
                'note' => 'Komitmen anggaran yang masih berada dalam alur approval.',
            ],
            'rejected_cancelled' => [
                'statuses' => self::REJECTED_STATUSES,
                'label' => 'Ditolak atau dibatalkan',
                'note' => 'Permohonan yang tidak dilanjutkan dalam periode berjalan.',
            ],
        ];
        $values = collect($groups)->mapWithKeys(
            fn (array $group, string $key): array => [$key => $this->amount(
                $requests->filter(fn (PermohonanPengadaan $request): bool => $this->hasStatus(
                    $request,
                    $group['statuses']
                ))
            )]
        );
        $total = (int) $values->sum();

        return collect($groups)
            ->map(function (array $group, string $key) use ($values, $total): array {
                $value = (int) $values->get($key, 0);

                return [
                    'key' => $key,
                    'label' => $group['label'],
                    'note' => $group['note'],
                    'value' => $this->moneyLabel($value),
                    'value_numeric' => $value,
                    'percentage' => $this->percentage($value, $total),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Serapan uses the approved request estimate because the current schema
     * does not store a purchase-order value. Invoice totals remain available
     * in the procurement report endpoint.
     *
     * @param  Collection<int, PermohonanPengadaan>  $requests
     * @return array<int, array<string, int|string>>
     */
    private function unitSpendings(Collection $requests): array
    {
        $grouped = $requests
            ->filter(fn (PermohonanPengadaan $request): bool => $this->hasStatus(
                $request,
                self::APPROVED_STATUSES
            ))
            ->groupBy(fn (PermohonanPengadaan $request): string => $this->unitName($request))
            ->map(fn (Collection $unitRequests, string $name): array => [
                'name' => $name,
                'value_numeric' => $this->amount($unitRequests),
            ])
            ->sortByDesc('value_numeric')
            ->take(self::UNIT_LIMIT)
            ->values();
        $maximum = (int) ($grouped->max('value_numeric') ?? 0);

        return $grouped
            ->map(function (array $unit) use ($maximum): array {
                $value = (int) $unit['value_numeric'];

                return [
                    ...$unit,
                    'value' => $this->compactMoneyLabel($value),
                    'percentage' => $this->percentage($value, $maximum),
                ];
            })
            ->all();
    }

    /**
     * @param  Collection<int, PermohonanPengadaan>  $requests
     * @param  array<int, string>  $statuses
     */
    private function countByStatuses(Collection $requests, array $statuses): int
    {
        return $requests
            ->filter(fn (PermohonanPengadaan $request): bool => $this->hasStatus($request, $statuses))
            ->count();
    }

    /**
     * @param  Collection<int, PermohonanPengadaan>  $requests
     */
    private function slaAttentionCount(Collection $requests, CarbonInterface $today): int
    {
        return $requests
            ->filter(function (PermohonanPengadaan $request) use ($today): bool {
                $remaining = $request->ringkasanSla($today)['days_remaining'];

                return $remaining !== null && $remaining <= 1;
            })
            ->count();
    }

    /**
     * @param  array<int, string>  $statuses
     */
    private function hasStatus(PermohonanPengadaan $request, array $statuses): bool
    {
        return in_array($request->statusNormal(), $statuses, true);
    }

    private function unitName(PermohonanPengadaan $request): string
    {
        $unit = trim((string) $request->unit_pemohon);

        return $unit !== ''
            ? $unit
            : (trim((string) $request->user?->email) ?: 'Tidak diketahui');
    }

    /**
     * @param  Collection<int, PermohonanPengadaan>  $requests
     */
    private function amount(Collection $requests): int
    {
        return (int) $requests->sum(
            fn (PermohonanPengadaan $request): int => (int) ($request->estimasi_anggaran ?? 0)
        );
    }

    /**
     * @param  array<int, string>  $statuses
     * @return array<int, string>
     */
    private function statusVariants(array $statuses): array
    {
        return collect($statuses)
            ->flatMap(fn (string $status): array => self::REQUEST_STATUS_VARIANTS[$status] ?? [$status])
            ->unique()
            ->values()
            ->all();
    }

    private function percentage(int $value, int $total): int
    {
        return $total > 0 ? (int) round(($value / $total) * 100) : 0;
    }

    private function moneyLabel(int $amount): string
    {
        return 'Rp'.number_format($amount, 0, ',', '.');
    }

    private function compactMoneyLabel(int $amount): string
    {
        if ($amount >= 1_000_000_000) {
            return 'Rp'.$this->trimDecimal($amount / 1_000_000_000).' miliar';
        }

        if ($amount >= 1_000_000) {
            return 'Rp'.$this->trimDecimal($amount / 1_000_000).' jt';
        }

        return $this->moneyLabel($amount);
    }

    private function trimDecimal(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }
}
