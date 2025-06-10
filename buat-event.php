<?php
session_start();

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

$user_id_session = $_SESSION["user_id"];
$user_nama_session = htmlspecialchars($_SESSION["user_nama"]);

// Ambil pesan error dan data input sebelumnya dari sesi jika ada
$form_errors = $_SESSION['form_errors'] ?? [];
$form_input = $_SESSION['form_input'] ?? [
    'eventName' => '', 'eventCategory' => '', 'eventStartDate' => '', 'eventStartTime' => '',
    'eventEndDate' => '', 'eventEndTime' => '', 'eventLocation' => '', 'eventDescription' => '',
    'eventAudience' => '', 'eventSpeakers' => '', 'eventAgenda' => '', 'eventPrice' => '0',
    'eventQuota' => '', 'eventRegDeadline' => '', 'contactName' => '', 'contactEmail' => '',
    'contactPhone' => ''
];

unset($_SESSION['form_errors']);
unset($_SESSION['form_input']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Event Baru - Go-On</title>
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

        .page-header-form { background: linear-gradient(135deg, #007bff, #0056b3); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header-form h1 { font-weight: 700; font-size: 2.2rem; }

        .form-container { background-color: #ffffff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
        .form-container h4.section-subtitle { font-weight: 600; color: #333; margin-top: 1.5rem; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #eee; font-size: 1.2rem; }
        .form-container h4.section-subtitle:first-of-type { margin-top: 0; }
        .form-group label { font-weight: 500; color: #555; font-size: 0.9rem; }
        .form-control, .custom-select, .custom-file-label { border-radius: 0.25rem; border: 1px solid #ced4da; padding: 0.6rem 0.75rem; font-size: 0.95rem; height: calc(1.5em + 1.2rem + 2px); }
        .custom-file-label::after { content: "Pilih File"; background-color: #e9ecef; border-left: inherit; }
        .form-control:focus, .custom-select:focus { border-color: #d62828; box-shadow: 0 0 0 0.2rem rgba(214, 40, 40, 0.25); }
        textarea.form-control { min-height: 120px; height: auto; }
        .form-actions { margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #eee; text-align: right; }
        .form-actions .btn { font-weight: 500; padding: 0.6rem 1.5rem; }
        .form-actions .btn-primary { background-color: #28a745; border-color: #28a745; }
        .form-actions .btn-primary:hover { background-color: #1e7e34; border-color: #1e7e34; }
        .form-actions .btn-secondary { background-color: #6c757d; border-color: #6c757d; }
        .form-actions .btn-secondary:hover { background-color: #545b62; border-color: #545b62; }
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
        .page-header-form, .form-container { animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header-form h1 { font-size: 1.8rem; }
            .form-container { padding: 1.5rem; }
            .form-actions { text-align: center; }
            .form-actions .btn { display: block; width: 100%; margin-bottom: 0.5rem; }
            .form-actions .btn:last-child { margin-bottom: 0; }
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
                    <li class="nav-item active">
                        <a class="nav-link" href="buat-event.php">Buat Event Baru <span class="sr-only">(current)</span></a>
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
        <div class="page-header-form">
            <div class="container">
                <h1><i class="fas fa-calendar-plus mr-2"></i>Buat Event Baru</h1>
            </div>
        </div>

        <div class="container mb-5">
            <div class="form-container">
                <?php if (!empty($form_errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <strong>Oops! Periksa kembali input Anda:</strong>
                        <ul>
                            <?php foreach ($form_errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="createEventForm" action="php/proses_buat_event.php" method="POST" enctype="multipart/form-data">
                    <h4 class="section-subtitle">Informasi Dasar Event</h4>
                    <div class="form-row">
                        <div class="form-group col-md-8">
                            <label for="eventName">Nama Event</label>
                            <input type="text" class="form-control" id="eventName" name="eventName" placeholder="Masukkan nama event" value="<?php echo htmlspecialchars($form_input['eventName']); ?>" required>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="eventCategory">Kategori Event</label>
                            <select id="eventCategory" name="eventCategory" class="custom-select" required>
                                <option value="" <?php echo empty($form_input['eventCategory']) ? 'selected' : ''; ?> disabled>Pilih kategori...</option>
                                <option value="seminar" <?php echo ($form_input['eventCategory'] == 'seminar') ? 'selected' : ''; ?>>Seminar</option>
                                <option value="workshop" <?php echo ($form_input['eventCategory'] == 'workshop') ? 'selected' : ''; ?>>Workshop</option>
                                <option value="kompetisi" <?php echo ($form_input['eventCategory'] == 'kompetisi') ? 'selected' : ''; ?>>Kompetisi</option>
                                <option value="olahraga" <?php echo ($form_input['eventCategory'] == 'olahraga') ? 'selected' : ''; ?>>Olahraga</option>
                                <option value="seni_budaya" <?php echo ($form_input['eventCategory'] == 'seni_budaya') ? 'selected' : ''; ?>>Seni & Budaya</option>
                                <option value="lainnya" <?php echo ($form_input['eventCategory'] == 'lainnya') ? 'selected' : ''; ?>>Lainnya</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="eventBanner">Gambar Banner Event</label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="eventBanner" name="eventBanner" lang="id">
                            <label class="custom-file-label" for="eventBanner">Pilih file gambar...</label>
                        </div>
                        <small class="form-text text-muted">Format: JPG, PNG. Ukuran maks: 2MB. Rekomendasi rasio 16:9.</small>
                    </div>

                    <h4 class="section-subtitle">Waktu & Tempat</h4>
                    <div class="form-row">
                        <div class="form-group col-md-6 col-lg-3">
                            <label for="eventStartDate">Tanggal Mulai</label>
                            <input type="date" class="form-control" id="eventStartDate" name="eventStartDate" value="<?php echo htmlspecialchars($form_input['eventStartDate']); ?>" required>
                        </div>
                        <div class="form-group col-md-6 col-lg-3">
                            <label for="eventStartTime">Waktu Mulai</label>
                            <input type="time" class="form-control" id="eventStartTime" name="eventStartTime" value="<?php echo htmlspecialchars($form_input['eventStartTime']); ?>" required>
                        </div>
                        <div class="form-group col-md-6 col-lg-3">
                            <label for="eventEndDate">Tanggal Selesai</label>
                            <input type="date" class="form-control" id="eventEndDate" name="eventEndDate" value="<?php echo htmlspecialchars($form_input['eventEndDate']); ?>" required>
                        </div>
                        <div class="form-group col-md-6 col-lg-3">
                            <label for="eventEndTime">Waktu Selesai</label>
                            <input type="time" class="form-control" id="eventEndTime" name="eventEndTime" value="<?php echo htmlspecialchars($form_input['eventEndTime']); ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="eventLocation">Lokasi Event</label>
                        <input type="text" class="form-control" id="eventLocation" name="eventLocation" placeholder="Nama gedung, ruangan, atau platform online" value="<?php echo htmlspecialchars($form_input['eventLocation']); ?>" required>
                        <small class="form-text text-muted">Contoh: Aula Rektorat Lt.3 / Online via Zoom Meeting ID: 123456 Pass: GoOn</small>
                    </div>

                    <h4 class="section-subtitle">Deskripsi & Detail Tambahan</h4>
                    <div class="form-group">
                        <label for="eventDescription">Deskripsi Lengkap Event</label>
                        <textarea class="form-control" id="eventDescription" name="eventDescription" rows="6" placeholder="Jelaskan secara detail mengenai event Anda..." required><?php echo htmlspecialchars($form_input['eventDescription']); ?></textarea>
                    </div>
                     <div class="form-group">
                        <label for="eventAudience">Target Audiens</label>
                        <input type="text" class="form-control" id="eventAudience" name="eventAudience" placeholder="Contoh: Mahasiswa Teknik Informatika, Umum, Pelajar SMA/SMK" value="<?php echo htmlspecialchars($form_input['eventAudience']); ?>">
                    </div>
                    <div class="form-group">
                        <label for="eventSpeakers">Pembicara / Bintang Tamu (jika ada)</label>
                        <textarea class="form-control" id="eventSpeakers" name="eventSpeakers" rows="3" placeholder="Sebutkan nama dan gelar, pisahkan dengan baris baru jika lebih dari satu."><?php echo htmlspecialchars($form_input['eventSpeakers']); ?></textarea>
                    </div>
                     <div class="form-group">
                        <label for="eventAgenda">Agenda / Rundown (opsional)</label>
                        <textarea class="form-control" id="eventAgenda" name="eventAgenda" rows="4" placeholder="Tuliskan susunan acara jika ada."><?php echo htmlspecialchars($form_input['eventAgenda']); ?></textarea>
                    </div>

                    <h4 class="section-subtitle">Pendaftaran & Tiket</h4>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="eventPrice">Harga Tiket (Rp)</label>
                            <input type="number" class="form-control" id="eventPrice" name="eventPrice" placeholder="0" value="<?php echo htmlspecialchars($form_input['eventPrice']); ?>" min="0" required>
                            <small class="form-text text-muted">Isi 0 jika event gratis.</small>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="eventQuota">Kuota Peserta</label>
                            <input type="number" class="form-control" id="eventQuota" name="eventQuota" placeholder="Jumlah maksimal peserta" value="<?php echo htmlspecialchars($form_input['eventQuota']); ?>" min="1">
                            <small class="form-text text-muted">Kosongkan jika tidak ada batasan kuota.</small>
                        </div>
                        <div class="form-group col-md-4">
                            <label for="eventRegDeadline">Batas Akhir Pendaftaran</label>
                            <input type="date" class="form-control" id="eventRegDeadline" name="eventRegDeadline" value="<?php echo htmlspecialchars($form_input['eventRegDeadline']); ?>">
                        </div>
                    </div>

                    <h4 class="section-subtitle">Informasi Kontak Panitia (untuk Event Ini)</h4>
                     <div class="form-row">
                        <div class="form-group col-md-4">
                            <label for="contactName">Nama Narahubung</label>
                            <input type="text" class="form-control" id="contactName" name="contactName" placeholder="Nama yang bisa dihubungi" value="<?php echo htmlspecialchars($form_input['contactName']); ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="contactEmail">Email Narahubung</label>
                            <input type="email" class="form-control" id="contactEmail" name="contactEmail" placeholder="Email narahubung" value="<?php echo htmlspecialchars($form_input['contactEmail']); ?>">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="contactPhone">Telepon Narahubung</label>
                            <input type="tel" class="form-control" id="contactPhone" name="contactPhone" placeholder="Nomor telepon narahubung" value="<?php echo htmlspecialchars($form_input['contactPhone']); ?>">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="action" value="draft" class="btn btn-secondary"><i class="fas fa-save mr-1"></i> Simpan sebagai Draft</button>
                        <button type="submit" name="action" value="publish" class="btn btn-primary"><i class="fas fa-paper-plane mr-1"></i> Publikasikan Event</button>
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
                    <p>Platform manajemen event kampus yang membantu Anda menemukan, mendaftar, dan mengelola partisipasi dalam berbagai acara dengan lebih efisien dan menyenangkan.</p>
                </div>
                <hr class="clearfix w-100 d-md-none">
                <div class="col-md-2 col-lg-2 mx-auto my-md-4 my-0 mt-4 mb-1">
                    <h5 class="text-uppercase mb-3">Panitia</h5>
                    <ul class="list-unstyled">
                        <li><p><a href="dashboard-panitia.php">Dashboard</a></p></li>
                        <li><p><a href="buat-event.php">Buat Event</a></p></li>
                        <li><p><a href="event-dikelola.php">Event Saya</a></p></li>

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
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const eventBannerInput = document.getElementById('eventBanner');
            if (eventBannerInput) {
                eventBannerInput.addEventListener('change', function(e){
                    if (e.target.files.length > 0) {
                        var fileName = e.target.files[0].name;
                        var nextSibling = e.target.nextElementSibling;
                        if (nextSibling && nextSibling.classList.contains('custom-file-label')) {
                             nextSibling.innerText = fileName;
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>