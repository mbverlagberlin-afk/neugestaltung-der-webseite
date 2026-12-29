<?php
/**
 * Plugin Name: OneBerlinNews
 * Description: Die Online-Zeitung OneBerlinNews (/news/): führt Blogbeiträge, OneNews-Meldungen und Magazinseiten auf einer Titelseite mit Rubriken, Tageshoroskop, Suche und Live-Bereich zusammen. Shortcodes: [holdirnews], [holdirnews_kopf], [holdirnews_rubrik], [holdirnews_vorspann], [holdirnews_mehr].
 * Version: 3.3.0
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

const HDN_VERSION  = '3.3.0';
const HDN_MAGAZIN  = 'testmagazin'; // Seiten darunter sind Magazinbeiträge
const HDN_JE_SEITE = 20;

/** Früherer Name in Menü, Ticker und Texten: beim Anzeigen ersetzen. Adressen, Dateinamen und die App-Kennung bleiben. */
function hdn_umbenannt( $html ) {
	$neu = preg_replace( '~(?<![\\w/.-])HolDirNews(?!App|[/_-]|\\.apk)~u', 'OneBerlinNews', $html );
	// Ein älteres Skript im Seiteninhalt ersetzt „OneBerlin“ am Titelanfang; den Namen der Zeitung lässt es damit in Ruhe.
	return null === $neu ? $html : str_replace( 'document.title.replace(/^OneBerlin /', 'document.title.replace(/^OneBerlin (?!News)/', hdn_ohne_namen( $neu ) );
}
/** Das Logo direkt laden, nicht über den Bilder-Zwischenspeicher. */
add_filter( 'jetpack_photon_skip_image', function ( $aus, $src ) {
	return $aus || ( is_string( $src ) && strpos( $src, 'holdirnews/oneberlin-news.png' ) !== false );
}, 10, 2 );
/** Das frühere App-Symbol und die frühere Kachel zeigen überall das neue Logo. */
function hdn_neues_logo( $html ) {
	$logo = esc_url( plugins_url( 'oneberlin-news.png', __FILE__ ) );
	$neu  = preg_replace_callback( '~<img\b[^>]*/holdirnews-(symbol|kachel)[\w-]*\.png[^>]*>~i', function ( $m ) use ( $logo ) {
		$bild = preg_replace( array( '~\ssrc="[^"]*"~i', '~\s(?:srcset|sizes|data-recalc-dims)="[^"]*"~i' ), array( ' src="' . $logo . '"', '' ), $m[0] );
		return 'kachel' === strtolower( $m[1] ) ? str_replace( '<img', '<img style="object-fit:contain"', $bild ) : $bild;
	}, $html );
	return null === $neu ? $html : $neu;
}
function hdn_ausgabe( $html ) {
	$html = hdn_neues_logo( hdn_umbenannt( $html ) );
	return hdn_ist_zeitung() || hdn_boerse() ? hdn_ohne_braun( $html ) : $html;
}
add_action( 'template_redirect', function () {
	if ( ! is_feed() && ! is_robots() ) { ob_start( 'hdn_ausgabe' ); }
}, 0 );

require_once __DIR__ . '/horoskop.php';
require_once __DIR__ . '/leser.php';
require_once __DIR__ . '/ohne-namen.php';
require_once __DIR__ . '/farben.php';

/** Rubriken in der Reihenfolge des Menüs. */
function hdn_rubriken() {
	return array( 'berlin' => 'Berlin', 'blaulicht' => 'Blaulicht Berlin', 'aktuell' => 'News', 'politik' => 'Politik', 'wirtschaft' => 'Wirtschaft', 'sport' => 'Sport', 'leute' => 'Leute', 'leben' => 'Leben',
		'ratgeber' => 'Ratgeber', 'horoskop' => 'Horoskop', 'leser' => 'Leser-Ticker', 'oneberlin' => 'In eigener Sache' );
}
/** Die einzelnen Rubriken der Redaktion => gemeinsame Rubrik in der Zeitung. Alte Adressen führen genauso dorthin. */
function hdn_gemeinsam() {
	return array( 'politik' => 'politik', 'deutschland' => 'aktuell', 'welt' => 'aktuell', 'berlin' => 'berlin', 'blaulicht' => 'blaulicht', 'wirtschaft' => 'wirtschaft', 'verbraucher' => 'wirtschaft', 'sport' => 'sport',
		'leute' => 'leute', 'kultur' => 'leute', 'panorama' => 'aktuell', 'aktuell' => 'aktuell', 'auto' => 'leben', 'gesundheit' => 'leben', 'reise' => 'leben', 'wissen' => 'leben', 'technik' => 'leben',
		'horoskop' => 'horoskop', 'ratgeber' => 'ratgeber', 'oneberlin' => 'oneberlin', 'leser' => 'leser' );
}
/** Immobilien und Kleinanzeigen gehören zur Zeitung. Die Seiten selbst liefern HolDirImmo und HolDirGebraucht. */
function hdn_boersen() {
	return array(
		'immo'  => array( 'name' => 'Immobilien', 'pfad' => '/immobilien/', 'text' => 'Wohnungen, Häuser und Gewerbe zum Mieten und Kaufen.', 'knopf' => 'Objekte ansehen', 'neu' => '/immobilien/tarife/', 'neutext' => 'Objekt anbieten' ),
		'markt' => array( 'name' => 'Kleinanzeigen', 'pfad' => '/markt/', 'text' => 'Gebrauchtes finden, Eigenes verkaufen oder verschenken.', 'knopf' => 'Anzeigen ansehen', 'neu' => '/markt/anzeige-aufgeben/', 'neutext' => 'Anzeige aufgeben' ),
	);
}
/** Welche der beiden Börsen ist gerade offen? Leer heißt: keine. */
function hdn_boerse() {
	foreach ( hdn_boersen() as $k => $b ) {
		if ( 0 === strpos( trailingslashit( hdn_pfad() ), $b['pfad'] ) ) { return $k; }
	}
	return did_action( 'wp' ) && is_singular() && 0 === strpos( (string) get_post_type(), 'obi' ) ? 'immo' : '';
}
function hdn_boersen_kasten() {
	$html = '';
	foreach ( hdn_boersen() as $k => $b ) {
		$html .= '<section class="hdn-boerse hdn-boerse-' . $k . '"><h2>' . esc_html( $b['name'] ) . '</h2><p>' . esc_html( $b['text'] ) . '</p><div><a class="hdn-btn" href="' . esc_url( home_url( $b['pfad'] ) ) . '">' . esc_html( $b['knopf'] )
			. '</a><a class="hdn-zwei" href="' . esc_url( home_url( $b['neu'] ) ) . '">' . esc_html( $b['neutext'] ) . '</a></div></section>';
	}
	return '<div class="hdn-boersen">' . $html . '</div>';
}
/** Zeitungskopf auch über Immobilien und Kleinanzeigen. */
add_filter( 'the_content', function ( $inhalt ) {
	static $fertig = false;
	if ( $fertig || ! is_singular() || ! in_the_loop() || ! is_main_query() || ! hdn_boerse() ) { return $inhalt; }
	$fertig = true;
	return hdn_kopf( hdn_boerse() ) . $inhalt;
}, 100 );

