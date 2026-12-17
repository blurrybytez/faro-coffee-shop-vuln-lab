<?php
$statusLabels = ['pendiente' => 'Pending', 'preparando' => 'Preparing', 'enviado' => 'Shipped', 'entregado' => 'Delivered', 'cancelado' => 'Cancelled'];
?>
<div class="admin-page-head">
    <div>
        <p class="admin-kicker">Overview</p>
        <h1>Good morning, Faro</h1>
        <p class="admin-lead">Here's what's happening in the store today.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-outline-faro" href="/admin/import">Import products</a>
        <a class="btn btn-faro" href="/admin/products/new">+ New product</a>
    </div>
</div>

<div class="row g-3 g-xl-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-label">Pending orders</span>
            <strong class="stat-value"><?= (int) $pendingCount ?></strong>
            <a href="/admin/orders?status=pendiente">Review orders →</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-label">Sales today</span>
            <strong class="stat-value stat-value-sm"><?= e(format_price($salesToday)) ?></strong>
            <span class="stat-foot">Excluding cancelled orders</span>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-label">Active products</span>
            <strong class="stat-value"><?= (int) $activeProducts ?></strong>
            <a href="/admin/products">Manage catalog →</a>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <span class="stat-label">Total orders</span>
            <strong class="stat-value"><?= (int) $totalOrders ?></strong>
            <a href="/admin/orders">View all →</a>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="admin-card">
            <div class="admin-card-head">
                <h2>Recent orders</h2>
                <a class="link-arrow" href="/admin/orders">View all <span aria-hidden="true">→</span></a>
            </div>
            <div class="table-responsive">
                <table class="table admin-table align-middle mb-0">
                    <thead>
                        <tr><th>Order</th><th>Customer</th><th>Status</th><th class="text-end">Total</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td>
                                    <strong><?= e($order['numero']) ?></strong>
                                    <small class="d-block text-muted"><?= e(format_date($order['creado_en'], true)) ?></small>
                                </td>
                                <td>
                                    <?= e($order['cliente_nombre']) ?>
                                    <small class="d-block text-muted"><?= e($order['cliente_correo']) ?></small>
                                </td>
                                <td><span class="badge <?= e(status_badge_class($order['estado'])) ?>"><?= e(status_label($order['estado'])) ?></span></td>
                                <td class="text-end"><strong><?= e(format_price($order['total'])) ?></strong></td>
                                <td class="text-end"><a class="table-link" href="/admin/orders/<?= e($order['numero']) ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($recentOrders === []): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted">No orders yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="admin-card h-100">
            <div class="admin-card-head">
                <h2>Low stock</h2>
                <a class="link-arrow" href="/admin/products">Products <span aria-hidden="true">→</span></a>
            </div>
            <?php if ($lowStock === []): ?>
                <p class="text-muted mb-0">Everything has enough stock for now.</p>
            <?php else: ?>
                <ul class="low-stock-list">
                    <?php foreach ($lowStock as $product): ?>
                        <li>
                            <img src="<?= e(product_image($product['imagen'])) ?>" alt="">
                            <div>
                                <a href="/admin/products/<?= (int) $product['id'] ?>/edit"><?= e($product['nombre']) ?></a>
                                <small><?= e($product['sku']) ?> · <?= e($product['categoria_nombre']) ?></small>
                            </div>
                            <span class="low-stock-qty <?= (int) $product['stock'] === 0 ? 'is-zero' : '' ?>"><?= (int) $product['stock'] ?> units</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
