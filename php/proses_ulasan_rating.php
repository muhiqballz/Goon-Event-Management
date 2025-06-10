<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'peserta') {
    $_SESSION['login_error'] = "Silakan login sebagai peserta untuk memberi ulasan.";
    header("location: ../login.php");
    exit;
}

$peserta_id = $_SESSION["user_id"];
$event_id = null;
$rating = null;
$ulasan_teks = "";

$error_message = "";
$success_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['event_id']) && !empty(trim($_POST['event_id'])) && is_numeric($_POST['event_id'])) {
        $event_id = (int) trim($_POST['event_id']);
    } else {
        $error_message = "ID Event tidak valid.";
    }

    if (isset($_POST['rating']) && !empty(trim($_POST['rating'])) && is_numeric($_POST['rating'])) {
        $rating = (int) trim($_POST['rating']);
        if ($rating < 1 || $rating > 5) {
            $error_message = "Rating harus antara 1 dan 5.";
        }
    } else {
        $error_message = "Rating wajib diisi.";
    }

    if (isset($_POST['ulasan_teks']) && !empty(trim($_POST['ulasan_teks']))) {
        $ulasan_teks = trim($_POST['ulasan_teks']);
    } else {
        $error_message = "Ulasan tidak boleh kosong.";
    }

    if (empty($error_message) && $event_id !== null) {
        // Verifikasi tambahan: Apakah peserta ini berhak memberi ulasan untuk event ini?
        // 1. Cek apakah event sudah selesai
        // 2. Cek apakah peserta terdaftar & hadir (jika status hadir diimplementasikan)
        // 3. Cek apakah peserta belum pernah memberi ulasan untuk event ini
        
        $sql_verify = "SELECT e.event_id 
                       FROM event e
                       JOIN pendaftaran_event pe ON e.event_id = pe.event_id
                       WHERE e.event_id = ? 
                         AND pe.peserta_id = ? 
                         AND (e.status_event = 'selesai' OR e.tanggal_selesai_event < CURDATE())";
        
        $can_proceed_with_review = false;
        if ($stmt_verify = $mysqli->prepare($sql_verify)) {
            $stmt_verify->bind_param("ii", $event_id, $peserta_id);
            $stmt_verify->execute();
            $stmt_verify->store_result();
            if ($stmt_verify->num_rows === 1) {
                $can_proceed_with_review = true;
            } else {
                $error_message = "Anda tidak dapat memberi ulasan untuk event ini (mungkin belum selesai atau Anda tidak terdaftar).";
            }
            $stmt_verify->close();
        } else {
            $error_message = "Gagal memverifikasi event untuk ulasan.";
        }

        if ($can_proceed_with_review) {
            $sql_check_existing_review = "SELECT ulasan_id FROM ulasan_dan_rating WHERE event_id = ? AND peserta_id = ?";
            if ($stmt_check_exist = $mysqli->prepare($sql_check_existing_review)) {
                $stmt_check_exist->bind_param("ii", $event_id, $peserta_id);
                $stmt_check_exist->execute();
                $stmt_check_exist->store_result();
                if ($stmt_check_exist->num_rows > 0) {
                    $error_message = "Anda sudah pernah memberikan ulasan untuk event ini.";
                    $can_proceed_with_review = false; 
                }
                $stmt_check_exist->close();
            } else {
                 $error_message = "Gagal memeriksa ulasan yang sudah ada.";
                 $can_proceed_with_review = false;
            }
        }


        if ($can_proceed_with_review && empty($error_message)) {
            $sql_insert_review = "INSERT INTO ulasan_dan_rating (event_id, peserta_id, rating, isi_ulasan, tanggal_ulasan) 
                                  VALUES (?, ?, ?, ?, NOW())";
            if ($stmt_insert = $mysqli->prepare($sql_insert_review)) {
                $stmt_insert->bind_param("iiis", $event_id, $peserta_id, $rating, $ulasan_teks);
                if ($stmt_insert->execute()) {
                    $_SESSION['page_message'] = "Terima kasih! Ulasan dan rating Anda telah berhasil dikirim.";
                    $_SESSION['page_message_type'] = 'success';
                    header("location: ../event-saya.php"); // Arahkan ke halaman event saya
                    exit;
                } else {
                    $error_message = "Gagal menyimpan ulasan Anda: " . $stmt_insert->error;
                }
                $stmt_insert->close();
            } else {
                $error_message = "Gagal menyiapkan penyimpanan ulasan: " . $mysqli->error;
            }
        }
    }

    // Jika ada error, kembali ke halaman beri ulasan dengan pesan error
    if (!empty($error_message)) {
        $_SESSION['page_message'] = $error_message;
        $_SESSION['page_message_type'] = 'danger';
        // Simpan input untuk repopulasi jika perlu (opsional untuk form ini karena sederhana)
        // $_SESSION['review_form_input'] = ['rating' => $rating, 'ulasan_teks' => $ulasan_teks];
        if ($event_id) {
            header("location: ../beri-ulasan.php?event_id=" . $event_id);
        } else {
            header("location: ../event-saya.php"); // Fallback jika event_id tidak ada
        }
        exit;
    }

} else {
    $_SESSION['page_message'] = "Aksi tidak valid atau data tidak lengkap.";
    $_SESSION['page_message_type'] = 'danger';
    header("location: ../event-saya.php"); 
    exit;
}

$mysqli->close();
?>