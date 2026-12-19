<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<!-- ======================================================== -->
<!-- 1. OVERVIEW METRICS (4 CARDS)                             -->
<!-- ======================================================== -->
<div class="row g-3 mb-4">
    <!-- Total Products -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="<?= site_url('admin/documentation?tab=products') ?>" class="admin-metric-card metric-blue">
            <div class="admin-metric-content">
                <span class="admin-metric-label">Total Products</span>
                <span class="admin-metric-value"><?= number_format($metrics['total_products'] ?? 0) ?></span>
                <span class="admin-metric-desc">Hardware catalog models</span>
            </div>
            <div class="admin-metric-icon-wrap">
                <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
        </a>
    </div>

    <!-- Total Users -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="<?= site_url('admin/users?tab=all') ?>" class="admin-metric-card metric-indigo">
            <div class="admin-metric-content">
                <span class="admin-metric-label">Total Users</span>
                <span class="admin-metric-value"><?= number_format($metrics['total_users'] ?? 0) ?></span>
                <span class="admin-metric-desc">Registered partner accounts</span>
            </div>
            <div class="admin-metric-icon-wrap">
                <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
        </a>
    </div>

    <!-- Pending Approvals -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="<?= site_url('admin/users?tab=pending') ?>" class="admin-metric-card metric-amber">
            <div class="admin-metric-content">
                <span class="admin-metric-label">Pending Approvals</span>
                <span class="admin-metric-value" id="metricPendingApprovals"><?= number_format($metrics['pending_approvals'] ?? 0) ?></span>
                <span class="admin-metric-desc"><?= ($metrics['pending_approvals'] ?? 0) > 0 ? 'Requires administrator review' : 'All accounts up to date' ?></span>
            </div>
            <div class="admin-metric-icon-wrap">
                <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </div>
        </a>
    </div>

    <!-- Total Documents -->
    <div class="col-12 col-sm-6 col-xl-3">
        <a href="<?= site_url('admin/documents') ?>" class="admin-metric-card metric-emerald">
            <div class="admin-metric-content">
                <span class="admin-metric-label">Total Documents</span>
                <span class="admin-metric-value"><?= number_format($metrics['total_documents'] ?? 0) ?></span>
                <span class="admin-metric-desc">Manuals, datasheets & firmware</span>
            </div>
            <div class="admin-metric-icon-wrap">
                <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                </svg>
            </div>
        </a>
    </div>
</div>

