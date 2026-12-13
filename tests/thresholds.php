<?php
/**
 * Standalone checks for memory status boundaries and the thresholds view.
 *
 * Run with: php tests/thresholds.php [unlimited|fallback|equal|php-unlimited]
 */
if ( 'cli' === PHP_SAPI && ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
define( 'MB_IN_BYTES', 1048576 );
define( 'WP_MEMORY_LIMIT', isset( $argv[1] ) && 'equal' === $argv[1] ? '256M' : ( isset( $argv[1] ) && in_array( $argv[1], array( 'unlimited', 'fallback' ), true ) ? '-1' : '40M' ) );
define( 'WP_MAX_MEMORY_LIMIT', '256M' );
// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Exercise different PHP memory limits in this standalone test.
ini_set( 'memory_limit', isset( $argv[1] ) && in_array( $argv[1], array( 'unlimited', 'php-unlimited' ), true ) ? '-1' : '256M' );

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Standalone WordPress function stubs.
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
function wp_using_ext_object_cache() { return $GLOBALS['twcmi_external_cache']; }
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
class TWCMI {
	public static function get_settings() {
		return array( 'alert_threshold' => 80, 'enable_admin_alerts' => 1 );
	}
}

require_once __DIR__ . '/../includes/class-health-status.php';
require_once __DIR__ . '/../includes/class-memory-helper.php';
require_once __DIR__ . '/../admin/class-admin-page.php';
$twcmi_external_cache = false;

function twcmi_check( $condition, $message ) {
	if ( ! $condition ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Report test failures on standard error.
		fwrite( STDERR, $message . "\n" );
		exit( 1 );
	}
}

foreach ( array( '69.9' => 'healthy', '70' => 'warning', '84.9' => 'warning', '85' => 'danger', '89.9' => 'danger', '90' => 'critical' ) as $twcmi_percentage => $twcmi_expected ) {
	twcmi_check( TWCMI_Status::get_status( $twcmi_percentage )['key'] === $twcmi_expected, 'Wrong status at ' . $twcmi_percentage . '%' );
}

$twcmi_snapshot = array(
	'opcache_enabled' => true,
	'cache_full'      => false,
	'memory_usage'    => array( 'used_memory' => 80, 'free_memory' => 11, 'wasted_memory' => 9 ),
);
$twcmi_health = TWCMI_Helper::get_opcache_health( $twcmi_snapshot );
twcmi_check( 'healthy' === $twcmi_health['status'] && 100 === $twcmi_health['total_bytes'], 'OPcache total or healthy status incorrect' );
$twcmi_snapshot['memory_usage']['used_memory'] = 81;
$twcmi_snapshot['memory_usage']['free_memory'] = 10;
twcmi_check( 'near' === TWCMI_Helper::get_opcache_health( $twcmi_snapshot )['status'], 'OPcache must warn at 10% free including wasted memory' );
$twcmi_snapshot['memory_usage']['used_memory'] = 91;
$twcmi_snapshot['memory_usage']['free_memory'] = 0;
twcmi_check( 'full' === TWCMI_Helper::get_opcache_health( $twcmi_snapshot )['status'], 'Zero free OPcache memory should be full' );
$twcmi_snapshot['memory_usage']['free_memory'] = 10;
$twcmi_snapshot['cache_full'] = true;
twcmi_check( 'full' === TWCMI_Helper::get_opcache_health( $twcmi_snapshot )['status'], 'OPcache full flag must take precedence over free memory' );
unset( $twcmi_snapshot['memory_usage']['used_memory'] );
$twcmi_health = TWCMI_Helper::get_opcache_health( $twcmi_snapshot );
twcmi_check( 'full' === $twcmi_health['status'] && null === $twcmi_health['total_bytes'], 'Full flag should survive missing memory statistics' );
$twcmi_snapshot['cache_full'] = false;
twcmi_check( 'unavailable' === TWCMI_Helper::get_opcache_health( $twcmi_snapshot )['status'], 'Incomplete statistics must not appear healthy' );
$twcmi_snapshot['memory_usage'] = array( 'used_memory' => 0, 'free_memory' => 0, 'wasted_memory' => 0 );
twcmi_check( 'unavailable' === TWCMI_Helper::get_opcache_health( $twcmi_snapshot )['status'], 'Zero total should be unavailable' );
$twcmi_snapshot['memory_usage']['free_memory'] = -1;
twcmi_check( 'unavailable' === TWCMI_Helper::get_opcache_health( $twcmi_snapshot )['status'], 'Negative values should be unavailable' );
twcmi_check( 'unavailable' === TWCMI_Helper::get_opcache_health( false )['status'] && 'unavailable' === TWCMI_Helper::get_opcache_health( array( 'opcache_enabled' => false ) )['status'], 'Disabled or absent OPcache must be unavailable' );

$_GET['tab'] = 'thresholds';
ob_start();
TWCMI_Admin_Page::render_page();
$twcmi_html = ob_get_clean();
twcmi_check( false !== strpos( $twcmi_html, 'Memory Thresholds' ), 'Thresholds view missing' );
twcmi_check( false !== strpos( $twcmi_html, 'currently 80%' ), 'Configured notice trigger missing' );
twcmi_check( false !== strpos( $twcmi_html, 'aria-current="page"' ), 'Active tab missing' );
twcmi_check( false !== strpos( $twcmi_html, '<h3><strong>Assessment &amp; Recommendations</strong></h3>' ), 'Assessment heading is not bold' );
twcmi_check( false !== strpos( $twcmi_html, '<strong>The limit used for status' ) || false !== strpos( $twcmi_html, '<strong>This limit may be' ) || false !== strpos( $twcmi_html, '<strong>The limit used for status is' ), 'Assessment advice is not bold' );

if ( isset( $argv[1] ) && 'unlimited' === $argv[1] ) {
	twcmi_check( false !== strpos( $twcmi_html, 'percentage thresholds cannot be calculated' ), 'Unlimited limit was not reported' );
	twcmi_check( false !== strpos( $twcmi_html, 'Unavailable' ), 'Unlimited threshold values should be unavailable' );
	twcmi_check( false === strpos( $twcmi_html, 'current PHP runtime limit differs' ), 'Equal unlimited limits should not show a mismatch' );
} elseif ( isset( $argv[1] ) && 'fallback' === $argv[1] ) {
	twcmi_check( false !== strpos( $twcmi_html, '179.20 MB' ), 'PHP limit fallback was not used' );
	twcmi_check( false !== strpos( $twcmi_html, 'current PHP runtime limit differs from WP_MEMORY_LIMIT' ), 'Unlimited WordPress limit mismatch not reported' );
} elseif ( isset( $argv[1] ) && 'equal' === $argv[1] ) {
	twcmi_check( false === strpos( $twcmi_html, 'current PHP runtime limit differs' ), 'Equivalent limits should not show a mismatch' );
} else {
	twcmi_check( false !== strpos( $twcmi_html, '28.00 MB' ), 'Warning threshold value is incorrect' );
	twcmi_check( false !== strpos( $twcmi_html, '34.00 MB' ), 'Danger threshold value is incorrect' );
	twcmi_check( false !== strpos( $twcmi_html, '36.00 MB' ), 'Critical threshold value is incorrect' );
	twcmi_check( false !== strpos( $twcmi_html, 'The limit used for status is low' ), 'Low-limit assessment missing' );
	twcmi_check( false !== strpos( $twcmi_html, 'current PHP runtime limit differs from WP_MEMORY_LIMIT' ), 'Differing runtime limit was not explained' );
}

// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged -- Verify the zero execution time diagnostic.
ini_set( 'max_execution_time', '0' );
$_GET['tab'] = 'diagnose';
ob_start();
TWCMI_Admin_Page::render_page();
$twcmi_html = ob_get_clean();
twcmi_check( false !== strpos( $twcmi_html, 'tab=diagnose" class="nav-tab nav-tab-active" aria-current="page"' ), 'Diagnose tab not active' );
twcmi_check( false !== strpos( $twcmi_html, '<code>memory_get_usage(true)</code>' ), 'Allocated memory diagnostic missing' );
twcmi_check( false !== strpos( $twcmi_html, '<code>WP_MEMORY_LIMIT</code></th><td>' . WP_MEMORY_LIMIT . '</td>' ), 'WordPress memory limit missing' );
twcmi_check( false !== strpos( $twcmi_html, '<code>PHP SAPI</code></th><td>' . PHP_SAPI . '</td>' ), 'PHP SAPI missing' );
twcmi_check( false !== strpos( $twcmi_html, '<code>External object cache</code></th><td>Not in use</td>' ), 'Object cache status missing' );
twcmi_check( false !== strpos( $twcmi_html, 'OPcache health' ) && false !== strpos( $twcmi_html, 'shared PHP code-cache capacity, not WordPress request memory' ), 'OPcache summary or scope explanation missing' );
twcmi_check( false !== strpos( $twcmi_html, '<code>max_execution_time</code></th><td>0s</td>' ), 'Zero execution time should not be unavailable' );
if ( ! function_exists( 'opcache_get_status' ) || false === opcache_get_status( false ) ) {
	twcmi_check( false !== strpos( $twcmi_html, '<code>opcache memory_used</code></th><td>Unavailable</td>' ), 'Unavailable OPcache statistics should not appear as zero' );
	twcmi_check( false !== strpos( $twcmi_html, 'Unavailable or disabled' ), 'Unavailable OPcache health was not reported' );
} else {
	twcmi_check( false !== strpos( $twcmi_html, 'Available capacity' ) || false !== strpos( $twcmi_html, 'Nearing memory capacity' ) || false !== strpos( $twcmi_html, '>Full<' ), 'Live OPcache health missing' );
	$twcmi_live = opcache_get_status( false )['memory_usage'];
	twcmi_check( false !== strpos( $twcmi_html, '<td>' . size_format( $twcmi_live['used_memory'], 1 ) . '</td>' ), 'Live OPcache used memory missing' );
	twcmi_check( false !== strpos( $twcmi_html, '<td>' . size_format( $twcmi_live['free_memory'], 1 ) . '</td>' ), 'Live OPcache free memory missing' );
	twcmi_check( false !== strpos( $twcmi_html, '<td>' . size_format( $twcmi_live['used_memory'] + $twcmi_live['free_memory'] + $twcmi_live['wasted_memory'], 1 ) . '</td>' ), 'Live OPcache total memory missing' );
}
twcmi_check( false === strpos( $twcmi_html, '<code>gc_collect_cycles()</code>' ), 'Read-only diagnostics must not force garbage collection' );
$twcmi_external_cache = true;
ob_start();
TWCMI_Admin_Page::render_page();
$twcmi_html = ob_get_clean();
twcmi_check( false !== strpos( $twcmi_html, '<code>External object cache</code></th><td>In use</td>' ), 'External object cache in-use status missing' );

echo "Threshold checks passed.\n";
