<?php defined('BASEPATH') or exit('No direct script access allowed');
$staffName = function_exists('get_staff_full_name') ? trim((string) get_staff_full_name(get_staff_user_id())) : 'Admin';
$staffParts = preg_split('/\s+/', $staffName ?: 'KV');
$staffInit = strtoupper(substr($staffParts[0] ?? 'K', 0, 1) . substr($staffParts[1] ?? ($staffParts[0] ?? 'V'), 0, 1));

// Compute 7-day SVG sparkline coordinates (safely bounded between y=32 and y=72)
$days7 = $ayasa['seven_days'] ?? [];
$maxDay = 1.0;
$hasMove7 = false;
foreach ($days7 as $d7) {
    if ((float) $d7['total'] > $maxDay) $maxDay = (float) $d7['total'];
    if ((float) $d7['total'] > 0) $hasMove7 = true;
}
$svgPts = [];
foreach ($days7 as $idx => $d7) {
    $x = 22 + $idx * 52.5;
    $y = $hasMove7 ? round(70 - (((float) $d7['total'] / $maxDay) * 38), 1) : 54;
    $svgPts[] = ['x' => $x, 'y' => $y, 'day' => $d7['day'], 'today' => !empty($d7['today']), 'val' => (float) $d7['total']];
}
$polyStr = implode(' ', array_map(function ($p) { return $p['x'] . ',' . $p['y']; }, $svgPts));

