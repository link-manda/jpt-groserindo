<?php
// File: config/database.php
// Berkas ini berisi konfigurasi untuk koneksi ke database MySQL.
// Nilai dapat dioverride lewat environment variable (DB_HOST, DB_NAME, DB_USER, DB_PASS).

$host = getenv('DB_HOST') ?: '127.0.0.1';
$db_name = getenv('DB_NAME') ?: 'db_jpt_grosir';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASS') !== false ? getenv('DB_PASS') : '';

try {
    // Membuat koneksi menggunakan PDO (PHP Data Objects)
    $pdo = new PDO("mysql:host={$host};dbname={$db_name};charset=utf8mb4", $username, $password);

    // Mengatur mode error PDO ke exception untuk penanganan error yang lebih baik
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    // Jika koneksi gagal, tampilkan pesan error dan hentikan skrip
    die("Koneksi ke database gagal: " . $e->getMessage());
}
