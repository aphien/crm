<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Karya Veteran CRM Suite
Description: Suite operasional & tema Ayasa Light/Dark untuk Karya Veteran: Beranda Analitik, WhatsApp & Tagihan DP, Produksi & SPK, Pengiriman & Resi, Katalog Grosir, Penawaran & Follow-up.
Version: 8.0.2
Requires at least: 2.9.*
*/

define('KV_SUITE_MODULE_NAME', 'kv_suite');
define('KV_SUITE_ASSETS_VER', '8.0.2');

// Global backend safeguard: normalize Indonesian thousand-dot money strings (e.g. "3.000.000" -> "3000000")
// on known money POST fields so all forms, AJAX calls, invoices, payments, expenses & payroll save exact amounts.
if (!empty($_POST) && is_array($_POST)) {
    $kvMoneyKeys = [
        'rate', 'amount', 'adjustment', 'discount_total', 'subtotal', 'total',
        'unit_cost', 'sell_price', 'purchase_cost', 'base_salary',
        'allowance_position', 'allowance_transport', 'allowance_meal',
        'overtime_rate', 'overtime_pay', 'bonus_production', 'other_allowance',
        'deduction_absent', 'deduction_advance', 'deduction_bpjs_kes',
        'deduction_bpjs_tk', 'deduction_tax', 'deduction_other',
        'shipping_cost', 'price', 'tier_price', 'unit_price',
    ];
    $kvSanitizeMoney = function (&$arr) use (&$kvSanitizeMoney, $kvMoneyKeys) {
        foreach ($arr as $k => &$v) {
            if (is_array($v)) {
                $kvSanitizeMoney($v);
            } elseif (is_string($v) && in_array((string) $k, $kvMoneyKeys, true)) {
                $t = trim($v);
                if (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $t)) {
                    $v = str_replace('.', '', $t);
                }
            }
        }
        unset($v);
    };
    $kvSanitizeMoney($_POST);
}

$CI = &get_instance();
if (isset($CI->db)) {
    @$CI->db->query("SET SESSION sql_mode = ''");
}
$CI->load->helper(KV_SUITE_MODULE_NAME . '/kv_suite');

register_activation_hook(KV_SUITE_MODULE_NAME, 'kv_suite_activation_hook');

hooks()->add_action('admin_init', 'kv_suite_init_menu_items', 99);
hooks()->add_filter('sidebar_menu_items', 'kv_suite_streamline_sidebar_menu', 99);
hooks()->add_filter('setup_menu_items', 'kv_suite_streamline_setup_menu', 99);
hooks()->add_filter('staff_permissions', 'kv_suite_sync_staff_permissions', 99);
hooks()->add_filter('settings_tabs', 'kv_suite_streamline_settings_tabs', 99);
hooks()->add_filter('customer_profile_tabs', 'kv_suite_streamline_customer_tabs', 99);
hooks()->add_action('after_invoice_preview_template_rendered', 'kv_suite_render_invoice_panel');
hooks()->add_filter('get_dashboard_widgets', 'kv_suite_add_dashboard_widget');

// Auto-update SPK stage to 'completed' (Selesai) when linked invoice is PAID
hooks()->add_action('invoice_status_changed', 'kv_suite_auto_complete_spk_on_invoice_paid', 20);
hooks()->add_action('after_payment_added', 'kv_suite_auto_complete_spk_on_payment_added', 20);
hooks()->add_action('after_payment_updated', 'kv_suite_auto_complete_spk_on_payment_updated', 20);
hooks()->add_action('after_invoice_updated', 'kv_suite_auto_complete_spk_on_invoice_updated', 20);

// Ayasa Light & Dark UI + App Icons + PWA Manifest hooks
hooks()->add_action('app_admin_head', 'kv_suite_admin_ui_head', 99);
hooks()->add_action('app_admin_footer', 'kv_suite_admin_ui_footer', 99);
hooks()->add_action('app_admin_authentication_head', 'kv_suite_login_ui_head', 99);
hooks()->add_action('app_customers_head', 'kv_suite_customers_ui_head', 99);

function kv_suite_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function kv_suite_theme_boot_script()
{
    echo '<script>(function(){try{var t=localStorage.getItem("kv_theme");if(t==="dark"){document.documentElement.classList.add("kv-dark");document.documentElement.setAttribute("data-kv-theme","dark");}else{document.documentElement.classList.remove("kv-dark");document.documentElement.setAttribute("data-kv-theme","light");}var isMob=(window.innerWidth<=991)||/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent||"");if(isMob){document.documentElement.classList.add("kv-mobile");document.documentElement.setAttribute("data-kv-device","mobile");}}catch(e){}})();</script>' . "\n";
}

