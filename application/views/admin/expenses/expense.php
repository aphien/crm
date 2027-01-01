<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
   <div class="content">
      <div class="row">
         <?php
            if(isset($expense)){
             echo form_hidden('is_edit','true');
            }
            ?>
         <?php echo form_open_multipart($this->uri->uri_string(),array('id'=>'expense-form','class'=>'dropzone dropzone-manual')) ;?>
         <div class="col-md-6">
            <div class="panel_s">
               <div class="panel-body">
                  <?php
                     if(isset($expense) && $expense->recurring_from != NULL){
                       $recurring_expense = $this->expenses_model->get($expense->recurring_from);
                       echo '<div class="alert alert-info">'._l('expense_recurring_from','<a href="'.admin_url('expenses/list_expenses/'.$expense->recurring_from).'" target="_blank">'.$recurring_expense->category_name.(!empty($recurring_expense->expense_name) ? ' ('.$recurring_expense->expense_name.')' : '').'</a></div>');
                     }
                     ?>
                  <h4 class="no-margin"><?php echo $title; ?></h4>
                  <hr class="hr-panel-heading" />
                  <?php if(isset($expense) && $expense->attachment !== ''){ ?>
                  <div class="row">
                     <div class="col-md-10">
                        <i class="<?php echo get_mime_class($expense->filetype); ?>"></i> <a href="<?php echo site_url('download/file/expense/'.$expense->expenseid); ?>"><?php echo $expense->attachment; ?></a>
                     </div>
                     <?php if($expense->attachment_added_from == get_staff_user_id() || is_admin()){ ?>
                     <div class="col-md-2 text-right">
                        <a href="<?php echo admin_url('expenses/delete_expense_attachment/'.$expense->expenseid); ?>" class="text-danger _delete"><i class="fa fa fa-times"></i></a>
                     </div>
                     <?php } ?>
                  </div>
                  <?php } ?>
                  <?php if(!isset($expense) || (isset($expense) && $expense->attachment == '')){ ?>
                  <div id="dropzoneDragArea" class="dz-default dz-message">
                     <span><?php echo _l('expense_add_edit_attach_receipt'); ?></span>
                  </div>
                  <div class="dropzone-previews"></div>
                  <?php } ?>
                  <hr class="hr-panel-heading" />

                  <?php hooks()->do_action('before_expense_form_name', isset($expense) ? $expense : null); ?>

                  <?php $value = (isset($expense) ? $expense->expense_name : ''); ?>
                  <?php echo render_input('expense_name','Nama Pengeluaran',$value,'text',['placeholder'=>'Contoh: Pembelian Akrilik 10mm / Ongkir Ekspedisi']); ?>
                  <?php
                     $vendorVal = (isset($expense) && isset($expense->vendor) ? $expense->vendor : '');
                     $vendorIdVal = (isset($expense) && isset($expense->vendor_id) ? (int) $expense->vendor_id : 0);
                  ?>
                  <div class="form-group">
                     <label for="vendor_id" class="control-label">Pilih Vendor / Supplier Terdaftar</label>
                     <div class="input-group">
                        <select id="vendor_id" name="vendor_id" class="selectpicker form-control" data-width="100%" data-live-search="true" data-none-selected-text="Pilih vendor terdaftar atau ketik manual di bawah">
                           <option value=""></option>
                           <?php if (!empty($vendor_list)): foreach ($vendor_list as $vItem): ?>
                              <option value="<?php echo (int) $vItem['id']; ?>"
                                 data-name="<?php echo html_escape($vItem['name']); ?>"
                                 data-subtext="<?php echo html_escape($vItem['phone'] ?: ($vItem['email'] ?: '')); ?>"
                                 <?php echo ($vendorIdVal === (int) $vItem['id']) ? 'selected' : ''; ?>>
                                 <?php echo html_escape($vItem['name']); ?>
                              </option>
                           <?php endforeach; endif; ?>
                        </select>
                        <div class="input-group-addon">
                           <a href="#" data-toggle="modal" data-target="#kvQuickVendorModal" title="Tambah Vendor / Supplier Baru"><i class="fa-solid fa-plus"></i></a>
                        </div>
                     </div>
                  </div>
                  <div class="form-group">
                     <label for="vendor" class="control-label">Nama Vendor / Supplier (Otomatis atau Ketik Manual)</label>
                     <div class="input-group">
                        <span class="input-group-addon"><i class="fa-solid fa-store"></i></span>
                        <input type="text" id="vendor" name="vendor" list="kv_vendor_suggestions" class="form-control" value="<?php echo html_escape($vendorVal); ?>" placeholder="Contoh: Toko Akrilik Sumber Jaya, CV Grafika Utama" autocomplete="off" />
                     </div>
                     <datalist id="kv_vendor_suggestions">
                        <?php if (!empty($vendors)): foreach ($vendors as $vName): ?>
                           <option value="<?php echo html_escape($vName); ?>"></option>
                        <?php endforeach; endif; ?>
                     </datalist>
                  </div>
                  <?php
                     $selected = (isset($expense) ? $expense->category : '');
                     if(is_admin() || get_option('staff_members_create_inline_expense_categories') == '1'){
                       echo render_select_with_input_group('category',$categories,array('id','name'),'Kategori Biaya / HPP',$selected,'<a href="#" onclick="new_category();return false;" title="Tambah Kategori Baru"><i class="fa fa-plus"></i></a>');
                     } else {
                        echo render_select('category',$categories,array('id','name'),'Kategori Biaya / HPP',$selected);
                     }
                     ?>
                  <div class="row">
                     <div class="col-md-6">
                        <?php $value = (isset($expense) ? _d($expense->date) : _d(date('Y-m-d'))); ?>
                        <?php echo render_date_input('date','Tanggal Transaksi',$value); ?>
                     </div>
                     <div class="col-md-6">
                        <?php
                        $expAmt = isset($expense) ? (float) $expense->amount : 0.0;
                        $value  = (isset($expense) && $expAmt != 0.0) ? rtrim(rtrim(number_format($expAmt, 2, '.', ''), '0'), '.') : '';
                        ?>
                        <?php echo render_input('amount','Nominal Pengeluaran (Rp)',$value,'number',['min'=>'1','step'=>'any','placeholder'=>'0']); ?>
                     </div>
                  </div>
                  <?php $value = (isset($expense) ? $expense->note : ''); ?>
                  <?php echo render_textarea('note','Catatan / Rincian Barang & Supplier',$value,array('rows'=>4,'placeholder'=>'Tulis detail barang, nama toko/supplier, atau keterangan pembayaran'),array()); ?>
                  <?php $rel_id = (isset($expense) ? $expense->expenseid : false); ?>
                  <?php echo render_custom_fields('expenses',$rel_id); ?>
                  <div class="btn-bottom-toolbar text-right">
                     <a href="<?php echo admin_url('expenses'); ?>" class="btn btn-default">Batal</a>
                     <button type="submit" class="btn btn-info"><i class="fa fa-save"></i> <?php echo _l('submit'); ?></button>
                  </div>
               </div>
            </div>
         </div>
         <div class="col-md-6">
            <div class="panel_s">
               <div class="panel-body">
                  <h4 class="no-margin"><i class="fa fa-credit-card text-info"></i> Pembayaran, Referensi & Relasi Invoice</h4>
                  <hr class="hr-panel-heading" />
                  <div class="row">
                     <div class="col-md-6">
                        <?php $selected = (isset($expense) ? $expense->paymentmode : ''); ?>
                        <?php echo render_select('paymentmode',$payment_modes,array('id','name'),'Metode Pembayaran / Rekening',$selected); ?>
                     </div>
                     <div class="col-md-6">
                        <?php $value = (isset($expense) ? $expense->reference_no : ''); ?>
                        <?php echo render_input('reference_no','No. Referensi / No. Nota Supplier',$value,'text',['placeholder'=>'Contoh: NOTA-2026-001 / TRF-BCA']); ?>
                     </div>
                  </div>
                  <?php
                     $currency_attr = array('disabled'=>true,'data-show-subtext'=>true);
                     $currency_attr = apply_filters_deprecated('expense_currency_disabled', [$currency_attr], '2.3.0', 'expense_currency_attributes');
                     foreach($currencies as $currency){
                      if($currency['isdefault'] == 1){
                        $currency_attr['data-base'] = $currency['id'];
                      }
                      if(isset($expense)){
                        if($currency['id'] == $expense->currency){
                          $selected = $currency['id'];
                        }
                        if($expense->billable == 0 && $expense->clientid != 0){
                          $c = $this->clients_model->get_customer_default_currency($expense->clientid);
                          if($c != 0){ $customer_currency = $c; }
                        }
                      } else {
                        if(isset($customer_id)){
                          $c = $this->clients_model->get_customer_default_currency($customer_id);
                          if($c != 0){ $customer_currency = $c; }
                        }
                        if($currency['isdefault'] == 1){
                          $selected = $currency['id'];
                        }
                      }
                     }
                     $currency_attr = hooks()->apply_filters('expense_currency_attributes', $currency_attr);
                     ?>
                  <div class="row">
                     <div class="col-md-6" id="expense_currency">
                        <?php echo render_select('currency', $currencies, array('id','name','symbol'), 'Mata Uang', $selected, $currency_attr); ?>
                     </div>
                     <div class="col-md-6">
                        <div class="form-group select-placeholder">
                           <label class="control-label" for="tax">Pajak / PPN (Opsional)</label>
                           <select class="selectpicker display-block" data-width="100%" name="tax" data-none-selected-text="<?php echo _l('no_tax'); ?>">
                              <option value=""><?php echo _l('no_tax'); ?></option>
                              <?php foreach($taxes as $tax){
                                 $selectedTax = (isset($expense) && $tax['id'] == $expense->tax) ? 'selected' : '';
                                 ?>
                              <option value="<?php echo $tax['id']; ?>" <?php echo $selectedTax; ?> data-percent="<?php echo $tax['taxrate']; ?>" data-subtext="<?php echo $tax['name']; ?>">
                                 <?php echo $tax['taxrate']; ?>% (<?php echo $tax['name']; ?>)
                              </option>
                              <?php } ?>
                           </select>
                        </div>
                     </div>
                  </div>
                  <hr />
                  <div class="form-group select-placeholder">
                     <label for="clientid" class="control-label">Relasi Pelanggan / Invoice (Opsional)</label>
                     <select id="clientid" name="clientid" data-live-search="true" data-width="100%" class="ajax-search" data-none-selected-text="Pilih pelanggan jika biaya terkait pesanan tertentu">
                     <?php $selectedClient = (isset($expense) ? $expense->clientid : '');
                        if($selectedClient == ''){
                          $selectedClient = (isset($customer_id) ? $customer_id: '');
                        }
                        if($selectedClient != ''){
                         $rel_data = get_relation_data('customer',$selectedClient);
                         $rel_val = get_relation_values($rel_data,'customer');
                         echo '<option value="'.$rel_val['id'].'" selected>'.$rel_val['name'].'</option>';
                        } ?>
                     </select>
                  </div>
                  <?php
                     $hide_billable_options = 'hide';
                     if((isset($expense) && ($expense->billable == 1 || $expense->clientid != 0)) || isset($customer_id)){
                          $hide_billable_options = '';
                     }
                     ?>
                  <div class="checkbox checkbox-primary billable <?php echo $hide_billable_options; ?>">
                     <input type="checkbox" id="billable" <?php if(isset($expense) && $expense->invoiceid !== NULL){echo 'disabled'; } ?> name="billable" <?php if(isset($expense)){if($expense->billable == 1){echo 'checked';}}; ?>>
                     <label for="billable" <?php if(isset($expense) && $expense->invoiceid !== NULL){echo 'data-toggle="tooltip" title="'._l('expense_already_invoiced').'"'; } ?>>Dapat ditagihkan kembali ke Invoice pelanggan</label>
                  </div>
                  <input type="hidden" name="tax2" value="" />
                  <input type="hidden" name="repeat_every" value="" />
                  <input type="hidden" name="cycles" value="0" />
               </div>
            </div>
         </div>
         <?php hooks()->do_action('before_expense_form_template_close', $expense ?? null); ?>
         <?php echo form_close(); ?>
      </div>
      <div class="btn-bottom-pusher"></div>
   </div>
