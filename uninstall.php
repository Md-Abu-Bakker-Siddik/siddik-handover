<?php
/**
 * Uninstall routine — removes all plugin data from the database.
 *
 * @package SiddikHandover
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'siddik_handover_settings' );
