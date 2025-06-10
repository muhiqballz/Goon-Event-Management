<?php
session_start(); // Mulai sesi di paling atas


$input_data = $_SESSION['registration_input'] ?? [];
$errors = $_SESSION['registration_errors'] ?? [];
$success_message = $_SESSION['registration_success'] ?? ''; 


unset($_SESSION['registration_input']);
unset($_SESSION['registration_errors']);
unset($_SESSION['registration_success']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Go-On</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f7f9;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 15px;
        }

        .auth-container {
            width: 100%;
            max-width: 450px; /* Sedikit lebih lebar untuk form registrasi */
        }

        .auth-card {
            background-color: #ffffff;
            padding: 20px 30px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            border: 1px solid #e0e0e0;
            border-top: 5px solid #dc3545; /* Warna merah */
        }

        .auth-card .text-center:first-child {
            margin-bottom: 1rem !important;
        }

        .auth-card .logo {
            max-width: 120px;
            margin-bottom: 0.75rem !important;
            display: block; 
            margin-left: auto; 
            margin-right: auto; 
            height: auto; 
        }

        .auth-card h3 {
            color: #333;
            font-weight: 600;
            margin-bottom: 0.5rem;
            font-size: 1.5rem;
        }

        .auth-card p.text-muted {
            margin-bottom: 0.75rem;
        }
         .auth-card .text-center p {
            margin-bottom: 0.5rem;
        }

        .auth-card form .form-group {
            margin-bottom: 0.75rem;
        }
        .btn-primary { 
            background-color: #dc3545;
            border-color: #dc3545;
            padding: 8px 15px;
            font-weight: 500;
            margin-top: 0.5rem; 
            margin-bottom: 0.75rem; 
        }

        .btn-primary:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }

        .auth-card form .text-center.mt-3 {
            margin-top: 0.75rem !important;
        }

        .auth-card form hr {
            margin-top: 1rem;
            margin-bottom: 0.75rem;
        }

        .btn-outline-danger { 
            border-color: #dc3545;
            color: #dc3545;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 8px 15px;
            margin-bottom: 0.75rem !important;
        }
        .btn-outline-danger:hover {
            background-color: #dc3545;
            color: #fff;
        }
        .btn-outline-danger img {
            margin-right: 8px;
            width: 16px;
            height: 16px;
        }

        .auth-card a {
            color: #dc3545;
        }
        .auth-card a:hover {
            color: #c82333;
            text-decoration: none;
        }

        .form-control:focus {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }
        .alert ul {
            margin-bottom: 0;
            padding-left: 20px;
        }

        @media (max-width: 576px) {
            .auth-card {
                padding: 15px 20px;
            }
            .auth-card h3 {
                font-size: 1.3rem;
            }
            .btn-primary, .btn-outline-danger {
                padding: 6px 12px;
                font-size: 0.9rem;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="text-center mb-4">
                <img src="logo transparan.png" alt="Go-On Logo" class="logo mb-3">
                <h3>Buat Akun Go-On</h3>
                <p class="text-muted">Bergabunglah untuk menemukan dan membuat event kampus.</p>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <strong>Oops! Terjadi kesalahan:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_message)): /* Untuk jaga-jaga jika redirect gagal dan pesan sukses perlu ditampilkan di sini */ ?>
                <div class="alert alert-success" role="alert">
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            
            <form id="registerForm" action="php/proses_register.php" method="POST">
                <div class="form-group">
                    <label for="fullName">Nama Lengkap</label>
                    <input type="text" class="form-control" id="fullName" name="fullName" placeholder="Masukkan nama lengkap Anda" value="<?php echo htmlspecialchars($input_data['fullName'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="Masukkan email Anda" value="<?php echo htmlspecialchars($input_data['email'] ?? ''); ?>" required>
                </div>
                <div class="form-group">
                    <label for="phoneNumber">Nomor Telepon (Opsional)</label>
                    <input type="tel" class="form-control" id="phoneNumber" name="phoneNumber" placeholder="Contoh: 08123456789" value="<?php echo htmlspecialchars($input_data['phoneNumber'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Buat password (minimal 6 karakter)" required>
                </div>
                <div class="form-group">
                    <label for="confirmPassword">Konfirmasi Password</label>
                    <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" placeholder="Konfirmasi password Anda" required>
                </div>
                <div class="form-group">
                    <label for="userRole">Daftar Sebagai</label>
                    <select class="form-control" id="userRole" name="userRole" required>
                        <option value="" disabled <?php echo empty($input_data['userRole']) ? 'selected' : ''; ?>>Pilih peran Anda...</option>
                        <option value="peserta" <?php echo (isset($input_data['userRole']) && $input_data['userRole'] == 'peserta') ? 'selected' : ''; ?>>Mahasiswa (Peserta)</option>
                        <option value="panitia" <?php echo (isset($input_data['userRole']) && $input_data['userRole'] == 'panitia') ? 'selected' : ''; ?>>Panitia Penyelenggara</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Daftar</button>
                <hr>
                 <p class="text-center text-muted">Atau daftar dengan:</p>
                <button type="button" class="btn btn-outline-danger btn-block mb-2">
                    <img src="https://img.icons8.com/color/16/000000/google-logo.png" alt="Google"/> Daftar dengan Google
                </button>
                <div class="text-center mt-3">
                    <p>Sudah punya akun? <a href="login.php">Masuk di sini</a></p> </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.5.4/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>