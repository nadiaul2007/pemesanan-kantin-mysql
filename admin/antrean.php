
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../queue.php';

require_admin();

$pdo = db();
queue_ensure_schema($pdo);

$pageTitle = 'Antrean Digital';

$today = (new DateTimeImmutable(
    'now',
    new DateTimeZone('Asia/Jakarta')
))->format('Y-m-d');

$stmt = $pdo->prepare("
    SELECT *
    FROM orders
    WHERE queue_date = ?
      AND status IN ('Diproses', 'Siap Diambil')
    ORDER BY
        CASE WHEN status = 'Diproses' THEN 1 ELSE 2 END,
        queue_number ASC
");
$stmt->execute([$today]);
$orders = $stmt->fetchAll();

$processingOrders = [];
$readyOrders = [];

foreach ($orders as $order) {
    if ($order['status'] === 'Diproses') {
        $processingOrders[] = $order;
    } elseif ($order['status'] === 'Siap Diambil') {
        $readyOrders[] = $order;
    }
}

$totalProcessing = count($processingOrders);
$totalReady = count($readyOrders);

function admin_antrean_code(array $order): string
{
    return 'A-' . str_pad(
        (string) $order['queue_number'],
        3,
        '0',
        STR_PAD_LEFT
    );
}

function admin_antrean_time($date): string
{
    if (empty($date)) {
        return '-';
    }

    $timestamp = strtotime((string) $date);

    return $timestamp ? date('H:i', $timestamp) : '-';
}

require_once __DIR__ . '/../partials/header.php';
?>

<style>
.kk-queue-page {
    padding: 14px 0 45px;
    color: #70445a;
}

.kk-queue-page * {
    box-sizing: border-box;
}

.kk-queue-hero {
    position: relative;
    overflow: hidden;
    padding: 34px;
    margin-bottom: 23px;
    border: 1px solid #f7d4e3;
    border-radius: 28px;
    background: linear-gradient(135deg, #fff0f6, #ffe1ed 65%, #f4eaff);
}

.kk-queue-hero::before {
    content: "♡";
    position: absolute;
    right: 120px;
    top: -34px;
    font-size: 125px;
    color: rgba(220, 111, 157, .10);
    transform: rotate(15deg);
}

.kk-queue-hero::after {
    content: "✿";
    position: absolute;
    right: 35px;
    bottom: -30px;
    font-size: 105px;
    color: rgba(171, 128, 203, .12);
}

.kk-queue-hero-content {
    position: relative;
    z-index: 1;
}

.kk-queue-eyebrow {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 30px;
    background: #fff;
    color: #cb6090;
    font-size: 10px;
    font-weight: 900;
    letter-spacing: 1.6px;
}

.kk-queue-hero h1 {
    margin: 16px 0 8px;
    color: #713c55;
    font-size: clamp(27px, 4vw, 38px);
    font-weight: 900;
}

.kk-queue-hero p {
    max-width: 520px;
    margin: 0;
    color: #95677c;
    font-size: 14px;
    line-height: 1.7;
}

.kk-queue-nav {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-bottom: 23px;
}

.kk-queue-nav a {
    display: inline-flex;
    align-items: center;
    padding: 11px 14px;
    border: 1px solid #f5dce7;
    border-radius: 13px;
    background: #fff7fa;
    color: #92536f;
    text-decoration: none;
    font-size: 12px;
    font-weight: 800;
    transition: .2s ease;
}

.kk-queue-nav a:hover,
.kk-queue-nav a.active {
    background: #df79a5;
    color: white;
    border-color: #df79a5;
    transform: translateY(-2px);
}

.kk-queue-nav a.kk-queue-logout {
    margin-left: auto;
}

.kk-queue-date {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    padding: 15px 19px;
    margin-bottom: 20px;
    border: 1px solid #f5dce7;
    border-radius: 16px;
    background: #fff;
    color: #95677c;
    font-size: 13px;
}

.kk-queue-date strong {
    color: #cf5688;
}

.kk-queue-live {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: #6c9b78;
    font-size: 11px;
    font-weight: 800;
}

.kk-queue-live-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #68bd80;
    box-shadow: 0 0 0 4px #e8f8ed;
}

.kk-queue-stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 25px;
}

.kk-queue-stat {
    display: flex;
    align-items: center;
    gap: 17px;
    padding: 22px;
    border: 1px solid #f3dce6;
    border-radius: 21px;
    background: #fff;
    box-shadow: 0 7px 22px rgba(120, 60, 85, .045);
}

.kk-queue-stat-icon {
    display: grid;
    place-items: center;
    width: 60px;
    height: 60px;
    min-width: 60px;
    border-radius: 20px;
    font-size: 28px;
}

.kk-queue-stat-icon.processing {
    background: #fff0df;
}

.kk-queue-stat-icon.ready {
    background: #e9f8ed;
}

