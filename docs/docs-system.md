# Dokumentasi Sistem Informasi Pengadaan Barang UKDW

> **Status dokumen:** sumber acuan utama untuk implementasi sistem
> **Terakhir diperbarui:** 25 Agustus 2026
> **Database:** MySQL (`si-pengadaan_ukdw`)
> **Frontend:** Vue 3 + Vite + Vue Router + Pinia
> **Backend:** Laravel 12 + Eloquent ORM + PHP 8.2

## 1. Tujuan dokumen

Dokumen ini merangkum flow bisnis, arsitektur, struktur data, route frontend, serta target hubungan frontend–backend. Agent atau developer berikutnya harus membaca dokumen ini sebelum mengubah flow, route, migration, model, API, atau status proses.

Dokumen ini disusun dari:

- `docs/Diagram_SIPengadaanUKDW.drawio.pdf`
- `docs/ERD_SistemInformasiPengadaanBarangUKDW.drawio (1).pdf`
- `docs/Rev4_Activity-Diagram&UseCase-Diagram_SistemInformasiPengadaanBarangUKDW (1).drawio.pdf`
- Implementasi aktual pada folder frontend dan backend.

Jika dokumen dan kode berbeda, jangan langsung mengasumsikan salah satunya benar. Periksa bagian **Status implementasi** dan **Gap yang belum diselesaikan**, lalu perbarui dokumen ini bersama perubahan kode.

## 2. Ringkasan sistem

Sistem Informasi Pengadaan Barang UKDW mengelola proses berikut:

1. Unit Pemohon mengajukan kebutuhan barang.
2. Jika alasan pengadaan adalah penggantian barang rusak, barang harus dilaporkan dan diverifikasi oleh Unit Kerumahtanggaan (KRT).
3. Unit Logistik & Inventaris Biro 2 memeriksa permohonan dan menyiapkan proses pengadaan.
4. Kepala Biro 2 memeriksa dan memutuskan permohonan.
5. Jika diperlukan persetujuan tingkat lanjut, permohonan diteruskan ke Wakil Rektor 2 (WR2).
6. Setelah disetujui, Unit Logistik memilih supplier dan membuat pembelian.
7. Invoice diterima dan pembayaran diproses oleh Unit Kasir Biro 2, termasuk DP, termin, atau pelunasan.
8. Barang didistribusikan kepada unit penerima.
9. Unit Pemohon dapat memantau status sejak pengajuan hingga barang diterima.

## 3. Aktor dan tanggung jawab

| Aktor | Tanggung jawab utama |
|---|---|
| Unit Pemohon | Membuat permohonan, mengisi detail barang, melaporkan barang rusak bila relevan, melihat status/riwayat, dan mengonfirmasi penerimaan barang. |
| Unit Kerumahtanggaan (KRT) | Memeriksa laporan kerusakan dan mencatat hasil verifikasi barang. |
| Unit Logistik & Inventaris (Biro 2) | Memverifikasi kebutuhan, menindaklanjuti hasil kerusakan, mengelola supplier/pembelian/invoice, dan mendistribusikan barang. |
| Kepala Biro 2 | Mengawasi keseluruhan proses, memeriksa permohonan, memberi approval, dan menentukan apakah approval WR2 diperlukan. Kepala Biro 2 juga dapat melihat fungsi operasional Logistik dan Kasir. |
| Wakil Rektor 2 (WR2) | Memberi approval final bila permohonan membutuhkan persetujuan tingkat lanjut serta melihat laporan pengadaan. WR2 juga dapat membuat pengajuan sebagai pemohon biasa, tetapi tidak boleh melakukan self-approval ketika auth sudah diterapkan. |
| Unit Kasir (Biro 2) | Memproses DP, termin, pelunasan, dan memperbarui status pembayaran invoice. |
| Supplier | Menyediakan barang dan mengirim invoice. Supplier bukan pengguna frontend pada implementasi saat ini. |

## 4. Flow bisnis utama

```mermaid
flowchart TD
    A[Unit Pemohon membuat permohonan] --> B[Permohonan dan detail barang tersimpan]
    B --> C{Alasan terkait barang rusak?}
    C -- Ya --> D[Buat laporan kerusakan]
    D --> E[KRT memverifikasi barang]
    E --> F{Hasil verifikasi rusak?}
    F -- Tidak --> G[Laporan ditutup atau diminta pengecekan ulang]
    F -- Ya --> H[Logistik menindaklanjuti sebagai pengadaan]
    C -- Tidak --> H
    H --> I[Verifikasi Biro 2]
    I --> J{Data lengkap dan layak?}
    J -- Revisi --> K[Dikembalikan ke Unit Pemohon]
    K --> I
    J -- Ditolak --> L[Permohonan selesai dengan status ditolak]
    J -- Layak --> M[Approval Kepala Biro 2]
    M --> N{Disetujui Kepala Biro 2?}
    N -- Tidak --> L
    N -- Ya --> O{Perlu approval WR2?}
    O -- Ya --> P[Approval final WR2]
    P --> Q{Disetujui WR2?}
    Q -- Tidak --> L
    Q -- Ya --> R[Proses pembelian]
    O -- Tidak --> R
    R --> S[Pilih supplier dan buat pembelian]
    S --> T[Terima barang dan invoice]
    T --> U[Kasir memproses pembayaran]
    U --> V{Kewajiban pembayaran selesai?}
    V -- Belum --> U
    V -- Ya --> W[Logistik menyiapkan distribusi]
    W --> X[Barang dikirim ke Unit Pemohon]
    X --> Y[Unit mengonfirmasi penerimaan]
    Y --> Z[Pengadaan selesai]
```