<!-- ======================================================== -->
<!-- 2. MAIN DASHBOARD CONTENT GRID                           -->
<!-- ======================================================== -->
<div class="row g-4">
    <!-- LEFT COLUMN (PENDING APPROVALS & RECENT ACTIVITY) -->
    <div class="col-12 col-xl-7">
        
        <!-- PENDING USER APPROVALS -->
        <div class="admin-card">
            <div class="admin-card-header">
                <div class="d-flex align-items-center gap-2">
                    <h2 class="admin-card-title">
                        <svg width="20" height="20" fill="none" stroke="#D97706" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <span>Pending User Approvals</span>
                    </h2>
                    <span class="badge <?= ($metrics['pending_approvals'] ?? 0) > 0 ? 'bg-warning-subtle text-warning border border-warning-subtle' : 'bg-light text-muted border' ?>" id="badgePendingCount">
                        <?= (int) ($metrics['pending_approvals'] ?? 0) ?> Pending
                    </span>
                </div>
                <a href="<?= site_url('admin/users?tab=pending') ?>" class="small text-primary text-decoration-none fw-semibold d-inline-flex align-items-center gap-1">
                    <span>View All Requests</span>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="table-responsive-mobile">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>User / Partner</th>
                            <th>Email Address</th>
                            <th>Registered On</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="pendingApprovalsTbody">
                        <?php if (empty($pendingUsers)): ?>
                            <tr id="pendingEmptyRow">
                                <td colspan="4" class="text-center py-5">
                                    <div class="d-flex flex-column align-items-center justify-content-center">
                                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center mb-3" style="width: 52px; height: 52px;">
                                            <svg width="24" height="24" fill="none" stroke="#10B981" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        </div>
                                        <div class="fw-semibold text-dark mb-1">All Caught Up!</div>
                                        <p class="text-muted small mb-0">There are currently no partner registrations awaiting approval.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pendingUsers as $user): ?>
                                <tr id="pendingRow_<?= (int) $user['id'] ?>">
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-avatar-sm">
                                                <?= strtoupper(substr($user['name'] ?: 'P', 0, 1)) ?>
                                            </div>
                                            <div>
                                                <div class="user-name-text"><?= esc($user['name']) ?></div>
                                                <?php if (!empty($user['phone'])): ?>
                                                    <div class="user-sub-text"><?= esc($user['phone']) ?></div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="text-dark small font-monospace"><?= esc($user['email']) ?></span>
                                    </td>
                                    <td>
                                        <span class="text-muted small">
                                            <?= !empty($user['state_created_at']) ? date('d M Y, h:i A', strtotime($user['state_created_at'])) : 'Recent' ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <!-- Approve Button Form -->
                                            <form method="post" action="<?= site_url('admin/users/approve') ?>" class="d-inline m-0 p-0 js-pending-action-form js-form-approve">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="user_id" value="<?= esc($user['id']) ?>">
                                                <button type="submit" class="btn btn-sm btn-success py-1 px-2 d-inline-flex align-items-center gap-1 rounded-2" style="font-size: 0.78rem;" title="Approve Registration">
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                    <span>Approve</span>
                                                </button>
                                            </form>

                                            <!-- Reject Button Form -->
                                            <form method="post" action="<?= site_url('admin/users/reject') ?>" class="d-inline m-0 p-0 js-pending-action-form js-form-reject">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="user_id" value="<?= esc($user['id']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2 d-inline-flex align-items-center gap-1 rounded-2" style="font-size: 0.78rem;" title="Reject Registration">
                                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    <span>Reject</span>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="pendingEmptyRow" style="display: none;">
                                <td colspan="4" class="text-center py-5">
                                    <div class="d-flex flex-column align-items-center justify-content-center">
                                        <div class="rounded-circle bg-light d-flex align-items-center justify-content-center mb-3" style="width: 52px; height: 52px;">
                                            <svg width="24" height="24" fill="none" stroke="#10B981" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        </div>
                                        <div class="fw-semibold text-dark mb-1">All Caught Up!</div>
                                        <p class="text-muted small mb-0">All pending partner registrations have been processed.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RECENT ACTIVITY STREAM -->
        <div class="admin-card" id="recent-activity">
            <div class="admin-card-header">
                <div class="d-flex align-items-center gap-2">
                    <h2 class="admin-card-title">
                        <svg width="20" height="20" fill="none" stroke="#1E60FF" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Recent Activity</span>
                    </h2>
                    <span class="badge bg-light text-muted border">Latest 5</span>
                </div>
            </div>
            <div class="admin-card-body p-0">
                <?php if (empty($recentActivities)): ?>
                    <div class="p-4 text-center text-muted small">
                        No activity records found.
                    </div>
                <?php else: ?>
                    <div class="activity-stream px-3 py-2">
                        <?php foreach ($recentActivities as $act): ?>
                            <div class="activity-item">
                                <div class="activity-icon-wrap activity-icon-<?= esc($act['category']) ?>">
                                    <?php if ($act['category'] === 'user'): ?>
                                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    <?php elseif ($act['category'] === 'document'): ?>
                                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    <?php elseif ($act['category'] === 'release'): ?>
                                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>
                                    <?php else: ?>
                                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <?php endif; ?>
                                </div>
                                <div class="activity-body">
                                    <div class="activity-title">
                                        <span><?= esc($act['title']) ?></span>
                                        <span class="badge <?= esc($act['badge_class']) ?>" style="font-size: 0.68rem;"><?= esc($act['badge']) ?></span>
                                        <span class="activity-time"><?= date('d M Y, h:i A', $act['sort_time']) ?></span>
                                    </div>
                                    <div class="activity-desc"><?= esc($act['description']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>

    <!-- RIGHT COLUMN (QUICK ACTIONS & PRODUCT/WIKI STATUS) -->
    <div class="col-12 col-xl-5">
        
        <!-- QUICK ACTIONS -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">
                    <svg width="20" height="20" fill="none" stroke="#1E60FF" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                    <span>Quick Actions</span>
                </h2>
                <span class="small text-muted">Management Shortcuts</span>
            </div>
            <div class="admin-card-body">
                <div class="row g-2 g-md-3">
                    <!-- Add Product -->
                    <div class="col-12 col-sm-6">
                        <a href="<?= site_url('admin/documentation?tab=products&action=new') ?>" class="quick-action-card">
                            <div class="qa-icon-wrap qa-blue">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                </svg>
                            </div>
                            <div class="qa-content">
                                <div class="qa-label">Add Product</div>
                                <div class="qa-hint">Create a product entry</div>
                            </div>
                        </a>
                    </div>

                    <!-- Add Wiki Content -->
                    <div class="col-12 col-sm-6">
                        <a href="<?= site_url('admin/documentation?tab=content&action=new') ?>" class="quick-action-card">
                            <div class="qa-icon-wrap qa-purple">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </div>
                            <div class="qa-content">
                                <div class="qa-label">Add Wiki Content</div>
                                <div class="qa-hint">Create or update Wiki content</div>
                            </div>
                        </a>
                    </div>

                    <!-- Upload Document -->
                    <div class="col-12 col-sm-6">
                        <a href="<?= site_url('admin/documents?action=upload') ?>" class="quick-action-card">
                            <div class="qa-icon-wrap qa-emerald">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                                </svg>
                            </div>
                            <div class="qa-content">
                                <div class="qa-label">Upload Document</div>
                                <div class="qa-hint">Upload product files</div>
                            </div>
                        </a>
                    </div>

                    <!-- Manage Users -->
                    <div class="col-12 col-sm-6">
                        <a href="<?= site_url('admin/users') ?>" class="quick-action-card">
                            <div class="qa-icon-wrap qa-cyan">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                            </div>
                            <div class="qa-content">
                                <div class="qa-label">Manage Users</div>
                                <div class="qa-hint">View and manage users</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- PRODUCT & WIKI STATUS -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">
                    <svg width="20" height="20" fill="none" stroke="#10B981" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <span>Product & Wiki Status</span>
                </h2>
                <span class="badge bg-light text-muted border">Live Sync</span>
            </div>
            <div class="admin-card-body p-3">
                <!-- Products Progress -->
                <div class="status-indicator-row mb-3">
                    <div class="status-label-group">
                        <span class="text-dark">Published Products</span>
                        <span class="text-primary font-monospace"><?= (int) $productWikiStatus['published_products'] ?> / <?= (int) $productWikiStatus['total_products'] ?> (<?= (int) $productWikiStatus['product_pct'] ?>%)</span>
                    </div>
                    <div class="status-progress-track">
                        <div class="status-progress-fill-primary" style="width: <?= (int) $productWikiStatus['product_pct'] ?>%;"></div>
                        <div class="status-progress-fill-slate" style="width: <?= 100 - (int) $productWikiStatus['product_pct'] ?>%;"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1 small text-muted" style="font-size: 0.76rem;">
                        <span><span class="d-inline-block rounded-circle bg-primary me-1" style="width: 7px; height: 7px;"></span> Live (<?= (int) $productWikiStatus['published_products'] ?>)</span>
                        <span><span class="d-inline-block rounded-circle bg-secondary me-1" style="width: 7px; height: 7px;"></span> Unpublished / Draft (<?= (int) $productWikiStatus['draft_products'] ?>)</span>
                    </div>
                </div>

                <hr class="my-2 text-muted opacity-25">

                <!-- Wiki Articles Progress -->
                <div class="status-indicator-row mb-0">
                    <div class="status-label-group">
                        <span class="text-dark">Wiki Articles</span>
                        <span class="text-success font-monospace"><?= (int) $productWikiStatus['published_articles'] ?> / <?= (int) $productWikiStatus['total_articles'] ?> (<?= (int) $productWikiStatus['article_pct'] ?>%)</span>
                    </div>
                    <div class="status-progress-track">
                        <div class="status-progress-fill-primary bg-success" style="width: <?= (int) $productWikiStatus['article_pct'] ?>%;"></div>
                        <div class="status-progress-fill-slate" style="width: <?= 100 - (int) $productWikiStatus['article_pct'] ?>%;"></div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1 small text-muted" style="font-size: 0.76rem;">
                        <span><span class="d-inline-block rounded-circle bg-success me-1" style="width: 7px; height: 7px;"></span> Published (<?= (int) $productWikiStatus['published_articles'] ?>)</span>
                        <span><span class="d-inline-block rounded-circle bg-secondary me-1" style="width: 7px; height: 7px;"></span> Draft / Inactive (<?= (int) $productWikiStatus['draft_articles'] ?>)</span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?= $this->endSection() ?>

