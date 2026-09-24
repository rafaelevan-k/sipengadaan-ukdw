<?php

namespace App\Services\Procurement;

use App\Models\AnggaranUnit;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class AnggaranUnitMetricsService
{
    private const MAX_NOMINAL = 4_294_967_295;

    /**
     * Status yang sudah mendapat persetujuan untuk dibebankan ke anggaran.
     *
     * @var array<int, string>
     */
    private const APPROVED_STATUSES = [
        'disetujui',
        'diproses_pembelian',
        'selesai',
        'arsip',
    ];

    /**
     * Status yang sudah masuk proses pengadaan/realisasi pembelian.
     *
     * @var array<int, string>
     */
    private const REALIZED_STATUSES = [
        'disetujui',
        'diproses_pembelian',
        'selesai',
        'arsip',
    ];

    /**
     * Recalculate the values stored in the budget row from procurement data.
     */
    public function sync(AnggaranUnit $budget): void
    {
        $metrics = $this->calculate($budget);
        $changed = false;

        foreach ($metrics as $field => $value) {
            if ((int) $budget->getAttribute($field) !== $value) {
                $changed = true;
                break;
            }
        }

        $budget->forceFill($metrics);

        if ($changed) {
            $budget->saveQuietly();
        }
    }

    /**
     * @return array{total_permohonan: int, total_disetujui: int, realisasi_pembelian: int}
     */
    public function calculate(AnggaranUnit $budget): array
    {
        $requests = $this->requestsForBudget($budget);

        return [
            'total_permohonan' => $this->safeNominal(
                $requests->sum(fn (PermohonanPengadaan $request): int => (int) $request->estimasi_anggaran)
            ),
            'total_disetujui' => $this->safeNominal(
                $requests
                    ->filter(fn (PermohonanPengadaan $request): bool => in_array(
                        $request->statusNormal(),
                        self::APPROVED_STATUSES,
                        true
                    ))
                    ->sum(fn (PermohonanPengadaan $request): int => (int) $request->estimasi_anggaran)
            ),
            'realisasi_pembelian' => $this->safeNominal(
                $requests->sum(fn (PermohonanPengadaan $request): int => $this->realizedValue($request))
            ),
        ];
    }

    /**
     * @return Collection<int, PermohonanPengadaan>
     */
    private function requestsForBudget(AnggaranUnit $budget): Collection
    {
        $unitValues = $this->unitValues((string) $budget->nama_unit);

        return PermohonanPengadaan::query()
            ->whereYear('tgl_pengajuan', (int) $budget->tahun_anggaran)
            ->where(static function (Builder $query) use ($unitValues): void {
                $query
                    ->whereIn('unit_pemohon', $unitValues)
                    ->orWhereHas('user', static function (Builder $userQuery) use ($unitValues): void {
                        $userQuery->whereIn('unit_pemohon', $unitValues);
                    });
            })
            ->with('pembelian.invoice')
            ->get();
    }

    /**
     * A unit can be stored in legacy requests as either its code or its role
     * name. Match both representations when calculating the budget.
     *
     * @return array<int, string>
     */
    private function unitValues(string $unit): array
    {
        $role = Role::query()
            ->unit()
            ->where(static function (Builder $query) use ($unit): void {
                $query->where('kode_unit', $unit)->orWhere('role_name', $unit);
            })
            ->first(['kode_unit', 'role_name']);

        return collect([$unit, $role?->kode_unit, $role?->role_name])
            ->map(static fn (mixed $value): string => trim((string) $value))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function realizedValue(PermohonanPengadaan $request): int
    {
        $status = $request->statusNormal();
        if (! in_array($status, self::REALIZED_STATUSES, true)) {
            return 0;
        }

        $purchases = $request->pembelian
            ->filter(fn (mixed $purchase): bool => $this->normaliseStatus($purchase->pembelian_status) !== 'dibatalkan')
            ->values();

        // An approved request is only a realisation after a PO exists. Final
        // statuses remain valid even for legacy rows without a PO relation.
        if ($purchases->isEmpty() && ! in_array($status, ['selesai', 'arsip'], true)) {
            return 0;
        }

        $invoiceTotal = $purchases
            ->flatMap(fn (mixed $purchase): Collection => $purchase->invoice)
            ->sum(fn (mixed $invoice): float => (float) $invoice->total);

        // There is no PO amount column yet. Until an invoice exists, the
        // approved request estimate is the domain's documented fallback.
        return (int) round($invoiceTotal > 0 ? $invoiceTotal : (float) $request->estimasi_anggaran);
    }

    private function normaliseStatus(mixed $status): string
    {
        return strtolower(trim(str_replace(' ', '_', (string) $status)));
    }

    private function safeNominal(int|float $value): int
    {
        return min(self::MAX_NOMINAL, max(0, (int) round($value)));
    }
}
