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
                                <h3 class="no-margin bold"><i class="fa-solid fa-warehouse text-primary" aria-hidden="true"></i> Stok Bahan Baku Workshop</h3>
                                <p class="text-muted mtop5 no-margin">Pantau ketersediaan akrilik, box beludru, kayu, plat kuningan, dan tinta UV dengan peringatan stok menipis.</p>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#kvMaterialModal" onclick="kvResetMaterialForm()">
                                <i class="fa-solid fa-plus"></i> Tambah Bahan Baku
                            </button>
                        </div>

                        <?php if (!empty($low_stock)): ?>
                        <div class="kv-act-panel mbot15">
                            <div class="kv-act-head">
                                <div class="kv-act-head-left">
                                    <span class="kv-act-badge-ic"><i class="fa-solid fa-triangle-exclamation"></i></span>
                                    <div>
                                        <h4 class="kv-act-title">Peringatan Stok Menipis <span class="kv-act-count"><?php echo count($low_stock); ?> Item</span></h4>
                                        <p class="kv-act-sub">Segera lakukan pembelian ulang ke supplier agar produksi workshop tidak terhambat.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="kv-act-list">
                                <?php foreach ($low_stock as $ls): ?>
                                <div class="kv-act-item">
                                    <div>
                                        <strong><?php echo html_escape($ls['name']); ?></strong>
                                        <span class="label label-danger mleft5">Sisa: <?php echo (float) $ls['current_stock'] . ' ' . html_escape($ls['unit']); ?></span>
                                        <small class="text-muted mleft10">Minimum: <?php echo (float) $ls['min_stock'] . ' ' . html_escape($ls['unit']); ?></small>
                                    </div>
                                    <button type="button" class="btn btn-success btn-xs" onclick="kvOpenStockAdjust(<?php echo (int) $ls['id']; ?>, '<?php echo html_escape(addslashes($ls['name'])); ?>', 'in')">
                                        <i class="fa-solid fa-plus"></i> Tambah Stok Masuk
                                    </button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <form method="get" action="<?php echo admin_url('kv_suite/kv_ops/inventory'); ?>" class="form-inline mbot15" style="display:flex;gap:8px;flex-wrap:wrap;">
                            <input type="search" name="q" value="<?php echo html_escape($q); ?>" class="form-control input-sm" placeholder="Cari nama bahan, SKU, atau vendor..." style="min-width:240px;" />
                            <select name="category" class="form-control input-sm">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?php echo html_escape($c); ?>" <?php echo $category === $c ? 'selected' : ''; ?>><?php echo html_escape($c); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-default btn-sm"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
                        </form>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>SKU</th>
                                        <th>Nama Bahan Baku</th>
                                        <th>Kategori</th>
                                        <th class="text-right">Stok Saat Ini</th>
                                        <th class="text-right">Stok Minimum</th>
                                        <th class="text-right">Harga Satuan</th>
                                        <th>Vendor / Supplier</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($materials)): ?>
                                        <tr><td colspan="8" class="text-center text-muted">Belum ada data bahan baku.</td></tr>
                                    <?php else: foreach ($materials as $m):
                                        $isLow = ((float) $m['current_stock'] <= (float) $m['min_stock']);
                                    ?>
                                    <tr>
                                        <td><code><?php echo html_escape($m['sku'] ?: '-'); ?></code></td>
                                        <td>
                                            <strong><?php echo html_escape($m['name']); ?></strong>
                                            <?php if ($isLow): ?><span class="label label-danger mleft5">Stok Menipis</span><?php endif; ?>
                                        </td>
                                        <td><span class="label label-info"><?php echo html_escape($m['category']); ?></span></td>
                                        <td class="text-right bold <?php echo $isLow ? 'text-danger' : 'text-success'; ?>"><?php echo (float) $m['current_stock'] . ' ' . html_escape($m['unit']); ?></td>
                                        <td class="text-right"><?php echo (float) $m['min_stock'] . ' ' . html_escape($m['unit']); ?></td>
                                        <td class="text-right"><?php echo kv_rupiah($m['unit_cost']); ?></td>
                                        <td><?php echo html_escape($m['vendor_name'] ?: '-'); ?></td>
                                        <td class="text-right" style="white-space:nowrap;">
                                            <button type="button" class="btn btn-success btn-xs" onclick="kvOpenStockAdjust(<?php echo (int) $m['id']; ?>, '<?php echo html_escape(addslashes($m['name'])); ?>', 'in')" title="Stok Masuk"><i class="fa-solid fa-arrow-down"></i> Masuk</button>
                                            <button type="button" class="btn btn-warning btn-xs" onclick="kvOpenStockAdjust(<?php echo (int) $m['id']; ?>, '<?php echo html_escape(addslashes($m['name'])); ?>', 'out')" title="Stok Keluar"><i class="fa-solid fa-arrow-up"></i> Keluar</button>
                                            <button type="button" class="btn btn-default btn-xs" onclick='kvEditMaterial(<?php echo json_encode($m); ?>)'><i class="fa-solid fa-pen"></i></button>
                                            <a href="<?php echo admin_url('kv_suite/kv_ops/delete_material/' . (int) $m['id']); ?>" class="btn btn-danger btn-xs _delete"><i class="fa-solid fa-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if (!empty($logs)): ?>
                        <hr />
                        <h4 class="bold mbot10"><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Mutasi Stok Terakhir</h4>
                        <div class="table-responsive">
                            <table class="table table-condensed table-bordered">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Bahan Baku</th>
                                        <th>Jenis</th>
                                        <th class="text-right">Jumlah</th>
                                        <th>Referensi / SPK</th>
                                        <th>Catatan</th>
                                        <th>Staf</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($logs as $lg): ?>
                                    <tr>
                                        <td><?php echo _dt($lg['created_at']); ?></td>
                                        <td><strong><?php echo html_escape($lg['material_name'] ?: '-'); ?></strong></td>
                                        <td><span class="label <?php echo $lg['type'] === 'in' ? 'label-success' : 'label-warning'; ?>"><?php echo $lg['type'] === 'in' ? 'Masuk' : 'Keluar'; ?></span></td>
                                        <td class="text-right bold"><?php echo ($lg['type'] === 'in' ? '+' : '-') . (float) $lg['qty'] . ' ' . html_escape($lg['unit'] ?? ''); ?></td>
                                        <td><?php echo html_escape($lg['reference'] ?: '-'); ?></td>
                                        <td><?php echo html_escape($lg['notes'] ?: '-'); ?></td>
                                        <td><?php echo html_escape(trim((string) ($lg['staff_name'] ?? '')) ?: '-'); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add / Edit Material Modal -->
