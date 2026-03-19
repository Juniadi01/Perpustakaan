<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekAdmin();


$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$stmt = $koneksi->prepare("SELECT * FROM buku WHERE id_buku=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$buku = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$buku) { setNotif('Data tidak ditemukan.','danger'); header('Location: index.php'); exit; }

$qKat = mysqli_query($koneksi,"SELECT DISTINCT kategori FROM buku WHERE kategori!='' ORDER BY kategori");
$kats = [];
while ($r = mysqli_fetch_assoc($qKat)) $kats[] = $r['kategori'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Buku – Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
    <style>
        .upload-zone { border:2px dashed #d1d5db;border-radius:12px;padding:22px;text-align:center;cursor:pointer;transition:.2s;background:#fafafa; }
        .upload-zone:hover,.upload-zone.has-file { border-color:#22c55e;background:#f0fdf4; }
        .section-title { font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#9ca3af;border-bottom:1.5px solid #e5e7eb;padding-bottom:6px;margin-bottom:16px; }
    </style>
</head>
<body>
<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
        <div>
            <div class="page-title">Edit Buku</div>
            <nav><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="index.php">Katalog</a></li>
                <li class="breadcrumb-item active">Edit</li>
            </ol></nav>
        </div>
    </div>
    <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
</div>

<div class="page-content" style="max-width:900px">
<div class="content-card">
    <div class="card-head" style="background:linear-gradient(135deg,#d97706,#f59e0b);color:#fff">
        <h6 class="mb-0 fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Data Buku</h6>
        <small style="opacity:.8">ID: <?= $buku['id_buku'] ?></small>
    </div>
    <div class="card-body-inner">
    <form action="proses_edit.php" method="POST" enctype="multipart/form-data" id="frmEdit" novalidate>
        <input type="hidden" name="id_buku" value="<?= $buku['id_buku'] ?>">
        <input type="hidden" name="foto_lama" value="<?= htmlspecialchars($buku['foto_sampul']) ?>">

        <p class="section-title"><i class="bi bi-info-circle me-1"></i>Identitas Buku</p>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Kode Buku <span style="color:red">*</span></label>
                <input type="text" name="kode_buku" id="kode_buku" class="form-control" value="<?= htmlspecialchars($buku['kode_buku']) ?>" required maxlength="50">
            </div>
            <div class="col-md-8">
                <label class="form-label">Judul Buku <span style="color:red">*</span></label>
                <input type="text" name="judul_buku" id="judul_buku" class="form-control" value="<?= htmlspecialchars($buku['judul_buku']) ?>" required maxlength="150">
            </div>
            <div class="col-md-6">
                <label class="form-label">Penulis <span style="color:red">*</span></label>
                <input type="text" name="penulis" id="penulis" class="form-control" value="<?= htmlspecialchars($buku['penulis']) ?>" required maxlength="150">
            </div>
            <div class="col-md-6">
                <label class="form-label">Penerbit</label>
                <input type="text" name="penerbit" class="form-control" value="<?= htmlspecialchars($buku['penerbit']) ?>" maxlength="150">
            </div>
        </div>

        <p class="section-title mt-4"><i class="bi bi-calendar-event me-1"></i>Detail Penerbitan</p>
        <div class="row g-3">
            <div class="col-md-3"><label class="form-label">Tahun Terbit</label>
                <input type="number" name="tahun_terbit" class="form-control" value="<?= $buku['tahun_terbit'] ?>" min="1900" max="<?= date('Y') ?>"></div>
            <div class="col-md-3"><label class="form-label">Jumlah Buku</label>
                <input type="number" name="jumlah_buku" class="form-control" value="<?= (int)$buku['jumlah_buku'] ?>" min="0"></div>
            <div class="col-md-3"><label class="form-label">Kategori</label>
                <input type="text" name="kategori" class="form-control" value="<?= htmlspecialchars($buku['kategori']) ?>" list="katList" maxlength="100">
                <datalist id="katList"><?php foreach ($kats as $k): ?><option value="<?= htmlspecialchars($k) ?>"><?php endforeach; ?></datalist></div>
            <div class="col-md-3"><label class="form-label">Tanggal Masuk</label>
                <input type="date" name="tanggal_masuk" class="form-control" value="<?= $buku['tanggal_masuk'] ?>"></div>
        </div>

        <p class="section-title mt-4"><i class="bi bi-text-paragraph me-1"></i>Deskripsi</p>
        <textarea name="deskripsi" id="deskripsi" class="form-control" rows="3" maxlength="1000"
                  oninput="document.getElementById('ctr').textContent=this.value.length"><?= htmlspecialchars($buku['deskripsi']) ?></textarea>
        <div class="text-end text-muted" style="font-size:.75rem"><span id="ctr"><?= strlen($buku['deskripsi']) ?></span>/1000</div>

        <p class="section-title mt-4"><i class="bi bi-image me-1"></i>Foto Sampul</p>
        <div class="row g-3 align-items-center">
            <div class="col-md-4 text-center">
                <?php $fp = 'uploads/'.$buku['foto_sampul'];
                if (!empty($buku['foto_sampul']) && file_exists($fp)): ?>
                <img src="<?= $fp ?>" id="fotoPreview" style="max-height:180px;border-radius:10px;box-shadow:0 3px 12px rgba(0,0,0,.15)" class="img-fluid">
                <div class="mt-1 small text-muted">Foto saat ini</div>
                <?php else: ?>
                <div id="fotoPreview" class="text-muted"><i class="bi bi-image" style="font-size:3rem;opacity:.3"></i><p class="small">Belum ada foto</p></div>
                <?php endif; ?>
            </div>
            <div class="col-md-8">
                <label for="foto_input" class="upload-zone d-block" id="zone">
                    <i class="bi bi-arrow-repeat" style="font-size:2rem;color:#94a3b8;display:block;margin-bottom:6px"></i>
                    <div class="fw-semibold text-secondary" id="zoneText">Klik untuk ganti foto (opsional)</div>
                    <div class="text-muted small mt-1">JPG, PNG • Maks. 2 MB</div>
                </label>
                <input type="file" name="foto_sampul" id="foto_input" class="d-none" accept=".jpg,.jpeg,.png">
                <div class="text-danger small mt-1" id="fotoErr"></div>
            </div>
        </div>

        <hr class="mt-4">
        <div class="d-flex justify-content-end gap-2">
            <a href="index.php" class="btn btn-outline-secondary px-4"><i class="bi bi-x-lg me-1"></i>Batal</a>
            <button type="submit" class="btn btn-warning px-4 fw-bold" id="btnSave">
                <i class="bi bi-save-fill me-1"></i>Simpan Perubahan
            </button>
        </div>
    </form>
    </div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('foto_input').addEventListener('change', function() {
    const f = this.files[0]; if (!f) return;
    const err = document.getElementById('fotoErr');
    if (!['image/jpeg','image/jpg','image/png'].includes(f.type)) { err.textContent='Format tidak valid'; this.value=''; return; }
    if (f.size > 2*1024*1024) { err.textContent='Ukuran > 2MB'; this.value=''; return; }
    err.textContent='';
    document.getElementById('zone').classList.add('has-file');
    document.getElementById('zoneText').textContent = f.name;
    const r = new FileReader();
    r.onload = e => { document.getElementById('fotoPreview').outerHTML = `<img id="fotoPreview" src="${e.target.result}" style="max-height:180px;border-radius:10px;box-shadow:0 3px 12px rgba(0,0,0,.15)" class="img-fluid">`; };
    r.readAsDataURL(f);
});
document.getElementById('frmEdit').addEventListener('submit', function(e) {
    let ok = true;
    ['kode_buku','judul_buku','penulis'].forEach(id => {
        const el = document.getElementById(id);
        if (!el.value.trim()) { el.classList.add('is-invalid'); ok = false; } else el.classList.remove('is-invalid');
    });
    if (!ok) { e.preventDefault(); return; }
    const btn = document.getElementById('btnSave');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
    btn.disabled = true;
});
function toggleSidebar() { document.getElementById('sidebar').classList.toggle('show'); document.getElementById('overlay').classList.toggle('show'); }
</script>
</body>
</html>
