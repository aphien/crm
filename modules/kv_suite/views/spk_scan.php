<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-6 col-md-offset-3">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="mbot15">
                            <span class="label label-primary">SCAN QR SPK WORKSHOP</span>
                            <h3 class="bold mtop10 no-mbot"><?php echo html_escape($order['spk_number']); ?></h3>
                            <p class="text-muted mtop5"><?php echo html_escape($order['title']); ?> &bull; <strong><?php echo html_escape($order['client_name'] ?: '-'); ?></strong></p>
                        </div>

                        <div class="alert alert-info">
                            Tahap Saat Ini: <strong><?php echo html_escape($stages[$order['stage']]['label'] ?? $order['stage']); ?></strong>
                            <?php if (!empty($order['deadline_date'])): ?>
                                <br />Deadline: <strong><?php echo date('d/m/Y', strtotime($order['deadline_date'])); ?></strong>
                            <?php endif; ?>
                        </div>

                        <?php echo form_open(admin_url('kv_suite/kv_ops/spk_scan/' . (int) $order['id'])); ?>
                        <p class="bold">Pilih Tahap Produksi Terbaru (1-Tap Update):</p>
                        <div style="display:grid;grid-template-columns:1fr;gap:10px;">
                            <?php foreach ($stages as $sKey => $sMeta):
                                $isCurrent = ($order['stage'] === $sKey);
                            ?>
                            <button type="submit" name="stage" value="<?php echo html_escape($sKey); ?>"
                                class="btn btn-block <?php echo $isCurrent ? 'btn-primary' : 'btn-default'; ?>"
                                style="text-align:left;padding:12px 16px;font-weight:700;display:flex;align-items:center;justify-content:space-between;">
                                <span><i class="fa <?php echo html_escape($sMeta['icon']); ?> mright5"></i> <?php echo html_escape($sMeta['label']); ?></span>
                                <?php if ($isCurrent): ?><span class="label label-success">Aktif</span><?php endif; ?>
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <?php echo form_close(); ?>

                        <div class="mtop20 text-center">
                            <a href="<?php echo admin_url('kv_suite/production'); ?>" class="btn btn-default btn-sm"><i class="fa-solid fa-table-columns"></i> Kembali ke Board Kanban</a>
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
