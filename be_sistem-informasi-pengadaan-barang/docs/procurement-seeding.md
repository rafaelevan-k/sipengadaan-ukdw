# Seeder alur pengadaan

`ProcurementFlowSeeder` membuat **20 permohonan pengadaan**, tersebar pada tahap operasional sampai barang diterima. Jumlah 20 merujuk pada permohonannya; setiap permohonan memiliki data pendukung sesuai tahap terakhirnya.

## Alur berdasarkan kode aplikasi

```mermaid
flowchart TD
    A[Unit Pemohon mengajukan TOR dan detail barang] --> B{Penggantian barang rusak?}
    B -->|Ya| C[Laporan kerusakan dan verifikasi KRT]
    C -->|Terverifikasi rusak| D[Verifikasi dan approval Logistik]
    B -->|Tidak| D
    D --> E[Approval Kepala Biro 2]
    E --> F{Estimasi lebih dari Rp100 juta?}
    F -->|Ya| G[Approval WR2]
    F -->|Tidak| H[Disetujui dan siap dibuatkan PO]
    G --> H
    H --> I[Logistik membuat PO dan memilih supplier]
    I --> J[PO diproses dan invoice PDF diunggah]
    J --> K[Kasir mencatat DP atau pelunasan beserta dokumen PDF]
    K --> L[Barang diterima Logistik dan PO diselesaikan]
    L --> M[Distribusi otomatis siap_distribusi]
    M --> N[Logistik memulai proses distribusi]
    N --> O[Unit Pemohon mengonfirmasi penerimaan]
    O --> P[Permohonan selesai]
```

- `ProcurementRequestService::create` menyimpan pemilik dan unit dari akun, menghitung anggaran dari jumlah × harga satuan, menentukan prioritas dari tanggal kebutuhan, menyimpan lampiran, menghasilkan surat permintaan pembelian PDF, dan mencatat audit submit. Status awal `diajukan` masuk antrean verifikasi Logistik.
- Setiap detail barang demo menyimpan rekomendasi supplier dari pemohon. Riwayat menampilkan rekomendasi tersebut sebelum PO dibuat dan menandainya sebagai rekomendasi; supplier pada PO baru dianggap pilihan resmi setelah Logistik membuat transaksi pembelian. Menjalankan seeder kembali hanya mengisi rekomendasi yang kosong pada data demo lama dan mempertahankan pilihan yang sudah ada.
- Alasan, kategori barang, satuan, dan nilai harga mengikuti pilihan formulir. Alasan penggantian barang rusak menggunakan nilai persis `Penggantian barang rusak` agar pemeriksaan KRT benar-benar berlaku.
- `DamageReportService` menautkan laporan kepada permohonan milik pelapor yang sama dan langsung meneruskannya ke antrean KRT. Laporan menunggu pemeriksaan atau perlu pengecekan ulang menghalangi approval Logistik. Hasil `rusak` membuka kelanjutan approval.
- `IncomingRequestService::putuskan` mencatat keputusan dan aktor pada level 0 (Logistik), 1 (Kepala Biro 2), dan 2 (WR2). Kepala Biro 2 memerlukan approval Logistik terlebih dahulu. WR2 hanya diperlukan saat anggaran **lebih dari** Rp100.000.000; tepat Rp100.000.000 cukup sampai Kepala Biro 2.
- Revisi mengembalikan permohonan ke pemohon dengan catatan. Saat dikirim ulang, permohonan kembali ke tahap yang meminta revisi. Penolakan menghentikan proses tanpa PO, invoice, pembayaran, atau distribusi.
- `PurchaseMonitoringService::create` memeriksa seluruh approval yang diperlukan, menolak PO aktif ganda, dan mengubah permohonan menjadi `diproses_pembelian`. Status PO berjalan berurutan `dipesan` → `diproses` → `barang_diterima` → `selesai` pada skenario yang sudah sampai distribusi.
- `InvoicePaymentMonitoringService` menyimpan invoice PDF dan transaksi pembayaran dengan dokumen PDF. Status invoice dihitung dari transaksi **berhasil**; pembayaran `menunggu` dan `diproses` belum dihitung sebagai uang yang dibayarkan. Total pembayaran berhasil tidak melebihi invoice dalam seluruh skenario ini.
- Setelah PO `selesai`, `DistributionMonitoringService` membuat distribusi `siap_distribusi` secara otomatis. Logistik melanjutkan ke `sedang_dalam_proses_distribusi`. Pemilik permohonan mengonfirmasi `diterima_unit`, lalu permohonan menjadi `selesai`.

Pembayaran tidak otomatis menyelesaikan PO dalam kode saat ini. Penyelesaian PO juga belum memeriksa pelunasan sebagai syarat. Seeder ini memilih urutan yang lengkap: invoice lunas, barang diterima Logistik, PO selesai, kemudian distribusi. Penyelesaian permohonan dilakukan lewat konfirmasi penerimaan pemohon, sesuai service aplikasi.

## Sebaran 20 skenario

Referensi tetap `TOR/DEMO-FLOW/001` sampai `TOR/DEMO-FLOW/020`. Unit memakai keanggotaan akun saat seeder dijalankan, sehingga mengikuti perubahan nama atau merger unit yang sudah dilakukan.

