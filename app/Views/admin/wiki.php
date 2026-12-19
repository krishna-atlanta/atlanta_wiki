<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="wiki-management-wrapper">
    <style>
        .wiki-table {
            table-layout: fixed;
            width: 100%;
            min-width: 980px;
        }
        .wiki-table th,
        .wiki-table td {
            padding: 0.65rem 0.55rem !important;
        }
        .wiki-table th {
            white-space: normal !important;
            vertical-align: middle;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748B;
            background: #F8FAFC;
            border-bottom: 1px solid var(--admin-border-color);
        }
        .wiki-table td {
            font-size: 0.84rem;
            color: #334155;
            vertical-align: middle;
            border-bottom: 1px solid #F1F5F9;
        }
        .wiki-table .btn-sm {
            font-size: 0.75rem;
        }
        /* WYSIWYG Editor styling inside modal */
        .wiki-editor-box {
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            overflow: hidden;
            background: #ffffff;
        }
        .wiki-editor-toolbar {
            background: #F8FAFC;
            border-bottom: 1px solid #E2E8F0;
            padding: 0.5rem 0.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.35rem;
        }
        .wiki-article-body {
            font-family: inherit;
            color: #1E293B;
            line-height: 1.6;
            min-height: 380px;
            max-height: 520px;
            overflow-y: auto;
            outline: none;
            padding: 1.25rem;
        }
        .wiki-article-body p { margin-bottom: 0.85rem; }
        .wiki-article-body h2 { font-size: 1.35rem; font-weight: 700; margin-top: 1.25rem; margin-bottom: 0.75rem; color: #0F172A; }
        .wiki-article-body h3 { font-size: 1.15rem; font-weight: 600; margin-top: 1rem; margin-bottom: 0.5rem; color: #1E293B; }
        .wiki-article-body table { width: 100%; border-collapse: collapse; margin: 1rem 0; font-size: 0.88rem; }
        .wiki-article-body table th, .wiki-article-body table td { border: 1px solid #E2E8F0; padding: 0.5rem 0.75rem; }
        .wiki-article-body table th { background: #F1F5F9; font-weight: 600; }
        .wiki-article-body pre { background: #0F172A; color: #F8FAFC; padding: 0.85rem; border-radius: 6px; font-size: 0.82rem; overflow-x: auto; }
        .wiki-article-body img { max-width: 100%; height: auto; border-radius: 6px; margin: 0.75rem 0; }
        .wiki-article-body .wiki-callout { padding: 0.85rem 1rem; border-radius: 6px; margin: 1rem 0; font-size: 0.88rem; border-left: 4px solid #1E60FF; background: #EFF6FF; }
        .wiki-article-body .wiki-callout.warning { border-left-color: #F59E0B; background: #FFFBEB; }
        .view-pill-btn {
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.35rem 0.85rem;
            border-radius: 6px;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.15s ease;
        }
        .view-pill-btn.active {
            background-color: #1E60FF;
            color: #ffffff;
        }
        .view-pill-btn:not(.active) {
            background-color: #F1F5F9;
            color: #475569;
        }
        .view-pill-btn:not(.active):hover {
            background-color: #E2E8F0;
            color: #0F172A;
        }
    </style>

    <!-- ======================================================== -->
    <!-- BREADCRUMB & HEADER                                      -->
    <!-- ======================================================== -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small text-muted">
                    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>" class="text-decoration-none text-muted">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= site_url('admin/documentation') ?>" class="text-decoration-none text-muted">Documentation Management</a></li>
                    <li class="breadcrumb-item active text-primary fw-semibold" aria-current="page">Wiki Content</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                <span>Wiki Content Management</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill font-monospace" style="font-size: 0.75rem;">
                    <?= number_format($wikiStats['total'] ?? count($contents)) ?> Articles
                </span>
            </h1>
            <p class="text-muted small mb-0">Hardware technical articles, documentation hierarchy, WYSIWYG editor, and canonical publication status.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="<?= site_url('admin/documentation?tab=bulk-import') ?>" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2" title="Bulk Import Documentation CSV">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                <span>Bulk CSV Import</span>
            </a>
            <a href="<?= site_url('admin/documentation?tab=downloads') ?>" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2" title="Product Downloads & Manuals">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                <span>Downloads</span>
            </a>
            <a href="<?= site_url('admin/products') ?>" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Hardware Catalog</span>
            </a>
            <a href="<?= site_url('documentation') ?>" target="_blank" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2" title="Preview Live Public Wiki Portal">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span>Live Portal</span>
            </a>
            <button type="button" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2" onclick="openNewArticleModal(null, null, null, 'multi')" title="Batch create multiple documentation sections under a product">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                <span>+ Multi-Section Guide</span>
            </button>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2" onclick="openNewArticleModal()">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add New Article</span>
            </button>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- METRIC SUMMARY CARDS                                     -->
    <!-- ======================================================== -->
    <div class="row g-3 mb-4">
        <!-- Total Articles -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-blue">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Total Articles</span>
                    <span class="admin-metric-value"><?= (int) ($wikiStats['total'] ?? count($contents)) ?></span>
                    <span class="admin-metric-desc">Registered documentation articles</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Published Articles -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-emerald">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Published Articles</span>
                    <span class="admin-metric-value"><?= (int) ($wikiStats['published'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Active in public Wiki portal</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Draft / Unpublished -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-amber">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Draft / Unpublished</span>
                    <span class="admin-metric-value"><?= (int) ($wikiStats['draft'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Hidden from public portal</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Covered Hardware Models -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-indigo">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Covered Products</span>
                    <span class="admin-metric-value"><?= (int) ($wikiStats['covered_products'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Models with live Wiki content</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- FILTER & SEARCH TOOLBAR                                  -->
    <!-- ======================================================== -->
    <div class="admin-card mb-4">
        <div class="admin-card-body p-3">
            <form method="get" action="<?= site_url('admin/documentation') ?>" id="wikiFilterForm" class="row g-2 align-items-center">
                <input type="hidden" name="tab" value="content">

                <!-- Search Input -->
                <div class="col-12 col-md-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="search" id="wikiSearchInput" class="form-control border-start-0 ps-0" placeholder="Search title, slug, topic..." value="<?= esc($search) ?>" autocomplete="off">
                    </div>
                </div>

                <!-- Product Filter -->
                <div class="col-6 col-md-3">
                    <select name="product_id" id="filterProductSelect" class="form-select form-select-sm" onchange="onFilterProductChanged(this.value)">
                        <option value="">-- All Hardware Products --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= esc($p['id']) ?>" <?= $selectedProductId === (int) $p['id'] ? 'selected' : '' ?>>
                                <?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Main Category Filter -->
                <div class="col-6 col-md-2">
                    <select name="category_id" id="filterCategorySelect" class="form-select form-select-sm" onchange="onFilterCategoryChanged(this.value)">
                        <option value="">-- All Categories --</option>
                        <?php foreach ($allCategories as $cat): ?>
                            <option value="<?= esc($cat['id']) ?>" <?= $selectedCategoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= esc($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Subcategory Filter -->
                <div class="col-6 col-md-2">
                    <select name="subcategory_id" id="filterSubcategorySelect" class="form-select form-select-sm">
                        <option value="">-- All Subcategories --</option>
                        <?php foreach ($allSubcategories as $sub): ?>
                            <option value="<?= esc($sub['id']) ?>"
                                    data-pid="<?= esc($sub['pid']) ?>"
                                    data-cid="<?= esc($sub['wiki_category']) ?>"
                                    <?= $selectedSubcategoryId === (int) $sub['id'] ? 'selected' : '' ?>>
                                <?= esc($sub['subcategory']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Publication Status Filter -->
                <div class="col-6 col-md-1">
                    <select name="status" id="filterStatusSelect" class="form-select form-select-sm">
                        <option value="" <?= $selectedStatus === null || $selectedStatus === '' ? 'selected' : '' ?>>All</option>
                        <option value="1" <?= (string) $selectedStatus === '1' ? 'selected' : '' ?>>Published</option>
                        <option value="0" <?= (string) $selectedStatus === '0' ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>

                <!-- Actions -->
                <div class="col-12 col-md-1 d-flex gap-1 justify-content-end">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                    <a href="<?= site_url('admin/documentation?tab=content') ?>" id="btnResetFilters" class="btn btn-sm btn-outline-secondary" title="Reset Filters">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- CONTENT TABLE CARD                                       -->
    <!-- ======================================================== -->
    <div class="admin-card">
        <div class="admin-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <h2 class="admin-card-title mb-0">
                        <svg width="20" height="20" fill="none" stroke="#1E60FF" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                        <span>Articles Catalog</span>
                    </h2>
                    <span class="badge bg-light text-muted border font-monospace" id="tableArticleCounter">
                        Showing <?= count($contents) ?> Articles
                    </span>
                </div>

                <!-- View Switcher Pills -->
                <div class="d-inline-flex align-items-center gap-1 p-1 bg-light rounded-2 border">
                    <button type="button" class="view-pill-btn active" id="btnViewArticles" onclick="switchCatalogView('articles')">
                        Articles / Content (<?= count($contents) ?>)
                    </button>
                    <button type="button" class="view-pill-btn" id="btnViewGrouped" onclick="switchCatalogView('grouped')">
                        Grouped Overview (<?= count($groups) ?>)
                    </button>
                </div>
            </div>

            <div class="small text-muted d-none d-sm-inline-flex align-items-center gap-3">
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="rounded-circle bg-success d-inline-block" style="width: 8px; height: 8px;"></span> Published
                </span>
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="rounded-circle bg-warning d-inline-block" style="width: 8px; height: 8px;"></span> Draft Only
                </span>
            </div>
        </div>

        <!-- ==================================================== -->
        <!-- VIEW 1: INDIVIDUAL ARTICLES CATALOG TABLE            -->
        <!-- ==================================================== -->
        <div id="articlesCatalogView" class="table-responsive">
            <table class="admin-table wiki-table table-hover align-middle mb-0" id="articles_table">
                <thead>
                    <tr>
                        <th style="width: 4%;">#ID</th>
                        <th style="width: 21%;">Article Title</th>
                        <th style="width: 15%;">Linked Product</th>
                        <th style="width: 11%;">Category</th>
                        <th style="width: 13%;">Subcategory</th>
                        <th class="text-center" style="width: 4%;">Order</th>
                        <th class="text-center" style="width: 9%;">Status</th>
                        <th class="text-center" style="width: 8%;">Updated</th>
                        <th class="text-end" style="width: 15%;">Actions</th>
                    </tr>
                </thead>
                <tbody id="articles_tbody">
                    <tr id="no_articles_row" style="display: <?= empty($contents) ? 'table-row' : 'none' ?>;">
                        <td colspan="9" class="text-center py-5 text-muted">
                            <div class="d-flex flex-column align-items-center justify-content-center">
                                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center mb-3" style="width: 52px; height: 52px;">
                                    <svg width="24" height="24" fill="none" stroke="#64748B" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                </div>
                                <div class="fw-semibold text-dark mb-1">No articles found</div>
                                <p class="text-muted small mb-0">No documentation articles match the selected filter criteria.</p>
                            </div>
                        </td>
                    </tr>

                    <?php if (!empty($contents)): ?>
                        <?php foreach ($contents as $art): ?>
                            <?php
                                $aId = (int) $art['id'];
                                $pId = (int) $art['pid'];
                                $cId = (int) $art['wiki_category'];
                                $sId = (string) ($art['wiki_subcategory'] ?? '');
                                $isPublished = (int) $art['status'] === 1;
                                $prodInfo = $productsById[$pId] ?? null;
                                $prodImage = $prodInfo ? trim((string)($prodInfo['image'] ?? '')) : '';
                                $hasCustomImage = ($prodImage !== '' && $prodImage !== 'default.png' && is_file(FCPATH . 'assets/images/products/' . $prodImage));
                                $updatedTs = !empty($art['updated_at']) ? strtotime($art['updated_at']) : (!empty($art['created_on']) ? strtotime($art['created_on']) : null);
                                $dateStr = $updatedTs ? date('M j, Y', $updatedTs) : '—';
                                $portalUrl = site_url("product/{$pId}/documentation/{$cId}/" . ($art['slug'] ?: $aId));
                            ?>
                            <tr id="article_row_<?= $aId ?>"
                                data-article-id="<?= $aId ?>"
                                data-article-title="<?= esc(strtolower($art['title'])) ?>"
                                data-article-slug="<?= esc(strtolower($art['slug'] ?? '')) ?>"
                                data-product-id="<?= $pId ?>"
                                data-category-id="<?= $cId ?>"
                                data-subcategory-id="<?= esc($sId) ?>"
                                data-status="<?= $isPublished ? '1' : '0' ?>">
                                
                                <!-- ID -->
                                <td>
                                    <span class="badge bg-light text-secondary border font-monospace">#<?= $aId ?></span>
                                </td>

                                <!-- Article Title & Snippet -->
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <a href="javascript:void(0)" onclick="loadEditArticle(<?= $aId ?>)" class="fw-bold text-dark text-decoration-none hover-primary text-truncate" title="<?= esc($art['title']) ?>">
                                            <?= esc($art['title']) ?>
                                        </a>
                                        <div class="small text-muted font-monospace text-truncate" style="font-size: 0.72rem;">
                                            <?= esc($art['slug'] ?: 'id:' . $aId) ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- Linked Product -->
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-2 border bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 32px; height: 32px;">
                                            <?php if ($hasCustomImage): ?>
                                                <img src="<?= base_url('assets/images/products/' . rawurlencode($prodImage)) ?>" alt="" style="max-height: 28px; max-width: 28px; object-fit: contain;">
                                            <?php else: ?>
                                                <span class="font-monospace fw-bold text-primary" style="font-size: 0.7rem;"><?= esc(substr($art['product_name'] ?? 'P', 0, 2)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="min-w-0">
                                            <span class="badge bg-light text-dark border font-monospace fw-bold" style="font-size: 0.76rem;">
                                                <?= esc($art['product_name'] ?: 'Unlinked') ?>
                                            </span>
                                            <?php if ($prodInfo && !empty($prodInfo['title'])): ?>
                                                <div class="text-muted smaller text-truncate" style="max-width: 140px;" title="<?= esc($prodInfo['title']) ?>">
                                                    <?= esc($prodInfo['title']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>

                                <!-- Category -->
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-normal text-truncate d-inline-block" style="font-size: 0.75rem; max-width: 140px;" title="<?= esc($art['category_name']) ?>">
                                        <?= esc($art['category_name'] ?: 'General') ?>
                                    </span>
                                </td>

                                <!-- Subcategory -->
                                <td>
                                    <span class="badge bg-light text-secondary border fw-normal text-truncate d-inline-block" style="font-size: 0.75rem; max-width: 150px;" title="<?= esc($art['subcategory_name']) ?>">
                                        <?= esc($art['subcategory_name'] ?: 'General Topic') ?>
                                    </span>
                                </td>

                                <!-- Order -->
                                <td class="text-center font-monospace text-muted small">
                                    <?= (int) ($art['sort_order'] ?? 0) ?>
                                </td>

                                <!-- Publication Status -->
                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-sm <?= $isPublished ? 'btn-success' : 'btn-secondary' ?> py-0 px-2 rounded-pill status-toggle-btn"
                                            style="font-size: 0.75rem;"
                                            onclick="toggleArticleStatus(<?= $aId ?>, this)"
                                            title="Click to toggle Published vs Draft">
                                        <?= $isPublished ? 'Published' : 'Draft' ?>
                                    </button>
                                </td>

                                <!-- Updated -->
                                <td class="text-center small text-muted font-monospace">
                                    <?= $dateStr ?>
                                </td>

                                <!-- Actions -->
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <!-- Edit -->
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary py-1 px-2 rounded-2"
                                                onclick="loadEditArticle(<?= $aId ?>)"
                                                title="Edit Article">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                        </button>

                                        <!-- Preview Modal -->
                                        <button type="button"
                                                class="btn btn-sm btn-outline-info py-1 px-2 rounded-2"
                                                onclick="previewArticle(<?= $aId ?>)"
                                                title="Quick Sanitized Preview">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </button>

                                        <!-- Live Portal -->
                                        <a href="<?= $portalUrl ?>"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-secondary py-1 px-2 rounded-2 <?= !$isPublished ? 'disabled' : '' ?>"
                                           title="<?= $isPublished ? 'Open in Live Wiki Reader' : 'Draft: Not visible publicly' ?>">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>

                                        <!-- Clone -->
                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary py-1 px-2 rounded-2"
                                                onclick="openDuplicateModal(<?= (int) $art['id'] ?>)"
                                                title="Clone / Duplicate Article">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        </button>

                                        <!-- Delete -->
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger py-1 px-2 rounded-2"
                                                onclick="handleArticleDelete(<?= $aId ?>, <?= esc(json_encode($art['title']), 'attr') ?>)"
                                                title="Delete Article">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ==================================================== -->
        <!-- VIEW 2: GROUPED BY PRODUCT + MAIN CATEGORY           -->
        <!-- ==================================================== -->
        <div id="groupedCatalogView" class="table-responsive" style="display: none;">
            <table class="admin-table wiki-table table-hover align-middle mb-0" id="grouped_table">
                <thead>
                    <tr>
                        <th style="min-width: 220px;">Product Name</th>
                        <th style="min-width: 180px;">Main Category</th>
                        <th class="text-center" style="width: 180px;">Subcategories / Sections</th>
                        <th class="text-center" style="width: 170px;">Content Status</th>
                        <th class="text-center" style="width: 140px;">Last Updated</th>
                        <th class="text-end" style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody id="grouped_tbody">
                    <?php if (empty($groups)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                No documentation groups found matching current filters.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($groups as $grp): ?>
                            <?php
                                $gpId = (int) $grp['pid'];
                                $gcId = (int) $grp['wiki_category'];
                                $totSec = (int) ($grp['total_sections'] ?? 0);
                                $pubSec = (int) ($grp['published_count'] ?? 0);
                                $draftSec = (int) ($grp['draft_count'] ?? 0);
                                $grpUpdated = !empty($grp['last_updated']) ? strtotime($grp['last_updated']) : null;
                                $grpDate = $grpUpdated ? date('M j, Y', $grpUpdated) : '—';
                            ?>
                            <tr id="group_row_<?= $gpId ?>_<?= $gcId ?>">
                                <td>
                                    <div class="fw-bold text-dark"><?= esc($grp['product_name']) ?></div>
                                    <?php if (!empty($grp['product_title'])): ?>
                                        <div class="smaller text-muted text-truncate" style="max-width: 220px;"><?= esc($grp['product_title']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border px-2 py-1 fw-semibold">
                                        <?= esc($grp['category_name']) ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary fw-semibold px-2 py-1 section-count-btn d-inline-flex align-items-center gap-1"
                                            onclick="openGroupArticlesModal(<?= $gpId ?>, <?= $gcId ?>)"
                                            title="Click to view all <?= $totSec ?> sections in this group">
                                        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                        <span><?= $totSec ?> <?= $totSec === 1 ? 'Section' : 'Sections' ?></span>
                                    </button>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-1">
                                        <?php if ($pubSec > 0): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <?= $pubSec ?> Live
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($draftSec > 0): ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                                <?= $draftSec ?> Draft
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-center small text-muted font-monospace">
                                    <?= $grpDate ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" onclick="openGroupArticlesModal(<?= $gpId ?>, <?= $gcId ?>)">
                                            View Sections
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="loadEditGroupMultiSection(<?= $gpId ?>, <?= $gcId ?>)" title="Edit Guide in Multi-Section Editor">
                                            Edit Guide
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: ADD / EDIT ARTICLE (Rich SaaS Documentation Editor)-->
<!-- ======================================================== -->
<div class="modal fade" id="modalAddContent" tabindex="-1" aria-labelledby="modalAddContentLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form method="post" action="<?= site_url('admin/documentation/save-content') ?>" class="modal-content shadow-lg border-0 rounded-3" id="formArticleContent" onsubmit="return handleArticleFormSubmit(event)">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="con_id" value="">

            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="conModalTitle">Create Documentation Article</h5>
                        <p class="text-muted small mb-0">Craft technical guides, specifications, and device pinouts</p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-info btn-sm d-inline-flex align-items-center gap-1" onclick="previewDraftFromEditor()">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Preview Draft</span>
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Workflow Mode Bar -->
            <div class="px-4 pt-3 pb-0" id="article_creation_mode_bar">
                <div class="p-2 px-3 bg-light rounded-2 border d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div class="small">
                        <strong class="text-dark">Creation Mode:</strong>
                        <span class="text-muted">Choose Single Article for an individual guide or Multi-Section for multiple topics under one product.</span>
                    </div>
                    <div class="btn-group btn-group-sm" role="group">
                        <input type="radio" class="btn-check" name="article_creation_mode" id="mode_single" value="single" checked onchange="switchArticleCreationMode('single')">
                        <label class="btn btn-outline-primary px-3" for="mode_single">Single Article</label>

                        <input type="radio" class="btn-check" name="article_creation_mode" id="mode_multi" value="multi" onchange="switchArticleCreationMode('multi')">
                        <label class="btn btn-outline-primary px-3" for="mode_multi">Multi-Section Guide</label>
                    </div>
                </div>
            </div>

            <div class="modal-body p-4">
                <!-- Section 1: Product & Category Hierarchy -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-1 border-bottom">
                        <span class="badge bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; font-size: 0.7rem;">1</span>
                        <h6 class="fw-bold text-dark mb-0">Product & Topic Hierarchy</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Hardware Product <span class="text-danger">*</span></label>
                            <select name="pid" id="con_pid" class="form-select" required onchange="onAdminProductChanged(this.value)">
                                <option value="">-- Select Product --</option>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?= esc($p['id']) ?>"><?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-center justify-content-between">
                                <label class="form-label small fw-semibold text-dark">Main Category <span class="text-danger">*</span></label>
                                <button type="button" class="btn btn-link btn-xs p-0 text-decoration-none fw-semibold" style="font-size: 0.75rem;" onclick="openInlineAddCategory()">
                                    + Add Category
                                </button>
                            </div>
                            <select name="wiki_category" id="con_category_select" class="form-select" required onchange="onAdminCategoryChanged(this.value)">
                                <option value="">-- Select Product First --</option>
                            </select>
                        </div>
                        <div class="col-md-4" id="con_single_subcategory_col">
                            <div class="d-flex align-items-center justify-content-between">
                                <label class="form-label small fw-semibold text-dark">Subcategory / Topic</label>
                                <button type="button" class="btn btn-link btn-xs p-0 text-decoration-none fw-semibold" style="font-size: 0.75rem;" onclick="openInlineAddSubcategory('con_subcategory_select')">
                                    + Add Subcategory
                                </button>
                            </div>
                            <select name="wiki_subcategory" id="con_subcategory_select" class="form-select">
                                <option value="">-- Select Category First --</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- SINGLE ARTICLE WORKFLOW -->
                <div id="con_single_article_fields">
                    <!-- Section 2: Identification & Metadata -->
                    <div class="mb-4">
                        <div class="d-flex align-items-center gap-2 mb-3 pb-1 border-bottom">
                            <span class="badge bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; font-size: 0.7rem;">2</span>
                            <h6 class="fw-bold text-dark mb-0">Article Identification & SEO</h6>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold text-dark">Article Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="con_title" class="form-control" required placeholder="e.g. Connecting Cables & Power Wiring" autocomplete="off">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold text-dark">URL Slug</label>
                                <input type="text" name="slug" id="con_slug" class="form-control" placeholder="Auto-generated if empty">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold text-dark">Short Summary / Meta Description</label>
                                <input type="text" name="short_description" id="con_short_desc" class="form-control" placeholder="Brief technical summary for search previews...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-dark">Display Sort Order</label>
                                <input type="number" name="sort_order" id="con_sort_order" class="form-control" value="1">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-dark">Publication Status</label>
                                <select name="status" id="con_status" class="form-select">
                                    <option value="1" selected>Published (Publicly Visible)</option>
                                    <option value="0">Draft (Hidden from Public Portal)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Visual Rich Editor -->
                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; font-size: 0.7rem;">3</span>
                                <h6 class="fw-bold text-dark mb-0">Article Documentation Content</h6>
                            </div>
                            <button type="button" id="btnToggleEditorMode" class="btn btn-sm btn-outline-dark py-0 px-2" onclick="toggleEditorMode()" title="Toggle Visual WYSIWYG vs Raw HTML">
                                <span>HTML Source</span>
                            </button>
                        </div>

                        <!-- Editor Container -->
                        <div class="wiki-editor-box">
                            <!-- Toolbar -->
                            <div class="wiki-editor-toolbar" id="wikiEditorToolbar">
                                <div class="d-flex align-items-center flex-wrap gap-1">
                                    <!-- Headings -->
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="execEditorCmd('formatBlock', '<h2>')" title="Heading 2">
                                        <strong>H2</strong>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="execEditorCmd('formatBlock', '<h3>')" title="Heading 3">
                                        <strong>H3</strong>
                                    </button>
                                    <span class="border-end mx-1" style="height: 18px;"></span>

                                    <!-- Formatting -->
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="execEditorCmd('bold')" title="Bold">
                                        <strong>B</strong>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="execEditorCmd('italic')" title="Italic">
                                        <em>I</em>
                                    </button>
                                    <span class="border-end mx-1" style="height: 18px;"></span>

                                    <!-- Lists -->
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="execEditorCmd('insertUnorderedList')" title="Bullet List">
                                        &bull; List
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="execEditorCmd('insertOrderedList')" title="Numbered List">
                                        1. List
                                    </button>
                                    <span class="border-end mx-1" style="height: 18px;"></span>

                                    <!-- Inserts -->
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="insertEditorLink()" title="Insert Link">
                                        Link
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="insertEditorTable()" title="Insert Specification Table">
                                        Table
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="insertEditorCode()" title="Insert Code Block">
                                        Code
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="insertEditorCallout('info')" title="Insert Callout Note">
                                        Note
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border py-1 px-2" onclick="insertEditorCallout('warning')" title="Insert Warning Box">
                                        Warning
                                    </button>
                                    <span class="border-end mx-1" style="height: 18px;"></span>

                                    <!-- Image Insertion -->
                                    <button type="button" class="btn btn-sm btn-primary py-1 px-2 d-inline-flex align-items-center gap-1 shadow-xs" onclick="openInsertImageModal('con_visual_editor')" title="Insert image from media library or file upload">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <span>Insert Image</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Visual Area -->
                            <div id="con_visual_editor" class="wiki-article-body" contenteditable="true">
                                <p>Enter documentation content...</p>
                            </div>

                            <!-- Raw HTML Textarea -->
                            <textarea name="discription" id="con_discription" class="form-control font-monospace small border-0 p-3" rows="16" style="display: none; border-radius: 0; outline: none;" placeholder="Documentation HTML content..."></textarea>
                        </div>
                    </div>
                </div>

                <!-- MULTI-SECTION WORKFLOW -->
                <div id="con_multi_section_container" style="display: none;">
                    <div class="alert alert-primary bg-primary-subtle border-primary-subtle py-2 px-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="small text-dark">
                            <strong>Multi-Section Mode:</strong> Selected Product and Category apply to all sections below. Add individual subcategory sections and save all at once.
                        </div>
                        <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" onclick="addMultiSection()">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Add Section</span>
                        </button>
                    </div>

                    <div id="multi_sections_list" class="d-flex flex-column gap-3 mb-3"></div>

                    <div class="text-center p-4 border border-dashed rounded-3 bg-light mb-3" id="multi_sections_empty">
                        <p class="text-muted small mb-2">No sections added yet. Click below to add your first documentation section.</p>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addMultiSection()">
                            + Add Subcategory Section
                        </button>
                    </div>
                </div>
            </div>

            <!-- Single Article Modal Footer -->
            <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-between" id="con_single_footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="saveSingleArticleDraft()">Save as Draft</button>
                    <button type="submit" class="btn btn-sm btn-primary px-4 d-inline-flex align-items-center gap-1" id="btnSubmitArticle">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Publish Article</span>
                    </button>
                </div>
            </div>

            <!-- Multi-Section Modal Footer -->
            <div class="modal-footer bg-light border-top justify-content-between" id="con_multi_footer" style="display: none;">
                <div>
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="addMultiSection()">+ Add Another Section</button>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnMultiSaveDraft" onclick="submitMultiSectionArticles(0)">Save All as Drafts</button>
                    <button type="button" class="btn btn-primary btn-sm px-4" id="btnMultiPublish" onclick="submitMultiSectionArticles(1)">Publish All Sections</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: PREVIEW ARTICLE                                   -->
<!-- ======================================================== -->
<div class="modal fade" id="modalPreviewArticle" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0 rounded-3">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-1" id="previewModalBadge">Documentation Preview</span>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="previewModalTitle">Article Preview</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-white">
                <div class="border-bottom pb-3 mb-3">
                    <div class="d-flex align-items-center gap-2 small text-muted mb-2">
                        <span id="previewModalProduct" class="fw-semibold text-dark"></span> &bull;
                        <span id="previewModalCategory"></span> &bull;
                        <span id="previewModalSubcategory"></span>
                    </div>
                    <p class="text-muted small mb-0" id="previewModalShortDesc"></p>
                </div>
                <div id="previewModalContent" class="wiki-article-body p-0"></div>
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: INSERT IMAGE                                      -->
<!-- ======================================================== -->
<div class="modal fade" id="modalInsertImage" tabindex="-1" aria-hidden="true" style="z-index: 1070;">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content shadow-lg border-0 rounded-3">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold text-dark mb-0">Insert Image into Documentation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Upload New Image (PNG, JPG, WEBP)</label>
                    <input type="file" id="modal_image_file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" onchange="previewSelectedUploadImage(this)">
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Alignment</label>
                        <select id="modal_img_align" class="form-select form-select-sm">
                            <option value="none">Default / Inline</option>
                            <option value="center" selected>Center Aligned</option>
                            <option value="left">Left Float</option>
                            <option value="right">Right Float</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Display Width</label>
                        <select id="modal_img_width" class="form-select form-select-sm">
                            <option value="100%" selected>100% Full Width</option>
                            <option value="75%">75% Medium</option>
                            <option value="50%">50% Compact</option>
                            <option value="auto">Original Dimensions</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Alt Text / Description</label>
                        <input type="text" id="modal_img_alt" class="form-control form-control-sm" placeholder="e.g. Device cable connection overview">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Figure Caption (Optional)</label>
                        <input type="text" id="modal_img_caption" class="form-control form-control-sm" placeholder="e.g. Figure 1: Harness wiring pinout layout">
                    </div>
                </div>

                <!-- Existing Library Images Picker -->
                <div>
                    <label class="form-label small fw-semibold text-dark mb-2">Or Select Existing Media Image</label>
                    <div id="modal_existing_images_list" class="d-flex flex-wrap gap-2 border rounded-2 p-2 bg-light" style="max-height: 160px; overflow-y: auto;">
                        <span class="small text-muted p-2">Loading image library...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-primary px-4" id="btnExecuteInsertImage" onclick="executeInsertImage()">
                    Insert Image
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: DUPLICATE / CLONE ARTICLE                         -->
<!-- ======================================================== -->
<div class="modal fade" id="modalDuplicateArticle" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" style="z-index: 1060;">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <form method="post" action="<?= site_url('admin/documentation/duplicate') ?>" class="modal-content shadow-lg border-0 rounded-3" id="formDuplicateArticle" onsubmit="return handleDuplicateFormSubmit(event)">
            <?= csrf_field() ?>
            <input type="hidden" name="source_id" id="dup_source_id" value="">

            <div class="modal-header bg-white border-bottom py-3 px-4">
                <h5 class="modal-title fw-bold text-dark mb-0">Clone Documentation Article</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-light border small text-muted mb-3" id="dup_source_summary">
                    Cloning source article...
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Target Hardware Product *</label>
                    <select name="target_pid" id="dup_target_pid" class="form-select form-select-sm" required onchange="loadCategoriesForProduct(this.value, 'dup_target_category', null, function(){ document.getElementById('dup_target_subcategory').innerHTML='<option value=\"\">-- Select Category First --</option>'; })">
                        <option value="">-- Select Target Product --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= esc($p['id']) ?>"><?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Target Main Category *</label>
                    <select name="target_wiki_category" id="dup_target_category" class="form-select form-select-sm" required onchange="loadSubcategoriesForCategory(document.getElementById('dup_target_pid').value, this.value, 'dup_target_subcategory')">
                        <option value="">-- Select Product First --</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Target Subcategory / Topic</label>
                    <select name="target_wiki_subcategory" id="dup_target_subcategory" class="form-select form-select-sm">
                        <option value="">-- Select Category First --</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">New Article Title *</label>
                    <input type="text" name="new_title" id="dup_new_title" class="form-control form-control-sm" required placeholder="New article title">
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary px-4" id="btnSubmitDuplicate">
                    Clone Article
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: GROUP ARTICLES VIEWER                             -->
<!-- ======================================================== -->
<div class="modal fade" id="modalGroupArticles" tabindex="-1" aria-labelledby="modalGroupArticlesLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0 rounded-3">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="modalGroupArticlesLabel">Group Documentation Sections</h5>
                    <p class="text-muted small mb-0" id="group_modal_subtitle">Loading group sections...</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <input type="search" id="group_modal_search_input" class="form-control form-control-sm" style="max-width: 300px;" placeholder="Filter sections in this group..." oninput="filterGroupModalArticles(this.value)">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1" id="group_modal_edit_guide_btn" onclick="loadEditGroupMultiSection(window.currentGroupPid, window.currentGroupCid)">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>Edit All Sections</span>
                        </button>
                        <button type="button" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1" id="group_modal_add_btn" onclick="openNewArticleModal()">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Add Section to Group</span>
                        </button>
                    </div>
                </div>

                <div class="table-responsive border rounded-2">
                    <table class="table table-hover align-middle mb-0" style="font-size: 0.84rem;">
                        <thead class="table-light">
                            <tr>
                                <th>Section / Article Title</th>
                                <th>Subcategory</th>
                                <th class="text-center" style="width: 80px;">Order</th>
                                <th class="text-center" style="width: 100px;">Status</th>
                                <th class="text-center" style="width: 110px;">Updated</th>
                                <th class="text-end" style="width: 150px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="group_modal_table_body">
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Loading sections...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: INLINE ADD CATEGORY                               -->
<!-- ======================================================== -->
<div class="modal fade" id="modalInlineCategory" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <form method="post" action="<?= site_url('admin/documentation/save-category') ?>" class="modal-content shadow-lg border-0 rounded-3" id="formInlineCategory" onsubmit="return handleInlineCategorySubmit(event)">
            <?= csrf_field() ?>
            <div class="modal-header bg-white border-bottom py-2 px-3">
                <h6 class="modal-title fw-bold text-dark mb-0">Add Category</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <label class="form-label small fw-semibold text-dark">Category Name *</label>
                <input type="text" name="name" id="inline_category_name" class="form-control form-control-sm" required placeholder="e.g. Advanced Features">
            </div>
            <div class="modal-footer bg-light border-top py-2 px-3 d-flex justify-content-between">
                <button type="button" class="btn btn-xs btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-xs btn-primary px-3">Create</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: INLINE ADD SUBCATEGORY                            -->
<!-- ======================================================== -->
<div class="modal fade" id="modalInlineSubcategory" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <form method="post" action="<?= site_url('admin/documentation/save-subcategory') ?>" class="modal-content shadow-lg border-0 rounded-3" id="formInlineSubcategory" onsubmit="return handleInlineSubcategorySubmit(event)">
            <?= csrf_field() ?>
            <input type="hidden" name="pid" id="inline_sub_pid" value="">
            <input type="hidden" name="wiki_category" id="inline_sub_cid" value="">
            <div class="modal-header bg-white border-bottom py-2 px-3">
                <h6 class="modal-title fw-bold text-dark mb-0">Add Subcategory</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <label class="form-label small fw-semibold text-dark">Subcategory / Topic Title *</label>
                <input type="text" name="subcategory" id="inline_subcategory_name" class="form-control form-control-sm" required placeholder="e.g. Power Supply Connection">
            </div>
            <div class="modal-footer bg-light border-top py-2 px-3 d-flex justify-content-between">
                <button type="button" class="btn btn-xs btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-xs btn-primary px-3">Create</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/admin_wiki.js?v=' . time()) ?>"></script>
<?= $this->endSection() ?>
