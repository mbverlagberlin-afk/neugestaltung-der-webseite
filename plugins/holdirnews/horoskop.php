<?php
/**
 * Tageshoroskop. Der Mondstand wird berechnet, die Texte kommen aus der eigenen Sammlung unten.
 * Aus Datum und Sternzeichen ergibt sich fest, welche Texte erscheinen. Es braucht deshalb weder Zeitplan noch fremden Dienst.
 * Die Sammlungen sind unterschiedlich lang (teilerfremd), dieselbe Zusammenstellung kommt so erst nach vielen Jahren wieder.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Kennung => Name, Zeichen, Zeitraum, „im …“ */
function hdn_zeichen() {
	return array(
		'widder'     => array( 'Widder', '♈', '21. März bis 20. April', 'im Widder' ),
		'stier'      => array( 'Stier', '♉', '21. April bis 20. Mai', 'im Stier' ),
		'zwillinge'  => array( 'Zwillinge', '♊', '21. Mai bis 21. Juni', 'in den Zwillingen' ),
		'krebs'      => array( 'Krebs', '♋', '22. Juni bis 22. Juli', 'im Krebs' ),
		'loewe'      => array( 'Löwe', '♌', '23. Juli bis 23. August', 'im Löwen' ),
		'jungfrau'   => array( 'Jungfrau', '♍', '24. August bis 23. September', 'in der Jungfrau' ),
		'waage'      => array( 'Waage', '♎', '24. September bis 23. Oktober', 'in der Waage' ),
		'skorpion'   => array( 'Skorpion', '♏', '24. Oktober bis 22. November', 'im Skorpion' ),
		'schuetze'   => array( 'Schütze', '♐', '23. November bis 21. Dezember', 'im Schützen' ),
		'steinbock'  => array( 'Steinbock', '♑', '22. Dezember bis 20. Januar', 'im Steinbock' ),
		'wassermann' => array( 'Wassermann', '♒', '21. Januar bis 19. Februar', 'im Wassermann' ),
		'fische'     => array( 'Fische', '♓', '20. Februar bis 20. März', 'in den Fischen' ),
	);
}

/** Himmelslänge von Mond und Sonne in Grad, auf etwa ein halbes Grad genau. */
function hdn_himmel( $zeit ) {
	$t = $zeit / 86400 + 2440587.5 - 2451545.0;
	$s = function ( $grad ) { return sin( deg2rad( $grad ) ); };
	$l = 218.316 + 13.176396 * $t; // mittlere Länge des Mondes
	$m = 134.963 + 13.064993 * $t; // Abstand vom erdnächsten Punkt
	$f = 93.272 + 13.229350 * $t;
	$g = 357.529 + 0.98560028 * $t;
	$q = 280.459 + 0.98564736 * $t;
	$e = $l - $q;
	$mond  = $l + 6.289 * $s( $m ) + 1.274 * $s( 2 * $e - $m ) + 0.658 * $s( 2 * $e ) + 0.214 * $s( 2 * $m ) - 0.186 * $s( $g ) - 0.114 * $s( 2 * $f );
	$sonne = $q + 1.915 * $s( $g ) + 0.020 * $s( 2 * $g );
	$rund  = function ( $x ) { return fmod( fmod( $x, 360 ) + 360, 360 ); };
	return array( $rund( $mond ), $rund( $sonne ) );
}

/** Mond heute Mittag: Nummer des Zeichens (0 = Widder) und Phase. */
function hdn_mond( $mittag ) {
	list( $mond, $sonne ) = hdn_himmel( $mittag );
	$w = fmod( $mond - $sonne + 360, 360 );
	$phase = $w < 6.5 || $w > 353.5 ? 'Der Neumond' : ( abs( $w - 180 ) < 6.5 ? 'Der Vollmond' : ( $w < 180 ? 'Der zunehmende Mond' : 'Der abnehmende Mond' ) );
	return array( (int) floor( $mond / 30 ), $phase );
}

