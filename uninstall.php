<?php
/**
 * Uninstall Site Memory Inspector.
 *
 * @package TWCMI
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'twcmi_settings' );

global $wpdb;

$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'twcmi_alert_dismiss_until' ) );
$wpdb->delete( $wpdb->usermeta, array( 'meta_key' => 'twcmi_alert_disabled' ) );
