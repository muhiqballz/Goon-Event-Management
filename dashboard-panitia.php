<?php
require_once 'php/config.php';
wajib_login('panitia');

$panitia_id = $_SESSION['user_id'];

$active_events = db_semua(
    "SELECT event_id, nama_event, tanggal_mulai_event, status_event
     FROM event
     WHERE panitia_id = ?
       AND status_event IN ('dipublikasikan', 'berlangsung')
       AND tanggal_selesai_event >= CURDATE()
     ORDER BY tanggal_mulai_event ASC
     LIMIT 5",
    'i', $panitia_id
);

$pending_registrations = db_semua(
    "SELECT pe.pendaftaran_id, e.nama_event, p.nama_lengkap AS nama_peserta, p.email AS email_peserta,
            p.no_telepon AS no_telepon_peserta, pe.tanggal_pendaftaran
     FROM pendaftaran_event pe
     JOIN peserta p ON pe.peserta_id = p.peserta_id
     JOIN event e ON pe.event_id = e.event_id
     WHERE e.panitia_id = ? AND pe.status_pendaftaran = 'menunggu_konfirmasi'
     ORDER BY pe.tanggal_pendaftaran ASC",
    'i', $panitia_id
);

$latest_reviews = db_semua(
    "SELECT u.rating, u.isi_ulasan, u.tanggal_ulasan, e.event_id, e.nama_event, p.nama_lengkap
     FROM ulasan_dan_rating u
     JOIN event e ON u.event_id = e.event_id
     JOIN peserta p ON u.peserta_id = p.peserta_id
     WHERE e.panitia_id = ?
     ORDER BY u.tanggal_ulasan DESC
     LIMIT 3",
    'i', $panitia_id
);

