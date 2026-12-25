<?php
require_once 'php/config.php';
wajib_login('peserta');

$peserta_id = $_SESSION['user_id'];

$upcoming_events = db_semua(
    "SELECT e.event_id, e.nama_event, e.tanggal_mulai_event, e.waktu_mulai_event, e.tanggal_selesai_event, e.lokasi_event,
            e.status_event, pe.status_pendaftaran, p.nama_panitia,
            EXISTS (SELECT 1 FROM sertifikat_digital sd WHERE sd.event_id = e.event_id AND sd.peserta_id = pe.peserta_id) AS punya_sertifikat
     FROM pendaftaran_event pe
     JOIN event e ON pe.event_id = e.event_id
     JOIN panitia p ON e.panitia_id = p.panitia_id
     WHERE pe.peserta_id = ?
       AND e.tanggal_selesai_event >= CURDATE()
       AND e.status_event IN ('dipublikasikan', 'berlangsung')
       AND pe.status_pendaftaran NOT IN ('dibatalkan_peserta', 'dibatalkan_panitia')
     ORDER BY e.tanggal_mulai_event ASC",
    'i', $peserta_id
);

// Riwayat: event yang tanggalnya sudah lewat, ditandai selesai, atau dibatalkan panitia.
// ikut_serta = 1 berarti peserta berhak memberi ulasan dan menerima sertifikat.
$past_events = db_semua(
    "SELECT e.event_id, e.nama_event, e.tanggal_mulai_event, e.tanggal_selesai_event, e.lokasi_event,
            e.status_event, pe.status_pendaftaran, p.nama_panitia,
            (e.status_event <> 'dibatalkan' AND pe.status_pendaftaran IN ('terkonfirmasi', 'hadir')) AS ikut_serta,
            EXISTS (SELECT 1 FROM ulasan_dan_rating ur WHERE ur.event_id = e.event_id AND ur.peserta_id = pe.peserta_id) AS sudah_review,
            EXISTS (SELECT 1 FROM sertifikat_digital sd WHERE sd.event_id = e.event_id AND sd.peserta_id = pe.peserta_id AND sd.status_unduh = 'siap_diunduh') AS sertifikat_tersedia
     FROM pendaftaran_event pe
     JOIN event e ON pe.event_id = e.event_id
     JOIN panitia p ON e.panitia_id = p.panitia_id
     WHERE pe.peserta_id = ?
       AND e.status_event <> 'draft'
       AND (e.tanggal_selesai_event < CURDATE() OR e.status_event IN ('selesai', 'dibatalkan'))
       AND pe.status_pendaftaran NOT IN ('dibatalkan_peserta', 'dibatalkan_panitia')
     ORDER BY e.tanggal_selesai_event DESC",
    'i', $peserta_id
);

