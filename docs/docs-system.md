# Dokumentasi Sistem Informasi Pengadaan Barang UKDW

> **Status dokumen:** sumber acuan utama untuk implementasi sistem
> **Terakhir diperbarui:** 9 September 2026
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
7. Invoice diterima dan pembayaran diproses oleh Unit Kasir Biro 2, termasuk DP atau pelunasan.
8. Barang didistribusikan kepada unit penerima.
9. Unit Pemohon dapat memantau status sejak pengajuan hingga barang diterima.

## 3. Aktor dan tanggung jawab

| Aktor | Tanggung jawab utama |
|---|---|
| Unit Pemohon | Membuat permohonan, mengisi detail barang, melaporkan barang rusak bila relevan, melihat status/riwayat, dan mengonfirmasi penerimaan barang. |
| Unit Kerumahtanggaan (KRT) | Memeriksa laporan kerusakan dan mencatat hasil verifikasi barang. |
| Unit Logistik & Inventaris (Biro 2) | Memverifikasi kebutuhan, menindaklanjuti hasil kerusakan, mengelola supplier/pembelian/invoice, dan mendistribusikan barang. |
| Kepala Biro 2 | Mengawasi keseluruhan proses, memeriksa permohonan, memberi approval, dan menentukan apakah approval WR2 diperlukan. Kepala Biro 2 juga dapat melihat fungsi operasional Logistik dan Kasir. |
| Wakil Rektor 2 (WR2) | Memberi approval final bila permohonan membutuhkan persetujuan tingkat lanjut serta melihat laporan pengadaan. WR2 juga dapat membuat pengajuan sebagai pemohon biasa, tetapi tidak boleh melakukan self-approval. |
| Unit Kasir (Biro 2) | Menerima/mengunggah invoice supplier, memproses DP atau pelunasan, dan memperbarui status pembayaran invoice. |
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

Relasi `laporan_kerusakan.permohonan_id` ke `permohonan_pengadaan` sudah tersedia melalui migration metadata laporan. Nilai ini menjadi penanda bahwa laporan rusak sudah ditindaklanjuti sebagai permohonan.

### 4.3 Jalur approval

Satu permohonan dapat mempunyai beberapa record `approval_pengadaan`, tetapi migration membatasi satu approval untuk setiap kombinasi `permohonan_id` dan `approval_level`.

Konvensi target:

- `approval_level = 0`: Verifikasi Biro 2 oleh Unit Logistik & Inventaris.
- `approval_level = 1`: Kepala Biro 2.
- `approval_level = 2`: Wakil Rektor 2.

Konvensi angka tersebut tersedia sebagai constant pada model `ApprovalPengadaan`. Verifikasi Logistik memakai level 0 agar tetap dapat disimpan satu kali per permohonan tanpa mengubah level approval Kepala Biro 2 dan WR2.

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
| Pinia | Sebagian | Store dashboard Biro 2, Unit Pemohon, dan WR2, Ajukan Pengadaan, Status/Riwayat Pengajuan dan Status Distribusi Unit Pemohon, anggaran, supplier, Pengajuan Masuk Kepala Biro 2, transaksi pengadaan, distribusi, invoice/pembayaran, audit, laporan kerusakan/verifikasi, arsip pengadaan, serta histori pengadaan sudah tersedia; domain lain belum seluruhnya terintegrasi. |
| Data frontend | Sebagian | Dashboard Biro 2, Unit Pemohon, dan WR2, form Ajukan Pengadaan, Status/Riwayat Pengajuan dan Status Distribusi Unit Pemohon, monitoring anggaran, data supplier, Pengajuan Masuk Kepala Biro 2, monitoring transaksi, invoice/pembayaran, Log Aktivitas, laporan kerusakan, Arsip Pengadaan, dan Laporan Pengadaan memakai API; halaman lain masih dapat memakai data lokal/mock. |
| HTTP client | Sudah ada | Service berbasis `fetch` tersedia untuk request GET, POST, PUT, PATCH, DELETE JSON, serta multipart untuk permohonan baru, lampiran invoice, dan foto laporan kerusakan. |
| Auth frontend | Sudah | Login NIK, registrasi Unit Pemohon, session check, logout, dan route guard berbasis `allowedRoles` sudah terhubung ke API. |
| Auth backend/RBAC | Sudah | Session guard `web`, CSRF, middleware role, ownership scope Unit Pemohon, serta resource home path per role aktif pada `/api/v1`. |
| Migration MySQL | Sudah ada dan sudah dijalankan | Seluruh migration domain berstatus `Ran` pada database `si-pengadaan_ukdw`. |
| Model Eloquent | Sudah ada | Primary key, fillable, cast, dan relasi dasar sudah dibuat. |
| Laravel API route | Sebagian | `routes/api.php` mengekspos dashboard Biro 2, Unit Pemohon, WR2, KRT, dan Kasir, audit log, anggaran, supplier, Pengajuan Masuk Kepala Biro 2, monitoring transaksi, CRUD invoice/pembayaran, laporan kerusakan/verifikasi, laporan/arsip pengadaan, serta histori/timeline pengadaan melalui API v1. |
| Controller/service/resource/request | Sebagian | Dashboard Biro 2, Unit Pemohon, WR2, KRT, dan Kasir, pembuatan permohonan/detail, Status/Riwayat Pengajuan dan Status Distribusi Unit Pemohon, audit log, anggaran, CRUD supplier, Pengajuan Masuk, monitoring pembelian/distribusi, konfirmasi penerimaan, CRUD invoice/pembayaran, laporan kerusakan/verifikasi KRT, agregasi arsip, serta histori dan timeline pengadaan sudah tersedia; domain lain belum seluruhnya tersedia. |
| Integrasi frontend–backend | Sebagian | Dashboard Biro 2, Unit Pemohon, dan WR2, form Ajukan Pengadaan, Status/Riwayat Pengajuan dan Status Distribusi Unit Pemohon, monitoring anggaran, data supplier, Pengajuan Masuk Kepala Biro 2, monitoring transaksi, invoice/pembayaran, Log Aktivitas, Arsip Pengadaan, Laporan Pengadaan, laporan Biro 2, dashboard KRT, antrean KRT, dan riwayat verifikasi mengambil data melalui Pinia dan HTTP API; halaman lain masih memakai data lokal/mock. |

### 5.4 Implementasi dashboard Kepala Biro 2

- Endpoint aktif: `GET /api/v1/dashboard/kepala-biro-2`.
- Backend menghitung KPI, pipeline, lima permohonan aktif terbaru, dan aktivitas berdasarkan tanggal transaksi dari tabel domain yang tersedia.
- Frontend `/biro2/kepala/dashboard` sudah memakai store `biro2` dan tidak lagi menampilkan angka mock.
- Karena skema domain belum memiliki unit organisasi, estimasi biaya, atau SLA, dashboard menampilkan nama pemohon, nilai invoice (bila tersedia), umur pengajuan, dan aktivitas bertanggal sebagai pengganti yang dapat dipertanggungjawabkan.
- Data berumur minimal tiga hari ditandai mendesak sebagai indikator operasional sementara sampai skema SLA resmi tersedia.

### 5.4.1 Implementasi dashboard Wakil Rektor 2

- Endpoint aktif: `GET /api/v1/dashboard/wr2`; parameter query `tahun` opsional untuk mengubah periode agregasi anggaran dan unit.
- Endpoint dilindungi session auth dan middleware role `wakil_rektor_2`.
- Ringkasan antrean mengambil permohonan berstatus `menunggu_approval_wr2` dengan estimasi strictly greater than `Rp100.000.000`; label status lama tetap didukung untuk data legacy.
- `budget_summary` mengelompokkan data tahun terpilih menjadi disetujui, masih dalam alur, dan ditolak/dibatalkan. `unit_spendings` menampilkan empat unit dengan estimasi pengadaan yang telah disetujui.
- Nilai unit memakai `estimasi_anggaran` sebagai proksi karena skema permohonan belum memiliki nilai Purchase Order final; angka antrean tetap diambil dari endpoint Pengajuan Masuk WR2.
- Frontend `/wr2/dashboard` memakai store Pinia `wr2` untuk KPI, ringkasan anggaran, dan pengeluaran unit. Desain halaman serta flow penjelasan tetap dipertahankan, sedangkan data bisnis mock sudah diganti dengan API.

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

