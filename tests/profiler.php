<?php
/**
 * Standalone checks for the signed comparison bootstrap.
 *
 * Run with: php tests/profiler.php
 */
if ( PHP_SAPI !== 'cli' ) {
	exit;
}

$root = sys_get_temp_dir() . '/twcmi-profiler-' . bin2hex( random_bytes( 8 ) );
$plugin_dir = $root . '/wp-content/plugins/memory-health';
mkdir( $plugin_dir, 0777, true );
mkdir( $root . '/wp-includes' );
copy( __DIR__ . '/../profile-request.php', $plugin_dir . '/profile-request.php' );
file_put_contents(
	$root . '/wp-load.php',
	<<<'PHP'
<?php
define( 'ABSPATH', __DIR__ . '/' );
define( 'WPINC', 'wp-includes' );
define( 'AUTH_KEY', str_repeat( 'k', 64 ) );
define( 'AUTH_SALT', str_repeat( 's', 64 ) );
register_shutdown_function( function () {
	if ( empty( $GLOBALS['twcmi_removed_flush'] ) ) {
		while ( ob_get_level() ) {
			ob_end_flush();
		}
	}
} );
function remove_action( $hook, $callback, $priority ) {
	if ( $hook === 'shutdown' && $callback === 'wp_ob_end_flush_all' && $priority === 1 ) {
		$GLOBALS['twcmi_removed_flush'] = true;
	}
}
$site = array( 'site/test.php', 'fatal/test.php' );
$network = array( 'network/test.php' => 1 );
foreach ( $wp_filter['option_active_plugins'][10] as $filter ) {
	$site = $filter['function']( $site );
}
foreach ( $wp_filter['site_option_active_sitewide_plugins'][10] as $filter ) {
	$network = $filter['function']( $network );
}
if ( in_array( 'site/test.php', $site, true ) ) {
	$site_memory = str_repeat( 'a', 5 * 1024 * 1024 );
}
if ( isset( $network['network/test.php'] ) ) {
	$network_memory = str_repeat( 'b', 5 * 1024 * 1024 );
}
function wp() {
	global $site;
	if ( $_SERVER['REQUEST_METHOD'] !== 'GET' || $_SERVER['REQUEST_URI'] !== '/test/' || $_POST || $_COOKIE ) {
		trigger_error( 'Request context not reset', E_USER_ERROR );
	}
	if ( ! in_array( 'fatal/test.php', $site, true ) ) {
		trigger_error( 'Simulated plugin dependency failure', E_USER_ERROR );
	}
}
PHP
);
file_put_contents( $root . '/wp-includes/template-loader.php', '<?php echo "homepage";' );

function twcmi_profile_check( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

function twcmi_profile_run( $endpoint, $plugin, $signature_valid = true, $timestamp = null ) {
	$payload = json_encode( array( 'time' => null === $timestamp ? time() : $timestamp, 'plugin' => $plugin, 'path' => '/test/' ) );
	$signature = hash_hmac( 'sha256', $payload, str_repeat( 'k', 64 ) . str_repeat( 's', 64 ) );
	if ( ! $signature_valid ) {
		$signature = str_repeat( '0', 64 );
	}
	$code = '$_SERVER["REQUEST_METHOD"]="POST"; $_POST=' . var_export( array( 'payload' => $payload, 'signature' => $signature ), true ) . '; $_COOKIE=array("login"=>"test"); require ' . var_export( $endpoint, true ) . ';';
	$command = escapeshellarg( PHP_BINARY ) . ' -n -d display_errors=0 -r ' . escapeshellarg( $code );
	$process = proc_open( $command, array( 1 => array( 'pipe', 'w' ), 2 => array( 'pipe', 'w' ) ), $pipes );
	$output = stream_get_contents( $pipes[1] );
	fclose( $pipes[1] );
	fclose( $pipes[2] );
	proc_close( $process );
	return json_decode( $output, true );
}

try {
	$endpoint = $plugin_dir . '/profile-request.php';
	$baseline = twcmi_profile_run( $endpoint, '' );
	$site     = twcmi_profile_run( $endpoint, 'site/test.php' );
	$network  = twcmi_profile_run( $endpoint, 'network/test.php' );
	twcmi_profile_check( ! empty( $baseline['success'] ) && ! empty( $site['success'] ) && ! empty( $network['success'] ), 'Valid profiles should succeed.' );
	twcmi_profile_check( $baseline['peak'] - $site['peak'] > 4 * 1024 * 1024, 'Site plugin was not excluded from the comparison.' );
	twcmi_profile_check( $baseline['peak'] - $network['peak'] > 4 * 1024 * 1024, 'Network plugin was not excluded from the comparison.' );
	twcmi_profile_check( empty( twcmi_profile_run( $endpoint, 'site/test.php', false ) ), 'Invalid signatures must not yield a profile.' );
	twcmi_profile_check( empty( twcmi_profile_run( $endpoint, 'site/test.php', true, time() - 121 ) ), 'Expired signatures must not yield a profile.' );
	twcmi_profile_check( empty( twcmi_profile_run( $endpoint, 'missing/test.php' ) ), 'Missing plugins must not yield a profile.' );
	$fatal = twcmi_profile_run( $endpoint, 'fatal/test.php' );
	twcmi_profile_check( isset( $fatal['success'] ) && ! $fatal['success'], 'Fatal requests must not yield a successful profile: ' . var_export( $fatal, true ) );
	echo "Profiler checks passed.\n";
} finally {
	unlink( $plugin_dir . '/profile-request.php' );
	unlink( $root . '/wp-load.php' );
	unlink( $root . '/wp-includes/template-loader.php' );
	rmdir( $root . '/wp-includes' );
	rmdir( $plugin_dir );
	rmdir( $root . '/wp-content/plugins' );
	rmdir( $root . '/wp-content' );
	rmdir( $root );
}
