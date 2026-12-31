<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Authentication extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        hooks()->do_action('clients_authentication_constructor', $this);
    }

    public function index()
    {
        $this->login();
    }

    // Added for backward compatibilies
    public function admin()
    {
        redirect(admin_url('authentication'));
    }

    public function login()
    {
        if (is_client_logged_in()) {
            redirect(site_url());
        }

        $this->form_validation->set_rules('password', _l('clients_login_password'), 'required');
        $this->form_validation->set_rules('email', _l('clients_login_email'), 'trim|required|valid_email');

        if (show_recaptcha_in_customers_area()) {
            $this->form_validation->set_rules('g-recaptcha-response', 'Captcha', 'callback_recaptcha');
        }
        if ($this->form_validation->run() !== false) {
            $this->load->model('Authentication_model');

            $success = $this->Authentication_model->login(
                $this->input->post('email'),
                $this->input->post('password', false),
                $this->input->post('remember'),
                false
            );

            if (is_array($success) && isset($success['memberinactive'])) {
                set_alert('danger', _l('inactive_account'));
                redirect(site_url('authentication/login'));
            } elseif ($success == false) {
                set_alert('danger', _l('client_invalid_username_or_password'));
                redirect(site_url('authentication/login'));
            }

            if ($this->input->post('language') && $this->input->post('language') != '') {
                set_contact_language($this->input->post('language'));
            }

            $this->load->model('announcements_model');
            $this->announcements_model->set_announcements_as_read_except_last_one(get_contact_user_id());

            hooks()->do_action('after_contact_login');

            maybe_redirect_to_previous_url();
            redirect(site_url());
        }
        if (get_option('allow_registration') == 1) {
            $data['title'] = _l('clients_login_heading_register');
        } else {
            $data['title'] = _l('clients_login_heading_no_register');
        }
        $data['bodyclass'] = 'customers_login';

        $this->data($data);
        $this->view('login');
        $this->layout();
    }

    /**
     * Public AJAX endpoint for clients to check order progress using Phone / Invoice / SPK number.
     */
    public function track_order()
    {
        header('Content-Type: application/json; charset=utf-8');

        $rawQ = trim((string) ($this->input->get_post('q') ?? ''));
        if (mb_strlen($rawQ) > 60) {
            $rawQ = mb_substr($rawQ, 0, 60);
        }
        $compactQ = preg_replace('/\s+/', '', $rawQ);
        if (mb_strlen($compactQ) < 4) {
            echo json_encode([
                'success' => false,
                'message' => 'Masukkan minimal 4 karakter (No. HP / WA, No. Invoice, atau No. SPK).',
                'orders'  => [],
            ]);
            return;
        }

        // Lightweight session rate-limit (max 35 lookups per 60 seconds)
        $nowTs = time();
        $rl = (array) ($this->session->userdata('kv_track_rl') ?: []);
        $rl = array_values(array_filter($rl, function ($ts) use ($nowTs) {
            return ($nowTs - (int) $ts) < 60;
        }));
        if (count($rl) >= 35) {
            echo json_encode([
                'success' => false,
                'message' => 'Terlalu banyak permintaan pencarian dalam 1 menit. Silakan tunggu sebentar lalu coba lagi.',
                'orders'  => [],
            ]);
            return;
        }
        $rl[] = $nowTs;
        $this->session->set_userdata('kv_track_rl', $rl);

        $p = db_prefix();
        $this->load->helper('kv_suite/kv_suite');
        $stagesMap   = function_exists('kv_production_stages') ? kv_production_stages() : [];
        $shipStatMap = function_exists('kv_shipment_statuses') ? kv_shipment_statuses() : [];

        $matchedInvoiceIds = [];
        $standaloneSpks    = [];
        $matchedBy         = [];

        $upperQ = strtoupper($rawQ);
        $digitsOnly = preg_replace('/[^0-9]/', '', $rawQ);

        // 1. Match by No. SPK (tblkv_production_orders)
        if ($this->db->table_exists($p . 'kv_production_orders')) {
            $escSpk = $this->db->escape_like_str($rawQ);
            $spkRows = $this->db
                ->select('id, invoice_id, spk_number')
                ->from($p . 'kv_production_orders')
                ->where("UPPER(spk_number) LIKE '%" . strtoupper($escSpk) . "%'", null, false)
                ->order_by('id', 'DESC')
                ->limit(10)
                ->get()
                ->result_array();
            foreach ($spkRows as $sr) {
                $matchedBy['spk'] = true;
                if (!empty($sr['invoice_id'])) {
                    $matchedInvoiceIds[(int) $sr['invoice_id']] = (int) $sr['invoice_id'];
                } else {
                    $standaloneSpks[(int) $sr['id']] = (int) $sr['id'];
                }
            }
        }

        // 2. Match by No. Invoice (supports INV-68176, INV-068176, INV-68176/12/2026, 68176)
        $invDigits = '';
        $strippedInvQ = preg_replace('#/\d{1,2}/\d{2,4}$#', '', $upperQ);
        $strippedDigits = preg_replace('/[^0-9]/', '', $strippedInvQ);
        if (strpos($upperQ, 'INV') !== false || (strlen($strippedDigits) >= 3 && strlen($strippedDigits) <= 8 && !preg_match('/^(08|628)/', $strippedDigits))) {
            $invDigits = ltrim($strippedDigits, '0');
        }
        if ($invDigits !== '' && ctype_digit($invDigits)) {
            $escFull = $this->db->escape_like_str($strippedInvQ);
            $invRows = $this->db
                ->select('id')
                ->from($p . 'invoices')
                ->group_start()
                    ->where('number', (int) $invDigits)
                    ->or_where("UPPER(CONCAT(COALESCE(prefix,''), number)) LIKE '%" . $escFull . "%'", null, false)
                    ->or_where("UPPER(CONCAT(COALESCE(prefix,''), LPAD(number, 6, '0'))) LIKE '%" . $escFull . "%'", null, false)
                ->group_end()
                ->order_by('id', 'DESC')
                ->limit(10)
                ->get()
                ->result_array();
            foreach ($invRows as $ir) {
                $matchedBy['invoice'] = true;
                $matchedInvoiceIds[(int) $ir['id']] = (int) $ir['id'];
            }
        }

        // 2b. Match by No. Resi Pengiriman (tblkv_shipments.tracking_number)
        if ($this->db->table_exists($p . 'kv_shipments') && strlen($compactQ) >= 6) {
            $escResi = $this->db->escape_like_str(strtoupper($compactQ));
            $resiRows = $this->db
                ->select('invoice_id, production_id')
                ->from($p . 'kv_shipments')
                ->where("UPPER(REPLACE(COALESCE(tracking_number,''), ' ', '')) LIKE '%" . $escResi . "%'", null, false)
                ->order_by('id', 'DESC')
                ->limit(10)
                ->get()
                ->result_array();
            foreach ($resiRows as $rr) {
                $matchedBy['resi'] = true;
                if (!empty($rr['invoice_id'])) {
                    $matchedInvoiceIds[(int) $rr['invoice_id']] = (int) $rr['invoice_id'];
                } elseif (!empty($rr['production_id'])) {
                    $standaloneSpks[(int) $rr['production_id']] = (int) $rr['production_id'];
                }
            }
        }

        // 3. Match by No. HP / WhatsApp (normalized Indonesian digits)
        if (strlen($digitsOnly) >= 8) {
            $phoneCore = $digitsOnly;
            if (strpos($phoneCore, '62') === 0) {
                $phoneCore = substr($phoneCore, 2);
            } elseif (strpos($phoneCore, '0') === 0) {
                $phoneCore = substr($phoneCore, 1);
            }
            if (strlen($phoneCore) >= 7) {
                $escPhone = $this->db->escape_like_str($phoneCore);
                $clientIds = [];

                $cRows = $this->db
                    ->select('userid')
                    ->from($p . 'clients')
                    ->where("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phonenumber,''),' ',''),'-',''),'+',''),'.',''),'(',''),')','') LIKE '%" . $escPhone . "'", null, false)
                    ->limit(15)
                    ->get()
                    ->result_array();
                foreach ($cRows as $cr) {
                    $clientIds[(int) $cr['userid']] = (int) $cr['userid'];
                }

                $ctRows = $this->db
                    ->select('userid')
                    ->from($p . 'contacts')
                    ->where("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(phonenumber,''),' ',''),'-',''),'+',''),'.',''),'(',''),')','') LIKE '%" . $escPhone . "'", null, false)
                    ->limit(15)
                    ->get()
                    ->result_array();
                foreach ($ctRows as $ctr) {
                    $clientIds[(int) $ctr['userid']] = (int) $ctr['userid'];
                }

                if (!empty($clientIds)) {
                    $matchedBy['phone'] = true;
                    $cInvs = $this->db
                        ->select('id')
                        ->from($p . 'invoices')
                        ->where_in('clientid', array_values($clientIds))
                        ->order_by('id', 'DESC')
                        ->limit(10)
                        ->get()
                        ->result_array();
                    foreach ($cInvs as $ci) {
                        $matchedInvoiceIds[(int) $ci['id']] = (int) $ci['id'];
                    }

                    if ($this->db->table_exists($p . 'kv_production_orders')) {
                        $cSpks = $this->db
                            ->select('id, invoice_id')
                            ->from($p . 'kv_production_orders')
                            ->where_in('client_id', array_values($clientIds))
                            ->order_by('id', 'DESC')
                            ->limit(10)
                            ->get()
                            ->result_array();
                        foreach ($cSpks as $cs) {
                            if (!empty($cs['invoice_id'])) {
                                $matchedInvoiceIds[(int) $cs['invoice_id']] = (int) $cs['invoice_id'];
                            } else {
                                $standaloneSpks[(int) $cs['id']] = (int) $cs['id'];
                            }
                        }
                    }
                }

                if ($this->db->table_exists($p . 'kv_shipments')) {
                    $shRows = $this->db
                        ->select('invoice_id, production_id')
                        ->from($p . 'kv_shipments')
                        ->where("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(recipient_phone,''),' ',''),'-',''),'+',''),'.',''),'(',''),')','') LIKE '%" . $escPhone . "'", null, false)
                        ->order_by('id', 'DESC')
                        ->limit(10)
                        ->get()
                        ->result_array();
                    foreach ($shRows as $shr) {
                        $matchedBy['phone'] = true;
                        if (!empty($shr['invoice_id'])) {
                            $matchedInvoiceIds[(int) $shr['invoice_id']] = (int) $shr['invoice_id'];
                        } elseif (!empty($shr['production_id'])) {
                            $standaloneSpks[(int) $shr['production_id']] = (int) $shr['production_id'];
                        }
                    }
                }
            }
        }

        $orders = [];

        // Build progress payloads for matched invoices
        if (!empty($matchedInvoiceIds)) {
            $invIds = array_slice(array_values($matchedInvoiceIds), 0, 10);
            $invoices = $this->db
                ->select('i.id, i.prefix, i.number, i.number_format, i.date, i.duedate, i.total, i.status, i.clientid, c.company AS client_name, cur.name AS currency_name', false)
                ->from($p . 'invoices i')
                ->join($p . 'clients c', 'c.userid = i.clientid', 'left')
                ->join($p . 'currencies cur', 'cur.id = i.currency', 'left')
                ->where_in('i.id', $invIds)
                ->order_by('i.id', 'DESC')
                ->get()
                ->result_array();

            foreach ($invoices as $inv) {
                $orders[] = $this->_build_public_order_progress($inv, null, $stagesMap, $shipStatMap);
            }
        }

        // Build progress payloads for standalone SPKs (without linked invoice)
        if (!empty($standaloneSpks) && $this->db->table_exists($p . 'kv_production_orders')) {
            $spkIds = array_slice(array_values($standaloneSpks), 0, 10);
            $spks = $this->db
                ->select('p.*, c.company AS client_name', false)
                ->from($p . 'kv_production_orders p')
                ->join($p . 'clients c', 'c.userid = p.client_id', 'left')
                ->where_in('p.id', $spkIds)
                ->order_by('p.id', 'DESC')
                ->get()
                ->result_array();

            foreach ($spks as $spk) {
                $orders[] = $this->_build_public_order_progress(null, $spk, $stagesMap, $shipStatMap);
            }
        }

        if (empty($orders)) {
            echo json_encode([
                'success' => true,
                'found'   => 0,
                'message' => 'Pesanan tidak ditemukan untuk kata kunci "' . html_escape($rawQ) . '". Periksa kembali No. HP, No. Invoice, atau No. SPK Anda.',
                'orders'  => [],
            ]);
            return;
        }

        echo json_encode([
            'success' => true,
            'found'   => count($orders),
            'matched' => array_keys($matchedBy),
            'orders'  => $orders,
        ]);
    }

    /**
     * Public/Client endpoint to upload transfer proof (DP / Pelunasan) for Admin verification.
     */
    public function upload_payment_proof()
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!$this->input->post()) {
            echo json_encode(['success' => false, 'message' => 'Metode tidak valid.']);
            return;
        }
        $invId  = (int) $this->input->post('invoice_id');
        $invNo  = trim((string) $this->input->post('invoice_number'));
        $sender = trim((string) $this->input->post('sender_name'));
        $bank   = trim((string) $this->input->post('bank_name'));
        $amount = (float) preg_replace('/[^0-9.]/', '', (string) $this->input->post('amount'));
        $notes  = trim((string) $this->input->post('notes'));

        if ($invId <= 0 || $sender === '' || $amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'Nama pengirim dan nominal transfer wajib diisi.']);
            return;
        }

        $inv = $this->db->select('id, clientid')->where('id', $invId)->get(db_prefix() . 'invoices')->row_array();
        if (!$inv) {
            echo json_encode(['success' => false, 'message' => 'Invoice tidak ditemukan.']);
            return;
        }

        $proofFile = '';
        if (!empty($_FILES['proof_file']['name']) && is_uploaded_file($_FILES['proof_file']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['proof_file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'], true)) {
                echo json_encode(['success' => false, 'message' => 'Format bukti harus JPG, PNG, WEBP, atau PDF.']);
                return;
            }
            if ((int) $_FILES['proof_file']['size'] > 5 * 1024 * 1024) {
                echo json_encode(['success' => false, 'message' => 'Ukuran file maksimal 5 MB.']);
                return;
            }
            $dir = FCPATH . 'uploads/kv_suite/proofs/';
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            if (!is_file($dir . '.htaccess')) {
                @file_put_contents($dir . '.htaccess', "<FilesMatch \"\\.(php|phtml|php5|phar)$\">\n    Require all denied\n</FilesMatch>\n");
            }
            $fname = 'proof_' . $invId . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['proof_file']['tmp_name'], $dir . $fname)) {
                $proofFile = $fname;
            }
        }

        $this->load->model('kv_suite/kv_ops_model');
        $id = $this->kv_ops_model->create_payment_proof([
            'invoice_id'     => $invId,
            'invoice_number' => $invNo ?: format_invoice_number($invId),
            'client_id'      => (int) $inv['clientid'],
            'sender_name'    => $sender,
            'bank_name'      => $bank ?: 'Transfer Bank',
            'amount'         => $amount,
            'proof_file'     => $proofFile,
            'notes'          => $notes,
        ]);

        echo json_encode([
            'success' => (bool) $id,
            'message' => $id
                ? 'Bukti transfer berhasil dikirim! Admin kami akan segera memverifikasi pembayaran Anda.'
                : 'Gagal menyimpan konfirmasi pembayaran.',
        ]);
    }

    private function _build_public_order_progress($inv, $standaloneSpk, array $stagesMap, array $shipStatMap)
    {
        $p = db_prefix();
        $invId = $inv ? (int) $inv['id'] : 0;

        $prod = $standaloneSpk;
        if (!$prod && $invId > 0 && $this->db->table_exists($p . 'kv_production_orders')) {
            $prod = $this->db
                ->where('invoice_id', $invId)
                ->order_by('id', 'DESC')
                ->get($p . 'kv_production_orders')
                ->row_array();
        }

        $ship = null;
        if ($this->db->table_exists($p . 'kv_shipments')) {
            if ($invId > 0) {
                $ship = $this->db
                    ->where('invoice_id', $invId)
                    ->order_by('id', 'DESC')
                    ->get($p . 'kv_shipments')
                    ->row_array();
            }
            if (!$ship && $prod && !empty($prod['id'])) {
                $ship = $this->db
                    ->where('production_id', (int) $prod['id'])
                    ->order_by('id', 'DESC')
                    ->get($p . 'kv_shipments')
                    ->row_array();
            }
        }

        // Invoice & Payment details
        $invNumber   = $invId > 0 ? format_invoice_number($invId) : '-';
        $orderDate   = $inv ? (!empty($inv['date']) ? date('d/m/Y', strtotime($inv['date'])) : '-') : (!empty($prod['created_at']) ? date('d/m/Y', strtotime($prod['created_at'])) : '-');
        $clientName  = $inv ? (string) ($inv['client_name'] ?: 'Pelanggan') : (string) ($prod['client_name'] ?: 'Pelanggan');
        $currency    = $inv ? (string) ($inv['currency_name'] ?: 'IDR') : 'IDR';
        $totalAmount = $inv ? (float) ($inv['total'] ?? 0) : 0.0;
        $paidAmount  = 0.0;
        if ($invId > 0) {
            $paidRow = $this->db
                ->select('COALESCE(SUM(amount), 0) AS paid_total', false)
                ->where('invoiceid', $invId)
                ->get($p . 'invoicepaymentrecords')
                ->row();
            $paidAmount = $paidRow ? (float) $paidRow->paid_total : 0.0;
        }
        $remaining = max(0.0, $totalAmount - $paidAmount);
        $invStatus = $inv ? (int) ($inv['status'] ?? 1) : 0;

        $payKey   = 'neutral';
        $payLabel = 'Pesanan SPK';
        $payState = 'done';
        $payDesc  = 'Terkonfirmasi';
        $payScore = 20;

        if ($inv) {
            if ($invStatus === 2 || ($totalAmount > 0 && $remaining <= 0.01)) {
                $payKey   = 'paid';
                $payLabel = 'Lunas';
                $payState = 'done';
                $payDesc  = 'Pembayaran lunas diterima';
                $payScore = 25;
            } elseif ($invStatus === 3 || $paidAmount > 0) {
                $payKey   = 'partial';
                $payLabel = 'DP / Sebagian';
                $payState = 'active';
                $payDesc  = 'DP masuk, sisa ' . kv_rupiah($remaining);
                $payScore = 15;
            } elseif ($invStatus === 5) {
                $payKey   = 'neutral';
                $payLabel = 'Dibatalkan';
                $payState = 'pending';
                $payDesc  = 'Pesanan dibatalkan';
                $payScore = 0;
            } else {
                $payKey   = 'unpaid';
                $payLabel = 'Belum Bayar';
                $payState = 'pending';
                $payDesc  = 'Menunggu pembayaran';
                $payScore = 0;
            }
        }

        // Production stage mapping
        $stageOrder = [
            'design_queue'    => 1,
            'client_approval' => 2,
            'uv_cutting'      => 3,
            'finishing_box'   => 4,
            'ready_ship'      => 5,
            'completed'       => 6,
        ];
        $prodState = 'pending';
        $prodDesc  = 'Menunggu antrean SPK';
        $prodScore = 0;
        $spkNumber = '';
        $prodTitle = '';
        $prodDeadline = '';

        if ($prod) {
            $spkNumber = (string) ($prod['spk_number'] ?? '');
            $prodTitle = (string) ($prod['title'] ?? '');
            $prodDeadline = !empty($prod['deadline_date']) ? date('d/m/Y', strtotime($prod['deadline_date'])) : '';
            $stKey = (string) ($prod['stage'] ?? 'design_queue');
            $stLabel = isset($stagesMap[$stKey]['label']) ? $stagesMap[$stKey]['label'] : $stKey;
            $stNum = $stageOrder[$stKey] ?? 1;
            $prodDesc = $stLabel . ($prodDeadline !== '' ? (' (Target ' . $prodDeadline . ')') : '');

            if ($stKey === 'completed' || $stKey === 'ready_ship') {
                $prodState = 'done';
                $prodScore = 35;
            } else {
                $prodState = 'active';
                $prodScore = (int) round(($stNum / 6) * 35);
            }
        }

        // Shipment mapping
        $shipState = 'pending';
        $shipDesc  = 'Belum dikirim';
        $shipScore = 0;
        $shipData  = null;

        if ($ship) {
            $shKey = (string) ($ship['status'] ?? 'packing');
            $shLabel = isset($shipStatMap[$shKey]['label']) ? $shipStatMap[$shKey]['label'] : $shKey;
            $courier = (string) ($ship['courier'] ?? 'Ekspedisi');
            $resi    = trim((string) ($ship['tracking_number'] ?? ''));
            $cMeta   = function_exists('kv_courier_logo_meta') ? kv_courier_logo_meta($courier) : ['logos' => []];
            $cLogo   = !empty($cMeta['logos']) ? $cMeta['logos'][0] : '';

            $shipDesc = $shLabel . ' (' . $courier . ')';
            if ($shKey === 'delivered') {
                $shipState = 'done';
                $shipScore = 25;
                if ($prodState !== 'done') {
                    $prodState = 'done';
                    $prodScore = 35;
                }
            } elseif ($shKey === 'shipped') {
                $shipState = 'active';
                $shipScore = 18;
                if ($prodState === 'pending') {
                    $prodState = 'done';
                    $prodScore = 35;
                }
            } else {
                $shipState = 'active';
                $shipScore = 10;
            }

            $shipData = [
                'courier'         => $courier,
                'courier_logo'    => $cLogo,
                'tracking_number' => $resi,
                'status'          => $shKey,
                'status_label'    => $shLabel,
                'shipped_at'      => !empty($ship['shipped_at']) ? date('d/m/Y H:i', strtotime($ship['shipped_at'])) : '',
            ];
        }

        // Order items summary
        $itemsOut = [];
        if ($invId > 0) {
            $itemRows = $this->db
                ->select('description, qty, unit')
                ->where('rel_type', 'invoice')
                ->where('rel_id', $invId)
                ->order_by('item_order', 'ASC')
                ->limit(6)
                ->get($p . 'itemable')
                ->result_array();
            foreach ($itemRows as $it) {
                $qtyNum = rtrim(rtrim(number_format((float) ($it['qty'] ?? 1), 2, '.', ''), '0'), '.');
                $unit   = trim((string) ($it['unit'] ?? ''));
                $itemsOut[] = [
                    'name' => trim((string) ($it['description'] ?? 'Item Pesanan')),
                    'qty'  => $qtyNum . ($unit !== '' ? (' ' . $unit) : ' pcs'),
                ];
            }
        }
        if (empty($itemsOut) && $prodTitle !== '') {
            $qtyNum = rtrim(rtrim(number_format((float) ($prod['qty_total'] ?? 1), 2, '.', ''), '0'), '.');
            $itemsOut[] = [
                'name' => $prodTitle,
                'qty'  => $qtyNum . ' pcs',
            ];
        }

        $overallPercent = min(100, 15 + $payScore + $prodScore + $shipScore);
        if ($inv && $invStatus === 5) {
            $overallPercent = 0;
        } elseif ($ship && ($ship['status'] ?? '') === 'delivered') {
            $overallPercent = 100;
        }

        $headlineStatus = 'Pesanan Diterima';
        if ($ship && ($ship['status'] ?? '') === 'delivered') {
            $headlineStatus = 'Pesanan Selesai & Diterima';
        } elseif ($ship && ($ship['status'] ?? '') === 'shipped') {
            $headlineStatus = 'Sedang Dalam Pengiriman';
        } elseif ($ship && in_array($ship['status'] ?? '', ['packing', 'ready'], true)) {
            $headlineStatus = 'Sedang Packing / Siap Kirim';
        } elseif ($prod) {
            $stKey = (string) ($prod['stage'] ?? '');
            $headlineStatus = 'Produksi: ' . (isset($stagesMap[$stKey]['label']) ? $stagesMap[$stKey]['label'] : 'Diproses');
        } elseif ($payKey === 'paid') {
            $headlineStatus = 'Pembayaran Lunas, Menunggu Antrean Produksi';
        } elseif ($payKey === 'partial') {
            $headlineStatus = 'DP Diterima, Pesanan Diproses';
        } elseif ($payKey === 'unpaid') {
            $headlineStatus = 'Menunggu Konfirmasi Pembayaran';
        }

        return [
            'invoice_id'      => $invId,
            'invoice_number'  => $invNumber,
            'spk_number'      => $spkNumber,
            'client_name'     => $clientName,
            'order_date'      => $orderDate,
            'total_formatted' => $inv ? app_format_money($totalAmount, $currency) : '-',
            'paid_formatted'  => $inv ? app_format_money($paidAmount, $currency) : '-',
            'payment_key'     => $payKey,
            'payment_label'   => $payLabel,
            'headline_status' => $headlineStatus,
            'overall_percent' => $overallPercent,
            'items'           => $itemsOut,
            'shipment'        => $shipData,
            'steps'           => [
                [
                    'title' => 'Pesanan Masuk',
                    'desc'  => 'Tgl ' . $orderDate,
                    'state' => ($inv && $invStatus === 5) ? 'pending' : 'done',
                    'icon'  => 'fa-file-invoice',
                ],
                [
                    'title' => 'Pembayaran',
                    'desc'  => $payDesc,
                    'state' => $payState,
                    'icon'  => 'fa-credit-card',
                ],
                [
                    'title' => 'Produksi SPK',
                    'desc'  => $prodDesc,
                    'state' => $prodState,
                    'icon'  => 'fa-gears',
                ],
                [
                    'title' => 'Pengiriman',
                    'desc'  => $shipDesc,
                    'state' => $shipState,
                    'icon'  => 'fa-truck-fast',
                ],
            ],
        ];
    }

    public function register()
    {
        if (get_option('allow_registration') != 1 || is_client_logged_in()) {
            redirect(site_url());
        }

        $honeypot = get_option('enable_honeypot_spam_validation') == 1;

        $fields = [
            'firstname' => $honeypot ? 'firstnamemjxw' : 'firstname',
            'lastname'  => $honeypot ? 'lastnamemjxw' : 'lastname',
            'email'     => $honeypot ? 'emailmjxw' : 'email',
            'company'   => $honeypot ? 'companymjxw' : 'company',
        ];

        if (is_gdpr() && get_option('gdpr_enable_terms_and_conditions') == 1) {
            $this->form_validation->set_rules(
                'accept_terms_and_conditions',
                _l('terms_and_conditions'),
                'required',
                ['required' => _l('terms_and_conditions_validation')]
            );
        }

        // Streamlined 5-field registration: Nama, No HP, Email, Alamat, Kata Sandi
        $this->form_validation->set_rules($fields['firstname'], 'Nama', 'trim|required');
        $this->form_validation->set_rules('phonenumber', 'No. HP / WhatsApp', 'trim|required|min_length[8]');
        $this->form_validation->set_rules($fields['email'], 'Email', 'trim|required|is_unique[' . db_prefix() . 'contacts.email]|valid_email');
        $this->form_validation->set_rules('address', 'Alamat', 'trim|required');
        $this->form_validation->set_rules('password', 'Kata Sandi', 'required|min_length[6]');

        if (show_recaptcha_in_customers_area()) {
            $this->form_validation->set_rules('g-recaptcha-response', 'Captcha', 'callback_recaptcha');
        }

        if ($this->input->post()) {
            if ($honeypot &&
                count(array_filter($this->input->post(['email', 'firstname', 'lastname', 'company']))) > 0) {
                show_404();
            }

            if ($this->form_validation->run() !== false) {
                $data      = $this->input->post();
                $fullName  = trim((string) ($data[$fields['firstname']] ?? ''));
                $nameParts = preg_split('/\s+/', $fullName, 2);
                $firstName = $nameParts[0] ?? $fullName;
                $lastName  = (isset($nameParts[1]) && trim($nameParts[1]) !== '') ? trim($nameParts[1]) : '-';
                $phone     = trim((string) ($data['phonenumber'] ?? ''));
                $address   = trim((string) ($data['address'] ?? ''));
                $email     = trim((string) ($data[$fields['email']] ?? ''));
                $password  = (string) $this->input->post('password', false);
                $countryId = (int) get_option('customer_default_country');

                define('CONTACT_REGISTERING', true);

                $clientid = $this->clients_model->add([
                      'billing_street'      => $address,
                      'billing_city'        => '',
                      'billing_state'       => '',
                      'billing_zip'         => '',
                      'billing_country'     => $countryId,
                      'firstname'           => $firstName,
                      'lastname'            => $lastName,
                      'email'               => $email,
                      'contact_phonenumber' => $phone,
                      'website'             => '',
                      'title'               => 'Klien / Reseller',
                      'password'            => $password,
                      'company'             => $fullName,
                      'vat'                 => '',
                      'phonenumber'         => $phone,
                      'country'             => $countryId,
                      'city'                => '',
                      'address'             => $address,
                      'zip'                 => '',
                      'state'               => '',
                      'custom_fields'       => [],
                      'default_language'    => (get_contact_language() != '') ? get_contact_language() : get_option('active_language'),
                ], true);

                if ($clientid) {
                    // Auto-tag self-registered Klien / Reseller into "Reseller" customer group
                    $resellerGrp = $this->db->where('LOWER(name)', 'reseller')->get(db_prefix() . 'customers_groups')->row();
                    if (!$resellerGrp) {
                        $this->db->insert(db_prefix() . 'customers_groups', ['name' => 'Reseller']);
                        $resellerGrpId = (int) $this->db->insert_id();
                    } else {
                        $resellerGrpId = (int) $resellerGrp->id;
                    }
                    if ($resellerGrpId > 0) {
                        $existsLink = $this->db->where('groupid', $resellerGrpId)->where('customer_id', $clientid)->count_all_results(db_prefix() . 'customer_groups');
                        if ($existsLink == 0) {
                            $this->db->insert(db_prefix() . 'customer_groups', [
                                'groupid'     => $resellerGrpId,
                                'customer_id' => $clientid,
                            ]);
                        }
                    }

                    hooks()->do_action('after_client_register', $clientid);

                    if (get_option('customers_register_require_confirmation') == '1') {
                        send_customer_registered_email_to_administrators($clientid);

                        $this->clients_model->require_confirmation($clientid);
                        set_alert('success', 'Pendaftaran akun Klien / Reseller berhasil! Akun Anda sedang menunggu aktivasi dari Admin.');
                        redirect(site_url('authentication/login'));
                    }

                    $this->load->model('authentication_model');

                    $logged_in = $this->authentication_model->login(
                        $data[$fields['email']],
                        $this->input->post('password', false),
                        false,
                        false
                    );

                    $redUrl = site_url();

                    if ($logged_in) {
                        hooks()->do_action('after_client_register_logged_in', $clientid);
                        set_alert('success', _l('clients_successfully_registered'));
                    } else {
                        set_alert('warning', _l('clients_account_created_but_not_logged_in'));
                        $redUrl = site_url('authentication/login');
                    }

                    send_customer_registered_email_to_administrators($clientid);
                    redirect($redUrl);
                }
            }
        }

        $data['title']     = _l('clients_register_heading');
        $data['bodyclass'] = 'register';
        $data['honeypot']  = $honeypot;
        $data['fields']    = $fields;
        $this->data($data);
        $this->view('register');
        $this->layout();
    }

    public function forgot_password()
    {
        if (is_client_logged_in()) {
            redirect(site_url());
        }

        $this->form_validation->set_rules(
            'email',
            _l('customer_forgot_password_email'),
            'trim|required|valid_email|callback_contact_email_exists'
        );

        if ($this->input->post()) {
            if ($this->form_validation->run() !== false) {
                $this->load->model('Authentication_model');
                $success = $this->Authentication_model->forgot_password($this->input->post('email'));
                if (is_array($success) && isset($success['memberinactive'])) {
                    set_alert('danger', _l('inactive_account'));
                } elseif ($success == true) {
                    set_alert('success', _l('check_email_for_resetting_password'));
                } else {
                    set_alert('danger', _l('error_setting_new_password_key'));
                }
                redirect(site_url('authentication/forgot_password'));
            }
        }
        $data['title'] = _l('customer_forgot_password');
        $this->data($data);
        $this->view('forgot_password');

        $this->layout();
    }

    public function reset_password($staff, $userid, $new_pass_key)
    {
        $this->load->model('Authentication_model');
        if (!$this->Authentication_model->can_reset_password($staff, $userid, $new_pass_key)) {
            set_alert('danger', _l('password_reset_key_expired'));
            redirect(site_url('authentication/login'));
        }

        $this->form_validation->set_rules('password', _l('customer_reset_password'), 'required');
        $this->form_validation->set_rules('passwordr', _l('customer_reset_password_repeat'), 'required|matches[password]');
        if ($this->input->post()) {
            if ($this->form_validation->run() !== false) {
                hooks()->do_action('before_user_reset_password', [
                    'staff'  => $staff,
                    'userid' => $userid,
                ]);
                $success = $this->Authentication_model->reset_password(
                    0,
                    $userid,
                    $new_pass_key,
                    $this->input->post('passwordr', false)
                );
                if (is_array($success) && $success['expired'] == true) {
                    set_alert('danger', _l('password_reset_key_expired'));
                } elseif ($success == true) {
                    hooks()->do_action('after_user_reset_password', [
                        'staff'  => $staff,
                        'userid' => $userid,
                    ]);
                    set_alert('success', _l('password_reset_message'));
                } else {
                    set_alert('danger', _l('password_reset_message_fail'));
                }
                redirect(site_url('authentication/login'));
            }
        }
        $data['title'] = _l('admin_auth_reset_password_heading');
        $this->data($data);
        $this->view('reset_password');
        $this->layout();
    }

    public function logout()
    {
        $this->load->model('authentication_model');
        $this->authentication_model->logout(false);
        hooks()->do_action('after_client_logout');
        redirect(site_url('authentication/login'));
    }

    public function contact_email_exists($email = '')
    {
        $this->db->where('email', $email);
        $total_rows = $this->db->count_all_results(db_prefix() . 'contacts');

        if ($total_rows == 0) {
            $this->form_validation->set_message('contact_email_exists', _l('auth_reset_pass_email_not_found'));

            return false;
        }

        return true;
    }

    public function recaptcha($str = '')
    {
        return do_recaptcha_validation($str);
    }

    public function change_language($lang = '')
    {
        if (is_language_disabled()) {
            redirect(site_url());
        }

        set_contact_language($lang);

        if (isset($_SERVER['HTTP_REFERER']) && !empty($_SERVER['HTTP_REFERER'])) {
            redirect($_SERVER['HTTP_REFERER']);
        } else {
            redirect(site_url());
        }
    }
}