- Endpoint aktif: `GET /api/v1/permohonan-pengadaan`, `POST /api/v1/permohonan-pengadaan`, `GET /api/v1/permohonan-pengadaan/{id}`, `GET /api/v1/permohonan-pengadaan/{id}/surat-permintaan-pembelian`, dan `POST /api/v1/permohonan-pengadaan/{id}/approval`.
- Response daftar mengikuti field yang sudah dipakai UI: `id`, `unit`, `tanggal`, `barang`, `qty`, `alasan`, `anggaran`, `prioritas`, `status`, `pendingDi`, `sla`, dan `slaOverdue`. Nilai mesin dan nilai mentah tetap tersedia melalui field pendamping.
- Form submit mengikuti struktur sheet **PP / Surat Permintaan Pembelian**: nomor dan tanggal TOR/Kas Bon/Permintaan, Kode Budget/COA, Nama Kegiatan, Tanggal Dibutuhkan, Tujuan Pengiriman, serta detail `Unit Desc` dan Vendor Rekomendasi User.
- Setelah submit berhasil, backend menghitung subtotal dan estimasi anggaran dari detail, membuat PDF Surat Permintaan Pembelian, menyimpannya pada disk `public`, dan mengembalikan `nomor_surat_permintaan_pembelian` serta `surat_permintaan_pembelian_url`.
- Endpoint PDF memakai response `application/pdf` inline dan dapat diakses pemilik permohonan, Unit Logistik & Inventaris Biro 2, Kepala Biro 2, atau WR2 sesuai boundary route.
- ID tampilan permohonan dihitung otomatis dengan format `PRM-{tahun}-{nomor empat digit}` tanpa mengganti primary key internal.
- Daftar dapat difilter dengan query `q`, `status`, `unit`, dan `prioritas`, serta mendukung `page` dan `limit` dengan metadata `pagination` (`current_page`, `per_page`, `total`, `last_page`, `from`, dan `to`). Metadata response juga memuat KPI, pilihan filter, aturan SLA, dan maksimal tiga permohonan pada antrean Kepala Biro 2 yang belum memiliki keputusan approve atau tolak. Panel tersebut diurutkan dari tanggal pengajuan paling lama.
- Prioritas disimpan sebagai nilai mesin `rendah`, `sedang`, atau `tinggi`, tetapi tidak lagi dipilih oleh pemohon. Backend menghitungnya dari selisih hari ini ke `tanggal_dibutuhkan`: maksimal 2 hari berarti `tinggi`, maksimal 5 hari berarti `sedang`, dan selebihnya `rendah`. SLA tetap memakai aturan rendah 7 hari, sedang 5 hari, dan tinggi 2 hari dari `tgl_pengajuan`; deadline tidak disimpan.
- Unit Logistik & Inventaris menerima `approve`, `tolak`, atau `revisi` hanya pada status `diajukan`/`menunggu_verifikasi_biro_2`. Keputusan `approve` disimpan pada approval level 0 dan wajib meneruskan permohonan ke status `menunggu_approval_kepala_biro_2`.
- Kepala Biro 2 hanya dapat memberi `approve`, `tolak`, atau `revisi` setelah verifikasi Logistik, yaitu pada status `menunggu_approval_kepala_biro_2`. Approval dapat menghasilkan status `disetujui` atau diteruskan menjadi `menunggu_approval_wr2` melalui `perlu_approval_wr2`.
- Setiap keputusan menyimpan level, pemberi keputusan, catatan, indikator perlu WR2, dan waktu keputusan. Keputusan ulang atau keputusan oleh role yang tidak sesuai tahap ditolak dengan HTTP 409.
- Endpoint approval yang dipanggil melalui HTTP selalu mengambil `user_id` pemberi keputusan dari session terautentikasi dan mengabaikan selector identity dari client. Kolom nullable pada schema dipertahankan untuk kompatibilitas record legacy/demo, tetapi approval baru melalui route protected selalu menyimpan actor yang login.
- Frontend `/biro2/kepala/pengajuan-masuk` dan `/biro2/logistik/pengajuan-masuk` memakai halaman serta store `incoming-request` yang sama: daftar server-side 10 baris per halaman, KPI, panel mendesak, pencarian, filter, refresh, detail, approve, dan tolak memakai API tanpa mengubah desain visual atau spesifikasi field halaman. Filter mengembalikan pagination ke halaman pertama, sedangkan panel mendesak dimuat ulang setelah keputusan sehingga item yang sudah memiliki aktivitas approval otomatis tidak lagi ditampilkan.
- Tombol `Lihat Surat` di dalam modal Detail Pengajuan Masuk membuka PDF resmi yang sama untuk role Kepala Biro 2 dan Unit Logistik & Inventaris Biro 2.

### 5.8 Data demo Kepala Biro 2

- Seeder `KepalaBiro2DemoSeeder` menyediakan data demo untuk dashboard, Pengajuan Masuk, laporan kerusakan/KRT, Pembelian & Supplier, histori pengadaan, serta Log Aktivitas: dua belas permohonan lintas status/prioritas, termasuk dua selesai dan satu ditolak untuk histori, detail barang, approval/verifikasi Logistik, tujuh laporan kerusakan, riwayat verifikasi, tiga supplier, empat pembelian nyata, invoice, pembayaran, distribusi, dan dua belas audit log. Satu laporan baru sengaja berstatus `menunggu_verifikasi` agar langsung terlihat pada antrean KRT.
- Tanggal demo dihitung relatif terhadap hari seeder dijalankan agar KPI hari ini, sisa SLA, overdue, aktivitas, dan pipeline tetap relevan.
- Seeder juga membuat empat lampiran PDF demo pada disk `public` di `storage/app/public/demo/` dan menyimpan path relatifnya pada `invoice.invoice_file`. File PDF demo berukuran kecil dan dibuat ulang secara idempotent setiap seeder dijalankan.
- Setiap permohonan demo juga dibuatkan PDF Surat Permintaan Pembelian pada `storage/app/public/procurement-requests/generated/`; path relatifnya disimpan pada `permohonan_pengadaan.surat_permintaan_pembelian_file` dan dapat dibuka dari tabel Pengajuan Masuk.
- Seeder membuat tujuh foto bukti demo pada disk `public` di `storage/app/public/demo/` dan menyiapkan contoh laporan menunggu verifikasi, perlu pengecekan ulang, terverifikasi rusak, tidak rusak, ditutup, serta sudah menjadi permohonan.
- Seeder bersifat idempotent. Menjalankan ulang seeder tidak menduplikasi data dan mengembalikan status permohonan demo ke kondisi awal sehingga aksi Approve/Tolak dapat dicoba kembali.
- Akun `pemohon.fti@demo.sip-ukdw.test` memiliki tiga permohonan FTI yang dipakai endpoint dashboard Unit Pemohon: dua masih menunggu verifikasi Biro 2 dan satu sudah selesai. Kartu **Barang Siap Diterima** bernilai nol karena tidak ada distribusi aktif FTI pada kondisi demo awal.
- Seeder role dipisahkan untuk kebutuhan pengujian per akun. `UnitPemohonDemoSeeder` hanya membuat lima akun Unit Pemohon dengan unit berbeda dan sepuluh permohonan/detail yang masuk ke antrean Biro 2. Seeder ini juga menyiapkan satu supplier demo, empat pembelian, dan empat distribusi agar halaman Status Distribusi dapat langsung diuji pada status siap distribusi, dikirim, dan diterima unit. `KepalaBiro2RoleSeeder`, `UnitLogistikRoleSeeder`, `UnitKasirRoleSeeder`, `WakilRektor2RoleSeeder`, dan `UnitKrtRoleSeeder` masing-masing hanya membuat satu role beserta akun autentikasinya. `AuthenticationDemoSeeder` menjadi orchestrator opsional untuk kelima role privileged tersebut.
- Jalankan `php artisan db:seed --class=UnitPemohonDemoSeeder` untuk akun dan data Unit Pemohon, lalu jalankan seeder role yang diperlukan secara terpisah, misalnya `php artisan db:seed --class=KepalaBiro2RoleSeeder` atau `php artisan db:seed --class=AuthenticationDemoSeeder`. `DatabaseSeeder` pada environment selain production memanggil akun role demo dan `UnitPemohonDemoSeeder`; `KepalaBiro2DemoSeeder` tetap manual untuk fixture transaksi lintas role.
- Kredensial development yang dibuat seeder role: Kepala Biro 2 `9000000001`, WR2 `9000000002`, Logistik `9000000003`, Kasir `9000000004`, dan KRT `9000000005`. Akun Unit Pemohon pada `UnitPemohonDemoSeeder` memakai NIK `9000000101` sampai `9000000105`; seluruh password demo adalah `password`.
- `KepalaBiro2DemoSeeder` tetap dipertahankan sebagai fixture integrasi lintas role untuk mengisi seluruh dashboard dan transaksi demo; seeder tersebut bukan seeder role-terpisah dan dijalankan manual saat membutuhkan fixture lengkap.
- Seluruh akun demo memakai domain email `@demo.sip-ukdw.test`, NIK demo `900000xxxx`, dan password development `password`. Data ini tidak boleh dijalankan pada production.
- Untuk menambahkan data demo laporan masuk KRT secara permanen tanpa seeder, jalankan `php artisan demo:populate-krt` dari backend. Command ini menambahkan 30 laporan (22 aktif), 6 permohonan terkait untuk alur pengadaan, detail barang, foto demo, dan riwayat verifikasi; laporan aktif tidak langsung ditautkan ke permohonan agar tetap menjadi antrean verifikasi KRT. Command tidak dipanggil otomatis oleh `DatabaseSeeder` serta aman dijalankan ulang tanpa menggandakan data.

### 5.9 Implementasi Proses Pengadaan Kepala Biro 2

- Endpoint aktif: `GET /api/v1/permohonan-pengadaan/pipeline`.
- Response memakai struktur `data.stages`. Setiap stage mengembalikan `key`, `label`, `count`, `active`, `urgent`, dan `progressPct`, serta `data.generated_at`.
- Stage permohonan dan approval dihitung dari status mesin `diajukan`, `menunggu_verifikasi_biro_2`, `menunggu_approval_kepala_biro_2`, dan `menunggu_approval_wr2`. Label status lama yang masih tersimpan juga diagregasi.
- Stage proses pembelian menghitung pembelian berstatus aktif dan permohonan yang sudah disetujui tetapi belum memiliki pembelian.
- Stage invoice menghitung invoice yang belum lunas berdasarkan total pembayaran berstatus `berhasil` dibandingkan dengan `invoice.total`. Stage pembayaran menghitung pembayaran berstatus `menunggu` atau `diproses`, sedangkan stage distribusi menghitung distribusi yang masih aktif.
- Permohonan dengan status `selesai` mengisi stage selesai. `urgent` permohonan mengikuti SLA prioritas (jatuh tempo atau tersisa maksimal satu hari), invoice belum lunas ditandai perlu tindakan, dan distribusi terlambat ditandai urgent.
- `progressPct` adalah proporsi jumlah stage terhadap stage dengan antrian terbesar pada response tersebut; nilainya 0 ketika tidak ada antrian. Properti `active` menandai delapan tahap operasional, sementara stage selesai tetap menjadi tahap historis.
- Frontend `/biro2/kepala/proses-pengadaan` dan route bersama Logistik memakai store Pinia `biro2` untuk mengambil endpoint ini. Angka hardcoded pada komponen `Biro2Pipeline` telah diganti dengan data API tanpa mengubah desain final halaman.

