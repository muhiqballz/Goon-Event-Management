<?php
session_start();
require_once 'php/config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

$is_peserta = false;
if ($_SESSION["user_role"] === 'peserta') {
    $is_peserta = true;
} elseif ($_SESSION["user_role"] === 'panitia') {
    // Panitia boleh melihat, tapi tombol daftar tidak akan berfungsi untuk mereka
    // atau bisa diarahkan ke versi edit/kelola event detail jika ada
} else {
    session_unset();
    session_destroy();
    header("location: login.php?error=unauthorized_access");
    exit;
}

$user_id_session = $_SESSION["user_id"];
$user_nama_session = htmlspecialchars($_SESSION["user_nama"]);

$event_data = null;
$page_error_message = ""; // Untuk error pengambilan data event
$page_feedback_message = $_SESSION['page_message'] ?? ''; // Untuk pesan dari proses pendaftaran
$page_feedback_type = $_SESSION['page_message_type'] ?? '';

unset($_SESSION['page_message']);
unset($_SESSION['page_message_type']);

$event_id_to_view = null;
$pendaftaran_status = null; // Tambahkan variabel untuk menyimpan status pendaftaran

if (isset($_GET['id']) && !empty(trim($_GET['id'])) && is_numeric($_GET['id'])) {
    $event_id_to_view = (int) trim($_GET['id']);

    $sql = "SELECT e.*, p.nama_panitia
            FROM event e
            JOIN panitia p ON e.panitia_id = p.panitia_id
            WHERE e.event_id = ?";

    if ($stmt = $mysqli->prepare($sql)) {
        $stmt->bind_param("i", $event_id_to_view);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            if ($result->num_rows == 1) {
                $event_data = $result->fetch_assoc();
                if ($event_data['status_event'] !== 'dipublikasikan' && $event_data['status_event'] !== 'berlangsung' && $_SESSION['user_role'] === 'peserta') {
                    // Peserta hanya boleh lihat event yang dipublikasikan atau berlangsung
                    $event_data = null;
                    $page_error_message = "Event ini tidak tersedia atau belum dipublikasikan.";
                }

                // **Tambahan: Ambil status pendaftaran pengguna untuk event ini**
                if ($is_peserta && $event_data) {
                    $sql_check_reg_status = "SELECT status_pendaftaran FROM pendaftaran_event WHERE event_id = ? AND peserta_id = ?";
                    if ($stmt_check_reg_status = $mysqli->prepare($sql_check_reg_status)) {
                        $stmt_check_reg_status->bind_param("ii", $event_data['event_id'], $user_id_session);
                        $stmt_check_reg_status->execute();
                        $result_check_reg_status = $stmt_check_reg_status->get_result();
                        if ($result_check_reg_status->num_rows > 0) {
                            $pendaftaran_status = $result_check_reg_status->fetch_assoc()['status_pendaftaran'];
                        } else {
                            $pendaftaran_status = null; // Belum terdaftar
                        }
                        $stmt_check_reg_status->close();
                    }
                }
                // End Tambahan
            } else {
                $page_error_message = "Event tidak ditemukan.";
            }
        } else {
            $page_error_message = "Gagal mengambil data event.";
        }
        $stmt->close();
    } else {
        $page_error_message = "Gagal menyiapkan query pengambilan data event.";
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
    <title>Detail Event: <?php echo $event_data ? htmlspecialchars($event_data['nama_event']) : 'Tidak Ditemukan'; ?> - Go-On</title>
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
        .navbar .fa-user-circle, .navbar .fa-user-shield { font-size: 1.3rem; vertical-align: middle; }
        .navbar .dropdown-toggle span { vertical-align: middle; font-weight: 500; }

        .event-banner-container { height: 400px; background-size: cover; background-position: center; position: relative; color: #fff; display: flex; align-items: flex-end; padding: 2rem; border-radius: 0 0 .5rem .5rem; background-color: #333; }
        .event-banner-container::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(to top, rgba(0,0,0,0.7) 20%, rgba(0,0,0,0.1) 100%); border-radius: 0 0 .5rem .5rem; }
        .event-banner-container .event-title-main { font-size: 2.8rem; font-weight: 700; text-shadow: 2px 2px 4px rgba(0,0,0,0.5); position: relative; z-index: 1; }
        .event-detail-content { background-color: #fff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); margin-top: -50px; position: relative; z-index: 2; }
        .event-meta-icons { list-style: none; padding-left: 0; margin-bottom: 1.5rem; }
        .event-meta-icons li { font-size: 0.95rem; color: #555; margin-bottom: 0.6rem; }
        .event-meta-icons li i { color: #d62828; margin-right: 0.75rem; width: 20px; text-align: center; }
        .event-description h3, .event-sidebar-section h5 { font-weight: 600; color: #333; margin-top: 2rem; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #d62828; display: inline-block; font-size: 1.3rem;}
        .event-sidebar-section h5 { font-size: 1.1rem; margin-top:0; border-bottom-width: 1px; }
        .event-description p, .event-description ul, .event-description ol { margin-bottom: 1rem; color: #444; font-size: 0.95rem; }
        .event-description ul, .event-description ol { padding-left: 1.5rem; }
        .event-registration .badge { font-size: 0.9rem; padding: 0.5em 0.75em; }
        .event-registration .btn-success { background-color: #28a745; border-color: #28a745; font-weight: 500; padding: 0.6rem 1.5rem; }
        .event-registration .btn-success:hover { background-color: #1e7e34; border-color: #1e7e34; transform: translateY(-2px); }
        .event-registration .btn-secondary[disabled] { cursor: not-allowed; }
        .alert ul { margin-bottom: 0; padding-left: 20px;}
        .event-registration .btn-info { background-color: #17a2b8; border-color: #17a2b8; color: #fff; }
        .event-registration .btn-info:hover { background-color: #138496; border-color: #138496; }
        .event-registration .btn-warning { background-color: #ffc107; border-color: #ffc107; color: #212529; }
        .event-registration .btn-warning:hover { background-color: #e0a800; border-color: #e0a800; }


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
        .event-banner-container, .event-detail-content { animation: fadeIn 0.6s ease-out forwards; }

        @media (max-width: 768px) {
            .event-banner-container { height: 300px; padding: 1.5rem; }
            .event-banner-container .event-title-main { font-size: 2rem; }
            .event-detail-content { margin-top: -30px; padding: 1.5rem; }
            .event-description h3, .event-sidebar-section h5 { font-size: 1.2rem; }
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
                    <li class="nav-item">
                        <a class="nav-link" href="sertifikat-saya.php">Sertifikat Saya</a>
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

    <main role="main" class="mt-5 pt-3">
        <?php if ($event_data): ?>
            <section class="event-banner-container" style="background-image: url('<?php echo !empty($event_data['banner_path']) && file_exists($event_data['banner_path']) ? htmlspecialchars($event_data['banner_path']) : 'https://via.placeholder.com/1200x400/6c757d/FFFFFF?text=Event+Banner'; ?>');">
                <div class="container">
                    <h1 class="event-title-main"><?php echo htmlspecialchars($event_data['nama_event']); ?></h1>
                </div>
            </section>

            <div class="container">
                <div class="event-detail-content">
                    <?php if (!empty($page_feedback_message)): ?>
                        <div class="alert alert-<?php echo htmlspecialchars($page_feedback_type); ?> alert-dismissible fade show" role="alert">
                            <?php echo htmlspecialchars($page_feedback_message); ?>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-lg-8">
                            <section class="event-meta-info mb-4">
                                <ul class="event-meta-icons">
                                    <li><i class="fas fa-calendar-alt"></i> <strong>Tanggal:</strong> <?php echo date('d M Y', strtotime($event_data['tanggal_mulai_event'])); ?> <?php if($event_data['tanggal_mulai_event'] != $event_data['tanggal_selesai_event'] && !empty($event_data['tanggal_selesai_event'])) { echo " - " . date('d M Y', strtotime($event_data['tanggal_selesai_event'])); } ?></li>
                                    <li><i class="fas fa-clock"></i> <strong>Waktu:</strong> <?php echo date('H:i', strtotime($event_data['waktu_mulai_event'])); ?> - <?php echo date('H:i', strtotime($event_data['waktu_selesai_event'])); ?> WIB</li>
                                    <li><i class="fas fa-map-marker-alt"></i> <strong>Lokasi:</strong> <?php echo htmlspecialchars($event_data['lokasi_event']); ?></li>
                                    <li><i class="fas fa-user-tie"></i> <strong>Penyelenggara:</strong> <?php echo htmlspecialchars($event_data['nama_panitia']); ?></li>
                                    <?php if (!empty($event_data['target_audiens'])): ?>
                                        <li><i class="fas fa-users"></i> <strong>Terbuka Untuk:</strong> <?php echo htmlspecialchars($event_data['target_audiens']); ?></li>
                                    <?php endif; ?>
                                    <?php if (!empty($event_data['kategori_event'])): ?>
                                        <li><i class="fas fa-tag"></i> <strong>Kategori:</strong> <?php echo htmlspecialchars(ucfirst($event_data['kategori_event'])); ?></li>
                                    <?php endif; ?>
                                </ul>
                            </section>

                            <section class="event-description">
                                <h3>Deskripsi Event</h3>
                                <?php echo nl2br(htmlspecialchars($event_data['deskripsi_event'])); ?>

                                <?php if (!empty($event_data['pembicara'])): ?>
                                    <h5 class="mt-4">Pembicara / Bintang Tamu:</h5>
                                    <p><?php echo nl2br(htmlspecialchars($event_data['pembicara'])); ?></p>
                                <?php endif; ?>

                                <?php if (!empty($event_data['agenda'])): ?>
                                    <h5 class="mt-4">Agenda Acara:</h5>
                                    <div style="white-space: pre-wrap; font-size: 0.9rem; background-color: #f8f9fa; padding: 10px; border-radius: 4px;"><?php echo htmlspecialchars($event_data['agenda']); ?></div>
                                <?php endif; ?>
                            </section>
                        </div>

                        <div class="col-lg-4">
                            <aside class="event-sidebar">
                                <section class="event-registration card shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title text-center mb-3 event-sidebar-section">Registrasi Event</h5>
                                        <?php if (isset($event_data['harga_tiket']) && $event_data['harga_tiket'] > 0): ?>
                                            <p class="text-center"><strong style="font-size: 1.5rem; color: #d62828;">Rp <?php echo number_format($event_data['harga_tiket'], 0, ',', '.'); ?></strong></p>
                                        <?php else: ?>
                                            <p class="text-center"><span class="badge badge-success p-2">GRATIS</span></p>
                                        <?php endif; ?>
                                        
                                        <?php if (isset($event_data['kuota_peserta']) && $event_data['kuota_peserta'] > 0): ?>
                                        <p class="text-center text-muted small">
                                            Kuota: <strong><?php echo htmlspecialchars($event_data['kuota_peserta']); ?></strong> peserta
                                        </p>
                                        <?php endif; ?>
                                        
                                        <?php
                                        $today_dt = new DateTime();
                                        $batas_pendaftaran_dt = !empty($event_data['batas_pendaftaran']) ? new DateTime($event_data['batas_pendaftaran']) : null;
                                        $event_selesai_dt = new DateTime($event_data['tanggal_selesai_event'] . ' ' . $event_data['waktu_selesai_event']);

                                        $can_register_button = true;
                                        $button_text = "Daftar Sekarang";
                                        $button_class = "btn-success";

                                        if ($event_data['status_event'] == 'selesai' || $event_data['status_event'] == 'dibatalkan' || $today_dt > $event_selesai_dt) {
                                            $can_register_button = false;
                                            $button_text = "Event Telah Selesai/Dibatalkan";
                                            $button_class = "btn-secondary";
                                        } elseif ($batas_pendaftaran_dt && $today_dt > $batas_pendaftaran_dt) {
                                            $can_register_button = false;
                                            $button_text = "Pendaftaran Ditutup";
                                            $button_class = "btn-secondary";
                                        } elseif ($pendaftaran_status == 'terkonfirmasi') {
                                            $can_register_button = false;
                                            $button_text = "Sudah Terdaftar";
                                            $button_class = "btn-info"; // Warna biru untuk sudah terdaftar
                                        } elseif ($pendaftaran_status == 'menunggu_konfirmasi') {
                                            $can_register_button = false;
                                            $button_text = "Menunggu Konfirmasi";
                                            $button_class = "btn-warning"; // Warna kuning untuk menunggu konfirmasi
                                        }
                                        ?>

                                        <?php if ($is_peserta): // Tombol daftar hanya untuk peserta ?>
                                            <?php if ($can_register_button): ?>
                                                <button type="button" class="btn <?php echo $button_class; ?> btn-block btn-lg mt-3 register-button"
                                                        data-event-id="<?php echo htmlspecialchars($event_data['event_id']); ?>"
                                                        data-event-name="<?php echo htmlspecialchars($event_data['nama_event']); ?>">
                                                    <i class="fas fa-edit mr-2"></i><?php echo $button_text; ?>
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn <?php echo $button_class; ?> btn-block btn-lg mt-3" disabled>
                                                    <?php echo $button_text; ?>
                                                </button>
                                            <?php endif; ?>
                                            <?php if (!empty($event_data['batas_pendaftaran'])): ?>
                                            <p class="text-center small mt-2">Pendaftaran ditutup pada: <?php echo date('d M Y', strtotime($event_data['batas_pendaftaran'])); ?></p>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </section>

                                <?php if (!empty($event_data['narahubung_nama']) || !empty($event_data['narahubung_email']) || !empty($event_data['narahubung_telepon'])): ?>
                                <section class="event-organizer card shadow-sm mt-4">
                                    <div class="card-body">
                                        <h5 class="card-title text-center mb-3 event-sidebar-section">Informasi Kontak</h5>
                                        <ul class="list-unstyled small">
                                            <?php if (!empty($event_data['narahubung_nama'])): ?>
                                                <li><i class="fas fa-user mr-2"></i> <?php echo htmlspecialchars($event_data['narahubung_nama']); ?></li>
                                            <?php endif; ?>
                                            <?php if (!empty($event_data['narahubung_telepon'])): ?>
                                                <li><i class="fas fa-phone mr-2"></i> <?php echo htmlspecialchars($event_data['narahubung_telepon']); ?></li>
                                            <?php endif; ?>
                                            <?php if (!empty($event_data['narahubung_email'])): ?>
                                                <li><i class="fas fa-envelope mr-2"></i> <?php echo htmlspecialchars($event_data['narahubung_email']); ?></li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </section>
                                <?php endif; ?>
                            </aside>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="container">
                <div class="alert alert-danger mt-4" role="alert">
                    <h4 class="alert-heading">Event Tidak Ditemukan!</h4>
                    <p><?php echo htmlspecialchars($page_error_message); ?></p>
                    <hr>
                    <p class="mb-0">Silakan kembali ke <a href="cari-event.php" class="alert-link">halaman pencarian event</a>.</p>
                </div>
            </div>
        <?php endif; ?>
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

    <div class="modal fade" id="confirmRegisterModal" tabindex="-1" role="dialog" aria-labelledby="confirmRegisterModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmRegisterModalLabel">Konfirmasi Pendaftaran Event</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    Apakah Anda yakin ingin mendaftar untuk event "<strong id="eventNameInModal"></strong>"?
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tidak</button>
                    <button type="button" class="btn btn-success" id="confirmRegisterBtn">Ya, Daftar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="registrationStatusModal" tabindex="-1" role="dialog" aria-labelledby="registrationStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="registrationStatusModalLabel">Status Pendaftaran</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="registrationStatusBody">
                    </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script> <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function() {
            let eventToRegisterId = null;
            let eventToRegisterName = '';

            // Handle klik tombol "Daftar Sekarang"
            // Pastikan selector sesuai dengan class tombol di detail-event.php
            $('.register-button').on('click', function() {
                eventToRegisterId = $(this).data('event-id');
                eventToRegisterName = $(this).data('event-name');
                $('#eventNameInModal').text(eventToRegisterName);
                $('#confirmRegisterModal').modal('show');
            });

            // Handle klik tombol "Ya, Daftar" di modal konfirmasi
            $('#confirmRegisterBtn').on('click', function() {
                $('#confirmRegisterModal').modal('hide'); // Sembunyikan modal konfirmasi
                
                // Tampilkan loading atau pesan "Sedang menunggu konfirmasi..."
                $('#registrationStatusBody').html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Sedang memproses pendaftaran...</div>');
                $('#registrationStatusModalLabel').text('Memproses Pendaftaran');
                $('#registrationStatusModal').modal('show');

                // Kirim data pendaftaran via AJAX
                $.ajax({
                    url: 'php/proses_pendaftaran_event.php', // Pastikan path ini benar
                    type: 'POST',
                    data: { event_id: eventToRegisterId },
                    dataType: 'json', // Harap server mengembalikan JSON
                    success: function(response) {
                        if (response.status === 'success') {
                            $('#registrationStatusBody').html('<p class="text-success text-center"><i class="fas fa-check-circle"></i> ' + response.message + '</p>');
                            $('#registrationStatusModalLabel').text('Pendaftaran Berhasil Diajukan');
                            // Opsional: perbarui tampilan tombol di kartu event
                            // Di halaman detail, ada satu tombol, jadi lebih mudah
                            const $registerButton = $('.register-button[data-event-id="' + eventToRegisterId + '"]');
                            $registerButton.removeClass('btn-success register-button')
                                            .addClass('btn-warning')
                                            .text('Menunggu Konfirmasi')
                                            .prop('disabled', true);
                            
                            // Setelah beberapa saat, sembunyikan modal status dan refresh halaman
                            setTimeout(function() {
                                $('#registrationStatusModal').modal('hide');
                                location.reload(); // Refresh halaman untuk memastikan status button terupdate dari PHP
                            }, 2000); // Sembunyikan setelah 2 detik
                            
                        } else {
                            $('#registrationStatusBody').html('<p class="text-danger text-center"><i class="fas fa-times-circle"></i> ' + response.message + '</p>');
                            $('#registrationStatusModalLabel').text('Pendaftaran Gagal');
                            // Tampilkan modal status, biarkan user menutupnya
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#registrationStatusBody').html('<p class="text-danger text-center"><i class="fas fa-exclamation-triangle"></i> Terjadi kesalahan saat memproses permintaan. Silakan coba lagi. (' + error + ')</p>');
                        $('#registrationStatusModalLabel').text('Terjadi Kesalahan');
                    },
                    complete: function() {
                        // Pastikan modal status ditampilkan setelah AJAX selesai
                        // Ini sudah ditangani di bagian success/error, tapi tidak ada salahnya
                        // jika Anda memiliki logika kompleks yang mungkin tidak langsung menutup modal.
                        // For simplicity, we keep the direct modal show/hide in success/error.
                    }
                });
            });
        });
    </script>
</body>
</html>