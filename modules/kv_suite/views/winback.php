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
                                <h3 class="no-margin bold"><i class="fa-brands fa-whatsapp text-success" aria-hidden="true"></i> Follow-Up Pelanggan Lama (Win-Back)</h3>
                                <p class="text-muted mtop5 no-margin">Hubungi kembali klien potensial yang sudah lama tidak repeat order dengan pesan WhatsApp personal 1-klik.</p>
                            </div>
                            <div class="btn-group btn-group-sm">
                                <?php foreach ([60, 90, 180, 365] as $d): ?>
                                    <a href="<?php echo admin_url('kv_suite/kv_ops/winback?days=' . $d); ?>" class="btn <?php echo $days == $d ? 'btn-primary' : 'btn-default'; ?>">&gt; <?php echo $d; ?> Hari</a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group mbot15">
                            <label>Template Pesan Promo / Sapaan (gunakan <code>{nama_klien}</code> untuk nama otomatis)</label>
                            <textarea id="kv_wb_tpl" class="form-control" rows="2">Halo {nama_klien}, salam hangat dari Karya Veteran (Pusat Jual Plakat). Bila ada kebutuhan plakat, piala, atau souvenir acara dalam waktu dekat, kami siap bantu dengan harga spesial pelanggan setia!</textarea>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Nama Klien / Instansi</th>
                                        <th>No. WhatsApp</th>
                                        <th>Order Terakhir</th>
                                        <th class="text-center">Total Order</th>
                                        <th class="text-right">Total Nilai Transaksi</th>
                                        <th class="text-right">Aksi WA</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($clients)): ?>
                                        <tr><td colspan="6" class="text-center text-muted">Tidak ada pelanggan lama pada rentang &gt; <?php echo (int) $days; ?> hari.</td></tr>
                                    <?php else: foreach ($clients as $cl):
                                        $waNum = function_exists('kv_format_wa_phone') ? kv_format_wa_phone($cl['phonenumber'] ?? '') : preg_replace('/[^0-9]/', '', (string) ($cl['phonenumber'] ?? ''));
                                    ?>
                                    <tr>
                                        <td>
                                            <a href="<?php echo admin_url('clients/client/' . (int) $cl['userid']); ?>"><strong><?php echo html_escape($cl['company']); ?></strong></a>
                                            <?php if (!empty($cl['contacted_recently'])): ?><span class="label label-success mleft5">Sudah Dihubungi</span><?php endif; ?>
                                        </td>
                                        <td><?php echo html_escape($cl['phonenumber']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($cl['last_order_date'])); ?> <small class="text-muted">(<?php echo (int) $cl['days_inactive']; ?> hari lalu)</small></td>
                                        <td class="text-center"><?php echo (int) $cl['total_orders']; ?>x</td>
                                        <td class="text-right bold"><?php echo kv_rupiah($cl['lifetime_value']); ?></td>
                                        <td class="text-right">
                                            <button type="button" class="btn btn-success btn-xs kv-wb-send" data-phone="<?php echo html_escape($waNum); ?>" data-name="<?php echo html_escape($cl['company']); ?>">
                                                <i class="fa-brands fa-whatsapp"></i> Kirim Sapaan WA
                                            </button>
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
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.kv-wb-send').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var phone = btn.getAttribute('data-phone') || '';
            var name  = btn.getAttribute('data-name') || 'Bapak/Ibu';
            var tplEl = document.getElementById('kv_wb_tpl');
            var tpl   = tplEl ? tplEl.value : '';
            var msg   = tpl.replace(/\{nama_klien\}/gi, name);
            window.open('https://wa.me/' + encodeURIComponent(phone) + '?text=' + encodeURIComponent(msg), '_blank');
        });
    });
});
</script>
<?php init_tail(); ?>
</body>
</html>
