<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$CI->load->helper('kv_suite/kv_suite');

$expId      = (int) ($expense->expenseid ?? $expense->id ?? 0);
$voucherNo  = 'BKK-' . str_pad((string) $expId, 6, '0', STR_PAD_LEFT);
$currency   = $expense->currency_data ?? get_base_currency();
$baseAmount = (float) ($expense->amount ?? 0);
$tax1Amt    = (!empty($expense->tax) && !empty($expense->taxrate)) ? ($baseAmount * ((float) $expense->taxrate / 100)) : 0;
$tax2Amt    = (!empty($expense->tax2) && !empty($expense->taxrate2)) ? ($baseAmount * ((float) $expense->taxrate2 / 100)) : 0;
$grandTotal = $baseAmount + $tax1Amt + $tax2Amt;

$terbilangStr = function_exists('kv_terbilang') ? (trim(kv_terbilang($grandTotal)) . ' Rupiah') : '';
$companyName  = get_option('invoice_company_name') ?: get_option('companyname') ?: 'Karya Veteran';
$companyInfo  = format_organization_info();
$creatorName  = !empty($expense->addedfrom) ? get_staff_full_name($expense->addedfrom) : 'Admin';
$payModeName  = !empty($expense->payment_mode_name) ? (string) $expense->payment_mode_name : 'Kas / Tunai';
$bankMatch    = function_exists('kv_find_bank_logo') ? kv_find_bank_logo($payModeName) : null;

// Company logo
$darkLogo = trim((string) get_option('company_logo_dark'));
$mainLogo = trim((string) get_option('company_logo'));
$logoFile = '';
if ($darkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $darkLogo)) {
    $logoFile = FCPATH . 'uploads/company/' . $darkLogo;
} elseif ($mainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $mainLogo)) {
    $logoFile = FCPATH . 'uploads/company/' . $mainLogo;
}
$logoHtml = $logoFile !== '' ? '<img src="' . $logoFile . '" height="55" /><br />' : (pdf_logo_url() . '<br />');

// Vendor details
$vd = $expense->vendor_data ?? null;
$vendorName = $vd ? (string) $vd->name : trim((string) ($expense->vendor ?? ''));
$vendorLines = '<span style="font-size:7.5pt;font-weight:bold;color:#64748B;">DIBAYARKAN KEPADA (VENDOR / SUPPLIER)</span><br />';
if ($vendorName !== '') {
    $vendorLines .= '<strong style="font-size:9.5pt;color:#071A3F;">' . html_escape($vendorName) . '</strong>';
    if ($vd && !empty($vd->phone)) {
        $vendorLines .= '<br /><span style="font-size:8.5pt;color:#334155;">Telp/WA: ' . html_escape($vd->phone) . '</span>';
    }
    if ($vd && !empty($vd->email)) {
        $vendorLines .= '<br /><span style="font-size:8.5pt;color:#334155;">Email: ' . html_escape($vd->email) . '</span>';
    }
    if ($vd && !empty($vd->address)) {
        $vendorLines .= '<br /><span style="font-size:8pt;color:#475569;">' . nl2br(html_escape($vd->address)) . '</span>';
    }
} else {
    $vendorLines .= '<strong style="font-size:9pt;color:#0F172A;">Pengeluaran Operasional / Umum</strong>';
}

// Transaction details
$txLines = '<span style="font-size:7.5pt;font-weight:bold;color:#64748B;">DETAIL PENGELUARAN</span><br />';
$txLines .= '<span style="font-size:8.5pt;color:#64748B;">Kategori Biaya:</span> <strong style="font-size:8.5pt;color:#071A3F;">' . html_escape((string) ($expense->category_name ?? '-')) . '</strong><br />';
$txLines .= '<span style="font-size:8.5pt;color:#64748B;">Metode / Rekening:</span> <strong style="font-size:8.5pt;color:#0F172A;">' . html_escape($payModeName) . '</strong>';
if ($bankMatch && !empty($bankMatch['logo_path']) && is_file($bankMatch['logo_path'])) {
    $txLines .= '&nbsp;&nbsp;<img src="' . $bankMatch['logo_path'] . '" height="12" />';
}
if (!empty($expense->reference_no)) {
    $txLines .= '<br /><span style="font-size:8.5pt;color:#64748B;">No. Nota / Ref:</span> <strong style="font-size:8.5pt;color:#2563EB;">' . html_escape($expense->reference_no) . '</strong>';
}
if (!empty($expense->company)) {
    $txLines .= '<br /><span style="font-size:8.5pt;color:#64748B;">Relasi Klien:</span> <span style="font-size:8.5pt;color:#0F172A;">' . html_escape($expense->company) . '</span>';
}
$txLines .= '<br /><span style="font-size:8.5pt;color:#64748B;">Dicatat Oleh:</span> <span style="font-size:8.5pt;color:#0F172A;">' . html_escape($creatorName) . '</span>';

