<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Kv_suite extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('kv_suite/kv_suite_model');
        $this->load->helper('kv_suite/kv_suite');
    }

    private function _safe_redirect($target, $fallback)
    {
        $target = trim((string) $target);
        $adminBase = admin_url();
        if ($target !== '' && strpos($target, $adminBase) === 0) {
            redirect($target);
            return;
        }
        redirect($fallback);
    }

    private function _csv_cell($value)
    {
        $str = (string) $value;
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }

    // =========================================================================
    // 1. DASHBOARD ANALITIK, REKAP REKENING, HPP/PROFIT, REPEAT/DORMANT CLIENT
    // =========================================================================

    public function index()
    {
        if (!has_permission('kv_beranda', '', 'view')) {
            $fallbackRoutes = [
                ['invoices', 'view', 'invoices'],
                ['invoices', 'view_own', 'invoices'],
                ['customers', 'view', 'clients'],
                ['kv_production', 'view', 'kv_suite/production'],
                ['kv_shipping', 'view', 'kv_suite/shipping'],
                ['kv_whatsapp', 'view', 'kv_suite/whatsapp'],
                ['kv_catalog', 'view', 'kv_suite/catalog'],
                ['kv_quotations', 'view', 'kv_suite/quotations'],
                ['kv_payroll', 'view', 'kv_suite/payroll'],
                ['expenses', 'view', 'expenses'],
                ['reports', 'view', 'reports/sales'],
            ];
            foreach ($fallbackRoutes as $fr) {
                if (has_permission($fr[0], '', $fr[1])) {
                    redirect(admin_url($fr[2]));
                    return;
                }
            }
            access_denied('kv_beranda');
        }
        $fromDate = $this->input->get('from') ?: date('Y-m-01');
        $toDate   = $this->input->get('to') ?: date('Y-m-d');
        $days     = max(30, (int) ($this->input->get('inactive_days') ?: 90));
        $wbTab    = trim((string) ($this->input->get('tab') ?: 'unpaid'));
        $wbStatus = (int) ($this->input->get('inv_status') ?: 0);
        $wbClient = (int) ($this->input->get('client_id') ?: 0);
        $wbQuery  = trim((string) ($this->input->get('q') ?: ''));
        $wbFrom   = trim((string) ($this->input->get('wb_from') ?: ''));
        $wbTo     = trim((string) ($this->input->get('wb_to') ?: ''));

        $wbInvoices = $this->kv_suite_model->get_workbench_invoices([
            'tab'       => $wbTab,
            'status'    => $wbStatus,
            'client_id' => $wbClient,
            'from'      => $wbFrom,
            'to'        => $wbTo,
            'q'         => $wbQuery,
        ]);
        // Fallback to all invoices if default unpaid tab is empty
        if (empty($wbInvoices) && $wbTab === 'unpaid' && $wbStatus === 0 && $wbClient === 0 && $wbQuery === '' && $wbFrom === '' && $wbTo === '') {
            $wbTab = 'all';
            $wbInvoices = $this->kv_suite_model->get_workbench_invoices(['tab' => 'all']);
        }
        $selectedDetail = !empty($wbInvoices) ? $this->kv_suite_model->get_workbench_invoice_detail($wbInvoices[0]['id']) : null;

        $ayScope = trim((string) ($this->input->get('scope') ?: 'month'));
        if (!in_array($ayScope, ['month', 'year', 'all'], true)) {
            $ayScope = 'month';
        }
        $ayMonth = trim((string) ($this->input->get('ym') ?: date('Y-m')));

        $data['title']              = 'Karya Veteran CRM - Beranda';
        $data['ayasa']              = $this->kv_suite_model->get_ayasa_dashboard_data($ayScope, $ayMonth);
        $data['from_date']          = $fromDate;
        $data['to_date']            = $toDate;
        $data['inactive_days']      = $days;
        $data['wb_tab']             = $wbTab;
        $data['wb_status']          = $wbStatus;
        $data['wb_client']          = $wbClient;
        $data['wb_query']           = $wbQuery;
        $data['wb_from']            = $wbFrom;
        $data['wb_to']              = $wbTo;
        $data['wb_metrics']         = $this->kv_suite_model->get_invoice_workbench_metrics();
        $data['wb_invoices']        = $wbInvoices;
        $this->load->model('kv_suite/kv_ops_model');
        $data['urgent_alerts']      = $this->kv_ops_model->get_urgent_alerts();
        $data['selected_detail']    = $selectedDetail;
        $data['clients_filter']     = $this->kv_suite_model->get_clients_for_select(150);
        $data['summary']            = $this->kv_suite_model->get_dashboard_summary();
        $data['bank_recap']         = $this->kv_suite_model->get_bank_reconciliation($fromDate, $toDate);
        $data['monthly_series']     = $this->kv_suite_model->get_monthly_profit_series(12);
        $data['dormant_clients']    = $this->kv_suite_model->get_dormant_repeat_clients($days, 25);
        $data['top_clients']        = $this->kv_suite_model->get_top_clients(10);
        $data['top_products']       = $this->kv_suite_model->get_top_products(12);
        $data['receivables']        = $this->kv_suite_model->get_receivables_list();
        $data['expense_categories'] = $this->kv_suite_model->get_expense_categories();
        $data['recent_expenses']    = $this->kv_suite_model->get_recent_expenses(15);
        $data['payment_modes']      = $this->kv_suite_model->get_payment_modes();
        $data['settings']           = $this->kv_suite_model->get_settings();
        $data['retention_tpl']      = $this->kv_suite_model->get_wa_template('retention_followup');
        $data['reminder_tpl']       = $this->kv_suite_model->get_wa_template('payment_reminder');

        $this->load->view('kv_suite/analytics', $data);
    }

    private function _get_company_logo_url()
    {
        $darkLogo = trim((string) get_option('company_logo_dark'));
        if ($darkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $darkLogo)) {
            return base_url('uploads/company/' . $darkLogo);
        }
        $mainLogo = trim((string) get_option('company_logo'));
        if ($mainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $mainLogo)) {
            return base_url('uploads/company/' . $mainLogo);
        }
        return base_url('modules/kv_suite/assets/icons/icon-192.png');
    }

    public function live_search()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!is_staff_logged_in()) {
            echo json_encode(['success' => false, 'data' => ['clients' => [], 'invoices' => [], 'products' => []]]);
            return;
        }
        $q = trim((string) ($this->input->get_post('q') ?? ''));
        if (mb_strlen($q) < 1) {
            echo json_encode(['success' => true, 'q' => $q, 'data' => ['clients' => [], 'invoices' => [], 'products' => []]]);
            return;
        }
        $data = $this->kv_suite_model->live_search($q, 6);
        echo json_encode(['success' => true, 'q' => $q, 'data' => $data]);
    }

    public function search_production()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_production', '', 'view')) {
            echo json_encode(['success' => false, 'count' => 0, 'data' => []]);
            return;
        }
        $q = trim((string) ($this->input->get_post('q') ?? ''));
        $orders = $this->kv_suite_model->get_production_orders(['q' => $q]);
        $stages = kv_production_stages();
        $settings = $this->kv_suite_model->get_settings();
        $prodTpl = $this->kv_suite_model->get_wa_template('production_update');

        $out = [];
        foreach ($orders as $c) {
            $meta = $stages[$c['stage']] ?? ['label' => $c['stage'], 'color' => '#64748b'];
            $invNo = !empty($c['invoice_id']) ? (function_exists('format_invoice_number') ? format_invoice_number($c['invoice_id']) : ('INV-' . $c['invoice_id'])) : '-';
            $isLate = !empty($c['deadline_date']) && $c['stage'] !== 'completed' && strtotime($c['deadline_date']) < strtotime(date('Y-m-d'));
            $isNear = !empty($c['deadline_date']) && $c['stage'] !== 'completed' && !$isLate && strtotime($c['deadline_date']) <= strtotime('+2 days');
            $dFile = trim((string) ($c['design_file'] ?? ''));
            $dExt  = $dFile !== '' ? strtolower(pathinfo($dFile, PATHINFO_EXTENSION)) : '';
            $isImg = in_array($dExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
            $out[] = [
                'id'                => (int) $c['id'],
                'spk_number'        => (string) $c['spk_number'],
                'title'             => (string) $c['title'],
                'client_id'         => (int) ($c['client_id'] ?? 0),
                'client_name'       => (string) ($c['client_name'] ?: 'Umum'),
                'client_phone'      => (string) ($c['client_phone'] ?? ''),
                'invoice_id'        => (int) ($c['invoice_id'] ?? 0),
                'inv_number'        => $invNo,
                'qty_total'         => (float) ($c['qty_total'] ?? 1),
                'qty_fmt'           => rtrim(rtrim(number_format((float) $c['qty_total'], 2, '.', ''), '0'), '.'),
                'stage'             => (string) $c['stage'],
                'stage_label'       => (string) $meta['label'],
                'priority'          => (string) ($c['priority'] ?: 'normal'),
                'deadline_date'     => (string) ($c['deadline_date'] ?? ''),
                'deadline_fmt'      => !empty($c['deadline_date']) ? date('d/m/Y', strtotime($c['deadline_date'])) : '',
                'assigned_staff_id' => (int) ($c['assigned_staff_id'] ?? 0),
                'is_late'           => $isLate,
                'is_near'           => $isNear,
                'specs'             => (string) ($c['specs'] ?? ''),
                'revision_notes'    => (string) ($c['revision_notes'] ?? ''),
                'design_file'       => $dFile,
                'design_url'        => $dFile !== '' ? base_url('uploads/kv_suite/designs/' . $dFile) : '',
                'is_design_image'   => $isImg,
                'print_url'         => admin_url('kv_suite/print_spk/' . (int) $c['id']),
                'invoice_url'   => !empty($c['invoice_id']) ? admin_url('invoices/list_invoices/' . (int) $c['invoice_id']) : '',
                'delete_url'    => admin_url('kv_suite/delete_spk/' . (int) $c['id']),
                'wa_message'    => kv_render_template($prodTpl['body'] ?? '', [
                    'nama_klien'      => $c['client_name'] ?: 'Pelanggan',
                    'no_invoice'      => $invNo,
                    'no_spk'          => $c['spk_number'],
                    'status_produksi' => $meta['label'],
                    'deadline'        => !empty($c['deadline_date']) ? date('d/m/Y', strtotime($c['deadline_date'])) : '-',
                    'pengirim'        => $settings['wa_sender_name'] ?? 'Karya Veteran',
                ]),
            ];
        }
        echo json_encode(['success' => true, 'count' => count($out), 'data' => $out]);
    }

    public function search_shipments()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_shipping', '', 'view')) {
            echo json_encode(['success' => false, 'count' => 0, 'data' => []]);
            return;
        }
        $q = trim((string) ($this->input->get_post('q') ?? ''));
        $status = trim((string) ($this->input->get_post('status') ?? ''));
        $shipments = $this->kv_suite_model->get_shipments(['q' => $q, 'status' => $status]);
        $statuses = kv_shipment_statuses();
        $settings = $this->kv_suite_model->get_settings();
        $shipTpl = $this->kv_suite_model->get_wa_template('shipping_resi');

        $out = [];
        foreach ($shipments as $sh) {
            $st = $statuses[$sh['status']] ?? ['label' => $sh['status'], 'class' => 'label-default'];
            $invNo = !empty($sh['invoice_id']) ? (function_exists('format_invoice_number') ? format_invoice_number($sh['invoice_id']) : ('INV-' . $sh['invoice_id'])) : '-';
            $cMeta = kv_courier_logo_meta($sh['courier'] ?? '', $this->_get_company_logo_url());
            $cLogos = $cMeta['logos'] ?? [];
            $out[] = [
                'id'                => (int) $sh['id'],
                'invoice_id'        => (int) ($sh['invoice_id'] ?? 0),
                'inv_number'        => $invNo,
                'invoice_url'       => !empty($sh['invoice_id']) ? admin_url('invoices/list_invoices/' . (int) $sh['invoice_id']) : '',
                'client_id'         => (int) ($sh['client_id'] ?? 0),
                'recipient_name'    => (string) ($sh['recipient_name'] ?? ''),
                'recipient_phone'   => (string) ($sh['recipient_phone'] ?? ''),
                'recipient_address' => (string) ($sh['recipient_address'] ?? ''),
                'courier'           => (string) ($sh['courier'] ?? ''),
                'courier_logo'      => $cLogos[0] ?? '',
                'tracking_number'   => (string) ($sh['tracking_number'] ?? ''),
                'shipping_cost'     => (float) ($sh['shipping_cost'] ?? 0),
                'shipping_cost_fmt' => kv_rupiah($sh['shipping_cost'] ?? 0),
                'status'            => (string) ($sh['status'] ?? 'packing'),
                'status_label'      => (string) $st['label'],
                'status_class'      => (string) $st['class'],
                'notes'             => (string) ($sh['notes'] ?? ''),
                'label_url'         => admin_url('kv_suite/print_label/' . (int) $sh['id']),
                'sj_url'            => admin_url('kv_suite/print_surat_jalan/' . (int) $sh['id']),
                'delete_url'        => admin_url('kv_suite/delete_shipment/' . (int) $sh['id']),
                'wa_message'        => kv_render_template($shipTpl['body'] ?? '', [
                    'nama_klien' => $sh['client_name'] ?: $sh['recipient_name'],
                    'no_invoice' => $invNo,
                    'kurir'      => $sh['courier'],
                    'no_resi'    => $sh['tracking_number'] ?: '-',
                    'penerima'   => $sh['recipient_name'],
                    'pengirim'   => $settings['wa_sender_name'] ?? 'Karya Veteran',
                ]),
            ];
        }
        echo json_encode(['success' => true, 'count' => count($out), 'data' => $out]);
    }

    public function search_catalog()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_catalog', '', 'view')) {
            echo json_encode(['success' => false, 'count' => 0, 'matched_ids' => []]);
            return;
        }
        $q = mb_strtolower(trim((string) ($this->input->get_post('q') ?? '')));
        $products = $this->kv_suite_model->get_catalog_with_tiers();
        $ids = [];
        foreach ($products as $p) {
            $hay = mb_strtolower(($p['description'] ?? '') . ' ' . ($p['long_description'] ?? '') . ' ' . ($p['unit'] ?? ''));
            if ($q === '' || mb_strpos($hay, $q) !== false) {
                $ids[] = (int) $p['id'];
            }
        }
        echo json_encode(['success' => true, 'count' => count($ids), 'matched_ids' => $ids]);
    }

    public function search_receivables()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_whatsapp', '', 'view') && !has_permission('invoices', '', 'view') && !has_permission('invoices', '', 'view_own')) {
            echo json_encode(['success' => false, 'count' => 0, 'matched_ids' => []]);
            return;
        }
        $q = mb_strtolower(trim((string) ($this->input->get_post('q') ?? '')));
        $rows = $this->kv_suite_model->get_receivables_list();
        $ids = [];
        foreach ($rows as $r) {
            $invNo = function_exists('format_invoice_number') ? format_invoice_number($r['id']) : ('INV-' . $r['id']);
            $hay = mb_strtolower($invNo . ' ' . ($r['client_name'] ?? '') . ' ' . ($r['client_phone'] ?? ''));
            if ($q === '' || mb_strpos($hay, $q) !== false) {
                $ids[] = (int) $r['id'];
            }
        }
        echo json_encode(['success' => true, 'count' => count($ids), 'matched_ids' => $ids]);
    }

    public function search_followups()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_quotations', '', 'view')) {
            echo json_encode(['success' => false, 'count' => 0, 'matched_ids' => []]);
            return;
        }
        $q = mb_strtolower(trim((string) ($this->input->get_post('q') ?? '')));
        $stage = trim((string) ($this->input->get_post('stage') ?? ''));
        $rows = $this->kv_suite_model->get_followups($stage);
        $ids = [];
        foreach ($rows as $f) {
            $hay = mb_strtolower(($f['prospect_name'] ?? '') . ' ' . ($f['phone'] ?? '') . ' ' . ($f['product_interest'] ?? '') . ' ' . ($f['notes'] ?? ''));
            if ($q === '' || mb_strpos($hay, $q) !== false) {
                $ids[] = (int) $f['id'];
            }
        }
        echo json_encode(['success' => true, 'count' => count($ids), 'matched_ids' => $ids]);
    }

    public function search_quotations()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_quotations', '', 'view')) {
            echo json_encode(['success' => false, 'count' => 0, 'matched_ids' => []]);
            return;
        }
        $q = mb_strtolower(trim((string) ($this->input->get_post('q') ?? '')));
        $rows = $this->kv_suite_model->get_recent_quotations(50);
        $ids = [];
        foreach ($rows as $est) {
            $estNo = function_exists('format_estimate_number') ? format_estimate_number($est['id']) : ('EST-' . $est['id']);
            $hay = mb_strtolower($estNo . ' ' . ($est['client_name'] ?? '') . ' ' . ($est['client_phone'] ?? '') . ' ' . ($est['total'] ?? ''));
            if ($q === '' || mb_strpos($hay, $q) !== false) {
                $ids[] = (int) $est['id'];
            }
        }
        echo json_encode(['success' => true, 'count' => count($ids), 'matched_ids' => $ids]);
    }

    public function invoice_detail_json($invoiceId)
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('invoices', '', 'view') && !has_permission('invoices', '', 'view_own') && !has_permission('kv_beranda', '', 'view')) {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            return;
        }
        $detail = $this->kv_suite_model->get_workbench_invoice_detail((int) $invoiceId);
        if (!$detail) {
            echo json_encode(['success' => false, 'message' => 'Invoice tidak ditemukan.']);
            return;
        }
        echo json_encode(['success' => true, 'data' => $detail]);
    }

    public function export_bank_csv()
    {
        if (!has_permission('kv_beranda', '', 'view') && !has_permission('reports', '', 'view')) {
            access_denied('kv_beranda');
        }
        $fromDate = trim((string) ($this->input->get('from') ?: date('Y-m-01')));
        $toDate   = trim((string) ($this->input->get('to') ?: date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $fromDate = date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $toDate = date('Y-m-d');
        }
        $rows = $this->kv_suite_model->get_bank_reconciliation($fromDate, $toDate);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="rekap_rekening_' . $fromDate . '_sd_' . $toDate . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Metode Pembayaran / Rekening', 'Jumlah Transaksi', 'Total Nominal (Rp)']);
        foreach ($rows as $r) {
            fputcsv($out, [$this->_csv_cell($r['mode_name']), (int) $r['tx_count'], (float) $r['total_amount']]);
        }
        fclose($out);
        exit;
    }

    public function add_expense()
    {
        if (!has_permission('expenses', '', 'create') && !is_admin()) {
            access_denied('expenses');
        }
        if ($this->input->method() === 'post') {
            $amount = (float) $this->input->post('amount');
            if ($amount <= 0) {
                set_alert('warning', 'Nominal pengeluaran harus lebih dari 0.');
            } else {
                $this->kv_suite_model->add_quick_expense($this->input->post());
                set_alert('success', 'Pengeluaran / HPP berhasil dicatat ke laporan keuangan.');
            }
        }
        redirect(admin_url('kv_suite'));
    }

    public function backup_now()
    {
        if (!has_permission('kv_backup', '', 'view')) {
            access_denied('kv_backup');
        }
        $this->load->dbutil();
        $prefs = [
            'format'   => 'zip',
            'filename' => 'crm_backup_' . date('Y-m-d_H-i-s') . '.sql',
        ];
        $backup = $this->dbutil->backup($prefs);
        $fileName = 'kv_backup_' . date('Y-m-d_H-i-s') . '.zip';
        $savePath = FCPATH . 'backups/' . $fileName;
        if (!is_dir(FCPATH . 'backups/')) {
            @mkdir(FCPATH . 'backups/', 0755, true);
        }
        @file_put_contents($savePath, $backup);

        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . strlen($backup));
        echo $backup;
        exit;
    }

    // =========================================================================
    // 2. WHATSAPP INTEGRATION, TEMPLATES, SETTINGS & LOGS
    // =========================================================================

    public function whatsapp()
    {
        if (!has_permission('kv_whatsapp', '', 'view')) {
            access_denied('kv_whatsapp');
        }
        $data['title']       = 'WhatsApp Center & Pengingat Tagihan';
        $data['settings']    = $this->kv_suite_model->get_settings();
        $data['templates']   = $this->kv_suite_model->get_wa_templates();
        $data['logs']        = $this->kv_suite_model->get_wa_logs(60);
        $data['receivables'] = $this->kv_suite_model->get_receivables_list();
        $data['reminder_tpl'] = $this->kv_suite_model->get_wa_template('payment_reminder');

        $this->load->view('kv_suite/whatsapp', $data);
    }

    public function send_wa()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_whatsapp', '', 'view') && !has_permission('invoices', '', 'view') && !has_permission('invoices', '', 'view_own') && !has_permission('kv_production', '', 'view') && !has_permission('kv_shipping', '', 'view') && !has_permission('kv_payroll', '', 'view')) {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            return;
        }
        $phone     = trim((string) $this->input->post('phone'));
        $message   = (string) $this->input->post('message', false);
        $category  = trim((string) ($this->input->post('category') ?: 'general'));
        $clientId  = (int) ($this->input->post('client_id') ?: 0);
        $invoiceId = (int) ($this->input->post('invoice_id') ?: 0);
        $forceMode = trim((string) ($this->input->post('mode') ?: ''));

        $cleanPhone = kv_format_wa_phone($phone);
        if ($cleanPhone === '') {
            echo json_encode(['success' => false, 'message' => 'Nomor WhatsApp klien belum diisi atau tidak valid.']);
            return;
        }

        $settings = $this->kv_suite_model->get_settings();
        $mode     = $forceMode !== '' ? $forceMode : ($settings['wa_mode'] ?? 'wa_me');

        if ($mode === 'api' && !empty($settings['wa_api_url']) && !empty($settings['wa_api_token'])) {
            $res = kv_send_wa_via_api($settings['wa_api_url'], $settings['wa_api_token'], $cleanPhone, $message);
            $this->kv_suite_model->log_wa([
                'client_id'    => $clientId,
                'invoice_id'   => $invoiceId,
                'phone'        => $cleanPhone,
                'category'     => $category,
                'message'      => $message,
                'mode'         => 'api',
                'status'       => $res['success'] ? 'sent' : 'failed',
                'api_response' => $res['response'],
            ]);
            echo json_encode([
                'success' => $res['success'],
                'mode'    => 'api',
                'message' => $res['success'] ? 'Pesan WhatsApp berhasil dikirim via API.' : ('Gagal kirim API: ' . $res['response']),
                'wa_url'  => kv_build_wa_me_url($cleanPhone, $message),
            ]);
            return;
        }

        $waUrl = kv_build_wa_me_url($cleanPhone, $message);
        $this->kv_suite_model->log_wa([
            'client_id'  => $clientId,
            'invoice_id' => $invoiceId,
            'phone'      => $cleanPhone,
            'category'   => $category,
            'message'    => $message,
            'mode'       => 'wa_me',
            'status'     => 'opened',
        ]);
        echo json_encode([
            'success' => true,
            'mode'    => 'wa_me',
            'wa_url'  => $waUrl,
            'message' => 'Link WhatsApp siap dibuka.',
        ]);
    }

    public function save_wa_template()
    {
        if (!has_permission('kv_whatsapp', '', 'edit')) {
            access_denied('kv_whatsapp');
        }
        if ($this->input->method() === 'post') {
            $id    = (int) $this->input->post('id');
            $title = (string) $this->input->post('title');
            $body  = (string) $this->input->post('body', false);
            $this->kv_suite_model->save_wa_template($id, $title, $body);
            set_alert('success', 'Template pesan WhatsApp berhasil disimpan.');
        }
        redirect(admin_url('kv_suite/whatsapp'));
    }

    public function delete_wa_log($id = 0)
    {
        if (!has_permission('kv_whatsapp', '', 'delete') && !has_permission('kv_whatsapp', '', 'edit') && !is_admin()) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
                return;
            }
            access_denied('kv_whatsapp');
        }
        $logId = (int) $id;
        if ($logId <= 0) {
            $logId = (int) $this->input->post('id');
        }
        $deleted = $logId > 0 ? $this->kv_suite_model->delete_wa_log($logId) : false;
        if ($this->input->is_ajax_request()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => $deleted,
                'message' => $deleted ? 'Riwayat kirim berhasil dihapus.' : 'Data riwayat tidak ditemukan.',
            ]);
            return;
        }
        set_alert($deleted ? 'success' : 'warning', $deleted ? 'Riwayat kirim berhasil dihapus.' : 'Data riwayat tidak ditemukan.');
        redirect(admin_url('kv_suite/whatsapp#tab-logs'));
    }

    public function clear_wa_logs()
    {
        if (!has_permission('kv_whatsapp', '', 'delete') && !has_permission('kv_whatsapp', '', 'edit') && !is_admin()) {
            if ($this->input->is_ajax_request()) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
                return;
            }
            access_denied('kv_whatsapp');
        }
        $this->kv_suite_model->clear_wa_logs();
        if ($this->input->is_ajax_request()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => true, 'message' => 'Seluruh riwayat kirim berhasil dibersihkan.']);
            return;
        }
        set_alert('success', 'Seluruh riwayat kirim berhasil dibersihkan.');
        redirect(admin_url('kv_suite/whatsapp#tab-logs'));
    }

    public function save_settings()
    {
        if (!has_permission('kv_whatsapp', '', 'edit')) {
            access_denied('kv_whatsapp');
        }
        if ($this->input->method() === 'post') {
            $allowed = [
                'wa_mode', 'wa_api_url', 'wa_api_token', 'wa_sender_name', 'wa_bank_info',
                'company_sender_name', 'company_sender_phone', 'company_sender_address', 'auto_create_spk',
            ];
            $pairs = [];
            foreach ($allowed as $key) {
                if ($this->input->post($key) !== null) {
                    $val = trim((string) $this->input->post($key, false));
                    if ($key === 'wa_api_url' && $val !== '' && !preg_match('#^https?://#i', $val)) {
                        set_alert('warning', 'API URL WhatsApp harus diawali http:// atau https://.');
                        redirect(admin_url('kv_suite/whatsapp'));
                        return;
                    }
                    $pairs[$key] = $val;
                }
            }
            $this->kv_suite_model->save_settings($pairs);
            set_alert('success', 'Pengaturan Karya Veteran Suite berhasil disimpan.');
        }
        redirect(admin_url('kv_suite/whatsapp'));
    }

    // =========================================================================
    // 3. BOARD TRACKING PRODUKSI & SPK (SURAT PERINTAH KERJA)
    // =========================================================================

    public function production()
    {
        if (!has_permission('kv_production', '', 'view')) {
            access_denied('kv_production');
        }
        $this->kv_suite_model->sync_paid_invoices_to_completed_spk();
        $q = trim((string) ($this->input->get('q') ?? ''));
        $orders = $this->kv_suite_model->get_production_orders(['q' => $q]);
        $stages = kv_production_stages();
        $board  = [];
        foreach ($stages as $key => $meta) {
            $board[$key] = [];
        }
        foreach ($orders as $o) {
            $st = isset($board[$o['stage']]) ? $o['stage'] : 'design_queue';
            $board[$st][] = $o;
        }

        $data['title']          = 'Board Tracking Produksi & SPK';
        $data['q']              = $q;
        $data['stages']         = $stages;
        $data['board']          = $board;
        $data['recent_invoices'] = $this->kv_suite_model->get_recent_invoices_for_select(80);
        $data['clients']        = $this->kv_suite_model->get_clients_for_select(150);
        $data['staff_list']     = $this->kv_suite_model->get_active_staff();
        $data['settings']       = $this->kv_suite_model->get_settings();
        $data['prod_tpl']       = $this->kv_suite_model->get_wa_template('production_update');

        $this->load->view('kv_suite/production', $data);
    }

    public function save_stage_labels()
    {
        if (!is_admin() && !has_permission('kv_production', '', 'edit')) {
            access_denied('kv_production');
        }
        if ($this->input->method() === 'post') {
            $labels = (array) $this->input->post('stage_labels');
            $clean  = [];
            foreach (['design_queue', 'client_approval', 'uv_cutting', 'finishing_box', 'ready_ship', 'completed'] as $k) {
                $val = trim((string) ($labels[$k] ?? ''));
                if ($val !== '') {
                    $clean[$k] = mb_substr($val, 0, 50);
                }
            }
            $this->kv_suite_model->save_settings(['production_stage_labels' => json_encode($clean)]);
            set_alert('success', 'Judul kolom Kanban berhasil diperbarui.');
        }
        redirect(admin_url('kv_suite/production'));
    }

    public function create_spk()
    {
        $isEdit = !empty($this->input->post('id'));
        if (!has_permission('kv_production', '', $isEdit ? 'edit' : 'create')) {
            access_denied('kv_production');
        }
        if ($this->input->method() === 'post') {
            $post = $this->input->post();
            $designFile = $this->_handle_design_upload();
            if ($designFile) {
                $post['design_file'] = $designFile;
            }

            if (!empty($post['id'])) {
                $this->kv_suite_model->save_production_order($post, (int) $post['id']);
                set_alert('success', 'SPK Produksi berhasil diperbarui.');
            } elseif (!empty($post['invoice_id']) && !empty($post['from_invoice'])) {
                $this->kv_suite_model->create_production_from_invoice((int) $post['invoice_id'], $post);
                set_alert('success', 'SPK Produksi berhasil dibuat dari Invoice.');
            } else {
                $this->kv_suite_model->save_production_order($post);
                set_alert('success', 'SPK Produksi baru berhasil dibuat.');
            }
        }
        $this->_safe_redirect($this->input->post('redirect_to'), admin_url('kv_suite/production'));
    }

    public function update_spk_stage()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_production', '', 'edit') && !has_permission('kv_production', '', 'create') && !is_admin()) {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            return;
        }
        $id    = (int) $this->input->post('id');
        $stage = trim((string) $this->input->post('stage'));
        $ok    = $this->kv_suite_model->update_production_stage($id, $stage);
        echo json_encode(['success' => $ok]);
    }

    public function delete_spk($id)
    {
        if (!has_permission('kv_production', '', 'delete')) {
            access_denied('kv_production');
        }
        $this->kv_suite_model->delete_production_order((int) $id);
        set_alert('success', 'SPK Produksi telah dihapus.');
        redirect(admin_url('kv_suite/production'));
    }

    public function print_spk($id)
    {
        if (!has_permission('kv_production', '', 'view') && !has_permission('invoices', '', 'view')) {
            access_denied('kv_production');
        }
        $order = $this->kv_suite_model->get_production_order((int) $id);
        if (!$order) {
            show_404();
        }
        $data['order']            = $order;
        $data['stages']           = kv_production_stages();
        $data['settings']         = $this->kv_suite_model->get_settings();
        $data['company_logo_url'] = $this->_get_company_logo_url();
        $this->load->view('kv_suite/print_spk', $data);
    }

    private function _handle_design_upload()
    {
        if (empty($_FILES['design_file']['name']) || ($_FILES['design_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $tmp = (string) ($_FILES['design_file']['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return null;
        }
        if ((int) ($_FILES['design_file']['size'] ?? 0) > 15 * 1024 * 1024) {
            return null;
        }
        $uploadDir = FCPATH . 'uploads/kv_suite/designs/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }
        $htaccessFile = $uploadDir . '.htaccess';
        if (!is_file($htaccessFile)) {
            @file_put_contents($htaccessFile, "Options -Indexes\n<FilesMatch \"\\.(php|php[0-9]|phtml|phar|svg|html|htm)$\">\n    Require all denied\n</FilesMatch>\n");
        }
        $ext = strtolower(pathinfo($_FILES['design_file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'cdr', 'ai', 'zip'];
        if (!in_array($ext, $allowed, true)) {
            return null;
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) && @getimagesize($tmp) === false) {
            return null;
        }
        $safeName = 'design_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (@move_uploaded_file($tmp, $uploadDir . $safeName)) {
            return $safeName;
        }
        return null;
    }

    // =========================================================================
    // 4. PENGIRIMAN, RESI, LABEL KIRIM & SURAT JALAN
    // =========================================================================

    public function shipping()
    {
        if (!has_permission('kv_shipping', '', 'view')) {
            access_denied('kv_shipping');
        }
        $status = trim((string) ($this->input->get('status') ?? ''));
        $q      = trim((string) ($this->input->get('q') ?? ''));

        $data['title']           = 'Manajemen Pengiriman, Resi & Label Kirim';
        $data['status_filter']   = $status;
        $data['q']               = $q;
        $data['shipments']       = $this->kv_suite_model->get_shipments(['status' => $status, 'q' => $q]);
        $data['statuses']        = kv_shipment_statuses();
        $data['couriers']        = kv_couriers_list(true);
        $data['recent_invoices'] = $this->kv_suite_model->get_recent_invoices_for_select(80);
        $data['settings']        = $this->kv_suite_model->get_settings();
        $data['ship_tpl']        = $this->kv_suite_model->get_wa_template('shipping_resi');

        $this->load->view('kv_suite/shipping', $data);
    }

    public function save_shipment()
    {
        $isEdit = !empty($this->input->post('id'));
        if (!has_permission('kv_shipping', '', $isEdit ? 'edit' : 'create')) {
            access_denied('kv_shipping');
        }
        if ($this->input->method() === 'post') {
            $post = $this->input->post();
            $id   = !empty($post['id']) ? (int) $post['id'] : null;
            $this->kv_suite_model->save_shipment($post, $id);
            set_alert('success', 'Data pengiriman & nomor resi berhasil disimpan.');
        }
        $this->_safe_redirect($this->input->post('redirect_to'), admin_url('kv_suite/shipping'));
    }

    public function delete_shipment($id)
    {
        if (!has_permission('kv_shipping', '', 'delete')) {
            access_denied('kv_shipping');
        }
        $this->kv_suite_model->delete_shipment((int) $id);
        set_alert('success', 'Data pengiriman dihapus.');
        redirect(admin_url('kv_suite/shipping'));
    }

    public function print_label($id)
    {
        if (!has_permission('kv_shipping', '', 'view') && !has_permission('invoices', '', 'view')) {
            access_denied('kv_shipping');
        }
        $shipment = $this->kv_suite_model->get_shipment((int) $id);
        if (!$shipment) {
            show_404();
        }
        $data['shipment']         = $shipment;
        $data['settings']         = $this->kv_suite_model->get_settings();
        $data['company_logo_url'] = $this->_get_company_logo_url();
        $this->load->view('kv_suite/print_label', $data);
    }

    public function print_surat_jalan($id)
    {
        if (!has_permission('kv_shipping', '', 'view') && !has_permission('invoices', '', 'view')) {
            access_denied('kv_shipping');
        }
        $shipment = $this->kv_suite_model->get_shipment((int) $id);
        if (!$shipment) {
            show_404();
        }
        $data['shipment']         = $shipment;
        $data['settings']         = $this->kv_suite_model->get_settings();
        $data['company_logo_url'] = $this->_get_company_logo_url();
        $this->load->view('kv_suite/print_surat_jalan', $data);
    }

    // =========================================================================
    // 5. KATALOG PRODUK & HARGA BERTINGKAT (GROSIR)
    // =========================================================================

    public function catalog()
    {
        if (!has_permission('kv_catalog', '', 'view')) {
            access_denied('kv_catalog');
        }
        $data['title']    = 'Katalog Produk & Harga Grosir Bertingkat';
        $data['products'] = $this->kv_suite_model->get_catalog_with_tiers();
        $data['clients']  = $this->kv_suite_model->get_clients_for_select(150);
        $this->load->view('kv_suite/catalog', $data);
    }

    public function save_product()
    {
        $isEdit = !empty($this->input->post('id'));
        if (!has_permission('kv_catalog', '', $isEdit ? 'edit' : 'create')) {
            access_denied('kv_catalog');
        }
        if ($this->input->method() === 'post') {
            $post = $this->input->post();
            if (isset($post['rate'])) {
                $rawRate = trim((string) $post['rate']);
                if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawRate)) {
                    $post['rate'] = str_replace('.', '', $rawRate);
                }
            }
            $id   = !empty($post['id']) ? (int) $post['id'] : null;
            if (trim((string) ($post['description'] ?? '')) === '') {
                set_alert('warning', 'Nama produk wajib diisi.');
            } else {
                if (!empty($_FILES['product_image']['name']) && is_uploaded_file($_FILES['product_image']['tmp_name'])) {
                    $tmpImg = (string) $_FILES['product_image']['tmp_name'];
                    $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && (int) $_FILES['product_image']['size'] <= 5 * 1024 * 1024 && @getimagesize($tmpImg) !== false) {
                        $dir = FCPATH . 'uploads/kv_suite/products/';
                        if (!is_dir($dir)) {
                            @mkdir($dir, 0755, true);
                        }
                        if (!is_file($dir . '.htaccess')) {
                            @file_put_contents($dir . '.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|php[0-9]|phtml|phar|svg|html|htm)$\">\n    Require all denied\n</FilesMatch>\n");
                        }
                        $fname = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                        if (move_uploaded_file($tmpImg, $dir . $fname)) {
                            $post['image'] = $fname;
                        }
                    } else {
                        set_alert('warning', 'Gambar produk harus berupa file gambar valid berformat JPG, PNG, atau WEBP (maksimal 5 MB).');
                        redirect(admin_url('kv_suite/catalog'));
                        return;
                    }
                }
                $this->kv_suite_model->save_catalog_product($post, $id);
                set_alert('success', $id ? 'Produk katalog berhasil diperbarui.' : 'Produk berhasil disimpan ke Katalog & Master Item.');
            }
        }
        redirect(admin_url('kv_suite/catalog'));
    }

    public function delete_product($id)
    {
        if (!has_permission('kv_catalog', '', 'delete')) {
            access_denied('kv_catalog');
        }
        if ($this->kv_suite_model->delete_catalog_product((int) $id)) {
            set_alert('success', 'Produk dan aturan harga grosirnya berhasil dihapus.');
        } else {
            set_alert('warning', 'Produk tidak ditemukan atau gagal dihapus.');
        }
        redirect(admin_url('kv_suite/catalog'));
    }

    public function duplicate_product($id)
    {
        if (!has_permission('kv_catalog', '', 'create')) {
            access_denied('kv_catalog');
        }
        if ($this->kv_suite_model->duplicate_catalog_product((int) $id)) {
            set_alert('success', 'Produk berhasil diduplikat beserta aturan harga grosirnya.');
        }
        redirect(admin_url('kv_suite/catalog'));
    }

    public function save_tier()
    {
        $tierId = !empty($this->input->post('tier_id')) ? (int) $this->input->post('tier_id') : null;
        if (!has_permission('kv_catalog', '', $tierId ? 'edit' : 'create')) {
            access_denied('kv_catalog');
        }
        if ($this->input->method() === 'post') {
            $itemId    = (int) $this->input->post('item_id');
            $minQty    = (int) $this->input->post('min_qty');
            $maxQty    = $this->input->post('max_qty');
            $rawUnitPrice = trim((string) $this->input->post('unit_price'));
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawUnitPrice)) {
                $rawUnitPrice = str_replace('.', '', $rawUnitPrice);
            }
            $unitPrice = (float) $rawUnitPrice;
            $label     = (string) $this->input->post('label');
            if ($itemId > 0 && $unitPrice > 0) {
                $this->kv_suite_model->add_price_tier($itemId, $minQty, $maxQty, $unitPrice, $label, $tierId);
                set_alert('success', $tierId ? 'Aturan harga grosir diperbarui.' : 'Aturan harga bertingkat berhasil ditambahkan.');
            }
        }
        redirect(admin_url('kv_suite/catalog'));
    }

    public function delete_tier($tierId)
    {
        if (!has_permission('kv_catalog', '', 'delete')) {
            access_denied('kv_catalog');
        }
        $this->kv_suite_model->delete_price_tier((int) $tierId);
        set_alert('success', 'Aturan harga bertingkat dihapus.');
        redirect(admin_url('kv_suite/catalog'));
    }

    public function calculate_price()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_catalog', '', 'view') && !has_permission('kv_quotations', '', 'view') && !has_permission('invoices', '', 'view')) {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            return;
        }
        $itemId = (int) ($this->input->get_post('item_id') ?: 0);
        $qty    = (int) ($this->input->get_post('qty') ?: 1);
        $res    = $this->kv_suite_model->calculate_tiered_price($itemId, $qty);
        if (!$res) {
            echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan.']);
            return;
        }
        echo json_encode(['success' => true, 'data' => $res]);
    }

    // =========================================================================
    // 6. PENAWARAN CEPAT (QUOTATION) & PIPELINE FOLLOW-UP
    // =========================================================================

    public function quotations()
    {
        if (!has_permission('kv_quotations', '', 'view')) {
            access_denied('kv_quotations');
        }
        $stage = trim((string) ($this->input->get('stage') ?? ''));
        $data['title']       = 'Penawaran Cepat (Quotation) & Follow-up Prospek';
        $data['stage_filter'] = $stage;
        $data['followups']   = $this->kv_suite_model->get_followups($stage);
        $data['quotations']  = $this->kv_suite_model->get_recent_quotations(25);
        $data['stages']      = kv_followup_stages();
        $data['products']    = $this->kv_suite_model->get_catalog_with_tiers();
        $data['clients']     = $this->kv_suite_model->get_clients_for_select(150);
        $data['settings']    = $this->kv_suite_model->get_settings();
        $data['quote_tpl']   = $this->kv_suite_model->get_wa_template('quotation_followup');

        $this->load->view('kv_suite/quotations', $data);
    }

    public function save_followup()
    {
        $isEdit = !empty($this->input->post('id'));
        if (!has_permission('kv_quotations', '', $isEdit ? 'edit' : 'create')) {
            access_denied('kv_quotations');
        }
        if ($this->input->method() === 'post') {
            $post = $this->input->post();
            if (isset($post['estimated_value'])) {
                $rawEst = trim((string) $post['estimated_value']);
                if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawEst)) {
                    $post['estimated_value'] = str_replace('.', '', $rawEst);
                }
            }
            $id   = !empty($post['id']) ? (int) $post['id'] : null;
            $this->kv_suite_model->save_followup($post, $id);
            set_alert('success', 'Prospek & jadwal follow-up berhasil disimpan.');
        }
        redirect(admin_url('kv_suite/quotations'));
    }

    public function update_followup_stage()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_quotations', '', 'edit') && !has_permission('kv_quotations', '', 'create')) {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            return;
        }
        $id       = (int) $this->input->post('id');
        $stage    = trim((string) $this->input->post('stage'));
        $nextDate = trim((string) ($this->input->post('next_followup_date') ?? ''));
        $this->kv_suite_model->update_followup_stage($id, $stage, $nextDate ?: null);
        echo json_encode(['success' => true]);
    }

    public function delete_followup($id)
    {
        if (!has_permission('kv_quotations', '', 'delete')) {
            access_denied('kv_quotations');
        }
        $this->kv_suite_model->delete_followup((int) $id);
        set_alert('success', 'Data prospek dihapus.');
        redirect(admin_url('kv_suite/quotations'));
    }

    public function create_quick_quotation()
    {
        if (!has_permission('kv_quotations', '', 'create')) {
            access_denied('kv_quotations');
        }
        if ($this->input->method() === 'post') {
            $post  = $this->input->post();
            $descs = $post['item_desc'] ?? [];
            $longs = $post['item_long'] ?? [];
            $qtys  = $post['item_qty'] ?? [];
            $rates = $post['item_rate'] ?? [];
            $units = $post['item_unit'] ?? [];

            $items = [];
            for ($i = 0; $i < count($descs); $i++) {
                if (trim((string) ($descs[$i] ?? '')) === '') {
                    continue;
                }
                $rawRate = trim((string) ($rates[$i] ?? '0'));
                if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawRate)) {
                    $rawRate = str_replace('.', '', $rawRate);
                }
                $items[] = [
                    'description'      => $descs[$i],
                    'long_description' => $longs[$i] ?? '',
                    'qty'              => $qtys[$i] ?? 1,
                    'rate'             => (float) $rawRate,
                    'unit'             => $units[$i] ?? 'Pcs',
                ];
            }
            $post['items'] = $items;
            $res = $this->kv_suite_model->create_quick_quotation($post);
            if (!empty($res['error'])) {
                set_alert('warning', $res['error']);
            } else {
                set_alert('success', 'Penawaran (Quotation) berhasil dibuat dan masuk ke jadwal follow-up H+2!');
            }
        }
        redirect(admin_url('kv_suite/quotations'));
    }

    public function update_quotation()
    {
        if (!has_permission('kv_quotations', '', 'edit')) {
            access_denied('kv_quotations');
        }
        if ($this->input->method() === 'post') {
            $post  = $this->input->post();
            $estId = (int) ($post['estimate_id'] ?? 0);
            $descs = $post['item_desc'] ?? [];
            $longs = $post['item_long'] ?? [];
            $qtys  = $post['item_qty'] ?? [];
            $rates = $post['item_rate'] ?? [];
            $units = $post['item_unit'] ?? [];

            $items = [];
            for ($i = 0; $i < count($descs); $i++) {
                if (trim((string) ($descs[$i] ?? '')) === '') {
                    continue;
                }
                $rawRate = trim((string) ($rates[$i] ?? '0'));
                if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawRate)) {
                    $rawRate = str_replace('.', '', $rawRate);
                }
                $items[] = [
                    'description'      => $descs[$i],
                    'long_description' => $longs[$i] ?? '',
                    'qty'              => $qtys[$i] ?? 1,
                    'rate'             => (float) $rawRate,
                    'unit'             => $units[$i] ?? 'Pcs',
                ];
            }
            $post['items'] = $items;
            $res = $this->kv_suite_model->update_quick_quotation($estId, $post);
            if (!empty($res['error'])) {
                set_alert('warning', $res['error']);
            } else {
                set_alert('success', 'Data penawaran berhasil diperbarui.');
            }
        }
        redirect(admin_url('kv_suite/quotations'));
    }

    public function delete_quotation($estimateId)
    {
        if (!has_permission('kv_quotations', '', 'delete')) {
            access_denied('kv_quotations');
        }
        if ($this->kv_suite_model->delete_quotation((int) $estimateId)) {
            set_alert('success', 'Penawaran berhasil dihapus.');
        } else {
            set_alert('warning', 'Penawaran gagal dihapus atau tidak ditemukan.');
        }
        redirect(admin_url('kv_suite/quotations'));
    }

    public function convert_estimate_to_invoice($estimateId)
    {
        if (!has_permission('invoices', '', 'create') && !has_permission('kv_quotations', '', 'edit')) {
            access_denied('kv_quotations');
        }
        $this->load->model('estimates_model');
        $invoiceId = $this->estimates_model->convert_to_invoice((int) $estimateId, false, false);
        if ($invoiceId) {
            // Mark linked follow-up as won
            $this->db->where('estimate_id', (int) $estimateId)->update(db_prefix() . 'kv_followups', [
                'stage'      => 'won',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            set_alert('success', 'Penawaran berhasil dikonversi menjadi Invoice #' . $invoiceId . '!');
            redirect(admin_url('invoices/list_invoices/' . $invoiceId));
        }
        set_alert('warning', 'Gagal mengonversi penawaran ke invoice.');
        redirect(admin_url('kv_suite/quotations'));
    }

    // =========================================================================
    // 7. GAJI KARYAWAN (PAYROLL, SLIP GAJI, LEMBUR, KASBON & INTEGRASI BIAYA)
    // =========================================================================

    public function payroll()
    {
        if (!has_permission('kv_payroll', '', 'view')) {
            access_denied('kv_payroll');
        }
        $periodYm = trim((string) ($this->input->get('period') ?: date('Y-m')));
        if ($periodYm !== 'all' && !preg_match('/^\d{4}-\d{2}$/', $periodYm)) {
            $periodYm = date('Y-m');
        }
        $payCycle = trim((string) ($this->input->get('cycle') ?: ''));
        if (!in_array($payCycle, ['', 'monthly', 'weekly'], true)) {
            $payCycle = '';
        }
        $tab = trim((string) ($this->input->get('tab') ?: 'slips'));
        if (!in_array($tab, ['slips', 'employees', 'advances'], true)) {
            $tab = 'slips';
        }

        $periodOptions = [];
        for ($i = -2; $i < 12; $i++) {
            $ts = strtotime(date('Y-m-01') . ' ' . ($i >= 0 ? '-' . $i : '+' . abs($i)) . ' months');
            $ym = date('Y-m', $ts);
            $periodOptions[$ym] = date('M Y', $ts);
        }
        if ($periodYm !== 'all' && !isset($periodOptions[$periodYm])) {
            $periodOptions[$periodYm] = $periodYm;
        }
        krsort($periodOptions);

        $data['title']          = 'Manajemen Gaji Karyawan & Slip Gaji';
        $data['period_ym']      = $periodYm;
        $data['pay_cycle']      = $payCycle;
        $data['period_options'] = $periodOptions;
        $data['active_tab']     = $tab;
        $data['summary']        = $this->kv_suite_model->get_payroll_summary($periodYm, $payCycle);
        $data['slips']          = $this->kv_suite_model->get_payroll_slips($periodYm, ['pay_cycle' => $payCycle]);
        $data['employees']      = $this->kv_suite_model->get_payroll_employees();
        $data['advances']       = $this->kv_suite_model->get_payroll_advances();
        $data['staff_list']     = $this->kv_suite_model->get_active_staff();
        $data['statuses']       = kv_payroll_statuses();
        $data['salary_types']   = kv_salary_types();
        $data['pay_cycles']     = kv_pay_cycles();
        $data['payment_modes']  = $this->kv_suite_model->get_payment_modes();
        $data['settings']       = $this->kv_suite_model->get_settings();

        $this->load->view('kv_suite/payroll', $data);
    }

    public function search_payroll()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!has_permission('kv_payroll', '', 'view')) {
            echo json_encode(['success' => false, 'count' => 0, 'matched_ids' => []]);
            return;
        }
        $type   = trim((string) ($this->input->get_post('type') ?: 'slips'));
        $q      = trim((string) ($this->input->get_post('q') ?? ''));
        $period = trim((string) ($this->input->get_post('period') ?: date('Y-m')));
        $cycle  = trim((string) ($this->input->get_post('cycle') ?? ''));
        $status = trim((string) ($this->input->get_post('status') ?? ''));

        if ($type === 'employees') {
            $rows = $this->kv_suite_model->get_payroll_employees($q, false);
            echo json_encode(['success' => true, 'count' => count($rows), 'matched_ids' => array_map('intval', array_column($rows, 'id'))]);
            return;
        }
        if ($type === 'advances') {
            $rows = $this->kv_suite_model->get_payroll_advances($q, $status);
            echo json_encode(['success' => true, 'count' => count($rows), 'matched_ids' => array_map('intval', array_column($rows, 'id'))]);
            return;
        }
        $rows = $this->kv_suite_model->get_payroll_slips($period, ['q' => $q, 'status' => $status, 'pay_cycle' => $cycle]);
        echo json_encode(['success' => true, 'count' => count($rows), 'matched_ids' => array_map('intval', array_column($rows, 'id'))]);
    }

    public function save_payroll_employee()
    {
        $isEdit = !empty($this->input->post('id'));
        if (!has_permission('kv_payroll', '', $isEdit ? 'edit' : 'create')) {
            access_denied('kv_payroll');
        }
        if ($this->input->method() === 'post') {
            $post = $this->input->post();
            if (trim((string) ($post['full_name'] ?? '')) === '') {
                set_alert('warning', 'Nama lengkap karyawan wajib diisi.');
            } else {
                $id = !empty($post['id']) ? (int) $post['id'] : null;
                $this->kv_suite_model->save_payroll_employee($post, $id);
                set_alert('success', $id ? 'Data profil gaji karyawan diperbarui.' : 'Karyawan baru berhasil ditambahkan.');
            }
        }
        redirect(admin_url('kv_suite/payroll?tab=employees'));
    }

    public function delete_payroll_employee($id)
    {
        if (!has_permission('kv_payroll', '', 'delete')) {
            access_denied('kv_payroll');
        }
        $res = $this->kv_suite_model->delete_payroll_employee((int) $id);
        set_alert('success', $res === 'deactivated'
            ? 'Karyawan dinonaktifkan (riwayat slip gaji tetap tersimpan aman).'
            : 'Data karyawan berhasil dihapus.');
        redirect(admin_url('kv_suite/payroll?tab=employees'));
    }

    public function generate_payroll_period()
    {
        if (!has_permission('kv_payroll', '', 'create')) {
            access_denied('kv_payroll');
        }
        $period = trim((string) ($this->input->post('period_ym') ?: $this->input->get('period') ?: date('Y-m')));
        if (!preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period = date('Y-m');
        }
        $cycle = trim((string) ($this->input->post('pay_cycle') ?: 'monthly'));
        $weekNo = max(1, min(5, (int) ($this->input->post('week_no') ?: 1)));
        $includeAll = !empty($this->input->post('include_all'));

        $res = $this->kv_suite_model->generate_payroll_for_period($period, $cycle, $weekNo, $includeAll);
        $cycleLbl = ($cycle === 'weekly') ? ('Mingguan (Minggu ' . $weekNo . ')') : 'Bulanan';
        set_alert('success', "Generate {$cycleLbl} selesai: {$res['created']} slip baru dibuat untuk {$res['period_key']} ({$res['skipped']} sudah ada).");
        redirect(admin_url('kv_suite/payroll?period=' . urlencode($period) . '&cycle=' . urlencode($cycle)));
    }

    public function save_payroll_slip()
    {
        $isEdit = !empty($this->input->post('id'));
        if (!has_permission('kv_payroll', '', $isEdit ? 'edit' : 'create')) {
            access_denied('kv_payroll');
        }
        $period = date('Y-m');
        if ($this->input->method() === 'post') {
            $post = $this->input->post();
            $period = trim((string) ($post['period_ym'] ?? date('Y-m')));
            $id = !empty($post['id']) ? (int) $post['id'] : null;
            $post['manual_base_override'] = 1;
            $res = $this->kv_suite_model->save_payroll_slip($post, $id);
            if (!empty($res['error'])) {
                set_alert('warning', $res['error']);
            } else {
                set_alert('success', $id ? 'Slip gaji karyawan berhasil diperbarui.' : 'Slip gaji karyawan berhasil dibuat.');
            }
        }
        redirect(admin_url('kv_suite/payroll?period=' . urlencode($period)));
    }

    public function pay_payroll_slip()
    {
        if (!has_permission('kv_payroll', '', 'edit')) {
            access_denied('kv_payroll');
        }
        $period = trim((string) ($this->input->post('redirect_period') ?: date('Y-m')));
        if ($this->input->method() === 'post') {
            $id = (int) $this->input->post('slip_id');
            $method = trim((string) ($this->input->post('payment_method') ?: 'Transfer Bank'));
            $ref    = trim((string) ($this->input->post('payment_ref') ?? ''));
            $paidAt = trim((string) ($this->input->post('paid_at') ?: date('Y-m-d')));
            $recExp = !empty($this->input->post('record_expense'));
            if ($this->kv_suite_model->mark_payroll_slip_paid($id, $method, $ref, $paidAt, $recExp)) {
                set_alert('success', 'Slip gaji ditandai DIBAYAR' . ($recExp ? ' dan otomatis tercatat di Biaya & HPP.' : '.'));
            }
        }
        redirect(admin_url('kv_suite/payroll?period=' . urlencode($period)));
    }

    public function delete_payroll_slip($id)
    {
        if (!has_permission('kv_payroll', '', 'delete')) {
            access_denied('kv_payroll');
        }
        $period = trim((string) ($this->input->get('period') ?: date('Y-m')));
        $this->kv_suite_model->delete_payroll_slip((int) $id);
        set_alert('success', 'Slip gaji berhasil dihapus.');
        redirect(admin_url('kv_suite/payroll?period=' . urlencode($period)));
    }

    public function print_payroll_slip($id)
    {
        if (!has_permission('kv_payroll', '', 'view')) {
            access_denied('kv_payroll');
        }
        $slip = $this->kv_suite_model->get_payroll_slip((int) $id);
        if (!$slip) {
            show_404();
        }
        $data['slips']            = [$slip];
        $data['slip']             = $slip;
        $data['statuses']         = kv_payroll_statuses();
        $data['salary_types']     = kv_salary_types();
        $data['pay_cycles']       = kv_pay_cycles();
        $data['settings']         = $this->kv_suite_model->get_settings();
        $data['company_logo_url'] = $this->_get_company_logo_url();
        $this->load->view('kv_suite/print_payroll_slip', $data);
    }

    public function print_payroll_slips_bulk()
    {
        if (!has_permission('kv_payroll', '', 'view')) {
            access_denied('kv_payroll');
        }
        $rawIds = trim((string) ($this->input->get('ids') ?? $this->input->post('ids') ?? ''));
        $ids = is_array($this->input->post('slip_ids'))
            ? $this->input->post('slip_ids')
            : array_filter(array_map('intval', explode(',', $rawIds)));
        $slips = $this->kv_suite_model->get_payroll_slips_by_ids($ids);
        if (empty($slips)) {
            set_alert('warning', 'Pilih minimal satu slip gaji untuk dicetak massal.');
            redirect(admin_url('kv_suite/payroll'));
            return;
        }
        $data['slips']            = $slips;
        $data['slip']             = $slips[0];
        $data['statuses']         = kv_payroll_statuses();
        $data['salary_types']     = kv_salary_types();
        $data['pay_cycles']       = kv_pay_cycles();
        $data['settings']         = $this->kv_suite_model->get_settings();
        $data['company_logo_url'] = $this->_get_company_logo_url();
        $this->load->view('kv_suite/print_payroll_slip', $data);
    }

    public function bulk_edit_payroll_slips()
    {
        if (!has_permission('kv_payroll', '', 'edit')) {
            access_denied('kv_payroll');
        }
        $period = trim((string) ($this->input->post('redirect_period') ?: date('Y-m')));
        if ($this->input->method() === 'post') {
            $rawIds = trim((string) ($this->input->post('bulk_ids') ?? ''));
            $ids = array_filter(array_map('intval', explode(',', $rawIds)));
            $cnt = $this->kv_suite_model->bulk_update_payroll_slips($ids, $this->input->post());
            set_alert($cnt > 0 ? 'success' : 'warning', $cnt > 0
                ? ($cnt . ' slip gaji berhasil diperbarui secara massal.')
                : 'Pilih minimal satu slip gaji untuk diedit massal.');
        }
        redirect(admin_url('kv_suite/payroll?period=' . urlencode($period)));
    }

    public function bulk_delete_payroll_slips()
    {
        if (!has_permission('kv_payroll', '', 'delete')) {
            access_denied('kv_payroll');
        }
        $period = trim((string) ($this->input->post('redirect_period') ?: date('Y-m')));
        if ($this->input->method() === 'post') {
            $rawIds = trim((string) ($this->input->post('bulk_ids') ?? ''));
            $ids = array_filter(array_map('intval', explode(',', $rawIds)));
            $cnt = $this->kv_suite_model->bulk_delete_payroll_slips($ids);
            set_alert($cnt > 0 ? 'success' : 'warning', $cnt > 0
                ? ($cnt . ' slip gaji berhasil dihapus secara massal.')
                : 'Tidak ada slip gaji yang dipilih untuk dihapus.');
        }
        redirect(admin_url('kv_suite/payroll?period=' . urlencode($period)));
    }

    public function bulk_edit_payroll_employees()
    {
        if (!has_permission('kv_payroll', '', 'edit')) {
            access_denied('kv_payroll');
        }
        if ($this->input->method() === 'post') {
            $rawIds = trim((string) ($this->input->post('bulk_ids') ?? ''));
            $ids = array_filter(array_map('intval', explode(',', $rawIds)));
            $cnt = $this->kv_suite_model->bulk_update_payroll_employees($ids, $this->input->post());
            set_alert($cnt > 0 ? 'success' : 'warning', $cnt > 0
                ? ($cnt . ' data karyawan berhasil diperbarui secara massal.')
                : 'Pilih karyawan dan isi minimal satu kolom perubahan.');
        }
        redirect(admin_url('kv_suite/payroll?tab=employees'));
    }

    public function bulk_delete_payroll_employees()
    {
        if (!has_permission('kv_payroll', '', 'delete')) {
            access_denied('kv_payroll');
        }
        if ($this->input->method() === 'post') {
            $rawIds = trim((string) ($this->input->post('bulk_ids') ?? ''));
            $ids = array_filter(array_map('intval', explode(',', $rawIds)));
            $cnt = $this->kv_suite_model->bulk_delete_payroll_employees($ids);
            set_alert($cnt > 0 ? 'success' : 'warning', $cnt > 0
                ? ($cnt . ' data karyawan berhasil dihapus / dinonaktifkan secara massal.')
                : 'Tidak ada karyawan yang dipilih.');
        }
        redirect(admin_url('kv_suite/payroll?tab=employees'));
    }

    public function print_payroll_employees_bulk()
    {
        if (!has_permission('kv_payroll', '', 'view')) {
            access_denied('kv_payroll');
        }
        $rawIds = trim((string) ($this->input->get('ids') ?? ''));
        $ids = array_filter(array_map('intval', explode(',', $rawIds)));
        $rows = $this->kv_suite_model->get_payroll_employees_by_ids($ids);
        if (empty($rows)) {
            set_alert('warning', 'Pilih minimal satu karyawan untuk dicetak.');
            redirect(admin_url('kv_suite/payroll?tab=employees'));
            return;
        }
        $data['report_type']      = 'employees';
        $data['rows']             = $rows;
        $data['salary_types']     = kv_salary_types();
        $data['settings']         = $this->kv_suite_model->get_settings();
        $data['company_logo_url'] = $this->_get_company_logo_url();
        $this->load->view('kv_suite/print_payroll_bulk_report', $data);
    }

    public function bulk_edit_payroll_advances()
    {
        if (!has_permission('kv_payroll', '', 'edit')) {
            access_denied('kv_payroll');
        }
        if ($this->input->method() === 'post') {
            $rawIds = trim((string) ($this->input->post('bulk_ids') ?? ''));
            $ids = array_filter(array_map('intval', explode(',', $rawIds)));
            $cnt = $this->kv_suite_model->bulk_update_payroll_advances($ids, $this->input->post());
            set_alert($cnt > 0 ? 'success' : 'warning', $cnt > 0
                ? ($cnt . ' data kasbon berhasil diperbarui secara massal.')
                : 'Pilih minimal satu data kasbon untuk diedit massal.');
        }
        redirect(admin_url('kv_suite/payroll?tab=advances'));
    }

    public function bulk_delete_payroll_advances()
    {
        if (!has_permission('kv_payroll', '', 'delete')) {
            access_denied('kv_payroll');
        }
        if ($this->input->method() === 'post') {
            $rawIds = trim((string) ($this->input->post('bulk_ids') ?? ''));
            $ids = array_filter(array_map('intval', explode(',', $rawIds)));
            $cnt = $this->kv_suite_model->bulk_delete_payroll_advances($ids);
            set_alert($cnt > 0 ? 'success' : 'warning', $cnt > 0
                ? ($cnt . ' data kasbon berhasil dihapus secara massal.')
                : 'Tidak ada data kasbon yang dipilih.');
        }
        redirect(admin_url('kv_suite/payroll?tab=advances'));
    }

    public function print_payroll_advances_bulk()
    {
        if (!has_permission('kv_payroll', '', 'view')) {
            access_denied('kv_payroll');
        }
        $rawIds = trim((string) ($this->input->get('ids') ?? ''));
        $ids = array_filter(array_map('intval', explode(',', $rawIds)));
        $rows = $this->kv_suite_model->get_payroll_advances_by_ids($ids);
        if (empty($rows)) {
            set_alert('warning', 'Pilih minimal satu data kasbon untuk dicetak.');
            redirect(admin_url('kv_suite/payroll?tab=advances'));
            return;
        }
        $data['report_type']      = 'advances';
        $data['rows']             = $rows;
        $data['settings']         = $this->kv_suite_model->get_settings();
        $data['company_logo_url'] = $this->_get_company_logo_url();
        $this->load->view('kv_suite/print_payroll_bulk_report', $data);
    }

    public function export_payroll_csv()
    {
        if (!has_permission('kv_payroll', '', 'view')) {
            access_denied('kv_payroll');
        }
        $period = trim((string) ($this->input->get('period') ?: date('Y-m')));
        $cycle  = trim((string) ($this->input->get('cycle') ?: ''));
        $slips = $this->kv_suite_model->get_payroll_slips($period, ['pay_cycle' => $cycle]);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="rekap_gaji_' . preg_replace('/[^0-9a-zA-Z_-]/', '', $period) . ($cycle ? '_' . $cycle : '') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'No. Slip', 'Siklus', 'Periode', 'Rentang Tanggal', 'Kode', 'Nama Karyawan', 'Jabatan', 'Divisi',
            'Bank', 'No. Rekening', 'Atas Nama', 'Hari Hadir', 'Jam Lembur',
            'Gaji Pokok', 'Tunjangan Total', 'Uang Lembur', 'Bonus Produksi',
            'Pendapatan Kotor', 'Potongan Kasbon', 'Potongan BPJS & Lainnya',
            'Total Potongan', 'Gaji Bersih (THP)', 'Status', 'Tanggal Bayar',
        ]);
        foreach ($slips as $s) {
            $tunj = (float) $s['allowance_position'] + (float) $s['allowance_transport'] + (float) $s['allowance_meal'] + (float) $s['other_allowance'];
            $potLain = (float) $s['deduction_absent'] + (float) $s['deduction_bpjs_kes'] + (float) $s['deduction_bpjs_tk'] + (float) $s['deduction_tax'] + (float) $s['deduction_other'];
            $rangeStr = (!empty($s['period_start']) && !empty($s['period_end'])) ? ($s['period_start'] . ' s/d ' . $s['period_end']) : $s['period_ym'];
            fputcsv($out, [
                $this->_csv_cell($s['slip_number']),
                $this->_csv_cell(($s['pay_cycle'] ?? 'monthly') === 'weekly' ? 'Mingguan' : 'Bulanan'),
                $this->_csv_cell($s['period_ym']),
                $this->_csv_cell($rangeStr),
                $this->_csv_cell($s['employee_code']),
                $this->_csv_cell($s['full_name']),
                $this->_csv_cell($s['position']),
                $this->_csv_cell($s['department']),
                $this->_csv_cell($s['bank_name']),
                $this->_csv_cell($s['bank_account']),
                $this->_csv_cell($s['bank_holder']),
                (int) $s['work_days'],
                (float) $s['overtime_hours'],
                (float) $s['base_salary'],
                $tunj,
                (float) $s['overtime_pay'],
                (float) $s['bonus_production'],
                (float) $s['gross_salary'],
                (float) $s['deduction_advance'],
                $potLain,
                (float) $s['total_deductions'],
                (float) $s['net_salary'],
                $this->_csv_cell($s['status']),
                $this->_csv_cell($s['paid_at'] ?: '-'),
            ]);
        }
        fclose($out);
        exit;
    }

    public function save_payroll_advance()
    {
        $isEdit = !empty($this->input->post('id'));
        if (!has_permission('kv_payroll', '', $isEdit ? 'edit' : 'create')) {
            access_denied('kv_payroll');
        }
        if ($this->input->method() === 'post') {
            $post = $this->input->post();
            if ((int) ($post['employee_id'] ?? 0) <= 0 || (float) ($post['amount'] ?? 0) <= 0) {
                set_alert('warning', 'Pilih karyawan dan isi nominal kasbon lebih dari 0.');
            } else {
                $id = !empty($post['id']) ? (int) $post['id'] : null;
                $this->kv_suite_model->save_payroll_advance($post, $id);
                set_alert('success', $id ? 'Data kasbon karyawan diperbarui.' : 'Kasbon karyawan berhasil dicatat.');
            }
        }
        redirect(admin_url('kv_suite/payroll?tab=advances'));
    }

    public function settle_payroll_advance()
    {
        if (!has_permission('kv_payroll', '', 'edit')) {
            access_denied('kv_payroll');
        }
        if ($this->input->method() === 'post') {
            $id = (int) $this->input->post('advance_id');
            $amt = (float) $this->input->post('pay_amount');
            if ($id > 0 && $amt > 0) {
                $this->kv_suite_model->settle_payroll_advance($id, $amt);
                set_alert('success', 'Pembayaran cicilan kasbon berhasil dicatat.');
            }
        }
        redirect(admin_url('kv_suite/payroll?tab=advances'));
    }

    public function delete_payroll_advance($id)
    {
        if (!has_permission('kv_payroll', '', 'delete')) {
            access_denied('kv_payroll');
        }
        $this->kv_suite_model->delete_payroll_advance((int) $id);
        set_alert('success', 'Data kasbon dihapus.');
        redirect(admin_url('kv_suite/payroll?tab=advances'));
    }

    // =========================================================================
    // 8. UPDATE PEMBARUAN VIA REPOSITORY GITHUB (ADMIN ONLY)
    // =========================================================================

    public function updater()
    {
        if (!is_admin() && !has_permission('kv_updater', '', 'view')) {
            access_denied('kv_updater');
        }
        $this->load->library('kv_suite/kv_updater');
        $data['title']           = 'Update Pembaruan Aplikasi (GitHub)';
        $data['updater_cfg']     = $this->kv_updater->get_config();
        $data['protected_paths'] = $this->kv_updater->get_protected_paths();
        $this->load->view('kv_suite/updater', $data);
    }

    public function save_github_updater_settings()
    {
        if (!is_admin() && !has_permission('kv_updater', '', 'edit')) {
            access_denied('kv_updater');
        }
        if ($this->input->method() === 'post') {
            $this->load->library('kv_suite/kv_updater');
            $rawRepo = trim((string) $this->input->post('github_repo'));
            $repo = $this->kv_updater->validate_repo($rawRepo);
            if ($rawRepo !== '' && $repo === '') {
                set_alert('warning', 'Format repository GitHub tidak valid. Gunakan format owner/repo (contoh: karyaveteran/crm-plakat).');
                redirect(admin_url('kv_suite/updater'));
                return;
            }
            $branch = $this->kv_updater->validate_branch($this->input->post('github_branch'));
            $mode   = in_array($this->input->post('github_update_mode'), ['branch', 'release'], true)
                ? $this->input->post('github_update_mode') : 'branch';

            $pairs = [
                'github_repo'        => $repo,
                'github_branch'      => $branch,
                'github_update_mode' => $mode,
            ];
            $newToken = trim((string) $this->input->post('github_token', false));
            if (!empty($this->input->post('clear_github_token'))) {
                $pairs['github_token'] = '';
            } elseif ($newToken !== '') {
                $pairs['github_token'] = $newToken;
            }
            $this->kv_suite_model->save_settings($pairs);
            set_alert('success', 'Konfigurasi repository GitHub berhasil disimpan.');
        }
        redirect(admin_url('kv_suite/updater'));
    }

    public function check_github_update()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!is_admin() && !has_permission('kv_updater', '', 'view')) {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            return;
        }
        $this->load->library('kv_suite/kv_updater');
        echo json_encode($this->kv_updater->check_for_updates());
    }

    public function apply_github_update()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!is_admin() && !has_permission('kv_updater', '', 'edit')) {
            echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
            return;
        }
        $this->load->library('kv_suite/kv_updater');
        $ref = trim((string) ($this->input->post('ref') ?? ''));
        $autoBk = !empty($this->input->post('auto_backup_db'));
        echo json_encode($this->kv_updater->apply_update($ref, $autoBk));
    }

    // =========================================================================
    // 9. PENGATURAN LOGO PENGIRIMAN / EKSPEDISI & LOGO BANK (ATUR CRM)
    // =========================================================================

    public function logos()
    {
        if (!is_admin() && !has_permission('kv_logos', '', 'view')) {
            access_denied('kv_logos');
        }
        $builtinCouriers = [
            'JNE', 'J&T Express', 'J&T Cargo', 'SiCepat', 'AnterAja', 'Pos Indonesia',
            'TIKI', 'Ninja Xpress', 'Wahana', 'Lion Parcel', 'SPX Express', 'ID Express',
            'SAP Express', 'Lalamove', 'GoSend', 'GrabExpress', 'Indah Cargo', 'Dakota Cargo',
            'Ambil di Toko', 'Kurir Internal',
        ];
        $data['title']            = 'Pengaturan Logo Pengiriman & Logo Bank';
        $data['active_tab']       = trim((string) ($this->input->get('tab') ?: 'couriers'));
        $data['couriers']         = kv_couriers_list();
        $data['builtin_couriers'] = $builtinCouriers;
        $data['banks']            = kv_get_bank_logos(false, true);
        $data['company_logo_url'] = $this->_get_company_logo_url();
        $this->load->view('kv_suite/logos', $data);
    }

    private function _handle_logo_upload($subFolder, $prefix)
    {
        if (empty($_FILES['logo_file']['name']) || ($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }
        $tmpLogo = (string) ($_FILES['logo_file']['tmp_name'] ?? '');
        if ($tmpLogo === '' || !is_uploaded_file($tmpLogo)) {
            return null;
        }
        if ((int) ($_FILES['logo_file']['size'] ?? 0) > 2 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION));
        $allowed = ['png', 'jpg', 'jpeg', 'webp', 'gif'];
        if (!in_array($ext, $allowed, true) || @getimagesize($tmpLogo) === false) {
            return null;
        }
        $dir = FCPATH . 'uploads/kv_suite/logos/' . $subFolder . '/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
            @file_put_contents($dir . 'index.html', '');
        }
        if (!is_file($dir . '.htaccess')) {
            @file_put_contents($dir . '.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|php[0-9]|phtml|phar|svg|html|htm)$\">\n    Require all denied\n</FilesMatch>\n");
        }
        $safePrefix = preg_replace('/[^a-z0-9_-]/i', '_', (string) $prefix);
        $fileName = $safePrefix . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (@move_uploaded_file($tmpLogo, $dir . $fileName)) {
            return $fileName;
        }
        return null;
    }

    public function save_courier_logo()
    {
        if (!is_admin() && !has_permission('kv_logos', '', 'edit')) {
            access_denied('kv_logos');
        }
        if ($this->input->method() === 'post') {
            $name = trim((string) $this->input->post('courier_name'));
            if ($name === '') {
                set_alert('warning', 'Nama ekspedisi wajib diisi.');
                redirect(admin_url('kv_suite/logos?tab=couriers'));
                return;
            }
            $key = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $name));
            $saved = kv_get_custom_courier_logos(true);
            $oldFile = $saved[$key]['file'] ?? '';
            $newFile = $this->_handle_logo_upload('couriers', $key);

            $saved[$key] = [
                'name' => $name,
                'file' => $newFile ?: $oldFile,
            ];
            if ($newFile && $oldFile !== '' && $oldFile !== $newFile) {
                @unlink(FCPATH . 'uploads/kv_suite/logos/couriers/' . basename($oldFile));
            }
            $this->kv_suite_model->save_settings(['custom_courier_logos' => json_encode($saved)]);
            set_alert('success', 'Logo ekspedisi "' . $name . '" berhasil disimpan.');
        }
        redirect(admin_url('kv_suite/logos?tab=couriers'));
    }

    public function delete_courier_logo()
    {
        if (!is_admin() && !has_permission('kv_logos', '', 'edit')) {
            access_denied('kv_logos');
        }
        if ($this->input->method() === 'post') {
            $name = trim((string) $this->input->post('courier_name'));
            $key = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $name));
            $saved = kv_get_custom_courier_logos(true);
            if (isset($saved[$key])) {
                if (!empty($saved[$key]['file'])) {
                    @unlink(FCPATH . 'uploads/kv_suite/logos/couriers/' . basename($saved[$key]['file']));
                }
                unset($saved[$key]);
                $this->kv_suite_model->save_settings(['custom_courier_logos' => json_encode($saved)]);
                set_alert('success', 'Logo ekspedisi "' . $name . '" berhasil direset/dihapus.');
            }
        }
        redirect(admin_url('kv_suite/logos?tab=couriers'));
    }

    public function save_bank_logo()
    {
        if (!is_admin() && !has_permission('kv_logos', '', 'edit')) {
            access_denied('kv_logos');
        }
        if ($this->input->method() === 'post') {
            $name = trim((string) $this->input->post('name'));
            if ($name === '') {
                set_alert('warning', 'Nama bank / e-wallet wajib diisi.');
                redirect(admin_url('kv_suite/logos?tab=banks'));
                return;
            }
            $rawSlug = trim((string) $this->input->post('slug'));
            $slug = strtolower(preg_replace('/[^a-z0-9_-]/i', '', $rawSlug !== '' ? $rawSlug : preg_replace('/\s+/', '_', $name)));
            if ($slug === '') {
                $slug = 'bank_' . time();
            }
            $color = trim((string) $this->input->post('brand_color'));
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
                $color = '#071A3F';
            }

            $existingRaw = $this->kv_suite_model->get_setting('custom_bank_logos', '{}');
            $saved = json_decode((string) $existingRaw, true);
            if (!is_array($saved)) {
                $saved = [];
            }

            $oldFile = $saved[$slug]['logo_file'] ?? '';
            $newFile = $this->_handle_logo_upload('banks', $slug);
            if ($newFile && $oldFile !== '' && $oldFile !== $newFile) {
                @unlink(FCPATH . 'uploads/kv_suite/logos/banks/' . basename($oldFile));
            }

            $saved[$slug] = [
                'slug'           => $slug,
                'name'           => $name,
                'brand_color'    => $color,
                'account_no'     => trim((string) $this->input->post('account_no')),
                'account_holder' => trim((string) $this->input->post('account_holder')),
                'logo_file'      => $newFile ?: $oldFile,
                'active'         => !empty($this->input->post('active')) ? 1 : 0,
            ];
            $this->kv_suite_model->save_settings(['custom_bank_logos' => json_encode($saved)]);
            kv_sync_bank_to_payment_modes($name, $slug, $saved[$slug]['active']);
            set_alert('success', 'Pengaturan bank "' . $name . '" berhasil disimpan.');
        }
        redirect(admin_url('kv_suite/logos?tab=banks'));
    }

    public function delete_bank_logo()
    {
        if (!is_admin() && !has_permission('kv_logos', '', 'edit')) {
            access_denied('kv_logos');
        }
        if ($this->input->method() === 'post') {
            $slug = strtolower(preg_replace('/[^a-z0-9_-]/i', '', (string) $this->input->post('slug')));
            $existingRaw = $this->kv_suite_model->get_setting('custom_bank_logos', '{}');
            $saved = json_decode((string) $existingRaw, true);
            if (!is_array($saved)) {
                $saved = [];
            }
            $defaults = kv_default_bank_catalog();
            if (isset($saved[$slug])) {
                if (!empty($saved[$slug]['logo_file'])) {
                    @unlink(FCPATH . 'uploads/kv_suite/logos/banks/' . basename($saved[$slug]['logo_file']));
                }
                if (isset($defaults[$slug])) {
                    $saved[$slug]['logo_file'] = '';
                } else {
                    unset($saved[$slug]);
                }
                $this->kv_suite_model->save_settings(['custom_bank_logos' => json_encode($saved)]);
                set_alert('success', 'Logo / data bank berhasil dihapus.');
            }
        }
        redirect(admin_url('kv_suite/logos?tab=banks'));
    }

    public function toggle_courier_logo()
    {
        if (!is_admin() && !has_permission('kv_logos', '', 'edit')) {
            access_denied('kv_logos');
        }
        if ($this->input->method() === 'post') {
            $name = trim((string) $this->input->post('courier_name'));
            $key  = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $name));
            if ($key !== '') {
                $disabled = kv_get_disabled_courier_logos(true);
                if (in_array($key, $disabled, true)) {
                    $disabled = array_values(array_diff($disabled, [$key]));
                    $msg = 'Logo ekspedisi "' . $name . '" diaktifkan.';
                } else {
                    $disabled[] = $key;
                    $msg = 'Logo ekspedisi "' . $name . '" dinonaktifkan.';
                }
                $this->kv_suite_model->save_settings(['disabled_courier_logos' => json_encode(array_values(array_unique($disabled)))]);
                set_alert('success', $msg);
            }
        }
        redirect(admin_url('kv_suite/logos?tab=couriers'));
    }

    public function toggle_bank_logo()
    {
        if (!is_admin() && !has_permission('kv_logos', '', 'edit')) {
            access_denied('kv_logos');
        }
        if ($this->input->method() === 'post') {
            $slug = strtolower(preg_replace('/[^a-z0-9_-]/i', '', (string) $this->input->post('slug')));
            if ($slug !== '') {
                $allBanks = kv_get_bank_logos(false, true);
                if (isset($allBanks[$slug])) {
                    $existingRaw = $this->kv_suite_model->get_setting('custom_bank_logos', '{}');
                    $saved = json_decode((string) $existingRaw, true);
                    if (!is_array($saved)) {
                        $saved = [];
                    }
                    $cur = $allBanks[$slug];
                    $newActive = !empty($cur['active']) ? 0 : 1;
                    $saved[$slug] = [
                        'slug'           => $slug,
                        'name'           => (string) ($cur['name'] ?? strtoupper($slug)),
                        'brand_color'    => (string) ($cur['brand_color'] ?? '#071A3F'),
                        'account_no'     => (string) ($cur['account_no'] ?? ''),
                        'account_holder' => (string) ($cur['account_holder'] ?? ''),
                        'logo_file'      => (string) ($cur['logo_file'] ?? ''),
                        'active'         => $newActive,
                    ];
                    $this->kv_suite_model->save_settings(['custom_bank_logos' => json_encode($saved)]);
                    kv_sync_bank_to_payment_modes($cur['name'], $slug, $newActive);
                    set_alert('success', 'Logo bank "' . $cur['name'] . '" berhasil ' . ($newActive ? 'diaktifkan.' : 'dinonaktifkan.'));
                }
            }
        }
        redirect(admin_url('kv_suite/logos?tab=banks'));
    }
}
