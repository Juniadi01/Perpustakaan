<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: peminjaman.php'); exit; }

$id_pinjam             = (int)($_POST['id_pinjam'] ?? 0);
$tanggal_kembali_aktual = trim($_POST['tanggal_kembali_aktual'] ?? date('Y-m-d'));

if (!$id_pinjam) { setNotif('ID tidak valid.','danger'); header('Location: peminjaman.php'); exit; }

// Ambil data peminjaman
$stmt = $koneksi->prepare(
    "SELECT p.*, b.judul_buku FROM peminjaman p JOIN buku b ON p.id_buku=b.id_buku WHERE p.id_pinjam=?");
$stmt->bind_param('i',$id_pinjam);
$stmt->execute();
$pinjam = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pinjam || $pinjam['status'] === 'dikembalikan') {
    setNotif('Data tidak valid atau sudah dikembalikan.','danger');
    header('Location: peminjaman.php'); exit;
}

// Hitung denda
$rencana = new DateTime($pinjam['tanggal_kembali_rencana']);
$aktual  = new DateTime($tanggal_kembali_aktual);
$selisih = max(0, $aktual->diff($rencana)->days * ($aktual > $rencana ? 1 : -1));
// simpler:
$diff_days = max(0, (int)((strtotime($tanggal_kembali_aktual) - strtotime($pinjam['tanggal_kembali_rencana'])) / 86400));
$denda = $diff_days * DENDA_PER_HARI;

$koneksi->begin_transaction();
try {
    $upd = $koneksi->prepare(
        "UPDATE peminjaman SET status='dikembalikan', tanggal_kembali_aktual=?, denda=? WHERE id_pinjam=?");
    $upd->bind_param('sdi',$tanggal_kembali_aktual,$denda,$id_pinjam);
    $upd->execute();
    $upd->close();

    $stk = $koneksi->prepare("UPDATE buku SET stok_tersedia=stok_tersedia+1 WHERE id_buku=?");
    $stk->bind_param('i',$pinjam['id_buku']);
    $stk->execute();
    $stk->close();

    $koneksi->commit();
    $msg = "Buku \"{$pinjam['judul_buku']}\" berhasil dikembalikan.";
    if ($denda > 0) $msg .= " Denda: Rp ".number_format($denda,0,',','.');
    setNotif($msg, 'success');
} catch (Exception $e) {
    $koneksi->rollback();
    setNotif('Gagal: '.$e->getMessage(), 'danger');
}
header('Location: peminjaman.php');
exit;
