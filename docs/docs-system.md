# Dokumentasi Sistem Informasi Pengadaan Barang UKDW

> **Status dokumen:** sumber acuan utama untuk implementasi sistem
> **Terakhir diperbarui:** 5 September 2026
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

Relasi `laporan_kerusakan.permohonan_id` ke `permohonan_pengadaan` sudah tersedia melalui migration metadata laporan. Nilai ini menjadi penanda bahwa laporan rusak sudah ditindaklanjuti sebagai permohonan.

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
| Pinia | Sebagian | Store dashboard Biro 2 dan Unit Pemohon, Ajukan Pengadaan, Status/Riwayat Pengajuan dan Status Distribusi Unit Pemohon, anggaran, supplier, Pengajuan Masuk Kepala Biro 2, transaksi pengadaan, distribusi, invoice/pembayaran, audit, laporan kerusakan/verifikasi, arsip pengadaan, serta histori pengadaan sudah tersedia; domain lain belum seluruhnya terintegrasi. |
| Data frontend | Sebagian | Dashboard Biro 2 dan Unit Pemohon, form Ajukan Pengadaan, Status/Riwayat Pengajuan dan Status Distribusi Unit Pemohon, monitoring anggaran, data supplier, Pengajuan Masuk Kepala Biro 2, monitoring transaksi, invoice/pembayaran, Log Aktivitas, laporan kerusakan, Arsip Pengadaan, dan Laporan Pengadaan memakai API; halaman lain masih dapat memakai data lokal/mock. |
| HTTP client | Sudah ada | Service berbasis `fetch` tersedia untuk request GET, POST, PUT, PATCH, DELETE JSON, serta multipart untuk permohonan baru, lampiran invoice, dan foto laporan kerusakan. |
| Auth frontend | Belum ada, disengaja | Login masih mock dan langsung menuju dashboard Kepala Biro 2. Route guard role dinonaktifkan. |
| Migration MySQL | Sudah ada dan sudah dijalankan | Seluruh migration domain berstatus `Ran` pada database `si-pengadaan_ukdw`. |
| Model Eloquent | Sudah ada | Primary key, fillable, cast, dan relasi dasar sudah dibuat. |
| Laravel API route | Sebagian | `routes/api.php` mengekspos dashboard Biro 2 dan Unit Pemohon, audit log, anggaran, supplier, Pengajuan Masuk Kepala Biro 2, monitoring transaksi, CRUD invoice/pembayaran, laporan kerusakan/verifikasi, laporan/arsip pengadaan, serta histori/timeline pengadaan melalui API v1. |
| Controller/service/resource/request | Sebagian | Dashboard Biro 2 dan Unit Pemohon, pembuatan permohonan/detail, Status/Riwayat Pengajuan dan Status Distribusi Unit Pemohon, audit log, anggaran, CRUD supplier, Pengajuan Masuk, monitoring pembelian/distribusi, konfirmasi penerimaan, CRUD invoice/pembayaran, laporan kerusakan/verifikasi KRT, agregasi arsip, serta histori dan timeline pengadaan sudah tersedia; domain lain belum seluruhnya tersedia. |
| Integrasi frontend–backend | Sebagian | Dashboard Biro 2 dan Unit Pemohon, form Ajukan Pengadaan, Status/Riwayat Pengajuan dan Status Distribusi Unit Pemohon, monitoring anggaran, data supplier, Pengajuan Masuk Kepala Biro 2, monitoring transaksi, invoice/pembayaran, Log Aktivitas, Arsip Pengadaan, Laporan Pengadaan, laporan Biro 2, dashboard KRT, antrean KRT, dan riwayat verifikasi mengambil data melalui Pinia dan HTTP API; halaman lain masih memakai data lokal/mock. |

### 5.4 Implementasi dashboard Kepala Biro 2

- Endpoint aktif: `GET /api/v1/dashboard/kepala-biro-2`.
- Backend menghitung KPI, pipeline, lima permohonan aktif terbaru, dan aktivitas berdasarkan tanggal transaksi dari tabel domain yang tersedia.
- Frontend `/biro2/kepala/dashboard` sudah memakai store `biro2` dan tidak lagi menampilkan angka mock.
- Karena skema domain belum memiliki unit organisasi, estimasi biaya, atau SLA, dashboard menampilkan nama pemohon, nilai invoice (bila tersedia), umur pengajuan, dan aktivitas bertanggal sebagai pengganti yang dapat dipertanggungjawabkan.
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

