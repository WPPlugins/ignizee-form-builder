<?php
/**
 * Spam & bot defence: signed time-gate token, honeypot, rate limit,
 * disposable domains, keyword blacklist, captcha providers, Akismet.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Spam {

	public static function disposable_domains() {
		return apply_filters(
			'wpfs_disposable_domains',
			array( 'mailinator.com', '10minutemail.com', 'guerrillamail.com', 'guerrillamail.net', 'guerrillamailblock.com', 'sharklasers.com', 'grr.la', 'yopmail.com', 'yopmail.net', 'tempmail.com', 'temp-mail.org', 'temp-mail.io', 'throwawaymail.com', 'trashmail.com', 'trashmail.net', 'getnada.com', 'nada.email', 'dispostable.com', 'maildrop.cc', 'mailnesia.com', 'mintemail.com', 'fakeinbox.com', 'spamgourmet.com', 'mohmal.com', 'emailondeck.com', 'mailcatch.com', 'tempinbox.com', 'burnermail.io', 'mytemp.email', 'tempr.email', 'discard.email', 'spambox.us', 'mailpoof.com', 'moakt.com', 'emailfake.com', 'fakemail.net', 'tmail.ws', 'tmpmail.org', 'tmpmail.net', 'minutemail.com', '33mail.com', 'anonaddy.me', 'inboxkitten.com', 'mailsac.com', 'spam4.me', 'jetable.org', 'mvrht.com', 'byom.de', 'wegwerfmail.de', 'trbvm.com', 'kurzepost.de', 'einrot.com', 'cuvox.de', 'dayrep.com', 'armyspy.com', 'rhyta.com', 'superrito.com', 'teleworm.us', 'gustr.com', 'fleckens.hu' )
		);
	}

	/**
	 * Token = timestamp.signature — proves the form was rendered by us and when.
	 */
	public static function issue_token( $form_id ) {
		$ts = time();
		return $ts . '.' . substr( hash_hmac( 'sha256', $form_id . '|' . $ts, wp_salt( 'nonce' ) ), 0, 20 );
	}

	/**
	 * @return int|false Render timestamp or false when invalid.
	 */
	public static function verify_token( $form_id, $token ) {
		$parts = explode( '.', (string) $token );
		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
			return false;
		}
		$expected = substr( hash_hmac( 'sha256', $form_id . '|' . $parts[0], wp_salt( 'nonce' ) ), 0, 20 );
		return hash_equals( $expected, $parts[1] ) ? (int) $parts[0] : false;
	}

	public static function math_challenge( $form_id ) {
		$a      = wp_rand( 1, 9 );
		$b      = wp_rand( 1, 9 );
		$signed = hash_hmac( 'sha256', $form_id . '|' . ( $a + $b ), wp_salt( 'nonce' ) );
		/* translators: 1, 2: numbers */
		return array( sprintf( __( 'What is %1$d + %2$d?', 'ignizee-form-builder' ), $a, $b ), $signed );
	}

	/**
	 * Run all enabled checks. Returns true or WP_Error (code = reason slug).
	 *
	 * @param object $form
	 * @param array  $post   Raw $_POST.
	 * @param array  $values field_id => value (for email/keyword checks).
	 */
	public static function check( $form, array $post, array $values ) {
		$cfg  = wpfs_setting( 'spam', array() );
		$ip   = wpfs_client_ip();
		$form_spam = $form->settings['spam'];

		// Temporary lockout.
		if ( get_transient( 'wpfs_lock_' . md5( $ip ) ) ) {
			return self::reject( $form, 'locked', __( 'Too many submissions. Please try again later.', 'ignizee-form-builder' ), $ip );
		}

		$rendered = self::verify_token( $form->id, isset( $post['wpfs_token'] ) ? $post['wpfs_token'] : '' );
		if ( false === $rendered ) {
			return self::reject( $form, 'token', __( 'Your session expired. Please reload the page and try again.', 'ignizee-form-builder' ), $ip );
		}

		if ( ! empty( $cfg['honeypot'] ) && ! empty( $form_spam['honeypot'] ) && ! empty( $post['wpfs_hp_website'] ) ) {
			return self::reject( $form, 'honeypot', __( 'Submission blocked.', 'ignizee-form-builder' ), $ip, 'Invisible honeypot field tripped' );
		}

		if ( ! empty( $cfg['time_gate'] ) ) {
			$elapsed = time() - $rendered;
			if ( $elapsed < (float) $cfg['time_gate_seconds'] ) {
				return self::reject( $form, 'timegate', __( 'That was fast! Please wait a moment and submit again.', 'ignizee-form-builder' ), $ip, sprintf( 'Submitted %ds after render', $elapsed ) );
			}
		}

		// Rate limit per IP.
		$limit = (int) $cfg['rate_limit'];
		if ( $limit > 0 ) {
			$key   = 'wpfs_rate_' . md5( $ip );
			$count = (int) get_transient( $key );
			if ( $count >= $limit ) {
				set_transient( 'wpfs_lock_' . md5( $ip ), 1, max( 1, (int) $cfg['lockout_minutes'] ) * MINUTE_IN_SECONDS );
				delete_transient( $key );
				return self::reject( $form, 'ratelimit', __( 'Too many submissions. Please try again later.', 'ignizee-form-builder' ), $ip, sprintf( 'Exceeded %d submissions / %d min', $limit, $cfg['rate_window'] ) );
			}
		}

		// Disposable email domains.
		if ( ! empty( $cfg['disposable'] ) ) {
			foreach ( WPFS_Forms::input_fields( $form ) as $field ) {
				if ( 'email' !== $field['type'] || empty( $values[ $field['id'] ] ) ) {
					continue;
				}
				$domain = strtolower( substr( strrchr( (string) $values[ $field['id'] ], '@' ), 1 ) );
				if ( in_array( $domain, self::disposable_domains(), true ) ) {
					return self::reject( $form, 'disposable', __( 'Please use a permanent email address.', 'ignizee-form-builder' ), $ip, 'Burner email (@' . $domain . ')' );
				}
			}
		}

		// Keyword / regex blacklist.
		$blacklist = trim( (string) $cfg['blacklist'] );
		if ( '' !== $blacklist ) {
			$haystack = strtolower( wp_json_encode( $values ) );
			foreach ( preg_split( '/[\r\n,]+/', $blacklist ) as $needle ) {
				$needle = trim( $needle );
				if ( '' === $needle ) {
					continue;
				}
				$hit = ( strlen( $needle ) > 2 && '/' === $needle[0] && preg_match( '#^/.+/[imsux]*$#', $needle ) )
					? @preg_match( $needle, $haystack ) // phpcs:ignore -- user regex may be invalid
					: false !== strpos( $haystack, strtolower( $needle ) );
				if ( $hit ) {
					return self::reject( $form, 'blacklist', __( 'Submission blocked.', 'ignizee-form-builder' ), $ip, 'Blacklisted keyword: ' . $needle );
				}
			}
		}

		// Captcha.
		if ( ! empty( $form_spam['captcha'] ) ) {
			$result = self::verify_captcha( $form, $post, $ip );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}

		// Akismet.
		if ( ! empty( $cfg['akismet'] ) && self::akismet_is_spam( $form, $values, $ip ) ) {
			return self::reject( $form, 'akismet', __( 'Submission blocked.', 'ignizee-form-builder' ), $ip, 'Akismet flagged payload as spam' );
		}

		return true;
	}

	private static function verify_captcha( $form, $post, $ip ) {
		$cfg      = wpfs_setting( 'spam', array() );
		$provider = $cfg['provider'];
		if ( 'none' === $provider ) {
			return true;
		}
		if ( 'math' === $provider ) {
			$answer = isset( $post['wpfs_math'] ) ? (int) $post['wpfs_math'] : -1;
			$sig    = isset( $post['wpfs_math_sig'] ) ? (string) $post['wpfs_math_sig'] : '';
			if ( ! hash_equals( hash_hmac( 'sha256', $form->id . '|' . $answer, wp_salt( 'nonce' ) ), $sig ) ) {
				return self::reject( $form, 'captcha', __( 'Incorrect answer to the verification question.', 'ignizee-form-builder' ), $ip, 'Math challenge failed' );
			}
			return true;
		}

		$endpoints = array(
			'turnstile' => array( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', 'cf-turnstile-response', $cfg['turnstile_secret'] ), // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Server-side captcha verification API (documented in readme), not a remote asset.
			'recaptcha' => array( 'https://www.google.com/recaptcha/api/siteverify', 'wpfs_recaptcha', $cfg['recaptcha_secret'] ),
			'hcaptcha'  => array( 'https://api.hcaptcha.com/siteverify', 'h-captcha-response', $cfg['hcaptcha_secret'] ),
		);
		if ( ! isset( $endpoints[ $provider ] ) || empty( $endpoints[ $provider ][2] ) ) {
			return true; // Not configured — fail open rather than locking everyone out.
		}
		list( $url, $field, $secret ) = $endpoints[ $provider ];
		$response = isset( $post[ $field ] ) ? sanitize_text_field( $post[ $field ] ) : '';
		if ( '' === $response ) {
			return self::reject( $form, 'captcha', __( 'Please complete the verification challenge.', 'ignizee-form-builder' ), $ip, ucfirst( $provider ) . ' token missing' );
		}
		$res = wp_remote_post(
			$url,
			array(
				'timeout' => 10,
				'body'    => array( 'secret' => $secret, 'response' => $response, 'remoteip' => $ip ),
			)
		);
		if ( is_wp_error( $res ) ) {
			wpfs_log( 'warning', 'CAPTCHA-NET', 'spam', ucfirst( $provider ) . ' verification unreachable: ' . $res->get_error_message(), array(), $form->id );
			return true; // Network failure: fail open, but logged.
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		$ok   = ! empty( $body['success'] );
		if ( $ok && 'recaptcha' === $provider && isset( $body['score'] ) && (float) $body['score'] < (float) $cfg['recaptcha_score'] ) {
			$ok = false;
		}
		if ( ! $ok ) {
			$score = isset( $body['score'] ) ? ' score ' . $body['score'] : '';
			return self::reject( $form, 'captcha', __( 'Verification failed. Please try again.', 'ignizee-form-builder' ), $ip, ucfirst( $provider ) . ' verification failed' . $score );
		}
		return true;
	}

	private static function akismet_is_spam( $form, $values, $ip ) {
		if ( ! class_exists( 'Akismet' ) || ! method_exists( 'Akismet', 'http_post' ) || ! Akismet::get_api_key() ) {
			return false;
		}
		$email   = '';
		$content = array();
		foreach ( WPFS_Forms::input_fields( $form ) as $field ) {
			$v = isset( $values[ $field['id'] ] ) ? $values[ $field['id'] ] : '';
			if ( 'email' === $field['type'] && ! $email ) {
				$email = $v;
			} elseif ( in_array( $field['type'], array( 'textarea', 'text' ), true ) ) {
				$content[] = is_array( $v ) ? implode( ' ', $v ) : $v;
			}
		}
		$query = http_build_query(
			array(
				'blog'                 => home_url(),
				'user_ip'              => $ip,
				'user_agent'           => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
				'comment_type'         => 'contact-form',
				'comment_author_email' => $email,
				'comment_content'      => implode( "\n", $content ),
			)
		);
		$response = Akismet::http_post( $query, 'comment-check' );
		return isset( $response[1] ) && 'true' === trim( $response[1] );
	}

	private static function reject( $form, $reason, $message, $ip, $detail = '' ) {
		wpfs_log(
			'warning',
			'SPAM-' . strtoupper( $reason ),
			'spam',
			$detail ? $detail : $message,
			array( 'reason' => $reason, 'ip' => wpfs_stored_ip( $ip ) ),
			$form->id
		);
		return new WP_Error( 'wpfs_spam_' . $reason, $message );
	}

	/**
	 * Count an accepted submission toward the per-IP rate limit.
	 * Called only after an entry is saved, so typos/validation errors never lock people out.
	 */
	public static function record_submission() {
		$cfg   = wpfs_setting( 'spam', array() );
		$limit = (int) $cfg['rate_limit'];
		if ( $limit <= 0 ) {
			return;
		}
		$key   = 'wpfs_rate_' . md5( wpfs_client_ip() );
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, max( 1, (int) $cfg['rate_window'] ) * MINUTE_IN_SECONDS );
	}

	/**
	 * Counts of blocked submissions by reason since a timestamp.
	 */
	public static function stats( $since ) {
		global $wpdb;
		$table = WPFS_Install::table( 'logs' );
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT code, COUNT(*) AS n FROM {$table} WHERE subsystem = 'spam' AND created_at >= %s GROUP BY code", $since ) ); // phpcs:ignore
		$out   = array();
		foreach ( $rows as $row ) {
			$out[ strtolower( str_replace( 'SPAM-', '', $row->code ) ) ] = (int) $row->n;
		}
		return $out;
	}
}
