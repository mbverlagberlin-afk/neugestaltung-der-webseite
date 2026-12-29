<?php
/**
 * Plugin Name: HolDirMedien
 * Description: Bücher, Musik und Film auf einer gemeinsamen Seite (/medien/). Führt OneBerlin Verlag, OneBerlin Records und OneBerlin Pictures zusammen. Neue Filme mit Starttermin werden im Menü „Filme“ eingetragen. Shortcode: [holdirmedien] oder [holdirmedien bereich="buecher|musik|film"].
 * Version: 1.4.0
 * Author: OneBerlin Media
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

const HDM_VERSION = '1.4.0';

function hdm_bereiche() { return array( 'buecher' => 'Bücher', 'musik' => 'Musik', 'film' => 'Film' ); }
function hdm_pfad() {
	return (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
}
function hdm_adresse( $bereich = '' ) { return home_url( '/medien/' . ( $bereich ? $bereich . '/' : '' ) ); }
function hdm_ist_medien() { return (bool) preg_match( '#^/medien(/(buecher|musik|film))?/?$#', hdm_pfad() ); }
function hdm_klar( $t ) { return trim( html_entity_decode( wp_strip_all_tags( (string) $t ), ENT_QUOTES, 'UTF-8' ) ); }

// ---- Inhalte ----

/** Bücher aus dem Bookmundo-Plugin, ergänzt um Titel, die noch nicht im Shop stehen. */
function hdm_buecher() {
	static $liste = null;
	if ( null !== $liste ) { return $liste; }
	$liste = array();
	if ( shortcode_exists( 'oneberlin_verlag_buecher' ) ) {
		foreach ( array( 'buch', 'ebook' ) as $typ ) {
			$genre = '';
			preg_match_all( '#<p class="vl-genre">(.*?)</p>|<article class="vk">(.*?)</article>#s', do_shortcode( '[oneberlin_verlag_buecher typ="' . $typ . '" titel="x"]' ), $m, PREG_SET_ORDER );
			foreach ( $m as $x ) {
				if ( empty( $x[2] ) ) { $genre = hdm_klar( $x[1] ); continue; }
				$hol = function ( $muster ) use ( $x ) { return preg_match( $muster, $x[2], $y ) ? hdm_klar( $y[1] ) : ''; };
				$titel = $hol( '#<h3[^>]*>(.*?)</h3>#s' );
				if ( '' === $titel ) { continue; }
				$liste[] = array( 'titel' => $titel, 'autor' => $hol( '#<p class="au">(.*?)</p>#s' ), 'art' => $hol( '#<small>(.*?)</small>#s' ), 'typ' => $typ, 'genre' => $genre,
					'bild' => $hol( '#<img\b[^>]*\ssrc="([^"]+)"#' ), 'kaufen' => $hol( '#<a\b[^>]*\shref="([^"]+)"#' ) );
			}
		}
	}
	$da = array_column( $liste, 'titel' );
	foreach ( apply_filters( 'hdm_weitere_buecher', array( array( 'titel' => 'Tilli Tannenzweig und der Graue Groll', 'autor' => 'Rosa Wendelstein', 'art' => 'Taschenbuch', 'typ' => 'buch', 'genre' => 'Fantasy',
		'bild' => content_url( '/uploads/2026/12/tilli-tannenzweig-cover.jpg' ), 'kaufen' => 'https://publishde.bookmundo.com/books/22083550', 'preis' => 15.99, 'seiten' => '346', 'sprache' => 'Deutsch',
		'text' => 'Ein geheimnisvoller Wald, eine mutige Wetterhexe und ein Kobold mit einer außergewöhnlichen Gabe: Als der Graue Groll den Knorzelwald bedroht, beginnt ein magisches Abenteuer voller Freundschaft, Mut und Hoffnung.' ) ) ) as $b ) {
		if ( ! in_array( $b['titel'], $da, true ) ) { $liste[] = $b; }
	}
	foreach ( $liste as &$b ) {
		$b += array( 'id' => 0, 'zeit' => 0, 'text' => '', 'mehr' => '', 'preis' => 0, 'seiten' => '', 'sprache' => '', 'datum' => '', 'format' => '', 'lang' => '', 'probe' => '' );
		$p  = post_type_exists( 'product' ) ? get_posts( array( 'post_type' => 'product', 'title' => $b['titel'], 'post_status' => 'publish', 'numberposts' => 1 ) ) : array();
		if ( $p ) {
			$b['id']   = $p[0]->ID;
			$b['zeit'] = (int) get_post_time( 'U', true, $p[0] );
			$b['text'] = hdm_klar( strip_shortcodes( str_replace( '<', ' <', mb_strlen( $p[0]->post_excerpt ) > 120 ? $p[0]->post_excerpt : $p[0]->post_content ) ) );
			$b['text'] = preg_replace( '#\s+#u', ' ', $b['text'] ? $b['text'] : hdm_klar( $p[0]->post_excerpt ) );
			$b['mehr'] = get_permalink( $p[0] );
			$b['lang'] = hdm_absaetze( $p[0]->post_content );
			$b['probe'] = (string) get_post_meta( $p[0]->ID, 'hdm_leseprobe', true );
			$w = function_exists( 'wc_get_product' ) ? wc_get_product( $p[0]->ID ) : null;
			if ( $w ) {
				$b['preis'] = (float) $w->get_price();
				foreach ( array( 'seiten' => 'seiten', 'sprache' => 'sprache', 'datum' => 'erscheinungsdatum', 'format' => 'format' ) as $k => $a ) { $b[ $k ] = hdm_klar( $w->get_attribute( $a ) ); }
				$b['datum'] = preg_replace( '#^\p{L}+,\s*#u', '', $b['datum'] );
			}
		}
	}
	unset( $b );
	return $liste;
}

/** Text eines Buchs als Liste von Absätzen, ohne Überschriften-Reste und Formatzeilen. */
function hdm_absaetze( $t ) {
	$t = preg_split( '#</p>|</h\d>|<br\s*/?>|</li>|\n\s*\n#i', strip_shortcodes( (string) $t ) );
	return array_values( array_filter( array_map( 'hdm_klar', $t ), function ( $x ) { return mb_strlen( $x ) > 30; } ) );
}

