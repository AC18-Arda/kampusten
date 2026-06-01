<footer class="site-footer mt-5">
    <div class="container py-4">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="brand-logo mb-2">
                    <span class="logo-mark">K</span>
                    <span class="logo-text">Kampüsten</span>
                </div>
                <p class="text-muted small mb-0">
                    Üniversite öğrencileri ve akademisyenler için kampüs içi alım-satım ve
                    yardımlaşma ağı. Sadece <strong>.edu.tr</strong> uzantılı e-postalarla
                    kayıt mümkündür.
                </p>
            </div>
            <div class="col-6 col-md-2">
                <h6 class="footer-title">Keşfet</h6>
                <ul class="list-unstyled small">
                    <li><a href="<?= APP_URL ?>/ilanlar.php">Tüm ilanlar</a></li>
                    <li><a href="<?= APP_URL ?>/ilanlar.php?kategori=1">Ders kitapları</a></li>
                    <li><a href="<?= APP_URL ?>/ilanlar.php?kategori=3">Laptop &amp; tablet</a></li>
                    <li><a href="<?= APP_URL ?>/ai-asistan.php">AI Asistan</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-2">
                <h6 class="footer-title">Hesap</h6>
                <ul class="list-unstyled small">
                    <li><a href="<?= APP_URL ?>/giris.php">Giriş yap</a></li>
                    <li><a href="<?= APP_URL ?>/kayit.php">Kayıt ol</a></li>
                    <li><a href="<?= APP_URL ?>/ilan-ekle.php">İlan ver</a></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h6 class="footer-title">Güvenli alışveriş ipuçları</h6>
                <ul class="list-unstyled small text-muted mb-0">
                    <li><i class="bi bi-check2 text-success me-1"></i> Ürünü mümkünse kampüste teslim alın.</li>
                    <li><i class="bi bi-check2 text-success me-1"></i> Şüpheli ilanları bildirin.</li>
                    <li><i class="bi bi-check2 text-success me-1"></i> Ödemeyi ürünü gördükten sonra yapın.</li>
                </ul>
            </div>
        </div>
        <hr class="my-4">
        <div class="d-md-flex justify-content-between align-items-center small text-muted">
            <div>&copy; <?= date('Y') ?> Kampüsten. Tüm hakları saklıdır.</div>
            <div>Memduh Emir YAVUZ & Arda CANBAZ</div>
        </div>
    </div>
</footer>