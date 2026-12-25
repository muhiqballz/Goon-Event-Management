<?php
require_once 'config.php';
wajib_post('../register.php');

$input = [
    'fullName' => ambil_teks($_POST, 'fullName'),
    'email' => ambil_teks($_POST, 'email'),
    'phoneNumber' => ambil_teks($_POST, 'phoneNumber'),
    'userRole' => ambil_teks($_POST, 'userRole'),
];
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
$konfirmasi = $_POST['confirmPassword'] ?? '';

$errors = [];
if ($input['fullName'] === '') {
    $errors[] = 'Nama lengkap wajib diisi.';
} elseif (mb_strlen($input['fullName']) > 255) {
    $errors[] = 'Nama lengkap maksimal 255 karakter.';
}
if ($input['email'] === '') {
    $errors[] = 'Email wajib diisi.';
} elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Format email tidak valid.';
}
if (strlen($password) < 6) {
    $errors[] = 'Password minimal 6 karakter.';
}
if ($password !== $konfirmasi) {
    $errors[] = 'Konfirmasi password tidak cocok.';
}
if (!in_array($input['userRole'], ['peserta', 'panitia'], true)) {
    $errors[] = 'Peran pengguna tidak valid.';
}
if ($input['phoneNumber'] !== '' && !telepon_valid($input['phoneNumber'])) {
    $errors[] = 'Format nomor telepon tidak valid.';
}

// Login memakai satu form untuk kedua peran, jadi email harus unik di kedua tabel.
if (!$errors && db_satu('SELECT email FROM peserta WHERE email = ? UNION SELECT email FROM panitia WHERE email = ?', 'ss', $input['email'], $input['email'])) {
    $errors[] = 'Email ini sudah terdaftar. Silakan login atau gunakan email lain.';
}

if (!$errors) {
    $sql = $input['userRole'] === 'peserta'
        ? 'INSERT INTO peserta (nama_lengkap, email, password, no_telepon) VALUES (?, ?, ?, ?)'
        : 'INSERT INTO panitia (nama_panitia, email, password, no_telepon) VALUES (?, ?, ?, ?)';
    $telepon = $input['phoneNumber'] === '' ? null : $input['phoneNumber'];

    if (db_query($sql, 'ssss', $input['fullName'], $input['email'], password_hash($password, PASSWORD_DEFAULT), $telepon)) {
        $_SESSION['registration_success'] = 'Registrasi berhasil! Silakan login.';
        $_SESSION['login_email'] = $input['email'];
        alihkan('../login.php');
    }
    $errors[] = 'Gagal menyimpan data. Silakan coba lagi.';
}

$_SESSION['registration_errors'] = $errors;
$_SESSION['registration_input'] = $input;
alihkan('../register.php');
