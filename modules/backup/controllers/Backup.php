<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Backup extends AdminController
{
    public function __construct()
    {
        parent::__construct();

        if (!is_admin() && !has_permission('kv_backup', '', 'view')) {
            access_denied('Backup');
        }
    }

    public function download($attachment)
    {
        $this->load->helper('download');

        $path = $this->get_path($attachment);

        if ($path !== '' && is_file($path)) {
            force_download($path, null);
        } else {
            set_alert('warning', 'File backup tidak ditemukan.');
            redirect(admin_url('backup'));
        }
    }

    /* Database back up functions */
    public function index()
    {
        $this->load->library('backup/backup_module');
        $this->backup_module->create_backup_directory();
        $data['title']            = 'Backup Otomatis & Database';
        $data['backup_manager']   = $this->backup_module->get_backup_manager_name();
        $data['auto_enabled']     = (string) get_option('auto_backup_enabled') === '1';
        $data['auto_every']       = max(1, (int) get_option('auto_backup_every'));
        $data['auto_hour']        = (int) get_option('auto_backup_hour');
        $data['delete_older']     = (int) get_option('delete_backups_older_then');
        $data['last_auto_backup'] = (int) get_option('last_auto_backup');
        $data['next_auto_backup'] = $this->backup_module->get_next_auto_backup_timestamp();
        $this->load->view('backup', $data);
    }

    public function make_backup_db()
    {
        hooks()->do_action('before_make_backup');

        $this->load->library('backup/backup_module');
        $this->backup_module->create_backup_directory();

        if (!is_really_writable(BACKUPS_FOLDER)) {
            set_alert('danger', 'Folder /backups tidak dapat ditulisi. Periksa izin direktori.');
            redirect(admin_url('backup'));
            return;
        }

        $success = $this->backup_module->make_backup_db(true);

        if ($success) {
            set_alert('success', 'Backup database berhasil dibuat dan dikompresi ke format ZIP.');
        } else {
            set_alert('danger', 'Gagal membuat backup database: ' . ($this->backup_module->get_last_error() ?: 'Kesalahan tidak diketahui.'));
        }

        redirect(admin_url('backup'));
    }

    public function run_auto_backup_now()
    {
        if (!is_admin()) {
            access_denied('Backup');
        }
        $this->load->library('backup/backup_module');
        $this->backup_module->create_backup_directory();
        // Force run an auto-tagged backup and update last_auto_backup timestamp
        $ok = $this->backup_module->make_backup_db(true);
        if ($ok) {
            update_option('last_auto_backup', time());
            set_alert('success', 'Uji Backup Otomatis berhasil dijalankan dan jadwal diperbarui.');
        } else {
            set_alert('danger', 'Uji Backup Otomatis gagal: ' . ($this->backup_module->get_last_error() ?: 'Cek koneksi database.'));
        }
        redirect(admin_url('backup'));
    }

    public function update_auto_backup_options()
    {
        if (!is_admin()) {
            access_denied('Backup');
        }
        hooks()->do_action('before_update_backup_options');

        if ($this->input->post()) {
            $_post   = $this->input->post();
            $enabled = isset($_post['settings']['auto_backup_enabled']) ? (string) $_post['settings']['auto_backup_enabled'] : '0';
            $every   = max(1, (int) $this->input->post('auto_backup_every'));
            $older   = max(0, (int) $this->input->post('delete_backups_older_then'));
            $hour    = max(0, min(23, (int) $this->input->post('auto_backup_hour')));

            update_option('auto_backup_enabled', $enabled);
            update_option('auto_backup_every', $every);
            update_option('delete_backups_older_then', $older);
            update_option('auto_backup_hour', $hour);

            set_alert('success', 'Pengaturan Backup Otomatis berhasil disimpan.');
        }
        redirect(admin_url('backup'));
    }

    public function delete($backup)
    {
        if (!is_admin()) {
            access_denied('Backup');
        }
        $path = $this->get_path($backup);

        if ($path !== '' && is_file($path) && @unlink($path)) {
            set_alert('success', 'File backup berhasil dihapus.');
        } else {
            set_alert('warning', 'File backup tidak ditemukan atau gagal dihapus.');
        }

        redirect(admin_url('backup'));
    }

    private function get_path($name)
    {
        $clean = basename(rawurldecode((string) $name));
        if ($clean === '' || $clean === '.' || $clean === '..' || $clean === 'index.html' || $clean === '.htaccess') {
            return '';
        }
        $base = BACKUPS_FOLDER . $clean;

        if (is_file($base . '.zip')) {
            return $base . '.zip';
        }
        if (is_file($base . '.sql.gz')) {
            return $base . '.sql.gz';
        }
        if (is_file($base . '.sql')) {
            return $base . '.sql';
        }
        if (is_file($base)) {
            return $base;
        }
        return '';
    }
}
