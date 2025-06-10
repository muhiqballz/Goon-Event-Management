<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'peserta') {
    $_SESSION['login_error'] = "Akses ditolak. Silakan login sebagai peserta.";
    header("location: ../login.php");
    exit;
}

$peserta_id = $_SESSION["user_id"];
$errors = [];
$updated_fields = [];

// Data yang akan di-repopulate jika ada error
$repopulate_data = [
    'fullName' => '',
    'phoneNumber' => ''
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $repopulate_data['fullName'] = trim($_POST['fullName']);
    $repopulate_data['phoneNumber'] = trim($_POST['phoneNumber']);

    $fullName = trim($_POST['fullName']);
    $phoneNumber = trim($_POST['phoneNumber']);
    $currentPassword = $_POST['currentPassword'];
    $newPassword = $_POST['newPassword'];
    $confirmNewPassword = $_POST['confirmNewPassword'];

    if (empty($fullName)) {
        $errors[] = "Nama lengkap wajib diisi.";
    }

    if (!empty($phoneNumber) && !preg_match('/^[0-9\-\+\s\(\)]{7,20}$/', $phoneNumber)) {
        $errors[] = "Format nomor telepon tidak valid.";
    }
    
    $update_password_sql_part = "";
    $new_hashed_password = null;

    if (!empty($newPassword)) {
        if (empty($currentPassword)) {
            $errors[] = "Password saat ini wajib diisi untuk mengubah password.";
        }
        if (strlen($newPassword) < 6) {
            $errors[] = "Password baru minimal 6 karakter.";
        }
        if ($newPassword !== $confirmNewPassword) {
            $errors[] = "Konfirmasi password baru tidak cocok.";
        }

        if (empty($errors)) {
            $sql_check_pass = "SELECT password FROM peserta WHERE peserta_id = ?";
            if ($stmt_check_pass = $mysqli->prepare($sql_check_pass)) {
                $stmt_check_pass->bind_param("i", $peserta_id);
                $stmt_check_pass->execute();
                $stmt_check_pass->bind_result($db_password_hash);
                if ($stmt_check_pass->fetch()) {
                    if (!password_verify($currentPassword, $db_password_hash)) {
                        $errors[] = "Password saat ini yang Anda masukkan salah.";
                    } else {
                        $new_hashed_password = password_hash($newPassword, PASSWORD_DEFAULT);
                        $update_password_sql_part = ", password = ?";
                    }
                } else {
                    $errors[] = "Gagal memverifikasi password saat ini.";
                }
                $stmt_check_pass->close();
            } else {
                 $errors[] = "Gagal menyiapkan pemeriksaan password.";
            }
        }
    }

    $new_foto_profil_path_db = null;
    $update_foto_sql_part = "";
    $old_foto_path = null;

    if (isset($_FILES["fotoProfil"]) && $_FILES["fotoProfil"]["error"] == UPLOAD_ERR_OK) {
        $target_base_dir = "../uploads/profile_pictures/"; // Pastikan folder ini ada dan writable
        if (!is_dir($target_base_dir)) {
            if (!mkdir($target_base_dir, 0777, true) && !is_dir($target_base_dir)) {
                 $errors[] = 'Gagal membuat direktori upload foto profil: ' . $target_base_dir;
            }
        }

        if (empty($errors)) {
            $imageFileType = strtolower(pathinfo($_FILES["fotoProfil"]["name"], PATHINFO_EXTENSION));
            $new_foto_filename = "peserta_" . $peserta_id . "_" . uniqid() . "." . $imageFileType;
            $target_file_path_server = $target_base_dir . $new_foto_filename;
            $uploadOkFoto = 1;

            $checkFoto = getimagesize($_FILES["fotoProfil"]["tmp_name"]);
            if ($checkFoto === false) { $errors[] = "File foto profil bukan gambar."; $uploadOkFoto = 0; }
            if ($_FILES["fotoProfil"]["size"] > 1048576) { $errors[] = "Ukuran file foto profil terlalu besar (maks 1MB)."; $uploadOkFoto = 0; }
            $allowed_foto_types = ["jpg", "png", "jpeg"];
            if (!in_array($imageFileType, $allowed_foto_types)) { $errors[] = "Hanya format JPG, JPEG, PNG yang diperbolehkan untuk foto profil."; $uploadOkFoto = 0; }

            if ($uploadOkFoto == 1) {
                // Ambil path foto lama untuk dihapus jika ada dan upload baru berhasil
                $sql_get_old_foto = "SELECT foto_profil_path FROM peserta WHERE peserta_id = ?";
                if($stmt_get_old = $mysqli->prepare($sql_get_old_foto)){
                    $stmt_get_old->bind_param("i", $peserta_id);
                    $stmt_get_old->execute();
                    $stmt_get_old->bind_result($old_foto_path);
                    $stmt_get_old->fetch();
                    $stmt_get_old->close();
                }

                if (move_uploaded_file($_FILES["fotoProfil"]["tmp_name"], $target_file_path_server)) {
                    $new_foto_profil_path_db = "uploads/profile_pictures/" . $new_foto_filename;
                    $update_foto_sql_part = ", foto_profil_path = ?";
                } else {
                    $errors[] = "Maaf, terjadi kesalahan saat mengupload foto profil baru Anda.";
                }
            }
        }
    } elseif (isset($_FILES["fotoProfil"]) && $_FILES["fotoProfil"]["error"] != UPLOAD_ERR_NO_FILE && $_FILES["fotoProfil"]["error"] != UPLOAD_ERR_OK) {
        $errors[] = "Terjadi kesalahan dengan file foto profil yang diupload. Kode Error: " . $_FILES["fotoProfil"]["error"];
    }

    if (empty($errors)) {
        $sql_update_profil = "UPDATE peserta SET nama_lengkap = ?, no_telepon = ? " . $update_password_sql_part . $update_foto_sql_part . " WHERE peserta_id = ?";
        
        $params_type = "ss";
        $params_values = [$fullName, $phoneNumber];

        if ($new_hashed_password !== null) {
            $params_type .= "s";
            $params_values[] = $new_hashed_password;
        }
        if ($new_foto_profil_path_db !== null) {
            $params_type .= "s";
            $params_values[] = $new_foto_profil_path_db;
        }
        $params_type .= "i";
        $params_values[] = $peserta_id;

        if ($stmt_update = $mysqli->prepare($sql_update_profil)) {
            $stmt_update->bind_param($params_type, ...$params_values);

            if ($stmt_update->execute()) {
                $_SESSION['profile_feedback_message'] = "Profil berhasil diperbarui.";
                $_SESSION['profile_feedback_type'] = 'success';
                
                // Update session nama jika berubah
                $_SESSION["user_nama"] = $fullName; 
                if ($new_foto_profil_path_db !== null && $old_foto_path && $old_foto_path != $new_foto_profil_path_db && file_exists("../".$old_foto_path)) {
                    unlink("../".$old_foto_path); // Hapus foto lama
                }
                if (isset($_SESSION['user_phone']) && !empty($phoneNumber)) $_SESSION['user_phone'] = $phoneNumber;


            } else {
                $_SESSION['profile_feedback_message'] = "Gagal memperbarui profil: " . $stmt_update->error;
                $_SESSION['profile_feedback_type'] = 'danger';
                if ($new_foto_profil_path_db !== null && file_exists("../".$new_foto_profil_path_db)) {
                     unlink("../".$new_foto_profil_path_db); // Hapus foto baru jika update DB gagal
                }
            }
            $stmt_update->close();
        } else {
            $_SESSION['profile_feedback_message'] = "Gagal menyiapkan pembaruan profil: " . $mysqli->error;
            $_SESSION['profile_feedback_type'] = 'danger';
            if ($new_foto_profil_path_db !== null && file_exists("../".$new_foto_profil_path_db)) {
                unlink("../".$new_foto_profil_path_db);
            }
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['profile_feedback_message'] = "Gagal memperbarui profil. Silakan periksa error di bawah ini:";
        $_SESSION['profile_feedback_type'] = 'danger';
        $_SESSION['profile_form_errors_detail'] = $errors; // Simpan detail error untuk ditampilkan jika perlu
        $_SESSION['profile_form_input'] = $repopulate_data;
    }

    header("location: ../profil-saya.php");
    exit;

} else {
    header("location: ../profil-saya.php");
    exit;
}
$mysqli->close();
?>