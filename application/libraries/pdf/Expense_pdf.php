<?php

defined('BASEPATH') or exit('No direct script access allowed');

include_once(__DIR__ . '/App_pdf.php');

class Expense_pdf extends App_pdf
{
    protected $expense;

    public function __construct($expense, $tag = '')
    {
        $GLOBALS['expense_pdf'] = $expense;

        parent::__construct();

        // Enforce clean A4 Portrait margins for official Expense Receipt (Bukti Kas Keluar)
        $this->setPrintHeader(false);
        $this->SetMargins(15, 14, 15, true);
        $this->SetAutoPageBreak(true, 14);
        $this->SetY(14);

        $this->expense = $expense;
        $this->tag     = $tag;

        $this->SetTitle('Kwitansi Pengeluaran #BKK-' . str_pad((string) ($this->expense->expenseid ?? $this->expense->id), 6, '0', STR_PAD_LEFT));
    }

    public function get_format_array()
    {
        return [
            'orientation' => 'P',
            'format'      => 'A4',
        ];
    }

    public function prepare()
    {
        $this->set_view_vars([
            'expense' => $this->expense,
        ]);

        return $this->build();
    }

    protected function type()
    {
        return 'expense';
    }

    protected function file_path()
    {
        $customPath = APPPATH . 'views/themes/' . active_clients_theme() . '/views/my_expensepdf.php';
        $actualPath = APPPATH . 'views/themes/' . active_clients_theme() . '/views/expensepdf.php';

        if (file_exists($customPath)) {
            $actualPath = $customPath;
        }

        return $actualPath;
    }
}
