-- =====================================================================
-- seed_data.sql - DATA MASTER AWAL (aman dijalankan di database berisi data)
-- Jalankan setelah struktur (sim_klinik.sql) diimpor, pada database yang dipilih.
-- Idempotent: tidak menimpa akun/pasien/dokter yang sudah ada.
-- Harga & stok obat serta tarif layanan di sini hanyalah NILAI CONTOH.
-- =====================================================================

-- Layanan (dilewati bila kode sudah ada)
INSERT IGNORE INTO `layanan` (`kode_layanan`, `nama_layanan`, `deskripsi`, `tarif`, `aktif`) VALUES
('LYN001', 'Konsultasi Dokter Umum', 'Pemeriksaan dan konsultasi dokter umum', 50000.00, 1),
('LYN002', 'Konsultasi Dokter Anak', 'Pemeriksaan dan konsultasi dokter anak', 75000.00, 1),
('LYN003', 'Perawatan Luka', 'Tindakan perawatan luka ringan', 40000.00, 1),
('LYN004', 'Injeksi', 'Tindakan penyuntikan', 25000.00, 1);

-- Jadwal contoh (Senin-Jumat 08:00-14:00, kuota 20) hanya untuk dokter aktif yang belum punya jadwal
INSERT INTO `jadwal_dokter` (`dokter_id`, `hari`, `jam_mulai`, `jam_selesai`, `kuota_pasien`, `aktif`)
SELECT d.id, h.hari, '08:00:00', '14:00:00', 20, 1
FROM `dokter` d
JOIN (SELECT 1 AS hari UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) h
WHERE d.aktif = 1
  AND NOT EXISTS (SELECT 1 FROM `jadwal_dokter` j WHERE j.dokter_id = d.id);

-- Harga & stok CONTOH hanya untuk obat yang masih bernilai nol (belum pernah diatur)
UPDATE `obat` SET `harga_jual` = 5000.00, `stok` = 100.00, `stok_minimum` = 20.00
WHERE `aktif` = 1 AND `harga_jual` = 0 AND `stok` = 0;
