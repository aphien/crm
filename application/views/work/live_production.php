<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo html_escape($title); ?></title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?php echo base_url('modules/kv_suite/assets/icons/favicon-32.png?v=' . $assets_ver); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?php echo base_url('modules/kv_suite/assets/vendor/fontawesome/css/all.min.css?v=6.7.2'); ?>" rel="stylesheet">
    <link href="<?php echo base_url('modules/kv_suite/assets/vendor/fontawesome/css/v4-shims.min.css?v=6.7.2'); ?>" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #F2F2F7;
            color: #0F172A;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }
        .kv-work-header {
            background: #071A3F;
            color: #FFFFFF;
            padding: 16px 24px;
            box-shadow: 0 4px 18px rgba(7, 26, 63, 0.16);
        }
        .kv-work-header-in {
            max-width: 1360px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .kv-work-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .kv-work-brand img {
            height: 38px;
            width: auto;
            max-width: 140px;
            object-fit: contain;
            background: #FFFFFF;
            padding: 4px 8px;
            border-radius: 10px;
        }
        .kv-work-brand h1 {
            margin: 0;
            font-size: 19px;
            font-weight: 800;
            line-height: 1.2;
        }
        .kv-work-brand p {
            margin: 2px 0 0;
            font-size: 12.5px;
            color: #CBD5E1;
        }
        .kv-work-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .kv-work-live-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.10);
            border: 1px solid rgba(255, 255, 255, 0.18);
            font-size: 12px;
            font-weight: 600;
            color: #E2E8F0;
        }
        .kv-work-live-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #10B981;
            display: inline-block;
        }
        .kv-work-btn {
            height: 38px;
            padding: 0 14px;
            border-radius: 11px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.10);
            color: #FFFFFF;
            font-size: 12.5px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            cursor: pointer;
        }
        .kv-work-btn:hover { background: rgba(255, 255, 255, 0.18); }
        .kv-work-btn-primary {
            background: #2563EB;
            border-color: #2563EB;
        }
        .kv-work-btn-primary:hover { background: #1D4ED8; }

        .kv-work-main {
            max-width: 1360px;
            margin: 20px auto 36px;
            padding: 0 20px;
        }

        /* Stage Summary Tiles */
        .kv-stage-strip {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 18px;
        }
        .kv-stage-tile {
            background: #FFFFFF;
            border: 1.5px solid #E2E8F0;
            border-radius: 14px;
            padding: 12px 13px;
            text-align: left;
            cursor: pointer;
            transition: border-color .15s ease, transform .12s ease, box-shadow .15s ease;
        }
        .kv-stage-tile:hover {
            border-color: #93C5FD;
            transform: translateY(-1px);
        }
        .kv-stage-tile.is-active {
            border-color: #2563EB;
            background: #EFF6FF;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
        }
        .kv-stage-tile-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 6px;
        }
        .kv-stage-ic {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            font-size: 12px;
        }
        .kv-stage-num {
            font-size: 20px;
            font-weight: 800;
            color: #071A3F;
        }
        .kv-stage-name {
            font-size: 11.5px;
            font-weight: 700;
            color: #475569;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Toolbar */
        .kv-work-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 12px 16px;
            margin-bottom: 18px;
        }
        .kv-work-search-wrap {
            position: relative;
            flex: 1 1 320px;
            max-width: 460px;
        }
        .kv-work-search-wrap i {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            color: #64748B;
            font-size: 14px;
        }
        .kv-work-search {
            width: 100%;
            height: 42px;
            padding: 0 14px 0 38px;
            border: 1.5px solid #CBD5E1;
            border-radius: 12px;
            font-size: 13.5px;
            font-family: inherit;
            background: #F8FAFC;
            color: #0F172A;
        }
        .kv-work-search:focus {
            outline: none;
            background: #FFFFFF;
            border-color: #2563EB;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
        }
        .kv-work-controls {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .kv-work-toggle {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            user-select: none;
        }
        .kv-view-switch {
            display: inline-flex;
            background: #F1F5F9;
            padding: 3px;
            border-radius: 10px;
            gap: 3px;
        }
        .kv-view-switch button {
            height: 34px;
            padding: 0 12px;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .kv-view-switch button.is-active {
            background: #071A3F;
            color: #FFFFFF;
        }

        /* Grid Cards */
        .kv-jobs-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
        }
        .kv-jobs-grid.is-list {
            grid-template-columns: 1fr;
        }
        .kv-job-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 16px;
            padding: 16px 18px;
            box-shadow: 0 2px 10px rgba(7, 26, 63, 0.04);
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .kv-job-card.prio-urgent { border-color: #F59E0B; }
        .kv-job-card.prio-express { border-color: #DC2626; }
        .kv-job-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
        }
        .kv-job-code {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            font-weight: 800;
            color: #071A3F;
        }
        .kv-job-inv {
            font-size: 11.5px;
            font-weight: 600;
            color: #64748B;
        }
        .kv-prio-pill {
            font-size: 10.5px;
            font-weight: 800;
            padding: 3px 8px;
            border-radius: 999px;
            text-transform: uppercase;
        }
        .kv-prio-express { background: #FEF2F2; color: #B91C1C; border: 1px solid #FECACA; }
        .kv-prio-urgent { background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A; }
        .kv-job-title {
            font-size: 15px;
            font-weight: 700;
            color: #0F172A;
            line-height: 1.35;
        }
        .kv-job-meta {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 12.5px;
            color: #475569;
        }
        .kv-stage-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 700;
            color: #FFFFFF;
        }
        .kv-prog-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 11.5px;
            font-weight: 700;
            color: #475569;
        }
        .kv-prog-bar {
            height: 7px;
            border-radius: 999px;
            background: #E2E8F0;
            overflow: hidden;
            margin-top: 5px;
        }
        .kv-prog-bar > span {
            display: block;
            height: 100%;
            border-radius: 999px;
            transition: width .3s ease;
        }
        .kv-job-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            flex-wrap: wrap;
            padding-top: 10px;
            border-top: 1px solid #F1F5F9;
            font-size: 11.5px;
            color: #64748B;
        }
        .kv-dl-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            border-radius: 8px;
            background: #F1F5F9;
            color: #334155;
            font-weight: 700;
        }
        .kv-dl-pill.is-late { background: #FEF2F2; color: #B91C1C; }
        .kv-dl-pill.is-near { background: #FFFBEB; color: #B45309; }
        .kv-ship-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 8px;
            border-radius: 8px;
            background: #ECFDF5;
            color: #047857;
            font-weight: 700;
        }
        .kv-work-thumb {
            position: relative;
            width: 100%;
            aspect-ratio: 1 / 1;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #E2E8F0;
            background: #F8FAFC;
            cursor: pointer;
        }
        .kv-work-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.2s ease;
        }
        .kv-work-thumb:hover img { transform: scale(1.03); }
        .kv-work-thumb-tag {
            position: absolute;
            right: 8px;
            bottom: 8px;
            background: rgba(7, 26, 63, 0.84);
            color: #FFFFFF;
            font-size: 11px;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 8px;
        }
        .kv-work-modal {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.72);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 18px;
            z-index: 2000;
        }
        .kv-work-modal.is-open { display: flex; }
        .kv-work-modal-box {
            background: #FFFFFF;
            border-radius: 18px;
            max-width: 780px;
            width: 100%;
            overflow: hidden;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.35);
        }
        .kv-work-modal-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 18px;
            border-bottom: 1px solid #E2E8F0;
            font-weight: 800;
            color: #071A3F;
        }
        .kv-work-modal-close {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            border: 1px solid #E2E8F0;
            background: #F8FAFC;
            color: #0F172A;
            font-size: 16px;
            cursor: pointer;
        }
        .kv-work-modal-body {
            padding: 16px;
            text-align: center;
            background: #F8FAFC;
        }
        .kv-work-modal-body img {
            max-width: 100%;
            max-height: 74vh;
            border-radius: 12px;
        }

        .kv-empty-state {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 18px;
            padding: 42px 20px;
            text-align: center;
            color: #64748B;
        }
        .kv-empty-state i {
            font-size: 32px;
            color: #94A3B8;
            margin-bottom: 10px;
        }
        .kv-empty-state h3 {
            margin: 0 0 6px;
            font-size: 16px;
            color: #0F172A;
        }

        @media (max-width: 1140px) {
            .kv-stage-strip { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .kv-jobs-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 768px) {
            .kv-work-header { padding: 14px 14px; }
            .kv-work-main { padding: 0 12px; margin-top: 14px; }
            .kv-stage-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
            .kv-jobs-grid { grid-template-columns: 1fr; }
            .kv-work-brand h1 { font-size: 16.5px; }
            .kv-work-actions { width: 100%; justify-content: space-between; }
            .kv-work-search-wrap { max-width: 100%; }
        }
    </style>
</head>
<body>
    <header class="kv-work-header">
        <div class="kv-work-header-in">
            <div class="kv-work-brand">
                <img src="<?php echo html_escape($logo_url); ?>" alt="<?php echo html_escape($company_name); ?>">
                <div>
                    <h1>Live Produksi Workshop</h1>
                    <p><?php echo html_escape($company_name); ?> &bull; Monitor Progress Pesanan Berlangsung</p>
                </div>
            </div>
            <div class="kv-work-actions">
                <span class="kv-work-live-pill" id="kvLiveBadge">
                    <span class="kv-work-live-dot" aria-hidden="true"></span>
                    <span>Live &bull; Update <strong id="kvLastUpdated"><?php echo html_escape($initial_data['updated_at']); ?></strong></span>
                </span>
                <button type="button" id="kvRefreshWorkBtn" class="kv-work-btn">
                    <i class="fa-solid fa-rotate" aria-hidden="true"></i> Refresh
                </button>
                <a href="<?php echo site_url('authentication/login'); ?>" class="kv-work-btn kv-work-btn-primary">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Lacak Pesanan
                </a>
            </div>
        </div>
    </header>

    <main class="kv-work-main">
        <!-- Stage Summary Filter Strip -->
        <section class="kv-stage-strip" aria-label="Ringkasan Tahap Produksi">
            <button type="button" class="kv-stage-tile is-active" data-stage="">
                <div class="kv-stage-tile-top">
                    <span class="kv-stage-ic" style="background:#071A3F;"><i class="fa-solid fa-layer-group"></i></span>
                    <span class="kv-stage-num" id="kvCountActive"><?php echo (int) $initial_data['active_total']; ?></span>
                </div>
                <div class="kv-stage-name">Sedang Berlangsung</div>
            </button>
            <?php foreach ($stages as $sk => $sm): ?>
            <button type="button" class="kv-stage-tile" data-stage="<?php echo html_escape($sk); ?>">
                <div class="kv-stage-tile-top">
                    <span class="kv-stage-ic" style="background:<?php echo html_escape($sm['color']); ?>;"><i class="fa <?php echo html_escape($sm['icon']); ?>"></i></span>
                    <span class="kv-stage-num" data-stage-count="<?php echo html_escape($sk); ?>"><?php echo (int) ($initial_data['counts'][$sk] ?? 0); ?></span>
                </div>
                <div class="kv-stage-name"><?php echo html_escape($sm['label']); ?></div>
            </button>
            <?php endforeach; ?>
        </section>

        <!-- Search & View Controls -->
        <section class="kv-work-toolbar" aria-label="Pencarian Live Produksi">
            <div class="kv-work-search-wrap">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <label for="kvWorkSearchInput" class="sr-only">Cari SPK, Invoice, Klien, atau Produk</label>
                <input type="search" id="kvWorkSearchInput" class="kv-work-search" placeholder="Cari No. SPK, No. Invoice, nama klien, atau produk..." autocomplete="off">
            </div>
            <div class="kv-work-controls">
                <label class="kv-work-toggle">
                    <input type="checkbox" id="kvShowDoneToggle"> Tampilkan Selesai
                </label>
                <label class="kv-work-toggle">
                    <input type="checkbox" id="kvAutoRefreshToggle" checked> Auto-refresh 30 dtk
                </label>
                <div class="kv-view-switch" role="group" aria-label="Mode Tampilan">
                    <button type="button" class="is-active" data-view="grid"><i class="fa-solid fa-grip"></i> Kartu</button>
                    <button type="button" data-view="list"><i class="fa-solid fa-list"></i> Daftar</button>
                </div>
            </div>
        </section>

        <!-- Live Production Container -->
        <section id="kvWorkContainer" aria-live="polite"></section>
    </main>

    <div id="kvWorkLightbox" class="kv-work-modal" role="dialog" aria-modal="true" aria-label="Pratinjau Gambar Desain">
        <div class="kv-work-modal-box">
            <div class="kv-work-modal-head">
                <span id="kvWorkLightboxTitle">Pratinjau Desain</span>
                <button type="button" id="kvWorkLightboxClose" class="kv-work-modal-close" aria-label="Tutup">&times;</button>
            </div>
            <div class="kv-work-modal-body">
                <img id="kvWorkLightboxImg" src="" alt="Gambar Desain Produksi" />
            </div>
        </div>
    </div>

    <script>
    (function() {
        var feedUrl = <?php echo json_encode(site_url('work/feed')); ?>;
        var initial = <?php echo json_encode($initial_data); ?>;
        var activeStage = '';
        var viewMode = 'grid';
        var searchTimer = null;
        var autoTimer = null;

        var container = document.getElementById('kvWorkContainer');
        var searchInput = document.getElementById('kvWorkSearchInput');
        var showDoneCb = document.getElementById('kvShowDoneToggle');
        var autoRefreshCb = document.getElementById('kvAutoRefreshToggle');
        var refreshBtn = document.getElementById('kvRefreshWorkBtn');
        var lastUpdatedEl = document.getElementById('kvLastUpdated');

        function esc(s) {
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }

        function render(payload) {
            if (payload.updated_at && lastUpdatedEl) {
                lastUpdatedEl.textContent = payload.updated_at;
            }
            var activeCountEl = document.getElementById('kvCountActive');
            if (activeCountEl && typeof payload.active_total !== 'undefined') {
                activeCountEl.textContent = payload.active_total;
            }
            if (payload.counts) {
                Object.keys(payload.counts).forEach(function(k) {
                    var el = document.querySelector('[data-stage-count="' + k + '"]');
                    if (el) el.textContent = payload.counts[k];
                });
            }

            var jobs = payload.jobs || [];
            if (jobs.length === 0) {
                container.innerHTML = '<div class="kv-empty-state">' +
                    '<i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>' +
                    '<h3>Belum ada pekerjaan produksi yang ditampilkan</h3>' +
                    '<p>Data akan otomatis tampil saat SPK baru masuk atau ubah filter pencarian di atas.</p>' +
                '</div>';
                return;
            }

            var html = '<div class="kv-jobs-grid' + (viewMode === 'list' ? ' is-list' : '') + '">';
            jobs.forEach(function(j) {
                var prioHtml = '';
                if (j.priority === 'express') {
                    prioHtml = '<span class="kv-prio-pill kv-prio-express">Express</span>';
                } else if (j.priority === 'urgent') {
                    prioHtml = '<span class="kv-prio-pill kv-prio-urgent">Urgent</span>';
                }
                var dlCls = j.is_late ? ' is-late' : (j.is_near ? ' is-near' : '');
                var shipHtml = '';
                if (j.shipment_courier) {
                    shipHtml = '<span class="kv-ship-pill"><i class="fa-solid fa-truck-fast"></i> ' + esc(j.shipment_courier) + (j.tracking_number ? ' (' + esc(j.tracking_number) + ')' : ' - ' + esc(j.shipment_status)) + '</span>';
                }

                html += '<article class="kv-job-card prio-' + esc(j.priority) + '">';
                html += '<div class="kv-job-top">';
                html += '<div><span class="kv-job-code"><i class="fa-solid fa-clipboard-list"></i> ' + esc(j.spk_number) + '</span>' +
                        (j.invoice_number ? ' <span class="kv-job-inv">&bull; ' + esc(j.invoice_number) + '</span>' : '') + '</div>';
                html += '<div style="display:flex;align-items:center;gap:6px;">' + prioHtml +
                        '<span class="kv-stage-badge" style="background:' + esc(j.stage_color) + ';"><i class="fa ' + esc(j.stage_icon) + '"></i> ' + esc(j.stage_label) + '</span></div>';
                html += '</div>';

                html += '<div class="kv-job-title">' + esc(j.title) + '</div>';
                if (j.is_design_image && j.design_url) {
                    html += '<div class="kv-work-thumb" data-src="' + esc(j.design_url) + '" data-title="' + esc(j.spk_number + ' - ' + j.title) + '" title="Klik untuk perbesar gambar desain">' +
                        '<img src="' + esc(j.design_url) + '" alt="Desain ' + esc(j.spk_number) + '" loading="lazy" />' +
                        '<span class="kv-work-thumb-tag"><i class="fa-solid fa-magnifying-glass-plus"></i> Desain</span>' +
                    '</div>';
                }
                html += '<div class="kv-job-meta">' +
                    '<span><i class="fa-solid fa-user"></i> ' + esc(j.client_name) + '</span>' +
                    '<span><i class="fa-solid fa-cubes"></i> Qty: <strong>' + esc(j.qty) + '</strong></span>' +
                '</div>';

                html += '<div>' +
                    '<div class="kv-prog-row"><span>Progress Produksi</span><span>' + parseInt(j.percent, 10) + '%</span></div>' +
                    '<div class="kv-prog-bar"><span style="width:' + parseInt(j.percent, 10) + '%;background:' + esc(j.stage_color) + ';"></span></div>' +
                '</div>';

                html += '<div class="kv-job-foot">';
                html += '<span class="kv-dl-pill' + dlCls + '"><i class="fa-regular fa-calendar"></i> Target: ' + esc(j.deadline_fmt) + (j.is_late ? ' (Lewat Target)' : '') + '</span>';
                html += shipHtml || '<span>Update: ' + esc(j.updated_fmt) + '</span>';
                html += '</div>';
                html += '</article>';
            });
            html += '</div>';
            container.innerHTML = html;
        }

        function fetchFeed() {
            var q = (searchInput.value || '').trim();
            var inc = showDoneCb.checked || activeStage === 'completed' ? '1' : '0';
            var url = feedUrl + '?q=' + encodeURIComponent(q) + '&stage=' + encodeURIComponent(activeStage) + '&include_completed=' + inc;
            refreshBtn.disabled = true;
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    refreshBtn.disabled = false;
                    if (data && data.success) {
                        initial = data;
                        render(data);
                    }
                })
                .catch(function() {
                    refreshBtn.disabled = false;
                });
        }

        document.querySelectorAll('.kv-stage-tile').forEach(function(tile) {
            tile.addEventListener('click', function() {
                document.querySelectorAll('.kv-stage-tile').forEach(function(t) { t.classList.remove('is-active'); });
                tile.classList.add('is-active');
                activeStage = tile.getAttribute('data-stage') || '';
                fetchFeed();
            });
        });

        document.querySelectorAll('.kv-view-switch button').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.kv-view-switch button').forEach(function(b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                viewMode = btn.getAttribute('data-view') || 'grid';
                render(initial);
            });
        });

        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(fetchFeed, 200);
        });
        showDoneCb.addEventListener('change', fetchFeed);
        refreshBtn.addEventListener('click', fetchFeed);

        function setupAutoRefresh() {
            if (autoTimer) clearInterval(autoTimer);
            if (autoRefreshCb.checked) {
                autoTimer = setInterval(fetchFeed, 30000);
            }
        }
        autoRefreshCb.addEventListener('change', setupAutoRefresh);

        // Lightbox modal for design image preview
        var lb = document.getElementById('kvWorkLightbox');
        var lbImg = document.getElementById('kvWorkLightboxImg');
        var lbTitle = document.getElementById('kvWorkLightboxTitle');
        var lbClose = document.getElementById('kvWorkLightboxClose');
        container.addEventListener('click', function(e) {
            var thumb = e.target.closest('.kv-work-thumb');
            if (!thumb || !lb) return;
            lbImg.src = thumb.getAttribute('data-src') || '';
            lbTitle.textContent = thumb.getAttribute('data-title') || 'Pratinjau Desain';
            lb.classList.add('is-open');
        });
        if (lbClose) lbClose.addEventListener('click', function() { lb.classList.remove('is-open'); });
        if (lb) lb.addEventListener('click', function(e) { if (e.target === lb) lb.classList.remove('is-open'); });
        document.addEventListener('keydown', function(e) { if (e.key === 'Escape' && lb) lb.classList.remove('is-open'); });

        // Initial render filters out completed by default unless checked
        var initActiveJobs = (initial.jobs || []).filter(function(j) { return j.stage !== 'completed'; });
        render(Object.assign({}, initial, { jobs: initActiveJobs }));
        setupAutoRefresh();
    })();
    </script>
</body>
</html>
