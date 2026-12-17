
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/queue.php';

// Siapkan kolom antrean tanpa menghapus pesanan lama.
queue_ensure_schema(db());

$cart = $_SESSION['cart'] ?? [];

if (!$cart) {
    redirect('menu.php');
}

$items = [];
$total = 0;

foreach ($cart as $id => $qty) {
    $pdo = db();

    $s = $pdo->prepare(
        'SELECT * FROM products WHERE id = ? AND available = ' .
        ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' ? 'TRUE' : '1')
    );

    $s->execute([$id]);

    if ($p = $s->fetch()) {
        $p['qty'] = (int) $qty;
        $items[] = $p;
        $total += (int) $p['price'] * (int) $qty;
    }
}

if (!$items) {
    redirect('menu.php');
}

$error = '';

$name = '';
$nim = '';
$phone = '';
$pickup = 'Secepatnya';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['customer_name'] ?? '');
    $nim = trim($_POST['student_id'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $pickup = trim($_POST['pickup_time'] ?? 'Secepatnya');
    $notes = trim($_POST['notes'] ?? '');

    if ($name === '') {
        $error = 'Nama pemesan wajib diisi.';
    } else {

        $pdo = db();

        try {
            // Mulai transaksi aman untuk membuat nomor antrean.
            queue_start_transaction($pdo);

            // Ambil nomor antrean berikutnya.
            $queue = queue_next_number($pdo);

            // Simpan pesanan beserta nomor antrean.
            $s = $pdo->prepare(
                'INSERT INTO orders
                (customer_name, student_id, phone, pickup_time, notes, total, status, queue_date, queue_number)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            $s->execute([
                $name,
                $nim,
                $phone,
                $pickup,
                $notes,
                $total,
                'Menunggu',
                $queue['date'],
                $queue['number']
            ]);

            $orderId = (int) $pdo->lastInsertId();

            // Ambil ID pesanan untuk PostgreSQL jika digunakan.
            if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql') {
                $orderId = (int) $pdo->query(
                    "SELECT currval(pg_get_serial_sequence('orders','id'))"
                )->fetchColumn();
            }

            // Simpan semua menu yang dipesan.
            $it = $pdo->prepare(
                'INSERT INTO order_items
                (order_id, product_id, product_name, quantity, price)
                VALUES (?, ?, ?, ?, ?)'
            );

            foreach ($items as $p) {
                $it->execute([
                    $orderId,
                    $p['id'],
                    $p['name'],
                    $p['qty'],
                    $p['price']
                ]);
            }

            // Simpan seluruh pesanan dan nomor antrean sekaligus.
            queue_commit($pdo);

            unset($_SESSION['cart']);

            $_SESSION['last_order'] = $orderId;

            redirect('orders.php?success=1');

        } catch (Throwable $e) {

            queue_rollback($pdo);

            error_log('Checkout KantinKita: ' . $e->getMessage());

            $error = 'Pesanan belum berhasil disimpan. Coba lagi.';
        }
    }
}

$pageTitle = 'Checkout';

require __DIR__ . '/partials/header.php';
?>

<!-- CHECKOUT HERO -->
<section class="kk-checkout-hero">

    <div class="kk-checkout-hero-content">

        <span class="kk-checkout-eyebrow">
            <span>✦</span> ONE MORE STEP
        </span>

        <h1>
            Sedikit lagi,<br>
            makanan favoritmu <em>siap!</em>
        </h1>

        <p>
            Lengkapi data pemesananmu agar kami bisa
            menyiapkan hidangan pilihanmu dengan baik.
        </p>

        <div class="kk-checkout-progress">
            <span class="kk-progress-done">✓</span>
            <span class="kk-progress-line"></span>
            <span class="kk-progress-active">2</span>
            <span class="kk-progress-line"></span>
            <span class="kk-progress-pending">3</span>
            <small>Keranjang</small>
            <small>Checkout</small>
            <small>Selesai</small>
        </div>

    </div>

    <div class="kk-checkout-hero-art">
        <div class="kk-checkout-art-circle">
            <span>🍱</span>
        </div>
        <span class="kk-checkout-art-heart">♡</span>
        <span class="kk-checkout-art-star">✦</span>
        <span class="kk-checkout-art-caption">Made fresh for you!</span>
    </div>

</section>

<!-- CHECKOUT CONTENT -->
<section class="kk-checkout-layout">

    <div class="kk-checkout-main">

        <div class="kk-checkout-section-heading">

            <div class="kk-checkout-heading-icon">♡</div>

            <div>
                <span>YOUR INFORMATION</span>
                <h2>Data Pemesan</h2>
                <p>Isi informasi berikut dengan benar, ya!</p>
            </div>

        </div>

        <form class="kk-checkout-form" method="post">

            <?php if ($error): ?>
                <div class="alert error">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>

            <div class="kk-form-field">

                <label for="customer_name">
                    Nama Lengkap <span>*</span>
                </label>

                <div class="kk-input-wrap">
                    <span class="kk-input-icon">♙</span>

                    <input
                        type="text"
                        id="customer_name"
                        name="customer_name"
                        value="<?= e($name) ?>"
                        required
                        placeholder="Masukkan nama lengkap kamu"
                    >
                </div>

                <small>Gunakan nama yang mudah dikenali saat mengambil pesanan.</small>

            </div>

            <div class="kk-form-two-columns">

                <div class="kk-form-field">

                    <label for="student_id">NIM / NPM</label>

                    <div class="kk-input-wrap">
                        <span class="kk-input-icon">▤</span>

                        <input
                            type="text"
                            id="student_id"
                            name="student_id"
                            value="<?= e($nim) ?>"
                            placeholder="Nomor mahasiswa"
                        >
                    </div>

                </div>

                <div class="kk-form-field">

                    <label for="phone">Nomor HP</label>

                    <div class="kk-input-wrap">
                        <span class="kk-input-icon">☎</span>

                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            value="<?= e($phone) ?>"
                            placeholder="08xxxxxxxxxx"
                        >
                    </div>

                </div>

            </div>

            <div class="kk-form-field">

                <label for="pickup_time">
                    Waktu Pengambilan
                </label>

                <div class="kk-input-wrap kk-select-wrap">
                    <span class="kk-input-icon">◷</span>

                    <select id="pickup_time" name="pickup_time">

                        <option value="Secepatnya" <?= $pickup === 'Secepatnya' ? 'selected' : '' ?>>
                            Secepatnya
                        </option>

                        <option value="Istirahat pagi" <?= $pickup === 'Istirahat pagi' ? 'selected' : '' ?>>
                            Istirahat pagi
                        </option>

                        <option value="Istirahat siang" <?= $pickup === 'Istirahat siang' ? 'selected' : '' ?>>
                            Istirahat siang
                        </option>

                        <option value="Setelah kuliah" <?= $pickup === 'Setelah kuliah' ? 'selected' : '' ?>>
                            Setelah kuliah
                        </option>

                    </select>
                </div>

                <small>Pilih waktu yang paling sesuai untuk mengambil pesananmu.</small>

            </div>

            <div class="kk-form-field">

                <label for="notes">
                    Catatan Pesanan
                    <span class="kk-optional-label">OPSIONAL</span>
                </label>

                <textarea
                    id="notes"
                    name="notes"
                    rows="4"
                    placeholder="Contoh: tidak pedas, saus dipisah, es sedikit..."
                ><?= e($notes) ?></textarea>

                <small>Punya permintaan khusus? Tulis di sini, ya.</small>

            </div>

            <div class="kk-checkout-form-note">
                <span>♡</span>
                Pastikan data pemesananmu sudah benar sebelum mengonfirmasi.
            </div>

            <button type="submit" class="kk-checkout-submit">
                <span>Konfirmasi Pesanan</span>
                <span class="kk-submit-arrow">→</span>
            </button>

        </form>

    </div>

    <!-- RINGKASAN PESANAN -->
    <aside class="kk-checkout-summary">

        <div class="kk-summary-top">
            <div>
                <span>YOUR ORDER</span>
                <h2>Ringkasan Pesanan</h2>
            </div>

            <span class="kk-summary-bag">♡</span>
        </div>

        <div class="kk-summary-count">
            <?= count($items) ?> jenis menu dalam pesananmu
        </div>

        <div class="kk-summary-products">

            <?php foreach ($items as $p): ?>

                <div class="kk-summary-product">

                    <div class="kk-summary-product-icon">
                        <?php if (!empty($p['image_url'])): ?>
                            <img
                                src="<?= e($p['image_url']) ?>"
                                alt="<?= e($p['name']) ?>"
                            >
                        <?php else: ?>
                            <span><?= e($p['emoji'] ?? '🍱') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="kk-summary-product-info">

                        <strong><?= e($p['name']) ?></strong>

                        <small>
                            <?= (int) $p['qty'] ?> × <?= rupiah($p['price']) ?>
                        </small>

                    </div>

                    <b>
                        <?= rupiah($p['price'] * $p['qty']) ?>
                    </b>

                </div>

            <?php endforeach; ?>

        </div>

        <div class="kk-summary-total">

            <span>Total Pembayaran</span>

            <strong><?= rupiah($total) ?></strong>

        </div>

        <div class="kk-payment-note">
            <span>♡</span>

            <div>
                <strong>Pembayaran langsung di kantin</strong>
                <p>Bayar saat kamu mengambil pesananmu.</p>
            </div>
        </div>

        <div class="kk-summary-bottom">
            ✦ Terima kasih sudah memilih KantinKita!
        </div>

    </aside>

</section>

<?php require __DIR__ . '/partials/footer.php'; ?>
