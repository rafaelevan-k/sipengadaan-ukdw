<?php

namespace App\Services\Procurement;

use App\Models\AnggaranUnit;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Generates the reference number (No. TOR/Kas Bon/Permintaan) and resolves the
 * budget code (Kode Budget/COA) of a request from Unit Pemohon or Wakil
 * Rektor 2. WR2 has no unit role, so it uses the fixed unit name
 * "Wakil Rektor 2" (budget) and the segment "WR2" (number).
 *
 * Number format: {JENIS}/{UNIT}/{TAHUN}/{NNN}. Each combination of jenis
 * (TOR or KAS), unit and year has its own sequence, so TOR and KAS numbers
 * never continue each other and restart every year.
 *
 * The budget code is "{anggaran_id} ({Nama Unit})" of the budget that Kepala Biro 2
 * registered for the current year.
 */
class RequestNumberingService
{
    public const JENIS_TOR = 'TOR';

    public const JENIS_KAS = 'KAS';

    /** @var array<int, string> */
    public const JENIS = [self::JENIS_TOR, self::JENIS_KAS];

    /** Unit name WR2 requests and budgets are recorded under. */
    public const WR2_UNIT_NAME = 'Wakil Rektor 2';

    private const WR2_SEGMENT = 'WR2';

    private const SEQUENCE_PAD = 3;

    public function __construct(
        private readonly AnggaranUnitMetricsService $metrics,
    ) {}

    /**
     * Preview data for the request form. The numbers are only a preview: the
     * definitive number is assigned when the request is stored.
     *
     * @return array<string, mixed>
     */
    public function preview(User $user): array
    {
        $year = $this->currentYear();
        $unitSegment = $this->unitSegment($user);
        $budget = $this->findBudget($user, $year);

        return [
            'unit' => $unitSegment,
            'tahun' => $year,
            'nomor' => collect(self::JENIS)
                ->mapWithKeys(fn (string $jenis): array => [
                    $jenis => $this->format($jenis, $unitSegment, $year, $this->nextSequence($jenis, $unitSegment, $year)),
                ])
                ->all(),
            'kode_budget_coa' => $budget ? $this->budgetCode($budget) : null,
            'anggaran' => $budget ? [
                'anggaran_id' => $budget->anggaran_id,
                'nama_unit' => $budget->nama_unit,
                'tahun_anggaran' => $budget->tahun_anggaran,
                'total_anggaran' => (int) $budget->total_anggaran,
                'sisa_anggaran' => $this->remainingBudget($budget),
            ] : null,
        ];
    }

    /**
     * Assign the definitive number and budget code. Must run inside a DB
     * transaction: the budget row is locked so concurrent submissions of the
     * same unit are serialised and never receive the same number, and the
     * remaining budget check cannot be raced by a parallel submission.
     *
     * @return array{nomor_tor_kas_bon_permintaan: string, kode_budget_coa: string}
     */
    public function assign(
        User $user,
        string $jenis,
        ?PermohonanPengadaan $existing = null,
        int $estimatedBudget = 0,
    ): array {
        $jenis = $this->normaliseJenis($jenis);
        $year = $this->currentYear();
        $unitSegment = $this->unitSegment($user);
        $budget = $this->requireBudget($user, $year, lock: true);
        $this->assertWithinBudget($budget, $estimatedBudget);

        // A revised request keeps its number while the jenis, unit and year
        // are unchanged, so the reference stays stable across revisions.
        $prefix = $this->prefix($jenis, $unitSegment, $year);
        $currentNumber = (string) $existing?->nomor_tor_kas_bon_permintaan;

        $number = $existing !== null && str_starts_with($currentNumber, $prefix)
            ? $currentNumber
            : $this->format($jenis, $unitSegment, $year, $this->nextSequence($jenis, $unitSegment, $year));

        return [
            'nomor_tor_kas_bon_permintaan' => $number,
            'kode_budget_coa' => $this->budgetCode($budget),
        ];
    }

    public function jenisOf(?string $number): ?string
    {
        $jenis = strtoupper(strtok((string) $number, '/') ?: '');

        return in_array($jenis, self::JENIS, true) ? $jenis : null;
    }

