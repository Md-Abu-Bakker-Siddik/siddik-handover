<?php
/**
 * Main plugin bootstrap.
 *
 * @package SiddikHandover
 */

defined( 'ABSPATH' ) || exit;

require_once SIDDHIK_HANDOVER_PLUGIN_DIR . 'includes/class-settings.php';
require_once SIDDHIK_HANDOVER_PLUGIN_DIR . 'includes/class-dashboard-limiter.php';
require_once SIDDHIK_HANDOVER_PLUGIN_DIR . 'includes/class-white-label.php';

/**
 * Class Siddik_Handover
 */
final class Siddik_Handover {

	/**
	 * Singleton instance.
	 *
	 * @var Siddik_Handover|null
	 */
	private static $instance = null;

	/**
	 * Registered settings option key.
	 */
	const OPTION_KEY = 'siddik_handover_settings';

	/**
	 * Settings handler.
	 *
	 * @var Siddik_Handover_Settings
	 */
	public $settings;

	/**
	 * Dashboard limiter handler.
	 *
	 * @var Siddik_Handover_Dashboard_Limiter
	 */
	public $dashboard_limiter;

	/**
	 * White label handler.
	 *
	 * @var Siddik_Handover_White_Label
	 */
	public $white_label;

	/**
	 * Get singleton instance.
	 *
	 * @return Siddik_Handover
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->settings          = new Siddik_Handover_Settings( $this );
		$this->dashboard_limiter = new Siddik_Handover_Dashboard_Limiter( $this );
		$this->white_label       = new Siddik_Handover_White_Label( $this );
	}

	/**
	 * Retrieve saved plugin settings with defaults applied.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings() {
		$defaults = array(
			'limiter_enabled'   => false,
			'limiter_roles'     => array(),
			'limiter_user_ids'  => array(),
			'hidden_menus'      => array( 'plugins', 'themes', 'tools', 'settings' ),
			'login_logo_url'    => '',
			'admin_bar_mode'    => 'hide',
			'admin_bar_text'    => '',
			'footer_text'       => '',
		);

		$saved = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, $defaults );
	}

	/**
	 * Determine whether the current user is subject to dashboard restrictions.
	 *
	 * Administrators are never restricted.
	 *
	 * @return bool
	 */
	public function is_restricted_user() {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		if ( current_user_can( 'manage_options' ) ) {
			return false;
		}

		$settings = $this->get_settings();

		if ( empty( $settings['limiter_enabled'] ) ) {
			return false;
		}

		$user = wp_get_current_user();

		if ( ! $user instanceof WP_User ) {
			return false;
		}

		$role_match = ! empty( array_intersect( (array) $settings['limiter_roles'], (array) $user->roles ) );
		$id_match   = in_array( (int) $user->ID, array_map( 'absint', (array) $settings['limiter_user_ids'] ), true );

		return $role_match || $id_match;
	}
}