### 4.1 Jalur permohonan biasa

Permohonan yang tidak berasal dari kerusakan langsung masuk ke pemeriksaan Biro 2. Data utama berada pada `permohonan_pengadaan`, sedangkan setiap barang berada pada `detail_barang_pengadaan`.

### 4.2 Jalur penggantian barang rusak

Permohonan penggantian barang rusak harus didukung `laporan_kerusakan`. KRT mencatat pemeriksaan pada `verifikasi_kerusakan`. Hanya hasil yang menyatakan barang rusak yang seharusnya dilanjutkan menjadi proses pengadaan.

**Gap saat ini:** skema belum memiliki foreign key langsung dari `laporan_kerusakan` ke `permohonan_pengadaan`. Hubungan konversi laporan menjadi permohonan belum dapat ditelusuri secara eksplisit di database.

### 4.3 Jalur approval

Satu permohonan dapat mempunyai beberapa record `approval_pengadaan`, tetapi migration membatasi satu approval untuk setiap kombinasi `permohonan_id` dan `approval_level`.

Konvensi target:

- `approval_level = 1`: Kepala Biro 2.
- `approval_level = 2`: Wakil Rektor 2.

Konvensi angka ini belum didefinisikan sebagai enum/constant pada kode dan harus dibuat sebelum API approval diimplementasikan.

### 4.4 Jalur pembelian hingga distribusi

Permohonan yang disetujui dapat mempunyai satu atau lebih record pembelian. Setiap pembelian memilih satu supplier, dapat memiliki beberapa invoice, beberapa distribusi, dan setiap invoice dapat memiliki beberapa pembayaran.

Status pelunasan invoice sebaiknya dihitung dari total pembayaran berhasil dibandingkan dengan `invoice.total`, karena tabel `invoice` saat ini tidak memiliki kolom status.

## 5. Arsitektur sistem

### 5.1 Arsitektur target

```mermaid
flowchart LR
    U[Pengguna melalui browser] --> FE[Vue 3 SPA]
    FE --> R[Vue Router]
    FE --> S[Pinia Store]
    S --> API[HTTP JSON API /api/v1]
    API --> LR[Laravel API Routes]
    LR --> C[Controllers]
    C --> BL[Business Rules / Services]
    BL --> E[Eloquent Models]
    E --> DB[(MySQL si-pengadaan_ukdw)]
    BL --> FS[Storage file invoice/lampiran]
```

### 5.2 Struktur repository

```text
SistemInformasiPengadaanBarangBerbasisWeb/
├── fe_sistem-informasi-pengadaan-barang/   # Vue SPA
│   └── src/
│       ├── router/                         # Route setiap kelompok pengguna
│       ├── pages/                          # Halaman per aktor
│       ├── components/                     # Layout dan komponen UI
│       └── stores/                         # Disiapkan, tetapi masih kosong
├── be_sistem-informasi-pengadaan-barang/   # Laravel API/backend
│   ├── app/Models/                         # Model domain sudah tersedia
│   ├── app/Http/Controllers/               # Controller domain belum tersedia
│   ├── database/migrations/                # Skema domain sudah tersedia
│   └── routes/                             # Saat ini hanya web.php bawaan
└── docs/                                   # Diagram dan dokumentasi sistem
```

### 5.3 Status implementasi aktual

| Lapisan | Status | Keterangan |
|---|---|---|
| UI frontend | Sudah ada | Halaman utama setiap aktor sudah tersedia. |
| Vue Router | Sudah ada | Route Unit Pemohon, KRT, Biro 2, dan WR2 tersedia. |
| Pinia | Sebagian | Store dashboard, anggaran, supplier, dan Pengajuan Masuk Kepala Biro 2 sudah aktif; domain lain belum seluruhnya terintegrasi. |
| Data frontend | Sebagian | Dashboard, monitoring anggaran, data supplier, dan Pengajuan Masuk Kepala Biro 2 memakai API; halaman lain masih dapat memakai data lokal/mock. |
| HTTP client | Sudah ada | Service berbasis `fetch` tersedia untuk request GET, POST, PUT, dan DELETE JSON. |
| Auth frontend | Belum ada, disengaja | Login masih mock dan langsung menuju dashboard Kepala Biro 2. Route guard role dinonaktifkan. |
| Migration MySQL | Sudah ada dan sudah dijalankan | Seluruh migration domain berstatus `Ran` pada database `si-pengadaan_ukdw`. |
| Model Eloquent | Sudah ada | Primary key, fillable, cast, dan relasi dasar sudah dibuat. |
| Laravel API route | Sebagian | `routes/api.php` mengekspos dashboard, anggaran, supplier, dan Pengajuan Masuk Kepala Biro 2 melalui API v1. |
| Controller/service/resource/request | Sebagian | Dashboard, anggaran, CRUD supplier, serta daftar/detail/keputusan Pengajuan Masuk Kepala Biro 2 sudah tersedia; resource transaksi lain belum seluruhnya tersedia. |
| Integrasi frontend–backend | Sebagian | Dashboard, monitoring anggaran, data supplier, dan Pengajuan Masuk Kepala Biro 2 mengambil data melalui Pinia dan HTTP API; halaman lain masih memakai data lokal/mock. |

