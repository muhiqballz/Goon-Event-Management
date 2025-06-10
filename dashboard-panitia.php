<?php
session_start();
// --- DEBUGGING: AKTIFKAN TAMPILAN ERROR LENGKAP ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
// --- AKHIR DEBUGGING ---

require_once 'php/config.php'; // Pastikan path ke config.php benar

// Autentikasi dan Otorisasi
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
 }
// ... lanjutkan dengan sisa kode Anda di bawahnya


if ($_SESSION["user_role"] !== 'panitia') {
    if ($_SESSION["user_role"] === 'peserta') {
        header("location: index.php");
    } else {
        session_unset();
        session_destroy();
        header("location: login.php?error=unauthorized_access");
    }
    exit;
}

$nama_panitia = htmlspecialchars($_SESSION["user_nama"]);
$panitia_id_session = $_SESSION["user_id"]; // Ambil user_id panitia

// --- AMBIL DATA EVENT AKTIF DARI DATABASE ---
$active_events = [];
$sql_active_events = "SELECT event_id, nama_event, tanggal_mulai_event, status_event
                      FROM event
                      WHERE panitia_id = ? AND (status_event = 'dipublikasikan' OR status_event = 'berlangsung')
                      ORDER BY tanggal_mulai_event ASC
                      LIMIT 5"; // Batasi misalnya 5 event teraktif

if ($stmt_active = $mysqli->prepare($sql_active_events)) {
    $stmt_active->bind_param("i", $panitia_id_session);
    if ($stmt_active->execute()) {
        $result_active = $stmt_active->get_result();
        while ($row = $result_active->fetch_assoc()) {
            $active_events[] = $row;
        }
    } else {
        // error_log("Error fetching active events: " . $stmt_active->error);
    }
    $stmt_active->close();
} else {
    // error_log("Error preparing active events query: " . $mysqli->error);
}

// --- AMBIL DATA PENDAFTARAN MENUNGGU KONFIRMASI DARI DATABASE ---
$pending_registrations = [];
$sql_pending_reg = "SELECT pe.pendaftaran_id, pe.event_id, e.nama_event,
                           u.nama_lengkap AS nama_peserta,    -- Menggunakan nama_lengkap dari tabel peserta
                           u.email AS email_peserta,         -- Menggunakan email dari tabel peserta
                           u.no_telepon AS no_telepon_peserta, -- Menggunakan no_telepon dari tabel peserta
                           pe.tanggal_pendaftaran
                    FROM pendaftaran_event pe
                    JOIN peserta u ON pe.peserta_id = u.peserta_id -- Menggunakan tabel 'peserta'
                    JOIN event e ON pe.event_id = e.event_id
                    WHERE e.panitia_id = ? AND pe.status_pendaftaran = 'menunggu_konfirmasi'
                    ORDER BY pe.tanggal_pendaftaran ASC";

