<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

function is_logged_in() {
    return isset($_SESSION['user']);
}

function require_login() {
    if (!is_logged_in()) {
        redirect("../login.php");
    }
}

function require_role($role) {
    require_login();

    if ($_SESSION['user']['role'] !== $role) {
        http_response_code(403);
        exit("403 - Kamu tidak memiliki akses ke halaman ini.");
    }
}

function redirect_by_role($role) {
    $pages = [
        'admin'       => 'admin/index.php',
        'resepsionis' => 'resepsionis/index.php',
        'dokter'      => 'dokter/index.php',
        'apoteker'    => 'apoteker/index.php',
        'kasir'       => 'kasir/index.php',
        'pasien'      => 'pasien/index.php'
    ];

    if (isset($pages[$role])) {
        redirect($pages[$role]);
    }

    redirect('login.php');
}