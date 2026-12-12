<?php
/**
 * Standalone checks for memory status boundaries and the thresholds view.
 *
 * Run with: php tests/thresholds.php [unlimited|fallback]
 */
define( 'ABSPATH', __DIR__ . '/' );
define( 'MB_IN_BYTES', 1048576 );
define( 'WP_MEMORY_LIMIT', isset( $argv[1] ) ? '-1' : '40M' );
define( 'WP_MAX_MEMORY_LIMIT', '256M' );
ini_set( 'memory_limit', isset( $argv[1] ) && 'unlimited' === $argv[1] ? '-1' : '256M' );

function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_attr__( $text, $domain = '' ) { return esc_attr( $text ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html( $text ); }
function esc_html( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return esc_html( $text ); }
function esc_url( $url ) { return esc_html( $url ); }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function add_query_arg( $key, $value, $url ) { return $url . '&' . $key . '=' . $value; }
function number_format_i18n( $number, $decimals = 0 ) { return number_format( $number, $decimals ); }
function size_format( $bytes, $decimals = 0 ) { return number_format( $bytes / MB_IN_BYTES, $decimals ) . ' MB'; }
function current_user_can( $capability ) { return 'manage_options' === $capability; }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $value ) ); }
function wp_unslash( $value ) { return $value; }
class TWCMI {
	public static function get_settings() {
		return array( 'alert_threshold' => 80, 'enable_admin_alerts' => 1 );
	}
}

require_once __DIR__ . '/../includes/class-health-status.php';
require_once __DIR__ . '/../includes/class-memory-helper.php';
require_once __DIR__ . '/../admin/class-admin-page.php';

function check( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, $message . "\n" );
		exit( 1 );
	}
}

foreach ( array( '69.9' => 'healthy', '70' => 'warning', '84.9' => 'warning', '85' => 'danger', '89.9' => 'danger', '90' => 'critical' ) as $percentage => $expected ) {
	check( TWCMI_Status::get_status( $percentage )['key'] === $expected, 'Wrong status at ' . $percentage . '%' );
}

$_GET['tab'] = 'thresholds';
ob_start();
TWCMI_Admin_Page::render_page();
$html = ob_get_clean();
check( false !== strpos( $html, 'Memory Thresholds' ), 'Thresholds view missing' );
check( false !== strpos( $html, 'currently 80%' ), 'Configured notice trigger missing' );
check( false !== strpos( $html, 'aria-current="page"' ), 'Active tab missing' );

if ( isset( $argv[1] ) && 'unlimited' === $argv[1] ) {
	check( false !== strpos( $html, 'percentage thresholds cannot be calculated' ), 'Unlimited limit was not reported' );
	check( false !== strpos( $html, 'Unavailable' ), 'Unlimited threshold values should be unavailable' );
} elseif ( isset( $argv[1] ) && 'fallback' === $argv[1] ) {
	check( false !== strpos( $html, '179.20 MB' ), 'PHP limit fallback was not used' );
} else {
	check( false !== strpos( $html, '28.00 MB' ), 'Warning threshold value is incorrect' );
	check( false !== strpos( $html, '34.00 MB' ), 'Danger threshold value is incorrect' );
	check( false !== strpos( $html, '36.00 MB' ), 'Critical threshold value is incorrect' );
	check( false !== strpos( $html, 'The limit used for status is low' ), 'Low-limit assessment missing' );
}

ini_set( 'max_execution_time', '0' );
$_GET['tab'] = 'diagnose';
ob_start();
TWCMI_Admin_Page::render_page();
$html = ob_get_clean();
check( false !== strpos( $html, 'tab=diagnose" class="nav-tab nav-tab-active" aria-current="page"' ), 'Diagnose tab not active' );
check( false !== strpos( $html, '<code>memory_get_usage(true)</code>' ), 'Allocated memory diagnostic missing' );
check( false !== strpos( $html, '<code>WP_MEMORY_LIMIT</code></th><td>' . WP_MEMORY_LIMIT . '</td>' ), 'WordPress memory limit missing' );
check( false !== strpos( $html, '<code>PHP SAPI</code></th><td>' . PHP_SAPI . '</td>' ), 'PHP SAPI missing' );
check( false !== strpos( $html, '<code>max_execution_time</code></th><td>0s</td>' ), 'Zero execution time should not be unavailable' );
if ( ! function_exists( 'opcache_get_status' ) || false === opcache_get_status( false ) ) {
	check( false !== strpos( $html, '<code>opcache memory_used</code></th><td>Unavailable</td>' ), 'Unavailable OPcache statistics should not appear as zero' );
}
check( false === strpos( $html, '<code>gc_collect_cycles()</code>' ), 'Read-only diagnostics must not force garbage collection' );

echo "Threshold checks passed.\n";
