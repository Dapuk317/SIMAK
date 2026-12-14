<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role_any($allowedRoles ?? ['resepsionis']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM pasien WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

$pasien = $stmt->get_result()->fetch_assoc();

if (!$pasien) {
    die("Data pasien tidak ditemukan.");
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_require();

    $nama = trim($_POST['nama_lengkap'] ?? '');
    $nik = trim($_POST['nik'] ?? '');
    $nik = ($nik === '') ? null : $nik;
    $tanggal = ($_POST['tanggal_lahir'] ?? '') ?: null;
    $jenis = ($_POST['jenis_kelamin'] ?? '') ?: null;
    $telepon = trim($_POST['nomor_telepon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '') {
        $error = 'Nama pasien wajib diisi.';
    } elseif ($nik !== null && !preg_match('/^\d{16}$/', $nik)) {
        $error = 'NIK harus 16 digit angka (kosongkan bila tidak ada).';
    } else {
        $update = $conn->prepare("
            UPDATE pasien
            SET nama_lengkap = ?,
                nik = ?,
                tanggal_lahir = ?,
                jenis_kelamin = ?,
                nomor_telepon = ?,
                email = ?,
                alamat = ?
            WHERE id = ?
        ");

        $update->bind_param(
            "sssssssi",
            $nama,
            $nik,
            $tanggal,
            $jenis,
            $telepon,
            $email,
            $alamat,
            $id
        );

        if ($update->execute()) {
            header("Location: index.php");
            exit;
        } else {
            $error = ($update->errno === 1062)
                ? 'NIK sudah terdaftar pada pasien lain.'
                : 'Gagal memperbarui data pasien.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pasien - SIMAK</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<div class="layout">

    <?php
    $roleKey = 'resepsionis';
    require_once "../../includes/sidebar.php";
    ?>

    <main class="main">

        <header class="topbar">
            <div class="topbar-left">
                <button class="toggle-btn" id="toggleSidebar">☰</button>
                <div>
                    <h3>Edit Data Pasien</h3>
                    <small>Perbarui informasi pasien</small>
                </div>
            </div>
        </header>

        <section class="content">

            <div class="dashboard-card">

                <h3>Nomor RM: <?= htmlspecialchars($pasien['nomor_rm']) ?></h3>

                <?php if ($error): ?>
                    <p style="color:red;margin:15px 0;">
                        <?= htmlspecialchars($error) ?>
                    </p>
                <?php endif; ?>

                <form method="POST">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap"
                               value="<?= htmlspecialchars($pasien['nama_lengkap']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>NIK</label>
                        <input type="text" name="nik"
                               value="<?= htmlspecialchars($pasien['nik'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir"
                               value="<?= htmlspecialchars($pasien['tanggal_lahir'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Jenis Kelamin</label>
                        <select name="jenis_kelamin">
                            <option value="">Pilih jenis kelamin</option>
                            <option value="L" <?= $pasien['jenis_kelamin'] === 'L' ? 'selected' : '' ?>>
                                Laki-laki
                            </option>
                            <option value="P" <?= $pasien['jenis_kelamin'] === 'P' ? 'selected' : '' ?>>
                                Perempuan
                            </option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Nomor Telepon</label>
                        <input type="text" name="nomor_telepon"
                               value="<?= htmlspecialchars($pasien['nomor_telepon'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email"
                               value="<?= htmlspecialchars($pasien['email'] ?? '') ?>">
                    </div>

                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" rows="4"><?= htmlspecialchars($pasien['alamat'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="form-button">
                        Simpan Perubahan
                    </button>

                    <a href="index.php" class="action-button">
                        Kembali
                    </a>

                </form>

            </div>

        </section>

    </main>
</div>

<script src="../../assets/js/app.js"></script>

</body>
</html>