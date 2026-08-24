<?php

namespace Database\Seeders;

use App\Models\ApprovalPengadaan;
use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Invoice;
use App\Models\Pembayaran;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KepalaBiro2DemoSeeder extends Seeder
{
    private const DEMO_DOMAIN = 'demo.sip-ukdw.test';

    public function run(): void
    {
        DB::transaction(function (): void {
            $today = CarbonImmutable::today();
            $users = $this->seedUsers();
            $requests = $this->seedRequests($today, $users);

            $this->seedApprovals($today, $requests, $users);
            $this->seedProcurementPipeline($today, $requests);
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
            'wr2' => Role::query()->firstOrCreate(['role_name' => 'Wakil Rektor 2']),
        ];

        $definitions = [
            'kepala' => ['Kepala Biro 2 Demo', 'kepala.biro2', 'kepala'],
            'wr2' => ['Wakil Rektor 2 Demo', 'wr2', 'wr2'],
            'fti' => ['Budi Santoso', 'pemohon.fti', 'pemohon'],
            'bisnis' => ['Maria Wijaya', 'pemohon.bisnis', 'pemohon'],
            'baa' => ['Siti Rahma', 'pemohon.baa', 'pemohon'],
            'perpustakaan' => ['Andi Pratama', 'pemohon.perpustakaan', 'pemohon'],
            'krt' => ['Dewi Lestari', 'pemohon.krt', 'pemohon'],
            'kemahasiswaan' => ['Rina Kurnia', 'pemohon.kemahasiswaan', 'pemohon'],
        ];

        return collect($definitions)
            ->mapWithKeys(function (array $definition, string $key) use ($roles): array {
                [$name, $emailPrefix, $roleKey] = $definition;

                $user = User::query()->updateOrCreate(
                    ['email' => $emailPrefix.'@'.self::DEMO_DOMAIN],
                    [
                        'role_id' => $roles[$roleKey]->role_id,
                        'user_name' => $name,
                        'password' => 'password',
                    ]
                );

                return [$key => $user];
            })
            ->all();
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
        ];

        return collect($definitions)
            ->mapWithKeys(function (array $definition, string $key) use ($today, $users): array {
                $request = PermohonanPengadaan::query()->updateOrCreate(
                    ['alasan' => $definition['reason']],
                    [
                        'user_id' => $users[$definition['user']]->user_id,
                        'unit_pemohon' => $definition['unit'],
                        'tgl_pengajuan' => $today->subDays($definition['days_ago'])->toDateString(),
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
                        'spesifikasi' => $definition['specification'],
                    ]
                );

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
            ['rfid_perpustakaan', 1, 'disetujui', true, 'Nilai strategis memerlukan approval WR2.', 'kepala', 2],
            ['printer_kemahasiswaan', 1, 'disetujui', false, 'Disetujui untuk dilanjutkan ke pembelian.', 'kepala', 3],
            ['rak_perpustakaan', 1, 'disetujui', false, 'Kebutuhan dan spesifikasi telah sesuai.', 'kepala', 7],
            ['tablet_bisnis', 1, 'ditolak', false, 'Dokumen justifikasi kebutuhan belum memadai.', 'kepala', 4],
            ['ac_krt', 1, 'revisi', false, 'Sesuaikan kapasitas AC dengan ukuran ruangan.', 'kepala', 1],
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

        $activePurchase = Pembelian::query()->updateOrCreate(
            ['permohonan_id' => $requests['printer_kemahasiswaan']->permohonan_id],
            [
                'supplier_id' => $supplier->supplier_id,
                'tgl_pesan' => $today->subDays(2)->toDateString(),
                'pembelian_status' => 'diproses',
            ]
        );

        $activeInvoice = Invoice::query()->updateOrCreate(
            ['invoice_nomor' => 'INV-DEMO-KB2-001'],
            [
                'pembelian_id' => $activePurchase->pembelian_id,
                'tgl' => $today->subDay()->toDateString(),
                'total' => 12500000,
                'invoice_file' => 'demo/invoice-kb2-001.pdf',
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

        $completedInvoice = Invoice::query()->updateOrCreate(
            ['invoice_nomor' => 'INV-DEMO-KB2-002'],
            [
                'pembelian_id' => $completedPurchase->pembelian_id,
                'tgl' => $today->subDays(4)->toDateString(),
                'total' => 22500000,
                'invoice_file' => 'demo/invoice-kb2-002.pdf',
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
    }
}
