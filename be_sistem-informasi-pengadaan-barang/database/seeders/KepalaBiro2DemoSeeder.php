<?php

namespace Database\Seeders;

use App\Models\ApprovalPengadaan;
use App\Models\AuditLog;
use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Invoice;
use App\Models\LaporanKerusakan;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Models\VerifikasiKerusakan;
use App\Services\Audit\AuditLogService;
use App\Services\Procurement\PurchaseRequestPdfService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class KepalaBiro2DemoSeeder extends Seeder
{
    private const DEMO_DOMAIN = 'demo.sip-ukdw.test';

    public function run(): void
    {
        DB::transaction(function (): void {
            $today = CarbonImmutable::today();
            $users = $this->seedUsers();
            $requests = $this->seedRequests($today, $users);

            $this->seedDamageReports($today, $users, $requests);
            $this->seedApprovals($today, $requests, $users);
            $this->seedProcurementPipeline($today, $requests);
            $this->seedAuditLogs($today, $users, $requests);
        });
    }

    /**
     * @return array<string, User>
     */
    private function seedUsers(): array
    {
        $roles = [
            'pemohon' => Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']),
            'kepala' => Role::query()->firstOrCreate(['role_name' => 'Kepala Biro 2']),
            'logistik' => Role::query()->firstOrCreate(['role_name' => 'Unit Logistik & Inventaris']),
            'krt' => Role::query()->firstOrCreate(['role_name' => 'Unit KRT']),
            'wr2' => Role::query()->firstOrCreate(['role_name' => 'Wakil Rektor 2']),
        ];

        $definitions = [
            'kepala' => ['Kepala Biro 2 Demo', 'kepalabiro2@sip.ukdw.ac.id', 'kepala', null],
            'logistik' => ['Unit Logistik & Inventaris Demo', 'logistik@sip.ukdw.ac.id', 'logistik', null],
            'wr2' => ['Wakil Rektor 2 Demo', 'wr2@sip.ukdw.ac.id', 'wr2', null],
            'fti' => ['Budi Santoso', 'pemohon.fti@'.self::DEMO_DOMAIN, 'pemohon', 'FTI'],
            'bisnis' => ['Maria Wijaya', 'pemohon.bisnis@'.self::DEMO_DOMAIN, 'pemohon', 'Fakultas Bisnis'],
            'baa' => ['Siti Rahma', 'pemohon.baa@'.self::DEMO_DOMAIN, 'pemohon', 'BAA'],
            'perpustakaan' => ['Andi Pratama', 'pemohon.perpustakaan@'.self::DEMO_DOMAIN, 'pemohon', 'Perpustakaan'],
            'krt' => ['Dewi Lestari', 'pemohon.krt@'.self::DEMO_DOMAIN, 'krt', 'Kerumahtanggaan'],
            'kemahasiswaan' => ['Rina Kurnia', 'pemohon.kemahasiswaan@'.self::DEMO_DOMAIN, 'pemohon', 'Bagian Kemahasiswaan'],
        ];

        return collect($definitions)
            ->mapWithKeys(function (array $definition, string $key) use ($roles): array {
                [$name, $email, $roleKey, $unit] = $definition;

                $user = User::query()->updateOrCreate(
                    ['email' => $email],
                    [
                        'role_id' => $roles[$roleKey]->role_id,
                        'unit_pemohon' => $unit,
                        'password' => 'password',
                    ]
                );

                return [$key => $user];
            })
            ->all();
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, PermohonanPengadaan>  $requests
     */
    private function seedDamageReports(CarbonImmutable $today, array $users, array $requests): void
    {
        $definitions = [
            [
                'key' => 'ac_krt',
                'user' => 'krt',
                'unit' => 'Kerumahtanggaan',
                'item' => 'AC Daikin Split 2 PK (Unit B-204)',
                'location' => 'Ruang B-204',
                'description' => 'Kompresor mati dan unit tidak menghasilkan udara dingin. Teknisi menyatakan unit tidak ekonomis untuk diperbaiki.',
                'days_ago' => 10,
                'urgency' => 'mendesak',
                'status' => 'terverifikasi_rusak',
                'request' => 'ac_krt',
                'verification' => ['result' => 'rusak', 'note' => 'Kompresor terbakar dan biaya perbaikan melebihi nilai manfaat unit. Direkomendasikan penggantian.', 'days_ago' => 8],
            ],
            [
                'key' => 'proyektor_baa',
                'user' => 'baa',
                'unit' => 'BAA',
                'item' => 'Proyektor BenQ W1700',
                'location' => 'Ruang Rapat BAA',
                'description' => 'Lampu proyektor padam dan perangkat tidak menampilkan gambar meskipun sumber listrik normal.',
                'days_ago' => 1,
                'urgency' => 'mendesak',
                'status' => 'menunggu_verifikasi',
                'request' => null,
                'verification' => null,
            ],
            [
                'key' => 'monitor_fti',
                'user' => 'fti',
                'unit' => 'FTI',
                'item' => 'Monitor Dell P2422H',
                'location' => 'Laboratorium Komputer FTI',
                'description' => 'Layar menampilkan garis horizontal dan berkedip setelah perangkat digunakan lebih dari satu jam.',
                'days_ago' => 2,
                'urgency' => 'normal',
                'status' => 'menunggu_verifikasi',
                'request' => null,
                'verification' => null,
            ],
            [
                'key' => 'rak_perpustakaan',
                'user' => 'perpustakaan',
                'unit' => 'Perpustakaan',
                'item' => 'Rak Buku Besi Lima Tingkat',
                'location' => 'Gedung Agape Lantai 3',
                'description' => 'Papan ambalan melengkung dan salah satu penyangga lepas saat rak menahan koleksi buku.',
                'days_ago' => 4,
                'urgency' => 'normal',
                'status' => 'perlu_pengecekan_ulang',
                'request' => null,
                'verification' => ['result' => 'perlu_pengecekan_ulang', 'note' => 'Kondisi penyangga perlu diperiksa kembali setelah rak dikosongkan.', 'days_ago' => 2],
            ],
            [
                'key' => 'kursi_bisnis',
                'user' => 'bisnis',
                'unit' => 'Fakultas Bisnis',
                'item' => 'Kursi Ergonomis Ruang Dosen',
                'location' => 'Gedung Didaktos Lantai 2',
                'description' => 'Sandaran kursi terasa longgar dan roda belakang tidak berputar dengan baik.',
                'days_ago' => 6,
                'urgency' => 'rendah',
                'status' => 'tidak_rusak',
                'request' => null,
                'verification' => ['result' => 'tidak_rusak', 'note' => 'Baut penyangga dikencangkan dan roda dibersihkan. Kursi masih layak digunakan.', 'days_ago' => 4],
            ],
            [
                'key' => 'printer_kemahasiswaan',
                'user' => 'kemahasiswaan',
                'unit' => 'Bagian Kemahasiswaan',
                'item' => 'Printer Epson L3210',
                'location' => 'Ruang Administrasi Kemahasiswaan',
                'description' => 'Printer menyala tetapi hasil cetak bergaris dan tinta tidak keluar merata.',
                'days_ago' => 9,
                'urgency' => 'normal',
                'status' => 'terverifikasi_rusak',
                'request' => null,
                'verification' => ['result' => 'rusak', 'note' => 'Print head rusak dan tidak dapat dipulihkan melalui perawatan standar. Dapat diajukan sebagai pengadaan pengganti.', 'days_ago' => 7],
            ],
            [
                'key' => 'scanner_baa',
                'user' => 'baa',
                'unit' => 'BAA',
                'item' => 'Scanner Dokumen Fujitsu',
                'location' => 'Ruang Arsip BAA',
                'description' => 'Scanner sempat mengalami error saat menarik kertas dan sudah diperiksa oleh teknisi.',
                'days_ago' => 14,
                'urgency' => 'rendah',
                'status' => 'tidak_rusak',
                'request' => null,
                'verification' => ['result' => 'tidak_rusak', 'note' => 'Roller dibersihkan dan sensor dikalibrasi. Perangkat kembali beroperasi normal.', 'days_ago' => 12],
            ],
        ];

        foreach ($definitions as $definition) {
            $photoPath = 'demo/damage-'.$definition['key'].'.png';
            $report = LaporanKerusakan::query()->updateOrCreate(
                ['nama_barang' => $definition['item'], 'user_id' => $users[$definition['user']]->user_id],
                [
                    'permohonan_id' => $definition['request']
                        ? $requests[$definition['request']]->permohonan_id
                        : null,
                    'unit_pelapor' => $definition['unit'],
                    'lokasi' => $definition['location'],
                    'deskripsi' => $definition['description'],
                    'tgl_lapor' => $today->subDays($definition['days_ago'])->toDateString(),
                    'urgensi' => $definition['urgency'],
                    'foto_file' => $this->seedDamagePhoto($photoPath),
                    'laporan_status' => $definition['status'],
                    'diteruskan_ke_krt_at' => $today->subDays($definition['days_ago'])->setTime(9, 0),
                ]
            );

            if ($definition['verification'] !== null) {
                VerifikasiKerusakan::query()->updateOrCreate(
                    [
                        'laporan_id' => $report->laporan_id,
                        'hasil' => $definition['verification']['result'],
                        'verifikasi_tgl' => $today->subDays($definition['verification']['days_ago'])->toDateString(),
                    ],
                    [
                        'user_id' => $users['krt']->user_id,
                        'catatan' => $definition['verification']['note'],
                    ]
                );
            }
        }
    }

    private function seedDamagePhoto(string $path): string
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
            true
        );

        Storage::disk('public')->put($path, $png === false ? '' : $png);

        return $path;
    }

    /**
     * @param  array<string, User>  $users
     * @return array<string, PermohonanPengadaan>
     */
    private function seedRequests(CarbonImmutable $today, array $users): array
    {
        $definitions = [
            'server_bisnis' => [
                'user' => 'bisnis',
                'unit' => 'Fakultas Bisnis',
                'days_ago' => 0,
                'reason' => 'Upgrade infrastruktur laboratorium bisnis digital untuk semester baru.',
                'budget' => 145000000,
                'priority' => 'tinggi',
                'status' => 'menunggu_verifikasi_biro_2',
                'item' => 'Server Dell PowerEdge R750',
                'quantity' => 1,
                'specification' => 'Intel Xeon Silver, RAM 128 GB, penyimpanan RAID SSD, garansi 3 tahun.',
            ],
            'proyektor_fti' => [
                'user' => 'fti',
                'unit' => 'FTI',
                'days_ago' => 1,
                'reason' => 'Penggantian proyektor rusak untuk mendukung pembelajaran hybrid.',
                'budget' => 35600000,
                'priority' => 'tinggi',
                'status' => 'menunggu_verifikasi_biro_2',
                'item' => 'Proyektor Epson EB-1485Fi',
                'quantity' => 1,
                'specification' => 'Interactive laser projector, resolusi Full HD, minimal 5.000 lumens.',
            ],
            'switch_fti' => [
                'user' => 'fti',
                'unit' => 'FTI',
                'days_ago' => 3,
                'reason' => 'Ekspansi jaringan laboratorium komputer gedung C lantai 2.',
                'budget' => 72500000,
                'priority' => 'tinggi',
                'status' => 'menunggu_verifikasi_biro_2',
                'item' => 'Switch Cisco Catalyst 9300',
                'quantity' => 3,
                'specification' => '24 port managed switch, dukungan stacking dan garansi resmi.',
            ],
            'lisensi_baa' => [
                'user' => 'baa',
                'unit' => 'BAA',
                'days_ago' => 3,
                'reason' => 'Pembaruan lisensi tahunan untuk mendukung operasional akademik.',
                'budget' => 126000000,
                'priority' => 'sedang',
                'status' => 'menunggu_approval_kepala_biro_2',
                'item' => 'Lisensi Microsoft 365 E3',
                'quantity' => 150,
                'specification' => 'Lisensi pendidikan Microsoft 365 E3 untuk 150 akun selama satu tahun.',
            ],
            'rfid_perpustakaan' => [
                'user' => 'perpustakaan',
                'unit' => 'Perpustakaan',
                'days_ago' => 6,
                'reason' => 'Modernisasi pencatatan dan peminjaman koleksi perpustakaan.',
                'budget' => 215000000,
                'priority' => 'rendah',
                'status' => 'menunggu_approval_wr2',
                'item' => 'Sistem RFID Perpustakaan',
                'quantity' => 1,
                'specification' => 'Paket RFID reader, security gate, workstation, dan 25.000 tag buku.',
            ],
            'ac_krt' => [
                'user' => 'krt',
                'unit' => 'Kerumahtanggaan',
                'days_ago' => 2,
                'reason' => 'Penggantian AC ruang rapat yang memerlukan revisi spesifikasi kapasitas.',
                'budget' => 68000000,
                'priority' => 'sedang',
                'status' => 'revisi_unit_pemohon',
                'item' => 'AC Daikin Split 2 PK Inverter',
                'quantity' => 8,
                'specification' => 'Kapasitas 2 PK, teknologi inverter, refrigerant ramah lingkungan.',
            ],
            'printer_kemahasiswaan' => [
                'user' => 'kemahasiswaan',
                'unit' => 'Bagian Kemahasiswaan',
                'days_ago' => 4,
                'reason' => 'Penambahan fasilitas cetak untuk administrasi kegiatan mahasiswa.',
                'budget' => 12500000,
                'priority' => 'rendah',
                'status' => 'diproses_pembelian',
                'item' => 'Printer Epson L3210',
                'quantity' => 3,
                'specification' => 'Printer ink tank multifungsi dengan koneksi USB dan garansi resmi.',
            ],
            'rak_perpustakaan' => [
                'user' => 'perpustakaan',
                'unit' => 'Perpustakaan',
                'days_ago' => 8,
                'reason' => 'Penambahan rak untuk koleksi buku donasi yang telah diterima.',
                'budget' => 22500000,
                'priority' => 'rendah',
                'status' => 'selesai',
                'item' => 'Rak Arsip Baja',
                'quantity' => 10,
                'specification' => 'Rak baja antikarat lima tingkat dengan kapasitas minimal 100 kg.',
            ],
            'tablet_bisnis' => [
                'user' => 'bisnis',
                'unit' => 'Fakultas Bisnis',
                'days_ago' => 5,
                'reason' => 'Pengadaan tablet ditolak karena dokumen kebutuhan belum memadai.',
                'budget' => 48000000,
                'priority' => 'sedang',
                'status' => 'ditolak',
                'item' => 'Tablet Presentasi',
                'quantity' => 6,
                'specification' => 'Layar minimal 10 inci, RAM 8 GB, penyimpanan 256 GB.',
            ],
            'laptop_baa' => [
                'user' => 'baa',
                'unit' => 'BAA',
                'days_ago' => 7,
                'reason' => 'Pengadaan laptop layanan akademik untuk petugas BAA.',
                'budget' => 42500000,
                'priority' => 'sedang',
                'status' => 'diproses_pembelian',
                'item' => 'Laptop Lenovo ThinkPad E14',
                'quantity' => 6,
                'specification' => 'Intel Core i5, RAM 16 GB, SSD 512 GB, dan garansi resmi tiga tahun.',
            ],
            'meja_krt' => [
                'user' => 'krt',
                'unit' => 'Kerumahtanggaan',
                'days_ago' => 2,
                'reason' => 'Pengadaan meja rapat modular untuk ruang koordinasi Biro 2.',
                'budget' => 18000000,
                'priority' => 'rendah',
                'status' => 'disetujui',
                'item' => 'Meja Rapat Modular',
                'quantity' => 6,
                'specification' => 'Meja modular berbahan kayu lapis dengan rangka baja dan konfigurasi rapat.',
            ],
            'kursi_fti' => [
                'user' => 'fti',
                'unit' => 'FTI',
                'days_ago' => 12,
                'reason' => 'Pengadaan kursi ergonomis untuk laboratorium komputer FTI.',
                'budget' => 30000000,
                'priority' => 'rendah',
                'status' => 'selesai',
                'item' => 'Kursi Ergonomis Laboratorium',
                'quantity' => 20,
                'specification' => 'Sandaran mesh, pengaturan tinggi, dan kaki berbahan logam dengan roda.',
            ],
        ];

        return collect($definitions)
            ->mapWithKeys(function (array $definition, string $key) use ($today, $users): array {
                $request = PermohonanPengadaan::query()->updateOrCreate(
                    ['alasan' => $definition['reason']],
                    [
                        'user_id' => $users[$definition['user']]->user_id,
                        'nama_pengaju' => Role::labelForUnit($definition['unit'])
                            ?? $users[$definition['user']]->role?->role_name
                            ?? 'Unit Pemohon',
                        'unit_pemohon' => $definition['unit'],
                        'tgl_pengajuan' => $today->subDays($definition['days_ago'])->toDateString(),
                        'nomor_tor_kas_bon_permintaan' => 'TOR/DEMO/'.strtoupper($definition['unit']).'/'.$definition['days_ago'],
                        'tanggal_tor_kas_bon_permintaan' => $today->subDays($definition['days_ago'] + 7)->toDateString(),
                        'kode_budget_coa' => 'COA-DEMO-'.$definition['days_ago'],
                        'nama_kegiatan' => 'Pengadaan '.$definition['item'],
                        'tanggal_dibutuhkan' => $today->addDays($definition['priority'] === 'tinggi' ? 7 : 14)->toDateString(),
                        'tujuan_pengiriman' => 'Unit '.$definition['unit'],
                        'estimasi_anggaran' => $definition['budget'],
                        'prioritas' => $definition['priority'],
                        'permohonan_status' => $definition['status'],
                    ]
                );

                DetailBarangPengadaan::query()->updateOrCreate(
                    [
                        'permohonan_id' => $request->permohonan_id,
                        'nama_barang' => $definition['item'],
                    ],
                    [
                        'detail_jumlah' => $definition['quantity'],
                        'unit_desc' => strtok($definition['item'], ' ') ?: 'Unit',
                        'vendor_rekomendasi_user' => 'Vendor Demo '.$definition['unit'],
                        'satuan' => 'Unit',
                        'harga_satuan' => intdiv($definition['budget'], max(1, $definition['quantity'])),
                        'spesifikasi' => $definition['specification'],
                    ]
                );

                $request->load(['user', 'detailBarangPengadaan']);
                $pdfPath = app(PurchaseRequestPdfService::class)->store($request);
                $request->forceFill([
                    'surat_permintaan_pembelian_file' => $pdfPath,
                ])->save();

                return [$key => $request];
            })
            ->all();
    }

    /**
     * @param  array<string, PermohonanPengadaan>  $requests
     * @param  array<string, User>  $users
     */
    private function seedApprovals(CarbonImmutable $today, array $requests, array $users): void
    {
        ApprovalPengadaan::query()
            ->whereIn(
                'permohonan_id',
                collect($requests)->pluck('permohonan_id')->all()
            )
            ->delete();

        $definitions = [
            ['lisensi_baa', ApprovalPengadaan::LEVEL_VERIFIKASI_BIRO_2, 'disetujui', false, 'Dokumen kebutuhan telah diverifikasi dan diteruskan ke Kepala Biro 2.', 'logistik', 2],
            ['rfid_perpustakaan', 1, 'disetujui', true, 'Nilai strategis memerlukan approval WR2.', 'kepala', 2],
            ['printer_kemahasiswaan', 1, 'disetujui', false, 'Disetujui untuk dilanjutkan ke pembelian.', 'kepala', 3],
            ['rak_perpustakaan', 1, 'disetujui', false, 'Kebutuhan dan spesifikasi telah sesuai.', 'kepala', 7],
            ['tablet_bisnis', 1, 'ditolak', false, 'Dokumen justifikasi kebutuhan belum memadai.', 'kepala', 4],
            ['ac_krt', 1, 'revisi', false, 'Sesuaikan kapasitas AC dengan ukuran ruangan.', 'kepala', 1],
            ['laptop_baa', 1, 'disetujui', false, 'Spesifikasi dan kebutuhan layanan akademik telah sesuai.', 'kepala', 5],
            ['meja_krt', 1, 'disetujui', false, 'Permohonan dapat dilanjutkan ke pemilihan supplier.', 'kepala', 1],
            ['kursi_fti', 1, 'disetujui', false, 'Pengadaan telah selesai dilaksanakan.', 'kepala', 10],
        ];

        foreach ($definitions as [$requestKey, $level, $status, $requiresWr2, $note, $userKey, $daysAgo]) {
            ApprovalPengadaan::query()->updateOrCreate(
                [
                    'permohonan_id' => $requests[$requestKey]->permohonan_id,
                    'approval_level' => $level,
                ],
                [
                    'user_id' => $users[$userKey]->user_id,
                    'approval_status' => $status,
                    'catatan' => $note,
                    'perlu_approval_wr2' => $requiresWr2,
                    'diputuskan_pada' => $today->subDays($daysAgo)->setTime(10, 0),
                ]
            );
        }

        ApprovalPengadaan::query()->updateOrCreate(
            [
                'permohonan_id' => $requests['rak_perpustakaan']->permohonan_id,
                'approval_level' => ApprovalPengadaan::LEVEL_WAKIL_REKTOR_2,
            ],
            [
                'user_id' => $users['wr2']->user_id,
                'approval_status' => 'disetujui',
                'catatan' => 'Disetujui untuk direalisasikan.',
                'perlu_approval_wr2' => false,
                'diputuskan_pada' => $today->subDays(6)->setTime(9, 0),
            ]
        );
    }

    /**
     * @param  array<string, PermohonanPengadaan>  $requests
     */
    private function seedProcurementPipeline(CarbonImmutable $today, array $requests): void
    {
        $supplier = Supplier::query()->updateOrCreate(
            ['supplier_name' => 'PT Teknologi Nusantara Demo'],
            [
                'alamat' => 'Jl. Kaliurang Km 5, Yogyakarta',
                'no_telp' => '0274-555123',
                'jenis_barang' => 'Peralatan TI',
            ]
        );

        $supplierPerabotan = Supplier::query()->updateOrCreate(
            ['supplier_name' => 'CV Sarana Kampus Demo'],
            [
                'alamat' => 'Jl. Magelang Km 7, Sleman',
                'no_telp' => '0274-555456',
                'jenis_barang' => 'Perabotan',
            ]
        );

        $supplierKomputasi = Supplier::query()->updateOrCreate(
            ['supplier_name' => 'PT Solusi Komputasi Demo'],
            [
                'alamat' => 'Jl. Affandi No. 21, Yogyakarta',
                'no_telp' => '0274-555789',
                'jenis_barang' => 'Peralatan TI',
            ]
        );

        $activePurchase = Pembelian::query()->updateOrCreate(
            ['permohonan_id' => $requests['printer_kemahasiswaan']->permohonan_id],
            [
                'supplier_id' => $supplier->supplier_id,
                'tgl_pesan' => $today->subDays(2)->toDateString(),
                'pembelian_status' => 'diproses',
            ]
        );

        $activeInvoiceFile = $this->seedInvoiceAttachment(
            'demo/invoice-kb2-001.pdf',
            'INV-DEMO-KB2-001'
        );
        $activeInvoice = Invoice::query()->updateOrCreate(
            ['invoice_nomor' => 'INV-DEMO-KB2-001'],
            [
                'pembelian_id' => $activePurchase->pembelian_id,
                'tgl' => $today->subDay()->toDateString(),
                'tgl_jatuh_tempo' => $today->toDateString(),
                'total' => 12500000,
                'invoice_file' => $activeInvoiceFile,
            ]
        );

        Pembayaran::query()->updateOrCreate(
            [
                'invoice_id' => $activeInvoice->invoice_id,
                'pembayaran_jenis' => 'dp',
            ],
            [
                'pembayaran_jumlah' => 5000000,
                'pembayaran_tgl' => $today->toDateString(),
                'pembayaran_status' => 'berhasil',
            ]
        );

        Pembayaran::query()->updateOrCreate(
            [
                'invoice_id' => $activeInvoice->invoice_id,
                'pembayaran_jenis' => 'pelunasan',
            ],
            [
                'pembayaran_jumlah' => 7500000,
                'pembayaran_tgl' => $today->toDateString(),
                'pembayaran_status' => 'menunggu',
            ]
        );

        DistribusiBarang::query()->updateOrCreate(
            [
                'pembelian_id' => $activePurchase->pembelian_id,
                'penerima' => 'Bagian Kemahasiswaan',
            ],
            [
                'distribusi_tgl' => $today->subDay()->toDateString(),
                'distribusi_status' => 'menunggu_distribusi',
            ]
        );

        $completedPurchase = Pembelian::query()->updateOrCreate(
            ['permohonan_id' => $requests['rak_perpustakaan']->permohonan_id],
            [
                'supplier_id' => $supplier->supplier_id,
                'tgl_pesan' => $today->subDays(5)->toDateString(),
                'pembelian_status' => 'selesai',
            ]
        );

        $completedInvoiceFile = $this->seedInvoiceAttachment(
            'demo/invoice-kb2-002.pdf',
            'INV-DEMO-KB2-002'
        );
        $completedInvoice = Invoice::query()->updateOrCreate(
            ['invoice_nomor' => 'INV-DEMO-KB2-002'],
            [
                'pembelian_id' => $completedPurchase->pembelian_id,
                'tgl' => $today->subDays(4)->toDateString(),
                'tgl_jatuh_tempo' => $today->subDays(2)->toDateString(),
                'total' => 22500000,
                'invoice_file' => $completedInvoiceFile,
            ]
        );

        Pembayaran::query()->updateOrCreate(
            [
                'invoice_id' => $completedInvoice->invoice_id,
                'pembayaran_jenis' => 'pelunasan',
            ],
            [
                'pembayaran_jumlah' => 22500000,
                'pembayaran_tgl' => $today->subDays(3)->toDateString(),
                'pembayaran_status' => 'berhasil',
            ]
        );

        DistribusiBarang::query()->updateOrCreate(
            [
                'pembelian_id' => $completedPurchase->pembelian_id,
                'penerima' => 'Perpustakaan',
            ],
            [
                'distribusi_tgl' => $today->subDays(2)->toDateString(),
                'distribusi_status' => 'diterima_unit',
            ]
        );

        $laptopPurchase = Pembelian::query()->updateOrCreate(
            ['permohonan_id' => $requests['laptop_baa']->permohonan_id],
            [
                'supplier_id' => $supplierKomputasi->supplier_id,
                'tgl_pesan' => $today->subDays(4)->toDateString(),
                'pembelian_status' => 'selesai',
            ]
        );

        $laptopInvoiceFile = $this->seedInvoiceAttachment(
            'demo/invoice-kb2-003.pdf',
            'INV-DEMO-KB2-003'
        );
        Invoice::query()->updateOrCreate(
            ['invoice_nomor' => 'INV-DEMO-KB2-003'],
            [
                'pembelian_id' => $laptopPurchase->pembelian_id,
                'tgl' => $today->subDays(3)->toDateString(),
                'tgl_jatuh_tempo' => $today->addDays(2)->toDateString(),
                'total' => 42500000,
                'invoice_file' => $laptopInvoiceFile,
            ]
        );

        DistribusiBarang::query()->updateOrCreate(
            [
                'pembelian_id' => $laptopPurchase->pembelian_id,
                'penerima' => 'BAA',
            ],
            [
                'distribusi_tgl' => $today->subDays(2)->toDateString(),
                'distribusi_status' => 'siap_distribusi',
            ]
        );

        $completedChairPurchase = Pembelian::query()->updateOrCreate(
            ['permohonan_id' => $requests['kursi_fti']->permohonan_id],
            [
                'supplier_id' => $supplierPerabotan->supplier_id,
                'tgl_pesan' => $today->subDays(9)->toDateString(),
                'pembelian_status' => 'selesai',
            ]
        );

        $completedChairInvoiceFile = $this->seedInvoiceAttachment(
            'demo/invoice-kb2-004.pdf',
            'INV-DEMO-KB2-004'
        );
        $completedChairInvoice = Invoice::query()->updateOrCreate(
            ['invoice_nomor' => 'INV-DEMO-KB2-004'],
            [
                'pembelian_id' => $completedChairPurchase->pembelian_id,
                'tgl' => $today->subDays(8)->toDateString(),
                'tgl_jatuh_tempo' => $today->subDays(5)->toDateString(),
                'total' => 30000000,
                'invoice_file' => $completedChairInvoiceFile,
            ]
        );

        Pembayaran::query()->updateOrCreate(
            [
                'invoice_id' => $completedChairInvoice->invoice_id,
                'pembayaran_jenis' => 'pelunasan',
            ],
            [
                'pembayaran_jumlah' => 30000000,
                'pembayaran_tgl' => $today->subDays(7)->toDateString(),
                'pembayaran_status' => 'berhasil',
            ]
        );

        DistribusiBarang::query()->updateOrCreate(
            [
                'pembelian_id' => $completedChairPurchase->pembelian_id,
                'penerima' => 'FTI',
            ],
            [
                'distribusi_tgl' => $today->subDays(6)->toDateString(),
                'distribusi_status' => 'diterima_unit',
            ]
        );
    }

    /**
     * @param  array<string, User>  $users
     * @param  array<string, PermohonanPengadaan>  $requests
     */
    private function seedAuditLogs(CarbonImmutable $today, array $users, array $requests): void
    {
        $audit = app(AuditLogService::class);
        $now = CarbonImmutable::now();
        $activePurchase = Pembelian::query()
            ->where('permohonan_id', $requests['printer_kemahasiswaan']->permohonan_id)
            ->firstOrFail();
        $activeInvoice = Invoice::query()->where('invoice_nomor', 'INV-DEMO-KB2-001')->firstOrFail();
        $activeDistribution = DistribusiBarang::query()
            ->where('pembelian_id', $activePurchase->pembelian_id)
            ->where('penerima', 'Bagian Kemahasiswaan')
            ->firstOrFail();
        $pendingPayment = Pembayaran::query()
            ->where('invoice_id', $activeInvoice->invoice_id)
            ->where('pembayaran_jenis', 'pelunasan')
            ->firstOrFail();
        $incomingDamage = LaporanKerusakan::query()
            ->where('nama_barang', 'Proyektor BenQ W1700')
            ->firstOrFail();

        $requestCode = fn (PermohonanPengadaan $request): string => $request->kodePermohonan();
        $purchaseCode = fn (Pembelian $purchase): string => sprintf(
            'PBL-%s-%04d',
            $purchase->tgl_pesan?->format('Y') ?? $today->format('Y'),
            $purchase->pembelian_id
        );
        $distributionCode = sprintf(
            'DST-%s-%03d',
            $activeDistribution->distribusi_tgl?->format('Y') ?? $today->format('Y'),
            $activeDistribution->distribusi_id
        );
        $paymentCode = sprintf(
            'PAY-%s-%04d',
            $pendingPayment->pembayaran_tgl?->format('Y') ?? $today->format('Y'),
            $pendingPayment->pembayaran_id
        );
        $damageCode = sprintf(
            'KRS-%s-%03d',
            $incomingDamage->tgl_lapor?->format('Y') ?? $today->format('Y'),
            $incomingDamage->laporan_id
        );

        $definitions = [
            [
                'key' => 'demo-distribusi-terkini',
                'actor' => 'Biro 2',
                'actor_role' => 'Kepala Biro 2',
                'user_id' => $users['kepala']->user_id,
                'module' => 'distribusi',
                'action' => 'receive',
                'action_label' => 'mendistribusikan barang ke unit penerima',
                'reference' => $distributionCode,
                'description' => $distributionCode.' → Bagian Kemahasiswaan, Printer Epson L3210 (3 unit)',
                'created_at' => $now->subMinutes(10),
            ],
            [
                'key' => 'demo-pembayaran-terkini',
                'actor' => 'Unit Kasir',
                'actor_role' => 'Unit Kasir',
                'module' => 'pembayaran',
                'action' => 'process',
                'action_label' => 'memperbarui status pembayaran menjadi Menunggu',
                'reference' => $paymentCode,
                'description' => $paymentCode.' → '.$activeInvoice->invoice_nomor.', Rp 7.500.000',
                'created_at' => $now->subMinutes(45),
            ],
            [
                'key' => 'demo-invoice-terkini',
                'actor' => 'Supplier',
                'actor_role' => 'Supplier',
                'module' => 'invoice',
                'action' => 'upload',
                'action_label' => 'mengirim invoice untuk pembelian Printer Epson',
                'reference' => 'INV-DEMO-KB2-001',
                'description' => 'INV-DEMO-KB2-001 → PT Teknologi Nusantara Demo, Rp 12.500.000',
                'created_at' => $now->subHour(),
            ],
            [
                'key' => 'demo-pembelian-terkini',
                'actor' => 'Biro 2',
                'actor_role' => 'Unit Logistik & Inventaris',
                'user_id' => $users['kepala']->user_id,
                'module' => 'pembelian',
                'action' => 'create',
                'action_label' => 'menerbitkan Purchase Order untuk pembelian Printer',
                'reference' => $purchaseCode($activePurchase),
                'description' => $purchaseCode($activePurchase).' → Supplier terpilih: PT Teknologi Nusantara Demo',
                'created_at' => $now->subHours(2),
            ],
            [
                'key' => 'demo-approval-wr2',
                'actor' => 'WR2',
                'actor_role' => 'Wakil Rektor 2',
                'user_id' => $users['wr2']->user_id,
                'module' => 'approval',
                'action' => 'approve',
                'action_label' => 'memberikan approval final untuk permohonan Perpustakaan',
                'reference' => $requestCode($requests['rfid_perpustakaan']),
                'description' => $requestCode($requests['rfid_perpustakaan']).' → Sistem RFID Perpustakaan — Disetujui',
                'created_at' => $now->subHours(3),
            ],
            [
                'key' => 'demo-approval-kepala',
                'actor' => 'Kepala Biro 2',
                'actor_role' => 'Kepala Biro 2',
                'user_id' => $users['kepala']->user_id,
                'module' => 'approval',
                'action' => 'approve',
                'action_label' => 'menyetujui pengadaan dan meneruskan ke WR2',
                'reference' => $requestCode($requests['rfid_perpustakaan']),
                'description' => $requestCode($requests['rfid_perpustakaan']).' → Sistem RFID Perpustakaan, eskalasi ke approval WR2',
                'created_at' => $now->subHours(5),
            ],
            [
                'key' => 'demo-verifikasi-biro2',
                'actor' => 'Biro 2',
                'actor_role' => 'Unit Logistik & Inventaris',
                'user_id' => $users['kepala']->user_id,
                'module' => 'permohonan',
                'action' => 'forward',
                'action_label' => 'memverifikasi dan meneruskan permohonan ke Kepala Biro',
                'reference' => $requestCode($requests['lisensi_baa']),
                'description' => $requestCode($requests['lisensi_baa']).' → Lisensi Microsoft 365, BAA, Rp 126.000.000',
                'created_at' => $now->subHours(7),
            ],
            [
                'key' => 'demo-permohonan-baru',
                'actor' => 'Unit Pemohon (FTI)',
                'actor_role' => 'Unit Pemohon',
                'user_id' => $users['fti']->user_id,
                'module' => 'permohonan',
                'action' => 'submit',
                'action_label' => 'membuat permohonan pengadaan baru',
                'reference' => $requestCode($requests['proyektor_fti']),
                'description' => $requestCode($requests['proyektor_fti']).' → Proyektor Epson EB-1485Fi',
                'created_at' => $now->subDay()->setTime(14, 32),
            ],
            [
                'key' => 'demo-laporan-kerusakan-baru',
                'actor' => 'Unit Pemohon (BAA)',
                'actor_role' => 'Unit Pemohon',
                'user_id' => $users['baa']->user_id,
                'module' => 'kerusakan',
                'action' => 'submit',
                'action_label' => 'membuat laporan kerusakan baru dan meneruskannya ke KRT',
                'reference' => $damageCode,
                'description' => $damageCode.' → Proyektor BenQ W1700, Ruang Rapat BAA',
                'created_at' => $now->subDay(),
            ],
            [
                'key' => 'demo-verifikasi-kerusakan',
                'actor' => 'Unit KRT',
                'actor_role' => 'Unit KRT',
                'user_id' => $users['krt']->user_id,
                'module' => 'verifikasi_kerusakan',
                'action' => 'verify',
                'action_label' => 'memverifikasi laporan kerusakan sebagai rusak',
                'reference' => 'KRS-'.$today->format('Y').'-001',
                'description' => 'AC Daikin Split 2 PK (Unit B-204) → direkomendasikan untuk penggantian',
                'created_at' => $today->subDays(8)->setTime(11, 0),
            ],
            [
                'key' => 'demo-invoice-lunas',
                'actor' => 'Unit Kasir',
                'actor_role' => 'Unit Kasir',
                'module' => 'pembayaran',
                'action' => 'process',
                'action_label' => 'menyelesaikan pembayaran invoice',
                'reference' => 'INV-DEMO-KB2-002',
                'description' => 'INV-DEMO-KB2-002 → pembayaran pelunasan berhasil, Rp 22.500.000',
                'created_at' => $today->subDays(3)->setTime(15, 0),
            ],
            [
                'key' => 'demo-supplier-diperbarui',
                'actor' => 'Biro 2',
                'actor_role' => 'Unit Logistik & Inventaris',
                'user_id' => $users['kepala']->user_id,
                'module' => 'supplier',
                'action' => 'update',
                'action_label' => 'memperbarui data supplier',
                'reference' => 'SUP-001',
                'description' => 'PT Teknologi Nusantara Demo → kategori Peralatan TI',
                'created_at' => $today->subDays(4)->setTime(9, 30),
            ],
        ];

        foreach ($definitions as $definition) {
            $audit->record([
                ...$definition,
                'event_key' => $definition['key'],
                'status' => AuditLog::STATUS_BERHASIL,
            ]);
        }
    }

    private function seedInvoiceAttachment(string $path, string $invoiceNumber): string
    {
        Storage::disk('public')->put($path, $this->demoPdf($invoiceNumber));

        return $path;
    }

    private function demoPdf(string $invoiceNumber): string
    {
        $title = str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            $invoiceNumber
        );
        $stream = "BT /F1 18 Tf 72 720 Td (Invoice Demo {$title}) Tj ET\n";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $number => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($number + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf
            ."trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n"
            ."startxref\n{$xrefOffset}\n%%EOF\n";
    }
}
