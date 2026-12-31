<div class="kv-perm-toolbar mbot10" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
   <small class="text-muted"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Centang <strong>Tampilkan Menu</strong> pada setiap fitur agar menu tersebut muncul di sidebar untuk role / staff ini.</small>
   <?php if (!isset($is_admin) || !$is_admin): ?>
   <div style="display:inline-flex;gap:6px;flex-wrap:wrap;">
      <button type="button" class="btn btn-default btn-xs" id="kvPermSelectAll"><i class="fa-solid fa-check-double" aria-hidden="true"></i> Pilih Semua</button>
      <button type="button" class="btn btn-default btn-xs" id="kvPermViewOnly"><i class="fa-solid fa-eye" aria-hidden="true"></i> Hanya Lihat Menu</button>
      <button type="button" class="btn btn-default btn-xs" id="kvPermClearAll"><i class="fa-solid fa-eraser" aria-hidden="true"></i> Kosongkan</button>
   </div>
   <?php endif; ?>
</div>
<div class="table-responsive">
   <table class="table table-bordered roles no-margin">
      <thead>
         <tr>
            <th style="width:36%;">Menu / Fitur CRM</th>
            <th>Hak Akses (Tampilan Menu &amp; Aksi)</th>
         </tr>
      </thead>
      <tbody>
         <?php
            if(isset($member)){
                $is_admin = is_admin($member->staffid);
            }
         foreach(get_available_staff_permissions($funcData) as $feature => $permission) { ?>
         <tr data-name="<?php echo $feature; ?>">
            <td>
               <b><?php echo $permission['name']; ?></b>
            </td>
            <td>
               <?php
                  if(isset($permission['before'])){
                   echo $permission['before'];
                  }
                  ?>
               <?php foreach ($permission['capabilities'] as $capability => $name) {
                  $checked = '';
                  $disabled = '';
                  if((isset($is_admin) && $is_admin) ||
                   (is_array($name) && isset($name['not_applicable']) && $name['not_applicable']) ||
                   (
                      ($capability == 'view_own' || $capability == 'view'
                          && array_key_exists('view_own', $permission['capabilities']) && array_key_exists('view', $permission['capabilities']))
                      &&
                        ((isset($member)
                         && staff_can(($capability == 'view' ? 'view_own' : 'view'), $feature, $member->staffid))
                        ||
                        (isset($role)
                         && has_role_permission($role->roleid, ($capability == 'view' ? 'view_own' : 'view'), $feature))
                      )
                   )
                  ){
                   $disabled = ' disabled ';
                  } else if((isset($member) && staff_can($capability, $feature, $member->staffid))
                    || isset($role) && has_role_permission($role->roleid, $capability, $feature)){
                  $checked = ' checked ';
                  }
                  ?>
               <div class="checkbox">
                  <input
                     <?php if($capability == 'view') { ?> data-can-view <?php } ?>
                     <?php if($capability == 'view_own') { ?> data-can-view-own <?php } ?>
                     <?php if(is_array($name) && isset($name['not_applicable']) && $name['not_applicable']){ ?> data-not-applicable="true" <?php } ?>
                     type="checkbox"
                     <?php echo $checked;?>
                     class="capability"
                     id="<?php echo $feature .'_'.$capability; ?>"
                     name="permissions[<?php echo $feature; ?>][]"
                     value="<?php echo $capability; ?>"
                     <?php echo $disabled; ?>>
                  <label for="<?php echo $feature .'_'.$capability; ?>">
                  <?php echo !is_array($name) ? $name : $name['name']; ?>
                  </label>
                    <?php
                      if(isset($permission['help']) && array_key_exists($capability, $permission['help'])) {
                          echo '<i class="fa fa-question-circle" data-toggle="tooltip" data-title="'.$permission['help'][$capability].'"></i>';
                      }
                    ?>
               </div>
               <?php } ?>
               <?php
                  if(isset($permission['after'])){
                    echo $permission['after'];
                  }
                  ?>
            </td>
         </tr>
         <?php } ?>
      </tbody>
   </table>
</div>
<script>
(function() {
   document.addEventListener('DOMContentLoaded', function() {
      var tbl = document.querySelector('table.roles');
      if (!tbl) return;
      var btnAll = document.getElementById('kvPermSelectAll');
      var btnView = document.getElementById('kvPermViewOnly');
      var btnClear = document.getElementById('kvPermClearAll');

      if (btnAll) {
         btnAll.addEventListener('click', function() {
            tbl.querySelectorAll('input.capability:not([data-not-applicable])').forEach(function(cb) {
               if (cb.hasAttribute('data-can-view-own')) {
                  cb.checked = false;
                  cb.disabled = true;
               } else {
                  cb.disabled = false;
                  cb.checked = true;
               }
            });
         });
      }
      if (btnView) {
         btnView.addEventListener('click', function() {
            tbl.querySelectorAll('input.capability:not([data-not-applicable])').forEach(function(cb) {
               if (cb.hasAttribute('data-can-view')) {
                  cb.disabled = false;
                  cb.checked = true;
               } else if (cb.hasAttribute('data-can-view-own')) {
                  cb.checked = false;
                  cb.disabled = true;
               } else {
                  cb.disabled = false;
                  cb.checked = false;
               }
            });
         });
      }
      if (btnClear) {
         btnClear.addEventListener('click', function() {
            tbl.querySelectorAll('input.capability:not([data-not-applicable])').forEach(function(cb) {
               cb.disabled = false;
               cb.checked = false;
            });
         });
      }
   });
})();
</script>
