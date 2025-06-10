<?php
session_start();
require_once 'php/config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'peserta') {
    $_SESSION['login_error'] = "Silakan login sebagai peserta untuk memberi ulasan.";
    header("location: login.php");
    exit;
}

$peserta_id_session = $_SESSION["user_id"];
$user_nama_session = htmlspecialchars($_SESSION["user_nama"]);

$event_id = null;
$event_data = null;
$can_review = false;
$error_message = "";
$page_feedback_message = $_SESSION['page_message'] ?? '';
$page_feedback_type = $_SESSION['page_message_type'] ?? '';

unset($_SESSION['page_message']);
unset($_SESSION['page_message_type']);

if (isset($_GET['event_id']) && !empty(trim($_GET['event_id'])) && is_numeric($_GET['event_id'])) {
    $event_id = (int) trim($_GET['event_id']);

    // 1. Fetch event details and check if participant was registered and event is completed
    $sql_check = "SELECT e.event_id, e.nama_event, e.status_event, e.tanggal_selesai_event, pe.pendaftaran_id
                  FROM event e
                  LEFT JOIN pendaftaran_event pe ON e.event_id = pe.event_id AND pe.peserta_id = ?
                  WHERE e.event_id = ?";
    
    if ($stmt_check = $mysqli->prepare($sql_check)) {
        $stmt_check->bind_param("ii", $peserta_id_session, $event_id);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows === 1) {
            $event_data = $result_check->fetch_assoc();

            if (empty($event_data['pendaftaran_id'])) {
                $error_message = "Anda tidak terdaftar pada event ini atau pendaftaran tidak ditemukan.";
            } elseif ($event_data['status_event'] !== 'selesai' && strtotime($event_data['tanggal_selesai_event']) >= time()) {
                $error_message = "Anda hanya dapat memberikan ulasan untuk event yang telah selesai.";
            } else {
                // 2. Check if already reviewed
                $sql_reviewed = "SELECT ulasan_id FROM ulasan_dan_rating WHERE event_id = ? AND peserta_id = ?";
                if ($stmt_reviewed = $mysqli->prepare($sql_reviewed)) {
                    $stmt_reviewed->bind_param("ii", $event_id, $peserta_id_session);
                    $stmt_reviewed->execute();
                    $stmt_reviewed->store_result();
                    if ($stmt_reviewed->num_rows > 0) {
                        $error_message = "Anda sudah pernah memberikan ulasan untuk event ini.";
                    } else {
                        $can_review = true; // All checks passed
                    }
                    $stmt_reviewed->close();
                } else {
                    $error_message = "Gagal memeriksa riwayat ulasan Anda.";
                }
            }
        } else {
            $error_message = "Event tidak ditemukan.";
        }
        $stmt_check->close();
    } else {
        $error_message = "Gagal menyiapkan data untuk ulasan.";
    }
} else {
    $error_message = "ID Event tidak valid atau tidak disertakan.";
}