</div>
<?php $this->load->view('admin/expenses/expense_category'); ?>
<!-- Modal Tambah Vendor Cepat -->
<div class="modal fade" id="kvQuickVendorModal" tabindex="-1" role="dialog" aria-labelledby="kvQuickVendorTitle">
   <div class="modal-dialog" role="document">
      <div class="modal-content">
         <div class="modal-header">
            <h4 class="modal-title" id="kvQuickVendorTitle"><i class="fa-solid fa-store text-info"></i> Tambah Vendor / Supplier Baru</h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
         </div>
         <div class="modal-body">
            <div class="form-group">
               <label for="kv_qv_name">Nama Vendor / Supplier *</label>
               <input type="text" id="kv_qv_name" class="form-control" placeholder="Contoh: Toko Akrilik Sumber Jaya" />
            </div>
            <div class="row">
               <div class="col-md-6">
                  <div class="form-group">
                     <label for="kv_qv_phone">No. HP / WhatsApp</label>
                     <input type="text" id="kv_qv_phone" class="form-control" placeholder="0812xxxxxxxx" />
                  </div>
               </div>
               <div class="col-md-6">
                  <div class="form-group">
                     <label for="kv_qv_email">Email</label>
                     <input type="email" id="kv_qv_email" class="form-control" placeholder="sales@vendor.com" />
                  </div>
               </div>
            </div>
            <div class="form-group no-mbot">
               <label for="kv_qv_address">Alamat</label>
               <textarea id="kv_qv_address" rows="2" class="form-control" placeholder="Alamat lengkap supplier"></textarea>
            </div>
         </div>
         <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
            <button type="button" id="kvQuickVendorSaveBtn" class="btn btn-info"><i class="fa-solid fa-floppy-disk"></i> Simpan Vendor</button>
         </div>
      </div>
   </div>
