<?php
require_once 'php/config.php';
wajib_login('panitia');

$panitia_id = $_SESSION['user_id'];

$event_id = ambil_id($_GET, 'event_id');
$event = $event_id === null ? null : db_satu('SELECT nama_event, status_event, tanggal_mulai_event FROM event WHERE event_id = ? AND panitia_id = ?', 'ii', $event_id, $panitia_id);
if ($event === null) {
    set_pesan('Event tidak ditemukan atau Anda tidak memiliki hak akses untuk event ini.', 'danger');
    alihkan('event-dikelola.php');
}

$participants = db_semua(
    "SELECT pe.pendaftaran_id, pe.status_pendaftaran, p.nama_lengkap, p.email, p.no_telepon, pe.tanggal_pendaftaran
     FROM pendaftaran_event pe
     JOIN peserta p ON pe.peserta_id = p.peserta_id
     WHERE pe.event_id = ? AND pe.status_pendaftaran IN (" . STATUS_PEMEGANG_KURSI . ")
     ORDER BY pe.tanggal_pendaftaran ASC",
    'i', $event_id
);

$jumlah_status = array_count_values(array_column($participants, 'status_pendaftaran'));
$alasan_kehadiran = alasan_tidak_bisa_catat_kehadiran($event);

$judul_halaman = 'Daftar Peserta: ' . $event['nama_event'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .page-header-custom { background: linear-gradient(135deg, #17a2b8, #138496); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; }
        .page-header-custom h1 { font-weight: 700; font-size: 2rem; }
        .page-header-custom .event-name-highlight { font-weight: 400; font-size: 1.5rem; display: block; opacity: 0.9; }
        .participant-list-container { background-color: #ffffff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
        .participant-list-container .table-responsive { margin-top: 1.5rem; }
        .participant-list-container th { font-weight: 600; font-size: 0.9rem; background-color: #f8f9fa; white-space: nowrap;}
        .participant-list-container td { font-size: 0.9rem; vertical-align: middle; }
        .participant-list-container .badge { font-size: 0.8rem; padding: 0.4em 0.6em; }
        .participant-list-container .btn-export { background-color: #28a745; border-color: #28a745; color: white; font-weight: 500; }
        .participant-list-container .btn-export:hover { background-color: #1e7e34; border-color: #1e7e34; }
        .participant-list-container .form-control-sm { font-size: 0.9rem; }
        .page-header-custom, .participant-list-container { animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header-custom h1 { font-size: 1.8rem; }
            .page-header-custom .event-name-highlight { font-size: 1.3rem; }
            .participant-list-container { padding: 1.5rem; }
            .participant-list-container .row > div { margin-bottom: 10px; }
            .participant-list-container .text-md-right { text-align: left !important; }
        }
    </style>
</head>
<body>
<?php $menu_aktif = 'event-dikelola.php'; include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header-custom">
            <div class="container">
                <h1><i class="fas fa-users mr-2"></i>Daftar Peserta</h1>
                <span class="event-name-highlight">Event: <?php echo e($event['nama_event']); ?></span>
            </div>
        </div>

        <div class="container mb-5">
            <div class="participant-list-container">
                    <div class="row mb-3 align-items-center">
                        <div class="col-md-4">
                            <h5>Total Peserta Terkonfirmasi: <span class="badge badge-primary"><?php echo count($participants); ?></span></h5>
                        </div>
                        <div class="col-md-5">
                            <input type="text" class="form-control form-control-sm" id="searchParticipant" placeholder="Cari peserta (nama, email)..." aria-label="Cari peserta">
                        </div>
                        <div class="col-md-3 text-md-right mt-2 mt-md-0">
                            <a href="php/proses_export_peserta.php?event_id=<?php echo $event_id; ?>" class="btn btn-sm btn-export"><i class="fas fa-file-excel mr-1"></i> Export ke Excel</a>
                        </div>
                    </div>

                    <?php if ($participants): ?>
                        <p class="mb-2">
                            Hadir: <strong id="jumlahHadir"><?php echo $jumlah_status['hadir'] ?? 0; ?></strong> &middot;
                            Tidak hadir: <strong id="jumlahTidakHadir"><?php echo $jumlah_status['tidak_hadir'] ?? 0; ?></strong> &middot;
                            Belum dicatat: <strong id="jumlahBelum"><?php echo $jumlah_status['terkonfirmasi'] ?? 0; ?></strong>
                        </p>
                        <p class="text-muted small mb-0">
                            <?php echo e($alasan_kehadiran ?? 'Klik Hadir atau Tidak Hadir untuk mencatat; klik pilihan yang sedang aktif untuk mengosongkannya. Peserta yang ditandai "Tidak Hadir" tidak bisa menerima sertifikat atau memberi ulasan.'); ?>
                        </p>
                    <?php endif; ?>

                    <div class="table-responsive">
                        <table class="table table-hover table-striped">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Nama Lengkap</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">No. Telepon</th>
                                    <th scope="col">Tgl. Daftar</th>
                                    <th scope="col">Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody id="participantTableBody">
                                <?php if (!empty($participants)): ?>
                                    <?php $nomor = 1; ?>
                                    <?php foreach ($participants as $participant): ?>
                                        <tr data-peserta>
                                            <th scope="row"><?php echo $nomor++; ?></th>
                                            <td><?php echo htmlspecialchars($participant['nama_lengkap']); ?></td>
                                            <td><?php echo htmlspecialchars($participant['email']); ?></td>
                                            <td><?php echo htmlspecialchars($participant['no_telepon'] ?: '-'); ?></td>
                                            <td><?php echo date('d M Y, H:i', strtotime($participant['tanggal_pendaftaran'])); ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm text-nowrap" role="group" aria-label="Kehadiran <?php echo e($participant['nama_lengkap']); ?>">
                                                    <?php foreach (['hadir' => ['Hadir', 'btn-outline-success'], 'tidak_hadir' => ['Tidak Hadir', 'btn-outline-danger']] as $nilai => [$label, $kelas]): ?>
                                                        <?php $aktif = $participant['status_pendaftaran'] === $nilai; ?>
                                                        <button type="button" class="btn <?php echo $kelas . ($aktif ? ' active' : ''); ?> tombol-kehadiran" data-pendaftaran-id="<?php echo $participant['pendaftaran_id']; ?>" data-status="<?php echo $nilai; ?>" aria-pressed="<?php echo $aktif ? 'true' : 'false'; ?>" <?php echo $alasan_kehadiran !== null ? 'disabled' : ''; ?>><?php echo $label; ?></button>
                                                    <?php endforeach; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="barisTidakDitemukan" hidden>
                                        <td colspan="6" class="text-center">Tidak ada peserta yang cocok dengan pencarian.</td>
                                    </tr>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Belum ada peserta terkonfirmasi untuk event ini.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

            </div>
        </div>
    </main>

<?php include 'includes/modal-status.php'; ?>
<?php include 'includes/footer.php'; ?>
</body>
</html>
