<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    // Railway MySQL: use MYSQL_URL first, then DATABASE_URL, then MYSQL* variables.
    $url = getenv('MYSQL_URL') ?: getenv('DATABASE_URL') ?: '';
    $parts = $url !== '' ? parse_url($url) : false;

    // Only accept a MySQL URL. If DATABASE_URL points to another engine,
    // fall back to the explicit MYSQLHOST / MYSQLDATABASE variables below.
    if (is_array($parts) && strtolower($parts['scheme'] ?? '') === 'mysql' && !empty($parts['host'])) {
        $host = $parts['host'];
        $port = (int)($parts['port'] ?? (getenv('MYSQLPORT') ?: 3306));
        $database = ltrim($parts['path'] ?? '', '/');
        $username = urldecode($parts['user'] ?? '');
        $password = urldecode($parts['pass'] ?? '');
    } elseif (getenv('MYSQLHOST') && getenv('MYSQLDATABASE') && getenv('MYSQLUSER')) {
        $host = getenv('MYSQLHOST');
        $port = (int)(getenv('MYSQLPORT') ?: 3306);
        $database = getenv('MYSQLDATABASE');
        $username = getenv('MYSQLUSER');
        $password = getenv('MYSQLPASSWORD') ?: '';
    } else {
        // SQLite is only for local testing, not Railway production.
        if (getenv('RAILWAY_ENVIRONMENT')) {
            throw new RuntimeException('Variabel koneksi MySQL Railway belum lengkap.');
        }
        $dir = __DIR__ . '/storage';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $pdo = new PDO('sqlite:' . $dir . '/kantin.sqlite', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        initialize_database($pdo);
        return $pdo;
    }

    if ($database === '' || $username === '') {
        throw new RuntimeException('Nama database atau username MySQL kosong. Periksa variabel Railway.');
    }

    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    initialize_database($pdo);
    return $pdo;
}

