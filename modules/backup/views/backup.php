<?php defined('BASEPATH') or exit('No direct script access allowed');
$rawBackups = is_dir(BACKUPS_FOLDER) ? list_files(BACKUPS_FOLDER) : [];
$backups = [];
$totalBytes = 0;
foreach ($rawBackups as $b) {
    if ($b === 'index.html' || $b === '.htaccess') {
        continue;
    }
    $fp = BACKUPS_FOLDER . $b;
    if (is_file($fp)) {
        $sz = (int) filesize($fp);
        $totalBytes += $sz;
        $backups[] = [
            'file'  => $b,
            'stem'  => preg_replace('/\.(zip|sql\.gz|sql)$/i', '', $b),
            'size'  => $sz,
            'mtime' => (int) filemtime($fp),
        ];
    }
}
usort($backups, function ($a, $b) { return $b['mtime'] <=> $a['mtime']; });
?>
<?php init_head(); ?>
<div id="wrapper">
	<div class="content">
		<div class="row">
			<div class="col-md-12">
				<div class="panel_s">
					<div class="panel-body">
						<div class="kv-page-head">
							<div class="kv-page-head-info">
								<h4 class="no-margin bold"><i class="fa-solid fa-database text-primary" aria-hidden="true"></i> <?php echo html_escape($title); ?></h4>
								<p class="text-muted mtop5 no-margin">Cadangkan seluruh database CRM ke file ZIP terkompresi dan jadwalkan backup otomatis harian/mingguan.</p>
							</div>
							<div class="kv-page-head-actions">
								<a href="<?php echo admin_url('backup/make_backup_db'); ?>" class="btn btn-primary btn-sm">
									<i class="fa-solid fa-cloud-arrow-down" aria-hidden="true"></i> Buat Backup Sekarang
								</a>
								<?php if (is_admin()): ?>
								<button type="button" data-toggle="modal" data-target="#auto_backup_config" class="btn btn-default btn-sm">
									<i class="fa-solid fa-clock" aria-hidden="true"></i> Atur Backup Otomatis
								</button>
								<a href="<?php echo admin_url('backup/run_auto_backup_now'); ?>" class="btn btn-info btn-sm kv-hide-mobile" title="Uji &amp; jalankan jadwal backup otomatis sekarang">
									<i class="fa-solid fa-play" aria-hidden="true"></i> Uji Backup Otomatis
								</a>
								<?php endif; ?>
							</div>
						</div>
						<hr class="hr-panel-heading" />

						<!-- Ringkasan Status Backup Otomatis & Mesin -->
						<div class="kv-pay-kpi-grid mbot15">
							<div class="kv-pay-kpi">
								<span class="kv-pay-kpi-ic <?php echo $auto_enabled ? 'is-green' : 'is-amber'; ?>" aria-hidden="true"><i class="fa-solid fa-rotate"></i></span>
								<div>
									<div class="kv-pay-kpi-lbl">Backup Otomatis</div>
									<div class="kv-pay-kpi-val"><?php echo $auto_enabled ? 'Aktif' : 'Nonaktif'; ?></div>
									<div class="kv-pay-kpi-sub"><?php echo $auto_enabled ? ('Setiap ' . $auto_every . ' hari pukul ' . str_pad((string)$auto_hour, 2, '0', STR_PAD_LEFT) . ':00') : 'Klik "Atur Backup Otomatis" untuk aktifkan'; ?></div>
								</div>
							</div>
							<div class="kv-pay-kpi">
								<span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-solid fa-calendar-check"></i></span>
								<div>
									<div class="kv-pay-kpi-lbl">Backup Otomatis Terakhir</div>
									<div class="kv-pay-kpi-val" style="font-size:15px;"><?php echo $last_auto_backup > 0 ? date('d/m/Y H:i', $last_auto_backup) : 'Belum pernah'; ?></div>
									<div class="kv-pay-kpi-sub"><?php echo $next_auto_backup ? ('Berikutnya: ' . date('d/m/Y H:i', $next_auto_backup)) : 'Jadwal belum aktif'; ?></div>
								</div>
							</div>
							<div class="kv-pay-kpi">
								<span class="kv-pay-kpi-ic is-green" aria-hidden="true"><i class="fa-solid fa-file-zipper"></i></span>
								<div>
									<div class="kv-pay-kpi-lbl">Arsip Tersimpan</div>
									<div class="kv-pay-kpi-val"><?php echo count($backups); ?> file</div>
									<div class="kv-pay-kpi-sub">Total: <?php echo bytesToSize('', $totalBytes); ?> | Retensi: <?php echo $delete_older > 0 ? ($delete_older . ' hari') : 'Simpan permanen'; ?></div>
								</div>
							</div>
							<div class="kv-pay-kpi">
								<span class="kv-pay-kpi-ic" aria-hidden="true"><i class="fa-solid fa-server"></i></span>
								<div>
									<div class="kv-pay-kpi-lbl">Mesin Backup</div>
									<div class="kv-pay-kpi-val" style="font-size:13.5px;"><?php echo html_escape($backup_manager); ?></div>
									<div class="kv-pay-kpi-sub">PHP <?php echo PHP_VERSION; ?> siap &amp; terverifikasi</div>
								</div>
							</div>
						</div>

						<div class="table-responsive">
							<table class="table table-striped table-bordered dt-table" data-order-col="2" data-order-type="desc">
								<thead>
									<tr>
										<th>Nama File Backup</th>
										<th class="text-right">Ukuran</th>
										<th>Tanggal Dibuat</th>
										<th class="text-center">Aksi</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($backups as $bk): ?>
									<tr>
										<td>
											<a href="<?php echo admin_url('backup/download/' . rawurlencode($bk['stem'])); ?>" class="bold">
												<i class="fa-solid fa-file-zipper text-primary" aria-hidden="true"></i> <?php echo html_escape($bk['file']); ?>
											</a>
										</td>
										<td class="text-right"><?php echo bytesToSize('', $bk['size']); ?></td>
										<td data-order="<?php echo date('Y-m-d H:i:s', $bk['mtime']); ?>">
											<?php echo date('d/m/Y H:i:s', $bk['mtime']); ?>
										</td>
										<td class="text-center">
											<div class="kv-row-actions">
												<a href="<?php echo admin_url('backup/download/' . rawurlencode($bk['stem'])); ?>" class="btn btn-default btn-xs" title="Unduh File Backup">
													<i class="fa-solid fa-download" aria-hidden="true"></i> Unduh
												</a>
												<?php if (is_admin()): ?>
												<a href="<?php echo admin_url('backup/delete/' . rawurlencode($bk['stem'])); ?>" class="btn btn-danger btn-xs _delete" title="Hapus Backup">
													<i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus
												</a>
												<?php endif; ?>
											</div>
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
</div>
<div class="modal fade" id="auto_backup_config" tabindex="-1" role="dialog" aria-labelledby="autoBackupModalTitle">
	<div class="modal-dialog" role="document">
		<?php echo form_open(admin_url('backup/update_auto_backup_options')); ?>
		<div class="modal-content">
			<div class="modal-header">
				<h4 class="modal-title" id="autoBackupModalTitle"><i class="fa-solid fa-clock" aria-hidden="true"></i> Pengaturan Backup Otomatis</h4>
				<button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
			</div>
			<div class="modal-body">
				<?php echo render_yes_no_option('auto_backup_enabled','Aktifkan Backup Database Otomatis'); ?>
				<div class="form-group">
					<label for="auto_backup_hour">Jam Pelaksanaan Backup (0 - 23)</label>
					<input type="number" id="auto_backup_hour" name="auto_backup_hour" class="form-control" value="<?php echo (int) $auto_hour; ?>" min="0" max="23" required />
					<small class="text-muted">Contoh: 6 untuk jam 06:00 pagi, 18 untuk jam 18:00 sore. Backup otomatis berjalan langsung saat admin/staf mengakses CRM setelah jam jadwal tercapai.</small>
				</div>
				<div class="form-group">
					<label for="auto_backup_every">Ulangi Setiap (Hari)</label>
					<input type="number" id="auto_backup_every" name="auto_backup_every" class="form-control" value="<?php echo (int) $auto_every; ?>" min="1" max="365" required />
					<small class="text-muted">Isi 1 untuk harian, 7 untuk mingguan.</small>
				</div>
				<div class="form-group no-mbot">
					<label for="delete_backups_older_then">Hapus Otomatis Backup Lebih Lama Dari (Hari)</label>
					<input type="number" id="delete_backups_older_then" name="delete_backups_older_then" class="form-control" value="<?php echo (int) $delete_older; ?>" min="0" max="3650" required />
					<small class="text-muted">Isi 0 jika tidak ingin menghapus arsip lama secara otomatis.</small>
				</div>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-default" data-dismiss="modal">Batal</button>
				<button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Simpan Jadwal</button>
			</div>
		</div>
		<?php echo form_close(); ?>
	</div>
</div>
<?php init_tail(); ?>
</body>
</html>
