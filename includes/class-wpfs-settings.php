<?php
/**
 * Global plugin settings stored in a single option (wpfs_settings).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Settings {

	const OPTION = 'wpfs_settings';

	private static $cache = null;

	public static function defaults() {
		return array(
			'general'      => array(
				'css_mode'            => 'full', // full|base|none
				'conditional_enqueue' => true,
				'load_fonts'          => true,
				'minify'              => true,
			),
			'styling'      => WPFS_Styles::defaults(),
			'email'        => array(
				'transport'          => 'wp_mail', // wp_mail|smtp
				'smtp_host'          => '',
				'smtp_port'          => 587,
				'smtp_encryption'    => 'tls', // none|ssl|tls
				'smtp_auth'          => true,
				'smtp_user'          => '',
				'smtp_pass'          => '',
				'from_name'          => get_bloginfo( 'name' ),
				'from_email'         => get_option( 'admin_email' ),
				'reply_to_submitter' => true,
				'return_path'        => true,
				'failover_queue'     => true,
				'retry_scheme'       => '3', // number of attempts
				'audit_log'          => true,
			),
			'spam'         => array(
				'provider'          => 'none', // none|turnstile|recaptcha|hcaptcha|math
				'turnstile_site'    => '',
				'turnstile_secret'  => '',
				'turnstile_theme'   => 'auto',
				'recaptcha_site'    => '',
				'recaptcha_secret'  => '',
				'recaptcha_score'   => 0.5,
				'hcaptcha_site'     => '',
				'hcaptcha_secret'   => '',
				'honeypot'          => true,
				'time_gate'         => true,
				'time_gate_seconds' => 2.5,
				'disposable'        => true,
				'blacklist'         => '',
				'akismet'           => false,
				'rate_limit'        => 5,
				'rate_window'       => 15,
				'lockout_minutes'   => 60,
			),
			'privacy'      => array(
				'ip_mode'          => 'hash', // hash|none|full
				'log_user_agent'   => true,
				'retention_days'   => 0, // 0 = never purge
				'purge_files'      => true,
				'consent_label'    => __( 'I agree to the privacy policy and consent to the processing of my data.', 'ignizee-form-builder' ),
				'privacy_page'     => (int) get_option( 'wp_page_for_privacy_policy' ),
				'wp_eraser'        => true,
				'wp_exporter'      => true,
				'delete_on_uninstall' => false,
			),
			'access'       => array(
				'form_overrides' => array(), // form_id => role slug
			),
			'payments'     => array(
				'mode'               => 'test', // test|live
				'currency'           => 'USD',
				'stripe_test_pk'     => '',
				'stripe_test_sk'     => '',
				'stripe_live_pk'     => '',
				'stripe_live_sk'     => '',
				'stripe_webhook_sec' => '',
				'zoho_dc'                 => 'in', // in|com
				'zoho_test_account'       => '',
				'zoho_test_client_id'     => '',
				'zoho_test_client_secret' => '',
				'zoho_test_refresh_token' => '',
				'zoho_test_webhook_key'   => '',
				'zoho_live_account'       => '',
				'zoho_live_client_id'     => '',
				'zoho_live_client_secret' => '',
				'zoho_live_refresh_token' => '',
				'zoho_live_webhook_key'   => '',
				'offline_enabled'    => false,
				'offline_text'       => '',
			),
			'alerts'       => array(
				'enabled'   => true,
				'email'     => get_option( 'admin_email' ),
				'threshold' => 3,
				'window'    => 15,
			),
			'logs'         => array(
				'retention_days' => 30,
				'verbose'        => false,
			),
		);
	}

	public static function all() {
		if ( null === self::$cache ) {
			$stored      = get_option( self::OPTION, array() );
			self::$cache = self::merge( self::defaults(), is_array( $stored ) ? $stored : array() );
		}
		return self::$cache;
	}

	public static function get( $path, $fallback = null ) {
		$value = self::all();
		foreach ( explode( '.', $path ) as $segment ) {
			if ( ! is_array( $value ) || ! array_key_exists( $segment, $value ) ) {
				return $fallback;
			}
			$value = $value[ $segment ];
		}
		return $value;
	}

	/**
	 * Replace an entire section, e.g. update_section( 'spam', array(...) ).
	 */
	public static function update_section( $section, array $values ) {
		$all             = self::all();
		$all[ $section ] = self::merge( isset( $all[ $section ] ) ? $all[ $section ] : array(), $values );
		update_option( self::OPTION, $all, false );
		self::$cache = null;
	}

	public static function set( $path, $value ) {
		$all  = self::all();
		$ref  = &$all;
		$keys = explode( '.', $path );
		foreach ( $keys as $key ) {
			if ( ! isset( $ref[ $key ] ) || ! is_array( $ref[ $key ] ) ) {
				$ref[ $key ] = isset( $ref[ $key ] ) ? $ref[ $key ] : array();
			}
			$ref = &$ref[ $key ];
		}
		$ref = $value;
		unset( $ref );
		update_option( self::OPTION, $all, false );
		self::$cache = null;
	}

	public static function reset() {
		update_option( self::OPTION, self::defaults(), false );
		self::$cache = null;
	}

	/**
	 * Recursive merge where associative keys from $override win, lists are replaced.
	 */
	private static function merge( array $base, array $override ) {
		foreach ( $override as $key => $value ) {
			if ( is_array( $value ) && isset( $base[ $key ] ) && is_array( $base[ $key ] ) && ! wp_is_numeric_array( $value ) && ! empty( $base[ $key ] ) && ! wp_is_numeric_array( $base[ $key ] ) ) {
				$base[ $key ] = self::merge( $base[ $key ], $value );
			} else {
				$base[ $key ] = $value;
			}
		}
		return $base;
	}
}