/** Rubrik => Kürzel der OneNews-Rubrik, wenn es anders heißt. */
function hdn_kuerzel( $k ) {
	$anders = array( 'verbraucher' => 'verbraucher-geld', 'kultur' => 'kultur-musik', 'auto' => 'auto-verkehr' );
	return isset( $anders[ $k ] ) ? $anders[ $k ] : $k;
}
/** Frühere Adressen (auch aus der App) zeigen weiter auf eine Rubrik. */
function hdn_thema() {
	$t = hdn_wert( 'thema' );
	$g = hdn_gemeinsam();
	return isset( $g[ $t ] ) ? $g[ $t ] : $t;
}

function hdn_pfad() {
	return (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH );
}
function hdn_wert( $name ) {
	return isset( $_GET[ $name ] ) && is_string( $_GET[ $name ] ) ? sanitize_text_field( wp_unslash( $_GET[ $name ] ) ) : '';
}
function hdn_magazin_id() {
	$seite = get_page_by_path( HDN_MAGAZIN );
	return $seite ? (int) $seite->ID : 0;
}

/** Gehört dieser Eintrag zur Zeitung? */
function hdn_ist_artikel( $p ) {
	return $p instanceof WP_Post && ( in_array( $p->post_type, array( 'post', 'onenews_story', 'onetest_report' ), true )
		|| ( 'page' === $p->post_type && $p->post_parent && $p->post_parent === hdn_magazin_id() ) );
}
function hdn_ist_zeitung() {
	return preg_match( '#^/news/?$#', hdn_pfad() ) || ( did_action( 'wp' ) && is_singular() && hdn_ist_artikel( get_queried_object() ) );
}

/** Rubrik eines Artikels, abgeleitet aus Art und Kategorie. */
function hdn_rubrik( $p ) {
	if ( 'page' === $p->post_type || 'onetest_report' === $p->post_type ) { return 'ratgeber'; }
	$quelle = (int) get_post_meta( $p->ID, '_hdn_titelkopie', true );
	if ( $quelle && get_post( $quelle ) ) { $p = get_post( $quelle ); }
	$namen = array();
	foreach ( (array) get_object_taxonomies( $p->post_type ) as $tax ) {
		$terme = get_the_terms( $p, $tax );
		if ( is_array( $terme ) ) { $namen = array_merge( $namen, wp_list_pluck( $terme, 'slug' ) ); }
	}
	if ( array_intersect( $namen, array( 'berlin-brandenburg' ) ) ) { return 'berlin'; }
	foreach ( hdn_gemeinsam() as $k => $gemeinsam ) {
		if ( in_array( hdn_kuerzel( $k ), $namen, true ) ) { return $gemeinsam; }
	}
	if ( 'onenews_story' === $p->post_type ) { return 'aktuell'; }
	return in_array( 'nachrichten-aktuelles', $namen, true ) ? 'aktuell' : 'oneberlin';
}

