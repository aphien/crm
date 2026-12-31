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
                                <h3 class="no-margin bold"><i class="fa-solid fa-money-bill-transfer text-primary" aria-hidden="true"></i> Verifikasi Bukti Transfer Klien</h3>
                                <p class="text-muted mtop5 no-margin">Konfirmasi bukti transfer yang diunggah klien. Sekali klik Setujui, pembayaran otomatis tercatat di Invoice &amp; Kwitansi A4 siap cetak.</p>
                            </div>
                            <div class="btn-group btn-group-sm">
                                <a href="<?php echo admin_url('kv_suite/kv_ops/payment_proofs'); ?>" class="btn <?php echo $status === '' ? 'btn-primary' : 'btn-default'; ?>">Semua</a>
                                <a href="<?php echo admin_url('kv_suite/kv_ops/payment_proofs?status=pending'); ?>" class="btn <?php echo $status === 'pending' ? 'btn-warning' : 'btn-default'; ?>">Menunggu</a>
                                <a href="<?php echo admin_url('kv_suite/kv_ops/payment_proofs?status=approved'); ?>" class="btn <?php echo $status === 'approved' ? 'btn-success' : 'btn-default'; ?>">Disetujui</a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>Invoice</th>
                                        <th>Pengirim &amp; Bank</th>
                                        <th class="text-right">Nominal</th>
                                        <th>Bukti Struk</th>
                                        <th>Status</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($proofs)): ?>
                                        <tr><td colspan="7" class="text-center text-muted">Belum ada bukti transfer yang dikirim klien.</td></tr>
                                    <?php else: foreach ($proofs as $pp):
                                        $stCls = $pp['status'] === 'approved' ? 'label-success' : ($pp['status'] === 'rejected' ? 'label-danger' : 'label-warning');
                                        $stTxt = $pp['status'] === 'approved' ? 'Disetujui' : ($pp['status'] === 'rejected' ? 'Ditolak' : 'Menunggu');
                                        $proofUrl = (!empty($pp['proof_file']) && is_file(FCPATH . 'uploads/kv_suite/proofs/' . $pp['proof_file']))
                                            ? base_url('uploads/kv_suite/proofs/' . $pp['proof_file']) : '';
                                    ?>
                                    <tr>
                                        <td><?php echo _dt($pp['created_at']); ?></td>
                                        <td>
                                            <a href="<?php echo admin_url('invoices/list_invoices/' . (int) $pp['invoice_id']); ?>"><strong><?php echo html_escape($pp['invoice_number']); ?></strong></a>
                                            <?php if (!empty($pp['client_name'])): ?><br /><small class="text-muted"><?php echo html_escape($pp['client_name']); ?></small><?php endif; ?>
                                        </td>
                                        <td><strong><?php echo html_escape($pp['sender_name']); ?></strong><br /><small class="text-muted"><?php echo html_escape($pp['bank_name']); ?></small></td>
                                        <td class="text-right bold text-success"><?php echo kv_rupiah($pp['amount']); ?></td>
                                        <td>
                                            <?php if ($proofUrl !== ''): ?>
                                                <a href="<?php echo html_escape($proofUrl); ?>" target="_blank" class="btn btn-default btn-xs"><i class="fa-solid fa-image"></i> Lihat Bukti</a>
                                            <?php else: ?>
                                                <span class="text-muted">Tanpa lampiran</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="label <?php echo $stCls; ?>"><?php echo $stTxt; ?></span></td>
                                        <td class="text-right" style="white-space:nowrap;">
                                            <?php if ($pp['status'] === 'pending'): ?>
                                                <a href="<?php echo admin_url('kv_suite/kv_ops/approve_proof/' . (int) $pp['id']); ?>" class="btn btn-success btn-xs" onclick="return confirm('Setujui bukti transfer ini dan catat otomatis sebagai pembayaran Invoice?');">
                                                    <i class="fa-solid fa-check"></i> Setujui &amp; Catat
                                                </a>
                                                <a href="<?php echo admin_url('kv_suite/kv_ops/reject_proof/' . (int) $pp['id']); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Tolak bukti transfer ini?');">Tolak</a>
                                            <?php else: ?>
                                                <span class="text-muted">Selesai</span>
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
<?php init_tail(); ?>
</body>
</html>
