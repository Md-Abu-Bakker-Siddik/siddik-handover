<?php
/**
 * Client dashboard access restrictions.
 *
 * Hides admin menu items and blocks file editor access for targeted roles/users.
 *
 * @package SiddikHandover
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Siddik_Handover_Dashboard_Limiter
 */
class Siddik_Handover_Dashboard_Limiter {

	/**
	 * Parent plugin instance.
	 *
	 * @var Siddik_Handover
	 */
	private $plugin;

	/**
	 * Map of setting keys to WordPress admin menu slugs.
	 *
	 * @var array<string, string>
	 */
	private $menu_map = array(
		'plugins'  => 'plugins.php',
		'themes'   => 'themes.php',
		'tools'    => 'tools.php',
		'settings' => 'options-general.php',
	);

	/**
	 * Pages that must be blocked even when not top-level menus.
	 *
	 * @var string[]
	 */
	private $blocked_pages = array(
		'plugin-editor.php',
		'theme-editor.php',
		'plugin-install.php',
		'theme-install.php',
		'update-core.php',
	);

	/**
	 * Constructor.
	 *
	 * @param Siddik_Handover $plugin Main plugin instance.
	 */
	public function __construct( Siddik_Handover $plugin ) {
		$this->plugin = $plugin;

		add_action( 'admin_menu', array( $this, 'remove_admin_menus' ), 999 );
		add_action( 'admin_init', array( $this, 'block_restricted_pages' ) );
		add_filter( 'file_mod_allowed', array( $this, 'disable_file_editors' ), 10, 2 );
		add_action( 'admin_bar_menu', array( $this, 'remove_editor_links' ), 999 );
	}

	/**
	 * Remove configured admin menu items for restricted users.
	 */
	public function remove_admin_menus() {
		if ( ! $this->plugin->is_restricted_user() ) {
			return;
		}

		$settings     = $this->plugin->get_settings();
		$hidden_menus = (array) $settings['hidden_menus'];

		foreach ( $hidden_menus as $menu_key ) {
			if ( isset( $this->menu_map[ $menu_key ] ) ) {
				remove_menu_page( $this->menu_map[ $menu_key ] );
			}
		}

		// Always remove file editor submenus for restricted users.
		remove_submenu_page( 'themes.php', 'theme-editor.php' );
		remove_submenu_page( 'plugins.php', 'plugin-editor.php' );
	}

	/**
	 * Block direct URL access to restricted admin pages.
	 */
	public function block_restricted_pages() {
		if ( ! $this->plugin->is_restricted_user() ) {
			return;
		}

		global $pagenow;

		if ( ! $pagenow ) {
			return;
		}

		$settings     = $this->plugin->get_settings();
		$hidden_menus = (array) $settings['hidden_menus'];
		$blocked      = $this->blocked_pages;

		foreach ( $hidden_menus as $menu_key ) {
			if ( isset( $this->menu_map[ $menu_key ] ) ) {
				$blocked[] = $this->menu_map[ $menu_key ];
			}
		}

		$blocked = array_unique( $blocked );

		if ( in_array( $pagenow, $blocked, true ) ) {
			wp_die(
				esc_html__( 'You do not have permission to access this page.', 'siddik-handover' ),
				esc_html__( 'Access Denied', 'siddik-handover' ),
				array( 'response' => 403 )
			);
		}
	}

	/**
	 * Prevent theme and plugin file modifications for restricted users.
	 *
	 * @param bool   $allowed Whether file modifications are allowed.
	 * @param string $context Context (e.g. 'theme', 'plugin').
	 * @return bool
	 */
	public function disable_file_editors( $allowed, $_context ) {
		if ( $this->plugin->is_restricted_user() ) {
			return false;
		}

		return $allowed;
	}

	/**
	 * Remove Theme/Plugin Editor links from the admin bar.
	 *
	 * @param WP_Admin_Bar $admin_bar Admin bar instance.
	 */
	public function remove_editor_links( $admin_bar ) {
		if ( ! $this->plugin->is_restricted_user() ) {
			return;
		}

		$admin_bar->remove_node( 'theme-editor' );
		$admin_bar->remove_node( 'plugin-editor' );
	}
}
