<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$companyName = get_option('invoice_company_name') ?: get_option('companyname') ?: 'Karya Veteran';
$darkLogo    = trim((string) get_option('company_logo_dark'));
$mainLogo    = trim((string) get_option('company_logo'));
$logoUrl     = '';
if ($darkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $darkLogo)) {
    $logoUrl = base_url('uploads/company/' . $darkLogo);
} elseif ($mainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $mainLogo)) {
    $logoUrl = base_url('uploads/company/' . $mainLogo);
} else {
    $logoUrl = base_url('modules/kv_suite/assets/icons/icon-192.png');
}

$csPhone = '';
if ($this->db->table_exists(db_prefix() . 'kv_settings')) {
    $csRow = $this->db->get_where(db_prefix() . 'kv_settings', ['name' => 'company_sender_phone'])->row();
    if ($csRow && !empty($csRow->value)) {
        $csPhone = trim((string) $csRow->value);
    }
}
$csWaDigits = function_exists('kv_format_wa_phone') ? kv_format_wa_phone($csPhone) : preg_replace('/[^0-9]/', '', $csPhone);
$initialTrack = trim((string) ($this->input->get('track') ?? ''));
?>
<div class="kv-portal-wrap">
   <div class="kv-portal-grid">
      <!-- LEFT: Public Client Order Progress Tracker -->
      <section class="kv-track-card" aria-labelledby="kvTrackHeading">
         <div class="kv-track-hero">
            <div class="kv-track-brand-row">
               <img src="<?php echo html_escape($logoUrl); ?>" alt="<?php echo html_escape($companyName); ?>" class="kv-track-logo" />
               <span class="kv-track-brand-name"><?php echo html_escape($companyName); ?></span>
            </div>
            <h1 id="kvTrackHeading">Lacak Progress Pesanan Anda</h1>
            <p>Masukkan No. HP / WhatsApp, No. Invoice, atau No. SPK untuk memantau status pembayaran, proses produksi workshop, hingga nomor resi pengiriman secara langsung.</p>
         </div>

         <div class="kv-track-body">
            <form id="kvTrackOrderForm" class="kv-track-form" autocomplete="off">
               <div class="kv-track-input-wrap">
                  <i class="fa-solid fa-magnifying-glass kv-track-input-ic" aria-hidden="true"></i>
                  <label for="kvTrackOrderInput" class="sr-only">No. HP, No. Invoice, atau No. SPK</label>
                  <input
                     type="search"
                     id="kvTrackOrderInput"
                     name="q"
                     class="form-control kv-track-input"
                     placeholder="Ketik No. HP (08xx), Invoice (INV-xxxxx), atau No. SPK..."
                     value="<?php echo html_escape($initialTrack); ?>"
                     required
                  />
                  <button type="button" id="kvTrackClearBtn" class="kv-track-clear" aria-label="Bersihkan pencarian">
                     <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                  </button>
               </div>
               <button type="submit" id="kvTrackSubmitBtn" class="kv-track-submit">
                  <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                  <span>Cek Progress</span>
               </button>
            </form>

            <div class="kv-track-hints">
               <span>Format pencarian:</span>
               <span class="kv-track-hint-tag"><i class="fa-brands fa-whatsapp"></i> No. HP / WA</span>
               <span class="kv-track-hint-tag"><i class="fa-solid fa-file-invoice"></i> No. Invoice</span>
               <span class="kv-track-hint-tag"><i class="fa-solid fa-clipboard-list"></i> No. SPK</span>
               <a href="<?php echo site_url('work'); ?>" class="kv-track-hint-tag" style="margin-left:auto;background:#EFF6FF;color:#1D4ED8;text-decoration:none;"><i class="fa-solid fa-display"></i> Live Produksi (/work)</a>
            </div>

            <div id="kvTrackResults" class="kv-track-results" aria-live="polite">
               <div class="kv-track-guide">
                  <div class="kv-track-guide-title">Tahapan yang dapat Anda pantau langsung:</div>
                  <div class="kv-track-guide-steps">
                     <div class="kv-guide-item">
                        <i class="fa-solid fa-file-invoice" aria-hidden="true"></i>
                        <strong>1. Pesanan</strong>
                        <span>Konfirmasi faktur &amp; rincian item</span>
                     </div>
                     <div class="kv-guide-item">
                        <i class="fa-solid fa-credit-card" aria-hidden="true"></i>
                        <strong>2. Pembayaran</strong>
                        <span>Status DP maupun pelunasan</span>
                     </div>
                     <div class="kv-guide-item">
                        <i class="fa-solid fa-gears" aria-hidden="true"></i>
                        <strong>3. Produksi</strong>
                        <span>Desain, ACC, cetak &amp; finishing</span>
                     </div>
                     <div class="kv-guide-item">
                        <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
                        <strong>4. Pengiriman</strong>
                        <span>Kurir &amp; nomor resi terlacak</span>
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </section>

      <!-- RIGHT: Client Account Login -->
      <section class="kv-login-card" aria-labelledby="kvClientLoginHeading">
         <div class="kv-login-head">
            <h2 id="kvClientLoginHeading">
               <?php echo _l(get_option('allow_registration') == 1 ? 'clients_login_heading_register' : 'clients_login_heading_no_register'); ?>
            </h2>
            <p>Masuk ke akun klien untuk mengunduh faktur, kwitansi, dan riwayat transaksi lengkap.</p>
         </div>
         <div class="kv-login-body">
            <?php echo form_open($this->uri->uri_string(), array('class' => 'login-form')); ?>
            <?php hooks()->do_action('clients_login_form_start'); ?>

            <?php if (!is_language_disabled()) { ?>
               <div class="form-group select-placeholder">
                  <label for="language" class="control-label"><?php echo _l('language'); ?></label>
                  <select name="language" id="language" class="form-control selectpicker" onchange="change_contact_language(this)" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>" data-live-search="true">
                     <?php $selected = (get_contact_language() != '' ) ? get_contact_language() : get_option('active_language'); ?>
                     <?php foreach ($this->app->get_available_languages() as $availableLanguage) { ?>
                        <option value="<?php echo $availableLanguage; ?>" <?php echo ($availableLanguage == $selected) ? 'selected' : '' ?>>
                           <?php echo ucfirst($availableLanguage); ?>
                        </option>
                     <?php } ?>
                  </select>
               </div>
            <?php } ?>

            <div class="form-group">
               <label for="email"><?php echo _l('clients_login_email'); ?></label>
               <input type="text" class="form-control" name="email" id="email" placeholder="nama@perusahaan.com" autocomplete="username">
               <?php echo form_error('email'); ?>
            </div>

            <div class="form-group">
               <label for="password"><?php echo _l('clients_login_password'); ?></label>
               <input type="password" class="form-control" name="password" id="password" placeholder="Masukkan kata sandi" autocomplete="current-password">
               <?php echo form_error('password'); ?>
            </div>

            <?php if (show_recaptcha_in_customers_area()) { ?>
               <div class="g-recaptcha mbot15" data-sitekey="<?php echo get_option('recaptcha_site_key'); ?>"></div>
               <?php echo form_error('g-recaptcha-response'); ?>
            <?php } ?>

            <div class="checkbox">
               <input type="checkbox" name="remember" id="remember">
               <label for="remember"><?php echo _l('clients_login_remember'); ?></label>
            </div>

            <div class="form-group mtop15">
               <button type="submit" class="btn btn-info btn-block kv-login-submit">
                  <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> <?php echo _l('clients_login_login_string'); ?>
               </button>
               <?php if (get_option('allow_registration') == 1) { ?>
                  <a href="<?php echo site_url('authentication/register'); ?>" class="btn btn-default btn-block mtop10">
                     <?php echo _l('clients_register_string'); ?>
                  </a>
               <?php } ?>
            </div>

            <div class="kv-login-footer-links">
               <a href="<?php echo site_url('authentication/forgot_password'); ?>">
                  <i class="fa-solid fa-key" aria-hidden="true"></i> <?php echo _l('customer_forgot_password'); ?>
               </a>
               <?php if ($csWaDigits !== ''): ?>
                  <a href="https://wa.me/<?php echo html_escape($csWaDigits); ?>" target="_blank" rel="noopener">
                     <i class="fa-brands fa-whatsapp text-success" aria-hidden="true"></i> Hubungi CS
                  </a>
               <?php endif; ?>
            </div>

            <?php hooks()->do_action('clients_login_form_end'); ?>
            <?php echo form_close(); ?>
         </div>
      </section>
   </div>
