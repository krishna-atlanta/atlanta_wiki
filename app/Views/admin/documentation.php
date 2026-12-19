<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>

<meta name="csrf-token" content="<?= csrf_hash() ?>">
<meta name="admin-base" content="<?= site_url('admin/documentation') ?>">
<meta name="site-base" content="<?= rtrim(site_url(), '/') ?>">

<section class="products-section py-4">
    <div class="container-fluid px-lg-4">
        <!-- Breadcrumb & Top Actions -->
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <ul class="breadcrumb-trail mb-0" aria-label="Breadcrumb">
                <li><a href="<?= base_url() ?>">Home</a></li>
                <li class="breadcrumb-separator">/</li>
                <li><span>Admin Console</span></li>
                <li class="breadcrumb-separator">/</li>
                <li class="text-primary fw-bold" aria-current="page">Documentation Management</li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <a href="<?= site_url('admin/users') ?>" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span>User Registrations</span>
                </a>
                <a href="<?= base_url() ?>" target="_blank" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span>Live Wiki Portal</span>
                </a>
                <form method="post" action="<?= site_url('admin/logout') ?>" class="d-inline m-0 p-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-atlanta-outline btn-sm d-inline-flex align-items-center gap-1">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </div>

        <?php if (session('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3 shadow-xs" role="alert">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="flex-grow-1"><?= esc(session('error')) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (session('success')): ?>
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-3 shadow-xs" role="alert">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <div class="flex-grow-1"><?= esc(session('success')) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- ======================================================== -->
        <!-- DASHBOARD SUMMARY CARDS -->
        <!-- ======================================================== -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card border rounded-3 shadow-xs p-3 h-100 bg-white">
                    <div class="text-muted small fw-semibold text-uppercase tracking-wider">Products</div>
                    <div class="h3 fw-bold text-dark my-1"><?= number_format($metrics['total_products'] ?? 0) ?></div>
                    <div class="small text-muted">Active hardware</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card border rounded-3 shadow-xs p-3 h-100 bg-white">
                    <div class="text-muted small fw-semibold text-uppercase tracking-wider">Categories</div>
                    <div class="h3 fw-bold text-dark my-1"><?= number_format($metrics['total_categories'] ?? 0) ?></div>
                    <div class="small text-muted">Doc sections</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card border rounded-3 shadow-xs p-3 h-100 bg-white">
                    <div class="text-muted small fw-semibold text-uppercase tracking-wider">Subcategories</div>
                    <div class="h3 fw-bold text-dark my-1"><?= number_format($metrics['total_subcategories'] ?? 0) ?></div>
                    <div class="small text-muted">Guides & topics</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card border border-success-subtle bg-success-subtle bg-opacity-10 rounded-3 shadow-xs p-3 h-100">
                    <div class="text-success small fw-semibold text-uppercase tracking-wider">Published Articles</div>
                    <div class="h3 fw-bold text-success my-1"><?= number_format($metrics['published_articles'] ?? 0) ?></div>
                    <div class="small text-muted">Live on frontend</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card border border-secondary-subtle bg-light rounded-3 shadow-xs p-3 h-100">
                    <div class="text-secondary small fw-semibold text-uppercase tracking-wider">Draft / Inactive</div>
                    <div class="h3 fw-bold text-secondary my-1"><?= number_format($metrics['draft_articles'] ?? 0) ?></div>
                    <div class="small text-muted">Unpublished</div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-xl-2">
                <div class="card border rounded-3 shadow-xs p-3 h-100 bg-white">
                    <div class="text-muted small fw-semibold text-uppercase tracking-wider">Downloads</div>
                    <div class="h3 fw-bold text-dark my-1"><?= number_format($metrics['total_documents'] ?? 0) ?></div>
                    <div class="small text-muted">PDFs / Firmware</div>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- TAB NAVIGATION & QUICK ACTION BAR -->
        <!-- ======================================================== -->
        <div class="card border rounded-3 shadow-xs mb-4">
            <div class="card-header bg-white border-bottom p-3">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <ul class="nav nav-pills gap-2" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'content' ? 'active' : '' ?>" href="<?= site_url('admin/documentation?tab=content' . ($selectedProductId ? '&product_id=' . $selectedProductId : '')) ?>">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-1"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>Articles / Content</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'products' ? 'active' : '' ?>" href="<?= site_url('admin/documentation?tab=products' . ($selectedCategoryId ? '&category_id=' . $selectedCategoryId : '')) ?>">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-1"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                <span>Products</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'hierarchy' ? 'active' : '' ?>" href="<?= site_url('admin/documentation?tab=hierarchy' . ($selectedProductId ? '&product_id=' . $selectedProductId : '')) ?>">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-1"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                <span>Hierarchy Explorer</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'categories' ? 'active' : '' ?>" href="<?= site_url('admin/documentation?tab=categories' . ($selectedProductId ? '&product_id=' . $selectedProductId : '')) ?>">
                                <span>Categories</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'subcategories' ? 'active' : '' ?>" href="<?= site_url('admin/documentation?tab=subcategories' . ($selectedProductId ? '&product_id=' . $selectedProductId : '')) ?>">
                                <span>Subcategories</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'media' ? 'active' : '' ?>" href="<?= site_url('admin/documentation?tab=media') ?>">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-1"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                <span>Media & Images</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'downloads' ? 'active' : '' ?>" href="<?= site_url('admin/documentation?tab=downloads' . ($selectedProductId ? '&product_id=' . $selectedProductId : '')) ?>">
                                <span>Downloads</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'bulk-import' ? 'active' : '' ?>" href="<?= site_url('admin/documentation?tab=bulk-import') ?>">
                                <span>Bulk CSV Import</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab === 'release-notes' ? 'active' : '' ?>" href="<?= site_url('admin/documentation?tab=release-notes') ?>">
                                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-1"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                <span>Release Notes</span>
                            </a>
                        </li>
                    </ul>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <?php if ($tab === 'products'): ?>
                            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" data-bs-toggle="modal" data-bs-target="#modalAddProduct">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>Add Product</span>
                            </button>
                        <?php elseif ($tab === 'content' || $tab === 'hierarchy'): ?>
                            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" onclick="openNewArticleModal()">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>Create New Article</span>
                            </button>
                        <?php elseif ($tab === 'categories'): ?>
                            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" data-bs-toggle="modal" data-bs-target="#modalAddCategory">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>New Category</span>
                            </button>
                        <?php elseif ($tab === 'subcategories'): ?>
                            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" data-bs-toggle="modal" data-bs-target="#modalAddSubcategory">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>New Subcategory</span>
                            </button>
                        <?php elseif ($tab === 'downloads'): ?>
                            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" data-bs-toggle="modal" data-bs-target="#modalAddDocument">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>Add Document</span>
                            </button>
                            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBulkUploadDocuments">
                                <span>Bulk Upload</span>
                            </button>
                        <?php elseif ($tab === 'release-notes'): ?>
                            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" onclick="openNewReleaseNoteModal()">
                                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                <span>New Release Note</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ======================================================== -->
                <!-- FILTER TOOLBAR (For Articles, Categories, Subcategories) -->
                <!-- ======================================================== -->
                <?php if ($tab === 'content'): ?>
                    <div class="mt-3 pt-3 border-top">
                        <div class="row g-2 align-items-center">
                            <div class="col-12 col-md-4">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                                    </span>
                                    <input type="search" id="filter_search_input" class="form-control border-start-0" placeholder="Search articles by title or keyword..." value="<?= esc($search) ?>">
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <select id="filter_product_select" class="form-select form-select-sm">
                                    <option value="">-- All Hardware Products --</option>
                                    <?php foreach ($products as $p): ?>
                                        <option value="<?= esc($p['id']) ?>" <?= $selectedProductId === (int) $p['id'] ? 'selected' : '' ?>>
                                            <?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <select id="filter_category_select" class="form-select form-select-sm">
                                    <option value="">-- All Categories --</option>
                                    <?php if (!empty($tabData['filterCategories'])): ?>
                                        <?php foreach ($tabData['filterCategories'] as $c): ?>
                                            <option value="<?= esc($c['id']) ?>" <?= $selectedCategoryId === (int) $c['id'] ? 'selected' : '' ?>>
                                                <?= esc($c['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-2 text-md-end d-flex align-items-center justify-content-between justify-content-md-end gap-1">
                                <button type="button" id="btnToggleMoreFilters" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1" onclick="toggleMoreFilters()">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                                    <span>More Filters</span>
                                </button>
                                <span id="filtered_articles_count" class="badge bg-light text-dark border px-2 py-1 small" title="Total matching documentation groups">
                                    <?= count($tabData['groups'] ?? []) ?> Groups
                                </span>
                            </div>
                        </div>

                        <!-- Collapsible Advanced Filters -->
                        <div id="more_filters_container" class="row g-2 align-items-center mt-2 pt-2 border-top bg-light p-2 rounded-2" style="display: none;">
                            <div class="col-6 col-md-4">
                                <label class="small text-muted mb-1 d-block">Subcategory / Topic:</label>
                                <select id="filter_subcategory_select" class="form-select form-select-sm">
                                    <option value="">-- All Subcategories --</option>
                                    <?php if (!empty($tabData['filterSubcategories'])): ?>
                                        <?php foreach ($tabData['filterSubcategories'] as $s): ?>
                                            <option value="<?= esc($s['id']) ?>" <?= $selectedSubcategoryId === (int) $s['id'] ? 'selected' : '' ?>>
                                                <?= esc($s['subcategory']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="small text-muted mb-1 d-block">Publish Status:</label>
                                <select id="filter_status_select" class="form-select form-select-sm">
                                    <option value="">-- All Statuses --</option>
                                    <option value="1" <?= (string) $selectedStatus === '1' ? 'selected' : '' ?>>Published (Visible)</option>
                                    <option value="0" <?= (string) $selectedStatus === '0' ? 'selected' : '' ?>>Draft (Hidden)</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="small text-muted mb-1 d-block">Sort Groups By:</label>
                                <select id="filter_sort_select" class="form-select form-select-sm">
                                    <option value="default" <?= ($selectedSortBy ?? 'default') === 'default' ? 'selected' : '' ?>>Default Hierarchy</option>
                                    <option value="product_asc" <?= ($selectedSortBy ?? '') === 'product' && ($selectedSortDir ?? '') === 'ASC' ? 'selected' : '' ?>>Product (A &rarr; Z)</option>
                                    <option value="product_desc" <?= ($selectedSortBy ?? '') === 'product' && ($selectedSortDir ?? '') === 'DESC' ? 'selected' : '' ?>>Product (Z &rarr; A)</option>
                                    <option value="category_asc" <?= ($selectedSortBy ?? '') === 'category' && ($selectedSortDir ?? '') === 'ASC' ? 'selected' : '' ?>>Category (A &rarr; Z)</option>
                                    <option value="category_desc" <?= ($selectedSortBy ?? '') === 'category' && ($selectedSortDir ?? '') === 'DESC' ? 'selected' : '' ?>>Category (Z &rarr; A)</option>
                                    <option value="sections_desc" <?= ($selectedSortBy ?? '') === 'sections' && ($selectedSortDir ?? '') === 'DESC' ? 'selected' : '' ?>>Sections &darr; (High to Low)</option>
                                    <option value="sections_asc" <?= ($selectedSortBy ?? '') === 'sections' && ($selectedSortDir ?? '') === 'ASC' ? 'selected' : '' ?>>Sections &uarr; (Low to High)</option>
                                    <option value="date_desc" <?= ($selectedSortBy ?? '') === 'date' && ($selectedSortDir ?? '') === 'DESC' ? 'selected' : '' ?>>Recently Updated</option>
                                </select>
                            </div>
                            <div class="col-6 col-md-2 text-end pt-3">
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-3 w-100" onclick="resetArticleFilters()">
                                    Reset Filters
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ======================================================== -->
            <!-- TAB CONTENT PANELS -->
            <!-- ======================================================== -->
            <div class="card-body p-0">
                <!-- TAB 1: ARTICLES LIST (Grouped by Product + Main Category) -->
                <?php if ($tab === 'content'): ?>
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="cursor: pointer; min-width: 180px;" onclick="changeSortColumn('product')" title="Click to sort by Product">
                                        <span>Product Name</span>
                                    </th>
                                    <th style="cursor: pointer; min-width: 160px;" onclick="changeSortColumn('category')" title="Click to sort by Main Category">
                                        <span>Main Category</span>
                                    </th>
                                    <th style="cursor: pointer; width: 160px;" onclick="changeSortColumn('sections')" title="Click to sort by Sections Count">
                                        <span>Subcategories / Sections</span>
                                    </th>
                                    <th style="cursor: pointer; width: 200px;" onclick="changeSortColumn('status')" title="Click to sort by Status Summary">
                                        <span>Content Status</span>
                                    </th>
                                    <th style="cursor: pointer; width: 140px;" onclick="changeSortColumn('date')" title="Click to sort by Last Updated">
                                        <span>Last Updated</span>
                                    </th>
                                    <th class="text-end" style="width: 170px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="articles_table_body">
                                <?php if (empty($tabData['groups'])): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <p class="mb-1">No documentation groups found matching the current filters.</p>
                                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="openNewArticleModal()">
                                                Create First Article
                                            </button>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($tabData['groups'] as $group): ?>
                                        <?php 
                                            $pId = (int) $group['pid'];
                                            $cId = (int) $group['wiki_category'];
                                            $totalSec = (int) $group['total_sections'];
                                            $pubCount = (int) $group['published_count'];
                                            $draftCount = (int) $group['draft_count'];
                                            $updatedTime = !empty($group['last_updated']) ? strtotime($group['last_updated']) : null;
                                            $formattedDate = $updatedTime ? date('M j, Y', $updatedTime) : (!empty($group['last_updated']) ? esc($group['last_updated']) : '—');
                                        ?>
                                        <tr id="group_row_<?= $pId ?>_<?= $cId ?>">
                                            <td>
                                                <div class="fw-bold text-dark"><?= esc($group['product_name']) ?></div>
                                                <?php if (!empty($group['product_title'])): ?>
                                                    <div class="smaller text-muted"><?= esc($group['product_title']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border px-2 py-1 fw-semibold">
                                                    <?= esc($group['category_name']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button type="button" 
                                                        class="btn btn-sm btn-outline-primary fw-semibold px-2 py-1 section-count-btn d-inline-flex align-items-center gap-1"
                                                        onclick="openGroupArticlesModal(<?= $pId ?>, <?= $cId ?>)"
                                                        title="Click to view all <?= $totalSec ?> sections in this group">
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                                    <span><?= $totalSec ?> <?= $totalSec === 1 ? 'Section' : 'Sections' ?></span>
                                                </button>
                                                <?php if ((int)$group['total_subcategories'] > 0): ?>
                                                    <div class="smaller text-muted mt-1"><?= (int)$group['total_subcategories'] ?> <?= (int)$group['total_subcategories'] === 1 ? 'topic' : 'topics' ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center flex-wrap gap-1">
                                                    <?php if ($pubCount > 0): ?>
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                            <?= $pubCount ?> Published
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($pubCount > 0 && $draftCount > 0): ?>
                                                        <span class="text-muted small">&middot;</span>
                                                    <?php endif; ?>
                                                    <?php if ($draftCount > 0): ?>
                                                        <span class="badge bg-secondary-subtle text-secondary border">
                                                            <?= $draftCount ?> Draft
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($pubCount === 0 && $draftCount === 0): ?>
                                                        <span class="badge bg-light text-muted border">0 Articles</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="small text-muted font-monospace"><?= $formattedDate ?></span>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button" 
                                                            class="btn btn-outline-primary btn-sm py-1 px-2" 
                                                            onclick="openGroupArticlesModal(<?= $pId ?>, <?= $cId ?>)" 
                                                            title="Manage / Edit Articles">
                                                        <?= $totalSec === 1 ? 'Edit / View' : 'Manage' ?>
                                                    </button>
                                                    <div class="dropdown d-inline-block">
                                                        <button class="btn btn-outline-secondary btn-sm py-1 px-2 dropdown-toggle dropdown-toggle-no-caret" 
                                                                type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More Options">
                                                            <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M9.5 13a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z"/></svg>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm small">
                                                            <li>
                                                                <button class="dropdown-item" type="button" onclick="openGroupArticlesModal(<?= $pId ?>, <?= $cId ?>)">
                                                                    View All <?= $totalSec ?> Sections
                                                                </button>
                                                            </li>
                                                            <li>
                                                                <button class="dropdown-item" type="button" onclick="openNewArticleModal(<?= $pId ?>, <?= $cId ?>)">
                                                                    + Add Section to Group
                                                                </button>
                                                            </li>
                                                            <?php if ($totalSec === 1): ?>
                                                                <li>
                                                                    <button class="dropdown-item" type="button" onclick="cloneSingleArticleFromGroup(<?= $pId ?>, <?= $cId ?>)">
                                                                        Clone / Duplicate Article
                                                                    </button>
                                                                </li>
                                                            <?php endif; ?>
                                                            <li><hr class="dropdown-divider my-1"></li>
                                                            <li>
                                                                <a class="dropdown-item" href="<?= site_url('product/' . $pId . '/documentation/' . $cId) ?>" target="_blank">
                                                                    View in Portal Reader &nearr;
                                                                </a>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <!-- TAB 2: HARDWARE PRODUCTS -->
                <?php elseif ($tab === 'products'): ?>
                    <div class="p-3 border-bottom bg-light">
                        <form method="get" action="<?= site_url('admin/documentation') ?>" class="row g-2 align-items-center">
                            <input type="hidden" name="tab" value="products">
                            <div class="col-12 col-md-4 col-lg-3">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white"><svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg></span>
                                    <input type="text" name="search" class="form-control" placeholder="Search code, title, tech..." value="<?= esc($search) ?>">
                                </div>
                            </div>
                            <div class="col-6 col-md-3 col-lg-3">
                                <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="">-- All Product Categories --</option>
                                    <?php foreach ($productCategories as $cat): ?>
                                        <option value="<?= esc($cat['id']) ?>" <?= (int)$selectedCategoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                                            <?= esc($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6 col-md-3 col-lg-2">
                                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                    <option value="" <?= $selectedStatus === '' ? 'selected' : '' ?>>-- All Statuses --</option>
                                    <option value="1" <?= $selectedStatus === '1' ? 'selected' : '' ?>>Active</option>
                                    <option value="0" <?= $selectedStatus === '0' ? 'selected' : '' ?>>Disabled</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-2 col-lg-2 d-flex gap-2">
                                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                                <?php if ($search !== '' || $selectedCategoryId > 0 || $selectedStatus !== ''): ?>
                                    <a href="<?= site_url('admin/documentation?tab=products') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="products_table">
                            <thead class="table-light text-nowrap">
                                <tr>
                                    <th style="width: 60px;">#ID</th>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Technology / Type</th>
                                    <th class="text-center" style="width: 80px;">Order</th>
                                    <th>Wiki Status</th>
                                    <th>Documents</th>
                                    <th class="text-center" style="width: 90px;">Status</th>
                                    <th class="text-end" style="width: 170px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="products_tbody">
                                <tr id="no_products_row" style="display: <?= empty($tabData['productsList']) ? 'table-row' : 'none' ?>;">
                                    <td colspan="9" class="text-center py-4 text-muted">No products found matching the criteria.</td>
                                </tr>
                                <?php if (!empty($tabData['productsList'])): ?>
                                    <?php foreach ($tabData['productsList'] as $prod): ?>
                                        <tr id="product_row_<?= (int) $prod['id'] ?>">
                                            <td><span class="badge bg-light text-dark border">#<?= (int) $prod['id'] ?></span></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <?php
                                                    $imgPath = !empty($prod['image']) && is_file(FCPATH . 'assets/images/' . $prod['image']) 
                                                        ? base_url('assets/images/' . $prod['image']) 
                                                        : base_url('assets/images/default.png');
                                                    ?>
                                                    <img src="<?= esc($imgPath) ?>" alt="<?= esc($prod['pro_name']) ?>" class="rounded border p-1 bg-white" style="width: 42px; height: 42px; object-fit: contain;">
                                                    <div>
                                                        <div class="fw-bold text-dark"><?= esc($prod['pro_name']) ?></div>
                                                        <div class="text-muted small"><?= esc($prod['title']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border"><?= esc($prod['category_name'] ?: 'Unassigned') ?></span>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= esc($prod['pro_tech'] ?: 'Telematics') ?></span>
                                                <span class="badge bg-secondary-subtle text-secondary"><?= esc($prod['type'] ?: 'Hardware') ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="small font-monospace"><?= esc($prod['position'] ?: '-') ?></span>
                                            </td>
                                            <td>
                                                <?php if ((int) $prod['published_wiki_count'] > 0): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1">
                                                        <svg width="12" height="12" fill="currentColor" viewBox="0 0 16 16"><path d="M10.97 4.97a.75.75 0 0 1 1.07 1.05l-3.99 4.99a.75.75 0 0 1-1.08.02L4.324 8.384a.75.75 0 1 1 1.06-1.06l2.094 2.093 3.473-4.425a.267.267 0 0 1 .02-.022z"/></svg>
                                                        Published (<?= (int) $prod['published_wiki_count'] ?>)
                                                    </span>
                                                <?php elseif ((int) $prod['draft_wiki_count'] > 0): ?>
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">
                                                        Draft Only (<?= (int) $prod['draft_wiki_count'] ?>)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border">No Wiki (Hidden)</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ((int) $prod['doc_count'] > 0): ?>
                                                    <a href="<?= site_url('admin/documentation?tab=downloads&product_id=' . $prod['id']) ?>" class="badge bg-info-subtle text-info border border-info-subtle text-decoration-none">
                                                        <?= (int) $prod['doc_count'] ?> File(s)
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border">0 Files</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-sm <?= (int) $prod['status'] === 1 ? 'btn-success' : 'btn-secondary' ?> py-0 px-2 rounded-pill status-toggle-btn" onclick="toggleProductStatus(<?= (int) $prod['id'] ?>, this)">
                                                    <?= (int) $prod['status'] === 1 ? 'Active' : 'Disabled' ?>
                                                </button>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" onclick="loadEditProduct(<?= (int) $prod['id'] ?>)">Edit</button>
                                                <a href="<?= site_url('admin/documentation?tab=content&product_id=' . $prod['id']) ?>" class="btn btn-outline-secondary btn-sm py-1 px-2" title="Manage Wiki Articles">Wiki</a>
                                                <a href="<?= site_url('admin/documentation?tab=downloads&product_id=' . $prod['id']) ?>" class="btn btn-outline-info btn-sm py-1 px-2" title="Manage Documents">Docs</a>
                                                <form method="post" action="<?= site_url('admin/documentation/delete-product') ?>" class="d-inline admin-delete-form" data-delete-type="product" data-delete-id="<?= esc($prod['id']) ?>" onsubmit="return handleAdminItemDelete(event, this, 'product', <?= esc($prod['id']) ?>, <?= esc(json_encode($prod['pro_name']), 'attr') ?>);">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= esc($prod['id']) ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <!-- TAB 2: HIERARCHY EXPLORER -->
                <?php elseif ($tab === 'hierarchy'): ?>
                    <div class="p-4">
                        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                            <div>
                                <h5 class="fw-bold text-dark mb-1">Documentation Hierarchy Explorer</h5>
                                <p class="text-muted small mb-0">Browse your knowledge base hierarchically: Product &rarr; Category &rarr; Subcategory. Click "Add Article" on any branch to create a pre-linked article instantly.</p>
                            </div>
                            <form method="get" action="<?= site_url('admin/documentation') ?>" class="d-flex align-items-center gap-2">
                                <input type="hidden" name="tab" value="hierarchy">
                                <select name="product_id" class="form-select form-select-sm" onchange="this.form.submit()" style="min-width: 220px;">
                                    <option value="">-- Showing Top Products --</option>
                                    <?php foreach ($products as $p): ?>
                                        <option value="<?= esc($p['id']) ?>" <?= $selectedProductId === (int) $p['id'] ? 'selected' : '' ?>>
                                            <?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </div>

                        <div class="accordion" id="hierarchyAccordion">
                            <?php 
                            $displayProducts = $selectedProductId > 0 
                                ? array_filter($products, fn($p) => (int)$p['id'] === $selectedProductId)
                                : array_slice($products, 0, 15);
                            ?>
                            <?php foreach ($displayProducts as $prod): ?>
                                <div class="accordion-item mb-2 border rounded-3 overflow-hidden shadow-xs">
                                    <h2 class="accordion-header" id="heading_prod_<?= esc($prod['id']) ?>">
                                        <button class="accordion-button collapsed py-3 bg-light fw-bold text-dark" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_prod_<?= esc($prod['id']) ?>">
                                            <div class="d-flex align-items-center justify-content-between w-100 me-3">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="badge bg-primary text-white"><?= esc($prod['pro_name']) ?></span>
                                                    <span><?= esc($prod['title']) ?></span>
                                                </div>
                                                <div class="small text-muted fw-normal">
                                                    <?= isset($subsByProdCat[$prod['id']]) ? count($subsByProdCat[$prod['id']]) . ' active categories' : 'No categories configured' ?>
                                                </div>
                                            </div>
                                        </button>
                                    </h2>
                                    <div id="collapse_prod_<?= esc($prod['id']) ?>" class="accordion-collapse collapse" data-bs-parent="#hierarchyAccordion">
                                        <div class="accordion-body p-3 bg-white">
                                            <?php if (empty($subsByProdCat[$prod['id']])): ?>
                                                <p class="text-muted small fst-italic mb-2">No subcategories mapped yet for this product.</p>
                                                <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalAddSubcategory">
                                                    + Add First Subcategory for <?= esc($prod['pro_name']) ?>
                                                </button>
                                            <?php else: ?>
                                                <div class="row g-3">
                                                    <?php foreach ($subsByProdCat[$prod['id']] as $catId => $subList): ?>
                                                        <?php 
                                                        $catName = 'Category #' . $catId;
                                                        foreach ($tabData['categories'] as $c) {
                                                            if ((int)$c['id'] === (int)$catId) {
                                                                $catName = $c['name'];
                                                                break;
                                                            }
                                                        }
                                                        ?>
                                                        <div class="col-md-6 col-lg-4">
                                                            <div class="p-3 border rounded-3 bg-light h-100">
                                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                                    <div class="fw-bold text-dark small text-uppercase tracking-wider"><?= esc($catName) ?></div>
                                                                    <span class="badge bg-white text-secondary border"><?= count($subList) ?> topics</span>
                                                                </div>
                                                                <ul class="list-unstyled mb-0 small">
                                                                    <?php foreach ($subList as $sub): ?>
                                                                        <li class="d-flex align-items-center justify-content-between py-1 border-top">
                                                                            <span class="text-dark"><?= esc($sub['subcategory']) ?></span>
                                                                            <button type="button" class="btn btn-sm btn-link p-0 text-primary text-decoration-none fw-semibold" onclick="openNewArticleModal(<?= esc($prod['id']) ?>, <?= esc($catId) ?>, <?= esc($sub['id']) ?>)">
                                                                                + Add Article
                                                                            </button>
                                                                        </li>
                                                                    <?php endforeach; ?>
                                                                </ul>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                <!-- TAB 3: CATEGORIES LIST -->
                <?php elseif ($tab === 'categories'): ?>
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">#ID</th>
                                    <th>Category Name</th>
                                    <th>Slug</th>
                                    <th style="width: 90px;">Sort Order</th>
                                    <th style="width: 100px;">Status</th>
                                    <th class="text-end" style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="categories_tbody">
                                <tr id="no_categories_row" style="display: <?= empty($tabData['categories']) ? 'table-row' : 'none' ?>;">
                                    <td colspan="6" class="text-center py-4 text-muted">No categories found.</td>
                                </tr>
                                <?php if (!empty($tabData['categories'])): ?>
                                    <?php foreach ($tabData['categories'] as $cat): ?>
                                        <tr id="category_row_<?= (int) $cat['id'] ?>">
                                            <td><span class="badge bg-light text-dark border">#<?= esc($cat['id']) ?></span></td>
                                            <td>
                                                <span class="fw-bold text-dark"><?= esc($cat['name']) ?></span>
                                                <?php if (!empty($cat['description'])): ?>
                                                    <div class="text-muted small"><?= esc($cat['description']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="font-monospace small text-muted"><?= esc($cat['slug']) ?></span></td>
                                            <td><?= esc($cat['sort_order']) ?></td>
                                            <td>
                                                <span class="badge <?= (int) $cat['status'] === 1 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary' ?>">
                                                    <?= (int) $cat['status'] === 1 ? 'Active' : 'Disabled' ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 me-1" onclick="editCategory(<?= esc(json_encode($cat), 'attr') ?>)">
                                                    Edit
                                                </button>
                                                <form method="post" action="<?= site_url('admin/documentation/delete-category') ?>" class="d-inline admin-delete-form" data-delete-type="category" data-delete-id="<?= esc($cat['id']) ?>" onsubmit="return handleAdminItemDelete(event, this, 'category', <?= esc($cat['id']) ?>, <?= esc(json_encode($cat['name']), 'attr') ?>);">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= esc($cat['id']) ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <!-- TAB 4: SUBCATEGORIES LIST -->
                <?php elseif ($tab === 'subcategories'): ?>
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">#ID</th>
                                    <th>Subcategory</th>
                                    <th>Product</th>
                                    <th>Category</th>
                                    <th>Slug</th>
                                    <th style="width: 90px;">Sort Order</th>
                                    <th style="width: 100px;">Status</th>
                                    <th class="text-end" style="width: 150px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="subcategories_tbody">
                                <tr id="no_subcategories_row" style="display: <?= empty($tabData['subcategories']) ? 'table-row' : 'none' ?>;">
                                    <td colspan="8" class="text-center py-4 text-muted">No subcategories found.</td>
                                </tr>
                                <?php if (!empty($tabData['subcategories'])): ?>
                                    <?php foreach ($tabData['subcategories'] as $sub): ?>
                                        <tr id="subcategory_row_<?= (int) $sub['id'] ?>">
                                            <td><span class="badge bg-light text-dark border">#<?= esc($sub['id']) ?></span></td>
                                            <td>
                                                <span class="fw-bold text-dark"><?= esc($sub['subcategory']) ?></span>
                                                <?php if (!empty($sub['description'])): ?>
                                                    <div class="text-muted small"><?= esc($sub['description']) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= esc($sub['product_name'] ?: 'ID ' . $sub['pid']) ?></span></td>
                                            <td><span class="badge bg-light text-dark border"><?= esc($sub['category_name'] ?: 'ID ' . $sub['wiki_category']) ?></span></td>
                                            <td><span class="font-monospace small text-muted"><?= esc($sub['slug']) ?></span></td>
                                            <td><?= esc($sub['sort_order']) ?></td>
                                            <td>
                                                <span class="badge <?= (int) $sub['status'] === 1 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary' ?>">
                                                    <?= (int) $sub['status'] === 1 ? 'Active' : 'Disabled' ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 me-1" onclick="editSubcategory(<?= esc(json_encode($sub), 'attr') ?>)">
                                                    Edit
                                                </button>
                                                <form method="post" action="<?= site_url('admin/documentation/delete-subcategory') ?>" class="d-inline admin-delete-form" data-delete-type="subcategory" data-delete-id="<?= esc($sub['id']) ?>" onsubmit="return handleAdminItemDelete(event, this, 'subcategory', <?= esc($sub['id']) ?>, <?= esc(json_encode($sub['subcategory']), 'attr') ?>);">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= esc($sub['id']) ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <!-- TAB 5: MEDIA & IMAGES MANAGEMENT (Section 23) -->
                <?php elseif ($tab === 'media'): ?>
                    <div class="p-4">
                        <div class="alert alert-info border-info-subtle bg-info-subtle bg-opacity-10 mb-4">
                            <h6 class="fw-bold text-dark mb-1">Image Security & Management Guidelines</h6>
                            <p class="small text-muted mb-0">Uploads are strictly validated server-side (JPG, PNG, WEBP only, MIME verification via finfo, binary image integrity checks, dimension limits max 4000px, path traversal protection). Existing hardware images remain intact.</p>
                        </div>

                        <div class="row g-4">
                            <!-- Product Image Upload Card -->
                            <div class="col-lg-6">
                                <div class="card border rounded-3 p-4 h-100 bg-white shadow-xs">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <div class="bg-primary-subtle text-primary p-2 rounded-2">
                                            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        </div>
                                        <div>
                                            <h5 class="fw-bold text-dark mb-0">Product Image Management</h5>
                                            <p class="text-muted small mb-0">Updates <code>products.image</code> safely without breaking existing links.</p>
                                        </div>
                                    </div>

                                    <form action="<?= site_url('admin/documentation/upload-product-image') ?>" method="post" enctype="multipart/form-data" onsubmit="return handleProductImageUpload(this)">
                                        <?= csrf_field() ?>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Select Hardware Product *:</label>
                                            <select name="product_id" class="form-select" required onchange="updateProductImagePreview(this)">
                                                <option value="">-- Choose Product --</option>
                                                <?php foreach ($products as $p): ?>
                                                    <option value="<?= esc($p['id']) ?>" data-img="<?= esc($p['image'] ? base_url('assets/images/products/' . $p['image']) : '') ?>">
                                                        <?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="text-center my-3 p-3 bg-light rounded-2 border">
                                            <img id="selected_product_preview" src="<?= base_url('assets/images/default.png') ?>" alt="Product preview" class="img-fluid rounded border bg-white shadow-xs" style="max-height: 140px; object-fit: contain;">
                                            <div class="small text-muted mt-2">Current Product Image</div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">New Image File (JPG, PNG, WEBP, max 5MB) *:</label>
                                            <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                                        </div>

                                        <button type="submit" class="btn btn-primary w-100 shadow-xs">
                                            Upload & Update Product Image
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Product Category Image Upload Card -->
                            <div class="col-lg-6">
                                <div class="card border rounded-3 p-4 h-100 bg-white shadow-xs">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <div class="bg-success-subtle text-success p-2 rounded-2">
                                            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                        </div>
                                        <div>
                                            <h5 class="fw-bold text-dark mb-0">Product Category Image Management</h5>
                                            <p class="text-muted small mb-0">Updates <code>product_categories.features_img</code> stored in <code>product_category/</code>.</p>
                                        </div>
                                    </div>

                                    <form action="<?= site_url('admin/documentation/upload-category-image') ?>" method="post" enctype="multipart/form-data" onsubmit="return handleCategoryImageUpload(this)">
                                        <?= csrf_field() ?>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Select Product Category *:</label>
                                            <select name="category_id" class="form-select" required onchange="updateCategoryImagePreview(this)">
                                                <option value="">-- Choose Category --</option>
                                                <?php foreach ($productCategories as $pc): ?>
                                                    <option value="<?= esc($pc['id']) ?>" data-img="<?= esc($pc['features_img'] ? base_url('assets/images/product_category/' . $pc['features_img']) : '') ?>">
                                                        <?= esc($pc['category_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <div class="text-center my-3 p-3 bg-light rounded-2 border">
                                            <img id="selected_category_preview" src="<?= base_url('assets/images/default.png') ?>" alt="Category preview" class="img-fluid rounded border bg-white shadow-xs" style="max-height: 140px; object-fit: contain;">
                                            <div class="small text-muted mt-2">Current Category Feature Image</div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">New Category Image (JPG, PNG, WEBP, max 5MB) *:</label>
                                            <input type="file" name="image" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                                        </div>

                                        <button type="submit" class="btn btn-success w-100 shadow-xs">
                                            Upload & Update Category Image
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- TAB 6: DOWNLOADS (Preserved) -->
                <?php elseif ($tab === 'downloads'): ?>
                    <div class="table-responsive">
                        <table class="table admin-table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 70px;">#ID</th>
                                    <th>Document Title</th>
                                    <th>Product</th>
                                    <th>Type</th>
                                    <th>File Name</th>
                                    <th>Size</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody id="documents_tbody">
                                <tr id="no_documents_row" style="display: <?= empty($tabData['documents']) ? 'table-row' : 'none' ?>;">
                                    <td colspan="8" class="text-center py-4 text-muted">No documents found.</td>
                                </tr>
                                <?php if (!empty($tabData['documents'])): ?>
                                    <?php foreach ($tabData['documents'] as $doc): ?>
                                        <tr id="document_row_<?= (int) $doc['id'] ?>">
                                            <td><span class="badge bg-light text-dark border">#<?= esc($doc['id']) ?></span></td>
                                            <td>
                                                <span class="fw-bold text-dark"><?= esc($doc['title']) ?></span>
                                                <div class="text-muted small">v<?= esc($doc['version'] ?: '1.0') ?></div>
                                            </td>
                                            <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle"><?= esc($doc['product_name'] ?: 'ID ' . $doc['product_id']) ?></span></td>
                                            <td><span class="badge bg-light text-dark border"><?= esc($docTypes[$doc['doc_type']] ?? $doc['doc_type']) ?></span></td>
                                            <td><span class="font-monospace small text-muted"><?= esc($doc['file_name']) ?></span></td>
                                            <td><?= number_format($doc['file_size'] / 1048576, 2) ?> MB</td>
                                            <td>
                                                <button type="button" class="btn btn-sm <?= (int) $doc['status'] === 1 ? 'btn-success' : 'btn-secondary' ?> py-0 px-2 rounded-pill status-toggle-btn" onclick="toggleDocumentStatus(<?= (int) $doc['id'] ?>, this)">
                                                    <?= (int) $doc['status'] === 1 ? 'Active' : 'Disabled' ?>
                                                </button>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 me-1" onclick="loadEditDocument(<?= (int) $doc['id'] ?>)">Edit</button>
                                                <a href="<?= site_url('documentation/download/' . $doc['id']) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2 me-1" target="_blank">Test Download</a>
                                                <form method="post" action="<?= site_url('admin/documentation/delete-document') ?>" class="d-inline admin-delete-form" data-delete-type="document" data-delete-id="<?= esc($doc['id']) ?>" onsubmit="return handleAdminItemDelete(event, this, 'document', <?= esc($doc['id']) ?>, <?= esc(json_encode($doc['title']), 'attr') ?>);">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="id" value="<?= esc($doc['id']) ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                <!-- TAB 7: BULK CSV IMPORT -->
                <?php elseif ($tab === 'bulk-import'): ?>
                    <div class="p-4">
                        <div class="row g-4">
                            <div class="col-lg-5">
                                <div class="card p-4 border bg-light h-100 rounded-3">
                                    <h5 class="fw-bold text-dark mb-2">Step 1: Upload CSV Content File</h5>
                                    <p class="text-muted small mb-3">Upload a CSV file containing categories, subcategories, and articles in bulk. The importer validates products, checks duplicates, and previews rows before database insertion.</p>
                                    
                                    <form method="post" action="<?= site_url('admin/documentation/preview-csv') ?>" enctype="multipart/form-data">
                                        <?= csrf_field() ?>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold small">Select CSV File (.csv):</label>
                                            <input type="file" name="csv_file" accept=".csv" class="form-control" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary w-100 mb-2">
                                            Analyze & Preview CSV
                                        </button>
                                        <a href="<?= site_url('admin/documentation/download-template') ?>" class="btn btn-outline-secondary btn-sm w-100">
                                            Download CSV Template File
                                        </a>
                                    </form>
                                </div>
                            </div>
                            <div class="col-lg-7">
                                <?php $preview = $tabData['previewData'] ?? null; ?>
                                <?php if ($preview): ?>
                                    <div class="card p-4 border rounded-3">
                                        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                                            <h6 class="fw-bold text-dark mb-0">CSV Validation Analysis</h6>
                                            <div class="d-flex gap-2">
                                                <span class="badge bg-success-subtle text-success border border-success-subtle"><?= (int) $preview['valid_count'] ?> Valid</span>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><?= (int) $preview['invalid_count'] ?> Errors</span>
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle"><?= (int) $preview['duplicate_count'] ?> Duplicates</span>
                                            </div>
                                        </div>

                                        <?php if (!empty($preview['invalid_rows'])): ?>
                                            <div class="alert alert-danger py-2 px-3 small mb-3">
                                                <strong>Errors detected in <?= count($preview['invalid_rows']) ?> row(s):</strong>
                                                <ul class="mb-0 ps-3 mt-1">
                                                    <?php foreach (array_slice($preview['invalid_rows'], 0, 5) as $inv): ?>
                                                        <li>Row <?= (int) ($inv['row'] ?? 0) ?>: <?= esc($inv['reason'] ?? 'Invalid data') ?></li>
                                                    <?php endforeach; ?>
                                                    <?php if (count($preview['invalid_rows']) > 5): ?>
                                                        <li class="text-muted">...and <?= count($preview['invalid_rows']) - 5 ?> more</li>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($preview['duplicate_rows'])): ?>
                                            <div class="alert alert-warning py-2 px-3 small mb-3">
                                                <strong>Duplicates skipped in <?= count($preview['duplicate_rows']) ?> row(s):</strong>
                                                <ul class="mb-0 ps-3 mt-1">
                                                    <?php foreach (array_slice($preview['duplicate_rows'], 0, 5) as $dup): ?>
                                                        <li>Row <?= (int) ($dup['row'] ?? 0) ?>: <?= esc($dup['reason'] ?? 'Duplicate entry') ?></li>
                                                    <?php endforeach; ?>
                                                    <?php if (count($preview['duplicate_rows']) > 5): ?>
                                                        <li class="text-muted">...and <?= count($preview['duplicate_rows']) - 5 ?> more</li>
                                                    <?php endif; ?>
                                                </ul>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (!empty($preview['valid_rows'])): ?>
                                            <div class="table-responsive mb-3 border rounded" style="max-height: 220px;">
                                                <table class="table table-sm table-hover mb-0" style="font-size: 0.8rem;">
                                                    <thead class="table-light sticky-top">
                                                        <tr>
                                                            <th>Product</th>
                                                            <th>Category</th>
                                                            <th>Subcategory</th>
                                                            <th>Title</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($preview['valid_rows'] as $vr): ?>
                                                            <tr>
                                                                <td><?= esc($vr['product_name'] ?? $vr['product_id'] ?? '') ?></td>
                                                                <td><?= esc($vr['category_name'] ?? '') ?></td>
                                                                <td><?= esc($vr['subcategory_name'] ?? '') ?></td>
                                                                <td class="fw-semibold"><?= esc($vr['title'] ?? '') ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        <?php endif; ?>

                                        <div class="d-flex align-items-center gap-2 mt-2">
                                            <?php if ((int) $preview['valid_count'] > 0): ?>
                                                <form method="post" action="<?= site_url('admin/documentation/bulk-import/execute') ?>" onsubmit="return confirm('Import <?= (int) $preview['valid_count'] ?> valid article(s) into documentation library?');" class="flex-grow-1">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-success w-100 d-inline-flex align-items-center justify-content-center gap-2">
                                                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                                        <span>Confirm & Import <?= (int) $preview['valid_count'] ?> Articles</span>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="<?= site_url('admin/documentation/bulk-import/clear') ?>" class="<?= ((int) $preview['valid_count'] > 0) ? '' : 'w-100' ?>">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-outline-secondary btn-sm px-3">
                                                    Clear Preview
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="card p-4 border h-100 rounded-3 d-flex align-items-center justify-content-center text-center text-muted">
                                        <p class="mb-0">Upload a CSV file on the left to run validation analysis and preview rows.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                <!-- TAB 8: RELEASE NOTES -->
                <?php elseif ($tab === 'release-notes'): ?>
                    <div class="p-3 border-bottom bg-light-subtle d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="small text-muted">
                            Manage software changelogs and version release summaries. Draft releases are hidden from public view until published.
                        </div>
                        <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" onclick="openNewReleaseNoteModal()">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>New Release Note</span>
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tableReleaseNotes">
                            <thead class="table-light text-uppercase font-monospace text-muted" style="font-size: 0.72rem;">
                                <tr>
                                    <th style="width: 110px;">Version</th>
                                    <th style="width: 130px;">Release Date</th>
                                    <th>Release Title</th>
                                    <th style="width: 110px;">Status</th>
                                    <th style="width: 130px;">Items</th>
                                    <th style="width: 190px;" class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $releases = $tabData['releaseNotes'] ?? []; ?>
                                <?php if (empty($releases)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            <div class="mb-2">No release notes currently recorded.</div>
                                            <button type="button" class="btn btn-primary btn-sm" onclick="openNewReleaseNoteModal()">Create First Release Note</button>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($releases as $rn): ?>
                                        <?php 
                                            $totalChanges = count($rn['features_list']) + count($rn['improvements_list']) + count($rn['bug_fixes_list']) + count($rn['security_updates_list']);
                                        ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-primary text-white font-monospace px-2 py-1">v<?= esc($rn['version']) ?></span>
                                            </td>
                                            <td class="small text-muted font-monospace">
                                                <?= esc(date('M d, Y', strtotime($rn['release_date']))) ?>
                                            </td>
                                            <td>
                                                <div class="fw-bold text-dark"><?= esc($rn['title']) ?></div>
                                                <?php if (!empty($rn['summary'])): ?>
                                                    <div class="text-muted smaller text-truncate" style="max-width: 480px; font-size: 0.75rem;">
                                                        <?= esc($rn['summary']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ((int)$rn['status'] === 1): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Published</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Draft</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small text-muted">
                                                <span class="badge bg-light text-dark border"><?= $totalChanges ?> items</span>
                                            </td>
                                            <td class="text-end">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" onclick="editReleaseNote(<?= esc($rn['id']) ?>)">Edit</button>
                                                    <form method="post" action="<?= site_url('admin/documentation/release-note/toggle-status') ?>" class="d-inline">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="id" value="<?= esc($rn['id']) ?>">
                                                        <button type="submit" class="btn btn-outline-secondary btn-sm py-1 px-2" title="Toggle Publish/Draft">
                                                            <?= (int)$rn['status'] === 1 ? 'Unpublish' : 'Publish' ?>
                                                        </button>
                                                    </form>
                                                    <form method="post" action="<?= site_url('admin/documentation/release-note/delete') ?>" class="d-inline" onsubmit="return confirm('Are you sure you want to delete release note <?= esc($rn['version'], 'js') ?>?');">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="id" value="<?= esc($rn['id']) ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- ======================================================== -->
<!-- MODAL: ADD / EDIT ARTICLE (Rich Documentation Editor) -->
<!-- ======================================================== -->
<div class="modal fade" id="modalAddContent" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form method="post" action="<?= site_url('admin/documentation/save-content') ?>" class="modal-content shadow-lg" onsubmit="syncEditorContent()" id="formArticleContent">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="con_id" value="">
            <div class="modal-header bg-white border-bottom">
                <div>
                    <h5 class="modal-title fw-bold text-dark" id="conModalTitle">Create Documentation Article</h5>
                    <p class="text-muted small mb-0">Use the visual editor below to craft professional product documentation.</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-info btn-sm" onclick="previewDraftFromEditor()">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="me-1"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Preview Draft</span>
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="handleModalAddContentClose()"></button>
                </div>
            </div>

            <!-- Workflow Mode Selector (Single Article vs Multi-Section Guide) -->
            <div class="px-4 pt-3 pb-0" id="article_creation_mode_bar">
                <div class="p-2 px-3 bg-light rounded-3 border d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <div>
                        <span class="small fw-bold text-dark d-block">Creation Workflow:</span>
                        <span class="smaller text-muted">Select Single Article for one guide or Multi-Section Guide for multiple subcategories under this product & category.</span>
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
                <!-- Shared Dependent Hierarchy Pickers -->
                <div class="row g-3 mb-3 p-3 bg-light rounded-3 border">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark mb-1">Hardware Product *:</label>
                        <select name="pid" id="con_pid" class="form-select form-select-sm" required onchange="onAdminProductChanged(this.value)">
                            <option value="">-- Select Product --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= esc($p['id']) ?>"><?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-semibold text-dark mb-0">Documentation Category *:</label>
                            <button type="button" class="btn btn-link btn-xs p-0 text-decoration-none fw-semibold" style="font-size: 0.78rem;" onclick="openInlineAddCategory()">
                                + Add Category
                            </button>
                        </div>
                        <select name="wiki_category" id="con_category_select" class="form-select form-select-sm" required onchange="onAdminCategoryChanged(this.value)">
                            <option value="">-- Select Product First --</option>
                        </select>
                    </div>
                    <div class="col-md-4" id="con_single_subcategory_col">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label small fw-semibold text-dark mb-0">Subcategory / Topic *:</label>
                            <button type="button" class="btn btn-link btn-xs p-0 text-decoration-none fw-semibold" style="font-size: 0.78rem;" onclick="openInlineAddSubcategory('con_subcategory_select')">
                                + Add Subcategory
                            </button>
                        </div>
                        <select name="wiki_subcategory" id="con_subcategory_select" class="form-select form-select-sm">
                            <option value="">-- Select Category First --</option>
                        </select>
                    </div>
                </div>

                <!-- ======================================================== -->
                <!-- SINGLE ARTICLE FORM FIELDS -->
                <!-- ======================================================== -->
                <div id="con_single_article_fields">
                    <!-- Article Metadata -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-7">
                            <label class="form-label small fw-semibold text-dark">Article Title *:</label>
                            <input type="text" name="title" id="con_title" class="form-control" placeholder="e.g. Connecting Cables & Power Wiring">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold text-dark">URL Slug (Auto-generated if empty):</label>
                            <input type="text" name="slug" id="con_slug" class="form-control" placeholder="e.g. connecting-cables-and-power-wiring">
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark">Short Summary / Meta Description:</label>
                            <input type="text" name="short_description" id="con_short_desc" class="form-control" placeholder="One clear sentence explaining the purpose of this guide">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Sort Order in Navigation:</label>
                            <input type="number" name="sort_order" id="con_sort_order" class="form-control" value="1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold text-dark">Publishing Status:</label>
                            <select name="status" id="con_status" class="form-select">
                                <option value="1">Published (Visible on Wiki)</option>
                                <option value="0">Draft (Hidden from Users)</option>
                            </select>
                        </div>
                    </div>

                    <!-- RICH DOCUMENTATION EDITOR TOOLBAR & WORKSPACE -->
                    <div class="border rounded-3 overflow-hidden shadow-xs mt-3">
                        <!-- Editor Toolbar -->
                        <div class="bg-light p-2 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-1">
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="insertEditorHeading('h2')" title="Heading 2">
                                    <strong>H2</strong>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="insertEditorHeading('h3')" title="Heading 3">
                                    <strong>H3</strong>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="insertEditorHeading('p')" title="Paragraph">
                                    <small>Text</small>
                                </button>
                                <span class="border-end mx-1" style="height: 20px;"></span>

                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="execEditorCmd('bold')" title="Bold (Ctrl+B)">
                                    <strong>B</strong>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="execEditorCmd('italic')" title="Italic (Ctrl+I)">
                                    <em>I</em>
                                </button>
                                <span class="border-end mx-1" style="height: 20px;"></span>

                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="execEditorCmd('insertUnorderedList')" title="Bullet List">
                                    &bull; List
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="execEditorCmd('insertOrderedList')" title="Numbered List">
                                    1. List
                                </button>
                                <span class="border-end mx-1" style="height: 20px;"></span>

                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="insertEditorLink()" title="Insert Link">
                                    Link
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="insertEditorTable()" title="Insert Specification Table">
                                    Table
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="insertEditorCode()" title="Insert Code / Command block">
                                    Code
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="insertEditorCallout('info')" title="Insert Callout Note">
                                    Note
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2" onclick="insertEditorCallout('warning')" title="Insert Warning Box">
                                    Warning
                                </button>
                                <span class="border-end mx-1" style="height: 20px;"></span>

                                <!-- Insert Image Button with Alignment & Modal Controls -->
                                <button type="button" class="btn btn-sm btn-primary py-1 px-2 d-inline-flex align-items-center gap-1 shadow-xs" onclick="openInsertImageModal('con_visual_editor')" title="Insert image at cursor position">
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                    <span>Insert Image</span>
                                </button>
                            </div>

                            <div>
                                <button type="button" id="btnToggleEditorMode" class="btn btn-sm btn-outline-dark py-1 px-2" onclick="toggleEditorMode()" title="Toggle Visual WYSIWYG vs HTML Source code">
                                    <span>HTML Source</span>
                                </button>
                            </div>
                        </div>

                        <!-- Visual Editable Area (matches frontend wiki-article-body) -->
                        <div id="con_visual_editor" class="wiki-article-body p-4 bg-white" contenteditable="true" style="min-height: 380px; max-height: 550px; overflow-y: auto; outline: none; border-bottom: 1px solid #e2e8f0;">
                            <p>Enter documentation content...</p>
                        </div>

                        <!-- Raw HTML textarea (synced automatically) -->
                        <textarea name="discription" id="con_discription" class="form-control font-monospace small border-0 p-3" rows="16" style="display: none; border-radius: 0; outline: none;" placeholder="Documentation HTML content..."></textarea>
                    </div>
                </div>

                <!-- ======================================================== -->
                <!-- MULTI-SECTION WORKFLOW CONTAINER -->
                <!-- ======================================================== -->
                <div id="con_multi_section_container" style="display: none;">
                    <div class="alert alert-primary bg-primary-subtle border-primary-subtle py-2 px-3 mb-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="small text-dark">
                            <strong>Multi-Section Workflow:</strong> The Product and Main Category chosen above apply to all sections below. Add each subcategory section (e.g. <em>Connecting Cables</em>, <em>SIM Installation</em>, <em>Device Configuration</em>) and save all at once.
                        </div>
                        <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs" onclick="addMultiSection()">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Add Subcategory Section</span>
                        </button>
                    </div>

                    <div id="multi_sections_list" class="d-flex flex-column gap-3 mb-3">
                        <!-- Dynamically populated via JS -->
                    </div>

                    <div class="text-center p-4 border border-dashed rounded-3 bg-light mb-3" id="multi_sections_empty">
                        <p class="text-muted small mb-2">No sections added yet. Click below to add your first documentation section.</p>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addMultiSection()">
                            + Add Subcategory Section
                        </button>
                    </div>
                </div>
            </div>

            <!-- Single Article Modal Footer -->
            <div class="modal-footer bg-light border-top" id="con_single_footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal" onclick="handleModalAddContentClose()">Cancel</button>
                <button type="button" class="btn btn-outline-secondary btn-sm" onclick="saveSingleArticleDraft()">Save as Draft</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Save Article</button>
            </div>

            <!-- Multi-Section Modal Footer -->
            <div class="modal-footer bg-light border-top justify-content-between" id="con_multi_footer" style="display: none;">
                <div>
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="addMultiSection()">
                        + Add Another Section
                    </button>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal" onclick="handleModalAddContentClose()">Cancel</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnMultiSaveDraft" onclick="submitMultiSectionForm(0)">Save All as Draft</button>
                    <button type="button" class="btn btn-primary btn-sm px-4" id="btnMultiPublish" onclick="submitMultiSectionForm(1)">Publish All Sections</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: INLINE ADD CATEGORY (Section 3) -->
<!-- ======================================================== -->
<div class="modal fade" id="modalInlineCategory" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog">
        <form class="modal-content shadow-lg" onsubmit="return submitInlineCategory(this);">
            <div class="modal-header bg-white border-bottom">
                <h6 class="modal-title fw-bold text-dark">+ Add New Documentation Category</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div id="inline_cat_alert" class="alert alert-danger py-2 small mb-2" style="display: none;"></div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold text-dark mb-1">Category Name *:</label>
                    <input type="text" id="inline_cat_name" class="form-control form-control-sm" required placeholder="e.g. Setup, Troubleshooting, Pinouts">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold text-dark mb-1">Description (Optional):</label>
                    <textarea id="inline_cat_desc" class="form-control form-control-sm" rows="2" placeholder="Brief description of this category"></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light border-top p-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm" id="btnSubmitInlineCat">Save & Select Category</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: INLINE ADD SUBCATEGORY (Section 3) -->
<!-- ======================================================== -->
<div class="modal fade" id="modalInlineSubcategory" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog">
        <form class="modal-content shadow-lg" onsubmit="return submitInlineSubcategory(this);">
            <div class="modal-header bg-white border-bottom">
                <h6 class="modal-title fw-bold text-dark">+ Add New Subcategory / Section</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div id="inline_sub_alert" class="alert alert-danger py-2 small mb-2" style="display: none;"></div>
                <div class="p-2 bg-light rounded border mb-2 small text-muted">
                    <div>Product: <strong class="text-dark" id="inline_sub_prod_name">-</strong></div>
                    <div>Category: <strong class="text-dark" id="inline_sub_cat_name">-</strong></div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold text-dark mb-1">Subcategory Name *:</label>
                    <input type="text" id="inline_sub_name" class="form-control form-control-sm" required placeholder="e.g. Connecting Cables, SIM Installation">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold text-dark mb-1">Description (Optional):</label>
                    <textarea id="inline_sub_desc" class="form-control form-control-sm" rows="2" placeholder="Brief section summary"></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light border-top p-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm" id="btnSubmitInlineSub">Save & Select Subcategory</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: INSERT IMAGE (Section B - Rich-Text Inline Images) -->
<!-- ======================================================== -->
<div class="modal fade" id="modalInsertImage" tabindex="-1" aria-hidden="true" style="z-index: 1070;">
    <div class="modal-dialog modal-lg">
        <div class="modal-content shadow-lg">
            <div class="modal-header bg-white border-bottom">
                <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <span>Insert Image Diagram</span>
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link active py-1 px-3 small" id="tab-img-upload-btn" data-bs-toggle="tab" data-bs-target="#pane-img-upload" type="button" role="tab">Upload New Image</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link py-1 px-3 small" id="tab-img-gallery-btn" data-bs-toggle="tab" data-bs-target="#pane-img-gallery" type="button" role="tab" onclick="loadArticleImagesGallery()">Select Permitted Image</button>
                    </li>
                </ul>

                <div class="tab-content mb-3">
                    <!-- Tab 1: Upload -->
                    <div class="tab-pane fade show active" id="pane-img-upload" role="tabpanel">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-dark">Choose Image File (JPG, PNG, WEBP):</label>
                            <input type="file" id="modal_image_file" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp" onchange="previewSelectedUploadImage(this)">
                            <div class="form-text smaller">Validated via secure ImageUploadService (MIME, integrity, dimensions up to 4000px).</div>
                        </div>
                        <div class="text-center p-2 bg-light rounded border" id="upload_preview_box" style="display: none;">
                            <img id="upload_preview_img" src="" alt="Upload preview" class="img-fluid rounded border bg-white" style="max-height: 140px;">
                        </div>
                    </div>

                    <!-- Tab 2: Gallery -->
                    <div class="tab-pane fade" id="pane-img-gallery" role="tabpanel">
                        <div id="gallery_loading" class="text-center py-4 text-muted small">
                            <div class="spinner-border spinner-border-sm text-primary me-1"></div> Loading permitted images...
                        </div>
                        <div id="gallery_grid" class="row g-2" style="max-height: 240px; overflow-y: auto;">
                            <!-- Populated dynamically -->
                        </div>
                        <input type="hidden" id="selected_gallery_url" value="">
                    </div>
                </div>

                <!-- Shared Image Formatting Controls -->
                <div class="p-3 bg-light rounded-3 border">
                    <h6 class="small fw-bold text-dark mb-2">Image Formatting & Placement:</h6>
                    <div class="row g-2 mb-2">
                        <div class="col-6 col-md-3">
                            <label class="form-label smaller fw-semibold mb-1">Alignment:</label>
                            <select id="modal_img_align" class="form-select form-select-sm">
                                <option value="center" selected>Center</option>
                                <option value="left">Left</option>
                                <option value="right">Right</option>
                                <option value="full">Full Width</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label smaller fw-semibold mb-1">Max Width:</label>
                            <select id="modal_img_width" class="form-select form-select-sm">
                                <option value="100%" selected>100%</option>
                                <option value="75%">75%</option>
                                <option value="50%">50%</option>
                                <option value="350px">Small (350px)</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label smaller fw-semibold mb-1">Alt Text (Accessibility) *:</label>
                            <input type="text" id="modal_img_alt" class="form-control form-control-sm" placeholder="e.g. Device cable connection overview">
                        </div>
                    </div>
                    <div>
                        <label class="form-label smaller fw-semibold mb-1">Caption (Optional):</label>
                        <input type="text" id="modal_img_caption" class="form-control form-control-sm" placeholder="e.g. Figure 1: Harness wiring pinout layout">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top p-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary btn-sm px-4" id="btnConfirmInsertImage" onclick="confirmInsertImageToEditor()">Insert Image</button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: DUPLICATE ARTICLE (Section 9) -->
<!-- ======================================================== -->
<div class="modal fade" id="modalDuplicateArticle" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" style="z-index: 1060;">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('admin/documentation/duplicate') ?>" class="modal-content shadow-lg">
            <?= csrf_field() ?>
            <input type="hidden" name="source_id" id="dup_source_id" value="">
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title fw-bold text-dark">Duplicate Article</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="handleDuplicateModalClose()"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-3">Duplicate this article's content to another product or category without modifying the original documentation record.</p>

                <div class="p-3 bg-light rounded-3 border mb-3">
                    <div class="small text-muted fw-semibold">SOURCE ARTICLE:</div>
                    <div class="fw-bold text-dark" id="dup_original_title">-</div>
                    <div class="small text-muted" id="dup_original_product">-</div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Target Product *:</label>
                    <select name="target_pid" id="dup_target_pid" class="form-select form-select-sm" required onchange="loadCategoriesForProduct(this.value, 'dup_target_category')">
                        <option value="">-- Select Target Product --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= esc($p['id']) ?>"><?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Target Category *:</label>
                    <select name="target_wiki_category" id="dup_target_category" class="form-select form-select-sm" required onchange="loadSubcategoriesForCategory(document.getElementById('dup_target_pid').value, this.value, 'dup_target_subcategory')">
                        <option value="">-- Select Product First --</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Target Subcategory *:</label>
                    <select name="target_wiki_subcategory" id="dup_target_subcategory" class="form-select form-select-sm" required>
                        <option value="">-- Select Category First --</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">New Article Title *:</label>
                    <input type="text" name="new_title" id="dup_new_title" class="form-control" required placeholder="e.g. Connecting Cables (AVD-201)">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Publish Status:</label>
                    <select name="status" id="dup_status" class="form-select form-select-sm">
                        <option value="1" selected>Published (Immediately visible)</option>
                        <option value="0">Draft (Hidden - Recommended for review)</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal" onclick="handleDuplicateModalClose()">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Create Duplicate Article</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: LIVE PREVIEW (Section 10) -->
<!-- ======================================================== -->
<div class="modal fade" id="modalPreviewArticle" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content shadow-lg">
            <div class="modal-header bg-white border-bottom">
                <div>
                    <div class="small text-muted" id="preview_article_breadcrumb">Documentation / Preview</div>
                    <h4 class="modal-title fw-bold text-dark" id="preview_article_title">Article Preview</h4>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <!-- Exact frontend reader styling container -->
                <div class="card border rounded-3 p-4 p-md-5 bg-white shadow-xs mx-auto" style="max-width: 960px;">
                    <div class="doc-article-body wiki-article-body" id="preview_article_body">
                        <!-- Populated dynamically via JS -->
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-white border-top">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close Preview</button>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: ADD / EDIT CATEGORY -->
<!-- ======================================================== -->
<div class="modal fade" id="modalAddCategory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('admin/documentation/save-category') ?>" class="modal-content shadow-lg">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="cat_id" value="">
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title fw-bold text-dark" id="catModalTitle">Add Documentation Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Product Assignment:</label>
                    <select name="product_id" id="cat_product_id" class="form-select">
                        <option value="">-- Global / Shared Category --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= esc($p['id']) ?>"><?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Category Name *:</label>
                    <input type="text" name="name" id="cat_name" class="form-control" required placeholder="e.g. Technical Manual, Setup, Pinouts">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Slug (Auto-generated if empty):</label>
                    <input type="text" name="slug" id="cat_slug" class="form-control" placeholder="e.g. technical-manual">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Short Description:</label>
                    <textarea name="description" id="cat_description" class="form-control" rows="2" placeholder="Brief summary of articles in this category"></textarea>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold text-dark">Sort Order:</label>
                        <input type="number" name="sort_order" id="cat_sort_order" class="form-control" value="1">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold text-dark">Status:</label>
                        <select name="status" id="cat_status" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Disabled</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Save Category</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: ADD / EDIT SUBCATEGORY -->
<!-- ======================================================== -->
<div class="modal fade" id="modalAddSubcategory" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('admin/documentation/save-subcategory') ?>" class="modal-content shadow-lg">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="sub_id" value="">
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title fw-bold text-dark" id="subModalTitle">Add Wiki Subcategory</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Hardware Product *:</label>
                    <select name="pid" id="sub_pid" class="form-select" required onchange="loadCategoriesForProduct(this.value, 'sub_category_select')">
                        <option value="">-- Select Product --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= esc($p['id']) ?>"><?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Wiki Category *:</label>
                    <select name="wiki_category" id="sub_category_select" class="form-select" required>
                        <option value="">-- Select Product First --</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Subcategory Name *:</label>
                    <input type="text" name="subcategory" id="sub_name" class="form-control" required placeholder="e.g. Pin Configuration, Installation">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Slug (Auto-generated if empty):</label>
                    <input type="text" name="slug" id="sub_slug" class="form-control" placeholder="e.g. pin-configuration">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Short Description:</label>
                    <textarea name="description" id="sub_description" class="form-control" rows="2"></textarea>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold text-dark">Sort Order:</label>
                        <input type="number" name="sort_order" id="sub_sort_order" class="form-control" value="1">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold text-dark">Status:</label>
                        <select name="status" id="sub_status" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Disabled</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Save Subcategory</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: ADD PRODUCT -->
<!-- ======================================================== -->
<div class="modal fade" id="modalAddProduct" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= site_url('admin/documentation/save-product') ?>" enctype="multipart/form-data" class="modal-content shadow-lg">
            <?= csrf_field() ?>
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title fw-bold text-dark">Add New Hardware Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Product Code / Model *:</label>
                        <input type="text" name="pro_name" class="form-control" required placeholder="e.g. AT-200, LC-100">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Category *:</label>
                        <select name="pro_cat" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($productCategories as $cat): ?>
                                <option value="<?= esc($cat['id']) ?>"><?= esc($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Display Title *:</label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g. Atlanta AT-200 Smart GPS Tracker">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Technology:</label>
                        <input type="text" name="pro_tech" class="form-control" placeholder="e.g. Telematics / AIS 140" value="Telematics">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Product Type:</label>
                        <select name="type" class="form-select">
                            <option value="Hardware" selected>Hardware</option>
                            <option value="Sensors">Sensors</option>
                            <option value="Accessories">Accessories</option>
                            <option value="Software">Software</option>
                            <option value="GPS Tracker">GPS Tracker</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Display Position:</label>
                        <input type="number" name="position" class="form-control" placeholder="e.g. 1, 2, 3">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Product Image (PNG, JPG, WEBP):</label>
                        <input type="file" name="product_image" class="form-control" accept="image/png,image/jpeg,image/webp">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Status:</label>
                        <select name="status" class="form-select">
                            <option value="1" selected>Active</option>
                            <option value="0">Disabled</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Short Description:</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Brief product overview..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">SEO Meta Description:</label>
                        <input type="text" name="meta_description" class="form-control" placeholder="Meta description for search engines">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Create Product</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: EDIT PRODUCT -->
<!-- ======================================================== -->
<div class="modal fade" id="modalEditProduct" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= site_url('admin/documentation/save-product') ?>" enctype="multipart/form-data" class="modal-content shadow-lg">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="edit_product_id" value="">
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title fw-bold text-dark">Edit Hardware Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Product Code / Model *:</label>
                        <input type="text" name="pro_name" id="edit_pro_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Category *:</label>
                        <select name="pro_cat" id="edit_pro_cat" class="form-select" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($productCategories as $cat): ?>
                                <option value="<?= esc($cat['id']) ?>"><?= esc($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Display Title *:</label>
                        <input type="text" name="title" id="edit_title" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Technology:</label>
                        <input type="text" name="pro_tech" id="edit_pro_tech" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Product Type:</label>
                        <select name="type" id="edit_type" class="form-select">
                            <option value="Hardware">Hardware</option>
                            <option value="Sensors">Sensors</option>
                            <option value="Accessories">Accessories</option>
                            <option value="Software">Software</option>
                            <option value="GPS Tracker">GPS Tracker</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Display Position:</label>
                        <input type="number" name="position" id="edit_position" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Replace Product Image (Optional):</label>
                        <input type="file" name="product_image" class="form-control" accept="image/png,image/jpeg,image/webp">
                        <div class="mt-2 d-flex align-items-center gap-2" id="edit_image_preview_box" style="display:none;">
                            <span class="small text-muted">Current:</span>
                            <img src="" id="edit_image_preview" alt="Current Image" class="rounded border p-1" style="height: 40px; max-width: 60px; object-fit: contain;">
                            <span class="small font-monospace text-muted" id="edit_image_filename"></span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold text-dark">Status:</label>
                        <select name="status" id="edit_status" class="form-select">
                            <option value="1">Active</option>
                            <option value="0">Disabled</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">Short Description:</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold text-dark">SEO Meta Description:</label>
                        <input type="text" name="meta_description" id="edit_meta_description" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Update Product</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: EDIT DOCUMENT -->
<!-- ======================================================== -->
<div class="modal fade" id="modalEditDocument" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('admin/documentation/save-document') ?>" enctype="multipart/form-data" class="modal-content shadow-lg">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="edit_doc_id" value="">
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title fw-bold text-dark">Edit Downloadable Document</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Product *:</label>
                    <select name="product_id" id="edit_doc_product_id" class="form-select" required>
                        <option value="">-- Select Product --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= esc($p['id']) ?>"><?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Document Title *:</label>
                    <input type="text" name="title" id="edit_doc_title" class="form-control" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small fw-semibold text-dark">Document Type *:</label>
                        <select name="doc_type" id="edit_doc_type" class="form-select" required>
                            <?php foreach ($docTypes as $key => $lbl): ?>
                                <option value="<?= esc($key) ?>"><?= esc($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold text-dark">Version:</label>
                        <input type="text" name="version" id="edit_doc_version" class="form-control">
                    </div>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold text-dark">Sort Order:</label>
                        <input type="number" name="sort_order" id="edit_doc_sort_order" class="form-control" value="1">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Replace File (Optional):</label>
                    <input type="file" name="document_file" class="form-control">
                    <div class="form-text small" id="edit_doc_file_info">Leave empty to keep current file.</div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: ADD DOCUMENT (Preserved) -->
<!-- ======================================================== -->
<div class="modal fade" id="modalAddDocument" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('admin/documentation/save-document') ?>" enctype="multipart/form-data" class="modal-content shadow-lg">
            <?= csrf_field() ?>
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title fw-bold text-dark">Add Downloadable Document</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Product *:</label>
                    <select name="product_id" class="form-select" required>
                        <option value="">-- Select Product --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= esc($p['id']) ?>"><?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Document Title *:</label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g. E-101 Technical User Manual">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small fw-semibold text-dark">Document Type *:</label>
                        <select name="doc_type" class="form-select" required>
                            <?php foreach ($docTypes as $key => $lbl): ?>
                                <option value="<?= esc($key) ?>"><?= esc($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold text-dark">Version:</label>
                        <input type="text" name="version" class="form-control" value="1.0">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Document File (PDF, BIN, ZIP) *:</label>
                    <input type="file" name="document_file" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Upload Document</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: BULK UPLOAD DOCUMENTS (Preserved) -->
<!-- ======================================================== -->
<div class="modal fade" id="modalBulkUploadDocuments" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= site_url('admin/documentation/bulk-upload-documents') ?>" enctype="multipart/form-data" class="modal-content shadow-lg">
            <?= csrf_field() ?>
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title fw-bold text-dark">Bulk Document Upload</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small">Upload multiple PDF / document files at once for a product.</p>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Target Product *:</label>
                    <select name="product_id" class="form-select" required>
                        <option value="">-- Select Product --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= esc($p['id']) ?>"><?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Select Multiple Files (PDF, BIN, ZIP):</label>
                    <input type="file" name="documents[]" multiple class="form-control" required>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Upload All Files</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: GROUP ARTICLES LIST (Sections Click Modal) -->
<!-- ======================================================== -->
<div class="modal fade" id="modalGroupArticles" tabindex="-1" aria-labelledby="modalGroupArticlesLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-light border-bottom py-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-primary-subtle text-primary p-2 d-inline-flex align-items-center justify-content-center" style="width: 42px; height: 42px;">
                        <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalGroupArticlesLabel">
                            <span id="group_modal_product_name">Product Name</span> &mdash; <span id="group_modal_category_name" class="text-primary">Category</span>
                        </h5>
                        <p class="text-muted small mb-0">
                            <span id="group_modal_summary_text" class="fw-semibold">0 Sections</span> &bull; Click <strong class="text-dark">Edit</strong> on any section below to update its content without page reload.
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="#" target="_blank" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1" id="btnGroupModalViewReader" title="Open this product category in Public Portal Reader">
                        <span>View Reader &nearr;</span>
                    </a>
                    <button type="button" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1" id="btnGroupModalAddArticle" onclick="addGroupArticleFromModal()">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Add Section</span>
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body p-0">
                <!-- Search & Quick Filter inside modal -->
                <div class="p-3 bg-white border-bottom d-flex align-items-center justify-content-between gap-2 flex-wrap">
                    <div class="input-group input-group-sm" style="max-width: 340px;">
                        <span class="input-group-text bg-light border-end-0">
                            <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="search" id="group_modal_search_input" class="form-control border-start-0" placeholder="Filter articles in this group..." oninput="filterGroupModalArticles(this.value)">
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <select id="group_modal_status_select" class="form-select form-select-sm" style="width: auto;" onchange="filterGroupModalByStatus(this.value)">
                            <option value="">All Statuses</option>
                            <option value="1">Published Only</option>
                            <option value="0">Draft Only</option>
                        </select>
                        <span id="group_modal_visible_count" class="badge bg-light text-dark border py-2 px-2 small">0 Articles</span>
                    </div>
                </div>

                <!-- Loading State -->
                <div id="group_modal_loading" class="text-center py-5">
                    <div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div>
                    <span class="text-muted">Loading documentation sections...</span>
                </div>

                <!-- Error State -->
                <div id="group_modal_error" class="alert alert-danger m-4 py-3" style="display: none;">
                    <strong>Error:</strong> <span id="group_modal_error_msg">Failed to load articles.</span>
                </div>

                <!-- Empty State -->
                <div id="group_modal_empty" class="text-center py-5 text-muted" style="display: none;">
                    <p class="mb-2">No sections found for this product and category.</p>
                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="addGroupArticleFromModal()">
                        + Add First Documentation Section
                    </button>
                </div>

                <!-- Articles Table Container -->
                <div class="table-responsive" id="group_modal_table_wrap" style="display: none;">
                    <table class="table admin-table-custom align-middle mb-0 table-hover">
                        <thead>
                            <tr>
                                <th style="width: 60px;">#ID</th>
                                <th style="min-width: 140px;">Subcategory / Topic</th>
                                <th style="min-width: 220px;">Article Title &amp; Slug</th>
                                <th style="width: 80px;">Order</th>
                                <th style="width: 100px;">Status</th>
                                <th style="min-width: 110px;">Updated</th>
                                <th class="text-end" style="min-width: 220px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="group_modal_table_body">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2 px-3 d-flex align-items-center justify-content-between">
                <span class="text-muted smaller">
                    Editing any section opens the full editor with live preview without leaving this page.
                </span>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.section-count-btn {
    transition: all 0.15s ease-in-out;
    cursor: pointer;
    text-decoration: none;
    border-radius: 6px;
}
.section-count-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(13, 110, 253, 0.2);
}
.section-count-btn:focus {
    box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
}
.dropdown-toggle-no-caret::after {
    display: none !important;
}
</style>

<script>
function updateProductImagePreview(select) {
    var opt = select.options[select.selectedIndex];
    var imgUrl = opt ? opt.getAttribute('data-img') : '';
    var preview = document.getElementById('selected_product_preview');
    if (preview) {
        preview.src = imgUrl || '<?= base_url('assets/images/default.png') ?>';
    }
}

function updateCategoryImagePreview(select) {
    var opt = select.options[select.selectedIndex];
    var imgUrl = opt ? opt.getAttribute('data-img') : '';
    var preview = document.getElementById('selected_category_preview');
    if (preview) {
        preview.src = imgUrl || '<?= base_url('assets/images/default.png') ?>';
    }
}

function editCategory(cat) {
    document.getElementById('cat_id').value = cat.id || '';
    document.getElementById('cat_product_id').value = cat.product_id || '';
    document.getElementById('cat_name').value = cat.name || '';
    document.getElementById('cat_slug').value = cat.slug || '';
    document.getElementById('cat_description').value = cat.description || '';
    document.getElementById('cat_sort_order').value = cat.sort_order || 1;
    document.getElementById('cat_status').value = cat.status !== undefined ? cat.status : 1;
    document.getElementById('catModalTitle').textContent = 'Edit Category: ' + cat.name;

    var modal = new bootstrap.Modal(document.getElementById('modalAddCategory'));
    modal.show();
}

function editSubcategory(sub) {
    document.getElementById('sub_id').value = sub.id || '';
    document.getElementById('sub_pid').value = sub.pid || '';
    document.getElementById('sub_name').value = sub.subcategory || '';
    document.getElementById('sub_slug').value = sub.slug || '';
    document.getElementById('sub_description').value = sub.description || '';
    document.getElementById('sub_sort_order').value = sub.sort_order || 1;
    document.getElementById('sub_status').value = sub.status !== undefined ? sub.status : 1;
    document.getElementById('subModalTitle').textContent = 'Edit Subcategory: ' + sub.subcategory;

    if (window.loadCategoriesForProduct) {
        window.loadCategoriesForProduct(sub.pid, 'sub_category_select', sub.wiki_category);
    }

    var modal = new bootstrap.Modal(document.getElementById('modalAddSubcategory'));
    modal.show();
}

function openNewReleaseNoteModal() {
    document.getElementById('formReleaseNote').reset();
    document.getElementById('release_note_id').value = '';
    document.getElementById('releaseNoteModalTitle').textContent = 'Create New Release Note';
    document.getElementById('rn_release_date').value = new Date().toISOString().split('T')[0];
    document.getElementById('rn_status').value = '1';
    document.getElementById('rn_features').value = '';
    document.getElementById('rn_improvements').value = '';
    document.getElementById('rn_bug_fixes').value = '';
    document.getElementById('rn_security_updates').value = '';

    var modal = new bootstrap.Modal(document.getElementById('modalReleaseNote'));
    modal.show();
}

function editReleaseNote(id) {
    fetch('<?= site_url('admin/documentation/api/release-note/') ?>' + id)
        .then(function(res) {
            if (!res.ok) throw new Error('Failed to load release note');
            return res.json();
        })
        .then(function(note) {
            document.getElementById('release_note_id').value = note.id || '';
            document.getElementById('rn_version').value = note.version || '';
            document.getElementById('rn_title').value = note.title || '';
            document.getElementById('rn_release_date').value = note.release_date || '';
            document.getElementById('rn_summary').value = note.summary || '';
            document.getElementById('rn_status').value = note.status !== undefined ? note.status : 1;
            document.getElementById('rn_sort_order').value = note.sort_order || 0;

            document.getElementById('rn_features').value = Array.isArray(note.features_list) ? note.features_list.join("\n") : '';
            document.getElementById('rn_improvements').value = Array.isArray(note.improvements_list) ? note.improvements_list.join("\n") : '';
            document.getElementById('rn_bug_fixes').value = Array.isArray(note.bug_fixes_list) ? note.bug_fixes_list.join("\n") : '';
            document.getElementById('rn_security_updates').value = Array.isArray(note.security_updates_list) ? note.security_updates_list.join("\n") : '';

            document.getElementById('releaseNoteModalTitle').textContent = 'Edit Release Note: v' + note.version;

            var modal = new bootstrap.Modal(document.getElementById('modalReleaseNote'));
            modal.show();
        })
        .catch(function(err) {
            alert('Error loading release note: ' + err.message);
        });
}
</script>

<!-- ======================================================== -->
<!-- MODAL: CREATE / EDIT RELEASE NOTE                       -->
<!-- ======================================================== -->
<div class="modal fade" id="modalReleaseNote" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="<?= site_url('admin/documentation/release-note/save') ?>" class="modal-content shadow-lg" id="formReleaseNote">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="release_note_id" value="">
            <div class="modal-header bg-white border-bottom">
                <h5 class="modal-title fw-bold text-dark" id="releaseNoteModalTitle">Create New Release Note</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Release Version *:</label>
                        <input type="text" name="version" id="rn_version" class="form-control" required placeholder="e.g. 1.4.0">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Release Date *:</label>
                        <input type="date" name="release_date" id="rn_release_date" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Status *:</label>
                        <select name="status" id="rn_status" class="form-select">
                            <option value="1">Published (Public)</option>
                            <option value="0">Draft (Hidden)</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Release Title *:</label>
                    <input type="text" name="title" id="rn_title" class="form-control" required placeholder="e.g. Navigation Enhancements & Stability Updates">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark">Lead Summary:</label>
                    <textarea name="summary" id="rn_summary" class="form-control" rows="2" placeholder="Brief paragraph summarizing key highlights of this release..."></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark d-flex align-items-center justify-content-between">
                        <span>New Features (one item per line):</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Features</span>
                    </label>
                    <textarea name="features" id="rn_features" class="form-control font-monospace small" rows="3" placeholder="Dark and Light Mode theme switcher&#10;Real-time multi-category search&#10;Mobile offcanvas navigation"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark d-flex align-items-center justify-content-between">
                        <span>Improvements (one item per line):</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Improvements</span>
                    </label>
                    <textarea name="improvements" id="rn_improvements" class="form-control font-monospace small" rows="3" placeholder="Modern typography with Inter & JetBrains Mono&#10;Client-side prefetching and caching"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark d-flex align-items-center justify-content-between">
                        <span>Bug Fixes (one item per line):</span>
                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Bug Fixes</span>
                    </label>
                    <textarea name="bug_fixes" id="rn_bug_fixes" class="form-control font-monospace small" rows="2" placeholder="Resolved URL desynchronization on auth routes&#10;Corrected image fallbacks for Telematics"></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark d-flex align-items-center justify-content-between">
                        <span>Security Updates (one item per line):</span>
                        <span class="badge bg-secondary-subtle text-secondary border">Security</span>
                    </label>
                    <textarea name="security_updates" id="rn_security_updates" class="form-control font-monospace small" rows="2" placeholder="HTML sanitization removing unsafe scripts and event handlers"></textarea>
                </div>

                <div class="row g-2">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold text-dark">Sort Order:</label>
                        <input type="number" name="sort_order" id="rn_sort_order" class="form-control" value="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Save Release Note</button>
            </div>
        </form>
    </div>
</div>

<script src="<?= base_url('assets/js/admin_documentation.js') ?>"></script>

<?= $this->endSection() ?>
