<?php
require_once __DIR__ . '/../config.php';
require_admin();

$pdo = db();

// ========================================
// PROSES TAMBAH DAN HAPUS PRODUK
// ========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // HAPUS PRODUK
    if ($action === 'delete') {

        $id = (int) ($_POST['id'] ?? 0);

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'DELETE FROM products WHERE id = ?'
            );
            $stmt->execute([$id]);

            flash('Produk berhasil dihapus.');
        }

        redirect('products.php');
    }

    // TAMBAH PRODUK
    if ($action === 'add') {

        $name = trim($_POST['name'] ?? '');
        $category = trim($_POST['category'] ?? 'Makanan');
        $price = max(0, (int) ($_POST['price'] ?? 0));
        $emoji = trim($_POST['emoji'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $allowedCategories = [
            'Makanan',
            'Snack',
            'Minuman'
        ];

        if (!in_array($category, $allowedCategories, true)) {
            $category = 'Makanan';
        }

        // Nama dan harga wajib diisi
        if ($name === '' || $price <= 0) {

            flash('Nama dan harga produk wajib diisi.', 'error');
            redirect('products.php');
        }

        // Foto wajib diunggah untuk produk baru
        if (
            !isset($_FILES['image']) ||
            $_FILES['image']['error'] !== UPLOAD_ERR_OK
        ) {
            flash('Silakan pilih foto produk terlebih dahulu.', 'error');
            redirect('products.php');
        }

        $file = $_FILES['image'];

        // Maksimal ukuran foto 5 MB
        if ($file['size'] > 5 * 1024 * 1024) {

            flash('Ukuran foto maksimal 5 MB.', 'error');
            redirect('products.php');
        }

        // Memeriksa jenis file berdasarkan MIME
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        $allowedImages = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif'
        ];

        if (!isset($allowedImages[$mime])) {

            flash('Foto harus berformat JPG, PNG, WEBP, atau GIF.', 'error');
            redirect('products.php');
        }

        // Memastikan file benar-benar gambar
        if (getimagesize($file['tmp_name']) === false) {

            flash('File yang dipilih bukan gambar yang valid.', 'error');
            redirect('products.php');
        }

        // Membuat folder penyimpanan foto jika belum ada
        $uploadDir = dirname(__DIR__) . '/uploads/products/';

        if (
            !is_dir($uploadDir) &&
            !mkdir($uploadDir, 0755, true)
        ) {
            flash('Folder penyimpanan foto gagal dibuat.', 'error');
            redirect('products.php');
        }

        // Nama file dibuat unik agar tidak bertabrakan
        $extension = $allowedImages[$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $extension;

        $destination = $uploadDir . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {

            flash('Foto produk gagal diunggah.', 'error');
            redirect('products.php');
        }

        // Alamat foto yang disimpan ke database
        $imageUrl = 'uploads/products/' . $filename;

        // Emoji boleh dikosongkan
        $stmt = $pdo->prepare(
            'INSERT INTO products
            (name, category, description, price, emoji, image_url)
            VALUES (?, ?, ?, ?, ?, ?)'
        );

        $stmt->execute([
            $name,
            $category,
            $description,
            $price,
            $emoji,
            $imageUrl
        ]);

        flash('Produk dan foto berhasil ditambahkan.');

        redirect('products.php');
    }
}

// ========================================
// MENGAMBIL DAFTAR PRODUK
// ========================================

$products = get_products(true);

$pageTitle = 'Kelola Produk';

require_once __DIR__ . '/../partials/header.php';
?>

<div class="kk-products-page">

    <!-- JUDUL -->
    <section class="kk-products-heading">

        <div>
            <span class="kk-products-eyebrow">
                PENGELOLAAN KANTIN
            </span>

            <h1>Menu & Produk 🍓</h1>

            <p>
                Kelola koleksi makanan dan minuman favorit pelanggan.
            </p>
        </div>

        <div class="kk-products-heading-art">
            🧁
        </div>

    </section>

    <!-- NAVIGASI -->
    <nav class="kk-products-nav">

        <a href="index.php">⌂ Dashboard</a>

        <a href="orders.php">🛍 Pesanan</a>

        <a href="products.php" class="active">
            🍱 Produk
        </a>

        <a href="reports.php">📊 Laporan</a>

        <a href="logout.php" class="kk-products-logout">
            ↪ Keluar
        </a>

    </nav>

    <!-- FORM TAMBAH PRODUK -->
    <section class="kk-products-form-card">

        <div class="kk-products-form-heading">

            <div class="kk-products-form-icon">
                ✨
            </div>

            <div>
                <span class="kk-products-eyebrow">
                    PRODUCT CREATION
                </span>

                <h2>Tambah Produk Baru</h2>

                <p>
                    Tambahkan menu favorit baru ke katalog KantinKita.
                </p>
            </div>

        </div>

        <form
            method="post"
            class="kk-products-form"
            enctype="multipart/form-data"
        >

            <input type="hidden" name="action" value="add">

            <div class="kk-products-field">
                <label for="product-name">Nama Produk *</label>

                <input
                    id="product-name"
                    type="text"
                    name="name"
                    placeholder="Contoh: Pisang Goreng"
                    required
                >
            </div>

            <div class="kk-products-form-grid">

                <div class="kk-products-field">
                    <label for="product-category">Kategori *</label>

                    <select
                        id="product-category"
                        name="category"
                        required
                    >
                        <option value="Makanan">🍚 Makanan</option>
                        <option value="Snack">🍟 Snack</option>
                        <option value="Minuman">🥤 Minuman</option>
                    </select>
                </div>

                <div class="kk-products-field">
                    <label for="product-price">Harga (Rp) *</label>

                    <input
                        id="product-price"
                        type="number"
                        min="1"
                        name="price"
                        placeholder="Contoh: 5000"
                        required
                    >
                </div>

            </div>

            <!-- FOTO PRODUK -->
            <div class="kk-products-field">
                <label for="product-image">
                    Foto Asli Produk *
                </label>

                <input
                    id="product-image"
                    type="file"
                    name="image"
                    accept="image/jpeg,image/png,image/webp,image/gif"
                    required
                >

                <small>
                    Pilih foto asli produk dari komputer.
                    Format JPG, PNG, WEBP, atau GIF. Maksimal 5 MB.
                </small>
            </div>

            <!-- EMOJI OPSIONAL -->
            <div class="kk-products-field">
                <label for="product-emoji">
                    Emoji Produk (Opsional)
                </label>

                <input
                    id="product-emoji"
                    type="text"
                    name="emoji"
                    placeholder="Boleh dikosongkan"
                    maxlength="20"
                >

                <small>
                    Tidak wajib diisi karena produk sudah menggunakan foto asli.
                </small>
            </div>

            <!-- DESKRIPSI -->
            <div class="kk-products-field">
                <label for="product-description">
                    Deskripsi Produk (Opsional)
                </label>

                <textarea
                    id="product-description"
                    name="description"
                    rows="3"
                    placeholder="Tuliskan deskripsi singkat produk..."
                ></textarea>
            </div>

            <button type="submit" class="kk-products-submit">
                <span>＋</span>
                Tambah Produk
            </button>

        </form>

    </section>

    <!-- DAFTAR PRODUK -->
    <section class="kk-products-list-section">

        <div class="kk-products-list-heading">

            <div>
                <span class="kk-products-eyebrow">
                    OUR COLLECTION
                </span>

                <h2>Produk Tersedia 🌸</h2>

                <p>
                    Semua menu yang tersedia di KantinKita.
                </p>
            </div>

            <span class="kk-products-count">
                <?= count($products) ?> Produk
            </span>

        </div>

        <?php if (empty($products)): ?>

            <div class="kk-products-empty">
                <span>🧁</span>
                <h3>Belum ada produk</h3>
                <p>Silakan tambahkan produk pertama kamu.</p>
            </div>

        <?php else: ?>

            <div class="kk-products-grid">

                <?php foreach ($products as $p): ?>

                    <?php
                    $category = (string) ($p['category'] ?? 'Makanan');

                    $categoryClass = 'food';

                    if ($category === 'Snack') {
                        $categoryClass = 'snack';
                    } elseif ($category === 'Minuman') {
                        $categoryClass = 'drink';
                    }

                    $imageUrl = trim((string) ($p['image_url'] ?? ''));

                    // Foto lokal perlu ../ karena halaman berada di folder admin
                    if (strpos($imageUrl, 'uploads/') === 0) {
                        $imageSrc = '../' . $imageUrl;
                    } else {
                        $imageSrc = $imageUrl;
                    }
                    ?>

                    <article class="kk-product-card">

                        <div class="kk-product-image-area">

                            <?php if ($imageSrc !== ''): ?>

                                <img
                                    class="kk-product-photo"
                                    src="<?= e($imageSrc) ?>"
                                    alt="<?= e($p['name']) ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="kk-product-emoji">
                                    <?= e($p['emoji'] ?? '🍱') ?>
                                </div>

                            <?php endif; ?>

                            <span class="kk-product-category <?= $categoryClass ?>">
                                <?= e($category) ?>
                            </span>

                        </div>

                        <div class="kk-product-card-info">

                            <h3>
                                <?= e($p['name']) ?>
                            </h3>

                            <?php if (!empty($p['description'])): ?>

                                <p>
                                    <?= e($p['description']) ?>
                                </p>

                            <?php else: ?>

                                <p class="kk-product-no-description">
                                    Menu lezat pilihan KantinKita.
                                </p>

                            <?php endif; ?>

                            <div class="kk-product-card-bottom">

                                <div>
                                    <small>Harga produk</small>

                                    <strong>
                                        <?= e(rupiah((int) $p['price'])) ?>
                                    </strong>
                                </div>

                                <form method="post">

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="delete"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int) $p['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="kk-product-delete"
                                        data-confirm="Yakin ingin menghapus produk ini?"
                                    >
                                        Hapus
                                    </button>

                                </form>

                            </div>

                        </div>

                    </article>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

    <div class="kk-products-footer">
        ♡ KantinKita · Sajikan kebahagiaan di setiap menu.
    </div>

</div>

<?php
require_once __DIR__ . '/../partials/footer.php';
?>
