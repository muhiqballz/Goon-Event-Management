<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Definisikan path ke root direktori aplikasi Anda (misal: /UAS/)
// Jika config.php ada di 'UAS/php/', maka dirname(__DIR__) akan menghasilkan 'UAS/'
define('ROOT_PATH', dirname(__DIR__) . DIRECTORY_SEPARATOR); // Ini yang penting

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'goon_pbw');

$mysqli = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

if ($mysqli === false) {
    die("ERROR: Tidak dapat terhubung ke database. " . $mysqli->connect_error);
}

if (!$mysqli->set_charset("utf8mb4")) {
    // Anda bisa menambahkan penanganan error di sini jika set_charset gagal
    // Misalnya: printf("Error loading character set utf8mb4: %s\n", $mysqli->error);
}

?>