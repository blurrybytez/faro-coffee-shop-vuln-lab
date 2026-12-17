<?php $activeCount = count(array_filter($products, static fn ($p) => (int) $p['activo'] === 1)); ?>
<div class="admin-page-head">
    <div>
        <p class="admin-kicker">Catalog</p>
        <h1>Products</h1>
        <p class="admin-lead"><?= count($products) ?> products in total · <?= $activeCount ?> active</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-faro" href="/admin/products/new">+ New product</a>
    </div>
</div>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table admin-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>SKU</th>
                    <th>Category</th>
                    <th class="text-end">Price</th>
                    <th class="text-center">Stock</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td>
                            <div class="admin-product-cell">
                                <img src="<?= e(product_image($product['imagen'])) ?>" alt="">
                                <div>
                                    <strong><?= e($product['nombre']) ?></strong>
                                    <small class="d-block text-muted">/<?= e($product['slug']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td><code><?= e($product['sku']) ?></code></td>
                        <td><?= e($product['categoria_nombre']) ?></td>
                        <td class="text-end"><?= e(format_price($product['precio'])) ?></td>
                        <td class="text-center"><?= (int) $product['stock'] ?></td>
                        <td>
                            <?php if ((int) $product['activo'] === 1): ?>
                                <span class="badge text-bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="admin-row-actions">
                                <a class="btn btn-sm btn-outline-faro" href="/admin/products/<?= (int) $product['id'] ?>/edit">Edit</a>
                                <?php if ((int) $product['activo'] === 1): ?>
                                    <form action="/admin/products/<?= (int) $product['id'] ?>/deactivate" method="post">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">Deactivate</button>
                                    </form>
                                <?php else: ?>
                                    <form action="/admin/products/<?= (int) $product['id'] ?>/reactivate" method="post">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-success" type="submit">Reactivate</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
