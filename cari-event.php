<?php
require_once 'php/config.php';
wajib_login('peserta');

$kata_kunci = ambil_teks($_GET, 'q');
$kategori = ambil_teks($_GET, 'kategori');
if (!isset(KATEGORI_EVENT[$kategori])) {
    $kategori = '';
}

// Hanya event yang sudah dipublikasikan dan belum berakhir.
$kondisi = "e.status_event IN ('dipublikasikan', 'berlangsung') AND e.tanggal_selesai_event >= CURDATE()";
$tipe = '';
$param = [];

if ($kata_kunci !== '') {
    $kondisi .= ' AND (e.nama_event LIKE ? OR e.lokasi_event LIKE ? OR p.nama_panitia LIKE ?)';
    $pola = '%' . addcslashes($kata_kunci, '%_\\') . '%';
    $tipe .= 'sss';
    array_push($param, $pola, $pola, $pola);
}
if ($kategori !== '') {
    $kondisi .= ' AND e.kategori_event = ?';
    $tipe .= 's';
    $param[] = $kategori;
}

$total_event = db_angka("SELECT COUNT(*) FROM event e JOIN panitia p ON e.panitia_id = p.panitia_id WHERE $kondisi", $tipe, ...$param);
[$halaman, $total_halaman, $offset] = hitung_halaman($total_event, 9);

$events = db_semua(
    "SELECT e.event_id, e.nama_event, e.deskripsi_event, e.tanggal_mulai_event, e.tanggal_selesai_event, e.lokasi_event,
            e.banner_path, e.status_event, e.batas_pendaftaran, e.kuota_peserta, p.nama_panitia, pe.status_pendaftaran,
            (SELECT COUNT(*) FROM pendaftaran_event x
             WHERE x.event_id = e.event_id AND x.status_pendaftaran IN (" . STATUS_PEMEGANG_KURSI . ")) AS jumlah_terkonfirmasi
     FROM event e
     JOIN panitia p ON e.panitia_id = p.panitia_id
     LEFT JOIN pendaftaran_event pe ON pe.event_id = e.event_id AND pe.peserta_id = ? AND pe.status_pendaftaran <> 'dibatalkan_peserta'
     WHERE $kondisi
     ORDER BY e.tanggal_mulai_event ASC, e.event_id ASC
     LIMIT 9 OFFSET $offset",
    'i' . $tipe, $_SESSION['user_id'], ...$param
);
$sedang_mencari = $kata_kunci !== '' || $kategori !== '';

