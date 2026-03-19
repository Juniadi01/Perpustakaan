<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekAdmin();
$notif = getNotif();

// Filter periode
$bulan = $_GET['bulan'] ?? date('Y-m');
$tgl_awal  = $bulan . '-01';
$tgl_akhir = date('Y-m-t', strtotime($tgl_awal));

// Rekap umum
$totalBuku   = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM buku"))['n'];
$totalEksem  = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT SUM(jumlah_buku) n FROM buku"))['n'] ?? 0;
$totalUser   = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM users WHERE role='pembaca'"))['n'];

// Rekap bulan ini
$qBulan = $koneksi->prepare(
    "SELECT COUNT(*) n, COALESCE(SUM(denda),0) d FROM peminjaman
     WHERE tanggal_pinjam BETWEEN ? AND ?");
$qBulan->bind_param('ss',$tgl_awal,$tgl_akhir);
$qBulan->execute();
$rekapBulan = $qBulan->get_result()->fetch_assoc();
$qBulan->close();

$qKembali = $koneksi->prepare(
    "SELECT COUNT(*) n FROM peminjaman WHERE status='dikembalikan' AND tanggal_kembali_aktual BETWEEN ? AND ?");
$qKembali->bind_param('ss',$tgl_awal,$tgl_akhir);
$qKembali->execute();
$kembali_bln = $qKembali->get_result()->fetch_assoc()['n'];
$qKembali->close();

$terlambat_bln = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) n FROM peminjaman WHERE status IN ('terlambat') OR
     (status='dikembalikan' AND denda > 0 AND tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir')"))['n'];

// Detail peminjaman bulan ini
$detailPinjam = mysqli_query($koneksi,
    "SELECT p.*, u.nama, b.judul_buku, b.kode_buku
     FROM peminjaman p
     JOIN users u ON p.id_user=u.id_user
     JOIN buku b ON p.id_buku=b.id_buku
     WHERE p.tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir'
     ORDER BY p.tanggal_pinjam DESC");

// Buku paling banyak dipinjam
$bukuPopuler = mysqli_query($koneksi,
    "SELECT b.judul_buku, b.penulis, b.kategori, COUNT(p.id_pinjam) n
     FROM buku b LEFT JOIN peminjaman p ON b.id_buku=p.id_buku
       AND p.tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir'
     GROUP BY b.id_buku ORDER BY n DESC LIMIT 5");

// Peminjam teraktif
$peminjamAktif = mysqli_query($koneksi,
    "SELECT u.nama, u.username, COUNT(p.id_pinjam) n, COALESCE(SUM(p.denda),0) d
     FROM users u LEFT JOIN peminjaman p ON u.id_user=p.id_user
       AND p.tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir'
     WHERE u.role='pembaca'
     GROUP BY u.id_user ORDER BY n DESC LIMIT 5");

// Rekap 6 bulan untuk chart
$chart6 = [];
for ($i=5; $i>=0; $i--) {
    $dt  = date('Y-m', strtotime("-$i months"));
    $al  = $dt.'-01'; $ak = date('Y-m-t', strtotime($al));
    $n   = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT COUNT(*) n FROM peminjaman WHERE tanggal_pinjam BETWEEN '$al' AND '$ak'"))['n'];
    $chart6[] = ['label' => date('M Y', strtotime($al)), 'val' => (int)$n];
}

// Rekap per kategori
$rekapKat = mysqli_query($koneksi,
    "SELECT b.kategori, COUNT(p.id_pinjam) n
     FROM buku b LEFT JOIN peminjaman p ON b.id_buku=p.id_buku
       AND p.tanggal_pinjam BETWEEN '$tgl_awal' AND '$tgl_akhir'
     WHERE b.kategori != ''
     GROUP BY b.kategori ORDER BY n DESC LIMIT 6");
$katLabels=[]; $katData=[];
while ($rk=mysqli_fetch_assoc($rekapKat)) { $katLabels[]=$rk['kategori']; $katData[]=(int)$rk['n']; }

// Daftar bulan untuk dropdown
$bulanList = [];
for ($i=11; $i>=0; $i--) {
    $dt = date('Y-m', strtotime("-$i months"));
    $bulanList[$dt] = date('F Y', strtotime($dt.'-01'));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan – Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'sidebar.php'; ?>
    <style>
        @media print {
            .sidebar, .topbar, .no-print, nav { display: none !important; }
            .main-wrap { margin-left: 0 !important; }
            .content-card { box-shadow: none !important; border: 1px solid #ddd !important; }
            body { background: #fff !important; }
            .page-content { padding: 0 !important; }
        }
        .print-header { display: none; }
        @media print { .print-header { display: block !important; text-align: center; padding: 16px 0 24px; border-bottom: 2px solid #1a3c5e; margin-bottom: 20px; } }
    </style>
</head>
<body>

<div class="topbar no-print">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-sm btn-outline-secondary d-md-none" onclick="toggleSidebar()"><i class="bi bi-list fs-5"></i></button>
        <div>
            <div class="page-title"><i class="bi bi-file-earmark-bar-graph-fill me-2"></i>Laporan & Rekap</div>
            <nav><ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Laporan</li>
            </ol></nav>
        </div>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <form method="GET" class="d-flex gap-2 align-items-center">
            <select name="bulan" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                <?php foreach ($bulanList as $val=>$label): ?>
                <option value="<?= $val ?>" <?= $bulan===$val?'selected':'' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer-fill me-1"></i>Cetak
        </button>
    </div>
</div>

<div class="page-content">

    <!-- Print Header -->
    <div class="print-header">
        <h4 class="fw-bold mb-1">📚 Perpustakaan Digital</h4>
        <h5>Laporan Peminjaman Buku</h5>
        <p class="text-muted mb-0">Periode: <?= date('F Y', strtotime($tgl_awal)) ?> &nbsp;|&nbsp; Dicetak: <?= date('d F Y, H:i') ?></p>
    </div>

    <!-- Rekap Bulan Ini -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h6 class="fw-bold mb-0" style="color:#1a3c5e">
            <i class="bi bi-calendar-month me-2"></i>Rekap: <?= date('F Y', strtotime($tgl_awal)) ?>
        </h6>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card-stat">
                <div class="icon" style="background:#e3f0ff;color:#1a3c5e"><i class="bi bi-arrow-left-right"></i></div>
                <div><div class="val"><?= $rekapBulan['n'] ?></div><div class="lbl">Total Pinjaman</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-stat">
                <div class="icon" style="background:#d1fae5;color:#059669"><i class="bi bi-check-circle-fill"></i></div>
                <div><div class="val"><?= $kembali_bln ?></div><div class="lbl">Dikembalikan</div></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-stat">
                <div class="icon" style="background:#f5f3ff;color:#7c3aed"><i class="bi bi-cash-coin"></i></div>
                <div>
                    <div class="val" style="font-size:1.1rem">Rp <?= number_format($rekapBulan['d'],0,',','.') ?></div>
                    <div class="lbl">Total Denda</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card-stat">
                <div class="icon" style="background:#fef3c7;color:#d97706"><i class="bi bi-people-fill"></i></div>
                <div><div class="val"><?= $totalUser ?></div><div class="lbl">Total Pembaca</div></div>
            </div>
        </div>
    </div>

    <!-- Charts -->
    <div class="row g-4 mb-4 no-print">
        <div class="col-lg-8">
            <div class="content-card">
                <div class="card-head"><h6><i class="bi bi-bar-chart me-1"></i>Tren Peminjaman 6 Bulan</h6></div>
                <div class="card-body-inner"><canvas id="chartTren" height="100"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="content-card">
                <div class="card-head"><h6><i class="bi bi-pie-chart me-1"></i>Pinjaman per Kategori</h6></div>
                <div class="card-body-inner"><canvas id="chartKat" height="200"></canvas></div>
            </div>
        </div>
    </div>

    <!-- Buku Populer & Peminjam Aktif -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="content-card h-100">
                <div class="card-head"><h6><i class="bi bi-trophy-fill me-1" style="color:#e8a020"></i>Buku Paling Banyak Dipinjam</h6></div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>#</th><th>Judul</th><th>Kategori</th><th class="text-center">Pinjam</th></tr></thead>
                        <tbody>
                        <?php $r=1; while ($row=mysqli_fetch_assoc($bukuPopuler)): ?>
                        <tr>
                            <td><b style="color:#9ca3af"><?= $r++ ?></b></td>
                            <td>
                                <div class="fw-semibold small"><?= htmlspecialchars($row['judul_buku']) ?></div>
                                <div class="text-muted" style="font-size:.75rem"><?= htmlspecialchars($row['penulis']) ?></div>
                            </td>
                            <td><span class="badge-kat"><?= htmlspecialchars($row['kategori']) ?></span></td>
                            <td class="text-center"><span class="badge-dipinjam"><?= $row['n'] ?>x</span></td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="content-card h-100">
                <div class="card-head"><h6><i class="bi bi-person-check-fill me-1"></i>Peminjam Paling Aktif</h6></div>
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>#</th><th>Nama</th><th class="text-center">Pinjam</th><th>Denda</th></tr></thead>
                        <tbody>
                        <?php $r=1; while ($row=mysqli_fetch_assoc($peminjamAktif)): ?>
                        <tr>
                            <td><b style="color:#9ca3af"><?= $r++ ?></b></td>
                            <td>
                                <div class="fw-semibold small"><?= htmlspecialchars($row['nama']) ?></div>
                                <div class="text-muted" style="font-size:.75rem">@<?= $row['username'] ?></div>
                            </td>
                            <td class="text-center"><span class="badge-qty"><?= $row['n'] ?>x</span></td>
                            <td>
                                <?php if ($row['d'] > 0): ?>
                                <span class="text-danger small fw-bold">Rp <?= number_format($row['d'],0,',','.') ?></span>
                                <?php else: ?><span class="text-muted small">—</span><?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Detail Transaksi -->
    <div class="content-card">
        <div class="card-head">
            <h6><i class="bi bi-table me-1"></i>Detail Transaksi Peminjaman — <?= date('F Y', strtotime($tgl_awal)) ?></h6>
            <span class="text-muted small"><?= mysqli_num_rows($detailPinjam) ?> transaksi</span>
        </div>
        <div class="table-responsive">
            <table class="table mb-0">
                <thead>
                    <tr><th>No</th><th>Peminjam</th><th>Judul Buku</th><th>Kode</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Aktual</th><th>Denda</th><th>Status</th></tr>
                </thead>
                <tbody>
                <?php $no=1; $cnt=0; while ($row=mysqli_fetch_assoc($detailPinjam)): $cnt++; ?>
                <tr>
                    <td class="text-muted"><?= $no++ ?></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td class="fw-semibold small"><?= htmlspecialchars($row['judul_buku']) ?></td>
                    <td><code class="small"><?= $row['kode_buku'] ?></code></td>
                    <td><?= date('d/m/Y',strtotime($row['tanggal_pinjam'])) ?></td>
                    <td><?= date('d/m/Y',strtotime($row['tanggal_kembali_rencana'])) ?></td>
                    <td><?= $row['tanggal_kembali_aktual'] ? date('d/m/Y',strtotime($row['tanggal_kembali_aktual'])) : '—' ?></td>
                    <td><?= $row['denda']>0 ? 'Rp '.number_format($row['denda'],0,',','.') : '—' ?></td>
                    <td>
                        <?php if ($row['status']==='dipinjam') echo '<span class="badge-dipinjam">Dipinjam</span>';
                        elseif($row['status']==='dikembalikan') echo '<span class="badge-kembali">Kembali</span>';
                        else echo '<span class="badge-terlambat">Terlambat</span>'; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if ($cnt===0): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">Tidak ada transaksi pada periode ini</td></tr>
                <?php endif; ?>
                </tbody>
                <?php if ($cnt > 0): ?>
                <tfoot>
                    <tr style="background:#f8fafc;font-weight:700">
                        <td colspan="7" class="text-end">Total Denda Bulan Ini:</td>
                        <td colspan="2" style="color:#dc2626">Rp <?= number_format($rekapBulan['d'],0,',','.') ?></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartTren'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($chart6,'label')) ?>,
        datasets: [{ label: 'Peminjaman', data: <?= json_encode(array_column($chart6,'val')) ?>,
            backgroundColor: ctx => ctx.dataIndex === <?= count($chart6)-1 ?> ? '#e8a020' : 'rgba(26,60,94,0.75)',
            borderRadius: 6 }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});

new Chart(document.getElementById('chartKat'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode($katLabels ?: ['Belum ada data']) ?>,
        datasets: [{ data: <?= json_encode($katData ?: [1]) ?>,
            backgroundColor: ['#1a3c5e','#2d6a9f','#e8a020','#16a34a','#dc2626','#7c3aed'], borderWidth: 0 }]
    },
    options: { plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, padding: 10 } } }, cutout: '65%' }
});

function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('show');
    document.getElementById('overlay').classList.toggle('show');
}
</script>
</body>
</html>