if (!$can_review && empty($page_feedback_message) && !empty($error_message)) {
    // Jika tidak bisa review dan belum ada feedback dari proses sebelumnya, set error sebagai feedback
    $page_feedback_message = $error_message;
    $page_feedback_type = 'danger';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beri Ulasan: <?php echo $event_data ? htmlspecialchars($event_data['nama_event']) : 'Event'; ?> - Go-On</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Arial', sans-serif; background-color: #f4f7f9; color: #333; line-height: 1.6; }
        .navbar-brand img#navbarLogo { height: 35px; width: auto; vertical-align: middle; }
        .navbar .navbar-brand { font-weight: 700; font-size: 1.5rem; }
        .navbar .nav-link { font-size: 0.9rem; font-weight: 500; color: #555; }
        .navbar .nav-link:hover,
        .navbar .nav-item.active .nav-link { color: #d62828 !important; }
        .navbar .fa-user-circle { font-size: 1.3rem; }

        .page-header { background: linear-gradient(135deg, #ffc107, #fd7e14); color: #212529; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header h1 { font-weight: 700; font-size: 2.2rem; }
        .page-header .event-name-highlight { color: #0056b3; font-style: italic; font-size: 1.5rem; display:block; margin-top:0.5rem;}

        .form-review-container { background-color: #ffffff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
        .rating-stars { display: inline-block; unicode-bidi: bidi-override; direction: rtl; text-align: center; }
        .rating-stars input[type="radio"] { display: none; }
        .rating-stars label { font-size: 2rem; color: #ddd; padding: 5px; cursor: pointer; transition: color 0.2s; }
        .rating-stars input[type="radio"]:checked ~ label,
        .rating-stars label:hover,
        .rating-stars label:hover ~ label { color: #ffc107; }
        .rating-stars input[type="radio"]:checked + label { color: #ffc107; }
        .form-group label { font-weight: 500; }
        .btn-submit-review { background-color: #d62828; border-color: #d62828; color:white; font-weight:500;}
        .btn-submit-review:hover { background-color: #b02020; border-color: #a01d1d; }
        .alert ul { margin-bottom: 0; padding-left: 20px;}

        .footer { background-color: #2c3e50; color: #bdc3c7; padding-top: 4rem; }
        .footer h5 { color: #ffffff; font-weight: 600; }
        .footer a { color: #bdc3c7; }
        .footer a:hover { color: #ffffff !important; }
        .footer .footer-copyright { background-color: #233140; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .page-header, .form-review-container { animation: fadeIn 0.5s ease-out forwards; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="/img/Go-On-removebg-preview 1.png" alt="Go-On Logo" id="navbarLogo">
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#participantNavbar" aria-controls="participantNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="participantNavbar">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="cari-event.php">Cari Event</a></li>
                    <li class="nav-item"><a class="nav-link" href="event-saya.php">Event Saya</a></li>
                    <li class="nav-item"><a class="nav-link" href="sertifikat-saya.php">Sertifikat Saya</a></li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarUserDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-user-circle mr-1"></i>
                            <span><?php echo $user_nama_session; ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarUserDropdown">
                            <a class="dropdown-item" href="profil-saya.php">Profil Saya</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="php/proses_logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header">
            <div class="container">
                <h1><i class="fas fa-pencil-alt mr-2"></i>Beri Ulasan</h1>
                <?php if ($event_data): ?>
                    <span class="event-name-highlight">untuk event: <?php echo htmlspecialchars($event_data['nama_event']); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="container mb-5">
            <div class="form-review-container">
                <?php if (!empty($page_feedback_message)): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($page_feedback_type); ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($page_feedback_message); ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if ($can_review && $event_data): ?>
                    <form action="php/proses_ulasan_rating.php" method="POST">
                        <input type="hidden" name="event_id" value="<?php echo htmlspecialchars($event_id); ?>">
                        
                        <div class="form-group text-center">
                            <label for="rating">Rating Anda:</label><br>
                            <div class="rating-stars">
                                <input type="radio" name="rating" id="rs5" value="5" required><label for="rs5" title="Sangat Baik"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" id="rs4" value="4"><label for="rs4" title="Baik"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" id="rs3" value="3"><label for="rs3" title="Cukup"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" id="rs2" value="2"><label for="rs2" title="Kurang"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" id="rs1" value="1"><label for="rs1" title="Buruk"><i class="fas fa-star"></i></label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="ulasan_teks">Ulasan Anda:</label>
                            <textarea class="form-control" id="ulasan_teks" name="ulasan_teks" rows="5" placeholder="Bagikan pengalaman Anda mengenai event ini..." required></textarea>
                        </div>

                        <button type="submit" class="btn btn-submit-review btn-block"><i class="fas fa-paper-plane mr-1"></i> Kirim Ulasan</button>
                    </form>
                <?php elseif (empty($page_feedback_message)): // Hanya tampilkan jika tidak ada feedback message yang sudah diset (karena feedback bisa jadi error kenapa tidak bisa review) ?>
                    <div class="alert alert-info">
                        <p class="mb-0"><?php echo htmlspecialchars($error_message ?: "Tidak dapat memuat formulir ulasan saat ini."); ?></p>
                        <p class="mb-0 mt-2"><a href="event-saya.php" class="alert-link">Kembali ke Event Saya</a></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="footer pt-5 pb-3">
        <div class="container text-md-left">
            <div class="row">
                <div class="col-md-4 col-lg-4 mx-auto my-md-4 my-0 mt-4 mb-1">
                    <h5 class="text-uppercase mb-3">Go-On</h5>
                    <p>Platform manajemen event kampus yang membantu Anda menemukan, mendaftar, dan mengelola partisipasi dalam berbagai acara.</p>
                </div>
                <hr class="clearfix w-100 d-md-none">
                <div class="col-md-2 col-lg-2 mx-auto my-md-4 my-0 mt-4 mb-1">
                    <h5 class="text-uppercase mb-3">Cepat Akses</h5>
                    <ul class="list-unstyled">
                        <li><p><a href="index.php">Dashboard</a></p></li>
                        <li><p><a href="cari-event.php">Cari Event</a></p></li>
                        <li><p><a href="event-saya.php">Event Saya</a></p></li>
                        <li><p><a href="sertifikat-saya.php">Sertifikat</a></p></li>
                    </ul>
                </div>
                <hr class="clearfix w-100 d-md-none">
                <div class="col-md-3 col-lg-3 mx-auto my-md-4 my-0 mt-4 mb-1">
                    <h5 class="text-uppercase mb-3">Hubungi Kami</h5>
                    <ul class="list-unstyled">
                        <li><p><i class="fas fa-map-marker-alt mr-2"></i> Bekasi, Jawa Barat</p></li>
                        <li><p><i class="fas fa-envelope mr-2"></i> info@go-on.com</p></li>
                        <li><p><i class="fas fa-phone mr-2"></i> +62 812 3456 7890</p></li>
                    </ul>
                </div>
                <hr class="clearfix w-100 d-md-none">
                <div class="col-md-2 col-lg-2 text-center mx-auto my-md-4 my-0 mt-4 mb-1">
                    <h5 class="text-uppercase mb-3">Ikuti Kami</h5>
                    <a href="#" class="text-white-50 mr-3"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-white-50 mr-3"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white-50"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-copyright text-center py-3">
            © 2025 Copyright: <a href="index.php"> Go-On Platform</a>. Dibuat dengan <i class="fas fa-heart text-danger"></i> untuk Edukasi.
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>