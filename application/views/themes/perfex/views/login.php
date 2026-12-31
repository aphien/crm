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
               <span class="kv-track-hint-tag"><i class="fa-solid fa-barcode"></i> No. Resi</span>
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
            <span class="kv-login-eyebrow"><i class="fa-solid fa-user-shield" aria-hidden="true"></i> PORTAL KLIEN &amp; RESELLER</span>
            <h2 id="kvClientLoginHeading">Masuk Akun Klien</h2>
            <p>Akses riwayat faktur, unduh kwitansi resmi, dan pantau pesanan Anda dengan mudah.</p>
         </div>
         <div class="kv-login-body">
            <?php echo form_open($this->uri->uri_string(), array('class' => 'login-form')); ?>
            <?php hooks()->do_action('clients_login_form_start'); ?>

            <div class="form-group">
               <label for="email"><?php echo _l('clients_login_email'); ?></label>
               <div class="kv-input-icon-wrap">
                  <i class="fa-solid fa-envelope kv-input-ic" aria-hidden="true"></i>
                  <input type="text" class="form-control" name="email" id="email" placeholder="nama@email.com" autocomplete="username" required>
               </div>
               <?php echo form_error('email', '<div class="kv-field-err">', '</div>'); ?>
            </div>

            <div class="form-group">
               <label for="password"><?php echo _l('clients_login_password'); ?></label>
               <div class="kv-input-icon-wrap is-password">
                  <i class="fa-solid fa-lock kv-input-ic" aria-hidden="true"></i>
                  <input type="password" class="form-control" name="password" id="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                  <button type="button" class="kv-pw-toggle" data-target="#password" aria-label="Tampilkan atau sembunyikan kata sandi">
                     <i class="fa-regular fa-eye" aria-hidden="true"></i>
                  </button>
               </div>
               <?php echo form_error('password', '<div class="kv-field-err">', '</div>'); ?>
            </div>

            <?php if (show_recaptcha_in_customers_area()) { ?>
               <div class="g-recaptcha mbot15" data-sitekey="<?php echo get_option('recaptcha_site_key'); ?>"></div>
               <?php echo form_error('g-recaptcha-response'); ?>
            <?php } ?>

            <div class="kv-login-inline-row">
               <div class="checkbox">
                  <input type="checkbox" name="remember" id="remember">
                  <label for="remember"><?php echo _l('clients_login_remember'); ?></label>
               </div>
               <a href="<?php echo site_url('authentication/forgot_password'); ?>" class="kv-login-fp-link">
                  <?php echo _l('customer_forgot_password'); ?>
               </a>
            </div>

            <div class="form-group mtop15">
               <button type="submit" class="btn btn-info btn-block kv-login-submit">
                  <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> <?php echo _l('clients_login_login_string'); ?>
               </button>
               <?php if (get_option('allow_registration') == 1) { ?>
                  <a href="<?php echo site_url('authentication/register'); ?>" class="btn btn-default btn-block kv-login-register-btn mtop10">
                     <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Daftar Akun Klien / Reseller
                  </a>
               <?php } ?>
            </div>

            <?php if ($csWaDigits !== ''): ?>
            <div class="kv-login-footer-links" style="justify-content:center;">
               <a href="https://wa.me/<?php echo html_escape($csWaDigits); ?>" target="_blank" rel="noopener">
                  <i class="fa-brands fa-whatsapp text-success" aria-hidden="true"></i> Butuh Bantuan? Hubungi CS via WhatsApp
               </a>
            </div>
            <?php endif; ?>

            <?php hooks()->do_action('clients_login_form_end'); ?>
            <?php echo form_close(); ?>
         </div>
      </section>
   </div>
