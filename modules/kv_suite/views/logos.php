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
                                <h4 class="no-margin bold"><i class="fa-solid fa-images text-info"></i> Pengaturan Logo Pengiriman &amp; Logo Bank</h4>
                                <p class="text-muted mtop5 no-margin">Kelola logo ekspedisi (tampil di Label Thermal A6, Surat Jalan, Pengiriman &amp; Lacak Pesanan) serta logo &amp; rekening bank pembayaran (tampil di Invoice &amp; Kwitansi).</p>
                            </div>
                            <div class="kv-page-head-actions">
                                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#kvAddCourierLogoModal">
                                    <i class="fa-solid fa-truck-fast"></i> Tambah Ekspedisi
                                </button>
                                <button type="button" class="btn btn-info btn-sm" id="kvOpenAddBankBtn">
                                    <i class="fa-solid fa-building-columns"></i> Tambah Bank / E-Wallet
                                </button>
                            </div>
                        </div>
                        <hr class="hr-panel-heading" />

                        <ul class="nav nav-tabs kv-pay-tabs mbot15" role="tablist">
                            <li role="presentation" class="<?php echo ($active_tab !== 'banks') ? 'active' : ''; ?>">
                                <a href="#tab-courier-logos" role="tab" data-toggle="tab"><i class="fa-solid fa-truck-fast"></i> Logo Pengiriman / Ekspedisi (<?php echo count($couriers); ?>)</a>
                            </li>
                            <li role="presentation" class="<?php echo ($active_tab === 'banks') ? 'active' : ''; ?>">
                                <a href="#tab-bank-logos" role="tab" data-toggle="tab"><i class="fa-solid fa-building-columns"></i> Logo Bank &amp; Rekening (<?php echo count($banks); ?>)</a>
                            </li>
                        </ul>

                        <div class="tab-content mtop20">
                            <!-- TAB 1: COURIER LOGOS -->
                            <div role="tabpanel" class="tab-pane <?php echo ($active_tab !== 'banks') ? 'active' : ''; ?>" id="tab-courier-logos">
                                <div class="kv-logo-grid">
                                    <?php foreach ($couriers as $cName):
                                        $cKey      = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $cName));
                                        $meta      = kv_courier_logo_meta($cName, $company_logo_url, true);
                                        $logo      = !empty($meta['logos']) ? $meta['logos'][0] : '';
                                        $isCus     = !empty($meta['custom']);
                                        $isBuiltin = in_array($cName, $builtin_couriers, true);
                                        $isActive  = kv_is_courier_logo_active($cName);
                                    ?>
                                    <div class="kv-logo-card<?php echo $isActive ? '' : ' is-inactive'; ?>" style="<?php echo $isActive ? '' : 'opacity:.68;'; ?>">
                                        <div class="kv-logo-preview">
                                            <?php if ($logo !== ''): ?>
                                                <img src="<?php echo html_escape($logo); ?>" alt="<?php echo html_escape($cName); ?>" />
                                            <?php else: ?>
                                                <span class="kv-logo-placeholder"><i class="fa-solid fa-truck"></i></span>
                                            <?php endif; ?>
                                            <span class="kv-logo-tag <?php echo $isActive ? 'is-active' : ''; ?>">
                                                <?php echo $isActive ? ($isCus ? 'Aktif (Custom)' : 'Aktif') : 'Nonaktif'; ?>
                                            </span>
                                        </div>
                                        <div class="kv-logo-info">
                                            <strong><?php echo html_escape($cName); ?></strong>
                                        </div>
                                        <div class="kv-logo-actions">
                                            <?php echo form_open(admin_url('kv_suite/toggle_courier_logo'), ['style' => 'display:inline;']); ?>
                                                <input type="hidden" name="courier_name" value="<?php echo html_escape($cName); ?>" />
                                                <button type="submit" class="btn <?php echo $isActive ? 'btn-success' : 'btn-default'; ?> btn-xs kv-toggle-logo-btn" title="<?php echo $isActive ? 'Nonaktifkan logo ekspedisi ini' : 'Aktifkan logo ekspedisi ini'; ?>">
                                                    <i class="fa-solid <?php echo $isActive ? 'fa-toggle-on' : 'fa-toggle-off'; ?>"></i> <?php echo $isActive ? 'Aktif' : 'Nonaktif'; ?>
                                                </button>
                                            <?php echo form_close(); ?>
                                            <button type="button" class="btn btn-default btn-xs kv-upload-courier-btn" data-name="<?php echo html_escape($cName); ?>">
                                                <i class="fa-solid fa-upload"></i> Ganti Logo
                                            </button>
                                            <?php if ($isCus || !$isBuiltin): ?>
                                                <?php echo form_open(admin_url('kv_suite/delete_courier_logo'), ['style' => 'display:inline;']); ?>
                                                    <input type="hidden" name="courier_name" value="<?php echo html_escape($cName); ?>" />
                                                    <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('<?php echo $isBuiltin ? 'Reset logo ekspedisi ini ke bawaan?' : 'Hapus ekspedisi custom ini?'; ?>');">
                                                        <i class="fa-solid fa-rotate-left"></i> <?php echo $isBuiltin ? 'Reset' : 'Hapus'; ?>
                                                    </button>
                                                <?php echo form_close(); ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- TAB 2: BANK LOGOS -->
                            <div role="tabpanel" class="tab-pane <?php echo ($active_tab === 'banks') ? 'active' : ''; ?>" id="tab-bank-logos">
                                <div class="kv-logo-grid">
                                    <?php foreach ($banks as $b):
                                        $bPayload = [
                                            'slug'           => $b['slug'],
                                            'name'           => $b['name'],
                                            'brand_color'    => $b['brand_color'] ?: '#071A3F',
                                            'account_no'     => $b['account_no'] ?? '',
                                            'account_holder' => $b['account_holder'] ?? '',
                                            'active'         => !empty($b['active']) ? 1 : 0,
                                        ];
                                    ?>
                                    <div class="kv-logo-card">
                                        <div class="kv-logo-preview">
                                            <?php if (!empty($b['logo_url'])): ?>
                                                <img src="<?php echo html_escape($b['logo_url']); ?>" alt="<?php echo html_escape($b['name']); ?>" />
                                            <?php else: ?>
                                                <span class="kv-bank-badge-mark" style="background:<?php echo html_escape($b['brand_color'] ?: '#071A3F'); ?>;">
                                                    <?php echo html_escape(strtoupper($b['name'])); ?>
                                                </span>
                                            <?php endif; ?>
                                            <span class="kv-logo-tag <?php echo !empty($b['active']) ? 'is-active' : ''; ?>">
                                                <?php echo !empty($b['active']) ? 'Tampil di Invoice' : 'Nonaktif'; ?>
                                            </span>
                                        </div>
                                        <div class="kv-logo-info">
                                            <strong><?php echo html_escape($b['name']); ?></strong>
                                            <?php if (!empty($b['account_no'])): ?>
                                                <div class="kv-logo-sub"><code><?php echo html_escape($b['account_no']); ?></code></div>
                                            <?php else: ?>
                                                <div class="kv-logo-sub text-muted">No. rekening belum diisi</div>
                                            <?php endif; ?>
                                            <?php if (!empty($b['account_holder'])): ?>
                                                <div class="kv-logo-sub text-muted">a.n. <?php echo html_escape($b['account_holder']); ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="kv-logo-actions">
                                            <?php echo form_open(admin_url('kv_suite/toggle_bank_logo'), ['style' => 'display:inline;']); ?>
                                                <input type="hidden" name="slug" value="<?php echo html_escape($b['slug']); ?>" />
                                                <button type="submit" class="btn <?php echo !empty($b['active']) ? 'btn-success' : 'btn-default'; ?> btn-xs kv-toggle-logo-btn" title="<?php echo !empty($b['active']) ? 'Nonaktifkan logo bank ini' : 'Aktifkan logo bank ini'; ?>">
                                                    <i class="fa-solid <?php echo !empty($b['active']) ? 'fa-toggle-on' : 'fa-toggle-off'; ?>"></i> <?php echo !empty($b['active']) ? 'Aktif' : 'Nonaktif'; ?>
                                                </button>
                                            <?php echo form_close(); ?>
                                            <button type="button" class="btn btn-info btn-xs kv-edit-bank-btn" data-bank="<?php echo html_escape(json_encode($bPayload)); ?>">
                                                <i class="fa-solid fa-pen"></i> Atur / Logo
                                            </button>
                                            <?php if (empty($b['builtin']) || !empty($b['logo_url'])): ?>
                                                <?php echo form_open(admin_url('kv_suite/delete_bank_logo'), ['style' => 'display:inline;']); ?>
                                                    <input type="hidden" name="slug" value="<?php echo html_escape($b['slug']); ?>" />
                                                    <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('<?php echo !empty($b['builtin']) ? 'Hapus logo custom bank ini?' : 'Hapus bank ini?'; ?>');">
                                                        <i class="fa-solid fa-trash"></i> <?php echo !empty($b['builtin']) ? 'Hapus Logo' : 'Hapus'; ?>
                                                    </button>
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
        </div>
    </div>