- Endpoint aktif: `GET /api/v1/permohonan-pengadaan`, `POST /api/v1/permohonan-pengadaan`, `GET /api/v1/permohonan-pengadaan/{id}`, dan `POST /api/v1/permohonan-pengadaan/{id}/approval`.
- Response daftar mengikuti field yang sudah dipakai UI: `id`, `unit`, `tanggal`, `barang`, `qty`, `alasan`, `anggaran`, `prioritas`, `status`, `pendingDi`, `sla`, dan `slaOverdue`. Nilai mesin dan nilai mentah tetap tersedia melalui field pendamping.
- ID tampilan permohonan dihitung otomatis dengan format `PRM-{tahun}-{nomor empat digit}` tanpa mengganti primary key internal.
- Daftar dapat difilter dengan query `q`, `status`, `unit`, `prioritas`, dan `limit`. Metadata response memuat KPI, pilihan filter, aturan SLA, dan maksimal lima permohonan mendesak.
- Prioritas disimpan sebagai nilai mesin `rendah`, `sedang`, atau `tinggi`. SLA dihitung dari `tgl_pengajuan`: rendah 7 hari, sedang 5 hari, dan tinggi 2 hari. Deadline tidak disimpan agar selalu konsisten dengan tanggal dan prioritas.
- Keputusan Kepala Biro 2 menerima `approve`, `tolak`, atau `revisi`. Approval dapat langsung menghasilkan status `disetujui` atau diteruskan menjadi `menunggu_approval_wr2` melalui `perlu_approval_wr2`.
- Setiap keputusan disimpan pada approval level 1 beserta pemberi keputusan, catatan, indikator perlu WR2, dan waktu keputusan. Keputusan ulang pada permohonan yang sudah berpindah tahap ditolak dengan HTTP 409.
- Karena autentikasi backend belum tersedia, `user_id` pada approval sementara boleh `null` agar frontend final tidak perlu meminta identitas tambahan. Setelah auth diterapkan, backend wajib mengambil identity dari sesi terautentikasi dan kolom ini harus kembali diwajibkan.
- Frontend `/biro2/kepala/pengajuan-masuk` sudah terintegrasi melalui store `incoming-request`: daftar, KPI, panel mendesak, pencarian, filter, refresh, detail, approve, dan tolak memakai API tanpa mengubah desain visual atau spesifikasi field halaman.

### 5.8 Data demo Kepala Biro 2

- Seeder `KepalaBiro2DemoSeeder` menyediakan data demo untuk dashboard, Pengajuan Masuk, laporan kerusakan/KRT, Pembelian & Supplier, histori pengadaan, serta Log Aktivitas: dua belas permohonan lintas status/prioritas, termasuk dua selesai dan satu ditolak untuk histori, detail barang, approval, tujuh laporan kerusakan, riwayat verifikasi, tiga supplier, empat pembelian nyata, invoice, pembayaran, distribusi, dan dua belas audit log. Satu laporan baru sengaja berstatus `menunggu_verifikasi` agar langsung terlihat pada antrean KRT.
- Tanggal demo dihitung relatif terhadap hari seeder dijalankan agar KPI hari ini, sisa SLA, overdue, aktivitas, dan pipeline tetap relevan.
- Seeder juga membuat empat lampiran PDF demo pada disk `public` di `storage/app/public/demo/` dan menyimpan path relatifnya pada `invoice.invoice_file`. File PDF demo berukuran kecil dan dibuat ulang secara idempotent setiap seeder dijalankan.
- Seeder membuat tujuh foto bukti demo pada disk `public` di `storage/app/public/demo/` dan menyiapkan contoh laporan menunggu verifikasi, perlu pengecekan ulang, terverifikasi rusak, tidak rusak, ditutup, serta sudah menjadi permohonan.
- Seeder bersifat idempotent. Menjalankan ulang seeder tidak menduplikasi data dan mengembalikan status permohonan demo ke kondisi awal sehingga aksi Approve/Tolak dapat dicoba kembali.
- Akun `pemohon.fti@demo.sip-ukdw.test` memiliki tiga permohonan FTI yang dipakai endpoint dashboard Unit Pemohon: dua masih menunggu verifikasi Biro 2 dan satu sudah selesai. Kartu **Barang Siap Diterima** bernilai nol karena tidak ada distribusi aktif FTI pada kondisi demo awal.
- Seeder role dipisahkan untuk kebutuhan pengujian per akun. `UnitPemohonDemoSeeder` hanya membuat lima akun Unit Pemohon dengan unit berbeda dan sepuluh permohonan/detail yang masuk ke antrean Biro 2. Seeder ini juga menyiapkan satu supplier demo, empat pembelian, dan empat distribusi agar halaman Status Distribusi dapat langsung diuji pada status siap distribusi, dikirim, dan diterima unit. `KepalaBiro2RoleSeeder` hanya membuat role dan akun Kepala Biro 2 tanpa membuat data permohonan atau akun role lain.
- Jalankan seeder Unit Pemohon dengan `php artisan db:seed --class=UnitPemohonDemoSeeder`, lalu jalankan `php artisan db:seed --class=KepalaBiro2RoleSeeder` bila akun Kepala Biro 2 juga diperlukan. `DatabaseSeeder` pada environment selain production saat ini hanya memanggil `UnitPemohonDemoSeeder`.
- `KepalaBiro2DemoSeeder` tetap dipertahankan sebagai fixture integrasi lintas role untuk mengisi seluruh dashboard dan transaksi demo; seeder tersebut bukan seeder role-terpisah dan dijalankan manual saat membutuhkan fixture lengkap.
- Seluruh akun demo memakai domain email `@demo.sip-ukdw.test` dan password development `password`. Data ini tidak boleh dijalankan pada production.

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

### 5.21 Implementasi Status Distribusi Barang Unit Pemohon

