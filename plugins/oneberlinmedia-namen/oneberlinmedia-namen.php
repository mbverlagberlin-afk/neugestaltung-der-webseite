<?php
/*
Plugin Name: OneBerlinMedia Namen
Description: Zeigt auf der ganzen Webseite die neuen Namen (OneBerlinShop, OneBerlinMedien, OneBerlinMusic und so weiter) statt der alten. Ausschalten bringt die alten Namen zurück.
Version: 1.3.1
Author: OneBerlinMedia
*/
if (!defined('ABSPATH')) exit;

/** Ganze Sätze, in denen der bloße Austausch des Namens keinen Sinn ergäbe. */
const OBN_SAETZE = array(
    'Du hast noch HolDirApps? OneBerlinApps ersetzt es. Nach dem Umstieg kannst du HolDirApps entfernen, deine Apps' => 'Du hast noch unseren alten App Store? OneBerlinApps ersetzt ihn. Nach dem Umstieg kannst du den alten entfernen, deine Apps',
    'die früheren Apps HolDirDaten und Blitzputz' => 'unsere beiden früheren Apps',
    'Früher HolDirDaten und Blitzputz' => 'Du hast noch eine ältere App?',
    'Rundumheld Mobil ersetzt beide Apps. Installiere diese hier und lösche danach die alten.' => 'Rundumheld Mobil ersetzt unsere frühere Daten-App und Blitzputz. Installiere diese hier und lösche danach die alten.',
    'die Android-App HolDirDaten und das Windows-Programm HolDirDaten von' => 'die frühere Daten-App für Android und das frühere Daten-Programm für Windows von',
    'Diese Seite prüfen HolDirDaten-App und -Programm' => 'Diese Seite prüfen die frühere Daten-App und das frühere Daten-Programm',
    'Zu HolDirDaten' => 'Zu Rundumheld Mobil',
    'HolDirDaten Updates' => 'Updates der früheren Daten-App',
    'Datenschutz HolDirDaten' => 'Datenschutz der früheren Daten-App',
    'HolDirApps: Hol dir Apps' => 'OneBerlinApps: Apps',
    'Hol dir Apps für dein Android-Handy' => 'Apps für dein Android-Handy',
    // {alt} bleibt als „Klangblick“ stehen, siehe obn_text.
    'Klangblick hieß früher OneStream. Wer OneStream schon hat' => 'OneBerlinMusic hieß früher {alt}. Wer {alt} schon hat',
    'ab Version 2.0.0, früher OneStream' => 'ab Version 2.0.0, früher {alt} und OneStream',
    'früher OneStream' => 'früher {alt}',
);
/** Alte Bilder mit dem alten Namen darin und ihr Ersatz. */
const OBN_BILDER = array(
    'uploads/2026/12/holdirshop-kachel.png' => 'kachel-shop', 'uploads/2026/12/holdirmedien-kachel.png' => 'kachel-medien',
    'uploads/2026/12/holdirmedien-vorschau.png' => 'vorschau-medien', 'uploads/2026/12/holdirnews-vorschau.png' => 'vorschau-news', 'uploads/2026/12/holdirapps-vorschaubild.png' => 'vorschau-apps',
    'uploads/2026/12/klangblick-symbol.png' => 'oneberlinmusic-symbol',
    'uploads/2026/12/holdirpartner-symbol.png' => 'oneberlinpartner-symbol',
    'plugins/holdirshop/logo.png' => 'logo-shop', 'plugins/holdirmedien/logo.png' => 'logo-medien', 'plugins/holdirpartner/logo.png' => 'logo-partner',
);

