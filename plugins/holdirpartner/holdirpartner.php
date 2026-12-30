<?php
/**
 * Plugin Name: OneBerlinPartner
 * Description: Aussehen und Name des Affiliate-Programms OneBerlinPartner (/partner/, früher AffiNetOne): Kopf mit Logo und Menü, Farben, Weiterleitung der alten Adresse, Ansicht für die Android-App. Konten, Tracking, Provisionen und Abos verwaltet weiter „AffiNetOne Netzwerk“.
 * Version: 1.3.0
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

const HDP_VERSION = '1.3.0';

/** Pfad der aufgerufenen Seite, ohne Fragezeichen-Teil und Schrägstriche am Rand. */
function hdp_pfad() {
	return trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' );
}
function hdp_seiten() {
	return array( 'partner' => 'Affiliate-Programm', 'partner-werden' => 'Händler werden', 'publisher-werden' => 'Publisher werden', 'partner-bereich' => 'Händlerbereich', 'publisher-bereich' => 'Publisherbereich' );
}
function hdp_ist_netzwerk() { return isset( hdp_seiten()[ hdp_pfad() ] ); }

/** Die alte Adresse leitet weiter, sobald es die neue Seite gibt. Angaben hinter dem Fragezeichen bleiben erhalten. */
add_action( 'template_redirect', function () {
	if ( 'affinetone' !== hdp_pfad() || ! empty( $_POST ) || is_preview() ) { return; }
	$seite = get_page_by_path( 'partner' );
	if ( ! $seite || 'publish' !== $seite->post_status ) { return; }
	$rest = isset( $_SERVER['QUERY_STRING'] ) ? (string) wp_unslash( $_SERVER['QUERY_STRING'] ) : '';
	wp_safe_redirect( home_url( '/partner/' ) . ( '' !== $rest ? '?' . $rest : '' ), 301, 'HolDirPartner' );
	exit;
}, 1 );

/**
 * Neuer Name und neue Adresse im fertigen HTML. Code zum Kopieren (Tracking-Tags, Banner), Skripte
 * und Eingabefelder bleiben unberührt, damit bei Händlern und Publishern nichts kaputtgeht.
 */
function hdp_neu( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'affinetone' ) ) { return $html; }
	$teile = preg_split( '#(<(script|style|textarea|pre|code)\b[^>]*>.*?</\2>|<input\b[^>]*>)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_OFFSET_CAPTURE );
	if ( ! $teile ) { return $html; }
	$neu = '';
	$bis = 0;
	foreach ( $teile as $t ) {
		if ( $t[1] < $bis ) { continue; } // nur der Name des Elements
		$bis   = $t[1] + strlen( $t[0] );
		$fest  = preg_match( '#^<(script|style|textarea|pre|code|input)\b#i', $t[0] );
		$neu  .= $fest ? $t[0] : hdp_name( preg_replace( '#(href=["\'](?:https?://(?:www\.)?oneberlinmedia\.de)?/)affinetone(?=[/"\'?\#])#', '$1partner', $t[0] ) );
	}
	return $neu;
}
function hdp_name( $text ) { return is_string( $text ) ? str_replace( 'AffiNetOne', 'OneBerlinPartner', $text ) : $text; }

add_filter( 'do_shortcode_tag', function ( $html, $tag ) {
	return preg_match( '/^oneberlin_(partner|publisher)_/', $tag ) ? hdp_neu( $html ) : $html;
}, 20, 2 );
add_filter( 'the_content', 'hdp_neu', 100 );
add_filter( 'render_block_core/template-part', 'hdp_neu', 30 );

/** Händler-Abos im Shop, im Warenkorb und in Bestellungen. Der gespeicherte Produktname bleibt, damit das Netzwerk sie weiter erkennt. */
add_filter( 'the_title', 'hdp_name', 99 );
add_filter( 'woocommerce_product_get_name', 'hdp_name', 99 );
add_filter( 'woocommerce_order_item_get_name', 'hdp_name', 99 );
add_filter( 'pre_get_document_title', 'hdp_name', 999 );
add_filter( 'document_title', 'hdp_name', 999 );

