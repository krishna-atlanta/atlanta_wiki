/**
 * Atlanta Systems Wiki - Modernized Wiki Content Management JS
 * Handles instant client filtering, rich WYSIWYG editing, dependent dropdowns,
 * AJAX status toggling, media insertions, draft/publish workflows, and group inspection.
 */

(function() {
    'use strict';

    // State
    window.currentEditingArticleId = null;
    window.currentGroupArticles = [];
    window.activeImageEditorTarget = 'con_visual_editor';
    window.isEditorSourceMode = false;

    // =========================================================
    // URL Base Helpers
    // =========================================================
    function getSiteBaseUrl() {
        const meta = document.querySelector('meta[name="site-base"]');
        return meta ? meta.getAttribute('content').replace(/\/+$/, '') : window.location.origin;
    }

    function getAdminBaseUrl() {
        const meta = document.querySelector('meta[name="admin-base"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content').replace(/\/+$/, '');
        }
        return getSiteBaseUrl() + '/admin/documentation';
    }

    // =========================================================
    // CSRF Helper
    // =========================================================
    function getCsrfToken() {
        const input = document.querySelector('input[name="csrf_test_name"]') ||
                      document.querySelector('meta[name="csrf-token"]');
        return input ? (input.value || input.getAttribute('content')) : '';
    }

    function updateCsrfTokens(newToken) {
        if (!newToken) return;
        document.querySelectorAll('input[name="csrf_test_name"]').forEach(el => {
            el.value = newToken;
        });
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', newToken);
    }

    // =========================================================
    // Toast Notification Helper
    // =========================================================
    function showToast(message, type = 'success') {
        let container = document.getElementById('adminToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'adminToastContainer';
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }

        const bgClass = type === 'success' ? 'bg-success text-white' : (type === 'danger' || type === 'error' ? 'bg-danger text-white' : 'bg-primary text-white');
        const iconSvg = type === 'success' 
            ? '<svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>'
            : '<svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';

        const toastEl = document.createElement('div');
        toastEl.className = `toast align-items-center border-0 shadow-lg ${bgClass}`;
        toastEl.setAttribute('role', 'alert');
        toastEl.setAttribute('aria-live', 'assertive');
        toastEl.setAttribute('aria-atomic', 'true');
        toastEl.innerHTML = `
            <div class="d-flex">
                <div class="toast-body d-flex align-items-center gap-2">
                    ${iconSvg}
                    <div class="fw-medium">${escapeHtml(message)}</div>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;

        container.appendChild(toastEl);
        const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
        toast.show();
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function(m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
    }

    // =========================================================
    // View Switcher (Articles Catalog vs Grouped Overview)
    // =========================================================
    window.switchCatalogView = function(view) {
        const btnArticles = document.getElementById('btnViewArticles');
        const btnGrouped = document.getElementById('btnViewGrouped');
        const articlesView = document.getElementById('articlesCatalogView');
        const groupedView = document.getElementById('groupedCatalogView');

        if (view === 'grouped') {
            btnArticles?.classList.remove('active');
            btnGrouped?.classList.add('active');
            if (articlesView) articlesView.style.display = 'none';
            if (groupedView) groupedView.style.display = 'block';
        } else {
            btnGrouped?.classList.remove('active');
            btnArticles?.classList.add('active');
            if (groupedView) groupedView.style.display = 'none';
            if (articlesView) articlesView.style.display = 'block';
        }
    };

    // =========================================================
    // Client-side Real-time Articles Filter
    // =========================================================
    function applyArticleFilters() {
        const query = (document.getElementById('wikiSearchInput')?.value || '').toLowerCase().trim();
        const selProd = (document.getElementById('filterProductSelect')?.value || '').trim();
        const selCat = (document.getElementById('filterCategorySelect')?.value || '').trim();
        const selSub = (document.getElementById('filterSubcategorySelect')?.value || '').trim();
        const selStatus = (document.getElementById('filterStatusSelect')?.value || '').trim();

        const rows = document.querySelectorAll('#articles_tbody tr[data-article-id]');
        let visibleCount = 0;

        rows.forEach(row => {
            const artTitle = row.getAttribute('data-article-title') || '';
            const artSlug = row.getAttribute('data-article-slug') || '';
            const prodId = row.getAttribute('data-product-id') || '';
            const catId = row.getAttribute('data-category-id') || '';
            const subId = row.getAttribute('data-subcategory-id') || '';
            const status = row.getAttribute('data-status') || '';

            // Search query match
            const matchSearch = !query || artTitle.includes(query) || artSlug.includes(query);
            // Product match
            const matchProd = !selProd || prodId === selProd;
            // Category match
            const matchCat = !selCat || catId === selCat;
            // Subcategory match
            const matchSub = !selSub || subId === selSub;
            // Status match
            const matchStatus = selStatus === '' || status === selStatus;

            if (matchSearch && matchProd && matchCat && matchSub && matchStatus) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        // Update counter & empty state
        const counter = document.getElementById('tableArticleCounter');
        if (counter) counter.textContent = `Showing ${visibleCount} Articles`;

        const noRow = document.getElementById('no_articles_row');
        if (noRow) noRow.style.display = (visibleCount === 0 && rows.length > 0) ? 'table-row' : 'none';
    }

    // Attach real-time filter listeners
    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('wikiSearchInput');
        const filterProd = document.getElementById('filterProductSelect');
        const filterCat = document.getElementById('filterCategorySelect');
        const filterSub = document.getElementById('filterSubcategorySelect');
        const filterStatus = document.getElementById('filterStatusSelect');
        const filterForm = document.getElementById('wikiFilterForm');

        if (searchInput) searchInput.addEventListener('input', applyArticleFilters);
        if (filterProd) filterProd.addEventListener('change', applyArticleFilters);
        if (filterCat) filterCat.addEventListener('change', applyArticleFilters);
        if (filterSub) filterSub.addEventListener('change', applyArticleFilters);
        if (filterStatus) filterStatus.addEventListener('change', applyArticleFilters);

        // Delegated event listener for dynamically added multi-section card controls
        const multiSectionsList = document.getElementById('multi_sections_list');
        if (multiSectionsList && !multiSectionsList.dataset.delegatedAttached) {
            multiSectionsList.dataset.delegatedAttached = 'true';
            multiSectionsList.addEventListener('click', (e) => {
                const removeBtn = e.target.closest('.btn-remove-sec');
                if (removeBtn) {
                    e.preventDefault();
                    window.removeSection(removeBtn);
                    return;
                }
                const moveUpBtn = e.target.closest('.btn-move-up');
                if (moveUpBtn) {
                    e.preventDefault();
                    window.moveSectionUp(moveUpBtn);
                    return;
                }
                const moveDownBtn = e.target.closest('.btn-move-down');
                if (moveDownBtn) {
                    e.preventDefault();
                    window.moveSectionDown(moveDownBtn);
                    return;
                }
            });
        }
    });

    // Dependent filtering on filter toolbar
    window.onFilterProductChanged = function(productId) {
        const subSelect = document.getElementById('filterSubcategorySelect');
        if (!subSelect) return;
        const options = subSelect.querySelectorAll('option[data-pid]');
        options.forEach(opt => {
            const p = opt.getAttribute('data-pid');
            if (!productId || p === productId) {
                opt.style.display = '';
            } else {
                opt.style.display = 'none';
                if (opt.selected) subSelect.value = '';
            }
        });
        applyArticleFilters();
    };

    window.onFilterCategoryChanged = function(categoryId) {
        const subSelect = document.getElementById('filterSubcategorySelect');
        if (!subSelect) return;
        const options = subSelect.querySelectorAll('option[data-cid]');
        options.forEach(opt => {
            const c = opt.getAttribute('data-cid');
            if (!categoryId || c === categoryId) {
                opt.style.display = '';
            } else {
                opt.style.display = 'none';
                if (opt.selected) subSelect.value = '';
            }
        });
        applyArticleFilters();
    };

    // =========================================================
    // Dependent Dropdowns for Add/Edit Form
    // =========================================================
    window.loadCategoriesForProduct = function(productId, targetSelectId, selectedVal, callback) {
        const select = document.getElementById(targetSelectId);
        if (!select) return;

        if (!productId) {
            select.innerHTML = '<option value="">-- Select Product First --</option>';
            if (callback) callback();
            return;
        }

        select.innerHTML = '<option value="">Loading categories...</option>';
        fetch(getAdminBaseUrl() + '/api/categories?product_id=' + encodeURIComponent(productId), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => res.json())
            .then(res => {
                if (res.csrf_token) updateCsrfTokens(res.csrf_token);
                if (res.status === 'success' && Array.isArray(res.data)) {
                    let html = '<option value="">-- Select Category --</option>';
                    res.data.forEach(c => {
                        const sel = (selectedVal && String(selectedVal) === String(c.id)) ? 'selected' : '';
                        html += `<option value="${escapeHtml(c.id)}" ${sel}>${escapeHtml(c.name)}</option>`;
                    });
                    select.innerHTML = html;
                } else {
                    select.innerHTML = '<option value="">-- No Categories Found --</option>';
                }
                if (callback) callback();
            })
            .catch(() => {
                select.innerHTML = '<option value="">-- Error Loading Categories --</option>';
                if (callback) callback();
            });
    };

    window.loadSubcategoriesForCategory = function(productId, categoryId, targetSelectId, selectedVal, callback) {
        const select = document.getElementById(targetSelectId);
        if (!select) return;

        if (!productId || !categoryId) {
            select.innerHTML = '<option value="">-- Select Category First --</option>';
            if (callback) callback();
            return;
        }

        select.innerHTML = '<option value="">Loading subcategories...</option>';
        fetch(getAdminBaseUrl() + '/api/subcategories?product_id=' + encodeURIComponent(productId) + '&category_id=' + encodeURIComponent(categoryId), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => res.json())
            .then(res => {
                if (res.csrf_token) updateCsrfTokens(res.csrf_token);
                if (res.status === 'success' && Array.isArray(res.data)) {
                    let html = '<option value="">-- Select Subcategory / Topic --</option>';
                    res.data.forEach(s => {
                        const sel = (selectedVal && String(selectedVal) === String(s.id)) ? 'selected' : '';
                        html += `<option value="${escapeHtml(s.id)}" ${sel}>${escapeHtml(s.subcategory)}</option>`;
                    });
                    select.innerHTML = html;
                } else {
                    select.innerHTML = '<option value="">-- No Subcategories (Optional) --</option>';
                }
                if (callback) callback();
            })
            .catch(() => {
                select.innerHTML = '<option value="">-- Error Loading Subcategories --</option>';
                if (callback) callback();
            });
    };

    window.onAdminProductChanged = function(productId) {
        window.loadCategoriesForProduct(productId, 'con_category_select', null, function() {
            document.getElementById('con_subcategory_select').innerHTML = '<option value="">-- Select Category First --</option>';
        });
    };

    window.onAdminCategoryChanged = function(categoryId) {
        const productId = document.getElementById('con_pid')?.value;
        window.loadSubcategoriesForCategory(productId, categoryId, 'con_subcategory_select', null, function() {
            if (typeof window.refreshAllMultiSectionSubcategories === 'function') {
                window.refreshAllMultiSectionSubcategories();
            }
        });
    };

    // =========================================================
    // WYSIWYG Editor Commands & Formatting
    // =========================================================
    window.execEditorCmd = function(command, value = null) {
        const visualArea = document.getElementById('con_visual_editor');
        if (!visualArea) return;
        visualArea.focus();
        document.execCommand(command, false, value);
        syncEditorContent();
    };

    window.insertEditorLink = function() {
        const url = prompt('Enter destination link URL (https://...):', 'https://');
        if (url && url.trim() !== '' && url !== 'https://') {
            window.execEditorCmd('createLink', url.trim());
        }
    };

    window.insertEditorTable = function() {
        const visualArea = document.getElementById('con_visual_editor');
        if (!visualArea) return;
        const tableHtml = `
            <table class="table table-bordered my-3">
                <thead>
                    <tr><th>Specification Feature</th><th>Technical Description</th></tr>
                </thead>
                <tbody>
                    <tr><td>Operating Voltage</td><td>9V - 36V DC</td></tr>
                    <tr><td>Backup Battery</td><td>Internal Li-Po 450mAh</td></tr>
                </tbody>
            </table>
            <p><br></p>
        `;
        document.execCommand('insertHTML', false, tableHtml);
        syncEditorContent();
    };

    window.insertEditorCode = function() {
        const visualArea = document.getElementById('con_visual_editor');
        if (!visualArea) return;
        const codeHtml = `
            <pre><code># Device AT Command Configuration
AT+GPSLOC=1
AT+CONFIG="apn","internet"</code></pre>
            <p><br></p>
        `;
        document.execCommand('insertHTML', false, codeHtml);
        syncEditorContent();
    };

    window.insertEditorCallout = function(type = 'info') {
        const visualArea = document.getElementById('con_visual_editor');
        if (!visualArea) return;
        const isWarning = type === 'warning';
        const calloutHtml = `
            <div class="wiki-callout ${isWarning ? 'warning' : ''}">
                <strong>${isWarning ? 'WARNING:' : 'NOTE:'}</strong> Enter important technical instruction or safety note here.
            </div>
            <p><br></p>
        `;
        document.execCommand('insertHTML', false, calloutHtml);
        syncEditorContent();
    };

    window.toggleEditorMode = function() {
        const visualArea = document.getElementById('con_visual_editor');
        const sourceArea = document.getElementById('con_discription');
        const toolbar = document.getElementById('wikiEditorToolbar');
        const toggleBtn = document.getElementById('btnToggleEditorMode');

        if (!visualArea || !sourceArea) return;

        window.isEditorSourceMode = !window.isEditorSourceMode;

        if (window.isEditorSourceMode) {
            sourceArea.value = visualArea.innerHTML;
            visualArea.style.display = 'none';
            sourceArea.style.display = 'block';
            if (toolbar) toolbar.style.opacity = '0.5';
            if (toggleBtn) toggleBtn.innerHTML = '<strong>Visual WYSIWYG</strong>';
        } else {
            visualArea.innerHTML = sourceArea.value;
            sourceArea.style.display = 'none';
            visualArea.style.display = 'block';
            if (toolbar) toolbar.style.opacity = '1';
            if (toggleBtn) toggleBtn.innerHTML = '<span>HTML Source</span>';
        }
    };

    window.syncEditorContent = function() {
        const visualArea = document.getElementById('con_visual_editor');
        const sourceArea = document.getElementById('con_discription');
        if (visualArea && sourceArea) {
            if (!window.isEditorSourceMode) {
                sourceArea.value = visualArea.innerHTML;
            } else {
                visualArea.innerHTML = sourceArea.value;
            }
        }
    };

    // Auto-sync on input
    document.addEventListener('DOMContentLoaded', () => {
        const visualArea = document.getElementById('con_visual_editor');
        if (visualArea) {
            visualArea.addEventListener('input', window.syncEditorContent);
        }
    });

    // =========================================================
    // Image Insertion & Media Library
    // =========================================================
    window.openInsertImageModal = function(targetEditorId = 'con_visual_editor') {
        window.activeImageEditorTarget = targetEditorId;
        const modalEl = document.getElementById('modalInsertImage');
        if (!modalEl) return;

        // Reset file input
        const fileInput = document.getElementById('modal_image_file');
        if (fileInput) fileInput.value = '';

        // Load existing images
        const listEl = document.getElementById('modal_existing_images_list');
        if (listEl) {
            listEl.innerHTML = '<span class="small text-muted p-2">Loading image library...</span>';
            fetch(getAdminBaseUrl() + '/api/article-images', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(res => res.json())
                .then(res => {
                    if (res.status === 'success' && Array.isArray(res.data) && res.data.length > 0) {
                        let html = '';
                        res.data.slice(0, 24).forEach(img => {
                            html += `
                                <div class="border rounded-2 p-1 bg-white cursor-pointer hover-shadow" style="width: 70px; height: 70px; display: flex; align-items: center; justify-content: center; overflow: hidden;" onclick="selectLibraryImage('${escapeHtml(img.url)}')">
                                    <img src="${escapeHtml(img.url)}" alt="${escapeHtml(img.filename)}" style="max-height: 60px; max-width: 60px; object-fit: contain;">
                                </div>
                            `;
                        });
                        listEl.innerHTML = html;
                    } else {
                        listEl.innerHTML = '<span class="small text-muted p-2">No uploaded images yet. Upload one above.</span>';
                    }
                })
                .catch(() => {
                    listEl.innerHTML = '<span class="small text-danger p-2">Error loading media library.</span>';
                });
        }

        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    };

    window.selectedLibraryImageUrl = '';
    window.selectLibraryImage = function(url) {
        window.selectedLibraryImageUrl = url;
        showToast('Selected image from library', 'info');
    };

    window.executeInsertImage = function() {
        const fileInput = document.getElementById('modal_image_file');
        const align = document.getElementById('modal_img_align')?.value || 'center';
        const width = document.getElementById('modal_img_width')?.value || '100%';
        const alt = document.getElementById('modal_img_alt')?.value || 'Atlanta Systems Hardware Guide';
        const caption = document.getElementById('modal_img_caption')?.value || '';

        const insertIntoEditor = function(imgUrl) {
            let style = 'max-width: 100%; border-radius: 6px; margin: 0.75rem 0;';
            if (width !== 'auto') style += ` width: ${width};`;
            if (align === 'center') style += ' display: block; margin-left: auto; margin-right: auto;';
            else if (align === 'left') style += ' float: left; margin-right: 1.25rem;';
            else if (align === 'right') style += ' float: right; margin-left: 1.25rem;';

            let figureHtml = `<img src="${escapeHtml(imgUrl)}" alt="${escapeHtml(alt)}" style="${style}">`;
            if (caption.trim() !== '') {
                figureHtml = `
                    <figure class="my-3 text-center">
                        ${figureHtml}
                        <figcaption class="small text-muted mt-1 fst-italic">${escapeHtml(caption)}</figcaption>
                    </figure>
                `;
            } else {
                figureHtml += '<p><br></p>';
            }

            const visualArea = document.getElementById(window.activeImageEditorTarget || 'con_visual_editor');
            if (visualArea) {
                visualArea.focus();
                document.execCommand('insertHTML', false, figureHtml);
                window.syncEditorContent();
                if (window.activeImageEditorTarget && window.activeImageEditorTarget.startsWith('sec_visual_editor_')) {
                    const rawId = window.activeImageEditorTarget.replace('sec_visual_editor_', 'sec_discription_');
                    const rawEl = document.getElementById(rawId);
                    if (rawEl) rawEl.value = visualArea.innerHTML;
                }
            }

            const modalEl = document.getElementById('modalInsertImage');
            if (modalEl) {
                const modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
            }
            showToast('Image inserted successfully!');
        };

        if (fileInput && fileInput.files && fileInput.files.length > 0) {
            // Upload file via AJAX
            const formData = new FormData();
            formData.append('image', fileInput.files[0]);
            formData.append('csrf_test_name', getCsrfToken());

            const btn = document.getElementById('btnExecuteInsertImage');
            if (btn) { btn.disabled = true; btn.innerHTML = 'Uploading...'; }

            fetch(getAdminBaseUrl() + '/upload/article-image', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(res => {
                if (btn) { btn.disabled = false; btn.innerHTML = 'Insert Image'; }
                if (res.csrf_token) updateCsrfTokens(res.csrf_token);
                if (res.success && res.url) {
                    insertIntoEditor(res.url);
                } else {
                    alert('Upload failed: ' + (res.error || 'Unknown error'));
                }
            })
            .catch(() => {
                if (btn) { btn.disabled = false; btn.innerHTML = 'Insert Image'; }
                alert('Network error while uploading image.');
            });
        } else if (window.selectedLibraryImageUrl) {
            insertIntoEditor(window.selectedLibraryImageUrl);
            window.selectedLibraryImageUrl = '';
        } else {
            alert('Please select an image file to upload or choose an image from the library.');
        }
    };

    // =========================================================
    // Add / Edit Article Workflow
    // =========================================================
    window.openNewArticleModal = function(productId = null, categoryId = null, subcategoryId = null, mode = 'single') {
        const form = document.getElementById('formArticleContent');
        if (form) form.reset();

        document.getElementById('con_id').value = '';
        document.getElementById('conModalTitle').textContent = 'Create New Documentation Article';
        const btnSubmit = document.getElementById('btnSubmitArticle');
        if (btnSubmit) {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = `
                <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>Publish Article</span>
            `;
        }

        const modeBar = document.getElementById('article_creation_mode_bar');
        if (modeBar) modeBar.style.display = 'block';

        const list = document.getElementById('multi_sections_list');
        const emptyBox = document.getElementById('multi_sections_empty');
        if (list) list.innerHTML = '';
        if (emptyBox) emptyBox.style.display = 'block';
        window.multiSectionCounter = 0;

        window.switchArticleCreationMode(mode);

        const visualArea = document.getElementById('con_visual_editor');
        const sourceArea = document.getElementById('con_discription');
        if (visualArea) visualArea.innerHTML = '<p>Enter article documentation content here...</p>';
        if (sourceArea) sourceArea.value = '<p>Enter article documentation content here...</p>';

        const pSelect = document.getElementById('con_pid');
        if (pSelect) {
            if (productId) {
                pSelect.value = productId;
                window.loadCategoriesForProduct(productId, 'con_category_select', categoryId, function() {
                    if (categoryId) {
                        window.loadSubcategoriesForCategory(productId, categoryId, 'con_subcategory_select', subcategoryId);
                    }
                });
            } else {
                pSelect.value = '';
                document.getElementById('con_category_select').innerHTML = '<option value="">-- Select Product First --</option>';
                document.getElementById('con_subcategory_select').innerHTML = '<option value="">-- Select Category First --</option>';
            }
        }

        const modalEl = document.getElementById('modalAddContent');
        if (modalEl) {
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    };

    window.loadEditArticle = function(articleId) {
        if (!articleId) return;

        // Reset and clear any lingering multi-section cards from previous Add Article sessions
        const list = document.getElementById('multi_sections_list');
        if (list) list.innerHTML = '';
        const emptyBox = document.getElementById('multi_sections_empty');
        if (emptyBox) emptyBox.style.display = 'block';
        window.multiSectionCounter = 0;

        fetch(getAdminBaseUrl() + '/api/article/' + encodeURIComponent(articleId), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success' && res.data) {
                    if (res.csrf_token) updateCsrfTokens(res.csrf_token);

                    const art = res.data;
                    document.getElementById('con_id').value = art.id || '';
                    document.getElementById('conModalTitle').textContent = 'Edit Article: ' + (art.title || '');
                    document.getElementById('con_title').value = art.title || '';
                    document.getElementById('con_slug').value = art.slug || '';
                    document.getElementById('con_short_desc').value = art.short_description || '';
                    document.getElementById('con_sort_order').value = art.sort_order || 1;
                    document.getElementById('con_status').value = art.status !== undefined ? art.status : 1;

                    // Switch to single mode and hide mode bar on edit
                    const modeBar = document.getElementById('article_creation_mode_bar');
                    if (modeBar) modeBar.style.display = 'none';
                    window.switchArticleCreationMode('single');

                    // Reset editor view mode back to WYSIWYG if source mode was open
                    if (window.isEditorSourceMode) {
                        window.toggleEditorMode();
                    }

                    // Set editor content
                    const raw = art.discription || '';
                    const visualArea = document.getElementById('con_visual_editor');
                    const sourceArea = document.getElementById('con_discription');
                    if (visualArea) visualArea.innerHTML = raw;
                    if (sourceArea) sourceArea.value = raw;

                    // Set product and cascade category/subcategory
                    const pSelect = document.getElementById('con_pid');
                    if (pSelect) pSelect.value = art.pid || '';

                    // Synchronously populate categories and subcategories if included in response
                    if (Array.isArray(res.categories)) {
                        let catHtml = '<option value="">-- Select Category --</option>';
                        res.categories.forEach(c => {
                            const isSel = (String(c.id) === String(art.wiki_category)) ? 'selected' : '';
                            catHtml += `<option value="${escapeHtml(c.id)}" ${isSel}>${escapeHtml(c.name)}</option>`;
                        });
                        const catSelect = document.getElementById('con_category_select');
                        if (catSelect) catSelect.innerHTML = catHtml;
                    }
                    if (Array.isArray(res.subcategories)) {
                        let subHtml = '<option value="">-- Select Subcategory / Topic --</option>';
                        res.subcategories.forEach(s => {
                            const isSel = (String(s.id) === String(art.wiki_subcategory)) ? 'selected' : '';
                            subHtml += `<option value="${escapeHtml(s.id)}" ${isSel}>${escapeHtml(s.subcategory)}</option>`;
                        });
                        const subSelect = document.getElementById('con_subcategory_select');
                        if (subSelect) subSelect.innerHTML = subHtml;
                    }

                    // Fallback to asynchronous cascading load if categories or subcategories were not provided
                    if (!res.categories || !res.subcategories) {
                        window.loadCategoriesForProduct(art.pid, 'con_category_select', art.wiki_category, function() {
                            window.loadSubcategoriesForCategory(art.pid, art.wiki_category, 'con_subcategory_select', art.wiki_subcategory);
                        });
                    }

                    const btnSubmit = document.getElementById('btnSubmitArticle');
                    if (btnSubmit) {
                        btnSubmit.disabled = false;
                        btnSubmit.innerHTML = `
                            <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            <span>Update Article</span>
                        `;
                    }

                    const modalEl = document.getElementById('modalAddContent');
                    if (modalEl) {
                        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                        modal.show();
                    }
                } else {
                    alert('Could not load article: ' + (res.message || 'Article not found.'));
                }
            })
            .catch(() => alert('Network error while loading article details.'));
    };

    window.switchArticleCreationMode = function(mode) {
        const singleFields = document.getElementById('con_single_article_fields');
        const singleFooter = document.getElementById('con_single_footer');
        const multiContainer = document.getElementById('con_multi_section_container');
        const multiFooter = document.getElementById('con_multi_footer');
        const singleSubCol = document.getElementById('con_single_subcategory_col');
        const conTitle = document.getElementById('con_title');

        if (mode === 'multi') {
            if (singleFields) singleFields.style.display = 'none';
            if (singleFooter) singleFooter.style.display = 'none';
            if (singleSubCol) singleSubCol.style.display = 'none';
            if (multiContainer) multiContainer.style.display = 'block';
            if (multiFooter) multiFooter.style.display = 'flex';
            if (conTitle) conTitle.required = false;

            // Re-enable and restore required attribute on multi-section inputs
            document.querySelectorAll('.multi-section-card select.multi-sec-subcat, .multi-section-card input.multi-sec-title').forEach(el => {
                el.required = true;
                el.disabled = false;
            });
            document.querySelectorAll('.multi-section-card input, .multi-section-card textarea').forEach(el => {
                el.disabled = false;
            });

            const radioMulti = document.getElementById('mode_multi');
            if (radioMulti) radioMulti.checked = true;

            const existing = document.querySelectorAll('.multi-section-card');
            if (existing.length === 0) {
                window.addMultiSection();
            }
        } else {
            if (multiContainer) multiContainer.style.display = 'none';
            if (multiFooter) multiFooter.style.display = 'none';
            if (singleSubCol) singleSubCol.style.display = 'block';
            if (singleFields) singleFields.style.display = 'block';
            if (singleFooter) singleFooter.style.display = 'flex';
            if (conTitle) conTitle.required = true;

            // CRITICAL: Disable all multi-section inputs and remove required so HTML5 constraint validation is never blocked!
            document.querySelectorAll('.multi-section-card input, .multi-section-card select, .multi-section-card textarea').forEach(el => {
                el.required = false;
                el.disabled = true;
            });

            const radioSingle = document.getElementById('mode_single');
            if (radioSingle) radioSingle.checked = true;
        }
    };

    // =========================================================
    // Multi-Section Article Workflow
    // =========================================================
    window.multiSectionCounter = 0;

    function buildMultiSectionCardHtml(sId, initialData) {
        initialData = initialData || {};
        const articleId = initialData.id || '';
        const subcatId = initialData.wiki_subcategory || '';
        const title = initialData.title || '';
        const slug = initialData.slug || '';
        const desc = initialData.short_description || '';
        const order = initialData.sort_order || sId;
        const content = initialData.discription || '<p>Enter section guide content...</p>';

        const baseSubcatSelect = document.getElementById('con_subcategory_select');
        let optionsHtml = '<option value="">-- Select Subcategory / Topic --</option>';
        if (baseSubcatSelect && baseSubcatSelect.options && baseSubcatSelect.options.length > 0) {
            for (let i = 0; i < baseSubcatSelect.options.length; i++) {
                const opt = baseSubcatSelect.options[i];
                if (opt.value) {
                    const isSel = (String(opt.value) === String(subcatId)) ? 'selected' : '';
                    optionsHtml += `<option value="${escapeHtml(opt.value)}" ${isSel}>${escapeHtml(opt.textContent)}</option>`;
                }
            }
        }

        return `
        <div class="card border rounded-3 p-3 bg-white shadow-xs multi-section-card mb-3" id="multi_section_card_${sId}" data-section-id="${sId}" data-article-id="${escapeHtml(articleId)}">
            <input type="hidden" class="multi-sec-article-id" value="${escapeHtml(articleId)}">
            <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3 bg-light p-2 rounded-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary px-2 py-1 multi-sec-badge font-monospace">Section ${sId}</span>
                    ${articleId ? `<span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.72rem;">#${escapeHtml(articleId)}</span>` : ''}
                    <strong class="text-dark small multi-sec-title-preview ms-1">${title ? escapeHtml(title) : 'Untitled Section'}</strong>
                </div>
                <div class="d-flex align-items-center gap-1">
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 btn-move-up" onclick="moveSectionUp(this)" title="Move section up">&uarr; Up</button>
                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 btn-move-down" onclick="moveSectionDown(this)" title="Move section down">&darr; Down</button>
                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-remove-sec" onclick="removeSection(this)" title="Remove this section">&times; Remove</button>
                </div>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-md-5">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <label class="form-label smaller fw-semibold text-dark mb-0">Subcategory / Topic <span class="text-danger">*</span></label>
                        <button type="button" class="btn btn-link btn-xs p-0 text-decoration-none fw-semibold" style="font-size: 0.75rem;" onclick="openInlineAddSubcategory('sec_subcat_select_${sId}')">+ Add Subcategory</button>
                    </div>
                    <select id="sec_subcat_select_${sId}" class="form-select form-select-sm multi-sec-subcat" required>
                        ${optionsHtml}
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label smaller fw-semibold text-dark mb-1">Section Article Title <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm multi-sec-title" value="${escapeHtml(title)}" required placeholder="e.g. Connecting Cables & Power Wiring" oninput="updateSectionTitlePreview(this)">
                </div>
                <div class="col-md-2">
                    <label class="form-label smaller fw-semibold text-dark mb-1">Sort Order</label>
                    <input type="number" class="form-control form-control-sm multi-sec-order" value="${escapeHtml(order)}" onchange="this.dataset.userEdited = 'true'">
                </div>
                <div class="col-md-6">
                    <label class="form-label smaller fw-semibold text-dark mb-1">URL Slug (Auto if blank)</label>
                    <input type="text" class="form-control form-control-sm multi-sec-slug" value="${escapeHtml(slug)}" placeholder="e.g. connecting-cables">
                </div>
                <div class="col-md-6">
                    <label class="form-label smaller fw-semibold text-dark mb-1">Short Summary / Description</label>
                    <input type="text" class="form-control form-control-sm multi-sec-desc" value="${escapeHtml(desc)}" placeholder="Summary for this section">
                </div>
            </div>
            <div class="border rounded-2 overflow-hidden mt-2">
                <div class="bg-light p-1 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-1">
                    <div class="d-flex align-items-center gap-1 flex-wrap">
                        <button type="button" class="btn btn-xs btn-light border py-0 px-2" onclick="execSecCmd('sec_visual_editor_${sId}', 'formatBlock', '<h2>')"><strong>H2</strong></button>
                        <button type="button" class="btn btn-xs btn-light border py-0 px-2" onclick="execSecCmd('sec_visual_editor_${sId}', 'formatBlock', '<h3>')"><strong>H3</strong></button>
                        <button type="button" class="btn btn-xs btn-light border py-0 px-2" onclick="execSecCmd('sec_visual_editor_${sId}', 'formatBlock', '<p>')">P</button>
                        <span class="border-end mx-1" style="height: 16px;"></span>
                        <button type="button" class="btn btn-xs btn-light border py-0 px-2" onclick="execSecCmd('sec_visual_editor_${sId}', 'bold')"><strong>B</strong></button>
                        <button type="button" class="btn btn-xs btn-light border py-0 px-2" onclick="execSecCmd('sec_visual_editor_${sId}', 'italic')"><em>I</em></button>
                        <button type="button" class="btn btn-xs btn-light border py-0 px-2" onclick="execSecCmd('sec_visual_editor_${sId}', 'insertUnorderedList')">&bull; List</button>
                        <button type="button" class="btn btn-xs btn-light border py-0 px-2" onclick="execSecCmd('sec_visual_editor_${sId}', 'insertOrderedList')">1. List</button>
                        <span class="border-end mx-1" style="height: 16px;"></span>
                        <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 d-inline-flex align-items-center gap-1" onclick="openInsertImageModal('sec_visual_editor_${sId}')">
                            <svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Insert Image</span>
                        </button>
                    </div>
                    <div>
                        <button type="button" class="btn btn-xs btn-outline-dark py-0 px-2" onclick="toggleSecEditorMode('sec_visual_editor_${sId}', 'sec_discription_${sId}', this)">HTML</button>
                    </div>
                </div>
                <div id="sec_visual_editor_${sId}" class="wiki-article-body p-3 bg-white multi-sec-visual" contenteditable="true" style="min-height: 160px; max-height: 350px; overflow-y: auto; outline: none;" oninput="onSecVisualInput('sec_visual_editor_${sId}', 'sec_discription_${sId}')">
                    ${content}
                </div>
                <textarea id="sec_discription_${sId}" class="form-control font-monospace smaller border-0 p-3 multi-sec-raw" rows="7" style="display: none; border-radius: 0; outline: none;" placeholder="Raw HTML...">${escapeHtml(content)}</textarea>
            </div>
        </div>`;
    }

    window.execSecCmd = function(editorId, cmd, val) {
        const el = document.getElementById(editorId);
        if (!el) return;
        el.focus();
        document.execCommand(cmd, false, val || null);
        const rawId = editorId.replace('sec_visual_editor_', 'sec_discription_');
        const rawEl = document.getElementById(rawId);
        if (rawEl) rawEl.value = el.innerHTML;
    };

    window.onSecVisualInput = function(visId, rawId) {
        const vis = document.getElementById(visId);
        const raw = document.getElementById(rawId);
        if (vis && raw) {
            raw.value = vis.innerHTML;
        }
    };

    window.toggleSecEditorMode = function(visId, rawId, btn) {
        const vis = document.getElementById(visId);
        const raw = document.getElementById(rawId);
        if (!vis || !raw) return;

        if (vis.style.display !== 'none') {
            raw.value = vis.innerHTML;
            vis.style.display = 'none';
            raw.style.display = 'block';
            raw.focus();
            if (btn) btn.textContent = 'Visual';
        } else {
            vis.innerHTML = raw.value;
            raw.style.display = 'none';
            vis.style.display = 'block';
            vis.focus();
            if (btn) btn.textContent = 'HTML';
        }
    };

    window.updateSectionTitlePreview = function(input) {
        const card = input.closest('.multi-section-card');
        if (!card) return;
        const preview = card.querySelector('.multi-sec-title-preview');
        if (preview) {
            preview.textContent = input.value.trim() ? input.value.trim() : 'Untitled Section';
        }
    };

    window.syncAllMultiSectionEditors = function() {
        document.querySelectorAll('.multi-section-card').forEach(card => {
            const vis = card.querySelector('.multi-sec-visual');
            const txt = card.querySelector('.multi-sec-raw');
            if (vis && txt) {
                if (vis.style.display !== 'none') {
                    txt.value = vis.innerHTML;
                } else {
                    vis.innerHTML = txt.value;
                }
            }
        });
    };

    window.restoreAllMultiSectionEditors = function() {
        document.querySelectorAll('.multi-section-card').forEach(card => {
            const vis = card.querySelector('.multi-sec-visual');
            const txt = card.querySelector('.multi-sec-raw');
            if (vis && txt && txt.value) {
                if (vis.style.display !== 'none') {
                    vis.innerHTML = txt.value;
                }
            }
        });
    };

    window.updateMultiSectionBadges = function() {
        const cards = document.querySelectorAll('.multi-section-card');
        cards.forEach((card, idx) => {
            const badge = card.querySelector('.multi-sec-badge');
            if (badge) badge.textContent = `Section ${idx + 1}`;
            const orderInp = card.querySelector('.multi-sec-order');
            if (orderInp && !orderInp.dataset.userEdited) {
                orderInp.value = idx + 1;
            }
        });
    };

    window.refreshAllMultiSectionSubcategories = function() {
        const baseSubcat = document.getElementById('con_subcategory_select');
        if (!baseSubcat) return;
        const cards = document.querySelectorAll('.multi-section-card');
        cards.forEach(card => {
            const select = card.querySelector('.multi-sec-subcat');
            if (!select) return;
            const currentVal = select.value;
            select.innerHTML = baseSubcat.innerHTML;
            if (currentVal && select.querySelector(`option[value="${currentVal}"]`)) {
                select.value = currentVal;
            }
        });
    };

    window.addMultiSection = function(initialData) {
        initialData = initialData || {};
        const baseSubcat = document.getElementById('con_subcategory_select');
        if (!initialData.wiki_subcategory && baseSubcat && baseSubcat.value) {
            initialData.wiki_subcategory = baseSubcat.value;
        }

        window.multiSectionCounter = (window.multiSectionCounter || 0) + 1;
        const sId = window.multiSectionCounter;

        window.syncAllMultiSectionEditors();

        const list = document.getElementById('multi_sections_list');
        const emptyBox = document.getElementById('multi_sections_empty');
        if (!list) return;

        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = buildMultiSectionCardHtml(sId, initialData);
        const newCard = tempDiv.firstElementChild;
        list.appendChild(newCard);

        window.restoreAllMultiSectionEditors();
        window.updateMultiSectionBadges();

        if (emptyBox) emptyBox.style.display = 'none';

        const newTitle = newCard.querySelector('.multi-sec-title');
        if (newTitle) {
            setTimeout(() => newTitle.focus(), 50);
        }
    };

    window.removeSection = function(btn) {
        const card = btn.closest('.multi-section-card');
        if (!card) return;

        const titleInp = card.querySelector('.multi-sec-title');
        const hasContent = titleInp && titleInp.value.trim().length > 0;
        if (hasContent) {
            if (!confirm(`Are you sure you want to remove "${titleInp.value.trim()}"?`)) {
                return;
            }
        }

        window.syncAllMultiSectionEditors();
        card.remove();
        window.restoreAllMultiSectionEditors();
        window.updateMultiSectionBadges();

        const remaining = document.querySelectorAll('.multi-section-card');
        const emptyBox = document.getElementById('multi_sections_empty');
        if (remaining.length === 0 && emptyBox) {
            emptyBox.style.display = 'block';
        }
    };

    window.moveSectionUp = function(btn) {
        const card = btn.closest('.multi-section-card');
        if (!card) return;
        const prev = card.previousElementSibling;
        if (!prev || !prev.classList.contains('multi-section-card')) return;

        window.syncAllMultiSectionEditors();
        card.parentNode.insertBefore(card, prev);
        window.restoreAllMultiSectionEditors();
        window.updateMultiSectionBadges();
    };

    window.moveSectionDown = function(btn) {
        const card = btn.closest('.multi-section-card');
        if (!card) return;
        const next = card.nextElementSibling;
        if (!next || !next.classList.contains('multi-section-card')) return;

        window.syncAllMultiSectionEditors();
        card.parentNode.insertBefore(next, card);
        window.restoreAllMultiSectionEditors();
        window.updateMultiSectionBadges();
    };

    window.submitMultiSectionArticles = function(status) {
        const pSelect = document.getElementById('con_pid');
        const cSelect = document.getElementById('con_category_select');
        const pid = pSelect ? pSelect.value : '';
        const catId = cSelect ? cSelect.value : '';

        if (!pid || !catId) {
            alert('Please select both a Hardware Product and a Documentation Category first.');
            if (!pid && pSelect) pSelect.focus();
            else if (!catId && cSelect) cSelect.focus();
            return;
        }

        const cards = document.querySelectorAll('.multi-section-card');
        if (cards.length === 0) {
            alert('Please add at least one documentation section before saving.');
            return;
        }

        window.syncAllMultiSectionEditors();

        const sections = [];
        let validationError = null;

        cards.forEach((card, idx) => {
            if (validationError) return;
            const secNum = idx + 1;
            const subcatSelect = card.querySelector('.multi-sec-subcat');
            const titleInput = card.querySelector('.multi-sec-title');
            const slugInput = card.querySelector('.multi-sec-slug');
            const descInput = card.querySelector('.multi-sec-desc');
            const orderInput = card.querySelector('.multi-sec-order');
            const rawTextarea = card.querySelector('.multi-sec-raw');

            const subcat = subcatSelect ? subcatSelect.value : '';
            const title = titleInput ? titleInput.value.trim() : '';
            const slug = slugInput ? slugInput.value.trim() : '';
            const desc = descInput ? descInput.value.trim() : '';
            const order = orderInput && orderInput.value ? parseInt(orderInput.value, 10) : secNum;
            const content = rawTextarea ? rawTextarea.value.trim() : '';

            if (!subcat) {
                validationError = `Section ${secNum}: Please select a Subcategory / Topic.`;
                if (subcatSelect) subcatSelect.focus();
                return;
            }
            if (!title) {
                validationError = `Section ${secNum}: Article Title is required.`;
                if (titleInput) titleInput.focus();
                return;
            }
            if (!content || content === '<p><br></p>' || content === '<p></p>' || content === '<p>Enter section guide content...</p>') {
                validationError = `Section ${secNum}: Article documentation content is required.`;
                const vis = card.querySelector('.multi-sec-visual');
                if (vis) vis.focus();
                return;
            }

            const artIdInput = card.querySelector('.multi-sec-article-id');
            const artId = artIdInput && artIdInput.value ? parseInt(artIdInput.value, 10) : (card.dataset.articleId ? parseInt(card.dataset.articleId, 10) : 0);

            const secData = {
                wiki_subcategory: subcat,
                title: title,
                slug: slug,
                short_description: desc,
                discription: content,
                sort_order: isNaN(order) ? secNum : order,
                status: status
            };
            if (artId > 0) {
                secData.id = artId;
            }
            sections.push(secData);
        });

        if (validationError) {
            alert(validationError);
            return;
        }

        const btnDraft = document.getElementById('btnMultiSaveDraft');
        const btnPub = document.getElementById('btnMultiPublish');
        const originalDraftHtml = btnDraft ? btnDraft.innerHTML : 'Save All as Drafts';
        const originalPubHtml = btnPub ? btnPub.innerHTML : 'Publish All Sections';

        if (btnDraft) btnDraft.disabled = true;
        if (btnPub) {
            btnPub.disabled = true;
            btnPub.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status"></span> ${status === 1 ? 'Publishing...' : 'Saving Drafts...'}`;
        }

        const formData = new FormData();
        formData.append('pid', pid);
        formData.append('wiki_category', catId);
        formData.append('status', status);
        formData.append('sections', JSON.stringify(sections));
        formData.append('csrf_test_name', getCsrfToken());

        fetch(getAdminBaseUrl() + '/save-multi-content', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (btnDraft) btnDraft.disabled = false;
            if (btnPub) {
                btnPub.disabled = false;
                btnPub.innerHTML = originalPubHtml;
            }
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                showToast(`Success! ${res.count || sections.length} documentation article sections saved successfully.`);
                const modalEl = document.getElementById('modalAddContent');
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
                const list = document.getElementById('multi_sections_list');
                const emptyBox = document.getElementById('multi_sections_empty');
                if (list) list.innerHTML = '';
                if (emptyBox) emptyBox.style.display = 'block';
                window.multiSectionCounter = 0;

                setTimeout(() => window.location.reload(), 600);
            } else {
                alert('Save failed: ' + (res.message || 'Validation error while saving sections.'));
            }
        })
        .catch(err => {
            if (btnDraft) btnDraft.disabled = false;
            if (btnPub) {
                btnPub.disabled = false;
                btnPub.innerHTML = originalPubHtml;
            }
            alert('Network error while saving documentation sections.');
        });
    };

    window.submitMultiSectionForm = window.submitMultiSectionArticles;

    window.saveSingleArticleDraft = function() {
        const statusSelect = document.getElementById('con_status');
        if (statusSelect) statusSelect.value = 0;
        window.syncEditorContent();
        const form = document.getElementById('formArticleContent');
        if (form) form.requestSubmit();
    };

    window.handleArticleFormSubmit = function(e) {
        e.preventDefault();
        window.syncEditorContent();

        const form = document.getElementById('formArticleContent');
        const formData = new FormData(form);
        const btn = document.getElementById('btnSubmitArticle');
        const originalBtnHtml = btn ? btn.innerHTML : '';

        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...';
        }

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalBtnHtml;
            }
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                showToast(res.message || 'Article saved successfully.');
                const modalEl = document.getElementById('modalAddContent');
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
                // Reload to refresh full hierarchy & metrics safely
                setTimeout(() => window.location.reload(), 600);
            } else {
                alert('Save failed: ' + (res.message || 'Validation error.'));
            }
        })
        .catch(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalBtnHtml;
            }
            alert('Network error while saving article.');
        });

        return false;
    };

    // =========================================================
    // Publication Status Toggle
    // =========================================================
    window.toggleArticleStatus = function(articleId, btnElement) {
        if (!articleId) return;

        const originalText = btnElement.textContent.trim();
        btnElement.disabled = true;
        btnElement.textContent = '...';

        const formData = new FormData();
        formData.append('id', articleId);
        formData.append('csrf_test_name', getCsrfToken());

        fetch(getAdminBaseUrl() + '/toggle-status', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            btnElement.disabled = false;
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                const isPub = (parseInt(res.new_status, 10) === 1);
                btnElement.textContent = isPub ? 'Published' : 'Draft';
                btnElement.className = `btn btn-sm ${isPub ? 'btn-success' : 'btn-secondary'} py-0 px-2 rounded-pill status-toggle-btn`;

                const row = document.getElementById('article_row_' + articleId);
                if (row) {
                    row.setAttribute('data-status', isPub ? '1' : '0');
                    const portalBtn = row.querySelector('a.btn-outline-secondary[target="_blank"]');
                    if (portalBtn) {
                        if (isPub) portalBtn.classList.remove('disabled');
                        else portalBtn.classList.add('disabled');
                    }
                }
                showToast(`Article status updated to ${isPub ? 'Published' : 'Draft'}`);
            } else {
                btnElement.textContent = originalText;
                alert('Failed to toggle status: ' + (res.message || 'Unknown error'));
            }
        })
        .catch(() => {
            btnElement.disabled = false;
            btnElement.textContent = originalText;
            alert('Network error while updating status.');
        });
    };

    // =========================================================
    // Article Preview
    // =========================================================
    window.previewArticle = function(articleId) {
        if (!articleId) return;

        fetch(getAdminBaseUrl() + '/api/preview/' + encodeURIComponent(articleId), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success') {
                    document.getElementById('previewModalBadge').textContent = 'Documentation Preview (ID: #' + articleId + ')';
                    document.getElementById('previewModalTitle').textContent = res.title || 'Untitled Article';
                    document.getElementById('previewModalProduct').textContent = res.product_name || 'Hardware';
                    document.getElementById('previewModalCategory').textContent = res.category_name || 'Category';
                    document.getElementById('previewModalSubcategory').textContent = res.subcategory_name || '';
                    document.getElementById('previewModalShortDesc').textContent = res.short_desc || '';
                    document.getElementById('previewModalContent').innerHTML = res.html || '<p class="text-muted">No content.</p>';

                    const modalEl = document.getElementById('modalPreviewArticle');
                    if (modalEl) {
                        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                        modal.show();
                    }
                } else {
                    alert('Could not preview article: ' + (res.message || 'Not found.'));
                }
            })
            .catch(() => alert('Network error loading preview.'));
    };

    window.previewDraftFromEditor = function() {
        window.syncEditorContent();
        const title = document.getElementById('con_title')?.value || 'Untitled Draft';
        const content = document.getElementById('con_discription')?.value || '';
        const shortDesc = document.getElementById('con_short_desc')?.value || '';
        const pid = document.getElementById('con_pid')?.value || 0;
        const cid = document.getElementById('con_category_select')?.value || 0;
        const subid = document.getElementById('con_subcategory_select')?.value || '';

        const formData = new FormData();
        formData.append('title', title);
        formData.append('discription', content);
        formData.append('short_description', shortDesc);
        formData.append('pid', pid);
        formData.append('wiki_category', cid);
        formData.append('wiki_subcategory', subid);
        formData.append('csrf_test_name', getCsrfToken());

        fetch(getAdminBaseUrl() + '/preview-draft', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success') {
                document.getElementById('previewModalBadge').textContent = 'Draft Unsaved Preview';
                document.getElementById('previewModalTitle').textContent = title;
                document.getElementById('previewModalProduct').textContent = res.product_name || 'Hardware';
                document.getElementById('previewModalCategory').textContent = res.category_name || 'Category';
                document.getElementById('previewModalSubcategory').textContent = res.subcategory_name || '';
                document.getElementById('previewModalShortDesc').textContent = shortDesc;
                document.getElementById('previewModalContent').innerHTML = res.html || '<p class="text-muted">No content.</p>';

                const modalEl = document.getElementById('modalPreviewArticle');
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                    modal.show();
                }
            } else {
                alert('Draft preview failed.');
            }
        })
        .catch(() => alert('Network error during draft preview.'));
    };

    // =========================================================
    // Duplicate / Clone Article
    // =========================================================
    window.openDuplicateModal = function(articleId) {
        if (!articleId) return;

        fetch(getAdminBaseUrl() + '/api/article/' + encodeURIComponent(articleId), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success' && res.data) {
                    const art = res.data;
                    document.getElementById('dup_source_id').value = art.id;
                    document.getElementById('dup_new_title').value = (art.title || '') + ' (Copy)';
                    document.getElementById('dup_source_summary').innerHTML = `
                        <strong>Cloning:</strong> ${escapeHtml(art.title)}<br>
                        <span class="text-muted small">Select the target hardware product and category to create a replica guide.</span>
                    `;

                    const targetPid = document.getElementById('dup_target_pid');
                    if (targetPid) {
                        targetPid.value = art.pid || '';
                        window.loadCategoriesForProduct(art.pid, 'dup_target_category', art.wiki_category, function() {
                            window.loadSubcategoriesForCategory(art.pid, art.wiki_category, 'dup_target_subcategory', art.wiki_subcategory);
                        });
                    }

                    const modalEl = document.getElementById('modalDuplicateArticle');
                    if (modalEl) {
                        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                        modal.show();
                    }
                }
            })
            .catch(() => alert('Network error loading article for cloning.'));
    };

    window.handleDuplicateFormSubmit = function(e) {
        e.preventDefault();
        const form = document.getElementById('formDuplicateArticle');
        const formData = new FormData(form);
        const btn = document.getElementById('btnSubmitDuplicate');

        if (btn) { btn.disabled = true; btn.textContent = 'Cloning...'; }

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (btn) { btn.disabled = false; btn.textContent = 'Clone Article'; }
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success') {
                showToast(res.message || 'Article cloned successfully.');
                const modalEl = document.getElementById('modalDuplicateArticle');
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
                setTimeout(() => window.location.reload(), 600);
            } else {
                alert('Clone failed: ' + (res.message || 'Validation error'));
            }
        })
        .catch(() => {
            if (btn) { btn.disabled = false; btn.textContent = 'Clone Article'; }
            alert('Network error while cloning article.');
        });

        return false;
    };

    // =========================================================
    // Safe Article Deletion
    // =========================================================
    window.handleArticleDelete = function(articleId, articleTitle) {
        if (!confirm(`Are you sure you want to delete article "${articleTitle}"?\n\nThis will remove it from the documentation catalog.`)) {
            return;
        }

        const formData = new FormData();
        formData.append('id', articleId);
        formData.append('csrf_test_name', getCsrfToken());

        fetch(getAdminBaseUrl() + '/delete-content', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success') {
                showToast(res.message || 'Article deleted successfully.');
                const row = document.getElementById('article_row_' + articleId);
                if (row) {
                    row.style.transition = 'opacity 0.3s ease';
                    row.style.opacity = '0';
                    setTimeout(() => {
                        row.remove();
                        applyArticleFilters();
                    }, 300);
                }
            } else {
                alert('Delete failed: ' + (res.message || 'Unknown error'));
            }
        })
        .catch(() => alert('Network error while deleting article.'));
    };

    // =========================================================
    // Group Articles Modal Viewer (Compatibility with GroupedTest)
    // =========================================================
    window.openGroupArticlesModal = function(productId, categoryId) {
        window.currentGroupPid = productId;
        window.currentGroupCid = categoryId;
        const modalEl = document.getElementById('modalGroupArticles');
        if (!modalEl) return;

        const body = document.getElementById('group_modal_table_body');
        const subtitle = document.getElementById('group_modal_subtitle');
        if (body) body.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">Loading sections...</td></tr>';
        if (subtitle) subtitle.textContent = `Product ID #${productId} &bull; Category ID #${categoryId}`;

        const addBtn = document.getElementById('group_modal_add_btn');
        if (addBtn) {
            addBtn.onclick = function() {
                const groupModal = bootstrap.Modal.getInstance(modalEl);
                if (groupModal) groupModal.hide();
                window.openNewArticleModal(productId, categoryId);
            };
        }

        fetch(getAdminBaseUrl() + `/api/articles?product_id=${productId}&category_id=${categoryId}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(res => res.json())
            .then(res => {
                if (res.status === 'success' && Array.isArray(res.data)) {
                    window.currentGroupArticles = res.data;
                    window.renderGroupModalArticles(res.data);
                } else {
                    if (body) body.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No sections found in this group.</td></tr>';
                }
            })
            .catch(() => {
                if (body) body.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">Error loading sections.</td></tr>';
            });

        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    };

    window.renderGroupModalArticles = function(articles) {
        const body = document.getElementById('group_modal_table_body');
        if (!body) return;

        if (!articles || articles.length === 0) {
            body.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No sections found.</td></tr>';
            return;
        }

        let html = '';
        articles.forEach(art => {
            const isPub = (parseInt(art.status, 10) === 1);
            html += `
                <tr id="group_art_row_${art.id}">
                    <td>
                        <span class="fw-bold text-dark">${escapeHtml(art.title)}</span>
                        <div class="smaller text-muted font-monospace">${escapeHtml(art.slug || '—')}</div>
                    </td>
                    <td><span class="badge bg-light text-secondary border">${escapeHtml(art.subcategory_name || 'General')}</span></td>
                    <td class="text-center font-monospace">${escapeHtml(art.sort_order || 0)}</td>
                    <td class="text-center">
                        <span class="badge ${isPub ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary'}">
                            ${isPub ? 'Published' : 'Draft'}
                        </span>
                    </td>
                    <td class="text-center small text-muted font-monospace">${escapeHtml(art.created_on || '—')}</td>
                    <td class="text-end">
                        <div class="d-inline-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2" onclick="editArticleFromGroup(${art.id})">Edit</button>
                            <button type="button" class="btn btn-sm btn-outline-info py-0 px-2" onclick="previewArticle(${art.id})">Preview</button>
                        </div>
                    </td>
                </tr>
            `;
        });
        body.innerHTML = html;
    };

    window.filterGroupModalArticles = function(query) {
        if (!window.currentGroupArticles) return;
        const q = (query || '').toLowerCase().trim();
        const filtered = window.currentGroupArticles.filter(a => {
            return !q || (a.title && a.title.toLowerCase().includes(q)) || (a.subcategory_name && a.subcategory_name.toLowerCase().includes(q));
        });
        window.renderGroupModalArticles(filtered);
    };

    window.editArticleFromGroup = function(articleId) {
        const groupModalEl = document.getElementById('modalGroupArticles');
        if (groupModalEl) {
            const modal = bootstrap.Modal.getInstance(groupModalEl);
            if (modal) {
                const onModalHidden = function() {
                    groupModalEl.removeEventListener('hidden.bs.modal', onModalHidden);
                    window.loadEditArticle(articleId);
                };
                groupModalEl.addEventListener('hidden.bs.modal', onModalHidden, { once: true });
                modal.hide();
                return;
            }
        }
        window.loadEditArticle(articleId);
    };

    window.loadEditGroupMultiSection = function(productId, categoryId) {
        if (!productId || !categoryId) return;

        const groupModalEl = document.getElementById('modalGroupArticles');
        if (groupModalEl) {
            const modal = bootstrap.Modal.getInstance(groupModalEl);
            if (modal) modal.hide();
        }

        // Open Add Article modal in multi-section mode
        window.openNewArticleModal(productId, categoryId, null, 'multi');

        // Fetch all existing articles for this product + category
        fetch(getAdminBaseUrl() + `/api/articles?product_id=${encodeURIComponent(productId)}&category_id=${encodeURIComponent(categoryId)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success' && Array.isArray(res.data) && res.data.length > 0) {
                const list = document.getElementById('multi_sections_list');
                const emptyBox = document.getElementById('multi_sections_empty');
                if (list) list.innerHTML = '';
                if (emptyBox) emptyBox.style.display = 'none';
                window.multiSectionCounter = 0;

                res.data.forEach(art => {
                    window.multiSectionCounter++;
                    const sId = window.multiSectionCounter;
                    const cardHtml = buildMultiSectionCardHtml(sId, art);
                    if (list) list.insertAdjacentHTML('beforeend', cardHtml);
                });

                window.updateMultiSectionBadges();
                window.refreshAllMultiSectionSubcategories();

                const titleEl = document.getElementById('conModalTitle');
                if (titleEl) {
                    titleEl.textContent = `Edit Multi-Section Guide (${res.data.length} Sections)`;
                }
            }
        })
        .catch(err => console.error('Error loading group sections for edit:', err));
    };

    // =========================================================
    // Inline Add Category & Subcategory
    // =========================================================
    window.openInlineAddCategory = function() {
        const modalEl = document.getElementById('modalInlineCategory');
        if (!modalEl) return;
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    };

    window.handleInlineCategorySubmit = function(e) {
        e.preventDefault();
        const form = document.getElementById('formInlineCategory');
        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success') {
                showToast('Category created successfully.');
                const modalEl = document.getElementById('modalInlineCategory');
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
                // Refresh categories dropdown
                const pid = document.getElementById('con_pid')?.value;
                if (pid) {
                    window.loadCategoriesForProduct(pid, 'con_category_select', res.id);
                }
            } else {
                alert('Failed to add category: ' + (res.message || 'Validation error'));
            }
        })
        .catch(() => alert('Network error adding category.'));

        return false;
    };

    window.activeInlineSubcategoryTarget = null;

    window.openInlineAddSubcategory = function(targetSelectId) {
        window.activeInlineSubcategoryTarget = targetSelectId || 'con_subcategory_select';
        const pid = document.getElementById('con_pid')?.value;
        const cid = document.getElementById('con_category_select')?.value;
        if (!pid || !cid) {
            alert('Please select both a Hardware Product and a Main Category first.');
            return;
        }

        document.getElementById('inline_sub_pid').value = pid;
        document.getElementById('inline_sub_cid').value = cid;

        const modalEl = document.getElementById('modalInlineSubcategory');
        if (!modalEl) return;
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    };

    window.handleInlineSubcategorySubmit = function(e) {
        e.preventDefault();
        const form = document.getElementById('formInlineSubcategory');
        const formData = new FormData(form);
        const pid = document.getElementById('inline_sub_pid').value;
        const cid = document.getElementById('inline_sub_cid').value;

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => res.json())
        .then(res => {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success') {
                showToast('Subcategory created successfully.');
                const modalEl = document.getElementById('modalInlineSubcategory');
                if (modalEl) {
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
                form.reset();
                window.loadSubcategoriesForCategory(pid, cid, 'con_subcategory_select', res.id, function() {
                    if (typeof window.refreshAllMultiSectionSubcategories === 'function') {
                        window.refreshAllMultiSectionSubcategories();
                    }
                    if (window.activeInlineSubcategoryTarget) {
                        const targetEl = document.getElementById(window.activeInlineSubcategoryTarget);
                        if (targetEl) targetEl.value = res.id;
                        window.activeInlineSubcategoryTarget = null;
                    }
                });
            } else {
                alert('Failed to add subcategory: ' + (res.message || 'Validation error'));
            }
        })
        .catch(() => alert('Network error adding subcategory.'));

        return false;
    };

    // Global compatibility wrappers
    window.cloneSingleArticleFromGroup = function(sourceId, pid, cid) {
        window.openDuplicateModal(sourceId);
    };

})();

