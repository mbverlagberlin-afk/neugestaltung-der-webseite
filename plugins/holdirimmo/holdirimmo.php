<?php
/**
 * Plugin Name: HolDirImmo
 * Description: Aussehen und Name der Immobilienbörse HolDirImmo (/immobilien/), einfache Registrierung für Anbieter, Ansicht für die Android-App. Ergänzt „OneBerlin Immobilien“, das Objekte, Tarife und Konten verwaltet.
 * Version: 1.1.0
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

const HDI_VERSION = '1.1.0';

/** Pfad der aufgerufenen Seite, ohne Fragezeichen-Teil. */
function hdi_pfad() {
	return (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
}
/** Seiten der Börse und einzelne Objekte. Deren Inhaltstyp gehört zum Plugin „OneBerlin Immobilien“ (Kürzel obi). */
function hdi_ist_immo() {
	return preg_match( '#^/immobilien(/|$)#', hdi_pfad() ) || ( did_action( 'wp' ) && is_singular() && strpos( (string) get_post_type(), 'obi' ) === 0 );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( hdi_ist_immo() ) {
		wp_enqueue_style( 'holdirimmo', plugins_url( 'immo.css', __FILE__ ), array(), HDI_VERSION );
	}
}, 99 );

/*
 * Ansicht in der App: Kopf und Fuß der Webseite ausblenden. Das entscheidet der Browser,
 * weil der Zwischenspeicher der Webseite allen Besuchern dieselbe Seite liefert.
 */
add_action( 'wp_head', function () {
	?>
<script>if(/HolDirImmoApp/.test(navigator.userAgent))document.documentElement.classList.add('hdi-app');if(/[?&](angebot|art|ort|preis_max|zimmer_min|flaeche_min|sort)=[^&]/.test(location.search))document.documentElement.classList.add('hdi-suche');</script>
<style>.hdi-app header.wp-block-template-part,.hdi-app footer.wp-block-template-part,.hdi-app .hdi-bar,.hdi-app .hdi-nur-web,.hdi-app .woocommerce-store-notice,.hdi-app .wordads-tag,.hdi-app .onx-slot,.hdi-app .onx-overlay,.hdi-app .oneradio-bar,.hdi-app #oneradio-bar{display:none!important}.hdi-app body{padding-bottom:0!important}</style>
	<?php
}, 1 );