/** E-Mails des Netzwerks tragen den neuen Namen. */
add_filter( 'wp_mail', function ( $mail ) {
	foreach ( array( 'subject', 'message' ) as $teil ) {
		if ( isset( $mail[ $teil ] ) ) { $mail[ $teil ] = hdp_name( $mail[ $teil ] ); }
	}
	return $mail;
} );
add_filter( 'wp_mail_from_name', 'hdp_name', 99 );

/** Menü in der WordPress-Verwaltung. */
add_action( 'admin_menu', function () {
	global $menu, $submenu;
	foreach ( (array) $menu as $i => $m ) { if ( isset( $m[0] ) ) { $menu[ $i ][0] = hdp_name( $m[0] ); } }
	foreach ( (array) $submenu as $o => $liste ) { foreach ( $liste as $i => $m ) { if ( isset( $m[0] ) ) { $submenu[ $o ][ $i ][0] = hdp_name( $m[0] ); } } }
}, 9999 );

add_action( 'wp_enqueue_scripts', function () {
	if ( hdp_ist_netzwerk() ) { wp_enqueue_style( 'holdirpartner', plugins_url( 'partner.css', __FILE__ ), array(), HDP_VERSION ); }
}, 99 );
add_filter( 'body_class', function ( $k ) {
	if ( hdp_ist_netzwerk() ) { $k[] = 'hdp-seite'; }
	return $k;
} );

/*
 * Ansicht in der App: Kopf und Fuß der Webseite ausblenden. Das entscheidet der Browser,
 * weil der Zwischenspeicher der Webseite allen Besuchern dieselbe Seite liefert.
 */
add_action( 'wp_head', function () {
	?>
<script>if(/HolDirPartnerApp/.test(navigator.userAgent))document.documentElement.classList.add('hdp-app');</script>
<style>.hdp-app header.wp-block-template-part,.hdp-app footer.wp-block-template-part,.hdp-app .hdp-bar,.hdp-app .hdp-nur-web,.hdp-app .woocommerce-store-notice,.hdp-app .wordads-tag,.hdp-app .onx-slot,.hdp-app .onx-overlay,.hdp-app .sharedaddy,.hdp-app .oneradio-bar,.hdp-app #oneradio-bar{display:none!important}.hdp-app body{padding-bottom:0!important}</style>
	<?php
}, 1 );

/** Logo auch im Browser-Tab und in der Vorschau beim Teilen, nur auf den Seiten des Netzwerks. */
add_filter( 'get_site_icon_url', function ( $url ) { return ! is_admin() && hdp_ist_netzwerk() ? plugins_url( 'symbol.webp', __FILE__ ) : $url; }, 99 );
add_filter( 'jetpack_open_graph_tags', function ( $t ) {
	if ( ! hdp_ist_netzwerk() ) { return $t; }
	unset( $t['og:image:secure_url'] );
	return array_merge( $t, array( 'og:image' => plugins_url( 'symbol.webp', __FILE__ ), 'og:image:width' => 512, 'og:image:height' => 512, 'og:image:alt' => 'OneBerlinPartner' ) );
}, 99 );

