<?php
/**
 * @package   clicksyncr-for-campaign-monitor
 * @author    clicksyncr
 * @copyright 2026 ClickSyncr
 * @license   GPL-2.0-or-later
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

function syncr_cm_uninstall(): void {

	$syncr_uploads = wp_upload_dir( null, false );
	$syncr_cmg_dir = is_array( $syncr_uploads ) && empty( $syncr_uploads['error'] ) && '' !== (string) ( $syncr_uploads['basedir'] ?? '' )
		? rtrim( (string) $syncr_uploads['basedir'], '/' ) . '/clicksyncr'
		: '';
	if ( '' !== $syncr_cmg_dir ) {
		foreach ( (array) glob( $syncr_cmg_dir . '/clicksyncr-for-campaign-monitor-*.log*' ) as $syncr_cmg ) {
			if ( is_string( $syncr_cmg ) && is_file( $syncr_cmg ) ) {
				wp_delete_file( $syncr_cmg );
			}
		}
	}
	delete_option( 'syncr_cm_log_token' );
	delete_option( 'syncr_cm_current' );
	delete_site_option( 'syncr_cm_current_default' );
}

syncr_cm_uninstall();
