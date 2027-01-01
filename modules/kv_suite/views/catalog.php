<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$kvTotalProds = count($products);
$kvProdsWithTier = 0;
$kvTotalTiers = 0;
foreach ($products as $kp) {
    $tc = !empty($kp['tiers']) ? count($kp['tiers']) : 0;
    if ($tc > 0) {
        $kvProdsWithTier++;
        $kvTotalTiers += $tc;
    }
}
$kvPublicCatUrl = site_url('katalog');
?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="kv-rpt-header mbot15">
                    <div>
                        <h3 class="kv-rpt-title">
                            <span class="kv-rpt-title-ic"><i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i></span>
                            Katalog Produk &amp; Harga Grosir
                        </h3>
                        <p class="kv-rpt-sub">Kelola daftar produk, foto katalog, aturan harga bertingkat (tier grosir), dan simulasi penawaran cepat.</p>
                    </div>
                    <div class="kv-rpt-tabs">
                        <a href="<?php echo html_escape($kvPublicCatUrl); ?>" target="_blank" rel="noopener" class="kv-rpt-tab"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Buka Katalog Publik</a>
                        <button type="button" id="kvCopyCatUrlBtn" class="kv-rpt-tab" data-url="<?php echo html_escape($kvPublicCatUrl); ?>" style="cursor:pointer;"><i class="fa-solid fa-link" aria-hidden="true"></i> Salin Link Katalog</button>
                    </div>
                </div>
                <div class="kv-rpt-kpi-row mbot15" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr));">
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-box-open text-primary" aria-hidden="true"></i> Total Produk Katalog</div>
                        <div class="kv-rpt-kpi-val"><?php echo $kvTotalProds; ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-layer-group text-success" aria-hidden="true"></i> Produk Harga Grosir</div>
                        <div class="kv-rpt-kpi-val text-success"><?php echo $kvProdsWithTier; ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-tags text-info" aria-hidden="true"></i> Total Aturan Tier</div>
                        <div class="kv-rpt-kpi-val"><?php echo $kvTotalTiers; ?></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <!-- Kalkulator Harga Grosir Cepat & Tambah Produk -->
            <div class="col-md-5">
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="no-margin bold"><i class="fa-solid fa-calculator text-primary" aria-hidden="true"></i> Kalkulator Harga Grosir Otomatis</h4>
                        <p class="text-muted mtop5">Pilih produk &amp; masukkan jumlah pesanan untuk hitung otomatis harga bertingkat dan langsung buat Penawaran (Quotation).</p>
                        <hr class="hr-panel-heading" />

                        <div class="form-group">
                            <label for="kv_calc_item">Pilih Produk Katalog</label>
                            <select id="kv_calc_item" class="form-control selectpicker" data-live-search="true">
                                <?php foreach ($products as $p): ?>
                                    <option value="<?php echo (int) $p['id']; ?>"><?php echo html_escape($p['description'] . ' (Dasar: ' . kv_rupiah($p['rate']) . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="row">
                            <div class="col-xs-6">
                                <div class="form-group">
                                    <label for="kv_calc_qty">Jumlah Pesanan (Qty)</label>
                                    <input type="number" id="kv_calc_qty" class="form-control" value="25" min="1" />
                                </div>
                            </div>
                            <div class="col-xs-6" style="padding-top:25px;">
                                <button type="button" id="kv_calc_btn" class="btn btn-primary btn-block"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Hitung Harga</button>
                            </div>
                        </div>

                        <div id="kv_calc_result" style="display:none;background:var(--ay-surface);border:1px solid var(--ay-border);border-radius:14px;padding:12px;" class="mtop10">
                            <div class="clearfix mbot5">
                                <span class="text-muted">Tier Aktif:</span>
                                <span id="kv_res_tier" class="label label-info pull-right"></span>
                            </div>
                            <div class="clearfix mbot5">
                                <span class="text-muted">Harga Satuan:</span>
                                <strong id="kv_res_unit" class="pull-right" style="font-size:15px;"></strong>
                            </div>
                            <div class="clearfix mbot5">
                                <span class="text-muted">Total Harga:</span>
                                <strong id="kv_res_total" class="pull-right text-success" style="font-size:18px;"></strong>
                            </div>
                            <div class="clearfix" id="kv_res_save_row" style="display:none;">
                                <span class="text-muted">Hemat Grosir:</span>
                                <span id="kv_res_savings" class="pull-right text-primary bold"></span>
                            </div>
                            <hr style="margin:10px 0;" />
                            <a id="kv_res_to_quote" href="<?php echo admin_url('kv_suite/quotations'); ?>" class="btn btn-success btn-sm btn-block"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> Buat Penawaran dari Hasil Ini</a>
                        </div>
                    </div>
                </div>

                <!-- Tambah Produk Baru -->
                <?php if (has_permission('kv_catalog', '', 'create')): ?>
                <div class="panel_s">
                    <div class="panel-body">
                        <h4 class="no-margin bold"><i class="fa-solid fa-circle-plus text-success" aria-hidden="true"></i> Tambah Produk Katalog Baru</h4>
                        <small class="text-muted">Otomatis tersinkron ke Master Item Invoice &amp; Penawaran Perfex.</small>
                        <hr class="hr-panel-heading" />
                        <?php echo form_open_multipart(admin_url('kv_suite/save_product')); ?>
                            <div class="form-group">
                                <label for="kv_new_prod_desc">Nama Produk *</label>
                                <input type="text" id="kv_new_prod_desc" name="description" class="form-control" placeholder="Contoh: Plakat Akrilik 12mm Custom + Box" required />
                            </div>
                            <div class="form-group">
                                <label for="kv_new_prod_img">Gambar Produk (JPG / PNG / WEBP)</label>
                                <input type="file" id="kv_new_prod_img" name="product_image" class="form-control" accept=".jpg,.jpeg,.png,.webp" />
                                <div id="kv_new_prod_preview" style="display:none;margin-top:8px;">
                                    <img src="" alt="Pratinjau" style="width:68px;height:68px;object-fit:cover;border-radius:10px;border:1px solid var(--ay-border);" />
                                </div>
                                <small class="text-muted">Tampil otomatis di Katalog Admin &amp; Katalog Publik (/katalog).</small>
                            </div>
                            <div class="form-group">
                                <label for="kv_new_prod_long">Spesifikasi Default</label>
                                <textarea id="kv_new_prod_long" name="long_description" rows="2" class="form-control" placeholder="Bahan, ketebalan, UV print, finishing..."></textarea>
                            </div>
                            <div class="row">
                                <div class="col-xs-7">
                                    <div class="form-group">
                                        <label for="kv_new_prod_rate">Harga Dasar Satuan (Rp) *</label>
                                        <input type="text" inputmode="numeric" data-kv-money="1" id="kv_new_prod_rate" name="rate" class="form-control" placeholder="150.000" required />
                                    </div>
                                </div>
                                <div class="col-xs-5">
                                    <div class="form-group">
                                        <label for="kv_new_prod_unit">Satuan</label>
                                        <input type="text" id="kv_new_prod_unit" name="unit" class="form-control" value="Pcs" />
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-success btn-block"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Produk</button>
                        <?php echo form_close(); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Daftar Master Produk & Aturan Harga Bertingkat -->
            <div class="col-md-7">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="kv-page-head mbot10">
                            <div class="kv-page-head-info" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                                <h4 class="no-margin bold"><i class="fa-solid fa-boxes-stacked text-info" aria-hidden="true"></i> Master Katalog Produk (<span id="kvCatCount"><?php echo count($products); ?></span>)</h4>
                                <a href="<?php echo site_url('katalog'); ?>" target="_blank" class="btn btn-default btn-xs"><i class="fa-solid fa-arrow-up-right-from-square"></i> Katalog Publik</a>
                            </div>
                            <div class="kv-live-search-bar" style="max-width:290px;">
                                <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                                <input type="search" id="kvCatalogLiveSearch" class="form-control" placeholder="Cari produk katalog..." value="<?php echo html_escape((string) ($this->input->get('q') ?? '')); ?>" autocomplete="off" />
                                <button type="button" id="kvCatSearchClear" class="kv-ls-btn" aria-label="Bersihkan pencarian" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <hr class="hr-panel-heading" />

                        <div id="kvCatalogEmpty" style="display:none;text-align:center;padding:24px;color:var(--ay-muted);">Tidak ada produk yang cocok dengan kata kunci pencarian.</div>

                        <?php foreach ($products as $p):
                            $prodImgUrl = (!empty($p['image']) && is_file(FCPATH . 'uploads/kv_suite/products/' . $p['image']))
                                ? base_url('uploads/kv_suite/products/' . $p['image']) : '';
                            $prodPayload = [
                                'id'               => (int) $p['id'],
                                'description'      => (string) ($p['description'] ?? ''),
                                'long_description' => (string) ($p['long_description'] ?? ''),
                                'rate'             => (float) ($p['rate'] ?? 0),
                                'unit'             => (string) ($p['unit'] ?: 'Pcs'),
                            ];
                        ?>
                        <div class="panel panel-default mbot15 kv-catalog-card" data-item-id="<?php echo (int) $p['id']; ?>" data-search="<?php echo html_escape(strtolower($p['description'] . ' ' . ($p['long_description'] ?? ''))); ?>">
                            <div class="panel-heading">
                                <div class="kv-page-head" style="align-items:center;">
                                    <div class="kv-page-head-info" style="display:flex;align-items:center;gap:12px;">
                                        <?php if ($prodImgUrl !== ''): ?>
                                            <a href="<?php echo html_escape($prodImgUrl); ?>" target="_blank" rel="noopener" style="flex-shrink:0;">
                                                <img src="<?php echo html_escape($prodImgUrl); ?>" alt="<?php echo html_escape($p['description']); ?>" style="width:54px;height:54px;object-fit:cover;border-radius:10px;border:1px solid var(--ay-border);display:block;" />
                                            </a>
                                        <?php else: ?>
                                            <span style="width:54px;height:54px;border-radius:10px;background:var(--ay-blue-soft);color:var(--ay-blue-text);display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;font-size:18px;" aria-hidden="true"><i class="fa-solid fa-award"></i></span>
                                        <?php endif; ?>
                                        <div>
                                            <strong><?php echo html_escape($p['description']); ?></strong>
                                            <span class="label label-primary" style="font-size:11.5px;margin-left:6px;">Dasar: <?php echo kv_rupiah($p['rate']); ?> / <?php echo html_escape($p['unit'] ?: 'Pcs'); ?></span>
                                            <?php if (!empty($p['long_description'])): ?>
                                                <br/><small class="text-muted"><?php echo html_escape($p['long_description']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="kv-row-actions">
                                        <?php if (has_permission('kv_catalog', '', 'edit')): ?>
                                        <button type="button" class="btn btn-warning btn-xs kv-cat-edit-btn" data-prod="<?php echo html_escape(json_encode($prodPayload)); ?>" title="Edit Produk">
                                            <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                                        </button>
                                        <?php endif; ?>
                                        <?php if (has_permission('kv_catalog', '', 'create')): ?>
                                        <a href="<?php echo admin_url('kv_suite/duplicate_product/' . $p['id']); ?>" class="btn btn-default btn-xs" title="Duplikat Produk &amp; Tier">
                                            <i class="fa-solid fa-copy" aria-hidden="true"></i> Duplikat
                                        </a>
                                        <?php endif; ?>
                                        <?php if (has_permission('kv_catalog', '', 'delete')): ?>
                                        <a href="<?php echo admin_url('kv_suite/delete_product/' . $p['id']); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Hapus produk &quot;<?php echo html_escape($p['description']); ?>&quot; beserta semua tier harganya?');" title="Hapus Produk">
                                            <i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="panel-body" style="padding:12px 14px;">
                                <div class="table-responsive">
                                <table class="table table-condensed table-bordered mbot10">
                                    <thead>
                                        <tr>
                                            <th>Label Tier</th>
                                            <th>Min Qty</th>
                                            <th>Max Qty</th>
                                            <th class="text-right">Harga / Unit</th>
                                            <th class="text-center" width="90">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($p['tiers'])): ?>
                                            <tr><td colspan="5" class="text-muted text-center">Belum ada tier grosir (pakai harga dasar).</td></tr>
                                        <?php else: foreach ($p['tiers'] as $t):
                                            $tierPayload = [
                                                'tier_id'    => (int) $t['id'],
                                                'item_id'    => (int) $p['id'],
                                                'prod_name'  => (string) $p['description'],
                                                'label'      => (string) ($t['label'] ?? ''),
                                                'min_qty'    => (int) $t['min_qty'],
                                                'max_qty'    => $t['max_qty'] !== null ? (int) $t['max_qty'] : '',
                                                'unit_price' => (float) $t['unit_price'],
                                            ];
                                        ?>
                                            <tr>
                                                <td><?php echo html_escape($t['label'] ?: '-'); ?></td>
                                                <td><?php echo (int) $t['min_qty']; ?></td>
                                                <td><?php echo $t['max_qty'] ? (int) $t['max_qty'] : 'Tak terbatas'; ?></td>
                                                <td class="text-right bold text-success"><?php echo kv_rupiah($t['unit_price']); ?></td>
                                                <td class="text-center">
                                                    <div class="kv-row-actions">
                                                        <?php if (has_permission('kv_catalog', '', 'edit')): ?>
                                                        <button type="button" class="btn btn-warning btn-xs kv-tier-edit-btn" data-tier="<?php echo html_escape(json_encode($tierPayload)); ?>" title="Edit Tier">
                                                            <i class="fa-solid fa-pen" aria-hidden="true"></i>
                                                        </button>
                                                        <?php endif; ?>
                                                        <?php if (has_permission('kv_catalog', '', 'delete')): ?>
                                                        <a href="<?php echo admin_url('kv_suite/delete_tier/' . $t['id']); ?>" class="btn btn-danger btn-xs" title="Hapus Tier" onclick="return confirm('Hapus aturan harga tier ini?');">
                                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                        </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                                </div>

                                <?php if (has_permission('kv_catalog', '', 'create')): ?>
                                <?php echo form_open(admin_url('kv_suite/save_tier'), ['class' => 'kv-tier-inline-form mtop10']); ?>
                                    <input type="hidden" name="item_id" value="<?php echo (int) $p['id']; ?>" />
                                    <input type="text" name="label" class="form-control input-sm" placeholder="Label (mis. Grosir 50+)" style="flex:1 1 130px;min-width:110px;" />
                                    <input type="number" name="min_qty" class="form-control input-sm" placeholder="Min" min="1" style="width:74px;" required />
                                    <input type="number" name="max_qty" class="form-control input-sm" placeholder="Max" min="1" style="width:74px;" />
                                    <input type="text" inputmode="numeric" data-kv-money="1" name="unit_price" class="form-control input-sm" placeholder="Harga Rp" style="width:125px;" required />
                                    <button type="submit" class="btn btn-default btn-sm"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah Tier</button>
                                <?php echo form_close(); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT PRODUK KATALOG -->
<div class="modal fade" id="kvEditProdModal" tabindex="-1" role="dialog" aria-labelledby="kvEditProdTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open_multipart(admin_url('kv_suite/save_product'), ['class' => 'dirty-ignore']); ?>
            <input type="hidden" name="id" id="ep_id" value="" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvEditProdTitle"><i class="fa-solid fa-pen" aria-hidden="true"></i> Edit Produk Katalog</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="ep_desc">Nama Produk *</label>
                    <input type="text" name="description" id="ep_desc" class="form-control" required />
                </div>
                <div class="form-group">
                    <label for="ep_img">Ganti Gambar Produk (Opsional, JPG / PNG / WEBP)</label>
                    <input type="file" name="product_image" id="ep_img" class="form-control" accept=".jpg,.jpeg,.png,.webp" />
                </div>
                <div class="form-group">
                    <label for="ep_long">Spesifikasi Default</label>
                    <textarea name="long_description" id="ep_long" rows="3" class="form-control"></textarea>
                </div>
                <div class="row">
                    <div class="col-xs-7">
                        <div class="form-group">
                            <label for="ep_rate">Harga Dasar Satuan (Rp) *</label>
                            <input type="text" inputmode="numeric" data-kv-money="1" name="rate" id="ep_rate" class="form-control" placeholder="0" required />
                        </div>
                    </div>
                    <div class="col-xs-5">
                        <div class="form-group">
                            <label for="ep_unit">Satuan</label>
                            <input type="text" name="unit" id="ep_unit" class="form-control" value="Pcs" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Perbarui Produk</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- MODAL EDIT TIER HARGA GROSIR -->
<div class="modal fade" id="kvEditTierModal" tabindex="-1" role="dialog" aria-labelledby="kvEditTierTitle">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/save_tier'), ['class' => 'dirty-ignore']); ?>
            <input type="hidden" name="tier_id" id="et_tier_id" value="" />
            <input type="hidden" name="item_id" id="et_item_id" value="" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvEditTierTitle"><i class="fa-solid fa-tags" aria-hidden="true"></i> Edit Tier Harga Grosir</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p class="text-muted mbot10"><strong id="et_prod_name"></strong></p>
                <div class="form-group">
                    <label for="et_label">Label Tier</label>
                    <input type="text" name="label" id="et_label" class="form-control" />
                </div>
                <div class="row">
                    <div class="col-xs-6">
                        <div class="form-group">
                            <label for="et_min">Min Qty *</label>
                            <input type="number" name="min_qty" id="et_min" class="form-control" min="1" required />
                        </div>
                    </div>
                    <div class="col-xs-6">
                        <div class="form-group">
                            <label for="et_max">Max Qty</label>
                            <input type="number" name="max_qty" id="et_max" class="form-control" min="1" placeholder="Kosong = tak terbatas" />
                        </div>
                    </div>
                </div>
                <div class="form-group no-mbot">
                    <label for="et_price">Harga Satuan (Rp) *</label>
                    <input type="text" inputmode="numeric" data-kv-money="1" name="unit_price" id="et_price" class="form-control" placeholder="0" required />
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Tier</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
function kvFormatRp(n) {
    return 'Rp ' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}
function kvRunCalc() {
    var itemId = $('#kv_calc_item').val();
    var qty = $('#kv_calc_qty').val();
    if (!itemId) return;
    $.post(admin_url + 'kv_suite/calculate_price', { item_id: itemId, qty: qty }, function(resp) {
        var r = typeof resp === 'string' ? JSON.parse(resp) : resp;
        if (!r.success) return;
        var d = r.data;
        $('#kv_res_tier').text(d.tier_label);
        $('#kv_res_unit').text(kvFormatRp(d.unit_price) + ' / ' + d.unit);
        $('#kv_res_total').text(kvFormatRp(d.subtotal));
        if (d.savings > 0) {
            $('#kv_res_savings').text(kvFormatRp(d.savings));
            $('#kv_res_save_row').show();
        } else {
            $('#kv_res_save_row').hide();
        }
        $('#kv_res_to_quote').attr('href', admin_url + 'kv_suite/quotations?item_id=' + d.item_id + '&qty=' + d.qty);
        $('#kv_calc_result').slideDown();
    });
}
$(function() {
    $('.modal').on('hidden.bs.modal', function() {
        $(this).find('form').removeClass('dirty');
        $(window).off('beforeunload.areYouSure');
    });

    $('#kv_calc_btn').on('click', kvRunCalc);
    $('#kv_calc_item, #kv_calc_qty').on('change', kvRunCalc);
    kvRunCalc();

    // Copy public catalog URL
    $('#kvCopyCatUrlBtn').on('click', function() {
        var url = $(this).attr('data-url') || '';
        if (!url) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function() {
                if (typeof alert_float === 'function') alert_float('success', 'Link Katalog Publik berhasil disalin!');
            });
        } else {
            var $tmp = $('<input>').val(url).appendTo('body').select();
            document.execCommand('copy');
            $tmp.remove();
            if (typeof alert_float === 'function') alert_float('success', 'Link Katalog Publik berhasil disalin!');
        }
    });

    // Live preview for new product image upload
    $('#kv_new_prod_img').on('change', function() {
        var f = this.files && this.files[0];
        if (!f) { $('#kv_new_prod_preview').hide(); return; }
        var r = new FileReader();
        r.onload = function(ev) {
            $('#kv_new_prod_preview img').attr('src', ev.target.result);
            $('#kv_new_prod_preview').show();
        };
        r.readAsDataURL(f);
    });

    // Edit Produk Modal
    $(document).on('click', '.kv-cat-edit-btn', function() {
        try {
            var p = JSON.parse($(this).attr('data-prod'));
            $('#ep_id').val(p.id || '');
            $('#ep_desc').val(p.description || '');
            $('#ep_long').val(p.long_description || '');
            var rv = Math.round(parseFloat(p.rate || 0) || 0);
            $('#ep_rate').val(rv > 0 ? rv.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '');
            $('#ep_unit').val(p.unit || 'Pcs');
            $('#kvEditProdModal').modal('show');
        } catch (e) {}
    });

    // Edit Tier Modal
    $(document).on('click', '.kv-tier-edit-btn', function() {
        try {
            var t = JSON.parse($(this).attr('data-tier'));
            $('#et_tier_id').val(t.tier_id || '');
            $('#et_item_id').val(t.item_id || '');
            $('#et_prod_name').text(t.prod_name || '');
            $('#et_label').val(t.label || '');
            $('#et_min').val(t.min_qty || 1);
            $('#et_max').val(t.max_qty === '' || t.max_qty === null ? '' : t.max_qty);
            var tp = Math.round(parseFloat(t.unit_price || 0) || 0);
            $('#et_price').val(tp > 0 ? tp.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '');
            $('#kvEditTierModal').modal('show');
        } catch (e) {}
    });

    var catTimer = null;
    var catCtrl = null;
    function runCatAjaxSearch() {
        var q = ($('#kvCatalogLiveSearch').val() || '').trim();
        $('#kvCatSearchClear').toggle(q.length > 0);
        if (catCtrl) { try { catCtrl.abort(); } catch (e) {} }
        catCtrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
        fetch(admin_url + 'kv_suite/search_catalog?q=' + encodeURIComponent(q), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            signal: catCtrl ? catCtrl.signal : undefined
        }).then(function(r) { return r.json(); }).then(function(res) {
            if (!res || !res.success) return;
            var set = {};
            (res.matched_ids || []).forEach(function(id) { set[String(id)] = true; });
            var visible = 0;
            $('.kv-catalog-card').each(function() {
                var ok = !!set[String($(this).attr('data-item-id'))];
                $(this).toggle(ok);
                if (ok) visible++;
            });
            $('#kvCatCount').text(visible);
            $('#kvCatalogEmpty').toggle(visible === 0);
        }).catch(function() {});
    }
    $('#kvCatalogLiveSearch').on('input search', function() {
        clearTimeout(catTimer);
        catTimer = setTimeout(runCatAjaxSearch, 180);
    });
    $('#kvCatSearchClear').on('click', function() {
        $('#kvCatalogLiveSearch').val('').focus();
        runCatAjaxSearch();
    });
    if ($('#kvCatalogLiveSearch').val()) runCatAjaxSearch();
});
</script>
</body>
</html>
