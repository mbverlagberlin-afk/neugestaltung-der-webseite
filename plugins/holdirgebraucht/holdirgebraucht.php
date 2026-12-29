<?php
/**
 * Plugin Name: HolDirGebraucht
 * Description: Aussehen und Name des Marktplatzes HolDirGebraucht (/markt/), einfache Registrierung für Käufer und Verkäufer, Ansicht für die Android-App. Ergänzt „OneBerlin Markt“, das Anzeigen und Konten verwaltet.
 * Version: 1.1.0
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

const HDG_VERSION = '1.1.0';

/** Pfad der aufgerufenen Seite, ohne Fragezeichen-Teil. */
function hdg_pfad() {
	return (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
}
function hdg_ist_markt() { return (bool) preg_match( '#^/markt(/|$)#', hdg_pfad() ); }

add_action( 'wp_enqueue_scripts', function () {
	if ( hdg_ist_markt() ) {
		wp_enqueue_style( 'holdirgebraucht', plugins_url( 'markt.css', __FILE__ ), array(), HDG_VERSION );
	}
}, 99 );

/*
 * Ansicht in der App: Kopf und Fuß der Webseite ausblenden. Das entscheidet der Browser,
 * weil der Zwischenspeicher der Webseite allen Besuchern dieselbe Seite liefert.
 */
add_action( 'wp_head', function () {
	?>
<script>if(/HolDirGebrauchtApp/.test(navigator.userAgent))document.documentElement.classList.add('hdg-app');if(/[?&](q|kat|ort|pmin|pmax|zustand|sort)=[^&]/.test(location.search))document.documentElement.classList.add('hdg-suche');</script>
<style>.hdg-app header.wp-block-template-part,.hdg-app footer.wp-block-template-part,.hdg-app .hdg-bar,.hdg-app .hdg-nur-web,.hdg-app .woocommerce-store-notice,.hdg-app .wordads-tag,.hdg-app .onx-slot,.hdg-app .onx-overlay,.hdg-app .oneradio-bar,.hdg-app #oneradio-bar{display:none!important}.hdg-app body{padding-bottom:0!important}</style>
	<?php
}, 1 );

/** Kopfzeile mit Logo und Menü über jeder Marktplatz-Seite, auch über einzelnen Anzeigen. */
function hdg_kopf() {
	$punkte = array( '/markt/' => 'Anzeigen', '/markt/verkaufen/' => 'Verkaufen', '/markt/#app' => 'App', '/markt/meine-anzeigen/' => 'Meine Anzeigen' );
	$menue  = '';
	foreach ( $punkte as $ziel => $name ) {
		$menue .= '<a href="' . esc_url( $ziel ) . '"' . ( hdg_pfad() === $ziel ? ' aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</a>';
	}
	return '<div class="hdg hdg-bar"><div class="hdg-w"><a class="hdg-logo" href="/markt/"><img src="' . esc_url( plugins_url( 'logo.png', __FILE__ ) ) . '" alt="HolDirGebraucht" width="236" height="38"></a><nav aria-label="HolDirGebraucht">' . $menue . '</nav></div></div>';
}
add_filter( 'the_content', function ( $inhalt ) {
	static $fertig = false;
	if ( $fertig || ! hdg_ist_markt() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) { return $inhalt; }
	$fertig = true;
	return hdg_kopf() . $inhalt;
}, 99 );

/** Texte des Markt-Plugins auf den neuen Namen bringen. */
add_filter( 'do_shortcode_tag', function ( $html, $tag ) {
	if ( strpos( $tag, 'obm_' ) !== 0 || ! is_string( $html ) ) { return $html; }
	$html = str_replace(
		array( 'Der Gebrauchtmarkt vermittelt', 'OneOfferMarket' ),
		array( 'HolDirGebraucht vermittelt', 'HolDirGebraucht' ),
		$html
	);
	$html = preg_replace( '#(href="[^"]*/mein-konto/)"#', '$1?von=markt"', $html );
	if ( 'obm_markt' === $tag && ! array_intersect( array( 'q', 'kat', 'ort', 'pmin', 'pmax', 'zustand' ), array_keys( $_GET ) ) ) {
		$html = str_replace(
			array( 'Keine Anzeigen gefunden', 'Zu deiner Suche gibt es gerade nichts. Versuch es mit weniger Filtern, oder sei der Erste und stelle eine Anzeige ein.' ),
			array( '', 'Noch ist hier nichts eingestellt. Mach den Anfang mit deiner Anzeige, sie kostet nichts.' ),
			$html
		);
	}
	return $html;
}, 20, 2 );

/** Nachrichten des Marktplatzes tragen den neuen Namen. */
add_filter( 'wp_mail', function ( $mail ) {
	foreach ( array( 'subject', 'message' ) as $teil ) {
		if ( isset( $mail[ $teil ] ) && is_string( $mail[ $teil ] ) ) {
			$mail[ $teil ] = str_replace( 'OneOfferMarket', 'HolDirGebraucht', $mail[ $teil ] );
		}
	}
	return $mail;
} );

/*
 * Registrierung: Wer vom Marktplatz kommt, braucht keine Angaben zu Firma und Funktion.
 * Diese Felder gehören zum Drehbuch-Bereich und bleiben dort unverändert Pflicht.
 */
function hdg_von_markt() { return isset( $_REQUEST['von'] ) && 'markt' === $_REQUEST['von']; }

add_action( 'wp_footer', function () {
	if ( strpos( hdg_pfad(), '/mein-konto' ) !== 0 ) { return; }
	?>
<script>(function(){
var app=/HolDirGebrauchtApp/.test(navigator.userAgent);
if(!app){if(!/[?&]von=markt/.test(location.search)){return;}}
document.querySelectorAll('form.woocommerce-form-login,form.woocommerce-form-register').forEach(function(f){
var h=document.createElement('input');h.type='hidden';h.name='von';h.value='markt';f.appendChild(h);
f.querySelectorAll('#obp_firma,#obp_funktion').forEach(function(x){x.required=false;x.disabled=true;var p=x.closest('p');if(p){p.style.display='none';}});
});})();</script>
	<?php
} );

function hdg_fehler( $fehler ) {
	if ( ! hdg_von_markt() || ! is_wp_error( $fehler ) ) { return $fehler; }
	$rest = new WP_Error();
	foreach ( $fehler->get_error_codes() as $code ) {
		foreach ( $fehler->get_error_messages( $code ) as $text ) {
			if ( ! preg_match( '/Firma|Produktion|Funktion/u', $text ) ) { $rest->add( $code, $text, $fehler->get_error_data( $code ) ); }
		}
	}
	return $rest;
}
add_filter( 'woocommerce_process_registration_errors', 'hdg_fehler', 9999 );
add_filter( 'woocommerce_registration_errors', 'hdg_fehler', 9999 );

/** Probelauf (Feld „hdg_probe“): prüft das Formular, legt aber nie ein Konto an. */
add_filter( 'woocommerce_registration_errors', function ( $fehler ) {
	if ( isset( $_POST['hdg_probe'] ) && is_wp_error( $fehler ) ) { $fehler->add( 'hdg_probe', 'Probelauf, es wurde kein Konto angelegt.' ); }
	return $fehler;
}, PHP_INT_MAX );

/** Nach Anmeldung oder Registrierung zurück zum Marktplatz. */
function hdg_zurueck( $ziel ) {
	if ( ! hdg_von_markt() || strpos( (string) $ziel, '/markt/' ) !== false ) { return $ziel; }
	return home_url( '/markt/meine-anzeigen/' );
}
add_filter( 'woocommerce_login_redirect', 'hdg_zurueck', 99 );
add_filter( 'woocommerce_registration_redirect', 'hdg_zurueck', 99 );

// ---- Abos anlegen und Preise einstellen ----
if ( ! class_exists( 'OBM_Abos' ) ) { require __DIR__ . '/bereich-abos.php'; }
/** Preis aus „OneBerlin Markt“, sonst der zuletzt bekannte. */
function hdg_preis( $name, $sonst ) {
	return function () use ( $name, $sonst ) {
		$x = is_callable( array( 'OBM', 'opt' ) ) ? str_replace( ',', '.', (string) OBM::opt( $name ) ) : '';
		return is_numeric( $x ) ? (float) $x : $sonst;
	};
}
OBM_Abos::bereich( 'gebraucht', array(
	'name' => 'HolDirGebraucht', 'seite' => '/markt/verkaufen/',
	'tarife' => array(
		'top7'  => array( 'name' => 'Top 7 Tage', 'preis' => hdg_preis( 'top7_preis', 4.99 ), 'n' => 7, 'zeit' => 'tage', 'fuer' => 'privat', 'text' => array( 'Deine Anzeige steht ganz oben', 'Mit TOP-Markierung' ) ),
		'top30' => array( 'name' => 'Top 30 Tage', 'preis' => hdg_preis( 'top30_preis', 12.99 ), 'n' => 30, 'zeit' => 'tage', 'fuer' => 'privat', 'text' => array( 'Deine Anzeige steht ganz oben', 'Mit TOP-Markierung' ) ),
	),
) );
OBM_Abos::warenkorb( 'gebraucht', function ( $item ) { return empty( $item['obm_anzeige'] ) ? '' : 'top' . (int) ( $item['obm_tage'] ?? 0 ); } );
/** Knöpfe in „Meine Anzeigen“ und die Karten auf der Seite „Verkaufen“. */
function hdg_preise( $html ) {
	if ( ! is_string( $html ) || strpos( $html, 'Top ' ) === false ) { return $html; }
	foreach ( array( 'top7' => 'Top 7 Tage', 'top30' => 'Top 30 Tage' ) as $t => $name ) {
		$x = OBM_Abos::tarif( 'gebraucht', $t );
		if ( $x['eigen'] ) { $html = OBM_Abos::ersetze( $html, '()' . $name . '( · |</h3>\s*<b>)', $x['name'], $x['preis'] ); }
	}
	return $html;
}
add_filter( 'do_shortcode_tag', function ( $html, $tag ) { return strpos( $tag, 'obm_' ) === 0 ? hdg_preise( $html ) : $html; }, 30, 2 );
add_filter( 'the_content', function ( $html ) { return hdg_ist_markt() ? hdg_preise( $html ) : $html; }, 98 );
