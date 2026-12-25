<?php
require_once 'config.php';
wajib_ajax('peserta');

$peserta_id = $_SESSION['user_id'];
$event_id = ambil_id($_POST, 'event_id');
$event = $event_id === null ? null : db_satu(
    "SELECT e.nama_event, e.status_event, e.tanggal_selesai_event, e.batas_pendaftaran, e.kuota_peserta,
            (SELECT COUNT(*) FROM pendaftaran_event pe WHERE pe.event_id = e.event_id AND pe.status_pendaftaran IN (" . STATUS_PEMEGANG_KURSI . ")) AS jumlah_terkonfirmasi
     FROM event e
     WHERE e.event_id = ? AND e.status_event <> 'draft'",
    'i', $event_id
);
if ($event === null) {
    kirim_json(['status' => 'error', 'message' => 'Event tidak ditemukan.']);
}

$terdaftar = db_satu('SELECT status_pendaftaran FROM pendaftaran_event WHERE event_id = ? AND peserta_id = ?', 'ii', $event_id, $peserta_id);
$pernah_batal = $terdaftar !== null && $terdaftar['status_pendaftaran'] === 'dibatalkan_peserta';
if ($terdaftar !== null && !$pernah_batal) {
    $label = STATUS_PENDAFTARAN[$terdaftar['status_pendaftaran']][0] ?? 'Tidak diketahui';
    kirim_json(['status' => 'error', 'message' => "Anda sudah pernah mendaftar event ini dengan status: $label."]);
}

$alasan = alasan_pendaftaran_ditutup($event);
if ($alasan !== null) {
    kirim_json(['status' => 'error', 'message' => "Pendaftaran tidak dapat dilakukan: $alasan."]);
}

// Satu peserta hanya punya satu baris per event, jadi mendaftar lagi setelah batal memakai baris yang sama.
$sql = $pernah_batal
    ? "UPDATE pendaftaran_event SET status_pendaftaran = 'menunggu_konfirmasi', tanggal_pendaftaran = NOW()
       WHERE event_id = ? AND peserta_id = ? AND status_pendaftaran = 'dibatalkan_peserta'"
    : "INSERT INTO pendaftaran_event (event_id, peserta_id, status_pendaftaran, tanggal_pendaftaran)
       VALUES (?, ?, 'menunggu_konfirmasi', NOW())";
$stmt = db_query($sql, 'ii', $event_id, $peserta_id);
if (!$stmt || $stmt->affected_rows !== 1) {
    kirim_json(['status' => 'error', 'message' => 'Pendaftaran gagal disimpan. Silakan coba lagi.']);
}

kirim_json(['status' => 'success', 'message' => 'Pendaftaran Anda untuk event "' . $event['nama_event'] . '" berhasil diajukan dan menunggu konfirmasi panitia. Pantau statusnya di menu Event Saya.']);