- Endpoint aktif: `GET /api/v1/distribusi-barang?scope=saya` dan `PATCH /api/v1/distribusi-barang/{id}/terima`. Scope `saya` wajib menyelesaikan identity sebagai role **Unit Pemohon** dan membatasi query berdasarkan `permohonan_pengadaan.user_id`, bukan hanya nama unit atau penerima.
- Response memakai field final halaman `/unit-pemohon/status-distribusi`: `id`, `barang`, `jumlah`, `status`, dan `tanggal`. `id` visual memprioritaskan kode permohonan; `distribusi_id`, `permohonan_id`, `permohonan_code`, `qty_value`, `statusCode`, `tanggal_iso`, serta metadata profil dan ringkasan tetap tersedia untuk kebutuhan mesin.
- Distribusi pembelian yang dibatalkan tidak dikembalikan. Status mesin `menunggu_distribusi`, `siap_distribusi`, `dikirim`, `diterima_unit`, dan `tertunda` dinormalisasi ke label yang digunakan halaman. Daftar tetap menampilkan distribusi yang sudah diterima agar riwayat penerimaan terlihat.
- Konfirmasi hanya diizinkan ketika status distribusi `siap_distribusi` atau `dikirim`. Proses dijalankan dalam transaksi, mengubah status menjadi `diterima_unit`, mencatat audit action `receive`, menutup pembelian jika seluruh distribusinya diterima, dan mengubah permohonan menjadi `selesai` setelah seluruh pembelian aktifnya selesai diterima.
- Distribusi milik akun lain, pembelian dibatalkan, status yang tidak dapat dikonfirmasi, akun tanpa unit, dan role selain Unit Pemohon ditolak dengan HTTP 409. Saat auth belum aktif, `user_id` atau `email` dapat dipakai sebagai selector demo; identity sesi selalu diprioritaskan setelah auth tersedia.
- Frontend `/unit-pemohon/status-distribusi` memakai store Pinia `distribusi` untuk mengambil daftar scoped dan mengirim aksi konfirmasi. Data mock dihapus tanpa mengubah layout final, dan status setelah konfirmasi dimuat kembali dari API.

### 5.12 Implementasi Invoice & Pembayaran Kepala Biro 2

- Endpoint aktif: `GET /api/v1/invoice` untuk monitoring invoice dan `GET /api/v1/pembayaran` untuk daftar transaksi pembayaran. Keduanya memakai relasi `Invoice`, `Pembayaran`, `Pembelian`, `Supplier`, `PermohonanPengadaan`, dan `DetailBarangPengadaan`.
- CRUD aktif: `POST /api/v1/invoice`, `PUT /api/v1/invoice/{invoice}`, `DELETE /api/v1/invoice/{invoice}`, serta `POST /api/v1/pembayaran`, `PUT /api/v1/pembayaran/{pembayaran}`, dan `DELETE /api/v1/pembayaran/{pembayaran}`. Create/update invoice memakai `multipart/form-data`; `invoice_file` wajib berupa PDF maksimal 3 MB saat create dan opsional saat update untuk mempertahankan lampiran lama. Endpoint `GET /api/v1/invoice/{invoice}/file` menyajikan lampiran PDF.
- File PDF disimpan pada filesystem `public`, sedangkan database hanya menyimpan path relatif. Kolom `invoice.invoice_file` disesuaikan menjadi `VARCHAR(2048)` melalui migration `2026_09_03_000017_adjust_invoice_file_path_length.php`; isi PDF tidak disimpan sebagai binary di database.
- Batas aplikasi adalah `3072 KB` (3 MB). Konfigurasi PHP pada web server harus mengizinkan minimal `upload_max_filesize=4M` dan `post_max_size=5M` agar overhead multipart tidak memotong upload sebelum Laravel melakukan validasi.
- Validasi CRUD mengikuti enum dan relasi schema. Invoice hanya dapat dikaitkan dengan pembelian aktif. Invoice yang sudah memiliki pembayaran tidak dapat dipindahkan ke pembelian lain atau dihapus. Penghapusan pembayaran menghapus satu transaksi pembayaran setelah konfirmasi.
- Status invoice tidak dibaca dari kolom yang tidak tersedia. Backend menghitung pembayaran berhasil per invoice: `0` menjadi **Belum Dibayar**, nilai di bawah `invoice.total` menjadi **Dibayar Sebagian**, dan nilai sama atau lebih besar menjadi **Lunas**.
- Response invoice mengikuti field final UI: `id`, `supplier`, `barang`, `qty`, `total`, `tanggal`, `jenis`, dan `status`. Nilai mesin, nominal numerik, sisa pembayaran, dan seluruh riwayat `pembayaran` juga tersedia untuk detail.
- Metadata invoice menyediakan KPI bulan berjalan: total invoice, invoice yang belum lunas, transaksi DP valid, invoice lunas, total nominal, serta periode aktif. Metadata pembayaran menyediakan total transaksi, nominal pembayaran valid, rekap jenis, dan rekap status.
- Query invoice mendukung `q`, `status`, dan `limit`. Query pembayaran mendukung `q`, `jenis`, `status`, `invoice_id`, dan `limit`. Kode `INV`, `PAY`, dan `PBL`, nama barang, supplier, unit, serta nomor invoice dapat dicari.

### 5.13 Implementasi Laporan Kerusakan dan Antrean KRT

