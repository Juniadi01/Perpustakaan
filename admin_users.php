<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekAdmin(); // hanya admin
$notif = getNotif();

$result = mysqli_query($koneksi,
    "SELECT u.*, COUNT(p.id_pinjam) AS total_pinjam
     FROM users u LEFT JOIN peminjaman p ON u.id_user=p.id_user
     GROUP BY u.id_user ORDER BY u.created_at DESC");
$users = [];
while ($r = mysqli_fetch_assoc($result)) $users[] = $r;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User – Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
</head>
<body>

<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
        <div>
            <div class="page-title"><i class="bi bi-people-fill me-2"></i>Kelola Pengguna</div>
            <nav><ol class="breadcrumb mb-0"><li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li><li class="breadcrumb-item active">Pengguna</li></ol></nav>
        </div>
    </div>
    <button class="btn btn-accent fw-semibold px-3" data-bs-toggle="modal" data-bs-target="#modalTambahUser">
        <i class="bi bi-person-plus-fill me-1"></i>Tambah User
    </button>
</div>

<div class="page-content">

<?php if ($notif['msg']): ?>
<div class="alert alert-<?= $notif['status']==='success'?'success':'danger' ?> alert-dismissible fade show d-flex gap-2">
    <i class="bi bi-<?= $notif['status']==='success'?'check-circle-fill':'exclamation-triangle-fill' ?>"></i>
    <?= htmlspecialchars($notif['msg']) ?>
    <button class="btn-close ms-auto" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="content-card">
    <div class="card-head">
        <h6><i class="bi bi-people me-1"></i>Daftar Pengguna</h6>
        <span class="text-muted small">Total: <b><?= count($users) ?></b> pengguna</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>No</th><th>Foto</th><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th class="text-center">Total Pinjam</th><th>Bergabung</th><th class="text-center">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($users as $i => $u):
                $fp = 'uploads/profil/'.$u['foto_profil'];
                $isMe = ($u['id_user'] == $_SESSION['id_user']);
            ?>
            <tr>
                <td class="text-muted"><?= $i+1 ?></td>
                <td>
                    <?php if (!empty($u['foto_profil']) && file_exists($fp)): ?>
                    <img src="<?= $fp ?>" style="width:38px;height:38px;border-radius:50%;object-fit:cover">
                    <?php else: ?>
                    <div style="width:38px;height:38px;border-radius:50%;background:#e3f0ff;display:flex;align-items:center;justify-content:center;color:#1a3c5e"><i class="bi bi-person-fill"></i></div>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="fw-semibold"><?= htmlspecialchars($u['nama']) ?></div>
                    <?php if ($isMe): ?><span style="font-size:.7rem;background:#fef3c7;color:#92400e;padding:1px 6px;border-radius:10px">Anda</span><?php endif; ?>
                </td>
                <td><code>@<?= htmlspecialchars($u['username']) ?></code></td>
                <td class="text-muted small"><?= htmlspecialchars($u['email'] ?? '—') ?></td>
                <td>
                    <span class="badge <?= $u['role']==='admin'?'bg-danger':'bg-primary' ?>">
                        <?= ucfirst($u['role']) ?>
                    </span>
                </td>
                <td class="text-center"><span class="badge-qty"><?= $u['total_pinjam'] ?>x</span></td>
                <td class="text-muted small"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                <td class="text-center">
                    <div class="d-flex justify-content-center gap-1">
                        <button onclick="editUser(<?= htmlspecialchars(json_encode($u)) ?>)"
                                class="btn btn-sm btn-warning px-2" title="Edit"><i class="bi bi-pencil-fill"></i></button>
                        <?php if (!$isMe): ?>
                        <button onclick="hapusUser(<?= $u['id_user'] ?>,'<?= htmlspecialchars(addslashes($u['nama'])) ?>')"
                                class="btn btn-sm btn-danger px-2" title="Hapus"><i class="bi bi-trash-fill"></i></button>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div>
</div>

<!-- Modal Tambah User -->
<div class="modal fade" id="modalTambahUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header" style="background:var(--primary);color:#fff">
                <h6 class="modal-title"><i class="bi bi-person-plus me-2"></i>Tambah Pengguna Baru</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_user.php" method="POST">
                <input type="hidden" name="aksi" value="tambah">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" required maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required maxlength="50">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Role</label>
                            <select name="role" class="form-select">
                                <option value="pembaca">Pembaca</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" maxlength="100">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required minlength="6" placeholder="Min. 6 karakter">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-accent fw-semibold"><i class="bi bi-person-plus me-1"></i>Tambah</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit User -->
<div class="modal fade" id="modalEditUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning">
                <h6 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Edit Pengguna</h6>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_user.php" method="POST">
                <input type="hidden" name="aksi" value="edit">
                <input type="hidden" name="id_user" id="editId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama" id="editNama" class="form-control" required maxlength="100"></div>
                        <div class="col-md-6"><label class="form-label">Username</label>
                            <input type="text" name="username" id="editUsername" class="form-control" required maxlength="50"></div>
                        <div class="col-md-6"><label class="form-label">Role</label>
                            <select name="role" id="editRole" class="form-select">
                                <option value="pembaca">Pembaca</option>
                                <option value="admin">Admin</option>
                            </select></div>
                        <div class="col-12"><label class="form-label">Email</label>
                            <input type="email" name="email" id="editEmail" class="form-control" maxlength="100"></div>
                        <div class="col-12"><label class="form-label">Password Baru <small class="text-muted">(kosongkan jika tidak diubah)</small></label>
                            <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak diubah"></div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning fw-semibold"><i class="bi bi-save me-1"></i>Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus User -->
<div class="modal fade" id="modalHapusUser" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-danger text-white">
                <h6 class="modal-title"><i class="bi bi-trash me-2"></i>Hapus Pengguna</h6>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form action="proses_user.php" method="POST">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id_user" id="hapusId">
                <div class="modal-body text-center py-4">
                    <p>Hapus pengguna: <b id="hapusNama"></b>?</p>
                    <p class="text-danger small mb-0">Semua data peminjaman terkait juga akan terhapus.</p>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger fw-semibold">Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function editUser(u) {
    document.getElementById('editId').value = u.id_user;
    document.getElementById('editNama').value = u.nama;
    document.getElementById('editUsername').value = u.username;
    document.getElementById('editEmail').value = u.email || '';
    document.getElementById('editRole').value = u.role;
    new bootstrap.Modal(document.getElementById('modalEditUser')).show();
}
function hapusUser(id, nama) {
    document.getElementById('hapusId').value = id;
    document.getElementById('hapusNama').textContent = nama;
    new bootstrap.Modal(document.getElementById('modalHapusUser')).show();
}
function toggleSidebar() { document.getElementById('sidebar').classList.toggle('show'); document.getElementById('overlay').classList.toggle('show'); }
</script>
</body>
</html>
