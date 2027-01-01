<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Work extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('kv_suite/kv_suite');
    }

    public function index()
    {
        $companyName = get_option('invoice_company_name') ?: get_option('companyname') ?: 'Karya Veteran';
        $darkLogo    = trim((string) get_option('company_logo_dark'));
        $mainLogo    = trim((string) get_option('company_logo'));
        $logoUrl     = '';
        if ($darkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $darkLogo)) {
            $logoUrl = base_url('uploads/company/' . $darkLogo);
        } elseif ($mainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $mainLogo)) {
            $logoUrl = base_url('uploads/company/' . $mainLogo);
        } else {
            $logoUrl = base_url('modules/kv_suite/assets/icons/icon-192.png');
        }

        $payload = $this->_collect_live_jobs('', '', true);

        $data = [
            'title'         => 'Live Produksi Workshop - ' . $companyName,
            'company_name'  => $companyName,
            'logo_url'      => $logoUrl,
            'stages'        => kv_production_stages(),
            'initial_data'  => $payload,
            'assets_ver'    => defined('KV_SUITE_ASSETS_VER') ? KV_SUITE_ASSETS_VER : '4.8.0',
        ];

        $this->load->view('work/live_production', $data);
    }

    public function feed()
    {
        header('Content-Type: application/json; charset=utf-8');
        $q = trim((string) ($this->input->get('q') ?? ''));
        $stage = trim((string) ($this->input->get('stage') ?? ''));
        $includeCompleted = ($this->input->get('include_completed') === '1');
        echo json_encode($this->_collect_live_jobs($q, $stage, $includeCompleted));
    }

    private function _collect_live_jobs($q = '', $stageFilter = '', $includeCompleted = false)
    {
        $p = db_prefix();
        $stages = kv_production_stages();
        $shipStatuses = kv_shipment_statuses();
        $stagePercent = [
            'design_queue'    => 15,
            'client_approval' => 35,
            'uv_cutting'      => 55,
            'finishing_box'   => 75,
            'ready_ship'      => 90,
            'completed'       => 100,
        ];

        $counts = [];
        foreach ($stages as $k => $m) {
            $counts[$k] = 0;
        }
        $activeTotal = 0;

        if (!$this->db->table_exists($p . 'kv_production_orders')) {
            return [
                'success'      => true,
                'updated_at'   => date('d/m/Y H:i:s'),
                'active_total' => 0,
                'counts'       => $counts,
                'jobs'         => [],
            ];
        }

        // Auto-sync any SPK linked to a PAID invoice (status = 2) to 'completed'
        if ($this->db->table_exists($p . 'invoices')) {
            $this->db->query(
                "UPDATE `{$p}kv_production_orders` p
                 INNER JOIN `{$p}invoices` i ON i.id = p.invoice_id
                 SET p.stage = 'completed', p.updated_at = ?
                 WHERE i.status = 2 AND p.stage != 'completed'",
                [date('Y-m-d H:i:s')]
            );
        }

        // Compute real per-stage totals
        $countRows = $this->db
            ->select('stage, COUNT(*) AS cnt', false)
            ->from($p . 'kv_production_orders')
            ->group_by('stage')
            ->get()
            ->result_array();
        foreach ($countRows as $cr) {
            $st = (string) ($cr['stage'] ?? '');
            if (isset($counts[$st])) {
                $counts[$st] = (int) $cr['cnt'];
            }
            if ($st !== 'completed') {
                $activeTotal += (int) $cr['cnt'];
            }
        }

        $this->db
            ->select('p.id, p.spk_number, p.invoice_id, p.title, p.qty_total, p.stage, p.priority, p.deadline_date, p.design_file, p.updated_at, c.company AS client_name, i.prefix AS inv_prefix, i.number AS inv_num', false)
            ->from($p . 'kv_production_orders p')
            ->join($p . 'clients c', 'c.userid = p.client_id', 'left')
            ->join($p . 'invoices i', 'i.id = p.invoice_id', 'left');

        if ($stageFilter !== '' && isset($stages[$stageFilter])) {
            $this->db->where('p.stage', $stageFilter);
        } elseif (!$includeCompleted) {
            $this->db->where('p.stage !=', 'completed');
        }

        if ($q !== '') {
            $esc = $this->db->escape_like_str($q);
            $this->db->where("(p.spk_number LIKE '%{$esc}%' OR p.title LIKE '%{$esc}%' OR COALESCE(c.company,'') LIKE '%{$esc}%' OR CONCAT(COALESCE(i.prefix,''), COALESCE(i.number,'')) LIKE '%{$esc}%')", null, false);
        }

        $rows = $this->db
            ->order_by('FIELD(p.stage, "uv_cutting","finishing_box","client_approval","design_queue","ready_ship","completed")', '', false)
            ->order_by('FIELD(p.priority, "express","urgent","normal")', '', false)
            ->order_by('p.deadline_date', 'ASC')
            ->order_by('p.id', 'DESC')
            ->limit(120)
            ->get()
            ->result_array();

        // Map shipments by invoice_id or production_id
        $shipByInv = [];
        $shipByProd = [];
        if (!empty($rows) && $this->db->table_exists($p . 'kv_shipments')) {
            $invIds = array_values(array_filter(array_map(function ($r) { return (int) ($r['invoice_id'] ?? 0); }, $rows)));
            $prodIds = array_values(array_filter(array_map(function ($r) { return (int) ($r['id'] ?? 0); }, $rows)));
            $this->db->select('invoice_id, production_id, courier, tracking_number, status');
            $this->db->from($p . 'kv_shipments');
            $this->db->group_start();
            if (!empty($invIds)) {
                $this->db->where_in('invoice_id', $invIds);
            }
            if (!empty($prodIds)) {
                if (!empty($invIds)) {
                    $this->db->or_where_in('production_id', $prodIds);
                } else {
                    $this->db->where_in('production_id', $prodIds);
                }
            }
            $this->db->group_end();
            $shipRows = $this->db->order_by('id', 'DESC')->get()->result_array();
            foreach ($shipRows as $sh) {
                if (!empty($sh['invoice_id']) && !isset($shipByInv[(int) $sh['invoice_id']])) {
                    $shipByInv[(int) $sh['invoice_id']] = $sh;
                }
                if (!empty($sh['production_id']) && !isset($shipByProd[(int) $sh['production_id']])) {
                    $shipByProd[(int) $sh['production_id']] = $sh;
                }
            }
        }

        $jobs = [];
        $todayTs = strtotime(date('Y-m-d'));
        $nearTs  = strtotime('+2 days');

        foreach ($rows as $r) {
            $stKey = isset($stages[$r['stage']]) ? $r['stage'] : 'design_queue';
            $meta  = $stages[$stKey];
            $dl    = !empty($r['deadline_date']) ? $r['deadline_date'] : '';
            $dlTs  = $dl !== '' ? strtotime($dl) : 0;
            $isLate = ($dlTs > 0 && $stKey !== 'completed' && $dlTs < $todayTs);
            $isNear = ($dlTs > 0 && $stKey !== 'completed' && !$isLate && $dlTs <= $nearTs);

            $invId = (int) ($r['invoice_id'] ?? 0);
            $invNo = $invId > 0 && function_exists('format_invoice_number') ? format_invoice_number($invId) : '';
            $sh = ($invId > 0 && isset($shipByInv[$invId])) ? $shipByInv[$invId] : ($shipByProd[(int) $r['id']] ?? null);

            $shStatusLabel = '';
            if ($sh) {
                $shKey = (string) ($sh['status'] ?? 'packing');
                $shStatusLabel = isset($shipStatuses[$shKey]['label']) ? $shipStatuses[$shKey]['label'] : $shKey;
            }

            $dFile = trim((string) ($r['design_file'] ?? ''));
            $dExt  = $dFile !== '' ? strtolower(pathinfo($dFile, PATHINFO_EXTENSION)) : '';
            $isImg = ($dFile !== '' && in_array($dExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) && is_file(FCPATH . 'uploads/kv_suite/designs/' . $dFile));
            $dUrl  = $isImg ? base_url('uploads/kv_suite/designs/' . $dFile) : '';

            $jobs[] = [
                'id'               => (int) $r['id'],
                'spk_number'       => (string) $r['spk_number'],
                'invoice_number'   => $invNo,
                'client_name'      => (string) ($r['client_name'] ?: 'Pelanggan'),
                'title'            => (string) $r['title'],
                'qty'              => rtrim(rtrim(number_format((float) ($r['qty_total'] ?? 1), 2, '.', ''), '0'), '.'),
                'stage'            => $stKey,
                'stage_label'      => (string) $meta['label'],
                'stage_color'      => (string) $meta['color'],
                'stage_icon'       => (string) $meta['icon'],
                'percent'          => (int) ($stagePercent[$stKey] ?? 15),
                'priority'         => (string) ($r['priority'] ?: 'normal'),
                'deadline_fmt'     => $dlTs > 0 ? date('d/m/Y', $dlTs) : '-',
                'is_late'          => $isLate,
                'is_near'          => $isNear,
                'design_url'       => $dUrl,
                'is_design_image'  => $isImg,
                'updated_fmt'      => !empty($r['updated_at']) ? date('d/m H:i', strtotime($r['updated_at'])) : '-',
                'shipment_courier' => $sh ? (string) ($sh['courier'] ?? '') : '',
                'shipment_status'  => $shStatusLabel,
                'tracking_number'  => $sh ? trim((string) ($sh['tracking_number'] ?? '')) : '',
            ];
        }

        return [
            'success'      => true,
            'updated_at'   => date('d/m/Y H:i:s'),
            'active_total' => $activeTotal,
            'counts'       => $counts,
            'jobs'         => $jobs,
        ];
    }
}
