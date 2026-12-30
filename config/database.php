<?php
/**
 * Koneksi MySQLi terpusat untuk aplikasi SPMB.
 */

require_once __DIR__ . '/config.php';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    die('Koneksi ke database gagal. Pastikan layanan MySQL di Laragon aktif dan konfigurasi database sudah benar.');
}
