<?php
/**
 * Plugin Name:       Jobiba Careers
 * Plugin URI:        https://jobiba.com/marketplace/wordpress
 * Description:       A careers page for your site, in one of five templates and your own colour, with your open jobs on Jobiba. Post jobs from WordPress; people apply on Jobiba.
 * Version:           1.1.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Jobiba
 * Author URI:        https://jobiba.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       jobiba-careers
 * WC requires at least: 8.2
 * WC tested up to:   11.4
 *
 * @package Jobiba_Careers
 */

defined( 'ABSPATH' ) || exit;

define( 'JOBIBA_CAREERS_VERSION', '1.1.0' );
define( 'JOBIBA_CAREERS_FILE', __FILE__ );
define( 'JOBIBA_CAREERS_DIR', plugin_dir_path( __FILE__ ) );
define( 'JOBIBA_CAREERS_URL', plugin_dir_url( __FILE__ ) );

require_once JOBIBA_CAREERS_DIR . 'includes/class-jobiba-careers-api.php';
require_once JOBIBA_CAREERS_DIR . 'includes/class-jobiba-careers-data.php';
require_once JOBIBA_CAREERS_DIR . 'includes/class-jobiba-careers-templates.php';
require_once JOBIBA_CAREERS_DIR . 'includes/class-jobiba-careers-page.php';
require_once JOBIBA_CAREERS_DIR . 'includes/class-jobiba-careers-jobs.php';
require_once JOBIBA_CAREERS_DIR . 'includes/class-jobiba-careers-settings.php';
require_once JOBIBA_CAREERS_DIR . 'includes/class-jobiba-careers-woocommerce.php';

/**
 * The plugin's settings, with their defaults.
 *
 * @return array{careers_page:int,cache_minutes:int,credit:bool,shop_managers:bool,layout:string,accent:string,corners:string}
 */
function jobiba_careers_settings() {
	$stored = get_option( 'jobiba_careers_settings', array() );
	$stored = is_array( $stored ) ? $stored : array();
	$minutes = isset( $stored['cache_minutes'] ) ? (int) $stored['cache_minutes'] : 15;
	return array(
		'careers_page'  => isset( $stored['careers_page'] ) ? max( 0, (int) $stored['careers_page'] ) : 0,
		'cache_minutes' => min( 60, max( 5, $minutes ) ),
		// A line "Jobs on Jobiba" with a link under the list. Off unless the site owner switches it on.
		'credit'        => ! empty( $stored['credit'] ),
		// On a WooCommerce store: shop managers may post jobs too. Off unless switched on.
		'shop_managers' => ! empty( $stored['shop_managers'] ),
		// The careers page's template. A site that never chose one gets the default.
		'layout'        => Jobiba_Careers_Templates::layout_key( isset( $stored['layout'] ) ? $stored['layout'] : '' ),
		// One colour for buttons and marks, as #rrggbb. Empty = the theme's own colours.
		'accent'        => Jobiba_Careers_Templates::clean_colour( isset( $stored['accent'] ) ? $stored['accent'] : '' ),
		'corners'       => Jobiba_Careers_Templates::corners_key( isset( $stored['corners'] ) ? $stored['corners'] : '' ),
	);
}

/**
 * The capability a person needs to post and close jobs.
 * Administrators always; shop managers of a WooCommerce store only when the site owner allowed it.
 *
 * @return string
 */
function jobiba_careers_jobs_capability() {
	$settings = jobiba_careers_settings();
	if ( $settings['shop_managers'] && class_exists( 'WooCommerce' ) ) {
		return 'manage_woocommerce';
	}
	return 'manage_options';
}

/**
 * First run: the options exist and are not loaded on every page view.
 */
function jobiba_careers_activate() {
	if ( false === get_option( 'jobiba_careers_api_key', false ) ) {
		add_option( 'jobiba_careers_api_key', '', '', false );
	}
	if ( false === get_option( 'jobiba_careers_site_id', false ) ) {
		// Names this site in the reference of every job it sends, so two sites of one account never collide.
		add_option( 'jobiba_careers_site_id', strtolower( wp_generate_password( 8, false, false ) ), '', false );
	}
}
register_activation_hook( __FILE__, 'jobiba_careers_activate' );

add_action(
	'plugins_loaded',
	static function () {
		Jobiba_Careers_Page::init();
		Jobiba_Careers_Jobs::init();
		Jobiba_Careers_Settings::init();
		Jobiba_Careers_WooCommerce::init();
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	static function ( $links ) {
		$url = Jobiba_Careers_Settings::url();
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'jobiba-careers' ) . '</a>' );
		return $links;
	}
);
