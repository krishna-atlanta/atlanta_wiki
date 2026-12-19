<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle, 'attr') ?>">

<div class="wiki-dashboard-layout d-flex">
    <!-- ======================================================== -->
    <!-- LEFT SIDEBAR                                             -->
    <!-- ======================================================== -->
    <aside class="wiki-sidebar-col offcanvas-lg offcanvas-start bg-white border-end flex-shrink-0" id="wikiSidebar" tabindex="-1" style="width: 250px;">
        <?= $this->include('layouts/partials/sidebar') ?>
    </aside>

    <!-- ======================================================== -->
    <!-- MAIN CONTENT                                             -->
    <!-- ======================================================== -->
    <div class="wiki-main-col flex-grow-1 min-vw-0 p-3 p-lg-4">

        <!-- Breadcrumb & Back Action -->
        <nav aria-label="Breadcrumb" class="mb-2">
            <ul class="breadcrumb-trail list-unstyled d-flex align-items-center gap-2 mb-0 small text-muted flex-wrap">
                <li><a href="<?= base_url() ?>" class="text-decoration-none text-muted hover-primary">Home</a></li>
                <li class="breadcrumb-separator">/</li>
                <li><a href="<?= site_url('products') ?>" class="text-decoration-none text-muted hover-primary">Categories</a></li>
                <li class="breadcrumb-separator">/</li>
                <li class="text-primary fw-bold" aria-current="page"><?= esc($category['name']) ?></li>
            </ul>
        </nav>

        <div class="mb-3">
            <a class="portal-back-btn text-decoration-none small text-muted hover-primary d-inline-flex align-items-center gap-1" href="<?= site_url('products') ?>">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span>Back to All Categories</span>
            </a>
        </div>

        <!-- Category Banner -->
        <div class="category-hero-banner rounded-3 p-3 p-md-4 mb-4 border bg-white shadow-xs">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                <span class="category-chip badge bg-primary-subtle text-primary border border-primary-subtle"><?= count($products) ?> Available Devices</span>
            </div>
            <h1 id="category-title" class="h4 fw-bold text-dark mb-1"><?= esc($category['name']) ?></h1>
            <p class="text-muted small mb-0"><?= esc($category['short_description']) ?></p>
        </div>

        <!-- Product Grid -->
        <div class="row g-3 g-lg-4">
            <?php foreach ($products as $product): ?>
                <div class="col-sm-6 col-lg-4 col-xl-3 col-6">
                    <a class="catalogue-product-card" href="<?= site_url('product/' . $product['id']) ?>">
                        <div class="catalogue-product-icon" aria-hidden="true">
                            <?php if (!empty($product['thumbnail'])): ?>
                                <img src="<?= base_url($product['thumbnail']) ?>" alt="<?= esc($product['pro_name']) ?>" style="max-height: 52px; max-width: 52px; object-fit: contain;">
                            <?php else: ?>
                                <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                            <?php endif; ?>
                        </div>
                        <h4><?= esc($product['pro_name']) ?></h4>
                        <!-- <div class="product-subtitle"><?= esc($product['title']) ?></div> -->
                        
                        <div class="catalogue-card-footer">
                            <?php if ($product['type'] || $product['pro_tech']): ?>
                                <span class="tech-pill"><?= esc($product['type'] ?: $product['pro_tech']) ?></span>
                            <?php else: ?>
                                <span class="tech-pill">Telematics</span>
                            <?php endif; ?>
                            
                            <span class="doc-arrow">
                                Docs
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($products === []): ?>
            <div class="no-results-card mt-4 p-5 text-center bg-white rounded-3 border shadow-xs">
                <div class="no-results-icon mb-2">
                    <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                </div>
                <h3 class="h6 fw-bold text-dark mb-1">No active hardware found</h3>
                <p class="text-muted small mb-0">No active products are currently published under this category. Please check back later or contact technical support.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
