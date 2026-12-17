<?php $units = order_total_units($items); ?>
<section class="page-head page-head-sm">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="/account/orders">My orders</a><span>/</span><span><?= e($order['numero']) ?></span>
        </nav>
        <div class="order-head">
            <div>
                <p class="eyebrow">Order</p>
                <h1 class="page-title"><?= e($order['numero']) ?></h1>
                <p class="page-lead">Placed on <?= e(format_date($order['creado_en'], true)) ?></p>
            </div>
            <span class="badge badge-lg <?= e(status_badge_class($order['estado'])) ?>"><?= e(status_label($order['estado'])) ?></span>
        </div>
    </div>
</section>

<section class="section section-account">
    <div class="container">
        <div class="row g-4 g-lg-5">
            <div class="col-lg-7">
                <div class="panel-card">
                    <h2 class="panel-title">Items</h2>
                    <div class="table-responsive">
                        <table class="table faro-table align-middle mb-0">
                            <thead>
                                <tr><th>Product</th><th class="text-center">Qty.</th><th class="text-end">Price</th><th class="text-end">Subtotal</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><strong><?= e($item['nombre_producto']) ?></strong><small class="d-block text-muted"><?= e($item['sku']) ?></small></td>
                                        <td class="text-center"><?= (int) $item['cantidad'] ?></td>
                                        <td class="text-end"><?= e(format_price($item['precio_unitario'])) ?></td>
                                        <td class="text-end"><?= e(format_price($item['subtotal'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <dl class="summary-list mt-4">
                        <div><dt>Subtotal</dt><dd><?= e(format_price($order['subtotal'])) ?></dd></div>
                        <div><dt>Shipping</dt><dd><?= e(format_price($order['envio'])) ?></dd></div>
                        <div class="summary-total"><dt>Total</dt><dd><?= e(format_price($order['total'])) ?></dd></div>
                    </dl>
                    <p class="panel-note mb-0"><?= (int) $units ?> <?= $units === 1 ? 'item' : 'items' ?> · Cash on delivery</p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="panel-card">
                    <h2 class="panel-title">Delivery</h2>
                    <address class="detail-address">
                        <strong><?= e($order['nombre_entrega']) ?></strong><br>
                        <?= e($order['direccion']) ?><br>
                        <?= e($order['ciudad']) ?>
                        <?php if ($order['referencia'] !== ''): ?><br><?= e($order['referencia']) ?><?php endif; ?><br>
                        <?= e($order['telefono']) ?>
                    </address>
                    <hr>
                    <h2 class="panel-title">Tracking</h2>
                    <p class="mb-3">Current status: <strong><?= e(status_label($order['estado'])) ?></strong></p>
                    <p class="panel-note">Last updated: <?= e(format_date($order['actualizado_en'], true)) ?></p>
                    <a class="link-arrow" href="/account/orders"><span aria-hidden="true">←</span> Back to my orders</a>
                </div>
            </div>
        </div>
    </div>
</section>
