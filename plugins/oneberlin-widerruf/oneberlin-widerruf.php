<?php
/**
 * Plugin Name: OneBerlinMedia Widerruf
 * Description: Widerrufsbutton nach § 356a BGB: Knopf „Vertrag widerrufen“ im Fußbereich jeder Seite, eigene Seite /widerruf/ ohne Anmeldung, zwei Schritte, Eingangsbestätigung per E-Mail. Alle Widerrufe stehen im Menü „Widerrufe“. Shortcode [ob_widerruf].
 * Version: 1.1.0
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;

const OBW_VERSION = '1.1.0';
const OBW_AN = 'kontakt@oneberlinmedia.de';

/** Nur Administratoren sehen die Widerrufe, denn darin stehen Namen und E-Mail-Adressen. */
add_action('init', function () {
    $c = array_fill_keys(array('edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_others_posts', 'delete_private_posts', 'delete_published_posts'), 'manage_options');
    register_post_type('ob_widerruf', array(
        'labels' => array('name' => 'Widerrufe', 'singular_name' => 'Widerruf', 'edit_item' => 'Widerruf ansehen', 'search_items' => 'Widerrufe suchen', 'not_found' => 'Noch keine Widerrufe.'),
        'public' => false, 'show_ui' => true, 'show_in_rest' => false, 'menu_icon' => 'dashicons-undo', 'supports' => array('title', 'editor'),
        'map_meta_cap' => true, 'capabilities' => $c + array('create_posts' => 'do_not_allow'),
    ));
});

/** Die Seite einmal anlegen. Wird sie später von Hand gelöscht, entsteht sie nicht von allein neu. */
add_action('init', function () {
    if (get_option('obw_seite') || !add_option('obw_seite', 'neu')) return;
    $da = get_page_by_path('widerruf');
    $id = $da ? $da->ID : wp_insert_post(array(
        'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Vertrag widerrufen', 'post_name' => 'widerruf',
        'post_content' => "<!-- wp:shortcode -->\n[ob_widerruf]\n<!-- /wp:shortcode -->", 'comment_status' => 'closed', 'ping_status' => 'closed',
    ));
    if (!$id || is_wp_error($id)) { delete_option('obw_seite'); return; }
    if (!$da) update_post_meta($id, '_wp_page_template', 'seite-vollbreite');
    update_option('obw_seite', $id);
}, 20);

function obw_ist_seite() { $p = get_post(); return is_singular() && $p && has_shortcode($p->post_content, 'ob_widerruf'); }
add_action('template_redirect', function () {
    if (!obw_ist_seite()) return;
    if (!defined('DONOTCACHEPAGE')) define('DONOTCACHEPAGE', true);
    nocache_headers();
}, 0);
add_action('wp_enqueue_scripts', function () {
    if (obw_ist_seite()) wp_enqueue_style('oneberlin-widerruf', plugins_url('widerruf.css', __FILE__), array(), OBW_VERSION);
}, 99);
/** Weder Teilen- noch Gefällt-mir-Knöpfe unter dem Formular. */
add_filter('sharing_show', function ($an) { return obw_ist_seite() ? false : $an; });
add_filter('wpl_is_likes_visible', function ($an) { return obw_ist_seite() ? false : $an; });

// ---------- Der Knopf auf jeder Seite ----------
function obw_knopf($klasse) { return '<a class="' . $klasse . '" href="' . esc_url(home_url('/widerruf/')) . '">Vertrag widerrufen</a>'; }
add_filter('render_block_core/template-part', function ($html, $block) {
    if (is_admin() || ($block['attrs']['slug'] ?? '') !== 'footer' || strpos($html, 'obw-knopf') !== false) return $html;
    $teile = explode('</nav>', $html, 2);
    if (count($teile) === 2) return $teile[0] . obw_knopf('obw-knopf') . '</nav>' . $teile[1];
    $ende = strrpos($html, '</footer>');
    return $ende === false ? $html . obw_knopf('obw-knopf') : substr($html, 0, $ende) . obw_knopf('obw-knopf') . substr($html, $ende);
}, 50, 2);
add_action('wp_head', function () {
    $s = 'html:root:root:root:root body ';
    echo '<style>' . $s . '.ob-foot-links{align-items:center}' . $s . 'a.obw-knopf.obw-knopf.obw-knopf.obw-knopf{display:inline-flex;align-items:center;min-height:44px;padding:0 18px;border-radius:10px;background:#0F4C5C!important;color:#fff!important;font-weight:700;text-decoration:none!important}' . $s . 'a.obw-knopf.obw-knopf.obw-knopf.obw-knopf:hover{background:#0b3a47!important}'
        . $s . 'a.obw-knopf.obw-knopf.obw-knopf.obw-knopf:focus-visible,' . $s . '.obw-app a:focus-visible{outline:3px solid #E36414;outline-offset:3px}'
        . '.obw-app{display:none}html:is(.hds-app,.hdg-app,.hdi-app,.hdp-app,.hdm-in-app) .obw-app{display:block;padding:20px 16px 28px;text-align:center}</style>' . "\n";
}, 30);
/** In den Apps ist der Fußbereich ausgeblendet. Dort steht der Knopf unter dem Inhalt. */
add_action('wp_footer', function () { echo '<div class="obw-app">' . obw_knopf('obw-knopf') . '</div>'; }, 1);
/** In der Bestellung im Kundenkonto. Die Bestellnummer ist dann schon eingetragen. */
add_action('woocommerce_order_details_after_order_table', function ($o) {
    if (is_object($o) && is_user_logged_in()) echo '<p><a class="obw-knopf" href="' . esc_url(add_query_arg('bestellung', rawurlencode($o->get_order_number()), home_url('/widerruf/'))) . '">Vertrag widerrufen</a></p>';
});

