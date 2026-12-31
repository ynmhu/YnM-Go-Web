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

// inc/pluginmeta.php - Plugin parancsok + érthető leírás a panel listákhoz.
// Márkus kérése (2026-12-30): ne belső név (admin, sms, xp...) legyen
// elsődleges, hanem a parancsok (!seen, !xp, !sms) és rövid leírás,
// hogy tudni lehessen, mit kapcsol be/ki az ember.
// A parancslista a bot API /plugins válaszából jön (command.CommandsByPlugin),
// a slave csoportoké a botmanager commandGroups térképét tükrözi.
declare(strict_types=1);
require_once __DIR__ . '/lang.php';

/** Belső név normalizálása leíráskulcsra: enable_sms -> sms. */
function ynm_plugin_key(string $name): string {
    $k = strtolower(trim($name));
    if (str_starts_with($k, 'enable_')) $k = substr($k, 7);
    $alias = [
        'horoszkop' => 'horoscope', 'vicc' => 'joke', 'idojaras' => 'weather',
        'nevnap' => 'nameday', 'disk_monitor' => 'disk',
        'copyright_watch' => 'copyright', 'yt' => 'youtube',
        'service_m' => 'service', 'weeklyreport' => 'weekly_report',
        'movie_request' => 'media', 'movie_completion' => 'media',
        'movie_deletion' => 'media', 'jellyfin_info' => 'media',
        'media_ajanlat' => 'media', 'movie' => 'media',
        'lang' => 'help',
    ];
    return $alias[$k] ?? $k;
}

