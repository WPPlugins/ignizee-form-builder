<?php
/**
 * Global Settings screen handlers: per-tab saves, export, maintenance operations,
 * role matrix, form-level overrides, privacy sanitation and AJAX diagnostics.
 *
 * Also enqueues the shared page assets (admin-c.css / admin-c.js) for the
 * Settings, Logs, Help and License screens.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Admin_Settings {

	const CAP = 'wpfs_manage_settings';

	/** SMTP relay presets shown on the Email tab (they only prefill SMTP fields). */
	public static function smtp_presets() {
		return array(
			'sendgrid' => array( 'label' => 'SendGrid', 'host' => 'smtp.sendgrid.net', 'port' => 587, 'note' => __( 'User: apikey · Pass: API key', 'ignizee-form-builder' ) ),
			'mailgun'  => array( 'label' => 'Mailgun', 'host' => 'smtp.mailgun.org', 'port' => 587, 'note' => __( 'SMTP credentials from the domain settings', 'ignizee-form-builder' ) ),
			'postmark' => array( 'label' => 'Postmark', 'host' => 'smtp.postmarkapp.com', 'port' => 587, 'note' => __( 'User & pass: Server API token', 'ignizee-form-builder' ) ),
			'ses'      => array( 'label' => 'Amazon SES', 'host' => 'email-smtp.us-east-1.amazonaws.com', 'port' => 587, 'note' => __( 'SMTP credentials (change region in host)', 'ignizee-form-builder' ) ), // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- SMTP server hostname preset, not a remote asset.
		);
	}

	public static function init() {
		$actions = array(
			'save_settings_general'      => 'save_general',
			'save_settings_email'        => 'save_email',
			'save_settings_spam'         => 'save_spam',
			'save_settings_privacy'      => 'save_privacy',
			'save_settings_access'       => 'save_access',
			'settings_export'            => 'handle_export',
			'settings_flush_transients'  => 'handle_flush_transients',
			'settings_run_maintenance'   => 'handle_run_maintenance',
			'settings_reset'             => 'handle_reset',
			'settings_reset_roles'       => 'handle_reset_roles',
			'settings_add_override'      => 'handle_add_override',
			'settings_remove_override'   => 'handle_remove_override',
			'settings_privacy_purge'     => 'handle_privacy_purge',
			'settings_privacy_scrub'     => 'handle_privacy_scrub',
		);
		foreach ( $actions as $do => $method ) {
			add_action( 'wpfs_admin_action_' . $do, array( __CLASS__, $method ) );
		}
		add_action( 'wp_ajax_wpfs_test_email', array( __CLASS__, 'ajax_test_email' ) );
		add_action( 'wp_ajax_wpfs_dns_check', array( __CLASS__, 'ajax_dns_check' ) );
		add_action( 'wpfs_admin_enqueue', array( __CLASS__, 'enqueue' ) );
	}

	public static function enqueue( $page ) {
		if ( ! in_array( $page, array( 'wpfs-settings', 'wpfs-logs', 'wpfs-help' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'wpfs-admin-c', WPFS_URL . 'assets/css/admin-c.css', array( 'wpfs-admin' ), WPFS_VERSION );
		wp_enqueue_script( 'wpfs-admin-c', WPFS_URL . 'assets/js/admin-c.js', array( 'jquery', 'wpfs-admin' ), WPFS_VERSION, true );
		wp_localize_script(
			'wpfs-admin-c',
			'WPFSAdminC',
			array(
				'i18n' => array(
					'sending'   => __( 'Sending…', 'ignizee-form-builder' ),
					'checking'  => __( 'Checking…', 'ignizee-form-builder' ),
					'sent'      => __( 'Test email accepted by the transport.', 'ignizee-form-builder' ),
					'failed'    => __( 'Test email failed — see transcript.', 'ignizee-form-builder' ),
					'noResults' => __( 'No matching help topics.', 'ignizee-form-builder' ),
					'pass'      => __( 'Pass', 'ignizee-form-builder' ),
					'missing'   => __( 'Missing', 'ignizee-form-builder' ),
					'weak'      => __( 'p=none', 'ignizee-form-builder' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Small sanitizers.
	 * ------------------------------------------------------------------ */

	/** Unslashed POSTed array for a settings section. */
	public static function posted( $key ) {
		check_admin_referer( 'wpfs_admin' );
		return isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : array(); // phpcs:ignore
	}

	public static function bool( array $src, $key ) {
		return ! empty( $src[ $key ] ) && '0' !== (string) $src[ $key ];
	}

	public static function enum( array $src, $key, array $allowed, $default ) {
		$v = isset( $src[ $key ] ) ? (string) $src[ $key ] : '';
		return in_array( $v, $allowed, true ) ? $v : $default;
	}

	public static function int_range( array $src, $key, $min, $max, $default ) {
		if ( ! isset( $src[ $key ] ) || '' === $src[ $key ] || ! is_numeric( $src[ $key ] ) ) {
			return $default;
		}
		return max( $min, min( $max, (int) $src[ $key ] ) );
	}

	public static function float_range( array $src, $key, $min, $max, $default ) {
		if ( ! isset( $src[ $key ] ) || ! is_numeric( $src[ $key ] ) ) {
			return $default;
		}
		return max( $min, min( $max, round( (float) $src[ $key ], 2 ) ) );
	}

	/** Secrets: keep raw characters but strip whitespace/control chars. */
	public static function secret( $value ) {
		return trim( preg_replace( '/[\x00-\x1F\x7F]/', '', (string) $value ) );
	}

	/* ------------------------------------------------------------------
	 * Section sanitizers (public so they can be unit/CLI tested).
	 * ------------------------------------------------------------------ */

	public static function sanitize_general( array $in ) {
		return array(
			'css_mode'            => self::enum( $in, 'css_mode', array( 'full', 'base', 'none' ), 'full' ),
			'conditional_enqueue' => self::bool( $in, 'conditional_enqueue' ),
			'load_fonts'          => self::bool( $in, 'load_fonts' ),
		);
	}

	public static function sanitize_alerts( array $in ) {
		$email = isset( $in['email'] ) ? sanitize_email( $in['email'] ) : '';
		return array(
			'enabled'   => self::bool( $in, 'enabled' ),
			'email'     => is_email( $email ) ? $email : '',
			'threshold' => self::int_range( $in, 'threshold', 1, 100, 3 ),
			'window'    => self::int_range( $in, 'window', 1, 1440, 15 ),
		);
	}

	public static function sanitize_logs( array $in ) {
		return array(
			'retention_days' => self::int_range( $in, 'retention_days', 0, 365, 30 ),
			'verbose'        => self::bool( $in, 'verbose' ),
		);
	}

	public static function sanitize_email_section( array $in ) {
		$from = isset( $in['from_email'] ) ? sanitize_email( $in['from_email'] ) : '';
		$host = isset( $in['smtp_host'] ) ? strtolower( preg_replace( '/[^A-Za-z0-9.\-]/', '', (string) $in['smtp_host'] ) ) : '';
		$out  = array(
			'transport'          => self::enum( $in, 'transport', array( 'wp_mail', 'smtp' ), 'wp_mail' ),
			'smtp_host'          => $host,
			'smtp_port'          => self::int_range( $in, 'smtp_port', 1, 65535, 587 ),
			'smtp_encryption'    => self::enum( $in, 'smtp_encryption', array( 'none', 'ssl', 'tls' ), 'tls' ),
			'smtp_auth'          => self::bool( $in, 'smtp_auth' ),
			'smtp_user'          => isset( $in['smtp_user'] ) ? sanitize_text_field( $in['smtp_user'] ) : '',
			'from_name'          => isset( $in['from_name'] ) ? sanitize_text_field( $in['from_name'] ) : '',
			'from_email'         => is_email( $from ) ? $from : get_option( 'admin_email' ),
			'reply_to_submitter' => self::bool( $in, 'reply_to_submitter' ),
			'return_path'        => self::bool( $in, 'return_path' ),
			'failover_queue'     => self::bool( $in, 'failover_queue' ),
			'retry_scheme'       => (string) self::int_range( $in, 'retry_scheme', 1, 4, 3 ),
			'audit_log'          => self::bool( $in, 'audit_log' ),
		);
		$pass = isset( $in['smtp_pass'] ) ? self::secret( $in['smtp_pass'] ) : '';
		if ( '' !== $pass ) {
			$out['smtp_pass'] = $pass;
		} elseif ( self::bool( $in, 'smtp_pass_clear' ) ) {
			$out['smtp_pass'] = '';
		}
		return $out;
	}

	public static function sanitize_spam( array $in ) {
		$out = array(
			'provider'          => self::enum( $in, 'provider', array( 'none', 'turnstile', 'recaptcha', 'hcaptcha', 'math' ), 'none' ),
			'turnstile_site'    => isset( $in['turnstile_site'] ) ? sanitize_text_field( $in['turnstile_site'] ) : '',
			'turnstile_theme'   => self::enum( $in, 'turnstile_theme', array( 'auto', 'light', 'dark' ), 'auto' ),
			'recaptcha_site'    => isset( $in['recaptcha_site'] ) ? sanitize_text_field( $in['recaptcha_site'] ) : '',
			'recaptcha_score'   => self::float_range( $in, 'recaptcha_score', 0, 1, 0.5 ),
			'hcaptcha_site'     => isset( $in['hcaptcha_site'] ) ? sanitize_text_field( $in['hcaptcha_site'] ) : '',
			'honeypot'          => self::bool( $in, 'honeypot' ),
			'time_gate'         => self::bool( $in, 'time_gate' ),
			'time_gate_seconds' => self::float_range( $in, 'time_gate_seconds', 0, 60, 2.5 ),
			'disposable'        => self::bool( $in, 'disposable' ),
			'blacklist'         => isset( $in['blacklist'] ) ? sanitize_textarea_field( $in['blacklist'] ) : '',
			'akismet'           => self::bool( $in, 'akismet' ) && self::akismet_ready(),
			'rate_limit'        => self::int_range( $in, 'rate_limit', 0, 1000, 5 ),
			'rate_window'       => self::int_range( $in, 'rate_window', 1, 1440, 15 ),
			'lockout_minutes'   => self::int_range( $in, 'lockout_minutes', 1, 10080, 60 ),
		);
		foreach ( array( 'turnstile_secret', 'recaptcha_secret', 'hcaptcha_secret' ) as $key ) {
			$value = isset( $in[ $key ] ) ? self::secret( $in[ $key ] ) : '';
			if ( '' !== $value ) {
				$out[ $key ] = $value;
			} elseif ( self::bool( $in, $key . '_clear' ) ) {
				$out[ $key ] = '';
			}
		}
		return $out;
	}

	public static function sanitize_privacy( array $in ) {
		$page = isset( $in['privacy_page'] ) ? absint( $in['privacy_page'] ) : 0;
		if ( $page && 'page' !== get_post_type( $page ) ) {
			$page = 0;
		}
		$retention = isset( $in['retention_days'] ) ? (int) $in['retention_days'] : 0;
		return array(
			'ip_mode'        => self::enum( $in, 'ip_mode', array( 'hash', 'none', 'full' ), 'hash' ),
			'log_user_agent' => self::bool( $in, 'log_user_agent' ),
			'retention_days' => in_array( $retention, self::retention_options(), true ) ? $retention : 0,
			'purge_files'    => self::bool( $in, 'purge_files' ),
			'consent_label'  => isset( $in['consent_label'] ) ? sanitize_text_field( $in['consent_label'] ) : '',
			'privacy_page'   => $page,
			'wp_eraser'      => self::bool( $in, 'wp_eraser' ),
			'wp_exporter'    => self::bool( $in, 'wp_exporter' ),
			'delete_on_uninstall' => self::bool( $in, 'delete_on_uninstall' ),
		);
	}

	public static function retention_options() {
		return array( 0, 30, 60, 90, 180, 365 );
	}

	public static function akismet_ready() {
		return class_exists( 'Akismet' ) && method_exists( 'Akismet', 'get_api_key' ) && Akismet::get_api_key();
	}

	/* ------------------------------------------------------------------
	 * POST handlers.
	 * ------------------------------------------------------------------ */

	public static function save_general() {
		WPFS_Admin::require_cap( self::CAP );
		WPFS_Settings::update_section( 'general', self::sanitize_general( self::posted( 'general' ) ) );
		WPFS_Settings::update_section( 'alerts', self::sanitize_alerts( self::posted( 'alerts' ) ) );
		WPFS_Settings::update_section( 'logs', self::sanitize_logs( self::posted( 'logs' ) ) );
		WPFS_Admin::flash( __( 'General settings saved.', 'ignizee-form-builder' ) );
	}

	public static function save_email() {
		WPFS_Admin::require_cap( self::CAP );
		$values = self::sanitize_email_section( self::posted( 'email' ) );
		WPFS_Settings::update_section( 'email', $values );
		$msg = __( 'Email & deliverability settings saved.', 'ignizee-form-builder' );
		if ( 'smtp' === $values['transport'] && '' === $values['smtp_host'] ) {
			WPFS_Admin::flash( $msg . ' ' . __( 'Custom SMTP is selected but no host is set, so wp_mail() defaults are still used.', 'ignizee-form-builder' ), 'warning' );
			return;
		}
		WPFS_Admin::flash( $msg );
	}

	public static function save_spam() {
		WPFS_Admin::require_cap( self::CAP );
		WPFS_Settings::update_section( 'spam', self::sanitize_spam( self::posted( 'spam' ) ) );
		WPFS_Admin::flash( __( 'Spam & security settings saved.', 'ignizee-form-builder' ) );
	}

	public static function save_privacy() {
		WPFS_Admin::require_cap( self::CAP );
		WPFS_Settings::update_section( 'privacy', self::sanitize_privacy( self::posted( 'privacy' ) ) );
		WPFS_Admin::flash( __( 'Privacy & GDPR settings saved.', 'ignizee-form-builder' ) );
	}

	public static function save_access() {
		WPFS_Admin::require_cap( self::CAP );
		WPFS_Admin::require_cap( 'promote_users' );
		$raw    = self::posted( 'caps' );
		$matrix = array();
		$caps   = array_keys( WPFS_Roles::caps() );
		foreach ( array_keys( WPFS_Roles::roles() ) as $role ) {
			foreach ( $caps as $cap ) {
				$matrix[ $role ][ $cap ] = ! empty( $raw[ $role ][ $cap ] );
			}
		}
		$changes = WPFS_Roles::save_matrix( $matrix );
		WPFS_Admin::flash(
			$changes
				/* translators: %d: number of capability changes */
				? sprintf( _n( 'Role matrix saved (%d change).', 'Role matrix saved (%d changes).', count( $changes ), 'ignizee-form-builder' ), count( $changes ) )
				: __( 'Role matrix saved — no changes.', 'ignizee-form-builder' )
		);
	}

	/**
	 * Settings with secret values removed (for export).
	 */
	public static function exportable_settings() {
		$strip = function ( $data ) use ( &$strip ) {
			foreach ( $data as $key => $value ) {
				if ( is_string( $key ) && preg_match( '/(secret|pass|token|_sk$|api_key|webhook_url|^key$|expires_at|api_domain)/i', $key ) ) {
					unset( $data[ $key ] );
				} elseif ( is_array( $value ) ) {
					$data[ $key ] = $strip( $value );
				}
			}
			return $data;
		};
		return $strip( WPFS_Settings::all() );
	}

	public static function handle_export() {
		WPFS_Admin::require_cap( self::CAP );
		$payload = array(
			'plugin'      => 'ignizee-form-builder',
			'version'     => WPFS_VERSION,
			'exported_at' => gmdate( 'c' ),
			'site'        => home_url(),
			'note'        => 'Secrets (passwords, API keys, tokens) are intentionally excluded.',
			'settings'    => self::exportable_settings(),
		);
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wpfs-settings-' . gmdate( 'Ymd-His' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file download, not HTML.
		exit;
	}

	/**
	 * Delete all wpfs_* transients from the options table. Returns rows removed.
	 */
	public static function flush_transients() {
		global $wpdb;
		$names = $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_wpfs\\_%'" ); // phpcs:ignore
		foreach ( $names as $name ) {
			// delete_transient() also clears the runtime cache and the timeout row.
			delete_transient( substr( $name, strlen( '_transient_' ) ) );
		}
		// Orphaned timeout rows (value row already gone).
		$orphans = (int) $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_timeout\\_wpfs\\_%'" ); // phpcs:ignore
		return count( $names ) + $orphans;
	}

	/** Count of stored wpfs_* transients (value rows only). */
	public static function count_transients() {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_wpfs\\_%'" ); // phpcs:ignore
	}

	public static function handle_flush_transients() {
		WPFS_Admin::require_cap( self::CAP );
		$n = self::flush_transients();
		/* translators: %d: rows */
		WPFS_Admin::flash( sprintf( __( 'Flushed FormForge transients (%d option rows removed). Rate-limit counters and lockouts were reset.', 'ignizee-form-builder' ), $n ) );
	}

	public static function handle_run_maintenance() {
		WPFS_Admin::require_cap( self::CAP );
		$before_logs = WPFS_Logger::count();
		do_action( 'wpfs_daily_maintenance' );
		$pruned = max( 0, $before_logs - WPFS_Logger::count() );
		/* translators: %d: pruned log rows */
		WPFS_Admin::flash( sprintf( __( 'Daily maintenance ran: retention purge executed and %d old log rows pruned.', 'ignizee-form-builder' ), $pruned ) );
	}

	public static function handle_reset() {
		WPFS_Admin::require_cap( self::CAP );
		$all  = WPFS_Settings::all();
		$keep = array_intersect_key( $all, array_flip( array( 'payments' ) ) );
		WPFS_Settings::reset();
		foreach ( $keep as $section => $values ) {
			WPFS_Settings::update_section( $section, $values );
		}
		wpfs_log( 'warning', 'CFG-RESET', 'system', sprintf( 'Global settings reset to defaults by %s', wp_get_current_user()->user_login ) );
		WPFS_Admin::flash( __( 'Settings reset to defaults. Payment keys were kept.', 'ignizee-form-builder' ) );
	}

	public static function handle_reset_roles() {
		WPFS_Admin::require_cap( self::CAP );
		WPFS_Admin::require_cap( 'promote_users' );
		WPFS_Roles::reset();
		WPFS_Admin::flash( __( 'Role capabilities reset: only administrators hold FormForge capabilities now.', 'ignizee-form-builder' ) );
	}

	public static function handle_add_override() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( self::CAP );
		$form_id = isset( $_POST['form_id'] ) ? absint( $_POST['form_id'] ) : 0; // phpcs:ignore
		$role    = isset( $_POST['role'] ) ? sanitize_key( $_POST['role'] ) : ''; // phpcs:ignore
		if ( ! $form_id || ! WPFS_Forms::get( $form_id ) || ! array_key_exists( $role, wp_roles()->roles ) ) {
			WPFS_Admin::flash( __( 'Choose a valid form and role.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		$overrides             = (array) wpfs_setting( 'access.form_overrides', array() );
		$overrides[ $form_id ] = $role;
		WPFS_Settings::set( 'access.form_overrides', $overrides );
		wpfs_log( 'info', 'CAP-OVERRIDE', 'access', sprintf( 'User %s restricted form #%d to role %s', wp_get_current_user()->user_login, $form_id, $role ), array( 'ip' => wpfs_stored_ip() ), $form_id );
		WPFS_Admin::flash( __( 'Form-level override saved.', 'ignizee-form-builder' ) );
	}

	public static function handle_remove_override() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( self::CAP );
		$form_id   = isset( $_REQUEST['form_id'] ) ? absint( $_REQUEST['form_id'] ) : 0; // phpcs:ignore
		$overrides = (array) wpfs_setting( 'access.form_overrides', array() );
		if ( isset( $overrides[ $form_id ] ) ) {
			unset( $overrides[ $form_id ] );
			WPFS_Settings::set( 'access.form_overrides', $overrides );
			wpfs_log( 'info', 'CAP-OVERRIDE', 'access', sprintf( 'User %s removed the role restriction on form #%d', wp_get_current_user()->user_login, $form_id ), array( 'ip' => wpfs_stored_ip() ), $form_id );
		}
		WPFS_Admin::flash( __( 'Form-level override removed.', 'ignizee-form-builder' ) );
	}

	public static function handle_privacy_purge() {
		WPFS_Admin::require_cap( self::CAP );
		WPFS_Admin::require_cap( 'wpfs_delete_entries' );
		if ( (int) wpfs_setting( 'privacy.retention_days', 0 ) <= 0 ) {
			WPFS_Admin::flash( __( 'No retention period is set, so nothing was purged.', 'ignizee-form-builder' ), 'warning' );
			return;
		}
		$n = WPFS_Privacy::run_retention();
		/* translators: %d: entries */
		WPFS_Admin::flash( sprintf( _n( 'Purged %d entry older than the retention period.', 'Purged %d entries older than the retention period.', $n, 'ignizee-form-builder' ), $n ) );
	}

	public static function handle_privacy_scrub() {
		WPFS_Admin::require_cap( self::CAP );
		WPFS_Admin::require_cap( 'wpfs_delete_entries' );
		list( $files, $bytes ) = WPFS_Privacy::scrub_orphans( false );
		if ( $files ) {
			wpfs_log( 'info', 'GDPR-SCRUB', 'privacy', sprintf( 'Orphaned upload scrub removed %d files (%s)', $files, size_format( $bytes ) ), array( 'count' => $files ) );
		}
		/* translators: 1: files, 2: size */
		WPFS_Admin::flash( sprintf( __( 'Removed %1$d orphaned upload files (%2$s).', 'ignizee-form-builder' ), $files, size_format( $bytes ) ? size_format( $bytes ) : '0 B' ) );
	}

	/* ------------------------------------------------------------------
	 * AJAX.
	 * ------------------------------------------------------------------ */

	public static function ajax_test_email() {
		check_ajax_referer( 'wpfs_ajax', 'nonce' );
		WPFS_Admin_Ajax::require_cap( self::CAP );
		$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
		if ( ! is_email( $to ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid recipient address.', 'ignizee-form-builder' ) ) );
		}
		list( $ok, $lines ) = WPFS_Mailer::test( $to );
		wp_send_json_success(
			array(
				'ok'    => (bool) $ok,
				'lines' => array_values( array_map( 'strval', (array) $lines ) ),
			)
		);
	}

	public static function from_domain() {
		$from = (string) wpfs_setting( 'email.from_email', '' );
		return false !== strpos( $from, '@' ) ? strtolower( substr( strrchr( $from, '@' ), 1 ) ) : '';
	}

	public static function ajax_dns_check() {
		check_ajax_referer( 'wpfs_ajax', 'nonce' );
		WPFS_Admin_Ajax::require_cap( self::CAP );
		$domain = self::from_domain();
		if ( ! $domain ) {
			wp_send_json_error( array( 'message' => __( 'Set a valid From email first.', 'ignizee-form-builder' ) ) );
		}
		$result = WPFS_Mailer::dns_check( $domain );
		set_transient( 'wpfs_dns_' . md5( $domain ), array( 'at' => time(), 'result' => $result ), HOUR_IN_SECONDS );
		wp_send_json_success( array( 'domain' => $domain, 'result' => $result ) );
	}
}

WPFS_Admin_Settings::init();
