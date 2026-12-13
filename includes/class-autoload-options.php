<?php
/**
 * Read-only autoloaded option statistics.
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TWCMI_Autoload_Options {
	/**
	 * Get stored sizes for the current site.
	 *
	 * @param bool $include_largest Whether to retrieve the largest option names and sizes.
	 * @return array|false Statistics, or false if a query fails.
	 */
	public static function get_data( $include_largest = false ) {
		global $wpdb;

		$values = function_exists( 'wp_autoload_values_to_autoload' ) ? wp_autoload_values_to_autoload() : array( 'yes' );
		$data   = array( 'option_count' => 0, 'total_bytes' => 0, 'options' => array() );
		if ( empty( $values ) ) {
			return $data;
		}

		$placeholders = implode( ', ', array_fill( 0, count( $values ), '%s' ) );
		// Placeholders are generated from the value count; values are passed to prepare.
		// Results are intentionally uncached to provide a current on-demand snapshot.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$query   = $wpdb->prepare(
			"SELECT COUNT(*) AS option_count, COALESCE(SUM(OCTET_LENGTH(option_value)), 0) AS total_bytes FROM {$wpdb->options} WHERE autoload IN ($placeholders)",
			$values
		);
		$summary = $wpdb->get_row( $query, ARRAY_A );
		if ( ! empty( $wpdb->last_error ) || ! is_array( $summary ) ) {
			return false;
		}
		$data['option_count'] = $summary['option_count'];
		$data['total_bytes']  = $summary['total_bytes'];

		if ( $include_largest ) {
			$query = $wpdb->prepare(
				"SELECT option_name, OCTET_LENGTH(option_value) AS size_bytes FROM {$wpdb->options} WHERE autoload IN ($placeholders) ORDER BY size_bytes DESC, option_name ASC LIMIT 10",
				$values
			);
			$data['options'] = $wpdb->get_results( $query, ARRAY_A );
			if ( ! empty( $wpdb->last_error ) || ! is_array( $data['options'] ) ) {
				return false;
			}
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $data;
	}

	/**
	 * Format a stored option size, including zero bytes.
	 *
	 * @param int|string $bytes Size in bytes.
	 * @return string
	 */
	public static function format_size( $bytes ) {
		return (int) $bytes > 0 ? size_format( (int) $bytes, 2 ) : __( '0 B', 'memory-health' );
	}
}
