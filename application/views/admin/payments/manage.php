<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
	<div class="content">
		<div class="panel_s">
			<div class="panel-body kv-has-live-search">
				<div class="kv-page-head mbot15">
					<div class="kv-page-head-info">
						<h4 class="no-margin bold"><i class="fa-solid fa-credit-card text-primary" aria-hidden="true"></i> Daftar Pembayaran Masuk</h4>
						<p class="text-muted mtop5 no-margin">Cari pembayaran berdasarkan nomor faktur, nama pelanggan, metode transfer, atau nomor transaksi secara langsung.</p>
					</div>
				</div>
				<div class="kv-filter-toolbar mbot15">
					<div class="kv-live-search-bar">
						<i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
						<input type="search" id="kvPaymentLiveSearch" class="form-control" placeholder="Cari no. faktur (INV-...), pelanggan, rekening, atau nominal..." autocomplete="off" />
						<button type="button" id="kvPaymentSearchClear" class="kv-ls-btn" aria-label="Bersihkan pencarian pembayaran" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
					</div>
					<span id="kvPaymentSearchMeta" class="kv-search-meta">Live AJAX aktif</span>
				</div>
				<?php echo form_hidden('kv_payment_q'); ?>
				<?php $this->load->view('admin/payments/table_html'); ?>
			</div>
		</div>
	</div>
</div>
<?php init_tail(); ?>
<script>
	$(function(){
		var PayServerParams = {
			kv_payment_q: '[name="kv_payment_q"]'
		};
		var pAPI = initDataTable('.table-payments', admin_url+'payments/table', undefined, undefined, PayServerParams, <?php echo hooks()->apply_filters('payments_table_default_order', json_encode(array(0,'desc'))); ?>);
		var payTimer = null;
		$('#kvPaymentLiveSearch').on('input search', function() {
			var v = ($(this).val() || '').trim();
			$('#kvPaymentSearchClear').toggle(v.length > 0);
			clearTimeout(payTimer);
			payTimer = setTimeout(function() {
				$('input[name="kv_payment_q"]').val(v);
				$('#kvPaymentSearchMeta').html('<i class="fa-solid fa-spinner fa-spin"></i> Mencari...');
				pAPI.ajax.reload(null, true);
			}, 180);
		});
		$('#kvPaymentSearchClear').on('click', function() {
			$('#kvPaymentLiveSearch').val('').focus();
			$(this).hide();
			$('input[name="kv_payment_q"]').val('');
			pAPI.ajax.reload(null, true);
		});
		$('.table-payments').on('xhr.dt', function(e, settings, json) {
			if (!json) return;
			var cnt = typeof json.iTotalDisplayRecords !== 'undefined' ? json.iTotalDisplayRecords : (json.aaData ? json.aaData.length : 0);
			$('#kvPaymentSearchMeta').text(cnt + ' pembayaran ditemukan');
		});
	});
</script>
</body>
</html>
