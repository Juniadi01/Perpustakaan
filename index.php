<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekLogin();

$notif = getNotif();
$cari  = trim($_GET['cari'] ?? '');
$kat   = trim($_GET['kat'] ?? '');
$limit = 9;
$page  = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

$where = "WHERE 1=1";
if ($cari) $where .= " AND (judul_buku LIKE ? OR kode_buku LIKE ? OR penulis LIKE ? OR kategori LIKE ?)";
if ($kat)  $where .= " AND kategori = ?";

// Count
$sqlC = "SELECT COUNT(*) n FROM buku $where";
$stmtC = $koneksi->prepare($sqlC);
if ($cari && $kat) { $c="%$cari%"; $stmtC->bind_param('sssss',$c,$c,$c,$c,$kat); }
elseif ($cari)     { $c="%$cari%"; $stmtC->bind_param('ssss',$c,$c,$c,$c); }
elseif ($kat)      { $stmtC->bind_param('s',$kat); }
$stmtC->execute();
$total_rows = $stmtC->get_result()->fetch_assoc()['n'];
$stmtC->close();
$total_pages = max(1, ceil($total_rows / $limit));

// Fetch
$sql = "SELECT * FROM buku $where ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmtB = $koneksi->prepare($sql);
if ($cari && $kat) { $c="%$cari%"; $stmtB->bind_param('sssssii',$c,$c,$c,$c,$kat,$limit,$offset); }
elseif ($cari)     { $c="%$cari%"; $stmtB->bind_param('ssssii',$c,$c,$c,$c,$limit,$offset); }
elseif ($kat)      { $stmtB->bind_param('sii',$kat,$limit,$offset); }
else               { $stmtB->bind_param('ii',$limit,$offset); }
$stmtB->execute();
$result = $stmtB->get_result();

