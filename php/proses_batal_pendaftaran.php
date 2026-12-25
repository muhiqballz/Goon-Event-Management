<?php
require_once 'config.php';
wajib_login('peserta', '../');
wajib_post('../event-saya.php');

$event_id = ambil_id($_POST, 'event_id');
$pendaftaran = $event_id === null ? null : db_satu(
    'SELECT pe.pendaftaran_id, pe.status_pendaftaran, e.nama_event, e.status_event, e.tanggal_mulai_event, e.waktu_mulai_event, e.tanggal_selesai_event,
            EXISTS (SELECT 1 FROM sertifikat_digital s WHERE s.event_id = pe.event_id AND s.peserta_id = pe.peserta_id) AS punya_sertifikat
     FROM pendaftaran_event pe
     JOIN event e ON pe.event_id = e.event_id
     WHERE pe.event_id = ? AND pe.peserta_id = ?',
    'ii', $event_id, $_SESSION['user_id']
);

$alasan = $pendaftaran === null ? 'Pendaftaran tidak ditemukan.' : alasan_tidak_bisa_batal($pendaftaran);
if ($alasan !== null) {
    set_pesan($alasan, 'danger');
    alihkan('../event-saya.php');
}

// Status diperiksa lagi di dalam UPDATE, karena panitia bisa saja memprosesnya di saat yang sama.
$stmt = db_query(
    "UPDATE pendaftaran_event SET status_pendaftaran = 'dibatalkan_peserta'
     WHERE pendaftaran_id = ? AND status_pendaftaran IN ('menunggu_konfirmasi', 'terkonfirmasi')",
    'i', $pendaftaran['pendaftaran_id']
);
if ($stmt && $stmt->affected_rows === 1) {
    set_pesan('Pendaftaran untuk event "' . $pendaftaran['nama_event'] . '" telah dibatalkan.');
} else {
    set_pesan('Pendaftaran gagal dibatalkan. Muat ulang halaman lalu coba lagi.', 'danger');
}
alihkan('../event-saya.php');
