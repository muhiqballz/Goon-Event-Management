<?php
session_start();
require_once 'config.php';

$email = "";
$password = "";
$login_error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (empty(trim($_POST["email"]))) {
        $login_error = "Email wajib diisi.";
    } else {
        $email = trim($_POST["email"]);
    }

    if (empty(trim($_POST["password"]))) {
        $login_error = "Password wajib diisi.";
    } else {
        $password = trim($_POST["password"]);
    }

    if (empty($login_error)) {
        $user_found = false;
        $user_role = null;
        $user_id = null;
        $user_nama = null;
        $hashed_password_db = null;

        $sql_peserta = "SELECT peserta_id, nama_lengkap, email, password FROM peserta WHERE email = ?";
        if ($stmt_peserta = $mysqli->prepare($sql_peserta)) {
            $stmt_peserta->bind_param("s", $param_email);
            $param_email = $email;

            if ($stmt_peserta->execute()) {
                $stmt_peserta->store_result();
                if ($stmt_peserta->num_rows == 1) {
                    $stmt_peserta->bind_result($id, $nama, $email_db, $hashed_pass);
                    if ($stmt_peserta->fetch()) {
                        $user_found = true;
                        $user_role = 'peserta';
                        $user_id = $id;
                        $user_nama = $nama;
                        $hashed_password_db = $hashed_pass;
                    }
                }
            }
            $stmt_peserta->close();
        }

        if (!$user_found) {
            $sql_panitia = "SELECT panitia_id, nama_panitia, email, password FROM panitia WHERE email = ?";
            if ($stmt_panitia = $mysqli->prepare($sql_panitia)) {
                $stmt_panitia->bind_param("s", $param_email);
                $param_email = $email;

                if ($stmt_panitia->execute()) {
                    $stmt_panitia->store_result();
                    if ($stmt_panitia->num_rows == 1) {
                        $stmt_panitia->bind_result($id, $nama, $email_db, $hashed_pass);
                        if ($stmt_panitia->fetch()) {
                            $user_found = true;
                            $user_role = 'panitia';
                            $user_id = $id;
                            $user_nama = $nama;
                            $hashed_password_db = $hashed_pass;
                        }
                    }
                }
                $stmt_panitia->close();
            }
        }

        if ($user_found) {
            if (password_verify($password, $hashed_password_db)) {
                session_regenerate_id(true);
                $_SESSION["loggedin"] = true;
                $_SESSION["user_id"] = $user_id;
                $_SESSION["user_nama"] = $user_nama;
                $_SESSION["user_role"] = $user_role;
                $_SESSION["user_email"] = $email;

                if ($user_role == 'peserta') {
                    header("location: ../index.php"); // Arahkan ke dashboard peserta
                } elseif ($user_role == 'panitia') {
                    header("location: ../dashboard-panitia.php"); // Arahkan ke dashboard panitia
                }
                exit;
            } else {
                $login_error = "Email atau password yang Anda masukkan salah.";
            }
        } else {
            $login_error = "Email atau password yang Anda masukkan salah.";
        }
    }

    if (!empty($login_error)) {
        $_SESSION['login_error'] = $login_error;
        header("location: ../login.php");
        exit;
    }
    $mysqli->close();
} else {
    header("location: ../login.php");
    exit;
}
?>