<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Karya Veteran CRM - Penyempurnaan Bahasa Indonesia Baku (KBBI)
 * Menggantikan istilah terjemahan bawaan yang kaku atau rancu tanpa mengubah core Perfex.
 */

// Umum & Tombol
$lang['submit']                     = 'Simpan';
$lang['cancel']                     = 'Batal';
$lang['close']                      = 'Tutup';
$lang['edit']                       = 'Edit';
$lang['delete']                     = 'Hapus';
$lang['print']                      = 'Cetak';
$lang['download']                   = 'Unduh';
$lang['view_pdf']                   = 'Lihat PDF';
$lang['wait_text']                  = 'Memproses...';
$lang['dropdown_non_selected_tex']  = 'Belum dipilih';
$lang['no_results_found']           = 'Data tidak ditemukan';
$lang['note']                       = 'Catatan';

// Faktur & Status
$lang['invoice_pdf_heading']                    = 'FAKTUR';
$lang['estimate_pdf_heading']                   = 'PENAWARAN';
$lang['invoice_bill_to']                        = 'Kepada Yth';
$lang['estimate_to']                            = 'Kepada Yth';
$lang['invoice_data_date']                      = 'Tanggal Faktur:';
$lang['invoice_data_duedate']                   = 'Jatuh Tempo:';
$lang['invoice_subtotal']                       = 'Subtotal';
$lang['invoice_total']                          = 'Total';
$lang['invoice_total_paid']                     = 'DP / Dibayar';
$lang['invoice_amount_due']                     = 'Sisa Pembayaran';
$lang['invoice_status_unpaid']                  = 'Belum Dibayar';
$lang['invoice_status_paid']                    = 'Lunas';
$lang['invoice_status_not_paid_completely']     = 'Dibayar Sebagian';
$lang['invoice_status_overdue']                 = 'Jatuh Tempo';
$lang['invoice_status_cancelled']               = 'Dibatalkan';
$lang['invoice_status_draft']                   = 'Draf';
$lang['invoice_received_payments']              = 'Riwayat Pembayaran';
$lang['invoice_html_offline_payment']           = 'Pembayaran Transfer / Manual';
$lang['invoice_note']                           = 'Catatan';
$lang['terms_and_conditions']                   = 'Syarat & Ketentuan';

// Pembayaran & Kwitansi
$lang['payment_mode']                                       = 'Rekening / Metode Pembayaran';
$lang['record_payment_for_invoice']                         = 'Catat Pembayaran untuk Faktur';
$lang['record_payment_amount_received']                     = 'Nominal Diterima (Rp)';
$lang['record_payment_date']                                = 'Tanggal Pembayaran';
$lang['record_payment_leave_note']                          = 'Catatan Pembayaran';
$lang['invoice_record_payment_note_placeholder']            = 'Tulis catatan tambahan pembayaran (opsional)...';
$lang['payment_edit_for_invoice']                           = 'Edit Pembayaran Faktur';
$lang['payment_edit_amount_received']                       = 'Nominal Diterima (Rp)';
$lang['payment_edit_date']                                  = 'Tanggal Pembayaran';
$lang['payment_view_heading']                               = 'Kwitansi Pembayaran';
$lang['payment_receipt']                                    = 'Kwitansi Pembayaran';
$lang['payment_table_invoice_number']                       = 'Nomor Faktur';
$lang['payment_table_invoice_date']                         = 'Tanggal Faktur';
$lang['payment_table_invoice_amount_total']                 = 'Total Faktur';
$lang['payment_table_payment_amount_total']                 = 'Jumlah Dibayar';
$lang['invoiced_amount']                                    = 'Total Faktur';
$lang['invoice_payments_received']                          = 'Pembayaran yang Sudah Diterima';
$lang['do_not_send_invoice_payment_email_template_contact'] = 'Jangan kirim email notifikasi pembayaran ke pelanggan';

// Laporan
$lang['sales_report_heading']                       = 'Laporan Transaksi';
$lang['charts_based_report']                        = 'Grafik Analisis';
$lang['reports_sales_generated_report']             = 'Hasil Laporan';
$lang['invoice_report']                             = 'Laporan Faktur';
$lang['payments_received']                          = 'Pembayaran Diterima';
$lang['items_report']                               = 'Laporan Produk / Item';
$lang['report_sales_type_customer']                 = 'Laporan Pelanggan';
$lang['estimates_report']                           = 'Laporan Penawaran';
$lang['report_sales_type_income']                   = 'Grafik Total Pemasukan';
$lang['payment_modes_report']                       = 'Pemasukan per Rekening / Bank';
$lang['report_by_customer_groups']                  = 'Penjualan per Grup Pelanggan';
$lang['period_datepicker']                          = 'Periode Laporan';
$lang['report_sales_months_all_time']               = 'Semua Waktu';
$lang['this_month']                                 = 'Bulan Ini';
$lang['last_month']                                 = 'Bulan Lalu';
$lang['this_year']                                  = 'Tahun Ini';
$lang['last_year']                                  = 'Tahun Lalu';
$lang['report_sales_months_three_months']           = '3 Bulan Terakhir';
$lang['report_sales_months_six_months']             = '6 Bulan Terakhir';
$lang['report_sales_months_twelve_months']          = '12 Bulan Terakhir';
$lang['report_sales_from_date']                     = 'Dari Tanggal';
$lang['report_sales_to_date']                       = 'Sampai Tanggal';
$lang['amount_display_in_base_currency']            = 'Nominal ditampilkan dalam mata uang utama (IDR)';
$lang['expenses_detailed_report']                   = 'Laporan Pengeluaran Rinci';
$lang['sales_report_cancelled_invoices_not_included'] = 'Faktur yang dibatalkan tidak dihitung dalam laporan penjualan.';

// Notifikasi
$lang['not_invoice_payment_recorded']   = 'Pembayaran baru dicatat untuk faktur %s';
$lang['not_event_public']               = 'Pengingat agenda: %s';
$lang['no_notifications_found']         = 'Belum ada notifikasi';
