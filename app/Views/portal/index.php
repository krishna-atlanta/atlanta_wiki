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

        <!-- 1. HERO SECTION (Compact Enterprise Banner) -->
        <section class="wiki-hero-card rounded-3 p-3 p-lg-4 mb-4 position-relative overflow-hidden border">
            <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
                <div class="col-lg-7">
                    <div class="text-uppercase text-primary fw-bold mb-2" style="font-size: 0.72rem; letter-spacing: 0.08em;">
                        Atlanta Systems Wiki
                    </div>

                    <h1 class="wiki-hero-heading text-dark fw-bold mb-2" style="font-size: clamp(1.6rem, 2.8vw, 2.25rem); letter-spacing: -0.025em; line-height: 1.2;">
                        Technical Documentation<br>
                        for a Connected World
                    </h1>

                    <p class="wiki-hero-lead text-muted mb-3" style="font-size: 0.88rem; max-width: 540px; line-height: 1.5;">
                        Access product guides, installation manuals, configuration steps, API references and more — all in one place.
                    </p>

                    <!-- In-Hero Search Field -->
                    <form class="wiki-hero-search-box position-relative" id="heroSearchForm" action="<?= site_url('search') ?>" method="get" style="max-width: 480px;">
                        <span class="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" aria-hidden="true">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="search" id="heroSearchInput" name="q" class="form-control ps-5 pe-5 py-2 rounded-pill border bg-white shadow-xs" 
                               placeholder="Search documentation, products, or topics..." autocomplete="off" style="font-size: 0.88rem;">
                        <span class="position-absolute top-50 end-0 translate-middle-y me-2 d-none d-sm-inline">
                            <kbd class="badge bg-light text-muted border py-1 px-1 font-monospace" style="font-size: 0.65rem;">Ctrl K</kbd>
                        </span>
                    </form>
                </div>

                <div class="col-lg-5 text-center position-relative d-none d-lg-block">
                    <div class="wiki-hero-img-wrap position-relative d-inline-block">
                        <img src="<?= base_url('assets/images/atlanta-hero-truck.png') ?>" alt="Atlanta Connected Hardware & Fleet" class="img-fluid" style="max-height: 200px; object-fit: contain; filter: drop-shadow(0 10px 18px rgba(15, 23, 42, 0.12));">
                    </div>
                </div>
            </div>
            <div class="wiki-hero-bg-accent" aria-hidden="true"></div>
        </section>

        <!-- 2. PRODUCT CATEGORIES SECTION (4 COLUMNS PER ROW) -->
        <section class="wiki-section mb-4" id="categories" aria-labelledby="heading-categories">
            <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                <div>
                    <h2 id="heading-categories" class="h5 fw-bold text-dark mb-0">
                        Product Categories
                    </h2>
                    <p class="text-muted smaller mb-0" style="font-size: 0.8rem;">Browse documentation by product category</p>
                </div>
                <a href="<?= site_url('products') ?>" class="small text-primary fw-semibold text-decoration-none">View All Products &rarr;</a>
            </div>

            <div class="row g-3 row-cols-1 row-cols-md-2 row-cols-lg-4" id="categoriesRow">
                <?php foreach ($categories as $category): ?>
                    <?php
                        $catUrl = !empty($category['url']) ? $category['url'] : site_url('products/' . ($category['id'] ?? ''));
                        $catName = $category['name'] ?? ($category['title'] ?? 'Category');
                        $rawImg = trim((string)(!empty($category['image']) ? $category['image'] : (!empty($category['features_img']) ? $category['features_img'] : '')));
                        $catImg = '';
                        if ($rawImg !== '' && strtolower($rawImg) !== 'null') {
                            $cleanImg = ltrim($rawImg, '/\\');
                            if (is_file(FCPATH . $cleanImg)) {
                                $catImg = $cleanImg;
                            } elseif (is_file(FCPATH . 'assets/images/product_category/' . $cleanImg)) {
                                $catImg = 'assets/images/product_category/' . $cleanImg;
                            }
                        }
                        $hasImg = !empty($catImg) && is_file(FCPATH . $catImg);
                        $products = $category['products'] ?? [];
                        $previewProducts = array_slice($products, 0, 3);
                        $remainingProducts = array_slice($products, 3);
                    ?>
                    <div class="col">
                        <div class="wiki-cat-card wiki-category-card h-100 d-flex flex-column p-3 rounded-3 border bg-white shadow-xs" data-searchable="<?= esc($catName) ?>">
                            <!-- 1. Category Image (real category image or portal SVG fallback) -->
                            <div class="wiki-cat-media-box mb-3 text-center p-2 rounded-2 bg-light d-flex align-items-center justify-content-center" style="height: 90px;">
                                <?php if ($hasImg): ?>
                                    <img src="<?= base_url($catImg) ?>" alt="<?= esc($catName) ?>" class="wiki-cat-img" style="max-height: 75px; max-width: 90%; object-fit: contain;">
                                <?php else: ?>
                                    <div class="p-2 rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center">
                                        <svg width="26" height="26" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- 2. Category Name (NO short description, NO band badges) -->
                            <h3 class="h6 fw-bold text-dark mb-2">
                                <a href="<?= esc($catUrl, 'attr') ?>" class="text-dark text-decoration-none hover-primary">
                                    <?= esc($catName) ?>
                                </a>
                            </h3>

                            <!-- 3. 2-3 Product Previews (Expandable in-place) -->
                            <div class="category-previews-container mb-2 flex-grow-1">
                                <div class="category-preview-items d-flex flex-column gap-1">
                                    <?php foreach ($previewProducts as $prod): ?>
                                        <a href="<?= site_url('product/' . $prod['id']) ?>" class="category-product-chip text-decoration-none text-muted small d-flex align-items-center gap-2 py-1 px-2 rounded-1 hover-bg-light">
                                            <span class="rounded-circle bg-primary d-inline-block flex-shrink-0" style="width: 5px; height: 5px;"></span>
                                            <span class="fw-medium text-dark text-truncate" style="font-size: 0.8rem;"><?= esc($prod['pro_name']) ?></span>
                                        </a>
                                    <?php endforeach; ?>

                                    <?php if (!empty($remainingProducts)): ?>
                                        <div class="collapse category-products-collapse" id="cat-collapse-<?= (int)$category['id'] ?>">
                                            <div class="d-flex flex-column gap-1 pt-1">
                                                <?php foreach ($remainingProducts as $prod): ?>
                                                    <a href="<?= site_url('product/' . $prod['id']) ?>" class="category-product-chip text-decoration-none text-muted small d-flex align-items-center gap-2 py-1 px-2 rounded-1 hover-bg-light">
                                                        <span class="rounded-circle bg-primary d-inline-block flex-shrink-0" style="width: 5px; height: 5px;"></span>
                                                        <span class="fw-medium text-dark text-truncate" style="font-size: 0.8rem;"><?= esc($prod['pro_name']) ?></span>
                                                    </a>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- 4. View More / View Less Control (ABOVE Explore action!) -->
                            <div class="category-toggle-wrap mb-2">
                                <?php if (!empty($remainingProducts)): ?>
                                    <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 fw-semibold text-primary category-toggle-btn d-inline-flex align-items-center gap-1" 
                                            data-bs-toggle="collapse" 
                                            data-bs-target="#cat-collapse-<?= (int)$category['id'] ?>" 
                                            aria-expanded="false" 
                                            aria-controls="cat-collapse-<?= (int)$category['id'] ?>"
                                            style="font-size: 0.78rem;">
                                        <span class="toggle-text">View more &darr;</span>
                                    </button>
                                <?php else: ?>
                                    <div style="min-height: 1.25rem;"></div>
                                <?php endif; ?>
                            </div>

                            <!-- 5. Explore Link fixed at the bottom -->
                            <div class="pt-2 border-top mt-auto">
                                <a href="<?= esc($catUrl, 'attr') ?>" class="text-primary text-decoration-none small fw-semibold hover-primary d-inline-flex align-items-center justify-content-between w-100" style="font-size: 0.8rem;" title="Explore <?= esc($catName) ?>">
                                    <span>Explore Documentation</span>
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- 3. DASHBOARD BOTTOM ROW: Quick Links | Recent Documentation | Popular Products -->
        <div class="row g-3 align-items-stretch">
            
            <!-- COLUMN A: QUICK LINKS & GUIDES (Real Wiki Categories) -->
            <div class="col-12 col-lg-5 col-xl-5">
                <div class="p-3 rounded-3 border bg-white shadow-xs h-100 d-flex flex-column">
                    <div class="mb-3">
                        <h2 class="h6 fw-bold text-dark mb-0">Quick Links &amp; Guides</h2>
                        <p class="text-muted smaller mb-0" style="font-size: 0.78rem;">Real documentation categories and global resources</p>
                    </div>

                    <div class="row g-2 flex-grow-1">
                        <?php if (!empty($quickLinks)): ?>
                            <?php foreach ($quickLinks as $ql): ?>
                                <?php
                                    $iconSvg = match((int)$ql['id']) {
                                        1 => '<svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>',
                                        2 => '<svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>',
                                        9 => '<svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
                                        default => '<svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
                                    };
                                ?>
                                <div class="col-12 col-sm-6">
                                    <a href="<?= esc($ql['url'], 'attr') ?>" class="text-decoration-none text-dark d-block h-100">
                                        <div class="p-2 p-md-3 rounded-2 border bg-light-subtle h-100 hover-elevate d-flex flex-column">
                                            <div class="p-1 rounded bg-white text-primary border d-inline-flex align-self-start mb-2 shadow-2xs">
                                                <?= $iconSvg ?>
                                            </div>
                                            <div class="fw-bold small text-dark d-flex align-items-center justify-content-between">
                                                <span><?= esc($ql['name']) ?></span>
                                                <span class="text-muted smaller">&rarr;</span>
                                            </div>
                                            <p class="text-muted smaller mb-0 mt-1" style="font-size: 0.74rem; line-height: 1.35;"><?= esc($ql['description']) ?></p>
                                        </div>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- COLUMN B: RECENT DOCUMENTATION -->
            <div class="col-12 col-md-6 col-lg-4 col-xl-4">
                <div class="p-3 rounded-3 border bg-white shadow-xs h-100 d-flex flex-column">
                    <div class="mb-3">
                        <h2 class="h6 fw-bold text-dark mb-0">Recent Documentation</h2>
                        <p class="text-muted smaller mb-0" style="font-size: 0.78rem;">Recently updated guides and manuals</p>
                    </div>

                    <?php if (!empty($recentArticles)): ?>
                        <div class="d-flex flex-column gap-2 flex-grow-1">
                            <?php foreach ($recentArticles as $art): ?>
                                <a href="<?= site_url('product/' . $art['pid'] . '/documentation/' . $art['wiki_category'] . '/' . ($art['slug'] ?: $art['id'])) ?>" class="text-decoration-none text-dark p-2 rounded-2 border bg-light-subtle hover-elevate d-flex align-items-start gap-2">
                                    <div class="p-1 rounded bg-white text-muted border d-inline-flex flex-shrink-0 mt-1 shadow-2xs">
                                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </div>
                                    <div class="lh-sm min-vw-0 flex-grow-1">
                                        <div class="fw-bold small text-dark text-truncate" style="font-size: 0.82rem;"><?= esc($art['title']) ?></div>
                                        <div class="text-muted smaller mt-1 d-flex align-items-center gap-1" style="font-size: 0.72rem;">
                                            <span><?= esc($art['pro_name']) ?></span>
                                            <span>&bull;</span>
                                            <span class="text-truncate"><?= esc($art['category_name']) ?></span>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted smaller my-auto text-center py-4">No recent updates found.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- COLUMN C: POPULAR HARDWARE & DEVICES -->
            <div class="col-12 col-md-6 col-lg-3 col-xl-3">
                <div class="p-3 rounded-3 border bg-white shadow-xs h-100 d-flex flex-column">
                    <div class="mb-3 d-flex align-items-center justify-content-between">
                        <div>
                            <h2 class="h6 fw-bold text-dark mb-0 d-flex align-items-center gap-1">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                                <span>Popular Hardware</span>
                            </h2>
                        </div>
                        <a href="<?= site_url('products') ?>" class="smaller text-primary text-decoration-none fw-semibold" style="font-size: 0.72rem;">All &rarr;</a>
                    </div>

                    <?php if (!empty($popularProducts)): ?>
                        <div class="d-flex flex-column gap-2 mb-3">
                            <?php foreach ($popularProducts as $prod): ?>
                                <?php 
                                    $imgName = !empty($prod['image']) && strtolower(trim((string)$prod['image'])) !== 'null' ? trim($prod['image']) : (trim($prod['pro_name']) . '.webp');
                                    $hasImg = is_file(FCPATH . 'assets/images/products/' . $imgName);
                                ?>
                                <a href="<?= site_url('product/' . $prod['id']) ?>" class="text-decoration-none text-dark p-2 rounded-2 border bg-light-subtle hover-elevate d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2 min-vw-0">
                                        <div class="p-1 rounded bg-white border d-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;">
                                            <?php if ($hasImg): ?>
                                                <img src="<?= base_url('assets/images/products/' . esc($imgName, 'attr')) ?>" alt="<?= esc($prod['pro_name']) ?>" style="max-height: 24px; max-width: 24px; object-fit: contain;">
                                            <?php else: ?>
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-muted"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                            <?php endif; ?>
                                        </div>
                                        <div class="lh-sm min-vw-0">
                                            <div class="fw-bold small text-dark text-truncate" style="font-size: 0.8rem;"><?= esc($prod['pro_name']) ?></div>
                                            <div class="text-muted smaller text-truncate" style="font-size: 0.7rem;"><?= esc($prod['category_name']) ?></div>
                                        </div>
                                    </div>
                                    <span class="text-muted smaller ms-1">&rarr;</span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Help Box at Bottom of Popular Products -->
                    <div class="p-2 rounded-2 border bg-light-subtle mt-auto">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="text-primary">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                            </span>
                            <span class="fw-bold small text-dark" style="font-size: 0.76rem;">Still need help?</span>
                        </div>
                        <p class="text-muted smaller mb-2" style="font-size: 0.72rem; line-height: 1.35;">
                            Our support team is here to help you succeed.
                        </p>
                        <a href="mailto:support@atlantasys.com" class="btn btn-xs btn-outline-primary w-100 py-1 font-weight-semibold d-flex align-items-center justify-content-center gap-1" style="font-size: 0.74rem;">
                            <span>Contact Support</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
