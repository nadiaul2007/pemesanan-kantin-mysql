<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    // Railway MySQL: set DATABASE_URL to the MySQL service's MYSQL_URL.
    // PostgreSQL is also supported; local development falls back to SQLite.
    $url = getenv('DATABASE_URL') ?: getenv('MYSQL_URL') ?: '';
    if ($url !== '') {
        $u = parse_url($url);
        if (!$u || empty($u['host'])) throw new RuntimeException('URL database tidak valid.');
        $scheme = strtolower($u['scheme'] ?? '');
        $host = $u['host'];
        $port = $u['port'] ?? null;
        $dbname = ltrim($u['path'] ?? '', '/');
        $user = urldecode($u['user'] ?? '');
        $pass = urldecode($u['pass'] ?? '');
        if ($scheme === 'mysql') {
            $dsn = 'mysql:host='.$host.';port='.($port ?: 3306).';dbname='.$dbname.';charset=utf8mb4';
        } elseif ($scheme === 'postgres' || $scheme === 'postgresql') {
            $dsn = 'pgsql:host='.$host.';port='.($port ?: 5432).';dbname='.$dbname;
        } else {
            throw new RuntimeException('Jenis database tidak didukung: '.$scheme);
        }
        $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    } else {
        $dir = __DIR__ . '/storage';
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $pdo = new PDO('sqlite:'.$dir.'/kantin.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    }
    initialize_database($pdo);
    return $pdo;
}
function initialize_database(PDO $pdo): void {
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'pgsql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS products (id SERIAL PRIMARY KEY, name VARCHAR(150) NOT NULL, category VARCHAR(80) NOT NULL, description TEXT DEFAULT '', price INTEGER NOT NULL, emoji VARCHAR(20) DEFAULT '🍱', available BOOLEAN DEFAULT TRUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (id SERIAL PRIMARY KEY, customer_name VARCHAR(150) NOT NULL, student_id VARCHAR(80) DEFAULT '', phone VARCHAR(50) DEFAULT '', pickup_time VARCHAR(80) DEFAULT '', notes TEXT DEFAULT '', total INTEGER NOT NULL, status VARCHAR(30) DEFAULT 'Menunggu', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (id SERIAL PRIMARY KEY, order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE, product_id INTEGER, product_name VARCHAR(150) NOT NULL, quantity INTEGER NOT NULL, price INTEGER NOT NULL)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (id SERIAL PRIMARY KEY, username VARCHAR(80) UNIQUE NOT NULL, password VARCHAR(255) NOT NULL)");
    } elseif ($driver === 'mysql') {
        $pdo->exec("CREATE TABLE IF NOT EXISTS products (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, category VARCHAR(80) NOT NULL, description TEXT NULL, price INT NOT NULL, emoji VARCHAR(20) DEFAULT '🍱', available TINYINT(1) DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, customer_name VARCHAR(150) NOT NULL, student_id VARCHAR(80) DEFAULT '', phone VARCHAR(50) DEFAULT '', pickup_time VARCHAR(80) DEFAULT '', notes TEXT NULL, total INT NOT NULL, status VARCHAR(30) DEFAULT 'Menunggu', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id INT UNSIGNED NOT NULL, product_id INT UNSIGNED NULL, product_name VARCHAR(150) NOT NULL, quantity INT NOT NULL, price INT NOT NULL, CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(80) UNIQUE NOT NULL, password VARCHAR(255) NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, category TEXT NOT NULL, description TEXT DEFAULT '', price INTEGER NOT NULL, emoji TEXT DEFAULT '🍱', available INTEGER DEFAULT 1, created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, customer_name TEXT NOT NULL, student_id TEXT DEFAULT '', phone TEXT DEFAULT '', pickup_time TEXT DEFAULT '', notes TEXT DEFAULT '', total INTEGER NOT NULL, status TEXT DEFAULT 'Menunggu', created_at TEXT DEFAULT CURRENT_TIMESTAMP)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL, product_id INTEGER, product_name TEXT NOT NULL, quantity INTEGER NOT NULL, price INTEGER NOT NULL)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS admins (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, password TEXT NOT NULL)");
    }
    if ((int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() === 0) {
        $seed = [
          ['Nasi Ayam Crispy','Makanan','Nasi hangat dengan ayam crispy dan saus spesial.',15000,'🍗'],
          ['Mie Pedas Korea','Makanan','Mie kenyal dengan level pedas pilihan.',13000,'🍜'],
          ['Rice Bowl Beef','Makanan','Nasi dengan beef yakiniku gurih.',18000,'🍛'],
          ['Kentang Goreng','Snack','Kentang goreng renyah teman belajar.',10000,'🍟'],
          ['Es Teh Lemon','Minuman','Teh segar dengan lemon.',7000,'🍋'],
          ['Es Cokelat','Minuman','Cokelat dingin creamy.',10000,'🥤']
        ];
        $s=$pdo->prepare("INSERT INTO products(name,category,description,price,emoji) VALUES(?,?,?,?,?)");
        foreach($seed as $r) $s->execute($r);
    }
    if ((int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn() === 0) {
        $s=$pdo->prepare("INSERT INTO admins(username,password) VALUES(?,?)");
        $s->execute(['admin', password_hash(getenv('ADMIN_PASSWORD') ?: 'kantin123', PASSWORD_DEFAULT)]);
    }
}
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rupiah($n): string { return 'Rp'.number_format((float)$n, 0, ',', '.'); }
function get_products(bool $all=false): array {
    $sql='SELECT * FROM products'.($all?'':' WHERE available = '.(db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='pgsql'?'TRUE':'1')).' ORDER BY id DESC';
    return db()->query($sql)->fetchAll();
}
function cart_count(): int { return array_sum($_SESSION['cart'] ?? []); }
function is_admin(): bool { return !empty($_SESSION['admin_id']); }
function require_admin(): void { if (!is_admin()) { header('Location: login.php'); exit; } }
function flash(string $message, string $type='success'): void { $_SESSION['flash']=['message'=>$message,'type'=>$type]; }
function redirect(string $url): never { header('Location: '.$url); exit; }
