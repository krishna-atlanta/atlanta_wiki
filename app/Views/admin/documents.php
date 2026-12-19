<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<div class="documents-management-wrapper">
    <style>
        .documents-table {
            table-layout: fixed;
            width: 100%;
            min-width: 980px;
        }
        .documents-table th,
        .documents-table td {
            padding: 0.65rem 0.55rem !important;
        }
        .documents-table th {
            white-space: normal !important;
            vertical-align: middle;
        }
        .documents-table .btn-sm {
            font-size: 0.75rem;
        }
        .doc-file-badge {
            font-size: 0.7rem;
            letter-spacing: 0.5px;
            text-transform: uppercase;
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
                    <li class="breadcrumb-item active text-primary fw-semibold" aria-current="page">Documents</li>
                </ol>
            </nav>
            <h1 class="h3 fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                <span>Documents Management</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill font-monospace" style="font-size: 0.75rem;" id="headerTotalBadge">
                    <?= number_format($docStats['total'] ?? count($documentsList)) ?> Files
                </span>
            </h1>
            <p class="text-muted small mb-0">Centralized repository for product manuals, datasheets, firmware binaries, and technical assets.</p>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2" data-bs-toggle="modal" data-bs-target="#modalBulkUploadDocuments">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                <span>Bulk Upload</span>
            </button>
            <a href="<?= site_url('admin/products') ?>" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                <span>Products Catalog</span>
            </a>
            <a href="<?= site_url('admin/wiki') ?>" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2">
                <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Wiki Articles</span>
            </a>
            <button type="button" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 shadow-xs rounded-2" data-bs-toggle="modal" data-bs-target="#modalAddDocument">
                <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Upload Document</span>
            </button>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- METRIC SUMMARY CARDS                                     -->
    <!-- ======================================================== -->
    <div class="row g-3 mb-4">
        <!-- Total Documents -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-blue">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Total Documents</span>
                    <span class="admin-metric-value" id="statTotalDocs"><?= number_format($docStats['total'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Repository files cataloged</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Active Documents -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-emerald">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Active Documents</span>
                    <span class="admin-metric-value" id="statActiveDocs"><?= number_format($docStats['active'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Live & downloadable in portal</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Inactive Documents -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-amber">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Inactive / Disabled</span>
                    <span class="admin-metric-value" id="statInactiveDocs"><?= number_format($docStats['inactive'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Hidden from public portal</span>
                </div>
                <div class="admin-metric-icon-wrap">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Products Covered -->
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="admin-metric-card metric-indigo">
                <div class="admin-metric-content">
                    <span class="admin-metric-label">Products Covered</span>
                    <span class="admin-metric-value" id="statProductsWithDocs"><?= number_format($docStats['products_with_docs'] ?? 0) ?></span>
                    <span class="admin-metric-desc">Models with documents</span>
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
            <form method="get" action="<?= site_url('admin/documents') ?>" id="docFilterForm" class="row g-2 align-items-center">
                <!-- Search Input -->
                <div class="col-12 col-md-4 col-lg-3">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="search" id="docSearchInput" class="form-control border-start-0 ps-0" placeholder="Search title, filename, product..." value="<?= esc($search) ?>" autocomplete="off">
                    </div>
                </div>

                <!-- Product Filter -->
                <div class="col-6 col-md-3 col-lg-3">
                    <select name="product_id" id="docProductFilter" class="form-select form-select-sm">
                        <option value="">-- All Products --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= esc($p['id']) ?>" <?= ((int)$selectedProductId === (int)$p['id']) ? 'selected' : '' ?>>
                                <?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Document Type Filter -->
                <div class="col-6 col-md-3 col-lg-2">
                    <select name="doc_type" id="docTypeFilter" class="form-select form-select-sm">
                        <option value="">-- All Doc Types --</option>
                        <?php foreach ($docTypes as $key => $lbl): ?>
                            <option value="<?= esc($key) ?>" <?= ($selectedDocType === $key) ? 'selected' : '' ?>>
                                <?= esc($lbl) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Status Filter -->
                <div class="col-6 col-md-2 col-lg-2">
                    <select name="status" id="docStatusFilter" class="form-select form-select-sm">
                        <option value="">-- All Statuses --</option>
                        <option value="1" <?= ($selectedStatus === '1') ? 'selected' : '' ?>>Active</option>
                        <option value="0" <?= ($selectedStatus === '0') ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>

                <!-- Actions: Filter & Reset -->
                <div class="col-6 col-md-12 col-lg-2 d-flex align-items-center gap-2 justify-content-lg-end">
                    <a href="<?= site_url('admin/documents') ?>" id="btnResetFilters" class="btn btn-light btn-sm text-secondary border w-100 w-lg-auto text-nowrap" title="Reset all filters">
                        Clear
                    </a>
                    <button type="submit" class="btn btn-outline-primary btn-sm w-100 w-lg-auto text-nowrap">
                        Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- DOCUMENTS TABLE                                          -->
    <!-- ======================================================== -->
    <div class="admin-card">
        <div class="admin-card-header d-flex align-items-center justify-content-between flex-wrap gap-2 py-3 px-3">
            <div class="d-flex align-items-center gap-2">
                <h5 class="admin-card-title mb-0">Documents Catalog</h5>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill small" id="tableFilteredCount">
                    <?= count($documentsList) ?> listed
                </span>
            </div>
            <div class="text-muted small">
                Showing all registered technical manuals, datasheets, protocols and downloads
            </div>
        </div>

        <div class="table-responsive">
            <table class="table admin-table-custom documents-table align-middle mb-0" id="documentsTable">
                <thead>
                    <tr>
                        <th style="width: 24%;">Document Title</th>
                        <th style="width: 17%;">File Name</th>
                        <th style="width: 16%;">Associated Product</th>
                        <th style="width: 12%;">Type</th>
                        <th style="width: 8%;">Size</th>
                        <th style="width: 9%;">Date</th>
                        <th style="width: 7%;" class="text-center">Status</th>
                        <th style="width: 7%;" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="documentsTbody">
                    <tr id="no_documents_row" style="display: <?= empty($documentsList) ? 'table-row' : 'none' ?>;">
                        <td colspan="8" class="text-center py-5 text-muted">
                            <div class="py-3">
                                <svg width="40" height="40" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-secondary opacity-50 mb-2">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                                <div class="fw-semibold text-dark">No documents found matching the criteria</div>
                                <div class="small text-muted mt-1">Try adjusting your search terms or filters above, or upload a new document.</div>
                            </div>
                        </td>
                    </tr>

                    <?php foreach ($documentsList as $doc): ?>
                        <?php
                            $isAct = ((int)$doc['status'] === 1);
                            $ext = strtolower($doc['file_ext'] ?: pathinfo($doc['file_name'], PATHINFO_EXTENSION));
                            $extClass = match ($ext) {
                                'pdf' => 'bg-danger-subtle text-danger border-danger-subtle',
                                'zip', 'tar', 'gz' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                'bin', 'hex' => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                'doc', 'docx' => 'bg-primary-subtle text-primary border-primary-subtle',
                                default => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                            };
                        ?>
                        <tr id="doc_row_<?= (int) $doc['id'] ?>"
                            data-id="<?= (int) $doc['id'] ?>"
                            data-product-id="<?= (int) $doc['product_id'] ?>"
                            data-doc-type="<?= esc($doc['doc_type']) ?>"
                            data-status="<?= $isAct ? '1' : '0' ?>"
                            data-title="<?= esc(strtolower($doc['title'])) ?>"
                            data-filename="<?= esc(strtolower($doc['file_name'])) ?>"
                            data-product-name="<?= esc(strtolower($doc['product_name'] ?? '')) ?>"
                            data-product-title="<?= esc(strtolower($doc['product_title'] ?? '')) ?>">

                            <!-- Document Title & Version -->
                            <td>
                                <div class="d-flex align-items-start gap-2">
                                    <div class="mt-1 flex-shrink-0">
                                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="fw-bold text-dark text-truncate doc-title-text" title="<?= esc($doc['title']) ?>">
                                            <?= esc($doc['title']) ?>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 mt-1">
                                            <span class="badge bg-light text-muted border font-monospace doc-version-badge" style="font-size: 0.65rem;">
                                                v<?= esc($doc['version'] ?: '1.0') ?>
                                            </span>
                                            <span class="text-muted smaller">#<?= (int) $doc['id'] ?></span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- File Name & Format Badge -->
                            <td>
                                <div class="d-flex align-items-center gap-1">
                                    <span class="badge border doc-file-badge <?= $extClass ?>">
                                        <?= esc($ext ?: 'FILE') ?>
                                    </span>
                                    <span class="font-monospace text-muted small text-truncate doc-filename-text" style="max-width: 150px;" title="<?= esc($doc['file_name']) ?>">
                                        <?= esc($doc['file_name']) ?>
                                    </span>
                                </div>
                                <?php if (!empty($doc['original_name']) && $doc['original_name'] !== $doc['file_name']): ?>
                                    <div class="text-muted smaller text-truncate mt-1" style="max-width: 160px;" title="Original: <?= esc($doc['original_name']) ?>">
                                        Orig: <?= esc($doc['original_name']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <!-- Associated Product -->
                            <td>
                                <div class="min-w-0">
                                    <a href="<?= site_url('admin/products') ?>" class="text-decoration-none" title="View product in catalog">
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold">
                                            <?= esc($doc['product_name'] ?: ('Product #' . $doc['product_id'])) ?>
                                        </span>
                                    </a>
                                    <?php if (!empty($doc['product_title'])): ?>
                                        <div class="text-muted smaller text-truncate mt-1" title="<?= esc($doc['product_title']) ?>">
                                            <?= esc($doc['product_title']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <!-- Document Type -->
                            <td>
                                <span class="badge bg-light text-dark border doc-type-badge">
                                    <?= esc($doc['doc_type_label'] ?? $doc['doc_type']) ?>
                                </span>
                            </td>

                            <!-- File Size -->
                            <td>
                                <span class="text-muted small font-monospace doc-size-text">
                                    <?= esc($doc['file_size_formatted'] ?? '—') ?>
                                </span>
                            </td>

                            <!-- Upload Date -->
                            <td>
                                <span class="text-muted small text-nowrap">
                                    <?= !empty($doc['created_at']) ? date('M j, Y', strtotime($doc['created_at'])) : '—' ?>
                                </span>
                            </td>

                            <!-- Status Toggle -->
                            <td class="text-center">
                                <button type="button"
                                        class="btn btn-sm py-0 px-2 rounded-pill status-toggle-btn <?= $isAct ? 'btn-success' : 'btn-secondary' ?>"
                                        id="btn_status_<?= (int) $doc['id'] ?>"
                                        onclick="toggleDocumentStatus(<?= (int) $doc['id'] ?>, this)"
                                        title="Click to <?= $isAct ? 'deactivate' : 'activate' ?> document">
                                    <?= $isAct ? 'Active' : 'Disabled' ?>
                                </button>
                            </td>

                            <!-- Actions -->
                            <td class="text-end text-nowrap">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= esc($doc['view_url']) ?>" target="_blank" class="btn btn-light border py-1 px-2" title="View Document in Reader">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </a>
                                    <a href="<?= esc($doc['download_url']) ?>" target="_blank" class="btn btn-light border py-1 px-2" title="Download File">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    </a>
                                    <button type="button" class="btn btn-light border py-1 px-2" onclick="loadEditDocument(<?= (int) $doc['id'] ?>)" title="Edit Details & Replace File">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger py-1 px-2" onclick="confirmDeleteDocument(<?= (int) $doc['id'] ?>, <?= esc(json_encode($doc['title']), 'attr') ?>)" title="Delete Document">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: UPLOAD NEW DOCUMENT                               -->
<!-- ======================================================== -->
<div class="modal fade" id="modalAddDocument" tabindex="-1" aria-labelledby="modalAddDocumentLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="post" action="<?= site_url('admin/documentation/save-document') ?>" enctype="multipart/form-data" class="modal-content shadow-lg border-0" id="formAddDocument">
            <?= csrf_field() ?>
            <div class="modal-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="p-2 bg-primary-subtle text-primary rounded-3">
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalAddDocumentLabel">Upload & Attach Product Document</h5>
                        <p class="text-muted smaller mb-0">Upload user manuals, datasheets, protocols, or firmware files.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="row g-3">
                    <!-- Product Selection -->
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold text-dark mb-1">Target Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="add_doc_product_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Product --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= esc($p['id']) ?>">
                                    <?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback" id="add_err_product_id">Please select a product.</div>
                    </div>

                    <!-- Document Title -->
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold text-dark mb-1">Document Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="add_doc_title" class="form-control form-control-sm" placeholder="e.g. E-101 Technical User Manual" required>
                        <div class="invalid-feedback" id="add_err_title">Document title is required.</div>
                    </div>

                    <!-- Document Type -->
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold text-dark mb-1">Document Type <span class="text-danger">*</span></label>
                        <select name="doc_type" id="add_doc_type" class="form-select form-select-sm" required>
                            <?php foreach ($docTypes as $key => $lbl): ?>
                                <option value="<?= esc($key) ?>"><?= esc($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Version & Status -->
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Version</label>
                        <input type="text" name="version" id="add_doc_version" class="form-control form-control-sm" value="1.0" placeholder="1.0">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Status</label>
                        <select name="status" id="add_doc_status" class="form-select form-select-sm">
                            <option value="1" selected>Active</option>
                            <option value="0">Inactive / Draft</option>
                        </select>
                    </div>

                    <!-- Sort Order -->
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold text-dark mb-1">Sort Order</label>
                        <input type="number" name="sort_order" id="add_doc_sort_order" class="form-control form-control-sm" value="1" min="1">
                    </div>

                    <!-- File Upload Input -->
                    <div class="col-12 col-md-8">
                        <label class="form-label small fw-semibold text-dark mb-1">Document File <span class="text-danger">*</span></label>
                        <input type="file" name="document_file" id="add_doc_file" class="form-control form-control-sm" required accept=".pdf,.bin,.zip,.doc,.docx,.txt,.hex,.tar,.gz,.csv,.xlsx">
                        <div class="form-text smaller text-muted">
                            Permitted: PDF, ZIP, BIN, DOC, DOCX, TXT, HEX, CSV (Max 50MB)
                        </div>
                        <div class="invalid-feedback" id="add_err_document_file">Please select a valid document file.</div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary px-4 d-inline-flex align-items-center gap-1" id="btnAddDocSubmit">
                    <span>Upload & Attach Document</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: EDIT DOCUMENT & REPLACE FILE                      -->
<!-- ======================================================== -->
<div class="modal fade" id="modalEditDocument" tabindex="-1" aria-labelledby="modalEditDocumentLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form method="post" action="<?= site_url('admin/documentation/save-document') ?>" enctype="multipart/form-data" class="modal-content shadow-lg border-0" id="formEditDocument">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="edit_doc_id" value="">

            <div class="modal-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="p-2 bg-primary-subtle text-primary rounded-3">
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalEditDocumentLabel">Edit Document Details</h5>
                        <p class="text-muted smaller mb-0">Update metadata or safely replace the underlying physical document file.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <!-- Current File Banner -->
                <div class="alert alert-light border d-flex align-items-center gap-3 p-3 mb-3 rounded-3" id="edit_current_file_banner">
                    <div class="p-2 bg-white rounded border flex-shrink-0">
                        <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div class="min-w-0 flex-grow-1">
                        <div class="small fw-bold text-dark text-truncate" id="edit_current_filename">Loading...</div>
                        <div class="smaller text-muted d-flex align-items-center gap-2 mt-1">
                            <span id="edit_current_filesize">—</span>
                            <span>•</span>
                            <span id="edit_current_product">—</span>
                        </div>
                    </div>
                    <a href="#" target="_blank" class="btn btn-sm btn-outline-secondary py-1 px-3 text-nowrap" id="edit_current_preview_btn">
                        Preview
                    </a>
                </div>

                <div class="row g-3">
                    <!-- Product Selection -->
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold text-dark mb-1">Target Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="edit_doc_product_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Product --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= esc($p['id']) ?>">
                                    <?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="invalid-feedback" id="edit_err_product_id">Please select a product.</div>
                    </div>

                    <!-- Document Title -->
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold text-dark mb-1">Document Title <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="edit_doc_title" class="form-control form-control-sm" required>
                        <div class="invalid-feedback" id="edit_err_title">Document title is required.</div>
                    </div>

                    <!-- Document Type -->
                    <div class="col-12 col-md-6">
                        <label class="form-label small fw-semibold text-dark mb-1">Document Type <span class="text-danger">*</span></label>
                        <select name="doc_type" id="edit_doc_type" class="form-select form-select-sm" required>
                            <?php foreach ($docTypes as $key => $lbl): ?>
                                <option value="<?= esc($key) ?>"><?= esc($lbl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Version & Status -->
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Version</label>
                        <input type="text" name="version" id="edit_doc_version" class="form-control form-control-sm">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold text-dark mb-1">Status</label>
                        <select name="status" id="edit_doc_status" class="form-select form-select-sm">
                            <option value="1">Active</option>
                            <option value="0">Inactive / Draft</option>
                        </select>
                    </div>

                    <!-- Sort Order -->
                    <div class="col-12 col-md-4">
                        <label class="form-label small fw-semibold text-dark mb-1">Sort Order</label>
                        <input type="number" name="sort_order" id="edit_doc_sort_order" class="form-control form-control-sm" min="1">
                    </div>

                    <!-- Replace Physical File (Optional) -->
                    <div class="col-12 col-md-8">
                        <label class="form-label small fw-semibold text-dark mb-1">Replace Document File (Optional)</label>
                        <input type="file" name="document_file" id="edit_doc_file" class="form-control form-control-sm" accept=".pdf,.bin,.zip,.doc,.docx,.txt,.hex,.tar,.gz,.csv,.xlsx">
                        <div class="form-text smaller text-muted">
                            Leave empty to preserve existing file. If replaced, the previous file is cleanly retired without leaving orphaned data.
                        </div>
                        <div class="invalid-feedback" id="edit_err_document_file">Invalid replacement file.</div>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary px-4 d-inline-flex align-items-center gap-1" id="btnEditDocSubmit">
                    <span>Save Changes</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: BULK UPLOAD DOCUMENTS                             -->
<!-- ======================================================== -->
<div class="modal fade" id="modalBulkUploadDocuments" tabindex="-1" aria-labelledby="modalBulkUploadDocumentsLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="<?= site_url('admin/documentation/bulk-upload-documents') ?>" enctype="multipart/form-data" class="modal-content shadow-lg border-0" id="formBulkUploadDocuments">
            <?= csrf_field() ?>
            <div class="modal-header bg-white border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="p-2 bg-primary-subtle text-primary rounded-3">
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalBulkUploadDocumentsLabel">Bulk Document Upload</h5>
                        <p class="text-muted smaller mb-0">Upload multiple PDF/binary documents at once for a product.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark mb-1">Target Product <span class="text-danger">*</span></label>
                    <select name="product_id" class="form-select form-select-sm" required>
                        <option value="">-- Select Product --</option>
                        <?php foreach ($products as $p): ?>
                            <option value="<?= esc($p['id']) ?>">
                                <?= esc($p['pro_name']) ?> (<?= esc($p['title']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark mb-1">Default Document Type</label>
                    <select name="default_doc_type" class="form-select form-select-sm">
                        <option value="">Auto-detect from file name (Recommended)</option>
                        <?php foreach ($docTypes as $key => $lbl): ?>
                            <option value="<?= esc($key) ?>"><?= esc($lbl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-dark mb-1">Select Files <span class="text-danger">*</span></label>
                    <input type="file" name="documents[]" multiple class="form-control form-control-sm" required accept=".pdf,.bin,.zip,.doc,.docx,.txt,.hex,.tar,.gz,.csv,.xlsx">
                    <div class="form-text smaller text-muted">Hold Ctrl/Cmd to select multiple files (Max 50MB per file).</div>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary px-4">Upload All Files</button>
            </div>
        </form>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: SAFE DELETE CONFIRMATION                          -->
<!-- ======================================================== -->
<div class="modal fade" id="modalDeleteDocument" tabindex="-1" aria-labelledby="modalDeleteDocumentLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-lg border-0">
            <div class="modal-header bg-danger-subtle border-bottom border-danger-subtle py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="p-2 bg-danger text-white rounded-circle">
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-danger mb-0" id="modalDeleteDocumentLabel">Delete Document</h5>
                        <p class="text-danger-emphasis smaller mb-0">Confirm safe file and record deletion</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-4">
                <p class="text-dark mb-2">
                    Are you sure you want to delete <strong id="delete_doc_title" class="text-danger">this document</strong>?
                </p>
                <div class="p-3 bg-light rounded-3 border small text-muted">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-success"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>The associated <strong>Product catalog model</strong> will remain untouched.</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-success"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>All <strong>Wiki documentation articles</strong> will remain preserved.</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-warning"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>The physical file will be safely unlinked from disk if not shared.</span>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-light border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-sm btn-danger px-4 d-inline-flex align-items-center gap-1" id="btnConfirmDeleteDoc">
                    <span>Delete Document</span>
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/admin_documents.js?v=' . time()) ?>"></script>
<?= $this->endSection() ?>

