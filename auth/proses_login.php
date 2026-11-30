<?php
session_start();
include '../config/koneksi.php';
include '../config/csrf.php';
include '../config/auth.php';
/** @var mysqli $conn */

csrfVerify();

$nik      = trim($_POST['nik']      ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($nik) || empty($password)) {
    header("Location: login.php?error=1");
    exit;
}

$nik_esc = mysqli_real_escape_string($conn, $nik);
$query   = mysqli_query($conn, "SELECT * FROM users WHERE nik='$nik_esc' AND status=1 LIMIT 1");
$user    = mysqli_fetch_assoc($query);

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['id']   = $user['id'];
    $_SESSION['nik']  = $user['nik'];
    $_SESSION['nama'] = $user['nama'];
    $_SESSION['role'] = $user['role'];

    // Role di luar superadmin/admin/user (mis. database belum dimigrasi config/roles.sql)
    // tidak boleh masuk — kalau dibiarkan, tiap halaman akan menolaknya.
    if (!isset(QC_ROLES[$user['role']])) {
        $_SESSION = [];
        header("Location: login.php?error=role");
        exit;
    }
    header('Location: ' . qcBeranda());
    exit;
} else {
    header("Location: login.php?error=1");
    exit;
}
?>