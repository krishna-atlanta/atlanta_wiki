<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Atlanta Systems Enterprise Wiki Administration Dashboard.">
    <title><?= esc($pageTitle ?? 'Admin Dashboard - Atlanta Systems') ?></title>
    
    <meta name="csrf-token" content="<?= csrf_hash() ?>">
    <meta name="site-base" content="<?= rtrim(site_url(), '/') ?>">

    <!-- Preload sidebar state to prevent layout flash on desktop -->
    <script>
        (function() {
            if (window.innerWidth >= 992 && localStorage.getItem('admin_sidebar_collapsed') === 'true') {
                document.documentElement.classList.add('preload-admin-collapsed');
            }
        })();
    </script>
    <style>
        .preload-admin-collapsed body.admin-body .admin-sidebar { width: 72px !important; }
        .preload-admin-collapsed body.admin-body .admin-main-wrapper { margin-left: 72px !important; }
        .preload-admin-collapsed body.admin-body .admin-header { left: 72px !important; }
        .preload-admin-collapsed body.admin-body .admin-brand-text,
        .preload-admin-collapsed body.admin-body .admin-brand-badge,
        .preload-admin-collapsed body.admin-body .admin-menu-header,
        .preload-admin-collapsed body.admin-body .admin-nav-text,
        .preload-admin-collapsed body.admin-body .admin-nav-badge,
        .preload-admin-collapsed body.admin-body .admin-footer-text { display: none !important; }
        .preload-admin-collapsed body.admin-body .admin-sidebar-brand { justify-content: center !important; padding: 0 !important; }
        .preload-admin-collapsed body.admin-body .admin-nav-item { justify-content: center !important; padding: 0.65rem 0 !important; }
    </style>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 & Admin Dashboard CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/admin_dashboard.css?v=' . filemtime(FCPATH . 'assets/css/admin_dashboard.css')) ?>" rel="stylesheet">
