<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle ?? 'Forgot Password - Atlanta Systems', 'attr') ?>">

<section class="auth-page-wrapper">
    <div class="container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-header-icon" aria-hidden="true">
                    <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                </div>
                <h1>Forgot Password</h1>
                <p>Enter your registered partner email address. If an approved account exists, we'll send you a secure link to reset your password.</p>
            </div>

            <?php if (session('error')): ?>
                <div class="alert-custom alert-danger-custom" role="alert">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span><?= esc(session('error')) ?></span>
                </div>
            <?php endif; ?>

            <?php if (session('success')): ?>
                <div class="alert-custom alert-success-custom" role="alert">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span><?= esc(session('success')) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= site_url('forgot-password') ?>">
                <?= csrf_field() ?>

                <div class="form-floating-custom mb-4">
                    <label for="resetEmail">Registered Email</label>
                    <input id="resetEmail" class="form-control-custom" type="email" name="email" value="<?= esc(old('email')) ?>" placeholder="name@company.com" required autocomplete="email" autofocus>
                </div>

                <button type="submit" class="btn btn-atlanta w-100 py-2">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                    <span>Send Reset Instructions</span>
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <span class="text-muted small">Remember your password?</span>
                <a class="text-primary font-weight-bold small ms-1" href="<?= site_url('login') ?>">Back to sign in</a>
            </div>
        </div>
    </div>
</section>
</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>

