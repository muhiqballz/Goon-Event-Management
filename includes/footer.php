<?php /* Footer bersama + pemuatan JavaScript. Memakai $nav_menu dari navbar.php. */ ?>
    <footer class="footer pt-5 pb-3">
        <div class="container text-md-left">
            <div class="row">
                <div class="col-md-4 mx-auto my-md-4 mt-4 mb-1">
                    <h5>Go-On</h5>
                    <p>Platform manajemen event kampus yang membantu Anda menemukan, mendaftar, dan mengelola partisipasi dalam berbagai acara dengan lebih efisien dan menyenangkan.</p>
                </div>
                <div class="col-md-3 mx-auto my-md-4 mt-4 mb-1">
                    <h5><?php echo $nav_panitia ? 'Panitia' : 'Cepat Akses'; ?></h5>
                    <ul class="list-unstyled">
                        <?php foreach ($nav_menu as $nav_url => $nav_label): ?>
                            <li><a href="<?php echo $nav_url; ?>"><?php echo $nav_label; ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="col-md-3 mx-auto my-md-4 mt-4 mb-1">
                    <h5>Hubungi Kami</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt mr-2"></i> Bekasi, Jawa Barat</li>
                        <li><i class="fas fa-envelope mr-2"></i> info@go-on.com</li>
                        <li><i class="fas fa-phone mr-2"></i> +62 812 3456 7890</li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="footer-copyright text-center">
            &copy; <?php echo date('Y'); ?> <a href="<?php echo halaman_beranda(); ?>">Go-On Platform</a>. Dibuat dengan <i class="fas fa-heart text-danger"></i> untuk Edukasi.
        </div>
    </footer>

<?php include __DIR__ . '/scripts.php'; ?>
