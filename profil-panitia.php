<?php
session_start();
require_once 'php/config.php';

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
$user_email_session = htmlspecialchars($_SESSION["user_email"]); 

$panitia_profile_data_db = null;
$fetch_error_message = '';

$sql_fetch_profil = "SELECT nama_panitia, email, no_telepon, foto_profil_path FROM panitia WHERE panitia_id = ?";
if ($stmt_fetch = $mysqli->prepare($sql_fetch_profil)) {
    $stmt_fetch->bind_param("i", $panitia_id_session);
    if ($stmt_fetch->execute()) {
        $result = $stmt_fetch->get_result();
        if ($result->num_rows == 1) {
            $panitia_profile_data_db = $result->fetch_assoc();
        } else {
            $fetch_error_message = "Data profil panitia tidak ditemukan di database.";
        }
    } else {
        $fetch_error_message = "Gagal mengambil data profil panitia dari database.";
    }
    $stmt_fetch->close();
} else {
    $fetch_error_message = "Terjadi kesalahan dalam persiapan query profil panitia.";
}

$feedback_message = $_SESSION['profile_feedback_message'] ?? '';
$feedback_type = $_SESSION['profile_feedback_type'] ?? '';
$form_input_repopulate = $_SESSION['profile_form_input'] ?? [];

unset($_SESSION['profile_feedback_message']);
unset($_SESSION['profile_feedback_type']);
unset($_SESSION['profile_form_input']);

$nama_display = !empty($form_input_repopulate['panitiaFullName']) ? htmlspecialchars($form_input_repopulate['panitiaFullName']) : ($panitia_profile_data_db ? htmlspecialchars($panitia_profile_data_db['nama_panitia']) : $user_nama_session);
$email_display = $panitia_profile_data_db ? htmlspecialchars($panitia_profile_data_db['email']) : $user_email_session;
$phone_display = !empty($form_input_repopulate['panitiaPhoneNumber']) ? htmlspecialchars($form_input_repopulate['panitiaPhoneNumber']) : ($panitia_profile_data_db ? htmlspecialchars($panitia_profile_data_db['no_telepon']) : '');
$foto_profil_display = $panitia_profile_data_db['foto_profil_path'] ?? null;

