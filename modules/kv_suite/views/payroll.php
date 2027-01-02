<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div class="kv-page-head">
                            <div class="kv-page-head-info">
                                <h4 class="no-margin bold"><i class="fa-solid fa-money-check-dollar text-primary" aria-hidden="true"></i> Manajemen Gaji Karyawan, Slip Gaji &amp; Kasbon</h4>
                                <p class="text-muted mtop5 no-margin">Kelola gaji pokok, tunjangan, lembur, bonus produksi, kasbon, cetak slip gaji, kirim ringkasan via WhatsApp, dan sinkronkan otomatis ke Biaya &amp; HPP.</p>
                            </div>
                            <div class="kv-page-head-actions kv-pay-actions">
                                <form method="get" action="<?php echo admin_url('kv_suite/payroll'); ?>" class="kv-pay-period-form">
                                    <input type="hidden" name="tab" value="<?php echo html_escape($active_tab); ?>" />
                                    <select name="cycle" class="form-control kv-filter-select" onchange="this.form.submit()" aria-label="Pilih siklus gaji">
                                        <option value="" <?php echo ($pay_cycle === '') ? 'selected' : ''; ?>>Semua Siklus</option>
                                        <option value="monthly" <?php echo ($pay_cycle === 'monthly') ? 'selected' : ''; ?>>Gaji Bulanan</option>
                                        <option value="weekly" <?php echo ($pay_cycle === 'weekly') ? 'selected' : ''; ?>>Gaji Mingguan</option>
                                    </select>
                                    <select name="period" class="form-control kv-filter-select" onchange="this.form.submit()" aria-label="Pilih periode gaji">
                                        <option value="all" <?php echo ($period_ym === 'all') ? 'selected' : ''; ?>>Semua Periode</option>
                                        <?php foreach ($period_options as $ymKey => $ymLabel): ?>
                                            <option value="<?php echo html_escape($ymKey); ?>" <?php echo ($period_ym === $ymKey) ? 'selected' : ''; ?>><?php echo html_escape($ymLabel . ' (' . $ymKey . ')'); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                                <?php if (has_permission('kv_payroll', '', 'create')): ?>
                                    <button type="button" id="kvOpenGenModalBtn" class="btn btn-info btn-sm" data-toggle="modal" data-target="#kvPayGenModal">
                                        <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> <span>Generate Massal</span>
                                    </button>
                                    <button type="button" id="kvAddSlipBtn" class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-plus" aria-hidden="true"></i> <span>Buat Slip Gaji</span>
                                    </button>
                                <?php endif; ?>
                                <a href="<?php echo admin_url('kv_suite/export_payroll_csv?period=' . urlencode($period_ym) . '&cycle=' . urlencode($pay_cycle)); ?>" class="btn btn-default btn-sm kv-hide-mobile">
                                    <i class="fa-solid fa-file-csv" aria-hidden="true"></i> <span>Export CSV</span>
                                </a>
                            </div>
                        </div>

                        <hr class="hr-panel-heading" />

                        <!-- KPI Summary Cards -->
                        <div class="kv-pay-kpi-grid">
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-solid fa-sack-dollar"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Total Gaji Bersih (<?php echo html_escape($period_ym === 'all' ? 'Semua' : $period_ym); ?>)</div>
                                    <div class="kv-pay-kpi-val"><?php echo kv_rupiah($summary['total_net']); ?></div>
                                    <div class="kv-pay-kpi-sub"><?php echo (int) $summary['slip_count']; ?> slip tercatat | <?php echo (int) $summary['active_employees']; ?> karyawan aktif</div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic is-green" aria-hidden="true"><i class="fa-solid fa-circle-check"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Sudah Dibayar</div>
                                    <div class="kv-pay-kpi-val"><?php echo kv_rupiah($summary['paid_total']); ?></div>
                                    <div class="kv-pay-kpi-sub"><?php echo (int) $summary['paid_count']; ?> slip berstatus Dibayar</div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic is-amber" aria-hidden="true"><i class="fa-solid fa-hourglass-half"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Belum Dibayar</div>
                                    <div class="kv-pay-kpi-val"><?php echo kv_rupiah($summary['unpaid_total']); ?></div>
                                    <div class="kv-pay-kpi-sub"><?php echo (int) $summary['unpaid_count']; ?> slip menunggu pembayaran</div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic is-red" aria-hidden="true"><i class="fa-solid fa-hand-holding-dollar"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Sisa Kasbon Aktif</div>
                                    <div class="kv-pay-kpi-val"><?php echo kv_rupiah($summary['advance_remaining']); ?></div>
                                    <div class="kv-pay-kpi-sub"><?php echo (int) $summary['advance_count']; ?> pinjaman belum lunas</div>
                                </div>
                            </div>
                        </div>

                        <!-- Navigation Tabs -->
                        <ul class="nav nav-tabs kv-pay-tabs mbot15" role="tablist">
                            <li role="presentation" class="<?php echo $active_tab === 'slips' ? 'active' : ''; ?>">
                                <a href="#tab-pay-slips" aria-controls="tab-pay-slips" role="tab" data-toggle="tab">
                                    <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i> Slip Gaji Periode (<?php echo count($slips); ?>)
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo $active_tab === 'employees' ? 'active' : ''; ?>">
                                <a href="#tab-pay-employees" aria-controls="tab-pay-employees" role="tab" data-toggle="tab">
                                    <i class="fa-solid fa-id-badge" aria-hidden="true"></i> Master Karyawan &amp; Gaji (<?php echo count($employees); ?>)
                                </a>
                            </li>
                            <li role="presentation" class="<?php echo $active_tab === 'advances' ? 'active' : ''; ?>">
                                <a href="#tab-pay-advances" aria-controls="tab-pay-advances" role="tab" data-toggle="tab">
                                    <i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i> Kasbon &amp; Pinjaman (<?php echo count($advances); ?>)
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content">
                            <!-- TAB 1: SLIP GAJI PERIODE -->
                            <div role="tabpanel" class="tab-pane <?php echo $active_tab === 'slips' ? 'active' : ''; ?>" id="tab-pay-slips">
                                <div class="kv-filter-toolbar mbot15">
                                    <div class="kv-live-search-bar">
                                        <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                                        <input type="search" id="kvPaySlipSearch" class="form-control" placeholder="Cari no. slip, nama karyawan, jabatan, atau divisi..." autocomplete="off" />
                                        <button type="button" id="kvPaySlipSearchClear" class="kv-ls-btn" aria-label="Bersihkan pencarian slip" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                    </div>
                                    <select id="kvPaySlipStatusFilter" class="form-control kv-filter-select" aria-label="Filter status slip gaji">
                                        <option value="">Semua Status</option>
                                        <?php foreach ($statuses as $sk => $sm): ?>
                                            <option value="<?php echo html_escape($sk); ?>"><?php echo html_escape($sm['label']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span id="kvPaySlipMeta" class="kv-search-meta"><?php echo count($slips); ?> slip gaji</span>
                                </div>

                                <!-- Bulk Action Toolbar (Edit Massal, Cetak Massal, Hapus Massal) -->
                                <div id="kvPayBulkBar" style="display:none;margin-bottom:12px;padding:10px 14px;border-radius:12px;background:var(--ay-blue-soft,#eff6ff);border:1.5px solid var(--ay-blue-border,#bfdbfe);align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                                    <div style="font-size:13px;font-weight:700;color:var(--ay-blue-text,#1e3a8a);">
                                        <i class="fa-solid fa-square-check" aria-hidden="true"></i> <span id="kvPayBulkCount">0</span> slip gaji dipilih
                                    </div>
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <?php if (has_permission('kv_payroll', '', 'edit')): ?>
                                        <button type="button" id="kvPayBulkEditBtn" class="btn btn-warning btn-xs"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Massal</button>
                                        <?php endif; ?>
                                        <button type="button" id="kvPayBulkPrintBtn" class="btn btn-primary btn-xs"><i class="fa-solid fa-print" aria-hidden="true"></i> Cetak Massal</button>
                                        <?php if (has_permission('kv_payroll', '', 'delete')): ?>
                                        <button type="button" id="kvPayBulkDeleteBtn" class="btn btn-danger btn-xs"><i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Massal</button>
                                        <?php endif; ?>
                                        <button type="button" id="kvPayBulkClearBtn" class="btn btn-default btn-xs">Batal</button>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th class="text-center" width="34"><input type="checkbox" id="kvPaySelectAll" aria-label="Pilih semua slip gaji" /></th>
                                                <th>No. Slip &amp; Periode</th>
                                                <th>Karyawan &amp; Jabatan</th>
                                                <th>Kehadiran &amp; Lembur</th>
                                                <th class="text-right">Pendapatan</th>
                                                <th class="text-right">Potongan</th>
                                                <th class="text-right">Gaji Bersih (THP)</th>
                                                <th>Status</th>
                                                <th class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="kvPaySlipTbody">
                                            <?php if (empty($slips)): ?>
                                                <tr class="kv-empty-row"><td colspan="9" class="text-center text-muted">Belum ada slip gaji untuk periode ini. Klik "Generate Massal" atau "Buat Slip Gaji" untuk memulai.</td></tr>
                                            <?php else: foreach ($slips as $sl):
                                                $st = $statuses[$sl['status']] ?? ['label' => $sl['status'], 'class' => 'label-default'];
                                                $slipLinkUrl = admin_url('kv_suite/print_payroll_slip/' . (int) $sl['id']);
                                                $empAdvRem = 0.0;
                                                foreach ($employees as $empRow) {
                                                    if ((int) $empRow['id'] === (int) $sl['employee_id']) {
                                                        $empAdvRem = (float) ($empRow['active_advance'] ?? 0);
                                                        break;
                                                    }
                                                }
                                                $waText = "Halo " . $sl['full_name'] . ",\n\nBerikut ringkasan Slip Gaji Anda periode *" . ($sl['period_label'] ?: $sl['period_ym']) . "* (" . $sl['slip_number'] . "):\n"
                                                    . "• Gaji Pokok: " . kv_rupiah($sl['base_salary']) . "\n"
                                                    . "• Tunjangan & Bonus: " . kv_rupiah((float)$sl['allowance_position'] + (float)$sl['allowance_transport'] + (float)$sl['allowance_meal'] + (float)$sl['bonus_production'] + (float)$sl['other_allowance']) . "\n"
                                                    . "• Uang Lembur (" . (float)$sl['overtime_hours'] . " jam): " . kv_rupiah($sl['overtime_pay']) . "\n"
                                                    . "• Total Potongan: " . kv_rupiah($sl['total_deductions']) . "\n"
                                                    . "• *Gaji Bersih (Take Home Pay): " . kv_rupiah($sl['net_salary']) . "*\n"
                                                    . ($empAdvRem > 0 ? ("• Sisa Kasbon Aktif: " . kv_rupiah($empAdvRem) . "\n") : "")
                                                    . "• Status: " . $st['label'] . (!empty($sl['paid_at']) ? (' (' . date('d/m/Y', strtotime($sl['paid_at'])) . ')') : '') . "\n\n"
                                                    . "Link Cetak / PDF Slip Gaji:\n" . $slipLinkUrl . "\n\n"
                                                    . "Terima kasih atas kerja kerasnya - " . ($settings['wa_sender_name'] ?? 'Karya Veteran');
                                            ?>
                                            <tr class="kv-pay-slip-row" data-id="<?php echo (int) $sl['id']; ?>">
                                                <td class="text-center" style="vertical-align:middle;">
                                                    <input type="checkbox" class="kv-pay-slip-cb" value="<?php echo (int) $sl['id']; ?>" aria-label="Pilih slip <?php echo html_escape($sl['slip_number']); ?>" />
                                                </td>
                                                <td>
                                                    <strong><?php echo html_escape($sl['slip_number']); ?></strong>
                                                    <span class="label <?php echo (($sl['pay_cycle'] ?? 'monthly') === 'weekly') ? 'label-warning' : 'label-info'; ?>" style="margin-left:4px;">
                                                        <?php echo (($sl['pay_cycle'] ?? 'monthly') === 'weekly') ? 'Mingguan' : 'Bulanan'; ?>
                                                    </span><br/>
                                                    <small class="text-muted">
                                                        <?php echo html_escape(!empty($sl['period_label']) ? $sl['period_label'] : ('Periode: ' . $sl['period_ym'])); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <strong><?php echo html_escape($sl['full_name']); ?></strong><br/>
                                                    <small class="text-muted"><?php echo html_escape(($sl['position'] ?: '-') . ($sl['department'] ? ' | ' . $sl['department'] : '')); ?></small>
                                                    <?php if (!empty($sl['bank_name']) || !empty($sl['bank_account'])): ?>
                                                        <br/><small class="text-muted"><i class="fa-solid fa-building-columns" aria-hidden="true"></i> <?php echo html_escape(trim($sl['bank_name'] . ' ' . $sl['bank_account'])); ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span>Hadir: <strong><?php echo (int) $sl['work_days']; ?>h</strong></span>
                                                    <?php if ((int) $sl['absent_days'] > 0): ?> | <span class="text-danger">Alfa: <?php echo (int) $sl['absent_days']; ?>h</span><?php endif; ?>
                                                    <br/><small class="text-muted">Lembur: <?php echo rtrim(rtrim(number_format((float)$sl['overtime_hours'], 2, '.', ''), '0'), '.'); ?> jam (<?php echo kv_rupiah($sl['overtime_pay']); ?>)</small>
                                                </td>
                                                <td class="text-right"><?php echo kv_rupiah($sl['gross_salary']); ?></td>
                                                <td class="text-right text-danger"><?php echo (float)$sl['total_deductions'] > 0 ? ('-' . kv_rupiah($sl['total_deductions'])) : 'Rp 0'; ?></td>
                                                <td class="text-right"><strong style="color:var(--ay-success);"><?php echo kv_rupiah($sl['net_salary']); ?></strong></td>
                                                <td>
                                                    <span class="label <?php echo $st['class']; ?>"><?php echo html_escape($st['label']); ?></span>
                                                    <?php if (!empty($sl['paid_at'])): ?><br/><small class="text-muted"><?php echo date('d/m/Y', strtotime($sl['paid_at'])); ?></small><?php endif; ?>
                                                    <?php if (!empty($sl['expense_id'])): ?><br/><small class="text-success"><i class="fa-solid fa-link" aria-hidden="true"></i> Tercatat di HPP</small><?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <div class="kv-row-actions">
                                                        <?php if (has_permission('kv_payroll', '', 'edit')): ?>
                                                        <button type="button" class="btn btn-warning btn-xs kv-slip-edit-btn" data-slip="<?php echo html_escape(json_encode($sl)); ?>" title="Edit Slip Gaji">
                                                            <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                                                        </button>
                                                        <?php if ($sl['status'] !== 'paid'): ?>
                                                        <button type="button" class="btn btn-success btn-xs kv-slip-pay-btn"
                                                            data-id="<?php echo (int) $sl['id']; ?>"
                                                            data-name="<?php echo html_escape($sl['full_name']); ?>"
                                                            data-net="<?php echo html_escape(kv_rupiah($sl['net_salary'])); ?>"
                                                            data-bank="<?php echo html_escape(trim(($sl['bank_name'] ?? '') . ' ' . ($sl['bank_account'] ?? ''))); ?>"
                                                            title="Bayar Gaji">
                                                            <i class="fa-solid fa-check" aria-hidden="true"></i> Bayar
                                                        </button>
                                                        <?php endif; ?>
                                                        <?php endif; ?>
                                                        <a href="<?php echo admin_url('kv_suite/print_payroll_slip/' . $sl['id']); ?>" target="_blank" class="btn btn-default btn-xs" title="Cetak Slip Gaji">
                                                            <i class="fa-solid fa-print" aria-hidden="true"></i> Cetak Slip
                                                        </a>
                                                        <?php if (!empty($sl['phone'])): ?>
                                                        <button type="button" class="btn btn-info btn-xs kv-pay-wa-btn"
                                                            data-phone="<?php echo html_escape($sl['phone']); ?>"
                                                            data-message="<?php echo html_escape($waText); ?>"
                                                            data-pdf-url="<?php echo html_escape($slipLinkUrl); ?>"
                                                            title="Kirim Slip &amp; Link via WhatsApp">
                                                            <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> WA
                                                        </button>
                                                        <?php endif; ?>
                                                        <?php if (has_permission('kv_payroll', '', 'delete')): ?>
                                                        <a href="<?php echo admin_url('kv_suite/delete_payroll_slip/' . $sl['id'] . '?period=' . urlencode($period_ym)); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Hapus slip gaji ini?');" title="Hapus Slip">
                                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                        </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- TAB 2: MASTER KARYAWAN & KOMPONEN GAJI -->
                            <div role="tabpanel" class="tab-pane <?php echo $active_tab === 'employees' ? 'active' : ''; ?>" id="tab-pay-employees">
                                <div class="kv-filter-toolbar mbot15">
                                    <div class="kv-live-search-bar">
                                        <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                                        <input type="search" id="kvPayEmpSearch" class="form-control" placeholder="Cari kode, nama karyawan, jabatan, divisi, atau bank..." autocomplete="off" />
                                        <button type="button" id="kvPayEmpSearchClear" class="kv-ls-btn" aria-label="Bersihkan pencarian karyawan" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                    </div>
                                    <?php if (has_permission('kv_payroll', '', 'create')): ?>
                                    <button type="button" id="kvAddEmpBtn" class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i> Tambah Karyawan
                                    </button>
                                    <?php endif; ?>
                                    <span id="kvPayEmpMeta" class="kv-search-meta"><?php echo count($employees); ?> karyawan</span>
                                </div>

                                <!-- Bulk Action Toolbar: Master Karyawan -->
                                <div id="kvEmpBulkBar" style="display:none;margin-bottom:12px;padding:10px 14px;border-radius:12px;background:var(--ay-blue-soft,#eff6ff);border:1.5px solid var(--ay-blue-border,#bfdbfe);align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                                    <div style="font-size:13px;font-weight:700;color:var(--ay-blue-text,#1e3a8a);">
                                        <i class="fa-solid fa-square-check" aria-hidden="true"></i> <span id="kvEmpBulkCount">0</span> karyawan dipilih
                                    </div>
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <?php if (has_permission('kv_payroll', '', 'edit')): ?>
                                        <button type="button" id="kvEmpBulkEditBtn" class="btn btn-warning btn-xs"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Massal</button>
                                        <?php endif; ?>
                                        <button type="button" id="kvEmpBulkPrintBtn" class="btn btn-primary btn-xs"><i class="fa-solid fa-print" aria-hidden="true"></i> Cetak Massal</button>
                                        <?php if (has_permission('kv_payroll', '', 'delete')): ?>
                                        <button type="button" id="kvEmpBulkDeleteBtn" class="btn btn-danger btn-xs"><i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Massal</button>
                                        <?php endif; ?>
                                        <button type="button" id="kvEmpBulkClearBtn" class="btn btn-default btn-xs">Batal</button>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th class="text-center" width="34"><input type="checkbox" id="kvEmpSelectAll" aria-label="Pilih semua karyawan" /></th>
                                                <th>Kode &amp; Nama</th>
                                                <th>Jabatan &amp; Divisi</th>
                                                <th class="text-right">Gaji Pokok</th>
                                                <th class="text-right">Total Tunjangan</th>
                                                <th class="text-right">Lembur / Jam</th>
                                                <th>Rekening &amp; WA</th>
                                                <th class="text-right">Sisa Kasbon</th>
                                                <th>Status</th>
                                                <th class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="kvPayEmpTbody">
                                            <?php if (empty($employees)): ?>
                                                <tr><td colspan="10" class="text-center text-muted">Belum ada data master karyawan. Klik "Tambah Karyawan" untuk mendaftarkan.</td></tr>
                                            <?php else: foreach ($employees as $em):
                                                $tunjTotal = (float)$em['allowance_position'] + (float)$em['allowance_transport'] + (float)$em['allowance_meal'];
                                            ?>
                                            <tr class="kv-pay-emp-row" data-id="<?php echo (int) $em['id']; ?>">
                                                <td class="text-center" style="vertical-align:middle;">
                                                    <input type="checkbox" class="kv-pay-emp-cb" value="<?php echo (int) $em['id']; ?>" aria-label="Pilih karyawan <?php echo html_escape($em['full_name']); ?>" />
                                                </td>
                                                <td>
                                                    <strong><?php echo html_escape($em['full_name']); ?></strong><br/>
                                                    <code><?php echo html_escape($em['employee_code']); ?></code>
                                                </td>
                                                <td>
                                                    <?php echo html_escape($em['position'] ?: '-'); ?><br/>
                                                    <small class="text-muted"><?php echo html_escape(($em['department'] ?: '-') . ' | ' . ($salary_types[$em['salary_type']] ?? $em['salary_type'])); ?></small>
                                                </td>
                                                <td class="text-right bold"><?php echo kv_rupiah($em['base_salary']); ?></td>
                                                <td class="text-right"><?php echo kv_rupiah($tunjTotal); ?></td>
                                                <td class="text-right"><?php echo kv_rupiah($em['overtime_rate']); ?></td>
                                                <td>
                                                    <?php if (!empty($em['bank_name']) || !empty($em['bank_account'])): ?>
                                                        <strong><?php echo html_escape($em['bank_name'] ?: '-'); ?></strong> <?php echo html_escape($em['bank_account']); ?><br/>
                                                    <?php endif; ?>
                                                    <small class="text-muted"><i class="fa-solid fa-phone" aria-hidden="true"></i> <?php echo html_escape($em['phone'] ?: '-'); ?></small>
                                                </td>
                                                <td class="text-right <?php echo (float)$em['active_advance'] > 0 ? 'text-danger bold' : 'text-muted'; ?>"><?php echo kv_rupiah($em['active_advance']); ?></td>
                                                <td>
                                                    <span class="label <?php echo !empty($em['is_active']) ? 'label-success' : 'label-default'; ?>"><?php echo !empty($em['is_active']) ? 'Aktif' : 'Nonaktif'; ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="kv-row-actions">
                                                        <?php if (has_permission('kv_payroll', '', 'edit')): ?>
                                                        <button type="button" class="btn btn-warning btn-xs kv-emp-edit-btn" data-emp="<?php echo html_escape(json_encode($em)); ?>">
                                                            <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                                                        </button>
                                                        <?php endif; ?>
                                                        <?php if (has_permission('kv_payroll', '', 'delete')): ?>
                                                        <a href="<?php echo admin_url('kv_suite/delete_payroll_employee/' . $em['id']); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Hapus atau nonaktifkan karyawan ini?');">
                                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                        </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- TAB 3: KASBON & PINJAMAN KARYAWAN -->
                            <div role="tabpanel" class="tab-pane <?php echo $active_tab === 'advances' ? 'active' : ''; ?>" id="tab-pay-advances">
                                <div class="kv-filter-toolbar mbot15">
                                    <div class="kv-live-search-bar">
                                        <i class="fa-solid fa-magnifying-glass kv-ls-ic" aria-hidden="true"></i>
                                        <input type="search" id="kvPayAdvSearch" class="form-control" placeholder="Cari nama karyawan, keperluan kasbon, atau catatan..." autocomplete="off" />
                                        <button type="button" id="kvPayAdvSearchClear" class="kv-ls-btn" aria-label="Bersihkan pencarian kasbon" style="display:none;"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                    </div>
                                    <select id="kvPayAdvStatusFilter" class="form-control kv-filter-select" aria-label="Filter status kasbon">
                                        <option value="">Semua Status</option>
                                        <option value="active">Belum Lunas</option>
                                        <option value="settled">Lunas</option>
                                    </select>
                                    <?php if (has_permission('kv_payroll', '', 'create')): ?>
                                    <button type="button" id="kvAddAdvBtn" class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-plus" aria-hidden="true"></i> Catat Kasbon Baru
                                    </button>
                                    <?php endif; ?>
                                    <span id="kvPayAdvMeta" class="kv-search-meta"><?php echo count($advances); ?> data kasbon</span>
                                </div>

                                <!-- Bulk Action Toolbar: Kasbon & Pinjaman -->
                                <div id="kvAdvBulkBar" style="display:none;margin-bottom:12px;padding:10px 14px;border-radius:12px;background:var(--ay-blue-soft,#eff6ff);border:1.5px solid var(--ay-blue-border,#bfdbfe);align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
                                    <div style="font-size:13px;font-weight:700;color:var(--ay-blue-text,#1e3a8a);">
                                        <i class="fa-solid fa-square-check" aria-hidden="true"></i> <span id="kvAdvBulkCount">0</span> data kasbon dipilih
                                    </div>
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <?php if (has_permission('kv_payroll', '', 'edit')): ?>
                                        <button type="button" id="kvAdvBulkEditBtn" class="btn btn-warning btn-xs"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edit Massal</button>
                                        <?php endif; ?>
                                        <button type="button" id="kvAdvBulkPrintBtn" class="btn btn-primary btn-xs"><i class="fa-solid fa-print" aria-hidden="true"></i> Cetak Massal</button>
                                        <?php if (has_permission('kv_payroll', '', 'delete')): ?>
                                        <button type="button" id="kvAdvBulkDeleteBtn" class="btn btn-danger btn-xs"><i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Massal</button>
                                        <?php endif; ?>
                                        <button type="button" id="kvAdvBulkClearBtn" class="btn btn-default btn-xs">Batal</button>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-striped table-bordered">
                                        <thead>
                                            <tr>
                                                <th class="text-center" width="34"><input type="checkbox" id="kvAdvSelectAll" aria-label="Pilih semua kasbon" /></th>
                                                <th>Tanggal</th>
                                                <th>Karyawan</th>
                                                <th>Keperluan / Catatan</th>
                                                <th class="text-right">Total Pinjaman</th>
                                                <th class="text-right">Sudah Dibayar</th>
                                                <th class="text-right">Sisa Kasbon</th>
                                                <th>Status</th>
                                                <th class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody id="kvPayAdvTbody">
                                            <?php if (empty($advances)): ?>
                                                <tr><td colspan="9" class="text-center text-muted">Belum ada catatan kasbon atau pinjaman karyawan.</td></tr>
                                            <?php else: foreach ($advances as $ad): ?>
                                            <tr class="kv-pay-adv-row" data-id="<?php echo (int) $ad['id']; ?>">
                                                <td class="text-center" style="vertical-align:middle;">
                                                    <input type="checkbox" class="kv-pay-adv-cb" value="<?php echo (int) $ad['id']; ?>" aria-label="Pilih kasbon <?php echo html_escape($ad['full_name']); ?>" />
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($ad['advance_date'])); ?></td>
                                                <td>
                                                    <strong><?php echo html_escape($ad['full_name']); ?></strong><br/>
                                                    <small class="text-muted"><?php echo html_escape($ad['employee_code'] . ($ad['position'] ? ' | ' . $ad['position'] : '')); ?></small>
                                                </td>
                                                <td>
                                                    <?php echo html_escape($ad['reason'] ?: '-'); ?>
                                                    <?php if (!empty($ad['notes'])): ?><br/><small class="text-muted"><?php echo html_escape($ad['notes']); ?></small><?php endif; ?>
                                                </td>
                                                <td class="text-right bold"><?php echo kv_rupiah($ad['amount']); ?></td>
                                                <td class="text-right text-success"><?php echo kv_rupiah($ad['paid_amount']); ?></td>
                                                <td class="text-right <?php echo (float)$ad['remaining_amount'] > 0 ? 'text-danger bold' : 'text-muted'; ?>"><?php echo kv_rupiah($ad['remaining_amount']); ?></td>
                                                <td>
                                                    <span class="label <?php echo $ad['status'] === 'settled' ? 'label-success' : 'label-warning'; ?>"><?php echo $ad['status'] === 'settled' ? 'Lunas' : 'Aktif / Cicil'; ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="kv-row-actions">
                                                        <?php if (has_permission('kv_payroll', '', 'edit')): ?>
                                                        <?php if ($ad['status'] !== 'settled'): ?>
                                                        <button type="button" class="btn btn-success btn-xs kv-adv-settle-btn"
                                                            data-id="<?php echo (int) $ad['id']; ?>"
                                                            data-name="<?php echo html_escape($ad['full_name']); ?>"
                                                            data-rem="<?php echo (float) $ad['remaining_amount']; ?>">
                                                            <i class="fa-solid fa-coins" aria-hidden="true"></i> Cicil / Lunas
                                                        </button>
                                                        <?php endif; ?>
                                                        <button type="button" class="btn btn-warning btn-xs kv-adv-edit-btn" data-adv="<?php echo html_escape(json_encode($ad)); ?>">
                                                            <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                                                        </button>
                                                        <?php endif; ?>
                                                        <?php if (has_permission('kv_payroll', '', 'delete')): ?>
                                                        <a href="<?php echo admin_url('kv_suite/delete_payroll_advance/' . $ad['id']); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Hapus catatan kasbon ini?');">
                                                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                                        </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL 1: TAMBAH / EDIT SLIP GAJI DENGAN KALKULATOR LIVE -->
<div class="modal fade" id="kvPaySlipModal" tabindex="-1" role="dialog" aria-labelledby="kvPaySlipModalTitle">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/save_payroll_slip'), ['id' => 'kvPaySlipForm', 'class' => 'dirty-ignore']); ?>
            <input type="hidden" name="id" id="ps_id" value="" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvPaySlipModalTitle"><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i> Buat Slip Gaji Karyawan</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ps_employee_id">Karyawan *</label>
                            <select name="employee_id" id="ps_employee_id" class="form-control" required>
                                <option value="">-- Pilih Karyawan --</option>
                                <?php foreach ($employees as $em): ?>
                                    <option value="<?php echo (int) $em['id']; ?>" data-emp="<?php echo html_escape(json_encode($em)); ?>">
                                        <?php echo html_escape($em['employee_code'] . ' - ' . $em['full_name'] . ($em['position'] ? ' (' . $em['position'] . ')' : '')); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small id="ps_adv_hint" class="text-danger" style="display:none;"></small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="ps_pay_cycle">Siklus Gaji *</label>
                            <select name="pay_cycle" id="ps_pay_cycle" class="form-control">
                                <option value="monthly">Bulanan</option>
                                <option value="weekly">Mingguan</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="ps_period_ym">Periode (Bulan) *</label>
                            <input type="month" name="period_ym" id="ps_period_ym" class="form-control" value="<?php echo html_escape($period_ym === 'all' ? date('Y-m') : $period_ym); ?>" required />
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="form-group">
                            <label for="ps_status">Status</label>
                            <select name="status" id="ps_status" class="form-control">
                                <?php foreach ($statuses as $sk => $sm): ?>
                                    <option value="<?php echo html_escape($sk); ?>"><?php echo html_escape($sm['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row" id="ps_weekly_row" style="display:none;">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ps_week_no">Minggu Ke-</label>
                            <select name="week_no" id="ps_week_no" class="form-control">
                                <option value="1">Minggu 1 (Tgl 1 - 7)</option>
                                <option value="2">Minggu 2 (Tgl 8 - 14)</option>
                                <option value="3">Minggu 3 (Tgl 15 - 21)</option>
                                <option value="4">Minggu 4 (Tgl 22 - 28)</option>
                                <option value="5">Minggu 5 (Tgl 29 - Akhir Bulan)</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ps_period_start">Tanggal Awal Minggu</label>
                            <input type="date" name="period_start" id="ps_period_start" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="ps_period_end">Tanggal Akhir Minggu</label>
                            <input type="date" name="period_end" id="ps_period_end" class="form-control" />
                        </div>
                    </div>
                </div>

                <h5 class="bold mtop5 mbot10"><i class="fa-solid fa-calendar-check text-primary" aria-hidden="true"></i> Rekap Kehadiran &amp; Lembur</h5>
                <div class="row">
                    <div class="col-xs-6 col-md-2"><div class="form-group"><label for="ps_work_days">Hari Hadir</label><input type="number" name="work_days" id="ps_work_days" class="form-control ps-calc" value="26" min="0" max="31" /></div></div>
                    <div class="col-xs-6 col-md-2"><div class="form-group"><label for="ps_sick_days">Sakit</label><input type="number" name="sick_days" id="ps_sick_days" class="form-control" value="0" min="0" /></div></div>
                    <div class="col-xs-6 col-md-2"><div class="form-group"><label for="ps_leave_days">Izin / Cuti</label><input type="number" name="leave_days" id="ps_leave_days" class="form-control" value="0" min="0" /></div></div>
                    <div class="col-xs-6 col-md-2"><div class="form-group"><label for="ps_absent_days">Alfa</label><input type="number" name="absent_days" id="ps_absent_days" class="form-control" value="0" min="0" /></div></div>
                    <div class="col-xs-6 col-md-2"><div class="form-group"><label for="ps_ot_hours">Jam Lembur</label><input type="number" step="0.5" name="overtime_hours" id="ps_ot_hours" class="form-control ps-ot" value="0" min="0" /></div></div>
                    <div class="col-xs-6 col-md-2"><div class="form-group"><label for="ps_ot_rate">Tarif/Jam</label><input type="number" name="overtime_rate" id="ps_ot_rate" class="form-control ps-ot" value="0" min="0" /></div></div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <h5 class="bold mtop5 mbot10 text-success"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i> Komponen Pendapatan (Rp)</h5>
                        <div class="form-group"><label for="ps_base_salary">Gaji Pokok</label><input type="number" name="base_salary" id="ps_base_salary" class="form-control ps-calc" value="0" min="0" /></div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label for="ps_allow_pos">Tunj. Jabatan</label><input type="number" name="allowance_position" id="ps_allow_pos" class="form-control ps-calc" value="0" min="0" /></div></div>
                            <div class="col-xs-6"><div class="form-group"><label for="ps_allow_trans">Tunj. Transport</label><input type="number" name="allowance_transport" id="ps_allow_trans" class="form-control ps-calc" value="0" min="0" /></div></div>
                        </div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label for="ps_allow_meal">Tunj. Makan</label><input type="number" name="allowance_meal" id="ps_allow_meal" class="form-control ps-calc" value="0" min="0" /></div></div>
                            <div class="col-xs-6"><div class="form-group"><label for="ps_ot_pay">Uang Lembur</label><input type="number" name="overtime_pay" id="ps_ot_pay" class="form-control ps-calc" value="0" min="0" /></div></div>
                        </div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label for="ps_bonus_prod">Bonus / Insentif</label><input type="number" name="bonus_production" id="ps_bonus_prod" class="form-control ps-calc" value="0" min="0" /></div></div>
                            <div class="col-xs-6"><div class="form-group"><label for="ps_other_allow">Pendapatan Lain</label><input type="number" name="other_allowance" id="ps_other_allow" class="form-control ps-calc" value="0" min="0" /></div></div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <h5 class="bold mtop5 mbot10 text-danger"><i class="fa-solid fa-circle-minus" aria-hidden="true"></i> Komponen Potongan (Rp)</h5>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label for="ps_ded_absent">Pot. Alfa / Telat</label><input type="number" name="deduction_absent" id="ps_ded_absent" class="form-control ps-calc" value="0" min="0" /></div></div>
                            <div class="col-xs-6"><div class="form-group"><label for="ps_ded_advance">Potongan Kasbon</label><input type="number" name="deduction_advance" id="ps_ded_advance" class="form-control ps-calc" value="0" min="0" /></div></div>
                        </div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label for="ps_ded_bpjs_kes">BPJS Kesehatan</label><input type="number" name="deduction_bpjs_kes" id="ps_ded_bpjs_kes" class="form-control ps-calc" value="0" min="0" /></div></div>
                            <div class="col-xs-6"><div class="form-group"><label for="ps_ded_bpjs_tk">BPJS Ketenagakerjaan</label><input type="number" name="deduction_bpjs_tk" id="ps_ded_bpjs_tk" class="form-control ps-calc" value="0" min="0" /></div></div>
                        </div>
                        <div class="row">
                            <div class="col-xs-6"><div class="form-group"><label for="ps_ded_tax">PPh 21 / Pajak</label><input type="number" name="deduction_tax" id="ps_ded_tax" class="form-control ps-calc" value="0" min="0" /></div></div>
                            <div class="col-xs-6"><div class="form-group"><label for="ps_ded_other">Potongan Lainnya</label><input type="number" name="deduction_other" id="ps_ded_other" class="form-control ps-calc" value="0" min="0" /></div></div>
                        </div>
                        <div class="form-group">
                            <label for="ps_notes">Catatan Slip Gaji</label>
                            <input type="text" name="notes" id="ps_notes" class="form-control" placeholder="Contoh: Bonus target SPK bulan ini" />
                        </div>
                    </div>
                </div>

                <!-- Live Calculation Preview Strip -->
                <div class="kv-pay-calc-strip">
                    <div class="kv-pay-calc-item">
                        <small>Total Pendapatan Kotor</small>
                        <strong id="ps_live_gross">Rp 0</strong>
                    </div>
                    <div class="kv-pay-calc-item">
                        <small>Total Potongan</small>
                        <strong id="ps_live_ded" style="color:var(--ay-danger);">Rp 0</strong>
                    </div>
                    <div class="kv-pay-calc-item is-net">
                        <small>Gaji Bersih (Take Home Pay)</small>
                        <strong id="ps_live_net">Rp 0</strong>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" id="kvPaySlipSaveBtn" class="btn btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Slip Gaji</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- MODAL 2: BAYAR SLIP GAJI & SINKRON BIAYA HPP -->
<div class="modal fade" id="kvPayPayModal" tabindex="-1" role="dialog" aria-labelledby="kvPayPayModalTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/pay_payroll_slip'), ['class' => 'dirty-ignore']); ?>
            <input type="hidden" name="slip_id" id="pp_slip_id" value="" />
            <input type="hidden" name="redirect_period" value="<?php echo html_escape($period_ym); ?>" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvPayPayModalTitle"><i class="fa-solid fa-money-bill-transfer" aria-hidden="true"></i> Konfirmasi Pembayaran Gaji</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <strong id="pp_emp_name">-</strong><br/>
                    Nominal Gaji Bersih: <strong id="pp_net_val">Rp 0</strong><br/>
                    <small id="pp_bank_info"></small>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="pp_paid_at">Tanggal Pembayaran *</label>
                            <input type="date" name="paid_at" id="pp_paid_at" class="form-control" value="<?php echo date('Y-m-d'); ?>" required />
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="pp_method">Metode Pembayaran</label>
                            <select name="payment_method" id="pp_method" class="form-control">
                                <option value="Transfer Bank">Transfer Bank</option>
                                <option value="Tunai / Kas">Tunai / Kas</option>
                                <?php foreach ($payment_modes as $pm): ?>
                                    <option value="<?php echo html_escape($pm['name']); ?>"><?php echo html_escape($pm['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="pp_ref">No. Referensi Transfer / Bukti</label>
                    <input type="text" name="payment_ref" id="pp_ref" class="form-control" placeholder="Contoh: TRF-BCA-202612" />
                </div>
                <div class="checkbox checkbox-primary">
                    <input type="checkbox" id="pp_record_exp" name="record_expense" value="1" checked />
                    <label for="pp_record_exp"><strong>Catat otomatis ke Biaya &amp; HPP (Laporan Keuangan)</strong> di kategori "Gaji &amp; Upah Produksi"</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-check" aria-hidden="true"></i> Tandai Dibayar</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- MODAL 3: TAMBAH / EDIT MASTER KARYAWAN -->
<div class="modal fade" id="kvPayEmpModal" tabindex="-1" role="dialog" aria-labelledby="kvPayEmpModalTitle">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/save_payroll_employee'), ['class' => 'dirty-ignore']); ?>
            <input type="hidden" name="id" id="pe_id" value="" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvPayEmpModalTitle"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Tambah Data Karyawan</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="pe_staff_id">Tautkan Akun Staff CRM (Opsional)</label>
                            <select name="staff_id" id="pe_staff_id" class="form-control">
                                <option value="">-- Tidak ditautkan --</option>
                                <?php foreach ($staff_list as $stf): ?>
                                    <option value="<?php echo (int) $stf['staffid']; ?>" data-name="<?php echo html_escape(trim($stf['firstname'] . ' ' . $stf['lastname'])); ?>" data-phone="<?php echo html_escape($stf['phonenumber'] ?? ''); ?>">
                                        <?php echo html_escape(trim($stf['firstname'] . ' ' . $stf['lastname'])); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="pe_code">Kode Karyawan</label>
                            <input type="text" name="employee_code" id="pe_code" class="form-control" placeholder="Otomatis" />
                        </div>
                    </div>
                    <div class="col-md-5">
                        <div class="form-group">
                            <label for="pe_full_name">Nama Lengkap *</label>
                            <input type="text" name="full_name" id="pe_full_name" class="form-control" required />
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4"><div class="form-group"><label for="pe_position">Jabatan</label><input type="text" name="position" id="pe_position" class="form-control" placeholder="Operator UV / Designer / Admin" /></div></div>
                    <div class="col-md-4"><div class="form-group"><label for="pe_department">Divisi / Bagian</label><input type="text" name="department" id="pe_department" class="form-control" placeholder="Produksi / Desain / Logistik" /></div></div>
                    <div class="col-md-4"><div class="form-group"><label for="pe_phone">No. HP / WhatsApp</label><input type="text" name="phone" id="pe_phone" class="form-control" placeholder="0812xxxxxxxx" /></div></div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="pe_salary_type">Sistem Penggajian</label>
                            <select name="salary_type" id="pe_salary_type" class="form-control">
                                <?php foreach ($salary_types as $tk => $tl): ?>
                                    <option value="<?php echo html_escape($tk); ?>"><?php echo html_escape($tl); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4"><div class="form-group"><label for="pe_base_salary">Gaji Pokok / Tarif Harian (Rp)</label><input type="number" name="base_salary" id="pe_base_salary" class="form-control" value="0" min="0" /></div></div>
                    <div class="col-md-4"><div class="form-group"><label for="pe_overtime_rate">Tarif Lembur per Jam (Rp)</label><input type="number" name="overtime_rate" id="pe_overtime_rate" class="form-control" value="0" min="0" /></div></div>
                </div>

                <div class="row">
                    <div class="col-md-4"><div class="form-group"><label for="pe_allow_pos">Tunjangan Jabatan (Rp)</label><input type="number" name="allowance_position" id="pe_allow_pos" class="form-control" value="0" min="0" /></div></div>
                    <div class="col-md-4"><div class="form-group"><label for="pe_allow_trans">Tunjangan Transport (Rp)</label><input type="number" name="allowance_transport" id="pe_allow_trans" class="form-control" value="0" min="0" /></div></div>
                    <div class="col-md-4"><div class="form-group"><label for="pe_allow_meal">Tunjangan Makan (Rp)</label><input type="number" name="allowance_meal" id="pe_allow_meal" class="form-control" value="0" min="0" /></div></div>
                </div>

                <div class="row">
                    <div class="col-md-3"><div class="form-group"><label for="pe_bpjs_kes">BPJS Kesehatan (Rp)</label><input type="number" name="bpjs_kesehatan" id="pe_bpjs_kes" class="form-control" value="0" min="0" /></div></div>
                    <div class="col-md-3"><div class="form-group"><label for="pe_bpjs_tk">BPJS TK (Rp)</label><input type="number" name="bpjs_tk" id="pe_bpjs_tk" class="form-control" value="0" min="0" /></div></div>
                    <div class="col-md-3"><div class="form-group"><label for="pe_join_date">Tanggal Masuk</label><input type="date" name="join_date" id="pe_join_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" /></div></div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="pe_is_active">Status Karyawan</label>
                            <select name="is_active" id="pe_is_active" class="form-control">
                                <option value="1">Aktif</option>
                                <option value="0">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4"><div class="form-group"><label for="pe_bank_name">Nama Bank</label><input type="text" name="bank_name" id="pe_bank_name" class="form-control" placeholder="BCA / BRI / Mandiri / Tunai" /></div></div>
                    <div class="col-md-4"><div class="form-group"><label for="pe_bank_account">No. Rekening</label><input type="text" name="bank_account" id="pe_bank_account" class="form-control" placeholder="Nomor rekening" /></div></div>
                    <div class="col-md-4"><div class="form-group"><label for="pe_bank_holder">Atas Nama Rekening</label><input type="text" name="bank_holder" id="pe_bank_holder" class="form-control" placeholder="Sesuai buku tabungan" /></div></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" id="kvPayEmpSaveBtn" class="btn btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Karyawan</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- MODAL 4: TAMBAH / EDIT KASBON -->
<div class="modal fade" id="kvPayAdvModal" tabindex="-1" role="dialog" aria-labelledby="kvPayAdvModalTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/save_payroll_advance'), ['class' => 'dirty-ignore']); ?>
            <input type="hidden" name="id" id="pa_id" value="" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvPayAdvModalTitle"><i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i> Catat Kasbon / Pinjaman Karyawan</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="pa_employee_id">Karyawan *</label>
                    <select name="employee_id" id="pa_employee_id" class="form-control" required>
                        <option value="">-- Pilih Karyawan --</option>
                        <?php foreach ($employees as $em): ?>
                            <option value="<?php echo (int) $em['id']; ?>"><?php echo html_escape($em['employee_code'] . ' - ' . $em['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6"><div class="form-group"><label for="pa_date">Tanggal Kasbon *</label><input type="date" name="advance_date" id="pa_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required /></div></div>
                    <div class="col-md-6"><div class="form-group"><label for="pa_amount">Nominal Kasbon (Rp) *</label><input type="number" name="amount" id="pa_amount" class="form-control" min="1" required /></div></div>
                </div>
                <div class="form-group"><label for="pa_paid">Sudah Dicicil / Dibayar (Rp)</label><input type="number" name="paid_amount" id="pa_paid" class="form-control" value="0" min="0" /></div>
                <div class="form-group"><label for="pa_reason">Keperluan</label><input type="text" name="reason" id="pa_reason" class="form-control" placeholder="Keperluan mendesak / uang muka gaji" /></div>
                <div class="form-group no-mbot"><label for="pa_notes">Catatan</label><textarea name="notes" id="pa_notes" rows="2" class="form-control"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Kasbon</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- MODAL 0: GENERATE MASSAL MINGGUAN / BULANAN -->
<div class="modal fade" id="kvPayGenModal" tabindex="-1" role="dialog" aria-labelledby="kvPayGenModalTitle">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/generate_payroll_period'), ['class' => 'dirty-ignore']); ?>
            <div class="modal-header">
                <h4 class="modal-title" id="kvPayGenModalTitle"><i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Generate Massal Slip Gaji</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="gen_pay_cycle">Siklus Penggajian *</label>
                            <select name="pay_cycle" id="gen_pay_cycle" class="form-control">
                                <option value="monthly" <?php echo ($pay_cycle !== 'weekly') ? 'selected' : ''; ?>>Gaji Bulanan</option>
                                <option value="weekly" <?php echo ($pay_cycle === 'weekly') ? 'selected' : ''; ?>>Gaji Mingguan</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="gen_period_ym">Bulan Periode *</label>
                            <input type="month" name="period_ym" id="gen_period_ym" class="form-control" value="<?php echo html_escape($period_ym === 'all' ? date('Y-m') : $period_ym); ?>" required />
                        </div>
                    </div>
                </div>
                <div class="form-group" id="gen_week_wrap" style="display:<?php echo ($pay_cycle === 'weekly') ? 'block' : 'none'; ?>;">
                    <label for="gen_week_no">Pilih Minggu Ke-</label>
                    <select name="week_no" id="gen_week_no" class="form-control">
                        <option value="1">Minggu 1 (Tgl 1 - 7)</option>
                        <option value="2">Minggu 2 (Tgl 8 - 14)</option>
                        <option value="3">Minggu 3 (Tgl 15 - 21)</option>
                        <option value="4">Minggu 4 (Tgl 22 - 28)</option>
                        <option value="5">Minggu 5 (Tgl 29 - Akhir Bulan)</option>
                    </select>
                </div>
                <div class="checkbox checkbox-primary">
                    <input type="checkbox" id="gen_include_all" name="include_all" value="1" />
                    <label for="gen_include_all">Sertakan semua karyawan aktif (secara default Bulanan memproses karyawan Bulanan/Harian/Borongan, dan Mingguan memproses karyawan Mingguan/Harian/Borongan)</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-play" aria-hidden="true"></i> Generate Sekarang</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- MODAL 5: BAYAR CICILAN / PELUNASAN KASBON -->
<div class="modal fade" id="kvPayAdvSettleModal" tabindex="-1" role="dialog" aria-labelledby="kvPayAdvSettleTitle">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <?php echo form_open(admin_url('kv_suite/settle_payroll_advance'), ['class' => 'dirty-ignore']); ?>
            <input type="hidden" name="advance_id" id="pas_id" value="" />
            <div class="modal-header">
                <h4 class="modal-title" id="kvPayAdvSettleTitle">Cicil / Lunasi Kasbon</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <p>Karyawan: <strong id="pas_name">-</strong></p>
                <div class="form-group no-mbot">
                    <label for="pas_amount">Nominal Pembayaran (Rp) *</label>
                    <input type="number" name="pay_amount" id="pas_amount" class="form-control" min="1" required />
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success">Simpan Cicilan</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<?php init_tail(); ?>
<script>
$(function() {
    var activePeriod = <?php echo json_encode($period_ym); ?>;
    var activeCycle = <?php echo json_encode($pay_cycle); ?>;
    $('.modal').on('hidden.bs.modal', function() {
        $(this).find('form').removeClass('dirty');
        $(window).off('beforeunload.areYouSure');
    });

    function fillWeekRangeInputs() {
        var ym = $('#ps_period_ym').val() || '<?php echo date('Y-m'); ?>';
        var w = parseInt($('#ps_week_no').val(), 10) || 1;
        var parts = ym.split('-');
        if (parts.length !== 2) return;
        var y = parseInt(parts[0], 10), m = parseInt(parts[1], 10);
        var lastDay = new Date(y, m, 0).getDate();
        var sDay = (w - 1) * 7 + 1;
        if (sDay > lastDay) sDay = Math.max(1, lastDay - 6);
        var eDay = Math.min(lastDay, sDay + 6);
        var pad = function(n) { return n < 10 ? '0' + n : String(n); };
        $('#ps_period_start').val(y + '-' + pad(m) + '-' + pad(sDay));
        $('#ps_period_end').val(y + '-' + pad(m) + '-' + pad(eDay));
    }

    function syncSlipCycleUI(resetDays) {
        var isWeekly = $('#ps_pay_cycle').val() === 'weekly';
        $('#ps_weekly_row').toggle(isWeekly);
        if (isWeekly) {
            fillWeekRangeInputs();
            if (resetDays) $('#ps_work_days').val(6);
        } else if (resetDays) {
            $('#ps_work_days').val(26);
        }
    }

    $('#ps_pay_cycle').on('change', function() { syncSlipCycleUI(true); });
    $('#ps_week_no, #ps_period_ym').on('change', function() {
        if ($('#ps_pay_cycle').val() === 'weekly') fillWeekRangeInputs();
    });
    $('#gen_pay_cycle').on('change', function() {
        $('#gen_week_wrap').toggle($(this).val() === 'weekly');
    });

    function fmtRp(n) {
        var v = Math.round(Number(n) || 0);
        return 'Rp ' + v.toLocaleString('id-ID');
    }

    function recalcSlipLive() {
        var pv = function(sel) {
            var s = String($(sel).val() || '').trim();
            if (!s) return 0;
            return Number(s.replace(/[^0-9-]/g, '')) || 0;
        };
        var base = pv('#ps_base_salary');
        var pos  = pv('#ps_allow_pos');
        var tr   = pv('#ps_allow_trans');
        var meal = pv('#ps_allow_meal');
        var ot   = pv('#ps_ot_pay');
        var bon  = pv('#ps_bonus_prod');
        var othA = pv('#ps_other_allow');
        var gross = base + pos + tr + meal + ot + bon + othA;

        var dAbs  = pv('#ps_ded_absent');
        var dAdv  = pv('#ps_ded_advance');
        var dKes  = pv('#ps_ded_bpjs_kes');
        var dTk   = pv('#ps_ded_bpjs_tk');
        var dTax  = pv('#ps_ded_tax');
        var dOth  = pv('#ps_ded_other');
        var ded = dAbs + dAdv + dKes + dTk + dTax + dOth;
        var net = Math.max(0, gross - ded);

        $('#ps_live_gross').text(fmtRp(gross));
        $('#ps_live_ded').text(fmtRp(ded));
        $('#ps_live_net').text(fmtRp(net));
    }

    $(document).on('input change', '.ps-ot', function() {
        var h = Number($('#ps_ot_hours').val()) || 0;
        var r = Number($('#ps_ot_rate').val()) || 0;
        $('#ps_ot_pay').val(Math.round(h * r));
        recalcSlipLive();
    });

    $(document).on('input change', '.ps-calc', recalcSlipLive);

    // Auto-fill components when selecting employee on Add Slip mode
    $('#ps_employee_id').on('change', function() {
        if ($('#ps_id').val() !== '') return;
        var raw = $(this).find(':selected').attr('data-emp');
        if (!raw) {
            $('#ps_adv_hint').hide();
            return;
        }
        try {
            var e = JSON.parse(raw);
            if (e.salary_type === 'weekly') {
                $('#ps_pay_cycle').val('weekly');
                syncSlipCycleUI(true);
            } else if (e.salary_type === 'monthly') {
                $('#ps_pay_cycle').val('monthly');
                syncSlipCycleUI(true);
            }
            var curCycle = $('#ps_pay_cycle').val();
            var days = Number($('#ps_work_days').val()) || (curCycle === 'weekly' ? 6 : 26);
            var base = e.salary_type === 'daily'
                ? (Number(e.base_salary || 0) * days)
                : (curCycle === 'weekly' && e.salary_type === 'monthly' ? Math.round(Number(e.base_salary || 0) / 4) : Number(e.base_salary || 0));
            $('#ps_base_salary').val(base);
            $('#ps_allow_pos').val(Number(e.allowance_position || 0));
            $('#ps_allow_trans').val(Number(e.allowance_transport || 0));
            $('#ps_allow_meal').val(Number(e.allowance_meal || 0));
            $('#ps_ot_rate').val(Number(e.overtime_rate || 0));
            $('#ps_ded_bpjs_kes').val(Number(e.bpjs_kesehatan || 0));
            $('#ps_ded_bpjs_tk').val(Number(e.bpjs_tk || 0));
            var adv = Number(e.active_advance || 0);
            if (adv > 0) {
                $('#ps_adv_hint').text('Sisa kasbon aktif: ' + fmtRp(adv)).show();
            } else {
                $('#ps_adv_hint').hide();
            }
            recalcSlipLive();
        } catch (err) {}
    });

    // Open Add Slip Modal
    $('#kvAddSlipBtn').on('click', function() {
        $('#kvPaySlipModalTitle').html('<i class="fa-solid fa-file-invoice-dollar"></i> Buat Slip Gaji Karyawan');
        $('#kvPaySlipSaveBtn').html('<i class="fa-solid fa-floppy-disk"></i> Simpan Slip Gaji');
        $('#ps_id').val('');
        $('#ps_employee_id').val('').prop('disabled', false);
        $('#ps_pay_cycle').val(activeCycle === 'weekly' ? 'weekly' : 'monthly');
        $('#ps_period_ym').val(activePeriod === 'all' ? '<?php echo date('Y-m'); ?>' : activePeriod);
        $('#ps_week_no').val('1');
        syncSlipCycleUI(true);
        $('#ps_status').val('draft');
        $('#ps_sick_days, #ps_leave_days, #ps_absent_days, #ps_ot_hours, #ps_ot_rate, #ps_base_salary, #ps_allow_pos, #ps_allow_trans, #ps_allow_meal, #ps_ot_pay, #ps_bonus_prod, #ps_other_allow, #ps_ded_absent, #ps_ded_advance, #ps_ded_bpjs_kes, #ps_ded_bpjs_tk, #ps_ded_tax, #ps_ded_other').val(0);
        $('#ps_notes').val('');
        $('#ps_adv_hint').hide();
        recalcSlipLive();
        $('#kvPaySlipModal').modal('show');
    });

    // Open Edit Slip Modal
    $(document).on('click', '.kv-slip-edit-btn', function() {
        try {
            var s = JSON.parse($(this).attr('data-slip'));
            $('#kvPaySlipModalTitle').html('<i class="fa-solid fa-pen"></i> Edit Slip Gaji: ' + (s.slip_number || ''));
            $('#kvPaySlipSaveBtn').html('<i class="fa-solid fa-floppy-disk"></i> Perbarui Slip Gaji');
            $('#ps_id').val(s.id || '');
            $('#ps_employee_id').val(String(s.employee_id || ''));
            var rawYm = String(s.period_ym || '<?php echo date('Y-m'); ?>');
            $('#ps_pay_cycle').val(s.pay_cycle === 'weekly' ? 'weekly' : 'monthly');
            $('#ps_period_ym').val(rawYm.substring(0, 7));
            var wm = rawYm.match(/-W([1-5])$/);
            $('#ps_week_no').val(wm ? wm[1] : '1');
            syncSlipCycleUI(false);
            if (s.period_start) $('#ps_period_start').val(s.period_start);
            if (s.period_end) $('#ps_period_end').val(s.period_end);
            $('#ps_status').val(s.status || 'draft');
            $('#ps_work_days').val(s.work_days || 0);
            $('#ps_sick_days').val(s.sick_days || 0);
            $('#ps_leave_days').val(s.leave_days || 0);
            $('#ps_absent_days').val(s.absent_days || 0);
            $('#ps_ot_hours').val(s.overtime_hours || 0);
            $('#ps_ot_rate').val(s.overtime_rate || 0);
            $('#ps_base_salary').val(s.base_salary || 0);
            $('#ps_allow_pos').val(s.allowance_position || 0);
            $('#ps_allow_trans').val(s.allowance_transport || 0);
            $('#ps_allow_meal').val(s.allowance_meal || 0);
            $('#ps_ot_pay').val(s.overtime_pay || 0);
            $('#ps_bonus_prod').val(s.bonus_production || 0);
            $('#ps_other_allow').val(s.other_allowance || 0);
            $('#ps_ded_absent').val(s.deduction_absent || 0);
            $('#ps_ded_advance').val(s.deduction_advance || 0);
            $('#ps_ded_bpjs_kes').val(s.deduction_bpjs_kes || 0);
            $('#ps_ded_bpjs_tk').val(s.deduction_bpjs_tk || 0);
            $('#ps_ded_tax').val(s.deduction_tax || 0);
            $('#ps_ded_other').val(s.deduction_other || 0);
            $('#ps_notes').val(s.notes || '');
            $('#ps_adv_hint').hide();
            recalcSlipLive();
            $('#kvPaySlipModal').modal('show');
        } catch (err) {}
    });

    // Pay Slip Modal
    $(document).on('click', '.kv-slip-pay-btn', function() {
        var b = $(this);
        $('#pp_slip_id').val(b.data('id'));
        $('#pp_emp_name').text(b.data('name'));
        $('#pp_net_val').text(b.data('net'));
        $('#pp_bank_info').text(b.data('bank') ? ('Rekening tujuan: ' + b.data('bank')) : 'Metode pembayaran tunai / transfer');
        $('#pp_ref').val('');
        $('#kvPayPayModal').modal('show');
    });

    // WhatsApp Send Slip Summary
    $(document).on('click', '.kv-pay-wa-btn', function() {
        var btn = $(this);
        btn.prop('disabled', true);
        $.post(admin_url + 'kv_suite/send_wa', {
            phone: btn.data('phone'),
            message: btn.data('message'),
            category: 'payroll_slip'
        }).done(function(resp) {
            var data = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (data.success && data.mode === 'wa_me' && data.wa_url) {
                window.open(data.wa_url, '_blank');
            }
            alert_float(data.success ? 'success' : 'warning', data.message || 'Diproses');
        }).always(function() {
            btn.prop('disabled', false);
        });
    });

    // Employee Add / Edit Modal
    $('#kvAddEmpBtn').on('click', function() {
        $('#kvPayEmpModalTitle').html('<i class="fa-solid fa-user-plus"></i> Tambah Data Karyawan');
        $('#kvPayEmpSaveBtn').html('<i class="fa-solid fa-floppy-disk"></i> Simpan Karyawan');
        $('#pe_id, #pe_staff_id, #pe_code, #pe_full_name, #pe_position, #pe_department, #pe_phone, #pe_bank_name, #pe_bank_account, #pe_bank_holder').val('');
        $('#pe_salary_type').val('monthly');
        $('#pe_base_salary, #pe_overtime_rate, #pe_allow_pos, #pe_allow_trans, #pe_allow_meal, #pe_bpjs_kes, #pe_bpjs_tk').val(0);
        $('#pe_is_active').val('1');
        $('#pe_join_date').val('<?php echo date('Y-m-d'); ?>');
        $('#kvPayEmpModal').modal('show');
    });

    $('#pe_staff_id').on('change', function() {
        if ($('#pe_id').val() !== '') return;
        var opt = $(this).find(':selected');
        if (opt.data('name')) $('#pe_full_name').val(opt.data('name'));
        if (opt.data('phone')) $('#pe_phone').val(opt.data('phone'));
    });

    $(document).on('click', '.kv-emp-edit-btn', function() {
        try {
            var e = JSON.parse($(this).attr('data-emp'));
            $('#kvPayEmpModalTitle').html('<i class="fa-solid fa-pen"></i> Edit Profil Gaji: ' + (e.full_name || ''));
            $('#kvPayEmpSaveBtn').html('<i class="fa-solid fa-floppy-disk"></i> Perbarui Karyawan');
            $('#pe_id').val(e.id || '');
            $('#pe_staff_id').val(e.staff_id ? String(e.staff_id) : '');
            $('#pe_code').val(e.employee_code || '');
            $('#pe_full_name').val(e.full_name || '');
            $('#pe_position').val(e.position || '');
            $('#pe_department').val(e.department || '');
            $('#pe_phone').val(e.phone || '');
            $('#pe_salary_type').val(e.salary_type || 'monthly');
            $('#pe_base_salary').val(e.base_salary || 0);
            $('#pe_overtime_rate').val(e.overtime_rate || 0);
            $('#pe_allow_pos').val(e.allowance_position || 0);
            $('#pe_allow_trans').val(e.allowance_transport || 0);
            $('#pe_allow_meal').val(e.allowance_meal || 0);
            $('#pe_bpjs_kes').val(e.bpjs_kesehatan || 0);
            $('#pe_bpjs_tk').val(e.bpjs_tk || 0);
            $('#pe_join_date').val(e.join_date || '');
            $('#pe_is_active').val(String(e.is_active != null ? e.is_active : 1));
            $('#pe_bank_name').val(e.bank_name || '');
            $('#pe_bank_account').val(e.bank_account || '');
            $('#pe_bank_holder').val(e.bank_holder || '');
            $('#kvPayEmpModal').modal('show');
        } catch (err) {}
    });

    // Advance (Kasbon) Modals
    $('#kvAddAdvBtn').on('click', function() {
        $('#kvPayAdvModalTitle').html('<i class="fa-solid fa-hand-holding-dollar"></i> Catat Kasbon / Pinjaman Karyawan');
        $('#pa_id, #pa_employee_id, #pa_amount, #pa_reason, #pa_notes').val('');
        $('#pa_paid').val(0);
        $('#pa_date').val('<?php echo date('Y-m-d'); ?>');
        $('#kvPayAdvModal').modal('show');
    });

    $(document).on('click', '.kv-adv-edit-btn', function() {
        try {
            var a = JSON.parse($(this).attr('data-adv'));
            $('#kvPayAdvModalTitle').html('<i class="fa-solid fa-pen"></i> Edit Kasbon Karyawan');
            $('#pa_id').val(a.id || '');
            $('#pa_employee_id').val(String(a.employee_id || ''));
            $('#pa_date').val(a.advance_date || '<?php echo date('Y-m-d'); ?>');
            $('#pa_amount').val(a.amount || 0);
            $('#pa_paid').val(a.paid_amount || 0);
            $('#pa_reason').val(a.reason || '');
            $('#pa_notes').val(a.notes || '');
            $('#kvPayAdvModal').modal('show');
        } catch (err) {}
    });

    $(document).on('click', '.kv-adv-settle-btn', function() {
        $('#pas_id').val($(this).data('id'));
        $('#pas_name').text($(this).data('name'));
        $('#pas_amount').val($(this).data('rem'));
        $('#kvPayAdvSettleModal').modal('show');
    });

    // Live AJAX Search helper across all 3 Payroll tabs
    function wirePayrollAjaxSearch(inputSel, clearSel, metaSel, rowSel, type, statusSel, unitLabel) {
        var timer = null;
        var ctrl = null;
        function run() {
            var q = ($(inputSel).val() || '').trim();
            var st = statusSel ? ($(statusSel).val() || '') : '';
            $(clearSel).toggle(q.length > 0);
            if (ctrl) { try { ctrl.abort(); } catch (e) {} }
            ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
            $(metaSel).html('<i class="fa-solid fa-spinner fa-spin"></i> Mencari...');
            fetch(admin_url + 'kv_suite/search_payroll?type=' + encodeURIComponent(type) + '&period=' + encodeURIComponent(activePeriod) + '&cycle=' + encodeURIComponent(activeCycle) + '&q=' + encodeURIComponent(q) + '&status=' + encodeURIComponent(st), {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: ctrl ? ctrl.signal : undefined
            }).then(function(r) { return r.json(); }).then(function(res) {
                if (res && res.success) {
                    var set = new Set(res.matched_ids || []);
                    $(rowSel).each(function() {
                        $(this).toggle(set.has(Number($(this).attr('data-id'))));
                    });
                    $(metaSel).text(res.count + ' ' + unitLabel);
                }
            }).catch(function(err) {
                if (err && err.name === 'AbortError') return;
                $(metaSel).text('Gagal memuat');
            });
        }
        $(inputSel).on('input search', function() {
            clearTimeout(timer);
            timer = setTimeout(run, 180);
        });
        if (statusSel) $(statusSel).on('change', run);
        $(clearSel).on('click', function() {
            $(inputSel).val('').focus();
            run();
        });
    }

    wirePayrollAjaxSearch('#kvPaySlipSearch', '#kvPaySlipSearchClear', '#kvPaySlipMeta', '.kv-pay-slip-row', 'slips', '#kvPaySlipStatusFilter', 'slip gaji');
    wirePayrollAjaxSearch('#kvPayEmpSearch', '#kvPayEmpSearchClear', '#kvPayEmpMeta', '.kv-pay-emp-row', 'employees', null, 'karyawan');
    wirePayrollAjaxSearch('#kvPayAdvSearch', '#kvPayAdvSearchClear', '#kvPayAdvMeta', '.kv-pay-adv-row', 'advances', '#kvPayAdvStatusFilter', 'data kasbon');

    // Bulk Edit, Bulk Print & Bulk Delete Payroll Slips
    function kvGetSelectedSlipIds() {
        var ids = [];
        $('.kv-pay-slip-row:visible .kv-pay-slip-cb:checked').each(function() {
            ids.push($(this).val());
        });
        return ids;
    }
    function kvUpdateBulkBar() {
        var ids = kvGetSelectedSlipIds();
        $('#kvPayBulkCount').text(ids.length);
        $('#kvPayBulkBar').css('display', ids.length > 0 ? 'flex' : 'none');
        var totalVis = $('.kv-pay-slip-row:visible .kv-pay-slip-cb').length;
        $('#kvPaySelectAll').prop('checked', totalVis > 0 && ids.length === totalVis);
    }
    $('#kvPaySelectAll').on('change', function() {
        var chk = $(this).is(':checked');
        $('.kv-pay-slip-row:visible .kv-pay-slip-cb').prop('checked', chk);
        kvUpdateBulkBar();
    });
    $(document).on('change', '.kv-pay-slip-cb', kvUpdateBulkBar);
    $('#kvPayBulkClearBtn').on('click', function() {
        $('.kv-pay-slip-cb, #kvPaySelectAll').prop('checked', false);
        kvUpdateBulkBar();
    });
    $('#kvPayBulkPrintBtn').on('click', function() {
        var ids = kvGetSelectedSlipIds();
        if (!ids.length) return;
        window.open(admin_url + 'kv_suite/print_payroll_slips_bulk?ids=' + encodeURIComponent(ids.join(',')), '_blank');
    });
    $('#kvPayBulkEditBtn').on('click', function() {
        var ids = kvGetSelectedSlipIds();
        if (!ids.length) return;
        $('#kv_bulk_edit_ids').val(ids.join(','));
        $('#kv_bulk_edit_cnt').text(ids.length);
        $('#kv_bulk_status').val('').trigger('change');
        $('#kvPayBulkEditModal input[data-kv-money="1"], #kvPayBulkEditModal input[name="notes"]').val('');
        $('#kvPayBulkEditModal').modal('show');
    });
    $('#kv_bulk_status').on('change', function() {
        $('#kv_bulk_paid_opts').toggle($(this).val() === 'paid');
    });
    $('#kvPayBulkDeleteBtn').on('click', function() {
        var ids = kvGetSelectedSlipIds();
        if (!ids.length) return;
        if (!confirm('Hapus ' + ids.length + ' slip gaji yang dipilih secara permanen?')) return;
        $('#kv_bulk_del_ids').val(ids.join(','));
        $('#kvPayBulkDeleteForm').submit();
    });

    // Bulk Actions: Master Karyawan
    function kvGetSelectedEmpIds() {
        var ids = [];
        $('.kv-pay-emp-row:visible .kv-pay-emp-cb:checked').each(function() { ids.push($(this).val()); });
        return ids;
    }
    function kvUpdateEmpBulkBar() {
        var ids = kvGetSelectedEmpIds();
        $('#kvEmpBulkCount').text(ids.length);
        $('#kvEmpBulkBar').css('display', ids.length > 0 ? 'flex' : 'none');
        var totalVis = $('.kv-pay-emp-row:visible .kv-pay-emp-cb').length;
        $('#kvEmpSelectAll').prop('checked', totalVis > 0 && ids.length === totalVis);
    }
    $('#kvEmpSelectAll').on('change', function() {
        $('.kv-pay-emp-row:visible .kv-pay-emp-cb').prop('checked', $(this).is(':checked'));
        kvUpdateEmpBulkBar();
    });
    $(document).on('change', '.kv-pay-emp-cb', kvUpdateEmpBulkBar);
    $('#kvEmpBulkClearBtn').on('click', function() {
        $('.kv-pay-emp-cb, #kvEmpSelectAll').prop('checked', false);
        kvUpdateEmpBulkBar();
    });
    $('#kvEmpBulkPrintBtn').on('click', function() {
        var ids = kvGetSelectedEmpIds();
        if (!ids.length) return;
        window.open(admin_url + 'kv_suite/print_payroll_employees_bulk?ids=' + encodeURIComponent(ids.join(',')), '_blank');
    });
    $('#kvEmpBulkEditBtn').on('click', function() {
        var ids = kvGetSelectedEmpIds();
        if (!ids.length) return;
        $('#kv_emp_bulk_ids').val(ids.join(','));
        $('#kv_emp_bulk_cnt').text(ids.length);
        $('#kvEmpBulkEditModal').find('select, input[type="text"]').val('');
        $('#kvEmpBulkEditModal').modal('show');
    });
    $('#kvEmpBulkDeleteBtn').on('click', function() {
        var ids = kvGetSelectedEmpIds();
        if (!ids.length) return;
        if (!confirm('Hapus / nonaktifkan ' + ids.length + ' data karyawan yang dipilih?')) return;
        $('#kv_emp_del_ids').val(ids.join(','));
        $('#kvEmpBulkDeleteForm').submit();
    });

    // Bulk Actions: Kasbon & Pinjaman
    function kvGetSelectedAdvIds() {
        var ids = [];
        $('.kv-pay-adv-row:visible .kv-pay-adv-cb:checked').each(function() { ids.push($(this).val()); });
        return ids;
    }
    function kvUpdateAdvBulkBar() {
        var ids = kvGetSelectedAdvIds();
        $('#kvAdvBulkCount').text(ids.length);
        $('#kvAdvBulkBar').css('display', ids.length > 0 ? 'flex' : 'none');
        var totalVis = $('.kv-pay-adv-row:visible .kv-pay-adv-cb').length;
        $('#kvAdvSelectAll').prop('checked', totalVis > 0 && ids.length === totalVis);
    }
    $('#kvAdvSelectAll').on('change', function() {
        $('.kv-pay-adv-row:visible .kv-pay-adv-cb').prop('checked', $(this).is(':checked'));
        kvUpdateAdvBulkBar();
    });
    $(document).on('change', '.kv-pay-adv-cb', kvUpdateAdvBulkBar);
    $('#kvAdvBulkClearBtn').on('click', function() {
        $('.kv-pay-adv-cb, #kvAdvSelectAll').prop('checked', false);
        kvUpdateAdvBulkBar();
    });
    $('#kvAdvBulkPrintBtn').on('click', function() {
        var ids = kvGetSelectedAdvIds();
        if (!ids.length) return;
        window.open(admin_url + 'kv_suite/print_payroll_advances_bulk?ids=' + encodeURIComponent(ids.join(',')), '_blank');
    });
    $('#kvAdvBulkEditBtn').on('click', function() {
        var ids = kvGetSelectedAdvIds();
        if (!ids.length) return;
        $('#kv_adv_bulk_ids').val(ids.join(','));
        $('#kv_adv_bulk_cnt').text(ids.length);
        $('#kvAdvBulkEditModal').find('select, input[type="text"]').val('');
        $('#kvAdvBulkEditModal').modal('show');
    });
    $('#kvAdvBulkDeleteBtn').on('click', function() {
        var ids = kvGetSelectedAdvIds();
        if (!ids.length) return;
        if (!confirm('Hapus ' + ids.length + ' data kasbon yang dipilih secara permanen?')) return;
        $('#kv_adv_del_ids').val(ids.join(','));
        $('#kvAdvBulkDeleteForm').submit();
    });
});
</script>

<!-- Modal Edit Massal Slip Gaji -->
<div class="modal fade" id="kvPayBulkEditModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <?php echo form_open(admin_url('kv_suite/bulk_edit_payroll_slips')); ?>
        <input type="hidden" name="bulk_ids" id="kv_bulk_edit_ids" value="" />
        <input type="hidden" name="redirect_period" value="<?php echo html_escape($period_ym); ?>" />
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa-solid fa-pen-to-square text-warning" aria-hidden="true"></i> Edit Massal (<span id="kv_bulk_edit_cnt">0</span> Slip Gaji)</h4>
            </div>
            <div class="modal-body">
                <p class="text-muted mbot12" style="font-size:12.5px;">Biarkan kolom kosong jika tidak ingin mengubah nilai lama pada slip yang dipilih.</p>
                <div class="form-group">
                    <label>Ubah Status Slip</label>
                    <select name="status" id="kv_bulk_status" class="form-control">
                        <option value="">-- Tidak Diubah --</option>
                        <option value="draft">Draf</option>
                        <option value="approved">Disetujui</option>
                        <option value="paid">Dibayar (Lunas)</option>
                    </select>
                </div>
                <div id="kv_bulk_paid_opts" style="display:none;padding:10px 12px;border-radius:10px;background:var(--ay-surface,#f8fafc);border:1px solid var(--ay-border,#e2e8f0);margin-bottom:12px;">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label>Tanggal Pembayaran</label>
                            <input type="date" name="paid_at" class="form-control" value="<?php echo date('Y-m-d'); ?>" />
                        </div>
                        <div class="col-md-6 form-group">
                            <label>Metode Pembayaran</label>
                            <input type="text" name="payment_method" class="form-control" value="Transfer Bank" />
                        </div>
                    </div>
                    <div class="checkbox checkbox-primary no-mbot">
                        <input type="checkbox" name="record_expense" id="kv_bulk_rec_exp" value="1" checked />
                        <label for="kv_bulk_rec_exp">Catat otomatis ke Pengeluaran / HPP</label>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Bonus Produksi (Rp)</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="bonus_production" class="form-control" placeholder="Kosongkan = tetap" />
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Tunjangan Makan (Rp)</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="allowance_meal" class="form-control" placeholder="Kosongkan = tetap" />
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Tunjangan Transport (Rp)</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="allowance_transport" class="form-control" placeholder="Kosongkan = tetap" />
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Potongan Lainnya (Rp)</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="deduction_other" class="form-control" placeholder="Kosongkan = tetap" />
                    </div>
                </div>
                <div class="form-group no-mbot">
                    <label>Catatan Slip (Opsional)</label>
                    <input type="text" name="notes" class="form-control" placeholder="Kosongkan = tetap" />
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Terapkan Edit Massal</button>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>

<!-- Hidden Form Hapus Massal Slip Gaji -->
<?php echo form_open(admin_url('kv_suite/bulk_delete_payroll_slips'), ['id' => 'kvPayBulkDeleteForm', 'style' => 'display:none;']); ?>
    <input type="hidden" name="bulk_ids" id="kv_bulk_del_ids" value="" />
    <input type="hidden" name="redirect_period" value="<?php echo html_escape($period_ym); ?>" />
<?php echo form_close(); ?>

<!-- Modal Edit Massal Master Karyawan -->
<div class="modal fade" id="kvEmpBulkEditModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <?php echo form_open(admin_url('kv_suite/bulk_edit_payroll_employees')); ?>
        <input type="hidden" name="bulk_ids" id="kv_emp_bulk_ids" value="" />
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa-solid fa-pen-to-square text-warning" aria-hidden="true"></i> Edit Massal (<span id="kv_emp_bulk_cnt">0</span> Karyawan)</h4>
            </div>
            <div class="modal-body">
                <p class="text-muted mbot12" style="font-size:12.5px;">Biarkan kolom kosong jika tidak ingin mengubah nilai lama pada karyawan yang dipilih.</p>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Status Karyawan</label>
                        <select name="is_active" class="form-control">
                            <option value="">-- Tetap --</option>
                            <option value="1">Aktif</option>
                            <option value="0">Nonaktif</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Sistem Gaji</label>
                        <select name="salary_type" class="form-control">
                            <option value="">-- Tetap --</option>
                            <?php foreach ($salary_types as $stKey => $stLbl): ?>
                                <option value="<?php echo html_escape($stKey); ?>"><?php echo html_escape($stLbl); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Divisi</label>
                        <input type="text" name="department" class="form-control" placeholder="Kosong = tetap" />
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label>Gaji Pokok (Rp)</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="base_salary" class="form-control" placeholder="Kosong = tetap" />
                    </div>
                    <div class="col-md-6 form-group">
                        <label>Tarif Lembur / Jam (Rp)</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="overtime_rate" class="form-control" placeholder="Kosong = tetap" />
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group no-mbot">
                        <label>Tunj. Jabatan</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="allowance_position" class="form-control" placeholder="Tetap" />
                    </div>
                    <div class="col-md-4 form-group no-mbot">
                        <label>Tunj. Transport</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="allowance_transport" class="form-control" placeholder="Tetap" />
                    </div>
                    <div class="col-md-4 form-group no-mbot">
                        <label>Tunj. Makan</label>
                        <input type="text" inputmode="numeric" data-kv-money="1" name="allowance_meal" class="form-control" placeholder="Tetap" />
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Terapkan Edit Massal</button>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>
<?php echo form_open(admin_url('kv_suite/bulk_delete_payroll_employees'), ['id' => 'kvEmpBulkDeleteForm', 'style' => 'display:none;']); ?>
    <input type="hidden" name="bulk_ids" id="kv_emp_del_ids" value="" />
<?php echo form_close(); ?>

<!-- Modal Edit Massal Kasbon & Pinjaman -->
<div class="modal fade" id="kvAdvBulkEditModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <?php echo form_open(admin_url('kv_suite/bulk_edit_payroll_advances')); ?>
        <input type="hidden" name="bulk_ids" id="kv_adv_bulk_ids" value="" />
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title"><i class="fa-solid fa-pen-to-square text-warning" aria-hidden="true"></i> Edit Massal (<span id="kv_adv_bulk_cnt">0</span> Kasbon)</h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label>Ubah Status Kasbon</label>
                    <select name="status" class="form-control">
                        <option value="">-- Tidak Diubah --</option>
                        <option value="settled">Tandai Lunas Semua</option>
                        <option value="active">Aktif / Belum Lunas</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Tambah Bayar Cicilan (Rp)</label>
                    <input type="text" inputmode="numeric" data-kv-money="1" name="pay_installment" class="form-control" placeholder="Kosong = tidak mencicil" />
                </div>
                <div class="form-group no-mbot">
                    <label>Catatan (Opsional)</label>
                    <input type="text" name="notes" class="form-control" placeholder="Kosong = tetap" />
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Terapkan</button>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>
<?php echo form_open(admin_url('kv_suite/bulk_delete_payroll_advances'), ['id' => 'kvAdvBulkDeleteForm', 'style' => 'display:none;']); ?>
    <input type="hidden" name="bulk_ids" id="kv_adv_del_ids" value="" />
<?php echo form_close(); ?>
</body>
</html>
