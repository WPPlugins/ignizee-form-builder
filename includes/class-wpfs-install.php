<?php
/**
 * Activation, schema creation and upgrades.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Install {

	public static function activate() {
		self::create_tables();
		WPFS_Roles::grant_defaults();
		if ( ! get_option( 'wpfs_settings' ) ) {
			add_option( 'wpfs_settings', WPFS_Settings::defaults(), '', false );
		}
		update_option( 'wpfs_db_version', WPFS_DB_VERSION, false );
		WPFS_Privacy::schedule();
		wp_mkdir_p( self::upload_dir() );
		self::protect_upload_dir();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'wpfs_daily_maintenance' );
		wp_clear_scheduled_hook( 'wpfs_retry_email_queue' );
	}

	public static function maybe_upgrade() {
		if ( get_option( 'wpfs_db_version' ) !== WPFS_DB_VERSION ) {
			self::activate();
		}
	}

	public static function table( $name ) {
		global $wpdb;

		$allowed = array( 'forms', 'entries', 'logs' );
		if ( ! is_string( $name ) || ! in_array( $name, $allowed, true ) ) {
			return '';
		}

		return $wpdb->prefix . 'wpfs_' . $name;
	}

	public static function upload_dir() {
		$uploads = wp_upload_dir();
		return trailingslashit( $uploads['basedir'] ) . 'wpfs';
	}

	public static function upload_url() {
		$uploads = wp_upload_dir();
		return trailingslashit( $uploads['baseurl'] ) . 'wpfs';
	}

	private static function protect_upload_dir() {
		$dir = self::upload_dir();
		if ( ! file_exists( $dir . '/index.php' ) ) {
			file_put_contents( $dir . '/index.php', "<?php // Silence is golden.\n" ); // phpcs:ignore
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi|sh)$\">\nDeny from all\n</FilesMatch>\n" ); // phpcs:ignore
		}
	}

	public static function create_tables() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$charset = $wpdb->get_charset_collate();

		$forms   = self::table( 'forms' );
		$entries = self::table( 'entries' );
		$logs    = self::table( 'logs' );

		dbDelta(
			"CREATE TABLE {$forms} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			title varchar(255) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'draft',
			fields longtext NULL,
			settings longtext NULL,
			styles longtext NULL,
			views bigint(20) unsigned NOT NULL DEFAULT 0,
			revision int(11) unsigned NOT NULL DEFAULT 1,
			author_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			updated_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY status (status)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$entries} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			form_id bigint(20) unsigned NOT NULL DEFAULT 0,
			data longtext NULL,
			meta longtext NULL,
			status varchar(20) NOT NULL DEFAULT 'unread',
			starred tinyint(1) NOT NULL DEFAULT 0,
			payment_status varchar(20) NOT NULL DEFAULT '',
			payment_amount decimal(12,2) NOT NULL DEFAULT 0,
			email varchar(190) NOT NULL DEFAULT '',
			ip varchar(64) NOT NULL DEFAULT '',
			user_agent varchar(255) NOT NULL DEFAULT '',
			device varchar(20) NOT NULL DEFAULT '',
			duration int(11) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY form_id (form_id),
			KEY status (status),
			KEY email (email),
			KEY created_at (created_at)
			) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$logs} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			level varchar(20) NOT NULL DEFAULT 'info',
			code varchar(40) NOT NULL DEFAULT '',
			subsystem varchar(40) NOT NULL DEFAULT '',
			message text NULL,
			context longtext NULL,
			form_id bigint(20) unsigned NOT NULL DEFAULT 0,
			entry_id bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
			PRIMARY KEY  (id),
			KEY level (level),
			KEY subsystem (subsystem),
			KEY created_at (created_at)
			) {$charset};"
		);
	}
}
