<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="stylesheet" href="<?= base_url('assets/css/admin_categories.css?v=' . time()) ?>">
<meta name="site-base" content="<?= site_url() ?>">
<meta name="admin-base" content="<?= site_url('admin/documentation') ?>">

<div class="categories-management-wrapper pb-5">
    <!-- ======================================================== -->
    <!-- BREADCRUMB & HEADER                                      -->
    <!-- ======================================================== -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small text-muted">
                    <li class="breadcrumb-item"><a href="<?= site_url('admin/dashboard') ?>" class="text-decoration-none text-muted">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="<?= site_url('admin/documentation') ?>" class="text-decoration-none text-muted">Content Management</a></li>
                    <li class="breadcrumb-item active text-primary fw-semibold" aria-current="page">Categories & Subcategories</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                <span>Categories & Subcategories</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill font-monospace" style="font-size: 0.75rem;">
                    <?= number_format($categoryStats['total'] ?? count($categoriesList)) ?> Categories / <?= number_format($subcategoryStats['total'] ?? count($subcategoriesList)) ?> Subcategories
                </span>
            </h1>
            <p class="text-muted small mb-0">Manage technical documentation sections, hierarchical subtopics, and hardware product mappings.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="<?= site_url('admin/products') ?>" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Products Catalog</span>
            </a>
            <a href="<?= site_url('admin/wiki') ?>" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Wiki Articles</span>
            </a>
            <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2" onclick="openAddSubcategory()">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>New Subcategory</span>
            </button>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2" onclick="openAddCategory()">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>New Category</span>
            </button>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- METRIC SUMMARY CARDS                                     -->
    <!-- ======================================================== -->
    <div class="row g-3 mb-4">
        <!-- Total Categories -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-blue">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Total Categories</span>
                    <span class="admin-metric-value"><?= number_format($categoryStats['total'] ?? 0) ?></span>
                    <span class="admin-metric-desc">
                        <strong class="text-success"><?= $categoryStats['active'] ?? 0 ?> Active</strong> &bull; <?= $categoryStats['inactive'] ?? 0 ?> Inactive
                    </span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Total Subcategories -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-indigo">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Total Subcategories</span>
                    <span class="admin-metric-value"><?= number_format($subcategoryStats['total'] ?? 0) ?></span>
                    <span class="admin-metric-desc">
                        <strong class="text-success"><?= $subcategoryStats['active'] ?? 0 ?> Active</strong> &bull; <?= $subcategoryStats['inactive'] ?? 0 ?> Inactive
                    </span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Products with Subcategories -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-emerald">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Mapped Products</span>
                    <span class="admin-metric-value"><?= number_format($extraStats['products_with_subs'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Hardware models with documentation</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Covered Wiki Articles -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-amber">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Covered Articles</span>
                    <span class="admin-metric-value"><?= number_format($extraStats['total_articles'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Live & draft knowledge records</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- NAVIGATION PILLS                                         -->
    <!-- ======================================================== -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-3">
        <ul class="nav nav-pills-custom" id="categoriesTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= ($tab ?? 'categories') !== 'subcategories' ? 'active' : '' ?>" id="tab-categories" data-bs-toggle="pill" data-bs-target="#pane-categories" type="button" role="tab" aria-controls="pane-categories" aria-selected="<?= ($tab ?? 'categories') !== 'subcategories' ? 'true' : 'false' ?>">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>Categories</span>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill font-monospace" id="catTotalBadge"><?= count($categoriesList) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= ($tab ?? '') === 'subcategories' ? 'active' : '' ?>" id="tab-subcategories" data-bs-toggle="pill" data-bs-target="#pane-subcategories" type="button" role="tab" aria-controls="pane-subcategories" aria-selected="<?= ($tab ?? '') === 'subcategories' ? 'true' : 'false' ?>">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                    <span>Subcategories</span>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill font-monospace" id="subcatTotalBadge"><?= count($subcategoriesList) ?></span>
                </button>
            </li>
        </ul>
    </div>

    <!-- ======================================================== -->
    <!-- TAB CONTENT PANES                                        -->
    <!-- ======================================================== -->
    <div class="tab-content" id="categoriesTabsContent">
        <!-- ---------------------------------------------------- -->
        <!-- PANE 1: CATEGORIES MANAGEMENT                        -->
        <!-- ---------------------------------------------------- -->
        <div class="tab-pane fade <?= ($tab ?? 'categories') !== 'subcategories' ? 'show active' : '' ?>" id="pane-categories" role="tabpanel" aria-labelledby="tab-categories">
            <!-- Toolbar Card -->
            <div class="toolbar-card">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-6 col-lg-5">
                        <div class="search-input-wrap">
                            <span class="search-input-icon">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="text" class="form-control search-input" id="searchCategories" placeholder="Search categories by name, slug or description...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3 col-lg-3">
                        <select class="form-select form-select-sm" id="filterCatStatus" style="height: 38px;">
                            <option value="">All Statuses</option>
                            <option value="1">Active Only</option>
                            <option value="0">Inactive Only</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-4 text-end d-flex align-items-center justify-content-end gap-2">
                        <span class="small text-muted">Showing <strong id="catVisibleCountBadge"><?= count($categoriesList) ?></strong> of <?= count($categoriesList) ?></span>
                        <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" onclick="openAddCategory()">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Add Category</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Categories Table Card -->
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden bg-white">
                <div class="table-responsive">
                    <table class="table categories-table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">ID</th>
                                <th>Category Name & Slug</th>
                                <th style="width: 140px;">Subcategories</th>
                                <th style="width: 120px;">Articles</th>
                                <th style="width: 90px;" class="text-center">Sort</th>
                                <th style="width: 110px;">Status</th>
                                <th style="width: 130px;" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="categoriesTableBody">
                            <?php if (empty($categoriesList)): ?>
                                <tr id="noCategoriesRow">
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <p class="mb-2">No categories found matching criteria.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($categoriesList as $cat): ?>
                                    <tr class="cat-row" 
                                        data-id="<?= esc($cat['id']) ?>" 
                                        data-name="<?= esc($cat['name']) ?>" 
                                        data-slug="<?= esc($cat['slug']) ?>" 
                                        data-desc="<?= esc($cat['description'] ?? '') ?>" 
                                        data-status="<?= esc($cat['status']) ?>">
                                        <td class="font-monospace text-muted fw-semibold">#<?= esc($cat['id']) ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="rounded-2 p-1 bg-light border text-primary">
                                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark"><?= esc($cat['name']) ?></div>
                                                    <div class="small text-muted font-monospace"><?= esc($cat['slug']) ?></div>
                                                </div>
                                            </div>
                                            <?php if (!empty($cat['description'])): ?>
                                                <div class="small text-muted mt-1 text-truncate" style="max-width: 320px;">
                                                    <?= esc($cat['description']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button type="button" class="count-pill border-0" onclick="viewAssociatedSubcategories(<?= (int) $cat['id'] ?>, '<?= esc($cat['name'], 'js') ?>')">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                                                <span><?= number_format((int) ($cat['subcat_count'] ?? 0)) ?> subcats</span>
                                            </button>
                                        </td>
                                        <td>
                                            <span class="count-pill count-pill-active">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                <span><?= number_format((int) ($cat['article_count'] ?? 0)) ?> articles</span>
                                            </span>
                                        </td>
                                        <td class="text-center font-monospace small">
                                            <?= esc($cat['sort_order'] ?? 0) ?>
                                        </td>
                                        <td>
                                            <span class="badge-status cat-status-badge <?= (int) $cat['status'] === 1 ? 'badge-status-active' : 'badge-status-inactive' ?>" onclick="toggleCategoryStatus(<?= (int) $cat['id'] ?>)" title="Click to toggle status">
                                                <span class="badge-dot"></span>
                                                <span><?= (int) $cat['status'] === 1 ? 'Active' : 'Inactive' ?></span>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <button type="button" class="btn-action btn-action-primary" title="Edit Category" onclick="openEditCategory(<?= (int) $cat['id'] ?>)">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" class="btn-action" title="View Subcategories" onclick="viewAssociatedSubcategories(<?= (int) $cat['id'] ?>, '<?= esc($cat['name'], 'js') ?>')">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </button>
                                                <button type="button" class="btn-action btn-action-danger" title="Delete Category" onclick="confirmDeleteCategory(<?= (int) $cat['id'] ?>, '<?= esc($cat['name'], 'js') ?>', <?= (int) ($cat['subcat_count'] ?? 0) ?>, <?= (int) ($cat['article_count'] ?? 0) ?>)">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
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

        <!-- ---------------------------------------------------- -->
        <!-- PANE 2: SUBCATEGORIES MANAGEMENT                     -->
        <!-- ---------------------------------------------------- -->
        <div class="tab-pane fade <?= ($tab ?? '') === 'subcategories' ? 'show active' : '' ?>" id="pane-subcategories" role="tabpanel" aria-labelledby="tab-subcategories">
            <!-- Toolbar Card -->
            <div class="toolbar-card">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-4 col-lg-3">
                        <div class="search-input-wrap">
                            <span class="search-input-icon">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </span>
                            <input type="text" class="form-control search-input" id="searchSubcategories" placeholder="Search subcategories...">
                        </div>
                    </div>
                    <div class="col-6 col-md-3 col-lg-2">
                        <select class="form-select form-select-sm" id="filterSubProduct" style="height: 38px;">
                            <option value="">All Products</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= esc($p['id']) ?>" <?= (int) ($selectedProductId ?? 0) === (int) $p['id'] ? 'selected' : '' ?>>
                                    <?= esc($p['pro_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 col-lg-2">
                        <select class="form-select form-select-sm" id="filterSubCategory" style="height: 38px;">
                            <option value="">All Categories</option>
                            <?php foreach ($allCategories as $c): ?>
                                <option value="<?= esc($c['id']) ?>" <?= (int) ($selectedCategoryId ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                                    <?= esc($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-2 col-lg-2">
                        <select class="form-select form-select-sm" id="filterSubStatus" style="height: 38px;">
                            <option value="">All Statuses</option>
                            <option value="1">Active Only</option>
                            <option value="0">Inactive Only</option>
                        </select>
                    </div>
                    <div class="col-6 col-md-12 col-lg-3 text-end d-flex align-items-center justify-content-end gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnResetSubFilters" title="Reset Filters">
                            Reset
                        </button>
                        <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" onclick="openAddSubcategory()">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Add Subcategory</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Subcategories Table Card -->
            <div class="card border-0 shadow-sm rounded-3 overflow-hidden bg-white">
                <div class="table-responsive">
                    <table class="table subcategories-table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width: 70px;">ID</th>
                                <th>Subcategory Name</th>
                                <th style="width: 170px;">Parent Category</th>
                                <th style="width: 140px;">Product Model</th>
                                <th style="width: 110px;">Articles</th>
                                <th style="width: 80px;" class="text-center">Sort</th>
                                <th style="width: 110px;">Status</th>
                                <th style="width: 130px;" class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="subcategoriesTableBody">
                            <?php if (empty($subcategoriesList)): ?>
                                <tr id="noSubcategoriesRow">
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <p class="mb-2">No subcategories found matching criteria.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($subcategoriesList as $sub): ?>
                                    <tr class="subcat-row" 
                                        data-id="<?= esc($sub['id']) ?>" 
                                        data-name="<?= esc($sub['subcategory']) ?>" 
                                        data-prod="<?= esc($sub['product_name'] ?? '') ?>" 
                                        data-cat="<?= esc($sub['category_name'] ?? '') ?>" 
                                        data-pid="<?= esc($sub['pid']) ?>" 
                                        data-cat-id="<?= esc($sub['wiki_category']) ?>" 
                                        data-status="<?= esc($sub['status']) ?>">
                                        <td class="font-monospace text-muted fw-semibold">#<?= esc($sub['id']) ?></td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= esc($sub['subcategory']) ?></div>
                                            <div class="small text-muted font-monospace"><?= esc($sub['slug']) ?></div>
                                            <?php if (!empty($sub['description'])): ?>
                                                <div class="small text-muted text-truncate mt-1" style="max-width: 320px;">
                                                    <?= esc($sub['description']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-2">
                                                <?= esc($sub['category_name'] ?? 'Category #' . $sub['wiki_category']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border rounded-2 font-monospace">
                                                <?= esc($sub['product_name'] ?? 'PID ' . $sub['pid']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button type="button" class="count-pill border-0 <?= (int) ($sub['article_count'] ?? 0) > 0 ? 'count-pill-active' : '' ?>" onclick="viewAssociatedArticles(<?= (int) $sub['id'] ?>, '<?= esc($sub['subcategory'], 'js') ?>')">
                                                <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                                <span><?= number_format((int) ($sub['article_count'] ?? 0)) ?> articles</span>
                                            </button>
                                        </td>
                                        <td class="text-center font-monospace small">
                                            <?= esc($sub['sort_order'] ?? 0) ?>
                                        </td>
                                        <td>
                                            <span class="badge-status subcat-status-badge <?= (int) $sub['status'] === 1 ? 'badge-status-active' : 'badge-status-inactive' ?>" onclick="toggleSubcategoryStatus(<?= (int) $sub['id'] ?>)" title="Click to toggle status">
                                                <span class="badge-dot"></span>
                                                <span><?= (int) $sub['status'] === 1 ? 'Active' : 'Inactive' ?></span>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <button type="button" class="btn-action btn-action-primary" title="Edit Subcategory" onclick="openEditSubcategory(<?= (int) $sub['id'] ?>)">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" class="btn-action" title="View Articles" onclick="viewAssociatedArticles(<?= (int) $sub['id'] ?>, '<?= esc($sub['subcategory'], 'js') ?>')">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </button>
                                                <button type="button" class="btn-action btn-action-danger" title="Delete Subcategory" onclick="confirmDeleteSubcategory(<?= (int) $sub['id'] ?>, '<?= esc($sub['subcategory'], 'js') ?>', <?= (int) ($sub['article_count'] ?? 0) ?>)">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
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
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: ADD / EDIT CATEGORY                               -->
<!-- ======================================================== -->
<div class="modal fade" id="modalCategory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark fs-6" id="catModalTitle">Add New Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formCategory" method="post">
                <div class="modal-body p-4">
                    <div class="alert alert-danger d-none py-2 px-3 small rounded-2 mb-3" id="categoryAlertBox"></div>
                    <input type="hidden" name="id" id="cat_id" value="">
                    <input type="hidden" name="csrf_token" value="<?= csrf_hash() ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="cat_name" class="form-control" placeholder="e.g. Technical Manual, Getting Started" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">URL Slug <span class="text-muted">(Optional - auto-generated if blank)</span></label>
                        <input type="text" name="slug" id="cat_slug" class="form-control font-monospace small" placeholder="e.g. technical-manual">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-dark">Sort Order</label>
                            <input type="number" name="sort_order" id="cat_sort_order" class="form-control" value="0" min="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-dark">Publication Status</label>
                            <select name="status" id="cat_status" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Icon Identifier <span class="text-muted">(Optional)</span></label>
                        <input type="text" name="icon" id="cat_icon" class="form-control font-monospace small" placeholder="e.g. book-open, cpu, shield-check">
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold text-dark">Description <span class="text-muted">(Optional)</span></label>
                        <textarea name="description" id="cat_description" class="form-control" rows="3" placeholder="Brief summary of articles in this section..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4" id="btnSaveCategory">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: ADD / EDIT SUBCATEGORY                            -->
<!-- ======================================================== -->
<div class="modal fade" id="modalSubcategory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark fs-6" id="subModalTitle">Add New Subcategory</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formSubcategory" method="post">
                <div class="modal-body p-4">
                    <div class="alert alert-danger d-none py-2 px-3 small rounded-2 mb-3" id="subcategoryAlertBox"></div>
                    <input type="hidden" name="id" id="sub_id" value="">
                    <input type="hidden" name="csrf_token" value="<?= csrf_hash() ?>">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Target Hardware Product <span class="text-danger">*</span></label>
                        <select name="pid" id="sub_pid" class="form-select" required>
                            <option value="">-- Select Hardware Product --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= esc($p['id']) ?>"><?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Parent Category <span class="text-danger">*</span></label>
                        <select name="wiki_category" id="sub_category_select" class="form-select" required>
                            <option value="">-- Select Parent Category --</option>
                            <?php foreach ($allCategories as $c): ?>
                                <option value="<?= esc($c['id']) ?>"><?= esc($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Subcategory Name <span class="text-danger">*</span></label>
                        <input type="text" name="subcategory" id="sub_name" class="form-control" placeholder="e.g. Pin Configuration, Sleep Modes" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">URL Slug <span class="text-muted">(Optional - auto-generated if blank)</span></label>
                        <input type="text" name="slug" id="sub_slug" class="form-control font-monospace small" placeholder="e.g. pin-configuration">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-dark">Sort Order</label>
                            <input type="number" name="sort_order" id="sub_sort_order" class="form-control" value="0" min="0">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold text-dark">Publication Status</label>
                            <select name="status" id="sub_status" class="form-select">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="form-label small fw-semibold text-dark">Description <span class="text-muted">(Optional)</span></label>
                        <textarea name="description" id="sub_description" class="form-control" rows="3" placeholder="Overview of this specific topic..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top py-2 px-4 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4" id="btnSaveSubcategory">Save Subcategory</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: VIEW ASSOCIATED SUBCATEGORIES                     -->
<!-- ======================================================== -->
<div class="modal fade" id="modalViewSubcategories" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark fs-6" id="viewSubcategoriesModalTitle">Associated Subcategories</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="viewSubcategoriesModalBody">
                <!-- Dynamically loaded -->
            </div>
            <div class="modal-footer border-top py-2 px-4 bg-light justify-content-between">
                <button type="button" class="btn btn-outline-primary btn-sm" id="btnFilterCategoryInSubTab">
                    Filter in Subcategories Tab &rarr;
                </button>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: VIEW ASSOCIATED ARTICLES                          -->
<!-- ======================================================== -->
<div class="modal fade" id="modalViewArticles" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-dark fs-6" id="viewArticlesModalTitle">Associated Wiki Articles</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="viewArticlesModalBody">
                <!-- Dynamically loaded -->
            </div>
            <div class="modal-footer border-top py-2 px-4 bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: SAFE DELETE CATEGORY WITH REASSIGNMENT            -->
<!-- ======================================================== -->
<div class="modal fade" id="modalSafeDeleteCategory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-danger fs-6 d-flex align-items-center gap-2">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Confirm Delete Category</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="del_cat_source_id" value="">
                <p class="mb-3">Are you sure you want to delete category: <strong class="text-dark" id="delCatName"></strong>?</p>

                <!-- Standard Box (0 dependencies) -->
                <div class="alert alert-warning py-2 px-3 small rounded-2 mb-0 d-none" id="delCatStandardBox">
                    This category contains no subcategories or articles. Deletion is safe and permanent.
                </div>

                <!-- Blocking Box (>0 dependencies) -->
                <div class="alert alert-danger py-2 px-3 small rounded-2 mb-3 d-none" id="delCatBlockingBox">
                    <strong>Dependency Notice:</strong> This category contains <strong id="delCatSubCount">0</strong> subcategories and <strong id="delCatArticleCount">0</strong> Wiki articles. Direct deletion is prevented to protect existing documentation.
                </div>

                <!-- Reassign Section -->
                <div class="d-none" id="delCatReassignSection">
                    <label class="form-label small fw-semibold text-dark">Safely Reassign Dependencies To:</label>
                    <select class="form-select form-select-sm mb-2" id="del_cat_target_id">
                        <option value="">-- Select Target Category --</option>
                    </select>
                    <small class="text-muted d-block">All child subcategories and articles will be seamlessly reassigned to the target category before deleting this category.</small>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-4 bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm px-3 d-none" id="btnConfirmDeleteCategory">Delete Category</button>
                <button type="button" class="btn btn-warning btn-sm px-3 d-none" id="btnConfirmReassignCategory">Reassign & Delete Category</button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: SAFE DELETE SUBCATEGORY WITH REASSIGNMENT         -->
<!-- ======================================================== -->
<div class="modal fade" id="modalSafeDeleteSubcategory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-3">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-danger fs-6 d-flex align-items-center gap-2">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Confirm Delete Subcategory</span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="del_sub_source_id" value="">
                <p class="mb-3">Are you sure you want to delete subcategory: <strong class="text-dark" id="delSubName"></strong>?</p>

                <!-- Standard Box (0 articles) -->
                <div class="alert alert-warning py-2 px-3 small rounded-2 mb-0 d-none" id="delSubStandardBox">
                    This subcategory contains no Wiki articles. Deletion is safe and permanent.
                </div>

                <!-- Blocking Box (>0 articles) -->
                <div class="alert alert-danger py-2 px-3 small rounded-2 mb-3 d-none" id="delSubBlockingBox">
                    <strong>Dependency Notice:</strong> This subcategory contains <strong id="delSubArticleCount">0</strong> Wiki articles. Direct deletion is prevented to protect existing documentation.
                </div>

                <!-- Reassign Section -->
                <div class="d-none" id="delSubReassignSection">
                    <label class="form-label small fw-semibold text-dark">Safely Reassign Articles To:</label>
                    <select class="form-select form-select-sm mb-2" id="del_sub_target_id">
                        <option value="">-- Select Target Subcategory --</option>
                    </select>
                    <small class="text-muted d-block">All linked Wiki articles will be moved to the target subcategory before deleting this record.</small>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-4 bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm px-3 d-none" id="btnConfirmDeleteSubcategory">Delete Subcategory</button>
                <button type="button" class="btn btn-warning btn-sm px-3 d-none" id="btnConfirmReassignSubcategory">Reassign & Delete Subcategory</button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- TOAST NOTIFICATION                                       -->
<!-- ======================================================== -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    <div id="adminActionToast" class="toast align-items-center text-white bg-primary border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body small fw-semibold" id="adminActionToastBody">
                Action completed successfully.
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<script src="<?= base_url('assets/js/admin_categories.js?v=' . time()) ?>"></script>
<?= $this->endSection() ?>

