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

// Open Graph / Twitter megosztási előnézet (WhatsApp, Facebook, Telegram…)
declare(strict_types=1);

function ynm_og_e($v): string { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }

// Oldalspecifikus leírások nyelvenként; ismeretlen oldalra a meta_desc esik vissza.
function ynm_og_desc(string $active): string {
    $lang = function_exists('ynm_lang') ? ynm_lang() : 'en';
    $d = [
        'faq' => [
            'hu' => 'YnM-Go gyakori kérdések: parancsok, regisztráció, jogok és használat.',
            'ro' => 'Întrebări frecvente YnM-Go: comenzi, înregistrare, drepturi și utilizare.',
            'en' => 'YnM-Go FAQ: commands, registration, permissions and usage.',
            'ru' => 'Частые вопросы YnM-Go: команды, регистрация, права и использование.',
            'de' => 'YnM-Go FAQ: Befehle, Registrierung, Rechte und Nutzung.',
        ],
        'stats' => [
            'hu' => 'YnM-Go statisztika: csatornák, felhasználók, aktivitás és XP rangsor.',
            'ro' => 'Statistici YnM-Go: canale, utilizatori, activitate și clasament XP.',
            'en' => 'YnM-Go statistics: channels, users, activity and XP ranking.',
            'ru' => 'Статистика YnM-Go: каналы, пользователи, активность и рейтинг XP.',
            'de' => 'YnM-Go Statistiken: Kanäle, Nutzer, Aktivität und XP-Rangliste.',
        ],
        'monitor' => [
            'hu' => 'YnM szolgáltatások monitora: élő állapot és elérhetőség.',
            'ro' => 'Monitor servicii YnM: stare live și disponibilitate.',
            'en' => 'YnM services monitor: live status and availability.',
            'ru' => 'Монитор сервисов YnM: состояние и доступность в реальном времени.',
            'de' => 'YnM Dienste-Monitor: Live-Status und Verfügbarkeit.',
        ],
        'topmedia' => [
            'hu' => 'YnM TopMedia: legnépszerűbb filmek és médiák az YnM közösségben.',
            'ro' => 'YnM TopMedia: cele mai populare filme și media în comunitatea YnM.',
            'en' => 'YnM TopMedia: most popular films and media in the YnM community.',
            'ru' => 'YnM TopMedia: самые популярные фильмы и медиа сообщества YnM.',
            'de' => 'YnM TopMedia: beliebteste Filme und Medien der YnM-Community.',
        ],
        'keresek' => [
            'hu' => 'Filmkérések YnM-Go-n: kérj filmet magyar szinkronnal vagy felirattal.',
            'ro' => 'Cereri de filme pe YnM-Go: cere un film cu dublaj sau subtitrare maghiară.',
            'en' => 'Movie requests on YnM-Go: request a film with Hungarian dub or subtitles.',
            'ru' => 'Запросы фильмов на YnM-Go: закажите фильм с венгерским дубляжом или субтитрами.',
            'de' => 'Filmwünsche auf YnM-Go: Film mit ungarischer Synchronisation oder Untertiteln wünschen.',
        ],
        'tamagotchi' => [
            'hu' => 'YnM-Go Tamagotchi: etesd, itasd, játssz vele — a szoba virtuális kedvence nő és fejlődik.',
            'ro' => 'Tamagotchi YnM-Go: hrănește-l, dă-i apă, joacă-te cu el — animalul virtual al canalului crește.',
            'en' => 'YnM-Go Tamagotchi: feed it, water it, play with it — the channel virtual pet grows up.',
            'ru' => 'Тамагочи YnM-Go: кормите, поите, играйте — виртуальный питомец канала растёт.',
            'de' => 'YnM-Go Tamagotchi: füttern, tränken, spielen — das virtuelle Haustier des Kanals wächst.',
        ],
    ];
    if (isset($d[$active][$lang])) return $d[$active][$lang];
    if (isset($d[$active]['en'])) return $d[$active]['en'];
    return function_exists('t') ? t('meta_desc') : 'YnM-Go IRC Bot';
}

function ynm_og_image(string $active): string {
    $known = ['tamagotchi', 'stats', 'faq', 'monitor', 'topmedia', 'keresek', 'panel'];
    $name = in_array($active, $known, true) ? $active : 'default';
    $file = __DIR__ . '/../img/og-' . $name . '.jpg';
    $v = is_file($file) ? '?v=' . filemtime($file) . '-' . filesize($file) : '';
    return 'https://ynm-go.ynm.hu/img/og-' . $name . '.jpg' . $v;
}

// Kanonikus URL: csak a room paraméter marad meg (tamagotchi), a többi query nem.
function ynm_og_url(): string {
    $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
    $path = '/' . ltrim($path, '/');
    $url = 'https://ynm-go.ynm.hu' . $path;
    $room = (string)($_GET['room'] ?? '');
    if ($room !== '' && strlen($room) <= 50 && preg_match('/^#[A-Za-z0-9_\-\[\]{}^`|]+$/', $room)) {
        $url .= '?room=' . rawurlencode($room);
    }
    return $url;
}

function ynm_og_room(): string {
    $room = (string)($_GET['room'] ?? '');
    if ($room !== '' && strlen($room) <= 50 && preg_match('/^#[A-Za-z0-9_\-\[\]{}^`|]+$/', $room)) return $room;
    return '';
}

function ynm_og_tags(string $title, string $desc, string $image, string $url): string {
    $lang = function_exists('ynm_lang') ? ynm_lang() : 'en';
    $locales = ['hu' => 'hu_HU', 'ro' => 'ro_RO', 'en' => 'en_US', 'ru' => 'ru_RU', 'de' => 'de_DE'];
    $locale = $locales[$lang] ?? 'en_US';
    $out = '<link rel="canonical" href="' . ynm_og_e($url) . '">' . "\n";
    $out .= '<meta property="og:type" content="website">' . "\n";
    $out .= '<meta property="og:site_name" content="YnM-Go">' . "\n";
    $out .= '<meta property="og:locale" content="' . $locale . '">' . "\n";
    $out .= '<meta property="og:title" content="' . ynm_og_e($title) . '">' . "\n";
    $out .= '<meta property="og:description" content="' . ynm_og_e($desc) . '">' . "\n";
    $out .= '<meta property="og:url" content="' . ynm_og_e($url) . '">' . "\n";
    $out .= '<meta property="og:image" content="' . ynm_og_e($image) . '">' . "\n";
    $out .= '<meta property="og:image:secure_url" content="' . ynm_og_e($image) . '">' . "\n";
    $out .= '<meta property="og:image:type" content="image/jpeg">' . "\n";
    $out .= '<meta property="og:image:width" content="1200">' . "\n";
    $out .= '<meta property="og:image:height" content="630">' . "\n";
    $out .= '<meta property="og:image:alt" content="YnM-Go logo">' . "\n";
    $out .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
    $out .= '<meta name="twitter:title" content="' . ynm_og_e($title) . '">' . "\n";
    $out .= '<meta name="twitter:description" content="' . ynm_og_e($desc) . '">' . "\n";
    $out .= '<meta name="twitter:image" content="' . ynm_og_e($image) . '">' . "\n";
    return $out;
}
