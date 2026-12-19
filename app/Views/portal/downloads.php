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
                    <li class="breadcrumb-item active text-primary fw-semibold" aria-current="page">Downloads & Firmware</li>
                </ol>
            </nav>
            <a href="<?= base_url() ?>" class="small text-muted text-decoration-none hover-primary">&larr; Back to Dashboard</a>
        </div>

        <!-- Hero Header -->
        <div class="bg-white rounded-3 border p-4 p-md-5 shadow-xs mb-4">
            <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-uppercase font-monospace" style="font-size: 0.72rem; letter-spacing: 0.06em;">
                            Firmware & Document Center
                        </span>
                        <span class="badge bg-light text-muted border font-monospace small">
                            <?= (int) $totalProducts ?> Supported Product<?= $totalProducts === 1 ? '' : 's' ?>
                        </span>
                        <?php if ($totalDocuments > 0): ?>
                            <span class="badge bg-info-subtle text-info border border-info-subtle font-monospace small">
                                <?= (int) $totalDocuments ?> Available Document<?= $totalDocuments === 1 ? '' : 's' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <h1 class="h3 fw-bold text-dark mb-2">
                        Downloads, User Manuals & Firmware Center
                    </h1>
                    <p class="text-muted mb-0" style="max-width: 740px; font-size: 0.9rem; line-height: 1.55;">
                        Official technical manuals, wiring schemes, USB drivers, firmware releases, configuration utilities, and communication protocols for Atlanta Systems hardware devices.
                    </p>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?php if (! ($isAuthorized ?? false)): ?>
                        <div class="badge bg-warning-subtle text-dark border border-warning-subtle py-2 px-3 small rounded-pill d-inline-flex align-items-center gap-1">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-5a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Partner Login Required for Downloads</span>
                        </div>
                    <?php else: ?>
                        <div class="badge bg-success-subtle text-success border border-success-subtle py-2 px-3 small rounded-pill d-inline-flex align-items-center gap-1">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Approved Partner Access Active</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Sub-Navigation Pill Filters -->
            <div class="d-flex align-items-center gap-2 flex-wrap pt-3 mt-3 border-top">
                <span class="smaller text-muted fw-semibold me-1" style="font-size: 0.76rem;">Quick Hubs:</span>
                <a href="<?= site_url('user-guide') ?>" class="btn btn-sm btn-light border text-muted rounded-pill py-1 px-3" style="font-size: 0.78rem;">
                    User Guide
                </a>
                <a href="<?= site_url('integration-guides') ?>" class="btn btn-sm btn-light border text-muted rounded-pill py-1 px-3" style="font-size: 0.78rem;">
                    Integration Guides
                </a>
                <a href="<?= site_url('api-reference') ?>" class="btn btn-sm btn-light border text-muted rounded-pill py-1 px-3" style="font-size: 0.78rem;">
                    API Reference
                </a>
                <a href="<?= site_url('downloads') ?>" class="btn btn-sm btn-primary rounded-pill py-1 px-3" style="font-size: 0.78rem;">
                    Downloads
                </a>
                <a href="<?= site_url('release-notes') ?>" class="btn btn-sm btn-light border text-muted rounded-pill py-1 px-3" style="font-size: 0.78rem;">
                    Release Notes
                </a>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="card border rounded-3 shadow-xs mb-4">
            <div class="card-body p-3 bg-light">
                <form method="get" action="<?= site_url('downloads') ?>" class="row g-2 align-items-center">
                    <!-- Search input -->
                    <div class="col-12 col-md-4 col-lg-3">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="text" name="q" class="form-control border-start-0" placeholder="Search product or code..." value="<?= esc($searchQuery ?? '') ?>">
                        </div>
                    </div>

                    <!-- Category filter -->
                    <div class="col-6 col-md-3 col-lg-3">
                        <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- All Product Categories --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= esc($cat['id']) ?>" <?= (int)($selectedCategory ?? 0) === (int)$cat['id'] ? 'selected' : '' ?>>
                                    <?= esc($cat['name']) ?> (<?= (int)$cat['product_count'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Document Type filter -->
                    <div class="col-6 col-md-3 col-lg-3">
                        <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- All Document Types --</option>
                            <option value="user_manual" <?= ($selectedDocType ?? '') === 'user_manual' ? 'selected' : '' ?>>User Manuals & Guides</option>
                            <option value="datasheet" <?= ($selectedDocType ?? '') === 'datasheet' ? 'selected' : '' ?>>Datasheets</option>
                            <option value="brochure" <?= ($selectedDocType ?? '') === 'brochure' ? 'selected' : '' ?>>Brochures</option>
                            <option value="wiring_scheme" <?= ($selectedDocType ?? '') === 'wiring_scheme' ? 'selected' : '' ?>>Wiring Schemes</option>
                            <option value="protocol" <?= ($selectedDocType ?? '') === 'protocol' ? 'selected' : '' ?>>Protocols</option>
                            <option value="driver" <?= ($selectedDocType ?? '') === 'driver' ? 'selected' : '' ?>>Drivers</option>
                            <option value="firmware" <?= ($selectedDocType ?? '') === 'firmware' ? 'selected' : '' ?>>Firmware</option>
                            <option value="software" <?= ($selectedDocType ?? '') === 'software' ? 'selected' : '' ?>>Software</option>
                            <option value="other" <?= ($selectedDocType ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>

                    <!-- Action buttons -->
                    <div class="col-12 col-md-2 col-lg-3 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                        <?php if (!empty($searchQuery) || !empty($selectedCategory) || !empty($selectedDocType) || !empty($selectedProduct)): ?>
                            <a href="<?= site_url('downloads') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Products & Documents Listing -->
        <?php if (empty($products)): ?>
            <div class="card border rounded-3 p-5 text-center bg-white shadow-xs">
                <div class="mb-3 text-muted">
                    <svg width="48" height="48" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <h5 class="fw-bold text-dark mb-1">No Products or Documents Found</h5>
                <p class="text-muted small mb-3">No Wiki-published products match the specified search or filter criteria.</p>
                <div>
                    <a href="<?= site_url('downloads') ?>" class="btn btn-sm btn-primary px-3 rounded-pill">View All Products</a>
                </div>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-4">
                <?php foreach ($products as $prod): ?>
                    <div class="card border rounded-3 shadow-xs bg-white overflow-hidden" id="product_downloads_<?= (int)$prod['id'] ?>">
                        <!-- Product Header Bar -->
                        <div class="card-header bg-light border-bottom p-3 p-md-4">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div class="d-flex align-items-center gap-3">
                                    <?php
                                    $imgPath = !empty($prod['image']) && is_file(FCPATH . 'assets/images/' . $prod['image']) 
                                        ? base_url('assets/images/' . $prod['image']) 
                                        : base_url('assets/images/default.png');
                                    ?>
                                    <img src="<?= esc($imgPath) ?>" alt="<?= esc($prod['pro_name']) ?>" class="rounded border p-1 bg-white flex-shrink-0" style="width: 54px; height: 54px; object-fit: contain;">
                                    <div>
                                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                            <h2 class="h5 fw-bold text-dark mb-0"><?= esc($prod['pro_name']) ?></h2>
                                            <?php if (!empty($prod['category_name'])): ?>
                                                <span class="badge bg-light text-dark border"><?= esc($prod['category_name']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($prod['pro_tech'])): ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= esc($prod['pro_tech']) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($prod['type'])): ?>
                                                <span class="badge bg-secondary-subtle text-secondary"><?= esc($prod['type']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted small"><?= esc($prod['title']) ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-white text-dark border px-3 py-2 rounded-pill font-monospace small">
                                        <?= (int)$prod['total_documents'] ?> File<?= $prod['total_documents'] === 1 ? '' : 's' ?>
                                    </span>
                                    <a href="<?= site_url('product/' . $prod['id']) ?>" class="btn btn-sm btn-outline-primary py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" title="View Product Wiki & Hub">
                                        <span>Product Wiki</span>
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Product Documents Body -->
                        <div class="card-body p-3 p-md-4">
                            <?php if (empty($prod['grouped_documents'])): ?>
                                <div class="p-3 rounded-3 bg-light border text-muted small d-flex align-items-center gap-2">
                                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <span>No downloadable documents available for this product yet. Check back soon or contact technical support.</span>
                                </div>
                            <?php else: ?>
                                <div class="d-flex flex-column gap-3">
                                    <?php foreach ($prod['grouped_documents'] as $grpKey => $grp): ?>
                                        <div class="border rounded-3 p-3 bg-light-subtle">
                                            <div class="small fw-bold text-dark text-uppercase tracking-wider mb-2 d-flex align-items-center gap-2">
                                                <span class="badge bg-primary text-white p-1 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 18px; height: 18px; font-size: 0.65rem;">&bull;</span>
                                                <span><?= esc($grp['label']) ?></span>
                                                <span class="badge bg-light text-muted border font-monospace smaller"><?= count($grp['docs']) ?></span>
                                            </div>

                                            <div class="row g-2">
                                                <?php foreach ($grp['docs'] as $doc): ?>
                                                    <div class="col-12 col-md-6 col-xl-4">
                                                        <div class="card h-100 border rounded-3 p-3 bg-white shadow-xs d-flex flex-column justify-content-between">
                                                            <div>
                                                                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                                                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                                                        <span class="badge bg-primary text-white font-monospace flex-shrink-0" style="font-size: 0.70rem;">
                                                                            <?= strtoupper(esc($doc['file_ext'] ?: 'DOC')) ?>
                                                                        </span>
                                                                        <span class="fw-semibold text-dark small text-truncate" title="<?= esc($doc['title']) ?>">
                                                                            <?= esc($doc['title']) ?>
                                                                        </span>
                                                                    </div>
                                                                    <span class="badge bg-light text-muted border font-monospace smaller flex-shrink-0">
                                                                        <?= esc($doc['size_formatted'] ?? '0 MB') ?>
                                                                    </span>
                                                                </div>

                                                                <div class="d-flex align-items-center gap-2 text-muted smaller font-monospace mb-2" style="font-size: 0.72rem;">
                                                                    <?php if (!empty($doc['version'])): ?>
                                                                        <span>v<?= esc($doc['version']) ?></span>
                                                                        <span>&bull;</span>
                                                                    <?php endif; ?>
                                                                    <span class="text-truncate" title="<?= esc($doc['file_name']) ?>"><?= esc($doc['file_name']) ?></span>
                                                                </div>
                                                            </div>

                                                            <!-- Actions -->
                                                            <div class="d-flex align-items-center gap-2 pt-2 border-top flex-wrap">
                                                                <?php if ($isAuthorized ?? false): ?>
                                                                    <a href="<?= site_url('documentation/view/' . $doc['id']) ?>" 
                                                                       target="_blank" 
                                                                       class="btn btn-sm btn-primary py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" 
                                                                       data-no-ajax 
                                                                       title="Open Document in Viewer">
                                                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                                        <span style="font-size: 0.78rem;">Open</span>
                                                                    </a>
                                                                    <a href="<?= site_url('documentation/download/' . $doc['id']) ?>" 
                                                                       class="btn btn-sm btn-outline-secondary py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" 
                                                                       download 
                                                                       data-no-ajax 
                                                                       title="Download Document File">
                                                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                                        <span style="font-size: 0.78rem;">Download</span>
                                                                    </a>
                                                                <?php else: ?>
                                                                    <a href="<?= site_url('login') ?>" class="btn btn-sm btn-outline-primary py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 0.78rem;">
                                                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-5a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                                        <span>Login to Download</span>
                                                                    </a>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>

