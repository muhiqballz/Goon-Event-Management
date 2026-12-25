<?php
require_once 'config.php';
wajib_login('panitia', '../');
wajib_post('../buat-event.php');

$data = baca_input_event();
$status = ($_POST['action'] ?? '') === 'publish' ? 'dipublikasikan' : 'draft';
$errors = validasi_event($data);

// Banner baru disimpan setelah isian lain valid, supaya tidak ada file yatim.
$banner = null;
if (!$errors) {
    $upload = simpan_upload('eventBanner', TIPE_BANNER, 2 * 1048576, 'uploads/banners', 'banner_');
    $banner = $upload['path'];
    if ($upload['error'] !== null) {
        $errors[] = 'Banner: ' . $upload['error'];
    }
}

if (!$errors) {
    $kolom = $data + ['panitia_id' => $_SESSION['user_id'], 'banner_path' => $banner, 'status_event' => $status];
    $sql = 'INSERT INTO event (' . implode(', ', array_keys($kolom)) . ') VALUES (' . implode(', ', array_fill(0, count($kolom), '?')) . ')';

    // Semua nilai dikirim sebagai string; MySQL yang mengubahnya ke tipe kolom masing-masing.
    if (db_query($sql, str_repeat('s', count($kolom)), ...array_values($kolom))) {
        set_pesan('Event "' . $data['nama_event'] . '" berhasil ' . ($status === 'draft' ? 'disimpan sebagai draft.' : 'dipublikasikan.'));
        alihkan('../event-dikelola.php');
    }
    hapus_file_upload($banner);
    $errors[] = 'Gagal menyimpan event. Silakan coba lagi.';
}

$_SESSION['form_errors'] = $errors;
$_SESSION['form_input'] = $data;
alihkan('../buat-event.php');
