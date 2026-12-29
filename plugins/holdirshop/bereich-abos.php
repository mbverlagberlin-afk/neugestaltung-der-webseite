<?php
/**
 * Abos eines Bereichs anlegen und pflegen wie Produkte: Name, Beschreibung, Bild, Preis, Laufzeit, an oder aus.
 * Dieselbe Datei liegt in jedem Bereichs-Plugin. Geladen wird sie nur einmal, die Prüfung steht im Plugin.
 *
 * Jedes Abo ist ein Shopprodukt mit der Angabe _oba_bereich. Verkauf, Rechnung und Bezahlung macht WooCommerce.
 * „feste“ Abos gab es schon vorher (Kennung = slug des Produkts). „tarife“ liegen in einem anderen Plugin,
 * dort lassen sich nur Name und Preis ändern (Option oba_tarife_{bereich}).
 *
 * Preistafel: [bereich_abos bereich="…"], alle Bereiche: [alle_abos].
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class OBM_Abos {
	const RECHT = 'manage_woocommerce';
	const ZEIT  = array( 'tage' => array( 'Tag', 'Tage' ), 'monate' => array( 'Monat', 'Monate' ), 'jahre' => array( 'Jahr', 'Jahre' ), 'einmalig' => array( 'einmalig', 'einmalig' ) );
	/** Farben der Preiskarten: Name, dunkler Ton (weiße Schrift darauf ist gut lesbar), heller Ton. */
	const FARBEN = array( 'terra' => array( 'Terrakotta', '#A9492B', '#D9703F' ), 'gruen' => array( 'Grün', '#2F6B4F', '#4E9A74' ), 'blau' => array( 'Blau', '#24598C', '#3F8AC9' ), 'beere' => array( 'Beere', '#8E2F5C', '#C7538A' ), 'violett' => array( 'Violett', '#5B3E99', '#8866CF' ), 'nacht' => array( 'Dunkelbraun', '#3A2E26', '#75604F' ) );
	private static $b = array();

	/** name, seite, fest: slug => (n, zeit, fuer, text, leistung), tarife, leistungen: key => Text, anwenden( produkt, leistung, tage ), frei( bestellung, posten, leistung, tage, richtung ) */
	public static function bereich( $k, array $x ) { self::$b[ $k ] = $x + array( 'seite' => '/', 'fest' => array(), 'tarife' => array(), 'leistungen' => array(), 'anwenden' => null, 'frei' => null, 'name_fest' => false, 'hinweis' => '' ); }

	public static function start() {
		add_action( 'admin_menu', array( __CLASS__, 'menue' ) );
		add_action( 'admin_post_oba_speichern', array( __CLASS__, 'speichern' ) );
		add_action( 'admin_post_oba_loeschen', array( __CLASS__, 'loeschen' ) );
		add_action( 'admin_enqueue_scripts', function () { if ( strpos( (string) ( $_GET['page'] ?? '' ), 'abos-' ) === 0 ) { wp_enqueue_media(); } } );
		add_shortcode( 'bereich_abos', array( __CLASS__, 'tafel' ) );
		add_shortcode( 'alle_abos', array( __CLASS__, 'alle' ) );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'nur_mit_konto' ), 10, 2 );
		add_action( 'woocommerce_store_api_validate_add_to_cart', function ( $p ) {
			if ( ! is_user_logged_in() && ( $f = self::abo_zu( $p->get_id() ) ) && ! $f[1]['fest'] ) { throw new Exception( 'Bitte melde dich zuerst an, damit das Abo zu deinem Konto gehört.' ); }
		} );
		add_filter( 'woocommerce_get_price_html', function ( $html, $p ) { return ! is_admin() && $p->meta_exists( '_oba_name' ) && ( $f = self::abo_zu( $p->get_id() ) ) && null !== $f[1]['preis'] ? self::preis_html( $f[1] ) : $html; }, 30, 2 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'bezahlt' ), 50 );
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'bezahlt' ), 50 );
		add_action( 'woocommerce_order_status_refunded', array( __CLASS__, 'zurueckgenommen' ) );
		add_action( 'woocommerce_order_status_cancelled', array( __CLASS__, 'zurueckgenommen' ) );
	}

	// ---------- Abos lesen ----------
	private static function ids( $k ) {
		$da = array( 'publish', 'draft', 'private' );
		$ids = array();
		foreach ( array_keys( self::$b[ $k ]['fest'] ) as $slug ) { $ids = array_merge( $ids, get_posts( array( 'post_type' => 'product', 'name' => $slug, 'post_status' => $da, 'numberposts' => 1, 'fields' => 'ids' ) ) ); }
		return array_values( array_unique( array_merge( $ids, get_posts( array( 'post_type' => 'product', 'post_status' => $da, 'numberposts' => 200, 'fields' => 'ids', 'orderby' => 'ID', 'order' => 'ASC', 'meta_key' => '_oba_bereich', 'meta_value' => $k ) ) ) ) );
	}
	/** Ein Shopprodukt als Abo, mit den Angaben aus dem Plugin, solange im Produkt nichts gespeichert ist. */
	private static function lies( $k, $p ) {
		$f = self::$b[ $k ]['fest'][ $p->get_slug() ] ?? null;
		if ( ! $f && $p->get_meta( '_oba_bereich' ) !== $k ) { return null; }
		$g = function ( $m, $sonst ) use ( $p ) { return $p->meta_exists( '_oba_' . $m ) ? $p->get_meta( '_oba_' . $m ) : $sonst; };
		return array( 'id' => $p->get_id(), 'fest' => (bool) $f, 'name' => (string) $g( 'name', $p->get_name( 'edit' ) ), 'preis' => '' === $p->get_price() ? null : (float) $p->get_price(), 'normal' => '' === $p->get_regular_price() ? null : (float) $p->get_regular_price(),
			'bis' => $p->get_date_on_sale_to() ? $p->get_date_on_sale_to()->getTimestamp() : 0, 'ab' => (int) $g( 'ab', 0 ), 'verlauf' => (array) $g( 'verlauf', array() ), 'etikett' => (string) $g( 'etikett', '' ), 'farbe' => (string) $g( 'farbe', '' ), 'beliebt' => (bool) $g( 'beliebt', false ), 'an' => 'publish' === $p->get_status(),
			'n' => (int) $g( 'n', $f[0] ?? 1 ), 'zeit' => (string) $g( 'zeit', $f[1] ?? 'monate' ), 'fuer' => (string) $g( 'fuer', $f[2] ?? 'privat' ), 'text' => (string) $g( 'text', implode( "\n", $f[3] ?? array() ) ),
			'leistung' => (string) $g( 'leistung', $f[4] ?? '' ), 'platz' => $p->get_menu_order(), 'bild' => (int) $p->get_image_id(), 'link' => $p->get_permalink() );
	}
	public static function abos( $k ) {
		if ( ! isset( self::$b[ $k ] ) || ! function_exists( 'wc_get_product' ) ) { return array(); }
		$l = array();
		foreach ( self::ids( $k ) as $id ) { $p = wc_get_product( $id ); if ( $p && ( $a = self::lies( $k, $p ) ) ) { $l[] = $a; } }
		usort( $l, function ( $x, $y ) { return $x['platz'] <=> $y['platz'] ?: $x['id'] <=> $y['id']; } );
		return $l;
	}
	/** Tarif aus einem anderen Plugin: Name und Preis lassen sich überschreiben. */
	public static function tarif( $k, $t ) {
		$x = self::$b[ $k ]['tarife'][ $t ] ?? null;
		if ( ! $x ) { return null; }
		$o = ( (array) get_option( 'oba_tarife_' . $k, array() ) )[ $t ] ?? array();
		$normal = (float) ( $o['preis'] ?? ( is_callable( $x['preis'] ) ? call_user_func( $x['preis'] ) : $x['preis'] ) );
		$laeuft = isset( $o['angebot'] ) && ( empty( $o['bis'] ) || $o['bis'] > time() );
		return array( 'eigen' => isset( $o['preis'] ), 'name' => $o['name'] ?? $x['name'], 'preis' => $laeuft ? (float) $o['angebot'] : $normal, 'normal' => $normal, 'bis' => $laeuft ? (int) ( $o['bis'] ?? 0 ) : 0, 'ab' => (int) ( $o['ab'] ?? 0 ), 'verlauf' => $o['verlauf'] ?? array(),
			'etikett' => $o['etikett'] ?? '', 'farbe' => $o['farbe'] ?? '', 'beliebt' => ! empty( $o['beliebt'] ), 'text' => $o['text'] ?? $x['text'] ) + $x;
	}

	// ---------- Angebote ----------
	/**
	 * Was darf neben dem Angebotspreis stehen? Durchgestrichen wird nur der niedrigste Preis, den es in den
	 * 30 Tagen vor dem Angebot wirklich gab (§ 11 PAngV). Ohne früheren Preis ist es ein Einführungspreis.
	 */
	public static function angebot( $a ) {
		if ( null === $a['preis'] || null === $a['normal'] || $a['preis'] >= $a['normal'] ) { return null; }
		$ab = $a['ab'] ?: time();
		$tief = null;
		$vor = $ab - 30 * DAY_IN_SECONDS;
		$liste = array_values( $a['verlauf'] );
		foreach ( $liste as $i => $v ) {
			$ende = $liste[ $i + 1 ][0] ?? PHP_INT_MAX;
			if ( null !== $v[1] && $v[0] < $ab && $ende > $vor ) { $tief = null === $tief ? (float) $v[1] : min( $tief, (float) $v[1] ); }
		}
		return array( 'statt' => null !== $tief && $tief > $a['preis'] ? $tief : null, 'neu' => null === $tief, 'spart' => null !== $tief && $tief > $a['preis'] ? $tief - $a['preis'] : 0 );
	}
	/** Preisverlauf fortschreiben. $preis null = nicht im Verkauf. */
	private static function verlauf( $alt, $vorher, $preis, $normal, $bis ) {
		$jetzt = time();
		$l = array_values( array_filter( (array) $alt, function ( $v ) use ( $jetzt ) { return is_array( $v ) && $v[0] <= $jetzt; } ) );
		if ( ! $l && null !== $vorher ) { $l[] = array( 0, $vorher ); }
		$letzter = $l ? end( $l )[1] : null;
		if ( $letzter !== $preis ) { $l[] = array( $jetzt, $preis ); }
		if ( null !== $preis && $bis && $preis < $normal ) { $l[] = array( $bis, $normal ); }
		return array_slice( $l, -40 );
	}
	public static function datum( $t, $mehr = 0 ) { return wp_date( 'j. ', $t + $mehr ) . array( '', 'Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember' )[ (int) wp_date( 'n', $t + $mehr ) ]; }
	private static function preis_html( $a ) {
		$g = self::angebot( $a );
		$h = '<span class="oba-jetzt">' . esc_html( self::euro( $a['preis'] ) ) . '</span>';
		if ( $g && $g['statt'] ) { $h = '<del aria-hidden="true">' . esc_html( self::euro( $g['statt'] ) ) . '</del> <span class="screen-reader-text">Bisher ' . esc_html( self::euro( $g['statt'] ) ) . ', jetzt </span>' . $h; }
		return $h;
	}
	private static function abo_zu( $id ) {
		$p = wc_get_product( $id );
		if ( $p ) { foreach ( self::$b as $k => $x ) { if ( $a = self::lies( $k, $p ) ) { return array( $k, $a ); } } }
		return null;
	}

	public static function dauer( $n, $zeit ) { return 'einmalig' === $zeit ? 'einmalig' : $n . ' ' . self::ZEIT[ $zeit ][ 1 === (int) $n ? 0 : 1 ]; }
	public static function tage( $n, $zeit ) { return 'einmalig' === $zeit ? 0 : ( 'tage' === $zeit ? $n : ( 'jahre' === $zeit ? 365 * $n : 365 * intdiv( $n, 12 ) + 30 * ( $n % 12 ) ) ); }
	/** „4,90“, „1.990“ oder „1990.00“ als Zahl, sonst null. */
	public static function zahl( $t ) {
		$t = preg_replace( '/[\s€]|\x{00A0}/u', '', (string) $t );
		if ( strpos( $t, ',' ) !== false || preg_match( '/^\d{1,3}(\.\d{3})+$/', $t ) ) { $t = str_replace( array( '.', ',' ), array( '', '.' ), $t ); }
		return preg_match( '/^\d{1,6}(\.\d{1,2})?$/', $t ) ? round( (float) $t, 2 ) : null;
	}
	public static function euro( $x ) { return ! $x ? 'Kostenlos' : number_format( $x, floor( $x ) == $x ? 0 : 2, ',', '.' ) . ' €'; }

	// ---------- Verwaltung ----------
	private static function url( $k, $mit = array() ) { return add_query_arg( array( 'page' => 'abos-' . $k ) + $mit, admin_url( 'admin.php' ) ); }
	public static function menue() {
		foreach ( self::$b as $k => $x ) { add_menu_page( $x['name'] . ' Abos', $x['name'] . ' Abos', self::RECHT, 'abos-' . $k, function () use ( $k ) { isset( $_GET['abo'] ) ? self::formular( $k, sanitize_text_field( wp_unslash( $_GET['abo'] ) ) ) : self::liste( $k ); }, 'dashicons-tag', 56 ); }
	}

	private static function liste( $k ) {
		$x = self::$b[ $k ];
		echo '<div class="wrap"><h1 class="wp-heading-inline">' . esc_html( $x['name'] ) . ' Abos</h1> <a class="page-title-action" href="' . esc_url( self::url( $k, array( 'abo' => 'neu' ) ) ) . '">Neues Abo</a><hr class="wp-header-end">';
		if ( ! function_exists( 'wc_get_product' ) ) { echo '<div class="notice notice-error"><p>WooCommerce ist nicht aktiv.</p></div></div>'; return; }
		foreach ( array( 'ok' => 'Gespeichert.', 'weg' => 'Das Abo liegt jetzt im Papierkorb der Produkte.' ) as $q => $t ) { if ( isset( $_GET[ $q ] ) ) { echo '<div class="notice notice-success"><p>' . esc_html( $t ) . '</p></div>'; } }
		if ( $x['hinweis'] ) { echo '<p>' . esc_html( $x['hinweis'] ) . '</p>'; }
		echo '<table class="wp-list-table widefat striped"><thead><tr><th>Name</th><th>Für</th><th>Laufzeit</th><th>Preis</th><th>Status</th><th></th></tr></thead><tbody>';
		$zeile = function ( $ref, $a, $status ) use ( $k ) {
			$u = self::url( $k, array( 'abo' => $ref ) );
			echo '<tr><td><a href="' . esc_url( $u ) . '"><strong>' . esc_html( $a['name'] ) . '</strong></a></td><td>' . ( 'firma' === $a['fuer'] ? 'Unternehmen' : 'Privat' ) . '</td><td>' . esc_html( self::dauer( $a['n'], $a['zeit'] ) ) . '</td><td>' . esc_html( null === $a['preis'] ? 'fehlt' : self::euro( $a['preis'] ) . ( self::angebot( $a ) ? ' im Angebot, sonst ' . self::euro( $a['normal'] ) : '' ) ) . '</td><td>' . esc_html( $status ) . '</td><td><a href="' . esc_url( $u ) . '">Bearbeiten</a></td></tr>';
		};
		$n = 0;
		foreach ( array_keys( $x['tarife'] ) as $t ) { $zeile( 't-' . $t, self::tarif( $k, $t ), 'Eingeschaltet' ); $n++; }
		foreach ( self::abos( $k ) as $a ) { $zeile( $a['id'], $a, $a['an'] ? 'Eingeschaltet' : 'Aus' ); $n++; }
		if ( ! $n ) { echo '<tr><td colspan="6">Noch kein Abo. Lege mit „Neues Abo“ das erste an.</td></tr>'; }
		echo '</tbody></table><p>So zeigst du die eingeschalteten Abos auf einer Seite: <code>[bereich_abos bereich="' . esc_html( $k ) . '"]</code></p></div>';
	}

	private static function formular( $k, $ref ) {
		$x = self::$b[ $k ];
		$tarif = strpos( $ref, 't-' ) === 0 ? substr( $ref, 2 ) : '';
		$a = array( 'id' => 0, 'fest' => false, 'name' => '', 'preis' => null, 'an' => false, 'n' => 1, 'zeit' => 'monate', 'fuer' => 'privat', 'text' => '', 'leistung' => '', 'platz' => 0, 'bild' => 0, 'normal' => null, 'bis' => 0, 'etikett' => '', 'farbe' => '', 'beliebt' => false );
		if ( $tarif ) { $a = self::tarif( $k, $tarif ); } elseif ( 'neu' !== $ref ) { $p = function_exists( 'wc_get_product' ) ? wc_get_product( (int) $ref ) : null; $a = $p ? self::lies( $k, $p ) : null; }
		if ( ! $a ) { echo '<div class="wrap"><p>Dieses Abo gibt es nicht mehr.</p></div>'; return; }
		// Nach einem Fehler stehen die Eingaben wieder da.
		$alt = get_transient( 'oba_form_' . get_current_user_id() );
		$fehler = '';
		if ( isset( $_GET['fehler'] ) && is_array( $alt ) ) { $fehler = $alt['fehler']; $a = $alt['a'] + $a; }
		$fest = ! empty( $a['fest'] );
		echo '<div class="wrap"><h1>' . esc_html( 'neu' === $ref ? 'Neues Abo für ' . $x['name'] : 'Abo bearbeiten' ) . '</h1><p><a href="' . esc_url( self::url( $k ) ) . '">Zurück zur Liste</a></p>';
		if ( $fehler ) { echo '<div class="notice notice-error"><p>' . esc_html( $fehler ) . ' Es wurde nichts gespeichert.</p></div>'; }
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="oba_speichern"><input type="hidden" name="bereich" value="' . esc_attr( $k ) . '"><input type="hidden" name="abo" value="' . esc_attr( $ref ) . '">';
		wp_nonce_field( 'oba_' . $k );
		$tr = function ( $id, $name, $feld, $hilfe = '' ) { echo '<tr><th scope="row"><label for="oba-' . esc_attr( $id ) . '">' . esc_html( $name ) . '</label></th><td>' . $feld . ( $hilfe ? '<p class="description">' . esc_html( $hilfe ) . '</p>' : '' ) . '</td></tr>'; };
		$wahl = function ( $id, $liste, $ist ) { $h = '<select id="oba-' . $id . '" name="' . $id . '">'; foreach ( $liste as $w => $t ) { $h .= '<option value="' . esc_attr( $w ) . '"' . selected( $w, $ist, false ) . '>' . esc_html( $t ) . '</option>'; } return $h . '</select>'; };
		echo '<table class="form-table" role="presentation"><tbody>';
		$tr( 'name', 'Name', '<input class="regular-text" id="oba-name" name="name" required maxlength="120" value="' . esc_attr( $a['name'] ) . '">' );
		$komma = function ( $z ) { return null === $z ? '' : number_format( $z, 2, ',', '' ); };
		$ein = $a['ein'] ?? array( 'preis' => $komma( $a['normal'] ?? $a['preis'] ), 'angebot' => null !== $a['preis'] && $a['preis'] < $a['normal'] ? $komma( $a['preis'] ) : '', 'bis' => $a['bis'] ? wp_date( 'Y-m-d', $a['bis'] ) : '' );
		$tr( 'preis', 'Preis in €', '<input class="small-text" style="width:110px" inputmode="decimal" id="oba-preis" name="preis" required value="' . esc_attr( $ein['preis'] ) . '">', 'Inklusive Umsatzsteuer, zum Beispiel 4,90. Mit 0 ist das Abo kostenlos.' );
		$tr( 'angebot', 'Angebot', '<input class="small-text" style="width:110px" id="oba-angebot" name="angebot" value="' . esc_attr( $ein['angebot'] ) . '"> bis einschließlich <input type="date" aria-label="Angebot gilt bis" name="bis" value="' . esc_attr( $ein['bis'] ) . '">', 'Trage den Angebotspreis ein, zum Beispiel 2,90, oder einen Abzug wie 25 %. Die Ersparnis rechnet das Plugin aus. Nach dem Enddatum gilt wieder der normale Preis. Leer lassen, wenn es kein Angebot gibt.' );
		$tr( 'etikett', 'Aufkleber', '<input class="regular-text" id="oba-etikett" name="etikett" maxlength="24" placeholder="zum Beispiel Winterangebot" value="' . esc_attr( $a['etikett'] ) . '">', 'Erscheint auf der Karte, solange das Angebot läuft.' );
		$tr( 'farbe', 'Farbe der Karte', $wahl( 'farbe', array( '' => 'Automatisch' ) + array_map( function ( $f ) { return $f[0]; }, self::FARBEN ), $a['farbe'] ) );
		echo '<tr><th scope="row">Hervorheben</th><td><label><input type="checkbox" name="beliebt" value="1"' . checked( $a['beliebt'], true, false ) . '> Als „Empfehlung“ zeigen</label></td></tr>';
		$tr( 'text', 'Beschreibung', '<textarea class="large-text" rows="5" id="oba-text" name="text">' . esc_textarea( is_array( $a['text'] ) ? implode( "\n", $a['text'] ) : $a['text'] ) . '</textarea>', 'Was bekommt der Kunde? Eine Zeile je Punkt.' );
		if ( $tarif ) {
			$tr( 'zeit', 'Laufzeit', esc_html( self::dauer( $a['n'], $a['zeit'] ) ), 'Laufzeit und Leistung sind bei diesem Tarif fest eingebaut. Er ist immer eingeschaltet.' );
		} else {
			if ( $fest ) { $tr( 'zeit', 'Laufzeit', esc_html( self::dauer( $a['n'], $a['zeit'] ) ), 'Dieses Abo gab es schon. Für eine andere Laufzeit lege ein neues Abo an.' ); }
			else { $tr( 'n', 'Laufzeit', '<input type="number" class="small-text" min="1" max="999" id="oba-n" name="n" value="' . esc_attr( $a['n'] ) . '"> ' . $wahl( 'zeit', array( 'tage' => 'Tage', 'monate' => 'Monate', 'jahre' => 'Jahre', 'einmalig' => 'einmalig, ohne Laufzeit' ), $a['zeit'] ), 'Das Abo endet von selbst und verlängert sich nicht automatisch.' ); }
			$tr( 'fuer', 'Für', $wahl( 'fuer', array( 'privat' => 'Privat', 'firma' => 'Unternehmen' ), $a['fuer'] ) );
			if ( $x['leistungen'] && ! $fest ) { $tr( 'leistung', 'Wird freigeschaltet', $wahl( 'leistung', array( '' => 'Nichts automatisch, ich mache es selbst' ) + $x['leistungen'], $a['leistung'] ), 'Das passiert automatisch, sobald der Kunde bezahlt hat.' ); }
			elseif ( ! $fest ) { echo '<tr><th scope="row">Freischaltung</th><td>Du bekommst nach jedem Kauf eine E-Mail und schaltest den Kunden selbst frei.</td></tr>'; }
			$b = $a['bild'] ? wp_get_attachment_image_url( $a['bild'], 'thumbnail' ) : '';
			echo '<tr><th scope="row">Bild</th><td><input type="hidden" name="bild" id="oba-bild" value="' . esc_attr( $a['bild'] ) . '"><img id="oba-vorschau" alt="" style="max-width:150px;display:' . ( $b ? 'block' : 'none' ) . '" src="' . esc_url( $b ) . '"><button type="button" class="button" id="oba-waehlen">Bild auswählen</button> <button type="button" class="button-link" id="oba-ohne">Bild entfernen</button></td></tr>';
			$tr( 'platz', 'Reihenfolge', '<input type="number" class="small-text" id="oba-platz" name="platz" value="' . esc_attr( $a['platz'] ) . '">', 'Kleine Zahlen stehen vorne.' );
			echo '<tr><th scope="row">Status</th><td><label><input type="checkbox" name="an" value="1"' . checked( $a['an'], true, false ) . '> Eingeschaltet, Kunden können es kaufen</label></td></tr>';
		}
		echo '</tbody></table>';
		submit_button( 'Speichern' );
		echo '</form>';
		if ( ! $tarif && $a['id'] && ! $fest ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" onsubmit="return confirm(\'Dieses Abo in den Papierkorb legen?\')"><input type="hidden" name="action" value="oba_loeschen"><input type="hidden" name="bereich" value="' . esc_attr( $k ) . '"><input type="hidden" name="abo" value="' . (int) $a['id'] . '">';
			wp_nonce_field( 'oba_' . $k );
			echo '<button class="button-link-delete button-link">Abo löschen</button></form>';
		}
		echo '<script>(function(){var w=document.getElementById("oba-waehlen");if(!w)return;var f,b=document.getElementById("oba-bild"),v=document.getElementById("oba-vorschau");w.onclick=function(){f=f||wp.media({title:"Bild auswählen",multiple:false,library:{type:"image"}});f.off("select").on("select",function(){var a=f.state().get("selection").first().toJSON();b.value=a.id;v.src=(a.sizes&&a.sizes.thumbnail||a).url;v.style.display="block"});f.open()};document.getElementById("oba-ohne").onclick=function(){b.value=0;v.style.display="none"}})();</script></div>';
	}

	private static function pruefe() {
		$k = isset( $_POST['bereich'] ) ? sanitize_key( $_POST['bereich'] ) : '';
		if ( ! isset( self::$b[ $k ] ) || ! current_user_can( self::RECHT ) || ! function_exists( 'wc_get_product' ) ) { wp_die( 'Dafür fehlt dir die Berechtigung.', '', array( 'response' => 403 ) ); }
		check_admin_referer( 'oba_' . $k );
		return $k;
	}
	private static function geh( $url ) { wp_safe_redirect( $url ); exit; }

	public static function speichern() {
		$k = self::pruefe();
		$x = self::$b[ $k ];
		$t = function ( $n ) { return isset( $_POST[ $n ] ) && is_string( $_POST[ $n ] ) ? trim( wp_unslash( $_POST[ $n ] ) ) : ''; };
		$ref = sanitize_text_field( $t( 'abo' ) );
		$a = array( 'name' => mb_substr( sanitize_text_field( $t( 'name' ) ), 0, 120 ), 'text' => sanitize_textarea_field( $t( 'text' ) ), 'fuer' => 'firma' === $t( 'fuer' ) ? 'firma' : 'privat', 'n' => max( 1, min( 999, (int) $t( 'n' ) ) ), 'zeit' => isset( self::ZEIT[ $t( 'zeit' ) ] ) ? $t( 'zeit' ) : 'monate',
			'leistung' => isset( $x['leistungen'][ $t( 'leistung' ) ] ) ? $t( 'leistung' ) : '', 'bild' => absint( $t( 'bild' ) ), 'platz' => (int) $t( 'platz' ), 'an' => ! empty( $_POST['an'] ),
			'etikett' => mb_substr( sanitize_text_field( $t( 'etikett' ) ), 0, 24 ), 'farbe' => isset( self::FARBEN[ $t( 'farbe' ) ] ) ? $t( 'farbe' ) : '', 'beliebt' => ! empty( $_POST['beliebt'] ),
			'ein' => array( 'preis' => sanitize_text_field( $t( 'preis' ) ), 'angebot' => sanitize_text_field( $t( 'angebot' ) ), 'bis' => sanitize_text_field( $t( 'bis' ) ) ) );
		$halt = function ( $text ) use ( $k, $ref, $a ) { set_transient( 'oba_form_' . get_current_user_id(), array( 'fehler' => $text, 'a' => $a ), 600 ); self::geh( self::url( $k, array( 'abo' => $ref, 'fehler' => 1 ) ) ); };
		$z = self::zahl( $a['ein']['preis'] );
		$s = null;
		$bis = 0;
		if ( '' === $a['name'] ) { $halt( 'Bitte gib einen Namen ein.' ); }
		if ( null === $z ) { $halt( 'Der Preis ist keine gültige Zahl.' ); }
		if ( '' !== $a['ein']['angebot'] ) {
			$s = preg_match( '/^(\d{1,2}(?:[.,]\d)?)\s*%$/', $a['ein']['angebot'], $m ) ? round( $z * ( 100 - (float) str_replace( ',', '.', $m[1] ) ) / 100, 2 ) : self::zahl( $a['ein']['angebot'] );
			if ( null === $s || $s >= $z ) { $halt( 'Das Angebot muss ein kleinerer Preis oder ein Abzug in Prozent sein.' ); }
			if ( '' !== $a['ein']['bis'] ) {
				$d = DateTime::createFromFormat( '!Y-m-d', $a['ein']['bis'], wp_timezone() );
				$bis = $d ? $d->setTime( 23, 59, 59 )->getTimestamp() : 0;
				if ( $bis <= time() ) { $halt( 'Das Ende des Angebots liegt in der Vergangenheit.' ); }
			}
		}
		$gilt = $s ?? $z;

		if ( strpos( $ref, 't-' ) === 0 ) {
			$tarif = substr( $ref, 2 );
			if ( ! isset( $x['tarife'][ $tarif ] ) ) { self::geh( self::url( $k ) ); }
			$o = (array) get_option( 'oba_tarife_' . $k, array() );
			$war = self::tarif( $k, $tarif );
			$neu = array( 'name' => $a['name'], 'preis' => $z, 'etikett' => $a['etikett'], 'farbe' => $a['farbe'], 'beliebt' => $a['beliebt'], 'text' => array_values( array_filter( array_map( 'trim', explode( "\n", $a['text'] ) ) ) ), 'verlauf' => self::verlauf( $war['verlauf'], $war['preis'], $gilt, $z, $bis ) );
			if ( null !== $s ) { $neu += array( 'angebot' => $s, 'bis' => $bis, 'ab' => $war['ab'] && $war['preis'] === $s && $war['preis'] < $war['normal'] ? $war['ab'] : time() ); }
			$o[ $tarif ] = $neu;
			update_option( 'oba_tarife_' . $k, $o );
			self::geh( self::url( $k, array( 'ok' => 1 ) ) );
		}

		$p = 'neu' === $ref ? new WC_Product_Simple() : wc_get_product( (int) $ref );
		$war = $p && $p->get_id() ? self::lies( $k, $p ) : null;
		if ( ! $p || ( $p->get_id() && ! $war ) ) { self::geh( self::url( $k ) ); }
		$fest = $war && $war['fest'];
		if ( ! $war ) { $p->set_virtual( true ); $p->set_sold_individually( true ); $p->set_catalog_visibility( 'hidden' ); $p->update_meta_data( '_oba_bereich', $k ); }
		if ( ! $fest && $x['anwenden'] ) {
			$text = call_user_func( $x['anwenden'], $p, $a['leistung'], $a['n'], $a['zeit'] );
			if ( is_string( $text ) && '' !== $text ) { $halt( $text ); }
		}
		// Das Partnernetzwerk erkennt seine alten Produkte am Namen. Dort ändert sich nur der angezeigte Name.
		if ( ! ( $fest && $x['name_fest'] ) ) { $p->set_name( $a['name'] ); }
		$p->update_meta_data( '_oba_name', $a['name'] );
		$p->set_regular_price( (string) $z );
		$p->set_sale_price( null === $s ? '' : (string) $s );
		$p->set_date_on_sale_from( '' );
		$p->set_date_on_sale_to( $bis ? $bis : '' );
		$p->update_meta_data( '_oba_ab', null === $s ? 0 : ( $war && $war['ab'] && $war['preis'] === $s && $war['preis'] < $war['normal'] ? $war['ab'] : time() ) );
		$p->update_meta_data( '_oba_verlauf', self::verlauf( $war['verlauf'] ?? array(), $war && $war['an'] ? $war['preis'] : null, $a['an'] ? $gilt : null, $z, $bis ) );
		foreach ( array( 'text', 'fuer', 'etikett', 'farbe', 'beliebt' ) as $m ) { $p->update_meta_data( '_oba_' . $m, $a[ $m ] ); }
		if ( ! $fest ) { foreach ( array( 'n', 'zeit', 'leistung' ) as $m ) { $p->update_meta_data( '_oba_' . $m, $a[ $m ] ); } }
		$zeilen = array_filter( array_map( 'trim', explode( "\n", $a['text'] ) ) );
		$p->set_short_description( $zeilen ? '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $zeilen ) ) . '</li></ul>' : '' );
		$p->set_image_id( $a['bild'] && wp_attachment_is_image( $a['bild'] ) ? $a['bild'] : '' );
		$p->set_menu_order( $a['platz'] );
		$p->set_status( $a['an'] ? 'publish' : 'draft' );
		$p->save();
		self::geh( self::url( $k, array( 'ok' => 1 ) ) );
	}
	public static function loeschen() {
		$k = self::pruefe();
		$p = wc_get_product( absint( $_POST['abo'] ?? 0 ) );
		$a = $p ? self::lies( $k, $p ) : null;
		if ( $a && ! $a['fest'] ) { $p->delete( false ); self::geh( self::url( $k, array( 'weg' => 1 ) ) ); }
		self::geh( self::url( $k ) );
	}

	// ---------- Kauf ----------
	public static function nur_mit_konto( $ok, $id ) {
		if ( ! $ok || is_user_logged_in() || ! ( $f = self::abo_zu( $id ) ) || $f[1]['fest'] ) { return $ok; }
		wc_add_notice( 'Bitte melde dich zuerst an, damit das Abo zu deinem Konto gehört.', 'error' );
		return false;
	}
	/** Selbst angelegte Abos einer Bestellung. Feste Abos schaltet ihr eigenes Plugin frei. */
	private static function posten( $o ) {
		$l = array();
		foreach ( $o->get_items() as $i ) { $f = self::abo_zu( $i->get_product_id() ); if ( $f && ! $f[1]['fest'] ) { $l[] = array( $f[0], $f[1], $i ); } }
		return $l;
	}
	public static function bezahlt( $id ) {
		$o = wc_get_order( $id );
		if ( ! $o || $o->get_meta( '_oba_fertig' ) || ! ( $l = self::posten( $o ) ) ) { return; }
		$o->update_meta_data( '_oba_fertig', 'ja' );
		$o->save();
		foreach ( $l as list( $k, $a, $i ) ) {
			$tage = self::tage( $a['n'], $a['zeit'] );
			// Festhalten, was gekauft wurde. Spätere Änderungen am Abo ändern den Kauf nicht.
			foreach ( array( 'leistung' => $a['leistung'], 'tage' => $tage, 'n' => $a['n'], 'zeit' => $a['zeit'] ) as $m => $w ) { $i->update_meta_data( '_oba_' . $m, $w ); }
			$i->save();
			$x = self::$b[ $k ];
			$auto = $a['leistung'] && ( ! $x['frei'] || call_user_func( $x['frei'], $o, $i, 1 ) );
			$bis = $tage ? ' Läuft bis ' . wp_date( 'd.m.Y', time() + $tage * DAY_IN_SECONDS ) . '.' : '';
			$text = $x['name'] . ' „' . $a['name'] . '“ bezahlt.' . $bis . ( $auto ? ' Wird automatisch freigeschaltet.' : ' Bitte von Hand freischalten.' );
			$o->add_order_note( $text );
			wp_mail( get_option( 'admin_email' ), 'Neues Abo: ' . $x['name'] . ' – ' . $a['name'], $text . "\n\nBestellung " . $o->get_order_number() . "\nKunde: " . trim( $o->get_formatted_billing_full_name() . ' ' . $o->get_billing_company() ) . "\n" . $o->get_billing_email() );
		}
	}
	public static function zurueckgenommen( $id ) {
		$o = wc_get_order( $id );
		if ( ! $o || 'ja' !== $o->get_meta( '_oba_fertig' ) ) { return; }
		$o->update_meta_data( '_oba_fertig', 'zurück' );
		$o->save();
		foreach ( self::posten( $o ) as list( $k, $a, $i ) ) {
			$x = self::$b[ $k ];
			$auto = $i->get_meta( '_oba_leistung' ) && $x['frei'] && call_user_func( $x['frei'], $o, $i, -1 );
			$text = $x['name'] . ' „' . $a['name'] . '“ zurückgenommen.' . ( $auto ? ' Die Freischaltung wurde beendet.' : ' Bitte die Freischaltung von Hand beenden.' );
			$o->add_order_note( $text );
			wp_mail( get_option( 'admin_email' ), 'Abo zurückgenommen: ' . $x['name'], $text . "\n\nBestellung " . $o->get_order_number() );
		}
	}

	// ---------- Preistafel ----------
	public static function tafel( $a ) {
		$a = shortcode_atts( array( 'bereich' => '', 'fuer' => '' ), $a );
		$k = sanitize_key( $a['bereich'] );
		if ( ! isset( self::$b[ $k ] ) ) { return ''; }
		$x = self::$b[ $k ];
		$karten = '';
		$alle = array();
		foreach ( array_keys( $x['tarife'] ) as $t ) { $y = self::tarif( $k, $t ); $alle[] = $y + array( 'an' => true, 'bild' => 0, 'link' => home_url( $x['seite'] ), 'knopf' => $x['knopf'] ?? 'Auswählen' ); }
		foreach ( self::abos( $k ) as $y ) { $alle[] = $y; }
		$nr = 0;
		foreach ( $alle as $y ) {
			if ( ! $y['an'] || null === $y['preis'] || ( $a['fuer'] && $a['fuer'] !== $y['fuer'] ) ) { continue; }
			$karten .= self::karte( $y, array_keys( self::FARBEN )[ $nr++ % count( self::FARBEN ) ] );
		}
		return $karten ? self::stil() . '<div class="oba"><div class="oba-reihe">' . $karten . '</div><p class="oba-klein">Preise inkl. gesetzlicher Umsatzsteuer. Einmalige Zahlung, keine automatische Verlängerung.</p></div>' : '';
	}
	private static function karte( $y, $farbe ) {
		$f = self::FARBEN[ $y['farbe'] ?: $farbe ] ?? self::FARBEN['terra'];
		$g = self::angebot( $y );
		$zeilen = array_filter( array_map( 'trim', is_array( $y['text'] ) ? $y['text'] : explode( "\n", $y['text'] ) ) );
		$monate = 'jahre' === $y['zeit'] ? 12 * $y['n'] : ( 'monate' === $y['zeit'] ? $y['n'] : 0 );
		$unter = array();
		if ( $g && $g['neu'] && $y['bis'] ) { $unter[] = 'Einführungspreis bis ' . self::datum( $y['bis'] ) . ', danach ' . self::euro( $y['normal'] ); }
		elseif ( $g && $y['bis'] ) { $unter[] = 'Nur bis ' . self::datum( $y['bis'] ); }
		if ( $g && $g['statt'] ) { $unter[] = 'Bisher ' . self::euro( $g['statt'] ) . ' (niedrigster Preis der letzten 30 Tage)'; }
		if ( $monate > 1 && $y['preis'] ) { $unter[] = 'Das sind ' . number_format( $y['preis'] / $monate, 2, ',', '.' ) . ' € im Monat'; }
		return '<article class="oba-karte' . ( $y['beliebt'] ? ' oba-beliebt' : '' ) . '" style="--d:' . $f[1] . ';--h:' . $f[2] . '">'
			. '<div class="oba-kopf">' . ( $y['bild'] ? wp_get_attachment_image( $y['bild'], 'medium_large', false, array( 'alt' => '' ) ) : '' )
			. '<div class="oba-zeile"><span>' . ( 'firma' === $y['fuer'] ? 'Für Unternehmen' : 'Für Privat' ) . '</span>' . ( $g && $y['etikett'] ? '<b class="oba-etikett">' . esc_html( $y['etikett'] ) . '</b>' : ( $y['beliebt'] ? '<b class="oba-etikett">Empfehlung</b>' : '' ) ) . '</div>'
			. '<h3>' . esc_html( $y['name'] ) . '</h3><p class="oba-preis">' . self::preis_html( $y ) . ' <span class="oba-dauer">' . esc_html( ( 'einmalig' === $y['zeit'] ? '' : 'für ' ) . self::dauer( $y['n'], $y['zeit'] ) ) . '</span></p>'
			. ( $g && $g['spart'] ? '<p class="oba-spart">Du sparst ' . esc_html( self::euro( $g['spart'] ) ) . '</p>' : '' ) . '</div>'
			. '<div class="oba-inhalt">' . ( $zeilen ? '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $zeilen ) ) . '</li></ul>' : '' )
			. ( $unter ? '<p class="oba-unter">' . implode( '<br>', array_map( 'esc_html', $unter ) ) . '</p>' : '' )
			. '<a class="oba-knopf" href="' . esc_url( $y['link'] ) . '" aria-label="' . esc_attr( $y['name'] . ' auswählen' ) . '">' . esc_html( $y['knopf'] ?? 'Auswählen' ) . '</a></div></article>';
	}
	public static function alle( $a ) {
		$a = shortcode_atts( array( 'fuer' => '' ), $a );
		$h = '';
		foreach ( self::$b as $k => $x ) { $t = self::tafel( array( 'bereich' => $k, 'fuer' => $a['fuer'] ) ); if ( $t ) { $h .= '<section class="oba-bereich" id="' . esc_attr( $k ) . '"><h2>' . esc_html( $x['name'] ) . '</h2>' . $t . '</section>'; } }
		return $h;
	}
	private static function stil() {
		static $da = false;
		if ( $da ) { return ''; }
		$da = true;
		return '<style>.oba{color:#3A2E26}.oba-reihe{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,250px),1fr));gap:22px}.oba .oba-karte{display:flex;flex-direction:column;background:#FFFDF8;border-radius:20px;overflow:hidden;box-shadow:0 6px 22px rgba(58,46,38,.13)}.oba .oba-beliebt{outline:4px solid #EACB94}.oba-kopf{background:radial-gradient(circle at 100% 0,var(--h) 0,var(--d) 62%);background-color:var(--d);color:#fff;padding:22px 24px 24px}.oba-kopf img{display:block;width:calc(100% + 48px);max-width:none;height:auto;aspect-ratio:16/9;object-fit:cover;margin:-22px -24px 18px}.oba-zeile{display:flex;justify-content:space-between;align-items:center;gap:10px;min-height:30px;font-size:.88rem}.oba-etikett{background:#FFD978;color:#3A2E26;border-radius:999px;padding:4px 13px;font-size:.85rem}.oba .oba-kopf h3{color:#fff;margin:10px 0 12px;font-size:1.5rem;line-height:1.2}.oba .oba-preis{margin:0;line-height:1.1}.oba-jetzt{font-size:2.6rem;font-weight:800;letter-spacing:-.02em;white-space:nowrap}.oba-kopf del{font-size:1.25rem;color:#fff;margin-right:6px}.oba-dauer{font-size:1rem;white-space:nowrap}.oba .oba-spart{display:inline-block;margin:14px 0 0;background:#fff;color:var(--d);font-weight:800;border-radius:999px;padding:6px 16px}.oba-inhalt{display:flex;flex-direction:column;flex:1;padding:20px 24px 24px}.oba .oba-inhalt ul{list-style:none;margin:0 0 16px;padding:0}.oba .oba-inhalt li{position:relative;padding:5px 0 5px 28px}.oba .oba-inhalt li:before{content:"";position:absolute;left:4px;top:.72em;width:12px;height:6px;border:solid var(--d);border-width:0 0 3px 3px;transform:rotate(-45deg)}.oba .oba-unter{margin:auto 0 0;font-size:.88rem;color:#6B5B4E}.oba .oba-knopf{display:block;margin-top:auto;padding:14px 20px;border-radius:999px;background:var(--d);color:#fff;font-weight:700;text-align:center;text-decoration:none}.oba .oba-unter+.oba-knopf{margin-top:16px}.oba .oba-knopf:hover,.oba .oba-knopf:focus-visible{background:#3A2E26;color:#fff}.oba-klein{font-size:.85rem;color:#6B5B4E}.oba-bereich{margin:48px 0}.oba .oba-karte{padding:0!important;border:0!important;margin:0!important;max-width:none!important}.oba .oba-kopf,.oba .oba-kopf h3,.oba .oba-kopf p:not(.oba-spart),.oba .oba-kopf .oba-jetzt,.oba .oba-kopf .oba-dauer,.oba .oba-kopf del{color:#fff!important}.oba .oba-kopf .oba-spart{color:var(--d)!important}.oba .oba-kopf .oba-etikett{color:#3A2E26!important}</style>';
	}

	// ---------- Hilfen für die Bereiche ----------
	/** Eigenen Preis eines Tarifs im Warenkorb setzen. Kostenlose Leistungen (hdp) bleiben kostenlos. */
	public static function warenkorb( $k, callable $finde ) {
		add_action( 'woocommerce_before_calculate_totals', function ( $cart ) use ( $k, $finde ) {
			foreach ( $cart->get_cart() as $item ) {
				if ( ! empty( $item['hdp'] ) || ! empty( $item['oba_eigen'] ) ) { continue; }
				$t = self::tarif( $k, (string) $finde( $item ) );
				if ( $t && $t['eigen'] ) { $item['data']->set_price( $t['preis'] ); }
			}
		}, 30 );
	}
	/** In fertigem HTML Namen und Preis austauschen: $1 vor dem Namen, $2 dahinter, dann der Preis. „kostenlos“ bleibt stehen. */
	public static function ersetze( $html, $muster, $name, $preis, $kurz = false ) {
		return preg_replace_callback( '~' . $muster . '(?:\d[\d.,]*(?:\s|&nbsp;|\x{00A0})*(?:€|&euro;)|(?=[Kk]ostenlos))~u', function ( $m ) use ( $name, $preis, $kurz ) {
			return $m[1] . esc_html( $name ) . $m[2] . ( preg_match( '~\d~', substr( $m[0], strlen( $m[1] ) + strlen( $m[2] ) ) ) && ! preg_match( '~[Kk]ostenlos$~', $m[0] ) && preg_match( '~(?:€|&euro;)$~u', $m[0] ) ? ( $preis ? number_format( $preis, $kurz && floor( $preis ) == $preis ? 0 : 2, ',', '.' ) . ' €' : 'Kostenlos' ) : '' );
		}, $html ) ?? $html;
	}
	/** Angaben eines vorhandenen Produkts übernehmen, an denen das andere Plugin die Leistung erkennt. Gibt einen Fehlertext oder '' zurück. */
	public static function vorlage( $p, $slug, $tage ) {
		foreach ( $p->get_meta_data() as $m ) { if ( strpos( $m->key, '_obs' ) === 0 ) { $p->delete_meta_data( $m->key ); } }
		if ( ! $slug ) { return ''; }
		if ( ! $tage ) { return 'Für die automatische Freischaltung braucht das Abo eine Laufzeit.'; }
		$ids = get_posts( array( 'post_type' => 'product', 'name' => $slug, 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => 1, 'fields' => 'ids' ) );
		$v = $ids ? wc_get_product( $ids[0] ) : null;
		$n = false;
		foreach ( $v ? $v->get_meta_data() : array() as $m ) {
			if ( strpos( $m->key, '_obs' ) !== 0 ) { continue; }
			$lauf = (bool) preg_match( '/_days$/', $m->key );
			$p->update_meta_data( $m->key, $lauf ? $tage : $m->value );
			$n = $n || $lauf;
		}
		return $n ? '' : 'Diese Freischaltung klappt nicht automatisch, weil die Vorlage im Shop fehlt. Wähle „Nichts automatisch“.';
	}
}
OBM_Abos::start();
