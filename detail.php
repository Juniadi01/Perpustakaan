<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekLogin();

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$stmt = $koneksi->prepare("SELECT * FROM buku WHERE id_buku=?");
$stmt->bind_param('i',$id);
$stmt->execute();
$buku = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$buku) { header('Location: index.php'); exit; }

// Cek apakah user ini sedang meminjam buku yang sama
$cekPinjam = $koneksi->prepare(
    "SELECT id_pinjam FROM peminjaman WHERE id_user=? AND id_buku=? AND status IN ('dipinjam','terlambat') LIMIT 1");
$cekPinjam->bind_param('ii',$_SESSION['id_user'],$id);
$cekPinjam->execute(); $cekPinjam->store_result();
$sedangPinjam = ($cekPinjam->num_rows > 0);
$cekPinjam->close();

// Riwayat peminjaman
$qPinjam = $koneksi->prepare(
    "SELECT p.*, u.nama FROM peminjaman p JOIN users u ON p.id_user=u.id_user
     WHERE p.id_buku=? ORDER BY p.created_at DESC LIMIT " . (isAdmin() ? 10 : 5));
$qPinjam->bind_param('i',$id);
$qPinjam->execute();
$rPinjam = $qPinjam->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($buku['judul_buku']) ?> – Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
    <style>
        .book-cover { max-height:320px; border-radius:14px; box-shadow:0 8px 30px rgba(0,0,0,.2); }
        .info-row { padding:10px 0; border-bottom:1px solid #f0f0f0; display:flex; gap:12px; }
        .info-row:last-child { border-bottom:none; }
        .info-label { font-size:.8rem; font-weight:700; color:#9ca3af; text-transform:uppercase; min-width:120px; }
        .info-val { font-size:.92rem; color:#1f2937; }
    </style>
</head>
<body>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
        <div>
            <div class="page-title">Detail Buku</div>
            <nav><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="index.php">Katalog</a></li>
                <li class="breadcrumb-item active">Detail</li>
            </ol></nav>
        </div>
    </div>
    <div class="d-flex gap-2">
        <?php if (isAdmin()): ?>
        <a href="edit.php?id=<?= $buku['id_buku'] ?>" class="btn btn-warning btn-sm px-3">
            <i class="bi bi-pencil-fill me-1"></i>Edit
        </a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-outline-secondary btn-sm px-3">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>
</div>

<div class="page-content">
<div class="row g-4">
    <!-- Foto & Info Singkat -->
    <div class="col-md-4">
        <div class="content-card text-center p-4">
            <?php $fp='uploads/'.$buku['foto_sampul'];
            if (!empty($buku['foto_sampul']) && file_exists($fp)): ?>
            <img src="<?= $fp ?>" class="book-cover img-fluid mb-3" alt="Cover">
            <?php else: ?>
            <div style="height:220px;background:#f1f5f9;border-radius:14px;display:flex;align-items:center;justify-content:center;margin-bottom:16px">
                <i class="bi bi-book" style="font-size:4rem;color:#cbd5e1"></i>
            </div>
            <?php endif; ?>

            <h5 class="fw-bold" style="color:#1a3c5e"><?= htmlspecialchars($buku['judul_buku']) ?></h5>
            <p class="text-muted mb-2"><?= htmlspecialchars($buku['penulis']) ?></p>
            <span class="badge-kat"><?= htmlspecialchars($buku['kategori']) ?></span>

            <div class="mt-3 p-3 rounded-3" style="background:#f8fafc">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-muted small">Total Eksemplar</span><b><?= $buku['jumlah_buku'] ?></b>
                </div>
                <div class="d-flex justify-content-between">
                    <span class="text-muted small">Stok Tersedia</span>
                    <?php $stok=(int)$buku['stok_tersedia'];
                    $cls = $stok>2?'stok-good':($stok>0?'stok-warn':'stok-empty');
                    $col = $stok>2?'#16a34a':($stok>0?'#d97706':'#dc2626'); ?>
                    <b style="color:<?= $col ?>"><?= $stok ?> buku</b>
                </div>
            </div>

            <?php if (!isAdmin()): ?>
                <?php if ($sedangPinjam): ?>
                <div class="alert alert-warning small mt-3 mb-0">
                    <i class="bi bi-info-circle me-1"></i>Kamu sedang meminjam buku ini.
                </div>
                <?php elseif ($stok > 0): ?>
                <a href="#" id="btnPinjam" class="btn btn-accent w-100 mt-3 fw-semibold"
                   data-bs-toggle="modal" data-bs-target="#modalPinjam">
                    <i class="bi bi-bookmark-plus-fill me-1"></i>Ajukan Pinjam
                </a>
                <?php else: ?>
                <button class="btn btn-secondary w-100 mt-3" disabled>
                    <i class="bi bi-x-circle me-1"></i>Stok Habis
                </button>
                <a href="request_buku.php" class="btn btn-outline-primary w-100 mt-2 btn-sm">
                    <i class="bi bi-envelope me-1"></i>Request ke Admin
                </a>
                <?php endif; ?>
            <?php else: ?>
                <!-- Admin: tombol kelola -->
                <div class="d-grid gap-2 mt-3">
                    <a href="edit.php?id=<?= $buku['id_buku'] ?>" class="btn btn-warning btn-sm">
                        <i class="bi bi-pencil me-1"></i>Edit Buku
                    </a>
                    <button onclick="konfirmasiHapus(<?= $buku['id_buku'] ?>,'<?= htmlspecialchars(addslashes($buku['judul_buku'])) ?>')"
                            class="btn btn-danger btn-sm">
                        <i class="bi bi-trash me-1"></i>Hapus Buku
                    </button>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Detail -->
    <div class="col-md-8">
        <div class="content-card mb-4">
            <div class="card-head"><h6><i class="bi bi-info-circle me-2"></i>Informasi Buku</h6></div>
            <div class="card-body-inner">
                <div class="info-row"><div class="info-label">Kode Buku</div><div class="info-val"><code><?= htmlspecialchars($buku['kode_buku']) ?></code></div></div>
                <div class="info-row"><div class="info-label">Penerbit</div><div class="info-val"><?= htmlspecialchars($buku['penerbit']?:'-') ?></div></div>
                <div class="info-row"><div class="info-label">Tahun Terbit</div><div class="info-val"><?= $buku['tahun_terbit']?:'-' ?></div></div>
                <div class="info-row"><div class="info-label">Tanggal Masuk</div><div class="info-val"><?= $buku['tanggal_masuk']?date('d F Y',strtotime($buku['tanggal_masuk'])):'-' ?></div></div>
                <div class="info-row">
                    <div class="info-label">Deskripsi</div>
                    <div class="info-val" style="line-height:1.7"><?= nl2br(htmlspecialchars($buku['deskripsi']?:'Tidak ada deskripsi.')) ?></div>
                </div>
            </div>
        </div>

        <!-- Riwayat Peminjaman -->
        <div class="content-card">
            <div class="card-head">
                <h6><i class="bi bi-clock-history me-2"></i>
                    <?= isAdmin() ? 'Riwayat Peminjaman' : 'Status Peminjaman' ?>
                </h6>
            </div>
            <div class="table-responsive">
                <table class="table mb-0">
                    <thead><tr>
                        <th>Peminjam</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Status</th>
                    </tr></thead>
                    <tbody>
                    <?php $cnt=0; while ($rp=$rPinjam->fetch_assoc()): $cnt++; ?>
                    <tr>
                        <td><?= htmlspecialchars($rp['nama']) ?></td>
                        <td><?= date('d/m/Y',strtotime($rp['tanggal_pinjam'])) ?></td>
                        <td><?= $rp['tanggal_kembali_aktual']?date('d/m/Y',strtotime($rp['tanggal_kembali_aktual'])):'<span class="text-muted">Belum</span>' ?></td>
                        <td>
                            <?php if ($rp['status']==='dipinjam') echo '<span class="badge-dipinjam">Dipinjam</span>';
                            elseif($rp['status']==='dikembalikan') echo '<span class="badge-kembali">Dikembalikan</span>';
                            else echo '<span class="badge-terlambat">Terlambat</span>'; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php if ($cnt===0): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">Buku ini belum pernah dipinjam</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
</div>

<!-- Modal Pinjam (pembaca) -->
<?php if (!isAdmin() && !$sedangPinjam && (int)$buku['stok_tersedia'] > 0): ?>
<div class="modal fade" id="modalPinjam" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background:var(--primary);color:#fff">
                <h6 class="modal-title"><i class="bi bi-bookmark-plus me-2"></i>Ajukan Peminjaman</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_pinjam.php" method="POST">
                <input type="hidden" name="id_buku" value="<?= $buku['id_buku'] ?>">
                <input type="hidden" name="id_user" value="<?= $_SESSION['id_user'] ?>">
                <div class="modal-body">
                    <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3" style="background:#f0f6ff">
                        <i class="bi bi-book-fill" style="font-size:1.5rem;color:#1a3c5e"></i>
                        <div>
                            <div class="fw-semibold"><?= htmlspecialchars($buku['judul_buku']) ?></div>
                            <div class="text-muted small"><?= htmlspecialchars($buku['penulis']) ?></div>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Tanggal Pinjam</label>
                            <input type="date" name="tanggal_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Tanggal Kembali</label>
                            <input type="date" name="tanggal_kembali_rencana" class="form-control"
                                   value="<?= date('Y-m-d',strtotime('+7 days')) ?>" required>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label fw-semibold">Catatan (opsional)</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Catatan tambahan..."></textarea>
                    </div>
                    <div class="alert alert-info small py-2 mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>Denda keterlambatan: <b>Rp <?= number_format(DENDA_PER_HARI) ?>/hari</b>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-accent fw-semibold"><i class="bi bi-send me-1"></i>Ajukan Pinjam</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal hapus (admin) -->
<?php if (isAdmin()): ?>
<div class="modal fade" id="modalHapus" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title"><i class="bi bi-trash me-2"></i>Konfirmasi Hapus</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center py-4">
                <p>Hapus buku: <b id="namaHapus"></b>?</p>
                <p class="text-danger small">Data yang dihapus tidak dapat dikembalikan.</p>
            </div>
            <div class="modal-footer border-0">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <a href="#" id="linkHapus" class="btn btn-danger">Hapus</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
<?php if (isAdmin()): ?>
function konfirmasiHapus(id, nama) {
    document.getElementById('namaHapus').textContent = nama;
    document.getElementById('linkHapus').href = 'hapus.php?id=' + id;
    new bootstrap.Modal(document.getElementById('modalHapus')).show();
}
<?php endif; ?>
// Scroll ke form pinjam jika hash #pinjam
if (location.hash === '#pinjam') {
    const btn = document.getElementById('btnPinjam');
    if (btn) { setTimeout(() => btn.click(), 300); }
}
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('overlay').classList.toggle('show');
}
</script>
</body>
</html>
