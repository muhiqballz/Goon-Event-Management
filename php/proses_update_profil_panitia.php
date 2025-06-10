<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $_SESSION['login_error'] = "Akses ditolak. Silakan login sebagai panitia.";
    header("location: ../login.php");
    exit;
}

$panitia_id = $_SESSION["user_id"];
$errors = [];

// Data yang akan di-repopulate jika ada error
$repopulate_data = [
    'panitiaFullName' => '',
    'panitiaPhoneNumber' => ''
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $repopulate_data['panitiaFullName'] = trim($_POST['panitiaFullName']);
    $repopulate_data['panitiaPhoneNumber'] = trim($_POST['panitiaPhoneNumber']);

    $panitiaFullName = trim($_POST['panitiaFullName']);
    $panitiaPhoneNumber = trim($_POST['panitiaPhoneNumber']);
    $currentPassword = $_POST['currentPassword'];
    $newPassword = $_POST['newPassword'];
    $confirmNewPassword = $_POST['confirmNewPassword'];

    if (empty($panitiaFullName)) {
        $errors[] = "Nama panitia/organisasi wajib diisi.";
    }

    if (!empty($panitiaPhoneNumber) && !preg_match('/^[0-9\-\+\s\(\)]{7,20}$/', $panitiaPhoneNumber)) {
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
            $sql_check_pass = "SELECT password FROM panitia WHERE panitia_id = ?";
            if ($stmt_check_pass = $mysqli->prepare($sql_check_pass)) {
                $stmt_check_pass->bind_param("i", $panitia_id);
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

    if (isset($_FILES["fotoProfilPanitia"]) && $_FILES["fotoProfilPanitia"]["error"] == UPLOAD_ERR_OK) {
        $target_base_dir = "../uploads/profile_pictures/"; 
        if (!is_dir($target_base_dir)) {
            if (!mkdir($target_base_dir, 0777, true) && !is_dir($target_base_dir)) {
                 $errors[] = 'Gagal membuat direktori upload foto profil: ' . $target_base_dir;
            }
        }

        if (empty($errors)) {
            $imageFileType = strtolower(pathinfo($_FILES["fotoProfilPanitia"]["name"], PATHINFO_EXTENSION));
            $new_foto_filename = "panitia_" . $panitia_id . "_" . uniqid() . "." . $imageFileType;
            $target_file_path_server = $target_base_dir . $new_foto_filename;
            $uploadOkFoto = 1;

            $checkFoto = getimagesize($_FILES["fotoProfilPanitia"]["tmp_name"]);
            if ($checkFoto === false) { $errors[] = "File foto profil bukan gambar."; $uploadOkFoto = 0; }
            if ($_FILES["fotoProfilPanitia"]["size"] > 1048576) { $errors[] = "Ukuran file foto profil terlalu besar (maks 1MB)."; $uploadOkFoto = 0; }
            $allowed_foto_types = ["jpg", "png", "jpeg"];
            if (!in_array($imageFileType, $allowed_foto_types)) { $errors[] = "Hanya format JPG, JPEG, PNG yang diperbolehkan untuk foto profil."; $uploadOkFoto = 0; }

            if ($uploadOkFoto == 1) {
                $sql_get_old_foto = "SELECT foto_profil_path FROM panitia WHERE panitia_id = ?";
                if($stmt_get_old = $mysqli->prepare($sql_get_old_foto)){
                    $stmt_get_old->bind_param("i", $panitia_id);
                    $stmt_get_old->execute();
                    $stmt_get_old->bind_result($old_foto_path);
                    $stmt_get_old->fetch();
                    $stmt_get_old->close();
                }

                if (move_uploaded_file($_FILES["fotoProfilPanitia"]["tmp_name"], $target_file_path_server)) {
                    $new_foto_profil_path_db = "uploads/profile_pictures/" . $new_foto_filename;
                    $update_foto_sql_part = ", foto_profil_path = ?";
                } else {
                    $errors[] = "Maaf, terjadi kesalahan saat mengupload foto profil baru Anda.";
                }
            }
        }
    } elseif (isset($_FILES["fotoProfilPanitia"]) && $_FILES["fotoProfilPanitia"]["error"] != UPLOAD_ERR_NO_FILE && $_FILES["fotoProfilPanitia"]["error"] != UPLOAD_ERR_OK) {
        $errors[] = "Terjadi kesalahan dengan file foto profil yang diupload. Kode Error: " . $_FILES["fotoProfilPanitia"]["error"];
    }

    if (empty($errors)) {
        $sql_update_profil = "UPDATE panitia SET nama_panitia = ?, no_telepon = ? " . $update_password_sql_part . $update_foto_sql_part . " WHERE panitia_id = ?";
        
        $params_type = "ss";
        $params_values = [$panitiaFullName, $panitiaPhoneNumber];

        if ($new_hashed_password !== null) {
            $params_type .= "s";
            $params_values[] = $new_hashed_password;
        }
        if ($new_foto_profil_path_db !== null) {
            $params_type .= "s";
            $params_values[] = $new_foto_profil_path_db;
        }
        $params_type .= "i";
        $params_values[] = $panitia_id;

        if ($stmt_update = $mysqli->prepare($sql_update_profil)) {
            $stmt_update->bind_param($params_type, ...$params_values);

            if ($stmt_update->execute()) {
                $_SESSION['profile_feedback_message'] = "Profil panitia berhasil diperbarui.";
                $_SESSION['profile_feedback_type'] = 'success';
                
                $_SESSION["user_nama"] = $panitiaFullName; 
                if ($new_foto_profil_path_db !== null && $old_foto_path && $old_foto_path != $new_foto_profil_path_db && file_exists("../".$old_foto_path)) {
                    unlink("../".$old_foto_path); 
                }
                 if (isset($_SESSION['user_phone']) && !empty($panitiaPhoneNumber)) $_SESSION['user_phone'] = $panitiaPhoneNumber;


            } else {
                $_SESSION['profile_feedback_message'] = "Gagal memperbarui profil panitia: " . $stmt_update->error;
                $_SESSION['profile_feedback_type'] = 'danger';
                if ($new_foto_profil_path_db !== null && file_exists("../".$new_foto_profil_path_db)) {
                     unlink("../".$new_foto_profil_path_db); 
                }
            }
            $stmt_update->close();
        } else {
            $_SESSION['profile_feedback_message'] = "Gagal menyiapkan pembaruan profil panitia: " . $mysqli->error;
            $_SESSION['profile_feedback_type'] = 'danger';
            if ($new_foto_profil_path_db !== null && file_exists("../".$new_foto_profil_path_db)) {
                unlink("../".$new_foto_profil_path_db);
            }
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['profile_feedback_message'] = "Gagal memperbarui profil. Silakan periksa error di bawah ini:";
        $_SESSION['profile_feedback_type'] = 'danger';
        $_SESSION['profile_form_errors_detail'] = $errors; 
        $_SESSION['profile_form_input'] = $repopulate_data;
    }

    header("location: ../profil-panitia.php");
    exit;

} else {
    header("location: ../profil-panitia.php");
    exit;
}
$mysqli->close();
?>