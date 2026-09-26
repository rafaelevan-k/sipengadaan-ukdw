<?php

namespace App\Console\Commands;

use App\Models\DetailBarangPengadaan;
use App\Models\LaporanKerusakan;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use App\Models\VerifikasiKerusakan;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PopulateKrtDemoData extends Command
{
    protected $signature = 'demo:populate-krt
        {--count=30 : Jumlah laporan demo yang ingin disiapkan}';

    protected $description = 'Menambahkan data demo laporan kerusakan untuk antrean Unit KRT';

    public function handle(): int
    {
        $count = max(1, min(100, (int) $this->option('count')));
        $createdReports = 0;
        $createdRequests = 0;

        DB::transaction(function () use ($count, &$createdReports, &$createdRequests): void {
            $today = CarbonImmutable::today();
            $pemohonRole = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
            $krtRole = Role::query()->firstOrCreate(['role_name' => 'Unit KRT']);
            $users = $this->ensurePemohonUsers($pemohonRole);
            $krt = $this->ensureKrtUser($krtRole);
            $catalog = $this->catalog();
            $statuses = [
                'menunggu_verifikasi_biro_2',
                'menunggu_approval_kepala_biro_2',
                'menunggu_approval_wr2',
                'diproses_pembelian',
            ];
            $png = base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
                true
            );

            for ($index = 1; $index <= $count; $index++) {
                $unit = $users[($index - 1) % count($users)];
                $itemDefinition = $catalog[($index - 1) % count($catalog)];
                $daysAgo = ($index - 1) % 15;
                $reportDate = $today->subDays($daysAgo);
                $item = $itemDefinition['item'].' (Demo KRT '.str_pad((string) $index, 2, '0', STR_PAD_LEFT).')';
                $isActive = $index <= (int) ceil($count * 0.73);
                $status = $isActive
                    ? ($index % 5 === 0
                        ? LaporanKerusakan::STATUS_PERLU_PENGECEKAN_ULANG
                        : LaporanKerusakan::STATUS_MENUNGGU_VERIFIKASI)
                    : match ($index % 3) {
                        0 => LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK,
                        1 => LaporanKerusakan::STATUS_TIDAK_RUSAK,
                        default => LaporanKerusakan::STATUS_DITUTUP,
                    };
                $request = null;

                // Reports that are still waiting for KRT verification must not
                // already be linked to a procurement request. A linked report
                // belongs to the procurement/history flow, not this queue.
                if (! $isActive && $index % 6 !== 0) {
                    $requestNumber = 'TOR/DEMO/KRT/'.$today->format('Y').'/'.str_pad((string) $index, 3, '0', STR_PAD_LEFT);
                    $budget = $itemDefinition['budget'] + ($index * 175000);
                    $requestStatus = $isActive
                        ? $statuses[($index - 1) % count($statuses)]
                        : ($status === LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK ? 'diproses_pembelian' : 'selesai');

                    $request = PermohonanPengadaan::query()->updateOrCreate(
                        [
                            'user_id' => $unit->user_id,
                            'nomor_tor_kas_bon_permintaan' => $requestNumber,
                        ],
                        [
                            'nama_pengaju' => Role::labelForUnit($unit->unit_pemohon)
                                ?? $unit->role?->role_name
                                ?? 'Unit Pemohon',
                            'unit_pemohon' => $unit->unit_pemohon,
                            'tgl_pengajuan' => $reportDate->subDay()->toDateString(),
                            'alasan' => 'Pengadaan atau penggantian '.$item.' untuk mendukung operasional unit.',
                            'tanggal_tor_kas_bon_permintaan' => $reportDate->subDays(8)->toDateString(),
                            'kode_budget_coa' => 'COA-KRT-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                            'nama_kegiatan' => 'Pemeliharaan fasilitas dan sarana unit '.$unit->unit_pemohon,
                            'tanggal_dibutuhkan' => $reportDate->addDays($index % 2 === 0 ? 14 : 7)->toDateString(),
                            'tujuan_pengiriman' => 'Unit '.$unit->unit_pemohon,
                            'catatan' => 'Data demo untuk simulasi alur pengadaan dan laporan kerusakan.',
                            'estimasi_anggaran' => $budget,
                            'prioritas' => $itemDefinition['priority'],
                            'permohonan_status' => $requestStatus,
                            'lampiran_file' => null,
                            'surat_permintaan_pembelian_file' => null,
                        ]
                    );

                    if ($request->wasRecentlyCreated) {
                        $createdRequests++;
                    }

                    DetailBarangPengadaan::query()->updateOrCreate(
                        [
                            'permohonan_id' => $request->permohonan_id,
                            'nama_barang' => $item,
                        ],
                        [
                            'detail_jumlah' => $itemDefinition['quantity'],
                            'unit_desc' => $itemDefinition['unit'],
                            'vendor_rekomendasi_user' => $itemDefinition['vendor'],
                            'satuan' => $itemDefinition['unit'],
                            'harga_satuan' => intdiv($budget, max(1, $itemDefinition['quantity'])),
                            'spesifikasi' => $itemDefinition['specification'],
                            'catatan' => 'Barang utama laporan demo.',
                        ]
                    );

                    DetailBarangPengadaan::query()->updateOrCreate(
                        [
                            'permohonan_id' => $request->permohonan_id,
                            'nama_barang' => $itemDefinition['support_item'].' (Pendukung Demo '.str_pad((string) $index, 2, '0', STR_PAD_LEFT).')',
                        ],
                        [
                            'detail_jumlah' => $itemDefinition['support_quantity'],
                            'unit_desc' => $itemDefinition['support_unit'],
                            'vendor_rekomendasi_user' => $itemDefinition['vendor'],
                            'satuan' => $itemDefinition['support_unit'],
                            'harga_satuan' => $itemDefinition['support_price'],
                            'spesifikasi' => $itemDefinition['support_specification'],
                            'catatan' => 'Komponen pendukung untuk kebutuhan demo.',
                        ]
                    );
                }

                $photoPath = 'demo/krt-report-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT).'.png';
                if ($png !== false) {
                    Storage::disk('public')->put($photoPath, $png);
                }

                $report = LaporanKerusakan::query()->updateOrCreate(
                    [
                        'user_id' => $unit->user_id,
                        'nama_barang' => $item,
                    ],
                    [
                        'permohonan_id' => $request?->permohonan_id,
                        'unit_pelapor' => $unit->unit_pemohon,
                        'lokasi' => $itemDefinition['location'].' — '.$unit->unit_pemohon,
                        'deskripsi' => $itemDefinition['description'],
                        'tgl_lapor' => $reportDate->toDateString(),
                        'urgensi' => $itemDefinition['urgency'],
                        'foto_file' => $photoPath,
                        'laporan_status' => $status,
                        'diteruskan_ke_krt_at' => $reportDate->setTime(9, 0),
                    ]
                );

                if ($report->wasRecentlyCreated) {
                    $createdReports++;
                }

                if ($status === LaporanKerusakan::STATUS_PERLU_PENGECEKAN_ULANG) {
                    $this->upsertVerification(
                        $report,
                        $krt,
                        LaporanKerusakan::HASIL_PERLU_PENGECEKAN_ULANG,
                        'Dokumentasi tambahan diperlukan untuk memastikan kondisi barang.',
                        $reportDate->addDay()
                    );
                } elseif ($status === LaporanKerusakan::STATUS_TERVERIFIKASI_RUSAK) {
                    $this->upsertVerification(
                        $report,
                        $krt,
                        LaporanKerusakan::HASIL_RUSAK,
                        'Barang dinyatakan rusak dan direkomendasikan untuk diproses melalui pengadaan pengganti.',
                        $reportDate->addDays(2)
                    );
                } elseif (in_array($status, [LaporanKerusakan::STATUS_TIDAK_RUSAK, LaporanKerusakan::STATUS_DITUTUP], true)) {
                    $this->upsertVerification(
                        $report,
                        $krt,
                        LaporanKerusakan::HASIL_TIDAK_RUSAK,
                        'Barang masih dapat digunakan setelah dilakukan pemeriksaan dan perawatan ringan.',
                        $reportDate->addDays(2)
                    );
                }
            }
        });

        $this->info("Data demo KRT siap: {$count} laporan diproses, {$createdReports} laporan baru, {$createdRequests} permohonan baru.");
        $this->line('Data bersifat permanen dan tidak dijalankan otomatis oleh DatabaseSeeder.');

        return self::SUCCESS;
    }

    /**
     * @return array<int, User>
     */
    private function ensurePemohonUsers(Role $role): array
    {
        $definitions = [
            ['name' => 'Budi Santoso', 'email' => 'pemohon.fti@demo.sip-ukdw.test', 'unit' => 'FTI'],
            ['name' => 'Maria Wijaya', 'email' => 'pemohon.bisnis@demo.sip-ukdw.test', 'unit' => 'Fakultas Bisnis'],
            ['name' => 'Siti Rahma', 'email' => 'pemohon.baa@demo.sip-ukdw.test', 'unit' => 'BAA'],
            ['name' => 'Andi Pratama', 'email' => 'pemohon.perpustakaan@demo.sip-ukdw.test', 'unit' => 'Perpustakaan'],
            ['name' => 'Rina Kurnia', 'email' => 'pemohon.kemahasiswaan@demo.sip-ukdw.test', 'unit' => 'Bagian Kemahasiswaan'],
        ];

        return collect($definitions)->map(function (array $definition) use ($role): User {
            $user = User::query()->where('email', $definition['email'])->first()
                ?? User::query()->where('unit_pemohon', $definition['unit'])->first();

            if ($user !== null) {
                return $user;
            }

            return User::query()->create([
                'role_id' => $role->role_id,
                'unit_pemohon' => $definition['unit'],
                'email' => $definition['email'],
                'password' => 'password',
            ]);
        })->all();
    }

    private function ensureKrtUser(Role $role): User
    {
        return User::query()->firstOrCreate(
            ['email' => 'krt@sip.ukdw.ac.id'],
            [
                'role_id' => $role->role_id,
                'password' => 'password',
            ]
        );
    }

    /**
     * @return array<int, array<string, int|string>>
     */
    private function catalog(): array
    {
        return [
            [
                'item' => 'AC Split Daikin 2 PK',
                'support_item' => 'Remote AC Universal',
                'location' => 'Ruang rapat utama',
                'description' => 'Unit tidak dingin, mengeluarkan suara berisik, dan beberapa kali mati sendiri saat digunakan.',
                'specification' => 'Kapasitas 2 PK, inverter, refrigeran R32, garansi resmi minimal 3 tahun.',
                'support_specification' => 'Remote kompatibel dengan AC split dan memiliki layar suhu digital.',
                'quantity' => 1,
                'support_quantity' => 1,
                'unit' => 'unit',
                'support_unit' => 'unit',
                'budget' => 11500000,
                'support_price' => 250000,
                'vendor' => 'CV Sejuk Sentosa',
                'priority' => 'tinggi',
                'urgency' => 'mendesak',
            ],
            [
                'item' => 'Proyektor Epson EB-X06',
                'support_item' => 'Kabel HDMI 10 Meter',
                'location' => 'Ruang kelas multimedia',
                'description' => 'Tampilan proyektor buram dan lampu indikator berkedip walaupun sumber listrik stabil.',
                'specification' => 'Resolusi XGA, minimal 3.600 lumens, koneksi HDMI dan VGA.',
                'support_specification' => 'Kabel HDMI high speed dengan konektor berlapis dan panjang 10 meter.',
                'quantity' => 1,
                'support_quantity' => 2,
                'unit' => 'unit',
                'support_unit' => 'buah',
                'budget' => 7800000,
                'support_price' => 175000,
                'vendor' => 'PT Citra Presentasi',
                'priority' => 'tinggi',
                'urgency' => 'normal',
            ],
            [
                'item' => 'Laptop Lenovo ThinkPad E14',
                'support_item' => 'Docking USB-C Lenovo',
                'location' => 'Ruang administrasi',
                'description' => 'Laptop sering mati mendadak dan baterai tidak dapat menyimpan daya lebih dari beberapa menit.',
                'specification' => 'Intel Core i5, RAM 16 GB, SSD 512 GB, layar 14 inci, dan garansi resmi.',
                'support_specification' => 'Docking USB-C dengan HDMI, LAN, dan minimal tiga port USB.',
                'quantity' => 2,
                'support_quantity' => 1,
                'unit' => 'unit',
                'support_unit' => 'unit',
                'budget' => 16500000,
                'support_price' => 1850000,
                'vendor' => 'PT Solusi Digital Nusantara',
                'priority' => 'sedang',
                'urgency' => 'normal',
            ],
            [
                'item' => 'Printer Epson EcoTank L5290',
                'support_item' => 'Tinta Printer Epson 003',
                'location' => 'Ruang layanan mahasiswa',
                'description' => 'Hasil cetak bergaris, warna tidak merata, dan kertas sering tertarik miring.',
                'specification' => 'Printer ink tank multifungsi, Wi-Fi, ADF, dan garansi resmi.',
                'support_specification' => 'Paket tinta hitam dan warna kompatibel untuk printer Epson seri 003.',
                'quantity' => 1,
                'support_quantity' => 4,
                'unit' => 'unit',
                'support_unit' => 'botol',
                'budget' => 4800000,
                'support_price' => 140000,
                'vendor' => 'CV Media Kantor',
                'priority' => 'rendah',
                'urgency' => 'rendah',
            ],
            [
                'item' => 'Monitor Dell P2422H',
                'support_item' => 'Kabel DisplayPort 2 Meter',
                'location' => 'Laboratorium komputer',
                'description' => 'Layar menampilkan garis horizontal dan berkedip setelah perangkat digunakan cukup lama.',
                'specification' => 'Monitor 24 inci Full HD, panel IPS, HDMI dan DisplayPort.',
                'support_specification' => 'Kabel DisplayPort versi 1.4 dengan dukungan resolusi Full HD.',
                'quantity' => 4,
                'support_quantity' => 4,
                'unit' => 'unit',
                'support_unit' => 'buah',
                'budget' => 13200000,
                'support_price' => 125000,
                'vendor' => 'PT Solusi Digital Nusantara',
                'priority' => 'sedang',
                'urgency' => 'normal',
            ],
            [
                'item' => 'Kursi Kerja Ergonomis',
                'support_item' => 'Roda Kursi Universal',
                'location' => 'Ruang dosen lantai dua',
                'description' => 'Sandaran kursi longgar, hidrolik tidak stabil, dan roda belakang sulit bergerak.',
                'specification' => 'Sandaran mesh, pengaturan tinggi, lumbar support, dan kaki logam.',
                'support_specification' => 'Set roda pengganti berbahan polyurethane dengan diameter 60 mm.',
                'quantity' => 8,
                'support_quantity' => 8,
                'unit' => 'unit',
                'support_unit' => 'buah',
                'budget' => 17600000,
                'support_price' => 85000,
                'vendor' => 'CV Furnitur Kampus',
                'priority' => 'rendah',
                'urgency' => 'rendah',
            ],
            [
                'item' => 'Scanner Fujitsu fi-8170',
                'support_item' => 'Cleaning Kit Scanner',
                'location' => 'Ruang arsip',
                'description' => 'Scanner sering gagal menarik kertas dan muncul bayangan hitam pada hasil pemindaian.',
                'specification' => 'Scanner ADF duplex, minimal 70 ppm, dan duty cycle 10.000 lembar per hari.',
                'support_specification' => 'Cairan pembersih roller dan kain antistatis untuk scanner dokumen.',
                'quantity' => 1,
                'support_quantity' => 2,
                'unit' => 'unit',
                'support_unit' => 'paket',
                'budget' => 29500000,
                'support_price' => 175000,
                'vendor' => 'PT Arsip Digital',
                'priority' => 'sedang',
                'urgency' => 'normal',
            ],
            [
                'item' => 'Rak Arsip Besi Lima Tingkat',
                'support_item' => 'Kotak Arsip Folio',
                'location' => 'Gudang perlengkapan',
                'description' => 'Salah satu ambalan melengkung dan baut penyangga lepas sehingga rak tidak aman digunakan.',
                'specification' => 'Rak baja antikarat lima tingkat dengan kapasitas minimal 100 kg per tingkat.',
                'support_specification' => 'Kotak arsip berbahan karton tebal ukuran folio dengan tutup.',
                'quantity' => 6,
                'support_quantity' => 30,
                'unit' => 'unit',
                'support_unit' => 'buah',
                'budget' => 14800000,
                'support_price' => 45000,
                'vendor' => 'CV Furnitur Kampus',
                'priority' => 'rendah',
                'urgency' => 'rendah',
            ],
            [
                'item' => 'Dispenser Galon Bawah Modena',
                'support_item' => 'Galon Air Mineral 19 Liter',
                'location' => 'Pantry unit',
                'description' => 'Dispenser tidak dapat memanaskan air dan pompa galon bawah mengeluarkan suara keras.',
                'specification' => 'Dispenser galon bawah dengan tiga pilihan suhu dan pengaman panas.',
                'support_specification' => 'Galon air mineral isi ulang standar 19 liter.',
                'quantity' => 2,
                'support_quantity' => 10,
                'unit' => 'unit',
                'support_unit' => 'galon',
                'budget' => 6200000,
                'support_price' => 22000,
                'vendor' => 'CV Sarana Umum',
                'priority' => 'rendah',
                'urgency' => 'normal',
            ],
            [
                'item' => 'CCTV Hikvision Indoor 4MP',
                'support_item' => 'Kabel UTP Cat6 305 Meter',
                'location' => 'Koridor gedung utama',
                'description' => 'Kamera CCTV kehilangan gambar secara berkala dan infra merah tidak menyala pada malam hari.',
                'specification' => 'Resolusi 4MP, night vision, PoE, dan kompatibel dengan NVR yang tersedia.',
                'support_specification' => 'Kabel jaringan Cat6 solid copper untuk instalasi kamera IP.',
                'quantity' => 5,
                'support_quantity' => 1,
                'unit' => 'unit',
                'support_unit' => 'box',
                'budget' => 18750000,
                'support_price' => 1850000,
                'vendor' => 'PT Keamanan Terpadu',
                'priority' => 'tinggi',
                'urgency' => 'mendesak',
            ],
            [
                'item' => 'Sound System Portable JBL',
                'support_item' => 'Mikrofon Wireless UHF',
                'location' => 'Aula kampus',
                'description' => 'Speaker mengeluarkan suara pecah dan baterai internal tidak dapat diisi penuh.',
                'specification' => 'Speaker portable minimal 100 watt, input mikrofon, Bluetooth, dan baterai rechargeable.',
                'support_specification' => 'Mikrofon wireless UHF dengan receiver dan jangkauan minimal 30 meter.',
                'quantity' => 2,
                'support_quantity' => 4,
                'unit' => 'unit',
                'support_unit' => 'unit',
                'budget' => 12400000,
                'support_price' => 950000,
                'vendor' => 'PT Citra Presentasi',
                'priority' => 'sedang',
                'urgency' => 'normal',
            ],
            [
                'item' => 'Mesin Fotokopi Canon iR C3226i',
                'support_item' => 'Toner Canon C3226i',
                'location' => 'Pusat layanan administrasi',
                'description' => 'Mesin sering paper jam dan hasil salinan berbayang pada bagian tepi kertas.',
                'specification' => 'Mesin fotokopi warna A3, duplex, network printing, dan kecepatan minimal 26 ppm.',
                'support_specification' => 'Toner original hitam dan warna untuk Canon imageRUNNER C3226i.',
                'quantity' => 1,
                'support_quantity' => 4,
                'unit' => 'unit',
                'support_unit' => 'cartridge',
                'budget' => 62500000,
                'support_price' => 1100000,
                'vendor' => 'PT Percetakan Nusantara',
                'priority' => 'tinggi',
                'urgency' => 'mendesak',
            ],
        ];
    }

    private function upsertVerification(
        LaporanKerusakan $report,
        User $krt,
        string $result,
        string $note,
        CarbonImmutable $date
    ): void {
        VerifikasiKerusakan::query()->updateOrCreate(
            [
                'laporan_id' => $report->laporan_id,
                'hasil' => $result,
                'verifikasi_tgl' => $date->toDateString(),
            ],
            [
                'user_id' => $krt->user_id,
                'catatan' => $note,
            ]
        );
    }
}
