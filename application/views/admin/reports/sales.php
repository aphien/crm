<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$kvCi = &get_instance();
$kvP  = db_prefix();
$kvYmStart = date('Y-m-01');
$kvYmEnd   = date('Y-m-t');
$kvBaseCurr = get_base_currency();
$kvMonthInvRow = $kvCi->db->select('COALESCE(SUM(total), 0) AS tot, COUNT(id) AS cnt', false)
    ->where('status !=', 5)->where('date >=', $kvYmStart)->where('date <=', $kvYmEnd)
    ->get($kvP . 'invoices')->row();
$kvMonthPayRow = $kvCi->db->select('COALESCE(SUM(amount), 0) AS tot, COUNT(id) AS cnt', false)
    ->where('date >=', $kvYmStart)->where('date <=', $kvYmEnd)
    ->get($kvP . 'invoicepaymentrecords')->row();
$kvUnpaidRow = $kvCi->db->query(
    "SELECT COALESCE(SUM(i.total - COALESCE((SELECT SUM(p.amount) FROM `{$kvP}invoicepaymentrecords` p WHERE p.invoiceid = i.id), 0)), 0) AS due_tot, COUNT(i.id) AS cnt
     FROM `{$kvP}invoices` i WHERE i.status IN (1, 3, 4)"
)->row();
$kvMonthExpRow = $kvCi->db->select('COALESCE(SUM(amount), 0) AS tot', false)
    ->where('date >=', $kvYmStart)->where('date <=', $kvYmEnd)
    ->get($kvP . 'expenses')->row();
