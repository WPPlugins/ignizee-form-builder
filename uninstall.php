<?php
/**
 * FormForge uninstall routine.
 *
 * Data is removed only when "Delete all data on uninstall" is enabled under
 * FormForge › Global Settings › Privacy & GDPR. Otherwise forms, entries and
 * settings are kept so a reinstall picks up where it left off.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

wp_clear_scheduled_hook( 'wpfs_daily_maintenance' );
wp_clear_scheduled_hook( 'wpfs_retry_email_queue' );

$wpfs_settings = get_option( 'wpfs_settings', array() );
if ( empty( $wpfs_settings['privacy']['delete_on_uninstall'] ) ) {
	return;
}

global $wpdb;

// Custom tables.
foreach ( array( 'forms', 'entries', 'logs' ) as $wpfs_table ) {
	$wpdb->query( 'DROP TABLE IF EXISTS ' . esc_sql( $wpdb->prefix . 'wpfs_' . $wpfs_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- Table name built from the trusted prefix.
}

// Options and transients.
$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( 'wpfs_' ) . '%',
		$wpdb->esc_like( '_transient_wpfs_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_wpfs_' ) . '%'
	)
);

// Capabilities granted to roles.
foreach ( wp_roles()->role_objects as $wpfs_role ) {
	foreach ( array_keys( $wpfs_role->capabilities ) as $wpfs_cap ) {
		if ( 0 === strpos( $wpfs_cap, 'wpfs_' ) ) {
			$wpfs_role->remove_cap( $wpfs_cap );
		}
	}
}

// Uploaded files (uploads/wpfs).
$wpfs_uploads = wp_upload_dir();
$wpfs_dir     = trailingslashit( $wpfs_uploads['basedir'] ) . 'wpfs';
if ( is_dir( $wpfs_dir ) ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( WP_Filesystem() ) {
		global $wp_filesystem;
		$wp_filesystem->delete( $wpfs_dir, true );
	}
}
