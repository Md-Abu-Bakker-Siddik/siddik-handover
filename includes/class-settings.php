<?php
/**
 * Admin settings panel — accessible only to full Administrators.
 *
 * @package SiddikHandover
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class Siddik_Handover_Settings
 */
class Siddik_Handover_Settings {

	/**
	 * Parent plugin instance.
	 *
	 * @var Siddik_Handover
	 */
	private $plugin;

	/**
	 * Settings page hook suffix.
	 *
	 * @var string
	 */
	private $page_hook = '';

	/**
	 * Constructor.
	 *
	 * @param Siddik_Handover $plugin Main plugin instance.
	 */
	public function __construct( Siddik_Handover $plugin ) {
		$this->plugin = $plugin;

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register the settings submenu under Settings.
	 */
	public function register_menu() {
		$this->page_hook = add_options_page(
			__( 'Siddik Handover', 'siddik-handover' ),
			__( 'Siddik Handover', 'siddik-handover' ),
			'manage_options',
			'siddik-handover',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings via the Settings API.
	 */
	public function register_settings() {
		register_setting(
			'siddik_handover_group',
			Siddik_Handover::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Enqueue media uploader on the settings page only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( $hook !== $this->page_hook ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style(
			'siddik-handover-admin',
			SIDDHIK_HANDOVER_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			SIDDHIK_HANDOVER_VERSION
		);
		wp_enqueue_script(
			'siddik-handover-admin',
			SIDDHIK_HANDOVER_PLUGIN_URL . 'assets/js/admin.js',
			array( 'jquery', 'wp-i18n' ),
			SIDDHIK_HANDOVER_VERSION,
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations(
				'siddik-handover-admin',
				'siddik-handover',
				SIDDHIK_HANDOVER_PLUGIN_DIR . 'languages'
			);
		}
	}

	/**
	 * Sanitize and validate submitted settings.
	 *
	 * @param mixed $input Raw submitted values.
	 * @return array<string, mixed>
	 */
	public function sanitize_settings( $input ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $this->plugin->get_settings();
		}

		if ( ! is_array( $input ) ) {
			return $this->plugin->get_settings();
		}

		$output = array();

		$output['limiter_enabled'] = ! empty( $input['limiter_enabled'] );

		$output['limiter_roles'] = array();
		if ( ! empty( $input['limiter_roles'] ) && is_array( $input['limiter_roles'] ) ) {
			$editable_roles = array_keys( get_editable_roles() );
			foreach ( $input['limiter_roles'] as $role ) {
				$role = sanitize_key( $role );
				if ( in_array( $role, $editable_roles, true ) && 'administrator' !== $role ) {
					$output['limiter_roles'][] = $role;
				}
			}
		}

		$output['limiter_user_ids'] = array();
		if ( ! empty( $input['limiter_user_ids'] ) ) {
			$ids = preg_split( '/[\s,]+/', sanitize_text_field( wp_unslash( $input['limiter_user_ids'] ) ), -1, PREG_SPLIT_NO_EMPTY );
			foreach ( $ids as $id ) {
				$id = absint( $id );
				if ( $id > 0 ) {
					$output['limiter_user_ids'][] = $id;
				}
			}
			$output['limiter_user_ids'] = array_unique( $output['limiter_user_ids'] );
		}

		$allowed_menus = array( 'plugins', 'themes', 'tools', 'settings' );
		$output['hidden_menus'] = array();
		if ( ! empty( $input['hidden_menus'] ) && is_array( $input['hidden_menus'] ) ) {
			foreach ( $input['hidden_menus'] as $menu ) {
				$menu = sanitize_key( $menu );
				if ( in_array( $menu, $allowed_menus, true ) ) {
					$output['hidden_menus'][] = $menu;
				}
			}
		}
		if ( empty( $output['hidden_menus'] ) ) {
			$output['hidden_menus'] = array( 'plugins', 'themes', 'tools', 'settings' );
		}

		$output['login_logo_url'] = '';
		if ( ! empty( $input['login_logo_url'] ) ) {
			$output['login_logo_url'] = esc_url_raw( wp_unslash( $input['login_logo_url'] ) );
		}

		$allowed_bar_modes        = array( 'hide', 'text' );
		$output['admin_bar_mode'] = 'hide';
		if ( ! empty( $input['admin_bar_mode'] ) ) {
			$mode = sanitize_key( $input['admin_bar_mode'] );
			if ( in_array( $mode, $allowed_bar_modes, true ) ) {
				$output['admin_bar_mode'] = $mode;
			}
		}

		$output['admin_bar_text'] = isset( $input['admin_bar_text'] )
			? sanitize_text_field( wp_unslash( $input['admin_bar_text'] ) )
			: '';

		$output['footer_text'] = isset( $input['footer_text'] )
			? wp_kses_post( wp_unslash( $input['footer_text'] ) )
			: '';

		return $output;
	}

	/**
	 * Render the settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'siddik-handover' ) );
		}

		$settings = $this->plugin->get_settings();
		$roles    = get_editable_roles();
		?>
		<div class="wrap siddik-handover-wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<p class="description">
				<?php esc_html_e( 'Configure client dashboard restrictions and white-label branding for site handovers.', 'siddik-handover' ); ?>
			</p>

			<form method="post" action="options.php">
				<?php settings_fields( 'siddik_handover_group' ); ?>

				<h2><?php esc_html_e( 'Client Dashboard Limiter', 'siddik-handover' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Enable Limiter', 'siddik-handover' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="<?php echo esc_attr( Siddik_Handover::OPTION_KEY ); ?>[limiter_enabled]" value="1" <?php checked( $settings['limiter_enabled'] ); ?> />
								<?php esc_html_e( 'Restrict dashboard access for selected roles or users', 'siddik-handover' ); ?>
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Target Roles', 'siddik-handover' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Target Roles', 'siddik-handover' ); ?></legend>
								<?php foreach ( $roles as $role_key => $role_data ) : ?>
									<?php if ( 'administrator' === $role_key ) : ?>
										<?php continue; ?>
									<?php endif; ?>
									<label class="sh-field-option">
										<input
											type="checkbox"
											name="<?php echo esc_attr( Siddik_Handover::OPTION_KEY ); ?>[limiter_roles][]"
											value="<?php echo esc_attr( $role_key ); ?>"
											<?php checked( in_array( $role_key, (array) $settings['limiter_roles'], true ) ); ?>
										/>
										<?php echo esc_html( translate_user_role( $role_data['name'] ) ); ?>
									</label>
								<?php endforeach; ?>
								<p class="description"><?php esc_html_e( 'Administrators are always exempt from restrictions.', 'siddik-handover' ); ?></p>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="sh_limiter_user_ids"><?php esc_html_e( 'Target User IDs', 'siddik-handover' ); ?></label>
						</th>
						<td>
							<input
								type="text"
								class="regular-text"
								id="sh_limiter_user_ids"
								name="<?php echo esc_attr( Siddik_Handover::OPTION_KEY ); ?>[limiter_user_ids]"
								value="<?php echo esc_attr( implode( ', ', array_map( 'absint', (array) $settings['limiter_user_ids'] ) ) ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. 3, 7, 12', 'siddik-handover' ); ?>"
							/>
							<p class="description"><?php esc_html_e( 'Comma-separated user IDs. Restrictions apply if the user matches a role OR an ID.', 'siddik-handover' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Hidden Menu Items', 'siddik-handover' ); ?></th>
						<td>
							<?php
							$menu_options = array(
								'plugins'  => __( 'Plugins', 'siddik-handover' ),
								'themes'   => __( 'Themes', 'siddik-handover' ),
								'tools'    => __( 'Tools', 'siddik-handover' ),
								'settings' => __( 'Settings', 'siddik-handover' ),
							);
							foreach ( $menu_options as $menu_key => $menu_label ) :
								?>
								<label class="sh-field-option">
									<input
										type="checkbox"
										name="<?php echo esc_attr( Siddik_Handover::OPTION_KEY ); ?>[hidden_menus][]"
										value="<?php echo esc_attr( $menu_key ); ?>"
										<?php checked( in_array( $menu_key, (array) $settings['hidden_menus'], true ) ); ?>
									/>
									<?php echo esc_html( $menu_label ); ?>
								</label>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'Theme and Plugin file editors are always disabled for restricted users.', 'siddik-handover' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'White Labeling', 'siddik-handover' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="sh_login_logo_url"><?php esc_html_e( 'Custom Login Logo', 'siddik-handover' ); ?></label>
						</th>
						<td>
							<input
								type="url"
								class="regular-text sh-logo-url"
								id="sh_login_logo_url"
								name="<?php echo esc_attr( Siddik_Handover::OPTION_KEY ); ?>[login_logo_url]"
								value="<?php echo esc_url( $settings['login_logo_url'] ); ?>"
								placeholder="<?php esc_attr_e( 'https://example.com/logo.png', 'siddik-handover' ); ?>"
							/>
							<button type="button" class="button sh-upload-logo"><?php esc_html_e( 'Upload Logo', 'siddik-handover' ); ?></button>
							<button type="button" class="button sh-remove-logo"><?php esc_html_e( 'Remove', 'siddik-handover' ); ?></button>
							<?php if ( ! empty( $settings['login_logo_url'] ) ) : ?>
								<div class="sh-logo-preview">
									<img src="<?php echo esc_url( $settings['login_logo_url'] ); ?>" alt="<?php esc_attr_e( 'Login logo preview', 'siddik-handover' ); ?>" />
								</div>
							<?php endif; ?>
							<p class="description"><?php esc_html_e( 'Replaces the WordPress logo on the login page.', 'siddik-handover' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Admin Bar Branding', 'siddik-handover' ); ?></th>
						<td>
							<fieldset>
								<label class="sh-field-option sh-field-option--spaced">
									<input
										type="radio"
										name="<?php echo esc_attr( Siddik_Handover::OPTION_KEY ); ?>[admin_bar_mode]"
										value="hide"
										<?php checked( $settings['admin_bar_mode'], 'hide' ); ?>
									/>
									<?php esc_html_e( 'Hide the WordPress logo completely', 'siddik-handover' ); ?>
								</label>
								<label class="sh-field-option sh-field-option--spaced">
									<input
										type="radio"
										name="<?php echo esc_attr( Siddik_Handover::OPTION_KEY ); ?>[admin_bar_mode]"
										value="text"
										<?php checked( $settings['admin_bar_mode'], 'text' ); ?>
									/>
									<?php esc_html_e( 'Replace with custom text', 'siddik-handover' ); ?>
								</label>
								<input
									type="text"
									class="regular-text"
									name="<?php echo esc_attr( Siddik_Handover::OPTION_KEY ); ?>[admin_bar_text]"
									value="<?php echo esc_attr( $settings['admin_bar_text'] ); ?>"
									placeholder="<?php esc_attr_e( 'Your Agency Name', 'siddik-handover' ); ?>"
								/>
							</fieldset>
						</td>
					</tr>
					<tr>
						<th scope="row">
							<label for="sh_footer_text"><?php esc_html_e( 'Admin Footer Text', 'siddik-handover' ); ?></label>
						</th>
						<td>
							<textarea
								class="large-text"
								rows="3"
								id="sh_footer_text"
								name="<?php echo esc_attr( Siddik_Handover::OPTION_KEY ); ?>[footer_text]"
							><?php echo esc_textarea( $settings['footer_text'] ); ?></textarea>
							<p class="description"><?php esc_html_e( 'Replaces "Thank you for creating with WordPress" in the admin footer. Basic HTML is allowed.', 'siddik-handover' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Settings', 'siddik-handover' ) ); ?>
			</form>
		</div>
		<?php
	}
}
