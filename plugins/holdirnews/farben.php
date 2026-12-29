<?php
/** Farben auf allen Seiten der Zeitung: Weiß, Schwarz und das Rot aus dem Logo statt Braun und Beige. Die übrige Webseite bleibt, wie sie ist. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Rechnet braune, beige und goldene Farbwerte um. Alles andere, auch Rot, Blau und Grün, bleibt. */
function hdn_ohne_braun( $css ) {
	$fest = array( '3A2E26' => '111111', '46372C' => '222222', '54463B' => '3A3A3A', '6B5B4E' => '555555', '75675A' => '5F5F5F', 'A9492B' => 'CC0204', '883820' => '970103', '6F2E1B' => '7A0102',
		'FFFDF8' => 'FFFFFF', 'FAF4EA' => 'FFFFFF', 'F5EDE0' => 'F4F4F4', 'F3E7D5' => 'F4F4F4', 'F1E6D5' => 'F0F0F0', 'EDE2D0' => 'EBEBEB', 'EADBC3' => 'E4E4E4', 'E6D9C5' => 'DEDEDE',
		'C99B5B' => 'CC0204', 'E9B08F' => 'FF8A8B', '7A5A2E' => '8A0103', '58,46,38' => '17,17,17', '169,73,43' => '204,2,4' );
	$grau = function ( $r, $g, $b ) { return (int) round( .3 * $r + .59 * $g + .11 * $b ); };
	$braun = function ( $r, $g, $b ) {
		$max = max( $r, $g, $b ); $min = min( $r, $g, $b );
		if ( $max - $min < 6 || $max !== $r || $min !== $b ) { return false; }
		$ton = 60 * ( $g - $b ) / ( $max - $min );
		return $ton >= 9 && $ton <= 52;
	};
	$css = preg_replace_callback( '/#([0-9a-f]{6})\b/i', function ( $m ) use ( $fest, $grau, $braun ) {
		$h = strtoupper( $m[1] );
		if ( isset( $fest[ $h ] ) ) { return '#' . $fest[ $h ]; }
		list( $r, $g, $b ) = array_map( 'hexdec', str_split( $h, 2 ) );
		return $braun( $r, $g, $b ) ? '#' . strtoupper( str_repeat( sprintf( '%02x', $grau( $r, $g, $b ) ), 3 ) ) : $m[0];
	}, $css );
	return preg_replace_callback( '/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i', function ( $m ) use ( $fest, $grau, $braun ) {
		$k = "$m[1],$m[2],$m[3]";
		$v = isset( $fest[ $k ] ) ? $fest[ $k ] : ( $braun( (int) $m[1], (int) $m[2], (int) $m[3] ) ? implode( ',', array_fill( 0, 3, $grau( $m[1], $m[2], $m[3] ) ) ) : $k );
		return substr( $m[0], 0, strpos( $m[0], '(' ) + 1 ) . $v;
	}, $css );
}
