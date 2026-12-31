<?php defined('BASEPATH') or exit('No direct script access allowed');
$stageLabel = $stages[$order['stage']]['label'] ?? $order['stage'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<title>SPK - <?php echo html_escape($order['spk_number']); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
<style>
body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color:#0f172a; margin:20px; font-size:13px; -webkit-font-smoothing:antialiased; }
.sheet { max-width:780px; margin:0 auto; border:2px solid #111; padding:20px; }
.header { display:flex; justify-content:space-between; align-items:center; gap:16px; border-bottom:2px solid #111; padding-bottom:12px; margin-bottom:15px; }
.brand-block { display:flex; align-items:center; gap:14px; }
.company-logo { max-height:64px; max-width:165px; width:auto; height:auto; object-fit:contain; display:block; }
.title { font-size:20px; font-weight:bold; letter-spacing:0.6px; }
.meta-table, .items-table { width:100%; border-collapse:collapse; margin-bottom:14px; }
.meta-table td { padding:5px 8px; vertical-align:top; }
.items-table th, .items-table td { border:1px solid #333; padding:8px; text-align:left; }
.items-table th { background:#f1f5f9; }
.box { border:1px solid #333; padding:10px; min-height:70px; margin-bottom:14px; white-space:pre-line; }
.checklist { display:flex; gap:14px; flex-wrap:wrap; margin:12px 0; }
.checklist span { border:1px solid #333; padding:6px 10px; font-size:12px; }
.sign-row { display:flex; justify-content:space-between; margin-top:32px; text-align:center; }
.sign-col { width:30%; }
.sign-line { border-top:1px solid #111; margin-top:55px; padding-top:4px; }
@media print { .no-print { display:none; } body { margin:0; } }
</style>
</head>
<body>
<div class="no-print" style="max-width:780px;margin:0 auto 12px;text-align:right;">
    <button onclick="window.print()" style="padding:8px 16px;font-size:14px;cursor:pointer;">Cetak Lembar SPK</button>
</div>
<div class="sheet">
    <div class="header">
        <div class="brand-block">
            <?php if (!empty($company_logo_url)): ?>
                <img src="<?php echo html_escape($company_logo_url); ?>" alt="<?php echo html_escape($settings['company_sender_name'] ?? 'Karya Veteran'); ?>" class="company-logo" />
            <?php endif; ?>
            <div>
                <div class="title">SURAT PERINTAH KERJA (SPK)</div>
                <div><strong><?php echo html_escape($settings['company_sender_name'] ?? (get_option('companyname') ?: 'Karya Veteran - Pusat Jual Plakat')); ?></strong></div>
                <small>Dokumen Produksi Workshop (Tanpa Harga)</small>
            </div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:16px;font-weight:bold;"><?php echo html_escape($order['spk_number']); ?></div>
            <div>Ref Invoice: <strong><?php echo html_escape($order['inv_number']); ?></strong></div>
            <div>Prioritas: <strong style="text-transform:uppercase;"><?php echo html_escape($order['priority']); ?></strong></div>
        </div>
    </div>

    <table class="meta-table">
        <tr>
            <td width="18%"><strong>Nama Klien</strong></td>
            <td width="32%">: <?php echo html_escape($order['client_name'] ?: '-'); ?></td>
            <td width="18%"><strong>Deadline</strong></td>
            <td width="32%">: <strong><?php echo !empty($order['deadline_date']) ? date('d/m/Y', strtotime($order['deadline_date'])) : '-'; ?></strong></td>
        </tr>
        <tr>
            <td><strong>Judul Order</strong></td>
            <td>: <?php echo html_escape($order['title']); ?></td>
            <td><strong>Status Tahap</strong></td>
            <td>: <?php echo html_escape($stageLabel); ?></td>
        </tr>
        <tr>
            <td><strong>Total Qty</strong></td>
            <td>: <strong><?php echo rtrim(rtrim(number_format((float)$order['qty_total'], 2, '.', ''), '0'), '.'); ?> pcs</strong></td>
            <td><strong>PIC / Operator</strong></td>
            <td>: <?php echo html_escape($order['staff_name'] ?: '-'); ?></td>
        </tr>
    </table>

    <?php if (!empty($order['items'])): ?>
    <table class="items-table">
        <thead>
            <tr>
                <th width="8%">No</th>
                <th width="42%">Nama Produk / Item</th>
                <th width="35%">Spesifikasi / Keterangan</th>
                <th width="15%">Qty</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($order['items'] as $idx => $it): ?>
            <tr>
                <td><?php echo $idx + 1; ?></td>
                <td><strong><?php echo html_escape($it['description']); ?></strong></td>
                <td><?php echo nl2br(html_escape($it['long_description'])); ?></td>
                <td><strong><?php echo rtrim(rtrim(number_format((float)$it['qty'], 2, '.', ''), '0'), '.') . ' ' . html_escape($it['unit'] ?: 'Pcs'); ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <strong>Spesifikasi & Detail Produksi:</strong>
    <div class="box"><?php echo html_escape($order['specs'] ?: '-'); ?></div>

    <strong>Catatan Revisi / Instruksi Khusus:</strong>
    <div class="box"><?php echo html_escape($order['revision_notes'] ?: '-'); ?></div>

    <?php if (!empty($order['design_file'])):
        $ext = strtolower(pathinfo($order['design_file'], PATHINFO_EXTENSION));
        $fileUrl = base_url('uploads/kv_suite/designs/' . $order['design_file']);
    ?>
    <div style="margin-bottom:14px;">
        <strong>Lampiran Desain:</strong> <?php echo html_escape($order['design_file']); ?><br/>
        <?php if (in_array($ext, ['jpg','jpeg','png','gif','webp'], true)): ?>
            <img src="<?php echo $fileUrl; ?>" style="max-width:100%;max-height:260px;margin-top:8px;border:1px solid #ccc;" />
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <strong>Checklist Pengerjaan Workshop:</strong>
    <div class="checklist">
        <span>[ ] Desain & ACC Klien</span>
        <span>[ ] Cutting Laser / Bahan</span>
        <span>[ ] Cetak UV Print</span>
        <span>[ ] QC & Finishing / Box</span>
        <span>[ ] Packing & Siap Kirim</span>
    </div>

    <div class="sign-row">
        <div class="sign-col">Admin / Order<div class="sign-line">( ________________ )</div></div>
        <div class="sign-col">Operator Produksi<div class="sign-line">( ________________ )</div></div>
        <div class="sign-col">QC / Packing<div class="sign-line">( ________________ )</div></div>
    </div>

    <?php
    $spkScanUrl = admin_url('kv_suite/kv_ops/spk_scan/' . (int) $order['id']);
    $spkQrSvg = function_exists('kv_qr_svg') ? kv_qr_svg($spkScanUrl, 2, '#071A3F') : '';
    if ($spkQrSvg !== ''):
    ?>
    <div style="display:flex;align-items:center;gap:12px;margin-top:20px;padding-top:12px;border-top:1px dashed #94a3b8;">
        <div style="flex-shrink:0;"><?php echo $spkQrSvg; ?></div>
        <div style="font-size:11.5px;color:#334155;line-height:1.45;">
            <strong style="color:#071a3f;">Scan QR Operator Workshop</strong><br />
            Scan dengan kamera HP untuk langsung memperbarui tahap produksi SPK <strong><?php echo html_escape($order['spk_number']); ?></strong> di Board Kanban.
        </div>
    </div>
    <?php endif; ?>
</div>
</body>
</html>
