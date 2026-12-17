<?php
$generalError = $errors['general'] ?? null;
?>
<section class="auth-section">
    <div class="container">
        <div class="auth-shell">
            <div class="auth-aside">
                <img src="/assets/img/brand/logo-faro.svg" width="52" height="52" alt="">
                <p class="eyebrow eyebrow-light">Faro Store</p>
                <h1 class="auth-aside-title">Good to see<br>you again.</h1>
                <p class="auth-aside-copy">Sign in to check your orders, continue your purchase, or manage your store if you're part of the Faro team.</p>
                <img src="/assets/img/brand/hero-faro.svg" alt="" class="auth-art">
            </div>
            <div class="auth-main">
                <p class="eyebrow">Your account</p>
                <h2 class="auth-title">Sign in</h2>
                <p class="auth-lead">Sign in with your email and password.</p>

                <?php if ($generalError): ?>
                    <div class="alert alert-danger" role="alert"><?= e($generalError) ?></div>
                <?php endif; ?>

                <form action="/login" method="post" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="next" value="<?= e($next) ?>">
                    <div class="mb-3">
                        <label for="correo" class="form-label">Email address</label>
                        <input type="email" id="correo" name="correo" class="form-control form-control-lg" value="<?= e($old['correo'] ?? '') ?>" autocomplete="email" autofocus>
                    </div>
                    <div class="mb-4">
                        <label for="contrasena" class="form-label">Password</label>
                        <input type="password" id="contrasena" name="contrasena" class="form-control form-control-lg" autocomplete="current-password">
                    </div>
                    <button class="btn btn-faro btn-lg w-100" type="submit">Sign in</button>
                </form>

                <p class="auth-switch">First time here? <a href="/register">Create your account</a></p>
            </div>
        </div>
    </div>
</section>
