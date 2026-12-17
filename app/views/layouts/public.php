<?php
use Faro\Support\Auth;
use Faro\Support\Cart;

$user = Auth::user();
$cartCount = Cart::count();
$path = current_path();
$searchValue = $path === '/products' ? (string) ($_GET['q'] ?? '') : '';
$flashClass = [
    'success' => 'alert-success',
    'error' => 'alert-danger',
    'warning' => 'alert-warning',
    'info' => 'alert-info',
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Faro Store') ?></title>
    <meta name="description" content="Faro Store: single-origin coffee and objects for a slower home.">
    <link rel="icon" href="/assets/img/brand/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="faro-body">
<a class="skip-link" href="#contenido">Skip to content</a>

<div class="top-note">
    <div class="container d-flex flex-wrap justify-content-center justify-content-md-between gap-1">
        <span>Free shipping on orders over S/ 100</span>
        <span>Cash on delivery across Lima</span>
    </div>
</div>

<header class="site-header">
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="brand" href="/" aria-label="Faro Store, home">
                <img src="/assets/img/brand/logo-faro.svg" width="46" height="46" alt="">
                <span class="brand-word">Faro<span>Store</span></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Open menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav site-nav mx-lg-auto">
                    <li class="nav-item"><a class="nav-link <?= $path === '/' ? 'active' : '' ?>" href="/">Home</a></li>
                    <li class="nav-item"><a class="nav-link <?= $path === '/products' && !isset($_GET['category']) ? 'active' : '' ?>" href="/products">Catalog</a></li>
                    <li class="nav-item"><a class="nav-link <?= ($_GET['category'] ?? '') === 'coffee' ? 'active' : '' ?>" href="/products?category=coffee">Coffee</a></li>
                    <li class="nav-item"><a class="nav-link <?= ($_GET['category'] ?? '') === 'table' ? 'active' : '' ?>" href="/products?category=table">Table</a></li>
                    <li class="nav-item"><a class="nav-link <?= ($_GET['category'] ?? '') === 'gifts' ? 'active' : '' ?>" href="/products?category=gifts">Gifts</a></li>
                </ul>

                <div class="header-tools">
                    <form class="header-search" action="/products" method="get" role="search">
                        <label class="visually-hidden" for="header-q">Search products</label>
                        <input id="header-q" type="search" name="q" value="<?= e($searchValue) ?>" placeholder="Search coffee, mugs…" autocomplete="off">
                        <button type="submit" aria-label="Search">Search</button>
                    </form>

                    <div class="account-links">
                        <?php if ($user): ?>
                            <div class="dropdown">
                                <button class="account-toggle dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    Hello, <?= e($user['nombre']) ?>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php if ($user['rol'] === 'administrador'): ?>
                                        <li><a class="dropdown-item" href="/admin">Back office</a></li>
                                    <?php else: ?>
                                        <li><a class="dropdown-item" href="/account/orders">My orders</a></li>
                                    <?php endif; ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="/logout" method="post">
                                            <?= csrf_field() ?>
                                            <button class="dropdown-item" type="submit">Sign out</button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <a class="login-link" href="/login">Sign in</a>
                        <?php endif; ?>
                    </div>

                    <a class="cart-link" href="/cart" aria-label="Cart, <?= $cartCount ?> items">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h2l2.2 10.2a2 2 0 0 0 2 1.6h7.4a2 2 0 0 0 2-1.6L21 8H7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.4" fill="currentColor"/><circle cx="18" cy="20" r="1.4" fill="currentColor"/></svg>
                        <span>Cart</span>
                        <span class="cart-count"><?= $cartCount ?></span>
                    </a>
                </div>
            </div>
        </div>
    </nav>
</header>

<?php if (!empty($flashes)): ?>
    <div class="flash-stack container" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert <?= e($flashClass[$flash['type']] ?? 'alert-info') ?> alert-dismissible fade show" role="alert">
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main id="contenido" class="site-main">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <a class="brand brand-footer" href="/">
                    <img src="/assets/img/brand/logo-faro.svg" width="44" height="44" alt="">
                    <span class="brand-word">Faro<span>Store</span></span>
                </a>
                <p class="footer-lead">Single-origin coffee roasted in small batches and objects made to last. We choose little, and we choose well.</p>
                <p class="footer-small">Lima, Peru · Open Monday to Saturday, 9 am to 6 pm.</p>
            </div>
            <div class="col-6 col-lg-2 offset-lg-1">
                <h2 class="footer-title">Explore</h2>
                <ul class="footer-list">
                    <li><a href="/">Home</a></li>
                    <li><a href="/products">Catalog</a></li>
                    <li><a href="/products?category=coffee">Coffee</a></li>
                    <li><a href="/products?category=table">Table</a></li>
                    <li><a href="/products?category=gifts">Gifts</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h2 class="footer-title">How to shop</h2>
                <ul class="footer-list footer-list-plain">
                    <li>Cash on delivery</li>
                    <li>Free shipping on orders over S/ 100</li>
                    <li>We ship anywhere in Lima</li>
                    <li>Exchanges within 7 days</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> Faro Store</span>
            <span>Made calmly in Lima</span>
        </div>
    </div>
</footer>

<script src="/assets/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
