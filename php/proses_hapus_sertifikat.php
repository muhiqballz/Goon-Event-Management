<?php
require_once 'config.php';
wajib_login('panitia', '../');
wajib_post('../event-dikelola.php');

$sertifikat = ambil_sertifikat_panitia(ambil_id($_POST, 'sertifikat_id'), $_SESSION['user_id']);
if ($sertifikat === null) {
    set_pesan('Sertifikat tidak ditemukan atau Anda tidak berhak menghapusnya.', 'danger');
    alihkan('../event-dikelola.php');
}

if (db_query('DELETE FROM sertifikat_digital WHERE sertifikat_id = ?', 'i', $sertifikat['sertifikat_id'])) {
    hapus_file_upload($sertifikat['file_path']);
    set_pesan('Sertifikat berhasil dihapus.');
} else {
    set_pesan('Gagal menghapus sertifikat. Silakan coba lagi.', 'danger');
}
alihkan('../kelola-sertifikat.php?event_id=' . $sertifikat['event_id']);
