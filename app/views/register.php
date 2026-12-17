<?php
$fieldError = static function (string $key) use ($errors): ?string {
    return $errors[$key] ?? null;
};
$invalid = static fn (string $key): string => isset($errors[$key]) ? ' is-invalid' : '';
?>
<section class="auth-section">
    <div class="container">
        <div class="auth-shell auth-shell-reverse">
            <div class="auth-aside auth-aside-register">
                <img src="/assets/img/brand/logo-faro.svg" width="52" height="52" alt="">
                <p class="eyebrow eyebrow-light">Faro Store</p>
                <h1 class="auth-aside-title">An account<br>for your coffee.</h1>
                <p class="auth-aside-copy">Save your delivery details, check your order status, and come back to your favorites whenever you like.</p>
                <img src="/assets/img/brand/hero-faro.svg" alt="" class="auth-art">
            </div>
            <div class="auth-main">
                <p class="eyebrow">First time</p>
                <h2 class="auth-title">Create account</h2>
                <p class="auth-lead">We just need a few details to prepare for your next purchase.</p>

                <form action="/register" method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label for="nombre" class="form-label">Full name</label>
                        <input type="text" id="nombre" name="nombre" class="form-control<?= $invalid('nombre') ?>" value="<?= e($old['nombre'] ?? '') ?>" autocomplete="name" maxlength="80" autofocus>
                        <?php if ($fieldError('nombre')): ?><div class="invalid-feedback d-block"><?= e($fieldError('nombre')) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="correo" class="form-label">Email address</label>
                        <input type="email" id="correo" name="correo" class="form-control<?= $invalid('correo') ?>" value="<?= e($old['correo'] ?? '') ?>" autocomplete="email" maxlength="190">
                        <?php if ($fieldError('correo')): ?><div class="invalid-feedback d-block"><?= e($fieldError('correo')) ?></div><?php endif; ?>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="contrasena" class="form-label">Password</label>
                                <input type="password" id="contrasena" name="contrasena" class="form-control<?= $invalid('contrasena') ?>" autocomplete="new-password" maxlength="64">
                                <?php if ($fieldError('contrasena')): ?><div class="invalid-feedback d-block"><?= e($fieldError('contrasena')) ?></div><?php endif; ?>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="mb-3">
                                <label for="contrasena_confirmacion" class="form-label">Confirm password</label>
                                <input type="password" id="contrasena_confirmacion" name="contrasena_confirmacion" class="form-control<?= $invalid('contrasena_confirmacion') ?>" autocomplete="new-password" maxlength="64">
                                <?php if ($fieldError('contrasena_confirmacion')): ?><div class="invalid-feedback d-block"><?= e($fieldError('contrasena_confirmacion')) ?></div><?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <p class="form-hint">Between 8 and 64 characters, with at least one letter and one number.</p>
                    <button class="btn btn-faro btn-lg w-100" type="submit">Create account</button>
                </form>

                <p class="auth-switch">Already have an account? <a href="/login">Sign in</a></p>
            </div>
        </div>
    </div>
</section>
