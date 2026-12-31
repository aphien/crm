<?php

defined('BASEPATH') or exit('No direct script access allowed');

$dimensions = $pdf->getPageDimensions();

// Executive Navy top accent bar
$pdf->SetFillColor(7, 26, 63);
$pdf->Rect($dimensions['lm'], 10, $dimensions['wk'] - $dimensions['lm'] - $dimensions['rm'], 2.5, 'F');
$pdf->SetY(16);

// Controlled company logo
$darkLogo = trim((string) get_option('company_logo_dark'));
$mainLogo = trim((string) get_option('company_logo'));
$logoFile = '';
if ($darkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $darkLogo)) {
    $logoFile = FCPATH . 'uploads/company/' . $darkLogo;
} elseif ($mainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $mainLogo)) {
    $logoFile = FCPATH . 'uploads/company/' . $mainLogo;
}
$logoHtml = $logoFile !== '' ? '<img src="' . $logoFile . '" height="46" /><br />' : (pdf_logo_url() . '<br />');

$statusBg = '#FEF2F2';
$statusColor = '#B91C1C';
if ((int) $status === Invoices_model::STATUS_PAID) {
    $statusBg = '#ECFDF5';
    $statusColor = '#047857';
} elseif ((int) $status === Invoices_model::STATUS_PARTIALLY) {
    $statusBg = '#FFFBEB';
    $statusColor = '#B45309';
} elseif ((int) $status === Invoices_model::STATUS_DRAFT || (int) $status === Invoices_model::STATUS_CANCELLED) {
    $statusBg = '#F1F5F9';
    $statusColor = '#475569';
}

$statusText = format_invoice_status($status, '', false);

$organization_info = '<div style="color:#475569;font-size:8.5pt;line-height:1.4;">' . format_organization_info() . '</div>';
$organization_info = hooks()->apply_filters('invoicepdf_organization_info', $organization_info, $invoice);

$headerHtml = '
<table width="100%" cellspacing="0" cellpadding="2" border="0">
    <tr>
        <td width="56%" valign="top">
            ' . $logoHtml . '
            ' . $organization_info . '
        </td>
        <td width="44%" valign="top" align="right">
            <span style="font-size:20pt;font-weight:bold;color:#071A3F;">' . _l('invoice_pdf_heading') . '</span><br />
            <span style="font-size:10.5pt;font-weight:bold;color:#2563EB;"># ' . html_escape($invoice_number) . '</span><br /><br />';

if (get_option('show_status_on_pdf_ei') == 1) {
    $headerHtml .= '<span style="background-color:' . $statusBg . ';color:' . $statusColor . ';font-weight:bold;font-size:9.5pt;text-transform:uppercase;">' . html_escape($statusText) . '</span>';
}
if (
    $status != Invoices_model::STATUS_PAID && $status != Invoices_model::STATUS_CANCELLED && get_option('show_pay_link_to_invoice_pdf') == 1
    && found_invoice_mode($payment_modes, $invoice->id, false)
) {
    $headerHtml .= ' &nbsp;<a style="color:#059669;text-decoration:none;font-weight:bold;font-size:8.5pt;text-transform:uppercase;" href="' . site_url('invoice/' . $invoice->id . '/' . $invoice->hash) . '">' . _l('view_invoice_pdf_link_pay') . '</a>';
}

$headerHtml .= '
        </td>
    </tr>
</table>';

$pdf->writeHTML($headerHtml, true, false, false, false, '');

$ySep = $pdf->GetY() + 1;
$pdf->SetDrawColor(203, 213, 225);
$pdf->Line($dimensions['lm'], $ySep, $dimensions['wk'] - $dimensions['rm'], $ySep);
$pdf->SetY($ySep + 4);

// Customer billing/shipping + Invoice metadata 2-column card (adaptive & balanced for A4 & F4)
$billToHtml = '<div style="font-size:7.5pt;font-weight:bold;color:#64748B;border-bottom:1px solid #E2E8F0;padding-bottom:3px;margin-bottom:4px;">' . mb_strtoupper(_l('invoice_bill_to'), 'UTF-8') . '</div>';
$billToHtml .= '<div style="font-size:8.5pt;color:#0F172A;line-height:1.45;">' . format_customer_info($invoice, 'invoice', 'billing') . '</div>';
if ($invoice->include_shipping == 1 && $invoice->show_shipping_on_invoice == 1) {
    $billToHtml .= '<div style="font-size:7.5pt;font-weight:bold;color:#64748B;border-top:1px solid #E2E8F0;padding-top:4px;margin-top:6px;">' . mb_strtoupper(_l('ship_to'), 'UTF-8') . '</div>';
    $billToHtml .= '<div style="font-size:8.5pt;color:#0F172A;line-height:1.45;">' . format_customer_info($invoice, 'invoice', 'shipping') . '</div>';
}

