<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle, 'attr') ?>">

<section class="doc-landing-hero py-5 bg-gradient-light border-bottom">
    <div class="container text-center py-4">
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill font-monospace mb-3">
            Atlanta Systems Partner Knowledge Base
        </span>
        <h1 class="display-5 fw-bold text-dark mb-3">Technical Documentation Hub</h1>
        <p class="lead text-muted mx-auto mb-4" style="max-width: 680px;">
            Explore hardware manuals, installation procedures, wiring schematics, and official firmware updates across our entire industrial telematics line.
        </p>

        <!-- Quick Live Documentation Filter -->
        <div class="doc-search-box mx-auto" style="max-width: 540px;">
            <div class="input-group input-group-lg shadow-sm rounded-pill overflow-hidden border">
                <span class="input-group-text bg-white border-0 ps-4">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input type="search" id="docProductSearch" class="form-control border-0 px-3 shadow-none" placeholder="Search devices or documentation..." aria-label="Search documentation">
            </div>
        </div>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <!-- Section: Product Documentation Hubs -->
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <div>
                <h2 class="h3 fw-bold text-dark mb-1">Products & Telematics Devices</h2>
                <p class="text-muted small mb-0">Select any Atlanta Systems device to access dedicated wiki categories and downloads.</p>
            </div>
            <span class="badge bg-light text-secondary border font-monospace px-3 py-2 rounded-pill">
                <?= count($products) ?> Devices
            </span>
        </div>

        <div class="row g-4 mb-5" id="docProductsGrid">
            <?php foreach ($products as $p): ?>
                <?php
                    $prodImageFilename = !empty($p['image']) && strtolower(trim((string)$p['image'])) !== 'null' ? trim($p['image']) : null;
                    $candidateImages = [];
                    if ($prodImageFilename) {
                        $candidateImages[] = $prodImageFilename;
                    }
                    if (!empty($p['pro_name'])) {
                        $candidateImages[] = trim($p['pro_name']) . '.webp';
                        $candidateImages[] = trim($p['pro_name']) . '.png';
                        $candidateImages[] = trim($p['pro_name']) . '.jpg';
                    }
                    $resolvedImg = null;
                    foreach ($candidateImages as $cand) {
                        if (is_file(FCPATH . 'assets/images/products/' . $cand)) {
                            $resolvedImg = $cand;
                            break;
                        }
                    }
                ?>
                <div class="col-md-6 col-lg-4 doc-product-item" data-search-term="<?= esc(strtolower($p['pro_name'] . ' ' . $p['title'] . ' ' . ($p['category_name'] ?? '')), 'attr') ?>">
                    <div class="doc-product-card card h-100 border rounded-3 p-3 transition shadow-none hover-shadow">
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <div class="doc-product-thumb-wrap flex-shrink-0">
                                <?php if ($resolvedImg): ?>
                                    <img src="<?= base_url('assets/images/products/' . esc($resolvedImg, 'attr')) ?>" 
                                         alt="<?= esc($p['pro_name'], 'attr') ?>" 
                                         class="doc-product-thumb"
                                         loading="lazy">
                                <?php else: ?>
                                    <div class="doc-product-thumb-placeholder">
                                        <svg width="28" height="28" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"/></svg>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="flex-grow-1 overflow-hidden">
                                <span class="badge bg-light text-muted border small mb-1"><?= esc($p['category_name']) ?></span>
                                <h4 class="h5 fw-bold text-dark mb-1 text-truncate"><?= esc($p['pro_name']) ?></h4>
                                <div class="text-muted small text-truncate"><?= esc($p['title']) ?></div>
                            </div>
                        </div>

                        <div class="doc-product-meta d-flex align-items-center gap-2 mb-3 small">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                <?= (int) ($p['article_count'] ?? 0) ?> Articles
                            </span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                <?= (int) ($p['document_count'] ?? 0) ?> Downloads
                            </span>
                            <?php if (!empty($p['pro_tech'])): ?>
                                <span class="badge bg-light text-secondary border"><?= esc($p['pro_tech']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="mt-auto pt-3 border-top d-flex align-items-center justify-content-between">
                            <a href="<?= site_url('product/' . $p['id']) ?>" class="btn btn-sm btn-outline-primary w-100 d-flex align-items-center justify-content-center gap-2">
                                <span>View Documentation Hub</span>
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">
            <!-- Left Column: Recently Updated Articles -->
            <div class="col-lg-7">
                <div class="card border rounded-3 p-4 h-100 shadow-none">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h3 class="h5 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Recently Updated Articles
                        </h3>
                        <span class="badge bg-light text-muted border">Latest Releases</span>
                    </div>

                    <?php if (empty($recentArticles)): ?>
                        <p class="text-muted small mb-0">No articles available.</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recentArticles as $art): ?>
                                <a href="<?= site_url('product/' . $art['pid'] . '/documentation/' . $art['wiki_category'] . '/' . ($art['slug'] ?: $art['id'])) ?>" 
                                   class="list-group-item list-group-item-action px-0 py-3 d-flex align-items-center justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="badge bg-light text-dark border"><?= esc($art['pro_name']) ?></span>
                                            <span class="text-muted small"><?= esc($art['category_name']) ?></span>
                                        </div>
                                        <div class="fw-semibold text-dark"><?= esc($art['title']) ?></div>
                                    </div>
                                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-muted flex-shrink-0 ms-2"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Right Column: Popular Downloadable Assets -->
            <div class="col-lg-5">
                <div class="card border rounded-3 p-4 h-100 shadow-none">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <h3 class="h5 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-success"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            Recent Document Releases
                        </h3>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Downloads</span>
                    </div>

                    <?php if (empty($recentDocs)): ?>
                        <p class="text-muted small mb-0">No documents uploaded yet.</p>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($recentDocs as $rd): ?>
                                <?php
                                    $fileExt = strtoupper($rd['file_ext'] ?: 'PDF');
                                    $typeLabel = \App\Models\ProductDocumentModel::DOC_TYPES[$rd['doc_type'] ?? ''] ?? 'Document';
                                ?>
                                <div class="list-group-item px-0 py-3 d-flex align-items-center justify-content-between">
                                    <div class="overflow-hidden pe-2">
                                        <div class="d-flex align-items-center gap-2 mb-1">
                                            <span class="badge bg-light text-primary border small font-monospace"><?= esc($fileExt) ?></span>
                                            <span class="text-muted small"><?= esc($rd['pro_name'] ?: 'Atlanta') ?></span>
                                        </div>
                                        <div class="fw-semibold text-dark text-truncate" title="<?= esc($rd['title']) ?>"><?= esc($rd['title']) ?></div>
                                    </div>
                                    <a href="<?= site_url('documentation/download/' . $rd['id']) ?>" class="btn btn-sm btn-outline-primary flex-shrink-0" download>
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Filter products on documentation landing page
document.addEventListener('input', function(e) {
    if (e.target && e.target.id === 'docProductSearch') {
        var query = e.target.value.toLowerCase().trim();
        var items = document.querySelectorAll('.doc-product-item');
        items.forEach(function(item) {
            var term = item.getAttribute('data-search-term') || '';
            item.style.display = (query === '' || term.indexOf(query) !== -1) ? '' : 'none';
        });
    }
});
</script>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
