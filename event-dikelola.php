<?php
require_once 'php/config.php';
wajib_login('panitia');

$panitia_id = $_SESSION['user_id'];

$total_event = db_angka('SELECT COUNT(*) FROM event WHERE panitia_id = ?', 'i', $panitia_id);
[$halaman, $total_halaman, $offset] = hitung_halaman($total_event, 9);

$events = db_semua(
    "SELECT event_id, nama_event, deskripsi_event, tanggal_mulai_event, lokasi_event, status_event, banner_path
     FROM event
     WHERE panitia_id = ?
     ORDER BY tanggal_mulai_event DESC, event_id DESC
     LIMIT 9 OFFSET $offset",
    'i', $panitia_id
);

$judul_halaman = 'Event Saya (Dikelola)';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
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
        .managed-event-card h5.card-title { font-weight: 600; color: #333; font-size: 1.1rem; margin-bottom: 0.3rem; line-height: 1.3; min-height: 2.6em; }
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
        .managed-event-card .management-actions .btn-outline-danger { color: #dc3545; border-color: #dc3545;}
        .managed-event-card .management-actions .btn-outline-danger:hover { background-color: #dc3545; color: #fff;}
        .empty-state { text-align: center; padding: 3rem 1rem; background-color: #fff; border-radius: 0.5rem; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.05); color: #777; border: 1px dashed #ced4da; margin-top: 1rem; }
        .empty-state i { font-size: 4rem; margin-bottom: 1.5rem; color: #ced4da; }
        .empty-state p { font-size: 1.1rem; margin-bottom: 1.5rem; }
        .empty-state .btn-primary { background-color: #d62828; border-color: #d62828; }
        .page-header-panitia-event, .managed-event-card, .empty-state { animation: fadeIn 0.5s ease-out forwards; }
        .event-list-panitia .row > .col-md-6:nth-child(1) .managed-event-card { animation-delay: 0.1s; }
        .event-list-panitia .row > .col-md-6:nth-child(2) .managed-event-card { animation-delay: 0.2s; }
        .event-list-panitia .row > .col-md-6:nth-child(3) .managed-event-card { animation-delay: 0.3s; }

        @media (max-width: 768px) {
            .page-header-panitia-event { text-align: center; }
            .page-header-panitia-event .btn-buat-event { display: block; margin-top: 1rem; }
            .managed-event-card .management-actions .btn-sm { display: inline-block; width: auto; margin-bottom: 0.5rem; }
        }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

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
            <?php tampilkan_pesan(); ?>
            <section class="event-list-panitia mt-4">
                <div class="row" id="eventListContainer">
                    <?php if (!empty($events)): ?>
                        <?php foreach ($events as $event): ?>
                            <div class="col-md-6 col-lg-4 mb-4" data-item-event>
                                <div class="managed-event-card">
                                    <div class="card-img-top-container">
                                        <?php if (file_ada($event['banner_path'])): ?>
                                            <img src="<?php echo e($event['banner_path']); ?>" class="card-img-top" alt="Banner <?php echo htmlspecialchars($event['nama_event']); ?>">
                                        <?php else: ?>
                                            <i class="fas fa-image"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title"><a href="detail-event.php?id=<?php echo $event['event_id']; ?>" class="text-reset"><?php echo e($event['nama_event']); ?></a></h5>
                                        <div class="event-date-loc">
                                            <i class="fas fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($event['tanggal_mulai_event'])); ?>
                                            <?php if(isset($event['lokasi_event']) && !empty($event['lokasi_event'])): ?>
                                                | <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['lokasi_event']); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="event-status-stats">
                                            Status: <?php echo badge_status(STATUS_EVENT, $event['status_event']); ?>
                                        </div>
                                        <p class="card-text-summary"><?php echo e(ringkas($event['deskripsi_event'])); ?></p>
                                    </div>
                                    <div class="management-actions p-3 text-center">
                                        <a href="edit-event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-primary" title="Edit Event"><i class="fas fa-edit"></i> Edit</a>
                                        <a href="lihat-peserta.php?event_id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-info" title="Lihat Peserta"><i class="fas fa-users"></i> Peserta</a>
                                        <a href="kelola-sertifikat.php?event_id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-success" title="Kelola Sertifikat"><i class="fas fa-certificate"></i> Sertifikat</a>
                                        <a href="lihat-ulasan.php?event_id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-outline-warning" title="Lihat Ulasan"><i class="fas fa-star"></i> Ulasan</a>
                                        <button type="button" class="btn btn-sm btn-outline-danger tombol-hapus-event" data-event-id="<?php echo $event['event_id']; ?>" data-event-name="<?php echo e($event['nama_event']); ?>"><i class="fas fa-trash-alt"></i> Hapus</button>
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
                <?php tampilkan_paginasi($halaman, $total_halaman); ?>
            </section>
        </div>
    </main>

<?php include 'includes/modal-status.php'; ?>
<?php include 'includes/footer.php'; ?>
</body>
</html>
