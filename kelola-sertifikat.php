<?php
require_once 'php/config.php';
wajib_login('panitia');

$panitia_id = $_SESSION['user_id'];

$event_id = ambil_id($_GET, 'event_id');
$event = $event_id === null ? null : db_satu('SELECT nama_event FROM event WHERE event_id = ? AND panitia_id = ?', 'ii', $event_id, $panitia_id);
if ($event === null) {
    set_pesan('Event tidak ditemukan atau Anda tidak memiliki hak akses untuk event ini.', 'danger');
    alihkan('event-dikelola.php');
}

$participants_certs = db_semua(
    "SELECT p.peserta_id, p.nama_lengkap, p.email,
            s.sertifikat_id, s.file_path, s.status_unduh AS status_sertifikat_peserta, s.nama_sertifikat
     FROM pendaftaran_event pe
     JOIN peserta p ON pe.peserta_id = p.peserta_id
     LEFT JOIN sertifikat_digital s ON pe.event_id = s.event_id AND pe.peserta_id = s.peserta_id
     WHERE pe.event_id = ? AND pe.status_pendaftaran IN ('terkonfirmasi', 'hadir')
     ORDER BY p.nama_lengkap ASC",
    'i', $event_id
);

$judul_halaman = 'Kelola Sertifikat: ' . $event['nama_event'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .page-header-custom { background: linear-gradient(135deg, #28a745, #20c997); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; }
        .page-header-custom h1 { font-weight: 700; font-size: 2rem; }
        .page-header-custom .event-name-highlight { font-weight: 400; font-size: 1.5rem; display: block; opacity: 0.9; }
        .certificate-management-container { background-color: #ffffff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
        .participant-certificate-list th { font-weight: 600; font-size: 0.85rem; background-color: #f8f9fa; white-space:nowrap; }
        .participant-certificate-list td { font-size: 0.85rem; vertical-align: middle; }
        .participant-certificate-list .badge { font-size: 0.75rem; padding: 0.4em 0.6em; }
        .participant-certificate-list .action-buttons .btn-sm { margin-right: 0.2rem; margin-bottom: 0.2rem; padding: 0.25rem 0.5rem; font-size:0.75rem; }
        .participant-certificate-list .custom-file-input-sm ~ .custom-file-label { height: calc(1.5em + .5rem + 2px); padding: .25rem .5rem; font-size: .75rem; line-height: 1.5; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;}
        .participant-certificate-list .custom-file-input-sm ~ .custom-file-label::after { content: "Pilih"; height: calc(1.5em + .5rem); padding: .25rem .5rem; font-size: .75rem; line-height: 1.5; }
        .upload-form-group { margin-bottom:0; }
        .page-header-custom, .certificate-management-container { animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header-custom h1 { font-size: 1.8rem; }
            .page-header-custom .event-name-highlight { font-size: 1.3rem; }
            .certificate-management-container { padding: 1.5rem; }
            .participant-certificate-list .action-buttons .btn-sm { display: inline-block; margin-bottom: 0.5rem; }
        }
    </style>
</head>
<body>
<?php $menu_aktif = 'event-dikelola.php'; include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header-custom">
            <div class="container">
                <h1><i class="fas fa-award mr-2"></i>Kelola Sertifikat Event</h1>
                <span class="event-name-highlight">Event: <?php echo e($event['nama_event']); ?></span>
            </div>
        </div>

        <div class="container mb-5">
            <div class="certificate-management-container">
                <?php tampilkan_pesan(); ?>
                    <h4 class="mb-3" style="font-weight: 500;">Daftar Peserta & Status Sertifikat</h4>
                    <p class="small text-muted">Kelola sertifikat untuk masing-masing peserta yang telah mengikuti event ini. Format: PDF, JPG, atau PNG, maksimal 5MB.</p>

                    <div class="table-responsive participant-certificate-list mt-4">
                        <table class="table table-hover table-bordered">
                            <thead class="thead-light">
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Nama Peserta</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Status Sertifikat</th>
                                    <th scope="col" class="text-center" style="min-width: 320px;">Aksi Sertifikat</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($participants_certs)): ?>
                                    <?php $nomor = 1; ?>
                                    <?php foreach ($participants_certs as $pc): ?>
                                        <tr>
                                            <th scope="row"><?php echo $nomor++; ?></th>
                                            <td><?php echo htmlspecialchars($pc['nama_lengkap']); ?></td>
                                            <td><?php echo htmlspecialchars($pc['email']); ?></td>
                                            <td>
                                                <?php
                                                $status_sertifikat_text = "Belum Ada";
                                                $status_sertifikat_badge = "badge-light border";
                                                if ($pc['sertifikat_id']) {
                                                    if ($pc['status_sertifikat_peserta'] == 'siap_diunduh') {
                                                        $status_sertifikat_text = "Siap Diunduh";
                                                        $status_sertifikat_badge = "badge-success";
                                                    } else if ($pc['status_sertifikat_peserta'] == 'sudah_diunduh_panitia_saja') { // Ini status dari DB Anda
                                                        $status_sertifikat_text = "Draft/Terunggah (Panitia)";
                                                        $status_sertifikat_badge = "badge-info";
                                                    } else { // Jika ada status lain
                                                        $status_sertifikat_text = ucfirst(str_replace('_', ' ', $pc['status_sertifikat_peserta']));
                                                        $status_sertifikat_badge = "badge-secondary";
                                                    }
                                                }
                                                ?>
                                                <span class="badge <?php echo $status_sertifikat_badge; ?>"><?php echo $status_sertifikat_text; ?></span>
                                            </td>
                                            <td class="text-center action-buttons">
                                                <?php if (!$pc['sertifikat_id']): ?>
                                                    <form action="php/proses_upload_sertifikat_individu.php" method="POST" enctype="multipart/form-data" class="d-inline-block upload-form-group align-middle">
                                                        <?php echo csrf_input(); ?>
                                                        <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">
                                                        <input type="hidden" name="peserta_id" value="<?php echo $pc['peserta_id']; ?>">
                                                        <div class="custom-file custom-file-input-sm d-inline-block" style="max-width: 160px; vertical-align: middle;">
                                                            <input type="file" class="custom-file-input custom-file-input-sm" id="certFile_<?php echo $event_id; ?>_<?php echo $pc['peserta_id']; ?>" name="sertifikat_file" accept=".pdf,.jpg,.jpeg,.png" required>
                                                            <label class="custom-file-label text-left" for="certFile_<?php echo $event_id; ?>_<?php echo $pc['peserta_id']; ?>">Pilih file...</label>
                                                        </div>
                                                        <button type="submit" class="btn btn-sm btn-primary ml-1" title="Upload & Siapkan Sertifikat"><i class="fas fa-upload"></i> Upload</button>
                                                    </form>
                                                <?php else: ?>
                                                    <?php if (file_ada($pc['file_path'])): ?>
                                                    <a href="<?php echo htmlspecialchars(trim($pc['file_path'])); ?>" class="btn btn-sm btn-outline-secondary" title="Lihat Sertifikat (<?php echo htmlspecialchars($pc['nama_sertifikat']); ?>)" target="_blank"><i class="fas fa-eye"></i></a>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-sm btn-outline-warning" disabled title="File Sertifikat Tidak Ditemukan"><i class="fas fa-exclamation-triangle"></i> File Hilang</button>
                                                    <?php endif; ?>

                                                    <?php if ($pc['status_sertifikat_peserta'] != 'siap_diunduh'): ?>
                                                        <form action="php/proses_update_status_sertifikat.php" method="POST" class="d-inline">
                                                            <?php echo csrf_input(); ?>
                                                            <input type="hidden" name="sertifikat_id" value="<?php echo $pc['sertifikat_id']; ?>">
                                                            <input type="hidden" name="status" value="siap_diunduh">
                                                            <button type="submit" class="btn btn-sm btn-success" title="Tandai Siap Diunduh"><i class="fas fa-check-circle"></i> Siap Unduh</button>
                                                        </form>
                                                    <?php else: ?>
                                                         <button type="button" class="btn btn-sm btn-outline-success" disabled title="Sudah Siap Diunduh"><i class="fas fa-check-double"></i> Siap</button>
                                                    <?php endif; ?>
                                                    <form action="php/proses_hapus_sertifikat.php" method="POST" class="d-inline" data-konfirmasi="Hapus sertifikat untuk <?php echo e($pc['nama_lengkap']); ?>? Aksi ini tidak dapat dibatalkan.">
                                                        <?php echo csrf_input(); ?>
                                                        <input type="hidden" name="sertifikat_id" value="<?php echo $pc['sertifikat_id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Sertifikat" aria-label="Hapus Sertifikat"><i class="fas fa-trash-alt"></i></button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center">Belum ada peserta yang terdaftar (atau memenuhi syarat) untuk mendapatkan sertifikat di event ini.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