| No. | Akun unit | Barang utama | Tahap terakhir |
| --- | --- | --- | --- |
| 001 | FTI | Monitor IPS | Menunggu Logistik |
| 002 | Bisnis | Komputer laboratorium | Menunggu Logistik; di atas Rp100 juta |
| 003 | BAA | Proyektor | Laporan kerusakan menunggu KRT |
| 004 | Perpustakaan | Rak buku | KRT meminta pengecekan ulang |
| 005 | Kemahasiswaan | Kertas kegiatan | Logistik setuju, menunggu Kepala Biro 2 |
| 006 | FTI | Server praktikum | Logistik setuju, menunggu Kepala Biro 2; di atas Rp100 juta |
| 007 | Bisnis | Laptop dosen | Logistik dan Kepala setuju, menunggu WR2 |
| 008 | Perpustakaan | Kursi baca | Revisi dari Logistik |
| 009 | BAA | Scanner produksi | Revisi dari WR2 |
| 010 | Kemahasiswaan | Meja sekretariat | Ditolak Kepala Biro 2 |
| 011 | Bisnis | Panel interaktif | Ditolak WR2 |
| 012 | Perpustakaan | Rak referensi | Disetujui, siap PO; tepat Rp100 juta, tanpa WR2 |
| 013 | FTI | Workstation | Disetujui WR2, siap PO |
| 014 | BAA | Kertas arsip | PO baru `dipesan`, belum invoice |
| 015 | Kemahasiswaan | Proyektor kegiatan | PO diproses, invoice belum dibayar, DP menunggu |
| 016 | Perpustakaan | Rak koleksi umum | DP 30% berhasil, pelunasan 70% diproses |
| 017 | Bisnis | Komputer analisis | Lunas, PO selesai, siap distribusi |
| 018 | FTI | Access point | Lunas, PO selesai, sedang dalam proses distribusi |
| 019 | BAA | Printer administrasi | Lunas dan diterima pemohon; permohonan selesai |
| 020 | Perpustakaan | Komputer katalog | KRT memverifikasi rusak, approval lengkap, lunas dan diterima; selesai |

Pada database kosong, hasil seeding bisnisnya:

| Data | Jumlah |
| --- | ---: |
| Permohonan | 20 |
| Detail barang | 40 |
| Approval yang sudah diputuskan | 33 |
| Supplier | 3 |
| PO | 7 |
| Invoice beserta PDF | 6 |
| Transaksi pembayaran beserta PDF | 10 |
| Distribusi | 4 |
| Laporan kerusakan beserta ilustrasi PNG | 3 |
| Verifikasi KRT | 2 |
| Anggaran unit | 5 untuk tahun pengajuan, jika lima akun belum digabung |

Semua permohonan memiliki lampiran TOR PDF dan surat permintaan pembelian yang dihasilkan aplikasi. Invoice serta dokumen pembayaran berisi referensi, tanggal, supplier, barang atau nominal, dan status yang sesuai. Ilustrasi kerusakan diberi label data demo. Tanda tangan mengikuti konfigurasi akun yang sudah ada dan mekanisme snapshot aplikasi.

Audit log dibentuk oleh service untuk setiap tindakan dengan aktor sebenarnya, bukan baris aktivitas buatan. Waktu tindakan berjalan berurutan dan berada di masa lalu. Anggaran dihitung ulang lewat `AnggaranUnitMetricsService`; alokasi anggaran yang sudah ada dipertahankan.

## Seeder akun dan cara menjalankan

Seeder akun Super Admin, Kepala Biro 2, Logistik, Kasir, WR2, dan KRT dipertahankan. Lima akun Unit Pemohon dan akun KRT lama `pemohon.krt@demo.sip-ukdw.test` dipindahkan dari seeder campuran ke `UnitPemohonAccountSeeder` dengan email, role, unit, dan password awal yang sama. Akun KRT lama tidak digunakan sebagai pengaju pengadaan baru.

`RoleUnitSeeder` tetap menjadi katalog unit untuk identitas akun dan migrasi. `AuthenticationDemoSeeder` memanggil seluruh seeder akun, termasuk `UnitPemohonAccountSeeder`. `DatabaseSeeder` kemudian memanggil `ProcurementFlowSeeder` pada lingkungan selain production. Dua seeder bisnis lama, `UnitPemohonDemoSeeder` dan `KepalaBiro2DemoSeeder`, sudah dihapus.

Untuk database lokal yang **sudah memiliki akun**:

```sh
php artisan db:seed --class=ProcurementFlowSeeder
```

Untuk database baru setelah migrasi:

```sh
php artisan migrate
php artisan db:seed
```

Jika hanya ingin menyiapkan akun tanpa data pengadaan:

```sh
php artisan db:seed --class=AuthenticationDemoSeeder
```

Seeder bisnis memerlukan lima akun pemohon dan lima akun operasional dengan role yang sesuai. Ia tidak membuat akun, mengubah password, atau mengubah keanggotaan unit. Seeder akun lama tetap memiliki perilaku sebelumnya; gunakan seeder bisnis secara langsung pada database yang akun-akunnya sudah dikonfigurasi.

Menjalankan `ProcurementFlowSeeder` ulang melewati referensi TOR yang sudah ada, sehingga tidak menggandakan data dan tidak mengembalikan progres pengguna ke status awal. Data bisnis lama tetap tersimpan: penghapusan file seeder lama tidak menghapus isi database. Bila ada kesalahan saat seeding, transaksi database dibatalkan dan dokumen baru dari percobaan tersebut dibersihkan.

## Verifikasi

```sh
php artisan test --filter=ProcurementFlowSeederTest
php artisan test
```

Pengujian memeriksa jumlah dan kelengkapan relasi, nominal barang/invoice/pembayaran, urutan approval dan aktor, batas WR2, gate KRT, distribusi sampai penerimaan, API antrean role, akses dokumen, pengulangan seeder, perlindungan akun serta alokasi anggaran, dan rollback data/dokumen saat terjadi kegagalan. Test menggunakan database `si-pengadaan_ukdw_testing` dan storage sementara.
