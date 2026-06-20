<?php
/**
 * White-label branding features.
 *
 * @package SiddikHandover
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Siddik_Handover_White_Label
 */
class Siddik_Handover_White_Label {

	/**
	 * Parent plugin instance.
	 *
	 * @var Siddik_Handover
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Siddik_Handover $plugin Main plugin instance.
	 */
	public function __construct( Siddik_Handover $plugin ) {
		$this->plugin = $plugin;

		add_action( 'login_enqueue_scripts', array( $this, 'custom_login_logo' ) );
		add_filter( 'login_headerurl', array( $this, 'login_logo_url' ) );
		add_filter( 'login_headertext', array( $this, 'login_logo_title' ) );
		add_action( 'admin_bar_menu', array( $this, 'customize_admin_bar_logo' ), 11 );
		add_filter( 'admin_footer_text', array( $this, 'custom_footer_text' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_bar_styles' ) );
	}

	/**
	 * Output CSS for the custom login page logo.
	 */
	public function custom_login_logo() {
		$settings = $this->plugin->get_settings();
		$logo_url = $settings['login_logo_url'];

		if ( empty( $logo_url ) ) {
			return;
		}

		wp_register_style( 'siddik-handover-login', false, array(), SIDDHIK_HANDOVER_VERSION );
		wp_enqueue_style( 'siddik-handover-login' );

		$custom_css = sprintf(
			'body.login div#login h1 a { background-image: url(%s); background-size: contain; background-repeat: no-repeat; background-position: center bottom; width: 100%%; height: 80px; }',
			esc_url( $logo_url )
		);

		wp_add_inline_style( 'siddik-handover-login', $custom_css );
	}

	/**
	 * Set the login logo link URL to the site home page.
	 *
	 * @return string
	 */
	public function login_logo_url() {
		return home_url( '/' );
	}

	/**
	 * Set the login logo title attribute.
	 *
	 * @return string
	 */
	public function login_logo_title() {
		return get_bloginfo( 'name' );
	}

	/**
	 * Hide or replace the WordPress logo in the admin bar.
	 *
	 * @param WP_Admin_Bar $admin_bar Admin bar instance.
	 */
	public function customize_admin_bar_logo( $admin_bar ) {
		$settings = $this->plugin->get_settings();
		$mode     = $settings['admin_bar_mode'];

		if ( 'hide' === $mode ) {
			$admin_bar->remove_node( 'wp-logo' );
			return;
		}

		if ( 'text' === $mode && ! empty( $settings['admin_bar_text'] ) ) {
			$admin_bar->remove_node( 'wp-logo' );

			$admin_bar->add_node(
				array(
					'id'    => 'siddik-handover-brand',
					'title' => $settings['admin_bar_text'],
					'href'  => admin_url(),
					'meta'  => array(
						'class' => 'siddik-handover-brand',
					),
				)
			);
		}
	}

	/**
	 * Enqueue inline CSS for custom admin bar branding.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_admin_bar_styles( $_hook ) {
		$settings = $this->plugin->get_settings();

		if ( 'text' !== $settings['admin_bar_mode'] || empty( $settings['admin_bar_text'] ) ) {
			return;
		}

		wp_register_style( 'siddik-handover-admin-bar', false, array(), SIDDHIK_HANDOVER_VERSION );
		wp_enqueue_style( 'siddik-handover-admin-bar' );

		wp_add_inline_style(
			'siddik-handover-admin-bar',
			'#wpadminbar #wp-admin-bar-siddik-handover-brand > .ab-item { font-weight: 600; padding-left: 12px; }'
		);
	}

	/**
	 * Replace the default admin footer text.
	 *
	 * @param string $text Default footer text.
	 * @return string
	 */
	public function custom_footer_text( $text ) {
		$settings = $this->plugin->get_settings();

		if ( ! empty( $settings['footer_text'] ) ) {
			return wp_kses_post( $settings['footer_text'] );
		}

		return $text;
	}
}
