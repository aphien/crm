<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
   <div class="content">
      <div class="row">
         <div class="col-md-12">
            <div class="_filters _hidden_inputs hidden">
               <?php
                  echo form_hidden('my_customers');
                  echo form_hidden('kv_client_q');
                  echo form_hidden('kv_client_status');
                  foreach($groups as $group){
                     echo form_hidden('customer_group_'.$group['id']);
                  }
                  foreach($invoice_statuses as $status){
                     echo form_hidden('invoices_'.$status);
                  }
                  foreach($estimate_statuses as $status){
                     echo form_hidden('estimates_'.$status);
                  }
                  foreach($customer_admins as $cadmin){
                     echo form_hidden('responsible_admin_'.$cadmin['staff_id']);
                  }
                  ?>
            </div>
            <div class="panel_s">
               <div class="panel-body">
                  <div class="_buttons">
                     <?php if (has_permission('customers','','create')) { ?>
                     <a href="<?php echo admin_url('clients/client'); ?>" class="btn btn-info mright5 test pull-left display-block">
                     <i class="fa-solid fa-user-plus" aria-hidden="true"></i> <?php echo _l('new_client'); ?></a>
                     <a href="<?php echo admin_url('clients/import'); ?>" class="btn btn-default pull-left display-block mright5 kv-hide-mobile">
                     <i class="fa-solid fa-file-import" aria-hidden="true"></i> <?php echo _l('import_customers'); ?></a>
                     <?php } ?>
                     <a href="<?php echo admin_url('clients/all_contacts'); ?>" class="btn btn-default pull-left display-block mright5 kv-hide-mobile">
                     <i class="fa-solid fa-address-book" aria-hidden="true"></i> <?php echo _l('customer_contacts'); ?></a>
                     <div class="btn-group pull-right btn-with-tooltip-group _filter_data" data-toggle="tooltip" data-title="<?php echo _l('filter_by'); ?>">
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fa-solid fa-filter" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-left" style="width:280px;">
                           <li class="active"><a href="#" data-cview="all" onclick="dt_custom_view('','.table-clients',''); return false;"><?php echo _l('customers_sort_all'); ?></a></li>
                           <li class="divider"></li>
                           <?php if(count($groups) > 0){ ?>
                           <li class="dropdown-submenu pull-left groups">
                              <a href="#" tabindex="-1"><?php echo _l('customer_groups'); ?></a>
                              <ul class="dropdown-menu dropdown-menu-left">
                                 <?php foreach($groups as $group){ ?>
                                 <li><a href="#" data-cview="customer_group_<?php echo $group['id']; ?>" onclick="dt_custom_view('customer_group_<?php echo $group['id']; ?>','.table-clients','customer_group_<?php echo $group['id']; ?>'); return false;"><?php echo $group['name']; ?></a></li>
                                 <?php } ?>
                              </ul>
                           </li>
                           <div class="clearfix"></div>
                           <li class="divider"></li>
                           <?php } ?>
                           <li class="dropdown-submenu pull-left invoice">
                              <a href="#" tabindex="-1"><?php echo _l('invoices'); ?></a>
                              <ul class="dropdown-menu dropdown-menu-left">
                                 <?php foreach($invoice_statuses as $status){ ?>
                                 <li>
                                    <a href="#" data-cview="invoices_<?php echo $status; ?>" onclick="dt_custom_view('invoices_<?php echo $status; ?>','.table-clients','invoices_<?php echo $status; ?>'); return false;"><?php echo _l('customer_have_invoices_by',format_invoice_status($status,'',false)); ?></a>
                                 </li>
                                 <?php } ?>
                              </ul>
                           </li>
                           <div class="clearfix"></div>
                           <li class="divider"></li>
                           <li class="dropdown-submenu pull-left estimate">
                              <a href="#" tabindex="-1"><?php echo _l('estimates'); ?></a>
                              <ul class="dropdown-menu dropdown-menu-left">
                                 <?php foreach($estimate_statuses as $status){ ?>
                                 <li>
                                    <a href="#" data-cview="estimates_<?php echo $status; ?>" onclick="dt_custom_view('estimates_<?php echo $status; ?>','.table-clients','estimates_<?php echo $status; ?>'); return false;">
                                    <?php echo _l('customer_have_estimates_by',format_estimate_status($status,'',false)); ?>
                                    </a>
                                 </li>
                                 <?php } ?>
                              </ul>
                           </li>
                           <?php if(count($customer_admins) > 0 && (has_permission('customers','','create') || has_permission('customers','','edit'))){ ?>
                           <div class="clearfix"></div>
                           <li class="divider"></li>
                           <li class="dropdown-submenu pull-left responsible_admin">
                              <a href="#" tabindex="-1"><?php echo _l('responsible_admin'); ?></a>
                              <ul class="dropdown-menu dropdown-menu-left">
                                 <?php foreach($customer_admins as $cadmin){ ?>
                                 <li>
                                    <a href="#" data-cview="responsible_admin_<?php echo $cadmin['staff_id']; ?>" onclick="dt_custom_view('responsible_admin_<?php echo $cadmin['staff_id']; ?>','.table-clients','responsible_admin_<?php echo $cadmin['staff_id']; ?>'); return false;">
                                    <?php echo get_staff_full_name($cadmin['staff_id']); ?>
                                    </a>
                                 </li>
                                 <?php } ?>
                              </ul>
                           </li>
                           <?php } ?>
                        </ul>
                     </div>
                  </div>
                  <div class="clearfix"></div>
                  <?php if(has_permission('customers','','view') || have_assigned_customers()) {
                     $where_summary = '';
                     if(!has_permission('customers','','view')){
                         $where_summary = ' AND userid IN (SELECT customer_id FROM '.db_prefix().'customer_admins WHERE staff_id='.get_staff_user_id().')';
                     }
                     $totalCli  = total_rows(db_prefix().'clients',($where_summary != '' ? substr($where_summary,5) : ''));
                     $activeCli = total_rows(db_prefix().'clients','active=1'.$where_summary);
                     $pendingCli = total_rows(db_prefix().'clients','registration_confirmed=0'.$where_summary);
                     $resellerCliRow = $this->db->query('SELECT COUNT(DISTINCT cg.customer_id) AS cnt FROM '.db_prefix().'customer_groups cg JOIN '.db_prefix().'customers_groups g ON g.id = cg.groupid WHERE LOWER(g.name) = "reseller"')->row();
                     $resellerCli = $resellerCliRow ? (int) $resellerCliRow->cnt : 0;
                     $pendingList = $this->db
                        ->select('c.userid, c.company, c.phonenumber, c.address, c.datecreated, ct.email, ct.firstname, ct.lastname')
                        ->from(db_prefix().'clients c')
                        ->join(db_prefix().'contacts ct', 'ct.userid = c.userid AND ct.is_primary = 1', 'left')
                        ->where('c.registration_confirmed', 0)
                        ->order_by('c.userid', 'DESC')
                        ->limit(10)
                        ->get()
                        ->result_array();
                     ?>
                  <hr class="hr-panel-heading" />
                  <div class="kv-pay-kpi-grid mbot15">
                     <div class="kv-pay-kpi">
                        <span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-solid fa-users"></i></span>
                        <div>
                           <div class="kv-pay-kpi-lbl">Total Pelanggan</div>
                           <div class="kv-pay-kpi-val"><?php echo number_format($totalCli, 0, ',', '.'); ?></div>
                           <div class="kv-pay-kpi-sub">Tercatat di database CRM</div>
                        </div>
                     </div>
                     <div class="kv-pay-kpi">
                        <span class="kv-pay-kpi-ic is-green" aria-hidden="true"><i class="fa-solid fa-user-check"></i></span>
                        <div>
                           <div class="kv-pay-kpi-lbl">Pelanggan Aktif</div>
                           <div class="kv-pay-kpi-val"><?php echo number_format($activeCli, 0, ',', '.'); ?></div>
                           <div class="kv-pay-kpi-sub">Siap transaksi &amp; login</div>
                        </div>
                     </div>
                     <div class="kv-pay-kpi">
                        <span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-solid fa-store"></i></span>
                        <div>
                           <div class="kv-pay-kpi-lbl">Akun Reseller</div>
                           <div class="kv-pay-kpi-val"><?php echo number_format($resellerCli, 0, ',', '.'); ?></div>
                           <div class="kv-pay-kpi-sub">Terdaftar di grup Reseller</div>
                        </div>
                     </div>
                     <div class="kv-pay-kpi">
                        <span class="kv-pay-kpi-ic is-amber" aria-hidden="true"><i class="fa-solid fa-user-clock"></i></span>
                        <div>
                           <div class="kv-pay-kpi-lbl">Menunggu Aktivasi</div>
                           <div class="kv-pay-kpi-val"><?php echo number_format($pendingCli, 0, ',', '.'); ?></div>
                           <div class="kv-pay-kpi-sub">Pendaftaran Klien / Reseller baru</div>
                        </div>
                     </div>
                  </div>
                  <?php if (!empty($pendingList) && (is_admin() || has_permission('customers', '', 'edit'))) { ?>
                  <div class="kv-act-panel mbot15">
                     <div class="kv-act-head">
                        <div class="kv-act-head-left">
                           <span class="kv-act-badge-ic" aria-hidden="true"><i class="fa-solid fa-user-shield"></i></span>
                           <div>
                              <h4 class="kv-act-title">Pusat Aktivasi Klien / Reseller <span class="kv-act-count"><?php echo count($pendingList); ?> Menunggu</span></h4>
                              <p class="kv-act-sub">Verifikasi pendaftaran baru secara langsung tanpa verifikasi email. Akun langsung aktif setelah disetujui.</p>
                           </div>
                        </div>
                        <?php if (count($pendingList) >= 2) { ?>
                        <a href="<?php echo admin_url('clients/activate_all_pending'); ?>" class="btn btn-success btn-sm" onclick="return confirm('Aktifkan semua akun Klien / Reseller yang menunggu?');">
                           <i class="fa-solid fa-check-double" aria-hidden="true"></i> Aktivasi Semua (<?php echo count($pendingList); ?>)
                        </a>
                        <?php } ?>
                     </div>
                     <div class="kv-act-list">
                        <?php foreach ($pendingList as $pc) {
                           $dispName = trim((string) ($pc['company'] ?: trim(($pc['firstname'] ?? '') . ' ' . ($pc['lastname'] ?? ''))));
                           $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $dispName), 0, 2) ?: 'KL');
                           $pcWa = function_exists('kv_format_wa_phone') ? kv_format_wa_phone($pc['phonenumber'] ?? '') : preg_replace('/[^0-9]/', '', (string) ($pc['phonenumber'] ?? ''));
                           $waMsg = rawurlencode('Halo ' . $dispName . ', akun Klien/Reseller Anda di Karya Veteran CRM telah diaktivasi oleh Admin. Silakan masuk melalui ' . site_url('authentication/login'));
                        ?>
                        <div class="kv-act-item">
                           <div class="kv-act-user">
                              <span class="kv-act-avatar" aria-hidden="true"><?php echo html_escape($initials); ?></span>
                              <div class="kv-act-info">
                                 <div class="kv-act-name-row">
                                    <strong><?php echo html_escape($dispName); ?></strong>
                                    <span class="label label-warning">Menunggu Aktivasi</span>
                                 </div>
                                 <div class="kv-act-meta">
                                    <span><i class="fa-brands fa-whatsapp text-success" aria-hidden="true"></i> <?php echo html_escape($pc['phonenumber'] ?: '-'); ?></span>
                                    <span><i class="fa-solid fa-envelope" aria-hidden="true"></i> <?php echo html_escape($pc['email'] ?: '-'); ?></span>
                                    <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?php echo html_escape($pc['address'] ?: '-'); ?></span>
                                    <span><i class="fa-regular fa-clock" aria-hidden="true"></i> <?php echo _dt($pc['datecreated']); ?></span>
                                 </div>
                              </div>
                           </div>
                           <div class="kv-act-actions">
                              <a href="<?php echo admin_url('clients/activate_client/' . (int) $pc['userid']); ?>" class="btn btn-success btn-sm">
                                 <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Aktivasi Akun
                              </a>
                              <?php if ($pcWa !== '') { ?>
                                 <a href="https://wa.me/<?php echo html_escape($pcWa); ?>?text=<?php echo $waMsg; ?>" target="_blank" class="btn btn-default btn-sm" title="Kirim info aktivasi ke WhatsApp">
                                    <i class="fa-brands fa-whatsapp text-success" aria-hidden="true"></i> Info WA
                                 </a>
                              <?php } ?>
                              <a href="<?php echo admin_url('clients/client/' . (int) $pc['userid']); ?>" class="btn btn-default btn-sm">Detail</a>
                              <?php if (has_permission('customers', '', 'delete')) { ?>
                                 <a href="<?php echo admin_url('clients/delete/' . (int) $pc['userid']); ?>" class="btn btn-danger btn-sm _delete" title="Tolak &amp; Hapus"><i class="fa-solid fa-trash" aria-hidden="true"></i></a>
                              <?php } ?>
                           </div>
                        </div>
                        <?php } ?>
                     </div>
                  </div>
                  <?php } ?>
                  <?php } ?>
                  <hr class="hr-panel-heading" />
                  <div class="kv-has-live-search">
                  <div class="kv-filter-toolbar mbot15">
                     <div class="kv-live-search-bar">
                        <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                        <input type="search" id="kvClientLiveSearch" class="form-control" placeholder="Cari nama pelanggan, no. HP/WA, kota, PIC, atau grup..." autocomplete="off" />
                        <button type="button" id="kvClientSearchClear" class="kv-ls-btn" aria-label="Bersihkan pencarian pelanggan" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                     </div>
                     <div class="kv-status-chips" role="group" aria-label="Filter cepat pelanggan">
                        <button type="button" class="kv-chip is-active" data-cli-filter="">Semua Aktif</button>
                        <button type="button" class="kv-chip" data-cli-filter="pending_activation">Menunggu Aktivasi<?php echo isset($pendingCli) && $pendingCli > 0 ? ' (' . (int) $pendingCli . ')' : ''; ?></button>
                        <button type="button" class="kv-chip" data-cli-filter="reseller">Reseller</button>
                        <button type="button" class="kv-chip" data-cli-filter="unpaid">Punya Piutang</button>
                        <button type="button" class="kv-chip" data-cli-filter="has_wa">Ada No. WA</button>
                        <button type="button" class="kv-chip" data-cli-filter="inactive">Nonaktif</button>
                     </div>
                     <span id="kvClientSearchMeta" class="kv-search-meta">Live AJAX aktif</span>
                  </div>
                  <a href="#" data-toggle="modal" data-target="#customers_bulk_action" class="bulk-actions-btn table-btn hide" data-table=".table-clients"><?php echo _l('bulk_actions'); ?></a>
                  <div class="modal fade bulk_actions" id="customers_bulk_action" tabindex="-1" role="dialog">
                     <div class="modal-dialog" role="document">
                        <div class="modal-content">
                           <div class="modal-header">
                              <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                              <h4 class="modal-title"><?php echo _l('bulk_actions'); ?></h4>
                           </div>
                           <div class="modal-body">
                              <?php if(has_permission('customers','','delete')){ ?>
                              <div class="checkbox checkbox-danger">
                                 <input type="checkbox" name="mass_delete" id="mass_delete">
                                 <label for="mass_delete"><?php echo _l('mass_delete'); ?></label>
                              </div>
                              <hr class="mass_delete_separator" />
                              <?php } ?>
                              <div id="bulk_change">
                                 <?php echo render_select('move_to_groups_customers_bulk[]',$groups,array('id','name'),'customer_groups','', array('multiple'=>true),array(),'','',false); ?>
                                 <p class="text-danger"><?php echo _l('bulk_action_customers_groups_warning'); ?></p>
                              </div>
                           </div>
                           <div class="modal-footer">
                              <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                              <a href="#" class="btn btn-info" onclick="customers_bulk_action(this); return false;"><?php echo _l('confirm'); ?></a>
                           </div>
                        </div>
                        <!-- /.modal-content -->
                     </div>
                     <!-- /.modal-dialog -->
                  </div>
                  <!-- /.modal -->
                  <div class="checkbox kv-hide-mobile">
                     <input type="checkbox" checked id="exclude_inactive" name="exclude_inactive">
                     <label for="exclude_inactive"><?php echo _l('exclude_inactive'); ?> <?php echo _l('clients'); ?></label>
                  </div>
                  <div class="clearfix mtop10"></div>
                  <?php
                     $table_data = array();
                     $_table_data = array(
                      '<span class="hide"> - </span><div class="checkbox mass_select_all_wrap"><input type="checkbox" id="mass_select_all" data-to-table="clients"><label></label></div>',
                       array(
                         'name'=>_l('the_number_sign'),
                         'th_attrs'=>array('class'=>'toggleable', 'id'=>'th-number')
                        ),
                         array(
                         'name'=>_l('clients_list_company'),
                         'th_attrs'=>array('class'=>'toggleable', 'id'=>'th-company')
                        ),
                         array(
                         'name'=>_l('contact_primary'),
                         'th_attrs'=>array('class'=>'toggleable', 'id'=>'th-primary-contact')
                        ),
                         array(
                         'name'=>_l('company_primary_email'),
                         'th_attrs'=>array('class'=>'toggleable', 'id'=>'th-primary-contact-email')
                        ),
                        array(
                         'name'=>_l('clients_list_phone'),
                         'th_attrs'=>array('class'=>'toggleable', 'id'=>'th-phone')
                        ),
                         array(
                         'name'=>_l('customer_active'),
                         'th_attrs'=>array('class'=>'toggleable', 'id'=>'th-active')
                        ),
                        array(
                         'name'=>_l('customer_groups'),
                         'th_attrs'=>array('class'=>'toggleable', 'id'=>'th-groups')
                        ),
                        array(
                         'name'=>_l('date_created'),
                         'th_attrs'=>array('class'=>'toggleable', 'id'=>'th-date-created')
                        ),
                      );
                     foreach($_table_data as $_t){
                      array_push($table_data,$_t);
                     }

                     $custom_fields = get_custom_fields('customers',array('show_on_table'=>1));
                     foreach($custom_fields as $field){
                      array_push($table_data,$field['name']);
                     }

                     $table_data = hooks()->apply_filters('customers_table_columns', $table_data);

                     render_datatable($table_data,'clients',[],[
                           'data-last-order-identifier' => 'customers',
                           'data-default-order'         => get_table_last_order('customers'),
                     ]);
                     ?>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</div>
