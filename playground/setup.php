<?php
/**
 * Demo product for the WordPress Playground live demo. Not loaded by the plugin.
 *
 * @package LiveProductConfigurator
 */

require_once '/wordpress/wp-load.php';

update_option( 'woocommerce_currency', 'EUR' );
update_option( 'woocommerce_currency_pos', 'left' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_store_pages_only', 'no' );
update_option( 'blogname', 'Live Product Configurator' );

$lpc_product = new WC_Product_Simple();
$lpc_product->set_name( 'Build your own glider' );
$lpc_product->set_slug( 'build-your-own-glider' );
$lpc_product->set_status( 'publish' );
$lpc_product->set_regular_price( '24' );
$lpc_product->set_short_description( 'Hand-carved to your design. Pick colours, pattern, eyes, length and an engraving, and watch it come to life.' );
$lpc_product->set_description( 'Every option is validated and priced on the server. Your exact design appears in the cart, at checkout and on the order.' );
$lpc_product->update_meta_data( '_lpc_enabled', 'yes' );
$lpc_product->save();

// A flat shipping rate so checkout works end to end.
$lpc_zone = WC_Shipping_Zones::get_zone( 0 );
$lpc_flat = $lpc_zone->add_shipping_method( 'flat_rate' );
update_option(
	'woocommerce_flat_rate_' . $lpc_flat . '_settings',
	array(
		'title'      => 'Standard shipping',
		'tax_status' => 'none',
		'cost'       => '5',
	)
);

// Cash on delivery so a test order can be placed.
update_option(
	'woocommerce_cod_settings',
	array(
		'enabled' => 'yes',
		'title'   => 'Cash on delivery',
	)
);

update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
