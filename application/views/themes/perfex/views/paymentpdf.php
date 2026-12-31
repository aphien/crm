<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();

// Helper Terbilang Rupiah fallback
$kvSpellRupiah = function ($angka) {
    if (function_exists('kv_terbilang')) {
        return trim(kv_terbilang($angka)) . ' Rupiah';
    }
    $angka = abs((int) round((float) $angka));
    $huruf = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    $fn = null;
    $fn = function ($n) use (&$fn, $huruf) {
        if ($n < 12) return $huruf[$n];
        if ($n < 20) return $fn($n - 10) . ' Belas';
        if ($n < 100) return trim($fn((int) ($n / 10)) . ' Puluh ' . $fn($n % 10));
        if ($n < 200) return trim('Seratus ' . $fn($n - 100));
        if ($n < 1000) return trim($fn((int) ($n / 100)) . ' Ratus ' . $fn($n % 100));
        if ($n < 2000) return trim('Seribu ' . $fn($n - 1000));
        if ($n < 1000000) return trim($fn((int) ($n / 1000)) . ' Ribu ' . $fn($n % 1000));
        if ($n < 1000000000) return trim($fn((int) ($n / 1000000)) . ' Juta ' . $fn($n % 1000000));
        if ($n < 1000000000000) return trim($fn((int) ($n / 1000000000)) . ' Miliar ' . $fn($n % 1000000000));
        return number_format($n, 0, ',', '.');
    };
    return trim($fn($angka)) . ' Rupiah';
};

$receiptNo    = 'KWT-' . str_pad((string) $payment->paymentid, 6, '0', STR_PAD_LEFT);
$invoiceId    = (int) $payment->invoice_data->id;
$invoiceNo    = format_invoice_number($invoiceId);
$currencyName = $payment->invoice_data->currency_name;
$isPaid       = !$amountDue;
$statusLabel  = $isPaid ? 'LUNAS' : 'PEMBAYARAN SEBAGIAN (DP)';
$statusBg     = $isPaid ? '#ECFDF5' : '#FFFBEB';
$statusColor  = $isPaid ? '#047857' : '#B45309';

$paymentModeStr = trim((string) $payment->name);
if (!empty($payment->paymentmethod)) {
    $paymentModeStr .= ' (' . trim((string) $payment->paymentmethod) . ')';
}
if ($paymentModeStr === '') {
    $paymentModeStr = '-';
}

$companyName  = get_option('invoice_company_name') ?: get_option('companyname') ?: 'Karya Veteran';
$companyInfo  = format_organization_info();
$clientInfo   = format_customer_info($payment->invoice_data, 'payment', 'billing');
$terbilangStr = $kvSpellRupiah($payment->amount);

// Resolve logo safely with controlled width/height for A4
$logoHtml = '';
$darkLogo = trim((string) get_option('company_logo_dark'));
$mainLogo = trim((string) get_option('company_logo'));
$logoFile = '';
if ($darkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $darkLogo)) {
    $logoFile = FCPATH . 'uploads/company/' . $darkLogo;
} elseif ($mainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $mainLogo)) {
    $logoFile = FCPATH . 'uploads/company/' . $mainLogo;
}
if ($logoFile !== '') {
    $logoHtml = '<img src="' . $logoFile . '" height="34" /><br />';
} else {
    $logoHtml = pdf_logo_url() . '<br />';
}

// Fetch invoice items for richer A4 receipt detail
$invItems = $CI->db
    ->select('description, qty, unit, rate')
    ->where('rel_type', 'invoice')
    ->where('rel_id', $invoiceId)
    ->order_by('item_order', 'ASC')
    ->get(db_prefix() . 'itemable')
    ->result_array();

// Top Executive Navy Stripe (dynamic full width for A4 & F4/Folio)
$dimensions = $pdf->getPageDimensions();
$lm = $dimensions['lm'];
$rm = $dimensions['rm'];
$contentW = $dimensions['wk'] - $lm - $rm;
$rightX = $dimensions['wk'] - $rm;
$pdf->SetFillColor(7, 26, 63);
$pdf->Rect($lm, 12, $contentW, 2.5, 'F');
$pdf->SetY(18);

// 1. Flat Single-Level Header Table (no nested tables)
$headerHtml = '
<table width="100%" cellspacing="0" cellpadding="2" border="0">
    <tr>
        <td width="58%" valign="top">
            ' . $logoHtml . '
            <span style="font-size:8.5pt;color:#475569;line-height:1.4;">' . $companyInfo . '</span>
        </td>
        <td width="42%" valign="top" align="right">
            <span style="font-size:18pt;font-weight:bold;color:#071A3F;">KWITANSI</span><br />
            <span style="font-size:7.5pt;color:#64748B;">OFFICIAL PAYMENT RECEIPT</span><br /><br />
            <span style="font-size:8.5pt;color:#64748B;">No. Kwitansi:</span> <strong style="font-size:9pt;color:#071A3F;">' . html_escape($receiptNo) . '</strong><br />
            <span style="font-size:8.5pt;color:#64748B;">Tanggal Bayar:</span> <strong style="font-size:9pt;color:#0F172A;">' . _d($payment->date) . '</strong><br />
            <span style="font-size:8.5pt;color:#64748B;">Status:</span> <span style="background-color:' . $statusBg . ';color:' . $statusColor . ';font-weight:bold;font-size:8pt;">&nbsp;' . $statusLabel . '&nbsp;</span>
        </td>
    </tr>
