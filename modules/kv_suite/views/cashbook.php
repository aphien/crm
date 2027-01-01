<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$accounts  = $cb['accounts'];
$ledger    = $cb['ledger'];
$dateFrom  = $cb['date_from'];
$dateTo    = $cb['date_to'];
$accFilter = $cb['account'];
?>
<style>
.kv-cb-acc-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-bottom: 16px; }
.kv-cb-acc-card { display: block; text-decoration: none !important; background: var(--ay-card, #fff); border: 1.5px solid var(--ay-border, #e2e8f0); border-radius: 16px; padding: 14px 16px; border-top-width: 4px; transition: transform .14s ease, box-shadow .14s ease; }
.kv-cb-acc-card:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(7, 26, 63, 0.08); }
.kv-cb-acc-card.is-selected { box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2); border-color: #2563eb; }
.kv-cb-acc-name { font-size: 13px; font-weight: 800; color: var(--ay-ink, #0f172a); margin-bottom: 6px; display: flex; align-items: center; justify-content: space-between; }
.kv-cb-acc-bal { font-size: 20px; font-weight: 800; color: var(--ay-ink, #0f172a); margin-bottom: 8px; }
.kv-cb-acc-meta { display: flex; justify-content: space-between; font-size: 11.5px; color: var(--ay-muted, #64748b); border-top: 1px dashed var(--ay-border, #e2e8f0); padding-top: 6px; gap: 6px; }
</style>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="kv-rpt-header mbot15">
                    <div>
                        <h3 class="kv-rpt-title">
                            <span class="kv-rpt-title-ic"><i class="fa-solid fa-wallet" aria-hidden="true"></i></span>
                            Buku Kas &amp; Rekonsiliasi Saldo Rekening
                        </h3>
                        <p class="kv-rpt-sub">Pantau saldo otomatis setiap rekening bank &amp; kas tunai dari pembayaran faktur, pengeluaran, saldo awal, dan pindah buku.</p>
                    </div>
                    <div class="kv-rpt-tabs">
                        <?php if (is_admin() || has_permission('kv_cashbook', '', 'create')): ?>
                        <button type="button" class="kv-rpt-tab is-active" data-toggle="modal" data-target="#kvTransferModal" style="cursor:pointer;"><i class="fa-solid fa-right-left" aria-hidden="true"></i> Pindah Buku</button>
                        <button type="button" class="kv-rpt-tab" data-toggle="modal" data-target="#kvCashEntryModal" style="cursor:pointer;"><i class="fa-solid fa-plus" aria-hidden="true"></i> Saldo Awal / Mutasi</button>
                        <?php endif; ?>
                        <a href="<?php echo admin_url('kv_suite/kv_ops/export_cashbook_csv?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&account=' . urlencode($accFilter)); ?>" class="kv-rpt-tab"><i class="fa-solid fa-file-csv" aria-hidden="true"></i> Ekspor CSV</a>
                    </div>
                </div>

                <!-- 4 Executive KPI Cards -->
                <div class="kv-rpt-kpi-row mbot15" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr));">
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-landmark text-primary" aria-hidden="true"></i> Total Saldo Semua Rekening</div>
                        <div class="kv-rpt-kpi-val"><?php echo kv_rupiah($cb['grand_balance']); ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-arrow-down text-success" aria-hidden="true"></i> Kas Masuk (Periode)</div>
                        <div class="kv-rpt-kpi-val text-success"><?php echo kv_rupiah($cb['period_in']); ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-arrow-up text-danger" aria-hidden="true"></i> Kas Keluar (Periode)</div>
                        <div class="kv-rpt-kpi-val text-danger"><?php echo kv_rupiah($cb['period_out']); ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-scale-balanced text-info" aria-hidden="true"></i> Arus Kas Bersih</div>
                        <div class="kv-rpt-kpi-val" style="color:<?php echo $cb['period_net'] >= 0 ? '#059669' : '#dc2626'; ?>;"><?php echo kv_rupiah($cb['period_net']); ?></div>
                    </div>
                </div>

                <!-- Per-Account Balance Cards -->
                <div class="kv-cb-acc-grid">
                    <?php foreach ($accounts as $ak => $acc):
                        $isSel = ($accFilter === $ak);
                        $cardUrl = admin_url('kv_suite/kv_ops/cashbook?date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo) . '&account=' . ($isSel ? '' : urlencode($ak)));
                    ?>
                    <a href="<?php echo $cardUrl; ?>" class="kv-cb-acc-card<?php echo $isSel ? ' is-selected' : ''; ?>" style="border-top-color:<?php echo html_escape($acc['color']); ?>;">
                        <div class="kv-cb-acc-name">
                            <span><i class="fa-solid fa-building-columns" style="color:<?php echo html_escape($acc['color']); ?>;" aria-hidden="true"></i> <?php echo html_escape($acc['name']); ?></span>
                            <?php if ($isSel): ?><span class="label label-primary">Aktif</span><?php endif; ?>
                        </div>
                        <div class="kv-cb-acc-bal"><?php echo kv_rupiah($acc['balance']); ?></div>
                        <div class="kv-cb-acc-meta">
                            <span class="text-success">+<?php echo kv_rupiah($acc['in_total']); ?></span>
                            <span class="text-danger">-<?php echo kv_rupiah($acc['out_total']); ?></span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>

                <!-- Filter & Chronological Ledger Table -->
                <div class="panel_s">
                    <div class="panel-body">
                        <form method="get" action="<?php echo admin_url('kv_suite/kv_ops/cashbook'); ?>" class="row mbot15" style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:10px;margin:0 0 14px;">
                            <div style="flex:1 1 160px;min-width:140px;">
                                <label class="control-label" style="font-size:12px;">Dari Tanggal</label>
                                <input type="date" name="date_from" class="form-control" value="<?php echo html_escape($dateFrom); ?>" />
                            </div>
                            <div style="flex:1 1 160px;min-width:140px;">
                                <label class="control-label" style="font-size:12px;">Sampai Tanggal</label>
                                <input type="date" name="date_to" class="form-control" value="<?php echo html_escape($dateTo); ?>" />
                            </div>
                            <div style="flex:1 1 200px;min-width:160px;">
                                <label class="control-label" style="font-size:12px;">Filter Rekening</label>
                                <select name="account" class="form-control">
                                    <option value="">Semua Rekening</option>
                                    <?php foreach ($accounts as $ak => $acc): ?>
                                        <option value="<?php echo html_escape($ak); ?>" <?php echo ($accFilter === $ak) ? 'selected' : ''; ?>><?php echo html_escape($acc['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div style="display:flex;gap:6px;">
                                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter" aria-hidden="true"></i> Terapkan</button>
                                <a href="<?php echo admin_url('kv_suite/kv_ops/cashbook'); ?>" class="btn btn-default">Reset</a>
                            </div>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th width="105">Tanggal</th>
                                        <th>Rekening</th>
                                        <th>Sumber</th>
                                        <th>Keterangan</th>
                                        <th class="text-right">Kas Masuk</th>
                                        <th class="text-right">Kas Keluar</th>
                                        <th class="text-center" width="75">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($ledger)): ?>
                                        <tr><td colspan="7" class="text-center text-muted" style="padding:24px;">Belum ada mutasi kas pada periode ini.</td></tr>
                                    <?php else: foreach ($ledger as $row): ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($row['date'])); ?></td>
                                        <td><strong><?php echo html_escape($row['account_name']); ?></strong></td>
                                        <td><span class="label label-<?php echo html_escape($row['source_badge']); ?>"><?php echo html_escape($row['source']); ?></span></td>
                                        <td><?php echo html_escape($row['description']); ?></td>
                                        <td class="text-right bold text-success"><?php echo $row['in'] > 0 ? kv_rupiah($row['in']) : '-'; ?></td>
                                        <td class="text-right bold text-danger"><?php echo $row['out'] > 0 ? kv_rupiah($row['out']) : '-'; ?></td>
                                        <td class="text-center">
                                            <?php if ($row['entry_id'] > 0 && (is_admin() || has_permission('kv_cashbook', '', 'delete'))): ?>
                                                <a href="<?php echo admin_url('kv_suite/kv_ops/delete_cashbook_entry/' . (int) $row['entry_id']); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Hapus mutasi kas manual ini?');" title="Hapus Mutasi"><i class="fa-solid fa-trash" aria-hidden="true"></i></a>
                                            <?php elseif ($row['link'] !== ''): ?>
                                                <a href="<?php echo $row['link']; ?>" class="btn btn-default btn-xs" title="Lihat Transaksi"><i class="fa-solid fa-eye" aria-hidden="true"></i></a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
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

<!-- Modal Pindah Buku Antar Rekening -->
<div class="modal fade" id="kvTransferModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <?php echo form_open(admin_url('kv_suite/kv_ops/transfer_cashbook')); ?>
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa-solid fa-right-left text-primary" aria-hidden="true"></i> Pindah Buku Antar Rekening</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Dari Rekening *</label>
                        <select name="from_account" class="form-control" required>
                            <?php foreach ($accounts as $ak => $acc): ?>
                                <option value="<?php echo html_escape($ak); ?>"><?php echo html_escape($acc['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Ke Rekening *</label>
                        <select name="to_account" class="form-control" required>
                            <?php $idx = 0; foreach ($accounts as $ak => $acc): ?>
                                <option value="<?php echo html_escape($ak); ?>" <?php echo $idx === 1 ? 'selected' : ''; ?>><?php echo html_escape($acc['name']); ?></option>
                            <?php $idx++; endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Tanggal *</label>
                        <input type="date" name="entry_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required />
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Nominal Transfer (Rp) *</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="amount" class="form-control" placeholder="0" required />
                    </div>
                </div>
                <div class="form-group no-mbot">
                    <label>Keterangan</label>
                    <input type="text" name="description" class="form-control" placeholder="Contoh: Tarik tunai operasional workshop" />
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Pindah Buku</button>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>

<!-- Modal Saldo Awal / Mutasi Manual -->
<div class="modal fade" id="kvCashEntryModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <?php echo form_open(admin_url('kv_suite/kv_ops/save_cashbook_entry')); ?>
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa-solid fa-wallet text-success" aria-hidden="true"></i> Catat Saldo Awal / Mutasi Kas Manual</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Rekening *</label>
                        <select name="account_key" class="form-control" required>
                            <?php foreach ($accounts as $ak => $acc): ?>
                                <option value="<?php echo html_escape($ak); ?>"><?php echo html_escape($acc['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Jenis Pencatatan *</label>
                        <select name="entry_type" class="form-control" required>
                            <option value="opening">Saldo Awal Rekening</option>
                            <option value="in">Kas Masuk Manual (Modal / Lainnya)</option>
                            <option value="out">Kas Keluar Manual (Prive / Lainnya)</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Tanggal *</label>
                        <input type="date" name="entry_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required />
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Nominal (Rp) *</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="amount" class="form-control" placeholder="0" required />
                    </div>
                </div>
                <div class="form-group no-mbot">
                    <label>Keterangan</label>
                    <input type="text" name="description" class="form-control" placeholder="Contoh: Saldo awal Januari / Setoran modal" />
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Mutasi</button>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
