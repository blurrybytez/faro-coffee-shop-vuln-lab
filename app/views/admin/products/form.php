<?php
$isEdit = $product !== null;
$action = $isEdit ? '/admin/products/' . (int) $product['id'] : '/admin/products';
$invalid = static fn (string $key): string => isset($errors[$key]) ? ' is-invalid' : '';
$error = static fn (string $key): ?string => $errors[$key] ?? null;
?>
<div class="admin-page-head">
    <div>
        <p class="admin-kicker"><?= $isEdit ? 'Edit product' : 'New product' ?></p>
        <h1><?= $isEdit ? e($product['nombre']) : 'Create a product' ?></h1>
        <p class="admin-lead"><?= $isEdit ? 'Update the information shown in the store.' : 'Fill in the product details to add it to the catalog.' ?></p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-outline-faro" href="/admin/products">← Back to products</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="admin-card">
            <form action="<?= e($action) ?>" method="post" enctype="multipart/form-data" novalidate>
                <?= csrf_field() ?>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="sku" class="form-label">SKU</label>
                        <?php if ($isEdit): ?>
                            <input type="text" id="sku" class="form-control" value="<?= e($product['sku']) ?>" readonly>
                            <div class="form-text">The SKU cannot be changed after creation.</div>
                        <?php else: ?>
                            <input type="text" id="sku" name="sku" class="form-control text-uppercase<?= $invalid('sku') ?>" value="<?= e($old['sku'] ?? '') ?>" maxlength="20" placeholder="CAF-010">
                            <?php if ($error('sku')): ?><div class="invalid-feedback d-block"><?= e($error('sku')) ?></div><?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-8">
                        <label for="nombre" class="form-label">Product name</label>
                        <input type="text" id="nombre" name="nombre" class="form-control<?= $invalid('nombre') ?>" value="<?= e($old['nombre'] ?? '') ?>" maxlength="80">
                        <?php if ($error('nombre')): ?><div class="invalid-feedback d-block"><?= e($error('nombre')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label for="categoria_id" class="form-label">Category</label>
                        <select id="categoria_id" name="categoria_id" class="form-select<?= $invalid('categoria_id') ?>">
                            <option value="">Select…</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>" <?= (string) $old['categoria_id'] === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($error('categoria_id')): ?><div class="invalid-feedback d-block"><?= e($error('categoria_id')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label for="precio" class="form-label">Price (S/)</label>
                        <input type="text" inputmode="decimal" id="precio" name="precio" class="form-control<?= $invalid('precio') ?>" value="<?= e($old['precio'] ?? '') ?>" placeholder="42.90">
                        <?php if ($error('precio')): ?><div class="invalid-feedback d-block"><?= e($error('precio')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label for="stock" class="form-label">Stock</label>
                        <input type="number" id="stock" name="stock" class="form-control<?= $invalid('stock') ?>" value="<?= e($old['stock'] ?? '0') ?>" min="0" max="9999" step="1">
                        <?php if ($error('stock')): ?><div class="invalid-feedback d-block"><?= e($error('stock')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label for="descripcion_corta" class="form-label">Short description</label>
                        <input type="text" id="descripcion_corta" name="descripcion_corta" class="form-control<?= $invalid('descripcion_corta') ?>" value="<?= e($old['descripcion_corta'] ?? '') ?>" maxlength="160" placeholder="One line that sums up the best of this product">
                        <?php if ($error('descripcion_corta')): ?><div class="invalid-feedback d-block"><?= e($error('descripcion_corta')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-12">
                        <label for="descripcion_larga" class="form-label">Long description</label>
                        <textarea id="descripcion_larga" name="descripcion_larga" class="form-control<?= $invalid('descripcion_larga') ?>" rows="5" maxlength="2000"><?= e($old['descripcion_larga'] ?? '') ?></textarea>
                        <?php if ($error('descripcion_larga')): ?><div class="invalid-feedback d-block"><?= e($error('descripcion_larga')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-7">
                        <label for="imagen" class="form-label">Product image</label>
                        <input type="file" id="imagen" name="imagen" class="form-control<?= $invalid('imagen') ?>" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, PNG or WebP up to 1 MB. If you don't choose one, the current image is kept.</div>
                        <?php if ($error('imagen')): ?><div class="invalid-feedback d-block"><?= e($error('imagen')) ?></div><?php endif; ?>
                    </div>
                    <div class="col-md-5">
                        <div class="form-check mt-4 pt-2">
                            <input class="form-check-input" type="checkbox" id="destacado" name="destacado" value="1" <?= !empty($old['destacado']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="destacado">Feature this product in the store</label>
                        </div>
                    </div>
                </div>
                <div class="admin-form-actions">
                    <button class="btn btn-faro" type="submit"><?= $isEdit ? 'Save changes' : 'Create product' ?></button>
                    <a class="btn btn-link-faro" href="/admin/products">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="admin-card">
            <h2 class="admin-card-title">Preview</h2>
            <img class="admin-preview" src="<?= e(product_image($isEdit ? $old['imagen'] ?? $product['imagen'] : '/assets/img/products/default.svg')) ?>" alt="Product preview">
            <?php if ($isEdit): ?>
                <p class="text-muted small mb-0">Current image. If you upload a new one, it will be replaced when you save.</p>
            <?php else: ?>
                <p class="text-muted small mb-0">If you don't upload an image, we'll use Faro's default image.</p>
            <?php endif; ?>
        </div>

        <?php if ($isEdit): ?>
            <div class="admin-card mt-4">
                <h2 class="admin-card-title">Publishing</h2>
                <?php if ((int) $product['activo'] === 1): ?>
                    <p>This product is <strong>active</strong> and visible in the store. If you deactivate it, we'll stop showing it in the catalog, but we'll keep its history.</p>
                    <form action="/admin/products/<?= (int) $product['id'] ?>/deactivate" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-secondary w-100" type="submit">Deactivate product</button>
                    </form>
                <?php else: ?>
                    <p>This product is <strong>inactive</strong> and doesn't appear in the store. You can publish it again whenever you like.</p>
                    <form action="/admin/products/<?= (int) $product['id'] ?>/reactivate" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-outline-success w-100" type="submit">Reactivate product</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
