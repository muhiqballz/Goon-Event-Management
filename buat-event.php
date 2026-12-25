<?php
require_once 'php/config.php';
wajib_login('panitia');

// Setelah gagal validasi, isian sebelumnya dikembalikan ke form.
$form_errors = $_SESSION['form_errors'] ?? [];
$form_input = ($_SESSION['form_input'] ?? []) + data_event_kosong();
unset($_SESSION['form_errors'], $_SESSION['form_input']);

$judul_halaman = 'Buat Event Baru';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .page-header-form { background: linear-gradient(135deg, #007bff, #0056b3); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header-form h1 { font-weight: 700; font-size: 2.2rem; }
        .form-container { background-color: #ffffff; padding: 2rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); }
        .form-container h4.section-subtitle { font-weight: 600; color: #333; margin-top: 1.5rem; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 2px solid #eee; font-size: 1.2rem; }
        .form-container h4.section-subtitle:first-of-type { margin-top: 0; }
        .form-group label { font-weight: 500; color: #555; font-size: 0.9rem; }
        .form-control, .custom-select, .custom-file-label { border-radius: 0.25rem; border: 1px solid #ced4da; padding: 0.6rem 0.75rem; font-size: 0.95rem; height: calc(1.5em + 1.2rem + 2px); }
        .custom-file-label::after { content: "Pilih File"; background-color: #e9ecef; border-left: inherit; }
        .form-control:focus, .custom-select:focus { border-color: #d62828; box-shadow: 0 0 0 0.2rem rgba(214, 40, 40, 0.25); }
        textarea.form-control { min-height: 120px; height: auto; }
        .form-actions { margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid #eee; text-align: right; }
        .form-actions .btn { font-weight: 500; padding: 0.6rem 1.5rem; }
        .form-actions .btn-primary { background-color: #28a745; border-color: #28a745; }
        .form-actions .btn-primary:hover { background-color: #1e7e34; border-color: #1e7e34; }
        .form-actions .btn-secondary { background-color: #6c757d; border-color: #6c757d; }
        .form-actions .btn-secondary:hover { background-color: #545b62; border-color: #545b62; }
        .page-header-form, .form-container { animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header-form h1 { font-size: 1.8rem; }
            .form-container { padding: 1.5rem; }
            .form-actions { text-align: center; }
            .form-actions .btn { display: block; width: 100%; margin-bottom: 0.5rem; }
            .form-actions .btn:last-child { margin-bottom: 0; }
        }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header-form">
            <div class="container">
                <h1><i class="fas fa-calendar-plus mr-2"></i>Buat Event Baru</h1>
            </div>
        </div>

        <div class="container mb-5">
            <div class="form-container">
                <?php tampilkan_pesan(); ?>
                <form action="php/proses_buat_event.php" method="POST" enctype="multipart/form-data">
                    <?php include 'includes/form-event.php'; ?>

                    <div class="form-actions">
                        <button type="submit" name="action" value="draft" class="btn btn-secondary"><i class="fas fa-save mr-1"></i> Simpan sebagai Draft</button>
                        <button type="submit" name="action" value="publish" class="btn btn-primary"><i class="fas fa-paper-plane mr-1"></i> Publikasikan Event</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
