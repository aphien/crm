<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <ul class="nav nav-tabs kv-pay-tabs mbot15" role="tablist">
                    <li role="presentation">
                        <a href="<?php echo admin_url('expenses'); ?>"><i class="fa-solid fa-wallet" aria-hidden="true"></i> Pengeluaran &amp; HPP</a>
                    </li>
                    <li role="presentation" class="active">
                        <a href="<?php echo admin_url('kv_suite/kv_ops/inventory'); ?>">
                            <i class="fa-solid fa-warehouse" aria-hidden="true"></i> Stok Bahan Baku
                            <?php if (!empty($low_stock)): ?><span class="badge" style="background:#dc2626;color:#fff;margin-left:4px;"><?php echo count($low_stock); ?></span><?php endif; ?>
                        </a>
                    </li>
                    <li role="presentation">
                        <a href="<?php echo admin_url('expenses/vendors'); ?>"><i class="fa-solid fa-store" aria-hidden="true"></i> Vendor &amp; Supplier</a>
                    </li>
                </ul>
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="kv-page-head">
                            <div class="kv-page-head-info">
                                <h4 class="no-margin bold"><i class="fa-solid fa-warehouse text-primary" aria-hidden="true"></i> Pemasukan &amp; Stok Bahan Baku Workshop</h4>
                                <p class="text-muted mtop5 no-margin">Kelola stok akrilik, box beludru, kayu, plat kuningan, dan tinta UV. Pembelian stok masuk dapat langsung tercatat otomatis ke Pengeluaran &amp; HPP.</p>
                            </div>
                            <div class="kv-page-head-actions">
                                <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#kvMatCategoryModal">
                                    <i class="fa-solid fa-tags" aria-hidden="true"></i> <span>Kategori</span>
                                </button>
                                <a href="<?php echo admin_url('kv_suite/kv_ops/sync_materials_to_invoice'); ?>" class="btn btn-default btn-sm" title="Sinkronkan semua bahan baku ke daftar Item/Produk Invoice">
                                    <i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i> <span>Sinkron Invoice</span>
                                </a>
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#kvMaterialModal" onclick="kvResetMaterialForm()">
                                    <i class="fa-solid fa-plus" aria-hidden="true"></i> <span>Tambah Bahan</span>
                                </button>
                            </div>
                        </div>
                        <hr class="hr-panel-heading" />

                        <?php
                            $kvStockAssetVal = 0.0;
                            foreach ($materials as $matItem) {
                                $kvStockAssetVal += max(0, (float) $matItem['current_stock']) * max(0, (float) $matItem['unit_cost']);
                            }
                        ?>
                        <div class="kv-pay-kpi-grid mbot15">
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-solid fa-boxes-stacked"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Total Jenis Bahan</div>
                                    <div class="kv-pay-kpi-val"><?php echo number_format(count($materials), 0, ',', '.'); ?></div>
                                    <div class="kv-pay-kpi-sub">Terdaftar di gudang workshop</div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic is-green" aria-hidden="true"><i class="fa-solid fa-coins"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Nilai Aset Stok</div>
                                    <div class="kv-pay-kpi-val"><?php echo kv_rupiah($kvStockAssetVal); ?></div>
                                    <div class="kv-pay-kpi-sub">Estimasi nilai persediaan aktif</div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic is-red" aria-hidden="true"><i class="fa-solid fa-triangle-exclamation"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Stok Menipis</div>
                                    <div class="kv-pay-kpi-val"><?php echo number_format(count($low_stock), 0, ',', '.'); ?> Item</div>
                                    <div class="kv-pay-kpi-sub">Di bawah batas minimum</div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic is-amber" aria-hidden="true"><i class="fa-solid fa-wallet"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Pengeluaran Bulan Ini</div>
                                    <div class="kv-pay-kpi-val"><?php echo kv_rupiah($month_expense_total ?? 0); ?></div>
                                    <div class="kv-pay-kpi-sub">Terhubung dengan Pengeluaran &amp; HPP</div>
                                </div>
                            </div>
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
                                    <button type="button" class="btn btn-success btn-xs" onclick="kvOpenStockAdjust(<?php echo (int) $ls['id']; ?>, '<?php echo html_escape(addslashes($ls['name'])); ?>', 'in', <?php echo (float) ($ls['unit_cost'] ?? 0); ?>)">
                                        <i class="fa-solid fa-plus"></i> Tambah Stok Masuk
                                    </button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <form method="get" action="<?php echo admin_url('kv_suite/kv_ops/inventory'); ?>" class="form-inline mbot15" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                            <input type="search" name="q" value="<?php echo html_escape($q); ?>" class="form-control input-sm" placeholder="Cari nama bahan, SKU, atau vendor..." style="min-width:210px;" />
                            <select name="category" class="form-control input-sm">
                                <option value="">Semua Kategori</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?php echo html_escape($c); ?>" <?php echo $category === $c ? 'selected' : ''; ?>><?php echo html_escape($c); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="date" name="date_from" value="<?php echo html_escape($date_from ?? ''); ?>" class="form-control input-sm" title="Dari Tanggal" aria-label="Dari Tanggal" />
                            <input type="date" name="date_to" value="<?php echo html_escape($date_to ?? ''); ?>" class="form-control input-sm" title="Sampai Tanggal" aria-label="Sampai Tanggal" />
                            <button type="submit" class="btn btn-default btn-sm"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> <span>Cari</span></button>
                            <?php if ($q !== '' || $category !== '' || !empty($date_from) || !empty($date_to)): ?>
                                <a href="<?php echo admin_url('kv_suite/kv_ops/inventory'); ?>" class="btn btn-default btn-sm"><i class="fa-solid fa-xmark" aria-hidden="true"></i> Reset</a>
                            <?php endif; ?>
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
                                        <th class="text-right">Harga Beli / Jual</th>
                                        <th>Vendor / Supplier</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($materials)): ?>
                                        <tr><td colspan="8" class="text-center text-muted">Belum ada data bahan baku.</td></tr>
                                    <?php else: foreach ($materials as $m):
                                        $isLow = ((float) $m['current_stock'] <= (float) $m['min_stock']);
                                        $showInvPrice = isset($m['show_price_in_invoice']) ? (int) $m['show_price_in_invoice'] : 1;
                                        $matDateFmt = !empty($m['material_date']) ? date('d/m/Y', strtotime($m['material_date'])) : (!empty($m['created_at']) ? date('d/m/Y', strtotime($m['created_at'])) : '-');
                                    ?>
                                    <tr>
                                        <td>
                                            <code><?php echo html_escape($m['sku'] ?: '-'); ?></code>
                                            <br/><small class="text-muted"><i class="fa-solid fa-calendar" aria-hidden="true"></i> <?php echo $matDateFmt; ?></small>
                                        </td>
                                        <td>
                                            <strong><?php echo html_escape($m['name']); ?></strong>
                                            <?php if ($isLow): ?><span class="label label-danger mleft5">Stok Menipis</span><?php endif; ?>
                                            <?php if (!empty($m['invoice_item_id'])): ?><span class="label label-success mleft5" title="Tersedia di daftar Item Invoice"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> Item Invoice</span><?php endif; ?>
                                        </td>
                                        <td><span class="label label-info"><?php echo html_escape($m['category']); ?></span></td>
                                        <td class="text-right bold <?php echo $isLow ? 'text-danger' : 'text-success'; ?>"><?php echo (float) $m['current_stock'] . ' ' . html_escape($m['unit']); ?></td>
                                        <td class="text-right"><?php echo (float) $m['min_stock'] . ' ' . html_escape($m['unit']); ?></td>
                                        <td class="text-right">
                                            <div><?php echo (float) ($m['unit_cost'] ?? 0) > 0 ? kv_rupiah($m['unit_cost']) : '<span class="text-muted">Opsional</span>'; ?></div>
                                            <?php if (!empty($m['sell_price']) && (float) $m['sell_price'] > 0): ?>
                                                <small class="text-success">Jual: <?php echo kv_rupiah($m['sell_price']); ?></small><br/>
                                            <?php endif; ?>
                                            <a href="<?php echo admin_url('kv_suite/kv_ops/toggle_material_invoice_price/' . (int) $m['id']); ?>" class="btn <?php echo $showInvPrice ? 'btn-success' : 'btn-default'; ?> btn-xs mtop5 kv-toggle-inv-price-btn" title="<?php echo $showInvPrice ? 'Harga tampil di Invoice (klik untuk sembunyikan)' : 'Harga disembunyikan di Invoice (klik untuk tampilkan)'; ?>">
                                                <i class="fa-solid <?php echo $showInvPrice ? 'fa-toggle-on' : 'fa-toggle-off'; ?>" aria-hidden="true"></i> <?php echo $showInvPrice ? 'Harga: Aktif' : 'Harga: Nonaktif'; ?>
                                            </a>
                                        </td>
                                        <td><?php echo html_escape($m['vendor_name'] ?: '-'); ?></td>
                                        <td class="text-right" style="white-space:nowrap;">
                                            <div class="kv-row-actions">
                                                <button type="button" class="btn btn-success btn-xs" onclick="kvOpenStockAdjust(<?php echo (int) $m['id']; ?>, '<?php echo html_escape(addslashes($m['name'])); ?>', 'in', <?php echo (float) ($m['unit_cost'] ?? 0); ?>)" title="Stok Masuk"><i class="fa-solid fa-arrow-down" aria-hidden="true"></i> Masuk</button>
                                                <button type="button" class="btn btn-warning btn-xs" onclick="kvOpenStockAdjust(<?php echo (int) $m['id']; ?>, '<?php echo html_escape(addslashes($m['name'])); ?>', 'out', <?php echo (float) ($m['unit_cost'] ?? 0); ?>)" title="Stok Keluar"><i class="fa-solid fa-arrow-up" aria-hidden="true"></i> Keluar</button>
                                                <button type="button" class="btn btn-default btn-xs" onclick='kvEditMaterial(<?php echo json_encode($m); ?>)' title="Edit"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
                                                <a href="<?php echo admin_url('kv_suite/kv_ops/delete_material/' . (int) $m['id']); ?>" class="btn btn-danger btn-xs _delete" title="Hapus"><i class="fa-solid fa-trash" aria-hidden="true"></i></a>
                                            </div>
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
                    <div class="col-md-5 form-group">
                        <label>Kode / SKU <small class="text-muted">(Otomatis / Manual)</small></label>
                        <div class="input-group">
                            <input type="text" name="sku" id="kv_mat_sku" class="form-control" placeholder="Kosongkan = Otomatis" />
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-default" id="kv_gen_sku_btn" title="Generate SKU Otomatis"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i></button>
                            </span>
                        </div>
                    </div>
                    <div class="col-md-7 form-group"><label>Nama Bahan Baku *</label><input type="text" name="name" id="kv_mat_name" class="form-control" required /></div>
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
                    <div class="col-md-4 form-group"><label>Tanggal Input</label><input type="date" name="material_date" id="kv_mat_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" /></div>
                    <div class="col-md-4 form-group"><label>Stok Saat Ini</label><input type="number" step="0.01" name="current_stock" id="kv_mat_stock" class="form-control" placeholder="0" /></div>
                    <div class="col-md-4 form-group"><label>Batas Minimum</label><input type="number" step="0.01" name="min_stock" id="kv_mat_min" class="form-control" value="5" /></div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group"><label>Harga Beli / Modal (Rp) <small class="text-muted">(Opsional)</small></label><input type="text" inputmode="numeric" data-kv-money="1" name="unit_cost" id="kv_mat_cost" class="form-control" placeholder="0 (Opsional)" /></div>
                    <div class="col-md-6 form-group"><label>Harga Jual / Invoice (Rp) <small class="text-muted">(Opsional)</small></label><input type="text" inputmode="numeric" data-kv-money="1" name="sell_price" id="kv_mat_sell_price" class="form-control" placeholder="0 (Opsional)" /></div>
                </div>
                <div class="form-group">
                    <label style="display:flex;justify-content:space-between;align-items:center;">
                        <span>Supplier / Vendor <small class="text-muted">(Sama dengan Supplier Pengeluaran)</small></span>
                        <a href="<?php echo admin_url('expenses/vendors'); ?>" target="_blank" style="font-size:11.5px;font-weight:700;"><i class="fa-solid fa-store" aria-hidden="true"></i> Kelola Supplier</a>
                    </label>
                    <select name="vendor_name" id="kv_mat_vendor" class="form-control">
                        <option value="">-- Pilih Supplier / Vendor (Opsional) --</option>
                        <?php foreach (($vendors ?? []) as $vd): ?>
                            <option value="<?php echo html_escape($vd['name']); ?>"><?php echo html_escape($vd['name'] . (!empty($vd['phone']) ? ' (' . $vd['phone'] . ')' : '')); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="checkbox checkbox-primary mbot5">
                    <input type="checkbox" name="sync_to_invoice" id="kv_mat_sync_inv" value="1" checked />
                    <label for="kv_mat_sync_inv">Tampilkan bahan baku ini sebagai <strong>Produk / Item di Invoice</strong></label>
                </div>
                <div class="checkbox checkbox-primary mbot10">
                    <input type="checkbox" name="show_price_in_invoice" id="kv_mat_show_price" value="1" checked />
                    <label for="kv_mat_show_price">Tampilkan <strong>Harga Item</strong> otomatis ke dalam Invoice</label>
                </div>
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

