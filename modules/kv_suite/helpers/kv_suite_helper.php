<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Normalize Indonesian phone number to 628xxxxxxxxx format for WhatsApp.
 */
function kv_format_wa_phone($phone)
{
    $digits = preg_replace('/[^0-9]/', '', (string) $phone);
    if ($digits === '') {
        return '';
    }
    if (strpos($digits, '0') === 0) {
        $digits = '62' . substr($digits, 1);
    } elseif (strpos($digits, '8') === 0) {
        $digits = '62' . $digits;
    }
    return $digits;
}

/**
 * Format number as Rupiah currency string.
 */
function kv_rupiah($amount)
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

/**
 * Build wa.me click-to-chat URL.
 */
function kv_build_wa_me_url($phone, $message)
{
    $clean = kv_format_wa_phone($phone);
    if ($clean === '') {
        return '';
    }
    return 'https://wa.me/' . $clean . '?text=' . rawurlencode((string) $message);
}

/**
 * Replace {placeholder} variables in a message template.
 */
function kv_render_template($body, array $vars)
{
    $replace = [];
    foreach ($vars as $k => $v) {
        $replace['{' . $k . '}'] = (string) $v;
    }
    return strtr((string) $body, $replace);
}

/**
 * Send WhatsApp message via configured external HTTP API (Fonnte / Wablas / Custom).
 */
function kv_send_wa_via_api($apiUrl, $apiToken, $phone, $message)
{
    $clean = kv_format_wa_phone($phone);
    $apiUrl = trim((string) $apiUrl);
    if ($clean === '' || $apiUrl === '' || trim((string) $apiToken) === '') {
        return ['success' => false, 'response' => 'Nomor HP, API URL, atau API Token belum lengkap.'];
    }

    $parts = parse_url($apiUrl);
    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
    $host = strtolower((string) ($parts['host'] ?? ''));
    if (!in_array($scheme, ['http', 'https'], true) || $host === '' || in_array($host, ['localhost', '127.0.0.1', '::1', '169.254.169.254'], true)) {
        return ['success' => false, 'response' => 'API URL WhatsApp tidak valid atau diblokir demi keamanan.'];
    }

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $apiUrl,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_POSTFIELDS     => [
            'target'  => $clean,
            'phone'   => $clean,
            'message' => $message,
        ],
        CURLOPT_HTTPHEADER     => [
            'Authorization: ' . $apiToken,
        ],
    ]);
    $response = curl_exec($ch);
    $err      = curl_error($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        return ['success' => false, 'response' => 'CURL Error: ' . $err];
    }
    $ok = ($httpCode >= 200 && $httpCode < 300);
    return ['success' => $ok, 'response' => "HTTP $httpCode: " . (string) $response];
}

/**
 * Production Kanban stages metadata.
 */
function kv_production_stages()
{
    return [
        'design_queue'    => ['label' => 'Antre Desain',       'color' => '#6366f1', 'icon' => 'fa-pencil'],
        'client_approval' => ['label' => 'ACC Klien',          'color' => '#f59e0b', 'icon' => 'fa-check-square-o'],
        'uv_cutting'      => ['label' => 'Cetak UV / Cutting', 'color' => '#3b82f6', 'icon' => 'fa-print'],
        'finishing_box'   => ['label' => 'Finishing & Box',    'color' => '#8b5cf6', 'icon' => 'fa-gift'],
        'ready_ship'      => ['label' => 'Siap Kirim / Ambil', 'color' => '#10b981', 'icon' => 'fa-cube'],
        'completed'       => ['label' => 'Selesai',            'color' => '#059669', 'icon' => 'fa-flag-checkered'],
    ];
}

/**
 * Shipment statuses metadata.
 */
function kv_shipment_statuses()
{
    return [
        'packing'   => ['label' => 'Menunggu Packing', 'class' => 'label-warning'],
        'ready'     => ['label' => 'Siap Kirim',       'class' => 'label-info'],
        'shipped'   => ['label' => 'Dalam Pengiriman', 'class' => 'label-primary'],
        'delivered' => ['label' => 'Diterima / Diambil', 'class' => 'label-success'],
    ];
}

/**
 * Supported couriers list.
 */