</table>';

$pdf->writeHTML($headerHtml, true, false, false, false, '');

// Subtle divider line
$yLine = $pdf->GetY() + 1;
$pdf->SetDrawColor(203, 213, 225);
$pdf->Line($lm, $yLine, $rightX, $yLine);
$pdf->SetY($yLine + 4);

// 2. Flat 2-Column Metadata Card (no nested tables)
$txDetailLines = '<span style="font-size:7.5pt;font-weight:bold;color:#64748B;">RINCIAN TRANSAKSI</span><br />';
$txDetailLines .= '<span style="font-size:8.5pt;color:#64748B;">Referensi Faktur:</span> <strong style="font-size:9pt;color:#2563EB;">' . html_escape($invoiceNo) . '</strong><br />';
$txDetailLines .= '<span style="font-size:8.5pt;color:#64748B;">Tanggal Faktur:</span> <span style="font-size:8.5pt;color:#0F172A;">' . _d($payment->invoice_data->date) . '</span><br />';
$txDetailLines .= '<span style="font-size:8.5pt;color:#64748B;">Metode Pembayaran:</span> <strong style="font-size:8.5pt;color:#0F172A;">' . html_escape($paymentModeStr) . '</strong>';
if (!empty($payment->transactionid)) {
    $txDetailLines .= '<br /><span style="font-size:8.5pt;color:#64748B;">ID Transaksi:</span> <strong style="font-size:8.5pt;color:#0F172A;">' . html_escape($payment->transactionid) . '</strong>';
}

$infoGridHtml = '
<table width="100%" cellspacing="0" cellpadding="7" border="0">
    <tr>
        <td width="49%" valign="top" bgcolor="#F8FAFC" style="border:1px solid #CBD5E1;line-height:1.45;">
            <span style="font-size:7.5pt;font-weight:bold;color:#64748B;">TELAH DITERIMA DARI</span><br />
            <span style="font-size:8.5pt;color:#0F172A;">' . $clientInfo . '</span>
        </td>
        <td width="2%">&nbsp;</td>
        <td width="49%" valign="top" bgcolor="#F8FAFC" style="border:1px solid #CBD5E1;line-height:1.55;">
            ' . $txDetailLines . '
        </td>
    </tr>
</table>';

$pdf->writeHTML($infoGridHtml, true, false, false, false, '');
$pdf->Ln(2);

// 3. Executive Hero Nominal + Terbilang Band
$amountBannerHtml = '
<table width="100%" cellspacing="0" cellpadding="9" border="0" bgcolor="#071A3F">
    <tr>
        <td width="62%" valign="middle">
            <span style="font-size:7.5pt;color:#93C5FD;font-weight:bold;">UANG SEJUMLAH / AMOUNT RECEIVED</span><br />
            <span style="font-size:8.5pt;color:#E2E8F0;font-style:italic;">Terbilang: ' . html_escape($terbilangStr) . '</span>
        </td>
        <td width="38%" valign="middle" align="right">
            <span style="font-size:15.5pt;font-weight:bold;color:#FFFFFF;">' . app_format_money($payment->amount, $currencyName) . '</span>
        </td>
    </tr>
</table>';

$pdf->writeHTML($amountBannerHtml, true, false, false, false, '');
$pdf->Ln(3);

// 4. Pembayaran Untuk Faktur Table
$tblhtml = '
<span style="font-size:9.5pt;font-weight:bold;color:#071A3F;">Untuk Pembayaran Faktur</span><br />
<table width="100%" cellspacing="0" cellpadding="6" border="1" bordercolor="#CBD5E1">
    <thead>
        <tr bgcolor="#0F2654" style="color:#FFFFFF;font-size:8.5pt;font-weight:bold;">
            <th width="' . ($amountDue ? 22 : 26) . '%" align="left">' . _l('payment_table_invoice_number') . '</th>
            <th width="' . ($amountDue ? 18 : 22) . '%" align="left">' . _l('payment_table_invoice_date') . '</th>
            <th width="' . ($amountDue ? 20 : 26) . '%" align="right">' . _l('payment_table_invoice_amount_total') . '</th>
            <th width="' . ($amountDue ? 20 : 26) . '%" align="right">' . _l('payment_table_payment_amount_total') . '</th>';
