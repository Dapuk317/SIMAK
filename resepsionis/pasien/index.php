<?php
require_once "../../config/database.php";
require_once "../../includes/auth.php";

require_role_any($allowedRoles ?? ['resepsionis']);

$cari = trim($_GET['cari'] ?? '');

if ($cari !== '') {
    $stmt = $conn->prepare("
        SELECT *
        FROM pasien
        WHERE nama_lengkap LIKE ?
           OR nomor_rm LIKE ?
        ORDER BY id DESC
    ");

    $keyword = "%{$cari}%";
    $stmt->bind_param("ss", $keyword, $keyword);
    $stmt->execute();

    $pasien = $stmt->get_result();
} else {
    $pasien = $conn->query("
        SELECT *
        FROM pasien
        ORDER BY id DESC
    ");
}

$user = $_SESSION['user'];
$flash = flash_get();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pasien - SIMAK</title>
    <link rel="stylesheet" href="../../assets/css/style.css">

    <style>
        .action-button {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 7px;
            background: #2878d0;
            color: white;
            text-decoration: none;
            font-size: 12px;
        }

        .delete-button {
            background: #dc3545;
        }

        .search-form {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            margin-bottom: 20px;
        }

        .search-form input {
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 8px;
            width: 280px;
        }

        .search-form button {
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            background: #17365d;
            color: white;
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
                    <h3>Data Pasien</h3>
                    <small>Manajemen data pasien klinik</small>
                </div>
            </div>

            <div class="profile">
                <div class="profile-avatar">
                    <?= strtoupper(substr($user['nama_lengkap'], 0, 1)) ?>
                </div>
                <div class="profile-info">
                    <strong><?= htmlspecialchars($user['nama_lengkap']) ?></strong>
                    <small>Resepsionis</small>
                </div>
            </div>
        </header>

        <section class="content">

            <div class="welcome">
                <h2>Data Pasien</h2>
                <p>Kelola informasi pasien yang terdaftar di SIMAK.</p>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
            <?php endif; ?>

            <div class="dashboard-card">

                <a href="tambah.php" class="action-button">
                    + Tambah Pasien
                </a>

                <form method="GET" class="search-form">
                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari nama atau nomor RM..."
                        value="<?= htmlspecialchars($cari) ?>"
                    >
                    <button type="submit">Cari</button>
                </form>

                <div class="table-wrapper">
                    <table class="dashboard-table">
                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>No. RM</th>
                                <th>Nama Pasien</th>
                                <th>Jenis Kelamin</th>
                                <th>No. Telepon</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if ($pasien && $pasien->num_rows > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($row = $pasien->fetch_assoc()): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>

                                        <td>
                                            <?= htmlspecialchars($row['nomor_rm']) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['nama_lengkap']) ?>
                                            <?php if (empty($row['user_id'])): ?>
                                                <br><small style="color:#8492a6;">Belum punya akun</small>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?= $row['jenis_kelamin'] === 'L'
                                                ? 'Laki-laki'
                                                : ($row['jenis_kelamin'] === 'P' ? 'Perempuan' : '-') ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars($row['nomor_telepon'] ?? '-') ?>
                                        </td>

                                        <td>
                                            <?php if ($_SESSION['user']['role'] === 'resepsionis'): ?>
                                                <a class="action-button"
                                                    href="../pendaftaran/tambah.php?pasien_id=<?= (int)$row['id'] ?>">
                                                    Daftarkan
                                                </a>
                                            <?php endif; ?>
                                            <a class="action-button"
                                                href="edit.php?id=<?= (int)$row['id'] ?>">
                                                Edit
                                            </a>

                                            <form action="hapus.php" method="POST" style="display:inline;">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                                <button type="submit"
                                                class="action-button delete-button"
                                                onclick="return confirm('Yakin ingin menghapus pasien ini?')">
                                                Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>

                            <?php else: ?>
                                <tr>
                                    <td colspan="6">Data pasien belum tersedia.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>

        </section>

    </main>
</div>

<script src="../../assets/js/app.js"></script>

</body>
</html>