function hdn_titel( $p ) {
	return trim( wp_strip_all_tags( preg_replace( '#\s*<br\s*/?>\s*#i', ': ', get_the_title( $p ) ) ) );
}
/** Kurzer Text unter der Überschrift: Auszug, sonst der erste richtige Absatz. */
function hdn_anriss( $p ) {
	$t = $p->post_excerpt;
	if ( '' === trim( $t ) && preg_match_all( '#<p\b[^>]*>(.*?)</p>#is', preg_replace( '#<(style|script)\b.*?</\1>#is', '', $p->post_content ), $m ) ) {
		foreach ( $m[1] as $absatz ) {
			$t = trim( html_entity_decode( wp_strip_all_tags( $absatz ), ENT_QUOTES, 'UTF-8' ) );
			if ( mb_strlen( $t ) > 70 ) { break; }
		}
		$t = wp_trim_words( $t, 30, ' …' );
	}
	$t = trim( html_entity_decode( wp_strip_all_tags( $t ), ENT_QUOTES, 'UTF-8' ) );
	$t = hdn_ohne_datum( $t );
	$t = trim( preg_replace( array( '/\s*Quellen?: [^.!?]*\.?[^.!?]*$/u', '/\s*(\[(…|\.\.\.)\]|…)$/u' ), array( '', ' …' ), $t ) );
	if ( mb_strlen( $t ) > 170 ) { // Anriss: ganze Sätze, höchstens etwa zwei
		$kurz = '';
		foreach ( preg_split( '/(?<=[a-zäöüß)“"][.!?]) (?=[A-ZÄÖÜ„"])/u', $t ) as $satz ) {
			if ( '' !== $kurz && mb_strlen( $kurz . $satz ) > 170 ) { break; }
			$kurz = trim( $kurz . ' ' . $satz );
		}
		$t = mb_strlen( $kurz ) > 230 ? preg_replace( '/\s+\S*$/u', '', mb_substr( $kurz, 0, 170 ) ) . ' …' : $kurz;
	}
	return false !== mb_strpos( hdn_titel( $p ), $t ) ? '' : $t;
}

/** Die ersten Sätze des Artikels, für den Aufmacher ohne Bild. */
function hdn_anfang( $p ) {
	$t = preg_replace( '#<(style|script|h[1-6]|figure|table|ul|ol)\b.*?</\1>#is', '', $p->post_content );
	$t = preg_replace( '#</p>#i', ' ', $t );
	return hdn_ohne_datum( trim( html_entity_decode( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $t ) ), 70, ' …' ), ENT_QUOTES, 'UTF-8' ) ) );
}
/** Ältere Texte nennen die Bereiche noch mit ihren früheren Namen. */
function hdn_namen( $t ) {
	return strtr( $t, array( 'OneTest-Magazin' => 'Ratgeber von OneBerlinNews', 'OneBerlin Gebrauchtmarkt' => 'Kleinanzeigenmarkt von OneBerlinNews', 'HolDirNews' => 'OneBerlinNews', 'OneMagazin' => 'OneBerlinNews', 'OneNews' => 'OneBerlinNews', 'OneTest' => 'OneBerlinNews' ) );
}
/** Links auf gelöschte Seiten: Radio läuft jetzt bei Klangblick, der Rest wird normaler Text. */
function hdn_links( $t ) {
	$t = preg_replace( '#(<a\b[^>]*href=["\'])(?:https?://(?:www\.)?oneberlinmedia\.de)?/radio/?(["\'])#i', '$1/stream/$2', $t );
	return preg_replace( '#<a\b[^>]*href=["\'](?:https?://(?:www\.)?oneberlinmedia\.de)?/(?:fahrinfo|vergleich|werbehinweis|prospekte|fuer-partner|testbericht-einreichen)/?(?:[?\#][^"\']*)?["\'][^>]*>(.*?)</a>#is', '$1', $t );
}
add_filter( 'the_content', function ( $t ) { return hdn_ist_artikel( get_post() ) ? hdn_links( hdn_namen( $t ) ) : $t; }, 100 );
/** „Samstag, 26. Dezember: …“ – das Datum steht schon am Artikel. */
function hdn_ohne_datum( $t ) {
	$t = hdn_namen( $t );
	return preg_replace( '#^(Montag|Dienstag|Mittwoch|Donnerstag|Freitag|Samstag|Sonntag), \d+\. \pL+: #u', '', $t );
}

/** Bild als Adresse und Beschreibung: Beitragsbild, sonst das erste Bild im Text. */
function hdn_bild( $p, $groesse = 'large' ) {
	$id = get_post_thumbnail_id( $p );
	if ( $id ) {
		$b = wp_get_attachment_image_src( $id, $groesse );
		if ( $b ) { return array( $b[0], (string) get_post_meta( $id, '_wp_attachment_image_alt', true ), $b[1] < $b[2] * 1.1 ); }
	}
	if ( preg_match( '#<img\b[^>]*>#i', $p->post_content, $m ) && preg_match( '#\ssrc=["\']([^"\']+)#i', $m[0], $s ) ) {
		$zahl = function ( $n ) use ( $m ) { return preg_match( '#\s' . $n . '=["\'](\d+)#', $m[0], $x ) ? (int) $x[1] : 0; };
		return array( html_entity_decode( $s[1] ), preg_match( '#\salt=["\']([^"\']*)#i', $m[0], $a ) ? html_entity_decode( $a[1] ) : '', $zahl( 'width' ) && $zahl( 'width' ) < $zahl( 'height' ) * 1.1 );
	}
	return null;
}

/** Alle Artikel der Zeitung, neueste zuerst. */
function hdn_artikel() {
	static $liste = null;
	if ( null !== $liste ) { return $liste; }
	$arten  = array_values( array_filter( array( 'post', 'onenews_story', 'onetest_report' ), 'post_type_exists' ) );
	$fest   = array( 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'has_password' => false, 'suppress_filters' => true );
	$liste  = get_posts( $fest + array( 'post_type' => $arten, 'numberposts' => 200 ) );
	$eltern = hdn_magazin_id();
	if ( $eltern ) { $liste = array_merge( $liste, get_posts( $fest + array( 'post_type' => 'page', 'post_parent' => $eltern, 'numberposts' => 100 ) ) ); }
	$liste = array_values( array_filter( $liste, function ( $p ) { return ! get_post_meta( $p->ID, '_hdn_titelkopie', true ); } ) );
	usort( $liste, function ( $a, $b ) { return strcmp( $b->post_date, $a->post_date ); } );
	return $liste;
}

