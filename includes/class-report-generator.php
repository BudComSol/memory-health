<?php
/**
 * Server report generator.
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds plain text reports for support sharing.
 */
class TWCMI_Report_Generator {
	/**
	 * Generate report text.
	 *
	 * @param bool $show_server_ip Whether to include server IP.
	 * @return string
	 */
	public static function generate( $show_server_ip = false ) {
		$memory   = TWCMI_Helper::get_memory_data();
		$server   = TWCMI_Helper::get_server_info( $show_server_ip );
		$autoload = TWCMI_Autoload_Options::get_data();
		$lines    = array(
			'WordPress Version: ' . $server['wordpress_version'],
			'PHP Version: ' . $server['php_version'],
			'Memory Usage: ' . $memory['current'],
			'Peak Usage: ' . $memory['peak'],
			'WordPress Memory Limit: ' . $memory['wordpress_limit'],
			'WordPress Maximum Memory Limit: ' . ( defined( 'WP_MAX_MEMORY_LIMIT' ) ? WP_MAX_MEMORY_LIMIT : __( 'Unavailable', 'memory-health' ) ),
			'PHP Memory Limit (current request): ' . ( false !== $memory['php_limit'] && '' !== $memory['php_limit'] ? $memory['php_limit'] : __( 'Unavailable', 'memory-health' ) ),
			'External Object Cache: ' . TWCMI_Helper::get_object_cache_status(),
			'Autoloaded Options Stored Size (current site): ' . ( false === $autoload ? __( 'Unavailable (database query failed)', 'memory-health' ) : TWCMI_Autoload_Options::format_size( $autoload['total_bytes'] ) ),
			'Database: ' . $server['database_version'],
			'Server Software: ' . $server['server_software'],
			'Server OS: ' . $server['server_os'],
			'Theme: ' . $server['current_theme'],
		);

		if ( $show_server_ip && isset( $server['server_ip'] ) ) {
			$lines[] = 'Server IP: ' . $server['server_ip'];
		}

		return implode( "\n", $lines );
	}
}