/** Feld für die Leseprobe beim Produkt im Shop. */
add_action( 'woocommerce_product_options_general_product_data', function () {
	woocommerce_wp_text_input( array( 'id' => 'hdm_leseprobe', 'label' => 'Leseprobe', 'type' => 'url', 'placeholder' => 'https://…', 'description' => 'Link zur PDF-Datei mit der Leseprobe. Auf der Bücherseite erscheint dann der Knopf „Leseprobe lesen“.' ) );
} );
add_action( 'woocommerce_process_product_meta', function ( $id ) {
	if ( isset( $_POST['hdm_leseprobe'] ) && is_string( $_POST['hdm_leseprobe'] ) ) { update_post_meta( $id, 'hdm_leseprobe', esc_url_raw( wp_unslash( $_POST['hdm_leseprobe'] ) ) ); }
} );

/** Gesperrte Lieder bekommen keine Tondatei und führen zu ihrer eigenen Seite. */
function hdm_ton( $t ) { return empty( $t['locked'] ) ? (string) ( $t['src'] ?? '' ) : ''; }

/** Alben, einzelne Titel und Hörbücher aus Klangblick. */
function hdm_musik() {
	static $m = null;
	if ( null !== $m ) { return $m; }
	$m    = array( 'alben' => array(), 'titel' => array(), 'hoerbuecher' => array() );
	$a    = rest_do_request( new WP_REST_Request( 'GET', '/onestream/v1/catalog' ) );
	$daten = $a->is_error() ? array() : json_decode( wp_json_encode( $a->get_data() ), true );
	foreach ( (array) ( $daten['items']['track'] ?? array() ) as $t ) {
		$link = get_permalink( (int) $t['id'] );
		if ( ! $link ) { continue; }
		if ( empty( $t['album'] ) ) {
			$m['titel'][] = array( 'titel' => hdm_klar( $t['title'] ), 'von' => hdm_klar( $t['artist'] ), 'bild' => (string) $t['cover'], 'link' => $link, 'id' => (int) $t['id'], 'ton' => hdm_ton( $t ) );
			continue;
		}
		$k = $t['album'] . '|' . $t['artist'];
		if ( ! isset( $m['alben'][ $k ] ) ) {
			$m['alben'][ $k ] = array( 'id' => (int) $t['id'], 'titel' => hdm_klar( preg_replace( '#\s*\(CD\)$#', '', $t['album'] ) ), 'von' => hdm_klar( $t['artist'] ), 'jahr' => (string) $t['year'], 'bild' => (string) $t['cover'], 'zeit' => 0, 'lieder' => array() );
		}
		$m['alben'][ $k ]['zeit'] = max( $m['alben'][ $k ]['zeit'], (int) $t['date'] );
		$m['alben'][ $k ]['lieder'][] = array( (int) $t['trackno'], hdm_klar( $t['title'] ), $link, (int) $t['id'], hdm_ton( $t ) );
	}
	foreach ( $m['alben'] as &$al ) {
		usort( $al['lieder'], function ( $x, $y ) { return $x[0] - $y[0]; } );
	}
	unset( $al );
	uasort( $m['alben'], function ( $x, $y ) { return $y['zeit'] - $x['zeit']; } );
	foreach ( (array) ( $daten['items']['audiobook'] ?? array() ) as $h ) {
		$m['hoerbuecher'][] = array( 'id' => (int) $h['id'], 'zeit' => (int) $h['date'], 'titel' => hdm_klar( $h['title'] ), 'text' => hdm_klar( $h['text'] ), 'bild' => (string) $h['cover'], 'teile' => count( (array) ( $h['chapters'] ?? array() ) ), 'kapitel' => empty( $h['locked'] ) ? (array) ( $h['chapters'] ?? array() ) : array(), 'link' => get_permalink( (int) $h['id'] ) );
	}
	return $m;
}

/** Eingetragene Filme: zuerst die nächsten Starts, danach die schon angelaufenen. */
function hdm_filme() {
	$heute = wp_date( 'Y-m-d' );
	$liste = array();
	foreach ( get_posts( array( 'post_type' => 'hdm_film', 'post_status' => 'publish', 'numberposts' => 100 ) ) as $p ) {
		$start   = (string) get_post_meta( $p->ID, 'hdm_start', true );
		$liste[] = array( 'id' => $p->ID, 'zeit' => (int) get_post_time( 'U', true, $p ), 'titel' => hdm_klar( get_the_title( $p ) ), 'text' => hdm_klar( $p->post_excerpt ? $p->post_excerpt : $p->post_content ), 'start' => $start,
			'ort' => (string) get_post_meta( $p->ID, 'hdm_ort', true ), 'link' => (string) get_post_meta( $p->ID, 'hdm_link', true ), 'bild' => (string) get_the_post_thumbnail_url( $p, 'large' ), 'kommt' => '' === $start || $start > $heute );
	}
	usort( $liste, function ( $a, $b ) {
		if ( $a['kommt'] !== $b['kommt'] ) { return $a['kommt'] ? -1 : 1; }
		$x = $a['start'] ? $a['start'] : '9999';
		$y = $b['start'] ? $b['start'] : '9999';
		return $a['kommt'] ? strcmp( $x, $y ) : strcmp( $y, $x );
	} );
	return $liste;
}

