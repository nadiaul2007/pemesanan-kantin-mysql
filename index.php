<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$pageTitle = 'Beranda';

// Ambil daftar produk dari database
$products = get_products();

// Panggil header
require __DIR__ . '/partials/header.php';
?>

<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">♡ KANTIN KAMPUS ONLINE</span>

        <h1>
            Jajan enak,<br>
            <em>nggak pakai antre.</em>
        </h1>

        <p>
            Pilih menu favoritmu, pesan dari mana saja,
            lalu ambil saat sudah siap.
        </p>

        <a class="btn btn-primary" href="menu.php">
            Lihat menu <span>→</span>
        </a>
    </div>

    <div class="hero-art">
        <div class="sun"></div>
        <div class="plate">🍜</div>
        <span class="float f1">♡</span>
        <span class="float f2">✦</span>

        <div class="art-note">
            fresh & yummy<br>
            <b>every day!</b>
        </div>
    </div>
</section>

<div class="section-heading">
    <div>
        <span class="eyebrow">DARI DAPUR KANTIN</span>
        <h2>Menu favorit hari ini</h2>
    </div>

    <a class="text-link" href="menu.php">
        Lihat semua menu →
    </a>
</div>

<div class="product-grid">

    <?php foreach (array_slice($products, 0, 4) as $p): ?>

        <article class="product-card">

            <div class="product-emoji">
                <?= e($p['emoji']) ?>
            </div>

            <div class="product-info">

                <span class="tag">
                    <?= e($p['category']) ?>
                </span>

                <h3>
                    <?= e($p['name']) ?>
                </h3>

                <p>
                    <?= e($p['description']) ?>
                </p>

                <div class="product-bottom">

                    <strong>
                        <?= rupiah($p['price']) ?>
                    </strong>

                    <a class="mini-btn" href="menu.php">
                        Pesan +
                    </a>

                </div>
            </div>

        </article>

    <?php endforeach; ?>

</div>

<section class="promo">

    <div>
        <span class="eyebrow">GOOD FOOD, GOOD MOOD</span>

        <h2>Isi perut, lanjutkan mimpi! ✿</h2>

        <p>
            Pesan makanan favoritmu dengan praktis.
        </p>
    </div>

    <a class="btn btn-light" href="menu.php">
        Mulai pesan →
    </a>

</section>

<?php
// Panggil footer
require __DIR__ . '/partials/footer.php';
?>
