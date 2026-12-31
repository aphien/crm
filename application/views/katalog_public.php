<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Katalog Produk - <?php echo html_escape($company_name); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
<link href="<?php echo base_url('modules/kv_suite/assets/vendor/fontawesome/css/all.min.css?v=6.7.2'); ?>" rel="stylesheet" />
<script>
(function(){try{var t=localStorage.getItem('kv_theme');if(t==='dark'){document.documentElement.classList.add('kv-dark');document.documentElement.setAttribute('data-kv-theme','dark');}}catch(e){}})();
</script>
<style>
:root { --bg:#f2f2f7; --card:#ffffff; --ink:#0f172a; --soft:#475569; --border:#e2e8f0; --navy:#071a3f; --accent:#1d4ed8; }
html.kv-dark { --bg:#0b0d14; --card:#161923; --ink:#f8fafc; --soft:#cbd5e1; --border:#272c3d; --navy:#11141d; --accent:#93c5fd; }
* { box-sizing:border-box; }
body { margin:0; font-family:'Plus Jakarta Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif; background:var(--bg); color:var(--ink); -webkit-font-smoothing:antialiased; }
.kv-k-nav { background:var(--navy); color:#fff; padding:14px 20px; border-bottom:1px solid rgba(255,255,255,0.1); position:sticky; top:0; z-index:20; }
.kv-k-nav-in { max-width:1120px; margin:0 auto; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
.kv-k-brand { display:flex; align-items:center; gap:12px; text-decoration:none; color:#fff; font-weight:800; font-size:15px; }
.kv-k-brand img { height:38px; width:auto; max-width:155px; object-fit:contain; background:#fff; padding:4px 10px; border-radius:10px; }
.kv-k-nav-acts { display:flex; align-items:center; gap:8px; }
.kv-k-btn { display:inline-flex; align-items:center; gap:6px; padding:8px 13px; border-radius:10px; font-size:13px; font-weight:700; text-decoration:none; cursor:pointer; border:1px solid rgba(255,255,255,0.25); background:rgba(255,255,255,0.12); color:#fff; }
.kv-k-btn.is-white { background:#fff; color:#071a3f; border-color:#fff; }
.kv-k-wrap { max-width:1120px; margin:24px auto 48px; padding:0 16px; }
.kv-k-hero { background:linear-gradient(135deg,#061432 0%,#0b1f4d 55%,#1f4f95 100%); background-color:#071a3f; color:#fff; border-radius:22px; padding:28px 26px; margin-bottom:22px; display:flex; align-items:center; justify-content:space-between; gap:18px; flex-wrap:wrap; }
.kv-k-hero h1 { margin:0 0 6px; font-size:24px; font-weight:800; }
.kv-k-hero p { margin:0; font-size:13.5px; color:rgba(226,232,240,0.92); max-width:560px; line-height:1.55; }
.kv-k-search { flex:1 1 280px; max-width:360px; position:relative; }
.kv-k-search i { position:absolute; left:14px; top:50%; transform:translateY(-50%); color:#64748b; }
.kv-k-search input { width:100%; height:44px; border-radius:12px; border:none; padding:0 14px 0 40px; font-size:14px; font-family:inherit; color:#0f172a; background:#fff; }
.kv-k-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(275px,1fr)); gap:16px; }
.kv-k-card { background:var(--card); border:1px solid var(--border); border-radius:18px; overflow:hidden; display:flex; flex-direction:column; justify-content:space-between; }
.kv-k-media { position:relative; width:100%; aspect-ratio:16/10; background:linear-gradient(135deg,#edf3ff 0%,#e2e8f0 100%); display:flex; align-items:center; justify-content:center; overflow:hidden; border-bottom:1px solid var(--border); }
html.kv-dark .kv-k-media { background:linear-gradient(135deg,#1d2231 0%,#11141d 100%); }
.kv-k-media img { width:100%; height:100%; object-fit:cover; display:block; }
.kv-k-placeholder { display:flex; flex-direction:column; align-items:center; gap:6px; color:var(--soft); font-size:12px; font-weight:600; }
.kv-k-placeholder i { font-size:32px; color:var(--accent); opacity:0.8; }
.kv-k-body { padding:16px 18px 18px; display:flex; flex-direction:column; justify-content:space-between; gap:12px; flex:1; }
.kv-k-title { margin:0 0 6px; font-size:15.5px; font-weight:800; color:var(--ink); line-height:1.35; }
.kv-k-desc { margin:0; font-size:12.5px; color:var(--soft); line-height:1.5; }
.kv-k-price { font-size:20px; font-weight:800; color:var(--accent); margin-top:8px; }
.kv-k-tiers { display:flex; flex-wrap:wrap; gap:6px; margin-top:8px; }
.kv-k-tier { font-size:11px; font-weight:700; padding:3px 8px; border-radius:999px; background:rgba(37,99,235,0.12); color:var(--accent); }
.kv-k-wa { display:inline-flex; align-items:center; justify-content:center; gap:7px; width:100%; padding:10px 14px; border-radius:11px; background:#047857; color:#fff; font-weight:700; font-size:13.5px; text-decoration:none; }
.kv-k-wa:hover { background:#065f46; }
</style>
</head>
<body>
<header class="kv-k-nav">
    <div class="kv-k-nav-in">
        <a href="<?php echo site_url('katalog'); ?>" class="kv-k-brand">
            <img src="<?php echo html_escape($logo_url); ?>" alt="<?php echo html_escape($company_name); ?>" />
            <span><?php echo html_escape($company_name); ?></span>
        </a>
        <div class="kv-k-nav-acts">
            <button type="button" id="kvKatThemeBtn" class="kv-k-btn"><i class="fa-solid fa-moon"></i> <span>Mode Gelap</span></button>
            <a href="<?php echo site_url('authentication/login'); ?>" class="kv-k-btn is-white"><i class="fa-solid fa-truck-fast"></i> Lacak &amp; Login</a>
        </div>
    </div>
</header>

<main class="kv-k-wrap">
    <section class="kv-k-hero">
        <div>
            <h1>Katalog Plakat &amp; Souvenir Custom</h1>
            <p>Pilih model plakat sesuai kebutuhan acara, wisuda, atau instansi Anda. Tersedia harga grosir &amp; reseller langsung dari workshop kami.</p>
        </div>
        <div class="kv-k-search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="search" id="kvKatSearch" placeholder="Cari produk plakat, akrilik, box..." autocomplete="off" />
        </div>
    </section>

    <div class="kv-k-grid" id="kvKatGrid">
        <?php if (empty($items)): ?>
            <div class="kv-k-card"><div class="kv-k-body"><p class="kv-k-desc">Katalog produk sedang disiapkan.</p></div></div>
        <?php else: foreach ($items as $it):
            $waMsg = rawurlencode('Halo ' . $company_name . ', saya tertarik memesan produk "' . $it['description'] . '" (Harga dasar ' . kv_rupiah($it['rate']) . '). Mohon informasi detail & estimasi pengerjaannya.');
            $waHref = $cs_wa !== '' ? ('https://wa.me/' . $cs_wa . '?text=' . $waMsg) : site_url('authentication/login');
            $imgUrl = (!empty($it['image']) && is_file(FCPATH . 'uploads/kv_suite/products/' . $it['image']))
                ? base_url('uploads/kv_suite/products/' . $it['image']) : '';
        ?>
        <article class="kv-k-card" data-search="<?php echo html_escape(strtolower($it['description'] . ' ' . ($it['long_description'] ?? ''))); ?>">
            <div class="kv-k-media">
                <?php if ($imgUrl !== ''): ?>
                    <img src="<?php echo html_escape($imgUrl); ?>" alt="<?php echo html_escape($it['description']); ?>" loading="lazy" />
                <?php else: ?>
                    <div class="kv-k-placeholder">
                        <i class="fa-solid fa-award" aria-hidden="true"></i>
                        <span><?php echo html_escape($company_name); ?></span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="kv-k-body">
                <div>
                    <h2 class="kv-k-title"><?php echo html_escape($it['description']); ?></h2>
                    <?php if (!empty($it['long_description'])): ?>
                        <p class="kv-k-desc"><?php echo html_escape(mb_strimwidth(strip_tags($it['long_description']), 0, 120, '...')); ?></p>
                    <?php endif; ?>
                    <div class="kv-k-price"><?php echo kv_rupiah($it['rate']); ?> <span style="font-size:12px;font-weight:600;color:var(--soft);">/ <?php echo html_escape($it['unit'] ?: 'pcs'); ?></span></div>
                    <?php if (!empty($it['tiers'])): ?>
                        <div class="kv-k-tiers">
                            <?php foreach ($it['tiers'] as $t): ?>
                                <span class="kv-k-tier"><?php echo (int) $t['min_qty']; ?>+ pcs: <?php echo kv_rupiah($t['unit_price']); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <a href="<?php echo html_escape($waHref); ?>" target="_blank" rel="noopener" class="kv-k-wa">
                    <i class="fa-brands fa-whatsapp"></i> Pesan via WhatsApp
                </a>
            </div>
        </article>
        <?php endforeach; endif; ?>
    </div>
</main>
<script>
(function(){
    var inp = document.getElementById('kvKatSearch');
    if (inp) {
        inp.addEventListener('input', function() {
            var q = inp.value.trim().toLowerCase();
            document.querySelectorAll('#kvKatGrid .kv-k-card').forEach(function(c) {
                var s = c.getAttribute('data-search') || '';
                c.style.display = (!q || s.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }
    var btn = document.getElementById('kvKatThemeBtn');
    function sync() {
        if (!btn) return;
        var d = document.documentElement.classList.contains('kv-dark');
        btn.innerHTML = d ? '<i class="fa-solid fa-sun"></i> <span>Mode Terang</span>' : '<i class="fa-solid fa-moon"></i> <span>Mode Gelap</span>';
    }
    sync();
    if (btn) btn.addEventListener('click', function() {
        var next = document.documentElement.classList.contains('kv-dark') ? 'light' : 'dark';
        document.documentElement.classList.toggle('kv-dark', next === 'dark');
        document.documentElement.setAttribute('data-kv-theme', next);
        try { localStorage.setItem('kv_theme', next); } catch (e) {}
        sync();
    });
})();
</script>
</body>
</html>
