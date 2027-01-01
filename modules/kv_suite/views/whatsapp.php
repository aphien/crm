<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h4 class="no-margin bold"><i class="fa-brands fa-whatsapp text-success"></i> WhatsApp Center, Tagihan DP & Template Pesan</h4>
                                <p class="text-muted mtop5 no-margin">Kirim invoice, pengingat pelunasan DP, kwitansi lunas, dan notifikasi pesanan via <code>wa.me</code> (gratis) atau API (Fonnte/Wablas).</p>
                            </div>
                            <div class="col-md-4 text-right">
                                <span class="label <?php echo ($settings['wa_mode'] ?? 'wa_me') === 'api' ? 'label-info' : 'label-success'; ?>" style="font-size:12px;padding:6px 10px;">
                                    Mode Aktif: <?php echo ($settings['wa_mode'] ?? 'wa_me') === 'api' ? 'API Otomatis' : 'Klik Langsung (wa.me Gratis)'; ?>
                                </span>
                            </div>
                        </div>
                        <hr class="hr-panel-heading" />

                        <ul class="nav nav-tabs kv-pay-tabs mbot15" role="tablist">
                            <li role="presentation" class="active"><a href="#tab-receivables" role="tab" data-toggle="tab"><i class="fa-solid fa-bell"></i> Piutang & Tagihan DP (<?php echo count($receivables); ?>)</a></li>
                            <li role="presentation"><a href="#tab-templates" role="tab" data-toggle="tab"><i class="fa-solid fa-file-invoice"></i> Template Pesan (<?php echo count($templates); ?>)</a></li>
                            <li role="presentation"><a href="#tab-settings" role="tab" data-toggle="tab"><i class="fa-solid fa-gear"></i> Pengaturan WA & Pengirim</a></li>
                            <li role="presentation"><a href="#tab-logs" role="tab" data-toggle="tab"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Kirim (<span id="kvWaLogCount"><?php echo count($logs); ?></span>)</a></li>
                        </ul>

                        <div class="tab-content mtop15">
                            <!-- TAB 1: RECEIVABLES 1-CLICK WA -->
                            <div role="tabpanel" class="tab-pane active" id="tab-receivables">
                                <?php if (empty($receivables)): ?>
                                    <div class="alert alert-success">Semua invoice sudah lunas! Tidak ada piutang tertunggak.</div>
                                <?php else: ?>
                                    <div class="kv-filter-toolbar mbot12">
                                        <div class="kv-live-search-bar">
                                            <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                                            <input type="search" id="kvWaRecLiveSearch" class="form-control" placeholder="Cari no. invoice, nama klien, atau no. WA..." autocomplete="off" />
                                            <button type="button" id="kvWaRecClear" class="kv-ls-btn" aria-label="Bersihkan pencarian" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                        </div>
                                        <span id="kvWaRecMeta" class="kv-search-meta"><?php echo count($receivables); ?> tagihan tertunggak</span>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-striped table-bordered">
                                            <thead>
                                                <tr>
                                                    <th>No. Invoice</th>
                                                    <th>Klien</th>
                                                    <th>No. WhatsApp</th>
                                                    <th>Tanggal</th>
                                                    <th class="text-right">Total</th>
                                                    <th class="text-right">Sudah Bayar (DP)</th>
                                                    <th class="text-right">Sisa Tagihan</th>
                                                    <th>Status</th>
                                                    <th class="text-center">Aksi WA</th>
                                                </tr>
                                            </thead>
                                            <tbody id="kvWaRecTbody">
                                                <?php foreach ($receivables as $r):
                                                    $invNo = function_exists('format_invoice_number') ? format_invoice_number($r['id']) : ('INV-' . $r['id']);
                                                    $invLink = site_url('invoice/' . $r['id'] . '/' . $r['hash']);
                                                    $msg = kv_render_template($reminder_tpl['body'] ?? '', [
                                                        'nama_klien'   => $r['client_name'] ?: 'Pelanggan',
                                                        'no_invoice'   => $invNo,
                                                        'total'        => kv_rupiah($r['total']),
                                                        'dibayar'      => kv_rupiah($r['paid_total']),
                                                        'sisa_tagihan' => kv_rupiah($r['remaining_total']),
                                                        'link_invoice' => $invLink,
                                                        'pengirim'     => $settings['wa_sender_name'] ?? 'Karya Veteran',
                                                        'rekening'     => $settings['wa_bank_info'] ?? 'Bank BCA / BRI',
                                                    ]);
                                                ?>
                                                <tr data-rec-id="<?php echo (int) $r['id']; ?>">
                                                    <td><a href="<?php echo admin_url('invoices/list_invoices/' . $r['id']); ?>" class="bold"><?php echo html_escape($invNo); ?></a></td>
                                                    <td><?php echo html_escape($r['client_name']); ?></td>
                                                    <td><?php echo html_escape($r['client_phone'] ?: '-'); ?></td>
                                                    <td><?php echo date('d/m/Y', strtotime($r['date'])); ?></td>
                                                    <td class="text-right"><?php echo kv_rupiah($r['total']); ?></td>
                                                    <td class="text-right text-success"><?php echo kv_rupiah($r['paid_total']); ?></td>
                                                    <td class="text-right bold text-danger"><?php echo kv_rupiah($r['remaining_total']); ?></td>
                                                    <td>
                                                        <?php if ((int) $r['status'] === 3): ?>
                                                            <span class="label label-warning">Dibayar Sebagian (DP)</span>
                                                        <?php else: ?>
                                                            <span class="label label-danger">Belum Dibayar</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-success btn-xs kv-open-wa-modal"
                                                            data-phone="<?php echo html_escape($r['client_phone']); ?>"
                                                            data-client-id="<?php echo (int) $r['clientid']; ?>"
                                                            data-invoice-id="<?php echo (int) $r['id']; ?>"
                                                            data-category="payment_reminder"
                                                            data-message="<?php echo html_escape($msg); ?>">
                                                            <i class="fa-brands fa-whatsapp"></i> Tagih WA
                                                        </button>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- TAB 2: TEMPLATES -->
                            <div role="tabpanel" class="tab-pane" id="tab-templates">
                                <div class="alert alert-info">
                                    <strong>Variabel Placeholder yang tersedia:</strong>
                                    <code>{nama_klien}</code> <code>{no_invoice}</code> <code>{total}</code> <code>{dibayar}</code> <code>{sisa_tagihan}</code> <code>{link_invoice}</code> <code>{pengirim}</code> <code>{rekening}</code> <code>{no_spk}</code> <code>{status_produksi}</code> <code>{deadline}</code> <code>{kurir}</code> <code>{no_resi}</code> <code>{penerima}</code> <code>{produk}</code>
                                </div>
                                <div class="row">
                                    <?php foreach ($templates as $tpl): ?>
                                    <div class="col-md-6 mbot15">
                                        <div class="panel panel-default">
                                            <div class="panel-heading"><strong><?php echo html_escape($tpl['title']); ?></strong> <span class="label label-default pull-right"><?php echo html_escape($tpl['slug']); ?></span></div>
                                            <div class="panel-body">
                                                <?php echo form_open(admin_url('kv_suite/save_wa_template')); ?>
                                                    <input type="hidden" name="id" value="<?php echo (int) $tpl['id']; ?>" />
                                                    <div class="form-group">
                                                        <label>Judul Template</label>
                                                        <input type="text" name="title" class="form-control input-sm" value="<?php echo html_escape($tpl['title']); ?>" required />
                                                    </div>
                                                    <div class="form-group">
                                                        <label>Isi Pesan</label>
                                                        <textarea name="body" rows="5" class="form-control" required><?php echo html_escape($tpl['body']); ?></textarea>
                                                    </div>
                                                    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk"></i> Simpan Template</button>
                                                <?php echo form_close(); ?>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- TAB 3: SETTINGS -->
                            <div role="tabpanel" class="tab-pane" id="tab-settings">
                                <?php echo form_open(admin_url('kv_suite/save_settings')); ?>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h5 class="bold">Konfigurasi WhatsApp</h5>
                                        <div class="form-group">
                                            <label>Mode Pengiriman WhatsApp</label>
                                            <select name="wa_mode" class="form-control">
                                                <option value="wa_me" <?php echo (($settings['wa_mode'] ?? 'wa_me') === 'wa_me') ? 'selected' : ''; ?>>Klik Langsung via wa.me / WhatsApp Web (Gratis, Tanpa API)</option>
                                                <option value="api" <?php echo (($settings['wa_mode'] ?? '') === 'api') ? 'selected' : ''; ?>>Kirim Otomatis via API (Fonnte / Wablas / Gateway HTTP)</option>
                                            </select>
                                        </div>
                                        <div class="form-group">
                                            <label>Endpoint URL API (jika pakai Mode API)</label>
                                            <input type="text" name="wa_api_url" class="form-control" value="<?php echo html_escape($settings['wa_api_url'] ?? 'https://api.fonnte.com/send'); ?>" />
                                        </div>
                                        <div class="form-group">
                                            <label>API Token / Key</label>
                                            <input type="text" name="wa_api_token" class="form-control" value="<?php echo html_escape($settings['wa_api_token'] ?? ''); ?>" placeholder="Masukkan token Fonnte/Wablas..." />
                                        </div>
                                        <div class="form-group">
                                            <label>Nama Pengirim di Pesan WA (<code>{pengirim}</code>)</label>
                                            <input type="text" name="wa_sender_name" class="form-control" value="<?php echo html_escape($settings['wa_sender_name'] ?? ''); ?>" />
                                        </div>
                                        <div class="form-group">
                                            <label>Info Rekening Pembayaran (<code>{rekening}</code>)</label>
                                            <textarea name="wa_bank_info" rows="3" class="form-control"><?php echo html_escape($settings['wa_bank_info'] ?? ''); ?></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <h5 class="bold">Identitas Pengirim (untuk Label Kirim, SPK & Surat Jalan)</h5>
                                        <div class="form-group">
                                            <label>Nama Workshop / Toko Pengirim</label>
                                            <input type="text" name="company_sender_name" class="form-control" value="<?php echo html_escape($settings['company_sender_name'] ?? ''); ?>" />
                                        </div>
                                        <div class="form-group">
                                            <label>No. HP Pengirim</label>
                                            <input type="text" name="company_sender_phone" class="form-control" value="<?php echo html_escape($settings['company_sender_phone'] ?? ''); ?>" />
                                        </div>
                                        <div class="form-group">
                                            <label>Alamat Workshop Pengirim</label>
                                            <textarea name="company_sender_address" rows="3" class="form-control"><?php echo html_escape($settings['company_sender_address'] ?? ''); ?></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary mtop10"><i class="fa-solid fa-floppy-disk"></i> Simpan Semua Pengaturan</button>
                                    </div>
                                </div>
                                <?php echo form_close(); ?>
                            </div>

                            <!-- TAB 4: LOGS -->
                            <div role="tabpanel" class="tab-pane" id="tab-logs">
                                <div class="kv-filter-toolbar mbot12">
                                    <div class="kv-live-search-bar">
                                        <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                                        <input type="search" id="kvWaLogsLiveSearch" class="form-control" placeholder="Cari klien, no. WA, kategori, atau isi pesan..." autocomplete="off" />
                                        <button type="button" id="kvWaLogsClear" class="kv-ls-btn" aria-label="Bersihkan pencarian riwayat" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                    </div>
                                    <span id="kvWaLogsMeta" class="kv-search-meta"><?php echo count($logs); ?> riwayat kirim</span>
                                    <?php if (!empty($logs) && (has_permission('kv_whatsapp', '', 'delete') || has_permission('kv_whatsapp', '', 'edit') || is_admin())): ?>
                                        <button type="button" id="kvClearWaLogsBtn" class="btn btn-danger btn-sm">
                                            <i class="fa-solid fa-trash-can"></i> Hapus Semua Riwayat
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Waktu</th>
                                                <th>Klien</th>
                                                <th>No. WA</th>
                                                <th>Kategori</th>
                                                <th>Mode</th>
                                                <th>Status</th>
                                                <th>Ringkasan Pesan</th>
                                                <th class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="kvWaLogsTbody">
                                            <?php if (empty($logs)): ?>
                                                <tr id="kvWaLogsEmptyRow"><td colspan="8" class="text-center text-muted">Belum ada riwayat pengiriman WhatsApp.</td></tr>
                                            <?php else: foreach ($logs as $l): ?>
                                                <tr data-wa-log-id="<?php echo (int) $l['id']; ?>" data-search="<?php echo html_escape(strtolower(($l['client_name'] ?: '') . ' ' . $l['phone'] . ' ' . $l['category'] . ' ' . $l['status'] . ' ' . $l['message'])); ?>">
                                                    <td><?php echo date('d/m/Y H:i', strtotime($l['created_at'])); ?></td>
                                                    <td><?php echo html_escape($l['client_name'] ?: '-'); ?></td>
                                                    <td><?php echo html_escape($l['phone']); ?></td>
                                                    <td><span class="label label-default"><?php echo html_escape($l['category']); ?></span></td>
                                                    <td><?php echo html_escape($l['mode']); ?></td>
                                                    <td><span class="label <?php echo $l['status'] === 'failed' ? 'label-danger' : 'label-success'; ?>"><?php echo html_escape($l['status']); ?></span></td>
                                                    <td style="max-width:320px;white-space:pre-line;font-size:12px;"><?php echo html_escape(mb_substr($l['message'], 0, 140)); ?></td>
                                                    <td class="text-center">
                                                        <?php if (has_permission('kv_whatsapp', '', 'delete') || has_permission('kv_whatsapp', '', 'edit') || is_admin()): ?>
                                                            <button type="button" class="btn btn-danger btn-xs kv-del-wa-log-btn" data-id="<?php echo (int) $l['id']; ?>" title="Hapus Riwayat Ini">
                                                                <i class="fa-solid fa-trash"></i> Hapus
                                                            </button>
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
    </div>
