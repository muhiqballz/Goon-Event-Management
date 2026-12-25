<?php
require_once 'config.php';
wajib_login('panitia', '../');

$event_id = ambil_id($_GET, 'event_id');
$event = $event_id === null ? null : db_satu('SELECT nama_event FROM event WHERE event_id = ? AND panitia_id = ?', 'ii', $event_id, $_SESSION['user_id']);
if ($event === null) {
    set_pesan('Event tidak ditemukan atau Anda tidak memiliki hak akses untuk event ini.', 'danger');
    alihkan('../event-dikelola.php');
}

$peserta = db_semua(
    "SELECT p.nama_lengkap, p.email, p.no_telepon, pe.tanggal_pendaftaran, pe.status_pendaftaran
     FROM pendaftaran_event pe
     JOIN peserta p ON pe.peserta_id = p.peserta_id
     WHERE pe.event_id = ? AND pe.status_pendaftaran IN (" . STATUS_PEMEGANG_KURSI . ")
     ORDER BY pe.tanggal_pendaftaran ASC",
    'i', $event_id
);

/**
 * Data diisi oleh peserta: awali tanda kutip bila bisa dijalankan Excel sebagai rumus (=, +, -, @).
 * Nomor telepon biasa seperti +62812... dibiarkan apa adanya.
 */
function aman_untuk_excel(?string $nilai): string
{
    $nilai = (string) $nilai;
    if (preg_match('/^[=+\-@\t\r]/', $nilai) && !preg_match('/^\+?\d+$/', $nilai)) {
        return "'" . $nilai;
    }
    return $nilai;
}

$nama_file = trim(substr(preg_replace('/[^A-Za-z0-9_-]+/', '_', $event['nama_event']), 0, 50), '_') ?: 'event_' . $event_id;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nama_file . '_peserta_' . date('Ymd') . '.csv"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF"); // BOM, supaya Excel membaca huruf beraksen dengan benar.
fputcsv($output, ['No.', 'Nama Lengkap', 'Email', 'No. Telepon', 'Tanggal Pendaftaran', 'Status'], ',', '"', '');
foreach ($peserta as $i => $baris) {
    fputcsv($output, [
        $i + 1,
        aman_untuk_excel($baris['nama_lengkap']),
        aman_untuk_excel($baris['email']),
        $baris['no_telepon'] ? aman_untuk_excel($baris['no_telepon']) : '-',
        date('d M Y, H:i', strtotime($baris['tanggal_pendaftaran'])),
        STATUS_PENDAFTARAN[$baris['status_pendaftaran']][0],
    ], ',', '"', '');
}
fclose($output);
