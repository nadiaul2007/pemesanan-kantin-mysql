
<?php
require_once __DIR__ . '/../config.php';
require_admin();

$pageTitle = 'Dashboard Admin';

$count = (int) db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();

$pending = (int) db()->query(
    "SELECT COUNT(*) FROM orders WHERE status='Menunggu'"
)->fetchColumn();

$sales = (int) db()->query(
    "SELECT COALESCE(SUM(total),0) FROM orders WHERE status<>'Dibatalkan'"
)->fetchColumn();

$products = (int) db()->query('SELECT COUNT(*) FROM products')->fetchColumn();

$recent = db()->query(
    'SELECT * FROM orders ORDER BY id DESC LIMIT 8'
)->fetchAll();

require_once __DIR__ . '/../partials/header.php';
?>

<style>
/* =================================
   KANTINKITA DASHBOARD - BAGIAN BAWAH
================================= */

.kk-dash-panels {
    display: grid;
    grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.25fr);
    gap: 22px;
    align-items: stretch;
    margin-top: 28px;
    width: 100%;
}

.kk-dash-chart,
.kk-dash-recent {
    min-width: 0;
    padding: 25px;
    background: #fff;
    border: 1px solid #f6dce8;
    border-radius: 23px;
    box-shadow: 0 8px 25px rgba(190, 105, 145, .07);
}

.kk-dash-panel-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
}

.kk-dash-panel-heading h3 {
    margin: 5px 0 0;
    color: #713e58;
    font-size: 21px;
    font-weight: 800;
}

.kk-dash-panel-decoration {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 14px;
    background: #fff0f6;
    color: #df76a3;
    font-size: 25px;
}

.kk-dash-panel-description {
    margin: 0 0 20px;
    color: #a18494;
    font-size: 13px;
    line-height: 1.6;
}

/* MENU PINTASAN */

.kk-dash-shortcuts {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
}

.kk-dash-shortcuts > a {
    display: flex;
    align-items: center;
    gap: 13px;
    min-width: 0;
    padding: 14px;
    border: 1px solid #f7e1eb;
    border-radius: 16px;
    background: #fffafd;
    color: #75445c !important;
    text-decoration: none !important;
    transition: .2s ease;
}

.kk-dash-shortcuts > a:hover {
    background: #fff0f6;
    border-color: #efb5ce;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(218, 123, 163, .10);
}

.kk-dash-shortcuts > a > span {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 45px;
    height: 45px;
    flex-shrink: 0;
    border-radius: 14px;
    background: #ffeaf3;
    font-size: 22px;
}

.kk-dash-shortcuts > a:nth-child(2) > span {
    background: #f0eaff;
}

.kk-dash-shortcuts > a:nth-child(3) > span {
    background: #fff2df;
}

.kk-dash-shortcuts > a:nth-child(4) > span {
    background: #eaf8ed;
}

.kk-dash-shortcuts > a > div {
    display: flex;
    flex-direction: column;
    gap: 4px;
    flex: 1;
    min-width: 0;
}

.kk-dash-shortcuts > a strong {
    color: #75445c;
    font-size: 13px;
    font-weight: 800;
}

.kk-dash-shortcuts > a small {
    color: #a58b99;
    font-size: 11px;
    line-height: 1.5;
}

.kk-dash-shortcuts > a > b {
    color: #dc77a2;
    font-size: 20px;
    flex-shrink: 0;
}

/* PESANAN TERBARU */

.kk-dash-see-all {
    padding: 9px 13px;
    border-radius: 30px;
    background: #fff0f6;
    color: #cf6692 !important;
    text-decoration: none !important;
    font-size: 11px;
    font-weight: 800;
    white-space: nowrap;
    transition: .2s ease;
}

.kk-dash-see-all:hover {
    background: #f9dce9;
}

.kk-dash-order-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-top: 18px;
}

.kk-dash-order-item {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    padding: 13px;
    border: 1px solid #f7e8ef;
    border-radius: 15px;
    background: #fffafd;
    transition: .2s ease;
}

.kk-dash-order-item:hover {
    background: #fff3f8;
    border-color: #f1c6d9;
}

.kk-dash-order-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 13px;
    background: #ffeaf3;
    font-size: 19px;
}

