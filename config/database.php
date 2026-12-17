<?php

$host = "sql305.infinityfree.com";
$user = "if0_43711895";
$pass = "bdE7QyO6k1vdx";
$db   = "if0_43711895_sim_klinik";

mysqli_report(MYSQLI_REPORT_OFF);

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    error_log("Koneksi database gagal: " . $conn->connect_error);
    http_response_code(500);
    die("Koneksi database gagal. Periksa config/database.php.");
}

$conn->set_charset("utf8mb4");
