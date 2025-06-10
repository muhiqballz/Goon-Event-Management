<?php
session_start();

// Autentikasi dan Otorisasi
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
        header("location: login.php?error=unauthorized_access");
    }
    exit;
}

$nama_panitia = htmlspecialchars($_SESSION["user_nama"]);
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
        html {
            scroll-behavior: smooth;
        }
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f7f9;
            color: #333;
            line-height: 1.6;
        }
        a, .btn, .card, .navbar-brand, .nav-link, .dropdown-item {
            transition: all 0.3s ease-in-out;
        }
        .navbar-brand img#navbarLogo { height: 50px; width: auto; vertical-align: middle; }
        .navbar .navbar-brand { font-weight: 700; font-size: 1.5rem; }
        .navbar .nav-link { font-size: 0.9rem; font-weight: 500; padding-left: 1rem; padding-right: 1rem; color: #555; }
        .navbar .nav-link:hover,
        .navbar .nav-item.active .nav-link { color: #d62828 !important; transform: translateY(-2px); }
        .navbar .dropdown-menu { font-size: 0.9rem; border-radius: 0.35rem; border: none; box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important; }
        .navbar .dropdown-item { padding-top: 0.6rem; padding-bottom: 0.6rem; font-weight: 500; }
        .navbar .dropdown-item:hover { background-color: #f1f1f1; color: #d62828; transform: translateX(3px); }
        .navbar .dropdown-item.active, /* Menambahkan style untuk item dropdown aktif */
        .navbar .dropdown-item:active { background-color: #d62828; color: #fff !important; }
        .navbar .fa-user-circle, .navbar .fa-user-shield { font-size: 1.3rem; vertical-align: middle; }
        .navbar .dropdown-toggle span { vertical-align: middle; font-weight: 500; }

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
        .managed-event-item:hover { box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.1); border-left-color: #0056b3; }
        .managed-event-item h5 { font-weight: 600; color: #333; font-size: 1.15rem; margin-bottom: 0.3rem; }
        .managed-event-item .event-date-status { font-size: 0.85rem; color: #666; margin-bottom: 0.75rem; }
        .managed-event-item .event-date-status .badge { font-size: 0.8rem; padding: 0.3em 0.6em; vertical-align: middle; }
        .managed-event-item .actions .btn-sm { font-size: 0.8rem; padding: 0.3rem 0.7rem; margin-right: 0.5rem; margin-top: 0.5rem; }
        .managed-event-item .actions .btn-outline-primary { color: #007bff; border-color: #007bff;}
        .managed-event-item .actions .btn-outline-primary:hover { background-color: #007bff; color: #fff;}
        .managed-event-item .actions .btn-outline-info { color: #17a2b8; border-color: #17a2b8;}
        .managed-event-item .actions .btn-outline-info:hover { background-color: #17a2b8; color: #fff;}
        .managed-event-item .actions .btn-outline-warning { color: #ffc107; border-color: #ffc107;}
        .managed-event-item .actions .btn-outline-warning:hover { background-color: #ffc107; color: #212529;}
        /* Tambahan untuk tombol hapus */
        .managed-event-item .actions .btn-outline-danger { color: #dc3545; border-color: #dc3545;}
        .managed-event-item .actions .btn-outline-danger:hover { background-color: #dc3545; color: #fff;}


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
        .page-header-panitia, .quick-actions, .managed-event-item, .empty-state { animation: fadeIn 0.5s ease-out forwards; }
        .quick-actions .col-lg-4:nth-child(1) .btn { animation-delay: 0.1s; }
        .quick-actions .col-lg-4:nth-child(2) .btn { animation-delay: 0.2s; }
        .quick-actions .col-lg-4:nth-child(3) .btn { animation-delay: 0.3s; }
        .managed-event-item:nth-child(odd) { animation-delay: 0.2s; }
        .managed-event-item:nth-child(even) { animation-delay: 0.3s; }

        @media (max-width: 768px) {
            .page-header-panitia h1 { font-size: 1.8rem; }
            .quick-actions .btn { font-size: 1rem; }
            .managed-event-item .actions .btn-sm { display: block; width: 100%; margin-bottom: 0.5rem; }
            .managed-event-item .actions .btn-sm:last-child { margin-bottom: 0; }
            .footer { text-align: center; }
            .footer .row > div { margin-bottom: 2rem; }
            .footer .fab { margin: 0 0.75rem; }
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
                    <div class="col-lg-4 col-md-6">
                        <a href="buat-event.php" class="btn btn-custom-primary"><i class="fas fa-plus-circle"></i>Buat Event Baru</a> </div>
                    <div class="col-lg-4 col-md-6">
                        <a href="event-dikelola.php" class="btn btn-custom-secondary"><i class="fas fa-list-alt"></i>Kelola Event Saya</a> </div>
                </div>
            </section>

            <section class="managed-events">
                <h3 class="section-title">Event Saya yang Sedang Aktif</h3>
                <div id="activeEventsList">
                    <div class="managed-event-item" data-event-id="1">
                        <div class="row align-items-center">
                            <div class="col-md-7">
                                <h5>Business Webinar</h5>
                                <div class="event-date-status">
                                    <i class="fas fa-calendar-alt"></i> 20 Juni 2025 | Status: <span class="badge badge-success">Dipublikasikan</span>
                                </div>
                            </div>
                            <div class="col-md-5 text-md-right actions">
                                <a href="edit-event.php?id=1" class="btn btn-sm btn-outline-primary" title="Edit Event"><i class="fas fa-edit"></i> Edit</a>
                                <a href="#" onclick="deleteEventItem(this, 1); return false;" class="btn btn-sm btn-outline-danger" title="Hapus Event"><i class="fas fa-trash-alt"></i> Hapus</a>
                            </div>
                        </div>
                    </div>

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

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <script>
    function deleteEventItem(buttonElement, eventId) {
        // Konfirmasi sebelum menghapus
        if (confirm("Apakah Anda yakin ingin menghapus event ini? Aksi ini hanya menghapus dari tampilan saat ini.")) {
            // Dapatkan elemen event item terdekat
            const eventItem = buttonElement.closest('.managed-event-item');
            if (eventItem) {
                eventItem.style.transition = 'opacity 0.5s ease-out';
                eventItem.style.opacity = '0';
                setTimeout(() => {
                    eventItem.remove();
                    // Periksa apakah ada event yang tersisa
                    checkIfEventsEmpty();
                }, 500); // Sesuaikan dengan durasi transisi
            }
            
            // Catatan: Untuk penghapusan permanen, Anda perlu mengirim permintaan ke server (misalnya menggunakan AJAX)
            // untuk menghapus data event dengan eventId dari database.
            // Contoh:
            // fetch('php/hapus_event.php?id=' + eventId, { method: 'POST' })
            // .then(response => response.json())
            // .then(data => {
            //     if(data.success) {
            //         // Item sudah dihapus dari DOM
            //     } else {
            //         alert('Gagal menghapus event: ' + data.message);
            //          eventItem.style.opacity = '1'; // Kembalikan jika gagal
            //     }
            // })
            // .catch(error => {
            //      console.error('Error:', error);
            //      alert('Terjadi kesalahan saat menghubungi server.');
            //      eventItem.style.opacity = '1'; // Kembalikan jika error
            // });
        }
    }

    function checkIfEventsEmpty() {
        const activeEventsList = document.getElementById('activeEventsList');
        // const noActiveEventsMessage = document.getElementById('noActiveEventsMessage'); // ID untuk pesan empty state

        if (activeEventsList.children.length === 0) {
            // Jika tidak ada lagi item event, tampilkan pesan
            const emptyStateHTML = `
                <div class="empty-state" style="animation: fadeIn 0.5s ease-out forwards;">
                    <i class="fas fa-calendar-times"></i>
                    <p>Tidak ada event aktif yang dikelola saat ini.</p>
                    <a href="buat-event.php" class="btn btn-sm btn-success mt-2"><i class="fas fa-plus-circle"></i> Buat Event Baru</a>
                </div>`;
            activeEventsList.innerHTML = emptyStateHTML;
            // noActiveEventsMessage.classList.remove('d-none'); // Tampilkan pesan jika menggunakan elemen terpisah
        } 
        // else if (noActiveEventsMessage) {
        //    noActiveEventsMessage.classList.add('d-none'); // Sembunyikan jika ada event
        // }
    }

    // Panggil checkIfEventsEmpty saat halaman pertama kali dimuat untuk kasus di mana daftar event mungkin sudah kosong dari server
    document.addEventListener('DOMContentLoaded', function() {
        checkIfEventsEmpty();
    });
    </script>
</body>
</html>