<?php
/**
 * Plugin Name: Klangblick Abos
 * Description: Abos für Klangblick anlegen: Name, Beschreibung, Preis und Laufzeit. Premium schaltet weiter „OneStream“ frei.
 * Version: 1.0.0
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'OBM_Abos' ) ) { require __DIR__ . '/bereich-abos.php'; }
OBM_Abos::bereich( 'klangblick', array(
	'name' => 'Klangblick', 'seite' => '/stream/',
	'hinweis' => 'Klangblick ist zurzeit kostenlos und ohne Werbung. Schalte ein Abo erst ein, wenn es dafür eine eigene Leistung gibt.',
	'fest' => array(
		'onestream-premium'           => array( 30, 'tage', 'privat', array( 'Musik ohne Werbung', 'Alle Hörbücher' ) ),
		'onestream-premium-6-monate'  => array( 6, 'monate', 'privat', array( 'Musik ohne Werbung', 'Alle Hörbücher' ) ),
		'onestream-premium-12-monate' => array( 12, 'monate', 'privat', array( 'Musik ohne Werbung', 'Alle Hörbücher' ) ),
	),
	'leistungen' => array( 'premium' => 'Premium' ),
	'anwenden'   => function ( $p, $leistung, $n, $zeit ) { return OBM_Abos::vorlage( $p, $leistung ? 'onestream-premium' : '', OBM_Abos::tage( $n, $zeit ) ); },
) );