</head>
<body class="admin-body">

    <!-- Mobile Sidebar Backdrop -->
    <div class="admin-sidebar-backdrop" id="adminSidebarBackdrop" aria-hidden="true"></div>

    <!-- ======================================================== -->
    <!-- LEFT SIDEBAR                                             -->
    <!-- ======================================================== -->
    <aside class="admin-sidebar" id="adminSidebar">
        <!-- Brand Header -->
        <a href="<?= site_url('admin/dashboard') ?>" class="admin-sidebar-brand">
            <div class="admin-brand-icon">
                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </div>
            <span class="admin-brand-text">Atlanta Wiki</span>
            <span class="admin-brand-badge">Admin</span>
        </a>

        <!-- Sidebar Navigation Menu -->
        <nav class="admin-sidebar-menu">
            <!-- MAIN -->
            <div class="admin-menu-header">Main</div>
            <a href="<?= site_url('admin/dashboard') ?>" class="admin-nav-item <?= ($currentNav ?? '') === 'dashboard' ? 'active' : '' ?>">
                <span class="admin-nav-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                </span>
                <span class="admin-nav-text">Dashboard</span>
            </a>

            <!-- CONTENT MANAGEMENT -->
            <div class="admin-menu-header">Content Management</div>
            <a href="<?= site_url('admin/products') ?>" class="admin-nav-item <?= ($currentNav ?? '') === 'products' ? 'active' : '' ?>">
                <span class="admin-nav-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </span>
                <span class="admin-nav-text">Products</span>
            </a>
            <a href="<?= site_url('admin/wiki') ?>" class="admin-nav-item <?= ($currentNav ?? '') === 'content' ? 'active' : '' ?>">
                <span class="admin-nav-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </span>
                <span class="admin-nav-text">Wiki Content</span>
            </a>
            <a href="<?= site_url('admin/documents') ?>" class="admin-nav-item <?= ($currentNav ?? '') === 'documents' ? 'active' : '' ?>">
                <span class="admin-nav-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                </span>
                <span class="admin-nav-text">Documents</span>
            </a>
            <a href="<?= site_url('admin/categories') ?>" class="admin-nav-item <?= in_array(($currentNav ?? ''), ['categories', 'subcategories'], true) ? 'active' : '' ?>">
                <span class="admin-nav-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                </span>
                <span class="admin-nav-text">Categories & Subcategories</span>
            </a>

            <!-- USER MANAGEMENT -->
            <div class="admin-menu-header">User Management</div>
            <a href="<?= site_url('admin/users?tab=pending') ?>" class="admin-nav-item <?= ($currentNav ?? '') === 'user_approvals' ? 'active' : '' ?>">
                <span class="admin-nav-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </span>
                <span class="admin-nav-text">User Approvals</span>
                <?php if (!empty($metrics['pending_approvals']) && $metrics['pending_approvals'] > 0): ?>
                    <span class="admin-nav-badge bg-warning text-dark" id="sidebarPendingBadge"><?= (int) $metrics['pending_approvals'] ?></span>
                <?php endif; ?>
            </a>
            <a href="<?= site_url('admin/users?tab=all') ?>" class="admin-nav-item <?= ($currentNav ?? '') === 'all_users' ? 'active' : '' ?>">
                <span class="admin-nav-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                </span>
                <span class="admin-nav-text">All Users</span>
            </a>

            <!-- PORTAL MANAGEMENT -->
            <div class="admin-menu-header">Portal Management</div>
            <a href="<?= site_url('admin/dashboard#recent-activity') ?>" class="admin-nav-item">
                <span class="admin-nav-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </span>
                <span class="admin-nav-text">Activity Logs</span>
            </a>
            <a href="<?= site_url('admin/documentation?tab=releasenotes') ?>" class="admin-nav-item <?= ($currentNav ?? '') === 'release_notes' ? 'active' : '' ?>">
                <span class="admin-nav-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                </span>
                <span class="admin-nav-text">Announcements & Release Notes</span>
            </a>
            <a href="<?= site_url('admin/documentation') ?>" class="admin-nav-item">
                <span class="admin-nav-icon">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <span class="admin-nav-text">Settings & Hub</span>
            </a>
        </nav>

        <!-- Sidebar Footer -->
        <div class="admin-sidebar-footer">
            <a href="<?= base_url() ?>" target="_blank" class="admin-nav-item text-secondary py-1 px-2" style="font-size: 0.8rem;">
                <span class="admin-nav-icon">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </span>
                <span class="admin-footer-text">Live Wiki Portal</span>
            </a>
        </div>
    </aside>

    <!-- ======================================================== -->
    <!-- TOP HEADER                                               -->
    <!-- ======================================================== -->
    <header class="admin-header">
        <div class="admin-header-left">
            <button type="button" class="admin-sidebar-toggle-btn" id="adminSidebarToggle" title="Toggle Sidebar" aria-label="Toggle Navigation">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <div>
                <h1 class="admin-header-title"><?= esc($headerTitle ?? 'Admin Dashboard') ?></h1>
                <p class="admin-header-subtitle"><?= esc($headerSubtitle ?? ('Welcome back, ' . ($adminUsername ?? 'Administrator'))) ?></p>
            </div>
        </div>

        <div class="admin-header-right">
            <!-- Link to live portal -->
            <a href="<?= base_url() ?>" target="_blank" class="btn btn-sm btn-light border rounded-pill d-none d-md-inline-flex align-items-center gap-1 py-1 px-3" style="font-size: 0.8rem;">
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                <span>Live Portal</span>
            </a>

            <!-- Notification Bell Icon -->
            <a href="<?= site_url('admin/users?tab=pending') ?>" class="admin-header-action-btn" title="Pending Notifications" aria-label="Notifications">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                </svg>
                <?php if (!empty($metrics['pending_approvals']) && $metrics['pending_approvals'] > 0): ?>
                    <span class="admin-notification-badge" title="<?= (int) $metrics['pending_approvals'] ?> pending registrations"></span>
                <?php endif; ?>
            </a>

            <!-- Profile Dropdown -->
            <div class="dropdown">
                <button class="admin-profile-pill" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="adminProfileDropdown">
                    <div class="admin-avatar">
                        <?= strtoupper(substr($adminUsername ?? 'A', 0, 1)) ?>
                    </div>
                    <div class="admin-profile-meta">
                        <div class="admin-profile-name"><?= esc($adminUsername ?? 'Admin') ?></div>
                        <div class="admin-profile-role"><?= esc(ucwords(str_replace('_', ' ', $adminRole ?? 'super_admin'))) ?></div>
                    </div>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-muted ms-1"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow border rounded-3 p-2" style="min-width: 220px;" aria-labelledby="adminProfileDropdown">
                    <li class="px-3 py-2 border-bottom mb-1">
                        <div class="fw-bold text-dark small"><?= esc($adminUsername ?? 'Administrator') ?></div>
                        <div class="smaller text-muted text-uppercase" style="font-size: 0.68rem; letter-spacing: 0.05em;"><?= esc(strtoupper(str_replace('_', ' ', $adminRole ?? 'super_admin'))) ?></div>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 small rounded-2 d-flex align-items-center gap-2" href="<?= site_url('admin/documentation') ?>">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Documentation Hub</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 small rounded-2 d-flex align-items-center gap-2" href="<?= site_url('admin/users') ?>">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                            <span>Partner Registrations</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 small rounded-2 d-flex align-items-center gap-2" href="<?= base_url() ?>" target="_blank">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                            <span>Live Portal</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <form method="post" action="<?= site_url('admin/logout') ?>" class="m-0 p-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item py-2 small rounded-2 text-danger d-flex align-items-center gap-2">
                                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                <span>Sign Out</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- ======================================================== -->
    <!-- MAIN WORKSPACE                                           -->
    <!-- ======================================================== -->
    <main class="admin-main-wrapper" id="adminMain">
        <div class="admin-container">
            <?php if (session('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4 shadow-xs rounded-3 border-danger-subtle" role="alert">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div class="flex-grow-1"><?= esc(session('error')) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (session('success')): ?>
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4 shadow-xs rounded-3 border-success-subtle" role="alert">
                    <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <div class="flex-grow-1"><?= esc(session('success')) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </div>
    </main>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url('assets/js/admin_dashboard.js?v=' . filemtime(FCPATH . 'assets/js/admin_dashboard.js')) ?>"></script>
    <?= $this->renderSection('scripts') ?>
</body>
</html>
