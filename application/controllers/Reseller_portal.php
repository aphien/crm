<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Reseller_portal (v6.0.0)
 * Dedicated logged-in Client / Reseller portal for:
 *  - Online Design Approval (ACC Desain / Revisi) directly synced with SPK Kanban
 *  - Wholesale / Reseller Catalog & 1-click Quick Order
 */
class Reseller_portal extends ClientsController
{
    public function __construct()
    {
        parent::__construct();
        if (!is_client_logged_in()) {
            redirect(site_url('authentication/login'));
        }
        $this->load->helper('kv_suite/kv_suite');
        $this->load->model('kv_suite/kv_ops_model');
    }

    public function index()
    {
        $clientId  = (int) get_client_user_id();
        $contactId = (int) get_contact_user_id();

        $data['title']          = 'Portal Reseller & ACC Desain';
        $data['spks']           = $this->kv_ops_model->get_client_spks_for_portal($clientId);
        $data['stages']         = kv_production_stages();
        $data['catalog']        = $this->kv_ops_model->get_reseller_catalog_items();
        $data['my_orders']      = $this->kv_ops_model->get_reseller_orders($clientId);
        $data['client_id']      = $clientId;
        $data['contact_id']     = $contactId;

        $this->data($data);
        $this->view('reseller_portal');
        $this->layout();
    }

    public function approve_design()
    {
        if ($this->input->post()) {
            $spkId    = (int) $this->input->post('spk_id');
            $decision = trim((string) $this->input->post('decision'));
            $note     = trim((string) $this->input->post('note'));
            $clientId = (int) get_client_user_id();

            $ok = $this->kv_ops_model->submit_design_approval($spkId, $clientId, $decision, $note);
            if ($ok) {
                $msg = ($decision === 'approved')
                    ? 'Desain berhasil di-ACC! Pesanan Anda otomatis masuk ke tahap Cetak UV / Cutting.'
                    : 'Catatan revisi desain berhasil dikirim ke tim desainer kami.';
                set_alert('success', $msg);
            } else {
                set_alert('warning', 'Gagal memproses persetujuan desain.');
            }
        }
        redirect(site_url('reseller_portal'));
    }

    public function quick_order()
    {
        if ($this->input->post()) {
            $clientId  = (int) get_client_user_id();
            $contactId = (int) get_contact_user_id();
            $id = $this->kv_ops_model->create_reseller_order($clientId, $contactId, $this->input->post());
            set_alert($id ? 'success' : 'warning', $id
                ? 'Permintaan order cepat berhasil dikirim! Admin kami akan segera memproses faktur Anda.'
                : 'Pilih produk dan jumlah yang valid.');
        }
        redirect(site_url('reseller_portal#tab-orders'));
    }
}
