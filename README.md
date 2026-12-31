# Karya Veteran CRM (v6.0.0)

Sistem CRM operasional untuk **Karya Veteran (Pusat Jual Plakat)** berbasis PHP 8.3 dan MariaDB/MySQL.

## Fitur Utama
- **Beranda & Analitik Keuangan:** Ringkasan omzet, kas masuk, piutang/DP, pengeluaran HPP, dan transaksi terbaru (halaman utama saat membuka `/admin`).
- **Faktur, Penawaran, Pembayaran & Kwitansi PDF:**
  - Tampilan **DP & Sisa Pembayaran** pada Invoice (PDF, Preview Admin, Portal Klien, dan Panel Aksi Cepat) tampil **hanya saat status Dibayar Sebagian**.
  - Desain Invoice, Penawaran, Kwitansi Pembayaran, dan Kwitansi Pengeluaran rapi & profesional.
  - Pencarian AJAX live di seluruh tabel serta panel **Aksi Cepat Karya Veteran** pada detail faktur.
- **Board Tracking Produksi & SPK:** Kanban 6 tahap dengan **Drag and Drop**, edit SPK, unggah & pratinjau gambar desain (lightbox), cetak SPK tanpa harga, serta halaman **Live Produksi Publik** di `/work`.
- **Portal Lacak Pesanan Klien (`/authentication/login`):** Klien dapat memantau progress pembayaran, produksi SPK, dan resi pengiriman menggunakan No. HP, No. Invoice, atau No. SPK.
- **Pengiriman, Resi, Label A6 & Surat Jalan:** Dilengkapi pengaturan **Logo Pengiriman & Bank** (`/admin/kv_suite/logos`) dan pengiriman resi 1-klik via WhatsApp.
- **Pengeluaran & Pengelola Vendor/Supplier:** Pencatatan biaya operasional & HPP terhubung ke direktori Vendor (Nama, No. HP, Email, Alamat) dan cetak PDF Kwitansi Pengeluaran.
- **Gaji Karyawan (Payroll):** Mendukung siklus Mingguan & Bulanan, potongan kasbon otomatis, rekap ke pengeluaran, dan cetak slip gaji.
- **WhatsApp Center, Katalog Grosir & Penawaran:** Template pesan, riwayat kirim (dengan hapus riwayat), harga grosir bertingkat, dan pipeline follow-up.
- **Backup Database & Update Pembaruan via GitHub:** Backup otomatis/manual dan mekanisme pembaruan langsung dari repository GitHub (`/admin/kv_suite/updater`).
- **Portal Khusus Reseller & ACC Desain Online (`/reseller_portal`):** Klien/Reseller dapat menyetujui desain SPK (otomatis memindahkan Kanban ke Cetak UV / Cutting), menulis catatan revisi, serta mengirim Order Cepat harga grosir.
- **Laporan Laba Rugi Bersih / Profit & Loss (`/admin/kv_suite/kv_ops/profit_loss`):** Rekap otomatis Kas Masuk dikurangi Pengeluaran HPP/Vendor dan Gaji Karyawan, lengkap dengan Margin (%) dan ekspor CSV/Excel.
- **Stok Bahan Baku Workshop (`/admin/kv_suite/kv_ops/inventory`):** Manajemen stok Akrilik, Box Beludru, Kayu, Plat Kuningan, & Tinta UV dengan log masuk/keluar dan peringatan Stok Menipis.
- **QR Code Cerdas Offline:** QR Code TCPDF pada Invoice PDF & Label A6 (scan langsung melacak progress pesanan) dan QR pada Lembar SPK (scan langsung ke layar operator `/admin/kv_suite/kv_ops/spk_scan/{id}`).
- **Pengingat Prioritas di Beranda:** Notifikasi otomatis SPK H-1 deadline, tagihan piutang/DP jatuh tempo (dengan 1-klik Tagih WA), dan stok menipis.
- **Performa & Bonus Staf / Reseller (`/admin/kv_suite/kv_ops/performance`):** Hitung otomatis bonus SPK staf workshop (terhubung ke Gaji Karyawan) dan omzet komisi Reseller.
- **Tipografi Seragam & Tema Light/Dark Kontras Tinggi:** Menggunakan `Plus Jakarta Sans` seragam di seluruh antarmuka web & lembar cetak, dengan kontras warna yang terverifikasi terbaca jelas di Mode Light maupun Mode Dark (Desktop & Mobile).

## Struktur Kode Modular (Memudahkan Update Fitur)
```
crm/
├── application/
│   ├── controllers/
│   │   ├── Work.php                     # Halaman publik Live Produksi (/work)
│   │   ├── Reseller_portal.php          # Portal Klien & Reseller (ACC Desain & Order Cepat)
│   │   ├── Authentication.php           # Login + Lacak Pesanan Klien + Daftar 5 Kolom
│   │   └── admin/Expenses.php           # Pengeluaran, Vendor, & PDF Kwitansi Pengeluaran
│   ├── libraries/pdf/Expense_pdf.php    # Engine PDF Kwitansi Pengeluaran
│   └── views/
│       ├── admin/invoices/              # Preview & manajemen Invoice Admin
│       ├── admin/estimates/             # Preview Penawaran Admin
│       └── themes/perfex/views/         # Template PDF (invoicepdf, estimatepdf, paymentpdf, expensepdf) & Portal Klien
└── modules/kv_suite/                    # Modul inti Karya Veteran CRM Suite (v6.0.0)
    ├── kv_suite.php                     # Entry point, hooks menu, RBAC, & versi aset (KV_SUITE_ASSETS_VER)
    ├── controllers/Kv_suite.php         # Controller Beranda, Produksi, Pengiriman, WA, Katalog, Payroll, Logo, Updater
    ├── controllers/Kv_ops.php           # Controller P&L, Stok Bahan Baku, Performa & Bonus, Order Reseller, Scan QR SPK
    ├── models/Kv_suite_model.php        # Query database & bisnis logika operasional inti
    ├── models/Kv_ops_model.php          # Model modular P&L, Inventaris Bahan, Alerts, Performa, & Portal Reseller
    ├── libraries/Kv_updater.php         # Mekanisme backup & auto-update dari GitHub
    ├── helpers/kv_suite_helper.php      # Helper rupiah, terbilang, logo ekspedisi/bank, status produksi
    ├── assets/
    │   ├── css/kv_modern_ui.css         # Token warna Light/Dark, tipografi global, kontras & komponen UI
    │   ├── css/kv_mobile_ui.css         # Layout responsif khusus perangkat mobile
    │   ├── css/kv_client_portal.css     # Tampilan portal klien
    │   ├── css/kv_login_ui.css          # Tampilan halaman login & pelacakan pesanan
    │   └── js/kv_modern_ui.js           # Sinkronisasi tema Light/Dark, live search, & interaksi UI
    └── views/                           # View modul & lembar cetak (print_spk, print_surat_jalan, print_label, print_payroll_slip)
```

## Instalasi Singkat
1. Salin `application/config/app-config-sample.php` menjadi `application/config/app-config.php`, lalu sesuaikan kredensial database dan `APP_BASE_URL`.
2. Pastikan ekstensi PHP 8.3 (`mysqli`, `pdo_mysql`, `mbstring`, `gd`, `zip`, `curl`, `intl`, `openssl`) aktif.
3. Jalankan migrasi modul `kv_suite` atau akses halaman admin (`/admin`).
