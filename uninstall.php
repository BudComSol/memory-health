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

delete_metadata( 'user', 0, 'twcmi_alert_dismiss_until', '', true );
delete_metadata( 'user', 0, 'twcmi_alert_disabled', '', true );