// ---------- Formular ----------
function obw_angaben() {
    $out = array();
    foreach (array('name' => 120, 'email' => 160, 'vertrag' => 300, 'hinweis' => 1000) as $k => $max) {
        $v = isset($_POST['obw_' . $k]) && is_string($_POST['obw_' . $k]) ? wp_unslash($_POST['obw_' . $k]) : '';
        $v = 'hinweis' === $k ? sanitize_textarea_field($v) : sanitize_text_field($v);
        $out[$k] = mb_substr(trim($v), 0, $max);
    }
    if ($out['vertrag'] === '' && empty($_POST) && isset($_GET['bestellung']) && is_string($_GET['bestellung'])) $out['vertrag'] = mb_substr(sanitize_text_field(wp_unslash($_GET['bestellung'])), 0, 40);
    return $out;
}
function obw_fehler($f) {
    $e = array();
    if ($f['name'] === '') $e[] = 'Bitte trag deinen Namen ein.';
    if (!is_email($f['email'])) $e[] = 'Bitte prüfe deine E-Mail-Adresse.';
    if ($f['vertrag'] === '') $e[] = 'Bitte nenn den Vertrag, zum Beispiel mit der Bestellnummer.';
    return $e;
}
function obw_zeilen($f) {
    $z = array('Name' => $f['name'], 'E-Mail' => $f['email'], 'Bestellnummer oder Vertrag' => $f['vertrag']);
    return $f['hinweis'] !== '' ? $z + array('Nachricht' => $f['hinweis']) : $z;
}
function obw_text($f) { $t = ''; foreach (obw_zeilen($f) as $k => $v) $t .= "$k: $v\n"; return $t; }
function obw_liste($f) { $h = '<dl class="obw-daten">'; foreach (obw_zeilen($f) as $k => $v) $h .= '<div><dt>' . esc_html($k) . '</dt><dd>' . esc_html($v) . '</dd></div>'; return $h . '</dl>'; }

/** Speichern und beide E-Mails senden. Zweimal dieselben Angaben in zehn Minuten zählen einmal. */
function obw_absenden($f) {
    $selbst = ' Bitte schick deinen Widerruf per E-Mail an ' . OBW_AN . '.';
    $doppelt = 'obw_d_' . md5(wp_json_encode($f));
    if ($da = get_transient($doppelt)) return $da;
    // Höchstens zehn je Anschluss und Stunde. Gespeichert wird nur eine Prüfsumme, keine IP-Adresse.
    $k = 'obw_n_' . substr(wp_hash((string) ($_SERVER['REMOTE_ADDR'] ?? '')), 0, 20); $n = (int) get_transient($k);
    if ($n >= 10) return new WP_Error('obw', 'Von deinem Anschluss kamen gerade sehr viele Widerrufe.' . $selbst);
    set_transient($k, $n + 1, HOUR_IN_SECONDS);

    $wann = wp_date('d.m.Y, H:i:s', null, new DateTimeZone('Europe/Berlin')) . ' Uhr';
    $text = "Hiermit widerrufe ich den folgenden Vertrag.\n\n" . obw_text($f) . "\nEingegangen am: $wann\n";
    $id = wp_insert_post(wp_slash(array('post_type' => 'ob_widerruf', 'post_status' => 'private', 'post_title' => $wann . ' – ' . $f['name'], 'post_content' => $text)), true);
    $da = $id && !is_wp_error($id);
    $uns = wp_mail(OBW_AN, 'Widerruf eingegangen: ' . $f['vertrag'], $text . "\nEine Antwort auf diese E-Mail geht direkt an den Kunden.\n", array('Reply-To: ' . $f['email']));
    if (!$da && !$uns) return new WP_Error('obw', 'Dein Widerruf konnte nicht gespeichert werden.' . $selbst);
    $kunde = wp_mail($f['email'], 'Eingangsbestätigung für deinen Widerruf',
        "Hallo {$f['name']},\n\nwir haben deinen Widerruf erhalten.\n\n$text\nDiese E-Mail bestätigt den Eingang deines Widerrufs. Wir melden uns, wie es weitergeht.\n\nOneBerlinMedia\nMichel Nörenberg\nFehmarner Straße 3, 13353 Berlin\n" . OBW_AN . "\n",
        array('Reply-To: ' . OBW_AN));
    if ($da && !$kunde) update_post_meta($id, '_obw_ohne_bestaetigung', 1);
    $r = array('wann' => $wann, 'mail' => (bool) $kunde);
    set_transient($doppelt, $r, 10 * MINUTE_IN_SECONDS);
    return $r;
}

