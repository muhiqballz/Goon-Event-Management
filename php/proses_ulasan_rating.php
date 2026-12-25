<?php
require_once 'config.php';
wajib_login('peserta', '../');
wajib_post('../event-saya.php');

$peserta_id = $_SESSION['user_id'];
$event_id = ambil_id($_POST, 'event_id');
$event = $event_id === null ? null : db_satu(
    'SELECT e.event_id, e.status_event, e.tanggal_selesai_event, pe.status_pendaftaran
     FROM event e
     JOIN pendaftaran_event pe ON pe.event_id = e.event_id
     WHERE e.event_id = ? AND pe.peserta_id = ?',
    'ii', $event_id, $peserta_id
);
$alasan = $event === null ? 'Event tidak ditemukan atau Anda tidak terdaftar di event ini.' : alasan_tidak_bisa_ulas($event, $peserta_id);
if ($alasan !== null) {
    set_pesan($alasan, 'danger');
    alihkan('../event-saya.php');
}

$rating = ambil_id($_POST, 'rating');
$ulasan = ambil_teks($_POST, 'ulasan_teks');

$error = null;
if ($rating === null || $rating > 5) {
    $error = 'Pilih rating antara 1 sampai 5 bintang.';
} elseif ($ulasan === '') {
    $error = 'Ulasan tidak boleh kosong.';
} elseif (mb_strlen(str_replace("\r\n", "\n", $ulasan)) > 2000) {
    $error = 'Ulasan maksimal 2000 karakter.';
} elseif (!db_query('INSERT INTO ulasan_dan_rating (event_id, peserta_id, rating, isi_ulasan, tanggal_ulasan) VALUES (?, ?, ?, ?, NOW())', 'iiis', $event_id, $peserta_id, $rating, $ulasan)) {
    $error = 'Gagal menyimpan ulasan. Silakan coba lagi.';
}

if ($error !== null) {
    $_SESSION['ulasan_input'] = ['ulasan_teks' => $ulasan];
    set_pesan($error, 'danger');
    alihkan('../beri-ulasan.php?event_id=' . $event_id);
}

set_pesan('Terima kasih! Ulasan dan rating Anda telah berhasil dikirim.');
alihkan('../event-saya.php');
