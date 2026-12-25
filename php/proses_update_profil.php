<?php
// Memproses form profil untuk kedua peran (profil-saya.php dan profil-panitia.php).
require_once 'config.php';
wajib_login(null, '../');

[$tabel, $kolom_id, $kolom_nama, $url_kembali] = $_SESSION['user_role'] === 'panitia'
    ? ['panitia', 'panitia_id', 'nama_panitia', '../profil-panitia.php']
    : ['peserta', 'peserta_id', 'nama_lengkap', '../profil-saya.php'];
wajib_post($url_kembali);

$user_id = $_SESSION['user_id'];
$lama = db_satu("SELECT password, foto_profil_path FROM $tabel WHERE $kolom_id = ?", 'i', $user_id);
if ($lama === null) {
    alihkan('proses_logout.php');
}

$nama = ambil_teks($_POST, 'nama');
$telepon = ambil_teks($_POST, 'no_telepon');
[$password_lama, $password_baru, $password_ulang] = array_map(
    fn($kunci) => is_string($_POST[$kunci] ?? null) ? $_POST[$kunci] : '',
    ['currentPassword', 'newPassword', 'confirmNewPassword']
);

$errors = [];
if ($nama === '') {
    $errors[] = 'Nama wajib diisi.';
} elseif (mb_strlen($nama) > 255) {
    $errors[] = 'Nama maksimal 255 karakter.';
}
if ($telepon !== '' && !telepon_valid($telepon)) {
    $errors[] = 'Format nomor telepon tidak valid.';
}

$ganti_password = $password_baru !== '' || $password_ulang !== '';
if ($ganti_password) {
    if (!password_verify($password_lama, $lama['password'])) {
        $errors[] = 'Password saat ini salah atau belum diisi.';
    }
    if (strlen($password_baru) < 6) {
        $errors[] = 'Password baru minimal 6 karakter.';
    }
    if ($password_baru !== $password_ulang) {
        $errors[] = 'Konfirmasi password baru tidak cocok.';
    }
}

$foto_baru = null;
if (!$errors) {
    $upload = simpan_upload('foto_profil', ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'], 1048576, 'uploads/profile_pictures', "{$tabel}_{$user_id}_");
    $foto_baru = $upload['path'];
    if ($upload['error'] !== null) {
        $errors[] = 'Foto profil: ' . $upload['error'];
    }
}

if (!$errors) {
    $tersimpan = db_query(
        "UPDATE $tabel SET $kolom_nama = ?, no_telepon = ?, password = ?, foto_profil_path = ? WHERE $kolom_id = ?",
        'ssssi',
        $nama,
        $telepon === '' ? null : $telepon,
        $ganti_password ? password_hash($password_baru, PASSWORD_DEFAULT) : $lama['password'],
        $foto_baru ?? $lama['foto_profil_path'],
        $user_id
    );
    if ($tersimpan) {
        if ($foto_baru !== null) {
            hapus_file_upload($lama['foto_profil_path']);
        }
        if ($ganti_password) {
            session_regenerate_id(true);
        }
        $_SESSION['user_nama'] = $nama;
        set_pesan('Profil berhasil diperbarui.');
        alihkan($url_kembali);
    }
    hapus_file_upload($foto_baru);
    $errors[] = 'Gagal memperbarui profil. Silakan coba lagi.';
}

$_SESSION['profil_errors'] = $errors;
$_SESSION['profil_input'] = ['nama' => $nama, 'no_telepon' => $telepon];
alihkan($url_kembali);
