/**
 * Atlanta Systems Wiki Admin - Documents Management
 * Centralized repository for product manuals, datasheets, protocols and downloads.
 */

(function () {
    'use strict';

    // -------------------------------------------------------------
    // 1. CSRF & API HELPERS
    // -------------------------------------------------------------
    function getAdminBaseUrl() {
        var baseMeta = document.querySelector('meta[name="site-base"]');
        var base = baseMeta ? baseMeta.getAttribute('content') : '';
        if (base) {
            return base.replace(/\/+$/, '') + '/admin/documentation';
        }
        return window.location.origin + '/admin/documentation';
    }

    function getCsrfToken() {
        var match = document.cookie.match(/(?:^|;\s*)csrf_cookie_name=([^;]*)/);
        if (match && match[1]) {
            return decodeURIComponent(match[1]);
        }
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content');
        }
        var hidden = document.querySelector('input[name="csrf_test_name"]');
        if (hidden && hidden.value) {
            return hidden.value;
        }
        return '';
    }

    function updateCsrfTokens(newToken) {
        if (!newToken) return;
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            meta.setAttribute('content', newToken);
        }
        var inputs = document.querySelectorAll('input[name="csrf_test_name"]');
        inputs.forEach(function (inp) {
            inp.value = newToken;
        });
    }

    function showToast(message, type) {
        type = type || 'success';
        var container = document.getElementById('adminToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'adminToastContainer';
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '9999';
            document.body.appendChild(container);
        }

        var bgClass = 'bg-primary text-white';
        if (type === 'success') bgClass = 'bg-success text-white';
        if (type === 'error' || type === 'danger') bgClass = 'bg-danger text-white';
        if (type === 'warning') bgClass = 'bg-warning text-dark';
        if (type === 'info') bgClass = 'bg-info text-dark';

        var toastEl = document.createElement('div');
        toastEl.className = 'toast align-items-center ' + bgClass + ' border-0 shadow-lg mb-2';
        toastEl.setAttribute('role', 'alert');
        toastEl.setAttribute('aria-live', 'assertive');
        toastEl.setAttribute('aria-atomic', 'true');
        toastEl.innerHTML =
            '<div class="d-flex">' +
            '<div class="toast-body small fw-semibold">' + escapeHtml(message) + '</div>' +
            '<button type="button" class="btn-close ' + (type === 'warning' || type === 'info' ? '' : 'btn-close-white') + ' me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>' +
            '</div>';

        container.appendChild(toastEl);
        var toast = new bootstrap.Toast(toastEl, { delay: 4000 });
        toast.show();
        toastEl.addEventListener('hidden.bs.toast', function () {
            toastEl.remove();
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // -------------------------------------------------------------
    // 2. DYNAMIC SUMMARY METRIC CARDS UPDATE
    // -------------------------------------------------------------
    function updateMetricCards(stats) {
        if (!stats) return;
        var totalEl = document.getElementById('statTotalDocs');
        var activeEl = document.getElementById('statActiveDocs');
        var inactiveEl = document.getElementById('statInactiveDocs');
        var prodsEl = document.getElementById('statProductsWithDocs');
        var badgeEl = document.getElementById('headerTotalBadge');

        if (totalEl && stats.total !== undefined) totalEl.textContent = Number(stats.total).toLocaleString();
        if (activeEl && stats.active !== undefined) activeEl.textContent = Number(stats.active).toLocaleString();
        if (inactiveEl && stats.inactive !== undefined) inactiveEl.textContent = Number(stats.inactive).toLocaleString();
        if (prodsEl && stats.products_with_docs !== undefined) prodsEl.textContent = Number(stats.products_with_docs).toLocaleString();
        if (badgeEl && stats.total !== undefined) badgeEl.textContent = Number(stats.total).toLocaleString() + ' Files';
    }

    // -------------------------------------------------------------
    // 3. CLIENT-SIDE FAST FILTERING & SEARCH
    // -------------------------------------------------------------
    function filterTableRows() {
        var searchInput = document.getElementById('docSearchInput');
        var prodSelect = document.getElementById('docProductFilter');
        var typeSelect = document.getElementById('docTypeFilter');
        var statusSelect = document.getElementById('docStatusFilter');

        var q = (searchInput ? searchInput.value : '').toLowerCase().trim();
        var prodId = prodSelect ? prodSelect.value : '';
        var docType = typeSelect ? typeSelect.value : '';
        var status = statusSelect ? statusSelect.value : '';

        var rows = document.querySelectorAll('#documentsTbody tr[data-id]');
        var visibleCount = 0;

        rows.forEach(function (row) {
            var rProdId = row.getAttribute('data-product-id') || '';
            var rDocType = row.getAttribute('data-doc-type') || '';
            var rStatus = row.getAttribute('data-status') || '';
            var rTitle = row.getAttribute('data-title') || '';
            var rFilename = row.getAttribute('data-filename') || '';
            var rProdName = row.getAttribute('data-product-name') || '';
            var rProdTitle = row.getAttribute('data-product-title') || '';

            var matchProd = !prodId || rProdId === prodId;
            var matchType = !docType || rDocType === docType;
            var matchStatus = !status || rStatus === status;
            var matchQuery = !q || (
                rTitle.indexOf(q) !== -1 ||
                rFilename.indexOf(q) !== -1 ||
                rProdName.indexOf(q) !== -1 ||
                rProdTitle.indexOf(q) !== -1
            );

            if (matchProd && matchType && matchStatus && matchQuery) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        var noRow = document.getElementById('no_documents_row');
        if (noRow) {
            noRow.style.display = visibleCount === 0 ? 'table-row' : 'none';
        }

        var countBadge = document.getElementById('tableFilteredCount');
        if (countBadge) {
            countBadge.textContent = visibleCount + ' listed';
        }
    }

    function initFilters() {
        var searchInput = document.getElementById('docSearchInput');
        var prodSelect = document.getElementById('docProductFilter');
        var typeSelect = document.getElementById('docTypeFilter');
        var statusSelect = document.getElementById('docStatusFilter');
        var resetBtn = document.getElementById('btnResetFilters');

        var searchTimeout = null;
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(filterTableRows, 120);
            });
        }

        if (prodSelect) prodSelect.addEventListener('change', filterTableRows);
        if (typeSelect) typeSelect.addEventListener('change', filterTableRows);
        if (statusSelect) statusSelect.addEventListener('change', filterTableRows);

        if (resetBtn) {
            resetBtn.addEventListener('click', function (e) {
                // If on client-filtered state, clear without full page refresh
                if (searchInput) searchInput.value = '';
                if (prodSelect) prodSelect.value = '';
                if (typeSelect) typeSelect.value = '';
                if (statusSelect) statusSelect.value = '';
                filterTableRows();
            });
        }
    }

    // -------------------------------------------------------------
    // 4. UPLOAD DOCUMENT MODAL (AJAX)
    // -------------------------------------------------------------
    function initAddDocumentForm() {
        var form = document.getElementById('formAddDocument');
        if (!form) return;

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            // Clear previous errors
            form.querySelectorAll('.is-invalid').forEach(function (el) {
                el.classList.remove('is-invalid');
            });

            var btn = document.getElementById('btnAddDocSubmit');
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
            .then(function (r) {
                return r.json().then(function (data) {
                    return { ok: r.ok, status: r.status, data: data };
                });
            })
            .then(function (res) {
                btn.disabled = false;
                btn.innerHTML = origBtnHtml;

                if (res.data.csrf_token) {
                    updateCsrfTokens(res.data.csrf_token);
                }

                if (res.ok && res.data.status === 'success') {
                    showToast(res.data.message || 'Document uploaded successfully.', 'success');
                    form.reset();
                    var modalEl = document.getElementById('modalAddDocument');
                    if (modalEl) {
                        var modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();
                    }

                    // Update summary metric cards
                    if (res.data.stats) {
                        updateMetricCards(res.data.stats);
                    }

                    // Insert or prepend newly created document row
                    if (res.data.document) {
                        renderDocumentRow(res.data.document, true);
                    } else {
                        // Fallback: reload page
                        window.location.reload();
                    }
                } else {
                    // Validation errors
                    var errMsg = res.data.message || 'Failed to upload document.';
                    if (res.data.errors) {
                        for (var field in res.data.errors) {
                            var input = form.querySelector('[name="' + field + '"]');
                            var errDiv = document.getElementById('add_err_' + field);
                            if (input) input.classList.add('is-invalid');
                            if (errDiv) errDiv.textContent = res.data.errors[field];
                        }
                    }
                    showToast(errMsg, 'error');
                }
            })
            .catch(function () {
                btn.disabled = false;
                btn.innerHTML = origBtnHtml;
                showToast('Network error while uploading document.', 'error');
            });
        });
    }

    // -------------------------------------------------------------
    // 5. EDIT DOCUMENT & REPLACE FILE MODAL (AJAX)
    // -------------------------------------------------------------
    window.loadEditDocument = function (docId) {
        if (!docId) return;

        var url = getAdminBaseUrl() + '/api/document/' + encodeURIComponent(docId);
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.csrf_token) updateCsrfTokens(res.csrf_token);

                if (res.status === 'success' && res.document) {
                    var d = res.document;
                    var modalEl = document.getElementById('modalEditDocument');
                    if (!modalEl) return;

                    // Clear previous validation errors
                    modalEl.querySelectorAll('.is-invalid').forEach(function (el) {
                        el.classList.remove('is-invalid');
                    });

                    // Set form values
                    document.getElementById('edit_doc_id').value = d.id;
                    document.getElementById('edit_doc_product_id').value = d.product_id;
                    document.getElementById('edit_doc_title').value = d.title || '';
                    document.getElementById('edit_doc_type').value = d.doc_type || 'user_manual';
                    document.getElementById('edit_doc_version').value = d.version || '1.0';
                    document.getElementById('edit_doc_status').value = parseInt(d.status, 10) === 1 ? '1' : '0';
                    document.getElementById('edit_doc_sort_order').value = d.sort_order || 1;
                    document.getElementById('edit_doc_file').value = '';

                    // Update current file banner
                    var filenameEl = document.getElementById('edit_current_filename');
                    var filesizeEl = document.getElementById('edit_current_filesize');
                    var productEl = document.getElementById('edit_current_product');
                    var previewBtn = document.getElementById('edit_current_preview_btn');

                    if (filenameEl) filenameEl.textContent = d.file_name || d.original_name || 'Document File';
                    if (filesizeEl) filesizeEl.textContent = d.file_size_formatted || (d.file_size ? (d.file_size / 1048576).toFixed(2) + ' MB' : '0 MB');
                    if (productEl) productEl.textContent = (d.product_name || '') + (d.product_title ? ' (' + d.product_title + ')' : '');
                    if (previewBtn) {
                        previewBtn.href = d.view_url || (window.location.origin + '/documentation/view/' + d.id);
                    }

                    var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                    modal.show();
                } else {
                    showToast('Error loading document: ' + (res.message || 'Not found'), 'error');
                }
            })
            .catch(function () {
                showToast('Network error while loading document details.', 'error');
            });
    };

    function initEditDocumentForm() {
        var form = document.getElementById('formEditDocument');
        if (!form) return;

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            // Clear previous errors
            form.querySelectorAll('.is-invalid').forEach(function (el) {
                el.classList.remove('is-invalid');
            });

            var btn = document.getElementById('btnEditDocSubmit');
            var origBtnHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Saving...';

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
                });
            })
            .then(function (res) {
                btn.disabled = false;
                btn.innerHTML = origBtnHtml;

                if (res.data.csrf_token) {
                    updateCsrfTokens(res.data.csrf_token);
                }

                if (res.ok && res.data.status === 'success') {
                    showToast(res.data.message || 'Document updated successfully.', 'success');
                    var modalEl = document.getElementById('modalEditDocument');
                    if (modalEl) {
                        var modal = bootstrap.Modal.getInstance(modalEl);
                        if (modal) modal.hide();
                    }

                    // Update summary metric cards
                    if (res.data.stats) {
                        updateMetricCards(res.data.stats);
                    }

                    // Update existing row
                    if (res.data.document) {
                        renderDocumentRow(res.data.document, false);
                    }
                } else {
                    var errMsg = res.data.message || 'Failed to save document changes.';
                    if (res.data.errors) {
                        for (var field in res.data.errors) {
                            var input = form.querySelector('[name="' + field + '"]');
                            var errDiv = document.getElementById('edit_err_' + field);
                            if (input) input.classList.add('is-invalid');
                            if (errDiv) errDiv.textContent = res.data.errors[field];
                        }
                    }
                    showToast(errMsg, 'error');
                }
            })
            .catch(function () {
                btn.disabled = false;
                btn.innerHTML = origBtnHtml;
                showToast('Network error while saving document changes.', 'error');
            });
        });
    }

    // -------------------------------------------------------------
    // 6. TOGGLE STATUS (AJAX)
    // -------------------------------------------------------------
    window.toggleDocumentStatus = function (docId, btn) {
        if (!docId) return;
        if (btn) btn.disabled = true;

        var activeToken = getCsrfToken();
        var formData = new FormData();
        formData.append('id', docId);
        formData.append('csrf_test_name', activeToken);

        fetch(getAdminBaseUrl() + '/toggle-document-status', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': activeToken
            },
            body: formData
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (btn) btn.disabled = false;
            if (res.csrf_token) updateCsrfTokens(res.csrf_token);

            if (res.status === 'success') {
                var isAct = parseInt(res.doc_status, 10) === 1;
                if (btn) {
                    btn.className = 'btn btn-sm py-0 px-2 rounded-pill status-toggle-btn ' + (isAct ? 'btn-success' : 'btn-secondary');
                    btn.textContent = isAct ? 'Active' : 'Disabled';
                    btn.title = 'Click to ' + (isAct ? 'deactivate' : 'activate') + ' document';
                }

                // Update row data attribute
                var row = document.getElementById('doc_row_' + docId);
                if (row) {
                    row.setAttribute('data-status', isAct ? '1' : '0');
                }

                // Update summary metric cards
                if (res.stats) {
                    updateMetricCards(res.stats);
                }

                showToast(res.message || 'Status updated successfully.', 'success');
            } else {
                showToast(res.message || 'Failed to update document status.', 'error');
            }
        })
        .catch(function () {
            if (btn) btn.disabled = false;
            showToast('Network error while updating document status.', 'error');
        });
    };

    // -------------------------------------------------------------
    // 7. SAFE DELETE CONFIRMATION (AJAX)
    // -------------------------------------------------------------
    var pendingDeleteDocId = null;

    window.confirmDeleteDocument = function (docId, title) {
        if (!docId) return;
        pendingDeleteDocId = docId;

        var titleEl = document.getElementById('delete_doc_title');
        if (titleEl) {
            titleEl.textContent = title || ('Document #' + docId);
        }

        var modalEl = document.getElementById('modalDeleteDocument');
        if (modalEl) {
            var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
            modal.show();
        }
    };

    function initDeleteConfirmation() {
        var btn = document.getElementById('btnConfirmDeleteDoc');
        if (!btn) return;

        btn.addEventListener('click', function () {
            if (!pendingDeleteDocId) return;

            var docId = pendingDeleteDocId;
            var origBtnHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span> Deleting...';

            var activeToken = getCsrfToken();
            var formData = new FormData();
            formData.append('id', docId);
            formData.append('csrf_test_name', activeToken);

            fetch(getAdminBaseUrl() + '/delete-document', {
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
                pendingDeleteDocId = null;

                if (res.csrf_token) updateCsrfTokens(res.csrf_token);

                var modalEl = document.getElementById('modalDeleteDocument');
                if (modalEl) {
                    var modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }

                if (res.status === 'success') {
                    showToast(res.message || 'Document deleted successfully.', 'success');

                    // Animate row removal
                    var row = document.getElementById('doc_row_' + docId);
                    if (row) {
                        row.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                        row.style.opacity = '0';
                        row.style.transform = 'translateX(20px)';
                        setTimeout(function () {
                            row.remove();
                            filterTableRows();
                        }, 300);
                    }

                    // Update summary metric cards
                    if (res.stats) {
                        updateMetricCards(res.stats);
                    }
                } else {
                    showToast(res.message || 'Failed to delete document.', 'error');
                }
            })
            .catch(function () {
                btn.disabled = false;
                btn.innerHTML = origBtnHtml;
                showToast('Network error while deleting document.', 'error');
            });
        });
    }

    // -------------------------------------------------------------
    // 8. RENDER OR UPDATE TABLE ROW DYNAMICALLY
    // -------------------------------------------------------------
    function renderDocumentRow(doc, isNew) {
        if (!doc || !doc.id) return;
        var tbody = document.getElementById('documentsTbody');
        if (!tbody) return;

        var isAct = parseInt(doc.status, 10) === 1;
        var ext = (doc.file_ext || '').toLowerCase();
        var extClass = 'bg-secondary-subtle text-secondary border-secondary-subtle';
        if (ext === 'pdf') extClass = 'bg-danger-subtle text-danger border-danger-subtle';
        else if (ext === 'zip' || ext === 'tar' || ext === 'gz') extClass = 'bg-warning-subtle text-warning-emphasis border-warning-subtle';
        else if (ext === 'bin' || ext === 'hex') extClass = 'bg-info-subtle text-info-emphasis border-info-subtle';
        else if (ext === 'doc' || ext === 'docx') extClass = 'bg-primary-subtle text-primary border-primary-subtle';

        var viewUrl = doc.view_url || (window.location.origin + '/documentation/view/' + doc.id);
        var downloadUrl = doc.download_url || (window.location.origin + '/documentation/download/' + doc.id);

        var rowId = 'doc_row_' + doc.id;
        var existingRow = document.getElementById(rowId);

        var tr = existingRow || document.createElement('tr');
        tr.id = rowId;
        tr.setAttribute('data-id', doc.id);
        tr.setAttribute('data-product-id', doc.product_id);
        tr.setAttribute('data-doc-type', doc.doc_type || 'other');
        tr.setAttribute('data-status', isAct ? '1' : '0');
        tr.setAttribute('data-title', (doc.title || '').toLowerCase());
        tr.setAttribute('data-filename', (doc.file_name || '').toLowerCase());
        tr.setAttribute('data-product-name', (doc.product_name || '').toLowerCase());
        tr.setAttribute('data-product-title', (doc.product_title || '').toLowerCase());

        var html = '';
        // Title & Version
        html += '<td><div class="d-flex align-items-start gap-2">';
        html += '<div class="mt-1 flex-shrink-0"><svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24" class="text-primary"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg></div>';
        html += '<div class="min-w-0">';
        html += '<div class="fw-bold text-dark text-truncate doc-title-text" title="' + escapeHtml(doc.title) + '">' + escapeHtml(doc.title) + '</div>';
        html += '<div class="d-flex align-items-center gap-1 mt-1"><span class="badge bg-light text-muted border font-monospace doc-version-badge" style="font-size: 0.65rem;">v' + escapeHtml(doc.version || '1.0') + '</span>';
        html += '<span class="text-muted smaller">#' + doc.id + '</span></div>';
        html += '</div></div></td>';

        // File Name
        html += '<td><div class="d-flex align-items-center gap-1">';
        html += '<span class="badge border doc-file-badge ' + extClass + '">' + escapeHtml(ext || 'FILE') + '</span>';
        html += '<span class="font-monospace text-muted small text-truncate doc-filename-text" style="max-width: 150px;" title="' + escapeHtml(doc.file_name) + '">' + escapeHtml(doc.file_name) + '</span>';
        html += '</div>';
        if (doc.original_name && doc.original_name !== doc.file_name) {
            html += '<div class="text-muted smaller text-truncate mt-1" style="max-width: 160px;">Orig: ' + escapeHtml(doc.original_name) + '</div>';
        }
        html += '</td>';

        // Associated Product
        html += '<td><div class="min-w-0">';
        html += '<span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold">' + escapeHtml(doc.product_name || ('Product #' + doc.product_id)) + '</span>';
        if (doc.product_title) {
            html += '<div class="text-muted smaller text-truncate mt-1">' + escapeHtml(doc.product_title) + '</div>';
        }
        html += '</div></td>';

        // Type
        html += '<td><span class="badge bg-light text-dark border doc-type-badge">' + escapeHtml(doc.doc_type_label || doc.doc_type) + '</span></td>';

        // Size
        html += '<td><span class="text-muted small font-monospace doc-size-text">' + escapeHtml(doc.file_size_formatted || '—') + '</span></td>';

        // Date
        var createdDate = 'Just now';
        if (doc.created_at) {
            var dObj = new Date(doc.created_at);
            if (!isNaN(dObj.getTime())) {
                createdDate = dObj.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            }
        }
        html += '<td><span class="text-muted small text-nowrap">' + escapeHtml(createdDate) + '</span></td>';

        // Status
        html += '<td class="text-center">';
        html += '<button type="button" class="btn btn-sm py-0 px-2 rounded-pill status-toggle-btn ' + (isAct ? 'btn-success' : 'btn-secondary') + '" id="btn_status_' + doc.id + '" onclick="toggleDocumentStatus(' + doc.id + ', this)">';
        html += isAct ? 'Active' : 'Disabled';
        html += '</button></td>';

        // Actions
        html += '<td class="text-end text-nowrap"><div class="btn-group btn-group-sm">';
        html += '<a href="' + viewUrl + '" target="_blank" class="btn btn-light border py-1 px-2" title="View Document in Reader"><svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg></a>';
        html += '<a href="' + downloadUrl + '" target="_blank" class="btn btn-light border py-1 px-2" title="Download File"><svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg></a>';
        html += '<button type="button" class="btn btn-light border py-1 px-2" onclick="loadEditDocument(' + doc.id + ')" title="Edit Details & Replace File"><svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg></button>';
        html += '<button type="button" class="btn btn-outline-danger py-1 px-2" onclick="confirmDeleteDocument(' + doc.id + ', ' + JSON.stringify(doc.title) + ')" title="Delete Document"><svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>';
        html += '</div></td>';

        tr.innerHTML = html;

        if (isNew && !existingRow) {
            var noRow = document.getElementById('no_documents_row');
            if (noRow) noRow.style.display = 'none';
            tbody.insertBefore(tr, tbody.firstChild);
            tr.style.backgroundColor = 'rgba(30, 96, 255, 0.08)';
            setTimeout(function () {
                tr.style.transition = 'background-color 1s ease';
                tr.style.backgroundColor = '';
            }, 1000);
        }

        filterTableRows();
    }

    // -------------------------------------------------------------
    // 9. INITIALIZATION
    // -------------------------------------------------------------
    document.addEventListener('DOMContentLoaded', function () {
        initFilters();
        initAddDocumentForm();
        initEditDocumentForm();
        initDeleteConfirmation();

        // Check URL parameters for ?action=upload
        var params = new URLSearchParams(window.location.search);
        if (params.get('action') === 'upload') {
            var addModal = document.getElementById('modalAddDocument');
            if (addModal) {
                var modal = bootstrap.Modal.getOrCreateInstance(addModal);
                modal.show();
            }
        }
    });

})();

