<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle, 'attr') ?>">

<div class="wiki-dashboard-layout d-flex">
    <!-- LEFT SIDEBAR -->
    <aside class="wiki-sidebar-col offcanvas-lg offcanvas-start bg-white border-end flex-shrink-0" id="wikiSidebar" tabindex="-1" style="width: 250px;">
        <?= $this->include('layouts/partials/sidebar') ?>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="wiki-main-col flex-grow-1 min-vw-0 p-3 p-lg-4 p-xl-5">

        <!-- Breadcrumbs & Quick Link Back -->
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-decoration-none text-muted hover-primary">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= site_url('documentation') ?>" class="text-decoration-none text-muted hover-primary">Resources</a></li>
                    <li class="breadcrumb-item active text-primary fw-semibold" aria-current="page">Release Notes</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2">
                <?php if ($isAdmin ?? false): ?>
                    <a href="<?= site_url('admin/documentation?tab=release-notes') ?>" class="btn btn-sm btn-outline-primary py-1 px-3 rounded-pill" data-no-ajax>
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-1"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span>Manage Releases</span>
                    </a>
                <?php endif; ?>
                <a href="<?= base_url() ?>" class="small text-muted text-decoration-none hover-primary">&larr; Back to Dashboard</a>
            </div>
        </div>

        <!-- Header Hero Card -->
        <div class="bg-white rounded-3 border p-4 p-md-5 shadow-xs mb-4">
            <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-uppercase font-monospace" style="font-size: 0.72rem; letter-spacing: 0.06em;">
                            Changelog & Updates
                        </span>
                        <span class="badge bg-light text-muted border font-monospace small">
                            <?= count($releases) ?> Release<?= count($releases) === 1 ? '' : 's' ?>
                        </span>
                    </div>
                    <h1 class="h3 fw-bold text-dark mb-2">
                        Release Notes & Platform History
                    </h1>
                    <p class="text-muted mb-0" style="max-width: 680px; font-size: 0.9rem; line-height: 1.55;">
                        Track new features, performance improvements, bug fixes, protocol changes, and security updates across the Atlanta Systems Wiki Portal and hardware services.
                    </p>
                </div>
            </div>
        </div>

        <!-- Releases Timeline / Stack -->
        <?php if (!empty($releases)): ?>
            <div class="release-notes-timeline d-flex flex-column gap-4">
                <?php foreach ($releases as $idx => $rel): ?>
                    <article class="card border rounded-3 bg-white shadow-xs overflow-hidden release-card" id="release-v<?= esc(str_replace('.', '-', $rel['version']), 'attr') ?>">
                        <!-- Release Card Header -->
                        <div class="card-header bg-light-subtle border-bottom p-3 p-md-4">
                            <div class="d-flex align-items-start justify-content-between flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-primary text-white font-monospace fs-6 px-3 py-1 rounded-pill">
                                        v<?= esc($rel['version']) ?>
                                    </span>
                                    <?php if ($idx === 0): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                                            Latest Release
                                        </span>
                                    <?php endif; ?>
                                    <span class="text-muted small d-inline-flex align-items-center gap-1 font-monospace">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <?= esc(date('F d, Y', strtotime($rel['release_date']))) ?>
                                    </span>
                                </div>
                            </div>
                            <h2 class="h5 fw-bold text-dark mt-2 mb-1">
                                <?= esc($rel['title']) ?>
                            </h2>
                            <?php if (!empty($rel['summary'])): ?>
                                <p class="text-muted small mb-0 mt-1" style="line-height: 1.5;">
                                    <?= esc($rel['summary']) ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <!-- Release Changes Content -->
                        <div class="card-body p-3 p-md-4">
                            <div class="row g-4">
                                <!-- 1. New Features -->
                                <?php if (!empty($rel['features_list'])): ?>
                                    <div class="col-12 col-md-6">
                                        <div class="h-100 p-3 rounded-3 bg-light border border-success-subtle">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <span class="p-1 rounded bg-success text-white d-inline-flex align-items-center justify-content-center" style="width: 22px; height: 22px;">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                                </span>
                                                <h3 class="h6 fw-bold text-dark mb-0">New Features</h3>
                                            </div>
                                            <ul class="list-unstyled mb-0 small ps-1">
                                                <?php foreach ($rel['features_list'] as $feat): ?>
                                                    <li class="d-flex align-items-start gap-2 mb-2">
                                                        <span class="text-success fw-bold">&bull;</span>
                                                        <span class="text-dark" style="line-height: 1.45;"><?= esc($feat) ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- 2. Improvements -->
                                <?php if (!empty($rel['improvements_list'])): ?>
                                    <div class="col-12 col-md-6">
                                        <div class="h-100 p-3 rounded-3 bg-light border border-primary-subtle">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <span class="p-1 rounded bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 22px; height: 22px;">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                                </span>
                                                <h3 class="h6 fw-bold text-dark mb-0">Improvements</h3>
                                            </div>
                                            <ul class="list-unstyled mb-0 small ps-1">
                                                <?php foreach ($rel['improvements_list'] as $imp): ?>
                                                    <li class="d-flex align-items-start gap-2 mb-2">
                                                        <span class="text-primary fw-bold">&bull;</span>
                                                        <span class="text-dark" style="line-height: 1.45;"><?= esc($imp) ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- 3. Bug Fixes -->
                                <?php if (!empty($rel['bug_fixes_list'])): ?>
                                    <div class="col-12 col-md-6">
                                        <div class="h-100 p-3 rounded-3 bg-light border border-warning-subtle">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <span class="p-1 rounded bg-warning text-dark d-inline-flex align-items-center justify-content-center" style="width: 22px; height: 22px;">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                                </span>
                                                <h3 class="h6 fw-bold text-dark mb-0">Bug Fixes</h3>
                                            </div>
                                            <ul class="list-unstyled mb-0 small ps-1">
                                                <?php foreach ($rel['bug_fixes_list'] as $fix): ?>
                                                    <li class="d-flex align-items-start gap-2 mb-2">
                                                        <span class="text-warning fw-bold">&bull;</span>
                                                        <span class="text-dark" style="line-height: 1.45;"><?= esc($fix) ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- 4. Security Updates -->
                                <?php if (!empty($rel['security_updates_list'])): ?>
                                    <div class="col-12 col-md-6">
                                        <div class="h-100 p-3 rounded-3 bg-light border border-secondary-subtle">
                                            <div class="d-flex align-items-center gap-2 mb-2">
                                                <span class="p-1 rounded bg-secondary text-white d-inline-flex align-items-center justify-content-center" style="width: 22px; height: 22px;">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                                </span>
                                                <h3 class="h6 fw-bold text-dark mb-0">Security Updates</h3>
                                            </div>
                                            <ul class="list-unstyled mb-0 small ps-1">
                                                <?php foreach ($rel['security_updates_list'] as $sec): ?>
                                                    <li class="d-flex align-items-start gap-2 mb-2">
                                                        <span class="text-secondary fw-bold">&bull;</span>
                                                        <span class="text-dark" style="line-height: 1.45;"><?= esc($sec) ?></span>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="p-5 rounded-3 border bg-white shadow-xs text-center my-4">
                <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center p-3 mb-3 border text-muted">
                    <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <h2 class="h5 fw-bold text-dark mb-2">No Published Release Notes</h2>
                <p class="text-muted small mb-4" style="max-width: 480px; margin: 0 auto;">
                    There are currently no published release notes available. Published software updates and changelogs will appear here.
                </p>
                <a href="<?= site_url('documentation') ?>" class="btn btn-sm btn-primary rounded-pill px-4 py-2">
                    Back to Documentation Hub
                </a>
            </div>
        <?php endif; ?>

    </div>
</div>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
