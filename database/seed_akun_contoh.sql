-- =====================================================================
-- seed_akun_contoh.sql - AKUN CONTOH UNTUK INSTALASI BARU (OPSIONAL)
-- Tidak perlu dijalankan bila database Anda sudah punya akun.
-- INSERT IGNORE: username yang sudah ada TIDAK ditimpa.
-- Password semua akun: Klinik123!   (WAJIB diganti sebelum dipakai sungguhan)
-- =====================================================================
INSERT IGNORE INTO `users` (`nama_lengkap`, `username`, `password_hash`, `role`, `aktif`) VALUES
('Administrator SIMAK', 'admin', '$2y$10$IxAf41TS7X4VzToeVzR7bOdf7mvActmODI2jhozzVWlP0BUfmnJ4O', 'admin', 1),
('Resepsionis SIMAK', 'resepsionis', '$2y$10$IxAf41TS7X4VzToeVzR7bOdf7mvActmODI2jhozzVWlP0BUfmnJ4O', 'resepsionis', 1),
('Dokter SIMAK', 'dokter', '$2y$10$IxAf41TS7X4VzToeVzR7bOdf7mvActmODI2jhozzVWlP0BUfmnJ4O', 'dokter', 1),
('Apoteker SIMAK', 'apoteker', '$2y$10$IxAf41TS7X4VzToeVzR7bOdf7mvActmODI2jhozzVWlP0BUfmnJ4O', 'apoteker', 1),
('Kasir SIMAK', 'kasir', '$2y$10$IxAf41TS7X4VzToeVzR7bOdf7mvActmODI2jhozzVWlP0BUfmnJ4O', 'kasir', 1);

-- Profil dokter untuk akun dengan role dokter yang belum punya profil
INSERT INTO `dokter` (`user_id`, `nama_lengkap`, `spesialisasi`, `aktif`)
SELECT u.id, u.nama_lengkap, 'Dokter Umum', 1 FROM `users` u
WHERE u.role = 'dokter' AND NOT EXISTS (SELECT 1 FROM `dokter` d WHERE d.user_id = u.id);
