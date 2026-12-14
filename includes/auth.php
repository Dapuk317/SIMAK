<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * URL dasar proyek (mis. "/SIMAK" bila di htdocs/SIMAK, atau "" bila di root).
 * Dihitung dari lokasi folder proyek terhadap DOCUMENT_ROOT.
 */
if (!defined('BASE_URL')) {
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $proyek  = realpath(__DIR__ . '/..') ?: '';
    $base    = '';

    if ($docRoot !== '' && strpos($proyek, $docRoot) === 0) {
        $base = str_replace('\\', '/', substr($proyek, strlen($docRoot)));
    }

    define('BASE_URL', rtrim($base, '/'));
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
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
        redirect(BASE_URL . "/login.php");
    }

    // Validasi ulang akun di database (sekali per request): akun yang dinonaktifkan
    // langsung kehilangan akses, dan perubahan role langsung berlaku.
    global $conn;
    static $sudahDicek = false;

    if (!$sudahDicek && isset($conn) && $conn instanceof mysqli) {
        $sudahDicek = true;
        $uid = (int)$_SESSION['user']['id'];
        $q = $conn->prepare("SELECT aktif, role FROM users WHERE id = ?");
        if ($q) {
            $q->bind_param("i", $uid);
            $q->execute();
            $r = $q->get_result()->fetch_assoc();

            if (!$r || (int)$r['aktif'] !== 1) {
                $_SESSION = [];
                session_destroy();
                redirect(BASE_URL . "/login.php?sesi=berakhir");
            }
            if ($r['role'] !== $_SESSION['user']['role']) {
                $_SESSION['user']['role'] = $r['role'];
            }
        }
    }
}

function require_role($role) {
    require_login();

    if ($_SESSION['user']['role'] !== $role) {
        http_response_code(403);
        exit("403 - Kamu tidak memiliki akses ke halaman ini.");
    }
}

/** Izinkan salah satu dari beberapa role. */
function require_role_any(array $roles) {
    require_login();

    if (!in_array($_SESSION['user']['role'], $roles, true)) {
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
        redirect(BASE_URL . '/' . $pages[$role]);
    }

    redirect(BASE_URL . '/login.php');
}

/* ---------- CSRF ---------- */

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid() {
    $kirim = $_POST['csrf_token'] ?? '';
    return is_string($kirim)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $kirim);
}

/** Hentikan request POST bila token CSRF tidak valid. */
function csrf_require() {
    if (!csrf_valid()) {
        http_response_code(419);
        exit("Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.");
    }
}

/** Simpan pesan sekali-tampil (flash) lintas redirect. */
function flash_set($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

require_once __DIR__ . '/helpers.php';