// ---- Darstellung ----

function hdn_adresse( $werte = array() ) { return esc_url( add_query_arg( array_map( 'rawurlencode', $werte ), home_url( '/news/' ) ) ); }
/** Ist das Beitragsbild als KI-Bild gekennzeichnet? */
function hdn_ki( $p ) {
	$id = get_post_thumbnail_id( $p );
	return $id && false !== strpos( (string) wp_get_attachment_caption( $id ), 'KI' );
}
/** Ein Artikel in der Übersicht. $art: aufmacher, foto, text oder zeile. */
/** „Trump: US-Militär hat Kuba angegriffen“ => Spitzmarke „Trump“ und Schlagzeile „US-Militär hat Kuba angegriffen“. */
function hdn_schlagzeile( $p ) {
	$t = html_entity_decode( hdn_titel( $p ), ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '/^([^:]{2,34}): (.{12,})$/us', $t, $m ) ) { return array( $m[1], mb_strtoupper( mb_substr( $m[2], 0, 1 ) ) . mb_substr( $m[2], 1 ) ); }
	return array( '', $t );
}
/** Eine Meldung. Ohne Bild bleibt sie eine reine Schlagzeile. $marke: Rubrik nennen, wenn der Titel keine eigene Spitzmarke hat. */
function hdn_karte( $p, $art = 'text', $h = 'h3', $marke = true ) {
	$bild = 'text' !== $art ? hdn_bild( $p ) : null;
	list( $spitze, $zeile ) = hdn_schlagzeile( $p );
	if ( '' === $spitze && $marke ) { $spitze = hdn_rubriken()[ hdn_rubrik( $p ) ]; }
	$html = '<article class="hdn-a hdn-' . $art . ( $bild ? ' mit-bild' : ' ohne-bild' ) . '">';
	if ( $bild ) {
		$html .= '<div class="hdn-bild' . ( $bild[2] ? ' hoch' : '' ) . '"><img src="' . esc_url( $bild[0] ) . '" alt="' . esc_attr( $bild[1] ) . '"' . ( 'aufmacher' === $art ? '' : ' loading="lazy"' ) . '>' . ( hdn_ki( $p ) ? '<span class="hdn-ki">Symbolbild · KI</span>' : '' ) . '</div>';
	}
	$html  .= '<div class="hdn-t"><' . $h . '><a href="' . esc_url( get_permalink( $p ) ) . '">' . ( '' !== $spitze ? '<span class="hdn-k">' . esc_html( $spitze ) . '<i>: </i></span>' : '' ) . esc_html( $zeile ) . '</a></' . $h . '>';
	$anriss = 'kurz' === $art ? '' : hdn_anriss( $p );
	$html  .= $anriss ? '<p class="hdn-x">' . esc_html( $anriss ) . '</p>' : '';
	return $html . '</div></article>';
}
/** Eine Rubrik auf der Titelseite: eine große Meldung, daneben die übrigen klein. Jede zweite Rubrik ist gespiegelt. */
function hdn_block( $k, $teil, $nr ) {
	foreach ( $teil as $i => $p ) {
		if ( hdn_bild( $p ) ) { unset( $teil[ $i ] ); array_unshift( $teil, $p ); break; }
	}
	$gross = hdn_karte( array_shift( $teil ), 'top', 'h3', false );
	$klein = implode( '', array_map( function ( $p ) { return hdn_karte( $p, 'kurz', 'h3', false ); }, $teil ) );
	return '<section class="hdn-block hdn-block-' . $k . ( $nr % 2 ? ' andersrum' : '' ) . ( $klein ? '' : ' allein' ) . '"><div class="hdn-innen">' . hdn_ueberschrift( $k ) . '<div class="hdn-paar">' . $gross . ( $klein ? '<div class="hdn-reihe">' . $klein . '</div>' : '' ) . '</div></div></section>';
}

/** Zeitungskopf: Datum, Logo, Suche, Rubriken. */
function hdn_kopf( $aktiv = '', $titelseite = false ) {
	$logo  = '<img src="' . esc_url( plugins_url( 'oneberlin-news.png', __FILE__ ) ) . '" alt="OneBerlinNews" width="120" height="120">';
	$logo  = '<a class="hdn-logo" href="' . hdn_adresse() . '">' . $logo . '</a>';
	$menue = '<a href="' . hdn_adresse() . '"' . ( 'start' === $aktiv ? ' aria-current="page"' : '' ) . '>Titelseite</a>';
	foreach ( hdn_rubriken() as $k => $n ) {
		if ( 'oneberlin' === $k || 'leser' === $k ) { continue; } // beide stehen auf der Titelseite
		$menue .= '<a href="' . hdn_adresse( array( 'thema' => $k ) ) . '"' . ( $k === $aktiv ? ' aria-current="page"' : '' ) . '>' . esc_html( $n ) . '</a>';
	}
	foreach ( hdn_boersen() as $k => $b ) {
		$menue .= '<a href="' . esc_url( home_url( $b['pfad'] ) ) . '"' . ( $k === $aktiv ? ' aria-current="page"' : '' ) . '>' . esc_html( $b['name'] ) . '</a>';
	}
	return '<div class="hdn hdn-kopf' . ( $titelseite ? ' gross' : '' ) . '"><div class="hdn-w"><div class="hdn-oben"><p class="hdn-datum">' . esc_html( wp_date( 'l, j. F Y' ) ) . '</p>'
		. ( $titelseite ? '<h1>' . $logo . '</h1>' : $logo )
		. '<form class="hdn-suche" action="' . esc_url( home_url( '/news/' ) ) . '" method="get" role="search"><input type="search" name="suche" value="' . esc_attr( hdn_wert( 'suche' ) ) . '" placeholder="Artikel suchen" aria-label="Artikel suchen" required><button type="submit" aria-label="Suchen"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg></button></form></div></div>'
		. '<nav aria-label="Rubriken"><div class="hdn-w">' . $menue . '</div></nav></div>';
}

