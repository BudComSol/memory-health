<?php
/**
 * Admin bar indicator.
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a lightweight memory indicator to the admin bar.
 */
class TWCMI_Admin_Bar {
	/**
	 * Start hooks.
	 */
	public static function init() {
		add_action( 'admin_bar_menu', array( __CLASS__, 'render' ), 90 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_styles' ) );
	}

	/**
	 * Render admin bar node.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar Admin bar instance.
	 */
	public static function render( $wp_admin_bar ) {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = TWCMI::get_settings();
		if ( empty( $settings['enable_admin_bar'] ) ) {
			return;
		}

		$memory = TWCMI_Helper::get_memory_data();
		$status = $memory['status'];
		$title  = sprintf(
			/* translators: 1: current usage, 2: limit, 3: percentage used. */
			__( 'Memory: %1$s / %2$s (%3$d%%)', 'memory-health' ),
			$memory['current'],
			$memory['limit'],
			$memory['percentage']
		);

		$wp_admin_bar->add_node(
			array(
				'id'    => 'memory-health',
				'title' => '<span class="ab-icon dashicons dashicons-chart-line" aria-hidden="true"></span><span class="ab-label">' . esc_html( $title ) . '</span>',
				'href'  => admin_url( 'admin.php?page=' . TWCMI_Admin_Page::SLUG ),
				'meta'  => array(
					'class' => 'site-memory-inspector-admin-bar site-memory-inspector-admin-bar-' . sanitize_html_class( $status['key'] ),
				),
			)
		);
	}

	/**
	 * Enqueue admin bar styles.
	 */
	public static function enqueue_styles() {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_enqueue_style(
			'site-memory-inspector-admin-bar',
			TWCMI_URL . 'admin/assets/css/admin-bar.css',
			array(),
			TWCMI_VERSION
		);
	}
}
