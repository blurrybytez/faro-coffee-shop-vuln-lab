<?php
$hasFilters = $q !== '' || $estado !== '';
$count = count($orders);
$statuses = ['pendiente' => 'Pending', 'preparando' => 'Preparing', 'enviado' => 'Shipped', 'entregado' => 'Delivered', 'cancelado' => 'Cancelled'];
?>
<div class="admin-page-head">
    <div>
        <p class="admin-kicker">Operations</p>
        <h1>Orders</h1>
        <p class="admin-lead"><?= $count ?> <?= $count === 1 ? 'order' : 'orders' ?><?= $hasFilters ? ' matching the current filters' : ' in total' ?></p>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <?php foreach ($errors as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="admin-card">
    <form class="admin-filters" action="/admin/orders" method="get">
        <div class="admin-filter admin-filter-grow">
            <label for="order-q">Search by order number or email</label>
            <input id="order-q" type="search" name="q" value="<?= e($q) ?>" placeholder="FS-000004 or customer@faro.test" autocomplete="off">
        </div>
        <div class="admin-filter">
            <label for="order-estado">Status</label>
            <select id="order-estado" name="status">
                <option value="">All statuses</option>
                <?php foreach ($statuses as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $estado === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="admin-filter-actions">
            <button class="btn btn-faro" type="submit">Filter</button>
            <?php if ($hasFilters): ?><a class="btn btn-link-faro" href="/admin/orders">Clear filters</a><?php endif; ?>
        </div>
    </form>

    <?php if ($orders === []): ?>
        <div class="admin-empty">
            <h2>No orders match the current filters</h2>
            <p>Try another order number, email, or status.</p>
            <a class="btn btn-outline-faro btn-sm" href="/admin/orders">Clear filters</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table admin-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th class="text-center">Items</th>
                        <th class="text-end">Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['numero']) ?></strong></td>
                            <td><?= e(format_date($order['creado_en'], true)) ?></td>
                            <td>
                                <?= e($order['cliente_nombre']) ?>
                                <small class="d-block text-muted"><?= e($order['cliente_correo']) ?></small>
                            </td>
                            <td class="text-center"><?= (int) $order['items_count'] ?></td>
                            <td class="text-end"><strong><?= e(format_price($order['total'])) ?></strong></td>
                            <td><span class="badge <?= e(status_badge_class($order['estado'])) ?>"><?= e(status_label($order['estado'])) ?></span></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-faro" href="/admin/orders/<?= e($order['numero']) ?>">View details</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
