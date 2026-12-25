<?php
require_once 'php/config.php';
if (sudah_login()) {
    alihkan(halaman_beranda());
}

$login_error = $_SESSION['login_error'] ?? '';
$registration_success = $_SESSION['registration_success'] ?? '';
$email = $_SESSION['login_email'] ?? '';
unset($_SESSION['login_error'], $_SESSION['registration_success'], $_SESSION['login_email']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Go-On</title>
    <link rel="icon" type="image/png" href="Logo%20Transparan.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="text-center mb-4">
                <img src="Logo%20Transparan.png" alt="Logo Go-On" class="logo mb-3">
                <h3>Masuk ke Go-On</h3>
                <p class="text-muted">Kelola dan ikuti event kampus dengan mudah.</p>
            </div>

            <?php tampilkan_pesan(); ?>
            <?php if ($login_error !== ''): ?>
                <div class="alert alert-danger" role="alert"><?php echo e($login_error); ?></div>
            <?php endif; ?>
            <?php if ($registration_success !== ''): ?>
                <div class="alert alert-success" role="alert"><?php echo e($registration_success); ?></div>
            <?php endif; ?>

            <form id="loginForm" action="php/proses_login.php" method="POST">
                <?php echo csrf_input(); ?>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" autocomplete="username" placeholder="Masukkan email Anda" value="<?php echo e($email); ?>" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" placeholder="Masukkan password Anda" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
                <hr>
                <div class="text-center mt-3">
                    <p>Belum punya akun? <a href="register.php">Daftar Sekarang</a></p>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/jquery@3.5.1/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
