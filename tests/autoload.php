<?php
/**
 * Standalone checks for the autoloaded options view.
 *
 * Run with: php tests/autoload.php [legacy]
 */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
define( 'MB_IN_BYTES', 1048576 );
define( 'WP_MAX_MEMORY_LIMIT', '256M' );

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
function size_format( $bytes, $decimals = 0 ) { return number_format( $bytes, $decimals ) . ' B'; }
function current_user_can( $capability ) { return $GLOBALS['twcmi_allowed'] && 'manage_options' === $capability; }
function wp_die( $message ) { throw new RuntimeException( $message ); }
function sanitize_key( $value ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $value ) ); }
function sanitize_text_field( $value ) { return $value; }
function wp_unslash( $value ) { return $value; }
function wp_using_ext_object_cache() { return $GLOBALS['twcmi_external_cache']; }
function get_bloginfo( $name ) { return '6.6'; }
function wp_get_theme() { return new TWCMI_Test_Theme(); }
if ( ! isset( $argv[1] ) || 'legacy' !== $argv[1] ) {
	function wp_autoload_values_to_autoload() { return $GLOBALS['twcmi_autoload_values']; }
}
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound

class TWCMI_Test_DB {
	public $options = 'test_options';
	public $last_error = '';
	public $query_count = 0;
	public $fail_at = 0;
	private $db;

	public function __construct() {
		$this->db = new PDO( 'sqlite::memory:' );
		$this->db->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
		$this->db->sqliteCreateFunction( 'OCTET_LENGTH', 'strlen', 1 );
		$this->db->exec( 'CREATE TABLE test_options (option_name TEXT, option_value TEXT, autoload TEXT)' );
	}

	public function insert( $name, $value, $autoload ) {
		$statement = $this->db->prepare( 'INSERT INTO test_options VALUES (?, ?, ?)' );
		$statement->execute( array( $name, $value, $autoload ) );
	}

	public function prepare( $query, $values ) {
		foreach ( $values as $value ) {
			$position = strpos( $query, '%s' );
			$query = substr_replace( $query, $this->db->quote( $value ), $position, 2 );
		}
		return $query;
	}

	public function get_row( $query, $output ) {
		$rows = $this->get_results( $query, $output );
		return $rows ? $rows[0] : null;
	}

	public function get_results( $query, $output ) {
		++$this->query_count;
		$this->last_error = '';
		if ( $this->query_count === $this->fail_at ) {
			$this->last_error = 'Simulated database error';
			return null;
		}
		return $this->db->query( $query )->fetchAll( PDO::FETCH_ASSOC );
	}
}

class TWCMI_Test_Theme {
	public function get( $name ) { return 'Test Theme'; }
}

class TWCMI {
	public static function get_settings() { return array( 'show_server_ip' => $GLOBALS['twcmi_show_ip'] ); }
}

function twcmi_check( $condition, $message ) {
	if ( ! $condition ) {
		fwrite( STDERR, $message . "\n" );
		exit( 1 );
	}
}

function twcmi_render_autoload() {
	ob_start();
	TWCMI_Admin_Page::render_page();
	return ob_get_clean();
}

require_once __DIR__ . '/../includes/class-health-status.php';
require_once __DIR__ . '/../includes/class-memory-helper.php';
require_once __DIR__ . '/../includes/class-autoload-options.php';
require_once __DIR__ . '/../includes/class-report-generator.php';
require_once __DIR__ . '/../admin/class-admin-page.php';

$wpdb = new TWCMI_Test_DB();
$twcmi_allowed = true;
$twcmi_external_cache = false;
$twcmi_show_ip = false;
$twcmi_autoload_values = array( 'yes', 'on', 'auto', 'auto-on', 'custom' );
$_GET['tab'] = 'autoload';
for ( $i = 1; $i <= 12; ++$i ) {
	$wpdb->insert( 12 === $i ? '<script>' : 'option_' . $i, str_repeat( 'x', $i ), 'yes' );
}
$wpdb->insert( 'modern_on', 'éé', 'on' );
$wpdb->insert( 'modern_auto', 'abc', 'auto' );
$wpdb->insert( 'modern_auto_on', 'ab', 'auto-on' );
$wpdb->insert( 'filtered_custom', 'z', 'custom' );
$wpdb->insert( 'not_autoloaded', str_repeat( 'x', 100 ), 'no' );
$wpdb->insert( 'automatic_off', str_repeat( 'x', 100 ), 'auto-off' );

