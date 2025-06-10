<?php
session_start();
require_once 'config.php'; // Menggunakan config.php di folder yang sama

// Path absolut ke root direktori proyek Anda (UAS/) dari ROOT_PATH di config.php
$base_dir = ROOT_PATH;

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $_SESSION['page_message'] = "Akses ditolak. Silakan login sebagai panitia.";
    $_SESSION['page_message_type'] = 'danger';
    header("location: ../login.php");
    exit;
}

$panitia_id_session = $_SESSION["user_id"];
$event_id = null;
$peserta_id = null;
$redirect_url = "../kelola-sertifikat.php"; // Default redirect

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['event_id']) && !empty(trim($_POST['event_id'])) && is_numeric($_POST['event_id'])) {
        $event_id = (int) trim($_POST['event_id']);
        $redirect_url .= "?event_id=" . $event_id; // Tambahkan event_id ke URL redirect
    } else {
        $_SESSION['page_message'] = "ID Event tidak valid.";
        $_SESSION['page_message_type'] = 'danger';
        // Jika event_id tidak ada, redirect ke event-dikelola.php
        header("location: " . ($event_id ? $redirect_url : "../event-dikelola.php"));
        exit;
    }

    if (isset($_POST['peserta_id']) && !empty(trim($_POST['peserta_id'])) && is_numeric($_POST['peserta_id'])) {
        $peserta_id = (int) trim($_POST['peserta_id']);
    } else {
        $_SESSION['page_message'] = "ID Peserta tidak valid.";
        $_SESSION['page_message_type'] = 'danger';
        header("location: " . $redirect_url);
        exit;
    }

    // Verifikasi kepemilikan event oleh panitia
    $sql_event_check = "SELECT event_id FROM event WHERE event_id = ? AND panitia_id = ?";
    if ($stmt_event_check = $mysqli->prepare($sql_event_check)) {
        $stmt_event_check->bind_param("ii", $event_id, $panitia_id_session);
        $stmt_event_check->execute();
        $stmt_event_check->store_result();
        if ($stmt_event_check->num_rows == 0) {
            $_SESSION['page_message'] = "Anda tidak berhak mengelola sertifikat untuk event ini.";
            $_SESSION['page_message_type'] = 'danger';
            header("location: ../event-dikelola.php");
            exit;
        }
        $stmt_event_check->close();
    } else {
        $_SESSION['page_message'] = "Gagal memverifikasi event: " . $mysqli->error;
        $_SESSION['page_message_type'] = 'danger';
        header("location: " . $redirect_url);
        exit;
    }

    // Verifikasi peserta terdaftar di event (hanya yang terkonfirmasi/hadir)
    $sql_peserta_check = "SELECT pendaftaran_id FROM pendaftaran_event WHERE event_id = ? AND peserta_id = ? AND status_pendaftaran IN ('terkonfirmasi', 'hadir')";
    if ($stmt_peserta_check = $mysqli->prepare($sql_peserta_check)) {
        $stmt_peserta_check->bind_param("ii", $event_id, $peserta_id);
        $stmt_peserta_check->execute();
        $stmt_peserta_check->store_result();
        if ($stmt_peserta_check->num_rows == 0) {
            $_SESSION['page_message'] = "Peserta tidak terdaftar atau tidak memenuhi syarat untuk sertifikat di event ini.";
            $_SESSION['page_message_type'] = 'danger';
            header("location: " . $redirect_url);
            exit;
        }
        $stmt_peserta_check->close();
    } else {
        $_SESSION['page_message'] = "Gagal memverifikasi pendaftaran peserta: " . $mysqli->error;
        $_SESSION['page_message_type'] = 'danger';
        header("location: " . $redirect_url);
        exit;
    }

    $file_path_db = null;
    $original_filename = "";

    // --- Proses Upload File Sertifikat ---
    if (isset($_FILES["sertifikat_file"]) && $_FILES["sertifikat_file"]["error"] == UPLOAD_ERR_OK) {
        $target_relative_dir = "uploads/certificates/event_" . $event_id . "/";
        $target_absolute_dir = $base_dir . $target_relative_dir; // Menggunakan $base_dir (ROOT_PATH)

        // Buat direktori jika belum ada
        if (!is_dir($target_absolute_dir)) {
            if (!mkdir($target_absolute_dir, 0755, true) && !is_dir($target_absolute_dir)) { // Gunakan 0755
                $_SESSION['page_message'] = 'Gagal membuat direktori upload: ' . $target_absolute_dir . '. Pastikan izin folder sudah benar.';
                $_SESSION['page_message_type'] = 'danger';
                header("location: " . $redirect_url);
                exit;
            }
        }

        $original_filename = basename($_FILES["sertifikat_file"]["name"]);
        $fileType = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
        // Nama file unik untuk menghindari konflik dan menebak nama file
        $new_filename = "sertifikat_ev" . $event_id . "_p" . $peserta_id . "_" . uniqid() . "." . $fileType;
        $target_file_path_server = $target_absolute_dir . $new_filename;

        $uploadOk = 1;

        if ($_FILES["sertifikat_file"]["size"] > 5242880) { // 5MB limit
            $_SESSION['page_message'] = "Ukuran file sertifikat terlalu besar (maks 5MB).";
            $_SESSION['page_message_type'] = 'danger';
            $uploadOk = 0;
        }
        $allowed_types = ["pdf", "jpg", "jpeg", "png"];
        if (!in_array($fileType, $allowed_types)) {
            $_SESSION['page_message'] = "Hanya format PDF, JPG, JPEG, PNG yang diperbolehkan untuk sertifikat.";
            $_SESSION['page_message_type'] = 'danger';
            $uploadOk = 0;
        }

        if ($uploadOk == 1) {
            if (move_uploaded_file($_FILES["sertifikat_file"]["tmp_name"], $target_file_path_server)) {
                $file_path_db = $target_relative_dir . $new_filename; // Path relatif untuk database
            } else {
                // Detail error PHP untuk move_uploaded_file
                $php_move_errors = [
                    UPLOAD_ERR_INI_SIZE   => 'Ukuran file terlalu besar dari PHP ini_size.',
                    UPLOAD_ERR_FORM_SIZE  => 'Ukuran file terlalu besar dari MAX_FILE_SIZE form HTML.',
                    UPLOAD_ERR_PARTIAL    => 'File hanya terupload sebagian.',
                    UPLOAD_ERR_NO_TMP_DIR => 'Folder temp hilang.',
                    UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk.',
                    UPLOAD_ERR_EXTENSION  => 'Ekstensi PHP menghentikan upload file.',
                    UPLOAD_ERR_NO_FILE    => 'Tidak ada file yang diupload.'
                ];
                $error_code = $_FILES["sertifikat_file"]["error"];
                $error_message = $php_move_errors[$error_code] ?? "Terjadi kesalahan tidak dikenal saat memindahkan file. Kode: " . $error_code;
                $_SESSION['page_message'] = "Maaf, terjadi kesalahan saat mengupload file sertifikat Anda: " . $error_message;
                $_SESSION['page_message_type'] = 'danger';
            }
        }
    } elseif (isset($_FILES["sertifikat_file"]) && $_FILES["sertifikat_file"]["error"] != UPLOAD_ERR_NO_FILE) {
        $php_upload_errors = [ // Tambahkan detail error PHP
            UPLOAD_ERR_INI_SIZE   => 'Ukuran file terlalu besar dari PHP ini_size.',
            UPLOAD_ERR_FORM_SIZE  => 'Ukuran file terlalu besar dari MAX_FILE_SIZE form HTML.',
            UPLOAD_ERR_PARTIAL    => 'File hanya terupload sebagian.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temp hilang.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk.',
            UPLOAD_ERR_EXTENSION  => 'Ekstensi PHP menghentikan upload file.',
        ];
        $error_message = $php_upload_errors[$_FILES["sertifikat_file"]["error"]] ?? "Terjadi kesalahan tidak dikenal saat upload file sertifikat. Kode Error: " . $_FILES["sertifikat_file"]["error"];
        $_SESSION['page_message'] = $error_message;
        $_SESSION['page_message_type'] = 'danger';
    } else {
        $_SESSION['page_message'] = "Tidak ada file sertifikat yang diupload.";
        $_SESSION['page_message_type'] = 'danger';
    }

    // --- Simpan Data Sertifikat ke Database (UPSERT) ---
    if ($file_path_db !== null && ($_SESSION['page_message_type'] ?? '') != 'danger') { // Hanya proses jika upload berhasil dan tidak ada error sebelumnya
        $nama_sertifikat_db = "Sertifikat " . (!empty($original_filename) ? pathinfo($original_filename, PATHINFO_FILENAME) : "Event " . $event_id . " Peserta " . $peserta_id);
        $tanggal_terbit_db = date("Y-m-d");
        $status_unduh_db = 'siap_diunduh'; // Atur default status ke siap_diunduh saat pertama kali diunggah

        $sql_check_exist = "SELECT sertifikat_id, file_path FROM sertifikat_digital WHERE event_id = ? AND peserta_id = ?";
        $existing_cert_id = null;
        $old_file_path_db = null; // Ini adalah path dari DB

        if($stmt_check = $mysqli->prepare($sql_check_exist)){
            $stmt_check->bind_param("ii", $event_id, $peserta_id);
            $stmt_check->execute();
            $stmt_check->bind_result($existing_cert_id, $old_file_path_db);
            $stmt_check->fetch();
            $stmt_check->close();
        } else {
            $_SESSION['page_message'] = "Gagal menyiapkan pengecekan sertifikat lama: " . $mysqli->error;
            $_SESSION['page_message_type'] = 'danger';
            if (file_exists($target_file_path_server)) unlink($target_file_path_server); // Hapus file yang baru diupload jika gagal query check
            header("location: " . $redirect_url); exit;
        }

        $sql_upsert = "";
        if($existing_cert_id){
            $sql_upsert = "UPDATE sertifikat_digital SET nama_sertifikat = ?, file_path = ?, tanggal_terbit = ?, status_unduh = ? WHERE sertifikat_id = ?";
        } else {
            $sql_upsert = "INSERT INTO sertifikat_digital (event_id, peserta_id, nama_sertifikat, file_path, tanggal_terbit, status_unduh) VALUES (?, ?, ?, ?, ?, ?)";
        }

        if ($stmt_upsert = $mysqli->prepare($sql_upsert)) {
            if($existing_cert_id){
                $stmt_upsert->bind_param("ssssi", $nama_sertifikat_db, $file_path_db, $tanggal_terbit_db, $status_unduh_db, $existing_cert_id);
            } else {
                $stmt_upsert->bind_param("iissss", $event_id, $peserta_id, $nama_sertifikat_db, $file_path_db, $tanggal_terbit_db, $status_unduh_db);
            }

            if ($stmt_upsert->execute()) {
                // Hapus file lama jika ada dan berhasil diupdate dengan file baru yang berbeda
                // old_file_path_db adalah path dari DB (misal: uploads/certificates/...)
                // file_path_db adalah path baru yang disimpan di DB (juga uploads/certificates/...)
                if ($existing_cert_id && !empty($old_file_path_db) && ($old_file_path_db != $file_path_db) && file_exists($base_dir . $old_file_path_db)) {
                    unlink($base_dir . $old_file_path_db);
                }
                $_SESSION['page_message'] = "Sertifikat berhasil diupload/diupdate dan disiapkan untuk peserta.";
                $_SESSION['page_message_type'] = 'success';
            } else {
                $_SESSION['page_message'] = "Gagal menyimpan data sertifikat ke database: " . $stmt_upsert->error;
                $_SESSION['page_message_type'] = 'danger';
                // Jika gagal menyimpan ke DB, hapus file yang baru saja diupload ke server
                if (file_exists($target_file_path_server)) unlink($target_file_path_server);
            }
            $stmt_upsert->close();
        } else {
            $_SESSION['page_message'] = "Gagal menyiapkan penyimpanan data sertifikat: " . $mysqli->error;
            $_SESSION['page_message_type'] = 'danger';
            // Jika gagal menyiapkan query, hapus file yang baru saja diupload ke server
            if (file_exists($target_file_path_server)) unlink($target_file_path_server);
        }
    }
    // Redirect selalu dilakukan di akhir POST request
    header("location: " . $redirect_url);
    exit;

} else {
    // Jika diakses langsung tanpa POST request
    $_SESSION['page_message'] = "Aksi tidak valid.";
    $_SESSION['page_message_type'] = 'danger';
    header("location: ../event-dikelola.php"); // Redirect ke daftar event jika tanpa POST
    exit;
}
$mysqli->close(); // Tutup koneksi database
?>