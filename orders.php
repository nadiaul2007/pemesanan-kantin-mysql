
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/queue.php';

$pdo = db();
queue_ensure_schema($pdo);

$pageTitle = 'Pantau Pesanan';
$order = null;
$items = [];
$found = null;
$statusIndex = -1;
$isCancelled = false;

function queue_display_code(array $order): string
{
    if (
        !empty($order['queue_number']) &&
        !empty($order['queue_date'])
    ) {
        return 'A-' . str_pad(
            (string) $order['queue_number'],
            3,
            '0',
            STR_PAD_LEFT
        );
    }

    return 'Pesanan lama';
}

// Menampilkan pesanan yang baru saja berhasil dibuat.
if (isset($_GET['success']) && isset($_SESSION['last_order'])) {
    $s = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $s->execute([$_SESSION['last_order']]);
    $order = $s->fetch();

    if ($order) {
        $s = $pdo->prepare(
            'SELECT * FROM order_items WHERE order_id = ?'
        );
        $s->execute([$order['id']]);
        $items = $s->fetchAll();
    }
}

// Pencarian tetap menggunakan ID pesanan agar riwayat lama tetap bisa dicari.
$lookup = trim($_GET['kode'] ?? '');

if ($lookup !== '') {
    $s = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $s->execute([(int) $lookup]);
    $found = $s->fetch();

    if ($found) {
        $s = $pdo->prepare(
            'SELECT * FROM order_items WHERE order_id = ?'
        );
        $s->execute([$found['id']]);
        $found['items'] = $s->fetchAll();

        // Menentukan tahapan status pesanan.
        $statusText = strtolower(trim($found['status'] ?? ''));
        $statusText = preg_replace('/[^a-z0-9]+/', ' ', $statusText);
        $statusText = trim($statusText);

        $statusAliases = [
            0 => ['pending', 'menunggu', 'menunggu konfirmasi', 'baru'],
            1 => ['processing', 'processed', 'diproses', 'sedang diproses'],
            2 => ['ready', 'siap', 'siap diambil', 'ready to pickup'],
            3 => ['completed', 'complete', 'selesai', 'diambil', 'done']
        ];

        foreach ($statusAliases as $index => $aliases) {
            if (in_array($statusText, $aliases, true)) {
                $statusIndex = $index;
                break;
            }
        }

        $isCancelled = in_array(
            $statusText,
            ['cancelled', 'canceled', 'dibatalkan'],
            true
        );
    }
}

require __DIR__ . '/partials/header.php';
?>

<section class="kk-track-hero">
    <div class="kk-track-hero-content">
        <span class="kk-track-eyebrow">♡ ORDER TRACKING</span>
        <h1>Pesananmu,<br><span>kami pantau!</span></h1>
        <p>
            Sudah tidak sabar menikmati makanan favoritmu?
            Yuk, cek sampai mana pesananmu diproses.
        </p>
        <div class="kk-track-hero-note">
            <span>♡</span> Tinggal masukkan kode pesananmu.
        </div>
    </div>

    <div class="kk-track-illustration">
        <div class="kk-track-circle">
            <span>🍱</span>
        </div>
        <span class="kk-track-deco kk-track-deco-one">♡</span>
        <span class="kk-track-deco kk-track-deco-two">✿</span>
        <span class="kk-track-deco kk-track-deco-three">✨</span>
        <div class="kk-track-floating">Made with love ♡</div>
    </div>
</section>

<?php if ($order): ?>
    <div class="kk-track-success">
        <div class="kk-track-success-icon">✓</div>
        <div>
            <strong>Yeay! Pesanan berhasil dibuat!</strong>
            <p>Simpan nomor antrean ini untuk melihat perkembangan pesananmu.</p>

            <div class="kk-track-success-code">
                Nomor antrean:
                <b><?= e(queue_display_code($order)) ?></b>
            </div>

            <small>
                Kode pesanan untuk pencarian:
                <b>#<?= (int) $order['id'] ?></b>
            </small>
        </div>
    </div>
<?php endif; ?>

<section class="kk-track-search-card">
    <div class="kk-track-search-icon">🔎</div>
    <div class="kk-track-search-heading">
        <span class="kk-track-small-label">CEK PERKEMBANGAN</span>
        <h2>Lacak pesananmu</h2>
        <p>
            Masukkan kode pesanan yang kamu dapatkan setelah checkout.
        </p>
    </div>

    <form class="kk-track-form" method="get">
        <label for="kode-pesanan">Kode pesanan</label>

        <div class="kk-track-input-wrap">
            <span>#</span>
            <input
                type="number"
                id="kode-pesanan"
                name="kode"
                min="1"
                required
                placeholder="Contoh: 12"
                value="<?= e($lookup) ?>"
            >
        </div>

        <button type="submit" class="kk-track-button">
            Lacak Pesanan <span>→</span>
        </button>
    </form>

    <div class="kk-track-hint">
        <span>♡</span>
        Masukkan kode pesanan, bukan nomor antrean.
    </div>
</section>

