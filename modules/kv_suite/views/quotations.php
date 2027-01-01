<?php defined('BASEPATH') or exit('No direct script access allowed');
$preItemId = (int) ($this->input->get('item_id') ?: 0);
$preQty    = max(1, (int) ($this->input->get('qty') ?: 10));
$estStatuses = [
    1 => 'Draf',
    2 => 'Terkirim',
    3 => 'Ditolak',
    4 => 'Disetujui',
    5 => 'Kedaluwarsa',
];
$kvActiveFuCount = 0;
$kvDueFuCount    = 0;
$kvPipelineVal   = 0.0;
foreach ($followups as $kf) {
    $st = (string) ($kf['stage'] ?? '');
    if (in_array($st, ['new', 'quoted', 'followup'], true)) {
        $kvActiveFuCount++;
        $kvPipelineVal += (float) ($kf['estimated_value'] ?? 0);
        if (!empty($kf['next_followup_date']) && strtotime($kf['next_followup_date']) <= strtotime(date('Y-m-d'))) {
            $kvDueFuCount++;
        }
    }
}
$kvTotalQuotes = count($quotations);
?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="kv-rpt-header mbot15">
                    <div>
                        <h3 class="kv-rpt-title">
                            <span class="kv-rpt-title-ic"><i class="fa-solid fa-handshake" aria-hidden="true"></i></span>
                            Penawaran &amp; Prospek
                        </h3>
                        <p class="kv-rpt-sub">Buat penawaran PDF resmi dengan harga grosir otomatis, pantau prospek WhatsApp, dan konversi 1-klik menjadi Invoice.</p>
                    </div>
                    <div class="kv-rpt-tabs">
                        <?php if (has_permission('kv_quotations', '', 'create')): ?>
                        <button type="button" id="kvAddFuTopBtn" class="kv-rpt-tab is-active" style="cursor:pointer;"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Catat Prospek Baru</button>
                        <?php endif; ?>
                        <a href="<?php echo admin_url('kv_suite/catalog'); ?>" class="kv-rpt-tab"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Katalog &amp; Grosir</a>
                    </div>
                </div>

                <div class="kv-rpt-kpi-row mbot15" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr));">
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-users text-primary" aria-hidden="true"></i> Prospek Aktif</div>
                        <div class="kv-rpt-kpi-val"><?php echo $kvActiveFuCount; ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-bell text-warning" aria-hidden="true"></i> Jatuh Jadwal Follow-up</div>
                        <div class="kv-rpt-kpi-val" style="color:<?php echo $kvDueFuCount > 0 ? '#dc2626' : '#059669'; ?>;"><?php echo $kvDueFuCount; ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-file-invoice text-info" aria-hidden="true"></i> Total Penawaran</div>
                        <div class="kv-rpt-kpi-val"><?php echo $kvTotalQuotes; ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-sack-dollar text-success" aria-hidden="true"></i> Potensi Nilai Pipeline</div>
                        <div class="kv-rpt-kpi-val text-success"><?php echo kv_rupiah($kvPipelineVal); ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <!-- Quick Quotation Builder -->
            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="no-margin bold"><i class="fa-solid fa-file-invoice text-success" aria-hidden="true"></i> Buat Penawaran Cepat (Quotation PDF)</h4>
                        <p class="text-muted mtop5">Otomatis hitung harga grosir, buat PDF penawaran resmi di Perfex, dan jadwalkan follow-up H+2.</p>
                        <hr class="hr-panel-heading" />

                        <?php echo form_open(admin_url('kv_suite/create_quick_quotation')); ?>
                        <div class="form-group">
                            <label for="kv_q_client">Pilih Klien Lama (atau kosongkan jika prospek baru)</label>
                            <select name="client_id" id="kv_q_client" class="form-control selectpicker" data-live-search="true">
                                <option value="">-- Prospek / Klien Baru --</option>
                                <?php foreach ($clients as $cl): ?>
                                    <option value="<?php echo (int) $cl['userid']; ?>" data-name="<?php echo html_escape($cl['company']); ?>" data-phone="<?php echo html_escape($cl['phonenumber']); ?>">
                                        <?php echo html_escape($cl['company']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-xs-7">
                                <div class="form-group">
                                    <label for="kv_q_name">Nama Instansi / Klien *</label>
                                    <input type="text" name="prospect_name" id="kv_q_name" class="form-control" placeholder="PT / Kampus / Nama Pemesan" required />
                                </div>
                            </div>
                            <div class="col-xs-5">
                                <div class="form-group">
                                    <label for="kv_q_phone">No. WhatsApp</label>
                                    <input type="text" name="phone" id="kv_q_phone" class="form-control" placeholder="0812xxxx" />
                                </div>
                            </div>
                        </div>

                        <div class="well well-sm" style="border-radius:14px;">
                            <div class="clearfix mbot10" style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                                <strong><i class="fa-solid fa-list-check text-primary" aria-hidden="true"></i> Item Penawaran</strong>
                                <button type="button" id="kv_q_add_row" class="btn btn-default btn-xs"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Baris</button>
                            </div>
                            <div id="kv_q_items_wrap">
                                <div class="kv-q-row mbot10" style="background:var(--ay-card,#fff);border:1px solid var(--ay-border,#e2e8f0);border-radius:12px;padding:10px;">
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:6px;">
                                        <span class="label label-default kv-q-row-num">Item #1</span>
                                        <div style="display:flex;align-items:center;gap:8px;">
                                            <small class="bold text-success kv-q-row-sub">Rp 0</small>
                                            <button type="button" class="btn btn-danger btn-xs kv-q-rem-row" title="Hapus Baris Item" aria-label="Hapus Baris Item"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                        </div>
                                    </div>
                                    <div class="form-group mbot5">
                                        <select class="form-control input-sm kv-q-catalog-pick">
                                            <option value="">-- Pilih dari Katalog (Otomatis Harga Grosir) --</option>
                                            <?php foreach ($products as $p): ?>
                                                <option value="<?php echo (int) $p['id']; ?>"
                                                    data-desc="<?php echo html_escape($p['description']); ?>"
                                                    data-long="<?php echo html_escape($p['long_description']); ?>"
                                                    data-rate="<?php echo (float) $p['rate']; ?>"
                                                    data-unit="<?php echo html_escape($p['unit'] ?: 'Pcs'); ?>"
                                                    <?php echo ($preItemId === (int) $p['id']) ? 'selected' : ''; ?>>
                                                    <?php echo html_escape($p['description']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-xs-12 mbot5">
                                            <input type="text" name="item_desc[]" class="form-control input-sm kv-q-desc" placeholder="Nama Produk *" required />
                                            <input type="hidden" name="item_long[]" class="kv-q-long" />
                                            <input type="hidden" name="item_unit[]" class="kv-q-unit" value="Pcs" />
                                        </div>
                                        <div class="col-xs-4">
                                            <input type="number" name="item_qty[]" class="form-control input-sm kv-q-qty" value="<?php echo $preQty; ?>" min="1" placeholder="Qty" />
                                        </div>
                                        <div class="col-xs-8">
                                            <input type="text" inputmode="numeric" data-kv-money="1" name="item_rate[]" class="form-control input-sm kv-q-rate" placeholder="Harga Satuan (Rp)" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div style="display:flex;align-items:center;justify-content:space-between;padding-top:6px;border-top:1px dashed var(--ay-border-strong,#cbd5e1);">
                                <span class="text-muted" style="font-size:12.5px;font-weight:600;">Estimasi Total Penawaran</span>
                                <strong id="kv_q_live_total" style="font-size:16px;color:var(--ay-success,#059669);">Rp 0</strong>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-xs-5">
                                <div class="form-group">
                                    <label for="kv_q_exp">Masa Berlaku (Hari)</label>
                                    <input type="number" id="kv_q_exp" name="expiry_days" class="form-control" value="14" min="1" />
                                </div>
                            </div>
                            <div class="col-xs-7">
                                <div class="form-group">
                                    <label for="kv_q_note">Catatan Klien (tampil di PDF)</label>
                                    <input type="text" id="kv_q_note" name="clientnote" class="form-control" value="DP 50% sebelum produksi, pelunasan sebelum pengiriman." />
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success btn-block"><i class="fa-solid fa-check" aria-hidden="true"></i> Generate Penawaran &amp; Jadwalkan Follow-up</button>
                        <?php echo form_close(); ?>
                    </div>
                </div>
            </div>

            <!-- Pipeline Follow-up Prospek & Daftar Penawaran -->
            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="kv-page-head">
                            <div class="kv-page-head-info">
                                <h4 class="no-margin bold"><i class="fa-solid fa-bell text-warning" aria-hidden="true"></i> Pipeline Prospek &amp; Pengingat Follow-up</h4>
                            </div>
                            <div class="kv-page-head-actions">
                                <?php if (has_permission('kv_quotations', '', 'create')): ?>
                                <button type="button" id="kvAddFuBtn" class="btn btn-primary btn-xs"><i class="fa-solid fa-plus" aria-hidden="true"></i> Catat Prospek WA</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="kv-filter-toolbar mtop10 mbot10">
                            <div class="kv-live-search-bar">
                                <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                                <input type="search" id="kvFuLiveSearch" class="form-control" placeholder="Cari prospek, no. WA, atau minat produk..." autocomplete="off" />
                                <button type="button" id="kvFuSearchClear" class="kv-ls-btn" aria-label="Bersihkan pencarian" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                            </div>
                            <span id="kvFuSearchMeta" class="kv-search-meta"><?php echo count($followups); ?> prospek</span>
                        </div>
                        <hr class="hr-panel-heading" />

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Prospek / Produk</th>
                                        <th class="text-right">Est. Nilai</th>
                                        <th>Jadwal Follow-up</th>
                                        <th>Tahap</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="kvFuTbody">
                                    <?php if (empty($followups)): ?>
                                        <tr><td colspan="5" class="text-center text-muted">Belum ada prospek aktif. Catat prospek WA baru atau buat Penawaran Cepat di sebelah kiri.</td></tr>
                                    <?php else: foreach ($followups as $f):
                                        $isDue = in_array($f['stage'], ['new', 'quoted', 'followup'], true) && !empty($f['next_followup_date']) && strtotime($f['next_followup_date']) <= strtotime(date('Y-m-d'));
                                        $waMsg = kv_render_template($quote_tpl['body'] ?? '', [
                                            'nama_klien' => $f['prospect_name'],
                                            'produk'     => $f['product_interest'] ?: 'Plakat / Pesanan Custom',
                                            'pengirim'   => $settings['wa_sender_name'] ?? 'Karya Veteran',
                                        ]);
                                        $fuPayload = [
                                            'id'                 => (int) $f['id'],
                                            'prospect_name'      => (string) ($f['prospect_name'] ?? ''),
                                            'phone'              => (string) ($f['phone'] ?? ''),
                                            'estimated_value'    => (float) ($f['estimated_value'] ?? 0),
                                            'product_interest'   => (string) ($f['product_interest'] ?? ''),
                                            'next_followup_date' => (string) ($f['next_followup_date'] ?? ''),
                                            'stage'              => (string) ($f['stage'] ?? 'new'),
                                            'notes'              => (string) ($f['notes'] ?? ''),
                                        ];
                                    ?>
                                    <tr data-fu-id="<?php echo (int) $f['id']; ?>" class="<?php echo $isDue ? 'warning' : ''; ?>">
                                        <td>
                                            <strong><?php echo html_escape($f['prospect_name']); ?></strong>
                                            <?php if (!empty($f['phone'])): ?><br/><small><i class="fa-solid fa-phone" aria-hidden="true"></i> <?php echo html_escape($f['phone']); ?></small><?php endif; ?>
                                            <?php if (!empty($f['product_interest'])): ?><br/><small class="text-muted"><?php echo html_escape($f['product_interest']); ?></small><?php endif; ?>
                                        </td>
                                        <td class="text-right bold"><?php echo kv_rupiah($f['estimated_value']); ?></td>
                                        <td>
                                            <?php echo !empty($f['next_followup_date']) ? date('d/m/Y', strtotime($f['next_followup_date'])) : '-'; ?>
                                            <?php if ($isDue): ?><br/><span class="label label-danger">WAKTUNYA FOLLOW-UP!</span><?php endif; ?>
                                        </td>
                                        <td>
                                            <select class="form-control input-sm kv-fu-stage" data-id="<?php echo (int) $f['id']; ?>" style="min-width:120px;">
                                                <?php foreach ($stages as $sk => $sm): ?>
                                                    <option value="<?php echo $sk; ?>" <?php echo ($f['stage'] === $sk) ? 'selected' : ''; ?>><?php echo html_escape($sm['label']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <div class="kv-row-actions">
                                                <?php if (has_permission('kv_quotations', '', 'edit')): ?>
                                                <button type="button" class="btn btn-warning btn-xs kv-fu-edit-btn" data-fu="<?php echo html_escape(json_encode($fuPayload)); ?>" title="Edit Prospek">
                                                    <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                                                </button>
                                                <?php endif; ?>
                                                <?php if (!empty($f['phone'])): ?>
                                                    <button type="button" class="btn btn-success btn-xs kv-fu-wa-btn"
                                                        data-phone="<?php echo html_escape($f['phone']); ?>"
                                                        data-client-id="<?php echo (int) $f['client_id']; ?>"
                                                        data-message="<?php echo html_escape($waMsg); ?>">
                                                        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WA
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (!empty($f['estimate_id'])): ?>
                                                    <a href="<?php echo admin_url('estimates/pdf/' . $f['estimate_id']); ?>" target="_blank" class="btn btn-default btn-xs" title="PDF Penawaran"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i></a>
                                                    <?php if (empty($f['converted_invoice_id'])): ?>
                                                        <a href="<?php echo admin_url('kv_suite/convert_estimate_to_invoice/' . $f['estimate_id']); ?>" class="btn btn-primary btn-xs" onclick="return confirm('Konversi penawaran ini menjadi Invoice?');" title="1-Klik Jadi Invoice"><i class="fa-solid fa-right-left" aria-hidden="true"></i> Jadi Invoice</a>
                                                    <?php else: ?>
                                                        <a href="<?php echo admin_url('invoices/list_invoices/' . $f['converted_invoice_id']); ?>" class="btn btn-info btn-xs">Lihat Invoice</a>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                <?php if (has_permission('kv_quotations', '', 'delete')): ?>
                                                <a href="<?php echo admin_url('kv_suite/delete_followup/' . $f['id']); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Hapus prospek ini?');" title="Hapus Prospek"><i class="fa-solid fa-trash" aria-hidden="true"></i></a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="kv-page-head mtop20 mbot10">
                            <div class="kv-page-head-info">
                                <h5 class="bold no-margin"><i class="fa-solid fa-file-lines text-primary" aria-hidden="true"></i> Daftar Penawaran (Estimates) Terbaru (<span id="kvQuoteListCount"><?php echo count($quotations); ?></span>)</h5>
                            </div>
                            <div class="kv-live-search-bar" style="max-width:250px;">
                                <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                                <input type="search" id="kvQuoteListSearch" class="form-control" placeholder="Cari no. penawaran / klien..." autocomplete="off" />
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No. Penawaran</th>
                                        <th>Klien</th>
                                        <th>Tanggal</th>
                                        <th class="text-right">Total</th>
                                        <th class="text-center">Edit, PDF &amp; Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="kvQuoteListTbody">
                                    <?php if (empty($quotations)): ?>
                                        <tr><td colspan="5" class="text-center text-muted">Belum ada penawaran yang dibuat.</td></tr>
                                    <?php else: foreach ($quotations as $q):
                                        $estNo = function_exists('format_estimate_number') ? format_estimate_number($q['id']) : ('EST-' . $q['id']);
                                        $qPayload = [
                                            'id'          => (int) $q['id'],
                                            'est_no'      => $estNo,
                                            'client_name' => (string) ($q['client_name'] ?? ''),
                                            'date'        => (string) ($q['date'] ?? date('Y-m-d')),
                                            'expirydate'  => (string) ($q['expirydate'] ?? ''),
                                            'status'      => (int) ($q['status'] ?? 2),
                                            'clientnote'  => (string) ($q['clientnote'] ?? ''),
                                            'adminnote'   => (string) ($q['adminnote'] ?? ''),
                                            'items'       => array_map(function ($it) {
                                                return [
                                                    'description'      => (string) ($it['description'] ?? ''),
                                                    'long_description' => (string) ($it['long_description'] ?? ''),
                                                    'qty'              => (float) ($it['qty'] ?? 1),
                                                    'rate'             => (float) ($it['rate'] ?? 0),
                                                    'unit'             => (string) ($it['unit'] ?: 'Pcs'),
                                                ];
                                            }, $q['items'] ?? []),
                                        ];
                                    ?>
                                    <tr class="kv-quote-list-row" data-est-id="<?php echo (int) $q['id']; ?>" data-search="<?php echo html_escape(strtolower($estNo . ' ' . ($q['client_name'] ?? ''))); ?>">
                                        <td><a href="<?php echo admin_url('estimates/list_estimates/' . $q['id']); ?>" class="bold"><?php echo html_escape($estNo); ?></a></td>
                                        <td><?php echo html_escape($q['client_name']); ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($q['date'])); ?></td>
                                        <td class="text-right bold"><?php echo kv_rupiah($q['total']); ?></td>
                                        <td class="text-center">
                                            <div class="kv-row-actions">
                                                <?php if (has_permission('kv_quotations', '', 'edit')): ?>
                                                <button type="button" class="btn btn-warning btn-xs kv-quote-edit-btn" data-quote="<?php echo html_escape(json_encode($qPayload)); ?>" title="Edit Penawaran">
                                                    <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                                                </button>
                                                <?php endif; ?>
                                                <a href="<?php echo admin_url('estimates/pdf/' . $q['id']); ?>" target="_blank" class="btn btn-default btn-xs" title="Lihat PDF"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> PDF</a>
                                                <?php if (empty($q['invoiceid'])): ?>
                                                    <a href="<?php echo admin_url('kv_suite/convert_estimate_to_invoice/' . $q['id']); ?>" class="btn btn-primary btn-xs" onclick="return confirm('Konversi penawaran ini menjadi Invoice?');"><i class="fa-solid fa-right-left" aria-hidden="true"></i> Jadi Invoice</a>
                                                <?php else: ?>
                                                    <a href="<?php echo admin_url('invoices/list_invoices/' . $q['invoiceid']); ?>" class="btn btn-success btn-xs"><i class="fa-solid fa-check" aria-hidden="true"></i> Invoice</a>
                                                <?php endif; ?>
                                                <?php if (has_permission('kv_quotations', '', 'delete')): ?>
                                                <a href="<?php echo admin_url('kv_suite/delete_quotation/' . $q['id']); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Hapus penawaran <?php echo html_escape($estNo); ?> secara permanen?');" title="Hapus Penawaran">
                                                    <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus
                                                </a>
                                                <?php endif; ?>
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

<!-- Modal Tambah / Edit Prospek WA -->
<div class="modal fade" id="kvFuModal" tabindex="-1" role="dialog" aria-labelledby="kvFuModalTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/save_followup'), ['class' => 'dirty-ignore']); ?>
            <input type="hidden" name="id" id="fu_id" value="" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvFuModalTitle"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Catat Prospek Baru &amp; Jadwal Follow-up</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="fu_name">Nama Prospek / Instansi *</label>
                    <input type="text" name="prospect_name" id="fu_name" class="form-control" required />
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="fu_phone">No. WhatsApp</label>
                            <input type="text" name="phone" id="fu_phone" class="form-control" placeholder="0812xxxxxxxx" />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="fu_val">Estimasi Nilai Order (Rp)</label>
                            <input type="text" inputmode="numeric" data-kv-money="1" name="estimated_value" id="fu_val" class="form-control" placeholder="0" />
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="fu_prod">Produk yang Ditanyakan</label>
                    <input type="text" name="product_interest" id="fu_prod" class="form-control" placeholder="Contoh: 50 pcs Plakat 10mm Wisuda" />
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="fu_date">Jadwal Follow-up (Default H+2)</label>
                            <input type="date" name="next_followup_date" id="fu_date" class="form-control" value="<?php echo date('Y-m-d', strtotime('+2 days')); ?>" />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="fu_stage">Tahap</label>
                            <select name="stage" id="fu_stage" class="form-control">
                                <?php foreach ($stages as $sk => $sm): ?>
                                    <option value="<?php echo $sk; ?>"><?php echo html_escape($sm['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group no-mbot">
                    <label for="fu_notes">Catatan</label>
                    <textarea name="notes" id="fu_notes" rows="2" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" id="kvFuSaveBtn" class="btn btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Prospek</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- Modal Edit Penawaran (Quotation / Estimate) -->
<div class="modal fade" id="kvEditQuoteModal" tabindex="-1" role="dialog" aria-labelledby="kvEditQuoteTitle">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/update_quotation'), ['class' => 'dirty-ignore']); ?>
            <input type="hidden" name="estimate_id" id="eq_id" value="" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvEditQuoteTitle"><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit Penawaran</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="eq_date">Tanggal Penawaran</label>
                            <input type="date" name="date" id="eq_date" class="form-control" required />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="eq_expiry">Berlaku Sampai</label>
                            <input type="date" name="expirydate" id="eq_expiry" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="eq_status">Status Penawaran</label>
                            <select name="status" id="eq_status" class="form-control">
                                <?php foreach ($estStatuses as $esId => $esLbl): ?>
                                    <option value="<?php echo $esId; ?>"><?php echo html_escape($esLbl); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="well well-sm">
                    <div class="clearfix mbot10">
                        <strong>Item Penawaran</strong>
                        <button type="button" id="eq_add_item_btn" class="btn btn-default btn-xs pull-right"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Baris</button>
                    </div>
                    <div id="eq_items_wrap"></div>
                    <div class="text-right mtop10">
                        <span class="text-muted">Total Baru: </span>
                        <strong id="eq_live_total" style="font-size:16px;color:var(--ay-success);">Rp 0</strong>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group no-mbot">
                            <label for="eq_clientnote">Catatan Klien (tampil di PDF)</label>
                            <textarea name="clientnote" id="eq_clientnote" rows="2" class="form-control"></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group no-mbot">
                            <label for="eq_adminnote">Catatan Internal</label>
                            <textarea name="adminnote" id="eq_adminnote" rows="2" class="form-control"></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <a id="eq_perfex_link" href="#" target="_blank" class="btn btn-default pull-left"><i class="fa-solid fa-up-right-from-square" aria-hidden="true"></i> Editor Lengkap Perfex</a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Perubahan Penawaran</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
$(function() {
    $('.modal').on('hidden.bs.modal', function() {
        $(this).find('form').removeClass('dirty');
        $(window).off('beforeunload.areYouSure');
    });

    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function fmtRp(n) {
        return 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
    }

    function parseIdMoney(v) {
        var s = String(v == null ? '' : v).trim();
        if (!s) return 0;
        if (/^\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
        return parseFloat(s.replace(/[^\d.-]/g, '')) || 0;
    }
    function fmtDot(n) {
        var x = Math.round(Number(n) || 0);
        return x > 0 ? x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    }
    function kvRecalcQuickQuote() {
        var grand = 0;
        $('#kv_q_items_wrap .kv-q-row').each(function(idx) {
            $(this).find('.kv-q-row-num').text('Item #' + (idx + 1));
            var q = parseFloat($(this).find('.kv-q-qty').val()) || 0;
            var r = parseIdMoney($(this).find('.kv-q-rate').val());
            var sub = q * r;
            grand += sub;
            $(this).find('.kv-q-row-sub').text(fmtRp(sub));
        });
        $('#kv_q_live_total').text(fmtRp(grand));
    }

    $('#kv_q_client').on('change', function() {
        var opt = $(this).find(':selected');
        if (opt.data('name')) $('#kv_q_name').val(opt.data('name'));
        if (opt.data('phone')) $('#kv_q_phone').val(opt.data('phone'));
    });

    function kvBindQuoteRow($row) {
        var $sel = $row.find('.kv-q-catalog-pick');
        var $qty = $row.find('.kv-q-qty');
        function refreshPrice() {
            var itemId = $sel.val();
            var opt = $sel.find(':selected');
            if (!itemId) { kvRecalcQuickQuote(); return; }
            $row.find('.kv-q-desc').val(opt.data('desc') || '');
            $row.find('.kv-q-long').val(opt.data('long') || '');
            $row.find('.kv-q-unit').val(opt.data('unit') || 'Pcs');
            $.post(admin_url + 'kv_suite/calculate_price', { item_id: itemId, qty: $qty.val() || 1 }, function(resp) {
                var r = typeof resp === 'string' ? JSON.parse(resp) : resp;
                if (r.success && r.data) {
                    $row.find('.kv-q-rate').val(fmtDot(r.data.unit_price));
                    kvRecalcQuickQuote();
                }
            });
        }
        $sel.off('change').on('change', refreshPrice);
        $qty.off('change input').on('change input', function() {
            if ($sel.val()) refreshPrice();
            else kvRecalcQuickQuote();
        });
        $row.find('.kv-q-rate').off('input change').on('input change', kvRecalcQuickQuote);
        if ($sel.val()) refreshPrice();
        else kvRecalcQuickQuote();
    }

    kvBindQuoteRow($('#kv_q_items_wrap .kv-q-row').first());

    $('#kv_q_add_row').on('click', function() {
        var $clone = $('#kv_q_items_wrap .kv-q-row').first().clone();
        $clone.find('select').val('');
        $clone.find('.kv-q-desc, .kv-q-long, .kv-q-rate').val('');
        $clone.find('.kv-q-qty').val(1);
        $clone.find('.kv-q-row-sub').text('Rp 0');
        $('#kv_q_items_wrap').append($clone);
        kvBindQuoteRow($clone);
        kvRecalcQuickQuote();
    });

    $(document).on('click', '.kv-q-rem-row', function() {
        var $rows = $('#kv_q_items_wrap .kv-q-row');
        var $row = $(this).closest('.kv-q-row');
        if ($rows.length > 1) {
            $row.remove();
        } else {
            $row.find('select').val('');
            $row.find('.kv-q-desc, .kv-q-long, .kv-q-rate').val('');
            $row.find('.kv-q-qty').val(1);
        }
        kvRecalcQuickQuote();
    });

    // Add / Edit Prospek Modal
    $('#kvAddFuBtn, #kvAddFuTopBtn').on('click', function() {
        $('#kvFuModalTitle').html('<i class="fa-solid fa-user-plus"></i> Catat Prospek Baru &amp; Jadwal Follow-up');
        $('#kvFuSaveBtn').html('<i class="fa-solid fa-floppy-disk"></i> Simpan Prospek');
        $('#fu_id, #fu_name, #fu_phone, #fu_prod, #fu_notes, #fu_val').val('');
        $('#fu_date').val('<?php echo date('Y-m-d', strtotime('+2 days')); ?>');
        $('#fu_stage').val('new');
        $('#kvFuModal').modal('show');
    });

    $(document).on('click', '.kv-fu-edit-btn', function() {
        try {
            var f = JSON.parse($(this).attr('data-fu'));
            $('#kvFuModalTitle').html('<i class="fa-solid fa-pen"></i> Edit Prospek &amp; Follow-up');
            $('#kvFuSaveBtn').html('<i class="fa-solid fa-floppy-disk"></i> Perbarui Prospek');
            $('#fu_id').val(f.id || '');
            $('#fu_name').val(f.prospect_name || '');
            $('#fu_phone').val(f.phone || '');
            $('#fu_val').val(fmtDot(f.estimated_value || 0));
            $('#fu_prod').val(f.product_interest || '');
            $('#fu_date').val(f.next_followup_date || '');
            $('#fu_stage').val(f.stage || 'new');
            $('#fu_notes').val(f.notes || '');
            $('#kvFuModal').modal('show');
        } catch (e) {}
    });

    // Edit Penawaran (Estimate) Modal
    function eqRecalc() {
        var tot = 0;
        $('#eq_items_wrap .eq-item-row').each(function() {
            var q = parseFloat($(this).find('.eq-qty').val()) || 0;
            var r = parseIdMoney($(this).find('.eq-rate').val());
            tot += q * r;
        });
        $('#eq_live_total').text(fmtRp(tot));
    }

    function eqAddRow(it) {
        it = it || { description: '', long_description: '', qty: 1, rate: 0, unit: 'Pcs' };
        var html = '<div class="eq-item-row row mbot10" style="border-bottom:1px dashed var(--ay-border);padding-bottom:8px;">' +
            '<div class="col-md-5 mbot5"><input type="text" name="item_desc[]" class="form-control input-sm" value="' + esc(it.description) + '" placeholder="Nama Produk *" required />' +
            '<input type="hidden" name="item_long[]" value="' + esc(it.long_description) + '" /></div>' +
            '<div class="col-xs-4 col-md-2 mbot5"><input type="number" name="item_qty[]" class="form-control input-sm eq-qty" value="' + esc(it.qty) + '" min="1" step="any" placeholder="Qty" /></div>' +
            '<div class="col-xs-3 col-md-1 mbot5"><input type="text" name="item_unit[]" class="form-control input-sm" value="' + esc(it.unit || 'Pcs') + '" placeholder="Unit" /></div>' +
            '<div class="col-xs-5 col-md-3 mbot5"><input type="text" inputmode="numeric" data-kv-money="1" name="item_rate[]" class="form-control input-sm eq-rate" value="' + esc(fmtDot(it.rate)) + '" placeholder="Harga Rp" /></div>' +
            '<div class="col-xs-12 col-md-1 text-right"><button type="button" class="btn btn-danger btn-xs eq-rem-row" title="Hapus Baris Item"><i class="fa-solid fa-trash"></i></button></div>' +
        '</div>';
        $('#eq_items_wrap').append(html);
        eqRecalc();
    }

    $(document).on('input change', '.eq-qty, .eq-rate', eqRecalc);
    $(document).on('click', '.eq-rem-row', function() {
        var $rows = $('#eq_items_wrap .eq-item-row');
        var $row = $(this).closest('.eq-item-row');
        if ($rows.length > 1) {
            $row.remove();
        } else {
            $row.find('input[name="item_desc[]"], input[name="item_long[]"], .eq-rate').val('');
            $row.find('.eq-qty').val(1);
        }
        eqRecalc();
    });
    $('#eq_add_item_btn').on('click', function() { eqAddRow(); });

    $(document).on('click', '.kv-quote-edit-btn', function() {
        try {
            var q = JSON.parse($(this).attr('data-quote'));
            $('#kvEditQuoteTitle').html('<i class="fa-solid fa-pen"></i> Edit Penawaran ' + esc(q.est_no) + ' (' + esc(q.client_name) + ')');
            $('#eq_id').val(q.id || '');
            $('#eq_date').val(q.date || '');
            $('#eq_expiry').val(q.expirydate || '');
            $('#eq_status').val(String(q.status || 2));
            $('#eq_clientnote').val(q.clientnote || '');
            $('#eq_adminnote').val(q.adminnote || '');
            $('#eq_perfex_link').attr('href', admin_url + 'estimates/estimate/' + q.id);
            $('#eq_items_wrap').empty();
            if (q.items && q.items.length) {
                q.items.forEach(function(it) { eqAddRow(it); });
            } else {
                eqAddRow();
            }
            $('#kvEditQuoteModal').modal('show');
        } catch (e) {}
    });

    $('.kv-fu-stage').on('change', function() {
        var id = $(this).data('id');
        var stage = $(this).val();
        $.post(admin_url + 'kv_suite/update_followup_stage', { id: id, stage: stage }, function() {
            alert_float('success', 'Tahap prospek diperbarui.');
        });
    });

    $('.kv-fu-wa-btn').on('click', function() {
        var btn = $(this);
        $.post(admin_url + 'kv_suite/send_wa', {
            phone: btn.data('phone'),
            message: btn.data('message'),
            category: 'quotation_followup',
            client_id: btn.data('client-id')
        }, function(resp) {
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (data.success && data.mode === 'wa_me' && data.wa_url) {
                window.open(data.wa_url, '_blank');
            }
            alert_float(data.success ? 'success' : 'warning', data.message || 'Diproses');
        });
    });

    var fuTimer = null;
    function runFuAjaxSearch() {
        var q = ($('#kvFuLiveSearch').val() || '').trim();
        $('#kvFuSearchClear').toggle(q.length > 0);
        $('#kvFuSearchMeta').html('<i class="fa-solid fa-spinner fa-spin"></i> Mencari...');
        fetch(admin_url + 'kv_suite/search_followups?q=' + encodeURIComponent(q), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r) { return r.json(); }).then(function(res) {
            if (!res || !res.success) return;
            var set = {};
            (res.matched_ids || []).forEach(function(id) { set[String(id)] = true; });
            var vis = 0;
            $('#kvFuTbody tr[data-fu-id]').each(function() {
                var ok = !!set[String($(this).attr('data-fu-id'))];
                $(this).toggle(ok);
                if (ok) vis++;
            });
            $('#kvFuSearchMeta').text(vis + ' prospek');
        }).catch(function() {});
    }
    $('#kvFuLiveSearch').on('input search', function() {
        clearTimeout(fuTimer);
        fuTimer = setTimeout(runFuAjaxSearch, 180);
    });
    $('#kvFuSearchClear').on('click', function() {
        $('#kvFuLiveSearch').val('').focus();
        runFuAjaxSearch();
    });

    // Server-side AJAX Live Search on Daftar Penawaran (Estimates)
    var qlTimer = null;
    $('#kvQuoteListSearch').on('input search', function() {
        var q = ($(this).val() || '').trim();
        clearTimeout(qlTimer);
        qlTimer = setTimeout(function() {
            fetch(admin_url + 'kv_suite/search_quotations?q=' + encodeURIComponent(q), {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function(r) { return r.json(); }).then(function(res) {
                if (!res || !res.success) return;
                var set = {};
                (res.matched_ids || []).forEach(function(id) { set[String(id)] = true; });
                var vis = 0;
                $('.kv-quote-list-row').each(function() {
                    var ok = !!set[String($(this).attr('data-est-id'))];
                    $(this).toggle(ok);
                    if (ok) vis++;
                });
                $('#kvQuoteListCount').text(vis);
            }).catch(function() {});
        }, 180);
    });
});
</script>
</body>
</html>
