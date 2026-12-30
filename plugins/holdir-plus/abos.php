<?php // Seiten, die es nicht mehr gibt. Alte Links, auch aus den Apps, führen zum passenden Ziel statt auf eine Fehlerseite.
if (!defined('ABSPATH')) exit;
const HDP_ALT = array('holdir-plus' => '/', 'oneberlin-plus' => '/', 'abos' => '/', 'services' => '/', 'premium' => '/stream/', 'immobilien/objekte' => '/immobilien/');
add_action('template_redirect', function () {
    $pfad = trim((string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (!isset(HDP_ALT[$pfad]) || is_page()) return;
    $rest = 'immobilien/objekte' === $pfad ? (string) wp_unslash($_SERVER['QUERY_STRING'] ?? '') : '';
    wp_safe_redirect(home_url(HDP_ALT[$pfad]) . ($rest !== '' ? '?' . $rest : ''), 301); exit;
}, -2000);