// Top Executive Navy Stripe (dynamic full width for A4 & F4/Folio)
$dimensions = $pdf->getPageDimensions();
$lm = $dimensions['lm'];
$rm = $dimensions['rm'];
$contentW = $dimensions['wk'] - $lm - $rm;
$rightX = $dimensions['wk'] - $rm;
$pdf->SetFillColor(7, 26, 63);
$pdf->Rect($lm, 12, $contentW, 2.5, 'F');
$pdf->SetY(18);

// 1. Header Table (flat, no nested tables)
$headerHtml = '
<table width="100%" cellspacing="0" cellpadding="2" border="0">
    <tr>
        <td width="56%" valign="top">
            ' . $logoHtml . '
            <span style="font-size:8.5pt;color:#475569;line-height:1.4;">' . $companyInfo . '</span>
        </td>
        <td width="44%" valign="top" align="right">
            <span style="font-size:16.5pt;font-weight:bold;color:#071A3F;">KWITANSI PENGELUARAN</span><br />
            <span style="font-size:7.5pt;color:#64748B;">OFFICIAL EXPENSE VOUCHER (BKK)</span><br /><br />
            <span style="font-size:8.5pt;color:#64748B;">No. Bukti:</span> <strong style="font-size:9pt;color:#071A3F;">' . html_escape($voucherNo) . '</strong><br />
            <span style="font-size:8.5pt;color:#64748B;">Tanggal:</span> <strong style="font-size:9pt;color:#0F172A;">' . _d($expense->date) . '</strong><br />
            <span style="font-size:8.5pt;color:#64748B;">Status:</span> <span style="background-color:#FEF2F2;color:#B91C1C;font-weight:bold;font-size:8pt;">&nbsp;KAS KELUAR&nbsp;</span>
        </td>
    </tr>
</table>';
$pdf->writeHTML($headerHtml, true, false, false, false, '');

$ySep = $pdf->GetY() + 1;
$pdf->SetDrawColor(203, 213, 225);
$pdf->Line($lm, $ySep, $rightX, $ySep);
$pdf->SetY($ySep + 4);

// 2. Vendor & Transaction 2-Column Card
$gridHtml = '
<table width="100%" cellspacing="0" cellpadding="7" border="0">
    <tr>
        <td width="49%" valign="top" bgcolor="#F8FAFC" style="border:1px solid #CBD5E1;line-height:1.45;">' . $vendorLines . '</td>
        <td width="2%">&nbsp;</td>
        <td width="49%" valign="top" bgcolor="#F8FAFC" style="border:1px solid #CBD5E1;line-height:1.55;">' . $txLines . '</td>
    </tr>
</table>';
$pdf->writeHTML($gridHtml, true, false, false, false, '');
$pdf->Ln(3);

// 3. Executive Nominal & Terbilang Band
$bannerHtml = '
<table width="100%" cellspacing="0" cellpadding="10" border="0" bgcolor="#071A3F">
    <tr>
        <td width="62%" valign="middle">
            <span style="font-size:7.5pt;color:#93C5FD;font-weight:bold;">TOTAL PENGELUARAN / AMOUNT PAID</span><br />
            <span style="font-size:8.5pt;color:#E2E8F0;font-style:italic;">Terbilang: ' . html_escape($terbilangStr) . '</span>
        </td>
        <td width="38%" valign="middle" align="right">
            <span style="font-size:15.5pt;font-weight:bold;color:#FFFFFF;">' . app_format_money($grandTotal, $currency) . '</span>
        </td>
    </tr>
</table>';
$pdf->writeHTML($bannerHtml, true, false, false, false, '');
$pdf->Ln(4);

// 4. Rincian Biaya Table
$expTitle = trim((string) ($expense->expense_name ?? '')) ?: (string) ($expense->category_name ?? 'Pengeluaran');
$rowsHtml = '
<tr bgcolor="#FFFFFF" style="font-size:8.5pt;color:#0F172A;">
    <td align="center">1</td>
    <td align="left"><strong>' . html_escape($expTitle) . '</strong>' . ($vendorName !== '' ? '<br /><span style="font-size:7.5pt;color:#64748B;">Vendor: ' . html_escape($vendorName) . '</span>' : '') . '</td>
    <td align="left">' . html_escape((string) ($expense->category_name ?? '-')) . '</td>
    <td align="right" style="font-weight:bold;">' . app_format_money($baseAmount, $currency) . '</td>
