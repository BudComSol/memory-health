<?php
/**
 * Footer display.
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds optional memory information to the admin footer.
 */
class TWCMI_Footer_Display {
	/**
	 * Start hooks.
	 */
	public static function init() {
		add_filter( 'admin_footer_text', array( __CLASS__, 'render' ), 20 );
	}

	/**
	 * Render footer text.
	 *
	 * @param string $text Existing footer text.
	 * @return string
	 */
	public static function render( $text ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $text;
		}

		$settings = TWCMI::get_settings();
		if ( empty( $settings['enable_footer_display'] ) ) {
			return $text;
		}

		$memory = TWCMI_Helper::get_memory_data();
		$extra  = sprintf(
			/* translators: 1: current usage, 2: limit, 3: percentage, 4: PHP version. */
			__( 'Memory: %1$s / %2$s (%3$d%%) | PHP %4$s', 'memory-health' ),
			$memory['current'],
			$memory['limit'],
			$memory['percentage'],
			PHP_VERSION
		);

		return wp_kses_post( $text ) . ' <span class="site-memory-inspector-footer">| ' . esc_html( $extra ) . '</span>';
	}
}
