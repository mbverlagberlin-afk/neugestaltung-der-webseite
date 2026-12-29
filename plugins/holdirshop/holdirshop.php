<?php
/**
 * Plugin Name: HolDirShop
 * Description: Aussehen und Name des Shops HolDirShop (/shop/): Kopf mit Logo und Menü auf allen Shopseiten, Startbereich, Ansicht für die Android-App. Produkte, Warenkorb und Bezahlung verwaltet weiter WooCommerce.
 * Version: 1.4.1
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

const HDS_VERSION = '1.4.1';

function hds_ist_liste() {
	return function_exists( 'is_shop' ) && is_shop() && ! is_search() && ! is_paged();
}
function hds_ist_shop() {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_product() );
}

/** Warenkorb und Kasse bekommen nur die Farben, der Aufbau bleibt von WooCommerce. */
function hds_ist_kasse() { return function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ); }

add_action( 'wp_enqueue_scripts', function () {
	if ( hds_ist_shop() || hds_ist_kasse() ) {
		wp_enqueue_style( 'holdirshop', plugins_url( 'shop.css', __FILE__ ), array(), HDS_VERSION );
	}
}, 99 );
add_filter( 'body_class', function ( $k ) {
	if ( hds_ist_shop() ) { $k[] = 'hds-seite'; }
	if ( hds_ist_kasse() ) { $k[] = 'hds-kasse'; }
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

/** Oberste Kategorien mit sichtbaren Produkten. Neue Kategorien, zum Beispiel von Printful, kommen von selbst dazu. */
function hds_kategorien() {
	// Diese Bereiche haben eigene Seiten und gehören nicht in den Shop.
	$eigene = array( 'software', 'werbung-buchen', 'drehbuecher', 'streaming-premium', 'uncategorized', 'unkategorisiert', 'allgemein' );
	$liste  = array();
	$alle   = get_terms( array( 'taxonomy' => 'product_cat', 'parent' => 0, 'hide_empty' => true ) );
	foreach ( is_array( $alle ) ? $alle : array() as $t ) {
		if ( in_array( $t->slug, $eigene, true ) || (int) get_option( 'default_product_cat' ) === (int) $t->term_id ) { continue; }
		if ( wc_get_products( array( 'status' => 'publish', 'visibility' => 'catalog', 'category' => array( $t->slug ), 'limit' => 1, 'return' => 'ids' ) ) ) { $liste[] = $t; }
	}
	return $liste;
}

/** Kopf aller Shopseiten: auf der Shopseite groß mit Suche, sonst nur die Leiste mit den Kategorien. */
function hds_kopf() {
	$menue = '<a href="' . esc_url( home_url( '/shop/' ) ) . '"' . ( is_shop() && ! is_search() ? ' aria-current="page"' : '' ) . '>Alles</a>';
	foreach ( hds_kategorien() as $t ) {
		$l = get_term_link( $t );
		if ( is_wp_error( $l ) ) { continue; }
		$menue .= '<a href="' . esc_url( $l ) . '"' . ( hds_in_kategorie( $t->slug ) ? ' aria-current="page"' : '' ) . '>' . esc_html( 't-shirt' === $t->slug ? 'T-Shirts' : $t->name ) . '</a>';
	}
	$gross = hds_ist_liste() ? '<div class="hds-w hds-oben"><div><h1>Shop</h1><p>Bücher, Shirts und mehr von OneBerlinMedia.</p></div><form class="hds-find" action="' . esc_url( home_url( '/' ) ) . '" method="get" role="search"><input type="search" name="s" placeholder="Buch oder Shirt suchen" aria-label="Im Shop suchen" required><input type="hidden" name="post_type" value="product"><button class="hds-btn" type="submit">Suchen</button></form></div>' : '';
	return '<div class="hds hds-bar">' . $gross . '<nav class="hds-w" aria-label="Kategorien im Shop">' . $menue . '</nav></div>';
}

/** Produktseite: im Kaufbereich nur der erste Absatz, der ganze Text steht darunter in der Beschreibung. */
add_filter( 'render_block_woocommerce/product-summary', function ( $html ) {
	if ( ! hds_ist_shop() || ! is_product() ) { return $html; }
	// Nur den Text selbst kürzen: Bei Büchern stehen Autor und Format im selben Block davor.
	return preg_replace_callback( '#(<div class="wc-block-components-product-summary[^>]*>)(.*?)(</div>)#s', function ( $m ) {
		if ( substr_count( $m[2], '<p' ) < 2 ) { return $m[0]; }
		return $m[1] . substr( $m[2], 0, strpos( $m[2], '</p>' ) + 4 ) . '<p><a class="hds-mehr" href="#tab-title-description">Alle Angaben zum Produkt</a></p>' . $m[3];
	}, $html, 1 );
}, 20 );
add_filter( 'render_block_woocommerce/add-to-cart-form', function ( $html ) { return preg_replace( '#Size Guide\s*</a>#', 'Größentabelle</a>', $html ); }, 20 );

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
	return $html . hds_kopf() . hds_leer();
}, 20, 2 );

/** Hinweis auf die Android-App, auf der Shop-Startseite direkt über dem Fuß der Webseite. */
add_filter( 'render_block_core/template-part', function ( $html, $block ) {
	static $fertig = false;
	if ( $fertig || is_admin() || 'footer' !== ( $block['attrs']['slug'] ?? '' ) || ! hds_ist_shop() ) { return $html; }
	$fertig = true;
	// Das Werbebanner steht sonst ganz oben über dem Logo. Es rückt unter die Produkte, bevor es geladen wird.
	$html = '<script>(function(s){var a=document.getElementById("zhk-ad");if(a){s.parentNode.insertBefore(a,s);}})(document.currentScript);</script>' . ( hds_ist_liste() ? hds_appband() : '' ) . $html;
	return $html;
}, 20, 2 );
function hds_appband() {
	return '<div class="hds hds-appband hds-nur-web" id="app"><div class="hds-w"><div><h2>Der Shop als App</h2><p>Bücher und Shirts auf deinem Android-Handy. Updates kommen automatisch.</p></div>'
		. '<div><a class="hds-btn" href="https://raw.githubusercontent.com/mbverlagberlin-afk/eigener-app-store-auf-webseite/main/shop/update/HolDirShop.apk" rel="nofollow">App herunterladen</a><small>Kostenlos, ab Android 8. Auch bei <a href="' . esc_url( home_url( '/app-store/#holdirshop' ) ) . '">OneBerlinApps</a>.</small></div></div></div>';
}

/*
 * Preise immer in Euro, im Browser und in der App. WooPayments schätzt sonst das Land
 * des Besuchers und rechnet die Preise um.
 */
add_filter( 'pre_option_wcpay_multi_currency_enable_auto_currency', function () { return 'no'; } );
add_filter( 'wcpay_multi_currency_override_selected_currency', function () { return 'EUR'; }, 99 );

// ---- Abos anlegen und Preise einstellen ----
// Nur auf der Testkopie: Auf der echten Webseite wird bereich-abos.php nicht mit ausgeliefert.
if ( is_readable( __DIR__ . '/bereich-abos.php' ) ) {
	if ( ! class_exists( 'OBM_Abos' ) ) { require __DIR__ . '/bereich-abos.php'; }
	OBM_Abos::bereich( 'shop', array( 'name' => 'HolDirShop', 'seite' => '/shop/' ) );
}
