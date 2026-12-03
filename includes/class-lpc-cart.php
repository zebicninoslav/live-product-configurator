<?php
/**
 * Cart & order integration: validation, pricing, display and order meta.
 *
 * @package LiveProductConfigurator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cart.
 */
class LPC_Cart {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate' ), 10, 2 );
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'add_item_data' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'set_prices' ), 20 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'display_item_data' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_thumbnail', array( __CLASS__, 'thumbnail' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_item_meta' ), 10, 3 );
	}

	/**
	 * Read and decode the submitted design.
	 *
	 * @return mixed|null
	 */
	private static function posted_selection() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WooCommerce add-to-cart forms carry no nonce; data is fully validated below.
		if ( ! isset( $_POST['lpc_config'] ) ) {
			return null;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, validated field by field in LPC_Config::validate().
		return json_decode( wp_unslash( $_POST['lpc_config'] ), true );
	}

	/**
	 * Block add-to-cart if the design is missing or invalid.
	 *
	 * @param bool $passed     Validation state.
	 * @param int  $product_id Product ID.
	 * @return bool
	 */
	public static function validate( $passed, $product_id ) {
		if ( ! LPC_Config::is_enabled( $product_id ) ) {
			return $passed;
		}
		$result = LPC_Config::validate( LPC_Config::for_product( $product_id ), self::posted_selection() );
		if ( is_wp_error( $result ) ) {
			wc_add_notice( $result->get_error_message(), 'error' );
			return false;
		}
		return $passed;
	}

	/**
	 * Attach the clean design and its extra price to the cart item.
	 *
	 * @param array $data       Cart item data.
	 * @param int   $product_id Product ID.
	 * @return array
	 */
	public static function add_item_data( $data, $product_id ) {
		if ( ! LPC_Config::is_enabled( $product_id ) ) {
			return $data;
		}
		$config    = LPC_Config::for_product( $product_id );
		$selection = LPC_Config::validate( $config, self::posted_selection() );
		if ( is_wp_error( $selection ) ) {
			return $data;
		}
		$data['lpc']       = $selection;
		$data['lpc_extra'] = LPC_Config::extra_price( $config, $selection );
		// Different designs of the same product are separate cart lines.
		$data['lpc_key'] = md5( wp_json_encode( $selection ) );
		return $data;
	}

	/**
	 * Price = current product price + options (recalculated every time).
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function set_prices( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['lpc'] ) ) {
				continue;
			}
			$fresh = wc_get_product( $item['product_id'] );
			if ( ! $fresh ) {
				continue;
			}
			$extra = LPC_Config::extra_price( LPC_Config::for_product( $fresh ), $item['lpc'] );
			$item['data']->set_price( (float) $fresh->get_price( 'edit' ) + $extra );
		}
	}

	/**
	 * Show the chosen options under the product name (classic and block cart).
	 *
	 * @param array $item_data Display data.
	 * @param array $item      Cart item.
	 * @return array
	 */
	public static function display_item_data( $item_data, $item ) {
		if ( empty( $item['lpc'] ) ) {
			return $item_data;
		}
		foreach ( LPC_Config::describe( LPC_Config::for_product( $item['product_id'] ), $item['lpc'] ) as $label => $value ) {
			$item_data[] = array(
				'key'   => $label,
				'value' => $value,
			);
		}
		return $item_data;
	}

	/**
	 * Classic cart: show the customer's own design as the thumbnail.
	 *
	 * @param string $thumbnail Thumbnail HTML.
	 * @param array  $item      Cart item.
	 * @return string
	 */
	public static function thumbnail( $thumbnail, $item ) {
		if ( empty( $item['lpc'] ) ) {
			return $thumbnail;
		}
		return '<span class="lpc-thumb">' . LPC_Preview::svg( LPC_Config::for_product( $item['product_id'] ), $item['lpc'], 120 ) . '</span>';
	}

	/**
	 * Save the design on the order line item.
	 *
	 * @param WC_Order_Item_Product $order_item Order item.
	 * @param string                $key        Cart item key.
	 * @param array                 $values     Cart item.
	 */
	public static function order_item_meta( $order_item, $key, $values ) {
		if ( empty( $values['lpc'] ) ) {
			return;
		}
		foreach ( LPC_Config::describe( LPC_Config::for_product( $values['product_id'] ), $values['lpc'] ) as $label => $value ) {
			$order_item->add_meta_data( $label, $value );
		}
		$order_item->add_meta_data( '_lpc_selection', $values['lpc'] );
	}
}
