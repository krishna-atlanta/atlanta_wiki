<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle, 'attr') ?>">

    <!-- ======================================================== -->
    <!-- FIXED VIEWPORT SIDEBAR TOGGLES (PERSISTENT ON SCROLL)    -->
    <!-- ======================================================== -->
    <!-- Left Sidebar Fixed Toggle Icon -->
    <button type="button" 
            class="doc-fixed-toggle doc-fixed-toggle-left doc-sidebar-toggle-btn doc-sidebar-collapse-trigger" 
            id="docLeftSidebarToggle" 
            data-sidebar-toggle="left" 
            title="Hide sidebar" 
            aria-label="Hide sidebar" 
            aria-expanded="true">
        <span class="doc-toggle-icon doc-icon-left-collapse">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
        </span>
        <span class="doc-toggle-icon doc-icon-left-expand d-none">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
        </span>
    </button>

    <!-- Right Sidebar Fixed Toggle Icon -->
    <button type="button" 
            class="doc-fixed-toggle doc-fixed-toggle-right doc-sidebar-toggle-btn" 
            id="docRightSidebarToggle" 
            data-sidebar-toggle="right" 
            title="Hide table of contents" 
            aria-label="Hide table of contents" 
            aria-expanded="true">
        <span class="doc-toggle-icon doc-icon-right-collapse">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
        </span>
        <span class="doc-toggle-icon doc-icon-right-expand d-none">
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/></svg>
        </span>
    </button>

