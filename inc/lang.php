<?php
// YnM-Go HU/RO/EN nyelvkezelés
// Sorrend: ?lang=hu|ro|en  ->  ynm-lang cookie  ->  böngésző nyelve  ->  angol (alap)
declare(strict_types=1);

function ynm_langs(): array { return ['hu', 'ro', 'en']; }

function ynm_detect_lang(): string {
    static $lang = null;
    if ($lang !== null) return $lang;
    $valid = ynm_langs();
    $q = strtolower((string)($_GET['lang'] ?? ''));
    if (in_array($q, $valid, true)) {
        $lang = $q;
        if (!headers_sent()) {
            setcookie('ynm-lang', $lang, [
                'expires' => time() + 365 * 24 * 3600,
                'path' => '/',
                'samesite' => 'Lax',
            ]);
        }
        $_COOKIE['ynm-lang'] = $lang;
        return $lang;
    }
    $c = strtolower((string)($_COOKIE['ynm-lang'] ?? ''));
    if (in_array($c, $valid, true)) return $lang = $c;
    // Böngésző nyelve (Accept-Language, súlyozás szerint)
    $accept = (string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    if ($accept !== '') {
        $prefs = [];
        foreach (explode(',', $accept) as $part) {
            $bits = explode(';q=', trim($part));
            $code = strtolower(substr(trim($bits[0]), 0, 2));
            $prefs[] = [$code, isset($bits[1]) ? (float)$bits[1] : 1.0];
        }
        usort($prefs, fn($a, $b) => $b[1] <=> $a[1]);
        foreach ($prefs as [$code]) {
            if (in_array($code, $valid, true)) return $lang = $code;
        }
    }
    return $lang = 'en';
}

function ynm_lang(): string { return ynm_detect_lang(); }

/** Fordítás kulcs alapján; hiányzó kulcsnál angol, végső esetben maga a kulcs. */
function t(string $key): string {
    static $dict = null;
    if ($dict === null) $dict = ynm_translations();
    $lang = ynm_lang();
    return $dict[$lang][$key] ?? $dict['en'][$key] ?? $dict['hu'][$key] ?? $key;
}

/** Belső link az aktuális nyelvvel, pl. lang_url('/stats') -> /stats?lang=ro */
function lang_url(string $path): string {
    $lang = ynm_lang();
    if (str_starts_with($path, 'https://') || str_starts_with($path, 'http://')) return $path;
    $hash = '';
    if (($p = strpos($path, '#')) !== false) { $hash = substr($path, $p); $path = substr($path, 0, $p); }
    $sep = str_contains($path, '?') ? '&' : '?';
    return $path . $sep . 'lang=' . $lang . $hash;
}

/** HU | RO | EN váltó HTML. $extraQuery: megőrzendő paraméterek (lang nélkül). */
function lang_switcher_html(array $extraQuery = [], string $class = 'lang-switch'): string {
    $cur = ynm_lang();
    $labels = ['hu' => 'HU', 'ro' => 'RO', 'en' => 'EN'];
    $names = ['hu' => 'Magyar', 'ro' => 'Română', 'en' => 'English'];
    $out = '<span class="' . htmlspecialchars($class, ENT_QUOTES, 'UTF-8') . '" role="group" aria-label="'
        . htmlspecialchars(t('language'), ENT_QUOTES, 'UTF-8') . '">';
    foreach ($labels as $code => $label) {
        $q = $extraQuery;
        $q['lang'] = $code;
        $href = '?' . http_build_query($q);
        $active = $code === $cur ? ' class="active" aria-current="true"' : '';
        // Panel nézetek hash-ben élnek: váltáskor őrizzük meg a hash-t is.
        $out .= '<a' . $active . ' href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '"'
            . ' title="' . htmlspecialchars($names[$code], ENT_QUOTES, 'UTF-8') . '"'
            . ' onclick="try{localStorage.setItem(\'ynm-lang\',\'' . $code . '\');if(location.hash)this.href=this.href.split(\'#\')[0]+location.hash;}catch(e){}">'
            . $label . '</a>';
    }
    return $out . '</span>';
}

/** JS: localStorage szinkron + cookie nélküli, mentett nyelv érvényesítése egyszeri átirányítással. */
function lang_sync_script(): string {
    $cur = ynm_lang();
    return "<script>(function(){try{"
        . "var cur='" . $cur . "';"
        . "var hasParam=/[?&]lang=(hu|ro|en)(&|#|\$)/.test(location.search);"
        . "var hasCookie=/(^|;\\s*)ynm-lang=(hu|ro|en)/.test(document.cookie);"
        . "var saved=localStorage.getItem('ynm-lang');"
        . "if(!hasParam&&!hasCookie&&saved&&saved!==cur&&['hu','ro','en'].indexOf(saved)>=0){"
        . "var u=new URL(location.href);u.searchParams.set('lang',saved);location.replace(u.toString());return;}"
        . "localStorage.setItem('ynm-lang',cur);"
        . "}catch(e){}})();</script>\n";
}

function ynm_translations(): array {
    return [
    'hu' => [
        'language' => 'Nyelv',
        'nav_home' => 'Főoldal', 'nav_commands' => 'Parancsok', 'nav_stats' => 'Statisztika',
        'nav_topmedia' => 'TopMedia', 'nav_requests' => 'Film kérések', 'nav_monitor' => 'Monitor',
        'nav_faq' => 'GYIK', 'nav_forum' => 'Fórum', 'nav_git' => 'Git', 'nav_more' => 'Továbbiak',
        'login' => 'Belépés', 'back_home' => '← Főoldal',
        'theme_toggle' => 'Téma váltása', 'theme_title' => 'Világos / sötét téma',
        'meta_desc' => 'YnM-Go - az YnM IRC botja: élő állapot, csatornák, parancsok, statisztika és TopMedia.',
        'footer_text' => 'az YnM közösség IRC botja.', 'footer_nav' => 'Lábléc', 'main_nav' => 'Fő navigáció',
        'panel' => 'Panel',
        // Főoldal
        'home_title' => 'Főoldal',
        'hero_title' => 'YnM-Go, az YnM <span class="grad">IRC botja</span>',
        'hero_lead' => 'Go nyelven írt, moduláris IRC bot az YnM közösség számára: media értesítések, fórum hírek, állapot-riasztások, játék és AI válasz - egy botban, éjjel-nappal a csatornákon.',
        'join_irc' => 'Csatlakozz az IRC-hez', 'stats_btn' => 'Statisztika',
        'topmedia_stats' => 'TopMedia statisztika',
        'live_status' => 'Élő állapot', 'updated' => 'frissítve',
        'nick' => 'Nick', 'uptime' => 'Uptime', 'channels' => 'Csatornák', 'users' => 'Felhasználók',
        'cpu' => 'CPU', 'version' => 'Verzió', 'present_in' => 'Ezekben a szobákban van jelen:',
        'offline_msg' => 'A bot állapota jelenleg nem érhető el (offline vagy újraindulás alatt). Próbáld újra kicsit később, vagy nézd meg a <a href="%s">monitor oldalt</a>.',
        'what_can' => 'Mit tud a bot?', 'what_can_sub' => 'A legfontosabb funkciók röviden.',
        'card_media_t' => 'Media értesítések',
        'card_media_d' => 'Új filmekről és sorozatokról értesít a csatornákon a Jellyfin media szerver alapján, és segít megtalálni, mi érhető el.',
        'card_forum_t' => 'Fórum hírek',
        'card_forum_d' => 'Az <a href="https://forum.ynm.hu" target="_blank" rel="noopener">YnM fórum</a> újdonságait és a friss híreket behozza az IRC-re, hogy semmiről ne maradj le.',
        'card_smart_t' => 'Állapot- és SMART-riasztások',
        'card_smart_d' => 'Figyeli a szerver és a lemezek állapotát, és riaszt a csatornán, ha valami rendelleneset észlel.',
        'card_quiz_t' => 'Quiz és játék',
        'card_quiz_d' => 'Kvíz, XP-rendszer és toplisták: a legaktívabb beszélgetők a <a href="%s">statisztika</a> és a <a href="%s">TopMedia</a> oldalon is visszaköszönnek.',
        'card_ai_t' => 'AI válasz',
        'card_ai_d' => 'Segítőkész AI asszisztens a csatornákon: kérdezz tőle, és válaszol.',
        'card_bridge_t' => 'Discord / Telegram híd',
        'card_bridge_d' => 'Összeköti az IRC-t a Discord és Telegram felületekkel, így mindenki ott beszélgethet, ahol szeret.',
        'commands_h' => 'Parancsok',
        'commands_sub' => 'A leggyakrabban használt parancsok az IRC csatornákon. A teljes lista a botban: <code>!help</code>',
        'cmd_col' => 'Parancs', 'what_col' => 'Mit csinál?',
        'cmd_help' => 'Súgó: <code>!help</code> vagy <code>!help &lt;parancs&gt;</code>',
        'cmd_info' => 'Megírja, elérhető-e az adott film az YnM Medián, és miről szól. Pl. <code>!info Harry Potter</code>',
        'cmd_film' => 'Filmajánló az YnM Media kínálatából.',
        'cmd_kell' => 'Film kérése. Pl. <code>!kell Mennydörgés 2012</code> (az évjárat megadása fontos).',
        'cmd_hirek' => 'Kiírja a legfrissebb híreket a témában. Pl. <code>!hirek chatgpt</code>',
        'cmd_seen' => 'Kiírja, mikor és mit írt utoljára az illető.',
        'cmd_xp' => 'Saját XP, illetve a legtöbbet beszélő felhasználók toplistája.',
        'cmd_nevnap' => 'Kiírja a napi névnapot.',
        'cmd_ping' => 'A bot elérhetősége és futási ideje.',
        'community_h' => 'YnM közösség',
        'community_sub' => 'A bot az YnM platform része - nézz körül a többi szolgáltatásban is.',
        'comm_irc_d' => 'Beszélgess a közösséggel, és próbáld ki a bot parancsait élőben.',
        'comm_forum_d' => 'Hírek, beszélgetések és segítség az YnM fórumán.',
        'comm_git_d' => 'Az YnM-Go és a többi YnM projekt forráskódja.',
        'admin_panel' => 'Admin panel',
        'comm_panel_d' => 'Belépés a bot kezelőfelületére (csak jogosultaknak).',
        'comm_stats_d' => 'Top írók, csatornák és óránkénti aktivitás az XP-rendszer alapján.',
        'nav_uptime' => 'Uptime', 'uptime_btn' => 'Bot Slave', 'comm_uptime_d' => 'Élő bot uptime rangsor: melyik bot mióta online, melyik szerveren.', 'uptime_h' => 'Bot Slave', 'uptime_sub' => 'Csak az YnM-Go slave botok élő állapota. A fő bot (YnM-Beta) fent látszik, az összes bot listája az uptime.ynm.hu oldalon van.', 'uptime_open' => 'Teljes uptime rangsor', 'bots_online' => 'slave online', 'uptime_none' => 'Most nincs slave bot online, vagy az adatok nem érhetők el. Teljes lista:',
        'panel_refresh' => 'Frissítés', 'panel_channels' => 'Csatornák', 'panel_users' => 'Felhasználók és jogok', 'panel_status_card' => 'Állapot', 'panel_bot_info' => 'Bot adatok', 'panel_system' => 'Rendszer', 'panel_dashboard' => 'Bot irányítópult - teljes statisztika',
        // Statisztika
        'stats_title' => 'Statisztika',
        'stats_hero' => 'IRC <span class="grad">statisztika</span>',
        'stats_lead' => 'Ki beszél a legtöbbet, melyik csatorna a legaktívabb, és mikor pezseg az élet? Az XP-rendszer adatai alapján.',
        'data_updated' => 'Adatok frissítve', 'source' => 'forrás',
        'total_messages' => 'Összes üzenet', 'total_xp' => 'Összes XP',
        'active_users' => 'Felhasználók', 'max_level' => 'Legmagasabb szint',
        'social_h' => 'Ki kivel beszél', 'social_sub' => 'Pókháló: ki kinek írt a legtöbbször (nick említés alapján). Az él vastagsága és száma az üzenetek számát mutatja, a nick mellett a kedvenc emoji látszik. Kattints vagy húzz egy csomópontot!', 'social_empty' => 'A kapcsolatok gyűjtése most indult: ahogy a felhasználók egymást megszólítják a csatornákon, a pókháló megtelik.', 'emoji_used' => 'Emoji használat',
        'top_writers' => 'Top írók', 'top_writers_sub' => 'A legtöbb üzenetet küldő felhasználók, minden csatornát összeszámolva.',
        'top_writers_chan_sub' => 'A legtöbb üzenetet küldő felhasználók ezen a csatornán: %s',
        'all_channels' => 'Összes csatorna',
        'rank' => '#', 'messages' => 'Üzenetek', 'xp' => 'XP', 'level' => 'Szint',
        'last_seen' => 'Utoljára látva', 'chan_count' => 'Csatornák',
        'channels_h' => 'Csatornák', 'channels_sub' => 'Csatornánkénti aktivitás üzenetszám szerint.',
        'channel' => 'Csatorna',
        'hourly_h' => 'Óránkénti aktivitás',
        'hourly_sub' => 'Melyik órában a legaktívabb a közösség (Europe/Bucharest idő szerint).',
        'hourly_note' => 'Az utolsó aktivitások órája alapján számolva.',
        'levels_h' => 'Szintek eloszlása',
        'levels_sub' => 'Hány felhasználó érte el az egyes szinteket (felhasználónként a legmagasabb szint számít).',
        'level_n' => '%d. szint', 'users_count' => 'felhasználó',
        'no_data' => 'A statisztika adatai jelenleg nem érhetők el. Próbáld újra kicsit később.',
        'never' => '-',
        // Panel
        'panel_status' => 'YnM-Go állapot', 'users_channels' => 'Felhasználók és csatornák',
        'p_users' => 'Felhasználók', 'p_users_access' => 'Felhasználói hozzáférés',
        'p_channels' => 'Csatornák', 'p_channels_topic' => 'Csatorna témák',
        'p_channels_mods' => 'Csatorna módok', 'p_channels_bans' => 'Csatorna tiltások',
        'settings' => 'Beállítások', 'profile' => 'Profil', 'bot_control' => 'Bot vezérlés',
        'database' => 'Adatbázis', 'logs' => 'Naplók',
        'login_required' => 'Bejelentkezés szükséges',
        'fullscreen' => 'Teljes képernyő', 'theme' => 'Téma',
        'auto' => 'Auto', 'light' => 'Világos', 'dark' => 'Sötét',
        'logout' => 'Kijelentkezés', 'loading' => 'Betöltés...',
        'made_with' => 'Szeretettel készült az IRC közösségnek',
        'secure_auth' => '🔐 YnM Admin - Biztonságos bejelentkezés',
        'username' => 'Felhasználónév', 'password' => 'Dinamikus jelszó',
        'enter_username' => 'Add meg a felhasználóneved', 'enter_password' => 'Add meg a kapott jelszót',
        'cancel' => 'Mégse', 'how_password' => 'Hogyan kaphatsz jelszót:',
        'pw_step1' => 'Írd be az IRC csatornán: <code>!web</code>',
        'pw_step2' => 'Nézd meg a bot privát üzeneteit',
        'pw_step3' => 'Használd itt a kapott egyszeri jelszót',
        'toggle_sidebar' => 'Oldalsáv kapcsolása',
        'oauth_login' => 'Bejelentkezés YnM Auth-tal',
        'oauth_or' => 'vagy hagyományos belépés',
        'oauth_error_no_bot_user' => 'Ehhez az YnM Auth fiókhoz nincs bot felhasználó, ezért OAuth belépés nem lehetséges. Használd a hagyományos belépést, vagy szólj Márkusnak.',
        'oauth_error_cancelled' => 'Az YnM Auth belépést megszakítottad. A hagyományos belépés továbbra is használható.',
        'oauth_error_generic' => 'Az YnM Auth belépés nem sikerült. Próbáld újra, vagy használd a hagyományos belépést.',
    ],
    'ro' => [
        'language' => 'Limbă',
        'nav_home' => 'Acasă', 'nav_commands' => 'Comenzi', 'nav_stats' => 'Statistici',
        'nav_topmedia' => 'TopMedia', 'nav_requests' => 'Cereri de filme', 'nav_monitor' => 'Monitor',
        'nav_faq' => 'Întrebări frecvente', 'nav_forum' => 'Forum', 'nav_git' => 'Git', 'nav_more' => 'Mai mult',
        'login' => 'Autentificare', 'back_home' => '← Acasă',
        'theme_toggle' => 'Schimbă tema', 'theme_title' => 'Temă deschisă / închisă',
        'meta_desc' => 'YnM-Go - botul IRC al comunității YnM: stare live, canale, comenzi, statistici și TopMedia.',
        'footer_text' => 'botul IRC al comunității YnM.', 'footer_nav' => 'Subsol', 'main_nav' => 'Navigare principală',
        'panel' => 'Panou',
        'home_title' => 'Acasă',
        'hero_title' => 'YnM-Go, <span class="grad">botul IRC</span> al YnM',
        'hero_lead' => 'Bot IRC modular, scris în Go, pentru comunitatea YnM: notificări media, știri de pe forum, alerte de stare, jocuri și răspunsuri AI - într-un singur bot, zi și noapte pe canale.',
        'join_irc' => 'Intră pe IRC', 'stats_btn' => 'Statistici',
        'topmedia_stats' => 'Statistici TopMedia',
        'live_status' => 'Stare live', 'updated' => 'actualizat',
        'nick' => 'Nick', 'uptime' => 'Uptime', 'channels' => 'Canale', 'users' => 'Utilizatori',
        'cpu' => 'CPU', 'version' => 'Versiune', 'present_in' => 'Este prezent în aceste canale:',
        'offline_msg' => 'Starea botului nu este disponibilă momentan (offline sau în curs de repornire). Încearcă din nou puțin mai târziu sau vezi <a href="%s">pagina de monitorizare</a>.',
        'what_can' => 'Ce știe botul?', 'what_can_sub' => 'Cele mai importante funcții, pe scurt.',
        'card_media_t' => 'Notificări media',
        'card_media_d' => 'Anunță pe canale filmele și serialele noi de pe serverul media Jellyfin și te ajută să găsești ce este disponibil.',
        'card_forum_t' => 'Știri de pe forum',
        'card_forum_d' => 'Aduce noutățile de pe <a href="https://forum.ynm.hu" target="_blank" rel="noopener">forumul YnM</a> și știrile proaspete pe IRC, ca să nu pierzi nimic.',
        'card_smart_t' => 'Alerte de stare și SMART',
        'card_smart_d' => 'Monitorizează starea serverului și a discurilor și alertează pe canal dacă observă ceva anormal.',
        'card_quiz_t' => 'Quiz și jocuri',
        'card_quiz_d' => 'Quiz, sistem XP și clasamente: cei mai activi vorbitori apar și pe paginile de <a href="%s">statistici</a> și <a href="%s">TopMedia</a>.',
        'card_ai_t' => 'Răspunsuri AI',
        'card_ai_d' => 'Asistent AI prietenos pe canale: întreabă-l și îți răspunde.',
        'card_bridge_t' => 'Punte Discord / Telegram',
        'card_bridge_d' => 'Leagă IRC-ul de Discord și Telegram, ca fiecare să vorbească unde îi place.',
        'commands_h' => 'Comenzi',
        'commands_sub' => 'Cele mai folosite comenzi pe canalele IRC. Lista completă în bot: <code>!help</code>',
        'cmd_col' => 'Comandă', 'what_col' => 'Ce face?',
        'cmd_help' => 'Ajutor: <code>!help</code> sau <code>!help &lt;comandă&gt;</code>',
        'cmd_info' => 'Spune dacă filmul este disponibil pe YnM Media și despre ce este. Ex. <code>!info Harry Potter</code>',
        'cmd_film' => 'Recomandare de film din oferta YnM Media.',
        'cmd_kell' => 'Cerere de film. Ex. <code>!kell Mennydörgés 2012</code> (anul este important).',
        'cmd_hirek' => 'Afișează cele mai noi știri pe tema dată. Ex. <code>!hirek chatgpt</code>',
        'cmd_seen' => 'Spune când și ce a scris ultima dată persoana respectivă.',
        'cmd_xp' => 'XP-ul propriu, respectiv clasamentul celor mai activi utilizatori.',
        'cmd_nevnap' => 'Afișează sărbătoritul zilei (ziua numelui).',
        'cmd_ping' => 'Disponibilitatea și timpul de funcționare al botului.',
        'community_h' => 'Comunitatea YnM',
        'community_sub' => 'Botul face parte din platforma YnM - aruncă o privire și la celelalte servicii.',
        'comm_irc_d' => 'Vorbește cu comunitatea și încearcă live comenzile botului.',
        'comm_forum_d' => 'Știri, discuții și ajutor pe forumul YnM.',
        'comm_git_d' => 'Codul sursă al YnM-Go și al celorlalte proiecte YnM.',
        'admin_panel' => 'Panou de administrare',
        'comm_panel_d' => 'Autentificare în interfața de administrare a botului (doar pentru cei autorizați).',
        'comm_stats_d' => 'Cei mai activi utilizatori, canale și activitate pe ore, pe baza sistemului XP.',
        'nav_uptime' => 'Uptime', 'uptime_btn' => 'Bot Slave', 'comm_uptime_d' => 'Clasament live al uptime-ului boților: de cât timp este online fiecare bot și pe ce server.', 'uptime_h' => 'Bot Slave', 'uptime_sub' => 'Doar boții slave YnM-Go. Botul principal (YnM-Beta) este mai sus, lista completă este pe uptime.ynm.hu.', 'uptime_open' => 'Clasamentul complet de uptime', 'bots_online' => 'slave online', 'uptime_none' => 'Datele de uptime nu sunt disponibile acum, verifică pagina de uptime.',
        'panel_refresh' => 'Reîmprospătare', 'panel_channels' => 'Canale', 'panel_users' => 'Utilizatori și drepturi', 'panel_status_card' => 'Stare', 'panel_bot_info' => 'Date bot', 'panel_system' => 'Sistem', 'panel_dashboard' => 'Panou bot - statistici complete',
        'stats_title' => 'Statistici',
        'stats_hero' => 'Statistici <span class="grad">IRC</span>',
        'stats_lead' => 'Cine vorbește cel mai mult, care canal este cel mai activ și când e cea mai mare agitație? Pe baza datelor sistemului XP.',
        'data_updated' => 'Date actualizate', 'source' => 'sursă',
        'total_messages' => 'Total mesaje', 'total_xp' => 'Total XP',
        'active_users' => 'Utilizatori', 'max_level' => 'Nivel maxim',
        'social_h' => 'Cine cu cine vorbește', 'social_sub' => 'Rețea: cine cui i-a scris cel mai mult (pe baza mențiunilor). Grosimea și numărul liniei arată mesajele, lângă nick apare emoji-ul preferat. Apasă sau trage un nod!', 'social_empty' => 'Colectarea relațiilor a început acum: pe măsură ce utilizatorii se adresează unii altora pe canale, rețeaua se umple.', 'emoji_used' => 'Emoji folosite',
        'top_writers' => 'Cei mai activi utilizatori',
        'top_writers_sub' => 'Utilizatorii cu cele mai multe mesaje, adunate de pe toate canalele.',
        'top_writers_chan_sub' => 'Utilizatorii cu cele mai multe mesaje pe acest canal: %s',
        'all_channels' => 'Toate canalele',
        'rank' => '#', 'messages' => 'Mesaje', 'xp' => 'XP', 'level' => 'Nivel',
        'last_seen' => 'Văzut ultima dată', 'chan_count' => 'Canale',
        'channels_h' => 'Canale', 'channels_sub' => 'Activitatea pe canale, după numărul de mesaje.',
        'channel' => 'Canal',
        'hourly_h' => 'Activitate pe ore',
        'hourly_sub' => 'În ce oră este comunitatea cea mai activă (ora Europe/Bucharest).',
        'hourly_note' => 'Calculat pe baza orei ultimelor activități.',
        'levels_h' => 'Distribuția nivelurilor',
        'levels_sub' => 'Câți utilizatori au atins fiecare nivel (contează nivelul maxim per utilizator).',
        'level_n' => 'Nivelul %d', 'users_count' => 'utilizatori',
        'no_data' => 'Datele statistice nu sunt disponibile momentan. Încearcă din nou puțin mai târziu.',
        'never' => '-',
        'panel_status' => 'Stare YnM-Go', 'users_channels' => 'Utilizatori și canale',
        'p_users' => 'Utilizatori', 'p_users_access' => 'Acces utilizatori',
        'p_channels' => 'Canale', 'p_channels_topic' => 'Subiecte canale',
        'p_channels_mods' => 'Moduri canale', 'p_channels_bans' => 'Banări canale',
        'settings' => 'Setări', 'profile' => 'Profil', 'bot_control' => 'Control bot',
        'database' => 'Bază de date', 'logs' => 'Jurnale',
        'login_required' => 'Autentificare necesară',
        'fullscreen' => 'Ecran complet', 'theme' => 'Temă',
        'auto' => 'Auto', 'light' => 'Deschisă', 'dark' => 'Închisă',
        'logout' => 'Deconectare', 'loading' => 'Se încarcă...',
        'made_with' => 'Creat cu drag pentru comunitatea IRC',
        'secure_auth' => '🔐 YnM Admin - Autentificare securizată',
        'username' => 'Nume de utilizator', 'password' => 'Parolă dinamică',
        'enter_username' => 'Introdu numele de utilizator', 'enter_password' => 'Introdu parola primită',
        'cancel' => 'Anulează', 'how_password' => 'Cum obții parola:',
        'pw_step1' => 'Scrie pe canalul IRC: <code>!web</code>',
        'pw_step2' => 'Verifică mesajele private de la bot',
        'pw_step3' => 'Folosește aici parola unică primită',
        'toggle_sidebar' => 'Comută bara laterală',
        'oauth_login' => 'Autentificare cu YnM Auth',
        'oauth_or' => 'sau autentificare clasică',
        'oauth_error_no_bot_user' => 'Acest cont YnM Auth nu are utilizator de bot, deci autentificarea OAuth nu este posibilă. Folosește autentificarea clasică sau vorbește cu Márkus.',
        'oauth_error_cancelled' => 'Ai anulat autentificarea YnM Auth. Autentificarea clasică rămâne disponibilă.',
        'oauth_error_generic' => 'Autentificarea YnM Auth nu a reușit. Încearcă din nou sau folosește autentificarea clasică.',
    ],
    'en' => [
        'language' => 'Language',
        'nav_home' => 'Home', 'nav_commands' => 'Commands', 'nav_stats' => 'Statistics',
        'nav_topmedia' => 'TopMedia', 'nav_requests' => 'Movie requests', 'nav_monitor' => 'Monitor',
        'nav_faq' => 'FAQ', 'nav_forum' => 'Forum', 'nav_git' => 'Git', 'nav_more' => 'More',
        'login' => 'Log in', 'back_home' => '← Home',
        'theme_toggle' => 'Toggle theme', 'theme_title' => 'Light / dark theme',
        'meta_desc' => 'YnM-Go - the IRC bot of the YnM community: live status, channels, commands, statistics and TopMedia.',
        'footer_text' => 'the IRC bot of the YnM community.', 'footer_nav' => 'Footer', 'main_nav' => 'Main navigation',
        'panel' => 'Panel',
        'home_title' => 'Home',
        'hero_title' => 'YnM-Go, the YnM <span class="grad">IRC bot</span>',
        'hero_lead' => 'A modular IRC bot written in Go for the YnM community: media notifications, forum news, status alerts, games and AI answers - in one bot, on the channels day and night.',
        'join_irc' => 'Join the IRC', 'stats_btn' => 'Statistics',
        'topmedia_stats' => 'TopMedia statistics',
        'live_status' => 'Live status', 'updated' => 'updated',
        'nick' => 'Nick', 'uptime' => 'Uptime', 'channels' => 'Channels', 'users' => 'Users',
        'cpu' => 'CPU', 'version' => 'Version', 'present_in' => 'Present in these channels:',
        'offline_msg' => 'The bot status is currently unavailable (offline or restarting). Try again a bit later, or check the <a href="%s">monitor page</a>.',
        'what_can' => 'What can the bot do?', 'what_can_sub' => 'The most important features in brief.',
        'card_media_t' => 'Media notifications',
        'card_media_d' => 'Notifies the channels about new movies and series from the Jellyfin media server, and helps you find what is available.',
        'card_forum_t' => 'Forum news',
        'card_forum_d' => 'Brings the latest from the <a href="https://forum.ynm.hu" target="_blank" rel="noopener">YnM forum</a> and fresh news to IRC, so you never miss anything.',
        'card_smart_t' => 'Status & SMART alerts',
        'card_smart_d' => 'Watches the server and disk health, and alerts the channel if it notices anything unusual.',
        'card_quiz_t' => 'Quiz & games',
        'card_quiz_d' => 'Quiz, XP system and leaderboards: the most active chatters also show up on the <a href="%s">statistics</a> and <a href="%s">TopMedia</a> pages.',
        'card_ai_t' => 'AI answers',
        'card_ai_d' => 'A helpful AI assistant on the channels: ask it, and it answers.',
        'card_bridge_t' => 'Discord / Telegram bridge',
        'card_bridge_d' => 'Connects IRC with Discord and Telegram, so everyone can chat where they like.',
        'commands_h' => 'Commands',
        'commands_sub' => 'The most frequently used commands on the IRC channels. Full list in the bot: <code>!help</code>',
        'cmd_col' => 'Command', 'what_col' => 'What does it do?',
        'cmd_help' => 'Help: <code>!help</code> or <code>!help &lt;command&gt;</code>',
        'cmd_info' => 'Tells whether the movie is available on YnM Media and what it is about. E.g. <code>!info Harry Potter</code>',
        'cmd_film' => 'Movie recommendation from the YnM Media catalogue.',
        'cmd_kell' => 'Request a movie. E.g. <code>!kell Mennydörgés 2012</code> (the year matters).',
        'cmd_hirek' => 'Shows the latest news on the topic. E.g. <code>!hirek chatgpt</code>',
        'cmd_seen' => 'Shows when and what the person last wrote.',
        'cmd_xp' => 'Your own XP, and the leaderboard of the most talkative users.',
        'cmd_nevnap' => 'Shows today\'s name day.',
        'cmd_ping' => 'The bot\'s availability and uptime.',
        'community_h' => 'YnM community',
        'community_sub' => 'The bot is part of the YnM platform - take a look at the other services too.',
        'comm_irc_d' => 'Chat with the community and try the bot commands live.',
        'comm_forum_d' => 'News, discussions and help on the YnM forum.',
        'comm_git_d' => 'Source code of YnM-Go and the other YnM projects.',
        'admin_panel' => 'Admin panel',
        'comm_panel_d' => 'Log in to the bot control panel (authorized users only).',
        'comm_stats_d' => 'Top writers, channels and hourly activity based on the XP system.',
        'nav_uptime' => 'Uptime', 'uptime_btn' => 'Bot Slave', 'comm_uptime_d' => 'Live bot uptime ranking: how long each bot has been online and on which server.', 'uptime_h' => 'Bot Slave', 'uptime_sub' => 'YnM-Go slave bots only. The main bot (YnM-Beta) is shown above, the full bot list is on uptime.ynm.hu.', 'uptime_open' => 'Full uptime ranking', 'bots_online' => 'slaves online', 'uptime_none' => 'No slave bot is online right now, or data is unavailable. Full list:',
        'panel_refresh' => 'Refresh', 'panel_channels' => 'Channels', 'panel_users' => 'Users and roles', 'panel_status_card' => 'Status', 'panel_bot_info' => 'Bot info', 'panel_system' => 'System', 'panel_dashboard' => 'Bot dashboard - full statistics',
        'stats_title' => 'Statistics',
        'stats_hero' => 'IRC <span class="grad">statistics</span>',
        'stats_lead' => 'Who talks the most, which channel is the busiest, and when is the community most active? Based on the XP system data.',
        'data_updated' => 'Data updated', 'source' => 'source',
        'total_messages' => 'Total messages', 'total_xp' => 'Total XP',
        'active_users' => 'Users', 'max_level' => 'Highest level',
        'social_h' => 'Who talks to whom', 'social_sub' => 'Social web: who wrote to whom most often (based on nick mentions). Line thickness and number show message counts, favourite emoji appears next to the nick. Click or drag a node!', 'social_empty' => 'Relationship collection has just started: as users address each other on channels, the web will fill up.', 'emoji_used' => 'Emoji used',
        'top_writers' => 'Top writers',
        'top_writers_sub' => 'Users with the most messages, summed across all channels.',
        'top_writers_chan_sub' => 'Users with the most messages on this channel: %s',
        'all_channels' => 'All channels',
        'rank' => '#', 'messages' => 'Messages', 'xp' => 'XP', 'level' => 'Level',
        'last_seen' => 'Last seen', 'chan_count' => 'Channels',
        'channels_h' => 'Channels', 'channels_sub' => 'Activity per channel, by message count.',
        'channel' => 'Channel',
        'hourly_h' => 'Hourly activity',
        'hourly_sub' => 'At what hour is the community most active (Europe/Bucharest time).',
        'hourly_note' => 'Calculated from the hour of the latest activities.',
        'levels_h' => 'Level distribution',
        'levels_sub' => 'How many users reached each level (each user\'s highest level counts).',
        'level_n' => 'Level %d', 'users_count' => 'users',
        'no_data' => 'Statistics data is currently unavailable. Please try again a bit later.',
        'never' => '-',
        'panel_status' => 'YnM-Go Status', 'users_channels' => 'Users & Channels',
        'p_users' => 'Users', 'p_users_access' => 'Users Access',
        'p_channels' => 'Channels', 'p_channels_topic' => 'Channels Topic',
        'p_channels_mods' => 'Channels Mods', 'p_channels_bans' => 'Channels Bans',
        'settings' => 'Settings', 'profile' => 'Profile', 'bot_control' => 'Bot Control',
        'database' => 'Database', 'logs' => 'Logs',
        'login_required' => 'Login required',
        'fullscreen' => 'Fullscreen', 'theme' => 'Theme',
        'auto' => 'Auto', 'light' => 'Light', 'dark' => 'Dark',
        'logout' => 'Logout', 'loading' => 'Loading...',
        'made_with' => 'Made with ❤️ for IRC community',
        'secure_auth' => '🔐 YnM Admin - Secure Authentication',
        'username' => 'Username', 'password' => 'Dynamic Password',
        'enter_username' => 'Enter your username', 'enter_password' => 'Enter your generated password',
        'cancel' => 'Cancel', 'how_password' => 'How to get password:',
        'pw_step1' => 'Type <code>!web</code> in the IRC channel',
        'pw_step2' => 'Check your private messages from the bot',
        'pw_step3' => 'Use the generated one-time password here',
        'toggle_sidebar' => 'Toggle sidebar',
        'oauth_login' => 'Log in with YnM Auth',
        'oauth_or' => 'or classic login',
        'oauth_error_no_bot_user' => 'This YnM Auth account has no bot user, so OAuth login is not possible. Use the classic login, or ask Márkus.',
        'oauth_error_cancelled' => 'You cancelled the YnM Auth login. The classic login is still available.',
        'oauth_error_generic' => 'YnM Auth login failed. Try again, or use the classic login.',
    ],
    ];
}
