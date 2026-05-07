<?php
// ganti_password.php — dipanggil dari form di sidebar
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php'); exit;
}
require_once 'config/db.php';

$ref = $_SERVER['HTTP_REFERER'] ?? 'pages/dashboard.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old     = $_POST['old_pw']     ?? '';
    $new     = $_POST['new_pw']     ?? '';
    $confirm = $_POST['confirm_pw'] ?? '';

    // Validasi password lama
    $cek = dbFetchOne($conn,
        "SELECT id FROM tb_admin WHERE id=? AND password=MD5(?)",
        [$_SESSION['admin_id'], $old], 'is'
    );

    if (!$cek) {
        $_SESSION['pw_msg']  = 'Password lama salah.';
        $_SESSION['pw_type'] = 'error';
    } elseif ($new !== $confirm) {
        $_SESSION['pw_msg']  = 'Konfirmasi password tidak cocok.';
        $_SESSION['pw_type'] = 'error';
    } elseif (strlen($new) < 6) {
        $_SESSION['pw_msg']  = 'Password baru minimal 6 karakter.';
        $_SESSION['pw_type'] = 'error';
    } else {
        $stmt = $conn->prepare("UPDATE tb_admin SET password=MD5(?) WHERE id=?");
        $stmt->bind_param('si', $new, $_SESSION['admin_id']);
        $stmt->execute();
        $_SESSION['pw_msg']  = 'Password berhasil diubah.';
        $_SESSION['pw_type'] = 'success';
    }
}

header('Location: ' . $ref);
exit;
