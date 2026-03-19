<?php
require_once 'koneksi.php';
require_once 'auth.php';

if (isset($_SESSION['id_user'])) { header('Location: dashboard.php'); exit; }

$error = '';
$data  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama       = trim($_POST['nama'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';
    $data = compact('nama','username','email');

    if (empty($nama))          $error = 'Nama lengkap wajib diisi.';
    elseif (empty($username))  $error = 'Username wajib diisi.';
    elseif (strlen($username) < 4) $error = 'Username minimal 4 karakter.';
    elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) $error = 'Username hanya boleh huruf, angka, dan underscore.';
    elseif (empty($password))  $error = 'Password wajib diisi.';
    elseif (strlen($password) < 6) $error = 'Password minimal 6 karakter.';
    elseif ($password !== $konfirmasi) $error = 'Konfirmasi password tidak cocok.';
    else {
        $cek = $koneksi->prepare("SELECT id_user FROM users WHERE username=?");
        $cek->bind_param('s',$username); $cek->execute(); $cek->store_result();
        if ($cek->num_rows > 0) $error = "Username \"$username\" sudah digunakan.";
        $cek->close();
        if (!$error && !empty($email)) {
            $ce = $koneksi->prepare("SELECT id_user FROM users WHERE email=?");
            $ce->bind_param('s',$email); $ce->execute(); $ce->store_result();
            if ($ce->num_rows > 0) $error = 'Email sudah terdaftar.';
            $ce->close();
        }
    }

    if (!$error) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $role = 'pembaca';
        $stmt = $koneksi->prepare("INSERT INTO users (username,password,nama,email,role) VALUES (?,?,?,?,?)");
        $stmt->bind_param('sssss',$username,$hash,$nama,$email,$role);
        if ($stmt->execute()) {
            $_SESSION['id_user']  = $stmt->insert_id;
            $_SESSION['username'] = $username;
            $_SESSION['nama']     = $nama;
            $_SESSION['role']     = $role;
            $_SESSION['foto']     = null;
            setNotif("Selamat datang, $nama! Akun berhasil dibuat. 🎉", 'success');
            header('Location: dashboard.php'); exit;
        } else {
            $error = 'Gagal membuat akun: '.$stmt->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun – Perpustakaan Digital</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root { --navy:#0d1b2a; --navy2:#162032; --gold:#c9892a; --gold2:#e8a84a; --cream:#fdf6ec; --text:#1a1a2e; --muted:#6b7280; --border:#e5e0d8; }

        body {
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
            background: var(--navy);
            display: flex; align-items: center; justify-content: center;
            padding: 24px 16px;
            position: relative; overflow-x: hidden;
        }
        body::before {
            content: '';
            position: fixed; inset: 0;
            background: radial-gradient(ellipse 70% 50% at 80% 10%, rgba(201,137,42,.12) 0%, transparent 60%);
            z-index: 0;
        }

        .wrap {
            position: relative; z-index: 1;
            width: 960px; max-width: 100%;
            background: #fff;
            border-radius: 28px;
            box-shadow: 0 40px 80px rgba(0,0,0,.45);
            display: flex; overflow-x: hidden;
            overflow-y: auto;
            animation: slideUp .6s cubic-bezier(.16,1,.3,1) both;
        }
        @keyframes slideUp {
            from { opacity:0; transform:translateY(40px); }
            to   { opacity:1; transform:translateY(0); }
        }

        /* Left */
        .left {
            width: 38%;
            background: var(--navy2);
            padding: 52px 40px;
            display: flex; flex-direction: column;
            justify-content: space-between;
            position: relative; overflow-x: hidden;
            overflow-y: auto;
        }
        .left::before {
            content:''; position:absolute;
            top:-100px; right:-100px;
            width:360px; height:360px;
            background: radial-gradient(circle, rgba(201,137,42,.15) 0%, transparent 70%);
            border-radius: 50%;
        }
        .left-brand { position:relative; z-index:1; }
        .left-brand .logo { font-size:2.5rem; margin-bottom:14px; display:block; filter:drop-shadow(0 4px 12px rgba(201,137,42,.4)); }
        .left-brand h2 { font-family:'Playfair Display',serif; font-size:1.7rem; font-weight:700; color:#fff; line-height:1.25; margin-bottom:10px; }
        .left-brand h2 span { color:var(--gold2); }
        .left-brand p { color:rgba(255,255,255,.55); font-size:.88rem; line-height:1.7; }

        .left-steps { position:relative; z-index:1; }
        .step { display:flex; align-items:flex-start; gap:14px; padding:12px 0; border-bottom:1px solid rgba(255,255,255,.06); }
        .step:last-child { border-bottom:none; }
        .step-n {
            width:30px; height:30px; border-radius:50%;
            background: rgba(201,137,42,.2);
            border: 1px solid rgba(201,137,42,.4);
            color:var(--gold2); font-size:.8rem; font-weight:700;
            display:flex; align-items:center; justify-content:center;
            flex-shrink:0;
        }
        .step-t { color:rgba(255,255,255,.7); font-size:.87rem; line-height:1.5; padding-top:4px; }
        .step-t b { color:#fff; }

        .left-badge {
            position:relative; z-index:1;
            padding:14px 18px;
            background:rgba(201,137,42,.12);
            border:1px solid rgba(201,137,42,.2);
            border-radius:12px;
            color:rgba(255,255,255,.7);
            font-size:.82rem; line-height:1.6;
        }
        .left-badge strong { color:var(--gold2); }

        /* Right */
        .right {
            flex:1; padding:48px 52px;
            background:var(--cream);
            overflow-y:auto;
        }
        .right h3 { font-family:'Playfair Display',serif; font-size:1.6rem; font-weight:700; color:var(--text); margin-bottom:4px; }
        .right .sub { color:var(--muted); font-size:.88rem; margin-bottom:24px; }

        .err-box {
            background:#fef2f2; border:1px solid #fecaca;
            border-radius:12px; padding:12px 16px;
            color:#b91c1c; font-size:.86rem; margin-bottom:18px;
            display:flex; align-items:center; gap:8px;
        }

        .row-fields { display:grid; grid-template-columns:1fr 1fr; gap:16px; }

        .field-wrap { margin-bottom:16px; }
        .field-label { display:block; font-size:.82rem; font-weight:600; color:#374151; margin-bottom:7px; }
        .field-inner { position:relative; }
        .fi-ico { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#9ca3af; font-size:.9rem; pointer-events:none; transition:color .2s; }
        .field-inner:focus-within .fi-ico { color:var(--gold); }
        .field-inner input {
            width:100%; padding:11px 44px;
            border:1.5px solid var(--border);
            border-radius:12px;
            font-family:'DM Sans',sans-serif; font-size:.91rem;
            color:var(--text); background:#fff;
            transition:.2s; outline:none;
        }
        .field-inner input:focus { border-color:var(--gold); box-shadow:0 0 0 4px rgba(201,137,42,.1); }
        .eye-btn { position:absolute; right:12px; top:50%; transform:translateY(-50%); background:none; border:none; color:#9ca3af; cursor:pointer; font-size:.9rem; transition:color .2s; }
        .eye-btn:hover { color:var(--gold); }

        .hint { font-size:.73rem; color:var(--muted); margin-top:4px; }

        /* Strength */
        .strength-bar { height:4px; background:#e9ecef; border-radius:2px; margin-top:6px; overflow:hidden; }
        .strength-fill { height:100%; border-radius:2px; transition:.3s; width:0; }

        /* Btn submit */
        .btn-submit {
            width:100%; padding:13px;
            background:linear-gradient(135deg, var(--navy), #1a3c5e);
            color:#fff; border:none; border-radius:12px;
            font-family:'DM Sans',sans-serif;
            font-size:.95rem; font-weight:600;
            cursor:pointer; transition:.25s; margin-top:8px;
        }
        .btn-submit:hover { transform:translateY(-2px); box-shadow:0 8px 24px rgba(13,27,42,.35); }

        .btn-masuk {
            width:100%; padding:12px;
            background:transparent; color:var(--navy);
            border:2px solid #d1d5db; border-radius:12px;
            font-family:'DM Sans',sans-serif; font-size:.92rem; font-weight:600;
            text-decoration:none; display:flex; align-items:center; justify-content:center;
            gap:8px; transition:.2s; margin-top:10px;
        }
        .btn-masuk:hover { border-color:var(--gold); color:var(--gold); background:rgba(201,137,42,.04); }

        .divider { display:flex; align-items:center; gap:14px; color:#9ca3af; font-size:.8rem; margin:18px 0; }
        .divider::before, .divider::after { content:''; flex:1; height:1px; background:var(--border); }

        @media (max-width:720px) { .left { display:none; } .right { padding:32px 22px; } .row-fields { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<div class="wrap">
    <!-- Left -->
    <div class="left">
        <div class="left-brand">
            <span class="logo">📚</span>
            <h2>Bergabung<br><span>Sekarang!</span></h2>
            <p>Daftar gratis dan nikmati akses ke koleksi buku perpustakaan digital kami.</p>
        </div>

        <div class="left-steps">
            <div class="step"><div class="step-n">1</div><div class="step-t">Isi formulir pendaftaran dengan <b>data lengkap</b></div></div>
            <div class="step"><div class="step-n">2</div><div class="step-t">Akun langsung aktif sebagai <b>Pembaca</b></div></div>
            <div class="step"><div class="step-n">3</div><div class="step-t">Browsing katalog dan <b>ajukan pinjaman</b> buku</div></div>
            <div class="step"><div class="step-n">4</div><div class="step-t">Request buku baru ke <b>admin</b> jika belum ada</div></div>
        </div>

        <div class="left-badge">
            <strong>💡 Catatan:</strong> Akun baru otomatis mendapat peran <strong>Pembaca</strong>. Untuk akses Admin, hubungi pengelola perpustakaan.
        </div>
    </div>

    <!-- Right -->
    <div class="right">
        <h3>Buat Akun Baru</h3>
        <p class="sub">Daftar gratis — hanya butuh beberapa detik ✨</p>

        <?php if ($error): ?>
        <div class="err-box"><i class="bi bi-exclamation-triangle-fill"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" id="frmDaftar" novalidate>
            <div class="row-fields">
                <div class="field-wrap">
                    <label class="field-label">Nama Lengkap <span style="color:#ef4444">*</span></label>
                    <div class="field-inner">
                        <i class="bi bi-person fi-ico"></i>
                        <input type="text" name="nama" placeholder="Nama lengkap Anda"
                               value="<?= htmlspecialchars($data['nama'] ?? '') ?>" required maxlength="100">
                    </div>
                </div>
                <div class="field-wrap">
                    <label class="field-label">Username <span style="color:#ef4444">*</span></label>
                    <div class="field-inner">
                        <i class="bi bi-at fi-ico"></i>
                        <input type="text" name="username" id="username" placeholder="min. 4 karakter"
                               value="<?= htmlspecialchars($data['username'] ?? '') ?>"
                               required minlength="4" maxlength="50" oninput="cekUser(this.value)">
                    </div>
                    <div id="userInfo" class="hint"></div>
                </div>
            </div>

            <div class="field-wrap">
                <label class="field-label">Email <span style="color:var(--muted);font-weight:400">(opsional)</span></label>
                <div class="field-inner">
                    <i class="bi bi-envelope fi-ico"></i>
                    <input type="email" name="email" placeholder="email@contoh.com"
                           value="<?= htmlspecialchars($data['email'] ?? '') ?>" maxlength="100">
                </div>
            </div>

            <div class="row-fields">
                <div class="field-wrap">
                    <label class="field-label">Password <span style="color:#ef4444">*</span></label>
                    <div class="field-inner">
                        <i class="bi bi-lock fi-ico"></i>
                        <input type="password" name="password" id="pwd" placeholder="min. 6 karakter"
                               required minlength="6" oninput="cekStrength(this.value);cekMatch()">
                        <button type="button" class="eye-btn" onclick="togglePwd('pwd','e1')"><i class="bi bi-eye" id="e1"></i></button>
                    </div>
                    <div class="strength-bar"><div class="strength-fill" id="sFill"></div></div>
                    <div id="sTxt" class="hint"></div>
                </div>
                <div class="field-wrap">
                    <label class="field-label">Konfirmasi Password <span style="color:#ef4444">*</span></label>
                    <div class="field-inner">
                        <i class="bi bi-lock-check fi-ico"></i>
                        <input type="password" name="konfirmasi" id="konfirm" placeholder="Ulangi password"
                               required oninput="cekMatch()">
                        <button type="button" class="eye-btn" onclick="togglePwd('konfirm','e2')"><i class="bi bi-eye" id="e2"></i></button>
                    </div>
                    <div id="matchTxt" class="hint"></div>
                </div>
            </div>

            <button type="submit" class="btn-submit" id="btnDaftar">
                <i class="bi bi-person-plus-fill me-2"></i>Buat Akun Sekarang
            </button>
        </form>

        <div class="divider">sudah punya akun?</div>
        <a href="login.php" class="btn-masuk">
            <i class="bi bi-box-arrow-in-right"></i>Masuk ke Akun
        </a>
    </div>
</div>

<script>
function togglePwd(id, ico) {
    const el = document.getElementById(id), ic = document.getElementById(ico);
    el.type = el.type==='password'?'text':'password';
    ic.className = el.type==='password'?'bi bi-eye':'bi bi-eye-slash';
}
function cekUser(v) {
    const el = document.getElementById('userInfo');
    if (!v) { el.textContent=''; return; }
    if (v.length < 4) el.innerHTML='<span style="color:#ef4444">❌ Minimal 4 karakter</span>';
    else if (!/^[a-zA-Z0-9_]+$/.test(v)) el.innerHTML='<span style="color:#ef4444">❌ Hanya huruf, angka, _</span>';
    else el.innerHTML='<span style="color:#22c55e">✅ Username valid</span>';
}
function cekStrength(v) {
    let s=0;
    if (v.length>=6) s++; if (v.length>=10) s++;
    if (/[A-Z]/.test(v)&&/[a-z]/.test(v)) s++;
    if (/[0-9]/.test(v)) s++; if (/[^A-Za-z0-9]/.test(v)) s++;
    const lvl=[{w:'20%',c:'#ef4444',t:'Sangat Lemah'},{w:'40%',c:'#f97316',t:'Lemah'},{w:'60%',c:'#eab308',t:'Cukup'},{w:'80%',c:'#22c55e',t:'Kuat'},{w:'100%',c:'#16a34a',t:'Sangat Kuat'}];
    const l=lvl[s-1]||lvl[0];
    const f=document.getElementById('sFill'), t=document.getElementById('sTxt');
    f.style.width=v?l.w:'0'; f.style.background=l.c;
    t.textContent=v?l.t:''; t.style.color=l.c;
}
function cekMatch() {
    const p=document.getElementById('pwd').value, k=document.getElementById('konfirm').value;
    const el=document.getElementById('matchTxt');
    if (!k) { el.textContent=''; return; }
    el.innerHTML = p===k?'<span style="color:#22c55e">✅ Password cocok</span>':'<span style="color:#ef4444">❌ Tidak cocok</span>';
}
document.getElementById('frmDaftar').addEventListener('submit', function(e) {
    const p=document.getElementById('pwd').value, k=document.getElementById('konfirm').value;
    if (p!==k) { e.preventDefault(); return; }
    const btn=document.getElementById('btnDaftar');
    btn.innerHTML='<span class="spinner-border spinner-border-sm me-2"></span>Membuat Akun...';
    btn.disabled=true;
});
</script>
</body>
</html>
