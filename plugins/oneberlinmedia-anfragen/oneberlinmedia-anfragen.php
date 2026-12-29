<?php
/*
Plugin Name: OneBerlinMedia Anfragen
Description: Nimmt die Bestellanfragen für Software und Apps direkt auf der Webseite an, schickt sie per E-Mail und hebt sie im Menü „Anfragen“ auf.
Version: 1.0.0
Author: OneBerlinMedia
Requires PHP: 7.4
*/
if (!defined('ABSPATH')) exit;

const OBA_AN = 'kontakt@oneberlinmedia.de';
const OBA_ARTEN = array('software' => 'Software', 'app' => 'App');
const OBA_PAKETE = array('Weiß ich noch nicht', 'Klein', 'Standard', 'Groß');

/** Nur Administratoren sehen die Anfragen, denn darin stehen Namen und E-Mail-Adressen. */
add_action('init', function () {
    $c = array_fill_keys(array('edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts'), 'manage_options');
    register_post_type('obm_anfrage', array(
        'labels' => array('name' => 'Anfragen', 'singular_name' => 'Anfrage', 'edit_item' => 'Anfrage ansehen', 'search_items' => 'Anfragen suchen', 'not_found' => 'Noch keine Anfragen.'),
        'public' => false, 'show_ui' => true, 'show_in_rest' => false, 'menu_icon' => 'dashicons-email-alt', 'supports' => array('title', 'editor'),
        'map_meta_cap' => true, 'capabilities' => $c + array('create_posts' => 'do_not_allow'),
    ));
});

add_action('wp_enqueue_scripts', function () {
    $p = get_post();
    if (is_singular() && $p && strpos($p->post_content, 'data-anfrage=') !== false) wp_enqueue_script('oneberlinmedia-anfragen', plugins_url('anfrage.js', __FILE__), array(), '1.0.0', true);
});

add_action('rest_api_init', function () {
    register_rest_route('oneberlinmedia/v1', '/anfrage', array('methods' => 'POST', 'callback' => 'oba_annehmen', 'permission_callback' => '__return_true'));
});

function oba_nein($text, $code = 400) { return new WP_Error('anfrage', $text, array('status' => $code)); }

function oba_annehmen($q) {
    $feld = function ($k, $max) use ($q) { $v = $q->get_param($k); return is_string($v) ? mb_substr(trim(sanitize_text_field($v)), 0, $max) : ''; };
    $art = $feld('art', 20); $kunde = $feld('kunde', 100); $mail = sanitize_email($feld('email', 200)); $name = $feld('name', 80); $paket = $feld('paket', 30);
    $idee = $q->get_param('idee'); $idee = is_string($idee) ? mb_substr(trim(sanitize_textarea_field($idee)), 0, 3000) : '';
    if ($feld('website', 200) !== '' || (int) $q->get_param('dauer') < 3) return oba_nein('Das ging zu schnell. Bitte sende die Anfrage noch einmal ab.');
    if (!isset(OBA_ARTEN[$art])) return oba_nein('Die Anfrage konnte nicht zugeordnet werden.');
    if ($kunde === '') return oba_nein('Bitte trag deinen Namen ein.');
    if (!is_email($mail)) return oba_nein('Bitte prüfe deine E-Mail-Adresse.');
    if ($idee === '') return oba_nein('Bitte beschreib kurz deine Idee.');
    if (!in_array($paket, OBA_PAKETE, true)) $paket = OBA_PAKETE[0];

    // Höchstens fünf Anfragen je Anschluss und Stunde. Gespeichert wird nur eine Prüfsumme, keine IP-Adresse.
    $k = 'oba_' . substr(wp_hash((string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 20); $n = (int) get_transient($k);
    if ($n >= 5) return oba_nein('Es kamen gerade sehr viele Anfragen von dir. Bitte versuch es in einer Stunde noch einmal.', 429);
    set_transient($k, $n + 1, HOUR_IN_SECONDS);

    $titel = OBA_ARTEN[$art] . ' bestellen' . ($name !== '' ? ': ' . $name : '');
    $text = "Von: $kunde\nE-Mail: $mail\n\nPaket: $paket\nWartungsservice: " . ($q->get_param('wartung') ? 'ja' : 'nein') . "\n\nIdee:\n$idee\n";
    $id = wp_insert_post(wp_slash(array('post_type' => 'obm_anfrage', 'post_status' => 'private', 'post_title' => $titel . ' (' . $kunde . ')', 'post_content' => $text)));
    $da = $id && !is_wp_error($id);
    $weg = wp_mail(OBA_AN, $titel, $text . "\nEine Antwort auf diese E-Mail geht direkt an den Kunden.\n", array('Reply-To: ' . $mail));
    if (!$weg && $da) update_post_meta($id, '_oba_ohne_mail', 1);
    if (!$weg && !$da) return oba_nein('Die Anfrage konnte nicht gesendet werden.', 500);
    return rest_ensure_response(array('ok' => true, 'mail' => (bool) $weg));
}

/** In der Liste ist zu sehen, wenn eine E-Mail nicht verschickt werden konnte. */
add_filter('display_post_states', function ($s, $p) { if ($p->post_type === 'obm_anfrage' && get_post_meta($p->ID, '_oba_ohne_mail', true)) $s['oba'] = 'E-Mail nicht verschickt'; return $s; }, 10, 2);
