<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle ?? 'Partner Registration - Atlanta Systems', 'attr') ?>">

<section class="auth-page-wrapper">
    <div class="container">
        <div class="auth-card">
            <!-- Step Progress Indicator -->
            <div class="auth-step-tracker" aria-label="Registration steps">
                <div class="tracker-step is-active">
                    <div class="tracker-circle">1</div>
                    <span class="tracker-label">Account</span>
                </div>
                <div class="tracker-step">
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
                    <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <h1>Request Partner Access</h1>
                <p>Register to unlock technical manuals, wiring diagrams, and firmware.</p>
            </div>

            <?php if (session('error')): ?>
                <div class="alert-custom alert-danger-custom" role="alert">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span><?= esc(session('error')) ?></span>
                </div>
            <?php endif; ?>

            <?php if (session('errors')): ?>
                <div class="alert-custom alert-danger-custom flex-column align-items-start" role="alert">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <strong>Please correct the following errors:</strong>
                    </div>
                    <ul class="mb-0 ps-3">
                        <?php foreach ((array) session('errors') as $err): ?>
                            <li><?= esc($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= site_url('register') ?>">
                <?= csrf_field() ?>

                <div class="form-floating-custom">
                    <label for="regName">Full Name</label>
                    <input id="regName" class="form-control-custom" name="name" placeholder="e.g. John Doe" value="<?= esc(old('name')) ?>" required autocomplete="name">
                </div>

                <div class="form-floating-custom">
                    <label for="regEmail">Work / Company Email</label>
                    <input id="regEmail" class="form-control-custom" type="email" name="email" placeholder="name@company.com" value="<?= esc(old('email')) ?>" required autocomplete="email">
                </div>

                <div class="form-floating-custom">
                    <label for="regPhone">Phone Number</label>
                    <input id="regPhone" class="form-control-custom" name="phone" placeholder="+1 (555) 000-0000" value="<?= esc(old('phone')) ?>" required autocomplete="tel">
                </div>

                <div class="form-floating-custom">
                    <label for="regPassword">Password</label>
                    <div class="password-input-wrapper">
                        <input id="regPassword" class="form-control-custom" type="password" name="password" placeholder="Min. 12 characters" required autocomplete="new-password">
                        <button type="button" class="password-toggle-btn" aria-label="Show password" title="Show password" tabindex="-1">
                            <svg class="eye-icon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="eye-off-icon d-none" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                        </button>
                    </div>
                    <small class="text-muted d-block mt-1">Must contain at least 12 characters, including uppercase, lowercase, and a number.</small>
                </div>

                <div class="form-floating-custom mb-4">
                    <label for="regConfirmPassword">Confirm Password</label>
                    <div class="password-input-wrapper">
                        <input id="regConfirmPassword" class="form-control-custom" type="password" name="confirm_password" placeholder="Repeat password" required autocomplete="new-password">
                        <button type="button" class="password-toggle-btn" aria-label="Show password" title="Show password" tabindex="-1">
                            <svg class="eye-icon" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg class="eye-off-icon d-none" width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-atlanta w-100 py-2">
                    <span>Continue to Verification</span>
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </form>

            <div class="text-center mt-4">
                <span class="text-muted small">Already approved or an administrator?</span>
                <a class="text-primary font-weight-bold small ms-1" href="<?= site_url('admin/login') ?>">Admin sign in</a>
            </div>
        </div>
    </div>
</section>
</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
