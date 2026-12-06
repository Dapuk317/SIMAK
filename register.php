<?php
require_once "config/database.php";
require_once "includes/auth.php";

if (is_logged_in()) {
    redirect_by_role($_SESSION['user']['role']);
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $tanggal = $_POST['tanggal_lahir'] ?: null;
    $gender = $_POST['jenis_kelamin'] ?? null;
    $telepon = trim($_POST['nomor_telepon'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '' || $username === '' || $password === '') {
        $error = "Nama, username, dan password wajib diisi.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok.";
    } elseif (!in_array($gender, ['L', 'P'], true)) {
        $error = "Pilih jenis kelamin.";
    } else {
        $cek = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $cek->bind_param("s", $username);
        $cek->execute();

        if ($cek->get_result()->num_rows > 0) {
            $error = "Username sudah digunakan.";
        } else {
            try {
                $conn->begin_transaction();

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "INSERT INTO users (nama_lengkap, username, password_hash, role, aktif)
                     VALUES (?, ?, ?, 'pasien', 1)"
                );
                $stmt->bind_param("sss", $nama, $username, $hash);
                $stmt->execute();

                $userId = $conn->insert_id;

                $nomorRM = 'RM' . date('ymdHis') . random_int(10, 99);

                $pasien = $conn->prepare(
                    "INSERT INTO pasien
                    (user_id, nomor_rm, nama_lengkap, tanggal_lahir,
                     jenis_kelamin, nomor_telepon, email, alamat)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $pasien->bind_param(
                    "isssssss",
                    $userId,
                    $nomorRM,
                    $nama,
                    $tanggal,
                    $gender,
                    $telepon,
                    $email,
                    $alamat
                );
                $pasien->execute();

                $conn->commit();

                header("Location: login.php?daftar=berhasil");
                exit;

            } catch (Throwable $e) {
                $conn->rollback();
                $error = "Registrasi gagal. Silakan coba kembali.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Pasien - SIMAK</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            padding: 30px 15px;
            font-family: Arial, sans-serif;
            background: #f3f6fb;
            color: #243247;
        }
        .container {
            max-width: 520px;
            margin: auto;
            padding: 30px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0,0,0,.07);
        }
        h2 { color: #17365d; margin-top: 0; }
        .subtitle { color: #718096; margin-bottom: 25px; }
        label {
            display: block;
            margin: 15px 0 7px;
            font-weight: bold;
            font-size: 14px;
        }
        input, select, textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #d8e0eb;
            border-radius: 7px;
            font-size: 14px;
        }
        textarea { resize: vertical; }
        button {
            width: 100%;
            margin-top: 22px;
            padding: 12px;
            border: 0;
            border-radius: 7px;
            background: #2878d0;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }
        .error {
            padding: 11px;
            background: #fee2e2;
            color: #991b1b;
            border-radius: 7px;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
        }
        a { color: #2878d0; text-decoration: none; }
    </style>
</head>
<body>
<div class="container">
    <h2>Registrasi Pasien</h2>
    <p class="subtitle">Buat akun untuk menggunakan layanan SIMAK.</p>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">
        <label>Nama Lengkap *</label>
        <input type="text" name="nama_lengkap"
               value="<?= htmlspecialchars($_POST['nama_lengkap'] ?? '') ?>"
               maxlength="120" required>

        <label>Username *</label>
        <input type="text" name="username"
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
               maxlength="50" required>

        <label>Password *</label>
        <input type="password" name="password" minlength="8" required>

        <label>Konfirmasi Password *</label>
        <input type="password" name="konfirmasi_password" minlength="8" required>

        <label>Tanggal Lahir</label>
        <input type="date" name="tanggal_lahir"
               value="<?= htmlspecialchars($_POST['tanggal_lahir'] ?? '') ?>">

        <label>Jenis Kelamin *</label>
        <select name="jenis_kelamin" required>
            <option value="">-- Pilih --</option>
            <option value="L">Laki-laki</option>
            <option value="P">Perempuan</option>
        </select>

        <label>Nomor Telepon</label>
        <input type="text" name="nomor_telepon" maxlength="25">

        <label>Email</label>
        <input type="email" name="email" maxlength="120">

        <label>Alamat</label>
        <textarea name="alamat" rows="3"></textarea>

        <button type="submit">Daftar Sekarang</button>
    </form>

    <div class="login-link">
        Sudah punya akun? <a href="login.php">Login di sini</a>
    </div>
</div>
</body>
</html>