<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../queue.php';

require_admin();

$pdo = db();
queue_ensure_schema($pdo);

// Memproses perubahan status pesanan.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allowedStatuses = [
        'Menunggu',
        'Diproses',
        'Siap Diambil',
        'Selesai',
        'Dibatalkan'
    ];

    $newStatus = $_POST['status'] ?? 'Menunggu';
    $orderId = (int) ($_POST['id'] ?? 0);

    if (in_array($newStatus, $allowedStatuses, true) && $orderId > 0) {
        $stmt = $pdo->prepare(
            'UPDATE orders SET status = ? WHERE id = ?'
        );
        $stmt->execute([$newStatus, $orderId]);

        flash('Status pesanan berhasil diperbarui.');
    }

    redirect('orders.php');
}

$pageTitle = 'Kelola Pesanan';

// Mengambil seluruh pesanan.
$orders = $pdo->query(
    'SELECT * FROM orders ORDER BY id DESC'
)->fetchAll();

// Menghitung ringkasan pesanan.
$totalOrders = count($orders);
$waitingOrders = 0;
$processingOrders = 0;
$readyOrders = 0;
$completedOrders = 0;

foreach ($orders as $order) {
    $status = $order['status'] ?? 'Menunggu';

    if ($status === 'Menunggu') {
        $waitingOrders++;
    } elseif ($status === 'Diproses') {
        $processingOrders++;
    } elseif ($status === 'Siap Diambil') {
        $readyOrders++;
    } elseif ($status === 'Selesai') {
        $completedOrders++;
    }
}

// Membuat kode nomor antrean.
function admin_queue_code(array $order): string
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

require_once __DIR__ . '/../partials/header.php';
?>

<!-- JUDUL HALAMAN -->
<section class="kk-orders-heading">
    <div>
        <span class="kk-orders-eyebrow">PENGELOLAAN KANTIN</span>
        <h1>Daftar Pesanan 🛍️</h1>
        <p>Kelola dan pantau semua pesanan pelanggan KantinKita.</p>
    </div>

    <div class="kk-orders-heading-icon">🧁</div>
</section>


<!-- NAVIGASI ADMIN -->
<nav class="kk-orders-nav">

    <a href="index.php">
        ⌂ Dashboard
    </a>

    <a href="orders.php" class="active">
        🛍 Pesanan
    </a>

    <a href="antrean.php">
        🎟️ Antrean Digital
    </a>

    <a href="products.php">
        🍱 Produk
    </a>

    <a href="reports.php">
        📊 Laporan
    </a>

    <a href="logout.php" class="kk-orders-logout">
        ↪ Keluar
    </a>

</nav>


<!-- RINGKASAN PESANAN -->
<section class="kk-orders-stats">

    <div class="kk-orders-stat">
        <div class="kk-orders-stat-icon pink">🛍️</div>

        <div>
            <small>Total Pesanan</small>
            <strong><?= number_format($totalOrders) ?></strong>
            <span>Semua pesanan masuk</span>
        </div>
    </div>


    <div class="kk-orders-stat">
        <div class="kk-orders-stat-icon orange">⏳</div>

        <div>
            <small>Menunggu</small>
            <strong><?= number_format($waitingOrders) ?></strong>
            <span>Perlu diperiksa</span>
        </div>
    </div>


    <div class="kk-orders-stat">
        <div class="kk-orders-stat-icon purple">🍳</div>

        <div>
            <small>Diproses</small>
            <strong><?= number_format($processingOrders) ?></strong>
            <span>Sedang disiapkan</span>
        </div>
    </div>


    <div class="kk-orders-stat">
        <div class="kk-orders-stat-icon green">✓</div>

        <div>
            <small>Selesai</small>
            <strong><?= number_format($completedOrders) ?></strong>
            <span>Pesanan selesai</span>
        </div>
    </div>

</section>


<!-- TABEL SEMUA PESANAN -->
<section class="kk-orders-card">

    <div class="kk-orders-card-heading">

        <div>
            <span class="kk-orders-eyebrow">ORDER MANAGEMENT</span>
            <h2>Semua Pesanan</h2>
            <p>Periksa detail dan perbarui status pesanan pelanggan.</p>
        </div>

        <span class="kk-orders-total">
            <?= number_format($totalOrders) ?> Pesanan
        </span>

    </div>


    <?php if (empty($orders)): ?>

        <div class="kk-orders-empty">
            <span>🧁</span>
            <h3>Belum ada pesanan</h3>
            <p>Pesanan pelanggan akan muncul di halaman ini.</p>
        </div>

    <?php else: ?>

        <div class="kk-orders-table-wrap">

            <table class="kk-orders-table">

                <thead>
                    <tr>
                        <th>Nomor Antrean</th>
                        <th>Kode Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Kontak</th>
                        <th>Total</th>
                        <th>Pengambilan</th>
                        <th>Status</th>
                        <th>Perbarui</th>
                    </tr>
                </thead>


                <tbody>

                    <?php foreach ($orders as $o): ?>

                        <?php
                        $status = (string) ($o['status'] ?? 'Menunggu');

                        $statusClass = 'waiting';

                        if ($status === 'Diproses') {
                            $statusClass = 'processing';
                        } elseif ($status === 'Siap Diambil') {
                            $statusClass = 'ready';
                        } elseif ($status === 'Selesai') {
                            $statusClass = 'completed';
                        } elseif ($status === 'Dibatalkan') {
                            $statusClass = 'cancelled';
                        }
                        ?>

                        <tr>

                            <td>
                                <strong class="kk-orders-queue">
                                    <?= e(admin_queue_code($o)) ?>
                                </strong>
                            </td>


                            <td>
                                <strong class="kk-orders-code">
                                    #<?= (int) $o['id'] ?>
                                </strong>

                                <small class="kk-orders-date">
                                    <?= e($o['created_at'] ?? '-') ?>
                                </small>
                            </td>


                            <td>
                                <strong class="kk-orders-customer">
                                    <?= e($o['customer_name'] ?? 'Pelanggan') ?>
                                </strong>

                                <small class="kk-orders-date">
                                    <?= e($o['student_id'] ?? '-') ?>
                                </small>
                            </td>


                            <td>
                                <?= e($o['phone'] ?? '-') ?>
                            </td>


                            <td>
                                <strong class="kk-orders-price">
                                    <?= e(rupiah((int) ($o['total'] ?? 0))) ?>
                                </strong>
                            </td>


                            <td>
                                <span class="kk-orders-pickup">
                                    <?= e($o['pickup_time'] ?? '-') ?>
                                </span>
                            </td>


                            <td>
                                <span class="kk-orders-status <?= e($statusClass) ?>">
                                    <?= e($status) ?>
                                </span>
                            </td>


                            <td>

                                <form class="kk-orders-update" method="post">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $o['id'] ?>"
                                    >

                                    <select
                                        name="status"
                                        aria-label="Ubah status pesanan"
                                    >

                                        <?php foreach (
                                            [
                                                'Menunggu',
                                                'Diproses',
                                                'Siap Diambil',
                                                'Selesai',
                                                'Dibatalkan'
                                            ] as $st
                                        ): ?>

                                            <option
                                                value="<?= e($st) ?>"
                                                <?= $status === $st ? 'selected' : '' ?>
                                            >
                                                <?= e($st) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>


                                    <button type="submit">
                                        Simpan
                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</section>


<!-- FOOTER -->
<div class="kk-orders-footer">
    ♡ KantinKita · Kelola pesanan dengan sepenuh hati.
</div>


<?php
require_once __DIR__ . '/../partials/footer.php';
?>
