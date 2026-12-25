<?php
require_once 'php/config.php';
wajib_login('peserta');

$peserta_id = $_SESSION['user_id'];
$event_id = ambil_id($_GET, 'event_id');
$error_message = '';

$event_data = $event_id === null ? null : db_satu(
    'SELECT e.event_id, e.nama_event, e.status_event, e.tanggal_selesai_event, pe.status_pendaftaran
     FROM event e
     JOIN pendaftaran_event pe ON e.event_id = pe.event_id
     WHERE e.event_id = ? AND pe.peserta_id = ?',
    'ii', $event_id, $peserta_id
);

if ($event_data === null) {
    $error_message = 'Event tidak ditemukan atau Anda tidak terdaftar pada event ini.';
} else {
    $error_message = alasan_tidak_bisa_ulas($event_data, $peserta_id) ?? '';
}
$can_review = $error_message === '';

// Isian sebelumnya dikembalikan bila pengiriman gagal divalidasi.
$input = $_SESSION['ulasan_input'] ?? [];
unset($_SESSION['ulasan_input']);

$judul_halaman = 'Beri Ulasan' . ($event_data ? ': ' . $event_data['nama_event'] : '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .page-header { background: linear-gradient(135deg, #ffc107, #fd7e14); color: #212529; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header h1 { font-weight: 700; font-size: 2.2rem; }
        .page-header .event-name-highlight { color: #0056b3; font-style: italic; font-size: 1.5rem; display:block; margin-top:0.5rem;}
        .form-review-container { background-color: #ffffff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
        .rating-stars { display: inline-block; unicode-bidi: bidi-override; direction: rtl; text-align: center; }
        .rating-stars input[type="radio"] { display: none; }
        .rating-stars label { font-size: 2rem; color: #ddd; padding: 5px; cursor: pointer; transition: color 0.2s; }
        .rating-stars input[type="radio"]:checked ~ label, .rating-stars label:hover, .rating-stars label:hover ~ label { color: #ffc107; }
        .rating-stars input[type="radio"]:checked + label { color: #ffc107; }
        .form-group label { font-weight: 500; }
        .btn-submit-review { background-color: #d62828; border-color: #d62828; color:white; font-weight:500;}
        .btn-submit-review:hover { background-color: #b02020; border-color: #a01d1d; }
        .page-header, .form-review-container { animation: fadeIn 0.5s ease-out forwards; }
    </style>
</head>
<body>
<?php $menu_aktif = 'event-saya.php'; include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header">
            <div class="container">
                <h1><i class="fas fa-pencil-alt mr-2"></i>Beri Ulasan</h1>
                <?php if ($event_data): ?>
                    <span class="event-name-highlight">untuk event: <?php echo htmlspecialchars($event_data['nama_event']); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="container mb-5">
            <div class="form-review-container">
                <?php tampilkan_pesan(); ?>

                <?php if ($can_review): ?>
                    <form action="php/proses_ulasan_rating.php" method="POST">
                        <?php echo csrf_input(); ?>
                        <input type="hidden" name="event_id" value="<?php echo $event_id; ?>">

                        <div class="form-group text-center">
                            <label>Rating Anda:</label><br>
                            <div class="rating-stars">
                                <input type="radio" name="rating" id="rs5" value="5" required><label for="rs5" title="Sangat Baik"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" id="rs4" value="4"><label for="rs4" title="Baik"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" id="rs3" value="3"><label for="rs3" title="Cukup"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" id="rs2" value="2"><label for="rs2" title="Kurang"><i class="fas fa-star"></i></label>
                                <input type="radio" name="rating" id="rs1" value="1"><label for="rs1" title="Buruk"><i class="fas fa-star"></i></label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="ulasan_teks">Ulasan Anda:</label>
                            <textarea class="form-control" id="ulasan_teks" name="ulasan_teks" rows="5" placeholder="Bagikan pengalaman Anda mengenai event ini..." maxlength="2000" required><?php echo e($input['ulasan_teks'] ?? ''); ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-submit-review btn-block"><i class="fas fa-paper-plane mr-1"></i> Kirim Ulasan</button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        <p><?php echo e($error_message); ?></p>
                        <a href="event-saya.php" class="alert-link">Kembali ke Event Saya</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
