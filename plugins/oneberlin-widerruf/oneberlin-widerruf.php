<?php
/**
 * Plugin Name: OneBerlin Widerruf
 * Description: Elektronische Widerrufsfunktion nach § 356a BGB. Zwei Schritte, Eingangsbestätigung per E-Mail, Liste im Hauptmenü „Widerrufe“. Shortcode [ob_widerruf].
 * Version: 1.0.0
 * Author: OneBerlinMedia
 */
if (!defined('ABSPATH')) { exit; }

const OBW_TO = 'kontakt@oneberlinmedia.de';

add_action('init', function () {
    register_post_type('ob_widerruf', array(
        'labels' => array('name' => 'Widerrufe', 'singular_name' => 'Widerruf', 'menu_name' => 'Widerrufe'),
        'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-undo',
        'supports' => array('title', 'editor'), 'capability_type' => 'page', 'map_meta_cap' => true,
        'capabilities' => array('create_posts' => 'do_not_allow'),
    ));
});

add_action('template_redirect', function () {
    $p = get_post();
    if (is_singular() && $p && has_shortcode($p->post_content, 'ob_widerruf')) {
        if (!defined('DONOTCACHEPAGE')) { define('DONOTCACHEPAGE', true); }
        nocache_headers();
    }
});

function obw_fields() {
    $out = array();
    foreach (array('name' => 120, 'email' => 160, 'vertrag' => 300, 'hinweis' => 1000) as $k => $max) {
        $v = isset($_POST['obw_' . $k]) && is_string($_POST['obw_' . $k]) ? wp_unslash($_POST['obw_' . $k]) : '';
        $v = $k === 'hinweis' ? sanitize_textarea_field($v) : sanitize_text_field($v);
        $out[$k] = mb_substr(trim($v), 0, $max);
    }
    return $out;
}

function obw_errors($f) {
    $e = array();
    if ($f['name'] === '') { $e[] = 'Bitte geben Sie Ihren Namen an.'; }
    if (!is_email($f['email'])) { $e[] = 'Bitte geben Sie eine gültige E-Mail-Adresse an.'; }
    if ($f['vertrag'] === '') { $e[] = 'Bitte nennen Sie den Vertrag, z. B. die Bestellnummer.'; }
    return $e;
}

function obw_summary($f) {
    $t = "Name: {$f['name']}\nE-Mail: {$f['email']}\nVertrag / Bestellnummer: {$f['vertrag']}";
    if ($f['hinweis'] !== '') { $t .= "\nHinweis: {$f['hinweis']}"; }
    return $t;
}

function obw_submit($f) {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $limit = 'obw_n_' . md5(wp_salt() . $ip);
    $dupe = 'obw_d_' . md5(wp_json_encode($f));
    $done = get_transient($dupe);
    if ($done) { return $done; }
    $n = (int) get_transient($limit);
    if ($n >= 10) { return new WP_Error('obw', 'Zu viele Anfragen. Bitte senden Sie Ihren Widerruf an ' . OBW_TO . '.'); }
    set_transient($limit, $n + 1, HOUR_IN_SECONDS);

    $when = wp_date('d.m.Y, H:i:s', null, new DateTimeZone('Europe/Berlin')) . ' Uhr';
    $text = "Hiermit widerrufe ich den folgenden Vertrag.\n\n" . obw_summary($f) . "\n\nEingegangen am: $when";

    $id = wp_insert_post(array(
        'post_type' => 'ob_widerruf', 'post_status' => 'private',
        'post_title' => wp_slash($when . ' – ' . $f['name']),
        'post_content' => wp_slash($text),
    ), true);

    $shop = wp_mail(OBW_TO, 'Widerruf eingegangen: ' . $f['name'], $text, array('Reply-To: ' . $f['email']));
    if (is_wp_error($id) && !$shop) {
        return new WP_Error('obw', 'Ihr Widerruf konnte nicht gespeichert werden. Bitte senden Sie ihn an ' . OBW_TO . '.');
    }
    $mail = wp_mail($f['email'], 'Eingangsbestätigung Ihres Widerrufs',
        "Guten Tag {$f['name']},\n\nwir haben Ihren Widerruf erhalten.\n\n$text\n\nDiese E-Mail bestätigt nur den Eingang.\n\nMichel Nörenberg, MB Verlag & Media Sounds\nFehmarner Straße 3, 13353 Berlin\n" . OBW_TO,
        array('Reply-To: ' . OBW_TO));

    $result = array('when' => $when, 'mail' => (bool) $mail);
    set_transient($dupe, $result, 10 * MINUTE_IN_SECONDS);
    return $result;
}

