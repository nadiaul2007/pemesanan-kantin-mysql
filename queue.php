<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| KantinKita - Sistem Antrean Harian
|--------------------------------------------------------------------------
| Nomor antrean dimulai dari A-001 setiap hari.
| Mendukung SQLite lokal dan MySQL Railway.
|--------------------------------------------------------------------------
*/

function queue_ensure_schema(PDO $pdo): void
{
    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if ($driver === 'sqlite') {
        $columns = $pdo->query('PRAGMA table_info(orders)')->fetchAll();
        $columnNames = array_column($columns, 'name');

        if (!in_array('queue_date', $columnNames, true)) {
            $pdo->exec('ALTER TABLE orders ADD COLUMN queue_date TEXT DEFAULT NULL');
        }

        if (!in_array('queue_number', $columnNames, true)) {
            $pdo->exec('ALTER TABLE orders ADD COLUMN queue_number INTEGER DEFAULT NULL');
        }

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS daily_queue_counters (
                queue_date TEXT PRIMARY KEY,
                last_number INTEGER NOT NULL DEFAULT 0
            )
        ");

        $pdo->exec("
            CREATE UNIQUE INDEX IF NOT EXISTS uq_orders_daily_queue
            ON orders(queue_date, queue_number)
        ");

        return;
    }

    $columns = $pdo->query('SHOW COLUMNS FROM orders')->fetchAll();
    $columnNames = array_column($columns, 'Field');

    if (!in_array('queue_date', $columnNames, true)) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN queue_date DATE DEFAULT NULL');
    }

    if (!in_array('queue_number', $columnNames, true)) {
        $pdo->exec('ALTER TABLE orders ADD COLUMN queue_number INT DEFAULT NULL');
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS daily_queue_counters (
            queue_date DATE PRIMARY KEY,
            last_number INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $indexes = $pdo->query(
        "SHOW INDEX FROM orders WHERE Key_name = 'uq_orders_daily_queue'"
    )->fetchAll();

    if (!$indexes) {
        $pdo->exec("
            CREATE UNIQUE INDEX uq_orders_daily_queue
            ON orders(queue_date, queue_number)
        ");
    }
}

function queue_start_transaction(PDO $pdo): void
{
    queue_ensure_schema($pdo);

    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $pdo->exec('BEGIN IMMEDIATE');
    } else {
        $pdo->beginTransaction();
    }
}

function queue_next_number(PDO $pdo): array
{
    $date = (new DateTimeImmutable(
        'now',
        new DateTimeZone('Asia/Jakarta')
    ))->format('Y-m-d');

    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    if ($driver === 'sqlite') {
        $stmt = $pdo->prepare(
            'SELECT last_number FROM daily_queue_counters WHERE queue_date = ?'
        );
        $stmt->execute([$date]);

        $lastNumber = $stmt->fetchColumn();

        if ($lastNumber === false) {
            $number = 1;

            $stmt = $pdo->prepare(
                'INSERT INTO daily_queue_counters(queue_date, last_number) VALUES(?, ?)'
            );
            $stmt->execute([$date, $number]);
        } else {
            $number = (int) $lastNumber + 1;

            $stmt = $pdo->prepare(
                'UPDATE daily_queue_counters SET last_number = ? WHERE queue_date = ?'
            );
            $stmt->execute([$number, $date]);
        }
    } else {
        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO daily_queue_counters(queue_date, last_number) VALUES(?, 0)'
        );
        $stmt->execute([$date]);

        $stmt = $pdo->prepare(
            'SELECT last_number FROM daily_queue_counters WHERE queue_date = ? FOR UPDATE'
        );
        $stmt->execute([$date]);

        $number = (int) $stmt->fetchColumn() + 1;

        $stmt = $pdo->prepare(
            'UPDATE daily_queue_counters SET last_number = ? WHERE queue_date = ?'
        );
        $stmt->execute([$number, $date]);
    }

    return [
        'date' => $date,
        'number' => $number,
        'code' => 'A-' . str_pad((string) $number, 3, '0', STR_PAD_LEFT),
    ];
}

function queue_commit(PDO $pdo): void
{
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
        $pdo->exec('COMMIT');
    } else {
        $pdo->commit();
    }
}

function queue_rollback(PDO $pdo): void
{
    try {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->exec('ROLLBACK');
        } elseif ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    } catch (Throwable $e) {
        // Abaikan jika transaksi sudah tidak aktif.
    }
}