.kk-queue-stat small {
    display: block;
    margin-bottom: 5px;
    color: #98758a;
    font-size: 12px;
}

.kk-queue-stat strong {
    display: block;
    color: #713c55;
    font-size: 31px;
    line-height: 1;
}

.kk-queue-stat span {
    display: block;
    margin-top: 6px;
    color: #a27c8e;
    font-size: 11px;
}

.kk-queue-section {
    padding: 24px;
    margin-bottom: 22px;
    border: 1px solid #f3dce6;
    border-radius: 23px;
    background: #fff;
    box-shadow: 0 7px 22px rgba(120, 60, 85, .045);
}

.kk-queue-section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 20px;
}

.kk-queue-section-heading h2 {
    margin: 0 0 5px;
    color: #713c55;
    font-size: 20px;
}

.kk-queue-section-heading p {
    margin: 0;
    color: #a27c8e;
    font-size: 12px;
}

.kk-queue-count {
    padding: 8px 13px;
    border-radius: 30px;
    background: #fff0f6;
    color: #cf5688;
    font-size: 11px;
    font-weight: 900;
    white-space: nowrap;
}

.kk-queue-section.ready-section .kk-queue-count {
    background: #e9f8ed;
    color: #368653;
}

.kk-queue-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.kk-queue-card {
    position: relative;
    overflow: hidden;
    padding: 20px;
    border: 1px solid #f4d5e3;
    border-radius: 20px;
    background: linear-gradient(145deg, #fffafd, #fff2f7);
}

.kk-queue-card.ready {
    border-color: #d9efdf;
    background: linear-gradient(145deg, #ffffff, #f1fff4);
}

.kk-queue-card-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 15px;
}

.kk-queue-number-label {
    margin-bottom: 4px;
    color: #a27c8e;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1px;
}

.kk-queue-number {
    color: #d35d93;
    font-size: clamp(29px, 4vw, 39px);
    font-weight: 1000;
    letter-spacing: 1px;
    line-height: 1.1;
}

.kk-queue-card.ready .kk-queue-number {
    color: #368653;
}

.kk-queue-badge {
    padding: 7px 11px;
    border-radius: 30px;
    background: #fff0dc;
    color: #a96b1e;
    font-size: 9px;
    font-weight: 900;
    white-space: nowrap;
}

.kk-queue-card.ready .kk-queue-badge {
    background: #e1f5e6;
    color: #368653;
}

.kk-queue-card-divider {
    height: 1px;
    margin: 14px 0;
    border-top: 1px dashed #edcbd9;
}

.kk-queue-card.ready .kk-queue-card-divider {
    border-color: #d5ead9;
}

.kk-queue-customer {
    margin-bottom: 8px;
    color: #713c55;
    font-size: 16px;
    font-weight: 900;
    overflow-wrap: anywhere;
}

.kk-queue-meta {
    color: #98758a;
    font-size: 11px;
    line-height: 1.9;
}

.kk-queue-empty {
    padding: 35px 15px;
    text-align: center;
    border: 1px dashed #efcada;
    border-radius: 18px;
    background: #fffafd;
}

.kk-queue-empty span {
    display: block;
    margin-bottom: 10px;
    font-size: 39px;
}

.kk-queue-empty strong {
    display: block;
    margin-bottom: 6px;
    color: #85536a;
    font-size: 14px;
}

.kk-queue-empty p {
    margin: 0;
    color: #a27c8e;
    font-size: 12px;
}

.kk-queue-footer {
    padding: 20px 10px 5px;
    color: #a27c8e;
    text-align: center;
    font-size: 12px;
}

@media (max-width: 700px) {
    .kk-queue-hero {
        padding: 24px;
    }

    .kk-queue-stats,
    .kk-queue-grid {
        grid-template-columns: 1fr;
    }

    .kk-queue-section {
        padding: 17px;
    }

    .kk-queue-nav a.kk-queue-logout {
        margin-left: 0;
    }
}
</style>

<div class="kk-queue-page">

    <section class="kk-queue-hero">
        <div class="kk-queue-hero-content">
            <span class="kk-queue-eyebrow">
                ♡ KANTINKITA · ADMIN PANEL
            </span>

            <h1>Papan Antrean Digital 🎀</h1>

            <p>
                Hai, Admin! Pantau pesanan kantin dengan lebih mudah.
                Nomor antrean akan tampil otomatis sesuai status pesanan.
            </p>
        </div>
    </section>

    <nav class="kk-queue-nav">
        <a href="index.php">⌂ Dashboard</a>
        <a href="orders.php">🛍 Pesanan</a>
        <a href="antrean.php" class="active">🎟️ Antrean Digital</a>
        <a href="products.php">🍱 Produk</a>
        <a href="reports.php">📊 Laporan</a>
        <a href="logout.php" class="kk-queue-logout">↪ Keluar</a>
    </nav>

    <div class="kk-queue-date">
        <div>
            📅 Tanggal antrean:
            <strong><?= e(date('d-m-Y', strtotime($today))) ?></strong>
        </div>

        <div class="kk-queue-live">
            <span class="kk-queue-live-dot"></span>
            LIVE · Diperbarui setiap 10 detik
        </div>
    </div>

    <section class="kk-queue-stats">

        <div class="kk-queue-stat">
            <div class="kk-queue-stat-icon processing">👩‍🍳</div>
            <div>
                <small>Sedang Diproses</small>
                <strong><?= number_format($totalProcessing) ?></strong>
                <span>Pesanan sedang disiapkan ♡</span>
            </div>
        </div>

        <div class="kk-queue-stat">
            <div class="kk-queue-stat-icon ready">🛍️</div>
            <div>
                <small>Siap Diambil</small>
                <strong><?= number_format($totalReady) ?></strong>
                <span>Siap diserahkan ke pelanggan ♡</span>
            </div>
        </div>

    </section>

    <section class="kk-queue-section">

        <div class="kk-queue-section-heading">
            <div>
                <h2>👩‍🍳 Sedang Diproses</h2>
                <p>Pesanan yang sedang disiapkan oleh kantin.</p>
            </div>

            <span class="kk-queue-count">
                <?= $totalProcessing ?> Pesanan
            </span>
        </div>

        <?php if (empty($processingOrders)): ?>

            <div class="kk-queue-empty">
                <span>🍳</span>
                <strong>Belum ada pesanan yang diproses</strong>
                <p>Pesanan baru akan tampil di sini setelah statusnya Diproses.</p>
            </div>

        <?php else: ?>

            <div class="kk-queue-grid">

                <?php foreach ($processingOrders as $o): ?>

                    <article class="kk-queue-card">

                        <div class="kk-queue-card-top">
                            <div>
                                <div class="kk-queue-number-label">
                                    NOMOR ANTREAN
                                </div>
                                <div class="kk-queue-number">
                                    <?= e(admin_antrean_code($o)) ?>
                                </div>
                            </div>

                            <span class="kk-queue-badge">
                                👩‍🍳 DIPROSES
                            </span>
                        </div>

                        <div class="kk-queue-card-divider"></div>

                        <div class="kk-queue-customer">
                            💗 <?= e($o['customer_name'] ?? 'Pelanggan') ?>
                        </div>

                        <div class="kk-queue-meta">
                            Kode pesanan: #<?= (int) $o['id'] ?><br>
                            Waktu pesanan: <?= e(admin_antrean_time($o['created_at'] ?? null)) ?><br>
                            Pengambilan: <?= e($o['pickup_time'] ?? '-') ?>
                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <section class="kk-queue-section ready-section">

        <div class="kk-queue-section-heading">
            <div>
                <h2>🛍️ Siap Diambil</h2>
                <p>Pesanan yang sudah selesai disiapkan.</p>
            </div>

            <span class="kk-queue-count">
                <?= $totalReady ?> Pesanan
            </span>
        </div>

        <?php if (empty($readyOrders)): ?>

            <div class="kk-queue-empty">
                <span>💗</span>
                <strong>Belum ada pesanan siap diambil</strong>
                <p>Pesanan yang sudah siap akan tampil di bagian ini.</p>
            </div>

        <?php else: ?>

            <div class="kk-queue-grid">

                <?php foreach ($readyOrders as $o): ?>

                    <article class="kk-queue-card ready">

                        <div class="kk-queue-card-top">
                            <div>
                                <div class="kk-queue-number-label">
                                    NOMOR ANTREAN
                                </div>
                                <div class="kk-queue-number">
                                    <?= e(admin_antrean_code($o)) ?>
                                </div>
                            </div>

                            <span class="kk-queue-badge">
                                ✨ SIAP DIAMBIL
                            </span>
                        </div>

                        <div class="kk-queue-card-divider"></div>

                        <div class="kk-queue-customer">
                            💗 <?= e($o['customer_name'] ?? 'Pelanggan') ?>
                        </div>

                        <div class="kk-queue-meta">
                            Kode pesanan: #<?= (int) $o['id'] ?><br>
                            Waktu pesanan: <?= e(admin_antrean_time($o['created_at'] ?? null)) ?><br>
                            Pengambilan: <?= e($o['pickup_time'] ?? '-') ?>
                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <div class="kk-queue-footer">
        ♡ KantinKita · Antrean lebih teratur, jajan lebih nyaman. ♡
    </div>

</div>

<script>
    // Memuat ulang data antrean setiap 10 detik.
    setTimeout(function () {
        window.location.reload();
    }, 10000);
</script>

<?php require_once __DIR__ . '/../partials/footer.php'; ?>