$html = twcmi_render_autoload();
twcmi_check( false !== strpos( $html, 'tab=autoload" class="nav-tab nav-tab-active" aria-current="page"' ), 'Autoload tab not active' );
twcmi_check( false !== strpos( $html, '&lt;script&gt;' ) && false === strpos( $html, '<script>' ), 'Option names were not escaped' );
twcmi_check( false === strpos( $html, 'not_autoloaded' ) && false === strpos( $html, 'automatic_off' ), 'Non-autoloaded option included' );
twcmi_check( false === strpos( $html, str_repeat( 'x', 12 ) ), 'Option value was exposed' );
twcmi_check( false !== strpos( $html, 'Back up your site first.' ) && false !== strpos( $html, 'staging site' ), 'Safe investigation guidance missing' );
twcmi_check( 10 === substr_count( $html, '<tr><td><code>' ), 'Result should contain the top 10 options' );
twcmi_check( strpos( $html, '&lt;script&gt;' ) < strpos( $html, 'option_11</code>' ) && false === strpos( $html, 'option_1</code>' ), 'Options are not ranked by stored size' );
if ( isset( $argv[1] ) && 'legacy' === $argv[1] ) {
	twcmi_check( false !== strpos( $html, '78.00 B' ) && 1 === preg_match( '/>\s*12\s*<\/p>/', $html ), 'Legacy total or count is incorrect' );
	twcmi_check( false === strpos( $html, 'modern_on' ), 'Legacy WordPress should only use yes' );
} else {
	twcmi_check( false !== strpos( $html, '88.00 B' ) && 1 === preg_match( '/>\s*16\s*<\/p>/', $html ), 'Modern total or count is incorrect' );
	twcmi_check( false !== strpos( $html, 'modern_on</code></td><td>4.00 B' ), 'Multibyte stored size or modern autoload value is incorrect' );
	$twcmi_autoload_values = array();
	$queries = $wpdb->query_count;
	$html = twcmi_render_autoload();
	twcmi_check( $queries === $wpdb->query_count && false !== strpos( $html, 'No autoloaded options found.' ) && false !== strpos( $html, '0 B' ), 'Empty autoload filter should produce an empty result without a query' );
	$twcmi_autoload_values = array( 'not-present' );
	$html = twcmi_render_autoload();
	twcmi_check( false !== strpos( $html, 'No autoloaded options found.' ) && false !== strpos( $html, '0 B' ), 'Empty database result was not displayed' );
}

foreach ( array( 1, 2 ) as $failed_query ) {
	$wpdb->fail_at = $wpdb->query_count + $failed_query;
	$html = twcmi_render_autoload();
	twcmi_check( false !== strpos( $html, 'Could not load autoloaded options.' ), 'Database failure was not reported' );
	twcmi_check( false === strpos( $html, 'No autoloaded options found.' ), 'Database failure appeared as an empty result' );
}
$queries = $wpdb->query_count;
$twcmi_allowed = false;
try {
	twcmi_render_autoload();
	twcmi_check( false, 'Unauthorized user was allowed access' );
} catch ( RuntimeException $exception ) {
	ob_end_clean();
}
twcmi_check( $queries === $wpdb->query_count, 'Unauthorized access ran database queries' );

$wpdb = new TWCMI_Test_DB();
$twcmi_allowed = true;
$wpdb->insert( 'empty_value', '', 'yes' );
$html = twcmi_render_autoload();
if ( isset( $argv[1] ) && 'legacy' === $argv[1] ) {
	twcmi_check( false !== strpos( $html, 'empty_value</code></td><td>0 B' ), 'Zero-byte option was not displayed' );
} else {
	$twcmi_autoload_values = array( "custom'value" );
	$wpdb->insert( 'filtered_option', '', "custom'value" );
	$html = twcmi_render_autoload();
	twcmi_check( false !== strpos( $html, 'filtered_option</code></td><td>0 B' ), 'Filtered autoload value or zero-byte option was not displayed' );
	twcmi_check( false === strpos( $html, 'empty_value' ), 'Options outside the filtered autoload values were included' );
}

$wpdb = new TWCMI_Test_DB();
$wpdb->insert( 'secret_option_name', 'private-value', 'yes' );
$twcmi_autoload_values = array( 'yes' );
$twcmi_external_cache = true;
$_SERVER['SERVER_ADDR'] = '192.0.2.1';
$_GET['tab'] = 'report';
$html = twcmi_render_autoload();
twcmi_check( 1 === $wpdb->query_count, 'Report should run only the summary query' );
twcmi_check( false !== strpos( $html, 'External Object Cache: In use' ), 'External cache status missing from report' );
twcmi_check( false !== strpos( $html, 'Autoloaded Options Stored Size: 13.00 B' ), 'Autoload total missing from report' );
twcmi_check( false !== strpos( $html, 'WordPress Maximum Memory Limit: 256M' ) && false !== strpos( $html, 'PHP Memory Limit (current request):' ), 'Report is missing current or maximum memory limits' );
twcmi_check( false === strpos( $html, 'secret_option_name' ) && false === strpos( $html, 'private-value' ) && false === strpos( $html, '192.0.2.1' ), 'Report exposed option details or an opt-out IP address' );
twcmi_check( false !== strpos( $html, 'data-report=' ) && false !== strpos( $html, 'tab=report" class="nav-tab nav-tab-active" aria-current="page"' ), 'Report copy control or active tab missing' );
$twcmi_external_cache = false;
$twcmi_show_ip = true;
$html = twcmi_render_autoload();
twcmi_check( false !== strpos( $html, 'External Object Cache: Not in use' ) && false !== strpos( $html, '192.0.2.1' ), 'Cache status or opted-in server IP missing' );
$wpdb->fail_at = $wpdb->query_count + 1;
$html = twcmi_render_autoload();
twcmi_check( false !== strpos( $html, 'Unavailable (database query failed)' ), 'Report concealed autoload query failure' );

echo "Autoload checks passed.\n";
