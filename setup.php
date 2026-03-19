<?php
/**
 * SETUP AKUN DEMO
 * Jalankan sekali: http://localhost/perpustakaan/setup.php
 * Hapus file ini setelah dijalankan.
 */
require_once 'koneksi.php';

$users = [
    ['admin',   password_hash('admin123',   PASSWORD_DEFAULT), 'Administrator',  'admin@perpus.com',   'admin'],
    ['pembaca', password_hash('pembaca123', PASSWORD_DEFAULT), 'Budi Santoso',   'budi@email.com',     'pembaca'],
];

$ok = 0; $skip = 0;
foreach ($users as [$username, $hash, $nama, $email, $role]) {
    $cek = $koneksi->prepare("SELECT id_user FROM users WHERE username=?");
    $cek->bind_param('s', $username);
    $cek->execute();
    $cek->store_result();
    if ($cek->num_rows > 0) { $skip++; $cek->close(); continue; }
    $cek->close();

    $ins = $koneksi->prepare("INSERT INTO users (username,password,nama,email,role) VALUES (?,?,?,?,?)");
    $ins->bind_param('sssss', $username, $hash, $nama, $email, $role);
    $ins->execute() ? $ok++ : null;
    $ins->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Setup Akun Demo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh">
<div class="card shadow border-0 p-4" style="max-width:480px;width:100%;border-radius:16px">
    <div class="text-center mb-3">
        <span style="font-size:3rem">📚</span>
        <h4 class="fw-bold mt-2">Setup Selesai!</h4>
    </div>
    <div class="alert alert-success"><b><?= $ok ?></b> akun berhasil dibuat · <b><?= $skip ?></b> akun sudah ada</div>

    <table class="table table-bordered table-sm mt-3">
        <thead class="table-dark"><tr><th>Username</th><th>Password</th><th>Role</th></tr></thead>
        <tbody>
            <tr><td><code>admin</code></td><td><code>admin123</code></td><td><span class="badge bg-danger">Admin</span></td></tr>
            <tr><td><code>pembaca</code></td><td><code>pembaca123</code></td><td><span class="badge bg-primary">Pembaca</span></td></tr>
        </tbody>
    </table>

    <div class="alert alert-warning small mt-3">
        ⚠️ <b>Hapus file <code>setup.php</code></b> setelah setup agar tidak disalahgunakan.
    </div>
    <a href="login.php" class="btn btn-primary w-100 mt-2">Pergi ke Halaman Login →</a>
</div>
</body>
</html>
