<?php if (! ($isAjax ?? false)): ?>
<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>
<?php endif; ?>
<div class="portal-fragment" data-portal-fragment data-page-title="<?= esc($pageTitle, 'attr') ?>">

<div class="wiki-dashboard-layout d-flex">
    <!-- LEFT SIDEBAR -->
    <aside class="wiki-sidebar-col offcanvas-lg offcanvas-start bg-white border-end flex-shrink-0" id="wikiSidebar" tabindex="-1" style="width: 250px;">
        <?= $this->include('layouts/partials/sidebar') ?>
    </aside>

    <!-- MAIN CONTENT -->
    <div class="wiki-main-col flex-grow-1 min-vw-0 p-3 p-lg-4">

        <!-- Breadcrumbs & Header -->
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item"><a href="<?= base_url() ?>" class="text-decoration-none">Home</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Search</li>
                </ol>
            </nav>
            <a href="<?= site_url('products') ?>" class="small text-primary fw-semibold text-decoration-none">&larr; Back to Catalog</a>
        </div>

        <div class="bg-white rounded-3 border p-3 p-lg-4 shadow-xs mb-4">
            <div class="row align-items-center g-3">
                <div class="col-md-7">
                    <h1 class="h4 fw-bold text-dark mb-1">
                        Search Results
                    </h1>
                    <?php if ($searchQuery !== ''): ?>
                        <p class="text-muted smaller mb-0">
                            Found <strong class="text-dark"><?= (int)$totalCount ?></strong> result<?= $totalCount === 1 ? '' : 's' ?> for <span class="badge bg-light text-primary border font-monospace">"<?= esc($searchQuery) ?>"</span>
                        </p>
                    <?php else: ?>
                        <p class="text-muted smaller mb-0">
                            Search documentation, hardware specifications, wiring schematics, and commands across the entire platform.
                        </p>
                    <?php endif; ?>
                </div>
                <div class="col-md-5">
                    <form class="position-relative" action="<?= site_url('search') ?>" method="get" id="searchPageForm">
                        <input type="search" name="q" class="form-control form-control-sm ps-4 pe-5 rounded-pill border" 
                               placeholder="Refine search query..." value="<?= esc($searchQuery) ?>" autocomplete="off">
                        <button type="submit" class="btn btn-sm btn-primary rounded-pill position-absolute top-50 end-0 translate-middle-y me-1 py-1 px-3" style="font-size: 0.76rem;">
                            Search
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Search Results Listing -->
        <?php if (!empty($results)): ?>
            <div class="d-flex flex-column gap-2 mb-4">
                <?php foreach ($results as $item): ?>
                    <div class="p-3 rounded-3 border bg-white shadow-xs hover-elevate transition-all">
                        <a href="<?= esc($item['url'], 'attr') ?>" class="text-decoration-none text-dark d-block">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-1 flex-wrap">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge <?= esc($item['badge_class']) ?> smaller">
                                        <?= esc($item['badge']) ?>
                                    </span>
                                    <span class="text-muted smaller">
                                        <?= esc($item['category']) ?>
                                    </span>
                                </div>
                                <span class="text-primary smaller fw-semibold d-inline-flex align-items-center gap-1">
                                    <span>Open</span>
                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                                </span>
                            </div>

                            <h3 class="h6 fw-bold text-dark mb-1 hover-primary">
                                <?= esc($item['title']) ?>
                            </h3>

                            <?php if (!empty($item['description'])): ?>
                                <p class="text-muted smaller mb-0" style="font-size: 0.82rem; line-height: 1.45;">
                                    <?= esc($item['description']) ?>
                                </p>
                            <?php endif; ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php elseif ($searchQuery !== ''): ?>
            <!-- No Results State -->
            <div class="p-5 rounded-3 border bg-white shadow-xs text-center my-3">
                <div class="p-3 rounded-circle bg-light d-inline-flex text-muted mb-3">
                    <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <h2 class="h5 fw-bold text-dark mb-2">No Matching Results Found</h2>
                <p class="text-muted small mb-4" style="max-width: 440px; margin: 0 auto;">
                    We couldn't find any products, categories, or technical documentation matching "<?= esc($searchQuery) ?>".
                </p>
                <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap">
                    <a href="<?= site_url('products') ?>" class="btn btn-sm btn-primary rounded-pill px-3 py-1 font-weight-semibold">Browse All Products</a>
                    <a href="<?= site_url('documentation') ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 py-1 font-weight-semibold">Documentation Hub</a>
                </div>
            </div>
        <?php else: ?>
            <!-- Empty Query State -->
            <div class="p-5 rounded-3 border bg-white shadow-xs text-center my-3">
                <div class="p-3 rounded-circle bg-primary-subtle text-primary d-inline-flex mb-3">
                    <svg width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <h2 class="h5 fw-bold text-dark mb-2">Search Atlanta Systems Documentation</h2>
                <p class="text-muted small mb-4" style="max-width: 460px; margin: 0 auto;">
                    Enter a model name, command, protocol, or topic in the search box to find hardware manuals, wiring pinouts, and engineering articles.
                </p>
                <div class="d-flex align-items-center justify-content-center gap-2 flex-wrap small">
                    <span class="text-muted fw-semibold">Try searching for:</span>
                    <a href="<?= site_url('search?q=E-101') ?>" class="badge bg-light text-dark border text-decoration-none py-1 px-2 rounded-pill hover-primary">E-101</a>
                    <a href="<?= site_url('search?q=Pinout') ?>" class="badge bg-light text-dark border text-decoration-none py-1 px-2 rounded-pill hover-primary">Pinout</a>
                    <a href="<?= site_url('search?q=SMS') ?>" class="badge bg-light text-dark border text-decoration-none py-1 px-2 rounded-pill hover-primary">SMS Commands</a>
                    <a href="<?= site_url('search?q=Telematics') ?>" class="badge bg-light text-dark border text-decoration-none py-1 px-2 rounded-pill hover-primary">Telematics</a>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

</div>
<?php if (! ($isAjax ?? false)): ?>
<?= $this->endSection() ?>
<?php endif; ?>
