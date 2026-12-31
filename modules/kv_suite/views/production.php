<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<style>
.kv-kanban-wrap { display:flex; gap:12px; overflow-x:auto; padding-bottom:14px; -webkit-overflow-scrolling:touch; }
.kv-kanban-col { min-width:260px; max-width:290px; flex:0 0 272px; background:var(--ay-card-2); border:1px solid var(--ay-border); border-radius:18px; display:flex; flex-direction:column; transition:border-color .16s ease, box-shadow .16s ease; }
.kv-kanban-col.is-drag-over { border-color:#2563EB; box-shadow:0 0 0 3px rgba(37, 99, 235, 0.18); }
.kv-kanban-head { padding:10px 12px; color:#fff; border-radius:17px 17px 0 0; font-weight:600; display:flex; justify-content:space-between; align-items:center; }
.kv-kanban-body { padding:10px; min-height:240px; flex:1; border-radius:0 0 17px 17px; transition:background .16s ease; }
.kv-kanban-col.is-drag-over .kv-kanban-body { background:rgba(37, 99, 235, 0.06); }
.kv-spk-card { background:var(--ay-card); border:1px solid var(--ay-border); border-radius:14px; padding:12px; margin-bottom:10px; cursor:grab; transition:transform .14s ease, box-shadow .14s ease, opacity .14s ease; }
.kv-spk-card:hover { box-shadow:0 6px 16px rgba(15, 23, 42, 0.08); }
.kv-spk-card:active { cursor:grabbing; }
.kv-spk-card.is-dragging { opacity:0.45; transform:scale(0.98); border:1.5px dashed #2563EB; }
.kv-spk-card.priority-urgent { border-color:#f59e0b; }
.kv-spk-card.priority-express { border-color:#dc2626; }
.kv-drag-grip { color:var(--ay-muted); margin-right:6px; cursor:grab; font-size:12px; }
</style>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="kv-page-head">
                            <div class="kv-page-head-info">
                                <h4 class="no-margin bold"><i class="fa fa-cogs text-primary"></i> Board Tracking Produksi &amp; SPK (Surat Perintah Kerja)</h4>
                                <p class="text-muted mtop5 no-margin">Seret &amp; lepas (drag &amp; drop) kartu SPK antar kolom tahap, pantau deadline, cetak SPK tanpa harga, atau bagikan halaman Live Produksi publik.</p>
                            </div>
                            <div class="kv-page-head-actions">
                                <a href="<?php echo site_url('work'); ?>" target="_blank" class="btn btn-default btn-sm"><i class="fa-solid fa-display"></i> Live Produksi (/work)</a>
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#kvSpkFromInvModal"><i class="fa fa-file-text"></i> Buat SPK dari Invoice</button>
                                <button type="button" class="btn btn-info btn-sm" data-toggle="modal" data-target="#kvSpkManualModal"><i class="fa fa-plus"></i> SPK Manual</button>
                            </div>
                        </div>

                        <div class="kv-filter-toolbar mtop15 mbot10">
                            <div class="kv-live-search-bar">
                                <i class="fa fa-search kv-ls-ic" aria-hidden="true"></i>
                                <input type="search" id="kvProdLiveSearch" class="form-control" placeholder="Cari nomor SPK, judul pesanan, atau nama klien..." value="<?php echo html_escape($q); ?>" autocomplete="off" />
                                <button type="button" id="kvProdSearchClear" class="kv-ls-btn" aria-label="Bersihkan pencarian" style="display:none;"><i class="fa fa-times" aria-hidden="true"></i></button>
                            </div>
                            <span id="kvProdSearchMeta" class="kv-search-meta">Live AJAX Search aktif</span>
                        </div>
                        <hr class="hr-panel-heading" />

                        <div class="kv-kanban-wrap">
                            <?php foreach ($stages as $stageKey => $meta): $cards = $board[$stageKey] ?? []; ?>
                            <div class="kv-kanban-col" data-stage="<?php echo $stageKey; ?>">
                                <div class="kv-kanban-head" style="background:<?php echo $meta['color']; ?>;">
                                    <span><i class="fa <?php echo $meta['icon']; ?>"></i> <?php echo html_escape($meta['label']); ?></span>
                                    <span class="badge" style="background:rgba(255,255,255,.25);"><?php echo count($cards); ?></span>
                                </div>
                                <div class="kv-kanban-body" data-stage="<?php echo $stageKey; ?>">
                                    <?php if (empty($cards)): ?>
                                        <div class="kv-kanban-empty text-muted text-center" style="font-size:12px;padding:24px 8px;">Belum ada SPK di tahap ini</div>
                                    <?php else: foreach ($cards as $c):
                                        $isLate = !empty($c['deadline_date']) && $c['stage'] !== 'completed' && strtotime($c['deadline_date']) < strtotime(date('Y-m-d'));
                                        $isNear = !empty($c['deadline_date']) && $c['stage'] !== 'completed' && !$isLate && strtotime($c['deadline_date']) <= strtotime('+2 days');
                                        $invNo = !empty($c['invoice_id']) ? (function_exists('format_invoice_number') ? format_invoice_number($c['invoice_id']) : ('INV-' . $c['invoice_id'])) : '-';
                                        $waMsg = kv_render_template($prod_tpl['body'] ?? '', [
                                            'nama_klien'      => $c['client_name'] ?: 'Pelanggan',
                                            'no_invoice'      => $invNo,
                                            'no_spk'          => $c['spk_number'],
                                            'status_produksi' => $meta['label'],
                                            'deadline'        => !empty($c['deadline_date']) ? date('d/m/Y', strtotime($c['deadline_date'])) : '-',
                                            'pengirim'        => $settings['wa_sender_name'] ?? 'Karya Veteran',
                                        ]);
                                    ?>
                                    <div class="kv-spk-card priority-<?php echo html_escape($c['priority']); ?>" draggable="true" data-id="<?php echo (int) $c['id']; ?>" data-stage="<?php echo html_escape($stageKey); ?>">
                                        <div class="clearfix mbot5">
                                            <span class="kv-drag-grip" title="Seret kartu untuk memindahkan tahap"><i class="fa-solid fa-grip-vertical" aria-hidden="true"></i></span>
                                            <strong style="font-size:12px;color:var(--ay-ink);"><?php echo html_escape($c['spk_number']); ?></strong>
                                            <?php if ($c['priority'] === 'express'): ?>
                                                <span class="label label-danger pull-right" style="font-size:10px;">EXPRESS</span>
                                            <?php elseif ($c['priority'] === 'urgent'): ?>
                                                <span class="label label-warning pull-right" style="font-size:10px;">URGENT</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="bold mbot5" style="font-size:13px;"><?php echo html_escape($c['title']); ?></div>
                                        <div style="font-size:12px;color:var(--ay-ink-soft);">
                                            <i class="fa fa-user"></i> <?php echo html_escape($c['client_name'] ?: 'Umum'); ?> |
                                            Qty: <strong><?php echo rtrim(rtrim(number_format((float)$c['qty_total'], 2, '.', ''), '0'), '.'); ?></strong>
                                        </div>
                                        <?php if (!empty($c['deadline_date'])): ?>
                                            <div class="mtop5" style="font-size:11px;">
                                                <span class="label <?php echo $isLate ? 'label-danger' : ($isNear ? 'label-warning' : 'label-default'); ?>">
                                                    <i class="fa fa-calendar"></i> Deadline: <?php echo date('d/m/Y', strtotime($c['deadline_date'])); ?>
                                                    <?php echo $isLate ? ' (TERLAMBAT)' : ''; ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($c['specs'])): ?>
                                            <div class="mtop5 text-muted" style="font-size:11px;white-space:pre-line;max-height:54px;overflow:hidden;"><?php echo html_escape($c['specs']); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($c['design_file'])): ?>
                                            <div class="mtop5">
                                                <a href="<?php echo base_url('uploads/kv_suite/designs/' . $c['design_file']); ?>" target="_blank" class="btn btn-default btn-xs"><i class="fa fa-paperclip"></i> File Desain</a>
                                            </div>
                                        <?php endif; ?>
                                        <hr style="margin:8px 0;" />
                                        <div class="form-group mbot5">
                                            <select class="form-control input-sm kv-stage-select" data-id="<?php echo (int) $c['id']; ?>">
                                                <?php foreach ($stages as $sk => $sm): ?>
                                                    <option value="<?php echo $sk; ?>" <?php echo ($c['stage'] === $sk) ? 'selected' : ''; ?>>Tahap: <?php echo html_escape($sm['label']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="clearfix">
                                            <a href="<?php echo admin_url('kv_suite/print_spk/' . $c['id']); ?>" target="_blank" class="btn btn-default btn-xs" title="Cetak SPK"><i class="fa fa-print"></i> SPK</a>
                                            <?php if (!empty($c['client_phone'])): ?>
                                                <button type="button" class="btn btn-success btn-xs kv-prod-wa-btn"
                                                    data-phone="<?php echo html_escape($c['client_phone']); ?>"
                                                    data-client-id="<?php echo (int) $c['client_id']; ?>"
                                                    data-invoice-id="<?php echo (int) $c['invoice_id']; ?>"
                                                    data-message="<?php echo html_escape($waMsg); ?>">
                                                    <i class="fa fa-whatsapp"></i> WA
                                                </button>
                                            <?php endif; ?>
                                            <?php if (!empty($c['invoice_id'])): ?>
                                                <a href="<?php echo admin_url('invoices/list_invoices/' . $c['invoice_id']); ?>" class="btn btn-info btn-xs" title="Buka Invoice"><i class="fa fa-file-text-o"></i></a>
                                            <?php endif; ?>
                                            <a href="<?php echo admin_url('kv_suite/delete_spk/' . $c['id']); ?>" class="btn btn-danger btn-xs pull-right _delete" onclick="return confirm('Hapus SPK ini?');"><i class="fa fa-trash"></i></a>
                                        </div>
                                    </div>
                                    <?php endforeach; endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Buat SPK dari Invoice -->
<div class="modal fade" id="kvSpkFromInvModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open_multipart(admin_url('kv_suite/create_spk')); ?>
            <input type="hidden" name="from_invoice" value="1" />
            <div class="modal-header">
                <h4 class="modal-title"><i class="fa fa-cogs"></i> Buat SPK Produksi Otomatis dari Invoice</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Pilih Invoice</label>
                    <select name="invoice_id" class="form-control selectpicker" data-live-search="true" required>
                        <option value="">-- Pilih Invoice --</option>
                        <?php foreach ($recent_invoices as $inv):
                            $no = function_exists('format_invoice_number') ? format_invoice_number($inv['id']) : ('INV-' . $inv['id']);
                        ?>
                            <option value="<?php echo (int) $inv['id']; ?>"><?php echo html_escape($no . ' - ' . $inv['client_name'] . ' (' . kv_rupiah($inv['total']) . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Deadline Acara / Selesai</label>
                            <input type="date" name="deadline_date" class="form-control" value="<?php echo date('Y-m-d', strtotime('+5 days')); ?>" required />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Prioritas</label>
                            <select name="priority" class="form-control">
                                <option value="normal">Normal</option>
                                <option value="urgent">Urgent (Cepat)</option>
                                <option value="express">Express (Kejar Tayang)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>PIC / Operator</label>
                    <select name="assigned_staff_id" class="form-control">
                        <?php foreach ($staff_list as $st): ?>
                            <option value="<?php echo (int) $st['staffid']; ?>"><?php echo html_escape($st['firstname'] . ' ' . $st['lastname']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Upload File Desain / Mockup (JPG/PNG/PDF/CDR/AI/ZIP)</label>
                    <input type="file" name="design_file" class="form-control" />
                </div>
                <div class="form-group">
                    <label>Catatan Revisi / Instruksi Workshop</label>
                    <textarea name="revision_notes" rows="3" class="form-control" placeholder="Misal: warna gold glossy, box bludru biru tua, pakai logo terbaru..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Generate SPK</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- Modal Buat SPK Manual -->
<div class="modal fade" id="kvSpkManualModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open_multipart(admin_url('kv_suite/create_spk')); ?>
            <div class="modal-header">
                <h4 class="modal-title"><i class="fa fa-plus"></i> Buat SPK Produksi Manual</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Judul Pesanan / Produk</label>
                    <input type="text" name="title" class="form-control" placeholder="Contoh: Plakat Akrilik 10mm Wisuda UMT" required />
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Klien</label>
                            <select name="client_id" class="form-control selectpicker" data-live-search="true">
                                <option value="">-- Pilih Klien (Opsional) --</option>
                                <?php foreach ($clients as $cl): ?>
                                    <option value="<?php echo (int) $cl['userid']; ?>"><?php echo html_escape($cl['company']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Total Qty</label>
                            <input type="number" name="qty_total" class="form-control" value="1" min="1" required />
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label>Prioritas</label>
                            <select name="priority" class="form-control">
                                <option value="normal">Normal</option>
                                <option value="urgent">Urgent</option>
                                <option value="express">Express</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Deadline Selesai</label>
                            <input type="date" name="deadline_date" class="form-control" value="<?php echo date('Y-m-d', strtotime('+5 days')); ?>" />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>File Desain / Mockup</label>
                            <input type="file" name="design_file" class="form-control" />
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label>Spesifikasi Bahan, Ukuran & Finishing</label>
                    <textarea name="specs" rows="3" class="form-control" placeholder="Tebal akrilik, UV print, tatakan resin/kayu, box bludru..."></textarea>
                </div>
                <div class="form-group">
                    <label>Catatan Revisi</label>
                    <textarea name="revision_notes" rows="2" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info"><i class="fa fa-save"></i> Simpan SPK</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
$(function() {
    var kvProdStages = <?php echo json_encode($stages); ?>;
    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    $(document).on('change', '.kv-stage-select', function() {
        var id = $(this).data('id');
        var stage = $(this).val();
        $.post(admin_url + 'kv_suite/update_spk_stage', { id: id, stage: stage }, function() {
            alert_float('success', 'Status produksi diperbarui!');
            runProdAjaxSearch();
        });
    });

    $(document).on('click', '.kv-prod-wa-btn', function() {
        var btn = $(this);
        btn.prop('disabled', true);
        $.post(admin_url + 'kv_suite/send_wa', {
            phone: btn.data('phone'),
            message: btn.data('message'),
            category: 'production_update',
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

    function buildSpkCard(c) {
        var prioBadge = c.priority === 'express'
            ? '<span class="label label-danger pull-right" style="font-size:10px;">EXPRESS</span>'
            : (c.priority === 'urgent' ? '<span class="label label-warning pull-right" style="font-size:10px;">URGENT</span>' : '');
        var dlHtml = c.deadline_fmt
            ? '<div class="mtop5" style="font-size:11px;"><span class="label ' + (c.is_late ? 'label-danger' : (c.is_near ? 'label-warning' : 'label-default')) + '"><i class="fa fa-calendar"></i> Deadline: ' + esc(c.deadline_fmt) + (c.is_late ? ' (TERLAMBAT)' : '') + '</span></div>'
            : '';
        var opts = '';
        Object.keys(kvProdStages).forEach(function(sk) {
            opts += '<option value="' + esc(sk) + '"' + (c.stage === sk ? ' selected' : '') + '>Tahap: ' + esc(kvProdStages[sk].label) + '</option>';
        });
        return '<div class="kv-spk-card priority-' + esc(c.priority) + '" draggable="true" data-id="' + c.id + '" data-stage="' + esc(c.stage) + '">' +
            '<div class="clearfix mbot5"><span class="kv-drag-grip" title="Seret kartu untuk memindahkan tahap"><i class="fa-solid fa-grip-vertical" aria-hidden="true"></i></span><strong style="font-size:12px;color:var(--ay-ink);">' + esc(c.spk_number) + '</strong>' + prioBadge + '</div>' +
            '<div class="bold mbot5" style="font-size:13px;">' + esc(c.title) + '</div>' +
            '<div style="font-size:12px;color:var(--ay-ink-soft);"><i class="fa fa-user"></i> ' + esc(c.client_name) + ' | Qty: <strong>' + esc(c.qty_fmt) + '</strong></div>' +
            dlHtml +
            (c.specs ? '<div class="mtop5 text-muted" style="font-size:11px;white-space:pre-line;max-height:54px;overflow:hidden;">' + esc(c.specs) + '</div>' : '') +
            (c.design_url ? '<div class="mtop5"><a href="' + esc(c.design_url) + '" target="_blank" class="btn btn-default btn-xs"><i class="fa fa-paperclip"></i> File Desain</a></div>' : '') +
            '<hr style="margin:8px 0;" />' +
            '<div class="form-group mbot5"><select class="form-control input-sm kv-stage-select" data-id="' + c.id + '">' + opts + '</select></div>' +
            '<div class="kv-row-actions">' +
                '<a href="' + esc(c.print_url) + '" target="_blank" class="btn btn-default btn-xs" title="Cetak SPK"><i class="fa fa-print"></i> SPK</a>' +
                (c.client_phone ? '<button type="button" class="btn btn-success btn-xs kv-prod-wa-btn" data-phone="' + esc(c.client_phone) + '" data-client-id="' + c.client_id + '" data-invoice-id="' + c.invoice_id + '" data-message="' + esc(c.wa_message) + '"><i class="fa fa-whatsapp"></i> WA</button>' : '') +
                (c.invoice_url ? '<a href="' + esc(c.invoice_url) + '" class="btn btn-info btn-xs" title="Buka Invoice"><i class="fa fa-file-text-o"></i></a>' : '') +
                '<a href="' + esc(c.delete_url) + '" class="btn btn-danger btn-xs _delete" onclick="return confirm(\'Hapus SPK ini?\');"><i class="fa fa-trash"></i></a>' +
            '</div>' +
        '</div>';
    }

    var prodTimer = null;
    var prodCtrl = null;
    function runProdAjaxSearch() {
        var q = ($('#kvProdLiveSearch').val() || '').trim();
        $('#kvProdSearchClear').toggle(q.length > 0);
        if (prodCtrl) { try { prodCtrl.abort(); } catch (e) {} }
        prodCtrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        $('#kvProdSearchMeta').html('<i class="fa fa-spinner fa-spin"></i> Mencari...');
        fetch(admin_url + 'kv_suite/search_production?q=' + encodeURIComponent(q), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: prodCtrl ? prodCtrl.signal : undefined
        }).then(function(r) { return r.json(); }).then(function(res) {
            if (!res || !res.success) return;
            var grouped = {};
            Object.keys(kvProdStages).forEach(function(k) { grouped[k] = []; });
            (res.data || []).forEach(function(item) {
                var st = grouped[item.stage] ? item.stage : 'design_queue';
                grouped[st].push(item);
            });
            Object.keys(grouped).forEach(function(st) {
                var $col = $('.kv-kanban-col[data-stage="' + st + '"]');
                $col.find('.kv-kanban-head .badge').text(grouped[st].length);
                var $body = $col.find('.kv-kanban-body');
                if (!grouped[st].length) {
                    $body.html('<div class="kv-kanban-empty text-muted text-center" style="font-size:12px;padding:24px 8px;">' + (q ? 'Tidak ada SPK cocok' : 'Belum ada SPK di tahap ini') + '</div>');
                } else {
                    $body.html(grouped[st].map(buildSpkCard).join(''));
                }
            });
            $('#kvProdSearchMeta').text(res.count + ' SPK ditemukan');
        }).catch(function(err) {
            if (err && err.name === 'AbortError') return;
            $('#kvProdSearchMeta').text('Gagal memuat');
        });
    }

    // HTML5 Drag & Drop across Kanban columns
    var draggedCard = null;
    function syncKanbanCounts() {
        $('.kv-kanban-col').each(function() {
            var $col = $(this);
            var $body = $col.find('.kv-kanban-body');
            var cnt = $body.find('.kv-spk-card').length;
            $col.find('.kv-kanban-head .badge').text(cnt);
            if (cnt === 0) {
                if ($body.find('.kv-kanban-empty').length === 0) {
                    $body.html('<div class="kv-kanban-empty text-muted text-center" style="font-size:12px;padding:24px 8px;">Belum ada SPK di tahap ini</div>');
                }
            } else {
                $body.find('.kv-kanban-empty').remove();
            }
        });
    }

    $(document).on('dragstart', '.kv-spk-card', function(e) {
        draggedCard = this;
        var id = $(this).attr('data-id') || '';
        $(this).addClass('is-dragging');
        if (e.originalEvent && e.originalEvent.dataTransfer) {
            e.originalEvent.dataTransfer.effectAllowed = 'move';
            e.originalEvent.dataTransfer.setData('text/plain', id);
        }
    });

    $(document).on('dragend', '.kv-spk-card', function() {
        $(this).removeClass('is-dragging');
        $('.kv-kanban-col').removeClass('is-drag-over');
        draggedCard = null;
    });

    $(document).on('dragover', '.kv-kanban-col', function(e) {
        e.preventDefault();
        if (e.originalEvent && e.originalEvent.dataTransfer) {
            e.originalEvent.dataTransfer.dropEffect = 'move';
        }
        $(this).addClass('is-drag-over');
    });

    $(document).on('dragleave', '.kv-kanban-col', function(e) {
        var rel = e.originalEvent ? e.originalEvent.relatedTarget : null;
        if (!rel || !this.contains(rel)) {
            $(this).removeClass('is-drag-over');
        }
    });

    $(document).on('drop', '.kv-kanban-col', function(e) {
        e.preventDefault();
        var $targetCol = $(this);
        $targetCol.removeClass('is-drag-over');
        var targetStage = $targetCol.attr('data-stage');
        var cardId = draggedCard ? $(draggedCard).attr('data-id') : (e.originalEvent && e.originalEvent.dataTransfer ? e.originalEvent.dataTransfer.getData('text/plain') : '');
        var $card = draggedCard ? $(draggedCard) : $('.kv-spk-card[data-id="' + cardId + '"]').first();
        if (!$card.length || !targetStage) return;

        var prevStage = $card.attr('data-stage');
        if (prevStage === targetStage) return;

        $targetCol.find('.kv-kanban-body').prepend($card);
        $card.attr('data-stage', targetStage);
        $card.find('.kv-stage-select').val(targetStage);
        syncKanbanCounts();

        $.post(admin_url + 'kv_suite/update_spk_stage', { id: cardId, stage: targetStage }, function(resp) {
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (data && data.success) {
                var lbl = (kvProdStages[targetStage] && kvProdStages[targetStage].label) ? kvProdStages[targetStage].label : targetStage;
                alert_float('success', 'SPK dipindahkan ke tahap: ' + lbl);
            } else {
                alert_float('warning', 'Gagal memindahkan tahap SPK.');
                runProdAjaxSearch();
            }
        }).fail(function() {
            alert_float('danger', 'Koneksi gagal saat memperbarui tahap SPK.');
            runProdAjaxSearch();
        });
    });

    $('#kvProdLiveSearch').on('input search', function() {
        clearTimeout(prodTimer);
        prodTimer = setTimeout(runProdAjaxSearch, 180);
    });
    $('#kvProdSearchClear').on('click', function() {
        $('#kvProdLiveSearch').val('').focus();
        runProdAjaxSearch();
    });
});
</script>
</body>
</html>
