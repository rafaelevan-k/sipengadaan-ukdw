<!doctype html>
<html lang="id">
<body>
    <h1>Pemulihan akses SIP UKDW</h1>
    <p>Super Admin telah mereset kata sandi akun Anda.</p>
    <p>Kata sandi sementara: <strong>{{ $temporaryPassword }}</strong></p>
    <p>Kata sandi ini berlaku satu kali untuk login, sampai {{ \Carbon\Carbon::parse($expiresAt)->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB. Setelah masuk, Anda wajib membuat kata sandi baru sebelum mengakses aplikasi.</p>
    <p><a href="{{ $loginUrl }}">Masuk ke SIP UKDW</a></p>
    <p>Jika kata sandi sudah digunakan atau kedaluwarsa, hubungi Super Admin untuk reset ulang.</p>
</body>
</html>