- Endpoint laporan aktif: `GET /api/v1/laporan-kerusakan`, detail `GET /api/v1/laporan-kerusakan/{id}`, dan pembuatan laporan `POST /api/v1/laporan-kerusakan` dengan multipart foto JPG/JPEG/PNG maksimal 5 MB.
- Setiap laporan baru langsung disimpan dengan status mesin `menunggu_verifikasi` dan `diteruskan_ke_krt_at`, sehingga otomatis muncul pada antrean `GET /api/v1/laporan-kerusakan?status=aktif` milik KRT. Endpoint `POST /api/v1/laporan-kerusakan/{id}/teruskan-krt` tersedia untuk meneruskan ulang laporan yang masih berada pada tahap pengajuan/pengecekan.
- KRT menyimpan pemeriksaan melalui `POST /api/v1/laporan-kerusakan/{id}/verifikasi` dengan hasil `rusak`, `tidak_rusak`, atau `perlu_pengecekan_ulang`. Riwayat tersedia pada `GET /api/v1/verifikasi-kerusakan`, sedangkan ringkasan dashboard tersedia pada `GET /api/v1/dashboard/krt`.
- Foto bukti disimpan pada filesystem `public`, database menyimpan path relatif pada `foto_file`, dan `GET /api/v1/laporan-kerusakan/{id}/foto` menyajikan file tersebut.
- Migration `2026_09_03_000018_add_damage_report_metadata.php` menambahkan `unit_pelapor`, `lokasi`, `urgensi`, `foto_file`, `permohonan_id`, dan `diteruskan_ke_krt_at`. Relasi laporan ke permohonan kini dapat ditelusuri untuk status **Jadi Permohonan**.
- Karena autentikasi belum aktif, `user_id` pada create/verifikasi boleh dikirim oleh client demo dan jika tidak ada backend memilih user demo dengan role yang sesuai. Saat auth diaktifkan, identity wajib diambil dari sesi terautentikasi.
- Frontend Biro 2, dashboard KRT, halaman Laporan Masuk KRT, dan Riwayat Verifikasi KRT memakai store `krt`. Halaman Laporan Masuk melakukan refresh berkala agar laporan baru muncul tanpa membuka ulang halaman. Form Unit Pemohon untuk alasan penggantian barang rusak juga menyimpan laporan melalui endpoint ini.
- Frontend `/biro2/kepala/invoice-pembayaran` dan route invoice Kasir memakai store Pinia `invoice`; angka serta baris mock pada `Biro2InvoicePembayaran` telah diganti dengan API tanpa mengubah struktur visual. Tombol `Upload Invoice` membuka modal create/update invoice dengan input PDF, detail invoice memuat modal create/update pembayaran, lampiran dapat dibuka sebagai PDF, dan setiap delete memakai modal konfirmasi. Karena auth/RBAC belum aktif, kontrol CRUD pada komponen bersama masih dapat diuji dari kedua route demo; ownership produksi tetap mengikuti docs: invoice dikelola Logistik dan pembayaran diproses Kasir.

### 5.14 Implementasi Log Aktivitas Kepala Biro 2

- Endpoint aktif: `GET /api/v1/audit-log`. Response memakai `data` berisi aktivitas terbaru dan `meta` berisi ringkasan total, jumlah hari ini, status berhasil/gagal, daftar modul, daftar aksi, serta waktu response.
- Migration `2026_09_03_000019_create_audit_log_table.php` membuat tabel `audit_log` append-only dengan snapshot aktor, modul, aksi, referensi, detail, status, metadata request, dan `created_at`. `user_id` boleh nullable sementara autentikasi belum aktif.
- Kontrak item mengikuti final component `Biro2AuditAktivitas`: `actor`, `action`, `detail`, `reference`, dan `time`, dengan field mesin `audit_id`, `module_code`, `action_code`, `status_code`, serta `event_at` untuk kebutuhan filter dan histori.
- Query mendukung `q`, `module`, `action`, `status`, `periode`, `date_from`, `date_to`, dan `limit`. Default halaman Log Aktivitas adalah delapan event terbaru. Audit log tidak menyediakan update/delete agar jejak histori tidak diubah.
- Pencatatan otomatis sudah dipasang pada approval permohonan, laporan kerusakan dan verifikasi/forward KRT, CRUD invoice, CRUD pembayaran, serta CRUD supplier dan anggaran. Identity user tetap nullable atau memakai snapshot aktor sampai auth aktif.
- Frontend `/biro2/kepala/log-aktivitas` memakai store Pinia `audit`; mock timeline pada `Biro2AuditAktivitas` telah diganti dengan API tanpa mengubah struktur visual final.

### 5.15 Implementasi Arsip Pengadaan Kepala Biro 2

- Endpoint aktif: `GET /api/v1/laporan/pengadaan`. Endpoint mengagregasikan permohonan, detail barang, approval, pembelian, supplier, invoice, pembayaran, dan distribusi tanpa menambahkan tabel laporan terpisah.
- Response `data` mengikuti field yang digunakan page final: `id`, `unit`, `barang`, `supplier`, `total_realisasi`, `status`, dan `tglSelesai`. Field mesin untuk nominal, kategori, status, tahun, distribusi, dan timeline siklus juga tersedia.
- Metadata response menyediakan empat KPI, tren terhadap tahun sebelumnya, lima unit dengan nilai terbesar, proporsi kategori, tren realisasi bulanan, daftar tahun/kategori/status, serta pagination. Filter yang didukung adalah `q`, `tahun`, `kategori`, `status`, `page`, dan `per_page`.
- Nilai realisasi memakai jumlah invoice bila tersedia dan memakai `estimasi_anggaran` sebagai fallback untuk permohonan yang belum memiliki invoice. Anggaran disetujui dihitung dari status `disetujui`, `diproses_pembelian`, dan `selesai`; jumlah item selesai hanya berasal dari status `selesai`.
- Schema belum memiliki kategori pada detail barang. Karena itu kategori laporan diturunkan dari `supplier.jenis_barang`, dengan fallback `Lainnya`; daftar kategori tetap menyertakan kategori yang dipakai page final tanpa mengubah schema domain.
- Status tampilan dipisahkan dari status mesin: `selesai` menjadi **Selesai**, `ditolak` menjadi **Ditolak**, `dibatalkan` menjadi **Ditutup**, tahap menunggu/revisi menjadi **Pending**, dan `disetujui`/`diproses_pembelian` menjadi **Dalam Proses**.
- Frontend `/biro2/kepala/laporan-pengadaan` memakai store Pinia `laporanPengadaan`; KPI, grafik, tabel tahun berjalan, dan pagination sudah mengambil data API tanpa mengubah desain visual final. Tombol Export Arsip belum diberi endpoint baru karena kontrak dokumentasi saat ini hanya menetapkan endpoint analitik JSON.

