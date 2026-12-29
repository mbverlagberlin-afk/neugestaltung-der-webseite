<?php
/**
 * Leserbeteiligung: Reaktionen und Kommentare unter jeder Meldung und der Leser-Ticker.
 * Beiträge erscheinen sofort. Schutz: keine Links, Wortfilter, Mengenbremse, Melde-Knopf.
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

const HDN_REAKTIONEN = array( 'traurig' => 'Traurig', 'herz' => 'Gefällt mir' );

add_action( 'init', function () {
	register_post_type( 'hdn_leserpost', array(
		'labels'        => array( 'name' => 'Leserpost', 'singular_name' => 'Leserbeitrag', 'menu_name' => 'Leserpost', 'all_items' => 'Alle Leserbeiträge', 'edit_item' => 'Leserbeitrag bearbeiten' ),
		'public'        => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_position' => 3, 'menu_icon' => 'dashicons-megaphone',
		'supports'      => array( 'title', 'editor', 'thumbnail' ),
	) );
} );

/** Absender nur als nicht umkehrbarer Kurzwert, für die Mengenbremse. */
function hdn_absender() {
	return substr( wp_hash( isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : '' ), 0, 16 );
}
function hdn_bremse( $art, $hoechstens, $dauer ) {
	$k = 'hdn_b_' . $art . '_' . hdn_absender();
	$n = (int) get_transient( $k );
	if ( $n >= $hoechstens ) { return false; }
	set_transient( $k, $n + 1, $dauer );
	return true;
}
const HDN_EMOJIS = array( '👍', '❤️', '😂', '😮', '😢', '😠', '👏', '🔥' );

/** Besteht der Text nur aus Emojis (und Leerzeichen)? */
function hdn_nur_emoji( $text ) {
	$bild = '\\x{1F000}-\\x{1FAFF}\\x{2600}-\\x{27BF}\\x{2B00}-\\x{2BFF}\\x{203C}\\x{2049}';
	return (bool) preg_match( '/[' . $bild . ']/u', $text ) && (bool) preg_match( '/^[' . $bild . '\\x{FE0F}\\x{200D}\\x{20E3}\\x{E0020}-\\x{E007F}\\s]+$/u', $text );
}
/** Gibt den Grund zurück, warum ein Text nicht erscheinen darf, sonst ''. */
function hdn_pruefe( $name, $text, $laenge ) {
	if ( mb_strlen( $name ) < 2 || mb_strlen( $name ) > 40 ) { return 'Bitte gib einen Namen mit 2 bis 40 Zeichen an.'; }
	if ( mb_strlen( $text ) < ( hdn_nur_emoji( $text ) ? 1 : 3 ) || mb_strlen( $text ) > $laenge ) { return 'Bitte schreib zwischen 3 und ' . $laenge . ' Zeichen.'; }
	$alles = $name . ' ' . $text;
	if ( preg_match( '#https?://|www\.|\b[\w-]+\.(de|com|net|org|ru|info|biz|io|xyz|shop|online)\b#iu', $alles ) ) { return 'Links sind nicht erlaubt.'; }
	if ( preg_match( '#\b(arschloch|fotze|hurensohn|wichser|schlampe|missgeburt|nigger|kanake|sieg heil|heil hitler|fick dich|viagra|casino)#iu', $alles ) ) { return 'So kann der Beitrag nicht erscheinen. Bitte bleib sachlich.'; }
	if ( function_exists( 'wp_check_comment_disallowed_list' ) && wp_check_comment_disallowed_list( $name, '', '', $text, '', '' ) ) { return 'So kann der Beitrag nicht erscheinen. Bitte bleib sachlich.'; }
	return '';
}
function hdn_fehler( $text ) { return new WP_Error( 'hdn', $text, array( 'status' => 400 ) ); }
/** Meldungen und ihre Blogkopien teilen sich Kommentare und Reaktionen. */
function hdn_ziel( $id ) {
	$quelle = (int) get_post_meta( $id, '_hdn_titelkopie', true );
	$id     = $quelle ? $quelle : (int) $id;
	$p      = get_post( $id );
	return $p && 'publish' === $p->post_status && '' === $p->post_password && hdn_ist_artikel( $p ) ? $id : 0;
}

