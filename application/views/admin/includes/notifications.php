<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$_notifications = $this->misc_model->get_user_notifications();
$kvAlertCi = &get_instance();
$kvAlertP  = db_prefix();
$kvLiveAlerts = [];
if (isset($kvAlertCi->db)) {
    if ($kvAlertCi->db->table_exists($kvAlertP . 'kv_materials')) {
        $lowMatCnt = (int) $kvAlertCi->db->where('current_stock <= min_stock', null, false)->count_all_results($kvAlertP . 'kv_materials');
        if ($lowMatCnt > 0) {
            $kvLiveAlerts[] = [
                'icon'  => 'fa-solid fa-boxes-stacked',
                'color' => '#d97706',
                'bg'    => '#fef3c7',
                'text'  => $lowMatCnt . ' bahan baku stok menipis',
                'href'  => admin_url('kv_suite/kv_ops/inventory'),
            ];
        }
    }
    if ($kvAlertCi->db->table_exists($kvAlertP . 'kv_reseller_orders')) {
        $resCnt = (int) $kvAlertCi->db->where('status', 'pending')->count_all_results($kvAlertP . 'kv_reseller_orders');
        if ($resCnt > 0) {
            $kvLiveAlerts[] = [
                'icon'  => 'fa-solid fa-cart-shopping',
                'color' => '#2563eb',
                'bg'    => '#dbeafe',
                'text'  => $resCnt . ' pesanan reseller menunggu proses',
                'href'  => admin_url('kv_suite/kv_ops/reseller_orders'),
            ];
        }
    }
    if ($kvAlertCi->db->table_exists($kvAlertP . 'kv_production_orders')) {
        $spkDueCnt = (int) $kvAlertCi->db
            ->where_not_in('stage', ['completed', 'ready_ship'])
            ->where('deadline_date IS NOT NULL', null, false)
            ->where('deadline_date <=', date('Y-m-d', strtotime('+1 day')))
            ->count_all_results($kvAlertP . 'kv_production_orders');
        if ($spkDueCnt > 0) {
            $kvLiveAlerts[] = [
                'icon'  => 'fa-solid fa-gears',
                'color' => '#dc2626',
                'bg'    => '#fee2e2',
                'text'  => $spkDueCnt . ' SPK mendekati / lewat tenggat',
                'href'  => admin_url('kv_suite/production'),
            ];
        }
    }
}
$kvBellCount = (int) $current_user->total_unread_notifications + count($kvLiveAlerts);
?>
<a href="#" class="dropdown-toggle notifications-icon kv-hdr-icon-btn" data-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
  <i class="fa-regular fa-bell" aria-hidden="true"></i>
  <?php if ($kvBellCount > 0) { ?>
    <span class="label icon-total-indicator bg-warning icon-notifications"><?php echo $kvBellCount; ?></span>
  <?php } ?>
</a>
<ul class="dropdown-menu dropdown-menu-right notifications kv-notif-menu animated fadeIn" data-total-unread="<?php echo (int) $current_user->total_unread_notifications; ?>">
  <li class="kv-notif-hdr">
    <div class="kv-notif-hdr-title">
      <strong>Notifikasi</strong>
      <?php if ($kvBellCount > 0) { ?>
        <span class="kv-notif-badge"><?php echo $kvBellCount; ?> aktif</span>
      <?php } ?>
    </div>
    <?php if (count($_notifications) > 0) { ?>
      <a href="#" class="kv-notif-mark-all" onclick="mark_all_notifications_as_read_inline(); return false;">Tandai semua dibaca</a>
    <?php } ?>
  </li>

  <?php if (!empty($kvLiveAlerts)) { ?>
  <li style="padding:8px 12px;border-bottom:1px solid var(--ay-border,#e5e7eb);background:var(--ay-surface,#f8fafc);">
    <div style="font-size:10.5px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b;margin-bottom:6px;">Peringatan Operasional Aktif</div>
    <div style="display:flex;flex-direction:column;gap:5px;">
      <?php foreach ($kvLiveAlerts as $al) { ?>
      <a href="<?php echo $al['href']; ?>" style="display:flex;align-items:center;gap:8px;padding:6px 8px;border-radius:8px;background:<?php echo $al['bg']; ?>;color:<?php echo $al['color']; ?>;font-size:12px;font-weight:600;text-decoration:none;">
        <i class="<?php echo $al['icon']; ?>" aria-hidden="true" style="width:14px;text-align:center;"></i>
        <span style="flex:1;"><?php echo html_escape($al['text']); ?></span>
        <i class="fa-solid fa-chevron-right" aria-hidden="true" style="font-size:10px;opacity:.75;"></i>
      </a>
      <?php } ?>
    </div>
  </li>
  <?php } ?>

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
