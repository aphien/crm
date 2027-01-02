<?php defined('BASEPATH') or exit('No direct script access allowed');
$isEmp     = ($report_type === 'employees');
$compName  = ($settings['company_sender_name'] ?? '') ?: (get_option('companyname') ?: 'Karya Veteran');
$compAddr  = ($settings['company_sender_address'] ?? '') ?: get_option('invoice_company_address');
$compPhone = ($settings['company_sender_phone'] ?? '') ?: get_option('invoice_company_phonenumber');
$titleText = $isEmp ? 'REKAP MASTER KARYAWAN & GAJI' : 'REKAP KASBON & PINJAMAN KARYAWAN';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<title><?php echo html_escape($titleText); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
<style>
@page { size: A4 landscape; margin: 10mm; }
* { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #0f172a; margin: 20px; background: #f1f5f9; font-size: 12px; }
.no-print { max-width: 1060px; margin: 0 auto 12px; display: flex; justify-content: space-between; align-items: center; }
.no-print button { padding: 9px 18px; font-size: 13px; font-weight: 700; border-radius: 10px; border: 1px solid #071a3f; background: #071a3f; color: #fff; cursor: pointer; }
.sheet { max-width: 1060px; margin: 0 auto; background: #fff; border: 1.5px solid #cbd5e1; border-radius: 10px; padding: 20px 24px; }
.hdr { display: flex; justify-content: space-between; align-items: center; gap: 16px; border-bottom: 2px solid #071a3f; padding-bottom: 12px; margin-bottom: 16px; }
.brand { display: flex; align-items: center; gap: 12px; }
.brand img { max-height: 50px; max-width: 150px; width: auto; object-fit: contain; }
.doc-title { font-size: 17px; font-weight: 800; color: #071a3f; }
table { width: 100%; border-collapse: collapse; }
th { background: #071a3f; color: #fff; text-align: left; padding: 8px 9px; font-size: 11px; text-transform: uppercase; letter-spacing: .3px; }
td { padding: 7px 9px; border-bottom: 1px solid #e2e8f0; font-size: 11.5px; }
tr:nth-child(even) td { background: #f8fafc; }
.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
tr.tot td { background: #eff6ff !important; font-weight: 800; border-top: 2px solid #071a3f; border-bottom: 2px solid #071a3f; }
.badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; }
.b-ok { background: #d1fae5; color: #065f46; }
.b-warn { background: #fef3c7; color: #92400e; }
.b-off { background: #e2e8f0; color: #475569; }
@media print {
    .no-print { display: none !important; }
    body { margin: 0; background: #fff; }
    .sheet { border: none; border-radius: 0; padding: 0; max-width: 100%; }
}
</style>
</head>
<body>
<div class="no-print">
    <strong><?php echo count($rows); ?> data terpilih siap cetak</strong>
    <button type="button" onclick="window.print()">Cetak Sekarang</button>
</div>
<div class="sheet">
    <div class="hdr">
        <div class="brand">
            <?php if (!empty($company_logo_url)): ?><img src="<?php echo html_escape($company_logo_url); ?>" alt="Logo" /><?php endif; ?>
            <div>
                <div class="doc-title"><?php echo html_escape($titleText); ?></div>
                <div><strong><?php echo html_escape($compName); ?></strong></div>
                <?php if ($compAddr): ?><div style="font-size:10.5px;color:#475569;"><?php echo html_escape($compAddr); ?></div><?php endif; ?>
                <?php if ($compPhone): ?><div style="font-size:10.5px;color:#475569;">Telp/WA: <?php echo html_escape($compPhone); ?></div><?php endif; ?>
            </div>
        </div>
        <div style="text-align:right;font-size:11.5px;color:#475569;">
            <div><strong>Total Data:</strong> <?php echo count($rows); ?></div>
            <div><strong>Dicetak:</strong> <?php echo date('d/m/Y H:i'); ?></div>
        </div>
    </div>

    <?php if ($isEmp):
        $sumBase = 0; $sumTunj = 0; $sumAdv = 0;
    ?>
    <table>
        <thead>
            <tr>
                <th width="34">No</th>
                <th>Kode &amp; Nama</th>
                <th>Jabatan &amp; Divisi</th>
                <th>Sistem</th>
                <th class="num">Gaji Pokok</th>
                <th class="num">Total Tunjangan</th>
                <th class="num">Lembur / Jam</th>
                <th>Rekening &amp; HP</th>
                <th class="num">Sisa Kasbon</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($rows as $em):
                $tunj = (float) $em['allowance_position'] + (float) $em['allowance_transport'] + (float) $em['allowance_meal'];
                $sumBase += (float) $em['base_salary'];
                $sumTunj += $tunj;
                $sumAdv  += (float) ($em['active_advance'] ?? 0);
            ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><strong><?php echo html_escape($em['full_name']); ?></strong><br/><small style="color:#64748b;"><?php echo html_escape($em['employee_code']); ?></small></td>
                <td><?php echo html_escape(($em['position'] ?: '-') . ($em['department'] ? ' / ' . $em['department'] : '')); ?></td>
                <td><?php echo html_escape($salary_types[$em['salary_type']] ?? $em['salary_type']); ?></td>
                <td class="num"><?php echo kv_rupiah($em['base_salary']); ?></td>
                <td class="num"><?php echo kv_rupiah($tunj); ?></td>
                <td class="num"><?php echo kv_rupiah($em['overtime_rate']); ?></td>
                <td><?php echo html_escape(trim(($em['bank_name'] ?: '-') . ' ' . ($em['bank_account'] ?: ''))); ?><br/><small style="color:#64748b;"><?php echo html_escape($em['phone'] ?: '-'); ?></small></td>
                <td class="num" style="color:<?php echo (float)($em['active_advance'] ?? 0) > 0 ? '#b91c1c' : '#64748b'; ?>;font-weight:700;"><?php echo kv_rupiah($em['active_advance'] ?? 0); ?></td>
                <td><span class="badge <?php echo !empty($em['is_active']) ? 'b-ok' : 'b-off'; ?>"><?php echo !empty($em['is_active']) ? 'Aktif' : 'Nonaktif'; ?></span></td>
            </tr>
            <?php endforeach; ?>
            <tr class="tot">
                <td colspan="4">TOTAL (<?php echo count($rows); ?> KARYAWAN)</td>
                <td class="num"><?php echo kv_rupiah($sumBase); ?></td>
                <td class="num"><?php echo kv_rupiah($sumTunj); ?></td>
                <td class="num">-</td>
                <td></td>
                <td class="num" style="color:#b91c1c;"><?php echo kv_rupiah($sumAdv); ?></td>
                <td></td>
            </tr>
        </tbody>
    </table>
    <?php else:
        $sumAmt = 0; $sumPaid = 0; $sumRem = 0;
    ?>
    <table>
        <thead>
            <tr>
                <th width="34">No</th>
                <th width="90">Tanggal</th>
                <th>Karyawan</th>
                <th>Keperluan / Catatan</th>
                <th class="num">Total Pinjaman</th>
                <th class="num">Sudah Dibayar</th>
                <th class="num">Sisa Kasbon</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($rows as $ad):
                $sumAmt  += (float) $ad['amount'];
                $sumPaid += (float) $ad['paid_amount'];
                $sumRem  += (float) $ad['remaining_amount'];
            ?>
            <tr>
                <td><?php echo $no++; ?></td>
                <td><?php echo date('d/m/Y', strtotime($ad['advance_date'])); ?></td>
                <td><strong><?php echo html_escape($ad['full_name']); ?></strong><br/><small style="color:#64748b;"><?php echo html_escape($ad['employee_code'] . ($ad['position'] ? ' | ' . $ad['position'] : '')); ?></small></td>
                <td><?php echo html_escape($ad['reason'] ?: '-'); ?><?php if (!empty($ad['notes'])): ?><br/><small style="color:#64748b;"><?php echo html_escape($ad['notes']); ?></small><?php endif; ?></td>
                <td class="num"><?php echo kv_rupiah($ad['amount']); ?></td>
                <td class="num" style="color:#047857;"><?php echo kv_rupiah($ad['paid_amount']); ?></td>
                <td class="num" style="color:<?php echo (float)$ad['remaining_amount'] > 0 ? '#b91c1c' : '#64748b'; ?>;font-weight:700;"><?php echo kv_rupiah($ad['remaining_amount']); ?></td>
                <td><span class="badge <?php echo $ad['status'] === 'settled' ? 'b-ok' : 'b-warn'; ?>"><?php echo $ad['status'] === 'settled' ? 'Lunas' : 'Aktif / Cicil'; ?></span></td>
            </tr>
            <?php endforeach; ?>
            <tr class="tot">
                <td colspan="4">TOTAL (<?php echo count($rows); ?> DATA KASBON)</td>
                <td class="num"><?php echo kv_rupiah($sumAmt); ?></td>
                <td class="num" style="color:#047857;"><?php echo kv_rupiah($sumPaid); ?></td>
                <td class="num" style="color:#b91c1c;"><?php echo kv_rupiah($sumRem); ?></td>
                <td></td>
            </tr>
        </tbody>
    </table>
    <?php endif; ?>
</div>
</body>
</html>