/** Foto prüfen, verkleinern, Aufnahmedaten entfernen, unter Zufallsnamen ablegen. */
function hdn_foto( $datei, $post_id ) {
	if ( UPLOAD_ERR_OK !== $datei['error'] || $datei['size'] > 8 * MB_IN_BYTES ) { return hdn_fehler( 'Das Foto ist zu groß (höchstens 8 MB).' ); }
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$info   = @getimagesize( $datei['tmp_name'] );
	$typen  = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp' );
	if ( ! $info || ! isset( $typen[ $info['mime'] ] ) ) { return hdn_fehler( 'Bitte nur Fotos (JPG, PNG oder WebP).' ); }
	$datei['name'] = 'leser-' . strtolower( wp_generate_password( 20, false ) ) . '.' . $typen[ $info['mime'] ];
	$bild = wp_get_image_editor( $datei['tmp_name'] );
	if ( is_wp_error( $bild ) ) { return hdn_fehler( 'Das Foto konnte nicht gelesen werden.' ); }
	$bild->maybe_exif_rotate();
	$bild->resize( 1600, 1600 );
	$neu = $bild->save( $datei['tmp_name'] . '-klein.' . $typen[ $info['mime'] ], $info['mime'] );
	if ( is_wp_error( $neu ) ) { return hdn_fehler( 'Das Foto konnte nicht verarbeitet werden.' ); }
	if ( class_exists( 'Imagick' ) ) {
		try { $i = new Imagick( $neu['path'] ); $i->stripImage(); $i->writeImage( $neu['path'] ); $i->clear(); } catch ( Exception $e ) { return hdn_fehler( 'Das Foto konnte nicht verarbeitet werden.' ); }
	}
	$ablage = wp_handle_sideload( array( 'name' => $datei['name'], 'type' => $info['mime'], 'tmp_name' => $neu['path'], 'error' => 0, 'size' => filesize( $neu['path'] ) ), array( 'test_form' => false ) );
	if ( isset( $ablage['error'] ) ) { return hdn_fehler( 'Das Foto konnte nicht gespeichert werden.' ); }
	$anhang = wp_insert_attachment( array( 'post_mime_type' => $ablage['type'], 'post_title' => 'Leserfoto', 'post_status' => 'inherit' ), $ablage['file'], $post_id );
	wp_update_attachment_metadata( $anhang, wp_generate_attachment_metadata( $anhang, $ablage['file'] ) );
	set_post_thumbnail( $post_id, $anhang );
	return $anhang;
}