<div class="wiki-dashboard-layout d-flex">
    <!-- ======================================================== -->
    <!-- LEFT SIDEBAR: SHARED ATLANTA WIKI SIDEBAR                 -->
    <!-- ======================================================== -->
    <aside class="wiki-sidebar-col doc-sidebar offcanvas-lg offcanvas-start bg-white border-end flex-shrink-0" id="wikiSidebar" tabindex="-1" style="width: 250px;">
        <?= $this->include('layouts/partials/sidebar') ?>
    </aside>

    <!-- ======================================================== -->
    <!-- MAIN CONTENT AREA                                        -->
    <!-- ======================================================== -->
    <div class="wiki-main-col flex-grow-1 min-vw-0 p-3 p-lg-4 p-xl-5">

        <!-- READER TOOLBAR (BREADCRUMB) -->
        <div class="doc-reader-toolbar d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom" id="docReaderToolbar">
            <div class="d-flex align-items-center gap-2 flex-wrap min-w-0">
                <!-- TOP BREADCRUMB -->
                <nav aria-label="Breadcrumb" class="min-w-0">
                    <ul class="breadcrumb-trail list-unstyled d-flex align-items-center gap-2 mb-0 small text-muted flex-wrap">
                        <li class="breadcrumb-item-home"><a href="<?= base_url() ?>" class="text-decoration-none text-muted hover-primary">Home</a></li>
                        <li class="breadcrumb-separator breadcrumb-sep-early">/</li>
                        <li class="breadcrumb-item-products"><a href="<?= site_url('products') ?>" class="text-decoration-none text-muted hover-primary">Products</a></li>
                        <li class="breadcrumb-separator breadcrumb-sep-early">/</li>
                        <?php if (!empty($product['category_name']) && !empty($product['category_id'])): ?>
                            <li><a href="<?= site_url('products/' . $product['category_id']) ?>" class="text-decoration-none text-muted hover-primary"><?= esc($product['category_name']) ?></a></li>
                            <li class="breadcrumb-separator">/</li>
                        <?php endif; ?>
                        <li class="breadcrumb-separator">/</li>
                        <li><a href="<?= site_url('product/' . $product['id']) ?>" class="text-decoration-none text-muted hover-primary"><?= esc($product['pro_name']) ?></a></li>
                        <li class="breadcrumb-separator">/</li>
                        <li><a href="<?= site_url('product/' . $product['id'] . '/documentation/' . $category['id']) ?>" class="text-decoration-none text-muted hover-primary"><?= esc($category['name']) ?></a></li>
                        <?php if ($activeArticle && !empty($activeArticle['subcategory_name'])): ?>
                            <li class="breadcrumb-separator">/</li>
                            <li class="text-muted"><?= esc($activeArticle['subcategory_name']) ?></li>
                        <?php endif; ?>
                        <?php if ($activeArticle): ?>
                            <li class="breadcrumb-separator">/</li>
                            <li class="text-primary fw-bold text-truncate" aria-current="page" style="max-width: 320px;"><?= esc($activeArticle['title']) ?></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </div>

        <!-- READER LAYOUT (MAIN ARTICLE + RIGHT TOC) -->
        <div class="doc-platform-layout row g-4 g-xl-5">

            <!-- CENTER COLUMN: ARTICLE READER -->
            <div class="col-12 col-xl-9" id="articleMainCol">

                <!-- Mobile Collapsible "On this page" TOC -->
                <details class="doc-mobile-toc border rounded-3 p-3 bg-white shadow-xs mb-3 d-xl-none" id="docMobileTocContainer" style="display: none;">
                    <summary class="fw-semibold small text-dark cursor-pointer d-flex align-items-center justify-content-between">
                        <span class="d-flex align-items-center gap-2">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                            <span>On This Page</span>
                        </span>
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-muted"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </summary>
                    <nav class="pt-2">
                        <ul class="list-unstyled mb-0 small" id="docMobileTocList"></ul>
                    </nav>
                </details>

                <main class="doc-main-content doc-reader-main bg-white rounded-3 border p-4 p-md-5 shadow-xs">
                    <?php if ($activeArticle): ?>
                        <article class="doc-article-content">
                            <!-- Article Header -->
                            <header class="doc-article-header mb-4 pb-3 border-bottom">
                                <!-- Guide Context & Badges -->
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <a href="<?= site_url('product/' . $product['id']) ?>" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none font-monospace small">
                                            <?= esc($product['pro_name']) ?>
                                        </a>
                                        <span class="badge bg-light text-muted border small">
                                            <?= esc($category['name']) ?>
                                        </span>
                                        <?php if (!empty($activeArticle['subcategory_name'])): ?>
                                            <span class="badge bg-light text-dark border small">
                                                <?= esc($activeArticle['subcategory_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Guide Article Switcher (if multiple articles exist) -->
                                    <?php if (!empty($articles) && count($articles) > 1): ?>
                                        <div class="dropdown">
                                            <button class="btn btn-xs btn-outline-secondary dropdown-toggle py-1 px-2 rounded-2 small d-inline-flex align-items-center gap-1" 
                                                    type="button" 
                                                    id="guideSwitcherBtn" 
                                                    data-bs-toggle="dropdown" 
                                                    aria-expanded="false" 
                                                    style="font-size: 0.78rem;">
                                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                                <span>Articles in this guide (<?= count($articles) ?>)</span>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-2" aria-labelledby="guideSwitcherBtn" style="max-height: 320px; overflow-y: auto; min-width: 260px;">
                                                <li class="dropdown-header text-uppercase smaller px-2 py-1 text-muted fw-bold" style="font-size: 0.68rem;">Jump to Article</li>
                                                <?php foreach ($articles as $artOption): ?>
                                                    <?php $isCurrent = ((int)$artOption['id'] === (int)$activeArticle['id']); ?>
                                                    <li>
                                                        <a class="dropdown-item rounded-1 py-1 px-2 small d-flex align-items-center justify-content-between <?= $isCurrent ? 'active fw-bold' : '' ?>" 
                                                           href="<?= site_url('product/' . $product['id'] . '/documentation/' . $category['id'] . '/' . ($artOption['slug'] ?: $artOption['id'])) ?>"
                                                           style="font-size: 0.8rem;">
                                                            <span class="text-truncate me-2"><?= esc($artOption['title']) ?></span>
                                                            <?php if ($isCurrent): ?>
                                                                <span class="badge bg-white text-primary smaller">Current</span>
                                                            <?php endif; ?>
                                                        </a>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Article Title -->
                                <h1 class="h2 fw-bold text-dark mb-2" style="letter-spacing: -0.02em; line-height: 1.25;">
                                    <?= esc($activeArticle['title']) ?>
                                </h1>

                                <!-- Meta description / Short Intro -->
                                <?php if (!empty($activeArticle['short_description'])): ?>
                                    <p class="text-muted lead fs-6 mb-0 mt-2" style="line-height: 1.6;">
                                        <?= esc($activeArticle['short_description']) ?>
                                    </p>
                                <?php endif; ?>
                            </header>

                            <!-- Article Content Body -->
                            <div class="doc-article-body wiki-article-body" id="articleBodyContainer">
                                <?= $activeArticle['discription'] ?>
                            </div>

                            <!-- Previous / Next Article Navigation -->
                            <?php if ($prevArticle || $nextArticle): ?>
                                <nav aria-label="Article navigation" class="doc-article-pagination mt-5 pt-4 border-top">
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <?php if ($prevArticle): ?>
                                                <a href="<?= site_url('product/' . $product['id'] . '/documentation/' . $category['id'] . '/' . ($prevArticle['slug'] ?: $prevArticle['id'])) ?>" 
                                                   class="doc-pagination-card text-decoration-none d-block p-3 rounded-3 border bg-white shadow-xs hover-elevate transition-all h-100">
                                                    <div class="smaller text-muted text-uppercase mb-1 d-flex align-items-center gap-1" style="font-size: 0.7rem; font-weight: 600; letter-spacing: 0.05em;">
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                                                        <span>Previous Article</span>
                                                    </div>
                                                    <div class="small fw-bold text-dark text-truncate"><?= esc($prevArticle['title']) ?></div>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-sm-6 text-sm-end">
                                            <?php if ($nextArticle): ?>
                                                <a href="<?= site_url('product/' . $product['id'] . '/documentation/' . $category['id'] . '/' . ($nextArticle['slug'] ?: $nextArticle['id'])) ?>" 
                                                   class="doc-pagination-card text-decoration-none d-block p-3 rounded-3 border bg-white shadow-xs hover-elevate transition-all h-100">
                                                    <div class="smaller text-muted text-uppercase mb-1 d-flex align-items-center justify-content-sm-end gap-1" style="font-size: 0.7rem; font-weight: 600; letter-spacing: 0.05em;">
                                                        <span>Next Article</span>
                                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                                    </div>
                                                    <div class="small fw-bold text-dark text-truncate"><?= esc($nextArticle['title']) ?></div>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </nav>
                            <?php endif; ?>

                            <!-- Related Articles -->
                            <?php if (!empty($relatedArticles)): ?>
                                <section class="doc-related-section mt-5 pt-4 border-top" aria-labelledby="heading-related-articles">
                                    <h2 class="h5 fw-bold text-dark mb-3 d-flex align-items-center gap-2" id="heading-related-articles">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                                        <span>Related Articles</span>
                                    </h2>
                                    <div class="row g-3">
                                        <?php foreach ($relatedArticles as $rel): ?>
                                            <div class="col-sm-6">
                                                <a href="<?= site_url('product/' . $product['id'] . '/documentation/' . $rel['wiki_category'] . '/' . ($rel['slug'] ?: $rel['id'])) ?>" 
                                                   class="doc-related-card text-decoration-none d-block p-3 rounded-3 border bg-white shadow-xs hover-elevate transition-all h-100">
                                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                                        <span class="badge bg-light text-muted border smaller" style="font-size: 0.68rem;">
                                                            <?= esc($rel['subcategory_name'] ?: $rel['category_name']) ?>
                                                        </span>
                                                        <span class="text-primary smaller fw-semibold d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                                            <span>Read</span>
                                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                                        </span>
                                                    </div>
                                                    <h3 class="small fw-bold text-dark text-truncate mb-1" style="font-size: 0.85rem;">
                                                        <?= esc($rel['title']) ?>
                                                    </h3>
                                                    <?php if (!empty($rel['short_description'])): ?>
                                                        <p class="text-muted smaller mb-0 text-truncate" style="font-size: 0.75rem;">
                                                            <?= esc($rel['short_description']) ?>
                                                        </p>
                                                    <?php endif; ?>
                                                </a>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </section>
                            <?php endif; ?>

                        </article>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <h2 class="h5 fw-bold text-dark mb-2">Documentation Under Preparation</h2>
                            <p class="text-muted small mb-3">No articles are currently available in this category.</p>
                            <a href="<?= site_url('product/' . $product['id']) ?>" class="btn btn-sm btn-outline-primary">Return to <?= esc($product['pro_name']) ?> Hub</a>
                        </div>
                    <?php endif; ?>
                </main>
            </div>

            <!-- RIGHT COLUMN: ON THIS PAGE TOC & DOWNLOADS -->
            <div class="col-xl-3 d-none d-xl-block" id="articleTocCol">
                <!-- Mobile Drawer Header (< xl) -->
                <div class="doc-right-offcanvas-header d-flex d-xl-none align-items-center justify-content-between p-3 border-bottom bg-white sticky-top" id="docRightOffcanvasHeader">
                    <span class="fw-bold small text-dark d-flex align-items-center gap-2">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                        <span>On This Page</span>
                    </span>
                    <button type="button" class="btn-close text-reset" id="docRightSidebarCloseBtn" aria-label="Close"></button>
                </div>

                <aside class="doc-toc-sidebar doc-right-sidebar position-sticky" id="articleTocSidebar">
                    
                    <!-- ON THIS PAGE TOC CARD -->
                    <div class="doc-toc-card p-3 bg-white rounded-3 border shadow-xs mb-3" id="docPageTocContainer">
                        <div class="smaller fw-bold text-uppercase text-muted mb-2 tracking-wider d-flex align-items-center justify-content-between" style="font-size: 0.7rem; letter-spacing: 0.08em;">
                            <span class="d-flex align-items-center gap-1.5">
                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                <span>On This Page</span>
                            </span>
                            <span class="badge bg-light text-muted border font-monospace" id="docTocCount" style="font-size: 0.65rem;">0</span>
                        </div>
                        <nav id="docPageTocNav">
                            <ul class="doc-toc-list list-unstyled mb-0" id="docPageTocList">
                                <li class="text-muted smaller">Loading headings...</li>
                            </ul>
                        </nav>
                    </div>

                    <!-- DOWNLOADS FOR THIS PRODUCT (IF AVAILABLE) -->
                    <?php if (!empty($downloads)): ?>
                        <div class="doc-downloads-card p-3 bg-white rounded-3 border shadow-xs">
                            <div class="smaller fw-bold text-uppercase text-muted mb-2 tracking-wider d-flex align-items-center justify-content-between" style="font-size: 0.7rem; letter-spacing: 0.08em;">
                                <span>Downloads</span>
                                <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.65rem;"><?= count($downloads) ?></span>
                            </div>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach (array_slice($downloads, 0, 3) as $dl): ?>
                                    <?php 
                                        $dlId = (int) ($dl['id'] ?? 0);
                                        $dlUrl = $dlId > 0 ? site_url('documentation/download/' . $dlId) : ($dl['url'] ?? site_url("product/{$product['id']}/download/manual"));
                                    ?>
                                    <a href="<?= $dlUrl ?>" class="p-2 bg-light rounded-2 border text-decoration-none text-dark d-flex align-items-center justify-content-between hover-elevate small" download>
                                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                                            <span class="badge bg-primary text-white font-monospace" style="font-size: 0.65rem;">PDF</span>
                                            <span class="text-truncate" style="font-size: 0.78rem;"><?= esc($dl['title']) ?></span>
                                        </div>
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-muted flex-shrink-0"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                </aside>
            </div>

        </div>

    </div>
</div>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