function kv_suite_render_app_icon_tags()
{
    $iconsBase = base_url('modules/' . KV_SUITE_MODULE_NAME . '/assets/icons');
    $v = KV_SUITE_ASSETS_VER;
    echo "\n<!-- Karya Veteran CRM App Icons & PWA Manifest -->\n";
    echo '<link rel="manifest" href="' . base_url('manifest.webmanifest?v=' . $v) . '">' . "\n";
    echo '<link rel="icon" type="image/png" sizes="32x32" href="' . $iconsBase . '/favicon-32.png?v=' . $v . '">' . "\n";
    echo '<link rel="icon" type="image/png" sizes="16x16" href="' . $iconsBase . '/favicon-16.png?v=' . $v . '">' . "\n";
    echo '<link rel="shortcut icon" href="' . base_url('favicon.ico?v=' . $v) . '">' . "\n";
    echo '<link rel="apple-touch-icon" sizes="180x180" href="' . $iconsBase . '/apple-touch-icon.png?v=' . $v . '">' . "\n";
    echo '<meta name="theme-color" content="#071A3F">' . "\n";
    echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
    echo '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">' . "\n";
    echo '<meta name="apple-mobile-web-app-title" content="KV CRM">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">' . "\n";
}

function kv_suite_admin_ui_head()
{
    kv_suite_theme_boot_script();
    kv_suite_render_app_icon_tags();
    $faBase = base_url('modules/' . KV_SUITE_MODULE_NAME . '/assets/vendor/fontawesome/css');
    echo '<link href="' . $faBase . '/all.min.css?v=6.7.2" rel="stylesheet" type="text/css">' . "\n";
    echo '<link href="' . $faBase . '/v4-shims.min.css?v=6.7.2" rel="stylesheet" type="text/css">' . "\n";
    echo '<link href="' . base_url('modules/' . KV_SUITE_MODULE_NAME . '/assets/css/kv_modern_ui.css?v=' . KV_SUITE_ASSETS_VER) . '" rel="stylesheet" type="text/css">' . "\n";
    echo '<link href="' . base_url('modules/' . KV_SUITE_MODULE_NAME . '/assets/css/kv_mobile_ui.css?v=' . KV_SUITE_ASSETS_VER) . '" rel="stylesheet" type="text/css" media="(max-width: 991px)">' . "\n";
}

function kv_suite_admin_ui_footer()
{
    echo '<script src="' . base_url('modules/' . KV_SUITE_MODULE_NAME . '/assets/js/kv_modern_ui.js?v=' . KV_SUITE_ASSETS_VER) . '"></script>' . "\n";
}

function kv_suite_login_ui_head()
{
    kv_suite_theme_boot_script();
    kv_suite_render_app_icon_tags();
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">' . "\n";
    $faBase = base_url('modules/' . KV_SUITE_MODULE_NAME . '/assets/vendor/fontawesome/css');
    echo '<link href="' . $faBase . '/all.min.css?v=6.7.2" rel="stylesheet" type="text/css">' . "\n";
    echo '<link href="' . $faBase . '/v4-shims.min.css?v=6.7.2" rel="stylesheet" type="text/css">' . "\n";
    echo '<link href="' . base_url('modules/' . KV_SUITE_MODULE_NAME . '/assets/css/kv_login_ui.css?v=' . KV_SUITE_ASSETS_VER) . '" rel="stylesheet" type="text/css">' . "\n";
}

function kv_suite_customers_ui_head()
{
    kv_suite_theme_boot_script();
    kv_suite_render_app_icon_tags();
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">' . "\n";
    $faBase = base_url('modules/' . KV_SUITE_MODULE_NAME . '/assets/vendor/fontawesome/css');
    echo '<link href="' . $faBase . '/all.min.css?v=6.7.2" rel="stylesheet" type="text/css">' . "\n";
    echo '<link href="' . $faBase . '/v4-shims.min.css?v=6.7.2" rel="stylesheet" type="text/css">' . "\n";
    echo '<link href="' . base_url('modules/' . KV_SUITE_MODULE_NAME . '/assets/css/kv_client_portal.css?v=' . KV_SUITE_ASSETS_VER) . '" rel="stylesheet" type="text/css">' . "\n";
}

/**
 * Register clean, high-clarity Karya Veteran operational menu items & Setup shortcuts
 * gated strictly by Staff / Role Permissions (Hak Akses).
 */
