<?php
/**
 * Admin page.
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders the main dashboard and settings page.
 */
class TWCMI_Admin_Page {
	/**
	 * Menu slug.
	 */
	const SLUG = 'memory-health';

	/**
	 * Start hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Register admin menu pages.
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'Site Memory Inspector', 'memory-health' ),
			__( 'SMI', 'memory-health' ),
			'manage_options',
			self::SLUG,
			array( __CLASS__, 'render_page' ),
			'dashicons-heart',
			80
		);
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook Current hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook ) {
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
	}

	/**
	 * Render page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access Site Memory Inspector.', 'memory-health' ) );
		}

		// This parameter selects a read-only view and does not change settings.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'thresholds' === $tab ) {
			self::render_thresholds_page();
			return;
		}

		$settings       = TWCMI::get_settings();
		$memory         = TWCMI_Helper::get_memory_data();
		$server         = TWCMI_Helper::get_server_info( ! empty( $settings['show_server_ip'] ) );
		$report         = TWCMI_Report_Generator::generate( ! empty( $settings['show_server_ip'] ) );
		$status         = $memory['status'];
		$circumference  = 314;
		$stroke_offset  = $circumference - ( $circumference * (float) $memory['percentage_precise'] / 100 );
		$refresh_active = ! empty( $settings['auto_refresh_dashboard'] );
		$refresh        = absint( $settings['refresh_interval'] );

		if ( $refresh_active && in_array( $refresh, array( 30, 60, 120 ), true ) ) {
			echo '<meta http-equiv="refresh" content="' . esc_attr( $refresh ) . '">';
		}
		?>
		<div class="wrap site-memory-inspector-wrap">
			<header class="wmh-header">
				<div>
					<h1><?php esc_html_e( 'Site Memory Inspector', 'memory-health' ); ?></h1>
					<p><?php esc_html_e( 'Real-time overview of your WordPress memory usage.', 'memory-health' ); ?></p>
				</div>
				<span class="wmh-status-badge wmh-status-<?php echo esc_attr( $status['key'] ); ?>">
					<span aria-hidden="true"></span><?php echo esc_html( $status['label'] ); ?>
				</span>
			</header>

			<?php self::render_tabs( 'dashboard' ); ?>

			<div class="wmh-layout">
				<main class="wmh-main">
					<section class="wmh-card wmh-memory-card" aria-labelledby="wmh-memory-title">
						<h2 id="wmh-memory-title"><?php esc_html_e( 'Memory Usage', 'memory-health' ); ?></h2>
						<div class="wmh-memory-grid">
							<div class="wmh-gauge" style="--wmh-status-color: <?php echo esc_attr( $status['color'] ); ?>;">
								<svg viewBox="0 0 120 120" role="img" aria-label="<?php
								/* translators: 1: current memory usage, 2: memory limit. */
								echo esc_attr( sprintf( __( '%1$s of %2$s used', 'memory-health' ), $memory['current'], $memory['limit'] ) );
								?>">
									<circle class="wmh-gauge-track" cx="60" cy="60" r="50"></circle>
									<circle class="wmh-gauge-progress" cx="60" cy="60" r="50" stroke-dasharray="<?php echo esc_attr( $circumference ); ?>" stroke-dashoffset="<?php echo esc_attr( $stroke_offset ); ?>"></circle>
								</svg>
								<div class="wmh-gauge-text">
									<strong><?php echo esc_html( $memory['current'] ); ?></strong>
									<span><?php
									/* translators: %s: memory limit. */
									echo esc_html( sprintf( __( 'of %s', 'memory-health' ), $memory['limit'] ) );
									?></span>
									<b><?php
									/* translators: %d: percentage of memory used. */
									echo esc_html( sprintf( __( '%d%% Used', 'memory-health' ), $memory['percentage'] ) );
									?></b>
								</div>
							</div>