### 5.10 Implementasi Pembelian & Supplier Kepala Biro 2

- Endpoint aktif: `GET /api/v1/pembelian`. Endpoint supplier yang dipakai oleh halaman terkait tetap `GET /api/v1/supplier`.
- Response pembelian mengikuti field final UI: `id`, `supplier`, `supplierType`, `barang`, `qty`, `tanggal`, `statusPembelian`, dan `statusPO`. Field mesin `pembelian_id`, `permohonan_id`, kode supplier, serta kode status juga tersedia.
- Daftar menggabungkan transaksi `pembelian` yang belum dibatalkan dengan permohonan berstatus `disetujui` atau `diproses_pembelian` yang belum memiliki transaksi. Baris kedua ditampilkan sebagai Supplier Belum Dipilih dan PO Belum Dibuat agar antrean approval yang siap diproses tetap terlihat.
- KPI `supplier_belum_dipilih` dan `po_belum_dibuat` menghitung antrean tanpa transaksi, `pembelian_berjalan` menghitung status `dipesan`, `diproses`, dan `barang_diterima`, sedangkan `pembelian_selesai` menghitung status `selesai`.
- Schema saat ini belum memiliki nomor PO atau status PO terpisah. Karena itu `statusPO` diturunkan dari `pembelian_status` dan tidak mengklaim adanya nomor PO yang belum disimpan.
- Query mendukung `q`, `status`, `supplier_id`, dan `limit`. Frontend `/biro2/kepala/pembelian-supplier` dan route bersama Logistik memakai store Pinia `pembelian`; angka serta baris mock pada komponen telah diganti dengan API tanpa mengubah desain final.

### 5.11 Implementasi Distribusi Barang Kepala Biro 2

- Endpoint monitoring Kepala Biro 2: `GET /api/v1/distribusi-barang`. Endpoint status Unit Pemohon memakai endpoint yang sama dengan query `scope=saya`; aksi penerimaan tersedia melalui `PATCH /api/v1/distribusi-barang/{id}/terima`. Data diambil dari `DistribusiBarang` beserta relasi `Pembelian`, `Supplier`, `PermohonanPengadaan`, dan `DetailBarangPengadaan`; distribusi dari pembelian yang dibatalkan tidak ditampilkan.
- Response mengikuti field final komponen: `id`, `barang`, `qty`, `unit`, `tanggal`, dan `status`. Field mesin `distribusi_id`, `pembelian_id`, `permohonan_id`, `statusCode`, `tanggal_iso`, kode referensi, supplier, dan indikator `active` juga tersedia.
- Status mesin resmi `menunggu_distribusi`, `siap_distribusi`, `dikirim`, `diterima_unit`, dan `tertunda` dinormalisasi ke label visual yang dipakai frontend. Metadata response menyediakan jumlah per status, jumlah distribusi aktif, total, daftar label status, dan waktu pembentukan response.
- Query mendukung `q`, `status`, dan `limit`. Pencarian dapat menemukan kode `DST`, `PBL`, atau `PRM`, nama barang, supplier, unit pemohon, maupun penerima.
- Frontend `/biro2/kepala/distribusi-barang` dan route bersama Logistik memakai store Pinia `distribusi`; data mock pada `Biro2DistribusiBarang` telah diganti dengan API tanpa mengubah struktur visual halaman. Konfirmasi penerimaan tetap merupakan aksi Unit Pemohon sesuai pembagian aktor dan tidak diaktifkan pada halaman monitoring Kepala Biro 2.

### 5.12 Implementasi Status Distribusi Barang Unit Pemohon

- Endpoint aktif: `GET /api/v1/distribusi-barang?scope=saya` dan `PATCH /api/v1/distribusi-barang/{id}/terima`. Scope `saya` wajib menyelesaikan identity sebagai role **Unit Pemohon** dan membatasi query berdasarkan `permohonan_pengadaan.user_id`, bukan hanya nama unit atau penerima.
- Response memakai field final halaman `/unit-pemohon/status-distribusi`: `id`, `barang`, `jumlah`, `status`, dan `tanggal`. `id` visual memprioritaskan kode permohonan; `distribusi_id`, `permohonan_id`, `permohonan_code`, `qty_value`, `statusCode`, `tanggal_iso`, serta metadata profil dan ringkasan tetap tersedia untuk kebutuhan mesin.
- Distribusi pembelian yang dibatalkan tidak dikembalikan. Status mesin `menunggu_distribusi`, `siap_distribusi`, `dikirim`, `diterima_unit`, dan `tertunda` dinormalisasi ke label yang digunakan halaman. Daftar tetap menampilkan distribusi yang sudah diterima agar riwayat penerimaan terlihat.
- Konfirmasi hanya diizinkan ketika status distribusi `siap_distribusi` atau `dikirim`. Proses dijalankan dalam transaksi, mengubah status menjadi `diterima_unit`, mencatat audit action `receive`, menutup pembelian jika seluruh distribusinya diterima, dan mengubah permohonan menjadi `selesai` setelah seluruh pembelian aktifnya selesai diterima.
- Distribusi milik akun lain, pembelian dibatalkan, status yang tidak dapat dikonfirmasi, akun tanpa unit, dan role selain Unit Pemohon ditolak dengan HTTP 409. Pada route protected, identity sesi selalu diprioritaskan dan selector `user_id`/`email` dari client diabaikan; selector tersebut hanya dipertahankan untuk pemanggilan service/fixture legacy.
- Frontend `/unit-pemohon/status-distribusi` memakai store Pinia `distribusi` untuk mengambil daftar scoped dan mengirim aksi konfirmasi. Data mock dihapus tanpa mengubah layout final, dan status setelah konfirmasi dimuat kembali dari API.

### 5.13 Implementasi Invoice & Pembayaran Kepala Biro 2

- Endpoint aktif: `GET /api/v1/invoice` untuk monitoring invoice dan `GET /api/v1/pembayaran` untuk daftar transaksi pembayaran. Keduanya memakai relasi `Invoice`, `Pembayaran`, `Pembelian`, `Supplier`, `PermohonanPengadaan`, dan `DetailBarangPengadaan`.
- Dashboard Unit Kasir aktif pada `GET /api/v1/dashboard/kasir` dan dapat diakses oleh `unit_kasir` serta `kepala_biro_2`. Response merangkum invoice masuk, antrean DP, antrean pelunasan, pembayaran berhasil bulan berjalan, nominal pembayaran, invoice terbaru yang memerlukan tindakan, status jatuh tempo, jumlah invoice terlambat/jatuh tempo hari ini, serta lima pembayaran terbaru. Daftar invoice dashboard mendukung `page` dan `limit`, dengan `invoice_pagination` sebagai metadata; tanpa parameter daftar tetap kompatibel dengan batas lima baris.
- Unit Kasir dapat mengakses `GET /api/v1/invoice`, `GET /api/v1/pembayaran`, `GET /api/v1/pembelian`, dan `POST /api/v1/invoice`. Saat dipanggil oleh Kasir, daftar pembelian otomatis hanya berisi pembelian nyata yang terhubung ke pengajuan berstatus `disetujui` atau `diproses_pembelian`; pengajuan yang masih menunggu approval tidak muncul dan tetap ditolak oleh validasi server.
- CRUD aktif: `POST /api/v1/invoice`, `PUT /api/v1/invoice/{invoice}`, `DELETE /api/v1/invoice/{invoice}`, serta `POST /api/v1/pembayaran`, `PUT /api/v1/pembayaran/{pembayaran}`, dan `DELETE /api/v1/pembayaran/{pembayaran}`. Upload invoice dapat dilakukan Kepala Biro 2, Logistik, atau Kasir; edit/hapus invoice tetap dibatasi Kepala Biro 2 dan Logistik. Create/update invoice memakai `multipart/form-data`; `tgl` dipakai sebagai tanggal upload invoice, `tgl_jatuh_tempo` wajib diisi dan tidak boleh mendahului tanggal upload, sedangkan `invoice_file` wajib berupa PDF maksimal 3 MB saat create dan opsional saat update untuk mempertahankan lampiran lama. Endpoint `GET /api/v1/invoice/{invoice}/file` menyajikan lampiran PDF.
- File PDF disimpan pada filesystem `public`, sedangkan database hanya menyimpan path relatif. Kolom `invoice.invoice_file` disesuaikan menjadi `VARCHAR(2048)` melalui migration `2026_09_03_000017_adjust_invoice_file_path_length.php`; isi PDF tidak disimpan sebagai binary di database.
- Batas aplikasi adalah `3072 KB` (3 MB). Konfigurasi PHP pada web server harus mengizinkan minimal `upload_max_filesize=4M` dan `post_max_size=5M` agar overhead multipart tidak memotong upload sebelum Laravel melakukan validasi.
- Bukti pembayaran memakai field `pembayaran_file`, wajib diisi saat create dan opsional saat update. File harus PDF valid dengan ukuran maksimal 3 MB, disimpan pada folder `payment-proofs` di disk `public`, dan dapat dibaca melalui `GET /api/v1/pembayaran/{pembayaran}/file`.
- Validasi CRUD mengikuti enum dan relasi schema. Invoice hanya dapat dikaitkan dengan pembelian aktif. Invoice yang sudah memiliki pembayaran tidak dapat dipindahkan ke pembelian lain atau dihapus. Penghapusan pembayaran menghapus satu transaksi pembayaran setelah konfirmasi.
- Status invoice tidak dibaca dari kolom yang tidak tersedia. Backend menghitung pembayaran berhasil per invoice: `0` menjadi **Belum Dibayar**, nilai di bawah `invoice.total` menjadi **Dibayar Sebagian**, dan nilai sama atau lebih besar menjadi **Lunas**.
- Response invoice mengikuti field final UI: `id`, `supplier`, `barang`, `qty`, `total`, `tanggal`, `jatuh_tempo`, `jenis`, dan `status`. Field ISO `tanggal_iso` dan `jatuh_tempo_iso`, nilai mesin, nominal numerik, sisa pembayaran, dan seluruh riwayat `pembayaran` juga tersedia untuk detail.
- Metadata invoice menyediakan KPI sesuai periode invoice yang dipilih, dengan default bulan berjalan: total invoice, invoice yang belum lunas, transaksi DP valid, invoice lunas, total nominal, periode aktif, dan query tanggal. Metadata pembayaran menyediakan total transaksi, nominal pembayaran valid, rekap jenis, dan rekap status.
- Query invoice mendukung `q`, `status`, `periode`, `page`, dan `limit`. Parameter `periode` memakai format `YYYY-MM` dan memfilter berdasarkan `invoice.tgl`. Query pembayaran mendukung `q`, `jenis`, `status`, `invoice_id`, `periode`, `date_from`, `date_to`, `page`, dan `limit`. Kedua response menyediakan metadata `pagination` berisi `current_page`, `per_page`, `total`, `last_page`, `from`, dan `to`; frontend Unit Kasir menampilkan maksimal 10 baris per halaman. Preset periode pembayaran yang didukung adalah `bulan_ini`, `3_bulan_terakhir`, `tahun_YYYY`, `YYYY`, atau `YYYY-MM`; rentang custom memakai `date_from`/`date_to`. Kode `INV`, `PAY`, dan `PBL`, nama barang, supplier, unit, serta nomor invoice dapat dicari.
- Setiap baris pembayaran juga membawa tanggal/status invoice, total invoice yang sudah berhasil dibayar dan sisanya, tanggal/status pembelian, tautan lampiran invoice, nomor urut transaksi, serta `riwayat_pembayaran` per invoice. Karena schema saat ini belum menyimpan actor pada tabel `pembayaran`, `petugas_kasir` dikembalikan `null` dan `petugas_kasir_available` bernilai `false`; actor pencatatan tetap tersimpan pada audit log.
- Frontend `/biro2/kasir/dashboard` memakai store `kasir-dashboard` untuk memuat KPI dan daftar invoice dari endpoint dashboard; tanggal jatuh tempo ditampilkan sebagai tanggal absolut sekaligus status relatif seperti **Hari ini**, **Besok**, atau **Terlambat**, dan tabel invoice memakai pagination 10 baris. Frontend `/biro2/kasir/riwayat-pembayaran` memakai store `payment-history` untuk memuat data API, filter pencarian/jenis/status/periode, ringkasan, detail invoice/pembelian, dan riwayat pembayaran tanpa data mock.
- Modal `Tambah Pembayaran` pada halaman Invoice & Pembayaran menyediakan input bukti PDF dengan keterangan format dan batas ukuran yang sama seperti upload invoice. Saat edit, lampiran lama dipertahankan jika file baru tidak dipilih.

