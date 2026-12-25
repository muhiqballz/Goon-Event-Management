<?php
require_once 'config.php';
wajib_ajax('panitia');

$event_id = ambil_id($_POST, 'event_id');
$event = $event_id === null ? null : db_satu('SELECT nama_event, banner_path FROM event WHERE event_id = ? AND panitia_id = ?', 'ii', $event_id, $_SESSION['user_id']);
if ($event === null) {
    kirim_json(['status' => 'error', 'message' => 'Event tidak ditemukan atau Anda tidak memiliki hak untuk menghapusnya.']);
}

// Baris pendaftaran, sertifikat, dan ulasan ikut terhapus oleh ON DELETE CASCADE;
// file-nya harus dihapus sendiri, jadi catat path-nya lebih dulu.
$sertifikat = db_semua('SELECT file_path FROM sertifikat_digital WHERE event_id = ?', 'i', $event_id);

if (!db_query('DELETE FROM event WHERE event_id = ?', 'i', $event_id)) {
    kirim_json(['status' => 'error', 'message' => 'Gagal menghapus event. Silakan coba lagi.']);
}

hapus_banner_tak_terpakai($event['banner_path']);
foreach ($sertifikat as $baris) {
    hapus_file_upload($baris['file_path']);
}

kirim_json(['status' => 'success', 'message' => 'Event "' . $event['nama_event'] . '" berhasil dihapus.']);
