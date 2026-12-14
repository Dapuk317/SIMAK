<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $conn->prepare("SELECT d.*, u.username FROM dokter d JOIN users u ON u.id = d.user_id WHERE d.id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$d = $stmt->get_result()->fetch_assoc();
if (!$id || !$d) { http_response_code(404); exit("Dokter tidak ditemukan."); }

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $spes = trim($_POST['spesialisasi'] ?? '');
    $sip  = trim($_POST['nomor_sip'] ?? ''); $sip = $sip === '' ? null : $sip;
    $tel  = trim($_POST['nomor_telepon'] ?? ''); $tel = $tel === '' ? null : $tel;
    $aktif = ($_POST['aktif'] ?? '1') === '1' ? 1 : 0;
    $pass = $_POST['password'] ?? '';

    if ($nama === '' || $spes === '') $error = 'Nama dan spesialisasi wajib diisi.';
    elseif ($pass !== '' && strlen($pass) < 8) $error = 'Password baru minimal 8 karakter.';
    elseif ($pass !== '' && $pass !== ($_POST['password2'] ?? '')) $error = 'Konfirmasi password tidak sama.';
    else {
        $conn->begin_transaction();
        try {
            $q = $conn->prepare("UPDATE dokter SET nama_lengkap=?, spesialisasi=?, nomor_sip=?, nomor_telepon=?, aktif=? WHERE id=?");
            $q->bind_param("ssssii", $nama, $spes, $sip, $tel, $aktif, $id);
            if (!$q->execute()) throw new RuntimeException($q->errno === 1062 ? 'Nomor SIP sudah terdaftar.' : 'Gagal menyimpan.');
            if ($pass !== '') {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $u = $conn->prepare("UPDATE users SET nama_lengkap=?, aktif=?, password_hash=? WHERE id=?");
                $u->bind_param("sisi", $nama, $aktif, $hash, $d['user_id']);
            } else {
                $u = $conn->prepare("UPDATE users SET nama_lengkap=?, aktif=? WHERE id=?");
                $u->bind_param("sii", $nama, $aktif, $d['user_id']);
            }
            $u->execute();
            $conn->commit();
            log_aktivitas($conn, 'Ubah dokter', 'dokter', $id, $nama);
            flash_set('success', 'Data dokter diperbarui.');
            header("Location: index.php"); exit;
        } catch (Throwable $ex) {
            $conn->rollback();
            $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Terjadi kesalahan pada server.';
        }
    }
    $d = array_merge($d, ['nama_lengkap' => $nama, 'spesialisasi' => $spes, 'nomor_sip' => $sip, 'nomor_telepon' => $tel, 'aktif' => $aktif]);
}

$pageTitle = 'Edit Dokter';
$pageSubtitle = $d['username'];
require "../../includes/layout_start.php";
if ($error) echo '<div class="alert alert-error">' . e($error) . '</div>';
?>
<div class="dashboard-card"><form method="POST"><?= csrf_field() ?>
    <div class="form-grid">
        <div class="field"><label>Nama lengkap *</label><input name="nama_lengkap" required value="<?= e($d['nama_lengkap']) ?>"></div>
        <div class="field"><label>Spesialisasi *</label><input name="spesialisasi" required value="<?= e($d['spesialisasi']) ?>"></div>
        <div class="field"><label>Nomor SIP</label><input name="nomor_sip" value="<?= e($d['nomor_sip']) ?>"></div>
        <div class="field"><label>Telepon</label><input name="nomor_telepon" value="<?= e($d['nomor_telepon']) ?>"></div>
        <div class="field"><label>Status</label><select name="aktif">
            <option value="1" <?= $d['aktif'] ? 'selected' : '' ?>>Aktif</option><option value="0" <?= !$d['aktif'] ? 'selected' : '' ?>>Nonaktif</option></select></div>
        <div class="field"></div>
        <div class="field"><label>Password baru (kosongkan bila tidak diubah)</label><input type="password" name="password" autocomplete="new-password"></div>
        <div class="field"><label>Ulangi password baru</label><input type="password" name="password2" autocomplete="new-password"></div>
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;"><button class="btn">Simpan</button><a class="btn btn-secondary" href="index.php">Batal</a></div>
</form></div>
<?php require "../../includes/layout_end.php"; ?>
