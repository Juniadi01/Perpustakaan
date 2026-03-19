<?php /* sidebar.php — shared navigation */ ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
:root {
    --sb-w:  260px;
    --navy:  #0d1b2a;
    --navy2: #162032;
    --navy3: #1e2d40;
    --gold:  #c9892a;
    --gold2: #e8a84a;
    --cream: #fdf6ec;
    --bg:    #f4f6f9;
    --card:  #ffffff;
    --text:  #1a1a2e;
    --muted: #6b7280;
    --border:#e5e7eb;
    --radius:14px;
    --shadow:0 4px 24px rgba(0,0,0,.08);
}

*, *::before, *::after { box-sizing: border-box; }

body {
    margin: 0;
    font-family: 'DM Sans', sans-serif;
    background: var(--bg);
    color: var(--text);
}

.sidebar {
    width: var(--sb-w);
    height: 100vh;
    position: fixed;
    top: 0; left: 0;
    z-index: 1000;
    background: var(--navy);
    display: flex;
    flex-direction: column;
    box-shadow: 4px 0 24px rgba(0,0,0,.2);
    transition: transform .3s cubic-bezier(.16,1,.3,1);
    overflow-y: auto;
    overflow-x: hidden;
}

/* Brand */
.sb-brand {
    padding: 24px 22px 20px;
    border-bottom: 1px solid rgba(255,255,255,.07);
    display: flex;
    align-items: center;
    gap: 12px;
    flex-shrink: 0;
}
.sb-brand .b-icon {
    width: 42px; height: 42px;
    background: linear-gradient(135deg, var(--gold), var(--gold2));
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.3rem;
    box-shadow: 0 4px 12px rgba(201,137,42,.4);
    flex-shrink: 0;
}
.sb-brand .b-text .b-name {
    font-family: 'Playfair Display', serif;
    font-size: 1rem;
    font-weight: 700;
    color: #fff;
    line-height: 1.2;
}
.sb-brand .b-text .b-name span { color: var(--gold2); }
.sb-brand .b-text .b-ver {
    font-size: .68rem;
    color: rgba(255,255,255,.35);
    margin-top: 1px;
}

/* User card */
.sb-user {
    padding: 16px 20px;
    display: flex;
    align-items: center;
    gap: 12px;
    border-bottom: 1px solid rgba(255,255,255,.07);
    flex-shrink: 0;
    background: rgba(255,255,255,.03);
}
.sb-avatar {
    width: 42px; height: 42px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(201,137,42,.5);
    flex-shrink: 0;
}
.sb-avatar-placeholder {
    width: 42px; height: 42px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(201,137,42,.25), rgba(201,137,42,.1));
    border: 2px solid rgba(201,137,42,.35);
    display: flex; align-items: center; justify-content: center;
    color: var(--gold2);
    font-size: 1.1rem;
    flex-shrink: 0;
}
.sb-user-info { min-width: 0; }
.sb-user-info .u-name {
    color: #fff;
    font-weight: 600;
    font-size: .88rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 150px;
}
.sb-user-info .u-role {
    font-size: .7rem;
    margin-top: 2px;
}
.role-admin   { color: var(--gold2); }
.role-pembaca { color: rgba(255,255,255,.5); }

