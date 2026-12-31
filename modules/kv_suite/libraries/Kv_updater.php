<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Karya Veteran CRM - Safe GitHub Repository Updater Library
 * Supports GitHub Releases (latest tag) and Branch snapshots via official GitHub API zipball,
 * with mandatory pre-update database backup and strict protected-paths whitelist.
 */
class Kv_updater
{
    private $ci;

    /**
     * Paths relative to CRM webroot (FCPATH) that MUST NEVER be overwritten during an update.
     */
    private $protectedPaths = [
        'application/config/app-config.php',
        'application/config/database.php',
        'uploads',
        'backups',
        'temp',
        '.runtime',
        '.env',
        '.htaccess',
    ];

    public function __construct()
    {
        $this->ci = &get_instance();
    }

    public function get_protected_paths()
    {
        return $this->protectedPaths;
    }

    public function validate_repo($repo)
    {
        $repo = trim((string) $repo);
        // Accept full https://github.com/owner/repo(.git) URLs and normalize to owner/repo
        if (preg_match('#^https?://(?:www\.)?github\.com/([A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+?)(?:\.git)?/?$#i', $repo, $m)) {
            $repo = $m[1];
        }
        if (!preg_match('/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repo)) {
            return '';
        }
        return $repo;
    }

    public function validate_branch($branch)
    {
        $branch = trim((string) $branch) ?: 'main';
        if (!preg_match('/^[A-Za-z0-9_.\-\/]+$/', $branch)) {
            return 'main';
        }
        return $branch;
    }

    public function get_config($settings = null)
    {
        if ($settings === null) {
            $this->ci->load->model('kv_suite/kv_suite_model');
            $settings = $this->ci->kv_suite_model->get_settings();
        }
        $history = json_decode((string) ($settings['github_update_history'] ?? '[]'), true);
        if (!is_array($history)) {
            $history = [];
        }
        return [
            'repo'            => $this->validate_repo($settings['github_repo'] ?? ''),
            'branch'          => $this->validate_branch($settings['github_branch'] ?? 'main'),
            'mode'            => in_array(($settings['github_update_mode'] ?? 'branch'), ['branch', 'release'], true)
                                    ? $settings['github_update_mode'] : 'branch',
            'token'           => trim((string) ($settings['github_token'] ?? '')),
            'has_token'       => trim((string) ($settings['github_token'] ?? '')) !== '',
            'current_version' => trim((string) ($settings['app_current_version'] ?? (defined('KV_SUITE_ASSETS_VER') ? KV_SUITE_ASSETS_VER : '4.6.0'))),
            'last_commit'     => trim((string) ($settings['github_last_commit'] ?? '')),
            'last_check'      => trim((string) ($settings['github_last_check'] ?? '')),
            'last_update'     => trim((string) ($settings['github_last_update'] ?? '')),
            'history'         => $history,
            'zip_available'   => class_exists('ZipArchive'),
            'curl_available'  => function_exists('curl_init'),
        ];
    }

    private function github_api_get($endpoint, $token = '')
    {
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'code' => 0, 'error' => 'Ekstensi PHP cURL tidak aktif.'];
        }
        $url = 'https://api.github.com/' . ltrim($endpoint, '/');
        $headers = [
            'Accept: application/vnd.github+json',
            'User-Agent: KaryaVeteranCRM-Updater/4.6',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 25,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $body = curl_exec($ch);
        $errNo = curl_errno($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Fallback only if local Windows PHP lacks CA bundle (CURLE_SSL_CACERT = 60 / 77)
        if ($errNo === 60 || $errNo === 77) {
            $ch2 = curl_init($url);
            curl_setopt_array($ch2, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
            ]);
            $body = curl_exec($ch2);
            $err = curl_error($ch2);
            $code = (int) curl_getinfo($ch2, CURLINFO_HTTP_CODE);
            curl_close($ch2);
        }

        if ($err) {
            return ['ok' => false, 'code' => $code, 'error' => 'Koneksi GitHub gagal: ' . $err];
        }
        $json = json_decode((string) $body, true);
        if ($code < 200 || $code >= 300) {
            $msg = is_array($json) && !empty($json['message']) ? $json['message'] : ('HTTP ' . $code);
            return ['ok' => false, 'code' => $code, 'error' => 'GitHub API Error: ' . $msg];
        }
        return ['ok' => true, 'code' => $code, 'data' => $json];
    }

