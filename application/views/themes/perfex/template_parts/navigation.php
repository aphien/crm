<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<nav class="navbar navbar-default header">
   <div class="container">
      <!-- Brand and toggle get grouped for better mobile display -->
      <div class="navbar-header">
         <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#theme-navbar-collapse" aria-expanded="false">
            <span class="sr-only">Buka navigasi</span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
         </button>
         <?php get_company_logo('', 'navbar-brand logo'); ?>
      </div>
      <!-- Streamlined Client Portal Navigation (only active, KBBI Bahasa Indonesia items) -->
      <div class="collapse navbar-collapse" id="theme-navbar-collapse">
         <ul class="nav navbar-nav navbar-right">
            <li class="customers-nav-item-katalog">
               <a href="<?php echo site_url('katalog'); ?>">
                  <i class="fa-solid fa-boxes-stacked" aria-hidden="true"></i> Katalog Produk
               </a>
            </li>
            <?php if (is_client_logged_in()) { ?>
               <li class="customers-nav-item-invoices">
                  <a href="<?php echo site_url('clients/invoices'); ?>">
                     <i class="fa-solid fa-file-invoice" aria-hidden="true"></i> Faktur
                  </a>
               </li>
               <li class="customers-nav-item-estimates">
                  <a href="<?php echo site_url('clients/estimates'); ?>">
                     <i class="fa-solid fa-file-lines" aria-hidden="true"></i> Penawaran
                  </a>
               </li>
               <li class="customers-nav-item-reseller-portal">
                  <a href="<?php echo site_url('reseller_portal'); ?>">
                     <i class="fa-solid fa-store" aria-hidden="true"></i> Portal Reseller &amp; ACC Desain
                  </a>
               </li>
               <li class="customers-nav-item-theme">
                  <button type="button" id="kvClientThemeBtn" class="kv-cli-theme-btn" aria-label="Ganti tema Terang atau Gelap">
                     <i class="fa-solid fa-moon" aria-hidden="true"></i>
                     <span>Mode Gelap</span>
                  </button>
               </li>
               <li class="dropdown customers-nav-item-profile">
                  <a href="#" class="dropdown-toggle" data-toggle="dropdown" role="button" aria-haspopup="true" aria-expanded="false">
                     <img src="<?php echo contact_profile_image_url($contact->id, 'thumb'); ?>" data-toggle="tooltip" data-title="<?php echo html_escape($contact->firstname . ' ' . $contact->lastname); ?>" data-placement="bottom" class="client-profile-image-small mright5">
                     <span class="caret"></span>
                  </a>
                  <ul class="dropdown-menu animated fadeIn">
                     <li class="customers-nav-item-edit-profile">
                        <a href="<?php echo site_url('clients/profile'); ?>">
                           <i class="fa-solid fa-user" aria-hidden="true"></i> Profil Saya
                        </a>
                     </li>
                     <li class="customers-nav-item-logout">
                        <a href="<?php echo site_url('authentication/logout'); ?>">
                           <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Keluar
                        </a>
                     </li>
                  </ul>
               </li>
            <?php } else { ?>
               <li class="customers-nav-item-theme">
                  <button type="button" id="kvClientThemeBtn" class="kv-cli-theme-btn" aria-label="Ganti tema Terang atau Gelap">
                     <i class="fa-solid fa-moon" aria-hidden="true"></i>
                     <span>Mode Gelap</span>
                  </button>
               </li>
               <li class="customers-nav-item-login">
                  <a href="<?php echo site_url('authentication/login'); ?>">
                     <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> Masuk
                  </a>
               </li>
            <?php } ?>
         </ul>
      </div>
   </div>
</nav>
<script>
(function() {
   var btn = document.getElementById('kvClientThemeBtn');
   if (!btn) return;
   function syncBtn() {
      var isDark = document.documentElement.classList.contains('kv-dark') || document.documentElement.getAttribute('data-kv-theme') === 'dark';
      btn.innerHTML = isDark
         ? '<i class="fa-solid fa-sun" aria-hidden="true"></i><span>Mode Terang</span>'
         : '<i class="fa-solid fa-moon" aria-hidden="true"></i><span>Mode Gelap</span>';
   }
   syncBtn();
   btn.addEventListener('click', function() {
      var isDark = document.documentElement.classList.contains('kv-dark');
      var next = isDark ? 'light' : 'dark';
      document.documentElement.classList.toggle('kv-dark', next === 'dark');
      document.documentElement.setAttribute('data-kv-theme', next);
      try { localStorage.setItem('kv_theme', next); } catch (e) {}
      syncBtn();
   });
})();
</script>
