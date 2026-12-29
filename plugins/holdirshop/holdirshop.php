<?php
/**
 * Plugin Name: HolDirShop
 * Description: Aussehen und Name des Shops HolDirShop (/shop/): Kopf mit Logo und Menü auf allen Shopseiten, Startbereich, Ansicht für die Android-App. Produkte, Warenkorb und Bezahlung verwaltet weiter WooCommerce.
 * Version: 1.3.0
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

const HDS_VERSION = '1.3.0';

function hds_ist_liste() {
	return function_exists( 'is_shop' ) && is_shop() && ! is_search() && ! is_paged();
}
function hds_ist_shop() {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_product() );
}

add_action( 'wp_enqueue_scripts', function () {
	if ( hds_ist_shop() ) {
		wp_enqueue_style( 'holdirshop', plugins_url( 'shop.css', __FILE__ ), array(), HDS_VERSION );
	}
}, 99 );
add_filter( 'body_class', function ( $k ) {
	if ( hds_ist_shop() ) { $k[] = 'hds-seite'; }
	return $k;
} );

/*
 * Ansicht in der App: Kopf und Fuß der Webseite ausblenden. Das entscheidet der Browser,
 * weil der Zwischenspeicher der Webseite allen Besuchern dieselbe Seite liefert.
 */
add_action( 'wp_head', function () {
	?>
<script>if(/HolDirShopApp/.test(navigator.userAgent))document.documentElement.classList.add('hds-app');</script>
<style>.hds-app header.wp-block-template-part,.hds-app footer.wp-block-template-part,.hds-app .hds-bar,.hds-app .hds-nur-web,.hds-app .woocommerce-store-notice,.hds-app .wordads-tag,.hds-app .onx-slot,.hds-app .onx-overlay,.hds-app .oneradio-bar,.hds-app #oneradio-bar{display:none!important}.hds-app body{padding-bottom:0!important}</style>
	<?php
}, 1 );

/** Programme gibt es bei HolDirSoftware, nicht im Shop. Die alte Kategorie führt dorthin und fehlt in den Listen. */
add_action( 'template_redirect', function () {
	if ( function_exists( 'is_product_category' ) && is_product_category( 'software' ) ) { wp_safe_redirect( home_url( '/software/' ) ); exit; }
} );
add_filter( 'get_terms', function ( $terms, $tax ) {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! is_array( $terms ) || ! in_array( 'product_cat', (array) $tax, true ) || ! did_action( 'wp' ) || ! hds_ist_shop() ) { return $terms; }
	return array_values( array_filter( $terms, function ( $t ) { return ! ( $t instanceof WP_Term ) || 'software' !== $t->slug; } ) );
}, 10, 2 );

/** Ist die Adresse die gerade geöffnete Kategorie (oder deren Oberkategorie)? */
function hds_in_kategorie( $slug ) {
	$ziel = get_term_by( 'slug', $slug, 'product_cat' );
	if ( ! $ziel ) { return false; }
	if ( is_product() ) { return has_term( array_merge( array( $ziel->term_id ), (array) get_term_children( $ziel->term_id, 'product_cat' ) ), 'product_cat', get_queried_object_id() ); }
	$hier = get_queried_object();
	return is_product_category() && $hier instanceof WP_Term && ( $hier->term_id === $ziel->term_id || term_is_ancestor_of( $ziel->term_id, $hier->term_id, 'product_cat' ) );
}

/** Kopfzeile mit Logo und Menü. Kategorien ohne Produkte erscheinen nicht. */
function hds_kopf() {
	$menue = '<a href="' . esc_url( home_url( '/shop/' ) ) . '"' . ( is_shop() && ! is_search() ? ' aria-current="page"' : '' ) . '>Alles</a>';
	foreach ( array( 'buecher' => 'Bücher', 't-shirt' => 'T-Shirts' ) as $slug => $name ) {
		$t = get_term_by( 'slug', $slug, 'product_cat' );
		$l = $t ? get_term_link( $t ) : '';
		if ( ! $l || is_wp_error( $l ) ) { continue; }
		$menue .= '<a href="' . esc_url( $l ) . '"' . ( hds_in_kategorie( $slug ) ? ' aria-current="page"' : '' ) . '>' . esc_html( $name ) . '</a>';
	}
	$menue .= '<a href="' . esc_url( home_url( '/abos/' ) ) . '">Abos</a>';
	$menue .= '<a class="hds-nur-web" href="' . esc_url( home_url( '/shop/' ) ) . '#app">App</a>';
	return '<div class="hds hds-bar"><div class="hds-w"><a class="hds-logo" href="' . esc_url( home_url( '/shop/' ) ) . '"><img src="' . esc_url( plugins_url( 'logo.png', __FILE__ ) ) . '" alt="HolDirShop" width="190" height="40"></a><nav aria-label="HolDirShop">' . $menue . '</nav></div></div>';
}

