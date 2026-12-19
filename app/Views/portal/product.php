<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle, 'attr') ?>">

<div class="wiki-dashboard-layout d-flex">
    <!-- ======================================================== -->
    <!-- LEFT SIDEBAR: SAME GLOBAL SIDEBAR AS WIKI HOME           -->
    <!-- ======================================================== -->
    <aside class="wiki-sidebar-col offcanvas-lg offcanvas-start bg-white border-end flex-shrink-0" id="wikiSidebar" tabindex="-1" style="width: 270px;">
        <?= $this->include('layouts/partials/sidebar') ?>
    </aside>

    <!-- ======================================================== -->
    <!-- MAIN CONTENT                                             -->
    <!-- ======================================================== -->
    <div class="wiki-main-col flex-grow-1 min-vw-0 p-3 p-md-4 p-xl-5">

        <!-- BREADCRUMBS -->
        <nav aria-label="Breadcrumb" class="mb-3">
            <ul class="breadcrumb-trail list-unstyled d-flex align-items-center gap-2 mb-0 small text-muted">
                <li><a href="<?= base_url() ?>" class="text-decoration-none text-muted hover-primary">Home</a></li>
                <li class="breadcrumb-separator text-muted">/</li>
                <li><a href="<?= site_url('products') ?>" class="text-decoration-none text-muted hover-primary">Products</a></li>
                <li class="breadcrumb-separator text-muted">/</li>
                <li><a href="<?= site_url('products/' . $product['category_id']) ?>" class="text-decoration-none text-muted hover-primary"><?= esc($product['category_name']) ?></a></li>
                <li class="breadcrumb-separator text-muted">/</li>
                <li class="text-primary fw-bold" aria-current="page"><?= esc($product['pro_name']) ?></li>
            </ul>
        </nav>

        <!-- PRODUCT HEADER CARD -->
        <div class="product-header-card product-detail-layout bg-white rounded-4 border p-4 p-lg-5 mb-5 shadow-xs">
            <div class="row align-items-center g-4 g-lg-5">
                <!-- LEFT: LARGE PRODUCT IMAGE & THUMBNAILS -->
                <div class="col-lg-5">
                    <?php 
                        $imageFilename = !empty($product['image']) && strtolower(trim((string)$product['image'])) !== 'null' ? trim($product['image']) : null;
                        $candidateImages = [];
                        if ($imageFilename) {
                            $candidateImages[] = $imageFilename;
                        }
                        if (!empty($product['pro_name'])) {
                            $candidateImages[] = trim($product['pro_name']) . '.webp';
                            $candidateImages[] = trim($product['pro_name']) . '.png';
                            $candidateImages[] = trim($product['pro_name']) . '.jpg';
                        }
                        $allFoundImages = [];
                        foreach (array_unique($candidateImages) as $cand) {
                            if (is_file(FCPATH . 'assets/images/products/' . $cand)) {
                                $allFoundImages[] = $cand;
                            }
                        }
                        $primaryImage = !empty($allFoundImages) ? $allFoundImages[0] : null;
                    ?>

                    <div class="product-gallery-container text-center">
                        <div class="product-main-media-wrap p-4 bg-light rounded-3 d-flex align-items-center justify-content-center position-relative mb-3" style="min-height: 280px; max-height: 340px;">
                            <?php if ($primaryImage): ?>
                                <img src="<?= base_url('assets/images/products/' . esc($primaryImage, 'attr')) ?>" 
                                     alt="<?= esc($product['pro_name'], 'attr') ?>" 
                                     id="productMainImage"
                                     class="product-detail-img img-fluid"
                                     style="max-height: 260px; max-width: 100%; object-fit: contain; filter: drop-shadow(0 10px 18px rgba(15, 23, 42, 0.12)); transition: all 0.25s ease;"
                                     loading="eager">
                            <?php else: ?>
                                <div class="text-muted text-center p-4">
                                    <svg width="64" height="64" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                    <div class="smaller text-muted mt-2">Hardware Device</div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Thumbnail Gallery Below -->
                        <?php if (count($allFoundImages) > 1): ?>
                            <div class="product-thumbnails d-flex align-items-center justify-content-center gap-2">
                                <?php foreach ($allFoundImages as $idx => $thumb): ?>
                                    <button type="button" 
                                            class="product-thumb-btn btn p-1 border rounded bg-white <?= $idx === 0 ? 'border-primary' : '' ?>"
                                            onclick="document.getElementById('productMainImage').src='<?= base_url('assets/images/products/' . esc($thumb, 'attr')) ?>'; document.querySelectorAll('.product-thumb-btn').forEach(b => b.classList.remove('border-primary')); this.classList.add('border-primary');"
                                            style="width: 58px; height: 58px;">
                                        <img src="<?= base_url('assets/images/products/' . esc($thumb, 'attr')) ?>" alt="Thumbnail" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <!-- <div class="smaller text-muted mt-2">Device ID: #<?= esc($product['id']) ?></div> -->
                    </div>
                </div>

                <!-- RIGHT: PRODUCT DETAILS & BADGES -->
                <div class="col-lg-7">
                    <div class="product-category-eyebrow text-uppercase fw-bold text-primary mb-2" style="font-size: 0.8rem; letter-spacing: 0.08em;">
                        <?= esc($product['category_name']) ?>
                    </div>

                    <h1 class="product-title-heading fw-bold text-dark mb-1" style="font-size: clamp(2rem, 3vw, 2.5rem); letter-spacing: -0.02em;">
                        <?= esc($product['pro_name']) ?>
                    </h1>

                    <div class="product-subtitle text-secondary mb-3 fs-6">
                        <?= esc($product['title']) ?>
                    </div>

                    <div class="product-pills-group d-flex flex-wrap gap-2 mb-3">
                        <?php if (!empty($product['type'])): ?>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill font-monospace small">
                                <?= esc($product['type']) ?>
                            </span>
                        <?php endif; ?>
                        <!-- <?php if (!empty($product['pro_tech'])): ?>
                            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill small">
                                <?= esc($product['pro_tech']) ?>
                            </span>
                        <?php endif; ?> -->
                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill small">2G Band</span>
                        <span class="badge bg-light text-dark border px-3 py-2 rounded-pill small">Industrial Grade</span>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill small d-inline-flex align-items-center gap-1">
                            <span class="rounded-circle bg-success d-inline-block" style="width: 6px; height: 6px;"></span>
                            Active Production
                        </span>
                    </div>

                    <?php if (!empty($product['description'])): ?>
                        <div class="product-overview-desc text-muted mb-4" style="line-height: 1.65; font-size: 0.95rem;">
                            <?= nl2br(esc($product['description'])) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (! ($isApprovedPartner ?? false)): ?>
                        <!-- Gated Notice For Unapproved Guests -->
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-warning"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <span class="fw-bold small text-dark">Technical Resources & Pinouts Locked</span>
                            </div>
                            <p class="smaller text-muted mb-3" style="font-size: 0.82rem;">
                                Engineering pinout schematics, command parameters, and firmware are reserved for approved partners.
                            </p>
                            <div class="d-flex gap-2">
                                <a href="<?= site_url('login') ?>" class="btn btn-sm btn-outline-primary py-1 px-3 self-btn">Partner Login</a>
                                <a href="<?= site_url('register') ?>" class="btn btn-sm btn-primary py-1 px-3 self-btn">Request Access</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <!-- Approved Partner Unlocked Badge -->
                        <div class="d-inline-flex align-items-center gap-2 p-2 px-3 bg-success-subtle border border-success-subtle text-success rounded-pill small">
                            <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16"><path d="M12.736 3.97a.733.733 0 0 1 1.047 0c.286.289.29.756.01 1.05L7.88 12.01a.733.733 0 0 1-1.065.02L3.217 8.384a.757.757 0 0 1 0-1.06.733.733 0 0 1 1.047 0l3.052 3.093 5.4-6.425a.247.247 0 0 1 .02-.022Z"/></svg>
                            <span class="fw-semibold">Approved Partner Documentation Unlocked</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($isApprovedPartner ?? false): ?>
            <!-- ======================================================== -->
            <!-- DOCUMENTATION SECTION (WIKI CATEGORIES MAPPED TO DEVICE) -->
            <!-- ======================================================== -->
            <section class="wiki-section mb-5" id="documentation">
                <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                    <div>
                        <h2 class="h4 fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                            <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            Documentation
                        </h2>
                        <p class="text-muted small mb-0">Select a documentation category to explore guides and technical resources.</p>
                    </div>
                    <?php if (!empty($wikiCategories)): ?>
                        <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill font-monospace small">
                            <?= count($wikiCategories) ?> Categories Available
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($wikiDocs)): ?>
                    <div class="p-3 bg-light rounded-3 border mb-4">
                        <div class="small fw-bold text-secondary mb-2">Available Guides &amp; Pinouts:</div>
                        <div class="row g-2">
                            <?php foreach ($wikiDocs as $wdoc): ?>
                                <div class="col-md-6 col-lg-4">
                                    <div class="p-2 bg-white rounded-2 border small">
                                        <span class="fw-semibold text-dark"><?= esc($wdoc['title']) ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($wikiCategories)): ?>
                    <div class="p-4 rounded-3 border bg-light text-center">
                        <p class="text-muted small mb-0">Technical documentation categories for this device are currently being prepared.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-4">
                        <?php foreach ($wikiCategories as $cat): ?>
                            <?php 
                                $catIcon = '<svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>';
                                if (stripos($cat['name'], 'setup') !== false || stripos($cat['name'], 'install') !== false) {
                                    $catIcon = '<svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>';
                                } elseif (stripos($cat['name'], 'manual') !== false || stripos($cat['name'], 'guide') !== false) {
                                    $catIcon = '<svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>';
                                } elseif (stripos($cat['name'], 'wire') !== false || stripos($cat['name'], 'pin') !== false) {
                                    $catIcon = '<svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>';
                                }
                                $articleCount = (int) ($cat['article_count'] ?? 0);
                            ?>
                            <div class="col-md-6 col-xl-4">
                                <a href="<?= site_url('product/' . $product['id'] . '/documentation/' . $cat['id']) ?>" 
                                   class="text-decoration-none text-dark d-block h-100">
                                    <div class="doc-category-card p-4 rounded-3 border bg-white shadow-xs h-100 hover-elevate d-flex flex-column transition-all">
                                        <div class="doc-category-icon-box p-3 rounded-3 bg-primary-subtle text-primary d-inline-flex mb-3 align-self-start">
                                            <?= $catIcon ?>
                                        </div>
                                        <h3 class="h5 fw-bold text-dark mb-2"><?= esc($cat['name']) ?></h3>
                                        <p class="text-muted smaller mb-3 flex-grow-1" style="font-size: 0.85rem; line-height: 1.5;">
                                            <?= esc($cat['description'] ?: 'Installation, setup guides, and comprehensive technical resources for this device.') ?>
                                        </p>
                                        <div class="d-flex align-items-center justify-content-between pt-3 border-top mt-auto">
                                            <span class="badge bg-light text-muted border small">
                                                <?= $articleCount ?> <?= $articleCount === 1 ? 'Article' : 'Articles' ?>
                                            </span>
                                            <span class="btn btn-sm btn-outline-primary py-1 px-3 rounded-pill small fw-semibold d-inline-flex align-items-center gap-1">
                                                Explore Guides <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                            </span>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- ======================================================== -->
            <!-- DOWNLOADS SECTION (SEPARATE DOWNLOADABLE RESOURCES)     -->
            <!-- ======================================================== -->
            <?php 
                $allDownloads = !empty($documents) ? $documents : ($downloads ?? []);
            ?>
            <section class="wiki-section mb-5" id="downloads">
                <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                    <div>
                        <h2 class="h4 fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                            <svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            Downloads
                        </h2>
                        <p class="text-muted small mb-0">Official user manuals, wiring diagrams, device brochures, and firmware releases.</p>
                    </div>
                    <?php if (!empty($allDownloads)): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill font-monospace small">
                            <?= count($allDownloads) ?> Files Available
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (empty($allDownloads)): ?>
                    <div class="p-4 rounded-3 border bg-light text-center">
                        <p class="text-muted small mb-0">No downloadable files currently associated with this device.</p>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($allDownloads as $doc): ?>
                            <?php 
                                $docId = (int) ($doc['id'] ?? 0);
                                $downloadUrl = $docId > 0 ? site_url('documentation/download/' . $docId) : ($doc['url'] ?? site_url("product/{$product['id']}/download/manual"));
                                $fileExt = strtoupper($doc['file_ext'] ?? pathinfo($doc['file_name'] ?? 'file.pdf', PATHINFO_EXTENSION) ?: 'PDF');
                                $docTypeLabel = \App\Models\ProductDocumentModel::DOC_TYPES[$doc['doc_type'] ?? ''] ?? ucwords(str_replace('_', ' ', $doc['doc_type'] ?? 'Document'));
                                $docTitle = $doc['title'] ?? ($doc['label'] ?? 'Document');
                                $btnText = (!empty($doc['type']) && $doc['type'] === 'manual') || stripos($docTitle, 'manual') !== false ? 'Download User Manual' : 'Download';
                            ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="doc-download-card p-3 rounded-3 border bg-white shadow-xs h-100 d-flex flex-column">
                                    <div class="d-flex align-items-start gap-3 mb-3">
                                        <div class="doc-download-icon-box p-2 rounded-2 bg-light border text-primary fw-bold text-center flex-shrink-0" style="width: 44px; height: 44px; font-size: 0.72rem; line-height: 28px;">
                                            <?= esc($fileExt) ?>
                                        </div>
                                        <div class="flex-grow-1 overflow-hidden">
                                            <div class="smaller text-primary fw-bold text-uppercase mb-1" style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                                <?= esc($docTypeLabel) ?>
                                            </div>
                                            <h4 class="h6 fw-bold text-dark mb-1 text-truncate" title="<?= esc($docTitle) ?>">
                                                <?= esc($docTitle) ?>
                                            </h4>
                                            <?php if (!empty($doc['desc'])): ?>
                                                <p class="smaller text-muted mb-1" style="font-size: 0.8rem;"><?= esc($doc['desc']) ?></p>
                                            <?php endif; ?>
                                            <?php if (!empty($doc['version'])): ?>
                                                <span class="badge bg-light text-muted border smaller">v<?= esc($doc['version']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between pt-3 border-top mt-auto">
                                        <span class="text-muted smaller">
                                            <?php if (!empty($doc['file_size'])): ?>
                                                <?= number_format($doc['file_size'] / 1048576, 2) ?> MB
                                            <?php elseif (!empty($doc['size'])): ?>
                                                <?= number_format($doc['size'] / 1048576, 2) ?> MB
                                            <?php else: ?>
                                                PDF Asset
                                            <?php endif; ?>
                                        </span>
                                        <a href="<?= $downloadUrl ?>" class="btn btn-sm btn-primary py-1 px-3 rounded-pill d-inline-flex align-items-center gap-1 font-weight-semibold" download>
                                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span><?= esc($btnText) ?></span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- ======================================================== -->
            <!-- SECONDARY COLLAPSIBLE: HARDWARE OVERVIEW / SPECS SUMMARY -->
            <!-- ======================================================== -->
            <?php if (!empty($features) || !empty($specs) || !empty($usecases)): ?>
                <div class="accordion border rounded-3 overflow-hidden shadow-none mb-4" id="hardwareSecondaryAccordion">
                    <div class="accordion-item border-0">
                        <h2 class="accordion-header" id="headingSecondarySpecs">
                            <button class="accordion-button collapsed py-3 px-4 bg-light fw-bold text-dark d-flex align-items-center gap-2" 
                                    type="button" data-bs-toggle="collapse" data-bs-target="#collapseSecondarySpecs" aria-expanded="false" aria-controls="collapseSecondarySpecs">
                                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                                <span>Hardware Architecture &amp; Technical Specifications</span>
                                <span class="badge bg-white text-muted border ms-2 small"><?= count($specs) ?> Parameters</span>
                            </button>
                        </h2>
                        <div id="collapseSecondarySpecs" class="accordion-collapse collapse" aria-labelledby="headingSecondarySpecs" data-bs-parent="#hardwareSecondaryAccordion">
                            <div class="accordion-body p-4 bg-white">
                                <?php if (!empty($features)): ?>
                                    <h5 class="fw-bold text-dark mb-3">Hardware Features</h5>
                                    <div class="row g-3 mb-4">
                                        <?php foreach ($features as $feat): ?>
                                            <div class="col-md-6 col-lg-4">
                                                <div class="p-3 rounded-2 border bg-light h-100">
                                                    <h6 class="fw-bold text-dark mb-1"><?= esc($feat['feature_name']) ?></h6>
                                                    <p class="smaller text-muted mb-0" style="font-size: 0.82rem;"><?= esc($feat['feature_description']) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($specs)): ?>
                                    <h5 class="fw-bold text-dark mb-3">Technical Specifications</h5>
                                    <div class="table-responsive mb-4">
                                        <table class="table table-sm table-hover mb-0" style="font-size: 0.85rem;">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Parameter</th>
                                                    <th>Specification Value</th>
                                                    <th>Category</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($specs as $s): ?>
                                                    <tr>
                                                        <td class="fw-semibold text-dark"><?= esc($s['name']) ?></td>
                                                        <td class="font-monospace"><?= esc(html_entity_decode($s['value'], ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?></td>
                                                        <td><span class="badge bg-light text-muted border"><?= esc($s['ordering'] ?: 'General') ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($usecases)): ?>
                                    <h5 class="fw-bold text-dark mb-3">Application Use Cases</h5>
                                    <div class="row g-3">
                                        <?php foreach ($usecases as $uc): ?>
                                            <div class="col-md-6">
                                                <div class="p-3 rounded-2 border bg-light h-100">
                                                    <h6 class="fw-bold text-dark mb-1"><?= esc($uc['usecase_name']) ?></h6>
                                                    <p class="smaller text-muted mb-0" style="font-size: 0.82rem;"><?= esc($uc['usecase_description']) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</div>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