### 5.4 Implementasi dashboard Kepala Biro 2

- Endpoint aktif: `GET /api/v1/dashboard/kepala-biro-2`.
- Backend menghitung KPI, pipeline, lima permohonan aktif terbaru, dan aktivitas berdasarkan tanggal transaksi dari tabel domain yang tersedia.
- Frontend `/biro2/kepala/dashboard` sudah memakai store `biro2` dan tidak lagi menampilkan angka mock.
- Karena skema belum memiliki unit organisasi, estimasi biaya, SLA, atau audit timestamp, dashboard menampilkan nama pemohon, nilai invoice (bila tersedia), umur pengajuan, dan aktivitas bertanggal sebagai pengganti yang dapat dipertanggungjawabkan.
- Data berumur minimal tiga hari ditandai mendesak sebagai indikator operasional sementara sampai skema SLA resmi tersedia.

### 5.5 Implementasi monitoring anggaran Kepala Biro 2

- Tabel `anggaran_unit` dan model `AnggaranUnit` menyimpan anggaran per kombinasi nama unit dan tahun.
- Endpoint aktif: `GET /api/v1/anggaran`, `POST /api/v1/anggaran`, dan `PUT /api/v1/anggaran/{id}`.
- Seluruh kolom nominal anggaran memakai MySQL `INT UNSIGNED` dan API hanya menerima JSON number integer tanpa `Rp` atau tanda titik.
- Frontend menambahkan awalan `Rp` dan pemisah ribuan secara visual, tetapi payload tetap integer.
- Filter tahun memakai dropdown dari tahun berjalan hingga 2025 dan langsung memuat data ketika pilihan berubah.
- `sisa_anggaran` dihitung sebagai `total_anggaran - realisasi_pembelian`.
- `persentase_penggunaan` dihitung sebagai `(realisasi_pembelian / total_anggaran) * 100`, dibulatkan maksimal dua desimal, dan bernilai 0 ketika total anggaran 0.
- Persentase total lintas unit memakai jumlah realisasi dibagi jumlah anggaran, bukan rata-rata persentase setiap unit.

### 5.6 Implementasi data supplier Kepala Biro 2

- Endpoint aktif: `GET /api/v1/supplier`, `POST /api/v1/supplier`, `PUT /api/v1/supplier/{id}`, dan `DELETE /api/v1/supplier/{id}`.
- ID publik supplier dibuat otomatis dari primary key internal dengan format `SUP-001`, `SUP-002`, dan seterusnya. ID publik maupun internal dilarang pada payload create/update.
- Metadata supplier mencakup nama, nomor telepon, jenis barang, dan alamat. Data contact person tidak digunakan.
- Supplier yang sudah direferensikan oleh pembelian tidak dapat dihapus dan API mengembalikan HTTP 409.
- Frontend memakai konfirmasi sebelum delete. Modal hasil create berwarna hijau, update biru, dan delete merah; seluruhnya menutup otomatis setelah countdown lima detik.

### 5.7 Implementasi Pengajuan Masuk Kepala Biro 2

- Endpoint aktif: `GET /api/v1/permohonan-pengadaan`, `GET /api/v1/permohonan-pengadaan/{id}`, dan `POST /api/v1/permohonan-pengadaan/{id}/approval`.
- Response daftar mengikuti field yang sudah dipakai UI: `id`, `unit`, `tanggal`, `barang`, `qty`, `alasan`, `anggaran`, `prioritas`, `status`, `pendingDi`, `sla`, dan `slaOverdue`. Nilai mesin dan nilai mentah tetap tersedia melalui field pendamping.
- ID tampilan permohonan dihitung otomatis dengan format `PRM-{tahun}-{nomor empat digit}` tanpa mengganti primary key internal.
- Daftar dapat difilter dengan query `q`, `status`, `unit`, `prioritas`, dan `limit`. Metadata response memuat KPI, pilihan filter, aturan SLA, dan maksimal lima permohonan mendesak.
- Prioritas disimpan sebagai nilai mesin `rendah`, `sedang`, atau `tinggi`. SLA dihitung dari `tgl_pengajuan`: rendah 7 hari, sedang 5 hari, dan tinggi 2 hari. Deadline tidak disimpan agar selalu konsisten dengan tanggal dan prioritas.
- Keputusan Kepala Biro 2 menerima `approve`, `tolak`, atau `revisi`. Approval dapat langsung menghasilkan status `disetujui` atau diteruskan menjadi `menunggu_approval_wr2` melalui `perlu_approval_wr2`.
- Setiap keputusan disimpan pada approval level 1 beserta pemberi keputusan, catatan, indikator perlu WR2, dan waktu keputusan. Keputusan ulang pada permohonan yang sudah berpindah tahap ditolak dengan HTTP 409.
- Karena autentikasi backend belum tersedia, `user_id` pada approval sementara boleh `null` agar frontend final tidak perlu meminta identitas tambahan. Setelah auth diterapkan, backend wajib mengambil identity dari sesi terautentikasi dan kolom ini harus kembali diwajibkan.
- Frontend `/biro2/kepala/pengajuan-masuk` sudah terintegrasi melalui store `incoming-request`: daftar, KPI, panel mendesak, pencarian, filter, refresh, detail, approve, dan tolak memakai API tanpa mengubah desain visual atau spesifikasi field halaman.