if ($amountDue) {
    $tblhtml .= '<th width="20%" align="right">' . _l('invoice_amount_due') . '</th>';
}
$tblhtml .= '
        </tr>
    </thead>
    <tbody>
        <tr bgcolor="#FFFFFF" style="font-size:8.5pt;color:#0F172A;">
            <td align="left" style="font-weight:bold;color:#071A3F;">' . html_escape($invoiceNo) . '</td>
            <td align="left">' . _d($payment->invoice_data->date) . '</td>
            <td align="right">' . app_format_money($payment->invoice_data->total, $currencyName) . '</td>
            <td align="right" style="font-weight:bold;color:#047857;">' . app_format_money($payment->amount, $currencyName) . '</td>';
if ($amountDue) {
    $tblhtml .= '<td align="right" style="font-weight:bold;color:#DC2626;">' . app_format_money($payment->invoice_data->total_left_to_pay, $currencyName) . '</td>';
}
$tblhtml .= '
        </tr>
    </tbody>
</table>';

$pdf->writeHTML($tblhtml, true, false, false, false, '');

// 5. Ringkasan Item Pesanan (capped at 6 rows so document always stays on 1 crisp A4 page)
if (!empty($invItems)) {
    $pdf->Ln(2);
    $maxShow = 6;
    $shown = array_slice($invItems, 0, $maxShow);
    $extraCount = count($invItems) - count($shown);

    $itemHtml = '
    <span style="font-size:9.5pt;font-weight:bold;color:#071A3F;">Rincian Item Pesanan</span><br />
    <table width="100%" cellspacing="0" cellpadding="5" border="1" bordercolor="#E2E8F0">
        <thead>
            <tr bgcolor="#F1F5F9" style="color:#334155;font-size:8pt;font-weight:bold;">
                <th width="8%" align="center">#</th>
                <th width="54%" align="left">Nama Produk / Jasa</th>
                <th width="16%" align="center">Qty</th>
                <th width="22%" align="right">Harga Satuan</th>
            </tr>
        </thead>
        <tbody>';
    foreach ($shown as $idx => $it) {
        $qtyStr = rtrim(rtrim(number_format((float) ($it['qty'] ?? 1), 2, '.', ''), '0'), '.');
        $unit   = trim((string) ($it['unit'] ?? ''));
        $bg     = ($idx % 2 === 1) ? '#F8FAFC' : '#FFFFFF';
        $itemHtml .= '
            <tr bgcolor="' . $bg . '" style="font-size:8pt;color:#1E293B;">
                <td align="center">' . ($idx + 1) . '</td>
                <td align="left">' . html_escape(trim((string) ($it['description'] ?? '-'))) . '</td>
                <td align="center">' . html_escape($qtyStr . ($unit !== '' ? ' ' . $unit : '')) . '</td>
                <td align="right">' . app_format_money((float) ($it['rate'] ?? 0), $currencyName) . '</td>
            </tr>';
    }
    if ($extraCount > 0) {
        $itemHtml .= '
            <tr bgcolor="#F8FAFC" style="font-size:7.5pt;color:#64748B;">
                <td colspan="4" align="center">... dan ' . $extraCount . ' item lainnya tercantum pada faktur ' . html_escape($invoiceNo) . '</td>
            </tr>';
    }
    $itemHtml .= '</tbody></table>';
    $pdf->writeHTML($itemHtml, true, false, false, false, '');
}

// 6. Optional Payment Note
if (!empty($payment->note)) {
    $pdf->Ln(2);
    $noteHtml = '
    <table width="100%" cellspacing="0" cellpadding="6" border="1" bordercolor="#CBD5E1" bgcolor="#F8FAFC">
        <tr>
            <td>
                <span style="font-size:7.5pt;font-weight:bold;color:#64748B;">CATATAN PEMBAYARAN</span><br />
                <span style="font-size:8pt;color:#334155;">' . nl2br(html_escape(strip_tags((string) $payment->note))) . '</span>
            </td>
        </tr>
    </table>';
    $pdf->writeHTML($noteHtml, true, false, false, false, '');
}

// 7. A4 Verification & Formal Signature Footer
$pdf->Ln(5);
$footerHtml = '
<table width="100%" cellspacing="0" cellpadding="5" border="0">
    <tr>
        <td width="58%" valign="bottom" style="font-size:8pt;color:#64748B;line-height:1.45;border-top:1px solid #CBD5E1;">
            <strong style="color:#071A3F;">Verifikasi &amp; Keterangan Resmi</strong><br />
            Kwitansi resmi ini diterbitkan oleh sistem ' . html_escape($companyName) . '.<br />
            Mohon simpan dokumen A4 ini sebagai bukti transaksi pembayaran yang sah.
        </td>
        <td width="42%" valign="top" align="center" style="font-size:8.5pt;color:#334155;border-top:1px solid #CBD5E1;">
            Diterima Oleh,<br /><br /><br /><br />
            <strong style="color:#071A3F;">' . html_escape($companyName) . '</strong><br />
            <span style="font-size:7.5pt;color:#64748B;">Bagian Keuangan / Finance</span>
        </td>
    </tr>
</table>';

$pdf->writeHTML($footerHtml, true, false, false, false, '');