    private function nextSequence(string $jenis, string $unitSegment, int $year): int
    {
        $prefix = $this->prefix($jenis, $unitSegment, $year);

        $max = PermohonanPengadaan::query()
            ->where('nomor_tor_kas_bon_permintaan', 'like', addcslashes($prefix, '%_\\').'%')
            ->lockForUpdate()
            ->pluck('nomor_tor_kas_bon_permintaan')
            ->map(fn (string $number): string => substr($number, strlen($prefix)))
            ->filter(fn (string $suffix): bool => ctype_digit($suffix))
            ->map(fn (string $suffix): int => (int) $suffix)
            ->max();

        return ((int) $max) + 1;
    }

    private function format(string $jenis, string $unitSegment, int $year, int $sequence): string
    {
        return $this->prefix($jenis, $unitSegment, $year)
            .str_pad((string) $sequence, self::SEQUENCE_PAD, '0', STR_PAD_LEFT);
    }

    private function prefix(string $jenis, string $unitSegment, int $year): string
    {
        return "{$jenis}/{$unitSegment}/{$year}/";
    }

    public static function supports(User $user): bool
    {
        return in_array($user->role?->code(), [Role::UNIT_PEMOHON, Role::WAKIL_REKTOR_2], true);
    }

    private function isWr2(User $user): bool
    {
        return $user->role?->code() === Role::WAKIL_REKTOR_2;
    }

    private function unitSegment(User $user): string
    {
        if ($this->isWr2($user)) {
            return self::WR2_SEGMENT;
        }

        $unit = trim((string) $user->unit_pemohon);

        if ($unit === '') {
            throw new DomainException('Akun belum terhubung ke satu unit pemohon.');
        }

        // Unit codes may contain spaces (e.g. "Bagian Kemahasiswaan"); slashes
        // would break the number format.
        $segment = preg_replace('/[\s\/]+/', '-', mb_strtoupper($unit)) ?: $unit;

        return trim($segment, '-');
    }

    private function requireBudget(User $user, int $year, bool $lock = false): AnggaranUnit
    {
        $budget = $this->findBudget($user, $year, $lock);

        if ($budget === null) {
            throw new DomainException(
                "Anggaran unit untuk tahun {$year} belum ditetapkan oleh Kepala Biro 2, "
                .'sehingga Kode Budget/COA belum tersedia.'
            );
        }

        return $budget;
    }

    private function findBudget(User $user, int $year, bool $lock = false): ?AnggaranUnit
    {
        if ($this->isWr2($user)) {
            $unit = self::WR2_UNIT_NAME;
            $aliases = [self::WR2_SEGMENT];
        } else {
            $unit = trim((string) $user->unit_pemohon);
            $aliases = Role::resolveUnit($unit, true)?->unitValues() ?? [];
        }

        $values = collect([$unit, ...$aliases])
            ->map(fn (mixed $value): string => mb_strtolower(trim((string) $value)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($values === []) {
            return null;
        }

        return AnggaranUnit::query()
            ->where('tahun_anggaran', $year)
            ->whereIn(DB::raw('LOWER(TRIM(nama_unit))'), $values)
            ->orderBy('anggaran_id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
    }

    /**
     * Remaining budget exactly as shown to Kepala Biro 2: total budget minus
     * purchase realisation, recalculated from the current procurement data.
     */
    private function remainingBudget(AnggaranUnit $budget): int
    {
        $realisation = $this->metrics->calculate($budget)['realisasi_pembelian'];

        return max(0, (int) $budget->total_anggaran - $realisation);
    }

    private function assertWithinBudget(AnggaranUnit $budget, int $estimatedBudget): void
    {
        $remaining = $this->remainingBudget($budget);

        if ($estimatedBudget > $remaining) {
            throw new DomainException(sprintf(
                'Estimasi pengajuan %s melebihi sisa anggaran unit tahun %d sebesar %s.',
                $this->rupiah($estimatedBudget),
                $budget->tahun_anggaran,
                $this->rupiah($remaining),
            ));
        }
    }

    private function rupiah(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    private function budgetCode(AnggaranUnit $budget): string
    {
        $unitName = Role::labelForUnit($budget->nama_unit) ?? trim((string) $budget->nama_unit);

        return "{$budget->anggaran_id} ({$unitName})";
    }

    private function normaliseJenis(string $jenis): string
    {
        $jenis = strtoupper(trim($jenis));

        if (! in_array($jenis, self::JENIS, true)) {
            throw new DomainException('Jenis nomor harus TOR atau KAS.');
        }

        return $jenis;
    }

    private function currentYear(): int
    {
        return (int) now('Asia/Jakarta')->year;
    }
}
