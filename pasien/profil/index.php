<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role('pasien');

$ps = current_pasien($conn);
$error = '';

if ($ps && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $telp  = trim($_POST['nomor_telepon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $gol   = strtoupper(trim($_POST['golongan_darah'] ?? ''));
    $kontak = trim($_POST['kontak_darurat'] ?? '');
    $telpD = trim($_POST['nomor_telepon_darurat'] ?? '');

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Format email tidak valid.';
    elseif ($gol !== '' && !in_array($gol, ['A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true)) $error = 'Golongan darah tidak valid.';
    elseif ($telp !== '' && !preg_match('/^[0-9+\-\s()]{6,25}$/', $telp)) $error = 'Nomor telepon tidak valid.';
    elseif ($telpD !== '' && !preg_match('/^[0-9+\-\s()]{6,25}$/', $telpD)) $error = 'Nomor telepon darurat tidak valid.';
    else {
        $n = fn($s) => $s === '' ? null : $s;
        [$telp, $email, $alamat, $gol, $kontak, $telpD] = [$n($telp), $n($email), $n($alamat), $n($gol), $n($kontak), $n($telpD)];
        $u = $conn->prepare("UPDATE pasien SET nomor_telepon=?, email=?, alamat=?, golongan_darah=?, kontak_darurat=?, nomor_telepon_darurat=? WHERE id=? AND user_id=?");
        $pid = (int)$ps['id']; $uid = (int)$_SESSION['user']['id'];
        $u->bind_param("ssssssii", $telp, $email, $alamat, $gol, $kontak, $telpD, $pid, $uid);
        $u->execute();
        flash_set('success', 'Profil berhasil diperbarui.');
        header("Location: index.php"); exit;
    }
    $ps = array_merge($ps, $_POST);
}

$pageTitle = 'Profil Saya';
$pageSubtitle = 'Data diri dan kontak';
require "../../includes/layout_start.php";
render_flash();
if (!$ps): ?>
    <div class="alert alert-error">Data pasien untuk akun ini tidak ditemukan. Hubungi resepsionis.</div>
<?php else: if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
<div class="dashboard-card">
    <h3>Data Pasien</h3>
    <p style="font-size:13px;line-height:1.9;margin:10px 0;">
        No. RM: <strong><?= e($ps['nomor_rm']) ?></strong><br>
        Nama: <strong><?= e($ps['nama_lengkap']) ?></strong><br>
        NIK: <?= e($ps['nik'] ?: '-') ?><br>
        Tanggal lahir: <?= e(tgl_id($ps['tanggal_lahir'])) ?> &middot;
        Jenis kelamin: <?= $ps['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($ps['jenis_kelamin'] === 'P' ? 'Perempuan' : '-') ?>
    </p>
    <p class="hint">Perubahan nama, NIK, atau tanggal lahir dilakukan melalui resepsionis.</p>
</div>
<div class="dashboard-card" style="margin-top:18px;">
    <h3>Ubah Kontak</h3>
    <form method="POST" style="margin-top:12px;">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label>Nomor telepon</label><input name="nomor_telepon" value="<?= e($ps['nomor_telepon']) ?>"></div>
            <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($ps['email']) ?>"></div>
            <div class="field"><label>Golongan darah</label><input name="golongan_darah" maxlength="3" value="<?= e($ps['golongan_darah']) ?>" placeholder="mis. O+"></div>
            <div class="field"><label>Kontak darurat (nama)</label><input name="kontak_darurat" value="<?= e($ps['kontak_darurat']) ?>"></div>
            <div class="field"><label>Telepon kontak darurat</label><input name="nomor_telepon_darurat" value="<?= e($ps['nomor_telepon_darurat']) ?>"></div>
            <div class="field full"><label>Alamat</label><textarea name="alamat" rows="3"><?= e($ps['alamat']) ?></textarea></div>
        </div>
        <button class="btn" style="margin-top:14px;">Simpan</button>
    </form>
</div>
<?php endif; require "../../includes/layout_end.php"; ?>
