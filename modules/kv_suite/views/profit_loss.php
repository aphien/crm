<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$kvCompanyName = get_option('invoice_company_name') ?: get_option('companyname') ?: 'Karya Veteran';
$kvDarkLogo    = trim((string) get_option('company_logo_dark'));
$kvMainLogo    = trim((string) get_option('company_logo'));
$kvLogoUrl     = ($kvDarkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $kvDarkLogo))
    ? base_url('uploads/company/' . $kvDarkLogo)
    : (($kvMainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $kvMainLogo)) ? base_url('uploads/company/' . $kvMainLogo) : '');
$kvPeriodLbl   = 'Tahun ' . (int) $pl['year'];
if (!empty($pl['month'])) {
    foreach ($pl['months'] as $pm) {
        if ((int) $pm['month'] === (int) $pl['month']) {
            $kvPeriodLbl = $pm['label'] . ' ' . (int) $pl['year'];
            break;
        }
    }
}
?>
<style>
.kv-pl-print-hdr { display: none; }
@media print {
    @page { size: A4 portrait; margin: 12mm; }
    #header, #menu, .kv-no-print, .kv-mobile-dock, .kv-mob-nav, .kv-ay-mobile-bar, .kv-sidebar-backdrop, #top_search, .breadcrumb { display: none !important; }
    html, body, #wrapper, .content, .panel_s, .panel-body {
        background: #ffffff !important;
        color: #0f172a !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        min-height: 0 !important;
        box-shadow: none !important;
        border: none !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .kv-pl-print-hdr {
        display: flex !important;
        align-items: center;
        justify-content: space-between;
        border-bottom: 2px solid #071a3f;
        padding-bottom: 10px;
        margin-bottom: 14px;
    }
    .kv-pl-print-hdr img { max-height: 44px; width: auto; }
    .kv-pay-kpi-grid {
        display: grid !important;
        grid-template-columns: repeat(4, 1fr) !important;
        gap: 8px !important;
        margin-bottom: 14px !important;
    }
    .kv-pay-kpi {
        border: 1px solid #cbd5e1 !important;
        background: #f8fafc !important;
        padding: 8px 10px !important;
        border-radius: 8px !important;
        box-shadow: none !important;
    }
    .kv-pay-kpi-ic { display: none !important; }
    .kv-pay-kpi-val { font-size: 13px !important; color: #0f172a !important; }
    .kv-pay-kpi-lbl, .kv-pay-kpi-sub { font-size: 10px !important; color: #475569 !important; }
    .row > .col-md-8, .row > .col-md-4 { width: 100% !important; float: none !important; padding: 0 !important; }
    .table-responsive { overflow: visible !important; border: none !important; }
    table.table { font-size: 10.5px !important; border-collapse: collapse !important; width: 100% !important; margin-bottom: 12px !important; }
    table.table th { background: #071a3f !important; color: #ffffff !important; padding: 5px 6px !important; border: 1px solid #071a3f !important; }
    table.table td { padding: 4px 6px !important; border: 1px solid #cbd5e1 !important; color: #0f172a !important; }
}
</style>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="kv-pl-print-hdr">
                            <div style="display:flex;align-items:center;gap:12px;">
                                <?php if ($kvLogoUrl !== ''): ?><img src="<?php echo html_escape($kvLogoUrl); ?>" alt="Logo" /><?php endif; ?>
                                <div>
                                    <div style="font-size:15px;font-weight:800;color:#071a3f;"><?php echo html_escape($kvCompanyName); ?></div>
                                    <div style="font-size:11px;color:#475569;">Laporan Laba Rugi Bersih (Profit &amp; Loss)</div>
                                </div>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-size:12px;font-weight:700;color:#0f172a;">Periode: <?php echo html_escape($kvPeriodLbl); ?></div>
                                <div style="font-size:10px;color:#64748b;">Dicetak: <?php echo date('d/m/Y H:i'); ?></div>
                            </div>
                        </div>
                        <div class="kv-no-print" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
                            <div>
                                <h3 class="no-margin bold"><i class="fa-solid fa-chart-line text-primary" aria-hidden="true"></i> Laporan Laba Rugi Bersih (Profit &amp; Loss)</h3>
                                <p class="text-muted mtop5 no-margin">Rekap otomatis Kas Masuk (Invoice) dikurangi Pengeluaran HPP/Vendor dan Gaji Karyawan.</p>
                            </div>
                            <form method="get" action="<?php echo admin_url('kv_suite/kv_ops/profit_loss'); ?>" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                <select name="month" class="form-control input-sm">
                                    <option value="0" <?php echo $pl['month'] == 0 ? 'selected' : ''; ?>>Semua Bulan (1 Tahun)</option>
                                    <?php foreach ($pl['months'] as $m): ?>
                                        <option value="<?php echo $m['month']; ?>" <?php echo $pl['month'] == $m['month'] ? 'selected' : ''; ?>><?php echo html_escape($m['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <select name="year" class="form-control input-sm">
                                    <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 4; $y--): ?>
                                        <option value="<?php echo $y; ?>" <?php echo $pl['year'] == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                                    <?php endfor; ?>
                                </select>
                                <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Terapkan</button>
                                <a href="<?php echo admin_url('kv_suite/kv_ops/export_profit_loss_csv?year=' . (int) $pl['year']); ?>" class="btn btn-success btn-sm"><i class="fa-solid fa-file-excel"></i> Export CSV/Excel</a>
                                <button type="button" onclick="window.print()" class="btn btn-default btn-sm"><i class="fa-solid fa-print"></i> Cetak</button>
                            </form>
                        </div>

                        <div class="kv-pay-kpi-grid mbot20">
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic is-green"><i class="fa-solid fa-arrow-trend-up"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Kas Masuk (Omzet)</div>
                                    <div class="kv-pay-kpi-val"><?php echo kv_rupiah($pl['revenue']); ?></div>
                                    <div class="kv-pay-kpi-sub">Total pembayaran invoice</div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic is-amber"><i class="fa-solid fa-receipt"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Pengeluaran &amp; HPP</div>
                                    <div class="kv-pay-kpi-val"><?php echo kv_rupiah($pl['expenses']); ?></div>
                                    <div class="kv-pay-kpi-sub">Operasional &amp; vendor bahan</div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic"><i class="fa-solid fa-money-check-dollar"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Gaji Karyawan</div>
                                    <div class="kv-pay-kpi-val"><?php echo kv_rupiah($pl['payroll']); ?></div>
                                    <div class="kv-pay-kpi-sub">Slip gaji terverifikasi</div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic <?php echo $pl['net_profit'] >= 0 ? 'is-green' : 'is-amber'; ?>"><i class="fa-solid fa-sack-dollar"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Laba Bersih (Margin <?php echo $pl['margin_pct']; ?>%)</div>
                                    <div class="kv-pay-kpi-val <?php echo $pl['net_profit'] >= 0 ? 'text-success' : 'text-danger'; ?>"><?php echo kv_rupiah($pl['net_profit']); ?></div>
                                    <div class="kv-pay-kpi-sub">Tahun <?php echo (int) $pl['year']; ?></div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-8">
                                <h4 class="bold mbot10">Rincian Laba Rugi Bulanan (<?php echo (int) $pl['year']; ?>)</h4>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th>Bulan</th>
                                                <th class="text-right">Kas Masuk</th>
                                                <th class="text-right">Pengeluaran / HPP</th>
                                                <th class="text-right">Gaji</th>
                                                <th class="text-right">Laba Bersih</th>
                                                <th class="text-right">Margin</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pl['months'] as $m): ?>
                                            <tr class="<?php echo $pl['month'] == $m['month'] ? 'info' : ''; ?>">
                                                <td><strong><?php echo html_escape($m['label']); ?></strong></td>
                                                <td class="text-right"><?php echo kv_rupiah($m['revenue']); ?></td>
                                                <td class="text-right"><?php echo kv_rupiah($m['expenses']); ?></td>
                                                <td class="text-right"><?php echo kv_rupiah($m['payroll']); ?></td>
                                                <td class="text-right bold <?php echo $m['net_profit'] >= 0 ? 'text-success' : 'text-danger'; ?>"><?php echo kv_rupiah($m['net_profit']); ?></td>
                                                <td class="text-right"><?php echo $m['margin_pct']; ?>%</td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <h4 class="bold mbot10">Komposisi Pengeluaran Terbesar</h4>
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Kategori</th>
                                                <th class="text-right">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($pl['exp_by_cat'])): ?>
                                                <tr><td colspan="2" class="text-muted text-center">Belum ada pengeluaran pada periode ini.</td></tr>
                                            <?php else: foreach ($pl['exp_by_cat'] as $ec): ?>
                                                <tr>
                                                    <td><strong><?php echo html_escape($ec['category']); ?></strong> <small class="text-muted">(<?php echo (int) $ec['cnt']; ?>x)</small></td>
                                                    <td class="text-right"><?php echo kv_rupiah($ec['total']); ?></td>
                                                </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
