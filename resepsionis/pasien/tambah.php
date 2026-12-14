<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role_any($allowedRoles ?? ['resepsionis']);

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
        $nomorRM = buat_nomor_rm($conn);

        $stmt = $conn->prepare("
            INSERT INTO pasien
            (nomor_rm, nik, nama_lengkap, tanggal_lahir,
             jenis_kelamin, nomor_telepon, email, alamat)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "ssssssss",
            $nomorRM,
            $nik,
            $nama,
            $tanggal,
            $jenis,
            $telepon,
            $email,
            $alamat
        );

        if ($stmt->execute()) {
            header("Location: index.php");
            exit;
        } else {
            $error = ($stmt->errno === 1062)
                ? 'NIK sudah terdaftar pada pasien lain.'
                : 'Gagal menyimpan pasien. Coba lagi.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Pasien - SIMAK</title>
    <link rel="stylesheet" href="../../assets/css/style.css">

    <style>
        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #dce2eb;
            border-radius: 8px;
            font-size: 14px;
        }

        .form-button {
            border: none;
            padding: 12px 20px;
            background: #2878d0;
            color: white;
            border-radius: 8px;
            cursor: pointer;
        }
    </style>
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
                    <h3>Tambah Pasien</h3>
                    <small>Formulir pendaftaran pasien baru</small>
                </div>
            </div>
        </header>

        <section class="content">

            <div class="dashboard-card">

                <h3>Informasi Pasien</h3>

                <?php if ($error): ?>
                    <p style="color:red;margin:15px 0;">
                        <?= htmlspecialchars($error) ?>
                    </p>
                <?php endif; ?>

                <form method="POST">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" required>
                    </div>

                    <div class="form-group">
                        <label>NIK</label>
                        <input type="text" name="nik" maxlength="20">
                    </div>

                    <div class="form-group">
                        <label>Tanggal Lahir</label>
                        <input type="date" name="tanggal_lahir">
                    </div>

                    <div class="form-group">
                        <label>Jenis Kelamin</label>
                        <select name="jenis_kelamin">
                            <option value="">Pilih jenis kelamin</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Nomor Telepon</label>
                        <input type="text" name="nomor_telepon">
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>

                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" rows="4"></textarea>
                    </div>

                    <button type="submit" class="form-button">
                        Simpan Pasien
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