</div>
<?php init_tail(); ?>
<script>
   $(function(){
      $('#vendor_id').on('changed.bs.select change', function() {
         var opt = $(this).find('option:selected');
         var nm = opt.attr('data-name') || '';
         if (nm) {
            $('#vendor').val(nm);
         }
      });
      $('#kvQuickVendorSaveBtn').on('click', function() {
         var btn = $(this);
         var name = ($('#kv_qv_name').val() || '').trim();
         if (!name) {
            alert_float('warning', 'Nama vendor wajib diisi.');
            return;
         }
         btn.prop('disabled', true);
         $.post(admin_url + 'expenses/save_vendor', {
            name: name,
            phone: $('#kv_qv_phone').val(),
            email: $('#kv_qv_email').val(),
            address: $('#kv_qv_address').val()
         }, function(resp) {
            btn.prop('disabled', false);
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (data && data.success && data.vendor) {
               var v = data.vendor;
               var $sel = $('#vendor_id');
               var $opt = $('<option>').val(v.id).text(v.name).attr('data-name', v.name).attr('data-subtext', v.phone || v.email || '');
               $sel.append($opt).val(String(v.id)).selectpicker('refresh');
               $('#vendor').val(v.name);
               $('#kv_qv_name, #kv_qv_phone, #kv_qv_email, #kv_qv_address').val('');
               $('#kvQuickVendorModal').modal('hide');
               alert_float('success', data.message || 'Vendor ditambahkan.');
            } else {
               alert_float('warning', (data && data.message) || 'Gagal menyimpan vendor.');
            }
         }).fail(function() {
            btn.prop('disabled', false);
            alert_float('danger', 'Gagal menyimpan vendor.');
         });
      });
   });
