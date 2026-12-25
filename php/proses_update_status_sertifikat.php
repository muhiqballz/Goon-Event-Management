<?php
require_once 'config.php';
wajib_login('panitia', '../');
wajib_post('../event-dikelola.php');

$sertifikat = ambil_sertifikat_panitia(ambil_id($_POST, 'sertifikat_id'), $_SESSION['user_id']);
if ($sertifikat === null) {
    set_pesan('Sertifikat tidak ditemukan atau Anda tidak berhak mengubahnya.', 'danger');
    alihkan('../event-dikelola.php');
}

$status = ambil_teks($_POST, 'status');
if (!in_array($status, ['siap_diunduh', 'sudah_diunduh_panitia_saja'], true)) {
    set_pesan('Status sertifikat tidak valid.', 'danger');
} elseif (db_query('UPDATE sertifikat_digital SET status_unduh = ? WHERE sertifikat_id = ?', 'si', $status, $sertifikat['sertifikat_id'])) {
    set_pesan('Status sertifikat berhasil diperbarui.');
} else {
    set_pesan('Gagal memperbarui status sertifikat. Silakan coba lagi.', 'danger');
}
alihkan('../kelola-sertifikat.php?event_id=' . $sertifikat['event_id']);
