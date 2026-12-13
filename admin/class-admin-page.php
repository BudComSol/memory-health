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
		add_action( 'admin_post_twcmi_reviewed', array( __CLASS__, 'handle_review_confirmation' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_review_banner' ) );
	}

	/**
	 * Record that the current user has reviewed the plugin.
	 */
	public static function handle_review_confirmation() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'memory-health' ) );
		}

		check_admin_referer( 'twcmi_reviewed' );
		$user_id = get_current_user_id();
		update_user_meta( $user_id, 'twcmi_review_confirmed', 1 );
		if ( ! get_user_meta( $user_id, 'twcmi_review_confirmed', true ) ) {
			wp_die( esc_html__( 'Could not save your review confirmation. Please try again.', 'memory-health' ) );
		}
		wp_safe_redirect( admin_url( 'plugins.php' ) );
		exit;
	}

	/**
	 * Show a dismissible review prompt at the top of the Plugins page.
	 */
	public static function render_review_banner() {
		if ( ! is_admin() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( empty( $screen ) || 'plugins' !== $screen->id ) {
			return;
		}

		if ( get_user_meta( get_current_user_id(), 'twcmi_review_confirmed', true ) ) {
			return;
		}

		?>
		<div class="notice notice-info is-dismissible wmh-review-banner">
			<p>
				<?php esc_html_e( 'If you like our Memory Health plugin, we would be grateful if you awarded it', 'memory-health' ); ?>
				<a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/memory-health/reviews/?rate=5#new-post' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( '5 stars', 'memory-health' ); ?></a>
				<?php esc_html_e( 'as it really helps our exposure.', 'memory-health' ); ?>
			</p>
			<form class="wmh-review-confirmation" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
				<input type="hidden" name="action" value="twcmi_reviewed">
				<?php wp_nonce_field( 'twcmi_reviewed' ); ?>
				<button type="submit" class="button-link"><?php esc_html_e( "I've already reviewed it.", 'memory-health' ); ?></button>
			</form>
		</div>
		<?php
	}

	/**
	 * Register admin menu pages.
	 */
	public static function register_menu() {
		add_menu_page(
			__( 'Memory Health', 'memory-health' ),
			__( 'Memory Health', 'memory-health' ),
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
		if ( 'plugins.php' !== $hook && 'toplevel_page_' . self::SLUG !== $hook ) {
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
			wp_die( esc_html__( 'You do not have permission to access Memory Health.', 'memory-health' ) );
		}

		// This parameter selects a read-only view and does not change settings.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'thresholds' === $tab ) {
			self::render_thresholds_page();
			return;
		}
		if ( 'diagnose' === $tab ) {
			self::render_diagnose_page();
			return;
		}
		if ( 'autoload' === $tab ) {
			self::render_autoload_page();
			return;
		}
		if ( 'report' === $tab ) {
			self::render_report_page();
			return;
		}

		$settings       = TWCMI::get_settings();
		$memory         = TWCMI_Helper::get_memory_data();
		$server         = TWCMI_Helper::get_server_info( ! empty( $settings['show_server_ip'] ) );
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
					<h1><?php esc_html_e( 'Memory Health', 'memory-health' ); ?></h1>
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
						<a class="button button-primary" href="<?php echo esc_url( add_query_arg( 'tab', 'report', admin_url( 'admin.php?page=' . self::SLUG ) ) ); ?>">
							<?php esc_html_e( 'View Server Report', 'memory-health' ); ?>
						</a>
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
								<span><?php esc_html_e( 'Who Views Notice', 'memory-health' ); ?></span>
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
	 * Render navigation between the plugin views.
	 *
	 * @param string $active Active tab.
	 */
	private static function render_tabs( $active ) {
		$base = admin_url( 'admin.php?page=' . self::SLUG );
		$tabs = array(
			'dashboard'  => __( 'Dashboard', 'memory-health' ),
			'thresholds' => __( 'Memory Thresholds', 'memory-health' ),
			'diagnose'   => __( 'Diagnose', 'memory-health' ),
			'autoload'   => __( 'Autoloaded Options', 'memory-health' ),
			'report'     => __( 'Support Report', 'memory-health' ),
		);
		echo '<nav class="nav-tab-wrapper wmh-tabs" aria-label="' . esc_attr__( 'Memory Health views', 'memory-health' ) . '">';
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
	 * Render stored sizes of autoloaded options for the current site.
	 */
	private static function render_autoload_page() {
		$data = TWCMI_Autoload_Options::get_data( true );
		?>
		<div class="wrap site-memory-inspector-wrap">
			<header class="wmh-header">
				<div><h1><?php esc_html_e( 'Memory Health', 'memory-health' ); ?></h1></div>
			</header>
			<?php self::render_tabs( 'autoload' ); ?>
			<section class="wmh-card">
				<h2><?php esc_html_e( 'Autoloaded Options', 'memory-health' ); ?></h2>
				<p><?php esc_html_e( 'This analysis covers the current site only. On multisite, network-level options and other sites are not included.', 'memory-health' ); ?></p>
				<p><?php esc_html_e( 'Autoloaded options are normally loaded together by WordPress. These are stored database value sizes, not PHP memory usage; caching and serialization can affect actual memory use.', 'memory-health' ); ?></p>
				<p><?php esc_html_e( 'Option values are not displayed. Names do not reliably identify their owner; check with the relevant plugin or theme author before changing or deleting an option.', 'memory-health' ); ?></p>
				<h3><?php esc_html_e( 'Investigating a large option', 'memory-health' ); ?></h3>
				<p><?php esc_html_e( 'Back up your site first. Check plugin and theme documentation or ask the author whether the option is needed and how to reduce it safely. Test any changes on a staging site; do not delete or disable autoloading for an option solely because it is large.', 'memory-health' ); ?></p>
				<?php if ( false === $data ) : ?>
					<p class="notice notice-error inline"><?php esc_html_e( 'Could not load autoloaded options. Check the database connection and try again.', 'memory-health' ); ?></p>
				<?php else : ?>
					<p>
						<strong><?php esc_html_e( 'Total stored size:', 'memory-health' ); ?></strong>
						<?php echo esc_html( TWCMI_Autoload_Options::format_size( $data['total_bytes'] ) ); ?>
						&middot;
						<strong><?php esc_html_e( 'Options:', 'memory-health' ); ?></strong>
						<?php echo esc_html( number_format_i18n( (int) $data['option_count'] ) ); ?>
					</p>
					<h3><?php esc_html_e( 'Largest autoloaded options', 'memory-health' ); ?></h3>
					<?php if ( empty( $data['options'] ) ) : ?>
						<p><?php esc_html_e( 'No autoloaded options found.', 'memory-health' ); ?></p>
					<?php else : ?>
						<div class="wmh-table-scroll">
							<table class="widefat striped">
								<thead><tr><th scope="col"><?php esc_html_e( 'Option name', 'memory-health' ); ?></th><th scope="col"><?php esc_html_e( 'Stored size', 'memory-health' ); ?></th></tr></thead>
								<tbody>
									<?php foreach ( $data['options'] as $option ) : ?>
										<tr><td><code><?php echo esc_html( $option['option_name'] ); ?></code></td><td><?php echo esc_html( TWCMI_Autoload_Options::format_size( $option['size_bytes'] ) ); ?></td></tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				<?php endif; ?>
			</section>
		</div>
		<?php
	}

	/**
	 * Render an on-demand support report for review and copying.
	 */
	private static function render_report_page() {
		$settings = TWCMI::get_settings();
		$report   = TWCMI_Report_Generator::generate( ! empty( $settings['show_server_ip'] ) );
		?>
		<div class="wrap site-memory-inspector-wrap">
			<header class="wmh-header">
				<div><h1><?php esc_html_e( 'Memory Health', 'memory-health' ); ?></h1></div>
			</header>
			<?php self::render_tabs( 'report' ); ?>
			<section class="wmh-card">
				<h2><?php esc_html_e( 'Support Report', 'memory-health' ); ?></h2>
				<p><?php esc_html_e( 'Review this report before sharing. It does not include option names or values. Server IP is included only when enabled in settings.', 'memory-health' ); ?></p>
				<pre class="wmh-report-preview"><?php echo esc_html( $report ); ?></pre>
				<button type="button" class="button button-primary wmh-copy-report" data-report="<?php echo esc_attr( $report ); ?>"><?php esc_html_e( 'Copy Server Report', 'memory-health' ); ?></button>
				<span class="wmh-copy-feedback" role="status" aria-live="polite"></span>
			</section>
		</div>
		<?php
	}

	/**
	 * Render a read-only snapshot of PHP diagnostics for this request.
	 */
	private static function render_diagnose_page() {
		$unavailable = __( 'Unavailable', 'memory-health' );
		$on          = __( 'On', 'memory-health' );
		$off         = __( 'Off', 'memory-health' );
		$ini_value   = static function ( $name, $suffix = '' ) use ( $unavailable ) {
			$value = ini_get( $name );
			return false === $value || '' === $value ? $unavailable : $value . $suffix;
		};
		$ini_switch  = static function ( $name ) use ( $unavailable, $on, $off ) {
			$value = ini_get( $name );
			if ( false === $value ) {
				return $unavailable;
			}
			return in_array( strtolower( trim( $value ) ), array( '', '0', 'off', 'false', 'no', 'none' ), true ) ? $off : $on;
		};
		$rows = array(
			array( 'memory_limit', $ini_value( 'memory_limit' ), __( 'PHP memory limit for this request.', 'memory-health' ) ),
			array( 'memory_get_usage(true)', function_exists( 'memory_get_usage' ) ? size_format( memory_get_usage( true ), 1 ) : $unavailable, __( 'Currently allocated to PHP.', 'memory-health' ) ),
			array( 'memory_get_peak_usage(true)', function_exists( 'memory_get_peak_usage' ) ? size_format( memory_get_peak_usage( true ), 1 ) : $unavailable, __( 'Peak allocated to PHP.', 'memory-health' ) ),
			array( 'memory_get_peak_usage(false)', function_exists( 'memory_get_peak_usage' ) ? size_format( memory_get_peak_usage( false ), 1 ) : $unavailable, __( 'Peak actually used by PHP.', 'memory-health' ) ),
			array( 'WP_MEMORY_LIMIT', defined( 'WP_MEMORY_LIMIT' ) ? (string) WP_MEMORY_LIMIT : $unavailable, __( 'WordPress default memory limit.', 'memory-health' ) ),
			array( 'WP_MAX_MEMORY_LIMIT', defined( 'WP_MAX_MEMORY_LIMIT' ) ? (string) WP_MAX_MEMORY_LIMIT : $unavailable, __( 'WordPress limit used when it raises memory for certain tasks.', 'memory-health' ) ),
			array( __( 'External object cache', 'memory-health' ), TWCMI_Helper::get_object_cache_status(), __( 'Whether WordPress is using an external object cache; the provider and persistence are not verified.', 'memory-health' ) ),
			array( 'opcache.enable', $ini_switch( 'opcache.enable' ), '' ),
			array( 'opcache.enable_cli', $ini_switch( 'opcache.enable_cli' ), '' ),
			array( 'opcache.memory_consumption', $ini_value( 'opcache.memory_consumption', ' MB' ), __( 'Configured shared memory.', 'memory-health' ) ),
			array( 'opcache.interned_strings_buffer', $ini_value( 'opcache.interned_strings_buffer', ' MB' ), __( 'Interned strings buffer.', 'memory-health' ) ),
			array( 'opcache.max_accelerated_files', $ini_value( 'opcache.max_accelerated_files' ), __( 'Maximum cached files.', 'memory-health' ) ),
			array( 'opcache.save_comments', $ini_switch( 'opcache.save_comments' ), '' ),
		);

		$opcache = function_exists( 'opcache_get_status' ) ? opcache_get_status( false ) : false;
		$opcache_health = TWCMI_Helper::get_opcache_health( $opcache );
		$opcache_labels = array(
			'unavailable' => __( 'Unavailable or disabled', 'memory-health' ),
			'healthy'     => __( 'Available capacity', 'memory-health' ),
			'near'        => __( 'Nearing memory capacity', 'memory-health' ),
			'full'        => __( 'Full', 'memory-health' ),
		);
		$format_opcache_bytes = static function ( $bytes ) use ( $unavailable ) {
			return null === $bytes ? $unavailable : ( 0 === $bytes ? __( '0 B', 'memory-health' ) : size_format( $bytes, 1 ) );
		};
		$cached  = is_array( $opcache ) && isset( $opcache['opcache_statistics']['num_cached_scripts'] ) ? $opcache['opcache_statistics']['num_cached_scripts'] : $unavailable;
		$used    = is_array( $opcache ) && isset( $opcache['memory_usage']['used_memory'] ) ? size_format( $opcache['memory_usage']['used_memory'], 1 ) : $unavailable;
		$rate    = is_array( $opcache ) && isset( $opcache['opcache_statistics']['opcache_hit_rate'] ) ? number_format_i18n( $opcache['opcache_statistics']['opcache_hit_rate'], 2 ) . '%' : $unavailable;
		$rows[]  = array( 'opcache cached_scripts', $cached, __( 'Currently cached scripts.', 'memory-health' ) );
		$rows[]  = array( 'opcache memory_used', $used, __( 'Shared cache memory in use.', 'memory-health' ) );
		$rows[]  = array( 'opcache hit_rate', $rate, '' );
		$rows[]  = array( 'zend.enable_gc', $ini_switch( 'zend.enable_gc' ), __( 'Cyclic garbage collector setting.', 'memory-health' ) );
		$rows[]  = array( 'gc_enabled()', function_exists( 'gc_enabled' ) ? ( gc_enabled() ? $on : $off ) : $unavailable, __( 'Garbage collector state for this request.', 'memory-health' ) );

		foreach ( array( 'xdebug', 'blackfire', 'newrelic', 'tideways', 'datadog' ) as $extension ) {
			$rows[] = array( $extension, extension_loaded( $extension ) ? __( 'Loaded', 'memory-health' ) : __( 'Not loaded', 'memory-health' ), '' );
		}

		$rows[] = array( __( 'Loaded extensions', 'memory-health' ), count( get_loaded_extensions() ), '' );
		$rows[] = array( __( 'PHP Version', 'memory-health' ), PHP_VERSION, '' );
		$rows[] = array( __( 'PHP SAPI', 'memory-health' ), PHP_SAPI, __( 'PHP interface serving this request.', 'memory-health' ) );
		$rows[] = array( 'realpath_cache_size', $ini_value( 'realpath_cache_size' ), __( 'File path cache size.', 'memory-health' ) );
		$rows[] = array( 'realpath_cache_ttl', $ini_value( 'realpath_cache_ttl', 's' ), __( 'File path cache lifetime.', 'memory-health' ) );
		$rows[] = array( 'max_execution_time', $ini_value( 'max_execution_time', 's' ), '' );
		$rows[] = array( 'display_errors', $ini_switch( 'display_errors' ), __( 'Errors should not be displayed on production sites.', 'memory-health' ) );
		$rows[] = array( 'log_errors', $ini_switch( 'log_errors' ), '' );
		$rows[] = array( 'PHP_INT_SIZE', sprintf(
			/* translators: %d: size of a PHP integer in bytes. */
			__( '%d bytes', 'memory-health' ),
			PHP_INT_SIZE
		), '' );
		?>
		<div class="wrap site-memory-inspector-wrap">
			<header class="wmh-header">
				<div><h1><?php esc_html_e( 'Memory Health', 'memory-health' ); ?></h1></div>
			</header>
			<?php self::render_tabs( 'diagnose' ); ?>
			<section class="wmh-card">
				<h2><?php esc_html_e( 'Diagnose', 'memory-health' ); ?></h2>
				<p><?php esc_html_e( 'This snapshot describes the current admin request. Memory usage and runtime settings may differ for other requests; OPcache statistics may be unavailable or shared between requests.', 'memory-health' ); ?></p>
				<h3><?php esc_html_e( 'OPcache health', 'memory-health' ); ?></h3>
				<p><?php esc_html_e( 'This is shared PHP code-cache capacity, not WordPress request memory. Other sites or requests may share this cache.', 'memory-health' ); ?></p>
				<p><strong><?php esc_html_e( 'Status:', 'memory-health' ); ?></strong> <?php echo esc_html( $opcache_labels[ $opcache_health['status'] ] ); ?></p>
				<?php if ( 'full' === $opcache_health['status'] ) : ?>
					<p><?php esc_html_e( 'OPcache reports a full cache or no free memory. A full cache can also indicate exhausted cache keys, even when memory remains.', 'memory-health' ); ?></p>
				<?php elseif ( 'near' === $opcache_health['status'] ) : ?>
					<p><?php esc_html_e( 'At most 10% of the shared code-cache memory is free.', 'memory-health' ); ?></p>
				<?php endif; ?>
				<div class="wmh-table-scroll">
					<table class="widefat striped">
						<thead><tr><th scope="col"><?php esc_html_e( 'Used', 'memory-health' ); ?></th><th scope="col"><?php esc_html_e( 'Free', 'memory-health' ); ?></th><th scope="col"><?php esc_html_e( 'Wasted', 'memory-health' ); ?></th><th scope="col"><?php esc_html_e( 'Total', 'memory-health' ); ?></th></tr></thead>
						<tbody><tr>
							<td><?php echo esc_html( $format_opcache_bytes( $opcache_health['used_bytes'] ) ); ?></td>
							<td><?php echo esc_html( $format_opcache_bytes( $opcache_health['free_bytes'] ) ); ?></td>
							<td><?php echo esc_html( $format_opcache_bytes( $opcache_health['wasted_bytes'] ) ); ?></td>
							<td><?php echo esc_html( $format_opcache_bytes( $opcache_health['total_bytes'] ) ); ?></td>
						</tr></tbody>
					</table>
				</div>
				<p><?php esc_html_e( 'Wasted memory is separate from used and free memory and is included in the total.', 'memory-health' ); ?></p>
				<h3><?php esc_html_e( 'Runtime diagnostics', 'memory-health' ); ?></h3>
				<div class="wmh-table-scroll">
					<table class="widefat striped">
						<thead><tr><th scope="col"><?php esc_html_e( 'Setting', 'memory-health' ); ?></th><th scope="col"><?php esc_html_e( 'Value', 'memory-health' ); ?></th><th scope="col"><?php esc_html_e( 'Note', 'memory-health' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( $rows as $row ) : ?>
								<tr><th scope="row"><code><?php echo esc_html( $row[0] ); ?></code></th><td><?php echo esc_html( $row[1] ); ?></td><td><?php echo esc_html( $row[2] ); ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</section>
		</div>
		<?php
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
				<div><h1><?php esc_html_e( 'Memory Health', 'memory-health' ); ?></h1></div>
			</header>
			<?php self::render_tabs( 'thresholds' ); ?>
			<section class="wmh-card wmh-thresholds">
				<h2><?php esc_html_e( 'Memory Thresholds', 'memory-health' ); ?></h2>
				<p><?php esc_html_e( 'These values describe the limits and status thresholds used by the dashboard. Memory usage and the PHP runtime limit can vary between requests. A limit of -1 means unlimited.', 'memory-health' ); ?></p>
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
				<?php
				$wp_limit      = defined( 'WP_MEMORY_LIMIT' ) ? trim( (string) WP_MEMORY_LIMIT ) : '';
				$php_limit     = trim( (string) $memory['php_limit'] );
				$wp_bytes      = TWCMI_Helper::size_to_bytes( $wp_limit );
				$php_bytes     = TWCMI_Helper::size_to_bytes( $php_limit );
				$wp_unlimited  = '-1' === $wp_limit;
				$php_unlimited = '-1' === $php_limit;
				if ( ( $wp_bytes > 0 || $wp_unlimited ) && ( $php_bytes > 0 || $php_unlimited ) && ( $wp_unlimited !== $php_unlimited || $wp_bytes !== $php_bytes ) ) :
					?>
					<p><?php esc_html_e( 'The current PHP runtime limit differs from WP_MEMORY_LIMIT. Dashboard percentages use the WordPress default limit when positive, otherwise the PHP limit. WordPress may raise the PHP limit for certain tasks.', 'memory-health' ); ?></p>
				<?php endif; ?>
				<h3><?php esc_html_e( 'Status Thresholds Absolute Values', 'memory-health' ); ?></h3>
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
				<h3><strong><?php esc_html_e( 'Assessment & Recommendations', 'memory-health' ); ?></strong></h3>
				<?php if ( $limit <= 0 ) : ?>
					<p class="wmh-assessment wmh-assessment-warning"><strong><?php esc_html_e( 'The limit used for status is unlimited or unknown, so percentage thresholds cannot be calculated.', 'memory-health' ); ?></strong></p>
				<?php elseif ( $limit < 128 * MB_IN_BYTES ) : ?>
					<p class="wmh-assessment wmh-assessment-critical"><strong><?php esc_html_e( 'The limit used for status is low. Consider at least 128 MB; larger or more demanding sites may need more. Check your hosting configuration before changing limits.', 'memory-health' ); ?></strong></p>
				<?php elseif ( $limit < 256 * MB_IN_BYTES ) : ?>
					<p class="wmh-assessment wmh-assessment-warning"><strong><?php esc_html_e( 'This limit may be sufficient for many sites, but demanding plugins or tasks may need more memory.', 'memory-health' ); ?></strong></p>
				<?php else : ?>
					<p class="wmh-assessment wmh-assessment-healthy"><strong><?php esc_html_e( 'The limit used for status provides a reasonable starting point for many sites. Monitor actual usage for demanding tasks.', 'memory-health' ); ?></strong></p>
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
