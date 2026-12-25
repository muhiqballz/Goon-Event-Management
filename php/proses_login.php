<?php
require_once 'config.php';
wajib_post('../login.php');

$email = ambil_teks($_POST, 'email');
$password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

$gagal = function (string $pesan) use ($email): void {
    $_SESSION['login_error'] = $pesan;
    $_SESSION['login_email'] = $email;
    alihkan('../login.php');
};

if ($email === '' || $password === '') {
    $gagal('Email dan password wajib diisi.');
}

// Satu email bisa saja terdaftar di kedua peran; akun dipilih berdasarkan password yang cocok.
$akun = db_semua(
    "SELECT peserta_id AS id, nama_lengkap AS nama, email, password, 'peserta' AS peran FROM peserta WHERE email = ?
     UNION ALL
     SELECT panitia_id, nama_panitia, email, password, 'panitia' FROM panitia WHERE email = ?",
    'ss', $email, $email
);
foreach ($akun as $user) {
    if (password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        unset($_SESSION['csrf_token'], $_SESSION['login_error'], $_SESSION['login_email']);
        $_SESSION['loggedin'] = true;
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_nama'] = $user['nama'];
        $_SESSION['user_role'] = $user['peran'];
        $_SESSION['user_email'] = $user['email'];
        alihkan('../' . halaman_beranda());
    }
}

$gagal('Email atau password yang Anda masukkan salah.');
