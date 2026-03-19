<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekAdmin();


$id = (int)($_GET['id'] ?? 0);
if (!$id) { setNotif('ID tidak valid.','danger'); header('Location: index.php'); exit; }

$stmt = $koneksi->prepare("SELECT judul_buku, foto_sampul FROM buku WHERE id_buku=?");
$stmt->bind_param('i', $id);
$stmt->execute();
$buku = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$buku) { setNotif('Data tidak ditemukan.','danger'); header('Location: index.php'); exit; }

$del = $koneksi->prepare("DELETE FROM buku WHERE id_buku=?");
$del->bind_param('i', $id);

if ($del->execute()) {
    if (!empty($buku['foto_sampul'])) @unlink(__DIR__.'/uploads/'.$buku['foto_sampul']);
    setNotif("Buku \"{$buku['judul_buku']}\" berhasil dihapus.", 'success');
} else {
    setNotif('Gagal menghapus: '.$del->error, 'danger');
}
$del->close();
header('Location: index.php');
exit;
