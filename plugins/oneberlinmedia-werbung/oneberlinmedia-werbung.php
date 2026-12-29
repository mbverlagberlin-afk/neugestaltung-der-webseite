<?php
/**
 * Plugin Name: OneBerlinMedia Werbung Abos
 * Description: Werbepakete für Unternehmen anlegen: Name, Beschreibung, Preis und Laufzeit. Gebucht, geprüft und ausgespielt wird die Werbung weiter durch „OneStream“.
 * Version: 1.0.0
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'OBM_Abos' ) ) { require __DIR__ . '/bereich-abos.php'; }
function obmw_feste_abos() {
	$l = array();
	foreach ( array(
		array( 'werbe-abo-banner', 'werbe-abo-banner-auf-der-website', array( 'Banner auf der Webseite', 'Statistik im Kundenkonto' ) ),
		array( 'werbe-abo-radiospot', 'banner-radio-und-streaming-spot', array( 'Banner auf der Webseite', 'Spot im Radio und im Streaming', 'Statistik im Kundenkonto' ) ),
		array( 'werbe-abo-komplett', 'komplett-banner-radio-streaming-und-partnershop', array( 'Banner auf der Webseite', 'Spot im Radio und im Streaming', 'Eigene Produkte im Partnershop', 'Statistik im Kundenkonto' ) ),
	) as $x ) {
		$l[ $x[0] ] = array( 30, 'tage', 'firma', $x[2] );
		foreach ( array( 3, 6, 12 ) as $n ) { $l[ $x[1] . '-' . $n . '-monate' ] = array( $n, 'monate', 'firma', $x[2] ); }
	}
	return $l;
}
OBM_Abos::bereich( 'werbung', array(
	'name' => 'Werbung', 'seite' => '/werben/', 'fest' => obmw_feste_abos(),
	'hinweis' => 'Ein neuer Preis beendet die laufende Aktion dieses Pakets.',
	'leistungen' => array( 'werbe-abo-banner' => 'Banner', 'werbe-abo-radiospot' => 'Banner und Radiospot', 'werbe-abo-komplett' => 'Komplettpaket' ),
	'anwenden'   => function ( $p, $leistung, $n, $zeit ) { return OBM_Abos::vorlage( $p, $leistung, OBM_Abos::tage( $n, $zeit ) ); },
) );
