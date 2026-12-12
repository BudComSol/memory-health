<?php
/**
 * Admin memory alerts.
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows dismissible admin notices when memory crosses the configured threshold.
 */
class TWCMI_Admin_Alerts {
	const META_DISMISS_UNTIL = 'twcmi_alert_dismiss_until';
	const META_DISABLED      = 'twcmi_alert_disabled';
	const COOKIE_SESSION     = 'twcmi_alert_session_dismissed';
	const NONCE_ACTION       = 'twcmi_dismiss_alert';

	/**
	 * Start hooks.
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'render_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'wp_ajax_twcmi_dismiss_alert', array( __CLASS__, 'ajax_dismiss' ) );
	}

	/**
	 * Enqueue alert assets only in wp-admin.
	 */
	public static function enqueue_assets() {
		if ( ! self::should_consider_notice() ) {
			return;
		}

		wp_enqueue_style(
			'site-memory-inspector-admin',
			TWCMI_URL . 'admin/assets/css/admin.css',
			array(),
			TWCMI_VERSION
		);

		wp_enqueue_script(
			'site-memory-inspector-admin',
			TWCMI_URL . 'admin/assets/js/admin.js',
			array(),
			TWCMI_VERSION,
			true
		);

		wp_localize_script(
			'site-memory-inspector-admin',
			'twcmiAlerts',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
			)
		);
	}

	/**
	 * Render alert notice.
	 */
	public static function render_notice() {
		if ( ! self::should_show_notice() ) {
			return;
		}

		$memory        = TWCMI_Helper::get_memory_data();
		$severity      = $memory['status']['key'];
		if ( 'healthy' === $severity ) {
			$severity = 'warning';
		}
		$stroke_offset = 314 - ( 314 * (float) $memory['percentage_precise'] / 100 );
		?>
		<div class="notice wmh-alert-notice wmh-alert-<?php echo esc_attr( $severity ); ?>" data-wmh-alert>
			<button type="button" class="wmh-alert-close" data-wmh-dismiss="today" aria-label="<?php esc_attr_e( 'Dismiss Site Memory Inspector notice for today', 'memory-health' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
			<div class="wmh-alert-icon" aria-hidden="true">
				<span class="dashicons dashicons-heart"></span>
			</div>
			<div class="wmh-alert-content">
				<div class="wmh-alert-heading">
					<h2><?php esc_html_e( 'Site Memory Inspector', 'memory-health' ); ?></h2>
					<span><?php esc_html_e( 'High Memory Usage', 'memory-health' ); ?></span>
				</div>
				<p class="wmh-alert-message">
					<?php esc_html_e( 'Your website is currently using', 'memory-health' ); ?>
					<strong><?php echo esc_html( $memory['percentage'] ); ?>%</strong>
					<?php esc_html_e( 'of available memory.', 'memory-health' ); ?>
				</p>
				<p class="wmh-alert-description"><?php esc_html_e( 'High memory usage may cause failed updates, slow admin pages, or plugin instability.', 'memory-health' ); ?></p>
				<div class="wmh-alert-stats">
					<?php self::render_stat( __( 'Current Usage', 'memory-health' ), $memory['current'], 'dashicons-editor-table' ); ?>
					<?php self::render_stat( __( 'Peak Usage', 'memory-health' ), $memory['peak'], 'dashicons-chart-area' ); ?>
					<?php self::render_stat( __( 'PHP Memory Limit', 'memory-health' ), $memory['php_limit'], 'dashicons-performance' ); ?>
				</div>
			</div>
			<div class="wmh-alert-meter" style="--wmh-alert-offset: <?php echo esc_attr( $stroke_offset ); ?>;">
				<svg viewBox="0 0 120 120" role="img" aria-label="<?php
				/* translators: %d: percentage of memory used. */
				echo esc_attr( sprintf( __( '%d%% memory used', 'memory-health' ), $memory['percentage'] ) );
				?>">
					<circle class="wmh-alert-meter-track" cx="60" cy="60" r="50"></circle>
					<circle class="wmh-alert-meter-progress" cx="60" cy="60" r="50" stroke-dasharray="314" stroke-dashoffset="<?php echo esc_attr( $stroke_offset ); ?>"></circle>
				</svg>
				<strong><?php echo esc_html( $memory['percentage'] ); ?><span>%</span></strong>
				<small><?php esc_html_e( 'Memory Used', 'memory-health' ); ?></small>
			</div>
			<div class="wmh-alert-actions">
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . TWCMI_Admin_Page::SLUG ) ); ?>"><?php esc_html_e( 'View Memory Report', 'memory-health' ); ?></a>
				<button type="button" class="button wmh-alert-dismiss" data-wmh-dismiss="today"><?php esc_html_e( 'Dismiss for Today', 'memory-health' ); ?></button>
				<button type="button" class="button-link wmh-alert-disable" data-wmh-dismiss="permanent"><?php esc_html_e( 'Don\'t show again', 'memory-health' ); ?></button>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle AJAX dismissal.
	 */
	public static function ajax_dismiss() {
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		if ( ! is_user_logged_in() || ! self::current_user_role_allowed() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to dismiss this notice.', 'memory-health' ) ), 403 );
		}

		$action  = isset( $_POST['dismissAction'] ) ? sanitize_key( wp_unslash( $_POST['dismissAction'] ) ) : '';
		$user_id = get_current_user_id();

		if ( 'permanent' === $action ) {
			update_user_meta( $user_id, self::META_DISABLED, 1 );
			wp_send_json_success();
		}

		if ( 'today' === $action ) {
			$settings = TWCMI::get_settings();

			if ( 'session' === $settings['notice_frequency'] ) {
				setcookie( self::COOKIE_SESSION, '1', 0, ADMIN_COOKIE_PATH ? ADMIN_COOKIE_PATH : '/', COOKIE_DOMAIN, is_ssl(), true );
			} else {
				update_user_meta( $user_id, self::META_DISMISS_UNTIL, time() + DAY_IN_SECONDS );
			}

			wp_send_json_success();
		}

		wp_send_json_error( array( 'message' => __( 'Invalid dismissal action.', 'memory-health' ) ), 400 );
	}

	/**
	 * Whether the notice may need assets.
	 *
	 * @return bool
	 */
	private static function should_consider_notice() {
		$settings = TWCMI::get_settings();

		return is_admin() && ! empty( $settings['enable_admin_alerts'] ) && is_user_logged_in() && self::current_user_role_allowed();
	}

	/**
	 * Whether to show the notice.
	 *
	 * @return bool
	 */
	private static function should_show_notice() {
		if ( ! self::should_consider_notice() || self::is_dismissed() ) {
			return false;
		}

		$settings = TWCMI::get_settings();
		$memory   = TWCMI_Helper::get_memory_data();

		return $memory['percentage'] >= (int) $settings['alert_threshold'];
	}

	/**
	 * Whether the current user can see alerts.
	 *
	 * @return bool
	 */
	private static function current_user_role_allowed() {
		$user = wp_get_current_user();

		if ( empty( $user->roles ) ) {
			return false;
		}

		$settings = TWCMI::get_settings();
		$roles    = isset( $settings['alert_roles'] ) && is_array( $settings['alert_roles'] ) ? $settings['alert_roles'] : array( 'administrator' );

		return (bool) array_intersect( array_map( 'sanitize_key', $user->roles ), array_map( 'sanitize_key', $roles ) );
	}

	/**
	 * Whether alert has been dismissed for the current user.
	 *
	 * @return bool
	 */
	private static function is_dismissed() {
		$user_id = get_current_user_id();

		if ( get_user_meta( $user_id, self::META_DISABLED, true ) ) {
			return true;
		}

		$settings = TWCMI::get_settings();

		if ( 'session' === $settings['notice_frequency'] ) {
			return ! empty( $_COOKIE[ self::COOKIE_SESSION ] );
		}

		$dismiss_until = absint( get_user_meta( $user_id, self::META_DISMISS_UNTIL, true ) );

		return $dismiss_until > time();
	}

	/**
	 * Render a stat item.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param string $icon Dashicon class.
	 */
	private static function render_stat( $label, $value, $icon ) {
		?>
		<div class="wmh-alert-stat">
			<span class="dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
			<div>
				<span><?php echo esc_html( $label ); ?></span>
				<strong><?php echo esc_html( $value ); ?></strong>
			</div>
		</div>
		<?php
	}
}