function kv_suite_init_menu_items()
{
    $CI = &get_instance();
    if (!is_staff_logged_in()) {
        return;
    }

    if (has_permission('kv_beranda', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-beranda', [
            'name'     => 'Beranda',
            'href'     => admin_url('kv_suite'),
            'position' => 1,
            'icon'     => 'fa-solid fa-house',
        ]);
    }

    if (has_permission('invoices', '', 'view') || has_permission('invoices', '', 'view_own')) {
        $CI->app_menu->add_sidebar_menu_item('kv-invoices', [
            'name'     => 'Invoice',
            'href'     => admin_url('invoices'),
            'position' => 12,
            'icon'     => 'fa-solid fa-file-invoice',
        ]);
    }

    if (has_permission('payments', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-payments', [
            'name'     => 'Pembayaran',
            'href'     => admin_url('payments'),
            'position' => 14,
            'icon'     => 'fa-solid fa-credit-card',
        ]);
    }

    if (has_permission('kv_reseller_orders', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-reseller-orders', [
            'name'     => 'Pesanan Reseller',
            'href'     => admin_url('kv_suite/kv_ops/reseller_orders'),
            'position' => 11,
            'icon'     => 'fa-solid fa-cart-shopping',
        ]);
    }

    if (has_permission('kv_quotations', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-quotations', [
            'name'     => 'Penawaran & Prospek',
            'href'     => admin_url('kv_suite/quotations'),
            'position' => 16,
            'icon'     => 'fa-solid fa-handshake',
        ]);
    }

    if (has_permission('kv_whatsapp', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-whatsapp', [
            'name'     => 'WhatsApp & Tagihan',
            'href'     => admin_url('kv_suite/whatsapp'),
            'position' => 18,
            'icon'     => 'fa-brands fa-whatsapp',
        ]);
    }

    if (has_permission('kv_production', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-production', [
            'name'     => 'Produksi & SPK',
            'href'     => admin_url('kv_suite/production'),
            'position' => 22,
            'icon'     => 'fa-solid fa-gears',
        ]);
    }

    if (has_permission('kv_production', '', 'view') || has_permission('kv_shipping', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-calendar', [
            'name'     => 'Kalender Produksi',
            'href'     => admin_url('kv_suite/kv_ops/calendar'),
            'position' => 24,
            'icon'     => 'fa-solid fa-calendar-days',
        ]);
    }

    if (has_permission('kv_shipping', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-shipping', [
            'name'     => 'Pengiriman & Resi',
            'href'     => admin_url('kv_suite/shipping'),
            'position' => 26,
            'icon'     => 'fa-solid fa-truck-fast',
        ]);
    }

    if (has_permission('kv_catalog', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-catalog', [
            'name'     => 'Katalog & Grosir',
            'href'     => admin_url('kv_suite/catalog'),
            'position' => 28,
            'icon'     => 'fa-solid fa-boxes-stacked',
        ]);
    }

    if (has_permission('kv_payroll', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-payroll', [
            'name'     => 'Gaji Karyawan',
            'href'     => admin_url('kv_suite/payroll'),
            'position' => 34,
            'icon'     => 'fa-solid fa-money-check-dollar',
        ]);
    }

    if (has_permission('kv_cashbook', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-cashbook', [
            'name'     => 'Buku Kas & Saldo',
            'href'     => admin_url('kv_suite/kv_ops/cashbook'),
            'position' => 36,
            'icon'     => 'fa-solid fa-wallet',
        ]);
    }

    if (has_permission('kv_analytics', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-profit-loss', [
            'name'     => 'Laba Rugi',
            'href'     => admin_url('kv_suite/kv_ops/profit_loss'),
            'position' => 38,
            'icon'     => 'fa-solid fa-chart-line',
        ]);
    }

    if (has_permission('kv_backup', '', 'view')) {
        $CI->app_menu->add_sidebar_menu_item('kv-backup', [
            'name'     => 'Cadangan & Ekspor',
            'collapse' => true,
            'position' => 45,
            'icon'     => 'fa-solid fa-database',
        ]);

        $CI->app_menu->add_sidebar_children_item('kv-backup', [
            'slug'     => 'kv-backup-db',
            'name'     => 'Cadangan Basis Data',
            'href'     => admin_url('backup'),
            'position' => 1,
            'icon'     => 'fa-solid fa-cloud-arrow-down',
        ]);

        $CI->app_menu->add_sidebar_children_item('kv-backup', [
            'slug'     => 'kv-export-csv',
            'name'     => 'Ekspor Data CSV',
            'href'     => admin_url('exports'),
            'position' => 2,
            'icon'     => 'fa-solid fa-file-csv',
        ]);

        $CI->app_menu->add_sidebar_children_item('kv-backup', [
            'slug'     => 'kv-activity-log',
            'name'     => 'Log Aktivitas',
            'href'     => admin_url('utilities/activity_log'),
            'position' => 3,
            'icon'     => 'fa-solid fa-clock-rotate-left',
        ]);
    }

    // Add WhatsApp & Workshop Settings shortcut inside Setup Menu
    if (is_admin() || has_permission('kv_whatsapp', '', 'edit')) {
        $CI->app_menu->add_setup_menu_item('kv-setup-wa', [
            'name'     => 'WhatsApp & Pengirim',
            'href'     => admin_url('kv_suite/whatsapp'),
            'position' => 25,
            'icon'     => 'fa-brands fa-whatsapp',
        ]);
    }

    if (is_admin() || has_permission('kv_logos', '', 'view')) {
        $CI->app_menu->add_setup_menu_item('kv-logos', [
            'name'     => 'Logo Pengiriman & Bank',
            'href'     => admin_url('kv_suite/logos'),
            'position' => 27,
            'icon'     => 'fa-solid fa-images',
        ]);
    }
    if (is_admin() || has_permission('kv_updater', '', 'view')) {
        $CI->app_menu->add_setup_menu_item('kv-updater', [
            'name'     => 'Update Pembaruan',
            'href'     => admin_url('kv_suite/updater'),
            'position' => 40,
            'icon'     => 'fa-brands fa-github',
        ]);
    }
}

