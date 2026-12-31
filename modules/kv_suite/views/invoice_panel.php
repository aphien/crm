<?php
defined('BASEPATH') or exit('No direct script access allowed');
$isPartiallyPaid = ((int) ($invoice->status ?? 0) === 3); // Invoices_model::STATUS_PARTIALLY
?>
<div class="clearfix"></div>
<div class="kv-iq-wrap" id="kv-invoice-suite-panel">
    <div class="kv-iq-panel">
        <!-- Header + Financial & WA Summary -->
        <div class="kv-iq-head">
            <div class="kv-iq-title-row">
                <span class="kv-iq-icon-badge" aria-hidden="true"><i class="fa-solid fa-bolt"></i></span>
                <div class="kv-iq-title-text">
                    <h4>Aksi Cepat Karya Veteran <span class="kv-iq-inv-tag"><?php echo html_escape($inv_number); ?></span></h4>
                    <div class="kv-iq-meta-pills">
                        <span><i class="fa-brands fa-whatsapp text-success"></i> <?php echo html_escape($phone ?: 'WA belum diisi'); ?></span>
                        <?php if ($isPartiallyPaid): ?>
                            <span>DP Dibayar: <strong><?php echo kv_rupiah($paid_total); ?></strong></span>
                            <span>Sisa: <strong class="<?php echo $remaining_total > 0 ? 'text-danger' : 'text-success'; ?>"><?php echo kv_rupiah($remaining_total); ?></strong></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="kv-iq-wa-bar">
                <button type="button" class="btn btn-success btn-sm kv-inv-wa-btn" data-tpl="invoice_send">
                    <i class="fa-brands fa-whatsapp"></i> Kirim Invoice
                </button>
                <?php if ($remaining_total > 0): ?>
                    <button type="button" class="btn btn-warning btn-sm kv-inv-wa-btn" data-tpl="payment_reminder">
                        <i class="fa-solid fa-bell"></i> <?php echo $isPartiallyPaid ? 'Tagih Pelunasan DP' : 'Tagih Pembayaran'; ?>
                    </button>
                <?php else: ?>
                    <button type="button" class="btn btn-info btn-sm kv-inv-wa-btn" data-tpl="payment_receipt">
                        <i class="fa-solid fa-circle-check"></i> Kwitansi Lunas
                    </button>
                <?php endif; ?>
                <?php if (!empty($production)): ?>
                    <button type="button" class="btn btn-default btn-sm kv-inv-wa-btn" data-tpl="production_update">
                        <i class="fa-solid fa-gears"></i> Update Produksi
                    </button>
                <?php endif; ?>
                <?php if (!empty($shipment) && !empty($shipment['tracking_number'])): ?>
                    <button type="button" class="btn btn-primary btn-sm kv-inv-wa-btn" data-tpl="shipping_resi">
                        <i class="fa-solid fa-truck-fast"></i> Kirim Resi
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Collapsible WA Message Composer -->
        <div id="kv-inv-wa-box" class="kv-iq-wa-composer" style="display:none;">
            <div class="kv-iq-wa-top">
                <div class="kv-iq-wa-phone-col">
                    <label for="kv-inv-wa-phone">Nomor WhatsApp Tujuan</label>
                    <input type="text" id="kv-inv-wa-phone" class="form-control input-sm" value="<?php echo html_escape($phone); ?>" placeholder="0812xxxxxxxx" />
                </div>
                <div class="kv-iq-wa-btns">
                    <button type="button" id="kv-inv-wa-send-now" class="btn btn-success btn-sm">
                        <i class="fa-solid fa-paper-plane"></i> Kirim (<?php echo ($settings['wa_mode'] ?? 'wa_me') === 'api' ? 'Mode API' : 'WhatsApp'; ?>)
                    </button>
                    <button type="button" class="btn btn-default btn-sm" onclick="$('#kv-inv-wa-box').slideUp();">Tutup</button>
                </div>
            </div>
            <div class="mtop10">
                <textarea id="kv-inv-wa-msg" rows="5" class="form-control"></textarea>
            </div>
        </div>

        <!-- Two Adaptive Sub-Cards: Production SPK & Shipping/Resi -->
        <div class="kv-iq-cards">
            <!-- Card 1: Produksi & SPK -->
            <div class="kv-iq-subcard">
                <div class="kv-iq-subhead">
                    <i class="fa-solid fa-gears text-primary"></i>
                    <span>Tracking Produksi &amp; SPK</span>
                </div>
                <?php if (!empty($production)): ?>
                    <?php $stMeta = $stages[$production['stage']] ?? ['label' => $production['stage'], 'color' => '#475569']; ?>
                    <div class="kv-iq-spk-summary">
                        <div class="kv-iq-spk-row">
                            <strong><?php echo html_escape($production['spk_number']); ?></strong>
                            <span class="label" style="background:<?php echo html_escape($stMeta['color']); ?>;"><?php echo html_escape($stMeta['label']); ?></span>
                        </div>
                        <?php if (!empty($production['deadline_date'])): ?>
                            <div class="kv-iq-spk-dl"><i class="fa-regular fa-calendar"></i> Target Deadline: <strong><?php echo date('d/m/Y', strtotime($production['deadline_date'])); ?></strong></div>
                        <?php endif; ?>
                    </div>
                    <div class="kv-iq-subactions">
                        <a href="<?php echo admin_url('kv_suite/print_spk/' . $production['id']); ?>" target="_blank" class="btn btn-default btn-sm"><i class="fa-solid fa-print"></i> Cetak SPK</a>
                        <a href="<?php echo admin_url('kv_suite/production'); ?>" class="btn btn-info btn-sm"><i class="fa-solid fa-table-columns"></i> Board Kanban</a>
                        <a href="<?php echo site_url('work'); ?>" target="_blank" class="btn btn-default btn-sm"><i class="fa-solid fa-display"></i> Live /work</a>
                    </div>
                <?php else: ?>
                    <?php echo form_open(admin_url('kv_suite/create_spk')); ?>
                        <input type="hidden" name="invoice_id" value="<?php echo (int) $invoice->id; ?>" />
                        <input type="hidden" name="from_invoice" value="1" />
                        <input type="hidden" name="redirect_to" value="<?php echo admin_url('invoices/list_invoices/' . $invoice->id); ?>" />
                        <div class="kv-iq-form-field">
                            <label for="kv_iq_spk_dl">Target Deadline Produksi</label>
                            <input type="date" id="kv_iq_spk_dl" name="deadline_date" class="form-control input-sm" value="<?php echo date('Y-m-d', strtotime('+5 days')); ?>" />
                        </div>
                        <div class="kv-iq-subactions">
                            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Buat SPK Produksi</button>
                            <a href="<?php echo admin_url('kv_suite/production'); ?>" class="btn btn-default btn-sm"><i class="fa-solid fa-table-columns"></i> Lihat Board</a>
                        </div>
                    <?php echo form_close(); ?>
                <?php endif; ?>
            </div>

            <!-- Card 2: Pengiriman, Resi & Label A6 -->
            <div class="kv-iq-subcard">
                <div class="kv-iq-subhead">
                    <i class="fa-solid fa-truck-fast text-info"></i>
                    <span>Pengiriman, Resi &amp; Label A6</span>
                </div>
                <?php echo form_open(admin_url('kv_suite/save_shipment')); ?>
                    <input type="hidden" name="id" value="<?php echo !empty($shipment['id']) ? (int) $shipment['id'] : ''; ?>" />
                    <input type="hidden" name="invoice_id" value="<?php echo (int) $invoice->id; ?>" />
                    <input type="hidden" name="client_id" value="<?php echo (int) $invoice->clientid; ?>" />
                    <input type="hidden" name="recipient_name" value="<?php echo html_escape($shipment['recipient_name'] ?? ($client->company ?? '')); ?>" />
                    <input type="hidden" name="recipient_phone" value="<?php echo html_escape($shipment['recipient_phone'] ?? $phone); ?>" />
                    <input type="hidden" name="recipient_address" value="<?php echo html_escape($shipment['recipient_address'] ?? ($client->address ?? '')); ?>" />
                    <input type="hidden" name="redirect_to" value="<?php echo admin_url('invoices/list_invoices/' . $invoice->id); ?>" />
                    <div class="kv-iq-ship-grid">
                        <div class="kv-iq-form-field">
                            <label for="kv_iq_courier">Kurir / Ekspedisi</label>
                            <select id="kv_iq_courier" name="courier" class="form-control input-sm">
                                <?php foreach ($couriers as $cr): ?>
                                    <option value="<?php echo html_escape($cr); ?>" <?php echo (($shipment['courier'] ?? '') === $cr) ? 'selected' : ''; ?>><?php echo html_escape($cr); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="kv-iq-form-field">
                            <label for="kv_iq_status">Status Kirim</label>
                            <select id="kv_iq_status" name="status" class="form-control input-sm">
                                <?php foreach ($shipment_statuses as $sk => $sm): ?>
                                    <option value="<?php echo $sk; ?>" <?php echo (($shipment['status'] ?? 'packing') === $sk) ? 'selected' : ''; ?>><?php echo html_escape($sm['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="kv-iq-form-field kv-iq-ship-resi">
                            <label for="kv_iq_resi">Nomor Resi Pengiriman</label>
                            <input type="text" id="kv_iq_resi" name="tracking_number" class="form-control input-sm" placeholder="Masukkan nomor resi ekspedisi..." value="<?php echo html_escape($shipment['tracking_number'] ?? ''); ?>" />
                        </div>
                    </div>
                    <div class="kv-iq-subactions">
                        <button type="submit" class="btn btn-info btn-sm"><i class="fa-solid fa-floppy-disk"></i> Simpan Resi</button>
                        <?php if (!empty($shipment['id'])): ?>
                            <a href="<?php echo admin_url('kv_suite/print_label/' . $shipment['id']); ?>" target="_blank" class="btn btn-default btn-sm"><i class="fa-solid fa-barcode"></i> Label A6</a>
                            <a href="<?php echo admin_url('kv_suite/print_surat_jalan/' . $shipment['id']); ?>" target="_blank" class="btn btn-default btn-sm"><i class="fa-solid fa-file-lines"></i> Surat Jalan</a>
                        <?php endif; ?>
                    </div>
                <?php echo form_close(); ?>
            </div>
        </div>
    </div>
</div>
<script>
(function() {
    var kvTemplates = <?php echo json_encode($rendered_templates); ?>;
    var kvCategory = 'invoice';
    $('.kv-inv-wa-btn').off('click').on('click', function() {
        var slug = $(this).data('tpl');
        kvCategory = slug;
        $('#kv-inv-wa-msg').val(kvTemplates[slug] || '');
        $('#kv-inv-wa-box').slideDown(180);
    });
    $('#kv-inv-wa-send-now').off('click').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true);
        $.post(admin_url + 'kv_suite/send_wa', {
            phone: $('#kv-inv-wa-phone').val(),
            message: $('#kv-inv-wa-msg').val(),
            category: kvCategory,
            invoice_id: <?php echo (int) $invoice->id; ?>,
            client_id: <?php echo (int) $invoice->clientid; ?>
        }).done(function(resp) {
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (!data.success) {
                alert_float('warning', data.message || 'Gagal memproses WhatsApp');
                return;
            }
            if (data.mode === 'wa_me' && data.wa_url) {
                window.open(data.wa_url, '_blank');
            }
            alert_float('success', data.message || 'Berhasil!');
        }).fail(function() {
            alert_float('danger', 'Koneksi gagal saat memproses WhatsApp. Silakan coba lagi.');
        }).always(function() {
            btn.prop('disabled', false);
        });
    });
})();
</script>
