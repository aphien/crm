<?php defined('BASEPATH') or exit('No direct script access allowed');
$CI = &get_instance();
$CI->load->model('kv_suite/kv_suite_model');
$CI->load->helper('kv_suite/kv_suite');
$kvSummary = $CI->kv_suite_model->get_dashboard_summary();
?>
<div class="widget" id="widget-kv-suite-summary" data-name="Karya Veteran Ringkasan Operasional">
    <div class="ay-card ay-balance-composite" style="margin-bottom:18px;">
        <div class="widget-dragger"></div>
        <div class="ay-hero" style="padding:22px 24px;">
            <div class="ay-hero-top">
                <div>
                    <div class="ay-hero-label"><span>Omzet Masuk Bulan Ini (Karya Veteran)</span></div>
                    <h2 class="ay-hero-val" style="font-size:36px;margin:6px 0 10px;"><?php echo kv_rupiah($kvSummary['month_revenue']); ?></h2>
                    <div class="ay-hero-pill">Profit bersih bulan ini: <?php echo kv_rupiah($kvSummary['month_profit']); ?></div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <a href="<?php echo admin_url('kv_suite'); ?>" class="btn" style="background:#ffffff!important;color:#071a3f!important;border-radius:999px!important;padding:9px 18px!important;">Buka Beranda Ayasa</a>
                    <a href="<?php echo admin_url('kv_suite/whatsapp'); ?>" class="btn" style="background:rgba(255,255,255,0.18)!important;color:#ffffff!important;border:1px solid rgba(255,255,255,0.28)!important;border-radius:999px!important;">WA Tagihan</a>
                </div>
            </div>
        </div>
        <div class="ay-summary-strip">
            <a href="<?php echo admin_url('kv_suite/whatsapp'); ?>" class="ay-metric-card ay-m-exp" style="text-decoration:none;">
                <span class="ay-m-ic" aria-hidden="true"><i class="fa-solid fa-bell"></i></span>
                <div class="ay-m-lbl">Piutang / DP (<?php echo (int) $kvSummary['receivable_count']; ?>)</div>
                <div class="ay-m-val"><?php echo kv_rupiah($kvSummary['receivable_amount']); ?></div>
                <div class="ay-m-foot">Klik untuk tagih via WA</div>
            </a>
            <a href="<?php echo admin_url('kv_suite/production'); ?>" class="ay-metric-card ay-m-inc" style="text-decoration:none;">
                <span class="ay-m-ic" aria-hidden="true"><i class="fa-solid fa-gears"></i></span>
                <div class="ay-m-lbl">Antrean Produksi</div>
                <div class="ay-m-val"><?php echo (int) $kvSummary['prod_active']; ?> SPK Aktif</div>
                <div class="ay-m-foot"><?php echo (int) $kvSummary['ship_pending']; ?> paket menunggu kirim</div>
            </a>
            <a href="<?php echo admin_url('kv_suite/quotations'); ?>" class="ay-metric-card ay-m-sav" style="text-decoration:none;">
                <span class="ay-m-ic" aria-hidden="true"><i class="fa-solid fa-file-invoice"></i></span>
                <div class="ay-m-lbl">Follow-up Hari Ini</div>
                <div class="ay-m-val"><?php echo (int) $kvSummary['followup_due']; ?> Prospek</div>
                <div class="ay-m-foot">Pipeline penawaran aktif</div>
            </a>
        </div>
    </div>
</div>
