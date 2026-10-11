# Super Admin

Role baru: `super_admin`. Halaman utama: `/super-admin/kontrol-akun`; kontrol unit: `/super-admin/kontrol-unit`.
Role ini terpisah dari `admin` lama dan tidak memperoleh akses operasional pengadaan. Backend membatasi semua endpoint pengelolaan khusus `super_admin`; `admin` lama tidak memperoleh akses ke endpoint ini. Guard frontend melengkapi otorisasi backend.

## Mencoba frontend tanpa backend baru

Jalankan `npm run dev`, lalu buka `/super-admin/demo` pada alamat Vite (biasanya `http://localhost:5173/super-admin/demo`). Tidak perlu login.
Rute demo hanya ada pada development, menggunakan akun/unit contoh dengan email `example.test`. Perubahan metadata contoh disimpan dalam `sessionStorage` tab yang sama. Tombol **Pulihkan data demo** mengembalikan data awal.

Demo mendukung pencarian, filter, pagination, reset manual/email, tambah/ubah nama unit, merger beberapa unit ke satu unit tujuan, dan pemeriksaan hasil merger di halaman akun. Demo tidak mengubah akun asli, tidak mengirim email, dan kata sandi contoh tidak dapat digunakan untuk login. Reset hanya mensimulasikan status wajib ganti kata sandi; tidak mensimulasikan autentikasi satu kali pakai.

## Akun Super Admin di backend

Backend sudah mengenali role `super_admin` dan mengarahkan login ke `/super-admin/kontrol-akun`.
Akun awal dibuat melalui `SuperAdminRoleSeeder`:

- Email: `super@sip.ukdw.ac.id`
- Kata sandi awal: `password`

Jalankan dari folder backend jika menyiapkan database lokal lain:

```sh
php artisan db:seed --class=SuperAdminRoleSeeder
```

Seeder ini juga dipanggil oleh seeder akun demo saat `DatabaseSeeder` dijalankan di lingkungan selain production. Kata sandi disimpan sebagai hash. Menjalankan seeder ulang tidak mengganti password akun yang sudah ada. Super Admin tidak memiliki akses operasional pengadaan atau permission wildcard.
Login dan seluruh API pengelolaan tersedia. Dari folder backend, jalankan `php artisan migrate` sebelum memakai halaman dengan akun asli. Halaman memakai layanan sesungguhnya setelah login; rute demo tetap menggunakan data contoh.

## API backend

Semua respons sukses berbentuk `{ "data": ... }`, menggunakan session/CSRF dari `src/services/api.ts`. Backend mengembalikan `role_code: "super_admin"` pada login dan `/auth/me`. Semua endpoint berikut dilindungi autentikasi, CSRF, serta role Super Admin. Respons memakai `Cache-Control: private, no-store`.

| Method | Path                                                    | Body                                                    | `data`                                                        |
| ------ | ------------------------------------------------------- | ------------------------------------------------------- | ------------------------------------------------------------- |
| GET    | `/api/v1/super-admin/directory`                         | —                                                       | `{ accounts, units }`                                         |
| POST   | `/api/v1/super-admin/accounts/{user_id}/reset-password` | `{ delivery: "manual" \| "email" }`                     | `{ account, delivery, delivery_status, temporary_password? }` |
| POST   | `/api/v1/super-admin/units`                             | `{ code, name }`                                        | `{ accounts, units }` setelah perubahan                       |
| PATCH  | `/api/v1/super-admin/units/{unit_id}`                   | `{ name }`                                              | `{ accounts, units }` setelah perubahan                       |
| POST   | `/api/v1/super-admin/units/merge`                       | `{ source_unit_ids: number[], target_unit_id: number }` | `{ accounts, units }` setelah perubahan                       |

Account (`ManagedAccount`): `user_id`, `name`, `email` (nullable), `role_code`, `role_name`, `unit_id` (nullable), `password_reset_required`, `password_reset_at` (ISO timestamp atau null). Jangan mengirim password lama, hash password, atau credential lain dalam daftar akun.

Unit (`ManagedUnit`): `unit_id`, `code`, `name`, `status` (`active` atau `merged`), `merged_into_id` (nullable). Katalog tetap menggunakan baris unit di tabel `role`, dengan `role_id` sebagai ID unit yang stabil. `users.unit_id` menyimpan relasi unit dan terpisah dari `users.role_id` untuk hak akses. Kolom `role.access_code` mempertahankan role akses meskipun label unit berubah. Migrasi menghubungkan identitas unit lama ke relasi baru dan mempertahankan unit lama yang belum ada dalam katalog.

### Reset kata sandi

