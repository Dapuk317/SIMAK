<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('admin');

$error = '';
$f = ['nama_lengkap' => '', 'username' => '', 'spesialisasi' => 'Dokter Umum', 'nomor_sip' => '', 'nomor_telepon' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($f['nama_lengkap'] === '' || $f['username'] === '' || $f['spesialisasi'] === '') $error = 'Nama, username, dan spesialisasi wajib diisi.';
    elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $f['username'])) $error = 'Username 3-50 karakter: huruf, angka, titik, atau garis bawah.';
    elseif (strlen($pass) < 8) $error = 'Password minimal 8 karakter.';
    elseif ($pass !== ($_POST['password2'] ?? '')) $error = 'Konfirmasi password tidak sama.';
    else {
        $conn->begin_transaction();
        try {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $u = $conn->prepare("INSERT INTO users (nama_lengkap, username, password_hash, role) VALUES (?,?,?, 'dokter')");
            $u->bind_param("sss", $f['nama_lengkap'], $f['username'], $hash);
            if (!$u->execute()) throw new RuntimeException($u->errno === 1062 ? 'Username sudah dipakai.' : 'Gagal membuat akun.');
            $uid = $conn->insert_id;

            $sip = $f['nomor_sip'] === '' ? null : $f['nomor_sip'];
            $tel = $f['nomor_telepon'] === '' ? null : $f['nomor_telepon'];
            $d = $conn->prepare("INSERT INTO dokter (user_id, nomor_sip, nama_lengkap, spesialisasi, nomor_telepon) VALUES (?,?,?,?,?)");
            $d->bind_param("issss", $uid, $sip, $f['nama_lengkap'], $f['spesialisasi'], $tel);
            if (!$d->execute()) throw new RuntimeException($d->errno === 1062 ? 'Nomor SIP sudah terdaftar.' : 'Gagal menyimpan profil dokter.');

            $conn->commit();
            log_aktivitas($conn, 'Tambah dokter', 'dokter', $conn->insert_id, $f['nama_lengkap']);
            flash_set('success', 'Dokter berhasil ditambahkan. Atur jadwal praktiknya di menu Jadwal Dokter.');
            header("Location: index.php"); exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Terjadi kesalahan pada server.';
        }
    }
}

$pageTitle = 'Tambah Dokter';
$pageSubtitle = 'Membuat akun login sekaligus profil dokter';
require "../../includes/layout_start.php";
if ($error) echo '<div class="alert alert-error">' . e($error) . '</div>';
?>
<div class="dashboard-card"><form method="POST"><?= csrf_field() ?>
    <div class="form-grid">
        <div class="field"><label>Nama lengkap *</label><input name="nama_lengkap" required value="<?= e($f['nama_lengkap']) ?>"></div>
        <div class="field"><label>Spesialisasi *</label><input name="spesialisasi" required value="<?= e($f['spesialisasi']) ?>" placeholder="Dokter Umum / Dokter Anak ..."></div>
        <div class="field"><label>Nomor SIP</label><input name="nomor_sip" value="<?= e($f['nomor_sip']) ?>"></div>
        <div class="field"><label>Telepon</label><input name="nomor_telepon" value="<?= e($f['nomor_telepon']) ?>"></div>
        <div class="field"><label>Username login *</label><input name="username" required value="<?= e($f['username']) ?>"></div>
        <div class="field"></div>
        <div class="field"><label>Password * (min. 8 karakter)</label><input type="password" name="password" required autocomplete="new-password"></div>
        <div class="field"><label>Ulangi password *</label><input type="password" name="password2" required autocomplete="new-password"></div>
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;"><button class="btn">Simpan</button><a class="btn btn-secondary" href="index.php">Batal</a></div>
</form></div>
<?php require "../../includes/layout_end.php"; ?>
