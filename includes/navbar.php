<?php
// Navbar bersama; menu menyesuaikan peran pengguna.
// Set $menu_aktif (nama file) sebelum include bila halaman berada di bawah menu lain,
// mis. lihat-peserta.php menandai event-dikelola.php sebagai aktif.
$menu_aktif = $menu_aktif ?? basename($_SERVER['SCRIPT_NAME']);
$nav_panitia = $_SESSION['user_role'] === 'panitia';
$nav_menu = $nav_panitia
    ? ['dashboard-panitia.php' => 'Dashboard', 'buat-event.php' => 'Buat Event Baru', 'event-dikelola.php' => 'Event Saya']
    : ['index.php' => 'Dashboard', 'cari-event.php' => 'Cari Event', 'event-saya.php' => 'Event Saya', 'sertifikat-saya.php' => 'Sertifikat Saya'];
$nav_profil = $nav_panitia ? 'profil-panitia.php' : 'profil-saya.php';
?>
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand" href="<?php echo halaman_beranda(); ?>">
                <img src="Logo%20Transparan.png" alt="Go-On" id="navbarLogo">
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarUtama" aria-controls="navbarUtama" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarUtama">
                <ul class="navbar-nav mr-auto">
                    <?php foreach ($nav_menu as $nav_url => $nav_label): ?>
                        <li class="nav-item <?php echo $menu_aktif === $nav_url ? 'active' : ''; ?>">
                            <a class="nav-link" href="<?php echo $nav_url; ?>"<?php echo $menu_aktif === $nav_url ? ' aria-current="page"' : ''; ?>><?php echo $nav_label; ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarUserDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <i class="fas <?php echo $nav_panitia ? 'fa-user-shield' : 'fa-user-circle'; ?> mr-1"></i>
                            <span><?php echo e($_SESSION['user_nama']); ?></span>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarUserDropdown">
                            <a class="dropdown-item <?php echo $menu_aktif === $nav_profil ? 'active' : ''; ?>" href="<?php echo $nav_profil; ?>"><?php echo $nav_panitia ? 'Profil Panitia' : 'Profil Saya'; ?></a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item" href="php/proses_logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