/** Rövid leírás minden pluginhoz HU/RO/EN/RU/DE. */
function ynm_plugin_descriptions(): array {
    // kulcs => [hu, ro, en, ru, de]
    return [
    'admin' => ['Szoba admin: op/halfop/voice, topic, mode, cycle, üzenetküldés', 'Admin cameră: op/halfop/voice, topic, mode, cycle, mesaje', 'Room admin: op/halfop/voice, topic, mode, cycle, messaging', 'Админ комнаты: op/halfop/voice, topic, mode, cycle, сообщения', 'Raum-Admin: op/halfop/voice, Topic, Mode, cycle, Nachrichten'],
    'ai_providers' => ['AI kérdezés saját kulccsal (Muse, Claude, GPT, Gemini, DeepSeek)', 'Întrebări AI cu cheie proprie (Muse, Claude, GPT, Gemini, DeepSeek)', 'Ask AI with your own key (Muse, Claude, GPT, Gemini, DeepSeek)', 'Вопросы ИИ со своим ключом (Muse, Claude, GPT, Gemini, DeepSeek)', 'KI mit eigenem Schlüssel fragen (Muse, Claude, GPT, Gemini, DeepSeek)'],
    'alexa' => ['Alexa megszólaltatása otthon', 'Vorbește prin Alexa acasă', 'Make Alexa speak at home', 'Голос через Alexa дома', 'Alexa zu Hause sprechen lassen'],
    'autotopic' => ['Háttér: console szoba topic automatikus frissítése', 'Fundal: actualizare automată topic cameră console', 'Background: auto-update of console room topic', 'Фон: автообновление топика console-комнаты', 'Hintergrund: automatische Aktualisierung des Console-Raum-Topics'],
    'autovoice' => ['Háttér: automatikus +v adás VIP felhasználóknak', 'Fundal: +v automat utilizatorilor VIP', 'Background: automatic +v for VIP users', 'Фон: автоматический +v для VIP', 'Hintergrund: automatisches +v für VIP-Benutzer'],
    'botmanager' => ['Háttér: slave (child) botok kezelése más hálózatokon', 'Fundal: gestionarea boților slave pe alte rețele', 'Background: managing slave (child) bots on other networks', 'Фон: управление slave-ботами в других сетях', 'Hintergrund: Slave-(Child-)Bots in anderen Netzwerken verwalten'],
    'bruteforce' => ['Háttér: bejelentkezési támadás figyelése és riasztás', 'Fundal: monitorizare atacuri de login și alertă', 'Background: login attack watching and alerts', 'Фон: контроль атак входа и оповещения', 'Hintergrund: Login-Angriffe beobachten und melden'],
    'chatgpt' => ['Régi GPT kérdezés (AI providerek váltották)', 'Vechiul GPT (înlocuit de AI providers)', 'Legacy GPT asking (replaced by AI providers)', 'Старый GPT (заменён AI-провайдерами)', 'Legacy-GPT-Fragen (durch KI-Anbieter ersetzt)'],
    'control' => ['Bot vezérlés: restart, die, reload (csak owner)', 'Control bot: restart, die, reload (doar owner)', 'Bot control: restart, die, reload (owner only)', 'Управление ботом: restart, die, reload (только owner)', 'Bot-Steuerung: restart, die, reload (nur Eigentümer)'],
    'copyright' => ['Jogvédelem: szerzői jogi figyelmeztetés ellenőrzése', 'Protecție drepturi: verificare avertisment copyright', 'Copyright watch check', 'Проверка защиты авторских прав', 'Prüfung der Copyright-Überwachung'],
    'ctcp' => ['Háttér: CTCP VERSION/FINGER válaszok', 'Fundal: răspunsuri CTCP VERSION/FINGER', 'Background: CTCP VERSION/FINGER replies', 'Фон: ответы CTCP VERSION/FINGER', 'Hintergrund: CTCP VERSION/FINGER-Antworten'],
    'debug' => ['Háttér: hibajelzések a debug szobába', 'Fundal: raportare erori în camera debug', 'Background: error reports to the debug room', 'Фон: отчёты об ошибках в debug-комнату', 'Hintergrund: Fehlerberichte an den Debug-Raum'],
    'discord' => ['Háttér: Discord kapcsolat és relay', 'Fundal: conexiune și relay Discord', 'Background: Discord connection and relay', 'Фон: подключение и relay Discord', 'Hintergrund: Discord-Verbindung und Relay'],
    'disk' => ['Lemez telítettség mutatása és riasztás', 'Afișare spațiu disc și alertă', 'Disk usage display and alerts', 'Показ заполненности диска и оповещения', 'Festplattennutzung anzeigen und melden'],
    'dns' => ['DNS lekérdezés (nslookup)', 'Interogare DNS (nslookup)', 'DNS lookup (nslookup)', 'DNS-запрос (nslookup)', 'DNS-Abfrage (nslookup)'],
    'emlekezteto' => ['Emlékeztető beállítása időre', 'Setare memento la o oră', 'Set a timed reminder', 'Установка напоминания по времени', 'Zeitgesteuerte Erinnerung setzen'],
    'facebook' => ['Posztolás az YnM Facebook oldalra (csak owner)', 'Postare pe pagina Facebook YnM (doar owner)', 'Post to the YnM Facebook Page (owner only)', 'Публикация на страницу YnM в Facebook (только owner)', 'Auf der YnM Facebook-Seite posten (nur Eigentümer)'],
    'fail2ban' => ['Háttér: fail2ban tiltások figyelése', 'Fundal: monitorizare interdicții fail2ban', 'Background: watching fail2ban bans', 'Фон: контроль банов fail2ban', 'Hintergrund: fail2ban-Sperren beobachten'],
    'fordit' => ['Szöveg fordítása nyelvek között', 'Traducere text între limbi', 'Translate text between languages', 'Перевод текста между языками', 'Text zwischen Sprachen übersetzen'],
    'forum' => ['Fórum új témák bejelentése', 'Anunțare subiecte noi pe forum', 'Announce new forum topics', 'Анонсы новых тем форума', 'Neue Forum-Themen ankündigen'],
    'git' => ['Git állapot és frissítés ellenőrzése', 'Verificare stare și actualizare Git', 'Check Git status and updates', 'Проверка состояния и обновлений Git', 'Git-Status und Updates prüfen'],
    'help' => ['Súgó, nyelvváltás és válaszmód', 'Ajutor, schimbare limbă și mod de răspuns', 'Help, language switch and reply mode', 'Справка, смена языка и режим ответа', 'Hilfe, Sprachwechsel und Antwortmodus'],
    'hirek' => ['Hírek lekérdezése', 'Știri', 'News lookup', 'Новости', 'Nachrichtensuche'],
    'horoscope' => ['Napi horoszkóp csillagjegyre', 'Horoscop zilnic pe zodie', 'Daily horoscope by sign', 'Ежедневный гороскоп по знаку', 'Tägliches Horoskop nach Sternzeichen'],
    'huntorrent' => ['Háttér: torrent keresés/figyelés', 'Fundal: căutare/monitorizare torrent', 'Background: torrent search/watch', 'Фон: поиск/контроль торрентов', 'Hintergrund: Torrent-Suche/-Überwachung'],
    'idojaras_riasztas' => ['Időjárás riasztás Csíkszeredára', 'Alertă meteo pentru Miercurea Ciuc', 'Weather alerts for Miercurea Ciuc', 'Погодные оповещения для Меркуря-Чук', 'Wetterwarnungen für Miercurea Ciuc'],
    'imdb' => ['Film információ IMDb-ről', 'Informații film de pe IMDb', 'Movie info from IMDb', 'Информация о фильме с IMDb', 'Filminfos von IMDb'],
    'ip' => ['IP cím lekérdezése (csak owner)', 'Afișare adresă IP (doar owner)', 'Show IP address (owner only)', 'Показ IP-адреса (только owner)', 'IP-Adresse anzeigen (nur Eigentümer)'],
    'joinmessage' => ['Háttér: üdvözlő üzenet belépéskor', 'Fundal: mesaj de bun venit la intrare', 'Background: welcome message on join', 'Фон: приветствие при входе', 'Hintergrund: Begrüßungsnachricht beim Betreten'],
    'joinmessage_discord' => ['Háttér: üdvözlő üzenet Discordon', 'Fundal: mesaj de bun venit pe Discord', 'Background: welcome message on Discord', 'Фон: приветствие в Discord', 'Hintergrund: Begrüßungsnachricht auf Discord'],
    'joke' => ['Vicc kérése', 'Glumă la cerere', 'Tell a joke', 'Анекдот по запросу', 'Einen Witz erzählen'],
    'kapu' => ['Kapu nyitása/zárása otthon', 'Deschidere/închidere poartă acasă', 'Open/close the home gate', 'Открытие/закрытие ворот дома', 'Haustor öffnen/schließen'],
    'latest_music' => ['Háttér: legújabb nóta bejelentése', 'Fundal: anunțare cea mai nouă melodie', 'Background: announce the latest song', 'Фон: анонс самой новой песни', 'Hintergrund: neuestes Lied ankündigen'],
    'learn' => ['Bot tanítása válaszokra (csak owner)', 'Învățare răspunsuri bot (doar owner)', 'Teach the bot replies (owner only)', 'Обучение бота ответам (только owner)', 'Dem Bot Antworten beibringen (nur Eigentümer)'],
    'link' => ['Link előnézet és információ', 'Previzualizare și informații link', 'Link preview and info', 'Предпросмотр и информация о ссылке', 'Link-Vorschau und Infos'],
    'lista' => ['Közös lista kezelése', 'Gestionare listă comună', 'Shared list handling', 'Общий список', 'Gemeinsame Listen verwalten'],
    'moderation' => ['Moderáció: ban/kick/gag/exempt + csatorna védelmek (flood, badword, antipub...)', 'Moderare: ban/kick/gag/exempt + protecții canal (flood, badword, antipub...)', 'Moderation: ban/kick/gag/exempt + channel protections (flood, badword, antipub...)', 'Модерация: ban/kick/gag/exempt + защита канала (флуд, badword, antipub...)', 'Moderation: ban/kick/gag/exempt + Channel-Schutz (flood, badword, antipub...)'],
    'mail' => ['Háttér: levél értesítések', 'Fundal: notificări e-mail', 'Background: mail notifications', 'Фон: уведомления о почте', 'Hintergrund: E-Mail-Benachrichtigungen'],
    'mailwatch' => ['Háttér: postafiók figyelése új levélre', 'Fundal: monitorizare căsuță poștală', 'Background: watching mailbox for new mail', 'Фон: контроль почтового ящика', 'Hintergrund: Postfach auf neue E-Mails überwachen'],
    'media' => ['Film kérés, keresés és YnM Média állapot', 'Cerere film, căutare și stare YnM Media', 'Movie requests, search and YnM Media status', 'Запрос фильма, поиск и статус YnM Media', 'Filmwünsche, Suche und YnM Media Status'],
    'media_activity' => ['Háttér: média aktivitás és lejátszás figyelése', 'Fundal: monitorizare activitate media', 'Background: media activity watching', 'Фон: контроль медиа-активности', 'Hintergrund: Medienaktivität beobachten'],
    'media_upload' => ['Háttér: új film/sorozat értesítés feltöltéskor', 'Fundal: notificare film/serial nou', 'Background: new movie/series upload notice', 'Фон: уведомление о новом фильме/сериале', 'Hintergrund: Hinweis auf neuen Film-/Serien-Upload'],
    'monitor' => ['Szerver CPU/RAM figyelés és riasztás (csak owner)', 'Monitorizare CPU/RAM server (doar owner)', 'Server CPU/RAM monitoring (owner only)', 'Контроль CPU/RAM сервера (только owner)', 'Server-CPU-/RAM-Überwachung (nur Eigentümer)'],
    'mp3scanner' => ['MP3 fájlok vizsgálata és információ', 'Scanare și informații fișiere MP3', 'MP3 file scanning and info', 'Сканирование и информация MP3', 'MP3-Dateien scannen und Infos'],
    'nameday' => ['Mai névnap mutatása', 'Ziua numelui de azi', "Today's name day", 'Сегодняшние именины', 'Heutiger Namenstag'],
    'nmap' => ['Hálózati portszkennelés (csak owner)', 'Scanare porturi rețea (doar owner)', 'Network port scanning (owner only)', 'Сканирование портов сети (только owner)', 'Netzwerk-Port-Scanning (nur Eigentümer)'],
    'nota' => ['Nóta keresés és ajánlás', 'Căutare și recomandare melodii', 'Song search and recommendations', 'Поиск и рекомендации песен', 'Liedersuche und Empfehlungen'],
    'onthisday' => ['Ezen a napon történt események', 'Evenimente în această zi', 'On this day events', 'События в этот день', 'Ereignisse an diesem Tag'],
    'ora' => ['Ébresztő/óra beállítása', 'Setare alarmă/ceas', 'Set alarm/clock', 'Установка будильника/часов', 'Wecker/Uhr stellen'],
    'otthon' => ['Otthoni eszközök vezérlése (Home Assistant)', 'Control dispozitive acasă (Home Assistant)', 'Home device control (Home Assistant)', 'Управление домом (Home Assistant)', 'Steuerung von Heimgeräten (Home Assistant)'],
    'ping' => ['Bot válaszol, él-e (pong)', 'Botul răspunde dacă trăiește (pong)', 'Bot replies if alive (pong)', 'Бот отвечает, жив ли (pong)', 'Bot antwortet, wenn er lebt (pong)'],
    'pinghost' => ['Szerver elérhetőség pingelése (csak owner)', 'Ping server (doar owner)', 'Ping a host (owner only)', 'Пинг сервера (только owner)', 'Einen Host anpingen (nur Eigentümer)'],
    'profile' => ['Saját profil: válaszmód és beállítások', 'Profil propriu: mod răspuns și setări', 'Own profile: reply mode and settings', 'Свой профиль: режим ответа и настройки', 'Eigenes Profil: Antwortmodus und Einstellungen'],
    'quote' => ['Napi idézet kérése', 'Citatul zilei', 'Daily quote', 'Цитата дня', 'Zitat des Tages'],
    'resource_monitor' => ['Háttér: erőforrás (CPU/RAM) figyelés', 'Fundal: monitorizare resurse (CPU/RAM)', 'Background: resource (CPU/RAM) monitoring', 'Фон: контроль ресурсов (CPU/RAM)', 'Hintergrund: Ressourcen-(CPU/RAM-)Überwachung'],
    'seen' => ['Mikor látták utoljára a felhasználót', 'Când a fost văzut ultima dată utilizatorul', 'When a user was last seen', 'Когда пользователя видели в последний раз', 'Wann ein Benutzer zuletzt gesehen wurde'],
    'service' => ['Szolgáltatás indítása/leállítása (csak owner)', 'Pornire/oprire serviciu (doar owner)', 'Start/stop a service (owner only)', 'Запуск/остановка службы (только owner)', 'Dienst starten/stoppen (nur Eigentümer)'],
    'sms' => ['SMS küldés és üzenet hagyása felhasználónak', 'Trimitere SMS și mesaj pentru utilizator', 'Send SMS / leave a message for a user', 'Отправка SMS / сообщение пользователю', 'SMS senden / Nachricht für einen Benutzer hinterlassen'],
    'ssh' => ['SSH parancs a szerveren (csak owner)', 'Comandă SSH pe server (doar owner)', 'SSH command on the server (owner only)', 'SSH-команда на сервере (только owner)', 'SSH-Befehl auf dem Server (nur Eigentümer)'],
    'status' => ['Bot állapota és uptime (csak owner)', 'Starea și uptime-ul botului (doar owner)', 'Bot status and uptime (owner only)', 'Статус и аптайм бота (только owner)', 'Bot-Status und Laufzeit (nur Eigentümer)'],
    'szamla' => ['Számlák rögzítése és fizetett jelölése', 'Înregistrare facturi și marcare plătit', 'Record bills and mark them paid', 'Запись счетов и отметка оплаты', 'Rechnungen erfassen und als bezahlt markieren'],
    'szavazas' => ['Szavazás indítása és eredmény', 'Pornire vot și rezultat', 'Start a poll and see results', 'Запуск голосования и результат', 'Umfrage starten und Ergebnisse ansehen'],
    'szekelyhon' => ['Székelyhon hírek/információ', 'Știri/informații Székelyhon', 'Székelyhon news/info', 'Новости/информация Székelyhon', 'Székelyhon Nachrichten/Infos'],
    'tamagotchi' => ['Tamagotchi robot YnM & Muse: szobánként aktiválható, beszélgetés=játék, !kell=itatás, kész film=etetés, !clear=takarítás', 'Robot Tamagotchi YnM & Muse: activabil pe cameră, vorbit=joacă, !kell=apă, film gata=hrană, !clear=curățenie', 'Tamagotchi robot YnM & Muse: per-room activation, chat=play, !kell=water, finished film=feeding, !clear=cleaning', 'Робот Tamagotchi YnM & Muse: активация по комнатам, общение=игра, !kell=вода, готовый фильм=кормление, !clear=уборка', 'Tamagotchi-Roboter YnM & Muse: Aktivierung pro Raum, Chat=Spielen, !kell=Wasser, fertiger Film=Füttern, !clear=Putzen'],
    'telegram' => ['Háttér: Telegram kapcsolat és relay', 'Fundal: conexiune și relay Telegram', 'Background: Telegram connection and relay', 'Фон: подключение и relay Telegram', 'Hintergrund: Telegram-Verbindung und Relay'],
    'torrent_rss' => ['Torrent RSS figyelés beállítása', 'Setare monitorizare RSS torrent', 'Torrent RSS watch setup', 'Настройка RSS-контроля торрентов', 'Torrent-RSS-Überwachung einrichten'],
    'transmission' => ['Háttér: letöltés kész értesítések', 'Fundal: notificări descărcare terminată', 'Background: download finished notices', 'Фон: уведомления о завершении загрузок', 'Hintergrund: Hinweise auf fertige Downloads'],
    'update' => ['Bot frissítés és verzió (csak owner)', 'Actualizare și versiune bot (doar owner)', 'Bot update and version (owner only)', 'Обновление и версия бота (только owner)', 'Bot-Update und Version (nur Eigentümer)'],
    'uptime' => ['Szolgáltatások elérhetősége (csak owner)', 'Disponibilitate servicii (doar owner)', 'Service uptime (owner only)', 'Доступность служб (только owner)', 'Dienst-Laufzeit (nur Eigentümer)'],
    'weather' => ['Időjárás lekérdezése városra', 'Vremea pentru un oraș', 'Weather for a city', 'Погода для города', 'Wetter für eine Stadt'],
    'web' => ['Weboldal link és információ', 'Link și informații site', 'Website link and info', 'Ссылка и информация о сайте', 'Website-Link und Infos'],
    'webhook' => ['Háttér: webhook események fogadása', 'Fundal: primire evenimente webhook', 'Background: receiving webhook events', 'Фон: приём webhook-событий', 'Hintergrund: Webhook-Ereignisse empfangen'],
    'weekly_report' => ['Heti jelentés és frissítések', 'Raport săptămânal și actualizări', 'Weekly report and updates', 'Еженедельный отчёт и обновления', 'Wöchentlicher Bericht und Updates'],
    'whatsapp' => ['Háttér: WhatsApp kapcsolat, relay és csatlakozási kérelmek', 'Fundal: conexiune WhatsApp, relay și cereri', 'Background: WhatsApp connection, relay and join requests', 'Фон: WhatsApp, relay и запросы на вход', 'Hintergrund: WhatsApp-Verbindung, Relay und Beitrittsanfragen'],
    'xes0' => ['Régi háttér kapcsoló (nincs mögötte funkció)', 'Comutator vechi de fundal (fără funcție)', 'Legacy background switch (no function behind it)', 'Старый фоновый переключатель (без функции)', 'Legacy-Hintergrundschalter (keine Funktion dahinter)'],
    'xp' => ['Tapasztalati pont, rang és statisztika', 'Puncte de experiență, rang și statistici', 'Experience points, rank and statistics', 'Очки опыта, ранг и статистика', 'Erfahrungspunkte, Rang und Statistik'],
    'ynmapi' => ['Háttér: panel API (ezen megy a web panel)', 'Fundal: API panel (prin el merge panoul web)', 'Background: panel API (the web panel runs on it)', 'Фон: API панели (через него работает веб-панель)', 'Hintergrund: Panel-API (das Web-Panel läuft darauf)'],
    'youtube' => ['YouTube keresés és információ', 'Căutare și informații YouTube', 'YouTube search and info', 'Поиск и информация YouTube', 'YouTube-Suche und Infos'],
    ];
}

