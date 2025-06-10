<?php
session_start();
require_once 'config.php'; // Pastikan path ke config.php benar

// Pastikan path ke root direktori proyek Anda (UAS/)
$base_dir = ROOT_PATH;

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $_SESSION['page_message'] = "Akses ditolak. Silakan login sebagai panitia.";
    $_SESSION['page_message_type'] = 'danger';
    header("location: ../login.php");
    exit;
}

$panitia_id_session = $_SESSION["user_id"];
$sertifikat_id = null;
$event_id_for_redirect = null;
$redirect_url = "../event-dikelola.php"; // Default redirect jika event_id tidak ada

if (isset($_GET['sertifikat_id']) && is_numeric($_GET['sertifikat_id'])) {
    $sertifikat_id = (int) $_GET['sertifikat_id'];
} else {
    $_SESSION['page_message'] = "ID Sertifikat tidak valid.";
    $_SESSION['page_message_type'] = 'danger';
    header("location: " . $redirect_url);
    exit;
}

if (isset($_GET['event_id']) && is_numeric($_GET['event_id'])) {
    $event_id_for_redirect = (int) $_GET['event_id'];
    $redirect_url = "../kelola-sertifikat.php?event_id=" . $event_id_for_redirect;
}

// 1. Dapatkan info sertifikat dan verifikasi kepemilikan event oleh panitia
$sertifikat_info = null;
$sql_get_info = "SELECT sd.file_path, sd.event_id FROM sertifikat_digital sd JOIN event e ON sd.event_id = e.event_id WHERE sd.sertifikat_id = ? AND e.panitia_id = ?";
if ($stmt_get_info = $mysqli->prepare($sql_get_info)) {
    $stmt_get_info->bind_param("ii", $sertifikat_id, $panitia_id_session);
    if ($stmt_get_info->execute()) {
        $result_info = $stmt_get_info->get_result();
        if ($result_info->num_rows == 1) {
            $sertifikat_info = $result_info->fetch_assoc();
        } else {
            $_SESSION['page_message'] = "Sertifikat tidak ditemukan atau Anda tidak memiliki hak akses untuk menghapusnya.";
            $_SESSION['page_message_type'] = 'danger';
            header("location: " . $redirect_url);
            exit;
        }
    } else {
        $_SESSION['page_message'] = "Gagal mengeksekusi query info sertifikat: " . $stmt_get_info->error;
        $_SESSION['page_message_type'] = 'danger';
        header("location: " . $redirect_url);
        exit;
    }
    $stmt_get_info->close();
} else {
    $_SESSION['page_message'] = "Gagal menyiapkan query info sertifikat: " . $mysqli->error;
    $_SESSION['page_message_type'] = 'danger';
    header("location: " . $redirect_url);
    exit;
}

// 2. Hapus entri dari database
$sql_delete_db = "DELETE FROM sertifikat_digital WHERE sertifikat_id = ?";
if ($stmt_delete_db = $mysqli->prepare($sql_delete_db)) {
    $stmt_delete_db->bind_param("i", $sertifikat_id);
    if ($stmt_delete_db->execute()) {
        if ($stmt_delete_db->affected_rows > 0) {
            // 3. Hapus file fisik jika ada
            $file_path_on_server = $base_dir . $sertifikat_info['file_path'];
            if (!empty($sertifikat_info['file_path']) && file_exists($file_path_on_server)) {
                if (!unlink($file_path_on_server)) {
                    $_SESSION['page_message'] = "Sertifikat berhasil dihapus dari database, tetapi gagal menghapus file fisik.";
                    $_SESSION['page_message_type'] = 'warning'; // Warning, not error
                } else {
                    $_SESSION['page_message'] = "Sertifikat berhasil dihapus.";
                    $_SESSION['page_message_type'] = 'success';
                }
            } else {
                $_SESSION['page_message'] = "Sertifikat berhasil dihapus dari database. File fisik tidak ditemukan.";
                $_SESSION['page_message_type'] = 'warning';
            }
        } else {
            $_SESSION['page_message'] = "Sertifikat tidak ditemukan di database.";
            $_SESSION['page_message_type'] = 'danger';
        }
    } else {
        $_SESSION['page_message'] = "Gagal menghapus sertifikat dari database: " . $stmt_delete_db->error;
        $_SESSION['page_message_type'] = 'danger';
    }
    $stmt_delete_db->close();
} else {
    $_SESSION['page_message'] = "Gagal menyiapkan query hapus sertifikat: " . $mysqli->error;
    $_SESSION['page_message_type'] = 'danger';
}

$mysqli->close();
header("location: " . $redirect_url);
exit;
?>