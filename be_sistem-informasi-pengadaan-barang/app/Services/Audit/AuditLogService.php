<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class AuditLogService
{
    /**
     * @var array<string, string>
     */
    private const MODULE_LABELS = [
        'permohonan' => 'Permohonan',
        'approval' => 'Approval',
        'pembelian' => 'Pembelian',
        'supplier' => 'Supplier',
        'invoice' => 'Invoice',
        'pembayaran' => 'Pembayaran',
        'distribusi' => 'Distribusi',
        'kerusakan' => 'Laporan Kerusakan',
        'verifikasi_kerusakan' => 'Verifikasi Kerusakan',
        'anggaran' => 'Anggaran',
        'auth' => 'Autentikasi',
        'sistem' => 'Sistem',
    ];

    /**
     * @var array<string, string>
     */
    private const ACTION_LABELS = [
        'create' => 'Membuat data',
        'update' => 'Memperbarui data',
        'delete' => 'Menghapus data',
        'submit' => 'Mengajukan data',
        'approve' => 'Menyetujui data',
        'reject' => 'Menolak data',
        'request_revision' => 'Meminta revisi data',
        'forward' => 'Meneruskan data',
        'verify' => 'Memverifikasi data',
        'upload' => 'Mengunggah file',
        'process' => 'Memproses data',
        'receive' => 'Mengonfirmasi penerimaan',
        'login' => 'Masuk ke sistem',
        'logout' => 'Keluar dari sistem',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, AuditLog>, meta: array<string, mixed>}
     */
    public function daftar(array $filters = []): array
    {
        $query = $this->query($filters);
        $rows = $query->get();
        $limit = (int) ($filters['limit'] ?? 8);

        return [
            'items' => $rows->slice(0, $limit)->values()->all(),
            'meta' => [
                'summary' => $this->summary(),
                'total' => $rows->count(),
                'limit' => $limit,
                'modules' => self::MODULE_LABELS,
                'actions' => self::ACTION_LABELS,
                'statuses' => [
                    AuditLog::STATUS_BERHASIL => 'Berhasil',
                    AuditLog::STATUS_GAGAL => 'Gagal',
                ],
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * Record an append-only business activity. Authenticated HTTP requests use
     * the current session identity; actor fields remain snapshots so old audit
     * records stay readable when a user changes or is removed.
     *
     * @param  array<string, mixed>  $data
     */
    public function record(array $data): AuditLog
    {
        $authenticatedUser = auth()->user();
        $user = $authenticatedUser instanceof User
            ? $authenticatedUser->loadMissing('role')
            : (! empty($data['user_id'])
                ? User::query()->with('role')->find((int) $data['user_id'])
                : null);
        $eventKey = isset($data['event_key']) ? trim((string) $data['event_key']) : null;
        $createdAt = $data['created_at'] ?? now();
        $status = strtolower(trim((string) ($data['status'] ?? AuditLog::STATUS_BERHASIL)));

        if (! in_array($status, [AuditLog::STATUS_BERHASIL, AuditLog::STATUS_GAGAL], true)) {
            $status = AuditLog::STATUS_BERHASIL;
        }

        $attributes = [
            'user_id' => $user?->user_id,
            'actor_name' => trim((string) ($authenticatedUser?->user_name
                ?? $data['actor_name']
                ?? $data['actor']
                ?? $user?->user_name
                ?? 'Sistem')),
            'actor_role' => $authenticatedUser?->role?->role_name
                ?? $data['actor_role']
                ?? $user?->role?->role_name,
            'module' => $this->normaliseModule((string) ($data['module'] ?? 'sistem')),
            'action' => $this->normaliseAction((string) ($data['action'] ?? 'update')),
            'action_label' => trim((string) ($data['action_label']
                ?? self::ACTION_LABELS[$this->normaliseAction((string) ($data['action'] ?? 'update'))]
                ?? 'Memperbarui data')),
            'reference' => $data['reference'] ?? null,
            'description' => $data['description'] ?? null,
            'status' => $status,
            'ip_address' => $data['ip_address'] ?? $this->requestIp(),
            'user_agent' => $data['user_agent'] ?? $this->requestUserAgent(),
            'event_key' => $eventKey !== '' ? $eventKey : null,
            'created_at' => $createdAt,
        ];

        if ($eventKey !== null && $eventKey !== '') {
            return AuditLog::query()->updateOrCreate(['event_key' => $eventKey], $attributes);
        }

        return AuditLog::query()->create($attributes);
    }

    /**
     * @return array<string, mixed>
     */
    public function activityData(AuditLog $log): array
    {
        $module = $this->normaliseModule((string) $log->module);
        $action = $this->normaliseAction((string) $log->action);
        $createdAt = $log->created_at;

        return [
            'audit_id' => $log->audit_id,
            'actor' => $log->actor_name,
            'actor_role' => $log->actor_role,
            'action' => $log->action_label,
            'action_code' => $action,
            'detail' => $log->description,
            'reference' => $log->reference,
            'module' => self::MODULE_LABELS[$module] ?? ucfirst(str_replace('_', ' ', $module)),
            'module_code' => $module,
            'status' => $log->status === AuditLog::STATUS_GAGAL ? 'Gagal' : 'Berhasil',
            'status_code' => $log->status,
            'time' => $createdAt ? $this->relativeTime($createdAt) : '—',
            'event_at' => $createdAt?->toIso8601String(),
            'ip_address' => $log->ip_address,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function query(array $filters): Builder
    {
        $query = AuditLog::query()
            ->with('user.role')
            ->orderByDesc('created_at')
            ->orderByDesc('audit_id');

        if (! empty($filters['module'])) {
            $query->where('module', $this->normaliseModule((string) $filters['module']));
        }

        if (! empty($filters['action'])) {
            $query->where('action', $this->normaliseAction((string) $filters['action']));
        }

        if (! empty($filters['status'])) {
            $status = strtolower(trim((string) $filters['status']));

            if (in_array($status, [AuditLog::STATUS_BERHASIL, AuditLog::STATUS_GAGAL], true)) {
                $query->where('status', $status);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if (! empty($filters['periode'])) {
            $period = CarbonImmutable::createFromFormat('!Y-m', (string) $filters['periode']);
            $query->whereBetween('created_at', [
                $period->startOfMonth(),
                $period->endOfMonth(),
            ]);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $this->applySearch($query, $filters['q'] ?? null);

        return $query;
    }

    /**
     * @return array<string, int>
     */
    private function summary(): array
    {
        return [
            'total' => AuditLog::query()->count(),
            'hari_ini' => AuditLog::query()->whereDate('created_at', today())->count(),
            'berhasil' => AuditLog::query()->where('status', AuditLog::STATUS_BERHASIL)->count(),
            'gagal' => AuditLog::query()->where('status', AuditLog::STATUS_GAGAL)->count(),
        ];
    }

    private function applySearch(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $query->where(function (Builder $audit) use ($search): void {
            $audit
                ->where('actor_name', 'like', "%{$search}%")
                ->orWhere('actor_role', 'like', "%{$search}%")
                ->orWhere('module', 'like', "%{$search}%")
                ->orWhere('action', 'like', "%{$search}%")
                ->orWhere('action_label', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $user): Builder => $user
                    ->where('user_name', 'like', "%{$search}%"));
        });
    }

    private function normaliseModule(string $module): string
    {
        $normalised = strtolower(trim($module));

        return array_key_exists($normalised, self::MODULE_LABELS)
            ? $normalised
            : str_replace(' ', '_', $normalised);
    }

    private function normaliseAction(string $action): string
    {
        $normalised = strtolower(trim($action));

        return array_key_exists($normalised, self::ACTION_LABELS)
            ? $normalised
            : str_replace(' ', '_', $normalised);
    }

    private function relativeTime(CarbonInterface $date): string
    {
        $now = CarbonImmutable::now();
        // Carbon 3 returns a float here; activity labels should use whole minutes.
        $minutes = (int) $date->diffInMinutes($now);

        if ($date->isFuture()) {
            return $date->locale('id')->translatedFormat('j M Y, H.i');
        }

        if ($minutes < 1) {
            return 'Baru saja';
        }

        if ($minutes < 60) {
            return $minutes.' menit lalu';
        }

        $hours = intdiv($minutes, 60);

        if ($hours < 24) {
            return $hours.' jam lalu';
        }

        if ($date->isYesterday()) {
            return 'Kemarin, '.$date->format('H.i');
        }

        return $date->locale('id')->translatedFormat('j M Y, H.i');
    }

    private function requestIp(): ?string
    {
        return app()->runningInConsole() ? null : request()->ip();
    }

    private function requestUserAgent(): ?string
    {
        return app()->runningInConsole() ? null : request()->userAgent();
    }
}
