<?php
session_start();
require_once 'php/config.php'; // Menggunakan config.php dari folder php

// Path absolut ke root web Anda (sekarang menggunakan ROOT_PATH dari config.php)
// ROOT_PATH sudah didefinisikan sebagai 'UAS/'
$web_root_dir = ROOT_PATH;

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

if ($_SESSION["user_role"] !== 'peserta') {
    if ($_SESSION["user_role"] === 'panitia') {
        header("location: dashboard-panitia.php");
    } else {
        session_unset();
        session_destroy();
        header("location: login.php?error=unauthorized_access");
    }
    exit;
}

$peserta_id_session = $_SESSION["user_id"];
$user_nama_session = htmlspecialchars($_SESSION["user_nama"]);

$certificates = [];
$sql = "SELECT
            s.sertifikat_id, s.nama_sertifikat, s.file_path, s.tanggal_terbit,
            e.nama_event
        FROM sertifikat_digital s
        JOIN event e ON s.event_id = e.event_id
        WHERE s.peserta_id = ? AND s.status_unduh = 'siap_diunduh'
        ORDER BY s.tanggal_terbit DESC";

if ($stmt = $mysqli->prepare($sql)) {
    $stmt->bind_param("i", $peserta_id_session);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $certificates[] = $row;
            }
        }
    } else {
        // error_log("Error executing query: " . $stmt->error);
    }
    $stmt->close();
} else {
    // error_log("Error preparing query: " . $mysqli->error);
}
$mysqli->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sertifikat Saya - Go-On</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Arial', sans-serif; background-color: #f4f7f9; color: #333; line-height: 1.6; }
        a, .btn, .card, .navbar-brand, .nav-link, .dropdown-item { transition: all 0.3s ease-in-out; }
        .navbar-brand img#navbarLogo { height: 35px; width: auto; vertical-align: middle; }
        .navbar .navbar-brand { font-weight: 700; font-size: 1.5rem; }
        .navbar .nav-link { font-size: 0.9rem; font-weight: 500; padding-left: 1rem; padding-right: 1rem; color: #555; }
        .navbar .nav-link:hover,
        .navbar .nav-item.active .nav-link { color: #d62828 !important; transform: translateY(-2px); }
        .navbar .dropdown-menu { font-size: 0.9rem; border-radius: 0.35rem; border: none; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important; }
        .navbar .dropdown-item { padding-top: 0.6rem; padding-bottom: 0.6rem; font-weight: 500; }
        .navbar .dropdown-item:hover { background-color: #f1f1f1; color: #d62828; transform: translateX(3px); }
        .navbar .dropdown-item.active,
        .navbar .dropdown-item:active { background-color: #d62828; color: #fff !important; }
        .navbar .fa-user-circle { font-size: 1.3rem; vertical-align: middle; }
        .navbar .dropdown-toggle span { vertical-align: middle; font-weight: 500; }

        .page-header { background: linear-gradient(135deg, #17a2b8, #d62828); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header h1 { font-weight: 700; font-size: 2.2rem; }

        .certificate-card { background-color: #fff; border: 1px solid #e0e0e0; border-radius: 0.5rem; box-shadow: 0 0.125rem 0.35rem rgba(0,0,0,0.06); margin-bottom: 1.5rem; display: flex; flex-direction: column; height:100%;}
        .certificate-card:hover { transform: translateY(-5px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1); }
        .certificate-card .card-body { padding: 1.5rem; display: flex; flex-direction: column; flex-grow: 1; }
        .certificate-card .certificate-icon { font-size: 3rem; color: #ffc107; margin-bottom: 1rem; text-align: center; }
        .certificate-card .card-title { font-weight: 600; color: #333; font-size: 1.15rem; margin-bottom: 0.5rem; }
        .certificate-card .event-name { font-size: 0.9rem; color: #555; margin-bottom: 0.25rem; }
        .certificate-card .issue-date { font-size: 0.85rem; color: #777; margin-bottom: 1rem; }
        .certificate-card .btn-download { background-color: #28a745; border-color: #28a745; color: #fff; font-weight: 500; font-size: 0.9rem; padding: 0.5rem 1rem; margin-top: auto; }
        .certificate-card .btn-download:hover { background-color: #1e7e34; border-color: #1e7e34; }

        .empty-state { text-align: center; padding: 3rem 1rem; background-color: #fff; border-radius: 0.5rem; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.05); color: #777; }
        .empty-state i { font-size: 4rem; margin-bottom: 1.5rem; color: #ced4da; }
        .empty-state p { font-size: 1.1rem; margin-bottom: 1.5rem; }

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
        .page-header, .certificate-card, .empty-state { animation: fadeIn 0.5s ease-out forwards; }
        .certificate-list .col-md-6:nth-child(1) .certificate-card { animation-delay: 0.1s; }
        .certificate-list .col-md-6:nth-child(2) .certificate-card { animation-delay: 0.2s; }
        .certificate-list .col-md-6:nth-child(3) .certificate-card { animation-delay: 0.3s; }

        @media (max-width: 768px) {
            .page-header h1 { font-size: 1.8rem; }
            .certificate-card .card-body { text-align: center; }
            .certificate-card .btn-download { width: 100%; }
            .footer { text-align: center; }
            .footer .row > div { margin-bottom: 2rem; }
            .footer .fab { margin: 0 0.75rem; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="logo transparan.png" alt="Go-On Logo" id="navbarLogo">
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#participantNavbar" aria-controls="participantNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="participantNavbar">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="cari-event.php">Cari Event</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="event-saya.php">Event Saya</a>
                    </li>
                    <li class="nav-item active">
                        <a class="nav-link" href="sertifikat-saya.php">Sertifikat Saya <span class="sr-only">(current)</span></a>
                    </li>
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
                <h1><i class="fas fa-certificate mr-2"></i>Sertifikat Saya</h1>
            </div>
        </div>

        <div class="container mb-5">
            <div class="row certificate-list">
                <?php if (!empty($certificates)): ?>
                    <?php foreach ($certificates as $cert): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="certificate-card">
                                <div class="card-body">
                                    <div class="certificate-icon">
                                        <i class="fas fa-award"></i>
                                    </div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($cert['nama_sertifikat']); ?></h5>
                                    <p class="event-name">Untuk Event: <?php echo htmlspecialchars($cert['nama_event']); ?></p>
                                    <p class="issue-date">Diterbitkan: <?php echo date('d M Y', strtotime($cert['tanggal_terbit'])); ?></p>
                                    <?php
                                    // Path untuk file_exists harus absolut dari ROOT_PATH (UAS/)
                                    $full_file_path_on_server = ROOT_PATH . trim($cert['file_path']);
                                    ?>
                                    <?php if (!empty($cert['file_path']) && file_exists($full_file_path_on_server)): ?>
                                        <a href="<?php echo htmlspecialchars(trim($cert['file_path'])); ?>" class="btn btn-download btn-block" download>
                                            <i class="fas fa-download mr-2"></i>Unduh Sertifikat
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-secondary btn-block" disabled>
                                            <i class="fas fa-times-circle mr-2"></i>File Tidak Tersedia
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="empty-state">
                            <i class="fas fa-folder-open"></i>
                            <p>Anda belum memiliki sertifikat digital.</p>
                            <p class="small">Sertifikat akan muncul di sini setelah Anda menyelesaikan event dan panitia menerbitkannya.</p>
                        </div>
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