<?php
/**
 * Role & hak akses — SATU sumber untuk semua halaman.
 *
 *   superadmin -> semua halaman (panel manager, Users, tim, layar QC)
 *   admin      -> panel manager + tim sendiri (tanpa Users, tanpa layar QC)
 *   user       -> layar QC: Create Order, Order Request, Main Display
 *
 * Halaman memanggil qcWajib(QC_PANEL) / qcWajib(QC_LANTAI) / qcWajib(['superadmin'])
 * setelah session_start(). Semua halaman ada 1 level di bawah root, kecuali
 * menu.php (root) yang memakai qcBeranda('').
 */

const QC_ROLES = ['superadmin' => 'Superadmin', 'admin' => 'Admin', 'user' => 'User'];
const QC_PANEL  = ['superadmin', 'admin'];   // panel manager & halaman tim
const QC_LANTAI = ['superadmin', 'user'];    // layar QC / order

function qcPeran(): string {
    return $_SESSION['role'] ?? '';
}

function qcBoleh(array $roles): bool {
    return isset($_SESSION['id']) && in_array(qcPeran(), $roles, true);
}

/** Halaman awal tiap role (relatif terhadap $root). */
function qcBeranda(string $root = '../'): string {
    return $root . (qcPeran() === 'admin' ? 'admin/dashboard.php' : 'menu.php');
}

/**
 * Berhenti kalau belum login atau role tidak diizinkan. Sesi dengan role lama
 * (qc/foreman/operator dari sebelum migrasi config/roles.sql) dipaksa login ulang.
 */
function qcWajib(array $roles, string $root = '../'): void {
    if (!isset($_SESSION['id']) || !isset(QC_ROLES[qcPeran()])) {
        $_SESSION = [];
        header('Location: ' . $root . 'auth/login.php');
        exit;
    }
    if (!in_array(qcPeran(), $roles, true)) {
        header('Location: ' . qcBeranda($root));
        exit;
    }
}
