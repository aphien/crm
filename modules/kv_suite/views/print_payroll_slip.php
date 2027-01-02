<?php defined('BASEPATH') or exit('No direct script access allowed');
$slipList = !empty($slips) && is_array($slips) ? $slips : (isset($slip) ? [$slip] : []);
$isBulk   = count($slipList) > 1;
$compName = ($settings['company_sender_name'] ?? '') ?: (get_option('companyname') ?: 'Karya Veteran (Pusat Jual Plakat)');
$compAddr = ($settings['company_sender_address'] ?? '') ?: get_option('invoice_company_address');
$compPhone = ($settings['company_sender_phone'] ?? '') ?: get_option('invoice_company_phonenumber');
$docTitle = $isBulk
    ? ('Cetak Massal ' . count($slipList) . ' Slip Gaji')
    : ('Slip Gaji - ' . ($slipList[0]['slip_number'] ?? '') . ' - ' . ($slipList[0]['full_name'] ?? ''));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<title><?php echo html_escape($docTitle); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
<style>
@page { size: A5 landscape; margin: 8mm; }
* { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #0f172a; margin: 20px; background: #f1f5f9; font-size: 12px; -webkit-font-smoothing: antialiased; }
.no-print { max-width: 780px; margin: 0 auto 14px; display: flex; justify-content: space-between; align-items: center; gap: 10px; }
.no-print .bulk-info { font-size: 13px; font-weight: 700; color: #334155; }
.no-print button { padding: 9px 18px; font-size: 13px; font-weight: 700; border-radius: 10px; border: 1px solid #071a3f; background: #071a3f; color: #fff; cursor: pointer; }
.slip-sheet { max-width: 780px; margin: 0 auto 20px; background: #fff; border: 1.5px solid #071a3f; border-radius: 10px; padding: 18px 22px; page-break-after: always; break-after: page; }
.slip-sheet:last-child { page-break-after: auto; break-after: auto; margin-bottom: 0; }
.slip-head { display: flex; justify-content: space-between; align-items: center; gap: 16px; border-bottom: 2px solid #071a3f; padding-bottom: 10px; margin-bottom: 12px; }
.brand-row { display: flex; align-items: center; gap: 12px; }
.company-logo { max-height: 54px; max-width: 150px; width: auto; height: auto; object-fit: contain; display: block; }
.doc-title { font-size: 17px; font-weight: 800; color: #071a3f; letter-spacing: 0.4px; }
.status-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 10.5px; font-weight: 800; text-transform: uppercase; background: #e2e8f0; color: #0f172a; margin-top: 4px; }
.status-badge.is-paid { background: #d1fae5; color: #065f46; }
.info-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 18px; margin-bottom: 12px; padding: 9px 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; }
.info-row { display: flex; justify-content: space-between; gap: 8px; padding: 2px 0; font-size: 11.5px; }
.info-row span { color: #475569; }
.cols-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-bottom: 12px; }
.box-tbl { width: 100%; border-collapse: collapse; }
.box-tbl th { background: #071a3f; color: #fff; text-align: left; padding: 6px 9px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px; }
.box-tbl.is-ded th { background: #991b1b; }
.box-tbl td { padding: 5px 9px; border-bottom: 1px solid #e2e8f0; font-size: 11.5px; }
.box-tbl td.num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
.box-tbl tr.tot td { font-weight: 800; background: #f1f5f9; border-top: 1.5px solid #cbd5e1; }
.thp-box { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 14px; border-radius: 8px; background: #071a3f; color: #fff; margin-bottom: 10px; }
.thp-lbl { font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.6px; opacity: 0.85; }
.thp-val { font-size: 20px; font-weight: 800; font-variant-numeric: tabular-nums; }
.terbilang { font-size: 11px; font-style: italic; opacity: 0.92; margin-top: 2px; }
.kasbon-strip { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; padding: 8px 12px; margin-bottom: 10px; background: #fffbeb; border: 1px solid #fcd34d; border-radius: 8px; }
.kasbon-item { display: flex; flex-direction: column; gap: 2px; }
.kasbon-lbl { font-size: 10px; font-weight: 700; text-transform: uppercase; color: #92400e; letter-spacing: 0.3px; }
.kasbon-val { font-size: 12.5px; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums; }
.kasbon-val.is-rem { color: #b91c1c; }
.kasbon-val.is-clear { color: #047857; }
.sign-grid { display: flex; justify-content: space-between; margin-top: 16px; text-align: center; }
.sign-col { width: 34%; font-size: 11.5px; }
.sign-line { border-top: 1px solid #0f172a; margin-top: 40px; padding-top: 4px; font-weight: 700; }
@media print {
    .no-print { display: none !important; }
    body { margin: 0; background: #fff; }
    .slip-sheet { border-radius: 0; max-width: 100%; margin: 0; }
}
</style>
</head>
<body>
<div class="no-print">
    <div class="bulk-info"><?php echo $isBulk ? ('Menampilkan ' . count($slipList) . ' slip gaji siap cetak') : 'Pratinjau Slip Gaji Karyawan'; ?></div>
    <button type="button" onclick="window.print()"><?php echo $isBulk ? ('Cetak Semua (' . count($slipList) . ' Slip)') : 'Cetak Slip Gaji'; ?></button>
</div>
<?php foreach ($slipList as $slip):
    $st = $statuses[$slip['status']] ?? ['label' => $slip['status'], 'class' => 'label-default'];
    $terbilangText = trim(kv_terbilang($slip['net_salary'] ?? 0)) ?: 'Nol';
    $kb = $slip['kasbon_summary'] ?? ['total_advance' => 0, 'total_paid' => 0, 'remaining_active' => 0, 'active_count' => 0];
    $kbRem = (float) ($kb['remaining_active'] ?? 0);
?>
<div class="slip-sheet">
    <div class="slip-head">
        <div class="brand-row">
            <?php if (!empty($company_logo_url)): ?>
                <img src="<?php echo html_escape($company_logo_url); ?>" alt="<?php echo html_escape($compName); ?>" class="company-logo" />
            <?php endif; ?>
            <div>
                <div class="doc-title">SLIP GAJI KARYAWAN</div>
                <div><strong><?php echo html_escape($compName); ?></strong></div>
                <?php if ($compAddr): ?><div style="font-size:10.5px;color:#475569;"><?php echo html_escape($compAddr); ?></div><?php endif; ?>
                <?php if ($compPhone): ?><div style="font-size:10.5px;color:#475569;">Telp/WA: <?php echo html_escape($compPhone); ?></div><?php endif; ?>
            </div>
        </div>
        <div style="text-align:right;">
            <div><strong><?php echo html_escape($slip['slip_number']); ?></strong></div>
            <div>Siklus: <strong><?php echo (($slip['pay_cycle'] ?? 'monthly') === 'weekly') ? 'Gaji Mingguan' : 'Gaji Bulanan'; ?></strong></div>
            <div>Periode: <strong><?php echo html_escape(!empty($slip['period_label']) ? $slip['period_label'] : $slip['period_ym']); ?></strong></div>
            <?php if (!empty($slip['period_start']) && !empty($slip['period_end'])): ?>
                <div style="font-size:10.5px;color:#475569;"><?php echo date('d/m/Y', strtotime($slip['period_start'])); ?> s/d <?php echo date('d/m/Y', strtotime($slip['period_end'])); ?></div>
            <?php endif; ?>
            <span class="status-badge <?php echo $slip['status'] === 'paid' ? 'is-paid' : ''; ?>"><?php echo html_escape($st['label']); ?></span>
        </div>
    </div>

    <div class="info-grid">
        <div>
            <div class="info-row"><span>Nama Karyawan</span><strong><?php echo html_escape($slip['full_name']); ?></strong></div>
            <div class="info-row"><span>Kode / Jabatan</span><strong><?php echo html_escape($slip['employee_code'] . ' / ' . ($slip['position'] ?: '-')); ?></strong></div>
            <div class="info-row"><span>Divisi / Sistem</span><strong><?php echo html_escape(($slip['department'] ?: '-') . ' (' . ($salary_types[$slip['salary_type']] ?? $slip['salary_type']) . ')'); ?></strong></div>
        </div>
        <div>
            <div class="info-row"><span>Kehadiran</span><strong>Hadir <?php echo (int)$slip['work_days']; ?>h | Sakit <?php echo (int)$slip['sick_days']; ?>h | Izin <?php echo (int)$slip['leave_days']; ?>h | Alfa <?php echo (int)$slip['absent_days']; ?>h</strong></div>
            <div class="info-row"><span>Rekening Tujuan</span><strong><?php echo html_escape(trim(($slip['bank_name'] ?: '-') . ' ' . ($slip['bank_account'] ?: ''))); ?></strong></div>
            <div class="info-row"><span>Pembayaran</span><strong><?php echo !empty($slip['paid_at']) ? (date('d/m/Y', strtotime($slip['paid_at'])) . ' (' . ($slip['payment_method'] ?: 'Transfer') . ')') : 'Belum Dibayar'; ?></strong></div>
        </div>
    </div>

    <div class="cols-2">
        <table class="box-tbl">
            <thead><tr><th colspan="2">Rincian Penerimaan</th></tr></thead>
            <tbody>
                <tr><td>Gaji Pokok</td><td class="num"><?php echo kv_rupiah($slip['base_salary']); ?></td></tr>
                <tr><td>Tunjangan Jabatan</td><td class="num"><?php echo kv_rupiah($slip['allowance_position']); ?></td></tr>
                <tr><td>Tunjangan Transport</td><td class="num"><?php echo kv_rupiah($slip['allowance_transport']); ?></td></tr>
                <tr><td>Tunjangan Makan</td><td class="num"><?php echo kv_rupiah($slip['allowance_meal']); ?></td></tr>
                <tr><td>Uang Lembur (<?php echo rtrim(rtrim(number_format((float)$slip['overtime_hours'], 2, '.', ''), '0'), '.'); ?> jam)</td><td class="num"><?php echo kv_rupiah($slip['overtime_pay']); ?></td></tr>
                <tr><td>Bonus / Insentif Produksi</td><td class="num"><?php echo kv_rupiah($slip['bonus_production']); ?></td></tr>
                <tr><td>Pendapatan Lainnya</td><td class="num"><?php echo kv_rupiah($slip['other_allowance']); ?></td></tr>
                <tr class="tot"><td>Total Penerimaan (A)</td><td class="num"><?php echo kv_rupiah($slip['gross_salary']); ?></td></tr>
            </tbody>
        </table>

        <table class="box-tbl is-ded">
            <thead><tr><th colspan="2">Rincian Potongan</th></tr></thead>
            <tbody>
                <tr><td>Potongan Alfa / Keterlambatan</td><td class="num"><?php echo kv_rupiah($slip['deduction_absent']); ?></td></tr>
                <tr><td>Potongan Kasbon / Pinjaman</td><td class="num"><?php echo kv_rupiah($slip['deduction_advance']); ?></td></tr>
                <tr><td>BPJS Kesehatan</td><td class="num"><?php echo kv_rupiah($slip['deduction_bpjs_kes']); ?></td></tr>
                <tr><td>BPJS Ketenagakerjaan</td><td class="num"><?php echo kv_rupiah($slip['deduction_bpjs_tk']); ?></td></tr>
                <tr><td>PPh 21 / Pajak</td><td class="num"><?php echo kv_rupiah($slip['deduction_tax']); ?></td></tr>
                <tr><td>Potongan Lainnya</td><td class="num"><?php echo kv_rupiah($slip['deduction_other']); ?></td></tr>
                <tr><td>&nbsp;</td><td class="num">&nbsp;</td></tr>
                <tr class="tot"><td>Total Potongan (B)</td><td class="num"><?php echo kv_rupiah($slip['total_deductions']); ?></td></tr>
            </tbody>
        </table>
    </div>

    <div class="thp-box">
        <div>
            <div class="thp-lbl">Gaji Bersih Diterima (Take Home Pay = A - B)</div>
            <div class="terbilang">Terbilang: <?php echo html_escape($terbilangText); ?> Rupiah</div>
        </div>
        <div class="thp-val"><?php echo kv_rupiah($slip['net_salary']); ?></div>
    </div>

    <!-- Info Total Kasbon Karyawan -->
    <div class="kasbon-strip">
        <div class="kasbon-item">
            <span class="kasbon-lbl">Total Kasbon</span>
            <span class="kasbon-val"><?php echo kv_rupiah($kb['total_advance'] ?? 0); ?></span>
        </div>
        <div class="kasbon-item">
            <span class="kasbon-lbl">Sudah Dibayar</span>
            <span class="kasbon-val"><?php echo kv_rupiah($kb['total_paid'] ?? 0); ?></span>
        </div>
        <div class="kasbon-item">
            <span class="kasbon-lbl">Potongan Slip Ini</span>
            <span class="kasbon-val"><?php echo kv_rupiah($slip['deduction_advance'] ?? 0); ?></span>
        </div>
        <div class="kasbon-item">
            <span class="kasbon-lbl">Sisa Kasbon Aktif</span>
            <span class="kasbon-val <?php echo $kbRem > 0 ? 'is-rem' : 'is-clear'; ?>"><?php echo kv_rupiah($kbRem); ?></span>
        </div>
    </div>

    <?php if (!empty($slip['notes'])): ?>
        <div style="font-size:11px;margin-bottom:8px;"><strong>Catatan:</strong> <?php echo html_escape($slip['notes']); ?></div>
    <?php endif; ?>

    <div class="sign-grid">
        <div class="sign-col">Disetujui Oleh (HRD / Pimpinan)<div class="sign-line"><?php echo html_escape($compName); ?></div></div>
        <div class="sign-col">Diterima Oleh (Karyawan)<div class="sign-line"><?php echo html_escape($slip['full_name']); ?></div></div>
    </div>
</div>
<?php endforeach; ?>
</body>
</html>
