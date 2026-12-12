<?php
$isAdminPage = strpos(
    str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? ''),
    '/admin/'
) !== false;
?>

<?php if (!$isAdminPage): ?>

<footer class="kk-footer">

    <div class="kk-footer-top">

        <div class="kk-footer-brand-area">

            <a href="index.php" class="kk-footer-brand">
                <span class="kk-footer-logo">♡</span>

                <span>
                    <strong>Kantin<span>Kita.</span></strong>
                    <small>CAMPUS FOOD CORNER</small>
                </span>
            </a>

            <p>
                Teman terbaik untuk mengisi energi di tengah
                kesibukan kuliah. Pilih makanan favoritmu,
                pesan dengan mudah, dan nikmati harimu!
            </p>

            <div class="kk-footer-love">
                <span>♡</span> Good food, happy day!
            </div>

        </div>

        <div class="kk-footer-links">

            <h3>Jelajahi</h3>

            <a href="index.php">Beranda</a>
            <a href="menu.php">Lihat Menu</a>
            <a href="orders.php">Pesanan Saya</a>
            <a href="cart.php">Keranjang</a>

        </div>

        <div class="kk-footer-links">

            <h3>Kenapa KantinKita?</h3>

            <span>✦ Praktis untuk pesan makanan</span>
            <span>✦ Pilihan menu beragam</span>
            <span>✦ Harga ramah mahasiswa</span>
            <span>✦ Teman aktivitas kampus</span>

        </div>

        <div class="kk-footer-decoration">

            <div class="kk-footer-circle">
                <span>🍓</span>
            </div>

            <span class="kk-footer-sparkle">✦</span>
            <span class="kk-footer-heart">♡</span>

            <p>A little happiness<br>in every bite.</p>

        </div>

    </div>

    <div class="kk-footer-bottom">

        <span>
            © <?= date('Y') ?> KantinKita. All rights reserved.
        </span>

        <span class="kk-footer-bottom-center">
            Made with <span>♥</span> for campus life
        </span>

        <a href="index.php">
            Back to top ↑
        </a>

    </div>

</footer>

<?php endif; ?>

<script src="/KantinKita/assets/app.js"></script>

</body>
</html>
