<?php
session_start();
require_once 'php/config.php';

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

$upcoming_events = [];
$past_events = [];

// Ambil Event Terdaftar/Mendatang
// Hanya event yang statusnya 'dipublikasikan' atau 'berlangsung' dan belum lewat tanggal selesainya
// dan status pendaftaran peserta bukan 'dibatalkan_peserta' atau 'dibatalkan_panitia'
$sql_upcoming = "SELECT e.event_id, e.nama_event, e.tanggal_mulai_event, e.tanggal_selesai_event, e.lokasi_event, 
                        pe.status_pendaftaran, p.nama_panitia
                 FROM pendaftaran_event pe
                 JOIN event e ON pe.event_id = e.event_id
                 JOIN panitia p ON e.panitia_id = p.panitia_id
                 WHERE pe.peserta_id = ? 
                   AND e.tanggal_selesai_event >= CURDATE()
                   AND e.status_event IN ('dipublikasikan', 'berlangsung')
                   AND pe.status_pendaftaran NOT IN ('dibatalkan_peserta', 'dibatalkan_panitia')
                 ORDER BY e.tanggal_mulai_event ASC";

if ($stmt_upcoming = $mysqli->prepare($sql_upcoming)) {
    $stmt_upcoming->bind_param("i", $peserta_id_session);
    if ($stmt_upcoming->execute()) {
        $result_upcoming = $stmt_upcoming->get_result();
        while ($row = $result_upcoming->fetch_assoc()) {
            $upcoming_events[] = $row;
        }
    } else {
        // echo "Error: " . $stmt_upcoming->error;
    }
    $stmt_upcoming->close();
} else {
    // echo "Error: " . $mysqli->error;
}

// Ambil Riwayat Event
// Event yang sudah lewat tanggal selesainya ATAU status eventnya 'selesai' atau 'dibatalkan'
// dan status pendaftaran peserta bukan 'dibatalkan_peserta' atau 'dibatalkan_panitia'
$sql_past = "SELECT e.event_id, e.nama_event, e.tanggal_mulai_event, e.tanggal_selesai_event, e.lokasi_event, e.status_event AS event_status_global,
                    pe.status_pendaftaran, p.nama_panitia,
                    (SELECT COUNT(*) FROM ulasan_dan_rating ur WHERE ur.event_id = e.event_id AND ur.peserta_id = pe.peserta_id) as sudah_review,
                    (SELECT COUNT(*) FROM sertifikat_digital sd WHERE sd.event_id = e.event_id AND sd.peserta_id = pe.peserta_id AND sd.status_unduh = 'siap_diunduh') as sertifikat_tersedia 
             FROM pendaftaran_event pe
             JOIN event e ON pe.event_id = e.event_id
             JOIN panitia p ON e.panitia_id = p.panitia_id
             WHERE pe.peserta_id = ?
               AND (e.tanggal_selesai_event < CURDATE() OR e.status_event IN ('selesai', 'dibatalkan'))
               AND pe.status_pendaftaran NOT IN ('dibatalkan_peserta', 'dibatalkan_panitia')
             ORDER BY e.tanggal_selesai_event DESC";

if ($stmt_past = $mysqli->prepare($sql_past)) {
    $stmt_past->bind_param("i", $peserta_id_session);
    if ($stmt_past->execute()) {
        $result_past = $stmt_past->get_result();
        while ($row = $result_past->fetch_assoc()) {
            $past_events[] = $row;
        }
    } else {
        // echo "Error: " . $stmt_past->error;
    }
    $stmt_past->close();
} else {
    // echo "Error: " . $mysqli->error;
}

