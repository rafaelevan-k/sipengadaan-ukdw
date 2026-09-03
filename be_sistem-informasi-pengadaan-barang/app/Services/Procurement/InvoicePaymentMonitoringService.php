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

        if (! empty($filters['status'])) {
            $status = $this->normaliseInvoiceStatus((string) $filters['status']);
            $rows = array_key_exists($status, self::INVOICE_STATUS_LABELS)
                ? $rows->filter(fn (array $row): bool => $row['statusCode'] === $status)
                : collect();
        }

        $limit = (int) ($filters['limit'] ?? 100);

        return [
            'items' => $rows->values()->slice(0, $limit)->values()->all(),
            'meta' => [
                'summary' => $this->invoiceSummary(),
                'total' => $rows->count(),
                'limit' => $limit,
                'statuses' => self::INVOICE_STATUS_LABELS,
                'period' => $this->currentPeriod(),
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

        $limit = (int) ($filters['limit'] ?? 100);

        return [
            'items' => $rows->values()->slice(0, $limit)->values()->all(),
            'meta' => [
                'summary' => $this->paymentSummary(),
                'total' => $rows->count(),
                'limit' => $limit,
                'statuses' => $this->paymentStatusLabels(),
                'types' => $this->paymentTypeLabels(),
                'generated_at' => now()->toIso8601String(),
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
            'invoice.pembelian.supplier',
            'invoice.pembelian.permohonanPengadaan.detailBarangPengadaan',
        ]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createInvoice(array $data): Invoice
    {
        $this->availablePurchase((int) $data['pembelian_id']);
        $filePath = $this->storeInvoiceFile($data['invoice_file'] ?? null);

        try {
            return DB::transaction(function () use ($data, $filePath): Invoice {
                $invoice = Invoice::query()->create([
                    'pembelian_id' => (int) $data['pembelian_id'],
                    'invoice_nomor' => $data['invoice_nomor'],
                    'tgl' => $data['tgl'],
                    'total' => $data['total'],
                    'invoice_file' => $filePath,
                ]);

                $this->auditLog->record([
                    'actor_name' => 'Unit Logistik & Inventaris',
                    'actor_role' => 'Unit Logistik & Inventaris',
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

        $this->availablePurchase($pembelianId);
        $oldFilePath = $invoice->invoice_file;
        $newFilePath = null;
        $attributes = [
            'pembelian_id' => $pembelianId,
            'invoice_nomor' => $data['invoice_nomor'],
            'tgl' => $data['tgl'],
            'total' => $data['total'],
        ];

        if (array_key_exists('invoice_file', $data)) {
            $newFilePath = $this->storeInvoiceFile($data['invoice_file']);
            $attributes['invoice_file'] = $newFilePath;
        }

        try {
            DB::transaction(function () use ($invoice, $attributes, $newFilePath): void {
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
        $this->availableInvoice((int) $data['invoice_id']);

        return DB::transaction(function () use ($data): Pembayaran {
            $payment = Pembayaran::query()->create([
                'invoice_id' => (int) $data['invoice_id'],
                'pembayaran_jenis' => $data['pembayaran_jenis'],
                'pembayaran_jumlah' => $data['pembayaran_jumlah'],
                'pembayaran_tgl' => $data['pembayaran_tgl'],
                'pembayaran_status' => $data['pembayaran_status'],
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
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePayment(Pembayaran $payment, array $data): Pembayaran
    {
        $this->availableInvoice((int) $data['invoice_id']);

        DB::transaction(function () use ($payment, $data): void {
            $payment->update([
                'invoice_id' => (int) $data['invoice_id'],
                'pembayaran_jenis' => $data['pembayaran_jenis'],
                'pembayaran_jumlah' => $data['pembayaran_jumlah'],
                'pembayaran_tgl' => $data['pembayaran_tgl'],
                'pembayaran_status' => $data['pembayaran_status'],
            ]);

            $this->auditLog->record([
                'actor_name' => 'Unit Kasir',
                'actor_role' => 'Unit Kasir',
                'module' => 'pembayaran',
                'action' => 'update',
                'action_label' => 'memperbarui transaksi pembayaran',
                'reference' => $this->paymentCode($payment->pembayaran_tgl, $payment->pembayaran_id),
                'description' => $this->paymentCode(
                    $payment->pembayaran_tgl,
                    $payment->pembayaran_id
                ).' → status '.$payment->pembayaran_status,
            ]);
        });

        return $payment->refresh();
    }

    public function deletePayment(Pembayaran $payment): void
    {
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
    }

    private function availablePurchase(int $pembelianId): Pembelian
    {
        $purchase = Pembelian::query()->find($pembelianId);

        if ($purchase === null || in_array($purchase->pembelian_status, self::PURCHASE_STATUS_CANCELLED, true)) {
            throw new DomainException('Pembelian tidak ditemukan atau sudah dibatalkan.');
        }

        return $purchase;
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

    private function storeInvoiceFile(mixed $file): string
    {
        if (! $file instanceof UploadedFile) {
            throw new DomainException('Lampiran invoice harus berupa file PDF.');
        }

        return $file->store('invoice', 'public');
    }

    private function invoiceFileUrl(Invoice $invoice): ?string
    {
        return $invoice->invoice_file === null
            ? null
            : '/api/v1/invoice/'.$invoice->invoice_id.'/file';
    }

    /**
     * @return array<string, int|string|array<string, int|string>>
     */
    private function invoiceSummary(): array
    {
        $period = CarbonImmutable::today();
        $invoices = $this->invoiceQuery()
            ->whereBetween('tgl', [$period->startOfMonth()->toDateString(), $period->endOfMonth()->toDateString()])
            ->get();

        $unpaid = $invoices
            ->filter(fn (Invoice $invoice): bool => $this->invoicePaymentTotals($invoice)['paid'] < (float) $invoice->total)
            ->count();
        $dp = $invoices
            ->flatMap(fn (Invoice $invoice): Collection => $invoice->pembayaran)
            ->filter(fn (Pembayaran $payment): bool => $this->paymentIsValid($payment)
                && $this->normalisePaymentType((string) $payment->pembayaran_jenis) === 'dp'
                && $this->isInPeriod($payment->pembayaran_tgl, $period))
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
            'period' => $this->currentPeriod(),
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

        $this->applyInvoiceSearch($query, $filters['q'] ?? null);

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function paymentQuery(array $filters = []): Builder
    {
        $query = Pembayaran::query()
            ->with([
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
            'jenisCode' => $jenis,
            'jumlah_pembayaran' => $this->formatRupiah($payment->pembayaran_jumlah),
            'jumlah_value' => $this->amountValue($payment->pembayaran_jumlah),
            'tanggal_pembayaran' => $date?->locale('id')->translatedFormat('j M Y') ?? '—',
            'tanggal_iso' => $date?->toDateString(),
            'status' => $this->paymentStatusLabel($status),
            'statusCode' => $status,
            'pembelian_id' => $purchase?->pembelian_id,
            'pembelian_code' => $purchase
                ? $this->purchaseCode($purchase->tgl_pesan, $purchase->pembelian_id)
                : null,
            'permohonan_id' => $request?->permohonan_id,
            'permohonan_code' => $request?->kodePermohonan(),
            'unit_pemohon' => $request?->unit_pemohon,
            'invoice_total' => $invoice ? $this->formatRupiah($invoice->total) : '—',
            'invoice_total_value' => $invoice ? $this->amountValue($invoice->total) : null,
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

        $query->where(function (Builder $payment) use ($search, $paymentId, $invoiceId): void {
            $payment->where('pembayaran_jenis', 'like', "%{$search}%");

            if ($paymentId !== null) {
                $payment->orWhere('pembayaran_id', $paymentId);
            }

            $payment->orWhereHas('invoice', function (Builder $invoice) use ($search, $invoiceId): void {
                $invoice->where('invoice_nomor', 'like', "%{$search}%");

                if ($invoiceId !== null) {
                    $invoice->orWhere('invoice_id', $invoiceId);
                }

                $invoice->orWhereHas('pembelian', function (Builder $purchase) use ($search): void {
                    $purchase
                        ->whereHas('supplier', fn (Builder $supplier): Builder => $supplier
                            ->where('supplier_name', 'like', "%{$search}%"))
                        ->orWhereHas('permohonanPengadaan', function (Builder $request) use ($search): void {
                            $request
                                ->where('unit_pemohon', 'like', "%{$search}%")
                                ->orWhereHas('detailBarangPengadaan', fn (Builder $detail): Builder => $detail
                                    ->where('nama_barang', 'like', "%{$search}%"));
                        });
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

    private function extractId(string $search, string $prefix): ?int
    {
        if (preg_match('/^'.preg_quote($prefix, '/').'\-\d{4}\-(\d+)$/i', $search, $matches) === 1) {
            return (int) $matches[1];
        }

        return preg_match('/^\d+$/', $search) === 1 ? (int) $search : null;
    }
}
