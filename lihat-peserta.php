<?php
session_start();
require_once 'php/config.php'; // Pastikan path ke config.php benar

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $_SESSION['login_error'] = "Silakan login sebagai panitia.";
    header("location: login.php");
    exit;
}

$panitia_id_session = $_SESSION["user_id"];
$user_nama_session = htmlspecialchars($_SESSION["user_nama"]);

$event_id = null;
$event_nama = "Event Tidak Diketahui";
$participants = [];
$page_error_message = "";

if (isset($_GET['event_id']) && !empty(trim($_GET['event_id'])) && is_numeric($_GET['event_id'])) {
    $event_id = (int) trim($_GET['event_id']);

    // 1. Verifikasi kepemilikan event dan dapatkan nama event
    $sql_event_check = "SELECT nama_event FROM event WHERE event_id = ? AND panitia_id = ?";
    if ($stmt_event_check = $mysqli->prepare($sql_event_check)) {
        $stmt_event_check->bind_param("ii", $event_id, $panitia_id_session);
        if ($stmt_event_check->execute()) {
            $result_event_check = $stmt_event_check->get_result();
            if ($result_event_check->num_rows == 1) {
                $event_row = $result_event_check->fetch_assoc();
                $event_nama = htmlspecialchars($event_row['nama_event']);

                // 2. Ambil daftar peserta untuk event ini DENGAN STATUS TERKONFIRMASI
                // JOIN ke tabel 'peserta' (yang merupakan tabel login/pengguna utama)
                $sql_participants = "SELECT u.nama_lengkap, u.email, u.no_telepon, pe.tanggal_pendaftaran
                                     FROM pendaftaran_event pe
                                     JOIN peserta u ON pe.peserta_id = u.peserta_id -- Menggunakan tabel 'peserta'
                                     WHERE pe.event_id = ? AND pe.status_pendaftaran = 'terkonfirmasi'
                                     ORDER BY pe.tanggal_pendaftaran ASC";
                if ($stmt_participants = $mysqli->prepare($sql_participants)) {
                    $stmt_participants->bind_param("i", $event_id);
                    if ($stmt_participants->execute()) {
                        $result_participants = $stmt_participants->get_result();
                        while ($row = $result_participants->fetch_assoc()) {
                            $participants[] = $row;
                        }
                    } else {
                        $page_error_message = "Gagal mengambil daftar peserta: " . $stmt_participants->error;
                    }
                    $stmt_participants->close();
                } else {
                    $page_error_message = "Gagal menyiapkan query daftar peserta: " . $mysqli->error;
                }
            } else {
                $page_error_message = "Event tidak ditemukan atau Anda tidak memiliki hak akses untuk event ini.";
            }
        } else {
            $page_error_message = "Gagal mengeksekusi query verifikasi event: " . $stmt_event_check->error;
        }
        $stmt_event_check->close();
    } else {
        $page_error_message = "Gagal menyiapkan query verifikasi event: " . $mysqli->error;
    }
} else {
    $page_error_message = "ID Event tidak valid atau tidak disertakan.";
}
$mysqli->close(); // Tutup koneksi setelah semua query selesai
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Peserta: <?php echo $event_nama; ?> - Go-On</title>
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

        .page-header-custom { background: linear-gradient(135deg, #17a2b8, #138496); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; }
        .page-header-custom h1 { font-weight: 700; font-size: 2rem; }
        .page-header-custom .event-name-highlight { font-weight: 400; font-size: 1.5rem; display: block; opacity: 0.9; }

        .participant-list-container { background-color: #ffffff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
        .participant-list-container .table-responsive { margin-top: 1.5rem; }
        .participant-list-container th { font-weight: 600; font-size: 0.9rem; background-color: #f8f9fa; white-space: nowrap;}
        .participant-list-container td { font-size: 0.9rem; vertical-align: middle; }
        .participant-list-container .badge { font-size: 0.8rem; padding: 0.4em 0.6em; }
        .participant-list-container .btn-export { background-color: #28a745; border-color: #28a745; color: white; font-weight: 500; }
        .participant-list-container .btn-export:hover { background-color: #1e7e34; border-color: #1e7e34; }
        .participant-list-container .form-control-sm { font-size: 0.9rem; }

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
        .page-header-custom, .participant-list-container { animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header-custom h1 { font-size: 1.8rem; }
            .page-header-custom .event-name-highlight { font-size: 1.3rem; }
            .participant-list-container { padding: 1.5rem; }
            .participant-list-container .row > div { margin-bottom: 10px; }
            .participant-list-container .text-md-right { text-align: left !important; }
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
        <div class="page-header-custom">
            <div class="container">
                <h1><i class="fas fa-users mr-2"></i>Daftar Peserta</h1>
                <span class="event-name-highlight">Event: <?php echo $event_nama; ?></span>
            </div>
        </div>

        <div class="container mb-5">
            <div class="participant-list-container">
                <?php if (!empty($page_error_message)): ?>
                    <div class="alert alert-danger"><?php echo $page_error_message; ?></div>
                <?php else: ?>
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-4">
                            <h5>Total Peserta Terkonfirmasi: <span class="badge badge-primary"><?php echo count($participants); ?></span></h5>
                        </div>
                        <div class="col-md-5">
                            <input type="text" class="form-control form-control-sm" id="searchParticipant" placeholder="Cari peserta (nama, email)...">
                        </div>
                        <div class="col-md-3 text-md-right mt-2 mt-md-0">
                            <a href="php/proses_export_peserta.php?event_id=<?php echo $event_id; ?>" class="btn btn-sm btn-export"><i class="fas fa-file-excel mr-1"></i> Export ke Excel</a>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Nama Lengkap</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">No. Telepon</th>
                                    <th scope="col">Tgl. Daftar</th>
                                </tr>
                            </thead>
                            <tbody id="participantTableBody">
                                <?php if (!empty($participants)): ?>
                                    <?php $nomor = 1; ?>
                                    <?php foreach ($participants as $participant): ?>
                                        <tr>
                                            <th scope="row"><?php echo $nomor++; ?></th>
                                            <td><?php echo htmlspecialchars($participant['nama_lengkap']); ?></td>
                                            <td><?php echo htmlspecialchars($participant['email']); ?></td>
                                            <td><?php echo htmlspecialchars($participant['no_telepon'] ?: '-'); ?></td>
                                            <td><?php echo date('d M Y, H:i', strtotime($participant['tanggal_pendaftaran'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center">Belum ada peserta terkonfirmasi untuk event ini.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if (!empty($participants)): ?>
                    <nav aria-label="Page navigation participant" class="mt-4 d-flex justify-content-center">
                        <ul class="pagination pagination-sm">
                            <li class="page-item disabled"><a class="page-link" href="#" tabindex="-1">Sebelumnya</a></li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">2</a></li>
                            <li class="page-item"><a class="page-link" href="#">Berikutnya</a></li>
                        </ul>
                    </nav>
                    <?php endif; ?>
                <?php endif; ?>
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
            © 2025 Copyright:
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
    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        // Catatan: Fungsi confirmDeleteEventDashboard, checkIfActiveEventsEmptyDashboard,
        // checkIfPendingRegistrationsEmpty, dan fungsionalitas Konfirmasi/Tolak Pendaftaran Baru
        // ini tampaknya disalin dari dashboard-panitia.php.
        // Jika fungsi-fungsi ini hanya diperlukan di dashboard-panitia.php,
        // maka sangat disarankan untuk dihapus dari lihat-peserta.php untuk menghindari kode duplikat,
        // mengurangi ukuran file, dan mencegah potensi konflik JavaScript yang tidak perlu.
        // Saya tidak menghapusnya di sini secara langsung karena ini adalah 'final' dari file yang Anda kirim,
        // tetapi pertimbangkan untuk membersihkannya jika tidak digunakan.
    </script>
</body>
</html>