/** Live-Sendung aus OneNews. Außerhalb einer Sendung zeigt der Bereich nichts, schaltet sich aber von selbst ein. */
function hdn_live() {
	return shortcode_exists( 'onenews' ) ? '<div class="hdn-live" id="live">' . do_shortcode( '[onenews]' ) . '</div>' : '';
}
function hdn_wetter() {
	$muster = get_page_by_path( 'radio-wetter-berlin', OBJECT, 'wp_block' );
	if ( ! $muster ) { $muster = get_post( 220856 ); }
	return $muster && 'wp_block' === $muster->post_type && 'publish' === $muster->post_status ? '<div class="hdn-wetter">' . do_blocks( $muster->post_content ) . '</div>' : '';
}
function hdn_app() {
	return '<div class="hdn-app hdn-nur-web" id="app"><div class="hdn-w"><img class="hdn-app-logo" src="' . esc_url( plugins_url( 'oneberlin-news.png', __FILE__ ) ) . '" alt="" width="120" height="120" loading="lazy"><div><h2>OneBerlinNews als App</h2><p>Die Zeitung auf deinem Android-Handy. Auf Wunsch meldet sie dir neue Artikel, Updates kommen automatisch.</p></div><div><a class="hdn-btn" href="https://raw.githubusercontent.com/mbverlagberlin-afk/eigener-app-store-auf-webseite/main/news/update/HolDirNews.apk" rel="nofollow">App herunterladen</a><small>Kostenlos, ab Android 8. Auch bei <a href="/app-store/#holdirnews">HolDirApps</a>.</small></div></div></div>';
}

/** Auf die Titelseite kommt nur Frisches (heute und gestern). Ratgeber bleiben. Reicht es nicht, füllen die neuesten auf. */
function hdn_frisch( $alle ) {
	$grenze = wp_date( 'Y-m-d 00:00:00', time() - DAY_IN_SECONDS );
	$frisch = array();
	$aelter = array();
	foreach ( $alle as $p ) {
		if ( 'ratgeber' === hdn_rubrik( $p ) || $p->post_date >= $grenze ) { $frisch[] = $p; } else { $aelter[] = $p; }
	}
	$news = count( array_filter( $frisch, function ( $p ) { return 'ratgeber' !== hdn_rubrik( $p ); } ) );
	return $news >= 8 ? $frisch : array_merge( $frisch, array_slice( $aelter, 0, 8 - $news ) );
}
function hdn_titelseite() {
	$alle    = hdn_frisch( hdn_artikel() );
	$gezeigt = array();
	$nimm    = function ( $zahl, $filter = null ) use ( $alle, &$gezeigt ) {
		$r = array();
		foreach ( $alle as $p ) {
			if ( count( $r ) >= $zahl ) { break; }
			if ( isset( $gezeigt[ $p->ID ] ) || ( $filter && ! $filter( $p ) ) ) { continue; }
			$gezeigt[ $p->ID ] = 1;
			$r[] = $p;
		}
		return $r;
	};
	$foto = function ( $p ) { return hdn_karte( $p, 'foto' ); };
	$html = hdn_kopf( 'start', true ) . '<div class="hdn"><div class="hdn-w">' . hdn_live();
	$news = function ( $p ) { return 'ratgeber' !== hdn_rubrik( $p ); };
	$auf  = $nimm( 1, $news );
	if ( ! $auf ) { $auf = $nimm( 1 ); }
	if ( ! $auf ) { return $html . '<p class="hdn-leer">Noch sind keine Artikel erschienen.</p></div></div>'; }
	$neben = $nimm( 5, function ( $p ) { return ! in_array( hdn_rubrik( $p ), array( 'ratgeber', 'blaulicht', 'oneberlin' ), true ); } );
	$html .= '<div class="hdn-eins"><div class="hdn-auf">' . hdn_karte( $auf[0], 'aufmacher', 'h2' ) . '</div><div class="hdn-links">' . implode( '', array_map( function ( $p ) { return hdn_karte( $p, 'zeile' ); }, $neben ) ) . '</div></div>';
	$nr = 0;
	// Jede Rubrik zeigt ihre neuesten Meldungen der letzten vier Tage.
	$grenze = wp_date( 'Y-m-d 00:00:00', time() - 4 * DAY_IN_SECONDS );
	foreach ( array_keys( hdn_rubriken() ) as $k ) {
		if ( 'horoskop' === $k || 'ratgeber' === $k || 'leser' === $k ) { continue; }
		$teil = array();
		foreach ( hdn_artikel() as $p ) {
			if ( count( $teil ) < 5 && ! isset( $gezeigt[ $p->ID ] ) && $p->post_date >= $grenze && hdn_rubrik( $p ) === $k && ( 'oneberlin' === $k || ! preg_match( '/Weihnachtstag|Heiligabend|Advent/u', $p->post_title ) || $p->post_date >= wp_date( 'Y-m-d 00:00:00' ) ) ) { $gezeigt[ $p->ID ] = 1; $teil[] = $p; }
		}
		if ( 'oneberlin' === $k ) { $html .= hdn_boersen_kasten() . hdn_leser_kasten(); }
		if ( $teil ) { $html .= hdn_block( $k, $teil, $nr++ ); }
	}
	$html .= hdn_horoskop_vorschau() . '<aside class="hdn-rechts"><section class="hdn-ticker" id="hdn-ticker" hidden><h2>Kurz gemeldet</h2><ol></ol></section>' . hdn_wetter() . '</aside>';
	$ratgeber = $nimm( 3, function ( $p ) { return 'ratgeber' === hdn_rubrik( $p ); } );
	if ( $ratgeber ) { $html .= hdn_ueberschrift( 'ratgeber' ) . '<div class="hdn-drei">' . implode( '', array_map( $foto, $ratgeber ) ) . '</div>'; }
	return $html . '</div>' . hdn_app() . '</div>';
}
function hdn_ueberschrift( $k ) {
	return '<div class="hdn-h"><h2>' . esc_html( hdn_rubriken()[ $k ] ) . '</h2><a href="' . hdn_adresse( array( 'thema' => $k ) ) . '" aria-label="Alle Artikel aus ' . esc_attr( hdn_rubriken()[ $k ] ) . '">Alle Artikel</a></div>';
}

