<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$monthNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$y = (int) $cal['year'];
$m = (int) $cal['month'];
$prevTs = mktime(0, 0, 0, $m - 1, 1, $y);
$nextTs = mktime(0, 0, 0, $m + 1, 1, $y);
$prevUrl = admin_url('kv_suite/kv_ops/calendar?year=' . date('Y', $prevTs) . '&month=' . date('n', $prevTs) . '&filter=' . urlencode($filter));
$nextUrl = admin_url('kv_suite/kv_ops/calendar?year=' . date('Y', $nextTs) . '&month=' . date('n', $nextTs) . '&filter=' . urlencode($filter));
$todayUrl = admin_url('kv_suite/kv_ops/calendar?year=' . date('Y') . '&month=' . date('n') . '&filter=' . urlencode($filter));
$todayStr = date('Y-m-d');
$kpi = $cal['kpi'];
$eventsByDay = $cal['events_by_day'];
$dailyQty    = $cal['daily_qty'];
$dailySpkCnt = $cal['daily_spk_cnt'];
?>
<style>
.kv-cal-grid-wrap { width: 100%; }
.kv-cal-grid { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px; }
.kv-cal-dow { text-align: center; font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--ay-muted, #64748b); padding: 8px 4px; background: var(--ay-surface, #f8fafc); border: 1px solid var(--ay-border, #e2e8f0); border-radius: 10px; }
.kv-cal-cell { min-height: 116px; background: var(--ay-card, #ffffff); border: 1px solid var(--ay-border, #e2e8f0); border-radius: 14px; padding: 8px; display: flex; flex-direction: column; gap: 5px; transition: border-color .15s ease; }
.kv-cal-cell.is-empty { background: transparent; border-style: dashed; opacity: .45; min-height: 70px; }
.kv-cal-cell.is-today { border: 2px solid #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
.kv-cal-cell-head { display: flex; align-items: center; justify-content: space-between; gap: 4px; }
.kv-cal-day-num { font-size: 13px; font-weight: 800; color: var(--ay-ink, #0f172a); width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px; }
.kv-cal-cell.is-today .kv-cal-day-num { background: #2563eb; color: #ffffff; }
.kv-cal-cap { font-size: 10.5px; font-weight: 700; padding: 2px 6px; border-radius: 6px; background: var(--ay-surface, #f1f5f9); color: var(--ay-muted, #475569); white-space: nowrap; }
.kv-cal-ev { display: block; width: 100%; text-align: left; border: none; border-left: 3px solid currentColor; border-radius: 8px; padding: 4px 6px; font-size: 11px; line-height: 1.3; cursor: pointer; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; transition: transform .12s ease, opacity .12s ease; }
.kv-cal-ev:hover { transform: translateY(-1px); opacity: .92; }
.kv-cal-agenda { display: none; }
@media (max-width: 767px) {
    .kv-cal-grid-wrap { display: none; }
    .kv-cal-agenda { display: flex; flex-direction: column; gap: 10px; }
    .kv-cal-ag-day { background: var(--ay-card, #fff); border: 1px solid var(--ay-border, #e2e8f0); border-radius: 14px; padding: 12px; }
    .kv-cal-ag-day.is-today { border-color: #2563eb; }
    .kv-cal-ag-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid var(--ay-border, #e2e8f0); }
    .kv-cal-ev { white-space: normal; padding: 8px 10px; font-size: 12.5px; margin-bottom: 6px; }
}
</style>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="kv-rpt-header mbot15">
                    <div>
                        <h3 class="kv-rpt-title">
                            <span class="kv-rpt-title-ic"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i></span>
                            Kalender Jadwal Produksi &amp; Pengiriman
                        </h3>
                        <p class="kv-rpt-sub">Pantau kapasitas produksi harian, tenggat SPK, dan jadwal pengiriman sebelum menjanjikan tanggal selesai ke klien.</p>
                    </div>
                    <div class="kv-rpt-tabs">
                        <a href="<?php echo admin_url('kv_suite/production'); ?>" class="kv-rpt-tab"><i class="fa-solid fa-gears" aria-hidden="true"></i> Board Produksi</a>
                        <a href="<?php echo admin_url('kv_suite/shipping'); ?>" class="kv-rpt-tab"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> Pengiriman</a>
                    </div>
                </div>

                <div class="kv-rpt-kpi-row mbot15" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr));">
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-clipboard-list text-primary" aria-hidden="true"></i> SPK Bulan Ini</div>
                        <div class="kv-rpt-kpi-val"><?php echo (int) $kpi['spk_month']; ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-bolt text-warning" aria-hidden="true"></i> SPK Express / Urgent</div>
                        <div class="kv-rpt-kpi-val" style="color:<?php echo $kpi['spk_urgent'] > 0 ? '#d97706' : '#059669'; ?>;"><?php echo (int) $kpi['spk_urgent']; ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-clock text-danger" aria-hidden="true"></i> Tenggat Hari Ini &amp; Besok</div>
                        <div class="kv-rpt-kpi-val" style="color:<?php echo $kpi['spk_due_soon'] > 0 ? '#dc2626' : '#059669'; ?>;"><?php echo (int) $kpi['spk_due_soon']; ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-truck-fast text-info" aria-hidden="true"></i> Jadwal Kirim Bulan Ini</div>
                        <div class="kv-rpt-kpi-val"><?php echo (int) $kpi['ship_month']; ?></div>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <div class="kv-page-head mbot15" style="align-items:center;gap:10px;flex-wrap:wrap;">
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <a href="<?php echo $prevUrl; ?>" class="btn btn-default btn-sm" title="Bulan Sebelumnya"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
                                <h4 class="no-margin bold" style="min-width:170px;text-align:center;"><?php echo html_escape(($monthNames[$m] ?? '') . ' ' . $y); ?></h4>
                                <a href="<?php echo $nextUrl; ?>" class="btn btn-default btn-sm" title="Bulan Berikutnya"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                                <a href="<?php echo $todayUrl; ?>" class="btn btn-primary btn-sm">Bulan Ini</a>
                            </div>
                            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                <a href="<?php echo admin_url('kv_suite/kv_ops/calendar?year=' . $y . '&month=' . $m . '&filter=all'); ?>" class="btn btn-sm <?php echo $filter === 'all' ? 'btn-info' : 'btn-default'; ?>">Semua</a>
                                <a href="<?php echo admin_url('kv_suite/kv_ops/calendar?year=' . $y . '&month=' . $m . '&filter=spk'); ?>" class="btn btn-sm <?php echo $filter === 'spk' ? 'btn-info' : 'btn-default'; ?>"><i class="fa-solid fa-gears" aria-hidden="true"></i> SPK Deadline</a>
                                <a href="<?php echo admin_url('kv_suite/kv_ops/calendar?year=' . $y . '&month=' . $m . '&filter=shipping'); ?>" class="btn btn-sm <?php echo $filter === 'shipping' ? 'btn-info' : 'btn-default'; ?>"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i> Pengiriman</a>
                            </div>
                        </div>

                        <!-- Desktop 7-Column Calendar Grid -->
                        <div class="kv-cal-grid-wrap">
                            <div class="kv-cal-grid mbot10">
                                <?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $dow): ?>
                                    <div class="kv-cal-dow"><?php echo $dow; ?></div>
                                <?php endforeach; ?>
                            </div>
                            <div class="kv-cal-grid">
                                <?php
                                $padBefore = max(0, (int) $cal['first_dow'] - 1);
                                for ($p = 0; $p < $padBefore; $p++) {
                                    echo '<div class="kv-cal-cell is-empty"></div>';
                                }
                                for ($day = 1; $day <= (int) $cal['days_in_month']; $day++) {
                                    $dateKey = sprintf('%04d-%02d-%02d', $y, $m, $day);
                                    $isToday = ($dateKey === $todayStr);
                                    $evs     = $eventsByDay[$dateKey] ?? [];
                                    $spkCnt  = (int) ($dailySpkCnt[$dateKey] ?? 0);
                                    $qtySum  = (int) ($dailyQty[$dateKey] ?? 0);
                                    echo '<div class="kv-cal-cell' . ($isToday ? ' is-today' : '') . '">';
                                    echo '<div class="kv-cal-cell-head">';
                                    echo '<span class="kv-cal-day-num">' . $day . '</span>';
                                    if ($spkCnt > 0) {
                                        echo '<span class="kv-cal-cap">' . $spkCnt . ' SPK' . ($qtySum > 0 ? ' · ' . $qtySum . ' pcs' : '') . '</span>';
                                    }
                                    echo '</div>';
                                    foreach ($evs as $ev) {
                                        $ic = $ev['kind'] === 'spk' ? 'fa-gears' : 'fa-truck-fast';
                                        echo '<button type="button" class="kv-cal-ev" data-ev="' . html_escape(json_encode($ev)) . '" style="background:' . html_escape($ev['bg']) . ';color:' . html_escape($ev['color']) . ';">';
                                        echo '<i class="fa-solid ' . $ic . '" aria-hidden="true"></i> <strong>' . html_escape($ev['code']) . '</strong> ' . html_escape($ev['client_name']);
                                        echo '</button>';
                                    }
                                    echo '</div>';
                                }
                                ?>
                            </div>
                        </div>

                        <!-- Mobile Responsive Day-by-Day Agenda -->
                        <div class="kv-cal-agenda">
                            <?php if (empty($eventsByDay)): ?>
                                <div class="text-center text-muted" style="padding:28px 12px;">
                                    <i class="fa-regular fa-calendar-check" style="font-size:28px;opacity:.5;display:block;margin-bottom:8px;"></i>
                                    Belum ada jadwal SPK atau pengiriman pada bulan <?php echo html_escape(($monthNames[$m] ?? '') . ' ' . $y); ?>.
                                </div>
                            <?php else:
                                ksort($eventsByDay);
                                foreach ($eventsByDay as $dateKey => $evs):
                                    $isToday = ($dateKey === $todayStr);
                                    $spkCnt  = (int) ($dailySpkCnt[$dateKey] ?? 0);
                                    $qtySum  = (int) ($dailyQty[$dateKey] ?? 0);
                            ?>
                                <div class="kv-cal-ag-day<?php echo $isToday ? ' is-today' : ''; ?>">
                                    <div class="kv-cal-ag-head">
                                        <strong><?php echo date('d/m/Y', strtotime($dateKey)); ?><?php echo $isToday ? ' (Hari Ini)' : ''; ?></strong>
                                        <?php if ($spkCnt > 0): ?>
                                            <span class="kv-cal-cap"><?php echo $spkCnt . ' SPK' . ($qtySum > 0 ? ' · ' . $qtySum . ' pcs' : ''); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php foreach ($evs as $ev):
                                        $ic = $ev['kind'] === 'spk' ? 'fa-gears' : 'fa-truck-fast';
                                    ?>
                                        <button type="button" class="kv-cal-ev" data-ev="<?php echo html_escape(json_encode($ev)); ?>" style="background:<?php echo html_escape($ev['bg']); ?>;color:<?php echo html_escape($ev['color']); ?>;">
                                            <i class="fa-solid <?php echo $ic; ?>" aria-hidden="true"></i>
                                            <strong><?php echo html_escape($ev['code']); ?></strong> &middot; <?php echo html_escape($ev['client_name']); ?>
                                            <br/><small><?php echo html_escape($ev['title'] . ' (' . $ev['stage_label'] . ')'); ?></small>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detail Event Modal -->
<div class="modal fade" id="kvCalEventModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title" id="kvCalEvTitle">Detail Jadwal</h4>
            </div>
            <div class="modal-body">
                <p class="mbot5"><strong id="kvCalEvCode"></strong></p>
                <p class="text-muted mbot10" id="kvCalEvDesc"></p>
                <table class="table table-condensed no-margin">
                    <tr><td class="text-muted">Klien / Penerima</td><td class="bold text-right" id="kvCalEvClient"></td></tr>
                    <tr><td class="text-muted">Tanggal</td><td class="bold text-right" id="kvCalEvDate"></td></tr>
                    <tr><td class="text-muted">Status / Tahap</td><td class="bold text-right" id="kvCalEvStage"></td></tr>
                    <tr id="kvCalEvQtyRow"><td class="text-muted">Jumlah</td><td class="bold text-right" id="kvCalEvQty"></td></tr>
                </table>
            </div>
            <div class="modal-footer">
                <a href="#" id="kvCalEvPrint" target="_blank" class="btn btn-default btn-sm"><i class="fa-solid fa-print" aria-hidden="true"></i> Cetak</a>
                <a href="#" id="kvCalEvOpen" class="btn btn-primary btn-sm"><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Buka Modul</a>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
$(function() {
    $(document).on('click', '.kv-cal-ev', function() {
        try {
            var ev = JSON.parse($(this).attr('data-ev'));
            $('#kvCalEvTitle').text(ev.kind === 'spk' ? 'Detail Tenggat SPK' : 'Detail Jadwal Pengiriman');
            $('#kvCalEvCode').text(ev.code || '-');
            $('#kvCalEvDesc').text(ev.title || '-');
            $('#kvCalEvClient').text(ev.client_name || '-');
            $('#kvCalEvDate').text(ev.date ? ev.date.split('-').reverse().join('/') : '-');
            $('#kvCalEvStage').text(ev.stage_label || '-');
            if (ev.qty && Number(ev.qty) > 0) {
                $('#kvCalEvQty').text(ev.qty + ' pcs');
                $('#kvCalEvQtyRow').show();
            } else {
                $('#kvCalEvQtyRow').hide();
            }
            $('#kvCalEvPrint').attr('href', ev.url_print || '#');
            $('#kvCalEvOpen').attr('href', ev.url_main || '#');
            $('#kvCalEventModal').modal('show');
        } catch (e) {}
    });
});
</script>
</body>
</html>