.kk-dash-order-info {
    display: flex;
    flex-direction: column;
    gap: 5px;
    flex: 1;
    min-width: 0;
}

.kk-dash-order-info strong {
    color: #75445c;
    font-size: 12px;
    font-weight: 800;
}

.kk-dash-order-info small {
    overflow: hidden;
    color: #a58b99;
    font-size: 11px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.kk-dash-order-right {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 7px;
    flex-shrink: 0;
}

.kk-dash-order-right > strong {
    color: #75445c;
    font-size: 12px;
    font-weight: 800;
}

.kk-dash-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 5px 9px;
    border-radius: 30px;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.kk-dash-status.waiting {
    color: #a66b20;
    background: #fff2d9;
}

.kk-dash-status.processing {
    color: #8c62c2;
    background: #f1e9ff;
}

.kk-dash-status.ready {
    color: #27865b;
    background: #e4f8ed;
}

.kk-dash-status.done {
    color: #27865b;
    background: #e4f8ed;
}

.kk-dash-status.cancelled {
    color: #c45e70;
    background: #ffeaed;
}

/* PESANAN KOSONG */

.kk-dash-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 220px;
    padding: 25px;
    text-align: center;
    border: 1px dashed #efc6d9;
    border-radius: 18px;
    background: #fffafd;
}

.kk-dash-empty > span {
    margin-bottom: 12px;
    font-size: 43px;
}

.kk-dash-empty strong {
    color: #75445c;
    font-size: 15px;
}

.kk-dash-empty small {
    margin-top: 7px;
    color: #a58b99;
    font-size: 12px;
}

/* FOOTER */

.kk-dash-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 25px;
    padding: 18px 21px;
    border: 1px solid #f5dce8;
    border-radius: 17px;
    background: #fff7fb;
    color: #a27c90;
    font-size: 11px;
}

.kk-dash-footer span:first-child {
    color: #bd6e91;
    font-weight: 800;
}

/* RESPONSIVE */