							<dl class="wmh-stats-list">
								<div><dt><?php esc_html_e( 'Current Usage', 'memory-health' ); ?></dt><dd><?php echo esc_html( $memory['current'] ); ?></dd></div>
								<div><dt><?php esc_html_e( 'Peak Usage', 'memory-health' ); ?></dt><dd><?php echo esc_html( $memory['peak'] ); ?></dd></div>
								<div><dt><?php esc_html_e( 'WordPress Memory Limit', 'memory-health' ); ?></dt><dd><?php echo esc_html( $memory['wordpress_limit'] ); ?></dd></div>
								<div><dt><?php esc_html_e( 'PHP Memory Limit', 'memory-health' ); ?></dt><dd><?php echo esc_html( $memory['php_limit'] ); ?></dd></div>
								<div><dt><?php esc_html_e( 'Health Status', 'memory-health' ); ?></dt><dd><span class="wmh-pill wmh-status-<?php echo esc_attr( $status['key'] ); ?>"><?php echo esc_html( $status['label'] ); ?></span></dd></div>
							</dl>
						</div>
						<div class="wmh-health-message wmh-message-<?php echo esc_attr( $status['key'] ); ?>">
							<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
							<div>
								<strong><?php echo esc_html( $status['title'] ); ?></strong>
								<p><?php echo esc_html( $status['message'] ); ?></p>
							</div>
						</div>
					</section>

					<section class="wmh-card" aria-labelledby="wmh-server-title">
						<h2 id="wmh-server-title"><?php esc_html_e( 'Server Information', 'memory-health' ); ?></h2>
						<div class="wmh-server-grid">
							<?php self::render_info_item( __( 'PHP Version', 'memory-health' ), $server['php_version'], 'dashicons-admin-tools' ); ?>
							<?php self::render_info_item( __( 'WordPress Version', 'memory-health' ), $server['wordpress_version'], 'dashicons-wordpress' ); ?>
							<?php self::render_info_item( __( 'Server Software', 'memory-health' ), $server['server_software'], 'dashicons-admin-site' ); ?>
							<?php self::render_info_item( __( 'Database Version', 'memory-health' ), $server['database_version'], 'dashicons-database' ); ?>
							<?php self::render_info_item( __( 'Server OS', 'memory-health' ), $server['server_os'], 'dashicons-cloud' ); ?>
							<?php self::render_info_item( __( 'Current Theme', 'memory-health' ), $server['current_theme'], 'dashicons-admin-appearance' ); ?>
							<?php if ( ! empty( $settings['show_server_ip'] ) && isset( $server['server_ip'] ) ) : ?>
								<?php self::render_info_item( __( 'Server IP', 'memory-health' ), $server['server_ip'], 'dashicons-shield' ); ?>
							<?php endif; ?>
						</div>
					</section>

					<section class="wmh-actions" aria-label="<?php esc_attr_e( 'Server report actions', 'memory-health' ); ?>">
						<button type="button" class="button button-primary wmh-copy-report" data-report="<?php echo esc_attr( $report ); ?>">
							<?php esc_html_e( 'Copy Server Report', 'memory-health' ); ?>
						</button>
						<span class="wmh-copy-feedback" role="status" aria-live="polite"></span>
						<span class="wmh-updated"><?php esc_html_e( 'Last updated: just now', 'memory-health' ); ?></span>
					</section>
				</main>

				<aside class="wmh-sidebar">
					<section class="wmh-card" aria-labelledby="wmh-guide-title">
						<h2 id="wmh-guide-title"><?php esc_html_e( 'Status Guide', 'memory-health' ); ?></h2>
						<ul class="wmh-guide">
							<li><span class="wmh-dot wmh-dot-healthy"></span><strong><?php esc_html_e( 'Healthy', 'memory-health' ); ?></strong><span><?php esc_html_e( 'Below 70%', 'memory-health' ); ?></span><p><?php esc_html_e( 'Your site is using memory well.', 'memory-health' ); ?></p></li>
							<li><span class="wmh-dot wmh-dot-warning"></span><strong><?php esc_html_e( 'Warning', 'memory-health' ); ?></strong><span><?php esc_html_e( '70 - below 85%', 'memory-health' ); ?></span><p><?php esc_html_e( 'Memory usage is high.', 'memory-health' ); ?></p></li>
							<li><span class="wmh-dot wmh-dot-danger"></span><strong><?php esc_html_e( 'Danger', 'memory-health' ); ?></strong><span><?php esc_html_e( '85 - below 90%', 'memory-health' ); ?></span><p><?php esc_html_e( 'Memory usage is very high.', 'memory-health' ); ?></p></li>
							<li><span class="wmh-dot wmh-dot-critical"></span><strong><?php esc_html_e( 'Critical', 'memory-health' ); ?></strong><span><?php esc_html_e( '90 - 100%', 'memory-health' ); ?></span><p><?php esc_html_e( 'Your site may become unstable.', 'memory-health' ); ?></p></li>
						</ul>
					</section>

