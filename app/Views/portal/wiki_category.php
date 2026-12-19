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
        
        <!-- Breadcrumbs -->
        <nav aria-label="Breadcrumb" class="mb-3">
            <ul class="breadcrumb-trail list-unstyled d-flex align-items-center gap-2 mb-0 small text-muted flex-wrap">
                <li><a href="<?= base_url() ?>" class="text-decoration-none text-muted hover-primary">Home</a></li>
                <li class="breadcrumb-separator">/</li>
                <li><a href="<?= site_url('documentation') ?>" class="text-decoration-none text-muted hover-primary">Documentation</a></li>
                <li class="breadcrumb-separator">/</li>
                <li class="text-primary fw-bold" aria-current="page"><?= esc($category['name']) ?></li>
            </ul>
        </nav>

        <!-- Category Header Banner -->
        <div class="wiki-cat-header-card rounded-3 p-3 p-md-4 mb-4 border bg-white shadow-xs">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="max-w-700">
                    <div class="text-uppercase text-primary fw-bold mb-1" style="font-size: 0.72rem; letter-spacing: 0.08em;">
                        Resource Category
                    </div>
                    <h1 class="h4 fw-bold text-dark mb-1">
                        <?= esc($category['name']) ?> Documentation
                    </h1>
                    <p class="text-muted small mb-0" style="line-height: 1.45;">
                        <?= esc($category['description']) ?>
                    </p>
                </div>

                <!-- Category Switcher Tabs -->
                <?php if (!empty($allCategories)): ?>
                    <div class="d-flex align-items-center gap-1 p-1 bg-light rounded-pill border">
                        <?php foreach ($allCategories as $c): ?>
                            <a href="<?= site_url('documentation/category/' . $c['id']) ?>" 
                               class="btn btn-xs rounded-pill px-3 py-1 text-decoration-none <?= (int)$c['id'] === (int)$category['id'] ? 'btn-primary shadow-xs' : 'text-muted hover-dark' ?>" 
                               style="font-size: 0.75rem;">
                                <?= esc($c['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filter & Search Toolbar (No page reload) -->
        <div class="wiki-toolbar d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 p-2 p-md-3 bg-white rounded-3 border shadow-xs">
            <!-- Search products -->
            <div class="position-relative flex-grow-1" style="max-width: 320px;">
                <span class="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" aria-hidden="true">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="search" id="catProductSearch" class="form-control form-control-sm ps-5 pe-3 py-2 rounded-pill bg-light border-0" 
                       placeholder="Search products..." autocomplete="off" style="font-size: 0.82rem;">
            </div>

            <!-- Region Filter (All / India / International based on products.globally) -->
            <div class="d-flex align-items-center gap-1 p-1 bg-light rounded-pill border" id="catRegionFilter">
                <button type="button" class="btn btn-xs rounded-pill px-3 py-1 btn-primary shadow-xs cat-region-btn" data-region="all" style="font-size: 0.75rem;">All</button>
                <button type="button" class="btn btn-xs rounded-pill px-3 py-1 text-muted hover-dark cat-region-btn" data-region="india" style="font-size: 0.75rem;">India</button>
                <button type="button" class="btn btn-xs rounded-pill px-3 py-1 text-muted hover-dark cat-region-btn" data-region="international" style="font-size: 0.75rem;">International</button>
            </div>

            <!-- Sort Controls -->
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted smaller d-none d-sm-inline" style="font-size: 0.78rem;">Sort:</span>
                <select id="catProductSort" class="form-select form-select-sm rounded-pill border bg-light py-1 ps-3 pe-4" style="font-size: 0.78rem; width: auto;">
                    <option value="az">A &ndash; Z</option>
                    <option value="za">Z &ndash; A</option>
                </select>
                <span id="productCounter" class="badge bg-light text-muted border px-2 py-1" style="font-size: 0.72rem;">
                    <?= count($products) ?> products
                </span>
            </div>
        </div>

        <!-- Product Grid (3 cols desktop, 2 cols tablet, 1 col mobile) -->
        <div class="row g-3 row-cols-1 row-cols-md-2 row-cols-lg-3" id="catProductsGrid">
            <?php if (empty($products)): ?>
                <div class="col-12 w-100">
                    <div class="p-5 text-center bg-white rounded-3 border shadow-xs">
                        <div class="p-3 rounded-circle bg-light d-inline-flex text-muted mb-2">
                            <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <h2 class="h6 fw-bold text-dark mb-1">No Documentation Mapped</h2>
                        <p class="text-muted small mb-0">No active products currently have content in <?= esc($category['name']) ?>.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($products as $prod): ?>
                    <div class="col product-grid-item" data-name="<?= esc(strtolower($prod['pro_name']), 'attr') ?>" data-title="<?= esc(strtolower($prod['title']), 'attr') ?>" data-globally="<?= (int)$prod['globally'] ?>">
                        <div class="wiki-product-doc-card h-100 d-flex flex-column p-3 rounded-3 border bg-white shadow-xs">
                            
                            <!-- Header: Image Left, Name & Category Right -->
                            <div class="d-flex align-items-start gap-3 mb-2">
                                <div class="wiki-cat-media-box flex-shrink-0 text-center p-1 rounded-2 bg-light d-flex align-items-center justify-content-center border" style="width: 76px; height: 76px;">
                                    <?php if (!empty($prod['thumbnail'])): ?>
                                        <img src="<?= base_url($prod['thumbnail']) ?>" alt="<?= esc($prod['pro_name']) ?>" style="max-height: 64px; max-width: 64px; object-fit: contain;">
                                    <?php else: ?>
                                        <div class="p-2 rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center">
                                            <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1 min-vw-0">
                                    <h2 class="h6 fw-bold text-dark mb-1 text-truncate">
                                        <a href="<?= site_url('product/' . $prod['id']) ?>" class="text-dark text-decoration-none hover-primary">
                                            <?= esc($prod['pro_name']) ?>
                                        </a>
                                    </h2>
                                    <?php if (!empty($prod['category_name'])): ?>
                                        <div class="mb-1">
                                            <span class="badge bg-light text-muted border py-0 px-2" style="font-size: 0.68rem;">
                                                <?= esc($prod['category_name']) ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($prod['title']) && $prod['title'] !== $prod['pro_name']): ?>
                                        <div class="text-muted smaller text-truncate" style="font-size: 0.75rem;">
                                            <?= esc($prod['title']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Subcategories mapped to this Category & Product -->
                            <div class="subcategories-list flex-grow-1 mb-3 pt-2 border-top">
                                <div class="text-uppercase text-muted fw-bold mb-2" style="font-size: 0.65rem; letter-spacing: 0.06em;">
                                    Available Topics
                                </div>
                                <?php if (!empty($prod['subcategories'])): ?>
                                    <ul class="list-unstyled d-flex flex-column gap-1 mb-0">
                                        <?php foreach ($prod['subcategories'] as $sub): ?>
                                            <li>
                                                <a href="<?= esc($sub['url'], 'attr') ?>" 
                                                   class="text-decoration-none text-muted small d-flex align-items-center justify-content-between p-1 rounded hover-bg-light" 
                                                   style="font-size: 0.78rem;">
                                                    <span class="d-flex align-items-center gap-2 text-truncate">
                                                        <span class="rounded-circle bg-primary d-inline-block flex-shrink-0" style="width: 5px; height: 5px;"></span>
                                                        <span class="text-truncate text-dark fw-medium"><?= esc($sub['subcategory']) ?></span>
                                                    </span>
                                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-muted flex-shrink-0"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-muted smaller mb-0 fst-italic" style="font-size: 0.75rem;">Documentation pending setup.</p>
                                <?php endif; ?>
                            </div>

                            <!-- Explore Documentation Button (Matches Homepage Category Cards) -->
                            <div class="pt-2 border-top mt-auto">
                                <a href="<?= esc($prod['doc_url'], 'attr') ?>" class="text-primary text-decoration-none small fw-semibold hover-primary d-inline-flex align-items-center justify-content-between w-100" style="font-size: 0.8rem;" title="Explore <?= esc($prod['pro_name']) ?>">
                                    <span>Explore Documentation</span>
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </div>

                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div id="noProductsFound" class="p-5 text-center bg-white rounded-3 border shadow-xs d-none my-3">
            <p class="text-muted small mb-0">No products matching your search term.</p>
        </div>

    </div>
</div>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