</script>
<script>
   var customer_currency = '';
   Dropzone.options.expenseForm = false;
   var expenseDropzone;
   init_ajax_project_search_by_customer_id();
   var selectCurrency = $('select[name="currency"]');
   <?php if(isset($customer_currency)){ ?>
     var customer_currency = '<?php echo $customer_currency; ?>';
   <?php } ?>
     $(function(){
        $('body').on('change','#project_id', function(){
          var project_id = $(this).val();
          if(project_id != '') {
           if (customer_currency != 0) {
             selectCurrency.val(customer_currency);
             selectCurrency.selectpicker('refresh');
           } else {
             set_base_currency();
           }
         } else {
          do_billable_checkbox();
        }
      });

     if($('#dropzoneDragArea').length > 0){
        expenseDropzone = new Dropzone("#expense-form", appCreateDropzoneOptions({
          autoProcessQueue: false,
          clickable: '#dropzoneDragArea',
          previewsContainer: '.dropzone-previews',
          addRemoveLinks: true,
          maxFiles: 1,
          success:function(file,response){
           response = JSON.parse(response);
           if (this.getUploadingFiles().length === 0 && this.getQueuedFiles().length === 0) {
             window.location.assign(response.url);
           }
         },
       }));
     }

     appValidateForm($('#expense-form'),{
      expense_name:'required',
      category:'required',
      date:'required',
      amount:'required',
      currency:'required',
    },expenseSubmitHandler);

     $('input[name="billable"]').on('change',function(){
       do_billable_checkbox();
     });

      $('select[name="clientid"]').on('change',function(){
       customer_init();
       do_billable_checkbox();
       $('input[name="billable"]').trigger('change');
     });
    });

    function subtract_tax_amount_from_expense_total(){
         var $amount = $('#amount'),
         total = parseFloat($amount.val()),
         taxDropdown1 = $('select[name="tax"]'),
         taxDropdown2 = $('select[name="tax2"]'),
         taxRate1 = parseFloat(taxDropdown1.find('option[value="'+taxDropdown1.val()+'"]').attr('data-percent')),
         taxRate2 = parseFloat(taxDropdown2.find('option[value="'+taxDropdown2.val()+'"]').attr('data-percent'));

         var totalTaxPercentExclude = taxRate1;
         if(taxRate2) {
          totalTaxPercentExclude+= taxRate2;
        }

        if($amount.attr('data-original-amount')) {
          total = parseFloat($amount.attr('data-original-amount'));
        }

        $amount.val(exclude_tax_from_amount(totalTaxPercentExclude, total));

        if($amount.attr('data-original-amount') == undefined) {
          $amount.attr('data-original-amount', total);
        }
    }

    function customer_init(){
        var customer_id = $('select[name="clientid"]').val();
        var projectAjax = $('select[name="project_id"]');
        var clonedProjectsAjaxSearchSelect = projectAjax.html('').clone();
        var projectsWrapper = $('.projects-wrapper');
        projectAjax.selectpicker('destroy').remove();
        projectAjax = clonedProjectsAjaxSearchSelect;
        $('#project_ajax_search_wrapper').append(clonedProjectsAjaxSearchSelect);
        init_ajax_project_search_by_customer_id();
        if(!customer_id){
           set_base_currency();
           projectsWrapper.addClass('hide');
         }
       $.get(admin_url + 'expenses/get_customer_change_data/'+customer_id,function(response){
         if(customer_id && response.customer_has_projects){
           projectsWrapper.removeClass('hide');
         } else {
           projectsWrapper.addClass('hide');
         }
         var client_currency = parseInt(response.client_currency);
         if (client_currency != 0) {
           customer_currency = client_currency;
           do_billable_checkbox();
         } else {
           customer_currency = '';
           set_base_currency();
         }
       },'json');
     }
     function expenseSubmitHandler(form){

      selectCurrency.prop('disabled',false);

      $('select[name="tax2"]').prop('disabled',false);
      $('input[name="billable"]').prop('disabled',false);
      $('input[name="date"]').prop('disabled',false);

      $.post(form.action, $(form).serialize()).done(function(response) {
        response = JSON.parse(response);
        if (response.expenseid) {
         if(typeof(expenseDropzone) !== 'undefined'){
          if (expenseDropzone.getQueuedFiles().length > 0) {
            expenseDropzone.options.url = admin_url + 'expenses/add_expense_attachment/' + response.expenseid;
            expenseDropzone.processQueue();
          } else {
            window.location.assign(response.url);
          }
        } else {
          window.location.assign(response.url);
        }
      } else {
        window.location.assign(response.url);
      }
    });
      return false;
    }
    function do_billable_checkbox(){
      var val = $('select[name="clientid"]').val();
      if(val != ''){
        $('.billable').removeClass('hide');
        if ($('input[name="billable"]').prop('checked') == true) {
          if($('#repeat_every').selectpicker('val') != ''){
            $('.billable_recurring_options').removeClass('hide');
          } else {
            $('.billable_recurring_options').addClass('hide');
          }
          if(customer_currency != ''){
            selectCurrency.val(customer_currency);
            selectCurrency.selectpicker('refresh');
          } else {
            set_base_currency();
         }
       } else {
        $('.billable_recurring_options').addClass('hide');
        // When project is selected, the project currency will be used, either customer currency or base currency
        if($('#project_id').selectpicker('val') == ''){
            set_base_currency();
        }
      }
    } else {
      set_base_currency();
      $('.billable').addClass('hide');
      $('.billable_recurring_options').addClass('hide');
    }
   }
   function set_base_currency(){
    selectCurrency.val(selectCurrency.data('base'));
    selectCurrency.selectpicker('refresh');
   }
</script>
</body>
</html>