<!-- Manage Material Categories Modal -->
<div class="modal fade" id="kvMatCategoryModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa-solid fa-tags text-primary" aria-hidden="true"></i> Kategori Bahan Baku</h4>
            </div>
            <div class="modal-body">
                <?php echo form_open(admin_url('kv_suite/kv_ops/save_material_category')); ?>
                <div class="input-group mbot15">
                    <input type="text" name="category_name" class="form-control" placeholder="Nama kategori baru..." required />
                    <span class="input-group-btn">
                        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
                    </span>
                </div>
                <?php echo form_close(); ?>
                <div style="display:flex;flex-direction:column;gap:6px;max-height:280px;overflow-y:auto;">
                    <?php foreach ($categories as $cIdx => $catItem): ?>
                    <div class="kv-cat-row" style="padding:7px 10px;border:1px solid var(--ay-border);border-radius:10px;background:var(--ay-surface);">
                        <div class="kv-cat-view" style="display:flex;align-items:center;justify-content:space-between;gap:6px;">
                            <strong style="font-size:12.5px;"><?php echo html_escape($catItem); ?></strong>
                            <div style="display:inline-flex;align-items:center;gap:4px;">
                                <button type="button" class="btn btn-warning btn-xs kv-cat-edit-btn" title="Edit Kategori"><i class="fa-solid fa-pen" aria-hidden="true"></i></button>
                                <?php if (count($categories) > 1): ?>
                                <?php echo form_open(admin_url('kv_suite/kv_ops/delete_material_category'), ['style' => 'display:inline;margin:0;']); ?>
                                    <input type="hidden" name="category_name" value="<?php echo html_escape($catItem); ?>" />
                                    <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('Hapus kategori ini?');" title="Hapus Kategori"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
                                <?php echo form_close(); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php echo form_open(admin_url('kv_suite/kv_ops/rename_material_category'), ['class' => 'kv-cat-edit-form', 'style' => 'display:none;margin-top:6px;']); ?>
                            <input type="hidden" name="old_name" value="<?php echo html_escape($catItem); ?>" />
                            <div class="input-group input-group-sm">
                                <input type="text" name="new_name" class="form-control" value="<?php echo html_escape($catItem); ?>" required />
                                <span class="input-group-btn">
                                    <button type="submit" class="btn btn-success" title="Simpan"><i class="fa-solid fa-check" aria-hidden="true"></i></button>
                                    <button type="button" class="btn btn-default kv-cat-cancel-btn" title="Batal"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                </span>
                            </div>
                        <?php echo form_close(); ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Tutup</button>
            </div>
        </div>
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
                <div class="form-group"><label>Tanggal Mutasi *</label><input type="date" name="log_date" id="kv_adj_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required /></div>
                <div class="form-group"><label>Jumlah *</label><input type="number" step="0.01" min="0.01" name="qty" id="kv_adj_qty" class="form-control" required /></div>
                <div id="kv_adj_expense_wrap">
                    <div class="form-group">
                        <label>Total Biaya Pembelian (Rp)</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="purchase_cost" id="kv_adj_cost" class="form-control" placeholder="0" />
                    </div>
                    <div class="checkbox checkbox-primary mbot10">
                        <input type="checkbox" name="record_expense" id="kv_adj_rec_exp" value="1" checked />
                        <label for="kv_adj_rec_exp">Catat otomatis ke Pengeluaran &amp; HPP</label>
                    </div>
                </div>
                <div class="form-group"><label>Referensi (No. SPK / Nota)</label><input type="text" name="reference" class="form-control" placeholder="Contoh: SPK-202612-0001 / Nota Supplier" /></div>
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

