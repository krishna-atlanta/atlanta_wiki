/**
 * Atlanta Systems Wiki Portal - Categories & Subcategories Management Script
 */

(function () {
    'use strict';

    // Base URL Helpers
    function getSiteBaseUrl() {
        const meta = document.querySelector('meta[name="site-base"]');
        return meta && meta.content ? meta.content.replace(/\/+$/, '') : window.location.origin + '/atlanta_wiki_ci4';
    }

    function getAdminBaseUrl() {
        const meta = document.querySelector('meta[name="admin-base"]');
        return meta && meta.content ? meta.content.replace(/\/+$/, '') : getSiteBaseUrl() + '/admin/documentation';
    }

    function updateCsrfTokens(newToken) {
        if (!newToken) return;
        document.querySelectorAll('input[name="csrf_token"], input[name="csrf_test_name"]').forEach(el => {
            el.value = newToken;
        });
        const metaCsrf = document.querySelector('meta[name="csrf-token"]');
        if (metaCsrf) metaCsrf.setAttribute('content', newToken);
    }

    function getCsrfToken() {
        const metaCsrf = document.querySelector('meta[name="csrf-token"]');
        if (metaCsrf && metaCsrf.content) return metaCsrf.content;
        const input = document.querySelector('input[name="csrf_token"], input[name="csrf_test_name"]');
        return input ? input.value : '';
    }

    // Toast Notification Helper
    function showToast(message, type = 'success') {
        const toastEl = document.getElementById('adminActionToast');
        if (!toastEl) {
            alert(message);
            return;
        }
        const toastBody = document.getElementById('adminActionToastBody');
        const toastHeader = document.getElementById('adminActionToastHeader');
        
        toastBody.textContent = message;
        toastEl.className = 'toast align-items-center border-0 text-white ' + 
            (type === 'success' ? 'bg-success' : type === 'error' ? 'bg-danger' : 'bg-primary');
        
        const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
        toast.show();
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // ========================================================
    // TAB NAVIGATION & URL SYNC
    // ========================================================
    function initTabs() {
        const tabTriggers = document.querySelectorAll('#categoriesTabs [data-bs-toggle="pill"]');
        tabTriggers.forEach(tab => {
            tab.addEventListener('shown.bs.tab', function (e) {
                const target = e.target.getAttribute('data-bs-target');
                const tabParam = target === '#pane-subcategories' ? 'subcategories' : 'categories';
                
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabParam);
                window.history.replaceState({}, '', url.toString());
            });
        });

        // Initialize from URL param
        const urlParams = new URLSearchParams(window.location.search);
        const currentTab = urlParams.get('tab');
        if (currentTab === 'subcategories') {
            const subTabEl = document.getElementById('tab-subcategories');
            if (subTabEl) {
                const bsTab = new bootstrap.Tab(subTabEl);
                bsTab.show();
            }
        }
    }

    // ========================================================
    // CATEGORY SEARCH & FILTER
    // ========================================================
    function filterCategories() {
        const query = (document.getElementById('searchCategories')?.value || '').toLowerCase().trim();
        const status = document.getElementById('filterCatStatus')?.value || '';
        const rows = document.querySelectorAll('.cat-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const name = (row.getAttribute('data-name') || '').toLowerCase();
            const slug = (row.getAttribute('data-slug') || '').toLowerCase();
            const desc = (row.getAttribute('data-desc') || '').toLowerCase();
            const rowStatus = row.getAttribute('data-status');

            const matchesQuery = !query || name.includes(query) || slug.includes(query) || desc.includes(query);
            const matchesStatus = status === '' || rowStatus === status;

            if (matchesQuery && matchesStatus) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const noDataRow = document.getElementById('noCategoriesRow');
        if (noDataRow) {
            noDataRow.style.display = visibleCount === 0 ? '' : 'none';
        }
        const badge = document.getElementById('catVisibleCountBadge');
        if (badge) badge.textContent = visibleCount;
    }

    // ========================================================
    // SUBCATEGORY SEARCH & FILTERS
    // ========================================================
    function filterSubcategories() {
        const query = (document.getElementById('searchSubcategories')?.value || '').toLowerCase().trim();
        const productId = document.getElementById('filterSubProduct')?.value || '';
        const categoryId = document.getElementById('filterSubCategory')?.value || '';
        const status = document.getElementById('filterSubStatus')?.value || '';
        const rows = document.querySelectorAll('.subcat-row');
        let visibleCount = 0;

        rows.forEach(row => {
            const name = (row.getAttribute('data-name') || '').toLowerCase();
            const prod = (row.getAttribute('data-prod') || '').toLowerCase();
            const cat = (row.getAttribute('data-cat') || '').toLowerCase();
            const rowPid = row.getAttribute('data-pid');
            const rowCatId = row.getAttribute('data-cat-id');
            const rowStatus = row.getAttribute('data-status');

            const matchesQuery = !query || name.includes(query) || prod.includes(query) || cat.includes(query);
            const matchesProd = !productId || rowPid === productId;
            const matchesCat = !categoryId || rowCatId === categoryId;
            const matchesStatus = status === '' || rowStatus === status;

            if (matchesQuery && matchesProd && matchesCat && matchesStatus) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const noDataRow = document.getElementById('noSubcategoriesRow');
        if (noDataRow) {
            noDataRow.style.display = visibleCount === 0 ? '' : 'none';
        }
        const badge = document.getElementById('subcatVisibleCountBadge');
        if (badge) badge.textContent = visibleCount;
    }

    function resetSubcategoryFilters() {
        const p = document.getElementById('filterSubProduct');
        const c = document.getElementById('filterSubCategory');
        const s = document.getElementById('filterSubStatus');
        const q = document.getElementById('searchSubcategories');
        if (p) p.value = '';
        if (c) c.value = '';
        if (s) s.value = '';
        if (q) q.value = '';
        filterSubcategories();
    }

    // ========================================================
    // ADD / EDIT CATEGORY MODAL
    // ========================================================
    function openAddCategory() {
        const form = document.getElementById('formCategory');
        if (form) form.reset();
        document.getElementById('cat_id').value = '';
        document.getElementById('catModalTitle').textContent = 'Add New Category';
        document.getElementById('cat_status').value = '1';
        document.getElementById('cat_sort_order').value = '0';
        document.getElementById('categoryAlertBox').classList.add('d-none');
        
        const modal = new bootstrap.Modal(document.getElementById('modalCategory'));
        modal.show();
    }

    function openEditCategory(id) {
        const alertBox = document.getElementById('categoryAlertBox');
        alertBox.classList.add('d-none');

        fetch(getAdminBaseUrl() + '/api/category/' + id, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success' && res.data) {
                const c = res.data;
                document.getElementById('cat_id').value = c.id;
                document.getElementById('cat_name').value = c.name || '';
                document.getElementById('cat_slug').value = c.slug || '';
                document.getElementById('cat_sort_order').value = c.sort_order || 0;
                document.getElementById('cat_status').value = c.status !== undefined ? c.status : 1;
                document.getElementById('cat_description').value = c.description || '';
                document.getElementById('cat_icon').value = c.icon || '';
                document.getElementById('catModalTitle').textContent = 'Edit Category: ' + (c.name || '#' + c.id);

                const modal = new bootstrap.Modal(document.getElementById('modalCategory'));
                modal.show();
            } else {
                showToast(res.message || 'Failed to load category details', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Network error loading category details', 'error');
        });
    }

    function handleCategorySubmit(e) {
        e.preventDefault();
        const form = e.target;
        const btn = document.getElementById('btnSaveCategory');
        const alertBox = document.getElementById('categoryAlertBox');
        alertBox.classList.add('d-none');

        const formData = new FormData(form);
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        fetch(getAdminBaseUrl() + '/save-category', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = 'Save Category';
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                showToast(res.message || 'Category saved successfully', 'success');
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalCategory'));
                if (modal) modal.hide();
                setTimeout(() => window.location.reload(), 500);
            } else {
                alertBox.textContent = res.message || 'Validation error while saving category.';
                alertBox.classList.remove('d-none');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = 'Save Category';
            console.error(err);
            alertBox.textContent = 'Server or network error saving category.';
            alertBox.classList.remove('d-none');
        });
    }

    // ========================================================
    // TOGGLE CATEGORY STATUS
    // ========================================================
    function toggleCategoryStatus(id) {
        const formData = new FormData();
        formData.append('id', id);
        formData.append('csrf_token', getCsrfToken());

        fetch(getAdminBaseUrl() + '/toggle-category-status', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success') {
                showToast(res.message, 'success');
                const row = document.querySelector(`.cat-row[data-id="${id}"]`);
                if (row) {
                    row.setAttribute('data-status', res.new_status);
                    const badge = row.querySelector('.cat-status-badge');
                    if (badge) {
                        badge.className = 'badge-status cat-status-badge ' + (res.new_status === 1 ? 'badge-status-active' : 'badge-status-inactive');
                        badge.innerHTML = `<span class="badge-dot"></span> <span>${res.new_status === 1 ? 'Active' : 'Inactive'}</span>`;
                    }
                }
            } else {
                showToast(res.message || 'Failed to toggle category status', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Network error toggling status', 'error');
        });
    }

    // ========================================================
    // VIEW ASSOCIATED SUBCATEGORIES MODAL
    // ========================================================
    function viewAssociatedSubcategories(categoryId, categoryName) {
        const titleEl = document.getElementById('viewSubcategoriesModalTitle');
        const bodyEl = document.getElementById('viewSubcategoriesModalBody');
        const filterBtn = document.getElementById('btnFilterCategoryInSubTab');
        
        if (titleEl) titleEl.textContent = `Subcategories in: ${categoryName}`;
        if (bodyEl) bodyEl.innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary"></span> Loading subcategories...</div>';

        if (filterBtn) {
            filterBtn.onclick = function () {
                const subTabEl = document.getElementById('tab-subcategories');
                if (subTabEl) {
                    const bsTab = new bootstrap.Tab(subTabEl);
                    bsTab.show();
                }
                const filterSelect = document.getElementById('filterSubCategory');
                if (filterSelect) {
                    filterSelect.value = categoryId;
                    filterSubcategories();
                }
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalViewSubcategories'));
                if (modal) modal.hide();
            };
        }

        const modal = new bootstrap.Modal(document.getElementById('modalViewSubcategories'));
        modal.show();

        fetch(getAdminBaseUrl() + '/api/category/' + categoryId + '/subcategories', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success') {
                const list = res.data || [];
                if (list.length === 0) {
                    bodyEl.innerHTML = `
                        <div class="text-center py-4 text-muted">
                            <p class="mb-2">No subcategories found in this category.</p>
                            <button type="button" class="btn btn-sm btn-primary" onclick="openAddSubcategoryForCategory(${categoryId})">
                                + Add First Subcategory
                            </button>
                        </div>
                    `;
                    return;
                }

                let html = `
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>ID</th>
                                    <th>Subcategory</th>
                                    <th>Product</th>
                                    <th>Articles</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                `;
                list.forEach(s => {
                    const statusBadge = s.status == 1 
                        ? '<span class="badge bg-success-subtle text-success">Active</span>'
                        : '<span class="badge bg-secondary-subtle text-secondary">Inactive</span>';
                    html += `
                        <tr>
                            <td class="font-monospace text-muted">#${escapeHtml(s.id)}</td>
                            <td class="fw-semibold text-dark">${escapeHtml(s.subcategory)}</td>
                            <td><span class="badge bg-light text-dark border">${escapeHtml(s.product_name || 'All')}</span></td>
                            <td><span class="badge bg-primary-subtle text-primary">${escapeHtml(s.article_count || 0)} articles</span></td>
                            <td>${statusBadge}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" onclick="openEditSubcategory(${s.id})">Edit</button>
                            </td>
                        </tr>
                    `;
                });
                html += `</tbody></table></div>`;
                bodyEl.innerHTML = html;
            } else {
                bodyEl.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(res.message || 'Failed to load subcategories')}</div>`;
            }
        })
        .catch(err => {
            console.error(err);
            bodyEl.innerHTML = `<div class="alert alert-danger mb-0">Network error loading subcategories.</div>`;
        });
    }

    // ========================================================
    // SAFE DELETE CATEGORY WITH REASSIGNMENT
    // ========================================================
    function confirmDeleteCategory(id, name, subcatCount, articleCount) {
        const modal = new bootstrap.Modal(document.getElementById('modalSafeDeleteCategory'));
        const modalName = document.getElementById('delCatName');
        const blockingBox = document.getElementById('delCatBlockingBox');
        const standardBox = document.getElementById('delCatStandardBox');
        const reassignSection = document.getElementById('delCatReassignSection');
        const btnConfirm = document.getElementById('btnConfirmDeleteCategory');
        const btnReassign = document.getElementById('btnConfirmReassignCategory');

        document.getElementById('del_cat_source_id').value = id;
        modalName.textContent = name;

        // Populate target category dropdown (excluding current id)
        const targetSelect = document.getElementById('del_cat_target_id');
        targetSelect.innerHTML = '<option value="">-- Select Target Category --</option>';
        document.querySelectorAll('.cat-row').forEach(row => {
            const catId = row.getAttribute('data-id');
            const catName = row.getAttribute('data-name');
            if (catId && catId !== String(id)) {
                targetSelect.innerHTML += `<option value="${escapeHtml(catId)}">${escapeHtml(catName)} (#${catId})</option>`;
            }
        });

        if (subcatCount > 0 || articleCount > 0) {
            blockingBox.classList.remove('d-none');
            standardBox.classList.add('d-none');
            reassignSection.classList.remove('d-none');
            document.getElementById('delCatSubCount').textContent = subcatCount;
            document.getElementById('delCatArticleCount').textContent = articleCount;
            btnConfirm.classList.add('d-none');
            btnReassign.classList.remove('d-none');
        } else {
            blockingBox.classList.add('d-none');
            standardBox.classList.remove('d-none');
            reassignSection.classList.add('d-none');
            btnConfirm.classList.remove('d-none');
            btnReassign.classList.add('d-none');
        }

        modal.show();
    }

    function executeCategoryDelete() {
        const id = document.getElementById('del_cat_source_id').value;
        const btn = document.getElementById('btnConfirmDeleteCategory');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Deleting...';

        const formData = new FormData();
        formData.append('id', id);
        formData.append('csrf_token', getCsrfToken());

        fetch(getAdminBaseUrl() + '/delete-category', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = 'Delete Category';
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                showToast(res.message || 'Category deleted successfully', 'success');
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalSafeDeleteCategory'));
                if (modal) modal.hide();
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(res.message || 'Failed to delete category', 'error');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = 'Delete Category';
            console.error(err);
            showToast('Network error deleting category', 'error');
        });
    }

    function executeCategoryReassign() {
        const sourceId = document.getElementById('del_cat_source_id').value;
        const targetId = document.getElementById('del_cat_target_id').value;
        if (!targetId) {
            alert('Please select a target category to receive existing subcategories and articles.');
            return;
        }

        const btn = document.getElementById('btnConfirmReassignCategory');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Reassigning...';

        const formData = new FormData();
        formData.append('source_id', sourceId);
        formData.append('target_id', targetId);
        formData.append('csrf_token', getCsrfToken());

        fetch(getAdminBaseUrl() + '/category/reassign', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = 'Reassign & Delete Category';
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                showToast(res.message || 'Dependencies reassigned and category deleted', 'success');
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalSafeDeleteCategory'));
                if (modal) modal.hide();
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(res.message || 'Failed to reassign category dependencies', 'error');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = 'Reassign & Delete Category';
            console.error(err);
            showToast('Network error reassigning category', 'error');
        });
    }

    // ========================================================
    // ADD / EDIT SUBCATEGORY MODAL
    // ========================================================
    function openAddSubcategory() {
        const form = document.getElementById('formSubcategory');
        if (form) form.reset();
        document.getElementById('sub_id').value = '';
        document.getElementById('subModalTitle').textContent = 'Add New Subcategory';
        document.getElementById('sub_status').value = '1';
        document.getElementById('sub_sort_order').value = '0';
        document.getElementById('subcategoryAlertBox').classList.add('d-none');

        const modal = new bootstrap.Modal(document.getElementById('modalSubcategory'));
        modal.show();
    }

    function openAddSubcategoryForCategory(categoryId) {
        openAddSubcategory();
        const catSelect = document.getElementById('sub_category_select');
        if (catSelect) catSelect.value = categoryId;
    }

    function openEditSubcategory(id) {
        const alertBox = document.getElementById('subcategoryAlertBox');
        alertBox.classList.add('d-none');

        fetch(getAdminBaseUrl() + '/api/subcategory/' + id, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success' && res.data) {
                const s = res.data;
                document.getElementById('sub_id').value = s.id;
                document.getElementById('sub_pid').value = s.pid || '';
                document.getElementById('sub_name').value = s.subcategory || '';
                document.getElementById('sub_slug').value = s.slug || '';
                document.getElementById('sub_sort_order').value = s.sort_order || 0;
                document.getElementById('sub_status').value = s.status !== undefined ? s.status : 1;
                document.getElementById('sub_description').value = s.description || '';
                document.getElementById('subModalTitle').textContent = 'Edit Subcategory: ' + (s.subcategory || '#' + s.id);

                // Set category
                const catSelect = document.getElementById('sub_category_select');
                if (catSelect) catSelect.value = s.wiki_category || '';

                const modal = new bootstrap.Modal(document.getElementById('modalSubcategory'));
                modal.show();
            } else {
                showToast(res.message || 'Failed to load subcategory details', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Network error loading subcategory details', 'error');
        });
    }

    function handleSubcategorySubmit(e) {
        e.preventDefault();
        const form = e.target;
        const btn = document.getElementById('btnSaveSubcategory');
        const alertBox = document.getElementById('subcategoryAlertBox');
        alertBox.classList.add('d-none');

        const formData = new FormData(form);
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        fetch(getAdminBaseUrl() + '/save-subcategory', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = 'Save Subcategory';
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                showToast(res.message || 'Subcategory saved successfully', 'success');
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalSubcategory'));
                if (modal) modal.hide();
                setTimeout(() => window.location.reload(), 500);
            } else {
                alertBox.textContent = res.message || 'Validation error while saving subcategory.';
                alertBox.classList.remove('d-none');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = 'Save Subcategory';
            console.error(err);
            alertBox.textContent = 'Server or network error saving subcategory.';
            alertBox.classList.remove('d-none');
        });
    }

    // ========================================================
    // TOGGLE SUBCATEGORY STATUS
    // ========================================================
    function toggleSubcategoryStatus(id) {
        const formData = new FormData();
        formData.append('id', id);
        formData.append('csrf_token', getCsrfToken());

        fetch(getAdminBaseUrl() + '/toggle-subcategory-status', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success') {
                showToast(res.message, 'success');
                const row = document.querySelector(`.subcat-row[data-id="${id}"]`);
                if (row) {
                    row.setAttribute('data-status', res.new_status);
                    const badge = row.querySelector('.subcat-status-badge');
                    if (badge) {
                        badge.className = 'badge-status subcat-status-badge ' + (res.new_status === 1 ? 'badge-status-active' : 'badge-status-inactive');
                        badge.innerHTML = `<span class="badge-dot"></span> <span>${res.new_status === 1 ? 'Active' : 'Inactive'}</span>`;
                    }
                }
            } else {
                showToast(res.message || 'Failed to toggle subcategory status', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Network error toggling subcategory status', 'error');
        });
    }

    // ========================================================
    // VIEW ASSOCIATED ARTICLES MODAL
    // ========================================================
    function viewAssociatedArticles(subcategoryId, subcategoryName) {
        const titleEl = document.getElementById('viewArticlesModalTitle');
        const bodyEl = document.getElementById('viewArticlesModalBody');
        
        if (titleEl) titleEl.textContent = `Wiki Articles in: ${subcategoryName}`;
        if (bodyEl) bodyEl.innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm text-primary"></span> Loading articles...</div>';

        const modal = new bootstrap.Modal(document.getElementById('modalViewArticles'));
        modal.show();

        fetch(getAdminBaseUrl() + '/api/subcategory/' + subcategoryId + '/articles', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success') {
                const list = res.data || [];
                if (list.length === 0) {
                    bodyEl.innerHTML = `
                        <div class="text-center py-4 text-muted">
                            <p class="mb-2">No articles linked to this subcategory.</p>
                            <a href="${getSiteBaseUrl()}/admin/wiki" class="btn btn-sm btn-primary">
                                Go to Wiki Content Management
                            </a>
                        </div>
                    `;
                    return;
                }

                let html = `
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>ID</th>
                                    <th>Title</th>
                                    <th>Sort</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody class="small">
                `;
                list.forEach(a => {
                    const statusBadge = a.status == 1 
                        ? '<span class="badge bg-success-subtle text-success">Published</span>'
                        : '<span class="badge bg-warning-subtle text-warning">Draft</span>';
                    html += `
                        <tr>
                            <td class="font-monospace text-muted">#${escapeHtml(a.id)}</td>
                            <td class="fw-semibold text-dark">${escapeHtml(a.title)}</td>
                            <td>${escapeHtml(a.sort_order || 0)}</td>
                            <td>${statusBadge}</td>
                            <td class="text-end">
                                <a href="${getSiteBaseUrl()}/admin/wiki" class="btn btn-xs btn-outline-primary py-0 px-2">Edit in Wiki</a>
                            </td>
                        </tr>
                    `;
                });
                html += `</tbody></table></div>`;
                bodyEl.innerHTML = html;
            } else {
                bodyEl.innerHTML = `<div class="alert alert-danger mb-0">${escapeHtml(res.message || 'Failed to load articles')}</div>`;
            }
        })
        .catch(err => {
            console.error(err);
            bodyEl.innerHTML = `<div class="alert alert-danger mb-0">Network error loading articles.</div>`;
        });
    }

    // ========================================================
    // SAFE DELETE SUBCATEGORY WITH REASSIGNMENT
    // ========================================================
    function confirmDeleteSubcategory(id, name, articleCount) {
        const modal = new bootstrap.Modal(document.getElementById('modalSafeDeleteSubcategory'));
        const modalName = document.getElementById('delSubName');
        const blockingBox = document.getElementById('delSubBlockingBox');
        const standardBox = document.getElementById('delSubStandardBox');
        const reassignSection = document.getElementById('delSubReassignSection');
        const btnConfirm = document.getElementById('btnConfirmDeleteSubcategory');
        const btnReassign = document.getElementById('btnConfirmReassignSubcategory');

        document.getElementById('del_sub_source_id').value = id;
        modalName.textContent = name;

        // Populate target subcategory dropdown (excluding current id)
        const targetSelect = document.getElementById('del_sub_target_id');
        targetSelect.innerHTML = '<option value="">-- Select Target Subcategory --</option>';
        document.querySelectorAll('.subcat-row').forEach(row => {
            const subId = row.getAttribute('data-id');
            const subName = row.getAttribute('data-name');
            const prodName = row.getAttribute('data-prod');
            if (subId && subId !== String(id)) {
                targetSelect.innerHTML += `<option value="${escapeHtml(subId)}">${escapeHtml(subName)} (${escapeHtml(prodName)} - #${subId})</option>`;
            }
        });

        if (articleCount > 0) {
            blockingBox.classList.remove('d-none');
            standardBox.classList.add('d-none');
            reassignSection.classList.remove('d-none');
            document.getElementById('delSubArticleCount').textContent = articleCount;
            btnConfirm.classList.add('d-none');
            btnReassign.classList.remove('d-none');
        } else {
            blockingBox.classList.add('d-none');
            standardBox.classList.remove('d-none');
            reassignSection.classList.add('d-none');
            btnConfirm.classList.remove('d-none');
            btnReassign.classList.add('d-none');
        }

        modal.show();
    }

    function executeSubcategoryDelete() {
        const id = document.getElementById('del_sub_source_id').value;
        const btn = document.getElementById('btnConfirmDeleteSubcategory');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Deleting...';

        const formData = new FormData();
        formData.append('id', id);
        formData.append('csrf_token', getCsrfToken());

        fetch(getAdminBaseUrl() + '/delete-subcategory', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = 'Delete Subcategory';
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                showToast(res.message || 'Subcategory deleted successfully', 'success');
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalSafeDeleteSubcategory'));
                if (modal) modal.hide();
                setTimeout(() => window.location.reload(), 500);
            } else {
                showToast(res.message || 'Failed to delete subcategory', 'error');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = 'Delete Subcategory';
            console.error(err);
            showToast('Network error deleting subcategory', 'error');
        });
    }

    function executeSubcategoryReassign() {
        const sourceId = document.getElementById('del_sub_source_id').value;
        const targetId = document.getElementById('del_sub_target_id').value;
        if (!targetId) {
            alert('Please select a target subcategory to receive existing articles.');
            return;
        }

        const btn = document.getElementById('btnConfirmReassignSubcategory');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Reassigning...';

        const formData = new FormData();
        formData.append('source_id', sourceId);
        formData.append('target_id', targetId);
        formData.append('csrf_token', getCsrfToken());

        fetch(getAdminBaseUrl() + '/subcategory/reassign', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(res => res.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = 'Reassign & Delete Subcategory';
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                showToast(res.message || 'Articles reassigned and subcategory deleted', 'success');
                const modal = bootstrap.Modal.getInstance(document.getElementById('modalSafeDeleteSubcategory'));
                if (modal) modal.hide();
                setTimeout(() => window.location.reload(), 600);
            } else {
                showToast(res.message || 'Failed to reassign articles', 'error');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = 'Reassign & Delete Subcategory';
            console.error(err);
            showToast('Network error reassigning subcategory', 'error');
        });
    }

    // ========================================================
    // INITIALIZATION ON DOM READY
    // ========================================================
    document.addEventListener('DOMContentLoaded', function () {
        initTabs();

        // Search inputs
        const searchCat = document.getElementById('searchCategories');
        if (searchCat) searchCat.addEventListener('input', filterCategories);

        const filterCatStatus = document.getElementById('filterCatStatus');
        if (filterCatStatus) filterCatStatus.addEventListener('change', filterCategories);

        const searchSub = document.getElementById('searchSubcategories');
        if (searchSub) searchSub.addEventListener('input', filterSubcategories);

        const filterSubProduct = document.getElementById('filterSubProduct');
        if (filterSubProduct) filterSubProduct.addEventListener('change', filterSubcategories);

        const filterSubCategory = document.getElementById('filterSubCategory');
        if (filterSubCategory) filterSubCategory.addEventListener('change', filterSubcategories);

        const filterSubStatus = document.getElementById('filterSubStatus');
        if (filterSubStatus) filterSubStatus.addEventListener('change', filterSubcategories);

        const btnResetSubFilters = document.getElementById('btnResetSubFilters');
        if (btnResetSubFilters) btnResetSubFilters.addEventListener('click', resetSubcategoryFilters);

        // Forms
        const formCat = document.getElementById('formCategory');
        if (formCat) formCat.addEventListener('submit', handleCategorySubmit);

        const formSub = document.getElementById('formSubcategory');
        if (formSub) formSub.addEventListener('submit', handleSubcategorySubmit);

        // Delete execution buttons
        const btnDelCat = document.getElementById('btnConfirmDeleteCategory');
        if (btnDelCat) btnDelCat.addEventListener('click', executeCategoryDelete);

        const btnReassignCat = document.getElementById('btnConfirmReassignCategory');
        if (btnReassignCat) btnReassignCat.addEventListener('click', executeCategoryReassign);

        const btnDelSub = document.getElementById('btnConfirmDeleteSubcategory');
        if (btnDelSub) btnDelSub.addEventListener('click', executeSubcategoryDelete);

        const btnReassignSub = document.getElementById('btnConfirmReassignSubcategory');
        if (btnReassignSub) btnReassignSub.addEventListener('click', executeSubcategoryReassign);

        // Subcategory form product select -> update category options if needed
        const subPidSelect = document.getElementById('sub_pid');
        if (subPidSelect) {
            subPidSelect.addEventListener('change', function () {
                const pid = this.value;
                if (!pid) return;
                fetch(getAdminBaseUrl() + '/api/categories?product_id=' + pid, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(r => r.json())
                .then(r => {
                    if (r.csrf_token) updateCsrfTokens(r.csrf_token);
                    if (r.status === 'success' && Array.isArray(r.data)) {
                        const catSelect = document.getElementById('sub_category_select');
                        if (catSelect) {
                            const curVal = catSelect.value;
                            catSelect.innerHTML = '<option value="">-- Select Parent Category --</option>';
                            r.data.forEach(c => {
                                catSelect.innerHTML += `<option value="${c.id}" ${String(c.id) === curVal ? 'selected' : ''}>${escapeHtml(c.name)}</option>`;
                            });
                        }
                    }
                })
                .catch(err => console.error('Failed to load categories for product', err));
            });
        }
    });

    // Expose helpers globally
    window.getSiteBaseUrl = getSiteBaseUrl;
    window.getAdminBaseUrl = getAdminBaseUrl;
    window.getCsrfToken = getCsrfToken;
    window.updateCsrfTokens = updateCsrfTokens;

    // Expose functions globally for inline onclick handlers
    window.openAddCategory = openAddCategory;
    window.openEditCategory = openEditCategory;
    window.toggleCategoryStatus = toggleCategoryStatus;
    window.viewAssociatedSubcategories = viewAssociatedSubcategories;
    window.confirmDeleteCategory = confirmDeleteCategory;

    window.openAddSubcategory = openAddSubcategory;
    window.openAddSubcategoryForCategory = openAddSubcategoryForCategory;
    window.openEditSubcategory = openEditSubcategory;
    window.toggleSubcategoryStatus = toggleSubcategoryStatus;
    window.viewAssociatedArticles = viewAssociatedArticles;
    window.confirmDeleteSubcategory = confirmDeleteSubcategory;
    window.resetSubcategoryFilters = resetSubcategoryFilters;

})();
