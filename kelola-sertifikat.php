<?php
session_start();
require_once 'php/config.php'; // Menggunakan config.php dari folder php

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || $_SESSION["user_role"] !== 'panitia') {
    $_SESSION['login_error'] = "Silakan login sebagai panitia.";
    header("location: login.php");
    exit;
}

$panitia_id_session = $_SESSION["user_id"];
$user_nama_session = htmlspecialchars($_SESSION["user_nama"]);

$event_id = null;
$event_nama = "Event Tidak Diketahui";
$participants_certs = [];
$page_error_message = "";

$page_feedback_message = $_SESSION['page_message'] ?? '';
$page_feedback_type = $_SESSION['page_message_type'] ?? '';
unset($_SESSION['page_message']);
unset($_SESSION['page_message_type']);

// Path absolut ke root web Anda (sekarang menggunakan ROOT_PATH dari config.php)
// ROOT_PATH sudah didefinisikan sebagai 'UAS/'
$web_root_dir = ROOT_PATH;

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

                $sql_participants_certs = "SELECT
                                            p.peserta_id, p.nama_lengkap, p.email,
                                            s.sertifikat_id, s.file_path, s.status_unduh AS status_sertifikat_peserta, s.nama_sertifikat
                                         FROM pendaftaran_event pe
                                         JOIN peserta p ON pe.peserta_id = p.peserta_id
                                         LEFT JOIN sertifikat_digital s ON pe.event_id = s.event_id AND pe.peserta_id = s.peserta_id
                                         WHERE pe.event_id = ?
                                           AND pe.status_pendaftaran IN ('terkonfirmasi', 'hadir')
                                         ORDER BY p.nama_lengkap ASC";
                if ($stmt_pc = $mysqli->prepare($sql_participants_certs)) {
                    $stmt_pc->bind_param("i", $event_id);
                    if ($stmt_pc->execute()) {
                        $result_pc = $stmt_pc->get_result();
                        while ($row = $result_pc->fetch_assoc()) {
                            $participants_certs[] = $row;
                        }
                    } else {
                        $page_error_message = "Gagal mengambil daftar peserta dan sertifikat: " . $stmt_pc->error;
                    }
                    $stmt_pc->close();
                } else {
                    $page_error_message = "Gagal menyiapkan query peserta dan sertifikat: " . $mysqli->error;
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
$mysqli->close();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Sertifikat: <?php echo $event_nama; ?> - Go-On</title>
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

        .page-header-custom { background: linear-gradient(135deg, #28a745, #20c997); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; }
        .page-header-custom h1 { font-weight: 700; font-size: 2rem; }
        .page-header-custom .event-name-highlight { font-weight: 400; font-size: 1.5rem; display: block; opacity: 0.9; }

        .certificate-management-container { background-color: #ffffff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
        .participant-certificate-list th { font-weight: 600; font-size: 0.85rem; background-color: #f8f9fa; white-space:nowrap; }
        .participant-certificate-list td { font-size: 0.85rem; vertical-align: middle; }
        .participant-certificate-list .badge { font-size: 0.75rem; padding: 0.4em 0.6em; }
        .participant-certificate-list .action-buttons .btn-sm { margin-right: 0.2rem; margin-bottom: 0.2rem; padding: 0.25rem 0.5rem; font-size:0.75rem; }
        .participant-certificate-list .custom-file-input-sm ~ .custom-file-label { height: calc(1.5em + .5rem + 2px); padding: .25rem .5rem; font-size: .75rem; line-height: 1.5; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;}
        .participant-certificate-list .custom-file-input-sm ~ .custom-file-label::after { content: "Pilih"; height: calc(1.5em + .5rem); padding: .25rem .5rem; font-size: .75rem; line-height: 1.5; }
        .upload-form-group { margin-bottom:0; }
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
        .page-header-custom, .certificate-management-container { animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header-custom h1 { font-size: 1.8rem; }
            .page-header-custom .event-name-highlight { font-size: 1.3rem; }
            .certificate-management-container { padding: 1.5rem; }
            .participant-certificate-list .action-buttons .btn-sm { display: inline-block; margin-bottom: 0.5rem; }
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
                    <li class="nav-item">
                        <a class="nav-link" href="event-dikelola.php">Event Saya</a>
                    </li>
                    <li class="nav-item active">
                        <a class="nav-link" href="kelola-sertifikat.php">Sertifikat Event <span class="sr-only">(current)</span></a>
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
                <h1><i class="fas fa-award mr-2"></i>Kelola Sertifikat Event</h1>
                <span class="event-name-highlight">Event: <?php echo $event_nama; ?></span>
            </div>
        </div>

        <div class="container mb-5">
            <div class="certificate-management-container">
                <?php if (!empty($page_feedback_message)): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($page_feedback_type); ?> alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($page_feedback_message); ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($page_error_message)): ?>
                    <div class="alert alert-danger"><?php echo $page_error_message; ?></div>
                    <a href="event-dikelola.php" class="btn btn-secondary"><i class="fas fa-arrow-left mr-1"></i> Kembali ke Daftar Event</a>
                <?php else: ?>
                    <h4 class="mb-3" style="font-weight: 500;">Daftar Peserta & Status Sertifikat</h4>
                    <p class="small text-muted">Kelola sertifikat untuk masing-masing peserta yang telah mengikuti event ini.</p>

                    <div class="table-responsive participant-certificate-list mt-4">
                        <table class="table table-hover table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Nama Peserta</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Status Sertifikat</th>
                                    <th scope="col" class="text-center" style="min-width: 320px;">Aksi Sertifikat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($participants_certs)): ?>
                                    <?php $nomor = 1; ?>
                                    <?php foreach ($participants_certs as $pc): ?>
                                        <tr>
                                            <th scope="row"><?php echo $nomor++; ?></th>
                                            <td><?php echo htmlspecialchars($pc['nama_lengkap']); ?></td>
                                            <td><?php echo htmlspecialchars($pc['email']); ?></td>
                                            <td>
                                                <?php
                                                $status_sertifikat_text = "Belum Ada";
                                                $status_sertifikat_badge = "badge-light border";
                                                if ($pc['sertifikat_id']) {
                                                    if ($pc['status_sertifikat_peserta'] == 'siap_diunduh') {
                                                        $status_sertifikat_text = "Siap Diunduh";
                                                        $status_sertifikat_badge = "badge-success";
                                                    } else if ($pc['status_sertifikat_peserta'] == 'sudah_diunduh_panitia_saja') { // Ini status dari DB Anda
                                                        $status_sertifikat_text = "Draft/Terunggah (Panitia)";
                                                        $status_sertifikat_badge = "badge-info";
                                                    } else { // Jika ada status lain
                                                        $status_sertifikat_text = ucfirst(str_replace('_', ' ', $pc['status_sertifikat_peserta']));
                                                        $status_sertifikat_badge = "badge-secondary";
                                                    }
                                                }
                                                ?>
                                                <span class="badge <?php echo $status_sertifikat_badge; ?>"><?php echo $status_sertifikat_text; ?></span>
                                            </td>
                                            <td class="text-center action-buttons">
                                                <?php if (!$pc['sertifikat_id']): ?>
                                                    <form action="php/proses_upload_sertifikat_individu.php" method="POST" enctype="multipart/form-data" class="d-inline-block upload-form-group align-middle">
                                                        <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                                                        <input type="hidden" name="peserta_id" value="<?php echo $pc['peserta_id']; ?>">
                                                        <div class="custom-file custom-file-input-sm d-inline-block" style="max-width: 160px; vertical-align: middle;">
                                                            <input type="file" class="custom-file-input custom-file-input-sm" id="certFile_<?php echo $event_id; ?>_<?php echo $pc['peserta_id']; ?>" name="sertifikat_file" lang="id" required>
                                                            <label class="custom-file-label text-left" for="certFile_<?php echo $event_id; ?>_<?php echo $pc['peserta_id']; ?>">Pilih PDF...</label>
                                                        </div>
                                                        <button type="submit" class="btn btn-sm btn-primary ml-1" title="Upload & Siapkan Sertifikat"><i class="fas fa-upload"></i> Upload</button>
                                                    </form>
                                                <?php else: ?>
                                                    <?php
                                                    // Path untuk file_exists harus absolut dari ROOT_PATH (UAS/)
                                                    $full_file_path_on_server = ROOT_PATH . trim($pc['file_path']);
                                                    ?>
                                                    <?php if ($pc['file_path'] && file_exists($full_file_path_on_server)): ?>
                                                    <a href="<?php echo htmlspecialchars(trim($pc['file_path'])); ?>" class="btn btn-sm btn-outline-secondary" title="Lihat Sertifikat (<?php echo htmlspecialchars($pc['nama_sertifikat']); ?>)" target="_blank"><i class="fas fa-eye"></i></a>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-outline-warning disabled" title="File Sertifikat Tidak Ditemukan"><i class="fas fa-exclamation-triangle"></i> File Hilang</button>
                                                    <?php endif; ?>

                                                    <?php if ($pc['status_sertifikat_peserta'] != 'siap_diunduh'): ?>
                                                        <a href="php/proses_update_status_sertifikat.php?sertifikat_id=<?php echo $pc['sertifikat_id']; ?>&event_id=<?php echo $event_id; ?>&status=siap_diunduh" class="btn btn-sm btn-success" title="Tandai Siap Diunduh"><i class="fas fa-check-circle"></i> Siap Unduh</a>
                                                    <?php else: ?>
                                                         <button class="btn btn-sm btn-outline-success disabled" title="Sudah Siap Diunduh"><i class="fas fa-check-double"></i> Siap</button>
                                                    <?php endif; ?>
                                                    <a href="php/proses_hapus_sertifikat.php?sertifikat_id=<?php echo $pc['sertifikat_id']; ?>&event_id=<?php echo $event_id; ?>" class="btn btn-sm btn-outline-danger" title="Hapus Sertifikat" onclick="return confirm('Anda yakin ingin menghapus sertifikat untuk <?php echo htmlspecialchars(addslashes($pc['nama_lengkap'])); ?>? Aksi ini tidak dapat dibatalkan.');"><i class="fas fa-trash-alt"></i></a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center">Belum ada peserta yang terdaftar (atau memenuhi syarat) untuk mendapatkan sertifikat di event ini.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php /* Bagian ini dihapus karena tidak berfungsi dan diminta oleh dosen
                    <?php if (!empty($participants_certs)): ?>
                    <div class="mt-4 text-right">
                        <button class="btn btn-info disabled"><i class="fas fa-bell mr-1"></i> Notifikasi Peserta (Semua Sertifikat Siap)</button>
                    </div>
                    <?php endif; ?>
                    */ ?>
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
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const fileInputs = document.querySelectorAll('.custom-file-input');
            Array.from(fileInputs).forEach(function(input) {
                input.addEventListener('change', function(e){
                    if (e.target.files.length > 0) {
                        let fileName = e.target.files[0].name;
                        let nextSibling = e.target.nextElementSibling;
                        if (nextSibling && nextSibling.classList.contains('custom-file-label')) {
                            nextSibling.innerText = fileName;
                        }
                    } else {
                        let nextSibling = e.target.nextElementSibling;
                        if (nextSibling && nextSibling.classList.contains('custom-file-label')) {
                           nextSibling.innerText = 'Pilih PDF...'; // Reset text if no file selected
                        }
                    }
                });
            });
        });
    </script>
</body>
</html>