/** Horoskop für einen Tag (JJJJ-MM-TT), alle zwölf Zeichen. */
function hdn_horoskop( $tag ) {
	$mittag = ( new DateTime( $tag . ' 12:00', wp_timezone() ) )->getTimestamp();
	$nr     = (int) floor( $mittag / 86400 );
	list( $mond, $phase ) = hdn_mond( $mittag );
	$texte = hdn_horoskop_texte();
	$namen = array_values( hdn_zeichen() );
	$aus   = array( 'himmel' => $phase . ' steht heute ' . $namen[ $mond ][3] . '.', 'zeichen' => array() );
	$i     = 0;
	foreach ( hdn_zeichen() as $k => $z ) {
		// Wie weit der Mond vom eigenen Zeichen entfernt ist, gibt das Thema des Tages vor
		$thema = $texte['tag'][ ( $mond - $i + 12 ) % 12 ];
		$wahl  = function ( $l, $schritt ) use ( $nr, $i ) { return $l[ ( $nr * $schritt + $i * 2 ) % count( $l ) ]; };
		$aus['zeichen'][ $k ] = array(
			'name'  => $z[0], 'symbol' => $z[1], 'zeit' => $z[2],
			'tag'   => $thema[ ( $nr + $i ) % count( $thema ) ],
			'liebe' => $wahl( $texte['liebe'], 11 ), 'beruf' => $wahl( $texte['beruf'], 7 ), 'wohl' => $wahl( $texte['wohl'], 5 ),
		);
		$i++;
	}
	return $aus;
}

function hdn_horoskop_seite() {
	$h    = hdn_horoskop( wp_date( 'Y-m-d' ) );
	$wahl = '';
	$alle = '';
	foreach ( $h['zeichen'] as $k => $z ) {
		$bild  = '<span class="hdn-stern" aria-hidden="true">' . $z['symbol'] . "\u{FE0E}</span>";
		$wahl .= '<a href="#' . $k . '">' . $bild . esc_html( $z['name'] ) . '</a>';
		$alle .= '<section class="hdn-zeichen" id="' . $k . '">' . $bild . '<div><h2>' . esc_html( $z['name'] ) . '</h2><p class="hdn-z">' . esc_html( $z['zeit'] ) . '</p><p class="hdn-heute">' . esc_html( $z['tag'] ) . '</p>'
			. '<p><b>Liebe:</b> ' . esc_html( $z['liebe'] ) . '</p><p><b>Beruf:</b> ' . esc_html( $z['beruf'] ) . '</p><p><b>Wohlbefinden:</b> ' . esc_html( $z['wohl'] ) . '</p></div></section>';
	}
	return hdn_kopf( 'horoskop' ) . '<div class="hdn"><div class="hdn-w"><h1 class="hdn-gross">Horoskop für heute</h1><p class="hdn-himmel">' . esc_html( $h['himmel'] ) . '</p>'
		. '<nav class="hdn-sterne" aria-label="Sternzeichen">' . $wahl . '</nav><div class="hdn-horoskop">' . $alle . '</div>'
		. '<p class="hdn-klein">Das Horoskop dient der Unterhaltung. Den Mondstand berechnen wir, die Texte stammen aus unserer eigenen Sammlung und werden jeden Tag automatisch neu zusammengestellt.</p></div></div>';
}

/** Auswahl der Sternzeichen auf der Titelseite. */
function hdn_horoskop_vorschau() {
	$html = '<div class="hdn-h"><h2>Horoskop</h2><a href="' . hdn_adresse( array( 'thema' => 'horoskop' ) ) . '">Alle Sternzeichen</a></div><nav class="hdn-sterne" aria-label="Horoskop für heute">';
	foreach ( hdn_zeichen() as $k => $z ) { $html .= '<a href="' . hdn_adresse( array( 'thema' => 'horoskop' ) ) . '#' . $k . '"><span class="hdn-stern" aria-hidden="true">' . $z[1] . "\u{FE0E}</span>" . esc_html( $z[0] ) . '</a>'; }
	return $html . '</nav>';
}

/** Für das Widget der App. */
add_action( 'rest_api_init', function () {
	register_rest_route( 'holdirnews/v1', '/horoskop', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
		// Drei Tage im Voraus, damit das Widget auch ohne Internet das richtige zeigt
		$tage = array();
		foreach ( array( 0, 1, 2 ) as $n ) {
			$tag = ( new DateTime( 'today +' . $n . ' days', wp_timezone() ) )->format( 'Y-m-d' );
			$tage[ $tag ] = hdn_horoskop( $tag );
		}
		return array( 'tage' => $tage );
	} ) );
} );

