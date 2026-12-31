<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-12">
        <div class="panel_s">
          <div class="panel-body">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
              <div>
                <h3 class="no-margin bold"><i class="fa-solid fa-file-import text-primary" aria-hidden="true"></i> Impor Data Pelanggan (CSV)</h3>
                <p class="text-muted mtop5 no-margin">Unggah daftar pelanggan atau reseller secara massal menggunakan berkas berformat CSV.</p>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                <?php echo $this->import->downloadSampleFormHtml(); ?>
                <a href="<?php echo admin_url('clients'); ?>" class="btn btn-default btn-sm"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Pelanggan</a>
              </div>
            </div>

            <?php echo $this->import->maxInputVarsWarningHtml(); ?>

            <div class="row">
              <!-- LEFT: Upload & Options Card -->
              <div class="col-md-5 mbot15">
                <div class="kv-act-panel" style="padding:20px;">
                  <h4 class="bold no-mtop mbot12"><i class="fa-solid fa-cloud-arrow-up text-primary" aria-hidden="true"></i> Unggah Berkas CSV</h4>
                  <?php echo form_open_multipart($this->uri->uri_string(), array('id' => 'import_form')); ?>
                  <?php echo form_hidden('clients_import', 'true'); ?>
                  <div class="form-group">
                    <label for="file_csv" class="control-label">Pilih Berkas CSV *</label>
                    <input type="file" name="file_csv" id="file_csv" class="form-control" accept=".csv" required />
                    <small class="text-muted">Gunakan format UTF-8 (.csv) sesuai contoh kolom di samping.</small>
                  </div>
                  <?php
                  if (is_admin() || get_option('staff_members_create_inline_customer_groups') == '1') {
                      echo render_select_with_input_group('groups_in[]', $groups, array('id', 'name'), 'Grup Pelanggan / Reseller', ($this->input->post('groups_in') ? $this->input->post('groups_in') : array()), '<a href="#" data-toggle="modal" data-target="#customer_group_modal"><i class="fa fa-plus"></i></a>', array('multiple' => true, 'data-actions-box' => true), array(), '', '', false);
                  } else {
                      echo render_select('groups_in[]', $groups, array('id', 'name'), 'Grup Pelanggan / Reseller', ($this->input->post('groups_in') ? $this->input->post('groups_in') : array()), array('multiple' => true, 'data-actions-box' => true), array(), '', '', false);
                  }
                  echo render_input('default_pass_all', 'Kata Sandi Bawaan untuk Semua Kontak (Opsional)', $this->input->post('default_pass_all'));
                  ?>
                  <div class="form-group mtop15 no-mbot" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="btn btn-primary import btn-import-submit" style="flex:1;"><i class="fa-solid fa-file-import" aria-hidden="true"></i> Impor Sekarang</button>
                    <button type="button" class="btn btn-default simulate btn-import-submit" style="flex:1;"><i class="fa-solid fa-vial" aria-hidden="true"></i> Simulasi Impor</button>
                  </div>
                  <?php echo form_close(); ?>
                </div>
              </div>

              <!-- RIGHT: Guidelines & Sample Preview -->
              <div class="col-md-7">
                <div class="alert alert-info mbot15" style="border-radius:14px;">
                  <strong><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Panduan Singkat Impor:</strong>
                  <ol style="margin:6px 0 0 18px;padding:0;line-height:1.6;">
                    <li>Klik tombol <strong>Unduh Contoh</strong> di kanan atas untuk mendapatkan format kolom resmi.</li>
                    <li>Isi minimal kolom <strong>Nama Depan</strong>, <strong>Nama Belakang</strong>, <strong>Email</strong>, <strong>Perusahaan / Nama</strong>, dan <strong>No. Telepon</strong>.</li>
                    <li>Gunakan <strong>Simulasi Impor</strong> terlebih dahulu untuk memeriksa kebenaran data sebelum disimpan.</li>
                  </ol>
                </div>

                <?php if (!$this->import->isSimulation()) { ?>
                  <div class="table-responsive">
                    <?php echo $this->import->createSampleTableHtml(); ?>
                  </div>
                <?php } else { ?>
                  <?php echo $this->import->simulationDataInfo(); ?>
                  <div class="table-responsive">
                    <?php echo $this->import->createSampleTableHtml(true); ?>
                  </div>
                <?php } ?>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php $this->load->view('admin/clients/client_group'); ?>
<?php init_tail(); ?>
<script src="<?php echo base_url('assets/plugins/jquery-validation/additional-methods.min.js'); ?>"></script>
<script>
 $(function(){
   appValidateForm($('#import_form'), {file_csv: {required: true, extension: "csv"}});
 });
</script>
</body>
</html>
