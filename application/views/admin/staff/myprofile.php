<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <?php if (($staff_p->staffid == get_staff_user_id() || is_admin()) && !$this->input->get('notifications')){ ?>
      <div class="col-md-12">
        <div class="panel_s">
          <div class="panel-body no-padding-bottom">
           <?php $this->load->view('admin/staff/stats'); ?>
         </div>
       </div>
     </div>
     <?php } ?>
     <?php hooks()->do_action('before_staff_myprofile'); ?>
     <div class="col-md-5<?php if($this->input->get('notifications')){echo ' hide';} ?>">
      <div class="panel_s">

        <div class="panel-body">
        <h4 class="no-margin">
          <?php echo _l('staff_profile_string'); ?>
        </h4>
       <hr class="hr-panel-heading" />
          <?php if($staff_p->active == 0){ ?>
          <div class="alert alert-danger text-center"><?php echo _l('staff_profile_inactive_account'); ?></div>
          <hr />
          <?php } ?>
          <div class="button-group mtop10 pull-right">
           <?php if(!empty($staff_p->facebook)){ ?>
            <a href="<?php echo html_escape($staff_p->facebook); ?>" target="_blank" class="btn btn-default btn-icon"><i class="fa fa-facebook"></i></a>
            <?php } ?>
            <?php if(!empty($staff_p->linkedin)){ ?>
            <a href="<?php echo html_escape($staff_p->linkedin); ?>" class="btn btn-default btn-icon"><i class="fa fa-linkedin"></i></a>
            <?php } ?>
            <?php if(!empty($staff_p->skype)){ ?>
            <a href="skype:<?php echo html_escape($staff_p->skype); ?>" data-toggle="tooltip" title="<?php echo html_escape($staff_p->skype); ?>" target="_blank" class="btn btn-default btn-icon"><i class="fa fa-skype"></i></a>
            <?php } ?>
            <?php if(has_permission('staff','','edit') && has_permission('staff','','view')){ ?>
            <a href="<?php echo admin_url('staff/member/'.$staff_p->staffid); ?>" class="btn btn-default btn-icon"><i class="fa fa-pencil-square"></i></a>
            <?php } ?>
          </div>
          <div class="clearfix"></div>
          <?php if(is_admin($staff_p->staffid)){ ?>
          <p class="pull-right text-info"><?php echo _l('staff_admin_profile'); ?></p>
          <?php } ?>
          <?php echo staff_profile_image($staff_p->staffid,array('staff-profile-image-thumb'),'thumb'); ?>
          <div class="profile mtop20 display-inline-block">
            <h4>
            <?php echo $staff_p->firstname . ' ' . $staff_p->lastname; ?>
              <?php if($staff_p->last_activity && $staff_p->staffid != get_staff_user_id()){ ?>
              <small> - <?php echo _l('last_active'); ?>:
                <span class="text-has-action" data-toggle="tooltip" data-title="<?php echo _dt($staff_p->last_activity); ?>">
                  <?php echo time_ago($staff_p->last_activity); ?>
                </span>
              </small>
            <?php } ?>
            </h4>
            <p class="display-block"><i class="fa fa-envelope"></i> <a href="mailto:<?php echo $staff_p->email; ?>"><?php echo $staff_p->email; ?></a></p>
            <?php if($staff_p->phonenumber != ''){ ?>
            <p><i class="fa fa-phone-square"></i> <?php echo $staff_p->phonenumber; ?></p>
            <?php } ?>
            <?php if(count($staff_departments) > 0) { ?>
            <div class="form-group mtop10">
              <label for="departments" class="control-label"><?php echo _l('staff_profile_departments'); ?></label>
              <div class="clearfix"></div>
              <?php
              foreach($departments as $department){ ?>
              <?php
              foreach ($staff_departments as $staff_department) {
               if($staff_department['departmentid'] == $department['departmentid']){ ?>
               <div class="chip-circle"><?php echo $staff_department['name']; ?></div>
               <?php }
             }
             ?>
             <?php } ?>
           </div>
           <?php } ?>
         </div>
       </div>
     </div>
     <?php if(($staff_p->staffid == get_staff_user_id() || is_admin()) && !$this->input->get('notifications')) { ?>
       <div class="panel_s">
        <div class="panel-body">
         <h4 class="no-margin">
          <?php echo _l('projects'); ?>
        </h4>
        <hr class="hr-panel-heading" />
        <div class="_filters _hidden_inputs hidden staff_projects_filter">
          <?php echo form_hidden('staff_id',$staff_p->staffid); ?>
        </div>
        <?php render_datatable(array(
          _l('project_name'),
          _l('project_start_date'),
          _l('project_deadline'),
          _l('project_status'),
          ),'staff-projects',[], [
              'data-last-order-identifier' => 'my-projects',
              'data-default-order'  => get_table_last_order('my-projects'),
          ]); ?>
        </div>
      </div>
     <?php } ?>
   </div>
   <?php if ($staff_p->staffid == get_staff_user_id()){ ?>
   <div class="<?php echo $this->input->get('notifications') ? 'col-md-10 col-md-offset-1' : 'col-md-7'; ?>">
    <div class="panel_s">
      <div class="panel-body">
       <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px;">
        <div>
          <h4 class="no-margin bold"><i class="fa-regular fa-bell text-primary" aria-hidden="true"></i> <?php echo _l('staff_profile_notifications'); ?></h4>
          <small class="text-muted">Daftar riwayat notifikasi akun Anda.</small>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="#" class="btn btn-default btn-sm" onclick="mark_all_notifications_as_read_inline(); return false;"><i class="fa-solid fa-check-double" aria-hidden="true"></i> Tandai Semua Dibaca</a>
          <a href="<?php echo admin_url('staff/clear_notifications'); ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus seluruh log notifikasi Anda?');"><i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Log Notifikasi</a>
        </div>
       </div>
       <hr class="hr-panel-heading" />
        <div id="notifications">
        </div>
        <div id="kvNotifEmpty" style="display:none;text-align:center;padding:28px 16px;color:var(--ay-muted);">
          <i class="fa-regular fa-bell-slash" style="font-size:28px;margin-bottom:8px;display:block;" aria-hidden="true"></i>
          <strong>Belum ada log notifikasi.</strong>
        </div>
        <div class="text-center mtop15">
          <a href="#" class="btn btn-info btn-sm loader" style="display:none;"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Muat Lebih Banyak</a>
        </div>
      </div>
    </div>
  </div>
  <?php } ?>
