<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$company_logo      = get_option('company_logo');
$company_logo_dark = get_option('company_logo_dark');
$favicon           = get_option('favicon');
?>
<div class="row">
	<div class="col-md-12">
		<h4 class="bold no-mtop mbot15"><i class="fa-solid fa-images text-primary" aria-hidden="true"></i> Logo Perusahaan &amp; Favicon</h4>
		<div class="row">
			<!-- Logo Utama (Mode Terang) -->
			<div class="col-md-4 mbot15">
				<div class="kv-logo-setting-card">
					<div class="kv-logo-setting-title">Logo Utama (Mode Terang)</div>
					<div class="kv-logo-setting-preview is-light">
						<?php if ($company_logo != '') { ?>
							<img src="<?php echo base_url('uploads/company/' . $company_logo); ?>" alt="Logo Utama" />
						<?php } else { ?>
							<span class="text-muted">Belum ada logo</span>
						<?php } ?>
					</div>
					<?php if ($company_logo != '') { ?>
						<?php if (has_permission('settings', '', 'delete')) { ?>
							<a href="<?php echo admin_url('settings/remove_company_logo'); ?>" class="btn btn-danger btn-xs btn-block _delete mtop10"><i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Logo Utama</a>
						<?php } ?>
					<?php } else { ?>
						<input type="file" name="company_logo" class="form-control input-sm mtop10" accept=".png,.jpg,.jpeg,.webp,.svg" />
					<?php } ?>
				</div>
			</div>

			<!-- Logo Gelap / Dokumen PDF -->
			<div class="col-md-4 mbot15">
				<div class="kv-logo-setting-card">
					<div class="kv-logo-setting-title">Logo Dokumen PDF &amp; Header</div>
					<div class="kv-logo-setting-preview is-light">
						<?php if ($company_logo_dark != '') { ?>
							<img src="<?php echo base_url('uploads/company/' . $company_logo_dark); ?>" alt="Logo PDF" />
						<?php } else { ?>
							<span class="text-muted">Belum ada logo</span>
						<?php } ?>
					</div>
					<?php if ($company_logo_dark != '') { ?>
						<?php if (has_permission('settings', '', 'delete')) { ?>
							<a href="<?php echo admin_url('settings/remove_company_logo/dark'); ?>" class="btn btn-danger btn-xs btn-block _delete mtop10"><i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Logo PDF</a>
						<?php } ?>
					<?php } else { ?>
						<input type="file" name="company_logo_dark" class="form-control input-sm mtop10" accept=".png,.jpg,.jpeg,.webp,.svg" />
					<?php } ?>
				</div>
			</div>

			<!-- Favicon -->
			<div class="col-md-4 mbot15">
				<div class="kv-logo-setting-card">
					<div class="kv-logo-setting-title">Favicon Tab Browser</div>
					<div class="kv-logo-setting-preview is-light">
						<?php if ($favicon != '') { ?>
							<img src="<?php echo base_url('uploads/company/' . $favicon); ?>" alt="Favicon" style="max-height:44px;" />
						<?php } else { ?>
							<span class="text-muted">Belum ada favicon</span>
						<?php } ?>
					</div>
					<?php if ($favicon != '') { ?>
						<?php if (has_permission('settings', '', 'delete')) { ?>
							<a href="<?php echo admin_url('settings/remove_fv'); ?>" class="btn btn-danger btn-xs btn-block _delete mtop10"><i class="fa-solid fa-trash" aria-hidden="true"></i> Hapus Favicon</a>
						<?php } ?>
					<?php } else { ?>
						<input type="file" name="favicon" class="form-control input-sm mtop10" accept=".png,.ico,.jpg,.jpeg" />
					<?php } ?>
				</div>
			</div>
		</div>

		<hr />
		<h4 class="bold mbot15"><i class="fa-solid fa-building text-primary" aria-hidden="true"></i> Identitas Perusahaan &amp; Sistem</h4>
		<div class="row">
			<div class="col-md-6">
				<?php $attrs = (get_option('companyname') != '' ? array() : array('autofocus' => true)); ?>
				<?php echo render_input('settings[companyname]', 'Nama Perusahaan', get_option('companyname'), 'text', $attrs); ?>
			</div>
			<div class="col-md-6">
				<?php echo render_input('settings[main_domain]', 'Domain Utama Website', get_option('main_domain')); ?>
			</div>
		</div>
		<div class="row">
			<div class="col-md-12">
				<?php echo render_input('settings[allowed_files]', 'Ekstensi Berkas Unggahan yang Diizinkan', get_option('allowed_files')); ?>
			</div>
		</div>
	</div>
</div>
