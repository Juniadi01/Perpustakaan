<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: tambah.php'); exit; }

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
if (empty($kode_buku))  $errors[] = 'Kode buku wajib diisi.';
if (empty($judul_buku)) $errors[] = 'Judul buku wajib diisi.';
if (empty($penulis))    $errors[] = 'Penulis wajib diisi.';

// Cek kode duplikat
if (!empty($kode_buku)) {
    $chk = $koneksi->prepare("SELECT id_buku FROM buku WHERE kode_buku=?");
    $chk->bind_param('s', $kode_buku);
    $chk->execute(); $chk->store_result();
    if ($chk->num_rows > 0) $errors[] = "Kode buku \"$kode_buku\" sudah terdaftar.";
    $chk->close();
}

// Upload foto
$foto_sampul = '';
if (!isset($_FILES['foto_sampul']) || $_FILES['foto_sampul']['error'] === UPLOAD_ERR_NO_FILE) {
    $errors[] = 'Foto sampul wajib diupload.';
} elseif ($_FILES['foto_sampul']['error'] === UPLOAD_ERR_OK) {
    $file    = $_FILES['foto_sampul'];
    $allowed = ['image/jpeg','image/jpg','image/png'];
    $finfo   = finfo_open(FILEINFO_MIME_TYPE);
    $mime    = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $ext_map = ['image/jpeg'=>'jpg','image/jpg'=>'jpg','image/png'=>'png'];

    if (!in_array($mime, $allowed))        $errors[] = 'Format file tidak valid (JPG/PNG).';
    elseif ($file['size'] > 2*1024*1024)   $errors[] = 'Ukuran file melebihi 2 MB.';
    else {
        $foto_sampul = 'buku_'.time().'_'.bin2hex(random_bytes(4)).'.'.$ext_map[$mime];
        $dir = __DIR__.'/uploads/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        if (!move_uploaded_file($file['tmp_name'], $dir.$foto_sampul)) {
            $errors[] = 'Gagal menyimpan foto. Periksa permission folder uploads/.';
            $foto_sampul = '';
        }
    }
}

if (!empty($errors)) {
    setNotif(implode(' ', $errors), 'danger');
    header('Location: tambah.php');
    exit;
}

// INSERT — 10 variabel: s s s s s s i s s s
$sql = "INSERT INTO buku (kode_buku,judul_buku,penulis,penerbit,tahun_terbit,kategori,jumlah_buku,stok_tersedia,tanggal_masuk,deskripsi,foto_sampul)
        VALUES (?,?,?,?,?,?,?,?,?,?,?)";
$stmt = $koneksi->prepare($sql);
$stmt->bind_param('ssssssiisss',
    $kode_buku, $judul_buku, $penulis, $penerbit,
    $tahun_terbit, $kategori, $jumlah_buku, $jumlah_buku,
    $tanggal_masuk, $deskripsi, $foto_sampul
);

if ($stmt->execute()) {
    setNotif("Buku \"$judul_buku\" berhasil ditambahkan!", 'success');
} else {
    if ($foto_sampul && file_exists(__DIR__.'/uploads/'.$foto_sampul)) unlink(__DIR__.'/uploads/'.$foto_sampul);
    setNotif('Gagal menyimpan: '.$stmt->error, 'danger');
}
$stmt->close();
header('Location: index.php');
exit;
