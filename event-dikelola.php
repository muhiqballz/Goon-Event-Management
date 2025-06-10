<?php
session_start();
require_once 'php/config.php'; // Pastikan path ke config.php benar

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login.php");
    exit;
}

if ($_SESSION["user_role"] !== 'panitia') {
    if ($_SESSION["user_role"] === 'peserta') {
        header("location: index.php");
    } else {
        session_unset();
        session_destroy();
        header("location: login.php?error=unauthorized_role");
    }
    exit;
}

$panitia_id_session = $_SESSION["user_id"];
$user_nama_session = htmlspecialchars($_SESSION["user_nama"]);

// Inisialisasi array untuk menyimpan event
$events = [];
$sql = "SELECT event_id, nama_event, deskripsi_event, tanggal_mulai_event, lokasi_event, status_event, banner_path 
        FROM event 
        WHERE panitia_id = ? 
        ORDER BY tanggal_mulai_event DESC";

if ($stmt = $mysqli->prepare($sql)) {
    $stmt->bind_param("i", $panitia_id_session);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $events[] = $row;
            }
        }
    } else {
        // Log error, jangan tampilkan ke user di production
        error_log("Error fetching events for panitia: " . $stmt->error); 
        // echo "Terjadi kesalahan saat mengambil data event."; // Pesan error user-friendly
    }
    $stmt->close();
} else {
    // Log error, jangan tampilkan ke user di production
    error_log("Error preparing event fetch query: " . $mysqli->error);
    // echo "Terjadi kesalahan sistem."; // Pesan error user-friendly
}
// $mysqli->close(); // Ditutup nanti di akhir script atau di proses_hapus_event.php
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Saya (Dikelola) - Go-On</title>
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

        .page-header-panitia-event { background: linear-gradient(135deg, #007bff, #0056b3); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; }
        .page-header-panitia-event h1 { font-weight: 700; font-size: 2.2rem; }
        .page-header-panitia-event .btn-buat-event { background-color: #d62828; border-color: #d62828; color: white; font-weight: 500; }
        .page-header-panitia-event .btn-buat-event:hover { background-color: #b02020; border-color: #a01d1d; }

        .managed-event-card { background-color: #fff; border: 1px solid #e0e0e0; border-left: 5px solid #007bff; border-radius: 0.35rem; margin-bottom: 1.5rem; display: flex; flex-direction: column; height: 100%; }
        .managed-event-card:hover { box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.1); border-left-color: #0056b3; transform: translateY(-3px); }
        .managed-event-card .card-img-top-container { height: 180px; overflow: hidden; border-top-left-radius: calc(.35rem - 1px); border-top-right-radius: calc(.35rem - 1px); background-color: #f0f0f0; display: flex; align-items: center; justify-content: center; }
        .managed-event-card .card-img-top { width: 100%; height: 100%; object-fit: cover; }
        .managed-event-card .card-img-top-container .fa-image { font-size: 3rem; color: #ccc; }
        .managed-event-card .card-body { padding: 1.25rem; display: flex; flex-direction: column; flex-grow: 1; }
        .managed-event-card h5.card-title { font-weight: 600; color: #333; font-size: 1.1rem; margin-bottom: 0.3rem; line-height: 1.3; min-height: 2.6em; } /* min-height to keep cards aligned */
        .managed-event-card .event-date-loc { font-size: 0.85rem; color: #666; margin-bottom: 0.5rem; }
        .managed-event-card .event-status-stats { font-size: 0.85rem; color: #555; margin-bottom: 0.75rem; }
        .managed-event-card .event-status-stats .badge { font-size: 0.8rem; margin-right: 0.5rem; vertical-align: middle; }
        .managed-event-card .card-text-summary { font-size: 0.9rem; color: #555; margin-bottom: 1rem; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; flex-grow: 1; }
        .managed-event-card .management-actions { margin-top: auto; padding-top: 1rem; border-top: 1px solid #eee; }
        .managed-event-card .management-actions .btn-sm { font-size: 0.75rem; padding: 0.3rem 0.6rem; margin-right: 0.3rem; margin-top: 0.5rem; line-height: 1.5; }
        .managed-event-card .management-actions .btn-sm i { margin-right: 3px;}
        .managed-event-card .management-actions .btn-outline-primary { color: #007bff; border-color: #007bff;}
        .managed-event-card .management-actions .btn-outline-primary:hover { background-color: #007bff; color: #fff;}
        .managed-event-card .management-actions .btn-outline-success { color: #28a745; border-color: #28a745;}
        .managed-event-card .management-actions .btn-outline-success:hover { background-color: #28a745; color: #fff;}
        .managed-event-card .management-actions .btn-outline-info { color: #17a2b8; border-color: #17a2b8;}
        .managed-event-card .management-actions .btn-outline-info:hover { background-color: #17a2b8; color: #fff;}
        .managed-event-card .management-actions .btn-outline-warning { color: #ffc107; border-color: #ffc107;}
        .managed-event-card .management-actions .btn-outline-warning:hover { background-color: #ffc107; color: #212529;}
        /* Style untuk tombol hapus */
        .managed-event-card .management-actions .btn-outline-danger { color: #dc3545; border-color: #dc3545;}
        .managed-event-card .management-actions .btn-outline-danger:hover { background-color: #dc3545; color: #fff;}
        
        .empty-state { text-align: center; padding: 3rem 1rem; background-color: #fff; border-radius: 0.5rem; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.05); color: #777; border: 1px dashed #ced4da; margin-top: 1rem; }
        .empty-state i { font-size: 4rem; margin-bottom: 1.5rem; color: #ced4da; }
        .empty-state p { font-size: 1.1rem; margin-bottom: 1.5rem; }
        .empty-state .btn-primary { background-color: #d62828; border-color: #d62828; }

        .pagination .page-item.active .page-link { background-color: #d62828; border-color: #d62828; }
        .pagination .page-link { color: #d62828; }
        .pagination .page-link:hover { color: #b02020; }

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
        .page-header-panitia-event, .managed-event-card, .empty-state { animation: fadeIn 0.5s ease-out forwards; }
        .event-list-panitia .row > .col-md-6:nth-child(1) .managed-event-card { animation-delay: 0.1s; }
        .event-list-panitia .row > .col-md-6:nth-child(2) .managed-event-card { animation-delay: 0.2s; }
        .event-list-panitia .row > .col-md-6:nth-child(3) .managed-event-card { animation-delay: 0.3s; }


        @media (max-width: 768px) {
            .page-header-panitia-event { text-align: center; }
            .page-header-panitia-event .btn-buat-event { display: block; margin-top: 1rem; }
            .managed-event-card .management-actions .btn-sm { display: inline-block; width: auto; margin-bottom: 0.5rem; }
            .footer { text-align: center; }
            .footer .row > div { margin-bottom: 2rem; }
            .footer .fab { margin: 0 0.75rem; }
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
        <div class="page-header-panitia-event">
            <div class="container d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1><i class="fas fa-calendar-check mr-2"></i>Event Saya</h1>
                    <p class="mb-0">Kelola semua event yang telah Anda buat.</p>
                </div>
                <a href="buat-event.php" class="btn btn-buat-event btn-lg mt-3 mt-md-0"><i class="fas fa-plus-circle mr-2"></i>Buat Event Baru</a>
            </div>
        </div>

        <div class="container mb-5">
            <section class="event-list-panitia mt-4"> 
                <div class="row" id="eventListContainer"> 
                    <?php if (!empty($events)): ?>
                        <?php foreach ($events as $event): ?>
                            <div class="col-md-6 col-lg-4" data-event-id="<?php echo $event['event_id']; ?>"> 
                                <div class="managed-event-card">
                                    <div class="card-img-top-container">
                                        <?php 
                                        // Periksa apakah banner_path ada dan file-nya ada
                                        $banner_src = !empty($event['banner_path']) && file_exists($event['banner_path']) ? htmlspecialchars($event['banner_path']) : '';
                                        ?>
                                        <?php if (!empty($banner_src)): ?>
                                            <img src="<?php echo $banner_src; ?>" class="card-img-top" alt="Banner <?php echo htmlspecialchars($event['nama_event']); ?>">
                                        <?php else: ?>
                                            <i class="fas fa-image"></i> 
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title"><?php echo htmlspecialchars($event['nama_event']); ?></h5>
                                        <div class="event-date-loc">
                                            <i class="fas fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($event['tanggal_mulai_event'])); ?>
                                            <?php if(isset($event['lokasi_event']) && !empty($event['lokasi_event'])): ?>
                                                | <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['lokasi_event']); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="event-status-stats">
                                            <?php
                                            $status_badge_class = 'badge-secondary';
                                            $status_text = ucfirst(str_replace('_', ' ', htmlspecialchars($event['status_event']))); // Menangani underscore untuk tampilan
                                            switch ($event['status_event']) {
                                                case 'dipublikasikan': $status_badge_class = 'badge-success'; break;
                                                case 'draft': $status_badge_class = 'badge-light border text-muted'; break;
                                                case 'berlangsung': $status_badge_class = 'badge-primary'; break;
                                                case 'selesai': $status_badge_class = 'badge-info'; break;
                                                case 'dibatalkan': $status_badge_class = 'badge-danger'; break;
                                            }
                                            ?>
                                            Status: <span class="badge <?php echo $status_badge_class; ?>"><?php echo $status_text; ?></span>
                                        </div>
                                        <p class="card-text-summary"><?php echo htmlspecialchars(substr($event['deskripsi_event'], 0, 100)) . (strlen($event['deskripsi_event']) > 100 ? '...' : ''); ?></p>
                                    </div>
                                    <div class="management-actions p-3 text-center">
                                        <a href="edit-event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Event"><i class="fas fa-edit"></i> Edit</a>
                                        <a href="lihat-peserta.php?event_id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-info" title="Lihat Peserta"><i class="fas fa-users"></i> Peserta</a>
                                        <a href="kelola-sertifikat.php?event_id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-success" title="Kelola Sertifikat"><i class="fas fa-certificate"></i> Sertifikat</a>
                                        <a href="#" onclick="confirmDeleteEvent(<?php echo $event['event_id']; ?>, this); return false;" class="btn btn-sm btn-outline-danger" title="Hapus Event"><i class="fas fa-trash-alt"></i> Hapus</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="empty-state">
                                <i class="fas fa-calendar-plus"></i>
                                <p>Anda belum membuat event apapun.</p>
                                <a href="buat-event.php" class="btn btn-primary"><i class="fas fa-plus-circle mr-1"></i> Buat Event Pertama Anda</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if (!empty($events) && count($events) > 10): // Contoh kondisi untuk menampilkan paginasi ?>
                <nav aria-label="Page navigation" class="mt-4 d-flex justify-content-center">
                    <ul class="pagination">
                        <li class="page-item disabled"><a class="page-link" href="#" tabindex="-1">Sebelumnya</a></li>
                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">Berikutnya</a></li>
                    </ul>
                </nav>
                <?php endif; ?>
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

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
    function confirmDeleteEvent(eventId, buttonElement) {
        if (confirm("Apakah Anda yakin ingin menghapus event ini? Aksi ini akan menghapus data event secara permanen dan tidak dapat dibatalkan.")) {
            const eventCardColumn = buttonElement.closest('.col-md-6.col-lg-4'); // Target kolom pembungkus kartu

            if (eventCardColumn) {
                eventCardColumn.style.opacity = '0.5'; // Efek visual sementara
            }

            const formData = new FormData();
            formData.append('event_id', eventId);

            fetch('php/proses_hapus_event.php', { // Pastikan path ini benar
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    // Coba parse error jika response bukan JSON sukses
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
                    if (eventCardColumn) {
                        eventCardColumn.style.transition = 'opacity 0.4s ease-out, transform 0.4s ease-out';
                        eventCardColumn.style.opacity = '0';
                        eventCardColumn.style.transform = 'scale(0.95)';
                        setTimeout(() => {
                            eventCardColumn.remove();
                            checkIfEventsEmpty();
                        }, 400); // Durasi transisi
                    }
                    // Bisa tambahkan notifikasi sukses yang lebih baik dari alert
                    // contoh: showToast(data.message, 'success');
                } else {
                    alert('Gagal menghapus event: ' + (data.message || 'Pesan error tidak tersedia.'));
                    if (eventCardColumn) {
                        eventCardColumn.style.opacity = '1'; // Kembalikan opacity jika gagal
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan: ' + error.message);
                if (eventCardColumn) {
                    eventCardColumn.style.opacity = '1'; // Kembalikan opacity jika error
                }
            });
        }
    }

    function checkIfEventsEmpty() {
        const eventListContainer = document.getElementById('eventListContainer'); // Gunakan ID yang ditambahkan
        if (eventListContainer) {
            const remainingEventCards = eventListContainer.querySelectorAll('.col-md-6.col-lg-4');
            if (remainingEventCards.length === 0) {
                const emptyStateHTML = `
                    <div class="col-12">
                        <div class="empty-state" style="animation: fadeIn 0.5s ease-out forwards;">
                            <i class="fas fa-calendar-plus"></i>
                            <p>Anda belum membuat event apapun lagi.</p>
                            <a href="buat-event.php" class="btn btn-primary"><i class="fas fa-plus-circle mr-1"></i> Buat Event Baru</a>
                        </div>
                    </div>`;
                eventListContainer.innerHTML = emptyStateHTML;
            }
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Tidak perlu memanggil checkIfEventsEmpty() di sini karena PHP sudah menangani kondisi awal (kosong atau tidak)
        // Fungsi ini akan dipanggil hanya setelah event dihapus melalui JavaScript.
    });
    </script>
</body>
</html>