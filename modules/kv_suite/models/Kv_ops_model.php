<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Kv_ops_model (v6.0.0)
 * Modular business-logic model for:
 *  1. Profit & Loss (Laba Rugi Bersih)
 *  2. Workshop Raw Materials Inventory (Stok Bahan Baku)
 *  3. Urgent Alerts (H-1 Deadline SPK & Overdue Invoices/DP)
 *  4. Staff & Reseller Performance + Bonus/Commission
 *  5. Reseller Portal & Online Design Approval (ACC Desain)
 */
class Kv_ops_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensure_tables();
    }

    /**
     * Idempotent schema guard so updates work cleanly on any deployment.
     */
    public function ensure_tables()
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'kv_materials')) {
            $this->db->query("CREATE TABLE `{$p}kv_materials` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `sku` VARCHAR(60) NULL,
                `name` VARCHAR(180) NOT NULL,
                `category` VARCHAR(80) NOT NULL DEFAULT 'Akrilik',
                `unit` VARCHAR(30) NOT NULL DEFAULT 'Lembar',
                `current_stock` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `min_stock` DECIMAL(15,2) NOT NULL DEFAULT 5.00,
                `unit_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `vendor_name` VARCHAR(150) NULL,
                `notes` TEXT NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_kv_mat_cat` (`category`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        }
        if (!$this->db->table_exists($p . 'kv_material_logs')) {
            $this->db->query("CREATE TABLE `{$p}kv_material_logs` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `material_id` INT(11) NOT NULL,
                `type` VARCHAR(10) NOT NULL DEFAULT 'in',
                `qty` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `reference` VARCHAR(120) NULL,
                `notes` VARCHAR(255) NULL,
                `staff_id` INT(11) NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_kv_matlog_mat` (`material_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        }
        if (!$this->db->table_exists($p . 'kv_reseller_orders')) {
            $this->db->query("CREATE TABLE `{$p}kv_reseller_orders` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `client_id` INT(11) NOT NULL,
                `contact_id` INT(11) NULL,
                `product_id` INT(11) NULL,
                `product_name` VARCHAR(200) NOT NULL,
                `qty` INT(11) NOT NULL DEFAULT 1,
                `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `total_estimate` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `notes` TEXT NULL,
                `status` VARCHAR(25) NOT NULL DEFAULT 'pending',
                `invoice_id` INT(11) NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_kv_resord_cli` (`client_id`),
                KEY `idx_kv_resord_st` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        }
        if ($this->db->table_exists($p . 'kv_production_orders') && !$this->db->field_exists('design_approval_status', $p . 'kv_production_orders')) {
            $this->db->query("ALTER TABLE `{$p}kv_production_orders`
                ADD COLUMN `design_approval_status` VARCHAR(20) NOT NULL DEFAULT 'pending' AFTER `revision_notes`,
                ADD COLUMN `design_approved_at` DATETIME NULL AFTER `design_approval_status`;");
        }
        if ($this->db->table_exists($p . 'items') && !$this->db->field_exists('image', $p . 'items')) {
            $this->db->query("ALTER TABLE `{$p}items` ADD COLUMN `image` VARCHAR(255) NULL AFTER `unit`;");
        }
        if ($this->db->table_exists($p . 'kv_materials')) {
            if (!$this->db->field_exists('sell_price', $p . 'kv_materials')) {
                $this->db->query("ALTER TABLE `{$p}kv_materials` ADD COLUMN `sell_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `unit_cost`;");
            }
            if (!$this->db->field_exists('invoice_item_id', $p . 'kv_materials')) {
                $this->db->query("ALTER TABLE `{$p}kv_materials` ADD COLUMN `invoice_item_id` INT(11) NOT NULL DEFAULT 0 AFTER `vendor_name`;");
            }
            if (!$this->db->field_exists('show_price_in_invoice', $p . 'kv_materials')) {
                $this->db->query("ALTER TABLE `{$p}kv_materials` ADD COLUMN `show_price_in_invoice` TINYINT(1) NOT NULL DEFAULT 1 AFTER `invoice_item_id`;");
            }
            if (!$this->db->field_exists('material_date', $p . 'kv_materials')) {
                $this->db->query("ALTER TABLE `{$p}kv_materials` ADD COLUMN `material_date` DATE NULL AFTER `show_price_in_invoice`;");
            }
            $this->backfill_empty_skus();
        }
        if (!$this->db->table_exists($p . 'kv_cashbook_entries')) {
            $this->db->query("CREATE TABLE `{$p}kv_cashbook_entries` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `entry_date` DATE NOT NULL,
                `account_key` VARCHAR(60) NOT NULL,
                `account_name` VARCHAR(120) NOT NULL,
                `entry_type` VARCHAR(25) NOT NULL DEFAULT 'in',
                `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `description` VARCHAR(255) NULL,
                `transfer_group` VARCHAR(40) NULL,
                `staff_id` INT(11) NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_kv_cb_date` (`entry_date`),
                KEY `idx_kv_cb_acc` (`account_key`),
                KEY `idx_kv_cb_grp` (`transfer_group`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        }
    }

    /**
     * Generate a guaranteed-unique SKU like KV-AKR-001 from category/name.
     */
    public function generate_unique_sku($category = '', $name = '', $excludeId = 0)
    {
        $p = db_prefix();
        $source = preg_replace('/[^A-Za-z0-9]/', '', strtoupper(trim((string) $category)));
        if (strlen($source) < 2) {
            $source = preg_replace('/[^A-Za-z0-9]/', '', strtoupper(trim((string) $name)));
        }
        $prefix = 'KV-' . (strlen($source) >= 3 ? substr($source, 0, 3) : str_pad($source ?: 'MAT', 3, 'X'));

        $existing = [];
        $rows = $this->db->select('id, sku')->like('sku', $prefix . '-', 'after')->get($p . 'kv_materials')->result_array();
        $maxSeq = 0;
        foreach ($rows as $r) {
            if ((int) $r['id'] === (int) $excludeId) {
                continue;
            }
            $s = strtoupper(trim((string) ($r['sku'] ?? '')));
            if ($s !== '') {
                $existing[$s] = true;
                if (preg_match('/^' . preg_quote($prefix, '/') . '-(\d+)$/', $s, $m)) {
                    $num = (int) $m[1];
                    if ($num > $maxSeq) {
                        $maxSeq = $num;
                    }
                }
            }
        }

        $seq = $maxSeq + 1;
        do {
            $candidate = $prefix . '-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $seq++;
        } while (isset($existing[$candidate]) || $this->db->where('sku', $candidate)->where('id !=', (int) $excludeId)->count_all_results($p . 'kv_materials') > 0);

        return $candidate;
    }

    /**
     * Auto-fill empty SKUs on existing materials and keep linked invoice items in sync.
     */
    public function backfill_empty_skus()
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'kv_materials')) {
            return 0;
        }
        $emptyRows = $this->db->where("(sku IS NULL OR TRIM(sku) = '')", null, false)
            ->order_by('id', 'ASC')
            ->get($p . 'kv_materials')
            ->result_array();
        if (empty($emptyRows)) {
            return 0;
        }
        $updated = 0;
        foreach ($emptyRows as $row) {
            $newSku = $this->generate_unique_sku($row['category'] ?? '', $row['name'] ?? '', (int) $row['id']);
            $this->db->where('id', (int) $row['id'])->update($p . 'kv_materials', [
                'sku'        => $newSku,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            if (!empty($row['invoice_item_id'])) {
                $this->sync_material_to_invoice_item((int) $row['id']);
            }
            $updated++;
        }
        return $updated;
    }

    // =========================================================================
    // 1. PROFIT & LOSS (LABA RUGI BERSIH)
    // =========================================================================

    public function get_profit_loss($year = null, $month = null)
    {
        $this->db->query("SET sql_mode = ''");
        $p     = db_prefix();
        $year  = (int) ($year ?: date('Y'));
        $month = $month !== null && $month !== '' ? (int) $month : 0; // 0 = full year

        $months = [];
        $monthNames = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        for ($m = 1; $m <= 12; $m++) {
            $months[$m] = [
                'month'       => $m,
                'label'       => $monthNames[$m],
                'revenue'     => 0.0,
                'expenses'    => 0.0,
                'payroll'     => 0.0,
                'net_profit'  => 0.0,
                'margin_pct'  => 0.0,
            ];
        }

        // Revenue from invoice payment records
        $revRows = $this->db->query("SELECT MONTH(date) AS m, COALESCE(SUM(amount),0) AS tot FROM `{$p}invoicepaymentrecords` WHERE YEAR(date) = ? GROUP BY MONTH(date)", [$year])->result_array();
        foreach ($revRows as $r) {
            $m = (int) $r['m'];
            if (isset($months[$m])) {
                $months[$m]['revenue'] = (float) $r['tot'];
            }
        }

        // Expenses from tblexpenses
        $expRows = $this->db->query("SELECT MONTH(date) AS m, COALESCE(SUM(amount),0) AS tot FROM `{$p}expenses` WHERE YEAR(date) = ? GROUP BY MONTH(date)", [$year])->result_array();
        foreach ($expRows as $r) {
            $m = (int) $r['m'];
            if (isset($months[$m])) {
                $months[$m]['expenses'] = (float) $r['tot'];
            }
        }

        // Payroll from tblkv_payroll_slips (avoid double counting slips already linked to an expense_id)
        if ($this->db->table_exists($p . 'kv_payroll_slips')) {
            $payRows = $this->db->query("SELECT CAST(SUBSTRING(period_ym, 6, 2) AS UNSIGNED) AS m, COALESCE(SUM(net_salary),0) AS tot
                FROM `{$p}kv_payroll_slips`
                WHERE period_ym LIKE ? AND status IN ('approved','paid') AND (expense_id IS NULL OR expense_id = 0)
                GROUP BY m", [$year . '-%'])->result_array();
            foreach ($payRows as $r) {
                $m = (int) $r['m'];
                if (isset($months[$m])) {
                    $months[$m]['payroll'] = (float) $r['tot'];
                }
            }
        }

        $totRev = 0.0;
        $totExp = 0.0;
        $totPay = 0.0;
        foreach ($months as $m => &$row) {
            $row['net_profit'] = $row['revenue'] - $row['expenses'] - $row['payroll'];
            $row['margin_pct'] = $row['revenue'] > 0 ? round(($row['net_profit'] / $row['revenue']) * 100, 1) : 0.0;
            if ($month === 0 || $month === $m) {
                $totRev += $row['revenue'];
                $totExp += $row['expenses'];
                $totPay += $row['payroll'];
            }
        }
        unset($row);

        $netProfit = $totRev - $totExp - $totPay;
        $marginPct = $totRev > 0 ? round(($netProfit / $totRev) * 100, 1) : 0.0;

        // Expense breakdown by category
        $catWhere = 'YEAR(e.date) = ' . (int) $year . ($month > 0 ? ' AND MONTH(e.date) = ' . (int) $month : '');
        $expByCat = $this->db->query("SELECT COALESCE(c.name, 'Lainnya') AS category, COALESCE(SUM(e.amount),0) AS total, COUNT(e.id) AS cnt
            FROM `{$p}expenses` e
            LEFT JOIN `{$p}expenses_categories` c ON c.id = e.category
            WHERE {$catWhere}
            GROUP BY e.category
            ORDER BY total DESC
            LIMIT 10")->result_array();

        return [
            'year'       => $year,
            'month'      => $month,
            'revenue'    => $totRev,
            'expenses'   => $totExp,
            'payroll'    => $totPay,
            'net_profit' => $netProfit,
            'margin_pct' => $marginPct,
            'months'     => array_values($months),
            'exp_by_cat' => $expByCat,
        ];
    }

    // =========================================================================
    // 2. WORKSHOP RAW MATERIALS INVENTORY (STOK BAHAN BAKU)
    // =========================================================================

    public function get_materials($category = '', $q = '')
    {
        $p = db_prefix();
        $this->db->from($p . 'kv_materials');
        if ($category !== '') {
            $this->db->where('category', $category);
        }
        if ($q !== '') {
            $this->db->group_start()
                ->like('name', $q)
                ->or_like('sku', $q)
                ->or_like('vendor_name', $q)
                ->or_like('category', $q)
                ->group_end();
        }
        return $this->db->order_by('(current_stock <= min_stock)', 'DESC', false)
            ->order_by('name', 'ASC')
            ->get()->result_array();
    }

    public function get_low_stock_materials($limit = 8)
    {
        $p = db_prefix();
        return $this->db->from($p . 'kv_materials')
            ->where('current_stock <= min_stock', null, false)
            ->order_by('current_stock', 'ASC')
            ->limit((int) $limit)
            ->get()->result_array();
    }

    public function get_recent_material_logs($limit = 15)
    {
        $p = db_prefix();
        return $this->db->select('l.*, m.name AS material_name, m.unit, CONCAT(s.firstname, " ", s.lastname) AS staff_name', false)
            ->from($p . 'kv_material_logs l')
            ->join($p . 'kv_materials m', 'm.id = l.material_id', 'left')
            ->join($p . 'staff s', 's.staffid = l.staff_id', 'left')
            ->order_by('l.id', 'DESC')
            ->limit((int) $limit)
            ->get()->result_array();
    }

    public function get_material_categories()
    {
        $defaults = ['Akrilik', 'Box & Kemasan', 'Kayu & Base', 'Plat Kuningan / Logam', 'Tinta & Consumable UV', 'Lainnya'];
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'kv_settings')) {
            return $defaults;
        }
        $row = $this->db->get_where($p . 'kv_settings', ['name' => 'material_categories'])->row();
        if ($row && !empty($row->value)) {
            $decoded = json_decode((string) $row->value, true);
            if (is_array($decoded) && count($decoded) > 0) {
                return array_values(array_unique(array_filter(array_map('trim', $decoded))));
            }
        }
        return $defaults;
    }

    public function save_material_categories(array $cats)
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'kv_settings')) {
            return false;
        }
        $clean = array_values(array_unique(array_filter(array_map(function ($v) {
            return trim((string) $v);
        }, $cats))));
        if (empty($clean)) {
            $clean = ['Lainnya'];
        }
        $json = json_encode($clean);
        $exists = $this->db->get_where($p . 'kv_settings', ['name' => 'material_categories'])->row();
        if ($exists) {
            $this->db->where('name', 'material_categories')->update($p . 'kv_settings', ['value' => $json]);
        } else {
            $this->db->insert($p . 'kv_settings', ['name' => 'material_categories', 'value' => $json]);
        }
        return true;
    }

    public function add_material_category($name)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return false;
        }
        $cats = $this->get_material_categories();
        foreach ($cats as $c) {
            if (strcasecmp($c, $name) === 0) {
                return true;
            }
        }
        $cats[] = $name;
        return $this->save_material_categories($cats);
    }

    public function delete_material_category($name)
    {
        $name = trim((string) $name);
        $cats = $this->get_material_categories();
        $filtered = array_values(array_filter($cats, function ($c) use ($name) {
            return strcasecmp($c, $name) !== 0;
        }));
        return $this->save_material_categories($filtered);
    }

    public function rename_material_category($oldName, $newName)
    {
        $oldName = trim((string) $oldName);
        $newName = trim((string) $newName);
        if ($oldName === '' || $newName === '') {
            return false;
        }
        $cats = $this->get_material_categories();
        $updated = [];
        $replaced = false;
        foreach ($cats as $c) {
            if (strcasecmp($c, $oldName) === 0) {
                $updated[] = $newName;
                $replaced = true;
            } else {
                $updated[] = $c;
            }
        }
        if (!$replaced) {
            $updated[] = $newName;
        }
        $ok = $this->save_material_categories($updated);
        if ($ok && $this->db->table_exists(db_prefix() . 'kv_materials')) {
            $this->db->where('category', $oldName)->update(db_prefix() . 'kv_materials', [
                'category'   => $newName,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return $ok;
    }

    public function toggle_material_invoice_price($id)
    {
        $p   = db_prefix();
        $mid = (int) $id;
        if ($mid <= 0) {
            return null;
        }
        $mat = $this->db->where('id', $mid)->get($p . 'kv_materials')->row_array();
        if (!$mat) {
            return null;
        }
        $cur = isset($mat['show_price_in_invoice']) ? (int) $mat['show_price_in_invoice'] : 1;
        $newVal = $cur ? 0 : 1;
        $this->db->where('id', $mid)->update($p . 'kv_materials', [
            'show_price_in_invoice' => $newVal,
            'updated_at'            => date('Y-m-d H:i:s'),
        ]);
        $this->sync_material_to_invoice_item($mid);
        return $newVal;
    }

    /**
     * Ensure an item group "Bahan Baku" exists in tblitems_groups and upsert this material into tblitems
     * so it can be selected directly as a Product / Item when creating Invoices.
     */
    public function sync_material_to_invoice_item($materialId)
    {
        $p   = db_prefix();
        $mid = (int) $materialId;
        if ($mid <= 0 || !$this->db->table_exists($p . 'items')) {
            return 0;
        }
        $mat = $this->db->where('id', $mid)->get($p . 'kv_materials')->row_array();
        if (!$mat || trim((string) $mat['name']) === '') {
            return 0;
        }

        // 1. Ensure "Bahan Baku" group exists in tblitems_groups
        $groupId = 0;
        if ($this->db->table_exists($p . 'items_groups')) {
            $grp = $this->db->where('LOWER(name)', 'bahan baku')->get($p . 'items_groups')->row();
            if ($grp) {
                $groupId = (int) $grp->id;
            } else {
                $this->db->insert($p . 'items_groups', ['name' => 'Bahan Baku']);
                $groupId = (int) $this->db->insert_id();
            }
        }

        // 2. Determine item rate (respect show_price_in_invoice toggle; prefer optional sell_price, fallback to unit_cost)
        $showPrice = isset($mat['show_price_in_invoice']) ? (int) $mat['show_price_in_invoice'] : 1;
        $sellPrice = isset($mat['sell_price']) ? (float) $mat['sell_price'] : 0.0;
        $unitCost  = isset($mat['unit_cost']) ? (float) $mat['unit_cost'] : 0.0;
        $rate      = $showPrice ? ($sellPrice > 0 ? $sellPrice : ($unitCost > 0 ? $unitCost : 0.0)) : 0.0;

        $desc = trim((string) $mat['name']);
        $longParts = [];
        if (!empty($mat['category'])) {
            $longParts[] = 'Kategori: ' . $mat['category'];
        }
        if (!empty($mat['sku'])) {
            $longParts[] = 'SKU: ' . $mat['sku'];
        }
        if (!empty($mat['notes'])) {
            $longParts[] = trim((string) $mat['notes']);
        }

        $itemData = [
            'description'      => $desc,
            'long_description' => implode(' | ', $longParts),
            'rate'             => $rate,
            'unit'             => trim((string) ($mat['unit'] ?? 'Pcs')) ?: 'Pcs',
            'group_id'         => $groupId,
        ];

        $linkedId = (int) ($mat['invoice_item_id'] ?? 0);
        if ($linkedId > 0) {
            $exists = $this->db->where('id', $linkedId)->get($p . 'items')->row();
            if ($exists) {
                $this->db->where('id', $linkedId)->update($p . 'items', $itemData);
                return $linkedId;
            }
        }

        // Check if an item with exact same description in Bahan Baku group already exists
        $dup = $this->db->where('description', $desc)->where('group_id', $groupId)->get($p . 'items')->row();
        if ($dup) {
            $itemId = (int) $dup->id;
            $this->db->where('id', $itemId)->update($p . 'items', $itemData);
        } else {
            $this->db->insert($p . 'items', $itemData);
            $itemId = (int) $this->db->insert_id();
        }

        if ($itemId > 0) {
            $this->db->where('id', $mid)->update($p . 'kv_materials', ['invoice_item_id' => $itemId]);
        }
        return $itemId;
    }

    public function sync_all_materials_to_invoice_items()
    {
        $p = db_prefix();
        $rows = $this->db->select('id')->get($p . 'kv_materials')->result_array();
        $count = 0;
        foreach ($rows as $r) {
            if ($this->sync_material_to_invoice_item((int) $r['id']) > 0) {
                $count++;
            }
        }
        return $count;
    }

    public function save_material(array $data)
    {
        $p   = db_prefix();
        $id  = (int) ($data['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $cleanNum = function ($v) {
            $s = trim((string) $v);
            if ($s === '') return 0.0;
            // Strip Indonesian thousand dots if formatted like 3.000.000
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
                $s = str_replace('.', '', $s);
            }
            return (float) $s;
        };
        $matDate = trim((string) ($data['material_date'] ?? ''));
        if ($matDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $matDate)) {
            $matDate = date('Y-m-d');
        }
        $nameVal = trim((string) ($data['name'] ?? ''));
        $catVal  = trim((string) ($data['category'] ?? 'Akrilik')) ?: 'Akrilik';
        $skuVal  = trim((string) ($data['sku'] ?? ''));
        if ($skuVal === '' && $nameVal !== '') {
            $skuVal = $this->generate_unique_sku($catVal, $nameVal, $id);
        }
        $row = [
            'sku'                   => $skuVal,
            'name'                  => $nameVal,
            'category'              => $catVal,
            'unit'                  => trim((string) ($data['unit'] ?? 'Pcs')) ?: 'Pcs',
            'current_stock'         => (float) ($data['current_stock'] ?? 0),
            'min_stock'             => (float) ($data['min_stock'] ?? 5),
            'unit_cost'             => $cleanNum($data['unit_cost'] ?? ''),
            'sell_price'            => $cleanNum($data['sell_price'] ?? ''),
            'vendor_name'           => trim((string) ($data['vendor_name'] ?? '')),
            'show_price_in_invoice' => !empty($data['show_price_in_invoice']) ? 1 : 0,
            'material_date'         => $matDate,
            'notes'                 => trim((string) ($data['notes'] ?? '')),
            'updated_at'            => $now,
        ];
        if ($row['name'] === '') {
            return false;
        }
        if ($id > 0) {
            $this->db->where('id', $id)->update($p . 'kv_materials', $row);
            $savedId = $id;
        } else {
            $row['created_at'] = $now;
            $this->db->insert($p . 'kv_materials', $row);
            $savedId = (int) $this->db->insert_id();
        }

        if ($savedId > 0 && !empty($data['sync_to_invoice'])) {
            $this->sync_material_to_invoice_item($savedId);
        }
        return $savedId;
    }

    public function adjust_stock($material_id, $type, $qty, $reference = '', $notes = '', $staff_id = 0, $log_date = '')
    {
        $p   = db_prefix();
        $mid = (int) $material_id;
        $qty = abs((float) $qty);
        $type = ($type === 'out') ? 'out' : 'in';
        if ($mid <= 0 || $qty <= 0) {
            return false;
        }
        $mat = $this->db->where('id', $mid)->get($p . 'kv_materials')->row_array();
        if (!$mat) {
            return false;
        }
        $newStock = $type === 'in'
            ? ((float) $mat['current_stock'] + $qty)
            : max(0.0, (float) $mat['current_stock'] - $qty);

        $createdAt = ($log_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $log_date))
            ? ($log_date . ' ' . date('H:i:s'))
            : date('Y-m-d H:i:s');

        $this->db->where('id', $mid)->update($p . 'kv_materials', [
            'current_stock' => $newStock,
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $this->db->insert($p . 'kv_material_logs', [
            'material_id' => $mid,
            'type'        => $type,
            'qty'         => $qty,
            'reference'   => trim((string) $reference),
            'notes'       => trim((string) $notes),
            'staff_id'    => (int) $staff_id,
            'created_at'  => $createdAt,
        ]);

        // Notify admins if stock drops to or below minimum threshold
        if ($type === 'out' && $newStock <= (float) ($mat['min_stock'] ?? 0) && function_exists('add_notification')) {
            $admins = $this->db->select('staffid')->where('admin', 1)->where('active', 1)->get($p . 'staff')->result_array();
            $mName = (string) ($mat['name'] ?? 'Bahan Baku');
            $mUnit = (string) ($mat['unit'] ?? 'Pcs');
            foreach ($admins as $ad) {
                add_notification([
                    'description'     => 'Stok bahan baku menipis: ' . $mName . ' tersisa ' . rtrim(rtrim(number_format($newStock, 2, '.', ''), '0'), '.') . ' ' . $mUnit,
                    'touserid'        => (int) $ad['staffid'],
                    'fromcompany'     => 1,
                    'link'            => 'kv_suite/kv_ops/inventory',
                ]);
            }
        }
        return $newStock;
    }

    public function delete_material($id)
    {
        $p   = db_prefix();
        $mid = (int) $id;
        if ($mid <= 0) {
            return false;
        }
        $mat = $this->db->select('invoice_item_id')->where('id', $mid)->get($p . 'kv_materials')->row();
        if ($mat && !empty($mat->invoice_item_id) && $this->db->table_exists($p . 'items')) {
            $this->db->where('id', (int) $mat->invoice_item_id)->delete($p . 'items');
        }
        $this->db->where('material_id', $mid)->delete($p . 'kv_material_logs');
        return $this->db->where('id', $mid)->delete($p . 'kv_materials');
    }

    // =========================================================================
    // 3. URGENT ALERTS (H-1 DEADLINE SPK & OVERDUE INVOICES/DP)
    // =========================================================================

    public function get_urgent_alerts()
    {
        $p = db_prefix();
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $dueSoon  = date('Y-m-d', strtotime('+2 days'));

        $urgentSpks = [];
        if ($this->db->table_exists($p . 'kv_production_orders')) {
            $urgentSpks = $this->db->select('p.id, p.spk_number, p.title, p.stage, p.deadline_date, p.invoice_id, c.company AS client_name, c.phonenumber AS client_phone', false)
                ->from($p . 'kv_production_orders p')
                ->join($p . 'clients c', 'c.userid = p.client_id', 'left')
                ->where_not_in('p.stage', ['completed', 'ready_ship'])
                ->where('p.deadline_date IS NOT NULL', null, false)
                ->where('p.deadline_date <=', $tomorrow)
                ->order_by('p.deadline_date', 'ASC')
                ->limit(8)
                ->get()->result_array();
        }

        $overdueInvs = $this->db->select('i.id, i.prefix, i.number, i.total, i.status, i.duedate, i.clientid, c.company AS client_name, c.phonenumber AS client_phone, COALESCE((SELECT SUM(amount) FROM ' . $p . 'invoicepaymentrecords WHERE invoiceid = i.id), 0) AS paid_amount', false)
            ->from($p . 'invoices i')
            ->join($p . 'clients c', 'c.userid = i.clientid', 'left')
            ->where_in('i.status', [1, 3, 4])
            ->where('i.duedate IS NOT NULL', null, false)
            ->where('i.duedate <=', $dueSoon)
            ->order_by('i.duedate', 'ASC')
            ->limit(8)
            ->get()->result_array();

        $lowStock = $this->get_low_stock_materials(6);

        return [
            'urgent_spks'   => $urgentSpks,
            'overdue_invs'  => $overdueInvs,
            'low_stock'     => $lowStock,
        ];
    }

    // =========================================================================
    // 4. RESELLER PORTAL & ONLINE DESIGN APPROVAL (ACC DESAIN)
    // =========================================================================

    public function get_client_spks_for_portal($client_id)
    {
        $p = db_prefix();
        if (!$this->db->table_exists($p . 'kv_production_orders')) {
            return [];
        }
        return $this->db->select('p.*, i.prefix, i.number', false)
            ->from($p . 'kv_production_orders p')
            ->join($p . 'invoices i', 'i.id = p.invoice_id', 'left')
            ->where('p.client_id', (int) $client_id)
            ->order_by('p.id', 'DESC')
            ->limit(25)
            ->get()->result_array();
    }

    public function submit_design_approval($spk_id, $client_id, $decision, $note = '')
    {
        $p   = db_prefix();
        $sid = (int) $spk_id;
        $cid = (int) $client_id;
        if ($sid <= 0 || $cid <= 0) {
            return false;
        }
        $spk = $this->db->where('id', $sid)->where('client_id', $cid)->get($p . 'kv_production_orders')->row_array();
        if (!$spk) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        if ($decision === 'approved') {
            $update = [
                'design_approval_status' => 'approved',
                'design_approved_at'     => $now,
                'updated_at'             => $now,
            ];
            // Automatically move to Cetak UV / Cutting if currently in design_queue or client_approval
            if (in_array($spk['stage'], ['design_queue', 'client_approval'], true)) {
                $update['stage'] = 'uv_cutting';
            }
            if (trim($note) !== '') {
                $update['revision_notes'] = trim($note);
            }
            return $this->db->where('id', $sid)->update($p . 'kv_production_orders', $update);
        }

        // Revision requested
        return $this->db->where('id', $sid)->update($p . 'kv_production_orders', [
            'design_approval_status' => 'revision',
            'stage'                  => 'design_queue',
            'revision_notes'         => trim((string) $note) ?: 'Klien meminta revisi desain',
            'updated_at'             => $now,
        ]);
    }

    public function get_reseller_catalog_items()
    {
        $p = db_prefix();
        $hasImg = $this->db->field_exists('image', $p . 'items');
        $sel = 'id, description, long_description, rate, unit' . ($hasImg ? ', image' : '');
        $items = $this->db->select($sel)
            ->from($p . 'items')
            ->order_by('description', 'ASC')
            ->limit(80)
            ->get()->result_array();

        $tiersByItem = [];
        if ($this->db->table_exists($p . 'kv_price_tiers')) {
            $tiers = $this->db->order_by('min_qty', 'ASC')->get($p . 'kv_price_tiers')->result_array();
            foreach ($tiers as $t) {
                $tiersByItem[(int) $t['item_id']][] = $t;
            }
        }
        foreach ($items as &$it) {
            $it['tiers'] = $tiersByItem[(int) $it['id']] ?? [];
        }
        unset($it);
        return $items;
    }

    public function create_reseller_order($client_id, $contact_id, array $data)
    {
        $p     = db_prefix();
        $pid   = (int) ($data['product_id'] ?? 0);
        $qty   = max(1, (int) ($data['qty'] ?? 1));
        $notes = trim((string) ($data['notes'] ?? ''));
        $pname = trim((string) ($data['product_name'] ?? ''));
        $price = (float) ($data['unit_price'] ?? 0);

        if ($pid > 0) {
            $item = $this->db->where('id', $pid)->get($p . 'items')->row_array();
            if ($item) {
                $pname = (string) $item['description'];
                $price = (float) $item['rate'];
                if ($this->db->table_exists($p . 'kv_price_tiers')) {
                    $tier = $this->db->where('item_id', $pid)
                        ->where('min_qty <=', $qty)
                        ->group_start()
                            ->where('max_qty IS NULL', null, false)
                            ->or_where('max_qty >=', $qty)
                        ->group_end()
                        ->order_by('min_qty', 'DESC')
                        ->limit(1)
                        ->get($p . 'kv_price_tiers')->row_array();
                    if ($tier && (float) $tier['unit_price'] > 0) {
                        $price = (float) $tier['unit_price'];
                    }
                }
            }
        }
        if ($pname === '') {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $this->db->insert($p . 'kv_reseller_orders', [
            'client_id'      => (int) $client_id,
            'contact_id'     => (int) $contact_id,
            'product_id'     => $pid ?: null,
            'product_name'   => $pname,
            'qty'            => $qty,
            'unit_price'     => $price,
            'total_estimate' => $price * $qty,
            'notes'          => $notes,
            'status'         => 'pending',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $orderId = (int) $this->db->insert_id();
        if ($orderId > 0 && function_exists('add_notification')) {
            $admins = $this->db->select('staffid')->where('admin', 1)->where('active', 1)->get($p . 'staff')->result_array();
            foreach ($admins as $ad) {
                add_notification([
                    'description' => 'Pesanan reseller baru masuk: ' . $pname . ' (' . $qty . ' pcs)',
                    'touserid'    => (int) $ad['staffid'],
                    'fromcompany' => 1,
                    'link'        => 'kv_suite/kv_ops/reseller_orders',
                ]);
            }
        }
        return $orderId;
    }

    public function get_reseller_orders($client_id = 0, $status = '')
    {
        $p = db_prefix();
        $this->db->select('o.*, c.company AS client_name, c.phonenumber AS client_phone', false)
            ->from($p . 'kv_reseller_orders o')
            ->join($p . 'clients c', 'c.userid = o.client_id', 'left');
        if ((int) $client_id > 0) {
            $this->db->where('o.client_id', (int) $client_id);
        }
        if ($status !== '') {
            $this->db->where('o.status', $status);
        }
        return $this->db->order_by('o.id', 'DESC')->limit(100)->get()->result_array();
    }

    public function update_reseller_order_status($id, $status)
    {
        $p = db_prefix();
        $allowed = ['pending', 'processed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            return false;
        }
        return $this->db->where('id', (int) $id)->update($p . 'kv_reseller_orders', [
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function delete_reseller_order($id)
    {
        $p = db_prefix();
        $oid = (int) $id;
        if ($oid <= 0) {
            return false;
        }
        return $this->db->where('id', $oid)->delete($p . 'kv_reseller_orders');
    }

    // =========================================================================
    // 5. KALENDER JADWAL PRODUKSI & PENGIRIMAN (DEADLINE CALENDAR)
    // =========================================================================

    public function get_deadline_calendar($year = null, $month = null, $filter = 'all')
    {
        $p     = db_prefix();
        $year  = ($year && (int) $year >= 2020 && (int) $year <= 2035) ? (int) $year : (int) date('Y');
        $month = ($month && (int) $month >= 1 && (int) $month <= 12) ? (int) $month : (int) date('n');
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end   = date('Y-m-t', strtotime($start));
        $today = date('Y-m-d');
        $tmrw  = date('Y-m-d', strtotime('+1 day'));

        $eventsByDay = [];
        $dailyQty    = [];
        $dailySpkCnt = [];
        $kpi = [
            'spk_month'    => 0,
            'spk_urgent'   => 0,
            'spk_due_soon' => 0,
            'ship_month'   => 0,
        ];

        // 1. SPK Production Deadlines
        if (($filter === 'all' || $filter === 'spk') && $this->db->table_exists($p . 'kv_production_orders')) {
            $spks = $this->db->select('p.id, p.spk_number, p.title, p.qty_total, p.stage, p.priority, p.deadline_date, p.invoice_id, c.company AS client_name', false)
                ->from($p . 'kv_production_orders p')
                ->join($p . 'clients c', 'c.userid = p.client_id', 'left')
                ->where('p.deadline_date >=', $start)
                ->where('p.deadline_date <=', $end)
                ->order_by('p.deadline_date', 'ASC')
                ->order_by('FIELD(p.priority, "express","urgent","normal")', '', false)
                ->get()->result_array();

            $stages = function_exists('kv_production_stages') ? kv_production_stages() : [];
            foreach ($spks as $s) {
                $d = substr((string) $s['deadline_date'], 0, 10);
                $st = (string) ($s['stage'] ?? 'design_queue');
                $pr = (string) ($s['priority'] ?? 'normal');
                $isDone = ($st === 'completed');

                $kpi['spk_month']++;
                if (!$isDone && in_array($pr, ['express', 'urgent'], true)) {
                    $kpi['spk_urgent']++;
                }
                if (!$isDone && $d <= $tmrw && $d >= $today) {
                    $kpi['spk_due_soon']++;
                }

                $color = '#2563eb';
                $bg    = '#eff6ff';
                if ($isDone) {
                    $color = '#047857';
                    $bg    = '#ecfdf5';
                } elseif ($pr === 'express' || ($d < $today && !$isDone)) {
                    $color = '#b91c1c';
                    $bg    = '#fef2f2';
                } elseif ($pr === 'urgent') {
                    $color = '#b45309';
                    $bg    = '#fffbeb';
                }

                $dailySpkCnt[$d] = ($dailySpkCnt[$d] ?? 0) + 1;
                $dailyQty[$d]    = ($dailyQty[$d] ?? 0) + (int) ($s['qty_total'] ?? 0);

                $eventsByDay[$d][] = [
                    'kind'        => 'spk',
                    'id'          => (int) $s['id'],
                    'date'        => $d,
                    'code'        => (string) ($s['spk_number'] ?: ('SPK-' . $s['id'])),
                    'title'       => (string) ($s['title'] ?: 'Pesanan Produksi'),
                    'client_name' => (string) ($s['client_name'] ?: '-'),
                    'qty'         => (int) ($s['qty_total'] ?? 0),
                    'stage'       => $st,
                    'stage_label' => (string) ($stages[$st]['label'] ?? $st),
                    'priority'    => $pr,
                    'color'       => $color,
                    'bg'          => $bg,
                    'url_main'    => admin_url('kv_suite/production'),
                    'url_print'   => admin_url('kv_suite/print_spk/' . (int) $s['id']),
                ];
            }
        }

        // 2. Shipments Schedule
        if (($filter === 'all' || $filter === 'shipping') && $this->db->table_exists($p . 'kv_shipments')) {
            $ships = $this->db->select('s.id, s.courier, s.tracking_number, s.status, s.shipped_at, s.created_at, s.recipient_name, c.company AS client_name', false)
                ->from($p . 'kv_shipments s')
                ->join($p . 'clients c', 'c.userid = s.client_id', 'left')
                ->where("DATE(COALESCE(s.shipped_at, s.created_at)) >=", $start)
                ->where("DATE(COALESCE(s.shipped_at, s.created_at)) <=", $end)
                ->order_by('s.id', 'DESC')
                ->get()->result_array();

            $shipStatuses = function_exists('kv_shipment_statuses') ? kv_shipment_statuses() : [];
            foreach ($ships as $sh) {
                $rawD = !empty($sh['shipped_at']) ? $sh['shipped_at'] : $sh['created_at'];
                $d = substr((string) $rawD, 0, 10);
                $st = (string) ($sh['status'] ?? 'packing');
                $kpi['ship_month']++;

                $eventsByDay[$d][] = [
                    'kind'        => 'shipping',
                    'id'          => (int) $sh['id'],
                    'date'        => $d,
                    'code'        => (string) ($sh['courier'] ?: 'Pengiriman'),
                    'title'       => (string) ($sh['tracking_number'] ? ('Resi: ' . $sh['tracking_number']) : ('Kirim #' . $sh['id'])),
                    'client_name' => (string) ($sh['recipient_name'] ?: ($sh['client_name'] ?: '-')),
                    'qty'         => 0,
                    'stage'       => $st,
                    'stage_label' => (string) ($shipStatuses[$st]['label'] ?? ucfirst($st)),
                    'priority'    => 'normal',
                    'color'       => '#0f766e',
                    'bg'          => '#f0fdfa',
                    'url_main'    => admin_url('kv_suite/shipping'),
                    'url_print'   => admin_url('kv_suite/print_label/' . (int) $sh['id']),
                ];
            }
        }

        return [
            'year'          => $year,
            'month'         => $month,
            'start'         => $start,
            'end'           => $end,
            'days_in_month' => (int) date('t', strtotime($start)),
            'first_dow'     => (int) date('N', strtotime($start)), // 1 (Mon) .. 7 (Sun)
            'events_by_day' => $eventsByDay,
            'daily_qty'     => $dailyQty,
            'daily_spk_cnt' => $dailySpkCnt,
            'kpi'           => $kpi,
        ];
    }

    // =========================================================================
    // 6. BUKU KAS & REKONSILIASI SALDO PER REKENING BANK / TUNAI
    // =========================================================================

    public function get_cashbook_accounts()
    {
        $p = db_prefix();
        $accounts = [];

        if ($this->db->table_exists($p . 'payment_modes')) {
            $modes = $this->db->where('active', 1)->order_by('id', 'ASC')->get($p . 'payment_modes')->result_array();
            foreach ($modes as $m) {
                $id = (string) (int) $m['id'];
                $name = trim((string) ($m['name'] ?? ''));
                if ($name === '') continue;
                $color = '#071A3F';
                $low = strtolower($name);
                if (strpos($low, 'bca') !== false) $color = '#005BAA';
                elseif (strpos($low, 'bri') !== false) $color = '#00529B';
                elseif (strpos($low, 'mandiri') !== false) $color = '#D97706';
                elseif (strpos($low, 'bni') !== false) $color = '#EA580C';
                elseif (strpos($low, 'bsi') !== false) $color = '#00A39D';
                elseif (strpos($low, 'tunai') !== false || strpos($low, 'cash') !== false) $color = '#059669';
                $accounts['pm_' . $id] = [
                    'key'        => 'pm_' . $id,
                    'mode_id'    => (int) $m['id'],
                    'name'       => $name,
                    'color'      => $color,
                    'opening'    => 0.0,
                    'in_total'   => 0.0,
                    'out_total'  => 0.0,
                    'balance'    => 0.0,
                ];
            }
        }

        // Always provide Kas Tunai fallback if not in payment_modes
        $hasCash = false;
        foreach ($accounts as $a) {
            $low = strtolower($a['name']);
            if (strpos($low, 'tunai') !== false || strpos($low, 'cash') !== false) {
                $hasCash = true;
                break;
            }
        }
        if (!$hasCash) {
            $accounts['kas_tunai'] = [
                'key'       => 'kas_tunai',
                'mode_id'   => 0,
                'name'      => 'Kas Tunai Workshop',
                'color'     => '#059669',
                'opening'   => 0.0,
                'in_total'  => 0.0,
                'out_total' => 0.0,
                'balance'   => 0.0,
            ];
        }

        return $accounts;
    }

    public function get_cashbook_summary($dateFrom = '', $dateTo = '', $accountFilter = '')
    {
        $p = db_prefix();
        if ($dateFrom === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
            $dateFrom = date('Y-m-01');
        }
        if ($dateTo === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
            $dateTo = date('Y-m-t');
        }

        $accounts = $this->get_cashbook_accounts();
        $modeIdToKey = [];
        foreach ($accounts as $k => $acc) {
            if ($acc['mode_id'] > 0) {
                $modeIdToKey[(string) $acc['mode_id']] = $k;
            }
        }
        $defaultCashKey = isset($accounts['kas_tunai']) ? 'kas_tunai' : array_key_first($accounts);

        $resolveKey = function ($modeVal) use ($modeIdToKey, $accounts, $defaultCashKey) {
            $mv = trim((string) $modeVal);
            if ($mv !== '' && isset($modeIdToKey[$mv])) {
                return $modeIdToKey[$mv];
            }
            if ($mv !== '' && isset($accounts[$mv])) {
                return $mv;
            }
            return $defaultCashKey;
        };

        $ledger = [];

        // 1. All-time balances per account + period ledger from Invoice Payments (Kas Masuk)
        $payRows = $this->db->select('pr.id, pr.invoiceid, pr.amount, pr.paymentmode, pr.date, pr.note, i.prefix, i.number, c.company AS client_name', false)
            ->from($p . 'invoicepaymentrecords pr')
            ->join($p . 'invoices i', 'i.id = pr.invoiceid', 'left')
            ->join($p . 'clients c', 'c.userid = i.clientid', 'left')
            ->where('pr.date <=', $dateTo)
            ->order_by('pr.date', 'DESC')
            ->order_by('pr.id', 'DESC')
            ->get()->result_array();

        foreach ($payRows as $pr) {
            $k = $resolveKey($pr['paymentmode']);
            if (!$k || !isset($accounts[$k])) continue;
            $amt = (float) $pr['amount'];
            $d   = substr((string) $pr['date'], 0, 10);
            if ($d < $dateFrom) {
                $accounts[$k]['opening'] += $amt;
            } else {
                $accounts[$k]['in_total'] += $amt;
                if ($accountFilter === '' || $accountFilter === $k) {
                    $invNo = ($pr['prefix'] ?? 'INV-') . str_pad((string) ($pr['number'] ?? $pr['invoiceid']), 5, '0', STR_PAD_LEFT);
                    $ledger[] = [
                        'date'         => $d,
                        'sort_id'      => 1000000 + (int) $pr['id'],
                        'account_key'  => $k,
                        'account_name' => $accounts[$k]['name'],
                        'source'       => 'Pembayaran Faktur',
                        'source_badge' => 'success',
                        'description'  => $invNo . ' - ' . ($pr['client_name'] ?: 'Pelanggan') . (!empty($pr['note']) ? ' (' . $pr['note'] . ')' : ''),
                        'in'           => $amt,
                        'out'          => 0.0,
                        'entry_id'     => 0,
                        'link'         => admin_url('payments/payment/' . (int) $pr['id']),
                    ];
                }
            }
        }

        // 2. Expenses (Kas Keluar)
        $expRows = $this->db->select('e.id, e.amount, e.paymentmode, e.date, e.expense_name, e.note, c.name AS cat_name', false)
            ->from($p . 'expenses e')
            ->join($p . 'expenses_categories c', 'c.id = e.category', 'left')
            ->where('e.date <=', $dateTo)
            ->order_by('e.date', 'DESC')
            ->order_by('e.id', 'DESC')
            ->get()->result_array();

        foreach ($expRows as $ex) {
            $k = $resolveKey($ex['paymentmode']);
            if (!$k || !isset($accounts[$k])) continue;
            $amt = (float) $ex['amount'];
            $d   = substr((string) $ex['date'], 0, 10);
            if ($d < $dateFrom) {
                $accounts[$k]['opening'] -= $amt;
            } else {
                $accounts[$k]['out_total'] += $amt;
                if ($accountFilter === '' || $accountFilter === $k) {
                    $desc = trim((string) ($ex['expense_name'] ?: ($ex['cat_name'] ?: 'Pengeluaran')));
                    if (!empty($ex['note'])) {
                        $desc .= ' - ' . $ex['note'];
                    }
                    $ledger[] = [
                        'date'         => $d,
                        'sort_id'      => 2000000 + (int) $ex['id'],
                        'account_key'  => $k,
                        'account_name' => $accounts[$k]['name'],
                        'source'       => 'Pengeluaran',
                        'source_badge' => 'danger',
                        'description'  => $desc,
                        'in'           => 0.0,
                        'out'          => $amt,
                        'entry_id'     => 0,
                        'link'         => admin_url('expenses/list_expenses/' . (int) $ex['id']),
                    ];
                }
            }
        }

        // 3. Manual Cashbook Entries (Saldo Awal, Mutasi Manual, Pindah Buku)
        if ($this->db->table_exists($p . 'kv_cashbook_entries')) {
            $cbRows = $this->db->where('entry_date <=', $dateTo)
                ->order_by('entry_date', 'DESC')
                ->order_by('id', 'DESC')
                ->get($p . 'kv_cashbook_entries')->result_array();

            foreach ($cbRows as $cb) {
                $k = $resolveKey($cb['account_key']);
                if (!$k || !isset($accounts[$k])) continue;
                $amt  = (float) $cb['amount'];
                $type = (string) $cb['entry_type'];
                $d    = substr((string) $cb['entry_date'], 0, 10);
                $isIn = in_array($type, ['opening', 'in', 'transfer_in'], true);

                if ($type === 'opening' || $d < $dateFrom) {
                    $accounts[$k]['opening'] += ($isIn ? $amt : -$amt);
                } else {
                    if ($isIn) {
                        $accounts[$k]['in_total'] += $amt;
                    } else {
                        $accounts[$k]['out_total'] += $amt;
                    }
                }

                if ($d >= $dateFrom && ($accountFilter === '' || $accountFilter === $k)) {
                    $srcMap = [
                        'opening'      => ['Saldo Awal', 'info'],
                        'in'           => ['Kas Masuk Manual', 'success'],
                        'out'          => ['Kas Keluar Manual', 'warning'],
                        'transfer_in'  => ['Pindah Buku (Masuk)', 'primary'],
                        'transfer_out' => ['Pindah Buku (Keluar)', 'default'],
                    ];
                    $sm = $srcMap[$type] ?? ['Mutasi Kas', 'default'];
                    $ledger[] = [
                        'date'         => $d,
                        'sort_id'      => 3000000 + (int) $cb['id'],
                        'account_key'  => $k,
                        'account_name' => $accounts[$k]['name'],
                        'source'       => $sm[0],
                        'source_badge' => $sm[1],
                        'description'  => (string) ($cb['description'] ?: $sm[0]),
                        'in'           => $isIn ? $amt : 0.0,
                        'out'          => $isIn ? 0.0 : $amt,
                        'entry_id'     => (int) $cb['id'],
                        'link'         => '',
                    ];
                }
            }
        }

        // Compute ending balance per account & grand totals
        $grandBalance = 0.0;
        $periodIn     = 0.0;
        $periodOut    = 0.0;
        foreach ($accounts as &$acc) {
            $acc['balance'] = $acc['opening'] + $acc['in_total'] - $acc['out_total'];
            $grandBalance += $acc['balance'];
            if ($accountFilter === '' || $accountFilter === $acc['key']) {
                $periodIn  += $acc['in_total'];
                $periodOut += $acc['out_total'];
            }
        }
        unset($acc);

        usort($ledger, function ($a, $b) {
            if ($a['date'] === $b['date']) {
                return $b['sort_id'] <=> $a['sort_id'];
            }
            return strcmp($b['date'], $a['date']);
        });

        return [
            'date_from'     => $dateFrom,
            'date_to'       => $dateTo,
            'account'       => $accountFilter,
            'accounts'      => $accounts,
            'ledger'        => array_slice($ledger, 0, 250),
            'grand_balance' => $grandBalance,
            'period_in'     => $periodIn,
            'period_out'    => $periodOut,
            'period_net'    => $periodIn - $periodOut,
        ];
    }

    public function save_cashbook_entry(array $data, $staffId = 0)
    {
        $p = db_prefix();
        $accounts = $this->get_cashbook_accounts();
        $accKey = trim((string) ($data['account_key'] ?? ''));
        if (!isset($accounts[$accKey])) {
            return false;
        }
        $rawAmt = trim((string) ($data['amount'] ?? '0'));
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawAmt)) {
            $rawAmt = str_replace('.', '', $rawAmt);
        }
        $amt = abs((float) $rawAmt);
        if ($amt <= 0) {
            return false;
        }
        $type = trim((string) ($data['entry_type'] ?? 'in'));
        if (!in_array($type, ['opening', 'in', 'out'], true)) {
            $type = 'in';
        }
        $date = trim((string) ($data['entry_date'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }
        $this->db->insert($p . 'kv_cashbook_entries', [
            'entry_date'     => $date,
            'account_key'    => $accKey,
            'account_name'   => $accounts[$accKey]['name'],
            'entry_type'     => $type,
            'amount'         => $amt,
            'description'    => trim((string) ($data['description'] ?? '')),
            'transfer_group' => null,
            'staff_id'       => (int) $staffId,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function transfer_cashbook(array $data, $staffId = 0)
    {
        $p = db_prefix();
        $accounts = $this->get_cashbook_accounts();
        $fromKey = trim((string) ($data['from_account'] ?? ''));
        $toKey   = trim((string) ($data['to_account'] ?? ''));
        if (!isset($accounts[$fromKey]) || !isset($accounts[$toKey]) || $fromKey === $toKey) {
            return false;
        }
        $rawAmt = trim((string) ($data['amount'] ?? '0'));
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawAmt)) {
            $rawAmt = str_replace('.', '', $rawAmt);
        }
        $amt = abs((float) $rawAmt);
        if ($amt <= 0) {
            return false;
        }
        $date = trim((string) ($data['entry_date'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }
        $note = trim((string) ($data['description'] ?? ''));
        $grp  = 'TRF-' . date('YmdHis') . '-' . bin2hex(random_bytes(2));
        $now  = date('Y-m-d H:i:s');

        $this->db->insert($p . 'kv_cashbook_entries', [
            'entry_date'     => $date,
            'account_key'    => $fromKey,
            'account_name'   => $accounts[$fromKey]['name'],
            'entry_type'     => 'transfer_out',
            'amount'         => $amt,
            'description'    => 'Pindah buku ke ' . $accounts[$toKey]['name'] . ($note !== '' ? ' - ' . $note : ''),
            'transfer_group' => $grp,
            'staff_id'       => (int) $staffId,
            'created_at'     => $now,
        ]);
        $this->db->insert($p . 'kv_cashbook_entries', [
            'entry_date'     => $date,
            'account_key'    => $toKey,
            'account_name'   => $accounts[$toKey]['name'],
            'entry_type'     => 'transfer_in',
            'amount'         => $amt,
            'description'    => 'Pindah buku dari ' . $accounts[$fromKey]['name'] . ($note !== '' ? ' - ' . $note : ''),
            'transfer_group' => $grp,
            'staff_id'       => (int) $staffId,
            'created_at'     => $now,
        ]);
        return true;
    }

    public function delete_cashbook_entry($id)
    {
        $p = db_prefix();
        $eid = (int) $id;
        if ($eid <= 0) {
            return false;
        }
        $row = $this->db->where('id', $eid)->get($p . 'kv_cashbook_entries')->row_array();
        if (!$row) {
            return false;
        }
        if (!empty($row['transfer_group'])) {
            return $this->db->where('transfer_group', $row['transfer_group'])->delete($p . 'kv_cashbook_entries');
        }
        return $this->db->where('id', $eid)->delete($p . 'kv_cashbook_entries');
    }
}