function hdn_senden( WP_REST_Request $r ) {
	if ( '' !== (string) $r->get_param( 'webseite' ) ) { return array( 'ok' => true ); } // Falle für Roboter
	$name = trim( sanitize_text_field( (string) $r->get_param( 'name' ) ) );
	$text = trim( sanitize_textarea_field( (string) $r->get_param( 'text' ) ) );
	$ist_kommentar = (bool) $r->get_param( 'post' );
	if ( $ist_kommentar ) { return hdn_fehler( 'Unter Meldungen gibt es keine Kommentare.' ); }
	$dateien  = $r->get_file_params();
	$mit_foto = ! $ist_kommentar && ! empty( $dateien['foto']['tmp_name'] );
	// Nur Emojis ohne Foto: kein Name und kein Haken nötig.
	$nur_emoji = ! $mit_foto && hdn_nur_emoji( $text );
	if ( $nur_emoji && '' === $name ) { $name = 'Leser'; }
	$grund = hdn_pruefe( $name, $text, $ist_kommentar ? 800 : 1500 );
	if ( $grund ) { return hdn_fehler( $grund ); }
	if ( ! $nur_emoji && '1' !== (string) $r->get_param( 'regeln' ) ) { return hdn_fehler( 'Bitte bestätige die Regeln.' ); }
	if ( ! hdn_bremse( 'kurz', 4, 10 * MINUTE_IN_SECONDS ) || ! hdn_bremse( 'tag', 20, DAY_IN_SECONDS ) ) { return hdn_fehler( 'Du hast gerade viel geschrieben. Bitte warte ein bisschen.' ); }

	if ( $ist_kommentar ) {
		$ziel = hdn_ziel( (int) $r->get_param( 'post' ) );
		if ( ! $ziel ) { return hdn_fehler( 'Diese Meldung gibt es nicht.' ); }
		// Ohne Freigabe sichtbar; was der Spamschutz aussortiert, bleibt aussortiert.
		$frei = function ( $ok ) { return in_array( $ok, array( 'spam', 'trash' ), true ) || is_wp_error( $ok ) ? $ok : 1; };
		add_filter( 'pre_comment_approved', $frei, 99 );
		// Die Mengenbremse oben reicht. Gleiche Emojis von verschiedenen Lesern sind keine Doppelten.
		add_filter( 'wp_is_comment_flood', '__return_false', 99 );
		if ( $nur_emoji ) { add_filter( 'duplicate_comment_id', '__return_zero', 99 ); }
		$id = wp_new_comment( wp_slash( array( 'comment_post_ID' => $ziel, 'comment_author' => $name, 'comment_author_email' => '', 'comment_author_url' => '',
			'comment_content' => $text, 'comment_type' => 'comment', 'comment_parent' => 0, 'user_id' => 0, 'comment_author_IP' => '' ) ), true );
		remove_filter( 'pre_comment_approved', $frei, 99 );
		remove_filter( 'wp_is_comment_flood', '__return_false', 99 );
		remove_filter( 'duplicate_comment_id', '__return_zero', 99 );
		return is_wp_error( $id ) ? hdn_fehler( 'Das hat nicht geklappt: ' . wp_strip_all_tags( $id->get_error_message() ) ) : array( 'ok' => true );
	}

	// Erst als Entwurf anlegen, damit nichts halb Fertiges erscheint.
	$id = wp_insert_post( wp_slash( array( 'post_type' => 'hdn_leserpost', 'post_status' => 'draft', 'post_title' => $name, 'post_content' => $text ) ), true );
	if ( is_wp_error( $id ) ) { return hdn_fehler( 'Das hat nicht geklappt. Bitte versuch es noch einmal.' ); }
	if ( $mit_foto ) {
		$foto = hdn_foto( $dateien['foto'], $id );
		if ( is_wp_error( $foto ) ) { wp_delete_post( $id, true ); return $foto; }
		wp_mail( get_option( 'admin_email' ), 'OneBerlin News: neues Leserfoto ist online', "Von: $name\n\n$text\n\nAnsehen oder löschen: " . admin_url( 'edit.php?post_type=hdn_leserpost' ) );
	}
	wp_publish_post( $id );
	return array( 'ok' => true );
}

function hdn_lesen( WP_REST_Request $r ) {
	$antwort = null;
	if ( $r->get_param( 'post' ) ) {
		$ziel = hdn_ziel( (int) $r->get_param( 'post' ) );
		if ( ! $ziel ) { return hdn_fehler( 'Diese Meldung gibt es nicht.' ); }
		$zahlen = array();
		foreach ( HDN_REAKTIONEN as $k => $n ) { $zahlen[ $k ] = (int) get_post_meta( $ziel, '_hdn_r_' . $k, true ); }
		$liste = array();
		foreach ( get_comments( array( 'post_id' => $ziel, 'status' => 'approve', 'type' => 'comment', 'number' => 100, 'order' => 'DESC' ) ) as $c ) {
			$liste[] = array( 'id' => (int) $c->comment_ID, 'name' => hdn_umbenannt( $c->comment_author ), 'text' => wp_strip_all_tags( $c->comment_content ) );
		}
		$antwort = array( 'reaktionen' => $zahlen, 'eintraege' => $liste );
	} else {
		$liste = array();
		foreach ( get_posts( array( 'post_type' => 'hdn_leserpost', 'post_status' => 'publish', 'numberposts' => min( 50, max( 1, (int) $r->get_param( 'zahl' ) ) ) ) ) as $p ) {
			$zahlen = array();
			foreach ( HDN_REAKTIONEN as $k => $n ) { $zahlen[ $k ] = (int) get_post_meta( $p->ID, '_hdn_r_' . $k, true ); }
			$liste[] = array( 'id' => $p->ID, 'reaktionen' => $zahlen, 'name' => hdn_umbenannt( html_entity_decode( $p->post_title, ENT_QUOTES, 'UTF-8' ) ), 'text' => wp_strip_all_tags( $p->post_content ),
				'bild' => (string) get_the_post_thumbnail_url( $p, 'large' ) );
		}
		$antwort = array( 'eintraege' => $liste );
	}
	$a = rest_ensure_response( $antwort );
	$a->header( 'Cache-Control', 'no-store' );
	return $a;
}

