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
        if (!$this->db->table_exists($p . 'kv_payment_proofs')) {
            $this->db->query("CREATE TABLE `{$p}kv_payment_proofs` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `invoice_id` INT(11) NOT NULL,
                `invoice_number` VARCHAR(80) NOT NULL,
                `client_id` INT(11) NULL,
                `sender_name` VARCHAR(150) NOT NULL,
                `bank_name` VARCHAR(80) NOT NULL DEFAULT 'Transfer Bank',
                `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `proof_file` VARCHAR(255) NULL,
                `notes` TEXT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
                `reviewed_by` INT(11) NULL,
                `reviewed_at` DATETIME NULL,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_kv_pp_inv` (`invoice_id`),
                KEY `idx_kv_pp_st` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        }
        if (!$this->db->table_exists($p . 'kv_qc_returns')) {
            $this->db->query("CREATE TABLE `{$p}kv_qc_returns` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `invoice_id` INT(11) NULL,
                `spk_number` VARCHAR(80) NULL,
                `client_name` VARCHAR(180) NOT NULL,
                `issue_type` VARCHAR(80) NOT NULL DEFAULT 'Cacat Cetak',
                `description` TEXT NOT NULL,
                `replacement_cost` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `status` VARCHAR(20) NOT NULL DEFAULT 'open',
                `created_by` INT(11) NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx_kv_qc_st` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        }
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

    public function save_material(array $data)
    {
        $p   = db_prefix();
        $id  = (int) ($data['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $row = [
            'sku'           => trim((string) ($data['sku'] ?? '')),
            'name'          => trim((string) ($data['name'] ?? '')),
            'category'      => trim((string) ($data['category'] ?? 'Akrilik')) ?: 'Akrilik',
            'unit'          => trim((string) ($data['unit'] ?? 'Pcs')) ?: 'Pcs',
            'current_stock' => (float) ($data['current_stock'] ?? 0),
            'min_stock'     => (float) ($data['min_stock'] ?? 5),
            'unit_cost'     => (float) ($data['unit_cost'] ?? 0),
            'vendor_name'   => trim((string) ($data['vendor_name'] ?? '')),
            'notes'         => trim((string) ($data['notes'] ?? '')),
            'updated_at'    => $now,
        ];
        if ($row['name'] === '') {
            return false;
        }
        if ($id > 0) {
            $this->db->where('id', $id)->update($p . 'kv_materials', $row);
            return $id;
        }
        $row['created_at'] = $now;
        $this->db->insert($p . 'kv_materials', $row);
        return (int) $this->db->insert_id();
    }

    public function adjust_stock($material_id, $type, $qty, $reference = '', $notes = '', $staff_id = 0)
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
            'created_at'  => date('Y-m-d H:i:s'),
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
        $items = $this->db->select('id, description, long_description, rate, unit')
            ->from($p . 'items')
            ->order_by('description', 'ASC')
            ->limit(60)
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

    // =========================================================================
    // 6. CLIENT PAYMENT PROOFS (UPLOAD BUKTI TRANSFER & VERIFIKASI)
    // =========================================================================

    public function create_payment_proof(array $data)
    {
        $p = db_prefix();
        $invId = (int) ($data['invoice_id'] ?? 0);
        $amount = (float) ($data['amount'] ?? 0);
        $sender = trim((string) ($data['sender_name'] ?? ''));
        if ($invId <= 0 || $amount <= 0 || $sender === '') {
            return false;
        }
        $this->db->insert($p . 'kv_payment_proofs', [
            'invoice_id'     => $invId,
            'invoice_number' => trim((string) ($data['invoice_number'] ?? ('INV-' . $invId))),
            'client_id'      => !empty($data['client_id']) ? (int) $data['client_id'] : null,
            'sender_name'    => $sender,
            'bank_name'      => trim((string) ($data['bank_name'] ?? 'Transfer Bank')) ?: 'Transfer Bank',
            'amount'         => $amount,
            'proof_file'     => trim((string) ($data['proof_file'] ?? '')),
            'notes'          => trim((string) ($data['notes'] ?? '')),
            'status'         => 'pending',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insert_id();
    }

    public function get_payment_proofs($status = '')
    {
        $p = db_prefix();
        $this->db->select('pp.*, c.company AS client_name, c.phonenumber AS client_phone', false)
            ->from($p . 'kv_payment_proofs pp')
            ->join($p . 'clients c', 'c.userid = pp.client_id', 'left');
        if ($status !== '') {
            $this->db->where('pp.status', $status);
        }
        return $this->db->order_by("FIELD(pp.status, 'pending', 'approved', 'rejected')", '', false)
            ->order_by('pp.id', 'DESC')
            ->limit(100)
            ->get()->result_array();
    }

    public function approve_payment_proof($id, $staff_id)
    {
        $p = db_prefix();
        $row = $this->db->where('id', (int) $id)->get($p . 'kv_payment_proofs')->row_array();
        if (!$row || $row['status'] !== 'pending') {
            return false;
        }
        $this->load->model('payments_model');
        $modeRow = $this->db->where('active', 1)->order_by('id', 'ASC')->get($p . 'payment_modes')->row();
        $modeId  = $modeRow ? (int) $modeRow->id : 1;

        $paymentId = $this->payments_model->add([
            'invoiceid'     => (int) $row['invoice_id'],
            'amount'        => (float) $row['amount'],
            'date'          => date('Y-m-d'),
            'paymentmode'   => $modeId,
            'paymentmethod' => $row['bank_name'],
            'transactionid' => 'PROOF-' . (int) $row['id'],
            'note'          => 'Verifikasi bukti transfer dari ' . $row['sender_name'] . ($row['notes'] ? ' (' . $row['notes'] . ')' : ''),
            'do_not_send_email_template' => true,
        ]);

        if ($paymentId) {
            $this->db->where('id', (int) $id)->update($p . 'kv_payment_proofs', [
                'status'      => 'approved',
                'reviewed_by' => (int) $staff_id,
                'reviewed_at' => date('Y-m-d H:i:s'),
            ]);
            return $paymentId;
        }
        return false;
    }

    public function reject_payment_proof($id, $staff_id)
    {
        $p = db_prefix();
        return $this->db->where('id', (int) $id)->update($p . 'kv_payment_proofs', [
            'status'      => 'rejected',
            'reviewed_by' => (int) $staff_id,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    // =========================================================================
    // 7. QC, RETURNS & COMPLAINTS LOG
    // =========================================================================

    public function get_qc_returns($status = '')
    {
        $p = db_prefix();
        $this->db->from($p . 'kv_qc_returns');
        if ($status !== '') {
            $this->db->where('status', $status);
        }
        return $this->db->order_by("FIELD(status, 'open', 'replacing', 'resolved')", '', false)
            ->order_by('id', 'DESC')
            ->limit(100)
            ->get()->result_array();
    }

    public function save_qc_return(array $data, $staff_id = 0)
    {
        $p = db_prefix();
        $client = trim((string) ($data['client_name'] ?? ''));
        $desc   = trim((string) ($data['description'] ?? ''));
        if ($client === '' || $desc === '') {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $this->db->insert($p . 'kv_qc_returns', [
            'invoice_id'       => !empty($data['invoice_id']) ? (int) $data['invoice_id'] : null,
            'spk_number'       => trim((string) ($data['spk_number'] ?? '')),
            'client_name'      => $client,
            'issue_type'       => trim((string) ($data['issue_type'] ?? 'Cacat Cetak')) ?: 'Cacat Cetak',
            'description'      => $desc,
            'replacement_cost' => (float) ($data['replacement_cost'] ?? 0),
            'status'           => 'open',
            'created_by'       => (int) $staff_id,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        return (int) $this->db->insert_id();
    }

    public function update_qc_status($id, $status)
    {
        $p = db_prefix();
        if (!in_array($status, ['open', 'replacing', 'resolved'], true)) {
            return false;
        }
        return $this->db->where('id', (int) $id)->update($p . 'kv_qc_returns', [
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function delete_qc_return($id)
    {
        $p = db_prefix();
        return $this->db->where('id', (int) $id)->delete($p . 'kv_qc_returns');
    }

    // =========================================================================
    // 8. WIN-BACK CAMPAIGN (PELANGGAN LAMA / DORMANT CLIENTS)
    // =========================================================================

    public function get_winback_clients($inactive_days = 90)
    {
        $this->db->query("SET sql_mode = ''");
        $p = db_prefix();
        $days = max(30, (int) $inactive_days);
        $cutoff = date('Y-m-d', strtotime('-' . $days . ' days'));
        $recent30 = date('Y-m-d H:i:s', strtotime('-30 days'));

        $rows = $this->db->query("SELECT c.userid, c.company, c.phonenumber,
                MAX(i.date) AS last_order_date,
                COUNT(i.id) AS total_orders,
                COALESCE(SUM(i.total), 0) AS lifetime_value,
                DATEDIFF(CURDATE(), MAX(i.date)) AS days_inactive
            FROM `{$p}clients` c
            JOIN `{$p}invoices` i ON i.clientid = c.userid AND i.status != 5
            WHERE c.phonenumber IS NOT NULL AND TRIM(c.phonenumber) != ''
            GROUP BY c.userid
            HAVING MAX(i.date) <= ?
            ORDER BY lifetime_value DESC, last_order_date ASC
            LIMIT 60", [$cutoff])->result_array();

        $contactedIds = [];
        if ($this->db->table_exists($p . 'kv_wa_logs')) {
            $cRows = $this->db->select('DISTINCT client_id', false)
                ->where('category', 'winback')
                ->where('created_at >=', $recent30)
                ->get($p . 'kv_wa_logs')->result_array();
            foreach ($cRows as $cr) {
                $contactedIds[(int) $cr['client_id']] = true;
            }
        }

        foreach ($rows as &$r) {
            $r['contacted_recently'] = isset($contactedIds[(int) $r['userid']]);
        }
        unset($r);
        return $rows;
    }
}
