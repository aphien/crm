<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px;">
                            <div>
                                <h3 class="no-margin bold"><i class="fa-solid fa-calculator text-primary" aria-hidden="true"></i> Kalkulator Harga Custom Plakat</h3>
                                <p class="text-muted mtop5 no-margin">Hitung HPP, Harga Jual, Harga Reseller, dan Estimasi Profit secara instan tanpa Excel.</p>
                            </div>
                            <a href="<?php echo site_url('katalog'); ?>" target="_blank" class="btn btn-default btn-sm"><i class="fa-solid fa-store"></i> Lihat Katalog Publik</a>
                        </div>

                        <div class="row">
                            <!-- LEFT: Spec Inputs -->
                            <div class="col-md-7">
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>Jenis Bahan Utama</label>
                                        <select id="kc_material" class="form-control">
                                            <option value="28000" data-name="Akrilik 5mm">Akrilik Bening 5mm (HPP Rp 28.000)</option>
                                            <option value="42000" data-name="Akrilik 8mm" selected>Akrilik Bening 8mm (HPP Rp 42.000)</option>
                                            <option value="58000" data-name="Akrilik 10mm">Akrilik Bening 10mm (HPP Rp 58.000)</option>
                                            <option value="65000" data-name="Kayu Jati / Mahoni">Kayu Jati / Mahoni (HPP Rp 65.000)</option>
                                            <option value="110000" data-name="Kristal K9">Plakat Kristal K9 (HPP Rp 110.000)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Ukuran Plakat</label>
                                        <select id="kc_size" class="form-control">
                                            <option value="0.85" data-name="Kecil (12x16 cm)">Kecil (12x16 cm)</option>
                                            <option value="1.0" data-name="Standar (15x20 cm)" selected>Standar (15x20 cm)</option>
                                            <option value="1.25" data-name="Besar (18x24 cm)">Besar (18x24 cm)</option>
                                            <option value="1.5" data-name="Jumbo (20x28 cm)">Jumbo (20x28 cm)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label>Metode Cetak / Finishing</label>
                                        <select id="kc_print" class="form-control">
                                            <option value="15000" data-name="UV Print Full Color" selected>UV Print Full Color (+Rp 15.000)</option>
                                            <option value="12000" data-name="Grafir Laser">Grafir Laser (+Rp 12.000)</option>
                                            <option value="25000" data-name="Plat Kuningan Etching">Plat Kuningan Etching (+Rp 25.000)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label>Kemasan / Box</label>
                                        <select id="kc_box" class="form-control">
                                            <option value="0" data-name="Tanpa Box (Bubble Wrap)">Tanpa Box (+Rp 0)</option>
                                            <option value="28000" data-name="Box Beludru" selected>Box Beludru (+Rp 28.000)</option>
                                            <option value="32000" data-name="Box Batik Eksklusif">Box Batik Eksklusif (+Rp 32.000)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-4 form-group">
                                        <label>Jumlah Pesanan (Qty)</label>
                                        <input type="number" id="kc_qty" class="form-control" min="1" value="20" />
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Target Margin (%)</label>
                                        <input type="number" id="kc_margin" class="form-control" min="10" max="200" value="55" />
                                    </div>
                                    <div class="col-md-4 form-group">
                                        <label>Diskon Grosir Otomatis</label>
                                        <input type="text" id="kc_disc_lbl" class="form-control" value="5%" readonly />
                                    </div>
                                </div>
                            </div>

                            <!-- RIGHT: Live Result Card -->
                            <div class="col-md-5">
                                <div class="kv-act-panel" style="padding:20px;">
                                    <div style="font-size:11px;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:var(--ay-muted);">ESTIMASI HARGA INSTAN</div>
                                    <div style="font-size:28px;font-weight:800;color:var(--ay-ink);margin:6px 0 2px;" id="kc_sell_unit">Rp 0</div>
                                    <div style="font-size:12.5px;color:var(--ay-ink-soft);margin-bottom:14px;">Harga Jual Satuan (Reseller: <strong id="kc_reseller_unit" class="text-primary">Rp 0</strong>)</div>

                                    <table class="table table-condensed no-margin" style="font-size:13px;">
                                        <tr><td>HPP / Pcs</td><td class="text-right bold" id="kc_hpp_unit">Rp 0</td></tr>
                                        <tr><td>Total Pesanan (<span id="kc_qty_lbl">20</span> pcs)</td><td class="text-right bold" id="kc_total_sell">Rp 0</td></tr>
                                        <tr><td>Estimasi Profit Bersih</td><td class="text-right bold text-success" id="kc_profit">Rp 0</td></tr>
                                    </table>

                                    <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;">
                                        <button type="button" id="kc_copy_wa" class="btn btn-success btn-sm" style="flex:1;"><i class="fa-brands fa-whatsapp"></i> Salin Penawaran WA</button>
                                        <a href="<?php echo admin_url('invoices/invoice'); ?>" class="btn btn-primary btn-sm" style="flex:1;"><i class="fa-solid fa-file-invoice"></i> Buat Invoice</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
    var ids = ['kc_material', 'kc_size', 'kc_print', 'kc_box', 'kc_qty', 'kc_margin'];
    function val(id) { var el = document.getElementById(id); return el ? el.value : ''; }
    function txt(id, v) { var el = document.getElementById(id); if (el) el.textContent = v; }
    function calc() {
        var mat = parseFloat(val('kc_material')) || 0;
        var sz  = parseFloat(val('kc_size')) || 1;
        var pr  = parseFloat(val('kc_print')) || 0;
        var bx  = parseFloat(val('kc_box')) || 0;
        var qty = Math.max(1, parseInt(val('kc_qty'), 10) || 1);
        var mgn = Math.max(5, parseFloat(val('kc_margin')) || 50);

        var disc = qty >= 100 ? 12 : (qty >= 50 ? 8 : (qty >= 20 ? 5 : 0));
        var discEl = document.getElementById('kc_disc_lbl');
        if (discEl) discEl.value = disc + '%';

        var hppUnit = Math.round((mat * sz) + pr + bx);
        var rawSell = hppUnit * (1 + mgn / 100);
        var sellUnit = Math.round((rawSell * (1 - disc / 100)) / 1000) * 1000;
        var resellerUnit = Math.round((sellUnit * 0.90) / 1000) * 1000;
        var totalSell = sellUnit * qty;
        var profit = (sellUnit - hppUnit) * qty;

        txt('kc_hpp_unit', rp(hppUnit));
        txt('kc_sell_unit', rp(sellUnit) + ' / pcs');
        txt('kc_reseller_unit', rp(resellerUnit) + ' / pcs');
        txt('kc_qty_lbl', String(qty));
        txt('kc_total_sell', rp(totalSell));
        txt('kc_profit', rp(profit));
    }
    ids.forEach(function(id) {
        var el = document.getElementById(id);
        if (el) {
            el.addEventListener('change', calc);
            el.addEventListener('input', calc);
        }
    });
    calc();

    var copyBtn = document.getElementById('kc_copy_wa');
    if (copyBtn) {
        copyBtn.addEventListener('click', function() {
            function optName(id) {
                var el = document.getElementById(id);
                return el && el.options[el.selectedIndex] ? (el.options[el.selectedIndex].getAttribute('data-name') || '') : '';
            }
            var spec = [optName('kc_material'), optName('kc_size'), optName('kc_print'), optName('kc_box')].join(', ');
            var msg = "Halo Bapak/Ibu, berikut estimasi penawaran Plakat Custom Karya Veteran:\n" +
                      "- Spesifikasi: " + spec + "\n" +
                      "- Jumlah: " + val('kc_qty') + " pcs\n" +
                      "- Harga Satuan: " + document.getElementById('kc_sell_unit').textContent + "\n" +
                      "- Total Estimasi: " + document.getElementById('kc_total_sell').textContent + "\n" +
                      "Silakan konfirmasi jika ingin kami proses desainnya.";
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(msg).then(function() {
                    if (typeof alert_float === 'function') alert_float('success', 'Teks penawaran WA berhasil disalin!');
                });
            } else {
                prompt('Salin teks penawaran WA:', msg);
            }
        });
    }
});
</script>
<?php init_tail(); ?>
</body>
</html>
