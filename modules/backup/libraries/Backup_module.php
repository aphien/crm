<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Reliable PHP 8.3 & Windows/Linux Database Backup Engine for Karya Veteran CRM.
 * Primary: Portable mariadb-dump / mysqldump piped cleanly to .zip (or .sql).
 * Fallback: Streaming pure-PHP mysqli SQL dumper zipped via ZipArchive (zero CI3 dbutil deprecation issues).
 */
class Backup_module
{
    private $ci;
    private $lastError = '';

    public function __construct()
    {
        $this->ci = &get_instance();
    }

    public function get_last_error()
    {
        return $this->lastError;
    }

    public function is_auto_backup_due()
    {
        if ((string) get_option('auto_backup_enabled') !== '1') {
            return false;
        }
        $everyDays = max(1, (int) get_option('auto_backup_every'));
        $targetHour = (int) get_option('auto_backup_hour');
        if ($targetHour < 0 || $targetHour > 23) {
            $targetHour = 6;
        }
        $lastTs = (int) get_option('last_auto_backup');
        $now = time();
        $intervalSec = $everyDays * 86400;

        if ($lastTs <= 0) {
            return ((int) date('G', $now) >= $targetHour) || true;
        }
        if (($now - $lastTs) < $intervalSec) {
            return false;
        }
        // Run once current hour reaches scheduled hour, or immediately if overdue by > 24h
        return ((int) date('G', $now) >= $targetHour) || (($now - $lastTs) >= ($intervalSec + 3600));
    }

    public function get_next_auto_backup_timestamp()
    {
        if ((string) get_option('auto_backup_enabled') !== '1') {
            return null;
        }
        $everyDays = max(1, (int) get_option('auto_backup_every'));
        $targetHour = (int) get_option('auto_backup_hour');
        if ($targetHour < 0 || $targetHour > 23) {
            $targetHour = 6;
        }
        $lastTs = (int) get_option('last_auto_backup');
        if ($lastTs <= 0) {
            return time();
        }
        $nextDay = strtotime('+' . $everyDays . ' days', $lastTs);
        return mktime($targetHour, 0, 0, (int) date('n', $nextDay), (int) date('j', $nextDay), (int) date('Y', $nextDay));
    }

    public function make_backup_db($manual = false)
    {
        $this->lastError = '';
        if (!$manual && !$this->is_auto_backup_due()) {
            return false;
        }

        $this->create_backup_directory();
        if (!is_dir(BACKUPS_FOLDER) || !is_writable(BACKUPS_FOLDER)) {
            $this->lastError = 'Folder backups/ tidak dapat ditulisi.';
            return false;
        }

        $dbVer = wordwrap((string) $this->ci->app->get_current_db_version(), 1, '-', true);
        $stamp = date('Y-m-d-H-i-s');
        $prefixTag = $manual ? 'manual' : 'auto';
        $sqlFilename = "kv_backup_{$prefixTag}_{$stamp}-v{$dbVer}.sql";
        $tempSqlPath = BACKUPS_FOLDER . $sqlFilename;

        $dumped = $this->dump_via_binary($tempSqlPath);
        if (!$dumped) {
            $dumped = $this->dump_via_php_mysqli($tempSqlPath);
        }

        if (!$dumped || !is_file($tempSqlPath) || filesize($tempSqlPath) < 128) {
            @unlink($tempSqlPath);
            if ($this->lastError === '') {
                $this->lastError = 'Gagal membuat file SQL backup database.';
            }
            log_activity('Database Backup GAGAL [' . $this->lastError . ']', null);
            return false;
        }

        $finalFilename = $sqlFilename;
        if (class_exists('ZipArchive')) {
            $zipFilename = "kv_backup_{$prefixTag}_{$stamp}-v{$dbVer}.zip";
            $zipPath = BACKUPS_FOLDER . $zipFilename;
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                $zip->addFile($tempSqlPath, $sqlFilename);
                $zip->close();
                if (is_file($zipPath) && filesize($zipPath) > 100) {
                    @unlink($tempSqlPath);
                    $finalFilename = $zipFilename;
                }
            }
        }

        log_activity('Database Backup [' . $finalFilename . '] (' . ($manual ? 'Manual' : 'Otomatis') . ')', null);

        if (!$manual) {
            update_option('last_auto_backup', time());
        }

