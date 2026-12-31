<?php defined('BASEPATH') or exit('No direct script access allowed');
ob_start();
?>
<li id="top_search" class="dropdown kv-search-wrap" data-toggle="tooltip" data-placement="bottom" data-title="<?php echo _l('search_by_tags'); ?>">
   <div class="kv-search-box">
      <i class="fa fa-search kv-search-ic" aria-hidden="true"></i>
      <input type="search" id="search_input" class="form-control search_input" placeholder="Cari invoice, pelanggan, produk..." autocomplete="off" aria-label="Pencarian cepat CRM">
      <button type="button" id="top_search_button" class="kv-search-clear-btn" aria-label="Cari"><i class="fa fa-arrow-right" aria-hidden="true"></i></button>
   </div>
   <div id="search_results"></div>
   <ul class="dropdown-menu search-results animated fadeIn no-mtop search-history" id="search-history"></ul>
</li>
<?php
$top_search_area = ob_get_contents();
ob_end_clean();
?>
<div id="header" class="kv-admin-header">
   <div class="kv-header-left">
      <button type="button" class="hide-menu" aria-label="Tampilkan atau sembunyikan menu samping" title="Toggle Menu"><i class="fa fa-bars" aria-hidden="true"></i></button>
      <div id="logo">
         <?php get_company_logo(get_admin_uri().'/') ?>
      </div>
      <a href="<?php echo admin_url('kv_suite'); ?>" class="kv-mob-brand" aria-label="Karya Veteran Beranda">
         <img src="<?php echo site_url('modules/kv_suite/assets/icons/icon-192.png'); ?>" alt="Karya Veteran" width="28" height="28" />
         <span>Karya Veteran</span>
      </a>
      <ul class="kv-desktop-search-list" id="kvDesktopSearchSlot">
         <?php echo $top_search_area; ?>
      </ul>
   </div>

   <nav class="kv-header-right-nav" aria-label="Navigasi Atas Admin">
      <div class="mobile-menu">
         <ul class="mobile-icon-menu">
            <li>
               <button type="button" id="kvMobSearchToggleBtn" class="kv-hdr-icon-btn" aria-label="Buka pencarian" aria-expanded="false"><i class="fa fa-search" aria-hidden="true"></i></button>
            </li>
            <li>
               <button type="button" id="kvMobThemeToggleBtn" class="kv-theme-toggle-btn kv-hdr-icon-btn" aria-label="Ubah mode gelap atau terang" aria-pressed="false"></button>
            </li>
            <li class="dropdown notifications-wrapper header-notifications">
               <?php $this->load->view('admin/includes/notifications'); ?>
            </li>
            <li class="dropdown header-user-profile kv-mob-profile">
               <a href="#" class="dropdown-toggle profile" data-toggle="dropdown" aria-expanded="false" aria-label="Menu akun">
                  <?php echo staff_profile_image($current_user->staffid, array('img', 'img-responsive', 'staff-profile-image-small')); ?>
               </a>
               <ul class="dropdown-menu dropdown-menu-right animated fadeIn">
                  <li class="header-my-profile"><a href="<?php echo admin_url('profile'); ?>"><i class="fa fa-user mright5"></i> <?php echo _l('nav_my_profile'); ?></a></li>
                  <li class="header-edit-profile"><a href="<?php echo admin_url('staff/edit_profile'); ?>"><i class="fa fa-pencil mright5"></i> <?php echo _l('nav_edit_profile'); ?></a></li>
                  <li class="divider"></li>
                  <li class="header-logout"><a href="#" onclick="logout(); return false;" class="text-danger"><i class="fa fa-sign-out mright5"></i> <?php echo _l('nav_logout'); ?></a></li>
               </ul>
            </li>
         </ul>
      </div>

      <ul class="nav navbar-nav navbar-right kv-desktop-actions">
         <?php hooks()->do_action('after_render_top_search'); ?>
         <li class="dropdown kv-desktop-ui-wrap" id="kvDesktopUiWrap">
            <a href="#" class="dropdown-toggle kv-hdr-icon-btn kv-desktop-ui-btn" data-toggle="dropdown" aria-expanded="false" aria-label="Pengaturan Tampilan Desktop" title="Pengaturan Tampilan Desktop (Golden Ratio)">
               <i class="fa-solid fa-table-columns" aria-hidden="true"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-right kv-desktop-ui-menu animated fadeIn">
               <li class="kv-dui-hdr">
                  <strong>Tampilan Desktop</strong>
                  <span class="kv-dui-phi-badge">UI 2026</span>
               </li>
               <li>
                  <button type="button" class="kv-dui-opt" data-desktop-layout="wide">
                     <i class="fa-solid fa-arrows-left-right" aria-hidden="true"></i>
                     <span><strong>Lebar Penuh (Default)</strong><small>Memanfaatkan 100% lebar layar monitor</small></span>
                  </button>
               </li>
               <li>
                  <button type="button" class="kv-dui-opt" data-desktop-layout="golden">
                     <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                     <span><strong>Golden Ratio (&phi;)</strong><small>Skala ruang &amp; tipografi proporsional</small></span>
                  </button>
               </li>
               <li>
                  <button type="button" class="kv-dui-opt" data-desktop-layout="compact">
                     <i class="fa-solid fa-compress" aria-hidden="true"></i>
                     <span><strong>Ringkas (Compact)</strong><small>Baris tabel padat untuk data banyak</small></span>
                  </button>
               </li>
            </ul>
         </li>
         <li>
            <button type="button" id="kvThemeToggleBtn" class="kv-theme-toggle-btn kv-hdr-icon-btn" aria-label="Ubah mode gelap atau terang" aria-pressed="false"></button>
         </li>
         <li class="dropdown notifications-wrapper header-notifications" data-toggle="tooltip" title="<?php echo _l('nav_notifications'); ?>" data-placement="bottom">
            <?php $this->load->view('admin/includes/notifications'); ?>
         </li>
         <li class="icon header-user-profile" data-toggle="tooltip" title="<?php echo get_staff_full_name(); ?>" data-placement="bottom">
            <a href="#" class="dropdown-toggle profile kv-profile-pill" data-toggle="dropdown" aria-expanded="false">
               <?php echo staff_profile_image($current_user->staffid, array('img', 'img-responsive', 'staff-profile-image-small')); ?>
               <span class="kv-profile-name"><?php echo html_escape(get_staff_full_name()); ?></span>
               <i class="fa fa-angle-down" aria-hidden="true"></i>
            </a>
            <ul class="dropdown-menu dropdown-menu-right animated fadeIn">
               <li class="header-my-profile"><a href="<?php echo admin_url('profile'); ?>"><i class="fa fa-user mright5"></i> <?php echo _l('nav_my_profile'); ?></a></li>
               <li class="header-edit-profile"><a href="<?php echo admin_url('staff/edit_profile'); ?>"><i class="fa fa-pencil mright5"></i> <?php echo _l('nav_edit_profile'); ?></a></li>
               <?php if(!is_language_disabled()){ ?>
               <li class="dropdown-submenu pull-left header-languages">
                  <a href="#" tabindex="-1"><?php echo _l('language'); ?></a>
                  <ul class="dropdown-menu">
                     <li class="<?php if($current_user->default_language == ""){echo 'active';} ?>"><a href="<?php echo admin_url('staff/change_language'); ?>"><?php echo _l('system_default_string'); ?></a></li>
                     <?php foreach($this->app->get_available_languages() as $user_lang) { ?>
                     <li<?php if($current_user->default_language == $user_lang){echo ' class="active"';} ?>>
                        <a href="<?php echo admin_url('staff/change_language/'.$user_lang); ?>"><?php echo ucfirst($user_lang); ?></a>
                     </li>
                     <?php } ?>
                  </ul>
               </li>
               <?php } ?>
               <li class="divider"></li>
               <li class="header-logout">
                  <a href="#" onclick="logout(); return false;" class="text-danger"><i class="fa fa-sign-out mright5"></i> <?php echo _l('nav_logout'); ?></a>
               </li>
            </ul>
         </li>
      </ul>
   </nav>
</div>
<div id="mobile-search" class="kv-mobile-search-bar" hidden>
   <ul id="kvMobileSearchSlot"></ul>
</div>
