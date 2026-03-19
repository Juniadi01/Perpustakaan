<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekLogin();
$notif = getNotif();

$stmt = $koneksi->prepare("SELECT * FROM users WHERE id_user=?");
$stmt->bind_param('i', $_SESSION['id_user']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Stats pribadi
$tPinjam   = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user={$_SESSION['id_user']}"))['n'];
$tAktif    = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user={$_SESSION['id_user']} AND status IN ('dipinjam','terlambat')"))['n'];
$tDenda    = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COALESCE(SUM(denda),0) n FROM peminjaman WHERE id_user={$_SESSION['id_user']}"))['n'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil – Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
    <style>
        .avatar-wrap { position:relative; display:inline-block; }
        .avatar-wrap img, .avatar-wrap .avatar-placeholder {
            width:120px;height:120px;border-radius:50%;object-fit:cover;
            border:4px solid #fff;box-shadow:0 4px 15px rgba(0,0,0,.15);
        }
        .avatar-wrap .avatar-placeholder { background:#e3f0ff;display:flex;align-items:center;justify-content:center;font-size:3rem;color:#1a3c5e; }
        .avatar-wrap .change-btn { position:absolute;bottom:4px;right:4px;width:32px;height:32px;border-radius:50%;background:var(--accent);border:2px solid #fff;display:flex;align-items:center;justify-content:center;color:#fff;cursor:pointer;font-size:.85rem; }
    </style>
</head>
<body>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
        <div>
            <div class="page-title">Profil Saya</div>
            <nav><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Profil</li></ol></nav>
        </div>
    </div>
</div>

<div class="page-content" style="max-width:800px">

<?php if ($notif['msg']): ?>
<div class="alert alert-<?= $notif['status']==='success'?'success':'danger' ?> alert-dismissible fade show d-flex gap-2">
    <i class="bi bi-<?= $notif['status']==='success'?'check-circle-fill':'exclamation-triangle-fill' ?>"></i>
    <?= htmlspecialchars($notif['msg']) ?>
    <button class="btn-close ms-auto" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Profile Card -->
<div class="content-card mb-4">
    <div style="background:linear-gradient(135deg,#1a3c5e,#2d6a9f);height:100px;position:relative;border-radius:14px 14px 0 0"></div>
    <div class="p-4" style="margin-top:-50px">
        <div class="d-flex align-items-end gap-4 mb-3 flex-wrap">
            <div class="avatar-wrap">
                <?php
                $fp = 'uploads/profil/'.$user['foto_profil'];
                if (!empty($user['foto_profil']) && file_exists($fp)):
                ?>
                <img src="<?= $fp ?>" id="avatarImg" alt="Foto Profil">
                <?php else: ?>
                <div class="avatar-placeholder" id="avatarImg"><i class="bi bi-person-fill"></i></div>
                <?php endif; ?>
                <label for="fotoInput" class="change-btn" title="Ganti Foto"><i class="bi bi-camera-fill"></i></label>
            </div>
            <div style="margin-bottom:10px">
                <h4 class="fw-bold mb-0 mt-2" style="color:#1a3c5e"><?= htmlspecialchars($user['nama']) ?></h4>
                <span class="text-muted">@<?= htmlspecialchars($user['username']) ?></span>
                <span class="ms-2 badge <?= isAdmin()?'bg-danger':'bg-primary' ?>"><?= ucfirst($user['role']) ?></span>
            </div>
        </div>

        <!-- Stats -->
        <div class="row g-3 mb-4">
            <div class="col-4">
                <div class="text-center p-3 rounded-3" style="background:#f8fafc">
                    <div class="fs-4 fw-bold" style="color:#1a3c5e"><?= $tPinjam ?></div>
                    <div class="text-muted small">Total Pinjam</div>
                </div>
            </div>
            <div class="col-4">
                <div class="text-center p-3 rounded-3" style="background:#f8fafc">
                    <div class="fs-4 fw-bold" style="color:#d97706"><?= $tAktif ?></div>
                    <div class="text-muted small">Sedang Pinjam</div>
                </div>
            </div>
            <div class="col-4">
                <div class="text-center p-3 rounded-3" style="background:#f8fafc">
                    <div class="fs-4 fw-bold" style="color:#dc2626">Rp <?= number_format($tDenda,0,',','.') ?></div>
                    <div class="text-muted small">Total Denda</div>
                </div>
            </div>
        </div>

        <!-- Edit Form -->
        <form action="proses_profil.php" method="POST" enctype="multipart/form-data" id="frmProfil">
            <input type="file" name="foto_profil" id="fotoInput" class="d-none" accept=".jpg,.jpeg,.png">
            <input type="hidden" name="foto_lama" value="<?= htmlspecialchars($user['foto_profil']) ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama']) ?>" required maxlength="100">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Username</label>
                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                    <div class="text-muted" style="font-size:.75rem">Username tidak dapat diubah</div>
                </div>
                <div class="col-12">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" placeholder="email@contoh.com" maxlength="100">
                </div>
            </div>
            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-primary-custom px-4 fw-semibold">
                    <i class="bi bi-save-fill me-1"></i>Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<div class="text-center">
    <a href="ganti_password.php" class="btn btn-outline-secondary px-4">
        <i class="bi bi-key-fill me-1"></i>Ganti Password
    </a>
</div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('fotoInput').addEventListener('change', function() {
    const f = this.files[0]; if (!f) return;
    if (!['image/jpeg','image/jpg','image/png'].includes(f.type)) { alert('Format harus JPG/PNG'); this.value=''; return; }
    if (f.size > 2*1024*1024) { alert('Ukuran > 2MB'); this.value=''; return; }
    const r = new FileReader();
    r.onload = e => {
        const wrap = document.getElementById('avatarImg');
        if (wrap.tagName === 'IMG') wrap.src = e.target.result;
        else wrap.outerHTML = `<img id="avatarImg" src="${e.target.result}" style="width:120px;height:120px;border-radius:50%;object-fit:cover;border:4px solid #fff;box-shadow:0 4px 15px rgba(0,0,0,.15)">`;
    };
    r.readAsDataURL(f);
    // Auto submit
    document.getElementById('frmProfil').submit();
});
function toggleSidebar() { document.getElementById('sidebar').classList.toggle('show'); document.getElementById('overlay').classList.toggle('show'); }
</script>
</body>
</html>
