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
        $this->require_access('kv_production', 'view');
        $cat = trim((string) ($this->input->get('category') ?? ''));
        $q   = trim((string) ($this->input->get('q') ?? ''));

        $data['title']      = 'Stok Bahan Baku Workshop';
        $data['category']   = $cat;
        $data['q']          = $q;
        $data['materials']  = $this->kv_ops_model->get_materials($cat, $q);
        $data['low_stock']  = $this->kv_ops_model->get_low_stock_materials(12);
        $data['logs']       = $this->kv_ops_model->get_recent_material_logs(15);
        $data['categories'] = ['Akrilik', 'Box & Kemasan', 'Kayu & Base', 'Plat Kuningan / Logam', 'Tinta & Consumable UV', 'Lainnya'];
        $this->load->view('kv_suite/inventory', $data);
    }

    public function save_material()
    {
        $this->require_access('kv_production', 'create');
        if ($this->input->post()) {
            $id = $this->kv_ops_model->save_material($this->input->post());
            set_alert($id ? 'success' : 'warning', $id ? 'Data bahan baku berhasil disimpan.' : 'Nama bahan baku wajib diisi.');
        }
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    public function adjust_stock()
    {
        $this->require_access('kv_production', 'edit');
        if ($this->input->post()) {
            $res = $this->kv_ops_model->adjust_stock(
                $this->input->post('material_id'),
                $this->input->post('type'),
                $this->input->post('qty'),
                $this->input->post('reference'),
                $this->input->post('notes'),
                get_staff_user_id()
            );
            set_alert($res !== false ? 'success' : 'warning', $res !== false ? 'Mutasi stok berhasil dicatat.' : 'Gagal mencatat mutasi stok.');
        }
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    public function delete_material($id)
    {
        $this->require_access('kv_production', 'delete');
        $this->kv_ops_model->delete_material((int) $id);
        set_alert('success', 'Bahan baku berhasil dihapus.');
        redirect(admin_url('kv_suite/kv_ops/inventory'));
    }

    // =========================================================================
    // 3. PERFORMANCE & BONUS (STAFF & RESELLER)
    // =========================================================================

    public function performance()
    {
        $this->require_access('kv_payroll', 'view');
        $ym    = trim((string) ($this->input->get('period') ?: date('Y-m')));
        $cpct  = (float) ($this->input->get('comm_pct') !== null && $this->input->get('comm_pct') !== '' ? $this->input->get('comm_pct') : 5);
        $sbon  = (float) ($this->input->get('spk_bonus') !== null && $this->input->get('spk_bonus') !== '' ? $this->input->get('spk_bonus') : 15000);

        $data['title'] = 'Performa & Bonus Staf / Reseller';
        $data['perf']  = $this->kv_ops_model->get_performance_report($ym, $cpct, $sbon);
        $this->load->view('kv_suite/performance', $data);
    }

    // =========================================================================
    // 4. RESELLER QUICK ORDERS
    // =========================================================================

    public function reseller_orders()
    {
        $this->require_access('customers', 'view');
        $status = trim((string) ($this->input->get('status') ?? ''));
        $data['title']  = 'Order Cepat Klien & Reseller';
        $data['status'] = $status;
        $data['orders'] = $this->kv_ops_model->get_reseller_orders(0, $status);
        $this->load->view('kv_suite/reseller_orders', $data);
    }

    public function update_reseller_order($id, $status)
    {
        $this->require_access('customers', 'edit');
        $ok = $this->kv_ops_model->update_reseller_order_status((int) $id, (string) $status);
        set_alert($ok ? 'success' : 'warning', $ok ? 'Status order reseller diperbarui.' : 'Gagal memperbarui status.');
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
        $data['title']  = 'Update Cepat SPK ' . $order['spk_number'];
        $data['order']  = $order;
        $data['stages'] = kv_production_stages();
        $this->load->view('kv_suite/spk_scan', $data);
    }

    // =========================================================================
    // 6. CUSTOM PLAQUE PRICE CALCULATOR
    // =========================================================================

    public function calculator()
    {
        $this->require_access('kv_catalog', 'view');
        $data['title'] = 'Kalkulator Harga Custom Plakat';
        $this->load->view('kv_suite/calculator', $data);
    }

    // =========================================================================
    // 7. PAYMENT PROOFS VERIFICATION
    // =========================================================================

    public function payment_proofs()
    {
        $this->require_access('payments', 'view');
        $status = trim((string) ($this->input->get('status') ?? ''));
        $data['title']  = 'Verifikasi Bukti Transfer Klien';
        $data['status'] = $status;
        $data['proofs'] = $this->kv_ops_model->get_payment_proofs($status);
        $this->load->view('kv_suite/payment_proofs', $data);
    }

    public function approve_proof($id)
    {
        $this->require_access('payments', 'create');
        $payId = $this->kv_ops_model->approve_payment_proof((int) $id, get_staff_user_id());
        set_alert($payId ? 'success' : 'warning', $payId
            ? 'Bukti transfer disetujui! Pembayaran otomatis tercatat di Invoice dan Kwitansi A4 siap diunduh.'
            : 'Gagal memverifikasi bukti transfer atau sudah diproses.');
        redirect(admin_url('kv_suite/kv_ops/payment_proofs'));
    }

    public function reject_proof($id)
    {
        $this->require_access('payments', 'edit');
        $this->kv_ops_model->reject_payment_proof((int) $id, get_staff_user_id());
        set_alert('info', 'Bukti transfer ditandai ditolak.');
        redirect(admin_url('kv_suite/kv_ops/payment_proofs'));
    }

    // =========================================================================
    // 8. QC, RETURNS & COMPLAINTS LOG
    // =========================================================================

    public function qc_returns()
    {
        $this->require_access('kv_production', 'view');
        $status = trim((string) ($this->input->get('status') ?? ''));
        $data['title']   = 'Catatan QC, Retur & Komplain';
        $data['status']  = $status;
        $data['returns'] = $this->kv_ops_model->get_qc_returns($status);
        $this->load->view('kv_suite/qc_returns', $data);
    }

    public function save_qc_return()
    {
        $this->require_access('kv_production', 'create');
        if ($this->input->post()) {
            $id = $this->kv_ops_model->save_qc_return($this->input->post(), get_staff_user_id());
            set_alert($id ? 'success' : 'warning', $id ? 'Catatan QC / Retur berhasil disimpan.' : 'Nama klien dan kronologi wajib diisi.');
        }
        redirect(admin_url('kv_suite/kv_ops/qc_returns'));
    }

    public function update_qc_status($id, $status)
    {
        $this->require_access('kv_production', 'edit');
        $this->kv_ops_model->update_qc_status((int) $id, (string) $status);
        set_alert('success', 'Status QC / Retur berhasil diperbarui.');
        redirect(admin_url('kv_suite/kv_ops/qc_returns'));
    }

    public function delete_qc_return($id)
    {
        $this->require_access('kv_production', 'delete');
        $this->kv_ops_model->delete_qc_return((int) $id);
        set_alert('success', 'Data QC / Retur dihapus.');
        redirect(admin_url('kv_suite/kv_ops/qc_returns'));
    }

    // =========================================================================
    // 9. WIN-BACK CAMPAIGN (PELANGGAN LAMA)
    // =========================================================================

    public function winback()
    {
        $this->require_access('kv_whatsapp', 'view');
        $days = (int) ($this->input->get('days') ?: 90);
        if (!in_array($days, [60, 90, 180, 365], true)) {
            $days = 90;
        }
        $data['title']   = 'Follow-Up Pelanggan Lama (Win-Back)';
        $data['days']    = $days;
        $data['clients'] = $this->kv_ops_model->get_winback_clients($days);
        $this->load->view('kv_suite/winback', $data);
    }
}
