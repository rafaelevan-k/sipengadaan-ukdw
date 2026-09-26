<?php

namespace App\Services\Procurement;

use App\Models\LaporanKerusakan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use App\Models\VerifikasiKerusakan;
use App\Services\Audit\AuditLogService;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class DamageReportService
{
    public function __construct(
        private readonly AuditLogService $auditLog
    ) {}

    /**
     * @var array<string, array<int, string>>
     */
    private const STATUS_VARIANTS = [
        'menunggu_verifikasi' => ['menunggu_verifikasi', 'Menunggu Verifikasi', 'menunggu verifikasi'],
        'perlu_pengecekan_ulang' => [
            'perlu_pengecekan_ulang',
            'Perlu Pengecekan Ulang',
            'perlu pengecekan ulang',
        ],
        'terverifikasi_rusak' => ['terverifikasi_rusak', 'Terverifikasi Rusak', 'rusak'],
        'tidak_rusak' => ['tidak_rusak', 'Tidak Rusak'],
        'ditutup' => ['ditutup', 'Ditutup'],
    ];

    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'perlu_pengecekan_ulang' => 'Perlu Pengecekan Ulang',
        'terverifikasi_rusak' => 'Terverifikasi Rusak',
        'tidak_rusak' => 'Tidak Rusak',
        'ditutup' => 'Ditutup',
    ];

    /**
     * @var array<string, string>
     */
    private const RESULT_LABELS = [
        'rusak' => 'Terverifikasi Rusak',
        'tidak_rusak' => 'Tidak Rusak',
        'perlu_pengecekan_ulang' => 'Perlu Pengecekan Ulang',
    ];

    /**
     * Results that belong to the KRT verification history page.
     * Reports requiring a re-check remain in the incoming queue instead.
     *
     * @var array<string, string>
     */
    private const HISTORY_RESULT_LABELS = [
        'rusak' => 'Terverifikasi Rusak',
        'tidak_rusak' => 'Tidak Rusak',
    ];

    /**
     * @var array<string, string>
     */
    private const URGENCY_LABELS = [
        'rendah' => 'Rendah',
        'normal' => 'Normal',
        'mendesak' => 'Mendesak',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftar(array $filters = []): array
    {
        $query = $this->reportQuery($filters);
        $total = (clone $query)->count();
        $limit = min(max((int) ($filters['limit'] ?? 100), 1), 100);
        $pagination = $this->paginationFor($total, $filters, $limit);
        $rows = $query
            ->forPage($pagination['current_page'], $limit)
            ->get()
            ->map(fn (LaporanKerusakan $report): array => $this->reportData($report));

        return [
            'items' => $rows->values()->all(),
            'meta' => [
                'summary' => $this->summary(),
                'total' => $total,
                'limit' => $limit,
                'pagination' => $pagination,
                'statuses' => self::STATUS_LABELS,
                'urgencies' => self::URGENCY_LABELS,
                'units' => $this->units(),
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Return the reports that are visible in the Unit KRT incoming queue.
     *
     * A report is only an incoming KRT report after Biro 2 has forwarded it
     * and before it has been converted into a procurement request.
     * Keeping this constraint in the service prevents callers from having to
     * reproduce the queue rules in the frontend.
     *
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftarMasukKrt(array $filters = []): array
    {
        $requestedStatus = $this->normaliseStatus((string) ($filters['status'] ?? ''));
        $filters['status'] = in_array($requestedStatus, LaporanKerusakan::STATUS_AKTIF, true)
            ? $requestedStatus
            : 'aktif';
        $query = $this->reportQuery($filters)
            ->whereNotNull('diteruskan_ke_krt_at')
            ->whereNull('permohonan_id');
        $page = max((int) ($filters['page'] ?? 1), 1);
        $limit = min(max((int) ($filters['limit'] ?? 10), 1), 100);
        $total = (clone $query)->count();
        $lastPage = max((int) ceil($total / $limit), 1);
        $currentPage = min($page, $lastPage);
        $rows = $query
            ->forPage($currentPage, $limit)
            ->get()
            ->map(fn (LaporanKerusakan $report): array => $this->reportData($report));
        $from = $total > 0 ? (($currentPage - 1) * $limit) + 1 : null;
        $to = $total > 0 ? min($from + $rows->count() - 1, $total) : null;

        return [
            'items' => $rows->values()->all(),
            'meta' => [
                'summary' => $this->summaryForKrt(),
                'total' => $total,
                'limit' => $limit,
                'pagination' => [
                    'current_page' => $currentPage,
                    'per_page' => $limit,
                    'total' => $total,
                    'last_page' => $lastPage,
                    'from' => $from,
                    'to' => $to,
                ],
                'statuses' => self::STATUS_LABELS,
                'urgencies' => self::URGENCY_LABELS,
                'units' => $this->unitsForKrt(),
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    public function isForwardedToKrt(LaporanKerusakan $report): bool
    {
        return $report->diteruskan_ke_krt_at !== null;
    }

    public function isVisibleInKrtQueue(LaporanKerusakan $report): bool
    {
        return $this->isForwardedToKrt($report)
            && in_array($report->statusNormal(), LaporanKerusakan::STATUS_AKTIF, true)
            && $report->permohonan_id === null;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftarVerifikasi(array $filters = []): array
    {
        $query = VerifikasiKerusakan::query()
            ->with(['user', 'laporanKerusakan.user', 'laporanKerusakan.permohonanPengadaan'])
            ->whereIn('hasil', $this->historyResultVariants())
            ->orderByDesc('verifikasi_tgl')
            ->orderByDesc('verifikasi_id');

        if (! empty($filters['hasil'])) {
            $query->whereIn('hasil', $this->resultVariants((string) $filters['hasil']));
        }

        if (! empty($filters['periode'])) {
            $period = CarbonImmutable::createFromFormat('!Y-m', (string) $filters['periode']);
            $query->whereBetween('verifikasi_tgl', [
                $period->startOfMonth()->toDateString(),
                $period->endOfMonth()->toDateString(),
            ]);
        }

        $this->applyVerificationSearch($query, $filters['q'] ?? null);

        $page = max((int) ($filters['page'] ?? 1), 1);
        $limit = min(max((int) ($filters['limit'] ?? 10), 1), 100);
        $total = (clone $query)->count();
        $lastPage = max((int) ceil($total / $limit), 1);
        $currentPage = min($page, $lastPage);
        $rows = $query
            ->forPage($currentPage, $limit)
            ->get()
            ->map(fn (VerifikasiKerusakan $verification): array => $this->verificationData($verification));
        $from = $total > 0 ? (($currentPage - 1) * $limit) + 1 : null;
        $to = $total > 0 ? min($from + $rows->count() - 1, $total) : null;

        return [
            'items' => $rows->slice(0, $limit)->values()->all(),
            'meta' => [
                'summary' => $this->verificationSummary(),
                'total' => $total,
                'limit' => $limit,
                'pagination' => [
                    'current_page' => $currentPage,
                    'per_page' => $limit,
                    'total' => $total,
                    'last_page' => $lastPage,
                    'from' => $from,
                    'to' => $to,
                ],
                'results' => self::HISTORY_RESULT_LABELS,
                'periods' => $this->verificationPeriods(),
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function dashboard(): array
    {
        $summary = $this->summary();

        return [
            'summary' => [
                'laporan_masuk' => $summary['aktif'],
                'menunggu_verifikasi' => $summary['menunggu_verifikasi'],
                'selesai_verifikasi' => $summary['total'] - $summary['aktif'],
            ],
            'recent_reports' => $this->reportQuery([])
                ->limit(5)
                ->get()
                ->map(fn (LaporanKerusakan $report): array => $this->reportData($report))
                ->values()
                ->all(),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): LaporanKerusakan
    {
        $photoPath = null;

        try {
            if (($data['foto_file'] ?? null) instanceof UploadedFile) {
                $photoPath = $data['foto_file']->store('damage-reports', 'public');
            }

            $report = DB::transaction(function () use ($data, $photoPath): LaporanKerusakan {
                $actorId = $this->resolveActorId($data, 'reporter');
                $authenticatedUser = auth()->user();
                $linkedRequest = null;

                if (! empty($data['permohonan_id'])) {
                    $linkedRequest = PermohonanPengadaan::query()
                        ->findOrFail((int) $data['permohonan_id']);

                    if ((int) $linkedRequest->user_id !== $actorId) {
                        throw new DomainException('Laporan kerusakan hanya dapat ditautkan ke permohonan milik akun yang sama.');
                    }

                    if (blank($linkedRequest->unit_pemohon)) {
                        throw new DomainException('Permohonan belum memiliki unit pemohon.');
                    }
                }

                $report = LaporanKerusakan::query()->create([
                    'user_id' => $actorId,
                    'permohonan_id' => $linkedRequest?->permohonan_id,
                    'unit_pelapor' => $linkedRequest?->unit_pemohon
                        ?? $authenticatedUser?->unit_pemohon
                        ?? $data['unit_pelapor'],
                    'nama_barang' => $data['nama_barang'],
                    'lokasi' => $data['lokasi'],
                    'deskripsi' => $data['deskripsi'],
                    'tgl_lapor' => $data['tgl_lapor'],
                    'urgensi' => $linkedRequest !== null
                        ? $this->urgencyForRequest($linkedRequest)
                        : $data['urgensi'],
                    'foto_file' => $photoPath,
                    'laporan_status' => LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI,
                    'diteruskan_ke_krt_at' => now(),
                ]);

                $this->auditLog->record([
                    'user_id' => $report->user_id,
                    'actor_name' => auth()->user()?->email ?? 'Unit Pemohon ('.$data['unit_pelapor'].')',
                    'actor_role' => auth()->user()?->role?->role_name ?? 'Unit Pemohon',
                    'module' => 'kerusakan',
                    'action' => 'submit',
                    'action_label' => 'membuat laporan kerusakan baru dan meneruskannya ke KRT',
                    'reference' => $this->reportCode($report),
                    'description' => $this->reportCode($report).' → '.$report->nama_barang.', '.$report->lokasi,
                ]);

                return $report;
            });

            return $report->load([
                'user.role',
                'verifikasiKerusakan.user',
                'permohonanPengadaan',
            ]);
        } catch (Throwable $exception) {
            if ($photoPath !== null) {
                Storage::disk('public')->delete($photoPath);
            }

            throw $exception;
        }
    }

    public function forwardToKrt(LaporanKerusakan $report): LaporanKerusakan
    {
        return DB::transaction(function () use ($report): LaporanKerusakan {
            $lockedReport = LaporanKerusakan::query()
                ->lockForUpdate()
                ->findOrFail($report->laporan_id);
            $status = $lockedReport->statusNormal();

            if (! in_array($status, [
                'diajukan',
                LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI,
                LaporanKerusakan::STATUS_PERLU_PENGECEKAN_ULANG,
            ], true)) {
                throw new DomainException('Laporan pada tahap ini tidak dapat diteruskan ke KRT.');
            }

            $lockedReport->update([
                'laporan_status' => LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI,
                'diteruskan_ke_krt_at' => $lockedReport->diteruskan_ke_krt_at ?? now(),
            ]);

            $this->auditLog->record([
                'user_id' => auth()->id(),
                'actor_name' => auth()->user()?->email ?? 'Unit Logistik & Inventaris',
                'actor_role' => auth()->user()?->role?->role_name ?? 'Unit Logistik & Inventaris',
                'module' => 'kerusakan',
                'action' => 'forward',
                'action_label' => 'meneruskan laporan kerusakan ke KRT',
                'reference' => $this->reportCode($lockedReport),
                'description' => $this->reportCode($lockedReport).' → antrean verifikasi KRT',
            ]);

            return $lockedReport->refresh()->load([
                'user.role',
                'verifikasiKerusakan.user',
                'permohonanPengadaan',
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function verify(LaporanKerusakan $report, array $data): LaporanKerusakan
    {
        return DB::transaction(function () use ($report, $data): LaporanKerusakan {
            $lockedReport = LaporanKerusakan::query()
                ->lockForUpdate()
                ->findOrFail($report->laporan_id);

            if (! in_array($lockedReport->statusNormal(), LaporanKerusakan::STATUS_AKTIF, true)) {
                throw new DomainException('Laporan pada tahap ini tidak dapat diverifikasi oleh KRT.');
            }

            $result = (string) $data['hasil'];

            $actorId = $this->resolveActorId($data, 'krt');

            VerifikasiKerusakan::query()->create([
                'user_id' => $actorId,
                'laporan_id' => $lockedReport->laporan_id,
                'hasil' => $result,
                'catatan' => $data['catatan'],
                'verifikasi_tgl' => $data['verifikasi_tgl'],
            ]);

            $lockedReport->update([
                'laporan_status' => match ($result) {
                    'rusak' => LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK,
                    'tidak_rusak' => LaporanKerusakan::STATUS_TIDAK_RUSAK,
                    'perlu_pengecekan_ulang' => LaporanKerusakan::STATUS_PERLU_PENGECEKAN_ULANG,
                },
            ]);

            $resultLabel = match ($result) {
                'rusak' => 'rusak',
                'tidak_rusak' => 'tidak rusak',
                'perlu_pengecekan_ulang' => 'perlu pengecekan ulang',
            };

            $this->auditLog->record([
                'user_id' => $actorId,
                'actor_name' => auth()->user()?->email ?? 'Unit KRT',
                'actor_role' => auth()->user()?->role?->role_name ?? 'Unit KRT',
                'module' => 'verifikasi_kerusakan',
                'action' => 'verify',
                'action_label' => 'memverifikasi laporan kerusakan sebagai '.$resultLabel,
                'reference' => $this->reportCode($lockedReport),
                'description' => $this->reportCode($lockedReport).' → hasil verifikasi: '.$resultLabel,
            ]);

            return $lockedReport->refresh()->load([
                'user.role',
                'verifikasiKerusakan.user',
                'permohonanPengadaan',
            ]);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function reportData(LaporanKerusakan $report): array
    {
        $report->loadMissing([
            'user.role',
            'verifikasiKerusakan.user',
            'permohonanPengadaan',
            'permohonanPengadaan.detailBarangPengadaan',
        ]);

        $status = $report->statusNormal();
        $hasRequest = $report->permohonan_id !== null;
        $latestVerification = $report->verifikasiKerusakan
            ->sortByDesc('verifikasi_id')
            ->first();

        return [
            'laporan_id' => $report->laporan_id,
            'id' => $this->reportCode($report),
            'user_id' => $report->user_id,
            'pelapor' => $report->user?->email ?? 'Pemohon',
            'pelapor_email' => $report->user?->email,
            'unit' => $report->unit_pelapor ?: ($report->user?->email ?? '-'),
            'unit_pelapor' => $report->unit_pelapor,
            'barang' => $report->nama_barang,
            'nama_barang' => $report->nama_barang,
            'lokasi' => $report->lokasi,
            'deskripsi' => $report->deskripsi,
            'tanggal' => $report->tgl_lapor?->locale('id')->translatedFormat('j F Y') ?? '-',
            'tanggal_iso' => $report->tgl_lapor?->toDateString(),
            'urgensi' => self::URGENCY_LABELS[$report->urgensiNormal()] ?? 'Normal',
            'urgensi_code' => $report->urgensiNormal(),
            'laporan_status' => $status,
            'status' => $hasRequest ? 'Jadi Permohonan' : (self::STATUS_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status))),
            'status_laporan' => self::STATUS_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status)),
            'status_code' => $status,
            'convertible' => $status === LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK && ! $hasRequest,
            'permohonan_id' => $report->permohonan_id,
            'permohonan_code' => $report->permohonanPengadaan?->kodePermohonan(),
            'foto_file' => $report->foto_file,
            'foto_url' => $report->foto_file
                ? '/api/v1/laporan-kerusakan/'.$report->laporan_id.'/foto'
                : null,
            'diteruskan_ke_krt' => $report->diteruskan_ke_krt_at !== null,
            'diteruskan_ke_krt_at' => $report->diteruskan_ke_krt_at?->toIso8601String(),
            'verifikasi' => $report->verifikasiKerusakan
                ->sortByDesc('verifikasi_id')
                ->values()
                ->map(fn (VerifikasiKerusakan $verification): array => $this->verificationData($verification))
                ->all(),
            'latest_verification' => $latestVerification
                ? $this->verificationData($latestVerification)
                : null,
            'permohonan' => $report->permohonanPengadaan
                ? $this->linkedRequestData($report->permohonanPengadaan)
                : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function linkedRequestData(PermohonanPengadaan $request): array
    {
        $status = $request->statusNormal();

        return [
            'permohonan_id' => $request->permohonan_id,
            'id' => $request->kodePermohonan(),
            'nama_pengaju' => $request->rolePengaju(),
            'unit' => $request->unit_pemohon,
            'tanggal' => $request->tgl_pengajuan?->locale('id')->translatedFormat('j F Y'),
            'tanggal_iso' => $request->tgl_pengajuan?->toDateString(),
            'alasan' => $request->alasan,
            'catatan' => $request->catatan,
            'nama_kegiatan' => $request->nama_kegiatan,
            'tanggal_dibutuhkan' => $request->tanggal_dibutuhkan?->toDateString(),
            'tujuan_pengiriman' => $request->tujuan_pengiriman,
            'kode_budget_coa' => $request->kode_budget_coa,
            'estimasi_anggaran' => (int) $request->estimasi_anggaran,
            'status' => $this->requestStatusLabel($status),
            'status_code' => $status,
            'detail_barang' => $request->detailBarangPengadaan
                ->map(fn ($detail): array => [
                    'detail_id' => $detail->detail_id,
                    'nama_barang' => $detail->nama_barang,
                    'jumlah' => (int) $detail->detail_jumlah,
                    'satuan' => $detail->satuan,
                    'spesifikasi' => $detail->spesifikasi,
                    'catatan' => $detail->catatan,
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function verificationData(VerifikasiKerusakan $verification): array
    {
        $verification->loadMissing([
            'user',
            'laporanKerusakan.user',
            'laporanKerusakan.permohonanPengadaan',
        ]);
        $report = $verification->laporanKerusakan;
        $result = $this->normaliseResult((string) $verification->hasil);
        $date = $verification->verifikasi_tgl;

        return [
            'verifikasi_id' => $verification->verifikasi_id,
            'laporan_id' => $report?->laporan_id,
            'id' => $report ? $this->reportCode($report) : null,
            'laporan_code' => $report ? $this->reportCode($report) : null,
            'unit' => $report?->unit_pelapor ?: ($report?->user?->email ?? '-'),
            'pelapor' => $report?->user?->email,
            'barang' => $report?->nama_barang,
            'lokasi' => $report?->lokasi,
            'deskripsi' => $report?->deskripsi,
            'hasil' => self::RESULT_LABELS[$result] ?? ucfirst(str_replace('_', ' ', $result)),
            'hasil_code' => $result,
            'tanggalVerifikasi' => $date?->locale('id')->translatedFormat('j F Y') ?? '-',
            'verifikasi_tgl' => $date?->toDateString(),
            'periode' => $date?->format('Y-m'),
            'periode_label' => $date?->locale('id')->translatedFormat('F Y'),
            'catatan' => $verification->catatan,
            'petugas' => $verification->user?->email ?? 'Unit KRT',
            'foto_url' => $report?->foto_file
                ? '/api/v1/laporan-kerusakan/'.$report->laporan_id.'/foto'
                : null,
        ];
    }

    /**
     * @return array<string, int>
     */
    private function summary(): array
    {
        return $this->buildSummary(LaporanKerusakan::query()
            ->get(['laporan_status', 'permohonan_id']));
    }

    /**
     * @return array<string, int>
     */
    private function summaryForKrt(): array
    {
        return $this->buildSummary(LaporanKerusakan::query()
            ->whereNotNull('diteruskan_ke_krt_at')
            ->whereIn('laporan_status', $this->statusVariants(LaporanKerusakan::STATUS_AKTIF))
            ->whereNull('permohonan_id')
            ->get(['laporan_status', 'permohonan_id']));
    }

    /**
     * @param  Collection<int, LaporanKerusakan>  $reports
     * @return array<string, int>
     */
    private function buildSummary(Collection $reports): array
    {
        $summary = [
            'laporan_masuk' => 0,
            'menunggu_verifikasi' => 0,
            'perlu_pengecekan_ulang' => 0,
            'terverifikasi_rusak' => 0,
            'tidak_rusak' => 0,
            'ditutup' => 0,
            'jadi_permohonan' => 0,
            'aktif' => 0,
            'total' => $reports->count(),
        ];

        foreach ($reports as $report) {
            $status = $this->normaliseStatus((string) $report->laporan_status);

            if ($report->permohonan_id !== null) {
                $summary['jadi_permohonan']++;
            } elseif ($status === LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK) {
                $summary['terverifikasi_rusak']++;
            } elseif (array_key_exists($status, $summary)) {
                $summary[$status]++;
            }

            if (in_array($status, LaporanKerusakan::STATUS_AKTIF, true)) {
                $summary['aktif']++;
            }
        }

        $summary['laporan_masuk'] = $summary['total'];

        return $summary;
    }

    /**
     * @return array<string, int>
     */
    private function verificationSummary(): array
    {
        $counts = VerifikasiKerusakan::query()
            ->whereIn('hasil', $this->historyResultVariants())
            ->pluck('hasil')
            ->map(fn (mixed $result): string => $this->normaliseResult((string) $result))
            ->countBy();

        return [
            'total' => $counts->sum(),
            'rusak' => (int) $counts->get('rusak', 0),
            'tidak_rusak' => (int) $counts->get('tidak_rusak', 0),
            'perlu_pengecekan_ulang' => (int) $counts->get('perlu_pengecekan_ulang', 0),
        ];
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    private function verificationPeriods(): array
    {
        return VerifikasiKerusakan::query()
            ->whereIn('hasil', $this->historyResultVariants())
            ->orderByDesc('verifikasi_tgl')
            ->pluck('verifikasi_tgl')
            ->map(fn (mixed $date): string => (string) $date)
            ->map(fn (string $date): string => substr($date, 0, 7))
            ->unique()
            ->values()
            ->map(fn (string $period): array => [
                'value' => $period,
                'label' => CarbonImmutable::createFromFormat('!Y-m', $period)
                    ->locale('id')
                    ->translatedFormat('F Y'),
            ])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function units(): array
    {
        return LaporanKerusakan::query()
            ->whereNotNull('unit_pelapor')
            ->where('unit_pelapor', '<>', '')
            ->distinct()
            ->orderBy('unit_pelapor')
            ->pluck('unit_pelapor')
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function unitsForKrt(): array
    {
        return LaporanKerusakan::query()
            ->whereNotNull('diteruskan_ke_krt_at')
            ->whereIn('laporan_status', $this->statusVariants(LaporanKerusakan::STATUS_AKTIF))
            ->whereNull('permohonan_id')
            ->whereNotNull('unit_pelapor')
            ->where('unit_pelapor', '<>', '')
            ->distinct()
            ->orderBy('unit_pelapor')
            ->pluck('unit_pelapor')
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function reportQuery(array $filters): Builder
    {
        $query = LaporanKerusakan::query()
            ->with([
                'user.role',
                'verifikasiKerusakan.user',
                'permohonanPengadaan',
                'permohonanPengadaan.detailBarangPengadaan',
            ])
            ->orderByDesc('tgl_lapor')
            ->orderByDesc('laporan_id');

        if (! empty($filters['status'])) {
            $status = $this->normaliseStatus((string) $filters['status']);

            if ($status === 'aktif') {
                $query->whereIn('laporan_status', $this->statusVariants(LaporanKerusakan::STATUS_AKTIF));
            } elseif ($status === 'riwayat') {
                $query->whereNotIn('laporan_status', $this->statusVariants(LaporanKerusakan::STATUS_AKTIF));
            } elseif (array_key_exists($status, self::STATUS_VARIANTS)) {
                $query->whereIn('laporan_status', $this->statusVariants([$status]));
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if (! empty($filters['unit'])) {
            $query->where('unit_pelapor', trim((string) $filters['unit']));
        }

        if (! empty($filters['urgensi'])) {
            $query->whereIn('urgensi', $this->urgencyVariants((string) $filters['urgensi']));
        }

        $this->applyReportSearch($query, $filters['q'] ?? null);

        return $query;
    }

    /**
     * @param  array<string, mixed>  $value
     */
    private function applyReportSearch(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $reportId = $this->extractId($search, 'KRS');

        $query->where(function (Builder $report) use ($search, $reportId): void {
            $report
                ->where('nama_barang', 'like', "%{$search}%")
                ->orWhere('unit_pelapor', 'like', "%{$search}%")
                ->orWhere('lokasi', 'like', "%{$search}%")
                ->orWhere('deskripsi', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user): Builder => $user
                    ->where('email', 'like', "%{$search}%"));

            if ($reportId !== null) {
                $report->orWhere('laporan_id', $reportId);
            }
        });
    }

    private function applyVerificationSearch(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $reportId = $this->extractId($search, 'KRS');

        $query->where(function (Builder $verification) use ($search, $reportId): void {
            $verification
                ->where('catatan', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user): Builder => $user
                    ->where('email', 'like', "%{$search}%"))
                ->orWhereHas('laporanKerusakan', function (Builder $report) use ($search, $reportId): void {
                    $report
                        ->where('nama_barang', 'like', "%{$search}%")
                        ->orWhere('unit_pelapor', 'like', "%{$search}%")
                        ->orWhere('lokasi', 'like', "%{$search}%");

                    if ($reportId !== null) {
                        $report->orWhere('laporan_id', $reportId);
                    }
                });
        });
    }

    private function resolveActorId(array $data, string $actor): int
    {
        $authenticatedUser = auth()->user();

        if ($authenticatedUser instanceof User) {
            $expectedRole = $actor === 'krt' ? Role::UNIT_KRT : Role::UNIT_PEMOHON;

            if ($authenticatedUser->role?->code() !== $expectedRole) {
                throw new DomainException('Role akun tidak sesuai untuk aktivitas laporan kerusakan ini.');
            }

            return $authenticatedUser->user_id;
        }

        if (! empty($data['user_id'])) {
            return (int) $data['user_id'];
        }

        $user = User::query()
            ->whereHas('role', function (Builder $role) use ($actor): void {
                $role->where(function (Builder $role) use ($actor): void {
                    if ($actor === 'krt') {
                        $role
                            ->where('role_name', 'like', '%KRT%')
                            ->orWhere('role_name', 'like', '%Kerumahtanggaan%');
                    } else {
                        $role
                            ->where('role_name', 'like', '%Pemohon%')
                            ->orWhere('role_name', 'like', '%pemohon%');
                    }
                });
            })
            ->orderBy('user_id')
            ->first();

        $user ??= User::query()->orderBy('user_id')->first();

        if ($user === null) {
            throw new DomainException('Tidak ada user yang dapat digunakan sebagai identitas laporan.');
        }

        return $user->user_id;
    }

    private function normaliseStatus(string $status): string
    {
        $normalised = strtolower(trim($status));

        return match ($normalised) {
            'menunggu verifikasi', 'menunggu_verifikasi' => 'menunggu_verifikasi',
            'perlu pengecekan ulang', 'perlu_pengecekan_ulang' => 'perlu_pengecekan_ulang',
            'terverifikasi rusak', 'terverifikasi_rusak', 'rusak' => 'terverifikasi_rusak',
            'tidak rusak', 'tidak_rusak' => 'tidak_rusak',
            'ditutup' => 'ditutup',
            'aktif' => 'aktif',
            'riwayat' => 'riwayat',
            default => str_replace(' ', '_', $normalised),
        };
    }

    private function normaliseResult(string $result): string
    {
        $normalised = strtolower(trim($result));

        return match ($normalised) {
            'terverifikasi rusak', 'terverifikasi_rusak', 'rusak' => 'rusak',
            'tidak rusak', 'tidak_rusak' => 'tidak_rusak',
            'perlu pengecekan ulang', 'perlu_pengecekan_ulang' => 'perlu_pengecekan_ulang',
            default => str_replace(' ', '_', $normalised),
        };
    }

    /**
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

    /**
     * @return array<int, string>
     */
    private function historyResultVariants(): array
    {
        return collect(array_keys(self::HISTORY_RESULT_LABELS))
            ->flatMap(fn (string $result): array => $this->resultVariants($result))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function resultVariants(string $result): array
    {
        $normalised = $this->normaliseResult($result);

        return match ($normalised) {
            'rusak' => ['rusak', 'Rusak', 'terverifikasi_rusak', 'Terverifikasi Rusak'],
            'tidak_rusak' => ['tidak_rusak', 'Tidak Rusak'],
            'perlu_pengecekan_ulang' => [
                'perlu_pengecekan_ulang',
                'Perlu Pengecekan Ulang',
            ],
            default => [$result],
        };
    }

    /**
     * @return array<int, string>
     */
    private function urgencyVariants(string $urgency): array
    {
        $normalised = strtolower(trim($urgency));

        return match ($normalised) {
            'mendesak', 'urgent' => ['mendesak', 'Mendesak'],
            'rendah', 'low' => ['rendah', 'Rendah'],
            default => ['normal', 'Normal'],
        };
    }

    private function requestStatusLabel(string $status): string
    {
        return match ($status) {
            'diajukan', 'menunggu_verifikasi_biro_2' => 'Menunggu Verifikasi Biro 2',
            'menunggu_approval_kepala_biro_2' => 'Menunggu Approval Kepala Biro 2',
            'menunggu_approval_wr2' => 'Menunggu Approval WR2',
            'revisi_unit_pemohon' => 'Revisi Unit Pemohon',
            'disetujui' => 'Disetujui',
            'diproses_pembelian' => 'Diproses Pembelian',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    private function reportCode(LaporanKerusakan $report): string
    {
        return sprintf('KRS-%s-%03d', $report->tgl_lapor?->format('Y') ?? now()->format('Y'), $report->laporan_id);
    }

    private function urgencyForRequest(PermohonanPengadaan $request): string
    {
        return match ($request->prioritasNormal()) {
            PermohonanPengadaan::PRIORITAS_TINGGI => LaporanKerusakan::URGENSI_MENDESAK,
            PermohonanPengadaan::PRIORITAS_RENDAH => LaporanKerusakan::URGENSI_RENDAH,
            default => LaporanKerusakan::URGENSI_NORMAL,
        };
    }

    private function extractId(string $search, string $prefix): ?int
    {
        if (preg_match('/^'.preg_quote($prefix, '/').'\-\d{4}\-(\d+)$/i', $search, $matches) === 1) {
            return (int) $matches[1];
        }

        return preg_match('/^\d+$/', $search) === 1 ? (int) $search : null;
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
