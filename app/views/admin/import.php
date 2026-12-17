<?php
$hasResult = $result !== null;
?>
<div class="admin-page-head">
    <div>
        <p class="admin-kicker">Catalog</p>
        <h1>Import products</h1>
        <p class="admin-lead">Load several new products from a ZIP with a CSV and an images folder.</p>
    </div>
    <div class="admin-head-actions">
        <a class="btn btn-outline-faro" href="/admin/products">← Back to products</a>
    </div>
</div>

<?php if ($hasResult): ?>
    <div class="alert <?= $result['ok'] ? 'alert-success' : 'alert-danger' ?> alert-import" role="alert">
        <?php if ($result['ok']): ?>
            <strong><?= (int) $result['products'] ?> <?= (int) $result['products'] === 1 ? 'product imported' : 'products imported' ?></strong>
            <div class="mt-1">They're now available in the catalog. <a href="/admin/products" class="alert-link">View products</a></div>
        <?php else: ?>
            <strong>We couldn't import the file</strong>
            <ul class="mb-0 mt-2">
                <?php foreach ($result['errors'] as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-5">
        <div class="admin-card">
            <h2 class="admin-card-title">Upload file</h2>
            <form action="/admin/import" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <label for="archivo" class="form-label">ZIP file</label>
                <input type="file" id="archivo" name="archivo" class="form-control" accept=".zip,application/zip">
                <div class="form-text mb-3">Maximum 5 MB. Must include <code>products.csv</code> at the root.</div>
                <button class="btn btn-faro w-100" type="submit">Import products</button>
            </form>
            <div class="import-note">
                <strong>All-or-nothing import.</strong> If a row has an error, no products are created and no images are saved. Review the errors and upload the corrected file again.
            </div>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="admin-card">
            <h2 class="admin-card-title">Expected format</h2>
            <p>The ZIP must contain a <code>products.csv</code> file at the root and, if there are images, an <code>images/</code> folder. The CSV uses these exact columns:</p>
            <pre class="import-code">sku,name,category,price,stock,short_description,long_description,image
CAF-020,House Coffee,Coffee,42.90,12,Small-batch roasted coffee with cacao and panela notes.,Roasted weekly for the shop.,images/house-coffee.jpg</pre>
            <ul class="import-rules">
                <li>Up to 200 rows per file and 5 MB per ZIP.</li>
                <li>The SKU must be new, 4 to 20 alphanumeric characters or hyphens, and unique within the file.</li>
                <li>The category must exist: <strong>Coffee</strong>, <strong>Table</strong> or <strong>Gifts</strong>.</li>
                <li>Price greater than 0 with up to two decimals; integer stock between 0 and 9999.</li>
                <li>Optional image: JPG, PNG or WebP up to 1 MB inside <code>images/</code>.</li>
                <li>Only the CSV and the images it references are processed. External paths and extra files are not allowed.</li>
            </ul>
            <p class="text-muted small mb-0">Imported products are created as active. Those with stock 0 will show as “Sold out”.</p>
        </div>
    </div>
</div>
