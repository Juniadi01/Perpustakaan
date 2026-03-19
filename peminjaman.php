<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekLogin();
$notif = getNotif();

// Auto-update status terlambat
mysqli_query($koneksi,
    "UPDATE peminjaman SET status='terlambat'
     WHERE status='dipinjam' AND tanggal_kembali_rencana < CURDATE()");

$status_filter = $_GET['status'] ?? '';
$cari = trim($_GET['cari'] ?? '');
$limit = 10;
$page  = max(1,(int)($_GET['page'] ?? 1));
$offset = ($page-1)*$limit;

// Pembaca hanya lihat milik sendiri
$userFilter = isAdmin() ? "" : "AND p.id_user = {$_SESSION['id_user']}";

$where = "WHERE 1=1 $userFilter";
if ($status_filter) $where .= " AND p.status='".mysqli_real_escape_string($koneksi,$status_filter)."'";
if ($cari && isAdmin()) $where .= " AND (u.nama LIKE '%".mysqli_real_escape_string($koneksi,$cari)."%' OR b.judul_buku LIKE '%".mysqli_real_escape_string($koneksi,$cari)."%')";
elseif ($cari) $where .= " AND b.judul_buku LIKE '%".mysqli_real_escape_string($koneksi,$cari)."%'";

$sqlCount = "SELECT COUNT(*) n FROM peminjaman p JOIN users u ON p.id_user=u.id_user JOIN buku b ON p.id_buku=b.id_buku $where";
$total_rows = mysqli_fetch_assoc(mysqli_query($koneksi,$sqlCount))['n'];
$total_pages = max(1, ceil($total_rows/$limit));

$sql = "SELECT p.*, u.nama, u.username, b.judul_buku, b.kode_buku
        FROM peminjaman p
        JOIN users u ON p.id_user=u.id_user
        JOIN buku b ON p.id_buku=b.id_buku
        $where ORDER BY p.created_at DESC LIMIT $limit OFFSET $offset";
$result = mysqli_query($koneksi,$sql);

// Stats
if (isAdmin()) {
    $sDipinjam  = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE status='dipinjam'"))['n'];
    $sTerlambat = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE status='terlambat'"))['n'];
    $sKembali   = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE status='dikembalikan'"))['n'];
    $totalDenda = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COALESCE(SUM(denda),0) n FROM peminjaman"))['n'];
} else {
    $uid = $_SESSION['id_user'];
    $sDipinjam  = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user=$uid AND status='dipinjam'"))['n'];
    $sTerlambat = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user=$uid AND status='terlambat'"))['n'];
    $sKembali   = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user=$uid AND status='dikembalikan'"))['n'];
    $totalDenda = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COALESCE(SUM(denda),0) n FROM peminjaman WHERE id_user=$uid"))['n'];
}

// Buku tersedia (untuk modal admin)
$bukus = isAdmin() ? mysqli_query($koneksi,"SELECT id_buku,kode_buku,judul_buku,stok_tersedia FROM buku WHERE stok_tersedia>0 ORDER BY judul_buku") : null;
$users_list = isAdmin() ? mysqli_query($koneksi,"SELECT id_user,nama,username FROM users ORDER BY nama") : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isAdmin() ? 'Peminjaman' : 'Pinjaman Saya' ?> – Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
</head>
<body>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
        <div>
            <div class="page-title">
                <i class="bi bi-<?= isAdmin()?'arrow-left-right':'bookmark-fill' ?> me-2"></i>
                <?= isAdmin() ? 'Manajemen Peminjaman' : 'Pinjaman Saya' ?>
            </div>
            <nav><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active"><?= isAdmin() ? 'Peminjaman' : 'Pinjaman Saya' ?></li>
            </ol></nav>
        </div>
    </div>
    <?php if (isAdmin()): ?>
    <button class="btn btn-accent fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#modalPinjam">
        <i class="bi bi-plus-circle-fill me-1"></i>Catat Pinjaman
    </button>
    <?php else: ?>
    <a href="index.php" class="btn btn-primary-custom fw-semibold px-3">
        <i class="bi bi-book me-1"></i>Cari Buku
    </a>
    <?php endif; ?>
</div>

<div class="page-content">

<?php if ($notif['msg']): ?>
<div class="alert alert-<?= $notif['status']==='success'?'success':'danger' ?> alert-dismissible fade show d-flex gap-2">
    <i class="bi bi-<?= $notif['status']==='success'?'check-circle-fill':'exclamation-triangle-fill' ?>"></i>
    <?= htmlspecialchars($notif['msg']) ?>
    <button class="btn-close ms-auto" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (!isAdmin() && $sTerlambat > 0): ?>
<div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
    <div>Kamu memiliki <b><?= $sTerlambat ?> buku terlambat dikembalikan</b>! Segera kembalikan untuk menghindari denda lebih besar.</div>
</div>
<?php endif; ?>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card-stat">
            <div class="icon" style="background:#fef3c7;color:#d97706"><i class="bi bi-book-half"></i></div>
            <div><div class="val"><?= $sDipinjam ?></div><div class="lbl">Sedang Dipinjam</div></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card-stat">
            <div class="icon" style="background:#fee2e2;color:#dc2626"><i class="bi bi-clock-history"></i></div>
            <div><div class="val"><?= $sTerlambat ?></div><div class="lbl">Terlambat</div></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card-stat">
            <div class="icon" style="background:#d1fae5;color:#059669"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="val"><?= $sKembali ?></div><div class="lbl">Dikembalikan</div></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card-stat">
            <div class="icon" style="background:#f5f3ff;color:#7c3aed"><i class="bi bi-cash-coin"></i></div>
            <div><div class="val" style="font-size:1.1rem">Rp <?= number_format($totalDenda,0,',','.') ?></div>
            <div class="lbl"><?= isAdmin()?'Total':'Total' ?> Denda</div></div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="content-card mb-4">
    <div class="card-body-inner py-3">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="text" name="cari" class="form-control" style="max-width:260px"
                   placeholder="<?= isAdmin()?'Cari nama / judul...':'Cari judul buku...' ?>"
                   value="<?= htmlspecialchars($cari) ?>">
            <select name="status" class="form-select" style="width:auto">
                <option value="">Semua Status</option>
                <option value="dipinjam"     <?= $status_filter==='dipinjam'    ?'selected':'' ?>>Dipinjam</option>
                <option value="terlambat"    <?= $status_filter==='terlambat'   ?'selected':'' ?>>Terlambat</option>
                <option value="dikembalikan" <?= $status_filter==='dikembalikan'?'selected':'' ?>>Dikembalikan</option>
            </select>
            <button type="submit" class="btn btn-primary-custom px-4">Filter</button>
            <?php if ($cari||$status_filter): ?>
            <a href="peminjaman.php" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Table -->
<div class="content-card">
    <div class="card-head">
        <h6><i class="bi bi-table me-1"></i>Data Peminjaman</h6>
        <span class="text-muted small">Total: <b><?= $total_rows ?></b> transaksi</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <?php if (isAdmin()): ?><th>Peminjam</th><?php endif; ?>
                    <th>Buku</th>
                    <th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Aktual</th>
                    <th>Denda</th><th>Status</th>
                    <?php if (isAdmin()): ?><th class="text-center">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php $no=$offset+1; $cnt=0; while ($row=mysqli_fetch_assoc($result)): $cnt++; ?>
            <tr <?= $row['status']==='terlambat'?'style="background:#fff5f5"':'' ?>>
                <td class="text-muted"><?= $no++ ?></td>
                <?php if (isAdmin()): ?>
                <td>
                    <div class="fw-semibold small"><?= htmlspecialchars($row['nama']) ?></div>
                    <div class="text-muted" style="font-size:.72rem">@<?= $row['username'] ?></div>
                </td>
                <?php endif; ?>
                <td>
                    <div class="fw-semibold" style="font-size:.88rem;max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        <?= htmlspecialchars($row['judul_buku']) ?>
                    </div>
                    <code class="small"><?= $row['kode_buku'] ?></code>
                </td>
                <td><?= date('d/m/Y',strtotime($row['tanggal_pinjam'])) ?></td>
                <td><?= date('d/m/Y',strtotime($row['tanggal_kembali_rencana'])) ?></td>
                <td><?= $row['tanggal_kembali_aktual'] ? date('d/m/Y',strtotime($row['tanggal_kembali_aktual'])) : '<span class="text-muted">—</span>' ?></td>
                <td>
                    <?php if ($row['denda'] > 0): ?>
                    <span class="text-danger fw-bold small">Rp <?= number_format($row['denda'],0,',','.') ?></span>
                    <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                </td>
                <td>
                    <?php if ($row['status']==='dipinjam') echo '<span class="badge-dipinjam">Dipinjam</span>';
                    elseif($row['status']==='dikembalikan') echo '<span class="badge-kembali">Dikembalikan</span>';
                    else echo '<span class="badge-terlambat">⚠ Terlambat</span>'; ?>
                </td>
                <?php if (isAdmin()): ?>
                <td class="text-center">
                    <?php if ($row['status'] !== 'dikembalikan'): ?>
                    <button onclick="konfirmasiKembali(<?= $row['id_pinjam'] ?>,'<?= htmlspecialchars(addslashes($row['nama'])) ?>','<?= htmlspecialchars(addslashes($row['judul_buku'])) ?>','<?= $row['tanggal_kembali_rencana'] ?>')"
                            class="btn btn-sm btn-success px-2">
                        <i class="bi bi-arrow-return-left me-1"></i>Kembalikan
                    </button>
                    <?php else: ?><span class="text-muted small">Selesai</span><?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
            <?php endwhile; ?>
            <?php if ($cnt===0): ?>
            <tr><td colspan="<?= isAdmin()?10:8 ?>" class="text-center py-5 text-muted">
                <i class="bi bi-inbox d-block" style="font-size:3rem;opacity:.3"></i>
                <div class="mt-2"><?= isAdmin()?'Tidak ada data peminjaman':'Kamu belum memiliki pinjaman buku' ?></div>
                <?php if (!isAdmin()): ?><a href="index.php" class="btn btn-accent mt-3 px-4">Cari Buku Sekarang</a><?php endif; ?>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="text-muted small">Halaman <b><?= $page ?></b> dari <b><?= $total_pages ?></b></div>
        <nav><ul class="pagination mb-0">
            <?php $qStr=http_build_query(array_filter(['cari'=>$cari,'status'=>$status_filter]));
            if ($page>1): ?><li class="page-item"><a class="page-link" href="?<?= $qStr ?>&page=<?= $page-1 ?>"><i class="bi bi-chevron-left"></i></a></li><?php endif;
            for ($i=max(1,$page-2);$i<=min($total_pages,$page+2);$i++): ?>
            <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?<?= $qStr ?>&page=<?= $i ?>"><?= $i ?></a></li>
            <?php endfor;
            if ($page<$total_pages): ?><li class="page-item"><a class="page-link" href="?<?= $qStr ?>&page=<?= $page+1 ?>"><i class="bi bi-chevron-right"></i></a></li><?php endif; ?>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
</div>
</div>

<?php if (isAdmin()): ?>
<!-- Modal Catat Pinjaman -->
<div class="modal fade" id="modalPinjam" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background:var(--primary);color:#fff">
                <h6 class="modal-title"><i class="bi bi-bookmark-plus me-2"></i>Catat Peminjaman Baru</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_pinjam.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Peminjam</label>
                        <select name="id_user" class="form-select" required>
                            <option value="">-- Pilih Pengguna --</option>
                            <?php while ($u=mysqli_fetch_assoc($users_list)): ?>
                            <option value="<?= $u['id_user'] ?>"><?= htmlspecialchars($u['nama']) ?> (@<?= $u['username'] ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Buku</label>
                        <select name="id_buku" class="form-select" required>
                            <option value="">-- Pilih Buku --</option>
                            <?php while ($bk=mysqli_fetch_assoc($bukus)): ?>
                            <option value="<?= $bk['id_buku'] ?>">[<?= $bk['kode_buku'] ?>] <?= htmlspecialchars($bk['judul_buku']) ?> (Stok: <?= $bk['stok_tersedia'] ?>)</option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label fw-semibold">Tgl Pinjam</label>
                            <input type="date" name="tanggal_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                        <div class="col-6"><label class="form-label fw-semibold">Tgl Kembali</label>
                            <input type="date" name="tanggal_kembali_rencana" class="form-control" value="<?= date('Y-m-d',strtotime('+7 days')) ?>" required></div>
                    </div>
                    <div class="mt-3"><label class="form-label fw-semibold">Catatan</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Opsional"></textarea></div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-accent fw-semibold"><i class="bi bi-check me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Kembalikan -->
<div class="modal fade" id="modalKembali" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h6 class="modal-title"><i class="bi bi-arrow-return-left me-2"></i>Konfirmasi Pengembalian</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_kembali.php" method="POST">
                <input type="hidden" name="id_pinjam" id="kembali_id">
                <div class="modal-body">
                    <p><b id="kembali_info"></b></p>
                    <div class="mb-3"><label class="form-label fw-semibold">Tanggal Pengembalian</label>
                        <input type="date" name="tanggal_kembali_aktual" id="tgl_kembali" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="alert py-2 mb-0" id="dendaInfo"></div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success fw-semibold"><i class="bi bi-check me-1"></i>Konfirmasi</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
<?php if (isAdmin()): ?>
function konfirmasiKembali(id, nama, judul, rencana) {
    document.getElementById('kembali_id').value = id;
    document.getElementById('kembali_info').textContent = nama + ' — ' + judul;
    const tglEl = document.getElementById('tgl_kembali');
    tglEl.value = new Date().toISOString().split('T')[0];
    hitungDenda(rencana, tglEl.value);
    tglEl.addEventListener('change', () => hitungDenda(rencana, tglEl.value));
    new bootstrap.Modal(document.getElementById('modalKembali')).show();
}
function hitungDenda(rencana, aktual) {
    const r = new Date(rencana), a = new Date(aktual);
    const selisih = Math.floor((a-r)/86400000);
    const info = document.getElementById('dendaInfo');
    if (selisih > 0) {
        const denda = selisih * <?= DENDA_PER_HARI ?>;
        info.className = 'alert alert-danger py-2 mb-0';
        info.innerHTML = `⚠ Terlambat <b>${selisih} hari</b> — Denda: <b>Rp ${denda.toLocaleString('id')}</b>`;
    } else {
        info.className = 'alert alert-success py-2 mb-0';
        info.innerHTML = '✅ Tepat waktu — Tidak ada denda';
    }
}
<?php endif; ?>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('overlay').classList.toggle('show');
}
</script>
</body>
</html>