</div>

<!-- Modal Upload / Tambah Logo Ekspedisi -->
<div class="modal fade" id="kvAddCourierLogoModal" tabindex="-1" role="dialog" aria-labelledby="kvCourierModalTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open_multipart(admin_url('kv_suite/save_courier_logo'), ['class' => 'dirty-ignore']); ?>
            <div class="modal-header">
                <h4 class="modal-title" id="kvCourierModalTitle"><i class="fa-solid fa-truck-fast text-primary"></i> Upload / Tambah Logo Pengiriman</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="kv_courier_logo_name">Nama Ekspedisi / Kurir *</label>
                    <input type="text" id="kv_courier_logo_name" name="courier_name" class="form-control" placeholder="Contoh: JNE, J&amp;T Express, atau Cargo Baru" required />
                </div>
                <div class="form-group no-mbot">
                    <label for="kv_courier_logo_file">File Logo (PNG / JPG / WEBP, maks 2MB)</label>
                    <input type="file" id="kv_courier_logo_file" name="logo_file" class="form-control" accept=".png,.jpg,.jpeg,.webp,.gif" />
                    <small class="text-muted">Disarankan PNG transparan rasio horizontal (misal 300x100 px).</small>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Simpan Logo</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Logo Bank & Rekening -->
<div class="modal fade" id="kvBankLogoModal" tabindex="-1" role="dialog" aria-labelledby="kvBankModalTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open_multipart(admin_url('kv_suite/save_bank_logo'), ['class' => 'dirty-ignore']); ?>
            <input type="hidden" name="slug" id="kv_bank_slug" value="" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvBankModalTitle"><i class="fa-solid fa-building-columns text-info"></i> Pengaturan Logo Bank &amp; Rekening</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="kv_bank_name">Nama Bank / E-Wallet *</label>
                            <input type="text" id="kv_bank_name" name="name" class="form-control" placeholder="Contoh: Bank BCA" required />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="kv_bank_color">Warna Brand</label>
                            <input type="color" id="kv_bank_color" name="brand_color" class="form-control" value="#071A3F" style="height:38px;padding:3px;" />
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_bank_acc_no">Nomor Rekening / VA</label>
                            <input type="text" id="kv_bank_acc_no" name="account_no" class="form-control" placeholder="Contoh: 1234567890" />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_bank_acc_holder">Atas Nama</label>
                            <input type="text" id="kv_bank_acc_holder" name="account_holder" class="form-control" placeholder="Contoh: CV Karya Veteran" />
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="kv_bank_logo_file">Upload Logo Bank (PNG / JPG / WEBP, maks 2MB)</label>
                    <input type="file" id="kv_bank_logo_file" name="logo_file" class="form-control" accept=".png,.jpg,.jpeg,.webp,.gif" />
                </div>
                <div class="checkbox checkbox-primary no-mbot">
                    <input type="checkbox" id="kv_bank_active" name="active" value="1" checked />
                    <label for="kv_bank_active">Tampilkan logo &amp; rekening bank ini pada tampilan Invoice</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-info"><i class="fa-solid fa-floppy-disk"></i> Simpan Bank</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
