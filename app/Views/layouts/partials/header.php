<header class="site-header sticky-top bg-white border-bottom shadow-xs">
    <div class="container-fluid px-3 px-lg-4">
        <div class="d-flex align-items-center justify-content-between py-2" style="min-height: 54px;">
            <!-- 1. LEFT: Logo (with mobile sidebar toggler) -->
            <div class="d-flex align-items-center gap-2 gap-sm-3">
                <button class="btn btn-sm btn-light border d-lg-none p-1 p-sm-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#wikiSidebar" aria-controls="wikiSidebar" aria-label="Toggle Navigation">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>

                <a class="wiki-header-brand wiki-sidebar-brand d-flex align-items-center gap-2 text-decoration-none" href="<?= base_url() ?>">
                    <div class="wiki-brand-logo-icon flex-shrink-0">
                        <img src="<?= base_url('assets/images/atlanta-mark.svg') ?>" width="24" height="24" alt="Atlanta Systems">
                    </div>
                    <div class="wiki-brand-titles lh-1">
                        <div class="wiki-brand-main text-dark fw-bold" style="letter-spacing: -0.02em; font-size: 0.88rem;">
                            ATLANTA
                        </div>
                        <div class="wiki-brand-subtitle text-primary fw-semibold" style="font-size: 0.65rem; letter-spacing: 0.04em;">
                            SYSTEMS WIKI
                        </div>
                    </div>
                </a>
            </div>

            <!-- 2. DESKTOP SEARCH BAR (>= 768px) -->
            <div class="header-search-container flex-grow-1 mx-3 mx-lg-4 d-none d-md-block" style="max-width: 480px;">
                <form class="header-search-form position-relative" id="headerSearchForm" role="search" action="<?= site_url('search') ?>" method="get">
                    <span class="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" aria-hidden="true">
                        <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input id="headerSearch" name="q" type="search" class="form-control form-control-sm ps-5 pe-5 py-2 rounded-pill bg-light border-0" 
                           placeholder="Search documentation, products, guides..." autocomplete="off" style="font-size: 0.85rem;" value="<?= esc($searchQuery ?? '') ?>">
                    <span class="position-absolute top-50 end-0 translate-middle-y me-3 d-none d-sm-inline">
                        <kbd class="badge bg-white text-muted border py-1 px-1 font-monospace" style="font-size: 0.68rem;">Ctrl K</kbd>
                    </span>
                </form>
            </div>

            <!-- 3. RIGHT: Products | Support | Theme | User/Auth -->
            <div class="d-flex align-items-center gap-2 gap-md-3">
                <nav class="d-none d-md-flex align-items-center gap-3">
                    <a href="<?= site_url('products') ?>" class="text-decoration-none text-muted small fw-medium hover-primary">Products</a>
                    <a href="<?= site_url('downloads') ?>" class="text-decoration-none text-muted small fw-medium hover-primary">Downloads</a>
                    <a href="mailto:support@atlantasys.com" class="text-decoration-none text-muted small fw-medium hover-primary">Support</a>
                </nav>

                <!-- Theme Icon Toggle -->
                <button id="portalThemeToggle" class="btn btn-sm btn-light rounded-circle p-2 text-muted border-0 d-inline-flex align-items-center justify-content-center" type="button" data-theme-toggle aria-label="Toggle theme" title="Toggle theme (Light / Dark)">
                    <svg class="theme-icon-sun d-none" width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <svg class="theme-icon-moon" width="17" height="17" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                </button>

                <!-- User Area: Admin, Logged-In Partner, or Guest -->
                <?php if (session('portal_admin_id') && in_array(session('portal_admin_role'), ['super_admin', 'admin'], true)): ?>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light border rounded-pill d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="portalAdminDropdown">
                            <span class="rounded-circle bg-dark text-white d-inline-flex align-items-center justify-content-center fw-bold" style="width: 24px; height: 24px; font-size: 0.70rem;" title="Administrator">
                                A
                            </span>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold px-2 py-1" style="font-size: 0.72rem;">
                                Admin
                            </span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="min-width: 220px;" aria-labelledby="portalAdminDropdown">
                            <li class="px-3 py-2 border-bottom">
                                <div class="small fw-bold text-dark d-flex align-items-center justify-content-between">
                                    <span><?= esc(session('portal_admin_username') ?: 'Administrator') ?></span>
                                    <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;"><?= esc(strtoupper(str_replace('_', ' ', (string) session('portal_admin_role')))) ?></span>
                                </div>
                                <div class="smaller text-muted">Admin Console</div>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 small d-flex align-items-center gap-2" href="<?= site_url('admin/documentation') ?>" data-no-ajax>
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    <span>Documentation Hub</span>
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item py-2 small d-flex align-items-center gap-2" href="<?= site_url('admin/users') ?>" data-no-ajax>
                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                    <span>Partner Registrations</span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form method="post" action="<?= site_url('admin/logout') ?>" class="m-0 p-0" data-no-ajax>
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item py-2 small text-danger d-flex align-items-center gap-2">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        <span>Sign Out</span>
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php elseif (session('auth_user_id') && session('auth_user_authenticated')): ?>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-light border rounded-pill d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold" style="width: 24px; height: 24px; font-size: 0.72rem;">
                                <?= strtoupper(substr(session('auth_user_name') ?: 'P', 0, 1)) ?>
                            </span>
                            <span class="small fw-semibold text-dark d-none d-sm-inline">
                                <?= esc(session('auth_user_name') ?: 'Partner') ?>
                            </span>
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border" style="min-width: 200px;">
                            <li class="px-3 py-2 border-bottom">
                                <div class="small fw-bold text-dark"><?= esc(session('auth_user_name')) ?></div>
                                <div class="smaller text-muted text-truncate"><?= esc(session('auth_user_email')) ?></div>
                            </li>
                            <li><a class="dropdown-item py-2 small" href="<?= site_url('documentation') ?>">Documentation Hub</a></li>
                            <li><a class="dropdown-item py-2 small" href="<?= site_url('products') ?>">Product Directory</a></li>
                            <li><a class="dropdown-item py-2 small" href="<?= site_url('downloads') ?>">Firmware & Downloads</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form method="post" action="<?= site_url('logout') ?>" class="m-0 p-0" data-no-ajax>
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item py-2 small text-danger d-flex align-items-center gap-2">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?= site_url('login') ?>" class="btn btn-sm btn-outline-secondary py-1 px-3 rounded-pill" style="font-size: 0.82rem;">Sign In</a>
                        <a href="<?= site_url('register') ?>" class="btn btn-sm btn-primary py-1 px-3 rounded-pill" style="font-size: 0.82rem;">Register</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- MOBILE SEARCH ROW (< 768px) -->
        <div class="header-mobile-search-wrap pb-2 pt-1 d-md-none">
            <form class="header-search-form position-relative w-100" id="headerMobileSearchForm" role="search" action="<?= site_url('search') ?>" method="get">
                <span class="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" aria-hidden="true">
                    <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </span>
                <input id="headerMobileSearch" name="q" type="search" class="form-control form-control-sm ps-5 pe-3 py-2 rounded-pill bg-light border-0 w-100" 
                       placeholder="Search documentation, products, guides..." autocomplete="off" style="font-size: 0.82rem;" value="<?= esc($searchQuery ?? '') ?>">
            </form>
        </div>
    </div>
</header>
