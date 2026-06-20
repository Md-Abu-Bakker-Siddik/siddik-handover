<?php
/**
 * Plugin Name:       Siddik Handover
 * Plugin URI:        https://wordpress.org/plugins/siddik-handover/
 * Description:       Lightweight agency handover toolkit — limit client dashboard access and apply white-label branding.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            mdabubakkersiddik
 * Author URI:        https://profiles.wordpress.org/mdabubakkersiddik/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       siddik-handover
 * Domain Path:       /languages
 *
 * @package SiddikHandover
 */

defined( 'ABSPATH' ) || exit;

define( 'SIDDHIK_HANDOVER_VERSION', '1.0.0' );
define( 'SIDDHIK_HANDOVER_PLUGIN_FILE', __FILE__ );
define( 'SIDDHIK_HANDOVER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SIDDHIK_HANDOVER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'SIDDHIK_HANDOVER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once SIDDHIK_HANDOVER_PLUGIN_DIR . 'includes/class-siddik-handover.php';

/**
 * Returns the main plugin instance.
 *
 * @return Siddik_Handover
 */
function siddik_handover() {
	return Siddik_Handover::instance();
}

/**
 * Load plugin text domain for translations.
 */
function siddik_handover_load_textdomain() {
	load_plugin_textdomain(
		'siddik-handover',
		false,
		dirname( SIDDHIK_HANDOVER_PLUGIN_BASENAME ) . '/languages'
	);
}
add_action( 'init', 'siddik_handover_load_textdomain' );

/**
 * Add a quick Settings link on the Plugins screen.
 *
 * @param string[] $links Existing action links.
 * @return string[]
 */
function siddik_handover_plugin_action_links( $links ) {
	$settings_link = sprintf(
		'<a href="%1$s">%2$s</a>',
		esc_url( admin_url( 'options-general.php?page=siddik-handover' ) ),
		esc_html__( 'Settings', 'siddik-handover' )
	);

	array_unshift( $links, $settings_link );

	return $links;
}
add_filter( 'plugin_action_links_' . SIDDHIK_HANDOVER_PLUGIN_BASENAME, 'siddik_handover_plugin_action_links' );

siddik_handover();
