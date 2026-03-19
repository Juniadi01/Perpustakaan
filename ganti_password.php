<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekLogin();
$notif = getNotif();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lama  = $_POST['password_lama'] ?? '';
    $baru  = $_POST['password_baru'] ?? '';
    $ulang = $_POST['password_ulang'] ?? '';

    $stmt = $koneksi->prepare("SELECT password FROM users WHERE id_user=?");
    $stmt->bind_param('i',$_SESSION['id_user']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!password_verify($lama, $user['password'])) {
        setNotif('Password lama salah.','danger');
    } elseif (strlen($baru) < 6) {
        setNotif('Password baru minimal 6 karakter.','danger');
    } elseif ($baru !== $ulang) {
        setNotif('Konfirmasi password tidak cocok.','danger');
    } else {
        $hash = password_hash($baru, PASSWORD_DEFAULT);
        $upd  = $koneksi->prepare("UPDATE users SET password=? WHERE id_user=?");
        $upd->bind_param('si',$hash,$_SESSION['id_user']);
        $upd->execute() ? setNotif('Password berhasil diubah!','success') : setNotif('Gagal mengubah password.','danger');
        $upd->close();
    }
    header('Location: ganti_password.php');
    exit;
}
$notif = getNotif();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password – Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
</head>
<body>
<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
        <div>
            <div class="page-title">Ganti Password</div>
            <nav><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Ganti Password</li></ol></nav>
        </div>
    </div>
</div>

<div class="page-content" style="max-width:500px">

<?php if ($notif['msg']): ?>
<div class="alert alert-<?= $notif['status']==='success'?'success':'danger' ?> alert-dismissible fade show d-flex gap-2">
    <i class="bi bi-<?= $notif['status']==='success'?'check-circle-fill':'exclamation-triangle-fill' ?>"></i>
    <?= htmlspecialchars($notif['msg']) ?>
    <button class="btn-close ms-auto" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="content-card">
    <div class="card-head" style="background:linear-gradient(135deg,#1a3c5e,#2d6a9f);color:#fff">
        <h6 class="mb-0 fw-bold"><i class="bi bi-key-fill me-2"></i>Ubah Password Akun</h6>
    </div>
    <div class="card-body-inner">
        <form method="POST" id="frmPass">
            <div class="mb-3">
                <label class="form-label">Password Lama</label>
                <div class="input-group">
                    <input type="password" name="password_lama" id="p1" class="form-control" placeholder="Masukkan password lama" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('p1','e1')"><i class="bi bi-eye" id="e1"></i></button>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Password Baru</label>
                <div class="input-group">
                    <input type="password" name="password_baru" id="p2" class="form-control" placeholder="Min. 6 karakter" required minlength="6"
                           oninput="cekStrength(this.value)">
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('p2','e2')"><i class="bi bi-eye" id="e2"></i></button>
                </div>
                <div class="mt-1">
                    <div style="height:4px;background:#e9ecef;border-radius:2px">
                        <div id="strengthBar" style="height:100%;width:0%;border-radius:2px;transition:.3s"></div>
                    </div>
                    <div id="strengthText" class="text-muted" style="font-size:.75rem;margin-top:3px"></div>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Konfirmasi Password Baru</label>
                <div class="input-group">
                    <input type="password" name="password_ulang" id="p3" class="form-control" placeholder="Ulangi password baru" required
                           oninput="cekMatch()">
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePwd('p3','e3')"><i class="bi bi-eye" id="e3"></i></button>
                </div>
                <div id="matchInfo" class="mt-1" style="font-size:.75rem"></div>
            </div>
            <button type="submit" class="btn btn-primary-custom w-100 fw-bold py-2">
                <i class="bi bi-shield-check me-1"></i>Ubah Password
            </button>
        </form>
    </div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd(id, ico) {
    const el = document.getElementById(id), ic = document.getElementById(ico);
    el.type = el.type==='password'?'text':'password';
    ic.className = el.type==='password'?'bi bi-eye':'bi bi-eye-slash';
}
function cekStrength(v) {
    const bar = document.getElementById('strengthBar');
    const txt = document.getElementById('strengthText');
    let score = 0;
    if (v.length >= 6) score++;
    if (v.length >= 10) score++;
    if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    const levels = [{w:20,c:'#ef4444',t:'Sangat Lemah'},{w:40,c:'#f97316',t:'Lemah'},{w:60,c:'#eab308',t:'Cukup'},{w:80,c:'#22c55e',t:'Kuat'},{w:100,c:'#16a34a',t:'Sangat Kuat'}];
    const l = levels[score-1] || levels[0];
    bar.style.width = (score*20)+'%'; bar.style.background = l.c;
    txt.textContent = v ? l.t : '';  txt.style.color = l.c;
}
function cekMatch() {
    const p2 = document.getElementById('p2').value;
    const p3 = document.getElementById('p3').value;
    const el = document.getElementById('matchInfo');
    if (!p3) { el.textContent=''; return; }
    if (p2 === p3) { el.textContent='✅ Password cocok'; el.style.color='#16a34a'; }
    else { el.textContent='❌ Password tidak cocok'; el.style.color='#ef4444'; }
}
function toggleSidebar() { document.getElementById('sidebar').classList.toggle('show'); document.getElementById('overlay').classList.toggle('show'); }
</script>
</body>
</html>
