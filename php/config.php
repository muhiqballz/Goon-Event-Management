<?php
// Konfigurasi inti aplikasi. File ini wajib di-require paling awal di setiap halaman/proses:
// ia mengatur error, zona waktu, sesi, koneksi database ($mysqli), dan fungsi bantu.

// Ubah menjadi true hanya saat mencari bug, supaya pesan error PHP tampil di browser.
define('APP_DEBUG', false);

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

date_default_timezone_set('Asia/Jakarta');

// Path absolut ke folder UAS/
define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);

// Nilai bawaan cocok untuk XAMPP; bisa ditimpa lewat environment variable saat hosting.
define('DB_SERVER', getenv('GOON_DB_HOST') ?: 'localhost');
define('DB_USERNAME', getenv('GOON_DB_USER') ?: 'root');
define('DB_PASSWORD', getenv('GOON_DB_PASS') ?: '');
define('DB_NAME', getenv('GOON_DB_NAME') ?: 'goon_pbw');
define('DB_PORT', (int) (getenv('GOON_DB_PORT') ?: 3306));

require_once __DIR__ . '/fungsi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

// Sejak PHP 8.1 mysqli melempar exception secara bawaan, padahal kode di proyek ini
// memeriksa kegagalan lewat nilai balik (if ($stmt->execute()) ... else ...).
mysqli_report(MYSQLI_REPORT_OFF);

$mysqli = @new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);

if ($mysqli->connect_errno) {
    error_log('Koneksi database gagal: ' . $mysqli->connect_error);
    http_response_code(503);
    exit('Layanan sedang tidak tersedia: tidak dapat terhubung ke database. Pastikan MySQL sudah berjalan dan database "' . htmlspecialchars(DB_NAME) . '" sudah diimpor.');
}

$mysqli->set_charset('utf8mb4');
$mysqli->query("SET time_zone = '+07:00'");