/** Kopfzeile mit Logo und Menü über jeder Seite der Börse, auch über einzelnen Objekten. */
function hdi_kopf() {
	$punkte = array( '/immobilien/' => 'Objekte', '/immobilien/tarife/' => 'Anbieten', '/immobilien/#app' => 'App', '/immobilien/meine-objekte/' => 'Meine Objekte' );
	$menue  = '';
	foreach ( $punkte as $ziel => $name ) {
		$menue .= '<a href="' . esc_url( $ziel ) . '"' . ( hdi_pfad() === $ziel ? ' aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</a>';
	}
	return '<div class="hdi hdi-bar"><div class="hdi-w"><a class="hdi-logo" href="/immobilien/"><img src="' . esc_url( plugins_url( 'logo.png', __FILE__ ) ) . '" alt="HolDirImmo" width="181" height="38"></a><nav aria-label="HolDirImmo">' . $menue . '</nav></div></div>';
}
add_filter( 'the_content', function ( $inhalt ) {
	static $fertig = false;
	if ( $fertig || ! hdi_ist_immo() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) { return $inhalt; }
	$fertig = true;
	return hdi_kopf() . $inhalt;
}, 99 );

/** Texte des Plugins „OneBerlin Immobilien“ auf den neuen Namen bringen, Knöpfe auf die passenden Seiten führen. */
function hdi_namen( $text ) {
	return str_replace( array( 'OneBerlin Immobilien', 'OneBerlin vermittelt' ), array( 'HolDirImmo', 'HolDirImmo vermittelt' ), $text );
}
add_filter( 'do_shortcode_tag', function ( $html, $tag ) {
	if ( strpos( $tag, 'obi_' ) !== 0 || ! is_string( $html ) ) { return $html; }
	$html  = hdi_namen( $html );
	$start = preg_quote( home_url( '/immobilien/' ), '#' );
	$ziel  = home_url( '/immobilien/objekt-einstellen/' );
	$html  = preg_replace( '#href="' . $start . '(\?tarif=[a-z]+)"#', 'href="' . $ziel . '$1"', $html );
	$html  = preg_replace( '#(href="[^"]*/mein-konto/)"#', '$1?von=immo"', $html );
	if ( 'obi_objekte' === $tag ) {
		$html = preg_replace( '#href="' . $start . '"#', 'href="' . $ziel . '"', $html );
		if ( ! array_intersect( hdi_filter_namen(), array_keys( $_GET ) ) ) {
			$html = str_replace( 'Zu deiner Suche gibt es noch keine Objekte. Ändere die Filter oder', 'Noch ist hier nichts eingestellt. Mach den Anfang und', $html );
		}
	}
	return $html;
}, 20, 2 );
function hdi_filter_namen() { return array( 'angebot', 'art', 'ort', 'preis_max', 'zimmer_min', 'flaeche_min', 'sort' ); }

/*
 * Das Formular stand früher auch auf der Startseite. Führt ein Link des Plugins noch dorthin
 * (Objekt bearbeiten, Tarif wählen, Rückmeldung nach dem Speichern), geht es weiter zum Formular.
 */
add_action( 'template_redirect', function () {
	if ( hdi_pfad() !== '/immobilien/' || 'GET' !== $_SERVER['REQUEST_METHOD'] ) { return; }
	foreach ( array_keys( $_GET ) as $name ) {
		if ( preg_match( '#^(obi|tarif|objekt|bearbeiten|edit|verlaengern|paket|ok|fehler)#', (string) $name ) && 'objektart' !== $name ) {
			wp_safe_redirect( add_query_arg( array_map( 'rawurlencode', array_filter( wp_unslash( $_GET ), 'is_string' ) ), home_url( '/immobilien/objekt-einstellen/' ) ) );
			exit;
		}
	}
}, 1 );

/** Nachrichten der Börse tragen den neuen Namen. */
add_filter( 'wp_mail', function ( $mail ) {
	foreach ( array( 'subject', 'message' ) as $teil ) {
		if ( isset( $mail[ $teil ] ) && is_string( $mail[ $teil ] ) ) { $mail[ $teil ] = hdi_namen( $mail[ $teil ] ); }
	}
	return $mail;
} );

/*
 * Registrierung: Wer von HolDirImmo kommt, braucht keine Angaben zu Firma und Funktion.
 * Diese Felder gehören zum Drehbuch-Bereich und bleiben dort unverändert Pflicht.
 */
function hdi_von_immo() { return isset( $_REQUEST['von'] ) && 'immo' === $_REQUEST['von']; }

add_action( 'wp_footer', function () {
	if ( strpos( hdi_pfad(), '/mein-konto' ) !== 0 ) { return; }
	?>
<script>(function(){
var app=/HolDirImmoApp/.test(navigator.userAgent);
if(!app){if(!/[?&]von=immo/.test(location.search)){return;}}
document.querySelectorAll('form.woocommerce-form-login,form.woocommerce-form-register').forEach(function(f){
var h=document.createElement('input');h.type='hidden';h.name='von';h.value='immo';f.appendChild(h);
f.querySelectorAll('#obp_firma,#obp_funktion').forEach(function(x){x.required=false;x.disabled=true;var p=x.closest('p');if(p){p.style.display='none';}});
});})();</script>
	<?php
} );

function hdi_fehler( $fehler ) {
	if ( ! hdi_von_immo() || ! is_wp_error( $fehler ) ) { return $fehler; }
	$rest = new WP_Error();
	foreach ( $fehler->get_error_codes() as $code ) {
		foreach ( $fehler->get_error_messages( $code ) as $text ) {
			if ( ! preg_match( '/Firma|Produktion|Funktion/u', $text ) ) { $rest->add( $code, $text, $fehler->get_error_data( $code ) ); }
		}
	}
	return $rest;
}
add_filter( 'woocommerce_process_registration_errors', 'hdi_fehler', 9999 );
add_filter( 'woocommerce_registration_errors', 'hdi_fehler', 9999 );

/** Probelauf (Feld „hdi_probe“): prüft das Formular, legt aber nie ein Konto an. */
add_filter( 'woocommerce_registration_errors', function ( $fehler ) {
	if ( isset( $_POST['hdi_probe'] ) && is_wp_error( $fehler ) ) { $fehler->add( 'hdi_probe', 'Probelauf, es wurde kein Konto angelegt.' ); }
	return $fehler;
}, PHP_INT_MAX );

/** Nach Anmeldung oder Registrierung zurück zu HolDirImmo. */
function hdi_zurueck( $ziel ) {
	if ( ! hdi_von_immo() || strpos( (string) $ziel, '/immobilien/' ) !== false ) { return $ziel; }
	return home_url( '/immobilien/meine-objekte/' );
}
add_filter( 'woocommerce_login_redirect', 'hdi_zurueck', 99 );
add_filter( 'woocommerce_registration_redirect', 'hdi_zurueck', 99 );

// ---- Abos anlegen und Preise einstellen ----
if ( ! class_exists( 'OBM_Abos' ) ) { require __DIR__ . '/bereich-abos.php'; }
/** Preis aus „OneBerlin Immobilien“, sonst der zuletzt bekannte. */
function hdi_preis( $t, $sonst ) {
	return function () use ( $t, $sonst ) {
		foreach ( array( 'tarife', 'pakete' ) as $f ) {
			$l = is_callable( array( 'OBI', $f ) ) ? OBI::$f() : array();
			if ( isset( $l[ $t ]['preis'] ) ) { return (float) str_replace( ',', '.', (string) $l[ $t ]['preis'] ); }
		}
		return $sonst;
	};
}
/** Makler-Paket eines Kunden samt laufenden Objekten um Tage verschieben. */
function hdi_verschieben( $uid, $tage ) {
	$ende = (int) get_user_meta( $uid, '_obi_paket_bis', true );
	if ( ! $ende || ! $tage ) { return (bool) $ende; }
	$ende = max( time(), $ende + $tage * DAY_IN_SECONDS );
	update_user_meta( $uid, '_obi_paket_bis', $ende );
	if ( class_exists( 'OBI' ) ) {
		foreach ( get_posts( array( 'post_type' => OBI::CPT, 'author' => $uid, 'post_status' => 'publish', 'posts_per_page' => 200, 'fields' => 'ids', 'meta_key' => '_obi_paket_obj', 'meta_value' => '1' ) ) as $id ) { update_post_meta( $id, '_obi_ablauf', $ende ); }
	}
	return true;
}
OBM_Abos::bereich( 'immo', array(
	'name' => 'HolDirImmo', 'seite' => '/immobilien/tarife/',
	'tarife' => array(
		'plus'    => array( 'name' => 'Plus', 'preis' => hdi_preis( 'plus', 9.90 ), 'n' => 60, 'zeit' => 'tage', 'fuer' => 'privat', 'text' => array( 'Ein Objekt, bis zu 8 Fotos', 'Steht vor Basis-Objekten' ) ),
		'premium' => array( 'name' => 'Premium', 'preis' => hdi_preis( 'premium', 24.90 ), 'n' => 90, 'zeit' => 'tage', 'fuer' => 'privat', 'text' => array( 'Ein Objekt, bis zu 8 Fotos', 'Ganz oben und hervorgehoben' ) ),
		'starter' => array( 'name' => 'Makler Starter', 'preis' => hdi_preis( 'starter', 49 ), 'n' => 30, 'zeit' => 'tage', 'fuer' => 'firma', 'text' => array( 'Bis zu 10 Objekte gleichzeitig', 'Plus-Leistung für alle Objekte' ) ),
		'profi'   => array( 'name' => 'Makler Profi', 'preis' => hdi_preis( 'profi', 149 ), 'n' => 30, 'zeit' => 'tage', 'fuer' => 'firma', 'text' => array( 'Bis zu 50 Objekte gleichzeitig', 'Premium-Leistung für alle Objekte' ) ),
	),
	'leistungen' => array( 'starter' => 'Makler-Paket mit 10 Objekten', 'profi' => 'Makler-Paket mit 50 Objekten' ),
	'anwenden'   => function ( $p, $leistung, $n, $zeit ) { return $leistung && ! OBM_Abos::tage( $n, $zeit ) ? 'Für die automatische Freischaltung braucht das Abo eine Laufzeit.' : ''; },
	// „OneBerlin Immobilien“ schaltet beim Bezahlen 30 Tage frei, der Rest wird hier ergänzt.
	'frei'       => function ( $o, $i, $richtung ) { $tage = (int) $i->get_meta( '_oba_tage' ); return hdi_verschieben( $o->get_customer_id(), $richtung > 0 ? $tage - 30 : -$tage ); },
) );
add_action( 'woocommerce_checkout_create_order_line_item', function ( $zeile, $key, $werte ) {
	$p = wc_get_product( $werte['product_id'] ?? 0 );
	if ( $p && 'immo' === $p->get_meta( '_oba_bereich' ) && $p->get_meta( '_oba_leistung' ) ) {
		$zeile->add_meta_data( '_obi_schluessel', $p->get_meta( '_oba_leistung' ), true );
		$zeile->add_meta_data( '_obi_objekt', 0, true );
	}
}, 30, 3 );
OBM_Abos::warenkorb( 'immo', function ( $item ) { return $item['obi_schluessel'] ?? ''; } );
add_filter( 'do_shortcode_tag', function ( $html, $tag ) {
	if ( ! is_string( $html ) || ! in_array( $tag, array( 'obi_tarife', 'obi_einstellen' ), true ) ) { return $html; }
	foreach ( array( 'plus' => 'Plus', 'premium' => 'Premium', 'starter' => 'Makler Starter', 'profi' => 'Makler Profi' ) as $t => $name ) {
		$x = OBM_Abos::tarif( 'immo', $t );
		if ( $x['eigen'] ) { $html = OBM_Abos::ersetze( $html, '(<strong>)' . $name . '(</strong>\s*<span class="obi-tp">)', $x['name'], $x['preis'] ); }
	}
	return $html;
}, 30, 2 );
