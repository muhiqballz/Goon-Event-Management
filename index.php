<?php
require_once 'php/config.php';
wajib_login('peserta');

$nama_peserta = e($_SESSION['user_nama']);
$peserta_id = $_SESSION['user_id'];

$total_upcoming_events = db_angka(
    "SELECT COUNT(*)
     FROM pendaftaran_event pe
     JOIN event e ON pe.event_id = e.event_id
     WHERE pe.peserta_id = ?
       AND e.tanggal_selesai_event >= CURDATE()
       AND e.status_event IN ('dipublikasikan', 'berlangsung')
       AND pe.status_pendaftaran IN ('menunggu_konfirmasi', 'terkonfirmasi', 'hadir')",
    'i', $peserta_id
);

$total_past_events = db_angka(
    "SELECT COUNT(*)
     FROM pendaftaran_event pe
     JOIN event e ON pe.event_id = e.event_id
     WHERE pe.peserta_id = ?
       AND (e.tanggal_selesai_event < CURDATE() OR e.status_event = 'selesai')
       AND e.status_event <> 'dibatalkan'
       AND pe.status_pendaftaran IN ('terkonfirmasi', 'hadir')",
    'i', $peserta_id
);

$total_new_certificates = db_angka(
    "SELECT COUNT(*) FROM sertifikat_digital WHERE peserta_id = ? AND status_unduh = 'siap_diunduh'",
    'i', $peserta_id
);

$judul_halaman = 'Dashboard Peserta';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .jumbotron { background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%); padding: 2.5rem 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); margin-top: 1.5rem; text-align: center; }
        .jumbotron .display-4 { font-size: 2.5rem; font-weight: 700; color: #222; margin-bottom: 1rem; }
        .jumbotron .lead { font-size: 1.15rem; color: #444; margin-bottom: 1.5rem; }
        .jumbotron hr { border-top: 1px solid #ddd; width: 50%; margin-left: auto; margin-right: auto; }
        .jumbotron .btn-primary { background-color: #d62828; border-color: #d62828; padding: 0.75rem 2rem; font-size: 1.05rem; font-weight: 500; border-radius: 50px; box-shadow: 0 4px 15px rgba(214, 40, 40, 0.2); }
        .jumbotron .btn-primary:hover { background-color: #b02020; border-color: #a01d1d; transform: translateY(-3px); box-shadow: 0 6px 20px rgba(214, 40, 40, 0.3); }
        #dashboard-content h2 { font-weight: 600; color: #333; margin-bottom: 2.5rem !important; position: relative; padding-bottom: 0.5rem; }
        #dashboard-content h2::after { content: ''; position: absolute; bottom: 0; left: 50%; transform: translateX(-50%); width: 60px; height: 3px; background-color: #d62828; border-radius: 2px; }
        #dashboard-content .card { border: 1px solid #e0e0e0; box-shadow: 0 0.125rem 0.35rem rgba(0,0,0,0.06); border-radius: 0.5rem; overflow: hidden; }
        #dashboard-content .card:hover { transform: translateY(-8px) scale(1.02); box-shadow: 0 0.75rem 1.5rem rgba(0,0,0,0.1); }
        #dashboard-content .card-body { padding: 1.75rem; }
        #dashboard-content .card-title { font-weight: 600; color: #333; margin-bottom: 1rem; }
        #dashboard-content .card-title i { font-size: 1.8em; margin-bottom: 0.75rem; display: block; }
        #dashboard-content .card-text strong { font-size: 1.8rem; color: #333; font-weight: 700; }
        #dashboard-content .card-text { color: #555; font-size: 0.95rem; }
        #dashboard-content .card .btn-sm { font-size: 0.85rem; padding: 0.4rem 1rem; border-radius: 20px; font-weight: 500; }
        #dashboard-content .card .btn-primary { background-color: #007bff; border-color: #007bff; }
        #dashboard-content .card .btn-primary:hover { background-color: #0056b3; border-color: #0056b3; transform:none; box-shadow:none;}
        #dashboard-content .card .btn-success { background-color: #28a745; border-color: #28a745; }
        #dashboard-content .card .btn-success:hover { background-color: #1e7e34; border-color: #1e7e34; transform:none; box-shadow:none;}
        #dashboard-content .card .btn-warning { background-color: #ffc107; border-color: #ffc107; }
        #dashboard-content .card .btn-warning:hover { background-color: #d39e00; border-color: #d39e00; transform:none; box-shadow:none;}
        .jumbotron, #dashboard-content .card { animation: fadeIn 0.6s ease-out forwards; }
        #dashboard-content .row > .col-md-4:nth-child(1) .card { animation-delay: 0.1s; }
        #dashboard-content .row > .col-md-4:nth-child(2) .card { animation-delay: 0.2s; }
        #dashboard-content .row > .col-md-4:nth-child(3) .card { animation-delay: 0.3s; }

        @media (max-width: 768px) {
            .jumbotron .display-4 { font-size: 2.2rem; }
            .jumbotron .lead { font-size: 1rem; }
            .jumbotron .btn-primary { padding: 0.6rem 1.5rem; font-size: 0.95rem; }
            #dashboard-content h2 { font-size: 1.5rem; margin-bottom: 2rem !important; }
        }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

    <main role="main" class="container mt-5 pt-5 mb-5">
        <div class="jumbotron">
            <h1 class="display-4">Selamat Datang, <span style="color: #d62828;"><?php echo $nama_peserta; ?></span>!</h1>
            <p class="lead">Ini adalah halaman dashboard Anda di Go-On. Kelola event dan sertifikat Anda di sini.</p>
            <hr class="my-4">
            <p>Navigasi utama Anda ada di atas. Mulai jelajahi event atau lihat riwayat Anda.</p>
            <a class="btn btn-primary btn-lg" href="cari-event.php" role="button">Jelajahi Event</a> </div>

        <div id="dashboard-content">
            <h2 class="mb-4 text-center">Aktivitas Anda</h2>
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-calendar-check text-primary"></i>Event Terdaftar</h5>
                            <p class="card-text pt-2">Anda memiliki <strong><?php echo $total_upcoming_events; ?></strong> event mendatang.</p>
                            <a href="event-saya.php" class="btn btn-primary btn-sm mt-3">Lihat Detail</a> </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-history text-success"></i>Riwayat Event</h5>
                            <p class="card-text pt-2">Anda telah mengikuti <strong><?php echo $total_past_events; ?></strong> event.</p>
                            <a href="event-saya.php#past-events" class="btn btn-success btn-sm mt-3">Lihat Riwayat</a> </div>
                    </div>
                </div>
                <div class="col-md-4 mb-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h5 class="card-title"><i class="fas fa-certificate text-warning"></i>Sertifikat</h5>
                            <p class="card-text pt-2">Anda memiliki <strong><?php echo $total_new_certificates; ?></strong> sertifikat.</p>
                            <a href="sertifikat-saya.php" class="btn btn-warning btn-sm mt-3 text-dark">Lihat Sertifikat</a> </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