</div>

<script>
(function() {
   var form = document.getElementById('kvTrackOrderForm');
   var input = document.getElementById('kvTrackOrderInput');
   var clearBtn = document.getElementById('kvTrackClearBtn');
   var submitBtn = document.getElementById('kvTrackSubmitBtn');
   var resultsEl = document.getElementById('kvTrackResults');
   var endpoint = <?php echo json_encode(site_url('authentication/track_order')); ?>;
   var csWa = <?php echo json_encode($csWaDigits); ?>;

   if (!form || !input || !resultsEl) return;

   function esc(str) {
      return String(str == null ? '' : str)
         .replace(/&/g, '&amp;')
         .replace(/</g, '&lt;')
         .replace(/>/g, '&gt;')
         .replace(/"/g, '&quot;');
   }

   function syncClear() {
      clearBtn.style.display = input.value.trim().length > 0 ? 'inline-flex' : 'none';
   }

   function renderOrders(orders, query) {
      var html = '<div class="kv-order-meta-bar">' +
         '<span>Ditemukan <strong>' + orders.length + ' pesanan</strong> untuk <code>' + esc(query) + '</code></span>' +
         '<span>Update langsung dari sistem</span>' +
      '</div>';

      orders.forEach(function(o) {
         var badgeCls = 'is-' + (o.payment_key || 'neutral');
         var pct = Math.max(0, Math.min(100, parseInt(o.overall_percent || 0, 10)));
         var fillCls = pct >= 100 ? ' is-done' : '';

         html += '<article class="kv-order-card">';
         html += '<div class="kv-order-top">';
         html += '<div>';
         html += '<div class="kv-order-ids">';
         html += '<span class="kv-order-inv">' + esc(o.invoice_number !== '-' ? o.invoice_number : (o.spk_number || 'Pesanan')) + '</span>';
         if (o.spk_number) {
            html += '<span class="kv-order-spk"><i class="fa-solid fa-clipboard-check"></i> ' + esc(o.spk_number) + '</span>';
         }
         html += '</div>';
         html += '<div class="kv-order-client"><i class="fa-solid fa-user"></i> ' + esc(o.client_name) + ' &bull; Tgl ' + esc(o.order_date) + '</div>';
         html += '</div>';
         html += '<span class="kv-order-badge ' + badgeCls + '">' + esc(o.payment_label) + '</span>';
         html += '</div>';

         // Overall progress bar
         html += '<div class="kv-prog-head"><strong>' + esc(o.headline_status) + '</strong><span>' + pct + '%</span></div>';
         html += '<div class="kv-prog-track"><div class="kv-prog-fill' + fillCls + '" style="width:' + pct + '%"></div></div>';

         // 4-step progress tracker
         html += '<div class="kv-stepper">';
         (o.steps || []).forEach(function(st) {
            var stCls = st.state === 'done' ? 'is-done' : (st.state === 'active' ? 'is-active' : '');
            var ic = st.state === 'done' ? 'fa-check' : (st.icon || 'fa-circle');
            html += '<div class="kv-step ' + stCls + '">';
            html += '<div class="kv-step-ic"><i class="fa-solid ' + esc(ic) + '"></i></div>';
            html += '<div class="kv-step-title">' + esc(st.title) + '</div>';
            html += '<div class="kv-step-desc">' + esc(st.desc) + '</div>';
            html += '</div>';
         });
         html += '</div>';

         // Bottom details: Items + Shipment
         html += '<div class="kv-order-details">';
         html += '<div class="kv-detail-box">';
         html += '<div class="kv-detail-label"><i class="fa-solid fa-box-open"></i> Rincian Pesanan</div>';
         if (o.items && o.items.length > 0) {
            html += '<ul class="kv-item-list">';
            o.items.forEach(function(it) {
               html += '<li><span>' + esc(it.name) + '</span><strong>' + esc(it.qty) + '</strong></li>';
            });
            html += '</ul>';
         } else {
            html += '<div class="text-muted">Detail item pesanan terverifikasi di faktur.</div>';
         }
         if (o.total_formatted && o.total_formatted !== '-') {
            html += '<div style="margin-top:8px;padding-top:6px;border-top:1px solid #E2E8F0;display:flex;justify-content:space-between;"><span>Total Tagihan</span><strong>' + esc(o.total_formatted) + '</strong></div>';
         }
         html += '</div>';

         html += '<div class="kv-detail-box">';
         html += '<div class="kv-detail-label"><i class="fa-solid fa-truck"></i> Info Pengiriman</div>';
         if (o.shipment) {
            html += '<div class="kv-courier-chip">';
            if (o.shipment.courier_logo) {
               html += '<img src="' + esc(o.shipment.courier_logo) + '" alt="' + esc(o.shipment.courier) + '" />';
            }
            html += '<span>' + esc(o.shipment.courier) + '</span> &bull; <span style="font-weight:600;color:#2563EB;">' + esc(o.shipment.status_label) + '</span>';
            html += '</div>';
            if (o.shipment.tracking_number) {
               html += '<div class="kv-resi-row">' +
                  '<span class="kv-resi-code">' + esc(o.shipment.tracking_number) + '</span>' +
                  '<button type="button" class="kv-copy-resi" data-resi="' + esc(o.shipment.tracking_number) + '"><i class="fa-regular fa-copy"></i> Salin Resi</button>' +
               '</div>';
            } else {
               html += '<div class="text-muted" style="margin-top:6px;">Nomor resi akan tampil otomatis setelah paket dikirim.</div>';
            }
         } else {
            html += '<div class="text-muted">Pengiriman belum dijadwalkan. Status akan otomatis diperbarui setelah produksi selesai.</div>';
         }
         html += '</div>';
         html += '</div>';

         html += '</article>';
      });

      resultsEl.innerHTML = html;
   }

   function renderMessage(title, desc, isEmpty) {
      var waBtn = '';
      if (isEmpty && csWa) {
         waBtn = '<a class="kv-track-wa-help" href="https://wa.me/' + esc(csWa) + '" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Tanya Admin via WhatsApp</a>';
      }
      resultsEl.innerHTML = '<div class="kv-track-state' + (isEmpty ? ' is-empty' : '') + '">' +
         '<i class="fa-solid ' + (isEmpty ? 'fa-circle-exclamation' : 'fa-spinner fa-spin') + '" aria-hidden="true"></i>' +
         '<h4>' + esc(title) + '</h4>' +
         '<p>' + esc(desc) + '</p>' +
         waBtn +
      '</div>';
   }

   function runTrack(q) {
      var query = (q || '').trim();
      if (query.length < 4) {
         renderMessage('Kata kunci terlalu pendek', 'Masukkan minimal 4 karakter (contoh: 0812xxxxxxxx, INV-068174, atau SPK-202612-0001).', true);
         return;
      }
      submitBtn.disabled = true;
      renderMessage('Mencari data pesanan...', 'Memeriksa status pembayaran, produksi, dan pengiriman Anda.', false);

      fetch(endpoint + '?q=' + encodeURIComponent(query), {
         method: 'GET',
         credentials: 'same-origin',
         headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(function(r) { return r.json(); })
      .then(function(data) {
         submitBtn.disabled = false;
         if (!data || !data.success) {
            renderMessage('Pencarian belum dapat diproses', (data && data.message) || 'Silakan coba kembali.', true);
            return;
         }
         if (!data.orders || data.orders.length === 0) {
            renderMessage('Pesanan belum ditemukan', data.message || 'Pastikan nomor HP, Invoice, atau SPK sudah benar.', true);
            return;
         }
         renderOrders(data.orders, query);
      })
      .catch(function() {
         submitBtn.disabled = false;
         renderMessage('Gagal memuat status pesanan', 'Periksa koneksi internet Anda lalu coba kembali.', true);
      });
   }

   form.addEventListener('submit', function(e) {
      e.preventDefault();
      runTrack(input.value);
   });

   input.addEventListener('input', syncClear);
   clearBtn.addEventListener('click', function() {
      input.value = '';
      syncClear();
      input.focus();
   });

   resultsEl.addEventListener('click', function(e) {
      var btn = e.target.closest('.kv-copy-resi');
      if (!btn) return;
      var resi = btn.getAttribute('data-resi') || '';
      if (!resi) return;
      if (navigator.clipboard && navigator.clipboard.writeText) {
         navigator.clipboard.writeText(resi).then(function() {
            btn.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
            setTimeout(function() { btn.innerHTML = '<i class="fa-regular fa-copy"></i> Salin Resi'; }, 1800);
         });
      }
   });

   syncClear();
   if (input.value.trim().length >= 4) {
      runTrack(input.value);
   }
})();
</script>