/**
 * Remove all unused Perfex menus from Main Sidebar and ensure crisp icons & order.
 */
function kv_suite_streamline_sidebar_menu($items)
{
    $removeSlugs = [
        'dashboard',        // Replaced cleanly by single Beranda (/admin/kv_suite)
        'sales',            // Replaced by direct Invoice, Pembayaran, Katalog, Penawaran
        'subscriptions',
        'contracts',
        'projects',
        'tasks',
        'support',
        'leads',            // Replaced by Penawaran & Prospek
        'estimate_request',
        'knowledge-base',
        'utilities',        // Replaced by Backup & Export
    ];

    foreach ($removeSlugs as $slug) {
        if (isset($items[$slug])) {
            unset($items[$slug]);
        }
    }

    if (isset($items['customers'])) {
        $items['customers']['name']     = 'Pelanggan';
        $items['customers']['position'] = 10;
        $items['customers']['icon']     = 'fa-solid fa-users';
    }
    if (isset($items['expenses'])) {
        $items['expenses']['name']     = 'Pengeluaran & Stok';
        $items['expenses']['position'] = 32;
        $items['expenses']['icon']     = 'fa-solid fa-wallet';
    }
    if (isset($items['reports'])) {
        $items['reports']['name']     = 'Laporan Keuangan';
        $items['reports']['position'] = 40;
        $items['reports']['icon']     = 'fa-solid fa-chart-column';
        if (!empty($items['reports']['children']) && is_array($items['reports']['children'])) {
            $keepReports = [
                'sales-reports'              => ['name' => 'Laporan Penjualan', 'icon' => 'fa-solid fa-chart-line'],
                'expenses-reports'           => ['name' => 'Laporan Biaya & HPP', 'icon' => 'fa-solid fa-chart-pie'],
                'expenses-vs-income-reports' => ['name' => 'Omzet vs Biaya', 'icon' => 'fa-solid fa-scale-balanced'],
            ];
            $filtered = [];
            foreach ($items['reports']['children'] as $child) {
                $cSlug = $child['slug'] ?? '';
                if (isset($keepReports[$cSlug])) {
                    $child['name'] = $keepReports[$cSlug]['name'];
                    $child['icon'] = $keepReports[$cSlug]['icon'];
                    $filtered[] = $child;
                }
            }
            $items['reports']['children'] = $filtered;
        }
    }

    uasort($items, function ($a, $b) {
        return ((int) ($a['position'] ?? 99)) <=> ((int) ($b['position'] ?? 99));
    });

    return $items;
}

/**
 * Remove all unused items from Setup Menu (Pengaturan CRM) and assign crisp icons to every item.
 */
