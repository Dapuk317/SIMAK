<?php

require_once "config/database.php";
require_once "includes/auth.php";

if (is_logged_in()) {
    redirect_by_role($_SESSION['user']['role']);
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        "SELECT id, nama_lengkap, username,
            password_hash, role, aktif
            FROM users
            WHERE username = ?
            LIMIT 1"
    );

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (
        $user &&
        $user['aktif'] == 1 &&
        password_verify($password, $user['password_hash'])
    ) {

        session_regenerate_id(true);

        unset($user['password_hash']);
        unset($user['aktif']);

        $_SESSION['user'] = $user;

        $conn->query(
            "UPDATE users
                SET terakhir_login = NOW()
                WHERE id = " . (int)$user['id']
        );

        redirect_by_role($user['role']);

    } else {
        $error = "Username atau password salah!";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login SIMAK</title>
    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f1f5f9;
        }

        .login-box {
            background: white;
            width: 360px;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 5px 25px #00000012;
        }

        h2 {
            color: #17365d;
            text-align: center;
            margin-bottom: 8px;
        }

        p {
            color: #64748b;
            text-align: center;
            font-size: 14px;
        }

        label {
            display: block;
            margin-top: 18px;
            font-size: 14px;
        }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 7px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
        }

        button {
            width: 100%;
            padding: 12px;
            margin-top: 25px;
            background: #17365d;
            color: white;
            border: none;
            border-radius: 7px;
            cursor: pointer;
        }

        button:hover {
            background: #2878d0;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 10px;
            border-radius: 6px;
            font-size: 13px;
        }
    </style>
</head>

<body>

<div class="login-box">

    <h2>SIMAK</h2>
    <p>Sistem Informasi Manajemen Klinik</p>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['daftar']) && $_GET['daftar'] === 'berhasil'): ?>
    <p style="color: green;">
        Registrasi berhasil! Silakan login menggunakan akun Anda.
        <?php if (isset($_GET['tertaut'])): ?><br>Akun Anda telah ditautkan ke riwayat pasien yang sudah ada.<?php endif; ?>
    </p>
    <?php endif; ?>

    <?php if (isset($_GET['sesi']) && $_GET['sesi'] === 'berakhir'): ?>
    <p style="color: #b42318;">
        Sesi Anda telah berakhir atau akun dinonaktifkan. Silakan masuk kembali.
    </p>
    <?php endif; ?>

    <form method="POST">

        <label>Username</label>
        <input type="text" name="username" required
            autocomplete="username">

        <label>Password</label>
        <input type="password" name="password" required
            autocomplete="current-password">

        <button type="submit">Login</button>

    </form>

    <p style="text-align:center; margin-top:20px;">
    Belum punya akun?
    <a href="register.php">Daftar sebagai pasien</a>
    </p>

</div>

</body>
</html>