<?php
/**
 * On-demand plugin comparison requests.
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TWCMI_Plugin_Profiler {
	public static function init() {
		add_action( 'wp_ajax_twcmi_profile', array( __CLASS__, 'request' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	public static function can_profile() {
		return current_user_can( 'manage_options' ) && current_user_can( 'activate_plugins' ) && ( ! is_multisite() || is_super_admin() );
	}

	public static function enqueue( $hook ) {
		if ( 'toplevel_page_' . TWCMI_Admin_Page::SLUG !== $hook || ! self::can_profile() || ! isset( $_GET['tab'] ) || 'profiler' !== sanitize_key( wp_unslash( $_GET['tab'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_enqueue_script( 'twcmi-profiler', TWCMI_URL . 'admin/assets/js/profiler.js', array(), TWCMI_VERSION, true );
		wp_localize_script(
			'twcmi-profiler',
			'twcmiProfiler',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'twcmi_profile' ),
				'strings' => array(
					'baseline' => __( 'Measuring baseline...', 'memory-health' ),
					'testing'  => __( 'Testing:', 'memory-health' ),
					'complete' => __( 'Finished. Baseline peak:', 'memory-health' ),
					'failed'   => __( 'The request failed. Check loopback access, server logs, and plugin dependencies.', 'memory-health' ),
					'none'     => __( 'No active plugins to test.', 'memory-health' ),
				),
			)
		);
	}

	private static function active_plugins() {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		$files = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$files = array_merge( $files, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		$installed = get_plugins();
		$plugins   = array();
		foreach ( array_unique( $files ) as $file ) {
			if ( isset( $installed[ $file ] ) ) {
				$plugins[] = array( 'file' => $file, 'name' => $installed[ $file ]['Name'] );
			}
		}
		return $plugins;
	}

	public static function request() {
		if ( ! self::can_profile() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to run the profiler.', 'memory-health' ) ), 403 );
		}
		check_ajax_referer( 'twcmi_profile', 'nonce' );

		$plugins = self::active_plugins();
		$plugin  = isset( $_POST['plugin'] ) && is_string( $_POST['plugin'] ) ? wp_unslash( $_POST['plugin'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' !== $plugin && ! in_array( $plugin, array_column( $plugins, 'file' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'The plugin is no longer active.', 'memory-health' ) ), 400 );
		}
		if ( ! defined( 'AUTH_KEY' ) || ! defined( 'AUTH_SALT' ) || strlen( AUTH_KEY ) < 32 || strlen( AUTH_SALT ) < 32 || 'put your unique phrase here' === AUTH_KEY || 'put your unique phrase here' === AUTH_SALT ) {
			wp_send_json_error( array( 'message' => __( 'Set unique WordPress authentication keys and salts before profiling.', 'memory-health' ) ), 500 );
		}

		$site_url     = wp_parse_url( site_url( '/' ) );
		$endpoint_url = wp_parse_url( TWCMI_URL );
		if ( ! is_array( $site_url ) || ! is_array( $endpoint_url ) || ! isset( $site_url['scheme'], $site_url['host'], $endpoint_url['scheme'], $endpoint_url['host'] ) || ! in_array( $site_url['scheme'], array( 'http', 'https' ), true ) || strtolower( $site_url['host'] ) !== strtolower( $endpoint_url['host'] ) || $site_url['scheme'] !== $endpoint_url['scheme'] || ( isset( $site_url['port'] ) ? $site_url['port'] : null ) !== ( isset( $endpoint_url['port'] ) ? $endpoint_url['port'] : null ) ) {
			wp_send_json_error( array( 'message' => __( 'The plugin URL must use the same origin as the WordPress site URL for loopback profiling.', 'memory-health' ) ), 500 );
		}

		$path    = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$payload = wp_json_encode( array( 'time' => time(), 'plugin' => $plugin, 'path' => $path ? $path : '/' ) );
		$result  = wp_remote_post(
			TWCMI_URL . 'profile-request.php',
			array(
				'timeout'     => 60,
				'redirection' => 0,
				'body'        => array(
					'payload'   => $payload,
					'signature' => hash_hmac( 'sha256', $payload, AUTH_KEY . AUTH_SALT ),
				),
			)
		);
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 502 );
		}
		$data = json_decode( wp_remote_retrieve_body( $result ), true );
		if ( 200 !== wp_remote_retrieve_response_code( $result ) || ! is_array( $data ) || empty( $data['success'] ) || ! isset( $data['peak'] ) || ! is_int( $data['peak'] ) || $data['peak'] <= 0 ) {
			wp_send_json_error( array( 'message' => __( 'The test request failed or was blocked. Check loopback access, server logs, and plugin dependencies.', 'memory-health' ) ), 502 );
		}
		wp_send_json_success( array( 'peak' => $data['peak'], 'plugins' => $plugins ) );
	}
}
