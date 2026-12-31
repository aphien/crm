<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Public Product Catalog Controller (/katalog) - v6.1.0
 * Clean, lightweight public showcase for Karya Veteran products & wholesale pricing.
 */
class Katalog extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('kv_suite/kv_suite');
        $this->load->model('kv_suite/kv_ops_model');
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

        $csPhone = '';
        if ($this->db->table_exists(db_prefix() . 'kv_settings')) {
            $csRow = $this->db->get_where(db_prefix() . 'kv_settings', ['name' => 'company_sender_phone'])->row();
            if ($csRow && !empty($csRow->value)) {
                $csPhone = trim((string) $csRow->value);
            }
        }
        if ($csPhone === '') {
            $csPhone = (string) get_option('invoice_company_phonenumber');
        }

        $data['company_name'] = $companyName;
        $data['logo_url']     = $logoUrl;
        $data['cs_wa']        = function_exists('kv_format_wa_phone') ? kv_format_wa_phone($csPhone) : preg_replace('/[^0-9]/', '', $csPhone);
        $data['items']        = $this->kv_ops_model->get_reseller_catalog_items();

        $this->load->view('katalog_public', $data);
    }
}
