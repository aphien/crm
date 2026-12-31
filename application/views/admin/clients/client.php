<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper" class="customer_profile">
   <div class="content">
      <div class="row">
         <div class="col-md-12">
            <?php if(isset($client) && $client->registration_confirmed == 0 && is_admin()){ ?>
               <div class="alert alert-warning">
                  <?php echo _l('customer_requires_registration_confirmation'); ?>
                  <br />
                  <a href="<?php echo admin_url('clients/confirm_registration/'.$client->userid); ?>"><?php echo _l('confirm_registration'); ?></a>
               </div>
            <?php } else if(isset($client) && $client->active == 0 && $client->registration_confirmed == 1){ ?>
            <div class="alert alert-warning">
               <?php echo _l('customer_inactive_message'); ?>
               <br />
               <a href="<?php echo admin_url('clients/mark_as_active/'.$client->userid); ?>"><?php echo _l('mark_as_active'); ?></a>
            </div>
            <?php } ?>
            <?php if(isset($client) && (!has_permission('customers','','view') && is_customer_admin($client->userid))){?>
            <div class="alert alert-info">
               <?php echo _l('customer_admin_login_as_client_message',get_staff_full_name(get_staff_user_id())); ?>
            </div>
            <?php } ?>
         </div>
         <?php if($group == 'profile'){ ?>
         <div class="btn-bottom-toolbar btn-toolbar-container-out text-right">
            <button class="btn btn-info only-save customer-form-submiter">
            <?php echo _l( 'submit'); ?>
            </button>
            <?php if(!isset($client)){ ?>
            <button class="btn btn-info save-and-add-contact customer-form-submiter">
            <?php echo _l( 'save_customer_and_add_contact'); ?>
            </button>
            <?php } ?>
         </div>
         <?php } ?>
         <?php if(isset($client)){
            $kvCliId = (int) $client->userid;
            $kvInvStat = $this->db->query("
                SELECT COUNT(*) AS cnt,
                       COALESCE(SUM(CASE WHEN status != 5 THEN total ELSE 0 END), 0) AS total_billed,
                       COALESCE(SUM(CASE WHEN status IN (1,3,4) THEN total - COALESCE((SELECT SUM(amount) FROM ".db_prefix()."invoicepaymentrecords WHERE invoiceid = ".db_prefix()."invoices.id), 0) ELSE 0 END), 0) AS unpaid_due,
                       MAX(date) AS last_order
                FROM ".db_prefix()."invoices WHERE clientid = ?
            ", [$kvCliId])->row();
            $kvSpkCnt = $this->db->table_exists(db_prefix().'kv_production_orders')
                ? (int) $this->db->where('client_id', $kvCliId)->where('stage !=', 'completed')->count_all_results(db_prefix().'kv_production_orders') : 0;
            $kvShipCnt = $this->db->table_exists(db_prefix().'kv_shipments')
                ? (int) $this->db->where('client_id', $kvCliId)->count_all_results(db_prefix().'kv_shipments') : 0;
            $kvWaClean = function_exists('kv_format_wa_phone') ? kv_format_wa_phone($client->phonenumber ?? '') : '';
         ?>
         <div class="col-md-12 mbot15">
            <div class="panel_s no-mbot">
               <div class="panel-body">
                  <div class="kv-page-head mbot15">
                     <div class="kv-page-head-info">
                        <h4 class="no-margin bold"><i class="fa-solid fa-building text-primary" aria-hidden="true"></i> <?php echo html_escape($title); ?> <small class="text-muted">#<?php echo $kvCliId; ?></small></h4>
                        <small class="text-muted">
                           <?php echo !empty($client->phonenumber) ? ('WA/Telp: ' . html_escape($client->phonenumber)) : 'Nomor HP belum diisi'; ?>
                           <?php if (!empty($client->city)): ?> | <?php echo html_escape($client->city); ?><?php endif; ?>
                           <?php if (!empty($kvInvStat->last_order)): ?> | Order Terakhir: <?php echo date('d/m/Y', strtotime($kvInvStat->last_order)); ?><?php endif; ?>
                        </small>
                     </div>
                     <div class="kv-page-head-actions">
                        <?php if ($kvWaClean !== ''): ?>
                        <a href="https://wa.me/<?php echo html_escape($kvWaClean); ?>" target="_blank" class="btn btn-success btn-sm">
                           <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Chat WA
                        </a>
                        <?php endif; ?>
                        <?php if (has_permission('invoices', '', 'create')): ?>
                        <a href="<?php echo admin_url('invoices/invoice?customer_id=' . $kvCliId); ?>" class="btn btn-primary btn-sm">
                           <i class="fa-solid fa-file-invoice" aria-hidden="true"></i> + Buat Invoice
                        </a>
                        <?php endif; ?>
                        <?php if (has_permission('kv_quotations', '', 'view')): ?>
                        <a href="<?php echo admin_url('kv_suite/quotations'); ?>" class="btn btn-default btn-sm kv-hide-mobile">
                           <i class="fa-solid fa-handshake" aria-hidden="true"></i> Penawaran
                        </a>
                        <?php endif; ?>
                     </div>
                  </div>
                  <div class="kv-pay-kpi-grid no-mbot">
                     <div class="kv-pay-kpi">
                        <span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-solid fa-bag-shopping"></i></span>
                        <div>
                           <div class="kv-pay-kpi-lbl">Total Transaksi</div>
                           <div class="kv-pay-kpi-val"><?php echo function_exists('kv_rupiah') ? kv_rupiah($kvInvStat->total_billed ?? 0) : number_format((float)($kvInvStat->total_billed ?? 0), 0, ',', '.'); ?></div>
                           <div class="kv-pay-kpi-sub"><?php echo (int) ($kvInvStat->cnt ?? 0); ?> invoice tercatat</div>
                        </div>
                     </div>
                     <div class="kv-pay-kpi">
                        <span class="kv-pay-kpi-ic <?php echo (float)($kvInvStat->unpaid_due ?? 0) > 0 ? 'is-red' : 'is-green'; ?>" aria-hidden="true"><i class="fa-solid fa-wallet"></i></span>
                        <div>
                           <div class="kv-pay-kpi-lbl">Sisa Piutang</div>
                           <div class="kv-pay-kpi-val"><?php echo function_exists('kv_rupiah') ? kv_rupiah(max(0, (float)($kvInvStat->unpaid_due ?? 0))) : '0'; ?></div>
                           <div class="kv-pay-kpi-sub"><?php echo (float)($kvInvStat->unpaid_due ?? 0) > 0 ? 'Menunggu pelunasan' : 'Semua tagihan lunas'; ?></div>
                        </div>
                     </div>
                     <div class="kv-pay-kpi">
                        <span class="kv-pay-kpi-ic is-amber" aria-hidden="true"><i class="fa-solid fa-gears"></i></span>
                        <div>
                           <div class="kv-pay-kpi-lbl">SPK Produksi Aktif</div>
                           <div class="kv-pay-kpi-val"><?php echo $kvSpkCnt; ?> SPK</div>
                           <div class="kv-pay-kpi-sub"><a href="<?php echo admin_url('kv_suite/production?q=' . urlencode($title)); ?>">Lihat di Board SPK</a></div>
                        </div>
                     </div>
                     <div class="kv-pay-kpi">
                        <span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-solid fa-truck-fast"></i></span>
                        <div>
                           <div class="kv-pay-kpi-lbl">Riwayat Pengiriman</div>
                           <div class="kv-pay-kpi-val"><?php echo $kvShipCnt; ?> paket</div>
                           <div class="kv-pay-kpi-sub"><a href="<?php echo admin_url('kv_suite/shipping?q=' . urlencode($title)); ?>">Cek Resi &amp; Label A6</a></div>
                        </div>
                     </div>
                  </div>
               </div>
            </div>
         </div>
         <div class="col-md-3">
            <div class="panel_s mbot5">
               <div class="panel-body padding-10">
                  <h4 class="bold">
                     #<?php echo $client->userid . ' ' . $title; ?>
                     <?php if(has_permission('customers','','delete') || is_admin()){ ?>
                     <div class="btn-group">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <span class="caret"></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-right">
                           <?php if(is_admin()){ ?>
                           <li>
                              <a href="<?php echo admin_url('clients/login_as_client/'.$client->userid); ?>" target="_blank">
                              <i class="fa fa-share-square-o"></i> <?php echo _l('login_as_client'); ?>
                              </a>
                           </li>
                           <?php } ?>
                           <?php if(has_permission('customers','','delete')){ ?>
                           <li>
                              <a href="<?php echo admin_url('clients/delete/'.$client->userid); ?>" class="text-danger delete-text _delete"><i class="fa fa-remove"></i> <?php echo _l('delete'); ?>
                              </a>
                           </li>
                           <?php } ?>
                        </ul>
                     </div>
                     <?php } ?>
                     <?php if(isset($client) && $client->leadid != NULL){ ?>
                        <br />
                        <small>
                           <b><?php echo _l('customer_from_lead',_l('lead')); ?></b>
                           <a href="<?php echo admin_url('leads/index/'.$client->leadid); ?>" onclick="init_lead(<?php echo $client->leadid; ?>); return false;">
                             - <?php echo _l('view'); ?>
                          </a>
                       </small>
                    <?php } ?>
                  </h4>
               </div>
            </div>
            <?php $this->load->view('admin/clients/tabs'); ?>
         </div>
         <?php } ?>
         <div class="col-md-<?php if(isset($client)){echo 9;} else {echo 12;} ?>">
            <div class="panel_s">
               <div class="panel-body">
                  <?php if(isset($client)){ ?>
                  <?php echo form_hidden('isedit'); ?>
                  <?php echo form_hidden('userid', $client->userid); ?>
                  <div class="clearfix"></div>
                  <?php } ?>
                  <div>
                     <div class="tab-content">
                           <?php $this->load->view((isset($tab) ? $tab['view'] : 'admin/clients/groups/profile')); ?>
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </div>
      <?php if($group == 'profile'){ ?>
         <div class="btn-bottom-pusher"></div>
      <?php } ?>
   </div>
</div>
<?php init_tail(); ?>
<?php if(isset($client)){ ?>
<script>
   $(function(){
      init_rel_tasks_table(<?php echo $client->userid; ?>,'customer');
   });
</script>
<?php } ?>
<?php $this->load->view('admin/clients/client_js'); ?>
</body>
</html>
