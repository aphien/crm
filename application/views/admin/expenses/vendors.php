<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <?php
                    $kvLowStockCnt = 0;
                    if ($this->db->table_exists(db_prefix() . 'kv_materials')) {
                        $kvLowStockCnt = (int) $this->db->where('current_stock <= min_stock', null, false)->count_all_results(db_prefix() . 'kv_materials');
                    }
                ?>
                <ul class="nav nav-tabs kv-pay-tabs mbot15" role="tablist">
                    <li role="presentation">
                        <a href="<?php echo admin_url('expenses'); ?>"><i class="fa-solid fa-wallet" aria-hidden="true"></i> Pengeluaran &amp; HPP</a>
                    </li>
                    <?php if (is_admin() || has_permission('kv_production', '', 'view')): ?>
                    <li role="presentation">
                        <a href="<?php echo admin_url('kv_suite/kv_ops/inventory'); ?>">
                            <i class="fa-solid fa-warehouse" aria-hidden="true"></i> Stok Bahan Baku
                            <?php if ($kvLowStockCnt > 0): ?><span class="badge" style="background:#dc2626;color:#fff;margin-left:4px;"><?php echo $kvLowStockCnt; ?></span><?php endif; ?>
                        </a>
                    </li>
                    <?php endif; ?>
                    <li role="presentation" class="active">
                        <a href="<?php echo admin_url('expenses/vendors'); ?>"><i class="fa-solid fa-store" aria-hidden="true"></i> Vendor &amp; Supplier</a>
                    </li>
                </ul>
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="kv-page-head">
                            <div class="kv-page-head-info">
                                <h4 class="no-margin bold"><i class="fa-solid fa-store text-info" aria-hidden="true"></i> Pengelola Vendor &amp; Supplier</h4>
                                <p class="text-muted mtop5 no-margin">Kelola data pemasok bahan baku, percetakan, akrilik, dan mitra operasional lengkap dengan kontak HP/WA, email, serta alamat.</p>
                            </div>
                            <div class="kv-page-head-actions">
                                <?php if (has_permission('expenses', '', 'create') || is_admin()): ?>
                                    <button type="button" id="kvAddVendorBtn" class="btn btn-info btn-sm"><i class="fa-solid fa-plus" aria-hidden="true"></i> <span>Tambah Vendor</span></button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <hr class="hr-panel-heading" />

                        <div class="kv-filter-toolbar mbot15">
                            <div class="kv-live-search-bar">
                                <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                                <input type="search" id="kvVendorLiveSearch" class="form-control" placeholder="Cari nama vendor, no. HP, email, atau alamat..." value="<?php echo html_escape($q); ?>" autocomplete="off" />
                                <button type="button" id="kvVendorSearchClear" class="kv-ls-btn" aria-label="Bersihkan pencarian vendor" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                            </div>
                            <span id="kvVendorSearchMeta" class="kv-search-meta"><?php echo count($vendors); ?> vendor terdaftar</span>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Nama Vendor / Supplier</th>
                                        <th>No. HP / WhatsApp</th>
                                        <th>Email</th>
                                        <th>Alamat</th>
                                        <th class="text-right">Total Belanja</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="kvVendorTbody">
                                    <?php if (empty($vendors)): ?>
                                        <tr id="kvVendorEmptyRow"><td colspan="6" class="text-center text-muted">Belum ada data vendor. Klik "Tambah Vendor" untuk menambahkan pemasok baru.</td></tr>
                                    <?php else: foreach ($vendors as $v):
                                        $waDigits = function_exists('kv_format_wa_phone') ? kv_format_wa_phone($v['phone'] ?? '') : preg_replace('/[^0-9]/', '', (string) ($v['phone'] ?? ''));
                                        $payload = [
                                            'id'      => (int) $v['id'],
                                            'name'    => (string) ($v['name'] ?? ''),
                                            'phone'   => (string) ($v['phone'] ?? ''),
                                            'email'   => (string) ($v['email'] ?? ''),
                                            'address' => (string) ($v['address'] ?? ''),
                                            'notes'   => (string) ($v['notes'] ?? ''),
                                        ];
                                    ?>
                                    <tr data-vendor-id="<?php echo (int) $v['id']; ?>">
                                        <td>
                                            <strong><?php echo html_escape($v['name']); ?></strong>
                                            <?php if (!empty($v['notes'])): ?>
                                                <br/><small class="text-muted"><?php echo html_escape($v['notes']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($v['phone'])): ?>
                                                <span><?php echo html_escape($v['phone']); ?></span>
                                                <?php if ($waDigits !== ''): ?>
                                                    <a href="https://wa.me/<?php echo html_escape($waDigits); ?>" target="_blank" rel="noopener" class="btn btn-success btn-xs mleft5" title="Chat WhatsApp Vendor"><i class="fa-brands fa-whatsapp"></i></a>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($v['email'])): ?>
                                                <a href="mailto:<?php echo html_escape($v['email']); ?>"><?php echo html_escape($v['email']); ?></a>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="max-width:280px;white-space:pre-line;font-size:12.5px;"><?php echo html_escape($v['address'] ?: '-'); ?></td>
                                        <td class="text-right">
                                            <strong><?php echo function_exists('kv_rupiah') ? kv_rupiah($v['total_spent'] ?? 0) : number_format((float) ($v['total_spent'] ?? 0), 0, ',', '.'); ?></strong>
                                            <br/><small class="text-muted"><?php echo (int) ($v['expense_count'] ?? 0); ?> transaksi</small>
                                        </td>
                                        <td class="text-center">
                                            <div class="kv-row-actions">
                                                <?php if (has_permission('expenses', '', 'edit') || is_admin()): ?>
                                                    <button type="button" class="btn btn-warning btn-xs kv-edit-vendor-btn" data-vendor="<?php echo html_escape(json_encode($payload)); ?>" title="Edit Vendor">
                                                        <i class="fa-solid fa-pen"></i> Edit
                                                    </button>
                                                <?php endif; ?>
                                                <?php if (has_permission('expenses', '', 'delete') || is_admin()): ?>
                                                    <button type="button" class="btn btn-danger btn-xs kv-del-vendor-btn" data-id="<?php echo (int) $v['id']; ?>" title="Hapus Vendor">
                                                        <i class="fa-solid fa-trash"></i> Hapus
                                                    </button>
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

