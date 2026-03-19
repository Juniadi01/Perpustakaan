<?php
require_once 'koneksi.php';
require_once 'auth.php';

if (isset($_SESSION['id_user'])) { header('Location: dashboard.php'); exit; }

// Auto-setup akun demo
$demoAccounts = [
    ['admin',   'admin123',   'Administrator', 'admin@perpus.com', 'admin'],
    ['pembaca', 'pembaca123', 'Astra',  'astrasaputra@email.com',   'pembaca'],
];
foreach ($demoAccounts as [$uname, $upass, $nama, $email, $role]) {
    $cek = $koneksi->prepare("SELECT id_user FROM users WHERE username=?");
    $cek->bind_param('s', $uname); $cek->execute(); $cek->store_result();
    if ($cek->num_rows === 0) {
        $hash = password_hash($upass, PASSWORD_DEFAULT);
        $ins  = $koneksi->prepare("INSERT INTO users (username,password,nama,email,role) VALUES (?,?,?,?,?)");
        $ins->bind_param('sssss', $uname, $hash, $nama, $email, $role);
        $ins->execute(); $ins->close();
    }
    $cek->close();
}

// Quick Login Demo
$demoMap = ['admin' => 'admin123', 'pembaca' => 'pembaca123'];
if (isset($_GET['demo']) && array_key_exists($_GET['demo'], $demoMap)) {
    $demoUser = $_GET['demo']; $demoPass = $demoMap[$demoUser];
    $stmt = $koneksi->prepare("SELECT * FROM users WHERE username=? LIMIT 1");
    $stmt->bind_param('s', $demoUser); $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if ($user && password_verify($demoPass, $user['password'])) {
        $_SESSION['id_user']  = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama']     = $user['nama'];
        $_SESSION['role']     = $user['role'];
        $_SESSION['foto']     = $user['foto_profil'];
        header('Location: dashboard.php'); exit;
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $koneksi->prepare("SELECT * FROM users WHERE username=? LIMIT 1");
        $stmt->bind_param('s', $username); $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc(); $stmt->close();
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['id_user']  = $user['id_user'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama']     = $user['nama'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['foto']     = $user['foto_profil'];
            header('Location: dashboard.php'); exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk – Perpustakaan Digital</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        :root {
            --navy:   #0d1b2a;
            --navy2:  #162032;
            --gold:   #c9892a;
            --gold2:  #e8a84a;
            --cream:  #fdf6ec;
            --text:   #1a1a2e;
            --muted:  #6b7280;
            --border: #e5e0d8;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            background: var(--navy);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            position: relative;
            overflow-x: hidden;
            overflow-y: auto;
        }

        /* Animated background */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background:
                radial-gradient(ellipse 80% 60% at 20% 20%, rgba(201,137,42,.12) 0%, transparent 60%),
                radial-gradient(ellipse 60% 80% at 80% 80%, rgba(13,27,42,.8) 0%, transparent 60%);
            z-index: 0;
        }

        /* Floating book shapes */
        .bg-shape {
            position: fixed;
            opacity: .04;
            font-size: 8rem;
            animation: floatShape 8s ease-in-out infinite;
            z-index: 0;
            pointer-events: none;
        }
        .bg-shape:nth-child(1) { top: 5%; left: 3%; animation-delay: 0s; }
        .bg-shape:nth-child(2) { top: 60%; left: 8%; animation-delay: 2s; font-size: 5rem; }
        .bg-shape:nth-child(3) { top: 20%; right: 5%; animation-delay: 4s; font-size: 6rem; }
        .bg-shape:nth-child(4) { bottom: 10%; right: 3%; animation-delay: 1s; }
        @keyframes floatShape {
            0%, 100% { transform: translateY(0) rotate(-5deg); }
            50%       { transform: translateY(-20px) rotate(5deg); }
        }

        /* Card */
        .login-card {
            position: relative; z-index: 1;
            width: 960px; max-width: 100%;
            background: #fff;
            border-radius: 28px;
            box-shadow: 0 40px 80px rgba(0,0,0,.45), 0 0 0 1px rgba(255,255,255,.05);
            display: flex;
            overflow-x: hidden;
            overflow-y: auto;
            animation: slideUp .6s cubic-bezier(.16,1,.3,1) both;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(40px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* Left hero panel */
        .hero {
            width: 42%;
            background: var(--navy2);
            padding: 52px 44px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow-x: hidden;
            overflow-y: auto;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: -80px; right: -80px;
            width: 320px; height: 320px;
            background: radial-gradient(circle, rgba(201,137,42,.18) 0%, transparent 70%);
            border-radius: 50%;
        }
        .hero::after {
            content: '';
            position: absolute;
            bottom: -60px; left: -60px;
            width: 240px; height: 240px;
            background: radial-gradient(circle, rgba(201,137,42,.1) 0%, transparent 70%);
            border-radius: 50%;
        }
        .hero-brand {
            position: relative; z-index: 1;
        }
        .hero-brand .icon {
            font-size: 2.8rem;
            margin-bottom: 16px;
            display: block;
            filter: drop-shadow(0 4px 12px rgba(201,137,42,.4));
        }
        .hero-brand h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 800;
            color: #fff;
            line-height: 1.2;
            margin-bottom: 12px;
        }
        .hero-brand h1 span { color: var(--gold2); }
        .hero-brand p {
            color: rgba(255,255,255,.6);
            font-size: .9rem;
            line-height: 1.7;
        }

        .hero-features { position: relative; z-index: 1; }
        .feature-row {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255,255,255,.06);
            color: rgba(255,255,255,.75);
            font-size: .87rem;
        }
        .feature-row:last-child { border-bottom: none; }
        .feature-row .fi {
            width: 34px; height: 34px;
            background: rgba(201,137,42,.15);
            border: 1px solid rgba(201,137,42,.25);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            color: var(--gold2);
            font-size: .95rem;
            flex-shrink: 0;
        }
        .hero-quote {
            position: relative; z-index: 1;
            padding: 16px 20px;
            background: rgba(255,255,255,.05);
            border-left: 3px solid var(--gold);
            border-radius: 0 12px 12px 0;
            color: rgba(255,255,255,.55);
            font-size: .8rem;
            font-style: italic;
            line-height: 1.6;
        }

        /* Right form panel */
        .form-panel {
            flex: 1;
            padding: 52px 48px;
            background: var(--cream);
            overflow-y: auto;
        }
        .form-panel h2 {
            font-family: 'Playfair Display', serif;
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 6px;
        }
        .form-panel .subtitle {
            color: var(--muted);
            font-size: .9rem;
            margin-bottom: 30px;
        }

        /* Form elements */
        .field-wrap { margin-bottom: 18px; }
        .field-label {
            display: block;
            font-size: .82rem;
            font-weight: 600;
            color: #374151;
            margin-bottom: 7px;
            letter-spacing: .02em;
        }
        .field-inner {
            position: relative;
        }
        .field-inner .field-icon {
            position: absolute;
            left: 14px; top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: .95rem;
            pointer-events: none;
            transition: color .2s;
        }
        .field-inner input {
            width: 100%;
            padding: 12px 44px;
            border: 1.5px solid var(--border);
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: .92rem;
            color: var(--text);
            background: #fff;
            transition: .2s;
            outline: none;
        }
        .field-inner input:focus {
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(201,137,42,.1);
        }
        .field-inner input:focus ~ .field-icon,
        .field-inner:focus-within .field-icon { color: var(--gold); }
        .field-inner .eye-btn {
            position: absolute;
            right: 12px; top: 50%;
            transform: translateY(-50%);
            background: none; border: none;
            color: #9ca3af; cursor: pointer;
            font-size: .95rem; padding: 4px;
            transition: color .2s;
        }
        .field-inner .eye-btn:hover { color: var(--gold); }

        /* Error alert */
        .err-box {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 12px;
            padding: 12px 16px;
            color: #b91c1c;
            font-size: .86rem;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Login button */
        .btn-masuk {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, var(--navy) 0%, #1a3c5e 100%);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: .95rem;
            font-weight: 600;
            cursor: pointer;
            transition: .25s;
            position: relative;
            overflow-x: hidden;
            overflow-y: auto;
        }
        .btn-masuk::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,.1), transparent);
            opacity: 0;
            transition: .2s;
        }
        .btn-masuk:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(13,27,42,.35); }
        .btn-masuk:hover::after { opacity: 1; }

        /* Divider */
        .or-divider {
            display: flex; align-items: center; gap: 14px;
            color: #9ca3af; font-size: .8rem;
            margin: 18px 0;
        }
        .or-divider::before, .or-divider::after {
            content: ''; flex: 1; height: 1px; background: var(--border);
        }

        /* Daftar button */
        .btn-daftar {
            width: 100%;
            padding: 12px;
            background: transparent;
            color: var(--navy);
            border: 2px solid #d1d5db;
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: .92rem;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
            text-decoration: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-daftar:hover {
            border-color: var(--gold);
            color: var(--gold);
            background: rgba(201,137,42,.04);
        }

        /* Demo section */
        .demo-section {
            margin-top: 22px;
            padding: 18px;
            background: #fff;
            border: 1.5px dashed #d1c9b8;
            border-radius: 16px;
        }
        .demo-head {
            font-size: .72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: #9c8b72;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .demo-btn {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 14px;
            border-radius: 12px;
            border: 1.5px solid;
            background: var(--cream);
            text-decoration: none;
            transition: .2s;
            margin-bottom: 8px;
        }
        .demo-btn:last-child { margin-bottom: 0; }
        .demo-btn:hover { transform: translateX(4px); }
        .demo-btn-admin   { border-color: #fca5a5; color: #7f1d1d; }
        .demo-btn-admin:hover { background: #fff5f5; color: #7f1d1d; }
        .demo-btn-reader  { border-color: #93c5fd; color: #1e3a8a; }
        .demo-btn-reader:hover { background: #eff6ff; color: #1e3a8a; }
        .demo-btn .di {
            width: 38px; height: 38px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1rem; flex-shrink: 0;
        }
        .demo-btn-admin  .di { background: #fee2e2; }
        .demo-btn-reader .di { background: #dbeafe; }
        .demo-btn .dt { flex: 1; }
        .demo-btn .dt .dn { font-weight: 600; font-size: .88rem; }
        .demo-btn .dt .ds { font-size: .73rem; opacity: .6; margin-top: 1px; }
        .demo-btn .arr { opacity: .3; transition: .2s; }
        .demo-btn:hover .arr { opacity: 1; }

        .badge-r {
            font-size: .6rem; padding: 2px 7px;
            border-radius: 20px; font-weight: 700;
            text-transform: uppercase; vertical-align: middle;
        }
        .badge-admin  { background: #fee2e2; color: #991b1b; }
        .badge-reader { background: #dbeafe; color: #1e40af; }

        @media (max-width: 720px) {
            .hero { display: none; }
            .form-panel { padding: 36px 24px; }
        }
    </style>
</head>
<body>
    <div class="bg-shape">📚</div>
    <div class="bg-shape">📖</div>
    <div class="bg-shape">🔖</div>
    <div class="bg-shape">✒️</div>

    <div class="login-card">
        <!-- Hero Left -->
        <div class="hero">
            <div class="hero-brand">
                <span class="icon">📚</span>
                <h1>Perpustakaan<br><span>Digital</span></h1>
                <p>Sistem manajemen inventaris buku yang lengkap, modern, dan mudah digunakan.</p>
            </div>

            <div class="hero-features">
                <div class="feature-row"><div class="fi"><i class="bi bi-book-fill"></i></div> Kelola koleksi inventaris buku</div>
                <div class="feature-row"><div class="fi"><i class="bi bi-arrow-left-right"></i></div> Peminjaman & pengembalian</div>
                <div class="feature-row"><div class="fi"><i class="bi bi-bar-chart-fill"></i></div> Dashboard & laporan statistik</div>
                <div class="feature-row"><div class="fi"><i class="bi bi-people-fill"></i></div> Manajemen pengguna</div>
            </div>

            <div class="hero-quote">
                "Sebuah ruangan tanpa buku ibarat tubuh tanpa jiwa." — Marcus Tullius Cicero
            </div>
        </div>

        <!-- Form Right -->
        <div class="form-panel">
            <h2>Selamat Datang</h2>
            <p class="subtitle">Masuk ke akun Anda untuk melanjutkan</p>

            <?php if ($error): ?>
            <div class="err-box"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" id="loginForm">
                <div class="field-wrap">
                    <label class="field-label">Username</label>
                    <div class="field-inner">
                        <i class="bi bi-person field-icon"></i>
                        <input type="text" name="username" placeholder="Masukkan username"
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="field-wrap">
                    <label class="field-label">Password</label>
                    <div class="field-inner">
                        <i class="bi bi-lock field-icon"></i>
                        <input type="password" name="password" id="pwd" placeholder="Masukkan password" required>
                        <button type="button" class="eye-btn" onclick="togglePwd()">
                            <i class="bi bi-eye" id="eyeIco"></i>
                        </button>
                    </div>
                </div>
                <button type="submit" class="btn-masuk" id="btnLogin">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                </button>
            </form>

            <div class="or-divider">belum punya akun?</div>

            <a href="daftar.php" class="btn-daftar">
                <i class="bi bi-person-plus-fill"></i> Daftar Akun Baru
            </a>

            <!-- Demo Accounts -->
            <div class="demo-section">
                <div class="demo-head">
                    <i class="bi bi-lightning-charge-fill" style="color:var(--gold)"></i>
                    Akun Demo · Klik Sekali Langsung Masuk
                </div>

                <a href="login.php?demo=admin" class="demo-btn demo-btn-admin" id="btnAdmin">
                    <div class="di"><i class="bi bi-shield-fill-check"></i></div>
                    <div class="dt">
                        <div class="dn">Administrator <span class="badge-r badge-admin">Admin</span></div>
                        <div class="ds">Akses penuh — inventaris, laporan, kelola user</div>
                    </div>
                    <i class="bi bi-arrow-right arr"></i>
                </a>

                <a href="login.php?demo=pembaca" class="demo-btn demo-btn-reader" id="btnReader">
                    <div class="di"><i class="bi bi-person-fill"></i></div>
                    <div class="dt">
                        <div class="dn">Astra <span class="badge-r badge-reader">Pembaca</span></div>
                        <div class="ds">Katalog, peminjaman, request buku</div>
                    </div>
                    <i class="bi bi-arrow-right arr"></i>
                </a>
            </div>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd() {
    const p = document.getElementById('pwd'), i = document.getElementById('eyeIco');
    p.type = p.type === 'password' ? 'text' : 'password';
    i.className = p.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
}
['btnAdmin','btnReader'].forEach(id => {
    document.getElementById(id)?.addEventListener('click', function() {
        this.style.pointerEvents = 'none';
        this.innerHTML = `<div class="di" style="background:#f1f5f9"><span class="spinner-border spinner-border-sm"></span></div><div class="dt"><div class="dn">Sedang masuk...</div></div>`;
    });
});
document.getElementById('loginForm').addEventListener('submit', function() {
    const btn = document.getElementById('btnLogin');
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
    btn.disabled = true;
});
</script>
</body>
</html>