</div>
<script>
(function() {
   document.querySelectorAll('.kv-pw-toggle').forEach(function(btn) {
      btn.addEventListener('click', function() {
         var input = document.querySelector(btn.getAttribute('data-target'));
         if (!input) return;
         var isPw = input.type === 'password';
         input.type = isPw ? 'text' : 'password';
         var ic = btn.querySelector('i');
         if (ic) ic.className = isPw ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
      });
   });
})();
</script>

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
         if (o.invoice_id && (o.payment_key === 'unpaid' || o.payment_key === 'partial')) {
            html += '<div style="margin-top:10px;"><button type="button" class="btn btn-success btn-xs kv-open-proof-btn" data-inv-id="' + parseInt(o.invoice_id, 10) + '" data-inv-no="' + esc(o.invoice_number) + '"><i class="fa-solid fa-upload"></i> Upload Bukti Transfer</button></div>';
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
      function markCopied() {
         btn.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
         setTimeout(function() { btn.innerHTML = '<i class="fa-regular fa-copy"></i> Salin Resi'; }, 1800);
      }
      function fallbackCopy() {
         var ta = document.createElement('textarea');
         ta.value = resi;
         ta.style.position = 'fixed';
         ta.style.opacity = '0';
         document.body.appendChild(ta);
         ta.select();
         try { document.execCommand('copy'); markCopied(); } catch (err) {}
         document.body.removeChild(ta);
      }
      if (navigator.clipboard && navigator.clipboard.writeText) {
         navigator.clipboard.writeText(resi).then(markCopied).catch(fallbackCopy);
      } else {
         fallbackCopy();
      }
   });

   syncClear();
   if (input.value.trim().length >= 4) {
      runTrack(input.value);
   }

   resultsEl.addEventListener('click', function(e) {
      var pbtn = e.target.closest('.kv-open-proof-btn');
      if (!pbtn) return;
      document.getElementById('kv_pf_inv_id').value = pbtn.getAttribute('data-inv-id') || '';
      document.getElementById('kv_pf_inv_no').value = pbtn.getAttribute('data-inv-no') || '';
      document.getElementById('kv_pf_inv_lbl').textContent = pbtn.getAttribute('data-inv-no') || '';
      document.getElementById('kv_pf_msg').innerHTML = '';
      if (window.jQuery && jQuery('#kvProofModal').modal) {
         jQuery('#kvProofModal').modal('show');
      }
   });

   var pfForm = document.getElementById('kvProofForm');
   if (pfForm) {
      pfForm.addEventListener('submit', function(e) {
         e.preventDefault();
         var msgEl = document.getElementById('kv_pf_msg');
         msgEl.innerHTML = '<div class="alert alert-info">Mengirim bukti transfer...</div>';
         var fd = new FormData(pfForm);
         fetch(<?php echo json_encode(site_url('authentication/upload_payment_proof')); ?>, {
            method: 'POST',
            body: fd,
            credentials: 'same-origin'
         }).then(function(r){ return r.json(); }).then(function(d){
            if (d && d.success) {
               msgEl.innerHTML = '<div class="alert alert-success">' + esc(d.message) + '</div>';
               pfForm.reset();
            } else {
               msgEl.innerHTML = '<div class="alert alert-danger">' + esc((d && d.message) || 'Gagal mengirim bukti.') + '</div>';
            }
         }).catch(function(){
            msgEl.innerHTML = '<div class="alert alert-danger">Koneksi gagal. Silakan coba lagi.</div>';
         });
      });
   }
})();
</script>

<!-- Modal Upload Bukti Transfer Klien -->
<div class="modal fade" id="kvProofModal" tabindex="-1" role="dialog">
   <div class="modal-dialog" role="document">
      <form id="kvProofForm" enctype="multipart/form-data">
         <?php if ($this->security->get_csrf_token_name()): ?>
            <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>" />
         <?php endif; ?>
         <input type="hidden" name="invoice_id" id="kv_pf_inv_id" value="" />
         <input type="hidden" name="invoice_number" id="kv_pf_inv_no" value="" />
         <div class="modal-content">
            <div class="modal-header">
               <button type="button" class="close" data-dismiss="modal">&times;</button>
               <h4 class="modal-title"><i class="fa-solid fa-money-bill-transfer"></i> Konfirmasi Transfer <span id="kv_pf_inv_lbl"></span></h4>
            </div>
            <div class="modal-body">
               <div id="kv_pf_msg"></div>
               <div class="form-group">
                  <label>Nama Pengirim / Pemilik Rekening *</label>
                  <input type="text" name="sender_name" class="form-control" required placeholder="Contoh: Budi Santoso" />
               </div>
               <div class="row">
                  <div class="col-md-6 form-group">
                     <label>Bank / Metode *</label>
                     <select name="bank_name" class="form-control">
                        <option value="Transfer BCA">Transfer BCA</option>
                        <option value="Transfer BRI">Transfer BRI</option>
                        <option value="Transfer Mandiri">Transfer Mandiri</option>
                        <option value="Transfer BNI">Transfer BNI</option>
                        <option value="QRIS / E-Wallet">QRIS / E-Wallet</option>
                     </select>
                  </div>
                  <div class="col-md-6 form-group">
                     <label>Nominal Transfer (Rp) *</label>
                     <input type="number" name="amount" min="1000" class="form-control" required placeholder="Contoh: 500000" />
                  </div>
               </div>
               <div class="form-group">
                  <label>Foto Bukti Transfer (JPG/PNG/PDF, maks 5MB)</label>
                  <input type="file" name="proof_file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf" />
               </div>
               <div class="form-group">
                  <label>Catatan (Opsional)</label>
                  <input type="text" name="notes" class="form-control" placeholder="Contoh: DP 50% atau Pelunasan" />
               </div>
            </div>
            <div class="modal-footer">
               <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
               <button type="submit" class="btn btn-success"><i class="fa-solid fa-paper-plane"></i> Kirim Bukti Transfer</button>
            </div>
         </div>
      </form>
   </div>
</div>
