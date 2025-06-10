<?php
session_start();
require_once 'config.php'; // Pastikan path ke config.php benar

// Autentikasi dan Otorisasi (hanya panitia yang boleh export)
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    http_response_code(403); // Forbidden
    echo "Akses ditolak. Anda harus login sebagai panitia.";
    exit;
}

$panitia_id_session = $_SESSION["user_id"];
$event_id = null;
$event_name_for_filename = "peserta_event"; // Default filename

if (isset($_GET['event_id']) && !empty(trim($_GET['event_id'])) && is_numeric($_GET['event_id'])) {
    $event_id = (int) trim($_GET['event_id']);

    // Verifikasi kepemilikan event dan dapatkan nama event untuk nama file
    $sql_event_check = "SELECT nama_event FROM event WHERE event_id = ? AND panitia_id = ?";
    if ($stmt_event_check = $mysqli->prepare($sql_event_check)) {
        $stmt_event_check->bind_param("ii", $event_id, $panitia_id_session);
        if ($stmt_event_check->execute()) {
            $result_event_check = $stmt_event_check->get_result();
            if ($result_event_check->num_rows == 1) {
                $event_row = $result_event_check->fetch_assoc();
                // Bersihkan nama event untuk digunakan sebagai nama file yang valid
                $event_name_for_filename = preg_replace('/[^a-zA-Z0-9_-]/', '', str_replace(' ', '_', $event_row['nama_event']));
                $event_name_for_filename = substr($event_name_for_filename, 0, 50); // Batasi panjang
                
                // Ambil data peserta terkonfirmasi
                $sql_participants = "SELECT u.nama_lengkap, u.email, u.no_telepon, pe.tanggal_pendaftaran
                                     FROM pendaftaran_event pe
                                     JOIN peserta u ON pe.peserta_id = u.peserta_id
                                     WHERE pe.event_id = ? AND pe.status_pendaftaran = 'terkonfirmasi'
                                     ORDER BY pe.tanggal_pendaftaran ASC";
                if ($stmt_participants = $mysqli->prepare($sql_participants)) {
                    $stmt_participants->bind_param("i", $event_id);
                    if ($stmt_participants->execute()) {
                        $result_participants = $stmt_participants->get_result();

                        // --- Mulai Output Excel (CSV) ---
                        header('Content-Type: text/csv');
                        header('Content-Disposition: attachment; filename="' . $event_name_for_filename . '_peserta_' . date('Ymd') . '.csv"');
                        
                        $output = fopen('php://output', 'w'); // Buka output stream

                        // Tulis header CSV
                        fputcsv($output, ['No.', 'Nama Lengkap', 'Email', 'No. Telepon', 'Tanggal Pendaftaran']);

                        $nomor = 1;
                        if ($result_participants->num_rows > 0) {
                            while ($row = $result_participants->fetch_assoc()) {
                                fputcsv($output, [
                                    $nomor++,
                                    $row['nama_lengkap'],
                                    $row['email'],
                                    $row['no_telepon'] ?: '-', // Handle null/empty phone number
                                    date('d M Y, H:i', strtotime($row['tanggal_pendaftaran']))
                                ]);
                            }
                        } else {
                            fputcsv($output, ['Tidak ada peserta terkonfirmasi untuk event ini.']);
                        }

                        fclose($output); // Tutup output stream
                        exit;

                    } else {
                        echo "Gagal mengambil data peserta: " . $stmt_participants->error;
                    }
                    $stmt_participants->close();
                } else {
                    echo "Gagal menyiapkan query peserta: " . $mysqli->error;
                }

            } else {
                http_response_code(403); // Forbidden
                echo "Event tidak ditemukan atau Anda tidak memiliki hak akses untuk event ini.";
            }
        } else {
            echo "Gagal mengeksekusi query verifikasi event: " . $stmt_event_check->error;
        }
        $stmt_event_check->close();
    } else {
        echo "Gagal menyiapkan query verifikasi event: " . $mysqli->error;
    }
} else {
    echo "ID Event tidak valid atau tidak disertakan.";
}

$mysqli->close(); // Tutup koneksi jika skrip belum exit sebelumnya
exit; // Pastikan tidak ada output lain
?>