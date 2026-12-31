<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="kv-portal-wrap" style="max-width:1120px;">
    <div class="panel_s">
        <div class="panel-body">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
                <div>
                    <span class="kv-login-eyebrow"><i class="fa-solid fa-store" aria-hidden="true"></i> PORTAL KLIEN &amp; RESELLER</span>
                    <h2 class="no-margin bold">ACC Desain Online &amp; Order Cepat Grosir</h2>
                    <p class="text-muted mtop5 no-margin">Setujui desain pesanan SPK secara langsung atau pesan produk harga grosir/reseller dalam 1 klik.</p>
                </div>
            </div>

            <!-- Section 1: Online Design Approval (ACC Desain) -->
            <h4 class="bold mbot12"><i class="fa-solid fa-palette text-primary" aria-hidden="true"></i> Persetujuan Desain &amp; Progress SPK Anda</h4>
            <?php if (empty($spks)): ?>
                <div class="alert alert-info">Belum ada lembar produksi (SPK) yang sedang berjalan untuk akun Anda.</div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($spks as $sp):
                        $stMeta = $stages[$sp['stage']] ?? ['label' => $sp['stage'], 'color' => '#475569'];
                        $appSt  = (string) ($sp['design_approval_status'] ?? 'pending');
                        $imgUrl = '';
                        if (!empty($sp['design_file']) && is_file(FCPATH . 'uploads/kv_suite/designs/' . $sp['design_file'])) {
                            $imgUrl = base_url('uploads/kv_suite/designs/' . $sp['design_file']);
                        }
                    ?>
                    <div class="col-md-6 mbot15">
                        <div class="kv-order-card" style="height:100%;">
                            <div class="kv-order-top">
                                <div>
                                    <div class="kv-order-ids">
                                        <span class="kv-order-inv"><?php echo html_escape($sp['spk_number']); ?></span>
                                        <span class="label" style="background:<?php echo html_escape($stMeta['color']); ?>;color:#fff;"><?php echo html_escape($stMeta['label']); ?></span>
                                    </div>
                                    <div class="kv-order-client"><?php echo html_escape($sp['title']); ?> &bull; Qty: <strong><?php echo (float) $sp['qty_total']; ?> pcs</strong></div>
                                </div>
                                <?php if ($appSt === 'approved'): ?>
                                    <span class="label label-success"><i class="fa-solid fa-check"></i> Desain ACC</span>
                                <?php elseif ($appSt === 'revision'): ?>
                                    <span class="label label-warning"><i class="fa-solid fa-pen"></i> Revisi Diminta</span>
                                <?php else: ?>
                                    <span class="label label-info">Menunggu ACC</span>
                                <?php endif; ?>
                            </div>

                            <?php if ($imgUrl !== ''): ?>
                                <div class="mtop10 mbot10 text-center" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:8px;">
                                    <a href="<?php echo html_escape($imgUrl); ?>" target="_blank" rel="noopener">
                                        <img src="<?php echo html_escape($imgUrl); ?>" alt="Desain <?php echo html_escape($sp['spk_number']); ?>" style="max-height:180px;max-width:100%;border-radius:8px;object-fit:contain;" />
                                    </a>
                                </div>
                            <?php endif; ?>

                            <?php if ($appSt !== 'approved' && in_array($sp['stage'], ['design_queue', 'client_approval'], true)): ?>
                                <div class="mtop10" style="display:flex;gap:8px;flex-wrap:wrap;">
                                    <?php echo form_open(site_url('reseller_portal/approve_design'), ['style' => 'display:inline;']); ?>
                                        <input type="hidden" name="spk_id" value="<?php echo (int) $sp['id']; ?>" />
                                        <input type="hidden" name="decision" value="approved" />
                                        <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('Setujui desain ini agar langsung masuk proses Cetak UV / Cutting?');">
                                            <i class="fa-solid fa-circle-check"></i> ACC / Setuju Desain
                                        </button>
                                    <?php echo form_close(); ?>

                                    <button type="button" class="btn btn-warning btn-sm" onclick="var el=document.getElementById('rev-box-<?php echo (int) $sp['id']; ?>'); el.style.display = el.style.display==='none' ? 'block' : 'none';">
                                        <i class="fa-solid fa-comment-dots"></i> Minta Revisi
                                    </button>
                                </div>
                                <div id="rev-box-<?php echo (int) $sp['id']; ?>" style="display:none;margin-top:10px;">
                                    <?php echo form_open(site_url('reseller_portal/approve_design')); ?>
                                        <input type="hidden" name="spk_id" value="<?php echo (int) $sp['id']; ?>" />
                                        <input type="hidden" name="decision" value="revision" />
                                        <textarea name="note" class="form-control" rows="2" placeholder="Tuliskan detail revisi yang diinginkan..." required></textarea>
                                        <button type="submit" class="btn btn-primary btn-xs mtop5">Kirim Catatan Revisi</button>
                                    <?php echo form_close(); ?>
                                </div>
                            <?php elseif (!empty($sp['revision_notes'])): ?>
                                <div class="text-muted mtop5" style="font-size:12px;">Catatan: <?php echo html_escape($sp['revision_notes']); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <hr />

            <!-- Section 2: Wholesale / Reseller Catalog & Quick Order -->
            <div class="row" id="tab-orders">
                <div class="col-md-5 mbot15">
                    <h4 class="bold mbot12"><i class="fa-solid fa-bolt text-primary" aria-hidden="true"></i> Form Order Cepat Reseller</h4>
                    <?php echo form_open(site_url('reseller_portal/quick_order')); ?>
                    <div class="form-group">
                        <label>Pilih Produk Katalog *</label>
                        <select name="product_id" class="form-control" required>
                            <option value="">-- Pilih Produk Plakat / Souvenir --</option>
                            <?php foreach ($catalog as $it): ?>
                                <option value="<?php echo (int) $it['id']; ?>">
                                    <?php echo html_escape($it['description']); ?> (Dasar: <?php echo kv_rupiah($it['rate']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Jumlah Pesanan (Qty) *</label>
                        <input type="number" name="qty" min="1" value="10" class="form-control" required />
                        <small class="text-muted">Harga grosir bertingkat dihitung otomatis sesuai jumlah pesanan.</small>
                    </div>
                    <div class="form-group">
                        <label>Catatan Desain / Tenggat Waktu</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="Contoh: Logo acara wisuda, butuh selesai tanggal 15..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-info btn-block kv-login-submit">
                        <i class="fa-solid fa-paper-plane"></i> Kirim Permintaan Order
                    </button>
                    <?php echo form_close(); ?>
                </div>

                <div class="col-md-7">
                    <h4 class="bold mbot12"><i class="fa-solid fa-clock-rotate-left text-primary" aria-hidden="true"></i> Riwayat Order Cepat Anda</h4>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Produk</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-right">Estimasi</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($my_orders)): ?>
                                    <tr><td colspan="5" class="text-center text-muted">Belum ada order cepat yang dikirim.</td></tr>
                                <?php else: foreach ($my_orders as $mo):
                                    $stCls = $mo['status'] === 'processed' ? 'label-success' : ($mo['status'] === 'cancelled' ? 'label-danger' : 'label-warning');
                                    $stTxt = $mo['status'] === 'processed' ? 'Diproses Admin' : ($mo['status'] === 'cancelled' ? 'Dibatalkan' : 'Menunggu');
                                ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($mo['created_at'])); ?></td>
                                    <td><strong><?php echo html_escape($mo['product_name']); ?></strong></td>
                                    <td class="text-center"><?php echo (int) $mo['qty']; ?></td>
                                    <td class="text-right bold"><?php echo kv_rupiah($mo['total_estimate']); ?></td>
                                    <td><span class="label <?php echo $stCls; ?>"><?php echo $stTxt; ?></span></td>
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