$qKat = mysqli_query($koneksi,"SELECT DISTINCT kategori FROM buku WHERE kategori!='' ORDER BY kategori");
$kats = [];
while ($r = mysqli_fetch_assoc($qKat)) $kats[] = $r['kategori'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isAdmin() ? 'Inventaris Buku' : 'Katalog Buku' ?> – Perpustakaan</title>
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
                <i class="bi bi-book-fill me-2"></i>
                <?= isAdmin() ? 'Inventaris Buku' : 'Katalog Buku' ?>
            </div>
            <nav><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active"><?= isAdmin() ? 'Inventaris' : 'Katalog' ?></li>
            </ol></nav>
        </div>
    </div>
    <?php if (isAdmin()): ?>
    <a href="tambah.php" class="btn btn-accent px-3 fw-semibold d-flex align-items-center gap-1">
        <i class="bi bi-plus-circle-fill"></i><span class="d-none d-sm-inline">Tambah Buku</span>
    </a>
    <?php else: ?>
    <a href="request_buku.php" class="btn btn-accent px-3 fw-semibold d-flex align-items-center gap-1">
        <i class="bi bi-plus-square-fill"></i><span class="d-none d-sm-inline">Request Buku</span>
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

    <!-- Info role pembaca -->
    <?php if (!isAdmin()): ?>
    <div class="alert alert-info d-flex align-items-center gap-2 py-2 mb-3">
        <i class="bi bi-info-circle-fill"></i>
        <span>Kamu bisa melihat katalog dan meminjam buku. Untuk meminta penambahan buku baru, klik <a href="request_buku.php" class="fw-bold">Request Buku</a>.</span>
    </div>
    <?php endif; ?>

    <!-- Filters -->
    <div class="content-card mb-4">
        <div class="card-body-inner py-3">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <div class="input-group" style="max-width:320px">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="cari" class="form-control border-start-0 ps-0"
                           placeholder="Cari judul, kode, penulis..." value="<?= htmlspecialchars($cari) ?>">
                </div>
                <select name="kat" class="form-select" style="width:auto">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kats as $k): ?>
                    <option value="<?= htmlspecialchars($k) ?>" <?= $kat===$k?'selected':'' ?>><?= htmlspecialchars($k) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary-custom px-4">Filter</button>
                <?php if ($cari||$kat): ?>
                <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="content-card">
        <div class="card-head">
            <h6><i class="bi bi-table me-1"></i>
                <?= isAdmin() ? 'Data Inventaris' : 'Daftar Buku' ?>
                <?php if ($cari||$kat): ?><span class="text-muted fw-normal ms-1">(<?= $total_rows ?> hasil)</span><?php endif; ?>
            </h6>
            <span class="text-muted small">Total: <b><?= $total_rows ?></b> buku</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>No</th><th>Kode</th><th>Judul Buku</th><th>Penulis</th>
                        <th>Kategori</th><th class="text-center">Stok</th>
                        <th class="text-center">Sampul</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $no = $offset + 1; $count = 0;
                while ($row = $result->fetch_assoc()):
                    $count++;
                    $fp = 'uploads/'.$row['foto_sampul'];
                    $stok = (int)$row['stok_tersedia'];
                ?>
                <tr>
                    <td class="text-muted text-center"><?= $no++ ?></td>
                    <td><code class="bg-light px-2 py-1 rounded small"><?= htmlspecialchars($row['kode_buku']) ?></code></td>
                    <td>
                        <a href="detail.php?id=<?= $row['id_buku'] ?>" class="fw-semibold text-decoration-none" style="color:#1a3c5e">
                            <?= htmlspecialchars($row['judul_buku']) ?>
                        </a>
                        <div class="text-muted" style="font-size:.78rem"><?= htmlspecialchars($row['penerbit']) ?> · <?= $row['tahun_terbit'] ?></div>
                    </td>
                    <td><?= htmlspecialchars($row['penulis']) ?></td>
                    <td><span class="badge-kat"><?= htmlspecialchars($row['kategori']) ?></span></td>
                    <td class="text-center">
                        <?php $cls = $stok > 2 ? 'badge-qty' : ($stok > 0 ? 'badge-dipinjam' : 'badge-terlambat'); ?>
                        <span class="<?= $cls ?>"><?= $stok ?>/<?= $row['jumlah_buku'] ?></span>
                    </td>
                    <td class="text-center">
                        <?php if (!empty($row['foto_sampul']) && file_exists($fp)): ?>
                        <img src="<?= $fp ?>" class="cover-thumb" style="cursor:pointer"
                             onclick="lihatFoto('<?= $fp ?>','<?= htmlspecialchars(addslashes($row['judul_buku'])) ?>')">
                        <?php else: ?>
                        <div class="cover-placeholder mx-auto"><i class="bi bi-image"></i></div>
                        <?php endif; ?>
                    </td>
                    <td class="text-center">
                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                            <a href="detail.php?id=<?= $row['id_buku'] ?>"
                               class="btn btn-sm btn-outline-primary px-2" title="Detail">
                                <i class="bi bi-eye-fill"></i>
                            </a>
                            <?php if (isAdmin()): ?>
                            <a href="edit.php?id=<?= $row['id_buku'] ?>"
                               class="btn btn-sm btn-warning px-2" title="Edit">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <button onclick="konfirmasiHapus(<?= $row['id_buku'] ?>,'<?= htmlspecialchars(addslashes($row['judul_buku'])) ?>')"
                                    class="btn btn-sm btn-danger px-2" title="Hapus">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                            <?php else: ?>
                            <?php if ($stok > 0): ?>
                            <a href="detail.php?id=<?= $row['id_buku'] ?>#pinjam"
                               class="btn btn-sm btn-success px-2" title="Pinjam">
                                <i class="bi bi-bookmark-plus-fill"></i>
                            </a>
                            <?php else: ?>
                            <button class="btn btn-sm btn-secondary px-2" disabled title="Stok habis">
                                <i class="bi bi-x-circle"></i>
                            </button>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($count === 0): ?>
                <tr><td colspan="8">
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-book d-block" style="font-size:3rem;opacity:.3"></i>
                        <div class="fw-semibold mt-2"><?= $cari||$kat?'Buku tidak ditemukan':'Belum ada data buku' ?></div>
                        <?php if (isAdmin() && !$cari && !$kat): ?>
                        <a href="tambah.php" class="btn btn-accent mt-3 px-4">Tambah Buku Pertama</a>
                        <?php endif; ?>
                    </div>
                </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
        <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="text-muted small">Halaman <b><?= $page ?></b> dari <b><?= $total_pages ?></b></div>
            <nav>
                <ul class="pagination mb-0">
                    <?php $qStr = http_build_query(array_filter(['cari'=>$cari,'kat'=>$kat]));
                    if ($page > 1): ?><li class="page-item"><a class="page-link" href="?<?= $qStr ?>&page=<?= $page-1 ?>"><i class="bi bi-chevron-left"></i></a></li><?php endif;
                    for ($i=max(1,$page-2);$i<=min($total_pages,$page+2);$i++): ?>
                    <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?<?= $qStr ?>&page=<?= $i ?>"><?= $i ?></a></li>
                    <?php endfor;
                    if ($page < $total_pages): ?><li class="page-item"><a class="page-link" href="?<?= $qStr ?>&page=<?= $page+1 ?>"><i class="bi bi-chevron-right"></i></a></li><?php endif; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>
</div>

<!-- Modal foto -->
<div class="modal fade" id="modalFoto" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background:var(--primary);color:#fff">
                <h6 class="modal-title" id="mfTitle"></h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center p-3" id="mfBody"></div>
        </div>
    </div>
</div>

<!-- Modal hapus (admin only) -->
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
                <p class="text-danger small mb-0">Data yang dihapus tidak dapat dikembalikan.</p>
            </div>
            <div class="modal-footer border-0">
                <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <a href="#" id="linkHapus" class="btn btn-danger btn-sm"><i class="bi bi-trash me-1"></i>Hapus</a>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function lihatFoto(path, judul) {
    document.getElementById('mfTitle').textContent = judul;
    document.getElementById('mfBody').innerHTML = `<img src="${path}" style="max-height:420px;border-radius:8px;max-width:100%">`;
    new bootstrap.Modal(document.getElementById('modalFoto')).show();
}
<?php if (isAdmin()): ?>
function konfirmasiHapus(id, nama) {
    document.getElementById('namaHapus').textContent = nama;
    document.getElementById('linkHapus').href = 'hapus.php?id=' + id;
    new bootstrap.Modal(document.getElementById('modalHapus')).show();
}
<?php endif; ?>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('overlay').classList.toggle('show');
}
</script>
</body>
</html>