$(function() {
    $('.kv-upload-courier-btn').on('click', function() {
        var name = $(this).data('name') || '';
        $('#kvCourierModalTitle').html('<i class="fa-solid fa-truck-fast text-primary"></i> Ganti Logo: ' + name);
        $('#kv_courier_logo_name').val(name);
        $('#kv_courier_logo_file').val('');
        $('#kvAddCourierLogoModal').modal('show');
    });

    $('#kvOpenAddBankBtn').on('click', function() {
        $('#kvBankModalTitle').html('<i class="fa-solid fa-building-columns text-info"></i> Tambah Bank / E-Wallet Baru');
        $('#kv_bank_slug').val('');
        $('#kv_bank_name').val('');
        $('#kv_bank_color').val('#071A3F');
        $('#kv_bank_acc_no').val('');
        $('#kv_bank_acc_holder').val('');
        $('#kv_bank_logo_file').val('');
        $('#kv_bank_active').prop('checked', true);
        $('#kvBankLogoModal').modal('show');
    });

    $('.kv-edit-bank-btn').on('click', function() {
        var d = $(this).data('bank');
        if (typeof d === 'string') { try { d = JSON.parse(d); } catch (e) { d = {}; } }
        $('#kvBankModalTitle').html('<i class="fa-solid fa-building-columns text-info"></i> Atur Bank: ' + (d.name || ''));
        $('#kv_bank_slug').val(d.slug || '');
        $('#kv_bank_name').val(d.name || '');
        $('#kv_bank_color').val(d.brand_color || '#071A3F');
        $('#kv_bank_acc_no').val(d.account_no || '');
        $('#kv_bank_acc_holder').val(d.account_holder || '');
        $('#kv_bank_logo_file').val('');
        $('#kv_bank_active').prop('checked', !!d.active);
        $('#kvBankLogoModal').modal('show');
    });
});
</script>
</body>
</html>