<!-- Modal Tambah / Edit Vendor -->
<div class="modal fade" id="kvVendorModal" tabindex="-1" role="dialog" aria-labelledby="kvVendorModalTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('expenses/save_vendor'), ['id' => 'kvVendorForm', 'class' => 'dirty-ignore']); ?>
            <input type="hidden" name="id" id="kv_vendor_id" value="0" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvVendorModalTitle"><i class="fa-solid fa-store text-info"></i> Tambah Vendor / Supplier</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="kv_vendor_name">Nama Vendor / Supplier *</label>
                    <input type="text" id="kv_vendor_name" name="name" class="form-control" placeholder="Contoh: Toko Akrilik Sumber Jaya" required />
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_vendor_phone">No. HP / WhatsApp</label>
                            <input type="text" id="kv_vendor_phone" name="phone" class="form-control" placeholder="0812xxxxxxxx" />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_vendor_email">Email</label>
                            <input type="email" id="kv_vendor_email" name="email" class="form-control" placeholder="sales@vendor.com" />
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="kv_vendor_address">Alamat Lengkap</label>
                    <textarea id="kv_vendor_address" name="address" rows="3" class="form-control" placeholder="Jl. ..., Kec. ..., Kota ..."></textarea>
                </div>
                <div class="form-group no-mbot">
                    <label for="kv_vendor_notes">Catatan / Produk Utama (Opsional)</label>
                    <input type="text" id="kv_vendor_notes" name="notes" class="form-control" placeholder="Misal: Supplier akrilik bening 5-15mm & box bludru" />
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" id="kvVendorSaveBtn" class="btn btn-info"><i class="fa-solid fa-floppy-disk"></i> Simpan Vendor</button>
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
    function fmtRp(n) {
        var v = Math.round(parseFloat(n || 0));
        return 'Rp ' + v.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    function waPhone(p) {
        var d = String(p || '').replace(/[^0-9]/g, '');
        if (!d) return '';
        if (d.indexOf('0') === 0) return '62' + d.slice(1);
        if (d.indexOf('8') === 0) return '62' + d;
        return d;
    }

    $('#kvAddVendorBtn').on('click', function() {
        $('#kvVendorModalTitle').html('<i class="fa-solid fa-store text-info"></i> Tambah Vendor / Supplier');
        $('#kv_vendor_id').val('0');
        $('#kv_vendor_name').val('');
        $('#kv_vendor_phone').val('');
        $('#kv_vendor_email').val('');
        $('#kv_vendor_address').val('');
        $('#kv_vendor_notes').val('');
        $('#kvVendorModal').modal('show');
    });

    $(document).on('click', '.kv-edit-vendor-btn', function() {
        var d = $(this).data('vendor');
        if (typeof d === 'string') { try { d = JSON.parse(d); } catch (e) { d = {}; } }
        $('#kvVendorModalTitle').html('<i class="fa-solid fa-pen text-warning"></i> Edit Vendor / Supplier');
        $('#kv_vendor_id').val(d.id || 0);
        $('#kv_vendor_name').val(d.name || '');
        $('#kv_vendor_phone').val(d.phone || '');
        $('#kv_vendor_email').val(d.email || '');
        $('#kv_vendor_address').val(d.address || '');
        $('#kv_vendor_notes').val(d.notes || '');
        $('#kvVendorModal').modal('show');
    });

    $(document).on('click', '.kv-del-vendor-btn', function() {
        var btn = $(this);
        var id = btn.data('id');
        if (!id || !confirm('Hapus vendor ini? Data pengeluaran yang sudah tercatat tidak akan ikut terhapus.')) return;
        btn.prop('disabled', true);
        $.post(admin_url + 'expenses/delete_vendor/' + id, { id: id }, function(resp) {
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (data && data.success) {
                btn.closest('tr').fadeOut(180, function() {
                    $(this).remove();
                    var cnt = $('#kvVendorTbody tr[data-vendor-id]').length;
                    $('#kvVendorSearchMeta').text(cnt + ' vendor terdaftar');
                    if (cnt === 0) {
                        $('#kvVendorTbody').html('<tr id="kvVendorEmptyRow"><td colspan="6" class="text-center text-muted">Belum ada data vendor.</td></tr>');
                    }
                });
                alert_float('success', data.message || 'Vendor dihapus.');
            } else {
                btn.prop('disabled', false);
                alert_float('warning', (data && data.message) || 'Gagal menghapus vendor.');
            }
        });
    });

    var vTimer = null;
    function runVendorSearch() {
        var q = ($('#kvVendorLiveSearch').val() || '').trim();
        $('#kvVendorSearchClear').toggle(q.length > 0);
        $('#kvVendorSearchMeta').html('<i class="fa-solid fa-spinner fa-spin"></i> Mencari...');
        fetch(admin_url + 'expenses/search_vendors?q=' + encodeURIComponent(q), {
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function(r) { return r.json(); }).then(function(res) {
            if (!res || !res.success) return;
            var rows = res.vendors || [];
            $('#kvVendorSearchMeta').text(rows.length + ' vendor ditemukan');
            if (!rows.length) {
                $('#kvVendorTbody').html('<tr id="kvVendorEmptyRow"><td colspan="6" class="text-center text-muted">Tidak ada vendor yang cocok.</td></tr>');
                return;
            }
            var html = rows.map(function(v) {
                var wa = waPhone(v.phone);
                var payload = JSON.stringify({ id: parseInt(v.id, 10), name: v.name || '', phone: v.phone || '', email: v.email || '', address: v.address || '', notes: v.notes || '' });
                return '<tr data-vendor-id="' + v.id + '">' +
                    '<td><strong>' + esc(v.name) + '</strong>' + (v.notes ? '<br/><small class="text-muted">' + esc(v.notes) + '</small>' : '') + '</td>' +
                    '<td>' + (v.phone ? esc(v.phone) + (wa ? ' <a href="https://wa.me/' + esc(wa) + '" target="_blank" rel="noopener" class="btn btn-success btn-xs mleft5"><i class="fa-brands fa-whatsapp"></i></a>' : '') : '<span class="text-muted">-</span>') + '</td>' +
                    '<td>' + (v.email ? '<a href="mailto:' + esc(v.email) + '">' + esc(v.email) + '</a>' : '<span class="text-muted">-</span>') + '</td>' +
                    '<td style="max-width:280px;white-space:pre-line;font-size:12.5px;">' + esc(v.address || '-') + '</td>' +
                    '<td class="text-right"><strong>' + fmtRp(v.total_spent) + '</strong><br/><small class="text-muted">' + (parseInt(v.expense_count || 0, 10)) + ' transaksi</small></td>' +
                    '<td class="text-center"><div class="kv-row-actions">' +
                        '<button type="button" class="btn btn-warning btn-xs kv-edit-vendor-btn" data-vendor="' + esc(payload) + '"><i class="fa-solid fa-pen"></i> Edit</button>' +
                        '<button type="button" class="btn btn-danger btn-xs kv-del-vendor-btn" data-id="' + v.id + '"><i class="fa-solid fa-trash"></i> Hapus</button>' +
                    '</div></td>' +
                '</tr>';
            }).join('');
            $('#kvVendorTbody').html(html);
        }).catch(function() {});
    }
    $('#kvVendorLiveSearch').on('input search', function() {
        clearTimeout(vTimer);
        vTimer = setTimeout(runVendorSearch, 180);
    });
    $('#kvVendorSearchClear').on('click', function() {
        $('#kvVendorLiveSearch').val('').focus();
        runVendorSearch();
    });
});
</script>
</body>
</html>
