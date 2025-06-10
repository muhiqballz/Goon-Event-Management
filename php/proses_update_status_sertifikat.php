<?php
session_start();
require_once 'config.php'; // Pastikan path ke config.php benar

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $_SESSION['page_message'] = "Akses ditolak. Silakan login sebagai panitia.";
    $_SESSION['page_message_type'] = 'danger';
    header("location: ../login.php");
    exit;
}

$panitia_id_session = $_SESSION["user_id"];
$sertifikat_id = null;
$new_status = null;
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

if (isset($_GET['status'])) {
    $new_status = trim($_GET['status']);
    // Validasi status yang diperbolehkan
    if (!in_array($new_status, ['siap_diunduh', 'sudah_diunduh_panitia_saja'])) {
        $_SESSION['page_message'] = "Status sertifikat tidak valid.";
        $_SESSION['page_message_type'] = 'danger';
        header("location: " . $redirect_url);
        exit;
    }
} else {
    $_SESSION['page_message'] = "Parameter status tidak ditemukan.";
    $_SESSION['page_message_type'] = 'danger';
    header("location: " . $redirect_url);
    exit;
}

// 1. Verifikasi kepemilikan sertifikat melalui event_id dan panitia_id
$sql_check_owner = "SELECT sd.sertifikat_id FROM sertifikat_digital sd JOIN event e ON sd.event_id = e.event_id WHERE sd.sertifikat_id = ? AND e.panitia_id = ?";
if ($stmt_check_owner = $mysqli->prepare($sql_check_owner)) {
    $stmt_check_owner->bind_param("ii", $sertifikat_id, $panitia_id_session);
    if ($stmt_check_owner->execute()) {
        $stmt_check_owner->store_result();
        if ($stmt_check_owner->num_rows == 0) {
            $_SESSION['page_message'] = "Anda tidak berhak mengubah status sertifikat ini.";
            $_SESSION['page_message_type'] = 'danger';
            header("location: " . $redirect_url);
            exit;
        }
    } else {
        $_SESSION['page_message'] = "Gagal mengeksekusi query verifikasi kepemilikan.";
        $_SESSION['page_message_type'] = 'danger';
        header("location: " . $redirect_url);
        exit;
    }
    $stmt_check_owner->close();
} else {
    $_SESSION['page_message'] = "Gagal menyiapkan query verifikasi kepemilikan.";
    $_SESSION['page_message_type'] = 'danger';
    header("location: " . $redirect_url);
    exit;
}

// 2. Update status sertifikat di database
$sql_update_status = "UPDATE sertifikat_digital SET status_unduh = ? WHERE sertifikat_id = ?";
if ($stmt_update = $mysqli->prepare($sql_update_status)) {
    $stmt_update->bind_param("si", $new_status, $sertifikat_id);
    if ($stmt_update->execute()) {
        if ($stmt_update->affected_rows > 0) {
            $_SESSION['page_message'] = "Status sertifikat berhasil diperbarui menjadi '" . str_replace('_', ' ', $new_status) . "'.";
            $_SESSION['page_message_type'] = 'success';
        } else {
            $_SESSION['page_message'] = "Tidak ada perubahan status atau sertifikat tidak ditemukan.";
            $_SESSION['page_message_type'] = 'info';
        }
    } else {
        $_SESSION['page_message'] = "Gagal memperbarui status sertifikat: " . $stmt_update->error;
        $_SESSION['page_message_type'] = 'danger';
    }
    $stmt_update->close();
} else {
    $_SESSION['page_message'] = "Gagal menyiapkan query update status: " . $mysqli->error;
    $_SESSION['page_message_type'] = 'danger';
}

$mysqli->close();
header("location: " . $redirect_url);
exit;
?>