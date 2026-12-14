<?php

$host = "localhost";
$user = "root";
$pass = "";
$db   = "sim_klinik"; // ganti bila nama database Anda berbeda

mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    error_log("Koneksi database gagal: " . $conn->connect_error);
    http_response_code(500);
    die("Koneksi database gagal. Periksa config/database.php.");
}

$conn->set_charset("utf8mb4");
