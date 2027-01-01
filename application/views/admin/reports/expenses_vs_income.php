<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$kvChartArr = json_decode($chart_expenses_vs_income_values, true);
$kvIncomeSum = 0.0;
$kvExpenseSum = 0.0;
if (is_array($kvChartArr) && !empty($kvChartArr['datasets'])) {
    if (!empty($kvChartArr['datasets'][0]['data']) && is_array($kvChartArr['datasets'][0]['data'])) {
        $kvIncomeSum = array_sum(array_map('floatval', $kvChartArr['datasets'][0]['data']));
    }
    if (!empty($kvChartArr['datasets'][1]['data']) && is_array($kvChartArr['datasets'][1]['data'])) {
        $kvExpenseSum = array_sum(array_map('floatval', $kvChartArr['datasets'][1]['data']));
    }
}
$kvNetSum = $kvIncomeSum - $kvExpenseSum;
?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="kv-rpt-header">
                    <div>
                        <h3 class="kv-rpt-title">
                            <span class="kv-rpt-title-ic"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></span>
                            Laporan Omzet vs Pengeluaran (<?php echo html_escape((string) $report_year); ?>)
                        </h3>
                        <p class="kv-rpt-sub">Perbandingan pemasukan bulanan terhadap pengeluaran operasional dalam mata uang utama.</p>
                    </div>
                    <div class="kv-rpt-tabs">
                        <a href="<?php echo admin_url('reports/sales'); ?>" class="kv-rpt-tab"><i class="fa-solid fa-chart-line" aria-hidden="true"></i> Penjualan</a>
                        <a href="<?php echo admin_url('reports/expenses'); ?>" class="kv-rpt-tab"><i class="fa-solid fa-chart-pie" aria-hidden="true"></i> Pengeluaran</a>
                        <a href="<?php echo admin_url('reports/expenses_vs_income'); ?>" class="kv-rpt-tab is-active"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Omzet vs Pengeluaran</a>
                        <a href="<?php echo admin_url('kv_suite/kv_ops/profit_loss'); ?>" class="kv-rpt-tab"><i class="fa-solid fa-sack-dollar" aria-hidden="true"></i> Laba Rugi</a>
                    </div>
                </div>

                <div class="kv-rpt-kpi-row">
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-arrow-down text-success" aria-hidden="true"></i> Total Pemasukan (<?php echo html_escape((string) $report_year); ?>)</div>
                        <div class="kv-rpt-kpi-val"><?php echo app_format_money($kvIncomeSum, $base_currency); ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-arrow-up text-danger" aria-hidden="true"></i> Total Pengeluaran (<?php echo html_escape((string) $report_year); ?>)</div>
                        <div class="kv-rpt-kpi-val"><?php echo app_format_money($kvExpenseSum, $base_currency); ?></div>
                    </div>
                    <div class="kv-rpt-kpi">
                        <div class="kv-rpt-kpi-lbl"><i class="fa-solid fa-chart-line text-info" aria-hidden="true"></i> Selisih Bersih (<?php echo html_escape((string) $report_year); ?>)</div>
                        <div class="kv-rpt-kpi-val"><?php echo app_format_money($kvNetSum, $base_currency); ?></div>
                    </div>
                </div>

                <div class="panel_s">
                    <div class="panel-body">
                        <div class="kv-rpt-toolbar mbot15">
                            <div class="kv-rpt-toolbar-left">
                                <?php if (count($years) > 1 || (count($years) == 1 && $years[0] != date('Y'))) { ?>
                                <select class="selectpicker" name="expense_year" onchange="change_expense_report_year(this.value);" data-none-selected-text="<?php echo _l('dropdown_non_selected_tex'); ?>">
                                    <?php foreach ($years as $year) { ?>
                                    <option value="<?php echo $year; ?>"<?php if ($year == $report_year) { echo ' selected'; } ?>>
                                        Tahun <?php echo $year; ?>
                                    </option>
                                    <?php } ?>
                                </select>
                                <?php } ?>
                            </div>
                            <div class="kv-rpt-toolbar-right">
                                <span class="label label-info" style="padding:7px 12px;border-radius:10px;font-size:12px;">
                                    <i class="fa fa-info-circle" aria-hidden="true"></i> <?php echo _l('amount_display_in_base_currency'); ?>
                                </span>
                            </div>
                        </div>
                        <div class="relative" style="height:440px;">
                            <canvas class="chart" height="440" id="report-expense-vs-income"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
    var chartExpenseVsIncome;
    var kvExpVsIncRawData = <?php echo $chart_expenses_vs_income_values; ?>;
    function renderExpenseVsIncomeChart() {
        var dark = document.documentElement.classList.contains('kv-dark');
        var tickCol = dark ? '#cbd5e1' : '#334155';
        var gridCol = dark ? 'rgba(148,163,184,0.16)' : 'rgba(15,23,42,0.08)';
        var legendCol = dark ? '#e2e8f0' : '#0f172a';
        var dataCopy = JSON.parse(JSON.stringify(kvExpVsIncRawData));
        if (dataCopy.datasets && dataCopy.datasets[0]) {
            dataCopy.datasets[0].backgroundColor = dark ? 'rgba(96, 165, 250, 0.78)' : 'rgba(14, 50, 125, 0.85)';
            dataCopy.datasets[0].borderColor = dark ? '#60a5fa' : '#0e327d';
            dataCopy.datasets[0].borderWidth = 1;
        }
        if (dataCopy.datasets && dataCopy.datasets[1]) {
            dataCopy.datasets[1].backgroundColor = dark ? 'rgba(251, 146, 60, 0.78)' : 'rgba(234, 88, 12, 0.82)';
            dataCopy.datasets[1].borderColor = dark ? '#fb923c' : '#ea580c';
            dataCopy.datasets[1].borderWidth = 1;
        }
        if (chartExpenseVsIncome) {
            chartExpenseVsIncome.destroy();
        }
        chartExpenseVsIncome = new Chart($('#report-expense-vs-income'), {
            type: 'bar',
            data: dataCopy,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: {
                    labels: { fontColor: legendCol }
                },
                tooltips: {
                    callbacks: {
                        label: function(tooltipItem, data) {
                            var ds = data.datasets[tooltipItem.datasetIndex].label || '';
                            return ds + ': ' + format_money(tooltipItem.yLabel);
                        }
                    }
                },
                scales: {
                    xAxes: [{
                        ticks: { fontColor: tickCol },
                        gridLines: { color: gridCol }
                    }],
                    yAxes: [{
                        ticks: {
                            fontColor: tickCol,
                            callback: function (value) { return format_money(value); },
                            beginAtZero: true
                        },
                        gridLines: { color: gridCol }
                    }]
                }
            }
        });
    }
    $(function(){
        init_currency(<?php echo $base_currency->id; ?>, function(){
            renderExpenseVsIncomeChart();
        });
        window.addEventListener('kv-theme-changed', function(){
            renderExpenseVsIncomeChart();
        });
    });
    function change_expense_report_year(year){
        window.location.href = admin_url+'reports/expenses_vs_income/'+year;
    }
</script>
</body>
</html>