$metaHtml = '<div style="font-size:7.5pt;font-weight:bold;color:#64748B;border-bottom:1px solid #E2E8F0;padding-bottom:3px;margin-bottom:4px;">DETAIL FAKTUR</div>';
$metaHtml .= '<div style="font-size:8.5pt;line-height:1.55;">';
$metaHtml .= '<span style="color:#64748B;">' . _l('invoice_data_date') . '</span> <strong style="color:#0F172A;">' . _d($invoice->date) . '</strong><br />';
$metaHtml = hooks()->apply_filters('invoice_pdf_header_after_date', $metaHtml, $invoice);

if (!empty($invoice->duedate)) {
    $metaHtml .= '<span style="color:#64748B;">' . _l('invoice_data_duedate') . '</span> <strong style="color:#DC2626;">' . _d($invoice->duedate) . '</strong><br />';
    $metaHtml = hooks()->apply_filters('invoice_pdf_header_after_due_date', $metaHtml, $invoice);
}
if ($invoice->sale_agent != 0 && get_option('show_sale_agent_on_invoices') == 1) {
    $metaHtml .= '<span style="color:#64748B;">' . _l('sale_agent_string') . ':</span> <span style="color:#0F172A;">' . get_staff_full_name($invoice->sale_agent) . '</span><br />';
    $metaHtml = hooks()->apply_filters('invoice_pdf_header_after_sale_agent', $metaHtml, $invoice);
}
if ($invoice->project_id != 0 && get_option('show_project_on_invoice') == 1) {
    $metaHtml .= '<span style="color:#64748B;">' . _l('project') . ':</span> <span style="color:#0F172A;">' . get_project_name_by_id($invoice->project_id) . '</span><br />';
    $metaHtml = hooks()->apply_filters('invoice_pdf_header_after_project_name', $metaHtml, $invoice);
}
$metaHtml = hooks()->apply_filters('invoice_pdf_header_before_custom_fields', $metaHtml, $invoice);
foreach ($pdf_custom_fields as $field) {
    $value = get_custom_field_value($invoice->id, $field['id'], 'invoice');
    if ($value == '')
        continue;
    $metaHtml .= '<span style="color:#64748B;">' . $field['name'] . ':</span> <span style="color:#0F172A;">' . $value . '</span><br />';
}
$metaHtml .= '</div>';
$metaHtml = hooks()->apply_filters('invoice_pdf_header_after_custom_fields', $metaHtml, $invoice);
$metaHtml = hooks()->apply_filters('invoice_pdf_info', $metaHtml, $invoice);

$leftCard = $swap == '1' ? $metaHtml : $billToHtml;
$rightCard = $swap == '1' ? $billToHtml : $metaHtml;

$cardsHtml = '
<table width="100%" cellspacing="0" cellpadding="8" border="0" style="table-layout:fixed;">
    <tr>
        <td width="50%" valign="top" bgcolor="#F8FAFC" style="border:1px solid #CBD5E1;word-wrap:break-word;">' . $leftCard . '</td>
        <td width="2%">&nbsp;</td>
        <td width="48%" valign="top" bgcolor="#F8FAFC" style="border:1px solid #CBD5E1;word-wrap:break-word;">' . $rightCard . '</td>
    </tr>
</table>';
$pdf->writeHTML($cardsHtml, true, false, false, false, '');

// Items Table
$pdf->Ln(hooks()->apply_filters('pdf_info_and_table_separator', 4));
$items = get_items_table_data($invoice, 'invoice', 'pdf');
$tblhtml = $items->table();
$pdf->writeHTML($tblhtml, true, false, false, false, '');

$pdf->Ln(5);

// Totals Summary Table
$tbltotal = '<table width="100%" cellpadding="6" cellspacing="0" border="0" style="font-size:9.5pt;">';
$tbltotal .= '
<tr>
    <td width="55%"></td>
    <td align="right" width="27%" style="color:#475569;border-bottom:1px solid #E2E8F0;"><strong>' . _l('invoice_subtotal') . '</strong></td>
    <td align="right" width="18%" style="color:#0F172A;border-bottom:1px solid #E2E8F0;">' . app_format_money($invoice->subtotal, $invoice->currency_name) . '</td>
</tr>';

if (is_sale_discount_applied($invoice)) {
    $tbltotal .= '
    <tr>
        <td></td>
        <td align="right" style="color:#475569;border-bottom:1px solid #E2E8F0;"><strong>' . _l('invoice_discount');
    if (is_sale_discount($invoice, 'percent')) {
        $tbltotal .= ' (' . app_format_number($invoice->discount_percent, true) . '%)';
    }
    $tbltotal .= '</strong></td>
        <td align="right" style="color:#0F172A;border-bottom:1px solid #E2E8F0;">-' . app_format_money($invoice->discount_total, $invoice->currency_name) . '</td>
    </tr>';
}