add_shortcode( 'holdirnews', function () {
	$suche = hdn_wert( 'suche' );
	$thema = hdn_thema();
	if ( '' === $suche && 'nachrichten' !== $thema && ! isset( hdn_rubriken()[ $thema ] ) ) { return hdn_titelseite(); }
	if ( '' === $suche && 'horoskop' === $thema ) { return hdn_horoskop_seite(); }
	if ( '' === $suche && 'leser' === $thema ) { return hdn_leser_seite(); }
	$treffer = array_values( array_filter( hdn_artikel(), function ( $p ) use ( $suche, $thema ) {
		if ( '' !== $suche ) { return false !== mb_stripos( $p->post_title . ' ' . $p->post_excerpt . ' ' . wp_strip_all_tags( preg_replace( '#<(style|script)\b.*?</\1>#is', '', $p->post_content ) ), $suche ); }
		return 'nachrichten' === $thema ? 'ratgeber' !== hdn_rubrik( $p ) : hdn_rubrik( $p ) === $thema;
	} ) );
	$seite = max( 1, (int) hdn_wert( 'seite' ) );
	$html  = hdn_kopf( '' === $suche ? $thema : '' ) . '<div class="hdn"><div class="hdn-w"><h1 class="hdn-gross">' . ( '' !== $suche ? 'Suche: ' . esc_html( $suche ) : esc_html( 'nachrichten' === $thema ? 'Alle Nachrichten' : hdn_rubriken()[ $thema ] ) ) . '</h1>';
	if ( ! $treffer ) {
		return $html . '<p class="hdn-leer">' . ( '' !== $suche ? 'Dazu haben wir keinen Artikel. Versuch es mit einem anderen Wort.' : 'In dieser Rubrik ist gerade kein Artikel erschienen.' ) . ' <a href="' . hdn_adresse() . '">Zur Titelseite</a></p></div></div>';
	}
	$html .= '<div class="hdn-liste">' . implode( '', array_map( function ( $p ) { return hdn_karte( $p, 'zeile', 'h2', false ); }, array_slice( $treffer, ( $seite - 1 ) * HDN_JE_SEITE, HDN_JE_SEITE ) ) ) . '</div>';
	$basis = '' !== $suche ? array( 'suche' => $suche ) : array( 'thema' => $thema );
	$html .= '<p class="hdn-weiter">' . ( $seite > 1 ? '<a class="hdn-btn" href="' . hdn_adresse( $basis + array( 'seite' => $seite - 1 ) ) . '">Neuere Artikel</a> ' : '' )
		. ( count( $treffer ) > $seite * HDN_JE_SEITE ? '<a class="hdn-btn" href="' . hdn_adresse( $basis + array( 'seite' => $seite + 1 ) ) . '">Ältere Artikel</a>' : '' ) . '</p>';
	return $html . '</div></div>';
} );

