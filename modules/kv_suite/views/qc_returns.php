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
                                <h3 class="no-margin bold"><i class="fa-solid fa-shield-halved text-primary" aria-hidden="true"></i> Catatan QC, Retur &amp; Komplain</h3>
                                <p class="text-muted mtop5 no-margin">Catat kendala cetak, kerusakan ekspedisi, dan status cetak ulang untuk evaluasi kualitas produksi.</p>
                            </div>
                            <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#kvQcModal">
                                <i class="fa-solid fa-plus"></i> Catat QC / Komplain
                            </button>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Klien &amp; No. SPK</th>
                                        <th>Jenis Kendala</th>
                                        <th>Kronologi / Solusi</th>
                                        <th class="text-right">Biaya Ganti</th>
                                        <th>Status</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($returns)): ?>
                                        <tr><td colspan="7" class="text-center text-muted">Belum ada catatan QC atau komplain. Kualitas produksi terkendali!</td></tr>
                                    <?php else: foreach ($returns as $r):
                                        $stCls = $r['status'] === 'resolved' ? 'label-success' : ($r['status'] === 'replacing' ? 'label-info' : 'label-danger');
                                        $stTxt = $r['status'] === 'resolved' ? 'Selesai' : ($r['status'] === 'replacing' ? 'Cetak Ulang' : 'Terbuka');
                                    ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($r['created_at'])); ?></td>
                                        <td><strong><?php echo html_escape($r['client_name']); ?></strong><?php if (!empty($r['spk_number'])): ?><br /><small class="text-muted"><?php echo html_escape($r['spk_number']); ?></small><?php endif; ?></td>
                                        <td><span class="label label-warning"><?php echo html_escape($r['issue_type']); ?></span></td>
                                        <td><?php echo html_escape($r['description']); ?></td>
                                        <td class="text-right bold"><?php echo kv_rupiah($r['replacement_cost']); ?></td>
                                        <td><span class="label <?php echo $stCls; ?>"><?php echo $stTxt; ?></span></td>
                                        <td class="text-right" style="white-space:nowrap;">
                                            <?php if ($r['status'] === 'open'): ?>
                                                <a href="<?php echo admin_url('kv_suite/kv_ops/update_qc_status/' . (int) $r['id'] . '/replacing'); ?>" class="btn btn-info btn-xs">Cetak Ulang</a>
                                            <?php endif; ?>
                                            <?php if ($r['status'] !== 'resolved'): ?>
                                                <a href="<?php echo admin_url('kv_suite/kv_ops/update_qc_status/' . (int) $r['id'] . '/resolved'); ?>" class="btn btn-success btn-xs">Selesai</a>
                                            <?php endif; ?>
                                            <a href="<?php echo admin_url('kv_suite/kv_ops/delete_qc_return/' . (int) $r['id']); ?>" class="btn btn-danger btn-xs _delete"><i class="fa-solid fa-trash"></i></a>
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

<div class="modal fade" id="kvQcModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <?php echo form_open(admin_url('kv_suite/kv_ops/save_qc_return')); ?>
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Tambah Catatan QC / Retur</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-7 form-group"><label>Nama Klien *</label><input type="text" name="client_name" class="form-control" required /></div>
                    <div class="col-md-5 form-group"><label>No. SPK (Opsional)</label><input type="text" name="spk_number" class="form-control" placeholder="SPK-..." /></div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Jenis Kendala</label>
                        <select name="issue_type" class="form-control">
                            <option value="Cacat Cetak UV">Cacat Cetak UV</option>
                            <option value="Salah Teks / Desain">Salah Teks / Desain</option>
                            <option value="Pecah di Ekspedisi">Pecah di Ekspedisi</option>
                            <option value="Box Rusak / Kurang">Box Rusak / Kurang</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group"><label>Estimasi Biaya Ganti (Rp)</label><input type="number" name="replacement_cost" class="form-control" value="0" /></div>
                </div>
                <div class="form-group"><label>Kronologi &amp; Tindak Lanjut *</label><textarea name="description" class="form-control" rows="3" required></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Catatan</button>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>
<?php init_tail(); ?>
</body>
</html>
