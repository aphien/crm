<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$prefix = db_prefix();

// 1. Settings table
if (!$CI->db->table_exists($prefix . 'kv_settings')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_settings` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(100) NOT NULL,
        `value` TEXT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_kv_settings_name` (`name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// 2. WhatsApp templates
if (!$CI->db->table_exists($prefix . 'kv_wa_templates')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_wa_templates` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `slug` VARCHAR(64) NOT NULL,
        `title` VARCHAR(150) NOT NULL,
        `category` VARCHAR(50) NOT NULL DEFAULT 'invoice',
        `body` TEXT NOT NULL,
        `updated_at` DATETIME NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_kv_wa_tpl_slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// 3. WhatsApp logs
if (!$CI->db->table_exists($prefix . 'kv_wa_logs')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_wa_logs` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `client_id` INT(11) NULL,
        `invoice_id` INT(11) NULL,
        `phone` VARCHAR(40) NOT NULL,
        `category` VARCHAR(50) NOT NULL DEFAULT 'invoice',
        `message` TEXT NOT NULL,
        `mode` VARCHAR(20) NOT NULL DEFAULT 'wa_me',
        `status` VARCHAR(30) NOT NULL DEFAULT 'opened',
        `api_response` TEXT NULL,
        `staff_id` INT(11) NULL,
        `created_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_kv_wa_logs_inv` (`invoice_id`),
        KEY `idx_kv_wa_logs_client` (`client_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// 4. Production orders & SPK
if (!$CI->db->table_exists($prefix . 'kv_production_orders')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_production_orders` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `spk_number` VARCHAR(60) NOT NULL,
        `invoice_id` INT(11) NULL,
        `client_id` INT(11) NULL,
        `title` VARCHAR(255) NOT NULL,
        `specs` TEXT NULL,
        `qty_total` DECIMAL(15,2) NOT NULL DEFAULT 1,
        `stage` VARCHAR(40) NOT NULL DEFAULT 'design_queue',
        `priority` VARCHAR(20) NOT NULL DEFAULT 'normal',
        `deadline_date` DATE NULL,
        `assigned_staff_id` INT(11) NULL,
        `design_file` VARCHAR(255) NULL,
        `revision_notes` TEXT NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_kv_spk_number` (`spk_number`),
        KEY `idx_kv_prod_inv` (`invoice_id`),
        KEY `idx_kv_prod_stage` (`stage`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// 5. Shipments & Tracking
if (!$CI->db->table_exists($prefix . 'kv_shipments')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_shipments` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `invoice_id` INT(11) NULL,
        `client_id` INT(11) NULL,
        `production_id` INT(11) NULL,
        `recipient_name` VARCHAR(200) NOT NULL,
        `recipient_phone` VARCHAR(50) NULL,
        `recipient_address` TEXT NULL,
        `courier` VARCHAR(80) NOT NULL DEFAULT 'JNE',
        `tracking_number` VARCHAR(120) NULL,
        `shipping_cost` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `status` VARCHAR(30) NOT NULL DEFAULT 'packing',
        `shipped_at` DATETIME NULL,
        `notes` TEXT NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_kv_ship_inv` (`invoice_id`),
        KEY `idx_kv_ship_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// 6. Tiered Wholesale Pricing linked to tblitems
if (!$CI->db->table_exists($prefix . 'kv_price_tiers')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_price_tiers` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `item_id` INT(11) NOT NULL,
        `min_qty` INT(11) NOT NULL DEFAULT 1,
        `max_qty` INT(11) NULL,
        `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `label` VARCHAR(100) NULL,
        `created_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_kv_tier_item` (`item_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// 7. Quotations & Lead Follow-up Pipeline
if (!$CI->db->table_exists($prefix . 'kv_followups')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_followups` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `lead_id` INT(11) NULL,
        `estimate_id` INT(11) NULL,
        `client_id` INT(11) NULL,
        `prospect_name` VARCHAR(200) NOT NULL,
        `phone` VARCHAR(50) NULL,
        `product_interest` VARCHAR(255) NULL,
        `estimated_value` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `next_followup_date` DATE NULL,
        `stage` VARCHAR(30) NOT NULL DEFAULT 'new',
        `notes` TEXT NULL,
        `staff_id` INT(11) NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_kv_fu_date` (`next_followup_date`),
        KEY `idx_kv_fu_stage` (`stage`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// Seed default settings
$defaultSettings = [
    'wa_mode'                => 'wa_me',
    'wa_api_url'             => 'https://api.fonnte.com/send',
    'wa_api_token'           => '',
    'wa_sender_name'         => 'Karya Veteran - Pusat Jual Plakat',
    'wa_bank_info'           => "Bank BCA / Bank BRI\n(Silakan konfirmasi bukti transfer ke WA ini)",
    'company_sender_name'    => 'Karya Veteran (Pusat Jual Plakat)',
    'company_sender_phone'   => '0812-0000-0000',
    'company_sender_address' => 'Workshop Karya Veteran - Pusat Jual Plakat',
    'auto_create_spk'        => '0',
];
foreach ($defaultSettings as $k => $v) {
    $exists = $CI->db->get_where($prefix . 'kv_settings', ['name' => $k])->row();
    if (!$exists) {
        $CI->db->insert($prefix . 'kv_settings', ['name' => $k, 'value' => $v]);
    }
}

// Seed default WhatsApp templates
$defaultTemplates = [
    [
        'slug'     => 'invoice_send',
        'title'    => 'Kirim Invoice Baru',
        'category' => 'invoice',
        'body'     => "Halo Kak {nama_klien},\n\nTerima kasih telah memesan di *{pengirim}*.\nBerikut detail invoice pesanan Kakak:\n\n• No. Invoice: *{no_invoice}*\n• Total Tagihan: *{total}*\n• Sudah Dibayar: {dibayar}\n• Sisa Tagihan: *{sisa_tagihan}*\n• Link Invoice: {link_invoice}\n\nPembayaran dapat ditransfer ke:\n{rekening}\n\nMohon kirimkan bukti transfer setelah melakukan pembayaran ya Kak. Terima kasih!",
    ],
    [
        'slug'     => 'payment_reminder',
        'title'    => 'Pengingat Pelunasan / DP',
        'category' => 'reminder',
        'body'     => "Halo Kak {nama_klien},\n\nMengingatkan dengan ramah terkait tagihan pesanan *{no_invoice}* di *{pengirim}*:\n\n• Total Invoice: {total}\n• Sudah Dibayar (DP): {dibayar}\n• *Sisa Pelunasan: {sisa_tagihan}*\n• Link Invoice: {link_invoice}\n\nSilakan lakukan pelunasan ke:\n{rekening}\n\nJika sudah transfer, mohon kirim buktinya ya Kak. Terima kasih!",
    ],
    [
        'slug'     => 'payment_receipt',
        'title'    => 'Kwitansi Lunas',
        'category' => 'payment',
        'body'     => "Halo Kak {nama_klien},\n\nPembayaran untuk invoice *{no_invoice}* sebesar *{total}* telah kami terima dengan status *LUNAS*.\n\nLink bukti invoice lunas: {link_invoice}\n\nTerima kasih banyak atas kepercayaannya kepada *{pengirim}*. Ditunggu order selanjutnya ya Kak!",
    ],
    [
        'slug'     => 'production_update',
        'title'    => 'Update Status Produksi',
        'category' => 'production',
        'body'     => "Halo Kak {nama_klien},\n\nUpdate terbaru untuk pesanan *{no_invoice}* ({no_spk}):\n• Status Produksi: *{status_produksi}*\n• Target Selesai: {deadline}\n\nJika ada catatan tambahan atau ACC desain, silakan balas pesan ini ya Kak. Terima kasih - *{pengirim}*.",
    ],
    [
        'slug'     => 'shipping_resi',
        'title'    => 'Info Pengiriman & Nomor Resi',
        'category' => 'shipping',
        'body'     => "Halo Kak {nama_klien},\n\nPesanan *{no_invoice}* sudah selesai dipacking & dikirim!\n\n• Kurir / Ekspedisi: *{kurir}*\n• No. Resi: *{no_resi}*\n• Penerima: {penerima}\n\nSemoga paket tiba dengan aman dan memuaskan. Terima kasih telah memesan di *{pengirim}*!",
    ],
    [
        'slug'     => 'retention_followup',
        'title'    => 'Sapaan Repeat Order Pelanggan Lama',
        'category' => 'retention',
        'body'     => "Halo Kak {nama_klien}, apa kabar?\n\nKami dari *{pengirim}*, ingin menyapa sekaligus menginformasikan bahwa kami siap membantu kebutuhan plakat akrilik, medali, souvenir, maupun UV print custom untuk event mendatang Kakak.\n\nAda penawaran harga khusus pelanggan setia untuk pemesanan bulan ini. Boleh kabari kami ya Kak jika sedang butuh penawaran. Terima kasih!",
    ],
    [
        'slug'     => 'quotation_followup',
        'title'    => 'Follow-up Penawaran / Prospek',
        'category' => 'quotation',
        'body'     => "Halo Kak {nama_klien},\n\nMenindaklanjuti permintaan penawaran *{produk}* dari *{pengirim}*. Apakah ada spesifikasi, jumlah, atau desain yang ingin disesuaikan agar kami bantu hitungkan harga terbaiknya?\n\nKami siap bantu proses cepat sesuai jadwal acara Kakak. Terima kasih!",
    ],
];
foreach ($defaultTemplates as $tpl) {
    $exists = $CI->db->get_where($prefix . 'kv_wa_templates', ['slug' => $tpl['slug']])->row();
    if (!$exists) {
        $tpl['updated_at'] = date('Y-m-d H:i:s');
        $CI->db->insert($prefix . 'kv_wa_templates', $tpl);
    }
}

// Seed default product catalog into tblitems & tblkv_price_tiers if tblitems is currently empty
$itemCount = (int) $CI->db->count_all($prefix . 'items');
if ($itemCount === 0) {
    $products = [
        [
            'description'      => 'Plakat Akrilik 8mm Diamond + Box',
            'long_description' => 'Akrilik bening 8mm + UV Print Full Color + Box Bludru',
            'rate'             => 180000,
            'unit'             => 'Pcs',
            'tiers'            => [
                ['min' => 1, 'max' => 9, 'price' => 180000, 'label' => 'Satuan (1-9 pcs)'],
                ['min' => 10, 'max' => 49, 'price' => 160000, 'label' => 'Grosir (10-49 pcs)'],
                ['min' => 50, 'max' => null, 'price' => 145000, 'label' => 'Partai Besar (50+ pcs)'],
            ],
        ],
        [
            'description'      => 'Plakat Akrilik 10mm Custom + Kaki Resin',
            'long_description' => 'Akrilik 10mm custom bentuk + kaki resin + UV Print + Box',
            'rate'             => 250000,
            'unit'             => 'Pcs',
            'tiers'            => [
                ['min' => 1, 'max' => 9, 'price' => 250000, 'label' => 'Satuan (1-9 pcs)'],
                ['min' => 10, 'max' => 49, 'price' => 225000, 'label' => 'Grosir (10-49 pcs)'],
                ['min' => 50, 'max' => null, 'price' => 200000, 'label' => 'Partai Besar (50+ pcs)'],
            ],
        ],
        [
            'description'      => 'Plakat Akrilik 15mm Premium + Box',
            'long_description' => 'Akrilik tebal 15mm + UV Print + Box Eksklusif',
            'rate'             => 300000,
            'unit'             => 'Pcs',
            'tiers'            => [
                ['min' => 1, 'max' => 9, 'price' => 300000, 'label' => 'Satuan (1-9 pcs)'],
                ['min' => 10, 'max' => 49, 'price' => 270000, 'label' => 'Grosir (10-49 pcs)'],
                ['min' => 50, 'max' => null, 'price' => 245000, 'label' => 'Partai Besar (50+ pcs)'],
            ],
        ],
        [
            'description'      => 'Plakat Custom Akrilik Kombinasi Kayu',
            'long_description' => 'Akrilik custom + tatakan kayu solid finishing halus + Box',
            'rate'             => 400000,
            'unit'             => 'Pcs',
            'tiers'            => [
                ['min' => 1, 'max' => 9, 'price' => 400000, 'label' => 'Satuan (1-9 pcs)'],
                ['min' => 10, 'max' => 49, 'price' => 360000, 'label' => 'Grosir (10-49 pcs)'],
                ['min' => 50, 'max' => null, 'price' => 330000, 'label' => 'Partai Besar (50+ pcs)'],
            ],
        ],
        [
            'description'      => 'Plakat Custom Akrilik Tatakan Gold',
            'long_description' => 'Akrilik custom variasi tatakan gold + UV Print + Box',
            'rate'             => 380000,
            'unit'             => 'Pcs',
            'tiers'            => [
                ['min' => 1, 'max' => 9, 'price' => 380000, 'label' => 'Satuan (1-9 pcs)'],
                ['min' => 10, 'max' => 49, 'price' => 345000, 'label' => 'Grosir (10-49 pcs)'],
                ['min' => 50, 'max' => null, 'price' => 315000, 'label' => 'Partai Besar (50+ pcs)'],
            ],
        ],
        [
            'description'      => 'Medali Akrilik 2mm UV Print + Tali',
            'long_description' => 'Medali akrilik 2mm cutting custom + UV Print + tali medali',
            'rate'             => 15000,
            'unit'             => 'Pcs',
            'tiers'            => [
                ['min' => 1, 'max' => 29, 'price' => 15000, 'label' => '1-29 pcs'],
                ['min' => 30, 'max' => 99, 'price' => 12000, 'label' => '30-99 pcs'],
                ['min' => 100, 'max' => null, 'price' => 9500, 'label' => '100+ pcs'],
            ],
        ],
        [
            'description'      => 'Gantungan Kunci Akrilik 3mm UV Print',
            'long_description' => 'Akrilik 3mm putih/bening + UV Print + ring gantungan',
            'rate'             => 6000,
            'unit'             => 'Pcs',
            'tiers'            => [
                ['min' => 1, 'max' => 49, 'price' => 6000, 'label' => '1-49 pcs'],
                ['min' => 50, 'max' => 199, 'price' => 4000, 'label' => '50-199 pcs'],
                ['min' => 200, 'max' => null, 'price' => 2500, 'label' => '200+ pcs'],
            ],
        ],
        [
            'description'      => 'Jasa UV Print Akrilik / Diamond',
            'long_description' => 'Cetak UV flatbed resolusi tinggi (tanpa bahan)',
            'rate'             => 25000,
            'unit'             => 'Pcs',
            'tiers'            => [
                ['min' => 1, 'max' => 19, 'price' => 25000, 'label' => '1-19 pcs'],
                ['min' => 20, 'max' => 99, 'price' => 20000, 'label' => '20-99 pcs'],
                ['min' => 100, 'max' => null, 'price' => 15000, 'label' => '100+ pcs'],
            ],
        ],
        [
            'description'      => 'Jasa Laser Cutting Akrilik 3mm',
            'long_description' => 'Cutting laser presisi bentuk custom',
            'rate'             => 10000,
            'unit'             => 'Pcs',
            'tiers'            => [
                ['min' => 1, 'max' => 49, 'price' => 10000, 'label' => '1-49 pcs'],
                ['min' => 50, 'max' => 299, 'price' => 5000, 'label' => '50-299 pcs'],
                ['min' => 300, 'max' => null, 'price' => 2000, 'label' => '300+ pcs'],
            ],
        ],
        [
            'description'      => 'Box Bludru Eksklusif Plakat',
            'long_description' => 'Box bludru hitam/biru/merah lapisan satin dalam',
            'rate'             => 45000,
            'unit'             => 'Pcs',
            'tiers'            => [
                ['min' => 1, 'max' => 19, 'price' => 45000, 'label' => '1-19 pcs'],
                ['min' => 20, 'max' => null, 'price' => 38000, 'label' => '20+ pcs'],
            ],
        ],
    ];

    foreach ($products as $p) {
        $CI->db->insert($prefix . 'items', [
            'description'      => $p['description'],
            'long_description' => $p['long_description'],
            'rate'             => $p['rate'],
            'unit'             => $p['unit'],
            'group_id'         => 0,
        ]);
        $itemId = $CI->db->insert_id();
        foreach ($p['tiers'] as $tier) {
            $CI->db->insert($prefix . 'kv_price_tiers', [
                'item_id'    => $itemId,
                'min_qty'    => $tier['min'],
                'max_qty'    => $tier['max'],
                'unit_price' => $tier['price'],
                'label'      => $tier['label'],
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}

// Seed expense categories for HPP / operational tracking
$expenseCats = [
    ['name' => 'Bahan Baku Akrilik & Resin', 'description' => 'Pembelian lembaran akrilik, resin, kayu, plat'],
    ['name' => 'Tinta UV & Consumables', 'description' => 'Tinta UV, lem akrilik, alkohol, perlengkapan cetak'],
    ['name' => 'Box & Packaging', 'description' => 'Box bludru, hardbox, bubble wrap, kardus packing'],
    ['name' => 'Gaji & Upah Produksi', 'description' => 'Gaji karyawan, lembur, dan borongan workshop'],
    ['name' => 'Ongkos Kirim & Ekspedisi', 'description' => 'Biaya kirim JNE, J&T, Lalamove, kargo'],
    ['name' => 'Operasional & Utilitas', 'description' => 'Listrik, internet, maintenance mesin laser/UV, sewa'],
];
foreach ($expenseCats as $cat) {
    $exists = $CI->db->get_where($prefix . 'expenses_categories', ['name' => $cat['name']])->row();
    if (!$exists) {
        $CI->db->insert($prefix . 'expenses_categories', $cat);
    }
}

// 8. Payroll: Employee Salary Profiles
if (!$CI->db->table_exists($prefix . 'kv_payroll_employees')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_payroll_employees` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `staff_id` INT(11) NULL,
        `employee_code` VARCHAR(40) NOT NULL,
        `full_name` VARCHAR(160) NOT NULL,
        `position` VARCHAR(120) NULL,
        `department` VARCHAR(100) NULL,
        `phone` VARCHAR(50) NULL,
        `bank_name` VARCHAR(80) NULL,
        `bank_account` VARCHAR(80) NULL,
        `bank_holder` VARCHAR(140) NULL,
        `salary_type` VARCHAR(20) NOT NULL DEFAULT 'monthly',
        `base_salary` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `allowance_position` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `allowance_transport` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `allowance_meal` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `overtime_rate` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `bpjs_kesehatan` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `bpjs_tk` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `join_date` DATE NULL,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `notes` TEXT NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_kv_emp_code` (`employee_code`),
        KEY `idx_kv_emp_staff` (`staff_id`),
        KEY `idx_kv_emp_active` (`is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// 9. Payroll: Monthly Payslips
if (!$CI->db->table_exists($prefix . 'kv_payroll_slips')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_payroll_slips` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `slip_number` VARCHAR(60) NOT NULL,
        `employee_id` INT(11) NOT NULL,
        `period_ym` VARCHAR(7) NOT NULL,
        `work_days` INT(11) NOT NULL DEFAULT 26,
        `absent_days` INT(11) NOT NULL DEFAULT 0,
        `sick_days` INT(11) NOT NULL DEFAULT 0,
        `leave_days` INT(11) NOT NULL DEFAULT 0,
        `late_count` INT(11) NOT NULL DEFAULT 0,
        `overtime_hours` DECIMAL(8,2) NOT NULL DEFAULT 0,
        `overtime_rate` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `base_salary` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `allowance_position` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `allowance_transport` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `allowance_meal` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `overtime_pay` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `bonus_production` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `other_allowance` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `gross_salary` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `deduction_absent` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `deduction_bpjs_kes` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `deduction_bpjs_tk` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `deduction_tax` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `deduction_advance` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `deduction_other` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `total_deductions` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `net_salary` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
        `paid_at` DATE NULL,
        `payment_method` VARCHAR(80) NULL,
        `payment_ref` VARCHAR(120) NULL,
        `expense_id` INT(11) NULL,
        `notes` TEXT NULL,
        `created_by` INT(11) NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_kv_slip_number` (`slip_number`),
        UNIQUE KEY `uk_kv_slip_emp_period` (`employee_id`, `period_ym`),
        KEY `idx_kv_slip_period` (`period_ym`),
        KEY `idx_kv_slip_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// 10. Payroll: Employee Cash Advances (Kasbon / Pinjaman)
if (!$CI->db->table_exists($prefix . 'kv_payroll_advances')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_payroll_advances` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `employee_id` INT(11) NOT NULL,
        `advance_date` DATE NOT NULL,
        `amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `paid_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `remaining_amount` DECIMAL(15,2) NOT NULL DEFAULT 0,
        `reason` VARCHAR(255) NULL,
        `status` VARCHAR(20) NOT NULL DEFAULT 'active',
        `notes` TEXT NULL,
        `created_by` INT(11) NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_kv_adv_emp` (`employee_id`),
        KEY `idx_kv_adv_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// 11. Ensure vendor & vendor_id columns exist on tblexpenses + tblkv_vendors table
if ($CI->db->table_exists($prefix . 'expenses') && !$CI->db->field_exists('vendor', $prefix . 'expenses')) {
    $CI->db->query("ALTER TABLE `{$prefix}expenses` ADD COLUMN `vendor` VARCHAR(191) NULL DEFAULT NULL AFTER `expense_name`;");
}
if ($CI->db->table_exists($prefix . 'expenses') && !$CI->db->field_exists('vendor_id', $prefix . 'expenses')) {
    $CI->db->query("ALTER TABLE `{$prefix}expenses` ADD COLUMN `vendor_id` INT(11) NULL DEFAULT NULL AFTER `vendor`;");
}
if (!$CI->db->table_exists($prefix . 'kv_vendors')) {
    $CI->db->query("CREATE TABLE `{$prefix}kv_vendors` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(191) NOT NULL,
        `phone` VARCHAR(60) NULL,
        `email` VARCHAR(150) NULL,
        `address` TEXT NULL,
        `notes` TEXT NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_kv_vendors_name` (`name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
}

// Create uploads directory for design files
$uploadDir = FCPATH . 'uploads/kv_suite/designs/';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
    @file_put_contents($uploadDir . 'index.html', '');
}