function hdn_reaktion( WP_REST_Request $r ) {
	$id   = (int) $r->get_param( 'post' );
	$art  = (string) $r->get_param( 'art' );
	// Reagieren geht bei Meldungen und bei Beiträgen im Leser-Ticker.
	$ziel = 'hdn_leserpost' === get_post_type( $id ) && 'publish' === get_post_status( $id ) ? $id : hdn_ziel( $id );
	if ( ! $ziel || ! isset( HDN_REAKTIONEN[ $art ] ) ) { return hdn_fehler( 'Das geht hier nicht.' ); }
	if ( ! hdn_bremse( 'r' . $art . $ziel, 30, DAY_IN_SECONDS ) ) { return hdn_fehler( 'Gerade kommen zu viele Stimmen aus deinem Netz.' ); }
	update_post_meta( $ziel, '_hdn_r_' . $art, 1 + (int) get_post_meta( $ziel, '_hdn_r_' . $art, true ) );
	return array( 'ok' => true );
}

/* Melden: Beiträge mit Foto verschwinden nach einer Meldung, Texte nach zwei. Was du wieder freigibst, bleibt. */
function hdn_melden( WP_REST_Request $r ) {
	$id  = (int) $r->get_param( 'id' );
	$art = 'kommentar' === $r->get_param( 'art' ) ? 'comment' : 'post';
	$da  = 'comment' === $art ? get_comment( $id ) : get_post( $id );
	if ( ! $da || ( 'post' === $art && 'hdn_leserpost' !== $da->post_type ) ) { return hdn_fehler( 'Nicht gefunden.' ); }
	if ( ! hdn_bremse( 'm', 5, DAY_IN_SECONDS ) || ! hdn_bremse( 'm' . $art . $id, 1, WEEK_IN_SECONDS ) ) { return array( 'ok' => true ); }
	if ( get_metadata( $art, $id, '_hdn_ausgeblendet', true ) ) { return array( 'ok' => true ); }
	$n = 1 + (int) get_metadata( $art, $id, '_hdn_meldungen', true );
	update_metadata( $art, $id, '_hdn_meldungen', $n );
	if ( $n >= ( 'post' === $art && has_post_thumbnail( $id ) ? 1 : 2 ) ) {
		update_metadata( $art, $id, '_hdn_ausgeblendet', 1 );
		if ( 'comment' === $art ) { wp_set_comment_status( $id, 'hold' ); } else { wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) ); }
		wp_mail( get_option( 'admin_email' ), 'OneBerlin News: Leserbeitrag gemeldet und ausgeblendet', 'Bitte prüfen: ' . admin_url( 'comment' === $art ? 'edit-comments.php?comment_status=moderated' : 'edit.php?post_type=hdn_leserpost' ) );
	}
	return array( 'ok' => true );
}

add_action( 'rest_api_init', function () {
	$offen = '__return_true';
	register_rest_route( 'holdirnews/v1', '/leser', array(
		array( 'methods' => 'GET', 'permission_callback' => $offen, 'callback' => 'hdn_lesen' ),
		array( 'methods' => 'POST', 'permission_callback' => $offen, 'callback' => 'hdn_senden' ),
	) );
	register_rest_route( 'holdirnews/v1', '/reaktion', array( 'methods' => 'POST', 'permission_callback' => $offen, 'callback' => 'hdn_reaktion' ) );
	register_rest_route( 'holdirnews/v1', '/melden', array( 'methods' => 'POST', 'permission_callback' => $offen, 'callback' => 'hdn_melden' ) );
} );

