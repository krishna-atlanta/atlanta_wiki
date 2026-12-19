/**
 * Atlanta Systems Wiki - Admin Documentation Manager & Article Editor
 * Pure Vanilla JS (No jQuery, No React, No Vue)
 */

(function() {
    'use strict';

    var CSRF_HEADER = 'X-CSRF-TOKEN';
    var csrfTokenName = 'csrf_token';
    var csrfHash = '';

    // Initialize CSRF hash from DOM
    function initCsrf() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) {
            csrfHash = meta.getAttribute('content');
        } else {
            var input = document.querySelector('input[name="csrf_test_name"]');
            if (input) csrfHash = input.value;
        }
    }

    function updateCsrf(newHash) {
        if (!newHash) return;
        csrfHash = newHash;
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', newHash);
        document.querySelectorAll('input[name="csrf_test_name"]').forEach(function(inp) {
            inp.value = newHash;
        });
    }

    function getCsrfTokenName() {
        return 'csrf_test_name';
    }

    function getCsrfHash() {
        if (!csrfHash) initCsrf();
        return csrfHash;
    }

    window.getCsrfTokenName = getCsrfTokenName;
    window.getCsrfHash = getCsrfHash;

    function getBaseUrl() {
        var meta = document.querySelector('meta[name="admin-base"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content').replace(/\/$/, '');
        }
        var base = window.location.origin + window.location.pathname.replace(/\/admin\/documentation.*$/, '');
        return base.replace(/\/$/, '') + '/admin/documentation';
    }

    function getSiteBaseUrl() {
        var meta = document.querySelector('meta[name="site-base"]');
        if (meta && meta.getAttribute('content')) {
            return meta.getAttribute('content').replace(/\/$/, '');
        }
        return getBaseUrl().replace(/\/admin\/documentation.*$/, '');
    }

    // Dependent Dropdown Loader: Categories for Product
    window.loadCategoriesForProduct = function(productId, targetSelectId, selectedCatId, callback) {
        var select = document.getElementById(targetSelectId);
        if (!select) return;

        var isFilter = targetSelectId.indexOf('filter_') !== -1;
        var defaultLabel = isFilter ? '-- All Categories --' : '-- Select Product First --';

        select.innerHTML = '<option value="">Loading categories...</option>';
        if (!productId) {
            select.innerHTML = '<option value="">' + defaultLabel + '</option>';
            // Reset dependent subcategory selector as well
            if (targetSelectId === 'con_category_select') {
                var subEl = document.getElementById('con_subcategory_select');
                if (subEl) subEl.innerHTML = '<option value="">-- Select Category First --</option>';
            } else if (targetSelectId === 'dup_target_category') {
                var dupSubEl = document.getElementById('dup_target_subcategory');
                if (dupSubEl) dupSubEl.innerHTML = '<option value="">-- Select Category First --</option>';
            } else if (targetSelectId === 'filter_category_select') {
                var fSubEl = document.getElementById('filter_subcategory_select');
                if (fSubEl) fSubEl.innerHTML = '<option value="">-- All Subcategories --</option>';
            }
            if (typeof callback === 'function') callback();
            return;
        }

        var url = getBaseUrl() + '/api/categories?product_id=' + encodeURIComponent(productId);
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                select.innerHTML = '<option value="">' + (isFilter ? '-- All Categories --' : '-- Select Category --') + '</option>';
                if (res.data && res.data.length > 0) {
                    res.data.forEach(function(c) {
                        var opt = document.createElement('option');
                        opt.value = c.id;
                        opt.textContent = c.name;
                        if (selectedCatId && String(c.id) === String(selectedCatId)) {
                            opt.selected = true;
                        }
                        select.appendChild(opt);
                    });
                }
                if (typeof callback === 'function') callback();
            })
            .catch(function(err) {
                select.innerHTML = '<option value="">Error loading categories</option>';
            });
    };

    // Dependent Dropdown Loader: Subcategories for Product & Category
    window.loadSubcategoriesForCategory = function(productId, categoryId, targetSelectId, selectedSubId, callback) {
        var select = document.getElementById(targetSelectId);
        if (!select) return;

        var isFilter = targetSelectId.indexOf('filter_') !== -1;
        var defaultEmptyLabel = isFilter ? '-- All Subcategories --' : '-- Select Category First --';

        select.innerHTML = '<option value="">Loading subcategories...</option>';
        if (!productId || !categoryId) {
            select.innerHTML = '<option value="">' + defaultEmptyLabel + '</option>';
            if (typeof callback === 'function') callback();
            return;
        }

        var url = getBaseUrl() + '/api/subcategories?product_id=' + encodeURIComponent(productId) + '&category_id=' + encodeURIComponent(categoryId);
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                select.innerHTML = '<option value="">' + (isFilter ? '-- All Subcategories --' : '-- Select Subcategory --') + '</option>';
                if (res.data && res.data.length > 0) {
                    res.data.forEach(function(s) {
                        var opt = document.createElement('option');
                        opt.value = s.id;
                        opt.textContent = s.subcategory;
                        if (selectedSubId && String(s.id) === String(selectedSubId)) {
                            opt.selected = true;
                        }
                        select.appendChild(opt);
                    });
                }
                if (typeof callback === 'function') callback();
            })
            .catch(function(err) {
                select.innerHTML = '<option value="">Error loading subcategories</option>';
            });
    };

    // WYSIWYG Documentation Editor Controller
    var editorMode = 'visual'; // 'visual' or 'source'
    var visualArea = null;
    var sourceArea = null;

    function initEditor() {
        visualArea = document.getElementById('con_visual_editor');
        sourceArea = document.getElementById('con_discription');

        if (!visualArea || !sourceArea) return;

        // Sync visual changes to textarea and track dirty state
        visualArea.addEventListener('input', function() {
            sourceArea.value = visualArea.innerHTML;
            window.isFormDirty = true;
        });

        // Initialize content
        if (sourceArea.value) {
            visualArea.innerHTML = sourceArea.value;
        }

        var form = document.getElementById('formArticleContent') || document.querySelector('#modalAddContent form');
        if (form) {
            form.addEventListener('input', function() {
                window.isFormDirty = true;
            });
            form.addEventListener('submit', function(e) {
                var creationMode = document.querySelector('input[name="article_creation_mode"]:checked');
                var isSingle = !creationMode || creationMode.value === 'single';
                if (!isSingle) {
                    return; // Multi-section workflow handled by submitMultiSectionForm
                }

                e.preventDefault();
                window.isFormDirty = false;
                syncEditorContent();

                var submitBtn = form.querySelector('button[type="submit"]');
                var origBtnText = submitBtn ? submitBtn.innerHTML : 'Save Article';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>Saving...';
                }

                var formData = new FormData(form);
                fetch(form.action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnText;
                    }
                    if (res.csrf_token) updateCsrf(res.csrf_token);

                    if (res.status === 'success') {
                        var modalEl = document.getElementById('modalAddContent');
                        if (modalEl) {
                            var modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                        }

                        // Refresh main grouped table without reload
                        if (window.applyDynamicArticleFilter) {
                            window.applyDynamicArticleFilter();
                        }

                        // If opened from group modal, re-open and refresh it
                        if (window.activeGroupModalContext && window.activeGroupModalContext.productId && window.activeGroupModalContext.categoryId) {
                            window.openGroupArticlesModal(
                                window.activeGroupModalContext.productId,
                                window.activeGroupModalContext.categoryId
                            );
                        }
                    } else {
                        alert('Save Error: ' + (res.message || 'Could not save article.'));
                    }
                })
                .catch(function(err) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnText;
                    }
                    alert('Network error while saving article.');
                });
            });
        }

        window.addEventListener('beforeunload', function(e) {
            if (window.isFormDirty) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    }

    window.syncEditorContent = function() {
        if (!visualArea || !sourceArea) return;
        if (editorMode === 'visual') {
            sourceArea.value = visualArea.innerHTML;
        } else {
            visualArea.innerHTML = sourceArea.value;
        }
    };

    window.toggleEditorMode = function() {
        if (!visualArea || !sourceArea) return;
        syncEditorContent();
        var toggleBtn = document.getElementById('btnToggleEditorMode');

        if (editorMode === 'visual') {
            editorMode = 'source';
            visualArea.style.display = 'none';
            sourceArea.style.display = 'block';
            sourceArea.focus();
            if (toggleBtn) toggleBtn.innerHTML = '<span>Visual Mode</span>';
        } else {
            editorMode = 'visual';
            sourceArea.style.display = 'none';
            visualArea.style.display = 'block';
            visualArea.focus();
            if (toggleBtn) toggleBtn.innerHTML = '<span>HTML Source</span>';
        }
    };

    window.execEditorCmd = function(command, value) {
        if (!visualArea) return;
        if (editorMode === 'source') {
            toggleEditorMode();
        }
        visualArea.focus();
        document.execCommand(command, false, value || null);
        syncEditorContent();
    };

    window.insertEditorHeading = function(tag) {
        execEditorCmd('formatBlock', '<' + tag + '>');
    };

    window.insertEditorLink = function() {
        var url = prompt('Enter link URL (e.g. https://... or #):');
        if (url) {
            execEditorCmd('createLink', url);
        }
    };

    window.insertEditorTable = function() {
        var tableHtml = '<div class="table-responsive my-3">' +
            '<table class="table table-bordered table-striped">' +
            '<thead class="table-light"><tr><th>Parameter</th><th>Type</th><th>Description</th><th>Default</th></tr></thead>' +
            '<tbody>' +
            '<tr><td>server_ip</td><td>string</td><td>Primary backend server IP or domain</td><td>192.168.1.1</td></tr>' +
            '<tr><td>server_port</td><td>integer</td><td>Telemetry communication port</td><td>5000</td></tr>' +
            '<tr><td>interval</td><td>integer</td><td>Reporting frequency in seconds</td><td>30</td></tr>' +
            '</tbody>' +
            '</table>' +
            '</div><p><br></p>';
        execEditorCmd('insertHTML', tableHtml);
    };

    window.insertEditorCode = function() {
        var codeHtml = '<pre class="bg-dark text-white p-3 rounded-2 font-monospace my-3"><code>// Example payload or command\n' +
            'AT+CONFIG=1,IP:192.168.1.1,PORT:5000\n' +
            'RESPONSE: OK</code></pre><p><br></p>';
        execEditorCmd('insertHTML', codeHtml);
    };

    window.insertEditorCallout = function(type) {
        type = type || 'info';
        var borderClass = type === 'warning' ? 'border-warning' : (type === 'danger' ? 'border-danger' : 'border-primary');
        var bgClass = type === 'warning' ? 'bg-warning-subtle' : (type === 'danger' ? 'bg-danger-subtle' : 'bg-primary-subtle');
        var calloutHtml = '<div class="p-3 my-3 rounded-2 border-start border-4 ' + borderClass + ' ' + bgClass + '">' +
            '<strong>' + (type === 'warning' ? 'Warning:' : 'Important Note:') + '</strong> ' +
            'Ensure the harness power connector is securely attached before powering on the device.' +
            '</div><p><br></p>';
        execEditorCmd('insertHTML', calloutHtml);
    };

    // Filter Toolbar: Toggle More Filters
    window.toggleMoreFilters = function() {
        var c = document.getElementById('more_filters_container');
        var b = document.getElementById('btnToggleMoreFilters');
        if (!c) return;
        if (c.style.display === 'none' || c.style.display === '') {
            c.style.display = 'flex';
            if (b) b.classList.add('active', 'btn-secondary');
        } else {
            c.style.display = 'none';
            if (b) b.classList.remove('active', 'btn-secondary');
        }
    };

    // Track unsaved form changes
    window.isFormDirty = false;

    window.handleModalAddContentClose = function() {
        if (window.isFormDirty) {
            if (!confirm('You have unsaved changes in this article. Are you sure you want to discard them and close?')) {
                return false;
            }
        }
        window.isFormDirty = false;
        var modalEl = document.getElementById('modalAddContent');
        if (modalEl) {
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
        }
        if (window.activeGroupModalContext && window.activeGroupModalContext.productId && window.activeGroupModalContext.categoryId) {
            window.openGroupArticlesModal(
                window.activeGroupModalContext.productId,
                window.activeGroupModalContext.categoryId
            );
        }
        return true;
    };

    // Inline Category Creation Modal & Handlers
    window.openInlineAddCategory = function() {
        var modalEl = document.getElementById('modalInlineCategory');
        if (!modalEl) return;
        var alertEl = document.getElementById('inline_cat_alert');
        if (alertEl) alertEl.style.display = 'none';
        var nameInp = document.getElementById('inline_cat_name');
        if (nameInp) nameInp.value = '';
        var descInp = document.getElementById('inline_cat_desc');
        if (descInp) descInp.value = '';

        var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    };

    window.submitInlineCategory = function(form) {
        var name = document.getElementById('inline_cat_name').value.trim();
        var desc = document.getElementById('inline_cat_desc').value.trim();
        var pId = document.getElementById('con_pid').value;
        var alertEl = document.getElementById('inline_cat_alert');
        var submitBtn = document.getElementById('btnSubmitInlineCat');

        if (!name) {
            if (alertEl) {
                alertEl.textContent = 'Please enter a category name.';
                alertEl.style.display = 'block';
            }
            return false;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving...';
        }

        var formData = new FormData();
        formData.append('name', name);
        formData.append('description', desc);
        formData.append('product_id', pId || '');
        formData.append('status', 1);
        formData.append('csrf_test_name', csrfHash);

        fetch(getBaseUrl() + '/save-category', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Save & Select Category';
            }
            if (res.csrf_token) updateCsrf(res.csrf_token);

            if (res.status === 'success' && res.data) {
                var modalEl = document.getElementById('modalInlineCategory');
                if (modalEl) {
                    var modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }

                var catSelect = document.getElementById('con_category_select');
                if (catSelect) {
                    var existingOpt = null;
                    for (var i = 0; i < catSelect.options.length; i++) {
                        if (String(catSelect.options[i].value) === String(res.data.id)) {
                            existingOpt = catSelect.options[i];
                            break;
                        }
                    }
                    if (!existingOpt) {
                        existingOpt = document.createElement('option');
                        existingOpt.value = res.data.id;
                        existingOpt.textContent = res.data.name;
                        catSelect.appendChild(existingOpt);
                    }
                    existingOpt.selected = true;
                    window.onAdminCategoryChanged(res.data.id);
                }
            } else {
                if (alertEl) {
                    alertEl.textContent = res.message || 'Error saving category.';
                    alertEl.style.display = 'block';
                }
            }
        })
        .catch(function(err) {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Save & Select Category';
            }
            if (alertEl) {
                alertEl.textContent = 'Network error saving category.';
                alertEl.style.display = 'block';
            }
        });

        return false;
    };

    // Inline Subcategory Creation Modal & Handlers
    window.currentInlineSubcategoryTarget = 'con_subcategory_select';

    window.openInlineAddSubcategory = function(targetSelectId) {
        window.currentInlineSubcategoryTarget = targetSelectId || 'con_subcategory_select';

        var pSelect = document.getElementById('con_pid');
        var cSelect = document.getElementById('con_category_select');

        if (!pSelect || !pSelect.value) {
            alert('Please select a Hardware Product first before adding a subcategory.');
            if (pSelect) pSelect.focus();
            return;
        }
        if (!cSelect || !cSelect.value) {
            alert('Please select a Documentation Category first before adding a subcategory.');
            if (cSelect) cSelect.focus();
            return;
        }

        var pName = pSelect.selectedOptions[0] ? pSelect.selectedOptions[0].textContent : 'Product #' + pSelect.value;
        var cName = cSelect.selectedOptions[0] ? cSelect.selectedOptions[0].textContent : 'Category #' + cSelect.value;

        var prodEl = document.getElementById('inline_sub_prod_name');
        var catEl = document.getElementById('inline_sub_cat_name');
        if (prodEl) prodEl.textContent = pName;
        if (catEl) catEl.textContent = cName;

        var alertEl = document.getElementById('inline_sub_alert');
        if (alertEl) alertEl.style.display = 'none';

        var nameInp = document.getElementById('inline_sub_name');
        if (nameInp) nameInp.value = '';
        var descInp = document.getElementById('inline_sub_desc');
        if (descInp) descInp.value = '';

        var modalEl = document.getElementById('modalInlineSubcategory');
        if (modalEl) {
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    };

    window.submitInlineSubcategory = function(form) {
        var pId = document.getElementById('con_pid').value;
        var cId = document.getElementById('con_category_select').value;
        var name = document.getElementById('inline_sub_name').value.trim();
        var desc = document.getElementById('inline_sub_desc').value.trim();
        var alertEl = document.getElementById('inline_sub_alert');
        var submitBtn = document.getElementById('btnSubmitInlineSub');

        if (!name) {
            if (alertEl) {
                alertEl.textContent = 'Please enter a subcategory name.';
                alertEl.style.display = 'block';
            }
            return false;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving...';
        }

        var formData = new FormData();
        formData.append('pid', pId);
        formData.append('wiki_category', cId);
        formData.append('subcategory', name);
        formData.append('description', desc);
        formData.append('status', 1);
        formData.append('csrf_test_name', csrfHash);

        fetch(getBaseUrl() + '/save-subcategory', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Save & Select Subcategory';
            }
            if (res.csrf_token) updateCsrf(res.csrf_token);

            if (res.status === 'success' && res.data) {
                var modalEl = document.getElementById('modalInlineSubcategory');
                if (modalEl) {
                    var modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }

                var targetSelect = document.getElementById(window.currentInlineSubcategoryTarget);
                if (targetSelect) {
                    var opt = document.createElement('option');
                    opt.value = res.data.id;
                    opt.textContent = res.data.subcategory;
                    opt.selected = true;
                    targetSelect.appendChild(opt);
                }

                syncAllSubcategoryDropdowns(pId, cId, res.data.id);
            } else {
                if (alertEl) {
                    alertEl.textContent = res.message || 'Error saving subcategory.';
                    alertEl.style.display = 'block';
                }
            }
        })
        .catch(function(err) {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Save & Select Subcategory';
            }
            if (alertEl) {
                alertEl.textContent = 'Network error saving subcategory.';
                alertEl.style.display = 'block';
            }
        });

        return false;
    };

    window.onAdminProductChanged = function(productId) {
        window.isFormDirty = true;
        loadCategoriesForProduct(productId, 'con_category_select', '', function() {
            var subEl = document.getElementById('con_subcategory_select');
            if (subEl) subEl.innerHTML = '<option value="">-- Select Category First --</option>';
            syncAllSubcategoryDropdowns(productId, '');
        });
    };

    window.onAdminCategoryChanged = function(categoryId) {
        window.isFormDirty = true;
        var productId = document.getElementById('con_pid').value;
        loadSubcategoriesForCategory(productId, categoryId, 'con_subcategory_select', '', function() {
            syncAllSubcategoryDropdowns(productId, categoryId);
        });
    };

    function syncAllSubcategoryDropdowns(productId, categoryId, selectIdIfNew) {
        if (!productId || !categoryId) return;
        var url = getBaseUrl() + '/api/subcategories?product_id=' + encodeURIComponent(productId) + '&category_id=' + encodeURIComponent(categoryId);
        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (res.data) {
                    document.querySelectorAll('.multi-sec-subcat').forEach(function(select) {
                        var currVal = select.value;
                        select.innerHTML = '<option value="">-- Select Subcategory / Topic --</option>';
                        res.data.forEach(function(s) {
                            var opt = document.createElement('option');
                            opt.value = s.id;
                            opt.textContent = s.subcategory;
                            if (selectIdIfNew && String(s.id) === String(selectIdIfNew)) {
                                opt.selected = true;
                            } else if (String(s.id) === String(currVal)) {
                                opt.selected = true;
                            }
                            select.appendChild(opt);
                        });
                    });
                }
            });
    }

    // Rich Text Inline Image Inserter Modal & Logic
    window.activeEditorTarget = 'con_visual_editor';
    window.activeSavedRange = null;

    function saveEditorSelection() {
        var sel = window.getSelection();
        if (sel && sel.rangeCount > 0) {
            return sel.getRangeAt(0);
        }
        return null;
    }

    window.openInsertImageModal = function(targetEditorId) {
        window.activeEditorTarget = targetEditorId || 'con_visual_editor';
        window.activeSavedRange = saveEditorSelection();

        var modalEl = document.getElementById('modalInsertImage');
        if (modalEl) {
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    };

    window.loadArticleImagesGallery = function() {
        var grid = document.getElementById('gallery_grid');
        var loading = document.getElementById('gallery_loading');
        if (!grid) return;

        if (loading) loading.style.display = 'block';
        grid.innerHTML = '';

        fetch(getBaseUrl() + '/api/article-images', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (loading) loading.style.display = 'none';
            if (res.csrf_token) updateCsrf(res.csrf_token);

            if (res.status === 'success' && res.data && res.data.length > 0) {
                var html = '';
                res.data.forEach(function(img) {
                    html += '<div class="col-4 col-md-3">' +
                        '<div class="card p-1 text-center border gallery-card-item cursor-pointer" onclick="selectGalleryImage(\'' + escAttr(img.url) + '\', this)" style="cursor: pointer;">' +
                            '<img src="' + img.url + '" alt="' + escAttr(img.filename) + '" class="img-fluid rounded" style="height: 70px; object-fit: contain;">' +
                            '<div class="smaller text-truncate mt-1 px-1" title="' + escAttr(img.filename) + '">' + escHtml(img.filename) + '</div>' +
                        '</div>' +
                    '</div>';
                });
                grid.innerHTML = html;
            } else {
                grid.innerHTML = '<div class="col-12 text-center text-muted small py-3">No permitted images found in repository.</div>';
            }
        })
        .catch(function(err) {
            if (loading) loading.style.display = 'none';
            grid.innerHTML = '<div class="col-12 text-center text-danger small py-3">Error loading gallery images.</div>';
        });
    };

    window.selectGalleryImage = function(url, el) {
        document.querySelectorAll('.gallery-card-item').forEach(function(c) {
            c.classList.remove('border-primary', 'shadow-sm', 'bg-light');
        });
        if (el) {
            el.classList.add('border-primary', 'shadow-sm', 'bg-light');
        }
        var hiddenInp = document.getElementById('selected_gallery_url');
        if (hiddenInp) hiddenInp.value = url;
    };

    window.previewSelectedUploadImage = function(input) {
        var box = document.getElementById('upload_preview_box');
        var img = document.getElementById('upload_preview_img');
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                if (img) img.src = e.target.result;
                if (box) box.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        } else {
            if (box) box.style.display = 'none';
        }
    };

    window.confirmInsertImageToEditor = function() {
        var uploadPane = document.getElementById('pane-img-upload');
        var isUploadTab = uploadPane && uploadPane.classList.contains('active');

        var align = document.getElementById('modal_img_align') ? document.getElementById('modal_img_align').value : 'center';
        var width = document.getElementById('modal_img_width') ? document.getElementById('modal_img_width').value : '100%';
        var alt = document.getElementById('modal_img_alt') ? document.getElementById('modal_img_alt').value.trim() : 'Documentation diagram';
        var caption = document.getElementById('modal_img_caption') ? document.getElementById('modal_img_caption').value.trim() : '';

        var alignClass = align === 'left' ? 'text-start' : (align === 'right' ? 'text-end' : 'text-center');
        var marginStyle = align === 'left' ? 'margin-right: auto;' : (align === 'right' ? 'margin-left: auto;' : 'margin-left: auto; margin-right: auto;');

        var insertHtmlToActive = function(imgUrl) {
            var figHtml = '<figure class="wiki-figure ' + alignClass + ' my-3" style="max-width: ' + width + '; ' + marginStyle + '">' +
                '<img src="' + imgUrl + '" alt="' + escAttr(alt) + '" class="img-fluid rounded border shadow-xs" style="max-width: 100%;">' +
                (caption ? '<figcaption class="text-muted small mt-1">' + escHtml(caption) + '</figcaption>' : '') +
                '</figure><p><br></p>';

            var targetEl = document.getElementById(window.activeEditorTarget || 'con_visual_editor');
            if (targetEl) {
                targetEl.focus();
                if (window.activeSavedRange) {
                    var sel = window.getSelection();
                    sel.removeAllRanges();
                    sel.addRange(window.activeSavedRange);
                }
                document.execCommand('insertHTML', false, figHtml);
                syncEditorContent();
                if (window.activeEditorTarget && window.activeEditorTarget.indexOf('sec_visual_editor_') === 0) {
                    var secId = window.activeEditorTarget.replace('sec_visual_editor_', '');
                    var secTxt = document.getElementById('sec_discription_' + secId);
                    if (secTxt) secTxt.value = targetEl.innerHTML;
                }
            }

            window.isFormDirty = true;
            var modalEl = document.getElementById('modalInsertImage');
            if (modalEl) {
                var modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
            }
        };

        if (isUploadTab) {
            var fileInp = document.getElementById('modal_image_file');
            if (!fileInp || !fileInp.files || !fileInp.files[0]) {
                alert('Please select an image file to upload.');
                return;
            }

            var btn = document.getElementById('btnConfirmInsertImage');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Uploading...';
            }

            var formData = new FormData();
            formData.append('image', fileInp.files[0]);
            formData.append('csrf_test_name', csrfHash);

            fetch(getBaseUrl() + '/upload-article-image', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Insert Image';
                }
                if (res.csrf_token) updateCsrf(res.csrf_token);

                if (res.status === 'success' && res.url) {
                    insertHtmlToActive(res.url);
                    fileInp.value = '';
                    var box = document.getElementById('upload_preview_box');
                    if (box) box.style.display = 'none';
                } else {
                    alert('Image upload failed: ' + (res.message || 'Unknown error'));
                }
            })
            .catch(function(err) {
                if (btn) {
                    btn.disabled = false;
                    btn.textContent = 'Insert Image';
                }
                alert('Network error while uploading image.');
            });
        } else {
            var galleryUrl = document.getElementById('selected_gallery_url') ? document.getElementById('selected_gallery_url').value : '';
            if (!galleryUrl) {
                alert('Please select an image from the gallery.');
                return;
            }
            insertHtmlToActive(galleryUrl);
        }
    };

    // Legacy fallback for toolbar button
    window.triggerArticleImageUpload = function() {
        openInsertImageModal('con_visual_editor');
    };

    // Mode Switch: Single Article vs Multi-Section Guide
    window.switchArticleCreationMode = function(mode) {
        var singleCol = document.getElementById('con_single_subcategory_col');
        var singleFields = document.getElementById('con_single_article_fields');
        var singleFooter = document.getElementById('con_single_footer');
        var multiContainer = document.getElementById('con_multi_section_container');
        var multiFooter = document.getElementById('con_multi_footer');
        var radioSingle = document.getElementById('mode_single');
        var radioMulti = document.getElementById('mode_multi');

        if (mode === 'multi') {
            if (singleCol) singleCol.style.display = 'none';
            if (singleFields) singleFields.style.display = 'none';
            if (singleFooter) singleFooter.style.display = 'none';
            if (multiContainer) multiContainer.style.display = 'block';
            if (multiFooter) multiFooter.style.display = 'flex';
            if (radioMulti) radioMulti.checked = true;

            var existing = document.querySelectorAll('.multi-section-card');
            if (existing.length === 0) {
                addMultiSection();
            }
        } else {
            if (singleCol) singleCol.style.display = 'block';
            if (singleFields) singleFields.style.display = 'block';
            if (singleFooter) singleFooter.style.display = 'flex';
            if (multiContainer) multiContainer.style.display = 'none';
            if (multiFooter) multiFooter.style.display = 'none';
            if (radioSingle) radioSingle.checked = true;
        }
    };

    // Multi-Section Creation Logic
    window.multiSectionCounter = 0;

    function buildMultiSectionCardHtml(sId, initialData) {
        initialData = initialData || {};
        var subcatId = initialData.wiki_subcategory || '';
        var title = initialData.title || '';
        var slug = initialData.slug || '';
        var desc = initialData.short_description || '';
        var order = initialData.sort_order || sId;
        var content = initialData.discription || '<p>Enter section guide content...</p>';

        var baseSubcatSelect = document.getElementById('con_subcategory_select');
        var optionsHtml = '<option value="">-- Select Subcategory / Topic --</option>';
        if (baseSubcatSelect && baseSubcatSelect.options) {
            for (var i = 0; i < baseSubcatSelect.options.length; i++) {
                var opt = baseSubcatSelect.options[i];
                if (opt.value) {
                    var isSel = (String(opt.value) === String(subcatId)) ? 'selected' : '';
                    optionsHtml += '<option value="' + escAttr(opt.value) + '" ' + isSel + '>' + escHtml(opt.textContent) + '</option>';
                }
            }
        }

        return '<div class="card border rounded-3 p-3 bg-white shadow-xs multi-section-card" id="multi_section_card_' + sId + '" data-section-id="' + sId + '">' +
            '<div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3 bg-light p-2 rounded-2">' +
                '<div class="d-flex align-items-center gap-2">' +
                    '<span class="badge bg-primary px-2 py-1 multi-sec-badge font-monospace">Section ' + sId + '</span>' +
                    '<strong class="text-dark small multi-sec-title-preview">' + (title ? escHtml(title) : 'Untitled Section') + '</strong>' +
                '</div>' +
                '<div class="d-flex align-items-center gap-1">' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="moveSectionUp(this)" title="Move section up">&uarr; Up</button>' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="moveSectionDown(this)" title="Move section down">&darr; Down</button>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" onclick="removeSection(this)" title="Remove this section">&times; Remove</button>' +
                '</div>' +
            '</div>' +
            '<div class="row g-2 mb-2">' +
                '<div class="col-md-5">' +
                    '<div class="d-flex align-items-center justify-content-between mb-1">' +
                        '<label class="form-label smaller fw-semibold text-dark mb-0">Subcategory / Topic *:</label>' +
                        '<button type="button" class="btn btn-link btn-xs p-0 text-decoration-none fw-semibold" style="font-size: 0.75rem;" onclick="openInlineAddSubcategory(\'sec_subcat_select_' + sId + '\')">+ Add Subcategory</button>' +
                    '</div>' +
                    '<select id="sec_subcat_select_' + sId + '" class="form-select form-select-sm multi-sec-subcat" required>' +
                        optionsHtml +
                    '</select>' +
                '</div>' +
                '<div class="col-md-5">' +
                    '<label class="form-label smaller fw-semibold text-dark mb-1">Section Article Title *:</label>' +
                    '<input type="text" class="form-control form-control-sm multi-sec-title" value="' + escAttr(title) + '" required placeholder="e.g. Connecting Cables & Power Wiring" oninput="updateSectionTitlePreview(this)">' +
                '</div>' +
                '<div class="col-md-2">' +
                    '<label class="form-label smaller fw-semibold text-dark mb-1">Sort Order:</label>' +
                    '<input type="number" class="form-control form-control-sm multi-sec-order" value="' + escAttr(order) + '">' +
                '</div>' +
                '<div class="col-md-6">' +
                    '<label class="form-label smaller fw-semibold text-dark mb-1">URL Slug (Auto if blank):</label>' +
                    '<input type="text" class="form-control form-control-sm multi-sec-slug" value="' + escAttr(slug) + '" placeholder="e.g. connecting-cables">' +
                '</div>' +
                '<div class="col-md-6">' +
                    '<label class="form-label smaller fw-semibold text-dark mb-1">Short Summary / Description:</label>' +
                    '<input type="text" class="form-control form-control-sm multi-sec-desc" value="' + escAttr(desc) + '" placeholder="Summary for this section">' +
                '</div>' +
            '</div>' +
            '<div class="border rounded-2 overflow-hidden mt-2">' +
                '<div class="bg-light p-1 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-1">' +
                    '<div class="d-flex align-items-center gap-1 flex-wrap">' +
                        '<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="execSecCmd(\'sec_visual_editor_' + sId + '\', \'formatBlock\', \'<h2>\')">H2</button>' +
                        '<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="execSecCmd(\'sec_visual_editor_' + sId + '\', \'formatBlock\', \'<h3>\')">H3</button>' +
                        '<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="execSecCmd(\'sec_visual_editor_' + sId + '\', \'formatBlock\', \'<p>\')">P</button>' +
                        '<span class="border-end mx-1" style="height: 16px;"></span>' +
                        '<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="execSecCmd(\'sec_visual_editor_' + sId + '\', \'bold\')"><strong>B</strong></button>' +
                        '<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="execSecCmd(\'sec_visual_editor_' + sId + '\', \'italic\')"><em>I</em></button>' +
                        '<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="execSecCmd(\'sec_visual_editor_' + sId + '\', \'insertUnorderedList\')">&bull; List</button>' +
                        '<button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" onclick="execSecCmd(\'sec_visual_editor_' + sId + '\', \'insertOrderedList\')">1. List</button>' +
                        '<span class="border-end mx-1" style="height: 16px;"></span>' +
                        '<button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 d-inline-flex align-items-center gap-1" onclick="openInsertImageModal(\'sec_visual_editor_' + sId + '\')">' +
                            '<svg width="12" height="12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>' +
                            '<span>Insert Image</span>' +
                        '</button>' +
                    '</div>' +
                    '<div>' +
                        '<button type="button" class="btn btn-xs btn-outline-dark py-0 px-2" onclick="toggleSecEditorMode(\'sec_visual_editor_' + sId + '\', \'sec_discription_' + sId + '\', this)">HTML</button>' +
                    '</div>' +
                '</div>' +
                '<div id="sec_visual_editor_' + sId + '" class="wiki-article-body p-3 bg-white multi-sec-visual" contenteditable="true" style="min-height: 200px; max-height: 400px; overflow-y: auto; outline: none;" oninput="onSecVisualInput(\'sec_visual_editor_' + sId + '\', \'sec_discription_' + sId + '\')">' +
                    content +
                '</div>' +
                '<textarea id="sec_discription_' + sId + '" class="form-control font-monospace smaller border-0 p-3 multi-sec-raw" rows="8" style="display: none; border-radius: 0; outline: none;" placeholder="Raw HTML...">' +
                    escHtml(content) +
                '</textarea>' +
            '</div>' +
        '</div>';
    }

    window.execSecCmd = function(editorId, cmd, val) {
        var el = document.getElementById(editorId);
        if (!el) return;
        el.focus();
        document.execCommand(cmd, false, val || null);
        var rawId = editorId.replace('sec_visual_editor_', 'sec_discription_');
        var rawEl = document.getElementById(rawId);
        if (rawEl) rawEl.value = el.innerHTML;
        window.isFormDirty = true;
    };

    window.onSecVisualInput = function(visId, rawId) {
        var vis = document.getElementById(visId);
        var raw = document.getElementById(rawId);
        if (vis && raw) {
            raw.value = vis.innerHTML;
        }
        window.isFormDirty = true;
    };

    window.toggleSecEditorMode = function(visId, rawId, btn) {
        var vis = document.getElementById(visId);
        var raw = document.getElementById(rawId);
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
        var card = input.closest('.multi-section-card');
        if (!card) return;
        var preview = card.querySelector('.multi-sec-title-preview');
        if (preview) {
            preview.textContent = input.value.trim() ? input.value.trim() : 'Untitled Section';
        }
        window.isFormDirty = true;
    };

    window.syncAllMultiSectionEditors = function() {
        document.querySelectorAll('.multi-section-card').forEach(function(card) {
            var vis = card.querySelector('.multi-sec-visual');
            var txt = card.querySelector('.multi-sec-raw');
            if (vis && txt) {
                txt.value = vis.innerHTML;
            }
        });
    };

    window.restoreAllMultiSectionEditors = function() {
        document.querySelectorAll('.multi-section-card').forEach(function(card) {
            var vis = card.querySelector('.multi-sec-visual');
            var txt = card.querySelector('.multi-sec-raw');
            if (vis && txt && txt.value) {
                vis.innerHTML = txt.value;
            }
        });
    };

    window.updateMultiSectionBadges = function() {
        var cards = document.querySelectorAll('.multi-section-card');
        cards.forEach(function(card, idx) {
            var badge = card.querySelector('.multi-sec-badge');
            if (badge) badge.textContent = 'Section ' + (idx + 1);
            var orderInp = card.querySelector('.multi-sec-order');
            if (orderInp && !orderInp.dataset.userEdited) {
                orderInp.value = idx + 1;
            }
        });
    };

    window.addMultiSection = function(initialData) {
        window.multiSectionCounter = (window.multiSectionCounter || 0) + 1;
        var sId = window.multiSectionCounter;

        syncAllMultiSectionEditors();

        var list = document.getElementById('multi_sections_list');
        var emptyBox = document.getElementById('multi_sections_empty');
        if (!list) return;

        var tempDiv = document.createElement('div');
        tempDiv.innerHTML = buildMultiSectionCardHtml(sId, initialData);
        var newCard = tempDiv.firstElementChild;
        list.appendChild(newCard);

        restoreAllMultiSectionEditors();
        updateMultiSectionBadges();

        if (emptyBox) emptyBox.style.display = 'none';
        window.isFormDirty = true;
    };

    window.removeSection = function(btn) {
        var card = btn.closest('.multi-section-card');
        if (!card) return;

        var titleInp = card.querySelector('.multi-sec-title');
        var hasContent = titleInp && titleInp.value.trim().length > 0;
        if (hasContent) {
            if (!confirm('Are you sure you want to remove "' + titleInp.value.trim() + '"?')) {
                return;
            }
        }

        syncAllMultiSectionEditors();
        card.remove();
        restoreAllMultiSectionEditors();
        updateMultiSectionBadges();

        var remaining = document.querySelectorAll('.multi-section-card');
        var emptyBox = document.getElementById('multi_sections_empty');
        if (remaining.length === 0 && emptyBox) {
            emptyBox.style.display = 'block';
        }
        window.isFormDirty = true;
    };

    window.moveSectionUp = function(btn) {
        var card = btn.closest('.multi-section-card');
        if (!card) return;
        var prev = card.previousElementSibling;
        if (!prev || !prev.classList.contains('multi-section-card')) return;

        syncAllMultiSectionEditors();
        card.parentNode.insertBefore(card, prev);
        restoreAllMultiSectionEditors();
        updateMultiSectionBadges();
        window.isFormDirty = true;
    };

    window.moveSectionDown = function(btn) {
        var card = btn.closest('.multi-section-card');
        if (!card) return;
        var next = card.nextElementSibling;
        if (!next || !next.classList.contains('multi-section-card')) return;

        syncAllMultiSectionEditors();
        card.parentNode.insertBefore(next, card);
        restoreAllMultiSectionEditors();
        updateMultiSectionBadges();
        window.isFormDirty = true;
    };

    window.submitMultiSectionForm = function(status) {
        var pid = document.getElementById('con_pid').value;
        var catId = document.getElementById('con_category_select').value;

        if (!pid || !catId) {
            alert('Please select both a Hardware Product and Documentation Category first.');
            return;
        }

        var cards = document.querySelectorAll('.multi-section-card');
        if (cards.length === 0) {
            alert('Please add at least one subcategory section before saving.');
            return;
        }

        syncAllMultiSectionEditors();

        var sections = [];
        var validationError = null;

        cards.forEach(function(card, idx) {
            if (validationError) return;
            var secNum = idx + 1;
            var subcatSelect = card.querySelector('.multi-sec-subcat');
            var titleInput = card.querySelector('.multi-sec-title');
            var slugInput = card.querySelector('.multi-sec-slug');
            var descInput = card.querySelector('.multi-sec-desc');
            var orderInput = card.querySelector('.multi-sec-order');
            var rawTextarea = card.querySelector('.multi-sec-raw');

            var subcat = subcatSelect ? subcatSelect.value : '';
            var title = titleInput ? titleInput.value.trim() : '';
            var slug = slugInput ? slugInput.value.trim() : '';
            var desc = descInput ? descInput.value.trim() : '';
            var order = orderInput ? parseInt(orderInput.value, 10) : secNum;
            var content = rawTextarea ? rawTextarea.value.trim() : '';

            if (!subcat) {
                validationError = 'Section ' + secNum + ': Please select a Subcategory / Topic.';
                if (subcatSelect) subcatSelect.focus();
                return;
            }
            if (!title) {
                validationError = 'Section ' + secNum + ': Article Title is required.';
                if (titleInput) titleInput.focus();
                return;
            }
            if (!content || content === '<p><br></p>' || content === '<p></p>') {
                validationError = 'Section ' + secNum + ': Article documentation content is required.';
                return;
            }

            sections.push({
                wiki_subcategory: subcat,
                title: title,
                slug: slug,
                short_description: desc,
                discription: content,
                sort_order: isNaN(order) ? secNum : order,
                status: status
            });
        });

        if (validationError) {
            alert(validationError);
            return;
        }

        var btnDraft = document.getElementById('btnMultiSaveDraft');
        var btnPub = document.getElementById('btnMultiPublish');
        if (btnDraft) btnDraft.disabled = true;
        if (btnPub) {
            btnPub.disabled = true;
            btnPub.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving Sections...';
        }

        var formData = new FormData();
        formData.append('pid', pid);
        formData.append('wiki_category', catId);
        formData.append('status', status);
        formData.append('sections', JSON.stringify(sections));
        formData.append('csrf_test_name', csrfHash);

        fetch(getBaseUrl() + '/save-multi-content', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (btnDraft) btnDraft.disabled = false;
            if (btnPub) {
                btnPub.disabled = false;
                btnPub.innerHTML = 'Publish All Sections';
            }
            if (res.csrf_token) updateCsrf(res.csrf_token);

            if (res.status === 'success') {
                window.isFormDirty = false;
                alert('Success! ' + res.count + ' documentation articles created and saved successfully.');
                var modalEl = document.getElementById('modalAddContent');
                if (modalEl) {
                    var modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();
                }
                document.getElementById('multi_sections_list').innerHTML = '';
                document.getElementById('multi_sections_empty').style.display = 'block';
                applyDynamicArticleFilter();
            } else {
                alert('Save error: ' + (res.message || 'Failed to save sections.'));
            }
        })
        .catch(function(err) {
            if (btnDraft) btnDraft.disabled = false;
            if (btnPub) {
                btnPub.disabled = false;
                btnPub.innerHTML = 'Publish All Sections';
            }
            alert('Network or server error while saving documentation sections.');
        });
    };

    window.saveSingleArticleDraft = function() {
        var statusSelect = document.getElementById('con_status');
        if (statusSelect) statusSelect.value = 0;
        syncEditorContent();
        var form = document.getElementById('formArticleContent');
        if (form) {
            window.isFormDirty = false;
            if (form.requestSubmit) {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }
    };

    // Article Form Actions: Edit, Add, Quick Create
    window.editContent = function(art) {
        if (typeof art === 'string') {
            try { art = JSON.parse(art); } catch (e) {}
        }
        if (!art || typeof art !== 'object') return;

        window.isFormDirty = false;
        var conId = document.getElementById('con_id');
        if (!conId) return;

        var modeBar = document.getElementById('article_creation_mode_bar');
        if (modeBar) modeBar.style.display = 'none';
        switchArticleCreationMode('single');

        conId.value = art.id || '';
        document.getElementById('con_pid').value = art.pid || '';
        document.getElementById('con_title').value = art.title || '';
        document.getElementById('con_slug').value = art.slug || '';
        document.getElementById('con_short_desc').value = art.short_description || '';
        document.getElementById('con_sort_order').value = art.sort_order || 1;
        document.getElementById('con_status').value = art.status !== undefined ? art.status : 1;
        document.getElementById('conModalTitle').textContent = 'Edit Documentation Article: ' + (art.title || '');

        var rawContent = art.discription || '';
        sourceArea = document.getElementById('con_discription');
        visualArea = document.getElementById('con_visual_editor');
        if (sourceArea) sourceArea.value = rawContent;
        if (visualArea) visualArea.innerHTML = rawContent;

        loadCategoriesForProduct(art.pid, 'con_category_select', art.wiki_category, function() {
            loadSubcategoriesForCategory(art.pid, art.wiki_category, 'con_subcategory_select', art.wiki_subcategory);
        });

        var modalEl = document.getElementById('modalAddContent');
        if (modalEl) {
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    };

    window.openNewArticleModal = function(productId, categoryId, subcategoryId) {
        window.isFormDirty = false;
        document.getElementById('con_id').value = '';
        document.getElementById('con_title').value = '';
        document.getElementById('con_slug').value = '';
        document.getElementById('con_short_desc').value = '';
        document.getElementById('con_sort_order').value = 1;
        document.getElementById('con_status').value = 1;
        document.getElementById('conModalTitle').textContent = 'Create New Documentation Article';

        var modeBar = document.getElementById('article_creation_mode_bar');
        if (modeBar) modeBar.style.display = 'block';
        switchArticleCreationMode('single');

        var multiList = document.getElementById('multi_sections_list');
        if (multiList) multiList.innerHTML = '';
        var emptyBox = document.getElementById('multi_sections_empty');
        if (emptyBox) emptyBox.style.display = 'block';

        sourceArea = document.getElementById('con_discription');
        visualArea = document.getElementById('con_visual_editor');
        if (sourceArea) sourceArea.value = '<p>Enter article documentation content here...</p>';
        if (visualArea) visualArea.innerHTML = '<p>Enter article documentation content here...</p>';

        var pSelect = document.getElementById('con_pid');
        if (pSelect) {
            if (productId) {
                pSelect.value = productId;
                loadCategoriesForProduct(productId, 'con_category_select', categoryId, function() {
                    if (categoryId) {
                        loadSubcategoriesForCategory(productId, categoryId, 'con_subcategory_select', subcategoryId);
                    }
                });
            } else {
                pSelect.value = '';
                document.getElementById('con_category_select').innerHTML = '<option value="">-- Select Product First --</option>';
                document.getElementById('con_subcategory_select').innerHTML = '<option value="">-- Select Category First --</option>';
            }
        }

        var modalEl = document.getElementById('modalAddContent');
        if (modalEl) {
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    };

    // Duplicate Article Modal & Clone Handlers
    window.duplicateSourceModalActive = false;

    window.openDuplicateModal = function(art) {
        if (typeof art === 'string') {
            try { art = JSON.parse(art); } catch (e) {}
        }
        if (!art || typeof art !== 'object') return;

        var groupModalEl = document.getElementById('modalGroupArticles');
        if (groupModalEl && groupModalEl.classList.contains('show')) {
            window.duplicateSourceModalActive = true;
            var groupModal = bootstrap.Modal.getInstance(groupModalEl);
            if (groupModal) groupModal.hide();
        } else {
            window.duplicateSourceModalActive = false;
        }

        document.getElementById('dup_source_id').value = art.id;
        document.getElementById('dup_original_title').textContent = art.title;
        document.getElementById('dup_original_product').textContent = art.product_name || ('Product #' + art.pid);
        document.getElementById('dup_new_title').value = 'Copy of ' + art.title;

        var statusSelect = document.getElementById('dup_status');
        if (statusSelect) {
            statusSelect.value = (art.status !== undefined) ? art.status : 1;
        }

        var targetProdSelect = document.getElementById('dup_target_pid');
        if (targetProdSelect) {
            targetProdSelect.value = art.pid;
            loadCategoriesForProduct(art.pid, 'dup_target_category', art.wiki_category, function() {
                loadSubcategoriesForCategory(art.pid, art.wiki_category, 'dup_target_subcategory', art.wiki_subcategory);
            });
        }

        var modalEl = document.getElementById('modalDuplicateArticle');
        if (modalEl) {
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    };

    window.handleDuplicateModalClose = function() {
        var modalEl = document.getElementById('modalDuplicateArticle');
        if (modalEl) {
            var modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
        }
        if (window.duplicateSourceModalActive && window.activeGroupModalContext) {
            window.openGroupArticlesModal(
                window.activeGroupModalContext.productId,
                window.activeGroupModalContext.categoryId
            );
        }
    };

    window.cloneArticleFromGroup = function(articleId) {
        var art = null;
        if (window.currentGroupArticles) {
            art = window.currentGroupArticles.find(function(a) { return Number(a.id) === Number(articleId); });
        }

        if (art) {
            openDuplicateModal(art);
        } else {
            fetch(getBaseUrl() + '/api/article/' + articleId, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.data) openDuplicateModal(res.data);
                });
        }
    };

    window.cloneSingleArticleFromGroup = function(productId, categoryId) {
        fetch(getBaseUrl() + '/api/group-details?product_id=' + encodeURIComponent(productId) + '&category_id=' + encodeURIComponent(categoryId), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.articles && res.articles.length === 1) {
                openDuplicateModal(res.articles[0]);
            } else if (res.articles && res.articles.length > 1) {
                openGroupArticlesModal(productId, categoryId);
            }
        });
    };

    // Toggle Article Status (Published <-> Draft)
    window.toggleArticleStatus = function(articleId, btnElement) {
        if (!articleId) return;

        var formData = new FormData();
        formData.append('id', articleId);
        formData.append('csrf_test_name', csrfHash);

        if (btnElement) {
            btnElement.disabled = true;
            btnElement.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
        }

        fetch(getBaseUrl() + '/toggle-status', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (btnElement) btnElement.disabled = false;
            if (res.csrf_token) updateCsrf(res.csrf_token);

            if (res.status === 'success') {
                // Update badge in table row
                var badgeEl = document.getElementById('article_status_badge_' + articleId);
                if (badgeEl) {
                    badgeEl.className = 'badge ' + res.badge_class;
                    badgeEl.textContent = res.label;
                }
                if (btnElement) {
                    btnElement.textContent = res.new_status === 1 ? 'Unpublish' : 'Publish';
                }
            } else {
                alert('Status update failed: ' + (res.message || 'Unknown error'));
            }
        })
        .catch(function(err) {
            if (btnElement) btnElement.disabled = false;
            alert('Error updating article status.');
        });
    };

    // Live Preview Modal
    window.previewArticle = function(articleId) {
        var previewContainer = document.getElementById('preview_article_body');
        var previewTitle = document.getElementById('preview_article_title');
        var previewBreadcrumb = document.getElementById('preview_article_breadcrumb');

        if (previewContainer) previewContainer.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="mt-2 text-muted small">Loading live preview...</div></div>';

        fetch(getBaseUrl() + '/api/preview/' + articleId, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.csrf_token) updateCsrf(res.csrf_token);

            if (res.status === 'success') {
                if (previewTitle) previewTitle.textContent = res.title;
                if (previewBreadcrumb) {
                    previewBreadcrumb.innerHTML = '<span class="text-primary">' + escHtml(res.product_name) + '</span> / ' +
                        '<span>' + escHtml(res.category_name) + '</span>' +
                        (res.subcategory_name ? ' / <span>' + escHtml(res.subcategory_name) + '</span>' : '');
                }
                if (previewContainer) {
                    previewContainer.innerHTML = res.html || '<p class="text-muted fst-italic">This article has no content yet.</p>';
                }

                var modalEl = document.getElementById('modalPreviewArticle');
                if (modalEl) {
                    var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                    modal.show();
                }
            } else {
                alert('Failed to load preview: ' + (res.message || ''));
            }
        })
        .catch(function(err) {
            alert('Preview error: Could not load preview.');
        });
    };

    window.previewDraftFromEditor = function() {
        syncEditorContent();
        var form = document.querySelector('#modalAddContent form');
        if (!form) return;

        var formData = new FormData(form);
        formData.append('csrf_test_name', csrfHash);

        var previewContainer = document.getElementById('preview_article_body');
        var previewTitle = document.getElementById('preview_article_title');
        var previewBreadcrumb = document.getElementById('preview_article_breadcrumb');

        if (previewContainer) previewContainer.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>';

        var previewModal = new bootstrap.Modal(document.getElementById('modalPreviewArticle'));
        previewModal.show();

        fetch(getBaseUrl() + '/preview-draft', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.csrf_token) updateCsrf(res.csrf_token);

            if (res.status === 'success') {
                if (previewTitle) previewTitle.textContent = res.title;
                if (previewBreadcrumb) {
                    previewBreadcrumb.innerHTML = '<span class="text-primary">' + escHtml(res.product_name) + '</span> / ' +
                        '<span>' + escHtml(res.category_name) + '</span>' +
                        (res.subcategory_name ? ' / <span>' + escHtml(res.subcategory_name) + '</span>' : '');
                }
                if (previewContainer) previewContainer.innerHTML = res.html;
            }
        });
    };

    // Active Group Modal Tracking State
    window.activeGroupModalContext = null;
    window.currentGroupArticles = [];
    window.isGroupModalLoading = false;

    function formatDisplayDate(dateStr) {
        if (!dateStr) return '—';
        var d = new Date(dateStr);
        if (isNaN(d.getTime())) {
            return dateStr;
        }
        var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        return months[d.getMonth()] + ' ' + d.getDate() + ', ' + d.getFullYear();
    }

    // Interactive Group Articles Modal (Sections Count Click)
    window.openGroupArticlesModal = function(productId, categoryId) {
        productId = parseInt(productId, 10);
        categoryId = parseInt(categoryId, 10);
        if (!productId || !categoryId) return;

        window.activeGroupModalContext = { productId: productId, categoryId: categoryId };

        var modalEl = document.getElementById('modalGroupArticles');
        if (!modalEl) return;

        var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();

        var searchInp = document.getElementById('group_modal_search_input');
        if (searchInp) searchInp.value = '';
        var statusSel = document.getElementById('group_modal_status_select');
        if (statusSel) statusSel.value = '';

        loadGroupModalData(productId, categoryId);
    };

    window.loadGroupModalData = function(productId, categoryId) {
        if (window.isGroupModalLoading) return;
        window.isGroupModalLoading = true;
        window.currentGroupTarget = { productId: productId, categoryId: categoryId };

        var readerBtn = document.getElementById('btnGroupModalViewReader');
        if (readerBtn) {
            readerBtn.href = getSiteBaseUrl() + '/product/' + productId + '/documentation/' + categoryId;
        }

        var loadingEl = document.getElementById('group_modal_loading');
        var errorEl = document.getElementById('group_modal_error');
        var emptyEl = document.getElementById('group_modal_empty');
        var tableWrap = document.getElementById('group_modal_table_wrap');

        if (loadingEl) loadingEl.style.display = 'block';
        if (errorEl) errorEl.style.display = 'none';
        if (emptyEl) emptyEl.style.display = 'none';
        if (tableWrap) tableWrap.style.display = 'none';

        var url = getBaseUrl() + '/api/group-details?product_id=' + encodeURIComponent(productId) + '&category_id=' + encodeURIComponent(categoryId);

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                window.isGroupModalLoading = false;
                if (loadingEl) loadingEl.style.display = 'none';
                if (res.csrf_token) updateCsrf(res.csrf_token);

                if (res.status === 'success') {
                    var group = res.group || {};
                    var prodTitle = group.product_title ? ' (' + group.product_title + ')' : '';
                    var prodNameEl = document.getElementById('group_modal_product_name');
                    if (prodNameEl) prodNameEl.textContent = (group.product_name || ('Product #' + productId)) + prodTitle;

                    var catNameEl = document.getElementById('group_modal_category_name');
                    if (catNameEl) catNameEl.textContent = group.category_name || ('Category #' + categoryId);

                    var summaryEl = document.getElementById('group_modal_summary_text');
                    if (summaryEl) {
                        var total = res.count || (res.articles ? res.articles.length : 0);
                        summaryEl.textContent = total + ' ' + (total === 1 ? 'Section' : 'Sections') + 
                            ' (' + (group.published_count || 0) + ' Published, ' + (group.draft_count || 0) + ' Draft)';
                    }

                    window.currentGroupArticles = res.articles || [];
                    renderGroupModalArticles(window.currentGroupArticles);
                } else {
                    if (errorEl) {
                        var errMsg = document.getElementById('group_modal_error_msg');
                        if (errMsg) errMsg.textContent = res.message || 'Failed to load group articles.';
                        errorEl.style.display = 'block';
                    }
                }
            })
            .catch(function(err) {
                window.isGroupModalLoading = false;
                if (loadingEl) loadingEl.style.display = 'none';
                if (errorEl) {
                    var errMsg = document.getElementById('group_modal_error_msg');
                    if (errMsg) errMsg.textContent = 'Network or server error while loading sections.';
                    errorEl.style.display = 'block';
                }
            });
    };

    window.renderGroupModalArticles = function(articles) {
        var emptyEl = document.getElementById('group_modal_empty');
        var tableWrap = document.getElementById('group_modal_table_wrap');
        var tbody = document.getElementById('group_modal_table_body');
        var countBadge = document.getElementById('group_modal_visible_count');

        if (countBadge) {
            countBadge.textContent = articles.length + ' ' + (articles.length === 1 ? 'Article' : 'Articles');
        }

        if (!articles || articles.length === 0) {
            if (tableWrap) tableWrap.style.display = 'none';
            if (emptyEl) emptyEl.style.display = 'block';
            if (tbody) tbody.innerHTML = '';
            return;
        }

        if (emptyEl) emptyEl.style.display = 'none';
        if (tableWrap) tableWrap.style.display = 'block';

        var html = '';
        articles.forEach(function(art) {
            var isPublished = Number(art.status) === 1;
            var statusBadge = isPublished
                ? '<span class="badge bg-success-subtle text-success border border-success-subtle">Published</span>'
                : '<span class="badge bg-secondary-subtle text-secondary border">Draft</span>';
            var toggleLabel = isPublished ? 'Unpublish' : 'Publish';
            var dateVal = art.updated_at ? formatDisplayDate(art.updated_at) : (art.created_on || '—');

            html += '<tr id="modal_article_row_' + art.id + '">' +
                '<td><span class="badge bg-light text-dark border font-monospace">#' + art.id + '</span></td>' +
                '<td><span class="badge bg-light text-dark border fw-medium">' + escHtml(art.subcategory_name || 'General') + '</span></td>' +
                '<td>' +
                    '<div class="fw-bold text-dark">' + escHtml(art.title) + '</div>' +
                    (art.slug ? '<div class="font-monospace smaller text-muted">' + escHtml(art.slug) + '</div>' : '') +
                    (art.short_description ? '<div class="smaller text-muted mt-1 text-truncate" style="max-width: 280px;">' + escHtml(art.short_description) + '</div>' : '') +
                '</td>' +
                '<td>' +
                    '<div class="d-inline-flex align-items-center gap-1">' +
                        '<span class="badge bg-light text-dark border px-2 py-1 font-monospace" id="modal_order_badge_' + art.id + '">' + (art.sort_order || 0) + '</span>' +
                        '<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1" onclick="quickEditOrder(' + art.id + ', ' + (art.sort_order || 0) + ')" title="Adjust sort order">&plusmn;</button>' +
                    '</div>' +
                '</td>' +
                '<td><span id="modal_status_badge_' + art.id + '">' + statusBadge + '</span></td>' +
                '<td><span class="smaller text-muted font-monospace">' + dateVal + '</span></td>' +
                '<td class="text-end text-nowrap">' +
                    '<button type="button" class="btn btn-primary btn-sm py-1 px-2 me-1" onclick="editArticleFromGroup(' + art.id + ')" title="Edit Article Content">Edit</button>' +
                    '<button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 me-1" onclick="cloneArticleFromGroup(' + art.id + ')" title="Clone / Duplicate Article">Clone</button>' +
                    '<button type="button" class="btn btn-outline-info btn-sm py-1 px-2 me-1" onclick="previewArticle(' + art.id + ')" title="Preview Article">Preview</button>' +
                    '<a href="' + (getSiteBaseUrl() + '/product/' + ((window.currentGroupTarget && window.currentGroupTarget.productId) ? window.currentGroupTarget.productId : (art.pid || '')) + '/documentation/' + ((window.currentGroupTarget && window.currentGroupTarget.categoryId) ? window.currentGroupTarget.categoryId : (art.wiki_category || '')) + '/' + encodeURIComponent(art.slug || art.id)) + '" target="_blank" class="btn btn-outline-dark btn-sm py-1 px-2 me-1" title="View in Public Portal Reader">&nearr;</a>' +
                    '<button type="button" class="btn btn-outline-warning btn-sm py-1 px-2 me-1" onclick="toggleGroupArticleStatus(' + art.id + ', this)" title="Toggle Status">' + toggleLabel + '</button>' +
                    '<button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" onclick="deleteGroupArticle(' + art.id + ', ' + escAttr(JSON.stringify(art.title)) + ')" title="Delete Article">Delete</button>' +
                '</td>' +
            '</tr>';
        });

        if (tbody) tbody.innerHTML = html;
    };

    function applyModalFilters(query, statusVal) {
        if (!window.currentGroupArticles) return;
        query = (query || '').toLowerCase().trim();
        var filtered = window.currentGroupArticles.filter(function(art) {
            var matchesStatus = true;
            if (statusVal === '1') matchesStatus = Number(art.status) === 1;
            else if (statusVal === '0') matchesStatus = Number(art.status) === 0;

            if (!matchesStatus) return false;
            if (!query) return true;

            var inTitle = (art.title || '').toLowerCase().indexOf(query) !== -1;
            var inSub = (art.subcategory_name || '').toLowerCase().indexOf(query) !== -1;
            var inSlug = (art.slug || '').toLowerCase().indexOf(query) !== -1;
            var inDesc = (art.short_description || '').toLowerCase().indexOf(query) !== -1;
            var inId = String(art.id).indexOf(query) !== -1;
            return inTitle || inSub || inSlug || inDesc || inId;
        });
        renderGroupModalArticles(filtered);
    }

    window.filterGroupModalArticles = function(query) {
        var statusVal = document.getElementById('group_modal_status_select') ? document.getElementById('group_modal_status_select').value : '';
        applyModalFilters(query, statusVal);
    };

    window.filterGroupModalByStatus = function(statusVal) {
        var query = document.getElementById('group_modal_search_input') ? document.getElementById('group_modal_search_input').value : '';
        applyModalFilters(query, statusVal);
    };

    window.editArticleFromGroup = function(articleId) {
        var art = null;
        if (window.currentGroupArticles) {
            art = window.currentGroupArticles.find(function(a) { return Number(a.id) === Number(articleId); });
        }

        var groupModalEl = document.getElementById('modalGroupArticles');
        if (groupModalEl) {
            var groupModal = bootstrap.Modal.getInstance(groupModalEl);
            if (groupModal) groupModal.hide();
        }

        if (art) {
            editContent(art);
        } else {
            fetch(getBaseUrl() + '/api/article/' + articleId, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.data) editContent(res.data);
                });
        }
    };

    window.addGroupArticleFromModal = function() {
        var ctx = window.activeGroupModalContext;
        var groupModalEl = document.getElementById('modalGroupArticles');
        if (groupModalEl) {
            var groupModal = bootstrap.Modal.getInstance(groupModalEl);
            if (groupModal) groupModal.hide();
        }
        if (ctx && ctx.productId && ctx.categoryId) {
            openNewArticleModal(ctx.productId, ctx.categoryId);
        } else {
            openNewArticleModal();
        }
    };

    window.toggleGroupArticleStatus = function(articleId, btn) {
        var origText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '...';

        fetch(getBaseUrl() + '/toggle-status', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: 'id=' + encodeURIComponent(articleId) + '&' + encodeURIComponent(getCsrfTokenName()) + '=' + encodeURIComponent(getCsrfHash())
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            btn.disabled = false;
            if (res.csrf_token) updateCsrf(res.csrf_token);
            if (res.status === 'success') {
                btn.innerHTML = (res.new_status === 1) ? 'Unpublish' : 'Publish';
                var badgeContainer = document.getElementById('modal_status_badge_' + articleId);
                if (badgeContainer) {
                    badgeContainer.innerHTML = '<span class="badge ' + res.badge_class + '">' + res.badge_text + '</span>';
                }
                if (window.currentGroupArticles) {
                    var art = window.currentGroupArticles.find(function(a) { return Number(a.id) === Number(articleId); });
                    if (art) art.status = res.new_status;
                }
                if (window.applyDynamicArticleFilter) {
                    window.applyDynamicArticleFilter();
                }
            } else {
                btn.innerHTML = origText;
                alert(res.message || 'Error updating status.');
            }
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.innerHTML = origText;
            alert('Network error.');
        });
    };

    window.deleteGroupArticle = function(articleId, title) {
        if (!confirm('Are you sure you want to permanently delete article "' + title + '" (#' + articleId + ')? This action cannot be undone.')) {
            return;
        }

        var row = document.getElementById('modal_article_row_' + articleId);
        if (row) {
            row.style.transition = 'opacity 0.3s ease';
            row.style.opacity = '0.4';
        }

        var formData = new FormData();
        formData.append('id', articleId);
        formData.append('csrf_test_name', getCsrfHash());

        fetch(getBaseUrl() + '/delete-content', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res && res.csrf_token) updateCsrf(res.csrf_token);
            if (res && res.status === 'success') {
                if (row) {
                    row.style.opacity = '0';
                    setTimeout(function() {
                        if (row && row.parentNode) {
                            row.parentNode.removeChild(row);
                        }
                        if (window.currentGroupArticles) {
                            window.currentGroupArticles = window.currentGroupArticles.filter(function(a) {
                                return Number(a.id) !== Number(articleId);
                            });
                            var countBadge = document.getElementById('group_modal_visible_count');
                            if (countBadge) {
                                countBadge.textContent = window.currentGroupArticles.length + ' ' + (window.currentGroupArticles.length === 1 ? 'Article' : 'Articles');
                            }
                            var summaryEl = document.getElementById('group_modal_summary_text');
                            if (summaryEl) {
                                var pubCount = window.currentGroupArticles.filter(function(a) { return Number(a.status) === 1; }).length;
                                var draftCount = window.currentGroupArticles.filter(function(a) { return Number(a.status) === 0; }).length;
                                summaryEl.textContent = window.currentGroupArticles.length + ' ' + (window.currentGroupArticles.length === 1 ? 'Section' : 'Sections') +
                                    ' (' + pubCount + ' Published, ' + draftCount + ' Draft)';
                            }
                            if (window.currentGroupArticles.length === 0) {
                                var emptyEl = document.getElementById('group_modal_empty');
                                var tableWrap = document.getElementById('group_modal_table_wrap');
                                if (tableWrap) tableWrap.style.display = 'none';
                                if (emptyEl) emptyEl.style.display = 'block';
                            }
                        }
                        if (window.applyDynamicArticleFilter) {
                            window.applyDynamicArticleFilter();
                        }
                    }, 300);
                } else {
                    if (window.activeGroupModalContext) {
                        loadGroupModalData(window.activeGroupModalContext.productId, window.activeGroupModalContext.categoryId);
                    }
                    if (window.applyDynamicArticleFilter) {
                        window.applyDynamicArticleFilter();
                    }
                }
            } else {
                if (row) {
                    row.style.opacity = '1';
                }
                alert('Deletion failed: ' + (res && res.message ? res.message : 'Unknown error'));
            }
        })
        .catch(function(err) {
            if (row) {
                row.style.opacity = '1';
            }
            alert('Network error while deleting article.');
        });
    };

    // Live AJAX Dynamic Filtering for Grouped Documentation Table
    var filterDebounceTimer = null;
    window.applyDynamicArticleFilter = function() {
        clearTimeout(filterDebounceTimer);
        filterDebounceTimer = setTimeout(function() {
            var q = document.getElementById('filter_search_input') ? document.getElementById('filter_search_input').value : '';
            var pId = document.getElementById('filter_product_select') ? document.getElementById('filter_product_select').value : '';
            var cId = document.getElementById('filter_category_select') ? document.getElementById('filter_category_select').value : '';
            var sId = document.getElementById('filter_subcategory_select') ? document.getElementById('filter_subcategory_select').value : '';
            var status = document.getElementById('filter_status_select') ? document.getElementById('filter_status_select').value : '';
            var sortVal = document.getElementById('filter_sort_select') ? document.getElementById('filter_sort_select').value : 'default';

            var sortBy = 'default';
            var sortDir = 'ASC';
            if (sortVal === 'product_asc') { sortBy = 'product'; sortDir = 'ASC'; }
            else if (sortVal === 'product_desc') { sortBy = 'product'; sortDir = 'DESC'; }
            else if (sortVal === 'category_asc') { sortBy = 'category'; sortDir = 'ASC'; }
            else if (sortVal === 'category_desc') { sortBy = 'category'; sortDir = 'DESC'; }
            else if (sortVal === 'sections_desc' || sortVal === 'order_desc') { sortBy = 'sections'; sortDir = 'DESC'; }
            else if (sortVal === 'sections_asc' || sortVal === 'order_asc') { sortBy = 'sections'; sortDir = 'ASC'; }
            else if (sortVal === 'date_desc' || sortVal === 'id_desc') { sortBy = 'date'; sortDir = 'DESC'; }
            else if (sortVal === 'title_asc') { sortBy = 'category'; sortDir = 'ASC'; }
            else if (sortVal === 'title_desc') { sortBy = 'category'; sortDir = 'DESC'; }

            var url = getBaseUrl() + '/api/grouped-articles?q=' + encodeURIComponent(q) +
                '&product_id=' + encodeURIComponent(pId) +
                '&category_id=' + encodeURIComponent(cId) +
                '&subcategory_id=' + encodeURIComponent(sId) +
                '&status=' + encodeURIComponent(status) +
                '&sort_by=' + encodeURIComponent(sortBy) +
                '&sort_dir=' + encodeURIComponent(sortDir);

            var tbody = document.getElementById('articles_table_body');
            var countBadge = document.getElementById('filtered_articles_count');

            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Filtering documentation groups...</td></tr>';
            }

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.csrf_token) updateCsrf(res.csrf_token);
                    if (countBadge && res.count !== undefined) {
                        countBadge.textContent = res.count + ' Groups';
                    }

                    if (res.status === 'success' && tbody) {
                        if (!res.data || res.data.length === 0) {
                            tbody.innerHTML = '<tr><td colspan="6" class="text-center py-5 text-muted"><p class="mb-1">No documentation groups found matching the current filters.</p><button type="button" class="btn btn-outline-secondary btn-sm" onclick="resetArticleFilters()">Clear All Filters</button></td></tr>';
                            return;
                        }

                        var html = '';
                        res.data.forEach(function(group) {
                            var pIdVal = parseInt(group.pid, 10);
                            var cIdVal = parseInt(group.wiki_category, 10);
                            var totalSec = parseInt(group.total_sections, 10) || 0;
                            var pubCount = parseInt(group.published_count, 10) || 0;
                            var draftCount = parseInt(group.draft_count, 10) || 0;
                            var formattedDate = formatDisplayDate(group.last_updated);

                            var statusSummary = '';
                            if (pubCount > 0) {
                                statusSummary += '<span class="badge bg-success-subtle text-success border border-success-subtle me-1">' + pubCount + ' Published</span>';
                            }
                            if (pubCount > 0 && draftCount > 0) {
                                statusSummary += '<span class="text-muted small">&middot;</span> ';
                            }
                            if (draftCount > 0) {
                                statusSummary += '<span class="badge bg-secondary-subtle text-secondary border">' + draftCount + ' Draft</span>';
                            }
                            if (pubCount === 0 && draftCount === 0) {
                                statusSummary = '<span class="badge bg-light text-muted border">0 Articles</span>';
                            }

                            html += '<tr id="group_row_' + pIdVal + '_' + cIdVal + '">' +
                                '<td>' +
                                    '<div class="fw-bold text-dark">' + escHtml(group.product_name) + '</div>' +
                                    (group.product_title ? '<div class="smaller text-muted">' + escHtml(group.product_title) + '</div>' : '') +
                                '</td>' +
                                '<td>' +
                                    '<span class="badge bg-light text-dark border px-2 py-1 fw-semibold">' + escHtml(group.category_name) + '</span>' +
                                '</td>' +
                                '<td>' +
                                    '<button type="button" class="btn btn-sm btn-outline-primary fw-semibold px-2 py-1 section-count-btn d-inline-flex align-items-center gap-1" ' +
                                            'onclick="openGroupArticlesModal(' + pIdVal + ', ' + cIdVal + ')" ' +
                                            'title="Click to view all ' + totalSec + ' sections in this group">' +
                                        '<svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>' +
                                        '<span>' + totalSec + ' ' + (totalSec === 1 ? 'Section' : 'Sections') + '</span>' +
                                    '</button>' +
                                    (parseInt(group.total_subcategories, 10) > 0 ? '<div class="smaller text-muted mt-1">' + group.total_subcategories + ' ' + (parseInt(group.total_subcategories, 10) === 1 ? 'topic' : 'topics') + '</div>' : '') +
                                '</td>' +
                                '<td>' +
                                    '<div class="d-flex align-items-center flex-wrap gap-1">' + statusSummary + '</div>' +
                                '</td>' +
                                '<td>' +
                                    '<span class="small text-muted font-monospace">' + formattedDate + '</span>' +
                                '</td>' +
                                '<td class="text-end text-nowrap">' +
                                    '<div class="d-inline-flex align-items-center gap-1">' +
                                        '<button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" ' +
                                                'onclick="openGroupArticlesModal(' + pIdVal + ', ' + cIdVal + ')" ' +
                                                'title="Manage / Edit Articles">' +
                                            (totalSec === 1 ? 'Edit / View' : 'Manage') +
                                        '</button>' +
                                        '<div class="dropdown d-inline-block">' +
                                            '<button class="btn btn-outline-secondary btn-sm py-1 px-2 dropdown-toggle dropdown-toggle-no-caret" ' +
                                                    'type="button" data-bs-toggle="dropdown" aria-expanded="false" title="More Options">' +
                                                '<svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16"><path d="M9.5 13a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm0-5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z"/></svg>' +
                                            '</button>' +
                                            '<ul class="dropdown-menu dropdown-menu-end shadow-sm small">' +
                                                '<li>' +
                                                    '<button class="dropdown-item" type="button" onclick="openGroupArticlesModal(' + pIdVal + ', ' + cIdVal + ')">' +
                                                        'View All ' + totalSec + ' Sections' +
                                                    '</button>' +
                                                '</li>' +
                                                '<li>' +
                                                    '<button class="dropdown-item" type="button" onclick="openNewArticleModal(' + pIdVal + ', ' + cIdVal + ')">' +
                                                        '+ Add Section to Group' +
                                                    '</button>' +
                                                '</li>' +
                                                (totalSec === 1 ? '<li><button class="dropdown-item" type="button" onclick="cloneSingleArticleFromGroup(' + pIdVal + ', ' + cIdVal + ')">Clone / Duplicate Article</button></li>' : '') +
                                                '<li><hr class="dropdown-divider my-1"></li>' +
                                                '<li>' +
                                                    '<a class="dropdown-item" href="' + getSiteBaseUrl() + '/product/' + pIdVal + '/documentation/' + cIdVal + '" target="_blank">' +
                                                        'View in Portal Reader &nearr;' +
                                                    '</a>' +
                                                '</li>' +
                                            '</ul>' +
                                        '</div>' +
                                    '</div>' +
                                '</td>' +
                            '</tr>';
                        });

                        tbody.innerHTML = html;
                    }
                });
        }, 300);
    };

    window.changeSortColumn = function(col) {
        var sortSelect = document.getElementById('filter_sort_select');
        if (!sortSelect) return;
        var current = sortSelect.value;
        if (col === 'product') {
            sortSelect.value = (current === 'product_asc') ? 'product_desc' : 'product_asc';
        } else if (col === 'category') {
            sortSelect.value = (current === 'category_asc') ? 'category_desc' : 'category_asc';
        } else if (col === 'sections') {
            sortSelect.value = (current === 'sections_desc') ? 'sections_asc' : 'sections_desc';
        } else if (col === 'date') {
            sortSelect.value = (current === 'date_desc') ? 'default' : 'date_desc';
        } else if (col === 'status') {
            sortSelect.value = (current === 'sections_desc') ? 'sections_asc' : 'sections_desc';
        } else {
            sortSelect.value = 'default';
        }
        applyDynamicArticleFilter();
    };

    window.quickEditOrder = function(id, currentOrder) {
        var newOrder = prompt('Enter new sort order position for this article:', currentOrder);
        if (newOrder === null) return;
        newOrder = parseInt(newOrder, 10);
        if (isNaN(newOrder)) {
            alert('Please enter a valid numeric sort order.');
            return;
        }

        var formData = new FormData();
        formData.append('id', id);
        formData.append('sort_order', newOrder);
        formData.append('csrf_test_name', csrfHash);

        fetch(getBaseUrl() + '/update-sort-order', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.csrf_token) updateCsrf(res.csrf_token);
            if (res.status === 'success') {
                var badge = document.getElementById('article_order_badge_' + id);
                if (badge) badge.textContent = newOrder;
                applyDynamicArticleFilter();
            } else {
                alert('Order update failed: ' + (res.message || ''));
            }
        })
        .catch(function(err) {
            alert('Error updating sort order.');
        });
    };

    window.resetArticleFilters = function() {
        var sInput = document.getElementById('filter_search_input');
        var pSelect = document.getElementById('filter_product_select');
        var cSelect = document.getElementById('filter_category_select');
        var subSelect = document.getElementById('filter_subcategory_select');
        var stSelect = document.getElementById('filter_status_select');
        var sortSelect = document.getElementById('filter_sort_select');

        if (sInput) sInput.value = '';
        if (pSelect) pSelect.value = '';
        if (cSelect) {
            cSelect.innerHTML = '<option value="">-- All Categories --</option>';
            cSelect.value = '';
        }
        if (subSelect) {
            subSelect.innerHTML = '<option value="">-- All Subcategories --</option>';
            subSelect.value = '';
        }
        if (stSelect) stSelect.value = '';
        if (sortSelect) sortSelect.value = 'default';

        applyDynamicArticleFilter();
    };

    window.confirmDeleteArticle = function(id, title) {
        if (!confirm('Are you sure you want to delete article "' + title + '"?\n\nTip: You can also use "Unpublish" to hide it safely without deleting.')) {
            return;
        }

        var row = document.getElementById('article_row_' + id) || document.getElementById('modal_article_row_' + id);
        if (row) {
            row.style.transition = 'opacity 0.3s ease';
            row.style.opacity = '0.4';
        }

        var formData = new FormData();
        formData.append('id', id);
        formData.append('csrf_test_name', getCsrfHash());

        fetch(getBaseUrl() + '/delete-content', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.csrf_token) updateCsrf(res.csrf_token);
            if (res.status === 'success') {
                if (res.action === 'soft_delete') {
                    if (row) {
                        row.style.opacity = '1';
                        var statusBtn = row.querySelector('.status-toggle-btn');
                        if (statusBtn) {
                            statusBtn.className = 'btn btn-sm btn-secondary py-0 px-2 rounded-pill status-toggle-btn';
                            statusBtn.textContent = 'Disabled';
                        }
                    }
                    if (submitBtn) submitBtn.disabled = false;
                    alert(res.message);
                    return;
                }

                if (row) {
                    row.style.opacity = '0';
                    setTimeout(function() {
                        if (row && row.parentNode) {
                            row.parentNode.removeChild(row);
                        }
                        if (window.applyDynamicArticleFilter) applyDynamicArticleFilter();
                    }, 300);
                } else {
                    if (window.applyDynamicArticleFilter) applyDynamicArticleFilter();
                }
            } else {
                if (row) row.style.opacity = '1';
                alert('Delete failed: ' + (res.message || ''));
            }
        })
        .catch(function() {
            if (row) row.style.opacity = '1';
            alert('Network error while deleting article.');
        });
    };

    // Generic Delete Handler for Categories, Subcategories, and Documents
    window.handleAdminItemDelete = function(event, form, type, id, name) {
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }

        var label = type.charAt(0).toUpperCase() + type.slice(1);
        var itemLabel = name ? ('"' + name + '" (#' + id + ')') : ('#' + id);
        if (!confirm('Are you sure you want to delete ' + type + ' ' + itemLabel + '? This action cannot be undone.')) {
            return false;
        }

        var row = document.getElementById(type + '_row_' + id);
        if (row) {
            row.style.transition = 'opacity 0.3s ease';
            row.style.opacity = '0.4';
        }

        var submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        var formData = new FormData(form);
        if (!formData.get('csrf_test_name')) {
            formData.append('csrf_test_name', getCsrfHash());
        }

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.csrf_token) updateCsrf(res.csrf_token);
            if (res.status === 'success') {
                if (res.action === 'soft_delete') {
                    if (row) {
                        row.style.opacity = '1';
                        var statusBtn = row.querySelector('.status-toggle-btn');
                        if (statusBtn) {
                            statusBtn.className = 'btn btn-sm btn-secondary py-0 px-2 rounded-pill status-toggle-btn';
                            statusBtn.textContent = 'Disabled';
                        }
                    }
                    if (submitBtn) submitBtn.disabled = false;
                    alert(res.message);
                    return;
                }

                if (row) {
                    row.style.opacity = '0';
                    setTimeout(function() {
                        if (row && row.parentNode) {
                            var tbody = row.parentNode;
                            tbody.removeChild(row);
                            // Check if remaining rows are 0 (excluding the empty row)
                            var visibleRows = tbody.querySelectorAll('tr:not([id^="no_"])');
                            if (visibleRows.length === 0) {
                                var emptyRow = document.getElementById('no_' + type + 's_row') || document.getElementById('no_' + type + '_row');
                                if (emptyRow) emptyRow.style.display = 'table-row';
                            }
                        }
                    }, 300);
                }
                // Update dependent select options if category or subcategory was deleted
                if (type === 'category') {
                    document.querySelectorAll('select option[value="' + id + '"]').forEach(function(opt) {
                        if (opt.closest('#con_category_select, #filter_category_select, #sub_category_select, #dup_target_category')) {
                            opt.remove();
                        }
                    });
                } else if (type === 'subcategory') {
                    document.querySelectorAll('select option[value="' + id + '"]').forEach(function(opt) {
                        if (opt.closest('#con_subcategory_select, #filter_subcategory_select, #dup_target_subcategory')) {
                            opt.remove();
                        }
                    });
                }
            } else {
                if (row) row.style.opacity = '1';
                if (submitBtn) submitBtn.disabled = false;
                alert('Deletion failed: ' + (res.message || 'Server error.'));
            }
        })
        .catch(function(err) {
            if (row) row.style.opacity = '1';
            if (submitBtn) submitBtn.disabled = false;
            alert('Network or server error while deleting ' + type + '.');
        });

        return false;
    };

    // Product & Category Image Upload Handlers
    window.handleProductImageUpload = function(form) {
        var fileInput = form.querySelector('input[type="file"]');
        if (!fileInput || !fileInput.files || !fileInput.files[0]) {
            alert('Please select an image file first.');
            return false;
        }

        var btn = form.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Uploading...';
        }

        var formData = new FormData(form);
        formData.append('csrf_test_name', csrfHash);

        fetch(getBaseUrl() + '/upload-product-image', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Upload Image';
            }
            if (res.csrf_token) updateCsrf(res.csrf_token);

            if (res.status === 'success') {
                var pSelect = form.querySelector('[name="product_id"]');
                var previewImg = document.getElementById('selected_product_preview');
                if (previewImg && res.url) previewImg.src = res.url;
                if (pSelect && pSelect.selectedOptions && pSelect.selectedOptions[0]) {
                    pSelect.selectedOptions[0].setAttribute('data-img', res.url);
                }
                alert('Success: ' + res.message);
            } else {
                alert('Upload error: ' + (res.message || 'Unknown error'));
            }
        })
        .catch(function(err) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Upload Image';
            }
            alert('Upload error: Failed to connect to server.');
        });

        return false;
    };

    window.handleCategoryImageUpload = function(form) {
        var fileInput = form.querySelector('input[type="file"]');
        if (!fileInput || !fileInput.files || !fileInput.files[0]) {
            alert('Please select an image file first.');
            return false;
        }

        var btn = form.querySelector('button[type="submit"]');
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Uploading...';
        }

        var formData = new FormData(form);
        formData.append('csrf_test_name', csrfHash);

        fetch(getBaseUrl() + '/upload-category-image', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Upload Image';
            }
            if (res.csrf_token) updateCsrf(res.csrf_token);

            if (res.status === 'success') {
                var cSelect = form.querySelector('[name="category_id"]');
                var previewImg = document.getElementById('selected_category_preview');
                if (previewImg && res.url) previewImg.src = res.url;
                if (cSelect && cSelect.selectedOptions && cSelect.selectedOptions[0]) {
                    cSelect.selectedOptions[0].setAttribute('data-img', res.url);
                }
                alert('Success: ' + res.message);
            } else {
                alert('Upload error: ' + (res.message || 'Unknown error'));
            }
        })
        .catch(function(err) {
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Upload Image';
            }
            alert('Upload error: Failed to connect to server.');
        });

        return false;
    };

    function escHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function escAttr(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;');
    }

    // Initialize when DOM is ready
    document.addEventListener('DOMContentLoaded', function() {
        initCsrf();
        initEditor();

        // Listen for filter changes
        var searchInput = document.getElementById('filter_search_input');
        if (searchInput) searchInput.addEventListener('input', applyDynamicArticleFilter);

        var pSelect = document.getElementById('filter_product_select');
        if (pSelect) {
            pSelect.addEventListener('change', function() {
                loadCategoriesForProduct(this.value, 'filter_category_select', '', function() {
                    applyDynamicArticleFilter();
                });
            });
        }

        var cSelect = document.getElementById('filter_category_select');
        if (cSelect) {
            cSelect.addEventListener('change', function() {
                var pId = document.getElementById('filter_product_select') ? document.getElementById('filter_product_select').value : '';
                loadSubcategoriesForCategory(pId, this.value, 'filter_subcategory_select', '', function() {
                    applyDynamicArticleFilter();
                });
            });
        }

        var subSelect = document.getElementById('filter_subcategory_select');
        if (subSelect) subSelect.addEventListener('change', applyDynamicArticleFilter);

        var stSelect = document.getElementById('filter_status_select');
        if (stSelect) stSelect.addEventListener('change', applyDynamicArticleFilter);

        var sortSelect = document.getElementById('filter_sort_select');
        if (sortSelect) sortSelect.addEventListener('change', applyDynamicArticleFilter);

        // Duplicate Article Form AJAX Submit Handler
        var dupForm = document.querySelector('#modalDuplicateArticle form');
        if (dupForm) {
            dupForm.addEventListener('submit', function(e) {
                e.preventDefault();
                var submitBtn = dupForm.querySelector('button[type="submit"]');
                var origText = submitBtn ? submitBtn.innerHTML : 'Create Duplicate Article';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>Cloning...';
                }

                var formData = new FormData(dupForm);
                fetch(dupForm.action, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origText;
                    }
                    if (res.csrf_token) updateCsrf(res.csrf_token);

                    if (res.status === 'success') {
                        var modalEl = document.getElementById('modalDuplicateArticle');
                        if (modalEl) {
                            var modal = bootstrap.Modal.getInstance(modalEl);
                            if (modal) modal.hide();
                        }

                        alert(res.message || 'Article successfully cloned.');

                        // Refresh main grouped table
                        if (window.applyDynamicArticleFilter) {
                            window.applyDynamicArticleFilter();
                        }

                        // Reopen or refresh group modal with the target product/category
                        var targetPid = parseInt(formData.get('target_pid'), 10);
                        var targetCat = parseInt(formData.get('target_wiki_category'), 10);
                        if (window.duplicateSourceModalActive || (window.activeGroupModalContext && window.activeGroupModalContext.productId === targetPid && window.activeGroupModalContext.categoryId === targetCat)) {
                            window.openGroupArticlesModal(targetPid, targetCat);
                        }
                    } else {
                        alert('Clone Error: ' + (res.message || 'Could not clone article.'));
                    }
                })
                .catch(function(err) {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origText;
                    }
                    alert('Network error while duplicating article.');
                });
            });
        }

        // ========================================================
        // PRODUCT & DOCUMENT MANAGEMENT HANDLERS
        // ========================================================
        window.loadEditProduct = function(productId) {
            if (!productId) return;
            var url = getBaseUrl() + '/api/product/' + encodeURIComponent(productId);
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.csrf_token) updateCsrf(res.csrf_token);
                    if (res.status === 'success' && res.product) {
                        var p = res.product;
                        var modalEl = document.getElementById('modalEditProduct');
                        if (!modalEl) return;

                        document.getElementById('edit_product_id').value = p.id;
                        document.getElementById('edit_pro_name').value = p.pro_name || '';
                        document.getElementById('edit_title').value = p.title || '';
                        document.getElementById('edit_pro_cat').value = p.pro_cat || '';
                        document.getElementById('edit_pro_tech').value = p.pro_tech || '';
                        document.getElementById('edit_type').value = p.type || 'Hardware';
                        document.getElementById('edit_position').value = p.position || '';
                        document.getElementById('edit_status').value = p.status !== undefined ? p.status : 1;
                        document.getElementById('edit_description').value = p.description || '';
                        document.getElementById('edit_meta_description').value = p.meta_description || '';

                        var previewBox = document.getElementById('edit_image_preview_box');
                        var previewImg = document.getElementById('edit_image_preview');
                        var previewFilename = document.getElementById('edit_image_filename');
                        if (previewBox && previewImg) {
                            if (p.image && p.image !== 'default.png') {
                                previewImg.src = getSiteBaseUrl() + '/assets/images/' + p.image;
                                if (previewFilename) previewFilename.textContent = p.image;
                                previewBox.style.display = 'flex';
                            } else {
                                previewBox.style.display = 'none';
                            }
                        }

                        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                        modal.show();
                    } else {
                        alert('Error loading product: ' + (res.message || 'Not found'));
                    }
                })
                .catch(function(err) {
                    alert('Network error while loading product data.');
                });
        };

        window.toggleProductStatus = function(productId, btn) {
            if (!productId) return;
            if (btn) btn.disabled = true;

            var formData = new FormData();
            formData.append('id', productId);
            formData.append('csrf_test_name', getCsrfHash());

            fetch(getBaseUrl() + '/product/toggle-status', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (btn) btn.disabled = false;
                if (res.csrf_token) updateCsrf(res.csrf_token);
                if (res.status === 'success') {
                    if (btn) {
                        var isAct = parseInt(res.product_status, 10) === 1;
                        btn.className = 'btn btn-sm ' + (isAct ? 'btn-success' : 'btn-secondary') + ' py-0 px-2 rounded-pill status-toggle-btn';
                        btn.textContent = isAct ? 'Active' : 'Disabled';
                    }
                } else {
                    alert('Status update failed: ' + (res.message || 'Error'));
                }
            })
            .catch(function(err) {
                if (btn) btn.disabled = false;
                alert('Network error while toggling product status.');
            });
        };

        window.loadEditDocument = function(docId) {
            if (!docId) return;
            var url = getBaseUrl() + '/api/document/' + encodeURIComponent(docId);
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.json(); })
                .then(function(res) {
                    if (res.csrf_token) updateCsrf(res.csrf_token);
                    if (res.status === 'success' && res.document) {
                        var d = res.document;
                        var modalEl = document.getElementById('modalEditDocument');
                        if (!modalEl) return;

                        document.getElementById('edit_doc_id').value = d.id;
                        document.getElementById('edit_doc_product_id').value = d.product_id;
                        document.getElementById('edit_doc_title').value = d.title || '';
                        document.getElementById('edit_doc_type').value = d.doc_type || 'user_manual';
                        document.getElementById('edit_doc_version').value = d.version || '1.0';
                        document.getElementById('edit_doc_sort_order').value = d.sort_order || 1;

                        var fileInfo = document.getElementById('edit_doc_file_info');
                        if (fileInfo) {
                            fileInfo.textContent = 'Current file: ' + (d.file_name || d.original_name || 'None') + ' (' + (d.file_size ? (d.file_size / 1048576).toFixed(2) + ' MB' : '0 MB') + '). Leave empty to keep.';
                        }

                        var modal = bootstrap.Modal.getOrCreateInstance(modalEl);
                        modal.show();
                    } else {
                        alert('Error loading document: ' + (res.message || 'Not found'));
                    }
                })
                .catch(function(err) {
                    alert('Network error while loading document data.');
                });
        };

        window.toggleDocumentStatus = function(docId, btn) {
            if (!docId) return;
            if (btn) btn.disabled = true;

            var formData = new FormData();
            formData.append('id', docId);
            formData.append('csrf_test_name', getCsrfHash());

            fetch(getBaseUrl() + '/document/toggle-status', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            })
            .then(function(r) { return r.json(); })
            .then(function(res) {
                if (btn) btn.disabled = false;
                if (res.csrf_token) updateCsrf(res.csrf_token);
                if (res.status === 'success') {
                    if (btn) {
                        var isAct = parseInt(res.doc_status, 10) === 1;
                        btn.className = 'btn btn-sm ' + (isAct ? 'btn-success' : 'btn-secondary') + ' py-0 px-2 rounded-pill status-toggle-btn';
                        btn.textContent = isAct ? 'Active' : 'Disabled';
                    }
                } else {
                    alert('Status update failed: ' + (res.message || 'Error'));
                }
            })
            .catch(function(err) {
                if (btn) btn.disabled = false;
                alert('Network error while toggling document status.');
            });
        };
    });

})();