function hdn_horoskop_texte() {
	return array(
		'tag' => array(
			array( 'Heute stehst du im Mittelpunkt. Sag offen, was du möchtest, die anderen hören dir zu.', 'Du spürst genau, was dir guttut. Richte dich ruhig einmal nur nach dir selbst.', 'Ein guter Tag für einen neuen Anfang. Fang klein an, aber fang an.' ),
			array( 'Heute geht es um das, was dir wirklich etwas wert ist. Ein Blick auf deine Ausgaben schafft Klarheit.', 'Bleib bei dem, was du hast, und mach etwas Gutes daraus. Neues darf noch warten.', 'Verlässlichkeit ist heute deine Stärke. Wer auf dich zählt, wird nicht enttäuscht.' ),
			array( 'Gespräche bringen dich heute weiter. Frag nach, wenn etwas unklar ist.', 'Eine Nachricht oder ein kurzer Anruf klärt mehr als langes Grübeln.', 'Deine Neugier führt dich auf eine gute Spur. Schreib Ideen gleich auf.' ),
			array( 'Zu Hause findest du heute die meiste Kraft. Mach es dir bewusst gemütlich.', 'Die Familie oder alte Freunde rücken in den Vordergrund. Ein Besuch tut allen gut.', 'Alte Erinnerungen kommen hoch. Nimm das Schöne mit und lass den Rest liegen.' ),
			array( 'Heute darf gespielt werden. Mach etwas nur, weil es dir Freude macht.', 'Deine gute Laune steckt an. Zeig ruhig, was du kannst.', 'Du hast mehr gute Einfälle als sonst. Probier einen davon gleich aus.' ),
			array( 'Kleine Aufgaben gehen dir heute leicht von der Hand. Danach ist der Kopf frei.', 'Ordnung hilft dir heute mehr als Eile. Eins nach dem anderen.', 'Ein Handgriff, den du lange aufgeschoben hast, ist heute schnell erledigt.' ),
			array( 'Andere Menschen zeigen dir heute eine neue Sicht. Hör zu, bevor du antwortest.', 'Zu zweit geht es besser. Nimm Hilfe an, wenn sie dir angeboten wird.', 'Ein Kompromiss bringt heute mehr als das letzte Wort.' ),
			array( 'Du schaust heute tiefer als sonst. Vertrau deinem Gespür, aber prüfe die Fakten.', 'Etwas Altes darf gehen. Danach fühlst du dich leichter.', 'Ein ehrliches Gespräch kostet etwas Mut und lohnt sich.' ),
			array( 'Dich zieht es heute hinaus. Schon ein anderer Weg nach Hause bringt frische Gedanken.', 'Du siehst das große Ganze. Ein guter Moment, um Pläne zu machen.', 'Lern heute etwas Neues, auch wenn es nur eine Kleinigkeit ist.' ),
			array( 'Dein Einsatz wird heute gesehen. Zeig, was du geschafft hast.', 'Heute zählt, was du dir vorgenommen hast. Bleib dran, auch wenn es langsam geht.', 'Jemand fragt nach deiner Meinung. Sag sie klar und freundlich.' ),
			array( 'Freunde bringen heute Schwung in deinen Tag. Melde dich bei jemandem, den du lange nicht gehört hast.', 'Gemeinsam entsteht heute mehr als allein. Eine Gruppe freut sich über deine Idee.', 'Ein Wunsch rückt näher, wenn du ihn laut aussprichst.' ),
			array( 'Heute ist weniger mehr. Gönn dir Ruhe, bevor du wieder loslegst.', 'Du brauchst etwas Zeit für dich. Die anderen kommen auch einmal ohne dich aus.', 'Hör auf die leisen Töne. Nicht alles muss heute entschieden werden.' ),
		),
		'liebe' => array(
			'Ein ehrliches Kompliment wirkt heute besser als jedes Geschenk.', 'Plant etwas zu zweit, auch wenn es nur ein Spaziergang ist.', 'Wer allein ist, darf heute den ersten Schritt machen.', 'Hör genau hin. Zwischen den Zeilen steht heute viel.',
			'Ein kleiner Streit löst sich auf, sobald einer lächelt.', 'Nähe braucht heute keine großen Worte.', 'Sag, was dir fehlt, statt darauf zu warten, dass es jemand errät.', 'Eine alte Bekanntschaft könnte sich wieder melden.',
			'Lass dem anderen etwas Freiraum. Er kommt gern zurück.', 'Gemeinsam lachen verbindet heute mehr als jede Aussprache.', 'Dein Charme fällt auf, auch wenn du es selbst nicht merkst.', 'Verzeihen fällt dir heute leichter als sonst.',
			'Ein Blick sagt heute mehr als eine lange Nachricht.', 'Leg das Handy am Abend einmal weg und schenk jemandem deine volle Zeit.', 'Du musst niemandem gefallen, der dich nicht so mag, wie du bist.', 'Eine kleine Überraschung bringt Schwung in den Abend.',
			'Geduld lohnt sich. Gefühle lassen sich nicht drängen.', 'Frag heute einmal mehr nach, wie es dem anderen wirklich geht.', 'Ein gemeinsames Essen bringt euch wieder näher zusammen.', 'Für Verliebte ist es ein guter Tag, um Pläne zu machen.',
			'Vergleiche deine Beziehung nicht mit anderen. Eure Art ist gut so.', 'Zeig deine weiche Seite. Sie kommt besser an, als du denkst.', 'Offene Fragen klärst du heute am besten in Ruhe und unter vier Augen.', 'Jemand denkt öfter an dich, als du ahnst.',
			'Eine gemeinsame Erinnerung zaubert euch beiden ein Lächeln ins Gesicht.', 'Bleib locker, dann ergibt sich der Rest von selbst.', 'Ein Danke zur richtigen Zeit bewirkt heute viel.', 'Wer sucht, sollte heute nicht nur auf das Äußere achten.', 'Steh zu deinen Gefühlen, auch wenn sie gerade durcheinander sind.',
		),
		'beruf' => array(
			'Fang mit der schwersten Aufgabe an, dann läuft der Rest.', 'Lies heute lieber zweimal, bevor du etwas abschickst.', 'Eine gute Idee kommt dir, wenn du gerade nicht daran denkst.', 'Kolleginnen und Kollegen schätzen heute deine ruhige Art.',
			'Sag auch einmal Nein, wenn dein Tag schon voll ist.', 'Ein kurzer Plan am Morgen spart dir am Nachmittag viel Zeit.', 'Frag um Rat. Das ist ein Zeichen von Stärke.', 'Heute lohnt sich Genauigkeit mehr als Tempo.',
			'Eine offene Sache kommt endlich in Bewegung.', 'Teile deine Arbeit in kleine Schritte, dann verliert sie ihren Schrecken.', 'Lob andere, wenn etwas gut gelaufen ist. Es kommt zurück.', 'Halte Absprachen heute schriftlich fest.',
			'Ein Umweg stellt sich als guter Weg heraus.', 'Lass dich nicht hetzen. Gute Arbeit braucht ihre Zeit.', 'Du überzeugst heute mit einfachen Worten.', 'Räum deinen Arbeitsplatz auf, dann denkst du klarer.',
			'Ein Fehler von gestern ist heute schnell behoben.', 'Bring eine Sache ganz zu Ende, bevor du die nächste beginnst.', 'Jemand braucht deine Erfahrung. Gib sie gern weiter.', 'Trau dir die neue Aufgabe zu. Du wächst mit ihr.',
			'Mach pünktlich Schluss. Morgen ist auch noch ein Tag.', 'Eine Pause zur rechten Zeit bringt dich schneller ans Ziel.', 'Kritik ist heute gut gemeint. Nimm mit, was dir hilft.', 'Bleib freundlich, auch wenn andere gereizt sind.',
			'Heute ist ein guter Tag, um Liegengebliebenes abzuhaken.', 'Stell deine Idee vor, auch wenn sie noch nicht fertig ist.', 'Zusammenarbeit klappt heute besser als ein Alleingang.', 'Achte auf Kleinigkeiten, dort steckt heute die Lösung.',
			'Vor großen Entscheidungen hilft eine Nacht Schlaf.', 'Dein Fleiß zahlt sich aus, wenn auch nicht sofort.', 'Wechsle die Reihenfolge deiner Aufgaben. Das bringt frischen Schwung.',
		),
		'wohl' => array(
			'Geh eine Runde an die frische Luft.', 'Gönn dir am Abend etwas Ruhe ohne Bildschirm.', 'Ein gutes Frühstück macht dir den Start leichter.', 'Musik hebt heute deine Stimmung.', 'Nimm die Treppe und freu dich über die Bewegung.',
			'Trink über den Tag verteilt genug Wasser.', 'Eine warme Tasse Tee und zehn stille Minuten wirken Wunder.', 'Koch dir etwas, das du als Kind gern gegessen hast.', 'Streck dich zwischendurch einmal richtig durch.', 'Geh heute etwas früher schlafen.',
			'Lachen tut dir gut. Such dir Menschen, mit denen das leicht geht.', 'Mach nur eine Sache auf einmal, das entspannt.', 'Lüfte gut durch, auch im Kopf.', 'Ein Hobby bringt dich auf andere Gedanken.', 'Schreib auf, was dich beschäftigt, dann lässt es dich los.',
			'Bunt essen macht heute doppelt Freude.', 'Ein Spaziergang im Grünen lädt deine Kräfte auf.', 'Lies ein paar Seiten, statt durch Nachrichten zu wischen.', 'Mach es dir heute mit einer Decke gemütlich.', 'Tanz einmal durch die Küche. Es sieht ja keiner.',
			'Atme dreimal tief durch, bevor du antwortest.', 'Freu dich heute bewusst über drei Kleinigkeiten.', 'Etwas Langeweile ist erlaubt und tut gut.',
		),
	);
}
