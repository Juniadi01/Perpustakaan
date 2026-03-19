<?php
if (session_status() === PHP_SESSION_NONE) session_start();

function cekLogin() {
    if (!isset($_SESSION['id_user'])) {
        header('Location: login.php');
        exit;
    }
}

function cekAdmin() {
    cekLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

function isAdmin(): bool {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function namaUser(): string {
    return htmlspecialchars($_SESSION['nama'] ?? 'User');
}

function setNotif(string $msg, string $status = 'success'): void {
    $_SESSION['notif']  = $msg;
    $_SESSION['status'] = $status;
}

function getNotif(): array {
    $n = ['msg' => $_SESSION['notif'] ?? '', 'status' => $_SESSION['status'] ?? ''];
    unset($_SESSION['notif'], $_SESSION['status']);
    return $n;
}
