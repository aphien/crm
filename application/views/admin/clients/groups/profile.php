<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<h4 class="customer-profile-group-heading"><?php echo _l('client_add_edit_profile'); ?></h4>
<?php if (isset($client) && (int) $client->registration_confirmed === 0 && (is_admin() || has_permission('customers', '', 'edit'))) { ?>
<div class="kv-act-panel mbot15">
   <div class="kv-act-head">
      <div class="kv-act-head-left">
         <span class="kv-act-badge-ic" aria-hidden="true"><i class="fa-solid fa-user-clock"></i></span>
         <div>
            <h4 class="kv-act-title">Akun Menunggu Aktivasi Admin</h4>
            <p class="kv-act-sub">Aktifkan akun ini agar klien / reseller dapat langsung login ke portal tanpa verifikasi email.</p>
         </div>
      </div>
      <a href="<?php echo admin_url('clients/activate_client/' . (int) $client->userid); ?>" class="btn btn-success btn-sm">
         <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Aktivasi Akun Sekarang
      </a>
   </div>
</div>
<?php } ?>
<div class="row">
   <?php echo form_open($this->uri->uri_string(), array('class' => 'client-form', 'autocomplete' => 'off')); ?>
   <div class="additional"></div>
   <div class="col-md-12">
      <?php
         // Keep Perfex required hidden defaults cleanly without cluttering the profile UI
         $defaultCurrencyVal = (isset($client) && is_numeric($client->default_currency)) ? (string) (int) $client->default_currency : '0';
         $defaultCountryVal  = (isset($client) && is_numeric($client->country)) ? (string) (int) $client->country : (string) ((int) get_option('customer_default_country'));
      ?>
      <input type="hidden" name="default_currency" value="<?php echo html_escape($defaultCurrencyVal); ?>" />
      <input type="hidden" name="country" value="<?php echo html_escape($defaultCountryVal); ?>" />

      <div class="row mtop10">
         <div class="col-md-6">
            <?php $value = (isset($client) ? $client->company : ''); ?>
            <?php $attrs = (isset($client) ? array() : array('autofocus' => true)); ?>
            <?php echo render_input('company', 'Nama Klien / Usaha', $value, 'text', $attrs); ?>
            <div id="company_exists_info" class="hide"></div>

            <?php $value = (isset($client) ? $client->phonenumber : ''); ?>
            <?php echo render_input('phonenumber', 'No. HP / WhatsApp', $value); ?>

            <?php
               $selected = array();
               if (isset($customer_groups)) {
                  foreach ($customer_groups as $group) {
                     array_push($selected, $group['groupid']);
                  }
               }
               if (is_admin() || get_option('staff_members_create_inline_customer_groups') == '1') {
                  echo render_select_with_input_group(
                     'groups_in[]',
                     $groups,
                     array('id', 'name'),
                     'Grup Pelanggan / Reseller',
                     $selected,
                     '<a href="#" data-toggle="modal" data-target="#customer_group_modal"><i class="fa fa-plus"></i></a>',
                     array('multiple' => true, 'data-actions-box' => true),
                     array(),
                     '',
                     '',
                     false
                  );
               } else {
                  echo render_select('groups_in[]', $groups, array('id', 'name'), 'Grup Pelanggan / Reseller', $selected, array('multiple' => true, 'data-actions-box' => true), array(), '', '', false);
               }
            ?>
         </div>

         <div class="col-md-6">
            <?php $value = (isset($client) ? $client->address : ''); ?>
            <?php echo render_textarea('address', 'Alamat Lengkap', $value, array('rows' => 4)); ?>

            <?php $value = (isset($client) ? $client->city : ''); ?>
            <?php echo render_input('city', 'Kota / Kabupaten', $value); ?>
         </div>
      </div>

      <?php if (total_rows(db_prefix() . 'customfields', array('fieldto' => 'customers', 'active' => 1)) > 0) { ?>
      <div class="row mtop10">
         <div class="col-md-12">
            <?php $rel_id = (isset($client) ? $client->userid : false); ?>
            <?php echo render_custom_fields('customers', $rel_id); ?>
         </div>
      </div>
      <?php } ?>
   </div>
   <?php echo form_close(); ?>
</div>
<?php $this->load->view('admin/clients/client_group'); ?>
