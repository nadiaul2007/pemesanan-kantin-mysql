<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Jika admin sudah login, langsung ke dashboard.
if (is_admin()) {
    redirect('admin/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Cari akun admin berdasarkan username.
    $s = db()->prepare('SELECT * FROM admins WHERE username = ? LIMIT 1');
    $s->execute([$username]);
    $a = $s->fetch();

    // Mendukung kedua nama kolom password.
    $storedHash = '';

    if ($a) {
        $storedHash = $a['password_hash'] ?? $a['password'] ?? '';
    }

    // Periksa password.
    if ($a && $storedHash !== '' && password_verify($password, $storedHash)) {
        session_regenerate_id(true);

        $_SESSION['admin_id'] = $a['id'];
        $_SESSION['admin_name'] = $a['username'];

        redirect('admin/index.php');
    }

    $error = 'Username atau password salah.';
}

$pageTitle = 'Login Admin';

require __DIR__ . '/partials/header.php';
?>

<div class="kk-login-page">

    <div class="kk-login-decoration kk-login-decoration-one">♡</div>
    <div class="kk-login-decoration kk-login-decoration-two">✿</div>

    <div class="kk-login-card">

        <div class="kk-login-icon">🎀</div>

        <span class="kk-login-label">
            AREA KHUSUS PENGELOLA
        </span>

        <h1>
            Selamat Datang,<br>
            Admin! ♡
        </h1>

        <p class="kk-login-description">
            Kelola pesanan, produk, dan aktivitas
            KantinKita dengan mudah.
        </p>

        <?php if ($error): ?>
            <div class="kk-login-error">
                ⚠️ <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" class="kk-login-form">

            <div class="kk-login-field">
                <label for="username">Username</label>

                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Masukkan username"
                    value="<?= e($_POST['username'] ?? '') ?>"
                    autocomplete="username"
                    required
                >
            </div>

            <div class="kk-login-field">
                <label for="password">Password</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="kk-login-button">
                Masuk ke Dashboard <span>→</span>
            </button>

        </form>

        <div class="kk-login-footer">
            <span>♡</span>
            KantinKita · Admin Panel
        </div>

    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>