// ---- Darstellung ----

function hdn_formular( $post_id ) {
	$datenschutz = get_privacy_policy_url();
	$emojis      = '';
	foreach ( HDN_EMOJIS as $e ) { $emojis .= '<button type="button" data-emoji="' . $e . '">' . $e . '</button>'; }
	return '<form class="hdn-form" data-post="' . (int) $post_id . '">'
		. '<input name="name" maxlength="40" placeholder="Dein Name (bei nur Emojis nicht nötig)" aria-label="Dein Name" autocomplete="nickname">'
		. '<textarea name="text" rows="3" required maxlength="' . ( $post_id ? 800 : 1500 ) . '" placeholder="' . ( $post_id ? 'Deine Meinung zu dieser Meldung' : 'Was passiert gerade bei dir im Kiez?' ) . '" aria-label="Dein Text"></textarea>'
		. '<div class="hdn-emojis" role="group" aria-label="Emoji einfügen">' . $emojis . '</div>'
		. ( $post_id ? '' : '<label class="hdn-foto-wahl">Foto dazu (freiwillig)<input type="file" name="foto" accept="image/jpeg,image/png,image/webp"></label>' )
		. '<input class="hdn-falle" name="webseite" tabindex="-1" autocomplete="off" aria-hidden="true">'
		. '<label class="hdn-regeln"><input type="checkbox" name="regeln" value="1"> <span>Ich bleibe fair, ' . ( $post_id ? '' : 'das Foto ist von mir und abgebildete Personen sind einverstanden, ' ) . 'und mein Beitrag darf sofort mit meinem Namen auf OneBerlin News erscheinen.'
		. ( $datenschutz ? ' <a href="' . esc_url( $datenschutz ) . '">Datenschutz</a>' : '' ) . '</span></label>'
		. '<button class="hdn-btn" type="submit">' . ( $post_id ? 'Kommentar posten' : 'Jetzt posten' ) . '</button><p class="hdn-status" role="status"></p></form>';
}
/** Unter jeder Meldung: Reaktionen und Kommentare. */
function hdn_mitreden( $p ) {
	if ( ! hdn_ist_artikel( $p ) ) { return ''; }
	$ziel = hdn_ziel( $p->ID );
	if ( ! $ziel ) { return ''; }
	// Wie bei BZ: unter Meldungen nur die zwei Zeichen, keine Kommentare.
	return '<div class="hdn hdn-mitreden"><div class="hdn-w"><section data-leser="' . $ziel . '"></section></div></div>';
}
/** Kasten auf der Titelseite. */
function hdn_leser_kasten() {
	return '<section class="hdn-leserkasten" data-ticker="4"><div class="hdn-h"><h2>Leser-Ticker</h2></div><p class="hdn-einreichen"><a class="hdn-btn" href="' . hdn_adresse( array( 'thema' => 'leser' ) ) . '">Etwas einreichen</a> <span>Text oder Foto schicken</span></p><ul class="hdn-stimmen" data-art="beitrag" data-leer="Hier erscheint, was Leser posten. Mach den Anfang."></ul></section>';
}
function hdn_leser_seite() {
	return hdn_kopf( 'leser' ) . '<div class="hdn"><div class="hdn-w"><section class="hdn-leserseite" data-ticker="50"><h1 class="hdn-gross">Leser-Ticker</h1><p>Du hast etwas gesehen? Schreib es hier, gern mit Foto. Dein Beitrag erscheint sofort. Im Notfall immer zuerst 110 oder 112 anrufen.</p>'
		. hdn_formular( 0 ) . '<ul class="hdn-stimmen" data-art="beitrag" data-leer="Noch keine Beiträge. Mach den Anfang."></ul></section></div></div>';
}

