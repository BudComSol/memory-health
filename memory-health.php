<?php
/**
 * Plugin Name: Site Memory Inspector
 * Description: Monitor your WordPress memory usage with a clean, lightweight dashboard.
 * Plugin URl: https://wordpress.org/plugins/memory-health
 * Version: 1.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: SnappaGuy
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: memory-health
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TWCMI_VERSION', '1.0.1' );
define( 'TWCMI_FILE', __FILE__ );
define( 'TWCMI_DIR', plugin_dir_path( __FILE__ ) );
define( 'TWCMI_URL', plugin_dir_url( __FILE__ ) );
define( 'TWCMI_OPTION', 'twcmi_settings' );

require_once TWCMI_DIR . 'includes/class-health-status.php';
require_once TWCMI_DIR . 'includes/class-memory-helper.php';
require_once TWCMI_DIR . 'includes/class-report-generator.php';
require_once TWCMI_DIR . 'includes/class-plugin-profiler.php';
require_once TWCMI_DIR . 'admin/class-admin-page.php';
require_once TWCMI_DIR . 'admin/class-dashboard-widget.php';
require_once TWCMI_DIR . 'admin/class-admin-bar.php';
require_once TWCMI_DIR . 'admin/class-footer-display.php';
require_once TWCMI_DIR . 'admin/class-admin-alerts.php';

/**
 * Main plugin bootstrap.
 */
final class TWCMI {
	/**
	 * Start plugin hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );

		TWCMI_Admin_Page::init();
		TWCMI_Admin_Bar::init();
		TWCMI_Dashboard_Widget::init();
		TWCMI_Footer_Display::init();
		TWCMI_Admin_Alerts::init();
		TWCMI_Plugin_Profiler::init();
	}

	/**
	 * Register the settings option.
	 */
	public static function register_settings() {
		register_setting(
			'twcmi_settings',
			TWCMI_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::default_settings(),
			)
		);
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function default_settings() {
		return array(
			'enable_admin_bar'       => 1,
			'enable_dashboard_widget' => 1,
			'enable_footer_display'  => 0,
			'show_server_ip'         => 0,
			'auto_refresh_dashboard' => 0,
			'refresh_interval'       => 60,
			'enable_admin_alerts'    => 1,
			'alert_threshold'        => 90,
			'notice_frequency'       => 'daily',
			'alert_roles'            => array( 'administrator' ),
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public static function get_settings() {
		$saved = get_option( TWCMI_OPTION, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, self::default_settings() );
	}

	/**
	 * Sanitize settings.
	 *
	 * @param array $input Raw settings.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = self::default_settings();
		$output   = array();

		$output['enable_admin_bar']       = empty( $input['enable_admin_bar'] ) ? 0 : 1;
		$output['enable_dashboard_widget'] = empty( $input['enable_dashboard_widget'] ) ? 0 : 1;
		$output['enable_footer_display']  = empty( $input['enable_footer_display'] ) ? 0 : 1;
		$output['show_server_ip']         = empty( $input['show_server_ip'] ) ? 0 : 1;
		$output['auto_refresh_dashboard'] = empty( $input['auto_refresh_dashboard'] ) ? 0 : 1;
		$output['enable_admin_alerts']    = empty( $input['enable_admin_alerts'] ) ? 0 : 1;

		$intervals = array( 30, 60, 120 );
		$interval  = isset( $input['refresh_interval'] ) ? absint( $input['refresh_interval'] ) : $defaults['refresh_interval'];
		$output['refresh_interval'] = in_array( $interval, $intervals, true ) ? $interval : $defaults['refresh_interval'];

		$thresholds = array( 70, 80, 90 );
		$threshold  = isset( $input['alert_threshold'] ) ? absint( $input['alert_threshold'] ) : $defaults['alert_threshold'];
		$output['alert_threshold'] = in_array( $threshold, $thresholds, true ) ? $threshold : $defaults['alert_threshold'];

		$frequencies = array( 'session', 'daily' );
		$frequency   = isset( $input['notice_frequency'] ) ? sanitize_text_field( wp_unslash( $input['notice_frequency'] ) ) : $defaults['notice_frequency'];
		$output['notice_frequency'] = in_array( $frequency, $frequencies, true ) ? $frequency : $defaults['notice_frequency'];

		$roles          = isset( $input['alert_roles'] ) && is_array( $input['alert_roles'] ) ? $input['alert_roles'] : $defaults['alert_roles'];
		$editable_roles = array_keys( get_editable_roles() );
		$output['alert_roles'] = array_values(
			array_intersect(
				array_map( 'sanitize_key', $roles ),
				$editable_roles
			)
		);

		if ( empty( $output['alert_roles'] ) ) {
			$output['alert_roles'] = $defaults['alert_roles'];
		}

		return $output;
	}
}

register_activation_hook( __FILE__, 'twcmi_activate' );

/**
 * Store default settings on activation.
 */
function twcmi_activate() {
	if ( false === get_option( TWCMI_OPTION, false ) ) {
		add_option( TWCMI_OPTION, TWCMI::default_settings() );
	}
}

TWCMI::init();
