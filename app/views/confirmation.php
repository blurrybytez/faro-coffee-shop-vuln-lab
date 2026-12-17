<?php
$units = order_total_units($items);
?>
<section class="section section-confirm">
    <div class="container">
        <div class="confirm-card">
            <div class="confirm-mark" aria-hidden="true">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none"><path d="M5 12.5l4.5 4.5L19 7.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </div>
            <p class="eyebrow">Order confirmed</p>
            <h1 class="confirm-title">Thank you, <?= e(explode(' ', trim($order['nombre_entrega']))[0]) ?>!</h1>
            <p class="confirm-lead">We received your order <strong><?= e($order['numero']) ?></strong>. We'll call you at <?= e($order['telefono']) ?> to coordinate delivery.</p>
            <div class="confirm-meta">
                <div><span>Status</span><strong><span class="badge <?= e(status_badge_class($order['estado'])) ?>"><?= e(status_label($order['estado'])) ?></span></strong></div>
                <div><span>Date</span><strong><?= e(format_date($order['creado_en'], true)) ?></strong></div>
                <div><span>Payment</span><strong>Cash on delivery</strong></div>
                <div><span>Total</span><strong><?= e(format_price($order['total'])) ?></strong></div>
            </div>

            <div class="confirm-grid">
                <div>
                    <h2 class="confirm-subtitle">Items</h2>
                    <ul class="checkout-items">
                        <?php foreach ($items as $item): ?>
                            <li>
                                <div>
                                    <span class="checkout-item-name"><?= e($item['nombre_producto']) ?></span>
                                    <span class="checkout-item-meta"><?= (int) $item['cantidad'] ?> × <?= e(format_price($item['precio_unitario'])) ?></span>
                                </div>
                                <strong><?= e(format_price($item['subtotal'])) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <dl class="summary-list">
                        <div><dt>Subtotal</dt><dd><?= e(format_price($order['subtotal'])) ?></dd></div>
                        <div><dt>Shipping</dt><dd><?= e(format_price($order['envio'])) ?></dd></div>
                        <div class="summary-total"><dt>Total</dt><dd><?= e(format_price($order['total'])) ?></dd></div>
                    </dl>
                </div>
                <div>
                    <h2 class="confirm-subtitle">Delivery</h2>
                    <address class="confirm-address">
                        <strong><?= e($order['nombre_entrega']) ?></strong><br>
                        <?= e($order['direccion']) ?><br>
                        <?= e($order['ciudad']) ?>
                        <?php if ($order['referencia'] !== ''): ?><br><span><?= e($order['referencia']) ?></span><?php endif; ?><br>
                        <?= e($order['telefono']) ?>
                    </address>
                    <p class="confirm-note"><?= (int) $units ?> <?= $units === 1 ? 'item' : 'items' ?> · Cash on delivery</p>
                </div>
            </div>

            <div class="confirm-actions">
                <a class="btn btn-faro" href="/account/orders/<?= e($order['numero']) ?>">View order details</a>
                <a class="btn btn-outline-faro" href="/products">Keep shopping</a>
            </div>
        </div>
    </div>
</section>
