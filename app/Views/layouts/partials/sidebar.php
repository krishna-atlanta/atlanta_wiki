<div class="wiki-sidebar-inner d-flex flex-column h-100">
    <!-- Mobile Offcanvas Header (visible on < lg) -->
    <div class="offcanvas-header d-lg-none border-bottom p-3">
        <a class="wiki-header-brand d-flex align-items-center gap-2 text-decoration-none" href="<?= base_url() ?>">
            <img src="<?= base_url('assets/images/atlanta-mark.svg') ?>" width="22" height="22" alt="Atlanta Systems">
            <div class="lh-1">
                <span class="text-dark fw-bold" style="font-size: 0.88rem;">ATLANTA</span>
                <span class="text-primary fw-semibold d-block" style="font-size: 0.68rem;">SYSTEMS WIKI</span>
            </div>
        </a>
        <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" data-bs-target="#wikiSidebar" aria-label="Close" id="wikiSidebarCloseBtn"></button>
    </div>

    <!-- Desktop Sidebar Header (visible on >= lg) -->
    <div class="wiki-sidebar-desktop-header d-none d-lg-flex align-items-center px-3 py-2 border-bottom bg-light-subtle" style="padding-left: 52px !important; min-height: 44px;">
        <span class="text-uppercase text-muted fw-bold" style="font-size: 0.65rem; letter-spacing: 0.08em;">Navigation</span>
    </div>

    <!-- Navigation Scroll Area -->
    <div class="wiki-sidebar-scroll flex-grow-1 overflow-y-auto px-2 py-3 offcanvas-body p-lg-0">
        <!-- Main / Home -->
        <ul class="nav flex-column mb-3">
            <li class="nav-item">
                <a class="wiki-nav-link <?= (current_url() === base_url() || current_url() === site_url('/') || current_url() === rtrim(site_url('/'), '/')) ? 'is-active' : '' ?>" 
                   href="<?= base_url() ?>">
                    <span class="wiki-nav-icon">
                        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    </span>
                    <span>Home</span>
                </a>
            </li>
        </ul>

        <?php if (session('portal_admin_id') && in_array(session('portal_admin_role'), ['super_admin', 'admin'], true)): ?>
        <!-- Admin Navigation Section (Visible only to authenticated admins) -->
        <div class="wiki-sidebar-section mb-3">
            <div class="wiki-sidebar-heading px-2 mb-1 text-uppercase text-primary fw-bold d-flex align-items-center justify-content-between" style="font-size: 0.68rem; letter-spacing: 0.08em;">
                <span>Admin Console</span>
                <span class="badge bg-primary-subtle text-primary" style="font-size: 0.60rem;">STAFF</span>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (str_contains(current_url(), 'admin/documentation')) ? 'is-active' : '' ?>" href="<?= site_url('admin/documentation') ?>" data-no-ajax>
                        <span class="wiki-nav-icon small">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        </span>
                        <span>Documentation Hub</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (str_contains(current_url(), 'admin/users')) ? 'is-active' : '' ?>" href="<?= site_url('admin/users') ?>" data-no-ajax>
                        <span class="wiki-nav-icon small">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        </span>
                        <span>Partner Registrations</span>
                    </a>
                </li>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Product Documentation Section -->
        <div class="wiki-sidebar-section mb-3">
            <div class="wiki-sidebar-heading px-2 mb-1 text-uppercase text-muted fw-bold" style="font-size: 0.68rem; letter-spacing: 0.08em;">
                Product Documentation
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (str_contains(current_url(), 'products/2')) ? 'is-active' : '' ?>" href="<?= site_url('products/2') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        </span>
                        <span>Vehicle Telematics</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (str_contains(current_url(), 'products/6')) ? 'is-active' : '' ?>" href="<?= site_url('products/6') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        </span>
                        <span>Asset Tracking</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link" href="<?= site_url('products/6') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                        <span>Personal Tracking</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (str_contains(current_url(), 'products/9')) ? 'is-active' : '' ?>" href="<?= site_url('products/9') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </span>
                        <span>IoT Modules</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (str_contains(current_url(), 'products/7')) ? 'is-active' : '' ?>" href="<?= site_url('products/7') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </span>
                        <span>Accessories</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Quick Links Section (Real Wiki Categories) -->
        <div class="wiki-sidebar-section mb-3">
            <div class="wiki-sidebar-heading px-2 mb-1 text-uppercase text-muted fw-bold" style="font-size: 0.68rem; letter-spacing: 0.08em;">
                Quick Links
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (current_url() === site_url('products')) ? 'is-active' : '' ?>" href="<?= site_url('products') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        </span>
                        <span>Product Directory</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (str_contains(current_url(), 'documentation/category/1') || str_contains(current_url(), 'documentation/1') || current_url() === site_url('user-guide')) ? 'is-active' : '' ?>" href="<?= site_url('documentation/category/1') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                        </span>
                        <span>Setup</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (str_contains(current_url(), 'documentation/category/2') || str_contains(current_url(), 'documentation/2') || current_url() === site_url('integration-guides')) ? 'is-active' : '' ?>" href="<?= site_url('documentation/category/2') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/></svg>
                        </span>
                        <span>Technical Manual</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (str_contains(current_url(), 'documentation/category/9') || str_contains(current_url(), 'documentation/9') || current_url() === site_url('troubleshooting')) ? 'is-active' : '' ?>" href="<?= site_url('documentation/category/9') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        </span>
                        <span>Troubleshooting</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (str_contains(current_url(), 'documentation/category/10') || str_contains(current_url(), 'documentation/10') || current_url() === site_url('faq')) ? 'is-active' : '' ?>" href="<?= site_url('documentation/category/10') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                        <span>FAQ</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Resources Section -->
        <div class="wiki-sidebar-section mb-3">
            <div class="wiki-sidebar-heading px-2 mb-1 text-uppercase text-muted fw-bold" style="font-size: 0.68rem; letter-spacing: 0.08em;">
                Resources
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (current_url() === site_url('release-notes') || current_url() === site_url('resources/release-notes')) ? 'is-active' : '' ?>" href="<?= site_url('release-notes') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </span>
                        <span>Release Notes</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (current_url() === site_url('api-reference') || current_url() === site_url('resources/api-reference')) ? 'is-active' : '' ?>" href="<?= site_url('api-reference') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <span>API Reference</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="wiki-nav-link <?= (current_url() === site_url('downloads') || current_url() === site_url('resources/downloads')) ? 'is-active' : '' ?>" href="<?= site_url('downloads') ?>">
                        <span class="wiki-nav-icon small">
                            <svg width="15" height="15" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        </span>
                        <span>Downloads</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <!-- Help Card at Bottom -->
    <div class="wiki-sidebar-footer p-3 border-top mt-auto">
        <div class="wiki-help-card p-3 rounded-3 border bg-white shadow-xs">
            <div class="d-flex align-items-center gap-2 mb-2">
                <div class="wiki-help-icon text-primary bg-primary-subtle rounded-circle p-1 d-inline-flex">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </div>
                <div class="fw-bold small text-dark">Need Help?</div>
            </div>
            <p class="text-muted smaller mb-2" style="font-size: 0.78rem; line-height: 1.4;">
                Can't find what you're looking for?
            </p>
            <a href="mailto:support@atlantasys.com" class="btn btn-xs btn-outline-primary w-100 py-1 fw-semibold d-flex align-items-center justify-content-center gap-1" style="font-size: 0.78rem;">
                <span>Contact Support</span>
                <span>&rarr;</span>
            </a>
        </div>
    </div>
</div>
