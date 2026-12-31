<?php
// ╔══════════════════════════════════════════════════════════
// ║                      YnM-Go IRC Bot
// ║        Modern, többhálózatos IRC-bot Go nyelven
// ╠══════════════════════════════════════════════════════════
// ║  Szerzői jog © 2025–2026 Márkus (markus@ynm.hu)
// ║
// ║  🌐 https://ynm.hu        – YnM főoldal
// ║  🤖 https://ynm-go.ynm.hu – Bot oldala és dokumentáció
// ║  🐳 https://bot.ynm.hu    – Docker verzió panelje
// ║  🧪 https://demo.ynm.hu   – Online demo
// ║  📊 https://uptime.ynm.hu – Bot uptime rangsor
// ║  💬 https://forum.ynm.hu  – Hivatalos fórum
// ║  🗂️ https://git.ynm.hu/markus/YnM-Go – Forráskód
// ║
// ║  Az YnM-Go rendszert Márkus építette és irányítja,
// ║  AI-asszisztens segítségével. Ember áll a rendszer mögött.
// ║
// ║  Minden jog fenntartva. A kód Márkus tulajdona;
// ║  terjesztése vagy módosítása csak a szerző írásos
// ║  engedélyével engedélyezett.
// ╚══════════════════════════════════════════════════════════

// YnM-Go GYIK (a régi faq.php üres volt, ez új, ellenőrzött tartalom)
require __DIR__ . '/inc/site.php';
site_header(t('faq_title'), 'faq');
?>
<section class="hero">
  <h1><?= t('faq_hero') ?></h1>
  <p class="lead"><?= e(t('faq_lead')) ?></p>
</section>
<div class="faq">
  <details open><summary><?= e(t('faq_q1')) ?></summary>
    <p><?= t('faq_a1') ?></p></details>
  <details><summary><?= e(t('faq_q2')) ?></summary>
    <p><?= t('faq_a2') ?></p></details>
  <details><summary><?= e(t('faq_q3')) ?></summary>
    <p><?= t('faq_a3') ?></p></details>
  <details><summary><?= e(t('faq_q4')) ?></summary>
    <p><?= t('faq_a4') ?></p></details>
  <details><summary><?= e(t('faq_q5')) ?></summary>
    <p><?= t('faq_a5') ?></p></details>
  <details><summary><?= e(t('faq_q6')) ?></summary>
    <p><?= t('faq_a6') ?></p></details>
  <details><summary><?= e(t('faq_q7')) ?></summary>
    <p><?= t('faq_a7') ?></p></details>
</div>
<?php site_footer(); ?>