$judul_halaman = 'Dashboard Panitia';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        #pendingRegistrationsList { scroll-margin-top: 200px; }
        .page-header-panitia { background: linear-gradient(135deg, #28a745, #20c997); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: left; }
        .page-header-panitia h1 { font-weight: 700; font-size: 2.2rem; }
        .page-header-panitia p { font-size: 1rem; opacity: 0.9; }
        .quick-actions .btn { padding: 1rem 1.5rem; font-size: 1.1rem; font-weight: 500; border-radius: 0.35rem; margin-bottom: 1rem; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); width: 100%; }
        .quick-actions .btn i { margin-right: 0.75rem; font-size: 1.3rem; }
        .quick-actions .btn-custom-primary { background-color: #d62828; border-color: #d62828; color: #fff; }
        .quick-actions .btn-custom-primary:hover { background-color: #b02020; border-color: #a01d1d; transform: translateY(-3px); box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
        .quick-actions .btn-custom-secondary { background-color: #007bff; border-color: #007bff; color: #fff; }
        .quick-actions .btn-custom-secondary:hover { background-color: #0056b3; border-color: #0056b3; transform: translateY(-3px); box-shadow: 0 4px 10px rgba(0,0,0,0.15); }
        .managed-event-item { background-color: #fff; border: 1px solid #e0e0e0; border-left: 5px solid #007bff; border-radius: 0.35rem; margin-bottom: 1rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .managed-event-item:hover { box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.1); border-left-color: #0056b3; transform: translateY(-2px); }
        .managed-event-item h5 { font-weight: 600; color: #333; font-size: 1.15rem; margin-bottom: 0.3rem; }
        .managed-event-item .event-date-status { font-size: 0.85rem; color: #666; margin-bottom: 0.75rem; }
        .managed-event-item .event-date-status .badge { font-size: 0.8rem; padding: 0.3em 0.6em; vertical-align: middle; }
        .managed-event-item .actions .btn-sm { font-size: 0.8rem; padding: 0.3rem 0.7rem; margin-right: 0.5rem; margin-top: 0.5rem; }
        .managed-event-item .actions .btn-outline-primary { color: #007bff; border-color: #007bff;}
        .managed-event-item .actions .btn-outline-primary:hover { background-color: #007bff; color: #fff;}
        .managed-event-item .actions .btn-outline-danger { color: #dc3545; border-color: #dc3545;}
        .managed-event-item .actions .btn-outline-danger:hover { background-color: #dc3545; color: #fff;}
        .pending-registration-item { background-color: #fff; border: 1px solid #e0e0e0; border-left: 5px solid #ffc107; border-radius: 0.35rem; margin-bottom: 1rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05); display: flex; align-items: center; }
        .pending-registration-item:hover { box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.1); border-left-color: #e0a800; transform: translateY(-2px); }
        .pending-registration-item .reg-info { flex-grow: 1; }
        .pending-registration-item .reg-info h6 { font-weight: 600; color: #333; margin-bottom: 0.2rem; font-size: 1rem; }
        .pending-registration-item .reg-info p { font-size: 0.85rem; color: #666; margin-bottom: 0.2rem; }
        .pending-registration-item .reg-actions { white-space: nowrap; margin-left: 1rem; }
        .pending-registration-item .reg-actions .btn-sm { margin-left: 0.5rem; }
        .pending-registration-item .reg-actions .btn-success { background-color: #28a745; border-color: #28a745; }
        .pending-registration-item .reg-actions .btn-danger { background-color: #dc3545; border-color: #dc3545; }
        .section-title { font-weight: 600; color: #333; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 2px solid #e0e0e0; }
        .empty-state { text-align: center; padding: 2rem; background-color: #fff; border-radius: 0.5rem; border: 1px dashed #ced4da; color: #777; margin-top: 1rem; }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; color: #ced4da; }
        .empty-state .btn-sm { font-size: 0.9rem; padding: 0.5rem 1rem;}
        .page-header-panitia, .quick-actions, .managed-event-item, .empty-state, .pending-registration-item { animation: fadeIn 0.5s ease-out forwards; }
        .quick-actions .col-lg-4:nth-child(1) .btn { animation-delay: 0.1s; }
        .quick-actions .col-lg-4:nth-child(2) .btn { animation-delay: 0.2s; }

        @media (max-width: 768px) {
            .page-header-panitia h1 { font-size: 1.8rem; }
            .quick-actions .btn { font-size: 1rem; }
            .managed-event-item .actions .btn-sm { display: block; width: 100%; margin-bottom: 0.5rem; }
            .managed-event-item .actions .btn-sm:last-child { margin-bottom: 0; }
            .pending-registration-item { flex-direction: column; align-items: flex-start; }
            .pending-registration-item .reg-actions { margin-left: 0; margin-top: 1rem; width: 100%; text-align: center; }
            .pending-registration-item .reg-actions .btn-sm { display: block; width: 100%; margin-left: 0; margin-bottom: 0.5rem; }
        }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header-panitia">
            <div class="container">
                <h1>Dashboard Panitia</h1>
                <p>Selamat datang, <span style="font-weight:bold;"><?php echo e($_SESSION['user_nama']); ?></span>! Kelola event Anda dari sini.</p> </div>
        </div>

        <div class="container mb-5">
            <section class="quick-actions mb-5">
                <h3 class="section-title">Aksi Cepat</h3>
                <div class="row">
                    <div class="col-lg-4 col-md-6 mb-3 mb-lg-0">
                        <a href="buat-event.php" class="btn btn-custom-primary"><i class="fas fa-plus-circle"></i>Buat Event Baru</a> </div>
                    <div class="col-lg-4 col-md-6">
                        <a href="event-dikelola.php" class="btn btn-custom-secondary"><i class="fas fa-list-alt"></i>Kelola Event Saya</a> </div>
                    <div class="col-lg-4 col-md-6">
                        <a href="#pendingRegistrationsList" class="btn btn-info text-white"><i class="fas fa-users-cog"></i>Kelola Pendaftar</a>

                    </div>
                </div>
            </section>

            <section class="managed-events">
                <h3 class="section-title">Event Saya yang Sedang Aktif</h3>
                <div id="activeEventsListDashboard">
                    <?php if (!empty($active_events)): ?>
                        <?php foreach ($active_events as $event): ?>
                            <div class="managed-event-item" data-item-event>
                                <div class="row align-items-center">
                                    <div class="col-md-7">
                                        <h5><?php echo htmlspecialchars($event['nama_event']); ?></h5>
                                        <div class="event-date-status">
                                            <i class="fas fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($event['tanggal_mulai_event'])); ?>
                                            | Status:
                                            <?php echo badge_status(STATUS_EVENT, $event['status_event']); ?>
                                        </div>
                                    </div>
                                    <div class="col-md-5 text-md-right actions">
                                        <a href="edit-event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Event"><i class="fas fa-edit"></i> Edit</a>
                                        <button type="button" class="btn btn-sm btn-outline-danger tombol-hapus-event" data-event-id="<?php echo $event['event_id']; ?>" data-event-name="<?php echo e($event['nama_event']); ?>"><i class="fas fa-trash-alt"></i> Hapus</button>
                                        <a href="lihat-peserta.php?event_id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-info text-white" title="Kelola Pendaftar"><i class="fas fa-users"></i> Pendaftar</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-check"></i>
                            <p>Tidak ada event aktif yang Anda kelola saat ini.</p>
                            <a href="buat-event.php" class="btn btn-sm btn-success mt-2"><i class="fas fa-plus-circle"></i> Buat Event Baru</a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="mt-5">
                <h3 class="section-title">Pendaftaran Menunggu Konfirmasi</h3>
                <div id="pendingRegistrationsList">
                    <?php if (!empty($pending_registrations)): ?>
                        <?php foreach ($pending_registrations as $reg): ?>
                            <div class="pending-registration-item" data-registration-id="<?php echo $reg['pendaftaran_id']; ?>">
                                <div class="reg-info">
                                    <h6>Pendaftaran untuk Event: "<?php echo htmlspecialchars($reg['nama_event']); ?>"</h6>
                                    <p><i class="fas fa-user"></i> Peserta: <?php echo htmlspecialchars($reg['nama_peserta']); ?> (<?php echo htmlspecialchars($reg['email_peserta']); ?>)</p>
                                    <p><i class="fas fa-phone"></i> No. Telepon: <?php echo htmlspecialchars($reg['no_telepon_peserta'] ?: '-'); ?></p>
                                    <p><i class="fas fa-clock"></i> Diajukan: <?php echo date('d M Y H:i', strtotime($reg['tanggal_pendaftaran'])); ?></p>
                                </div>
                                <div class="reg-actions">
                                    <button type="button" class="btn btn-sm btn-success tombol-proses-pendaftaran" data-aksi="konfirmasi" data-registration-id="<?php echo $reg['pendaftaran_id']; ?>" data-event-name="<?php echo htmlspecialchars($reg['nama_event']); ?>" data-peserta-name="<?php echo htmlspecialchars($reg['nama_peserta']); ?>">
                                        <i class="fas fa-check-circle"></i> Konfirmasi
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger tombol-proses-pendaftaran" data-aksi="tolak" data-registration-id="<?php echo $reg['pendaftaran_id']; ?>" data-event-name="<?php echo htmlspecialchars($reg['nama_event']); ?>" data-peserta-name="<?php echo htmlspecialchars($reg['nama_peserta']); ?>">
                                        <i class="fas fa-times-circle"></i> Tolak
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-user-check"></i>
                            <p>Tidak ada pendaftaran yang menunggu konfirmasi saat ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="mt-5">
                <h3 class="section-title">Ulasan Terbaru</h3>
                <?php foreach ($latest_reviews as $review): ?>
                    <div class="managed-event-item">
                        <h5><a href="lihat-ulasan.php?event_id=<?php echo $review['event_id']; ?>"><?php echo e($review['nama_event']); ?></a></h5>
                        <div class="event-date-status">
                            <span class="text-warning" aria-label="Rating <?php echo (int) $review['rating']; ?> dari 5"><?php echo str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']); ?></span>
                            &middot; <?php echo e($review['nama_lengkap']); ?> &middot; <?php echo date('d M Y', strtotime($review['tanggal_ulasan'])); ?>
                        </div>
                        <p class="mb-0"><?php echo e(ringkas($review['isi_ulasan'], 160)); ?></p>
                    </div>
                <?php endforeach; ?>
                <?php if (!$latest_reviews): ?>
                    <div class="empty-state">
                        <i class="fas fa-comment-slash"></i>
                        <p>Belum ada ulasan dari peserta.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </main>

<?php include 'includes/modal-status.php'; ?>
<?php include 'includes/footer.php'; ?>
</body>
</html>