function initialize_database(PDO $pdo): void {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if ($driver === 'mysql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS products (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            category VARCHAR(80) NOT NULL,
            description TEXT NULL,
            price INT NOT NULL,
            emoji VARCHAR(20) DEFAULT '🍱',
            image_url VARCHAR(500) DEFAULT NULL,
            available TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        try { $pdo->exec('ALTER TABLE products ADD COLUMN image_url VARCHAR(500) DEFAULT NULL'); } catch (PDOException $e) { if (stripos($e->getMessage(), 'duplicate') === false && stripos($e->getMessage(), 'exists') === false) throw $e; }

        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            customer_name VARCHAR(150) NOT NULL,
            student_id VARCHAR(80) DEFAULT '',
            phone VARCHAR(50) DEFAULT '',
            pickup_time VARCHAR(80) DEFAULT '',
            notes TEXT NULL,
            total INT NOT NULL,
            status VARCHAR(30) DEFAULT 'Menunggu',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            order_id INT UNSIGNED NOT NULL,
            product_id INT UNSIGNED NULL,
            product_name VARCHAR(150) NOT NULL,
            quantity INT NOT NULL,
            price INT NOT NULL,
            CONSTRAINT fk_order_items_order FOREIGN KEY (order_id)
                REFERENCES orders(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(80) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } else {
        // Local SQLite schema.
        $pdo->exec("CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, category TEXT NOT NULL, description TEXT DEFAULT '', price INTEGER NOT NULL, emoji TEXT DEFAULT '🍱', available INTEGER DEFAULT 1, created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $cols = $pdo->query('PRAGMA table_info(products)')->fetchAll();
        if (!in_array('image_url', array_column($cols, 'name'), true)) $pdo->exec('ALTER TABLE products ADD COLUMN image_url TEXT DEFAULT NULL');
        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_name TEXT NOT NULL, student_id TEXT DEFAULT '', phone TEXT DEFAULT '', pickup_time TEXT DEFAULT '', notes TEXT DEFAULT '', total INTEGER NOT NULL, status TEXT DEFAULT 'Menunggu', created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL, product_id INTEGER, product_name TEXT NOT NULL, quantity INTEGER NOT NULL, price INTEGER NOT NULL)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL)");
    }

    // Tambahkan katalog awal hanya untuk produk yang belum ada; produk lama/pesanan tidak dihapus.
    $seed = [
        ['Kentang Goreng','Snack','Kentang goreng renyah dengan saus.',10000,'🍟','https://images.unsplash.com/photo-1573080496219-bb080dd4f877?w=900&q=85'],
        ['Nasi Goreng','Makanan','Nasi goreng kampung dengan telur dan kerupuk.',15000,'🍳','https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=900&q=85'],
        ['Nasi Ayam Geprek','Makanan','Nasi hangat dengan ayam geprek dan sambal.',18000,'🍗','https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=900&q=85'],
        ['Nasi Telur','Makanan','Nasi hangat dengan telur ceplok dan sambal.',12000,'🍳','https://images.unsplash.com/photo-1512058564366-18510be2db19?w=900&q=85'],
        ['Mie Goreng','Makanan','Mie goreng gurih dengan sayuran.',13000,'🍜','https://images.unsplash.com/photo-1569058242253-92a9c755a0ec?w=900&q=85'],
        ['Mie Ayam','Makanan','Mie ayam dengan topping ayam berbumbu.',14000,'🍜','https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=900&q=85'],
        ['Bakso','Makanan','Bakso sapi kuah hangat dengan mie.',14000,'🍲','https://images.unsplash.com/photo-1547592180-85f173990554?w=900&q=85'],
        ['Soto Ayam','Makanan','Soto ayam kuah kuning dengan nasi.',15000,'🍲','https://images.unsplash.com/photo-1547592180-85f173990554?w=900&q=85'],
        ['Ayam Penyet','Makanan','Ayam penyet dengan sambal dan lalapan.',18000,'🍗','https://images.unsplash.com/photo-1604908176997-125f25cc6f3d?w=900&q=85'],
        ['Es Teh Manis','Minuman','Teh manis dingin menyegarkan.',5000,'🥤','https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=900&q=85'],
        ['Es Teh Jeruk','Minuman','Teh dingin dengan rasa jeruk segar.',7000,'🍹','https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=900&q=85'],
        ['Air Mineral','Minuman','Air mineral dingin.',4000,'💧','https://images.unsplash.com/photo-1523362628745-0c100150b504?w=900&q=85'],
        ['Es Milo','Minuman','Minuman cokelat Milo dingin dan creamy.',8000,'🥤','https://images.unsplash.com/photo-1572490122747-3968b75cc699?w=900&q=85'],
        ['White Coffee','Minuman','Kopi putih creamy, tersedia dingin.',8000,'☕','https://images.unsplash.com/photo-1461023058943-07fcbe16d735?w=900&q=85'],
        ['Es Cokelat','Minuman','Susu cokelat dingin.',9000,'🥤','https://images.unsplash.com/photo-1572490122747-3968b75cc699?w=900&q=85'],
        ['Kopi Susu','Minuman','Kopi susu gula aren dingin.',10000,'☕','https://images.unsplash.com/photo-1461023058943-07fcbe16d735?w=900&q=85'],
        ['Jus Alpukat','Minuman','Jus alpukat segar.',12000,'🥑','https://images.unsplash.com/photo-1622597467836-f3285f2131b8?w=900&q=85'],
        ['Jus Mangga','Minuman','Jus mangga manis dan segar.',10000,'🥭','https://images.unsplash.com/photo-1546173159-315724a31696?w=900&q=85'],
        ['Es Cappuccino','Minuman','Kopi cappuccino dingin.',10000,'☕','https://images.unsplash.com/photo-1461023058943-07fcbe16d735?w=900&q=85'],
    ];
    $check = $pdo->prepare('SELECT id, image_url FROM products WHERE name = ? LIMIT 1');
    $insert = $pdo->prepare('INSERT INTO products(name, category, description, price, emoji, image_url) VALUES(?, ?, ?, ?, ?, ?)');
    $setImage = $pdo->prepare('UPDATE products SET image_url = ? WHERE id = ? AND (image_url IS NULL OR image_url = \'\')');
    foreach ($seed as $item) {
        $check->execute([$item[0]]);
        $existing = $check->fetch();
        if (!$existing) $insert->execute($item);
        elseif (empty($existing['image_url'])) $setImage->execute([$item[5], $existing['id']]);
    }

    if ((int)$pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() === 0) {
        $stmt = $pdo->prepare('INSERT INTO admins(username, password) VALUES(?, ?)');
        $stmt->execute(['admin', password_hash(getenv('ADMIN_PASSWORD') ?: 'kantin123', PASSWORD_DEFAULT)]);
    }
}

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($number): string {
    return 'Rp' . number_format((float)$number, 0, ',', '.');
}

function get_products(bool $all = false): array {
    $sql = 'SELECT * FROM products' . ($all ? '' : ' WHERE available = 1') . ' ORDER BY id DESC';
    return db()->query($sql)->fetchAll();
}

function cart_count(): int {
    return array_sum($_SESSION['cart'] ?? []);
}

function is_admin(): bool {
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void {
    if (!is_admin()) {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

        $loginPath = strpos($script, '/admin/') !== false
            ? '../login.php'
            : 'login.php';

        header('Location: ' . $loginPath);
        exit;
    }
}

function flash(string $message, string $type = 'success'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}
