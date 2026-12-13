<?php
/**
 * Memory and server data helper.
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides lightweight memory and environment data.
 */
class TWCMI_Helper {
	/**
	 * Describe whether WordPress is using an external object cache.
	 *
	 * @return string
	 */
	public static function get_object_cache_status() {
		return wp_using_ext_object_cache() ? __( 'In use', 'memory-health' ) : __( 'Not in use', 'memory-health' );
	}

	/**
	 * Get memory data.
	 *
	 * @return array
	 */
	public static function get_memory_data() {
		$current_bytes = memory_get_usage( true );
		$peak_bytes    = memory_get_peak_usage( true );
		$wordpress_limit = defined( 'WP_MEMORY_LIMIT' ) ? WP_MEMORY_LIMIT : ini_get( 'memory_limit' );
		$php_limit     = ini_get( 'memory_limit' );
		$limit_bytes   = self::size_to_bytes( $wordpress_limit );

		if ( $limit_bytes <= 0 ) {
			$limit_bytes = self::size_to_bytes( $php_limit );
		}

		$percentage = $limit_bytes > 0 ? min( 100, ( $current_bytes / $limit_bytes ) * 100 ) : 0;
		$status     = TWCMI_Status::get_status( $percentage );

		return array(
			'current_bytes'      => $current_bytes,
			'peak_bytes'         => $peak_bytes,
			'wordpress_limit'    => $wordpress_limit,
			'php_limit'          => $php_limit,
			'limit_bytes'        => $limit_bytes,
			'percentage'         => round( $percentage ),
			'percentage_precise' => round( $percentage, 1 ),
			'current'            => self::format_bytes( $current_bytes ),
			'peak'               => self::format_bytes( $peak_bytes ),
			'limit'              => self::format_bytes( $limit_bytes ),
			'status'             => $status,
		);
	}

	/**
	 * Get server information.
	 *
	 * @param bool $show_server_ip Whether to include server IP.
	 * @return array
	 */
	public static function get_server_info( $show_server_ip = false ) {
		global $wpdb;

		$theme = wp_get_theme();
		$info  = array(
			'php_version'       => PHP_VERSION,
			'wordpress_version' => get_bloginfo( 'version' ),
			'server_software'   => isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : __( 'Not available', 'memory-health' ),
			'database_version'  => method_exists( $wpdb, 'db_version' ) ? $wpdb->db_version() : __( 'Not available', 'memory-health' ),
			'server_os'         => php_uname( 's' ) . ' ' . php_uname( 'm' ),
			'current_theme'     => $theme->get( 'Name' ),
		);

		if ( $show_server_ip ) {
			$info['server_ip'] = isset( $_SERVER['SERVER_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_ADDR'] ) ) : __( 'Not available', 'memory-health' );
		}

		return $info;
	}

	/**
	 * Convert shorthand size to bytes.
	 *
	 * @param string $size Size string.
	 * @return int
	 */
	public static function size_to_bytes( $size ) {
		$size = trim( (string) $size );

		if ( '' === $size || '-1' === $size ) {
			return 0;
		}

		$unit  = strtolower( substr( $size, -1 ) );
		$value = (float) $size;

		switch ( $unit ) {
			case 'g':
				$value *= 1024;
				// Fall through.
			case 'm':
				$value *= 1024;
				// Fall through.
			case 'k':
				$value *= 1024;
				break;
		}

		return (int) round( $value );
	}

	/**
	 * Format bytes in MB.
	 *
	 * @param int $bytes Bytes.
	 * @return string
	 */
	public static function format_bytes( $bytes ) {
		$bytes = (int) $bytes;

		if ( $bytes <= 0 ) {
			return __( 'Unlimited', 'memory-health' );
		}

		return sprintf(
			/* translators: %s: memory size in megabytes. */
			__( '%s MB', 'memory-health' ),
			number_format_i18n( $bytes / MB_IN_BYTES, 2 )
		);
	}
}