### 5.16 Implementasi Laporan Pengadaan Kepala Biro 2

- Sidebar membedakan `/biro2/kepala/laporan-pengadaan` sebagai **Arsip Pengadaan** dan `/biro2/kepala/riwayat-pengadaan` sebagai **Laporan Pengadaan**. Halaman laporan memakai endpoint histori yang sama untuk menampilkan siklus final pengadaan.
- Endpoint aktif: `GET /api/v1/riwayat-pengadaan`. Secara default endpoint hanya mengambil permohonan berstatus final `selesai`, `arsip`, `dibatalkan`, atau `ditolak`; status `dibatalkan` ditampilkan sebagai **Ditutup** agar sesuai label final UI.
- Query mendukung `q`, `tahun`, `kategori`, `status`, `page`, dan `per_page`. Pencarian meliputi ID permohonan, unit, alasan, barang, nama supplier, dan jenis barang. Metadata menyediakan ringkasan status, pilihan filter dinamis, serta pagination.
- Response daftar mengikuti field final page: `id`, `unit`, `barang`, `anggaran`, `supplier`, `distribusi`, `tglSelesai`, dan `status`, serta menyediakan field mesin pendamping untuk ID internal, kategori, status, nominal, dan tanggal ISO.
- Detail siklus tersedia melalui `GET /api/v1/permohonan-pengadaan/{id}/timeline`. Backend membangun delapan tahap dari `tgl_pengajuan`, approval Biro 2/WR2, pembelian, invoice dan penerimaan barang, pembayaran lunas, distribusi, hingga status akhir. Tahap yang belum tercatat dikembalikan sebagai `done: false` dengan tanggal kosong, bukan tanggal mock.
- Kategori laporan diturunkan dari `supplier.jenis_barang` karena tabel detail barang belum mempunyai kolom kategori; permohonan tanpa supplier memakai kategori `Lainnya`. Tanggal selesai untuk status `selesai`/`arsip` diambil dari aktivitas realisasi terakhir, sedangkan status ditolak/ditutup memakai keputusan approval terakhir.
- Frontend `/biro2/kepala/riwayat-pengadaan` memakai store Pinia `riwayatPengadaan`; filter, pagination, tabel, dan modal detail timeline mengambil API tanpa mengubah desain final. Tombol Export Laporan belum diberi endpoint baru karena docs belum menetapkan format/kontrak ekspor.

### 5.17 Implementasi Dashboard Unit Pemohon

- Endpoint aktif: `GET /api/v1/dashboard/unit-pemohon`. Response menyediakan `profile`, `summary`, `recent_requests`, `capabilities`, dan `generated_at` sesuai kebutuhan dashboard final Unit Pemohon.
- `summary` menghitung permohonan aktif, permohonan yang masih menunggu verifikasi Biro 2, approval yang diputuskan pada bulan berjalan, serta distribusi dengan status `siap_distribusi` atau `dikirim` yang siap diterima unit. Permohonan final tidak dihitung sebagai aktif.
- `recent_requests` dibatasi lima permohonan terbaru milik user yang sama dan memuat ID publik, barang, kuantitas, tanggal, status visual, tahap mesin, pihak yang sedang menindaklanjuti, SLA, dan status pembelian/distribusi bila sudah tersedia.
- Scope data menggunakan foreign key `permohonan_pengadaan.user_id`, bukan hanya snapshot `unit_pemohon`, sehingga permohonan Unit Pemohon mengalir ke antrean Biro 2 melalui record domain yang sama tanpa mencampur data unit lain.
- Karena autentikasi backend masih belum aktif, endpoint memakai akun demo FTI sebagai fallback terbatas. Untuk pengujian akun tertentu, query `user_id` atau `email` dapat digunakan; setelah auth aktif, identity wajib diambil dari sesi terautentikasi.
- Frontend `/unit-pemohon/dashboard` memakai store Pinia `unitPemohon` untuk mengambil KPI, profil unit, dan tabel status melalui API tanpa mengubah desain final. Data demo dan pengujian tersedia pada `UnitPemohonDemoSeeder`, `KepalaBiro2DemoSeeder`, serta `UnitPemohonDashboardTest`.

### 5.18 Implementasi Ajukan Pengadaan Unit Pemohon

