<?php
session_start();
require_once 'php/config.php'; // Pastikan path ke config.php benar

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

$user_id_session = $_SESSION["user_id"];
$user_nama_session = htmlspecialchars($_SESSION["user_nama"]);

// Ambil daftar event yang dipublikasikan
$events = [];
$sql = "SELECT e.event_id, e.nama_event, e.deskripsi_event, e.tanggal_mulai_event, e.tanggal_selesai_event, e.lokasi_event, e.banner_path, p.nama_panitia
        FROM event e
        JOIN panitia p ON e.panitia_id = p.panitia_id
        WHERE e.status_event = 'dipublikasikan'
        ORDER BY e.tanggal_mulai_event ASC";

if ($result = $mysqli->query($sql)) {
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // Ambil status pendaftaran peserta untuk event ini (jika ada)
            $sql_check_reg_status = "SELECT status_pendaftaran FROM pendaftaran_event WHERE event_id = ? AND peserta_id = ?";
            if ($stmt_check_reg_status = $mysqli->prepare($sql_check_reg_status)) {
                $stmt_check_reg_status->bind_param("ii", $row['event_id'], $user_id_session);
                $stmt_check_reg_status->execute();
                $result_check_reg_status = $stmt_check_reg_status->get_result();
                if ($result_check_reg_status->num_rows > 0) {
                    $reg_status = $result_check_reg_status->fetch_assoc()['status_pendaftaran'];
                    $row['pendaftaran_status'] = $reg_status;
                } else {
                    $row['pendaftaran_status'] = null; // Belum terdaftar
                }
                $stmt_check_reg_status->close();
            } else {
                $row['pendaftaran_status'] = 'error_check_status'; // Untuk debugging jika gagal query
            }
            $events[] = $row;
        }
    }
    $result->free();
} else {
    // echo "Error: " . $mysqli->error; // Untuk debugging
}
// $mysqli->close(); // Tutup koneksi di akhir skrip jika tidak ada query lain
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cari Event - Go-On</title>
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

        .page-header { background: linear-gradient(135deg, #6f42c1, #d62828); color: #fff; padding: 3rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header h1 { font-weight: 700; font-size: 2.5rem; margin-bottom: 0.5rem; }
        .page-header p { font-size: 1.1rem; opacity: 0.9; }

        .event-card { background-color: #fff; border: 1px solid #e0e0e0; border-radius: 0.5rem; box-shadow: 0 0.125rem 0.35rem rgba(0,0,0,0.06); margin-bottom: 1.5rem; display: flex; flex-direction: column; height: 100%; }
        .event-card:hover { transform: translateY(-5px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1); }
        .event-card .card-img-top-container { height: 200px; overflow: hidden; border-top-left-radius: 0.5rem; border-top-right-radius: 0.5rem; background-color: #f0f0f0; display:flex; align-items:center; justify-content:center;}
        .event-card .card-img-top { width: 100%; height: 100%; object-fit: cover; }
        .event-card .card-img-top-container .fa-image { font-size: 4rem; color: #ccc; }
        .event-card .card-body { padding: 1.25rem; display: flex; flex-direction: column; flex-grow: 1; }
        .event-card .card-title { font-weight: 600; color: #333; font-size: 1.15rem; margin-bottom: 0.5rem; line-height:1.3; min-height:2.6em; }
        .event-card .card-title a { color: inherit; text-decoration: none; }
        .event-card .card-title a:hover { color: #d62828; }
        .event-card .event-meta { font-size: 0.85rem; color: #666; margin-bottom: 0.75rem; }
        .event-card .event-meta i { margin-right: 0.3rem; }
        .event-card .card-text { font-size: 0.9rem; color: #555; flex-grow: 1; margin-bottom: 1rem; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; }
        .event-card .card-actions { padding-top: 1rem; padding-bottom: 1rem; border-top: 1px solid #eee; margin-top:auto; }
        .event-card .btn { font-size: 0.85rem; padding: 0.4rem 0.8rem; font-weight: 500; }
        .event-card .btn-outline-primary { color: #007bff; border-color: #007bff; }
        .event-card .btn-outline-primary:hover { background-color: #007bff; color: #fff; }
        .event-card .btn-success { background-color: #28a745; border-color: #28a745; }
        .event-card .btn-success:hover { background-color: #1e7e34; border-color: #1e7e34; }
        .event-card .btn-info { background-color: #17a2b8; border-color: #17a2b8; color: #fff; }
        .event-card .btn-info:hover { background-color: #138496; border-color: #138496; }


        .pagination .page-item.active .page-link { background-color: #d62828; border-color: #d62828; }
        .pagination .page-link { color: #d62828; }
        .pagination .page-link:hover { color: #b02020; }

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
        .page-header { animation: fadeIn 0.5s ease-out forwards; }
        .event-listing .row > .col-lg-4:nth-child(1) .event-card { animation-delay: 0.1s; animation: fadeIn 0.5s ease-out forwards; }
        .event-listing .row > .col-lg-4:nth-child(2) .event-card { animation-delay: 0.2s; animation: fadeIn 0.5s ease-out forwards; }
        .event-listing .row > .col-lg-4:nth-child(3) .event-card { animation-delay: 0.3s; animation: fadeIn 0.5s ease-out forwards; }


        @media (max-width: 768px) {
            .page-header h1 { font-size: 2rem; }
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
                    <li class="nav-item active">
                        <a class="nav-link" href="cari-event.php">Cari Event <span class="sr-only">(current)</span></a>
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

    <main role="main" class="mt-5 pt-5">
        <div class="page-header">
            <div class="container">
                <h1>Temukan Event Menarik</h1>
                <p>Jelajahi berbagai seminar, workshop, dan kompetisi di kampus Anda.</p>
            </div>
        </div>

        <div class="container mb-5">
            <section class="event-listing">
                <div class="row">
                    <?php if (!empty($events)): ?>
                        <?php foreach ($events as $event): ?>
                            <div class="col-lg-4 col-md-6 event-card-item">
                                <div class="event-card">
                                    <div class="card-img-top-container">
                                        <?php if (!empty($event['banner_path']) && file_exists($event['banner_path'])): ?>
                                            <img src="<?php echo htmlspecialchars($event['banner_path']); ?>" class="card-img-top" alt="Banner <?php echo htmlspecialchars($event['nama_event']); ?>">
                                        <?php else: ?>
                                            <i class="fas fa-image"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title"><a href="detail-event.php?id=<?php echo $event['event_id']; ?>"><?php echo htmlspecialchars($event['nama_event']); ?></a></h5>
                                        <div class="event-meta">
                                            <span><i class="fas fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($event['tanggal_mulai_event'])); ?></span>
                                            <?php if (!empty($event['lokasi_event'])): ?>
                                                | <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['lokasi_event']); ?></span>
                                            <?php endif; ?>
                                            <br>
                                            <span><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($event['nama_panitia']); ?></span>
                                        </div>
                                        <p class="card-text"><?php echo htmlspecialchars(substr($event['deskripsi_event'], 0, 100)) . (strlen($event['deskripsi_event']) > 100 ? '...' : ''); ?></p>
                                    </div>
                                    <div class="card-actions text-center">
                                        <a href="detail-event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-outline-primary mr-2">Lihat Detail</a>
                                        <?php if ($event['pendaftaran_status'] == 'terkonfirmasi'): ?>
                                            <button type="button" class="btn btn-info" disabled>Sudah Terdaftar</button>
                                        <?php elseif ($event['pendaftaran_status'] == 'menunggu_konfirmasi'): ?>
                                            <button type="button" class="btn btn-warning" disabled>Menunggu Konfirmasi</button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-success register-button"
                                                    data-event-id="<?php echo $event['event_id']; ?>"
                                                    data-event-name="<?php echo htmlspecialchars($event['nama_event']); ?>">
                                                Daftar Sekarang
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="empty-state">
                                <i class="fas fa-search-minus"></i>
                                <p>Saat ini tidak ada event yang tersedia.</p>
                                <p class="small">Silakan cek kembali nanti atau hubungi administrasi kampus.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($events)): ?>
                <nav aria-label="Page navigation" class="mt-4 d-flex justify-content-center">
                    <ul class="pagination">
                        <li class="page-item disabled"><a class="page-link" href="#" tabindex="-1">Sebelumnya</a></li>
                        <li class="page-item active"><a class="page-link" href="#">1</a></li>
                        <li class="page-item"><a class="page-link" href="#">2</a></li>
                        <li class="page-item"><a class="page-link" href="#">3</a></li>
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
                            // Misalnya, ubah tombol "Daftar Sekarang" menjadi "Menunggu Konfirmasi"
                            // Anda perlu menemukan kartu event yang sesuai berdasarkan eventToRegisterId
                            $(`.register-button[data-event-id="${eventToRegisterId}"]`)
                                .removeClass('btn-success register-button')
                                .addClass('btn-warning')
                                .text('Menunggu Konfirmasi')
                                .prop('disabled', true);
                            
                            // Setelah beberapa saat, sembunyikan modal status dan refresh halaman
                            // agar status tombol terupdate dari PHP (opsional, jika ingin konsisten)
                            setTimeout(function() {
                                $('#registrationStatusModal').modal('hide');
                                // Pertimbangkan untuk tidak me-refresh jika AJAX sudah mengubah DOM
                                // Jika Anda ingin konsisten dengan status awal dari PHP, maka refresh
                                location.reload(); 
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
                        $('#registrationStatusModal').modal('show'); // Pastikan modal status ditampilkan setelah AJAX selesai
                    }
                });
            });
        });
    </script>
</body>
</html>