### 5.14 Implementasi Laporan Kerusakan dan Antrean KRT

- Endpoint laporan aktif: `GET /api/v1/laporan-kerusakan`, detail `GET /api/v1/laporan-kerusakan/{id}`, dan pembuatan laporan `POST /api/v1/laporan-kerusakan` dengan multipart foto JPG/JPEG/PNG maksimal 5 MB.
- Setiap laporan baru langsung disimpan dengan status mesin `menunggu_verifikasi` dan `diteruskan_ke_krt_at`, sehingga otomatis muncul pada antrean `GET /api/v1/laporan-kerusakan?status=aktif` milik KRT. Endpoint `POST /api/v1/laporan-kerusakan/{id}/teruskan-krt` tersedia untuk meneruskan ulang laporan yang masih berada pada tahap pengajuan/pengecekan.
- KRT menyimpan pemeriksaan melalui `POST /api/v1/laporan-kerusakan/{id}/verifikasi` dengan hasil `rusak`, `tidak_rusak`, atau `perlu_pengecekan_ulang`. Riwayat pada `GET /api/v1/verifikasi-kerusakan` hanya menampilkan hasil `rusak` dan `tidak_rusak`; hasil `perlu_pengecekan_ulang` tetap berada di antrean laporan masuk KRT. Ringkasan dashboard tersedia pada `GET /api/v1/dashboard/krt`.
- Dashboard KRT juga menyediakan agregasi berbasis `permohonan_pengadaan` melalui `data.request_summary` dan `data.recent_requests`. Permohonan hanya masuk agregasi ini bila alasan mengindikasikan penggantian barang rusak, memiliki relasi `laporan_kerusakan`, dan laporan tersebut sudah mempunyai `diteruskan_ke_krt_at` sebagai penanda penerusan Biro 2. Kontrak lama `data.summary` dan `data.recent_reports` tetap dikembalikan untuk kompatibilitas halaman KRT yang sudah ada.
- Halaman `/krt/dashboard` memuat endpoint dashboard tersebut melalui store KRT; antrean `/krt/laporan-masuk` memakai endpoint khusus KRT yang hanya mengembalikan laporan aktif yang sudah diteruskan ke KRT dan belum menjadi permohonan, sedangkan detail laporan diambil melalui endpoint detail KRT.
- Foto bukti disimpan pada filesystem `public`, database menyimpan path relatif pada `foto_file`, dan `GET /api/v1/laporan-kerusakan/{id}/foto` menyajikan file tersebut.
- Migration `2026_09_03_000018_add_damage_report_metadata.php` menambahkan `unit_pelapor`, `lokasi`, `urgensi`, `foto_file`, `permohonan_id`, dan `diteruskan_ke_krt_at`. Relasi laporan ke permohonan kini dapat ditelusuri untuk status **Jadi Permohonan**.
- Pada route protected, `user_id` laporan dan verifikasi diambil dari sesi terautentikasi sehingga client tidak dapat mengaku sebagai akun lain. Pemanggilan service/fixture legacy masih dapat memakai selector untuk menjaga kompatibilitas data demo.
- Frontend Biro 2, dashboard KRT, halaman Laporan Masuk KRT, dan Riwayat Verifikasi KRT memakai store `krt`. Halaman Laporan Masuk melakukan refresh berkala agar laporan baru muncul tanpa membuka ulang halaman. Form Unit Pemohon untuk alasan penggantian barang rusak juga menyimpan laporan melalui endpoint ini.
- Frontend `/biro2/kepala/invoice-pembayaran` dan route invoice Kasir memakai store Pinia `invoice`; angka serta baris mock pada `Biro2InvoicePembayaran` telah diganti dengan API tanpa mengubah struktur visual. Halaman menyediakan filter bulan/tahun berdasarkan tanggal upload invoice, tombol `Upload Invoice` membuka modal create/update invoice dengan field tanggal upload, tanggal jatuh tempo, dan input PDF, detail invoice memuat modal create/update pembayaran, lampiran dapat dibuka sebagai PDF, dan setiap delete memakai modal konfirmasi. Middleware backend membatasi ownership transaksi: upload invoice dapat dilakukan Kepala/Logistik/Kasir, edit/hapus invoice oleh Kepala/Logistik, sedangkan pembayaran diproses Kepala/Kasir.

### 5.15 Implementasi Log Aktivitas Kepala Biro 2

- Endpoint aktif: `GET /api/v1/audit-log`. Response memakai `data` berisi aktivitas terbaru dan `meta` berisi ringkasan total, jumlah hari ini, status berhasil/gagal, daftar modul, daftar aksi, serta waktu response.
- Migration `2026_09_03_000019_create_audit_log_table.php` membuat tabel `audit_log` append-only dengan snapshot aktor, modul, aksi, referensi, detail, status, metadata request, dan `created_at`. Request HTTP terautentikasi mengisi `user_id` dari session; nullable tetap dipertahankan untuk aktivitas sistem/legacy.
- Kontrak item mengikuti final component `Biro2AuditAktivitas`: `actor`, `action`, `detail`, `reference`, dan `time`, dengan field mesin `audit_id`, `module_code`, `action_code`, `status_code`, serta `event_at` untuk kebutuhan filter dan histori.
- Query mendukung `q`, `module`, `action`, `status`, `periode`, `date_from`, `date_to`, dan `limit`. Default halaman Log Aktivitas adalah delapan event terbaru. Audit log tidak menyediakan update/delete agar jejak histori tidak diubah.
- Pencatatan otomatis sudah dipasang pada approval permohonan, laporan kerusakan dan verifikasi/forward KRT, CRUD invoice, CRUD pembayaran, serta CRUD supplier dan anggaran. Aktivitas HTTP menyimpan user session bila tersedia, sementara snapshot aktor menjaga histori tetap terbaca.
- Frontend `/biro2/kepala/log-aktivitas` memakai store Pinia `audit`; mock timeline pada `Biro2AuditAktivitas` telah diganti dengan API tanpa mengubah struktur visual final.

### 5.16 Implementasi Arsip Pengadaan Kepala Biro 2

