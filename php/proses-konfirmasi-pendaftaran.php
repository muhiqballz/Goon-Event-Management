<?php
session_start(); // PANGGILAN SESSION_START HANYA SEKALI DI AWAL
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Pastikan path ke config.php benar. Jika config.php ada di folder 'php' yang sama, ini sudah benar.
require_once 'config.php'; 

header('Content-Type: application/json'); // Respons akan dalam format JSON

$response = [
    'status' => 'error',
    'message' => 'Terjadi kesalahan tidak dikenal.'
];

// 1. Autentikasi dan Otorisasi
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $response['message'] = "Akses ditolak. Anda harus login sebagai panitia.";
    echo json_encode($response);
    exit;
}

$panitia_id_session = $_SESSION["user_id"];

// 2. Validasi Input
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['pendaftaran_id']) && isset($_POST['action'])) {
    $pendaftaran_id = (int) trim($_POST['pendaftaran_id']);
    $action = trim($_POST['action']); // 'konfirmasi' atau 'tolak'

    if (!is_numeric($pendaftaran_id) || $pendaftaran_id <= 0) {
        $response['message'] = "ID Pendaftaran tidak valid.";
        echo json_encode($response);
        exit;
    }

    // Pastikan nilai 'konfirmasi' dan 'ditolak' cocok persis dengan ENUM database (huruf kecil, tanpa spasi ekstra)
    if (!in_array($action, ['konfirmasi', 'tolak'])) {
        $response['message'] = "Aksi tidak valid.";
        echo json_encode($response);
        exit;
    }

    $new_status = ($action === 'konfirmasi') ? 'terkonfirmasi' : 'ditolak';

    // 3. Verifikasi Kepemilikan Event oleh Panitia dan Dapatkan Event ID
    $event_id_from_reg = null;
    $sql_get_event_id = "SELECT pe.event_id FROM pendaftaran_event pe JOIN event e ON pe.event_id = e.event_id WHERE pe.pendaftaran_id = ? AND e.panitia_id = ?";
    if ($stmt_get_event_id = $mysqli->prepare($sql_get_event_id)) {
        $stmt_get_event_id->bind_param("ii", $pendaftaran_id, $panitia_id_session);
        // Penting: tambahkan pengecekan execute()
        if (!$stmt_get_event_id->execute()) {
             $response['message'] = "Gagal mengeksekusi query verifikasi pendaftaran. " . $stmt_get_event_id->error;
             echo json_encode($response);
             $stmt_get_event_id->close();
             exit;
        }
        $stmt_get_event_id->store_result();
        if ($stmt_get_event_id->num_rows === 1) {
            $stmt_get_event_id->bind_result($event_id_from_reg);
            $stmt_get_event_id->fetch();
        } else {
            $response['message'] = "Pendaftaran tidak ditemukan atau Anda tidak memiliki izin untuk mengelola pendaftaran ini.";
            echo json_encode($response);
            $stmt_get_event_id->close();
            exit;
        }
        $stmt_get_event_id->close();
    } else {
        $response['message'] = "Gagal menyiapkan query verifikasi pendaftaran: " . $mysqli->error;
        echo json_encode($response);
        exit;
    }

    // 4. Update Status Pendaftaran
    $sql_update = "UPDATE pendaftaran_event SET status_pendaftaran = ? WHERE pendaftaran_id = ?";
    if ($stmt_update = $mysqli->prepare($sql_update)) {
        $stmt_update->bind_param("si", $new_status, $pendaftaran_id);
        if ($stmt_update->execute()) {
            $response['status'] = 'success';
            if ($action === 'konfirmasi') {
                $response['message'] = "Pendaftaran berhasil dikonfirmasi.";
            } else {
                $response['message'] = "Pendaftaran berhasil ditolak.";
            }
        } else {
            $response['message'] = "Gagal memperbarui status pendaftaran: " . $stmt_update->error;
        }
        $stmt_update->close();
    } else {
        $response['message'] = "Gagal menyiapkan query update status: " . $mysqli->error;
    }

} else {
    $response['message'] = "Permintaan tidak valid.";
}

$mysqli->close();
echo json_encode($response);
?>