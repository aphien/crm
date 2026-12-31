<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$receiptNo    = 'KWT-' . str_pad((string) $payment->paymentid, 6, '0', STR_PAD_LEFT);
$invoiceNo    = format_invoice_number($payment->invoice->id);
$currencyName = $payment->invoice->currency_name;
$isPaid       = ($payment->invoice->status == Invoices_model::STATUS_PAID);
$isCancelled  = ($payment->invoice->status == Invoices_model::STATUS_CANCELLED);
$leftToPay    = (!$isPaid && !$isCancelled) ? get_invoice_total_left_to_pay($payment->invoice->id, $payment->invoice->total) : 0;
$statusLabel  = $isPaid ? 'LUNAS' : ($isCancelled ? 'DIBATALKAN' : 'PEMBAYARAN SEBAGIAN (DP)');
$statusClass  = $isPaid ? 'kv-kwt-status-paid' : ($isCancelled ? 'kv-kwt-status-cancel' : 'kv-kwt-status-partial');
$terbilangStr = function_exists('kv_terbilang') ? (trim(kv_terbilang($payment->amount)) . ' Rupiah') : '';
$companyName  = get_option('invoice_company_name') ?: get_option('companyname') ?: 'Karya Veteran';
$darkLogo     = trim((string) get_option('company_logo_dark'));
$mainLogo     = trim((string) get_option('company_logo'));
$logoUrl      = '';
if ($darkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $darkLogo)) {
    $logoUrl = base_url('uploads/company/' . $darkLogo);
} elseif ($mainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $mainLogo)) {
    $logoUrl = base_url('uploads/company/' . $mainLogo);
} else {
    $logoUrl = base_url('modules/kv_suite/assets/icons/icon-192.png');
}
?>
<div id="wrapper">
	<div class="content">
		<div class="row">
			<div class="col-md-5">
				<div class="panel_s">
					<?php echo form_open($this->uri->uri_string()); ?>
					<div class="panel-body">
						<h4 class="no-margin bold"><i class="fa-solid fa-pen-to-square text-info"></i> <?php echo _l('payment_edit_for_invoice'); ?> <a href="<?php echo admin_url('invoices/list_invoices/'.$payment->invoiceid); ?>"><?php echo $invoiceNo; ?></a></h4>
						<hr class="hr-panel-heading" />
						<?php echo render_input('amount','payment_edit_amount_received',$payment->amount,'number'); ?>
						<?php echo render_date_input('date','payment_edit_date',_d($payment->date)); ?>
						<?php echo render_select('paymentmode',$payment_modes,array('id','name'),'payment_mode',$payment->paymentmode); ?>
						<i class="fa-solid fa-circle-question" data-toggle="tooltip" data-title="<?php echo _l('payment_method_info'); ?>"></i>
						<?php echo render_input('paymentmethod','payment_method',$payment->paymentmethod); ?>
						<?php echo render_input('transactionid','payment_transaction_id',$payment->transactionid); ?>
						<?php echo render_textarea('note','note',$payment->note,array('rows'=>5)); ?>
						<div class="btn-bottom-toolbar text-right">
							<button type="submit" class="btn btn-info"><i class="fa-solid fa-floppy-disk"></i> <?php echo _l('submit'); ?></button>
						</div>
					</div>
					<?php echo form_close(); ?>
				</div>
			</div>
			<div class="col-md-7">
				<div class="panel_s kv-kwt-panel">
					<div class="panel-body">
						<div class="kv-kwt-toolbar">
							<div>
								<h4 class="no-margin bold"><i class="fa-solid fa-receipt text-info"></i> <?php echo _l('payment_view_heading'); ?></h4>
								<small class="text-muted">Pratinjau resmi dokumen kwitansi pembayaran</small>
							</div>
							<div class="kv-kwt-actions">
								<a href="#" data-toggle="modal" data-target="#payment_send_to_client" class="payment-send-to-client btn-with-tooltip btn btn-default btn-sm" title="Kirim Email ke Klien">
									<i class="fa-solid fa-envelope"></i> <span class="kv-hide-mobile">Email</span>
								</a>
								<a href="<?php echo admin_url('payments/pdf/'.$payment->paymentid.'?print=true'); ?>" target="_blank" class="btn btn-primary btn-sm">
									<i class="fa-solid fa-print"></i> Cetak
								</a>
								<div class="btn-group">
									<a href="#" class="btn btn-default btn-sm dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
										<i class="fa-solid fa-file-pdf"></i> PDF <span class="caret"></span>
									</a>
									<ul class="dropdown-menu dropdown-menu-right">
										<li>
											<a href="<?php echo admin_url('payments/pdf/'.$payment->paymentid.'?output_type=I&paper=a4'); ?>" target="_blank">
												<i class="fa-solid fa-eye"></i> Lihat PDF A4 Full
											</a>
										</li>
										<li>
											<a href="<?php echo admin_url('payments/pdf/'.$payment->paymentid.'?output_type=I&paper=f4'); ?>" target="_blank">
												<i class="fa-solid fa-file-lines"></i> Lihat PDF F4 / Folio Full
											</a>
										</li>
										<li class="divider"></li>
										<li>
											<a href="<?php echo admin_url('payments/pdf/'.$payment->paymentid.'?paper=a4'); ?>">
												<i class="fa-solid fa-download"></i> Download A4
											</a>
										</li>
										<li>
											<a href="<?php echo admin_url('payments/pdf/'.$payment->paymentid.'?paper=f4'); ?>">
												<i class="fa-solid fa-download"></i> Download F4 (Folio)
											</a>
										</li>
										<li class="divider"></li>
										<li>
											<a href="<?php echo admin_url('payments/pdf/'.$payment->paymentid.'?print=true&paper=a4'); ?>" target="_blank">
												<i class="fa-solid fa-print"></i> Cetak A4
											</a>
										</li>
										<li>
											<a href="<?php echo admin_url('payments/pdf/'.$payment->paymentid.'?print=true&paper=f4'); ?>" target="_blank">
												<i class="fa-solid fa-print"></i> Cetak F4 (Folio)
											</a>
										</li>
									</ul>
								</div>
								<?php if(has_permission('payments','','delete')){ ?>
									<a href="<?php echo admin_url('payments/delete/'.$payment->paymentid); ?>" class="btn btn-danger btn-sm _delete" title="Hapus Pembayaran">
										<i class="fa-solid fa-trash"></i>
									</a>
								<?php } ?>
							</div>
						</div>

						<!-- Official Receipt Paper Sheet -->
						<div class="kv-kwt-sheet mtop15">
							<div class="kv-kwt-top-bar"></div>
							<div class="kv-kwt-head">
								<div class="kv-kwt-brand">
									<img src="<?php echo html_escape($logoUrl); ?>" alt="<?php echo html_escape($companyName); ?>" class="kv-kwt-logo" />
									<div class="kv-kwt-org"><?php echo format_organization_info(); ?></div>
								</div>
								<div class="kv-kwt-docmeta">
									<div class="kv-kwt-title"><?php echo mb_strtoupper(_l('payment_receipt'), 'UTF-8'); ?></div>
									<div class="kv-kwt-subtitle">OFFICIAL PAYMENT RECEIPT</div>
									<div class="kv-kwt-no">No. <strong><?php echo html_escape($receiptNo); ?></strong></div>
									<span class="kv-kwt-status <?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span>
								</div>
							</div>

							<div class="kv-kwt-grid">
								<div class="kv-kwt-box">
									<div class="kv-kwt-box-label">DITERIMA DARI</div>
									<div class="kv-kwt-box-body"><?php echo format_customer_info($payment->invoice, 'payment', 'billing', true); ?></div>
								</div>
								<div class="kv-kwt-box">
									<div class="kv-kwt-box-label">DETAIL TRANSAKSI</div>
									<div class="kv-kwt-dl">
										<div><span>Tanggal Bayar</span><strong><?php echo _d($payment->date); ?></strong></div>
										<div>
											<span>Metode Bayar</span>
											<strong>
												<?php echo html_escape($payment->name); ?>
												<?php if(!empty($payment->paymentmethod)){ echo ' (' . html_escape($payment->paymentmethod) . ')'; } ?>
											</strong>
										</div>
										<div><span>No. Faktur</span><strong><a href="<?php echo admin_url('invoices/list_invoices/'.$payment->invoiceid); ?>"><?php echo $invoiceNo; ?></a></strong></div>
										<?php if(!empty($payment->transactionid)) { ?>
											<div><span>ID Transaksi</span><strong><?php echo html_escape($payment->transactionid); ?></strong></div>
										<?php } ?>
									</div>
								</div>
							</div>

							<div class="kv-kwt-amount-band">
								<div class="kv-kwt-amount-left">
									<div class="kv-kwt-amount-lbl">JUMLAH PEMBAYARAN DITERIMA</div>
									<?php if ($terbilangStr !== ''): ?>
										<div class="kv-kwt-terbilang">Terbilang: <?php echo html_escape($terbilangStr); ?></div>
									<?php endif; ?>
								</div>
								<div class="kv-kwt-amount-val"><?php echo app_format_money($payment->amount, $currencyName); ?></div>
							</div>

							<div class="kv-kwt-table-wrap">
								<h5 class="kv-kwt-sec-title"><?php echo _l('payment_for_string'); ?></h5>
								<div class="table-responsive">
									<table class="table kv-kwt-table">
										<thead>
											<tr>
												<th><?php echo _l('payment_table_invoice_number'); ?></th>
												<th><?php echo _l('payment_table_invoice_date'); ?></th>
												<th class="text-right"><?php echo _l('payment_table_invoice_amount_total'); ?></th>
												<th class="text-right"><?php echo _l('payment_table_payment_amount_total'); ?></th>
												<?php if(!$isPaid && !$isCancelled) { ?>
													<th class="text-right"><?php echo _l('invoice_amount_due'); ?></th>
												<?php } ?>
											</tr>
										</thead>
										<tbody>
											<tr>
												<td class="bold"><?php echo $invoiceNo; ?></td>
												<td><?php echo _d($payment->invoice->date); ?></td>
												<td class="text-right"><?php echo app_format_money($payment->invoice->total, $currencyName); ?></td>
												<td class="text-right bold text-success"><?php echo app_format_money($payment->amount, $currencyName); ?></td>
												<?php if(!$isPaid && !$isCancelled) { ?>
													<td class="text-right bold text-danger"><?php echo app_format_money($leftToPay, $currencyName); ?></td>
												<?php } ?>
											</tr>
										</tbody>
									</table>
								</div>
							</div>

							<?php if (!empty($payment->note)): ?>
							<div class="kv-kwt-note">
								<div class="kv-kwt-box-label">CATATAN PEMBAYARAN</div>
								<p class="no-margin"><?php echo nl2br(html_escape(strip_tags((string) $payment->note))); ?></p>
							</div>
							<?php endif; ?>

							<div class="kv-kwt-footer">
								<div class="kv-kwt-verify">
									<strong>Verifikasi Dokumen</strong><br />
									Kwitansi ini diterbitkan secara resmi oleh sistem <?php echo html_escape($companyName); ?> dan berlaku sebagai bukti transaksi pembayaran yang sah.
								</div>
								<div class="kv-kwt-sign">
									<div class="kv-kwt-sign-lbl">Diterima Oleh,</div>
									<div class="kv-kwt-sign-space"></div>
									<div class="kv-kwt-sign-name"><?php echo html_escape($companyName); ?></div>
									<div class="kv-kwt-sign-role">Bagian Keuangan / Finance</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<div class="col-md-12">
			<div class="btn-bottom-pusher"></div>
		</div>
	</div>
</div>
<?php $this->load->view('admin/payments/send_to_client'); ?>
<?php init_tail(); ?>
<script>
	$(function(){
		appValidateForm($('form'),{ amount:'required', date:'required' });
	});
</script>
</body>
</html>
