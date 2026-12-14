<?php
/** Validasi + cek tumpang tindih. Kembalikan pesan error atau '' bila valid. */
function validasi_jadwal(mysqli $conn, array $in, int $dokterId, ?int $abaikanId): string {
    $hari = (int)($in['hari'] ?? 0);
    $mulai = $in['jam_mulai'] ?? ''; $selesai = $in['jam_selesai'] ?? '';
    $kuota = (int)($in['kuota_pasien'] ?? 0);
    if ($hari < 1 || $hari > 7) return 'Hari tidak valid.';
    if (!preg_match('/^\d{2}:\d{2}$/', $mulai) || !preg_match('/^\d{2}:\d{2}$/', $selesai)) return 'Format jam tidak valid.';
    if ($mulai >= $selesai) return 'Jam selesai harus setelah jam mulai.';
    if ($kuota < 1 || $kuota > 500) return 'Kuota harus antara 1 dan 500.';
    if (($in['aktif'] ?? '1') === '1') {
        $abaikan = (int)$abaikanId;
        $q = $conn->prepare("SELECT id FROM jadwal_dokter WHERE dokter_id=? AND hari=? AND aktif=1 AND id<>?
                             AND jam_mulai < ? AND jam_selesai > ? LIMIT 1");
        $m = $mulai . ':00'; $s = $selesai . ':00';
        $q->bind_param("iiiss", $dokterId, $hari, $abaikan, $s, $m);
        $q->execute();
        if ($q->get_result()->num_rows) return 'Jadwal bertabrakan dengan jadwal aktif lain pada hari yang sama.';
    }
    return '';
}
