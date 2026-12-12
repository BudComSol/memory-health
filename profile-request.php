<?php
/**
 * Signed loopback bootstrap for one anonymous homepage comparison.
 *
 * @package TWCMI
 */

if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || ! isset( $_POST['payload'], $_POST['signature'] ) || ! is_string( $_POST['payload'] ) || ! is_string( $_POST['signature'] ) ) {
	http_response_code( 400 );
	exit;
}

$twcmi_payload   = $_POST['payload']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
$twcmi_signature = $_POST['signature']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
$twcmi_request   = json_decode( $twcmi_payload, true );
if ( ! is_array( $twcmi_request ) || ! isset( $twcmi_request['time'], $twcmi_request['plugin'], $twcmi_request['path'] ) || ! is_int( $twcmi_request['time'] ) || abs( time() - $twcmi_request['time'] ) > 120 || ! is_string( $twcmi_request['plugin'] ) || ! is_string( $twcmi_request['path'] ) || ! preg_match( '~^/(?!/)[^?#\r\n]*$~', $twcmi_request['path'] ) ) {
	http_response_code( 400 );
	exit;
}

// WordPress accepts preinitialized filters before plugin.php is loaded.
$twcmi_valid = static function () use ( $twcmi_payload, $twcmi_signature ) {
	return defined( 'AUTH_KEY' ) && defined( 'AUTH_SALT' ) && strlen( AUTH_KEY ) >= 32 && strlen( AUTH_SALT ) >= 32
		&& 'put your unique phrase here' !== AUTH_KEY && 'put your unique phrase here' !== AUTH_SALT
		&& hash_equals( hash_hmac( 'sha256', $twcmi_payload, AUTH_KEY . AUTH_SALT ), $twcmi_signature );
};
$twcmi_excluded = false;
$twcmi_filter   = static function ( $plugins ) use ( $twcmi_request, $twcmi_valid, &$twcmi_excluded ) {
	if ( ! $twcmi_valid() || '' === $twcmi_request['plugin'] || ! is_array( $plugins ) ) {
		return $plugins;
	}
	if ( array_key_exists( $twcmi_request['plugin'], $plugins ) ) {
		unset( $plugins[ $twcmi_request['plugin'] ] );
		$twcmi_excluded = true;
	}
	$key = array_search( $twcmi_request['plugin'], $plugins, true );
	if ( false !== $key ) {
		unset( $plugins[ $key ] );
		$twcmi_excluded = true;
	}
	return $plugins;
};
$wp_filter['option_active_plugins'][10][] = array( 'function' => $twcmi_filter, 'accepted_args' => 1 );
$wp_filter['site_option_active_sitewide_plugins'][10][] = array( 'function' => $twcmi_filter, 'accepted_args' => 1 );

// The front controller must see the site's homepage, not this script or its POST.
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI']    = $twcmi_request['path'];
$_SERVER['QUERY_STRING']   = '';
$_SERVER['PHP_SELF']       = rtrim( $twcmi_request['path'], '/' ) . '/index.php';
$_SERVER['SCRIPT_NAME']    = $_SERVER['PHP_SELF'];
unset( $_SERVER['PATH_INFO'] );
$_GET                      = array();
$_POST                     = array();
$_REQUEST                  = array();
$_COOKIE                   = array();

$twcmi_bootstrap = dirname( __DIR__, 3 ) . '/wp-load.php';
if ( ! is_file( $twcmi_bootstrap ) ) {
	http_response_code( 500 );
	exit;
}
ob_start();
define( 'WP_USE_THEMES', true );
require $twcmi_bootstrap;
if ( ! $twcmi_valid() || ( '' !== $twcmi_request['plugin'] && ! $twcmi_excluded ) ) {
	http_response_code( 403 );
	exit;
}

// Keep WordPress's shutdown hook from flushing the homepage before the JSON result.
remove_action( 'shutdown', 'wp_ob_end_flush_all', 1 );
$twcmi_complete = false;
register_shutdown_function(
	static function () use ( &$twcmi_complete ) {
		$error = error_get_last();
		$fatal = $error && in_array( $error['type'], array( E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR ), true );
		$code  = http_response_code();
		$peak  = memory_get_peak_usage( false );
		while ( ob_get_level() ) {
			if ( ! ob_end_clean() ) {
				break;
			}
		}
		if ( ! headers_sent() ) {
			header( 'Content-Type: application/json; charset=utf-8' );
		}
		echo json_encode( array( 'success' => $twcmi_complete && ! $fatal && ( false === $code || ( $code >= 200 && $code < 300 ) ), 'peak' => $peak ) );
	}
);
wp();
require ABSPATH . WPINC . '/template-loader.php';
$twcmi_complete = true;
