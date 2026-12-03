<?php
/**
 * Configuration schema, validation and pricing.
 *
 * The same rules run on the server for every add-to-cart, so prices and
 * options can never be tampered with from the browser.
 *
 * @package LiveProductConfigurator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Config helpers.
 */
class LPC_Config {

	const META_ENABLED = '_lpc_enabled';
	const META_CONFIG  = '_lpc_config';

	/**
	 * Default configuration (a handmade fishing lure).
	 *
	 * @return array
	 */
	public static function defaults() {
		$colors = array(
			array( 'id' => 'river', 'label' => __( 'River', 'live-product-configurator' ), 'value' => '#1E4A3C', 'price' => 0 ),
			array( 'id' => 'copper', 'label' => __( 'Copper', 'live-product-configurator' ), 'value' => '#B5603A', 'price' => 0 ),
			array( 'id' => 'night', 'label' => __( 'Night', 'live-product-configurator' ), 'value' => '#16201B', 'price' => 0 ),
			array( 'id' => 'perch', 'label' => __( 'Perch', 'live-product-configurator' ), 'value' => '#8A9A3B', 'price' => 0 ),
			array( 'id' => 'firetiger', 'label' => __( 'Firetiger', 'live-product-configurator' ), 'value' => '#E2B33C', 'price' => 2 ),
			array( 'id' => 'ghost', 'label' => __( 'Ghost', 'live-product-configurator' ), 'value' => '#C9D3CC', 'price' => 2 ),
		);
		$bellies = array(
			array( 'id' => 'pearl', 'label' => __( 'Pearl', 'live-product-configurator' ), 'value' => '#F2EEE4', 'price' => 0 ),
			array( 'id' => 'sun', 'label' => __( 'Sun', 'live-product-configurator' ), 'value' => '#F0B46A', 'price' => 0 ),
			array( 'id' => 'blood', 'label' => __( 'Blood', 'live-product-configurator' ), 'value' => '#C2412F', 'price' => 0 ),
			array( 'id' => 'chartreuse', 'label' => __( 'Chartreuse', 'live-product-configurator' ), 'value' => '#C8DB4A', 'price' => 1 ),
		);
		return array(
			'preview' => 'lure',
			'steps'   => array(
				array(
					'id'      => 'body',
					'label'   => __( 'Body colour', 'live-product-configurator' ),
					'type'    => 'color',
					'options' => $colors,
				),
				array(
					'id'      => 'belly',
					'label'   => __( 'Belly', 'live-product-configurator' ),
					'type'    => 'color',
					'options' => $bellies,
				),
				array(
					'id'      => 'pattern',
					'label'   => __( 'Pattern', 'live-product-configurator' ),
					'type'    => 'choice',
					'options' => array(
						array( 'id' => 'plain', 'label' => __( 'Plain', 'live-product-configurator' ), 'price' => 0 ),
						array( 'id' => 'stripes', 'label' => __( 'Tiger stripes', 'live-product-configurator' ), 'price' => 3 ),
						array( 'id' => 'spots', 'label' => __( 'Spots', 'live-product-configurator' ), 'price' => 3 ),
						array( 'id' => 'scales', 'label' => __( 'Scales', 'live-product-configurator' ), 'price' => 5 ),
					),
				),
				array(
					'id'      => 'eye',
					'label'   => __( 'Eyes', 'live-product-configurator' ),
					'type'    => 'color',
					'options' => array(
						array( 'id' => 'gold', 'label' => __( 'Gold 3D', 'live-product-configurator' ), 'value' => '#E7B63E', 'price' => 0 ),
						array( 'id' => 'silver', 'label' => __( 'Silver 3D', 'live-product-configurator' ), 'value' => '#D8DCDF', 'price' => 0 ),
						array( 'id' => 'red', 'label' => __( 'Red 3D', 'live-product-configurator' ), 'value' => '#D2412E', 'price' => 1 ),
					),
				),
				array(
					'id'      => 'size',
					'label'   => __( 'Length', 'live-product-configurator' ),
					'type'    => 'choice',
					'options' => array(
						array( 'id' => '10', 'label' => __( '10 cm', 'live-product-configurator' ), 'price' => 0, 'scale' => 0.86 ),
						array( 'id' => '12', 'label' => __( '12 cm', 'live-product-configurator' ), 'price' => 4, 'scale' => 0.93 ),
						array( 'id' => '14', 'label' => __( '14 cm', 'live-product-configurator' ), 'price' => 8, 'scale' => 1 ),
					),
				),
				array(
					'id'          => 'engraving',
					'label'       => __( 'Engraving', 'live-product-configurator' ),
					'type'        => 'text',
					'maxLength'   => 14,
					'price'       => 5,
					'placeholder' => __( 'Optional, e.g. your name', 'live-product-configurator' ),
				),
			),
		);
	}

	/**
	 * Is the configurator enabled for this product?
	 *
	 * @param int|WC_Product $product Product or ID.
	 * @return bool
	 */
	public static function is_enabled( $product ) {
		$product = wc_get_product( $product );
		return $product && $product->is_type( 'simple' ) && 'yes' === $product->get_meta( self::META_ENABLED );
	}

