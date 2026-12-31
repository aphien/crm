<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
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
