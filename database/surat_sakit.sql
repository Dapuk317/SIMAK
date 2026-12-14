-- =====================================================================
-- surat_sakit.sql - tabel surat keterangan sakit
-- Jalankan setelah sim_klinik.sql diimpor, pada database yang dipilih.
-- Aman dijalankan berulang kali.
-- Satu rekam medis memiliki paling banyak satu surat sakit.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `surat_sakit` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `rekam_medis_id` bigint(20) UNSIGNED NOT NULL,
  `dokter_id` bigint(20) UNSIGNED NOT NULL,
  `nomor_surat` varchar(40) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `lama_hari` smallint(5) UNSIGNED NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_surat_rm` (`rekam_medis_id`),
  UNIQUE KEY `uq_surat_nomor` (`nomor_surat`),
  KEY `idx_surat_dokter` (`dokter_id`),
  CONSTRAINT `fk_surat_rm` FOREIGN KEY (`rekam_medis_id`) REFERENCES `rekam_medis` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_surat_dokter` FOREIGN KEY (`dokter_id`) REFERENCES `dokter` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
