<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle ?? 'Sign In Verification - Atlanta Systems', 'attr') ?>">

<section class="auth-page-wrapper">
    <div class="container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-header-icon" aria-hidden="true">
                    <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </div>
                <h1>Sign In Verification</h1>
                <p>For your security, enter the 6-digit one-time code sent to your registered email.</p>
            </div>

            <?php if (session('error')): ?>
                <div class="alert-custom alert-danger-custom" role="alert">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span><?= esc(session('error')) ?></span>
                </div>
            <?php endif; ?>

            <?php if (session('info')): ?>
                <div class="alert-custom alert-info-custom" role="alert">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span><?= esc(session('info')) ?></span>
                </div>
            <?php endif; ?>

            <?php if (session('success')): ?>
                <div class="alert-custom alert-success-custom" role="alert">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span><?= esc(session('success')) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= site_url('login/verify') ?>" onsubmit="if(!this.checkValidity || this.checkValidity()){var btn=this.querySelector('button[type=submit]');if(btn){btn.disabled=true;btn.classList.add('disabled');}}">
                <?= csrf_field() ?>

                <div class="form-floating-custom text-center mb-4">
                    <label for="loginOtpCode" class="d-block text-center mb-2">6-Digit Sign-In Code</label>
                    <input id="loginOtpCode" class="form-control-custom otp-input-box w-100" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" autocomplete="one-time-code" autofocus required>
                    <small class="text-muted d-block mt-2">Code expires in 10 minutes (maximum 5 attempts).</small>
                </div>

                <button type="submit" class="btn btn-atlanta w-100 py-2 mb-3">
                    <span>Verify & Continue</span>
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </form>

            <form method="post" action="<?= site_url('login/resend-otp') ?>">
                <?= csrf_field() ?>
                <div class="text-center pt-2 border-top">
                    <span class="text-muted small d-block mb-2">Didn't receive your code? Check spam or request a new code.</span>
                    <button type="submit" class="btn btn-atlanta-outline btn-sm">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Resend Sign-In Code</span>
                    </button>
                </div>
            </form>

            <div class="text-center mt-3 pt-2">
                <a class="text-muted small" href="<?= site_url('login') ?>">← Back to Sign In</a>
            </div>
        </div>
    </div>
</section>
</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