function kv_couriers_list()
{
    return [
        'JNE',
        'J&T Express',
        'J&T Cargo',
        'SiCepat',
        'AnterAja',
        'Pos Indonesia',
        'TIKI',
        'Ninja Xpress',
        'Wahana',
        'Lion Parcel',
        'SPX Express',
        'ID Express',
        'SAP Express',
        'Lalamove',
        'GoSend',
        'GrabExpress',
        'Indah Cargo',
        'Dakota Cargo',
        'Ambil di Toko',
        'Kurir Internal',
    ];
}

/**
 * Resolve exact authentic SVG logo URL(s) for any Indonesian courier / ekspedisi.
 */
function kv_courier_logo_meta($courierName, $companyLogoUrl = '')
{
    $raw = trim((string) $courierName);
    $key = strtolower($raw);
    $base = base_url('modules/kv_suite/assets/logos/couriers/');
    $dir  = FCPATH . 'modules/kv_suite/assets/logos/couriers/';

    $pick = function ($files) use ($base, $dir) {
        $urls = [];
        foreach ((array) $files as $f) {
            if (is_file($dir . $f)) {
                $urls[] = $base . $f;
            }
        }
        return $urls;
    };

    if (strpos($key, 'j&t cargo') !== false || strpos($key, 'jnt cargo') !== false || strpos($key, 'jt cargo') !== false) {
        return ['logos' => $pick(['jnt-cargo.svg']), 'label' => $raw];
    }
    if (strpos($key, 'j&t') !== false || strpos($key, 'jnt') !== false || strpos($key, 'j & t') !== false) {
        return ['logos' => $pick(['jnt-express.svg']), 'label' => $raw];
    }
    if (strpos($key, 'jne') !== false) {
        return ['logos' => $pick(['jne.svg']), 'label' => $raw];
    }
    if (strpos($key, 'sicepat') !== false || strpos($key, 'si cepat') !== false) {
        return ['logos' => $pick(['sicepat.svg']), 'label' => $raw];
    }
    if (strpos($key, 'anteraja') !== false || strpos($key, 'anter aja') !== false) {
        return ['logos' => $pick(['anteraja.svg']), 'label' => $raw];
    }
    if (strpos($key, 'lalamove') !== false) {
        return ['logos' => $pick(['lalamove.svg']), 'label' => $raw];
    }
    if (strpos($key, 'gosend') !== false && strpos($key, 'grab') !== false) {
        return ['logos' => $pick(['gosend.svg', 'grab.svg']), 'label' => $raw];
    }
    if (strpos($key, 'gosend') !== false || strpos($key, 'gojek') !== false || strpos($key, 'gobox') !== false) {
        return ['logos' => $pick(['gosend.svg']), 'label' => $raw];
    }
    if (strpos($key, 'grab') !== false) {
        return ['logos' => $pick(['grab.svg']), 'label' => $raw];
    }
    if (strpos($key, 'indah') !== false && strpos($key, 'dakota') !== false) {
        return ['logos' => $pick(['indah-cargo.svg', 'dakota-cargo.svg']), 'label' => $raw];
    }
    if (strpos($key, 'indah') !== false) {
        return ['logos' => $pick(['indah-cargo.svg']), 'label' => $raw];
    }
    if (strpos($key, 'dakota') !== false) {
        return ['logos' => $pick(['dakota-cargo.svg']), 'label' => $raw];
    }
    if (strpos($key, 'pos') !== false) {
        return ['logos' => $pick(['pos-indonesia.svg']), 'label' => $raw];
    }
    if (strpos($key, 'tiki') !== false) {
        return ['logos' => $pick(['tiki.svg']), 'label' => $raw];
    }
    if (strpos($key, 'ninja') !== false) {
        return ['logos' => $pick(['ninja-xpress.svg']), 'label' => $raw];
    }
    if (strpos($key, 'wahana') !== false) {
        return ['logos' => $pick(['wahana.svg']), 'label' => $raw];
    }
    if (strpos($key, 'lion') !== false) {
        return ['logos' => $pick(['lion-parcel.svg']), 'label' => $raw];
    }
    if (strpos($key, 'spx') !== false || strpos($key, 'shopee') !== false) {
        return ['logos' => $pick(['spx-express.svg']), 'label' => $raw];
    }
    if (strpos($key, 'id express') !== false || strpos($key, 'idx') !== false) {
        return ['logos' => $pick(['id-express.svg']), 'label' => $raw];
    }
    if (strpos($key, 'sap') !== false) {
        return ['logos' => $pick(['sap-express.svg']), 'label' => $raw];
    }
    if (strpos($key, 'ambil') !== false || strpos($key, 'internal') !== false || strpos($key, 'toko') !== false) {
        return ['logos' => $companyLogoUrl !== '' ? [$companyLogoUrl] : [], 'label' => $raw];
    }

    return ['logos' => [], 'label' => $raw ?: 'Ekspedisi'];
}