<?php init_tail(); ?>
<script>
function kvResetMaterialForm() {
    $('#kvMatModalTitle').text('Tambah Bahan Baku');
    $('#kv_mat_id').val(''); $('#kv_mat_sku').val(''); $('#kv_mat_name').val('');
    $('#kv_mat_unit').val('Lembar'); $('#kv_mat_stock').val(''); $('#kv_mat_min').val('5');
    $('#kv_mat_date').val('<?php echo date('Y-m-d'); ?>');
    $('#kv_mat_cost').val(''); $('#kv_mat_sell_price').val(''); $('#kv_mat_vendor').val(''); $('#kv_mat_notes').val('');
    $('#kv_mat_sync_inv').prop('checked', true);
    $('#kv_mat_show_price').prop('checked', true);
}
function kvEditMaterial(m) {
    $('#kvMatModalTitle').text('Edit Bahan Baku');
    $('#kv_mat_id').val(m.id); $('#kv_mat_sku').val(m.sku || ''); $('#kv_mat_name').val(m.name || '');
    $('#kv_mat_cat').val(m.category || 'Akrilik'); $('#kv_mat_unit').val(m.unit || 'Pcs');
    $('#kv_mat_date').val(m.material_date ? String(m.material_date).substring(0, 10) : '<?php echo date('Y-m-d'); ?>');
    $('#kv_mat_stock').val(parseFloat(m.current_stock || 0) || ''); $('#kv_mat_min').val(m.min_stock || 5);
    var uc = Math.round(parseFloat(m.unit_cost || 0) || 0);
    var sp = Math.round(parseFloat(m.sell_price || 0) || 0);
    $('#kv_mat_cost').val(uc > 0 ? uc.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '');
    $('#kv_mat_sell_price').val(sp > 0 ? sp.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '');
    var vName = m.vendor_name || '';
    if (vName && $('#kv_mat_vendor option[value="' + vName.replace(/"/g, '\\"') + '"]').length === 0) {
        $('#kv_mat_vendor').append($('<option>', { value: vName, text: vName }));
    }
    $('#kv_mat_vendor').val(vName);
    $('#kv_mat_sync_inv').prop('checked', true);
    $('#kv_mat_show_price').prop('checked', typeof m.show_price_in_invoice === 'undefined' ? true : (parseInt(m.show_price_in_invoice, 10) === 1));
    $('#kv_mat_notes').val(m.notes || '');
    $('#kvMaterialModal').modal('show');
}
var kvAdjUnitCost = 0;
function kvOpenStockAdjust(id, name, type, unitCost) {
    kvAdjUnitCost = parseFloat(unitCost || 0) || 0;
    $('#kv_adj_mid').val(id);
    $('#kv_adj_type').val(type);
    $('#kvAdjMatName').text(name);
    $('#kvAdjTitle').text(type === 'in' ? 'Stok Masuk (Pembelian Bahan)' : 'Stok Keluar (Pemakaian SPK)');
    $('#kv_adj_date').val('<?php echo date('Y-m-d'); ?>');
    $('#kv_adj_qty').val('');
    $('#kv_adj_cost').val('');
    $('#kv_adj_expense_wrap').toggle(type === 'in');
    $('#kv_adj_rec_exp').prop('checked', type === 'in');
    $('#kvAdjustModal').modal('show');
}
$(function() {
    $('#kv_gen_sku_btn').on('click', function() {
        var $btn = $(this);
        var cat  = $('#kv_mat_cat').val() || '';
        var name = $('#kv_mat_name').val() || '';
        var id   = $('#kv_mat_id').val() || '0';
        $btn.prop('disabled', true);
        $.getJSON('<?php echo admin_url('kv_suite/kv_ops/next_sku'); ?>', { category: cat, name: name, id: id }, function(res) {
            if (res && res.ok && res.sku) {
                $('#kv_mat_sku').val(res.sku).focus();
            }
        }).always(function() {
            $btn.prop('disabled', false);
        });
    });
    $('#kv_adj_qty').on('input change', function() {
        if ($('#kv_adj_type').val() === 'in' && kvAdjUnitCost > 0) {
            var q = parseFloat($(this).val() || 0) || 0;
            var tot = q > 0 ? Math.round(q * kvAdjUnitCost) : 0;
            $('#kv_adj_cost').val(tot > 0 ? tot.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '');
        }
    });
    $(document).on('click', '.kv-cat-edit-btn', function() {
        var $row = $(this).closest('.kv-cat-row');
        $row.find('.kv-cat-view').hide();
        $row.find('.kv-cat-edit-form').show().find('input[name="new_name"]').focus().select();
    });
    $(document).on('click', '.kv-cat-cancel-btn', function() {
        var $row = $(this).closest('.kv-cat-row');
        $row.find('.kv-cat-edit-form').hide();
        $row.find('.kv-cat-view').show();
    });
});
</script>
</body>
</html>
