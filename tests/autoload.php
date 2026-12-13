<?php
/**
 * Standalone checks for the autoloaded options view.
 *
 * Run with: php tests/autoload.php [legacy]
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
function wp_die( $message ) { throw new RuntimeException( $message ); } // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Test stub throws; it does not render output.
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

// phpcs:disable WordPress.DB.RestrictedClasses.mysql__PDO -- The standalone test uses an in-memory SQLite fixture, not the WordPress database.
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

	public function create_multisite_fixture() {
		$this->db->exec( 'CREATE TABLE test_options_2 (option_name TEXT, option_value TEXT, autoload TEXT)' );
		$this->db->exec( "INSERT INTO test_options_2 VALUES ('second_site_option', 'abcd', 'yes')" );
		$this->db->exec( 'CREATE TABLE test_sitemeta (meta_key TEXT, meta_value TEXT)' );
		$this->db->exec( "INSERT INTO test_sitemeta VALUES ('network_option', 'network-value')" );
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
// phpcs:enable WordPress.DB.RestrictedClasses.mysql__PDO

class TWCMI_Test_Theme {
	public function get( $name ) { return 'Test Theme'; }
}

class TWCMI {
	public static function get_settings() { return array( 'show_server_ip' => $GLOBALS['twcmi_show_ip'] ); }
}

function twcmi_check( $condition, $message ) {
	if ( ! $condition ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Report standalone CLI failures on standard error.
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

$twcmi_db = new TWCMI_Test_DB();
$GLOBALS['wpdb'] = $twcmi_db;
$twcmi_allowed = true;
$twcmi_external_cache = false;
$twcmi_show_ip = false;
$twcmi_autoload_values = array( 'yes', 'on', 'auto', 'auto-on', 'custom' );
$_GET['tab'] = 'autoload';
for ( $twcmi_i = 1; $twcmi_i <= 12; ++$twcmi_i ) {
	$twcmi_db->insert( 12 === $twcmi_i ? '<script>' : 'option_' . $twcmi_i, str_repeat( 'x', $twcmi_i ), 'yes' );
}
$twcmi_db->insert( 'modern_on', 'éé', 'on' );
$twcmi_db->insert( 'modern_auto', 'abc', 'auto' );
$twcmi_db->insert( 'modern_auto_on', 'ab', 'auto-on' );
$twcmi_db->insert( 'filtered_custom', 'z', 'custom' );
$twcmi_db->insert( 'not_autoloaded', str_repeat( 'x', 100 ), 'no' );
$twcmi_db->insert( 'automatic_off', str_repeat( 'x', 100 ), 'auto-off' );

$twcmi_html = twcmi_render_autoload();
twcmi_check( false !== strpos( $twcmi_html, 'tab=autoload" class="nav-tab nav-tab-active" aria-current="page"' ), 'Autoload tab not active' );
twcmi_check( false !== strpos( $twcmi_html, 'current site only' ) && false !== strpos( $twcmi_html, 'network-level options and other sites are not included' ), 'Site-only and network exclusion explanation missing' );
twcmi_check( false !== strpos( $twcmi_html, '&lt;script&gt;' ) && false === strpos( $twcmi_html, '<script>' ), 'Option names were not escaped' );
twcmi_check( false === strpos( $twcmi_html, 'not_autoloaded' ) && false === strpos( $twcmi_html, 'automatic_off' ), 'Non-autoloaded option included' );
twcmi_check( false === strpos( $twcmi_html, str_repeat( 'x', 12 ) ), 'Option value was exposed' );
twcmi_check( false !== strpos( $twcmi_html, 'Back up your site first.' ) && false !== strpos( $twcmi_html, 'staging site' ), 'Safe investigation guidance missing' );
twcmi_check( 10 === substr_count( $twcmi_html, '<tr><td><code>' ), 'Result should contain the top 10 options' );
twcmi_check( strpos( $twcmi_html, '&lt;script&gt;' ) < strpos( $twcmi_html, 'option_11</code>' ) && false === strpos( $twcmi_html, 'option_1</code>' ), 'Options are not ranked by stored size' );
if ( isset( $argv[1] ) && 'legacy' === $argv[1] ) {
	twcmi_check( false !== strpos( $twcmi_html, '78.00 B' ) && 1 === preg_match( '/>\s*12\s*<\/p>/', $twcmi_html ), 'Legacy total or count is incorrect' );
	twcmi_check( false === strpos( $twcmi_html, 'modern_on' ), 'Legacy WordPress should only use yes' );
} else {
	twcmi_check( false !== strpos( $twcmi_html, '88.00 B' ) && 1 === preg_match( '/>\s*16\s*<\/p>/', $twcmi_html ), 'Modern total or count is incorrect' );
	twcmi_check( false !== strpos( $twcmi_html, 'modern_on</code></td><td>4.00 B' ), 'Multibyte stored size or modern autoload value is incorrect' );
	$twcmi_autoload_values = array();
	$twcmi_queries = $twcmi_db->query_count;
	$twcmi_html = twcmi_render_autoload();
	twcmi_check( $twcmi_queries === $twcmi_db->query_count && false !== strpos( $twcmi_html, 'No autoloaded options found.' ) && false !== strpos( $twcmi_html, '0 B' ), 'Empty autoload filter should produce an empty result without a query' );
	$twcmi_autoload_values = array( 'not-present' );
	$twcmi_html = twcmi_render_autoload();
	twcmi_check( false !== strpos( $twcmi_html, 'No autoloaded options found.' ) && false !== strpos( $twcmi_html, '0 B' ), 'Empty database result was not displayed' );
}

foreach ( array( 1, 2 ) as $twcmi_failed_query ) {
	$twcmi_db->fail_at = $twcmi_db->query_count + $twcmi_failed_query;
	$twcmi_html = twcmi_render_autoload();
	twcmi_check( false !== strpos( $twcmi_html, 'Could not load autoloaded options.' ), 'Database failure was not reported' );
	twcmi_check( false === strpos( $twcmi_html, 'No autoloaded options found.' ), 'Database failure appeared as an empty result' );
}
$twcmi_queries = $twcmi_db->query_count;
$twcmi_allowed = false;
try {
	twcmi_render_autoload();
	twcmi_check( false, 'Unauthorized user was allowed access' );
} catch ( RuntimeException $exception ) {
	ob_end_clean();
}
twcmi_check( $twcmi_queries === $twcmi_db->query_count, 'Unauthorized access ran database queries' );

$twcmi_db = new TWCMI_Test_DB();
$GLOBALS['wpdb'] = $twcmi_db;
$twcmi_allowed = true;
$twcmi_db->insert( 'empty_value', '', 'yes' );
$twcmi_html = twcmi_render_autoload();
if ( isset( $argv[1] ) && 'legacy' === $argv[1] ) {
	twcmi_check( false !== strpos( $twcmi_html, 'empty_value</code></td><td>0 B' ), 'Zero-byte option was not displayed' );
} else {
	$twcmi_autoload_values = array( "custom'value" );
	$twcmi_db->insert( 'filtered_option', '', "custom'value" );
	$twcmi_html = twcmi_render_autoload();
	twcmi_check( false !== strpos( $twcmi_html, 'filtered_option</code></td><td>0 B' ), 'Filtered autoload value or zero-byte option was not displayed' );
	twcmi_check( false === strpos( $twcmi_html, 'empty_value' ), 'Options outside the filtered autoload values were included' );
}

$twcmi_db = new TWCMI_Test_DB();
$GLOBALS['wpdb'] = $twcmi_db;
$twcmi_db->insert( 'secret_option_name', 'private-value', 'yes' );
$twcmi_autoload_values = array( 'yes' );
$twcmi_external_cache = true;
$_SERVER['SERVER_ADDR'] = '192.0.2.1';
$_GET['tab'] = 'report';
$twcmi_html = twcmi_render_autoload();
twcmi_check( 1 === $twcmi_db->query_count, 'Report should run only the summary query' );
twcmi_check( false !== strpos( $twcmi_html, 'External Object Cache: In use' ), 'External cache status missing from report' );
twcmi_check( false !== strpos( $twcmi_html, 'Autoloaded Options Stored Size (current site): 13.00 B' ), 'Site-scoped autoload total missing from report' );
twcmi_check( false !== strpos( $twcmi_html, 'WordPress Maximum Memory Limit: 256M' ) && false !== strpos( $twcmi_html, 'PHP Memory Limit (current request):' ), 'Report is missing current or maximum memory limits' );
twcmi_check( false === strpos( $twcmi_html, 'secret_option_name' ) && false === strpos( $twcmi_html, 'private-value' ) && false === strpos( $twcmi_html, '192.0.2.1' ), 'Report exposed option details or an opt-out IP address' );
twcmi_check( false !== strpos( $twcmi_html, 'data-report=' ) && false !== strpos( $twcmi_html, 'tab=report" class="nav-tab nav-tab-active" aria-current="page"' ), 'Report copy control or active tab missing' );
$twcmi_external_cache = false;
$twcmi_show_ip = true;
$twcmi_html = twcmi_render_autoload();
twcmi_check( false !== strpos( $twcmi_html, 'External Object Cache: Not in use' ) && false !== strpos( $twcmi_html, '192.0.2.1' ), 'Cache status or opted-in server IP missing' );
$twcmi_db->fail_at = $twcmi_db->query_count + 1;
$twcmi_html = twcmi_render_autoload();
twcmi_check( false !== strpos( $twcmi_html, 'Unavailable (database query failed)' ), 'Report concealed autoload query failure' );

$twcmi_db = new TWCMI_Test_DB();
$GLOBALS['wpdb'] = $twcmi_db;
$twcmi_db->insert( 'first_site_option', 'ab', 'yes' );
$twcmi_db->create_multisite_fixture();
$_GET['tab'] = 'autoload';
$twcmi_html = twcmi_render_autoload();
twcmi_check( false !== strpos( $twcmi_html, 'first_site_option' ) && false === strpos( $twcmi_html, 'second_site_option' ) && false === strpos( $twcmi_html, 'network_option' ), 'First site analysis included another site or network options' );
$twcmi_db->options = 'test_options_2';
$twcmi_html = twcmi_render_autoload();
twcmi_check( false !== strpos( $twcmi_html, 'second_site_option' ) && false !== strpos( $twcmi_html, '4.00 B' ) && false === strpos( $twcmi_html, 'first_site_option' ) && false === strpos( $twcmi_html, 'network_option' ), 'Analysis did not follow the current site options table' );

echo "Autoload checks passed.\n";
