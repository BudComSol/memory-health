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
	const WARNING_THRESHOLD  = 70;
	const DANGER_THRESHOLD   = 85;
	const CRITICAL_THRESHOLD = 90;

	/**
	 * Get status from memory percentage.
	 *
	 * @param float $percentage Percentage used.
	 * @return array
	 */
	public static function get_status( $percentage ) {
		$percentage = (float) $percentage;

		if ( $percentage >= self::CRITICAL_THRESHOLD ) {
			return array(
				'key'     => 'critical',
				'label'   => __( 'Critical', 'memory-health' ),
				'color'   => '#DC3232',
				'message' => __( 'Your site is close to the memory limit and may become unstable.', 'memory-health' ),
				'title'   => __( 'Your memory usage is critical.', 'memory-health' ),
			);
		}

		if ( $percentage >= self::DANGER_THRESHOLD ) {
			return array(
				'key'     => 'danger',
				'label'   => __( 'Danger', 'memory-health' ),
				'color'   => '#D65A1E',
				'message' => __( 'Memory usage is very high and may affect updates or plugins.', 'memory-health' ),
				'title'   => __( 'Your memory usage is very high.', 'memory-health' ),
			);
		}

		if ( $percentage >= self::WARNING_THRESHOLD ) {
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