### 5.8 Data demo Kepala Biro 2

- Seeder `KepalaBiro2DemoSeeder` menyediakan data demo untuk dashboard dan Pengajuan Masuk: sembilan permohonan lintas status/prioritas, detail barang, approval, supplier, pembelian, invoice, pembayaran, dan distribusi.
- Tanggal demo dihitung relatif terhadap hari seeder dijalankan agar KPI hari ini, sisa SLA, overdue, aktivitas, dan pipeline tetap relevan.
- Seeder bersifat idempotent. Menjalankan ulang seeder tidak menduplikasi data dan mengembalikan status permohonan demo ke kondisi awal sehingga aksi Approve/Tolak dapat dicoba kembali.
- Jalankan dengan `php artisan db:seed --class=KepalaBiro2DemoSeeder`. `DatabaseSeeder` juga menjalankannya otomatis pada environment selain production.
- Seluruh akun demo memakai domain email `@demo.sip-ukdw.test` dan password development `password`. Data ini tidak boleh dijalankan pada production.

## 6. Model data dan relasi

```mermaid
erDiagram
    ROLE ||--o{ USERS : memiliki
    USERS ||--o{ PERMOHONAN_PENGADAAN : mengajukan
    PERMOHONAN_PENGADAAN ||--o{ DETAIL_BARANG_PENGADAAN : berisi
    USERS ||--o{ APPROVAL_PENGADAAN : memberikan
    PERMOHONAN_PENGADAAN ||--o{ APPROVAL_PENGADAAN : memperoleh
    USERS ||--o{ LAPORAN_KERUSAKAN : melaporkan
    USERS ||--o{ VERIFIKASI_KERUSAKAN : memverifikasi
    LAPORAN_KERUSAKAN ||--o{ VERIFIKASI_KERUSAKAN : diverifikasi
    PERMOHONAN_PENGADAAN ||--o{ PEMBELIAN : direalisasikan
    SUPPLIER ||--o{ PEMBELIAN : menyediakan
    PEMBELIAN ||--o{ INVOICE : ditagihkan
    INVOICE ||--o{ PEMBAYARAN : dibayar
    PEMBELIAN ||--o{ DISTRIBUSI_BARANG : didistribusikan
```

### 6.1 Tabel domain

| Tabel | Model | Primary key | Foreign key | Kolom utama |
|---|---|---|---|---|
| `role` | `Role` | `role_id` | — | `role_name` |
| `users` | `User` | `user_id` | `role_id → role` | `user_name`, `email`, `password`, `created_at` |
| `permohonan_pengadaan` | `PermohonanPengadaan` | `permohonan_id` | `user_id → users` | `unit_pemohon`, `tgl_pengajuan`, `alasan`, `estimasi_anggaran`, `prioritas`, `permohonan_status` |
| `detail_barang_pengadaan` | `DetailBarangPengadaan` | `detail_id` | `permohonan_id → permohonan_pengadaan` | `nama_barang`, `detail_jumlah`, `spesifikasi` |
| `approval_pengadaan` | `ApprovalPengadaan` | `approval_id` | `permohonan_id`, `user_id` nullable sementara hingga auth tersedia | `approval_level`, `approval_status`, `catatan`, `perlu_approval_wr2`, `diputuskan_pada` |
| `laporan_kerusakan` | `LaporanKerusakan` | `laporan_id` | `user_id → users` | `nama_barang`, `deskripsi`, `tgl_lapor`, `laporan_status` |
| `verifikasi_kerusakan` | `VerifikasiKerusakan` | `verifikasi_id` | `user_id`, `laporan_id` | `hasil`, `catatan`, `verifikasi_tgl` |
| `supplier` | `Supplier` | `supplier_id` | — | `supplier_name`, `alamat`, `no_telp`, `jenis_barang`; kode publik `SUP-xxx` dihitung otomatis |
| `pembelian` | `Pembelian` | `pembelian_id` | `permohonan_id`, `supplier_id` | `tgl_pesan`, `pembelian_status` |
| `invoice` | `Invoice` | `invoice_id` | `pembelian_id → pembelian` | `invoice_nomor`, `tgl`, `total`, `invoice_file` |
| `pembayaran` | `Pembayaran` | `pembayaran_id` | `invoice_id → invoice` | `pembayaran_jenis`, `pembayaran_jumlah`, `pembayaran_tgl`, `pembayaran_status` |
| `distribusi_barang` | `DistribusiBarang` | `distribusi_id` | `pembelian_id → pembelian` | `distribusi_tgl`, `penerima`, `distribusi_status` |
| `anggaran_unit` | `AnggaranUnit` | `anggaran_id` | — | `nama_unit`, `tahun_anggaran`, `total_anggaran`, `total_permohonan`, `total_disetujui`, `realisasi_pembelian`, timestamps |

