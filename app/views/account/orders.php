<?php
$count = count($orders);
?>
<section class="page-head page-head-sm">
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a><span>/</span><span>My orders</span></nav>
        <div class="row align-items-end g-3">
            <div class="col-md-8">
                <p class="eyebrow">Your account</p>
                <h1 class="page-title">My orders</h1>
                <p class="page-lead">Here you can track the status of your purchases and review what you ordered.</p>
            </div>
            <div class="col-md-4 text-md-end">
                <span class="result-count"><?= $count ?> <?= $count === 1 ? 'order' : 'orders' ?></span>
            </div>
        </div>
    </div>
</section>

<section class="section section-account">
    <div class="container">
        <?php if ($orders === []): ?>
            <div class="empty-state">
                <img src="/assets/img/products/default.svg" alt="" width="150" height="150">
                <h2>You don't have any orders yet</h2>
                <p>When you place your first order, it will appear here with its status and details.</p>
                <a class="btn btn-faro btn-lg" href="/products">Browse the catalog</a>
            </div>
        <?php else: ?>
            <div class="order-cards">
                <?php foreach ($orders as $order): ?>
                    <article class="order-card">
                        <div class="order-card-main">
                            <span class="order-number"><?= e($order['numero']) ?></span>
                            <span class="order-date"><?= e(format_date($order['creado_en'], true)) ?></span>
                        </div>
                        <div class="order-card-meta">
                            <span class="badge <?= e(status_badge_class($order['estado'])) ?>"><?= e(status_label($order['estado'])) ?></span>
                            <span><?= (int) $order['items_count'] ?> <?= (int) $order['items_count'] === 1 ? 'item' : 'items' ?></span>
                        </div>
                        <div class="order-card-total">
                            <span>Total</span>
                            <strong><?= e(format_price($order['total'])) ?></strong>
                        </div>
                        <a class="btn btn-outline-faro btn-sm" href="/account/orders/<?= e($order['numero']) ?>">View details</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
