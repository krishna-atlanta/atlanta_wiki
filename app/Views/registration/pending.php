<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle ?? 'Registration Pending Approval - Atlanta Systems', 'attr') ?>">

<section class="auth-page-wrapper">
    <div class="container">
        <div class="auth-card review-milestone-card">
            <!-- Step Progress Indicator -->
            <div class="auth-step-tracker" aria-label="Registration steps">
                <div class="tracker-step is-complete">
                    <div class="tracker-circle">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <span class="tracker-label">Account</span>
                </div>
                <div class="tracker-step is-complete">
                    <div class="tracker-circle">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    </div>
                    <span class="tracker-label">Verified</span>
                </div>
                <div class="tracker-step is-active">
                    <div class="tracker-circle">3</div>
                    <span class="tracker-label">In Review</span>
                </div>
            </div>

            <div class="milestone-icon-wrap" aria-hidden="true">
                <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>

            <h1 class="h3 font-weight-bold text-dark mb-2">Email Successfully Verified</h1>
            <p class="text-muted">Your application has been placed in our administrator review queue. To safeguard sensitive hardware schematics and proprietary firmware, access is provisioned manually.</p>

            <div class="milestone-timeline">
                <div class="timeline-row is-done">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Account registration submitted</span>
                </div>
                <div class="timeline-row is-done">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>Corporate email verified</span>
                </div>
                <div class="timeline-row is-current">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Partner verification & documentation approval pending</span>
                </div>
            </div>

            <p class="small text-muted mb-4">You will receive an automated notification once your account permissions are activated by our support team.</p>

            <a href="<?= base_url() ?>" class="btn btn-atlanta">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Return to Knowledge Base</span>
            </a>
        </div>
    </div>
</section>
</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
