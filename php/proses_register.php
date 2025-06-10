<?php
session_start();
require_once 'config.php';

$errors = [];
$input_fullName = "";
$input_email = "";
$input_phoneNumber = "";
$input_userRole = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $input_fullName = trim($_POST['fullName']);
    $input_email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirmPassword'];
    $input_userRole = isset($_POST['userRole']) ? $_POST['userRole'] : '';
    $input_phoneNumber = isset($_POST['phoneNumber']) ? trim($_POST['phoneNumber']) : null;

    if (empty($input_fullName)) {
        $errors[] = "Nama lengkap wajib diisi.";
    }
    if (empty($input_email)) {
        $errors[] = "Email wajib diisi.";
    } elseif (!filter_var($input_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid.";
    }
    if (empty($password)) {
        $errors[] = "Password wajib diisi.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password minimal 6 karakter.";
    }
    if ($password !== $confirmPassword) {
        $errors[] = "Konfirmasi password tidak cocok.";
    }
    if (empty($input_userRole) || !in_array($input_userRole, ['peserta', 'panitia'])) {
        $errors[] = "Peran pengguna tidak valid.";
    }
    if (!empty($input_phoneNumber) && !preg_match('/^[0-9\-\+\s\(\)]{7,20}$/', $input_phoneNumber)) {
        $errors[] = "Format nomor telepon tidak valid.";
    }

    if (empty($errors)) {
        $tableName = ($input_userRole == 'peserta') ? 'peserta' : 'panitia';
        $emailCheckSql = "SELECT email FROM " . $tableName . " WHERE email = ?";
        
        if ($stmt_check = $mysqli->prepare($emailCheckSql)) {
            $stmt_check->bind_param("s", $param_email_check);
            $param_email_check = $input_email;
            
            if ($stmt_check->execute()) {
                $stmt_check->store_result();
                if ($stmt_check->num_rows == 1) {
                    $errors[] = "Email ini sudah terdaftar sebagai " . $input_userRole . ".";
                }
            } else {
                $errors[] = "Terjadi kesalahan saat memeriksa email.";
            }
            $stmt_check->close();
        } else {
            $errors[] = "Gagal menyiapkan pemeriksaan email.";
        }
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $insertSql = "";
        $param_types = "ssss"; 
        $name_column = "";

        if ($input_userRole == 'peserta') {
            $name_column = "nama_lengkap";
            $insertSql = "INSERT INTO peserta (nama_lengkap, email, password, no_telepon) VALUES (?, ?, ?, ?)";
        } else { 
            $name_column = "nama_panitia";
            $insertSql = "INSERT INTO panitia (nama_panitia, email, password, no_telepon) VALUES (?, ?, ?, ?)";
        }

        if ($stmt_insert = $mysqli->prepare($insertSql)) {
            $stmt_insert->bind_param($param_types, $param_name_val, $param_email_val, $param_password_val, $param_phone_val);
            
            $param_name_val = $input_fullName;
            $param_email_val = $input_email;
            $param_password_val = $hashed_password;
            $param_phone_val = $input_phoneNumber;
            
            if ($stmt_insert->execute()) {
                $_SESSION['registration_success'] = "Registrasi berhasil! Silakan login.";
                header("location: ../login.php");
                exit;
            } else {
                $errors[] = "Gagal menyimpan data.";
            }
            $stmt_insert->close();
        } else {
             $errors[] = "Gagal menyiapkan pernyataan simpan data: " . $mysqli->error;
        }
    }
    
    if (!empty($errors)) {
        $_SESSION['registration_errors'] = $errors;
        $_SESSION['registration_input'] = [
            'fullName' => $input_fullName,
            'email' => $input_email,
            'phoneNumber' => $input_phoneNumber,
            'userRole' => $input_userRole
        ];
        header("location: ../register.php");
        exit;
    }

    $mysqli->close();
} else {
    header("location: ../register.php");
    exit;
}
?>