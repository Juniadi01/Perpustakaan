<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekLogin();

// Pastikan tabel ada
mysqli_query($koneksi,
    "CREATE TABLE IF NOT EXISTS request_buku (
        id_request INT AUTO_INCREMENT PRIMARY KEY,
        id_user INT NOT NULL,
        judul_buku VARCHAR(150) NOT NULL,
        penulis VARCHAR(150),
        penerbit VARCHAR(150),
        alasan TEXT,
        status ENUM('pending','disetujui','ditolak') DEFAULT 'pending',
        catatan_admin TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$notif = getNotif();

// Handle aksi admin
if (isAdmin() && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['aksi_admin'])) {
    $id_req  = (int)$_POST['id_request'];
    $status  = in_array($_POST['aksi_admin'],['disetujui','ditolak']) ? $_POST['aksi_admin'] : 'pending';
    $catatan = trim($_POST['catatan_admin'] ?? '');
    $stmt = $koneksi->prepare("UPDATE request_buku SET status=?, catatan_admin=? WHERE id_request=?");
    $stmt->bind_param('ssi',$status,$catatan,$id_req);
    $stmt->execute() ? setNotif("Request berhasil di-$status.",'success') : setNotif('Gagal update.','danger');
    $stmt->close();
    header('Location: request_buku.php');
    exit;
}

// Handle submit request (pembaca)
if (!isAdmin() && $_SERVER['REQUEST_METHOD']==='POST') {
    $judul  = trim($_POST['judul_buku'] ?? '');
    $penulis = trim($_POST['penulis'] ?? '');
    $penerbit= trim($_POST['penerbit'] ?? '');
    $alasan = trim($_POST['alasan'] ?? '');
    if (empty($judul)) { setNotif('Judul buku wajib diisi.','danger'); header('Location: request_buku.php'); exit; }
    $stmt = $koneksi->prepare("INSERT INTO request_buku (id_user,judul_buku,penulis,penerbit,alasan) VALUES (?,?,?,?,?)");
    $stmt->bind_param('issss',$_SESSION['id_user'],$judul,$penulis,$penerbit,$alasan);
    $stmt->execute() ? setNotif("Request buku \"$judul\" berhasil dikirim! Admin akan segera memproses.",'success') : setNotif('Gagal mengirim request.','danger');
    $stmt->close();
    header('Location: request_buku.php');
    exit;
}

