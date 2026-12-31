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

// Web Help buborék (Márkus, 2026-12-31): lebegő Help gomb
// YnM-Go logóval, kattintásra kis help kliens. Csak a főoldal
// (index.php) és a panel nyitóoldala (panel.php?page=ynm,
// belépés előtt) include-olja; belső/bejelentkezett panel
// oldalakon nem jelenik meg. Panel Bot Controlban kikapcsolva
// itt sem renderelődik.
declare(strict_types=1);

require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/asset.php';

(function (): void {
    // Bekapcsolt állapot a bottól (localhost, rövid timeout).
    // Bot leállás/kikapcsolt állapot esetén nincs buborék.
    $ctx = stream_context_create(['http' => ['timeout' => 0.8, 'ignore_errors' => true]]);
    $raw = @file_get_contents('http://127.0.0.1:4466/api/web-help/status', false, $ctx);
    $status = $raw === false ? null : json_decode($raw, true);
    if (!is_array($status) || empty($status['enabled'])) return;

    $lang = ynm_lang();
    $texts = [
        'hu' => ['title' => 'Segítség', 'sub' => 'Írj, Márkus megkapja WhatsAppon és IRC-n is.',
            'name' => 'Neved (opcionális)', 'msg' => 'Írd ide az üzeneted…', 'send' => 'Küldés',
            'close' => 'Bezárás', 'greet' => 'Szia! Miben segíthetek? Írj nyugodtan, az üzeneted Márkushoz megy.',
            'expired' => 'Ez a beszélgetés lejárt. Írj újra, új beszélgetés indul.',
            'error' => 'Hiba történt, próbáld újra kicsit később.',
            'rate' => 'Túl sok üzenet, várj egy percet.', 'code' => 'Kódod'],
        'ro' => ['title' => 'Ajutor', 'sub' => 'Scrie, Márkus primește pe WhatsApp și IRC.',
            'name' => 'Numele tău (opțional)', 'msg' => 'Scrie mesajul aici…', 'send' => 'Trimite',
            'close' => 'Închide', 'greet' => 'Salut! Cu ce te pot ajuta? Scrie liniștit, mesajul ajunge la Márkus.',
            'expired' => 'Această conversație a expirat. Scrie din nou, începe una nouă.',
            'error' => 'A apărut o eroare, încearcă din nou mai târziu.',
            'rate' => 'Prea multe mesaje, așteaptă un minut.', 'code' => 'Codul tău'],
        'en' => ['title' => 'Help', 'sub' => 'Write here, Márkus gets it on WhatsApp and IRC.',
            'name' => 'Your name (optional)', 'msg' => 'Type your message…', 'send' => 'Send',
            'close' => 'Close', 'greet' => 'Hi! How can I help? Just write, your message goes to Márkus.',
            'expired' => 'This conversation expired. Write again to start a new one.',
            'error' => 'Something went wrong, please try again later.',
            'rate' => 'Too many messages, please wait a minute.', 'code' => 'Your code'],
        'ru' => ['title' => 'Помощь', 'sub' => 'Пишите, Márkus получит в WhatsApp и IRC.',
            'name' => 'Ваше имя (необязательно)', 'msg' => 'Напишите сообщение…', 'send' => 'Отправить',
            'close' => 'Закрыть', 'greet' => 'Привет! Чем помочь? Пишите, сообщение уйдёт Márkus.',
            'expired' => 'Этот разговор истёк. Напишите снова, начнётся новый.',
            'error' => 'Что-то пошло не так, попробуйте позже.',
            'rate' => 'Слишком много сообщений, подождите минуту.', 'code' => 'Ваш код'],
        'de' => ['title' => 'Hilfe', 'sub' => 'Schreib hier, Márkus bekommt es per WhatsApp und IRC.',
            'name' => 'Dein Name (optional)', 'msg' => 'Nachricht hier schreiben…', 'send' => 'Senden',
            'close' => 'Schließen', 'greet' => 'Hallo! Wie kann ich helfen? Schreib einfach, deine Nachricht geht an Márkus.',
            'expired' => 'Dieses Gespräch ist abgelaufen. Schreib erneut für ein neues.',
            'error' => 'Etwas ist schiefgelaufen, bitte später erneut versuchen.',
            'rate' => 'Zu viele Nachrichten, bitte eine Minute warten.', 'code' => 'Dein Code'],
    ];
    $t = $texts[$lang] ?? $texts['en'];
    $e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $logo = '<picture><source type="image/avif" srcset="' . $e(ynm_asset_url('/img/ynm-go-logo-96.avif')) . '">'
        . '<source type="image/webp" srcset="' . $e(ynm_asset_url('/img/ynm-go-logo-96.webp')) . '">'
        . '<img src="' . $e(ynm_asset_url('/img/ynm-go-logo-96.png')) . '" alt="YnM-Go" width="40" height="40" decoding="async"></picture>';
    ?>
<link rel="stylesheet" href="<?= $e(ynm_asset_url('/css/webhelp.css')) ?>">
<div id="ynmWebHelp" data-lang="<?= $e($lang) ?>"
     data-greet="<?= $e($t['greet']) ?>" data-expired="<?= $e($t['expired']) ?>"
     data-error="<?= $e($t['error']) ?>" data-rate="<?= $e($t['rate']) ?>"
     data-code-label="<?= $e($t['code']) ?>">
  <button type="button" id="ynmWebHelpBtn" aria-haspopup="dialog" aria-expanded="false" aria-label="Help">
    <?= $logo ?><span>Help</span><span id="ynmWebHelpBadge" hidden>1</span>
  </button>
  <section id="ynmWebHelpPanel" role="dialog" aria-label="<?= $e($t['title']) ?>" hidden>
    <header>
      <?= $logo ?>
      <div class="ynm-wh-head"><strong>YnM-Go <?= $e($t['title']) ?></strong>
        <small><?= $e($t['sub']) ?></small>
        <small id="ynmWebHelpCode" hidden></small></div>
      <button type="button" id="ynmWebHelpClose" aria-label="<?= $e($t['close']) ?>">×</button>
    </header>
    <div id="ynmWebHelpMsgs" aria-live="polite"></div>
    <div class="ynm-wh-form">
      <input type="text" id="ynmWebHelpName" maxlength="40" autocomplete="name"
             placeholder="<?= $e($t['name']) ?>">
      <input type="text" id="ynmWebHelpWebsite" tabindex="-1" autocomplete="off"
             aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0">
      <textarea id="ynmWebHelpText" maxlength="500" rows="2"
                placeholder="<?= $e($t['msg']) ?>"></textarea>
      <button type="button" id="ynmWebHelpSend"><?= $e($t['send']) ?></button>
    </div>
  </section>
</div>
<script src="<?= $e(ynm_asset_url('/js/webhelp.js')) ?>" defer></script>
    <?php
})();
