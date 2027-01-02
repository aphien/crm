<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Public Payroll Slip Viewer (routed from admin/kv_suite/print_payroll_slip/{id})
 * Allows employees to open & print their payslip directly from WhatsApp without admin login.
 */
class Slip_view extends App_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->helper('kv_suite/kv_suite');
        $this->load->model('kv_suite/kv_suite_model');
    }

    public function index($id = 0)
    {
        $slipId = (int) $id;
        if ($slipId <= 0) {
            show_404();
        }
        $slip = $this->kv_suite_model->get_payroll_slip($slipId);
        if (!$slip) {
            show_404();
        }

        header('X-Robots-Tag: noindex, nofollow', true);

        $darkLogo = trim((string) get_option('company_logo_dark'));
        $mainLogo = trim((string) get_option('company_logo'));
        $logoUrl  = '';
        if ($darkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $darkLogo)) {
            $logoUrl = base_url('uploads/company/' . $darkLogo);
        } elseif ($mainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $mainLogo)) {
            $logoUrl = base_url('uploads/company/' . $mainLogo);
        } else {
            $logoUrl = base_url('modules/kv_suite/assets/icons/icon-192.png');
        }

        $data['slips']            = [$slip];
        $data['slip']             = $slip;
        $data['statuses']         = kv_payroll_statuses();
        $data['salary_types']     = kv_salary_types();
        $data['pay_cycles']       = kv_pay_cycles();
        $data['settings']         = $this->kv_suite_model->get_settings();
        $data['company_logo_url'] = $logoUrl;

        $this->load->view('kv_suite/print_payroll_slip', $data);
    }
}
