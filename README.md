# SIMAK - Sistem Informasi Manajemen Klinik

PHP native + MySQL/MariaDB (mysqli). Alur: pendaftaran -> antrean -> pemeriksaan dokter (SOAP, ICD-10, resep)
-> penyerahan obat (stok berkurang) -> pembayaran kasir -> laporan.

## Cara menjalankan
1. Taruh folder proyek di `htdocs` (XAMPP) atau document root lain.
2. Buat database, mis. `sim_klinik` (collation utf8mb4), lalu impor **struktur**:
   `database/sim_klinik.sql` (berisi tabel + ±12 ribu kode ICD-10 + daftar obat).
3. Sesuaikan nama database & kredensial di `config/database.php`.
4. Impor data master awal: `database/seed_data.sql` (layanan, jadwal contoh, harga/stok obat contoh).
   Aman dijalankan di database yang sudah berisi data: tidak menimpa akun, pasien, atau dokter.
5. Impor tabel surat sakit: `database/surat_sakit.sql` (aman diulang).
6. Instalasi baru tanpa akun? Impor juga `database/seed_akun_contoh.sql` (password semua akun: `Klinik123!`,
   **wajib diganti**). Lewati langkah ini bila database Anda sudah punya akun.
7. Buka `/login.php`.

Catatan: harga obat, stok, tarif layanan, dan jadwal di seed hanya NILAI CONTOH.

## Peran & fitur
| Peran | Fitur |
|---|---|
| Resepsionis | Data pasien, pendaftaran kunjungan + nomor antrean (kuota & cek ganda), antrean, jadwal dokter |
| Dokter | Antrean (panggil / tidak hadir), pemeriksaan SOAP + tanda vital, diagnosis ICD-10, resep, finalisasi (membuat tagihan), rekam medis, telusur ICD-10, surat keterangan sakit (buat/ubah/cetak), cetak rekam medis dan resep |
| Apoteker | Data obat & penyesuaian stok, resep masuk, penyerahan obat (stok berkurang + masuk tagihan), riwayat |
| Kasir | Daftar tagihan, pembayaran (tunai/transfer/debit), struk cetak, riwayat transaksi + CSV |
| Pasien | Registrasi, daftar kunjungan mandiri (maks. 14 hari ke depan, maks. 3 pendaftaran aktif, bisa dibatalkan selama masih menunggu), profil (kontak), riwayat pendaftaran, pemeriksaan, pembayaran, cetak rekam medis miliknya, lihat dan cetak surat sakit miliknya |
| Admin | Pengguna, pasien, dokter, jadwal (anti-bentrok), obat, layanan, laporan + CSV, halaman log aktivitas (filter tanggal, pengguna, kata kunci) |

## Akun pasien
- Akun staf (admin, resepsionis, dokter, apoteker, kasir) dibuat admin. **Akun pasien hanya dibuat lewat halaman Registrasi** (`/register.php`);
  admin/seed tidak membuat akun pasien.
- Pasien yang pernah didaftarkan resepsionis di loket (belum punya akun) cukup registrasi dengan **NIK + tanggal lahir yang sama**;
  akunnya otomatis ditautkan ke data lama (nomor RM dan riwayat tetap utuh, tidak ada data ganda).
  Bila tanggal lahir tidak cocok, registrasi ditolak (mencegah pembajakan data).
- Pasien tanpa NIK tetap bisa registrasi; datanya dibuat baru.

## Aturan penting yang dijaga sistem
- Rekam medis yang sudah final tidak bisa diubah; dokter hanya melihat pasiennya sendiri.
- Tagihan baru bisa dibayar setelah resep diserahkan apoteker; penyerahan obat bersifat transaksi
  (stok tidak cukup = batal seluruhnya, tidak ada stok/tagihan yang setengah berubah).
- Semua form POST dilindungi token CSRF; password di-hash; query memakai prepared statement.
- Pasien hanya dapat membuka data miliknya sendiri.

- Akun yang dinonaktifkan atau diubah rolenya langsung berlaku pada request berikutnya (sesi dicabut otomatis).

## Keterbatasan yang diketahui
- Tagihan yang obatnya sudah diserahkan tidak bisa dibatalkan (belum ada pengembalian stok otomatis); ditolak dengan pesan jelas.
- Belum ada fitur lupa password mandiri; admin mereset lewat Data Pengguna.
- Belum ada notifikasi (SMS/WhatsApp/email) ke pasien.