<?php if ($found): ?>

    <section class="kk-order-result">
        <div class="kk-order-result-heading">
            <div>
                <span class="kk-track-small-label">ORDER DETAILS</span>
                <h2>Detail pesananmu ♡</h2>
            </div>

            <span class="kk-order-number">
                #<?= (int) $found['id'] ?>
            </span>
        </div>

        <div class="kk-order-customer">
            <div class="kk-customer-avatar">👤</div>
            <div>
                <small>Nama pemesan</small>
                <strong><?= e($found['customer_name']) ?></strong>
            </div>
        </div>

        <div class="kk-order-queue-info">
            <span>🎟️</span>
            <div>
                <small>Nomor antrean</small>
                <strong><?= e(queue_display_code($found)) ?></strong>
            </div>
        </div>

        <div class="kk-order-status-box">
            <div class="kk-order-status-top">
                <div>
                    <span class="kk-track-small-label">STATUS TERKINI</span>
                    <h3>Perjalanan pesanan</h3>
                </div>

                <?php if ($isCancelled): ?>
                    <span class="kk-status-pill cancelled">
                        Dibatalkan
                    </span>
                <?php else: ?>
                    <span class="kk-status-pill">
                        <?= e($found['status']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($isCancelled): ?>

                <div class="kk-order-cancelled">
                    <span>♡</span>
                    <div>
                        <strong>Pesanan dibatalkan</strong>
                        <p>
                            Pesanan ini telah dibatalkan.
                            Silakan hubungi admin kantin jika membutuhkan
                            informasi lebih lanjut.
                        </p>
                    </div>
                </div>

            <?php elseif ($statusIndex >= 0): ?>

                <?php
                $steps = [
                    [
                        'icon' => '📝',
                        'title' => 'Menunggu',
                        'desc' => 'Pesanan diterima'
                    ],
                    [
                        'icon' => '👩‍🍳',
                        'title' => 'Diproses',
                        'desc' => 'Sedang disiapkan'
                    ],
                    [
                        'icon' => '🛍️',
                        'title' => 'Siap Diambil',
                        'desc' => 'Pesanan siap diambil'
                    ],
                    [
                        'icon' => '💗',
                        'title' => 'Selesai',
                        'desc' => 'Selamat menikmati'
                    ]
                ];
                ?>

                <div class="kk-order-timeline">
                    <?php foreach ($steps as $i => $step): ?>
                        <div class="kk-timeline-step <?= $i < $statusIndex ? 'is-done' : '' ?> <?= $i === $statusIndex ? 'is-current' : '' ?>">
                            <div class="kk-timeline-icon">
                                <?= $step['icon'] ?>

                                <?php if ($i < count($steps) - 1): ?>
                                    <span class="kk-timeline-line"></span>
                                <?php endif; ?>
                            </div>

                            <div class="kk-timeline-text">
                                <strong><?= $step['title'] ?></strong>
                                <small>
                                    <?= $i === $statusIndex
                                        ? 'Status saat ini'
                                        : $step['desc'] ?>
                                </small>
                            </div>

                            <?php if ($i < $statusIndex): ?>
                                <span class="kk-timeline-check">✓</span>
                            <?php elseif ($i === $statusIndex): ?>
                                <span class="kk-timeline-now">Sekarang</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php else: ?>

                <div class="kk-order-unknown">
                    <span>♡</span>
                    <div>
                        <strong>Status: <?= e($found['status']) ?></strong>
                        <p>
                            Status pesanan sedang menunggu pembaruan
                            dari admin kantin.
                        </p>
                    </div>
                </div>

            <?php endif; ?>
        </div>

        <div class="kk-order-items">
            <h3>🍽️ Menu yang kamu pesan</h3>

            <?php foreach ($found['items'] as $it): ?>
                <div class="kk-order-item">
                    <div class="kk-order-item-name">
                        <span><?= e($it['product_name']) ?></span>
                        <small>Jumlah: <?= (int) $it['quantity'] ?></small>
                    </div>

                    <strong>
                        <?= rupiah($it['price'] * $it['quantity']) ?>
                    </strong>
                </div>
            <?php endforeach; ?>

            <div class="kk-order-total">
                <span>Total pembayaran</span>
                <strong><?= rupiah($found['total']) ?></strong>
            </div>
        </div>

        <div class="kk-order-reminder">
            <span>💗</span>
            <p>
                Terima kasih sudah memesan di KantinKita.
                Semoga harimu menyenangkan!
            </p>
        </div>
    </section>

<?php elseif ($lookup !== ''): ?>

    <div class="kk-track-not-found">
        <div>🔍</div>
        <h3>Pesanan belum ditemukan</h3>
        <p>
            Maaf, kode <b>#<?= e($lookup) ?></b> belum ditemukan.
            Periksa kembali nomor kode pesananmu, ya.
        </p>
    </div>

<?php else: ?>

    <div class="kk-track-empty">
        <span>🥰</span>
        <div>
            <strong>Pesanan favoritmu tinggal dipantau!</strong>
            <p>
                Setelah melakukan pemesanan, masukkan kode pesanan
                di atas untuk melihat perkembangannya.
            </p>
        </div>
    </div>

<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>
