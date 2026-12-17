<?php
$isFinal = in_array($order['estado'], ['entregado', 'cancelado'], true);
$statusLabels = ['pendiente' => 'Pending', 'preparando' => 'Preparing', 'enviado' => 'Shipped', 'entregado' => 'Delivered', 'cancelado' => 'Cancelled'];
?>
<div class="admin-page-head">
    <div>
        <p class="admin-kicker"><a href="/admin/orders">Orders</a> / <?= e($order['numero']) ?></p>
        <h1>Order <?= e($order['numero']) ?></h1>
        <p class="admin-lead">Created on <?= e(format_date($order['creado_en'], true)) ?> · Updated on <?= e(format_date($order['actualizado_en'], true)) ?></p>
    </div>
    <div class="admin-head-actions">
        <span class="badge badge-lg <?= e(status_badge_class($order['estado'])) ?>"><?= e(status_label($order['estado'])) ?></span>
        <a class="btn btn-outline-faro" href="/admin/orders">← Back to orders</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="admin-card">
            <h2 class="admin-card-title">Order items</h2>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr><th>Product</th><th class="text-center">Qty.</th><th class="text-end">Unit price</th><th class="text-end">Subtotal</th></tr>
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
            <p class="admin-note mb-0">Payment method: <strong>Cash on delivery</strong></p>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="admin-card">
            <h2 class="admin-card-title">Customer and delivery</h2>
            <p class="mb-1"><strong><?= e($order['cliente_nombre']) ?></strong></p>
            <p class="text-muted mb-3"><?= e($order['cliente_correo']) ?></p>
            <address class="detail-address mb-0">
                <strong><?= e($order['nombre_entrega']) ?></strong><br>
                <?= e($order['direccion']) ?><br>
                <?= e($order['ciudad']) ?>
                <?php if ($order['referencia'] !== ''): ?><br><span class="text-muted"><?= e($order['referencia']) ?></span><?php endif; ?><br>
                <span class="text-muted"><?= e($order['telefono']) ?></span>
            </address>
        </div>

        <div class="admin-card mt-4">
            <h2 class="admin-card-title">Order status</h2>
            <?php if ($isFinal): ?>
                <p class="mb-0">This order is <strong><?= e(status_label($order['estado'])) ?></strong> and can no longer be changed.</p>
            <?php else: ?>
                <p class="text-muted">Update the status as preparation and delivery progress.</p>
                <form action="/admin/orders/<?= e($order['numero']) ?>/status" method="post">
                    <?= csrf_field() ?>
                    <label for="estado" class="form-label">New status</label>
                    <select id="estado" name="estado" class="form-select mb-3">
                        <?php foreach ($statusLabels as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $order['estado'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-faro w-100" type="submit">Update status</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