$judul_halaman = 'Event Saya';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .page-header { background: linear-gradient(135deg, #563d7c, #d62828); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header h1 { font-weight: 700; font-size: 2.2rem; }
        .nav-tabs .nav-link { border: 1px solid transparent; border-top-left-radius: .35rem; border-top-right-radius: .35rem; color: #555; font-weight: 500; }
        .nav-tabs .nav-link.active { color: #d62828; background-color: #fff; border-color: #dee2e6 #dee2e6 #fff; border-bottom: 2px solid #d62828 !important; }
        .nav-tabs .nav-link:hover { border-color: #e9ecef #e9ecef #dee2e6; color: #d62828; }
        .tab-content { background-color: #fff; padding: 1.5rem; border: 1px solid #dee2e6; border-top: none; border-radius: 0 0 .35rem .35rem; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.05); }
        .my-event-item { border: 1px solid #e0e0e0; border-radius: 0.35rem; margin-bottom: 1rem; padding: 1rem; background-color: #fdfdfd; transition: box-shadow 0.3s ease-in-out; }
        .my-event-item:hover { box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.075); }
        .my-event-item h5 { font-weight: 600; color: #333; font-size: 1.1rem; margin-bottom: 0.25rem; }
        .my-event-item h5 a { color: inherit; text-decoration: none; }
        .my-event-item h5 a:hover { color: #d62828; }
        .my-event-item .event-date, .my-event-item .event-status, .my-event-item .event-organizer { font-size: 0.85rem; color: #666; margin-bottom: 0.5rem; }
        .my-event-item .event-status .badge { font-size: 0.8rem; padding: 0.3em 0.6em; }
        .my-event-item .actions .btn { font-size: 0.8rem; padding: 0.3rem 0.7rem; margin-right: 0.5rem; margin-top: 0.5rem; }
        .my-event-item .actions .btn-info { background-color: #17a2b8; border-color: #17a2b8;}
        .my-event-item .actions .btn-info:hover { background-color: #138496; border-color: #117a8b;}
        .my-event-item .actions .btn-warning { color: #212529; background-color: #ffc107; border-color: #ffc107;}
        .my-event-item .actions .btn-warning:hover { color: #212529; background-color: #e0a800; border-color: #d39e00;}
        .my-event-item .actions .btn-success { background-color: #28a745; border-color: #28a745;}
        .my-event-item .actions .btn-success:hover { background-color: #1e7e34; border-color: #1e7e34;}
        .my-event-item .actions .btn-danger { background-color: #dc3545; border-color: #dc3545;}
        .my-event-item .actions .btn-danger:hover { background-color: #c82333; border-color: #bd2130;}
        .empty-state { text-align: center; padding: 2rem; color: #777; }
        .empty-state i { font-size: 3rem; margin-bottom: 1rem; color: #ccc; }
        .page-header, .tab-content { animation: fadeIn 0.5s ease-out forwards; }
        .my-event-item { animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header h1 { font-size: 1.8rem; }
            .my-event-item .actions .btn { margin-bottom: 0.5rem; display: block; width: 100%; }
        }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header">
            <div class="container">
                <h1><i class="fas fa-calendar-check mr-2"></i>Event Saya</h1>
            </div>
        </div>

        <div class="container mb-5">
            <?php tampilkan_pesan(); ?>

            <ul class="nav nav-tabs mb-4" id="myEventTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link active" id="upcoming-events-tab" data-toggle="tab" href="#upcoming-events" role="tab" aria-controls="upcoming-events" aria-selected="true">
                        <i class="fas fa-clock mr-1"></i> Event Terdaftar/Mendatang (<?php echo count($upcoming_events); ?>)
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link" id="past-events-tab" data-toggle="tab" href="#past-events" role="tab" aria-controls="past-events" aria-selected="false">
                        <i class="fas fa-history mr-1"></i> Riwayat Event (<?php echo count($past_events); ?>)
                    </a>
                </li>
            </ul>

            <div class="tab-content" id="myEventTabContent">
                <div class="tab-pane fade show active" id="upcoming-events" role="tabpanel" aria-labelledby="upcoming-events-tab">
                    <?php if (!empty($upcoming_events)): ?>
                        <?php foreach ($upcoming_events as $event): ?>
                            <div class="my-event-item">
                                <div class="row align-items-center">
                                    <div class="col-md-7">
                                        <h5><a href="detail-event.php?id=<?php echo $event['event_id']; ?>"><?php echo htmlspecialchars($event['nama_event']); ?></a></h5>
                                        <div class="event-date"><i class="fas fa-calendar-day"></i>
                                            <?php echo date('d M Y', strtotime($event['tanggal_mulai_event'])); ?>
                                            <?php if($event['tanggal_mulai_event'] != $event['tanggal_selesai_event'] && !empty($event['tanggal_selesai_event'])) { echo " - " . date('d M Y', strtotime($event['tanggal_selesai_event'])); } ?>
                                        </div>
                                        <div class="event-organizer"><i class="fas fa-user-tie"></i> Diselenggarakan oleh: <?php echo htmlspecialchars($event['nama_panitia']); ?></div>
                                        <div class="event-status">Status Pendaftaran:
                                            <?php echo badge_status(STATUS_PENDAFTARAN, $event['status_pendaftaran']); ?>
                                        </div>
                                    </div>
                                    <div class="col-md-5 text-md-right actions">
                                        <a href="detail-event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-info"><i class="fas fa-info-circle"></i> Detail Event</a>
                                        <?php if (alasan_tidak_bisa_batal($event) === null): ?>
                                            <form action="php/proses_batal_pendaftaran.php" method="POST" class="d-inline" data-konfirmasi="Batalkan pendaftaran untuk event &quot;<?php echo e($event['nama_event']); ?>&quot;? Bila ingin ikut lagi, Anda harus mendaftar ulang dan menunggu konfirmasi panitia.">
                                                <?php echo csrf_input(); ?>
                                                <input type="hidden" name="event_id" value="<?php echo $event['event_id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-times"></i> Batalkan Pendaftaran</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-calendar-times"></i>
                            <p>Anda belum mendaftar event apapun yang akan datang.</p>
                            <a href="cari-event.php" class="btn btn-primary">Cari Event Sekarang</a>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="tab-pane fade" id="past-events" role="tabpanel" aria-labelledby="past-events-tab">
                    <?php if (!empty($past_events)): ?>
                        <?php foreach ($past_events as $event): ?>
                            <div class="my-event-item">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h5><a href="detail-event.php?id=<?php echo $event['event_id']; ?>"><?php echo htmlspecialchars($event['nama_event']); ?></a></h5>
                                        <div class="event-date">
                                            <i class="fas fa-calendar-check"></i> <?php echo date('d M Y', strtotime($event['tanggal_selesai_event'])); ?>
                                            <?php echo $event['status_event'] === 'dibatalkan' ? badge_status(STATUS_EVENT, 'dibatalkan') : badge_status(STATUS_EVENT, 'selesai'); ?>
                                            <?php if (!$event['ikut_serta']) echo 'Pendaftaran: ' . badge_status(STATUS_PENDAFTARAN, $event['status_pendaftaran']); ?>
                                        </div>
                                        <div class="event-organizer"><i class="fas fa-user-tie"></i> Diselenggarakan oleh: <?php echo htmlspecialchars($event['nama_panitia']); ?></div>
                                    </div>
                                    <div class="col-md-6 text-md-right actions">
                                        <?php if ($event['sudah_review']): ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" disabled><i class="fas fa-check-circle"></i> Sudah Diulas</button>
                                        <?php elseif ($event['ikut_serta']): ?>
                                            <a href="beri-ulasan.php?event_id=<?php echo $event['event_id']; ?>" class="btn btn-sm btn-warning text-dark"><i class="fas fa-star"></i> Beri Ulasan</a>
                                        <?php endif; ?>

                                        <?php if ($event['sertifikat_tersedia']): ?>
                                            <a href="sertifikat-saya.php#cert_event_<?php echo $event['event_id']; ?>" class="btn btn-sm btn-success"><i class="fas fa-certificate"></i> Lihat Sertifikat</a>
                                        <?php elseif ($event['ikut_serta']): ?>
                                            <button type="button" class="btn btn-sm btn-secondary" disabled><i class="fas fa-times-circle"></i> Sertifikat Belum Ada</button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-folder-open"></i>
                            <p>Anda belum memiliki riwayat event.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