$maxFlow = max(1.0, (float) $ayasa['income'], (float) $ayasa['expense'], abs((float) $ayasa['profit']));
$incPct = $ayasa['income'] > 0 ? min(100, (int) round(($ayasa['income'] / $maxFlow) * 100)) : 0;
$expPct = $ayasa['expense'] > 0 ? min(100, (int) round(($ayasa['expense'] / $maxFlow) * 100)) : 0;
$profPct = $ayasa['profit'] > 0 ? min(100, (int) round(($ayasa['profit'] / $maxFlow) * 100)) : 0;
?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <!-- Ayasa-Style Welcome + Period Selector Bar -->
        <div class="ay-top-strip">
            <div class="ay-welcome-box">
                <span class="ay-avatar-circle" aria-hidden="true"><?php echo html_escape($staffInit); ?></span>
                <div>
                    <h1 class="ay-hello-title">Halo, <?php echo html_escape($staffName); ?></h1>
                    <p class="ay-hello-sub">Semoga harimu produktif hari ini! Berjalan lancar di PHP <?php echo PHP_VERSION; ?>.</p>
                </div>
            </div>

            <form method="get" action="<?php echo admin_url('kv_suite'); ?>" class="ay-period-form" aria-label="Pilih periode laporan">
                <div class="ay-period-pill">
                    <i class="fa fa-calendar text-muted" aria-hidden="true"></i>
                    <label for="ay_scope_sel" class="sr-only">Rentang waktu</label>
                    <select id="ay_scope_sel" name="scope" onchange="this.form.submit()">
                        <option value="month" <?php echo ($ayasa['scope'] === 'month') ? 'selected' : ''; ?>>Bulan</option>
                        <option value="year" <?php echo ($ayasa['scope'] === 'year') ? 'selected' : ''; ?>>Tahun</option>
                        <option value="all" <?php echo ($ayasa['scope'] === 'all') ? 'selected' : ''; ?>>Semua</option>
                    </select>
                    <span class="ay-period-sep" aria-hidden="true"></span>
                    <label for="ay_ym_sel" class="sr-only">Pilih bulan</label>
                    <select id="ay_ym_sel" name="ym" onchange="this.form.submit()" style="color:var(--ay-blue-text)!important;">
                        <?php foreach ($ayasa['month_options'] as $mo): ?>
                            <option value="<?php echo html_escape($mo['value']); ?>" <?php echo ($ayasa['ym'] === $mo['value']) ? 'selected' : ''; ?>><?php echo html_escape($mo['label']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <a href="<?php echo admin_url('kv_suite/export_bank_csv?from=' . urlencode($ayasa['start_date']) . '&to=' . urlencode($ayasa['end_date'])); ?>" class="btn btn-default btn-sm kv-hide-mobile">
                    <i class="fa-solid fa-file-csv" aria-hidden="true"></i> Export CSV
                </a>
                <a href="<?php echo admin_url('kv_suite/backup_now'); ?>" class="btn btn-default btn-sm kv-hide-mobile">
                    <i class="fa-solid fa-cloud-arrow-down" aria-hidden="true"></i> Backup DB
                </a>
            </form>
        </div>

        <!-- Ayasa 2-Column Main Grid (68% Left Primary + 32% Right Rail) -->
        <?php
        $uaSpks  = $urgent_alerts['urgent_spks'] ?? [];
        $uaInvs  = $urgent_alerts['overdue_invs'] ?? [];
        $uaStock = $urgent_alerts['low_stock'] ?? [];
        $uaTotal = count($uaSpks) + count($uaInvs) + count($uaStock);
        if ($uaTotal > 0):
        ?>
        <section class="kv-act-panel mbot15" aria-label="Pengingat Prioritas Operasional">
            <div class="kv-act-head">
                <div class="kv-act-head-left">
                    <span class="kv-act-badge-ic" aria-hidden="true"><i class="fa-solid fa-bell"></i></span>
                    <div>
                        <h4 class="kv-act-title">Pengingat Prioritas Hari Ini <span class="kv-act-count"><?php echo $uaTotal; ?> Perhatian</span></h4>
                        <p class="kv-act-sub">SPK mendekati H-1 deadline, tagihan piutang/DP jatuh tempo, dan bahan baku menipis.</p>
                    </div>
                </div>
                <div style="display:flex;gap:6px;flex-wrap:wrap;">
                    <a href="<?php echo admin_url('kv_suite/kv_ops/profit_loss'); ?>" class="btn btn-default btn-xs"><i class="fa-solid fa-chart-line"></i> Laba Rugi</a>
                    <a href="<?php echo admin_url('kv_suite/kv_ops/inventory'); ?>" class="btn btn-default btn-xs"><i class="fa-solid fa-warehouse"></i> Stok Bahan</a>
                    <a href="<?php echo admin_url('kv_suite/kv_ops/performance'); ?>" class="btn btn-default btn-xs"><i class="fa-solid fa-trophy"></i> Performa</a>
                </div>
            </div>
            <div class="kv-act-list">
                <?php foreach (array_slice($uaSpks, 0, 3) as $usp): ?>
                <div class="kv-act-item">
                    <div>
                        <span class="label label-danger mright5">Deadline SPK</span>
                        <strong><?php echo html_escape($usp['spk_number']); ?></strong> &bull; <?php echo html_escape($usp['title']); ?>
                        <small class="text-muted mleft5">(Target: <?php echo date('d/m/Y', strtotime($usp['deadline_date'])); ?>)</small>
                    </div>
                    <a href="<?php echo admin_url('kv_suite/production'); ?>" class="btn btn-warning btn-xs"><i class="fa-solid fa-gears"></i> Buka Board</a>
                </div>
                <?php endforeach; ?>
                <?php foreach (array_slice($uaInvs, 0, 3) as $uinv):
                    $uRem = max(0, (float) $uinv['total'] - (float) $uinv['paid_amount']);
                    $uWa  = function_exists('kv_format_wa_phone') ? kv_format_wa_phone($uinv['client_phone'] ?? '') : '';
                    $uInvNo = format_invoice_number($uinv['id']);
                    $uWaTxt = rawurlencode('Halo ' . ($uinv['client_name'] ?: 'Bapak/Ibu') . ', kami mengingatkan tagihan invoice ' . $uInvNo . ' sebesar ' . kv_rupiah($uRem) . ' telah mendekati/melewati jatuh tempo. Terima kasih.');
                ?>
                <div class="kv-act-item">
                    <div>
                        <span class="label label-warning mright5">Jatuh Tempo</span>
                        <strong><?php echo html_escape($uInvNo); ?></strong> &bull; <?php echo html_escape($uinv['client_name'] ?: '-'); ?>
                        <small class="text-danger bold mleft5">Sisa <?php echo kv_rupiah($uRem); ?></small>
                    </div>
                    <div style="display:flex;gap:6px;">
                        <?php if ($uWa !== ''): ?>
                            <a href="https://wa.me/<?php echo html_escape($uWa); ?>?text=<?php echo $uWaTxt; ?>" target="_blank" class="btn btn-success btn-xs"><i class="fa-brands fa-whatsapp"></i> Tagih WA</a>
                        <?php endif; ?>
                        <a href="<?php echo admin_url('invoices/list_invoices/' . (int) $uinv['id']); ?>" class="btn btn-default btn-xs">Lihat</a>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php foreach (array_slice($uaStock, 0, 2) as $ust): ?>
                <div class="kv-act-item">
                    <div>
                        <span class="label label-info mright5">Stok Menipis</span>
                        <strong><?php echo html_escape($ust['name']); ?></strong>
                        <small class="text-danger bold mleft5">Sisa <?php echo (float) $ust['current_stock'] . ' ' . html_escape($ust['unit']); ?></small>
                    </div>
                    <a href="<?php echo admin_url('kv_suite/kv_ops/inventory'); ?>" class="btn btn-primary btn-xs"><i class="fa-solid fa-warehouse"></i> Restock</a>
                </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <div class="ay-grid">
            <!-- LEFT PRIMARY COLUMN -->
            <div class="ay-col-primary">
                <!-- 1. Hero Balance & 3-Metric Composite Card -->
                <section class="ay-card ay-balance-composite" aria-label="Ringkasan Keuangan Periode">
                    <div class="ay-hero">
                        <div class="ay-hero-top">
                            <div>
                                <div class="ay-hero-label">
                                    <span>Kas Masuk (<?php echo html_escape($ayasa['period_label']); ?>)</span>
                                    <button type="button" class="ay-eye-btn" id="kvAyEyeBtn" aria-label="Sembunyikan atau tampilkan nominal" aria-pressed="false">
                                        <i class="fa fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>
                                <h2 class="ay-hero-val kv-maskable" data-raw="<?php echo html_escape(kv_rupiah($ayasa['income'])); ?>"><?php echo kv_rupiah($ayasa['income']); ?></h2>
                                <div class="ay-hero-pill">
                                    <?php if ($ayasa['delta_pct'] !== null): ?>
                                        <span><?php echo ($ayasa['delta_pct'] >= 0 ? '&uarr; +' : '&darr; ') . $ayasa['delta_pct']; ?>% dibanding periode lalu</span>
                                    <?php else: ?>
                                        <span>Total profit bersih: <?php echo kv_rupiah($ayasa['profit']); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="ay-hero-wallet" aria-hidden="true">
                                <i class="fa fa-credit-card"></i>
                            </div>
                        </div>
                    </div>

                    <div class="ay-summary-strip">
                        <div class="ay-metric-card ay-m-inc">
                            <span class="ay-m-ic" aria-hidden="true"><i class="fa fa-arrow-down"></i></span>
                            <div class="ay-m-lbl">Pemasukan</div>
                            <div class="ay-m-val kv-maskable" data-raw="<?php echo html_escape(kv_rupiah($ayasa['income'])); ?>"><?php echo kv_rupiah($ayasa['income']); ?></div>
                            <div class="ay-track"><div class="ay-fill" style="width:<?php echo $incPct; ?>%"></div></div>
                            <div class="ay-m-foot"><?php echo $ayasa['income'] > 0 ? 'Pembayaran tercatat' : 'Belum ada pemasukan'; ?></div>
                        </div>

                        <div class="ay-metric-card ay-m-exp">
                            <span class="ay-m-ic" aria-hidden="true"><i class="fa fa-arrow-up"></i></span>
                            <div class="ay-m-lbl">Biaya / HPP</div>
                            <div class="ay-m-val kv-maskable" data-raw="<?php echo html_escape(kv_rupiah($ayasa['expense'])); ?>"><?php echo kv_rupiah($ayasa['expense']); ?></div>
                            <div class="ay-track"><div class="ay-fill" style="width:<?php echo $expPct; ?>%"></div></div>
                            <div class="ay-m-foot"><?php echo $ayasa['expense'] > 0 ? 'Pengeluaran workshop' : 'Belum ada biaya HPP'; ?></div>
                        </div>

                        <div class="ay-metric-card ay-m-sav">
                            <span class="ay-m-ic" aria-hidden="true"><i class="fa fa-briefcase"></i></span>
                            <div class="ay-m-lbl">Profit Bersih</div>
                            <div class="ay-m-val kv-maskable" data-raw="<?php echo html_escape(kv_rupiah($ayasa['profit'])); ?>"><?php echo kv_rupiah($ayasa['profit']); ?></div>
                            <div class="ay-track"><div class="ay-fill" style="width:<?php echo $profPct; ?>%"></div></div>
                            <div class="ay-m-foot"><?php echo html_escape($ayasa['period_label']); ?></div>
                        </div>
                    </div>
                </section>

                <!-- 2. Mid-Row 2-Column Split (Kondisi Hari Ini + Statistik 7 Hari Terakhir) -->
                <div class="ay-mid-row">
                    <!-- Kondisi Hari Ini -->
                    <section class="ay-card" aria-label="Kondisi Hari Ini">
                        <div class="ay-card-head">
                            <div style="display:flex;align-items:center;gap:10px;">
                                <span class="ay-soft-ic" aria-hidden="true"><i class="fa fa-home"></i></span>
                                <span class="ay-eyebrow">KONDISI HARI INI</span>
                            </div>
                            <button type="button" class="ay-pill-outline" data-toggle="modal" data-target="#kvExpenseModal">
                                Catat HPP <i class="fa fa-pie-chart" aria-hidden="true"></i>
                            </button>
                        </div>

                        <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:10px;margin:16px 0 14px;">
                            <div>
                                <div class="kv-maskable" data-raw="<?php echo html_escape(kv_rupiah($ayasa['today_pay_total'])); ?>" style="font-size:24px;font-weight:700;line-height:1.1;"><?php echo kv_rupiah($ayasa['today_pay_total']); ?></div>
                                <div style="font-size:12px;font-weight:600;color:var(--ay-amber);margin-top:4px;">masuk hari ini</div>
                            </div>
                            <span class="ay-navy-pill"><i class="fa fa-file-text-o" aria-hidden="true"></i> <?php echo (int) $ayasa['today_pay_cnt']; ?> transaksi</span>
                        </div>

                        <div class="ay-inset-row">
                            <div class="ay-inset-tile ay-inset-peach">
                                <div class="ay-eyebrow">PIUTANG / DP (<?php echo (int) $summary['receivable_count']; ?>)</div>
                                <div class="ay-inset-val kv-maskable" data-raw="<?php echo html_escape(kv_rupiah($summary['receivable_amount'])); ?>"><?php echo kv_rupiah($summary['receivable_amount']); ?></div>
                            </div>
                            <div class="ay-inset-tile ay-inset-blue">
                                <div class="ay-eyebrow ay-eyebrow-blue">SPK PRODUKSI</div>
                                <div class="ay-inset-val"><?php echo (int) $summary['prod_active']; ?> aktif</div>
                            </div>
                        </div>

                        <div style="display:flex;justify-content:space-between;font-size:11.5px;color:var(--ay-muted);margin-bottom:5px;">
                            <span>Rasio pelunasan periode</span>
                            <strong style="color:var(--ay-blue-text);"><?php echo $ayasa['collection_pct']; ?>%</strong>
                        </div>
                        <div class="ay-track" style="height:7px;margin-bottom:12px;"><div class="ay-fill" style="width:<?php echo (int) round($ayasa['collection_pct']); ?>%"></div></div>

                        <div id="kvHowBox" hidden style="background:var(--ay-surface);border-radius:12px;padding:10px 12px;font-size:12px;color:var(--ay-ink-soft);margin-bottom:10px;">
                            Rasio pelunasan membandingkan total pembayaran masuk terhadap total nilai invoice non-batal pada periode terpilih.
                        </div>

                        <div style="display:flex;align-items:center;justify-content:space-between;">
                            <button type="button" id="kvHowToggle" class="btn btn-default btn-xs" aria-expanded="false" aria-controls="kvHowBox">
                                Cara hitung <i class="fa fa-angle-down" aria-hidden="true"></i>
                            </button>
                            <a href="<?php echo admin_url('kv_suite/whatsapp'); ?>" style="font-size:12.5px;font-weight:700;color:var(--ay-blue-text);">Tagih piutang &rarr;</a>
                        </div>
                    </section>

                    <!-- Statistik 7 Hari Terakhir -->
                    <section class="ay-card" aria-label="Statistik 7 Hari Terakhir">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;">
                            <div>
                                <div class="ay-eyebrow">STATISTIK</div>
                                <h3 class="ay-h3">7 Hari Terakhir</h3>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-size:11px;color:var(--ay-muted);">Kas masuk 7 hari</div>
                                <div class="kv-maskable" data-raw="<?php echo html_escape(kv_rupiah($ayasa['week_total'])); ?>" style="font-size:14px;font-weight:700;"><?php echo kv_rupiah($ayasa['week_total']); ?></div>
                            </div>
                        </div>

                        <div class="ay-chart-box">
                            <div style="font-size:11px;color:var(--ay-muted);margin-bottom:4px;"><?php echo $hasMove7 ? 'Pergerakan pembayaran harian' : 'Belum ada transaksi 7 hari terakhir'; ?></div>
                            <svg viewBox="0 0 360 112" width="360" height="112" style="width:100%;height:auto;display:block;" role="img" aria-label="Grafik pembayaran 7 hari terakhir">
                                <polyline fill="none" stroke="#1f78d1" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" points="<?php echo html_escape($polyStr); ?>" />
                                <?php foreach ($svgPts as $pt): ?>
                                    <?php if ($pt['today']): ?>
                                        <text x="<?php echo $pt['x']; ?>" y="<?php echo ($pt['y'] - 14); ?>" text-anchor="middle" font-size="10.5" font-weight="700" fill="#1d4f91">Hari ini</text>
                                        <circle cx="<?php echo $pt['x']; ?>" cy="<?php echo $pt['y']; ?>" r="7.5" fill="#ffffff" stroke="#1f78d1" stroke-width="2.5" />
                                        <circle cx="<?php echo $pt['x']; ?>" cy="<?php echo $pt['y']; ?>" r="3.2" fill="#1f78d1" />
                                    <?php else: ?>
                                        <circle cx="<?php echo $pt['x']; ?>" cy="<?php echo $pt['y']; ?>" r="4.5" fill="#cbd5e1" stroke="#ffffff" stroke-width="2" />
                                    <?php endif; ?>
                                    <text x="<?php echo $pt['x']; ?>" y="102" text-anchor="middle" font-size="11" font-weight="<?php echo $pt['today'] ? '700' : '600'; ?>" fill="<?php echo $pt['today'] ? '#1d4f91' : '#64748b'; ?>"><?php echo html_escape($pt['day']); ?></text>
                                <?php endforeach; ?>
                            </svg>
                        </div>

                        <a href="<?php echo admin_url('reports/sales'); ?>" class="ay-soft-cta">Buka Laporan Penjualan &rarr;</a>
                    </section>
                </div>

                <!-- 3. Saldo Masuk per Rekening (Ayasa Saldo Saat Ini) -->
                <section aria-label="Mutasi Rekening" data-kv-detail-card="1">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                        <h3 class="ay-h3">Mutasi Rekening (<?php echo html_escape($ayasa['period_label']); ?>)</h3>
                        <a href="<?php echo admin_url('payments'); ?>" style="font-size:12.5px;font-weight:700;color:var(--ay-blue-text);">Semua pembayaran</a>
                    </div>
                    <div class="ay-accounts-row">
                        <?php if (empty($ayasa['banks'])): ?>
                            <div class="ay-acc-card" style="grid-column:1/-1;min-height:84px;justify-content:center;align-items:center;color:var(--ay-muted);">
                                Belum ada pembayaran masuk pada periode <?php echo html_escape($ayasa['period_label']); ?>.
                            </div>
                        <?php else: foreach (array_slice($ayasa['banks'], 0, 3) as $bk): ?>
                            <div class="ay-acc-card">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <span class="ay-acc-ic" aria-hidden="true"><i class="fa fa-university"></i></span>
                                    <div>
                                        <div style="font-size:12.5px;font-weight:700;color:var(--ay-blue-text);"><?php echo html_escape($bk['mode_name']); ?></div>
                                        <div style="font-size:11px;color:var(--ay-muted);"><?php echo (int) $bk['tx_count']; ?> transaksi</div>
                                    </div>
                                </div>
                                <div style="display:flex;align-items:flex-end;justify-content:space-between;">
                                    <strong class="kv-maskable" data-raw="<?php echo html_escape(kv_rupiah($bk['total_amount'])); ?>" style="font-size:15.5px;"><?php echo kv_rupiah($bk['total_amount']); ?></strong>
                                    <span class="ay-acc-watermark" aria-hidden="true"><span></span><span></span><span></span></span>
                                </div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </section>

                <!-- 4. Perencanaan: Produksi SPK & Follow-up Prospek (Ayasa Agenda & Catatan) -->
                <section class="ay-card" aria-label="Produksi SPK dan Follow-up Prospek" data-kv-detail-card="1">
                    <div class="ay-card-head">
                        <div>
                            <div class="ay-eyebrow ay-eyebrow-blue">PERENCANAAN</div>
                            <h3 class="ay-h3">Produksi SPK &amp; Follow-up</h3>
                        </div>
                        <a href="<?php echo admin_url('kv_suite/production'); ?>" class="btn btn-default btn-xs">Lihat semua</a>
                    </div>

                    <div class="ay-segmented" role="tablist">
                        <button type="button" class="ay-seg-btn is-active" data-kv-plan="spk" role="tab" aria-selected="true">Produksi SPK (<?php echo count($ayasa['active_spk']); ?>)</button>
                        <button type="button" class="ay-seg-btn" data-kv-plan="fu" role="tab" aria-selected="false">Follow-up (<?php echo count($ayasa['active_followups']); ?>)</button>
                    </div>

                    <div id="kvPlanSpk">
                        <?php if (empty($ayasa['active_spk'])): ?>
                            <a href="<?php echo admin_url('kv_suite/production'); ?>" style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;min-height:84px;border:1.5px dashed var(--ay-border-strong);border-radius:16px;text-decoration:none;color:var(--ay-ink);font-weight:700;font-size:13px;">
                                <i class="fa fa-plus-circle" aria-hidden="true"></i>
                                <span>Belum ada SPK aktif. Klik untuk buat SPK dari Invoice.</span>
                            </a>
                        <?php else: foreach ($ayasa['active_spk'] as $spk): ?>
                            <div class="ay-tx-row">
                                <div>
                                    <strong style="font-size:13px;"><?php echo html_escape($spk['spk_number'] . ' - ' . $spk['title']); ?></strong>
                                    <div style="font-size:11px;color:var(--ay-muted);"><?php echo html_escape($spk['client_name'] ?: 'Umum'); ?> | Deadline: <?php echo !empty($spk['deadline_date']) ? date('d/m/Y', strtotime($spk['deadline_date'])) : '-'; ?></div>
                                </div>
                                <a href="<?php echo admin_url('kv_suite/print_spk/' . $spk['id']); ?>" target="_blank" class="btn btn-default btn-xs">Cetak SPK</a>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>

                    <div id="kvPlanFu" hidden>
                        <?php if (empty($ayasa['active_followups'])): ?>
                            <a href="<?php echo admin_url('kv_suite/quotations'); ?>" style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;min-height:84px;border:1.5px dashed var(--ay-border-strong);border-radius:16px;text-decoration:none;color:var(--ay-ink);font-weight:700;font-size:13px;">
                                <i class="fa fa-plus-circle" aria-hidden="true"></i>
                                <span>Belum ada jadwal follow-up prospek. Klik untuk catat.</span>
                            </a>
                        <?php else: foreach ($ayasa['active_followups'] as $fu): ?>
                            <div class="ay-tx-row">
                                <div>
                                    <strong style="font-size:13px;"><?php echo html_escape($fu['prospect_name']); ?></strong>
                                    <div style="font-size:11px;color:var(--ay-muted);"><?php echo html_escape($fu['product_interest'] ?: '-'); ?> | Jadwal: <?php echo !empty($fu['next_followup_date']) ? date('d/m/Y', strtotime($fu['next_followup_date'])) : '-'; ?></div>
                                </div>
                                <a href="<?php echo admin_url('kv_suite/quotations'); ?>" class="btn btn-primary btn-xs">Buka</a>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </section>

                <!-- 5. WhatsApp & Retensi Card (Ayasa AYA AI Navy-Border Card) -->
                <section class="ay-card ay-aya-card" aria-label="WhatsApp dan Retensi Pelanggan" data-kv-detail-card="1">
                    <div style="display:flex;align-items:center;gap:14px;margin-bottom:14px;">
                        <span class="ay-acc-ic" style="width:48px;height:48px;font-size:20px;background:#0d7a5f;" aria-hidden="true"><i class="fa fa-whatsapp"></i></span>
                        <div>
                            <div class="ay-eyebrow ay-eyebrow-blue">WHATSAPP &amp; RETENSI</div>
                            <h3 class="ay-h3">Tagih Piutang &amp; Sapa Repeat Order</h3>
                            <p style="margin:4px 0 0;font-size:12.5px;color:var(--ay-ink-soft);">
                                Ada <strong><?php echo (int) $summary['receivable_count']; ?> invoice</strong> belum lunas dan <strong><?php echo count($dormant_clients); ?> pelanggan repeat order</strong> yang sudah &gt;<?php echo (int) $inactive_days; ?> hari belum memesan lagi.
                            </p>
                        </div>
                    </div>
                    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px;">
                        <a href="<?php echo admin_url('kv_suite/whatsapp'); ?>" class="btn btn-primary"><i class="fa fa-whatsapp" aria-hidden="true"></i> Buka WhatsApp Center</a>
                        <button type="button" id="kvShowFullRadar" class="btn btn-default"><i class="fa fa-bar-chart" aria-hidden="true"></i> Lihat Radar &amp; Grafik Lengkap</button>
                    </div>
                </section>
            </div>

            <!-- RIGHT SECONDARY RAIL -->
            <div class="ay-col-rail">
                <!-- 1. Mode Tampilan -->
                <section class="ay-card" style="padding:14px 16px;" aria-label="Mode Tampilan">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span class="ay-eyebrow">MODE TAMPILAN</span>
                        <span id="kvViewModeLabel" style="font-size:11.5px;font-weight:700;color:var(--ay-blue-text);">Tampilan Ringkas</span>
                    </div>
                    <div class="ay-segmented" style="margin:10px 0 0;" role="tablist">
                        <button type="button" class="ay-seg-btn is-active" data-kv-view="ringkas" role="tab" aria-selected="true">Ringkas</button>
                        <button type="button" class="ay-seg-btn" data-kv-view="lengkap" role="tab" aria-selected="false">Lengkap</button>
                    </div>
                </section>

                <!-- 2. Transaksi Terbaru (Ayasa Riwayat Terakhir) -->
                <section aria-label="Pembayaran Terbaru">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                        <h3 class="ay-h3">Riwayat Terakhir</h3>
                        <a href="<?php echo admin_url('payments'); ?>" style="font-size:12px;font-weight:700;padding:5px 12px;border-radius:999px;background:var(--ay-blue-soft);color:var(--ay-blue-text);text-decoration:none;">Lihat Semua</a>
                    </div>
                    <div class="ay-card">
                        <?php if (empty($ayasa['recent_payments'])): ?>
                            <div style="text-align:center;padding:24px 10px;">
                                <div style="font-weight:700;margin-bottom:6px;">Belum ada pembayaran tercatat</div>
                                <a href="<?php echo admin_url('invoices/invoice'); ?>" class="btn btn-primary btn-sm">+ Buat Invoice</a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($ayasa['recent_payments'] as $rp): ?>
                                <div class="ay-tx-row">
                                    <div style="min-width:0;">
                                        <a href="<?php echo admin_url('invoices/list_invoices/' . $rp['invoiceid']); ?>" style="font-size:13px;font-weight:700;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--ay-ink);">
                                            <?php echo html_escape($rp['client_name'] ?: $rp['inv_number']); ?>
                                        </a>
                                        <div style="font-size:11px;color:var(--ay-muted);"><?php echo html_escape($rp['inv_number'] . ' | ' . $rp['mode_name'] . ' | ' . date('d/m/Y', strtotime($rp['date']))); ?></div>
                                    </div>
                                    <strong class="kv-maskable" data-raw="+<?php echo html_escape(kv_rupiah($rp['amount'])); ?>" style="font-size:12.5px;color:#059669;white-space:nowrap;">+<?php echo kv_rupiah($rp['amount']); ?></strong>
                                </div>
                            <?php endforeach; ?>
                            <div class="text-center mtop10">
                                <a href="<?php echo admin_url('invoices/invoice'); ?>" class="btn btn-primary btn-sm" style="border-radius:999px!important;padding:8px 20px;">+ Buat Invoice Baru</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- 3. Aksi Cepat -->
                <section class="ay-card" aria-label="Aksi Cepat">
                    <h3 class="ay-h3">Aksi Cepat</h3>
                    <p style="font-size:11.5px;color:var(--ay-muted);margin:3px 0 0;">Akses yang paling sering dipakai tim.</p>
                    <div class="ay-quick-grid">
                        <a href="<?php echo admin_url('invoices/invoice'); ?>" class="ay-quick-tile ay-tile-blue">
                            <span class="ay-tile-ic" aria-hidden="true"><i class="fa-solid fa-file-invoice"></i></span>
                            <span class="ay-tile-text"><strong>Buat Invoice</strong><small>Tagihan baru</small></span>
                        </a>
                        <button type="button" class="ay-quick-tile ay-tile-peach" data-toggle="modal" data-target="#kvExpenseModal" style="border-style:solid;text-align:left;">
                            <span class="ay-tile-ic" aria-hidden="true"><i class="fa-solid fa-wallet"></i></span>
                            <span class="ay-tile-text"><strong>Catat HPP</strong><small>Biaya bahan</small></span>
                        </button>
                        <a href="<?php echo admin_url('kv_suite/production'); ?>" class="ay-quick-tile ay-tile-blue">
                            <span class="ay-tile-ic" aria-hidden="true"><i class="fa-solid fa-gears"></i></span>
                            <span class="ay-tile-text"><strong>Board SPK</strong><small>Tracking produksi</small></span>
                        </a>
                        <a href="<?php echo admin_url('kv_suite/shipping'); ?>" class="ay-quick-tile ay-tile-peach">
                            <span class="ay-tile-ic" aria-hidden="true"><i class="fa-solid fa-truck-fast"></i></span>
                            <span class="ay-tile-text"><strong>Pengiriman</strong><small>Resi &amp; label A6</small></span>
                        </a>
                        <a href="<?php echo admin_url('kv_suite/payroll'); ?>" class="ay-quick-tile ay-tile-blue">
                            <span class="ay-tile-ic" aria-hidden="true"><i class="fa-solid fa-money-check-dollar"></i></span>
                            <span class="ay-tile-text"><strong>Gaji Karyawan</strong><small>Slip &amp; kasbon</small></span>
                        </a>
                        <a href="<?php echo admin_url('kv_suite/catalog'); ?>" class="ay-quick-tile ay-tile-peach">
                            <span class="ay-tile-ic" aria-hidden="true"><i class="fa-solid fa-boxes-stacked"></i></span>
                            <span class="ay-tile-text"><strong>Katalog Grosir</strong><small>Harga bertingkat</small></span>
                        </a>
                    </div>
                </section>

                <!-- 4. Progres Pelunasan (Ayasa Dana Darurat Soft-Blue Card) -->
                <section class="ay-emergency-card" aria-label="Progres Pelunasan" data-kv-detail-card="1">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:10px;">
                        <div style="display:flex;align-items:center;gap:10px;">
                            <span class="ay-acc-ic" aria-hidden="true"><i class="fa fa-shield"></i></span>
                            <div>
                                <div style="font-size:14px;font-weight:700;">Progres Pelunasan</div>
                                <div style="font-size:11px;color:var(--ay-muted);">Kas masuk dibanding tagihan</div>
                            </div>
                        </div>
                        <strong style="color:var(--ay-blue-text);"><?php echo $ayasa['collection_pct']; ?>%</strong>
                    </div>
                    <div class="kv-maskable" data-raw="<?php echo html_escape(kv_rupiah($ayasa['income'])); ?>" style="font-size:21px;font-weight:700;margin-bottom:8px;"><?php echo kv_rupiah($ayasa['income']); ?></div>
                    <div style="height:8px;border-radius:999px;background:var(--ay-card);overflow:hidden;margin-bottom:8px;">
                        <div style="height:100%;border-radius:999px;background:var(--ay-navy);width:<?php echo (int) round($ayasa['collection_pct']); ?>%;"></div>
                    </div>
                    <div style="font-size:11.5px;color:var(--ay-muted);">Total tagihan periode ini: <strong class="kv-maskable" data-raw="<?php echo html_escape(kv_rupiah($ayasa['invoiced_total'])); ?>"><?php echo kv_rupiah($ayasa['invoiced_total']); ?></strong></div>
                </section>
            </div>
        </div>

        <!-- DETAILED ANALYTICS SECTION (Revealed in Mode Lengkap) -->
        <div id="kvFullAnalyticsSection" class="mtop20" hidden>
            <div class="row">
                <div class="col-md-7">
                    <div class="panel_s">
                        <div class="panel-body">
                            <h3 class="ay-h3">Tren Omzet vs HPP vs Profit Bersih (12 Bulan)</h3>
                            <hr class="hr-panel-heading" />
                            <canvas id="kvProfitChart" height="125"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-md-5">
                    <div class="panel_s">
                        <div class="panel-body">
                            <h3 class="ay-h3">Top Produk Terlaris</h3>
                            <hr class="hr-panel-heading" />
                            <div class="table-responsive">
                                <table class="table table-striped table-condensed">
                                    <thead><tr><th>Produk</th><th class="text-right">Qty</th><th class="text-right">Omzet</th></tr></thead>
                                    <tbody>
                                        <?php foreach (array_slice($top_products, 0, 8) as $tp): ?>
                                        <tr>
                                            <td><strong><?php echo html_escape($tp['product_name']); ?></strong></td>
                                            <td class="text-right"><?php echo number_format((float) $tp['total_qty'], 0, ',', '.'); ?></td>
                                            <td class="text-right bold"><?php echo kv_rupiah($tp['total_revenue']); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel_s">
                <div class="panel-body">
                    <div class="clearfix">
                        <h3 class="ay-h3 pull-left">Radar Repeat Order (Tidak Order &gt;<?php echo (int) $inactive_days; ?> Hari)</h3>
                        <form method="get" class="form-inline pull-right">
                            <input type="hidden" name="scope" value="<?php echo html_escape($ayasa['scope']); ?>" />
                            <input type="hidden" name="ym" value="<?php echo html_escape($ayasa['ym']); ?>" />
                            <select name="inactive_days" class="form-control input-sm" onchange="this.form.submit()">
                                <option value="60" <?php echo $inactive_days === 60 ? 'selected' : ''; ?>>&gt; 60 Hari</option>
                                <option value="90" <?php echo $inactive_days === 90 ? 'selected' : ''; ?>>&gt; 90 Hari</option>
                                <option value="180" <?php echo $inactive_days === 180 ? 'selected' : ''; ?>>&gt; 180 Hari</option>
                            </select>
                        </form>
                    </div>
                    <hr class="hr-panel-heading" />
                    <div class="table-responsive">
                        <table class="table table-striped table-condensed">
                            <thead><tr><th>Klien</th><th class="text-center">Order</th><th class="text-right">Total Belanja</th><th>Order Terakhir</th><th class="text-center">Sapa WA</th></tr></thead>
                            <tbody>
                                <?php foreach ($dormant_clients as $dc):
                                    $msg = kv_render_template($retention_tpl['body'] ?? '', [
                                        'nama_klien' => $dc['company'],
                                        'pengirim'   => $settings['wa_sender_name'] ?? 'Karya Veteran',
                                    ]);
                                ?>
                                <tr>
                                    <td><a href="<?php echo admin_url('clients/client/' . $dc['userid']); ?>" class="bold"><?php echo html_escape($dc['company']); ?></a></td>
                                    <td class="text-center"><span class="label label-info"><?php echo (int) $dc['order_count']; ?>x</span></td>
                                    <td class="text-right bold"><?php echo kv_rupiah($dc['lifetime_value']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($dc['last_order_date'])); ?> <small class="text-danger">(<?php echo (int) $dc['days_inactive']; ?> hari lalu)</small></td>
                                    <td class="text-center">
                                        <?php if (!empty($dc['phonenumber'])): ?>
                                        <button type="button" class="btn btn-success btn-xs kv-ana-wa-btn"
                                            data-phone="<?php echo html_escape($dc['phonenumber']); ?>"
                                            data-client-id="<?php echo (int) $dc['userid']; ?>"
                                            data-category="retention_followup"
                                            data-message="<?php echo html_escape($msg); ?>">
                                            <i class="fa fa-whatsapp" aria-hidden="true"></i> Sapa
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Catat HPP / Pengeluaran -->
<div class="modal fade" id="kvExpenseModal" tabindex="-1" role="dialog" aria-labelledby="kvExpenseTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/add_expense')); ?>
            <div class="modal-header">
                <h4 class="modal-title" id="kvExpenseTitle">Catat Pengeluaran / HPP</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="kv_exp_cat">Kategori Biaya *</label>
                    <select id="kv_exp_cat" name="category" class="form-control" required>
                        <?php foreach ($expense_categories as $ec): ?>
                            <option value="<?php echo (int) $ec['id']; ?>"><?php echo html_escape($ec['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_exp_name">Nama Pengeluaran *</label>
                            <input id="kv_exp_name" type="text" name="expense_name" class="form-control" placeholder="Contoh: Beli akrilik 10mm" required />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_exp_vendor">Vendor / Supplier</label>
                            <input id="kv_exp_vendor" type="text" name="vendor" class="form-control" placeholder="Contoh: Toko Sumber Jaya" />
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_exp_amt">Nominal (Rp) *</label>
                            <input id="kv_exp_amt" type="number" name="amount" class="form-control" min="1" step="1" required />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_exp_date">Tanggal Transaksi</label>
                            <input id="kv_exp_date" type="date" name="date" class="form-control" value="<?php echo date('Y-m-d'); ?>" />
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_exp_mode">Metode Bayar / Rekening</label>
                            <select id="kv_exp_mode" name="paymentmode" class="form-control">
                                <option value="">Pilih rekening</option>
                                <?php foreach ($payment_modes as $pm): ?>
                                    <option value="<?php echo (int) $pm['id']; ?>"><?php echo html_escape($pm['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="kv_exp_ref">No. Referensi / No. Nota</label>
                            <input id="kv_exp_ref" type="text" name="reference_no" class="form-control" placeholder="Contoh: NOTA-001 / TRF-BCA" />
                        </div>
                    </div>
                </div>
                <div class="form-group no-mbot">
                    <label for="kv_exp_note">Catatan / Keterangan Tambahan</label>
                    <textarea id="kv_exp_note" name="note" rows="2" class="form-control" placeholder="Rincian barang, nama supplier, atau nomor invoice terkait"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Pengeluaran</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
$(function() {
    var masked = false;
    $('#kvAyEyeBtn').on('click', function() {
        masked = !masked;
        $(this).attr('aria-pressed', masked ? 'true' : 'false');
        $('.kv-maskable').each(function() {
            $(this).text(masked ? 'Rp ••••••' : $(this).data('raw'));
        });
    });

    $('#kvHowToggle').on('click', function() {
        var box = document.getElementById('kvHowBox');
        var open = box.hidden;
        box.hidden = !open;
        $(this).attr('aria-expanded', open ? 'true' : 'false');
    });

    $('[data-kv-plan]').on('click', function() {
        var tab = $(this).data('kv-plan');
        $('[data-kv-plan]').removeClass('is-active').attr('aria-selected', 'false');
        $(this).addClass('is-active').attr('aria-selected', 'true');
        document.getElementById('kvPlanSpk').hidden = (tab !== 'spk');
        document.getElementById('kvPlanFu').hidden = (tab !== 'fu');
    });

    var chartBuilt = false;
    var kvProfitChartInst = null;
    function getChartColors() {
        var dark = document.documentElement.classList.contains('kv-dark');
        return {
            tick: dark ? '#cbd5e1' : '#475569',
            grid: dark ? 'rgba(255,255,255,0.08)' : 'rgba(15,23,42,0.06)',
            rev: dark ? '#3b82f6' : '#071a3f',
            exp: dark ? '#f2bd7f' : '#d99045',
            prof: dark ? '#10b981' : '#1f4f95'
        };
    }
    function setViewMode(mode, persist) {
        var isFull = (mode === 'lengkap');
        $('[data-kv-view]').removeClass('is-active').attr('aria-selected', 'false');
        $('[data-kv-view="' + (isFull ? 'lengkap' : 'ringkas') + '"]').addClass('is-active').attr('aria-selected', 'true');
        var lbl = document.getElementById('kvViewModeLabel');
        if (lbl) lbl.textContent = isFull ? 'Tampilan Lengkap' : 'Tampilan Ringkas';
        document.querySelectorAll('[data-kv-detail-card="1"]').forEach(function(el) {
            el.hidden = !isFull;
        });
        var sec = document.getElementById('kvFullAnalyticsSection');
        if (sec) sec.hidden = !isFull;
        if (persist !== false) {
            try { localStorage.setItem('kv_view_mode', isFull ? 'lengkap' : 'ringkas'); } catch (e) {}
        }
        if (isFull && !chartBuilt && typeof Chart !== 'undefined' && document.getElementById('kvProfitChart')) {
            chartBuilt = true;
            var series = <?php echo json_encode($monthly_series); ?>;
            var cc = getChartColors();
            kvProfitChartInst = new Chart(document.getElementById('kvProfitChart').getContext('2d'), {
                type: 'bar',
                data: {
                    labels: series.map(function(s) { return s.label; }),
                    datasets: [
                        { label: 'Omzet', data: series.map(function(s) { return s.revenue; }), backgroundColor: cc.rev },
                        { label: 'Biaya / HPP', data: series.map(function(s) { return s.expenses; }), backgroundColor: cc.exp },
                        { label: 'Profit Bersih', type: 'line', data: series.map(function(s) { return s.profit; }), borderColor: cc.prof, fill: false, borderWidth: 2 }
                    ]
                },
                options: {
                    responsive: true,
                    legend: { labels: { fontColor: cc.tick } },
                    scales: {
                        xAxes: [{ ticks: { fontColor: cc.tick }, gridLines: { color: cc.grid } }],
                        yAxes: [{ ticks: { fontColor: cc.tick, beginAtZero: true, callback: function(v) { return 'Rp ' + (v / 1000000).toFixed(1) + 'jt'; } }, gridLines: { color: cc.grid } }]
                    }
                }
            });
        } else if (isFull && kvProfitChartInst) {
            kvProfitChartInst.resize();
            kvProfitChartInst.update();
        }
    }

    // Restore saved Ringkas / Lengkap preference cleanly on load
    var savedView = 'ringkas';
    try {
        var stored = localStorage.getItem('kv_view_mode');
        if (stored === 'lengkap' || stored === 'ringkas') savedView = stored;
    } catch (e) {}
    setViewMode(savedView, false);

    window.addEventListener('kv-theme-changed', function() {
        if (!kvProfitChartInst) return;
        var cc = getChartColors();
        kvProfitChartInst.data.datasets[0].backgroundColor = cc.rev;
        kvProfitChartInst.data.datasets[1].backgroundColor = cc.exp;
        kvProfitChartInst.data.datasets[2].borderColor = cc.prof;
        kvProfitChartInst.options.legend.labels.fontColor = cc.tick;
        kvProfitChartInst.options.scales.xAxes[0].ticks.fontColor = cc.tick;
        kvProfitChartInst.options.scales.xAxes[0].gridLines.color = cc.grid;
        kvProfitChartInst.options.scales.yAxes[0].ticks.fontColor = cc.tick;
        kvProfitChartInst.options.scales.yAxes[0].gridLines.color = cc.grid;
        kvProfitChartInst.update();
    });

    $('[data-kv-view]').on('click', function() {
        setViewMode($(this).data('kv-view'));
    });

    $('#kvShowFullRadar').on('click', function() {
        setViewMode('lengkap');
        $('html, body').animate({ scrollTop: $('#kvFullAnalyticsSection').offset().top - 20 }, 300);
    });

    $(document).on('click', '.kv-ana-wa-btn', function() {
        var btn = $(this);
        btn.prop('disabled', true);
        $.post(admin_url + 'kv_suite/send_wa', {
            phone: btn.data('phone'),
            message: btn.data('message'),
            category: btn.data('category'),
            client_id: btn.data('client-id')
        }, function(resp) {
            btn.prop('disabled', false);
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (data.success && data.mode === 'wa_me' && data.wa_url) {
                window.open(data.wa_url, '_blank');
            }
            alert_float(data.success ? 'success' : 'warning', data.message || 'Diproses');
        });
    });
});
</script>
</body>
</html>
