<?php
/** Validasi input obat. Kembalikan [data|null, pesanError]. */
function validasi_obat(array $in, bool $denganStok): array {
    $kode  = trim($in['kode_obat'] ?? '');
    $nama  = trim($in['nama_obat'] ?? '');
    $satuan = trim($in['satuan'] ?? '');
    $sed   = trim($in['bentuk_sediaan'] ?? '');
    $harga = angka_input($in['harga_jual'] ?? '');
    $min   = angka_input($in['stok_minimum'] ?? '');
    $stok  = $denganStok ? angka_input($in['stok'] ?? '') : 0.0;
    $exp   = trim($in['tanggal_kedaluwarsa'] ?? '');

    if ($kode === '' || $nama === '' || $satuan === '') return [null, 'Kode, nama, dan satuan wajib diisi.'];
    if ($harga === null || $harga < 0) return [null, 'Harga jual harus berupa angka 0 atau lebih.'];
    if ($min === null || $min < 0)     return [null, 'Stok minimum harus berupa angka 0 atau lebih.'];
    if ($stok === null || $stok < 0)   return [null, 'Stok harus berupa angka 0 atau lebih.'];
    if ($exp !== '' && !tanggal_valid($exp)) return [null, 'Tanggal kedaluwarsa tidak valid.'];

    return [[
        'kode_obat' => $kode, 'nama_obat' => $nama, 'satuan' => $satuan,
        'bentuk_sediaan' => $sed === '' ? null : $sed,
        'harga_jual' => $harga, 'stok_minimum' => $min, 'stok' => $stok,
        'tanggal_kedaluwarsa' => $exp === '' ? null : $exp,
        'aktif' => (int)(($in['aktif'] ?? '1') === '1'),
    ], ''];
}
