<?php
$cardRedirect = $cardRedirect ?? (is_internal_path($_SERVER['REQUEST_URI'] ?? null) ? (string) $_SERVER['REQUEST_URI'] : '/products');
$inStock = (int) $product['stock'] > 0;
?>
<article class="product-card">
    <a class="product-card-media" href="/products/<?= e($product['slug']) ?>">
        <img src="<?= e(product_image($product['imagen'])) ?>" alt="<?= e($product['nombre']) ?>" loading="lazy">
        <?php if (!$inStock): ?><span class="stock-flag stock-flag-out">Sold out</span><?php endif; ?>
    </a>
    <div class="product-card-body">
        <div class="product-card-meta">
            <span class="product-cat"><?= e($product['categoria_nombre']) ?></span>
            <?php if ($inStock): ?><span class="stock-flag stock-flag-in">In stock</span><?php endif; ?>
        </div>
        <h3 class="product-card-title"><a href="/products/<?= e($product['slug']) ?>"><?= e($product['nombre']) ?></a></h3>
        <p class="product-card-copy"><?= e($product['descripcion_corta']) ?></p>
        <div class="product-card-foot">
            <span class="price"><?= e(format_price($product['precio'])) ?></span>
            <?php if ($inStock): ?>
                <form action="/cart/add" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="producto_id" value="<?= (int) $product['id'] ?>">
                    <input type="hidden" name="cantidad" value="1">
                    <input type="hidden" name="redirect" value="<?= e($cardRedirect) ?>">
                    <button class="btn btn-faro btn-sm" type="submit">Add to cart</button>
                </form>
            <?php else: ?>
                <span class="sold-out-note">Sold out</span>
            <?php endif; ?>
        </div>
    </div>
</article>
