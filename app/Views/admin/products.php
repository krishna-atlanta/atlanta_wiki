<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="product-management-wrapper">
    <style>
        .products-table {
            table-layout: fixed;
            width: 100%;
            min-width: 980px;
        }
        .products-table th,
        .products-table td {
            padding: 0.65rem 0.55rem !important;
        }
        .products-table th {
            white-space: normal !important;
            vertical-align: middle;
        }
        .products-table .btn-sm {
            font-size: 0.75rem;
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
                    <li class="breadcrumb-item"><a href="<?= site_url('admin/documentation') ?>" class="text-decoration-none text-muted">Content Management</a></li>
                    <li class="breadcrumb-item active text-primary fw-semibold" aria-current="page">Products</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                <span>Products Management</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill font-monospace" style="font-size: 0.75rem;">
                    <?= number_format($productStats['total'] ?? count($productsList)) ?> Models
                </span>
            </h1>
            <p class="text-muted small mb-0">Hardware catalog devices, specifications, canonical wiki publication status, and linked user documents.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="<?= site_url('admin/documentation?tab=bulk-import') ?>" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                <span>Bulk Import CSV</span>
            </a>
            <a href="<?= site_url('admin/documentation?tab=content') ?>" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Wiki Articles</span>
            </a>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2" data-bs-toggle="modal" data-bs-target="#modalAddProduct">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Add Product</span>
            </button>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- METRIC SUMMARY CARDS                                     -->
    <!-- ======================================================== -->
    <div class="row g-3 mb-4">
        <!-- Total Products -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-blue">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Total Products</span>
                    <span class="admin-metric-value"><?= (int) ($productStats['total'] ?? count($productsList)) ?></span>
                    <span class="admin-metric-desc">Registered catalog models</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Live in Portal (Canonical Public) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-emerald">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Live In Portal</span>
                    <span class="admin-metric-value"><?= (int) ($productStats['live'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Active with published Wiki</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Draft / No Wiki (Hidden) -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-amber">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Unpublished / Draft</span>
                    <span class="admin-metric-value"><?= (int) ($productStats['draft_hidden'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Hidden from public portal</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Attached Documents -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-indigo">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Product Documents</span>
                    <span class="admin-metric-value"><?= (int) ($productStats['documents'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Manuals, datasheets & firmware</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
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
            <form method="get" action="<?= site_url('admin/documentation') ?>" id="productFilterForm" class="row g-2 align-items-center">
                <input type="hidden" name="tab" value="products">

                <!-- Search Input -->
                <div class="col-12 col-md-4 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="search" id="productSearchInput" class="form-control border-start-0 ps-0" placeholder="Search model, title, tech..." value="<?= esc($search) ?>" autocomplete="off">
                    </div>
                </div>

                <!-- Category Filter -->
                <div class="col-6 col-md-3 col-lg-3">
                    <select name="category_id" id="productCategoryFilter" class="form-select form-select-sm">
                        <option value="">-- All Product Categories --</option>
                        <?php foreach ($productCategories as $cat): ?>
                            <option value="<?= esc($cat['id']) ?>" <?= (int)$selectedCategoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                                <?= esc($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Wiki Visibility Filter -->
                <div class="col-6 col-md-2 col-lg-2">
                    <select name="wiki_filter" id="productWikiFilter" class="form-select form-select-sm">
                        <option value="">-- All Wiki Status --</option>
                        <option value="published">Live Public (Canonical)</option>
                        <option value="draft">Draft Only</option>
                        <option value="none">No Wiki (Hidden)</option>
                    </select>
                </div>

                <!-- Product Status Filter -->
                <div class="col-6 col-md-2 col-lg-2">
                    <select name="status" id="productStatusFilter" class="form-select form-select-sm">
                        <option value="" <?= $selectedStatus === '' ? 'selected' : '' ?>>-- All Statuses --</option>
                        <option value="1" <?= $selectedStatus === '1' ? 'selected' : '' ?>>Active Only</option>
                        <option value="0" <?= $selectedStatus === '0' ? 'selected' : '' ?>>Disabled Only</option>
                    </select>
                </div>

                <!-- Action Buttons -->
                <div class="col-6 col-md-1 col-lg-2 d-flex gap-2 justify-content-end">
                    <button type="submit" class="btn btn-sm btn-primary px-3">Filter</button>
                    <a href="<?= site_url('admin/documentation?tab=products') ?>" id="btnResetFilters" class="btn btn-sm btn-outline-secondary" title="Reset Filters">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- PRODUCTS TABLE CARD                                      -->
    <!-- ======================================================== -->
    <div class="admin-card">
        <div class="admin-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <h2 class="admin-card-title mb-0">
                    <svg width="20" height="20" fill="none" stroke="#1E60FF" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                    <span>Hardware Catalog</span>
                </h2>
                <span class="badge bg-light text-muted border" id="tableProductCounter">
                    Showing <?= count($productsList) ?> Products
                </span>
            </div>

            <div class="small text-muted d-none d-sm-inline-flex align-items-center gap-3">
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="rounded-circle bg-success d-inline-block" style="width: 8px; height: 8px;"></span> Live in Portal
                </span>
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="rounded-circle bg-warning d-inline-block" style="width: 8px; height: 8px;"></span> Draft Only
                </span>
                <span class="d-inline-flex align-items-center gap-1">
                    <span class="rounded-circle bg-secondary d-inline-block" style="width: 8px; height: 8px;"></span> No Wiki (Hidden)
                </span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="admin-table products-table table-hover align-middle mb-0" id="products_table">
                <thead>
                    <tr>
                        <th style="width: 5%;">#ID</th>
                        <th style="width: 22%;">Product & Model</th>
                        <th style="width: 13%;">Category</th>
                        <th style="width: 11%;">Tech / Type</th>
                        <th class="text-center" style="width: 5%;">Order</th>
                        <th style="width: 13%;">Wiki Status</th>
                        <th class="text-center" style="width: 8%;">Documents</th>
                        <th class="text-center" style="width: 7%;">Status</th>
                        <th class="text-end" style="width: 16%;">Actions</th>
                    </tr>
                </thead>
                <tbody id="products_tbody">
                    <tr id="no_products_row" style="display: <?= empty($productsList) ? 'table-row' : 'none' ?>;">
                        <td colspan="9" class="text-center py-5 text-muted">
                            <div class="d-flex flex-column align-items-center justify-content-center">
                                <div class="rounded-circle bg-light d-flex align-items-center justify-content-center mb-3" style="width: 52px; height: 52px;">
                                    <svg width="24" height="24" fill="none" stroke="#64748B" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                </div>
                                <div class="fw-semibold text-dark mb-1">No products found</div>
                                <p class="text-muted small mb-0">No hardware catalog items match the selected filter criteria.</p>
                            </div>
                        </td>
                    </tr>

                    <?php if (!empty($productsList)): ?>
                        <?php foreach ($productsList as $prod): ?>
                            <?php
                                $hasPubWiki  = (int) ($prod['published_wiki_count'] ?? 0) > 0;
                                $hasDraftWiki = (int) ($prod['draft_wiki_count'] ?? 0) > 0;
                                $wikiStatusKey = $hasPubWiki ? 'published' : ($hasDraftWiki ? 'draft' : 'none');
                                $docCount = (int) ($prod['doc_count'] ?? 0);
                                $prodImage = trim((string) ($prod['image'] ?? ''));
                                $hasCustomImage = ($prodImage !== '' && $prodImage !== 'default.png' && is_file(FCPATH . 'assets/images/products/' . $prodImage));
                            ?>
                            <tr id="product_row_<?= (int) $prod['id'] ?>"
                                data-product-id="<?= (int) $prod['id'] ?>"
                                data-product-code="<?= esc(strtolower($prod['pro_name'])) ?>"
                                data-product-title="<?= esc(strtolower($prod['title'])) ?>"
                                data-product-tech="<?= esc(strtolower($prod['pro_tech'] ?? '')) ?>"
                                data-category-id="<?= esc($prod['pro_cat'] ?? '') ?>"
                                data-wiki-status="<?= $wikiStatusKey ?>"
                                data-status="<?= (int) $prod['status'] ?>">
                                
                                <!-- ID -->
                                <td>
                                    <span class="badge bg-light text-secondary border font-monospace">#<?= (int) $prod['id'] ?></span>
                                </td>

                                <!-- Product Code & Title -->
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <!-- Thumbnail with robust fallback -->
                                        <div class="rounded-2 border bg-light d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width: 42px; height: 42px;">
                                            <?php if ($hasCustomImage): ?>
                                                <img src="<?= base_url('assets/images/products/' . rawurlencode($prodImage)) ?>"
                                                     alt="<?= esc($prod['pro_name']) ?>"
                                                     class="img-fluid"
                                                     style="max-height: 38px; max-width: 38px; object-fit: contain;"
                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                <div class="w-100 h-100 d-none align-items-center justify-content-center bg-light text-primary fw-bold" style="font-size: 0.75rem;">
                                                    <?= esc(substr($prod['pro_name'], 0, 2)) ?>
                                                </div>
                                            <?php else: ?>
                                                <div class="w-100 h-100 d-flex align-items-center justify-content-center bg-light text-primary fw-bold" style="font-size: 0.75rem;">
                                                    <svg width="20" height="20" fill="none" stroke="#1E60FF" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="flex-grow-1 min-w-0">
                                            <div class="d-flex align-items-center gap-1 mb-0">
                                                <span class="fw-bold text-dark font-monospace" style="font-size: 0.9rem;"><?= esc($prod['pro_name']) ?></span>
                                            </div>
                                            <div class="text-muted small text-truncate" style="max-width: 250px;" title="<?= esc($prod['title']) ?>">
                                                <?= esc($prod['title']) ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Category -->
                                <td>
                                    <span class="badge bg-light text-dark border fw-normal" style="font-size: 0.76rem;">
                                        <?= esc($prod['category_name'] ?: 'Uncategorized') ?>
                                    </span>
                                </td>

                                <!-- Technology & Type -->
                                <td>
                                    <div class="d-flex flex-column gap-1 align-items-start">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.72rem;">
                                            <?= esc($prod['pro_tech'] ?: 'Telematics') ?>
                                        </span>
                                        <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.70rem;">
                                            <?= esc($prod['type'] ?: 'Hardware') ?>
                                        </span>
                                    </div>
                                </td>

                                <!-- Position Order -->
                                <td class="text-center">
                                    <span class="small font-monospace text-muted"><?= esc($prod['position'] ?: '—') ?></span>
                                </td>

                                <!-- Canonical Wiki Status -->
                                <td>
                                    <?php if ($hasPubWiki): ?>
                                        <a href="<?= site_url('admin/documentation?tab=content&product_id=' . $prod['id']) ?>"
                                           class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none d-inline-flex align-items-center gap-1"
                                           title="Canonical Public: Product is live in public Wiki reader">
                                            <svg width="12" height="12" fill="currentColor" viewBox="0 0 16 16"><path d="M10.97 4.97a.75.75 0 0 1 1.07 1.05l-3.99 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425a.267.267 0 0 1 .02-.022z"/></svg>
                                            <span>Live Public (<?= (int) $prod['published_wiki_count'] ?>)</span>
                                        </a>
                                    <?php elseif ($hasDraftWiki): ?>
                                        <a href="<?= site_url('admin/documentation?tab=content&product_id=' . $prod['id']) ?>"
                                           class="badge bg-warning-subtle text-warning border border-warning-subtle text-decoration-none"
                                           title="Articles exist but none are published">
                                            <span>Draft Only (<?= (int) $prod['draft_wiki_count'] ?>)</span>
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= site_url('admin/documentation?tab=content&product_id=' . $prod['id'] . '&action=new') ?>"
                                           class="badge bg-light text-muted border text-decoration-none"
                                           title="No Wiki content created. Product hidden from public catalog.">
                                            <span>No Wiki (Hidden)</span>
                                        </a>
                                    <?php endif; ?>
                                </td>

                                <!-- Documents Count -->
                                <td class="text-center">
                                    <?php if ($docCount > 0): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-info py-0 px-2 rounded-pill fw-medium d-inline-flex align-items-center gap-1"
                                                style="font-size: 0.78rem;"
                                                onclick="openProductDocumentsModal(<?= (int) $prod['id'] ?>, <?= esc(json_encode($prod['pro_name']), 'attr') ?>)"
                                                title="View / Manage Product Documents">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            <span><?= $docCount ?> Files</span>
                                        </button>
                                    <?php else: ?>
                                        <button type="button"
                                                class="btn btn-sm btn-light border py-0 px-2 rounded-pill text-muted small"
                                                style="font-size: 0.74rem;"
                                                onclick="openProductDocumentsModal(<?= (int) $prod['id'] ?>, <?= esc(json_encode($prod['pro_name']), 'attr') ?>)"
                                                title="Attach new document">
                                            <span>+ Attach</span>
                                        </button>
                                    <?php endif; ?>
                                </td>

                                <!-- Status Toggle -->
                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-sm <?= (int) $prod['status'] === 1 ? 'btn-success' : 'btn-secondary' ?> py-0 px-2 rounded-pill status-toggle-btn"
                                            style="font-size: 0.76rem;"
                                            onclick="toggleProductStatus(<?= (int) $prod['id'] ?>, this)">
                                        <?= (int) $prod['status'] === 1 ? 'Active' : 'Disabled' ?>
                                    </button>
                                </td>

                                <!-- Action Buttons -->
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <!-- Edit -->
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1 rounded-2"
                                                style="font-size: 0.78rem;"
                                                onclick="loadEditProduct(<?= (int) $prod['id'] ?>)"
                                                title="Edit Product Details">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                            <span>Edit</span>
                                        </button>

                                        <!-- Portal View -->
                                        <a href="<?= site_url('product/' . $prod['id']) ?>"
                                           target="_blank"
                                           class="btn btn-sm btn-outline-secondary py-1 px-2 rounded-2"
                                           style="font-size: 0.78rem;"
                                           title="Preview Product on Live Portal">
                                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                        </a>

                                        <!-- Wiki Shortcut -->
                                        <a href="<?= site_url('admin/documentation?tab=content&product_id=' . $prod['id']) ?>"
                                           class="btn btn-sm btn-outline-secondary py-1 px-2 rounded-2"
                                           style="font-size: 0.78rem;"
                                           title="Manage Wiki Content">
                                            Wiki
                                        </a>

                                        <!-- Delete Form -->
                                        <form method="post"
                                              action="<?= site_url('admin/documentation/delete-product') ?>"
                                              class="d-inline admin-delete-form"
                                              data-delete-type="product"
                                              data-delete-id="<?= esc($prod['id']) ?>"
                                              onsubmit="return handleAdminItemDelete(event, this, 'product', <?= esc($prod['id']) ?>, <?= esc(json_encode($prod['pro_name']), 'attr') ?>);">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= esc($prod['id']) ?>">
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger py-1 px-2 rounded-2"
                                                    style="font-size: 0.78rem;"
                                                    title="Delete Product">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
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
<!-- MODAL: ADD HARDWARE PRODUCT                              -->
<!-- ======================================================== -->
<div class="modal fade" id="modalAddProduct" tabindex="-1" aria-labelledby="modalAddProductLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" action="<?= site_url('admin/documentation/save-product') ?>" enctype="multipart/form-data" class="modal-content shadow-lg border-0 rounded-3" id="formAddProduct">
            <?= csrf_field() ?>
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalAddProductLabel">Add New Hardware Product</h5>
                        <p class="text-muted small mb-0">Create a new product entry in the hardware catalog</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Section 1: Basic Identifiers -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-1 border-bottom">
                        <span class="badge bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; font-size: 0.7rem;">1</span>
                        <h6 class="fw-bold text-dark mb-0">Product Identification</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Product Code / Model <span class="text-danger">*</span></label>
                            <input type="text" name="pro_name" class="form-control" required placeholder="e.g. AT-200, LC-100, PT-100" autocomplete="off">
                            <div class="form-text small">Unique hardware model identifier.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Product Category <span class="text-danger">*</span></label>
                            <select name="pro_cat" class="form-select" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach ($productCategories as $cat): ?>
                                    <option value="<?= esc($cat['id']) ?>"><?= esc($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Display Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g. Atlanta AT-200 Smart GPS Tracker" autocomplete="off">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Classification & Specs -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-1 border-bottom">
                        <span class="badge bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; font-size: 0.7rem;">2</span>
                        <h6 class="fw-bold text-dark mb-0">Technical Classification</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Technology</label>
                            <input type="text" name="pro_tech" class="form-control" placeholder="e.g. Telematics, AIS 140, BLE" value="Telematics">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Product Type</label>
                            <select name="type" class="form-select">
                                <option value="Hardware" selected>Hardware</option>
                                <option value="Sensors">Sensors</option>
                                <option value="Accessories">Accessories</option>
                                <option value="Software">Software</option>
                                <option value="GPS Tracker">GPS Tracker</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Display Order Position</label>
                            <input type="number" name="position" class="form-control" placeholder="e.g. 1, 2, 3">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Catalog Status</label>
                            <select name="status" class="form-select">
                                <option value="1" selected>Active</option>
                                <option value="0">Disabled</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Product Image (PNG, JPG, WEBP)</label>
                            <input type="file" name="product_image" id="add_product_image" class="form-control" accept="image/png,image/jpeg,image/webp">
                        </div>
                    </div>
                </div>

                <!-- Section 3: Descriptions -->
                <div>
                    <div class="d-flex align-items-center gap-2 mb-3 pb-1 border-bottom">
                        <span class="badge bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; font-size: 0.7rem;">3</span>
                        <h6 class="fw-bold text-dark mb-0">Overview & SEO</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Short Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Brief product overview for technical overview cards..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">SEO Meta Description</label>
                            <input type="text" name="meta_description" class="form-control" placeholder="Meta description for search indexing and card shares">
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary px-4 d-inline-flex align-items-center gap-1">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Create Product</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: EDIT HARDWARE PRODUCT                             -->
<!-- ======================================================== -->
<div class="modal fade" id="modalEditProduct" tabindex="-1" aria-labelledby="modalEditProductLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="post" action="<?= site_url('admin/documentation/save-product') ?>" enctype="multipart/form-data" class="modal-content shadow-lg border-0 rounded-3" id="formEditProduct">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="edit_product_id" value="">

            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalEditProductLabel">Edit Hardware Product</h5>
                        <p class="text-muted small mb-0">Update specifications, classification, and catalog details</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Section 1: Basic Identifiers -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-1 border-bottom">
                        <span class="badge bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; font-size: 0.7rem;">1</span>
                        <h6 class="fw-bold text-dark mb-0">Product Identification</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Product Code / Model <span class="text-danger">*</span></label>
                            <input type="text" name="pro_name" id="edit_pro_name" class="form-control" required autocomplete="off">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Product Category <span class="text-danger">*</span></label>
                            <select name="pro_cat" id="edit_pro_cat" class="form-select" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach ($productCategories as $cat): ?>
                                    <option value="<?= esc($cat['id']) ?>"><?= esc($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Display Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="edit_title" class="form-control" required autocomplete="off">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Technical Classification -->
                <div class="mb-4">
                    <div class="d-flex align-items-center gap-2 mb-3 pb-1 border-bottom">
                        <span class="badge bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; font-size: 0.7rem;">2</span>
                        <h6 class="fw-bold text-dark mb-0">Technical Classification</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Technology</label>
                            <input type="text" name="pro_tech" id="edit_pro_tech" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Product Type</label>
                            <select name="type" id="edit_type" class="form-select">
                                <option value="Hardware">Hardware</option>
                                <option value="Sensors">Sensors</option>
                                <option value="Accessories">Accessories</option>
                                <option value="Software">Software</option>
                                <option value="GPS Tracker">GPS Tracker</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold text-dark">Display Order Position</label>
                            <input type="number" name="position" id="edit_position" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Catalog Status</label>
                            <select name="status" id="edit_status" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Disabled</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Replace Product Image (Optional)</label>
                            <input type="file" name="product_image" id="edit_product_image" class="form-control" accept="image/png,image/jpeg,image/webp">
                            <div class="mt-2 d-flex align-items-center gap-2" id="edit_image_preview_box" style="display: none;">
                                <span class="small text-muted">Current:</span>
                                <img src="" id="edit_image_preview" alt="Current Image" class="rounded border p-1" style="height: 40px; max-width: 60px; object-fit: contain;">
                                <span class="small font-monospace text-muted" id="edit_image_filename"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section 3: Descriptions -->
                <div>
                    <div class="d-flex align-items-center gap-2 mb-3 pb-1 border-bottom">
                        <span class="badge bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 20px; height: 20px; font-size: 0.7rem;">3</span>
                        <h6 class="fw-bold text-dark mb-0">Overview & SEO</h6>
                    </div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Short Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">SEO Meta Description</label>
                            <input type="text" name="meta_description" id="edit_meta_description" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary px-4 d-inline-flex align-items-center gap-1">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Update Product</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: PRODUCT DOCUMENTS VIEWER & UPLOADER               -->
<!-- ======================================================== -->
<div class="modal fade" id="modalProductDocuments" tabindex="-1" aria-labelledby="modalProductDocumentsLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0 rounded-3">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-circle bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalProductDocumentsLabel">
                            Product Documents: <span class="text-primary font-monospace" id="docModalProdCode">—</span>
                        </h5>
                        <p class="text-muted small mb-0" id="docModalProdTitle">Manage attached manuals, schematics, and binaries</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Existing Documents List -->
                <div class="mb-4">
                    <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                        <h6 class="fw-bold text-dark mb-0">Attached Documents</h6>
                        <span class="badge bg-light text-muted border" id="docModalCountBadge">0 Files</span>
                    </div>

                    <div class="table-responsive border rounded-2" style="max-height: 220px;">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.84rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Document Title</th>
                                    <th>Type</th>
                                    <th>Ver</th>
                                    <th>Size</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="docModalTableBody">
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Loading documents...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Quick Upload Form -->
                <div class="card border rounded-3 p-3 bg-light">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <svg width="16" height="16" fill="none" stroke="#1E60FF" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                        <h6 class="fw-bold text-dark mb-0">Upload & Attach New Document</h6>
                    </div>

                    <form method="post" action="<?= site_url('admin/documentation/save-document') ?>" enctype="multipart/form-data" id="formQuickUploadDoc">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" id="docUploadProductId" value="">

                        <div class="row g-2 mb-2">
                            <div class="col-md-7">
                                <label class="form-label smaller fw-semibold text-dark mb-1">Document Title *</label>
                                <input type="text" name="title" class="form-control form-control-sm" required placeholder="e.g. Technical Manual v2.1" autocomplete="off">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label smaller fw-semibold text-dark mb-1">Document Type *</label>
                                <select name="doc_type" class="form-select form-select-sm" required>
                                    <?php foreach ($docTypes as $key => $label): ?>
                                        <option value="<?= esc($key) ?>"><?= esc($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-md-3">
                                <label class="form-label smaller fw-semibold text-dark mb-1">Version</label>
                                <input type="text" name="version" class="form-control form-control-sm" value="1.0" placeholder="1.0">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label smaller fw-semibold text-dark mb-1">Order</label>
                                <input type="number" name="sort_order" class="form-control form-control-sm" value="1">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label smaller fw-semibold text-dark mb-1">File (PDF, ZIP, DOC, BIN) *</label>
                                <input type="file" name="document_file" class="form-control form-control-sm" required accept=".pdf,.doc,.docx,.txt,.zip,.bin,.rar,.tar,.gz">
                            </div>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-sm btn-primary px-3 d-inline-flex align-items-center gap-1" id="btnSubmitQuickDoc">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                <span>Upload & Attach Document</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/admin_products.js?v=' . time()) ?>"></script>
<?= $this->endSection() ?>
