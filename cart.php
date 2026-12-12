<?php
require_once __DIR__ . '/config.php';

/* ==================================
   PROSES KERANJANG
================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    if ($action === 'add') {

        $id = (int)($_POST['product_id'] ?? 0);

        $s = db()->prepare(
            'SELECT id FROM products WHERE id = ? AND available = 1'
        );

        $s->execute([$id]);

        if ($s->fetch()) {
            $_SESSION['cart'][$id] =
                ($_SESSION['cart'][$id] ?? 0) + 1;

            flash('Menu berhasil ditambahkan ke keranjang!');
        }

    }

    if ($action === 'update') {

        foreach (($_POST['qty'] ?? []) as $id => $qty) {

            $id = (int)$id;
            $qty = (int)$qty;

            if ($qty <= 0) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id] = min(99, $qty);
            }

        }

        flash('Keranjang berhasil diperbarui.');
    }

    redirect('cart.php');
}


/* ==================================
   AMBIL DATA KERANJANG
================================== */

$pageTitle = 'Keranjang';

$items = [];
$total = 0;

foreach ($_SESSION['cart'] ?? [] as $id => $qty) {

    $s = db()->prepare('SELECT * FROM products WHERE id = ?');
    $s->execute([$id]);

    if ($p = $s->fetch()) {

        $p['qty'] = $qty;
        $p['subtotal'] = $qty * $p['price'];

        $items[] = $p;
        $total += $p['subtotal'];

    }

}

require __DIR__ . '/partials/header.php';
?>


<!-- HEADER KERANJANG -->

<section class="cart-hero">

    <div>
        <span class="eyebrow">♡ PESANAN FAVORITMU</span>

        <h1>Keranjang <em>Belanja</em></h1>

        <p>
            Sedikit lagi makanan favoritmu siap menemani
            aktivitas kampusmu.
        </p>
    </div>

    <div class="cart-hero-icon">
        🛍️
        <span>♡</span>
    </div>

</section>


<?php if (!$items): ?>

    <!-- KERANJANG KOSONG -->

    <section class="cart-empty-card">

        <div class="cart-empty-illustration">
            🛍️
            <span>♡</span>
        </div>

        <span class="eyebrow">KERANJANG MASIH KOSONG</span>

        <h2>Belum ada makanan nih!</h2>

        <p>
            Yuk, cari makanan dan minuman favoritmu
            sebelum kembali beraktivitas.
        </p>

        <a href="menu.php" class="btn btn-primary">
            🍜 Cari Makanan →
        </a>

    </section>


<?php else: ?>


    <!-- ISI KERANJANG -->

    <section class="cart-content">

        <div class="cart-main">

            <div class="cart-section-title">

                <div>
                    <span class="eyebrow">PESANAN KAMU</span>
                    <h2>Menu pilihanmu ♡</h2>
                </div>

                <span class="cart-item-badge">
                    <?= cart_count() ?> item
                </span>

            </div>


            <form method="post">

                <input
                    type="hidden"
                    name="action"
                    value="update"
                >


                <?php foreach ($items as $it): ?>

                    <article class="cart-product-card">

                        <div class="cart-product-image">

                            <?php if (!empty($it['image_url'])): ?>

                                <img
                                    src="<?= e($it['image_url']) ?>"
                                    alt="<?= e($it['name']) ?>"
                                >

                            <?php else: ?>

                                <span>
                                    <?= e($it['emoji']) ?>
                                </span>

                            <?php endif; ?>

                        </div>


                        <div class="cart-product-details">

                            <span class="tag">
                                <?= e($it['category']) ?>
                            </span>

                            <h3><?= e($it['name']) ?></h3>

                            <p>
                                <?= e($it['description']) ?>
                            </p>

                            <strong class="cart-product-price">
                                <?= rupiah($it['price']) ?>
                            </strong>

                        </div>


                        <div class="cart-product-quantity">

                            <label for="qty-<?= (int)$it['id'] ?>">
                                Jumlah
                            </label>

                            <input
                                id="qty-<?= (int)$it['id'] ?>"
                                type="number"
                                min="0"
                                max="99"
                                name="qty[<?= (int)$it['id'] ?>]"
                                value="<?= (int)$it['qty'] ?>"
                            >

                            <small>
                                0 = hapus menu
                            </small>

                        </div>


                        <div class="cart-product-subtotal">

                            <small>Subtotal</small>

                            <strong>
                                <?= rupiah($it['subtotal']) ?>
                            </strong>

                        </div>

                    </article>

                <?php endforeach; ?>


                <div class="cart-update-area">

                    <button type="submit" class="cart-update-btn">
                        ↻ Perbarui Keranjang
                    </button>

                    <a href="menu.php" class="cart-continue-link">
                        ← Tambah menu lainnya
                    </a>

                </div>

            </form>

        </div>


        <!-- RINGKASAN BELANJA -->

        <aside class="cart-summary">

            <div class="cart-summary-heading">
                <span>♡</span>

                <div>
                    <small>RINGKASAN</small>
                    <h2>Pesananmu</h2>
                </div>
            </div>


            <div class="cart-summary-decoration">
                ✿
            </div>


            <div class="cart-summary-line">

                <span>Total item</span>

                <strong>
                    <?= cart_count() ?> item
                </strong>

            </div>


            <div class="cart-summary-line">

                <span>Biaya makanan</span>

                <strong>
                    <?= rupiah($total) ?>
                </strong>

            </div>


            <div class="cart-summary-divider"></div>


            <div class="cart-summary-total">

                <span>Total pembayaran</span>

                <strong>
                    <?= rupiah($total) ?>
                </strong>

            </div>


            <div class="cart-payment-note">

                <span>♡</span>

                <p>
                    Pembayaran dilakukan saat pengambilan
                    pesanan di kantin.
                </p>

            </div>


            <a
                href="checkout.php"
                class="cart-checkout-btn"
            >
                Lanjut Checkout
                <span>→</span>
            </a>


            <p class="cart-summary-footer">
                Terima kasih sudah memilih KantinKita!
            </p>

        </aside>

    </section>


<?php endif; ?>


<?php require __DIR__ . '/partials/footer.php'; ?>