foreach ($items->taxes() as $tax) {
    $tbltotal .= '
    <tr>
        <td></td>
        <td align="right" style="color:#475569;border-bottom:1px solid #E2E8F0;"><strong>' . $tax['taxname'] . ' (' . app_format_number($tax['taxrate']) . '%)</strong></td>
        <td align="right" style="color:#0F172A;border-bottom:1px solid #E2E8F0;">' . app_format_money($tax['total_tax'], $invoice->currency_name) . '</td>
    </tr>';
}

if ((int) $invoice->adjustment != 0) {
    $tbltotal .= '
    <tr>
        <td></td>
        <td align="right" style="color:#475569;border-bottom:1px solid #E2E8F0;"><strong>' . _l('invoice_adjustment') . '</strong></td>
        <td align="right" style="color:#0F172A;border-bottom:1px solid #E2E8F0;">' . app_format_money($invoice->adjustment, $invoice->currency_name) . '</td>
    </tr>';
}

$tbltotal .= '
<tr>
    <td></td>
    <td align="right" bgcolor="#071A3F" style="color:#FFFFFF;font-weight:bold;">' . _l('invoice_total') . '</td>
    <td align="right" bgcolor="#071A3F" style="color:#FFFFFF;font-weight:bold;">' . app_format_money($invoice->total, $invoice->currency_name) . '</td>
</tr>';

$isPartiallyPaid = ((int) $invoice->status === Invoices_model::STATUS_PARTIALLY);

if ($isPartiallyPaid && count($invoice->payments) > 0 && get_option('show_total_paid_on_invoice') == 1) {
    $paidSum = sum_from_table(db_prefix() . 'invoicepaymentrecords', [
        'field' => 'amount',
        'where' => ['invoiceid' => $invoice->id],
    ]);
    $tbltotal .= '
    <tr>
        <td></td>
        <td align="right" style="color:#047857;border-bottom:1px solid #E2E8F0;"><strong>' . _l('invoice_total_paid') . '</strong></td>
        <td align="right" style="color:#047857;font-weight:bold;border-bottom:1px solid #E2E8F0;">-' . app_format_money($paidSum, $invoice->currency_name) . '</td>
    </tr>';
}

if (get_option('show_credits_applied_on_invoice') == 1 && $credits_applied = total_credits_applied_to_invoice($invoice->id)) {
    $tbltotal .= '
    <tr>
        <td></td>
        <td align="right" style="color:#475569;border-bottom:1px solid #E2E8F0;"><strong>' . _l('applied_credits') . '</strong></td>
        <td align="right" style="color:#0F172A;border-bottom:1px solid #E2E8F0;">-' . app_format_money($credits_applied, $invoice->currency_name) . '</td>
    </tr>';
}

if ($isPartiallyPaid && get_option('show_amount_due_on_invoice') == 1) {
    $dueColor = ((float) $invoice->total_left_to_pay > 0) ? '#DC2626' : '#047857';
    $tbltotal .= '
    <tr>
        <td></td>
        <td align="right" bgcolor="#F8FAFC" style="color:#071A3F;font-weight:bold;border:1px solid #CBD5E1;">' . _l('invoice_amount_due') . '</td>
        <td align="right" bgcolor="#F8FAFC" style="color:' . $dueColor . ';font-weight:bold;border:1px solid #CBD5E1;">' . app_format_money($invoice->total_left_to_pay, $invoice->currency_name) . '</td>
    </tr>';
}

$tbltotal .= '</table>';
$pdf->writeHTML($tbltotal, true, false, false, false, '');

if (get_option('total_to_words_enabled') == 1) {
    $terbilang = function_exists('kv_terbilang') ? (trim(kv_terbilang($invoice->total)) . ' Rupiah') : $CI->numberword->convert($invoice->total, $invoice->currency_name);
    $pdf->SetFont($font_name, 'I', 8.5);
    $pdf->writeHTMLCell('', '', '', '', '<strong>' . _l('num_word') . ':</strong> ' . html_escape($terbilang), 0, 1, false, true, 'R', true);
    $pdf->SetFont($font_name, '', $font_size);
    $pdf->Ln(3);
}

