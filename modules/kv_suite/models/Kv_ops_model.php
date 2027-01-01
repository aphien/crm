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
    // 4. PERFORMANCE & BONUS (STAFF & RESELLER)
    // =========================================================================

    public function get_performance_report($period_month = null, $commission_pct = 5.0, $spk_bonus = 15000.0)
    {
        $this->db->query("SET sql_mode = ''");
        $p = db_prefix();
        $ym = ($period_month && preg_match('/^\d{4}-\d{2}$/', $period_month)) ? $period_month : date('Y-m');
        $commission_pct = max(0.0, min(50.0, (float) $commission_pct));
        $spk_bonus      = max(0.0, (float) $spk_bonus);

        // Staff SPK performance
        $staffPerf = [];
        if ($this->db->table_exists($p . 'kv_production_orders')) {
            $rows = $this->db->query("SELECT s.staffid, CONCAT(s.firstname, ' ', s.lastname) AS staff_name, s.email,
                    COUNT(p.id) AS total_spk,
                    SUM(CASE WHEN p.stage IN ('ready_ship','completed') THEN 1 ELSE 0 END) AS done_spk,
                    SUM(CASE WHEN p.stage NOT IN ('ready_ship','completed') THEN 1 ELSE 0 END) AS active_spk,
                    COALESCE(SUM(p.qty_total), 0) AS total_qty
                FROM `{$p}staff` s
                LEFT JOIN `{$p}kv_production_orders` p ON p.assigned_staff_id = s.staffid AND DATE_FORMAT(p.created_at, '%Y-%m') = ?
                WHERE s.active = 1
                GROUP BY s.staffid
                ORDER BY done_spk DESC, total_spk DESC", [$ym])->result_array();
            foreach ($rows as $r) {
                $done = (int) $r['done_spk'];
                $r['suggested_bonus'] = $done * $spk_bonus;
                $staffPerf[] = $r;
            }
        }

        // Reseller sales & commission leaderboard
        $resellerPerf = $this->db->query("SELECT c.userid, c.company, c.phonenumber,
                COUNT(DISTINCT i.id) AS invoice_count,
                COALESCE(SUM(pr.amount), 0) AS paid_revenue
            FROM `{$p}clients` c
            JOIN `{$p}customer_groups` cg ON cg.customer_id = c.userid
            JOIN `{$p}customers_groups` g ON g.id = cg.groupid AND LOWER(g.name) = 'reseller'
            LEFT JOIN `{$p}invoices` i ON i.clientid = c.userid AND i.status != 5
            LEFT JOIN `{$p}invoicepaymentrecords` pr ON pr.invoiceid = i.id AND DATE_FORMAT(pr.date, '%Y-%m') = ?
            GROUP BY c.userid
            ORDER BY paid_revenue DESC, invoice_count DESC", [$ym])->result_array();

        foreach ($resellerPerf as &$rp) {
            $rp['commission_amount'] = round(((float) $rp['paid_revenue'] * $commission_pct) / 100, 0);
        }
        unset($rp);

        return [
            'period_month'   => $ym,
            'commission_pct' => $commission_pct,
            'spk_bonus'      => $spk_bonus,
            'staff_perf'     => $staffPerf,
            'reseller_perf'  => $resellerPerf,
        ];
    }

    // =========================================================================
    // 5. RESELLER PORTAL & ONLINE DESIGN APPROVAL (ACC DESAIN)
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
        return (int) $this->db->insert_id();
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
}
