<?php
/**
 * Help screen and shared environment helpers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Admin_Help {

	/**
	 * Environment facts shared by Help (system report) and Logs (runtime health).
	 */
	public static function environment() {
		global $wpdb;
		$curl  = function_exists( 'curl_version' ) ? curl_version() : null;
		$theme = wp_get_theme();
		$limit = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		return array(
			'wp'          => get_bloginfo( 'version' ),
			'php'         => PHP_VERSION,
			'sapi'        => PHP_SAPI,
			'mysql'       => $wpdb->db_version(),
			'db_server'   => method_exists( $wpdb, 'db_server_info' ) ? $wpdb->db_server_info() : '',
			'curl'        => $curl ? $curl['version'] : '',
			'ssl'         => $curl ? $curl['ssl_version'] : '',
			'openssl'     => defined( 'OPENSSL_VERSION_TEXT' ) ? OPENSSL_VERSION_TEXT : '',
			'mem_usage'   => memory_get_usage( true ),
			'mem_peak'    => memory_get_peak_usage( true ),
			'mem_limit'   => $limit > 0 ? $limit : 0,
			'wp_mem'      => WP_MEMORY_LIMIT,
			'max_vars'    => (int) ini_get( 'max_input_vars' ),
			'max_upload'  => wp_max_upload_size(),
			'theme'       => $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ),
			'multisite'   => is_multisite(),
			'plugin'      => WPFS_VERSION,
			'db_version'  => (string) get_option( 'wpfs_db_version', '' ),
			'rest'        => rest_url( 'wpfs/v1' ),
			'obj_cache'   => wp_using_ext_object_cache(),
			'cron_off'    => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON,
			'cron_next'   => wp_next_scheduled( 'wpfs_daily_maintenance' ),
			'queue_next'  => wp_next_scheduled( 'wpfs_retry_email_queue' ),
			'env'         => wp_get_environment_type(),
			'home'        => home_url(),
			'ssl_site'    => is_ssl(),
			'debug'       => defined( 'WP_DEBUG' ) && WP_DEBUG,
			'locale'      => get_locale(),
		);
	}

	/**
	 * "in 3 hours" / "5 minutes ago" for a unix timestamp.
	 */
	public static function relative( $ts ) {
		if ( ! $ts ) {
			return '—';
		}
		$diff = human_time_diff( $ts, time() );
		/* translators: %s: time difference */
		return $ts >= time() ? sprintf( __( 'in %s', 'ignizee-form-builder' ), $diff ) : sprintf( __( '%s overdue', 'ignizee-form-builder' ), $diff );
	}

	/**
	 * Plain-text system report (for "Copy system report").
	 */
	public static function system_report() {
		$e     = self::environment();
		$lines = array(
			'### FormForge system report ###',
			'Generated (UTC): ' . gmdate( 'Y-m-d H:i:s' ),
			'Site URL: ' . $e['home'],
			'WordPress: ' . $e['wp'] . ( $e['multisite'] ? ' (multisite)' : ' (single site)' ),
			'Environment type: ' . $e['env'],
			'PHP: ' . $e['php'] . ' (' . $e['sapi'] . ')',
			'MySQL: ' . $e['mysql'] . ( $e['db_server'] ? ' — ' . $e['db_server'] : '' ),
			'Memory: ' . size_format( $e['mem_usage'] ) . ' used / ' . ( $e['mem_limit'] ? size_format( $e['mem_limit'] ) : 'unlimited' ) . ' (WP_MEMORY_LIMIT ' . $e['wp_mem'] . ')',
			'cURL: ' . ( $e['curl'] ? $e['curl'] . ' / ' . $e['ssl'] : 'not available' ),
			'OpenSSL: ' . ( $e['openssl'] ? $e['openssl'] : 'not available' ),
			'max_input_vars: ' . $e['max_vars'],
			'Max upload size: ' . size_format( $e['max_upload'] ),
			'Object cache: ' . ( $e['obj_cache'] ? 'external' : 'none' ),
			'Active theme: ' . $e['theme'],
			'Locale: ' . $e['locale'],
			'WP_DEBUG: ' . ( $e['debug'] ? 'on' : 'off' ),
			'WP-Cron: ' . ( $e['cron_off'] ? 'DISABLE_WP_CRON set' : 'enabled' ) . '; next maintenance: ' . ( $e['cron_next'] ? gmdate( 'Y-m-d H:i', $e['cron_next'] ) . ' UTC' : 'not scheduled' ),
			'Plugin version: ' . $e['plugin'] . ' (DB schema ' . ( $e['db_version'] ? $e['db_version'] : '—' ) . ')',
			'REST namespace: ' . $e['rest'],
			'Mail transport: ' . wpfs_setting( 'email.transport', 'wp_mail' ) . '; queue: ' . WPFS_Mailer::queue_size(),
			'Bot provider: ' . wpfs_setting( 'spam.provider', 'none' ),
			'Forms: ' . count( WPFS_Forms::query() ) . '; entries: ' . WPFS_Entries::count() . '; log records: ' . WPFS_Logger::count(),
		);
		$active = (array) get_option( 'active_plugins', array() );
		$lines[] = 'Active plugins (' . count( $active ) . '): ' . implode(
			', ',
			array_map(
				function ( $p ) {
					return false !== strpos( $p, '/' ) ? dirname( $p ) : basename( $p, '.php' );
				},
				$active
			)
		);
		return implode( "\n", $lines );
	}
}