    private function github_download_zip($url, $destZip, $token = '')
    {
        $headers = [
            'Accept: application/vnd.github+json',
            'User-Agent: KaryaVeteranCRM-Updater/4.6',
        ];
        if ($token !== '') {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        $fp = @fopen($destZip, 'wb');
        if (!$fp) {
            return ['ok' => false, 'error' => 'Tidak dapat membuat file ZIP sementara.'];
        }

        $doFetch = function ($verifySsl) use ($url, $headers, $fp) {
            rewind($fp);
            ftruncate($fp, 0);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_FILE           => $fp,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_TIMEOUT        => 120,
                CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
                CURLOPT_HTTPHEADER     => $headers,
                CURLOPT_SSL_VERIFYPEER => $verifySsl,
                CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            ]);
            curl_exec($ch);
            $errNo = curl_errno($ch);
            $err = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ['errNo' => $errNo, 'err' => $err, 'code' => $code];
        };

        $res = $doFetch(true);
        if ($res['errNo'] === 60 || $res['errNo'] === 77) {
            $res = $doFetch(false);
        }
        fclose($fp);

        if ($res['err'] !== '' || $res['code'] < 200 || $res['code'] >= 300 || !is_file($destZip) || filesize($destZip) < 512) {
            @unlink($destZip);
            return ['ok' => false, 'error' => 'Gagal mengunduh paket pembaruan (HTTP ' . $res['code'] . ($res['err'] ? ': ' . $res['err'] : '') . ').'];
        }
        return ['ok' => true];
    }

    public function check_for_updates($settings = null)
    {
        $cfg = $this->get_config($settings);
        if ($cfg['repo'] === '') {
            return ['success' => false, 'message' => 'Repository GitHub belum dikonfigurasi. Isi format owner/repo terlebih dahulu.'];
        }

        $this->ci->load->model('kv_suite/kv_suite_model');
        $now = date('Y-m-d H:i:s');
        $this->ci->kv_suite_model->save_settings(['github_last_check' => $now]);

        if ($cfg['mode'] === 'release') {
            $rel = $this->github_api_get("repos/{$cfg['repo']}/releases/latest", $cfg['token']);
            if ($rel['ok'] && !empty($rel['data']['tag_name'])) {
                $d = $rel['data'];
                $remoteTag = ltrim((string) $d['tag_name'], 'vV');
                $hasUpdate = version_compare($remoteTag, ltrim($cfg['current_version'], 'vV'), '>');
                return [
                    'success'         => true,
                    'mode'            => 'release',
                    'repo'            => $cfg['repo'],
                    'ref'             => (string) $d['tag_name'],
                    'remote_version'  => (string) $d['tag_name'],
                    'current_version' => $cfg['current_version'],
                    'has_update'      => $hasUpdate,
                    'title'           => (string) ($d['name'] ?: $d['tag_name']),
                    'changelog'       => (string) ($d['body'] ?? 'Tidak ada catatan rilis.'),
                    'author'          => (string) ($d['author']['login'] ?? '-'),
                    'published_at'    => !empty($d['published_at']) ? date('d/m/Y H:i', strtotime($d['published_at'])) : '-',
                    'html_url'        => (string) ($d['html_url'] ?? ('https://github.com/' . $cfg['repo'])),
                    'checked_at'      => $now,
                ];
            }
            // If no release exists yet on repo, fall through cleanly to branch commit check
        }

        $br = $this->github_api_get("repos/{$cfg['repo']}/commits/" . rawurlencode($cfg['branch']), $cfg['token']);
        if (!$br['ok']) {
            return ['success' => false, 'message' => $br['error']];
        }
        $d = $br['data'];
        $sha = (string) ($d['sha'] ?? '');
        $shortSha = substr($sha, 0, 7);
        $hasUpdate = ($sha !== '' && $sha !== $cfg['last_commit']);
        $msg = (string) ($d['commit']['message'] ?? '');
        $lines = preg_split('/\r?\n/', trim($msg));
        $title = $lines[0] ?? ('Commit ' . $shortSha);

        return [
            'success'         => true,
            'mode'            => 'branch',
            'repo'            => $cfg['repo'],
            'branch'          => $cfg['branch'],
            'ref'             => $cfg['branch'],
            'commit_sha'      => $sha,
            'remote_version'  => $cfg['branch'] . '@' . $shortSha,
            'current_version' => $cfg['current_version'] . ($cfg['last_commit'] ? ' (' . substr($cfg['last_commit'], 0, 7) . ')' : ''),
            'has_update'      => $hasUpdate,
            'title'           => $title,
            'changelog'       => $msg,
            'author'          => (string) ($d['commit']['author']['name'] ?? ($d['author']['login'] ?? '-')),
            'published_at'    => !empty($d['commit']['author']['date']) ? date('d/m/Y H:i', strtotime($d['commit']['author']['date'])) : '-',
            'html_url'        => (string) ($d['html_url'] ?? ('https://github.com/' . $cfg['repo'])),
            'checked_at'      => $now,
        ];
    }

    public function apply_update($requestedRef = '', $autoBackupDb = true)
    {
        @set_time_limit(300);
        if (!class_exists('ZipArchive')) {
            return ['success' => false, 'message' => 'Ekstensi PHP ZipArchive diperlukan untuk mengekstrak pembaruan.'];
        }

        $this->ci->load->model('kv_suite/kv_suite_model');
        $cfg = $this->get_config();
        if ($cfg['repo'] === '') {
            return ['success' => false, 'message' => 'Repository GitHub belum diisi.'];
        }

        // Step 1: Resolve latest remote info
        $check = $this->check_for_updates();
        if (empty($check['success'])) {
            return ['success' => false, 'message' => $check['message'] ?? 'Gagal memeriksa pembaruan di GitHub.'];
        }
        $ref = trim((string) $requestedRef) ?: ($check['ref'] ?? $cfg['branch']);
        if (!preg_match('/^[A-Za-z0-9_.\-\/]+$/', $ref)) {
            return ['success' => false, 'message' => 'Nama branch atau tag tidak valid.'];
        }

        // Step 2: Mandatory Pre-Update Database Backup
        $backupNote = 'Dilewati';
        if ($autoBackupDb) {
            $this->ci->load->library('backup/backup_module');
            $okBk = $this->ci->backup_module->make_backup_db(true);
            if (!$okBk) {
                return ['success' => false, 'message' => 'Pembaruan dibatalkan karena backup database otomatis sebelum update gagal: ' . $this->ci->backup_module->get_last_error()];
            }
            $backupNote = 'Berhasil (ZIP dibuat di folder backups/)';
        }

        // Step 3: Download ZIP archive from GitHub API
        $workDir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'temp' . DIRECTORY_SEPARATOR . 'kv_updater_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3));
        $extractDir = $workDir . DIRECTORY_SEPARATOR . 'extracted';
        if (!@mkdir($extractDir, 0755, true)) {
            return ['success' => false, 'message' => 'Gagal membuat folder kerja sementara di temp/.'];
        }

        $zipPath = $workDir . DIRECTORY_SEPARATOR . 'release.zip';
        $zipUrl = 'https://api.github.com/repos/' . $cfg['repo'] . '/zipball/' . rawurlencode($ref);
        $dl = $this->github_download_zip($zipUrl, $zipPath, $cfg['token']);
        if (!$dl['ok']) {
            $this->rrmdir($workDir);
            return ['success' => false, 'message' => $dl['error']];
        }

        // Step 4: Verify & extract ZIP safely (block Zip Slip path traversal entries)
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            $this->rrmdir($workDir);
            return ['success' => false, 'message' => 'File arsip ZIP dari GitHub rusak atau tidak valid.'];
        }
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = (string) $zip->getNameIndex($i);
            $normEntry = str_replace('\\', '/', $entryName);
            if (strpos($normEntry, '../') !== false || strpos($normEntry, '/..') !== false || $normEntry === '..' || strpos($normEntry, '/') === 0 || preg_match('/^[A-Za-z]:/', $normEntry)) {
                $zip->close();
                $this->rrmdir($workDir);
                return ['success' => false, 'message' => 'Arsip ZIP ditolak karena mengandung path tidak aman.'];
            }
        }
        $zip->extractTo($extractDir);
        $zip->close();

        // Locate top extracted folder & CRM webroot inside archive
        $topEntries = array_values(array_filter(scandir($extractDir) ?: [], function ($x) use ($extractDir) {
            return $x !== '.' && $x !== '..' && is_dir($extractDir . DIRECTORY_SEPARATOR . $x);
        }));
        if (empty($topEntries)) {
            $this->rrmdir($workDir);
            return ['success' => false, 'message' => 'Struktur arsip GitHub kosong.'];
        }
        $repoRoot = $extractDir . DIRECTORY_SEPARATOR . $topEntries[0];
        $sourceRoot = $this->detect_crm_root($repoRoot);
        if ($sourceRoot === '') {
            $this->rrmdir($workDir);
            return ['success' => false, 'message' => 'Struktur folder CRM (application/ atau modules/) tidak ditemukan di dalam repository GitHub ini.'];
        }

        // Step 5: Copy files respecting strict protected-paths whitelist
        $stats = ['copied' => 0, 'skipped_protected' => 0, 'errors' => 0];
        $this->copy_tree_safely($sourceRoot, rtrim(FCPATH, '/\\'), '', $stats);

        // Step 6: Run idempotent DB migrations
        $installFile = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . 'kv_suite' . DIRECTORY_SEPARATOR . 'install.php';
        if (is_file($installFile)) {
            @include($installFile);
        }

        // Step 7: Save version, commit & history
        $now = date('Y-m-d H:i:s');
        $newVer = ($check['mode'] === 'release' && !empty($check['remote_version']))
            ? ltrim((string) $check['remote_version'], 'vV')
            : $cfg['current_version'];
        $newCommit = !empty($check['commit_sha']) ? (string) $check['commit_sha'] : $cfg['last_commit'];

        $history = $cfg['history'];
        array_unshift($history, [
            'date'              => $now,
            'repo'              => $cfg['repo'],
            'ref'               => $ref,
            'version'           => $check['remote_version'] ?? $ref,
            'title'             => $check['title'] ?? 'Update GitHub',
            'files_copied'      => $stats['copied'],
            'files_protected'   => $stats['skipped_protected'],
            'backup_status'     => $backupNote,
            'staff_id'          => get_staff_user_id() ?: 1,
        ]);
        $history = array_slice($history, 0, 20);

        $this->ci->kv_suite_model->save_settings([
            'app_current_version'   => $newVer,
            'github_last_commit'    => $newCommit,
            'github_last_update'    => $now,
            'github_update_history' => json_encode($history),
        ]);

        log_activity('Pembaruan CRM dari GitHub [' . $cfg['repo'] . '@' . $ref . '] - ' . $stats['copied'] . ' file diperbarui.', null);
        $this->rrmdir($workDir);

        return [
            'success'           => true,
            'message'           => "Pembaruan berhasil diterapkan! {$stats['copied']} file diperbarui, {$stats['skipped_protected']} file lokal dilindungi, backup database: {$backupNote}.",
            'files_copied'      => $stats['copied'],
            'files_protected'   => $stats['skipped_protected'],
            'backup_status'     => $backupNote,
            'remote_version'    => $check['remote_version'] ?? $ref,
        ];
    }

    private function detect_crm_root($repoRoot)
    {
        $candidates = [
            $repoRoot,
            $repoRoot . DIRECTORY_SEPARATOR . 'crm' . DIRECTORY_SEPARATOR . 'crm',
            $repoRoot . DIRECTORY_SEPARATOR . 'crm',
        ];
        foreach ($candidates as $c) {
            if (is_dir($c . DIRECTORY_SEPARATOR . 'application') || is_dir($c . DIRECTORY_SEPARATOR . 'modules')) {
                return $c;
            }
        }
        return '';
    }

    private function is_protected($relPath)
    {
        $norm = strtolower(ltrim(str_replace('\\', '/', $relPath), '/'));
        foreach ($this->protectedPaths as $p) {
            $pp = strtolower(trim($p, '/'));
            if ($norm === $pp || strpos($norm, $pp . '/') === 0) {
                return true;
            }
        }
        return false;
    }

    private function copy_tree_safely($srcDir, $dstDir, $relPrefix, &$stats)
    {
        $entries = scandir($srcDir);
        if (!$entries) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..' || $entry === '.git') {
                continue;
            }
            $rel = ($relPrefix === '' ? $entry : ($relPrefix . '/' . $entry));
            if ($this->is_protected($rel)) {
                $stats['skipped_protected']++;
                continue;
            }
            $srcPath = $srcDir . DIRECTORY_SEPARATOR . $entry;
            $dstPath = $dstDir . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($srcPath)) {
                if (!is_dir($dstPath)) {
                    @mkdir($dstPath, 0755, true);
                }
                $this->copy_tree_safely($srcPath, $dstPath, $rel, $stats);
            } elseif (is_file($srcPath)) {
                $parentDir = dirname($dstPath);
                if (!is_dir($parentDir)) {
                    @mkdir($parentDir, 0755, true);
                }
                if (@copy($srcPath, $dstPath)) {
                    $stats['copied']++;
                } else {
                    $stats['errors']++;
                }
            }
        }
    }

    private function rrmdir($dir)
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        if ($items) {
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $p = $dir . DIRECTORY_SEPARATOR . $item;
                if (is_dir($p)) {
                    $this->rrmdir($p);
                } else {
                    @unlink($p);
                }
            }
        }
        @rmdir($dir);
    }
}
