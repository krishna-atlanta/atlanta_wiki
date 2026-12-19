(function () {
    'use strict';

    var main = document.getElementById('portal-main');
    var progressBar = document.getElementById('portal-progress');
    var baseUrl = new URL((document.body.dataset.portalBase || window.location.origin) + '/', window.location.origin);

    /* -------------------------------------------------------------
     * IN-MEMORY CLIENT-SIDE FRAGMENT CACHE
     * ------------------------------------------------------------- */
    var MAX_CACHE_SIZE = 50;
    var fragmentCache = new Map(); // key -> { html: string, title: string, timestamp: number }

    /* -------------------------------------------------------------
     * REQUEST MANAGEMENT & CONCURRENCY
     * ------------------------------------------------------------- */
    var activeNavRequest = null;
    var currentNavId = 0;

    var MAX_CONCURRENT_PREFETCH = 2;
    var activePrefetches = 0;
    var inFlightPrefetches = new Map(); // key -> Promise<{ html: string, title: string }>
    var prefetchTimers = new WeakMap(); // link element -> timer id

    var PORTAL_PAGE_REGEX = /^(\/|\/products|\/products\/\d+|\/product\/\d+|\/documentation|\/product\/\d+\/documentation\/\d+(\/.*)?|\/register|\/admin\/login|\/register\/verify|\/register\/pending|\/login|\/login\/verify)$/;
    var EXTENDED_PORTAL_PAGE_REGEX = /^(\/search|\/documentation\/category\/.*|\/user-guide|\/integration-guides|\/api-reference|\/troubleshooting|\/faq|\/resources\/.*|\/release-notes|\/forgot-password|\/reset-password(\/.*)?)$/;
    var CACHEABLE_PAGE_REGEX = /^(\/|\/products|\/products\/\d+|\/product\/\d+)$/;

    function getNormalizedKey(url) {
        return url.pathname.replace(/\/$/, '') + (url.search || '');
    }

    function portalPath(url) {
        var basePath = baseUrl.pathname.replace(/\/$/, '');
        if (url.origin !== window.location.origin || !url.pathname.startsWith(basePath)) {
            return null;
        }
        var path = url.pathname.slice(basePath.length) || '/';
        if (path.length > 1 && path.endsWith('/')) {
            path = path.slice(0, -1);
        }
        return path;
    }

    function isPortalUrl(url) {
        var path = portalPath(url);
        return path !== null && (PORTAL_PAGE_REGEX.test(path) || EXTENDED_PORTAL_PAGE_REGEX.test(path));
    }

    function isUserAuthenticated() {
        return parseInt(document.body.dataset.authUser || '0', 10) > 0;
    }

    function isCacheableUrl(url) {
        var path = portalPath(url);
        if (path === null) return false;
        // Never cache product documentation pages in public client cache when authenticated
        if (isUserAuthenticated() && (/^\/product\/\d+/.test(path) || /^\/documentation/.test(path))) {
            return false;
        }
        return CACHEABLE_PAGE_REGEX.test(path);
    }

    function isPrefetchableUrl(url) {
        var path = portalPath(url);
        if (path === null) return false;
        if (isUserAuthenticated() && (/^\/product\/\d+/.test(path) || /^\/documentation/.test(path))) {
            return false;
        }
        return CACHEABLE_PAGE_REGEX.test(path);
    }

    function getCached(key) {
        var entry = fragmentCache.get(key);
        if (!entry) return null;
        // Keep LRU order: re-insert on access
        fragmentCache.delete(key);
        fragmentCache.set(key, entry);
        return entry;
    }

    function setCached(key, html, title) {
        if (fragmentCache.size >= MAX_CACHE_SIZE) {
            // Evict oldest (first item in Map)
            var oldestKey = fragmentCache.keys().next().value;
            fragmentCache.delete(oldestKey);
        }
        fragmentCache.set(key, {
            html: html,
            title: title,
            timestamp: Date.now()
        });
    }

    /* -------------------------------------------------------------
     * PROGRESS BAR & LOADING STATES
     * ------------------------------------------------------------- */
    function setProgressBar(progressPercent) {
        if (!progressBar) return;
        if (progressPercent === 0) {
            progressBar.classList.remove('is-active');
            progressBar.style.width = '0%';
        } else {
            progressBar.classList.add('is-active');
            progressBar.style.width = progressPercent + '%';
        }
    }

    function setLoading(isLoading) {
        if (main) {
            main.classList.toggle('is-loading', isLoading);
            main.setAttribute('aria-busy', isLoading ? 'true' : 'false');
        }

        if (isLoading) {
            setProgressBar(35);
            window.setTimeout(function () {
                if (activeNavRequest) setProgressBar(75);
            }, 180);
        } else {
            setProgressBar(100);
            window.setTimeout(function () {
                setProgressBar(0);
            }, 250);
        }
    }

    function showError() {
        if (!main) return;
        var message = document.createElement('div');
        message.className = 'portal-navigation-error';
        message.setAttribute('role', 'alert');
        message.innerHTML = '<svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg><span>Unable to load that documentation page. Please check your connection and try again.</span>';
        main.prepend(message);

        window.setTimeout(function () {
            message.remove();
        }, 5000);
    }

    /* -------------------------------------------------------------
     * DOM FRAGMENT REPLACEMENT
     * ------------------------------------------------------------- */
    function extractFragment(html) {
        var documentFragment = new DOMParser().parseFromString(html, 'text/html');
        var fragment = documentFragment.querySelector('[data-portal-fragment]');

        if (!fragment) {
            throw new Error('Portal fragment missing from AJAX response.');
        }

        var pageTitle = fragment.dataset.pageTitle || documentFragment.title || document.title;
        return {
            fragmentNode: fragment,
            title: pageTitle
        };
    }

    function renderFragment(html, title, pushState, url) {
        var parsed = extractFragment(html);

        if (main) {
            main.replaceChildren(document.importNode(parsed.fragmentNode, true));
        }

        cleanupBackdropAndScroll();

        var newTitle = title || parsed.title;
        if (newTitle) {
            document.title = newTitle;
        }

        if (pushState && url) {
            window.history.pushState({}, '', url.href);
            window.scrollTo({ top: 0, behavior: 'instant' });
        } else if (url && url.href !== window.location.href) {
            window.history.replaceState({}, '', url.href);
        }

        initPortalPageEnhancements();
    }

    /* -------------------------------------------------------------
     * FETCH PROMISE PIPELINE
     * ------------------------------------------------------------- */
    function fetchFragment(url, signal) {
        return window.fetch(url.href, {
            headers: {
                'Accept': 'text/html',
                'X-Requested-With': 'XMLHttpRequest'
            },
            signal: signal
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Navigation request failed with status ' + response.status);
            }
            var finalUrl = (response.redirected && response.url) ? new URL(response.url) : url;
            return response.text().then(function (html) {
                var parsed = extractFragment(html);
                return {
                    html: html,
                    title: parsed.title,
                    url: finalUrl
                };
            });
        });
    }

    /* -------------------------------------------------------------
     * SAFE HOVER/FOCUS PREFETCHING (CATALOG PAGES ONLY)
     * ------------------------------------------------------------- */
    function prefetch(url) {
        if (!isPrefetchableUrl(url)) return;
        var key = getNormalizedKey(url);

        // Already cached or in-flight
        if (fragmentCache.has(key) || inFlightPrefetches.has(key)) {
            return;
        }

        // Concurrency limit
        if (activePrefetches >= MAX_CONCURRENT_PREFETCH) {
            return;
        }

        activePrefetches += 1;
        var promise = fetchFragment(url, null).then(function (result) {
            var destinationUrl = result.url || url;
            if (isCacheableUrl(destinationUrl)) {
                setCached(getNormalizedKey(destinationUrl), result.html, result.title);
            }
            return result;
        }).catch(function () {
            // Silently ignore prefetch failures - will retry on explicit click
            return null;
        }).finally(function () {
            activePrefetches = Math.max(0, activePrefetches - 1);
            inFlightPrefetches.delete(key);
        });

        inFlightPrefetches.set(key, promise);
    }

    /* -------------------------------------------------------------
     * SPA NAVIGATION DISPATCHER
     * ------------------------------------------------------------- */
    function navigate(url, pushState) {
        var key = getNormalizedKey(url);
        var canCache = isCacheableUrl(url);

        // 1. INSTANT CACHE HIT: 0ms Network Latency (only for cacheable pages)
        if (canCache) {
            var cached = getCached(key);
            if (cached) {
                if (activeNavRequest) {
                    activeNavRequest.abort();
                    activeNavRequest = null;
                }
                renderFragment(cached.html, cached.title, pushState, url);
                setProgressBar(0);
                return Promise.resolve();
            }
        }

        // 2. CHECK IN-FLIGHT PREFETCH (only for cacheable pages)
        if (canCache) {
            var pendingPrefetch = inFlightPrefetches.get(key);
            if (pendingPrefetch) {
                var thisNavId = ++currentNavId;
                setLoading(true);

                return pendingPrefetch.then(function (result) {
                    if (!result || thisNavId !== currentNavId) return;
                    var finalUrl = result.url || url;
                    renderFragment(result.html, result.title, pushState, finalUrl);
                }).catch(function (error) {
                    if (error.name !== 'AbortError' && thisNavId === currentNavId) {
                        showError();
                    }
                }).finally(function () {
                    if (thisNavId === currentNavId) {
                        setLoading(false);
                    }
                });
            }
        }

        // 3. NETWORK FETCH WITH ABORT & RACE-CONDITION PROTECTION
        if (activeNavRequest) {
            activeNavRequest.abort();
        }

        var requestController = new AbortController();
        activeNavRequest = requestController;
        var thisNavId = ++currentNavId;

        setLoading(true);

        return fetchFragment(url, requestController.signal).then(function (result) {
            // Verify race condition: only apply if this is still the active request
            if (thisNavId !== currentNavId) return;

            var finalUrl = result.url || url;
            if (isCacheableUrl(finalUrl)) {
                setCached(getNormalizedKey(finalUrl), result.html, result.title);
            }
            renderFragment(result.html, result.title, pushState, finalUrl);
        }).catch(function (error) {
            if (error.name !== 'AbortError' && thisNavId === currentNavId) {
                showError();
            }
        }).finally(function () {
            if (activeNavRequest === requestController) {
                setLoading(false);
                activeNavRequest = null;
            }
        });
    }

    /* -------------------------------------------------------------
     * LINK ELIGIBILITY CHECK
     * ------------------------------------------------------------- */
    function shouldHandleLink(event, link) {
        if (!link) return false;

        // User intent modifiers (new tab, new window, right click, etc.)
        if (event && (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey)) {
            return false;
        }

        if (link.target === '_blank' || link.hasAttribute('download') || link.hasAttribute('data-no-ajax') || /\/download\//i.test(link.href) || /\/documentation\/view\//i.test(link.href)) {
            return false;
        }

        var href = link.getAttribute('href');
        if (!href || href.charAt(0) === '#' || /^(mailto:|tel:|javascript:)/i.test(href)) {
            return false;
        }

        try {
            var targetUrl = new URL(link.href, window.location.href);
            return isPortalUrl(targetUrl);
        } catch {
            return false;
        }
    }

    /* -------------------------------------------------------------
     * SEARCH FILTERING (WIKIPEDIA / DOCUMENTATION INDEX)
     * ------------------------------------------------------------- */
    function filterProducts(query) {
        if (!main) return;
        var searchTerm = (query || '').trim().toLowerCase();
        var categoryCards = main.querySelectorAll('.product-category');
        var noResults = main.querySelector('#noResults');
        var visibleCount = 0;

        categoryCards.forEach(function (card) {
            var searchableText = (card.dataset.searchable || '').toLowerCase();
            var matches = !searchTerm || searchableText.indexOf(searchTerm) !== -1;
            card.classList.toggle('d-none', !matches);

            // In Wikipedia layout, also filter individual product chips inside matching categories for clarity
            if (matches && searchTerm) {
                var productLinks = card.querySelectorAll('.wiki-product-link');
                productLinks.forEach(function (productLink) {
                    var codeText = (productLink.textContent || '').toLowerCase();
                    var titleText = (productLink.getAttribute('title') || '').toLowerCase();
                    var productMatches = codeText.indexOf(searchTerm) !== -1 || titleText.indexOf(searchTerm) !== -1;
                    productLink.style.opacity = productMatches ? '1' : '0.4';
                });
            } else if (matches) {
                var productLinks = card.querySelectorAll('.wiki-product-link');
                productLinks.forEach(function (productLink) {
                    productLink.style.opacity = '1';
                });
            }

            if (matches) {
                visibleCount += 1;
            }
        });

        if (noResults) {
            noResults.classList.toggle('d-none', visibleCount !== 0);
        }
    }

    /* -------------------------------------------------------------
     * CATEGORY DOCUMENTATION SEARCH, SORT & REGION FILTERING
     * ------------------------------------------------------------- */
    function applyCatProductFilters() {
        var grid = document.getElementById('catProductsGrid');
        if (!grid) return;

        var searchInput = document.getElementById('catProductSearch');
        var sortSelect = document.getElementById('catProductSort');
        var activeRegionBtn = document.querySelector('#catRegionFilter .cat-region-btn.btn-primary');
        var region = activeRegionBtn ? (activeRegionBtn.getAttribute('data-region') || 'all') : 'all';
        var noFound = document.getElementById('noProductsFound');
        var counter = document.getElementById('productCounter');

        var q = searchInput ? (searchInput.value || '').toLowerCase().trim() : '';
        var sortVal = sortSelect ? sortSelect.value : 'az';

        var items = Array.from(grid.querySelectorAll('.product-grid-item'));
        if (items.length === 0) return;

        var visibleItems = [];
        items.forEach(function (item) {
            var name = (item.getAttribute('data-name') || '').toLowerCase();
            var title = (item.getAttribute('data-title') || '').toLowerCase();
            var globally = parseInt(item.getAttribute('data-globally') || '0', 10);

            // Region filter based on products.globally:
            // 'all' -> all products
            // 'india' -> globally === 0
            // 'international' -> globally === 1
            var matchesRegion = true;
            if (region === 'india') {
                matchesRegion = (globally === 0);
            } else if (region === 'international') {
                matchesRegion = (globally === 1);
            }

            // Search filter:
            var matchesSearch = (q === '' || name.indexOf(q) !== -1 || title.indexOf(q) !== -1);

            if (matchesRegion && matchesSearch) {
                item.classList.remove('d-none');
                visibleItems.push(item);
            } else {
                item.classList.add('d-none');
            }
        });

        // Alphabetical sorting by data-name
        visibleItems.sort(function (a, b) {
            var nameA = (a.getAttribute('data-name') || '').toLowerCase();
            var nameB = (b.getAttribute('data-name') || '').toLowerCase();
            if (sortVal === 'za') {
                return nameB.localeCompare(nameA);
            }
            return nameA.localeCompare(nameB);
        });

        // Immediate DOM reorder
        visibleItems.forEach(function (el) {
            grid.appendChild(el);
        });

        if (counter) {
            counter.textContent = visibleItems.length + ' products';
        }

        if (noFound) {
            noFound.classList.toggle('d-none', visibleItems.length > 0);
        }
    }

    /* -------------------------------------------------------------
     * DARK / LIGHT THEME MANAGEMENT
     * ------------------------------------------------------------- */
    function getPortalTheme() {
        return localStorage.getItem('portal_theme') || 'light';
    }

    function applyPortalTheme(theme) {
        localStorage.setItem('portal_theme', theme);
        document.documentElement.setAttribute('data-bs-theme', theme);
        document.documentElement.setAttribute('data-theme', theme);
        updateThemeToggleUI(theme);
    }

    function updateThemeToggleUI(theme) {
        var sunIcons = document.querySelectorAll('.theme-icon-sun');
        var moonIcons = document.querySelectorAll('.theme-icon-moon');
        if (theme === 'dark') {
            sunIcons.forEach(function (el) { el.classList.remove('d-none'); });
            moonIcons.forEach(function (el) { el.classList.add('d-none'); });
        } else {
            sunIcons.forEach(function (el) { el.classList.add('d-none'); });
            moonIcons.forEach(function (el) { el.classList.remove('d-none'); });
        }
    }

    function togglePortalTheme() {
        var current = getPortalTheme();
        var next = (current === 'dark') ? 'light' : 'dark';
        applyPortalTheme(next);
    }

    /* -------------------------------------------------------------
     * DOCUMENT READER SIDEBAR TOGGLE MANAGEMENT
     * ------------------------------------------------------------- */
    function isLeftSidebarCollapsed() {
        return localStorage.getItem('portal_left_sidebar_collapsed') === 'true';
    }

    function setLeftSidebarCollapsed(collapsed) {
        localStorage.setItem('portal_left_sidebar_collapsed', collapsed ? 'true' : 'false');
        document.documentElement.classList.remove('preload-left-sidebar-collapsed');

        var layout = document.querySelector('.wiki-dashboard-layout');
        if (layout) {
            layout.classList.toggle('left-sidebar-collapsed', collapsed);
        }

        document.querySelectorAll('[data-sidebar-toggle="left"]').forEach(function (btn) {
            btn.classList.toggle('is-collapsed', collapsed);
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            btn.setAttribute('title', collapsed ? 'Show sidebar' : 'Hide sidebar');
            btn.setAttribute('aria-label', collapsed ? 'Show sidebar' : 'Hide sidebar');

            var collapseIcon = btn.querySelector('.doc-icon-left-collapse');
            var expandIcon = btn.querySelector('.doc-icon-left-expand');
            if (collapseIcon) collapseIcon.classList.toggle('d-none', collapsed);
            if (expandIcon) expandIcon.classList.toggle('d-none', !collapsed);

            var textSpan = btn.querySelector('.doc-toggle-text');
            if (textSpan && btn.id === 'docLeftSidebarToggle') {
                textSpan.textContent = collapsed ? 'Show Sidebar' : 'Sidebar';
            }
        });
    }

    function isRightSidebarCollapsed() {
        return localStorage.getItem('portal_right_sidebar_collapsed') === 'true';
    }

    function setRightSidebarCollapsed(collapsed) {
        localStorage.setItem('portal_right_sidebar_collapsed', collapsed ? 'true' : 'false');

        var tocCol = document.getElementById('articleTocCol');
        var mainCol = document.getElementById('articleMainCol');
        var rightToggle = document.getElementById('docRightSidebarToggle');

        var hasRightContent = false;
        if (tocCol) {
            var tocCountEl = document.getElementById('docTocCount');
            var headingCount = tocCountEl ? parseInt(tocCountEl.textContent, 10) || 0 : 0;
            var hasDownloads = Boolean(tocCol.querySelector('.doc-downloads-card'));
            hasRightContent = headingCount > 0 || hasDownloads;
        }

        if (rightToggle) {
            if (!hasRightContent) {
                rightToggle.classList.add('d-none');
                rightToggle.style.display = 'none';
            } else {
                rightToggle.classList.remove('d-none');
                rightToggle.style.display = 'inline-flex';
            }
        }

        if (tocCol && mainCol) {
            if (collapsed || !hasRightContent) {
                tocCol.classList.add('d-none');
                mainCol.classList.remove('col-xl-9');
                mainCol.classList.add('col-xl-12');
            } else {
                tocCol.classList.remove('d-none');
                mainCol.classList.remove('col-xl-12');
                mainCol.classList.add('col-xl-9');
                window.dispatchEvent(new Event('scroll'));
            }
        }

        document.querySelectorAll('[data-sidebar-toggle="right"]').forEach(function (btn) {
            btn.classList.toggle('is-collapsed', collapsed);
            btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            btn.setAttribute('title', collapsed ? 'Show table of contents' : 'Hide table of contents');
            btn.setAttribute('aria-label', collapsed ? 'Show table of contents' : 'Hide table of contents');

            var collapseIcon = btn.querySelector('.doc-icon-right-collapse');
            var expandIcon = btn.querySelector('.doc-icon-right-expand');
            if (collapseIcon) collapseIcon.classList.toggle('d-none', collapsed);
            if (expandIcon) expandIcon.classList.toggle('d-none', !collapsed);

            var textSpan = btn.querySelector('.doc-toggle-text');
            if (textSpan && btn.id === 'docRightSidebarToggle') {
                textSpan.textContent = collapsed ? 'Show TOC' : 'On This Page';
            }
        });
    }

    /* -------------------------------------------------------------
     * WIKI ARTICLE READER (DYNAMIC TOC GENERATOR & SCROLL-SPY)
     * ------------------------------------------------------------- */
    var activeArticleScrollHandler = null;

    function initArticleReader() {
        // Clean up previous scroll handler if any
        if (activeArticleScrollHandler) {
            window.removeEventListener('scroll', activeArticleScrollHandler);
            activeArticleScrollHandler = null;
        }

        // Apply saved left sidebar state across reader / layout
        setLeftSidebarCollapsed(isLeftSidebarCollapsed());

        var articleBody = document.getElementById('articleBodyContainer');
        var tocCol = document.getElementById('articleTocCol');
        var mainCol = document.getElementById('articleMainCol');
        var mobileToc = document.getElementById('docMobileTocContainer');
        var rightToggle = document.getElementById('docRightSidebarToggle');

        if (!articleBody) {
            return;
        }

        // Make wide tables responsive
        var tables = articleBody.querySelectorAll('table');
        tables.forEach(function (table) {
            if (!table.parentElement.classList.contains('table-responsive')) {
                var wrapper = document.createElement('div');
                wrapper.className = 'table-responsive mb-3';
                table.parentNode.insertBefore(wrapper, table);
                wrapper.appendChild(table);
            }
        });

        // Scan headings (h2, h3, h4)
        var headings = articleBody.querySelectorAll('h2, h3, h4');
        var usefulHeadings = [];

        headings.forEach(function (h) {
            var text = h.textContent.trim();
            if (text && text.length > 1) {
                usefulHeadings.push(h);
            }
        });

        var hasDownloads = tocCol ? Boolean(tocCol.querySelector('.doc-downloads-card')) : false;

        // If no useful headings in this document
        if (usefulHeadings.length === 0) {
            var desktopList = document.getElementById('docPageTocList');
            if (desktopList) {
                desktopList.innerHTML = '<li class="text-muted smaller fst-italic py-1 px-1">No section headings in this document</li>';
            }
            var mobileList = document.getElementById('docMobileTocList');
            if (mobileList) {
                mobileList.innerHTML = '<li class="text-muted smaller fst-italic py-1 px-1">No section headings in this document</li>';
            }
            var docTocCount = document.getElementById('docTocCount');
            if (docTocCount) {
                docTocCount.textContent = '0';
            }
            if (mobileToc) {
                mobileToc.style.display = 'none';
            }
            if (rightToggle) {
                rightToggle.classList.remove('d-none');
            }

            // If neither headings nor downloads exist, default to collapsed (wide reading) unless preference stored
            var storedRightPref = localStorage.getItem('portal_right_sidebar_collapsed');
            if (storedRightPref === null && !hasDownloads) {
                setRightSidebarCollapsed(true);
            } else {
                setRightSidebarCollapsed(isRightSidebarCollapsed());
            }
            return;
        }

        // Useful headings present: ensure TOC card and toggle are active
        var pageTocContainer = document.getElementById('docPageTocContainer');
        if (pageTocContainer) pageTocContainer.style.display = '';
        if (mobileToc) mobileToc.style.display = '';
        if (rightToggle) rightToggle.classList.remove('d-none');

        var docTocCount = document.getElementById('docTocCount');
        if (docTocCount) {
            docTocCount.textContent = usefulHeadings.length;
        }

        // Apply saved right sidebar preference
        setRightSidebarCollapsed(isRightSidebarCollapsed());

        // Generate stable unique anchor IDs
        var usedIds = new Set();
        var tocItems = [];

        usefulHeadings.forEach(function (h, idx) {
            var text = h.textContent.trim();
            var rawSlug = text.toLowerCase()
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/^-+|-+$/g, '');
            if (!rawSlug) {
                rawSlug = 'section-' + (idx + 1);
            }

            var uniqueId = rawSlug;
            var counter = 1;
            while (usedIds.has(uniqueId) || (document.getElementById(uniqueId) && document.getElementById(uniqueId) !== h)) {
                uniqueId = rawSlug + '-' + (++counter);
            }
            usedIds.add(uniqueId);
            h.id = uniqueId;
            h.classList.add('doc-heading-anchor');

            tocItems.push({
                id: uniqueId,
                text: text,
                tag: h.tagName.toLowerCase(),
                headingEl: h
            });
        });

        // Populate Desktop TOC
        var desktopList = document.getElementById('docPageTocList');
        if (desktopList) {
            desktopList.innerHTML = '';
            tocItems.forEach(function (item) {
                var li = document.createElement('li');
                li.className = 'doc-toc-item mb-1';
                if (item.tag === 'h3') {
                    li.classList.add('ps-3');
                } else if (item.tag === 'h4') {
                    li.classList.add('ps-4');
                }
                var a = document.createElement('a');
                a.href = '#' + item.id;
                a.className = 'doc-toc-link d-block text-truncate py-1 px-2 rounded-1 text-decoration-none';
                a.textContent = item.text;
                a.dataset.targetId = item.id;
                li.appendChild(a);
                desktopList.appendChild(li);
            });
        }

        // Populate Mobile TOC
        var mobileList = document.getElementById('docMobileTocList');
        if (mobileList) {
            mobileList.innerHTML = '';
            tocItems.forEach(function (item) {
                var li = document.createElement('li');
                li.className = 'doc-mobile-toc-item mb-1';
                if (item.tag === 'h3') {
                    li.classList.add('ps-3');
                } else if (item.tag === 'h4') {
                    li.classList.add('ps-4');
                }
                var a = document.createElement('a');
                a.href = '#' + item.id;
                a.className = 'doc-toc-link d-block text-truncate py-1 px-2 rounded-1 text-decoration-none';
                a.textContent = item.text;
                a.dataset.targetId = item.id;
                li.appendChild(a);
                mobileList.appendChild(li);
            });
        }

        // Smooth scroll handler on click
        function onTocLinkClick(event) {
            var link = event.target.closest('.doc-toc-link');
            if (!link || !link.dataset.targetId) return;

            var targetId = link.dataset.targetId;
            var targetEl = document.getElementById(targetId);
            if (!targetEl) return;

            event.preventDefault();

            // On mobile / tablet (< 1200px), close right drawer first so body overflow is released before scrolling
            if (window.innerWidth < 1200) {
                closeMobileRightSidebar();
            }

            var headerOffset = 78;
            var elementPosition = targetEl.getBoundingClientRect().top;
            var offsetPosition = elementPosition + window.pageYOffset - headerOffset;

            window.scrollTo({
                top: offsetPosition,
                behavior: 'smooth'
            });

            // If mobile details is open, collapse it
            var parentDetails = link.closest('details');
            if (parentDetails) {
                parentDetails.removeAttribute('open');
            }

            // Update active state immediately
            document.querySelectorAll('.doc-toc-link').forEach(function (l) {
                l.classList.remove('is-active');
            });
            document.querySelectorAll('.doc-toc-link[data-target-id="' + targetId + '"]').forEach(function (l) {
                l.classList.add('is-active');
            });
        }

        if (desktopList) {
            desktopList.addEventListener('click', onTocLinkClick);
        }
        if (mobileList) {
            mobileList.addEventListener('click', onTocLinkClick);
        }

        // Scroll-spy: Highlight active heading in TOC
        var ticking = false;
        function updateActiveToc() {
            var scrollPos = window.pageYOffset || document.documentElement.scrollTop;
            var headerOffset = 88;
            var currentId = null;

            for (var i = 0; i < tocItems.length; i++) {
                var top = tocItems[i].headingEl.getBoundingClientRect().top + scrollPos;
                if (scrollPos + headerOffset >= top) {
                    currentId = tocItems[i].id;
                }
            }

            if (!currentId && tocItems.length > 0) {
                currentId = tocItems[0].id;
            }

            if (currentId) {
                document.querySelectorAll('.doc-toc-link').forEach(function (link) {
                    if (link.dataset.targetId === currentId) {
                        if (!link.classList.contains('is-active')) {
                            link.classList.add('is-active');
                            // Ensure active link remains visible in sticky sidebar
                            var sidebarContainer = document.getElementById('articleTocSidebar');
                            if (sidebarContainer && sidebarContainer.scrollHeight > sidebarContainer.clientHeight) {
                                var linkRect = link.getBoundingClientRect();
                                var containerRect = sidebarContainer.getBoundingClientRect();
                                if (linkRect.top < containerRect.top || linkRect.bottom > containerRect.bottom) {
                                    link.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
                                }
                            }
                        }
                    } else {
                        link.classList.remove('is-active');
                    }
                });
            }
            ticking = false;
        }

        activeArticleScrollHandler = function () {
            if (!ticking) {
                window.requestAnimationFrame(updateActiveToc);
                ticking = true;
            }
        };

        window.addEventListener('scroll', activeArticleScrollHandler, { passive: true });
        // Initial highlight check
        updateActiveToc();
    }

    function updateSidebarActiveLinks() {
        var currentPath = window.location.pathname.replace(/\/$/, '') || '/';
        var links = document.querySelectorAll('#wikiSidebar .wiki-nav-link');
        links.forEach(function (link) {
            try {
                var linkUrl = new URL(link.href, window.location.origin);
                var linkPath = linkUrl.pathname.replace(/\/$/, '') || '/';
                if (linkPath === currentPath) {
                    link.classList.add('is-active');
                } else {
                    link.classList.remove('is-active');
                }
            } catch {}
        });
    }

    function initPortalPageEnhancements() {
        applyCatProductFilters();
        updateThemeToggleUI(getPortalTheme());
        initArticleReader();
        updateSidebarActiveLinks();
    }

    /* -------------------------------------------------------------
     * MOBILE SIDEBAR / OFFCANVAS MANAGEMENT
     * ------------------------------------------------------------- */
    function getSidebarOffcanvas() {
        var sidebarEl = document.getElementById('wikiSidebar');
        if (!sidebarEl) return null;
        if (window.bootstrap && window.bootstrap.Offcanvas) {
            return bootstrap.Offcanvas.getOrCreateInstance(sidebarEl);
        }
        return null;
    }

    function cleanupBackdropAndScroll() {
        document.body.style.removeProperty('overflow');
        document.body.style.removeProperty('padding-right');
        document.body.classList.remove('modal-open');
        var backdrops = document.querySelectorAll('.offcanvas-backdrop');
        backdrops.forEach(function (el) {
            el.remove();
        });
    }

    function openMobileLeftSidebar() {
        if (window.innerWidth >= 992) return;
        closeMobileRightSidebar();
        var sidebarEl = document.getElementById('wikiSidebar');
        if (!sidebarEl) return;

        var instance = getSidebarOffcanvas();
        if (instance) {
            instance.show();
        } else {
            sidebarEl.classList.add('show');
        }
        document.body.style.overflow = 'hidden';
        var backdrop = document.querySelector('.offcanvas-backdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'offcanvas-backdrop fade show';
            backdrop.setAttribute('data-sidebar-backdrop', 'left');
            document.body.appendChild(backdrop);
        }
    }

    function closeMobileLeftSidebar() {
        var sidebarEl = document.getElementById('wikiSidebar');
        if (sidebarEl) {
            var instance = getSidebarOffcanvas();
            if (instance) {
                instance.hide();
            }
            sidebarEl.classList.remove('show', 'showing');
            sidebarEl.style.removeProperty('visibility');
        }
        var rightSidebar = document.getElementById('articleTocCol');
        if (!rightSidebar || !rightSidebar.classList.contains('show')) {
            cleanupBackdropAndScroll();
        }
    }

    function openMobileRightSidebar() {
        if (window.innerWidth >= 1200) return;
        closeMobileLeftSidebar();
        var tocCol = document.getElementById('articleTocCol');
        if (!tocCol) return;

        tocCol.classList.add('show');
        document.body.style.overflow = 'hidden';
        var backdrop = document.querySelector('.offcanvas-backdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'offcanvas-backdrop fade show';
            backdrop.setAttribute('data-sidebar-backdrop', 'right');
            document.body.appendChild(backdrop);
        }
    }

    function closeMobileRightSidebar() {
        var tocCol = document.getElementById('articleTocCol');
        if (tocCol) {
            tocCol.classList.remove('show');
        }
        var leftSidebar = document.getElementById('wikiSidebar');
        if (!leftSidebar || !leftSidebar.classList.contains('show')) {
            cleanupBackdropAndScroll();
        }
    }

    // Aliases for backward compatibility
    var openMobileSidebar = openMobileLeftSidebar;
    function closeMobileSidebar() {
        closeMobileLeftSidebar();
        closeMobileRightSidebar();
    }

    /* -------------------------------------------------------------
     * EVENT LISTENERS (DELEGATION)
     * ------------------------------------------------------------- */
    // Click: Intercept internal navigation, theme toggling, region filtering & mobile offcanvas
    document.addEventListener('click', function (event) {
        if (!event.target || typeof event.target.closest !== 'function') return;

        // Theme Toggle Click
        var themeBtn = event.target.closest('#portalThemeToggle, [data-theme-toggle]');
        if (themeBtn) {
            event.preventDefault();
            event.stopPropagation();
            togglePortalTheme();
            return;
        }

        // Region Filter Pill Click (All / India / International)
        var regionBtn = event.target.closest('.cat-region-btn');
        if (regionBtn) {
            event.preventDefault();
            event.stopPropagation();
            var filterContainer = regionBtn.closest('#catRegionFilter');
            if (filterContainer) {
                filterContainer.querySelectorAll('.cat-region-btn').forEach(function (btn) {
                    btn.classList.remove('btn-primary', 'shadow-xs');
                    btn.classList.add('text-muted', 'hover-dark');
                });
                regionBtn.classList.remove('text-muted', 'hover-dark');
                regionBtn.classList.add('btn-primary', 'shadow-xs');
                applyCatProductFilters();
            }
            return;
        }

        // 1. Mobile Left Offcanvas Toggle (Header Hamburger Button)
        var toggleBtn = event.target.closest('[data-bs-toggle="offcanvas"][data-bs-target="#wikiSidebar"]');
        if (toggleBtn) {
            event.preventDefault();
            event.stopPropagation();
            openMobileLeftSidebar();
            return;
        }

        // 2. Mobile Left Offcanvas Close Button
        var closeBtn = event.target.closest('#wikiSidebar .btn-close, [data-bs-dismiss="offcanvas"][data-bs-target="#wikiSidebar"]');
        if (closeBtn) {
            event.preventDefault();
            event.stopPropagation();
            closeMobileLeftSidebar();
            return;
        }

        // 2b. Mobile Right Offcanvas Close Button
        var rightCloseBtn = event.target.closest('#docRightSidebarCloseBtn');
        if (rightCloseBtn) {
            event.preventDefault();
            event.stopPropagation();
            closeMobileRightSidebar();
            return;
        }

        // 3. Mobile Offcanvas Backdrop Click (Closes whatever drawer is open)
        if (event.target.classList && event.target.classList.contains('offcanvas-backdrop')) {
            event.preventDefault();
            event.stopPropagation();
            closeMobileLeftSidebar();
            closeMobileRightSidebar();
            return;
        }

        // 4. Sidebar Toggle Buttons (Left & Right)
        var sidebarToggle = event.target.closest('[data-sidebar-toggle]');
        if (sidebarToggle) {
            event.preventDefault();
            event.stopPropagation();
            var side = sidebarToggle.dataset.sidebarToggle;
            if (side === 'left') {
                if (window.innerWidth < 992) {
                    var ws = document.getElementById('wikiSidebar');
                    if (ws && ws.classList.contains('show')) {
                        closeMobileLeftSidebar();
                    } else {
                        openMobileLeftSidebar();
                    }
                } else {
                    setLeftSidebarCollapsed(!isLeftSidebarCollapsed());
                }
            } else if (side === 'right') {
                if (window.innerWidth < 1200) {
                    var tc = document.getElementById('articleTocCol');
                    if (tc && tc.classList.contains('show')) {
                        closeMobileRightSidebar();
                    } else {
                        openMobileRightSidebar();
                    }
                } else {
                    setRightSidebarCollapsed(!isRightSidebarCollapsed());
                }
            }
            return;
        }

        // 5. Auto-close mobile sidebar when clicking a sidebar link
        var sidebarLink = event.target.closest('#wikiSidebar a');
        if (sidebarLink && window.innerWidth < 992) {
            closeMobileLeftSidebar();
        }

        // 5b. Auto-close mobile right drawer when clicking a TOC heading link
        var tocLink = event.target.closest('#articleTocCol .doc-toc-link');
        if (tocLink && window.innerWidth < 1200) {
            closeMobileRightSidebar();
        }

        var link = event.target.closest('a');
        if (!link || !shouldHandleLink(event, link)) {
            return;
        }

        event.preventDefault();
        var targetUrl = new URL(link.href, window.location.href);
        navigate(targetUrl, true);
    });

    // Hover / Focus: Safe debounced prefetching (only for safe public catalog pages)
    function handlePointerEnter(event) {
        if (!event.target || typeof event.target.closest !== 'function') return;
        var link = event.target.closest('a');
        if (!link || !shouldHandleLink(null, link)) {
            return;
        }

        try {
            var targetUrl = new URL(link.href, window.location.href);
            if (!isPrefetchableUrl(targetUrl)) {
                return;
            }

            var timer = setTimeout(function () {
                prefetch(targetUrl);
            }, 60);

            prefetchTimers.set(link, timer);
        } catch {}
    }

    function handlePointerLeave(event) {
        if (!event.target || typeof event.target.closest !== 'function') return;
        var link = event.target.closest('a');
        if (!link) return;

        var timer = prefetchTimers.get(link);
        if (timer) {
            clearTimeout(timer);
            prefetchTimers.delete(link);
        }
    }

    document.addEventListener('pointerenter', handlePointerEnter, true);
    document.addEventListener('pointerleave', handlePointerLeave, true);
    document.addEventListener('focusin', handlePointerEnter, true);
    document.addEventListener('focusout', handlePointerLeave, true);

    // Search Submit: Navigate to /search through SPA router
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || (form.id !== 'headerSearchForm' && form.id !== 'headerMobileSearchForm' && form.id !== 'heroSearchForm' && form.id !== 'searchPageForm')) {
            return;
        }

        event.preventDefault();
        var input = form.querySelector('input[type="search"]') || form.querySelector('input[name="q"]') || form.querySelector('#headerSearch') || form.querySelector('#headerMobileSearch') || form.querySelector('#heroSearchInput');
        var query = input ? (input.value || '').trim() : '';

        var targetUrl = new URL(baseUrl.href);
        targetUrl.pathname = (targetUrl.pathname.replace(/\/$/, '') + '/search');
        if (query) {
            targetUrl.searchParams.set('q', query);
        }

        navigate(targetUrl, true);
    });

    // Enter Key Handler for Search Inputs
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            var input = event.target;
            if (input && (input.id === 'headerSearch' || input.id === 'headerMobileSearch' || input.id === 'heroSearchInput')) {
                var form = input.closest('form');
                if (form) {
                    event.preventDefault();
                    form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                }
            }
        }
    });

    // Category View More / View Less Toggle Text Handling
    document.addEventListener('show.bs.collapse', function (event) {
        if (event.target && event.target.classList.contains('category-products-collapse')) {
            var card = event.target.closest('.wiki-category-card');
            if (card) {
                var btn = card.querySelector('.category-toggle-btn');
                if (btn) {
                    btn.setAttribute('aria-expanded', 'true');
                    var textSpan = btn.querySelector('.toggle-text');
                    if (textSpan) {
                        textSpan.innerHTML = 'View less &uarr;';
                    }
                }
            }
        }
    });

    document.addEventListener('hide.bs.collapse', function (event) {
        if (event.target && event.target.classList.contains('category-products-collapse')) {
            var card = event.target.closest('.wiki-category-card');
            if (card) {
                var btn = card.querySelector('.category-toggle-btn');
                if (btn) {
                    btn.setAttribute('aria-expanded', 'false');
                    var textSpan = btn.querySelector('.toggle-text');
                    if (textSpan) {
                        textSpan.innerHTML = 'View more &darr;';
                    }
                }
            }
        }
    });

    // ESC key to close mobile offcanvas (left or right)
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            var sidebarEl = document.getElementById('wikiSidebar');
            var rightSidebarEl = document.getElementById('articleTocCol');
            if ((sidebarEl && sidebarEl.classList.contains('show')) ||
                (rightSidebarEl && rightSidebarEl.classList.contains('show')) ||
                document.querySelector('.offcanvas-backdrop')) {
                closeMobileSidebar();
            }
        }
    });

    // Window resize handler: restore scroll and backdrop when resized to desktop
    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            var sidebarEl = document.getElementById('wikiSidebar');
            if (sidebarEl) {
                sidebarEl.classList.remove('show');
                sidebarEl.style.removeProperty('visibility');
            }
            setLeftSidebarCollapsed(isLeftSidebarCollapsed());
        }
        if (window.innerWidth >= 1200) {
            var tc = document.getElementById('articleTocCol');
            if (tc) {
                tc.classList.remove('show');
            }
            setRightSidebarCollapsed(isRightSidebarCollapsed());
        }
        if (window.innerWidth >= 992 && window.innerWidth >= 1200) {
            cleanupBackdropAndScroll();
        }
    });

    // Keyboard Shortcut: Ctrl+K / Cmd+K
    document.addEventListener('keydown', function (event) {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
            var searchInput = document.getElementById('headerSearch');
            if (searchInput) {
                event.preventDefault();
                searchInput.focus();
                searchInput.select();
            }
        }
    });

    // Browser History Navigation (Back / Forward)
    window.addEventListener('popstate', function () {
        var url = new URL(window.location.href);
        if (isPortalUrl(url)) {
            navigate(url, false);
        }
    });

    // Clear cached fragments on logout form submit
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form && form.action && form.action.indexOf('/logout') !== -1) {
            fragmentCache.clear();
        }
    });

    window.clearPortalCache = function () {
        fragmentCache.clear();
    };

    // Category Documentation Filter Delegated Listeners (input & change)
    document.addEventListener('input', function (event) {
        if (event.target && event.target.id === 'catProductSearch') {
            applyCatProductFilters();
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target && event.target.id === 'catProductSort') {
            applyCatProductFilters();
        }
    });

    /* -------------------------------------------------------------
     * PASSWORD VISIBILITY TOGGLE
     * ------------------------------------------------------------- */
    document.addEventListener('click', function (event) {
        var toggleBtn = event.target.closest('.password-toggle-btn');
        if (!toggleBtn) return;

        event.preventDefault();
        event.stopPropagation();

        var wrapper = toggleBtn.closest('.password-input-wrapper');
        var input = wrapper ? wrapper.querySelector('input') : null;
        if (!input && toggleBtn.dataset.target) {
            input = document.getElementById(toggleBtn.dataset.target);
        }
        if (!input) return;

        var isPassword = input.getAttribute('type') === 'password';
        input.setAttribute('type', isPassword ? 'text' : 'password');

        var eyeIcon = toggleBtn.querySelector('.eye-icon');
        var eyeOffIcon = toggleBtn.querySelector('.eye-off-icon');

        if (eyeIcon && eyeOffIcon) {
            if (isPassword) {
                eyeIcon.classList.add('d-none');
                eyeOffIcon.classList.remove('d-none');
                toggleBtn.setAttribute('aria-label', 'Hide password');
                toggleBtn.setAttribute('title', 'Hide password');
            } else {
                eyeIcon.classList.remove('d-none');
                eyeOffIcon.classList.add('d-none');
                toggleBtn.setAttribute('aria-label', 'Show password');
                toggleBtn.setAttribute('title', 'Show password');
            }
        }
    });

    // Prime cache with current initial page (only if safe public catalog page)
    try {
        var currentUrl = new URL(window.location.href);
        if (isCacheableUrl(currentUrl) && main) {
            var initialFragment = main.querySelector('[data-portal-fragment]');
            if (initialFragment) {
                var initialKey = getNormalizedKey(currentUrl);
                setCached(initialKey, main.innerHTML, document.title);
            }
        }
    } catch {}

    // Initialize portal enhancements (filters, theme UI) on startup
    initPortalPageEnhancements();
}());
