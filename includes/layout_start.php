<?php
/**
 * Pembuka layout halaman (sidebar + topbar).
 * Variabel yang harus diset sebelum require:
 *   $pageTitle, $pageSubtitle (opsional)
 * Pemanggil juga harus sudah memanggil require_role() dan mengisi $user.
 */
$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'SIMAK') ?> - SIMAK</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<div class="layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="main">

        <header class="topbar">
            <div class="topbar-left">
                <button class="toggle-btn" id="toggleSidebar">☰</button>
                <div>
                    <h3><?= e($pageTitle ?? '') ?></h3>
                    <small><?= e($pageSubtitle ?? 'Sistem Informasi Manajemen Klinik') ?></small>
                </div>
            </div>

            <div class="profile">
                <div class="profile-avatar">
                    <?= e(strtoupper(substr($user['nama_lengkap'], 0, 1))) ?>
                </div>
                <div class="profile-info">
                    <strong><?= e($user['nama_lengkap']) ?></strong>
                    <small><?= e(ucfirst($user['role'])) ?></small>
                </div>
            </div>
        </header>

        <section class="content">
