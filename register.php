<?php
require_once "config/database.php";
require_once "includes/auth.php";

if (is_logged_in()) {
    redirect_by_role($_SESSION['user']['role']);
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();

    $nama       = trim($_POST['nama_lengkap'] ?? '');
    $username   = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';
    $tanggal    = trim($_POST['tanggal_lahir'] ?? '');
    $gender     = $_POST['jenis_kelamin'] ?? null;
    $nik        = preg_replace('/\s+/', '', $_POST['nik'] ?? '');
    $telepon    = trim($_POST['nomor_telepon'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $alamat     = trim($_POST['alamat'] ?? '');

    $nz = fn($v) => ($v === '' || $v === null) ? null : $v;

    if ($nama === '' || $username === '' || $password === '') {
        $error = "Nama, username, dan password wajib diisi.";
    } elseif (!preg_match('/^[A-Za-z0-9_.]{3,50}$/', $username)) {
        $error = "Username 3-50 karakter: huruf, angka, titik, atau garis bawah.";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter.";
    } elseif ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak cocok.";
    } elseif (!in_array($gender, ['L', 'P'], true)) {
        $error = "Pilih jenis kelamin.";
    } elseif (!tanggal_valid($tanggal) || $tanggal > date('Y-m-d') || $tanggal < '1900-01-01') {
        $error = "Tanggal lahir wajib diisi dengan benar.";
    } elseif ($nik !== '' && !preg_match('/^\d{16}$/', $nik)) {
        $error = "NIK harus 16 digit angka (kosongkan bila tidak ada).";
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif ($telepon !== '' && !preg_match('/^[0-9+\-\s()]{6,25}$/', $telepon)) {
        $error = "Nomor telepon tidak valid.";
    } else {
        try {
            $conn->begin_transaction();

            $cek = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $cek->bind_param("s", $username);
            $cek->execute();
            if ($cek->get_result()->num_rows > 0) {
                throw new RuntimeException("Username sudah digunakan.");
            }

            // Bila NIK sudah ada sebagai pasien yang didaftarkan di loket, tautkan akun ke data itu
            // (supaya riwayat medis tidak terpecah). Wajib cocok tanggal lahir.
            $pasienLama = null;
            if ($nik !== '') {
                $q = $conn->prepare("SELECT id, user_id, nama_lengkap, tanggal_lahir FROM pasien WHERE nik = ? FOR UPDATE");
                $q->bind_param("s", $nik);
                $q->execute();
                $pasienLama = $q->get_result()->fetch_assoc();

                if ($pasienLama) {
                    if (!empty($pasienLama['user_id'])) {
                        throw new RuntimeException("NIK ini sudah terhubung ke sebuah akun. Silakan login, atau hubungi resepsionis.");
                    }
                    if ($pasienLama['tanggal_lahir'] !== $tanggal) {
                        throw new RuntimeException("Data tidak cocok dengan catatan pasien yang ada. Hubungi resepsionis untuk verifikasi.");
                    }
                }
            }

            $namaAkun = $pasienLama ? $pasienLama['nama_lengkap'] : $nama;
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO users (nama_lengkap, username, password_hash, role, aktif)
                 VALUES (?, ?, ?, 'pasien', 1)"
            );
            $stmt->bind_param("sss", $namaAkun, $username, $hash);
            $stmt->execute();
            $userId = $conn->insert_id;

            $tel = $nz($telepon); $mail = $nz($email); $alm = $nz($alamat);

            if ($pasienLama) {
                // Tautkan; lengkapi kontak hanya bila di catatan lama masih kosong
                $pid = (int)$pasienLama['id'];
                $u = $conn->prepare(
                    "UPDATE pasien SET user_id = ?,
                        jenis_kelamin = COALESCE(jenis_kelamin, ?),
                        nomor_telepon = COALESCE(NULLIF(nomor_telepon, ''), ?),
                        email = COALESCE(NULLIF(email, ''), ?),
                        alamat = COALESCE(NULLIF(alamat, ''), ?)
                     WHERE id = ? AND user_id IS NULL"
                );
                $u->bind_param("issssi", $userId, $gender, $tel, $mail, $alm, $pid);
                $u->execute();
                if ($u->affected_rows < 1) {
                    throw new RuntimeException("Data pasien tidak dapat ditautkan. Hubungi resepsionis.");
                }
            } else {
                $nomorRM = buat_nomor_rm($conn);
                $nikDb = $nz($nik);
                $p = $conn->prepare(
                    "INSERT INTO pasien
                     (user_id, nomor_rm, nik, nama_lengkap, tanggal_lahir, jenis_kelamin, nomor_telepon, email, alamat)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $p->bind_param("issssssss", $userId, $nomorRM, $nikDb, $nama, $tanggal, $gender, $tel, $mail, $alm);
                $p->execute();
            }

            $conn->commit();
            log_aktivitas($conn, $pasienLama ? 'Registrasi pasien (menautkan data lama)' : 'Registrasi pasien', 'users', $userId, $username);

            header("Location: login.php?daftar=berhasil" . ($pasienLama ? "&tertaut=1" : ""));
            exit;

        } catch (Throwable $e) {
            $conn->rollback();
            if ($e instanceof RuntimeException) {
                $error = $e->getMessage();
            } else {
                error_log("Registrasi gagal: " . $e->getMessage());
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
        <?= csrf_field() ?>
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

        <label>Tanggal Lahir *</label>
        <input type="date" name="tanggal_lahir" max="<?= date('Y-m-d') ?>"
               value="<?= htmlspecialchars($_POST['tanggal_lahir'] ?? '') ?>" required>

        <label>NIK (16 digit)</label>
        <input type="text" name="nik" maxlength="16" inputmode="numeric"
               value="<?= htmlspecialchars($_POST['nik'] ?? '') ?>">
        <small style="display:block;margin:-8px 0 14px;color:#8492a6;font-size:12px;">
            Isi bila pernah berobat di klinik ini, agar riwayat Anda tersambung ke akun.
        </small>

        <label>Jenis Kelamin *</label>
        <select name="jenis_kelamin" required>
            <option value="">-- Pilih --</option>
            <option value="L" <?= ($_POST['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
            <option value="P" <?= ($_POST['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan</option>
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