function hdp_kopf() {
	$menue = '';
	foreach ( hdp_seiten() as $ziel => $name ) {
		$menue .= '<a href="' . esc_url( home_url( '/' . $ziel . '/' ) ) . '"' . ( hdp_pfad() === $ziel ? ' aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</a>';
	}
	return '<div class="hdp-bar"><div class="hdp-w"><a class="hdp-logo" href="' . esc_url( home_url( '/partner/' ) ) . '"><img src="' . esc_url( plugins_url( 'logo.webp', __FILE__ ) . '?v=' . HDP_VERSION ) . '" alt="" width="64" height="64">OneBerlinPartner</a><nav aria-label="Affiliate-Programm">' . $menue . '</nav></div></div>';
}

/** Direkt unter dem Kopf der Webseite einsetzen, auf jeder Seite des Netzwerks gleich. */
add_filter( 'render_block_core/template-part', function ( $html, $block ) {
	static $fertig = false;
	if ( $fertig || is_admin() || 'header' !== ( $block['attrs']['slug'] ?? '' ) || ! hdp_ist_netzwerk() ) { return $html; }
	$fertig = true;
	return $html . hdp_kopf();
}, 40, 2 );

/** Texte der Übersicht in einfachen Worten. Findet sich ein alter Text nicht mehr, bleibt alles, wie es ist. */
add_filter( 'do_shortcode_tag', function ( $html, $tag ) {
	if ( 'oneberlin_partner_portal' !== $tag || ! is_string( $html ) || false === strpos( $html, 'ano-landing' ) ) { return $html; }
	return strtr( $html, array(
		'<h1>Das Partnernetzwerk für Händler und Publisher</h1>' => '<h1>Affiliate-Programm</h1>',
		'Händler erreichen neue Kunden über Webseiten, Blogs und Portale. Publisher verdienen Provision mit Produkten, die zu ihren Inhalten passen. Eigenes Tracking, klare Regeln, keine Netzwerkgebühr auf Provisionen.' => 'Händler stellen ihre Produkte ein. Publisher bewerben sie auf ihren Webseiten und Blogs und bekommen für jeden bestätigten Verkauf Provision.',
		'<li>Eigenes Klick- und Sales-Tracking</li>' => '<li>Klicks und Verkäufe werden gezählt</li>',
		'<li>Deeplinks, Banner und Produkt-Feeds</li>' => '<li>Für Publisher kostenlos</li>',
		'<h2>Zwei Seiten, ein Netzwerk</h2>' => '<h2>Für Händler und Publisher</h2>',
		'Händler bauen den Conversion-Tag ein und laden' => 'Händler bauen unseren Zählcode in ihren Shop ein und laden',
		'Publisher setzen Tracking-Links, Banner und Produkt-Feeds auf ihren Seiten ein.' => 'Publisher setzen Links und Banner auf ihren Seiten ein.',
		'<section class="ano-cta">' => '<section class="ano-section hdp-nur-web"><h2>Du willst ein Banner oder einen Radiospot buchen?</h2><p class="ano-section__lead">Das ist unabhängig vom Affiliate-Programm. Unternehmen können gegen Bezahlung auf unserer Webseite, im Radio und in unseren Apps werben.</p><a class="ano-btn ano-btn--ghost" href="' . esc_url( home_url( '/werben/' ) ) . '">Werbung buchen</a></section><section class="ano-cta">',
	) );
}, 25, 2 );

// ---- Abos anlegen und Preise einstellen ----
// Nur auf der Testkopie: Auf der echten Webseite wird bereich-abos.php nicht mit ausgeliefert.
if ( ! is_readable( __DIR__ . '/bereich-abos.php' ) ) { return; }
if ( ! class_exists( 'OBM_Abos' ) ) { require __DIR__ . '/bereich-abos.php'; }
/** Vorhandenes Produkt des Netzwerks: Stufe und Laufzeit. */
function hdp_slug( $stufe, $jahr ) { return 'oneberlin-partner-' . $stufe . ( $jahr ? '-12-monate-2' : '-1-monat-2' ); }
function hdp_feste_abos() {
	$l = array();
	foreach ( array( 'basis' => '200 Produkte, 1 Banner', 'plus' => '5.000 Produkte, 5 Banner', 'pro' => 'Unbegrenzt viele Produkte, 20 Banner' ) as $s => $text ) {
		foreach ( array( 1, 12 ) as $n ) { $l[ hdp_slug( $s, 12 === $n ) ] = array( $n, 'monate', 'firma', array( $text, 'Tracking, Deeplinks und Berichte' ) ); }
	}
	return $l;
}
OBM_Abos::bereich( 'partner', array(
	'name' => 'OneBerlinPartner', 'seite' => '/partner/', 'name_fest' => true, 'fest' => hdp_feste_abos(),
	'leistungen' => array( 'basis' => 'Händler Basis (200 Produkte)', 'plus' => 'Händler Plus (5.000 Produkte)', 'pro' => 'Händler Pro (unbegrenzt)' ),
	'anwenden'   => function ( $p, $leistung, $n, $zeit ) { return $leistung && ! in_array( $zeit, array( 'monate', 'jahre' ), true ) ? 'Das Partnernetzwerk rechnet in Monaten. Wähle als Laufzeit Monate oder Jahre.' : ''; },
	// Das Netzwerk verlängert nur über seine eigenen Produkte. Deshalb eine innere Bestellung für 0 €.
	'frei'       => function ( $o, $i, $richtung ) {
		if ( $richtung < 0 ) {
			$c = wc_get_order( (int) $i->get_meta( '_oba_innen' ) );
			if ( $c ) { $c->update_status( 'refunded', 'Hauptbestellung zurückgenommen.' ); }
			return false; // Ob das Netzwerk dabei die Laufzeit kürzt, ist nicht sicher: lieber von Hand prüfen.
		}
		$monate = (int) $i->get_meta( '_oba_n' ) * ( 'jahre' === $i->get_meta( '_oba_zeit' ) ? 12 : 1 );
		$c = wc_create_order( array( 'customer_id' => $o->get_customer_id(), 'created_via' => 'holdirpartner' ) );
		foreach ( array( 12 => intdiv( $monate, 12 ), 1 => $monate % 12 ) as $n => $menge ) {
			if ( ! $menge ) { continue; }
			$q = get_posts( array( 'post_type' => 'product', 'name' => hdp_slug( $i->get_meta( '_oba_leistung' ), 12 === $n ), 'post_status' => array( 'publish', 'draft' ), 'numberposts' => 1, 'fields' => 'ids' ) );
			if ( ! $q ) { $c->delete( true ); return false; }
			// Eine Zeile je Zeitraum, falls das Netzwerk die Menge nicht beachtet.
			for ( $m = 0; $m < $menge; $m++ ) { $c->add_product( wc_get_product( $q[0] ), 1, array( 'subtotal' => 0, 'total' => 0 ) ); }
		}
		$c->set_address( $o->get_address( 'billing' ), 'billing' );
		$c->update_meta_data( '_oba_haupt', $o->get_id() );
		$c->calculate_totals();
		$c->save();
		$i->update_meta_data( '_oba_innen', $c->get_id() );
		$i->save();
		$c->update_status( 'completed', 'Gehört zur Bestellung ' . $o->get_order_number() . '.' );
		return true;
	},
) );
// Zur inneren 0-€-Bestellung bekommt niemand eine zweite E-Mail.
foreach ( array( 'customer_completed_order', 'customer_refunded_order', 'new_order' ) as $m ) {
	add_filter( 'woocommerce_email_enabled_' . $m, function ( $an, $o ) { return $an && ! ( $o instanceof WC_Order && $o->get_meta( '_oba_haupt' ) ); }, 10, 2 );
}
/** Die Karten auf der Partnerseite zeigen den eingestellten Monatspreis. */
add_filter( 'do_shortcode_tag', function ( $html, $tag ) {
	if ( ! is_string( $html ) || strpos( $tag, 'oneberlin_partner_' ) !== 0 || strpos( $html, 'ano-price__amount' ) === false ) { return $html; }
	foreach ( OBM_Abos::abos( 'partner' ) as $a ) {
		foreach ( array( 'basis' => 'Basis', 'plus' => 'Plus', 'pro' => 'Pro' ) as $s => $name ) {
			if ( ! $a['fest'] || 1 !== $a['n'] || null === $a['preis'] || get_post_field( 'post_name', $a['id'] ) !== hdp_slug( $s, false ) ) { continue; }
			$html = OBM_Abos::ersetze( $html, '(<h3>)' . $name . '(</h3>\s*<p class="ano-price__amount"><strong>)', get_post_meta( $a['id'], '_oba_name', true ) ?: $name, $a['preis'], true );
		}
	}
	return $html;
}, 30, 2 );