					<section class="wmh-card" aria-labelledby="wmh-settings-title">
						<h2 id="wmh-settings-title"><?php esc_html_e( 'Settings', 'memory-health' ); ?></h2>
						<form method="post" action="options.php" class="wmh-settings-form">
							<?php settings_fields( 'twcmi_settings' ); ?>
							<h3><?php esc_html_e( 'General', 'memory-health' ); ?></h3>
							<?php self::render_checkbox( 'enable_admin_bar', __( 'Enable Admin Bar Indicator', 'memory-health' ), $settings ); ?>
							<?php self::render_checkbox( 'enable_dashboard_widget', __( 'Enable Dashboard Widget', 'memory-health' ), $settings ); ?>
							<?php self::render_checkbox( 'enable_footer_display', __( 'Enable Footer Display', 'memory-health' ), $settings ); ?>
							<?php self::render_checkbox( 'show_server_ip', __( 'Show Server IP', 'memory-health' ), $settings ); ?>
							<?php self::render_checkbox( 'auto_refresh_dashboard', __( 'Auto Refresh Dashboard', 'memory-health' ), $settings ); ?>
							<label class="wmh-field">
								<span><?php esc_html_e( 'Refresh Interval', 'memory-health' ); ?></span>
								<select name="<?php echo esc_attr( TWCMI_OPTION ); ?>[refresh_interval]">
									<?php foreach ( array( 30, 60, 120 ) as $interval ) : ?>
										<option value="<?php echo esc_attr( $interval ); ?>" <?php selected( (int) $settings['refresh_interval'], $interval ); ?>>
											<?php
											/* translators: %d: refresh interval in seconds. */
											echo esc_html( sprintf( __( '%d seconds', 'memory-health' ), $interval ) );
											?>
										</option>
									<?php endforeach; ?>
								</select>
							</label>
							<h3><?php esc_html_e( 'Notifications', 'memory-health' ); ?></h3>
							<?php self::render_checkbox( 'enable_admin_alerts', __( 'Enable Admin Memory Alerts', 'memory-health' ), $settings ); ?>
							<label class="wmh-field">
								<span><?php esc_html_e( 'Alert Threshold', 'memory-health' ); ?></span>
								<select name="<?php echo esc_attr( TWCMI_OPTION ); ?>[alert_threshold]">
									<?php foreach ( array( 70, 80, 90 ) as $threshold ) : ?>
										<option value="<?php echo esc_attr( $threshold ); ?>" <?php selected( (int) $settings['alert_threshold'], $threshold ); ?>>
											<?php
											if ( 90 === $threshold ) {
												/* translators: %d: recommended memory usage alert threshold percentage. */
												$threshold_label = sprintf( __( '%d%% (Recommended)', 'memory-health' ), $threshold );
											} else {
												/* translators: %d: memory usage alert threshold percentage. */
												$threshold_label = sprintf( __( '%d%%', 'memory-health' ), $threshold );
											}
											echo esc_html( $threshold_label );
											?>
										</option>
									<?php endforeach; ?>
								</select>
							</label>
							<label class="wmh-field">
								<span><?php esc_html_e( 'Notice Frequency', 'memory-health' ); ?></span>
								<select name="<?php echo esc_attr( TWCMI_OPTION ); ?>[notice_frequency]">
									<option value="session" <?php selected( $settings['notice_frequency'], 'session' ); ?>><?php esc_html_e( 'Once per session', 'memory-health' ); ?></option>
									<option value="daily" <?php selected( $settings['notice_frequency'], 'daily' ); ?>><?php esc_html_e( 'Once per 24 hours', 'memory-health' ); ?></option>
								</select>
							</label>
							<label class="wmh-field wmh-field-roles">
								<span><?php esc_html_e( 'Who can see the notice', 'memory-health' ); ?></span>
								<select name="<?php echo esc_attr( TWCMI_OPTION ); ?>[alert_roles][]" multiple>
									<?php
									$roles = get_editable_roles();
									foreach ( $roles as $role_key => $role ) :
										?>
										<option value="<?php echo esc_attr( $role_key ); ?>" <?php selected( in_array( $role_key, (array) $settings['alert_roles'], true ) ); ?>>
											<?php echo esc_html( translate_user_role( $role['name'] ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</label>
							<?php submit_button( __( 'Save Settings', 'memory-health' ), 'secondary', 'submit', false ); ?>
						</form>
					</section>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Render navigation between the dashboard and threshold details.
	 *
	 * @param string $active Active tab.
	 */
	private static function render_tabs( $active ) {
		$base = admin_url( 'admin.php?page=' . self::SLUG );
		$tabs = array(
			'dashboard'  => __( 'Dashboard', 'memory-health' ),
			'thresholds' => __( 'Memory Thresholds', 'memory-health' ),
		);
		echo '<nav class="nav-tab-wrapper wmh-tabs" aria-label="' . esc_attr__( 'Site Memory Inspector views', 'memory-health' ) . '">';
		foreach ( $tabs as $tab => $label ) {
			$url = 'dashboard' === $tab ? $base : add_query_arg( 'tab', $tab, $base );
			printf(
				'<a href="%1$s" class="nav-tab%2$s"%3$s>%4$s</a>',
				esc_url( $url ),
				$active === $tab ? ' nav-tab-active' : '',
				$active === $tab ? ' aria-current="page"' : '',
				esc_html( $label )
			);
		}
		echo '</nav>';
	}

	/**
	 * Render the memory limits and status thresholds used by the dashboard.
	 */
	private static function render_thresholds_page() {
		$memory      = TWCMI_Helper::get_memory_data();
		$settings    = TWCMI::get_settings();
		$wp_max      = defined( 'WP_MAX_MEMORY_LIMIT' ) ? WP_MAX_MEMORY_LIMIT : '';
		$limit       = (int) $memory['limit_bytes'];
		$thresholds  = array(
			array( __( 'Warning', 'memory-health' ), TWCMI_Status::WARNING_THRESHOLD, 'warning' ),
			array( __( 'Danger', 'memory-health' ), TWCMI_Status::DANGER_THRESHOLD, 'danger' ),
			array( __( 'Critical', 'memory-health' ), TWCMI_Status::CRITICAL_THRESHOLD, 'critical' ),
		);
		?>
		<div class="wrap site-memory-inspector-wrap">
			<header class="wmh-header">
				<div><h1><?php esc_html_e( 'Site Memory Inspector', 'memory-health' ); ?></h1></div>
			</header>
			<?php self::render_tabs( 'thresholds' ); ?>
			<section class="wmh-card wmh-thresholds">
				<h2><?php esc_html_e( 'Memory Thresholds', 'memory-health' ); ?></h2>
				<p><?php esc_html_e( 'These values describe the limits and status thresholds used by the dashboard. Memory usage and the PHP runtime limit can vary between requests.', 'memory-health' ); ?></p>
				<div class="wmh-table-scroll">
					<table class="widefat striped">
						<thead><tr><th><?php esc_html_e( 'Setting', 'memory-health' ); ?></th><th><?php esc_html_e( 'Value', 'memory-health' ); ?></th><th><?php esc_html_e( 'Meaning', 'memory-health' ); ?></th></tr></thead>
						<tbody>
							<tr><td><code>WP_MEMORY_LIMIT</code></td><td><?php echo esc_html( defined( 'WP_MEMORY_LIMIT' ) ? (string) WP_MEMORY_LIMIT : __( 'Not defined', 'memory-health' ) ); ?></td><td><?php esc_html_e( 'WordPress default memory limit.', 'memory-health' ); ?></td></tr>
							<tr><td><code>WP_MAX_MEMORY_LIMIT</code></td><td><?php echo esc_html( '' !== $wp_max ? (string) $wp_max : __( 'Not defined', 'memory-health' ) ); ?></td><td><?php esc_html_e( 'WordPress limit used when it raises memory for certain tasks.', 'memory-health' ); ?></td></tr>
							<tr><td><code>PHP memory_limit</code></td><td><?php echo esc_html( false !== $memory['php_limit'] && '' !== $memory['php_limit'] ? $memory['php_limit'] : __( 'Unknown', 'memory-health' ) ); ?></td><td><?php esc_html_e( 'PHP memory limit for this request.', 'memory-health' ); ?></td></tr>
							<tr><td><strong><?php esc_html_e( 'Limit used for status', 'memory-health' ); ?></strong></td><td><strong><?php echo esc_html( $limit > 0 ? $memory['limit'] : __( 'Unlimited or unknown', 'memory-health' ) ); ?></strong></td><td><?php esc_html_e( 'WordPress default limit, or the PHP limit when the WordPress limit is unavailable.', 'memory-health' ); ?></td></tr>
						</tbody>
					</table>
				</div>
				<h3><?php esc_html_e( 'Status thresholds in absolute values', 'memory-health' ); ?></h3>
				<div class="wmh-table-scroll">
					<table class="widefat striped wmh-threshold-table">
						<thead><tr><th><?php esc_html_e( 'Level', 'memory-health' ); ?></th><th><?php esc_html_e( 'Percentage', 'memory-health' ); ?></th><th><?php esc_html_e( 'Approximate usage', 'memory-health' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( $thresholds as $threshold ) : ?>
								<tr><td><strong class="wmh-threshold-<?php echo esc_attr( $threshold[2] ); ?>"><?php echo esc_html( $threshold[0] ); ?></strong></td><td><?php echo esc_html( $threshold[1] ); ?>%</td><td><?php echo esc_html( $limit > 0 ? TWCMI_Helper::format_bytes( $limit * $threshold[1] / 100 ) : __( 'Unavailable', 'memory-health' ) ); ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<p><?php
				/* translators: %d: configured admin notice threshold percentage. */
				echo esc_html( sprintf( __( 'Admin notices have a separate configurable trigger, currently %d%%.', 'memory-health' ), $settings['alert_threshold'] ) );
				?> <?php echo esc_html( empty( $settings['enable_admin_alerts'] ) ? __( 'Admin notices are currently disabled.', 'memory-health' ) : '' ); ?></p>
				<h3><?php esc_html_e( 'Assessment & Recommendations', 'memory-health' ); ?></h3>
				<?php if ( $limit <= 0 ) : ?>
					<p class="wmh-assessment wmh-assessment-warning"><?php esc_html_e( 'The limit used for status is unlimited or unknown, so percentage thresholds cannot be calculated.', 'memory-health' ); ?></p>
				<?php elseif ( $limit < 128 * MB_IN_BYTES ) : ?>
					<p class="wmh-assessment wmh-assessment-critical"><?php esc_html_e( 'The limit used for status is low. Consider at least 128 MB; larger or more demanding sites may need more. Check your hosting configuration before changing limits.', 'memory-health' ); ?></p>
				<?php elseif ( $limit < 256 * MB_IN_BYTES ) : ?>
					<p class="wmh-assessment wmh-assessment-warning"><?php esc_html_e( 'This limit may be sufficient for many sites, but demanding plugins or tasks may need more memory.', 'memory-health' ); ?></p>
				<?php else : ?>
					<p class="wmh-assessment wmh-assessment-healthy"><?php esc_html_e( 'The limit used for status provides a reasonable starting point for many sites. Monitor actual usage for demanding tasks.', 'memory-health' ); ?></p>
				<?php endif; ?>
			</section>
		</div>
		<?php
	}

	/**
	 * Render a server info item.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 * @param string $icon Dashicon class.
	 */
	private static function render_info_item( $label, $value, $icon ) {
		?>
		<div class="wmh-info-item">
			<span class="dashicons <?php echo esc_attr( $icon ); ?>" aria-hidden="true"></span>
			<div>
				<strong><?php echo esc_html( $label ); ?></strong>
				<p><?php echo esc_html( $value ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render a checkbox setting.
	 *
	 * @param string $key Settings key.
	 * @param string $label Label.
	 * @param array  $settings Settings.
	 */
	private static function render_checkbox( $key, $label, $settings ) {
		?>
		<label class="wmh-toggle">
			<input type="checkbox" name="<?php echo esc_attr( TWCMI_OPTION ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $settings[ $key ] ) ); ?>>
			<span><?php echo esc_html( $label ); ?></span>
		</label>
		<?php
	}
}
