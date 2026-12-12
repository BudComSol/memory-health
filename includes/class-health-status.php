<?php
/**
 * Health status helper.
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Calculates memory health labels and messages.
 */
class TWCMI_Status {
	/**
	 * Get status from memory percentage.
	 *
	 * @param float $percentage Percentage used.
	 * @return array
	 */
	public static function get_status( $percentage ) {
		$percentage = (float) $percentage;

		if ( $percentage >= 90 ) {
			return array(
				'key'     => 'critical',
				'label'   => __( 'Critical', 'memory-health' ),
				'color'   => '#DC3232',
				'message' => __( 'Your site is close to the memory limit and may become unstable.', 'memory-health' ),
				'title'   => __( 'Your memory usage is critical.', 'memory-health' ),
			);
		}

		if ( $percentage >= 70 ) {
			return array(
				'key'     => 'warning',
				'label'   => __( 'Warning', 'memory-health' ),
				'color'   => '#FFB900',
				'message' => __( 'Your memory usage is getting high and may affect updates or plugins.', 'memory-health' ),
				'title'   => __( 'Your memory usage needs attention.', 'memory-health' ),
			);
		}

		return array(
			'key'     => 'healthy',
			'label'   => __( 'Healthy', 'memory-health' ),
			'color'   => '#46B450',
			'message' => __( 'Your site is using memory well within the recommended limit.', 'memory-health' ),
			'title'   => __( 'Your memory usage is healthy.', 'memory-health' ),
		);
	}
}