/** Nur der sichtbare Name. Dateinamen (HolDirNews.apk) und die Kennungen der Apps (HolDirNewsApp) bleiben, sonst gehen Downloads und Apps nicht mehr. */
function obn_text($t) {
    if (!is_string($t) || strpos($t, 'olDir') === false && strpos($t, 'Hol dir Apps') === false && strpos($t, 'Klangblick') === false && strpos($t, 'OneStream') === false) return $t;
    $neu = preg_replace_callback('~HolDir(?: |-|&nbsp;)?(Plus|Shop|Medien|Partner|Tarif|Software|Apps|News|Immo|Gebraucht|Daten)(?![A-Za-z]|\.apk)~', function ($m) {
        return array('Immo' => 'Immobilien', 'Gebraucht' => 'Kleinanzeigen', 'Daten' => 'Rundumheld Mobil')[$m[1]] ?? 'OneBerlin' . $m[1];
    }, strtr($t, OBN_SAETZE));
    if ($neu === null) return $t;
    // Der Hinweis „früher Klangblick“ und der Dateiname Klangblick.apk bleiben.
    $neu = preg_replace('~(?<!früher )(?<!fr\\\\u00fcher )Klangblick(?!\.apk)~', 'OneBerlinMusic', $neu) ?? $neu;
    return str_replace('{alt}', 'Klangblick', $neu);
}
function obn_seite($h) {
    if (!is_string($h) || stripos($h, 'holdir') === false && stripos($h, 'klangblick') === false && strpos($h, 'Hol dir Apps') === false) return $h;
    foreach (OBN_BILDER as $alt => $neu) {
        $url = plugins_url('bilder/' . $neu . '.webp', __FILE__);
        $h = preg_replace('~https?://(?:i\d\.wp\.com/)?[a-z0-9.-]+/wp-content/' . preg_quote($alt, '~') . '(?:\?[^"\'\s<>]*)?~', $url, $h) ?? $h;
        $h = preg_replace('~https?:\\\\/\\\\/(?:i\d\.wp\.com\\\\/)?[a-z0-9.-]+\\\\/wp-content\\\\/' . str_replace('/', '\\\\\\\\/', preg_quote($alt, '~')) . '(?:\?[^"\'\s<>]*)?~', str_replace('/', '\/', $url), $h) ?? $h;
    }
    // Neue Bilder der App und der neue Dateiname beim Herunterladen.
    $h = preg_replace('~klangblick-([1-4])\.png~', 'oneberlinmusic-$1.png', $h) ?? $h;
    $h = preg_replace('~holdirpartner-([1-3])\.png~', 'oneberlinpartner-$1.png', $h) ?? $h;
    $h = str_replace(array('oneberlinmusic-4.png|einzelne Titel und Hörbücher', 'onestream-app1/releases/latest/download/Klangblick.apk'), array('oneberlinmusic-4.png|Downloads zum Hören ohne Internet', 'onestream-app1/releases/latest/download/OneBerlinMusic.apk'), $h);
    return obn_text($h);
}
add_action('template_redirect', function () {
    // Alte Adresse von OneBerlinPlus, auch aus den Apps.
    if (preg_match('~^/holdir-plus/?(\?.*)?$~', (string) ($_SERVER['REQUEST_URI'] ?? ''), $m) && !is_page()) { wp_safe_redirect(home_url('/oneberlin-plus/') . ($m[1] ?? ''), 301); exit; }
    if (!is_feed()) ob_start('obn_seite');
}, -1000);

/** Warenkorb, Kasse und E-Mails. */
add_filter('rest_pre_echo_response', function ($r, $s, $q) {
    if (strpos($q->get_route(), '/wc/store') !== 0) return $r;
    $r = json_decode((string) wp_json_encode($r), false);
    $um = function ($x) use (&$um) { if (is_string($x)) return obn_text($x); if (is_array($x)) return array_map($um, $x); if (is_object($x)) foreach (get_object_vars($x) as $k => $v) $x->$k = $um($v); return $x; };
    return $um($r);
}, 10, 3);
add_filter('wp_mail', function ($m) { foreach (array('subject', 'message') as $k) if (isset($m[$k])) $m[$k] = $k === 'message' ? obn_seite($m[$k]) : obn_text($m[$k]); return $m; });

/** Die Menüzeile bleibt so eng gesetzt wie vorher, auch mit der neuen Adresse. */
add_action('wp_head', function () { echo '<style>@media(min-width:1000px){header nav.primary-menu ul:has(a[href$="/oneberlin-plus/"]){column-gap:11px!important}}@media(min-width:1200px){header nav.primary-menu ul:has(a[href$="/oneberlin-plus/"]) a{font-size:min(1.14vw,14.6px)!important}}</style>'; }, 99);
