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
?>
<?php $this->load->view('authentication/includes/head.php'); ?>
<body class="login_admin"<?php if (is_rtl()) { echo ' dir="rtl"'; } ?>>
  <div class="kv-auth-shell">
    <div class="kv-auth-card">
      <!-- LEFT: Navy Executive Brand Panel -->
      <aside class="kv-auth-aside">
        <div class="kv-auth-brand">
          <div class="kv-auth-logo-box">
            <img src="<?php echo html_escape($logoUrl); ?>" alt="<?php echo html_escape($companyName); ?>" />
          </div>
          <div class="kv-auth-brand-text">
            <strong><?php echo html_escape($companyName); ?></strong>
            <span>CRM &amp; Manajemen Operasional</span>
          </div>
        </div>

        <div class="kv-auth-hero">
          <span class="kv-auth-pill"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Portal Staf &amp; Admin</span>
          <h2>Kendali Penuh Produksi, Faktur &amp; Keuangan</h2>
          <p>Kelola pesanan klien, tracking SPK workshop, pengiriman resi, hingga laporan keuangan harian dalam satu sistem terpadu.</p>
        </div>

        <div class="kv-auth-highlights">
          <div class="kv-auth-hl-item">
            <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>
            <span>Faktur &amp; Kwitansi Otomatis</span>
          </div>
          <div class="kv-auth-hl-item">
            <i class="fa-solid fa-gears" aria-hidden="true"></i>
            <span>Kanban Produksi &amp; SPK</span>
          </div>
          <div class="kv-auth-hl-item">
            <i class="fa-solid fa-truck-fast" aria-hidden="true"></i>
            <span>Label A6 &amp; Notifikasi WA</span>
          </div>
        </div>
      </aside>

      <!-- RIGHT: Admin Login Form -->
      <main class="kv-auth-main authentication-form-wrapper">
        <div class="kv-auth-topbar">
          <span class="kv-auth-eyebrow">AKSES ADMINISTRATOR</span>
          <button type="button" id="kvAuthThemeBtn" class="kv-auth-theme-btn" aria-label="Ganti tema Light atau Dark">
            <i class="fa-solid fa-moon" aria-hidden="true"></i>
            <span>Mode Gelap</span>
          </button>
        </div>

        <div class="authentication-form">
          <h1><?php echo _l('admin_auth_login_heading'); ?></h1>
          <p class="kv-auth-sub">Masukkan email dan kata sandi akun staf Anda untuk melanjutkan.</p>

          <?php $this->load->view('authentication/includes/alerts'); ?>
          <?php echo form_open($this->uri->uri_string()); ?>
          <?php echo validation_errors('<div class="alert alert-danger text-center">', '</div>'); ?>
          <?php hooks()->do_action('after_admin_login_form_start'); ?>

          <div class="form-group">
            <label for="email" class="control-label"><?php echo _l('admin_auth_login_email'); ?></label>
            <div class="kv-auth-input-wrap">
              <i class="fa-solid fa-envelope kv-auth-input-ic" aria-hidden="true"></i>
              <input type="email" id="email" name="email" class="form-control" placeholder="admin@karyaveteran.com" autocomplete="username" autofocus="1" required>
            </div>
          </div>

          <div class="form-group">
            <label for="password" class="control-label"><?php echo _l('admin_auth_login_password'); ?></label>
            <div class="kv-auth-input-wrap is-pw">
              <i class="fa-solid fa-lock kv-auth-input-ic" aria-hidden="true"></i>
              <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
              <button type="button" class="kv-auth-pw-toggle" id="kvAdminPwToggle" aria-label="Tampilkan atau sembunyikan kata sandi">
                <i class="fa-regular fa-eye" aria-hidden="true"></i>
              </button>
            </div>
          </div>

          <?php if (show_recaptcha()) { ?>
            <div class="g-recaptcha mbot15" data-sitekey="<?php echo get_option('recaptcha_site_key'); ?>"></div>
          <?php } ?>

          <div class="kv-auth-row">
            <div class="checkbox">
              <label for="remember">
                <input type="checkbox" id="remember" name="remember"> <?php echo _l('admin_auth_login_remember_me'); ?>
              </label>
            </div>
            <a href="<?php echo admin_url('authentication/forgot_password'); ?>" class="kv-auth-forgot">
              <?php echo _l('admin_auth_login_fp'); ?>
            </a>
          </div>

          <div class="form-group mtop15">
            <button type="submit" class="btn btn-info btn-block kv-auth-submit">
              <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> <?php echo _l('admin_auth_login_button'); ?>
            </button>
          </div>

          <?php hooks()->do_action('before_admin_login_form_close'); ?>
          <?php echo form_close(); ?>

          <div class="kv-auth-footer">
            <a href="<?php echo site_url('authentication/login'); ?>"><i class="fa-solid fa-user-group" aria-hidden="true"></i> Portal Klien &amp; Lacak Pesanan</a>
            <a href="<?php echo site_url('work'); ?>"><i class="fa-solid fa-display" aria-hidden="true"></i> Live Produksi</a>
          </div>
        </div>
      </main>
    </div>
  </div>

  <script>
  (function() {
    var pwBtn = document.getElementById('kvAdminPwToggle');
    var pwInput = document.getElementById('password');
    if (pwBtn && pwInput) {
      pwBtn.addEventListener('click', function() {
        var isPw = pwInput.type === 'password';
        pwInput.type = isPw ? 'text' : 'password';
        var ic = pwBtn.querySelector('i');
        if (ic) ic.className = isPw ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
      });
    }

    var themeBtn = document.getElementById('kvAuthThemeBtn');
    function syncThemeBtn() {
      if (!themeBtn) return;
      var isDark = document.documentElement.classList.contains('kv-dark') || document.documentElement.getAttribute('data-kv-theme') === 'dark';
      themeBtn.innerHTML = isDark
        ? '<i class="fa-solid fa-sun" aria-hidden="true"></i><span>Mode Terang</span>'
        : '<i class="fa-solid fa-moon" aria-hidden="true"></i><span>Mode Gelap</span>';
    }
    syncThemeBtn();
    if (themeBtn) {
      themeBtn.addEventListener('click', function() {
        var isDark = document.documentElement.classList.contains('kv-dark');
        var next = isDark ? 'light' : 'dark';
        document.documentElement.classList.toggle('kv-dark', next === 'dark');
        document.documentElement.setAttribute('data-kv-theme', next);
        try { localStorage.setItem('kv_theme', next); } catch (e) {}
        syncThemeBtn();
      });
    }
  })();
  </script>
</body>
</html>
