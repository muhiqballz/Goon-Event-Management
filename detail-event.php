<?php
require_once 'php/config.php';
wajib_login();

$is_peserta = $_SESSION['user_role'] === 'peserta';
$user_id = $_SESSION['user_id'];

$event_id = ambil_id($_GET, 'id');
$event_data = null;
$status_pendaftaran = null;

if ($event_id !== null) {
    $event_data = db_satu(
        "SELECT e.*, p.nama_panitia,
                (SELECT COUNT(*) FROM pendaftaran_event x
                 WHERE x.event_id = e.event_id AND x.status_pendaftaran IN (" . STATUS_PEMEGANG_KURSI . ")) AS jumlah_terkonfirmasi
         FROM event e
         JOIN panitia p ON e.panitia_id = p.panitia_id
         WHERE e.event_id = ?",
        'i', $event_id
    );
}

if ($event_data !== null) {
    if ($is_peserta) {
        $pendaftaran = db_satu('SELECT status_pendaftaran FROM pendaftaran_event WHERE event_id = ? AND peserta_id = ?', 'ii', $event_id, $user_id);
        $status_pendaftaran = $pendaftaran['status_pendaftaran'] ?? null;
    }

    // Event yang belum/tidak lagi dipublikasikan hanya terlihat oleh panitia pemiliknya
    // dan oleh peserta yang sudah pernah mendaftar (mis. dibuka dari riwayat event).
    $terbuka_umum = in_array($event_data['status_event'], ['dipublikasikan', 'berlangsung'], true);
    $pemilik = !$is_peserta && (int) $event_data['panitia_id'] === (int) $user_id;
    $pernah_daftar = $status_pendaftaran !== null && $event_data['status_event'] !== 'draft';
    if (!$terbuka_umum && !$pemilik && !$pernah_daftar) {
        $event_data = null;
    }
}

$alasan_ditutup = $event_data ? alasan_pendaftaran_ditutup($event_data) : null;
if ($event_data === null) {
    http_response_code(404);
}

