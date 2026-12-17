<?php
$categoryArt = [
    'coffee' => '/assets/img/products/cafe-altura.svg',
    'table' => '/assets/img/products/taza-gres.svg',
    'gifts' => '/assets/img/products/set-tazas.svg',
];
?>
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <p class="eyebrow">Single-origin coffee · Objects for the table</p>
                <h1 class="hero-title">A pause<br><em>well served.</em></h1>
                <p class="hero-lead">Coffee roasted in small batches and handmade pieces to keep company through unhurried days. We choose few things, and we choose them well.</p>
                <div class="hero-actions">
                    <a class="btn btn-faro btn-lg" href="/products">Explore the catalog</a>
                    <a class="link-arrow" href="/products?category=coffee">Discover our coffees <span aria-hidden="true">→</span></a>
                </div>
                <ul class="hero-notes">
                    <li>Free shipping on orders over S/ 100</li>
                    <li>Cash on delivery</li>
                    <li>Made in Peru</li>
                </ul>
            </div>
            <div class="col-lg-6">
                <div class="hero-art">
                    <img src="/assets/img/brand/hero-faro.svg" alt="Faro coffee bag next to a steaming mug" class="img-fluid">
                    <span class="hero-stamp">Roast<br>of the week</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section section-categories">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Getting started</p>
                <h2 class="section-title">Three ways to spend the afternoon</h2>
            </div>
            <a class="link-arrow d-none d-md-inline-flex" href="/products">View all <span aria-hidden="true">→</span></a>
        </div>
        <div class="row g-4">
            <?php foreach ($categories as $category): ?>
                <div class="col-md-4">
                    <a class="category-card" href="/products?category=<?= e($category['slug']) ?>">
                        <span class="category-card-num">0<?= (int) $category['id'] ?></span>
                        <img src="<?= e($categoryArt[$category['slug']] ?? '/assets/img/products/default.svg') ?>" alt="" loading="lazy">
                        <span class="category-card-body">
                            <span class="category-card-title"><?= e($category['nombre']) ?></span>
                            <span class="category-card-copy"><?= e($category['descripcion']) ?></span>
                            <span class="category-card-cta">View collection <span aria-hidden="true">→</span></span>
                        </span>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-featured">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Our picks</p>
                <h2 class="section-title">What stays in your home the most</h2>
            </div>
            <a class="link-arrow d-none d-md-inline-flex" href="/products">View the full catalog <span aria-hidden="true">→</span></a>
        </div>
        <div class="row g-4">
            <?php foreach ($featured as $product): ?>
                <div class="col-sm-6 col-lg-3">
                    <?php $cardRedirect = '/'; include BASE_PATH . '/views/partials/product-card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4 d-md-none">
            <a class="btn btn-outline-faro" href="/products">View the full catalog</a>
        </div>
    </div>
</section>

<section class="section section-manifesto">
    <div class="container">
        <div class="manifesto">
            <div class="row g-5 align-items-center">
                <div class="col-lg-5">
                    <p class="eyebrow eyebrow-light">Our approach</p>
                    <h2 class="manifesto-title">Less rush,<br>better things.</h2>
                </div>
                <div class="col-lg-7">
                    <p class="manifesto-lead">We work with coffee growers in Cusco and Amazonas, and with ceramics and wood workshops in Lima and Cusco. We buy little, we pay on time, and we tell you where each piece comes from.</p>
                    <div class="row g-4 manifesto-grid">
                        <div class="col-sm-4">
                            <span class="manifesto-num">01</span>
                            <h3>Roasted in small batches</h3>
                            <p>Every week, so the coffee reaches your kitchen fresh.</p>
                        </div>
                        <div class="col-sm-4">
                            <span class="manifesto-num">02</span>
                            <h3>Handmade</h3>
                            <p>Ceramics and wood with their own marks. No two pieces are alike.</p>
                        </div>
                        <div class="col-sm-4">
                            <span class="manifesto-num">03</span>
                            <h3>No rush</h3>
                            <p>Cash on delivery and free shipping on orders over S/ 100 in Lima.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section section-gift">
    <div class="container">
        <div class="gift-band">
            <div>
                <p class="eyebrow">Need a gift?</p>
                <h2 class="section-title mb-2">Boxes ready to give</h2>
                <p class="mb-0">We pick the coffee, the mug, and the ribbon. You just write the card.</p>
            </div>
            <a class="btn btn-faro btn-lg" href="/products?category=gifts">View gifts</a>
        </div>
    </div>
</section>
