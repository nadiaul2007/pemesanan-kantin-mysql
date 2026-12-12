<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Menu';

$products = get_products();
$allProducts = $products;

$categories = array_values(array_unique(array_column($products, 'category')));
$totalProducts = count($allProducts);

$active = $_GET['kategori'] ?? 'Semua';

if ($active !== 'Semua') {
    $products = array_values(array_filter(
        $products,
        fn($p) => $p['category'] === $active
    ));
}

require __DIR__ . '/partials/header.php';
?>

<!-- MENU HERO BARU -->
<section class="kk-menu-hero">

    <div class="kk-menu-hero-left">

        <div class="kk-menu-kicker">
            <span>✦</span>
            THE TASTE OF CAMPUS
            <span>✦</span>
        </div>

        <h1>
            Hari ini mau<br>
            makan <em>apa?</em>
        </h1>

        <p class="kk-menu-description">
            Temukan hidangan favoritmu, mulai dari makanan
            lezat hingga minuman menyegarkan. Semuanya siap
            menemani keseruan harimu di kampus.
        </p>

        <div class="kk-menu-hero-bottom">
            <span class="kk-menu-heart">♡</span>
            <span>Enak, praktis, dan ramah di kantong.</span>
        </div>

        <a href="#pilihan-menu" class="kk-menu-explore">
            Jelajahi Menu <span>↓</span>
        </a>

    </div>

    <div class="kk-menu-hero-right">

        <div class="kk-menu-orbit kk-orbit-one"></div>
        <div class="kk-menu-orbit kk-orbit-two"></div>

        <div class="kk-menu-food-circle">
            <span class="kk-food-main">🍜</span>
            <span class="kk-food-sparkle sparkle-one">✦</span>
            <span class="kk-food-sparkle sparkle-two">♡</span>
            <span class="kk-food-sparkle sparkle-three">✿</span>
        </div>

        <div class="kk-food-note kk-food-note-top">
            <span>♡</span>
            Fresh & Delicious
        </div>

        <div class="kk-food-note kk-food-note-bottom">
            <span>✦</span>
            Made for your day
        </div>

    </div>

    <div class="kk-menu-hero-decoration">K</div>

</section>


<!-- KATEGORI MENU -->
<section class="kk-menu-category" id="pilihan-menu">

    <div class="kk-category-heading">

        <div>
            <span class="kk-section-label">FIND YOUR FAVORITE</span>
            <h2>Pilih kesukaanmu <span>♡</span></h2>
            <p>Ada banyak pilihan lezat untuk menemani harimu.</p>
        </div>

        <div class="kk-menu-counter">
            <span class="kk-counter-icon">✿</span>
            <div>
                <strong><?= $totalProducts ?></strong>
                <small>Menu pilihan</small>
            </div>
        </div>

    </div>


    <div class="kk-category-panel">

        <div class="kk-category-panel-title">
            <span>Jelajahi berdasarkan kategori</span>
            <span class="kk-category-sparkle">✦</span>
        </div>

        <div class="kk-category-list">

            <a
                href="menu.php"
                class="kk-category-chip <?= $active === 'Semua' ? 'selected' : '' ?>"
            >
                <span class="kk-category-icon">♡</span>
                <span>Semua Menu</span>
                <?php if ($active === 'Semua'): ?>
                    <span class="kk-category-check">✓</span>
                <?php endif; ?>
            </a>

            <?php foreach ($categories as $c): ?>

                <?php
                $categoryName = strtolower($c);
                $categoryIcon = '🍽️';

                if (strpos($categoryName, 'minuman') !== false) {
                    $categoryIcon = '🥤';
                } elseif (strpos($categoryName, 'snack') !== false) {
                    $categoryIcon = '🍟';
                } elseif (
                    strpos($categoryName, 'mie') !== false ||
                    strpos($categoryName, 'bakso') !== false
                ) {
                    $categoryIcon = '🍜';
                } elseif (
                    strpos($categoryName, 'makanan') !== false
                ) {
                    $categoryIcon = '🍛';
                }
                ?>

                <a
                    href="?kategori=<?= urlencode($c) ?>"
                    class="kk-category-chip <?= $active === $c ? 'selected' : '' ?>"
                >
                    <span class="kk-category-icon"><?= $categoryIcon ?></span>
                    <span><?= e($c) ?></span>

                    <?php if ($active === $c): ?>
                        <span class="kk-category-check">✓</span>
                    <?php endif; ?>
                </a>

            <?php endforeach; ?>

        </div>

    </div>

</section>


<!-- DAFTAR PRODUK: TETAP DIPERTAHANKAN -->
<section class="menu-products-section">

    <div class="menu-result-heading">
        <h2>
            <?= $active === 'Semua' ? 'Semua Menu' : e($active) ?>
            <span>♡</span>
        </h2>

        <p>
            Pilihan lezat dengan harga ramah kantong.
        </p>
    </div>


    <?php if (empty($products)): ?>

        <div class="menu-empty">
            <span>🍽️</span>
            <h3>Menu belum tersedia</h3>
            <p>Silakan pilih kategori lainnya.</p>
            <a href="menu.php" class="btn btn-primary">
                Lihat Semua Menu →
            </a>
        </div>

    <?php else: ?>

        <div class="product-grid menu-grid">

            <?php foreach ($products as $p): ?>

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

                        <span class="menu-product-label">
                            ♡ Tersedia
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

                            <form method="post" action="cart.php">

                                <input
                                    type="hidden"
                                    name="action"
                                    value="add"
                                >

                                <input
                                    type="hidden"
                                    name="product_id"
                                    value="<?= (int)$p['id'] ?>"
                                >

                                <button type="submit" class="mini-btn">
                                    + Tambah
                                </button>

                            </form>

                        </div>

                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</section>


<?php require __DIR__ . '/partials/footer.php'; ?>
