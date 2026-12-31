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
                                <h3 class="no-margin bold"><i class="fa-solid fa-cart-shopping text-primary" aria-hidden="true"></i> Order Cepat Klien &amp; Reseller</h3>
                                <p class="text-muted mtop5 no-margin">Daftar permintaan order yang dikirim langsung dari Portal Klien &amp; Reseller.</p>
                            </div>
                            <div class="btn-group btn-group-sm">
                                <a href="<?php echo admin_url('kv_suite/kv_ops/reseller_orders'); ?>" class="btn <?php echo $status === '' ? 'btn-primary' : 'btn-default'; ?>">Semua</a>
                                <a href="<?php echo admin_url('kv_suite/kv_ops/reseller_orders?status=pending'); ?>" class="btn <?php echo $status === 'pending' ? 'btn-warning' : 'btn-default'; ?>">Menunggu</a>
                                <a href="<?php echo admin_url('kv_suite/kv_ops/reseller_orders?status=processed'); ?>" class="btn <?php echo $status === 'processed' ? 'btn-success' : 'btn-default'; ?>">Diproses</a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Klien / Reseller</th>
                                        <th>Produk</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-right">Estimasi Total</th>
                                        <th>Catatan</th>
                                        <th>Status</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($orders)): ?>
                                        <tr><td colspan="8" class="text-center text-muted">Belum ada permintaan order dari portal reseller.</td></tr>
                                    <?php else: foreach ($orders as $o):
                                        $stLbl = $o['status'] === 'processed' ? 'label-success' : ($o['status'] === 'cancelled' ? 'label-danger' : 'label-warning');
                                        $stTxt = $o['status'] === 'processed' ? 'Diproses' : ($o['status'] === 'cancelled' ? 'Dibatalkan' : 'Menunggu');
                                        $waNum = function_exists('kv_format_wa_phone') ? kv_format_wa_phone($o['client_phone'] ?? '') : '';
                                    ?>
                                    <tr>
                                        <td><?php echo _dt($o['created_at']); ?></td>
                                        <td>
                                            <a href="<?php echo admin_url('clients/client/' . (int) $o['client_id']); ?>"><strong><?php echo html_escape($o['client_name'] ?: '-'); ?></strong></a>
                                            <?php if ($waNum !== ''): ?>
                                                <a href="https://wa.me/<?php echo html_escape($waNum); ?>" target="_blank" class="btn btn-success btn-xs mleft5"><i class="fa-brands fa-whatsapp"></i></a>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo html_escape($o['product_name']); ?></strong></td>
                                        <td class="text-center bold"><?php echo (int) $o['qty']; ?></td>
                                        <td class="text-right bold"><?php echo kv_rupiah($o['total_estimate']); ?></td>
                                        <td><?php echo html_escape($o['notes'] ?: '-'); ?></td>
                                        <td><span class="label <?php echo $stLbl; ?>"><?php echo $stTxt; ?></span></td>
                                        <td class="text-right" style="white-space:nowrap;">
                                            <a href="<?php echo admin_url('invoices/invoice?customer_id=' . (int) $o['client_id']); ?>" class="btn btn-primary btn-xs"><i class="fa-solid fa-file-invoice"></i> + Invoice</a>
                                            <?php if ($o['status'] !== 'processed'): ?>
                                                <a href="<?php echo admin_url('kv_suite/kv_ops/update_reseller_order/' . (int) $o['id'] . '/processed'); ?>" class="btn btn-success btn-xs"><i class="fa-solid fa-check"></i> Selesai</a>
                                            <?php endif; ?>
                                            <?php if ($o['status'] !== 'cancelled'): ?>
                                                <a href="<?php echo admin_url('kv_suite/kv_ops/update_reseller_order/' . (int) $o['id'] . '/cancelled'); ?>" class="btn btn-default btn-xs">Batal</a>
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
<?php init_tail(); ?>
</body>
</html>