</div>
</div>
</div>
<?php init_tail(); ?>
<script>
  $(function(){
   var notifications = $('#notifications');
   if(notifications.length > 0){
    var page = 0;
    var total_pages = parseInt('<?php echo (int) $total_pages; ?>', 10) || 0;
    $('.loader').on('click',function(e){
     e.preventDefault();
     if(page <= total_pages){
      $.post(admin_url + 'staff/notifications',{page:page}).done(function(response){
       response = typeof response === 'string' ? JSON.parse(response) : response;
       if (!Array.isArray(response) || response.length === 0) {
         if (page === 0) { $('#kvNotifEmpty').show(); }
         $('.loader').hide();
         return;
       }
       var html = '';
       $.each(response,function(i,obj){
        html += '<div class="notification-wrapper kv-notif-item'+(obj.isread_inline == 0 ? ' is-unread' : '')+'" data-notification-id="'+obj.id+'" style="border:1px solid var(--ay-border);border-radius:12px;margin-bottom:8px;">';
        html += '<div class="kv-notif-row">';
        html += '<div class="kv-notif-ava">' + (obj.profile_image || '<span class="kv-notif-sys-ic"><i class="fa-solid fa-bell"></i></span>') + '</div>';
        var linkHref = obj.link ? (admin_url + obj.link) : '';
        html += '<div class="kv-notif-content">';
        var desc = (obj.from_fullname ? ('<strong>' + obj.from_fullname + '</strong> ') : '') + (obj.description || '');
        if (linkHref) {
          html += '<a href="' + linkHref + '" class="kv-notif-link">' + desc + '</a>';
        } else {
          html += '<div class="kv-notif-link">' + desc + '</div>';
        }
        html += '<div class="kv-notif-time" title="' + (obj.full_date || '') + '"><i class="fa-regular fa-clock"></i> ' + (obj.date || '') + '</div>';
        html += '</div>';
        html += '<div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">';
        if(obj.isread_inline == 0){
          html += '<a href="#" class="btn btn-default btn-xs not-mark-as-read-inline" onclick="set_notification_read_inline('+obj.id+'); return false;" title="Tandai dibaca"><i class="fa-solid fa-check"></i></a>';
        }
        html += '<a href="' + admin_url + 'staff/delete_notification/' + obj.id + '" class="btn btn-danger btn-xs" onclick="return confirm(\'Hapus notifikasi ini?\');" title="Hapus"><i class="fa-solid fa-trash"></i></a>';
        html += '</div>';
        html += '</div>';
        html += '</div>';
       });

       $('#notifications').append(html);
       page++;
       if (page >= total_pages) {
         $('.loader').hide();
       } else {
         $('.loader').show();
       }
     });
   }
 });

    $('.loader').click();
  }
});
</script>
</body>
</html>
