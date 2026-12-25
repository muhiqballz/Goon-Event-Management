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

$rating_summary = db_satu('SELECT COUNT(*) AS total_ulasan, COALESCE(AVG(rating), 0) AS rata_rating FROM ulasan_dan_rating WHERE event_id = ?', 'i', $event_id)
    ?? ['total_ulasan' => 0, 'rata_rating' => 0];
[$halaman, $total_halaman, $offset] = hitung_halaman((int) $rating_summary['total_ulasan'], 10);

$reviews = db_semua(
    "SELECT u.rating, u.isi_ulasan, u.tanggal_ulasan, p.nama_lengkap AS nama_pengulas
     FROM ulasan_dan_rating u
     JOIN peserta p ON u.peserta_id = p.peserta_id
     WHERE u.event_id = ?
     ORDER BY u.tanggal_ulasan DESC, u.ulasan_id DESC
     LIMIT 10 OFFSET $offset",
    'i', $event_id
);

$judul_halaman = 'Ulasan Event: ' . $event['nama_event'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .page-header-custom { background: linear-gradient(135deg, #ffc107, #fd7e14); color: #212529; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; }
        .page-header-custom h1 { font-weight: 700; font-size: 2rem; }
        .page-header-custom .event-name-highlight { font-weight: 400; font-size: 1.5rem; display: block; opacity: 0.9; }
        .review-container { background-color: #ffffff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
        .review-summary { text-align: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid #eee; }
        .review-summary .average-rating { font-size: 2.5rem; font-weight: 700; color: #d62828; }
        .review-summary .star-rating-summary .fa-star, .review-summary .star-rating-summary .fa-star-half-alt, .review-summary .star-rating-summary .far.fa-star { color: #ffc107; font-size: 1.5rem; }
        .review-summary .total-reviews { font-size: 1rem; color: #555; }
        .review-item { border: 1px solid #e9ecef; border-left: 4px solid #007bff; padding: 1.5rem; margin-bottom: 1.5rem; border-radius: 0.35rem; background-color: #fdfdfd; }
        .review-item:last-child { margin-bottom: 0; }
        .review-item .reviewer-info { display: flex; align-items: center; margin-bottom: 0.75rem; }
        .review-item .reviewer-avatar { width: 40px; height: 40px; border-radius: 50%; background-color: #e9ecef; display: flex; align-items: center; justify-content: center; margin-right: 0.75rem; }
        .review-item .reviewer-avatar .fa-user { color: #adb5bd; }
        .review-item .reviewer-name { font-weight: 600; color: #333; font-size: 1rem; }
        .review-item .review-date { font-size: 0.8rem; color: #777; margin-left: auto; }
        .review-item .star-rating .fa-star, .review-item .star-rating .far.fa-star { color: #ffc107; font-size: 0.9rem; margin-right: 2px; }
        .review-item .review-text { font-size: 0.95rem; color: #444; line-height: 1.7; margin-top: 0.5rem; white-space: pre-wrap; }
        .empty-state { text-align: center; padding: 3rem 1rem; color: #777; }
        .empty-state i { font-size: 4rem; margin-bottom: 1.5rem; color: #ced4da; }
        .empty-state p { font-size: 1.1rem; }
        .page-header-custom, .review-container, .review-item { animation: fadeIn 0.5s ease-out forwards; }
        .review-item:nth-child(odd) { animation-delay: 0.1s; }
        .review-item:nth-child(even) { animation-delay: 0.2s; }

        @media (max-width: 768px) {
            .page-header-custom h1 { font-size: 1.8rem; }
            .page-header-custom .event-name-highlight { font-size: 1.3rem; }
            .review-container { padding: 1.5rem; }
            .review-item .reviewer-info { flex-direction: column; align-items: flex-start; }
            .review-item .review-date { margin-left: 0; margin-top: 0.25rem; }
        }
    </style>
</head>
<body>
<?php $menu_aktif = 'event-dikelola.php'; include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header-custom">
            <div class="container">
                <h1><i class="fas fa-star-half-alt mr-2"></i>Ulasan & Rating Event</h1>
                <span class="event-name-highlight"><?php echo e($event['nama_event']); ?></span>
            </div>
        </div>

        <div class="container mb-5">
            <div class="review-container">
                    <section class="review-summary">
                        <div class="average-rating"><?php echo number_format($rating_summary['rata_rating'], 1); ?></div>
                        <div class="star-rating-summary mb-1">
                            <?php
                            $avg_rating = round($rating_summary['rata_rating'] * 2) / 2; // Bulatkan ke 0.5 terdekat
                            for ($i = 1; $i <= 5; $i++) {
                                if ($avg_rating >= $i) {
                                    echo '<i class="fas fa-star"></i>';
                                } elseif ($avg_rating >= $i - 0.5) {
                                    echo '<i class="fas fa-star-half-alt"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>'; // Bintang kosong
                                }
                            }
                            ?>
                        </div>
                        <div class="total-reviews">Berdasarkan <?php echo $rating_summary['total_ulasan']; ?> ulasan</div>
                    </section>

                    <section class="review-list">
                        <h4 class="mb-3" style="font-weight: 500;">Semua Ulasan:</h4>
                        <?php if (!empty($reviews)): ?>
                            <?php foreach ($reviews as $review): ?>
                                <div class="review-item">
                                    <div class="reviewer-info">
                                        <div class="reviewer-avatar"><i class="fas fa-user"></i></div>
                                        <span class="reviewer-name"><?php echo htmlspecialchars($review['nama_pengulas']); ?></span>
                                        <span class="review-date ml-auto"><?php echo date('d M Y', strtotime($review['tanggal_ulasan'])); ?></span>
                                    </div>
                                    <div class="star-rating mb-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <?php if ($i <= $review['rating']): ?>
                                                <i class="fas fa-star"></i>
                                            <?php else: ?>
                                                <i class="far fa-star"></i>
                                            <?php endif; ?>
                                        <?php endfor; ?>
                                    </div>
                                    <p class="review-text"><?php echo nl2br(htmlspecialchars($review['isi_ulasan'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state mt-4">
                                <i class="fas fa-comment-slash"></i>
                                <p>Belum ada ulasan untuk event ini.</p>
                            </div>
                        <?php endif; ?>

                        <?php tampilkan_paginasi($halaman, $total_halaman); ?>
                    </section>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
