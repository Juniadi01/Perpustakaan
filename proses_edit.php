<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: index.php'); exit; }

$id_buku       = (int)($_POST['id_buku'] ?? 0);
$foto_lama     = trim($_POST['foto_lama'] ?? '');
$kode_buku     = trim($_POST['kode_buku'] ?? '');
$judul_buku    = trim($_POST['judul_buku'] ?? '');
$penulis       = trim($_POST['penulis'] ?? '');
$penerbit      = trim($_POST['penerbit'] ?? '');
$tahun_terbit  = trim($_POST['tahun_terbit'] ?? '');
$kategori      = trim($_POST['kategori'] ?? '');
$jumlah_buku   = (int)($_POST['jumlah_buku'] ?? 0);
$tanggal_masuk = trim($_POST['tanggal_masuk'] ?? '');
$deskripsi     = trim($_POST['deskripsi'] ?? '');

$errors = [];
if (!$id_buku)         $errors[] = 'ID tidak valid.';
if (empty($kode_buku)) $errors[] = 'Kode buku wajib diisi.';
if (empty($judul_buku))$errors[] = 'Judul buku wajib diisi.';
if (empty($penulis))   $errors[] = 'Penulis wajib diisi.';

if (!empty($kode_buku) && $id_buku) {
    $chk = $koneksi->prepare("SELECT id_buku FROM buku WHERE kode_buku=? AND id_buku!=?");
    $chk->bind_param('si', $kode_buku, $id_buku);
    $chk->execute(); $chk->store_result();
    if ($chk->num_rows > 0) $errors[] = "Kode buku sudah dipakai buku lain.";
    $chk->close();
}

$foto_baru = $foto_lama;
$file_uploaded = false;

if (isset($_FILES['foto_sampul']) && $_FILES['foto_sampul']['error'] === UPLOAD_ERR_OK) {
    $file    = $_FILES['foto_sampul'];
    $allowed = ['image/jpeg','image/jpg','image/png'];
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $ext_map = ['image/jpeg'=>'jpg','image/jpg'=>'jpg','image/png'=>'png'];

    if (!in_array($mime, $allowed))        $errors[] = 'Format file tidak valid.';
    elseif ($file['size'] > 2*1024*1024)   $errors[] = 'Ukuran file > 2 MB.';
    else {
        $foto_baru = 'buku_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext_map[$mime];
        $dir = __DIR__.'/uploads/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        if (move_uploaded_file($file['tmp_name'], $dir.$foto_baru)) $file_uploaded = true;
        else { $errors[] = 'Gagal menyimpan foto.'; $foto_baru = $foto_lama; }
    }
}

if (!empty($errors)) {
    if ($file_uploaded) @unlink(__DIR__.'/uploads/'.$foto_baru);
    setNotif(implode(' ', $errors), 'danger');
    header("Location: edit.php?id=$id_buku");
    exit;
}

// Hitung stok tersedia (jumlah - sedang dipinjam)
$sDipinjam = mysqli_fetch_assoc(mysqli_query($koneksi,
    "SELECT COUNT(*) n FROM peminjaman WHERE id_buku=$id_buku AND status IN ('dipinjam','terlambat')"))['n'];
$stok = max(0, $jumlah_buku - (int)$sDipinjam);

$sql = "UPDATE buku SET kode_buku=?,judul_buku=?,penulis=?,penerbit=?,tahun_terbit=?,
        kategori=?,jumlah_buku=?,stok_tersedia=?,tanggal_masuk=?,deskripsi=?,foto_sampul=?
        WHERE id_buku=?";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param('ssssssiisssi',
    $kode_buku,$judul_buku,$penulis,$penerbit,$tahun_terbit,
    $kategori,$jumlah_buku,$stok,$tanggal_masuk,$deskripsi,$foto_baru,$id_buku);

if ($stmt->execute()) {
    if ($file_uploaded && $foto_lama && $foto_lama !== $foto_baru) @unlink(__DIR__.'/uploads/'.$foto_lama);
    setNotif("Buku \"$judul_buku\" berhasil diperbarui.", 'success');
    header('Location: index.php');
} else {
    if ($file_uploaded) @unlink(__DIR__.'/uploads/'.$foto_baru);
    setNotif('Gagal update: '.$stmt->error, 'danger');
    header("Location: edit.php?id=$id_buku");
}
$stmt->close();
exit;