add_action( 'init', function () {
	register_post_type( 'hdm_film', array(
		'labels' => array( 'name' => 'Filme', 'singular_name' => 'Film', 'add_new' => 'Neuer Film', 'add_new_item' => 'Neuen Film eintragen', 'edit_item' => 'Film bearbeiten', 'featured_image' => 'Filmplakat', 'set_featured_image' => 'Filmplakat wählen', 'not_found' => 'Noch kein Film eingetragen' ),
		'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'menu_icon' => 'dashicons-video-alt2', 'supports' => array( 'title', 'excerpt', 'thumbnail', 'custom-fields' ),
	) );
	foreach ( array( 'hdm_start' => 'hdm_datum', 'hdm_ort' => 'sanitize_text_field', 'hdm_link' => 'esc_url_raw' ) as $k => $rein ) {
		register_post_meta( 'hdm_film', $k, array( 'type' => 'string', 'single' => true, 'show_in_rest' => true, 'sanitize_callback' => $rein, 'auth_callback' => function () { return current_user_can( 'edit_posts' ); } ) );
	}
} );
function hdm_datum( $w ) { return preg_match( '#^(\d{4})-(\d\d)-(\d\d)$#', (string) $w, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $w : ''; }
add_filter( 'use_block_editor_for_post_type', function ( $an, $art ) { return 'hdm_film' === $art ? false : $an; }, 10, 2 );
add_action( 'add_meta_boxes_hdm_film', function () {
	remove_meta_box( 'postcustom', 'hdm_film', 'normal' );
	add_meta_box( 'hdm_film', 'Start und Link', function ( $p ) {
		wp_nonce_field( 'hdm_film', 'hdm_film_nonce' );
		foreach ( array( 'hdm_start' => array( 'Starttermin', 'date', 'Leer lassen, wenn er noch nicht feststeht.' ), 'hdm_ort' => array( 'Wo läuft der Film?', 'text', 'Zum Beispiel: Im Kino, oder der Name des Senders.' ), 'hdm_link' => array( 'Link zum Film', 'url', 'Zum Beispiel zum Trailer, zum Kino oder zur Mediathek.' ) ) as $k => $f ) {
			echo '<p><label for="' . esc_attr( $k ) . '"><strong>' . esc_html( $f[0] ) . '</strong></label><br><input class="widefat" style="max-width:420px" type="' . esc_attr( $f[1] ) . '" id="' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" value="' . esc_attr( get_post_meta( $p->ID, $k, true ) ) . '"><br><span class="description">' . esc_html( $f[2] ) . '</span></p>';
		}
		echo '<p class="description">Der kurze Text zum Film kommt in das Feld „Textauszug“, das Plakat in „Filmplakat“.</p>';
	}, 'hdm_film', 'normal', 'high' );
} );
add_action( 'save_post_hdm_film', function ( $id ) {
	if ( ! isset( $_POST['hdm_film_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['hdm_film_nonce'] ), 'hdm_film' ) || ! current_user_can( 'edit_post', $id ) ) { return; }
	foreach ( array( 'hdm_start', 'hdm_ort', 'hdm_link' ) as $k ) {
		update_post_meta( $id, $k, isset( $_POST[ $k ] ) && is_string( $_POST[ $k ] ) ? wp_unslash( $_POST[ $k ] ) : '' );
	}
} );

// ---- Darstellung ----

function hdm_bild( $adresse, $alt, $sofort = false ) {
	return $adresse ? '<img src="' . esc_url( $adresse ) . '" alt="' . esc_attr( $alt ) . '"' . ( $sofort ? '' : ' loading="lazy"' ) . '>' : '<span class="hdm-ohne" aria-hidden="true"><svg viewBox="0 0 24 24" width="40" height="40" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V6l10-2v12"/><circle cx="6.5" cy="18" r="2.5"/><circle cx="16.5" cy="16" r="2.5"/></svg></span>';
}
function hdm_datumstext( $d ) { return $d ? wp_date( 'j. F Y', strtotime( $d . ' 12:00:00' ) ) : ''; }

function hdm_kopf( $aktiv ) {
	$menue = '<a href="' . esc_url( hdm_adresse() ) . '"' . ( '' === $aktiv ? ' aria-current="page"' : '' ) . '>Alles</a>';
	foreach ( hdm_bereiche() as $k => $n ) {
		$menue .= '<a href="' . esc_url( hdm_adresse( $k ) ) . '"' . ( $k === $aktiv ? ' aria-current="page"' : '' ) . '>' . esc_html( $n ) . '</a>';
	}
	return '<div class="hdm-bar"><div class="hdm-w"><a class="hdm-logo" href="' . esc_url( hdm_adresse() ) . '"><img src="' . esc_url( plugins_url( 'logo.png', __FILE__ ) ) . '" alt="HolDirMedien" width="224" height="42"></a><nav aria-label="Bereiche">' . $menue . '</nav></div></div>';
}
function hdm_h( $titel, $bereich = '', $mehr = '', $id = '' ) {
	return '<div class="hdm-h"' . ( $id ? ' id="' . $id . '"' : '' ) . '><h2>' . esc_html( $titel ) . '</h2>' . ( $bereich ? '<a href="' . esc_url( hdm_adresse( $bereich ) ) . '">' . esc_html( $mehr ) . '</a>' : '' ) . '</div>';
}

function hdm_buchkarten( $buecher ) {
	$html = '<div class="hdm-buecher">';
	foreach ( $buecher as $b ) {
		$ziel  = $b['mehr'] ? $b['mehr'] : $b['kaufen'];
		$html .= '<article class="hdm-b">' . hdm_bild( $b['bild'], 'Cover: ' . $b['titel'] ) . '<h3><a href="' . esc_url( $ziel ) . '"' . ( $b['mehr'] ? '' : ' target="_blank" rel="noopener"' ) . '>' . esc_html( $b['titel'] ) . '</a></h3><p>' . esc_html( $b['autor'] ) . '</p><p class="hdm-g">' . esc_html( implode( ', ', array_filter( array( $b['genre'], $b['art'] ) ) ) ) . '</p>'
			. ( $b['kaufen'] ? '<a class="hdm-kauf" href="' . esc_url( $b['kaufen'] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $b['titel'] . ' bei Bookmundo kaufen' ) . '">Bei Bookmundo kaufen</a>' : '' ) . '</article>';
	}
	return $html . '</div>';
}
function hdm_albenkarten( $alben, $lieder = false ) {
	$html = '<div class="hdm-alben">';
	foreach ( $alben as $a ) {
		$html .= '<article class="hdm-b">' . hdm_bild( $a['bild'], 'Albumcover: ' . $a['titel'] ) . '<h3>' . ( $lieder ? esc_html( $a['titel'] ) : '<a href="' . esc_url( $a['lieder'][0][2] ) . '">' . esc_html( $a['titel'] ) . '</a>' ) . '</h3><p>' . esc_html( $a['von'] ) . '</p>';
		if ( $lieder ) {
			$html .= '<details><summary>' . count( $a['lieder'] ) . ' Lieder anhören</summary><ol>';
			foreach ( $a['lieder'] as $l ) { $html .= '<li><a href="' . esc_url( $l[2] ) . '">' . esc_html( $l[1] ) . '</a></li>'; }
			$html .= '</ol></details>';
		} else { $html .= '<p class="hdm-g">' . count( $a['lieder'] ) . ' Lieder</p>'; }
		$html .= '</article>';
	}
	return $html . '</div>';
}
function hdm_filmkarten( $filme ) {
	if ( ! $filme ) {
		return '<div class="hdm-leer"><p><b>Noch steht kein Starttermin fest.</b></p><p>Sobald ein Drehbuch von uns verfilmt ist, findest du hier den Starttermin und den Link zum Film.</p></div>';
	}
	$html = '<div class="hdm-filme">';
	foreach ( $filme as $f ) {
		$wann  = $f['start'] ? ( $f['kommt'] ? 'Start am ' : 'Gestartet am ' ) . hdm_datumstext( $f['start'] ) : 'Starttermin folgt';
		$html .= '<article class="hdm-f">' . ( $f['bild'] ? hdm_bild( $f['bild'], 'Filmplakat: ' . $f['titel'] ) : '' ) . '<div><p class="hdm-wann">' . esc_html( $wann ) . '</p><h3>' . esc_html( $f['titel'] ) . '</h3>' . ( $f['ort'] ? '<p class="hdm-g">' . esc_html( $f['ort'] ) . '</p>' : '' )
			. ( $f['text'] ? '<p>' . esc_html( wp_trim_words( $f['text'], 45, ' …' ) ) . '</p>' : '' ) . ( $f['link'] ? '<p class="hdm-k"><a class="hdm-btn" href="' . esc_url( $f['link'] ) . '" target="_blank" rel="noopener">Zum Film</a></p>' : '' ) . '</div></article>';
	}
	return $html . '</div>';
}
/** Label mit Logo, Text und Weg zum Einreichen. */
function hdm_label( $logo, $name, $titel, $text, $knopf, $id = '' ) {
	return '<div class="hdm-label"' . ( $id ? ' id="' . $id . '"' : '' ) . '><div class="hdm-w"><img src="' . esc_url( content_url( '/uploads/2026/12/' . $logo ) ) . '" alt="' . esc_attr( $name ) . '" width="360" height="180" loading="lazy"><div><h2>' . esc_html( $titel ) . '</h2>' . $text . ( $knopf ? '<p class="hdm-k"><a class="hdm-btn" href="/kontakt/">' . esc_html( $knopf ) . '</a></p>' : '' ) . '</div></div></div>';
}
function hdm_app() {
	return '<div class="hdm-app hdm-nur-web" id="app"><div class="hdm-w"><div><h2>HolDirMedien als App</h2><p>Bücher, Musik, Filmstarts und Drehbücher auf deinem Android-Handy. Auf Wunsch meldet sie dir Neues, Updates kommen automatisch.</p></div><div><a class="hdm-btn" href="https://raw.githubusercontent.com/mbverlagberlin-afk/eigener-app-store-auf-webseite/main/medien/update/HolDirMedien.apk" rel="nofollow">App herunterladen</a><small>Kostenlos, ab Android 8. Auch bei <a href="/app-store/#holdirmedien">HolDirApps</a>.</small></div></div></div>';
}

function hdm_seite_start() {
	$b      = hdm_buecher();
	$m      = hdm_musik();
	$alben  = array_values( $m['alben'] );
	$cover  = array();
	if ( isset( $b[0] ) ) { $cover[] = array( $b[0]['bild'], 'buecher', 'Zu den Büchern', 'hoch' ); }
	if ( isset( $alben[0] ) ) { $cover[] = array( $alben[0]['bild'], 'musik', 'Zur Musik', 'quadrat' ); }
	if ( count( $b ) > 1 ) { $cover[] = array( end( $b )['bild'], 'buecher', 'Zu den Büchern', 'hoch' ); }
	$html = '<div class="hdm-hero"><div class="hdm-w"><div><h1>Bücher, Musik und Film aus Berlin</h1><p>Alles aus unserem Verlag, unserem Musiklabel und unserer Filmabteilung an einem Ort.</p><p class="hdm-k"><a class="hdm-btn hell" href="' . esc_url( hdm_adresse( 'buecher' ) ) . '">Bücher ansehen</a><a class="hdm-btn rand" href="' . esc_url( hdm_adresse( 'musik' ) ) . '">Musik anhören</a></p></div><div class="hdm-stapel">';
	foreach ( $cover as $c ) { $html .= '<a class="' . $c[3] . '" href="' . esc_url( hdm_adresse( $c[1] ) ) . '" aria-label="' . esc_attr( $c[2] ) . '">' . hdm_bild( $c[0], '', true ) . '</a>'; }
	$html .= '</div></div></div><div class="hdm-w">' . hdm_h( 'Bücher', 'buecher', 'Alle Bücher' ) . hdm_buchkarten( array_slice( $b, 0, 4 ) );
	if ( $alben ) { $html .= hdm_h( 'Musik', 'musik', 'Alle Musik' ) . hdm_albenkarten( array_slice( $alben, 0, 5 ) ); }
	return $html . hdm_h( 'Film', 'film', 'Mehr zum Film' ) . hdm_filmkarten( array_slice( hdm_filme(), 0, 3 ) ) . '</div>' . hdm_app();
}
/** Ein Buch als Zeile: Cover, Angaben und Text, Kaufbereich. */
function hdm_buchzeile( $b ) {
	$ziel  = $b['mehr'] ? $b['mehr'] : $b['kaufen'];
	$auf   = $b['mehr'] ? '' : ' target="_blank" rel="noopener"';
	$such  = mb_strtolower( $b['titel'] . ' ' . $b['autor'] . ' ' . $b['genre'] . ' ' . $b['art'] );
	$html  = '<article class="bl-b" data-t="' . esc_attr( $such ) . '" data-genre="' . esc_attr( $b['genre'] ) . '" data-autor="' . esc_attr( $b['autor'] ) . '" data-art="' . esc_attr( $b['art'] ) . '" data-preis="' . esc_attr( $b['preis'] ) . '" data-zeit="' . esc_attr( $b['zeit'] ) . '" data-titel="' . esc_attr( $b['titel'] ) . '">'
		. '<a class="bl-c" href="' . esc_url( $ziel ) . '"' . $auf . ' tabindex="-1" aria-hidden="true">' . hdm_bild( $b['bild'], '' ) . '</a><div class="bl-i"><h2><a href="' . esc_url( $ziel ) . '"' . $auf . '>' . esc_html( $b['titel'] ) . '</a></h2><p class="bl-a">von ' . esc_html( $b['autor'] ) . '</p>'
		. ( $b['genre'] ? '<p class="bl-g">' . esc_html( $b['genre'] ) . '</p>' : '' );
	$lang  = $b['lang'] ? $b['lang'] : array_filter( array( $b['text'] ) );
	$kurz  = $lang ? array_shift( $lang ) : '';
	$html .= $kurz ? '<p class="bl-t">' . esc_html( $kurz ) . '</p>' : '';
	if ( $lang ) { $html .= '<details><summary>Mehr lesen</summary><p>' . implode( '</p><p>', array_map( 'esc_html', $lang ) ) . '</p></details>'; }
	$html .= '<dl>';
	foreach ( array( 'Seiten' => $b['seiten'], 'Sprache' => $b['sprache'], 'Erschienen' => $b['datum'], 'Größe' => $b['format'] ) as $n => $w ) { $html .= $w ? '<div><dt>' . $n . '</dt><dd>' . esc_html( $w ) . '</dd></div>' : ''; }
	$html .= '</dl></div><div class="bl-k"><p class="bl-f">' . esc_html( $b['art'] ) . '</p>' . ( $b['preis'] > 0 ? '<p class="bl-p">' . esc_html( number_format( $b['preis'], 2, ',', '.' ) ) . ' €</p>' : '' );
	$html .= $b['kaufen'] ? '<a class="bl-btn" href="' . esc_url( $b['kaufen'] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $b['titel'] . ' bei Bookmundo kaufen' ) . '">Jetzt kaufen</a>' : '';
	$html .= $b['probe'] ? '<a class="bl-btn zwei" href="' . esc_url( $b['probe'] ) . '" target="_blank" rel="noopener">Leseprobe lesen</a>' : '';
	return $html . '<p class="bl-v">Verkauf und Versand durch Bookmundo</p></div></article>';
}
/** Auswahl am Rand. Erscheint erst, wenn es mindestens zwei Möglichkeiten gibt. */
function hdm_auswahl( $name, $feld, $buecher ) {
	$z = array_count_values( array_filter( array_column( $buecher, $feld ) ) );
	if ( count( $z ) < 2 ) { return ''; }
	ksort( $z );
	$html = '<fieldset><legend>' . esc_html( $name ) . '</legend>';
	foreach ( $z as $w => $n ) { $html .= '<label><input type="checkbox" data-feld="' . esc_attr( $feld ) . '" value="' . esc_attr( $w ) . '"><span>' . esc_html( $w ) . '</span><small>' . (int) $n . '</small></label>'; }
	return $html . '</fieldset>';
}
function hdm_seite_buecher() {
	$alle = hdm_buecher();
	usort( $alle, function ( $x, $y ) { return $y['zeit'] - $x['zeit']; } );
	$html = '<div class="bl"><div class="bl-kopf"><div class="hdm-w"><h1>Bücher</h1><div class="bl-suche" role="search"><label for="bl-q">Bücher durchsuchen</label><input id="bl-q" type="search" placeholder="Titel, Autor oder Genre" autocomplete="off"></div></div></div>'
		. '<div class="hdm-w bl-g2"><aside aria-label="Bücher filtern"><details class="bl-filter" open><summary>Filter</summary>' . hdm_auswahl( 'Genre', 'genre', $alle ) . hdm_auswahl( 'Ausgabe', 'art', $alle ) . hdm_auswahl( 'Autorinnen und Autoren', 'autor', $alle ) . '</details></aside>'
		. '<div><div class="bl-leiste"><p id="bl-n" role="status">' . count( $alle ) . ( 1 === count( $alle ) ? ' Buch' : ' Bücher' ) . '</p><label>Sortieren <select id="bl-s"><option value="neu">Neueste zuerst</option><option value="ab">Preis aufsteigend</option><option value="zu">Preis absteigend</option><option value="az">Titel A bis Z</option></select></label></div><div id="bl-l">';
	foreach ( $alle as $b ) { $html .= hdm_buchzeile( $b ); }
	return $html . '</div><p class="bl-leer" id="bl-0" hidden>Dazu haben wir leider kein Buch. <button type="button" id="bl-r">Alle Bücher zeigen</button></p><p class="bl-hin">Preise inklusive Mehrwertsteuer. Du bestellst und bezahlst bei Bookmundo, dort siehst du auch die Versandkosten.</p></div></div>'
		. '<div class="bl-autor" id="manuskripte"><div class="hdm-w"><div><h2>Du hast ein Buch geschrieben?</h2><p>Der OneBerlin Verlag veröffentlicht Bücher aus allen Genres, gedruckt und als E-Book. Schreib uns kurz, worum es in deinem Buch geht.</p></div><a class="bl-btn" href="/kontakt/">Manuskript einreichen</a></div></div></div>';
}
/** Ein Lied als Zeile. Ohne JavaScript führt der Link zur Seite des Liedes. */
function hdm_lied( $id, $titel, $link, $ton, $von, $bild, $kapitel = -1 ) {
	return '<li data-t="' . esc_attr( mb_strtolower( $titel . ' ' . $von ) ) . '"><a href="' . esc_url( $link ) . '" data-id="' . (int) $id . '" data-ton="' . esc_url( $ton ) . '" data-von="' . esc_attr( $von ) . '" data-bild="' . esc_url( $bild ) . '"' . ( $kapitel >= 0 ? ' data-kapitel="' . (int) $kapitel . '"' : '' ) . '><span class="mu-i" aria-hidden="true"></span><span class="mu-n">' . esc_html( $titel ) . '</span></a></li>';
}
/** Album oder Hörbuch: Cover, Angaben mit Knopf und die Lieder zum Anhören. */
function hdm_musikzeile( $bild, $titel, $unter, $text, $lieder, $knopf, $suche ) {
	return '<article class="mu-z" data-t="' . esc_attr( mb_strtolower( $suche ) ) . '"><div class="mu-c">' . hdm_bild( $bild, 'Cover: ' . $titel ) . '</div><div class="mu-k"><h3>' . esc_html( $titel ) . '</h3><p>' . esc_html( $unter ) . '</p>' . ( $text ? '<p class="mu-x">' . esc_html( $text ) . '</p>' : '' ) . '<button type="button" class="bl-btn" hidden>' . esc_html( $knopf ) . '</button></div><ol class="mu-l">' . $lieder . '</ol></article>';
}
function hdm_seite_musik() {
	$m    = hdm_musik();
	$name = function ( $x ) { return 'oneberlinrecords' === strtolower( $x ) ? 'OneBerlin Records' : $x; };
	$html = '<div class="bl mu"><div class="bl-kopf"><div class="hdm-w"><h1>Musik</h1><div class="bl-suche" role="search"><label for="mu-q">Musik durchsuchen</label><input id="mu-q" type="search" placeholder="Lied, Album oder Name" autocomplete="off"></div></div></div><div class="hdm-w mu-w">';
	if ( ! $m['alben'] && ! $m['titel'] && ! $m['hoerbuecher'] ) { $html .= '<p class="bl-leer">Unsere Musik ist gerade nicht erreichbar. Bitte lade die Seite gleich noch einmal.</p>'; }
	if ( $m['alben'] ) {
		$html .= '<section><h2>Alben</h2>';
		foreach ( $m['alben'] as $a ) {
			$l = '';
			foreach ( $a['lieder'] as $x ) { $l .= hdm_lied( $x[3], $x[1], $x[2], $x[4], $name( $a['von'] ), $a['bild'] ); }
			$n     = count( $a['lieder'] );
			$html .= hdm_musikzeile( $a['bild'], $a['titel'], $name( $a['von'] ), implode( ', ', array_filter( array( $n . ( 1 === $n ? ' Lied' : ' Lieder' ), $a['jahr'] ) ) ), $l, 'Album abspielen', $a['titel'] . ' ' . $a['von'] );
		}
		$html .= '</section>';
	}
	if ( $m['hoerbuecher'] ) {
		$html .= '<section><h2>Hörbücher</h2>';
		foreach ( $m['hoerbuecher'] as $h ) {
			$l = '';
			foreach ( array_values( $h['kapitel'] ) as $i => $k ) { $l .= hdm_lied( $h['id'], hdm_klar( preg_replace( '/^\d+\s*[–-]\s*/u', '', $k['title'] ) ), $h['link'], (string) $k['src'], $h['titel'], $h['bild'], $i ); }
			$html .= hdm_musikzeile( $h['bild'], $h['titel'], '', $h['text'], $l, 'Hörbuch abspielen', $h['titel'] . ' Hörbuch' );
		}
		$html .= '</section>';
	}
	if ( $m['titel'] ) {
		$html .= '<section class="mu-einzeln"><h2>Einzelne Lieder</h2><ol class="mu-l">';
		foreach ( $m['titel'] as $t ) { $html .= hdm_lied( $t['id'], $t['titel'], $t['link'], $t['ton'], $name( $t['von'] ), $t['bild'] ); }
		$html .= '</ol></section>';
	}
	return $html . '<p class="bl-leer" id="mu-0" hidden>Dazu haben wir leider keine Musik. <button type="button" id="mu-r">Alles zeigen</button></p></div>'
		. '<div class="mu-mehr"><div class="hdm-w"><div><h2>Weiterhören</h2><p>Im Streaming merkst du dir Lieblingslieder und hörst unser Radio live.</p></div><a class="bl-btn" href="/stream/">Zum Streaming</a></div></div>'
		. '<div class="bl-autor" id="demos"><div class="hdm-w"><div><h2>Du machst eigene Musik?</h2><p>OneBerlin Records sucht eigenständige Lieder, das Genre ist offen. Schick uns zwei bis drei Lieder als Link, eine kurze Vorstellung und deine Kontaktdaten. Bitte nur eigene Musik, an der du alle Rechte hast. Wir hören jede Einsendung an und melden uns persönlich.</p></div><a class="bl-btn" href="/kontakt/">Demo einreichen</a></div></div>'
		. '<div class="mu-p" id="mu-p" role="region" aria-label="Musikspieler" hidden><img id="mu-pb" alt="" width="56" height="56"><div class="mu-pt"><b id="mu-pn"></b><span id="mu-pv"></span></div><div class="mu-ps"><button type="button" id="mu-z" aria-label="Voriges Lied"></button><button type="button" id="mu-a" aria-label="Pause"></button><button type="button" id="mu-v" aria-label="Nächstes Lied"></button></div><div class="mu-pl"><span id="mu-t1">0:00</span><input type="range" id="mu-s" min="0" max="1000" value="0" aria-label="Stelle im Lied"><span id="mu-t2">0:00</span></div><button type="button" id="mu-x" aria-label="Musikspieler schließen"></button><a id="mu-w" target="_blank" rel="sponsored noopener" hidden></a><audio id="mu-o" preload="none"></audio></div></div>';
}
/** Film oder Drehbuch als Zeile: großes Bild, daneben Angaben und Knopf. */
function hdm_filmzeile( $bild, $alt, $marke, $titel, $unter, $text, $knopf ) {
	return '<article class="fi-z' . ( $bild ? '' : ' ohne' ) . '">' . ( $bild ? '<div class="fi-c">' . hdm_bild( $bild, $alt, true ) . '</div>' : '' ) . '<div class="fi-i"><p class="bl-g">' . esc_html( $marke ) . '</p><h3>' . esc_html( $titel ) . '</h3>' . ( $unter ? '<p class="fi-u">' . esc_html( $unter ) . '</p>' : '' ) . ( $text ? '<p class="bl-t">' . implode( '</p><p class="bl-t">', array_map( 'esc_html', $text ) ) . '</p>' : '' ) . $knopf . '</div></article>';
}
function hdm_seite_film() {
	$filme  = hdm_filme();
	$starts = '';
	foreach ( $filme as $f ) {
		$wann    = $f['start'] ? ( $f['kommt'] ? 'Start am ' : 'Gestartet am ' ) . hdm_datumstext( $f['start'] ) : 'Starttermin folgt';
		$starts .= hdm_filmzeile( $f['bild'], 'Filmplakat: ' . $f['titel'], $wann, $f['titel'], $f['ort'], array_filter( array( $f['text'] ) ), $f['link'] ? '<a class="bl-btn" href="' . esc_url( $f['link'] ) . '" target="_blank" rel="noopener">Zum Film</a>' : '' );
	}
	$stoffe = '';
	foreach ( is_callable( array( 'OBP_Katalog', 'scripts' ) ) ? OBP_Katalog::scripts() : array() as $p ) {
		$d       = hdm_drehbuch( $p );
		$stoffe .= hdm_filmzeile( $d['bild'], 'Cover: ' . trim( $d['titel'] . ', ' . $d['folge'], ', ' ), $d['frei'] ? 'Drehbuch verfügbar' : 'Drehbuch vergeben', $d['titel'], $d['folge'], $d['text'], '<a class="bl-btn" href="/film/drehbuecher/">Zum Drehbuch</a>' );
	}
	$html = '<div class="bl fi"><div class="bl-kopf"><div class="hdm-w"><div><h1>Film</h1><p>Filmstarts und Drehbücher von OneBerlin Pictures.</p></div></div></div>';
	if ( $starts ) { $html .= '<section class="hdm-w fi-w" id="filmstarts"><h2>Filmstarts</h2>' . $starts . '</section>'; }
	if ( $stoffe ) { $html .= '<section class="hdm-w fi-w" id="stoffe"><h2>Unsere Geschichten</h2>' . $stoffe . '</section>'; }
	if ( ! $starts ) { $html .= '<section class="fi-band" id="filmstarts"><div class="hdm-w"><div><h2>Filmstarts</h2><p>Noch steht kein Starttermin fest. Sobald eine unserer Geschichten verfilmt ist, stehen hier der Termin und der Link zum Film.</p></div></div></section>'; }
	return $html . '<section class="hdm-w fi-profi"><div><h2>Für Filmschaffende</h2><p>Unsere Drehbücher gehen nur an Fachleute der Film- und Fernsehbranche. Jedes wird ein einziges Mal vergeben. Preis, Exposé und Serienbibel sehen Sie nach der kostenlosen Registrierung.</p></div><a class="bl-btn zwei" href="/film/drehbuecher/#anmeldung">Kostenlos registrieren</a></section>'
		. hdm_filmkontakt() . '</div>';
}

add_shortcode( 'holdirmedien', function ( $w ) {
	$w = shortcode_atts( array( 'bereich' => '' ), $w );
	$b = isset( hdm_bereiche()[ $w['bereich'] ] ) ? $w['bereich'] : '';
	$f = 'hdm_seite_' . ( $b ? $b : 'start' );
	return '<div class="hdm">' . ( in_array( $b, array( 'buecher', 'musik', 'film' ), true ) ? '' : hdm_kopf( $b ) ) . $f() . '<p class="hdm-w hdm-klein hdm-ende">OneBerlin Verlag, OneBerlin Records und OneBerlin Pictures gehören zu OneBerlinMedia, Inhaber Michel Nörenberg. <a href="/impressum/">Impressum</a></p></div>';
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( hdm_ist_medien() ) { wp_enqueue_style( 'holdirmedien', plugins_url( 'medien.css', __FILE__ ), array(), HDM_VERSION ); }
	if ( preg_match( '#^/medien/buecher/?$#', hdm_pfad() ) ) {
		wp_enqueue_style( 'hdm-buecher', plugins_url( 'buecher.css', __FILE__ ), array( 'holdirmedien' ), HDM_VERSION );
		wp_enqueue_script( 'hdm-buecher', plugins_url( 'buecher.js', __FILE__ ), array(), HDM_VERSION, true );
	}
	if ( preg_match( '#^/medien/film/?$#', hdm_pfad() ) ) {
		wp_enqueue_style( 'hdm-buecher', plugins_url( 'buecher.css', __FILE__ ), array( 'holdirmedien' ), HDM_VERSION );
		wp_enqueue_style( 'hdm-film', plugins_url( 'film.css', __FILE__ ), array( 'hdm-buecher' ), HDM_VERSION );
	}
	if ( preg_match( '#^/medien/musik/?$#', hdm_pfad() ) ) {
		wp_enqueue_style( 'hdm-buecher', plugins_url( 'buecher.css', __FILE__ ), array( 'holdirmedien' ), HDM_VERSION );
		wp_enqueue_style( 'hdm-musik', plugins_url( 'musik.css', __FILE__ ), array( 'hdm-buecher' ), HDM_VERSION );
		wp_enqueue_script( 'hdm-musik', plugins_url( 'musik.js', __FILE__ ), array(), HDM_VERSION, true );
		wp_add_inline_script( 'hdm-musik', 'var HDM_MUSIK=' . wp_json_encode( array( 'api' => rest_url( 'onestream/v1' ) ) ) . ';', 'before' );
	}
}, 99 );

/** Die alten Seiten führen zum passenden Bereich. /film/drehbuecher/ bleibt, wie es ist. */
add_action( 'template_redirect', function () {
	$ziel = array( 'verlag' => 'buecher', 'buecher' => 'buecher', 'buecher/epub' => 'buecher', 'musik' => 'musik', 'film' => 'film' );
	$pfad = trim( hdm_pfad(), '/' );
	if ( ! isset( $ziel[ $pfad ] ) || ! empty( $_POST ) || is_preview() ) { return; }
	$seite = get_page_by_path( 'medien/' . $ziel[ $pfad ] );
	if ( ! $seite || 'publish' !== $seite->post_status ) { return; }
	$rest = isset( $_SERVER['QUERY_STRING'] ) ? (string) wp_unslash( $_SERVER['QUERY_STRING'] ) : '';
	wp_safe_redirect( hdm_adresse( $ziel[ $pfad ] ) . ( '' !== $rest ? '?' . $rest : '' ), 301, 'HolDirMedien' );
	exit;
}, 1 );

/** Für die App: das Neueste aus allen drei Bereichen, ohne Drehbücher. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'holdirmedien/v1', '/neu', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
		$l = array();
		foreach ( hdm_buecher() as $b ) { if ( $b['zeit'] ) { $l[] = array( 'id' => $b['id'], 'zeit' => $b['zeit'], 'titel' => 'Neues Buch: ' . $b['titel'], 'text' => 'Von ' . $b['autor'], 'url' => $b['mehr'] ); } }
		$m = hdm_musik();
		foreach ( $m['alben'] as $a ) { $l[] = array( 'id' => $a['id'], 'zeit' => $a['zeit'], 'titel' => 'Neue Musik: ' . $a['titel'], 'text' => $a['von'] . ', ' . count( $a['lieder'] ) . ' Lieder', 'url' => hdm_adresse( 'musik' ) ); }
		foreach ( $m['hoerbuecher'] as $h ) { $l[] = array( 'id' => $h['id'], 'zeit' => $h['zeit'], 'titel' => 'Neues Hörbuch: ' . $h['titel'], 'text' => $h['text'], 'url' => $h['link'] ); }
		foreach ( hdm_filme() as $f ) { $l[] = array( 'id' => $f['id'], 'zeit' => $f['zeit'], 'titel' => 'Film: ' . $f['titel'], 'text' => $f['start'] ? ( $f['kommt'] ? 'Start am ' : 'Gestartet am ' ) . hdm_datumstext( $f['start'] ) : 'Starttermin folgt', 'url' => hdm_adresse( 'film' ) ); }
		usort( $l, function ( $a, $b ) { return $b['zeit'] - $a['zeit']; } );
		return array_slice( $l, 0, 10 );
	} ) );
} );

/* Ansicht in der App. Der Browser entscheidet, weil der Zwischenspeicher allen dieselbe Seite liefert. */
add_action( 'wp_head', function () {
	?>
<script>if(/HolDirMedienApp/.test(navigator.userAgent))document.documentElement.classList.add('hdm-in-app')</script>
<style>.hdm-in-app header.wp-block-template-part,.hdm-in-app footer.wp-block-template-part,.hdm-in-app .hdm-nur-web,.hdm-in-app .hdm-bar,.hdm-in-app .woocommerce-store-notice,.hdm-in-app .wordads-tag,.hdm-in-app .onx-slot,.hdm-in-app .onx-overlay,.hdm-in-app .oneradio-bar,.hdm-in-app #oneradio-bar{display:none!important}.hdm-in-app body{padding-bottom:0!important}</style>
	<?php
}, 1 );

// ---- Drehbuchseite /film/drehbuecher/ ----
// Registrierung, Freigabe, Preise, Unterlagen und Bestellung verwalten weiter die Pictures-Plugins. Hier entsteht nur der Aufbau der Seite.

function hdm_ist_drehbuch() { return (bool) preg_match( '#^/film/drehbuecher/?$#', hdm_pfad() ); }
/** Öffentliche Angaben zu einem Drehbuch, ohne Preis und Unterlagen. */
function hdm_drehbuch( $p ) {
	$teile = preg_split( '/\s[–-]\s/u', $p->get_name(), 2 );
	$titel = trim( $teile[0] );
	$folge = trim( preg_replace( '/^Drehbuch\s+|\s*\(PDF\)\s*$/u', '', $teile[1] ?? '' ) );
	$text  = array_values( array_filter( hdm_absaetze( $p->get_description() ), function ( $x ) { return ! preg_match( '/^(Umfang|Format):/u', $x ); } ) );
	$alles = hdm_klar( $p->get_short_description() . ' ' . $p->get_description() );
	$daten = array( 'Umfang' => preg_match( '/ca\. \d+ Seiten/u', $alles, $m ) ? $m[0] : '', 'Laufzeit' => preg_match( '/ca\. \d+ Minuten/u', $alles, $m ) ? $m[0] : '', 'Format' => false !== stripos( $alles, 'PDF' ) ? 'PDF' : '' );
	$bild  = $p->get_image_id() ? (string) wp_get_attachment_image_url( $p->get_image_id(), 'large' ) : '';
	return array( 'frei' => (bool) OBP_Katalog::available( $p ), 'titel' => $titel, 'folge' => $folge, 'text' => $text, 'daten' => $daten, 'bild' => $bild );
}
function hdm_filmkontakt() {
	return '<div class="bl-autor"><div class="hdm-w"><div><h2>Fragen zu Option, Lizenz oder Zusammenarbeit?</h2><p>OneBerlin Pictures, Michel Nörenberg, Telefon <a href="tel:+493043970651">030 43970651</a></p></div><a class="bl-btn" href="mailto:kontakt@oneberlinmedia.de?subject=Anfrage%20OneBerlin%20Pictures">E-Mail schreiben</a></div></div>';
}
function hdm_drehbuchzeile( $p ) {
	list( 'frei' => $frei, 'titel' => $titel, 'folge' => $folge, 'text' => $text, 'daten' => $daten, 'bild' => $bild ) = hdm_drehbuch( $p );
	$html  = '<article class="bl-b"><div class="bl-c">' . hdm_bild( $bild, 'Cover: ' . trim( $titel . ', ' . $folge, ', ' ), true ) . '</div><div class="bl-i"><h2>' . esc_html( $titel ) . '</h2>' . ( $folge ? '<p class="bl-a">' . esc_html( $folge ) . '</p>' : '' )
		. ( $text ? '<p class="bl-t">' . implode( '</p><p class="bl-t">', array_map( 'esc_html', $text ) ) . '</p>' : '' ) . '<dl>';
	foreach ( $daten as $n => $w ) { $html .= $w ? '<div><dt>' . $n . '</dt><dd>' . esc_html( $w ) . '</dd></div>' : ''; }
	return $html . '</dl></div><div class="bl-k"><p class="bl-st' . ( $frei ? '' : ' weg' ) . '">' . ( $frei ? 'Verfügbar' : 'Vergeben' ) . '</p><p class="bl-e">' . ( $frei ? 'Einzelstück, wird nur einmal vergeben. Den Preis sehen Sie nach der Freischaltung.' : 'Dieses Drehbuch ist bereits verkauft.' ) . '</p>'
		. ( $frei ? '<a class="bl-btn" href="#anmeldung">Kostenlos registrieren</a>' : '' ) . '</div></article>';
}
function hdm_seite_drehbuch( $bereich ) {
	$kopf = '<div class="bl bl-dreh"><div class="bl-kopf"><div class="hdm-w"><div><h1>Drehbücher</h1><p>Für Produktionsfirmen, Sender, Redaktionen und Regie. Von OneBerlin Pictures.</p></div>' . ( is_user_logged_in() ? '' : '<a class="bl-btn" href="#anmeldung">Anmelden oder registrieren</a>' ) . '</div></div>';
	$ende = hdm_filmkontakt() . '</div>';
	$ab   = strpos( $bereich, '<h2 id="anmeldung"' );
	// Angemeldete sehen den vollständigen Bereich mit Unterlagen, Preisen und Bestellung.
	if ( is_user_logged_in() || false === $ab || ! is_callable( array( 'OBP_Katalog', 'scripts' ) ) ) { return $kopf . '<div class="hdm-w bl-konto">' . $bereich . '</div>' . $ende; }
	$html = $kopf . '<div class="hdm-w bl-liste">';
	$alle = OBP_Katalog::scripts();
	foreach ( $alle as $p ) { $html .= hdm_drehbuchzeile( $p ); }
	if ( ! $alle ) { $html .= '<p class="bl-leer">Zurzeit ist kein Drehbuch im Angebot.</p>'; }
	$html .= '</div><div class="bl-weg"><div class="hdm-w"><h2>So kommen Sie zum Drehbuch</h2><ol><li><b>Registrieren</b>Mit E-Mail, Firma und Funktion. Das Konto ist kostenlos.</li><li><b>Freischaltung</b>Wir prüfen Ihr Konto. Danach sehen Sie Preis, Exposé und Serienbibel.</li><li><b>Bestellen</b>Sie erhalten den Vertrag per E-Mail und schicken ihn unterschrieben zurück.</li><li><b>Herunterladen</b>Wir schalten das Drehbuch als PDF in Ihrem Kundenkonto frei.</li></ol><p class="bl-hin">Nur für Fachleute der Film- und Fernsehbranche, kein Verkauf an Privatpersonen. Preise netto zuzüglich Mehrwertsteuer.</p></div></div>';
	// Der Rest von [obp_bereich] ab „anmeldung“: Anmeldung und Registrierung samt Meldungen. Das letzte </div> gehört zur weggelassenen Hülle.
	return $html . '<div class="hdm-w bl-konto">' . preg_replace( '#</div>\s*$#', '', substr( $bereich, $ab ) ) . '</div>' . $ende;
}
add_filter( 'do_shortcode_tag', function ( $html, $tag ) { return 'obp_bereich' === $tag && hdm_ist_drehbuch() ? hdm_seite_drehbuch( $html ) : $html; }, 10, 2 );
add_action( 'wp_enqueue_scripts', function () {
	if ( ! hdm_ist_drehbuch() ) { return; }
	wp_enqueue_style( 'hdm-buecher', plugins_url( 'buecher.css', __FILE__ ), array(), HDM_VERSION );
	wp_enqueue_style( 'hdm-drehbuch', plugins_url( 'drehbuch.css', __FILE__ ), array( 'hdm-buecher' ), HDM_VERSION );
}, 99 );