function kv_suite_streamline_setup_menu($items)
{
    $removeSetupSlugs = [
        'support',
        'leads',
        'contracts',
        'estimate_request',
        'gdpr',
        'email-templates',
        'custom-fields',
    ];

    foreach ($removeSetupSlugs as $slug) {
        if (isset($items[$slug])) {
            unset($items[$slug]);
        }
    }

    $setupMap = [
        'settings'     => ['name' => 'Pengaturan Umum',     'icon' => 'fa-solid fa-gear',             'position' => 1],
        'staff'        => ['name' => 'Staff & Admin',       'icon' => 'fa-solid fa-user-tie',         'position' => 5],
        'roles'        => ['name' => 'Hak Akses (Role)',    'icon' => 'fa-solid fa-shield-halved',    'position' => 10],
        'finance'      => ['name' => 'Keuangan & Rekening', 'icon' => 'fa-solid fa-building-columns', 'position' => 15],
        'customers'    => ['name' => 'Grup Pelanggan',      'icon' => 'fa-solid fa-tags',             'position' => 20],
        'kv-setup-wa'  => ['name' => 'WhatsApp & Pengirim',    'icon' => 'fa-brands fa-whatsapp',        'position' => 25],
        'kv-logos'     => ['name' => 'Logo Pengiriman & Bank', 'icon' => 'fa-solid fa-images',           'position' => 27],
        'menu-options' => ['name' => 'Pengaturan Menu',        'icon' => 'fa-solid fa-bars-staggered',   'position' => 30],
        'modules'      => ['name' => 'Modul CRM',           'icon' => 'fa-solid fa-plug',             'position' => 35],
        'kv-updater'   => ['name' => 'Update Pembaruan',    'icon' => 'fa-brands fa-github',          'position' => 40],
    ];

    foreach ($setupMap as $slug => $meta) {
        if (isset($items[$slug])) {
            $items[$slug]['name']     = $meta['name'];
            $items[$slug]['icon']     = $meta['icon'];
            $items[$slug]['position'] = $meta['position'];
        }
    }

    // Add clear icons to children of Finance, Customers, and Menu Setup
    $childIcons = [
        'payment-modes'       => ['name' => 'Rekening & Metode Bayar', 'icon' => 'fa-solid fa-credit-card'],
        'expenses-categories' => ['name' => 'Kategori Biaya / HPP',    'icon' => 'fa-solid fa-folder-open'],
        'taxes'               => ['name' => 'Tarif Pajak',             'icon' => 'fa-solid fa-percent'],
        'currencies'          => ['name' => 'Mata Uang',               'icon' => 'fa-solid fa-coins'],
        'customer-groups'     => ['name' => 'Grup Pelanggan',          'icon' => 'fa-solid fa-users'],
        'main-menu-options'   => ['name' => 'Susunan Menu Utama',      'icon' => 'fa-solid fa-bars'],
        'setup-menu-options'  => ['name' => 'Susunan Menu Pengaturan', 'icon' => 'fa-solid fa-sliders'],
    ];

    foreach ($items as &$item) {
        if (empty($item['icon'])) {
            $item['icon'] = 'fa fa-sliders';
        }
        if (!empty($item['children']) && is_array($item['children'])) {
            foreach ($item['children'] as &$ch) {
                $cs = $ch['slug'] ?? '';
                if (isset($childIcons[$cs])) {
                    $ch['name'] = $childIcons[$cs]['name'];
                    $ch['icon'] = $childIcons[$cs]['icon'];
                } elseif (empty($ch['icon'])) {
                    $ch['icon'] = 'fa fa-angle-right';
                }
            }
            unset($ch);
        }
    }
    unset($item);

    uasort($items, function ($a, $b) {
        return ((int) ($a['position'] ?? 99)) <=> ((int) ($b['position'] ?? 99));
    });

    return $items;
}

function kv_suite_add_dashboard_widget($widgets)
{
    $widgets[] = [
        'path'      => 'kv_suite/dashboard_widget',
        'container' => 'top-12',
    ];

    return $widgets;
}

function kv_suite_render_invoice_panel($invoice)
{
    if (!is_object($invoice) || empty($invoice->id)) {
        return;
    }

    $CI = &get_instance();
    $CI->load->model('kv_suite/kv_suite_model');
    $data = $CI->kv_suite_model->get_invoice_panel_data($invoice);
    $CI->load->view('kv_suite/invoice_panel', $data);
}

/**
 * Sync Staff / Role Permissions (Hak Akses) strictly with active Karya Veteran CRM menus & features.
 * Checking "Lihat / Tampilkan Menu" controls sidebar menu visibility and page access for non-admin roles.
 */
