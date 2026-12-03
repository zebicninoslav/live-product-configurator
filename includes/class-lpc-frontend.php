<?php
/**
 * Product page: swaps the standard add-to-cart form for the configurator app.
 *
 * Works with classic templates and the block-based single product template,
 * because both print the add-to-cart form through the same WooCommerce action.
 *
 * @package LiveProductConfigurator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front end.
 */
class LPC_Frontend {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_simple_add_to_cart', array( __CLASS__, 'maybe_replace_form' ), 1 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * Register assets.
	 */
	public static function register_assets() {
		$asset = include LPC_PATH . 'build/configurator.asset.php';
		wp_register_script( 'lpc-configurator', LPC_URL . 'build/configurator.js', $asset['dependencies'], $asset['version'], true );
		wp_register_style( 'lpc-configurator', LPC_URL . 'assets/css/configurator.css', array(), LPC_VERSION );
		wp_set_script_translations( 'lpc-configurator', 'live-product-configurator' );

		if ( is_product() && LPC_Config::is_enabled( get_queried_object_id() ) ) {
			wp_enqueue_style( 'lpc-configurator' );
		}
	}

	/**
	 * Body class for layout tweaks on configurable products.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public static function body_class( $classes ) {
		if ( function_exists( 'is_product' ) && is_product() && LPC_Config::is_enabled( get_queried_object_id() ) ) {
			$classes[] = 'lpc-product';
		}
		return $classes;
	}

	/**
	 * Replace the simple add-to-cart form when the configurator is on.
	 */
	public static function maybe_replace_form() {
		global $product;
		if ( ! $product || ! LPC_Config::is_enabled( $product ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return;
		}

		remove_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );

		$config = LPC_Config::for_product( $product );
		$data   = array(
			'productId' => $product->get_id(),
			'basePrice' => (float) wc_get_price_to_display( $product ),
			'config'    => $config,
			'initial'   => LPC_Config::default_selection( $config ),
			'action'    => esc_url_raw( $product->get_permalink() ),
			'currency'  => array(
				'symbol'    => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
				'format'    => get_woocommerce_price_format(),
				'decimals'  => wc_get_price_decimals(),
				'decimal'   => wc_get_price_decimal_separator(),
				'thousands' => wc_get_price_thousand_separator(),
			),
		);

		wp_enqueue_style( 'lpc-configurator' );
		wp_enqueue_script( 'lpc-configurator' );

		// Server-rendered preview + a plain form as the no-JS fallback.
		?>
		<div class="lpc" data-lpc="<?php echo esc_attr( wp_json_encode( $data ) ); ?>">
			<div class="lpc-fallback">
				<div class="lpc-preview"><?php echo LPC_Preview::svg( $config, $data['initial'], 560 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from sanitised values. ?></div>
				<form class="cart" method="post" action="<?php echo esc_url( $product->get_permalink() ); ?>">
					<input type="hidden" name="lpc_config" value="<?php echo esc_attr( wp_json_encode( $data['initial'] ) ); ?>">
					<button type="submit" name="add-to-cart" value="<?php echo esc_attr( $product->get_id() ); ?>" class="single_add_to_cart_button button alt wp-element-button"><?php echo esc_html( $product->single_add_to_cart_text() ); ?></button>
				</form>
			</div>
		</div>
		<?php
	}
}