/**
 * Payroll slip statuses metadata.
 */
function kv_payroll_statuses()
{
    return [
        'draft'    => ['label' => 'Draft',     'class' => 'label-default'],
        'approved' => ['label' => 'Disetujui', 'class' => 'label-info'],
        'paid'     => ['label' => 'Dibayar',   'class' => 'label-success'],
    ];
}

/**
 * Employee salary types metadata.
 */
function kv_salary_types()
{
    return [
        'monthly'   => 'Bulanan (Tetap)',
        'weekly'    => 'Mingguan (Per Minggu)',
        'daily'     => 'Harian (Per Hari Hadir)',
        'piecework' => 'Borongan / Produksi',
    ];
}

/**
 * Payroll payment cycles metadata.
 */
function kv_pay_cycles()
{
    return [
        'monthly' => 'Bulanan',
        'weekly'  => 'Mingguan',
    ];
}

/**
 * Compute start/end date and readable label for a given month (YYYY-MM) and week number (1..5).
 */
function kv_week_date_range($ym, $weekNo = 1)
{
    if (!preg_match('/^(\d{4})-(\d{2})$/', (string) $ym, $m)) {
        $ym = date('Y-m');
    }
    $w = max(1, min(5, (int) $weekNo));
    $daysInMonth = (int) date('t', strtotime($ym . '-01'));
    $startDay = ($w - 1) * 7 + 1;
    if ($startDay > $daysInMonth) {
        $startDay = max(1, $daysInMonth - 6);
    }
    $endDay = min($daysInMonth, $startDay + 6);
    $start = sprintf('%s-%02d', $ym, $startDay);
    $end   = sprintf('%s-%02d', $ym, $endDay);
    return [
        'start' => $start,
        'end'   => $end,
        'label' => 'Minggu ' . $w . ' (' . date('d/m', strtotime($start)) . ' s/d ' . date('d/m/Y', strtotime($end)) . ')',
    ];
}

/**
 * Convert numeric rupiah value into Indonesian spelled-out words (Terbilang).
 */
function kv_terbilang($angka)
{
    $angka = abs((int) round((float) $angka));
    $huruf = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
    if ($angka < 12) {
        return $huruf[$angka];
    }
    if ($angka < 20) {
        return kv_terbilang($angka - 10) . ' Belas';
    }
    if ($angka < 100) {
        return trim(kv_terbilang((int) ($angka / 10)) . ' Puluh ' . kv_terbilang($angka % 10));
    }
    if ($angka < 200) {
        return trim('Seratus ' . kv_terbilang($angka - 100));
    }
    if ($angka < 1000) {
        return trim(kv_terbilang((int) ($angka / 100)) . ' Ratus ' . kv_terbilang($angka % 100));
    }
    if ($angka < 2000) {
        return trim('Seribu ' . kv_terbilang($angka - 1000));
    }
    if ($angka < 1000000) {
        return trim(kv_terbilang((int) ($angka / 1000)) . ' Ribu ' . kv_terbilang($angka % 1000));
    }
    if ($angka < 1000000000) {
        return trim(kv_terbilang((int) ($angka / 1000000)) . ' Juta ' . kv_terbilang($angka % 1000000));
    }
    if ($angka < 1000000000000) {
        return trim(kv_terbilang((int) ($angka / 1000000000)) . ' Miliar ' . kv_terbilang($angka % 1000000000));
    }
    return number_format($angka, 0, ',', '.');
}

/**
 * Follow-up pipeline stages metadata.
 */
function kv_followup_stages()
{
    return [
        'new'      => ['label' => 'Prospek Baru', 'class' => 'label-default'],
        'quoted'   => ['label' => 'Sudah Kirim Penawaran', 'class' => 'label-info'],
        'followup' => ['label' => 'Sedang Follow-up', 'class' => 'label-warning'],
        'won'      => ['label' => 'Deal / Jadi Invoice', 'class' => 'label-success'],
        'lost'     => ['label' => 'Batal / Tidak Jadi', 'class' => 'label-danger'],
    ];
}