- Endpoint aktif: `GET /api/v1/laporan/pengadaan`. Endpoint mengagregasikan permohonan, detail barang, approval, pembelian, supplier, invoice, pembayaran, dan distribusi tanpa menambahkan tabel laporan terpisah.
- Response `data` mengikuti field yang digunakan page final: `id`, `unit`, `barang`, `supplier`, `total_realisasi`, `status`, dan `tglSelesai`. Field mesin untuk nominal, kategori, status, tahun, distribusi, dan timeline siklus juga tersedia.
- Metadata response menyediakan empat KPI, tren terhadap tahun sebelumnya, lima unit dengan nilai terbesar, proporsi kategori, tren realisasi bulanan, daftar tahun/kategori/status, serta pagination. Filter yang didukung adalah `q`, `tahun`, `kategori`, `status`, `page`, dan `per_page`.
- Nilai realisasi memakai jumlah invoice bila tersedia dan memakai `estimasi_anggaran` sebagai fallback untuk permohonan yang belum memiliki invoice. Anggaran disetujui dihitung dari status `disetujui`, `diproses_pembelian`, dan `selesai`; jumlah item selesai hanya berasal dari status `selesai`.
- Schema belum memiliki kategori pada detail barang. Karena itu kategori laporan diturunkan dari `supplier.jenis_barang`, dengan fallback `Lainnya`; daftar kategori tetap menyertakan kategori yang dipakai page final tanpa mengubah schema domain.
- Status tampilan dipisahkan dari status mesin: `selesai` menjadi **Selesai**, `ditolak` menjadi **Ditolak**, `dibatalkan` menjadi **Ditutup**, tahap menunggu/revisi menjadi **Pending**, dan `disetujui`/`diproses_pembelian` menjadi **Dalam Proses**.
- Frontend `/biro2/kepala/laporan-pengadaan` memakai store Pinia `laporanPengadaan`; KPI, grafik, tabel tahun berjalan, dan pagination sudah mengambil data API tanpa mengubah desain visual final. Tombol Export Arsip belum diberi endpoint baru karena kontrak dokumentasi saat ini hanya menetapkan endpoint analitik JSON.

### 5.17 Implementasi Laporan Pengadaan Kepala Biro 2

- Sidebar membedakan `/biro2/kepala/laporan-pengadaan` sebagai **Arsip Pengadaan** dan `/biro2/kepala/riwayat-pengadaan` sebagai **Laporan Pengadaan**. Halaman laporan memakai endpoint histori yang sama untuk menampilkan siklus final pengadaan.
- Endpoint aktif: `GET /api/v1/riwayat-pengadaan`. Secara default endpoint hanya mengambil permohonan berstatus final `selesai`, `arsip`, `dibatalkan`, atau `ditolak`; status `dibatalkan` ditampilkan sebagai **Ditutup** agar sesuai label final UI.
- Query mendukung `q`, `tahun`, `kategori`, `status`, `page`, dan `per_page`. Pencarian meliputi ID permohonan, unit, alasan, barang, nama supplier, dan jenis barang. Metadata menyediakan ringkasan status, pilihan filter dinamis, serta pagination.
- Response daftar mengikuti field final page: `id`, `unit`, `barang`, `anggaran`, `supplier`, `distribusi`, `tglSelesai`, dan `status`, serta menyediakan field mesin pendamping untuk ID internal, kategori, status, nominal, dan tanggal ISO.
- Detail siklus tersedia melalui `GET /api/v1/permohonan-pengadaan/{id}/timeline`. Backend membangun delapan tahap dari `tgl_pengajuan`, approval Biro 2/WR2, pembelian, invoice dan penerimaan barang, pembayaran lunas, distribusi, hingga status akhir. Tahap yang belum tercatat dikembalikan sebagai `done: false` dengan tanggal kosong, bukan tanggal mock.
- Kategori laporan diturunkan dari `supplier.jenis_barang` karena tabel detail barang belum mempunyai kolom kategori; permohonan tanpa supplier memakai kategori `Lainnya`. Tanggal selesai untuk status `selesai`/`arsip` diambil dari aktivitas realisasi terakhir, sedangkan status ditolak/ditutup memakai keputusan approval terakhir.
- Frontend `/biro2/kepala/riwayat-pengadaan` memakai store Pinia `riwayatPengadaan`; filter, pagination, tabel, dan modal detail timeline mengambil API tanpa mengubah desain final. Tombol Export Laporan belum diberi endpoint baru karena docs belum menetapkan format/kontrak ekspor.

### 5.18 Implementasi Dashboard Unit Pemohon

- Endpoint aktif: `GET /api/v1/dashboard/unit-pemohon`. Response menyediakan `profile`, `summary`, `recent_requests`, `capabilities`, dan `generated_at` sesuai kebutuhan dashboard final Unit Pemohon.
- `summary` menghitung permohonan aktif, permohonan yang masih menunggu verifikasi Biro 2, approval yang diputuskan pada bulan berjalan, serta distribusi dengan status `siap_distribusi` atau `dikirim` yang siap diterima unit. Permohonan final tidak dihitung sebagai aktif.
- `recent_requests` dibatasi lima permohonan terbaru milik user yang sama dan memuat ID publik, barang, kuantitas, tanggal, status visual, tahap mesin, pihak yang sedang menindaklanjuti, SLA, dan status pembelian/distribusi bila sudah tersedia.
- Scope data menggunakan foreign key `permohonan_pengadaan.user_id`, bukan hanya snapshot `unit_pemohon`, sehingga permohonan Unit Pemohon mengalir ke antrean Biro 2 melalui record domain yang sama tanpa mencampur data unit lain.
- Endpoint dashboard memakai identity akun yang sedang login dan otomatis membatasi data ke `users.user_id`. Fallback akun demo hanya tersedia pada pemanggilan service/fixture legacy, bukan pada route protected.
- Frontend `/unit-pemohon/dashboard` memakai store Pinia `unitPemohon` untuk mengambil KPI, profil unit, dan tabel status melalui API tanpa mengubah desain final. Data demo dan pengujian tersedia pada `UnitPemohonDemoSeeder`, `KepalaBiro2DemoSeeder`, serta `UnitPemohonDashboardTest`.

### 5.19 Implementasi Ajukan Pengadaan Unit Pemohon

- Endpoint aktif: `POST /api/v1/permohonan-pengadaan`. Endpoint menerima multipart form agar detail barang dan lampiran dapat dikirim dari form final `/unit-pemohon/ajukan-pengadaan`.
- Field utama yang divalidasi adalah nomor/tanggal TOR-Kas Bon-Permintaan, `kode_budget_coa`, `nama_kegiatan`, `tanggal_dibutuhkan`, `tujuan_pengiriman`, `alasan`, `catatan`, `detail_barang`, dan `lampiran_file`. `tgl_pengajuan` mengikuti tanggal TOR/Kas Bon/Permintaan, sedangkan prioritas dihitung otomatis dari tanggal hari ini ke `tanggal_dibutuhkan`. Detail menyimpan nama barang, jumlah, `unit_desc`, satuan, spesifikasi, harga satuan, rekomendasi vendor, dan catatan barang.
- `estimasi_anggaran` tidak diterima dari client. Backend menghitungnya dari jumlah dikalikan harga satuan setiap detail, lalu menyimpan permohonan dengan status mesin `diajukan` agar masuk ke antrean verifikasi Biro 2.
- Submit yang berhasil langsung menghasilkan PDF Surat Permintaan Pembelian berdasarkan struktur sheet PP. Subtotal per detail dan total pada PDF dihitung ulang oleh backend; file dapat dibuka melalui `GET /api/v1/permohonan-pengadaan/{id}/surat-permintaan-pembelian`.
- Identity Unit Pemohon memakai `users.user_id` dan `users.unit_pemohon`. Field unit pada payload dilarang dan unit permohonan selalu disalin dari identity akun, sehingga satu akun hanya mempunyai satu unit dan data dashboard tidak tercampur dengan akun lain. `users.unit_pemohon` diberi unique index melalui migration.
- Route protected mengambil identity akun dari session dan mengabaikan selector `user_id`/`email` serta field unit dari client. Role unit pemohon ditentukan dari identity akun dan unit permohonan selalu disalin dari identity akun sehingga satu akun tetap terikat pada satu unit.
- Lampiran tambahan mengikuti spesifikasi UI: PDF, DOC, DOCX, atau ZIP dengan ukuran maksimal 10 MB. File disimpan pada disk `public` di folder `procurement-requests` dan dapat dibaca melalui `GET /api/v1/permohonan-pengadaan/{id}/lampiran`; PDF Surat Permintaan Pembelian disimpan pada path terpisah.
- Bila alasan adalah **Penggantian barang rusak**, frontend mengirim permohonan terlebih dahulu lalu meneruskan laporan ke `POST /api/v1/laporan-kerusakan` dengan `permohonan_id`. Backend memastikan laporan berasal dari user yang sama dan mengganti unit laporan dengan unit canonical permohonan sebelum meneruskannya ke antrean KRT.
- Seeder `UnitPemohonDemoSeeder` dan seeder role Biro 2 dipisahkan. Jalankan Unit Pemohon terlebih dahulu agar permohonan terlihat pada antrean Biro 2, kemudian jalankan seeder akun role yang diperlukan.

### 5.20 Implementasi Status Pengajuan Unit Pemohon

