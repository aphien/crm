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
                                <h3 class="no-margin bold"><i class="fa-solid fa-trophy text-primary" aria-hidden="true"></i> Performa &amp; Bonus Staf / Reseller</h3>
                                <p class="text-muted mtop5 no-margin">Hitung otomatis produktivitas SPK staf workshop (bonus terhubung ke Gaji Karyawan) dan omzet komisi Reseller.</p>
                            </div>
                            <form method="get" action="<?php echo admin_url('kv_suite/kv_ops/performance'); ?>" class="form-inline" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                <input type="month" name="period" value="<?php echo html_escape($perf['period_month']); ?>" class="form-control input-sm" />
                                <div class="input-group input-group-sm">
                                    <span class="input-group-addon">Bonus/SPK</span>
                                    <input type="number" name="spk_bonus" value="<?php echo (int) $perf['spk_bonus']; ?>" class="form-control" style="width:95px;" />
                                </div>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-addon">Komisi %</span>
                                    <input type="number" step="0.5" name="comm_pct" value="<?php echo (float) $perf['commission_pct']; ?>" class="form-control" style="width:70px;" />
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-calculator"></i> Hitung</button>
                                <a href="<?php echo admin_url('kv_suite/payroll'); ?>" class="btn btn-success btn-sm"><i class="fa-solid fa-money-check-dollar"></i> Buka Gaji Karyawan</a>
                            </form>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <h4 class="bold mbot10"><i class="fa-solid fa-gears"></i> Performa Staf / Desainer / Operator (<?php echo html_escape($perf['period_month']); ?>)</h4>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th>Nama Staf</th>
                                                <th class="text-center">Total SPK</th>
                                                <th class="text-center">Selesai</th>
                                                <th class="text-right">Estimasi Bonus</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($perf['staff_perf'])): ?>
                                                <tr><td colspan="4" class="text-center text-muted">Belum ada data staf.</td></tr>
                                            <?php else: foreach ($perf['staff_perf'] as $sp): ?>
                                            <tr>
                                                <td><strong><?php echo html_escape($sp['staff_name']); ?></strong></td>
                                                <td class="text-center"><?php echo (int) $sp['total_spk']; ?></td>
                                                <td class="text-center"><span class="label label-success"><?php echo (int) $sp['done_spk']; ?></span></td>
                                                <td class="text-right bold text-success"><?php echo kv_rupiah($sp['suggested_bonus']); ?></td>
                                            </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <h4 class="bold mbot10"><i class="fa-solid fa-store"></i> Peringkat Omzet &amp; Komisi Reseller (<?php echo (float) $perf['commission_pct']; ?>%)</h4>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th>Nama Reseller</th>
                                                <th class="text-center">Order</th>
                                                <th class="text-right">Omzet Masuk</th>
                                                <th class="text-right">Komisi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($perf['reseller_perf'])): ?>
                                                <tr><td colspan="4" class="text-center text-muted">Belum ada akun Reseller aktif pada periode ini.</td></tr>
                                            <?php else: foreach ($perf['reseller_perf'] as $rp): ?>
                                            <tr>
                                                <td>
                                                    <a href="<?php echo admin_url('clients/client/' . (int) $rp['userid']); ?>"><strong><?php echo html_escape($rp['company']); ?></strong></a>
                                                </td>
                                                <td class="text-center"><?php echo (int) $rp['invoice_count']; ?></td>
                                                <td class="text-right"><?php echo kv_rupiah($rp['paid_revenue']); ?></td>
                                                <td class="text-right bold text-primary"><?php echo kv_rupiah($rp['commission_amount']); ?></td>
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