	/**
	 * Configuration for a product (custom JSON or defaults).
	 *
	 * @param int|WC_Product $product Product or ID.
	 * @return array
	 */
	public static function for_product( $product ) {
		$product = wc_get_product( $product );
		$config  = null;
		if ( $product ) {
			$json = (string) $product->get_meta( self::META_CONFIG );
			if ( '' !== trim( $json ) ) {
				$decoded = json_decode( $json, true );
				if ( is_array( $decoded ) && ! empty( $decoded['steps'] ) ) {
					$config = $decoded;
				}
			}
		}
		$config = $config ? $config : self::defaults();

		/**
		 * Filter a product's configurator schema.
		 *
		 * @param array      $config  Config.
		 * @param WC_Product $product Product.
		 */
		return apply_filters( 'lpc_config', $config, $product );
	}

	/**
	 * Default selection: first option of every choice step, empty text.
	 *
	 * @param array $config Config.
	 * @return array
	 */
	public static function default_selection( $config ) {
		$selection = array();
		foreach ( $config['steps'] as $step ) {
			$selection[ $step['id'] ] = ( 'text' === $step['type'] ) ? '' : $step['options'][0]['id'];
		}
		return $selection;
	}

	/**
	 * Validate a submitted selection against the config.
	 *
	 * @param array $config    Config.
	 * @param mixed $selection Raw selection (decoded JSON).
	 * @return array|WP_Error Clean selection.
	 */
	public static function validate( $config, $selection ) {
		if ( ! is_array( $selection ) ) {
			return new WP_Error( 'lpc_invalid', __( 'Please finish configuring the product.', 'live-product-configurator' ) );
		}
		$clean = array();
		foreach ( $config['steps'] as $step ) {
			$id    = $step['id'];
			$value = isset( $selection[ $id ] ) ? $selection[ $id ] : '';

			if ( 'text' === $step['type'] ) {
				$value = sanitize_text_field( (string) $value );
				$max   = isset( $step['maxLength'] ) ? (int) $step['maxLength'] : 20;
				if ( mb_strlen( $value ) > $max ) {
					/* translators: 1: field label, 2: max characters. */
					return new WP_Error( 'lpc_too_long', sprintf( __( '%1$s can be at most %2$d characters.', 'live-product-configurator' ), $step['label'], $max ) );
				}
				$clean[ $id ] = $value;
				continue;
			}

			$ids = wp_list_pluck( $step['options'], 'id' );
			if ( ! in_array( (string) $value, array_map( 'strval', $ids ), true ) ) {
				/* translators: %s: step label. */
				return new WP_Error( 'lpc_missing', sprintf( __( 'Please choose an option for "%s".', 'live-product-configurator' ), $step['label'] ) );
			}
			$clean[ $id ] = (string) $value;
		}
		return $clean;
	}

	/**
	 * Extra price for a clean selection.
	 *
	 * @param array $config    Config.
	 * @param array $selection Clean selection.
	 * @return float
	 */
	public static function extra_price( $config, $selection ) {
		$extra = 0.0;
		foreach ( $config['steps'] as $step ) {
			$value = isset( $selection[ $step['id'] ] ) ? $selection[ $step['id'] ] : '';
			if ( 'text' === $step['type'] ) {
				if ( '' !== $value ) {
					$extra += (float) ( $step['price'] ?? 0 );
				}
				continue;
			}
			foreach ( $step['options'] as $option ) {
				if ( (string) $option['id'] === (string) $value ) {
					$extra += (float) ( $option['price'] ?? 0 );
				}
			}
		}
		return $extra;
	}

	/**
	 * Human-readable list of the selection: label => value label.
	 *
	 * @param array $config    Config.
	 * @param array $selection Clean selection.
	 * @return array
	 */
	public static function describe( $config, $selection ) {
		$out = array();
		foreach ( $config['steps'] as $step ) {
			$value = isset( $selection[ $step['id'] ] ) ? $selection[ $step['id'] ] : '';
			if ( 'text' === $step['type'] ) {
				if ( '' !== $value ) {
					$out[ $step['label'] ] = '“' . $value . '”';
				}
				continue;
			}
			foreach ( $step['options'] as $option ) {
				if ( (string) $option['id'] === (string) $value ) {
					$out[ $step['label'] ] = $option['label'];
				}
			}
		}
		return $out;
	}

	/**
	 * Resolve option data (value, scale…) for a step.
	 *
	 * @param array  $config    Config.
	 * @param array  $selection Selection.
	 * @param string $step_id   Step ID.
	 * @return array Option array, or empty array.
	 */
	public static function option( $config, $selection, $step_id ) {
		foreach ( $config['steps'] as $step ) {
			if ( $step['id'] !== $step_id || empty( $step['options'] ) ) {
				continue;
			}
			foreach ( $step['options'] as $option ) {
				if ( isset( $selection[ $step_id ] ) && (string) $option['id'] === (string) $selection[ $step_id ] ) {
					return $option;
				}
			}
		}
		return array();
	}
}