add_shortcode( 'holdirnews_kopf', function () {
	$p = get_queried_object();
	// Dieselbe Vorlage zeigt auch Musik und Hörbücher; dort gehört der Zeitungskopf nicht hin.
	return hdn_ist_artikel( $p ) ? hdn_kopf( hdn_rubrik( $p ) ) : '';
} );
add_shortcode( 'holdirnews_rubrik', function () {
	$p = get_queried_object();
	if ( ! hdn_ist_artikel( $p ) ) { return ''; }
	$r = hdn_rubrik( $p );
	return '<p class="hdn-krumen"><a href="' . hdn_adresse() . '">OneBerlinNews</a> <span aria-hidden="true">/</span> <a href="' . hdn_adresse( array( 'thema' => $r ) ) . '">' . esc_html( hdn_rubriken()[ $r ] ) . '</a></p>';
} );
add_shortcode( 'holdirnews_vorspann', function () {
	$p = get_queried_object();
	if ( ! hdn_ist_artikel( $p ) ) { return ''; }
	$name = get_the_author_meta( 'display_name', $p->post_author );
	return ( '' !== trim( $p->post_excerpt ) && hdn_anriss( $p ) ? '<p class="hdn-vorspann">' . esc_html( hdn_anriss( $p ) ) . '</p>' : '' )
		. ( hdn_ki( $p ) ? '<p class="hdn-kihinweis">Bild: Symbolbild, mit KI erzeugt.</p>' : '' )
		. ( $name ? '<p class="hdn-angabe">Von ' . esc_html( $name ) . '</p>' : '' );
} );
add_shortcode( 'holdirnews_mehr', function () { return hdn_mitreden( get_queried_object() ) . hdn_mehr(); } );
/** Weitere Artikel unter einem Beitrag: zuerst aus derselben Rubrik. */
function hdn_mehr() {
	$p = get_queried_object();
	if ( ! hdn_ist_artikel( $p ) ) { return ''; }
	$r     = hdn_rubrik( $p );
	$andere = array_filter( hdn_artikel(), function ( $x ) use ( $p ) { return $x->ID !== $p->ID; } );
	$gleich = array_filter( $andere, function ( $x ) use ( $r ) { return hdn_rubrik( $x ) === $r; } );
	$drei   = array_slice( array_values( array_unique( array_merge( array_values( $gleich ), array_values( $andere ) ), SORT_REGULAR ) ), 0, 3 );
	return $drei ? '<div class="hdn hdn-mehr"><div class="hdn-w"><div class="hdn-h"><h2>Weiterlesen</h2><a href="' . hdn_adresse() . '">Zur Titelseite</a></div><div class="hdn-drei">' . implode( '', array_map( 'hdn_karte', $drei ) ) . '</div></div></div>' : '';
}

/** Magazinseiten bekommen Kopf und Weiterlesen, ihre alten Namen werden ersetzt. */
add_filter( 'the_content', function ( $inhalt ) {
	static $fertig = false;
	$p = get_queried_object();
	if ( $fertig || ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() || ! hdn_ist_artikel( $p ) ) { return $inhalt; }
	$fertig = true;
	$inhalt = preg_replace( '#<a href="/testmagazin/">[^<]*(OneMagazin|OneTest)</a>#', '<a href="' . hdn_adresse( array( 'thema' => 'ratgeber' ) ) . '">&larr; Ratgeber</a>', $inhalt );
	return hdn_kopf( 'ratgeber' ) . $inhalt . hdn_mehr();
}, 99 );

add_action( 'wp_enqueue_scripts', function () {
	if ( hdn_ist_zeitung() || hdn_boerse() ) { wp_enqueue_style( 'holdirnews', plugins_url( 'news.css', __FILE__ ), array(), HDN_VERSION ); }
}, 99 );

/** Der Nachrichten-Ticker im Seitenkopf und das Live-Studio tragen den neuen Namen. */
add_filter( 'render_block', function ( $html, $block ) {
	return isset( $block['blockName'] ) && 'core/html' === $block['blockName'] && strpos( $html, 'id="ob-newsbar"' ) !== false ? str_replace( 'OneNews', 'OneBerlinNews', $html ) : $html;
}, 10, 2 );
add_filter( 'do_shortcode_tag', function ( $html, $tag ) {
	return is_string( $html ) && strpos( $tag, 'onenews' ) === 0 ? str_replace( 'OneNews', 'OneBerlinNews', $html ) : $html;
}, 20, 2 );

/** Die alten Übersichten führen zur Zeitung. Einzelne Artikel behalten ihre Adresse. */
add_action( 'template_redirect', function () {
	$ziel = null;
	if ( preg_match( '#^/blog(/page/\d+)?/?$#', hdn_pfad() ) ) { $ziel = array(); }
	elseif ( preg_match( '#^/testmagazin/?$#', hdn_pfad() ) ) { $ziel = array( 'thema' => 'ratgeber' ); }
	elseif ( is_category() && ! is_feed() ) {
		$s    = (string) get_queried_object()->slug;
		$ziel = array( 'thema' => 'berlin-brandenburg' === $s ? 'berlin' : ( 'nachrichten-aktuelles' === $s ? 'panorama' : 'oneberlin' ) );
	}
	if ( null !== $ziel ) {
		wp_safe_redirect( add_query_arg( $ziel, home_url( '/news/' ) ), 301, 'OneBerlinNews' );
		exit;
	}
}, 1 );

/** Titel im Browser und bei Google für Rubriken und Suche. */
add_filter( 'pre_get_document_title', function ( $t ) {
	if ( ! preg_match( '#^/news/?$#', hdn_pfad() ) ) { return $t; }
	$r = hdn_rubriken();
	if ( '' !== hdn_wert( 'suche' ) ) { return 'Suche – OneBerlinNews'; }
	$th = hdn_thema();
	return 'horoskop' === $th ? 'Horoskop für heute: alle Sternzeichen – OneBerlinNews' : ( isset( $r[ $th ] ) ? $r[ $th ] . ' – OneBerlinNews' : 'OneBerlinNews – Nachrichten aus Berlin, Deutschland und der Welt' );
}, 99 );
add_filter( 'wp_robots', function ( $r ) {
	if ( preg_match( '#^/news/?$#', hdn_pfad() ) && '' !== hdn_wert( 'suche' ) ) { $r['noindex'] = true; }
	return $r;
} );

