<?php defined('BASEPATH') or exit('No direct script access allowed');
$courierMeta = kv_courier_logo_meta($shipment['courier'] ?? '', $company_logo_url ?? '');
$courierLogos = $courierMeta['logos'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<title>Label Pengiriman A6 - <?php echo html_escape($shipment['inv_number']); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
<style>
@page { size: 100mm 150mm; margin: 4mm; }
* { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; margin: 16px; color: #0f172a; background: #f3f4f6; -webkit-font-smoothing: antialiased; }
.no-print { text-align: center; margin-bottom: 12px; display: flex; justify-content: center; gap: 8px; }
.no-print button { padding: 9px 18px; font-size: 13px; font-weight: 700; border-radius: 10px; border: 1px solid #071a3f; background: #071a3f; color: #fff; cursor: pointer; }
.label-a6 { width: 92mm; min-height: 138mm; border: 2px solid #000; padding: 8px; margin: 0 auto; background: #fff; }
.top-bar { display: flex; justify-content: space-between; align-items: center; gap: 8px; border-bottom: 2px solid #000; padding-bottom: 7px; }
.courier-brand { display: flex; flex-direction: column; align-items: flex-start; gap: 3px; min-width: 0; max-width: 58%; }
.courier-logos { display: flex; align-items: center; gap: 6px; flex-wrap: nowrap; }
.courier-logo-img { max-height: 36px; max-width: 132px; width: auto; height: auto; object-fit: contain; display: block; }
.courier-logos.is-dual .courier-logo-img { max-height: 28px; max-width: 72px; }
.courier-name-sub { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; color: #111; line-height: 1.15; }
.courier-badge-fallback { font-size: 17px; font-weight: 900; text-transform: uppercase; line-height: 1.1; }
.inv-meta { text-align: right; font-size: 10.5px; line-height: 1.35; flex-shrink: 0; }
.inv-meta strong { font-size: 12px; }
.resi-box { text-align: center; border: 1.5px solid #000; padding: 6px 8px; margin: 7px 0; background: #f8fafc; }
.resi-lbl { font-size: 9px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #444; }
.resi-val { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 15px; font-weight: 900; letter-spacing: 1.4px; margin-top: 2px; word-break: break-all; }
.fragile { border: 2px solid #000; padding: 4px 6px; text-align: center; font-weight: 800; font-size: 11px; margin: 7px 0; letter-spacing: 0.6px; background: #fff7ed; }
.section { border-bottom: 1px dashed #333; padding: 7px 0; }
.lbl { font-size: 9.5px; text-transform: uppercase; color: #444; font-weight: 800; letter-spacing: 0.4px; }
.val { font-size: 12.5px; margin-top: 2px; line-height: 1.35; }
.sender-row { display: flex; align-items: center; gap: 8px; margin-top: 3px; }
.sender-logo { max-height: 33px; max-width: 79px; width: auto; height: auto; object-fit: contain; flex-shrink: 0; }
.items-list { font-size: 11px; margin: 4px 0 0 15px; padding: 0; line-height: 1.35; }
@media print {
    .no-print { display: none !important; }
    body { margin: 0; background: #fff; }
    .label-a6 { border: 2px solid #000; }
}
</style>
</head>
<body>
<div class="no-print">
    <button type="button" onclick="window.print()">Cetak Label A6 (100x150mm)</button>
</div>
<div class="label-a6">
    <div class="top-bar">
        <div class="courier-brand">
            <?php if (!empty($courierLogos)): ?>
                <div class="courier-logos <?php echo count($courierLogos) > 1 ? 'is-dual' : ''; ?>">
                    <?php foreach ($courierLogos as $cLogoUrl): ?>
                        <img src="<?php echo html_escape($cLogoUrl); ?>" alt="<?php echo html_escape($shipment['courier']); ?>" class="courier-logo-img" />
                    <?php endforeach; ?>
                </div>
                <div class="courier-name-sub"><?php echo html_escape($shipment['courier']); ?></div>
            <?php else: ?>
                <div class="courier-badge-fallback"><?php echo html_escape($shipment['courier']); ?></div>
            <?php endif; ?>
        </div>
        <div class="inv-meta">
            <strong><?php echo html_escape($shipment['inv_number']); ?></strong><br/>
            <?php echo date('d/m/Y'); ?>
            <?php if (!empty($shipment['shipping_cost']) && (float) $shipment['shipping_cost'] > 0): ?>
                <br/>Ongkir: <?php echo html_escape(kv_rupiah($shipment['shipping_cost'])); ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="resi-box">
        <div class="resi-lbl">Nomor Resi / Tracking</div>
        <div class="resi-val"><?php echo html_escape($shipment['tracking_number'] ?: '________________'); ?></div>
    </div>

    <div class="fragile">FRAGILE: BARANG MUDAH PECAH / AKRILIK (JANGAN DIBANTING)</div>

    <div class="section">
        <div class="lbl">PENERIMA (TO):</div>
        <div class="val">
            <strong style="font-size:14.5px;"><?php echo html_escape($shipment['recipient_name']); ?></strong><br/>
            HP: <strong><?php echo html_escape($shipment['recipient_phone'] ?: '-'); ?></strong><br/>
            <?php echo nl2br(html_escape($shipment['recipient_address'] ?: '-')); ?>
        </div>
    </div>

    <div class="section">
        <div class="lbl">PENGIRIM (FROM):</div>
        <div class="sender-row">
            <?php if (!empty($company_logo_url)): ?>
                <img src="<?php echo html_escape($company_logo_url); ?>" alt="<?php echo html_escape($settings['company_sender_name'] ?? 'Karya Veteran'); ?>" class="sender-logo" />
            <?php endif; ?>
            <div class="val" style="font-size:11.5px;margin-top:0;">
                <strong><?php echo html_escape($settings['company_sender_name'] ?? (get_option('companyname') ?: 'Karya Veteran (Pusat Jual Plakat)')); ?></strong><br/>
                HP: <?php echo html_escape(($settings['company_sender_phone'] ?? '') ?: get_option('invoice_company_phonenumber') ?: '-'); ?><br/>
                <?php echo html_escape(($settings['company_sender_address'] ?? '') ?: get_option('invoice_company_address')); ?>
            </div>
        </div>
    </div>

    <div style="padding-top:6px;">
        <div class="lbl">ISI PAKET:</div>
        <?php if (!empty($shipment['items'])): ?>
            <ul class="items-list">
                <?php foreach ($shipment['items'] as $it): ?>
                    <li><?php echo html_escape($it['description']); ?> (<strong><?php echo rtrim(rtrim(number_format((float)$it['qty'], 2, '.', ''), '0'), '.') . ' ' . html_escape($it['unit'] ?: 'Pcs'); ?></strong>)</li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <div style="font-size:12px;margin-top:3px;">Pesanan Custom Plakat / Akrilik</div>
        <?php endif; ?>
        <?php if (!empty($shipment['notes'])): ?>
            <div style="font-size:11px;margin-top:6px;"><strong>Catatan:</strong> <?php echo html_escape($shipment['notes']); ?></div>
        <?php endif; ?>
    </div>

    <?php
    $trackVal = !empty($shipment['inv_number']) ? $shipment['inv_number'] : ($shipment['tracking_number'] ?? '');
    $labelQrSvg = ($trackVal !== '' && function_exists('kv_qr_svg')) ? kv_qr_svg(site_url('authentication/login?track=' . urlencode($trackVal)), 2, '#071A3F') : '';
    if ($labelQrSvg !== ''):
    ?>
    <div style="display:flex;align-items:center;gap:8px;margin-top:8px;padding-top:6px;border-top:1px dashed #333;">
        <div style="flex-shrink:0;"><?php echo $labelQrSvg; ?></div>
        <div style="font-size:9.5px;line-height:1.35;color:#111;">
            <strong>Scan Lacak Pesanan</strong><br />
            Pantau status pesanan &amp; resi Anda langsung lewat HP.
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
