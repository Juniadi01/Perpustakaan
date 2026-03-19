<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekLogin();

$total_buku   = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM buku"))['n'];
$total_eksem  = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT SUM(jumlah_buku) n FROM buku"))['n'] ?? 0;
$total_pinjam = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE status='dipinjam'"))['n'];
$total_terlambat = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE status='terlambat'"))['n'];
$total_users  = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM users"))['n'];
$total_kat    = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(DISTINCT kategori) n FROM buku WHERE kategori!=''"))['n'];

// My stats for pembaca
$uid = $_SESSION['id_user'];
$my_pinjam   = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user=$uid AND status='dipinjam'"))['n'];
$my_terlambat= mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user=$uid AND status='terlambat'"))['n'];
$my_total    = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE id_user=$uid"))['n'];
$my_denda    = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COALESCE(SUM(denda),0) n FROM peminjaman WHERE id_user=$uid"))['n'];

// Chart data
$qKat = mysqli_query($koneksi,"SELECT kategori, COUNT(*) n FROM buku WHERE kategori!='' GROUP BY kategori ORDER BY n DESC LIMIT 6");
$katL=[]; $katD=[];
while ($r=mysqli_fetch_assoc($qKat)) { $katL[]=$r['kategori']; $katD[]=(int)$r['n']; }

$bulanL=[]; $bulanD=[];
for ($i=5;$i>=0;$i--) {
    $dt=date('Y-m',strtotime("-$i months"));
    $al=$dt.'-01'; $ak=date('Y-m-t',strtotime($al));
    $n=mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE tanggal_pinjam BETWEEN '$al' AND '$ak'"))['n'];
    $bulanL[]=date('M',strtotime($al)); $bulanD[]=(int)$n;
}

