<?php
/**
 * Logika pendaftaran kunjungan yang dipakai bersama (resepsionis & pasien).
 * Melempar RuntimeException berisi pesan yang aman ditampilkan ke pengguna.
 * Mengembalikan nomor antrean yang didapat.
 */
function buat_pendaftaran(mysqli $conn, int $pasienId, int $dokterId, string $tanggal, ?string $keluhan, int $dibuatOleh): int {
    $tglObj = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$tglObj || $tglObj->format('Y-m-d') !== $tanggal) throw new RuntimeException('Tanggal kunjungan tidak valid.');
    if ($tanggal < date('Y-m-d')) throw new RuntimeException('Tanggal kunjungan tidak boleh sebelum hari ini.');
    if ($pasienId < 1 || $dokterId < 1) throw new RuntimeException('Pasien dan dokter wajib dipilih.');

    $hari = (int)$tglObj->format('N');

    try {
        $conn->begin_transaction();

        $c = $conn->prepare("SELECT id FROM pasien WHERE id = ?");
        $c->bind_param("i", $pasienId); $c->execute();
        if (!$c->get_result()->num_rows) throw new RuntimeException('Pasien tidak ditemukan.');

        $c = $conn->prepare("SELECT id FROM dokter WHERE id = ? AND aktif = 1");
        $c->bind_param("i", $dokterId); $c->execute();
        if (!$c->get_result()->num_rows) throw new RuntimeException('Dokter tidak ditemukan atau tidak aktif.');

        $js = $conn->prepare("SELECT id, kuota_pasien FROM jadwal_dokter
                              WHERE dokter_id = ? AND hari = ? AND aktif = 1 ORDER BY jam_mulai LIMIT 1");
        $js->bind_param("ii", $dokterId, $hari); $js->execute();
        $jadwal = $js->get_result()->fetch_assoc();
        if (!$jadwal) throw new RuntimeException('Dokter tidak memiliki jadwal praktik pada hari ' . NAMA_HARI[$hari] . '.');

        $lock = $conn->prepare("SELECT COALESCE(MAX(nomor_antrean), 0) AS maks, SUM(status <> 'batal') AS aktif_total
                                FROM pendaftaran WHERE dokter_id = ? AND tanggal_kunjungan = ? FOR UPDATE");
        $lock->bind_param("is", $dokterId, $tanggal); $lock->execute();
        $row = $lock->get_result()->fetch_assoc();
        $nomor = (int)$row['maks'] + 1;
        if ((int)($row['aktif_total'] ?? 0) >= (int)$jadwal['kuota_pasien']) {
            throw new RuntimeException('Kuota dokter pada tanggal tersebut sudah penuh (' . (int)$jadwal['kuota_pasien'] . ' pasien).');
        }

        $dup = $conn->prepare("SELECT nomor_antrean FROM pendaftaran
                               WHERE pasien_id = ? AND dokter_id = ? AND tanggal_kunjungan = ? AND status <> 'batal' LIMIT 1");
        $dup->bind_param("iis", $pasienId, $dokterId, $tanggal); $dup->execute();
        if ($d = $dup->get_result()->fetch_assoc()) {
            throw new RuntimeException('Pasien sudah terdaftar pada dokter dan tanggal ini (antrean #' . (int)$d['nomor_antrean'] . ').');
        }

        $keluhan = ($keluhan === null || trim($keluhan) === '') ? null : trim($keluhan);
        $jadwalId = (int)$jadwal['id'];
        $ins = $conn->prepare("INSERT INTO pendaftaran (pasien_id, dokter_id, jadwal_id, tanggal_kunjungan, nomor_antrean, keluhan_awal, dibuat_oleh)
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $ins->bind_param("iiisisi", $pasienId, $dokterId, $jadwalId, $tanggal, $nomor, $keluhan, $dibuatOleh);
        if (!$ins->execute()) throw new RuntimeException('Gagal menyimpan pendaftaran. Coba lagi.');

        $conn->commit();
        return $nomor;
    } catch (Throwable $ex) {
        @$conn->rollback();
        if ($ex instanceof RuntimeException) throw $ex;
        error_log('Pendaftaran gagal: ' . $ex->getMessage());
        throw new RuntimeException('Terjadi kesalahan pada server. Coba lagi.');
    }
}
