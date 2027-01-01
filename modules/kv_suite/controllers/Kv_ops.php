<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Kv_ops Controller (v6.0.0)
 * Dedicated modular Admin controller for:
 *  - Profit & Loss (Laba Rugi Bersih)
 *  - Workshop Materials Inventory (Stok Bahan Baku)
 *  - Staff & Reseller Performance + Bonus/Commission
 *  - Reseller Quick Orders
 *  - SPK QR Scan Stage Updater
 */
class Kv_ops extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('kv_suite/kv_suite');
        $this->load->model('kv_suite/kv_ops_model');
        $this->load->model('kv_suite/kv_suite_model');
    }

    private function require_access($feature, $cap = 'view')
    {
        if (!is_admin() && !has_permission($feature, '', $cap)) {
            access_denied($feature);
        }
    }

    // =========================================================================
    // 1. PROFIT & LOSS (LABA RUGI BERSIH)
    // =========================================================================

    public function profit_loss()
    {
        $this->require_access('kv_analytics', 'view');
        $year  = (int) ($this->input->get('year') ?: date('Y'));
        $month = $this->input->get('month');
        $month = ($month !== null && $month !== '') ? (int) $month : 0;

        $data['title'] = 'Laporan Laba Rugi Bersih (P&L)';
        $data['pl']    = $this->kv_ops_model->get_profit_loss($year, $month);
        $this->load->view('kv_suite/profit_loss', $data);
    }

    public function export_profit_loss_csv()
    {
        $this->require_access('kv_analytics', 'view');
        $year = (int) ($this->input->get('year') ?: date('Y'));
        $pl   = $this->kv_ops_model->get_profit_loss($year, 0);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="Laba_Rugi_Karya_Veteran_' . $year . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM for Excel
        fputcsv($out, ['Bulan', 'Tahun', 'Kas Masuk (Omzet)', 'Pengeluaran & HPP', 'Gaji Karyawan', 'Laba Bersih', 'Margin (%)']);
        foreach ($pl['months'] as $m) {
            fputcsv($out, [
                $m['label'],
                $year,
                $m['revenue'],
                $m['expenses'],
                $m['payroll'],
                $m['net_profit'],
                $m['margin_pct'] . '%',
            ]);
        }
        fputcsv($out, ['TOTAL', $year, $pl['revenue'], $pl['expenses'], $pl['payroll'], $pl['net_profit'], $pl['margin_pct'] . '%']);
        fclose($out);
        exit;
    }

    // =========================================================================
    // 2. WORKSHOP MATERIALS INVENTORY (STOK BAHAN BAKU)
    // =========================================================================

    public function inventory()
    {
        $this->require_access('kv_inventory', 'view');
        $cat      = trim((string) ($this->input->get('category') ?? ''));
        $q        = trim((string) ($this->input->get('q') ?? ''));
        $dateFrom = trim((string) ($this->input->get('date_from') ?? ''));
        $dateTo   = trim((string) ($this->input->get('date_to') ?? ''));

        $ymStart = date('Y-m-01');
        $ymEnd   = date('Y-m-t');
        $expRow  = $this->db->select('COALESCE(SUM(amount), 0) AS total_exp', false)
            ->where('date >=', $ymStart)
            ->where('date <=', $ymEnd)
            ->get(db_prefix() . 'expenses')
            ->row();

        $this->load->model('expenses_model');
        $vendors = method_exists($this->expenses_model, 'get_vendors') ? $this->expenses_model->get_vendors('') : [];

        $materials = $this->kv_ops_model->get_materials($cat, $q);
        if ($dateFrom !== '' || $dateTo !== '') {
            $materials = array_values(array_filter($materials, function ($m) use ($dateFrom, $dateTo) {
                $d = !empty($m['material_date']) ? substr((string) $m['material_date'], 0, 10) : substr((string) ($m['created_at'] ?? ''), 0, 10);
                if ($dateFrom !== '' && $d < $dateFrom) return false;
                if ($dateTo !== '' && $d > $dateTo) return false;
                return true;
            }));
        }

        $data['title']               = 'Pengeluaran & Stok Bahan Baku';
        $data['category']            = $cat;
        $data['q']                   = $q;
        $data['date_from']           = $dateFrom;
        $data['date_to']             = $dateTo;
        $data['materials']           = $materials;
        $data['low_stock']           = $this->kv_ops_model->get_low_stock_materials(12);
        $data['logs']                = $this->kv_ops_model->get_recent_material_logs(15);
        $data['month_expense_total'] = $expRow ? (float) $expRow->total_exp : 0.0;
        $data['categories']          = $this->kv_ops_model->get_material_categories();
        $data['vendors']             = $vendors;
        $this->load->view('kv_suite/inventory', $data);
    }

    public function save_material()
    {
        $this->require_access('kv_inventory', 'create');
        if ($this->input->post()) {
            $id = $this->kv_ops_model->save_material($this->input->post());
            set_alert($id ? 'success' : 'warning', $id ? 'Data bahan baku berhasil disimpan.' : 'Nama bahan baku wajib diisi.');
        }
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    public function next_sku()
    {
        $this->require_access('kv_inventory', 'view');
        $cat  = trim((string) ($this->input->get('category') ?? ''));
        $name = trim((string) ($this->input->get('name') ?? ''));
        $id   = (int) ($this->input->get('id') ?? 0);
        $sku  = $this->kv_ops_model->generate_unique_sku($cat, $name, $id);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'sku' => $sku]);
        exit;
    }

    public function adjust_stock()
    {
        $this->require_access('kv_inventory', 'edit');
        if ($this->input->post()) {
            $matId   = (int) $this->input->post('material_id');
            $type    = trim((string) $this->input->post('type'));
            $qty     = (float) $this->input->post('qty');
            $ref     = trim((string) $this->input->post('reference'));
            $notes   = trim((string) $this->input->post('notes'));
            $logDate = trim((string) $this->input->post('log_date'));
            if ($logDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $logDate)) {
                $logDate = date('Y-m-d');
            }

            $res = $this->kv_ops_model->adjust_stock(
                $matId,
                $type,
                $qty,
                $ref,
                $notes,
                get_staff_user_id(),
                $logDate
            );

            $expLogged = false;
            $rawCost = trim((string) $this->input->post('purchase_cost'));
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawCost)) {
                $rawCost = str_replace('.', '', $rawCost);
            }
            $cost = (float) $rawCost;
            if ($res !== false && $type === 'in' && !empty($this->input->post('record_expense')) && $cost > 0) {
                $mat = $this->db->get_where(db_prefix() . 'kv_materials', ['id' => $matId])->row_array();
                $catRow = $this->db->select('id')
                    ->like('name', 'Bahan', 'both')
                    ->limit(1)
                    ->get(db_prefix() . 'expenses_categories')
                    ->row();
                if (!$catRow) {
                    $catRow = $this->db->select('id')->order_by('id', 'ASC')->limit(1)->get(db_prefix() . 'expenses_categories')->row();
                }
                $currRow = $this->db->select('id')->where('isdefault', 1)->limit(1)->get(db_prefix() . 'currencies')->row();
                $matName = $mat ? (string) ($mat['name'] ?? 'Bahan Baku') : 'Bahan Baku';
                $matUnit = $mat ? (string) ($mat['unit'] ?? 'Unit') : 'Unit';
                $expNote = 'Pembelian stok masuk: ' . $matName . ' (' . rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.') . ' ' . $matUnit . ')';
                if ($notes !== '') {
                    $expNote .= ' - ' . $notes;
                }
                $this->db->insert(db_prefix() . 'expenses', [
                    'category'     => $catRow ? (int) $catRow->id : 1,
                    'currency'     => $currRow ? (int) $currRow->id : 1,
                    'amount'       => $cost,
                    'reference_no' => $ref,
                    'note'         => $expNote,
                    'expense_name' => 'Pembelian Bahan: ' . $matName,
                    'date'         => $logDate,
                    'addedfrom'    => get_staff_user_id() ?: 1,
                    'dateadded'    => date('Y-m-d H:i:s'),
                ]);
                $expLogged = ($this->db->affected_rows() > 0);
            }

            if ($res !== false) {
                $msg = $expLogged
                    ? ('Mutasi stok masuk & Pengeluaran ' . kv_rupiah($cost) . ' berhasil dicatat!')
                    : 'Mutasi stok berhasil dicatat.';
                set_alert('success', $msg);
            } else {
                set_alert('warning', 'Gagal mencatat mutasi stok.');
            }
        }
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    public function delete_material($id)
    {
        $this->require_access('kv_inventory', 'delete');
        $this->kv_ops_model->delete_material((int) $id);
        set_alert('success', 'Bahan baku berhasil dihapus.');
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    public function save_material_category()
    {
        $this->require_access('kv_inventory', 'create');
        if ($this->input->post()) {
            $name = trim((string) $this->input->post('category_name'));
            if ($name !== '' && $this->kv_ops_model->add_material_category($name)) {
                set_alert('success', 'Kategori bahan baku "' . $name . '" berhasil ditambahkan.');
            } else {
                set_alert('warning', 'Nama kategori wajib diisi.');
            }
        }
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    public function delete_material_category()
    {
        $this->require_access('kv_inventory', 'delete');
        if ($this->input->post()) {
            $name = trim((string) $this->input->post('category_name'));
            if ($name !== '') {
                $this->kv_ops_model->delete_material_category($name);
                set_alert('success', 'Kategori bahan baku "' . $name . '" berhasil dihapus.');
            }
        }
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    public function rename_material_category()
    {
        $this->require_access('kv_inventory', 'edit');
        if ($this->input->post()) {
            $oldName = trim((string) $this->input->post('old_name'));
            $newName = trim((string) $this->input->post('new_name'));
            if ($oldName !== '' && $newName !== '' && $this->kv_ops_model->rename_material_category($oldName, $newName)) {
                set_alert('success', 'Kategori "' . $oldName . '" berhasil diubah menjadi "' . $newName . '".');
            } else {
                set_alert('warning', 'Nama kategori baru wajib diisi.');
            }
        }
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    public function toggle_material_invoice_price($id)
    {
        $this->require_access('kv_inventory', 'edit');
        $newVal = $this->kv_ops_model->toggle_material_invoice_price((int) $id);
        if ($newVal !== null) {
            set_alert('success', $newVal ? 'Harga item diaktifkan pada tampilan Invoice.' : 'Harga item dinonaktifkan pada tampilan Invoice (diisi manual).');
        }
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    public function sync_materials_to_invoice()
    {
        $this->require_access('kv_inventory', 'edit');
        $cnt = $this->kv_ops_model->sync_all_materials_to_invoice_items();
        set_alert('success', $cnt . ' bahan baku berhasil disinkronkan ke daftar Produk / Item Invoice (Grup: Bahan Baku).');
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    // =========================================================================
    // 3. RESELLER QUICK ORDERS
    // =========================================================================

    public function reseller_orders()
    {
        $this->require_access('kv_reseller_orders', 'view');
        $status = trim((string) ($this->input->get('status') ?? ''));
        $data['title']  = 'Order Cepat Klien & Reseller';
        $data['status'] = $status;
        $data['orders'] = $this->kv_ops_model->get_reseller_orders(0, $status);
        $this->load->view('kv_suite/reseller_orders', $data);
    }

    public function update_reseller_order($id, $status)
    {
        $this->require_access('kv_reseller_orders', 'edit');
        $ok = $this->kv_ops_model->update_reseller_order_status((int) $id, (string) $status);
        set_alert($ok ? 'success' : 'warning', $ok ? 'Status pesanan reseller berhasil diperbarui.' : 'Gagal memperbarui status.');
        redirect(admin_url('kv_suite/kv_ops/reseller_orders'));
    }

    public function delete_reseller_order($id)
    {
        $this->require_access('kv_reseller_orders', 'delete');
        $ok = $this->kv_ops_model->delete_reseller_order((int) $id);
        set_alert($ok ? 'success' : 'warning', $ok ? 'Pesanan reseller berhasil dihapus.' : 'Gagal menghapus pesanan reseller.');
        redirect(admin_url('kv_suite/kv_ops/reseller_orders'));
    }

    // =========================================================================
    // 5. SPK QR SCAN STAGE UPDATER (OPERATOR MOBILE SCREEN)
    // =========================================================================

    public function spk_scan($id)
    {
        $this->require_access('kv_production', 'view');
        $sid = (int) $id;
        $p   = db_prefix();

        if ($this->input->post('stage') && (is_admin() || has_permission('kv_production', '', 'edit'))) {
            $newStage = trim((string) $this->input->post('stage'));
            $stages   = kv_production_stages();
            if (isset($stages[$newStage])) {
                $this->db->where('id', $sid)->update($p . 'kv_production_orders', [
                    'stage'      => $newStage,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                set_alert('success', 'Tahap SPK berhasil diperbarui ke: ' . $stages[$newStage]['label']);
                redirect(admin_url('kv_suite/kv_ops/spk_scan/' . $sid));
            }
        }

        $order = $this->db->select('p.*, c.company AS client_name', false)
            ->from($p . 'kv_production_orders p')
            ->join($p . 'clients c', 'c.userid = p.client_id', 'left')
            ->where('p.id', $sid)
            ->get()->row_array();

        if (!$order) {
            show_404();
        }
        $data['title']  = 'Pembaruan Cepat SPK ' . $order['spk_number'];
        $data['order']  = $order;
        $data['stages'] = kv_production_stages();
        $this->load->view('kv_suite/spk_scan', $data);
    }

    // =========================================================================
    // 6. KALENDER JADWAL PRODUKSI & PENGIRIMAN (DEADLINE CALENDAR)
    // =========================================================================

    public function calendar()
    {
        if (!is_admin() && !has_permission('kv_production', '', 'view') && !has_permission('kv_shipping', '', 'view')) {
            access_denied('kv_production');
        }
        $year   = (int) ($this->input->get('year') ?: date('Y'));
        $month  = (int) ($this->input->get('month') ?: date('n'));
        $filter = trim((string) ($this->input->get('filter') ?: 'all'));
        if (!in_array($filter, ['all', 'spk', 'shipping'], true)) {
            $filter = 'all';
        }

        $data['title']  = 'Kalender Jadwal Produksi & Pengiriman';
        $data['filter'] = $filter;
        $data['cal']    = $this->kv_ops_model->get_deadline_calendar($year, $month, $filter);
        $this->load->view('kv_suite/deadline_calendar', $data);
    }

    // =========================================================================
    // 7. BUKU KAS & REKONSILIASI SALDO PER REKENING BANK / TUNAI
    // =========================================================================

    public function cashbook()
    {
        $this->require_access('kv_cashbook', 'view');
        $dateFrom = trim((string) ($this->input->get('date_from') ?: date('Y-m-01')));
        $dateTo   = trim((string) ($this->input->get('date_to') ?: date('Y-m-t')));
        $account  = trim((string) ($this->input->get('account') ?: ''));

        $data['title'] = 'Buku Kas & Rekonsiliasi Saldo Rekening';
        $data['cb']    = $this->kv_ops_model->get_cashbook_summary($dateFrom, $dateTo, $account);
        $this->load->view('kv_suite/cashbook', $data);
    }

    public function save_cashbook_entry()
    {
        $this->require_access('kv_cashbook', 'create');
        if ($this->input->post()) {
            $ok = $this->kv_ops_model->save_cashbook_entry($this->input->post(), get_staff_user_id());
            set_alert($ok ? 'success' : 'warning', $ok ? 'Mutasi buku kas berhasil disimpan.' : 'Pilih rekening dan isi nominal yang valid.');
        }
        redirect(admin_url('kv_suite/kv_ops/cashbook'));
    }

    public function transfer_cashbook()
    {
        $this->require_access('kv_cashbook', 'create');
        if ($this->input->post()) {
            $ok = $this->kv_ops_model->transfer_cashbook($this->input->post(), get_staff_user_id());
            set_alert($ok ? 'success' : 'warning', $ok ? 'Pindah buku antar rekening berhasil dicatat.' : 'Rekening asal, tujuan (harus berbeda), dan nominal wajib valid.');
        }
        redirect(admin_url('kv_suite/kv_ops/cashbook'));
    }

    public function delete_cashbook_entry($id)
    {
        $this->require_access('kv_cashbook', 'delete');
        $ok = $this->kv_ops_model->delete_cashbook_entry((int) $id);
        set_alert($ok ? 'success' : 'warning', $ok ? 'Mutasi kas manual berhasil dihapus.' : 'Gagal menghapus mutasi kas.');
        redirect(admin_url('kv_suite/kv_ops/cashbook'));
    }

    public function export_cashbook_csv()
    {
        $this->require_access('kv_cashbook', 'view');
        $dateFrom = trim((string) ($this->input->get('date_from') ?: date('Y-m-01')));
        $dateTo   = trim((string) ($this->input->get('date_to') ?: date('Y-m-t')));
        $account  = trim((string) ($this->input->get('account') ?: ''));
        $cb = $this->kv_ops_model->get_cashbook_summary($dateFrom, $dateTo, $account);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="buku_kas_' . $cb['date_from'] . '_sd_' . $cb['date_to'] . '.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['Tanggal', 'Rekening', 'Sumber', 'Keterangan', 'Kas Masuk (Rp)', 'Kas Keluar (Rp)']);
        foreach ($cb['ledger'] as $row) {
            fputcsv($out, [
                $row['date'],
                $row['account_name'],
                $row['source'],
                $row['description'],
                $row['in'] > 0 ? round($row['in'], 0) : 0,
                $row['out'] > 0 ? round($row['out'], 0) : 0,
            ]);
        }
        fclose($out);
        exit;
    }
}