$judul_halaman = $event_data ? $event_data['nama_event'] : 'Event Tidak Ditemukan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .event-banner-container { height: 400px; background-size: cover; background-position: center; position: relative; color: #fff; display: flex; align-items: flex-end; padding: 2rem 2rem calc(2rem + 50px); border-radius: 0 0 .5rem .5rem; background-color: #333; }
        .event-banner-container::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(to top, rgba(0,0,0,0.7) 20%, rgba(0,0,0,0.1) 100%); border-radius: 0 0 .5rem .5rem; }
        .event-banner-container .event-title-main { font-size: 2.8rem; font-weight: 700; text-shadow: 2px 2px 4px rgba(0,0,0,0.5); position: relative; z-index: 1; }
        .event-detail-content { background-color: #fff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); margin-top: -50px; position: relative; z-index: 2; }
        .event-meta-icons { list-style: none; padding-left: 0; margin-bottom: 1.5rem; }
        .event-meta-icons li { font-size: 0.95rem; color: #555; margin-bottom: 0.6rem; }
        .event-meta-icons li i { color: #d62828; margin-right: 0.75rem; width: 20px; text-align: center; }
        .event-description h3, .event-sidebar-section h5 { font-weight: 600; color: #333; margin-top: 2rem; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #d62828; display: table; font-size: 1.3rem;}
        .event-sidebar-section h5 { font-size: 1.1rem; margin: 0 auto 1rem; border-bottom-width: 1px; }
        .event-description p, .event-description ul, .event-description ol { margin-bottom: 1rem; color: #444; font-size: 0.95rem; }
        .event-description ul, .event-description ol { padding-left: 1.5rem; }
        .event-registration .badge { font-size: 0.9rem; padding: 0.5em 0.75em; }
        .event-registration .btn-success { background-color: #28a745; border-color: #28a745; font-weight: 500; padding: 0.6rem 1.5rem; }
        .event-registration .btn-success:hover { background-color: #1e7e34; border-color: #1e7e34; transform: translateY(-2px); }
        .event-registration .btn-secondary[disabled] { cursor: not-allowed; }
        .event-registration .btn-info { background-color: #17a2b8; border-color: #17a2b8; color: #fff; }
        .event-registration .btn-info:hover { background-color: #138496; border-color: #138496; }
        .event-registration .btn-warning { background-color: #ffc107; border-color: #ffc107; color: #212529; }
        .event-registration .btn-warning:hover { background-color: #e0a800; border-color: #e0a800; }
        .event-banner-container, .event-detail-content { animation: fadeIn 0.6s ease-out forwards; }

        @media (max-width: 768px) {
            .event-banner-container { height: 300px; padding: 1.5rem 1.5rem calc(1.5rem + 30px); }
            .event-banner-container .event-title-main { font-size: 2rem; }
            .event-detail-content { margin-top: -30px; padding: 1.5rem; }
            .event-description h3, .event-sidebar-section h5 { font-size: 1.2rem; }
        }
        .event-banner-container { background-image: linear-gradient(135deg, #6f42c1, #d62828); }
    </style>
</head>
<body>
<?php $menu_aktif = $is_peserta ? 'cari-event.php' : 'event-dikelola.php'; include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-3">
        <?php if ($event_data): ?>
            <section class="event-banner-container" <?php if (file_ada($event_data['banner_path'])): ?>style="background-image: url('<?php echo e($event_data['banner_path']); ?>');"<?php endif; ?>>
                <div class="container">
                    <h1 class="event-title-main"><?php echo htmlspecialchars($event_data['nama_event']); ?></h1>
                </div>
            </section>

            <div class="container">
                <div class="event-detail-content">
                    <?php tampilkan_pesan(); ?>

                    <div class="row">
                        <div class="col-lg-8">
                            <section class="event-meta-info mb-4">
                                <ul class="event-meta-icons">
                                    <li><i class="fas fa-calendar-alt"></i> <strong>Tanggal:</strong> <?php echo date('d M Y', strtotime($event_data['tanggal_mulai_event'])); ?> <?php if($event_data['tanggal_mulai_event'] != $event_data['tanggal_selesai_event'] && !empty($event_data['tanggal_selesai_event'])) { echo " - " . date('d M Y', strtotime($event_data['tanggal_selesai_event'])); } ?></li>
                                    <li><i class="fas fa-clock"></i> <strong>Waktu:</strong> <?php echo date('H:i', strtotime($event_data['waktu_mulai_event'])); ?> - <?php echo date('H:i', strtotime($event_data['waktu_selesai_event'])); ?> WIB</li>
                                    <li><i class="fas fa-map-marker-alt"></i> <strong>Lokasi:</strong> <?php echo htmlspecialchars($event_data['lokasi_event']); ?></li>
                                    <li><i class="fas fa-user-tie"></i> <strong>Penyelenggara:</strong> <?php echo htmlspecialchars($event_data['nama_panitia']); ?></li>
                                    <?php if (!empty($event_data['target_audiens'])): ?>
                                        <li><i class="fas fa-users"></i> <strong>Terbuka Untuk:</strong> <?php echo htmlspecialchars($event_data['target_audiens']); ?></li>
                                    <?php endif; ?>
                                    <?php if (!empty($event_data['kategori_event'])): ?>
                                        <li><i class="fas fa-tag"></i> <strong>Kategori:</strong> <?php echo e(KATEGORI_EVENT[$event_data['kategori_event']] ?? ucfirst($event_data['kategori_event'])); ?></li>
                                    <?php endif; ?>
                                </ul>
                            </section>

                            <section class="event-description">
                                <h3>Deskripsi Event</h3>
                                <?php echo nl2br(htmlspecialchars($event_data['deskripsi_event'])); ?>

                                <?php if (!empty($event_data['pembicara'])): ?>
                                    <h5 class="mt-4">Pembicara / Bintang Tamu:</h5>
                                    <p><?php echo nl2br(htmlspecialchars($event_data['pembicara'])); ?></p>
                                <?php endif; ?>

                                <?php if (!empty($event_data['agenda'])): ?>
                                    <h5 class="mt-4">Agenda Acara:</h5>
                                    <div style="white-space: pre-wrap; font-size: 0.9rem; background-color: #f8f9fa; padding: 10px; border-radius: 4px;"><?php echo htmlspecialchars($event_data['agenda']); ?></div>
                                <?php endif; ?>
                            </section>
                        </div>

                        <div class="col-lg-4">
                            <aside class="event-sidebar">
                                <section class="event-registration card shadow-sm">
                                    <div class="card-body">
                                        <h5 class="card-title text-center mb-3 event-sidebar-section">Registrasi Event</h5>
                                        <?php if (isset($event_data['harga_tiket']) && $event_data['harga_tiket'] > 0): ?>
                                            <p class="text-center"><strong style="font-size: 1.5rem; color: #d62828;">Rp <?php echo number_format($event_data['harga_tiket'], 0, ',', '.'); ?></strong></p>
                                        <?php else: ?>
                                            <p class="text-center"><span class="badge badge-success p-2">GRATIS</span></p>
                                        <?php endif; ?>

                                        <?php if (isset($event_data['kuota_peserta']) && $event_data['kuota_peserta'] > 0): ?>
                                        <p class="text-center text-muted small">
                                            Sisa kuota: <strong><?php echo max(0, $event_data['kuota_peserta'] - $event_data['jumlah_terkonfirmasi']); ?></strong> dari <?php echo (int) $event_data['kuota_peserta']; ?> peserta
                                        </p>
                                        <?php endif; ?>

                                        <?php if ($is_peserta): // Tombol daftar hanya untuk peserta ?>
                                            <?php if ($status_pendaftaran !== null && $status_pendaftaran !== 'dibatalkan_peserta'): ?>
                                                <p class="text-center mt-3 mb-0">Status pendaftaran Anda:<br><?php echo badge_status(STATUS_PENDAFTARAN, $status_pendaftaran); ?></p>
                                            <?php elseif ($alasan_ditutup): ?>
                                                <button type="button" class="btn btn-secondary btn-block btn-lg mt-3" disabled><?php echo e($alasan_ditutup); ?></button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-success btn-block btn-lg mt-3 tombol-daftar"
                                                        data-event-id="<?php echo $event_data['event_id']; ?>"
                                                        data-event-name="<?php echo e($event_data['nama_event']); ?>">
                                                    <i class="fas fa-edit mr-2"></i>Daftar Sekarang
                                                </button>
                                            <?php endif; ?>
                                            <?php if (!empty($event_data['batas_pendaftaran'])): ?>
                                            <p class="text-center small mt-2">Pendaftaran ditutup pada: <?php echo date('d M Y', strtotime($event_data['batas_pendaftaran'])); ?></p>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </section>

                                <?php if (!empty($event_data['narahubung_nama']) || !empty($event_data['narahubung_email']) || !empty($event_data['narahubung_telepon'])): ?>
                                <section class="event-organizer card shadow-sm mt-4">
                                    <div class="card-body">
                                        <h5 class="card-title text-center mb-3 event-sidebar-section">Informasi Kontak</h5>
                                        <ul class="list-unstyled small">
                                            <?php if (!empty($event_data['narahubung_nama'])): ?>
                                                <li><i class="fas fa-user mr-2"></i> <?php echo htmlspecialchars($event_data['narahubung_nama']); ?></li>
                                            <?php endif; ?>
                                            <?php if (!empty($event_data['narahubung_telepon'])): ?>
                                                <li><i class="fas fa-phone mr-2"></i> <?php echo htmlspecialchars($event_data['narahubung_telepon']); ?></li>
                                            <?php endif; ?>
                                            <?php if (!empty($event_data['narahubung_email'])): ?>
                                                <li><i class="fas fa-envelope mr-2"></i> <?php echo htmlspecialchars($event_data['narahubung_email']); ?></li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </section>
                                <?php endif; ?>
                            </aside>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="container">
                <div class="alert alert-danger mt-4" role="alert">
                    <h4 class="alert-heading">Event Tidak Ditemukan!</h4>
                    <p>Event ini tidak ada atau tidak tersedia untuk Anda.</p>
                    <hr>
                    <p class="mb-0">Silakan kembali ke <a href="<?php echo $is_peserta ? 'cari-event.php' : 'event-dikelola.php'; ?>" class="alert-link">daftar event</a>.</p>
                </div>
            </div>
        <?php endif; ?>
    </main>

<?php include 'includes/modal-status.php'; ?>
<?php include 'includes/footer.php'; ?>
</body>
</html>
