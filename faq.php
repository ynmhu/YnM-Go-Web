<?php
// YnM-Go GYIK (a régi faq.php üres volt, ez új, ellenőrzött tartalom)
require __DIR__ . '/inc/site.php';
site_header('GYIK', 'faq');
?>
<section class="hero">
  <h1>Gyakori <span class="grad">kérdések</span></h1>
  <p class="lead">Röviden minden, amit az YnM-Go botról tudni érdemes.</p>
</section>
<div class="faq">
  <details open><summary>Mi az YnM-Go?</summary>
    <p>Az YnM közösség Go nyelven írt, moduláris IRC botja. Media értesítéseket, fórum híreket, állapot-riasztásokat, kvízt, AI választ és Discord/Telegram hidat biztosít a csatornákon. Élő állapotát a <a href="/">főoldalon</a> és a <a href="/monitor">monitor oldalon</a> láthatod.</p></details>
  <details><summary>Hol találkozhatok a bottal?</summary>
    <p>Az YnM IRC hálózatán, a főoldalon felsorolt csatornákon. Csatlakozni az <a href="https://irc.ynm.hu" target="_blank" rel="noopener">irc.ynm.hu</a> felületen tudsz.</p></details>
  <details><summary>Milyen parancsokat tud?</summary>
    <p>A legfontosabbak: <code>!help</code> (súgó), <code>!info &lt;cím&gt;</code> (film elérhetősége az YnM Medián), <code>!film</code> (ajánló), <code>!kell &lt;cím&gt; &lt;év&gt;</code> (film kérése), <code>!hirek &lt;téma&gt;</code>, <code>!seen &lt;nick&gt;</code>, <code>!xp</code> / <code>!xptop</code>, <code>!nevnap</code>. Részletek a <a href="/#parancsok">főoldal parancsok részében</a>, a teljes lista a botban a <code>!help</code> paranccsal kérhető.</p></details>
  <details><summary>Mi a TopMedia?</summary>
    <p>Publikus aktivitási statisztika a bot által gyűjtött adatokból: top felhasználók, havi aktivitás és összesített lista a <a href="/topmedia">/topmedia</a> oldalon.</p></details>
  <details><summary>Offline-nak látszik a bot, mit tegyek?</summary>
    <p>Valószínűleg újraindulás vagy frissítés alatt van, ilyenkor pár percen belül visszatér. Ha tartósan offline, jelezd a <a href="https://forum.ynm.hu" target="_blank" rel="noopener">fórumon</a>.</p></details>
  <details><summary>Ki kezelheti a botot?</summary>
    <p>A kezelőfelület a <a href="/panel.php">panel</a> oldalon érhető el, csak jogosult felhasználóknak, belépés után.</p></details>
  <details><summary>Hol a forráskód?</summary>
    <p>Az YnM saját Git szolgáltatásán: <a href="https://git.ynm.hu" target="_blank" rel="noopener">git.ynm.hu</a>.</p></details>
</div>
<?php site_footer(); ?>
