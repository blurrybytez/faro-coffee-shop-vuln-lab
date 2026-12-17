<section class="section section-error">
    <div class="container">
        <div class="error-card">
            <img src="/assets/img/brand/logo-faro.svg" width="56" height="56" alt="">
            <p class="eyebrow">Faro Store</p>
            <h1><?= e($heading ?? 'Something went wrong') ?></h1>
            <p><?= e($message ?? "We couldn't complete the operation.") ?></p>
            <?php if (!empty($linkHref) && !empty($linkText)): ?>
                <a class="btn btn-faro" href="<?= e($linkHref) ?>"><?= e($linkText) ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>
