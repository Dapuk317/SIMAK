<?php
/** Validasi input layanan: kembalikan [data|null, error]. */
function validasi_layanan(array $in): array {
    $kode = trim($in['kode_layanan'] ?? ''); $nama = trim($in['nama_layanan'] ?? '');
    $tarif = angka_input($in['tarif'] ?? ''); $desk = trim($in['deskripsi'] ?? '');
    if ($kode === '' || $nama === '') return [null, 'Kode dan nama layanan wajib diisi.'];
    if ($tarif === null || $tarif < 0) return [null, 'Tarif harus berupa angka 0 atau lebih.'];
    return [['kode' => $kode, 'nama' => $nama, 'tarif' => $tarif, 'desk' => $desk === '' ? null : $desk,
             'aktif' => ($in['aktif'] ?? '1') === '1' ? 1 : 0], ''];
}
