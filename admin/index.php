<?php
require_once __DIR__ . '/../config.php';
require_admin();

$pageTitle = 'Dashboard Admin';

// Menghitung jumlah pesanan
$count = (int) db()->query(
    'SELECT COUNT(*) FROM orders'
)->fetchColumn();

// Menghitung pesanan menunggu
$pending = (int) db()->query(
    "SELECT COUNT(*) FROM orders WHERE status='Menunggu'"
)->fetchColumn();

// Menghitung total penjualan
$sales = (int) db()->query(
    "SELECT COALESCE(SUM(total),0) FROM orders WHERE status<>'Dibatalkan'"
)->fetchColumn();

// Menghitung jumlah produk
$products = (int) db()->query(
    'SELECT COUNT(*) FROM products'
)->fetchColumn();

// Mengambil pesanan terbaru
$recent = db()->query(
    'SELECT * FROM orders ORDER BY id DESC LIMIT 8'
)->fetchAll();

// Memanggil header utama KantinKita
require_once __DIR__ . '/../partials/header.php';
?>

<div class="kk-dash">

    <!-- SIDEBAR -->
    <aside class="kk-dash-sidebar">

        <div class="kk-dash-brand">
            <div class="kk-dash-brand-icon">♡</div>
            <div>
                <strong>KantinKita</strong>
                <small>ADMIN PANEL</small>
            </div>
        </div>

        <div class="kk-dash-profile">
            <div class="kk-dash-avatar">👩🏻‍🍳</div>
            <div>
                <strong><?= e($_SESSION['admin_name'] ?? 'Admin') ?></strong>
                <small>Administrator</small>
            </div>
        </div>

        <div class="kk-dash-menu-title">MENU UTAMA</div>

        <nav class="kk-dash-menu">

            <a href="index.php" class="active">
                <span>⌂</span>
                Dashboard
            </a>

            <a href="orders.php">
                <span>🛍</span>
                Pesanan
            </a>

            <a href="products.php">
                <span>🍱</span>
                Produk
            </a>

            <a href="reports.php">
                <span>📊</span>
                Laporan
            </a>

        </nav>

        <div class="kk-dash-sidebar-bottom">

            <div class="kk-dash-sidebar-note">
                <span>🌸</span>
                <strong>Semangat hari ini!</strong>
                <small>
                    Layani setiap pesanan dengan senyuman.
                </small>
            </div>

            <a href="logout.php" class="kk-dash-logout">
                <span>↪</span>
                Keluar
            </a>

        </div>

    </aside>


    <!-- KONTEN UTAMA -->
    <main class="kk-dash-main">

        <!-- HEADER DASHBOARD -->
        <div class="kk-dash-topbar">

            <div>
                <span class="kk-dash-breadcrumb">
                    KantinKita / Admin
                </span>

                <h2>Dashboard</h2>
            </div>

            <div class="kk-dash-topbar-right">

                <span class="kk-dash-date">
                    📅 <?= date('d F Y') ?>
                </span>

                <div class="kk-dash-top-avatar">
                    👩🏻‍🍳
                </div>

            </div>

        </div>


        <!-- BANNER SELAMAT DATANG -->
        <section class="kk-dash-hero">

            <div class="kk-dash-hero-content">

                <span class="kk-dash-eyebrow">
                    ♡ WELCOME BACK, ADMIN ♡
                </span>

                <h1>
                    Halo, <?= e($_SESSION['admin_name'] ?? 'Admin') ?>! 🌷
                </h1>

                <p>
                    Selamat datang kembali di KantinKita.
                    Yuk, kelola pesanan dan menu kantin hari ini!
                </p>

                <a href="orders.php" class="kk-dash-hero-button">
                    Lihat Pesanan →
                </a>

            </div>

            <div class="kk-dash-hero-decoration">

                <div class="kk-dash-hero-circle"></div>

                <div class="kk-dash-hero-chef">
                    👩🏻‍🍳
                </div>

                <span class="kk-dash-hero-sparkle">✦</span>
                <span class="kk-hero-heart-one">♡</span>
                <span class="kk-hero-heart-two">♥</span>
                <span class="kk-hero-star">✧</span>

            </div>

        </section>


        <!-- RINGKASAN KANTIN -->
        <section class="kk-dash-section">

            <div class="kk-dash-section-heading">

                <div>
                    <span class="kk-dash-eyebrow">
                        OVERVIEW
                    </span>

                    <h2>Ringkasan Kantin 🌸</h2>

                    <p>
                        Pantau aktivitas KantinKita dengan mudah.
                    </p>
                </div>

            </div>


            <!-- KARTU STATISTIK -->
            <div class="kk-dash-stats">

                <div class="kk-dash-stat-card">

                    <div class="kk-dash-stat-top">
                        <span>Total Pesanan</span>
                        <div class="kk-dash-stat-icon">🛍</div>
                    </div>

                    <strong>
                        <?= number_format($count) ?>
                    </strong>

                    <small>Seluruh pesanan masuk</small>

                </div>


                <div class="kk-dash-stat-card">

                    <div class="kk-dash-stat-top">
                        <span>Menunggu</span>
                        <div class="kk-dash-stat-icon">⏳</div>
                    </div>

                    <strong>
                        <?= number_format($pending) ?>
                    </strong>

                    <small>Pesanan perlu diperiksa</small>

                </div>


                <div class="kk-dash-stat-card">

                    <div class="kk-dash-stat-top">
                        <span>Total Penjualan</span>
                        <div class="kk-dash-stat-icon">💰</div>
                    </div>

                    <strong>
                        <?= e(rupiah($sales)) ?>
                    </strong>

                    <small>Pesanan selain dibatalkan</small>

                </div>


                <div class="kk-dash-stat-card">

                    <div class="kk-dash-stat-top">
                        <span>Total Produk</span>
                        <div class="kk-dash-stat-icon">🍱</div>
                    </div>

                    <strong>
                        <?= number_format($products) ?>
                    </strong>

                    <small>Produk dalam katalog</small>

                </div>

            </div>

        </section>


        <!-- MENU PINTASAN DAN PESANAN -->
        <section class="kk-dash-panels">


            <!-- MENU PINTASAN -->
            <div class="kk-dash-chart">

                <div class="kk-dash-panel-heading">

                    <div>
                        <span class="kk-dash-eyebrow">
                            QUICK ACCESS
                        </span>

                        <h3>Menu Pintasan</h3>
                    </div>

                    <span class="kk-dash-panel-decoration">
                        ♡
                    </span>

                </div>

                <p class="kk-dash-panel-description">
                    Akses halaman pengelolaan kantin dengan cepat.
                </p>


                <div class="kk-dash-shortcuts">

                    <a href="orders.php">

                        <span>🛍</span>

                        <div>
                            <strong>Kelola Pesanan</strong>
                            <small>Periksa dan perbarui pesanan</small>
                        </div>

                        <b>→</b>

                    </a>


                    <a href="products.php">

                        <span>🍰</span>

                        <div>
                            <strong>Kelola Produk</strong>
                            <small>Atur menu makanan dan minuman</small>
                        </div>

                        <b>→</b>

                    </a>


                    <a href="reports.php">

                        <span>📈</span>

                        <div>
                            <strong>Lihat Laporan</strong>
                            <small>Pantau laporan penjualan</small>
                        </div>

                        <b>→</b>

                    </a>

                </div>

            </div>


            <!-- PESANAN TERBARU -->
            <div class="kk-dash-recent">

                <div class="kk-dash-panel-heading">

                    <div>
                        <span class="kk-dash-eyebrow">
                            LATEST ACTIVITY
                        </span>

                        <h3>Pesanan Terbaru</h3>
                    </div>

                    <a href="orders.php" class="kk-dash-see-all">
                        Lihat semua →
                    </a>

                </div>


                <?php if (empty($recent)): ?>

                    <div class="kk-dash-empty">

                        <span>🧁</span>

                        <strong>Belum ada pesanan</strong>

                        <small>
                            Pesanan pelanggan akan muncul di sini.
                        </small>

                    </div>

                <?php else: ?>

                    <div class="kk-dash-order-list">

                        <?php foreach ($recent as $o): ?>

                            <?php
                            $status = (string) ($o['status'] ?? '');
                            $statusClass = 'waiting';

                            if (stripos($status, 'proses') !== false) {
                                $statusClass = 'processing';
                            } elseif (stripos($status, 'selesai') !== false) {
                                $statusClass = 'done';
                            } elseif (stripos($status, 'batal') !== false) {
                                $statusClass = 'cancelled';
                            }
                            ?>

                            <div class="kk-dash-order-item">

                                <div class="kk-dash-order-icon">
                                    🧾
                                </div>

                                <div class="kk-dash-order-info">

                                    <strong>
                                        Pesanan #<?= e($o['id'] ?? '') ?>
                                    </strong>

                                    <small>
                                        <?= e($o['customer_name'] ?? 'Pelanggan') ?>
                                    </small>

                                </div>


                                <div class="kk-dash-order-right">

                                    <strong>
                                        <?= e(rupiah((int) ($o['total'] ?? 0))) ?>
                                    </strong>

                                    <span class="kk-dash-status <?= e($statusClass) ?>">
                                        <?= e($status ?: 'Menunggu') ?>
                                    </span>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- FOOTER -->
        <div class="kk-dash-footer">

            <span>
                ♡ KantinKita Admin Dashboard
            </span>

            <span>
                Dibuat dengan cinta untuk kantin kampus 🌸
            </span>

        </div>

        </main>

</div>

<?php
// Memanggil footer utama KantinKita
require_once __DIR__ . '/../partials/footer.php';
?>