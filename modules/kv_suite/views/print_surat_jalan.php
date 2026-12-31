<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<title>Surat Jalan - <?php echo html_escape($shipment['inv_number']); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
<style>
body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color:#0f172a; margin:20px; font-size:13px; -webkit-font-smoothing:antialiased; }
.sheet { max-width:780px; margin:0 auto; border:1px solid #333; padding:24px; }
.header { display:flex; justify-content:space-between; align-items:center; gap:16px; border-bottom:2px solid #111; padding-bottom:12px; margin-bottom:16px; }
.brand-block { display:flex; align-items:center; gap:14px; }
.company-logo { max-height:66px; max-width:171px; width:auto; height:auto; object-fit:contain; display:block; }
table { width:100%; border-collapse:collapse; margin-bottom:16px; }
th, td { border:1px solid #333; padding:8px; text-align:left; }
th { background:#f1f5f9; }
.no-border td { border:none; padding:4px 6px; }
.sign-row { display:flex; justify-content:space-between; margin-top:40px; text-align:center; }
.sign-col { width:30%; }
.sign-line { border-top:1px solid #111; margin-top:60px; padding-top:4px; }
@media print { .no-print { display:none; } body { margin:0; } }
</style>
</head>
<body>
<div class="no-print" style="max-width:780px;margin:0 auto 12px;text-align:right;">
    <button onclick="window.print()" style="padding:8px 16px;font-size:14px;cursor:pointer;">Cetak Surat Jalan</button>
</div>
<div class="sheet">
    <div class="header">
        <div class="brand-block">
            <?php if (!empty($company_logo_url)): ?>
                <img src="<?php echo html_escape($company_logo_url); ?>" alt="<?php echo html_escape($settings['company_sender_name'] ?? 'Karya Veteran'); ?>" class="company-logo" />
            <?php endif; ?>
            <div>
                <div style="font-size:20px;font-weight:bold;">SURAT JALAN / DELIVERY NOTE</div>
                <div><strong><?php echo html_escape($settings['company_sender_name'] ?? (get_option('companyname') ?: 'Karya Veteran (Pusat Jual Plakat)')); ?></strong></div>
                <div><?php echo html_escape(($settings['company_sender_address'] ?? '') ?: get_option('invoice_company_address')); ?></div>
                <div>Telp/WA: <?php echo html_escape(($settings['company_sender_phone'] ?? '') ?: get_option('invoice_company_phonenumber')); ?></div>
            </div>
        </div>
        <div style="text-align:right;">
            <div><strong>No. SJ: SJ-<?php echo str_pad((string)$shipment['id'], 5, '0', STR_PAD_LEFT); ?></strong></div>
            <div>Ref Invoice: <?php echo html_escape($shipment['inv_number']); ?></div>
            <div>Tanggal: <?php echo date('d/m/Y'); ?></div>
            <div>Ekspedisi: <?php echo html_escape($shipment['courier']); ?></div>
        </div>
    </div>

    <table class="no-border">
        <tr>
            <td width="16%"><strong>Kepada Yth.</strong></td>
            <td width="44%">: <?php echo html_escape($shipment['recipient_name']); ?></td>
            <td width="16%"><strong>No. Resi</strong></td>
            <td width="24%">: <?php echo html_escape($shipment['tracking_number'] ?: '-'); ?></td>
        </tr>
        <tr>
            <td><strong>Telepon</strong></td>
            <td>: <?php echo html_escape($shipment['recipient_phone'] ?: '-'); ?></td>
            <td><strong>Catatan</strong></td>
            <td>: <?php echo html_escape($shipment['notes'] ?: '-'); ?></td>
        </tr>
        <tr>
            <td><strong>Alamat</strong></td>
            <td colspan="3">: <?php echo nl2br(html_escape($shipment['recipient_address'] ?: '-')); ?></td>
        </tr>
    </table>

    <p>Bersama ini kami kirimkan barang-barang tersebut di bawah ini dalam kondisi baik dan lengkap:</p>

    <table>
        <thead>
            <tr>
                <th width="8%">No</th>
                <th width="42%">Nama Barang</th>
                <th width="35%">Keterangan / Spesifikasi</th>
                <th width="15%">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($shipment['items'])): foreach ($shipment['items'] as $idx => $it): ?>
            <tr>
                <td><?php echo $idx + 1; ?></td>
                <td><strong><?php echo html_escape($it['description']); ?></strong></td>
                <td><?php echo nl2br(html_escape($it['long_description'])); ?></td>
                <td><strong><?php echo rtrim(rtrim(number_format((float)$it['qty'], 2, '.', ''), '0'), '.') . ' ' . html_escape($it['unit'] ?: 'Pcs'); ?></strong></td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td>1</td>
                <td>Pesanan Custom Plakat / Akrilik</td>
                <td>Sesuai pesanan invoice <?php echo html_escape($shipment['inv_number']); ?></td>
                <td>1 Paket</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <div class="sign-row">
        <div class="sign-col">Hormat Kami (Pengirim)<div class="sign-line">( ________________ )</div></div>
        <div class="sign-col">Kurir / Pengantar<div class="sign-line">( ________________ )</div></div>
        <div class="sign-col">Penerima Barang<div class="sign-line">( ________________ )</div></div>
    </div>
</div>
</body>
</html>