</tr>';

if ($tax1Amt > 0) {
    $rowsHtml .= '
    <tr bgcolor="#F8FAFC" style="font-size:8.5pt;color:#334155;">
        <td colspan="3" align="right">Pajak (' . html_escape((string) $expense->tax_name) . ' ' . app_format_number($expense->taxrate) . '%)</td>
        <td align="right">' . app_format_money($tax1Amt, $currency) . '</td>
    </tr>';
}
if ($tax2Amt > 0) {
    $rowsHtml .= '
    <tr bgcolor="#F8FAFC" style="font-size:8.5pt;color:#334155;">
        <td colspan="3" align="right">Pajak 2 (' . html_escape((string) $expense->tax_name2) . ' ' . app_format_number($expense->taxrate2) . '%)</td>
        <td align="right">' . app_format_money($tax2Amt, $currency) . '</td>
    </tr>';
}

$tblHtml = '
<span style="font-size:9.5pt;font-weight:bold;color:#071A3F;">Rincian Pembayaran Pengeluaran</span><br />
<table width="100%" cellspacing="0" cellpadding="6" border="1" bordercolor="#CBD5E1">
    <thead>
        <tr bgcolor="#0F2654" style="color:#FFFFFF;font-size:8.5pt;font-weight:bold;">
            <th width="8%" align="center">No</th>
            <th width="46%" align="left">Uraian Pengeluaran</th>
            <th width="24%" align="left">Kategori HPP / Biaya</th>
            <th width="22%" align="right">Nominal</th>
        </tr>
    </thead>
    <tbody>
        ' . $rowsHtml . '
        <tr bgcolor="#EFF6FF" style="font-size:9pt;color:#071A3F;font-weight:bold;">
            <td colspan="3" align="right">TOTAL DIBAYARKAN</td>
            <td align="right">' . app_format_money($grandTotal, $currency) . '</td>
        </tr>
    </tbody>
</table>';
$pdf->writeHTML($tblHtml, true, false, false, false, '');

// 5. Optional Note Box
if (!empty($expense->note)) {
    $pdf->Ln(3);
    $noteHtml = '
    <table width="100%" cellspacing="0" cellpadding="6" border="1" bordercolor="#CBD5E1" bgcolor="#F8FAFC">
        <tr>
            <td>
                <span style="font-size:7.5pt;font-weight:bold;color:#64748B;">CATATAN / KETERANGAN TAMBAHAN</span><br />
                <span style="font-size:8.5pt;color:#334155;">' . nl2br(html_escape(strip_tags((string) $expense->note))) . '</span>
            </td>
        </tr>
    </table>';
    $pdf->writeHTML($noteHtml, true, false, false, false, '');
}

// 6. Formal 3-Column Approval & Receiver Signature Block
$pdf->Ln(8);
$sigHtml = '
<table width="100%" cellspacing="0" cellpadding="6" border="0">
    <tr>
        <td width="33%" align="center" valign="top" style="font-size:8.5pt;color:#334155;border-top:1px solid #CBD5E1;">
            Dibuat Oleh,<br /><br /><br /><br />
            <strong style="color:#071A3F;">' . html_escape($creatorName) . '</strong><br />
            <span style="font-size:7.5pt;color:#64748B;">Admin / Kasir</span>
        </td>
        <td width="34%" align="center" valign="top" style="font-size:8.5pt;color:#334155;border-top:1px solid #CBD5E1;">
            Disetujui Oleh,<br /><br /><br /><br />
            <strong style="color:#071A3F;">' . html_escape($companyName) . '</strong><br />
            <span style="font-size:7.5pt;color:#64748B;">Pimpinan / Finance</span>
        </td>
        <td width="33%" align="center" valign="top" style="font-size:8.5pt;color:#334155;border-top:1px solid #CBD5E1;">
            Diterima Oleh,<br /><br /><br /><br />
            <strong style="color:#071A3F;">' . html_escape($vendorName ?: 'Penerima') . '</strong><br />
            <span style="font-size:7.5pt;color:#64748B;">Vendor / Penerima Dana</span>
        </td>
    </tr>
</table>';
$pdf->writeHTML($sigHtml, true, false, false, false, '');
