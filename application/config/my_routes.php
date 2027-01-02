<?php

defined('BASEPATH') or exit('No direct script access allowed');

// Allow employees to view & print their payroll slip directly via WhatsApp link without admin login
$route['admin/kv_suite/print_payroll_slip/(:num)'] = 'slip_view/index/$1';