- Endpoint aktif: `POST /api/v1/permohonan-pengadaan`. Endpoint menerima multipart form agar detail barang dan lampiran dapat dikirim dari form final `/unit-pemohon/ajukan-pengadaan`.
- Field utama yang divalidasi adalah `nama_pengaju`, `tgl_pengajuan`, `alasan`, `prioritas`, `catatan`, `detail_barang`, dan `lampiran_file`. Detail menyimpan nama barang, jumlah, satuan, spesifikasi, harga satuan, dan catatan barang.
- `estimasi_anggaran` tidak diterima dari client. Backend menghitungnya dari jumlah dikalikan harga satuan setiap detail, lalu menyimpan permohonan dengan status mesin `diajukan` agar masuk ke antrean verifikasi Biro 2.
- Identity Unit Pemohon memakai `users.user_id` dan `users.unit_pemohon`. Field unit pada payload dilarang dan unit permohonan selalu disalin dari identity akun, sehingga satu akun hanya mempunyai satu unit dan data dashboard tidak tercampur dengan akun lain. `users.unit_pemohon` diberi unique index melalui migration.
- Karena auth/RBAC belum aktif, akun demo dapat dipilih memakai `user_id` atau `email`; setelah auth tersedia, backend wajib mengambil identity dari sesi terautentikasi dan mengabaikan identity dari client.
- Lampiran tambahan mengikuti spesifikasi UI: PDF, DOC, DOCX, atau ZIP dengan ukuran maksimal 10 MB. File disimpan pada disk `public` di folder `procurement-requests` dan dapat dibaca melalui `GET /api/v1/permohonan-pengadaan/{id}/lampiran`.
- Bila alasan adalah **Penggantian barang rusak**, frontend mengirim permohonan terlebih dahulu lalu meneruskan laporan ke `POST /api/v1/laporan-kerusakan` dengan `permohonan_id`. Backend memastikan laporan berasal dari user yang sama dan mengganti unit laporan dengan unit canonical permohonan sebelum meneruskannya ke antrean KRT.
- Seeder `UnitPemohonDemoSeeder` dan `KepalaBiro2RoleSeeder` dipisahkan. Jalankan Unit Pemohon terlebih dahulu agar permohonan terlihat pada antrean Biro 2, kemudian jalankan seeder akun Kepala Biro 2 bila diperlukan.

### 5.19 Implementasi Status Pengajuan Unit Pemohon

- Endpoint aktif: `GET /api/v1/permohonan-pengadaan?scope=saya&status=aktif`. Endpoint memakai resource permohonan yang sama dengan Pengajuan Masuk Biro 2, tetapi ketika `scope=saya` data dibatasi berdasarkan `permohonan_pengadaan.user_id` milik identity Unit Pemohon.
- Filter `status=aktif` mengecualikan status final `selesai`, `ditolak`, `dibatalkan`, `arsip`, dan `ditutup`. Filter `status=riwayat` tersedia untuk kontrak halaman Riwayat Pengajuan; `q` mencari ID permohonan, alasan, unit, nama pengaju, dan nama barang.
- Setiap baris mengembalikan field yang dipakai tabel final (`id`, `barang`, `total_item`, `tanggal`, `status`, `pendingDi`, dan `estimasi`) serta field pendamping untuk detail: status mesin, SLA, approval, catatan Biro 2, seluruh `detail_barang`, laporan kerusakan terkait, pembelian aktif, dan distribusi aktif.
- Status mesin diterjemahkan ke label visual page: tahap pengajuan menjadi **Menunggu Verifikasi**, **Pending Kepala Biro**, **Pending WR2**, atau **Revisi Diminta**; tahap realisasi menjadi **Disetujui**, **Diproses Pembelian**, **Siap Distribusi**, atau **Dikirim**. Permohonan yang distribusinya sudah diterima unit ditampilkan sebagai **Selesai**.
- Metadata response menyediakan `profile`, `summary`, total hasil, batas data, status aktif, daftar label status, query, dan `generated_at`. Data hanya mengambil permohonan milik akun yang dipilih; permohonan akun Unit Pemohon lain tidak ikut dihitung.
- Karena autentikasi belum aktif, akun demo dapat dipilih dengan `user_id` atau `email`. Identity yang sudah terautentikasi selalu diprioritaskan oleh backend dan query identity akan diabaikan ketika auth/RBAC diterapkan.
- Frontend `/unit-pemohon/status-pengajuan` memakai store `unitPemohon` untuk memuat endpoint tersebut saat halaman dibuka, menyaring pencarian menggunakan data API, dan menampilkan detail barang/laporan aktual pada modal tanpa mengubah layout final. Identity demo dipertahankan di store saat berpindah halaman agar akun tidak kembali tercampur dengan fallback FTI.

### 5.20 Implementasi Riwayat Pengajuan Unit Pemohon

