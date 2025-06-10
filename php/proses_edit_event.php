<?php
session_start();
require_once 'config.php';

// Pastikan path ke root direktori proyek Anda
// Ini akan menjadi: /path/to/UAS_PBW_REVISI/UAS/
$base_dir = dirname(__DIR__) . DIRECTORY_SEPARATOR; 

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $_SESSION['login_error'] = "Silakan login sebagai panitia untuk mengedit event.";
    header("location: ../login.php");
    exit;
}

$errors = [];
$panitia_id_session = $_SESSION["user_id"];
$event_id_to_edit = null;

$input_data = []; // Untuk repopulasi jika error

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['event_id']) && !empty(trim($_POST['event_id'])) && is_numeric($_POST['event_id'])) {
        $event_id_to_edit = (int) trim($_POST['event_id']);
    } else {
        $errors[] = "ID Event tidak valid atau tidak disertakan.";
    }
    
    $input_data['event_id'] = $event_id_to_edit; 

    // Ambil semua data POST
    $input_data['nama_event'] = trim($_POST['nama_event'] ?? '');
    $input_data['kategori_event'] = trim($_POST['kategori_event'] ?? '');
    $input_data['tanggal_mulai_event'] = trim($_POST['tanggal_mulai_event'] ?? '');
    $input_data['waktu_mulai_event'] = trim($_POST['waktu_mulai_event'] ?? '');
    $input_data['tanggal_selesai_event'] = trim($_POST['tanggal_selesai_event'] ?? '');
    $input_data['waktu_selesai_event'] = trim($_POST['waktu_selesai_event'] ?? '');
    $input_data['lokasi_event'] = trim($_POST['lokasi_event'] ?? '');
    $input_data['deskripsi_event'] = trim($_POST['deskripsi_event'] ?? '');
    $input_data['target_audiens'] = trim($_POST['target_audiens'] ?? '');
    $input_data['pembicara'] = trim($_POST['pembicara'] ?? '');
    $input_data['agenda'] = trim($_POST['agenda'] ?? '');
    $input_data['harga_tiket'] = trim($_POST['harga_tiket'] ?? '0');
    $input_data['kuota_peserta'] = !empty(trim($_POST['kuota_peserta'] ?? '')) ? (int)trim($_POST['kuota_peserta']) : null;
    $input_data['batas_pendaftaran'] = !empty(trim($_POST['batas_pendaftaran'] ?? '')) ? trim($_POST['batas_pendaftaran']) : null;
    $input_data['narahubung_nama'] = trim($_POST['narahubung_nama'] ?? '');
    $input_data['narahubung_email'] = trim($_POST['narahubung_email'] ?? '');
    $input_data['narahubung_telepon'] = trim($_POST['narahubung_telepon'] ?? '');
    $input_data['status_event'] = trim($_POST['status_event'] ?? 'draft');

    // --- Validasi Input Form ---
    if (empty($input_data['nama_event'])) { $errors[] = "Nama event wajib diisi."; }
    if (empty($input_data['kategori_event'])) { $errors[] = "Kategori event wajib dipilih."; }
    if (empty($input_data['tanggal_mulai_event'])) { $errors[] = "Tanggal mulai event wajib diisi."; }
    if (empty($input_data['waktu_mulai_event'])) { $errors[] = "Waktu mulai event wajib diisi."; }
    if (empty($input_data['tanggal_selesai_event'])) { $errors[] = "Tanggal selesai event wajib diisi."; }
    if (empty($input_data['waktu_selesai_event'])) { $errors[] = "Waktu selesai event wajib diisi."; }
    if (!empty($input_data['tanggal_mulai_event']) && !empty($input_data['tanggal_selesai_event']) && strtotime($input_data['tanggal_selesai_event']) < strtotime($input_data['tanggal_mulai_event'])) { 
        $errors[] = "Tanggal selesai tidak boleh sebelum tanggal mulai.";
    } elseif (!empty($input_data['tanggal_mulai_event']) && !empty($input_data['tanggal_selesai_event']) && $input_data['tanggal_selesai_event'] == $input_data['tanggal_mulai_event'] && !empty($input_data['waktu_selesai_event']) && !empty($input_data['waktu_mulai_event']) && $input_data['waktu_selesai_event'] <= $input_data['waktu_mulai_event']) {
        $errors[] = "Waktu selesai harus setelah waktu mulai jika tanggalnya sama.";
    }
    if (empty($input_data['lokasi_event'])) { $errors[] = "Lokasi event wajib diisi."; }
    if (empty($input_data['deskripsi_event'])) { $errors[] = "Deskripsi event wajib diisi."; }
    if (!is_numeric($input_data['harga_tiket']) || $input_data['harga_tiket'] < 0) { $errors[] = "Harga tiket tidak valid."; }
    if ($input_data['kuota_peserta'] !== null && (!is_numeric($input_data['kuota_peserta']) || $input_data['kuota_peserta'] < 1)) { $errors[] = "Kuota peserta tidak valid."; }
    if (!empty($input_data['batas_pendaftaran']) && !empty($input_data['tanggal_mulai_event']) && strtotime($input_data['batas_pendaftaran']) > strtotime($input_data['tanggal_mulai_event'])) {
         $errors[] = "Batas akhir pendaftaran tidak boleh setelah tanggal mulai event.";
    }
     if (!empty($input_data['narahubung_email']) && !filter_var($input_data['narahubung_email'], FILTER_VALIDATE_EMAIL)) { $errors[] = "Format email narahubung tidak valid."; }
    if (!in_array($input_data['status_event'], ['draft', 'dipublikasikan', 'berlangsung', 'selesai', 'dibatalkan'])) { $errors[] = "Status event tidak valid.";}

    // --- Verifikasi Kepemilikan Event dan Ambil Banner Lama ---
    $current_banner_path = null;
    if ($event_id_to_edit !== null && empty($errors)) {
        $sql_check_owner = "SELECT panitia_id, banner_path FROM event WHERE event_id = ?";
        if($stmt_check_owner = $mysqli->prepare($sql_check_owner)){
            $stmt_check_owner->bind_param("i", $event_id_to_edit);
            $stmt_check_owner->execute();
            $stmt_check_owner->bind_result($owner_panitia_id, $db_banner_path);
            $stmt_check_owner->fetch();
            $stmt_check_owner->close();

            if($owner_panitia_id != $panitia_id_session){
                $errors[] = "Anda tidak berhak mengedit event ini.";
            } else {
                $current_banner_path = $db_banner_path; // Simpan path banner yang lama
            }
        } else {
            $errors[] = "Gagal memverifikasi kepemilikan event.";
        }
    }

    // --- Proses Upload Banner Baru (jika ada) ---
    $banner_path_db_update = $current_banner_path; // Default: pakai banner lama
    $update_banner_sql_part = "";

    if (isset($_FILES["eventBanner"]) && $_FILES["eventBanner"]["error"] == UPLOAD_ERR_OK) {
        $target_dir_relative = "uploads/banners/";
        $target_dir_absolute = $base_dir . $target_dir_relative;

        if (!is_dir($target_dir_absolute)) {
            if (!mkdir($target_dir_absolute, 0755, true)) {
                 $errors[] = 'Gagal membuat direktori upload: ' . $target_dir_absolute . '. Pastikan izin folder sudah benar.';
            }
        }
        
        if(empty($errors)){
            $imageFileType = strtolower(pathinfo($_FILES["eventBanner"]["name"], PATHINFO_EXTENSION));
            $new_filename = uniqid('banner_', true) . '.' . $imageFileType;
            $target_file_full_path = $target_dir_absolute . $new_filename;
            $uploadOk = 1;

            $check = getimagesize($_FILES["eventBanner"]["tmp_name"]);
            if ($check === false) { $errors[] = "File yang diupload bukan gambar."; $uploadOk = 0; }
            if ($_FILES["eventBanner"]["size"] > 2097152) { $errors[] = "Ukuran file banner terlalu besar (maks 2MB)."; $uploadOk = 0; }
            $allowed_types = ["jpg", "png", "jpeg", "gif"];
            if (!in_array($imageFileType, $allowed_types)) { $errors[] = "Hanya format JPG, JPEG, PNG & GIF yang diperbolehkan untuk banner."; $uploadOk = 0; }

            if ($uploadOk == 1) {
                if (move_uploaded_file($_FILES["eventBanner"]["tmp_name"], $target_file_full_path)) {
                    // Hapus banner lama jika ada dan berbeda dengan yang baru
                    if (!empty($current_banner_path) && file_exists($base_dir . $current_banner_path) && ($base_dir . $current_banner_path != $target_file_full_path)) {
                        unlink($base_dir . $current_banner_path);
                    }
                    $banner_path_db_update = $target_dir_relative . $new_filename; 
                    $update_banner_sql_part = ", banner_path = ?";
                } else {
                    $errors[] = "Maaf, terjadi kesalahan saat mengupload file banner baru Anda. Error move_uploaded_file.";
                }
            }
        }
    } elseif (isset($_FILES["eventBanner"]) && $_FILES["eventBanner"]["error"] != UPLOAD_ERR_NO_FILE) {
        $php_upload_errors = [
            UPLOAD_ERR_INI_SIZE   => 'Ukuran file terlalu besar dari PHP ini_size.',
            UPLOAD_ERR_FORM_SIZE  => 'Ukuran file terlalu besar dari MAX_FILE_SIZE form HTML.',
            UPLOAD_ERR_PARTIAL    => 'File hanya terupload sebagian.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder temp hilang.',
            UPLOAD_ERR_CANT_WRITE => 'Gagal menulis file ke disk.',
            UPLOAD_ERR_EXTENSION  => 'Ekstensi PHP menghentikan upload file.',
        ];
        $error_message = $php_upload_errors[$_FILES["eventBanner"]["error"]] ?? "Terjadi kesalahan tidak dikenal saat upload file banner. Kode Error: " . $_FILES["eventBanner"]["error"];
        $errors[] = $error_message;
    }

    // --- Update Database jika tidak ada error ---
    if (empty($errors) && $event_id_to_edit !== null) {
        $sql = "UPDATE event SET 
                    nama_event = ?, deskripsi_event = ?, tanggal_mulai_event = ?, waktu_mulai_event = ?, 
                    tanggal_selesai_event = ?, waktu_selesai_event = ?, lokasi_event = ?, kategori_event = ?, 
                    harga_tiket = ?, kuota_peserta = ?, batas_pendaftaran = ?, target_audiens = ?, 
                    pembicara = ?, agenda = ?, narahubung_nama = ?, narahubung_email = ?, 
                    narahubung_telepon = ?, status_event = ? " . $update_banner_sql_part . "
                WHERE event_id = ? AND panitia_id = ?";
        
        if ($stmt = $mysqli->prepare($sql)) {
            $param_types = "ssssssssdisissssss"; // Parameter sampai status_event

            $params_to_bind = [
                $input_data['nama_event'], $input_data['deskripsi_event'], $input_data['tanggal_mulai_event'], $input_data['waktu_mulai_event'],
                $input_data['tanggal_selesai_event'], $input_data['waktu_selesai_event'], $input_data['lokasi_event'], $input_data['kategori_event'],
                // Harga tiket dan kuota peserta
                $input_data['harga_tiket'], $input_data['kuota_peserta'],
                $input_data['batas_pendaftaran'], $input_data['target_audiens'],
                $input_data['pembicara'], $input_data['agenda'], $input_data['narahubung_nama'], $input_data['narahubung_email'],
                $input_data['narahubung_telepon'], $input_data['status_event']
            ];

            // Tambahkan banner_path_db_update jika ada update banner
            if (!empty($update_banner_sql_part)) {
                $param_types .= "s"; // Tambah 's' untuk banner_path
                $params_to_bind[] = $banner_path_db_update;
            }
            
            // Tambahkan event_id dan panitia_id untuk WHERE clause
            $param_types .= "ii";
            $params_to_bind[] = $event_id_to_edit;
            $params_to_bind[] = $panitia_id_session;

            // Bind parameter secara dinamis menggunakan call_user_func_array
            // Perlu referensi untuk bind_param
            $bind_names = array($param_types);
            for ($i = 0; $i < count($params_to_bind); $i++) {
                $bind_names[] = &$params_to_bind[$i];
            }
            call_user_func_array(array($stmt, 'bind_param'), $bind_names);

            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $_SESSION['success_message'] = "Event \"".htmlspecialchars($input_data['nama_event'])."\" berhasil diperbarui!";
                } else {
                     $_SESSION['success_message'] = "Tidak ada perubahan pada event \"".htmlspecialchars($input_data['nama_event'])."\" atau event tidak ditemukan.";
                }
                header("location: ../event-dikelola.php");
                exit;
            } else {
                $errors[] = "Gagal memperbarui event ke database: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $errors[] = "Gagal menyiapkan pernyataan SQL untuk update: " . $mysqli->error;
        }
    }

    // --- Redirect dengan Error jika ada ---
    if (!empty($errors)) {
        $_SESSION['edit_form_errors'] = $errors;
        $_SESSION['edit_form_input'] = $input_data; 
        header("location: ../edit-event.php?id=" . ($event_id_to_edit ? $event_id_to_edit : '')); 
        exit;
    }
    $mysqli->close();
} else {
    // Jika akses langsung ke file proses tanpa POST request
    header("location: ../event-dikelola.php");
    exit;
}
?>