- Backend membuat kata sandi acak tepat 8 karakter secara kriptografis dan menyimpan hash pada akun. Frontend tidak memilih/mengirim kata sandi untuk akun asli.
- Untuk `manual`, respons mengandung `temporary_password` sekali dan `delivery_status: "ready"`. Kata sandi hanya berada di dialog hasil, dibersihkan saat ditutup atau halaman ditinggalkan, dan tidak disimpan dalam Pinia, `sessionStorage`, atau `localStorage`. Menyalin ke clipboard merupakan tindakan eksplisit pengguna.
- Untuk `email`, backend mengirim ke alamat terdaftar, mengembalikan `delivery_status: "queued"`, dan tidak mengembalikan `temporary_password`. Frontend juga membuang field credential jika salah dikirim pada mode email. Alamat contoh yang tidak menerima email dapat menggunakan mode manual.
- Reset membatalkan password sebelumnya dan seluruh sesi lama melalui `auth_version`. Password sementara kedaluwarsa setelah 24 jam; durasi dapat diatur dengan `SUPER_ADMIN_TEMP_PASSWORD_TTL_MINUTES`.
- Login mengunci baris akun dan mengonsumsi password sementara secara atomik. Password yang sudah dipakai tidak dapat digunakan untuk login lagi, termasuk jika pengguna keluar sebelum menyelesaikan penggantian; Super Admin perlu melakukan reset ulang.
- Akun masuk ke `/auth/ganti-kata-sandi`. Sampai kata sandi baru disimpan, backend hanya mengizinkan pemeriksaan sesi, CSRF, logout, dan perubahan password. Password baru harus 8–72 karakter, dikonfirmasi, dan berbeda dari password sementara. Sesi pemulihan juga berakhir saat password sementara kedaluwarsa.
- `PUT /api/v1/auth/password` menerima `{ password, password_confirmation }` pada sesi pemulihan. Untuk perubahan password biasa, `current_password` juga wajib. Semua role dapat mengganti password akun sendiri setelah verifikasi. Respons memuat `{ message, data: AuthenticatedUser }`.
- Login dibatasi 5 percobaan per email/IP dan 30 permintaan per IP per menit. Reset dibatasi 20 permintaan per Super Admin per menit. Reset dan perubahan unit dicatat dalam audit tanpa credential.
- Jangan mencatat credential pada log/analytics. Gunakan `Cache-Control: no-store` pada respons reset. Frontend tidak menyediakan tombol melihat kembali kata sandi; reset baru membuat credential baru.
- Reset akun sendiri diblokir pada kontrol akun dan backend. API memvalidasi akun dan alamat email yang tersedia.

### Unit dan merger

- Validasi kode/nama unik (case-insensitive, termasuk unit yang sudah digabung), kode maksimal 40 karakter, nama maksimal 150 karakter. Kode baru hanya huruf, angka, `_`, dan `-`, tanpa spasi. Kode tetap setelah dibuat.
- Sumber dan tujuan harus masih aktif, sumber minimal satu, dan tujuan tidak termasuk sumber. Validasi ulang terhadap kondisi database saat operasi dijalankan.
- Merger berjalan sebagai satu transaksi dengan penguncian katalog dan akun: pindahkan `users.unit_id` serta kode unit akun ke tujuan, pertahankan `role_id`, tandai sumber tidak aktif, dan simpan `merged_into_id`. Beberapa akun yang sudah ada dapat berada dalam unit tujuan yang sama.
- Permohonan, berkas, dan anggaran sebelumnya dipertahankan sebagai riwayat unit asal. Merger tidak otomatis menjumlahkan atau memindahkan pagu anggaran. Perhitungan anggaran menggunakan snapshot unit permohonan agar pemindahan akun tidak menghitung riwayat tersebut dua kali.
- Akses baca akun Unit Pemohon mengikuti unit aktif beserta seluruh sumber mergernya. Dashboard, pengajuan aktif, riwayat, filter tahun, detail, timeline, lampiran, surat permintaan pembelian, serta status dan ringkasan distribusi mencakup semua akun dalam unit tersebut. Merger bertahap dan alias nama lama ikut diperhitungkan, termasuk merger yang sudah dilakukan sebelum perubahan ini. Data unit lain tetap tertutup; parameter `user_id`, `email`, atau `scope` tidak dapat memperluas akses sesi yang sedang masuk. WR2 tetap menggunakan cakupan pengajuan pribadi dan antrean approval terpisah.
- Identitas unit pada permohonan lama tidak ditulis ulang. Hanya permohonan tanpa snapshot unit yang menggunakan keanggotaan unit akun pengajunya sebagai fallback. Hak revisi dan konfirmasi penerimaan tetap pada akun pengaju; frontend memakai `can_revise` dan `can_confirm_receipt` agar tombol tindakan hanya tampil untuk akun yang berwenang. Pengajuan baru memakai unit tujuan aktif, sementara pemindahan/jumlah pagu anggaran tetap merupakan pekerjaan terpisah.
- Jika tujuan merger sebelumnya kemudian digabung lagi, backend dan demo mengarahkan seluruh unit arsip terkait ke tujuan aktif terbaru.
- Endpoint `/api/v1/unit-kerja` langsung menampilkan katalog aktif terbaru; unit hasil merger tidak dapat dipilih dalam registrasi. Registrasi tetap membatasi pembuatan akun baru bila unit sudah memiliki akun, dengan validasi ulang dalam transaksi. Nama lama disimpan sebagai alias; kode unit tetap. Seeder katalog tidak menimpa perubahan nama atau mengaktifkan kembali unit hasil merger.
- Respons mutasi mengembalikan direktori terbaru supaya nama unit, jumlah akun, dan filter kedua halaman tetap sinkron.

