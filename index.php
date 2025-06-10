<?php
session_start();
require_once 'php/config.php'; // Pastikan path ke config.php benar

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

if ($_SESSION["user_role"] !== 'peserta') {
    session_destroy();
    header("location: login.php?error=unauthorized");
    exit;
}

$nama_peserta = htmlspecialchars($_SESSION["user_nama"]);
$peserta_id_session = $_SESSION["user_id"]; // Ambil peserta_id dari sesi

// --- Ambil Data untuk Kartu Aktivitas ---

$total_upcoming_events = 0;
$total_past_events = 0;
$total_new_certificates = 0;

// Query untuk menghitung event mendatang
$sql_count_upcoming = "SELECT COUNT(pe.pendaftaran_id) AS total_upcoming
                       FROM pendaftaran_event pe
                       JOIN event e ON pe.event_id = e.event_id
                       WHERE pe.peserta_id = ?
                         AND e.tanggal_selesai_event >= CURDATE()
                         AND e.status_event IN ('dipublikasikan', 'berlangsung')
                         AND pe.status_pendaftaran NOT IN ('dibatalkan_peserta', 'dibatalkan_panitia')";
if ($stmt_count_upcoming = $mysqli->prepare($sql_count_upcoming)) {
    $stmt_count_upcoming->bind_param("i", $peserta_id_session);
    if ($stmt_count_upcoming->execute()) {
        $result = $stmt_count_upcoming->get_result();
        $row = $result->fetch_assoc();
        $total_upcoming_events = $row['total_upcoming'];
    }
    $stmt_count_upcoming->close();
}

// Query untuk menghitung riwayat event (event yang sudah selesai)
$sql_count_past = "SELECT COUNT(pe.pendaftaran_id) AS total_past
                   FROM pendaftaran_event pe
                   JOIN event e ON pe.event_id = e.event_id
                   WHERE pe.peserta_id = ?
                     AND (e.tanggal_selesai_event < CURDATE() OR e.status_event IN ('selesai', 'dibatalkan'))
                     AND pe.status_pendaftaran NOT IN ('dibatalkan_peserta', 'dibatalkan_panitia')";
if ($stmt_count_past = $mysqli->prepare($sql_count_past)) {
    $stmt_count_past->bind_param("i", $peserta_id_session);
    if ($stmt_count_past->execute()) {
        $result = $stmt_count_past->get_result();
        $row = $result->fetch_assoc();
        $total_past_events = $row['total_past'];
    }
    $stmt_count_past->close();
}

// Query untuk menghitung sertifikat baru (yang siap diunduh)
$sql_count_certs = "SELECT COUNT(sertifikat_id) AS total_new_certs
                    FROM sertifikat_digital
                    WHERE peserta_id = ? AND status_unduh = 'siap_diunduh'";
if ($stmt_count_certs = $mysqli->prepare($sql_count_certs)) {
    $stmt_count_certs->bind_param("i", $peserta_id_session);
    if ($stmt_count_certs->execute()) {
        $result = $stmt_count_certs->get_result();
        $row = $result->fetch_assoc();
        $total_new_certificates = $row['total_new_certs'];
    }
    $stmt_count_certs->close();
}