$judul_halaman = 'Cari Event';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .page-header { background: linear-gradient(135deg, #6f42c1, #d62828); color: #fff; padding: 3rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header h1 { font-weight: 700; font-size: 2.5rem; margin-bottom: 0.5rem; }
        .page-header p { font-size: 1.1rem; opacity: 0.9; }
        .event-card { background-color: #fff; border: 1px solid #e0e0e0; border-radius: 0.5rem; box-shadow: 0 0.125rem 0.35rem rgba(0,0,0,0.06); margin-bottom: 1.5rem; display: flex; flex-direction: column; height: 100%; }
        .event-card:hover { transform: translateY(-5px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.1); }
        .event-card .card-img-top-container { height: 200px; overflow: hidden; border-top-left-radius: 0.5rem; border-top-right-radius: 0.5rem; background-color: #f0f0f0; display:flex; align-items:center; justify-content:center;}
        .event-card .card-img-top { width: 100%; height: 100%; object-fit: cover; }
        .event-card .card-img-top-container .fa-image { font-size: 4rem; color: #ccc; }
        .event-card .card-body { padding: 1.25rem; display: flex; flex-direction: column; flex-grow: 1; }
        .event-card .card-title { font-weight: 600; color: #333; font-size: 1.15rem; margin-bottom: 0.5rem; line-height:1.3; min-height:2.6em; }
        .event-card .card-title a { color: inherit; text-decoration: none; }
        .event-card .card-title a:hover { color: #d62828; }
        .event-card .event-meta { font-size: 0.85rem; color: #666; margin-bottom: 0.75rem; }
        .event-card .event-meta i { margin-right: 0.3rem; }
        .event-card .card-text { font-size: 0.9rem; color: #555; flex-grow: 1; margin-bottom: 1rem; overflow: hidden; text-overflow: ellipsis; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; }
        .event-card .card-actions { padding-top: 1rem; padding-bottom: 1rem; border-top: 1px solid #eee; margin-top:auto; }
        .event-card .btn { font-size: 0.85rem; padding: 0.4rem 0.8rem; font-weight: 500; }
        .event-card .btn-outline-primary { color: #007bff; border-color: #007bff; }
        .event-card .btn-outline-primary:hover { background-color: #007bff; color: #fff; }
        .event-card .btn-success { background-color: #28a745; border-color: #28a745; }
        .event-card .btn-success:hover { background-color: #1e7e34; border-color: #1e7e34; }
        .event-card .btn-info { background-color: #17a2b8; border-color: #17a2b8; color: #fff; }
        .event-card .btn-info:hover { background-color: #138496; border-color: #138496; }
        .empty-state { text-align: center; padding: 3rem 1rem; background-color: #fff; border-radius: 0.5rem; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.05); color: #777; }
        .empty-state i { font-size: 4rem; margin-bottom: 1.5rem; color: #ced4da; }
        .empty-state p { font-size: 1.1rem; margin-bottom: 1.5rem; }
        .page-header { animation: fadeIn 0.5s ease-out forwards; }
        .event-listing .row > .col-lg-4:nth-child(1) .event-card { animation-delay: 0.1s; animation: fadeIn 0.5s ease-out forwards; }
        .event-listing .row > .col-lg-4:nth-child(2) .event-card { animation-delay: 0.2s; animation: fadeIn 0.5s ease-out forwards; }
        .event-listing .row > .col-lg-4:nth-child(3) .event-card { animation-delay: 0.3s; animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header">
            <div class="container">
                <h1>Temukan Event Menarik</h1>
                <p>Jelajahi berbagai seminar, workshop, dan kompetisi di kampus Anda.</p>
            </div>
        </div>

        <div class="container mb-5">
            <form method="GET" action="cari-event.php" class="form-row mb-4">
                <div class="col-md-6 mb-2">
                    <input type="search" class="form-control" name="q" value="<?php echo e($kata_kunci); ?>" placeholder="Cari nama event, lokasi, atau penyelenggara..." aria-label="Kata kunci">
                </div>
                <div class="col-md-3 mb-2">
                    <select name="kategori" class="custom-select" aria-label="Kategori">
                        <option value="">Semua kategori</option>
                        <?php foreach (KATEGORI_EVENT as $nilai => $label): ?>
                            <option value="<?php echo $nilai; ?>" <?php echo $kategori === $nilai ? 'selected' : ''; ?>><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 mb-2 d-flex">
                    <button type="submit" class="btn btn-danger flex-fill"><i class="fas fa-search mr-1"></i> Cari</button>
                    <?php if ($sedang_mencari): ?>
                        <a href="cari-event.php" class="btn btn-outline-secondary ml-2">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <section class="event-listing">
                <div class="row">
                    <?php if (!empty($events)): ?>
                        <?php foreach ($events as $event): ?>
                            <div class="col-lg-4 col-md-6 mb-4 event-card-item">
                                <div class="event-card">
                                    <div class="card-img-top-container">
                                        <?php if (file_ada($event['banner_path'])): ?>
                                            <img src="<?php echo htmlspecialchars($event['banner_path']); ?>" class="card-img-top" alt="Banner <?php echo htmlspecialchars($event['nama_event']); ?>">
                                        <?php else: ?>
                                            <i class="fas fa-image"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body">
                                        <h5 class="card-title"><a href="detail-event.php?id=<?php echo $event['event_id']; ?>"><?php echo htmlspecialchars($event['nama_event']); ?></a></h5>
                                        <div class="event-meta">
                                            <span><i class="fas fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($event['tanggal_mulai_event'])); ?></span>
                                            <?php if (!empty($event['lokasi_event'])): ?>
                                                | <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($event['lokasi_event']); ?></span>
                                            <?php endif; ?>
                                            <br>
                                            <span><i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($event['nama_panitia']); ?></span>
                                        </div>
                                        <p class="card-text"><?php echo e(ringkas($event['deskripsi_event'])); ?></p>
                                    </div>
                                    <div class="card-actions text-center">
                                        <a href="detail-event.php?id=<?php echo $event['event_id']; ?>" class="btn btn-outline-primary mr-2">Lihat Detail</a>
                                        <?php if ($event['status_pendaftaran'] !== null): ?>
                                            <button type="button" class="btn btn-secondary" disabled><?php echo e(STATUS_PENDAFTARAN[$event['status_pendaftaran']][0] ?? 'Sudah Mendaftar'); ?></button>
                                        <?php elseif ($alasan_ditutup = alasan_pendaftaran_ditutup($event)): ?>
                                            <button type="button" class="btn btn-secondary" disabled><?php echo e($alasan_ditutup); ?></button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-success tombol-daftar"
                                                    data-event-id="<?php echo $event['event_id']; ?>"
                                                    data-event-name="<?php echo e($event['nama_event']); ?>">
                                                Daftar Sekarang
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="empty-state">
                                <i class="fas fa-search-minus"></i>
                                <?php if ($sedang_mencari): ?>
                                    <p>Tidak ada event yang cocok dengan pencarian Anda.</p>
                                    <a href="cari-event.php" class="btn btn-outline-secondary">Tampilkan semua event</a>
                                <?php else: ?>
                                    <p>Saat ini tidak ada event yang tersedia.</p>
                                    <p class="small">Silakan cek kembali nanti atau hubungi administrasi kampus.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($events)): ?>
                <?php tampilkan_paginasi($halaman, $total_halaman); ?>
                <?php endif; ?>
            </section>
        </div>
    </main>

<?php include 'includes/modal-status.php'; ?>
<?php include 'includes/footer.php'; ?>
</body>
</html>