function kv_suite_sync_staff_permissions($permissions, $data = [])
{
    $viewGlobal = 'Tampilkan Menu & Lihat (Semua)';
    $viewOwn    = 'Tampilkan Menu & Lihat (Milik Sendiri)';
    $crudFull   = [
        'view'   => $viewGlobal,
        'create' => 'Tambah Data',
        'edit'   => 'Edit / Ubah Data',
        'delete' => 'Hapus Data',
    ];
    $crudWithOwn = [
        'view_own' => $viewOwn,
        'view'     => $viewGlobal,
        'create'   => 'Tambah Data',
        'edit'     => 'Edit / Ubah Data',
        'delete'   => 'Hapus Data',
    ];

    return [
        'kv_beranda' => [
            'name'         => '1. Beranda & Analitik',
            'capabilities' => [
                'view' => 'Tampilkan Menu & Lihat Dashboard Beranda',
            ],
        ],
        'customers' => [
            'name'         => '2. Pelanggan & Impor CSV',
            'capabilities' => [
                'view_own' => ['not_applicable' => true, 'name' => 'Lihat Pelanggan Ditugaskan'],
                'view'     => $viewGlobal,
                'create'   => 'Tambah & Impor Pelanggan',
                'edit'     => 'Edit & Aktivasi Akun Pelanggan',
                'delete'   => 'Hapus Pelanggan',
            ],
        ],
        'kv_reseller_orders' => [
            'name'         => '3. Pesanan Reseller',
            'capabilities' => [
                'view'   => 'Tampilkan Menu & Daftar Pesanan Reseller',
                'edit'   => 'Proses & Ubah Status Pesanan Reseller',
                'delete' => 'Hapus Pesanan Reseller',
            ],
        ],
        'invoices' => [
            'name'         => '4. Invoice / Faktur',
            'capabilities' => $crudWithOwn,
        ],
        'payments' => [
            'name'         => '5. Pembayaran & Kwitansi',
            'capabilities' => [
                'view'   => $viewGlobal,
                'create' => 'Catat Pembayaran',
                'edit'   => 'Edit Pembayaran',
                'delete' => 'Hapus Pembayaran',
            ],
        ],
        'kv_quotations' => [
            'name'         => '6. Penawaran & Prospek',
            'capabilities' => [
                'view'   => 'Tampilkan Menu & Daftar Penawaran / Prospek',
                'create' => 'Buat Penawaran & Prospek Baru',
                'edit'   => 'Edit Penawaran, Ubah Tahap & Konversi ke Invoice',
                'delete' => 'Hapus Penawaran & Prospek',
            ],
        ],
        'kv_whatsapp' => [
            'name'         => '7. WhatsApp & Tagihan',
            'capabilities' => [
                'view'   => 'Tampilkan Menu & Kirim Pesan WA',
                'edit'   => 'Ubah Template & Pengaturan WA',
                'delete' => 'Hapus Riwayat Kirim WA',
            ],
        ],
        'kv_production' => [
            'name'         => '8. Produksi & SPK',
            'capabilities' => [
                'view'   => 'Tampilkan Menu, Board Kanban & Cetak SPK',
                'create' => 'Buat SPK Baru',
                'edit'   => 'Ubah Tahap Produksi, Judul Kanban & Edit SPK',
                'delete' => 'Hapus SPK',
            ],
        ],
        'kv_shipping' => [
            'name'         => '9. Pengiriman, Resi & Label A6',
            'capabilities' => [
                'view'   => 'Tampilkan Menu, Cetak Label A6 & Surat Jalan',
                'create' => 'Tambah Pengiriman & Resi',
                'edit'   => 'Edit Pengiriman, Resi & Status',
                'delete' => 'Hapus Pengiriman',
            ],
        ],
        'kv_catalog' => [
            'name'         => '10. Katalog & Grosir',
            'capabilities' => [
                'view'   => 'Tampilkan Menu & Kalkulator Grosir',
                'create' => 'Tambah Produk, Gambar & Harga Bertingkat',
                'edit'   => 'Edit Produk & Gambar Katalog',
                'delete' => 'Hapus Produk & Aturan Harga Grosir',
            ],
        ],
        'kv_payroll' => [
            'name'         => '11. Gaji Karyawan & Kasbon',
            'capabilities' => [
                'view'   => 'Tampilkan Menu & Cetak Slip Gaji',
                'create' => 'Buat Slip Mingguan/Bulanan, Karyawan & Kasbon',
                'edit'   => 'Edit, Bayar Gaji & Ekspor CSV',
                'delete' => 'Hapus Slip, Karyawan & Kasbon',
            ],
        ],
        'expenses' => [
            'name'         => '12. Pengeluaran & Supplier (Vendor)',
            'capabilities' => $crudWithOwn,
        ],
        'kv_inventory' => [
            'name'         => '13. Stok Bahan Baku & SKU',
            'capabilities' => [
                'view'   => 'Tampilkan Menu Stok Bahan Baku & Riwayat Mutasi',
                'create' => 'Tambah Bahan Baku, Generate SKU & Kategori',
                'edit'   => 'Stok Masuk/Keluar, Edit Bahan/Kategori & Sinkron Invoice',
                'delete' => 'Hapus Bahan Baku & Kategori',
            ],
        ],
        'kv_analytics' => [
            'name'         => '14. Laba Rugi',
            'capabilities' => [
                'view' => 'Tampilkan Menu, Grafik & Ekspor CSV Laba Rugi',
            ],
        ],
        'kv_cashbook' => [
            'name'         => '15. Buku Kas & Saldo Rekening',
            'capabilities' => [
                'view'   => 'Tampilkan Menu, Rekonsiliasi Saldo & Ekspor CSV',
                'create' => 'Catat Saldo Awal, Mutasi Kas & Pindah Buku',
                'delete' => 'Hapus Mutasi Kas Manual / Pindah Buku',
            ],
        ],
        'reports' => [
            'name'         => '16. Laporan Keuangan',
            'capabilities' => [
                'view' => 'Tampilkan Menu & Lihat Laporan Keuangan',
            ],
        ],
        'kv_backup' => [
            'name'         => '17. Cadangan & Ekspor',
            'capabilities' => [
                'view' => 'Tampilkan Menu Cadangan Basis Data, Ekspor CSV & Log Aktivitas',
            ],
        ],
        'kv_logos' => [
            'name'         => '18. Pengaturan: Logo Ekspedisi & Bank',
            'capabilities' => [
                'view' => 'Tampilkan Menu Pengaturan Logo Ekspedisi & Bank',
                'edit' => 'Unggah, Aktif/Nonaktifkan & Hapus Logo Ekspedisi/Bank',
            ],
        ],
        'kv_updater' => [
            'name'         => '19. Pengaturan: Update Pembaruan (GitHub)',
            'capabilities' => [
                'view' => 'Tampilkan Menu & Cek Pembaruan GitHub',
                'edit' => 'Simpan Konfigurasi & Terapkan Update Pembaruan',
            ],
        ],
        'staff' => [
            'name'         => '20. Pengaturan: Staf & Admin',
            'capabilities' => $crudFull,
        ],
        'roles' => [
            'name'         => '21. Pengaturan: Hak Akses (Role)',
            'capabilities' => $crudFull,
        ],
        'settings' => [
            'name'         => '22. Pengaturan: Pengaturan Umum',
            'capabilities' => [
                'view' => 'Tampilkan Menu Pengaturan Umum',
                'edit' => 'Simpan Perubahan Pengaturan Umum',
            ],
        ],
    ];
}

