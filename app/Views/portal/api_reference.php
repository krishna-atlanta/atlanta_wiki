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
                    <li class="breadcrumb-item active text-primary fw-semibold" aria-current="page">API Reference</li>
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
                            Communication Protocols
                        </span>
                        <?php if ($totalProducts > 0): ?>
                            <span class="badge bg-light text-muted border font-monospace small">
                                <?= (int) $totalProducts ?> Supported Device<?= $totalProducts === 1 ? '' : 's' ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <h1 class="h3 fw-bold text-dark mb-2">
                        API Reference & Protocol Specifications
                    </h1>
                    <p class="text-muted mb-0" style="max-width: 720px; font-size: 0.9rem; line-height: 1.55;">
                        Official communication protocols, binary packet schemas, TCP/UDP server integration formats, and parameter dictionaries for Atlanta Systems telematics hardware.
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
                            <span>Approved Partner Access Unlocked</span>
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
                <a href="<?= site_url('api-reference') ?>" class="btn btn-sm btn-primary rounded-pill py-1 px-3" style="font-size: 0.78rem;">
                    API Reference
                </a>
                <a href="<?= site_url('release-notes') ?>" class="btn btn-sm btn-light border text-muted rounded-pill py-1 px-3" style="font-size: 0.78rem;">
                    Release Notes
                </a>
            </div>
        </div>

        <!-- Products List with Verified Protocol Documents -->
        <?php if (!empty($products)): ?>
            <div class="row g-4" id="apiRefProductsGrid">
                <?php foreach ($products as $prod): ?>
                    <div class="col-12 col-lg-6">
                        <div class="card border rounded-3 bg-white shadow-xs h-100 d-flex flex-column overflow-hidden product-protocol-card">
                            <!-- Product Identification Header -->
                            <div class="p-3 p-md-4 border-bottom bg-light-subtle">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="rounded-3 bg-white border p-2 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width: 56px; height: 56px;">
                                        <?php if (!empty($prod['thumbnail'])): ?>
                                            <img src="<?= base_url(esc($prod['thumbnail'], 'attr')) ?>" alt="<?= esc($prod['pro_name']) ?>" style="max-height: 40px; max-width: 40px; object-fit: contain;">
                                        <?php else: ?>
                                            <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                            <span class="badge bg-primary text-white font-monospace small">
                                                <?= esc($prod['pro_name']) ?>
                                            </span>
                                            <span class="badge bg-light text-muted border small">
                                                <?= esc($prod['category_name']) ?>
                                            </span>
                                            <?php if (!empty($prod['pro_tech'])): ?>
                                                <span class="badge bg-info-subtle text-info border border-info-subtle small font-monospace">
                                                    <?= esc($prod['pro_tech']) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <h2 class="h6 fw-bold text-dark mb-0 text-truncate">
                                            <?= esc($prod['title'] ?: $prod['pro_name']) ?>
                                        </h2>
                                        <div class="text-muted smaller" style="font-size: 0.74rem;">
                                            Type: <?= esc($prod['type'] ?: 'Telematics') ?>
                                        </div>
                                    </div>
                                    <a href="<?= site_url('product/' . $prod['id']) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2 flex-shrink-0" title="View Product Hub">
                                        &rarr;
                                    </a>
                                </div>
                            </div>

                            <!-- Verified Protocol Documents Section -->
                            <div class="p-3 p-md-4 d-flex flex-column gap-3 flex-grow-1 justify-content-between">
                                <div class="d-flex flex-column gap-2">
                                    <div class="small fw-bold text-dark d-flex align-items-center justify-content-between mb-1">
                                        <span>Verified Protocol Specification</span>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.65rem;">
                                            Verified File
                                        </span>
                                    </div>

                                    <?php foreach ($prod['documents'] as $doc): ?>
                                        <div class="p-3 rounded-3 border bg-light d-flex flex-column gap-2">
                                            <div class="d-flex align-items-start justify-content-between gap-2">
                                                <div class="d-flex align-items-center gap-2 min-w-0">
                                                    <span class="badge bg-primary text-white font-monospace flex-shrink-0">
                                                        <?= strtoupper(esc($doc['file_ext'] ?: 'PDF')) ?>
                                                    </span>
                                                    <span class="fw-semibold text-dark small text-truncate" title="<?= esc($doc['title']) ?>">
                                                        <?= esc($doc['title']) ?>
                                                    </span>
                                                </div>
                                                <span class="badge bg-white text-muted border font-monospace smaller flex-shrink-0">
                                                    <?= esc($doc['size_formatted'] ?? 'PDF') ?>
                                                </span>
                                            </div>

                                            <?php if (!empty($doc['version'])): ?>
                                                <div class="text-muted smaller font-monospace" style="font-size: 0.72rem;">
                                                    Protocol Spec Version: v<?= esc($doc['version']) ?>
                                                </div>
                                            <?php endif; ?>

                                            <!-- Document Viewer Actions -->
                                            <div class="d-flex align-items-center gap-2 pt-2 border-top flex-wrap">
                                                <?php if ($isAuthorized ?? false): ?>
                                                    <a href="<?= site_url('documentation/view/' . $doc['id']) ?>" 
                                                       target="_blank" 
                                                       class="btn btn-sm btn-primary py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1 font-weight-semibold" 
                                                       data-no-ajax 
                                                       title="Open in Document Viewer">
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                        <span>Open Document</span>
                                                    </a>
                                                    <a href="<?= site_url('documentation/download/' . $doc['id']) ?>" 
                                                       class="btn btn-sm btn-outline-secondary py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1" 
                                                       download 
                                                       data-no-ajax 
                                                       title="Download Document File">
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                        <span>Download</span>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?= site_url('login') ?>" class="btn btn-sm btn-outline-primary py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1">
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-5a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                        <span>Login to Access Protocol</span>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Optional Portal Reader Deep Link -->
                                <?php if (!empty($prod['reader_article'])): ?>
                                    <div class="pt-2 border-top d-flex align-items-center justify-content-between">
                                        <span class="text-muted smaller" style="font-size: 0.74rem;">Technical Manual Guide:</span>
                                        <a href="<?= site_url('product/' . $prod['id'] . '/documentation/2/' . ($prod['reader_article']['slug'] ?: $prod['reader_article']['id'])) ?>" 
                                           class="smaller text-primary text-decoration-none fw-semibold d-inline-flex align-items-center gap-1">
                                            <span>Read Online Guide</span>
                                            <span>&rarr;</span>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- Useful Empty State -->
            <div class="p-5 rounded-3 border bg-white shadow-xs text-center my-4">
                <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center p-3 mb-3 border text-primary">
                    <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <h2 class="h5 fw-bold text-dark mb-2">No Protocol Documents Available</h2>
                <p class="text-muted small mb-4" style="max-width: 520px; margin: 0 auto; line-height: 1.55;">
                    The API Reference directory strictly lists devices with a verified, active Protocol Document on file. No verified protocol documents are currently linked to active products.
                </p>
                <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                    <a href="<?= site_url('products') ?>" class="btn btn-sm btn-primary rounded-pill px-4 py-2">
                        Browse Product Catalog
                    </a>
                    <a href="<?= site_url('documentation/category/2') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-4 py-2">
                        Explore Technical Manuals
                    </a>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
