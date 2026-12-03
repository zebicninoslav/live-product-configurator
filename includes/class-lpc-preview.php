<?php
/**
 * Server-side SVG preview. Mirrors src/Preview.js so the cart, checkout and
 * order emails show exactly what the customer designed.
 *
 * @package LiveProductConfigurator
 */

defined( 'ABSPATH' ) || exit;

/**
 * SVG preview renderer.
 */
class LPC_Preview {

	const BODY  = 'M120 150 C 150 80, 330 72, 420 140 C 430 150, 420 162, 410 166 C 330 220, 160 210, 120 150 Z';
	const BELLY = 'M120 150 C 160 200, 330 214, 410 166 C 330 190, 180 180, 120 150 Z';
	const TAIL  = 'M418 144 L 476 116 L 466 154 L 476 190 L 414 162 Z';
	const LIP   = 'M122 152 L 66 172 L 74 186 L 128 162 Z';

	/**
	 * Pattern overlay markup (clipped to the body).
	 *
	 * @param string $pattern Pattern id.
	 * @return string
	 */
	public static function pattern( $pattern ) {
		switch ( $pattern ) {
			case 'stripes':
				$out = '';
				foreach ( array( 210, 250, 290, 330, 370 ) as $x ) {
					$out .= '<path d="M' . $x . ' 70 q 18 45 -6 120" stroke="#000" stroke-opacity=".32" stroke-width="14" fill="none" stroke-linecap="round"/>';
				}
				return $out;
			case 'spots':
				$out = '';
				foreach ( array( array( 200, 118, 9 ), array( 236, 132, 6 ), array( 268, 112, 10 ), array( 300, 136, 7 ), array( 336, 118, 9 ), array( 368, 136, 6 ), array( 250, 100, 5 ), array( 320, 98, 6 ) ) as $s ) {
					$out .= '<circle cx="' . $s[0] . '" cy="' . $s[1] . '" r="' . $s[2] . '" fill="#000" fill-opacity=".3"/>';
				}
				return $out;
			case 'scales':
				$out = '';
				for ( $row = 0; $row < 5; $row++ ) {
					for ( $col = 0; $col < 12; $col++ ) {
						$x    = 170 + $col * 22 + ( $row % 2 ) * 11;
						$y    = 92 + $row * 18;
						$out .= '<path d="M' . ( $x - 11 ) . ' ' . $y . ' a 11 11 0 0 0 22 0" stroke="#fff" stroke-opacity=".28" stroke-width="2" fill="none"/>';
					}
				}
				return $out;
			default:
				return '';
		}
	}

	/**
	 * Full SVG for a selection.
	 *
	 * @param array $config    Config.
	 * @param array $selection Clean selection.
	 * @param int   $width     Rendered width in px.
	 * @return string
	 */
	public static function svg( $config, $selection, $width = 300 ) {
		$body    = LPC_Config::option( $config, $selection, 'body' );
		$belly   = LPC_Config::option( $config, $selection, 'belly' );
		$eye     = LPC_Config::option( $config, $selection, 'eye' );
		$size    = LPC_Config::option( $config, $selection, 'size' );
		$body_c  = sanitize_hex_color( $body['value'] ?? '' ) ?: '#1E4A3C';
		$belly_c = sanitize_hex_color( $belly['value'] ?? '' ) ?: '#F2EEE4';
		$eye_c   = sanitize_hex_color( $eye['value'] ?? '' ) ?: '#E7B63E';
		$scale   = isset( $size['scale'] ) ? (float) $size['scale'] : 1;
		$text    = isset( $selection['engraving'] ) ? $selection['engraving'] : '';
		$uid     = wp_unique_id( 'lpc' );
		$height  = (int) round( $width / 2 );

		$svg  = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 300" width="' . (int) $width . '" height="' . $height . '" role="img" aria-label="' . esc_attr__( 'Your custom design', 'live-product-configurator' ) . '">';
		$svg .= '<defs><clipPath id="' . $uid . '"><path d="' . self::BODY . '"/></clipPath>';
		$svg .= '<linearGradient id="' . $uid . 'g" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".22"/><stop offset=".55" stop-color="#fff" stop-opacity="0"/></linearGradient></defs>';
		$svg .= '<ellipse cx="300" cy="262" rx="' . round( 190 * $scale ) . '" ry="12" fill="#000" fill-opacity=".08"/>';
		$svg .= '<g transform="translate(300 150) scale(' . $scale . ') translate(-300 -150)">';
		$svg .= '<path d="' . self::LIP . '" fill="#D9D2C3" fill-opacity=".85"/>';
		$svg .= '<path d="' . self::TAIL . '" fill="' . $body_c . '"/>';
		$svg .= '<path d="' . self::BODY . '" fill="' . $body_c . '"/>';
		$svg .= '<g clip-path="url(#' . $uid . ')">' . self::pattern( $selection['pattern'] ?? '' ) . '<path d="' . self::BELLY . '" fill="' . $belly_c . '"/><path d="' . self::BODY . '" fill="url(#' . $uid . 'g)"/></g>';
		if ( '' !== $text ) {
			$svg .= '<text x="300" y="158" text-anchor="middle" font-family="Georgia, serif" font-style="italic" font-size="20" letter-spacing="1" fill="#fff" fill-opacity=".85">' . esc_html( $text ) . '</text>';
		}
		$svg .= '<circle cx="168" cy="138" r="15" fill="' . $eye_c . '"/><circle cx="168" cy="138" r="7.5" fill="#111"/><circle cx="164" cy="134" r="2.6" fill="#fff"/>';
		$svg .= '<g stroke="#9A9A92" stroke-width="4" fill="none" stroke-linecap="round"><circle cx="270" cy="212" r="7"/><path d="M270 219 v 26 q 0 14 13 14 q 11 0 11 -11"/><path d="M270 245 q 0 14 -13 14 q -11 0 -11 -11"/></g>';
		$svg .= '</g></svg>';

		return $svg;
	}
}
