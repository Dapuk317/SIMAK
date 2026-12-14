<?php
/**
 * Fungsi bantu umum. Dimuat otomatis oleh includes/auth.php.
 */

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function tgl_id($tanggal, $denganJam = false) {
    if (!$tanggal) return '-';
    $t = strtotime($tanggal);
    if (!$t) return '-';
    return date($denganJam ? 'd-m-Y H:i' : 'd-m-Y', $t);
}

/** Validasi string tanggal Y-m-d; kembalikan string itu atau $default. */
function tanggal_valid($str, $default = null) {
    $d = DateTime::createFromFormat('Y-m-d', (string)$str);
    return ($d && $d->format('Y-m-d') === $str) ? $str : $default;
}

/** Catat aktivitas penting ke tabel log_aktivitas (gagal log tidak boleh mengganggu proses). */
function log_aktivitas($conn, $aktivitas, $tabel = null, $dataId = null, $keterangan = null) {
    $uid = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
    $ip  = $_SERVER['REMOTE_ADDR'] ?? null;
    $stmt = $conn->prepare(
        "INSERT INTO log_aktivitas (user_id, aktivitas, nama_tabel, data_id, keterangan, ip_address)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    if ($stmt) {
        $stmt->bind_param("ississ", $uid, $aktivitas, $tabel, $dataId, $keterangan, $ip);
        @$stmt->execute();
    }
}

/** ID dokter milik user yang login (0 bila bukan dokter / tidak ada profil). */
function current_dokter_id($conn) {
    static $cache = null;
    if ($cache !== null) return $cache;
    $uid = (int)($_SESSION['user']['id'] ?? 0);
    $stmt = $conn->prepare("SELECT id FROM dokter WHERE user_id = ? AND aktif = 1 LIMIT 1");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    $r = $stmt->get_result()->fetch_assoc();
    return $cache = (int)($r['id'] ?? 0);
}

/** Baris pasien milik user yang login (atau null). */
function current_pasien($conn) {
    static $cache = false;
    if ($cache !== false) return $cache;
    $uid = (int)($_SESSION['user']['id'] ?? 0);
    $stmt = $conn->prepare("SELECT * FROM pasien WHERE user_id = ? LIMIT 1");
    $stmt->bind_param("i", $uid);
    $stmt->execute();
    return $cache = ($stmt->get_result()->fetch_assoc() ?: null);
}

function render_flash() {
    $f = flash_get();
    if ($f) {
        echo '<div class="alert alert-' . e($f['type']) . '">' . e($f['message']) . '</div>';
    }
}

function label_status_pendaftaran($s) {
    $m = ['menunggu' => 'Menunggu', 'dipanggil' => 'Dipanggil', 'diperiksa' => 'Diperiksa',
          'selesai' => 'Selesai', 'batal' => 'Batal'];
    return $m[$s] ?? $s;
}

function badge($teks, $kelas) {
    return '<span class="status status-' . e($kelas) . '">' . e($teks) . '</span>';
}

function badge_pembayaran($s) {
    $m = ['belum_bayar' => ['Belum Bayar', 'menunggu'], 'lunas' => ['Lunas', 'selesai'],
          'dibatalkan' => ['Dibatalkan', 'batal']];
    [$t, $k] = $m[$s] ?? [$s, 'menunggu'];
    return badge($t, $k);
}

function badge_resep($s) {
    $m = ['dibuat' => ['Dibuat', 'menunggu'], 'diproses' => ['Diproses', 'dipanggil'],
          'diserahkan' => ['Diserahkan', 'selesai'], 'dibatalkan' => ['Dibatalkan', 'batal']];
    [$t, $k] = $m[$s] ?? [$s, 'menunggu'];
    return badge($t, $k);
}

const NAMA_HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis',
                   5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

/** Bentuk nomor angka dari input desimal (koma/titik) -> float atau null. */
function angka_input($v) {
    $v = trim((string)$v);
    if ($v === '') return null;
    $v = str_replace(',', '.', $v);
    return is_numeric($v) ? (float)$v : null;
}

/** Potong teks dengan elipsis tanpa bergantung pada ekstensi mbstring. */
function potong($teks, $maks) {
    $teks = (string)$teks;
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($teks, 0, $maks, '…');
    }
    return strlen($teks) > $maks ? substr($teks, 0, $maks - 3) . '...' : $teks;
}

/** Nomor rekam medis unik (RM + tanggal + angka acak); dicek ke database agar tidak bentrok. */
function buat_nomor_rm(mysqli $conn): string {
    $q = $conn->prepare("SELECT 1 FROM pasien WHERE nomor_rm = ? LIMIT 1");
    for ($i = 0; $i < 10; $i++) {
        $rm = 'RM' . date('ymd') . random_int(10000, 99999);
        $q->bind_param("s", $rm);
        $q->execute();
        if (!$q->get_result()->num_rows) return $rm;
    }
    throw new RuntimeException('Gagal membuat nomor rekam medis. Coba lagi.');
}