Tabel Laravel non-domain yang juga tersedia: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, dan `failed_jobs`.

### 6.2 Aturan persistence yang sudah diterapkan

- Semua primary key domain menggunakan `BIGINT` auto-increment dengan nama khusus dari ERD.
- Semua model memakai nama tabel eksplisit bila tidak sesuai pluralisasi Laravel.
- Model ERD lama selain `User` tidak menggunakan timestamps; tabel baru `anggaran_unit` memakai timestamps untuk mencatat perubahan anggaran.
- Nominal `invoice.total` dan `pembayaran.pembayaran_jumlah` memakai `DECIMAL(18,2)`.
- `estimasi_anggaran` permohonan memakai `BIGINT UNSIGNED`; nilai format `Rp` hanya dibentuk pada API resource.
- Nominal pada `anggaran_unit` memakai `INT UNSIGNED`; sisa dan persentase tidak disimpan karena selalu dihitung dari nilai dasarnya.
- Deadline SLA permohonan tidak disimpan dan dihitung dari `tgl_pengajuan` ditambah aturan hari berdasarkan `prioritas`.
- Status masih berupa string dan belum dibatasi enum.
- Detail barang, approval, dan verifikasi dapat terhapus mengikuti parent tertentu sesuai aturan cascade migration.
- User, supplier, pembelian, invoice, dan pembayaran yang sudah direferensikan memakai pembatasan delete untuk menjaga histori.

## 7. Route frontend dan target backend

### 7.1 Catatan penting

Hubungan pada tabel berikut adalah target integrasi, kecuali endpoint dashboard, anggaran, dan supplier Kepala Biro 2 yang sudah aktif. Endpoint dan controller resource lain belum dibuat.

Konvensi API yang disarankan adalah `/api/v1`. Nama final endpoint boleh disesuaikan, tetapi resource dan flow bisnisnya harus tetap sama.

### 7.2 Auth

| Frontend | Fungsi | Target backend | Status |
|---|---|---|---|
| `/login` | Login pengguna | `AuthController`, `User`, `Role` | Belum ada; login frontend masih mock. |
| `/register` | Registrasi akun | `AuthController`, `User`, `Role` | Belum ada. |

Catatan: UI login meminta NIK, tetapi tabel `users` belum memiliki kolom NIK. Jangan mengimplementasikan auth sebelum keputusan identifier login dibuat.

### 7.3 Unit Pemohon

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/unit-pemohon/dashboard` | Ringkasan pengajuan terbaru | `PermohonanPengadaan`, `DetailBarangPengadaan`, `ApprovalPengadaan`, `DistribusiBarang` | `GET /api/v1/dashboard/unit-pemohon` |
| `/unit-pemohon/ajukan-pengadaan` | Membuat permohonan dan detail barang; opsional laporan kerusakan | `PermohonanPengadaan`, `DetailBarangPengadaan`, `LaporanKerusakan` | `POST /api/v1/permohonan-pengadaan` |
| `/unit-pemohon/status-pengajuan` | Status pengajuan aktif dan tahap proses | Seluruh agregat permohonan | `GET /api/v1/permohonan-pengadaan?scope=saya&status=aktif` |
| `/unit-pemohon/riwayat-pengajuan` | Pengajuan selesai/ditolak/dibatalkan | `PermohonanPengadaan` dan turunannya | `GET /api/v1/permohonan-pengadaan?scope=saya&status=riwayat` |
| `/unit-pemohon/status-distribusi` | Melihat dan mengonfirmasi penerimaan | `DistribusiBarang`, `Pembelian`, `DetailBarangPengadaan` | `GET /api/v1/distribusi-barang?scope=saya`; `PATCH /api/v1/distribusi-barang/{id}/terima` |

### 7.4 Unit Kerumahtanggaan (KRT)

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/krt/dashboard` | Ringkasan laporan dan verifikasi | `LaporanKerusakan`, `VerifikasiKerusakan` | `GET /api/v1/dashboard/krt` |
| `/krt/laporan-masuk` | Membaca laporan dan menyimpan hasil pemeriksaan | `LaporanKerusakan`, `VerifikasiKerusakan`, `User` | `GET /api/v1/laporan-kerusakan?status=menunggu_verifikasi`; `POST /api/v1/laporan-kerusakan/{id}/verifikasi` |
| `/krt/riwayat-verifikasi` | Riwayat hasil pemeriksaan | `VerifikasiKerusakan`, `LaporanKerusakan` | `GET /api/v1/verifikasi-kerusakan` |