$kvMonthInv = $kvMonthInvRow ? (float) $kvMonthInvRow->tot : 0.0;
$kvMonthPay = $kvMonthPayRow ? (float) $kvMonthPayRow->tot : 0.0;
$kvUnpaid   = $kvUnpaidRow ? max(0.0, (float) $kvUnpaidRow->due_tot) : 0.0;
$kvMonthExp = $kvMonthExpRow ? (float) $kvMonthExpRow->tot : 0.0;
?>
<div id="wrapper">
   <div class="content">
      <div class="row">
         <div class="col-md-12">
            <div class="kv-rpt-header">
               <div>
                  <h3 class="kv-rpt-title">
                     <span class="kv-rpt-title-ic"><i class="fa-solid fa-chart-column" aria-hidden="true"></i></span>
                     Laporan Penjualan &amp; Keuangan
                  </h3>
                  <p class="kv-rpt-sub">Ringkasan kinerja keuangan bulan berjalan serta analisis transaksi dan grafik penjualan.</p>
               </div>
               <div class="kv-rpt-tabs">
                  <a href="<?php echo admin_url('reports/sales'); ?>" class="kv-rpt-tab is-active"><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Penjualan</a>
                  <a href="<?php echo admin_url('reports/expenses'); ?>" class="kv-rpt-tab"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Pengeluaran</a>
                  <a href="<?php echo admin_url('reports/expenses_vs_income'); ?>" class="kv-rpt-tab"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Omzet vs Pengeluaran</a>
                  <a href="<?php echo admin_url('kv_suite/kv_ops/profit_loss'); ?>" class="kv-rpt-tab"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i> Laba Rugi</a>
               </div>
            </div>

            <div class="kv-rpt-kpi-row mbot15" style="grid-template-columns:repeat(auto-fit,minmax(210px,1fr));">
               <div class="kv-rpt-kpi">
                  <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-file-invoice text-primary" aria-hidden="true"></i> Omzet Faktur Bulan Ini</div>
                  <div class="kv-rpt-kpi-val"><?php echo app_format_money($kvMonthInv, $kvBaseCurr); ?></div>
                  <small class="text-muted"><?php echo (int) ($kvMonthInvRow->cnt ?? 0); ?> faktur diterbitkan</small>
               </div>
               <div class="kv-rpt-kpi">
                  <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-circle-check text-success" aria-hidden="true"></i> Pembayaran Diterima</div>
                  <div class="kv-rpt-kpi-val text-success"><?php echo app_format_money($kvMonthPay, $kvBaseCurr); ?></div>
                  <small class="text-muted"><?php echo (int) ($kvMonthPayRow->cnt ?? 0); ?> transaksi masuk</small>
               </div>
               <div class="kv-rpt-kpi">
                  <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-hourglass-half text-warning" aria-hidden="true"></i> Total Piutang Aktif</div>
                  <div class="kv-rpt-kpi-val" style="color:#d97706;"><?php echo app_format_money($kvUnpaid, $kvBaseCurr); ?></div>
                  <small class="text-muted"><?php echo (int) ($kvUnpaidRow->cnt ?? 0); ?> faktur belum lunas</small>
               </div>
               <div class="kv-rpt-kpi">
                  <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-receipt text-danger" aria-hidden="true"></i> Pengeluaran Bulan Ini</div>
                  <div class="kv-rpt-kpi-val text-danger"><?php echo app_format_money($kvMonthExp, $kvBaseCurr); ?></div>
                  <small class="text-muted">Biaya operasional &amp; bahan</small>
               </div>
            </div>

            <div class="panel_s">
               <div class="panel-body">
                  <div class="kv-rpt-grid">
                     <div class="kv-rpt-box">
                        <h4 class="kv-rpt-box-hdr"><i class="fa-solid fa-file-lines" aria-hidden="true"></i> Laporan Transaksi</h4>
                        <div class="kv-rpt-list">
                           <button type="button" class="kv-rpt-btn" onclick="init_report(this,'invoices-report'); return false;"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> Laporan Faktur</button>
                           <button type="button" class="kv-rpt-btn" onclick="init_report(this,'payments-received'); return false;"><i class="fa-solid fa-credit-card" aria-hidden="true"></i> Pembayaran Diterima</button>
                           <button type="button" class="kv-rpt-btn" onclick="init_report(this,'items-report'); return false;"><i class="fa-solid fa-cubes" aria-hidden="true"></i> Laporan Produk / Item</button>
                           <button type="button" class="kv-rpt-btn" onclick="init_report(this,'customers-report'); return false;"><i class="fa-solid fa-users" aria-hidden="true"></i> Laporan Pelanggan</button>
                           <button type="button" class="kv-rpt-btn" onclick="init_report(this,'estimates-report'); return false;"><i class="fa-solid fa-handshake" aria-hidden="true"></i> Laporan Penawaran</button>
                        </div>
                        <?php if(total_rows(db_prefix().'invoices',array('status'=>5)) > 0){ ?>
                        <p class="text-danger mtop15 no-mbot" style="font-size:12px;">
                           <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> <?php echo _l('sales_report_cancelled_invoices_not_included'); ?>
                        </p>
                        <?php } ?>
                     </div>
                     <div class="kv-rpt-box">
                        <h4 class="kv-rpt-box-hdr"><i class="fa-solid fa-chart-area" aria-hidden="true"></i> Grafik Analisis</h4>
                        <div class="kv-rpt-list">
                           <button type="button" class="kv-rpt-btn" onclick="init_report(this,'total-income'); return false;"><i class="fa-solid fa-chart-column" aria-hidden="true"></i> Grafik Total Pemasukan</button>
                           <button type="button" class="kv-rpt-btn" onclick="init_report(this,'payment-modes'); return false;"><i class="fa-solid fa-building-columns" aria-hidden="true"></i> Pemasukan per Rekening / Bank</button>
                           <button type="button" class="kv-rpt-btn" onclick="init_report(this,'customers-group'); return false;"><i class="fa-solid fa-tags" aria-hidden="true"></i> Penjualan per Grup Pelanggan</button>
                        </div>
                     </div>
                     <div class="kv-rpt-box">
                        <h4 class="kv-rpt-box-hdr"><i class="fa-solid fa-filter" aria-hidden="true"></i> Filter Periode &amp; Mata Uang</h4>
                        <div class="p5">
                             <?php if(isset($currencies)){ ?>
                  <div id="currency" class="form-group hide">
                     <label for="currency"><i class="fa fa-question-circle" data-toggle="tooltip" title="<?php echo _l('report_sales_base_currency_select_explanation'); ?>"></i> <?php echo _l('currency'); ?></label><br />
                     <select class="selectpicker" name="currency" data-width="100%" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>">
                        <?php foreach($currencies as $currency){
                           $selected = '';
                           if($currency['isdefault'] == 1){
                              $selected = 'selected';
                           }
                           ?>
                           <option value="<?php echo $currency['id']; ?>" <?php echo $selected; ?>><?php echo $currency['name']; ?></option>
                           <?php } ?>
                        </select>
                     </div>
                     <?php } ?>
                     <div id="income-years" class="hide mbot15">
                        <label for="payments_years"><?php echo _l('year'); ?></label><br />
                        <select class="selectpicker" name="payments_years" data-width="100%" onchange="total_income_bar_report();" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>">
                           <?php foreach($payments_years as $year) { ?>
                           <option value="<?php echo $year['year']; ?>"<?php if($year['year'] == date('Y')){echo 'selected';} ?>>
                              <?php echo $year['year']; ?>
                           </option>
                           <?php } ?>
                        </select>
                     </div>
                     <div class="form-group hide" id="report-time">
                        <label for="months-report"><?php echo _l('period_datepicker'); ?></label><br />
                        <select class="selectpicker" name="months-report" data-width="100%" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>">
                           <option value=""><?php echo _l('report_sales_months_all_time'); ?></option>
                           <option value="this_month"><?php echo _l('this_month'); ?></option>
                           <option value="1"><?php echo _l('last_month'); ?></option>
                           <option value="this_year"><?php echo _l('this_year'); ?></option>
                           <option value="last_year"><?php echo _l('last_year'); ?></option>
                           <option value="3" data-subtext="<?php echo _d(date('Y-m-01', strtotime("-2 MONTH"))); ?> - <?php echo _d(date('Y-m-t')); ?>"><?php echo _l('report_sales_months_three_months'); ?></option>
                           <option value="6" data-subtext="<?php echo _d(date('Y-m-01', strtotime("-5 MONTH"))); ?> - <?php echo _d(date('Y-m-t')); ?>"><?php echo _l('report_sales_months_six_months'); ?></option>
                           <option value="12" data-subtext="<?php echo _d(date('Y-m-01', strtotime("-11 MONTH"))); ?> - <?php echo _d(date('Y-m-t')); ?>"><?php echo _l('report_sales_months_twelve_months'); ?></option>
                           <option value="custom"><?php echo _l('period_datepicker'); ?></option>
                        </select>
                     </div>
                     <div id="date-range" class="hide mbot15">
                        <div class="row">
                           <div class="col-md-6">
                              <label for="report-from" class="control-label"><?php echo _l('report_sales_from_date'); ?></label>
                              <div class="input-group date">
                                 <input type="text" class="form-control datepicker" id="report-from" name="report-from">
                                 <div class="input-group-addon">
                                    <i class="fa fa-calendar calendar-icon"></i>
                                 </div>
                              </div>
                           </div>
                           <div class="col-md-6">
                              <label for="report-to" class="control-label"><?php echo _l('report_sales_to_date'); ?></label>
                              <div class="input-group date">
                                 <input type="text" class="form-control datepicker" disabled="disabled" id="report-to" name="report-to">
                                 <div class="input-group-addon">
                                    <i class="fa fa-calendar calendar-icon"></i>
                                 </div>
                              </div>
                           </div>
                        </div>
                     </div>
                     <p id="kv-rpt-filter-hint" class="text-muted mtop10 no-mbot" style="font-size:12.5px;">
                        <i class="fa-solid fa-circle-info" aria-hidden="true"></i> Pilih salah satu laporan di sebelah kiri untuk menampilkan filter periode dan hasil data.
                     </p>
                        </div>
                     </div>
                  </div>
               <div id="report" class="hide">
               <hr class="hr-panel-heading" />
               <h4 class="no-mtop bold" id="kv-rpt-result-heading"><?php echo _l('reports_sales_generated_report'); ?></h4>
               <hr class="hr-panel-heading" />
               <?php $this->load->view('admin/reports/includes/sales_income'); ?>
               <?php $this->load->view('admin/reports/includes/sales_payment_modes'); ?>
               <?php $this->load->view('admin/reports/includes/sales_customers_groups'); ?>
               <?php $this->load->view('admin/reports/includes/sales_customers'); ?>
               <?php $this->load->view('admin/reports/includes/sales_invoices'); ?>
               <?php $this->load->view('admin/reports/includes/sales_items'); ?>
               <?php $this->load->view('admin/reports/includes/sales_estimates'); ?>
               <?php $this->load->view('admin/reports/includes/sales_payments'); ?>
               </div>
            </div>
         </div>
      </div>
   </div>
</div>
</div>
<?php init_tail(); ?>
<?php $this->load->view('admin/reports/includes/sales_js'); ?>
</body>
</html>