</div>

<!-- Modal Preview & Kirim WA -->
<div class="modal fade" id="kvWaModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title"><i class="fa-brands fa-whatsapp text-success"></i> Kirim Pesan WhatsApp</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="kv_modal_client_id" />
                <input type="hidden" id="kv_modal_invoice_id" />
                <input type="hidden" id="kv_modal_category" />
                <div class="form-group">
                    <label>Nomor WhatsApp Tujuan</label>
                    <input type="text" id="kv_modal_phone" class="form-control" placeholder="0812xxxxxxxx" />
                </div>
                <div class="form-group">
                    <label>Pesan (bisa disesuaikan sebelum kirim)</label>
                    <textarea id="kv_modal_message" rows="7" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="button" id="kv_modal_send_btn" class="btn btn-success"><i class="fa-solid fa-paper-plane"></i> Kirim WhatsApp</button>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
$(function() {
    $('.kv-open-wa-modal').on('click', function() {
        $('#kv_modal_phone').val($(this).data('phone') || '');
        $('#kv_modal_client_id').val($(this).data('client-id') || 0);
        $('#kv_modal_invoice_id').val($(this).data('invoice-id') || 0);
        $('#kv_modal_category').val($(this).data('category') || 'general');
        $('#kv_modal_message').val($(this).data('message') || '');
        $('#kvWaModal').modal('show');
    });
    $('#kv_modal_send_btn').on('click', function() {
        var btn = $(this);
        btn.prop('disabled', true);
        $.post(admin_url + 'kv_suite/send_wa', {
            phone: $('#kv_modal_phone').val(),
            message: $('#kv_modal_message').val(),
            category: $('#kv_modal_category').val(),
            client_id: $('#kv_modal_client_id').val(),
            invoice_id: $('#kv_modal_invoice_id').val()
        }, function(resp) {
            btn.prop('disabled', false);
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (!data.success) {
                alert_float('warning', data.message || 'Gagal mengirim WA');
                return;
            }
            if (data.mode === 'wa_me' && data.wa_url) {
                window.open(data.wa_url, '_blank');
            }
            $('#kvWaModal').modal('hide');
            alert_float('success', data.message || 'Terkirim!');
        });
    });

    var waRecTimer = null;
    function runWaRecSearch() {
        var q = ($('#kvWaRecLiveSearch').val() || '').trim();
        $('#kvWaRecClear').toggle(q.length > 0);
        $('#kvWaRecMeta').html('<i class="fa-solid fa-spinner fa-spin"></i> Mencari...');
        fetch(admin_url + 'kv_suite/search_receivables?q=' + encodeURIComponent(q), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r) { return r.json(); }).then(function(res) {
            if (!res || !res.success) return;
            var set = {};
            (res.matched_ids || []).forEach(function(id) { set[String(id)] = true; });
            var vis = 0;
            $('#kvWaRecTbody tr[data-rec-id]').each(function() {
                var ok = !!set[String($(this).attr('data-rec-id'))];
                $(this).toggle(ok);
                if (ok) vis++;
            });
            $('#kvWaRecMeta').text(vis + ' tagihan tertunggak');
        }).catch(function() {});
    }
    $('#kvWaRecLiveSearch').on('input search', function() {
        clearTimeout(waRecTimer);
        waRecTimer = setTimeout(runWaRecSearch, 180);
    });
    $('#kvWaRecClear').on('click', function() {
        $('#kvWaRecLiveSearch').val('').focus();
        runWaRecSearch();
    });

    // Activate tab from URL hash (e.g. #tab-logs)
    if (window.location.hash && $('.nav-tabs a[href="' + window.location.hash + '"]').length) {
        $('.nav-tabs a[href="' + window.location.hash + '"]').tab('show');
    }

    function updateWaLogSummary() {
        var total = $('#kvWaLogsTbody tr[data-wa-log-id]').length;
        var vis = $('#kvWaLogsTbody tr[data-wa-log-id]:visible').length;
        $('#kvWaLogCount').text(total);
        $('#kvWaLogsMeta').text(vis + ' riwayat kirim');
        if (total === 0) {
            $('#kvClearWaLogsBtn').hide();
            if ($('#kvWaLogsEmptyRow').length === 0) {
                $('#kvWaLogsTbody').html('<tr id="kvWaLogsEmptyRow"><td colspan="8" class="text-center text-muted">Belum ada riwayat pengiriman WhatsApp.</td></tr>');
            }
        }
    }

    function filterWaLogs() {
        var q = ($('#kvWaLogsLiveSearch').val() || '').trim().toLowerCase();
        $('#kvWaLogsClear').toggle(q.length > 0);
        $('#kvWaLogsTbody tr[data-wa-log-id]').each(function() {
            var hay = String($(this).attr('data-search') || '');
            $(this).toggle(q === '' || hay.indexOf(q) !== -1);
        });
        updateWaLogSummary();
    }
    $('#kvWaLogsLiveSearch').on('input search', filterWaLogs);
    $('#kvWaLogsClear').on('click', function() {
        $('#kvWaLogsLiveSearch').val('').focus();
        filterWaLogs();
    });

    $(document).on('click', '.kv-del-wa-log-btn', function() {
        var btn = $(this);
        var id = btn.data('id');
        if (!id || !confirm('Hapus riwayat kirim ini?')) return;
        btn.prop('disabled', true);
        $.post(admin_url + 'kv_suite/delete_wa_log/' + id, { id: id }, function(resp) {
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (data && data.success) {
                btn.closest('tr').fadeOut(180, function() {
                    $(this).remove();
                    updateWaLogSummary();
                });
                alert_float('success', data.message || 'Riwayat kirim dihapus.');
            } else {
                btn.prop('disabled', false);
                alert_float('warning', (data && data.message) || 'Gagal menghapus riwayat.');
            }
        }).fail(function() {
            btn.prop('disabled', false);
            alert_float('danger', 'Terjadi kesalahan saat menghapus riwayat.');
        });
    });

    $('#kvClearWaLogsBtn').on('click', function() {
        var btn = $(this);
        if (!confirm('Hapus SEMUA riwayat kirim WhatsApp? Tindakan ini tidak dapat dibatalkan.')) return;
        btn.prop('disabled', true);
        $.post(admin_url + 'kv_suite/clear_wa_logs', {}, function(resp) {
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (data && data.success) {
                $('#kvWaLogsTbody').html('<tr id="kvWaLogsEmptyRow"><td colspan="8" class="text-center text-muted">Belum ada riwayat pengiriman WhatsApp.</td></tr>');
                updateWaLogSummary();
                alert_float('success', data.message || 'Semua riwayat kirim dibersihkan.');
            } else {
                btn.prop('disabled', false);
                alert_float('warning', (data && data.message) || 'Gagal membersihkan riwayat.');
            }
        }).fail(function() {
            btn.prop('disabled', false);
            alert_float('danger', 'Terjadi kesalahan saat membersihkan riwayat.');
        });
    });
});
</script>
</body>
</html>
