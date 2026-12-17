<?php
$inStock = (int) $product['stock'] > 0;
$maxQty = min(10, (int) $product['stock']);
$relatedRedirect = '/products/' . $product['slug'];
?>
<section class="section section-product">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="/">Home</a><span>/</span>
            <a href="/products">Catalog</a><span>/</span>
            <a href="/products?category=<?= e($product['categoria_slug']) ?>"><?= e($product['categoria_nombre']) ?></a><span>/</span>
            <span><?= e($product['nombre']) ?></span>
        </nav>

        <div class="row g-5 align-items-start">
            <div class="col-lg-6">
                <div class="product-gallery">
                    <img src="<?= e(product_image($product['imagen'])) ?>" alt="<?= e($product['nombre']) ?>" class="img-fluid">
                    <span class="product-gallery-tag"><?= e($product['categoria_nombre']) ?></span>
                    <?php if (!$inStock): ?><span class="stock-flag stock-flag-out product-gallery-stock">Sold out</span><?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="product-info">
                    <p class="eyebrow"><?= e($product['categoria_nombre']) ?> · Faro Store</p>
                    <h1 class="product-title"><?= e($product['nombre']) ?></h1>
                    <p class="product-lead"><?= e($product['descripcion_corta']) ?></p>

                    <div class="product-buyline">
                        <span class="product-price"><?= e(format_price($product['precio'])) ?></span>
                        <?php if ($inStock): ?>
                            <span class="stock-pill stock-pill-in">In stock</span>
                        <?php else: ?>
                            <span class="stock-pill stock-pill-out">Sold out</span>
                        <?php endif; ?>
                    </div>

                    <div class="product-description">
                        <?= nl2br(e($product['descripcion_larga'])) ?>
                    </div>

                    <?php if ($inStock): ?>
                        <form class="product-add" action="/cart/add" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="producto_id" value="<?= (int) $product['id'] ?>">
                            <input type="hidden" name="redirect" value="<?= e(current_path()) ?>">
                            <div class="qty-field">
                                <label for="cantidad">Quantity</label>
                                <select id="cantidad" name="cantidad">
                                    <?php for ($i = 1; $i <= $maxQty; $i++): ?>
                                        <option value="<?= $i ?>"><?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <button class="btn btn-faro btn-lg" type="submit">Add to cart</button>
                        </form>
                    <?php else: ?>
                        <div class="product-add product-add-disabled">
                            <button class="btn btn-faro btn-lg" type="button" disabled>Add to cart</button>
                            <p class="mt-3 mb-0">It's sold out for now. Come back soon or write to us and we'll let you know when it arrives.</p>
                        </div>
                    <?php endif; ?>

                    <ul class="product-perks">
                        <li><strong>Free shipping</strong> on orders over S/ 100</li>
                        <li><strong>Cash on delivery</strong> across Lima</li>
                        <li><strong>Careful packaging</strong> with tissue paper and cotton ribbon</li>
                    </ul>
                </div>
            </div>
        </div>

        <?php if ($related !== []): ?>
            <div class="related">
                <div class="section-head section-head-sm">
                    <div>
                        <p class="eyebrow">From the same collection</p>
                        <h2 class="section-title">You may also like</h2>
                    </div>
                    <a class="link-arrow d-none d-md-inline-flex" href="/products?category=<?= e($product['categoria_slug']) ?>">View <?= e($product['categoria_nombre']) ?> <span aria-hidden="true">→</span></a>
                </div>
                <div class="row g-4">
                    <?php foreach ($related as $product): ?>
                        <div class="col-sm-6 col-lg-3">
                            <?php $cardRedirect = $relatedRedirect; include BASE_PATH . '/views/partials/product-card.php'; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
