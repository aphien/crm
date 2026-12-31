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
                     $unpaidCliRow = $this->db->query('SELECT COUNT(DISTINCT clientid) AS cnt FROM '.db_prefix().'invoices WHERE status IN (1,3,4)')->row();
                     $unpaidCli = $unpaidCliRow ? (int) $unpaidCliRow->cnt : 0;
                     $newMonthCli = total_rows(db_prefix().'clients','datecreated LIKE "'.date('Y-m').'%"'.$where_summary);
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
                           <div class="kv-pay-kpi-sub">Siap transaksi &amp; order</div>
                        </div>
                     </div>
                     <div class="kv-pay-kpi">
                        <span class="kv-pay-kpi-ic is-amber" aria-hidden="true"><i class="fa-solid fa-file-invoice-dollar"></i></span>
                        <div>
                           <div class="kv-pay-kpi-lbl">Punya Piutang / DP</div>
                           <div class="kv-pay-kpi-val"><?php echo number_format($unpaidCli, 0, ',', '.'); ?></div>
                           <div class="kv-pay-kpi-sub">Memiliki invoice belum lunas</div>
                        </div>
                     </div>
                     <div class="kv-pay-kpi">
                        <span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-solid fa-user-plus"></i></span>
                        <div>
                           <div class="kv-pay-kpi-lbl">Pelanggan Baru Bulan Ini</div>
                           <div class="kv-pay-kpi-val"><?php echo number_format($newMonthCli, 0, ',', '.'); ?></div>
                           <div class="kv-pay-kpi-sub">Periode <?php echo date('M Y'); ?></div>
                        </div>
                     </div>
                  </div>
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
