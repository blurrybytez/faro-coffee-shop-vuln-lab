<?php
use Faro\Support\Auth;

$user = Auth::user();
$path = current_path();
$flashClass = [
    'success' => 'alert-success',
    'error' => 'alert-danger',
    'warning' => 'alert-warning',
    'info' => 'alert-info',
];
$nav = [
    ['/admin', 'Overview', 'dashboard'],
    ['/admin/products', 'Products', 'productos'],
    ['/admin/orders', 'Orders', 'pedidos'],
    ['/admin/import', 'Import', 'importar'],
];
$activeProduct = str_starts_with($path, '/admin/products');
$activeOrder = str_starts_with($path, '/admin/orders');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Backoffice — Faro Store') ?></title>
    <link rel="icon" href="/assets/img/brand/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="admin-body">
<a class="skip-link" href="#contenido">Skip to content</a>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="brand brand-admin" href="/admin">
            <img src="/assets/img/brand/logo-faro.svg" width="42" height="42" alt="">
            <span class="brand-word">Faro<span>Backoffice</span></span>
        </a>
        <nav class="admin-nav" aria-label="Backoffice navigation">
            <?php foreach ($nav as [$href, $label, $key]): ?>
                <?php
                $active = $path === $href
                    || ($key === 'productos' && $activeProduct)
                    || ($key === 'pedidos' && $activeOrder);
                ?>
                <a class="<?= $active ? 'active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-sidebar-foot">
            <a href="/" class="view-store">← View the store</a>
            <div class="admin-user">
                <span><?= e($user['nombre'] ?? '') ?></span>
                <small><?= e($user['correo'] ?? '') ?></small>
            </div>
            <form action="/logout" method="post">
                <?= csrf_field() ?>
                <button class="btn btn-sm btn-outline-light w-100" type="submit">Sign out</button>
            </form>
        </div>
    </aside>

    <div class="admin-content">
        <header class="admin-topbar">
            <span class="admin-eyebrow">Faro Store · Backoffice</span>
            <span class="admin-date"><?= e(strftime_es()) ?></span>
        </header>

        <?php if (!empty($flashes)): ?>
            <div class="flash-stack flash-stack-admin" aria-live="polite">
                <?php foreach ($flashes as $flash): ?>
                    <div class="alert <?= e($flashClass[$flash['type']] ?? 'alert-info') ?> alert-dismissible fade show" role="alert">
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <main id="contenido" class="admin-main">
            <?= $content ?>
        </main>
    </div>
</div>
<script src="/assets/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
