<?php

namespace Database\Seeders;

use App\Models\AnggaranUnit;
use App\Models\DistribusiBarang;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Procurement\AnggaranUnitMetricsService;
use App\Services\Procurement\DamageReportService;
use App\Services\Procurement\DistributionMonitoringService;
use App\Services\Procurement\IncomingRequestService;
use App\Services\Procurement\InvoicePaymentMonitoringService;
use App\Services\Procurement\ProcurementRequestService;
use App\Services\Procurement\PurchaseMonitoringService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/** Twenty procurement requests progressed through the application's real services. */
class ProcurementFlowSeeder extends Seeder
{
    public const TOR_PREFIX = 'TOR/DEMO-FLOW/';

    private array $temporaryFiles = [];

    private array $storedFiles = [];

    private CarbonImmutable $clock;

    public static function reference(int $number): string
    {
        return self::TOR_PREFIX.sprintf('%03d', $number);
    }

    public function run(): void
    {
        // This seeder does not create or update accounts, passwords, or membership.
        $users = $this->actors();
        $guard = auth()->guard();
        $previousUser = $guard->user();
        $previousNow = Carbon::getTestNow();
        $previousImmutableNow = CarbonImmutable::getTestNow();
        $today = CarbonImmutable::now('Asia/Jakarta')->startOfDay()->addHours(9);
        $this->temporaryFiles = [];
        $this->storedFiles = [];
        $created = 0;

        try {
            DB::transaction(function () use ($users, $today, &$created): void {
                $suppliers = $this->suppliers();
                foreach ($this->scenarios() as $index => $scenario) {
                    $number = $index + 1;
                    $existingRequest = PermohonanPengadaan::query()
                        ->where('nomor_tor_kas_bon_permintaan', self::reference($number))
                        ->first();
                    if ($existingRequest !== null) {
                        $this->ensureSupplierRecommendations(
                            $existingRequest,
                            $suppliers[$scenario['supplier']]
                        );

                        continue; // Keep any progress made through the UI on subsequent runs.
                    }
                    $this->clock = $today->subDays($scenario['days']);
                    $this->seedScenario($number, $scenario, $users, $suppliers[$scenario['supplier']]);
                    $created++;
                }

                Carbon::setTestNow($today);
                CarbonImmutable::setTestNow($today);
                $requests = PermohonanPengadaan::query()
                    ->where('nomor_tor_kas_bon_permintaan', 'like', self::TOR_PREFIX.'%')->get();
                foreach ($requests->groupBy(fn ($request) => $request->unit_pemohon.'|'.$request->tgl_pengajuan->year) as $rows) {
                    $request = $rows->first();
                    $budget = AnggaranUnit::query()->firstOrCreate([
                        'nama_unit' => $request->unit_pemohon,
                        'tahun_anggaran' => $request->tgl_pengajuan->year,
                    ], [
                        'total_anggaran' => 1_500_000_000, 'total_permohonan' => 0,
                        'total_disetujui' => 0, 'realisasi_pembelian' => 0,
                    ]);
                    app(AnggaranUnitMetricsService::class)->sync($budget);
                }
            });
        } catch (Throwable $exception) {
            // A database rollback must not leave documents from this run behind.
            foreach ($this->storedFiles as $disk => $paths) {
                Storage::disk($disk)->delete(array_keys($paths));
            }
            throw $exception;
        } finally {
            foreach ($this->temporaryFiles as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            Carbon::setTestNow($previousNow);
            CarbonImmutable::setTestNow($previousImmutableNow);
            if ($previousUser !== null) {
                $guard->setUser($previousUser);
            } else {
                $guard->forgetUser();
            }
        }

        $this->command?->info("Procurement flow: {$created} dibuat, ".(20 - $created).' sudah ada (dipertahankan).');
    }

    private function actors(): array
    {
        $definitions = [
            'logistik' => ['logistik@sip.ukdw.ac.id', Role::UNIT_LOGISTIK_INVENTARIS],
            'kepala' => ['kepalabiro2@sip.ukdw.ac.id', Role::KEPALA_BIRO_2],
            'wr2' => ['wr2@sip.ukdw.ac.id', Role::WAKIL_REKTOR_2],
            'kasir' => ['kasir@sip.ukdw.ac.id', Role::UNIT_KASIR],
            'krt' => ['krt@sip.ukdw.ac.id', Role::UNIT_KRT],
        ];
        foreach (UnitPemohonAccountSeeder::ACCOUNTS as $key => [$email]) {
            $definitions[$key] = [$email, Role::UNIT_PEMOHON];
        }

        $users = [];
        foreach ($definitions as $key => [$email, $role]) {
            $user = User::query()->with('role')->where('email', $email)->first();
            if ($user === null || $user->role?->code() !== $role
                || ($role === Role::UNIT_PEMOHON && blank($user->unit_pemohon))) {
                throw new RuntimeException("Akun {$email} dengan role/unit yang sesuai diperlukan. Jalankan AuthenticationDemoSeeder untuk database baru.");
            }
            $users[$key] = $user;
        }

        return $users;
    }

    private function suppliers(): array
    {
        $definitions = [
            'ti' => ['Supplier Demo Flow Teknologi', 'Jl. Cik Di Tiro 12, Yogyakarta', '0274-550101', 'Peralatan komputer dan jaringan'],
            'perabot' => ['Supplier Demo Flow Perabot', 'Jl. Gejayan 24, Yogyakarta', '0274-550102', 'Meja, kursi, dan rak'],
            'atk' => ['Supplier Demo Flow ATK', 'Jl. Gondokusuman 8, Yogyakarta', '0274-550103', 'Alat tulis kantor'],
        ];
        $suppliers = [];
        foreach ($definitions as $key => [$name, $address, $phone, $category]) {
            $suppliers[$key] = Supplier::query()->firstOrCreate(['supplier_name' => $name], [
                'alamat' => $address, 'no_telp' => $phone, 'jenis_barang' => $category,
            ]);
        }

        return $suppliers;
    }

    /** Stage is the last action performed, never an injected status. */
    private function scenarios(): array
    {
        return [
            ['actor' => 'fti', 'stage' => 'logistik', 'days' => 1, 'reason' => 'Barang baru', 'supplier' => 'ti', 'items' => [['Monitor IPS 24 inci', 4, 2_500_000], ['Keyboard USB', 4, 250_000]]],
            ['actor' => 'bisnis', 'stage' => 'logistik', 'days' => 2, 'reason' => 'Penambahan kebutuhan', 'supplier' => 'ti', 'items' => [['Komputer laboratorium bisnis', 10, 12_000_000], ['UPS 1200 VA', 10, 1_500_000]]],
            ['actor' => 'baa', 'stage' => 'krt', 'days' => 1, 'reason' => 'Penggantian barang rusak', 'supplier' => 'ti', 'items' => [['Proyektor rapat BAA', 1, 8_000_000], ['Kabel HDMI', 2, 150_000]]],
            ['actor' => 'perpustakaan', 'stage' => 'krt_recheck', 'days' => 3, 'reason' => 'Penggantian barang rusak', 'supplier' => 'perabot', 'items' => [['Rak buku baja', 3, 3_000_000], ['Meja baca', 2, 2_000_000]]],
            ['actor' => 'kemahasiswaan', 'stage' => 'kepala', 'days' => 2, 'reason' => 'Kebutuhan kegiatan', 'supplier' => 'atk', 'items' => [['Kertas A4 80 gsm', 40, 60_000], ['Paket alat tulis kegiatan', 20, 100_000]]],
            ['actor' => 'fti', 'stage' => 'kepala', 'days' => 3, 'reason' => 'Barang baru', 'supplier' => 'ti', 'items' => [['Server praktikum', 2, 60_000_000], ['Switch jaringan 24 port', 2, 5_000_000]]],
            ['actor' => 'bisnis', 'stage' => 'wr2', 'days' => 4, 'reason' => 'Penambahan kebutuhan', 'supplier' => 'ti', 'items' => [['Laptop dosen bisnis', 10, 15_000_000], ['Docking station', 10, 1_000_000]]],
            ['actor' => 'perpustakaan', 'stage' => 'revisi_logistik', 'days' => 2, 'reason' => 'Penambahan kebutuhan', 'supplier' => 'perabot', 'items' => [['Kursi baca ergonomis', 12, 850_000], ['Meja katalog', 2, 2_000_000]]],
            ['actor' => 'baa', 'stage' => 'revisi_wr2', 'days' => 5, 'reason' => 'Barang baru', 'supplier' => 'ti', 'items' => [['Scanner arsip produksi', 2, 55_000_000], ['Komputer operator arsip', 2, 10_000_000]]],
            ['actor' => 'kemahasiswaan', 'stage' => 'ditolak_kepala', 'days' => 5, 'reason' => 'Kebutuhan kegiatan', 'supplier' => 'perabot', 'items' => [['Meja sekretariat kegiatan', 10, 3_000_000], ['Kursi sekretariat', 20, 750_000]]],
            ['actor' => 'bisnis', 'stage' => 'ditolak_wr2', 'days' => 6, 'reason' => 'Barang baru', 'supplier' => 'ti', 'items' => [['Panel interaktif kelas', 3, 40_000_000], ['Komputer presentasi', 3, 8_000_000]]],
            ['actor' => 'perpustakaan', 'stage' => 'approved', 'days' => 5, 'reason' => 'Penambahan kebutuhan', 'supplier' => 'perabot', 'items' => [['Rak koleksi referensi', 10, 8_000_000], ['Meja layanan koleksi', 4, 5_000_000]]],
            ['actor' => 'fti', 'stage' => 'approved', 'days' => 6, 'reason' => 'Barang baru', 'supplier' => 'ti', 'items' => [['Workstation multimedia', 5, 24_000_000], ['Monitor desain 27 inci', 5, 4_000_000]]],
            ['actor' => 'baa', 'stage' => 'po', 'days' => 6, 'reason' => 'Penambahan kebutuhan', 'supplier' => 'atk', 'items' => [['Kertas arsip A4', 100, 60_000], ['Paket map arsip', 30, 150_000]]],
            ['actor' => 'kemahasiswaan', 'stage' => 'unpaid', 'days' => 7, 'reason' => 'Kebutuhan kegiatan', 'supplier' => 'ti', 'items' => [['Proyektor kegiatan', 2, 8_000_000], ['Speaker aktif kegiatan', 2, 3_000_000]]],
            ['actor' => 'perpustakaan', 'stage' => 'partial', 'days' => 8, 'reason' => 'Penambahan kebutuhan', 'supplier' => 'perabot', 'items' => [['Rak buku koleksi umum', 8, 4_000_000], ['Meja baca bersama', 4, 2_000_000]]],
            ['actor' => 'bisnis', 'stage' => 'ready', 'days' => 9, 'reason' => 'Barang baru', 'supplier' => 'ti', 'items' => [['Komputer analisis data', 10, 11_000_000], ['Monitor laboratorium', 10, 2_500_000]]],
            ['actor' => 'fti', 'stage' => 'shipping', 'days' => 10, 'reason' => 'Penambahan kebutuhan', 'supplier' => 'ti', 'items' => [['Access point kampus', 6, 3_000_000], ['Switch PoE', 2, 6_000_000]]],
            ['actor' => 'baa', 'stage' => 'received', 'days' => 11, 'reason' => 'Barang baru', 'supplier' => 'ti', 'items' => [['Printer administrasi', 2, 4_000_000], ['Scanner dokumen A4', 2, 3_000_000]]],
            ['actor' => 'perpustakaan', 'stage' => 'received', 'days' => 12, 'reason' => 'Penggantian barang rusak', 'supplier' => 'ti', 'items' => [['Komputer katalog pengganti', 3, 8_000_000], ['Monitor katalog pengganti', 3, 2_000_000]]],
        ];
    }

    private function seedScenario(int $number, array $scenario, array $users, Supplier $supplier): void
    {
        $requester = $users[$scenario['actor']];
        $this->actAs($requester);
        $details = $this->details($scenario['items'], $supplier);
        $reference = self::reference($number);
        $request = app(ProcurementRequestService::class)->create([
            'alasan' => $scenario['reason'],
            'nomor_tor_kas_bon_permintaan' => $reference,
            'tanggal_tor_kas_bon_permintaan' => $this->clock->toDateString(),
            'kode_budget_coa' => 'COA-'.($scenario['supplier'] === 'atk' ? '521' : '532').'-'.sprintf('%03d', $number),
            'nama_kegiatan' => 'Pengadaan '.$scenario['items'][0][0].' - '.$requester->unit_pemohon,
            'tanggal_dibutuhkan' => $this->clock->addDays([2, 4, 10][$number % 3])->toDateString(),
            'tujuan_pengiriman' => 'Ruang layanan '.$requester->unit_pemohon.', Kampus UKDW Yogyakarta',
            'catatan' => 'Data demonstrasi alur pengadaan '.$reference.'. Barang digunakan untuk layanan dan kegiatan unit.',
            'detail_barang' => $details,
            'lampiran_file' => $this->pdfUpload('tor.pdf', [
                'TOR PERMINTAAN PENGADAAN - DATA DEMONSTRASI', $reference,
                'Unit: '.$requester->unit_pemohon, 'Tanggal: '.$this->clock->toDateString(),
                'Alasan: '.$scenario['reason'],
                ...array_map(fn ($item) => $item['jumlah'].' '.$item['satuan'].' '.$item['nama_barang'].' @ Rp '.$item['harga_satuan'], $details),
                'Estimasi: Rp '.array_sum(array_map(fn ($item) => $item['jumlah'] * $item['harga_satuan'], $details)),
                'Lampiran demonstrasi untuk pengujian alur, bukan transaksi nyata.',
            ]),
        ]);
        $this->remember('public', $request->lampiran_file, $request->surat_permintaan_pembelian_file);
        $this->remember('local', $request->tanda_tangan_pemohon_file);
        $stage = $scenario['stage'];

        if ($request->requiresKrtDamageVerification()) {
            $this->advance($requester);
            $report = app(DamageReportService::class)->create([
                'permohonan_id' => $request->permohonan_id,
                'unit_pelapor' => $requester->unit_pemohon,
                'nama_barang' => $scenario['items'][0][0],
                'lokasi' => 'Ruang layanan '.$requester->unit_pemohon,
                'deskripsi' => 'Perangkat lama tidak dapat digunakan dengan normal. Mohon pemeriksaan KRT sebelum pengadaan pengganti.',
                'tgl_lapor' => $this->clock->toDateString(), 'urgensi' => 'normal',
                'foto_file' => $this->photoUpload(),
            ]);
            $this->remember('public', $report->foto_file);
            if ($stage === 'krt') {
                return;
            }
            $this->advance($users['krt']);
            app(DamageReportService::class)->verify($report, [
                'hasil' => $stage === 'krt_recheck' ? 'perlu_pengecekan_ulang' : 'rusak',
                'catatan' => $stage === 'krt_recheck'
                    ? 'Perlu pemeriksaan sambungan dan komponen di lokasi sebelum menentukan penggantian.'
                    : 'Komponen utama rusak dan tidak ekonomis diperbaiki. Penggantian direkomendasikan.',
                'verifikasi_tgl' => $this->clock->toDateString(),
            ]);
            if ($stage === 'krt_recheck') {
                return;
            }
        }
        if ($stage === 'logistik') {
            return;
        }
        $request = $this->decide($request, $users['logistik'], $stage === 'revisi_logistik' ? 'revisi' : 'disetujui',
            $stage === 'revisi_logistik' ? 'Lengkapi ukuran dan bahan perabot serta pembanding harga supplier.' : 'Kelengkapan dokumen, spesifikasi, dan kebutuhan unit telah diverifikasi.');
        if (in_array($stage, ['kepala', 'revisi_logistik'], true)) {
            return;
        }
        $request = $this->decide($request, $users['kepala'], $stage === 'ditolak_kepala' ? 'ditolak' : 'disetujui',
            $stage === 'ditolak_kepala' ? 'Kebutuhan dapat dipenuhi dari inventaris yang masih tersedia.' : 'Kebutuhan dan alokasi anggaran telah ditinjau dan disetujui.');
        if (in_array($stage, ['wr2', 'ditolak_kepala'], true)) {
            return;
        }
        if ($request->requiresWr2Approval()) {
            $decision = match ($stage) {
                'revisi_wr2' => 'revisi', 'ditolak_wr2' => 'ditolak', default => 'disetujui'
            };
            $request = $this->decide($request, $users['wr2'], $decision, match ($decision) {
                'revisi' => 'Lampirkan analisis manfaat dan perbandingan biaya untuk anggaran di atas Rp100 juta.',
                'ditolak' => 'Pengadaan belum menjadi prioritas dalam alokasi anggaran tahun berjalan.',
                default => 'Pengadaan bernilai di atas Rp100 juta disetujui berdasarkan manfaat dan anggaran.',
            });
        }
        if (in_array($stage, ['approved', 'revisi_wr2', 'ditolak_wr2'], true)) {
            return;
        }

        $this->advance($users['logistik']);
        $purchaseService = app(PurchaseMonitoringService::class);
        $purchase = $purchaseService->create([
            'permohonan_id' => $request->permohonan_id, 'supplier_id' => $supplier->supplier_id,
            'tgl_pesan' => $this->clock->toDateString(), 'pembelian_status' => 'dipesan',
        ]);
        if ($stage === 'po') {
            return;
        }
        $this->advance($users['logistik']);
        $purchase = $purchaseService->update($purchase, [
            'supplier_id' => $supplier->supplier_id, 'tgl_pesan' => $purchase->tgl_pesan->toDateString(),
            'pembelian_status' => 'diproses',
        ]);
        $this->advance($users['logistik']);
        $invoiceService = app(InvoicePaymentMonitoringService::class);
        $invoiceNumber = 'INV/DEMO-FLOW/'.sprintf('%03d', $number);
        $invoice = $invoiceService->createInvoice([
            'pembelian_id' => $purchase->pembelian_id, 'invoice_nomor' => $invoiceNumber,
            'tgl' => $this->clock->toDateString(), 'tgl_jatuh_tempo' => $this->clock->addDays(14)->toDateString(),
            'total' => $request->estimasi_anggaran,
            'invoice_file' => $this->pdfUpload('invoice.pdf', [
                'INVOICE SUPPLIER - DATA DEMONSTRASI', $invoiceNumber,
                'Supplier: '.$supplier->supplier_name, 'TOR: '.$reference,
                'PO ID: '.$purchase->pembelian_id, 'Tanggal: '.$this->clock->toDateString(),
                ...array_map(fn ($item) => $item['jumlah'].' '.$item['satuan'].' '.$item['nama_barang'].' @ Rp '.$item['harga_satuan'], $details),
                'Total tagihan: Rp '.$request->estimasi_anggaran,
                'Jatuh tempo: '.$this->clock->addDays(14)->toDateString(),
            ]),
        ]);
        $this->remember('public', $invoice->invoice_file);

        $total = (int) $invoice->total;
        $payments = match ($stage) {
            'unpaid' => [['dp', intdiv($total * 30, 100), 'menunggu']],
            'partial' => [['dp', intdiv($total * 30, 100), 'berhasil'], ['pelunasan', $total - intdiv($total * 30, 100), 'diproses']],
            'ready', 'received' => [['dp', intdiv($total * 30, 100), 'berhasil'], ['pelunasan', $total - intdiv($total * 30, 100), 'berhasil']],
            default => [['pelunasan', $total, 'berhasil']],
        };
        foreach ($payments as [$type, $amount, $status]) {
            $this->advance($users['kasir']);
            $payment = $invoiceService->createPayment([
                'invoice_id' => $invoice->invoice_id, 'pembayaran_jenis' => $type,
                // Detail rekening tujuan wajib sejak fitur bank pembayaran (BCA = 10 digit).
                'nama_bank' => 'BCA',
                'no_rekening' => sprintf('80%08d', (int) $invoice->invoice_id),
                'pembayaran_jumlah' => $amount, 'pembayaran_tgl' => $this->clock->toDateString(),
                'pembayaran_status' => $status,
                'pembayaran_file' => $this->pdfUpload('pembayaran.pdf', [
                    'DOKUMEN PEMBAYARAN - DATA DEMONSTRASI', 'Invoice: '.$invoiceNumber,
                    'Supplier: '.$supplier->supplier_name, 'Jenis: '.$type, 'Nominal: Rp '.$amount,
                    'Tanggal: '.$this->clock->toDateString(), 'Status: '.$status,
                    $status === 'berhasil' ? 'Bukti simulasi pembayaran berhasil.' : 'Instruksi pembayaran; transaksi belum berhasil.',
                ]),
            ]);
            $this->remember('public', $payment->pembayaran_file);
        }
        if (in_array($stage, ['unpaid', 'partial'], true)) {
            return;
        }
        // Received goods are inspected before completing the PO and distributing them.
        foreach (['barang_diterima', 'selesai'] as $status) {
            $this->advance($users['logistik']);
            $purchase = $purchaseService->update($purchase, [
                'supplier_id' => $supplier->supplier_id, 'tgl_pesan' => $purchase->tgl_pesan->toDateString(),
                'pembelian_status' => $status,
            ]);
        }
        $distribution = DistribusiBarang::query()->where('pembelian_id', $purchase->pembelian_id)->firstOrFail();
        if ($stage === 'ready') {
            return;
        }
        $this->advance($users['logistik']);
        app(DistributionMonitoringService::class)->updateStatus($distribution, 'sedang_dalam_proses_distribusi');
        if ($stage === 'received') {
            $this->advance($requester);
            app(DistributionMonitoringService::class)->confirmReceipt($distribution);
        }
    }

    private function details(array $items, Supplier $supplier): array
    {
        $category = match ($supplier->supplier_name) {
            'Supplier Demo Flow Perabot' => 'perabotan',
            'Supplier Demo Flow ATK' => 'alat_tulis_kantor',
            default => 'peralatan',
        };

        return array_map(fn ($item) => [
            'nama_barang' => $item[0], 'jumlah' => $item[1], 'harga_satuan' => $item[2],
            'kategori_barang' => $category, 'unit_desc' => 'Standar layanan kampus',
            'satuan' => str_contains($item[0], 'Kertas') ? 'Rim' : (str_contains($item[0], 'Paket') ? 'Paket' : 'Unit'),
            'vendor_rekomendasi_user' => $supplier->supplier_name,
            'spesifikasi' => $item[0].'; barang baru, sesuai kebutuhan unit, garansi supplier dan kelengkapan standar.',
            'catatan' => 'Harga perkiraan termasuk biaya pengiriman.',
        ], $items);
    }

    private function ensureSupplierRecommendations(PermohonanPengadaan $request, Supplier $supplier): void
    {
        foreach ($request->detailBarangPengadaan as $detail) {
            if (blank($detail->vendor_rekomendasi_user)) {
                $detail->vendor_rekomendasi_user = $supplier->supplier_name;
                $detail->save();
            }
        }
    }

    private function decide(PermohonanPengadaan $request, User $actor, string $decision, string $note): PermohonanPengadaan
    {
        $this->advance($actor);
        $decided = app(IncomingRequestService::class)->putuskan($request, ['keputusan' => $decision, 'catatan' => $note]);
        foreach ($decided->approvalPengadaan as $approval) {
            $this->remember('local', $approval->tanda_tangan_file);
        }

        return $decided;
    }

    private function advance(User $actor): void
    {
        $this->clock = $this->clock->addHours(3);
        $this->actAs($actor);
    }

    private function actAs(User $actor): void
    {
        auth()->guard()->setUser($actor);
        Carbon::setTestNow($this->clock);
        CarbonImmutable::setTestNow($this->clock);
    }

    private function remember(string $disk, ?string ...$paths): void
    {
        foreach ($paths as $path) {
            if ($path !== null) {
                $this->storedFiles[$disk][$path] = true;
            }
        }
    }

    private function upload(string $filename, string $content, string $mime): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'procurement-flow-');
        if ($path === false) {
            throw new RuntimeException('Gagal membuat dokumen sementara untuk seeder.');
        }
        $this->temporaryFiles[] = $path;
        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException('Gagal menulis dokumen seeder.');
        }

        return new UploadedFile($path, $filename, $mime, null, true);
    }

    /** A real, readable one-page PDF, including xref offsets and document content. */
    private function pdfUpload(string $filename, array $lines): UploadedFile
    {
        $stream = "BT /F1 11 Tf 40 800 Td 17 TL\n";
        foreach ($lines as $index => $line) {
            $escaped = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $line);
            $stream .= ($index > 0 ? 'T* ' : '').'('.$escaped.") Tj\n";
        }
        $stream .= 'ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($stream).">>\nstream\n".$stream."\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf('%010d 00000 n ', $offset)."\n";
        }
        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";

        return $this->upload($filename, $pdf, 'application/pdf');
    }

    private function photoUpload(): UploadedFile
    {
        // A visible sample illustration, explicitly marked as demonstration data.
        $image = imagecreatetruecolor(640, 360);
        $background = imagecolorallocate($image, 240, 245, 242);
        $ink = imagecolorallocate($image, 45, 87, 64);
        $red = imagecolorallocate($image, 173, 73, 61);
        imagefill($image, 0, 0, $background);
        imagerectangle($image, 180, 75, 460, 235, $ink);
        imageline($image, 270, 80, 340, 160, $red);
        imageline($image, 340, 160, 310, 230, $red);
        imagestring($image, 5, 155, 285, 'ILUSTRASI KERUSAKAN - DATA DEMO', $ink);
        ob_start();
        imagepng($image);
        $content = ob_get_clean();
        imagedestroy($image);

        return $this->upload('kerusakan-demo.png', $content, 'image/png');
    }
}
