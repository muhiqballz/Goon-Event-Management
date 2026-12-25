<?php
require_once 'config.php';
wajib_login('panitia', '../');
wajib_post('../event-dikelola.php');

$event_id = ambil_id($_POST, 'event_id');
$event = $event_id === null ? null : db_satu('SELECT banner_path FROM event WHERE event_id = ? AND panitia_id = ?', 'ii', $event_id, $_SESSION['user_id']);
if ($event === null) {
    set_pesan('Event tidak ditemukan atau Anda tidak memiliki hak untuk mengeditnya.', 'danger');
    alihkan('../event-dikelola.php');
}

$data = baca_input_event();
$data['status_event'] = ambil_teks($_POST, 'status_event');
$errors = validasi_event($data);
if (!isset(STATUS_EVENT[$data['status_event']])) {
    $errors[] = 'Status event tidak valid.';
}

$banner_baru = null;
if (!$errors) {
    $upload = simpan_upload('eventBanner', TIPE_BANNER, 2 * 1048576, 'uploads/banners', 'banner_');
    $banner_baru = $upload['path'];
    if ($upload['error'] !== null) {
        $errors[] = 'Banner: ' . $upload['error'];
    }
}

if (!$errors) {
    $kolom = $data + ['banner_path' => $banner_baru ?? $event['banner_path']];
    $sql = 'UPDATE event SET ' . implode(' = ?, ', array_keys($kolom)) . ' = ? WHERE event_id = ?';

    // Semua nilai dikirim sebagai string; MySQL yang mengubahnya ke tipe kolom masing-masing.
    if (db_query($sql, str_repeat('s', count($kolom)) . 'i', ...[...array_values($kolom), $event_id])) {
        // Banner lama baru dihapus setelah perubahan benar-benar tersimpan.
        if ($banner_baru !== null) {
            hapus_banner_tak_terpakai($event['banner_path']);
        }
        set_pesan('Event "' . $data['nama_event'] . '" berhasil diperbarui.');
        alihkan('../event-dikelola.php');
    }
    hapus_file_upload($banner_baru);
    $errors[] = 'Gagal menyimpan perubahan event. Silakan coba lagi.';
}

$_SESSION['edit_form_id'] = $event_id;
$_SESSION['edit_form_errors'] = $errors;
$_SESSION['edit_form_input'] = $data;
alihkan('../edit-event.php?id=' . $event_id);
