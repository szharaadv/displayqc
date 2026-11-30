-- Role baru: superadmin / admin / user (menggantikan admin / qc / operator / foreman).
-- Jalankan SETELAH config/foreman.sql:  mysql displayqc < config/roles.sql
--
-- Pemetaan otomatis (lalu atur manual lewat halaman Users):
--   admin            -> superadmin
--   foreman          -> admin      (kepala tim; anggotanya tetap lewat users.foreman_id)
--   qc, operator     -> user
--
-- Hanya mengubah kolom users.role — tidak ada data lain yang dihapus/diubah.
-- Aman dijalankan ulang: langkah admin->superadmin hanya jalan selama masih ada
-- role lama (qc/operator/foreman), jadi admin baru tidak ikut naik jadi superadmin.

-- 1) Sementara izinkan role lama + baru sekaligus.
ALTER TABLE `users`
  MODIFY `role` enum('admin','operator','qc','foreman','superadmin','user') NOT NULL;

-- 2) Pindahkan nilai (urutan penting: admin dulu, baru foreman -> admin).
UPDATE `users` SET `role` = 'superadmin'
WHERE `role` = 'admin'
  AND (SELECT n FROM (SELECT COUNT(*) AS n FROM `users` WHERE `role` IN ('qc','operator','foreman')) AS lama) > 0;
UPDATE `users` SET `role` = 'admin' WHERE `role` = 'foreman';
UPDATE `users` SET `role` = 'user'  WHERE `role` IN ('qc', 'operator');

-- 3) Kunci ke 3 role baru.
ALTER TABLE `users`
  MODIFY `role` enum('superadmin','admin','user') NOT NULL DEFAULT 'user';

-- 4) Akun terkunci: tidak bisa dihapus, diturunkan role-nya, atau dinonaktifkan
--    lewat halaman Users (dicek di admin/users_action.php). Hanya bisa diubah lewat SQL.
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `dikunci` tinyint(1) NOT NULL DEFAULT 0 AFTER `status`;

-- Superadmin utama: arra (NIK 2026001). Kalau NIK-nya berbeda di server, sesuaikan.
UPDATE `users` SET `role` = 'superadmin', `status` = 1, `dikunci` = 1 WHERE `nik` = '2026001';