- Endpoint aktif: `GET /api/v1/permohonan-pengadaan?scope=saya&status=aktif`. Endpoint memakai resource permohonan yang sama dengan Pengajuan Masuk Biro 2, tetapi ketika `scope=saya` data dibatasi berdasarkan `permohonan_pengadaan.user_id` milik identity Unit Pemohon.
- Filter `status=aktif` mengecualikan status final `selesai`, `ditolak`, `dibatalkan`, `arsip`, dan `ditutup`. Filter `status=riwayat` tersedia untuk kontrak halaman Riwayat Pengajuan; `q` mencari ID permohonan, alasan, unit, nama pengaju, dan nama barang.
- Setiap baris mengembalikan field yang dipakai tabel final (`id`, `barang`, `total_item`, `tanggal`, `status`, `pendingDi`, dan `estimasi`) serta field pendamping untuk detail: status mesin, SLA, approval, catatan Biro 2, seluruh `detail_barang`, laporan kerusakan terkait, pembelian aktif, dan distribusi aktif.
- Status mesin diterjemahkan ke label visual page: tahap pengajuan menjadi **Menunggu Verifikasi**, **Pending Kepala Biro**, **Pending WR2**, atau **Revisi Diminta**; tahap realisasi menjadi **Disetujui**, **Diproses Pembelian**, **Siap Distribusi**, atau **Dikirim**. Permohonan yang distribusinya sudah diterima unit ditampilkan sebagai **Selesai**.
- Metadata response menyediakan `profile`, `summary`, total hasil, batas data, status aktif, daftar label status, query, dan `generated_at`. Data hanya mengambil permohonan milik akun yang dipilih; permohonan akun Unit Pemohon lain tidak ikut dihitung.
- Route protected memakai identity akun dari session dan mengabaikan selector `user_id` atau `email` dari client. Selector tetap tersedia hanya untuk pemanggilan service/fixture legacy.
- Frontend `/unit-pemohon/status-pengajuan` memakai store `unitPemohon` untuk memuat endpoint tersebut saat halaman dibuka, menyaring pencarian menggunakan data API, dan menampilkan detail barang/laporan aktual pada modal tanpa mengubah layout final. Identity demo dipertahankan di store saat berpindah halaman agar akun tidak kembali tercampur dengan fallback FTI.

### 5.21 Implementasi Riwayat Pengajuan Unit Pemohon

- Endpoint aktif: `GET /api/v1/permohonan-pengadaan?scope=saya&status=riwayat`. Endpoint menggunakan service status yang sama agar aturan identity dan scope tetap konsisten dengan halaman Status Pengajuan.
- Response hanya mengambil permohonan final milik akun Unit Pemohon yang dipilih, yaitu `selesai`, `ditolak`, `dibatalkan`, `arsip`, atau `ditutup`. Status mesin tetap dikirim melalui `status_code`, sedangkan `status` menjadi label visual **Selesai**, **Ditolak**, **Dibatalkan**, **Arsip**, atau **Ditutup**.
- Setiap baris menyediakan kontrak tabel riwayat (`id`, `tanggal`, `barang`, `total_item`, `estimasi`, `status`, dan `alasan`) serta agregat detail permohonan untuk kebutuhan tampilan lanjutan. Query `q` dan `limit` tetap tersedia pada endpoint yang sama.
- Filter periode pada halaman menggunakan `tanggal_iso` dari API sehingga bulan/tahun yang muncul mengikuti data aktual, bukan daftar tanggal mock. Tombol Export PDF belum diberi endpoint baru karena format ekspor belum ditetapkan pada requirement.
- Frontend `/unit-pemohon/riwayat-pengajuan` memakai store `unitPemohon` untuk memuat riwayat dari API, melakukan filter status/periode/pencarian terhadap data aktual, dan mempertahankan identity demo antar navigasi.

### 5.22 Implementasi Authentication dan Role-Based Access

