<?php
/**
 * Dashboard widget.
 *
 * @package TWCMI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the Site Memory Inspector dashboard widget.
 */
class TWCMI_Dashboard_Widget {
	/**
	 * Start hooks.
	 */
	public static function init() {
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Register widget.
	 */
	public static function register() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = TWCMI::get_settings();
		if ( empty( $settings['enable_dashboard_widget'] ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'twcmi_dashboard_widget',
			__( 'Site Memory Inspector', 'memory-health' ),
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Enqueue dashboard styles.
	 *
	 * @param string $hook Current hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'index.php' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'site-memory-inspector-admin',
			TWCMI_URL . 'admin/assets/css/admin.css',
			array(),
			TWCMI_VERSION
		);
	}

	/**
	 * Render widget.
	 */
	public static function render() {
		$memory = TWCMI_Helper::get_memory_data();
		$status = $memory['status'];
		?>
		<div class="wmh-widget">
			<div class="wmh-widget-summary">
				<div class="wmh-widget-icon wmh-status-<?php echo esc_attr( $status['key'] ); ?>" aria-hidden="true">
					<span class="dashicons dashicons-heart"></span>
				</div>
				<div>
					<strong><?php
					/* translators: 1: current memory usage, 2: memory limit. */
					echo esc_html( sprintf( __( '%1$s / %2$s', 'memory-health' ), $memory['current'], $memory['limit'] ) );
					?></strong>
					<span><?php
					/* translators: %d: percentage of memory used. */
					echo esc_html( sprintf( __( '%d%% Used', 'memory-health' ), $memory['percentage'] ) );
					?></span>
					<em class="wmh-pill wmh-status-<?php echo esc_attr( $status['key'] ); ?>"><?php echo esc_html( $status['label'] ); ?></em>
				</div>
			</div>
			<p class="wmh-widget-note"><?php esc_html_e( 'Measured on this admin page load. Memory usage can vary between admin screens.', 'memory-health' ); ?></p>
			<dl class="wmh-widget-stats">
				<div><dt><?php esc_html_e( 'Peak Usage', 'memory-health' ); ?></dt><dd><?php echo esc_html( $memory['peak'] ); ?></dd></div>
				<div><dt><?php esc_html_e( 'WordPress Memory Limit', 'memory-health' ); ?></dt><dd><?php echo esc_html( $memory['wordpress_limit'] ); ?></dd></div>
				<div><dt><?php esc_html_e( 'PHP Memory Limit', 'memory-health' ); ?></dt><dd><?php echo esc_html( $memory['php_limit'] ); ?></dd></div>
			</dl>
			<a class="wmh-widget-link" href="<?php echo esc_url( admin_url( 'admin.php?page=' . TWCMI_Admin_Page::SLUG ) ); ?>">
				<?php esc_html_e( 'View Full Report', 'memory-health' ); ?> <span aria-hidden="true">&rarr;</span>
			</a>
		</div>
		<?php
	}
}
