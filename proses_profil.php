<?php
require_once 'koneksi.php';
require_once 'auth.php';
cekLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: profil.php'); exit; }

$nama     = trim($_POST['nama'] ?? '');
$email    = trim($_POST['email'] ?? '');
$foto_lama = trim($_POST['foto_lama'] ?? '');
$id       = $_SESSION['id_user'];

if (empty($nama)) { setNotif('Nama wajib diisi.','danger'); header('Location: profil.php'); exit; }

// Upload foto
$foto_baru = $foto_lama;
if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
    $file = $_FILES['foto_profil'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    $ext_map = ['image/jpeg'=>'jpg','image/jpg'=>'jpg','image/png'=>'png'];

    if (in_array($mime, array_keys($ext_map)) && $file['size'] <= 2*1024*1024) {
        $foto_baru = 'profil_'.$id.'_'.time().'.'.$ext_map[$mime];
        $dir = __DIR__.'/uploads/profil/';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        if (move_uploaded_file($file['tmp_name'], $dir.$foto_baru)) {
            if ($foto_lama && $foto_lama !== $foto_baru && file_exists($dir.$foto_lama)) @unlink($dir.$foto_lama);
        } else { $foto_baru = $foto_lama; }
    }
}

$stmt = $koneksi->prepare("UPDATE users SET nama=?, email=?, foto_profil=? WHERE id_user=?");
$stmt->bind_param('sssi', $nama, $email, $foto_baru, $id);
if ($stmt->execute()) {
    $_SESSION['nama'] = $nama;
    $_SESSION['foto'] = $foto_baru;
    setNotif('Profil berhasil diperbarui.', 'success');
} else {
    setNotif('Gagal memperbarui profil.', 'danger');
}
$stmt->close();
header('Location: profil.php');
exit;