@media (max-width: 1050px) {
    .kk-dash-panels {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 600px) {
    .kk-dash-chart,
    .kk-dash-recent {
        padding: 17px;
    }

    .kk-dash-panel-heading h3 {
        font-size: 18px;
    }

    .kk-dash-order-item {
        gap: 8px;
        padding: 10px;
    }

    .kk-dash-order-icon {
        width: 36px;
        height: 36px;
    }

    .kk-dash-order-info strong,
    .kk-dash-order-right > strong {
        font-size: 10px;
    }

    .kk-dash-status {
        padding: 4px 7px;
        font-size: 9px;
    }

    .kk-dash-footer {
        flex-direction: column;
        align-items: flex-start;
    }
}
</style>

<div class="kk-dash">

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
            <a href="index.php" class="active"><span>⌂</span>Dashboard</a>
            <a href="orders.php"><span>🛍</span>Pesanan</a>
            <a href="antrean.php"><span>🎟️</span>Antrean Digital</a>
            <a href="products.php"><span>🍱</span>Produk</a>
            <a href="reports.php"><span>📊</span>Laporan</a>
        </nav>

        <div class="kk-dash-sidebar-bottom">
            <div class="kk-dash-sidebar-note">
                <span>🌸</span>
                <strong>Semangat hari ini!</strong>
                <small>Layani setiap pesanan dengan senyuman.</small>
            </div>

            <a href="logout.php" class="kk-dash-logout">
                <span>↪</span>Keluar
            </a>
        </div>

    </aside>

    <main class="kk-dash-main">

        <div class="kk-dash-topbar">
            <div>
                <span class="kk-dash-breadcrumb">KantinKita / Admin</span>
                <h2>Dashboard</h2>
            </div>

            <div class="kk-dash-topbar-right">
                <span class="kk-dash-date">📅 <?= date('d F Y') ?></span>
                <div class="kk-dash-top-avatar">👩🏻‍🍳</div>
            </div>
        </div>

        <section class="kk-dash-hero">
            <div class="kk-dash-hero-content">
                <span class="kk-dash-eyebrow">♡ WELCOME BACK, ADMIN ♡</span>

                <h1>Halo, <?= e($_SESSION['admin_name'] ?? 'Admin') ?>! 🌷</h1>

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
                <div class="kk-dash-hero-chef">👩🏻‍🍳</div>
                <span class="kk-dash-hero-sparkle">✦</span>
                <span class="kk-hero-heart-one">♡</span>
                <span class="kk-hero-heart-two">♥</span>
                <span class="kk-hero-star">✧</span>
            </div>
        </section>

        <section class="kk-dash-section">
            <div class="kk-dash-section-heading">
                <div>
                    <span class="kk-dash-eyebrow">OVERVIEW</span>
                    <h2>Ringkasan Kantin 🌸</h2>
                    <p>Pantau aktivitas KantinKita dengan mudah.</p>
                </div>
            </div>

            <div class="kk-dash-stats">

                <div class="kk-dash-stat-card">
                    <div class="kk-dash-stat-top">
                        <span>Total Pesanan</span>
                        <div class="kk-dash-stat-icon">🛍</div>
                    </div>
                    <strong><?= number_format($count) ?></strong>
                    <small>Seluruh pesanan masuk</small>
                </div>

                <div class="kk-dash-stat-card">
                    <div class="kk-dash-stat-top">
                        <span>Menunggu</span>
                        <div class="kk-dash-stat-icon">⏳</div>
                    </div>
                    <strong><?= number_format($pending) ?></strong>
                    <small>Pesanan perlu diperiksa</small>
                </div>

                <div class="kk-dash-stat-card">
                    <div class="kk-dash-stat-top">
                        <span>Total Penjualan</span>
                        <div class="kk-dash-stat-icon">💰</div>
                    </div>
                    <strong><?= e(rupiah($sales)) ?></strong>
                    <small>Pesanan selain dibatalkan</small>
                </div>

                <div class="kk-dash-stat-card">
                    <div class="kk-dash-stat-top">
                        <span>Total Produk</span>
                        <div class="kk-dash-stat-icon">🍱</div>
                    </div>
                    <strong><?= number_format($products) ?></strong>
                    <small>Produk dalam katalog</small>
                </div>

            </div>
        </section>

        <section class="kk-dash-panels">

            <!-- MENU PINTASAN -->
            <div class="kk-dash-chart">

                <div class="kk-dash-panel-heading">
                    <div>
                        <span class="kk-dash-eyebrow">QUICK ACCESS</span>
                        <h3>Menu Pintasan</h3>
                    </div>
                    <span class="kk-dash-panel-decoration">♡</span>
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

                    <a href="antrean.php">
                        <span>🎟️</span>
                        <div>
                            <strong>Antrean Digital</strong>
                            <small>Pantau antrean pesanan kantin</small>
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
                        <span class="kk-dash-eyebrow">LATEST ACTIVITY</span>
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
                        <small>Pesanan pelanggan akan muncul di sini.</small>
                    </div>

                <?php else: ?>

                    <div class="kk-dash-order-list">

                        <?php foreach ($recent as $o): ?>

                            <?php
                            $status = (string) ($o['status'] ?? 'Menunggu');
                            $statusClass = 'waiting';

                            if (stripos($status, 'siap') !== false) {
                                $statusClass = 'ready';
                            } elseif (stripos($status, 'proses') !== false) {
                                $statusClass = 'processing';
                            } elseif (stripos($status, 'selesai') !== false) {
                                $statusClass = 'done';
                            } elseif (stripos($status, 'batal') !== false) {
                                $statusClass = 'cancelled';
                            }
                            ?>

                            <div class="kk-dash-order-item">

                                <div class="kk-dash-order-icon">🧾</div>

                                <div class="kk-dash-order-info">
                                    <strong>Pesanan #<?= e($o['id'] ?? '') ?></strong>
                                    <small><?= e($o['customer_name'] ?? 'Pelanggan') ?></small>
                                </div>

                                <div class="kk-dash-order-right">
                                    <strong>
                                        <?= e(rupiah((int) ($o['total'] ?? 0))) ?>
                                    </strong>

                                    <span class="kk-dash-status <?= e($statusClass) ?>">
                                        <?= e($status) ?>
                                    </span>
                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>

            </div>

        </section>

        <div class="kk-dash-footer">
            <span>♡ KantinKita Admin Dashboard</span>
            <span>Dibuat dengan cinta untuk kantin kampus 🌸</span>
        </div>

    </main>
</div>

<?php
require_once __DIR__ . '/../partials/footer.php';
?>
