<?php
session_start();
require_once 'php/config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $_SESSION['login_error'] = "Silakan login sebagai panitia.";
    header("location: login.php");
    exit;
}

$panitia_id_session = $_SESSION["user_id"];
$user_nama_session = htmlspecialchars($_SESSION["user_nama"]);

$event_id = null;
$event_nama = "Event Tidak Diketahui";
$reviews = [];
$rating_summary = ['total_ulasan' => 0, 'rata_rating' => 0];
$page_error_message = "";

if (isset($_GET['event_id']) && !empty(trim($_GET['event_id'])) && is_numeric($_GET['event_id'])) {
    $event_id = (int) trim($_GET['event_id']);

    $sql_event_check = "SELECT nama_event FROM event WHERE event_id = ? AND panitia_id = ?";
    if ($stmt_event_check = $mysqli->prepare($sql_event_check)) {
        $stmt_event_check->bind_param("ii", $event_id, $panitia_id_session);
        if ($stmt_event_check->execute()) {
            $result_event_check = $stmt_event_check->get_result();
            if ($result_event_check->num_rows == 1) {
                $event_row = $result_event_check->fetch_assoc();
                $event_nama = htmlspecialchars($event_row['nama_event']);

                $sql_reviews = "SELECT u.rating, u.isi_ulasan, u.tanggal_ulasan, p.nama_lengkap AS nama_pengulas
                                FROM ulasan_dan_rating u
                                JOIN peserta p ON u.peserta_id = p.peserta_id
                                WHERE u.event_id = ?
                                ORDER BY u.tanggal_ulasan DESC";
                if ($stmt_reviews = $mysqli->prepare($sql_reviews)) {
                    $stmt_reviews->bind_param("i", $event_id);
                    if ($stmt_reviews->execute()) {
                        $result_reviews = $stmt_reviews->get_result();
                        while ($row = $result_reviews->fetch_assoc()) {
                            $reviews[] = $row;
                        }
                    } else {
                        $page_error_message = "Gagal mengambil data ulasan.";
                    }
                    $stmt_reviews->close();
                } else {
                    $page_error_message = "Gagal menyiapkan query ulasan.";
                }

                if (empty($page_error_message) && count($reviews) > 0) {
                    $sql_summary = "SELECT COUNT(ulasan_id) AS total_ulasan, AVG(rating) AS rata_rating
                                    FROM ulasan_dan_rating
                                    WHERE event_id = ?";
                    if ($stmt_summary = $mysqli->prepare($sql_summary)) {
                        $stmt_summary->bind_param("i", $event_id);
                        if ($stmt_summary->execute()) {
                            $result_summary = $stmt_summary->get_result();
                            $rating_summary = $result_summary->fetch_assoc();
                            if ($rating_summary['rata_rating'] === null) $rating_summary['rata_rating'] = 0;
                        }
                        $stmt_summary->close();
                    }
                }

            } else {
                $page_error_message = "Event tidak ditemukan atau Anda tidak memiliki hak akses untuk event ini.";
            }
        } else {
            $page_error_message = "Gagal mengeksekusi query verifikasi event.";
        }
        $stmt_event_check->close();
    } else {
        $page_error_message = "Gagal menyiapkan query verifikasi event.";
    }
} else {
    $page_error_message = "ID Event tidak valid atau tidak disertakan.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ulasan Event: <?php echo $event_nama; ?> - Go-On</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Arial', sans-serif; background-color: #f4f7f9; color: #333; line-height: 1.6; }
        a, .btn, .card, .navbar-brand, .nav-link, .dropdown-item { transition: all 0.3s ease-in-out; }
        .navbar-brand img#navbarLogo { height: 50px; width: auto; vertical-align: middle; }
        .navbar .navbar-brand { font-weight: 700; font-size: 1.5rem; }
        .navbar .nav-link { font-size: 0.9rem; font-weight: 500; padding-left: 1rem; padding-right: 1rem; color: #555; }
        .navbar .nav-link:hover,
        .navbar .nav-item.active .nav-link { color: #d62828 !important; transform: translateY(-2px); }
        .navbar .dropdown-menu { font-size: 0.9rem; border-radius: 0.35rem; border: none; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important; }
        .navbar .dropdown-item { padding-top: 0.6rem; padding-bottom: 0.6rem; font-weight: 500; }
        .navbar .dropdown-item:hover { background-color: #f1f1f1; color: #d62828; transform: translateX(3px); }
        .navbar .dropdown-item.active,
        .navbar .dropdown-item:active { background-color: #d62828; color: #fff !important; }
        .navbar .fa-user-circle, .navbar .fa-user-shield { font-size: 1.3rem; vertical-align: middle; }
        .navbar .dropdown-toggle span { vertical-align: middle; font-weight: 500; }

        .page-header-custom { background: linear-gradient(135deg, #ffc107, #fd7e14); color: #212529; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; }
        .page-header-custom h1 { font-weight: 700; font-size: 2rem; }
        .page-header-custom .event-name-highlight { font-weight: 400; font-size: 1.5rem; display: block; opacity: 0.9; }

        .review-container { background-color: #ffffff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
        .review-summary { text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid #eee; }
        .review-summary .average-rating { font-size: 2.5rem; font-weight: 700; color: #d62828; }
        .review-summary .star-rating-summary .fa-star, .review-summary .star-rating-summary .fa-star-half-alt, .review-summary .star-rating-summary .far.fa-star { color: #ffc107; font-size: 1.5rem; }
        .review-summary .total-reviews { font-size: 1rem; color: #555; }

        .review-item { border: 1px solid #e9ecef; border-left: 4px solid #007bff; padding: 1.5rem; margin-bottom: 1.5rem; border-radius: 0.35rem; background-color: #fdfdfd; }
        .review-item:last-child { margin-bottom: 0; }
        .review-item .reviewer-info { display: flex; align-items: center; margin-bottom: 0.75rem; }
        .review-item .reviewer-avatar { width: 40px; height: 40px; border-radius: 50%; background-color: #e9ecef; display: flex; align-items: center; justify-content: center; margin-right: 0.75rem; }
        .review-item .reviewer-avatar .fa-user { color: #adb5bd; }
        .review-item .reviewer-name { font-weight: 600; color: #333; font-size: 1rem; }
        .review-item .review-date { font-size: 0.8rem; color: #777; margin-left: auto; }
        .review-item .star-rating .fa-star, .review-item .star-rating .far.fa-star { color: #ffc107; font-size: 0.9rem; margin-right: 2px; }
        .review-item .review-text { font-size: 0.95rem; color: #444; line-height: 1.7; margin-top: 0.5rem; white-space: pre-wrap; }

        .empty-state { text-align: center; padding: 3rem 1rem; color: #777; }
        .empty-state i { font-size: 4rem; margin-bottom: 1.5rem; color: #ced4da; }
        .empty-state p { font-size: 1.1rem; }

        .footer { background-color: #2c3e50; color: #bdc3c7; padding-top: 4rem; }
        .footer h5 { color: #ffffff; font-weight: 600; }
        .footer a { color: #bdc3c7; }
        .footer a:hover { color: #ffffff !important; }
        .footer .footer-copyright { background-color: #233140; }
        .footer .footer-copyright a { color: #ffffff; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .page-header-custom, .review-container, .review-item { animation: fadeIn 0.5s ease-out forwards; }
        .review-item:nth-child(odd) { animation-delay: 0.1s; }
        .review-item:nth-child(even) { animation-delay: 0.2s; }

        @media (max-width: 768px) {
            .page-header-custom h1 { font-size: 1.8rem; }
            .page-header-custom .event-name-highlight { font-size: 1.3rem; }
            .review-container { padding: 1.5rem; }
            .review-item .reviewer-info { flex-direction: column; align-items: flex-start; }
            .review-item .review-date { margin-left: 0; margin-top: 0.25rem; }
            .footer { text-align: center; }
            .footer .row > div { margin-bottom: 2rem; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="dashboard-panitia.php">
                <img src="logo transparan.png" alt="Go-On Logo" id="navbarLogo">
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#panitiaNavbar" aria-controls="panitiaNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="panitiaNavbar">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard-panitia.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="buat-event.php">Buat Event Baru</a>
                    </li>
                    <li class="nav-item active"> 
                        <a class="nav-link" href="event-dikelola.php">Event Saya <span class="sr-only">(current)</span></a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarUserDropdownPanitia" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-user-shield mr-1"></i>
                            <span><?php echo $user_nama_session; ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarUserDropdownPanitia">
                            <a class="dropdown-item" href="profil-panitia.php">Profil Panitia</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="php/proses_logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header-custom">
            <div class="container">
                <h1><i class="fas fa-star-half-alt mr-2"></i>Ulasan & Rating Event</h1>
                <span class="event-name-highlight"><?php echo $event_nama; ?></span>
            </div>
        </div>

        <div class="container mb-5">
            <div class="review-container">
                <?php if (!empty($page_error_message)): ?>
                    <div class="alert alert-danger"><?php echo $page_error_message; ?></div>
                <?php else: ?>
                    <section class="review-summary">
                        <div class="average-rating"><?php echo number_format($rating_summary['rata_rating'], 1); ?></div>
                        <div class="star-rating-summary mb-1">
                            <?php
                            $avg_rating = round($rating_summary['rata_rating'] * 2) / 2; // Bulatkan ke 0.5 terdekat
                            for ($i = 1; $i <= 5; $i++) {
                                if ($avg_rating >= $i) {
                                    echo '<i class="fas fa-star"></i>';
                                } elseif ($avg_rating >= $i - 0.5) {
                                    echo '<i class="fas fa-star-half-alt"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>'; // Bintang kosong
                                }
                            }
                            ?>
                        </div>
                        <div class="total-reviews">Berdasarkan <?php echo $rating_summary['total_ulasan']; ?> ulasan</div>
                    </section>

                    <section class="review-list">
                        <h4 class="mb-3" style="font-weight: 500;">Semua Ulasan:</h4>
                        <?php if (!empty($reviews)): ?>
                            <?php foreach ($reviews as $review): ?>
                                <div class="review-item">
                                    <div class="reviewer-info">
                                        <div class="reviewer-avatar"><i class="fas fa-user"></i></div>
                                        <span class="reviewer-name"><?php echo htmlspecialchars($review['nama_pengulas']); ?></span>
                                        <span class="review-date ml-auto"><?php echo date('d M Y', strtotime($review['tanggal_ulasan'])); ?></span>
                                    </div>
                                    <div class="star-rating mb-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= $review['rating']): ?>
                                                <i class="fas fa-star"></i>
                                            <?php else: ?>
                                                <i class="far fa-star"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="review-text"><?php echo nl2br(htmlspecialchars($review['isi_ulasan'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state mt-4">
                                <i class="fas fa-comment-slash"></i>
                                <p>Belum ada ulasan untuk event ini.</p>
                            </div>
                        <?php endif; ?>
                        
                        <?php if (count($reviews) > 5): // Contoh pagination sederhana jika lebih dari 5 ulasan ?>
                        <nav aria-label="Page navigation review" class="mt-4 d-flex justify-content-center">
                            <ul class="pagination pagination-sm">
                                <li class="page-item disabled"><a class="page-link" href="#" tabindex="-1">Sebelumnya</a></li>
                                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                                <li class="page-item"><a class="page-link" href="#">2</a></li>
                                <li class="page-item"><a class="page-link" href="#">Berikutnya</a></li>
                            </ul>
                        </nav>
                        <?php endif; ?>
                    </section>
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
                    <h5 class="text-uppercase mb-3">Panitia</h5>
                    <ul class="list-unstyled">
                        <li><p><a href="dashboard-panitia.php">Dashboard</a></p></li>
                        <li><p><a href="buat-event.php">Buat Event</a></p></li>
                        <li><p><a href="event-dikelola.php">Event Saya</a></p></li>
                        <li><p><a href="kelola-sertifikat.php">Sertifikat</a></p></li>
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