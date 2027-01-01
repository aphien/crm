<?php

defined('BASEPATH') or exit('No direct script access allowed');

$dimensions = $pdf->getPageDimensions();
$lm = $dimensions['lm'];
$rm = $dimensions['rm'];
$contentW = $dimensions['wk'] - $lm - $rm;
$rightX = $dimensions['wk'] - $rm;

// Executive Navy top accent bar (full width on A4 & F4/Folio)
$pdf->SetFillColor(7, 26, 63);
$pdf->Rect($lm, 10, $contentW, 2.5, 'F');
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
$logoHtml = $logoFile !== '' ? '<img src="' . $logoFile . '" height="66" />' : pdf_logo_url();

$statusColor = '#2563EB';
if ((int) $status === 4) { // Accepted
    $statusColor = '#059669';
} elseif ((int) $status === 3 || (int) $status === 5) { // Declined / Expired
    $statusColor = '#DC2626';
} elseif ((int) $status === 1) { // Draft
    $statusColor = '#64748B';
}

$statusText = mb_strtoupper(trim(strip_tags((string) format_estimate_status($status, '', false))), 'UTF-8');

$organization_info = '<div style="color:#1E293B;font-size:9pt;line-height:1.45;">' . format_organization_info() . '</div>';

$estimateToRight = '<div style="font-size:9pt;color:#0F172A;line-height:1.45;">';
$estimateToRight .= '<strong>' . _l('estimate_to') . ':</strong><br />';
$estimateToRight .= format_customer_info($estimate, 'estimate', 'billing');
if ($estimate->include_shipping == 1 && $estimate->show_shipping_on_estimate == 1) {
    $estimateToRight .= '<br /><strong>' . _l('ship_to') . ':</strong><br />' . format_customer_info($estimate, 'estimate', 'shipping');
}
$estimateToRight .= '<br /><br />';
$estimateToRight .= '<span style="color:#0F172A;">' . _l('estimate_data_date') . ': ' . _d($estimate->date) . '</span>';
if (!empty($estimate->expirydate)) {
    $estimateToRight .= '<br /><span style="color:#475569;">' . _l('estimate_data_expiry_date') . ': ' . _d($estimate->expirydate) . '</span>';
}
if (!empty($estimate->reference_no)) {
    $estimateToRight .= '<br /><span style="color:#475569;">' . _l('reference_no') . ': ' . html_escape($estimate->reference_no) . '</span>';
}
if ($estimate->sale_agent != 0 && get_option('show_sale_agent_on_estimates') == 1) {
    $estimateToRight .= '<br /><span style="color:#475569;">' . _l('sale_agent_string') . ': ' . get_staff_full_name($estimate->sale_agent) . '</span>';
}
foreach ($pdf_custom_fields as $field) {
    $value = get_custom_field_value($estimate->id, $field['id'], 'estimate');
    if ($value == '') {
        continue;
    }
    $estimateToRight .= '<br /><span style="color:#475569;">' . $field['name'] . ': ' . $value . '</span>';
}
$estimateToRight .= '</div>';

$headerHtml = '
<table width="100%" cellspacing="0" cellpadding="2" border="0">
    <tr>
        <td width="56%" valign="top">' . $logoHtml . '</td>
        <td width="44%" valign="top" align="right">
            <span style="font-size:22pt;font-weight:bold;color:#0F172A;line-height:1.15;">' . mb_strtoupper(_l('estimate_pdf_heading'), 'UTF-8') . '</span><br />
            <span style="font-size:10.5pt;font-weight:bold;color:#475569;line-height:1.35;"># ' . html_escape($estimate_number) . '</span><br />
            <span style="font-size:11.5pt;font-weight:bold;color:' . $statusColor . ';line-height:1.4;">' . html_escape($statusText) . '</span>
        </td>
    </tr>
    <tr>
        <td colspan="2" height="16"></td>
    </tr>
    <tr>
        <td width="54%" valign="top">' . $organization_info . '</td>
        <td width="46%" valign="top" align="right">' . $estimateToRight . '</td>
    </tr>
</table>';

$pdf->writeHTML($headerHtml, true, false, false, false, '');

// Items Table
$pdf->Ln(hooks()->apply_filters('pdf_info_and_table_separator', 4));
$items = get_items_table_data($estimate, 'estimate', 'pdf');
$tblhtml = $items->table();
$pdf->writeHTML($tblhtml, true, false, false, false, '');

$pdf->Ln(5);

// Executive Totals Summary
$tbltotal = '<table width="100%" cellpadding="6" cellspacing="0" border="0" style="font-size:9.5pt;">';
$tbltotal .= '
<tr>
    <td width="55%"></td>
    <td align="right" width="27%" style="color:#475569;border-bottom:1px solid #E2E8F0;"><strong>' . _l('estimate_subtotal') . '</strong></td>
    <td align="right" width="18%" style="color:#0F172A;border-bottom:1px solid #E2E8F0;">' . app_format_money($estimate->subtotal, $estimate->currency_name) . '</td>