if (count($invoice->payments) > 0 && get_option('show_transactions_on_invoice_pdf') == 1) {
    $pdf->Ln(4);
    $payHtml = '<div style="font-size:9pt;font-weight:bold;color:#071A3F;margin-bottom:4px;">' . _l('invoice_received_payments') . '</div>';
    $payHtml .= '<table width="100%" cellspacing="0" cellpadding="5" border="1" bordercolor="#CBD5E1">
        <thead>
            <tr bgcolor="#0F2654" style="color:#FFFFFF;font-size:8pt;font-weight:bold;">
                <th width="20%" align="left">' . _l('invoice_payments_table_number_heading') . '</th>
                <th width="35%" align="left">' . _l('invoice_payments_table_mode_heading') . '</th>
                <th width="20%" align="left">' . _l('invoice_payments_table_date_heading') . '</th>
                <th width="25%" align="right">' . _l('invoice_payments_table_amount_heading') . '</th>
            </tr>
        </thead>
        <tbody>';
    foreach ($invoice->payments as $payment) {
        $payment_name = $payment['name'];
        if (!empty($payment['paymentmethod'])) {
            $payment_name .= ' (' . $payment['paymentmethod'] . ')';
        }
        $payHtml .= '<tr style="font-size:8.5pt;color:#0F172A;">
            <td>KWT-' . str_pad((string) $payment['paymentid'], 6, '0', STR_PAD_LEFT) . '</td>
            <td>' . html_escape($payment_name) . '</td>
            <td>' . _d($payment['date']) . '</td>
            <td align="right" style="font-weight:bold;color:#047857;">' . app_format_money($payment['amount'], $invoice->currency_name) . '</td>
        </tr>';
    }
    $payHtml .= '</tbody></table>';
    $pdf->writeHTML($payHtml, true, false, false, false, '');
}

if (found_invoice_mode($payment_modes, $invoice->id, true, true)) {
    $pdf->Ln(3);
    $pdf->SetFont($font_name, 'B', 9);
    $pdf->Cell(0, 0, _l('invoice_html_offline_payment') . ':', 0, 1, 'L', 0, '', 0);
    $pdf->SetFont($font_name, '', 8.5);
    foreach ($payment_modes as $mode) {
        if (is_numeric($mode['id']) && !is_payment_mode_allowed_for_invoice($mode['id'], $invoice->id)) {
            continue;
        }
        if (isset($mode['show_on_pdf']) && $mode['show_on_pdf'] == 1) {
            $pdf->Ln(1);
            $pdf->Cell(0, 0, $mode['name'], 0, 1, 'L', 0, '', 0);
            $pdf->writeHTMLCell('', '', '', '', $mode['description'], 0, 1, false, true, 'L', true);
        }
    }
}

if (!empty($invoice->clientnote)) {
    $pdf->Ln(3);
    $noteBox = '<table width="100%" cellspacing="0" cellpadding="6" border="1" bordercolor="#CBD5E1" bgcolor="#F8FAFC"><tr><td><span style="font-size:7.5pt;font-weight:bold;color:#64748B;">' . mb_strtoupper(_l('invoice_note'), 'UTF-8') . '</span><br /><span style="font-size:8.5pt;color:#334155;">' . $invoice->clientnote . '</span></td></tr></table>';
    $pdf->writeHTML($noteBox, true, false, false, false, '');
}

if (!empty($invoice->terms)) {
    $pdf->Ln(3);
    $termsBox = '<table width="100%" cellspacing="0" cellpadding="6" border="1" bordercolor="#E2E8F0" bgcolor="#FFFFFF"><tr><td><span style="font-size:7.5pt;font-weight:bold;color:#64748B;">' . mb_strtoupper(_l('terms_and_conditions'), 'UTF-8') . '</span><br /><span style="font-size:8pt;color:#475569;">' . $invoice->terms . '</span></td></tr></table>';
    $pdf->writeHTML($termsBox, true, false, false, false, '');
}

// Offline Native TCPDF QR Code for 1-Scan Client Order Tracking
$trackUrl = site_url('authentication/login?track=' . urlencode($invoice_number));
$pdf->Ln(4);
$qrY = $pdf->GetY();
if ($qrY > 255) {
    $pdf->AddPage();
    $qrY = $pdf->GetY();
}
$qrStyle = [
    'border'  => 0,
    'padding' => 1,
    'fgcolor' => [7, 26, 63],
    'bgcolor' => [255, 255, 255],
];
$pdf->write2DBarcode($trackUrl, 'QRCODE,M', 15, $qrY, 22, 22, $qrStyle, 'N');
$pdf->SetXY(40, $qrY + 2);
$pdf->SetFont($font_name, 'B', 8.5);
$pdf->SetTextColor(7, 26, 63);
$pdf->Cell(0, 5, 'Lacak Progress Pesanan & Resi Secara Online', 0, 1, 'L');
$pdf->SetX(40);
$pdf->SetFont($font_name, '', 7.5);
$pdf->SetTextColor(71, 85, 105);
$pdf->MultiCell(140, 4, 'Scan QR Code di samping menggunakan kamera HP untuk memantau status pembayaran, proses produksi SPK, hingga nomor resi pengiriman (' . $invoice_number . ').', 0, 'L', false, 1);
$pdf->SetTextColor(15, 23, 42);
