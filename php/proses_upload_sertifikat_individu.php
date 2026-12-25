<?php
require_once 'config.php';
wajib_login('panitia', '../');
wajib_post('../event-dikelola.php');

$event_id = ambil_id($_POST, 'event_id');
$peserta_id = ambil_id($_POST, 'peserta_id');

// Pastikan event milik panitia ini dan pesertanya memang berhak atas sertifikat.
$pendaftaran = $event_id === null || $peserta_id === null ? null : db_satu(
    "SELECT pe.pendaftaran_id, s.file_path AS file_lama
     FROM pendaftaran_event pe
     JOIN event e ON pe.event_id = e.event_id
     LEFT JOIN sertifikat_digital s ON s.event_id = pe.event_id AND s.peserta_id = pe.peserta_id
     WHERE pe.event_id = ? AND pe.peserta_id = ? AND e.panitia_id = ? AND pe.status_pendaftaran IN ('terkonfirmasi', 'hadir')",
    'iii', $event_id, $peserta_id, $_SESSION['user_id']
);
if ($pendaftaran === null) {
    set_pesan('Peserta tidak ditemukan atau tidak memenuhi syarat untuk sertifikat di event ini.', 'danger');
    alihkan('../event-dikelola.php');
}
$url_kembali = '../kelola-sertifikat.php?event_id=' . $event_id;

$upload = simpan_upload(
    'sertifikat_file',
    ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'],
    5 * 1048576,
    'uploads/certificates/event_' . $event_id,
    "sertifikat_ev{$event_id}_p{$peserta_id}_"
);
if ($upload['path'] === null) {
    set_pesan($upload['error'] ?? 'Pilih file sertifikat terlebih dahulu.', 'danger');
    alihkan($url_kembali);
}

// Satu peserta hanya punya satu sertifikat per event: upload ulang menggantikan yang lama.
$nama = mb_substr('Sertifikat ' . pathinfo($_FILES['sertifikat_file']['name'], PATHINFO_FILENAME), 0, 255);
$tersimpan = db_query(
    "INSERT INTO sertifikat_digital (event_id, peserta_id, nama_sertifikat, file_path, tanggal_terbit, status_unduh)
     VALUES (?, ?, ?, ?, CURDATE(), 'siap_diunduh')
     ON DUPLICATE KEY UPDATE nama_sertifikat = VALUES(nama_sertifikat), file_path = VALUES(file_path),
                             tanggal_terbit = VALUES(tanggal_terbit), status_unduh = VALUES(status_unduh)",
    'iiss', $event_id, $peserta_id, $nama, $upload['path']
);

if ($tersimpan) {
    hapus_file_upload($pendaftaran['file_lama']);
    set_pesan('Sertifikat berhasil diupload dan siap diunduh peserta.');
} else {
    hapus_file_upload($upload['path']);
    set_pesan('Gagal menyimpan data sertifikat. Silakan coba lagi.', 'danger');
}
alihkan($url_kembali);
