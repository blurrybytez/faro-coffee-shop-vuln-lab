<?php
$fieldError = static function (string $key) use ($errors): ?string {
    return $errors[$key] ?? null;
};
$invalid = static fn (string $key): string => isset($errors[$key]) ? ' is-invalid' : '';
?>
<section class="page-head page-head-sm">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="/cart">Cart</a><span>/</span><span>Checkout</span></nav>
        <p class="eyebrow">Last step</p>
        <h1 class="page-title">Checkout</h1>
        <p class="page-lead">Review your delivery details. Payment is cash on delivery, when you receive your order.</p>
    </div>
</section>

<section class="section section-checkout">
    <div class="container">
        <form action="/checkout" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="row g-4 g-lg-5">
                <div class="col-lg-7">
                    <div class="form-card">
                        <h2 class="form-card-title">Delivery details</h2>
                        <p class="form-card-lead">We'll only use these details to coordinate delivery of this order.</p>

                        <div class="mb-3">
                            <label for="nombre_entrega" class="form-label">Recipient's full name</label>
                            <input type="text" id="nombre_entrega" name="nombre_entrega" class="form-control<?= $invalid('nombre_entrega') ?>" value="<?= e($old['nombre_entrega'] ?? '') ?>" maxlength="80" autocomplete="name">
                            <?php if ($fieldError('nombre_entrega')): ?><div class="invalid-feedback d-block"><?= e($fieldError('nombre_entrega')) ?></div><?php endif; ?>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telefono" class="form-label">Contact phone</label>
                                    <input type="tel" id="telefono" name="telefono" class="form-control<?= $invalid('telefono') ?>" value="<?= e($old['telefono'] ?? '') ?>" placeholder="+51 987 654 321" maxlength="25" autocomplete="tel">
                                    <?php if ($fieldError('telefono')): ?><div class="invalid-feedback d-block"><?= e($fieldError('telefono')) ?></div><?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="ciudad" class="form-label">City</label>
                                    <input type="text" id="ciudad" name="ciudad" class="form-control<?= $invalid('ciudad') ?>" value="<?= e($old['ciudad'] ?? '') ?>" placeholder="Lima" maxlength="60" autocomplete="address-level2">
                                    <?php if ($fieldError('ciudad')): ?><div class="invalid-feedback d-block"><?= e($fieldError('ciudad')) ?></div><?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="direccion" class="form-label">Delivery address</label>
                            <textarea id="direccion" name="direccion" class="form-control<?= $invalid('direccion') ?>" rows="2" maxlength="150" placeholder="Avenue, street, number, apartment" autocomplete="street-address"><?= e($old['direccion'] ?? '') ?></textarea>
                            <?php if ($fieldError('direccion')): ?><div class="invalid-feedback d-block"><?= e($fieldError('direccion')) ?></div><?php endif; ?>
                        </div>

                        <div class="mb-0">
                            <label for="referencia" class="form-label">Reference <span class="optional">(optional)</span></label>
                            <input type="text" id="referencia" name="referencia" class="form-control<?= $invalid('referencia') ?>" value="<?= e($old['referencia'] ?? '') ?>" maxlength="120" placeholder="District, door color, ideal time…">
                            <?php if ($fieldError('referencia')): ?><div class="invalid-feedback d-block"><?= e($fieldError('referencia')) ?></div><?php endif; ?>
                        </div>
                    </div>

                    <div class="payment-box">
                        <div class="payment-icon" aria-hidden="true">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none"><rect x="2.5" y="6" width="19" height="13" rx="2.5" stroke="currentColor" stroke-width="1.7"/><path d="M2.5 10h19" stroke="currentColor" stroke-width="1.7"/><path d="M6 15h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                        </div>
                        <div>
                            <h2 class="payment-title">Cash on delivery</h2>
                            <p class="mb-0">You pay in cash or with Yape when you receive your order. We won't ask for card details.</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <aside class="summary-card summary-card-checkout">
                        <h2 class="summary-title">Your order</h2>
                        <ul class="checkout-items">
                            <?php foreach ($cart['items'] as $item): $p = $item['product']; ?>
                                <li>
                                    <img src="<?= e(product_image($p['imagen'])) ?>" alt="">
                                    <div>
                                        <span class="checkout-item-name"><?= e($p['nombre']) ?></span>
                                        <span class="checkout-item-meta"><?= (int) $item['qty'] ?> × <?= e(format_price($p['precio'])) ?></span>
                                    </div>
                                    <strong><?= e(format_price($item['subtotal'])) ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <dl class="summary-list">
                            <div><dt>Subtotal</dt><dd><?= e(format_price($cart['subtotal'])) ?></dd></div>
                            <div><dt>Shipping</dt><dd><?= e(format_price($cart['shipping'])) ?></dd></div>
                            <div class="summary-total"><dt>Total</dt><dd><?= e(format_price($cart['total'])) ?></dd></div>
                        </dl>
                        <button class="btn btn-faro btn-lg w-100" type="submit">Place order</button>
                        <p class="summary-note">By placing your order, we reserve your items and will coordinate delivery by phone.</p>
                        <a class="link-back" href="/cart">← Back to cart</a>
                    </aside>
                </div>
            </div>
        </form>
    </div>
</section>