$page_feedback_message = $_SESSION['page_message'] ?? '';
$page_feedback_type = $_SESSION['page_message_type'] ?? '';
unset($_SESSION['page_message']);
unset($_SESSION['page_message_type']);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Saya - Go-On</title>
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

        .page-header { background: linear-gradient(135deg, #563d7c, #d62828); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header h1 { font-weight: 700; font-size: 2.2rem; }

        .nav-tabs .nav-link { border: 1px solid transparent; border-top-left-radius: .35rem; border-top-right-radius: .35rem; color: #555; font-weight: 500; }
        .nav-tabs .nav-link.active { color: #d62828; background-color: #fff; border-color: #dee2e6 #dee2e6 #fff; border-bottom: 2px solid #d62828 !important; }
        .nav-tabs .nav-link:hover { border-color: #e9ecef #e9ecef #dee2e6; color: #d62828; }
        .tab-content { background-color: #fff; padding: 1.5rem; border: 1px solid #dee2e6; border-top: none; border-radius: 0 0 .35rem .35rem; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.05); }

        .my-event-item { border: 1px solid #e0e0e0; border-radius: 0.35rem; margin-bottom: 1rem; padding: 1rem; background-color: #fdfdfd; transition: box-shadow 0.3s ease-in-out; }
        .my-event-item:hover { box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.075); }
        .my-event-item h5 { font-weight: 600; color: #333; font-size: 1.1rem; margin-bottom: 0.25rem; }
        .my-event-item h5 a { color: inherit; text-decoration: none; }
        .my-event-item h5 a:hover { color: #d62828; }
        .my-event-item .event-date, .my-event-item .event-status, .my-event-item .event-organizer { font-size: 0.85rem; color: #666; margin-bottom: 0.5rem; }
        .my-event-item .event-status .badge { font-size: 0.8rem; padding: 0.3em 0.6em; }
        .my-event-item .actions .btn { font-size: 0.8rem; padding: 0.3rem 0.7rem; margin-right: 0.5rem; margin-top: 0.5rem; }
        .my-event-item .actions .btn-info { background-color: #17a2b8; border-color: #17a2b8;}
        .my-event-item .actions .btn-info:hover { background-color: #138496; border-color: #117a8b;}
        .my-event-item .actions .btn-warning { color: #212529; background-color: #ffc107; border-color: #ffc107;}
        .my-event-item .actions .btn-warning:hover { color: #212529; background-color: #e0a800; border-color: #d39e00;}
        .my-event-item .actions .btn-success { background-color: #28a745; border-color: #28a745;}
        .my-event-item .actions .btn-success:hover { background-color: #1e7e34; border-color: #1e7e34;}
        .my-event-item .actions .btn-danger { background-color: #dc3545; border-color: #dc3545;}
        .my-event-item .actions .btn-danger:hover { background-color: #c82333; border-color: #bd2130;}

        .empty-state { text-align: center; padding: 2rem; color: #777; }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; color: #ccc; }
        .alert ul { margin-bottom: 0; padding-left: 20px;}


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
        .page-header, .tab-content { animation: fadeIn 0.5s ease-out forwards; }
        .my-event-item { animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header h1 { font-size: 1.8rem; }
            .my-event-item .actions .btn { margin-bottom: 0.5rem; display: block; width: 100%; }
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
                    <li class="nav-item active">
                        <a class="nav-link" href="event-saya.php">Event Saya <span class="sr-only">(current)</span></a>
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

    <main role="main" class="mt-5 pt-5">
        <div class="page-header">
            <div class="container">
                <h1><i class="fas fa-calendar-check mr-2"></i>Event Saya</h1>
            </div>
        </div>

        <div class="container mb-5">
            <?php if (!empty($page_feedback_message)): ?>
                <div class="alert alert-<?php echo htmlspecialchars($page_feedback_type); ?> alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($page_feedback_message); ?>
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            <?php endif; ?>

            <ul class="nav nav-tabs mb-4" id="myEventTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link active" id="upcoming-events-tab" data-toggle="tab" href="#upcoming-events" role="tab" aria-controls="upcoming-events" aria-selected="true">
                        <i class="fas fa-clock mr-1"></i> Event Terdaftar/Mendatang (<?php echo count($upcoming_events); ?>)
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link" id="past-events-tab" data-toggle="tab" href="#past-events" role="tab" aria-controls="past-events" aria-selected="false">
                        <i class="fas fa-history mr-1"></i> Riwayat Event (<?php echo count($past_events); ?>)
                    </a>
                </li>
            </ul>

            <div class="tab-content" id="myEventTabContent">
                <div class="tab-pane fade show active" id="upcoming-events" role="tabpanel" aria-labelledby="upcoming-events-tab">
                    <?php if (!empty($upcoming_events)): ?>
                        <?php foreach ($upcoming_events as $event): ?>
                            <div class="my-event-item">
                                <div class="row align-items-center">
                                    <div class="col-md-7">
                                        <h5><a href="detail-event.php?id=<?php echo $event['event_id']; ?>"><?php echo htmlspecialchars($event['nama_event']); ?></a></h5>
                                        <div class="event-date"><i class="fas fa-calendar-day"></i> 
                                            <?php echo date('d M Y', strtotime($event['tanggal_mulai_event'])); ?>
                                            <?php if($event['tanggal_mulai_event'] != $event['tanggal_selesai_event'] && !empty($event['tanggal_selesai_event'])) { echo " - " . date('d M Y', strtotime($event['tanggal_selesai_event'])); } ?>
                                        </div>
                                        <div class="event-organizer"><i class="fas fa-user-tie"></i> Diselenggarakan oleh: <?php echo htmlspecialchars($event['nama_panitia']); ?></div>
                                        <div class="event-status">Status Pendaftaran: 
                                            <?php
                                            $status_class = 'badge-secondary';
                                            $status_text = ucfirst(str_replace('_', ' ', $event['status_pendaftaran']));
                                            if ($event['status_pendaftaran'] == 'terkonfirmasi') $status_class = 'badge-success';
                                            else if ($event['status_pendaftaran'] == 'menunggu_pembayaran') $status_class = 'badge-warning text-dark';
                                            else if (strpos($event['status_pendaftaran'], 'dibatalkan') !== false) $status_class = 'badge-danger';
                                            ?>
                                            <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-5 text-md-right actions">
                                        <a href="detail-event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-info-circle"></i> Detail Event</a>
                                        <?php if ($event['status_pendaftaran'] == 'menunggu_pembayaran'): ?>
                                            <a href="pembayaran.php?pendaftaran_id=<?php /* echo $event['pendaftaran_id']; // Anda perlu pendaftaran_id di sini */ ?>" class="btn btn-sm btn-primary"><i class="fas fa-money-check-alt"></i> Bayar Sekarang</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <p>Anda belum mendaftar event apapun yang akan datang.</p>
                            <a href="cari-event.php" class="btn btn-primary">Cari Event Sekarang</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tab-pane fade" id="past-events" role="tabpanel" aria-labelledby="past-events-tab">
                    <?php if (!empty($past_events)): ?>
                        <?php foreach ($past_events as $event): ?>
                            <div class="my-event-item">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h5><a href="detail-event.php?id=<?php echo $event['event_id']; ?>"><?php echo htmlspecialchars($event['nama_event']); ?></a></h5>
                                        <div class="event-date"><i class="fas fa-calendar-check"></i> Selesai pada <?php echo date('d M Y', strtotime($event['tanggal_selesai_event'])); ?></div>
                                        <div class="event-organizer"><i class="fas fa-user-tie"></i> Diselenggarakan oleh: <?php echo htmlspecialchars($event['nama_panitia']); ?></div>
                                    </div>
                                    <div class="col-md-6 text-md-right actions">
                                        <?php if ($event['event_status_global'] == 'selesai' && ($event['status_pendaftaran'] == 'terkonfirmasi' || $event['status_pendaftaran'] == 'hadir') && !$event['sudah_review']): ?>
                                            <a href="beri-ulasan.php?event_id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-warning text-dark"><i class="fas fa-star"></i> Beri Ulasan</a>
                                        <?php elseif($event['sudah_review']): ?>
                                             <button class="btn btn-sm btn-outline-secondary disabled"><i class="fas fa-check-circle"></i> Sudah Diulas</button>
                                        <?php endif; ?>
                                        
                                        <?php if ($event['sertifikat_tersedia']): ?>
                                            <a href="sertifikat-saya.php#cert_event_<?php echo $event['event_id']; ?>" class="btn btn-sm btn-success"><i class="fas fa-certificate"></i> Lihat Sertifikat</a>
                                        <?php elseif ($event['event_status_global'] == 'selesai' && ($event['status_pendaftaran'] == 'terkonfirmasi' || $event['status_pendaftaran'] == 'hadir')): ?>
                                            <button class="btn btn-sm btn-secondary disabled"><i class="fas fa-times-circle"></i> Sertifikat Belum Ada</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-folder-open"></i>
                            <p>Anda belum memiliki riwayat event.</p>
                        </div>
                    <?php endif; ?>
                </div>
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
                    <a href="#" class="text-white-50 mr-3" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="text-white-50 mr-3" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" class="text-white-50" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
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