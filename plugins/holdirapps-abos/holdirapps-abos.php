<?php
/**
 * Plugin Name: HolDirApps Abos
 * Description: Abos für HolDirApps anlegen: Name, Beschreibung, Preis und Laufzeit.
 * Version: 1.0.0
 * Author: OneBerlinMedia
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

if ( ! class_exists( 'OBM_Abos' ) ) { require __DIR__ . '/bereich-abos.php'; }
OBM_Abos::bereich( 'apps', array( 'name' => 'HolDirApps', 'seite' => '/app-store/' ) );
