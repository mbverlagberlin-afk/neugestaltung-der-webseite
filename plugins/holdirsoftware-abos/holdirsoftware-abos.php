<?php
/**
 * Plugin Name: HolDirSoftware Abos
 * Description: Abos für HolDirSoftware anlegen: Name, Beschreibung, Preis und Laufzeit.
 * Version: 1.0.0
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'OBM_Abos' ) ) { require __DIR__ . '/bereich-abos.php'; }
OBM_Abos::bereich( 'software', array( 'name' => 'HolDirSoftware', 'seite' => '/software/' ) );
