<?php
session_start();
require_once 'config.php'; // Menggunakan config.php dari folder php

// Path absolut ke root direktori proyek Anda (UAS/) dari ROOT_PATH di config.php
$base_dir = ROOT_PATH; // Menggunakan konstanta global ROOT_PATH

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $_SESSION['login_error'] = "Silakan login sebagai panitia untuk membuat event.";
    header("location: ../login.php");
    exit;
}

$errors = [];
$panitia_id = $_SESSION["user_id"];

$input_data = [
    'eventName' => '', 'eventCategory' => '', 'eventStartDate' => '', 'eventStartTime' => '',
    'eventEndDate' => '', 'eventEndTime' => '', 'eventLocation' => '', 'eventDescription' => '',
    'eventAudience' => '', 'eventSpeakers' => '', 'eventAgenda' => '', 'eventPrice' => '0',
    'eventQuota' => '', 'eventRegDeadline' => '', 'contactName' => '', 'contactEmail' => '',
    'contactPhone' => '', 'action' => 'draft'
];

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    foreach ($input_data as $key => &$value) {
        if (isset($_POST[$key])) {
            $value = trim($_POST[$key]);
        }
    }
    unset($value);

    $eventName = $input_data['eventName'];
    $eventCategory = $input_data['eventCategory'];
    $eventStartDate = $input_data['eventStartDate'];
    $eventStartTime = $input_data['eventStartTime'];
    $eventEndDate = $input_data['eventEndDate'];
    $eventEndTime = $input_data['eventEndTime'];
    $eventLocation = $input_data['eventLocation'];
    $eventDescription = $input_data['eventDescription'];
    $eventAudience = $input_data['eventAudience'];
    $eventSpeakers = $input_data['eventSpeakers'];
    $eventAgenda = $input_data['eventAgenda'];
    $eventPrice = $input_data['eventPrice']; // Akan dikonversi ke double di bind_param
    $eventQuota = !empty($input_data['eventQuota']) ? (int)$input_data['eventQuota'] : null; // Ini akan di-bind sebagai integer
    $eventRegDeadline = !empty($input_data['eventRegDeadline']) ? $input_data['eventRegDeadline'] : null;
    $contactName = $input_data['contactName'];
    $contactEmail = $input_data['contactEmail'];
    $contactPhone = $input_data['contactPhone'];
    $action = $input_data['action'];

    // --- Validasi Input Form ---
    if (empty($eventName)) { $errors[] = "Nama event wajib diisi."; }
    if (empty($eventCategory)) { $errors[] = "Kategori event wajib dipilih."; }
    if (empty($eventStartDate)) { $errors[] = "Tanggal mulai event wajib diisi."; }
    if (empty($eventStartTime)) { $errors[] = "Waktu mulai event wajib diisi."; }
    if (empty($eventEndDate)) { $errors[] = "Tanggal selesai event wajib diisi."; }
    if (empty($eventEndTime)) { $errors[] = "Waktu selesai event wajib diisi."; }
    if (!empty($eventStartDate) && !empty($eventEndDate)) {
        if (strtotime($eventEndDate) < strtotime($eventStartDate)) {
            $errors[] = "Tanggal selesai tidak boleh sebelum tanggal mulai.";
        } elseif (strtotime($eventEndDate) == strtotime($eventStartDate) && !empty($eventEndTime) && !empty($eventStartTime) && $eventEndTime <= $eventStartTime) {
            $errors[] = "Waktu selesai harus setelah waktu mulai jika tanggalnya sama.";
        }
    }
    if (empty($eventLocation)) { $errors[] = "Lokasi event wajib diisi."; }
    if (empty($eventDescription)) { $errors[] = "Deskripsi event wajib diisi."; }
    if (!is_numeric($eventPrice) || $eventPrice < 0) { $errors[] = "Harga tiket tidak valid."; }
    // Perbaikan: Harga tiket bisa 0, tapi pastikan tidak negatif.
    // if ($eventPrice < 0) { $errors[] = "Harga tiket tidak boleh negatif."; } // Sudah di cek di atas

    if ($eventQuota !== null && (!is_numeric($eventQuota) || $eventQuota < 1)) {
        $errors[] = "Kuota peserta tidak valid.";
    }

    // Perbaikan validasi batas akhir pendaftaran:
    // Jika batas pendaftaran kosong, biarkan saja (NULL di DB)
    // Jika ada, pastikan tidak sebelum tanggal mulai event
    if (!empty($eventRegDeadline)) {
        if (strtotime($eventRegDeadline) < strtotime($eventStartDate)) {
            $errors[] = "Batas akhir pendaftaran tidak boleh sebelum tanggal mulai event.";
        }
    }

    if (!empty($contactEmail) && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) { $errors[] = "Format email narahubung tidak valid."; }

    // --- Proses Upload Banner ---
    $banner_path_db = null;
    if (isset($_FILES["eventBanner"]) && $_FILES["eventBanner"]["error"] == UPLOAD_ERR_OK) {
        // Path target upload relatif dari root proyek (UAS/uploads/banners/)
        $target_dir_relative = "uploads/banners/";
        // Path absolut di server
        $target_dir_absolute = $base_dir . $target_dir_relative;

        // Buat direktori jika belum ada
        if (!is_dir($target_dir_absolute)) {
            if (!mkdir($target_dir_absolute, 0755, true)) { // Gunakan 0755 atau 0777 untuk pengembangan
                 $errors[] = 'Gagal membuat direktori upload: ' . $target_dir_absolute . '. Pastikan izin folder sudah benar.';
            }
        }

        // Lanjutkan validasi dan upload hanya jika tidak ada error path
        if(empty($errors)){
            $imageFileType = strtolower(pathinfo($_FILES["eventBanner"]["name"], PATHINFO_EXTENSION));
            $new_filename = uniqid('banner_', true) . '.' . $imageFileType;
            $target_file_full_path = $target_dir_absolute . $new_filename;
            $uploadOk = 1;

            $check = getimagesize($_FILES["eventBanner"]["tmp_name"]);
            if ($check === false) {
                $errors[] = "File yang diupload bukan gambar.";
                $uploadOk = 0;
            }
            if ($_FILES["eventBanner"]["size"] > 2097152) { // 2MB limit
                $errors[] = "Ukuran file banner terlalu besar (maks 2MB).";
                $uploadOk = 0;
            }
            $allowed_types = ["jpg", "png", "jpeg", "gif"];
            if (!in_array($imageFileType, $allowed_types)) {
                $errors[] = "Hanya format JPG, JPEG, PNG & GIF yang diperbolehkan untuk banner.";
                $uploadOk = 0;
            }

            if ($uploadOk == 1) {
                if (move_uploaded_file($_FILES["eventBanner"]["tmp_name"], $target_file_full_path)) {
                    // Simpan path yang relatif terhadap web root untuk database
                    $banner_path_db = $target_dir_relative . $new_filename;
                } else {
                    $errors[] = "Maaf, terjadi kesalahan saat mengupload file banner Anda. Error move_uploaded_file.";
                    // Tambahkan debug informasi error PHP upload
                    error_log("File upload failed: " . $_FILES["eventBanner"]["error"]);
                }
            }
        }
    } elseif (isset($_FILES["eventBanner"]) && $_FILES["eventBanner"]["error"] != UPLOAD_ERR_NO_FILE) {
        // Tangani error upload selain NO_FILE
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

    // Tentukan status event berdasarkan action tombol submit
    $status_event = ($action == 'publish') ? 'dipublikasikan' : 'draft';

    // --- Insert ke Database jika tidak ada error ---
    if (empty($errors)) {
        $sql = "INSERT INTO event (panitia_id, nama_event, deskripsi_event, tanggal_mulai_event, waktu_mulai_event, tanggal_selesai_event, waktu_selesai_event, lokasi_event, kategori_event, banner_path, harga_tiket, kuota_peserta, batas_pendaftaran, target_audiens, pembicara, agenda, narahubung_nama, narahubung_email, narahubung_telepon, status_event)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        if ($stmt = $mysqli->prepare($sql)) {
            // Perbaikan bind_param:
            // Jumlah karakter di string tipe data harus 20, sesuai dengan 20 placeholder '?'
            // issssssssdissssssss -> i, s x 8, d, i, s x 8. Ini 1 + 8 + 1 + 1 + 8 = 19
            // Seharusnya: issssssssdisssssssss
            //                   1 234567890 1 2 34567890 (Total 20)
            // (panitia_id) (nama_event - banner_path) (harga_tiket) (kuota_peserta) (batas_pendaftaran - status_event)
            $stmt->bind_param(
                "issssssssdisssssssss", // Perbaikan: Tambah satu 's' di akhir
                $panitia_id,
                $eventName,
                $eventDescription,
                $eventStartDate,
                $eventStartTime,
                $eventEndDate,
                $eventEndTime,
                $eventLocation,
                $eventCategory,
                $banner_path_db,
                $eventPrice, // ini adalah decimal(10,2)
                $eventQuota, // ini adalah int
                $eventRegDeadline,
                $eventAudience,
                $eventSpeakers,
                $eventAgenda,
                $contactName,
                $contactEmail,
                $contactPhone,
                $status_event
            );

            if ($stmt->execute()) {
                $_SESSION['success_message'] = "Event \"".htmlspecialchars($eventName)."\" berhasil dibuat dan disimpan sebagai " . (($status_event == 'draft') ? 'draft' : 'dipublikasikan') . "!";
                header("location: ../event-dikelola.php");
                exit;
            } else {
                $errors[] = "Gagal menyimpan event ke database: " . $stmt->error;
                // Optional: Untuk debugging lebih lanjut, Anda bisa log $stmt->errno dan $stmt->error
                // error_log("Database insert error: " . $stmt->error);
            }
            $stmt->close();
        } else {
            $errors[] = "Gagal menyiapkan pernyataan SQL: " . $mysqli->error;
            // Optional: error_log("SQL prepare error: " . $mysqli->error);
        }
    }

    // --- Redirect dengan Error jika ada ---
    if (!empty($errors)) {
        $_SESSION['form_errors'] = $errors;
        $_SESSION['form_input'] = $input_data;
        header("location: ../buat-event.php");
        exit;
    }
    // Jika tidak ada error dan berhasil redirect ke event-dikelola.php,
    // maka $mysqli->close() tidak akan tercapai.
    // Lebih baik tutup koneksi di akhir skrip atau saat tidak dibutuhkan lagi.
    $mysqli->close(); // Letakkan di luar if (!empty($errors)) untuk memastikan selalu tertutup jika ada error
} else {
    // Jika akses langsung ke file proses tanpa POST request
    header("location: ../buat-event.php");
    exit;
}
?>