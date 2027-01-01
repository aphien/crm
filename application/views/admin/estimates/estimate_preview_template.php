<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php echo form_hidden('_attachment_sale_id',$estimate->id); ?>
<?php echo form_hidden('_attachment_sale_type','estimate'); ?>
<div class="col-md-12 no-padding">
   <div class="panel_s">
      <div class="panel-body">
         <div class="kv-inv-unified-top">
            <ul class="nav nav-tabs kv-inv-seg-tabs" role="tablist">
               <li role="presentation" class="active">
                  <a href="#tab_estimate" aria-controls="tab_estimate" role="tab" data-toggle="tab">
                     <i class="fa-solid fa-file-lines" aria-hidden="true"></i> <?php echo _l('estimate'); ?>
                  </a>
               </li>
               <li role="presentation">
                  <a href="#tab_activity" aria-controls="tab_activity" role="tab" data-toggle="tab">
                     <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> <?php echo _l('estimate_view_activity_tooltip'); ?>
                  </a>
               </li>
               <li role="presentation">
                  <a href="#tab_notes" onclick="get_sales_notes(<?php echo $estimate->id; ?>,'estimates'); return false" aria-controls="tab_notes" role="tab" data-toggle="tab">
                     <i class="fa-solid fa-note-sticky" aria-hidden="true"></i> <?php echo _l('estimate_notes'); ?>
                     <span class="notes-total"><?php if($totalNotes > 0){ ?><span class="badge"><?php echo $totalNotes; ?></span><?php } ?></span>
                  </a>
               </li>
            </ul>
            <div class="kv-inv-action-btns _buttons">
               <?php echo format_estimate_status($estimate->status, ''); ?>
               <?php if(staff_can('edit', 'estimates')){ ?>
               <a href="<?php echo admin_url('estimates/estimate/'.$estimate->id); ?>" class="btn btn-default kv-act-btn" data-toggle="tooltip" title="<?php echo _l('edit_estimate_tooltip'); ?>" data-placement="bottom"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> <span>Edit</span></a>
               <?php } ?>
               <div class="btn-group">
                  <a href="#" class="btn btn-default dropdown-toggle kv-act-btn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa-solid fa-file-pdf text-danger" aria-hidden="true"></i> <span>PDF</span> <span class="caret"></span></a>
                  <ul class="dropdown-menu dropdown-menu-right">
                     <li class="hidden-xs"><a href="<?php echo admin_url('estimates/pdf/'.$estimate->id.'?output_type=I'); ?>"><?php echo _l('view_pdf'); ?></a></li>
                     <li class="hidden-xs"><a href="<?php echo admin_url('estimates/pdf/'.$estimate->id.'?output_type=I'); ?>" target="_blank"><?php echo _l('view_pdf_in_new_window'); ?></a></li>
                     <li><a href="<?php echo admin_url('estimates/pdf/'.$estimate->id); ?>"><?php echo _l('download'); ?></a></li>
                     <li>
                        <a href="<?php echo admin_url('estimates/pdf/'.$estimate->id.'?print=true'); ?>" target="_blank">
                        <?php echo _l('print'); ?>
                        </a>
                     </li>
                  </ul>
               </div>
               <?php if($estimate->invoiceid == NULL){ ?>
               <?php if(staff_can('create', 'invoices') && !empty($estimate->clientid)){ ?>
               <div class="btn-group">
                  <button type="button" class="btn btn-success dropdown-toggle kv-act-btn kv-act-pay-btn" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                     <i class="fa-solid fa-file-invoice" aria-hidden="true"></i> <span><?php echo _l('estimate_convert_to_invoice'); ?></span> <span class="caret"></span>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-right">
                     <li><a href="<?php echo admin_url('estimates/convert_to_invoice/'.$estimate->id.'?save_as_draft=true'); ?>"><?php echo _l('convert_and_save_as_draft'); ?></a></li>
                     <li class="divider"></li>
                     <li><a href="<?php echo admin_url('estimates/convert_to_invoice/'.$estimate->id); ?>"><?php echo _l('convert'); ?></a></li>
                  </ul>
               </div>
               <?php } ?>
               <?php } else { ?>
               <a href="<?php echo admin_url('invoices/list_invoices/'.$estimate->invoice->id); ?>" data-placement="bottom" data-toggle="tooltip" title="<?php echo _l('estimate_invoiced_date',_dt($estimate->invoiced_date)); ?>" class="btn btn-info kv-act-btn"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> <span><?php echo format_invoice_number($estimate->invoice->id); ?></span></a>
               <?php } ?>
               <a href="#" onclick="small_table_full_view(); return false;" class="btn btn-default kv-act-btn kv-act-expand-btn hidden-xs" data-toggle="tooltip" data-placement="bottom" title="<?php echo _l('toggle_full_view'); ?>" aria-label="<?php echo _l('toggle_full_view'); ?>">
                  <i class="fa-solid fa-up-right-and-down-left-from-center" aria-hidden="true"></i>
               </a>
            </div>
         </div>
         <div class="clearfix"></div>
         <div class="tab-content mtop15">
            <div role="tabpanel" class="tab-pane ptop10 active" id="tab_estimate">
               <?php if(isset($estimate->scheduled_email) && $estimate->scheduled_email) { ?>
                     <div class="alert alert-warning">
                        <?php echo _l('invoice_will_be_sent_at', _dt($estimate->scheduled_email->scheduled_at)); ?>
                        <?php if(staff_can('edit', 'estimates') || $estimate->addedfrom == get_staff_user_id()) { ?>
                           <a href="#"
                           onclick="edit_estimate_scheduled_email(<?php echo $estimate->scheduled_email->id; ?>); return false;">
                           <?php echo _l('edit'); ?>
                        </a>
                     <?php } ?>
                  </div>
               <?php } ?>
               <div id="estimate-preview">
                  <div class="row">
                     <?php if($estimate->status == 4 && !empty($estimate->acceptance_firstname) && !empty($estimate->acceptance_lastname) && !empty($estimate->acceptance_email)){ ?>
                     <div class="col-md-12">
                        <div class="alert alert-info mbot15">
                           <?php echo _l('accepted_identity_info',array(
                              _l('estimate_lowercase'),
                              '<b>'.$estimate->acceptance_firstname . ' ' . $estimate->acceptance_lastname . '</b> (<a href="mailto:'.$estimate->acceptance_email.'">'.$estimate->acceptance_email.'</a>)',
                              '<b>'. _dt($estimate->acceptance_date).'</b>',
                              '<b>'.$estimate->acceptance_ip.'</b>'.(is_admin() ? '&nbsp;<a href="'.admin_url('estimates/clear_acceptance_info/'.$estimate->id).'" class="_delete text-muted" data-toggle="tooltip" data-title="'._l('clear_this_information').'"><i class="fa fa-remove"></i></a>' : '')
                              )); ?>
                        </div>
                     </div>
                     <?php } ?>
                     <?php if($estimate->project_id != 0){ ?>
                     <div class="col-md-12">
                        <h4 class="font-medium mbot15"><?php echo _l('related_to_project',array(
                           _l('estimate_lowercase'),
                           _l('project_lowercase'),
                           '<a href="'.admin_url('projects/view/'.$estimate->project_id).'" target="_blank">' . $estimate->project_data->name . '</a>',
                           )); ?></h4>
                     </div>
                     <?php } ?>
                     <div class="col-md-12">
                        <div class="kv-inv-top-accent"></div>
                        <div class="kv-doc-top-banner">
                           <div class="kv-doc-banner-left">
                              <?php
                              $kvEstDarkLogo = trim((string) get_option('company_logo_dark'));
                              $kvEstMainLogo = trim((string) get_option('company_logo'));
                              $kvEstLogoUrl  = ($kvEstDarkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $kvEstDarkLogo))
                                  ? base_url('uploads/company/' . $kvEstDarkLogo)
                                  : (($kvEstMainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $kvEstMainLogo)) ? base_url('uploads/company/' . $kvEstMainLogo) : '');
                              if ($kvEstLogoUrl !== '') {
                                  echo '<img src="' . html_escape($kvEstLogoUrl) . '" alt="Logo" class="kv-inv-preview-logo" />';
                              }
                              ?>
                           </div>
                           <div class="kv-doc-banner-right">
                              <div class="kv-doc-type-title">PENAWARAN</div>
                              <div class="kv-doc-num-sub kv-inv-num-title">
                                 <?php
                                    $tags = get_tags_in($estimate->id,'estimate');
                                    if(count($tags) > 0){
                                      echo '<i class="fa-solid fa-tag" aria-hidden="true" data-toggle="tooltip" data-title="'.html_escape(implode(', ',$tags)).'"></i> ';
                                    }
                                    ?>
                                 <a href="<?php echo admin_url('estimates/estimate/'.$estimate->id); ?>">
                                    # <strong id="estimate-number" class="kv-inv-num-bold"><?php echo format_estimate_number($estimate->id); ?></strong>
                                 </a>
                              </div>
                           </div>
                        </div>
                     </div>
                     <div class="col-md-6 col-sm-6 kv-inv-hdr-left kv-doc-info-col">
                        <address class="kv-inv-org-addr kv-inv-clean-addr">
                           <?php echo format_organization_info(); ?>
                        </address>
                     </div>
                     <div class="col-md-6 col-sm-6 text-right kv-inv-hdr-right kv-doc-info-col">
                        <div class="kv-inv-billto-block">
                           <div class="kv-inv-billto-label"><?php echo _l('estimate_to'); ?>:</div>
                           <address class="kv-inv-client-addr kv-inv-clean-addr">
                              <?php echo format_customer_info($estimate, 'estimate', 'billing', true); ?>
                           </address>
                           <?php if($estimate->include_shipping == 1 && $estimate->show_shipping_on_estimate == 1){ ?>
                           <div class="kv-inv-billto-label mtop10"><?php echo _l('ship_to'); ?>:</div>
                           <address class="kv-inv-client-addr kv-inv-clean-addr">
                              <?php echo format_customer_info($estimate, 'estimate', 'shipping'); ?>
                           </address>
                           <?php } ?>
                        </div>
                        <div class="kv-inv-date-line">
                           <span><?php echo _l('estimate_data_date'); ?>:</span> <?php echo _d($estimate->date); ?>
                        </div>
                        <?php if(!empty($estimate->expirydate)){ ?>
                        <p class="no-mbot">
                           <span class="bold"><?php echo _l('estimate_data_expiry_date'); ?>:</span>
                           <?php echo _d($estimate->expirydate); ?>
                        </p>
                        <?php } ?>
                        <?php if(!empty($estimate->reference_no)){ ?>
                        <p class="no-mbot">
                           <span class="bold"><?php echo _l('reference_no'); ?>:</span>
                           <?php echo $estimate->reference_no; ?>
                        </p>
                        <?php } ?>
                        <?php if($estimate->sale_agent != 0 && get_option('show_sale_agent_on_estimates') == 1){ ?>
                        <p class="no-mbot">
                           <span class="bold"><?php echo _l('sale_agent_string'); ?>:</span>
                           <?php echo get_staff_full_name($estimate->sale_agent); ?>
                        </p>
                        <?php } ?>
                        <?php if($estimate->project_id != 0 && get_option('show_project_on_estimate') == 1){ ?>
                        <p class="no-mbot">
                           <span class="bold"><?php echo _l('project'); ?>:</span>
                           <?php echo get_project_name_by_id($estimate->project_id); ?>
                        </p>
                        <?php } ?>
                        <?php $pdf_custom_fields = get_custom_fields('estimate',array('show_on_pdf'=>1));
                           foreach($pdf_custom_fields as $field){
                           $value = get_custom_field_value($estimate->id,$field['id'],'estimate');
                           if($value == ''){continue;} ?>
                        <p class="no-mbot">
                           <span class="bold"><?php echo $field['name']; ?>: </span>
                           <?php echo $value; ?>
                        </p>
                        <?php } ?>
                     </div>
                  </div>
                  <div class="row">
                     <div class="col-md-12">
                        <div class="table-responsive">
                              <?php
                                 $items = get_items_table_data($estimate, 'estimate', 'html', true);
                                 echo $items->table();
                              ?>
                        </div>
                     </div>
                     <div class="col-md-5 col-md-offset-7">
                        <table class="table text-right">
                           <tbody>
                              <tr id="subtotal">
                                 <td><span class="bold"><?php echo _l('estimate_subtotal'); ?></span>
                                 </td>
                                 <td class="subtotal">
                                    <?php echo app_format_money($estimate->subtotal, $estimate->currency_name); ?>
                                 </td>
                              </tr>
                              <?php if(is_sale_discount_applied($estimate)){ ?>
                              <tr>
                                 <td>
                                    <span class="bold"><?php echo _l('estimate_discount'); ?>
                                    <?php if(is_sale_discount($estimate,'percent')){ ?>
                                    (<?php echo app_format_number($estimate->discount_percent,true); ?>%)
                                    <?php } ?></span>
                                 </td>
                                 <td class="discount">
                                    <?php echo '-' . app_format_money($estimate->discount_total, $estimate->currency_name); ?>
                                 </td>
                              </tr>
                              <?php } ?>
                              <?php
                                 foreach($items->taxes() as $tax){
                                     echo '<tr class="tax-area"><td class="bold">'.$tax['taxname'].' ('.app_format_number($tax['taxrate']).'%)</td><td>'.app_format_money($tax['total_tax'], $estimate->currency_name).'</td></tr>';
                                 }
                                 ?>
                              <?php if((int)$estimate->adjustment != 0){ ?>
                              <tr>
                                 <td>
                                    <span class="bold"><?php echo _l('estimate_adjustment'); ?></span>
                                 </td>
                                 <td class="adjustment">
                                    <?php echo app_format_money($estimate->adjustment, $estimate->currency_name); ?>
                                 </td>
                              </tr>
                              <?php } ?>
                              <tr>
                                 <td><span class="bold"><?php echo _l('estimate_total'); ?></span>
                                 </td>
                                 <td class="total">
                                    <?php echo app_format_money($estimate->total, $estimate->currency_name); ?>
                                 </td>
                              </tr>
                           </tbody>
                        </table>
                     </div>
                     <?php if(count($estimate->attachments) > 0){ ?>
                     <div class="clearfix"></div>
                     <hr />
                     <div class="col-md-12">
                        <p class="bold text-muted"><?php echo _l('estimate_files'); ?></p>
                     </div>
                     <?php foreach($estimate->attachments as $attachment){
                        $attachment_url = site_url('download/file/sales_attachment/'.$attachment['attachment_key']);
                        if(!empty($attachment['external'])){
                          $attachment_url = $attachment['external_link'];
                        }
                        ?>
                     <div class="mbot15 row col-md-12" data-attachment-id="<?php echo $attachment['id']; ?>">
                        <div class="col-md-8">
                           <div class="pull-left"><i class="<?php echo get_mime_class($attachment['filetype']); ?>"></i></div>
                           <a href="<?php echo $attachment_url; ?>" target="_blank"><?php echo $attachment['file_name']; ?></a>
                           <br />
                           <small class="text-muted"> <?php echo $attachment['filetype']; ?></small>
                        </div>
                        <div class="col-md-4 text-right">
                           <?php if($attachment['visible_to_customer'] == 0){
                              $icon = 'fa fa-toggle-off';
                              $tooltip = _l('show_to_customer');
                              } else {
                              $icon = 'fa fa-toggle-on';
                              $tooltip = _l('hide_from_customer');
                              }
                              ?>
                           <a href="#" data-toggle="tooltip" onclick="toggle_file_visibility(<?php echo $attachment['id']; ?>,<?php echo $estimate->id; ?>,this); return false;" data-title="<?php echo $tooltip; ?>"><i class="<?php echo $icon; ?>" aria-hidden="true"></i></a>
                           <?php if($attachment['staffid'] == get_staff_user_id() || is_admin()){ ?>
                           <a href="#" class="text-danger" onclick="delete_estimate_attachment(<?php echo $attachment['id']; ?>); return false;"><i class="fa fa-times"></i></a>
                           <?php } ?>
                        </div>
                     </div>
                     <?php } ?>
                     <?php } ?>
                     <?php if($estimate->clientnote != ''){ ?>
                     <div class="col-md-12 mtop15">
                        <p class="bold text-muted"><?php echo _l('estimate_note'); ?></p>
                        <p><?php echo $estimate->clientnote; ?></p>
                     </div>
                     <?php } ?>
                     <?php if($estimate->terms != ''){ ?>
                     <div class="col-md-12 mtop15">
                        <p class="bold text-muted"><?php echo _l('terms_and_conditions'); ?></p>
                        <p><?php echo $estimate->terms; ?></p>
                     </div>
                     <?php } ?>
                  </div>
               </div>
            </div>
            <div role="tabpanel" class="tab-pane" id="tab_notes">
               <?php echo form_open(admin_url('estimates/add_note/'.$estimate->id),array('id'=>'sales-notes','class'=>'estimate-notes-form')); ?>
               <?php echo render_textarea('description'); ?>
               <div class="text-right">
                  <button type="submit" class="btn btn-info mtop15 mbot15"><?php echo _l('estimate_add_note'); ?></button>
               </div>
               <?php echo form_close(); ?>
               <hr />
               <div class="panel_s mtop20 no-shadow" id="sales_notes_area">
               </div>
            </div>
            <div role="tabpanel" class="tab-pane" id="tab_activity">
               <div class="row">
                  <div class="col-md-12">
                     <div class="activity-feed">
                        <?php foreach($activity as $activity){
                           $_custom_data = false;
                           ?>
                        <div class="feed-item" data-sale-activity-id="<?php echo $activity['id']; ?>">
                           <div class="date">
                              <span class="text-has-action" data-toggle="tooltip" data-title="<?php echo _dt($activity['date']); ?>">
                              <?php echo time_ago($activity['date']); ?>
                              </span>
                           </div>
                           <div class="text">
                              <?php if(is_numeric($activity['staffid']) && $activity['staffid'] != 0){ ?>
                              <a href="<?php echo admin_url('profile/'.$activity["staffid"]); ?>">
                              <?php echo staff_profile_image($activity['staffid'],array('staff-profile-xs-image pull-left mright5'));
                                 ?>
                              </a>
                              <?php } ?>
                              <?php
                                 $additional_data = '';
                                 if(!empty($activity['additional_data'])){
                                  $additional_data = unserialize($activity['additional_data']);
                                  $i = 0;
                                  foreach($additional_data as $data){
                                    if(strpos($data,'<original_status>') !== false){
                                      $original_status = get_string_between($data, '<original_status>', '</original_status>');
                                      $additional_data[$i] = format_estimate_status($original_status,'',false);
                                    } else if(strpos($data,'<new_status>') !== false){
                                      $new_status = get_string_between($data, '<new_status>', '</new_status>');
                                      $additional_data[$i] = format_estimate_status($new_status,'',false);
                                    } else if(strpos($data,'<status>') !== false){
                                      $status = get_string_between($data, '<status>', '</status>');
                                      $additional_data[$i] = format_estimate_status($status,'',false);
                                    } else if(strpos($data,'<custom_data>') !== false){
                                      $_custom_data = get_string_between($data, '<custom_data>', '</custom_data>');
                                      unset($additional_data[$i]);
                                    }
                                    $i++;
                                  }
                                 }
                                 $_formatted_activity = _l($activity['description'],$additional_data);
                                 if($_custom_data !== false){
                                 $_formatted_activity .= ' - ' .$_custom_data;
                                 }
                                 if(!empty($activity['full_name'])){
                                 $_formatted_activity = $activity['full_name'] . ' - ' . $_formatted_activity;
                                 }
                                 echo $_formatted_activity;
                                 if(is_admin()){
                                 echo '<a href="#" class="pull-right text-danger" onclick="delete_sale_activity('.$activity['id'].'); return false;"><i class="fa fa-remove"></i></a>';
                                 }
                                 ?>
                           </div>
                        </div>
                        <?php } ?>
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</div>
<script>
   init_items_sortable(true);
   init_btn_with_tooltips();
   init_datepicker();
   init_selectpicker();
   init_form_reminder();
   init_tabs_scrollable();
   <?php if($send_later) { ?>
      schedule_estimate_send(<?php echo $estimate->id; ?>);
   <?php } ?>
</script>
<?php $this->load->view('admin/estimates/estimate_send_to_client'); ?>