if ($stmt_pending = $mysqli->prepare($sql_pending_reg)) {
    $stmt_pending->bind_param("i", $panitia_id_session);
    if ($stmt_pending->execute()) {
        $result_pending = $stmt_pending->get_result();
        while ($row = $result_pending->fetch_assoc()) {
            $pending_registrations[] = $row;
        }
    } else {
        // error_log("Error fetching pending registrations: " . $stmt_pending->error);
    }
    $stmt_pending->close();
} else {
    // error_log("Error preparing pending registrations query: " . $mysqli->error);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Panitia - Go-On</title>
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

        #pendingRegistrationsList {
        scroll-margin-top: 200px; }

        .page-header-panitia {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: #fff;
            padding: 2.5rem 1.5rem;
            margin-bottom: 2.5rem;
            border-radius: 0 0 .5rem .5rem;
            text-align: left;
        }
        .page-header-panitia h1 { font-weight: 700; font-size: 2.2rem; }
        .page-header-panitia p { font-size: 1rem; opacity: 0.9; }

        .quick-actions .btn {
            padding: 1rem 1.5rem; font-size: 1.1rem; font-weight: 500;
            border-radius: 0.35rem; margin-bottom: 1rem; display: flex;
            align-items: center; justify-content: center;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); width: 100%;
        }
        .quick-actions .btn i { margin-right: 0.75rem; font-size: 1.3rem; }
        .quick-actions .btn-custom-primary { background-color: #d62828; border-color: #d62828; color: #fff; }
        .quick-actions .btn-custom-primary:hover {
            background-color: #b02020; border-color: #a01d1d;
            transform: translateY(-3px); box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }
        .quick-actions .btn-custom-secondary { background-color: #007bff; border-color: #007bff; color: #fff; }
        .quick-actions .btn-custom-secondary:hover {
            background-color: #0056b3; border-color: #0056b3;
            transform: translateY(-3px); box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }

        .managed-event-item {
            background-color: #fff; border: 1px solid #e0e0e0;
            border-left: 5px solid #007bff; border-radius: 0.35rem;
            margin-bottom: 1rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }
        .managed-event-item:hover { box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.1); border-left-color: #0056b3; transform: translateY(-2px); }
        .managed-event-item h5 { font-weight: 600; color: #333; font-size: 1.15rem; margin-bottom: 0.3rem; }
        .managed-event-item .event-date-status { font-size: 0.85rem; color: #666; margin-bottom: 0.75rem; }
        .managed-event-item .event-date-status .badge { font-size: 0.8rem; padding: 0.3em 0.6em; vertical-align: middle; }
        .managed-event-item .actions .btn-sm { font-size: 0.8rem; padding: 0.3rem 0.7rem; margin-right: 0.5rem; margin-top: 0.5rem; }
        .managed-event-item .actions .btn-outline-primary { color: #007bff; border-color: #007bff;}
        .managed-event-item .actions .btn-outline-primary:hover { background-color: #007bff; color: #fff;}
        /* Style untuk tombol hapus di dashboard */
        .managed-event-item .actions .btn-outline-danger { color: #dc3545; border-color: #dc3545;}
        .managed-event-item .actions .btn-outline-danger:hover { background-color: #dc3545; color: #fff;}

        /* Style untuk pending registration item */
        .pending-registration-item {
            background-color: #fff; border: 1px solid #e0e0e0;
            border-left: 5px solid #ffc107; /* Warna kuning untuk pending */
            border-radius: 0.35rem;
            margin-bottom: 1rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            display: flex; /* Untuk flexbox layout */
            align-items: center; /* Vertically align items */
        }
        .pending-registration-item:hover { box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.1); border-left-color: #e0a800; transform: translateY(-2px); }
        .pending-registration-item .reg-info { flex-grow: 1; }
        .pending-registration-item .reg-info h6 { font-weight: 600; color: #333; margin-bottom: 0.2rem; font-size: 1rem; }
        .pending-registration-item .reg-info p { font-size: 0.85rem; color: #666; margin-bottom: 0.2rem; }
        .pending-registration-item .reg-actions { white-space: nowrap; margin-left: 1rem; }
        .pending-registration-item .reg-actions .btn-sm { margin-left: 0.5rem; }
        .pending-registration-item .reg-actions .btn-success { background-color: #28a745; border-color: #28a745; }
        .pending-registration-item .reg-actions .btn-danger { background-color: #dc3545; border-color: #dc3545; }


        .section-title {
            font-weight: 600; color: #333; margin-bottom: 1.5rem;
            padding-bottom: 0.5rem; border-bottom: 2px solid #e0e0e0;
        }
        .empty-state {
            text-align: center; padding: 2rem; background-color: #fff;
            border-radius: 0.5rem; border: 1px dashed #ced4da;
            color: #777; margin-top: 1rem;
        }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; color: #ced4da; }
        .empty-state .btn-sm { font-size: 0.9rem; padding: 0.5rem 1rem;}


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
        .page-header-panitia, .quick-actions, .managed-event-item, .empty-state, .pending-registration-item { animation: fadeIn 0.5s ease-out forwards; }
        .quick-actions .col-lg-4:nth-child(1) .btn { animation-delay: 0.1s; }
        .quick-actions .col-lg-4:nth-child(2) .btn { animation-delay: 0.2s; }

        @media (max-width: 768px) {
            .page-header-panitia h1 { font-size: 1.8rem; }
            .quick-actions .btn { font-size: 1rem; }
            .managed-event-item .actions .btn-sm { display: block; width: 100%; margin-bottom: 0.5rem; }
            .managed-event-item .actions .btn-sm:last-child { margin-bottom: 0; }
            .footer { text-align: center; }
            .footer .row > div { margin-bottom: 2rem; }
            .footer .fab { margin: 0 0.75rem; }
            .pending-registration-item { flex-direction: column; align-items: flex-start; }
            .pending-registration-item .reg-actions { margin-left: 0; margin-top: 1rem; width: 100%; text-align: center; }
            .pending-registration-item .reg-actions .btn-sm { display: block; width: 100%; margin-left: 0; margin-bottom: 0.5rem; }
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="dashboard-panitia.php"> <img src="logo transparan.png" alt="Go-On Logo" id="navbarLogo">
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#panitiaNavbar" aria-controls="panitiaNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="panitiaNavbar">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item active">
                        <a class="nav-link" href="dashboard-panitia.php">Dashboard <span class="sr-only">(current)</span></a> </li>
                    <li class="nav-item">
                        <a class="nav-link" href="buat-event.php">Buat Event Baru</a> </li>
                    <li class="nav-item">
                        <a class="nav-link" href="event-dikelola.php">Event Saya</a> </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarUserDropdownPanitia" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-user-shield mr-1"></i>
                            <span><?php echo $nama_panitia; ?></span> </a>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarUserDropdownPanitia">
                            <a class="dropdown-item" href="profil-panitia.php">Profil Panitia</a> <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="php/proses_logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header-panitia">
            <div class="container">
                <h1>Dashboard Panitia</h1>
                <p>Selamat datang, <span style="font-weight:bold;"><?php echo $nama_panitia; ?></span>! Kelola event Anda dari sini.</p> </div>
        </div>

        <div class="container mb-5">
            <section class="quick-actions mb-5">
                <h3 class="section-title">Aksi Cepat</h3>
                <div class="row">
                    <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
                        <a href="buat-event.php" class="btn btn-custom-primary"><i class="fas fa-plus-circle"></i>Buat Event Baru</a> </div>
                    <div class="col-lg-4 col-md-6">
                        <a href="event-dikelola.php" class="btn btn-custom-secondary"><i class="fas fa-list-alt"></i>Kelola Event Saya</a> </div>
                    <div class="col-lg-4 col-md-6">
                        <a href="#pendingRegistrationsList"  class="btn btn-info text-white"><i class="fas fa-users-cog"></i>Kelola Pendaftar</a>
                        
                    </div>
                </div>
            </section>

            <section class="managed-events">
                <h3 class="section-title">Event Saya yang Sedang Aktif</h3>
                <div id="activeEventsListDashboard">
                    <?php if (!empty($active_events)): ?>
                        <?php foreach ($active_events as $event): ?>
                            <div class="managed-event-item" data-event-id="<?php echo $event['event_id']; ?>">
                                <div class="row align-items-center">
                                    <div class="col-md-7">
                                        <h5><?php echo htmlspecialchars($event['nama_event']); ?></h5>
                                        <div class="event-date-status">
                                            <i class="fas fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($event['tanggal_mulai_event'])); ?>
                                            | Status:
                                            <?php
                                            $status_badge_class = 'badge-secondary';
                                            $status_text = ucfirst(htmlspecialchars($event['status_event']));
                                            switch ($event['status_event']) {
                                                case 'dipublikasikan': $status_badge_class = 'badge-success'; break;
                                                case 'berlangsung': $status_badge_class = 'badge-primary'; break;
                                            }
                                            ?>
                                            <span class="badge <?php echo $status_badge_class; ?>"><?php echo $status_text; ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-5 text-md-right actions">
                                        <a href="edit-event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Event"><i class="fas fa-edit"></i> Edit</a>
                                        <a href="#" onclick="confirmDeleteEventDashboard(<?php echo $event['event_id']; ?>, this); return false;" class="btn btn-sm btn-outline-danger" title="Hapus Event"><i class="fas fa-trash-alt"></i> Hapus</a>
                                        <a href="lihat-peserta.php?event_id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-info text-white" title="Kelola Pendaftar"><i class="fas fa-users"></i> Pendaftar</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-check"></i>
                            <p>Tidak ada event aktif yang Anda kelola saat ini.</p>
                            <a href="buat-event.php" class="btn btn-sm btn-success mt-2"><i class="fas fa-plus-circle"></i> Buat Event Baru</a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="mt-5">
                <h3 class="section-title">Pendaftaran Menunggu Konfirmasi</h3>
                <div id="pendingRegistrationsList">
                    <?php if (!empty($pending_registrations)): ?>
                        <?php foreach ($pending_registrations as $reg): ?>
                            <div class="pending-registration-item" data-registration-id="<?php echo $reg['pendaftaran_id']; ?>">
                                <div class="reg-info">
                                    <h6>Pendaftaran untuk Event: "<?php echo htmlspecialchars($reg['nama_event']); ?>"</h6>
                                    <p><i class="fas fa-user"></i> Peserta: <?php echo htmlspecialchars($reg['nama_peserta']); ?> (<?php echo htmlspecialchars($reg['email_peserta']); ?>)</p>
                                    <p><i class="fas fa-phone"></i> No. Telepon: <?php echo htmlspecialchars($reg['no_telepon_peserta'] ?: '-'); ?></p>
                                    <p><i class="fas fa-clock"></i> Diajukan: <?php echo date('d M Y H:i', strtotime($reg['tanggal_pendaftaran'])); ?></p>
                                </div>
                                <div class="reg-actions">
                                    <button type="button" class="btn btn-sm btn-success confirm-registration-btn" data-registration-id="<?php echo $reg['pendaftaran_id']; ?>" data-event-name="<?php echo htmlspecialchars($reg['nama_event']); ?>" data-peserta-name="<?php echo htmlspecialchars($reg['nama_peserta']); ?>">
                                        <i class="fas fa-check-circle"></i> Konfirmasi
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger reject-registration-btn" data-registration-id="<?php echo $reg['pendaftaran_id']; ?>" data-event-name="<?php echo htmlspecialchars($reg['nama_event']); ?>" data-peserta-name="<?php echo htmlspecialchars($reg['nama_peserta']); ?>">
                                        <i class="fas fa-times-circle"></i> Tolak
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-user-check"></i>
                            <p>Tidak ada pendaftaran yang menunggu konfirmasi saat ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="mt-5">
                <h3 class="section-title">Notifikasi & Ulasan Terbaru</h3>
                <div class="alert alert-info" role="alert">
                    <i class="fas fa-bell mr-2"></i> Tidak ada notifikasi baru saat ini.
                </div>
            </section>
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
                    <a href="#" class="text-white-50 mr-3" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-white-50 mr-3" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white-50" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div>
        <div class="footer-copyright text-center">
            © <?php echo date("Y"); ?> Copyright:
            <a href="index.php"> Go-On Platform</a>. Dibuat dengan <i class="fas fa-heart text-danger"></i> untuk Edukasi.
        </div>
    </footer>

    <div class="modal fade" id="confirmActionModal" tabindex="-1" role="dialog" aria-labelledby="confirmActionModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmActionModalLabel">Konfirmasi Aksi</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p id="actionConfirmationText"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="executeActionButton">Lanjutkan</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="actionStatusModal" tabindex="-1" role="dialog" aria-labelledby="actionStatusModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="actionStatusModalLabel">Status Aksi</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body" id="actionStatusBody">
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
        // Fungsi untuk konfirmasi hapus event (sudah ada)
        function confirmDeleteEventDashboard(eventId, buttonElement) {
            if (confirm("Apakah Anda yakin ingin menghapus event ini? Aksi ini akan menghapus data event secara permanen dan tidak dapat dibatalkan.")) {
                const eventItem = $(buttonElement).closest('.managed-event-item');

                if (eventItem.length) {
                    eventItem.css('opacity', '0.5'); // Efek visual sementara
                }

                const formData = new FormData();
                formData.append('event_id', eventId);

                fetch('php/proses_hapus_event.php', { // Pastikan path ini benar
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(errData => {
                            throw new Error(errData.message || 'Server merespons dengan error.');
                        }).catch(() => {
                            throw new Error('Server merespons dengan error HTTP: ' + response.status);
                        });
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        if (eventItem.length) {
                            eventItem.css({
                                'transition': 'opacity 0.4s ease-out, transform 0.4s ease-out',
                                'opacity': '0',
                                'transform': 'scale(0.95)'
                            });
                            setTimeout(() => {
                                eventItem.remove();
                                checkIfActiveEventsEmptyDashboard();
                            }, 400); // Sesuaikan durasi dengan transisi CSS
                        }
                        // Anda bisa menambahkan notifikasi sukses yang lebih baik di sini
                        $('#actionStatusBody').html('<p class="text-success text-center"><i class="fas fa-check-circle"></i> Event berhasil dihapus!</p>');
                        $('#actionStatusModalLabel').text('Sukses');
                        $('#actionStatusModal').modal('show');
                    } else {
                        alert('Gagal menghapus event: ' + (data.message || 'Pesan error tidak tersedia.'));
                        if (eventItem.length) {
                            eventItem.css('opacity', '1'); // Kembalikan opacity jika gagal
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan: ' + error.message);
                    if (eventItem.length) {
                        eventItem.css('opacity', '1'); // Kembalikan opacity jika error
                    }
                });
            }
        }

        function checkIfActiveEventsEmptyDashboard() {
            const activeEventsList = document.getElementById('activeEventsListDashboard');
            if (activeEventsList) {
                const remainingItems = activeEventsList.querySelectorAll('.managed-event-item');
                if (remainingItems.length === 0) {
                    const emptyStateHTML = `
                        <div class="empty-state" style="animation: fadeIn 0.5s ease-out forwards;">
                            <i class="fas fa-calendar-check"></i>
                            <p>Tidak ada event aktif yang Anda kelola saat ini.</p>
                            <a href="buat-event.php" class="btn btn-sm btn-success mt-2"><i class="fas fa-plus-circle"></i> Buat Event Baru</a>
                        </div>`;
                    activeEventsList.innerHTML = emptyStateHTML;
                }
            }
        }

        function checkIfPendingRegistrationsEmpty() {
            const pendingList = document.getElementById('pendingRegistrationsList');
            if (pendingList) {
                const remainingItems = pendingList.querySelectorAll('.pending-registration-item');
                if (remainingItems.length === 0) {
                    const emptyStateHTML = `
                        <div class="empty-state" style="animation: fadeIn 0.5s ease-out forwards;">
                            <i class="fas fa-user-check"></i>
                            <p>Tidak ada pendaftaran yang menunggu konfirmasi saat ini.</p>
                        </div>`;
                    pendingList.innerHTML = emptyStateHTML;
                }
            }
        }


        // --- Fungsionalitas Konfirmasi/Tolak Pendaftaran Baru ---
        $(document).ready(function() {
            let currentRegistrationId = null;
            let currentAction = ''; // 'konfirmasi' atau 'tolak'
            let currentEventName = '';
            let currentPesertaName = '';

            // Event listener untuk tombol Konfirmasi
            $('.confirm-registration-btn').on('click', function() {
                currentRegistrationId = $(this).data('registration-id');
                currentEventName = $(this).data('event-name');
                currentPesertaName = $(this).data('peserta-name');
                currentAction = 'konfirmasi';
                // Menggunakan tag <strong> untuk bold
                $('#actionConfirmationText').html(`Apakah Anda yakin ingin <strong>mengkonfirmasi</strong> pendaftaran <strong>${currentPesertaName}</strong> untuk event <strong>"${currentEventName}"</strong>?`);
                $('#executeActionButton').removeClass('btn-danger').addClass('btn-success').text('Konfirmasi');
                $('#confirmActionModal').modal('show');
            });

            // Event listener untuk tombol Tolak
            $('.reject-registration-btn').on('click', function() {
                currentRegistrationId = $(this).data('registration-id');
                currentEventName = $(this).data('event-name');
                currentPesertaName = $(this).data('peserta-name');
                currentAction = 'tolak';
                // Menggunakan tag <strong> untuk bold
                $('#actionConfirmationText').html(`Apakah Anda yakin ingin <strong>menolak</strong> pendaftaran <strong>${currentPesertaName}</strong> untuk event <strong>"${currentEventName}"</strong>?`);
                $('#executeActionButton').removeClass('btn-success').addClass('btn-danger').text('Tolak');
                $('#confirmActionModal').modal('show');
            });

            // Event listener untuk tombol "Lanjutkan" di modal konfirmasi
            $('#executeActionButton').on('click', function() {
                $('#confirmActionModal').modal('hide'); // Sembunyikan modal konfirmasi
                
                // Tampilkan loading di modal status
                $('#actionStatusBody').html('<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Sedang memproses...</div>');
                $('#actionStatusModalLabel').text('Memproses Aksi');
                $('#actionStatusModal').modal('show');

                $.ajax({
                    url: 'php/proses-konfirmasi-pendaftaran.php', // File PHP baru untuk memproses ini
                    type: 'POST',
                    data: {
                        pendaftaran_id: currentRegistrationId,
                        action: currentAction // 'konfirmasi' atau 'tolak'
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status === 'success') {
                            $('#actionStatusBody').html('<p class="text-success text-center"><i class="fas fa-check-circle"></i> ' + response.message + '</p>');
                            $('#actionStatusModalLabel').text('Aksi Berhasil');
                            
                            // Hapus elemen pendaftaran dari DOM
                            $(`.pending-registration-item[data-registration-id="${currentRegistrationId}"]`)
                                .css({
                                    'transition': 'opacity 0.4s ease-out, transform 0.4s ease-out',
                                    'opacity': '0',
                                    'transform': 'translateX(-100%)'
                                })
                                .fadeOut(400, function() {
                                    $(this).remove();
                                    checkIfPendingRegistrationsEmpty(); // Cek jika daftar kosong setelah dihapus
                                });

                        } else {
                            $('#actionStatusBody').html('<p class="text-danger text-center"><i class="fas fa-times-circle"></i> ' + response.message + '</p>');
                            $('#actionStatusModalLabel').text('Aksi Gagal');
                        }
                    },
                    error: function(xhr, status, error) {
                        $('#actionStatusBody').html('<p class="text-danger text-center"><i class="fas fa-exclamation-triangle"></i> Terjadi kesalahan: ' + (xhr.responseJSON ? xhr.responseJSON.message : error) + '</p>');
                        $('#actionStatusModalLabel').text('Terjadi Kesalahan');
                    },
                    complete: function() {
                        // Tidak perlu hide modal di sini, biarkan user melihat pesan dan menutupnya.
                        // setTimeout bisa ditambahkan jika ingin modal otomatis hilang setelah X detik.
                    }
                });
            });

            // Panggil ini untuk memastikan empty state ditampilkan jika tidak ada pendaftaran awal
            checkIfPendingRegistrationsEmpty();
        });
    </script>
</body>
</html>