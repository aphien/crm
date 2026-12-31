# Karya Veteran CRM (v4.8.0)

Sistem CRM operasional untuk **Karya Veteran (Pusat Jual Plakat)** berbasis PHP 8.3 dan MariaDB/MySQL.

## Fitur Utama
- **Beranda & Analitik Keuangan:** Ringkasan omzet, kas masuk, piutang/DP, pengeluaran HPP, dan transaksi terbaru (halaman utama saat membuka `/admin`).
- **Faktur, Pembayaran & Kwitansi A4:** Pencarian AJAX live di seluruh tabel, panel **Aksi Cepat Karya Veteran** pada detail faktur, serta desain **Kwitansi Resmi ukuran A4** (PDF 1 halaman lengkap dengan Terbilang Rupiah).
- **Board Tracking Produksi & SPK:** Kanban 6 tahap dengan **Drag and Drop**, cetak SPK tanpa harga, dan halaman **Live Produksi Publik** di `/work`.
- **Portal Lacak Pesanan Klien (`/authentication/login`):** Klien dapat memantau progress pembayaran, produksi SPK, dan resi pengiriman menggunakan No. HP, No. Invoice, atau No. SPK.
- **Pengiriman, Resi, Label A6 & Surat Jalan:** Dilengkapi logo ekspedisi resmi Indonesia dan pengiriman resi 1-klik via WhatsApp.
- **Pengeluaran & Pengelola Vendor/Supplier:** Pencatatan biaya operasional & HPP terhubung ke direktori Vendor (Nama, No. HP, Email, Alamat).
- **Gaji Karyawan (Payroll):** Mendukung siklus Mingguan & Bulanan, potongan kasbon otomatis, rekap ke pengeluaran, dan cetak slip gaji.
- **WhatsApp Center, Katalog Grosir & Penawaran:** Template pesan, riwayat kirim (dengan hapus riwayat), harga grosir bertingkat, dan pipeline follow-up.
- **Backup Database & Update Pembaruan via GitHub:** Backup otomatis/manual dan mekanisme pembaruan langsung dari repository GitHub.
- **Desain Responsif Desktop & Mobile + Light/Dark Mode:** Optimal untuk layar desktop maupun ponsel.

## Instalasi Singkat
1. Salin `application/config/app-config-sample.php` menjadi `application/config/app-config.php`, lalu sesuaikan kredensial database dan `APP_BASE_URL`.
2. Pastikan ekstensi PHP 8.3 (`mysqli`, `pdo_mysql`, `mbstring`, `gd`, `zip`, `curl`, `intl`, `openssl`) aktif.
3. Jalankan migrasi modul `kv_suite` atau akses halaman admin (`/admin`).
