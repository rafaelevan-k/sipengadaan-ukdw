<?php

namespace Database\Seeders;

use App\Models\DetailBarangPengadaan;
use App\Models\DistribusiBarang;
use App\Models\Pembelian;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\Supplier;
use App\Models\User;
use App\Services\Procurement\PurchaseRequestPdfService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UnitPemohonDemoSeeder extends Seeder
{
    private const DEMO_DOMAIN = 'demo.sip-ukdw.test';

    public function run(): void
    {
        DB::transaction(function (): void {
            $today = CarbonImmutable::today();
            $role = Role::query()->firstOrCreate(['role_name' => 'Unit Pemohon']);
            $supplier = Supplier::query()->updateOrCreate(
                ['supplier_name' => 'Supplier Demo Unit Pemohon'],
                [
                    'alamat' => 'Jl. Demo Unit Pemohon, Yogyakarta',
                    'no_telp' => '0274-000111',
                    'jenis_barang' => 'Peralatan TI dan Perabotan',
                ]
            );

            foreach ($this->accounts() as $account) {
                $user = User::query()->updateOrCreate(
                    ['email' => $account['email'].'@'.self::DEMO_DOMAIN],
                    [
                        'role_id' => $role->role_id,
                        'user_name' => $account['name'],
                        'nik' => $account['nik'],
                        'unit_pemohon' => $account['unit'],
                        'password' => 'password',
                    ]
                );

                foreach ($account['requests'] as $definition) {
                    $request = PermohonanPengadaan::query()->updateOrCreate(
                        [
                            'user_id' => $user->user_id,
                            'alasan' => $definition['reason'],
                        ],
                        [
                            'nama_pengaju' => $user->user_name,
                            'unit_pemohon' => $account['unit'],
                            'tgl_pengajuan' => $today->subDays($definition['days_ago'])->toDateString(),
                            'nomor_tor_kas_bon_permintaan' => 'TOR/DEMO/'.strtoupper($account['unit']).'/'.$definition['days_ago'],
                            'tanggal_tor_kas_bon_permintaan' => $today->subDays($definition['days_ago'] + 7)->toDateString(),
                            'kode_budget_coa' => 'COA-DEMO-'.$definition['days_ago'],
                            'nama_kegiatan' => 'Pengadaan '.$definition['item'],
                            'tanggal_dibutuhkan' => $today->addDays($definition['priority'] === 'tinggi' ? 7 : 14)->toDateString(),
                            'tujuan_pengiriman' => 'Unit '.$account['unit'],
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
                            'vendor_rekomendasi_user' => 'Vendor Demo '.$account['unit'],
                            'satuan' => $definition['unit'],
                            'harga_satuan' => intdiv($definition['budget'], max(1, $definition['quantity'])),
                            'spesifikasi' => $definition['specification'],
                            'catatan' => null,
                        ]
                    );

                    $request->load(['user', 'detailBarangPengadaan']);
                    $pdfPath = app(PurchaseRequestPdfService::class)->store($request);
                    $request->forceFill([
                        'surat_permintaan_pembelian_file' => $pdfPath,
                    ])->save();

                    if ($definition['distribution'] !== null) {
                        $purchase = Pembelian::query()->updateOrCreate(
                            ['permohonan_id' => $request->permohonan_id],
                            [
                                'supplier_id' => $supplier->supplier_id,
                                'tgl_pesan' => $today
                                    ->subDays($definition['distribution']['days_ago'] + 1)
                                    ->toDateString(),
                                'pembelian_status' => $definition['distribution']['purchase_status'],
                            ]
                        );

                        DistribusiBarang::query()->updateOrCreate(
                            [
                                'pembelian_id' => $purchase->pembelian_id,
                                'penerima' => $account['unit'],
                            ],
                            [
                                'distribusi_tgl' => $today
                                    ->subDays($definition['distribution']['days_ago'])
                                    ->toDateString(),
                                'distribusi_status' => $definition['distribution']['status'],
                            ]
                        );
                    }
                }
            }
        });
    }

    /**
     * @return array<int, array{name: string, email: string, nik: string, unit: string, requests: array<int, array<string, mixed>>}>
     */
    private function accounts(): array
    {
        return [
            [
                'name' => 'Budi Santoso',
                'email' => 'pemohon.fti',
                'nik' => '9000000101',
                'unit' => 'FTI',
                'requests' => [
                    $this->request(
                        'Penggantian proyektor rusak untuk mendukung pembelajaran hybrid.',
                        1,
                        35600000,
                        'tinggi',
                        'menunggu_verifikasi_biro_2',
                        'Proyektor Epson EB-1485Fi',
                        1,
                        'Interactive laser projector, resolusi Full HD, minimal 5.000 lumens.'
                    ),
                    $this->request(
                        'Ekspansi jaringan laboratorium komputer gedung C lantai 2.',
                        3,
                        72500000,
                        'tinggi',
                        'menunggu_verifikasi_biro_2',
                        'Switch Cisco Catalyst 9300',
                        3,
                        '24 port managed switch, dukungan stacking dan garansi resmi.'
                    ),
                    $this->request(
                        'Pengadaan kursi ergonomis untuk laboratorium komputer FTI.',
                        12,
                        30000000,
                        'rendah',
                        'selesai',
                        'Kursi Ergonomis Laboratorium',
                        20,
                        'Sandaran mesh, pengaturan tinggi, dan kaki berbahan logam dengan roda.',
                        [
                            'purchase_status' => 'selesai',
                            'status' => 'diterima_unit',
                            'days_ago' => 6,
                        ]
                    ),
                ],
            ],
            [
                'name' => 'Maria Wijaya',
                'email' => 'pemohon.bisnis',
                'nik' => '9000000102',
                'unit' => 'Fakultas Bisnis',
                'requests' => [
                    $this->request(
                        'Upgrade infrastruktur laboratorium bisnis digital untuk semester baru.',
                        0,
                        145000000,
                        'tinggi',
                        'menunggu_verifikasi_biro_2',
                        'Server Dell PowerEdge R750',
                        1,
                        'Intel Xeon Silver, RAM 128 GB, penyimpanan RAID SSD, garansi 3 tahun.'
                    ),
                    $this->request(
                        'Pengadaan tablet ditolak karena dokumen kebutuhan belum memadai.',
                        5,
                        48000000,
                        'sedang',
                        'ditolak',
                        'Tablet Presentasi',
                        6,
                        'Layar minimal 10 inci, RAM 8 GB, penyimpanan 256 GB.'
                    ),
                ],
            ],
            [
                'name' => 'Siti Rahma',
                'email' => 'pemohon.baa',
                'nik' => '9000000103',
                'unit' => 'BAA',
                'requests' => [
                    $this->request(
                        'Pembaruan lisensi tahunan untuk mendukung operasional akademik.',
                        3,
                        126000000,
                        'sedang',
                        'menunggu_approval_kepala_biro_2',
                        'Lisensi Microsoft 365 E3',
                        150,
                        'Lisensi pendidikan Microsoft 365 E3 untuk 150 akun selama satu tahun.'
                    ),
                    $this->request(
                        'Pengadaan laptop layanan akademik untuk petugas BAA.',
                        7,
                        42500000,
                        'sedang',
                        'diproses_pembelian',
                        'Laptop Lenovo ThinkPad E14',
                        6,
                        'Intel Core i5, RAM 16 GB, SSD 512 GB, dan garansi resmi tiga tahun.',
                        [
                            'purchase_status' => 'diproses',
                            'status' => 'siap_distribusi',
                            'days_ago' => 1,
                        ]
                    ),
                ],
            ],
            [
                'name' => 'Andi Pratama',
                'email' => 'pemohon.perpustakaan',
                'nik' => '9000000104',
                'unit' => 'Perpustakaan',
                'requests' => [
                    $this->request(
                        'Modernisasi pencatatan dan peminjaman koleksi perpustakaan.',
                        6,
                        215000000,
                        'rendah',
                        'menunggu_approval_wr2',
                        'Sistem RFID Perpustakaan',
                        1,
                        'Paket RFID reader, security gate, workstation, dan 25.000 tag buku.'
                    ),
                    $this->request(
                        'Penambahan rak untuk koleksi buku donasi yang telah diterima.',
                        8,
                        22500000,
                        'rendah',
                        'selesai',
                        'Rak Arsip Baja',
                        10,
                        'Rak baja antikarat lima tingkat dengan kapasitas minimal 100 kg.',
                        [
                            'purchase_status' => 'selesai',
                            'status' => 'diterima_unit',
                            'days_ago' => 6,
                        ]
                    ),
                ],
            ],
            [
                'name' => 'Rina Kurnia',
                'email' => 'pemohon.kemahasiswaan',
                'nik' => '9000000105',
                'unit' => 'Bagian Kemahasiswaan',
                'requests' => [
                    $this->request(
                        'Penambahan fasilitas cetak untuk administrasi kegiatan mahasiswa.',
                        4,
                        12500000,
                        'rendah',
                        'diproses_pembelian',
                        'Printer Epson L3210',
                        3,
                        'Printer ink tank multifungsi dengan koneksi USB dan garansi resmi.',
                        [
                            'purchase_status' => 'diproses',
                            'status' => 'dikirim',
                            'days_ago' => 1,
                        ]
                    ),
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function request(
        string $reason,
        int $daysAgo,
        int $budget,
        string $priority,
        string $status,
        string $item,
        int $quantity,
        string $specification,
        ?array $distribution = null,
    ): array {
        return [
            'reason' => $reason,
            'days_ago' => $daysAgo,
            'budget' => $budget,
            'priority' => $priority,
            'status' => $status,
            'item' => $item,
            'quantity' => $quantity,
            'unit' => 'Unit',
            'specification' => $specification,
            'distribution' => $distribution,
        ];
    }
}
