<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: peminjaman.php'); exit; }

$id_user                 = (int)($_POST['id_user'] ?? 0);
$id_buku                 = (int)($_POST['id_buku'] ?? 0);
$tanggal_pinjam          = trim($_POST['tanggal_pinjam'] ?? '');
$tanggal_kembali_rencana = trim($_POST['tanggal_kembali_rencana'] ?? '');
$catatan                 = trim($_POST['catatan'] ?? '');

if (!$id_user || !$id_buku || !$tanggal_pinjam || !$tanggal_kembali_rencana) {
    setNotif('Semua field wajib diisi.','danger');
    header('Location: peminjaman.php'); exit;
}

// Cek stok
$cek = $koneksi->prepare("SELECT stok_tersedia, judul_buku FROM buku WHERE id_buku=?");
$cek->bind_param('i',$id_buku);
$cek->execute();
$buku = $cek->get_result()->fetch_assoc();
$cek->close();

if (!$buku || $buku['stok_tersedia'] < 1) {
    setNotif('Stok buku habis atau tidak tersedia.','danger');
    header('Location: peminjaman.php'); exit;
}

$koneksi->begin_transaction();
try {
    $ins = $koneksi->prepare(
        "INSERT INTO peminjaman (id_user,id_buku,tanggal_pinjam,tanggal_kembali_rencana,catatan,status)
         VALUES (?,?,?,?,?,'dipinjam')");
    $ins->bind_param('iisss',$id_user,$id_buku,$tanggal_pinjam,$tanggal_kembali_rencana,$catatan);
    $ins->execute();
    $ins->close();

    $upd = $koneksi->prepare("UPDATE buku SET stok_tersedia=stok_tersedia-1 WHERE id_buku=? AND stok_tersedia>0");
    $upd->bind_param('i',$id_buku);
    $upd->execute();
    if ($upd->affected_rows < 1) throw new Exception('Stok habis.');
    $upd->close();

    $koneksi->commit();
    setNotif("Peminjaman buku \"{$buku['judul_buku']}\" berhasil dicatat.", 'success');
} catch (Exception $e) {
    $koneksi->rollback();
    setNotif('Gagal: '.$e->getMessage(), 'danger');
}
header('Location: peminjaman.php');
exit;
