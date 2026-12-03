<?php
/**
 * Product edit screen: enable the configurator and (optionally) customise it.
 *
 * @package LiveProductConfigurator
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class LPC_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'fields' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
	}

	/**
	 * Fields in Product data → General.
	 */
	public static function fields() {
		echo '<div class="options_group show_if_simple">';
		woocommerce_wp_checkbox(
			array(
				'id'          => LPC_Config::META_ENABLED,
				'label'       => __( 'Live configurator', 'live-product-configurator' ),
				'description' => __( 'Let customers design this product with a live preview', 'live-product-configurator' ),
			)
		);
		woocommerce_wp_textarea_input(
			array(
				'id'          => LPC_Config::META_CONFIG,
				'label'       => __( 'Configurator steps (JSON)', 'live-product-configurator' ),
				'placeholder' => __( 'Leave empty to use the default steps', 'live-product-configurator' ),
				'desc_tip'    => true,
				'description' => __( 'Optional. Steps, options and prices as JSON. Leave empty for the built-in example. Invalid JSON is ignored.', 'live-product-configurator' ),
				'style'       => 'font-family:monospace;min-height:120px',
			)
		);
		echo '</div>';
	}

	/**
	 * Save fields.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function save( $product ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verifies the product save nonce before this hook.
		$product->update_meta_data( LPC_Config::META_ENABLED, isset( $_POST[ LPC_Config::META_ENABLED ] ) ? 'yes' : 'no' );

		$json = isset( $_POST[ LPC_Config::META_CONFIG ] ) ? trim( wp_unslash( $_POST[ LPC_Config::META_CONFIG ] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is decoded and re-encoded below.
		// phpcs:enable
		if ( '' === $json ) {
			$product->delete_meta_data( LPC_Config::META_CONFIG );
			return;
		}
		$decoded = json_decode( $json, true );
		if ( is_array( $decoded ) && ! empty( $decoded['steps'] ) ) {
			$product->update_meta_data( LPC_Config::META_CONFIG, wp_json_encode( $decoded ) );
		} else {
			WC_Admin_Meta_Boxes::add_error( __( 'Configurator JSON is invalid, so it was not saved.', 'live-product-configurator' ) );
		}
	}
}
