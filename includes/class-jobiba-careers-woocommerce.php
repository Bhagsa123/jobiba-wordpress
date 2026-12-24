<?php
/**
 * On a WooCommerce store the plugin is the same plugin. It reads and changes
 * no order, product, customer or checkout, and it says so to WooCommerce, so a
 * store that uses the newer order storage or the block checkout gets no
 * "incompatible plugin" warning because of it.
 *
 * The one WooCommerce setting (shop managers may post jobs) lives on the
 * settings screen; jobiba_careers_jobs_capability() applies it.
 *
 * @package Jobiba_Careers
 */

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce.
 */
final class Jobiba_Careers_WooCommerce {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'before_woocommerce_init', array( __CLASS__, 'declare_compatibility' ) );
	}

	/**
	 * Tell WooCommerce this plugin works with its order storage and its block checkout.
	 */
	public static function declare_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', JOBIBA_CAREERS_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', JOBIBA_CAREERS_FILE, true );
		}
	}
}