        $this->maybe_delete_old_backups();
        return true;
    }

    public function get_backup_manager_name()
    {
        $bin = $this->find_dump_binary();
        if ($bin !== '') {
            return 'MariaDB/MySQL Dump + ZipArchive (' . basename($bin) . ')';
        }
        return 'PHP MySQLi Streaming Dumper + ZipArchive';
    }

    private function find_dump_binary()
    {
        $candidates = [
            dirname(FCPATH, 2) . DIRECTORY_SEPARATOR . '.runtime' . DIRECTORY_SEPARATOR . 'mariadb' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'mariadb-dump.exe',
            dirname(FCPATH, 2) . DIRECTORY_SEPARATOR . '.runtime' . DIRECTORY_SEPARATOR . 'mariadb' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'mysqldump.exe',
            'D:\\Tool\\crm\\.runtime\\mariadb\\bin\\mariadb-dump.exe',
            'D:\\Tool\\crm\\.runtime\\mariadb\\bin\\mysqldump.exe',
            '/usr/bin/mariadb-dump',
            '/usr/bin/mysqldump',
        ];
        foreach ($candidates as $c) {
            if (is_file($c)) {
                return $c;
            }
        }
        return '';
    }

    private function dump_via_binary($targetSqlPath)
    {
        $bin = $this->find_dump_binary();
        if ($bin === '' || !function_exists('proc_open')) {
            return false;
        }

        $host = (string) APP_DB_HOSTNAME;
        $port = 3306;
        if (strpos($host, ':') !== false) {
            $parts = explode(':', $host, 2);
            $host = $parts[0];
            $port = (int) ($parts[1] ?: 3306);
        }

        $args = [
            $bin,
            '--host=' . $host,
            '--port=' . $port,
            '--user=' . (string) APP_DB_USERNAME,
            '--password=' . (string) APP_DB_PASSWORD,
            '--single-transaction',
            '--quick',
            '--routines',
            '--triggers',
            '--default-character-set=utf8mb4',
            '--result-file=' . $targetSqlPath,
            (string) APP_DB_NAME,
        ];

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proc = @proc_open($args, $descriptors, $pipes);
        if (!is_resource($proc)) {
            return false;
        }
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        $errOut = trim((string) stream_get_contents($pipes[2]));
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($proc);

        if ($exitCode === 0 && is_file($targetSqlPath) && filesize($targetSqlPath) > 256) {
            return true;
        }
        if ($errOut !== '') {
            $this->lastError = $errOut;
        }
        return false;
    }

    private function dump_via_php_mysqli($targetSqlPath)
    {
        @set_time_limit(300);
        $conn = $this->ci->db->conn_id;
        if (!$conn instanceof mysqli) {
            $this->lastError = 'Koneksi mysqli tidak tersedia.';
            return false;
        }

        $fp = @fopen($targetSqlPath, 'wb');
        if (!$fp) {
            $this->lastError = 'Tidak dapat membuka file output SQL.';
            return false;
        }

        fwrite($fp, "-- Karya Veteran CRM SQL Backup\n");
        fwrite($fp, "-- Generated: " . date('Y-m-d H:i:s') . "\n");
        fwrite($fp, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

        $tablesRes = $conn->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"');
        if (!$tablesRes) {
            fclose($fp);
            $this->lastError = $conn->error;
            return false;
        }

        while ($tRow = $tablesRes->fetch_row()) {
            $table = $tRow[0];
            $escTable = str_replace('`', '``', $table);
            $createRes = $conn->query("SHOW CREATE TABLE `{$escTable}`");
            if (!$createRes) {
                continue;
            }
            $cRow = $createRes->fetch_row();
            fwrite($fp, "DROP TABLE IF EXISTS `{$escTable}`;\n");
            fwrite($fp, $cRow[1] . ";\n\n");

            $dataRes = $conn->query("SELECT * FROM `{$escTable}`", MYSQLI_USE_RESULT);
            if ($dataRes) {
                while ($row = $dataRes->fetch_row()) {
                    $vals = [];
                    foreach ($row as $v) {
                        if ($v === null) {
                            $vals[] = 'NULL';
                        } else {
                            $vals[] = "'" . $conn->real_escape_string((string) $v) . "'";
                        }
                    }
                    fwrite($fp, "INSERT INTO `{$escTable}` VALUES(" . implode(',', $vals) . ");\n");
                }
                $dataRes->free();
                fwrite($fp, "\n");
            }
        }
        $tablesRes->free();

        fwrite($fp, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($fp);
        return true;
    }

    public function create_backup_directory()
    {
        if (!is_dir(BACKUPS_FOLDER)) {
            @mkdir(BACKUPS_FOLDER, 0755, true);
        }
        $idx = rtrim(BACKUPS_FOLDER, '/\\') . DIRECTORY_SEPARATOR . 'index.html';
        if (!is_file($idx)) {
            @file_put_contents($idx, '');
        }
        $ht = rtrim(BACKUPS_FOLDER, '/\\') . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Order Deny,Allow\nDeny from all\n");
        }
    }

    public function maybe_delete_old_backups()
    {
        $deleteDays = (int) get_option('delete_backups_older_then');
        if ($deleteDays <= 0) {
            return;
        }
        $this->ci->load->helper('file');
        $backups = list_files(BACKUPS_FOLDER);
        $cutoff = $deleteDays * 86400;
        foreach ($backups as $b) {
            if ($b === 'index.html' || $b === '.htaccess') {
                continue;
            }
            $full = BACKUPS_FOLDER . $b;
            if (is_file($full) && (time() - filemtime($full)) > $cutoff) {
                @unlink($full);
            }
        }
    }
}