<div class="modal fade" id="kvMaterialModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <?php echo form_open(admin_url('kv_suite/kv_ops/save_material')); ?>
        <input type="hidden" name="id" id="kv_mat_id" value="" />
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="kvMatModalTitle">Tambah Bahan Baku</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4 form-group"><label>Kode / SKU</label><input type="text" name="sku" id="kv_mat_sku" class="form-control" placeholder="MAT-AKR-8" /></div>
                    <div class="col-md-8 form-group"><label>Nama Bahan Baku *</label><input type="text" name="name" id="kv_mat_name" class="form-control" required /></div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Kategori</label>
                        <select name="category" id="kv_mat_cat" class="form-control">
                            <?php foreach ($categories as $c): ?><option value="<?php echo html_escape($c); ?>"><?php echo html_escape($c); ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 form-group"><label>Satuan</label><input type="text" name="unit" id="kv_mat_unit" class="form-control" value="Lembar" placeholder="Lembar / Pcs / Liter" /></div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group"><label>Stok Saat Ini</label><input type="number" step="0.01" name="current_stock" id="kv_mat_stock" class="form-control" value="0" /></div>
                    <div class="col-md-4 form-group"><label>Batas Minimum</label><input type="number" step="0.01" name="min_stock" id="kv_mat_min" class="form-control" value="5" /></div>
                    <div class="col-md-4 form-group"><label>Harga Satuan (Rp)</label><input type="number" step="1" name="unit_cost" id="kv_mat_cost" class="form-control" value="0" /></div>
                </div>
                <div class="form-group"><label>Vendor / Supplier</label><input type="text" name="vendor_name" id="kv_mat_vendor" class="form-control" placeholder="Nama supplier bahan" /></div>
                <div class="form-group"><label>Catatan</label><textarea name="notes" id="kv_mat_notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Bahan Baku</button>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>

<!-- Stock In / Out Modal -->
<div class="modal fade" id="kvAdjustModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <?php echo form_open(admin_url('kv_suite/kv_ops/adjust_stock')); ?>
        <input type="hidden" name="material_id" id="kv_adj_mid" value="" />
        <input type="hidden" name="type" id="kv_adj_type" value="in" />
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="kvAdjTitle">Catat Mutasi Stok</h4>
            </div>
            <div class="modal-body">
                <p><strong id="kvAdjMatName"></strong></p>
                <div class="form-group"><label>Jumlah *</label><input type="number" step="0.01" min="0.01" name="qty" class="form-control" required /></div>
                <div class="form-group"><label>Referensi (No. SPK / Nota)</label><input type="text" name="reference" class="form-control" placeholder="Contoh: SPK-202612-0001" /></div>
                <div class="form-group"><label>Catatan</label><input type="text" name="notes" class="form-control" placeholder="Keterangan singkat" /></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Mutasi</button>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>

<script>
function kvResetMaterialForm() {
    $('#kvMatModalTitle').text('Tambah Bahan Baku');
    $('#kv_mat_id').val(''); $('#kv_mat_sku').val(''); $('#kv_mat_name').val('');
    $('#kv_mat_unit').val('Lembar'); $('#kv_mat_stock').val('0'); $('#kv_mat_min').val('5');
    $('#kv_mat_cost').val('0'); $('#kv_mat_vendor').val(''); $('#kv_mat_notes').val('');
}
function kvEditMaterial(m) {
    $('#kvMatModalTitle').text('Edit Bahan Baku');
    $('#kv_mat_id').val(m.id); $('#kv_mat_sku').val(m.sku || ''); $('#kv_mat_name').val(m.name || '');
    $('#kv_mat_cat').val(m.category || 'Akrilik'); $('#kv_mat_unit').val(m.unit || 'Pcs');
    $('#kv_mat_stock').val(m.current_stock || 0); $('#kv_mat_min').val(m.min_stock || 5);
    $('#kv_mat_cost').val(m.unit_cost || 0); $('#kv_mat_vendor').val(m.vendor_name || ''); $('#kv_mat_notes').val(m.notes || '');
    $('#kvMaterialModal').modal('show');
}
function kvOpenStockAdjust(id, name, type) {
    $('#kv_adj_mid').val(id);
    $('#kv_adj_type').val(type);
    $('#kvAdjMatName').text(name);
    $('#kvAdjTitle').text(type === 'in' ? 'Stok Masuk (Pembelian)' : 'Stok Keluar (Pemakaian SPK)');
    $('#kvAdjustModal').modal('show');
}
</script>
<?php init_tail(); ?>
</body>
</html>
