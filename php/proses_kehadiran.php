<?php
require_once 'config.php';
wajib_ajax('panitia');

$pendaftaran_id = ambil_id($_POST, 'pendaftaran_id');
$status = ambil_teks($_POST, 'status');
// 'terkonfirmasi' berarti catatan kehadiran dikosongkan kembali.
if ($pendaftaran_id === null || !in_array($status, ['hadir', 'tidak_hadir', 'terkonfirmasi'], true)) {
    kirim_json(['status' => 'error', 'message' => 'Permintaan tidak valid.']);
}

$pendaftaran = db_satu(
    'SELECT pe.status_pendaftaran, e.status_event, e.tanggal_mulai_event,
            EXISTS (SELECT 1 FROM sertifikat_digital s WHERE s.event_id = pe.event_id AND s.peserta_id = pe.peserta_id) AS punya_sertifikat
     FROM pendaftaran_event pe
     JOIN event e ON pe.event_id = e.event_id
     WHERE pe.pendaftaran_id = ? AND e.panitia_id = ?',
    'ii', $pendaftaran_id, $_SESSION['user_id']
);
if ($pendaftaran === null) {
    kirim_json(['status' => 'error', 'message' => 'Pendaftaran tidak ditemukan atau Anda tidak memiliki izin untuk mengelolanya.']);
}

$alasan = alasan_tidak_bisa_catat_kehadiran($pendaftaran);
if ($alasan !== null) {
    kirim_json(['status' => 'error', 'message' => $alasan]);
}
if ($status === 'tidak_hadir' && $pendaftaran['punya_sertifikat']) {
    kirim_json(['status' => 'error', 'message' => 'Peserta ini sudah memiliki sertifikat. Hapus sertifikatnya terlebih dahulu bila peserta memang tidak hadir.']);
}

// Status diperiksa lagi di dalam UPDATE, karena peserta bisa saja membatalkan pendaftaran di saat yang sama.
$stmt = db_query(
    'UPDATE pendaftaran_event SET status_pendaftaran = ? WHERE pendaftaran_id = ? AND status_pendaftaran IN (' . STATUS_PEMEGANG_KURSI . ')',
    'si', $status, $pendaftaran_id
);
if (!$stmt) {
    kirim_json(['status' => 'error', 'message' => 'Gagal menyimpan kehadiran. Silakan coba lagi.']);
}
if ($stmt->affected_rows === 0 && $pendaftaran['status_pendaftaran'] !== $status) {
    kirim_json(['status' => 'error', 'message' => 'Hanya peserta terkonfirmasi yang dapat dicatat kehadirannya. Muat ulang halaman untuk melihat data terbaru.']);
}

kirim_json(['status' => 'success', 'message' => 'Kehadiran tersimpan.']);