if (!empty($fetch_error_message) && empty($feedback_message)) {
    $feedback_message = $fetch_error_message;
    $feedback_type = 'danger';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Panitia - Go-On</title>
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

        .page-header-profile { background: linear-gradient(135deg, #6f42c1, #9a67ea); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header-profile h1 { font-weight: 700; font-size: 2.2rem; }

        .profile-container { background-color: #ffffff; padding: 2.5rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); margin-top: 1rem; }
        .profile-container h2.main-title { font-weight: 600; color: #333; margin-bottom: 2rem; text-align: center; position: relative; padding-bottom: 0.5rem; }
        .profile-container h2.main-title::after { content: ''; position: absolute; bottom: 0; left: 50%; transform: translateX(-50%); width: 60px; height: 3px; background-color: #d62828; border-radius: 2px; }
        .profile-container h5.section-subtitle { font-weight: 500; color: #333; margin-top: 1.5rem; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid #eee; font-size: 1.1rem; }
        .profile-container .form-group label { font-weight: 500; color: #555; font-size: 0.9rem; }
        .profile-container .form-control { border-radius: 0.25rem; border: 1px solid #ced4da; padding: 0.6rem 0.75rem; font-size: 0.95rem; }
        .profile-container .form-control:focus { border-color: #d62828; box-shadow: 0 0 0 0.2rem rgba(214, 40, 40, 0.25); }
        .profile-section-divider { margin-top: 2.5rem; margin-bottom: 2rem; border-top: 1px solid #eee; }
        .profile-picture-section { text-align: center; margin-bottom: 2rem; }
        .profile-picture-placeholder { width: 150px; height: 150px; background-color: #e9ecef; border-radius: 50%; margin: 0 auto 1rem auto; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 3px solid #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .profile-picture-placeholder img { width: 100%; height: 100%; object-fit: cover; }
        .profile-picture-placeholder .fa-user-shield { font-size: 5rem; color: #adb5bd; }
        .custom-file-label::after { content: "Pilih File"; }
        .profile-container .btn-primary { background-color: #d62828; border-color: #d62828; padding: 0.6rem 1.5rem; font-size: 0.95rem; font-weight: 500; border-radius: 0.25rem; }
        .profile-container .btn-primary:hover { background-color: #b02020; border-color: #a01d1d; transform: translateY(-2px); }
        .form-text.text-muted { font-size: 0.8rem; }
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
        .page-header-profile, .profile-container { animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header-profile h1 { font-size: 1.8rem; }
            .profile-container { padding: 1.5rem; margin-top: 1rem; }
            .profile-picture-placeholder { width: 120px; height: 120px; }
            .profile-picture-placeholder .fa-user-shield { font-size: 4rem; }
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
                    
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarUserDropdownPanitia" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas fa-user-shield mr-1"></i>
                            <span><?php echo $user_nama_session; ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarUserDropdownPanitia">
                            <a class="dropdown-item active" href="profil-panitia.php">Profil Panitia</a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="php/proses_logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header-profile">
            <div class="container">
                <h1><i class="fas fa-id-badge mr-2"></i>Profil Panitia</h1>
            </div>
        </div>

        <div class="container mb-5">
            <div class="profile-container">
                <h2 class="main-title">Edit Informasi Profil Panitia/Organisasi</h2>

                <?php if (!empty($feedback_message)): ?>
                    <div class="alert alert-<?php echo htmlspecialchars($feedback_type); ?> alert-dismissible fade show" role="alert">
                        <?php echo $feedback_message; ?>
                        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                <?php endif; ?>
                
                <div class="profile-picture-section">
                    <div class="profile-picture-placeholder">
                        <?php if (!empty($foto_profil_display) && file_exists(trim($foto_profil_display))): ?>
                            <img src="<?php echo htmlspecialchars(trim($foto_profil_display)); ?>" alt="Foto Profil Panitia">
                        <?php else: ?>
                            <i class="fas fa-user-shield"></i>
                        <?php endif; ?>
                    </div>
                     <div class="custom-file d-inline-block" style="max-width: 300px;">
                         <input type="file" class="custom-file-input" id="fotoProfilPanitia" name="fotoProfilPanitia" form="panitiaProfileForm">
                         <label class="custom-file-label" for="fotoProfilPanitia">Pilih foto/logo baru...</label>
                    </div>
                    <small class="form-text text-muted mt-1">Ukuran maks. 1MB. Format: JPG, PNG.</small>
                </div>
                
                <form id="panitiaProfileForm" action="php/proses_update_profil_panitia.php" method="POST" enctype="multipart/form-data">
                    <h5 class="section-subtitle">Informasi Panitia/Organisasi</h5>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="panitiaFullName">Nama Lengkap Panitia/Organisasi</label>
                                <input type="text" class="form-control" id="panitiaFullName" name="panitiaFullName" value="<?php echo $nama_display; ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="panitiaEmail">Email</label>
                                <input type="email" class="form-control" id="panitiaEmail" name="panitiaEmail" value="<?php echo $email_display; ?>" readonly>
                                <small class="form-text text-muted">Email digunakan untuk login dan tidak dapat diubah.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="panitiaPhoneNumber">Nomor Telepon (Narahubung Umum Panitia)</label>
                                <input type="tel" class="form-control" id="panitiaPhoneNumber" name="panitiaPhoneNumber" value="<?php echo $phone_display; ?>" placeholder="Masukkan nomor telepon">
                            </div>
                        </div>
                    </div>

                    <hr class="profile-section-divider">

                    <h5 class="section-subtitle">Ubah Password Akun Panitia</h5>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="currentPassword">Password Saat Ini</label>
                                <input type="password" class="form-control" id="currentPassword" name="currentPassword" placeholder="Masukkan password saat ini">
                                <small class="form-text text-muted">Kosongkan jika tidak ingin mengubah password.</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="newPassword">Password Baru</label>
                                <input type="password" class="form-control" id="newPassword" name="newPassword" placeholder="Masukkan password baru (minimal 6 karakter)">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="confirmNewPassword">Konfirmasi Password Baru</label>
                                <input type="password" class="form-control" id="confirmNewPassword" name="confirmNewPassword" placeholder="Konfirmasi password baru">
                            </div>
                        </div>
                    </div>

                    <div class="text-right mt-4">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i>Simpan Perubahan Profil</button>
                    </div>
                </form>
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
            const fotoProfilInput = document.getElementById('fotoProfilPanitia');
            if (fotoProfilInput) {
                fotoProfilInput.addEventListener('change', function(e){
                    if (e.target.files.length > 0) {
                        var fileName = e.target.files[0].name;
                        var nextSibling = e.target.nextElementSibling; 
                        if (nextSibling && nextSibling.classList.contains('custom-file-label')) {
                            nextSibling.innerText = fileName;
                        }
                    } else {
                         var nextSibling = e.target.nextElementSibling;
                        if (nextSibling && nextSibling.classList.contains('custom-file-label')) {
                            nextSibling.innerText = 'Pilih foto/logo baru...';
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>