### 7.5 Kepala Biro 2

Base route: `/biro2/kepala`. Route `/biro2`, `/biro2/dashboard`, dan `/biro2/kepala` sementara diarahkan ke `/biro2/kepala/dashboard`.

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/dashboard` | KPI dan pipeline seluruh pengadaan | Semua model domain | `GET /api/v1/dashboard/kepala-biro-2` |
| `/pengajuan-masuk` | Verifikasi, revisi, approval, atau penolakan | `PermohonanPengadaan`, `DetailBarangPengadaan`, `ApprovalPengadaan`, `User` | `GET /api/v1/permohonan-pengadaan`; `POST /api/v1/permohonan-pengadaan/{id}/approval` |
| `/monitoring-anggaran` | Melihat, membuat, dan memperbarui anggaran per unit/tahun | `AnggaranUnit` | `GET /api/v1/anggaran`; `POST /api/v1/anggaran`; `PUT /api/v1/anggaran/{id}` |
| `/proses-pengadaan` | Melihat pipeline lintas tahap | Agregat permohonan–approval–pembelian–pembayaran–distribusi | `GET /api/v1/permohonan-pengadaan/pipeline` |
| `/pembelian-supplier` | Monitoring pembelian dan supplier | `Pembelian`, `Supplier`, `PermohonanPengadaan` | `/api/v1/pembelian`, `/api/v1/supplier` |
| `/data-supplier` | CRUD supplier, kode publik otomatis, dan proteksi delete | `Supplier` | `GET`, `POST`, `PUT`, `DELETE /api/v1/supplier` |
| `/invoice-pembayaran` | Monitoring invoice dan pembayaran | `Invoice`, `Pembayaran`, `Pembelian`, `Supplier` | `/api/v1/invoice`, `/api/v1/pembayaran` |
| `/distribusi-barang` | Monitoring distribusi | `DistribusiBarang`, `Pembelian`, `DetailBarangPengadaan` | `/api/v1/distribusi-barang` |
| `/laporan-kerusakan` | Monitoring laporan dan hasil KRT | `LaporanKerusakan`, `VerifikasiKerusakan` | `/api/v1/laporan-kerusakan` |
| `/log-aktivitas` | Audit aktivitas | Belum ada model audit | `/api/v1/audit-log` setelah skema audit dibuat |
| `/laporan-pengadaan` | Analitik dan arsip pengadaan | Agregat seluruh model domain | `GET /api/v1/laporan/pengadaan` |
| `/riwayat-pengadaan` | Timeline detail pengadaan | Agregat seluruh model domain | `GET /api/v1/permohonan-pengadaan/{id}/timeline` |

### 7.6 Unit Logistik & Inventaris Biro 2

Base route: `/biro2/logistik`.

| Route frontend | Model backend target |
|---|---|
| `/dashboard` | Agregat `PermohonanPengadaan`, `Pembelian`, `Invoice`, `DistribusiBarang` |
| `/pengajuan-masuk` | `PermohonanPengadaan`, `DetailBarangPengadaan`, `ApprovalPengadaan` |
| `/proses-pengadaan` | Agregat pipeline pengadaan |
| `/pembelian-supplier` | `Pembelian`, `Supplier` |
| `/data-supplier` | `Supplier` |
| `/distribusi-barang` | `DistribusiBarang`, `Pembelian` |
| `/laporan-kerusakan` | `LaporanKerusakan`, `VerifikasiKerusakan` |
| `/riwayat-pengadaan` | Agregat seluruh histori pengadaan |

Target endpoint menggunakan resource yang sama dengan Kepala Biro 2. Perbedaannya nanti berada pada authorization, bukan duplikasi endpoint.

Diagram menempatkan aktivitas menerima/mengunggah invoice pada Unit Logistik. Frontend Logistik saat ini belum mempunyai route invoice khusus; fungsi tersebut baru muncul pada route Kepala Biro 2 dan Kasir. Kepemilikan aksi upload invoice harus dipertahankan pada Logistik ketika route/API dilengkapi, sedangkan Kasir memproses pembayarannya.

### 7.7 Unit Kasir Biro 2

Base route: `/biro2/kasir`.

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/dashboard` | Ringkasan invoice dan pembayaran | `Invoice`, `Pembayaran`, `Pembelian`, `Supplier` | `GET /api/v1/dashboard/kasir` |
| `/invoice-pembayaran` | Melihat invoice dan mencatat pembayaran | `Invoice`, `Pembayaran` | `/api/v1/invoice`, `/api/v1/pembayaran` |
| `/riwayat-pembayaran` | Riwayat transaksi pembayaran | `Pembayaran`, `Invoice`, `Supplier` | `GET /api/v1/pembayaran` |