// Ambil data request
if (isAdmin()) {
    $filter  = $_GET['status'] ?? '';
    $where   = $filter ? "WHERE r.status='$filter'" : "";
    $requests = mysqli_query($koneksi,
        "SELECT r.*, u.nama, u.username FROM request_buku r
         JOIN users u ON r.id_user=u.id_user
         $where ORDER BY r.created_at DESC");
} else {
    $requests = mysqli_query($koneksi,
        "SELECT * FROM request_buku WHERE id_user={$_SESSION['id_user']} ORDER BY created_at DESC");
}
$filter = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Buku – Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
</head>
<body>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
        <div>
            <div class="page-title"><i class="bi bi-envelope-paper-fill me-2"></i>
                <?= isAdmin() ? 'Kelola Request Buku' : 'Request Buku Baru' ?>
            </div>
            <nav><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Request Buku</li>
            </ol></nav>
        </div>
    </div>
    <?php if (!isAdmin()): ?>
    <button class="btn btn-accent fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#modalRequest">
        <i class="bi bi-plus-circle-fill me-1"></i>Ajukan Request
    </button>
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

<?php if (!isAdmin()): ?>
<!-- Info untuk pembaca -->
<div class="content-card mb-4" style="background:linear-gradient(135deg,#1a3c5e,#2d6a9f);color:#fff">
    <div class="card-body-inner">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-lightbulb-fill" style="font-size:2rem;color:#fbbf24"></i>
            <div>
                <div class="fw-bold fs-5">Tidak menemukan buku yang kamu cari?</div>
                <div style="opacity:.85;font-size:.9rem">Ajukan request ke admin dan kami akan berusaha menambahkannya ke koleksi perpustakaan!</div>
            </div>
            <button class="btn btn-accent ms-auto fw-semibold px-4" data-bs-toggle="modal" data-bs-target="#modalRequest">
                <i class="bi bi-plus me-1"></i>Request Sekarang
            </button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (isAdmin()): ?>
<!-- Filter admin -->
<div class="content-card mb-4">
    <div class="card-body-inner py-2">
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <span class="text-muted small fw-semibold me-1">Filter:</span>
            <?php
            $statuses = [''=> 'Semua', 'pending'=>'Pending', 'disetujui'=>'Disetujui', 'ditolak'=>'Ditolak'];
            foreach ($statuses as $val => $label):
            ?>
            <a href="request_buku.php<?= $val?"?status=$val":'' ?>"
               class="btn btn-sm <?= $filter===$val?'btn-primary-custom':'btn-outline-secondary' ?>">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Tabel Request -->
<div class="content-card">
    <div class="card-head">
        <h6><i class="bi bi-list-ul me-1"></i>
            <?= isAdmin() ? 'Daftar Request Masuk' : 'Riwayat Request Saya' ?>
        </h6>
        <span class="text-muted small"><?= mysqli_num_rows($requests) ?> request</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <?php if (isAdmin()): ?><th>Pengaju</th><?php endif; ?>
                    <th>Judul Buku</th><th>Penulis</th>
                    <th>Alasan</th><th>Tanggal</th><th>Status</th>
                    <?php if (isAdmin()): ?><th class="text-center">Aksi</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
            <?php $no=1; $cnt=0; while ($row=mysqli_fetch_assoc($requests)): $cnt++; ?>
            <tr>
                <td class="text-muted"><?= $no++ ?></td>
                <?php if (isAdmin()): ?>
                <td>
                    <div class="fw-semibold small"><?= htmlspecialchars($row['nama']) ?></div>
                    <div class="text-muted" style="font-size:.72rem">@<?= $row['username'] ?></div>
                </td>
                <?php endif; ?>
                <td><div class="fw-semibold"><?= htmlspecialchars($row['judul_buku']) ?></div>
                    <?php if ($row['penerbit']): ?><div class="text-muted small"><?= htmlspecialchars($row['penerbit']) ?></div><?php endif; ?></td>
                <td><?= htmlspecialchars($row['penulis'] ?: '—') ?></td>
                <td>
                    <?php if ($row['alasan']): ?>
                    <span class="text-muted small" style="max-width:200px;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                        <?= htmlspecialchars($row['alasan']) ?>
                    </span>
                    <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                </td>
                <td class="text-muted small"><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                <td>
                    <?php if ($row['status']==='pending') echo '<span class="badge-pending">⏳ Pending</span>';
                    elseif($row['status']==='disetujui') echo '<span class="badge-disetujui">✅ Disetujui</span>';
                    else echo '<span class="badge-ditolak">❌ Ditolak</span>'; ?>
                    <?php if (!isAdmin() && $row['catatan_admin']): ?>
                    <div class="text-muted small mt-1"><i class="bi bi-chat-left-text me-1"></i><?= htmlspecialchars($row['catatan_admin']) ?></div>
                    <?php endif; ?>
                </td>
                <?php if (isAdmin()): ?>
                <td class="text-center">
                    <?php if ($row['status']==='pending'): ?>
                    <div class="d-flex gap-1 justify-content-center">
                        <button onclick="prosesRequest(<?= $row['id_request'] ?>,'<?= htmlspecialchars(addslashes($row['judul_buku'])) ?>','disetujui')"
                                class="btn btn-sm btn-success px-2"><i class="bi bi-check-lg"></i></button>
                        <button onclick="prosesRequest(<?= $row['id_request'] ?>,'<?= htmlspecialchars(addslashes($row['judul_buku'])) ?>','ditolak')"
                                class="btn btn-sm btn-danger px-2"><i class="bi bi-x-lg"></i></button>
                    </div>
                    <?php else: ?>
                    <span class="text-muted small">Selesai</span>
                    <?php endif; ?>
                </td>
                <?php endif; ?>
            </tr>
            <?php endwhile; ?>
            <?php if ($cnt===0): ?>
            <tr><td colspan="8" class="text-center py-5 text-muted">
                <i class="bi bi-inbox d-block" style="font-size:3rem;opacity:.3"></i>
                <div class="mt-2"><?= isAdmin()?'Belum ada request masuk':'Kamu belum mengajukan request buku' ?></div>
                <?php if (!isAdmin()): ?>
                <button class="btn btn-accent mt-3 px-4" data-bs-toggle="modal" data-bs-target="#modalRequest">
                    <i class="bi bi-plus me-1"></i>Ajukan Request Pertama
                </button>
                <?php endif; ?>
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
</div>

<!-- Modal Request Buku (pembaca) -->
<?php if (!isAdmin()): ?>
<div class="modal fade" id="modalRequest" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background:var(--primary);color:#fff">
                <h6 class="modal-title"><i class="bi bi-envelope-plus me-2"></i>Ajukan Request Buku</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Judul Buku <span style="color:red">*</span></label>
                        <input type="text" name="judul_buku" class="form-control" placeholder="Judul buku yang diinginkan" required maxlength="150">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label">Penulis</label>
                            <input type="text" name="penulis" class="form-control" placeholder="Nama penulis" maxlength="150">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Penerbit</label>
                            <input type="text" name="penerbit" class="form-control" placeholder="Nama penerbit" maxlength="150">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label">Alasan / Keterangan</label>
                        <textarea name="alasan" class="form-control" rows="3"
                                  placeholder="Mengapa kamu membutuhkan buku ini?"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-accent fw-semibold">
                        <i class="bi bi-send-fill me-1"></i>Kirim Request
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal Proses Request (admin) -->
<?php if (isAdmin()): ?>
<div class="modal fade" id="modalProses" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" id="modalProsesHeader">
                <h6 class="modal-title" id="modalProsesTitle"></h6>
                <button class="btn-close" id="modalProsesClose" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="id_request" id="prosesId">
                <input type="hidden" name="aksi_admin" id="prosesAksi">
                <div class="modal-body">
                    <p>Buku: <b id="prosesJudul"></b></p>
                    <div class="mb-3">
                        <label class="form-label">Catatan untuk Pemohon (opsional)</label>
                        <textarea name="catatan_admin" class="form-control" rows="3"
                                  placeholder="Contoh: Buku sudah diorder, tunggu 2 minggu..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn fw-semibold" id="prosesBtn"></button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
<?php if (isAdmin()): ?>
function prosesRequest(id, judul, aksi) {
    document.getElementById('prosesId').value = id;
    document.getElementById('prosesAksi').value = aksi;
    document.getElementById('prosesJudul').textContent = judul;
    const isSetuju = aksi === 'disetujui';
    const header = document.getElementById('modalProsesHeader');
    const title  = document.getElementById('modalProsesTitle');
    const btn    = document.getElementById('prosesBtn');
    const closeBtn = document.getElementById('modalProsesClose');
    header.className = 'modal-header ' + (isSetuju ? 'bg-success text-white' : 'bg-danger text-white');
    closeBtn.className = 'btn-close btn-close-white';
    title.innerHTML = (isSetuju ? '✅ Setujui' : '❌ Tolak') + ' Request';
    btn.className = 'btn fw-semibold ' + (isSetuju ? 'btn-success' : 'btn-danger');
    btn.textContent = isSetuju ? 'Ya, Setujui' : 'Ya, Tolak';
    new bootstrap.Modal(document.getElementById('modalProses')).show();
}
<?php endif; ?>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('overlay').classList.toggle('show');
}
</script>
</body>
</html>
