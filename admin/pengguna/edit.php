<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('admin');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$u = $stmt->get_result()->fetch_assoc();
if (!$id || !$u) { http_response_code(404); exit("Pengguna tidak ditemukan."); }

$self = ((int)$u['id'] === (int)$_SESSION['user']['id']);
$roleTetap = in_array($u['role'], ['dokter', 'pasien'], true);   // role dokter/pasien terikat data profil
$boleh = ['admin', 'resepsionis', 'apoteker', 'kasir'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $nama  = trim($_POST['nama_lengkap'] ?? '');
    $aktif = ($_POST['aktif'] ?? '1') === '1' ? 1 : 0;
    $role  = $roleTetap ? $u['role'] : ($_POST['role'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($self && (!$aktif || $role !== 'admin')) $error = 'Anda tidak dapat menonaktifkan atau menurunkan role akun Anda sendiri.';
    elseif ($nama === '') $error = 'Nama wajib diisi.';
    elseif (!$roleTetap && !in_array($role, $boleh, true)) $error = 'Role tidak valid.';
    elseif ($pass !== '' && strlen($pass) < 8) $error = 'Password baru minimal 8 karakter.';
    elseif ($pass !== '' && $pass !== ($_POST['password2'] ?? '')) $error = 'Konfirmasi password tidak sama.';
    else {
        // jangan sampai tidak ada admin aktif
        if ($u['role'] === 'admin' && (!$aktif || $role !== 'admin')) {
            $c = $conn->query("SELECT COUNT(*) n FROM users WHERE role='admin' AND aktif=1 AND id <> " . (int)$id)->fetch_assoc();
            if ((int)$c['n'] < 1) $error = 'Harus tersisa minimal satu admin aktif.';
        }
    }

    if (!$error) {
        $conn->begin_transaction();
        try {
            if ($pass !== '') {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $q = $conn->prepare("UPDATE users SET nama_lengkap=?, role=?, aktif=?, password_hash=? WHERE id=?");
                $q->bind_param("ssisi", $nama, $role, $aktif, $hash, $id);
            } else {
                $q = $conn->prepare("UPDATE users SET nama_lengkap=?, role=?, aktif=? WHERE id=?");
                $q->bind_param("ssii", $nama, $role, $aktif, $id);
            }
            $q->execute();
            if ($u['role'] === 'dokter') {   // sinkron ke profil dokter
                $d = $conn->prepare("UPDATE dokter SET nama_lengkap=?, aktif=? WHERE user_id=?");
                $d->bind_param("sii", $nama, $aktif, $id); $d->execute();
            }
            if ($u['role'] === 'pasien') {
                $d = $conn->prepare("UPDATE pasien SET nama_lengkap=? WHERE user_id=?");
                $d->bind_param("si", $nama, $id); $d->execute();
            }
            $conn->commit();
            log_aktivitas($conn, 'Ubah pengguna', 'users', $id, $u['username'] . ($pass !== '' ? ' (reset password)' : ''));
            flash_set('success', 'Pengguna diperbarui.');
            header("Location: index.php"); exit;
        } catch (Throwable $ex) {
            $conn->rollback(); error_log($ex->getMessage()); $error = 'Gagal menyimpan perubahan.';
        }
    }
    $u['nama_lengkap'] = $nama; $u['aktif'] = $aktif; if (!$roleTetap) $u['role'] = $role;
}

$pageTitle = 'Edit Pengguna';
$pageSubtitle = $u['username'];
require "../../includes/layout_start.php";
if ($error) echo '<div class="alert alert-error">' . e($error) . '</div>';
?>
<div class="dashboard-card"><form method="POST"><?= csrf_field() ?>
    <div class="form-grid">
        <div class="field"><label>Username</label><input value="<?= e($u['username']) ?>" disabled></div>
        <div class="field"><label>Nama lengkap *</label><input name="nama_lengkap" required value="<?= e($u['nama_lengkap']) ?>"></div>
        <div class="field"><label>Role</label>
            <?php if ($roleTetap): ?><input value="<?= e(ucfirst($u['role'])) ?>" disabled>
            <?php else: ?><select name="role"><?php foreach ($boleh as $r): ?>
                <option value="<?= e($r) ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option><?php endforeach; ?></select><?php endif; ?></div>
        <div class="field"><label>Status</label><select name="aktif">
            <option value="1" <?= $u['aktif'] ? 'selected' : '' ?>>Aktif</option><option value="0" <?= !$u['aktif'] ? 'selected' : '' ?>>Nonaktif</option></select></div>
        <div class="field"><label>Password baru (kosongkan bila tidak diubah)</label><input type="password" name="password" autocomplete="new-password"></div>
        <div class="field"><label>Ulangi password baru</label><input type="password" name="password2" autocomplete="new-password"></div>
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;"><button class="btn">Simpan</button><a class="btn btn-secondary" href="index.php">Batal</a></div>
</form></div>
<?php require "../../includes/layout_end.php"; ?>
