/* Karya Veteran CRM - Synchronized Ayasa Shell JS (v4.0.0)
   Cleanly separates Desktop Shell vs Mobile Shell, removes floating desktop dock,
   wires Header Search, Light/Dark Theme Sync, Reliable Modal Close, Setup Drawer,
   Menu Setup Icon Previews, Pinned Logout, and CSRF Auto-Attachment */
(function () {
    'use strict';

    function normPath(p) {
        return (p || '').replace(/\/+$/, '');
    }

    function applyTheme(dark) {
        document.documentElement.classList.toggle('kv-dark', dark);
        document.documentElement.setAttribute('data-kv-theme', dark ? 'dark' : 'light');
        try {
            localStorage.setItem('kv_theme', dark ? 'dark' : 'light');
        } catch (e) {}

        var btns = document.querySelectorAll('.kv-theme-toggle-btn');
        btns.forEach(function (b) {
            b.setAttribute('aria-pressed', dark ? 'true' : 'false');
            b.setAttribute('title', dark ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap');
            b.innerHTML = dark
                ? '<i class="fa fa-sun-o" aria-hidden="true"></i>'
                : '<i class="fa fa-moon-o" aria-hidden="true"></i>';
        });

        try {
            window.dispatchEvent(new CustomEvent('kv-theme-changed', { detail: { dark: dark } }));
        } catch (e) {}
    }

    window.kvToggleTheme = function () {
        applyTheme(!document.documentElement.classList.contains('kv-dark'));
    };

    // Ensure every jQuery AJAX POST automatically carries Perfex CSRF token
    function initCsrfGuard() {
        if (typeof jQuery === 'undefined') return;
        jQuery.ajaxPrefilter(function (options) {
            if ((options.type || '').toUpperCase() !== 'POST') return;
            if (options.contentType && String(options.contentType).indexOf('json') !== -1) return;
            if (typeof csrfData === 'undefined' || !csrfData.token_name || !csrfData.hash) return;
            if (typeof options.data === 'string') {
                if (options.data.indexOf(csrfData.token_name + '=') === -1) {
                    options.data += (options.data ? '&' : '') +
                        encodeURIComponent(csrfData.token_name) + '=' + encodeURIComponent(csrfData.hash);
                }
            }
        });
    }

    // Bulletproof modal close handler for every <button class="close" data-dismiss="modal">
    function initModalCloseGuard() {
        if (typeof jQuery !== 'undefined') {
            jQuery(document).on('hide.bs.modal hidden.bs.modal', '.modal', function () {
                jQuery(this).find('form').removeClass('dirty');
                jQuery(window).off('beforeunload.areYouSure');
            });
            jQuery(function () {
                jQuery('.modal form.dirty-ignore').each(function () {
                    jQuery(this).removeClass('dirty');
                });
            });
        }
        document.addEventListener('click', function (e) {
            var dismissBtn = e.target.closest('[data-dismiss="modal"]');
            if (!dismissBtn) return;
            var modal = dismissBtn.closest('.modal');
            if (!modal) return;
            e.preventDefault();
            if (typeof jQuery !== 'undefined') {
                jQuery(modal).find('form').removeClass('dirty');
                jQuery(window).off('beforeunload.areYouSure');
            }
            if (typeof jQuery !== 'undefined' && typeof jQuery.fn.modal === 'function') {
                jQuery(modal).modal('hide');
            } else {
                modal.classList.remove('in');
                modal.style.display = 'none';
            }
            // Safety cleanup if Bootstrap backdrop lingers after transition
            setTimeout(function () {
                if (!document.querySelector('.modal.in')) {
                    document.querySelectorAll('.modal-backdrop').forEach(function (bd) { bd.remove(); });
                    document.body.classList.remove('modal-open');
                    document.body.style.paddingRight = '';
                }
            }, 350);
        });
    }

    function escHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // Fast Live AJAX Search (#search_input -> /admin/kv_suite/live_search) across Pelanggan, Invoice & Produk
    function initSearchBehavior() {
        var topSearchNode = document.getElementById('top_search');
        var deskSlot = document.getElementById('kvDesktopSearchSlot');
        var mobSlot = document.getElementById('kvMobileSearchSlot');
        var baseAdmin = (typeof admin_url !== 'undefined') ? admin_url : '/admin/';

        function placeSearchNode() {
            if (!topSearchNode || !deskSlot || !mobSlot) return;
            var isMob = window.innerWidth <= 768;
            var target = isMob ? mobSlot : deskSlot;
            if (topSearchNode.parentElement !== target) {
                target.appendChild(topSearchNode);
            }
        }
        placeSearchNode();
        window.addEventListener('resize', placeSearchNode);

        if (topSearchNode) {
            var input = topSearchNode.querySelector('#search_input');
            var btn = topSearchNode.querySelector('.kv-search-clear-btn');
            var resultsBox = topSearchNode.querySelector('#search_results');
            var historyBox = topSearchNode.querySelector('#search-history');
            if (historyBox) historyBox.style.display = 'none';

            // Detach Perfex slow 700ms default handler so only our fast live AJAX runs
            if (input && typeof jQuery !== 'undefined') {
                setTimeout(function () {
                    jQuery(input).off('keyup paste input click focus');
                }, 50);
            }

            var debounceTimer = null;
            var activeCtrl = null;

            function syncBtnIcon() {
                if (!btn || !input) return;
                if (input.value.trim().length > 0) {
                    btn.innerHTML = '<i class="fa fa-times" aria-hidden="true"></i>';
                    btn.setAttribute('aria-label', 'Hapus pencarian');
                } else {
                    btn.innerHTML = '<i class="fa fa-arrow-right" aria-hidden="true"></i>';
                    btn.setAttribute('aria-label', 'Cari');
                }
            }

            function renderResults(q, data) {
                if (!resultsBox) return;
                var clients = (data && data.clients) || [];
                var invoices = (data && data.invoices) || [];
                var products = (data && data.products) || [];
                var total = clients.length + invoices.length + products.length;

                if (total === 0) {
                    resultsBox.innerHTML =
                        '<div class="kv-sr-empty"><i class="fa fa-search" aria-hidden="true"></i> Tidak ada hasil untuk "<strong>' + escHtml(q) + '</strong>"</div>';
                    return;
                }

                var html = '';
                if (clients.length) {
                    html += '<div class="kv-sr-group"><div class="kv-sr-head"><i class="fa fa-users" aria-hidden="true"></i> Pelanggan (' + clients.length + ')</div>';
                    clients.forEach(function (c) {
                        var sub = [c.phone, c.city].filter(Boolean).join(' | ');
                        html += '<a class="kv-sr-item" href="' + escHtml(c.url) + '">' +
                            '<span class="kv-sr-ic kv-sr-ic-blue"><i class="fa fa-user" aria-hidden="true"></i></span>' +
                            '<span class="kv-sr-body"><strong>' + escHtml(c.name) + '</strong>' +
                            (sub ? '<small>' + escHtml(sub) + '</small>' : '') +
                            '</span></a>';
                    });
                    html += '</div>';
                }

                if (invoices.length) {
                    html += '<div class="kv-sr-group"><div class="kv-sr-head"><i class="fa fa-file-text-o" aria-hidden="true"></i> Invoice (' + invoices.length + ')</div>';
                    invoices.forEach(function (inv) {
                        html += '<a class="kv-sr-item" href="' + escHtml(inv.url) + '">' +
                            '<span class="kv-sr-ic kv-sr-ic-navy"><i class="fa fa-file-text-o" aria-hidden="true"></i></span>' +
                            '<span class="kv-sr-body"><strong>' + escHtml(inv.number) + ' - ' + escHtml(inv.client_name) + '</strong>' +
                            '<small>' + escHtml(inv.date_fmt) + ' | ' + escHtml(inv.total_fmt) + '</small></span>' +
                            '<span class="kv-sr-badge kv-sr-badge-' + escHtml(inv.status_tone) + '">' + escHtml(inv.status_label) + '</span>' +
                            '</a>';
                    });
                    html += '</div>';
                }

                if (products.length) {
                    html += '<div class="kv-sr-group"><div class="kv-sr-head"><i class="fa fa-cubes" aria-hidden="true"></i> Produk / Katalog (' + products.length + ')</div>';
                    products.forEach(function (pr) {
                        html += '<a class="kv-sr-item" href="' + escHtml(pr.url) + '">' +
                            '<span class="kv-sr-ic kv-sr-ic-amber"><i class="fa fa-cube" aria-hidden="true"></i></span>' +
                            '<span class="kv-sr-body"><strong>' + escHtml(pr.name) + '</strong>' +
                            (pr.desc ? '<small>' + escHtml(pr.desc) + '</small>' : '') +
                            '</span>' +
                            '<span class="kv-sr-price">' + escHtml(pr.rate_fmt) + '</span>' +
                            '</a>';
                    });
                    html += '</div>';
                }

                resultsBox.innerHTML = html;
            }

            function runLiveSearch(q) {
                if (!resultsBox) return;
                if (activeCtrl) {
                    try { activeCtrl.abort(); } catch (e) {}
                }
                if (q.length < 1) {
                    resultsBox.innerHTML = '';
                    return;
                }
                resultsBox.innerHTML = '<div class="kv-sr-loading"><i class="fa fa-spinner fa-spin" aria-hidden="true"></i> Mencari "' + escHtml(q) + '"...</div>';
                activeCtrl = (typeof AbortController !== 'undefined') ? new AbortController() : null;
                fetch(baseAdmin + 'kv_suite/live_search?q=' + encodeURIComponent(q), {
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: activeCtrl ? activeCtrl.signal : undefined
                }).then(function (r) { return r.json(); }).then(function (res) {
                    if (res && res.success) {
                        renderResults(q, res.data);
                    }
                }).catch(function (err) {
                    if (err && err.name === 'AbortError') return;
                    resultsBox.innerHTML = '<div class="kv-sr-empty">Gagal memuat pencarian. Coba lagi.</div>';
                });
            }

            if (input) {
                input.addEventListener('input', function () {
                    syncBtnIcon();
                    var q = input.value.trim();
                    clearTimeout(debounceTimer);
                    if (!q) {
                        if (resultsBox) resultsBox.innerHTML = '';
                        return;
                    }
                    debounceTimer = setTimeout(function () { runLiveSearch(q); }, 180);
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        if (resultsBox) resultsBox.innerHTML = '';
                        input.blur();
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        var firstLink = resultsBox ? resultsBox.querySelector('a.kv-sr-item') : null;
                        if (firstLink) {
                            window.location.href = firstLink.getAttribute('href');
                        } else if (input.value.trim()) {
                            runLiveSearch(input.value.trim());
                        }
                    }
                });
            }

            if (btn && input) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (input.value.trim().length > 0) {
                        input.value = '';
                        syncBtnIcon();
                        if (resultsBox) resultsBox.innerHTML = '';
                        input.focus();
                    } else {
                        input.focus();
                    }
                });
            }

            document.addEventListener('click', function (e) {
                if (resultsBox && !topSearchNode.contains(e.target)) {
                    resultsBox.innerHTML = '';
                }
            });
        }

        // Mobile search bar toggle
        var mobSearchBtn = document.getElementById('kvMobSearchToggleBtn');
        var mobSearchBar = document.getElementById('mobile-search');
        if (mobSearchBtn && mobSearchBar) {
            mobSearchBtn.addEventListener('click', function () {
                placeSearchNode();
                var willOpen = mobSearchBar.hasAttribute('hidden');
                if (willOpen) {
                    mobSearchBar.removeAttribute('hidden');
                    mobSearchBtn.setAttribute('aria-expanded', 'true');
                    var inp = mobSearchBar.querySelector('#search_input');
                    if (inp) setTimeout(function () { inp.focus(); }, 60);
                } else {
                    mobSearchBar.setAttribute('hidden', '');
                    mobSearchBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }
    }

    function initSidebarAndSetup(path, baseAdmin, baseSite) {
        var aside = document.getElementById('menu');
        var sideMenu = document.getElementById('side-menu');

        if (aside && !document.getElementById('kv-ay-brand')) {
            var brand = document.createElement('div');
            brand.id = 'kv-ay-brand';
            brand.className = 'kv-ay-brand';
            brand.innerHTML =
                '<span class="kv-ay-brand-logo"><img src="' + baseSite + 'modules/kv_suite/assets/icons/icon-192.png" alt="Karya Veteran" width="32" height="32" /></span>' +
                '<div>' +
                    '<div class="kv-ay-brand-title">Karya Veteran</div>' +
                    '<div class="kv-ay-brand-sub">Pusat Jual Plakat CRM</div>' +
                '</div>' +
                '<button type="button" class="kv-sidebar-close-btn" id="kvSidebarCloseBtn" aria-label="Tutup menu samping">' +
                    '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>' +
                '</button>';
            aside.insertBefore(brand, aside.firstChild);
        }

        // Upgrade Setup Drawer close button icon + clean open/close & Escape support
        var setupWrap = document.getElementById('setup-menu-wrapper');
        if (setupWrap) {
            var closeBtn = setupWrap.querySelector('.close-customizer');
            if (closeBtn) {
                closeBtn.setAttribute('href', '#');
                closeBtn.setAttribute('role', 'button');
                closeBtn.setAttribute('aria-label', 'Tutup Menu Pengaturan');
                closeBtn.setAttribute('title', 'Tutup Menu Pengaturan');
                closeBtn.innerHTML = '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
                closeBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    setupWrap.classList.remove('display-block', 'fadeInLeft', 'fadeInRight', 'fadeOutLeft', 'fadeOutRight');
                    setupWrap.style.display = 'none';
                });
            }
            document.querySelectorAll('.open-customizer').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    setupWrap.style.display = '';
                    setupWrap.classList.remove('fadeOutLeft', 'fadeOutRight');
                    setupWrap.classList.add('display-block');
                });
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && setupWrap.classList.contains('display-block')) {
                    if (closeBtn) closeBtn.click();
                }
            });
        }

        if (sideMenu) {
            // Permission-aware group headers: attach above the first visible menu item in each group
            var groups = [
                { selectors: ['li.menu-item-kv-beranda'], label: 'UTAMA' },
                { selectors: ['li.menu-item-customers', 'li.menu-item-kv-invoices', 'li.menu-item-kv-payments', 'li.menu-item-kv-whatsapp'], label: 'TRANSAKSI & KLIEN' },
                { selectors: ['li.menu-item-kv-production', 'li.menu-item-kv-shipping', 'li.menu-item-kv-catalog', 'li.menu-item-kv-quotations'], label: 'PRODUKSI & KATALOG' },
                { selectors: ['li.menu-item-kv-payroll', 'li.menu-item-expenses', 'li.menu-item-reports', 'li.menu-item-kv-backup'], label: 'KEUANGAN & SDM' }
            ];
            groups.forEach(function (g) {
                var target = null;
                for (var gi = 0; gi < g.selectors.length; gi++) {
                    var candidate = sideMenu.querySelector(g.selectors[gi]);
                    if (candidate) { target = candidate; break; }
                }
                if (target && !target.previousElementSibling?.classList.contains('kv-nav-group-hdr')) {
                    var hdr = document.createElement('li');
                    hdr.className = 'kv-nav-group-hdr';
                    hdr.textContent = g.label;
                    sideMenu.insertBefore(hdr, target);
                }
            });

            var links = sideMenu.querySelectorAll('li > a[href]');
            var bestMatch = null;
            var bestLen = 0;
            links.forEach(function (a) {
                var href = a.getAttribute('href') || '';
                if (href === '#' || href.indexOf('javascript:') === 0) return;
                try {
                    var u = new URL(href, window.location.origin);
                    var lp = normPath(u.pathname);
                    if (path === lp || (lp !== '/admin' && lp !== '/admin/kv_suite' && path.indexOf(lp + '/') === 0)) {
                        if (lp.length > bestLen) {
                            bestLen = lp.length;
                            bestMatch = a;
                        }
                    }
                } catch (e) {}
            });
            if (bestMatch) {
                sideMenu.querySelectorAll('li.kv-active').forEach(function (el) { el.classList.remove('kv-active'); });
                var li = bestMatch.closest('li');
                if (li) {
                    li.classList.add('kv-active');
                    var parentSub = li.closest('ul.nav-second-level');
                    if (parentSub) {
                        parentSub.classList.add('in');
                        var parentLi = parentSub.closest('li');
                        if (parentLi) parentLi.classList.add('active');
                    }
                }
            }

            var setupMenu = document.getElementById('setup-menu');
            if (setupMenu) {
                setupMenu.querySelectorAll('li > a[href]').forEach(function (a) {
                    var href = a.getAttribute('href') || '';
                    if (href === '#' || href.indexOf('javascript:') === 0) return;
                    try {
                        var u = new URL(href, window.location.origin);
                        if (path === normPath(u.pathname)) {
                            var sli = a.closest('li');
                            if (sli) {
                                sli.classList.add('kv-active');
                                var sub = sli.closest('ul.nav-second-level');
                                if (sub) {
                                    sub.classList.add('in');
                                    if (sub.closest('li')) sub.closest('li').classList.add('active');
                                }
                            }
                        }
                    } catch (e) {}
                });
            }

            // Apply Font Awesome 6 Free icons uniformly across Main Sidebar & Setup Menu
            var sideFaMap = {
                'kv-beranda':      'fa-solid fa-house',
                'customers':       'fa-solid fa-users',
                'kv-invoices':     'fa-solid fa-file-invoice',
                'kv-payments':     'fa-solid fa-credit-card',
                'kv-whatsapp':     'fa-brands fa-whatsapp',
                'kv-production':   'fa-solid fa-gears',
                'kv-shipping':     'fa-solid fa-truck-fast',
                'kv-catalog':      'fa-solid fa-boxes-stacked',
                'kv-quotations':   'fa-solid fa-handshake',
                'kv-payroll':      'fa-solid fa-money-check-dollar',
                'expenses':        'fa-solid fa-wallet',
                'reports':         'fa-solid fa-chart-column',
                'kv-backup':       'fa-solid fa-database'
            };
            var setupFaMap = {
                'settings':        'fa-solid fa-gear',
                'staff':           'fa-solid fa-user-tie',
                'roles':           'fa-solid fa-shield-halved',
                'finance':         'fa-solid fa-building-columns',
                'customers':       'fa-solid fa-tags',
                'kv-setup-wa':     'fa-brands fa-whatsapp',
                'kv-logos':        'fa-solid fa-images',
                'menu-options':    'fa-solid fa-bars-staggered',
                'modules':         'fa-solid fa-plug',
                'kv-updater':      'fa-brands fa-github'
            };

            function applyFaIconToLink(a, fallbackFaClass) {
                if (!a) return;
                if (a.querySelector(':scope > .kv-fa-tile')) return;
                var existing = a.querySelector(':scope > i.menu-icon, :scope > i.fa, :scope > i.fa-solid, :scope > i.fa-brands, :scope > i.fa-regular');
                // Preserve any custom icon saved via Pengaturan Menu (menu_setup)
                var chosenClass = fallbackFaClass;
                if (existing) {
                    var rawCls = (existing.className || '').replace(/\bmenu-icon\b/g, '').trim();
                    if (rawCls.length > 0 && (rawCls.indexOf('fa-') !== -1)) {
                        chosenClass = rawCls;
                    }
                }
                if (!chosenClass) return;
                var tile = document.createElement('span');
                tile.className = 'kv-fa-tile';
                tile.setAttribute('aria-hidden', 'true');
                tile.innerHTML = '<i class="' + chosenClass.replace(/"/g, '') + '"></i>';
                if (existing) {
                    existing.replaceWith(tile);
                } else {
                    a.insertBefore(tile, a.firstChild);
                }
            }

            Object.keys(sideFaMap).forEach(function (slug) {
                var a = sideMenu.querySelector('li.menu-item-' + slug + ' > a');
                applyFaIconToLink(a, sideFaMap[slug]);
            });
            var setupTriggerA = sideMenu.querySelector('#setup-menu-item > a.open-customizer');
            applyFaIconToLink(setupTriggerA, 'fa-solid fa-gear');

            if (setupMenu) {
                Object.keys(setupFaMap).forEach(function (slug) {
                    var a = setupMenu.querySelector('li.menu-item-' + slug + ' > a');
                    applyFaIconToLink(a, setupFaMap[slug]);
                });
            }
        }

        // Live icon preview badges on Pengaturan Menu CRM (.dd.active)
        var ddMenu = document.querySelector('.dd.active');
        if (ddMenu) {
            ddMenu.querySelectorAll('li.dd-item').forEach(function (item) {
                var content = item.querySelector(':scope > .dd3-content');
                var slug = item.getAttribute('data-id');
                var input = slug ? item.querySelector('#icon-' + slug) : null;
                if (!content || content.querySelector('.kv-ms-icon')) return;
                var iconVal = (input && input.value.trim()) ? input.value.trim() : 'fa fa-circle-o';
                if (iconVal.indexOf('fa ') !== 0 && iconVal.indexOf('fa-') === 0) iconVal = 'fa ' + iconVal;
                var badge = document.createElement('span');
                badge.className = 'kv-ms-icon';
                badge.innerHTML = '<i class="' + iconVal.replace(/"/g, '') + '" aria-hidden="true"></i>';
                content.insertBefore(badge, content.firstChild);
                if (input) {
                    var syncIcon = function () {
                        var v = (input.value || '').trim() || 'fa fa-circle-o';
                        if (v.indexOf('fa ') !== 0 && v.indexOf('fa-') === 0) v = 'fa ' + v;
                        badge.innerHTML = '<i class="' + v.replace(/"/g, '') + '" aria-hidden="true"></i>';
                    };
                    input.addEventListener('input', syncIcon);
                    input.addEventListener('change', syncIcon);
                }
            });
        }

        // Pinned Keluar Sesi button at bottom of sidebar
        if (aside && !document.getElementById('kv-ay-sidebar-foot')) {
            var foot = document.createElement('div');
            foot.id = 'kv-ay-sidebar-foot';
            foot.className = 'kv-ay-sidebar-foot';
            foot.innerHTML =
                '<button type="button" class="kv-ay-logout-btn" id="kvSidebarLogoutBtn">' +
                    '<i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>' +
                    '<span>Keluar Sesi</span>' +
                '</button>';
            aside.appendChild(foot);
            document.getElementById('kvSidebarLogoutBtn').addEventListener('click', function () {
                if (typeof logout === 'function') {
                    logout();
                } else {
                    window.location.href = baseAdmin + 'authentication/logout';
                }
            });
        }
    }

    // Dedicated Mobile Shell: Backdrop, Slide-Over Drawer Controls, Floating Bottom Pill + FAB
    function initMobileShell(path, baseAdmin) {
        if (!document.getElementById('kv-mobile-backdrop')) {
            var bd = document.createElement('div');
            bd.id = 'kv-mobile-backdrop';
            bd.className = 'kv-mobile-backdrop';
            document.body.appendChild(bd);
        }

        function setMobileSidebar(open) {
            document.body.classList.toggle('show-sidebar', open);
            document.body.classList.toggle('hide-sidebar', !open);
            var menuBtn = document.getElementById('kv-mobile-menu-trigger');
            if (menuBtn) menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }

        var backdrop = document.getElementById('kv-mobile-backdrop');
        if (backdrop) {
            backdrop.addEventListener('click', function () { setMobileSidebar(false); });
        }

        var sidebarCloseBtn = document.getElementById('kvSidebarCloseBtn');
        if (sidebarCloseBtn) {
            sidebarCloseBtn.addEventListener('click', function () { setMobileSidebar(false); });
        }

        if (!document.getElementById('kv-mobile-bottom-wrap')) {
            function isRoute(k) {
                if (k === 'home') return path === '/admin/kv_suite' || path === '/admin' || path === '/admin/dashboard';
                if (k === 'inv') return path.indexOf('/admin/invoices') === 0;
                if (k === 'prod') return path.indexOf('/admin/kv_suite/production') === 0;
                return false;
            }

            var wrap = document.createElement('div');
            wrap.id = 'kv-mobile-bottom-wrap';
            wrap.className = 'kv-mobile-bottom-wrap';
            wrap.innerHTML =
                '<nav class="kv-mobile-pill" aria-label="Navigasi Bawah Mobile">' +
                    '<a href="' + baseAdmin + 'kv_suite" class="kv-mob-tab ' + (isRoute('home') ? 'active' : '') + '">' +
                        '<i class="fa-solid fa-house" aria-hidden="true"></i>' +
                        '<span>Beranda</span>' +
                    '</a>' +
                    '<a href="' + baseAdmin + 'invoices" class="kv-mob-tab ' + (isRoute('inv') ? 'active' : '') + '" aria-label="Invoice">' +
                        '<i class="fa-solid fa-file-invoice" aria-hidden="true"></i>' +
                        '<span>Invoice</span>' +
                    '</a>' +
                    '<a href="' + baseAdmin + 'kv_suite/production" class="kv-mob-tab ' + (isRoute('prod') ? 'active' : '') + '" aria-label="Produksi">' +
                        '<i class="fa-solid fa-gears" aria-hidden="true"></i>' +
                        '<span>Produksi</span>' +
                    '</a>' +
                    '<button type="button" id="kv-mobile-menu-trigger" class="kv-mob-tab" aria-expanded="false" aria-label="Buka menu">' +
                        '<i class="fa-solid fa-bars" aria-hidden="true"></i>' +
                        '<span>Menu</span>' +
                    '</button>' +
                '</nav>' +
                '<a href="' + baseAdmin + 'invoices/invoice" class="kv-mobile-fab" aria-label="Buat Invoice Baru"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>';

            document.body.appendChild(wrap);

            var menuBtn = document.getElementById('kv-mobile-menu-trigger');
            if (menuBtn) {
                menuBtn.addEventListener('click', function () {
                    setMobileSidebar(!document.body.classList.contains('show-sidebar'));
                });
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape' && document.body.classList.contains('show-sidebar')) {
                    setMobileSidebar(false);
                    if (menuBtn) menuBtn.focus();
                }
            });
        }
    }

    function initAyasaShell() {
        initCsrfGuard();
        initModalCloseGuard();

        var path = normPath(window.location.pathname);
        var baseAdmin = (typeof admin_url !== 'undefined') ? admin_url : '/admin/';
        var baseSite = (typeof site_url !== 'undefined') ? site_url : '/';

        // Wire Desktop & Mobile Theme Toggle buttons rendered cleanly in header.php
        document.querySelectorAll('.kv-theme-toggle-btn').forEach(function (btn) {
            btn.addEventListener('click', window.kvToggleTheme);
        });
        applyTheme(document.documentElement.classList.contains('kv-dark'));

        initSearchBehavior();
        initSidebarAndSetup(path, baseAdmin, baseSite);

        // Keep form Save bottom toolbars completely unobstructed on Desktop & Mobile
        if (document.querySelector('.btn-bottom-toolbar')) {
            document.body.classList.add('kv-has-bottom-toolbar');
        }

        // Dedicated Mobile shell controls (hidden automatically on desktop via CSS)
        initMobileShell(path, baseAdmin);

        // Live AJAX Search wiring for Invoices page & faster DataTable search across CRM
        initInvoiceAndDataTableLiveSearch();
    }

    function initInvoiceAndDataTableLiveSearch() {
        if (typeof jQuery === 'undefined') return;
        var $ = jQuery;

        // 1. Dedicated Invoice AJAX Live Search (#kvInvoiceLiveSearch + quick status chips)
        var $invSearch = $('#kvInvoiceLiveSearch');
        if ($invSearch.length) {
            var $clearBtn = $('#kvInvoiceSearchClear');
            var $meta = $('#kvInvoiceSearchMeta');
            var $hiddenQ = $('input[name="kv_invoice_q"]');
            var invTimer = null;

            function reloadInvoiceTable(val) {
                if ($hiddenQ.length) {
                    $hiddenQ.val(val);
                }
                if ($.fn.DataTable && $.fn.DataTable.isDataTable('.table-invoices')) {
                    $meta.html('<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Mencari...');
                    $('.table-invoices').DataTable().ajax.reload(null, true);
                }
            }

            $invSearch.on('input search', function () {
                var val = ($invSearch.val() || '').trim();
                $clearBtn.toggle(val.length > 0);
                clearTimeout(invTimer);
                invTimer = setTimeout(function () {
                    reloadInvoiceTable(val);
                }, 180);
            });

            $clearBtn.on('click', function () {
                $invSearch.val('').focus();
                $clearBtn.hide();
                reloadInvoiceTable('');
            });

            $(document).on('xhr.dt', '.table-invoices', function (e, settings, json) {
                if (!json) return;
                var total = typeof json.iTotalDisplayRecords !== 'undefined'
                    ? json.iTotalDisplayRecords
                    : (typeof json.recordsFiltered !== 'undefined' ? json.recordsFiltered : (json.aaData ? json.aaData.length : 0));
                $meta.text(total + ' faktur ditemukan');
            });

            // Quick status chips synced with Perfex dt_custom_view
            $(document).on('click', '.kv-status-chips .kv-chip', function () {
                var $btn = $(this);
                var cview = $btn.attr('data-inv-cview') || '';
                $('.kv-status-chips .kv-chip').removeClass('is-active');
                $btn.addClass('is-active');
                // Reset all status hidden inputs first so switching chips is 1-click clean
                $('._filters input[name^="invoices_"]').val('');
                if (typeof dt_custom_view === 'function') {
                    dt_custom_view(cview, '.table-invoices', cview);
                }
            });
        }

        // 2. Speed up live AJAX search on every Perfex DataTable (200ms debounce instead of 750ms)
        $(document).on('init.dt', function (e, settings) {
            var api = new $.fn.dataTable.Api(settings);
            var $wrap = $(api.table().container());
            var $dtInput = $wrap.find('.dataTables_filter input[type="search"]');
            if (!$dtInput.length || $dtInput.data('kv-fast-search')) return;
            $dtInput.data('kv-fast-search', true);
            $dtInput.attr('placeholder', 'Ketik untuk cari langsung...');
            var dtTimer = null;
            $dtInput.off('keyup.DT search.DT input.DT paste.DT cut.DT').on('input search', function () {
                var q = this.value;
                clearTimeout(dtTimer);
                dtTimer = setTimeout(function () {
                    if (api.search() !== q) {
                        api.search(q).draw();
                    }
                }, 200);
            });
        });

        // 3. Convert default "0" / "0.00" numeric inputs into clean placeholder="0"
        initZeroPlaceholderInputs();

        // 4. Universal Table Drag & Drop (row reorder + horizontal drag-scroll)
        initUniversalTableDragDrop();

        // 5. Reliable Notifications Dropdown & Read-State Sync
        initNotificationsEnhancer();

        // 6. Smooth Minimize / Maximize / Resize Layout & DataTable Recovery
        initViewportResizeRecovery();

        // 7. Desktop Golden Ratio UI/UX Settings Switcher
        initDesktopLayoutSettings();
    }

    function initDesktopLayoutSettings() {
        var KEY = 'kv_desktop_layout_v2';
        var allowed = ['wide', 'golden', 'compact'];
        var saved = 'wide';
        try {
            var raw = localStorage.getItem(KEY);
            if (raw && allowed.indexOf(raw) !== -1) saved = raw;
        } catch (e) {}

        function applyLayout(mode) {
            if (allowed.indexOf(mode) === -1) mode = 'wide';
            document.documentElement.setAttribute('data-desktop-layout', mode);
            try { localStorage.setItem(KEY, mode); } catch (e) {}
            document.querySelectorAll('.kv-dui-opt').forEach(function (btn) {
                btn.classList.toggle('is-active', btn.getAttribute('data-desktop-layout') === mode);
            });
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.dataTable) {
                setTimeout(function () {
                    try {
                        window.jQuery.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
                    } catch (e) {}
                }, 150);
            }
        }

        applyLayout(saved);

        if (window.jQuery) {
            window.jQuery(document).on('click', '.kv-dui-opt', function (e) {
                e.preventDefault();
                var mode = window.jQuery(this).attr('data-desktop-layout') || 'wide';
                applyLayout(mode);
            });
        }
    }

    function isZeroNumericString(val) {
        if (typeof val !== 'string') return false;
        var t = val.trim();
        return t === '0' || t === '0.00' || t === '0,00' || t === '0.0';
    }

    function isCandidateZeroInput(el) {
        if (!el || el.tagName !== 'INPUT') return false;
        if (el.readOnly || el.disabled || el.getAttribute('data-keep-zero') === '1') return false;
        var type = (el.type || 'text').toLowerCase();
        if (type === 'hidden' || type === 'checkbox' || type === 'radio' || type === 'date' || type === 'datetime-local' || type === 'email' || type === 'password' || type === 'file' || type === 'color' || type === 'search') {
            return false;
        }
        if (type === 'number') return true;
        var sig = ((el.name || '') + ' ' + (el.id || '') + ' ' + (el.className || '')).toLowerCase();
        return /(amount|rate|price|qty|quantity|discount|adjustment|total|salary|bonus|deduction|allowance|cost|stock|min_stock|unit_cost|biaya|harga|nominal|dp|tax|persen|comm|limit)/.test(sig);
    }

    function stripTrailingZeroDecimals(val) {
        if (typeof val !== 'string') return val;
        var t = val.trim();
        // Only strip exact 2-digit database decimal suffix (.00 or ,00), NEVER 3-digit thousand separator (.000)
        if (/^-?\d+\.00$/.test(t)) {
            return t.replace(/\.00$/, '');
        }
        if (/^-?\d+,00$/.test(t)) {
            return t.replace(/,00$/, '');
        }
        return val;
    }

    function normalizeZeroInputsIn(root) {
        var scope = root || document;
        var inputs = scope.querySelectorAll('input');
        for (var i = 0; i < inputs.length; i++) {
            var el = inputs[i];
            if (!isCandidateZeroInput(el)) continue;
            if (isZeroNumericString(el.value)) {
                if (!el.getAttribute('placeholder')) {
                    el.setAttribute('placeholder', '0');
                }
                el.setAttribute('data-kv-zero-ph', '1');
                el.value = '';
            } else if (el.value) {
                var cleaned = stripTrailingZeroDecimals(el.value);
                if (cleaned !== el.value) {
                    el.value = cleaned;
                }
            }
        }
    }

    function isMoneyDotCandidate(el) {
        if (!el || el.tagName !== 'INPUT') return false;
        if (el.readOnly || el.disabled || el.getAttribute('data-no-dot') === '1') return false;
        if (el.getAttribute('data-kv-money') === '1') return true;
        var type = (el.type || 'text').toLowerCase();
        if (type !== 'number' && type !== 'text') return false;
        var sig = ((el.name || '') + ' ' + (el.id || '') + ' ' + (el.className || '')).toLowerCase();
        // Exclude non-money counters, quantities, percentages, dates, phone numbers, document numbers, and stock counts
        if (/(qty|quantity|percent|persen|stock|days|hours|week|year|month|cycle|min_qty|max_qty|order|phone|whatsapp|wa_|zip|postal|invoice_number|estimate_number|proposal_number|number_format|taxrate)/.test(sig)) {
            return false;
        }
        if (el.name === 'number' || el.id === 'number') {
            return false;
        }
        return /(rate|amount|price|cost|salary|bonus|deduction|allowance|adjustment|discount_total|biaya|harga|nominal|overtime_pay|overtime_rate|advance|shipping_cost|shipping_fee|ongkir|tarif|gaji|tunjangan|potongan|kasbon|uang|total|subtotal|paid|dp_|fee|budget|balance|credit|debit|limit|value|tier_price|unit_price)/.test(sig);
    }

    function formatIndonesianDots(val, isRawDbValue) {
        if (typeof val !== 'string') val = String(val == null ? '' : val);
        var trimmed = val.trim();
        if (trimmed === '') return '';
        var isNeg = trimmed.charAt(0) === '-';
        var source = isRawDbValue ? stripTrailingZeroDecimals(trimmed) : trimmed;
        var digits = source.replace(/[^0-9]/g, '');
        if (digits === '' || /^0+$/.test(digits)) return '';
        digits = digits.replace(/^0+/, '');
        // Pure string grouping supports unlimited digits (ratusan, ribuan, jutaan, miliaran, triliunan, dst.)
        var formatted = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return (isNeg ? '-' : '') + formatted;
    }

    function unformatIndonesianDots(val) {
        if (typeof val !== 'string') val = String(val == null ? '' : val);
        var trimmed = val.trim();
        if (trimmed === '') return '';
        var isNeg = trimmed.charAt(0) === '-';
        var digits = trimmed.replace(/[^0-9]/g, '');
        if (digits === '') return '';
        return (isNeg ? '-' : '') + digits;
    }

    function stripMoneyDotsInForm(form) {
        if (!form || !form.querySelectorAll) return;
        var moneyEls = form.querySelectorAll('input[data-kv-money="1"]');
        for (var i = 0; i < moneyEls.length; i++) {
            var el = moneyEls[i];
            if (el.value) {
                el.value = unformatIndonesianDots(el.value);
            }
        }
    }

    function upgradeMoneyInputsIn(root) {
        var scope = root || document;
        if (!scope || !scope.querySelectorAll) return;
        var inputs = scope.querySelectorAll('input');
        for (var i = 0; i < inputs.length; i++) {
            var el = inputs[i];
            if (!isMoneyDotCandidate(el)) continue;
            if ((el.type || '').toLowerCase() === 'number') {
                el.setAttribute('type', 'text');
                el.setAttribute('inputmode', 'numeric');
            }
            el.removeAttribute('maxlength');
            el.setAttribute('data-kv-money', '1');
            if (!el.getAttribute('placeholder')) {
                el.setAttribute('placeholder', '0');
            }
            if (el.value && el.value.trim() !== '') {
                var isFirstUpgrade = (el.getAttribute('data-kv-money-init') !== '1');
                var fmt = formatIndonesianDots(el.value, isFirstUpgrade);
                el.setAttribute('data-kv-money-init', '1');
                if (fmt !== el.value) {
                    el.value = fmt;
                }
            } else {
                el.setAttribute('data-kv-money-init', '1');
            }
        }
    }

    function initZeroPlaceholderInputs() {
        normalizeZeroInputsIn(document);
        upgradeMoneyInputsIn(document);

        // Automatically upgrade any dynamically inserted money inputs (invoice rows, modals, AJAX panels)
        if (typeof MutationObserver !== 'undefined' && document.body) {
            var moTimer = null;
            var mo = new MutationObserver(function (mutations) {
                var hasAdded = false;
                for (var i = 0; i < mutations.length; i++) {
                    if (mutations[i].addedNodes && mutations[i].addedNodes.length > 0) {
                        hasAdded = true;
                        break;
                    }
                }
                if (hasAdded) {
                    clearTimeout(moTimer);
                    moTimer = setTimeout(function () {
                        normalizeZeroInputsIn(document);
                        upgradeMoneyInputsIn(document);
                    }, 40);
                }
            });
            mo.observe(document.body, { childList: true, subtree: true });
        }

        // Ensure programmatic form.submit() (e.g. Perfex invoice-form-submit) always strips thousand dots
        if (typeof HTMLFormElement !== 'undefined' && !HTMLFormElement.prototype.__kvMoneySubmitWrapped) {
            var origNativeSubmit = HTMLFormElement.prototype.submit;
            HTMLFormElement.prototype.submit = function () {
                stripMoneyDotsInForm(this);
                return origNativeSubmit.apply(this, arguments);
            };
            HTMLFormElement.prototype.__kvMoneySubmitWrapped = true;
        }

        // Strip trailing .00 / ,00 from live Perfex format_money() calculations (Subtotal, Total, Diskon, Item Amount)
        if (typeof window.format_money === 'function' && !window.format_money.__kvCleanWrapped) {
            var origFormatMoney = window.format_money;
            window.format_money = function (total, excludeSymbol) {
                var out = origFormatMoney(total, excludeSymbol);
                if (typeof out === 'string') {
                    out = out.replace(/([.,])00(?=\s|$|[^\d])/g, '');
                }
                return out;
            };
            window.format_money.__kvCleanWrapped = true;
        }
        if (window.accounting && window.accounting.settings && window.accounting.settings.currency) {
            window.accounting.settings.currency.precision = 0;
        }

        // Wrap Perfex get_item_preview_values() & add_item_to_table() so rate "30.000" is never parsed as 30.0
        if (typeof window.get_item_preview_values === 'function' && !window.get_item_preview_values.__kvDotWrapped) {
            var origGetPreview = window.get_item_preview_values;
            window.get_item_preview_values = function () {
                var res = origGetPreview.apply(this, arguments);
                if (res && typeof res.rate === 'string' && res.rate.indexOf('.') !== -1) {
                    res.rate = unformatIndonesianDots(res.rate);
                }
                return res;
            };
            window.get_item_preview_values.__kvDotWrapped = true;
        }

        if (typeof window.add_item_to_table === 'function' && !window.add_item_to_table.__kvDotWrapped) {
            var origAddItem = window.add_item_to_table;
            window.add_item_to_table = function (data, itemid, merge_invoice, bill_expense) {
                if (data && typeof data === 'object' && typeof data.rate === 'string' && data.rate.indexOf('.') !== -1) {
                    data.rate = unformatIndonesianDots(data.rate);
                }
                var out = origAddItem.apply(this, arguments);
                setTimeout(function () {
                    upgradeMoneyInputsIn(document);
                    if (typeof window.calculate_total === 'function') {
                        try { window.calculate_total(); } catch (e) {}
                    }
                }, 60);
                return out;
            };
            window.add_item_to_table.__kvDotWrapped = true;
        }

        // Wrap Perfex calculate_total() so formatted thousand-dot inputs (3.000.000) compute accurately
        if (typeof window.calculate_total === 'function' && !window.calculate_total.__kvDotWrapped) {
            var origCalcTotal = window.calculate_total;
            window.calculate_total = function () {
                var moneyEls = document.querySelectorAll('input[data-kv-money="1"], .table.items input[name*="[rate]"], input[name="rate"], input[name="adjustment"], input[name="discount_total"]');
                var saved = [];
                var seen = new Set();
                for (var i = 0; i < moneyEls.length; i++) {
                    var el = moneyEls[i];
                    if (seen.has(el)) continue;
                    seen.add(el);
                    saved.push([el, el.value]);
                    if (el.value && el.value.indexOf('.') !== -1) {
                        el.value = unformatIndonesianDots(el.value);
                    }
                }
                var res;
                try {
                    res = origCalcTotal.apply(this, arguments);
                } finally {
                    for (var j = 0; j < saved.length; j++) {
                        saved[j][0].value = saved[j][1];
                    }
                }
                return res;
            };
            window.calculate_total.__kvDotWrapped = true;
            setTimeout(function () { try { window.calculate_total(); } catch (e) {} }, 120);
        }

        // Live thousand-dot formatting on input (unlimited digits)
        document.addEventListener('input', function (e) {
            var el = e.target;
            if (!el || el.tagName !== 'INPUT') return;
            if (el.getAttribute('data-kv-money') !== '1' && isMoneyDotCandidate(el)) {
                upgradeMoneyInputsIn(el.parentNode || document);
            }
            if (el.getAttribute('data-kv-money') !== '1') return;
            var raw = el.value;
            var formatted = formatIndonesianDots(raw);
            if (formatted !== raw) {
                var endPos = el.selectionEnd || raw.length;
                var digitsBefore = raw.slice(0, endPos).replace(/[^0-9-]/g, '').length;
                el.value = formatted;
                var newPos = 0, seen = 0;
                for (var k = 0; k < formatted.length; k++) {
                    if (seen >= digitsBefore) break;
                    if (/[0-9-]/.test(formatted.charAt(k))) seen++;
                    newPos = k + 1;
                }
                try { el.setSelectionRange(newPos, newPos); } catch (err) {}
            }
        });

        // Strip thousand dots on form submit (capture phase) so PHP always receives clean numeric values
        document.addEventListener('submit', function (e) {
            stripMoneyDotsInForm(e.target);
        }, true);

        if (window.jQuery) {
            var $ = window.jQuery;
            $(document).on('shown.bs.modal', '.modal', function () {
                normalizeZeroInputsIn(this);
                upgradeMoneyInputsIn(this);
            });
            $(document).on('ajaxComplete', function () {
                setTimeout(function () {
                    normalizeZeroInputsIn(document);
                    upgradeMoneyInputsIn(document);
                }, 60);
            });
            // Also re-upgrade after Perfex adds an item row to Invoice/Estimate table
            $(document).on('click', '.main button.btn-info, .invoice-items-table button', function () {
                setTimeout(function () {
                    normalizeZeroInputsIn(document);
                    upgradeMoneyInputsIn(document);
                }, 120);
            });
            $(document).on('change blur', 'input', function () {
                if (this.getAttribute('data-kv-money') === '1') {
                    this.value = formatIndonesianDots(this.value);
                    return;
                }
                if (!isCandidateZeroInput(this)) return;
                if (this.value) {
                    var cleaned = stripTrailingZeroDecimals(this.value);
                    if (cleaned !== this.value) {
                        this.value = cleaned;
                    }
                }
            });
            $(document).on('focusin', 'input', function () {
                if (isMoneyDotCandidate(this) && this.getAttribute('data-kv-money') !== '1') {
                    upgradeMoneyInputsIn(this.parentNode || document);
                }
                if (!isCandidateZeroInput(this)) return;
                if (isZeroNumericString(this.value)) {
                    if (!this.getAttribute('placeholder')) {
                        this.setAttribute('placeholder', '0');
                    }
                    this.setAttribute('data-kv-zero-ph', '1');
                    this.value = '';
                } else if (this.getAttribute('data-kv-money') !== '1' && this.value) {
                    var cleaned = stripTrailingZeroDecimals(this.value);
                    if (cleaned !== this.value) {
                        this.value = cleaned;
                    }
                }
            });
            // Restore '0' right before submit only if input is still empty and was originally 0
            $(document).on('submit', 'form', function () {
                $(this).find('input[data-kv-zero-ph="1"]').each(function () {
                    if ((this.value || '').trim() === '') {
                        this.value = '0';
                    }
                });
            });
        }
    }

    function bindDraggableRows(tableEl) {
        if (!tableEl || tableEl.classList.contains('kv-no-drag')) return;
        var tbody = tableEl.querySelector('tbody');
        if (!tbody) return;
        var rows = tbody.querySelectorAll('tr');
        for (var i = 0; i < rows.length; i++) {
            var tr = rows[i];
            if (tr.querySelector('.dataTables_empty') || tr.classList.contains('kv-no-drag')) continue;
            tr.setAttribute('draggable', 'true');
            tr.classList.add('kv-draggable-row');
        }
    }

    function initUniversalTableDragDrop() {
        if (!window.jQuery) return;
        var $ = window.jQuery;

        function scanAllTables() {
            document.querySelectorAll('table.dataTable, .table-responsive table.table, table.table').forEach(bindDraggableRows);
        }
        scanAllTables();
        $(document).on('draw.dt init.dt', function (e, settings) {
            if (settings && settings.nTable) {
                bindDraggableRows(settings.nTable);
            } else {
                scanAllTables();
            }
        });

        var dragSrcRow = null;
        var dragSrcTbody = null;

        document.addEventListener('dragstart', function (e) {
            var tr = e.target && e.target.closest ? e.target.closest('tr.kv-draggable-row') : null;
            if (!tr) return;
            // Do not hijack drag if user started on interactive control
            if (e.target.closest('input, textarea, select, button, a, .onoffswitch')) {
                e.preventDefault();
                return;
            }
            dragSrcRow = tr;
            dragSrcTbody = tr.parentNode;
            tr.classList.add('kv-row-dragging');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                try { e.dataTransfer.setData('text/plain', 'kv-row'); } catch (err) {}
            }
        });

        document.addEventListener('dragover', function (e) {
            if (!dragSrcRow || !dragSrcTbody) return;
            var tr = e.target && e.target.closest ? e.target.closest('tr.kv-draggable-row') : null;
            if (!tr || tr === dragSrcRow || tr.parentNode !== dragSrcTbody) return;
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
            dragSrcTbody.querySelectorAll('tr.kv-row-drop-above, tr.kv-row-drop-below').forEach(function (r) {
                r.classList.remove('kv-row-drop-above', 'kv-row-drop-below');
            });
            var rect = tr.getBoundingClientRect();
            var isAfter = (e.clientY - rect.top) > (rect.height / 2);
            tr.classList.add(isAfter ? 'kv-row-drop-below' : 'kv-row-drop-above');
        });

        document.addEventListener('drop', function (e) {
            if (!dragSrcRow || !dragSrcTbody) return;
            var tr = e.target && e.target.closest ? e.target.closest('tr.kv-draggable-row') : null;
            if (!tr || tr === dragSrcRow || tr.parentNode !== dragSrcTbody) return;
            e.preventDefault();
            var rect = tr.getBoundingClientRect();
            var isAfter = (e.clientY - rect.top) > (rect.height / 2);
            if (isAfter) {
                dragSrcTbody.insertBefore(dragSrcRow, tr.nextSibling);
            } else {
                dragSrcTbody.insertBefore(dragSrcRow, tr);
            }
        });

        document.addEventListener('dragend', function () {
            if (dragSrcRow) dragSrcRow.classList.remove('kv-row-dragging');
            document.querySelectorAll('tr.kv-row-drop-above, tr.kv-row-drop-below').forEach(function (r) {
                r.classList.remove('kv-row-drop-above', 'kv-row-drop-below');
            });
            dragSrcRow = null;
            dragSrcTbody = null;
        });

        // Horizontal drag-to-scroll on table headers / scroll containers
        var scrollDrag = null;
        document.addEventListener('mousedown', function (e) {
            if (e.button !== 0) return;
            var head = e.target && e.target.closest ? e.target.closest('.table-responsive thead, .dataTables_wrapper thead') : null;
            if (!head) return;
            var scroller = head.closest('.table-responsive, .dataTables_scrollBody, .dataTables_wrapper');
            if (!scroller || scroller.scrollWidth <= scroller.clientWidth) return;
            scrollDrag = { el: scroller, startX: e.pageX, startLeft: scroller.scrollLeft, moved: false };
        });
        document.addEventListener('mousemove', function (e) {
            if (!scrollDrag) return;
            var dx = e.pageX - scrollDrag.startX;
            if (Math.abs(dx) > 5) {
                scrollDrag.moved = true;
                scrollDrag.el.scrollLeft = scrollDrag.startLeft - dx;
            }
        });
        document.addEventListener('mouseup', function () {
            scrollDrag = null;
        });
    }

    function initNotificationsEnhancer() {
        if (!window.jQuery) return;
        var $ = window.jQuery;

        function updateUnreadBadges(newCount) {
            var cnt = Math.max(0, parseInt(newCount, 10) || 0);
            $('.notifications-wrapper .kv-notif-menu').attr('data-total-unread', cnt);
            if (cnt === 0) {
                $('.icon-notifications').remove();
                $('.kv-notif-badge').remove();
            } else {
                $('.icon-notifications').text(cnt);
                $('.kv-notif-badge').text(cnt + ' baru');
            }
        }

        // Ensure "Tandai semua dibaca" always updates UI immediately and calls Perfex endpoint
        $(document).on('click', '.kv-notif-mark-all', function (e) {
            e.preventDefault();
            e.stopPropagation();
            $('.kv-notif-item.is-unread').removeClass('is-unread');
            $('.kv-notif-dot').remove();
            updateUnreadBadges(0);
            if (typeof admin_url !== 'undefined') {
                $.get(admin_url + 'misc/mark_all_notifications_as_read_inline').fail(function () {
                    $.post(admin_url + 'misc/mark_all_notifications_as_read_inline');
                });
            }
        });

        // Individual notification mark-as-read dot
        $(document).on('click', '.kv-notif-dot', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var $item = $(this).closest('.kv-notif-item');
            var nid = $item.attr('data-notification-id');
            $item.removeClass('is-unread');
            $(this).remove();
            var remaining = $('.kv-notif-item.is-unread').length;
            updateUnreadBadges(remaining);
            if (nid && typeof admin_url !== 'undefined') {
                $.get(admin_url + 'misc/set_notification_read_inline/' + nid);
            }
        });

        // Clicking a notification link marks it read cleanly before navigation
        $(document).on('click', '.kv-notif-link', function () {
            var $item = $(this).closest('.kv-notif-item');
            if ($item.hasClass('is-unread')) {
                var nid = $item.attr('data-notification-id');
                $item.removeClass('is-unread');
                if (nid && typeof admin_url !== 'undefined') {
                    if (navigator.sendBeacon) {
                        navigator.sendBeacon(admin_url + 'misc/set_notification_read_inline/' + nid);
                    } else {
                        $.get(admin_url + 'misc/set_notification_read_inline/' + nid);
                    }
                }
            }
        });
    }

    function initViewportResizeRecovery() {
        var lastIsMobile = window.innerWidth <= 991;
        var resizeTimer = null;

        function recalcLayoutAndTables() {
            var isMobile = window.innerWidth <= 991;
            if (isMobile !== lastIsMobile) {
                lastIsMobile = isMobile;
                document.body.classList.remove('show-sidebar', 'hide-sidebar');
                if (!isMobile) {
                    var menu = document.getElementById('menu');
                    if (menu) menu.style.removeProperty('transform');
                }
            }
            if (window.jQuery && window.jQuery.fn && window.jQuery.fn.dataTable) {
                try {
                    var tables = window.jQuery.fn.dataTable.tables({ visible: true, api: true });
                    if (tables && tables.columns) {
                        tables.columns.adjust();
                        if (tables.responsive && typeof tables.responsive.recalc === 'function') {
                            tables.responsive.recalc();
                        }
                    }
                } catch (e) {}
            }
        }

        window.addEventListener('resize', function () {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(recalcLayoutAndTables, 130);
        });

        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') {
                setTimeout(recalcLayoutAndTables, 120);
            }
        });

        window.addEventListener('focus', function () {
            setTimeout(recalcLayoutAndTables, 120);
        });

        if (window.jQuery) {
            window.jQuery(document).on('click', '.hide-menu, .toggle-small-view, .toggle_view a', function () {
                setTimeout(recalcLayoutAndTables, 260);
            });
        }

        // Allow Bootstrap 3 modals to interact cleanly with .xdsoft_datetimepicker popups on <body>
        if (window.jQuery && window.jQuery.fn && window.jQuery.fn.modal && window.jQuery.fn.modal.Constructor) {
            var _origEnforceFocus = window.jQuery.fn.modal.Constructor.prototype.enforceFocus;
            if (_origEnforceFocus && !_origEnforceFocus._kvPatched) {
                window.jQuery.fn.modal.Constructor.prototype.enforceFocus = function () {
                    var modalThis = this;
                    window.jQuery(document)
                        .off('focusin.bs.modal')
                        .on('focusin.bs.modal', function (e) {
                            if (
                                document !== e.target &&
                                modalThis.$element[0] !== e.target &&
                                !modalThis.$element.has(e.target).length &&
                                !window.jQuery(e.target).closest('.xdsoft_datetimepicker').length
                            ) {
                                modalThis.$element.trigger('focus');
                            }
                        });
                };
                window.jQuery.fn.modal.Constructor.prototype.enforceFocus._kvPatched = true;
            }
        }

        // Unify all native <input type="date"> into the exact same sleek .form-control.datepicker
        // (xdsoft_datetimepicker + .input-group.date calendar icon) used on the Invoice form.
        function kvUpgradeDatePickers(scope) {
            if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.datetimepicker) return;
            var $ = window.jQuery;
            var $root = scope ? $(scope) : $(document);
            $root.find('input[type="date"], input.datepicker').each(function () {
                var $inp = $(this);
                var isNativeDate = (String($inp.attr('type') || '').toLowerCase() === 'date');
                if (!isNativeDate && $inp.data('kvDpModalReady')) return;
                if (isNativeDate && $inp.data('kvDpUpgraded')) return;

                if (isNativeDate) {
                    $inp.data('kvDpUpgraded', true);
                    var curVal = $inp.val() || $inp.attr('value') || '';
                    try { this.type = 'text'; } catch (e) { $inp.attr('type', 'text'); }
                    $inp.addClass('form-control datepicker');
                    $inp.attr('autocomplete', 'off');
                    if (!$inp.attr('placeholder')) $inp.attr('placeholder', 'YYYY-MM-DD');
                    if (curVal) $inp.val(curVal);

                    if (!$inp.parent().hasClass('input-group')) {
                        $inp.wrap('<div class="input-group date"></div>');
                        var $addon = $('<div class="input-group-addon"><i class="fa-regular fa-calendar calendar-icon" aria-hidden="true"></i></div>');
                        $inp.after($addon);
                        $addon.on('click', function (ev) {
                            ev.preventDefault();
                            ev.stopPropagation();
                            $inp.trigger('focus').datetimepicker('show');
                        });
                    }

                    try {
                        $inp.datetimepicker({
                            format: 'Y-m-d',
                            timepicker: false,
                            scrollInput: false,
                            scrollMonth: false,
                            closeOnDateSelect: true,
                            dayOfWeekStart: 1,
                            lazyInit: false,
                            onShow: function () {
                                var v = $inp.val();
                                if (v && /^\d{4}-\d{2}-\d{2}$/.test(v)) {
                                    this.setOptions({ value: v });
                                }
                            }
                        });
                    } catch (e) {}
                }
                $inp.data('kvDpModalReady', true);
            });
        }
        kvUpgradeDatePickers(document);
        if (window.jQuery) {
            window.jQuery(document).on('shown.bs.modal', '.modal', function () {
                kvUpgradeDatePickers(this);
            });
            window.jQuery(document).on('hide.bs.modal', '.modal', function () {
                window.jQuery('.xdsoft_datetimepicker').hide();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAyasaShell);
    } else {
        initAyasaShell();
    }
})();
