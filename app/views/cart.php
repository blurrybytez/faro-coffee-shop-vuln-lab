<?php
$itemCount = array_sum(array_map(static fn ($item) => (int) $item['qty'], $cart['items']));
$missingForFree = max(0, 100 - (float) $cart['subtotal']);
?>
<section class="page-head page-head-sm">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>Cart</span></nav>
        <div class="row align-items-end g-3">
            <div class="col-md-8">
                <p class="eyebrow">Your selection</p>
                <h1 class="page-title">Cart</h1>
            </div>
            <div class="col-md-4 text-md-end">
                <span class="result-count"><?= (int) $itemCount ?> <?= $itemCount === 1 ? 'item' : 'items' ?></span>
            </div>
        </div>
    </div>
</section>

<section class="section section-cart">
    <div class="container">
        <?php if ($cart['items'] === []): ?>
            <div class="empty-state">
                <img src="/assets/img/products/default.svg" alt="" width="150" height="150">
                <h2>Your cart is empty</h2>
                <p>Start with a fresh coffee or that mug that was looking at you.</p>
                <a class="btn btn-faro btn-lg" href="/products">Browse the catalog</a>
            </div>
        <?php else: ?>
            <div class="row g-4 g-lg-5">
                <div class="col-lg-8">
                    <div class="cart-lines">
                        <?php foreach ($cart['items'] as $item): $p = $item['product']; $maxQty = min(10, (int) $p['stock']); ?>
                            <article class="cart-line">
                                <a class="cart-line-media" href="/products/<?= e($p['slug']) ?>">
                                    <img src="<?= e(product_image($p['imagen'])) ?>" alt="<?= e($p['nombre']) ?>">
                                </a>
                                <div class="cart-line-body">
                                    <span class="product-cat"><?= e($p['categoria_nombre']) ?></span>
                                    <h2><a href="/products/<?= e($p['slug']) ?>"><?= e($p['nombre']) ?></a></h2>
                                    <p class="cart-line-price"><?= e(format_price($p['precio'])) ?> <span>each</span></p>
                                    <div class="cart-line-actions">
                                        <form action="/cart/update" method="post" class="qty-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="producto_id" value="<?= (int) $p['id'] ?>">
                                            <label class="visually-hidden" for="qty-<?= (int) $p['id'] ?>">Quantity for <?= e($p['nombre']) ?></label>
                                            <select id="qty-<?= (int) $p['id'] ?>" name="cantidad" class="form-select form-select-sm">
                                                <?php for ($i = 1; $i <= $maxQty; $i++): ?>
                                                    <option value="<?= $i ?>" <?= (int) $item['qty'] === $i ? 'selected' : '' ?>><?= $i ?></option>
                                                <?php endfor; ?>
                                            </select>
                                            <button class="btn btn-sm btn-outline-faro" type="submit">Update</button>
                                        </form>
                                        <form action="/cart/remove" method="post">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="producto_id" value="<?= (int) $p['id'] ?>">
                                            <button class="btn btn-sm btn-link-quitar" type="submit">Remove</button>
                                        </form>
                                    </div>
                                </div>
                                <div class="cart-line-total">
                                    <span class="cart-line-total-label">Subtotal</span>
                                    <strong><?= e(format_price($item['subtotal'])) ?></strong>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <div class="cart-continue">
                        <a class="link-arrow" href="/products"><span aria-hidden="true">←</span> Keep exploring</a>
                    </div>
                </div>

                <div class="col-lg-4">
                    <aside class="summary-card">
                        <h2 class="summary-title">Order summary</h2>
                        <dl class="summary-list">
                            <div><dt>Subtotal</dt><dd><?= e(format_price($cart['subtotal'])) ?></dd></div>
                            <div><dt>Estimated shipping</dt><dd><?= e(format_price($cart['shipping'])) ?></dd></div>
                            <div class="summary-total"><dt>Total</dt><dd><?= e(format_price($cart['total'])) ?></dd></div>
                        </dl>
                        <?php if ($missingForFree > 0): ?>
                            <p class="shipping-hint">You're <strong><?= e(format_price($missingForFree)) ?></strong> away from free shipping.</p>
                        <?php else: ?>
                            <p class="shipping-hint shipping-hint-ok">Nice! Your order qualifies for free shipping.</p>
                        <?php endif; ?>
                        <a class="btn btn-faro btn-lg w-100" href="/checkout">Continue to checkout</a>
                        <?php if (!\Faro\Support\Auth::check()): ?>
                            <p class="summary-note">We'll ask you to sign in when you continue. Your cart is saved.</p>
                        <?php endif; ?>
                        <ul class="summary-perks">
                            <li>Cash on delivery</li>
                            <li>Free shipping on orders over S/ 100</li>
                        </ul>
                    </aside>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
