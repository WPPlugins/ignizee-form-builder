<?php
/**
 * Payment gateways: Stripe Checkout and Zoho Payments payment links, each with a
 * server-side return confirmation and a signed webhook endpoint.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Payments {

	const ZERO_DECIMAL = array( 'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF' );

	const GATEWAYS = array( 'stripe', 'zoho' );

	/**
	 * Zoho data centers that offer Zoho Payments.
	 */
	const ZOHO_DCS = array(
		'in'  => 'India (zoho.in)',
		'com' => 'United States (zoho.com)',
	);

	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_return' ) );
	}

	public static function currencies() {
		return array(
			'USD' => 'USD ($) — US Dollar',
			'EUR' => 'EUR (€) — Euro',
			'GBP' => 'GBP (£) — British Pound',
			'INR' => 'INR (₹) — Indian Rupee',
			'AUD' => 'AUD ($) — Australian Dollar',
			'CAD' => 'CAD ($) — Canadian Dollar',
			'SGD' => 'SGD ($) — Singapore Dollar',
			'AED' => 'AED — UAE Dirham',
			'JPY' => 'JPY (¥) — Japanese Yen',
			'CHF' => 'CHF — Swiss Franc',
			'SEK' => 'SEK — Swedish Krona',
			'NZD' => 'NZD ($) — New Zealand Dollar',
		);
	}

	public static function webhook_url() {
		return rest_url( 'wpfs/v1/stripe-webhook' );
	}

	public static function zoho_webhook_url() {
		return rest_url( 'wpfs/v1/zoho-webhook' );
	}

	public static function secret_key() {
		$mode = wpfs_setting( 'payments.mode', 'test' );
		return wpfs_setting( 'payments.stripe_' . $mode . '_sk', '' );
	}

	/**
	 * Gateway a form charges through (stripe|zoho).
	 */
	public static function gateway( $form ) {
		$gateway = isset( $form->settings['payment']['gateway'] ) ? $form->settings['payment']['gateway'] : 'stripe';
		return in_array( $gateway, self::GATEWAYS, true ) ? $gateway : 'stripe';
	}

	public static function gateway_label( $gateway ) {
		return 'zoho' === $gateway ? __( 'Zoho Payments', 'ignizee-form-builder' ) : __( 'Stripe', 'ignizee-form-builder' );
	}

	/**
	 * Whether a gateway has credentials for the current mode.
	 */
	public static function is_configured( $gateway = 'stripe' ) {
		if ( 'zoho' === $gateway ) {
			$k = self::zoho_keys();
			return '' !== $k['account'] && '' !== $k['client_id'] && '' !== $k['client_secret'] && '' !== $k['refresh_token'];
		}
		return '' !== (string) self::secret_key();
	}

	/**
	 * Amount to charge for a submission, in major units. 0 when nothing to charge.
	 */
	public static function amount_for( $form, array $data ) {
		$p = $form->settings['payment'];
		// A payment block in the form takes precedence.
		foreach ( (array) $form->fields as $field ) {
			if ( 'payment' === $field['type'] ) {
				if ( 'user' === $field['amount_mode'] ) {
					return isset( $data[ $field['id'] ] ) ? max( 0, (float) $data[ $field['id'] ]['value'] ) : 0;
				}
				return (float) $field['amount'];
			}
		}
		if ( 'fixed' === $p['amount_type'] ) {
			return (float) $p['fixed_amount'];
		}
		if ( $p['amount_field'] && isset( $data[ $p['amount_field'] ] ) ) {
			$value = WPFS_Entries::display_value( $data[ $p['amount_field'] ] );
			// Allow option values like "$5,000" or "5000".
			$number = preg_replace( '/[^0-9.]/', '', $value );
			return (float) $number;
		}
		return 0;
	}

	private static function minor_units( $amount, $currency ) {
		return in_array( strtoupper( $currency ), self::ZERO_DECIMAL, true ) ? (int) round( $amount ) : (int) round( $amount * 100 );
	}

	private static function stripe( $method, $path, $body = array() ) {
		$res = wp_remote_request(
			'https://api.stripe.com/v1/' . ltrim( $path, '/' ),
			array(
				'method'  => $method,
				'timeout' => 20,
				'headers' => array(
					'Authorization'  => 'Bearer ' . self::secret_key(),
					'Stripe-Version' => '2024-06-20',
				),
				'body'    => $body,
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( $code >= 300 ) {
			return new WP_Error( 'wpfs_stripe_' . $code, isset( $json['error']['message'] ) ? $json['error']['message'] : 'Stripe HTTP ' . $code );
		}
		return $json;
	}

	/**
	 * Create a Checkout Session and return its URL (or WP_Error).
	 */
	public static function create_checkout( $form, $entry_id, array $data, $return_url ) {
		if ( 'zoho' === self::gateway( $form ) ) {
			return self::create_zoho_link( $form, $entry_id, $data, $return_url );
		}
		$p        = $form->settings['payment'];
		$currency = strtolower( wpfs_setting( 'payments.currency', 'USD' ) );
		$amount   = self::amount_for( $form, $data );
		if ( $amount <= 0 ) {
			return new WP_Error( 'wpfs_amount', __( 'Payment amount is missing or invalid.', 'ignizee-form-builder' ) );
		}
		$email = self::customer_email( $form, $data );
		$body  = array(
			'mode'                                           => $p['recurring'] ? 'subscription' : 'payment',
			'line_items[0][quantity]'                        => 1,
			'line_items[0][price_data][currency]'            => $currency,
			'line_items[0][price_data][unit_amount]'         => self::minor_units( $amount, $currency ),
			'line_items[0][price_data][product_data][name]'  => $p['description'] ? $p['description'] : $form->title,
			'success_url'                                    => add_query_arg( array( 'wpfs_stripe' => 'success', 'wpfs_entry' => $entry_id, '_wpfs_rn' => wp_create_nonce( 'wpfs_return_' . $entry_id ) ), $return_url ) . '&session_id={CHECKOUT_SESSION_ID}',
			'cancel_url'                                     => add_query_arg( array( 'wpfs_stripe' => 'cancel', 'wpfs_entry' => $entry_id, '_wpfs_rn' => wp_create_nonce( 'wpfs_return_' . $entry_id ) ), $return_url ),
			'metadata[entry_id]'                             => $entry_id,
			'metadata[form_id]'                              => $form->id,
			'client_reference_id'                            => 'wpfs_' . $entry_id,
		);
		if ( is_email( $email ) ) {
			$body['customer_email'] = $email;
		}
		if ( $p['recurring'] ) {
			$body['line_items[0][price_data][recurring][interval]'] = $p['interval'];
			if ( $p['trial_days'] > 0 ) {
				$body['subscription_data[trial_period_days]'] = (int) $p['trial_days'];
			}
			$body['subscription_data[metadata][entry_id]'] = $entry_id;
		} else {
			$body['payment_intent_data[metadata][entry_id]'] = $entry_id;
		}
		$body    = apply_filters( 'wpfs_stripe_checkout_args', $body, $form, $entry_id );
		$session = self::stripe( 'POST', 'checkout/sessions', $body );

		WPFS_Entries::update( $entry_id, array( 'payment_status' => 'pending', 'payment_amount' => $amount ) );
		if ( is_wp_error( $session ) ) {
			WPFS_Entries::update( $entry_id, array( 'payment_status' => 'failed' ) );
			wpfs_log( 'error', 'PAY-' . str_replace( 'wpfs_stripe_', '', $session->get_error_code() ), 'payment', 'Stripe checkout session failed: ' . $session->get_error_message(), array( 'entry_id' => $entry_id, 'amount' => $amount, 'currency' => $currency ), $form->id );
			return $session;
		}
		WPFS_Entries::merge_meta( $entry_id, array( 'stripe_session' => $session['id'], 'gateway' => 'stripe', 'currency' => strtoupper( $currency ), 'mode' => wpfs_setting( 'payments.mode' ) ) );
		wpfs_log( 'info', 'PAY-201', 'payment', sprintf( 'Checkout session created for entry #%d (%s %s)', $entry_id, number_format( $amount, 2 ), strtoupper( $currency ) ), array( 'entry_id' => $entry_id, 'session' => $session['id'], 'event' => 'checkout.session.created' ), $form->id );
		return $session['url'];
	}

	/**
	 * Submitter email for the gateway: the mapped field, else the form's first email field.
	 */
	private static function customer_email( $form, array $data ) {
		$p = $form->settings['payment'];
		if ( $p['email_field'] && isset( $data[ $p['email_field'] ] ) ) {
			return WPFS_Entries::display_value( $data[ $p['email_field'] ] );
		}
		$fid = WPFS_Forms::first_field_of_type( $form, 'email' );
		return $fid && isset( $data[ $fid ] ) ? WPFS_Entries::display_value( $data[ $fid ] ) : '';
	}

	/**
	 * Customer came back from Stripe: confirm the session server-side (works even without webhooks).
	 */
	public static function handle_return() {
		// The return URL we gave the gateway carries a nonce bound to the entry.
		if ( ! isset( $_GET['_wpfs_rn'], $_GET['wpfs_entry'] ) ) {
			return;
		}
		$entry_id = absint( wp_unslash( $_GET['wpfs_entry'] ) );
		$rn       = sanitize_text_field( wp_unslash( $_GET['_wpfs_rn'] ) );
		if ( ! $entry_id || ! wp_verify_nonce( $rn, 'wpfs_return_' . $entry_id ) ) {
			return;
		}
		if ( ! empty( $_GET['wpfs_zoho'] ) ) {
			self::handle_zoho_return( $entry_id );
			return;
		}
		$result = isset( $_GET['wpfs_stripe'] ) ? sanitize_key( wp_unslash( $_GET['wpfs_stripe'] ) ) : '';
		if ( ! $result ) {
			return;
		}
		$entry = WPFS_Entries::get( $entry_id );
		if ( ! $entry ) {
			return;
		}
		$form       = WPFS_Forms::get( $entry->form_id );
		$session_id = isset( $_GET['session_id'] ) ? sanitize_text_field( wp_unslash( $_GET['session_id'] ) ) : '';
		if ( 'success' === $result && '' !== $session_id && isset( $entry->meta['stripe_session'] ) && hash_equals( $entry->meta['stripe_session'], $session_id ) ) {
			if ( 'paid' !== $entry->payment_status ) {
				$session = self::stripe( 'GET', 'checkout/sessions/' . rawurlencode( $entry->meta['stripe_session'] ) );
				if ( ! is_wp_error( $session ) && in_array( $session['payment_status'], array( 'paid', 'no_payment_required' ), true ) ) {
					self::mark_paid( $entry->id, $entry->form_id, $session, 'checkout.session.completed (return)' );
				}
			}
			$message = $form ? $form->settings['success_message'] : __( 'Payment received. Thank you!', 'ignizee-form-builder' );
			self::flash_redirect( $entry->form_id, true, $message );
		}
		if ( 'cancel' === $result ) {
			if ( 'paid' !== $entry->payment_status ) {
				WPFS_Entries::update( $entry->id, array( 'payment_status' => 'cancelled' ) );
				wpfs_log( 'warning', 'PAY-CANCEL', 'payment', sprintf( 'Customer cancelled checkout for entry #%d', $entry->id ), array( 'entry_id' => $entry->id, 'event' => 'checkout.cancelled' ), $entry->form_id );
			}
			self::flash_redirect( $entry->form_id, false, __( 'Payment was cancelled. Your submission was saved but is unpaid.', 'ignizee-form-builder' ) );
		}
	}

	private static function flash_redirect( $form_id, $success, $message ) {
		$key = strtolower( wp_generate_password( 12, false ) );
		set_transient( 'wpfs_flash_' . $key, array( 'success' => $success, 'message' => $message ), 10 * MINUTE_IN_SECONDS );
		$url = remove_query_arg( array( 'wpfs_stripe', 'wpfs_zoho', 'wpfs_entry', '_wpfs_rn', 'session_id', 'payment_link_id', 'payment_id', 'amount', 'status', 'payment_link_reference', 'signature' ) );
		wp_safe_redirect( wpfs_flash_url( $url, $form_id, $key ) );
		exit;
	}

	private static function mark_paid( $entry_id, $form_id, $object, $event ) {
		$amount = isset( $object['amount_total'] ) ? $object['amount_total'] : 0;
		$cur    = isset( $object['currency'] ) ? strtoupper( $object['currency'] ) : wpfs_setting( 'payments.currency' );
		$major  = in_array( $cur, self::ZERO_DECIMAL, true ) ? $amount : $amount / 100;
		$meta   = array(
			'payment_intent' => isset( $object['payment_intent'] ) ? $object['payment_intent'] : '',
			'subscription'   => isset( $object['subscription'] ) ? $object['subscription'] : '',
		);
		self::complete( $entry_id, $form_id, $major, $cur, $meta, $event, $object );
	}

	/**
	 * Record a confirmed payment (any gateway). $object is the gateway's raw session/link data.
	 */
	private static function complete( $entry_id, $form_id, $major, $cur, array $meta, $event, $object ) {
		WPFS_Entries::update( $entry_id, array( 'payment_status' => 'paid', 'payment_amount' => $major ) );
		WPFS_Entries::merge_meta( $entry_id, array_merge( $meta, array( 'paid_at' => gmdate( 'c' ) ) ) );
		wpfs_log( 'success', 'PAY-200', 'payment', sprintf( 'Payment received for entry #%d: %s %s', $entry_id, number_format( (float) $major, 2 ), $cur ), array( 'entry_id' => $entry_id, 'event' => $event, 'amount' => $major, 'currency' => $cur ), $form_id );
		do_action( 'wpfs_payment_completed', $entry_id, $form_id, $object );
	}

	public static function routes() {
		register_rest_route(
			'wpfs/v1',
			'/stripe-webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'webhook' ),
				'permission_callback' => '__return_true', // Authenticated by Stripe signature below.
			)
		);
		register_rest_route(
			'wpfs/v1',
			'/zoho-webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'zoho_webhook' ),
				'permission_callback' => '__return_true', // Authenticated by Zoho signature in zoho_webhook().
			)
		);
	}

	public static function webhook( WP_REST_Request $request ) {
		$payload = $request->get_body();
		$secret  = wpfs_setting( 'payments.stripe_webhook_sec' );
		$header  = (string) $request->get_header( 'stripe_signature' );
		if ( ! $secret || ! self::verify_signature( $payload, $header, $secret ) ) {
			wpfs_log( 'error', 'PAY-401', 'payment', 'Stripe webhook signature verification failed', array( 'event' => 'signature_invalid' ) );
			return new WP_REST_Response( array( 'error' => 'invalid signature' ), 400 );
		}
		$event = json_decode( $payload, true );
		$obj   = isset( $event['data']['object'] ) ? $event['data']['object'] : array();
		$entry = isset( $obj['metadata']['entry_id'] ) ? (int) $obj['metadata']['entry_id'] : 0;
		$type  = isset( $event['type'] ) ? $event['type'] : '';
		$form  = 0;
		if ( $entry ) {
			$e    = WPFS_Entries::get( $entry );
			$form = $e ? $e->form_id : 0;
		}

		switch ( $type ) {
			case 'checkout.session.completed':
			case 'checkout.session.async_payment_succeeded':
				if ( $entry && in_array( isset( $obj['payment_status'] ) ? $obj['payment_status'] : '', array( 'paid', 'no_payment_required' ), true ) ) {
					self::mark_paid( $entry, $form, $obj, $type );
				}
				break;
			case 'checkout.session.expired':
			case 'checkout.session.async_payment_failed':
			case 'payment_intent.payment_failed':
				if ( $entry ) {
					WPFS_Entries::update( $entry, array( 'payment_status' => 'failed' ) );
				}
				wpfs_log( 'warning', 'PAY-402', 'payment', sprintf( 'Stripe event %s for entry #%d', $type, $entry ), array( 'entry_id' => $entry, 'event' => $type ), $form );
				break;
			case 'invoice.payment_failed':
				wpfs_log( 'error', 'PAY-402', 'payment', 'Subscription invoice payment failed: ' . ( isset( $obj['customer_email'] ) ? $obj['customer_email'] : '' ), array( 'event' => $type, 'amount' => isset( $obj['amount_due'] ) ? $obj['amount_due'] / 100 : 0 ), $form );
				break;
			default:
				wpfs_log( 'info', 'PAY-200', 'payment', 'Stripe event received: ' . $type, array( 'entry_id' => $entry, 'event' => $type ), $form );
		}
		return new WP_REST_Response( array( 'received' => true ), 200 );
	}

	private static function verify_signature( $payload, $header, $secret ) {
		$parts = array();
		foreach ( explode( ',', $header ) as $kv ) {
			$pair = explode( '=', trim( $kv ), 2 );
			if ( 2 === count( $pair ) ) {
				$parts[ $pair[0] ][] = $pair[1];
			}
		}
		if ( empty( $parts['t'][0] ) || empty( $parts['v1'] ) ) {
			return false;
		}
		$ts = (int) $parts['t'][0];
		if ( abs( time() - $ts ) > 300 ) {
			return false;
		}
		$expected = hash_hmac( 'sha256', $ts . '.' . $payload, $secret );
		foreach ( $parts['v1'] as $sig ) {
			if ( hash_equals( $expected, $sig ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Verify keys: Stripe by fetching the account balance, Zoho by refreshing an OAuth token.
	 */
	public static function test_connection( $gateway = 'stripe' ) {
		if ( ! self::is_configured( $gateway ) ) {
			return 'zoho' === $gateway
				? new WP_Error( 'wpfs_zoho', __( 'Account ID, client ID, client secret and refresh token are required for the current mode.', 'ignizee-form-builder' ) )
				: new WP_Error( 'wpfs_stripe', __( 'No secret key configured for the current mode.', 'ignizee-form-builder' ) );
		}
		if ( 'zoho' === $gateway ) {
			$token = self::zoho_token( self::zoho_keys(), true );
			return is_wp_error( $token ) ? $token : true;
		}
		$res = self::stripe( 'GET', 'balance' );
		return is_wp_error( $res ) ? $res : true;
	}

	/* ------------------------------------------------------------------
	 * Zoho Payments (payment links).
	 * ------------------------------------------------------------------ */

	/**
	 * Zoho credentials for a mode (defaults to the current mode). Sandbox and live
	 * are separate Zoho Payments accounts with their own OAuth clients.
	 */
	public static function zoho_keys( $mode = null ) {
		$mode = $mode ? $mode : wpfs_setting( 'payments.mode', 'test' );
		$mode = 'live' === $mode ? 'live' : 'test';
		$p    = (array) wpfs_setting( 'payments', array() );
		$get  = function ( $key ) use ( $p, $mode ) {
			return isset( $p[ 'zoho_' . $mode . '_' . $key ] ) ? trim( (string) $p[ 'zoho_' . $mode . '_' . $key ] ) : '';
		};
		return array(
			'mode'          => $mode,
			'dc'            => isset( $p['zoho_dc'] ) && array_key_exists( $p['zoho_dc'], self::ZOHO_DCS ) ? $p['zoho_dc'] : 'in',
			'account'       => $get( 'account' ),
			'client_id'     => $get( 'client_id' ),
			'client_secret' => $get( 'client_secret' ),
			'refresh_token' => $get( 'refresh_token' ),
			'webhook_key'   => $get( 'webhook_key' ),
		);
	}

	/**
	 * Zoho Payments API root: payments.zoho.{dc} for live, paymentssandbox.zoho.{dc} for sandbox.
	 */
	private static function zoho_api_base( array $k ) {
		return 'https://' . ( 'live' === $k['mode'] ? 'payments' : 'paymentssandbox' ) . '.zoho.' . $k['dc'] . '/api/v1/';
	}

	private static function zoho_token_key( array $k ) {
		return 'wpfs_zoho_token_' . md5( $k['mode'] . '|' . $k['client_id'] . '|' . $k['refresh_token'] );
	}

	/**
	 * Exchange the refresh token for an access token (valid ~1 hour) and cache it.
	 *
	 * @return string|WP_Error
	 */
	public static function zoho_token( array $k, $force = false ) {
		$cache = self::zoho_token_key( $k );
		if ( ! $force ) {
			$token = get_transient( $cache );
			if ( $token ) {
				return $token;
			}
		}
		$res = wp_remote_post(
			'https://accounts.zoho.' . $k['dc'] . '/oauth/v2/token',
			array(
				'timeout' => 15,
				'body'    => array(
					'refresh_token' => $k['refresh_token'],
					'client_id'     => $k['client_id'],
					'client_secret' => $k['client_secret'],
					'grant_type'    => 'refresh_token',
				),
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $json['access_token'] ) ) {
			$reason = isset( $json['error'] ) ? $json['error'] : 'HTTP ' . wp_remote_retrieve_response_code( $res );
			/* translators: %s: Zoho error code */
			return new WP_Error( 'wpfs_zoho_auth', sprintf( __( 'Zoho rejected the OAuth credentials (%s). Check the data center, client ID, client secret and refresh token.', 'ignizee-form-builder' ), $reason ) );
		}
		$ttl = isset( $json['expires_in'] ) ? (int) $json['expires_in'] : HOUR_IN_SECONDS;
		set_transient( $cache, $json['access_token'], max( MINUTE_IN_SECONDS, $ttl - 2 * MINUTE_IN_SECONDS ) );
		return $json['access_token'];
	}

	/**
	 * Call the Zoho Payments API.
	 *
	 * @return array|WP_Error Decoded response.
	 */
	private static function zoho( $method, $path, $body = null, $mode = null ) {
		$k     = self::zoho_keys( $mode );
		$token = self::zoho_token( $k );
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$args = array(
			'method'  => $method,
			'timeout' => 20,
			'headers' => array( 'Authorization' => 'Zoho-oauthtoken ' . $token ),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}
		$res = wp_remote_request( add_query_arg( 'account_id', rawurlencode( $k['account'] ), self::zoho_api_base( $k ) . ltrim( $path, '/' ) ), $args );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code >= 300 || ! is_array( $json ) || ( isset( $json['code'] ) && 0 !== (int) $json['code'] ) ) {
			if ( 401 === $code ) {
				delete_transient( self::zoho_token_key( $k ) ); // Revoked or expired early: refresh next time.
			}
			return new WP_Error( 'wpfs_zoho_' . $code, is_array( $json ) && isset( $json['message'] ) ? $json['message'] : 'Zoho Payments HTTP ' . $code );
		}
		return $json;
	}

	/**
	 * Create a Zoho Payments payment link for the entry and return its URL (or WP_Error).
	 * Payment links are one-time; recurring billing is Stripe-only.
	 */
	private static function create_zoho_link( $form, $entry_id, array $data, $return_url ) {
		$p        = $form->settings['payment'];
		$currency = strtoupper( wpfs_setting( 'payments.currency', 'USD' ) );
		$amount   = self::amount_for( $form, $data );
		if ( $amount <= 0 ) {
			return new WP_Error( 'wpfs_amount', __( 'Payment amount is missing or invalid.', 'ignizee-form-builder' ) );
		}
		$desc  = $p['description'] ? $p['description'] : $form->title;
		$email = self::customer_email( $form, $data );
		$body  = array(
			'amount'          => round( $amount, in_array( $currency, self::ZERO_DECIMAL, true ) ? 0 : 2 ),
			'currency'        => $currency,
			'description'     => function_exists( 'mb_substr' ) ? mb_substr( $desc, 0, 500 ) : substr( $desc, 0, 500 ),
			'reference_id'    => 'WPFS' . (int) $entry_id,
			'return_url'      => add_query_arg( array( 'wpfs_zoho' => 'return', 'wpfs_entry' => $entry_id, '_wpfs_rn' => wp_create_nonce( 'wpfs_return_' . $entry_id ) ), $return_url ),
			'notify_customer' => array( 'email' => false, 'sms' => false ),
			'meta_data'       => array(
				array( 'key' => 'form_id', 'value' => (string) $form->id ),
				array( 'key' => 'entry_id', 'value' => (string) $entry_id ),
			),
		);
		if ( is_email( $email ) ) {
			$body['email'] = $email;
		}
		$body = apply_filters( 'wpfs_zoho_payment_link_args', $body, $form, $entry_id );
		$res  = self::zoho( 'POST', 'paymentlinks', $body );
		$mode = wpfs_setting( 'payments.mode', 'test' );

		WPFS_Entries::update( $entry_id, array( 'payment_status' => 'pending', 'payment_amount' => $amount ) );
		if ( is_wp_error( $res ) || empty( $res['payment_links']['url'] ) || empty( $res['payment_links']['payment_link_id'] ) ) {
			$error = is_wp_error( $res ) ? $res : new WP_Error( 'wpfs_zoho', 'Zoho Payments returned no payment link URL.' );
			WPFS_Entries::update( $entry_id, array( 'payment_status' => 'failed' ) );
			wpfs_log( 'error', 'PAY-ZOHO', 'payment', 'Zoho payment link failed: ' . $error->get_error_message(), array( 'entry_id' => $entry_id, 'amount' => $amount, 'currency' => $currency, 'event' => 'payment_link.create_failed' ), $form->id );
			return $error;
		}
		$link = $res['payment_links'];
		WPFS_Entries::merge_meta( $entry_id, array( 'zoho_link' => (string) $link['payment_link_id'], 'gateway' => 'zoho', 'currency' => $currency, 'mode' => $mode ) );
		wpfs_log( 'info', 'PAY-201', 'payment', sprintf( 'Zoho payment link created for entry #%d (%s %s)', $entry_id, number_format( $amount, 2 ), $currency ), array( 'entry_id' => $entry_id, 'link' => $link['payment_link_id'], 'event' => 'payment_link.created', 'amount' => $amount, 'currency' => $currency ), $form->id );
		return $link['url'];
	}

	/**
	 * Fetch the entry's payment link from Zoho and apply its status. Idempotent.
	 *
	 * @return string Link status (active|paid|expired|canceled) or '' on error.
	 */
	private static function sync_zoho( $entry, $event ) {
		if ( empty( $entry->meta['zoho_link'] ) ) {
			return '';
		}
		$mode = isset( $entry->meta['mode'] ) ? $entry->meta['mode'] : null;
		$res  = self::zoho( 'GET', 'paymentlinks/' . rawurlencode( $entry->meta['zoho_link'] ), null, $mode );
		if ( is_wp_error( $res ) || empty( $res['payment_links'] ) ) {
			wpfs_log( 'warning', 'PAY-ZOHO', 'payment', sprintf( 'Could not confirm Zoho payment link for entry #%d: %s', $entry->id, is_wp_error( $res ) ? $res->get_error_message() : 'empty response' ), array( 'entry_id' => $entry->id, 'event' => $event ), $entry->form_id );
			return '';
		}
		$link = $res['payment_links'];
		if ( isset( $link['reference_id'] ) && 'WPFS' . $entry->id !== (string) $link['reference_id'] ) {
			return '';
		}
		$status = isset( $link['status'] ) ? (string) $link['status'] : '';
		if ( 'paid' === $status && 'paid' !== $entry->payment_status ) {
			$payment = ! empty( $link['payments'] ) ? end( $link['payments'] ) : array();
			$cur     = isset( $link['currency'] ) ? strtoupper( $link['currency'] ) : wpfs_setting( 'payments.currency' );
			$paid    = isset( $link['amount_paid'] ) ? (float) $link['amount_paid'] : (float) $entry->payment_amount;
			$meta    = array(
				'zoho_payment' => isset( $payment['payment_id'] ) ? (string) $payment['payment_id'] : '',
				'zoho_method'  => isset( $payment['type'] ) ? (string) $payment['type'] : '',
			);
			self::complete( $entry->id, $entry->form_id, $paid, $cur, $meta, $event, $link );
		} elseif ( in_array( $status, array( 'expired', 'canceled', 'cancelled' ), true ) && 'paid' !== $entry->payment_status ) {
			WPFS_Entries::update( $entry->id, array( 'payment_status' => 'expired' === $status ? 'failed' : 'cancelled' ) );
			wpfs_log( 'warning', 'PAY-402', 'payment', sprintf( 'Zoho payment link %s for entry #%d', $status, $entry->id ), array( 'entry_id' => $entry->id, 'event' => $event ), $entry->form_id );
		}
		return $status;
	}

	/**
	 * Customer came back from a Zoho payment link (Zoho only redirects after a successful payment).
	 */
	private static function handle_zoho_return( $entry_id ) {
		$entry = WPFS_Entries::get( (int) $entry_id );
		if ( ! $entry || empty( $entry->meta['zoho_link'] ) ) {
			return;
		}
		// Called by handle_return() only after its nonce check.
		$link_id = isset( $_GET['payment_link_id'] ) ? sanitize_text_field( wp_unslash( $_GET['payment_link_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' !== $link_id && ! hash_equals( (string) $entry->meta['zoho_link'], $link_id ) ) {
			return;
		}
		$status = 'paid' === $entry->payment_status ? 'paid' : self::sync_zoho( $entry, 'payment_link.paid (return)' );
		$form   = WPFS_Forms::get( $entry->form_id );
		if ( 'paid' === $status ) {
			self::flash_redirect( $entry->form_id, true, $form ? $form->settings['success_message'] : __( 'Payment received. Thank you!', 'ignizee-form-builder' ) );
		}
		self::flash_redirect( $entry->form_id, false, __( 'Your submission was saved, but we have not received payment confirmation yet. If you completed the payment, it will be confirmed shortly.', 'ignizee-form-builder' ) );
	}

	/**
	 * Zoho Payments webhook: verify the signature, then re-read the link from the API.
	 */
	public static function zoho_webhook( WP_REST_Request $request ) {
		$payload = $request->get_body();
		$event   = json_decode( $payload, true );
		if ( ! is_array( $event ) ) {
			return new WP_REST_Response( array( 'error' => 'invalid payload' ), 400 );
		}
		$k      = self::zoho_keys( ! empty( $event['live_mode'] ) ? 'live' : 'test' );
		$header = (string) $request->get_header( 'x_zoho_webhook_signature' );
		if ( '' === $k['webhook_key'] || ! self::verify_zoho_signature( $payload, $header, $k['webhook_key'] ) ) {
			wpfs_log( 'error', 'PAY-401', 'payment', 'Zoho Payments webhook signature verification failed', array( 'event' => 'signature_invalid' ) );
			return new WP_REST_Response( array( 'error' => 'invalid signature' ), 400 );
		}
		$type = isset( $event['event_type'] ) ? (string) $event['event_type'] : '';
		$link = isset( $event['event_object']['payment_links'] ) ? (array) $event['event_object']['payment_links'] : array();
		$ref  = isset( $link['reference_id'] ) ? (string) $link['reference_id'] : '';
		$id   = preg_match( '/^WPFS(\d+)$/', $ref, $m ) ? (int) $m[1] : 0;
		$e    = $id ? WPFS_Entries::get( $id ) : null;
		if ( ! $e || empty( $e->meta['zoho_link'] ) || empty( $link['payment_link_id'] ) || (string) $link['payment_link_id'] !== (string) $e->meta['zoho_link'] ) {
			wpfs_log( 'info', 'PAY-200', 'payment', 'Zoho event received for an unknown payment link: ' . $type, array( 'event' => $type ) );
			return new WP_REST_Response( array( 'received' => true ), 200 );
		}
		if ( 0 === strpos( $type, 'payment_link.' ) ) {
			self::sync_zoho( $e, $type );
		} else {
			wpfs_log( 'info', 'PAY-200', 'payment', 'Zoho event received: ' . $type, array( 'entry_id' => $e->id, 'event' => $type ), $e->form_id );
		}
		return new WP_REST_Response( array( 'received' => true ), 200 );
	}

	/**
	 * X-Zoho-Webhook-Signature: "t=<timestamp>,v=<hex HMAC-SHA256 of "<t>.<raw body>">".
	 * Processing is idempotent (the link is re-read from the API), so replays are harmless.
	 */
	private static function verify_zoho_signature( $payload, $header, $secret ) {
		$parts = array();
		foreach ( explode( ',', $header ) as $kv ) {
			$pair = explode( '=', trim( $kv ), 2 );
			if ( 2 === count( $pair ) ) {
				$parts[ $pair[0] ][] = trim( $pair[1] );
			}
		}
		if ( empty( $parts['t'][0] ) || empty( $parts['v'] ) ) {
			return false;
		}
		$expected = hash_hmac( 'sha256', $parts['t'][0] . '.' . $payload, $secret );
		foreach ( $parts['v'] as $sig ) {
			if ( hash_equals( $expected, strtolower( $sig ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Aggregate payment stats over N days.
	 */
	public static function stats( $days = 30 ) {
		global $wpdb;
		$table = WPFS_Install::table( 'entries' );
		$since = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT SUM(payment_status = 'paid') AS paid, SUM(payment_status <> '') AS attempts, SUM(CASE WHEN payment_status = 'paid' THEN payment_amount ELSE 0 END) AS volume FROM {$table} WHERE created_at >= %s", $since ) ); // phpcs:ignore
		$paid     = (int) $row->paid;
		$attempts = (int) $row->attempts;
		return array(
			'paid'       => $paid,
			'attempts'   => $attempts,
			'volume'     => (float) $row->volume,
			'avg'        => $paid ? (float) $row->volume / $paid : 0,
			'conversion' => wpfs_percent( $paid, $attempts ),
		);
	}
}