/**
 * Remove unused Perfex General Settings tabs and keep only active Karya Veteran CRM tabs.
 */
function kv_suite_streamline_settings_tabs($tabs)
{
    $keep = [
        'general'      => ['name' => 'Umum & Logo',           'icon' => 'fa-solid fa-sliders',            'position' => 5],
        'company'      => ['name' => 'Informasi Perusahaan',  'icon' => 'fa-solid fa-building',           'position' => 10],
        'localization' => ['name' => 'Lokalisasi & Waktu',    'icon' => 'fa-solid fa-globe',              'position' => 15],
        'sales'        => ['name' => 'Keuangan & Invoice',    'icon' => 'fa-solid fa-file-invoice-dollar','position' => 20],
        'clients'      => ['name' => 'Pengaturan Pelanggan',  'icon' => 'fa-solid fa-users-gear',         'position' => 25],
        'pdf'          => ['name' => 'Tampilan PDF & TTD',    'icon' => 'fa-solid fa-file-pdf',           'position' => 30],
        'email'        => ['name' => 'Email (SMTP)',          'icon' => 'fa-solid fa-envelope',           'position' => 35],
        'misc'         => ['name' => 'Lain-lain',             'icon' => 'fa-solid fa-wrench',             'position' => 40],
    ];

    $out = [];
    foreach ($keep as $slug => $meta) {
        if (isset($tabs[$slug])) {
            $tab = $tabs[$slug];
            $tab['name']     = $meta['name'];
            $tab['icon']     = $meta['icon'];
            $tab['position'] = $meta['position'];
            $out[$slug]      = $tab;
        }
    }

    return $out;
}

/**
 * Streamline Customer Profile tabs (/admin/clients/client/{id}) to remove unused Perfex modules
 * and keep only active Karya Veteran CRM tabs with crisp Font Awesome 6 icons.
 */
function kv_suite_streamline_customer_tabs($tabs)
{
    $keep = [
        'profile'   => ['name' => 'Profil Pelanggan',   'icon' => 'fa-solid fa-user-circle',       'position' => 5],
        'invoices'  => ['name' => 'Daftar Invoice',     'icon' => 'fa-solid fa-file-invoice',      'position' => 10],
        'payments'  => ['name' => 'Riwayat Pembayaran', 'icon' => 'fa-solid fa-credit-card',       'position' => 15],
        'estimates' => ['name' => 'Penawaran',          'icon' => 'fa-solid fa-file-lines',        'position' => 20],
        'statement' => ['name' => 'Rekening Koran',     'icon' => 'fa-solid fa-receipt',           'position' => 25],
        'notes'     => ['name' => 'Catatan Pelanggan',  'icon' => 'fa-solid fa-note-sticky',       'position' => 30],
    ];

    $out = [];
    foreach ($keep as $slug => $meta) {
        if (isset($tabs[$slug])) {
            $tab = $tabs[$slug];
            $tab['name']     = $meta['name'];
            $tab['icon']     = $meta['icon'];
            $tab['position'] = $meta['position'];
            $out[$slug]      = $tab;
        }
    }

    return $out;
}

