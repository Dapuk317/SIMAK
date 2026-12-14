<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('admin');

$error = '';
$f = ['nama_lengkap' => '', 'username' => '', 'role' => 'resepsionis'];
$boleh = ['admin', 'resepsionis', 'apoteker', 'kasir'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $f['nama_lengkap'] = trim($_POST['nama_lengkap'] ?? '');
    $f['username'] = trim($_POST['username'] ?? '');
    $f['role'] = $_POST['role'] ?? '';
    $pass = $_POST['password'] ?? '';

    if ($f['nama_lengkap'] === '' || $f['username'] === '') $error = 'Nama dan username wajib diisi.';
    elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $f['username'])) $error = 'Username 3-50 karakter: huruf, angka, titik, atau garis bawah.';
    elseif (!in_array($f['role'], $boleh, true)) $error = 'Role tidak valid.';
    elseif (strlen($pass) < 8) $error = 'Password minimal 8 karakter.';
    elseif ($pass !== ($_POST['password2'] ?? '')) $error = 'Konfirmasi password tidak sama.';
    else {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (nama_lengkap, username, password_hash, role) VALUES (?,?,?,?)");
        $stmt->bind_param("ssss", $f['nama_lengkap'], $f['username'], $hash, $f['role']);
        if ($stmt->execute()) {
            log_aktivitas($conn, 'Tambah pengguna', 'users', $conn->insert_id, $f['username'] . ' (' . $f['role'] . ')');
            flash_set('success', 'Pengguna berhasil ditambahkan.');
            header("Location: index.php"); exit;
        }
        $error = $stmt->errno === 1062 ? 'Username sudah dipakai.' : 'Gagal menyimpan pengguna.';
    }
}

$pageTitle = 'Tambah Staf';
$pageSubtitle = 'Akun admin, resepsionis, apoteker, atau kasir';
require "../../includes/layout_start.php";
if ($error) echo '<div class="alert alert-error">' . e($error) . '</div>';
?>
<div class="dashboard-card"><form method="POST"><?= csrf_field() ?>
    <div class="form-grid">
        <div class="field"><label>Nama lengkap *</label><input name="nama_lengkap" required value="<?= e($f['nama_lengkap']) ?>"></div>
        <div class="field"><label>Username *</label><input name="username" required value="<?= e($f['username']) ?>"></div>
        <div class="field"><label>Role *</label><select name="role">
            <?php foreach ($boleh as $r): ?><option value="<?= e($r) ?>" <?= $f['role'] === $r ? 'selected' : '' ?>><?= e(ucfirst($r)) ?></option><?php endforeach; ?></select></div>
        <div class="field"></div>
        <div class="field"><label>Password * (min. 8 karakter)</label><input type="password" name="password" required autocomplete="new-password"></div>
        <div class="field"><label>Ulangi password *</label><input type="password" name="password2" required autocomplete="new-password"></div>
    </div>
    <div style="margin-top:16px;display:flex;gap:10px;"><button class="btn">Simpan</button><a class="btn btn-secondary" href="index.php">Batal</a></div>
</form></div>
<?php require "../../includes/layout_end.php"; ?>
