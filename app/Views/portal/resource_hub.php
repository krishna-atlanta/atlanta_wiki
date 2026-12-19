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
    <div class="wiki-main-col flex-grow-1 min-vw-0 p-3 p-lg-4">

        <!-- Breadcrumbs & Navigation -->
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item"><a href="<?= site_url('documentation') ?>" class="text-decoration-none">Documentation</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= esc($resourceMeta['title']) ?></li>
                </ol>
            </nav>
            <a href="<?= base_url() ?>" class="small text-primary fw-semibold text-decoration-none">&larr; Back to Dashboard</a>
        </div>

        <!-- Hero Header -->
        <div class="bg-white rounded-3 border p-3 p-lg-4 shadow-xs mb-4">
            <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
                <div>
                    <div class="text-uppercase text-primary fw-bold mb-1" style="font-size: 0.72rem; letter-spacing: 0.08em;">
                        Global Technical Resource
                    </div>
                    <h1 class="h4 fw-bold text-dark mb-1">
                        <?= esc($resourceMeta['title']) ?>
                    </h1>
                    <p class="text-muted smaller mb-0" style="max-width: 600px; font-size: 0.82rem; line-height: 1.45;">
                        <?= esc($resourceMeta['subtitle']) ?>
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-light text-secondary border font-monospace px-3 py-2 rounded-pill small">
                        <?= (int)$totalArticles ?> Guide<?= $totalArticles === 1 ? '' : 's' ?>
                    </span>
                    <?php if ($totalDocuments > 0): ?>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-3 py-2 rounded-pill small">
                            <?= (int)$totalDocuments ?> Manual<?= $totalDocuments === 1 ? '' : 's' ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Hub Switcher -->
            <div class="d-flex align-items-center gap-2 flex-wrap pt-3 mt-3 border-top">
                <span class="smaller text-muted fw-semibold me-1" style="font-size: 0.76rem;">Switch Resource:</span>
                <a href="<?= site_url('user-guide') ?>" class="btn btn-sm rounded-pill py-1 px-3 <?= $resourceType === 'user-guide' ? 'btn-primary' : 'btn-light border text-muted' ?>" style="font-size: 0.78rem;">
                    User Guide
                </a>
                <a href="<?= site_url('integration-guides') ?>" class="btn btn-sm rounded-pill py-1 px-3 <?= $resourceType === 'integration-guides' ? 'btn-primary' : 'btn-light border text-muted' ?>" style="font-size: 0.78rem;">
                    Integration Guides
                </a>
                <a href="<?= site_url('api-reference') ?>" class="btn btn-sm rounded-pill py-1 px-3 <?= $resourceType === 'api-reference' ? 'btn-primary' : 'btn-light border text-muted' ?>" style="font-size: 0.78rem;">
                    API Reference
                </a>
                <a href="<?= site_url('troubleshooting') ?>" class="btn btn-sm rounded-pill py-1 px-3 <?= $resourceType === 'troubleshooting' ? 'btn-primary' : 'btn-light border text-muted' ?>" style="font-size: 0.78rem;">
                    Troubleshooting
                </a>
            </div>
        </div>

        <!-- Documentation Grouped by Product -->
        <?php if (!empty($groupedProducts)): ?>
            <div class="row g-3">
                <?php foreach ($groupedProducts as $group): ?>
                    <?php 
                        $imgName = !empty($group['image']) && strtolower(trim((string)$group['image'])) !== 'null' ? trim($group['image']) : (trim($group['product_name']) . '.webp');
                        $hasImg = is_file(FCPATH . 'assets/images/products/' . $imgName);
                    ?>
                    <div class="col-md-6 col-xl-6">
                        <div class="p-3 rounded-3 border bg-white shadow-xs h-100 d-flex flex-column">
                            <!-- Product Header -->
                            <div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="p-1 rounded bg-light border d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                                        <?php if ($hasImg): ?>
                                            <img src="<?= base_url('assets/images/products/' . esc($imgName, 'attr')) ?>" alt="<?= esc($group['product_name']) ?>" style="max-height: 28px; max-width: 28px; object-fit: contain;">
                                        <?php else: ?>
                                            <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-muted"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <h2 class="h6 fw-bold text-dark mb-0"><?= esc($group['product_name']) ?></h2>
                                        <span class="text-muted smaller" style="font-size: 0.72rem;">Available Technical Resources</span>
                                    </div>
                                </div>
                                <a href="<?= site_url('product/' . $group['product_id']) ?>" class="smaller text-primary text-decoration-none fw-semibold" style="font-size: 0.74rem;">
                                    View Hub &rarr;
                                </a>
                            </div>

                            <!-- List of Articles -->
                            <div class="d-flex flex-column gap-2 mb-3 flex-grow-1">
                                <?php foreach ($group['articles'] as $art): ?>
                                    <a href="<?= site_url('product/' . $art['pid'] . '/documentation/' . $art['wiki_category'] . '/' . ($art['slug'] ?: $art['id'])) ?>" 
                                       class="p-2 rounded-2 border bg-light-subtle text-decoration-none text-dark hover-elevate d-flex align-items-center justify-content-between">
                                        <div class="d-flex align-items-center gap-2 min-vw-0">
                                            <span class="text-primary flex-shrink-0">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            </span>
                                            <span class="small fw-medium text-dark text-truncate" style="font-size: 0.82rem;">
                                                <?= esc($art['title']) ?>
                                            </span>
                                        </div>
                                        <span class="text-muted smaller flex-shrink-0 ms-2">&rarr;</span>
                                    </a>
                                <?php endforeach; ?>

                                <!-- Downloadable Documents -->
                                <?php foreach ($group['documents'] as $doc): ?>
                                    <a href="<?= site_url('documentation/download/' . $doc['id']) ?>" 
                                       class="p-2 rounded-2 border border-primary-subtle bg-primary-subtle text-decoration-none text-dark hover-elevate d-flex align-items-center justify-content-between" data-no-ajax>
                                        <div class="d-flex align-items-center gap-2 min-vw-0">
                                            <span class="badge bg-primary text-white smaller">PDF</span>
                                            <span class="small fw-semibold text-primary text-truncate" style="font-size: 0.82rem;">
                                                <?= esc($doc['title']) ?>
                                            </span>
                                        </div>
                                        <span class="text-primary smaller flex-shrink-0 ms-2">&darr;</span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-5 rounded-3 border bg-white shadow-xs text-center my-3">
                <p class="text-muted mb-3">No articles currently published in this category.</p>
                <a href="<?= site_url('products') ?>" class="btn btn-sm btn-primary rounded-pill px-3 py-1">View Product Catalog</a>
            </div>
        <?php endif; ?>

    </div>
</div>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
