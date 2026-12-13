<?php
/**
 * Standalone checks for the Plugins page review request.
 *
 * Run with: php tests/review-banner.php
 */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
define( 'ABSPATH', __DIR__ . '/' );

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Standalone WordPress function stubs.
function is_admin() { return $GLOBALS['twcmi_admin']; }
function current_user_can( $capability ) { return $GLOBALS['twcmi_allowed'] && 'activate_plugins' === $capability; }
function get_current_screen() { return (object) array( 'id' => $GLOBALS['twcmi_screen'] ); }
function get_current_user_id() { return $GLOBALS['twcmi_user_id']; }
function get_user_meta( $user_id, $key, $single ) { return isset( $GLOBALS['twcmi_meta'][ $user_id ][ $key ] ) ? $GLOBALS['twcmi_meta'][ $user_id ][ $key ] : ''; }
function update_user_meta( $user_id, $key, $value ) {
	if ( ! $GLOBALS['twcmi_save_fails'] ) {
		$GLOBALS['twcmi_meta'][ $user_id ][ $key ] = $value;
	}
}
function check_admin_referer( $action ) {
	if ( 'twcmi_reviewed' !== $action || ! $GLOBALS['twcmi_nonce_valid'] ) {
		throw new RuntimeException( 'Invalid nonce' );
	}
}
function wp_nonce_field( $action ) { echo '<input name="_wpnonce" value="test-nonce">'; }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function esc_url( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function esc_html__( $text, $domain = '' ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html__( $text, $domain ); }
function wp_die( $message ) { throw new RuntimeException( $message ); } // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Test stub throws instead of rendering.
function wp_safe_redirect( $url ) { throw new RuntimeException( 'Redirect: ' . $url ); }
// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound

require_once __DIR__ . '/../admin/class-admin-page.php';

function twcmi_check( $condition, $message ) {
	if ( ! $condition ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Report test failures on standard error.
		fwrite( STDERR, $message . "\n" );
		exit( 1 );
	}
}

function twcmi_render_review() {
	ob_start();
	TWCMI_Admin_Page::render_review_banner();
	return ob_get_clean();
}

function twcmi_confirm_review( $expected_message ) {
	try {
		TWCMI_Admin_Page::handle_review_confirmation();
		twcmi_check( false, 'Confirmation did not redirect or fail' );
	} catch ( RuntimeException $exception ) {
		twcmi_check( false !== strpos( $exception->getMessage(), $expected_message ), 'Unexpected confirmation result: ' . $exception->getMessage() );
	}
}

$twcmi_admin = true;
$twcmi_allowed = true;
$twcmi_screen = 'plugins';
$twcmi_user_id = 1;
$twcmi_nonce_valid = true;
$twcmi_save_fails = false;
$twcmi_meta = array( 1 => array( 'twcmi_review_banner_dismissed' => 1 ) );

$twcmi_html = twcmi_render_review();
twcmi_check( false !== strpos( $twcmi_html, 'is-dismissible' ) && false !== strpos( $twcmi_html, 'reviews/?rate=5#new-post' ), 'Previously dismissed notice should reappear with a review link' );
twcmi_check( false !== strpos( $twcmi_html, 'name="action" value="twcmi_reviewed"' ) && false !== strpos( $twcmi_html, 'name="_wpnonce"' ), 'Review confirmation form is missing' );
twcmi_check( false !== strpos( $twcmi_html, 'If you like our Memory Health plugin, we would be grateful if you awarded it' ) && false !== strpos( $twcmi_html, 'as it really helps our exposure.' ) && false !== strpos( $twcmi_html, 'already reviewed it.' ), 'Review banner copy is incomplete' );
twcmi_check( false !== strpos( $twcmi_html, 'wmh-review-confirmation' ), 'Review confirmation should be inline' );
twcmi_check( false !== strpos( twcmi_render_review(), 'wmh-review-banner' ), 'A page reload should show the notice again' );

$twcmi_screen = 'dashboard';
twcmi_check( '' === twcmi_render_review(), 'Notice appeared outside Plugins page' );
$twcmi_screen = 'plugins';
$twcmi_admin = false;
twcmi_check( '' === twcmi_render_review(), 'Notice appeared outside admin' );
$twcmi_admin = true;
$twcmi_allowed = false;
twcmi_check( '' === twcmi_render_review(), 'Notice appeared to an unauthorized user' );
twcmi_confirm_review( 'permission' );
twcmi_check( empty( $twcmi_meta[1]['twcmi_review_confirmed'] ), 'Unauthorized confirmation saved' );

$twcmi_allowed = true;
$twcmi_nonce_valid = false;
twcmi_confirm_review( 'Invalid nonce' );
twcmi_check( empty( $twcmi_meta[1]['twcmi_review_confirmed'] ), 'Invalid nonce saved confirmation' );
$twcmi_nonce_valid = true;
$twcmi_save_fails = true;
twcmi_confirm_review( 'Could not save' );
twcmi_check( false !== strpos( twcmi_render_review(), 'wmh-review-banner' ), 'Failed confirmation hid the notice' );
$twcmi_save_fails = false;
twcmi_confirm_review( 'Redirect: https://example.test/wp-admin/plugins.php' );
twcmi_check( '' === twcmi_render_review(), 'Confirmed review did not hide the notice' );
$twcmi_user_id = 2;
twcmi_check( false !== strpos( twcmi_render_review(), 'wmh-review-banner' ), 'Confirmation affected another user' );

echo "Review banner checks passed.\n";