/** Leírás az aktuális panel nyelven; ismeretlen kulcsra általános szöveg. */
function ynm_plugin_desc(string $name): string {
    $all = ynm_plugin_descriptions();
    $key = ynm_plugin_key($name);
    $lang = ynm_lang();
    $idx = ['hu' => 0, 'ro' => 1, 'en' => 2, 'ru' => 3, 'de' => 4][$lang] ?? 2;
    if (isset($all[$key][$idx])) return $all[$key][$idx];
    $generic = [
        'hu' => 'Plugin funkció (parancsai fent látszanak)',
        'ro' => 'Funcție plugin (comenzile sunt mai sus)',
        'en' => 'Plugin feature (its commands are shown above)',
        'ru' => 'Функция плагина (команды выше)',
        'de' => 'Plugin-Funktion (Befehle oben)',
    ];
    return $generic[$lang] ?? $generic['en'];
}

/**
 * Slave (multi-bot) csoport -> parancsok. A botmanager commandGroups
 * térképét tükrözi (YnMModuls/botmanager/multibot_authz.go).
 */
function ynm_plugin_group_commands(): array {
    return [
        'admin' => ['o', 'op', 'h', 'halfop', 'v', 'voice', 't', 'topic', 'mode', 'cycle', 'whoami', 'session', 'auth', 'msg', 'join', 'add'],
        'ai_providers' => ['muse', 'claude', 'deepseek', 'gpt', 'gemini'],
        'copyright' => ['jogvedelem'],
        'disk' => ['diskstatus'],
        'dns' => ['dns', 'nslookup'],
        'facebook' => ['fb'],
        'forum' => ['forum'],
        'git' => ['git', 'checkgit'],
        'help' => ['help'],
        'hirek' => ['hirek'],
        'horoscope' => ['horoszkop'],
        'imdb' => ['imdb'],
        'ip' => ['ip'],
        'joke' => ['vicc'],
        'lang' => ['lang'],
        'learn' => ['learn'],
        'link' => ['link'],
        'media' => ['kell', 'info', 'film', 'jf', 'jfstatus', 'keresek', 'ok', 'del'],
        'nameday' => ['nevnap'],
        'onthisday' => ['ma', 'onthisday'],
        'ora' => ['ora', 'orak'],
        'ping' => ['ping'],
        'profile' => ['replymode', 'reply', 'valaszmod'],
        'quote' => ['quote', 'idezet'],
        'seen' => ['seen'],
        'sms' => ['sms'],
        'status' => ['status', 'ynmstatus'],
        'szekelyhon' => ['szekelyhon'],
        'uptime' => ['uptime'],
        'weather' => ['ido', 'weather'],
        'web' => ['web'],
        'xp' => ['xp', 'rank', 'topxp', 'xptop', 'ranks', 'stats'],
        'youtube' => ['yt', 'youtube'],
    ];
}

