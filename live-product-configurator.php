<?php
/**
 * Plugin Name:       Live Product Configurator for WooCommerce
 * Plugin URI:        https://github.com/zebicninoslav/live-product-configurator
 * Description:       Let customers design a product step by step with a live preview and instant price, then add their exact design to the cart. Validated and priced on the server, shown in the cart and saved on the order.
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Ninoslav Zebic
 * Author URI:        https://zebicninoslav.github.io/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       live-product-configurator
 * WC requires at least: 8.0
 * WC tested up to:   10.3
 *
 * @package LiveProductConfigurator
 */

defined( 'ABSPATH' ) || exit;

define( 'LPC_VERSION', '1.0.0' );
define( 'LPC_FILE', __FILE__ );
define( 'LPC_PATH', plugin_dir_path( __FILE__ ) );
define( 'LPC_URL', plugin_dir_url( __FILE__ ) );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		require_once LPC_PATH . 'includes/class-lpc-config.php';
		require_once LPC_PATH . 'includes/class-lpc-preview.php';
		require_once LPC_PATH . 'includes/class-lpc-frontend.php';
		require_once LPC_PATH . 'includes/class-lpc-cart.php';
		require_once LPC_PATH . 'includes/class-lpc-admin.php';

		LPC_Frontend::init();
		LPC_Cart::init();
		if ( is_admin() ) {
			LPC_Admin::init();
		}
	}
);