$mysqli->close(); // Tutup koneksi database setelah semua query selesai
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Peserta - Go-On</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        html {
            scroll-behavior: smooth;
        }
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f7f9;
            color: #333;
            line-height: 1.6;
        }
        a, .btn, .card, .navbar-brand, .nav-link, .dropdown-item {
            transition: all 0.3s ease-in-out;
        }
        .navbar-brand img#navbarLogo { height: 35px; width: auto; vertical-align: middle; }
        .navbar .navbar-brand { font-weight: 700; font-size: 1.5rem; }
        .navbar .nav-link { font-size: 0.9rem; font-weight: 500; padding-left: 1rem; padding-right: 1rem; color: #555; }
        .navbar .nav-link:hover,
        .navbar .nav-item.active .nav-link { color: #d62828 !important; transform: translateY(-2px); }
        .navbar .dropdown-menu { font-size: 0.9rem; border-radius: 0.35rem; border: none; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important; }
        .navbar .dropdown-item { padding-top: 0.6rem; padding-bottom: 0.6rem; font-weight: 500; }
        .navbar .dropdown-item:hover { background-color: #f1f1f1; color: #d62828; transform: translateX(3px); }
        .navbar .dropdown-item:active { background-color: #d62828; color: #fff !important; }
        .navbar .fa-user-circle { font-size: 1.3rem; vertical-align: middle; }
        .navbar .dropdown-toggle span { vertical-align: middle; font-weight: 500; }

        .jumbotron {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 2.5rem 2rem;
            border-radius: 0.5rem;
            box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05);
            margin-top: 1.5rem;
            text-align: center;
        }
        .jumbotron .display-4 { font-size: 2.5rem; font-weight: 700; color: #222; margin-bottom: 1rem; }
        .jumbotron .lead { font-size: 1.15rem; color: #444; margin-bottom: 1.5rem; }
        .jumbotron hr { border-top: 1px solid #ddd; width: 50%; margin-left: auto; margin-right: auto; }
        .jumbotron .btn-primary {
            background-color: #d62828; border-color: #d62828; padding: 0.75rem 2rem;
            font-size: 1.05rem; font-weight: 500; border-radius: 50px;
            box-shadow: 0 4px 15px rgba(214, 40, 40, 0.2);
        }
        .jumbotron .btn-primary:hover {
            background-color: #b02020; border-color: #a01d1d; transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(214, 40, 40, 0.3);
        }

        #dashboard-content h2 {
            font-weight: 600; color: #333; margin-bottom: 2.5rem !important;
            position: relative; padding-bottom: 0.5rem;
        }
        #dashboard-content h2::after {
            content: ''; position: absolute; bottom: 0; left: 50%;
            transform: translateX(-50%); width: 60px; height: 3px;
            background-color: #d62828; border-radius: 2px;
        }
        #dashboard-content .card {
            border: 1px solid #e0e0e0; box-shadow: 0 0.125rem 0.35rem rgba(0,0,0,0.06);
            border-radius: 0.5rem; overflow: hidden;
        }
        #dashboard-content .card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 0.75rem 1.5rem rgba(0,0,0,0.1);
        }
        #dashboard-content .card-body { padding: 1.75rem; }
        #dashboard-content .card-title { font-weight: 600; color: #333; margin-bottom: 1rem; }
        #dashboard-content .card-title i { font-size: 1.8em; margin-bottom: 0.75rem; display: block; }
        #dashboard-content .card-text strong { font-size: 1.8rem; color: #333; font-weight: 700; }
        #dashboard-content .card-text { color: #555; font-size: 0.95rem; }
        #dashboard-content .card .btn-sm { font-size: 0.85rem; padding: 0.4rem 1rem; border-radius: 20px; font-weight: 500; }
        #dashboard-content .card .btn-primary { background-color: #007bff; border-color: #007bff; }
        #dashboard-content .card .btn-primary:hover { background-color: #0056b3; border-color: #0056b3; transform:none; box-shadow:none;}
        #dashboard-content .card .btn-success { background-color: #28a745; border-color: #28a745; }
        #dashboard-content .card .btn-success:hover { background-color: #1e7e34; border-color: #1e7e34; transform:none; box-shadow:none;}
        #dashboard-content .card .btn-warning { background-color: #ffc107; border-color: #ffc107; }
        #dashboard-content .card .btn-warning:hover { background-color: #d39e00; border-color: #d39e00; transform:none; box-shadow:none;}

        .footer { background-color: #2c3e50; color: #bdc3c7; padding-top: 4rem; }
        .footer h5 { color: #ffffff; font-weight: 600; margin-bottom: 1.25rem; text-transform: uppercase; font-size: 0.9rem; letter-spacing: 0.5px; }
        .footer p, .footer ul li { font-size: 0.9rem; margin-bottom: 0.6rem; }
        .footer ul li a { color: #bdc3c7; text-decoration: none; }
        .footer ul li a:hover { color: #ffffff !important; text-decoration: none; padding-left: 5px; }
        .footer .fab { font-size: 1.4rem; color: #bdc3c7; margin: 0 0.5rem; }
        .footer .fab:hover { color: #ffffff !important; transform: scale(1.2); }
        .footer .footer-copyright { background-color: #233140; padding-top: 1.25rem; padding-bottom: 1.25rem; margin-top: 3rem; font-size: 0.85rem; }
        .footer .footer-copyright a { color: #ffffff; font-weight: 500; }
        .footer .footer-copyright a:hover { text-decoration: underline; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
        .jumbotron, #dashboard-content .card { animation: fadeIn 0.6s ease-out forwards; }
        #dashboard-content .row > .col-md-4:nth-child(1) .card { animation-delay: 0.1s; }
        #dashboard-content .row > .col-md-4:nth-child(2) .card { animation-delay: 0.2s; }
        #dashboard-content .row > .col-md-4:nth-child(3) .card { animation-delay: 0.3s; }

        @media (max-width: 768px) {
            .jumbotron .display-4 { font-size: 2.2rem; }
            .jumbotron .lead { font-size: 1rem; }
            .jumbotron .btn-primary { padding: 0.6rem 1.5rem; font-size: 0.95rem; }
            #dashboard-content h2 { font-size: 1.5rem; margin-bottom: 2rem !important; }
            .footer { text-align: center; }
            .footer .row > div { margin-bottom: 2rem; }
            .footer .fab { margin: 0 0.75rem; }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php"> <img src="logo transparan.png" alt="Go-On Logo" id="navbarLogo">
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#participantNavbar" aria-controls="participantNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="participantNavbar">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item active">
                        <a class="nav-link" href="index.php">Dashboard <span class="sr-only">(current)</span></a> </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cari-event.php">Cari Event</a> </li>
                    <li class="nav-item">
                        <a class="nav-link" href="event-saya.php">Event Saya</a> </li>
                    <li class="nav-item">
                        <a class="nav-link" href="sertifikat-saya.php">Sertifikat Saya</a> </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarUserDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-user-circle mr-1"></i>
                            <span><?php echo $nama_peserta; ?></span> </a>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarUserDropdown">
                            <a class="dropdown-item" href="profil-saya.php">Profil Saya</a> <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="php/proses_logout.php">Logout</a> </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main role="main" class="container mt-5 pt-5 mb-5">
        <div class="jumbotron">
            <h1 class="display-4">Selamat Datang, <span style="color: #d62828;"><?php echo $nama_peserta; ?></span>!</h1>
            <p class="lead">Ini adalah halaman dashboard Anda di Go-On. Kelola event dan sertifikat Anda di sini.</p>
            <hr class="my-4">
            <p>Navigasi utama Anda ada di atas. Mulai jelajahi event atau lihat riwayat Anda.</p>
            <a class="btn btn-primary btn-lg" href="cari-event.php" role="button">Jelajahi Event</a> </div>

        <div id="dashboard-content">
            <h2 class="mb-4 text-center">Aktivitas Anda</h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-calendar-check text-primary"></i>Event Terdaftar</h5>
                            <p class="card-text pt-2">Anda memiliki <strong><?php echo $total_upcoming_events; ?></strong> event mendatang.</p>
                            <a href="event-saya.php" class="btn btn-primary btn-sm mt-3">Lihat Detail</a> </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-history text-success"></i>Riwayat Event</h5>
                            <p class="card-text pt-2">Anda telah mengikuti <strong><?php echo $total_past_events; ?></strong> event.</p>
                            <a href="event-saya.php#past-events" class="btn btn-success btn-sm mt-3">Lihat Riwayat</a> </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-certificate text-warning"></i>Sertifikat</h5>
                            <p class="card-text pt-2">Anda memiliki <strong><?php echo $total_new_certificates; ?></strong> sertifikat baru.</p>
                            <a href="sertifikat-saya.php" class="btn btn-warning btn-sm mt-3 text-dark">Lihat Sertifikat</a> </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer pt-5 pb-3">
        <div class="container text-md-left">
            <div class="row">
                <div class="col-md-4 col-lg-4 mx-auto my-md-4 my-0 mt-4 mb-1">
                    <h5 class="text-uppercase mb-3">Go-On</h5>
                    <p>Platform manajemen event kampus yang membantu Anda menemukan, mendaftar, dan mengelola partisipasi dalam berbagai acara dengan lebih efisien dan menyenangkan.</p>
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
                    <a href="#" class="text-white-50 mr-3" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-white-50 mr-3" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white-50" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-copyright text-center">
            © 2025 Copyright:
            <a href="index.php"> Go-On Platform</a>. Dibuat dengan <i class="fas fa-heart text-danger"></i> untuk Edukasi.
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>