/** Parancs chip-ek HTML; parancs nélkül háttér felirat. */
function ynm_plugin_chips_html(array $commands): string {
    if (!$commands) {
        return '<span class="text-muted small">' . htmlspecialchars(t('plugins_no_commands'), ENT_QUOTES, 'UTF-8') . '</span>';
    }
    $out = '';
    foreach ($commands as $c) {
        $out .= '<span class="ynm-cmd-chip">!' . htmlspecialchars((string)$c, ENT_QUOTES, 'UTF-8') . '</span>';
    }
    return $out;
}

/** Közös CSS a chip-ekhez és leíráshoz (mindhárom lista). */
function ynm_plugin_meta_css(): string {
    return '<style>'
        . '.ynm-cmd-chips{line-height:1.9;word-break:break-word}'
        . '.ynm-cmd-chip{display:inline-block;background:rgba(13,110,253,.15);border:1px solid rgba(13,110,253,.45);border-radius:1rem;padding:0 .45rem;margin:0 .15rem .15rem 0;font-family:monospace;font-size:.82rem;white-space:nowrap}'
        . '.ynm-plugin-desc{font-size:.85rem;margin-top:.15rem}'
        . '.ynm-plugin-internal{font-size:.72rem;color:#6c757d;font-family:monospace}'
        . '</style>';
}