/** Für die App: die neuesten Artikel. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'holdirnews/v1', '/neu', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
		return array_map( function ( $p ) {
			return array( 'id' => $p->ID, 'zeit' => (int) get_post_time( 'U', true, $p ), 'titel' => html_entity_decode( hdn_titel( $p ), ENT_QUOTES, 'UTF-8' ),
				'text' => hdn_anriss( $p ), 'url' => get_permalink( $p ) );
		}, array_slice( hdn_artikel(), 0, 10 ) );
	} ) );
} );

/* Ansicht in der App: Kopf und Fuß der Webseite ausblenden. Der Browser entscheidet, weil der Zwischenspeicher allen dieselbe Seite liefert. */
add_action( 'wp_head', function () {
	?>
<script>if(/HolDirNewsApp/.test(navigator.userAgent))document.documentElement.classList.add('hdn-in-app')</script>
<style>.hdn-in-app header.wp-block-template-part,.hdn-in-app footer.wp-block-template-part,.hdn-in-app .hdn-nur-web,.hdn-in-app .hdi-nur-web,.hdn-in-app .hdg-nur-web,.hdn-in-app .hdn-logo,.hdn-in-app .woocommerce-store-notice,.hdn-in-app .wordads-tag,.hdn-in-app .onx-slot,.hdn-in-app .onx-overlay,.hdn-in-app .oneradio-bar,.hdn-in-app #oneradio-bar{display:none!important}.hdn-in-app body{padding-bottom:0!important}</style>
	<?php
}, 1 );

/** Kurzmeldungen aus dem Ticker auf der Titelseite. */
add_action( 'wp_footer', function () {
	if ( ! preg_match( '#^/news/?$#', hdn_pfad() ) ) { return; }
	?>
<script>(function(){var k=document.getElementById('hdn-ticker');if(!k)return;var l=k.querySelector('ol');
function lade(){fetch('/wp-json/onenews/v1/live',{cache:'no-store'}).then(function(r){return r.json()}).then(function(j){
var t=(j.ticker||[]).slice(0,6);l.textContent='';t.forEach(function(x){var li=document.createElement('li');li.textContent=String(x.x);l.appendChild(li)});k.hidden=!t.length}).catch(function(){})}
lade();setInterval(lade,60000)})();</script>
	<?php
} );

/* Keine Uhrzeit und kein Datum an Meldungen; das Tagesdatum steht oben im Zeitungskopf. */
add_filter( 'render_block', function ( $html, $block ) {
	$name = isset( $block['blockName'] ) ? $block['blockName'] : '';
	return in_array( $name, array( 'core/post-date', 'core/post-time-to-read' ), true ) && hdn_ist_zeitung() ? '' : $html;
}, 10, 2 );

/* Die Titelmeldung erscheint automatisch auch im Blog. Kurz warten, bis eine ganze Ausgabe veröffentlicht ist. */
add_action( 'transition_post_status', function ( $neu, $alt, $p ) {
	if ( 'publish' === $neu && 'publish' !== $alt && 'onenews_story' === $p->post_type && ! wp_next_scheduled( 'hdn_titel_in_den_blog' ) ) {
		wp_schedule_single_event( time() + 10 * MINUTE_IN_SECONDS, 'hdn_titel_in_den_blog' );
	}
}, 10, 3 );
add_action( 'hdn_titel_in_den_blog', function () {
	$neueste = get_posts( array( 'post_type' => 'onenews_story', 'post_status' => 'publish', 'numberposts' => 1, 'orderby' => 'date', 'order' => 'DESC', 'has_password' => false ) );
	if ( ! $neueste ) { return; }
	$q = $neueste[0];
	if ( get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_hdn_titelkopie', 'meta_value' => $q->ID ) ) ) { return; }
	$kategorie = get_category_by_slug( 'nachrichten-aktuelles' );
	$meta = array( '_hdn_titelkopie' => $q->ID, '_jetpack_dont_email_post_to_subs' => 1 );
	if ( get_post_thumbnail_id( $q ) ) { $meta['_thumbnail_id'] = get_post_thumbnail_id( $q ); }
	// Ohne angemeldeten Benutzer würde WordPress die Quellen-Links beschneiden.
	kses_remove_filters();
	wp_insert_post( wp_slash( array( 'post_type' => 'post', 'post_status' => 'publish', 'post_title' => $q->post_title, 'post_content' => $q->post_content,
		'post_excerpt' => $q->post_excerpt, 'post_author' => $q->post_author, 'post_category' => $kategorie ? array( $kategorie->term_id ) : array(), 'meta_input' => $meta ) ) );
	kses_init();
} );
/* Für Suchmaschinen zählt die Meldung in der Zeitung, nicht die Kopie im Blog. */
add_filter( 'get_canonical_url', function ( $url, $p ) {
	$quelle = (int) get_post_meta( $p->ID, '_hdn_titelkopie', true );
	return $quelle && 'publish' === get_post_status( $quelle ) ? get_permalink( $quelle ) : $url;
}, 10, 2 );

// ---- Abos anlegen und Preise einstellen ----
if ( ! class_exists( 'OBM_Abos' ) ) { require __DIR__ . '/bereich-abos.php'; }
OBM_Abos::bereich( 'news', array( 'name' => 'OneBerlinNews', 'seite' => '/news/' ) );