- Endpoint aktif: `GET /api/v1/permohonan-pengadaan?scope=saya&status=riwayat`. Endpoint menggunakan service status yang sama agar aturan identity dan scope tetap konsisten dengan halaman Status Pengajuan.
- Response hanya mengambil permohonan final milik akun Unit Pemohon yang dipilih, yaitu `selesai`, `ditolak`, `dibatalkan`, `arsip`, atau `ditutup`. Status mesin tetap dikirim melalui `status_code`, sedangkan `status` menjadi label visual **Selesai**, **Ditolak**, **Dibatalkan**, **Arsip**, atau **Ditutup**.
- Setiap baris menyediakan kontrak tabel riwayat (`id`, `tanggal`, `barang`, `total_item`, `estimasi`, `status`, dan `alasan`) serta agregat detail permohonan untuk kebutuhan tampilan lanjutan. Query `q` dan `limit` tetap tersedia pada endpoint yang sama.
- Filter periode pada halaman menggunakan `tanggal_iso` dari API sehingga bulan/tahun yang muncul mengikuti data aktual, bukan daftar tanggal mock. Tombol Export PDF belum diberi endpoint baru karena format ekspor belum ditetapkan pada requirement.
- Frontend `/unit-pemohon/riwayat-pengajuan` memakai store `unitPemohon` untuk memuat riwayat dari API, melakukan filter status/periode/pencarian terhadap data aktual, dan mempertahankan identity demo antar navigasi.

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
| `role` | `Role` | `role_id` | — | `role_name` |
| `users` | `User` | `user_id` | `role_id → role` | `user_name`, `unit_pemohon`, `email`, `password`, `created_at` |
| `permohonan_pengadaan` | `PermohonanPengadaan` | `permohonan_id` | `user_id → users` | `unit_pemohon`, `tgl_pengajuan`, `alasan`, `catatan`, `estimasi_anggaran`, `prioritas`, `lampiran_file`, `permohonan_status` |
| `detail_barang_pengadaan` | `DetailBarangPengadaan` | `detail_id` | `permohonan_id → permohonan_pengadaan` | `nama_barang`, `detail_jumlah`, `satuan`, `harga_satuan`, `spesifikasi`, `catatan` |
| `approval_pengadaan` | `ApprovalPengadaan` | `approval_id` | `permohonan_id`, `user_id` nullable sementara hingga auth tersedia | `approval_level`, `approval_status`, `catatan`, `perlu_approval_wr2`, `diputuskan_pada` |
| `laporan_kerusakan` | `LaporanKerusakan` | `laporan_id` | `user_id → users`, `permohonan_id` nullable → `permohonan_pengadaan` | `unit_pelapor`, `nama_barang`, `lokasi`, `deskripsi`, `tgl_lapor`, `urgensi`, `foto_file`, `laporan_status`, `diteruskan_ke_krt_at` |
| `verifikasi_kerusakan` | `VerifikasiKerusakan` | `verifikasi_id` | `user_id`, `laporan_id` | `hasil`, `catatan`, `verifikasi_tgl` |
| `supplier` | `Supplier` | `supplier_id` | — | `supplier_name`, `alamat`, `no_telp`, `jenis_barang`; kode publik `SUP-xxx` dihitung otomatis |
| `pembelian` | `Pembelian` | `pembelian_id` | `permohonan_id`, `supplier_id` | `tgl_pesan`, `pembelian_status` |
| `invoice` | `Invoice` | `invoice_id` | `pembelian_id → pembelian` | `invoice_nomor`, `tgl`, `total`, `invoice_file` |
| `pembayaran` | `Pembayaran` | `pembayaran_id` | `invoice_id → invoice` | `pembayaran_jenis`, `pembayaran_jumlah`, `pembayaran_tgl`, `pembayaran_status` |
| `distribusi_barang` | `DistribusiBarang` | `distribusi_id` | `pembelian_id → pembelian` | `distribusi_tgl`, `penerima`, `distribusi_status` |
| `anggaran_unit` | `AnggaranUnit` | `anggaran_id` | — | `nama_unit`, `tahun_anggaran`, `total_anggaran`, `total_permohonan`, `total_disetujui`, `realisasi_pembelian`, timestamps |
| `audit_log` | `AuditLog` | `audit_id` | `user_id nullable -> users` | `actor_name`, `actor_role`, `module`, `action`, `action_label`, `reference`, `description`, `status`, `ip_address`, `user_agent`, `event_key`, `created_at` |

Tabel Laravel non-domain yang juga tersedia: `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, dan `failed_jobs`.

### 6.2 Aturan persistence yang sudah diterapkan

- Semua primary key domain menggunakan `BIGINT` auto-increment dengan nama khusus dari ERD.
- Semua model memakai nama tabel eksplisit bila tidak sesuai pluralisasi Laravel.
- Model ERD lama selain `User` tidak menggunakan timestamps; `anggaran_unit` memakai timestamps untuk mencatat perubahan anggaran, sedangkan `audit_log` hanya mencatat `created_at`.
- Nominal `invoice.total` dan `pembayaran.pembayaran_jumlah` memakai `DECIMAL(18,2)`.
- `estimasi_anggaran` permohonan memakai `BIGINT UNSIGNED`; nilai format `Rp` hanya dibentuk pada API resource.
- Identity akun Unit Pemohon disimpan pada `users.unit_pemohon` sebagai string nullable dengan unique index; `permohonan_pengadaan.unit_pemohon` menyimpan snapshot unit saat permohonan dibuat.
- Metadata form pengajuan disimpan pada `permohonan_pengadaan.catatan` dan `permohonan_pengadaan.lampiran_file`; detail barang menyimpan `satuan`, `harga_satuan`, dan `catatan`. Estimasi permohonan dihitung dari detail, bukan dari nilai client.
- Lampiran form pengajuan menggunakan path relatif pada disk `public`; endpoint file hanya membaca file yang tersimpan dan validasi form membatasi PDF/DOC/DOCX/ZIP maksimal 10 MB.
- Nominal pada `anggaran_unit` memakai `INT UNSIGNED`; sisa dan persentase tidak disimpan karena selalu dihitung dari nilai dasarnya.
- Deadline SLA permohonan tidak disimpan dan dihitung dari `tgl_pengajuan` ditambah aturan hari berdasarkan `prioritas`.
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
| `/login` | Login pengguna | `AuthController`, `User`, `Role` | Belum ada; login frontend masih mock. |
| `/register` | Registrasi akun | `AuthController`, `User`, `Role` | Belum ada. |

Catatan: UI login meminta NIK, tetapi tabel `users` belum memiliki kolom NIK. Jangan mengimplementasikan auth sebelum keputusan identifier login dibuat.

### 7.3 Unit Pemohon

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/unit-pemohon/dashboard` | Ringkasan pengajuan terbaru | `PermohonanPengadaan`, `DetailBarangPengadaan`, `ApprovalPengadaan`, `DistribusiBarang` | `GET /api/v1/dashboard/unit-pemohon` |
| `/unit-pemohon/ajukan-pengadaan` | Membuat permohonan dan detail barang; opsional laporan kerusakan | `PermohonanPengadaan`, `DetailBarangPengadaan`, `LaporanKerusakan` | `POST /api/v1/permohonan-pengadaan`; `POST /api/v1/laporan-kerusakan` bila alasan penggantian barang rusak |
| `/unit-pemohon/status-pengajuan` | Status pengajuan aktif dan tahap proses | Seluruh agregat permohonan | `GET /api/v1/permohonan-pengadaan?scope=saya&status=aktif` |
| `/unit-pemohon/riwayat-pengajuan` | Pengajuan selesai/ditolak/dibatalkan | `PermohonanPengadaan` dan turunannya | `GET /api/v1/permohonan-pengadaan?scope=saya&status=riwayat` |
| `/unit-pemohon/status-distribusi` | Melihat dan mengonfirmasi penerimaan | `DistribusiBarang`, `Pembelian`, `DetailBarangPengadaan` | `GET /api/v1/distribusi-barang?scope=saya`; `PATCH /api/v1/distribusi-barang/{id}/terima` |

