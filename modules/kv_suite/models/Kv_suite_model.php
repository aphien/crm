<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Kv_suite_model extends App_Model
{
    private $p;

    public function __construct()
    {
        parent::__construct();
        $this->p = db_prefix();
    }

    // =========================================================================
    // SETTINGS & WHATSAPP TEMPLATES / LOGS
    // =========================================================================

    public function get_settings()
    {
        $rows = $this->db->get($this->p . 'kv_settings')->result_array();
        $out  = [];
        foreach ($rows as $r) {
            $out[$r['name']] = (string) ($r['value'] ?? '');
        }
        return $out;
    }

    public function get_setting($name, $default = '')
    {
        $row = $this->db->get_where($this->p . 'kv_settings', ['name' => $name])->row();
        return $row ? (string) ($row->value ?? $default) : $default;
    }

    public function save_settings(array $pairs)
    {
        foreach ($pairs as $k => $v) {
            $exists = $this->db->get_where($this->p . 'kv_settings', ['name' => $k])->row();
            if ($exists) {
                $this->db->where('name', $k)->update($this->p . 'kv_settings', ['value' => (string) $v]);
            } else {
                $this->db->insert($this->p . 'kv_settings', ['name' => $k, 'value' => (string) $v]);
            }
        }
        return true;
    }

    public function get_wa_templates()
    {
        return $this->db->order_by('id', 'ASC')->get($this->p . 'kv_wa_templates')->result_array();
    }

    public function get_wa_template($slug)
    {
        return $this->db->get_where($this->p . 'kv_wa_templates', ['slug' => $slug])->row_array();
    }

    public function save_wa_template($id, $title, $body)
    {
        $this->db->where('id', (int) $id)->update($this->p . 'kv_wa_templates', [
            'title'      => trim((string) $title),
            'body'       => (string) $body,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->db->affected_rows() >= 0;
    }

    public function log_wa($data)
    {
        $this->db->insert($this->p . 'kv_wa_logs', [
            'client_id'    => !empty($data['client_id']) ? (int) $data['client_id'] : null,
            'invoice_id'   => !empty($data['invoice_id']) ? (int) $data['invoice_id'] : null,
            'phone'        => (string) ($data['phone'] ?? ''),
            'category'     => (string) ($data['category'] ?? 'general'),
            'message'      => (string) ($data['message'] ?? ''),
            'mode'         => (string) ($data['mode'] ?? 'wa_me'),
            'status'       => (string) ($data['status'] ?? 'opened'),
            'api_response' => isset($data['api_response']) ? (string) $data['api_response'] : null,
            'staff_id'     => get_staff_user_id() ?: null,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        return $this->db->insert_id();
    }

    public function get_wa_logs($limit = 50)
    {
        return $this->db
            ->select('l.*, c.company AS client_name, CONCAT(s.firstname, " ", s.lastname) AS staff_name', false)
            ->from($this->p . 'kv_wa_logs l')
            ->join($this->p . 'clients c', 'c.userid = l.client_id', 'left')
            ->join($this->p . 'staff s', 's.staffid = l.staff_id', 'left')
            ->order_by('l.id', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->result_array();
    }

    public function delete_wa_log($id)
    {
        $this->db->where('id', (int) $id)->delete($this->p . 'kv_wa_logs');
        return $this->db->affected_rows() > 0;
    }

    public function clear_wa_logs()
    {
        $this->db->empty_table($this->p . 'kv_wa_logs');
        return true;
    }

    /**
     * Build invoice context variables for WA templates & Invoice Panel.
     */
    public function get_invoice_panel_data($invoice)
    {
        $invId = (int) $invoice->id;
        $paidRow = $this->db
            ->select('COALESCE(SUM(amount),0) AS paid_total', false)
            ->where('invoiceid', $invId)
            ->get($this->p . 'invoicepaymentrecords')
            ->row();
        $paid = $paidRow ? (float) $paidRow->paid_total : 0.0;
        $total = (float) ($invoice->total ?? 0);
        $remaining = max(0.0, $total - $paid);

        $client = $this->db->get_where($this->p . 'clients', ['userid' => (int) $invoice->clientid])->row();
        $phone  = $client ? (string) ($client->phonenumber ?? '') : '';
        $company = $client ? (string) ($client->company ?? '') : '';

        $invNumber = function_exists('format_invoice_number') ? format_invoice_number($invId) : ('INV-' . $invId);
        $invLink   = site_url('invoice/' . $invId . '/' . ($invoice->hash ?? ''));

        $production = $this->db->get_where($this->p . 'kv_production_orders', ['invoice_id' => $invId])->row_array();
        $shipment   = $this->db->get_where($this->p . 'kv_shipments', ['invoice_id' => $invId])->row_array();
        $settings   = $this->get_settings();
        $templates  = $this->get_wa_templates();

        $stages = kv_production_stages();
        $stageLabel = $production && isset($stages[$production['stage']]) ? $stages[$production['stage']]['label'] : 'Belum dibuat SPK';

        $vars = [
            'nama_klien'      => $company ?: 'Pelanggan',
            'no_invoice'      => $invNumber,
            'total'           => kv_rupiah($total),
            'dibayar'         => kv_rupiah($paid),
            'sisa_tagihan'    => kv_rupiah($remaining),
            'link_invoice'    => $invLink,
            'pengirim'        => $settings['wa_sender_name'] ?? 'Karya Veteran',
            'rekening'        => $settings['wa_bank_info'] ?? 'Bank BCA / BRI',
            'no_spk'          => $production['spk_number'] ?? '-',
            'status_produksi' => $stageLabel,
            'deadline'        => !empty($production['deadline_date']) ? date('d/m/Y', strtotime($production['deadline_date'])) : '-',
            'kurir'           => $shipment['courier'] ?? '-',
            'no_resi'         => !empty($shipment['tracking_number']) ? $shipment['tracking_number'] : '-',
            'penerima'        => $shipment['recipient_name'] ?? ($company ?: '-'),
            'produk'          => 'Plakat / Pesanan Custom',
        ];

        $renderedTemplates = [];
        foreach ($templates as $t) {
            $renderedTemplates[$t['slug']] = kv_render_template($t['body'], $vars);
        }

        return [
            'invoice'            => $invoice,
            'inv_number'         => $invNumber,
            'client'             => $client,
            'phone'              => $phone,
            'paid_total'         => $paid,
            'remaining_total'    => $remaining,
            'production'         => $production,
            'shipment'           => $shipment,
            'settings'           => $settings,
            'rendered_templates' => $renderedTemplates,
            'stages'             => $stages,
            'couriers'           => kv_couriers_list(),
            'shipment_statuses'  => kv_shipment_statuses(),
        ];
    }

    // =========================================================================
    // PRODUCTION ORDERS & SPK
    // =========================================================================

    public function generate_spk_number()
    {
        $ym = date('Ym');
        $row = $this->db
            ->select('COUNT(*) AS cnt', false)
            ->like('spk_number', 'SPK-' . $ym . '-', 'after')
            ->get($this->p . 'kv_production_orders')
            ->row();
        $seq = ($row ? (int) $row->cnt : 0) + 1;
        do {
            $code = sprintf('SPK-%s-%04d', $ym, $seq);
            $exists = $this->db->get_where($this->p . 'kv_production_orders', ['spk_number' => $code])->row();
            $seq++;
        } while ($exists);
        return $code;
    }

    public function get_production_orders($filters = [])
    {
        $this->db
            ->select('p.*, c.company AS client_name, c.phonenumber AS client_phone, i.number AS inv_num, i.prefix AS inv_prefix, i.hash AS inv_hash, i.total AS inv_total, i.status AS inv_status, CONCAT(s.firstname, " ", s.lastname) AS staff_name', false)
            ->from($this->p . 'kv_production_orders p')
            ->join($this->p . 'clients c', 'c.userid = p.client_id', 'left')
            ->join($this->p . 'invoices i', 'i.id = p.invoice_id', 'left')
            ->join($this->p . 'staff s', 's.staffid = p.assigned_staff_id', 'left');

        if (!empty($filters['stage'])) {
            $this->db->where('p.stage', $filters['stage']);
        }
        if (!empty($filters['q'])) {
            $this->db->group_start()
                ->like('p.spk_number', $filters['q'])
                ->or_like('p.title', $filters['q'])
                ->or_like('c.company', $filters['q'])
                ->group_end();
        }

        return $this->db->order_by('FIELD(p.priority, "express","urgent","normal")', '', false)
            ->order_by('p.deadline_date', 'ASC')
            ->order_by('p.id', 'DESC')
            ->get()
            ->result_array();
    }

    public function get_production_order($id)
    {
        $order = $this->db
            ->select('p.*, c.company AS client_name, c.phonenumber AS client_phone, c.address AS client_address, i.hash AS inv_hash, i.date AS inv_date, CONCAT(s.firstname, " ", s.lastname) AS staff_name', false)
            ->from($this->p . 'kv_production_orders p')
            ->join($this->p . 'clients c', 'c.userid = p.client_id', 'left')
            ->join($this->p . 'invoices i', 'i.id = p.invoice_id', 'left')
            ->join($this->p . 'staff s', 's.staffid = p.assigned_staff_id', 'left')
            ->where('p.id', (int) $id)
            ->get()
            ->row_array();

        if ($order && !empty($order['invoice_id'])) {
            $order['items'] = $this->db
                ->where('rel_type', 'invoice')
                ->where('rel_id', (int) $order['invoice_id'])
                ->order_by('item_order', 'ASC')
                ->get($this->p . 'itemable')
                ->result_array();
            $order['inv_number'] = function_exists('format_invoice_number') ? format_invoice_number($order['invoice_id']) : ('INV-' . $order['invoice_id']);
        } else {
            $order['items'] = [];
            $order['inv_number'] = '-';
        }
        return $order;
    }

    public function create_production_from_invoice($invoiceId, $extra = [])
    {
        $invId = (int) $invoiceId;
        $existing = $this->db->get_where($this->p . 'kv_production_orders', ['invoice_id' => $invId])->row_array();
        if ($existing) {
            return (int) $existing['id'];
        }

        $inv = $this->db->get_where($this->p . 'invoices', ['id' => $invId])->row();
        if (!$inv) {
            return false;
        }

        $items = $this->db->where('rel_type', 'invoice')->where('rel_id', $invId)->get($this->p . 'itemable')->result_array();
        $qtyTotal = 0;
        $specLines = [];
        $firstTitle = '';
        foreach ($items as $it) {
            $q = (float) ($it['qty'] ?? 1);
            $qtyTotal += $q;
            $desc = trim((string) ($it['description'] ?? ''));
            $long = trim((string) ($it['long_description'] ?? ''));
            if ($firstTitle === '' && $desc !== '') {
                $firstTitle = $desc;
            }
            $specLines[] = trim($desc . ($long !== '' ? ' (' . $long . ')' : '') . ' x ' . rtrim(rtrim(number_format($q, 2, '.', ''), '0'), '.') . ' ' . ($it['unit'] ?? 'Pcs'));
        }

        $invNo = function_exists('format_invoice_number') ? format_invoice_number($invId) : ('INV-' . $invId);
        $title = !empty($extra['title']) ? trim((string) $extra['title']) : ($firstTitle !== '' ? $firstTitle . ' [' . $invNo . ']' : 'Pesanan ' . $invNo);
        $specs = !empty($extra['specs']) ? trim((string) $extra['specs']) : implode("\n", $specLines);

        $now = date('Y-m-d H:i:s');
        $this->db->insert($this->p . 'kv_production_orders', [
            'spk_number'        => $this->generate_spk_number(),
            'invoice_id'        => $invId,
            'client_id'         => (int) $inv->clientid,
            'title'             => $title,
            'specs'             => $specs,
            'qty_total'         => $qtyTotal > 0 ? $qtyTotal : 1,
            'stage'             => !empty($extra['stage']) ? $extra['stage'] : 'design_queue',
            'priority'          => !empty($extra['priority']) ? $extra['priority'] : 'normal',
            'deadline_date'     => !empty($extra['deadline_date']) ? $extra['deadline_date'] : date('Y-m-d', strtotime('+5 days')),
            'assigned_staff_id' => !empty($extra['assigned_staff_id']) ? (int) $extra['assigned_staff_id'] : (get_staff_user_id() ?: null),
            'design_file'       => !empty($extra['design_file']) ? $extra['design_file'] : null,
            'revision_notes'    => !empty($extra['revision_notes']) ? $extra['revision_notes'] : null,
            'created_at'        => $now,
            'updated_at'        => $now,
        ]);
        return $this->db->insert_id();
    }

    public function save_production_order($data, $id = null)
    {
        $now = date('Y-m-d H:i:s');
        $payload = [
            'invoice_id'        => !empty($data['invoice_id']) ? (int) $data['invoice_id'] : null,
            'client_id'         => !empty($data['client_id']) ? (int) $data['client_id'] : null,
            'title'             => trim((string) ($data['title'] ?? 'Pesanan Produksi')),
            'specs'             => (string) ($data['specs'] ?? ''),
            'qty_total'         => max(1, (float) ($data['qty_total'] ?? 1)),
            'stage'             => (string) ($data['stage'] ?? 'design_queue'),
            'priority'          => (string) ($data['priority'] ?? 'normal'),
            'deadline_date'     => !empty($data['deadline_date']) ? $data['deadline_date'] : null,
            'assigned_staff_id' => !empty($data['assigned_staff_id']) ? (int) $data['assigned_staff_id'] : null,
            'revision_notes'    => (string) ($data['revision_notes'] ?? ''),
            'updated_at'        => $now,
        ];
        if (!empty($data['design_file'])) {
            $payload['design_file'] = $data['design_file'];
        }

        if ($id) {
            $this->db->where('id', (int) $id)->update($this->p . 'kv_production_orders', $payload);
            return (int) $id;
        }
        $payload['spk_number'] = $this->generate_spk_number();
        $payload['created_at'] = $now;
        $this->db->insert($this->p . 'kv_production_orders', $payload);
        return $this->db->insert_id();
    }

    public function update_production_stage($id, $stage)
    {
        $stages = kv_production_stages();
        if (!isset($stages[$stage])) {
            return false;
        }
        $this->db->where('id', (int) $id)->update($this->p . 'kv_production_orders', [
            'stage'      => $stage,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return true;
    }

    /**
     * Automatically mark linked SPK production order(s) as completed ('Selesai')
     * when the associated invoice reaches PAID status (status = 2).
     */
    public function complete_production_for_paid_invoice($invoiceId)
    {
        $invId = (int) $invoiceId;
        if ($invId <= 0) {
            return 0;
        }
        $tblOrders = $this->p . 'kv_production_orders';
        if (!$this->db->table_exists($tblOrders)) {
            return 0;
        }

        $inv = $this->db->select('id, status')
            ->where('id', $invId)
            ->get($this->p . 'invoices')
            ->row();

        $paidStatus = class_exists('Invoices_model', false) ? Invoices_model::STATUS_PAID : 2;
        if (!$inv || (int) $inv->status !== $paidStatus) {
            return 0;
        }

        $this->db->where('invoice_id', $invId)
            ->where('stage !=', 'completed')
            ->update($tblOrders, [
                'stage'      => 'completed',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $affected = (int) $this->db->affected_rows();
        if ($affected > 0 && function_exists('log_activity')) {
            $invNo = function_exists('format_invoice_number') ? format_invoice_number($invId) : ('INV-' . $invId);
            log_activity('Status SPK diperbarui otomatis menjadi Selesai karena Faktur ' . $invNo . ' Lunas [Jumlah SPK: ' . $affected . ']');
        }

        return $affected;
    }

    /**
     * Bulk-sync any SPK production order whose linked invoice is already PAID (status = 2)
     * so Production Board, Live Work, and Calendar are always 100% consistent.
     */
    public function sync_paid_invoices_to_completed_spk()
    {
        $tblOrders = $this->p . 'kv_production_orders';
        $tblInv    = $this->p . 'invoices';
        if (!$this->db->table_exists($tblOrders) || !$this->db->table_exists($tblInv)) {
            return 0;
        }
        $paidStatus = class_exists('Invoices_model', false) ? (int) Invoices_model::STATUS_PAID : 2;
        $now = date('Y-m-d H:i:s');
        $this->db->query(
            "UPDATE `{$tblOrders}` p
             INNER JOIN `{$tblInv}` i ON i.id = p.invoice_id
             SET p.stage = 'completed', p.updated_at = ?
             WHERE i.status = ? AND p.stage != 'completed'",
            [$now, $paidStatus]
        );
        return (int) $this->db->affected_rows();
    }

    public function delete_production_order($id)
    {
        $this->db->where('id', (int) $id)->delete($this->p . 'kv_production_orders');
        return $this->db->affected_rows() > 0;
    }

    // =========================================================================
    // SHIPMENTS & TRACKING
    // =========================================================================

    public function get_shipments($filters = [])
    {
        $this->db
            ->select('sh.*, c.company AS client_name, i.number AS inv_num, i.prefix AS inv_prefix, i.total AS inv_total', false)
            ->from($this->p . 'kv_shipments sh')
            ->join($this->p . 'clients c', 'c.userid = sh.client_id', 'left')
            ->join($this->p . 'invoices i', 'i.id = sh.invoice_id', 'left');

        if (!empty($filters['status'])) {
            $this->db->where('sh.status', $filters['status']);
        }
        if (!empty($filters['q'])) {
            $this->db->group_start()
                ->like('sh.recipient_name', $filters['q'])
                ->or_like('sh.tracking_number', $filters['q'])
                ->or_like('sh.courier', $filters['q'])
                ->or_like('c.company', $filters['q'])
                ->group_end();
        }
        return $this->db->order_by('sh.id', 'DESC')->limit(200)->get()->result_array();
    }

    public function get_shipment($id)
    {
        $sh = $this->db
            ->select('sh.*, c.company AS client_name, c.phonenumber AS client_phone', false)
            ->from($this->p . 'kv_shipments sh')
            ->join($this->p . 'clients c', 'c.userid = sh.client_id', 'left')
            ->where('sh.id', (int) $id)
            ->get()
            ->row_array();

        if ($sh && !empty($sh['invoice_id'])) {
            $sh['items'] = $this->db
                ->where('rel_type', 'invoice')
                ->where('rel_id', (int) $sh['invoice_id'])
                ->order_by('item_order', 'ASC')
                ->get($this->p . 'itemable')
                ->result_array();
            $sh['inv_number'] = function_exists('format_invoice_number') ? format_invoice_number($sh['invoice_id']) : ('INV-' . $sh['invoice_id']);
        } else {
            $sh['items'] = [];
            $sh['inv_number'] = '-';
        }
        return $sh;
    }

    public function save_shipment($data, $id = null)
    {
        $now = date('Y-m-d H:i:s');
        $invId = !empty($data['invoice_id']) ? (int) $data['invoice_id'] : null;
        $clientId = !empty($data['client_id']) ? (int) $data['client_id'] : null;

        if ($invId && !$clientId) {
            $inv = $this->db->get_where($this->p . 'invoices', ['id' => $invId])->row();
            if ($inv) {
                $clientId = (int) $inv->clientid;
            }
        }
        if (!$id && $invId) {
            $existing = $this->db->get_where($this->p . 'kv_shipments', ['invoice_id' => $invId])->row();
            if ($existing) {
                $id = (int) $existing->id;
            }
        }

        $status = (string) ($data['status'] ?? 'packing');
        $payload = [
            'invoice_id'        => $invId,
            'client_id'         => $clientId,
            'production_id'     => !empty($data['production_id']) ? (int) $data['production_id'] : null,
            'recipient_name'    => trim((string) ($data['recipient_name'] ?? '')),
            'recipient_phone'   => trim((string) ($data['recipient_phone'] ?? '')),
            'recipient_address' => trim((string) ($data['recipient_address'] ?? '')),
            'courier'           => trim((string) ($data['courier'] ?? 'JNE')),
            'tracking_number'   => trim((string) ($data['tracking_number'] ?? '')),
            'shipping_cost'     => (float) ($data['shipping_cost'] ?? 0),
            'status'            => $status,
            'notes'             => trim((string) ($data['notes'] ?? '')),
            'updated_at'        => $now,
        ];
        if ($status === 'shipped' || $status === 'delivered') {
            $payload['shipped_at'] = !empty($data['shipped_at']) ? $data['shipped_at'] : $now;
        }

        if ($id) {
            $this->db->where('id', (int) $id)->update($this->p . 'kv_shipments', $payload);
            return (int) $id;
        }
        $payload['created_at'] = $now;
        $this->db->insert($this->p . 'kv_shipments', $payload);
        return $this->db->insert_id();
    }

    public function delete_shipment($id)
    {
        $this->db->where('id', (int) $id)->delete($this->p . 'kv_shipments');
        return $this->db->affected_rows() > 0;
    }

    // =========================================================================
    // CATALOG & TIERED WHOLESALE PRICING
    // =========================================================================

    public function get_catalog_with_tiers()
    {
        $items = $this->db->order_by('id', 'ASC')->get($this->p . 'items')->result_array();
        $tiers = $this->db->order_by('item_id', 'ASC')->order_by('min_qty', 'ASC')->get($this->p . 'kv_price_tiers')->result_array();
        $tierMap = [];
        foreach ($tiers as $t) {
            $tierMap[(int) $t['item_id']][] = $t;
        }
        foreach ($items as &$it) {
            $it['tiers'] = $tierMap[(int) $it['id']] ?? [];
        }
        unset($it);
        return $items;
    }

    public function calculate_tiered_price($itemId, $qty)
    {
        $item = $this->db->get_where($this->p . 'items', ['id' => (int) $itemId])->row_array();
        if (!$item) {
            return null;
        }
        $qty = max(1, (int) $qty);
        $tiers = $this->db
            ->where('item_id', (int) $itemId)
            ->order_by('min_qty', 'DESC')
            ->get($this->p . 'kv_price_tiers')
            ->result_array();

        $unitPrice = (float) $item['rate'];
        $matchedLabel = 'Harga Dasar';

        foreach ($tiers as $t) {
            $min = (int) $t['min_qty'];
            $max = $t['max_qty'] !== null && $t['max_qty'] !== '' ? (int) $t['max_qty'] : null;
            if ($qty >= $min && ($max === null || $qty <= $max)) {
                $unitPrice = (float) $t['unit_price'];
                $matchedLabel = $t['label'] ?: ($min . ($max ? '-' . $max : '+') . ' ' . ($item['unit'] ?: 'pcs'));
                break;
            }
        }

        return [
            'item_id'     => (int) $item['id'],
            'description' => $item['description'],
            'long_description' => $item['long_description'],
            'unit'        => $item['unit'] ?: 'Pcs',
            'qty'         => $qty,
            'base_price'  => (float) $item['rate'],
            'unit_price'  => $unitPrice,
            'subtotal'    => $unitPrice * $qty,
            'savings'     => max(0, ((float) $item['rate'] - $unitPrice) * $qty),
            'tier_label'  => $matchedLabel,
        ];
    }

    public function save_catalog_product($data, $id = null)
    {
        $payload = [
            'description'      => trim((string) ($data['description'] ?? '')),
            'long_description' => trim((string) ($data['long_description'] ?? '')),
            'rate'             => (float) ($data['rate'] ?? 0),
            'unit'             => trim((string) ($data['unit'] ?? 'Pcs')),
        ];
        if (!empty($data['image']) && $this->db->field_exists('image', $this->p . 'items')) {
            $payload['image'] = trim((string) $data['image']);
        }
        if ($id) {
            $this->db->where('id', (int) $id)->update($this->p . 'items', $payload);
            return (int) $id;
        }
        $payload['group_id'] = 0;
        $this->db->insert($this->p . 'items', $payload);
        return $this->db->insert_id();
    }

    public function delete_catalog_product($id)
    {
        $itemId = (int) $id;
        if ($itemId <= 0) {
            return false;
        }
        $this->db->where('item_id', $itemId)->delete($this->p . 'kv_price_tiers');
        $this->db->where('id', $itemId)->delete($this->p . 'items');
        return $this->db->affected_rows() > 0;
    }

    public function duplicate_catalog_product($id)
    {
        $itemId = (int) $id;
        $src = $this->db->get_where($this->p . 'items', ['id' => $itemId])->row_array();
        if (!$src) {
            return false;
        }
        $this->db->insert($this->p . 'items', [
            'description'      => trim((string) $src['description']) . ' (Salinan)',
            'long_description' => (string) ($src['long_description'] ?? ''),
            'rate'             => (float) ($src['rate'] ?? 0),
            'unit'             => (string) ($src['unit'] ?: 'Pcs'),
            'group_id'         => (int) ($src['group_id'] ?? 0),
        ]);
        $newId = (int) $this->db->insert_id();
        $tiers = $this->db->where('item_id', $itemId)->order_by('min_qty', 'ASC')->get($this->p . 'kv_price_tiers')->result_array();
        foreach ($tiers as $t) {
            $this->db->insert($this->p . 'kv_price_tiers', [
                'item_id'    => $newId,
                'min_qty'    => (int) $t['min_qty'],
                'max_qty'    => $t['max_qty'] !== null ? (int) $t['max_qty'] : null,
                'unit_price' => (float) $t['unit_price'],
                'label'      => (string) ($t['label'] ?? ''),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
        return $newId;
    }

    public function add_price_tier($itemId, $minQty, $maxQty, $unitPrice, $label = '', $tierId = null)
    {
        $payload = [
            'item_id'    => (int) $itemId,
            'min_qty'    => max(1, (int) $minQty),
            'max_qty'    => ($maxQty !== '' && $maxQty !== null && (int) $maxQty > 0) ? (int) $maxQty : null,
            'unit_price' => (float) $unitPrice,
            'label'      => trim((string) $label),
        ];
        if ($tierId && (int) $tierId > 0) {
            $this->db->where('id', (int) $tierId)->update($this->p . 'kv_price_tiers', $payload);
            return (int) $tierId;
        }
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($this->p . 'kv_price_tiers', $payload);
        return $this->db->insert_id();
    }

    public function delete_price_tier($tierId)
    {
        $this->db->where('id', (int) $tierId)->delete($this->p . 'kv_price_tiers');
        return $this->db->affected_rows() > 0;
    }

    // =========================================================================
    // QUOTATIONS & FOLLOW-UP PIPELINE
    // =========================================================================

    public function get_followups($stage = '')
    {
        $this->db
            ->select('f.*, c.company AS client_name, e.number AS est_number, e.prefix AS est_prefix, e.invoiceid AS converted_invoice_id, e.hash AS est_hash', false)
            ->from($this->p . 'kv_followups f')
            ->join($this->p . 'clients c', 'c.userid = f.client_id', 'left')
            ->join($this->p . 'estimates e', 'e.id = f.estimate_id', 'left');
        if ($stage !== '') {
            $this->db->where('f.stage', $stage);
        }
        return $this->db->order_by('FIELD(f.stage, "followup","quoted","new","won","lost")', '', false)
            ->order_by('f.next_followup_date', 'ASC')
            ->order_by('f.id', 'DESC')
            ->get()
            ->result_array();
    }

    public function save_followup($data, $id = null)
    {
        $now = date('Y-m-d H:i:s');
        $payload = [
            'client_id'          => !empty($data['client_id']) ? (int) $data['client_id'] : null,
            'estimate_id'        => !empty($data['estimate_id']) ? (int) $data['estimate_id'] : null,
            'prospect_name'      => trim((string) ($data['prospect_name'] ?? '')),
            'phone'              => trim((string) ($data['phone'] ?? '')),
            'product_interest'   => trim((string) ($data['product_interest'] ?? '')),
            'estimated_value'    => (float) ($data['estimated_value'] ?? 0),
            'next_followup_date' => !empty($data['next_followup_date']) ? $data['next_followup_date'] : date('Y-m-d', strtotime('+2 days')),
            'stage'              => (string) ($data['stage'] ?? 'new'),
            'notes'              => trim((string) ($data['notes'] ?? '')),
            'staff_id'           => get_staff_user_id() ?: null,
            'updated_at'         => $now,
        ];
        if ($id) {
            $this->db->where('id', (int) $id)->update($this->p . 'kv_followups', $payload);
            return (int) $id;
        }
        $payload['created_at'] = $now;
        $this->db->insert($this->p . 'kv_followups', $payload);
        return $this->db->insert_id();
    }

    public function update_followup_stage($id, $stage, $nextDate = null)
    {
        $upd = ['stage' => $stage, 'updated_at' => date('Y-m-d H:i:s')];
        if ($nextDate) {
            $upd['next_followup_date'] = $nextDate;
        }
        $this->db->where('id', (int) $id)->update($this->p . 'kv_followups', $upd);
        return true;
    }

    public function delete_followup($id)
    {
        $this->db->where('id', (int) $id)->delete($this->p . 'kv_followups');
        return $this->db->affected_rows() > 0;
    }

    /**
     * Create a native Perfex Estimate (Quotation) from Quick Quotation form
     * and optionally create a client if prospect is new.
     */
    public function create_quick_quotation($data)
    {
        $clientId = !empty($data['client_id']) ? (int) $data['client_id'] : 0;
        $prospectName = trim((string) ($data['prospect_name'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($clientId <= 0) {
            if ($prospectName === '') {
                return ['error' => 'Nama klien atau prospek wajib diisi.'];
            }
            $this->db->insert($this->p . 'clients', [
                'company'     => $prospectName,
                'phonenumber' => $phone,
                'datecreated' => date('Y-m-d H:i:s'),
                'active'      => 1,
                'addedfrom'   => get_staff_user_id() ?: 1,
            ]);
            $clientId = (int) $this->db->insert_id();
        } else {
            $c = $this->db->get_where($this->p . 'clients', ['userid' => $clientId])->row();
            if ($c) {
                $prospectName = $prospectName ?: (string) $c->company;
                $phone = $phone ?: (string) $c->phonenumber;
            }
        }

        $items = $data['items'] ?? [];
        if (empty($items)) {
            return ['error' => 'Minimal 1 item produk wajib diisi.'];
        }

        $subtotal = 0;
        $cleanItems = [];
        foreach ($items as $idx => $it) {
            $desc = trim((string) ($it['description'] ?? ''));
            if ($desc === '') {
                continue;
            }
            $qty = max(1, (float) ($it['qty'] ?? 1));
            $rate = (float) ($it['rate'] ?? 0);
            $subtotal += $qty * $rate;
            $cleanItems[] = [
                'description'      => $desc,
                'long_description' => trim((string) ($it['long_description'] ?? '')),
                'qty'              => $qty,
                'rate'             => $rate,
                'unit'             => trim((string) ($it['unit'] ?? 'Pcs')),
                'item_order'       => $idx + 1,
            ];
        }
        if (empty($cleanItems)) {
            return ['error' => 'Item produk tidak valid.'];
        }

        $nextNum = (int) get_option('next_estimate_number');
        if ($nextNum <= 0) {
            $maxRow = $this->db->select_max('number')->get($this->p . 'estimates')->row();
            $nextNum = ($maxRow ? (int) $maxRow->number : 0) + 1;
        }
        $prefix = get_option('estimate_prefix') ?: 'EST-';
        $numFormat = (int) (get_option('estimate_number_format') ?: 1);
        $currencyRow = $this->db->get_where($this->p . 'currencies', ['isdefault' => 1])->row();
        $currencyId = $currencyRow ? (int) $currencyRow->id : 1;

        $today = date('Y-m-d');
        $expiryDays = max(1, (int) ($data['expiry_days'] ?? 14));
        $expiryDate = date('Y-m-d', strtotime('+' . $expiryDays . ' days'));

        $this->db->insert($this->p . 'estimates', [
            'sent'                      => 0,
            'clientid'                  => $clientId,
            'project_id'                => 0,
            'number'                    => $nextNum,
            'prefix'                    => $prefix,
            'number_format'             => $numFormat,
            'hash'                      => app_generate_hash(),
            'datecreated'               => date('Y-m-d H:i:s'),
            'date'                      => $today,
            'expirydate'                => $expiryDate,
            'currency'                  => $currencyId,
            'subtotal'                  => $subtotal,
            'total_tax'                 => 0,
            'total'                     => $subtotal,
            'adjustment'                => 0,
            'addedfrom'                 => get_staff_user_id() ?: 1,
            'status'                    => 2, // Sent/Active quotation
            'clientnote'                => trim((string) ($data['clientnote'] ?? '')),
            'adminnote'                 => trim((string) ($data['notes'] ?? '')),
            'discount_percent'          => 0,
            'discount_total'            => 0,
            'discount_type'             => '',
            'sale_agent'                => get_staff_user_id() ?: 1,
            'include_shipping'          => 0,
            'show_shipping_on_estimate' => 1,
            'show_quantity_as'          => 1,
            'pipeline_order'            => 1,
            'is_expiry_notified'        => 0,
        ]);
        $estimateId = (int) $this->db->insert_id();
        update_option('next_estimate_number', $nextNum + 1);

        foreach ($cleanItems as $ci) {
            $this->db->insert($this->p . 'itemable', [
                'rel_id'           => $estimateId,
                'rel_type'         => 'estimate',
                'description'      => $ci['description'],
                'long_description' => $ci['long_description'],
                'qty'              => $ci['qty'],
                'rate'             => $ci['rate'],
                'unit'             => $ci['unit'],
                'item_order'       => $ci['item_order'],
            ]);
        }

        // Also register in follow-up tracker (H+2 default)
        $followupId = !empty($data['followup_id']) ? (int) $data['followup_id'] : null;
        $productSummary = implode(', ', array_map(function ($x) {
            return $x['description'] . ' x' . $x['qty'];
        }, $cleanItems));
        $fuData = [
            'client_id'          => $clientId,
            'estimate_id'        => $estimateId,
            'prospect_name'      => $prospectName,
            'phone'              => $phone,
            'product_interest'   => substr($productSummary, 0, 250),
            'estimated_value'    => $subtotal,
            'next_followup_date' => date('Y-m-d', strtotime('+2 days')),
            'stage'              => 'quoted',
            'notes'              => trim((string) ($data['notes'] ?? '')),
        ];
        $this->save_followup($fuData, $followupId);

        return ['estimate_id' => $estimateId, 'client_id' => $clientId, 'total' => $subtotal];
    }

    public function get_recent_quotations($limit = 30)
    {
        $rows = $this->db
            ->select('e.*, c.company AS client_name, c.phonenumber AS client_phone', false)
            ->from($this->p . 'estimates e')
            ->join($this->p . 'clients c', 'c.userid = e.clientid', 'left')
            ->order_by('e.id', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->result_array();
        if (!empty($rows)) {
            $ids = array_map('intval', array_column($rows, 'id'));
            $itemsRes = $this->db
                ->where('rel_type', 'estimate')
                ->where_in('rel_id', $ids)
                ->order_by('item_order', 'ASC')
                ->get($this->p . 'itemable')
                ->result_array();
            $byEst = [];
            foreach ($itemsRes as $it) {
                $byEst[(int) $it['rel_id']][] = $it;
            }
            foreach ($rows as &$r) {
                $r['items'] = $byEst[(int) $r['id']] ?? [];
            }
            unset($r);
        }
        return $rows;
    }

    public function update_quick_quotation($estimateId, $data)
    {
        $estId = (int) $estimateId;
        $est = $this->db->get_where($this->p . 'estimates', ['id' => $estId])->row_array();
        if (!$est) {
            return ['error' => 'Penawaran tidak ditemukan.'];
        }
        $items = $data['items'] ?? [];
        $subtotal = 0.0;
        $cleanItems = [];
        foreach ($items as $idx => $it) {
            $desc = trim((string) ($it['description'] ?? ''));
            if ($desc === '') {
                continue;
            }
            $qty = max(1, (float) ($it['qty'] ?? 1));
            $rate = max(0, (float) ($it['rate'] ?? 0));
            $subtotal += $qty * $rate;
            $cleanItems[] = [
                'rel_id'           => $estId,
                'rel_type'         => 'estimate',
                'description'      => $desc,
                'long_description' => trim((string) ($it['long_description'] ?? '')),
                'qty'              => $qty,
                'rate'             => $rate,
                'unit'             => trim((string) ($it['unit'] ?? 'Pcs')),
                'item_order'       => $idx + 1,
            ];
        }
        if (empty($cleanItems)) {
            return ['error' => 'Minimal 1 item penawaran wajib diisi.'];
        }

        $dateVal = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($data['date'] ?? '')) ? $data['date'] : $est['date'];
        $expVal  = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($data['expirydate'] ?? '')) ? $data['expirydate'] : $est['expirydate'];
        $status  = in_array((int) ($data['status'] ?? $est['status']), [1, 2, 3, 4, 5], true) ? (int) $data['status'] : (int) $est['status'];

        $this->db->where('id', $estId)->update($this->p . 'estimates', [
            'date'       => $dateVal,
            'expirydate' => $expVal,
            'status'     => $status,
            'subtotal'   => $subtotal,
            'total'      => $subtotal + (float) ($est['total_tax'] ?? 0) + (float) ($est['adjustment'] ?? 0),
            'clientnote' => trim((string) ($data['clientnote'] ?? '')),
            'adminnote'  => trim((string) ($data['adminnote'] ?? '')),
        ]);

        $this->db->where('rel_type', 'estimate')->where('rel_id', $estId)->delete($this->p . 'itemable');
        foreach ($cleanItems as $ci) {
            $this->db->insert($this->p . 'itemable', $ci);
        }

        // Sync linked follow-up value & product summary if any
        $prodSummary = implode(', ', array_map(function ($x) {
            return $x['description'] . ' x' . $x['qty'];
        }, $cleanItems));
        $this->db->where('estimate_id', $estId)->update($this->p . 'kv_followups', [
            'estimated_value'  => $subtotal,
            'product_interest' => substr($prodSummary, 0, 250),
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);

        return ['estimate_id' => $estId, 'total' => $subtotal];
    }

    public function delete_quotation($estimateId)
    {
        $estId = (int) $estimateId;
        if ($estId <= 0) {
            return false;
        }
        $this->load->model('estimates_model');
        $deleted = $this->estimates_model->delete($estId);
        if ($deleted) {
            $this->db->where('estimate_id', $estId)->update($this->p . 'kv_followups', [
                'estimate_id' => null,
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
        }
        return (bool) $deleted;
    }

    // =========================================================================
    // ANALYTICS, BANK RECAP, HPP/PROFIT, REPEAT/DORMANT CLIENTS, RECEIVABLES
    // =========================================================================

    public function get_dashboard_summary()
    {
        $monthStart = date('Y-m-01');
        $today = date('Y-m-d');

        // Unpaid & partial invoices
        $receivables = $this->db->query("
            SELECT COUNT(*) AS inv_count,
                   COALESCE(SUM(i.total - COALESCE(p.paid, 0)), 0) AS remaining_total
            FROM {$this->p}invoices i
            LEFT JOIN (SELECT invoiceid, SUM(amount) AS paid FROM {$this->p}invoicepaymentrecords GROUP BY invoiceid) p
              ON p.invoiceid = i.id
            WHERE i.status IN (1, 3, 4)
        ")->row_array();

        // Month revenue (payments received this month)
        $monthPay = $this->db->query("
            SELECT COALESCE(SUM(amount), 0) AS total
            FROM {$this->p}invoicepaymentrecords
            WHERE date >= ? AND date <= ?
        ", [$monthStart, $today])->row_array();

        // Month expenses (HPP & operational)
        $monthExp = $this->db->query("
            SELECT COALESCE(SUM(amount), 0) AS total
            FROM {$this->p}expenses
            WHERE date >= ? AND date <= ?
        ", [$monthStart, $today])->row_array();

        // Active production orders
        $prodActive = (int) $this->db->where('stage !=', 'completed')->count_all_results($this->p . 'kv_production_orders');
        $prodUrgent = (int) $this->db->where('stage !=', 'completed')
            ->where('deadline_date <=', date('Y-m-d', strtotime('+2 days')))
            ->count_all_results($this->p . 'kv_production_orders');

        // Pending shipments
        $shipPending = (int) $this->db->where_in('status', ['packing', 'ready'])->count_all_results($this->p . 'kv_shipments');

        // Follow-ups due today or overdue
        $fuDue = (int) $this->db->where_in('stage', ['new', 'quoted', 'followup'])
            ->where('next_followup_date <=', $today)
            ->count_all_results($this->p . 'kv_followups');

        return [
            'receivable_count'  => (int) ($receivables['inv_count'] ?? 0),
            'receivable_amount' => (float) ($receivables['remaining_total'] ?? 0),
            'month_revenue'     => (float) ($monthPay['total'] ?? 0),
            'month_expenses'    => (float) ($monthExp['total'] ?? 0),
            'month_profit'      => (float) ($monthPay['total'] ?? 0) - (float) ($monthExp['total'] ?? 0),
            'prod_active'       => $prodActive,
            'prod_urgent'       => $prodUrgent,
            'ship_pending'      => $shipPending,
            'followup_due'      => $fuDue,
        ];
    }

    public function get_receivables_list()
    {
        return $this->db->query("
            SELECT i.id, i.prefix, i.number, i.number_format, i.hash, i.date, i.duedate, i.total, i.status, i.clientid,
                   c.company AS client_name, c.phonenumber AS client_phone,
                   COALESCE(p.paid, 0) AS paid_total,
                   (i.total - COALESCE(p.paid, 0)) AS remaining_total
            FROM {$this->p}invoices i
            LEFT JOIN {$this->p}clients c ON c.userid = i.clientid
            LEFT JOIN (SELECT invoiceid, SUM(amount) AS paid FROM {$this->p}invoicepaymentrecords GROUP BY invoiceid) p
              ON p.invoiceid = i.id
            WHERE i.status IN (1, 3, 4)
            ORDER BY i.date DESC, i.id DESC
            LIMIT 100
        ")->result_array();
    }

    public function get_bank_reconciliation($fromDate, $toDate)
    {
        return $this->db->query("
            SELECT COALESCE(pm.name, CONCAT('Mode #', r.paymentmode)) AS mode_name,
                   r.paymentmode,
                   COUNT(r.id) AS tx_count,
                   COALESCE(SUM(r.amount), 0) AS total_amount
            FROM {$this->p}invoicepaymentrecords r
            LEFT JOIN {$this->p}payment_modes pm ON pm.id = r.paymentmode
            WHERE r.date >= ? AND r.date <= ?
            GROUP BY r.paymentmode, pm.name
            ORDER BY total_amount DESC
        ", [$fromDate, $toDate])->result_array();
    }

    public function get_monthly_profit_series($months = 12)
    {
        $start = date('Y-m-01', strtotime('-' . ($months - 1) . ' months'));
        $revRows = $this->db->query("
            SELECT DATE_FORMAT(date, '%Y-%m') AS ym, COALESCE(SUM(amount), 0) AS total
            FROM {$this->p}invoicepaymentrecords
            WHERE date >= ?
            GROUP BY ym
            ORDER BY ym ASC
        ", [$start])->result_array();

        $expRows = $this->db->query("
            SELECT DATE_FORMAT(date, '%Y-%m') AS ym, COALESCE(SUM(amount), 0) AS total
            FROM {$this->p}expenses
            WHERE date >= ?
            GROUP BY ym
            ORDER BY ym ASC
        ", [$start])->result_array();

        $revMap = [];
        foreach ($revRows as $r) {
            $revMap[$r['ym']] = (float) $r['total'];
        }
        $expMap = [];
        foreach ($expRows as $e) {
            $expMap[$e['ym']] = (float) $e['total'];
        }

        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-{$i} months"));
            $rev = $revMap[$ym] ?? 0.0;
            $exp = $expMap[$ym] ?? 0.0;
            $series[] = [
                'ym'       => $ym,
                'label'    => date('M Y', strtotime($ym . '-01')),
                'revenue'  => $rev,
                'expenses' => $exp,
                'profit'   => $rev - $exp,
            ];
        }
        return $series;
    }

    public function get_dormant_repeat_clients($inactiveDays = 90, $limit = 30)
    {
        $cutoff = date('Y-m-d', strtotime('-' . (int) $inactiveDays . ' days'));
        return $this->db->query("
            SELECT c.userid, c.company, c.phonenumber,
                   COUNT(i.id) AS order_count,
                   COALESCE(SUM(i.total), 0) AS lifetime_value,
                   MAX(i.date) AS last_order_date,
                   DATEDIFF(CURDATE(), MAX(i.date)) AS days_inactive
            FROM {$this->p}clients c
            INNER JOIN {$this->p}invoices i ON i.clientid = c.userid AND i.status != 5
            GROUP BY c.userid, c.company, c.phonenumber
            HAVING order_count >= 2 AND MAX(i.date) <= ?
            ORDER BY lifetime_value DESC
            LIMIT ?
        ", [$cutoff, (int) $limit])->result_array();
    }

    public function get_top_clients($limit = 15)
    {
        return $this->db->query("
            SELECT c.userid, c.company, c.phonenumber,
                   COUNT(i.id) AS order_count,
                   COALESCE(SUM(i.total), 0) AS lifetime_value,
                   MAX(i.date) AS last_order_date
            FROM {$this->p}clients c
            INNER JOIN {$this->p}invoices i ON i.clientid = c.userid AND i.status != 5
            GROUP BY c.userid, c.company, c.phonenumber
            ORDER BY lifetime_value DESC
            LIMIT ?
        ", [(int) $limit])->result_array();
    }

    public function get_top_products($limit = 15)
    {
        return $this->db->query("
            SELECT TRIM(description) AS product_name,
                   COUNT(*) AS order_lines,
                   COALESCE(SUM(qty), 0) AS total_qty,
                   COALESCE(SUM(qty * rate), 0) AS total_revenue
            FROM {$this->p}itemable
            WHERE rel_type = 'invoice' AND TRIM(description) != ''
            GROUP BY TRIM(description)
            ORDER BY total_revenue DESC
            LIMIT ?
        ", [(int) $limit])->result_array();
    }

    public function get_expense_categories()
    {
        return $this->db->order_by('name', 'ASC')->get($this->p . 'expenses_categories')->result_array();
    }

    public function get_recent_expenses($limit = 20)
    {
        return $this->db
            ->select('e.*, c.name AS category_name', false)
            ->from($this->p . 'expenses e')
            ->join($this->p . 'expenses_categories c', 'c.id = e.category', 'left')
            ->order_by('e.date', 'DESC')
            ->order_by('e.id', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->result_array();
    }

    public function add_quick_expense($data)
    {
        $currencyRow = $this->db->get_where($this->p . 'currencies', ['isdefault' => 1])->row();
        $currencyId = $currencyRow ? (int) $currencyRow->id : 1;

        $this->db->insert($this->p . 'expenses', [
            'category'     => (int) ($data['category'] ?? 1),
            'currency'     => $currencyId,
            'amount'       => (float) ($data['amount'] ?? 0),
            'tax'          => 0,
            'tax2'         => 0,
            'reference_no' => trim((string) ($data['reference_no'] ?? '')),
            'note'         => trim((string) ($data['note'] ?? '')),
            'expense_name' => trim((string) ($data['expense_name'] ?? 'Pengeluaran Produksi')),
            'vendor'       => trim((string) ($data['vendor'] ?? '')),
            'clientid'     => 0,
            'project_id'   => 0,
            'billable'     => 0,
            'paymentmode'  => trim((string) ($data['paymentmode'] ?? '')),
            'date'         => !empty($data['date']) ? $data['date'] : date('Y-m-d'),
            'recurring'    => 0,
            'dateadded'    => date('Y-m-d H:i:s'),
            'addedfrom'    => get_staff_user_id() ?: 1,
        ]);
        return $this->db->insert_id();
    }

    public function get_recent_invoices_for_select($limit = 80)
    {
        return $this->db
            ->select('i.id, i.prefix, i.number, i.number_format, i.date, i.total, i.clientid, c.company AS client_name, c.phonenumber AS client_phone', false)
            ->from($this->p . 'invoices i')
            ->join($this->p . 'clients c', 'c.userid = i.clientid', 'left')
            ->order_by('i.id', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->result_array();
    }

    public function get_clients_for_select($limit = 200)
    {
        return $this->db
            ->select('userid, company, phonenumber')
            ->from($this->p . 'clients')
            ->order_by('userid', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->result_array();
    }

    public function get_active_staff()
    {
        return $this->db
            ->select('staffid, firstname, lastname, email')
            ->from($this->p . 'staff')
            ->where('active', 1)
            ->order_by('firstname', 'ASC')
            ->get()
            ->result_array();
    }

    public function get_payment_modes()
    {
        return $this->db->where('active', 1)->get($this->p . 'payment_modes')->result_array();
    }

    /**
     * Real KPI metrics for the top 4-card workbench header (zero fabricated numbers).
     */
    public function get_invoice_workbench_metrics()
    {
        $thisMonthStart = date('Y-m-01');
        $lastMonthStart = date('Y-m-01', strtotime('-1 month'));
        $lastMonthEnd   = date('Y-m-t', strtotime('-1 month'));

        // Card 1: Unpaid / Overdue remaining balance + count
        $unpaid = $this->db->query("
            SELECT COUNT(*) AS cnt,
                   COALESCE(SUM(i.total - COALESCE(p.paid, 0)), 0) AS remaining
            FROM {$this->p}invoices i
            LEFT JOIN (SELECT invoiceid, SUM(amount) AS paid FROM {$this->p}invoicepaymentrecords GROUP BY invoiceid) p
              ON p.invoiceid = i.id
            WHERE i.status IN (1, 3, 4)
        ")->row_array();

        $partialCount = (int) $this->db->where('status', 3)->count_all_results($this->p . 'invoices');
        $unpaidOnlyCount = (int) $this->db->where_in('status', [1, 4])->count_all_results($this->p . 'invoices');
        $allInvCount = (int) $this->db->where('status !=', 5)->count_all_results($this->p . 'invoices');

        // Card 2: Revenue this month vs last month + 7-month bar series
        $revThisMonth = (float) ($this->db->query("SELECT COALESCE(SUM(amount),0) AS t FROM {$this->p}invoicepaymentrecords WHERE date >= ?", [$thisMonthStart])->row()->t ?? 0);
        $revLastMonth = (float) ($this->db->query("SELECT COALESCE(SUM(amount),0) AS t FROM {$this->p}invoicepaymentrecords WHERE date >= ? AND date <= ?", [$lastMonthStart, $lastMonthEnd])->row()->t ?? 0);
        $revDeltaPct = $revLastMonth > 0 ? round((($revThisMonth - $revLastMonth) / $revLastMonth) * 100, 1) : null;

        $start7m = date('Y-m-01', strtotime('-6 months'));
        $barRows = $this->db->query("
            SELECT DATE_FORMAT(date, '%Y-%m') AS ym, COALESCE(SUM(amount),0) AS total
            FROM {$this->p}invoicepaymentrecords
            WHERE date >= ?
            GROUP BY ym
            ORDER BY ym ASC
        ", [$start7m])->result_array();
        $barMap = [];
        foreach ($barRows as $br) {
            $barMap[$br['ym']] = (float) $br['total'];
        }
        $sevenMonthBars = [];
        $maxBar = 1.0;
        for ($i = 6; $i >= 0; $i--) {
            $ym = date('Y-m', strtotime("-{$i} months"));
            $val = $barMap[$ym] ?? 0.0;
            if ($val > $maxBar) $maxBar = $val;
            $sevenMonthBars[] = ['ym' => $ym, 'label' => date('M', strtotime($ym . '-01')), 'total' => $val];
        }
        foreach ($sevenMonthBars as &$b) {
            $b['pct'] = max(8, (int) round(($b['total'] / $maxBar) * 100));
        }
        unset($b);

        // Card 3: Real average days to get paid (invoice date -> last payment date on paid invoices, last 12 months)
        $avgPay = $this->db->query("
            SELECT AVG(GREATEST(0, DATEDIFF(p.last_pay, i.date))) AS avg_days, COUNT(*) AS sample_cnt
            FROM {$this->p}invoices i
            INNER JOIN (SELECT invoiceid, MAX(date) AS last_pay FROM {$this->p}invoicepaymentrecords GROUP BY invoiceid) p
              ON p.invoiceid = i.id
            WHERE i.status = 2 AND i.date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
        ")->row_array();

        $sparkRows = $this->db->query("
            SELECT DATE_FORMAT(i.date, '%Y-%m') AS ym,
                   ROUND(AVG(GREATEST(0, DATEDIFF(p.last_pay, i.date))), 1) AS avg_days
            FROM {$this->p}invoices i
            INNER JOIN (SELECT invoiceid, MAX(date) AS last_pay FROM {$this->p}invoicepaymentrecords GROUP BY invoiceid) p
              ON p.invoiceid = i.id
            WHERE i.status = 2 AND i.date >= DATE_SUB(CURDATE(), INTERVAL 8 MONTH)
            GROUP BY ym
            ORDER BY ym ASC
        ")->result_array();

        // Card 4: Payment modes breakdown (current year / selected period)
        $yearStart = date('Y-01-01');
        $bankYear = $this->get_bank_reconciliation($yearStart, date('Y-m-d'));
        $bankYearTotal = 0.0;
        foreach ($bankYear as $by) {
            $bankYearTotal += (float) $by['total_amount'];
        }

        return [
            'unpaid_remaining'  => (float) ($unpaid['remaining'] ?? 0),
            'unpaid_total_cnt'  => (int) ($unpaid['cnt'] ?? 0),
            'unpaid_only_cnt'   => $unpaidOnlyCount,
            'partial_cnt'       => $partialCount,
            'all_inv_cnt'       => $allInvCount,
            'rev_this_month'    => $revThisMonth,
            'rev_last_month'    => $revLastMonth,
            'rev_delta_pct'     => $revDeltaPct,
            'seven_month_bars'  => $sevenMonthBars,
            'avg_pay_days'      => isset($avgPay['avg_days']) && $avgPay['avg_days'] !== null ? round((float) $avgPay['avg_days'], 1) : 0,
            'avg_pay_sample'    => (int) ($avgPay['sample_cnt'] ?? 0),
            'pay_days_spark'    => $sparkRows,
            'bank_year'         => array_slice($bankYear, 0, 3),
            'bank_year_total'   => $bankYearTotal,
        ];
    }

    /**
     * Filtered invoice list for the Dark Master-Detail Workbench.
     */
    public function get_workbench_invoices($filters = [])
    {
        $where = ['i.status != 5'];
        $params = [];

        $tab = $filters['tab'] ?? 'unpaid';
        if ($tab === 'unpaid') {
            $where[] = 'i.status IN (1, 3, 4)';
        } elseif ($tab === 'partial') {
            $where[] = 'i.status = 3';
        }

        if (!empty($filters['status']) && in_array((int) $filters['status'], [1, 2, 3, 4], true)) {
            $where[] = 'i.status = ?';
            $params[] = (int) $filters['status'];
        }
        if (!empty($filters['client_id'])) {
            $where[] = 'i.clientid = ?';
            $params[] = (int) $filters['client_id'];
        }
        if (!empty($filters['from'])) {
            $where[] = 'i.date >= ?';
            $params[] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $where[] = 'i.date <= ?';
            $params[] = $filters['to'];
        }
        if (!empty($filters['q'])) {
            $q = '%' . $filters['q'] . '%';
            $where[] = '(c.company LIKE ? OR CAST(i.number AS CHAR) LIKE ? OR CONCAT(COALESCE(i.prefix, ""), i.number) LIKE ?)';
            $params[] = $q;
            $params[] = $q;
            $params[] = $q;
        }

        $sql = "
            SELECT i.id, i.prefix, i.number, i.number_format, i.hash, i.date, i.duedate, i.subtotal, i.total, i.status, i.clientid,
                   c.company AS client_name, c.phonenumber AS client_phone,
                   COALESCE(p.paid, 0) AS paid_total,
                   GREATEST(0, i.total - COALESCE(p.paid, 0)) AS remaining_total,
                   DATEDIFF(CURDATE(), i.date) AS age_days
            FROM {$this->p}invoices i
            LEFT JOIN {$this->p}clients c ON c.userid = i.clientid
            LEFT JOIN (SELECT invoiceid, SUM(amount) AS paid FROM {$this->p}invoicepaymentrecords GROUP BY invoiceid) p
              ON p.invoiceid = i.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY i.id DESC
            LIMIT 40
        ";

        $rows = $this->db->query($sql, $params)->result_array();
        foreach ($rows as &$r) {
            $r['formatted_number'] = function_exists('format_invoice_number') ? format_invoice_number($r['id']) : ('INV-' . $r['id']);
            $words = preg_split('/\s+/', trim((string) ($r['client_name'] ?: 'KV')));
            $r['initials'] = strtoupper(substr($words[0] ?? 'K', 0, 1) . substr($words[1] ?? ($words[0] ?? 'V'), 0, 1));
        }
        unset($r);
        return $rows;
    }

    /**
     * Full detail payload for a single invoice in the Indigo Detail Card (AJAX & initial render).
     */
    public function get_workbench_invoice_detail($invoiceId)
    {
        $invId = (int) $invoiceId;
        $inv = $this->db->get_where($this->p . 'invoices', ['id' => $invId])->row();
        if (!$inv) {
            return null;
        }
        $panel = $this->get_invoice_panel_data($inv);
        $items = $this->db
            ->where('rel_type', 'invoice')
            ->where('rel_id', $invId)
            ->order_by('item_order', 'ASC')
            ->get($this->p . 'itemable')
            ->result_array();

        $company = $panel['client'] ? (string) ($panel['client']->company ?? 'Pelanggan') : 'Pelanggan';
        $words = preg_split('/\s+/', trim($company));
        $initials = strtoupper(substr($words[0] ?? 'K', 0, 1) . substr($words[1] ?? ($words[0] ?? 'V'), 0, 1));

        $statusLabels = [
            1 => 'Belum Dibayar',
            2 => 'Lunas',
            3 => 'DP / Sebagian',
            4 => 'Jatuh Tempo',
            5 => 'Dibatalkan',
        ];

        return [
            'id'              => $invId,
            'number'          => $panel['inv_number'],
            'status'          => (int) $inv->status,
            'status_label'    => $statusLabels[(int) $inv->status] ?? 'Aktif',
            'date'            => date('d M Y', strtotime($inv->date)),
            'client_id'       => (int) $inv->clientid,
            'client_name'     => $company,
            'client_phone'    => $panel['phone'],
            'initials'        => $initials,
            'subtotal'        => (float) $inv->subtotal,
            'total'           => (float) $inv->total,
            'paid_total'      => (float) $panel['paid_total'],
            'remaining_total' => (float) $panel['remaining_total'],
            'items'           => $items,
            'production'      => $panel['production'],
            'shipment'        => $panel['shipment'],
            'wa_message'      => $panel['remaining_total'] > 0
                ? ($panel['rendered_templates']['payment_reminder'] ?? '')
                : ($panel['rendered_templates']['payment_receipt'] ?? ''),
            'wa_category'     => $panel['remaining_total'] > 0 ? 'payment_reminder' : 'payment_receipt',
            'pdf_url'         => admin_url('invoices/pdf/' . $invId),
            'edit_url'        => admin_url('invoices/invoice/' . $invId),
            'view_url'        => admin_url('invoices/list_invoices/' . $invId),
        ];
    }

    /**
     * Real-data payload for the Ayasa-styled CRM Dashboard (100% live MariaDB queries).
     */
    public function get_ayasa_dashboard_data($scope = 'month', $ym = '')
    {
        if (!preg_match('/^\d{4}-\d{2}$/', (string) $ym)) {
            $ym = date('Y-m');
        }
        $year = substr($ym, 0, 4);

        if ($scope === 'all') {
            $start = '2000-01-01';
            $end   = date('Y-m-d');
            $prevStart = null;
            $prevEnd   = null;
            $periodLabel = 'Semua Waktu';
        } elseif ($scope === 'year') {
            $start = $year . '-01-01';
            $end   = $year . '-12-31';
            $prevY = (int) $year - 1;
            $prevStart = $prevY . '-01-01';
            $prevEnd   = $prevY . '-12-31';
            $periodLabel = 'Tahun ' . $year;
        } else {
            $start = $ym . '-01';
            $end   = date('Y-m-t', strtotime($start));
            $prevStart = date('Y-m-01', strtotime($start . ' -1 month'));
            $prevEnd   = date('Y-m-t', strtotime($prevStart));
            $bulanNama = [
                '01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni',
                '07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember',
            ];
            $periodLabel = ($bulanNama[substr($ym, 5, 2)] ?? substr($ym, 5, 2)) . ' ' . $year;
        }

        $income = (float) ($this->db->query("SELECT COALESCE(SUM(amount),0) AS t FROM {$this->p}invoicepaymentrecords WHERE date >= ? AND date <= ?", [$start, $end])->row()->t ?? 0);
        $expense = (float) ($this->db->query("SELECT COALESCE(SUM(amount),0) AS t FROM {$this->p}expenses WHERE date >= ? AND date <= ?", [$start, $end])->row()->t ?? 0);
        $profit = $income - $expense;

        $prevIncome = null;
        $deltaPct = null;
        if ($prevStart && $prevEnd) {
            $prevIncome = (float) ($this->db->query("SELECT COALESCE(SUM(amount),0) AS t FROM {$this->p}invoicepaymentrecords WHERE date >= ? AND date <= ?", [$prevStart, $prevEnd])->row()->t ?? 0);
            if ($prevIncome > 0) {
                $deltaPct = round((($income - $prevIncome) / $prevIncome) * 100, 1);
            }
        }

        // Today stats
        $today = date('Y-m-d');
        $todayPay = $this->db->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(amount),0) AS total FROM {$this->p}invoicepaymentrecords WHERE date = ?", [$today])->row_array();
        $todayExp = (float) ($this->db->query("SELECT COALESCE(SUM(amount),0) AS total FROM {$this->p}expenses WHERE date = ?", [$today])->row()->total ?? 0);

        // 7-day cashflow (last 7 calendar days ending today)
        $sevenStart = date('Y-m-d', strtotime('-6 days'));
        $dayRows = $this->db->query("
            SELECT date, COALESCE(SUM(amount),0) AS total
            FROM {$this->p}invoicepaymentrecords
            WHERE date >= ? AND date <= ?
            GROUP BY date
        ", [$sevenStart, $today])->result_array();
        $dayMap = [];
        foreach ($dayRows as $dr) {
            $dayMap[$dr['date']] = (float) $dr['total'];
        }
        $sevenDays = [];
        $weekTotal = 0.0;
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $val = $dayMap[$d] ?? 0.0;
            $weekTotal += $val;
            $sevenDays[] = [
                'date'  => $d,
                'day'   => date('d', strtotime($d)),
                'total' => $val,
                'today' => ($i === 0),
            ];
        }

        // Recent 6 real payments
        $recentPayments = $this->db->query("
            SELECT r.id, r.invoiceid, r.amount, r.date,
                   COALESCE(pm.name, 'Transfer') AS mode_name,
                   c.company AS client_name
            FROM {$this->p}invoicepaymentrecords r
            LEFT JOIN {$this->p}payment_modes pm ON pm.id = r.paymentmode
            LEFT JOIN {$this->p}invoices i ON i.id = r.invoiceid
            LEFT JOIN {$this->p}clients c ON c.userid = i.clientid
            ORDER BY r.date DESC, r.id DESC
            LIMIT 6
        ")->result_array();
        foreach ($recentPayments as &$rp) {
            $rp['inv_number'] = function_exists('format_invoice_number') ? format_invoice_number($rp['invoiceid']) : ('INV-' . $rp['invoiceid']);
        }
        unset($rp);

        // Collection rate across selected period
        $invoicedTotal = (float) ($this->db->query("SELECT COALESCE(SUM(total),0) AS t FROM {$this->p}invoices WHERE status != 5 AND date >= ? AND date <= ?", [$start, $end])->row()->t ?? 0);
        $collectionPct = $invoicedTotal > 0 ? min(100, round(($income / $invoicedTotal) * 100, 1)) : 0;

        // Bank breakdown for selected period
        $banks = $this->get_bank_reconciliation($start, $end);

        // Active SPK & Follow-ups (for Agenda & Catatan card)
        $activeSpk = $this->db
            ->select('p.id, p.spk_number, p.title, p.stage, p.deadline_date, c.company AS client_name')
            ->from($this->p . 'kv_production_orders p')
            ->join($this->p . 'clients c', 'c.userid = p.client_id', 'left')
            ->where('p.stage !=', 'completed')
            ->order_by('p.deadline_date', 'ASC')
            ->limit(5)
            ->get()
            ->result_array();

        $activeFollowups = $this->db
            ->where_in('stage', ['new', 'quoted', 'followup'])
            ->order_by('next_followup_date', 'ASC')
            ->limit(5)
            ->get($this->p . 'kv_followups')
            ->result_array();

        // Available months for picker (last 12 months)
        $monthOptions = [];
        $bulanNama = [
            '01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni',
            '07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember',
        ];
        for ($i = 0; $i < 12; $i++) {
            $mVal = date('Y-m', strtotime("-{$i} months"));
            $monthOptions[] = [
                'value' => $mVal,
                'label' => ($bulanNama[substr($mVal, 5, 2)] ?? '') . ' ' . substr($mVal, 0, 4),
            ];
        }

        return [
            'scope'            => $scope,
            'ym'               => $ym,
            'period_label'     => $periodLabel,
            'start_date'       => $start,
            'end_date'         => $end,
            'income'           => $income,
            'expense'          => $expense,
            'profit'           => $profit,
            'delta_pct'        => $deltaPct,
            'today_pay_cnt'    => (int) ($todayPay['cnt'] ?? 0),
            'today_pay_total'  => (float) ($todayPay['total'] ?? 0),
            'today_exp_total'  => $todayExp,
            'seven_days'       => $sevenDays,
            'week_total'       => $weekTotal,
            'banks'            => $banks,
            'recent_payments'  => $recentPayments,
            'invoiced_total'   => $invoicedTotal,
            'collection_pct'   => $collectionPct,
            'active_spk'       => $activeSpk,
            'active_followups' => $activeFollowups,
            'month_options'    => $monthOptions,
        ];
    }

    /**
     * Fast live AJAX search across Pelanggan, Invoice, and Produk / Katalog.
     */
    public function live_search($q, $limit = 6)
    {
        $q = trim((string) $q);
        $limit = max(1, min(15, (int) $limit));
        if ($q === '') {
            return ['clients' => [], 'invoices' => [], 'products' => []];
        }
        $like = '%' . $q . '%';

        // 1. Pelanggan
        $clients = $this->db->query("
            SELECT userid, company, phonenumber, city
            FROM {$this->p}clients
            WHERE company LIKE ? OR phonenumber LIKE ? OR city LIKE ?
            ORDER BY userid DESC
            LIMIT ?
        ", [$like, $like, $like, $limit])->result_array();

        // 2. Invoice
        $invRows = $this->db->query("
            SELECT i.id, i.prefix, i.number, i.number_format, i.total, i.status, i.date,
                   c.company AS client_name
            FROM {$this->p}invoices i
            LEFT JOIN {$this->p}clients c ON c.userid = i.clientid
            WHERE i.status != 5 AND (
                CAST(i.number AS CHAR) LIKE ?
                OR CONCAT(COALESCE(i.prefix, ''), i.number) LIKE ?
                OR c.company LIKE ?
            )
            ORDER BY i.id DESC
            LIMIT ?
        ", [$like, $like, $like, $limit])->result_array();

        $statusMap = [
            1 => ['label' => 'Belum Dibayar', 'tone' => 'danger'],
            2 => ['label' => 'Lunas',         'tone' => 'success'],
            3 => ['label' => 'DP / Sebagian', 'tone' => 'warning'],
            4 => ['label' => 'Jatuh Tempo',   'tone' => 'danger'],
        ];
        $invoices = [];
        foreach ($invRows as $ir) {
            $st = $statusMap[(int) $ir['status']] ?? ['label' => 'Aktif', 'tone' => 'info'];
            $invoices[] = [
                'id'           => (int) $ir['id'],
                'number'       => function_exists('format_invoice_number') ? format_invoice_number($ir['id']) : ('INV-' . $ir['id']),
                'client_name'  => (string) ($ir['client_name'] ?: 'Pelanggan'),
                'total_fmt'    => kv_rupiah($ir['total']),
                'date_fmt'     => !empty($ir['date']) ? date('d/m/Y', strtotime($ir['date'])) : '-',
                'status_label' => $st['label'],
                'status_tone'  => $st['tone'],
                'url'          => admin_url('invoices/list_invoices/' . (int) $ir['id']),
            ];
        }

        // 3. Produk / Katalog
        $prodRows = $this->db->query("
            SELECT id, description, long_description, rate, unit
            FROM {$this->p}items
            WHERE description LIKE ? OR long_description LIKE ?
            ORDER BY id DESC
            LIMIT ?
        ", [$like, $like, $limit])->result_array();

        $products = [];
        foreach ($prodRows as $pr) {
            $products[] = [
                'id'          => (int) $pr['id'],
                'name'        => (string) $pr['description'],
                'desc'        => mb_substr(trim((string) ($pr['long_description'] ?? '')), 0, 70),
                'rate_fmt'    => kv_rupiah($pr['rate']) . ' / ' . ($pr['unit'] ?: 'Pcs'),
                'url'         => admin_url('kv_suite/catalog?q=' . rawurlencode((string) $pr['description'])),
            ];
        }

        $clientsOut = [];
        foreach ($clients as $cl) {
            $clientsOut[] = [
                'id'    => (int) $cl['userid'],
                'name'  => (string) ($cl['company'] ?: ('Pelanggan #' . $cl['userid'])),
                'phone' => (string) ($cl['phonenumber'] ?: ''),
                'city'  => (string) ($cl['city'] ?: ''),
                'url'   => admin_url('clients/client/' . (int) $cl['userid']),
            ];
        }

        return [
            'clients'  => $clientsOut,
            'invoices' => $invoices,
            'products' => $products,
        ];
    }

    // =========================================================================
    // PAYROLL (GAJI KARYAWAN, SLIP GAJI, LEMBUR, KASBON & INTEGRASI BIAYA)
    // =========================================================================

    public function ensure_payroll_tables()
    {
        $p = $this->p;
        if (!$this->db->table_exists($p . 'kv_payroll_employees')) {
            $this->db->query("CREATE TABLE `{$p}kv_payroll_employees` (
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

        if (!$this->db->table_exists($p . 'kv_payroll_slips')) {
            $this->db->query("CREATE TABLE `{$p}kv_payroll_slips` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `slip_number` VARCHAR(60) NOT NULL,
                `employee_id` INT(11) NOT NULL,
                `period_ym` VARCHAR(16) NOT NULL,
                `pay_cycle` VARCHAR(20) NOT NULL DEFAULT 'monthly',
                `period_label` VARCHAR(80) NULL,
                `period_start` DATE NULL,
                `period_end` DATE NULL,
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

        if (!$this->db->table_exists($p . 'kv_payroll_advances')) {
            $this->db->query("CREATE TABLE `{$p}kv_payroll_advances` (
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

        // Ensure weekly/monthly cycle columns exist on existing installations
        if ($this->db->table_exists($p . 'kv_payroll_slips')) {
            if (!$this->db->field_exists('pay_cycle', $p . 'kv_payroll_slips')) {
                $this->db->query("ALTER TABLE `{$p}kv_payroll_slips`
                    MODIFY COLUMN `period_ym` VARCHAR(16) NOT NULL,
                    ADD COLUMN `pay_cycle` VARCHAR(20) NOT NULL DEFAULT 'monthly' AFTER `period_ym`,
                    ADD COLUMN `period_label` VARCHAR(80) NULL AFTER `pay_cycle`,
                    ADD COLUMN `period_start` DATE NULL AFTER `period_label`,
                    ADD COLUMN `period_end` DATE NULL AFTER `period_start`,
                    ADD KEY `idx_kv_slip_cycle` (`pay_cycle`)");
            }
        }

        // Seed real existing CRM staff once when employee table is empty
        if ((int) $this->db->count_all($p . 'kv_payroll_employees') === 0) {
            $staffRows = $this->db
                ->select('staffid, firstname, lastname, phonenumber, datecreated, admin')
                ->where('active', 1)
                ->order_by('staffid', 'ASC')
                ->get($p . 'staff')
                ->result_array();
            $seq = 1;
            $now = date('Y-m-d H:i:s');
            foreach ($staffRows as $sr) {
                $name = trim(($sr['firstname'] ?? '') . ' ' . ($sr['lastname'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $this->db->insert($p . 'kv_payroll_employees', [
                    'staff_id'      => (int) $sr['staffid'],
                    'employee_code' => sprintf('KV-EMP-%03d', $seq++),
                    'full_name'     => $name,
                    'position'      => !empty($sr['admin']) ? 'Admin / Owner' : 'Staff Operasional',
                    'department'    => !empty($sr['admin']) ? 'Manajemen' : 'Produksi',
                    'phone'         => (string) ($sr['phonenumber'] ?? ''),
                    'salary_type'   => 'monthly',
                    'join_date'     => !empty($sr['datecreated']) ? substr((string) $sr['datecreated'], 0, 10) : date('Y-m-d'),
                    'is_active'     => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
    }

    public function generate_employee_code()
    {
        $row = $this->db->select('COUNT(*) AS cnt', false)->get($this->p . 'kv_payroll_employees')->row();
        $seq = ($row ? (int) $row->cnt : 0) + 1;
        do {
            $code = sprintf('KV-EMP-%03d', $seq++);
            $exists = $this->db->get_where($this->p . 'kv_payroll_employees', ['employee_code' => $code])->row();
        } while ($exists);
        return $code;
    }

    public function generate_slip_number($periodYm)
    {
        $cleanYm = preg_replace('/[^0-9]/', '', (string) $periodYm) ?: date('Ym');
        $prefix = 'PAY-' . $cleanYm . '-';
        $row = $this->db->select('COUNT(*) AS cnt', false)->like('slip_number', $prefix, 'after')->get($this->p . 'kv_payroll_slips')->row();
        $seq = ($row ? (int) $row->cnt : 0) + 1;
        do {
            $code = sprintf('%s%04d', $prefix, $seq++);
            $exists = $this->db->get_where($this->p . 'kv_payroll_slips', ['slip_number' => $code])->row();
        } while ($exists);
        return $code;
    }

    public function get_payroll_employees($q = '', $onlyActive = false)
    {
        $this->ensure_payroll_tables();
        $this->db
            ->select("e.*, COALESCE((SELECT SUM(a.remaining_amount) FROM {$this->p}kv_payroll_advances a WHERE a.employee_id = e.id AND a.status = 'active'), 0) AS active_advance", false)
            ->from($this->p . 'kv_payroll_employees e');

        if ($onlyActive) {
            $this->db->where('e.is_active', 1);
        }
        $q = trim((string) $q);
        if ($q !== '') {
            $this->db->group_start()
                ->like('e.employee_code', $q)
                ->or_like('e.full_name', $q)
                ->or_like('e.position', $q)
                ->or_like('e.department', $q)
                ->or_like('e.phone', $q)
                ->or_like('e.bank_name', $q)
                ->group_end();
        }
        return $this->db->order_by('e.is_active', 'DESC')->order_by('e.full_name', 'ASC')->get()->result_array();
    }

    public function get_payroll_employee($id)
    {
        $this->ensure_payroll_tables();
        return $this->db
            ->select("e.*, COALESCE((SELECT SUM(a.remaining_amount) FROM {$this->p}kv_payroll_advances a WHERE a.employee_id = e.id AND a.status = 'active'), 0) AS active_advance", false)
            ->from($this->p . 'kv_payroll_employees e')
            ->where('e.id', (int) $id)
            ->get()
            ->row_array();
    }

    public function save_payroll_employee($data, $id = null)
    {
        $this->ensure_payroll_tables();
        $now = date('Y-m-d H:i:s');
        $salaryType = in_array(($data['salary_type'] ?? 'monthly'), ['monthly', 'weekly', 'daily', 'piecework'], true)
            ? $data['salary_type'] : 'monthly';
        $payload = [
            'staff_id'            => !empty($data['staff_id']) ? (int) $data['staff_id'] : null,
            'full_name'           => trim((string) ($data['full_name'] ?? '')),
            'position'            => trim((string) ($data['position'] ?? '')),
            'department'          => trim((string) ($data['department'] ?? '')),
            'phone'               => trim((string) ($data['phone'] ?? '')),
            'bank_name'           => trim((string) ($data['bank_name'] ?? '')),
            'bank_account'        => trim((string) ($data['bank_account'] ?? '')),
            'bank_holder'         => trim((string) ($data['bank_holder'] ?? '')),
            'salary_type'         => $salaryType,
            'base_salary'         => max(0, (float) ($data['base_salary'] ?? 0)),
            'allowance_position'  => max(0, (float) ($data['allowance_position'] ?? 0)),
            'allowance_transport' => max(0, (float) ($data['allowance_transport'] ?? 0)),
            'allowance_meal'      => max(0, (float) ($data['allowance_meal'] ?? 0)),
            'overtime_rate'       => max(0, (float) ($data['overtime_rate'] ?? 0)),
            'bpjs_kesehatan'      => max(0, (float) ($data['bpjs_kesehatan'] ?? 0)),
            'bpjs_tk'             => max(0, (float) ($data['bpjs_tk'] ?? 0)),
            'join_date'           => !empty($data['join_date']) ? $data['join_date'] : null,
            'is_active'           => isset($data['is_active']) ? (int) ((bool) $data['is_active']) : 1,
            'notes'               => trim((string) ($data['notes'] ?? '')),
            'updated_at'          => $now,
        ];

        $code = trim((string) ($data['employee_code'] ?? ''));
        if ($id) {
            if ($code !== '') {
                $payload['employee_code'] = $code;
            }
            $this->db->where('id', (int) $id)->update($this->p . 'kv_payroll_employees', $payload);
            return (int) $id;
        }
        $payload['employee_code'] = $code !== '' ? $code : $this->generate_employee_code();
        $payload['created_at'] = $now;
        $this->db->insert($this->p . 'kv_payroll_employees', $payload);
        return (int) $this->db->insert_id();
    }

    public function delete_payroll_employee($id)
    {
        $this->ensure_payroll_tables();
        $empId = (int) $id;
        $hasSlips = (int) $this->db->where('employee_id', $empId)->count_all_results($this->p . 'kv_payroll_slips');
        if ($hasSlips > 0) {
            $this->db->where('id', $empId)->update($this->p . 'kv_payroll_employees', [
                'is_active'  => 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            return 'deactivated';
        }
        $this->db->where('employee_id', $empId)->delete($this->p . 'kv_payroll_advances');
        $this->db->where('id', $empId)->delete($this->p . 'kv_payroll_employees');
        return 'deleted';
    }

    public function get_payroll_slips($periodYm, $filters = [])
    {
        $this->ensure_payroll_tables();
        $this->db
            ->select('s.*, e.employee_code, e.full_name, e.position, e.department, e.phone, e.bank_name, e.bank_account, e.bank_holder, e.salary_type', false)
            ->from($this->p . 'kv_payroll_slips s')
            ->join($this->p . 'kv_payroll_employees e', 'e.id = s.employee_id', 'left');

        if ($periodYm !== '' && $periodYm !== 'all') {
            if (preg_match('/^\d{4}-\d{2}$/', $periodYm)) {
                // Match both monthly (YYYY-MM) and weekly (YYYY-MM-W1..W5) slips inside the selected month
                $this->db->like('s.period_ym', $periodYm, 'after');
            } else {
                $this->db->where('s.period_ym', $periodYm);
            }
        }
        if (!empty($filters['pay_cycle']) && in_array($filters['pay_cycle'], ['monthly', 'weekly'], true)) {
            $this->db->where('s.pay_cycle', $filters['pay_cycle']);
        }
        if (!empty($filters['status'])) {
            $this->db->where('s.status', $filters['status']);
        }
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $this->db->group_start()
                ->like('s.slip_number', $q)
                ->or_like('s.period_label', $q)
                ->or_like('e.full_name', $q)
                ->or_like('e.employee_code', $q)
                ->or_like('e.position', $q)
                ->or_like('e.department', $q)
                ->or_like('s.payment_ref', $q)
                ->group_end();
        }
        return $this->db->order_by('s.period_ym', 'DESC')->order_by('e.full_name', 'ASC')->get()->result_array();
    }

    public function get_employee_advance_summary($employeeId)
    {
        $this->ensure_payroll_tables();
        $empId = (int) $employeeId;
        if ($empId <= 0) {
            return ['total_advance' => 0.0, 'total_paid' => 0.0, 'remaining_active' => 0.0, 'active_count' => 0];
        }
        $row = $this->db->select(
            "COALESCE(SUM(amount), 0) AS total_advance,
             COALESCE(SUM(paid_amount), 0) AS total_paid,
             COALESCE(SUM(CASE WHEN status = 'active' THEN remaining_amount ELSE 0 END), 0) AS remaining_active,
             SUM(CASE WHEN status = 'active' AND remaining_amount > 0 THEN 1 ELSE 0 END) AS active_count",
            false
        )->where('employee_id', $empId)->get($this->p . 'kv_payroll_advances')->row_array();

        return [
            'total_advance'    => (float) ($row['total_advance'] ?? 0),
            'total_paid'       => (float) ($row['total_paid'] ?? 0),
            'remaining_active' => (float) ($row['remaining_active'] ?? 0),
            'active_count'     => (int) ($row['active_count'] ?? 0),
        ];
    }

    public function get_payroll_slip($id)
    {
        $this->ensure_payroll_tables();
        $row = $this->db
            ->select('s.*, e.employee_code, e.full_name, e.position, e.department, e.phone, e.bank_name, e.bank_account, e.bank_holder, e.salary_type, e.join_date', false)
            ->from($this->p . 'kv_payroll_slips s')
            ->join($this->p . 'kv_payroll_employees e', 'e.id = s.employee_id', 'left')
            ->where('s.id', (int) $id)
            ->get()
            ->row_array();
        if ($row) {
            $row['kasbon_summary'] = $this->get_employee_advance_summary((int) ($row['employee_id'] ?? 0));
        }
        return $row;
    }

    public function get_payroll_slips_by_ids(array $ids)
    {
        $this->ensure_payroll_tables();
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        if (empty($cleanIds)) {
            return [];
        }
        $rows = $this->db
            ->select('s.*, e.employee_code, e.full_name, e.position, e.department, e.phone, e.bank_name, e.bank_account, e.bank_holder, e.salary_type, e.join_date', false)
            ->from($this->p . 'kv_payroll_slips s')
            ->join($this->p . 'kv_payroll_employees e', 'e.id = s.employee_id', 'left')
            ->where_in('s.id', $cleanIds)
            ->order_by('e.full_name', 'ASC')
            ->order_by('s.id', 'ASC')
            ->get()
            ->result_array();
        foreach ($rows as &$r) {
            $r['kasbon_summary'] = $this->get_employee_advance_summary((int) ($r['employee_id'] ?? 0));
        }
        unset($r);
        return $rows;
    }

    public function bulk_update_payroll_slips(array $ids, array $data)
    {
        $this->ensure_payroll_tables();
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        if (empty($cleanIds)) {
            return 0;
        }
        $parseMoney = function ($raw) {
            $s = trim((string) $raw);
            if ($s === '') return null;
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
                $s = str_replace('.', '', $s);
            }
            return (float) $s;
        };

        $newStatus   = trim((string) ($data['status'] ?? ''));
        $bonusVal    = $parseMoney($data['bonus_production'] ?? '');
        $mealVal     = $parseMoney($data['allowance_meal'] ?? '');
        $transVal    = $parseMoney($data['allowance_transport'] ?? '');
        $dedOtherVal = $parseMoney($data['deduction_other'] ?? '');
        $notesVal    = trim((string) ($data['notes'] ?? ''));
        $payMethod   = trim((string) ($data['payment_method'] ?: 'Transfer Bank'));
        $paidAt      = trim((string) ($data['paid_at'] ?: date('Y-m-d')));
        $recExp      = !empty($data['record_expense']);

        $updated = 0;
        foreach ($cleanIds as $sid) {
            $slip = $this->db->where('id', $sid)->get($this->p . 'kv_payroll_slips')->row_array();
            if (!$slip) continue;

            $upd = [];
            if ($bonusVal !== null)    $upd['bonus_production']    = $bonusVal;
            if ($mealVal !== null)     $upd['allowance_meal']      = $mealVal;
            if ($transVal !== null)    $upd['allowance_transport'] = $transVal;
            if ($dedOtherVal !== null) $upd['deduction_other']     = $dedOtherVal;
            if ($notesVal !== '')      $upd['notes']               = $notesVal;

            if (!empty($upd)) {
                $merged = array_merge($slip, $upd);
                $gross = (float) $merged['base_salary']
                    + (float) $merged['allowance_position']
                    + (float) $merged['allowance_transport']
                    + (float) $merged['allowance_meal']
                    + (float) $merged['overtime_pay']
                    + (float) $merged['bonus_production']
                    + (float) $merged['other_allowance'];
                $ded = (float) $merged['deduction_absent']
                    + (float) $merged['deduction_advance']
                    + (float) $merged['deduction_bpjs_kes']
                    + (float) $merged['deduction_bpjs_tk']
                    + (float) $merged['deduction_tax']
                    + (float) $merged['deduction_other'];
                $upd['gross_salary']     = $gross;
                $upd['total_deductions'] = $ded;
                $upd['net_salary']       = max(0.0, $gross - $ded);
                $upd['updated_at']       = date('Y-m-d H:i:s');
                $this->db->where('id', $sid)->update($this->p . 'kv_payroll_slips', $upd);
            }

            if ($newStatus === 'paid' && ($slip['status'] ?? '') !== 'paid') {
                $this->mark_payroll_slip_paid($sid, $payMethod, '', $paidAt, $recExp);
            } elseif (in_array($newStatus, ['draft', 'approved'], true) && ($slip['status'] ?? '') !== $newStatus) {
                $this->db->where('id', $sid)->update($this->p . 'kv_payroll_slips', [
                    'status'     => $newStatus,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
            $updated++;
        }
        return $updated;
    }

    public function bulk_delete_payroll_slips(array $ids)
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        $deleted = 0;
        foreach ($cleanIds as $sid) {
            if ($this->delete_payroll_slip($sid)) {
                $deleted++;
            }
        }
        return $deleted;
    }

    public function get_payroll_employees_by_ids(array $ids)
    {
        $this->ensure_payroll_tables();
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        if (empty($cleanIds)) {
            return [];
        }
        return $this->db
            ->select("e.*, COALESCE((SELECT SUM(a.remaining_amount) FROM {$this->p}kv_payroll_advances a WHERE a.employee_id = e.id AND a.status = 'active'), 0) AS active_advance", false)
            ->from($this->p . 'kv_payroll_employees e')
            ->where_in('e.id', $cleanIds)
            ->order_by('e.full_name', 'ASC')
            ->get()
            ->result_array();
    }

    public function bulk_update_payroll_employees(array $ids, array $data)
    {
        $this->ensure_payroll_tables();
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        if (empty($cleanIds)) {
            return 0;
        }
        $parseMoney = function ($raw) {
            $s = trim((string) $raw);
            if ($s === '') return null;
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
                $s = str_replace('.', '', $s);
            }
            return (float) $s;
        };

        $upd = [];
        if (isset($data['is_active']) && $data['is_active'] !== '') {
            $upd['is_active'] = ((int) $data['is_active'] === 1) ? 1 : 0;
        }
        if (!empty($data['salary_type'])) {
            $upd['salary_type'] = trim((string) $data['salary_type']);
        }
        if (trim((string) ($data['department'] ?? '')) !== '') {
            $upd['department'] = trim((string) $data['department']);
        }
        foreach (['base_salary', 'allowance_position', 'allowance_transport', 'allowance_meal', 'overtime_rate'] as $mk) {
            $v = $parseMoney($data[$mk] ?? '');
            if ($v !== null) {
                $upd[$mk] = $v;
            }
        }
        if (empty($upd)) {
            return 0;
        }
        $upd['updated_at'] = date('Y-m-d H:i:s');
        $this->db->where_in('id', $cleanIds)->update($this->p . 'kv_payroll_employees', $upd);
        return count($cleanIds);
    }

    public function bulk_delete_payroll_employees(array $ids)
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        $cnt = 0;
        foreach ($cleanIds as $eid) {
            if ($this->delete_payroll_employee($eid)) {
                $cnt++;
            }
        }
        return $cnt;
    }

    public function get_payroll_advances_by_ids(array $ids)
    {
        $this->ensure_payroll_tables();
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        if (empty($cleanIds)) {
            return [];
        }
        return $this->db
            ->select('a.*, e.employee_code, e.full_name, e.position, e.department', false)
            ->from($this->p . 'kv_payroll_advances a')
            ->join($this->p . 'kv_payroll_employees e', 'e.id = a.employee_id', 'left')
            ->where_in('a.id', $cleanIds)
            ->order_by('a.advance_date', 'DESC')
            ->order_by('a.id', 'DESC')
            ->get()
            ->result_array();
    }

    public function bulk_update_payroll_advances(array $ids, array $data)
    {
        $this->ensure_payroll_tables();
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        if (empty($cleanIds)) {
            return 0;
        }
        $rawPay = trim((string) ($data['pay_installment'] ?? ''));
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawPay)) {
            $rawPay = str_replace('.', '', $rawPay);
        }
        $payAdd    = $rawPay !== '' ? max(0.0, (float) $rawPay) : 0.0;
        $newStatus = trim((string) ($data['status'] ?? ''));
        $newNotes  = trim((string) ($data['notes'] ?? ''));

        $updated = 0;
        foreach ($cleanIds as $aid) {
            $row = $this->db->where('id', $aid)->get($this->p . 'kv_payroll_advances')->row_array();
            if (!$row) continue;

            $amt  = (float) $row['amount'];
            $paid = (float) $row['paid_amount'];
            $rem  = (float) $row['remaining_amount'];
            $st   = (string) $row['status'];

            if ($payAdd > 0 && $rem > 0) {
                $add = min($rem, $payAdd);
                $paid += $add;
                $rem  = max(0.0, $amt - $paid);
                if ($rem <= 0.0) {
                    $st = 'settled';
                }
            }
            if ($newStatus === 'settled') {
                $paid = $amt;
                $rem  = 0.0;
                $st   = 'settled';
            } elseif ($newStatus === 'active') {
                $st = 'active';
                if ($rem <= 0.0 && $amt > 0) {
                    $rem = max(0.0, $amt - $paid);
                }
            }

            $upd = [
                'paid_amount'      => $paid,
                'remaining_amount' => $rem,
                'status'           => $st,
                'updated_at'       => date('Y-m-d H:i:s'),
            ];
            if ($newNotes !== '') {
                $upd['notes'] = $newNotes;
            }
            $this->db->where('id', $aid)->update($this->p . 'kv_payroll_advances', $upd);
            $updated++;
        }
        return $updated;
    }

    public function bulk_delete_payroll_advances(array $ids)
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        $cnt = 0;
        foreach ($cleanIds as $aid) {
            if ($this->delete_payroll_advance($aid)) {
                $cnt++;
            }
        }
        return $cnt;
    }

    public function save_payroll_slip($data, $id = null)
    {
        $this->ensure_payroll_tables();
        $now = date('Y-m-d H:i:s');
        $empId = (int) ($data['employee_id'] ?? 0);
        $emp = $this->get_payroll_employee($empId);
        if (!$emp) {
            return ['error' => 'Karyawan tidak ditemukan.'];
        }

        $payCycle = in_array(($data['pay_cycle'] ?? 'monthly'), ['monthly', 'weekly'], true)
            ? $data['pay_cycle'] : 'monthly';
        $rawYm = trim((string) ($data['period_ym'] ?? date('Y-m')));
        if (preg_match('/^(\d{4}-\d{2})/', $rawYm, $ymMatch)) {
            $baseMonth = $ymMatch[1];
        } else {
            $baseMonth = date('Y-m');
        }

        $periodStart = !empty($data['period_start']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $data['period_start'])
            ? $data['period_start'] : null;
        $periodEnd = !empty($data['period_end']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $data['period_end'])
            ? $data['period_end'] : null;

        if ($payCycle === 'weekly') {
            $weekNo = max(1, min(5, (int) ($data['week_no'] ?? 1)));
            if (preg_match('/-W([1-5])$/', $rawYm, $wm) && empty($data['week_no'])) {
                $weekNo = (int) $wm[1];
            }
            $periodYm = $baseMonth . '-W' . $weekNo;
            $wk = kv_week_date_range($baseMonth, $weekNo);
            $periodStart = $periodStart ?: $wk['start'];
            $periodEnd   = $periodEnd ?: $wk['end'];
            $periodLabel = trim((string) ($data['period_label'] ?? '')) ?: ('Minggu ' . $weekNo . ' (' . date('d/m', strtotime($periodStart)) . ' s/d ' . date('d/m/Y', strtotime($periodEnd)) . ')');
            $defaultWorkDays = 6;
        } else {
            $periodYm = $baseMonth;
            $periodStart = $periodStart ?: ($baseMonth . '-01');
            $periodEnd   = $periodEnd ?: date('Y-m-t', strtotime($baseMonth . '-01'));
            $periodLabel = trim((string) ($data['period_label'] ?? '')) ?: date('F Y', strtotime($baseMonth . '-01'));
            $defaultWorkDays = 26;
        }

        if (!$id) {
            $dup = $this->db->get_where($this->p . 'kv_payroll_slips', [
                'employee_id' => $empId,
                'period_ym'   => $periodYm,
            ])->row_array();
            if ($dup) {
                $id = (int) $dup['id'];
            }
        }

        $workDays     = max(0, (int) ($data['work_days'] ?? $defaultWorkDays));
        $absentDays   = max(0, (int) ($data['absent_days'] ?? 0));
        $sickDays     = max(0, (int) ($data['sick_days'] ?? 0));
        $leaveDays    = max(0, (int) ($data['leave_days'] ?? 0));
        $lateCount    = max(0, (int) ($data['late_count'] ?? 0));
        $otHours      = max(0, (float) ($data['overtime_hours'] ?? 0));
        $otRate       = isset($data['overtime_rate']) && $data['overtime_rate'] !== '' ? max(0, (float) $data['overtime_rate']) : (float) $emp['overtime_rate'];

        $baseInput    = isset($data['base_salary']) && $data['base_salary'] !== '' ? max(0, (float) $data['base_salary']) : (float) $emp['base_salary'];
        $baseComputed = ($emp['salary_type'] === 'daily' && empty($data['manual_base_override']))
            ? $baseInput * $workDays
            : $baseInput;

        $allowPos     = max(0, (float) ($data['allowance_position'] ?? $emp['allowance_position']));
        $allowTrans   = max(0, (float) ($data['allowance_transport'] ?? $emp['allowance_transport']));
        $allowMeal    = max(0, (float) ($data['allowance_meal'] ?? $emp['allowance_meal']));
        $otPay        = isset($data['overtime_pay']) && $data['overtime_pay'] !== '' ? max(0, (float) $data['overtime_pay']) : round($otHours * $otRate, 2);
        $bonusProd    = max(0, (float) ($data['bonus_production'] ?? 0));
        $otherAllow   = max(0, (float) ($data['other_allowance'] ?? 0));

        $gross = round($baseComputed + $allowPos + $allowTrans + $allowMeal + $otPay + $bonusProd + $otherAllow, 2);

        $dedAbsent    = max(0, (float) ($data['deduction_absent'] ?? 0));
        $dedBpjsKes   = max(0, (float) ($data['deduction_bpjs_kes'] ?? $emp['bpjs_kesehatan']));
        $dedBpjsTk    = max(0, (float) ($data['deduction_bpjs_tk'] ?? $emp['bpjs_tk']));
        $dedTax       = max(0, (float) ($data['deduction_tax'] ?? 0));
        $dedAdvance   = max(0, (float) ($data['deduction_advance'] ?? 0));
        $dedOther     = max(0, (float) ($data['deduction_other'] ?? 0));

        $totalDed = round($dedAbsent + $dedBpjsKes + $dedBpjsTk + $dedTax + $dedAdvance + $dedOther, 2);
        $net = round(max(0, $gross - $totalDed), 2);

        $status = in_array(($data['status'] ?? 'draft'), ['draft', 'approved', 'paid'], true)
            ? $data['status'] : 'draft';

        $payload = [
            'employee_id'         => $empId,
            'period_ym'           => $periodYm,
            'pay_cycle'           => $payCycle,
            'period_label'        => $periodLabel,
            'period_start'        => $periodStart,
            'period_end'          => $periodEnd,
            'work_days'           => $workDays,
            'absent_days'         => $absentDays,
            'sick_days'           => $sickDays,
            'leave_days'          => $leaveDays,
            'late_count'          => $lateCount,
            'overtime_hours'      => $otHours,
            'overtime_rate'       => $otRate,
            'base_salary'         => $baseComputed,
            'allowance_position'  => $allowPos,
            'allowance_transport' => $allowTrans,
            'allowance_meal'      => $allowMeal,
            'overtime_pay'        => $otPay,
            'bonus_production'    => $bonusProd,
            'other_allowance'     => $otherAllow,
            'gross_salary'        => $gross,
            'deduction_absent'    => $dedAbsent,
            'deduction_bpjs_kes'  => $dedBpjsKes,
            'deduction_bpjs_tk'   => $dedBpjsTk,
            'deduction_tax'       => $dedTax,
            'deduction_advance'   => $dedAdvance,
            'deduction_other'     => $dedOther,
            'total_deductions'    => $totalDed,
            'net_salary'          => $net,
            'status'              => $status,
            'notes'               => trim((string) ($data['notes'] ?? '')),
            'updated_at'          => $now,
        ];

        if ($id) {
            $this->db->where('id', (int) $id)->update($this->p . 'kv_payroll_slips', $payload);
            return ['id' => (int) $id];
        }

        $payload['slip_number'] = $this->generate_slip_number($periodYm);
        $payload['created_by']  = get_staff_user_id() ?: null;
        $payload['created_at']  = $now;
        $this->db->insert($this->p . 'kv_payroll_slips', $payload);
        return ['id' => (int) $this->db->insert_id()];
    }

    public function generate_payroll_for_period($periodYm, $payCycle = 'monthly', $weekNo = 1, $includeAll = false)
    {
        $this->ensure_payroll_tables();
        $payCycle = in_array($payCycle, ['monthly', 'weekly'], true) ? $payCycle : 'monthly';
        if (!preg_match('/^\d{4}-\d{2}$/', (string) $periodYm)) {
            $periodYm = date('Y-m');
        }
        $weekNo = max(1, min(5, (int) $weekNo));
        $targetPeriodKey = ($payCycle === 'weekly') ? ($periodYm . '-W' . $weekNo) : $periodYm;
        $wkRange = ($payCycle === 'weekly') ? kv_week_date_range($periodYm, $weekNo) : null;

        $employees = $this->get_payroll_employees('', true);
        $created = 0;
        $skipped = 0;
        foreach ($employees as $emp) {
            // Unless includeAll is checked, match cycle cleanly: weekly generates weekly/daily/piecework; monthly generates monthly/daily/piecework
            if (!$includeAll) {
                if ($payCycle === 'weekly' && $emp['salary_type'] === 'monthly') {
                    continue;
                }
                if ($payCycle === 'monthly' && $emp['salary_type'] === 'weekly') {
                    continue;
                }
            }
            $exists = $this->db->get_where($this->p . 'kv_payroll_slips', [
                'employee_id' => (int) $emp['id'],
                'period_ym'   => $targetPeriodKey,
            ])->row();
            if ($exists) {
                $skipped++;
                continue;
            }
            $defaultDays = ($payCycle === 'weekly') ? 6 : 26;
            if ($emp['salary_type'] === 'daily') {
                $baseVal = (float) $emp['base_salary'] * $defaultDays;
            } elseif ($payCycle === 'weekly' && $emp['salary_type'] === 'monthly') {
                $baseVal = round((float) $emp['base_salary'] / 4, 0);
            } else {
                $baseVal = (float) $emp['base_salary'];
            }
            $scale = ($payCycle === 'weekly' && $emp['salary_type'] === 'monthly') ? 0.25 : 1.0;

            $this->save_payroll_slip([
                'employee_id'          => (int) $emp['id'],
                'period_ym'            => $periodYm,
                'pay_cycle'            => $payCycle,
                'week_no'              => $weekNo,
                'period_start'         => $wkRange ? $wkRange['start'] : null,
                'period_end'           => $wkRange ? $wkRange['end'] : null,
                'work_days'            => $defaultDays,
                'base_salary'          => $baseVal,
                'manual_base_override' => 1,
                'allowance_position'   => round((float) $emp['allowance_position'] * $scale, 0),
                'allowance_transport'  => round((float) $emp['allowance_transport'] * $scale, 0),
                'allowance_meal'       => round((float) $emp['allowance_meal'] * $scale, 0),
                'overtime_rate'        => (float) $emp['overtime_rate'],
                'deduction_bpjs_kes'   => round((float) $emp['bpjs_kesehatan'] * $scale, 0),
                'deduction_bpjs_tk'    => round((float) $emp['bpjs_tk'] * $scale, 0),
                'deduction_advance'    => 0,
                'status'               => 'draft',
            ]);
            $created++;
        }
        return ['created' => $created, 'skipped' => $skipped, 'period_key' => $targetPeriodKey];
    }

    public function mark_payroll_slip_paid($id, $paymentMethod, $paymentRef, $paidAt, $recordExpense = true)
    {
        $this->ensure_payroll_tables();
        $slip = $this->get_payroll_slip((int) $id);
        if (!$slip) {
            return false;
        }
        $wasPaid = ($slip['status'] === 'paid');
        $paidDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $paidAt) ? $paidAt : date('Y-m-d');
        $expenseId = !empty($slip['expense_id']) ? (int) $slip['expense_id'] : null;

        // Deduct active kasbon FIFO if first time marking paid
        if (!$wasPaid && (float) $slip['deduction_advance'] > 0) {
            $toDeduct = (float) $slip['deduction_advance'];
            $advs = $this->db
                ->where('employee_id', (int) $slip['employee_id'])
                ->where('status', 'active')
                ->order_by('advance_date', 'ASC')
                ->order_by('id', 'ASC')
                ->get($this->p . 'kv_payroll_advances')
                ->result_array();
            foreach ($advs as $a) {
                if ($toDeduct <= 0) {
                    break;
                }
                $rem = (float) $a['remaining_amount'];
                $apply = min($rem, $toDeduct);
                $newPaid = round((float) $a['paid_amount'] + $apply, 2);
                $newRem  = round(max(0, (float) $a['amount'] - $newPaid), 2);
                $this->db->where('id', (int) $a['id'])->update($this->p . 'kv_payroll_advances', [
                    'paid_amount'      => $newPaid,
                    'remaining_amount' => $newRem,
                    'status'           => $newRem <= 0 ? 'settled' : 'active',
                    'updated_at'       => date('Y-m-d H:i:s'),
                ]);
                $toDeduct = round($toDeduct - $apply, 2);
            }
        }

        // Optionally record into Perfex Expenses so Financial Reports stay synced
        if ($recordExpense && !$expenseId && (float) $slip['net_salary'] > 0) {
            $cat = $this->db->like('name', 'Gaji', 'after')->get($this->p . 'expenses_categories')->row();
            if (!$cat) {
                $this->db->insert($this->p . 'expenses_categories', [
                    'name'        => 'Gaji & Upah Produksi',
                    'description' => 'Gaji karyawan, lembur, dan borongan workshop',
                ]);
                $catId = (int) $this->db->insert_id();
            } else {
                $catId = (int) $cat->id;
            }
            $curr = $this->db->where('isdefault', 1)->get($this->p . 'currencies')->row();
            $currId = $curr ? (int) $curr->id : 1;
            $this->db->insert($this->p . 'expenses', [
                'category'     => $catId,
                'currency'     => $currId,
                'amount'       => (float) $slip['net_salary'],
                'reference_no' => $paymentRef ?: $slip['slip_number'],
                'note'         => 'Pembayaran Gaji ' . $slip['full_name'] . ' Periode ' . $slip['period_ym'] . ' (' . $slip['slip_number'] . ')',
                'expense_name' => 'Gaji ' . $slip['full_name'] . ' (' . $slip['period_ym'] . ')',
                'date'         => $paidDate,
                'dateadded'    => date('Y-m-d H:i:s'),
                'addedfrom'    => get_staff_user_id() ?: 1,
            ]);
            $expenseId = (int) $this->db->insert_id();
        }

        $this->db->where('id', (int) $id)->update($this->p . 'kv_payroll_slips', [
            'status'         => 'paid',
            'paid_at'        => $paidDate,
            'payment_method' => trim((string) $paymentMethod),
            'payment_ref'    => trim((string) $paymentRef),
            'expense_id'     => $expenseId,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        return true;
    }

    public function delete_payroll_slip($id)
    {
        $this->ensure_payroll_tables();
        return $this->db->where('id', (int) $id)->delete($this->p . 'kv_payroll_slips');
    }

    public function get_payroll_advances($q = '', $status = '')
    {
        $this->ensure_payroll_tables();
        $this->db
            ->select('a.*, e.employee_code, e.full_name, e.position, e.phone', false)
            ->from($this->p . 'kv_payroll_advances a')
            ->join($this->p . 'kv_payroll_employees e', 'e.id = a.employee_id', 'left');

        if ($status !== '') {
            $this->db->where('a.status', $status);
        }
        $q = trim((string) $q);
        if ($q !== '') {
            $this->db->group_start()
                ->like('e.full_name', $q)
                ->or_like('e.employee_code', $q)
                ->or_like('a.reason', $q)
                ->or_like('a.notes', $q)
                ->group_end();
        }
        return $this->db->order_by('FIELD(a.status, "active", "settled")', '', false)->order_by('a.advance_date', 'DESC')->order_by('a.id', 'DESC')->get()->result_array();
    }

    public function save_payroll_advance($data, $id = null)
    {
        $this->ensure_payroll_tables();
        $now = date('Y-m-d H:i:s');
        $amount = max(0, (float) ($data['amount'] ?? 0));
        $paid   = max(0, (float) ($data['paid_amount'] ?? 0));
        $rem    = round(max(0, $amount - $paid), 2);
        $status = $rem <= 0 && $amount > 0 ? 'settled' : 'active';
        $payload = [
            'employee_id'      => (int) ($data['employee_id'] ?? 0),
            'advance_date'     => !empty($data['advance_date']) ? $data['advance_date'] : date('Y-m-d'),
            'amount'           => $amount,
            'paid_amount'      => $paid,
            'remaining_amount' => $rem,
            'reason'           => trim((string) ($data['reason'] ?? '')),
            'status'           => $status,
            'notes'            => trim((string) ($data['notes'] ?? '')),
            'updated_at'       => $now,
        ];
        if ($id) {
            $this->db->where('id', (int) $id)->update($this->p . 'kv_payroll_advances', $payload);
            return (int) $id;
        }
        $payload['created_by'] = get_staff_user_id() ?: null;
        $payload['created_at'] = $now;
        $this->db->insert($this->p . 'kv_payroll_advances', $payload);
        return (int) $this->db->insert_id();
    }

    public function settle_payroll_advance($id, $payAmount)
    {
        $this->ensure_payroll_tables();
        $row = $this->db->get_where($this->p . 'kv_payroll_advances', ['id' => (int) $id])->row_array();
        if (!$row) {
            return false;
        }
        $add = max(0, (float) $payAmount);
        $newPaid = round(min((float) $row['amount'], (float) $row['paid_amount'] + $add), 2);
        $newRem  = round(max(0, (float) $row['amount'] - $newPaid), 2);
        $this->db->where('id', (int) $id)->update($this->p . 'kv_payroll_advances', [
            'paid_amount'      => $newPaid,
            'remaining_amount' => $newRem,
            'status'           => $newRem <= 0 ? 'settled' : 'active',
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
        return true;
    }

    public function delete_payroll_advance($id)
    {
        $this->ensure_payroll_tables();
        return $this->db->where('id', (int) $id)->delete($this->p . 'kv_payroll_advances');
    }

    public function get_payroll_summary($periodYm, $payCycle = '')
    {
        $this->ensure_payroll_tables();
        $slips = $this->get_payroll_slips($periodYm, ['pay_cycle' => $payCycle]);
        $totalNet = 0.0;
        $paidTotal = 0.0;
        $unpaidTotal = 0.0;
        $paidCount = 0;
        $unpaidCount = 0;
        foreach ($slips as $s) {
            $net = (float) $s['net_salary'];
            $totalNet += $net;
            if ($s['status'] === 'paid') {
                $paidTotal += $net;
                $paidCount++;
            } else {
                $unpaidTotal += $net;
                $unpaidCount++;
            }
        }
        $advRow = $this->db
            ->select('COUNT(*) AS cnt, COALESCE(SUM(remaining_amount), 0) AS total_rem', false)
            ->where('status', 'active')
            ->get($this->p . 'kv_payroll_advances')
            ->row();
        $empActive = (int) $this->db->where('is_active', 1)->count_all_results($this->p . 'kv_payroll_employees');

        return [
            'slip_count'        => count($slips),
            'total_net'         => $totalNet,
            'paid_total'        => $paidTotal,
            'paid_count'        => $paidCount,
            'unpaid_total'      => $unpaidTotal,
            'unpaid_count'      => $unpaidCount,
            'active_employees'  => $empActive,
            'advance_count'     => $advRow ? (int) $advRow->cnt : 0,
            'advance_remaining' => $advRow ? (float) $advRow->total_rem : 0.0,
        ];
    }
}