- Identifier login yang dipilih mengikuti frontend final, yaitu `users.nik`. Migration `2026_09_08_000023_add_nik_to_users_table.php` menambahkan kolom NIK nullable untuk kompatibilitas data lama dan unique index; registrasi baru tetap wajib mengirim NIK unik.
- Endpoint aktif: `GET /api/v1/auth/csrf-cookie`, `POST /api/v1/auth/register`, `POST /api/v1/auth/login`, `GET /api/v1/auth/me`, dan `POST /api/v1/auth/logout`.
- Auth memakai session guard Laravel `web`, bukan token di local storage. Request mutasi dari frontend mengambil CSRF token terlebih dahulu, mengirim cookie session dengan `credentials: include`, dan menyertakan header `X-CSRF-TOKEN`.
- Registrasi publik hanya membuat role **Unit Pemohon**. Role Kepala Biro 2, Unit Logistik & Inventaris, Unit Kasir, WR2, dan Unit KRT diberikan melalui seeder/administrative flow; payload registrasi tidak dapat memilih atau menaikkan role.
- Kode role backend yang menjadi kontrak route adalah `kepala_biro_2`, `unit_logistik_inventaris`, `unit_kasir`, `wakil_rektor_2`, `unit_krt`, dan `unit_pemohon`. Middleware `role` mengembalikan HTTP 401 untuk sesi yang belum login dan HTTP 403 untuk role yang tidak diizinkan.
- Semua route domain pada `routes/api.php` berada di balik `web` + `auth` dan middleware role. Endpoint pemohon/WR2 juga memaksa scope milik akun yang sedang login; detail permohonan menolak akses lintas akun. WR2 dapat membuat permohonan, tetapi tidak dapat melakukan self-approval.
- Hak akses ringkas: Kepala Biro 2 mengelola seluruh monitoring dan approval level 1; Logistik mengelola pipeline, melakukan verifikasi pengajuan level 0 sebelum diteruskan ke Kepala Biro 2, serta mengelola pembelian, supplier, invoice, distribusi, dan laporan kerusakan; Kasir mengelola pembayaran; WR2 melihat pengajuan sendiri dan memberi approval final; KRT memverifikasi kerusakan; Unit Pemohon membuat permohonan/laporan kerusakan, melihat status milik sendiri, dan mengonfirmasi penerimaan.
- Frontend `auth` store mengonsumsi resource user (`role_code`, `permissions`, `home_path`) dan router mengarahkan akun ke dashboard sesuai role serta menolak route yang tidak ada pada `allowedRoles`.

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
    USERS ||--o{ AUDIT_LOG : menghasilkan
```

### 6.1 Tabel domain

| Tabel | Model | Primary key | Foreign key | Kolom utama |
|---|---|---|---|---|
| `role` | `Role` | `role_id` | — | `role_name`, `kode_unit`, `urutan`, `aktif` |
| `users` | `User` | `user_id` | `role_id → role` | `user_name`, `nik`, `unit_pemohon`, `email`, `password`, `created_at` |
| `permohonan_pengadaan` | `PermohonanPengadaan` | `permohonan_id` | `user_id → users` | `nama_pengaju`, `unit_pemohon`, `tgl_pengajuan`, `alasan`, metadata TOR/COA/kegiatan/kebutuhan/pengiriman, `catatan`, `estimasi_anggaran`, `prioritas`, `lampiran_file`, `surat_permintaan_pembelian_file`, `permohonan_status` |
| `detail_barang_pengadaan` | `DetailBarangPengadaan` | `detail_id` | `permohonan_id → permohonan_pengadaan` | `nama_barang`, `detail_jumlah`, `unit_desc`, `satuan`, `harga_satuan`, `spesifikasi`, `vendor_rekomendasi_user`, `catatan` |
| `approval_pengadaan` | `ApprovalPengadaan` | `approval_id` | `permohonan_id`, `user_id` nullable untuk record legacy | `approval_level`, `approval_status`, `catatan`, `perlu_approval_wr2`, `diputuskan_pada` |
| `laporan_kerusakan` | `LaporanKerusakan` | `laporan_id` | `user_id → users`, `permohonan_id` nullable → `permohonan_pengadaan` | `unit_pelapor`, `nama_barang`, `lokasi`, `deskripsi`, `tgl_lapor`, `urgensi`, `foto_file`, `laporan_status`, `diteruskan_ke_krt_at` |
| `verifikasi_kerusakan` | `VerifikasiKerusakan` | `verifikasi_id` | `user_id`, `laporan_id` | `hasil`, `catatan`, `verifikasi_tgl` |
| `supplier` | `Supplier` | `supplier_id` | — | `supplier_name`, `alamat`, `no_telp`, `jenis_barang`; kode publik `SUP-xxx` dihitung otomatis |
| `pembelian` | `Pembelian` | `pembelian_id` | `permohonan_id`, `supplier_id` | `tgl_pesan`, `pembelian_status` |
| `invoice` | `Invoice` | `invoice_id` | `pembelian_id → pembelian` | `invoice_nomor`, `tgl` (tanggal upload), `tgl_jatuh_tempo`, `total`, `invoice_file` |
| `pembayaran` | `Pembayaran` | `pembayaran_id` | `invoice_id → invoice` | `pembayaran_jenis`, `pembayaran_jumlah`, `pembayaran_tgl`, `pembayaran_status`, `pembayaran_file` |
| `distribusi_barang` | `DistribusiBarang` | `distribusi_id` | `pembelian_id → pembelian` | `distribusi_tgl`, `penerima`, `distribusi_status` |
| `anggaran_unit` | `AnggaranUnit` | `anggaran_id` | — | `nama_unit`, `tahun_anggaran`, `total_anggaran`, `total_permohonan`, `total_disetujui`, `realisasi_pembelian`, timestamps |
| `audit_log` | `AuditLog` | `audit_id` | `user_id nullable -> users` | `actor_name`, `actor_role`, `module`, `action`, `action_label`, `reference`, `description`, `status`, `ip_address`, `user_agent`, `event_key`, `created_at` |

Tabel Laravel non-domain yang juga tersedia: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, dan `failed_jobs`.

### 6.2 Aturan persistence yang sudah diterapkan

- Semua primary key domain menggunakan `BIGINT` auto-increment dengan nama khusus dari ERD.
- `users.nik` adalah identifier login yang nullable untuk baris legacy, memiliki unique index, dan wajib diisi oleh registrasi akun baru.
- Tabel `role` menyimpan role akses aplikasi dan katalog unit organisasi; baris katalog unit ditandai dengan `kode_unit` yang tidak null, sedangkan `role_name` menjadi nama unit yang ditampilkan.
- Semua model memakai nama tabel eksplisit bila tidak sesuai pluralisasi Laravel.
- Model ERD lama selain `User` tidak menggunakan timestamps; `anggaran_unit` memakai timestamps untuk mencatat perubahan anggaran, sedangkan `audit_log` hanya mencatat `created_at`.
- Nominal `invoice.total` dan `pembayaran.pembayaran_jumlah` memakai `DECIMAL(18,2)`.
- `estimasi_anggaran` permohonan memakai `BIGINT UNSIGNED`; nilai format `Rp` hanya dibentuk pada API resource.
- Identity akun Unit Pemohon disimpan pada `users.unit_pemohon` sebagai string nullable dengan unique index; `permohonan_pengadaan.unit_pemohon` menyimpan snapshot unit saat permohonan dibuat.
- Metadata Surat Permintaan Pembelian disimpan terstruktur pada `permohonan_pengadaan`: `nama_pengaju`, `nomor_tor_kas_bon_permintaan`, `tanggal_tor_kas_bon_permintaan`, `kode_budget_coa`, `nama_kegiatan`, `tanggal_dibutuhkan`, dan `tujuan_pengiriman`. Detail barang menyimpan `unit_desc`, `satuan`, `harga_satuan`, `vendor_rekomendasi_user`, dan `catatan`. Estimasi serta subtotal PDF dihitung dari detail, bukan dari nilai client.
- Lampiran form pengajuan menggunakan path relatif pada disk `public`; endpoint file hanya membaca file yang tersimpan dan validasi form membatasi PDF/DOC/DOCX/ZIP maksimal 10 MB.
- Invoice menyimpan tanggal upload pada `invoice.tgl` dan tanggal jatuh tempo pada `invoice.tgl_jatuh_tempo`; tanggal jatuh tempo wajib sama atau setelah tanggal upload dan dipakai untuk indikator jatuh tempo pada dashboard Unit Kasir.
- Lampiran invoice memakai `invoice.invoice_file`, sedangkan bukti pembayaran memakai `pembayaran.pembayaran_file`; keduanya hanya menyimpan path relatif pada database dan file PDF maksimal 3 MB pada disk `public`.
- PDF Surat Permintaan Pembelian dibuat otomatis saat permohonan baru berhasil disimpan. File disimpan terpisah dari lampiran tambahan pada `permohonan_pengadaan.surat_permintaan_pembelian_file`, sehingga lampiran user tidak tertimpa.
- Nominal pada `anggaran_unit` memakai `INT UNSIGNED`; sisa dan persentase tidak disimpan karena selalu dihitung dari nilai dasarnya.
- Deadline SLA permohonan tidak disimpan dan dihitung dari `tgl_pengajuan` ditambah aturan hari berdasarkan prioritas otomatis dari tanggal kebutuhan.
- `audit_log` hanya memiliki `created_at` dan diperlakukan append-only; `event_key` dipakai untuk idempotensi data demo.
- Status masih berupa string dan belum dibatasi enum.
- Detail barang, approval, dan verifikasi dapat terhapus mengikuti parent tertentu sesuai aturan cascade migration.
- User, supplier, pembelian, invoice, dan pembayaran yang sudah direferensikan memakai pembatasan delete untuk menjaga histori.

## 7. Route frontend dan target backend

### 7.1 Catatan penting

Hubungan pada tabel berikut adalah target integrasi, kecuali endpoint dashboard Biro 2 dan Unit Pemohon, pipeline proses pengadaan, anggaran, supplier, transaksi pengadaan, invoice/pembayaran, laporan kerusakan/verifikasi, audit log, dan laporan/arsip pengadaan yang sudah aktif. Resource lain tetap menjadi target pengembangan berikutnya.

Konvensi API yang disarankan adalah `/api/v1`. Nama final endpoint boleh disesuaikan, tetapi resource dan flow bisnisnya harus tetap sama.

### 7.2 Auth

| Frontend | Fungsi | Target backend | Status |
|---|---|---|---|
| `/login` | Login pengguna memakai NIK | `POST /api/v1/auth/login`, `GET /api/v1/auth/me` | Sudah aktif; session guard `web` dan audit login. |
| `/register` | Registrasi akun Unit Pemohon | `POST /api/v1/auth/register` | Sudah aktif; role privileged tidak dapat dipilih dari form publik. |

Catatan: NIK disimpan pada `users.nik` dengan unique index. Endpoint `GET /api/v1/auth/csrf-cookie` menyiapkan CSRF untuk request mutasi; `POST /api/v1/auth/logout` menghapus session.

### 7.3 Unit Pemohon

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/unit-pemohon/dashboard` | Ringkasan pengajuan terbaru | `PermohonanPengadaan`, `DetailBarangPengadaan`, `ApprovalPengadaan`, `DistribusiBarang` | `GET /api/v1/dashboard/unit-pemohon` |
| `/unit-pemohon/ajukan-pengadaan` | Membuat permohonan mengikuti field Surat Permintaan Pembelian dan detail barang; PDF dibuat otomatis; opsional laporan kerusakan | `PermohonanPengadaan`, `DetailBarangPengadaan`, `LaporanKerusakan` | `POST /api/v1/permohonan-pengadaan`; `GET /api/v1/permohonan-pengadaan/{id}/surat-permintaan-pembelian`; `POST /api/v1/laporan-kerusakan` bila alasan penggantian barang rusak |
| `/unit-pemohon/status-pengajuan` | Status pengajuan aktif dan tahap proses | Seluruh agregat permohonan | `GET /api/v1/permohonan-pengadaan?scope=saya&status=aktif` |
| `/unit-pemohon/riwayat-pengajuan` | Pengajuan selesai/ditolak/dibatalkan | `PermohonanPengadaan` dan turunannya | `GET /api/v1/permohonan-pengadaan?scope=saya&status=riwayat` |
| `/unit-pemohon/status-distribusi` | Melihat dan mengonfirmasi penerimaan | `DistribusiBarang`, `Pembelian`, `DetailBarangPengadaan` | `GET /api/v1/distribusi-barang?scope=saya`; `PATCH /api/v1/distribusi-barang/{id}/terima` |

### 7.4 Unit Kerumahtanggaan (KRT)

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/krt/dashboard` | Ringkasan laporan dan verifikasi | `LaporanKerusakan`, `VerifikasiKerusakan` | `GET /api/v1/dashboard/krt` |
| `/krt/laporan-masuk` | Membaca detail laporan masuk dan menyimpan hasil pemeriksaan | `LaporanKerusakan`, `VerifikasiKerusakan`, `PermohonanPengadaan`, `User` | `GET /api/v1/krt/laporan-masuk`; `GET /api/v1/krt/laporan-masuk/{id}`; `POST /api/v1/laporan-kerusakan/{id}/verifikasi` |
| `/krt/riwayat-verifikasi` | Riwayat hasil pemeriksaan | `VerifikasiKerusakan`, `LaporanKerusakan` | `GET /api/v1/verifikasi-kerusakan` |

### 7.5 Kepala Biro 2

Base route: `/biro2/kepala`. Route `/biro2`, `/biro2/dashboard`, dan `/biro2/kepala` sementara diarahkan ke `/biro2/kepala/dashboard`.

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/dashboard` | KPI dan pipeline seluruh pengadaan | Semua model domain | `GET /api/v1/dashboard/kepala-biro-2` |
| `/pengajuan-masuk` | Melihat surat melalui aksi `Lihat Surat`, verifikasi, revisi, approval, atau penolakan | `PermohonanPengadaan`, `DetailBarangPengadaan`, `ApprovalPengadaan`, `User` | `GET /api/v1/permohonan-pengadaan`; `GET /api/v1/permohonan-pengadaan/{id}/surat-permintaan-pembelian`; `POST /api/v1/permohonan-pengadaan/{id}/approval` |
| `/monitoring-anggaran` | Melihat, membuat, dan memperbarui anggaran per unit/tahun | `AnggaranUnit` | `GET /api/v1/anggaran`; `POST /api/v1/anggaran`; `PUT /api/v1/anggaran/{id}` |
| `/proses-pengadaan` | Melihat pipeline lintas tahap | Agregat permohonan–approval–pembelian–pembayaran–distribusi | `GET /api/v1/permohonan-pengadaan/pipeline` |
| `/pembelian-supplier` | Monitoring pembelian dan supplier | `Pembelian`, `Supplier`, `PermohonanPengadaan` | `/api/v1/pembelian`, `/api/v1/supplier` |
| `/data-supplier` | CRUD supplier, kode publik otomatis, dan proteksi delete | `Supplier` | `GET`, `POST`, `PUT`, `DELETE /api/v1/supplier` |
| `/invoice-pembayaran` | Monitoring invoice dan pembayaran | `Invoice`, `Pembayaran`, `Pembelian`, `Supplier` | `/api/v1/invoice`, `/api/v1/pembayaran` |
| `/distribusi-barang` | Monitoring distribusi | `DistribusiBarang`, `Pembelian`, `DetailBarangPengadaan` | `/api/v1/distribusi-barang` |
| `/laporan-kerusakan` | Monitoring laporan dan hasil KRT | `LaporanKerusakan`, `VerifikasiKerusakan` | `GET /api/v1/laporan-kerusakan`; `GET /api/v1/laporan-kerusakan/{id}`; `GET /api/v1/laporan-kerusakan/{id}/foto` |
| `/log-aktivitas` | Audit aktivitas | `AuditLog` | `GET /api/v1/audit-log` |
| `/laporan-pengadaan` | Analitik dan arsip pengadaan | Agregat seluruh model domain | `GET /api/v1/laporan/pengadaan` |
| `/riwayat-pengadaan` | Timeline detail pengadaan | Agregat seluruh model domain | `GET /api/v1/permohonan-pengadaan/{id}/timeline` |

### 7.6 Unit Logistik & Inventaris Biro 2

Base route: `/biro2/logistik`.

| Route frontend | Model backend target |
|---|---|
| `/dashboard` | Agregat `PermohonanPengadaan`, `Pembelian`, `Invoice`, `DistribusiBarang` |
| `/pengajuan-masuk` | `PermohonanPengadaan`, `DetailBarangPengadaan`, `ApprovalPengadaan`; melihat PDF Surat PP |
| `/proses-pengadaan` | Agregat pipeline pengadaan |
| `/pembelian-supplier` | `Pembelian`, `Supplier` |
| `/data-supplier` | `Supplier` |
| `/distribusi-barang` | `DistribusiBarang`, `Pembelian` |
| `/laporan-kerusakan` | `LaporanKerusakan`, `VerifikasiKerusakan` |
| `/riwayat-pengadaan` | Agregat seluruh histori pengadaan |

Target endpoint menggunakan resource yang sama dengan Kepala Biro 2. Pada `pengajuan-masuk`, Logistik hanya boleh memproses verifikasi Biro 2 (level 0); setelah lolos, permohonan masuk ke antrean approval Kepala Biro 2 (level 1). Perbedaan ini berada pada authorization dan transisi status, bukan duplikasi endpoint.

Diagram menempatkan aktivitas menerima/mengunggah invoice pada Unit Logistik. Backend juga menyediakan aksi upload invoice untuk Unit Kasir pada halaman Invoice & Pembayaran; Kasir tetap memproses pembayaran, sedangkan pembelian pada form invoice dibatasi pada pengajuan yang sudah disetujui.

### 7.7 Unit Kasir Biro 2

Base route: `/biro2/kasir`.

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/dashboard` | Ringkasan invoice, pembayaran, dan jatuh tempo | `Invoice`, `Pembayaran`, `Pembelian`, `Supplier` | `GET /api/v1/dashboard/kasir` |
| `/invoice-pembayaran` | Melihat invoice, mengunggah invoice, dan mencatat pembayaran | `Invoice`, `Pembayaran`, `Pembelian` | `GET/POST /api/v1/invoice`, `/api/v1/pembayaran`, `GET /api/v1/pembelian` |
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
| `pembayaran_jenis` | `dp`, `pelunasan` |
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

`laporan_kerusakan` pada contoh tersebut kini dapat diambil melalui relasi `laporan_kerusakan.permohonan_id` pada endpoint detail permohonan setelah migration metadata laporan diterapkan.

## 10. Gap antara UI, diagram, dan backend

| Area | Kondisi saat ini | Keputusan yang diperlukan |
|---|---|---|
| Nomor referensi | Kode `PRM-{tahun}-{id}` sudah dihitung otomatis untuk Pengajuan Masuk; resource lain masih memakai format tampilan masing-masing. | Tentukan kebutuhan kolom nomor referensi unik hanya bila kode harus independen dari primary key. |
| Login/NIK | Form login dan backend memakai `users.nik`; migration menambahkan unique index dan registrasi baru mewajibkan NIK unik. | — |
| Unit organisasi | Katalog unit disimpan pada `role` melalui `kode_unit`, `role_name`, `urutan`, dan `aktif`. Identity satu akun-satu unit tetap disimpan pada `users.unit_pemohon`, sedangkan permohonan menyimpan snapshot `unit_pemohon`. | Tambahkan FK ke katalog unit bila snapshot unit perlu dinormalisasi pada tahap berikutnya. |
| Anggaran/estimasi | Monitoring per unit/tahun memakai `anggaran_unit` dan permohonan sudah memiliki `estimasi_anggaran`; belum ada FK yang mengaitkan keduanya. | Tentukan aturan pembebanan estimasi terhadap anggaran unit. |
| Laporan ke permohonan | `laporan_kerusakan.permohonan_id` sudah menyimpan hubungan laporan rusak dengan permohonan tindak lanjut. | Implementasikan aksi konversi permohonan bila form bisnisnya sudah ditentukan. |
| Lampiran kerusakan | `lokasi`, `urgensi`, dan `foto_file` sudah disimpan melalui migration metadata laporan. | Tambahkan pengaturan lanjutan lampiran bila kebutuhan file berubah. |
| Supplier | CRUD API aktif dan `jenis_barang` sudah tersedia; master kategori supplier masih berupa daftar aplikasi. | Buat tabel master kategori bila kategori perlu dikelola secara dinamis. |
| Approval | Verifikasi Logistik level 0, approval Kepala Biro 2 level 1, approval WR2 level 2, catatan, indikator perlu WR2, waktu keputusan, dan identity session untuk approval HTTP sudah tersedia. Record legacy masih dapat memiliki actor nullable. | Backfill record legacy bila seluruh histori lama harus memiliki user actor. |
| Purchase order | UI menyebut PO, harga, dan konfirmasi pembelian; schema pembelian belum memiliki nomor PO atau nilai pembelian. | Tentukan struktur PO dan detail harga. |
| Audit log | Tabel, model, service, endpoint, seeder, wiring frontend, dan identity session sudah aktif. | Tambahkan halaman kelola user bila kebutuhan administrasi user jadi scope. |
| Kelola user | Use case memberi Kepala Biro 2 fungsi kelola user, tetapi belum ada route/page/controller pengelolaan user. | Tambahkan setelah rancangan auth dan master unit disepakati. |
| Upload invoice oleh Logistik/Kasir | Backend route/resource invoice sudah dapat diakses Logistik dan Kasir untuk menerima serta mengunggah invoice; frontend Logistik belum memiliki route invoice khusus, sedangkan route Kasir sudah memakai halaman invoice/pembayaran. | Tambahkan route/page frontend Logistik bila fungsi invoice perlu ditampilkan di sidebar Logistik. |
| Surat Permintaan Pembelian | Field sheet PP sudah dipetakan ke schema/form; PDF dibuat otomatis saat submit, disimpan terpisah, dan ditampilkan melalui tombol `Lihat Surat` di dalam modal Detail Pengajuan Masuk. Heading PDF memakai logo UKDW vector tanpa background dengan identitas institusi terpusat. | Selesai untuk template sheet PP yang diberikan; perubahan format template berikutnya perlu memperbarui renderer PDF. |
| Timestamp | Sebagian besar tabel domain tidak memiliki `created_at`/`updated_at`. | Putuskan apakah histori memerlukan timestamps sebelum API produksi. |
| Pengaturan Biro 2 | Sidebar membentuk link `/pengaturan`, tetapi route/page belum tersedia. | Hapus menu sementara atau buat route/page saat fitur ditentukan. |
| Auth/RBAC | Session auth, CSRF, middleware role, ownership scope, dan guard `allowedRoles` sudah aktif. | Tambahkan administrative flow kelola akun bila dibutuhkan; registrasi publik tetap Unit Pemohon. |

## 11. Aturan implementasi untuk sesi berikutnya

1. Gunakan **MySQL**, bukan SQLite, untuk project ini.
2. Jangan mengklaim frontend sudah terhubung ke backend sebelum API dan service HTTP benar-benar dibuat.
3. Jangan menambahkan endpoint yang melewati urutan approval atau verifikasi kerusakan pada flow di atas.
4. Gunakan model dan nama tabel yang sudah ada; perubahan schema harus melalui migration baru.
5. Jangan menjadikan Kepala Biro 2, Logistik, dan Kasir sebagai tiga backend resource berbeda. Mereka memakai resource domain yang sama dengan hak akses berbeda.
6. Jangan menerapkan self-approval untuk pengajuan yang dibuat WR2.
7. Pisahkan nilai status mesin dari label tampilan frontend.
8. Jangan memakai angka mock dashboard sebagai data bisnis nyata.
9. Ketika menyelesaikan salah satu gap pada bagian 10, perbarui dokumen ini pada commit/perubahan yang sama.
10. Diagram PDF hanya perlu dibaca ulang jika ada permintaan mengubah flow, ada konflik dengan dokumen ini, atau diagram diperbarui.
11. Frontend adalah spesifikasi final. Saat diminta membuat backend untuk suatu fitur, pelajari kondisi frontend yang sudah ada lalu sesuaikan kontrak, field, label, status, dan aksi backend terhadap frontend; jangan mengubah desain, struktur komponen, field, atau alur frontend agar mengikuti rancangan backend yang berbeda.
12. Perubahan kode frontend hanya boleh berupa wiring integrasi yang diperlukan—mengganti mock dengan store/API serta menghubungkan binding data dan action—tanpa mengubah tampilan atau spesifikasi finalnya.
13. Setelah backend fitur baru selesai dan terverifikasi, langsung integrasikan backend tersebut ke frontend terkait dalam pekerjaan yang sama tanpa menunggu permintaan tambahan.

## 12. Urutan pengembangan yang direkomendasikan

1. Selesaikan keputusan schema lanjutan yang menghambat API: unit organisasi, nomor referensi, estimasi biaya, relasi laporan–permohonan, serta metadata approval legacy.
2. Buat `routes/api.php`, Form Request, API Resource, controller, dan service aturan bisnis.
3. Implementasikan endpoint master dan transaksi dasar: user/role, permohonan/detail, kerusakan/verifikasi, approval, supplier/pembelian, invoice/pembayaran, dan distribusi.
4. Pada pekerjaan backend yang sama, buat atau gunakan API client dan Pinia store domain terkait lalu langsung gantikan data mock pada frontend final tanpa mengubah desainnya.
5. Pertahankan auth, authorization, dan route guard `allowedRoles` sebagai boundary seluruh endpoint; perluas hanya bila role atau halaman baru ditambahkan.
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
