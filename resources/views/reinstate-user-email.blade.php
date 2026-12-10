<!DOCTYPE html>
<html lang="id">
<body>
    <p>Halo {{ $user->name }},</p>

    <p>Akun presensi Anda telah diaktifkan kembali.</p>

    <p>
        Email: <strong>{{ $user->email }}</strong><br>
        DB code: <strong>{{ $dbCode }}</strong><br>
        Password sementara: <strong>{{ $temporaryPassword }}</strong>
    </p>

    <p>Anda wajib mengganti password sementara setelah login pertama.</p>

    <p><a href="{{ $loginUrl }}">Masuk ke aplikasi presensi</a></p>
</body>
</html>
