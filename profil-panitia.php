<?php
require_once 'php/config.php';
wajib_login('panitia');

$profil = db_satu('SELECT nama_panitia AS nama, email, no_telepon, foto_profil_path FROM panitia WHERE panitia_id = ?', 'i', $_SESSION['user_id']);
if ($profil === null) {
    // Akun sudah tidak ada di database; akhiri sesi.
    alihkan('php/proses_logout.php');
}

// Setelah gagal validasi, isian sebelumnya dikembalikan ke form.
$errors = $_SESSION['profil_errors'] ?? [];
$input = $_SESSION['profil_input'] ?? [];
unset($_SESSION['profil_errors'], $_SESSION['profil_input']);

$judul_halaman = 'Profil Panitia';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<?php include 'includes/head.php'; ?>
    <style>
        .page-header-profile { background: linear-gradient(135deg, #6f42c1, #9a67ea); color: #fff; padding: 2.5rem 1.5rem; margin-bottom: 2.5rem; border-radius: 0 0 .5rem .5rem; text-align: center; }
        .page-header-profile h1 { font-weight: 700; font-size: 2.2rem; }
        .profile-container { background-color: #ffffff; padding: 2.5rem; border-radius: 0.5rem; box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.05); margin-top: 1rem; }
        .profile-container h2.main-title { font-weight: 600; color: #333; margin-bottom: 2rem; text-align: center; position: relative; padding-bottom: 0.5rem; }
        .profile-container h2.main-title::after { content: ''; position: absolute; bottom: 0; left: 50%; transform: translateX(-50%); width: 60px; height: 3px; background-color: #d62828; border-radius: 2px; }
        .profile-container h5.section-subtitle { font-weight: 500; color: #333; margin-top: 1.5rem; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid #eee; font-size: 1.1rem; }
        .profile-container .form-group label { font-weight: 500; color: #555; font-size: 0.9rem; }
        .profile-container .form-control { border-radius: 0.25rem; border: 1px solid #ced4da; padding: 0.6rem 0.75rem; font-size: 0.95rem; }
        .profile-container .form-control:focus { border-color: #d62828; box-shadow: 0 0 0 0.2rem rgba(214, 40, 40, 0.25); }
        .profile-section-divider { margin-top: 2.5rem; margin-bottom: 2rem; border-top: 1px solid #eee; }
        .profile-picture-section { text-align: center; margin-bottom: 2rem; }
        .profile-picture-placeholder { width: 150px; height: 150px; background-color: #e9ecef; border-radius: 50%; margin: 0 auto 1rem auto; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 3px solid #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .profile-picture-placeholder img { width: 100%; height: 100%; object-fit: cover; }
        .profile-picture-placeholder .fa-user-shield { font-size: 5rem; color: #adb5bd; }
        .custom-file-label::after { content: "Pilih File"; }
        .profile-container .btn-primary { background-color: #d62828; border-color: #d62828; padding: 0.6rem 1.5rem; font-size: 0.95rem; font-weight: 500; border-radius: 0.25rem; }
        .profile-container .btn-primary:hover { background-color: #b02020; border-color: #a01d1d; transform: translateY(-2px); }
        .form-text.text-muted { font-size: 0.8rem; }
        .page-header-profile, .profile-container { animation: fadeIn 0.5s ease-out forwards; }

        @media (max-width: 768px) {
            .page-header-profile h1 { font-size: 1.8rem; }
            .profile-container { padding: 1.5rem; margin-top: 1rem; }
            .profile-picture-placeholder { width: 120px; height: 120px; }
            .profile-picture-placeholder .fa-user-shield { font-size: 4rem; }
        }
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

    <main role="main" class="mt-5 pt-5">
        <div class="page-header-profile">
            <div class="container">
                <h1><i class="fas fa-id-badge mr-2"></i>Profil Panitia</h1>
            </div>
        </div>

        <div class="container mb-5">
            <div class="profile-container">
                <h2 class="main-title">Edit Informasi Profil Panitia/Organisasi</h2>

                <?php tampilkan_pesan(); ?>
                <?php if ($errors): ?>
                    <div class="alert alert-danger" role="alert">
                        <strong>Gagal memperbarui profil:</strong>
                        <ul>
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="profile-picture-section">
                    <div class="profile-picture-placeholder">
                        <?php if (file_ada($profil['foto_profil_path'])): ?>
                            <img src="<?php echo e($profil['foto_profil_path']); ?>" alt="Foto Profil Panitia">
                        <?php else: ?>
                            <i class="fas fa-user-shield"></i>
                        <?php endif; ?>
                    </div>
                     <div class="custom-file d-inline-block" style="max-width: 300px;">
                         <input type="file" class="custom-file-input" id="fotoProfilPanitia" name="foto_profil" accept=".jpg,.jpeg,.png" form="panitiaProfileForm">
                         <label class="custom-file-label" for="fotoProfilPanitia">Pilih foto/logo baru...</label>
                    </div>
                    <small class="form-text text-muted mt-1">Ukuran maks. 1MB. Format: JPG, PNG.</small>
                </div>

                <form id="panitiaProfileForm" action="php/proses_update_profil.php" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_input(); ?>
                    <h5 class="section-subtitle">Informasi Panitia/Organisasi</h5>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="panitiaFullName">Nama Lengkap Panitia/Organisasi</label>
                                <input type="text" class="form-control" id="panitiaFullName" name="nama" maxlength="255" value="<?php echo e($input['nama'] ?? $profil['nama']); ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="panitiaEmail">Email</label>
                                <input type="email" class="form-control" id="panitiaEmail" name="panitiaEmail" value="<?php echo e($profil['email']); ?>" readonly>
                                <small class="form-text text-muted">Email digunakan untuk login dan tidak dapat diubah.</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="panitiaPhoneNumber">Nomor Telepon (Narahubung Umum Panitia)</label>
                                <input type="tel" class="form-control" id="panitiaPhoneNumber" name="no_telepon" maxlength="20" value="<?php echo e($input['no_telepon'] ?? $profil['no_telepon']); ?>" placeholder="Masukkan nomor telepon">
                            </div>
                        </div>
                    </div>

                    <hr class="profile-section-divider">

                    <h5 class="section-subtitle">Ubah Password Akun Panitia</h5>
                    <div class="row">
                        <div class="col-md-12">
                            <div class="form-group">
                                <label for="currentPassword">Password Saat Ini</label>
                                <input type="password" class="form-control" id="currentPassword" name="currentPassword" autocomplete="current-password" placeholder="Masukkan password saat ini">
                                <small class="form-text text-muted">Kosongkan jika tidak ingin mengubah password.</small>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="newPassword">Password Baru</label>
                                <input type="password" class="form-control" id="newPassword" name="newPassword" autocomplete="new-password" placeholder="Masukkan password baru (minimal 6 karakter)">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="confirmNewPassword">Konfirmasi Password Baru</label>
                                <input type="password" class="form-control" id="confirmNewPassword" name="confirmNewPassword" autocomplete="new-password" placeholder="Konfirmasi password baru">
                            </div>
                        </div>
                    </div>

                    <div class="text-right mt-4">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-2"></i>Simpan Perubahan Profil</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
