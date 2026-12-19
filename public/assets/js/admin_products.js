/**
 * Atlanta Systems - Enterprise SaaS Products Management Scripts
 * Handles real-time search & filters, AJAX CRUD, status toggling, and product documents modal.
 */

(function () {
    'use strict';

    // -------------------------------------------------------------
    // 1. HELPERS & CSRF TOKEN MANAGEMENT
    // -------------------------------------------------------------
    function getSiteBaseUrl() {
        var meta = document.querySelector('meta[name="site-base"]');
        return meta ? meta.getAttribute('content').replace(/\/+$/, '') : window.location.origin;
    }

    function getAdminBaseUrl() {
        var meta = document.querySelector('meta[name="admin-base"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content').replace(/\/+$/, '');
        }
        return getSiteBaseUrl() + '/admin/documentation';
    }

    function getCookie(name) {
        var match = document.cookie.match(new RegExp('(?:^|;\\s*)' + name + '=([^;]*)'));
        return match ? decodeURIComponent(match[1]) : null;
    }

    function getCsrfToken() {
        // 1. Primary ground truth for cookie-based CSRF
        var cookieToken = getCookie('csrf_cookie_name');
        if (cookieToken && cookieToken.length >= 32) {
            return cookieToken;
        }
        // 2. Meta tag
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content');
        }
        // 3. Fallback to hidden input
        var input = document.querySelector('input[name="csrf_test_name"]');
        return input ? input.value : '';
    }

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

    function showToast(message, type) {
        var container = document.getElementById('adminToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'adminToastContainer';
            container.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:1099;display:flex;flex-direction:column;gap:8px;max-width:380px;';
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

        requestAnimationFrame(function () {
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0)';
        });

        setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 300);
        }, 4000);
    }

    // -------------------------------------------------------------
    // 2. CLIENT-SIDE REAL-TIME FILTERING & SEARCH
    // -------------------------------------------------------------
    function initClientFilters() {
        var searchInput = document.getElementById('productSearchInput');
        var catSelect = document.getElementById('productCategoryFilter');
        var wikiSelect = document.getElementById('productWikiFilter');
        var statusSelect = document.getElementById('productStatusFilter');
        var resetBtn = document.getElementById('btnResetFilters');
        var counterEl = document.getElementById('tableProductCounter');
        var noRowEl = document.getElementById('no_products_row');

        if (!searchInput) return;

        function applyFilters() {
            var searchVal = (searchInput.value || '').trim().toLowerCase();
            var catVal = (catSelect.value || '').trim();
            var wikiVal = (wikiSelect.value || '').trim();
            var statusVal = (statusSelect.value || '').trim();

            var rows = document.querySelectorAll('#products_tbody tr[data-product-id]');
            var visibleCount = 0;

            rows.forEach(function (row) {
                var code = row.getAttribute('data-product-code') || '';
                var title = row.getAttribute('data-product-title') || '';
                var tech = row.getAttribute('data-product-tech') || '';
                var catId = row.getAttribute('data-category-id') || '';
                var wiki = row.getAttribute('data-wiki-status') || '';
                var status = row.getAttribute('data-status') || '';

                var matchesSearch = !searchVal || code.indexOf(searchVal) !== -1 || title.indexOf(searchVal) !== -1 || tech.indexOf(searchVal) !== -1;
                var matchesCat = !catVal || catId === catVal;
                var matchesWiki = !wikiVal || wiki === wikiVal;
                var matchesStatus = !statusVal || status === statusVal;

                if (matchesSearch && matchesCat && matchesWiki && matchesStatus) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            if (noRowEl) {
                noRowEl.style.display = visibleCount === 0 ? '' : 'none';
            }

            if (counterEl) {
                counterEl.textContent = 'Showing ' + visibleCount + ' Products';
            }
        }

        searchInput.addEventListener('input', applyFilters);
        catSelect.addEventListener('change', applyFilters);
        wikiSelect.addEventListener('change', applyFilters);
        statusSelect.addEventListener('change', applyFilters);

        if (resetBtn) {
            resetBtn.addEventListener('click', function (e) {
                // If query params are present in URL, allow regular click to reset URL
                if (window.location.search.indexOf('search=') !== -1 || window.location.search.indexOf('category_id=') !== -1 || window.location.search.indexOf('status=') !== -1) {
                    return; // Follow link
                }
                e.preventDefault();
                searchInput.value = '';
                catSelect.value = '';
                wikiSelect.value = '';
                statusSelect.value = '';
                applyFilters();
            });
        }
    }

    // -------------------------------------------------------------
    // 3. PRODUCT STATUS TOGGLE (ACTIVE / DISABLED)
    // -------------------------------------------------------------
    window.toggleProductStatus = function (productId, btn) {
        if (!productId) return;
        if (btn) btn.disabled = true;

        var activeToken = getCsrfToken();
        var formData = new FormData();
        formData.append('id', productId);
        formData.append('csrf_test_name', activeToken);

        fetch(getAdminBaseUrl() + '/product/toggle-status', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': activeToken
            },
            body: formData
        })
        .then(function (r) {
            return r.json().then(function (data) {
                return { ok: r.ok, status: r.status, data: data };
            }).catch(function () {
                return {
                    ok: r.ok,
                    status: r.status,
                    data: {
                        status: 'error',
                        message: r.status === 403 
                            ? 'Security token expired. Please refresh the page.' 
                            : (r.statusText || 'Status toggle failed.')
                    }
                };
            });
        })
        .then(function (res) {
            if (btn) btn.disabled = false;
            var data = res.data;
            if (data && data.csrf_token) updateCsrfTokens(data.csrf_token);

            if (res.ok && data && data.status === 'success') {
                var isAct = parseInt(data.product_status, 10) === 1;
                if (btn) {
                    btn.className = 'btn btn-sm ' + (isAct ? 'btn-success' : 'btn-secondary') + ' py-0 px-2 rounded-pill status-toggle-btn';
                    btn.textContent = isAct ? 'Active' : 'Disabled';
                }
                var row = document.getElementById('product_row_' + productId);
                if (row) {
                    row.setAttribute('data-status', isAct ? '1' : '0');
                }
                showToast(data.message || 'Product status updated.', 'success');
            } else {
                showToast((data && data.message) || 'Status toggle failed.', 'error');
            }
        })
        .catch(function () {
            if (btn) btn.disabled = false;
            showToast('Network error while toggling product status.', 'error');
        });
    };

    // -------------------------------------------------------------
    // 4. LOAD & POPULATE EDIT PRODUCT MODAL
    // -------------------------------------------------------------
    window.loadEditProduct = function (productId) {
        if (!productId) return;

        var url = getAdminBaseUrl() + '/api/product/' + encodeURIComponent(productId);
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.csrf_token) updateCsrfTokens(res.csrf_token);

                if (res.status === 'success' && res.product) {
                    var p = res.product;
                    var modalEl = document.getElementById('modalEditProduct');
                    if (!modalEl) return;

                    document.getElementById('edit_product_id').value = p.id;
                    document.getElementById('edit_pro_name').value = p.pro_name || '';
                    document.getElementById('edit_title').value = p.title || '';

                    // Category selection with fallback for legacy IDs
                    var catSelect = document.getElementById('edit_pro_cat');
                    if (catSelect) {
                        catSelect.value = p.pro_cat || '';
                        if (p.pro_cat && catSelect.value === '') {
                            var opt = document.createElement('option');
                            opt.value = p.pro_cat;
                            opt.textContent = (p.category_name || ('Category #' + p.pro_cat)) + ' (Legacy)';
                            catSelect.appendChild(opt);
                            catSelect.value = p.pro_cat;
                        }
                    }

                    document.getElementById('edit_pro_tech').value = p.pro_tech || '';

                    var typeSelect = document.getElementById('edit_type');
                    if (typeSelect) {
                        typeSelect.value = p.type || 'Hardware';
                        if (!typeSelect.value) {
                            typeSelect.value = 'Hardware';
                        }
                    }

                    document.getElementById('edit_position').value = p.position || '';
                    document.getElementById('edit_status').value = p.status !== undefined ? p.status : 1;
                    document.getElementById('edit_description').value = p.description || '';
                    document.getElementById('edit_meta_description').value = p.meta_description || '';

                    // Clear any previously selected file
                    var fileInput = document.getElementById('edit_product_image');
                    if (fileInput) fileInput.value = '';

                    // Image preview
                    var previewBox = document.getElementById('edit_image_preview_box');
                    var previewImg = document.getElementById('edit_image_preview');
                    var previewFilename = document.getElementById('edit_image_filename');
                    if (previewBox && previewImg) {
                        if (p.image && p.image !== 'default.png') {
                            previewImg.src = getSiteBaseUrl() + '/assets/images/products/' + encodeURIComponent(p.image);
                            if (previewFilename) previewFilename.textContent = p.image;
                            previewBox.style.display = 'flex';
                        } else {
                            previewBox.style.display = 'none';
                        }
                    }

                    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                    modal.show();
                } else {
                    showToast(res.message || 'Product could not be loaded.', 'error');
                }
            })
            .catch(function () {
                showToast('Network error while loading product details.', 'error');
            });
    };

    // -------------------------------------------------------------
    // 5. AJAX FORM HANDLERS (ADD & EDIT PRODUCT)
    // -------------------------------------------------------------
    function initProductFormSubmissions() {
        ['formAddProduct', 'formEditProduct'].forEach(function (formId) {
            var form = document.getElementById(formId);
            if (!form) return;

            form.addEventListener('submit', function (e) {
                e.preventDefault();

                var submitBtn = form.querySelector('button[type="submit"]');
                var origBtnHtml = submitBtn.innerHTML;
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...';

                var activeToken = getCsrfToken();
                var formData = new FormData(form);
                formData.set('csrf_test_name', activeToken);

                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': activeToken
                    },
                    body: formData
                })
                .then(function (r) {
                    return r.json().then(function (data) {
                        return { ok: r.ok, status: r.status, data: data };
                    }).catch(function () {
                        return {
                            ok: r.ok,
                            status: r.status,
                            data: {
                                status: 'error',
                                message: r.status === 403 
                                    ? 'Security token expired. Please refresh the page.' 
                                    : (r.statusText || 'Server error occurred while saving product.')
                            }
                        };
                    });
                })
                .then(function (res) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnHtml;

                    var data = res.data;
                    if (data && data.csrf_token) updateCsrfTokens(data.csrf_token);

                    if (res.ok && data && data.status === 'success') {
                        showToast(data.message || 'Product saved successfully!', 'success');

                        // Hide modal
                        var modalEl = form.closest('.modal');
                        if (modalEl) {
                            var modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                        }

                        // Refresh page smoothly after brief delay
                        setTimeout(function () {
                            window.location.reload();
                        }, 600);
                    } else {
                        var errMsg = (data && data.message) ? data.message : 'Validation error while saving product.';
                        if (data && data.errors && typeof data.errors === 'object') {
                            var fieldErrList = Object.values(data.errors).join('<br>');
                            if (fieldErrList) errMsg = fieldErrList;
                        }
                        showToast(errMsg, 'error');
                    }
                })
                .catch(function () {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnHtml;
                    showToast('Network error while saving product.', 'error');
                });
            });
        });
    }

    // -------------------------------------------------------------
    // 6. SAFE PRODUCT DELETION
    // -------------------------------------------------------------
    window.handleAdminItemDelete = function (event, form, type, id, name) {
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }

        var itemLabel = name ? ('"' + name + '" (#' + id + ')') : ('#' + id);
        if (!confirm('Are you sure you want to delete product ' + itemLabel + '?\n\nIf this product has associated Wiki content or documents, it will be deactivated (soft-deleted) safely to prevent content loss.')) {
            return false;
        }

        var row = document.getElementById(type + '_row_' + id);
        if (row) {
            row.style.transition = 'opacity 0.3s ease';
            row.style.opacity = '0.4';
        }

        var submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        var activeToken = getCsrfToken();
        var formData = new FormData(form);
        formData.set('csrf_test_name', activeToken);

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': activeToken
            },
            body: formData
        })
        .then(function (r) {
            return r.json().then(function (data) {
                return { ok: r.ok, status: r.status, data: data };
            }).catch(function () {
                return {
                    ok: r.ok,
                    status: r.status,
                    data: {
                        status: 'error',
                        message: r.status === 403 
                            ? 'Security token expired. Please refresh the page.' 
                            : (r.statusText || 'Failed to delete product.')
                    }
                };
            });
        })
        .then(function (res) {
            var data = res.data;
            if (data && data.csrf_token) updateCsrfTokens(data.csrf_token);

            if (res.ok && data && data.status === 'success') {
                showToast(data.message || 'Product processed successfully.', 'success');
                if (data.action === 'soft_delete' || data.product_status === 0) {
                    // Soft-deleted / deactivated
                    if (row) {
                        row.style.opacity = '1';
                        row.setAttribute('data-status', '0');
                        var statusBtn = row.querySelector('.status-toggle-btn');
                        if (statusBtn) {
                            statusBtn.className = 'btn btn-sm btn-secondary py-0 px-2 rounded-pill status-toggle-btn';
                            statusBtn.textContent = 'Disabled';
                        }
                    }
                    if (submitBtn) submitBtn.disabled = false;
                } else {
                    // Hard deleted: remove row
                    if (row) {
                        row.style.opacity = '0';
                        setTimeout(function () {
                            row.remove();
                            // Update counter
                            var counterEl = document.getElementById('tableProductCounter');
                            if (counterEl) {
                                var remaining = document.querySelectorAll('#products_tbody tr[data-product-id]').length;
                                counterEl.textContent = 'Showing ' + remaining + ' Products';
                            }
                            var remainingRows = document.querySelectorAll('#products_tbody tr[data-product-id]');
                            if (remainingRows.length === 0) {
                                var noRowEl = document.getElementById('no_products_row');
                                if (noRowEl) noRowEl.style.display = 'table-row';
                            }
                        }, 300);
                    }
                }
            } else {
                if (row) row.style.opacity = '1';
                if (submitBtn) submitBtn.disabled = false;
                var errMsg = (data && data.message) ? data.message : 'Failed to delete product.';
                showToast(errMsg, 'error');
            }
        })
        .catch(function () {
            if (row) row.style.opacity = '1';
            if (submitBtn) submitBtn.disabled = false;
            showToast('Network error while deleting product.', 'error');
        });

        return false;
    };

    // -------------------------------------------------------------
    // 7. PRODUCT DOCUMENTS MODAL & QUICK UPLOAD
    // -------------------------------------------------------------
    window.openProductDocumentsModal = function (productId, productCode) {
        if (!productId) return;

        var modalEl = document.getElementById('modalProductDocuments');
        if (!modalEl) return;

        document.getElementById('docModalProdCode').textContent = productCode || ('#' + productId);
        document.getElementById('docUploadProductId').value = productId;

        var tableBody = document.getElementById('docModalTableBody');
        tableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted"><span class="spinner-border spinner-border-sm me-1"></span> Loading documents...</td></tr>';

        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        loadProductDocuments(productId);
    };

    function loadProductDocuments(productId) {
        var tableBody = document.getElementById('docModalTableBody');
        var countBadge = document.getElementById('docModalCountBadge');

        fetch(getAdminBaseUrl() + '/api/product/' + encodeURIComponent(productId) + '/documents', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                var docs = res.documents || [];
                if (countBadge) {
                    countBadge.textContent = docs.length + ' File(s)';
                }

                if (docs.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted">No documents attached to this product yet. Use the upload form below to add one.</td></tr>';
                    return;
                }

                var html = '';
                docs.forEach(function (d) {
                    var isAct = parseInt(d.status, 10) === 1;
                    html += '<tr id="doc_row_' + d.id + '">';
                    html += '<td class="fw-semibold text-dark">' + escapeHtml(d.title) + '</td>';
                    html += '<td><span class="badge bg-light text-dark border">' + escapeHtml(d.doc_type_label || d.doc_type) + '</span></td>';
                    html += '<td class="font-monospace text-muted small">' + escapeHtml(d.version || '1.0') + '</td>';
                    html += '<td class="text-muted small">' + escapeHtml(d.file_size_formatted || '—') + '</td>';
                    html += '<td><span class="badge ' + (isAct ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary') + '">' + (isAct ? 'Active' : 'Disabled') + '</span></td>';
                    html += '<td class="text-end text-nowrap">';
                    html += '<a href="' + d.download_url + '" target="_blank" class="btn btn-sm btn-outline-secondary py-0 px-2 rounded me-1" title="Download Document">Download</a>';
                    html += '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded" onclick="deleteDocumentFromModal(' + d.id + ', ' + productId + ')" title="Delete Document">Delete</button>';
                    html += '</td>';
                    html += '</tr>';
                });
                tableBody.innerHTML = html;
            } else {
                tableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">' + (res.message || 'Error loading documents.') + '</td></tr>';
            }
        })
        .catch(function () {
            tableBody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-danger">Network error loading documents.</td></tr>';
        });
    }

    window.deleteDocumentFromModal = function (docId, productId) {
        if (!confirm('Are you sure you want to delete this document? The physical file will be removed safely.')) {
            return;
        }

        var activeToken = getCsrfToken();
        var formData = new FormData();
        formData.append('id', docId);
        formData.append('csrf_test_name', activeToken);

        fetch(getAdminBaseUrl() + '/document/delete', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': activeToken
            },
            body: formData
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);
            if (res.status === 'success') {
                showToast('Document deleted successfully.', 'success');
                loadProductDocuments(productId);
            } else {
                showToast(res.message || 'Failed to delete document.', 'error');
            }
        })
        .catch(function () {
            showToast('Network error while deleting document.', 'error');
        });
    };

    function initQuickDocumentUpload() {
        var form = document.getElementById('formQuickUploadDoc');
        if (!form) return;

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            var btn = document.getElementById('btnSubmitQuickDoc');
            var origBtnHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Uploading...';

            var activeToken = getCsrfToken();
            var formData = new FormData(form);
            formData.set('csrf_test_name', activeToken);

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': activeToken
                },
                body: formData
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                btn.disabled = false;
                btn.innerHTML = origBtnHtml;
                if (res.csrf_token) updateCsrfTokens(res.csrf_token);

                if (res.status === 'success') {
                    showToast('Document uploaded and attached successfully!', 'success');
                    form.reset();
                    var productId = document.getElementById('docUploadProductId').value;
                    if (productId) {
                        loadProductDocuments(productId);
                    }
                } else {
                    showToast(res.message || 'Upload failed.', 'error');
                }
            })
            .catch(function () {
                btn.disabled = false;
                btn.innerHTML = origBtnHtml;
                showToast('Network error while uploading document.', 'error');
            });
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // -------------------------------------------------------------
    // INITIALIZATION ON DOM READY
    // -------------------------------------------------------------
    document.addEventListener('DOMContentLoaded', function () {
        initClientFilters();
        initProductFormSubmissions();
        initQuickDocumentUpload();
    });
})();