function obw_seite($titel, $satz, $inhalt) {
    return '<div class="obw"><div class="obw-k"><h1>' . $titel . '</h1><p>' . $satz . '</p></div><div class="obw-s">' . $inhalt . '</div></div>';
}
add_shortcode('ob_widerruf', function () {
    $schritt = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['obw_schritt']) ? sanitize_key($_POST['obw_schritt']) : '';
    $f = obw_angaben();
    $fehler = in_array($schritt, array('pruefen', 'senden'), true) ? obw_fehler($f) : array();
    if ($schritt && !empty($_POST['obw_web'])) $fehler[] = 'Das Formular konnte nicht verarbeitet werden. Bitte schick deinen Widerruf per E-Mail an ' . OBW_AN . '.';

    if ($schritt === 'senden' && !$fehler) {
        $r = obw_absenden($f);
        if (!is_wp_error($r)) {
            $mail = $r['mail'] ? '<p>Die Eingangsbestätigung haben wir an ' . esc_html($f['email']) . ' geschickt. Schau bitte auch im Spam-Ordner nach.</p>'
                : '<p class="fehler">Die Bestätigung per E-Mail konnte nicht gesendet werden. Bitte speichere oder drucke diese Seite.</p>';
            return obw_seite('Dein Widerruf ist eingegangen', 'Eingegangen am ' . esc_html($r['wann']) . '.', '<div class="obw-da" role="status"><h2>Deine Angaben</h2>' . obw_liste($f) . $mail . '</div>');
        }
        $fehler[] = $r->get_error_message();
    }
    if ($schritt === 'pruefen' && !$fehler) {
        $h = '';
        foreach ($f as $k => $v) $h .= '<input type="hidden" name="obw_' . $k . '" value="' . esc_attr($v) . '">';
        return obw_seite('Vertrag widerrufen', 'Prüf bitte deine Angaben. Mit „Widerruf bestätigen“ schickst du den Widerruf ab.',
            '<div><h2>Deine Angaben</h2>' . obw_liste($f) . '<form method="post">' . $h . '<button type="submit" name="obw_schritt" value="senden">Widerruf bestätigen</button><button type="submit" class="zwei" name="obw_schritt" value="aendern">Angaben ändern</button></form></div>');
    }

    $h = '';
    foreach ($fehler as $e) $h .= '<p class="fehler" role="alert">' . esc_html($e) . '</p>';
    $feld = function ($k, $name, $typ, $max, $auto, $hilfe = '') use ($f) {
        return '<label for="obw_' . $k . '">' . $name . '</label>' . ($hilfe ? '<small id="obw_h_' . $k . '">' . $hilfe . '</small>' : '')
            . '<input type="' . $typ . '" id="obw_' . $k . '" name="obw_' . $k . '" required maxlength="' . $max . '" autocomplete="' . $auto . '"' . ($hilfe ? ' aria-describedby="obw_h_' . $k . '"' : '') . ' value="' . esc_attr($f[$k]) . '">';
    };
    return obw_seite('Vertrag widerrufen', 'Hier kannst du einen Vertrag widerrufen, den du bei uns online geschlossen hast. Einen Grund musst du nicht nennen.',
        '<div>' . $h . '<form method="post">'
        . $feld('name', 'Name', 'text', 120, 'name')
        . $feld('email', 'E-Mail-Adresse', 'email', 160, 'email', 'Dorthin schicken wir die Eingangsbestätigung.')
        . $feld('vertrag', 'Bestellnummer oder Vertrag', 'text', 300, 'off', 'Ohne Bestellnummer reicht auch, was du wann bestellt hast.')
        . '<label for="obw_hinweis">Nachricht (freiwillig)</label><small id="obw_h_hinweis">Willst du nur einen Teil widerrufen, schreib hier, welchen.</small><textarea id="obw_hinweis" name="obw_hinweis" rows="3" maxlength="1000" aria-describedby="obw_h_hinweis">' . esc_textarea($f['hinweis']) . '</textarea>'
        . '<div class="hp" aria-hidden="true"><input type="text" name="obw_web" tabindex="-1" autocomplete="off"></div>'
        . '<button type="submit" name="obw_schritt" value="pruefen">Weiter</button></form></div>'
        . '<aside><h2>So geht es weiter</h2><p>Du prüfst deine Angaben und bestätigst den Widerruf. Danach bekommst du sofort eine E-Mail mit Datum und Uhrzeit.</p><h2>Bücher von Bookmundo</h2><p>Hast du dein Buch bei Bookmundo bezahlt, widerrufst du auch dort.</p><h2>Mehr dazu</h2><p>Fristen und Folgen stehen in der <a href="' . esc_url(home_url('/agb-widerrufsbelehrung/')) . '">Widerrufsbelehrung</a>. Was mit deinen Daten passiert, steht in der <a href="' . esc_url(home_url('/datenschutzerklaerung/')) . '">Datenschutzerklärung</a>.</p></aside>');
});
