<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $_notifications = $this->misc_model->get_user_notifications(); ?>
<a href="#" class="dropdown-toggle notifications-icon kv-hdr-icon-btn" data-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
  <i class="fa-regular fa-bell" aria-hidden="true"></i>
  <?php if ($current_user->total_unread_notifications > 0) { ?>
    <span class="label icon-total-indicator bg-warning icon-notifications"><?php echo $current_user->total_unread_notifications; ?></span>
  <?php } ?>
</a>
<ul class="dropdown-menu dropdown-menu-right notifications kv-notif-menu animated fadeIn" data-total-unread="<?php echo $current_user->total_unread_notifications; ?>">
  <li class="kv-notif-hdr">
    <div class="kv-notif-hdr-title">
      <strong>Notifikasi</strong>
      <?php if ($current_user->total_unread_notifications > 0) { ?>
        <span class="kv-notif-badge"><?php echo (int) $current_user->total_unread_notifications; ?> baru</span>
      <?php } ?>
    </div>
    <?php if (count($_notifications) > 0) { ?>
      <a href="#" class="kv-notif-mark-all" onclick="mark_all_notifications_as_read_inline(); return false;">Tandai semua dibaca</a>
    <?php } ?>
  </li>

  <li class="kv-notif-scroll-wrap">
    <?php if (count($_notifications) === 0) { ?>
      <div class="kv-notif-empty">
        <i class="fa-regular fa-bell-slash" aria-hidden="true"></i>
        <strong>Belum ada notifikasi</strong>
        <span>Pembaruan faktur, pembayaran, dan aktivitas akan muncul di sini.</span>
      </div>
    <?php } else { ?>
      <ul class="kv-notif-list">
        <?php foreach ($_notifications as $notification) {
            $isUnread = ((int) $notification['isread_inline'] === 0);
            $additional_data = '';
            if (!empty($notification['additional_data'])) {
                $additional_data = @unserialize($notification['additional_data']);
                if (is_array($additional_data)) {
                    $i = 0;
                    foreach ($additional_data as $data) {
                        if (is_string($data) && strpos($data, '<lang>') !== false) {
                            $lang = get_string_between($data, '<lang>', '</lang>');
                            $temp = _l($lang);
                            if (strpos($temp, 'project_status_') !== false) {
                                $status = get_project_status_by_id(strafter($temp, 'project_status_'));
                                $temp = $status['name'];
                            }
                            $additional_data[$i] = $temp;
                        }
                        $i++;
                    }
                }
            }
            $description = _l($notification['description'], $additional_data);
            if (($notification['fromcompany'] == null && $notification['fromuserid'] != 0)
                || ($notification['fromcompany'] == null && $notification['fromclientid'] != 0)) {
                if ($notification['fromuserid'] != 0) {
                    $description = '<strong>' . html_escape($notification['from_fullname']) . '</strong> ' . $description;
                } else {
                    $description = '<strong>' . html_escape($notification['from_fullname']) . '</strong> ' . $description . ' <span class="label label-info">Klien</span>';
                }
            }
        ?>
        <li class="relative notification-wrapper kv-notif-item<?php echo $isUnread ? ' is-unread' : ''; ?>" data-notification-id="<?php echo $notification['id']; ?>">
          <div class="kv-notif-row">
            <div class="kv-notif-ava">
              <?php
              if (($notification['fromcompany'] == null && $notification['fromuserid'] != 0) || ($notification['fromcompany'] == null && $notification['fromclientid'] != 0)) {
                  if ($notification['fromuserid'] != 0) {
                      echo staff_profile_image($notification['fromuserid'], array('staff-profile-image-small', 'img-circle'));
                  } else {
                      echo '<img src="' . contact_profile_image_url($notification['fromclientid']) . '" class="client-profile-image-small img-circle">';
                  }
              } else {
                  echo '<span class="kv-notif-sys-ic"><i class="fa-solid fa-bell" aria-hidden="true"></i></span>';
              }
              ?>
            </div>
            <div class="kv-notif-content">
              <?php if (!empty($notification['link'])) { ?>
                <a href="<?php echo admin_url($notification['link']); ?>" class="kv-notif-link notification-link">
                  <span class="notification-title"><?php echo $description; ?></span>
                </a>
              <?php } else { ?>
                <span class="notification-title"><?php echo $description; ?></span>
              <?php } ?>
              <div class="kv-notif-time" title="<?php echo _dt($notification['date']); ?>">
                <i class="fa-regular fa-clock" aria-hidden="true"></i> <?php echo time_ago($notification['date']); ?>
              </div>
            </div>
            <?php if ($isUnread) { ?>
              <a href="#" class="kv-notif-dot not-mark-as-read-inline" onclick="set_notification_read_inline(<?php echo $notification['id']; ?>); return false;" title="Tandai dibaca" aria-label="Tandai dibaca"></a>
            <?php } ?>
          </div>
        </li>
        <?php } ?>
      </ul>
    <?php } ?>
  </li>

  <?php if (count($_notifications) > 0) { ?>
    <li class="kv-notif-ftr">
      <a href="<?php echo admin_url('profile?notifications=true'); ?>">Lihat Semua Notifikasi <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </li>
  <?php } ?>
</ul>
