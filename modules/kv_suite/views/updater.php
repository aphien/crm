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
                                <h4 class="no-margin bold"><i class="fa-brands fa-github text-primary" aria-hidden="true"></i> Update Pembaruan Aplikasi via Repository GitHub</h4>
                                <p class="text-muted mtop5 no-margin">Periksa dan terapkan pembaruan kode CRM langsung dari repository GitHub dengan backup database otomatis dan perlindungan konfigurasi lokal.</p>
                            </div>
                            <div class="kv-page-head-actions">
                                <button type="button" id="kvCheckGhUpdateBtn" class="btn btn-primary btn-sm">
                                    <i class="fa-solid fa-rotate" aria-hidden="true"></i> Cek Pembaruan GitHub
                                </button>
                                <a href="<?php echo admin_url('backup'); ?>" class="btn btn-default btn-sm kv-hide-mobile">
                                    <i class="fa-solid fa-database" aria-hidden="true"></i> Kelola Backup DB
                                </a>
                            </div>
                        </div>
                        <hr class="hr-panel-heading" />

                        <!-- Status KPI Cards -->
                        <div class="kv-pay-kpi-grid mbot15">
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-solid fa-code-branch"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Versi Aplikasi Saat Ini</div>
                                    <div class="kv-pay-kpi-val">v<?php echo html_escape($updater_cfg['current_version']); ?></div>
                                    <div class="kv-pay-kpi-sub"><?php echo $updater_cfg['last_commit'] ? ('Commit: ' . html_escape(substr($updater_cfg['last_commit'], 0, 7))) : ('PHP ' . PHP_VERSION); ?></div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-brands fa-github"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Repository GitHub</div>
                                    <div class="kv-pay-kpi-val" style="font-size:14px;"><?php echo html_escape($updater_cfg['repo'] ?: 'Belum dikonfigurasi'); ?></div>
                                    <div class="kv-pay-kpi-sub">Branch: <strong><?php echo html_escape($updater_cfg['branch']); ?></strong> | Mode: <?php echo $updater_cfg['mode'] === 'release' ? 'Rilis Tag' : 'Branch Terbaru'; ?></div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic <?php echo ($updater_cfg['zip_available'] && $updater_cfg['curl_available']) ? 'is-green' : 'is-red'; ?>" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Kesiapan Sistem Update</div>
                                    <div class="kv-pay-kpi-val"><?php echo ($updater_cfg['zip_available'] && $updater_cfg['curl_available']) ? 'Siap Update' : 'Perlu Cek PHP'; ?></div>
                                    <div class="kv-pay-kpi-sub">cURL: <?php echo $updater_cfg['curl_available'] ? 'OK' : 'Off'; ?> | ZipArchive: <?php echo $updater_cfg['zip_available'] ? 'OK' : 'Off'; ?></div>
                                </div>
                            </div>
                            <div class="kv-pay-kpi">
                                <span class="kv-pay-kpi-ic is-green" aria-hidden="true"><i class="fa-solid fa-clock-rotate-left"></i></span>
                                <div>
                                    <div class="kv-pay-kpi-lbl">Pembaruan Terakhir</div>
                                    <div class="kv-pay-kpi-val" style="font-size:14.5px;"><?php echo $updater_cfg['last_update'] ? date('d/m/Y H:i', strtotime($updater_cfg['last_update'])) : 'Belum pernah'; ?></div>
                                    <div class="kv-pay-kpi-sub">Cek terakhir: <?php echo $updater_cfg['last_check'] ? date('d/m/Y H:i', strtotime($updater_cfg['last_check'])) : '-'; ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Live Check Result Box -->
                        <div id="kvGhCheckResult" style="display:none;" class="mbot20"></div>

                        <div class="row">
                            <!-- Konfigurasi Repository GitHub -->
                            <div class="col-md-6">
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <strong><i class="fa-solid fa-gear" aria-hidden="true"></i> Konfigurasi Repository GitHub</strong>
                                    </div>
                                    <div class="panel-body">
                                        <?php echo form_open(admin_url('kv_suite/save_github_updater_settings')); ?>
                                        <div class="form-group">
                                            <label for="gh_repo">Repository GitHub (<code>owner/repo</code> atau URL GitHub) *</label>
                                            <input type="text" id="gh_repo" name="github_repo" class="form-control" value="<?php echo html_escape($updater_cfg['repo']); ?>" placeholder="Contoh: karyaveteran/crm-plakat" required />
                                            <small class="text-muted">Bisa diisi format <code>username/nama-repo</code> atau URL lengkap <code>https://github.com/username/nama-repo</code>.</small>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="gh_branch">Branch Utama</label>
                                                    <input type="text" id="gh_branch" name="github_branch" class="form-control" value="<?php echo html_escape($updater_cfg['branch']); ?>" placeholder="main" />
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label for="gh_mode">Sumber Pembaruan</label>
                                                    <select id="gh_mode" name="github_update_mode" class="form-control">
                                                        <option value="branch" <?php echo $updater_cfg['mode'] === 'branch' ? 'selected' : ''; ?>>Commit Terbaru di Branch</option>
                                                        <option value="release" <?php echo $updater_cfg['mode'] === 'release' ? 'selected' : ''; ?>>GitHub Release / Tag Terbaru</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label for="gh_token">GitHub Personal Access Token (Opsional untuk Repo Private)</label>
                                            <input type="password" id="gh_token" name="github_token" class="form-control" value="" placeholder="<?php echo $updater_cfg['has_token'] ? 'Token sudah tersimpan (kosongkan jika tidak ingin ubah)' : 'Kosongkan jika repository bersifat Public'; ?>" autocomplete="new-password" />
                                            <?php if ($updater_cfg['has_token']): ?>
                                            <div class="checkbox mtop5">
                                                <input type="checkbox" id="gh_clear_token" name="clear_github_token" value="1" />
                                                <label for="gh_clear_token">Hapus token tersimpan (ubah ke mode Public)</label>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Konfigurasi GitHub
                                        </button>
                                        <?php echo form_close(); ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Mekanisme Keamanan & File Dilindungi -->
                            <div class="col-md-6">
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <strong><i class="fa-solid fa-shield-halved text-success" aria-hidden="true"></i> Mekanisme Keamanan Pembaruan</strong>
                                    </div>
                                    <div class="panel-body">
                                        <ol style="padding-left:18px;margin-bottom:12px;line-height:1.6;">
                                            <li><strong>Backup Database Otomatis Wajib:</strong> Sebelum file apa pun diperbarui, sistem otomatis membuat arsip backup database <code>.zip</code> di folder <code>backups/</code>.</li>
                                            <li><strong>Verifikasi Integritas Arsip ZIP:</strong> Paket unduhan dari API resmi GitHub diverifikasi strukturnya di folder terisolasi sebelum disalin.</li>
                                            <li><strong>Perlindungan Konfigurasi &amp; Data Lokal:</strong> File/folder berikut <strong>tidak pernah ditimpa</strong> saat pembaruan:
                                                <div class="mtop5" style="display:flex;flex-wrap:wrap;gap:5px;">
                                                    <?php foreach ($protected_paths as $pp): ?>
                                                        <code><?php echo html_escape($pp); ?></code>
                                                    <?php endforeach; ?>
                                                </div>
                                            </li>
                                            <li><strong>Migrasi Database Otomatis:</strong> Skema tabel baru dari modul akan diterapkan otomatis secara aman tanpa menghapus data lama.</li>
                                        </ol>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Riwayat Pembaruan -->
                        <h5 class="bold mtop10 mbot10"><i class="fa-solid fa-list-check text-primary" aria-hidden="true"></i> Riwayat Pembaruan Sistem</h5>
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Repository &amp; Versi</th>
                                        <th>Ringkasan Perubahan</th>
                                        <th class="text-right">File Diperbarui</th>
                                        <th>Status Backup DB</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($updater_cfg['history'])): ?>
                                        <tr><td colspan="5" class="text-center text-muted">Belum ada riwayat pembaruan dari GitHub.</td></tr>
                                    <?php else: foreach ($updater_cfg['history'] as $h): ?>
                                        <tr>
                                            <td><?php echo html_escape($h['date'] ?? '-'); ?></td>
                                            <td><strong><?php echo html_escape(($h['repo'] ?? '-') . ' (' . ($h['version'] ?? ($h['ref'] ?? '-')) . ')'); ?></strong></td>
                                            <td><?php echo html_escape($h['title'] ?? '-'); ?></td>
                                            <td class="text-right"><strong><?php echo (int) ($h['files_copied'] ?? 0); ?></strong> file <small class="text-muted">(<?php echo (int) ($h['files_protected'] ?? 0); ?> dilindungi)</small></td>
                                            <td><span class="label label-success"><?php echo html_escape($h['backup_status'] ?? 'OK'); ?></span></td>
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
<?php init_tail(); ?>
<script>
$(function() {
    function esc(s) {
        return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    $('#kvCheckGhUpdateBtn').on('click', function() {
        var btn = $(this);
        var box = $('#kvGhCheckResult');
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Memeriksa GitHub...');
        box.html('<div class="alert alert-info"><i class="fa-solid fa-spinner fa-spin"></i> Menghubungi GitHub API untuk memeriksa pembaruan terbaru...</div>').show();

        $.post(admin_url + 'kv_suite/check_github_update', {}, function(resp) {
            var r = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (!r || !r.success) {
                box.html('<div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation"></i> ' + esc((r && r.message) ? r.message : 'Gagal memeriksa pembaruan.') + '</div>');
                return;
            }
            var badge = r.has_update
                ? '<span class="label label-warning" style="font-size:12px;">PEMBARUAN TERSEDIA</span>'
                : '<span class="label label-success" style="font-size:12px;">SUDAH VERSI TERBARU</span>';
            var html = '<div class="panel panel-default" style="border:1.5px solid var(--ay-blue-border)!important;">' +
                '<div class="panel-body">' +
                    '<div class="kv-page-head">' +
                        '<div class="kv-page-head-info">' +
                            '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">' + badge + ' <strong>' + esc(r.remote_version) + '</strong> <small class="text-muted">(' + esc(r.published_at) + ' oleh ' + esc(r.author) + ')</small></div>' +
                            '<h4 class="bold mtop10 mbot5">' + esc(r.title) + '</h4>' +
                            '<p class="text-muted no-mbot" style="white-space:pre-line;">' + esc(r.changelog) + '</p>' +
                        '</div>' +
                        '<div class="kv-page-head-actions">' +
                            '<a href="' + esc(r.html_url) + '" target="_blank" class="btn btn-default btn-sm"><i class="fa-brands fa-github"></i> Lihat di GitHub</a>' +
                            '<button type="button" id="kvApplyGhUpdateBtn" class="btn btn-success btn-sm" data-ref="' + esc(r.ref) + '"><i class="fa-solid fa-cloud-arrow-down"></i> Update Sekarang (Auto-Backup DB)</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>';
            box.html(html);
        }).fail(function() {
            box.html('<div class="alert alert-danger">Koneksi gagal saat menghubungi server lokal.</div>');
        }).always(function() {
            btn.prop('disabled', false).html('<i class="fa-solid fa-rotate"></i> Cek Pembaruan GitHub');
        });
    });

    $(document).on('click', '#kvApplyGhUpdateBtn', function() {
        var ref = $(this).attr('data-ref') || '';
        if (!confirm('Terapkan pembaruan dari GitHub (' + ref + ')?\n\nSistem akan otomatis membuat Backup Database terlebih dahulu dan melindungi seluruh konfigurasi serta folder uploads/.')) {
            return;
        }
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Sedang Backup &amp; Update...');
        $.post(admin_url + 'kv_suite/apply_github_update', { ref: ref, auto_backup_db: 1 }, function(resp) {
            var r = typeof resp === 'string' ? JSON.parse(resp) : resp;
            if (r && r.success) {
                alert_float('success', r.message || 'Pembaruan selesai!');
                $('#kvGhCheckResult').html('<div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> ' + esc(r.message) + ' <button type="button" class="btn btn-primary btn-xs mleft10" onclick="window.location.reload()">Muat Ulang Halaman</button></div>');
            } else {
                alert_float('danger', (r && r.message) ? r.message : 'Pembaruan gagal.');
                btn.prop('disabled', false).html('<i class="fa-solid fa-cloud-arrow-down"></i> Coba Update Lagi');
            }
        }).fail(function() {
            alert_float('danger', 'Terjadi kesalahan saat menerapkan pembaruan.');
            btn.prop('disabled', false).html('<i class="fa-solid fa-cloud-arrow-down"></i> Coba Update Lagi');
        });
    });
});
</script>
</body>
</html>