</tr>';

if (is_sale_discount_applied($estimate)) {
    $tbltotal .= '
    <tr>
        <td></td>
        <td align="right" style="color:#475569;border-bottom:1px solid #E2E8F0;"><strong>' . _l('estimate_discount');
    if (is_sale_discount($estimate, 'percent')) {
        $tbltotal .= ' (' . app_format_number($estimate->discount_percent, true) . '%)';
    }
    $tbltotal .= '</strong></td>
        <td align="right" style="color:#0F172A;border-bottom:1px solid #E2E8F0;">-' . app_format_money($estimate->discount_total, $estimate->currency_name) . '</td>
    </tr>';
}

foreach ($items->taxes() as $tax) {
    $tbltotal .= '
    <tr>
        <td></td>
        <td align="right" style="color:#475569;border-bottom:1px solid #E2E8F0;"><strong>' . $tax['taxname'] . ' (' . app_format_number($tax['taxrate']) . '%)</strong></td>
        <td align="right" style="color:#0F172A;border-bottom:1px solid #E2E8F0;">' . app_format_money($tax['total_tax'], $estimate->currency_name) . '</td>
    </tr>';
}

if ((int) $estimate->adjustment != 0) {
    $tbltotal .= '
    <tr>
        <td></td>
        <td align="right" style="color:#475569;border-bottom:1px solid #E2E8F0;"><strong>' . _l('estimate_adjustment') . '</strong></td>
        <td align="right" style="color:#0F172A;border-bottom:1px solid #E2E8F0;">' . app_format_money($estimate->adjustment, $estimate->currency_name) . '</td>
    </tr>';
}

$tbltotal .= '
<tr>
    <td></td>
    <td align="right" bgcolor="#071A3F" style="color:#FFFFFF;font-weight:bold;">' . _l('estimate_total') . '</td>
    <td align="right" bgcolor="#071A3F" style="color:#FFFFFF;font-weight:bold;">' . app_format_money($estimate->total, $estimate->currency_name) . '</td>
</tr>';
$tbltotal .= '</table>';
$pdf->writeHTML($tbltotal, true, false, false, false, '');

if (get_option('total_to_words_enabled') == 1) {
    $terbilang = function_exists('kv_terbilang') ? (trim(kv_terbilang($estimate->total)) . ' Rupiah') : $CI->numberword->convert($estimate->total, $estimate->currency_name);
    $pdf->SetFont($font_name, 'I', 8.5);
    $pdf->writeHTMLCell('', '', '', '', '<strong>' . _l('num_word') . ':</strong> ' . html_escape($terbilang), 0, 1, false, true, 'R', true);
    $pdf->SetFont($font_name, '', $font_size);
    $pdf->Ln(3);
}

if (!empty($estimate->clientnote)) {
    $pdf->Ln(3);
    $noteBox = '<table width="100%" cellspacing="0" cellpadding="6" border="1" bordercolor="#CBD5E1" bgcolor="#F8FAFC"><tr><td><span style="font-size:7.5pt;font-weight:bold;color:#64748B;">' . mb_strtoupper(_l('estimate_note'), 'UTF-8') . '</span><br /><span style="font-size:8.5pt;color:#334155;">' . $estimate->clientnote . '</span></td></tr></table>';
    $pdf->writeHTML($noteBox, true, false, false, false, '');
}

if (!empty($estimate->terms)) {
    $pdf->Ln(3);
    $termsBox = '<table width="100%" cellspacing="0" cellpadding="6" border="1" bordercolor="#E2E8F0" bgcolor="#FFFFFF"><tr><td><span style="font-size:7.5pt;font-weight:bold;color:#64748B;">' . mb_strtoupper(_l('terms_and_conditions'), 'UTF-8') . '</span><br /><span style="font-size:8pt;color:#475569;">' . $estimate->terms . '</span></td></tr></table>';
    $pdf->writeHTML($termsBox, true, false, false, false, '');
}

// Formal Closing Signature Block
$pdf->Ln(6);
$signHtml = '
<table width="100%" cellspacing="0" cellpadding="5" border="0">
    <tr>
        <td width="58%" valign="bottom" style="font-size:8pt;color:#64748B;line-height:1.45;border-top:1px solid #CBD5E1;">
            <strong style="color:#071A3F;">Konfirmasi Penawaran</strong><br />
            Harga dan spesifikasi berlaku sesuai tanggal masa berlaku penawaran.<br />
            Hubungi kami apabila membutuhkan penyesuaian desain atau jumlah pesanan.
        </td>
        <td width="42%" valign="top" align="center" style="font-size:8.5pt;color:#334155;border-top:1px solid #CBD5E1;">
            Hormat Kami,<br /><br /><br /><br />
            <strong style="color:#071A3F;">' . html_escape($companyName) . '</strong><br />
            <span style="font-size:7.5pt;color:#64748B;">Tim Penawaran / Sales</span>
        </td>
    </tr>
</table>';
$pdf->writeHTML($signHtml, true, false, false, false, '');