$qRecent = mysqli_query($koneksi,
    "SELECT p.*, u.nama, b.judul_buku FROM peminjaman p
     JOIN users u ON p.id_user=u.id_user
     JOIN buku b ON p.id_buku=b.id_buku
     ORDER BY p.created_at DESC LIMIT 6");

$qPopuler = mysqli_query($koneksi,
    "SELECT b.judul_buku, b.penulis, b.foto_sampul, COUNT(p.id_pinjam) n
     FROM buku b LEFT JOIN peminjaman p ON b.id_buku=p.id_buku
     GROUP BY b.id_buku ORDER BY n DESC LIMIT 5");

// My recent (pembaca)
$qMyPinjam = mysqli_query($koneksi,
    "SELECT p.*, b.judul_buku, b.penulis FROM peminjaman p
     JOIN buku b ON p.id_buku=b.id_buku
     WHERE p.id_user=$uid ORDER BY p.created_at DESC LIMIT 5");

$notif = getNotif();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard – Perpustakaan Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
</head>
<body>

<!-- Topbar -->
<div class="topbar">
    <div class="tb-left">
        <button class="btn btn-sm btn-outline-secondary d-lg-none border-0" style="background:#f8fafc" onclick="toggleSidebar()">
            <i class="bi bi-list fs-5"></i>
        </button>
        <div>
            <div class="tb-title"><i class="bi bi-speedometer2 me-2" style="color:var(--gold)"></i>Dashboard</div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item active">Beranda</li>
            </ol></nav>
        </div>
    </div>
    <div class="topbar-date d-none d-md-flex align-items-center gap-2">
        <i class="bi bi-calendar3" style="color:var(--gold)"></i>
        <?= date('l, d F Y') ?>
    </div>
</div>

<div class="page-content">

    <?php if ($notif['msg']): ?>
    <div class="alert alert-<?= $notif['status']==='success'?'success':'danger' ?> alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-<?= $notif['status']==='success'?'check-circle-fill':'exclamation-triangle-fill' ?>"></i>
        <?= htmlspecialchars($notif['msg']) ?>
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Welcome bar -->
    <div class="welcome-bar mb-4">
        <div>
            <h5>Selamat Datang, <?= namaUser() ?>! 👋</h5>
            <p>
                <?= isAdmin() ? 'Anda login sebagai Administrator · Semua fitur tersedia.' : 'Anda login sebagai Pembaca · Selamat membaca!' ?>
                &nbsp;·&nbsp; <?= date('H:i') ?> WIB
            </p>
        </div>
        <?php if (isAdmin()): ?>
        <a href="tambah.php" class="btn-gold"><i class="bi bi-plus-circle-fill"></i>Tambah Buku</a>
        <?php else: ?>
        <a href="index.php" class="btn-gold"><i class="bi bi-book-fill"></i>Lihat Katalog</a>
        <?php endif; ?>
    </div>

    <!-- Stats -->
    <?php if (isAdmin()): ?>
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card-stat">
                <div class="stat-icon" style="background:#eff6ff;color:#1d4ed8"><i class="bi bi-book-fill"></i></div>
                <div><div class="s-val"><?= number_format($total_buku) ?></div><div class="s-lbl">Judul Buku</div></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card-stat">
                <div class="stat-icon" style="background:#f0fdf4;color:#15803d"><i class="bi bi-stack"></i></div>
                <div><div class="s-val"><?= number_format($total_eksem) ?></div><div class="s-lbl">Eksemplar</div></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card-stat">
                <div class="stat-icon" style="background:#fffbeb;color:#b45309"><i class="bi bi-arrow-left-right"></i></div>
                <div><div class="s-val"><?= $total_pinjam ?></div><div class="s-lbl">Dipinjam</div></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card-stat">
                <div class="stat-icon" style="background:#fff1f2;color:#be123c"><i class="bi bi-clock-history"></i></div>
                <div><div class="s-val"><?= $total_terlambat ?></div><div class="s-lbl">Terlambat</div></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card-stat">
                <div class="stat-icon" style="background:#f5f3ff;color:#6d28d9"><i class="bi bi-people-fill"></i></div>
                <div><div class="s-val"><?= $total_users ?></div><div class="s-lbl">Pengguna</div></div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <div class="card-stat">
                <div class="stat-icon" style="background:rgba(201,137,42,.12);color:var(--gold)"><i class="bi bi-tags-fill"></i></div>
                <div><div class="s-val"><?= $total_kat ?></div><div class="s-lbl">Kategori</div></div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row g-4 mb-4">
        <div class="col-lg-8">
            <div class="ccard h-100">
                <div class="ccard-head">
                    <h6><i class="bi bi-bar-chart-fill" style="color:var(--gold)"></i>Tren Peminjaman 6 Bulan</h6>
                </div>
                <div class="ccard-body"><canvas id="chartBar" height="95"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="ccard h-100">
                <div class="ccard-head">
                    <h6><i class="bi bi-pie-chart-fill" style="color:var(--gold)"></i>Per Kategori</h6>
                </div>
                <div class="ccard-body"><canvas id="chartPie" height="180"></canvas></div>
            </div>
        </div>
    </div>

    <!-- Recent & Popular -->
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="ccard">
                <div class="ccard-head">
                    <h6><i class="bi bi-clock-history" style="color:var(--gold)"></i>Peminjaman Terbaru</h6>
                    <a href="peminjaman.php" class="btn-outline-navy" style="font-size:.78rem;padding:6px 14px">Lihat Semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Peminjam</th><th>Buku</th><th>Tgl Kembali</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php $cnt=0; while ($r=mysqli_fetch_assoc($qRecent)): $cnt++; ?>
                        <tr>
                            <td class="fw-500"><?= htmlspecialchars($r['nama']) ?></td>
                            <td style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" class="fw-600 small">
                                <?= htmlspecialchars($r['judul_buku']) ?>
                            </td>
                            <td class="small text-muted"><?= date('d/m/Y',strtotime($r['tanggal_kembali_rencana'])) ?></td>
                            <td>
                                <?php if ($r['status']==='dipinjam') echo '<span class="tag tag-yellow">Dipinjam</span>';
                                elseif($r['status']==='dikembalikan') echo '<span class="tag tag-green">Kembali</span>';
                                else echo '<span class="tag tag-red">⚠ Terlambat</span>'; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($cnt===0): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4 small">Belum ada data peminjaman</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="ccard h-100">
                <div class="ccard-head">
                    <h6><i class="bi bi-trophy-fill" style="color:var(--gold)"></i>Buku Terpopuler</h6>
                </div>
                <div style="padding:8px 0">
                    <?php $rank=1; while ($r=mysqli_fetch_assoc($qPopuler)):
                        $fp='uploads/'.$r['foto_sampul'];
                    ?>
                    <div class="d-flex align-items-center gap-3 px-4 py-2" style="border-bottom:1px solid #f4f6f9">
                        <div class="fw-700" style="width:22px;color:#d1d5db;font-size:.82rem"><?= $rank++ ?></div>
                        <?php if (!empty($r['foto_sampul'])&&file_exists($fp)): ?>
                        <img src="<?= $fp ?>" style="width:34px;height:46px;object-fit:cover;border-radius:5px;box-shadow:0 2px 6px rgba(0,0,0,.15)">
                        <?php else: ?>
                        <div style="width:34px;height:46px;background:#f1f5f9;border-radius:5px;display:flex;align-items:center;justify-content:center;color:#cbd5e1"><i class="bi bi-book"></i></div>
                        <?php endif; ?>
                        <div style="flex:1;min-width:0">
                            <div class="fw-600" style="font-size:.86rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= htmlspecialchars($r['judul_buku']) ?></div>
                            <div class="text-muted" style="font-size:.76rem"><?= htmlspecialchars($r['penulis']) ?></div>
                        </div>
                        <span class="tag tag-gold"><?= $r['n'] ?>x</span>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <?php else: ?>
    <!-- ── PEMBACA STATS ── -->
    <?php if ($my_terlambat > 0): ?>
    <div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>Kamu memiliki <b><?= $my_terlambat ?> buku terlambat</b>! Segera kembalikan untuk menghindari denda lebih besar.</div>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card-stat">
                <div class="stat-icon" style="background:#eff6ff;color:#1d4ed8"><i class="bi bi-book-fill"></i></div>
                <div><div class="s-val"><?= $total_buku ?></div><div class="s-lbl">Koleksi Buku</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-stat">
                <div class="stat-icon" style="background:#fffbeb;color:#b45309"><i class="bi bi-bookmark-fill"></i></div>
                <div><div class="s-val"><?= $my_pinjam ?></div><div class="s-lbl">Sedang Dipinjam</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-stat">
                <div class="stat-icon" style="background:#f0fdf4;color:#15803d"><i class="bi bi-check-circle-fill"></i></div>
                <div><div class="s-val"><?= $my_total ?></div><div class="s-lbl">Total Pinjaman</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-stat">
                <div class="stat-icon" style="background:#fff1f2;color:#be123c"><i class="bi bi-cash-coin"></i></div>
                <div>
                    <div class="s-val" style="font-size:1.1rem">Rp <?= number_format($my_denda,0,',','.') ?></div>
                    <div class="s-lbl">Total Denda</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="ccard">
                <div class="ccard-head">
                    <h6><i class="bi bi-clock-history" style="color:var(--gold)"></i>Pinjaman Saya</h6>
                    <a href="peminjaman.php" class="btn-outline-navy" style="font-size:.78rem;padding:6px 14px">Lihat Semua</a>
                </div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Judul Buku</th><th>Tgl Pinjam</th><th>Kembali</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php $cnt=0; while ($r=mysqli_fetch_assoc($qMyPinjam)): $cnt++; ?>
                        <tr>
                            <td>
                                <div class="fw-600 small"><?= htmlspecialchars($r['judul_buku']) ?></div>
                                <div class="text-muted" style="font-size:.74rem"><?= htmlspecialchars($r['penulis']) ?></div>
                            </td>
                            <td class="small text-muted"><?= date('d/m/Y',strtotime($r['tanggal_pinjam'])) ?></td>
                            <td class="small text-muted"><?= date('d/m/Y',strtotime($r['tanggal_kembali_rencana'])) ?></td>
                            <td>
                                <?php if ($r['status']==='dipinjam') echo '<span class="tag tag-yellow">Dipinjam</span>';
                                elseif($r['status']==='dikembalikan') echo '<span class="tag tag-green">Kembali</span>';
                                else echo '<span class="tag tag-red">⚠ Terlambat</span>'; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($cnt===0): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4 small">
                            Belum ada pinjaman. <a href="index.php" style="color:var(--gold)">Cari buku sekarang →</a>
                        </td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="ccard">
                <div class="ccard-head"><h6><i class="bi bi-trophy-fill" style="color:var(--gold)"></i>Buku Populer</h6></div>
                <div style="padding:8px 0">
                    <?php
                    $qP2 = mysqli_query($koneksi,
                        "SELECT b.judul_buku,b.penulis,b.foto_sampul,COUNT(p.id_pinjam) n
                         FROM buku b LEFT JOIN peminjaman p ON b.id_buku=p.id_buku
                         GROUP BY b.id_buku ORDER BY n DESC LIMIT 5");
                    $rk=1; while ($r=mysqli_fetch_assoc($qP2)):
                        $fp='uploads/'.$r['foto_sampul'];
                    ?>
                    <div class="d-flex align-items-center gap-3 px-4 py-2" style="border-bottom:1px solid #f4f6f9">
                        <div class="fw-700" style="width:22px;color:#d1d5db;font-size:.82rem"><?= $rk++ ?></div>
                        <?php if (!empty($r['foto_sampul'])&&file_exists($fp)): ?>
                        <img src="<?= $fp ?>" style="width:34px;height:46px;object-fit:cover;border-radius:5px">
                        <?php else: ?>
                        <div style="width:34px;height:46px;background:#f1f5f9;border-radius:5px;display:flex;align-items:center;justify-content:center;color:#cbd5e1"><i class="bi bi-book"></i></div>
                        <?php endif; ?>
                        <div style="flex:1;min-width:0">
                            <div class="fw-600" style="font-size:.86rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                <a href="detail.php?id=<?= $r['id_buku'] ?? '' ?>" style="color:var(--text);text-decoration:none"><?= htmlspecialchars($r['judul_buku']) ?></a>
                            </div>
                            <div class="text-muted" style="font-size:.76rem"><?= htmlspecialchars($r['penulis']) ?></div>
                        </div>
                        <span class="tag tag-gold"><?= $r['n'] ?>x</span>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

</div><!-- /page-content -->
</div><!-- /main-wrap -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
<?php if (isAdmin()): ?>
Chart.defaults.font.family = "'DM Sans', sans-serif";
new Chart(document.getElementById('chartBar'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($bulanL) ?>,
        datasets: [{
            label: 'Peminjaman',
            data: <?= json_encode($bulanD) ?>,
            backgroundColor: (ctx) => ctx.dataIndex === <?= count($bulanD)-1 ?> ? '#c9892a' : 'rgba(13,27,42,0.75)',
            borderRadius: 8,
            borderSkipped: false,
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1, color: '#9ca3af' }, grid: { color: '#f3f4f6' } },
            x: { ticks: { color: '#9ca3af' }, grid: { display: false } }
        }
    }
});
new Chart(document.getElementById('chartPie'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($katL ?: ['Belum ada']) ?>,
        datasets: [{ data: <?= json_encode($katD ?: [1]) ?>,
            backgroundColor: ['#0d1b2a','#1a3c5e','#c9892a','#15803d','#be123c','#6d28d9'],
            borderWidth: 0, hoverOffset: 6 }]
    },
    options: {
        plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, padding: 12 } } },
        cutout: '68%'
    }
});
<?php endif; ?>

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('sbOverlay').classList.toggle('show');
}
</script>
</body>
</html>
