<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Beranda';
$products = get_products();

// Ambil produk pertama yang memiliki foto untuk banner utama.
$heroProduct = null;

foreach ($products as $product) {
    if (!empty($product['image_url'])) {
        $heroProduct = $product;
        break;
    }
}

require __DIR__ . '/partials/header.php';
?>

<!-- HERO SECTION -->
<section class="hero hero-modern">

    <div class="hero-copy">

        <span class="eyebrow">
            ♡ KANTINKITA · CAMPUS FOOD
        </span>

        <h1>
            Waktunya makan
            <em>enak dan praktis!</em>
        </h1>

        <p>
            Temukan makanan favoritmu, pesan secara online,
            dan nikmati tanpa perlu antre panjang di kantin.
        </p>

        <div class="hero-actions">
            <a class="btn btn-primary" href="menu.php">
                Mulai Pesan <span>→</span>
            </a>

            <a class="hero-secondary-link" href="menu.php">
                Jelajahi Menu
            </a>
        </div>

        <div class="hero-features">
            <span>♡ Praktis</span>
            <span>✦ Banyak Pilihan</span>
            <span>✓ Mudah Dipesan</span>
        </div>

    </div>

    <div class="hero-art hero-food-art">

        <div class="hero-decoration hero-decoration-one"></div>
        <div class="hero-decoration hero-decoration-two"></div>

        <?php if ($heroProduct): ?>

            <div class="hero-food-card">

                <span class="hero-food-label">
                    ✨ PILIHAN KANTIN KITA
                </span>

                <img
                    src="<?= e($heroProduct['image_url']) ?>"
                    alt="<?= e($heroProduct['name']) ?>"
                >

                <div class="hero-food-caption">
                    <div>
                        <small>Rekomendasi menu</small>
                        <h3><?= e($heroProduct['name']) ?></h3>
                    </div>

                    <strong>
                        <?= rupiah($heroProduct['price']) ?>
                    </strong>
                </div>

            </div>

        <?php else: ?>

            <div class="hero-food-card hero-food-fallback">
                <span>🍜</span>
                <h3>Menu lezat menantimu!</h3>
                <p>Pilih makanan favoritmu hari ini.</p>
            </div>

        <?php endif; ?>

        <div class="hero-floating-note">
            <span>♡</span>
            <div>
                <strong>Good Food</strong>
                <small>Good Mood!</small>
            </div>
        </div>

    </div>

</section>


<!-- KEUNGGULAN KANTINKITA -->
<section class="benefit-strip">

    <div class="benefit-item">
        <span class="benefit-icon">♡</span>
        <div>
            <strong>Pesan Praktis</strong>
            <small>Tinggal pilih menu</small>
        </div>
    </div>

    <div class="benefit-item">
        <span class="benefit-icon">✦</span>
        <div>
            <strong>Banyak Pilihan</strong>
            <small>Makanan dan minuman</small>
        </div>
    </div>

    <div class="benefit-item">
        <span class="benefit-icon">✓</span>
        <div>
            <strong>Mudah Digunakan</strong>
            <small>Pesan dari mana saja</small>
        </div>
    </div>

</section>


<!-- KATEGORI MENU -->
<section class="category-section">

    <div class="section-heading">
        <div>
            <span class="eyebrow">PILIH SESUKAMU</span>
            <h2>Mau makan apa hari ini?</h2>
            <p class="section-subtitle">
                Temukan pilihan menu yang cocok untuk menemani harimu.
            </p>
        </div>
    </div>

    <div class="category-list">

        <a href="menu.php" class="category-card">
            <span>🍚</span>
            <strong>Makanan</strong>
            <small>Menu mengenyangkan</small>
        </a>

        <a href="menu.php" class="category-card">
            <span>🍜</span>
            <strong>Mie & Bakso</strong>
            <small>Hangat dan nikmat</small>
        </a>

        <a href="menu.php" class="category-card">
            <span>🍟</span>
            <strong>Snack</strong>
            <small>Camilan favorit</small>
        </a>

        <a href="menu.php" class="category-card">
            <span>🥤</span>
            <strong>Minuman</strong>
            <small>Segar setiap saat</small>
        </a>

    </div>

</section>


<!-- MENU FAVORIT -->
<section class="favorite-section">

    <div class="section-heading">

        <div>
            <span class="eyebrow">DARI DAPUR KANTINKITA</span>
            <h2>Favorit hari ini <span>♡</span></h2>
            <p class="section-subtitle">
                Pilihan lezat untuk menemani aktivitas kampusmu.
            </p>
        </div>

        <a class="text-link" href="menu.php">
            Lihat semua menu →
        </a>

    </div>


    <div class="product-grid">

        <?php foreach (array_slice($products, 0, 4) as $p): ?>

            <article class="product-card">

                <div class="product-visual">

                    <?php if (!empty($p['image_url'])): ?>

                        <img
                            class="product-photo"
                            src="<?= e($p['image_url']) ?>"
                            alt="<?= e($p['name']) ?>"
                            loading="lazy"
                        >

                    <?php else: ?>

                        <span class="product-emoji">
                            <?= e($p['emoji']) ?>
                        </span>

                    <?php endif; ?>

                    <span class="favorite-label">
                        ♡ Favorit
                    </span>

                </div>


                <div class="product-info">

                    <span class="tag">
                        <?= e($p['category']) ?>
                    </span>

                    <h3><?= e($p['name']) ?></h3>

                    <p><?= e($p['description']) ?></p>

                    <div class="product-bottom">

                        <strong>
                            <?= rupiah($p['price']) ?>
                        </strong>

                        <a class="mini-btn" href="menu.php">
                            + Pesan
                        </a>

                    </div>

                </div>

            </article>

        <?php endforeach; ?>

    </div>


    <div class="all-menu-action">
        <a class="btn btn-primary" href="menu.php">
            Jelajahi Semua Menu <span>→</span>
        </a>
    </div>

</section>


<!-- PROMO / AJAKAN PESAN -->
<section class="promo promo-modern">

    <div class="promo-decoration">✿</div>

    <div>
        <span class="eyebrow">GOOD FOOD, GOOD MOOD</span>

        <h2>
            Kuliah semangat,
            <br>
            perut jangan sampai kosong!
        </h2>

        <p>
            Yuk, pilih makanan favoritmu dan pesan
            dengan lebih praktis bersama KantinKita.
        </p>
    </div>

    <a class="btn btn-light" href="menu.php">
        Mulai Pesan Sekarang →
    </a>

</section>


<?php require __DIR__ . '/partials/footer.php'; ?>
