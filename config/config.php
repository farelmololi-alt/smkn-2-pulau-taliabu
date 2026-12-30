<?php
/**
 * Konfigurasi utama aplikasi SPMB SMK Negeri 2 Pulau Taliabu.
 */

date_default_timezone_set('Asia/Jayapura');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Konfigurasi koneksi database MySQL Laragon
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_USER', 'admin');
define('DB_PASS', '123456');
define('DB_NAME', 'db_spmb_taliabu');

// Konstanta aplikasi
define('APP_NAME', 'SPMB SMKN 2 Pulau Taliabu');
define('SCHOOL_NAME', 'SMK Negeri 2 Pulau Taliabu');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB

define('APP_ROOT', str_replace('\\', '/', dirname(__DIR__)));
define('UPLOAD_DOKUMEN_DIR', APP_ROOT . '/uploads/dokumen');
define('UPLOAD_GALERI_DIR', APP_ROOT . '/uploads/galeri');

// Deteksi base path URL secara otomatis (bekerja di localhost/folder maupun VirtualHost .test)
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$docRootNormalized = $docRoot ? str_replace('\\', '/', rtrim($docRoot, '/\\')) : '';
$appBasePath = '';

if ($docRootNormalized !== '' && stripos(APP_ROOT, $docRootNormalized) === 0) {
    $appBasePath = substr(APP_ROOT, strlen($docRootNormalized));
    $appBasePath = rtrim($appBasePath, '/');
}

define('APP_BASE_PATH', $appBasePath);
