<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="kv-page-head">
                            <div class="kv-page-head-info">
                                <h4 class="no-margin bold"><i class="fa-solid fa-truck text-info"></i> Manajemen Pengiriman, Resi, Label A6 &amp; Surat Jalan</h4>
                                <p class="text-muted mtop5 no-margin">Catat &amp; edit kurir/ekspedisi, nomor resi, biaya ongkir, cetak label thermal A6, surat jalan, dan kirim resi ke WhatsApp klien.</p>
                            </div>
                            <div class="kv-page-head-actions">
                                <button type="button" id="kvAddShipBtn" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Tambah Pengiriman / Resi</button>
                            </div>
                        </div>
                        <hr class="hr-panel-heading" />

                        <div class="kv-filter-toolbar mbot15">
                            <div class="kv-live-search-bar">
                                <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                                <input type="search" id="kvShipLiveSearch" class="form-control" placeholder="Cari penerima, no. resi, kurir, atau invoice..." value="<?php echo html_escape($q); ?>" autocomplete="off" />
                                <button type="button" id="kvShipSearchClear" class="kv-ls-btn" aria-label="Bersihkan pencarian" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                            </div>
                            <select id="kvShipStatusFilter" class="form-control kv-filter-select" aria-label="Filter status pengiriman">
                                <option value="">Semua Status</option>
                                <?php foreach ($statuses as $sk => $sm): ?>
                                    <option value="<?php echo $sk; ?>" <?php echo ($status_filter === $sk) ? 'selected' : ''; ?>><?php echo html_escape($sm['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span id="kvShipSearchMeta" class="kv-search-meta"><?php echo count($shipments); ?> data pengiriman</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Penerima &amp; Alamat</th>
                                        <th>Kurir &amp; No. Resi</th>
                                        <th class="text-right">Ongkir</th>
                                        <th>Status</th>
                                        <th class="text-center">Edit, Cetak &amp; WA</th>
                                    </tr>
                                </thead>
                                <tbody id="kvShipTbody">
                                    <?php if (empty($shipments)): ?>
                                        <tr><td colspan="6" class="text-center text-muted">Belum ada data pengiriman. Klik "Tambah Pengiriman / Resi" atau input langsung dari halaman Invoice.</td></tr>
                                    <?php else: foreach ($shipments as $sh):
                                        $st = $statuses[$sh['status']] ?? ['label' => $sh['status'], 'class' => 'label-default'];
                                        $invNo = !empty($sh['invoice_id']) ? (function_exists('format_invoice_number') ? format_invoice_number($sh['invoice_id']) : ('INV-' . $sh['invoice_id'])) : '-';
                                        $waMsg = kv_render_template($ship_tpl['body'] ?? '', [
                                            'nama_klien' => $sh['client_name'] ?: $sh['recipient_name'],
                                            'no_invoice' => $invNo,
                                            'kurir'      => $sh['courier'],
                                            'no_resi'    => $sh['tracking_number'] ?: '-',
                                            'penerima'   => $sh['recipient_name'],
                                            'pengirim'   => $settings['wa_sender_name'] ?? 'Karya Veteran',
                                        ]);
                                        $editPayload = [
                                            'id'                => (int) $sh['id'],
                                            'invoice_id'        => (int) ($sh['invoice_id'] ?? 0),
                                            'client_id'         => (int) ($sh['client_id'] ?? 0),
                                            'recipient_name'    => (string) ($sh['recipient_name'] ?? ''),
                                            'recipient_phone'   => (string) ($sh['recipient_phone'] ?? ''),
                                            'recipient_address' => (string) ($sh['recipient_address'] ?? ''),
                                            'courier'           => (string) ($sh['courier'] ?? ''),
                                            'tracking_number'   => (string) ($sh['tracking_number'] ?? ''),
                                            'shipping_cost'     => (float) ($sh['shipping_cost'] ?? 0),
                                            'status'            => (string) ($sh['status'] ?? 'packing'),
                                            'notes'             => (string) ($sh['notes'] ?? ''),
                                        ];
                                    ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($sh['invoice_id'])): ?>
                                                <a href="<?php echo admin_url('invoices/list_invoices/' . $sh['invoice_id']); ?>" class="bold"><?php echo html_escape($invNo); ?></a>
                                            <?php else: ?>-<?php endif; ?>
                                        </td>
                                        <td>
                                            <strong><?php echo html_escape($sh['recipient_name']); ?></strong>
                                            <?php if (!empty($sh['recipient_phone'])): ?><br/><small><i class="fa-solid fa-phone"></i> <?php echo html_escape($sh['recipient_phone']); ?></small><?php endif; ?>
                                            <?php if (!empty($sh['recipient_address'])): ?><br/><small class="text-muted"><?php echo html_escape($sh['recipient_address']); ?></small><?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $cMeta = kv_courier_logo_meta($sh['courier'] ?? '');
                                            $cLogos = $cMeta['logos'] ?? [];
                                            ?>
                                            <div class="kv-courier-cell">
                                                <?php if (!empty($cLogos)): ?>
                                                    <span class="kv-courier-logo-pill"><img src="<?php echo html_escape($cLogos[0]); ?>" alt="<?php echo html_escape($sh['courier']); ?>" /></span>
                                                <?php endif; ?>
                                                <div>
                                                    <strong><?php echo html_escape($sh['courier']); ?></strong><br/>
                                                    <code><?php echo html_escape($sh['tracking_number'] ?: 'Belum ada resi'); ?></code>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-right"><?php echo kv_rupiah($sh['shipping_cost']); ?></td>
                                        <td><span class="label <?php echo $st['class']; ?>"><?php echo html_escape($st['label']); ?></span></td>
                                        <td class="text-center">
                                            <div class="kv-row-actions">
                                                <button type="button" class="btn btn-warning btn-xs kv-ship-edit-btn"
                                                    data-ship="<?php echo html_escape(json_encode($editPayload)); ?>"
                                                    title="Edit Data Pengiriman, Resi, Label & Surat Jalan">
                                                    <i class="fa-solid fa-pen"></i> Edit
                                                </button>
                                                <a href="<?php echo admin_url('kv_suite/print_label/' . $sh['id']); ?>" target="_blank" class="btn btn-default btn-xs" title="Cetak Label Thermal A6"><i class="fa-solid fa-barcode"></i> Label A6</a>
                                                <a href="<?php echo admin_url('kv_suite/print_surat_jalan/' . $sh['id']); ?>" target="_blank" class="btn btn-info btn-xs" title="Cetak Surat Jalan"><i class="fa-solid fa-file-invoice"></i> Surat Jalan</a>
                                                <?php if (!empty($sh['recipient_phone'])): ?>
                                                <button type="button" class="btn btn-success btn-xs kv-ship-wa-btn"
                                                    data-phone="<?php echo html_escape($sh['recipient_phone']); ?>"
                                                    data-client-id="<?php echo (int) $sh['client_id']; ?>"
                                                    data-invoice-id="<?php echo (int) $sh['invoice_id']; ?>"
                                                    data-message="<?php echo html_escape($waMsg); ?>">
                                                    <i class="fa-brands fa-whatsapp"></i> Kirim Resi
                                                </button>
                                                <?php endif; ?>
                                                <a href="<?php echo admin_url('kv_suite/delete_shipment/' . $sh['id']); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Hapus data pengiriman ini?');" title="Hapus"><i class="fa-solid fa-trash"></i></a>
                                            </div>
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

<!-- Modal Tambah / Edit Pengiriman -->
<div class="modal fade" id="kvShipModal" tabindex="-1" role="dialog" aria-labelledby="kvShipModalTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/save_shipment'), ['id' => 'kvShipForm']); ?>
            <input type="hidden" name="id" id="kv_ship_id" value="" />
            <input type="hidden" name="client_id" id="kv_ship_client_id" value="" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvShipModalTitle"><i class="fa-solid fa-truck"></i> Tambah Data Pengiriman &amp; Resi</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="kv_ship_inv_sel">Hubungkan dengan Invoice (Opsional)</label>
                    <select name="invoice_id" id="kv_ship_inv_sel" class="form-control selectpicker" data-live-search="true">
                        <option value="">-- Pilih Invoice --</option>
                        <?php foreach ($recent_invoices as $inv):
                            $no = function_exists('format_invoice_number') ? format_invoice_number($inv['id']) : ('INV-' . $inv['id']);
                        ?>
                            <option value="<?php echo (int) $inv['id']; ?>" data-client-id="<?php echo (int) $inv['clientid']; ?>" data-name="<?php echo html_escape($inv['client_name']); ?>" data-phone="<?php echo html_escape($inv['client_phone']); ?>">
                                <?php echo html_escape($no . ' - ' . $inv['client_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_ship_name">Nama Penerima *</label>
                            <input type="text" name="recipient_name" id="kv_ship_name" class="form-control" required />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_ship_phone">No. HP / WA Penerima</label>
                            <input type="text" name="recipient_phone" id="kv_ship_phone" class="form-control" placeholder="0812xxxxxxxx" />
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="kv_ship_address">Alamat Lengkap Tujuan</label>
                    <textarea name="recipient_address" id="kv_ship_address" rows="2" class="form-control" placeholder="Jl. ..., Kec. ..., Kota ..."></textarea>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="kv_ship_courier">Kurir / Ekspedisi</label>
                            <select name="courier" id="kv_ship_courier" class="form-control">
                                <?php foreach ($couriers as $cr): ?>
                                    <option value="<?php echo html_escape($cr); ?>"><?php echo html_escape($cr); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="kv_ship_resi">Nomor Resi</label>
                            <input type="text" name="tracking_number" id="kv_ship_resi" class="form-control" placeholder="JNE/JT/SICEPAT..." />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="kv_ship_cost">Biaya Ongkir (Rp)</label>
                            <input type="number" name="shipping_cost" id="kv_ship_cost" class="form-control" value="0" min="0" />
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_ship_status">Status Pengiriman</label>
                            <select name="status" id="kv_ship_status" class="form-control">
                                <?php foreach ($statuses as $sk => $sm): ?>
                                    <option value="<?php echo $sk; ?>"><?php echo html_escape($sm['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_ship_notes">Catatan Packing / Surat Jalan</label>
                            <input type="text" name="notes" id="kv_ship_notes" class="form-control" placeholder="Barang Pecah Belah / Akrilik" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" id="kvShipSaveBtn" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Pengiriman</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
$(function() {
    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    function openAddModal() {
        $('#kvShipModalTitle').html('<i class="fa-solid fa-truck"></i> Tambah Data Pengiriman &amp; Resi');
        $('#kvShipSaveBtn').html('<i class="fa-solid fa-floppy-disk"></i> Simpan Pengiriman');
        $('#kv_ship_id').val('');
        $('#kv_ship_client_id').val('');
        $('#kv_ship_inv_sel').val('').selectpicker('refresh');
        $('#kv_ship_name').val('');
        $('#kv_ship_phone').val('');
        $('#kv_ship_address').val('');
        $('#kv_ship_courier').prop('selectedIndex', 0);
        $('#kv_ship_resi').val('');
        $('#kv_ship_cost').val('0');
        $('#kv_ship_status').val('packing');
        $('#kv_ship_notes').val('');
        $('#kvShipModal').modal('show');
    }

    function openEditModal(d) {
        $('#kvShipModalTitle').html('<i class="fa-solid fa-pen"></i> Edit Data Pengiriman, Resi, Label &amp; Surat Jalan');
        $('#kvShipSaveBtn').html('<i class="fa-solid fa-floppy-disk"></i> Perbarui Pengiriman');
        $('#kv_ship_id').val(d.id || '');
        $('#kv_ship_client_id').val(d.client_id || '');
        $('#kv_ship_inv_sel').val(d.invoice_id ? String(d.invoice_id) : '').selectpicker('refresh');
        $('#kv_ship_name').val(d.recipient_name || '');
        $('#kv_ship_phone').val(d.recipient_phone || '');
        $('#kv_ship_address').val(d.recipient_address || '');
        if (d.courier && $('#kv_ship_courier option[value="' + d.courier.replace(/"/g, '\\"') + '"]').length === 0) {
            $('#kv_ship_courier').append($('<option>', { value: d.courier, text: d.courier }));
        }
        $('#kv_ship_courier').val(d.courier || 'JNE');
        $('#kv_ship_resi').val(d.tracking_number || '');
        $('#kv_ship_cost').val(d.shipping_cost || 0);
        $('#kv_ship_status').val(d.status || 'packing');
        $('#kv_ship_notes').val(d.notes || '');
        $('#kvShipModal').modal('show');
    }

    $('#kvAddShipBtn').on('click', openAddModal);

    $(document).on('click', '.kv-ship-edit-btn', function() {
        var raw = $(this).attr('data-ship');
        try {
            openEditModal(typeof raw === 'string' ? JSON.parse(raw) : raw);
        } catch (e) {}
    });

    $('#kv_ship_inv_sel').on('change', function() {
        if ($('#kv_ship_id').val() !== '') return;
        var opt = $(this).find(':selected');
        if (opt.data('client-id')) $('#kv_ship_client_id').val(opt.data('client-id'));
        if (opt.data('name')) $('#kv_ship_name').val(opt.data('name'));
        if (opt.data('phone')) $('#kv_ship_phone').val(opt.data('phone'));
    });

    $(document).on('click', '.kv-ship-wa-btn', function() {
        var btn = $(this);
        btn.prop('disabled', true);
        $.post(admin_url + 'kv_suite/send_wa', {
            phone: btn.data('phone'),
            message: btn.data('message'),
            category: 'shipping_resi',
            client_id: btn.data('client-id'),
            invoice_id: btn.data('invoice-id')
        }).done(function(resp) {
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (data.success && data.mode === 'wa_me' && data.wa_url) {
                window.open(data.wa_url, '_blank');
            }
            alert_float(data.success ? 'success' : 'warning', data.message || 'Diproses');
        }).always(function() {
            btn.prop('disabled', false);
        });
    });

    // Live AJAX Search & Status Filter
    var shipTimer = null;
    var shipCtrl = null;
    function renderShipRows(rows) {
        var $tb = $('#kvShipTbody');
        if (!rows || !rows.length) {
            $tb.html('<tr><td colspan="6" class="text-center text-muted">Tidak ada data pengiriman yang cocok.</td></tr>');
            return;
        }
        var html = '';
        rows.forEach(function(sh) {
            var payload = JSON.stringify({
                id: sh.id, invoice_id: sh.invoice_id, client_id: sh.client_id,
                recipient_name: sh.recipient_name, recipient_phone: sh.recipient_phone,
                recipient_address: sh.recipient_address, courier: sh.courier,
                tracking_number: sh.tracking_number, shipping_cost: sh.shipping_cost,
                status: sh.status, notes: sh.notes
            });
            html += '<tr>' +
                '<td>' + (sh.invoice_url ? '<a href="' + esc(sh.invoice_url) + '" class="bold">' + esc(sh.inv_number) + '</a>' : '-') + '</td>' +
                '<td><strong>' + esc(sh.recipient_name) + '</strong>' +
                    (sh.recipient_phone ? '<br/><small><i class="fa-solid fa-phone"></i> ' + esc(sh.recipient_phone) + '</small>' : '') +
                    (sh.recipient_address ? '<br/><small class="text-muted">' + esc(sh.recipient_address) + '</small>' : '') +
                '</td>' +
                '<td><div class="kv-courier-cell">' +
                    (sh.courier_logo ? '<span class="kv-courier-logo-pill"><img src="' + esc(sh.courier_logo) + '" alt="' + esc(sh.courier) + '" /></span>' : '') +
                    '<div><strong>' + esc(sh.courier) + '</strong><br/><code>' + esc(sh.tracking_number || 'Belum ada resi') + '</code></div>' +
                '</div></td>' +
                '<td class="text-right">' + esc(sh.shipping_cost_fmt) + '</td>' +
                '<td><span class="label ' + esc(sh.status_class) + '">' + esc(sh.status_label) + '</span></td>' +
                '<td class="text-center"><div class="kv-row-actions">' +
                    '<button type="button" class="btn btn-warning btn-xs kv-ship-edit-btn" data-ship="' + esc(payload) + '" title="Edit Pengiriman"><i class="fa-solid fa-pen"></i> Edit</button>' +
                    '<a href="' + esc(sh.label_url) + '" target="_blank" class="btn btn-default btn-xs" title="Cetak Label Thermal A6"><i class="fa-solid fa-barcode"></i> Label A6</a>' +
                    '<a href="' + esc(sh.sj_url) + '" target="_blank" class="btn btn-info btn-xs" title="Cetak Surat Jalan"><i class="fa-solid fa-file-invoice"></i> Surat Jalan</a>' +
                    (sh.recipient_phone ? '<button type="button" class="btn btn-success btn-xs kv-ship-wa-btn" data-phone="' + esc(sh.recipient_phone) + '" data-client-id="' + sh.client_id + '" data-invoice-id="' + sh.invoice_id + '" data-message="' + esc(sh.wa_message) + '"><i class="fa-brands fa-whatsapp"></i> Kirim Resi</button>' : '') +
                    '<a href="' + esc(sh.delete_url) + '" class="btn btn-danger btn-xs" onclick="return confirm(\'Hapus data pengiriman ini?\');" title="Hapus"><i class="fa-solid fa-trash"></i></a>' +
                '</div></td>' +
            '</tr>';
        });
        $tb.html(html);
    }

    function runShipAjaxSearch() {
        var q = ($('#kvShipLiveSearch').val() || '').trim();
        var st = $('#kvShipStatusFilter').val() || '';
        $('#kvShipSearchClear').toggle(q.length > 0);
        if (shipCtrl) { try { shipCtrl.abort(); } catch (e) {} }
        shipCtrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        $('#kvShipSearchMeta').html('<i class="fa-solid fa-spinner fa-spin"></i> Mencari...');
        fetch(admin_url + 'kv_suite/search_shipments?q=' + encodeURIComponent(q) + '&status=' + encodeURIComponent(st), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: shipCtrl ? shipCtrl.signal : undefined
        }).then(function(r) { return r.json(); }).then(function(res) {
            if (res && res.success) {
                renderShipRows(res.data);
                $('#kvShipSearchMeta').text(res.count + ' data pengiriman');
            }
        }).catch(function(err) {
            if (err && err.name === 'AbortError') return;
            $('#kvShipSearchMeta').text('Gagal memuat');
        });
    }

    $('#kvShipLiveSearch').on('input search', function() {
        clearTimeout(shipTimer);
        shipTimer = setTimeout(runShipAjaxSearch, 180);
    });
    $('#kvShipStatusFilter').on('change', runShipAjaxSearch);
    $('#kvShipSearchClear').on('click', function() {
        $('#kvShipLiveSearch').val('').focus();
        runShipAjaxSearch();
    });
});
</script>
</body>
</html>
