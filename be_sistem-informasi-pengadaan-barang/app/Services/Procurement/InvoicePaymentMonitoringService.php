<?php

namespace App\Services\Procurement;

use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Services\Audit\AuditLogService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class InvoicePaymentMonitoringService
{
    public function __construct(
        private readonly AuditLogService $auditLog
    ) {}

    private const PAYMENT_STATUS_VARIANTS = [
        'menunggu' => ['menunggu', 'Menunggu'],
        'diproses' => ['diproses', 'Diproses'],
        'berhasil' => ['berhasil', 'Berhasil'],
        'gagal' => ['gagal', 'Gagal'],
        'dibatalkan' => ['dibatalkan', 'Dibatalkan'],
    ];

    private const PAYMENT_TYPE_VARIANTS = [
        'dp' => ['dp', 'DP'],
        'termin' => ['termin', 'Termin'],
        'pelunasan' => ['pelunasan', 'Pelunasan'],
    ];

    private const PAYMENT_STATUS_VALID = [
        'menunggu',
        'diproses',
        'berhasil',
    ];

    private const PURCHASE_STATUS_CANCELLED = ['dibatalkan', 'Dibatalkan'];

    private const PURCHASE_REQUEST_APPROVED = [
        'disetujui',
        'diproses_pembelian',
    ];

    private const INVOICE_STATUS_LABELS = [
        'belum_dibayar' => 'Belum Dibayar',
        'dibayar_sebagian' => 'Dibayar Sebagian',
        'lunas' => 'Lunas',
    ];

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftarInvoice(array $filters = []): array
    {
        $rows = $this->invoiceQuery($filters)
            ->get()
            ->map(fn (Invoice $invoice): array => $this->invoiceRow($invoice));

        $summary = $this->invoiceSummary($filters);

        if (! empty($filters['status'])) {
            $status = $this->normaliseInvoiceStatus((string) $filters['status']);
            $rows = array_key_exists($status, self::INVOICE_STATUS_LABELS)
                ? $rows->filter(fn (array $row): bool => $row['statusCode'] === $status)
                : collect();
        }

        $pagination = $this->paginateRows($rows, $filters);

        return [
            'items' => $pagination['items'],
            'meta' => [
                'summary' => $summary,
                'total' => $rows->count(),
                'limit' => $pagination['pagination']['per_page'],
                'pagination' => $pagination['pagination'],
                'statuses' => self::INVOICE_STATUS_LABELS,
                'period' => $summary['period'],
                'query' => $this->invoiceQueryMeta($filters),
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function daftarPembayaran(array $filters = []): array
    {
        $rows = $this->paymentQuery($filters)
            ->get()
            ->map(fn (Pembayaran $payment): array => $this->paymentRow($payment));

        if (! empty($filters['jenis'])) {
            $jenis = $this->normalisePaymentType((string) $filters['jenis']);
            $rows = array_key_exists($jenis, self::PAYMENT_TYPE_VARIANTS)
                ? $rows->filter(fn (array $row): bool => $row['jenisCode'] === $jenis)
                : collect();
        }

        if (! empty($filters['status'])) {
            $status = $this->normalisePaymentStatus((string) $filters['status']);
            $rows = array_key_exists($status, self::PAYMENT_STATUS_VARIANTS)
                ? $rows->filter(fn (array $row): bool => $row['statusCode'] === $status)
                : collect();
        }

        $pagination = $this->paginateRows($rows, $filters);

        return [
            'items' => $pagination['items'],
            'meta' => [
                'summary' => $this->paymentSummary(),
                'total' => $rows->count(),
                'limit' => $pagination['pagination']['per_page'],
                'pagination' => $pagination['pagination'],
                'statuses' => $this->paymentStatusLabels(),
                'types' => $this->paymentTypeLabels(),
                'period' => $this->currentPeriod(),
                'query' => $this->paymentQueryMeta($filters),
                'generated_at' => now()->toIso8601String(),
            ],
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $filters
     * @return array{items: array<int, array<string, mixed>>, pagination: array<string, int|null>}
     */
    private function paginateRows(Collection $rows, array $filters): array
    {
        $rows = $rows->values();
        $perPage = max(1, (int) ($filters['limit'] ?? 100));
        $total = $rows->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $currentPage = min(max(1, (int) ($filters['page'] ?? 1)), $lastPage);
        $offset = ($currentPage - 1) * $perPage;

        return [
            'items' => $rows->slice($offset, $perPage)->values()->all(),
            'pagination' => [
                'current_page' => $currentPage,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => $lastPage,
                'from' => $total > 0 ? $offset + 1 : null,
                'to' => $total > 0 ? min($offset + $perPage, $total) : null,
            ],
        ];
    }

    /**
     * Return one invoice with the same shape used by the monitoring endpoint.
     *
     * @return array<string, mixed>
     */
    public function invoiceData(Invoice $invoice): array
    {
        return $this->invoiceRow($invoice->load([
            'pembelian.supplier',
            'pembelian.permohonanPengadaan.detailBarangPengadaan',
            'pembayaran',
        ]));
    }

    /**
     * Return one payment with the same shape used by the monitoring endpoint.
     *
     * @return array<string, mixed>
     */
    public function paymentData(Pembayaran $payment): array
    {
        return $this->paymentRow($payment->load([
            'invoice.pembayaran',
            'invoice.pembelian.supplier',
            'invoice.pembelian.permohonanPengadaan.detailBarangPengadaan',
        ]));
    }

    /**
     * Build the Unit Kasir dashboard from the same active invoice/payment
     * scope used by the invoice and payment monitoring endpoints.
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function dashboard(array $filters = []): array
    {
        $period = CarbonImmutable::today();
        $invoices = $this->invoiceQuery()->get();
        $payments = $this->paymentQuery()->get();
        $states = $invoices->mapWithKeys(
            fn (Invoice $invoice): array => [$invoice->invoice_id => $this->dashboardInvoiceState($invoice, $period)]
        );
        $overdueInvoices = $invoices->filter(function (Invoice $invoice) use ($period, $states): bool {
            $state = $states->get($invoice->invoice_id);

            return $state['status_code'] !== 'lunas'
                && $invoice->tgl_jatuh_tempo !== null
                && $invoice->tgl_jatuh_tempo->isBefore($period);
        });
        $dueTodayInvoices = $invoices->filter(function (Invoice $invoice) use ($period, $states): bool {
            $state = $states->get($invoice->invoice_id);

            return $state['status_code'] !== 'lunas'
                && $invoice->tgl_jatuh_tempo?->isSameDay($period) === true;
        });

        $invoiceRows = $invoices
            ->map(function (Invoice $invoice) use ($period, $states): array {
                $row = $this->invoiceRow($invoice);
                $state = $states->get($invoice->invoice_id);
                $dueDate = $this->dashboardDueDateState(
                    $invoice->tgl_jatuh_tempo,
                    $period,
                    $state['status_code'] === 'lunas'
                );

                return [
                    ...$row,
                    'needs_action' => $state['status_code'] !== 'lunas',
                    'attention_reason' => $state['attention_reason'],
                    'age_days' => $invoice->tgl
                        ? max(0, (int) $invoice->tgl->diffInDays($period))
                        : null,
                    'due_date' => $dueDate['label'],
                    'due_date_iso' => $dueDate['iso'],
                    'due_status' => $dueDate['status'],
                    'days_to_due' => $dueDate['days_to_due'],
                    'is_overdue' => $dueDate['is_overdue'],
                ];
            });
        $invoicePagination = $this->paginateRows(
            $invoiceRows->sortBy(fn (array $row): array => [
                (int) ! $row['is_overdue'],
                (int) ! $row['needs_action'],
                $row['due_date_iso'] ?? '9999-12-31',
                $row['tanggal_iso'] ?? '9999-12-31',
                -(int) $row['invoice_id'],
            ]),
            [
                'page' => $filters['page'] ?? 1,
                'limit' => $filters['limit'] ?? 5,
            ]
        );
        $paymentRows = $payments
            ->map(fn (Pembayaran $payment): array => $this->paymentRow($payment))
            ->values();
        $successfulPaymentsThisPeriod = $payments->filter(
            fn (Pembayaran $payment): bool => $this->isSuccessfulPaymentInPeriod($payment, $period)
        );
        $invoicesThisPeriod = $invoices->filter(
            fn (Invoice $invoice): bool => $this->isInPeriod($invoice->tgl, $period)
        );

        $summary = [
            'invoice_masuk' => $states->filter(fn (array $state): bool => ! $state['has_payment'])->count(),
            'menunggu_dp' => $states->filter(fn (array $state): bool => $state['status_code'] !== 'lunas'
                && $state['paid'] <= 0)->count(),
            'menunggu_pelunasan' => $states->filter(fn (array $state): bool => $state['status_code'] !== 'lunas'
                && $state['paid'] > 0)->count(),
            'selesai_bulan_ini' => $successfulPaymentsThisPeriod->count(),
            'invoice_lunas_bulan_ini' => $states->filter(fn (array $state): bool => $state['completed_in_period'])->count(),
            'total_nominal_bulan_ini' => $this->formatRupiah(
                $successfulPaymentsThisPeriod->sum(fn (Pembayaran $payment): float => (float) $payment->pembayaran_jumlah)
            ),
            'total_nominal_bulan_ini_value' => $this->amountValue(
                $successfulPaymentsThisPeriod->sum(fn (Pembayaran $payment): float => (float) $payment->pembayaran_jumlah)
            ),
            'total_invoice_bulan_ini' => $invoicesThisPeriod->count(),
            'invoice_terlambat' => $overdueInvoices->count(),
            'invoice_jatuh_tempo_hari_ini' => $dueTodayInvoices->count(),
            'invoice_belum_lunas' => $states->filter(fn (array $state): bool => $state['status_code'] !== 'lunas')->count(),
            'pembayaran_menunggu' => $payments->filter(
                fn (Pembayaran $payment): bool => $this->normalisePaymentStatus((string) $payment->pembayaran_status) === 'menunggu'
            )->count(),
            'pembayaran_diproses' => $payments->filter(
                fn (Pembayaran $payment): bool => $this->normalisePaymentStatus((string) $payment->pembayaran_status) === 'diproses'
            )->count(),
            'pembayaran_berhasil_bulan_ini' => $successfulPaymentsThisPeriod->count(),
            'total_pembayaran_bulan_ini' => $payments->filter(
                fn (Pembayaran $payment): bool => $this->isInPeriod($payment->pembayaran_tgl, $period)
            )->count(),
            'total_pembayaran' => $payments->count(),
        ];

        return [
            'summary' => $summary,
            'invoices' => $invoicePagination['items'],
            'invoice_pagination' => $invoicePagination['pagination'],
            'recent_payments' => $paymentRows->take(5)->all(),
            'capabilities' => [
                'view_invoice' => true,
                'upload_invoice' => false,
                'record_payment' => true,
                'update_payment' => true,
                'delete_payment' => true,
            ],
            'period' => $this->currentPeriod(),
        ];
    }

    /**
     * @return array{label: string, iso: string|null, status: string, days_to_due: int|null, is_overdue: bool}
     */
    private function dashboardDueDateState(
        ?CarbonInterface $dueDate,
        CarbonInterface $today,
        bool $isPaid
    ): array {
        if ($dueDate === null) {
            return [
                'label' => 'Belum ditentukan',
                'iso' => null,
                'status' => 'none',
                'days_to_due' => null,
                'is_overdue' => false,
            ];
        }

        $daysToDue = (int) $today->diffInDays($dueDate, false);

        if ($isPaid) {
            return [
                'label' => $dueDate->locale('id')->translatedFormat('j M Y'),
                'iso' => $dueDate->toDateString(),
                'status' => 'paid',
                'days_to_due' => $daysToDue,
                'is_overdue' => false,
            ];
        }

        return [
            'label' => match (true) {
                $daysToDue < 0 => 'Terlambat '.abs($daysToDue).' hari',
                $daysToDue === 0 => 'Hari ini',
                $daysToDue === 1 => 'Besok',
                default => $daysToDue.' hari lagi',
            },
            'iso' => $dueDate->toDateString(),
            'status' => $daysToDue < 0 ? 'overdue' : ($daysToDue === 0 ? 'today' : 'upcoming'),
            'days_to_due' => $daysToDue,
            'is_overdue' => $daysToDue < 0,
        ];
    }

    /**
     * @return array{status_code: string, paid: float, has_payment: bool, attention_reason: string|null, completed_in_period: bool}
     */
    private function dashboardInvoiceState(Invoice $invoice, CarbonInterface $period): array
    {
        $totals = $this->invoicePaymentTotals($invoice);
        $status = $this->invoiceStatus($totals['paid'], (float) $invoice->total);

        return [
            'status_code' => $status,
            'paid' => $totals['paid'],
            'has_payment' => $invoice->pembayaran->isNotEmpty(),
            'attention_reason' => match (true) {
                $status === 'lunas' => null,
                $totals['paid'] <= 0 => 'Menunggu DP',
                default => 'Menunggu Pelunasan',
            },
            'completed_in_period' => $status === 'lunas'
                && $invoice->pembayaran->contains(
                    fn (Pembayaran $payment): bool => $this->isSuccessfulPaymentInPeriod($payment, $period)
                ),
        ];
    }

    private function isSuccessfulPaymentInPeriod(Pembayaran $payment, CarbonInterface $period): bool
    {
        return $this->normalisePaymentStatus((string) $payment->pembayaran_status) === 'berhasil'
            && $this->isInPeriod($payment->pembayaran_tgl, $period);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInvoice(array $data): Invoice
    {
        $this->availablePurchaseForInvoice((int) $data['pembelian_id']);
        $filePath = $this->storeInvoiceFile($data['invoice_file'] ?? null);
        $actor = $this->invoiceUploadActor();

        try {
            return DB::transaction(function () use ($data, $filePath, $actor): Invoice {
                $this->ensurePurchaseHasNoOtherInvoice((int) $data['pembelian_id']);
                $invoice = Invoice::query()->create([
                    'pembelian_id' => (int) $data['pembelian_id'],
                    'invoice_nomor' => $data['invoice_nomor'],
                    'tgl' => $data['tgl'],
                    'tgl_jatuh_tempo' => $data['tgl_jatuh_tempo'],
                    'total' => $data['total'],
                    'invoice_file' => $filePath,
                ]);

                $this->auditLog->record([
                    'user_id' => $actor['user_id'],
                    'actor_name' => $actor['actor_name'],
                    'actor_role' => $actor['actor_role'],
                    'module' => 'invoice',
                    'action' => 'upload',
                    'action_label' => 'mengunggah invoice supplier',
                    'reference' => $invoice->invoice_nomor,
                    'description' => $invoice->invoice_nomor.' → lampiran PDF tersimpan, total Rp '.number_format(
                        (float) $invoice->total,
                        0,
                        ',',
                        '.'
                    ),
                ]);

                return $invoice;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($filePath);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateInvoice(Invoice $invoice, array $data): Invoice
    {
        $pembelianId = (int) $data['pembelian_id'];

        if ((int) $invoice->pembelian_id !== $pembelianId && $invoice->pembayaran()->exists()) {
            throw new DomainException(
                'Invoice yang sudah memiliki pembayaran tidak dapat dipindahkan ke pembelian lain.'
            );
        }

        if ((int) $invoice->pembelian_id === $pembelianId) {
            $this->availablePurchase($pembelianId);
        } else {
            $this->availablePurchaseForInvoice($pembelianId);
        }
        $oldFilePath = $invoice->invoice_file;
        $newFilePath = null;
        $attributes = [
            'pembelian_id' => $pembelianId,
            'invoice_nomor' => $data['invoice_nomor'],
            'tgl' => $data['tgl'],
            'tgl_jatuh_tempo' => $data['tgl_jatuh_tempo'],
            'total' => $data['total'],
        ];

        if (array_key_exists('invoice_file', $data)) {
            $newFilePath = $this->storeInvoiceFile($data['invoice_file']);
            $attributes['invoice_file'] = $newFilePath;
        }

        try {
            DB::transaction(function () use ($invoice, $attributes, $newFilePath): void {
                $this->ensurePurchaseHasNoOtherInvoice((int) $attributes['pembelian_id'], $invoice->invoice_id);
                $invoice->update($attributes);

                $this->auditLog->record([
                    'actor_name' => 'Unit Logistik & Inventaris',
                    'actor_role' => 'Unit Logistik & Inventaris',
                    'module' => 'invoice',
                    'action' => $newFilePath !== null ? 'upload' : 'update',
                    'action_label' => $newFilePath !== null
                        ? 'memperbarui invoice dan mengganti lampiran PDF'
                        : 'memperbarui data invoice',
                    'reference' => $invoice->invoice_nomor,
                    'description' => $invoice->invoice_nomor.' → data invoice diperbarui',
                ]);
            });
        } catch (Throwable $exception) {
            if ($newFilePath !== null) {
                Storage::disk('public')->delete($newFilePath);
            }

            throw $exception;
        }

        if ($newFilePath !== null && $oldFilePath !== null) {
            Storage::disk('public')->delete($oldFilePath);
        }

        return $invoice->refresh();
    }

    public function deleteInvoice(Invoice $invoice): void
    {
        if ($invoice->pembayaran()->exists()) {
            throw new DomainException(
                'Invoice tidak dapat dihapus karena sudah memiliki transaksi pembayaran.'
            );
        }

        $filePath = $invoice->invoice_file;
        DB::transaction(function () use ($invoice): void {
            $invoice->delete();

            $this->auditLog->record([
                'actor_name' => 'Unit Logistik & Inventaris',
                'actor_role' => 'Unit Logistik & Inventaris',
                'module' => 'invoice',
                'action' => 'delete',
                'action_label' => 'menghapus invoice',
                'reference' => $invoice->invoice_nomor,
                'description' => $invoice->invoice_nomor.' → invoice dihapus',
            ]);
        });

        if ($filePath !== null) {
            Storage::disk('public')->delete($filePath);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createPayment(array $data): Pembayaran
    {
        $invoice = $this->availableInvoice((int) $data['invoice_id']);
        $this->ensurePaymentAmountWithinInvoice($invoice, $data['pembayaran_jumlah']);
        $filePath = $this->storePaymentProofFile($data['pembayaran_file'] ?? null);

        try {
            return DB::transaction(function () use ($data, $filePath): Pembayaran {
                $payment = Pembayaran::query()->create([
                    'invoice_id' => (int) $data['invoice_id'],
                    'nama_bank' => $data['nama_bank'],
                    'no_rekening' => $data['no_rekening'],
                    'pembayaran_jenis' => $data['pembayaran_jenis'],
                    'pembayaran_jumlah' => $data['pembayaran_jumlah'],
                    'pembayaran_tgl' => $data['pembayaran_tgl'],
                    'pembayaran_status' => $data['pembayaran_status'],
                    'pembayaran_file' => $filePath,
                ]);
                $payment->load('invoice');

                $this->auditLog->record([
                    'actor_name' => 'Unit Kasir',
                    'actor_role' => 'Unit Kasir',
                    'module' => 'pembayaran',
                    'action' => 'process',
                    'action_label' => 'mencatat pembayaran '.$payment->pembayaran_jenis,
                    'reference' => $this->paymentCode($payment->pembayaran_tgl, $payment->pembayaran_id),
                    'description' => $this->paymentCode(
                        $payment->pembayaran_tgl,
                        $payment->pembayaran_id
                    ).' → '.$payment->invoice?->invoice_nomor.', status '.$payment->pembayaran_status,
                ]);

                return $payment;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($filePath);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePayment(Pembayaran $payment, array $data): Pembayaran
    {
        $invoice = $this->availableInvoice((int) $data['invoice_id']);
        $this->ensurePaymentAmountWithinInvoice($invoice, $data['pembayaran_jumlah']);
        $oldFilePath = $payment->pembayaran_file;
        $newFilePath = null;
        $attributes = [
            'invoice_id' => (int) $data['invoice_id'],
            'nama_bank' => $data['nama_bank'],
            'no_rekening' => $data['no_rekening'],
            'pembayaran_jenis' => $data['pembayaran_jenis'],
            'pembayaran_jumlah' => $data['pembayaran_jumlah'],
            'pembayaran_tgl' => $data['pembayaran_tgl'],
            'pembayaran_status' => $data['pembayaran_status'],
        ];

        if (array_key_exists('pembayaran_file', $data)) {
            $newFilePath = $this->storePaymentProofFile($data['pembayaran_file']);
            $attributes['pembayaran_file'] = $newFilePath;
        }

        try {
            DB::transaction(function () use ($payment, $attributes, $newFilePath): void {
                $payment->update($attributes);

                $this->auditLog->record([
                    'actor_name' => 'Unit Kasir',
                    'actor_role' => 'Unit Kasir',
                    'module' => 'pembayaran',
                    'action' => $newFilePath !== null ? 'upload' : 'update',
                    'action_label' => $newFilePath !== null
                        ? 'memperbarui pembayaran dan mengganti bukti PDF'
                        : 'memperbarui transaksi pembayaran',
                    'reference' => $this->paymentCode($payment->pembayaran_tgl, $payment->pembayaran_id),
                    'description' => $this->paymentCode(
                        $payment->pembayaran_tgl,
                        $payment->pembayaran_id
                    ).' → status '.$payment->pembayaran_status,
                ]);
            });
        } catch (Throwable $exception) {
            if ($newFilePath !== null) {
                Storage::disk('public')->delete($newFilePath);
            }

            throw $exception;
        }

        if ($newFilePath !== null && $oldFilePath !== null) {
            Storage::disk('public')->delete($oldFilePath);
        }

        return $payment->refresh();
    }

    public function deletePayment(Pembayaran $payment): void
    {
        $filePath = $payment->pembayaran_file;

        DB::transaction(function () use ($payment): void {
            $payment->loadMissing('invoice');
            $reference = $this->paymentCode($payment->pembayaran_tgl, $payment->pembayaran_id);
            $invoiceNumber = $payment->invoice?->invoice_nomor;
            $payment->delete();

            $this->auditLog->record([
                'actor_name' => 'Unit Kasir',
                'actor_role' => 'Unit Kasir',
                'module' => 'pembayaran',
                'action' => 'delete',
                'action_label' => 'menghapus transaksi pembayaran',
                'reference' => $reference,
                'description' => $reference.' → transaksi untuk '.$invoiceNumber.' dihapus',
            ]);
        });

        if ($filePath !== null) {
            Storage::disk('public')->delete($filePath);
        }
    }

    private function ensurePurchaseHasNoOtherInvoice(int $pembelianId, ?int $invoiceId = null): void
    {
        // Serialize uploads and moves targeting the same PO, including when
        // two requests passed form validation before either invoice was saved.
        Pembelian::query()->lockForUpdate()->findOrFail($pembelianId);
        $existing = Invoice::query()
            ->where('pembelian_id', $pembelianId)
            ->when($invoiceId !== null, fn (Builder $query): Builder => $query->where('invoice_id', '!=', $invoiceId))
            ->lockForUpdate()
            ->first(['invoice_id']);

        if ($existing !== null) {
            throw new DomainException(
                'Pembelian ini sudah memiliki invoice. Gunakan Edit Invoice untuk memperbarui invoice yang ada.'
            );
        }
    }

    private function availablePurchase(int $pembelianId): Pembelian
    {
        $purchase = Pembelian::query()->find($pembelianId);

        if ($purchase === null || in_array($purchase->pembelian_status, self::PURCHASE_STATUS_CANCELLED, true)) {
            throw new DomainException('Pembelian tidak ditemukan atau sudah dibatalkan.');
        }

        return $purchase;
    }

    private function availablePurchaseForInvoice(int $pembelianId): Pembelian
    {
        $purchase = $this->availablePurchase($pembelianId)->loadMissing('permohonanPengadaan');
        $requestStatus = $purchase->permohonanPengadaan?->statusNormal();

        if (! in_array($requestStatus, self::PURCHASE_REQUEST_APPROVED, true)) {
            throw new DomainException(
                'Invoice hanya dapat diunggah untuk pembelian dari pengajuan yang sudah disetujui Kepala Biro 2.'
            );
        }

        return $purchase;
    }

    /**
     * @return array{user_id: int|null, actor_name: string, actor_role: string}
     */
    private function invoiceUploadActor(): array
    {
        $user = auth()->user();

        return [
            'user_id' => $user?->user_id,
            'actor_name' => $user?->email ?? 'Unit Logistik & Inventaris',
            'actor_role' => $user?->role?->role_name ?? 'Unit Logistik & Inventaris',
        ];
    }

    private function availableInvoice(int $invoiceId): Invoice
    {
        $invoice = Invoice::query()->with('pembelian')->find($invoiceId);

        if ($invoice === null || $invoice->pembelian === null) {
            throw new DomainException('Invoice tidak ditemukan.');
        }

        $this->availablePurchase((int) $invoice->pembelian_id);

        return $invoice;
    }

    private function ensurePaymentAmountWithinInvoice(Invoice $invoice, mixed $amount): void
    {
        if ((float) $amount > (float) $invoice->total) {
            throw new DomainException('Nominal pembayaran tidak boleh melebihi total invoice.');
        }
    }

    private function storeInvoiceFile(mixed $file): string
    {
        if (! $file instanceof UploadedFile) {
            throw new DomainException('Lampiran invoice harus berupa file PDF.');
        }

        return $file->store('invoice', 'public');
    }

    private function storePaymentProofFile(mixed $file): string
    {
        if (! $file instanceof UploadedFile) {
            throw new DomainException('Bukti pembayaran harus berupa file PDF.');
        }

        return $file->store('payment-proofs', 'public');
    }

    private function invoiceFileUrl(Invoice $invoice): ?string
    {
        return $invoice->invoice_file === null
            ? null
            : '/api/v1/invoice/'.$invoice->invoice_id.'/file';
    }

    private function paymentFileUrl(Pembayaran $payment): ?string
    {
        return $payment->pembayaran_file === null
            ? null
            : '/api/v1/pembayaran/'.$payment->pembayaran_id.'/file';
    }

    /**
     * @return array<string, int|string|array<string, int|string>>
     */
    private function invoiceSummary(array $filters = []): array
    {
        $range = $this->invoiceDateRange($filters);
        $invoicesQuery = $this->invoiceQuery($filters);

        if ($range['from'] === null && $range['to'] === null) {
            $today = CarbonImmutable::today();
            $range = [
                'from' => $today->startOfMonth(),
                'to' => $today->endOfMonth(),
            ];
            $invoicesQuery->whereBetween('tgl', [
                $range['from']->toDateString(),
                $range['to']->toDateString(),
            ]);
        }

        $invoices = $invoicesQuery->get();

        $unpaid = $invoices
            ->filter(fn (Invoice $invoice): bool => $this->invoicePaymentTotals($invoice)['paid'] < (float) $invoice->total)
            ->count();
        $dp = $invoices
            ->flatMap(fn (Invoice $invoice): Collection => $invoice->pembayaran)
            ->filter(fn (Pembayaran $payment): bool => $this->paymentIsValid($payment)
                && $this->normalisePaymentType((string) $payment->pembayaran_jenis) === 'dp'
                && $this->isDateWithinRange($payment->pembayaran_tgl, $range))
            ->count();
        $lunas = $invoices
            ->filter(fn (Invoice $invoice): bool => $this->invoicePaymentTotals($invoice)['paid'] >= (float) $invoice->total)
            ->count();
        $totalNominal = $invoices->sum(fn (Invoice $invoice): float => (float) $invoice->total);

        return [
            'total_invoice_bulan_ini' => $invoices->count(),
            'belum_dibayar' => $unpaid,
            'pembayaran_dp' => $dp,
            'pembayaran_lunas' => $lunas,
            'total_nominal' => $this->formatRupiah($totalNominal),
            'total_nominal_value' => $this->amountValue($totalNominal),
            'period' => $this->invoicePeriod($filters),
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function paymentSummary(): array
    {
        $payments = $this->paymentQuery()->get();
        $validPayments = $payments->filter(fn (Pembayaran $payment): bool => $this->paymentIsValid($payment));
        $totalNominal = $validPayments->sum(fn (Pembayaran $payment): float => (float) $payment->pembayaran_jumlah);
        $byType = $validPayments->groupBy(
            fn (Pembayaran $payment): string => $this->normalisePaymentType((string) $payment->pembayaran_jenis)
        );
        $byStatus = $payments->groupBy(
            fn (Pembayaran $payment): string => $this->normalisePaymentStatus((string) $payment->pembayaran_status)
        );

        return [
            'total_pembayaran' => $payments->count(),
            'total_nominal' => $this->formatRupiah($totalNominal),
            'total_nominal_value' => $this->amountValue($totalNominal),
            'pembayaran_dp' => $byType->get('dp', collect())->count(),
            'termin' => $byType->get('termin', collect())->count(),
            'pelunasan' => $byType->get('pelunasan', collect())->count(),
            'menunggu' => $byStatus->get('menunggu', collect())->count(),
            'diproses' => $byStatus->get('diproses', collect())->count(),
            'berhasil' => $byStatus->get('berhasil', collect())->count(),
            'gagal' => $byStatus->get('gagal', collect())->count(),
            'dibatalkan' => $byStatus->get('dibatalkan', collect())->count(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function invoiceQuery(array $filters = []): Builder
    {
        $query = Invoice::query()
            ->with([
                'pembelian.supplier',
                'pembelian.permohonanPengadaan.detailBarangPengadaan',
                'pembayaran',
            ])
            ->whereHas('pembelian', fn (Builder $purchase): Builder => $purchase
                ->whereNotIn('pembelian_status', self::PURCHASE_STATUS_CANCELLED))
            ->orderByDesc('tgl')
            ->orderByDesc('invoice_id');

        $this->applyInvoicePeriod($query, $filters);
        $this->applyInvoiceSearch($query, $filters['q'] ?? null);

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyInvoicePeriod(Builder $query, array $filters): void
    {
        $range = $this->invoiceDateRange($filters);

        if ($range['from'] !== null) {
            $query->whereDate('tgl', '>=', $range['from']->toDateString());
        }

        if ($range['to'] !== null) {
            $query->whereDate('tgl', '<=', $range['to']->toDateString());
        }
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{from: CarbonImmutable|null, to: CarbonImmutable|null}
     */
    private function invoiceDateRange(array $filters): array
    {
        $period = trim((string) ($filters['periode'] ?? ($filters['period'] ?? '')));

        if ($period === '') {
            return ['from' => null, 'to' => null];
        }

        $normalised = str_replace('_', '-', strtolower($period));

        if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $normalised, $matches) !== 1) {
            return ['from' => null, 'to' => null];
        }

        $month = CarbonImmutable::create((int) $matches[1], (int) $matches[2], 1);

        return [
            'from' => $month->startOfMonth(),
            'to' => $month->endOfMonth(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{year: int, month: int, label: string}
     */
    private function invoicePeriod(array $filters): array
    {
        $range = $this->invoiceDateRange($filters);
        $period = $range['from'] ?? CarbonImmutable::today();

        return [
            'year' => $period->year,
            'month' => $period->month,
            'label' => $period->locale('id')->translatedFormat('F Y'),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, string|null>
     */
    private function invoiceQueryMeta(array $filters): array
    {
        $range = $this->invoiceDateRange($filters);

        return [
            'periode' => $filters['periode'] ?? ($filters['period'] ?? null),
            'date_from' => $range['from']?->toDateString(),
            'date_to' => $range['to']?->toDateString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function paymentQuery(array $filters = []): Builder
    {
        $query = Pembayaran::query()
            ->with([
                'invoice.pembayaran',
                'invoice.pembelian.supplier',
                'invoice.pembelian.permohonanPengadaan.detailBarangPengadaan',
            ])
            ->whereHas('invoice.pembelian', fn (Builder $purchase): Builder => $purchase
                ->whereNotIn('pembelian_status', self::PURCHASE_STATUS_CANCELLED))
            ->orderByDesc('pembayaran_tgl')
            ->orderByDesc('pembayaran_id');

        if (! empty($filters['invoice_id'])) {
            $query->where('invoice_id', (int) $filters['invoice_id']);
        }

        $this->applyPaymentPeriod($query, $filters);
        $this->applyPaymentSearch($query, $filters['q'] ?? null);

        return $query;
    }

    /**
     * @return array<string, mixed>
     */
    private function invoiceRow(Invoice $invoice): array
    {
        $purchase = $invoice->pembelian;
        $request = $purchase?->permohonanPengadaan;
        $detail = $request?->detailBarangPengadaan->first();
        $totals = $this->invoicePaymentTotals($invoice);
        $status = $this->invoiceStatus($totals['paid'], (float) $invoice->total);
        $date = $invoice->tgl;
        $dueDate = $invoice->tgl_jatuh_tempo;
        $payment = $this->currentPayment($invoice->pembayaran);

        return [
            'invoice_id' => $invoice->invoice_id,
            'pembelian_id' => $purchase?->pembelian_id,
            'permohonan_id' => $request?->permohonan_id,
            'id' => $invoice->invoice_nomor,
            'invoice_nomor' => $invoice->invoice_nomor,
            'supplier_id' => $purchase?->supplier_id,
            'supplier_code' => $purchase?->supplier?->kodeSupplier(),
            'supplier' => $purchase?->supplier?->supplier_name ?? '—',
            'barang' => $detail?->nama_barang ?? 'Detail barang belum tersedia',
            'qty' => $detail ? $detail->detail_jumlah.' unit' : '—',
            'qty_value' => $detail?->detail_jumlah,
            'total' => $this->formatRupiah($invoice->total),
            'total_value' => $this->amountValue($invoice->total),
            'tanggal' => $date?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $date?->toDateString(),
            'jatuh_tempo' => $dueDate?->locale('id')->translatedFormat('j M Y') ?? '—',
            'jatuh_tempo_iso' => $dueDate?->toDateString(),
            'jenis' => $payment ? $this->paymentTypeLabel((string) $payment->pembayaran_jenis) : '—',
            'jenisCode' => $payment ? $this->normalisePaymentType((string) $payment->pembayaran_jenis) : null,
            'status' => self::INVOICE_STATUS_LABELS[$status],
            'statusCode' => $status,
            'paid' => $this->formatRupiah($totals['paid']),
            'paid_value' => $this->amountValue($totals['paid']),
            'remaining' => $this->formatRupiah(max(0, (float) $invoice->total - $totals['paid'])),
            'remaining_value' => $this->amountValue(max(0, (float) $invoice->total - $totals['paid'])),
            'payment_count' => $invoice->pembayaran->count(),
            'invoice_file' => $invoice->invoice_file,
            'invoice_file_url' => $this->invoiceFileUrl($invoice),
            'pembelian_code' => $purchase
                ? $this->purchaseCode($purchase->tgl_pesan, $purchase->pembelian_id)
                : null,
            'permohonan_code' => $request?->kodePermohonan(),
            'unit_pemohon' => $request?->unit_pemohon,
            'pembelian_status' => $purchase?->pembelian_status,
            'pembayaran' => $invoice->pembayaran
                ->sortByDesc(fn (Pembayaran $item): string => $item->pembayaran_tgl?->toDateString() ?? '')
                ->values()
                ->map(fn (Pembayaran $item): array => $this->paymentRow($item, $invoice))
                ->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentRow(Pembayaran $payment, ?Invoice $invoice = null): array
    {
        $invoice ??= $payment->invoice;
        $purchase = $invoice?->pembelian;
        $request = $purchase?->permohonanPengadaan;
        $detail = $request?->detailBarangPengadaan->first();
        $date = $payment->pembayaran_tgl;
        $jenis = $this->normalisePaymentType((string) $payment->pembayaran_jenis);
        $status = $this->normalisePaymentStatus((string) $payment->pembayaran_status);
        $invoiceTotals = $invoice !== null ? $this->invoicePaymentTotals($invoice) : ['paid' => 0.0];
        $invoiceStatus = $invoice !== null
            ? $this->invoiceStatus($invoiceTotals['paid'], (float) $invoice->total)
            : null;
        $invoicePayments = $invoice?->relationLoaded('pembayaran')
            ? $invoice->pembayaran
            : collect();

        return [
            'pembayaran_id' => $payment->pembayaran_id,
            'id_pembayaran' => $this->paymentCode($date, $payment->pembayaran_id),
            'invoice_id' => $invoice?->invoice_id,
            'no_invoice' => $invoice?->invoice_nomor ?? '—',
            'supplier_id' => $purchase?->supplier_id,
            'supplier_code' => $purchase?->supplier?->kodeSupplier(),
            'supplier' => $purchase?->supplier?->supplier_name ?? '—',
            'barang' => $detail?->nama_barang ?? 'Detail barang belum tersedia',
            'jenis_pembayaran' => $this->paymentTypeLabel($jenis),
            'nama_bank' => $payment->nama_bank,
            'no_rekening' => $payment->no_rekening,
            'jenisCode' => $jenis,
            'jumlah_pembayaran' => $this->formatRupiah($payment->pembayaran_jumlah),
            'jumlah_value' => $this->amountValue($payment->pembayaran_jumlah),
            'tanggal_pembayaran' => $date?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $date?->toDateString(),
            'status' => $this->paymentStatusLabel($status),
            'statusCode' => $status,
            'pembayaran_file' => $payment->pembayaran_file,
            'pembayaran_file_url' => $this->paymentFileUrl($payment),
            'pembelian_id' => $purchase?->pembelian_id,
            'pembelian_code' => $purchase
                ? $this->purchaseCode($purchase->tgl_pesan, $purchase->pembelian_id)
                : null,
            'permohonan_id' => $request?->permohonan_id,
            'permohonan_code' => $request?->kodePermohonan(),
            'unit_pemohon' => $request?->unit_pemohon,
            'invoice_total' => $invoice ? $this->formatRupiah($invoice->total) : '—',
            'invoice_total_value' => $invoice ? $this->amountValue($invoice->total) : null,
            'invoice_tanggal' => $invoice?->tgl?->locale('id')->translatedFormat('j M Y') ?? '—',
            'invoice_tanggal_iso' => $invoice?->tgl?->toDateString(),
            'invoice_file' => $invoice?->invoice_file,
            'invoice_file_url' => $invoice !== null ? $this->invoiceFileUrl($invoice) : null,
            'invoice_status' => $invoiceStatus !== null
                ? self::INVOICE_STATUS_LABELS[$invoiceStatus]
                : '—',
            'invoice_status_code' => $invoiceStatus,
            'invoice_paid' => $this->formatRupiah($invoiceTotals['paid']),
            'invoice_paid_value' => $this->amountValue($invoiceTotals['paid']),
            'invoice_remaining' => $invoice
                ? $this->formatRupiah(max(0, (float) $invoice->total - $invoiceTotals['paid']))
                : '—',
            'invoice_remaining_value' => $invoice
                ? $this->amountValue(max(0, (float) $invoice->total - $invoiceTotals['paid']))
                : null,
            'pembelian_tanggal' => $purchase?->tgl_pesan?->locale('id')->translatedFormat('j M Y') ?? '—',
            'pembelian_tanggal_iso' => $purchase?->tgl_pesan?->toDateString(),
            'pembelian_status_code' => $purchase?->pembelian_status,
            'pembelian_status_label' => $this->purchaseStatusLabel($purchase?->pembelian_status),
            // The current schema does not store a payment actor. Audit log
            // entries retain the actor snapshot separately when available.
            'petugas_kasir' => null,
            'petugas_kasir_available' => false,
            'payment_sequence' => $this->paymentSequence($payment, $invoicePayments),
            'payment_count' => $invoicePayments->count(),
            'riwayat_pembayaran' => $this->paymentHistory($invoicePayments),
        ];
    }

    /**
     * @return array{paid: float}
     */
    private function invoicePaymentTotals(Invoice $invoice): array
    {
        return [
            'paid' => $invoice->pembayaran
                ->filter(fn (Pembayaran $payment): bool => $this->normalisePaymentStatus(
                    (string) $payment->pembayaran_status
                ) === 'berhasil')
                ->sum(fn (Pembayaran $payment): float => (float) $payment->pembayaran_jumlah),
        ];
    }

    private function invoiceStatus(float $paid, float $total): string
    {
        return match (true) {
            $paid >= $total => 'lunas',
            $paid > 0 => 'dibayar_sebagian',
            default => 'belum_dibayar',
        };
    }

    private function currentPayment(Collection $payments): ?Pembayaran
    {
        $sorted = $payments->sortByDesc(
            fn (Pembayaran $payment): string => $payment->pembayaran_tgl?->toDateString() ?? ''
        );
        $pending = $sorted->first(fn (Pembayaran $payment): bool => in_array(
            $this->normalisePaymentStatus((string) $payment->pembayaran_status),
            ['menunggu', 'diproses'],
            true
        ));

        return $pending ?: $sorted->first();
    }

    private function paymentIsValid(Pembayaran $payment): bool
    {
        return in_array(
            $this->normalisePaymentStatus((string) $payment->pembayaran_status),
            self::PAYMENT_STATUS_VALID,
            true
        );
    }

    private function normaliseInvoiceStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'belum dibayar', 'belum_dibayar', 'belum bayar' => 'belum_dibayar',
            'dibayar sebagian', 'dibayar_sebagian', 'sebagian' => 'dibayar_sebagian',
            'lunas', 'dibayar penuh' => 'lunas',
            default => str_replace(' ', '_', strtolower(trim($status))),
        };
    }

    private function normalisePaymentType(string $type): string
    {
        $normalised = strtolower(trim($type));

        if (str_starts_with($normalised, 'dp')) {
            return 'dp';
        }

        return match ($normalised) {
            'termin' => 'termin',
            'pelunasan' => 'pelunasan',
            default => str_replace(' ', '_', $normalised),
        };
    }

    private function normalisePaymentStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'menunggu' => 'menunggu',
            'diproses' => 'diproses',
            'berhasil' => 'berhasil',
            'gagal' => 'gagal',
            'dibatalkan' => 'dibatalkan',
            default => str_replace(' ', '_', strtolower(trim($status))),
        };
    }

    private function paymentTypeLabel(string $type): string
    {
        return match ($type) {
            'dp' => 'DP',
            'termin' => 'Termin',
            'pelunasan' => 'Pelunasan',
            default => ucfirst(str_replace('_', ' ', $type)),
        };
    }

    private function paymentStatusLabel(string $status): string
    {
        return match ($status) {
            'menunggu' => 'Menunggu',
            'diproses' => 'Diproses',
            'berhasil' => 'Berhasil',
            'gagal' => 'Gagal',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }

    /**
     * @return array<string, string>
     */
    private function paymentStatusLabels(): array
    {
        return collect(array_keys(self::PAYMENT_STATUS_VARIANTS))
            ->mapWithKeys(fn (string $status): array => [$status => $this->paymentStatusLabel($status)])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function paymentTypeLabels(): array
    {
        return collect(array_keys(self::PAYMENT_TYPE_VARIANTS))
            ->mapWithKeys(fn (string $type): array => [$type => $this->paymentTypeLabel($type)])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function paymentQueryMeta(array $filters): array
    {
        $range = $this->paymentDateRange($filters);

        return [
            'q' => trim((string) ($filters['q'] ?? '')),
            'jenis' => $filters['jenis'] ?? null,
            'status' => $filters['status'] ?? null,
            'invoice_id' => ! empty($filters['invoice_id']) ? (int) $filters['invoice_id'] : null,
            'periode' => $filters['periode'] ?? ($filters['period'] ?? null),
            'date_from' => $range['from']?->toDateString(),
            'date_to' => $range['to']?->toDateString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyPaymentPeriod(Builder $query, array $filters): void
    {
        $range = $this->paymentDateRange($filters);

        if ($range['from'] !== null) {
            $query->whereDate('pembayaran_tgl', '>=', $range['from']->toDateString());
        }

        if ($range['to'] !== null) {
            $query->whereDate('pembayaran_tgl', '<=', $range['to']->toDateString());
        }
    }

    /**
     * Supported values include the page presets (`bulan_ini`,
     * `3_bulan_terakhir`, and `tahun_YYYY`), a `YYYY`/`YYYY-MM` period, or
     * explicit `date_from`/`date_to` bounds.
     *
     * @param  array<string, mixed>  $filters
     * @return array{from: CarbonImmutable|null, to: CarbonImmutable|null}
     */
    private function paymentDateRange(array $filters): array
    {
        $from = $this->parseDate($filters['date_from'] ?? null);
        $to = $this->parseDate($filters['date_to'] ?? null);

        if ($from !== null || $to !== null) {
            return ['from' => $from, 'to' => $to];
        }

        $period = trim((string) ($filters['periode'] ?? ($filters['period'] ?? '')));

        if ($period === '') {
            return ['from' => null, 'to' => null];
        }

        $normalised = strtolower($period);
        $normalised = preg_replace('/\s+/', '_', $normalised) ?: $normalised;
        $normalised = str_replace('-', '_', $normalised);

        $today = CarbonImmutable::today();

        if (in_array($normalised, ['bulan_ini', 'bulan', 'month'], true)) {
            return ['from' => $today->startOfMonth(), 'to' => $today->endOfMonth()];
        }

        if (in_array($normalised, ['3_bulan_terakhir', 'tiga_bulan_terakhir', 'last_3_months'], true)) {
            return ['from' => $today->startOfMonth()->subMonths(2), 'to' => $today->endOfMonth()];
        }

        if (preg_match('/^tahun_(\d{4})$/', $normalised, $matches) === 1) {
            $year = (int) $matches[1];

            return [
                'from' => CarbonImmutable::create($year, 1, 1)->startOfYear(),
                'to' => CarbonImmutable::create($year, 12, 31)->endOfYear(),
            ];
        }

        if (preg_match('/^(\d{4})$/', $normalised, $matches) === 1) {
            $year = (int) $matches[1];

            return [
                'from' => CarbonImmutable::create($year, 1, 1)->startOfYear(),
                'to' => CarbonImmutable::create($year, 12, 31)->endOfYear(),
            ];
        }

        if (preg_match('/^(\d{4})_(0[1-9]|1[0-2])$/', $normalised, $matches) === 1) {
            $month = CarbonImmutable::create((int) $matches[1], (int) $matches[2], 1);

            return ['from' => $month->startOfMonth(), 'to' => $month->endOfMonth()];
        }

        return ['from' => null, 'to' => null];
    }

    private function parseDate(mixed $value): ?CarbonImmutable
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', (string) $value);
        } catch (Throwable) {
            return null;
        }
    }

    private function paymentSequence(Pembayaran $payment, Collection $payments): int
    {
        $ordered = $payments
            ->sortBy(fn (Pembayaran $item): array => [
                $item->pembayaran_tgl?->toDateString() ?? '',
                (int) $item->pembayaran_id,
            ])
            ->values();
        $position = $ordered->search(
            fn (Pembayaran $item): bool => (int) $item->pembayaran_id === (int) $payment->pembayaran_id
        );

        return $position === false ? 1 : $position + 1;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function paymentHistory(Collection $payments): array
    {
        return $payments
            ->sortBy(fn (Pembayaran $item): array => [
                $item->pembayaran_tgl?->toDateString() ?? '',
                (int) $item->pembayaran_id,
            ])
            ->values()
            ->map(function (Pembayaran $item, int $index): array {
                $type = $this->normalisePaymentType((string) $item->pembayaran_jenis);
                $status = $this->normalisePaymentStatus((string) $item->pembayaran_status);

                return [
                    'pembayaran_id' => $item->pembayaran_id,
                    'id_pembayaran' => $this->paymentCode($item->pembayaran_tgl, $item->pembayaran_id),
                    'urutan' => $index + 1,
                    'jenis' => $this->paymentTypeLabel($type),
                    'jenis_code' => $type,
                    'jumlah' => $this->formatRupiah($item->pembayaran_jumlah),
                    'jumlah_value' => $this->amountValue($item->pembayaran_jumlah),
                    'tanggal' => $item->pembayaran_tgl?->locale('id')->translatedFormat('j M Y') ?? '—',
                    'tanggal_iso' => $item->pembayaran_tgl?->toDateString(),
                    'status' => $this->paymentStatusLabel($status),
                    'status_code' => $status,
                    'pembayaran_file' => $item->pembayaran_file,
                    'pembayaran_file_url' => $this->paymentFileUrl($item),
                ];
            })
            ->all();
    }

    private function purchaseStatusLabel(?string $status): string
    {
        if ($status === null || trim($status) === '') {
            return '—';
        }

        $normalised = strtolower(trim(str_replace(' ', '_', $status)));

        return match ($normalised) {
            'menunggu_supplier' => 'Menunggu Supplier',
            'dipesan' => 'Dipesan',
            'diproses' => 'Diproses',
            'barang_diterima' => 'Barang Diterima',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
            default => ucfirst(str_replace('_', ' ', $normalised)),
        };
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyInvoiceSearch(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $invoiceId = $this->extractId($search, 'INV');
        $purchaseId = $this->extractId($search, 'PBL');
        $requestId = $this->extractId($search, 'PRM');

        $query->where(function (Builder $invoice) use ($search, $invoiceId, $purchaseId, $requestId): void {
            $invoice->where('invoice_nomor', 'like', "%{$search}%");

            if ($invoiceId !== null) {
                $invoice->orWhere('invoice_id', $invoiceId);
            }

            $invoice->orWhereHas('pembelian', function (Builder $purchase) use ($search, $purchaseId, $requestId): void {
                $purchase->where(function (Builder $purchase) use ($search, $purchaseId, $requestId): void {
                    $purchase
                        ->whereHas('supplier', fn (Builder $supplier): Builder => $supplier
                            ->where('supplier_name', 'like', "%{$search}%"))
                        ->orWhereHas('permohonanPengadaan', function (Builder $request) use ($search, $requestId): void {
                            $request
                                ->where('unit_pemohon', 'like', "%{$search}%")
                                ->orWhere('alasan', 'like', "%{$search}%")
                                ->orWhereHas('detailBarangPengadaan', fn (Builder $detail): Builder => $detail
                                    ->where('nama_barang', 'like', "%{$search}%"));

                            if ($requestId !== null) {
                                $request->orWhere('permohonan_id', $requestId);
                            }
                        });

                    if ($purchaseId !== null) {
                        $purchase->orWhere('pembelian_id', $purchaseId);
                    }
                });
            });
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyPaymentSearch(Builder $query, mixed $value): void
    {
        $search = trim((string) $value);

        if ($search === '') {
            return;
        }

        $paymentId = $this->extractId($search, 'PAY');
        $invoiceId = $this->extractId($search, 'INV');
        $purchaseId = $this->extractId($search, 'PBL');
        $requestId = $this->extractId($search, 'PRM');

        $query->where(function (Builder $payment) use ($search, $paymentId, $invoiceId, $purchaseId, $requestId): void {
            $payment->where('pembayaran_jenis', 'like', "%{$search}%");

            if ($paymentId !== null) {
                $payment->orWhere('pembayaran_id', $paymentId);
            }

            $payment->orWhereHas('invoice', function (Builder $invoice) use ($search, $invoiceId, $purchaseId, $requestId): void {
                $invoice->where('invoice_nomor', 'like', "%{$search}%");

                if ($invoiceId !== null) {
                    $invoice->orWhere('invoice_id', $invoiceId);
                }

                $invoice->orWhereHas('pembelian', function (Builder $purchase) use ($search, $purchaseId, $requestId): void {
                    $purchase
                        ->whereHas('supplier', fn (Builder $supplier): Builder => $supplier
                            ->where('supplier_name', 'like', "%{$search}%"))
                        ->orWhereHas('permohonanPengadaan', function (Builder $request) use ($search): void {
                            $request
                                ->where('unit_pemohon', 'like', "%{$search}%")
                                ->orWhereHas('detailBarangPengadaan', fn (Builder $detail): Builder => $detail
                                    ->where('nama_barang', 'like', "%{$search}%"));
                        });

                    if ($purchaseId !== null) {
                        $purchase->orWhere('pembelian_id', $purchaseId);
                    }

                    if ($requestId !== null) {
                        $purchase->orWhere('permohonan_id', $requestId);
                    }
                });
            });
        });
    }

    private function formatRupiah(mixed $amount): string
    {
        return 'Rp '.number_format((float) $amount, 0, ',', '.');
    }

    private function amountValue(mixed $amount): int
    {
        return (int) round((float) $amount);
    }

    private function purchaseCode(?CarbonInterface $date, int $id): string
    {
        return sprintf('PBL-%s-%04d', $date?->format('Y') ?? now()->format('Y'), $id);
    }

    private function paymentCode(?CarbonInterface $date, int $id): string
    {
        return sprintf('PAY-%s-%04d', $date?->format('Y') ?? now()->format('Y'), $id);
    }

    /**
     * @return array{year: int, month: int, label: string}
     */
    private function currentPeriod(): array
    {
        $period = CarbonImmutable::today()->locale('id');

        return [
            'year' => $period->year,
            'month' => $period->month,
            'label' => $period->translatedFormat('F Y'),
        ];
    }

    private function isInPeriod(?CarbonInterface $date, CarbonInterface $period): bool
    {
        return $date !== null
            && $date->year === $period->year
            && $date->month === $period->month;
    }

    /**
     * @param  array{from: CarbonImmutable|null, to: CarbonImmutable|null}  $range
     */
    private function isDateWithinRange(?CarbonInterface $date, array $range): bool
    {
        return $date !== null
            && ($range['from'] === null || $date->greaterThanOrEqualTo($range['from']))
            && ($range['to'] === null || $date->lessThanOrEqualTo($range['to']));
    }

    private function extractId(string $search, string $prefix): ?int
    {
        if (preg_match('/^'.preg_quote($prefix, '/').'\-\d{4}\-(\d+)$/i', $search, $matches) === 1) {
            return (int) $matches[1];
        }

        return preg_match('/^\d+$/', $search) === 1 ? (int) $search : null;
    }
}
