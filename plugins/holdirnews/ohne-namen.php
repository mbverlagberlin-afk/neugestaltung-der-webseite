<?php
/**
 * HolDirImmo und HolDirGebraucht gibt es nicht mehr als eigene Namen und Apps.
 * Beide Funktionen gehören zur Zeitung und heißen dort Immobilien und Kleinanzeigen.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Entfernt Logos, Kacheln und App-Werbung der beiden Namen und benennt den Rest um. */
function hdn_ohne_namen( $html ) {
	if ( ! is_string( $html ) || false === stripos( $html, 'holdirimmo' ) && false === stripos( $html, 'holdirgebraucht' ) ) { return $html; }
	$weg = array(
		'~<a class="hd-t" href="#holdir(?:immo|gebraucht)".*?</a>\s*~s',
		'~<section class="hd-w hd-d" id="holdir(?:immo|gebraucht)".*?</section>~s',
		'~<a href="[^"]*/(?:immobilien|markt)/"[^>]*>\s*<img[^>]*holdir(?:immo|gebraucht)-kachel[^>]*>.*?</a>~s',
		'~<div class="hd[gi]-app-band[^"]*" id="app">.*?<div class="hd[gi]-tel">.*?</div>\s*</div>\s*</div>~s',
		'~<div class="hd[gi]-tel"><img[^>]*holdir(?:immo|gebraucht)-vorschau[^>]*></div>~',
		'~<a class="hd[gi]-logo"[^>]*>.*?</a>~s',
		'~<a href="[^"]*/(?:markt|immobilien)/\#app"[^>]*>App</a>~',
		'~<meta (?:property|name)="(?:og|twitter):image(?::[a-z]+)?" content="[^"]*holdir(?:immo|gebraucht)[^"]*"\s*/?>~i',
	);
	$neu = preg_replace( $weg, '', $html );
	if ( null === $neu ) { $neu = $html; }
	$neu = strtr( $neu, array(
		'den Kleinanzeigenmarkt HolDirGebraucht und die Immobilienbörse HolDirImmo' => 'Kleinanzeigen und Immobilien',
		'Dafür gibt es HolDirGebraucht, unseren Kleinanzeigenmarkt für Berlin.' => 'Dafür gibt es die Kleinanzeigen in OneBerlinNews.',
		'Damit HolDirGebraucht für alle fair und sicher bleibt' => 'Damit die Kleinanzeigen für alle fair und sicher bleiben',
		'Kleinanzeigenmarkt HolDirGebraucht'       => 'Kleinanzeigenmarkt von OneBerlinNews',
		'Immobilienbörse HolDirImmo'               => 'Immobilienbörse von OneBerlinNews',
		'HolDirGebraucht – kostenlose Kleinanzeigen' => 'Kostenlose Kleinanzeigen',
		'HolDirImmo – Immobilien kaufen'           => 'Immobilien kaufen',
		'| HolDirImmo'                             => '| OneBerlinNews',
		'| HolDirGebraucht'                        => '| OneBerlinNews',
		'Bei HolDirGebraucht und HolDirImmo'       => 'Bei Kleinanzeigen und Immobilien',
		'Basis-Anzeige bei HolDirImmo'             => 'Basis-Anzeige für Immobilien',
		'Premium bei HolDirImmo'                   => 'Premium für Immobilien',
		'bei HolDirImmo'                           => 'bei OneBerlinNews',
		'bei HolDirGebraucht'                      => 'in den Kleinanzeigen',
		'auf HolDirGebraucht'                      => 'in den Kleinanzeigen',
		'Zu HolDirGebraucht'                       => 'Zu den Kleinanzeigen',
		'Zu HolDirImmo'                            => 'Zu den Immobilien',
		'HolDirGebraucht stellt'                   => 'OneBerlinNews stellt',
		'HolDirGebraucht vermittelt'               => 'OneBerlinNews vermittelt',
		'HolDirImmo vermittelt'                    => 'OneBerlinNews vermittelt',
	) );
	// Adressen und die Kennung der alten Apps im Browser bleiben, sonst laufen dort Seiten nicht mehr.
	$ende = '(?!App|[/_-]|\.apk)';
	$fertig = preg_replace( array( '~(?<![\w/.-])HolDirImmo' . $ende . '~u', '~(?<![\w/.-])HolDirGebraucht' . $ende . '~u' ), array( 'Immobilien', 'Kleinanzeigen' ), $neu );
	return null === $fertig ? $neu : $fertig;
}

/** E-Mails an Anbieter und Käufer. */
add_filter( 'wp_mail', function ( $mail ) {
	foreach ( array( 'subject', 'message' ) as $teil ) {
		if ( isset( $mail[ $teil ] ) ) { $mail[ $teil ] = hdn_ohne_namen( $mail[ $teil ] ); }
	}
	return $mail;
}, 99 );

/** Einmalig: Seiten und Beiträge selbst umstellen. Der alte Stand bleibt als Revision erhalten. */
function hdn_ausraeumen() {
	global $wpdb;
	if ( get_option( 'hdn_ohne_namen' ) || ! add_option( 'hdn_ohne_namen', time(), '', false ) ) { return; }
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('page','post','onenews_story','onetest_report') AND post_status IN ('publish','draft','private') AND CONCAT(post_title,post_content,post_excerpt) REGEXP 'HolDirImmo|HolDirGebraucht|holdirimmo-|holdirgebraucht-'" );
	kses_remove_filters();
	$geaendert = array();
	foreach ( $ids as $id ) {
		$p   = get_post( (int) $id );
		$neu = array();
		foreach ( array( 'post_title', 'post_content', 'post_excerpt' ) as $f ) {
			$t = hdn_ohne_namen( $p->$f );
			if ( $t !== $p->$f ) { $neu[ $f ] = $t; }
		}
		if ( 0 === strpos( $p->post_name, 'holdirgebraucht-' ) ) {
			$neu['post_name'] = wp_unique_post_slug( 'kleinanzeigen-' . substr( $p->post_name, 16 ), $p->ID, $p->post_status, $p->post_type, $p->post_parent );
			add_post_meta( $p->ID, '_wp_old_slug', $p->post_name );
		}
		if ( ! $neu ) { continue; }
		wp_save_post_revision( $p->ID );
		$wpdb->update( $wpdb->posts, $neu, array( 'ID' => $p->ID ) );
		clean_post_cache( $p->ID );
		$geaendert[] = $p->ID;
	}
	kses_init();
	foreach ( $wpdb->get_results( "SELECT post_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE meta_key IN ('jetpack_seo_html_title','advanced_seo_description') AND meta_value REGEXP 'HolDirImmo|HolDirGebraucht'" ) as $m ) {
		add_post_meta( $m->post_id, '_hdn_alt_' . $m->meta_key, wp_slash( $m->meta_value ) );
		update_post_meta( $m->post_id, $m->meta_key, wp_slash( hdn_ohne_namen( $m->meta_value ) ) );
	}
	update_option( 'hdn_ohne_namen', implode( ',', $geaendert ) . ' ', false );
}
add_action( 'init', 'hdn_ausraeumen', 99 );

/** Startseite: Mit vier statt sechs Kacheln stehen je zwei nebeneinander. */
add_action( 'wp_head', function () {
	if ( is_front_page() ) { echo '<style>@media(min-width:700px){#entdecken .obk-g{grid-template-columns:repeat(2,minmax(0,1fr))}}</style>'; }
}, 99 );
