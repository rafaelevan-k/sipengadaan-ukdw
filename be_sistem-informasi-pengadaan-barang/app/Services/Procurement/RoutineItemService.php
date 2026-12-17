<?php

namespace App\Services\Procurement;

use App\Models\DetailBarangPengadaan;
use App\Models\User;
use App\Services\Identity\UnitProcurementAccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RoutineItemService
{
    public const LIMIT = 100;

    // Permohonan yang ditolak/dibatalkan tidak dijadikan acuan isian.
    private const EXCLUDED_STATUSES = ['ditolak', 'dibatalkan'];

    public function __construct(
        private readonly UnitProcurementAccessService $access,
    ) {}

    /**
     * Items are grouped by their normalised name (case and extra spaces are
     * ignored). Each group carries the details of its latest submission so the
     * form can be prefilled with current prices; the most frequent and most
     * recent items come first.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forUser(User $user): array
    {
        $details = DetailBarangPengadaan::query()
            ->whereHas('permohonanPengadaan', function (Builder $requests) use ($user): void {
                $this->access->constrain($requests, $user)
                    ->where(function (Builder $status): void {
                        $status->whereNull('permohonan_status')
                            ->orWhereNotIn(DB::raw('LOWER(TRIM(permohonan_status))'), self::EXCLUDED_STATUSES);
                    });
            })
            ->with('permohonanPengadaan:permohonan_id,tgl_pengajuan')
            ->whereRaw("TRIM(nama_barang) <> ''")
            ->get()
            // Newest submission first, so each group's first row is its latest data.
            ->sortByDesc(fn (DetailBarangPengadaan $detail): string => sprintf(
                '%s|%012d|%012d',
                (string) $detail->permohonanPengadaan?->tgl_pengajuan?->format('Y-m-d'),
                $detail->permohonan_id,
                $detail->detail_id,
            ));

        return $details
            ->groupBy(fn (DetailBarangPengadaan $detail): string => $this->normaliseName($detail->nama_barang))
            ->map(fn (Collection $group): array => $this->summarise($group))
            ->sortBy([
                ['frekuensi', 'desc'],
                ['terakhir_diajukan', 'desc'],
            ])
            ->take(self::LIMIT)
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    private function summarise(Collection $group): array
    {
        /** @var DetailBarangPengadaan $latest */
        $latest = $group->first();

        return [
            'nama_barang' => preg_replace('/\s+/u', ' ', trim((string) $latest->nama_barang)),
            'satuan' => $latest->satuan,
            'kategori_barang' => $latest->kategori_barang,
            'unit_desc' => $latest->unit_desc,
            'vendor_rekomendasi_user' => $latest->vendor_rekomendasi_user,
            'spesifikasi' => $latest->spesifikasi,
            'harga_satuan' => (int) $latest->harga_satuan,
            'frekuensi' => $group->pluck('permohonan_id')->unique()->count(),
            'terakhir_diajukan' => $latest->permohonanPengadaan?->tgl_pengajuan?->format('Y-m-d'),
        ];
    }

    private function normaliseName(?string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $name)));
    }
}