### 7.4 Unit Kerumahtanggaan (KRT)

| Route frontend | Data/tindakan | Model backend target | Endpoint target |
|---|---|---|---|
| `/krt/dashboard` | Ringkasan laporan dan verifikasi | `LaporanKerusakan`, `VerifikasiKerusakan` | `GET /api/v1/dashboard/krt` |
| `/krt/laporan-masuk` | Membaca laporan dan menyimpan hasil pemeriksaan | `LaporanKerusakan`, `VerifikasiKerusakan`, `User` | `GET /api/v1/laporan-kerusakan?status=aktif`; `POST /api/v1/laporan-kerusakan/{id}/verifikasi` |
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
| `/laporan-kerusakan` | Monitoring laporan dan hasil KRT | `LaporanKerusakan`, `VerifikasiKerusakan` | `GET /api/v1/laporan-kerusakan`; `GET /api/v1/laporan-kerusakan/{id}`; `GET /api/v1/laporan-kerusakan/{id}/foto` |
| `/log-aktivitas` | Audit aktivitas | `AuditLog` | `GET /api/v1/audit-log` |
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

`laporan_kerusakan` pada contoh tersebut kini dapat diambil melalui relasi `laporan_kerusakan.permohonan_id` pada endpoint detail permohonan setelah migration metadata laporan diterapkan.

## 10. Gap antara UI, diagram, dan backend

| Area | Kondisi saat ini | Keputusan yang diperlukan |
|---|---|---|
| Nomor referensi | Kode `PRM-{tahun}-{id}` sudah dihitung otomatis untuk Pengajuan Masuk; resource lain masih memakai format tampilan masing-masing. | Tentukan kebutuhan kolom nomor referensi unik hanya bila kode harus independen dari primary key. |
| Login/NIK | Form login memakai NIK, tetapi `users` tidak memiliki kolom NIK. | Tambahkan identifier yang disepakati sebelum auth dibuat. |
| Unit organisasi | Identity satu akun-satu unit tersedia pada `users.unit_pemohon` dan snapshot `unit_pemohon` juga disimpan pada permohonan; belum ada tabel master atau FK unit. | Buat desain master unit organisasi dan migrasikan snapshot bila master unit diperlukan. |
| Anggaran/estimasi | Monitoring per unit/tahun memakai `anggaran_unit` dan permohonan sudah memiliki `estimasi_anggaran`; belum ada FK yang mengaitkan keduanya. | Tentukan aturan pembebanan estimasi terhadap anggaran unit. |
| Laporan ke permohonan | `laporan_kerusakan.permohonan_id` sudah menyimpan hubungan laporan rusak dengan permohonan tindak lanjut. | Implementasikan aksi konversi permohonan bila form bisnisnya sudah ditentukan. |
| Lampiran kerusakan | `lokasi`, `urgensi`, dan `foto_file` sudah disimpan melalui migration metadata laporan. | Tambahkan pengaturan lanjutan lampiran bila kebutuhan file berubah. |
| Supplier | CRUD API aktif dan `jenis_barang` sudah tersedia; master kategori supplier masih berupa daftar aplikasi. | Buat tabel master kategori bila kategori perlu dikelola secara dinamis. |
| Approval | Catatan, indikator perlu WR2, dan waktu keputusan sudah tersedia. Pemberi keputusan sementara nullable karena auth belum aktif. | Ambil identity pemberi keputusan dari auth dan wajibkan kembali `user_id` setelah autentikasi tersedia. |
| Purchase order | UI menyebut PO, harga, dan konfirmasi pembelian; schema pembelian belum memiliki nomor PO atau nilai pembelian. | Tentukan struktur PO dan detail harga. |
| Audit log | Tabel `audit_log`, model, service, endpoint, seeder, dan wiring frontend sudah aktif. | Tambahkan identity autentikasi dan authorization ketika auth/RBAC diterapkan. |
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
