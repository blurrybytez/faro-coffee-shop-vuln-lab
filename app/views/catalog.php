<?php
$hasFilters = $q !== '' || $categorySlug !== '';
$queryBase = [];
if ($q !== '') {
    $queryBase['q'] = $q;
}
if ($categorySlug !== '') {
    $queryBase['category'] = $categorySlug;
}
if ($sort !== 'featured') {
    $queryBase['sort'] = $sort;
}
$pageUrl = static function (int $p) use ($queryBase): string {
    $query = $queryBase;
    if ($p > 1) {
        $query['page'] = $p;
    }
    return '/products' . ($query ? '?' . http_build_query($query) : '');
};
$totalPages = (int) ceil($total / max(1, $perPage));
$filterSummary = [];
if ($q !== '') {
    $filterSummary[] = 'Search: “' . $q . '”';
}
if ($categorySlug !== '') {
    $filterSummary[] = 'Category: ' . ($activeCategory['nombre'] ?? $categorySlug);
}
?>
<section class="page-head">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="/">Home</a><span>/</span><span>Catalog</span>
        </nav>
        <div class="row align-items-end g-3">
            <div class="col-lg-8">
                <p class="eyebrow">The Faro pantry</p>
                <h1 class="page-title">Catalog</h1>
                <p class="page-lead">Freshly roasted coffee, ceramics for the table, and simple gifts. Everything you see is available unless it says otherwise.</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <span class="result-count"><?= (int) $total ?> <?= $total === 1 ? 'product' : 'products' ?></span>
            </div>
        </div>
    </div>
</section>

<section class="section section-catalog">
    <div class="container">
        <form class="catalog-filters" action="/products" method="get" role="search">
            <div class="filter-field filter-grow">
                <label for="catalog-q">Search</label>
                <input id="catalog-q" type="search" name="q" value="<?= e($q) ?>" placeholder="Coffee, mug, gift…" autocomplete="off">
            </div>
            <div class="filter-field">
                <label for="catalog-cat">Category</label>
                <select id="catalog-cat" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category['slug']) ?>" <?= $categorySlug === $category['slug'] ? 'selected' : '' ?>><?= e($category['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-field">
                <label for="catalog-sort">Sort by</label>
                <select id="catalog-sort" name="sort">
                    <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Featured</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-faro" type="submit">Apply filters</button>
                <?php if ($hasFilters): ?><a class="btn btn-link-faro" href="/products">Clear filters</a><?php endif; ?>
            </div>
        </form>

        <?php if ($filterSummary): ?>
            <div class="filter-summary">
                <?php foreach ($filterSummary as $item): ?><span><?= e($item) ?></span><?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($products === []): ?>
            <div class="empty-state">
                <img src="/assets/img/products/default.svg" alt="" width="140" height="140">
                <h2>No products match those filters</h2>
                <p>Try another word or go back to the full catalog.</p>
                <a class="btn btn-faro" href="/products">Clear filters</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($products as $product): ?>
                    <div class="col-sm-6 col-lg-4 col-xl-3">
                        <?php $cardRedirect = is_internal_path($_SERVER['REQUEST_URI'] ?? null) ? (string) $_SERVER['REQUEST_URI'] : '/products'; include BASE_PATH . '/views/partials/product-card.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pager" aria-label="Catalog pagination">
                    <?php if ($page > 1): ?><a class="pager-link" href="<?= e($pageUrl($page - 1)) ?>">← Previous</a><?php else: ?><span class="pager-link disabled">← Previous</span><?php endif; ?>
                    <span class="pager-status">Page <?= (int) $page ?> of <?= (int) $totalPages ?></span>
                    <?php if ($page < $totalPages): ?><a class="pager-link" href="<?= e($pageUrl($page + 1)) ?>">Next →</a><?php else: ?><span class="pager-link disabled">Next →</span><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