/**
 * Send a real Perfex admin notification to active admins (safely ignoring errors).
 */
function kv_suite_notify_admins($description, $link = '')
{
    if (!function_exists('add_notification')) {
        return;
    }
    $CI = &get_instance();
    if (!isset($CI->db)) {
        return;
    }
    $admins = $CI->db->select('staffid')
        ->where('admin', 1)
        ->where('active', 1)
        ->get(db_prefix() . 'staff')
        ->result_array();
    foreach ($admins as $adm) {
        $toId = (int) ($adm['staffid'] ?? 0);
        if ($toId <= 0) {
            continue;
        }
        @add_notification([
            'description'     => $description,
            'touserid'        => $toId,
            'link'            => $link,
            'fromcompany'     => 1,
            'additional_data' => serialize([]),
        ]);
    }
}

/**
 * Automatically set linked SPK production order(s) to 'completed' when invoice status becomes PAID.
 */
function kv_suite_auto_complete_spk_on_invoice_paid($data)
{
    if (!is_array($data)) {
        return;
    }
    $invoiceId = isset($data['invoice_id']) ? (int) $data['invoice_id'] : 0;
    $status    = isset($data['status']) ? (int) $data['status'] : 0;
    $paidStatus = class_exists('Invoices_model', false) ? Invoices_model::STATUS_PAID : 2;
    if ($invoiceId <= 0 || $status !== $paidStatus) {
        return;
    }
    $CI = &get_instance();
    $CI->load->model(KV_SUITE_MODULE_NAME . '/kv_suite_model');
    $affected = $CI->kv_suite_model->complete_production_for_paid_invoice($invoiceId);
    if ($affected > 0) {
        $invNo = function_exists('format_invoice_number') ? format_invoice_number($invoiceId) : ('INV-' . $invoiceId);
        kv_suite_notify_admins('Faktur ' . $invNo . ' Lunas. Status SPK otomatis diperbarui ke Selesai.', 'kv_suite/production');
    }
}

/**
 * Fallback trigger after a payment is added: notify admins & if the invoice is now PAID, mark linked SPK as completed.
 */
function kv_suite_auto_complete_spk_on_payment_added($paymentId)
{
    $payId = (int) $paymentId;
    if ($payId <= 0) {
        return;
    }
    $CI = &get_instance();
    $row = $CI->db->select('invoiceid, amount')
        ->where('id', $payId)
        ->get(db_prefix() . 'invoicepaymentrecords')
        ->row();
    if (!$row || empty($row->invoiceid)) {
        return;
    }
    $invId = (int) $row->invoiceid;
    $invNo = function_exists('format_invoice_number') ? format_invoice_number($invId) : ('INV-' . $invId);
    $amtFmt = function_exists('kv_rupiah') ? kv_rupiah((float) $row->amount) : ('Rp ' . number_format((float) $row->amount, 0, ',', '.'));
    kv_suite_notify_admins('Pembayaran masuk ' . $amtFmt . ' untuk Faktur ' . $invNo, 'invoices/list_invoices/' . $invId);

    $CI->load->model(KV_SUITE_MODULE_NAME . '/kv_suite_model');
    $CI->kv_suite_model->complete_production_for_paid_invoice($invId);
}

/**
 * Fallback trigger after a payment is updated: if the invoice is now PAID, mark linked SPK as completed.
 */
function kv_suite_auto_complete_spk_on_payment_updated($data)
{
    $payId = is_array($data) ? (int) ($data['id'] ?? 0) : (int) $data;
    if ($payId <= 0) {
        return;
    }
    $CI = &get_instance();
    $row = $CI->db->select('invoiceid')->where('id', $payId)->get(db_prefix() . 'invoicepaymentrecords')->row();
    if (!$row || empty($row->invoiceid)) {
        return;
    }
    $CI->load->model(KV_SUITE_MODULE_NAME . '/kv_suite_model');
    $CI->kv_suite_model->complete_production_for_paid_invoice((int) $row->invoiceid);
}

/**
 * Fallback trigger after an invoice is updated: if the invoice is PAID, mark linked SPK as completed.
 */
function kv_suite_auto_complete_spk_on_invoice_updated($invoiceId)
{
    $invId = (int) $invoiceId;
    if ($invId <= 0) {
        return;
    }
    $CI = &get_instance();
    $CI->load->model(KV_SUITE_MODULE_NAME . '/kv_suite_model');
    $CI->kv_suite_model->complete_production_for_paid_invoice($invId);
}