### 7.8 Wakil Rektor 2

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/wr2/dashboard` | Ringkasan approval final | `ApprovalPengadaan`, `PermohonanPengadaan` | `GET /api/v1/dashboard/wr2` |
| `/wr2/approval-final` | Memutuskan approval level WR2 | `ApprovalPengadaan`, `PermohonanPengadaan`, `User` | `GET /api/v1/permohonan-pengadaan?approval_level=2`; `POST /api/v1/permohonan-pengadaan/{id}/approval` |
| `/wr2/ajukan-pengadaan` | WR2 mengajukan sebagai pemohon | `PermohonanPengadaan`, `DetailBarangPengadaan` | `POST /api/v1/permohonan-pengadaan` |
| `/wr2/pengajuan-saya` | Melihat pengajuan milik WR2 | Agregat permohonan | `GET /api/v1/permohonan-pengadaan?scope=saya` |
| `/wr2/laporan-pengadaan` | Laporan tingkat eksekutif | Agregat seluruh model domain | `GET /api/v1/laporan/pengadaan` |
| `/wr2/riwayat-pengadaan` | Riwayat keputusan dan realisasi | Agregat seluruh model domain | `GET /api/v1/permohonan-pengadaan?status=riwayat` |

## 8. Kontrak status yang harus diseragamkan

Migration menyimpan status sebagai string. Frontend saat ini memakai beberapa variasi label untuk status yang sama. Sebelum API dibuat, backend dan frontend harus menyepakati nilai mesin yang konsisten. Frontend boleh menerjemahkannya menjadi label manusia.

### 8.1 Rekomendasi nilai mesin

| Kolom | Nilai yang disarankan |
|---|---|
| `permohonan_status` | `diajukan`, `menunggu_verifikasi_biro_2`, `revisi_unit_pemohon`, `menunggu_approval_kepala_biro_2`, `menunggu_approval_wr2`, `disetujui`, `ditolak`, `diproses_pembelian`, `selesai`, `dibatalkan` |
| `approval_status` | `menunggu`, `disetujui`, `ditolak`, `revisi` |
| `laporan_status` | `menunggu_verifikasi`, `perlu_pengecekan_ulang`, `terverifikasi_rusak`, `tidak_rusak`, `ditutup` |
| `hasil` verifikasi | `rusak`, `tidak_rusak`, `perlu_pengecekan_ulang` |
| `pembelian_status` | `menunggu_supplier`, `dipesan`, `diproses`, `barang_diterima`, `selesai`, `dibatalkan` |
| `pembayaran_jenis` | `dp`, `termin`, `pelunasan` |
| `pembayaran_status` | `menunggu`, `diproses`, `berhasil`, `gagal` |
| `distribusi_status` | `menunggu_distribusi`, `siap_distribusi`, `dikirim`, `diterima_unit`, `tertunda` |

Contoh: backend mengirim `menunggu_approval_wr2`, sedangkan frontend menampilkan **Pending WR2**. Jangan menyimpan label visual yang berbeda-beda ke database.

## 9. Bentuk agregat data yang dibutuhkan frontend

Halaman status, dashboard, dan laporan tidak cukup menggunakan satu tabel. Endpoint detail permohonan sebaiknya dapat memuat struktur berikut:

```json
{
  "permohonan_id": 1,
  "pemohon": {},
  "detail_barang": [],
  "laporan_kerusakan": null,
  "approval": [],
  "pembelian": [
    {
      "supplier": {},
      "invoice": [
        {
          "pembayaran": []
        }
      ],
      "distribusi": []
    }
  ]
}
```

`laporan_kerusakan` pada contoh tersebut belum dapat diambil melalui relasi langsung sampai gap foreign key laporan–permohonan diselesaikan.

## 10. Gap antara UI, diagram, dan backend

| Area | Kondisi saat ini | Keputusan yang diperlukan |
|---|---|---|
| Nomor referensi | Kode `PRM-{tahun}-{id}` sudah dihitung otomatis untuk Pengajuan Masuk; resource lain masih memakai format tampilan masing-masing. | Tentukan kebutuhan kolom nomor referensi unik hanya bila kode harus independen dari primary key. |
| Login/NIK | Form login memakai NIK, tetapi `users` tidak memiliki kolom NIK. | Tambahkan identifier yang disepakati sebelum auth dibuat. |
| Unit organisasi | Snapshot `unit_pemohon` sudah tersedia pada permohonan, tetapi belum ada tabel master atau FK unit. | Buat desain master unit organisasi dan migrasikan snapshot bila master unit diperlukan. |
| Anggaran/estimasi | Monitoring per unit/tahun memakai `anggaran_unit` dan permohonan sudah memiliki `estimasi_anggaran`; belum ada FK yang mengaitkan keduanya. | Tentukan aturan pembebanan estimasi terhadap anggaran unit. |
| Laporan ke permohonan | Flow mengonversi barang rusak menjadi pengadaan, tetapi tidak ada FK penghubung. | Tambahkan relasi eksplisit atau tabel konversi. |
| Lampiran kerusakan | Form UI meminta foto/lokasi kerusakan; schema tidak menyimpannya. | Tentukan kolom lokasi dan tabel/file lampiran. |
| Supplier | CRUD API aktif dan `jenis_barang` sudah tersedia; master kategori supplier masih berupa daftar aplikasi. | Buat tabel master kategori bila kategori perlu dikelola secara dinamis. |
| Approval | Catatan, indikator perlu WR2, dan waktu keputusan sudah tersedia. Pemberi keputusan sementara nullable karena auth belum aktif. | Ambil identity pemberi keputusan dari auth dan wajibkan kembali `user_id` setelah autentikasi tersedia. |
| Purchase order | UI menyebut PO, harga, dan konfirmasi pembelian; schema pembelian belum memiliki nomor PO atau nilai pembelian. | Tentukan struktur PO dan detail harga. |
| Audit log | Ada halaman Log Aktivitas, tetapi tidak ada tabel audit. | Tentukan strategi audit trail. |
| Kelola user | Use case memberi Kepala Biro 2 fungsi kelola user, tetapi belum ada route/page/controller pengelolaan user. | Tambahkan setelah rancangan auth dan master unit disepakati. |
| Upload invoice oleh Logistik | Diagram memberi Logistik tanggung jawab menerima/mengunggah invoice, tetapi route Logistik untuk invoice belum tersedia. | Tambahkan route Logistik yang memakai resource `Invoice`; Kasir tetap hanya memproses pembayaran. |
| Timestamp | Sebagian besar tabel domain tidak memiliki `created_at`/`updated_at`. | Putuskan apakah histori memerlukan timestamps sebelum API produksi. |
| Pengaturan Biro 2 | Sidebar membentuk link `/pengaturan`, tetapi route/page belum tersedia. | Hapus menu sementara atau buat route/page saat fitur ditentukan. |
| Auth/RBAC | `allowedRoles` sudah ada pada route Biro 2, tetapi guard dinonaktifkan. | Aktifkan setelah backend auth dan identity store tersedia. |

## 11. Aturan implementasi untuk sesi berikutnya

1. Gunakan **MySQL**, bukan SQLite, untuk project ini.
2. Jangan mengklaim frontend sudah terhubung ke backend sebelum API dan service HTTP benar-benar dibuat.
3. Jangan menambahkan endpoint yang melewati urutan approval atau verifikasi kerusakan pada flow di atas.
4. Gunakan model dan nama tabel yang sudah ada; perubahan schema harus melalui migration baru.
5. Jangan menjadikan Kepala Biro 2, Logistik, dan Kasir sebagai tiga backend resource berbeda. Mereka memakai resource domain yang sama dengan hak akses berbeda.
6. Jangan menerapkan self-approval untuk pengajuan yang dibuat WR2 ketika auth sudah aktif.
7. Pisahkan nilai status mesin dari label tampilan frontend.
8. Jangan memakai angka mock dashboard sebagai data bisnis nyata.
9. Ketika menyelesaikan salah satu gap pada bagian 10, perbarui dokumen ini pada commit/perubahan yang sama.
10. Diagram PDF hanya perlu dibaca ulang jika ada permintaan mengubah flow, ada konflik dengan dokumen ini, atau diagram diperbarui.
11. Frontend adalah spesifikasi final. Saat diminta membuat backend untuk suatu fitur, pelajari kondisi frontend yang sudah ada lalu sesuaikan kontrak, field, label, status, dan aksi backend terhadap frontend; jangan mengubah desain, struktur komponen, field, atau alur frontend agar mengikuti rancangan backend yang berbeda.
12. Perubahan kode frontend hanya boleh berupa wiring integrasi yang diperlukan—mengganti mock dengan store/API serta menghubungkan binding data dan action—tanpa mengubah tampilan atau spesifikasi finalnya.
13. Setelah backend fitur baru selesai dan terverifikasi, langsung integrasikan backend tersebut ke frontend terkait dalam pekerjaan yang sama tanpa menunggu permintaan tambahan.

## 12. Urutan pengembangan yang direkomendasikan

1. Selesaikan keputusan schema yang menghambat API: NIK/user identity, unit organisasi, nomor referensi, estimasi biaya, relasi laporan–permohonan, serta metadata approval.
2. Buat `routes/api.php`, Form Request, API Resource, controller, dan service aturan bisnis.
3. Implementasikan endpoint master dan transaksi dasar: user/role, permohonan/detail, kerusakan/verifikasi, approval, supplier/pembelian, invoice/pembayaran, dan distribusi.
4. Pada pekerjaan backend yang sama, buat atau gunakan API client dan Pinia store domain terkait lalu langsung gantikan data mock pada frontend final tanpa mengubah desainnya.
5. Implementasikan auth dan authorization terakhir sesuai rencana project, lalu aktifkan kembali route guard `allowedRoles`.
6. Tambahkan endpoint agregasi dashboard/laporan setelah transaksi utama stabil.
7. Tambahkan audit log dan automated test untuk transisi status serta larangan self-approval.

## 13. Checklist sinkronisasi dokumentasi

Dokumen ini wajib diperbarui bila salah satu hal berikut berubah:

- Aktor atau urutan approval.
- Route frontend.
- Endpoint API.
- Nama tabel, kolom, primary key, foreign key, atau relasi model.
- Nilai status resmi.
- Strategi auth/role.
- Hubungan laporan kerusakan dengan permohonan.
- Struktur pembayaran atau distribusi.
