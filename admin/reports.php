<?php
require_once __DIR__ . '/../config.php';
require_admin();

$pdo = db();

// Menghitung omzet selain pesanan dibatalkan
$sales = (int) $pdo->query(
    "SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'Dibatalkan'"
)->fetchColumn();

// Menghitung total transaksi
$total = (int) $pdo->query(
    'SELECT COUNT(*) FROM orders'
)->fetchColumn();

// Menghitung pesanan selesai
$done = (int) $pdo->query(
    "SELECT COUNT(*) FROM orders WHERE status = 'Selesai'"
)->fetchColumn();

// Mengambil produk paling banyak dipesan
$top = $pdo->query(
    'SELECT product_name,
            SUM(quantity) AS qty,
            SUM(quantity * price) AS revenue
     FROM order_items
     GROUP BY product_name
     ORDER BY qty DESC
     LIMIT 10'
)->fetchAll();

$pageTitle = 'Laporan KantinKita';

require_once __DIR__ . '/../partials/header.php';
?>

<div class="kk-report-page">

    <!-- HEADER LAPORAN -->
    <section class="kk-report-hero">

        <div class="kk-report-hero-text">

            <span class="kk-report-eyebrow">
                ♡ RINGKASAN BISNIS KANTINKITA
            </span>

            <h1>
                Laporan Kantin 🌷
            </h1>

            <p>
                Yuk, lihat perkembangan KantinKita!
                Pantau penjualan dan temukan menu favorit pelanggan.
            </p>

        </div>

        <div class="kk-report-hero-decoration">
            <span>📊</span>
            <small>Grow with love ♡</small>
        </div>

    </section>


    <!-- NAVIGASI ADMIN -->
    <nav class="kk-report-nav">

        <a href="index.php">⌂ Dashboard</a>

        <a href="orders.php">🛍 Pesanan</a>

        <a href="products.php">🍰 Produk</a>

        <a href="reports.php" class="active">📊 Laporan</a>

        <a href="logout.php">↪ Keluar</a>

    </nav>


    <!-- JUDUL RINGKASAN -->
    <section class="kk-report-section">

        <div class="kk-report-section-heading">

            <div>
                <span class="kk-report-eyebrow">
                    ✦ BUSINESS OVERVIEW
                </span>

                <h2>Ringkasan Penjualan</h2>

                <p>
                    Semua pencapaian kantinmu dalam satu tampilan.
                </p>
            </div>

            <span class="kk-report-flower">🌸</span>

        </div>


        <!-- KARTU STATISTIK -->
        <div class="kk-report-stats">

            <div class="kk-report-stat pink">

                <div class="kk-report-stat-top">
                    <span>Omzet Kantin</span>
                    <div>💰</div>
                </div>

                <strong>
                    <?= e(rupiah($sales)) ?>
                </strong>

                <small>
                    Tidak termasuk pesanan batal
                </small>

            </div>


            <div class="kk-report-stat purple">

                <div class="kk-report-stat-top">
                    <span>Total Transaksi</span>
                    <div>🧾</div>
                </div>

                <strong>
                    <?= number_format($total) ?>
                </strong>

                <small>
                    Seluruh transaksi masuk
                </small>

            </div>


            <div class="kk-report-stat peach">

                <div class="kk-report-stat-top">
                    <span>Pesanan Selesai</span>
                    <div>🎀</div>
                </div>

                <strong>
                    <?= number_format($done) ?>
                </strong>

                <small>
                    Pesanan berhasil diselesaikan
                </small>

            </div>

        </div>

    </section>


    <!-- PRODUK TERLARIS -->
    <section class="kk-report-products">

        <div class="kk-report-products-heading">

            <div>
                <span class="kk-report-eyebrow">
                    🏆 CUSTOMER FAVORITES
                </span>

                <h2>Produk Favorit Pelanggan</h2>

                <p>
                    Menu yang paling sering dipilih dan dinikmati pelanggan.
                </p>
            </div>

            <div class="kk-report-trophy">
                🏆
            </div>

        </div>


        <div class="kk-report-table-wrap">

            <table class="kk-report-table">

                <thead>
                    <tr>
                        <th>NO.</th>
                        <th>NAMA PRODUK</th>
                        <th>JUMLAH TERJUAL</th>
                        <th>NILAI PENJUALAN</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($top)): ?>

                        <?php $number = 1; ?>

                        <?php foreach ($top as $p): ?>

                            <tr>

                                <td>
                                    <span class="kk-report-number">
                                        <?= $number++ ?>
                                    </span>
                                </td>

                                <td>
                                    <strong class="kk-report-product-name">
                                        <?= e($p['product_name']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <span class="kk-report-quantity">
                                        <?= number_format((int) $p['qty']) ?> terjual
                                    </span>
                                </td>

                                <td>
                                    <strong class="kk-report-revenue">
                                        <?= e(rupiah((int) $p['revenue'])) ?>
                                    </strong>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">

                                <div class="kk-report-empty">
                                    <span>🧁</span>

                                    <strong>Belum ada transaksi</strong>

                                    <small>
                                        Produk yang dipesan pelanggan
                                        akan muncul di sini.
                                    </small>
                                </div>

                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

        <div class="kk-report-note">
            ♡ Data produk dihitung berdasarkan jumlah pesanan
            yang tercatat dalam sistem KantinKita.
        </div>

    </section>


    <!-- FOOTER LAPORAN -->
    <div class="kk-report-footer">
        <span>♡ KantinKita Business Report</span>
        <span>Dikelola dengan cinta untuk kantin kampus 🌸</span>
    </div>

</div>

<?php
require_once __DIR__ . '/../partials/footer.php';
?>
