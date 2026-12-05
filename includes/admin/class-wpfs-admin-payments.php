<?php
/**
 * Payments & Gateways screen: gateway settings, Stripe and Zoho Payments credentials, connection tests.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Admin_Payments {

	const CAP = 'wpfs_manage_payments';

	/**
	 * Secret/credential keys: only overwritten when a new non-empty value is posted.
	 */
	const KEY_FIELDS = array(
		'stripe_test_pk', 'stripe_test_sk', 'stripe_live_pk', 'stripe_live_sk', 'stripe_webhook_sec',
		'zoho_test_account', 'zoho_test_client_id', 'zoho_test_client_secret', 'zoho_test_refresh_token', 'zoho_test_webhook_key',
		'zoho_live_account', 'zoho_live_client_id', 'zoho_live_client_secret', 'zoho_live_refresh_token', 'zoho_live_webhook_key',
	);

	public static function init() {
		add_action( 'wpfs_admin_action_save_payments', array( __CLASS__, 'save' ) );
		add_action( 'wpfs_admin_action_test_stripe', array( __CLASS__, 'test' ) );
		add_action( 'wpfs_admin_action_test_zoho', array( __CLASS__, 'test_zoho' ) );
	}

	/**
	 * Basic format check per credential: regex => what it should look like.
	 */
	private static function rules() {
		$rules = array(
			'stripe_test_pk'     => array( '/^pk_test_/', 'pk_test_…' ),
			'stripe_test_sk'     => array( '/^(sk|rk)_test_/', 'sk_test_… / rk_test_…' ),
			'stripe_live_pk'     => array( '/^pk_live_/', 'pk_live_…' ),
			'stripe_live_sk'     => array( '/^(sk|rk)_live_/', 'sk_live_… / rk_live_…' ),
			'stripe_webhook_sec' => array( '/^whsec_/', 'whsec_…' ),
		);
		foreach ( array( 'test', 'live' ) as $mode ) {
			$rules[ 'zoho_' . $mode . '_account' ]       = array( '/^\d{4,20}$/', __( 'a numeric account ID', 'ignizee-form-builder' ) );
			$rules[ 'zoho_' . $mode . '_client_id' ]     = array( '/^1000\.[A-Za-z0-9]+$/', '1000.…' );
			$rules[ 'zoho_' . $mode . '_client_secret' ] = array( '/^[A-Za-z0-9]{10,}$/', __( 'the client secret from the Zoho API Console', 'ignizee-form-builder' ) );
			$rules[ 'zoho_' . $mode . '_refresh_token' ] = array( '/^1000\.[A-Za-z0-9.]+$/', '1000.….…' );
			$rules[ 'zoho_' . $mode . '_webhook_key' ]   = array( '/^\S{8,}$/', __( 'the webhook signing key', 'ignizee-form-builder' ) );
		}
		return $rules;
	}

	/**
	 * POST: save any payment settings present in the request (the page posts several partial forms).
	 */
	public static function save() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( self::CAP );
		// phpcs:disable WordPress.Security.NonceVerification -- verified by router.
		$current = (array) wpfs_setting( 'payments', array() );
		$values  = array();
		$errors  = array();

		if ( isset( $_POST['mode'] ) ) {
			$values['mode'] = 'live' === $_POST['mode'] ? 'live' : 'test';
		}
		if ( isset( $_POST['currency'] ) ) {
			$cur = strtoupper( sanitize_key( $_POST['currency'] ) );
			if ( array_key_exists( $cur, WPFS_Payments::currencies() ) ) {
				$values['currency'] = $cur;
			}
		}
		if ( isset( $_POST['zoho_dc'] ) ) {
			$dc = sanitize_key( $_POST['zoho_dc'] );
			if ( array_key_exists( $dc, WPFS_Payments::ZOHO_DCS ) ) {
				$values['zoho_dc'] = $dc;
			}
		}
		if ( isset( $_POST['offline_enabled'] ) ) {
			$values['offline_enabled'] = ! empty( $_POST['offline_enabled'] );
		}
		if ( isset( $_POST['offline_text'] ) ) {
			$values['offline_text'] = sanitize_textarea_field( wp_unslash( $_POST['offline_text'] ) );
		}

		$rules    = self::rules();
		$remove   = isset( $_POST['remove_keys'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['remove_keys'] ) ) : array();
		foreach ( self::KEY_FIELDS as $key ) {
			if ( in_array( $key, $remove, true ) ) {
				$values[ $key ] = '';
				continue;
			}
			$new = isset( $_POST[ $key ] ) ? trim( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ) : '';
			if ( '' === $new ) {
				continue;
			}
			if ( ! preg_match( $rules[ $key ][0], $new ) ) {
				/* translators: 1: field, 2: expected format */
				$errors[] = sprintf( __( '%1$s should be %2$s — not saved.', 'ignizee-form-builder' ), $key, $rules[ $key ][1] );
				continue;
			}
			$values[ $key ] = $new;
		}
		// phpcs:enable

		if ( $values ) {
			WPFS_Settings::update_section( 'payments', $values );
		}
		if ( isset( $values['mode'] ) && $values['mode'] !== $current['mode'] ) {
			wpfs_log( 'warning', 'PAY-MODE', 'payment', sprintf( 'Payment environment switched to %s mode by %s', $values['mode'], wp_get_current_user()->user_login ), array( 'event' => 'mode.changed' ) );
		}
		if ( $errors ) {
			WPFS_Admin::flash( implode( '<br>', array_map( 'esc_html', $errors ) ), 'error' );
			return;
		}
		WPFS_Admin::flash( __( 'Payment settings saved.', 'ignizee-form-builder' ) );
	}

	public static function test() {
		WPFS_Admin::require_cap( self::CAP );
		$result = WPFS_Payments::test_connection();
		$mode   = wpfs_setting( 'payments.mode', 'test' );
		if ( is_wp_error( $result ) ) {
			/* translators: 1: mode, 2: error */
			WPFS_Admin::flash( sprintf( __( 'Stripe (%1$s mode) test failed: %2$s', 'ignizee-form-builder' ), esc_html( $mode ), esc_html( $result->get_error_message() ) ), 'error' );
			return;
		}
		/* translators: %s: mode */
		WPFS_Admin::flash( sprintf( __( 'Stripe connection OK — %s mode secret key is valid.', 'ignizee-form-builder' ), esc_html( $mode ) ) );
	}

	public static function test_zoho() {
		WPFS_Admin::require_cap( self::CAP );
		$result = WPFS_Payments::test_connection( 'zoho' );
		$mode   = wpfs_setting( 'payments.mode', 'test' );
		if ( is_wp_error( $result ) ) {
			/* translators: 1: mode, 2: error */
			WPFS_Admin::flash( sprintf( __( 'Zoho Payments (%1$s mode) test failed: %2$s', 'ignizee-form-builder' ), esc_html( $mode ), esc_html( $result->get_error_message() ) ), 'error' );
			return;
		}
		/* translators: %s: mode */
		WPFS_Admin::flash( sprintf( __( 'Zoho Payments connection OK — %s mode OAuth credentials are valid.', 'ignizee-form-builder' ), esc_html( $mode ) ) );
	}

	/**
	 * Format an amount in the store currency.
	 */
	public static function money( $amount, $currency = '' ) {
		$currency = $currency ? strtoupper( $currency ) : wpfs_setting( 'payments.currency', 'USD' );
		$decimals = in_array( $currency, WPFS_Payments::ZERO_DECIMAL, true ) ? 0 : 2;
		return number_format_i18n( (float) $amount, $decimals ) . ' ' . $currency;
	}
}

WPFS_Admin_Payments::init();
