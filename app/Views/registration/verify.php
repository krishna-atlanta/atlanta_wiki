<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle ?? 'Verify Email - Atlanta Systems', 'attr') ?>">

<section class="auth-page-wrapper">
    <div class="container">
        <div class="auth-card">
            <!-- Step Progress Indicator -->
            <div class="auth-step-tracker" aria-label="Registration steps">
                <div class="tracker-step is-complete">
                    <div class="tracker-circle">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <span class="tracker-label">Account</span>
                </div>
                <div class="tracker-step is-active">
                    <div class="tracker-circle">2</div>
                    <span class="tracker-label">Email OTP</span>
                </div>
                <div class="tracker-step">
                    <div class="tracker-circle">3</div>
                    <span class="tracker-label">Approval</span>
                </div>
            </div>

            <div class="auth-header">
                <div class="auth-header-icon" aria-hidden="true">
                    <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                </div>
                <h1>Verify Your Email</h1>
                <p>We've sent a 6-digit verification code to your email. Enter it below to confirm your address.</p>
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

            <form method="post" action="<?= site_url('register/verify') ?>">
                <?= csrf_field() ?>

                <div class="form-floating-custom text-center mb-4">
                    <label for="otpCode" class="d-block text-center mb-2">Enter 6-Digit Code</label>
                    <input id="otpCode" class="form-control-custom otp-input-box w-100" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" autocomplete="one-time-code" autofocus required>
                    <small class="text-muted d-block mt-2">Code is valid for 10 minutes.</small>
                </div>

                <button type="submit" class="btn btn-atlanta w-100 py-2 mb-3">
                    <span>Verify Code</span>
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </form>

            <form method="post" action="<?= site_url('register/resend-otp') ?>">
                <?= csrf_field() ?>
                <div class="text-center pt-2 border-top">
                    <span class="text-muted small d-block mb-2">Didn't receive the email? Check your spam folder or request a new code.</span>
                    <button type="submit" class="btn btn-atlanta-outline btn-sm">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Resend Verification Code</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
