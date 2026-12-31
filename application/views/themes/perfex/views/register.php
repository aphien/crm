<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$companyName = get_option('invoice_company_name') ?: get_option('companyname') ?: 'Karya Veteran';
$darkLogo    = trim((string) get_option('company_logo_dark'));
$mainLogo    = trim((string) get_option('company_logo'));
$logoUrl     = '';
if ($darkLogo !== '' && is_file(FCPATH . 'uploads/company/' . $darkLogo)) {
    $logoUrl = base_url('uploads/company/' . $darkLogo);
} elseif ($mainLogo !== '' && is_file(FCPATH . 'uploads/company/' . $mainLogo)) {
    $logoUrl = base_url('uploads/company/' . $mainLogo);
} else {
    $logoUrl = base_url('modules/kv_suite/assets/icons/icon-192.png');
}
?>
<div class="kv-reg-wrap">
    <div class="kv-reg-card">
        <!-- LEFT: Brand & Benefits Panel -->
        <aside class="kv-reg-aside">
            <div class="kv-reg-brand">
                <img src="<?php echo html_escape($logoUrl); ?>" alt="<?php echo html_escape($companyName); ?>" class="kv-reg-logo" />
                <span><?php echo html_escape($companyName); ?></span>
            </div>
            <div class="kv-reg-badge"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Registrasi Klien / Reseller</div>
            <h1 class="kv-reg-hero-title">Daftar Akun Cepat &amp; Praktis</h1>
            <p class="kv-reg-hero-desc">Cukup isi 5 data singkat untuk mengakses portal klien, memantau pesanan, dan mengunduh faktur resmi secara langsung.</p>

            <ul class="kv-reg-perks">
                <li>
                    <span class="kv-reg-perk-ic"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i></span>
                    <div>
                        <strong>Faktur &amp; Kwitansi Digital</strong>
                        <span>Unduh PDF faktur dan bukti pembayaran kapan saja.</span>
                    </div>
                </li>
                <li>
                    <span class="kv-reg-perk-ic"><i class="fa-solid fa-gears" aria-hidden="true"></i></span>
                    <div>
                        <strong>Pantau Progress Produksi</strong>
                        <span>Lihat tahapan desain, cetak UV, hingga resi pengiriman.</span>
                    </div>
                </li>
                <li>
                    <span class="kv-reg-perk-ic"><i class="fa-solid fa-tags" aria-hidden="true"></i></span>
                    <div>
                        <strong>Akses Khusus Reseller &amp; Grosir</strong>
                        <span>Riwayat pesanan tersimpan rapi untuk repeat order lebih cepat.</span>
                    </div>
                </li>
            </ul>

            <div class="kv-reg-aside-footer">
                <a href="<?php echo site_url('authentication/login'); ?>" class="kv-reg-aside-link">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Login &amp; Lacak Pesanan
                </a>
                <a href="<?php echo site_url('work'); ?>" class="kv-reg-aside-link">
                    <i class="fa-solid fa-display" aria-hidden="true"></i> Live Produksi
                </a>
            </div>
        </aside>

        <!-- RIGHT: Streamlined 5-Field Registration Form -->
        <main class="kv-reg-main">
            <div class="kv-reg-form-head">
                <h2>Buat Akun Klien / Reseller</h2>
                <p>Lengkapi data di bawah ini. Seluruh kolom wajib diisi.</p>
            </div>

            <?php echo form_open('authentication/register', ['id' => 'register-form', 'class' => 'kv-reg-form']); ?>

            <div class="form-group">
                <label class="control-label" for="<?php echo $fields['firstname']; ?>">
                    Nama Lengkap / Nama Usaha <span class="text-danger">*</span>
                </label>
                <div class="kv-input-icon-wrap">
                    <i class="fa-solid fa-user kv-input-ic" aria-hidden="true"></i>
                    <input
                        type="text"
                        class="form-control"
                        name="<?php echo $fields['firstname']; ?>"
                        id="<?php echo $fields['firstname']; ?>"
                        value="<?php echo set_value($fields['firstname']); ?>"
                        placeholder="Contoh: Budi Santoso / Toko Plakat Jaya"
                        autocomplete="name"
                        required
                    />
                </div>
                <?php echo form_error($fields['firstname'], '<div class="kv-field-err">', '</div>'); ?>
            </div>

            <div class="form-group">
                <label class="control-label" for="phonenumber">
                    No. HP / WhatsApp <span class="text-danger">*</span>
                </label>
                <div class="kv-input-icon-wrap">
                    <i class="fa-brands fa-whatsapp kv-input-ic" aria-hidden="true"></i>
                    <input
                        type="tel"
                        class="form-control"
                        name="phonenumber"
                        id="phonenumber"
                        value="<?php echo set_value('phonenumber'); ?>"
                        placeholder="0812xxxxxxxx"
                        autocomplete="tel"
                        required
                    />
                </div>
                <?php echo form_error('phonenumber', '<div class="kv-field-err">', '</div>'); ?>
            </div>

            <div class="form-group">
                <label class="control-label" for="<?php echo $fields['email']; ?>">
                    Email <span class="text-danger">*</span>
                </label>
                <div class="kv-input-icon-wrap">
                    <i class="fa-solid fa-envelope kv-input-ic" aria-hidden="true"></i>
                    <input
                        type="email"
                        class="form-control"
                        name="<?php echo $fields['email']; ?>"
                        id="<?php echo $fields['email']; ?>"
                        value="<?php echo set_value($fields['email']); ?>"
                        placeholder="nama@email.com"
                        autocomplete="email"
                        required
                    />
                </div>
                <?php echo form_error($fields['email'], '<div class="kv-field-err">', '</div>'); ?>
            </div>

            <div class="form-group">
                <label class="control-label" for="address">
                    Alamat <span class="text-danger">*</span>
                </label>
                <div class="kv-input-icon-wrap is-textarea">
                    <i class="fa-solid fa-location-dot kv-input-ic" aria-hidden="true"></i>
                    <textarea
                        class="form-control"
                        name="address"
                        id="address"
                        rows="2"
                        placeholder="Alamat lengkap pengiriman (jalan, kecamatan, kota)"
                        autocomplete="street-address"
                        required
                    ><?php echo set_value('address'); ?></textarea>
                </div>
                <?php echo form_error('address', '<div class="kv-field-err">', '</div>'); ?>
            </div>

            <div class="form-group">
                <label class="control-label" for="password">
                    Kata Sandi <span class="text-danger">*</span>
                </label>
                <div class="kv-input-icon-wrap is-password">
                    <i class="fa-solid fa-lock kv-input-ic" aria-hidden="true"></i>
                    <input
                        type="password"
                        class="form-control"
                        name="password"
                        id="password"
                        placeholder="Minimal 6 karakter"
                        autocomplete="new-password"
                        minlength="6"
                        required
                    />
                    <button type="button" class="kv-pw-toggle" data-target="#password" aria-label="Tampilkan atau sembunyikan kata sandi">
                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <?php echo form_error('password', '<div class="kv-field-err">', '</div>'); ?>
            </div>

            <?php if (is_gdpr() && get_option('gdpr_enable_terms_and_conditions') == 1) { ?>
                <div class="form-group">
                    <div class="checkbox">
                        <input type="checkbox" name="accept_terms_and_conditions" id="accept_terms_and_conditions" <?php echo set_checkbox('accept_terms_and_conditions', 'on'); ?>>
                        <label for="accept_terms_and_conditions">
                            <?php echo _l('gdpr_terms_agree', terms_url()); ?>
                        </label>
                    </div>
                    <?php echo form_error('accept_terms_and_conditions', '<div class="kv-field-err">', '</div>'); ?>
                </div>
            <?php } ?>

            <?php if ($honeypot) { ?>
                <label class="honey-element" for="firstname"></label>
                <input class="honey-element" autocomplete="off" type="text" id="firstname" name="firstname" placeholder="Your first name here">
                <label class="honey-element" for="lastname"></label>
                <input class="honey-element" autocomplete="off" type="text" id="lastname" name="lastname" placeholder="Your last name here">
                <label class="honey-element" for="email"></label>
                <input class="honey-element" autocomplete="off" type="email" id="email" name="email" placeholder="Your e-mail here">
                <label class="honey-element" for="company"></label>
                <input class="honey-element" autocomplete="off" type="text" id="company" name="company" placeholder="Your company here">
            <?php } ?>

            <?php if (show_recaptcha_in_customers_area()) { ?>
                <div class="form-group">
                    <div class="g-recaptcha" data-sitekey="<?php echo get_option('recaptcha_site_key'); ?>"></div>
                    <?php echo form_error('g-recaptcha-response', '<div class="kv-field-err">', '</div>'); ?>
                </div>
            <?php } ?>

            <button type="submit" autocomplete="off" data-loading-text="<?php echo _l('wait_text'); ?>" class="btn btn-info btn-block kv-reg-submit">
                <i class="fa-solid fa-user-check" aria-hidden="true"></i> Daftar Akun Sekarang
            </button>

            <div class="kv-reg-bottom">
                Sudah punya akun? <a href="<?php echo site_url('authentication/login'); ?>">Masuk di sini</a>
            </div>

            <?php echo form_close(); ?>
        </main>
    </div>
</div>
<script>
(function() {
    document.querySelectorAll('.kv-pw-toggle').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var input = document.querySelector(btn.getAttribute('data-target'));
            if (!input) return;
            var isPw = input.type === 'password';
            input.type = isPw ? 'text' : 'password';
            var ic = btn.querySelector('i');
            if (ic) {
                ic.className = isPw ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
            }
        });
    });
})();
</script>
