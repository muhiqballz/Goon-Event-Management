<?php
require_once 'php/config.php';
wajib_login('peserta');

$certificates = db_semua(
    "SELECT s.sertifikat_id, s.event_id, s.nama_sertifikat, s.file_path, s.tanggal_terbit, e.nama_event
     FROM sertifikat_digital s
     JOIN event e ON s.event_id = e.event_id
     WHERE s.peserta_id = ? AND s.status_unduh = 'siap_diunduh'
     ORDER BY s.tanggal_terbit DESC",
    'i', $_SESSION['user_id']
);

$judul_halaman = 'Sertifikat Saya';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .page-header { background: linear-gradient(135deg, #17a2b8, #d62828); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header h1 { font-weight: 700; font-size: 2.2rem; }
        .certificate-card { background-color: #fff; border: 1px solid #e0e0e0; border-radius: 0.5rem; box-shadow: 0 0.125rem 0.35rem rgba(0,0,0,0.06); margin-bottom: 1.5rem; display: flex; flex-direction: column; height:100%;}
        .certificate-card:hover { transform: translateY(-5px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1); }
        .certificate-card .card-body { padding: 1.5rem; display: flex; flex-direction: column; flex-grow: 1; }
        .certificate-card .certificate-icon { font-size: 3rem; color: #ffc107; margin-bottom: 1rem; text-align: center; }
        .certificate-card .card-title { font-weight: 600; color: #333; font-size: 1.15rem; margin-bottom: 0.5rem; }
        .certificate-card .event-name { font-size: 0.9rem; color: #555; margin-bottom: 0.25rem; }
        .certificate-card .issue-date { font-size: 0.85rem; color: #777; margin-bottom: 1rem; }
        .certificate-card .btn-download { background-color: #28a745; border-color: #28a745; color: #fff; font-weight: 500; font-size: 0.9rem; padding: 0.5rem 1rem; margin-top: auto; }
        .certificate-card .btn-download:hover { background-color: #1e7e34; border-color: #1e7e34; }
        .empty-state { text-align: center; padding: 3rem 1rem; background-color: #fff; border-radius: 0.5rem; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.05); color: #777; }
        .empty-state i { font-size: 4rem; margin-bottom: 1.5rem; color: #ced4da; }
        .empty-state p { font-size: 1.1rem; margin-bottom: 1.5rem; }
        .page-header, .certificate-card, .empty-state { animation: fadeIn 0.5s ease-out forwards; }
        .certificate-list .col-md-6:nth-child(1) .certificate-card { animation-delay: 0.1s; }
        .certificate-list .col-md-6:nth-child(2) .certificate-card { animation-delay: 0.2s; }
        .certificate-list .col-md-6:nth-child(3) .certificate-card { animation-delay: 0.3s; }

        @media (max-width: 768px) {
            .page-header h1 { font-size: 1.8rem; }
            .certificate-card .card-body { text-align: center; }
            .certificate-card .btn-download { width: 100%; }
        }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header">
            <div class="container">
                <h1><i class="fas fa-certificate mr-2"></i>Sertifikat Saya</h1>
            </div>
        </div>

        <div class="container mb-5">
            <div class="row certificate-list">
                <?php if (!empty($certificates)): ?>
                    <?php foreach ($certificates as $cert): ?>
                        <div class="col-md-6 col-lg-4" id="cert_event_<?php echo $cert['event_id']; ?>" style="scroll-margin-top: 90px;">
                            <div class="certificate-card">
                                <div class="card-body">
                                    <div class="certificate-icon">
                                        <i class="fas fa-award"></i>
                                    </div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($cert['nama_sertifikat']); ?></h5>
                                    <p class="event-name">Untuk Event: <?php echo htmlspecialchars($cert['nama_event']); ?></p>
                                    <p class="issue-date">Diterbitkan: <?php echo date('d M Y', strtotime($cert['tanggal_terbit'])); ?></p>
                                    <?php if (file_ada($cert['file_path'])): ?>
                                        <a href="<?php echo htmlspecialchars(trim($cert['file_path'])); ?>" class="btn btn-download btn-block" download>
                                            <i class="fas fa-download mr-2"></i>Unduh Sertifikat
                                        </a>
                                    <?php else: ?>
                                        <button class="btn btn-secondary btn-block" disabled>
                                            <i class="fas fa-times-circle mr-2"></i>File Tidak Tersedia
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="empty-state">
                            <i class="fas fa-folder-open"></i>
                            <p>Anda belum memiliki sertifikat digital.</p>
                            <p class="small">Sertifikat akan muncul di sini setelah Anda menyelesaikan event dan panitia menerbitkannya.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
