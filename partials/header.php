<?php
$pageTitle = $pageTitle ?? 'KantinKita';

$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');

$isAdminPage = strpos(
    str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? ''),
    '/admin/'
) !== false;

$cssPath = $isAdminPage ? '../assets/style.css' : 'assets/style.css';
$basePath = $isAdminPage ? '../' : '';
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
        · KantinKita
    </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= htmlspecialchars($cssPath, ENT_QUOTES, 'UTF-8') ?>">
</head>

<body>

<?php if (!$isAdminPage): ?>

<header class="site-header kk-header">
    <div class="container kk-header-inner">

        <a href="<?= $basePath ?>index.php" class="brand kk-brand">
            <span class="brand-logo kk-brand-logo">♡</span>
            <span class="kk-brand-text">
                <strong>Kantin<span>Kita.</span></strong>
                <small>CAMPUS FOOD CORNER</small>
            </span>
        </a>

        <button
            class="nav-toggle kk-nav-toggle"
            type="button"
            aria-label="Buka menu"
            aria-expanded="false"
        >☰</button>

        <nav class="site-nav kk-site-nav">

            <a href="<?= $basePath ?>index.php"
               class="kk-nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">
                <span class="kk-nav-icon">⌂</span>
                <span>Beranda</span>
            </a>

            <a href="<?= $basePath ?>menu.php"
               class="kk-nav-link <?= $currentPage === 'menu.php' ? 'active' : '' ?>">
                <span class="kk-nav-icon">♡</span>
                <span>Menu</span>
            </a>

            <a href="<?= $basePath ?>orders.php"
               class="kk-nav-link <?= $currentPage === 'orders.php' ? 'active' : '' ?>">
                <span class="kk-nav-icon">▤</span>
                <span>Pesanan</span>
            </a>

            <a href="<?= $basePath ?>cart.php"
               class="kk-nav-link <?= $currentPage === 'cart.php' ? 'active' : '' ?>">
                <span class="kk-nav-icon">🛍</span>
                <span>Keranjang</span>
            </a>

            <a href="<?= $basePath ?>login.php" class="kk-nav-link kk-admin-link">
                <span class="kk-nav-icon">♙</span>
                <span>Admin</span>
            </a>

        </nav>
    </div>
</header>

<?php endif; ?>

<main class="container">

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.querySelector('.site-nav');

    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            nav.classList.toggle('active');

            const expanded = nav.classList.contains('active');
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        });
    }
});
</script>
