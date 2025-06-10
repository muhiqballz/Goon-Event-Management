<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

$response = [
    'status' => 'error',
    'message' => 'Terjadi kesalahan tidak dikenal.' // Pesan default yang lebih generik
];

require_once 'config.php'; // Pastikan path ke config.php benar

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'peserta') {
    $response['message'] = "Anda harus login sebagai peserta untuk melakukan aksi ini.";
    echo json_encode($response);
    exit;
}

$peserta_id = $_SESSION["user_id"];
$event_id = null;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['event_id']) && !empty(trim($_POST['event_id'])) && is_numeric($_POST['event_id'])) {
    $event_id = (int) trim($_POST['event_id']);

    // 1. Fetch event details for validation
    $event_details = null;
    $sql_event = "SELECT nama_event, status_event, batas_pendaftaran, kuota_peserta FROM event WHERE event_id = ?";
    if ($stmt_event = $mysqli->prepare($sql_event)) {
        $stmt_event->bind_param("i", $event_id);
        if (!$stmt_event->execute()) {
            $response['message'] = "Gagal mengeksekusi query detail event: " . $stmt_event->error;
            echo json_encode($response);
            $stmt_event->close();
            exit;
        }
        $result_event = $stmt_event->get_result();
        if ($result_event->num_rows === 1) {
            $event_details = $result_event->fetch_assoc();
        } else {
            $response['message'] = "Event tidak ditemukan.";
            echo json_encode($response);
            $stmt_event->close();
            exit;
        }
        $stmt_event->close();
    } else {
        $response['message'] = "Gagal menyiapkan query detail event: " . $mysqli->error;
        echo json_encode($response);
        exit;
    }

    // 2. Check event status and registration deadline
    if (!in_array($event_details['status_event'], ['dipublikasikan', 'berlangsung'])) {
        $response['message'] = "Pendaftaran untuk event ini tidak dibuka atau event sudah selesai/dibatalkan.";
        echo json_encode($response);
        exit;
    }
    $today = date("Y-m-d");
    if (!empty($event_details['batas_pendaftaran']) && $today > $event_details['batas_pendaftaran']) {
        $response['message'] = "Batas waktu pendaftaran untuk event ini telah terlewat.";
        echo json_encode($response);
        exit;
    }

    // 3. Check if already registered (any status)
    $sql_check_reg = "SELECT pendaftaran_id, status_pendaftaran FROM pendaftaran_event WHERE event_id = ? AND peserta_id = ?";
    if ($stmt_check_reg = $mysqli->prepare($sql_check_reg)) {
        $stmt_check_reg->bind_param("ii", $event_id, $peserta_id);
        if (!$stmt_check_reg->execute()) {
            $response['message'] = "Gagal mengeksekusi query cek pendaftaran: " . $stmt_check_reg->error;
            echo json_encode($response);
            $stmt_check_reg->close();
            exit;
        }
        $result_check_reg = $stmt_check_reg->get_result();
        if ($result_check_reg->num_rows > 0) {
            $existing_reg = $result_check_reg->fetch_assoc();
            $status_msg = htmlspecialchars($existing_reg['status_pendaftaran']);
            if (empty($status_msg)) { // Jika status_pendaftaran kosong (harusnya tidak terjadi jika ENUM diisi benar)
                $status_msg = "tidak diketahui";
            }
            $response['message'] = "Anda sudah memiliki pendaftaran untuk event ini dengan status '" . $status_msg . "'.";
            echo json_encode($response);
            $stmt_check_reg->close();
            exit;
        }
        $stmt_check_reg->close();
    } else {
        $response['message'] = "Gagal menyiapkan query cek pendaftaran: " . $mysqli->error;
        echo json_encode($response);
        exit;
    }

    // 4. Check quota (if applicable, only count 'terkonfirmasi' registrations for quota)
    if ($event_details['kuota_peserta'] !== null && $event_details['kuota_peserta'] > 0) {
        $sql_count_reg = "SELECT COUNT(pendaftaran_id) as jumlah_pendaftar FROM pendaftaran_event WHERE event_id = ? AND status_pendaftaran = 'terkonfirmasi'";
        if ($stmt_count_reg = $mysqli->prepare($sql_count_reg)) {
            $stmt_count_reg->bind_param("i", $event_id);
            if (!$stmt_count_reg->execute()) {
                $response['message'] = "Gagal mengeksekusi query cek kuota: " . $stmt_count_reg->error;
                echo json_encode($response);
                $stmt_count_reg->close();
                exit;
            }
            $result_count_reg = $stmt_count_reg->get_result();
            $row_count = $result_count_reg->fetch_assoc();
            if ($row_count['jumlah_pendaftar'] >= $event_details['kuota_peserta']) {
                $response['message'] = "Mohon maaf, kuota untuk event ini sudah penuh.";
                echo json_encode($response);
                $stmt_count_reg->close();
                exit;
            }
            $stmt_count_reg->close();
        } else {
            $response['message'] = "Gagal menyiapkan query cek kuota: " . $mysqli->error;
            echo json_encode($response);
            exit;
        }
    }

    // 5. If all checks pass, insert registration with 'menunggu_konfirmasi' status
    $status_pendaftaran_default = 'menunggu_konfirmasi'; // Ubah dari 'menunggu konfirmasi' menjadi 'menunggu_konfirmasi'
    $sql_insert_reg = "INSERT INTO pendaftaran_event (event_id, peserta_id, status_pendaftaran, tanggal_pendaftaran) VALUES (?, ?, ?, NOW())";
    if ($stmt_insert_reg = $mysqli->prepare($sql_insert_reg)) {
        $stmt_insert_reg->bind_param("iis", $event_id, $peserta_id, $status_pendaftaran_default);
        if ($stmt_insert_reg->execute()) {
            $response['status'] = 'success';
            $response['message'] = "Pendaftaran Anda untuk event \"" . htmlspecialchars($event_details['nama_event']) . "\" berhasil diajukan dan sedang menunggu konfirmasi dari panitia. Silakan cek di 'Event Saya' untuk status terbaru.";
        } else {
            $response['message'] = "Pendaftaran gagal. Terjadi kesalahan saat menyimpan data: " . $stmt_insert_reg->error;
        }
        $stmt_insert_reg->close();
    } else {
        $response['message'] = "Gagal menyiapkan proses pendaftaran: " . $mysqli->error;
    }

} else {
    $response['message'] = "Permintaan tidak valid. Event ID tidak ditemukan atau metode bukan POST.";
}

$mysqli->close();
echo json_encode($response);
exit;
?>