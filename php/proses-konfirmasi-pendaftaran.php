<?php
require_once 'config.php';
wajib_ajax('panitia');

$pendaftaran_id = ambil_id($_POST, 'pendaftaran_id');
$aksi = ambil_teks($_POST, 'action');
if ($pendaftaran_id === null || !in_array($aksi, ['konfirmasi', 'tolak'], true)) {
    kirim_json(['status' => 'error', 'message' => 'Permintaan tidak valid.']);
}

// Baris event dikunci sampai commit, sehingga dua konfirmasi bersamaan tidak bisa melampaui kuota.
// Bila keluar sebelum commit, MySQL otomatis membatalkan transaksi.
$mysqli->begin_transaction();
$pendaftaran = db_satu(
    'SELECT pe.event_id, pe.status_pendaftaran, e.kuota_peserta
     FROM pendaftaran_event pe
     JOIN event e ON pe.event_id = e.event_id
     WHERE pe.pendaftaran_id = ? AND e.panitia_id = ?
     FOR UPDATE',
    'ii', $pendaftaran_id, $_SESSION['user_id']
);
if ($pendaftaran === null) {
    kirim_json(['status' => 'error', 'message' => 'Pendaftaran tidak ditemukan atau Anda tidak memiliki izin untuk mengelolanya.']);
}
if ($pendaftaran['status_pendaftaran'] !== 'menunggu_konfirmasi') {
    kirim_json(['status' => 'error', 'message' => 'Pendaftaran ini sudah diproses sebelumnya. Muat ulang halaman untuk melihat data terbaru.']);
}

if ($aksi === 'konfirmasi' && !empty($pendaftaran['kuota_peserta'])) {
    $terisi = db_angka("SELECT COUNT(*) FROM pendaftaran_event WHERE event_id = ? AND status_pendaftaran IN (" . STATUS_PEMEGANG_KURSI . ")", 'i', $pendaftaran['event_id']);
    if ($terisi >= $pendaftaran['kuota_peserta']) {
        kirim_json(['status' => 'error', 'message' => "Kuota event sudah penuh ($terisi dari {$pendaftaran['kuota_peserta']}). Tambah kuota event terlebih dahulu bila ingin menerima peserta ini."]);
    }
}

$status_baru = $aksi === 'konfirmasi' ? 'terkonfirmasi' : 'ditolak';
if (!db_query('UPDATE pendaftaran_event SET status_pendaftaran = ? WHERE pendaftaran_id = ?', 'si', $status_baru, $pendaftaran_id) || !$mysqli->commit()) {
    kirim_json(['status' => 'error', 'message' => 'Gagal memperbarui status pendaftaran. Silakan coba lagi.']);
}

kirim_json(['status' => 'success', 'message' => 'Pendaftaran berhasil ' . ($aksi === 'konfirmasi' ? 'dikonfirmasi.' : 'ditolak.')]);
