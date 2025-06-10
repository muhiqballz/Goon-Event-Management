<?php
session_start();
require_once 'config.php'; // Pastikan config.php ada di dalam folder php atau sesuaikan path

header('Content-Type: application/json');
$response = ['success' => false, 'message' => 'Terjadi kesalahan yang tidak diketahui.'];

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $response['message'] = 'Akses ditolak. Anda tidak memiliki izin untuk melakukan aksi ini.';
    echo json_encode($response);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    $response['message'] = 'Metode request tidak valid.';
    echo json_encode($response);
    exit;
}

if (!isset($_POST['event_id']) || !is_numeric($_POST['event_id'])) {
    $response['message'] = 'ID event tidak valid atau tidak disertakan.';
    echo json_encode($response);
    exit;
}

$event_id_to_delete = intval($_POST['event_id']);
$panitia_id_session = $_SESSION["user_id"];

// Validasi apakah panitia_id_session adalah integer (seharusnya sudah dari session)
if (!is_numeric($panitia_id_session)) {
    $response['message'] = 'ID Panitia tidak valid.';
    echo json_encode($response);
    exit;
}


// Siapkan statement SQL untuk menghapus event
// Pastikan hanya panitia yang bersangkutan yang bisa menghapus eventnya
$sql = "DELETE FROM event WHERE event_id = ? AND panitia_id = ?";

if ($stmt = $mysqli->prepare($sql)) {
    $stmt->bind_param("ii", $event_id_to_delete, $panitia_id_session);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            $response['success'] = true;
            $response['message'] = 'Event berhasil dihapus secara permanen.';
        } else {
            // Tidak ada baris yang terpengaruh, bisa jadi event_id tidak ada atau bukan milik panitia ini
            $response['message'] = 'Event tidak ditemukan atau Anda tidak memiliki hak untuk menghapusnya.';
        }
    } else {
        // Error saat eksekusi statement
        $response['message'] = 'Gagal menghapus event dari database: ' . $stmt->error;
        // error_log("MySQL Execute Error: " . $stmt->error); // Untuk logging di server
    }
    $stmt->close();
} else {
    // Error saat mempersiapkan statement
    $response['message'] = 'Gagal mempersiapkan statement database: ' . $mysqli->error;
    // error_log("MySQL Prepare Error: " . $mysqli->error); // Untuk logging di server
}

$mysqli->close();
echo json_encode($response);
?>