/* Nav */
.sb-nav {
    flex: 1;
    padding: 10px 0;
}
.sb-section {
    font-size: .64rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .1em;
    color: rgba(255,255,255,.25);
    padding: 14px 22px 5px;
}
.sb-nav a {
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 10px 22px;
    color: rgba(255,255,255,.6);
    text-decoration: none;
    font-size: .88rem;
    font-weight: 400;
    transition: .15s;
    border-left: 3px solid transparent;
    position: relative;
}
.sb-nav a:hover {
    background: rgba(255,255,255,.06);
    color: rgba(255,255,255,.9);
    border-left-color: rgba(255,255,255,.2);
}
.sb-nav a.active {
    background: rgba(201,137,42,.12);
    color: var(--gold2);
    border-left-color: var(--gold);
    font-weight: 600;
}
.sb-nav a .nav-ico {
    width: 32px; height: 32px;
    border-radius: 9px;
    display: flex; align-items: center; justify-content: center;
    font-size: .95rem;
    flex-shrink: 0;
    transition: .15s;
    background: rgba(255,255,255,.05);
}
.sb-nav a:hover .nav-ico {
    background: rgba(255,255,255,.1);
}
.sb-nav a.active .nav-ico {
    background: rgba(201,137,42,.2);
    color: var(--gold2);
}
.sb-badge {
    margin-left: auto;
    font-size: .63rem;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 20px;
    line-height: 1.4;
}
.sb-badge-gold { background: rgba(201,137,42,.3); color: var(--gold2); }
.sb-badge-red  { background: rgba(239,68,68,.25); color: #fca5a5; }

/* Footer */
.sb-footer {
    padding: 14px 20px;
    border-top: 1px solid rgba(255,255,255,.07);
    flex-shrink: 0;
}
.sb-footer a {
    display: flex;
    align-items: center;
    gap: 10px;
    color: rgba(255,255,255,.45);
    text-decoration: none;
    font-size: .85rem;
    padding: 8px 10px;
    border-radius: 10px;
    transition: .15s;
}
.sb-footer a:hover {
    background: rgba(239,68,68,.15);
    color: #fca5a5;
}

.main-wrap {
    margin-left: var(--sb-w);
    min-height: 100vh;
    display: flex;
    flex-direction: column;
}

/* Topbar */
.topbar {
    background: var(--card);
    padding: 0 28px;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid var(--border);
    position: sticky;
    top: 0;
    z-index: 100;
}
.topbar .tb-left { display:flex; align-items:center; gap:14px; }
.topbar .tb-title {
    font-weight: 700;
    font-size: 1.05rem;
    color: var(--navy);
}
.topbar .breadcrumb {
    margin: 0;
    font-size: .78rem;
    line-height: 1;
}
.topbar .breadcrumb-item a { color: var(--navy); text-decoration:none; opacity:.6; }
.topbar .breadcrumb-item a:hover { opacity:1; }
.topbar .breadcrumb-item.active { color: var(--muted); }
.topbar .breadcrumb-item + .breadcrumb-item::before { color: #d1d5db; }

.topbar-date {
    font-size: .78rem;
    color: var(--muted);
    background: var(--bg);
    padding: 6px 14px;
    border-radius: 20px;
    border: 1px solid var(--border);
}

/* Page content */
.page-content { padding: 28px; flex: 1; }

/* Stat cards */
.card-stat {
    background: var(--card);
    border-radius: var(--radius);
    padding: 20px 22px;
    box-shadow: var(--shadow);
    display: flex;
    align-items: center;
    gap: 16px;
    border: 1px solid var(--border);
    transition: .2s;
}
.card-stat:hover { transform: translateY(-2px); box-shadow: 0 8px 32px rgba(0,0,0,.1); }
.stat-icon {
    width: 52px; height: 52px;
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem;
    flex-shrink: 0;
}
.card-stat .s-val {
    font-size: 1.55rem;
    font-weight: 800;
    line-height: 1;
    color: var(--text);
}
.card-stat .s-lbl {
    font-size: .78rem;
    color: var(--muted);
    margin-top: 4px;
    font-weight: 500;
}

/* Content card */
.ccard {
    background: var(--card);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    border: 1px solid var(--border);
    overflow: hidden;
}
.ccard-head {
    padding: 18px 24px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: var(--card);
}
.ccard-head h6 {
    margin: 0;
    font-weight: 700;
    font-size: .95rem;
    color: var(--navy);
    display: flex;
    align-items: center;
    gap: 8px;
}
.ccard-body { padding: 24px; }

/* Tables */
.table { margin: 0; }
.table thead th {
    background: var(--navy);
    color: rgba(255,255,255,.9);
    font-size: .75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: .05em;
    padding: 13px 16px;
    border: none;
    white-space: nowrap;
}
.table thead th:first-child { border-radius: 0; }
.table tbody tr { transition: background .1s; }
.table tbody tr:hover { background: #f8faff; }
.table td {
    vertical-align: middle;
    padding: 12px 16px;
    font-size: .875rem;
    border-color: #f0f2f5;
    color: var(--text);
}

/* Book cover */
.cover-thumb {
    width: 42px; height: 56px;
    object-fit: cover;
    border-radius: 6px;
    box-shadow: 0 2px 8px rgba(0,0,0,.18);
}
.cover-placeholder {
    width: 42px; height: 56px;
    background: #f1f5f9;
    border-radius: 6px;
    display: flex; align-items: center; justify-content: center;
    color: #cbd5e1;
    font-size: 1.1rem;
}

/* Badges */
.tag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: .74rem;
    font-weight: 600;
    white-space: nowrap;
}
.tag-blue   { background: #eff6ff; color: #1d4ed8; }
.tag-green  { background: #f0fdf4; color: #15803d; }
.tag-yellow { background: #fffbeb; color: #b45309; }
.tag-red    { background: #fff1f2; color: #be123c; }
.tag-gray   { background: #f9fafb; color: #374151; border: 1px solid #e5e7eb; }
.tag-gold   { background: rgba(201,137,42,.12); color: var(--gold); }

/* Buttons */
.btn-navy {
    background: var(--navy);
    color: #fff;
    border: none;
    border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    font-size: .87rem;
    padding: 9px 18px;
    transition: .2s;
    display: inline-flex; align-items: center; gap: 7px;
    text-decoration: none;
}
.btn-navy:hover { background: var(--navy2); color: #fff; transform: translateY(-1px); box-shadow: 0 4px 14px rgba(13,27,42,.3); }

.btn-gold {
    background: linear-gradient(135deg, var(--gold), var(--gold2));
    color: #fff;
    border: none;
    border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    font-size: .87rem;
    padding: 9px 18px;
    transition: .2s;
    display: inline-flex; align-items: center; gap: 7px;
    text-decoration: none;
    box-shadow: 0 2px 10px rgba(201,137,42,.3);
}
.btn-gold:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(201,137,42,.4); color: #fff; }

.btn-outline-navy {
    background: transparent;
    color: var(--navy);
    border: 1.5px solid #d1d5db;
    border-radius: 10px;
    font-family: 'DM Sans', sans-serif;
    font-weight: 600;
    font-size: .87rem;
    padding: 8px 18px;
    transition: .2s;
    display: inline-flex; align-items: center; gap: 7px;
    text-decoration: none;
}
.btn-outline-navy:hover { border-color: var(--navy); background: #f8faff; color: var(--navy); }

.btn-icon {
    width: 34px; height: 34px;
    border-radius: 9px;
    display: inline-flex; align-items: center; justify-content: center;
    font-size: .88rem;
    border: 1.5px solid;
    transition: .15s;
    cursor: pointer;
    text-decoration: none;
}
.btn-icon-edit   { background: #fffbeb; border-color: #fcd34d; color: #b45309; }
.btn-icon-edit:hover  { background: #fcd34d; color: #92400e; }
.btn-icon-delete { background: #fff1f2; border-color: #fda4af; color: #be123c; }
.btn-icon-delete:hover { background: #fda4af; color: #9f1239; }
.btn-icon-view   { background: #eff6ff; border-color: #93c5fd; color: #1d4ed8; }
.btn-icon-view:hover  { background: #93c5fd; color: #1e3a8a; }
.btn-icon-success { background: #f0fdf4; border-color: #86efac; color: #15803d; }
.btn-icon-success:hover { background: #86efac; color: #14532d; }

/* Form elements */
.form-label { font-weight: 600; color: #374151; font-size: .84rem; margin-bottom: 6px; }
.form-control, .form-select {
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    padding: 10px 14px;
    font-family: 'DM Sans', sans-serif;
    font-size: .91rem;
    color: var(--text);
    transition: .2s;
}
.form-control:focus, .form-select:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 4px rgba(201,137,42,.1);
    outline: none;
}

/* Alert */
.alert { border-radius: 12px; font-size: .88rem; }
.alert-success { background: #f0fdf4; border-color: #86efac; color: #15803d; }
.alert-danger  { background: #fff1f2; border-color: #fda4af; color: #be123c; }
.alert-info    { background: #eff6ff; border-color: #93c5fd; color: #1d4ed8; }
.alert-warning { background: #fffbeb; border-color: #fcd34d; color: #92400e; }

/* Pagination */
.pagination .page-link {
    border-radius: 9px;
    margin: 0 2px;
    font-size: .85rem;
    font-family: 'DM Sans', sans-serif;
    color: var(--navy);
    border-color: var(--border);
}
.pagination .page-item.active .page-link {
    background: var(--navy);
    border-color: var(--navy);
    color: #fff;
}
.pagination .page-link:hover { background: #f0f2f5; color: var(--navy); }

/* Welcome gradient bar */
.welcome-bar {
    background: linear-gradient(135deg, var(--navy) 0%, #1a3c5e 60%, #1d5280 100%);
    border-radius: var(--radius);
    padding: 24px 28px;
    color: #fff;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    position: relative;
    overflow: hidden;
}
.welcome-bar::before {
    content: '📚';
    position: absolute;
    right: 20px; top: -10px;
    font-size: 5rem;
    opacity: .06;
}
.welcome-bar h5 { font-family: 'Playfair Display', serif; font-size: 1.2rem; font-weight: 700; margin: 0 0 4px; }
.welcome-bar p  { margin: 0; opacity: .75; font-size: .86rem; }

/* Mobile overlay */
.sidebar-overlay {
    display: none;
    position: fixed; inset: 0;
    background: rgba(0,0,0,.5);
    z-index: 999;
    backdrop-filter: blur(2px);
}
.sidebar-overlay.show { display: block; }

@media (max-width: 900px) {
    .sidebar { transform: translateX(-100%); }
    .sidebar.show { transform: translateX(0); }
    .main-wrap { margin-left: 0; }
    .page-content { padding: 16px; }
    .topbar { padding: 0 16px; }
}
</style>

<?php
$cur = basename($_SERVER['PHP_SELF']);
$foto_src = !empty($_SESSION['foto']) && file_exists('uploads/profil/'.$_SESSION['foto'])
    ? 'uploads/profil/'.$_SESSION['foto'] : null;

global $koneksi;
$terlambat_n = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) n FROM peminjaman WHERE status='terlambat'"))['n'];
$request_n   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) n FROM request_buku WHERE status='pending'"))['n'];
$my_aktif    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) n FROM peminjaman WHERE id_user={$_SESSION['id_user']} AND status IN ('dipinjam','terlambat')"))['n'];

function navLink($href, $ico, $label, $cur, $active_pages=[], $badge='', $badge_type='gold') {
    $is_active = in_array(basename($cur), $active_pages) ? 'active' : '';
    $bdg = $badge ? "<span class='sb-badge sb-badge-$badge_type'>$badge</span>" : '';
    echo "<a href='$href' class='$is_active'><div class='nav-ico'><i class='bi bi-$ico'></i></div>$label$bdg</a>";
}
?>

<div class="sidebar-overlay" id="sbOverlay" onclick="toggleSidebar()"></div>

<div class="sidebar" id="sidebar">
    <!-- Brand -->
    <div class="sb-brand">
        <div class="b-icon">📖</div>
        <div class="b-text">
            <div class="b-name">Perpus<span>Digital</span></div>
            <div class="b-ver">Sistem Perpustakaan</div>
        </div>
    </div>

    <!-- User info -->
    <div class="sb-user">
        <?php if ($foto_src): ?>
        <img src="<?= $foto_src ?>" class="sb-avatar" alt="Foto profil">
        <?php else: ?>
        <div class="sb-avatar-placeholder"><i class="bi bi-person-fill"></i></div>
        <?php endif; ?>
        <div class="sb-user-info">
            <div class="u-name"><?= namaUser() ?></div>
            <div class="u-role <?= isAdmin() ? 'role-admin' : 'role-pembaca' ?>">
                <?= isAdmin() ? '⭐ Administrator' : '👤 Pembaca' ?>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="sb-nav">
        <?php if (isAdmin()): ?>
        <div class="sb-section">Utama</div>
        <?php navLink('dashboard.php','speedometer2','Dashboard',$cur,['dashboard.php']); ?>
        <?php navLink('index.php','book-fill','Inventaris Buku',$cur,['index.php','detail.php','tambah.php','edit.php']); ?>
        <?php navLink('peminjaman.php','arrow-left-right','Peminjaman',$cur,['peminjaman.php'],$terlambat_n>0?$terlambat_n:'','red'); ?>

        <div class="sb-section">Admin</div>
        <?php navLink('laporan.php','file-earmark-bar-graph-fill','Laporan',$cur,['laporan.php']); ?>
        <?php navLink('request_buku.php','envelope-paper-fill','Request Buku',$cur,['request_buku.php'],$request_n>0?$request_n:'','gold'); ?>
        <?php navLink('admin_users.php','people-fill','Kelola User',$cur,['admin_users.php']); ?>

        <?php else: ?>
        <div class="sb-section">Menu</div>
        <?php navLink('dashboard.php','speedometer2','Beranda',$cur,['dashboard.php']); ?>
        <?php navLink('index.php','book-fill','Katalog Buku',$cur,['index.php','detail.php']); ?>
        <?php navLink('peminjaman.php','bookmark-fill','Pinjaman Saya',$cur,['peminjaman.php'],$my_aktif>0?$my_aktif:'','gold'); ?>
        <?php navLink('request_buku.php','plus-square-fill','Request Buku',$cur,['request_buku.php']); ?>
        <?php endif; ?>

        <div class="sb-section">Akun</div>
        <?php navLink('profil.php','person-circle','Profil Saya',$cur,['profil.php']); ?>
        <?php navLink('ganti_password.php','key-fill','Ganti Password',$cur,['ganti_password.php']); ?>
    </nav>

    <!-- Footer -->
    <div class="sb-footer">
        <a href="logout.php" onclick="return confirm('Yakin ingin keluar?')">
            <div class="nav-ico" style="background:rgba(239,68,68,.1);color:#fca5a5"><i class="bi bi-box-arrow-left"></i></div>
            Keluar
        </a>
    </div>
</div>

<div class="main-wrap">
