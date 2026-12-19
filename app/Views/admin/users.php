<?= $this->extend('layouts/portal') ?>
<?= $this->section('content') ?>

<section class="products-section">
    <div class="container">
        <!-- Admin Navigation / Breadcrumb -->
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <ul class="breadcrumb-trail mb-0" aria-label="Breadcrumb">
                <li><a href="<?= base_url() ?>">Home</a></li>
                <li class="breadcrumb-separator">/</li>
                <li><span>Admin Console</span></li>
                <li class="breadcrumb-separator">/</li>
                <li class="text-primary font-weight-bold" aria-current="page">Partner Registrations</li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <a href="<?= site_url('admin/documentation') ?>" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1" data-no-ajax>
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    <span>Documentation Hub</span>
                </a>
                <form method="post" action="<?= site_url('admin/logout') ?>" class="mb-0" data-no-ajax>
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-atlanta-outline btn-sm">
                        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        <span>Sign Out</span>
                    </button>
                </form>
            </div>
        </div>

        <?php if (session('error')): ?>
            <div class="alert-custom alert-danger-custom" role="alert">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span><?= esc(session('error')) ?></span>
            </div>
        <?php endif; ?>

        <?php if (session('success')): ?>
            <div class="alert-custom alert-success-custom" role="alert">
                <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span><?= esc(session('success')) ?></span>
            </div>
        <?php endif; ?>

        <!-- Table Card Container -->
        <div class="admin-table-container">
            <div class="admin-table-header">
                <div>
                    <h1>Partner User Management</h1>
                    <p class="text-muted small mb-0">Review pending partner registrations, inspect approved access, and manage partner accounts.</p>
                </div>
                <div class="admin-stats-pill">
                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span><?= count($users) ?> Displayed (<?= ucfirst($currentTab) ?>)</span>
                </div>
            </div>

            <!-- Status Tabs & Search Bar -->
            <div class="px-3 pt-3 pb-2 border-bottom bg-light-subtle d-flex flex-wrap align-items-center justify-content-between gap-3">
                <ul class="nav nav-pills gap-1 mb-0" role="tablist">
                    <li class="nav-item">
                        <a href="<?= site_url('admin/users') . '?tab=pending' . ($search !== '' ? '&q=' . urlencode($search) : '') ?>" 
                           class="nav-link btn-sm rounded-pill px-3 py-1 <?= $currentTab === 'pending' ? 'active fw-bold' : 'text-secondary' ?>">
                            <span>Pending Approval</span>
                            <span class="badge <?= $currentTab === 'pending' ? 'bg-white text-primary' : 'bg-warning-subtle text-warning border border-warning-subtle' ?> ms-1">
                                <?= (int) ($counts['pending'] ?? 0) ?>
                            </span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/users') . '?tab=approved' . ($search !== '' ? '&q=' . urlencode($search) : '') ?>" 
                           class="nav-link btn-sm rounded-pill px-3 py-1 <?= $currentTab === 'approved' ? 'active fw-bold' : 'text-secondary' ?>">
                            <span>Approved</span>
                            <span class="badge <?= $currentTab === 'approved' ? 'bg-white text-primary' : 'bg-success-subtle text-success border border-success-subtle' ?> ms-1">
                                <?= (int) ($counts['approved'] ?? 0) ?>
                            </span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/users') . '?tab=rejected' . ($search !== '' ? '&q=' . urlencode($search) : '') ?>" 
                           class="nav-link btn-sm rounded-pill px-3 py-1 <?= $currentTab === 'rejected' ? 'active fw-bold' : 'text-secondary' ?>">
                            <span>Rejected</span>
                            <span class="badge <?= $currentTab === 'rejected' ? 'bg-white text-primary' : 'bg-danger-subtle text-danger border border-danger-subtle' ?> ms-1">
                                <?= (int) ($counts['rejected'] ?? 0) ?>
                            </span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="<?= site_url('admin/users') . '?tab=all' . ($search !== '' ? '&q=' . urlencode($search) : '') ?>" 
                           class="nav-link btn-sm rounded-pill px-3 py-1 <?= $currentTab === 'all' ? 'active fw-bold' : 'text-secondary' ?>">
                            <span>All Users</span>
                            <span class="badge <?= $currentTab === 'all' ? 'bg-white text-primary' : 'bg-secondary-subtle text-secondary border border-secondary-subtle' ?> ms-1">
                                <?= (int) ($counts['all'] ?? 0) ?>
                            </span>
                        </a>
                    </li>
                </ul>

                <form method="get" action="<?= site_url('admin/users') ?>" class="d-flex align-items-center gap-2 mb-0" style="min-width: 260px;">
                    <input type="hidden" name="tab" value="<?= esc($currentTab) ?>">
                    <div class="input-group input-group-sm">
                        <input type="search" name="q" value="<?= esc($search) ?>" class="form-control" placeholder="Search name or email..." aria-label="Search users">
                        <button class="btn btn-outline-primary" type="submit" title="Search">
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </button>
                        <?php if ($search !== ''): ?>
                            <a href="<?= site_url('admin/users') . '?tab=' . esc($currentTab) ?>" class="btn btn-outline-secondary" title="Clear search">
                                &times;
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table admin-table-custom">
                    <thead>
                        <tr>
                            <th>Applicant</th>
                            <th>Contact Phone</th>
                            <th>Email Verified</th>
                            <th>Submitted Date</th>
                            <th>Status & Review</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td>
                                    <div class="admin-user-cell">
                                        <div class="user-avatar-initial" aria-hidden="true">
                                            <?= esc(strtoupper(substr(trim($user['name'] ?: 'U'), 0, 1))) ?>
                                        </div>
                                        <div>
                                            <div class="user-name"><?= esc($user['name']) ?></div>
                                            <div class="text-muted small"><?= esc($user['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="font-monospace small"><?= esc($user['phone'] ?: '—') ?></span>
                                </td>
                                <td>
                                    <?php if ((int) $user['is_verified'] === 1): ?>
                                        <span class="status-badge status-badge--success">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                            <span>Verified</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-badge--warning">
                                            <span>Unverified</span>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="text-muted small"><?= esc($user['created_at']) ?></span>
                                </td>
                                <td>
                                    <?php if ($user['state'] === 'PENDING_ADMIN_APPROVAL'): ?>
                                        <span class="status-badge status-badge--warning">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span>Pending Approval</span>
                                        </span>
                                    <?php elseif ($user['state'] === 'APPROVED'): ?>
                                        <?php if ((int) $user['status'] === 1): ?>
                                            <span class="status-badge status-badge--success">
                                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                <span>Active</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="status-badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                <span>Suspended</span>
                                            </span>
                                        <?php endif; ?>
                                    <?php elseif ($user['state'] === 'REJECTED'): ?>
                                        <span class="status-badge bg-danger-subtle text-danger border border-danger-subtle">
                                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                            <span>Rejected</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                            <span><?= esc($user['state']) ?></span>
                                        </span>
                                    <?php endif; ?>

                                    <?php if (!empty($user['reviewed_at'])): ?>
                                        <div class="text-muted smaller mt-1" style="font-size: 0.72rem;">
                                            <span>Reviewed: <?= esc(date('Y-m-d H:i', strtotime($user['reviewed_at']))) ?></span>
                                            <?php if (!empty($user['reviewer_username'])): ?>
                                                <span>by <?= esc($user['reviewer_username']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if ($user['state'] === 'PENDING_ADMIN_APPROVAL'): ?>
                                        <div class="d-inline-flex gap-2">
                                            <form method="post" action="<?= site_url('admin/users/approve') ?>" onsubmit="return confirm('Approve this partner for documentation access?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="user_id" value="<?= esc($user['id']) ?>">
                                                <button type="submit" class="btn btn-atlanta btn-sm">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                                    <span>Approve</span>
                                                </button>
                                            </form>

                                            <form method="post" action="<?= site_url('admin/users/reject') ?>" onsubmit="return confirm('Reject this registration request?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="user_id" value="<?= esc($user['id']) ?>">
                                                <button type="submit" class="btn btn-atlanta-outline btn-sm text-danger border-danger">
                                                    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    <span>Reject</span>
                                                </button>
                                            </form>
                                        </div>
                                    <?php elseif ($user['state'] === 'APPROVED'): ?>
                                        <form method="post" action="<?= site_url('admin/users/toggle-status') ?>" onsubmit="return confirm('<?= ((int)$user['status'] === 1) ? 'Suspend this partner account? The user will not be able to sign in.' : 'Reactivate this partner account? The user will be able to sign in.' ?>');" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= esc($user['id']) ?>">
                                            <input type="hidden" name="tab" value="<?= esc($currentTab) ?>">
                                            <?php if ((int) $user['status'] === 1): ?>
                                                <button type="submit" class="btn btn-outline-warning btn-sm d-inline-flex align-items-center gap-1" title="Suspend partner access">
                                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                    <span>Suspend</span>
                                                </button>
                                            <?php else: ?>
                                                <button type="submit" class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1" title="Reactivate partner access">
                                                    <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/></svg>
                                                    <span>Reactivate</span>
                                                </button>
                                            <?php endif; ?>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border py-1 px-2" style="font-size: 0.72rem;">
                                            No Action Required
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!$users): ?>
                <div class="no-results-card border-0 my-0 py-5 text-center">
                    <div class="no-results-icon mb-2">
                        <svg width="36" height="36" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-muted"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h4 class="fw-bold text-dark">
                        <?php if ($search !== ''): ?>
                            No Matching Users Found
                        <?php elseif ($currentTab === 'pending'): ?>
                            Queue is Clear
                        <?php elseif ($currentTab === 'approved'): ?>
                            No Approved Partners
                        <?php elseif ($currentTab === 'rejected'): ?>
                            No Rejected Applications
                        <?php else: ?>
                            No Partner Users Found
                        <?php endif; ?>
                    </h4>
                    <p class="text-muted small mb-0">
                        <?php if ($search !== ''): ?>
                            No partner accounts match "<?= esc($search) ?>". Try adjusting your search query.
                        <?php elseif ($currentTab === 'pending'): ?>
                            There are no registrations currently awaiting administrative review.
                        <?php elseif ($currentTab === 'approved'): ?>
                            There are currently no approved partner accounts.
                        <?php elseif ($currentTab === 'rejected'): ?>
                            There are currently no rejected applications.
                        <?php else: ?>
                            There are no partner user accounts in the system.
                        <?php endif; ?>
                    </p>
                    <?php if ($search !== ''): ?>
                        <div class="mt-3">
                            <a href="<?= site_url('admin/users') . '?tab=' . esc($currentTab) ?>" class="btn btn-sm btn-outline-secondary">
                                Clear Search Filter
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?= $this->endSection() ?>