Error mengikuti `ApiError`: HTTP non-2xx dengan `{ message, errors?: Record<string, string[]> }`. Frontend menampilkan kegagalan dan tidak menggantinya dengan keberhasilan demo.

## Pengiriman email

Atur SMTP/provider email asli pada `.env` backend. Contoh (ganti nilainya sesuai penyedia):

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.org
MAIL_PORT=587
MAIL_USERNAME=akun-smtp
MAIL_PASSWORD=kata-sandi-smtp
MAIL_FROM_ADDRESS=noreply@sip.ukdw.ac.id
MAIL_FROM_NAME="SIP UKDW"
FRONTEND_URL=http://localhost:5173
SUPER_ADMIN_TEMP_PASSWORD_TTL_MINUTES=1440
```

Jalankan `php artisan config:clear` setelah mengubah konfigurasi. Pengiriman menggunakan koneksi antrean `database`, tabel `jobs`, dan koneksi database yang sama dengan akun supaya reset dan penambahan job bersifat atomik. Payload job dienkripsi dengan `APP_KEY`; worker melewati job yang passwordnya sudah dipakai, kedaluwarsa, atau dibatalkan oleh reset baru. Mekanisme enkripsi mengikuti [dokumentasi antrean Laravel](https://laravel.com/docs/12.x/queues#encrypted-jobs).

```sh
php artisan queue:work database --tries=3 --timeout=30
```

Respons `queued` berarti email sudah masuk antrean, bukan konfirmasi email sudah diterima. SMTP masih perlu dikonfigurasi pada lingkungan lokal yang memakai `MAIL_MAILER=log`. Mode `log`, `array`, dan fallback yang mengandung keduanya ditolak sebelum password diubah agar credential tidak masuk log. Mode manual dapat dipakai tanpa konfigurasi email. Tidak ada email sungguhan yang dikirim selama pengujian.

## Verifikasi

Tes backend menggunakan database `si-pengadaan_ukdw_testing`, bukan database aplikasi:

```sh
php artisan test --filter="SuperAdmin|MergedUnitVisibility"
```

Verifikasi build dan type check: `npm run build`. Uji layanan demo (Node 22.12+ atau 24): `npm run test:super-admin`. Uji pemetaan warna status: `npm run test:ui`.

## Styling bersama

Card Kontrol Unit menjadi acuan untuk card Unit Pemohon, Unit Kasir, dan Unit Logistik. `src/assets/components.css` menyimpan styling `app-card`, header, toolbar, isi, dan tabel, serta alias card Super Admin. Card memakai latar putih, border tipis, sudut tegas, tanpa bayangan, dan judul 12px tebal dengan huruf kapital.

Badge status menggunakan tiga warna: hijau `#edf5ef` / `#2f6b3f`, kuning `#fff4d6` / `#8a5c0d`, dan merah `#fbeceb` / `#a33c35`. `src/utils/statusStyle.ts` memetakan status ke warna yang sama di daftar maupun detail. Berhasil/selesai memakai hijau, proses/revisi memakai kuning, dan ditolak/dibatalkan/gagal memakai merah. Status baru yang belum dikenal memakai kuning. Label status tetap tampil agar informasi tidak hanya bergantung pada warna.

Badge jenis barang supplier, jenis invoice/pembayaran, referensi permohonan, dan aktor riwayat menggunakan `status-badge status-badge--green` agar ukuran, jarak, sudut, font, dan warnanya mengikuti acuan Kontrol Unit. Label kategori ini tidak dipetakan sebagai status proses.

Tombol KRT, Unit Logistik, Unit Kasir, dan Unit Pemohon mengikuti acuan Kontrol Unit melalui `app-button` di `src/assets/components.css`. Class `sa-button` menggunakan definisi yang sama. Varian `app-button--primary` memakai hijau, `--secondary` memakai putih dengan border, `--warning` mengikuti tombol peringatan Kontrol Unit, dan `--danger` memakai merah untuk hapus/tolak. Tinggi minimum 40px, atau 34px dengan `--small` untuk aksi tabel dan header. Tombol ikon memakai `app-icon-button`, sedangkan tombol tampil/sembunyikan password memakai `app-input-button` agar tetap sesuai ukuran kolom input. Hover, fokus keyboard, kondisi disabled, dan reduced motion ditangani di styling bersama; label serta proses aksinya tetap sama.