add_action( 'wp_footer', function () {
	if ( ! hdn_ist_zeitung() ) { return; }
	?>
<script>(function(){var api=<?php echo wp_json_encode( esc_url_raw( rest_url( 'holdirnews/v1/' ) ) ); ?>;var ART=<?php echo wp_json_encode( HDN_REAKTIONEN ); ?>,BILD={traurig:'<circle cx="12" cy="12" r="10"/><path d="M8 17c1-2 2.500-3 4-3s3 1 4 3M8.500 9.500h.01M15.500 9.500h.01"/>',herz:'<path d="M12 20.500 4.300 13a5 5 0 0 1 7.700-6.300A5 5 0 0 1 19.700 13z"/>'};
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e}
function url(p,q){return api+p+(api.indexOf('?')>-1?'&':'?')+q}
function sende(p,d){return fetch(api+p,{method:'POST',body:d,credentials:'omit'}).then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j.message||'Das hat nicht geklappt.');return j})})}
function zahlen(q,z){q.querySelectorAll('button').forEach(function(b){b.querySelector('b').textContent=z[b.getAttribute('data-art')]||0})}
function leiste(id,z){var q=el('div','hdn-bz');Object.keys(ART).forEach(function(k){var b=el('button');b.type='button';b.setAttribute('data-art',k);b.setAttribute('aria-label',ART[k]);b.innerHTML='<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'+BILD[k]+'</svg>';b.appendChild(el('b'));
var merk='hdn_r_'+id+'_'+k;try{if(localStorage.getItem(merk))b.classList.add('meins')}catch(x){}
b.onclick=function(){if(b.classList.contains('meins'))return;b.classList.add('meins');var n=b.querySelector('b'),alt=Number(n.textContent);n.textContent=alt+1;var d=new FormData();d.append('post',id);d.append('art',k);sende('reaktion',d).then(function(){try{localStorage.setItem(merk,'1')}catch(x){}}).catch(function(x){b.classList.remove('meins');n.textContent=alt;b.title=x.message})};q.appendChild(b)});zahlen(q,z);return q}
function lade(s){var post=s.getAttribute('data-leser'),zahl=s.getAttribute('data-ticker');
fetch(url('leser',(post?'post='+post:'zahl='+zahl)+'&t='+Date.now()),{cache:'no-store',credentials:'omit'}).then(function(r){return r.json()}).then(function(j){
if(post){if(!j.reaktionen)return;var q=document.querySelector('.hdn-bz.artikel');if(q)zahlen(q,j.reaktionen);else{q=leiste(post,j.reaktionen);q.classList.add('artikel');var fig=document.querySelector('.wp-block-post-featured-image');if(fig)fig.after(q);else s.prepend(q)}return}
var l=s.querySelector('.hdn-stimmen'),art=l.getAttribute('data-art');l.textContent='';
if(!(j.eintraege||[]).length)l.appendChild(el('li','leer',l.getAttribute('data-leer')));
(j.eintraege||[]).forEach(function(x){var li=el('li');li.appendChild(el('strong','',x.name));li.appendChild(el('p','',x.text));
if(x.bild){var i=el('img');i.src=x.bild;i.alt='Leserfoto';i.loading='lazy';li.appendChild(i)}
var m=el('button','hdn-melden','Melden');m.type='button';m.onclick=function(){var d=new FormData();d.append('id',x.id);d.append('art',art);m.disabled=true;sende('melden',d).then(function(){m.textContent='Gemeldet';setTimeout(function(){lade(s)},800)}).catch(function(){m.disabled=false})};
li.appendChild(m);l.appendChild(li)});
}).catch(function(){})}
document.querySelectorAll('[data-leser],[data-ticker]').forEach(function(s){lade(s);setInterval(function(){if(!document.hidden)lade(s)},60000);
var f=s.querySelector('form');if(f)f.querySelectorAll('[data-emoji]').forEach(function(b){b.onclick=function(){f.elements.text.value+=b.getAttribute('data-emoji')}});if(f)f.onsubmit=function(e){e.preventDefault();var d=new FormData(f),k=f.querySelector('[type=submit]'),st=f.querySelector('.hdn-status');
if(f.getAttribute('data-post')!=='0')d.append('post',f.getAttribute('data-post'));k.disabled=true;st.textContent='Wird gesendet …';
sende('leser',d).then(function(){f.reset();st.textContent='Danke, dein Beitrag ist online.';lade(s)}).catch(function(x){st.textContent=x.message}).then(function(){k.disabled=false})}})})();</script>
	<?php
}, 20 );