<?php init_tail(); ?>
<script>
   $(function(){
       var CustomersServerParams = {};
       $.each($('._hidden_inputs._filters input'),function(){
          CustomersServerParams[$(this).attr('name')] = '[name="'+$(this).attr('name')+'"]';
      });
       CustomersServerParams['exclude_inactive'] = '[name="exclude_inactive"]:checked';

       var tAPI = initDataTable('.table-clients', admin_url+'clients/table', [0], [0], CustomersServerParams,<?php echo hooks()->apply_filters('customers_table_default_order', json_encode(array(2,'asc'))); ?>);
       $('input[name="exclude_inactive"]').on('change',function(){
           tAPI.ajax.reload();
       });

       // AJAX Live Search & Quick Filter Chips for Pelanggan
       var cliTimer = null;
       $('#kvClientLiveSearch').on('input search', function() {
           var val = ($(this).val() || '').trim();
           $('#kvClientSearchClear').toggle(val.length > 0);
           clearTimeout(cliTimer);
           cliTimer = setTimeout(function() {
               $('input[name="kv_client_q"]').val(val);
               $('#kvClientSearchMeta').html('<i class="fa-solid fa-spinner fa-spin"></i> Mencari...');
               tAPI.ajax.reload(null, true);
           }, 180);
       });
       $('#kvClientSearchClear').on('click', function() {
           $('#kvClientLiveSearch').val('').focus();
           $(this).hide();
           $('input[name="kv_client_q"]').val('');
           tAPI.ajax.reload(null, true);
       });
       $('[data-cli-filter]').on('click', function() {
           var mode = $(this).attr('data-cli-filter') || '';
           $('[data-cli-filter]').removeClass('is-active');
           $(this).addClass('is-active');
           $('input[name="kv_client_status"]').val(mode);
           $('#exclude_inactive').prop('checked', mode !== 'inactive');
           $('#kvClientSearchMeta').html('<i class="fa-solid fa-spinner fa-spin"></i> Memuat...');
           tAPI.ajax.reload(null, true);
       });
       $('.table-clients').on('xhr.dt', function(e, settings, json) {
           if (!json) return;
           var cnt = typeof json.iTotalDisplayRecords !== 'undefined' ? json.iTotalDisplayRecords : (json.aaData ? json.aaData.length : 0);
           $('#kvClientSearchMeta').text(cnt + ' pelanggan ditemukan');
       });
   });
   function customers_bulk_action(event) {
       var r = confirm(app.lang.confirm_action_prompt);
       if (r == false) {
           return false;
       } else {
           var mass_delete = $('#mass_delete').prop('checked');
           var ids = [];
           var data = {};
           if(mass_delete == false || typeof(mass_delete) == 'undefined'){
               data.groups = $('select[name="move_to_groups_customers_bulk[]"]').selectpicker('val');
               if (data.groups.length == 0) {
                   data.groups = 'remove_all';
               }
           } else {
               data.mass_delete = true;
           }
           var rows = $('.table-clients').find('tbody tr');
           $.each(rows, function() {
               var checkbox = $($(this).find('td').eq(0)).find('input');
               if (checkbox.prop('checked') == true) {
                   ids.push(checkbox.val());
               }
           });
           data.ids = ids;
           $(event).addClass('disabled');
           setTimeout(function(){
             $.post(admin_url + 'clients/bulk_action', data).done(function() {
              window.location.reload();
          });
         },50);
       }
   }
</script>
</body>
</html>
