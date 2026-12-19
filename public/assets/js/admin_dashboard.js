/**
 * Atlanta Systems - Enterprise SaaS Admin Dashboard Scripts
 * Handles sidebar collapse, mobile drawer, and AJAX user approvals.
 */

(function () {
    'use strict';

    // -------------------------------------------------------------
    // 1. SIDEBAR TOGGLE & STATE PERSISTENCE
    // -------------------------------------------------------------
    function initSidebar() {
        var toggleBtn = document.getElementById('adminSidebarToggle');
        var mobileBackdrop = document.getElementById('adminSidebarBackdrop');
        var closeMobileBtn = document.getElementById('adminSidebarCloseMobile');

        // Restore collapsed state on desktop
        if (window.innerWidth >= 992) {
            var isCollapsed = localStorage.getItem('admin_sidebar_collapsed') === 'true';
            if (isCollapsed) {
                document.body.classList.add('sidebar-collapsed');
            }
        }

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function (e) {
                e.preventDefault();
                if (window.innerWidth >= 992) {
                    // Desktop toggle
                    document.body.classList.toggle('sidebar-collapsed');
                    var collapsed = document.body.classList.contains('sidebar-collapsed');
                    localStorage.setItem('admin_sidebar_collapsed', collapsed ? 'true' : 'false');
                } else {
                    // Mobile offcanvas toggle
                    document.body.classList.toggle('mobile-sidebar-open');
                }
            });
        }

        if (mobileBackdrop) {
            mobileBackdrop.addEventListener('click', function () {
                document.body.classList.remove('mobile-sidebar-open');
            });
        }

        if (closeMobileBtn) {
            closeMobileBtn.addEventListener('click', function () {
                document.body.classList.remove('mobile-sidebar-open');
            });
        }

        // Close mobile sidebar on Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && document.body.classList.contains('mobile-sidebar-open')) {
                document.body.classList.remove('mobile-sidebar-open');
            }
        });

        // Handle window resize
        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992 && document.body.classList.contains('mobile-sidebar-open')) {
                document.body.classList.remove('mobile-sidebar-open');
            }
        });
    }

    // -------------------------------------------------------------
    // 2. CSRF MANAGEMENT
    // -------------------------------------------------------------
    function updateCsrfTokens(newToken) {
        if (!newToken) return;
        document.querySelectorAll('input[name="csrf_test_name"]').forEach(function (input) {
            input.value = newToken;
        });
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            meta.setAttribute('content', newToken);
        }
    }

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content');
        }
        var input = document.querySelector('input[name="csrf_test_name"]');
        return input ? input.value : '';
    }

    // -------------------------------------------------------------
    // 3. TOAST NOTIFICATION
    // -------------------------------------------------------------
    function showToast(message, type) {
        var container = document.getElementById('adminToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'adminToastContainer';
            container.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:1090;display:flex;flex-direction:column;gap:8px;max-width:380px;';
            document.body.appendChild(container);
        }

        var isSuccess = type !== 'error';
        var toast = document.createElement('div');
        toast.className = 'shadow-lg border rounded-3 p-3 bg-white d-flex align-items-center gap-2';
        toast.style.cssText = 'border-left: 4px solid ' + (isSuccess ? '#10B981' : '#EF4444') + ' !important; transition: all 0.3s ease; opacity: 0; transform: translateY(10px); font-size: 0.86rem;';

        var iconSvg = isSuccess 
            ? '<svg width="18" height="18" fill="none" stroke="#10B981" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
            : '<svg width="18" height="18" fill="none" stroke="#EF4444" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';

        toast.innerHTML = iconSvg + '<div class="flex-grow-1 text-dark fw-medium">' + message + '</div>';
        container.appendChild(toast);

        // Animate in
        requestAnimationFrame(function () {
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0)';
        });

        // Auto remove
        setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 300);
        }, 4000);
    }

    // -------------------------------------------------------------
    // 4. PENDING USER APPROVALS AJAX HANDLER
    // -------------------------------------------------------------
    function initApprovalActions() {
        document.querySelectorAll('.js-pending-action-form').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();

                var isApprove = form.classList.contains('js-form-approve');
                var actionName = isApprove ? 'Approve' : 'Reject';
                var confirmMsg = isApprove 
                    ? 'Are you sure you want to approve this partner for documentation access?' 
                    : 'Are you sure you want to reject this partner registration request?';

                if (!confirm(confirmMsg)) {
                    return;
                }

                var submitBtn = form.querySelector('button[type="submit"]');
                var origBtnHtml = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';

                var formData = new FormData(form);
                if (!formData.get('csrf_test_name')) {
                    formData.append('csrf_test_name', getCsrfToken());
                }

                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                })
                .then(function (res) {
                    return res.json().catch(function () {
                        return { status: res.ok ? 'success' : 'error', message: res.statusText };
                    });
                })
                .then(function (data) {
                    if (data.csrf_token) {
                        updateCsrfTokens(data.csrf_token);
                    }

                    if (data.status === 'success') {
                        showToast(data.message || ('Partner account ' + actionName.toLowerCase() + 'd successfully.'), 'success');
                        
                        var tr = form.closest('tr');
                        if (tr) {
                            tr.style.opacity = '0';
                            tr.style.transform = 'scale(0.95)';
                            setTimeout(function () {
                                tr.remove();

                                // Update counters
                                decrementPendingCounters();

                                // Check if table is now empty
                                var tbody = document.getElementById('pendingApprovalsTbody');
                                if (tbody && tbody.querySelectorAll('tr').length === 0) {
                                    var emptyRow = document.getElementById('pendingEmptyRow');
                                    if (emptyRow) {
                                        emptyRow.style.display = 'table-row';
                                    }
                                }
                            }, 300);
                        }
                    } else {
                        showToast(data.message || 'Operation could not be completed.', 'error');
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnHtml;
                    }
                })
                .catch(function (err) {
                    showToast('Network error while processing request.', 'error');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnHtml;
                });
            });
        });
    }

    function decrementPendingCounters() {
        // 1. Metric Card Counter
        var metricEl = document.getElementById('metricPendingApprovals');
        if (metricEl) {
            var currentVal = parseInt(metricEl.textContent.trim(), 10) || 0;
            var newVal = Math.max(0, currentVal - 1);
            metricEl.textContent = newVal;
        }

        // 2. Table Header Badge
        var badgeEl = document.getElementById('badgePendingCount');
        if (badgeEl) {
            var currentBadgeVal = parseInt(badgeEl.textContent.trim(), 10) || 0;
            var newBadgeVal = Math.max(0, currentBadgeVal - 1);
            badgeEl.textContent = newBadgeVal + ' Pending';
            if (newBadgeVal === 0) {
                badgeEl.className = 'badge bg-light text-muted border';
            }
        }

        // 3. Sidebar Pending Badge
        var sidebarBadge = document.getElementById('sidebarPendingBadge');
        if (sidebarBadge) {
            var val = parseInt(sidebarBadge.textContent.trim(), 10) || 0;
            var next = Math.max(0, val - 1);
            if (next > 0) {
                sidebarBadge.textContent = next;
            } else {
                sidebarBadge.remove();
            }
        }
    }

    // Initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            initSidebar();
            initApprovalActions();
        });
    } else {
        initSidebar();
        initApprovalActions();
    }
})();