add_shortcode('ob_widerruf', function () {
    $css = '<style>.obw{max-width:640px}.obw label{display:block;margin:16px 0 4px;font-weight:600}.obw input[type=text],.obw input[type=email],.obw textarea{width:100%;padding:11px 12px;border:1px solid #9aa0a8;border-radius:8px;font:inherit;box-sizing:border-box}.obw button{margin:22px 10px 0 0;padding:13px 24px;border:1px solid #b3121f;border-radius:8px;background:#b3121f;color:#fff;font:inherit;font-weight:700;cursor:pointer}.obw button.s{background:#fff;color:#111;border-color:#9aa0a8}.obw .hp{position:absolute;left:-9999px}.obw .box{border:1px solid #d6d9de;border-radius:10px;padding:16px 18px;white-space:pre-line}.obw .err{color:#b3121f;font-weight:600}</style>';
    $step = isset($_POST['obw_step']) && $_SERVER['REQUEST_METHOD'] === 'POST' ? sanitize_key($_POST['obw_step']) : '';
    $f = obw_fields();
    $errors = array();
    if (!empty($_POST['obw_web'])) { $step = ''; }
    if ($step === 'pruefen' || $step === 'senden') { $errors = obw_errors($f); }

    if ($step === 'senden' && !$errors) {
        $r = obw_submit($f);
        if (!is_wp_error($r)) {
            $h = $css . '<div class="obw" role="status"><h2>Ihr Widerruf ist eingegangen</h2><p>Eingegangen am ' . esc_html($r['when']) . '.</p><div class="box">' . esc_html(obw_summary($f)) . '</div>';
            $h .= $r['mail']
                ? '<p>Die Eingangsbestätigung wurde an ' . esc_html($f['email']) . ' gesendet.</p>'
                : '<p class="err">Die Bestätigungs-E-Mail konnte nicht gesendet werden. Bitte speichern oder drucken Sie diese Seite.</p>';
            return $h . '</div>';
        }
        $errors[] = $r->get_error_message();
        $step = '';
    }

    $hidden = '';
    if ($step === 'pruefen' && !$errors) {
        foreach ($f as $k => $v) { $hidden .= '<input type="hidden" name="obw_' . $k . '" value="' . esc_attr($v) . '">'; }
        return $css . '<div class="obw"><h2>Bitte prüfen Sie Ihre Angaben</h2><div class="box">' . esc_html(obw_summary($f)) . '</div><form method="post">' . $hidden
            . '<button type="submit" name="obw_step" value="senden">Widerruf bestätigen</button><button type="submit" class="s" name="obw_step" value="aendern">Angaben ändern</button></form></div>';
    }

    $h = $css . '<div class="obw"><p>Hier können Sie einen online geschlossenen Vertrag widerrufen. Ein Grund ist nicht nötig. Einzelheiten stehen in der <a href="/agb-widerrufsbelehrung/">Widerrufsbelehrung</a>.</p>';
    foreach ($errors as $e) { $h .= '<p class="err" role="alert">' . esc_html($e) . '</p>'; }
    $h .= '<form method="post">'
        . '<label for="obw_name">Name</label><input type="text" id="obw_name" name="obw_name" required maxlength="120" autocomplete="name" value="' . esc_attr($f['name']) . '">'
        . '<label for="obw_email">E-Mail für die Bestätigung</label><input type="email" id="obw_email" name="obw_email" required maxlength="160" autocomplete="email" value="' . esc_attr($f['email']) . '">'
        . '<label for="obw_vertrag">Vertrag oder Bestellnummer</label><input type="text" id="obw_vertrag" name="obw_vertrag" required maxlength="300" value="' . esc_attr($f['vertrag']) . '">'
        . '<label for="obw_hinweis">Hinweis (freiwillig)</label><textarea id="obw_hinweis" name="obw_hinweis" rows="3" maxlength="1000">' . esc_textarea($f['hinweis']) . '</textarea>'
        . '<div class="hp" aria-hidden="true"><input type="text" name="obw_web" tabindex="-1" autocomplete="off"></div>'
        . '<button type="submit" name="obw_step" value="pruefen">Weiter</button></form>'
        . '<p><small>Ihre Angaben verwenden wir nur zur Bearbeitung des Widerrufs. <a href="/datenschutzerklaerung/">Datenschutz</a></small></p></div>';
    return $h;
});