/** Roter Startbereich mit Suche und den neuesten Produkten. */
function hds_start() {
	$bilder = '';
	$n      = 0;
	foreach ( wc_get_products( array( 'status' => 'publish', 'visibility' => 'catalog', 'limit' => 8, 'orderby' => 'date', 'order' => 'DESC' ) ) as $p ) {
		$b = $p->get_image_id() ? wp_get_attachment_image( $p->get_image_id(), 'medium_large', false, array( 'alt' => '', 'loading' => 'eager' ) ) : '';
		if ( ! $b ) { continue; }
		$bilder .= '<a href="' . esc_url( $p->get_permalink() ) . '" aria-label="' . esc_attr( $p->get_name() ) . '">' . $b . '</a>';
		if ( ++$n >= 3 ) { break; }
	}
	return '<div class="hds hds-hero"><div class="hds-w"><div><h1>Bücher und Shirts aus Berlin</h1><p>Alles von OneBerlinMedia in einem Shop.</p>'
		. '<form class="hds-find" action="' . esc_url( home_url( '/' ) ) . '" method="get" role="search"><input type="search" name="s" placeholder="Was suchst du?" aria-label="Im Shop suchen" required><input type="hidden" name="post_type" value="product"><button class="hds-btn dunkel" type="submit">Suchen</button></form>'
		. '<a class="hds-btn" href="' . esc_url( home_url( '/abos/' ) ) . '">Abos ansehen</a></div>'
		. ( $bilder ? '<div class="hds-stapel">' . $bilder . '</div>' : '' ) . '</div></div>';
}

/** Hinweis, wenn die Shopsuche nichts findet. */
function hds_leer() {
	global $wp_query;
	if ( ! is_search() || $wp_query->post_count > 0 ) { return ''; }
	return '<div class="hds hds-leer"><div class="hds-w"><p><b>Dazu haben wir nichts gefunden.</b></p><p>Versuch es mit einem anderen Wort oder sieh dir <a href="' . esc_url( home_url( '/shop/' ) ) . '">alle Produkte</a> an.</p></div></div>';
}

/** Direkt unter dem Kopf der Webseite einsetzen, auf jeder Shopseite gleich. */
add_filter( 'render_block_core/template-part', function ( $html, $block ) {
	static $fertig = false;
	if ( $fertig || is_admin() || 'header' !== ( $block['attrs']['slug'] ?? '' ) || ! hds_ist_shop() ) { return $html; }
	$fertig = true;
	return $html . hds_kopf() . ( hds_ist_liste() ? hds_start() : hds_leer() );
}, 20, 2 );

/** Hinweis auf die Android-App, auf der Shop-Startseite direkt über dem Fuß der Webseite. */
add_filter( 'render_block_core/template-part', function ( $html, $block ) {
	static $fertig = false;
	if ( $fertig || is_admin() || 'footer' !== ( $block['attrs']['slug'] ?? '' ) || ! hds_ist_shop() || ! hds_ist_liste() ) { return $html; }
	$fertig = true;
	return '<div class="hds hds-appband hds-nur-web" id="app"><div class="hds-w"><div><h2>HolDirShop als App</h2><p>Bücher, Shirts und Abos auf deinem Android-Handy. Updates kommen automatisch.</p></div>'
		. '<div><a class="hds-btn dunkel" href="https://raw.githubusercontent.com/mbverlagberlin-afk/eigener-app-store-auf-webseite/main/shop/update/HolDirShop.apk" rel="nofollow">App herunterladen</a><small>Kostenlos, ab Android 8. Auch bei <a href="' . esc_url( home_url( '/app-store/#holdirshop' ) ) . '">HolDirApps</a>.</small></div></div></div>' . $html;
}, 20, 2 );

/*
 * Preise immer in Euro, im Browser und in der App. WooPayments schätzt sonst das Land
 * des Besuchers und rechnet die Preise um.
 */
add_filter( 'pre_option_wcpay_multi_currency_enable_auto_currency', function () { return 'no'; } );
add_filter( 'wcpay_multi_currency_override_selected_currency', function () { return 'EUR'; }, 99 );

// ---- Abos anlegen und Preise einstellen ----
if ( ! class_exists( 'OBM_Abos' ) ) { require __DIR__ . '/bereich-abos.php'; }
OBM_Abos::bereich( 'shop', array( 'name' => 'HolDirShop', 'seite' => '/shop/' ) );
