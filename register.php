<?php
require_once 'php/config.php';
if (sudah_login()) {
    alihkan(halaman_beranda());
}

$errors = $_SESSION['registration_errors'] ?? [];
$input = ($_SESSION['registration_input'] ?? []) + ['fullName' => '', 'email' => '', 'phoneNumber' => '', 'userRole' => ''];
unset($_SESSION['registration_errors'], $_SESSION['registration_input']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Go-On</title>
    <link rel="icon" type="image/png" href="Logo%20Transparan.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <div class="auth-container lebar">
        <div class="auth-card">
            <div class="text-center mb-4">
                <img src="Logo%20Transparan.png" alt="Logo Go-On" class="logo mb-3">
                <h3>Buat Akun Go-On</h3>
                <p class="text-muted">Bergabunglah untuk menemukan dan membuat event kampus.</p>
            </div>

            <?php tampilkan_pesan(); ?>
            <?php if ($errors): ?>
                <div class="alert alert-danger" role="alert">
                    <strong>Registrasi belum berhasil:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form id="registerForm" action="php/proses_register.php" method="POST">
                <?php echo csrf_input(); ?>
                <div class="form-group">
                    <label for="fullName">Nama Lengkap</label>
                    <input type="text" class="form-control" id="fullName" name="fullName" maxlength="255" autocomplete="name" placeholder="Masukkan nama lengkap Anda" value="<?php echo e($input['fullName']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" autocomplete="username" placeholder="Masukkan email Anda" value="<?php echo e($input['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phoneNumber">Nomor Telepon (Opsional)</label>
                    <input type="tel" class="form-control" id="phoneNumber" name="phoneNumber" maxlength="20" autocomplete="tel" placeholder="Contoh: 08123456789" value="<?php echo e($input['phoneNumber']); ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" minlength="6" autocomplete="new-password" placeholder="Buat password (minimal 6 karakter)" required>
                </div>
                <div class="form-group">
                    <label for="confirmPassword">Konfirmasi Password</label>
                    <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" minlength="6" autocomplete="new-password" placeholder="Konfirmasi password Anda" required>
                </div>
                <div class="form-group">
                    <label for="userRole">Daftar Sebagai</label>
                    <select class="form-control" id="userRole" name="userRole" required>
                        <option value="" disabled <?php echo $input['userRole'] === '' ? 'selected' : ''; ?>>Pilih peran Anda...</option>
                        <option value="peserta" <?php echo $input['userRole'] === 'peserta' ? 'selected' : ''; ?>>Mahasiswa (Peserta)</option>
                        <option value="panitia" <?php echo $input['userRole'] === 'panitia' ? 'selected' : ''; ?>>Panitia Penyelenggara</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Daftar</button>
                <hr>
                <div class="text-center mt-3">
                    <p>Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
