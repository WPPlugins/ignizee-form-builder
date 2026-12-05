<?php
/**
 * Notifications, smart tags, SMTP transport, failover queue, DNS checks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Mailer {

	const QUEUE_OPTION = 'wpfs_email_queue';

	/** True while FormForge itself is sending, so SMTP config applies only to our mail. */
	private static $sending = false;
	private static $debug   = null;
	private static $last_error = '';

	public static function init() {
		add_action( 'phpmailer_init', array( __CLASS__, 'configure_phpmailer' ), 20 );
		add_action( 'wp_mail_failed', array( __CLASS__, 'capture_failure' ) );
		add_action( 'wpfs_retry_email_queue', array( __CLASS__, 'process_queue' ) );
	}

	public static function smart_tags_help() {
		return array(
			'{all_fields}'     => __( 'All submitted fields as a table', 'ignizee-form-builder' ),
			'{field:KEY}'      => __( 'A field value by field key or ID', 'ignizee-form-builder' ),
			'{form_title}'     => __( 'Form title', 'ignizee-form-builder' ),
			'{form_id}'        => __( 'Form ID', 'ignizee-form-builder' ),
			'{entry_id}'       => __( 'Entry ID', 'ignizee-form-builder' ),
			'{admin_email}'    => __( 'Site admin email', 'ignizee-form-builder' ),
			'{site_name}'      => __( 'Site name', 'ignizee-form-builder' ),
			'{date_submitted}' => __( 'Submission date/time', 'ignizee-form-builder' ),
			'{user_ip}'        => __( 'Submitter IP (as stored)', 'ignizee-form-builder' ),
			'{page_url}'       => __( 'Page the form was submitted from', 'ignizee-form-builder' ),
		);
	}

	/**
	 * @param array $data Stored entry data: field_id => array( label, value, type, key ).
	 */
	public static function smart_tags( $text, $form, array $data, $entry_id = 0, $html = false, $extra = array() ) {
		$esc = $html ? 'esc_html' : function ( $v ) { return $v; };
		$map = array(
			'{form_title}'     => $esc( $form->title ),
			'{form_id}'        => (string) $form->id,
			'{entry_id}'       => (string) $entry_id,
			'{admin_email}'    => get_option( 'admin_email' ),
			'{site_name}'      => $esc( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
			'{date_submitted}' => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
			'{submission_time}'=> wp_date( get_option( 'time_format' ) ),
			'{user_ip}'        => isset( $extra['ip'] ) ? $extra['ip'] : wpfs_stored_ip(),
			'{page_url}'       => isset( $extra['page_url'] ) ? esc_url( $extra['page_url'] ) : '',
		);
		if ( false !== strpos( $text, '{all_fields}' ) ) {
			$map['{all_fields}'] = $html ? self::all_fields_html( $data ) : self::all_fields_text( $data );
		}
		$text = strtr( $text, $map );
		return preg_replace_callback(
			'/\{field:([a-z0-9_\-]+)\}/i',
			function ( $m ) use ( $data, $esc ) {
				foreach ( $data as $id => $item ) {
					if ( $id === $m[1] || ( isset( $item['key'] ) && $item['key'] === $m[1] ) ) {
						return $esc( WPFS_Entries::display_value( $item ) );
					}
				}
				return '';
			},
			$text
		);
	}

	public static function all_fields_html( array $data ) {
		$rows = '';
		foreach ( $data as $item ) {
			$value = WPFS_Entries::display_value( $item );
			if ( isset( $item['files'] ) ) {
				$links = array();
				foreach ( $item['files'] as $file ) {
					$links[] = '<a href="' . esc_url( $file['url'] ) . '">' . esc_html( $file['name'] ) . '</a>';
				}
				$value_html = implode( '<br>', $links );
			} else {
				$value_html = nl2br( esc_html( $value ) );
			}
			$rows .= '<tr><td style="padding:10px 12px;border-bottom:1px solid #DCDCDE;font-weight:600;color:#1D2327;width:35%;vertical-align:top">' . esc_html( $item['label'] ) . '</td><td style="padding:10px 12px;border-bottom:1px solid #DCDCDE;color:#2C3338">' . ( '' === $value ? '<span style="color:#8C8F94">—</span>' : $value_html ) . '</td></tr>';
		}
		return '<table role="presentation" cellspacing="0" cellpadding="0" style="width:100%;border-collapse:collapse;font-family:-apple-system,Segoe UI,sans-serif;font-size:14px;border:1px solid #DCDCDE">' . $rows . '</table>';
	}

	public static function all_fields_text( array $data ) {
		$out = array();
		foreach ( $data as $item ) {
			$out[] = $item['label'] . ': ' . WPFS_Entries::display_value( $item );
		}
		return implode( "\n", $out );
	}

	/**
	 * Send all enabled notifications for a submission.
	 *
	 * @param array $extra_to Additional recipients from conditional routing rules.
	 */
	public static function send_notifications( $form, $entry_id, array $data, array $extra_to = array(), array $extra = array() ) {
		$submitter = '';
		foreach ( $data as $item ) {
			if ( 'email' === $item['type'] && is_email( $item['value'] ) ) {
				$submitter = $item['value'];
				break;
			}
		}
		foreach ( (array) $form->settings['notifications'] as $index => $n ) {
			if ( empty( $n['enabled'] ) ) {
				continue;
			}
			$to = self::parse_recipients( self::smart_tags( $n['to'], $form, $data, $entry_id, false, $extra ) );
			if ( 0 === $index ) {
				$to = array_unique( array_merge( $to, $extra_to ) );
			}
			if ( empty( $to ) ) {
				continue;
			}
			$headers  = array( 'Content-Type: text/html; charset=UTF-8' );
			$reply_to = $n['reply_to'] ? self::smart_tags( $n['reply_to'], $form, $data, $entry_id, false, $extra ) : ( wpfs_setting( 'email.reply_to_submitter', true ) ? $submitter : '' );
			if ( $reply_to && is_email( $reply_to ) ) {
				$headers[] = 'Reply-To: ' . $reply_to;
			}
			$from_name = $n['from_name'] ? self::smart_tags( $n['from_name'], $form, $data, $entry_id, false, $extra ) : '';
			$subject   = self::smart_tags( $n['subject'], $form, $data, $entry_id, false, $extra );
			$body      = self::wrap_html( self::smart_tags( wpautop( $n['message'] ), $form, $data, $entry_id, true, $extra ), $form );
			$headers   = apply_filters( 'wpfs_email_headers', $headers, $form, $n, $data );

			self::send(
				$to,
				$subject,
				$body,
				$headers,
				array(
					'form_id'      => $form->id,
					'entry_id'     => $entry_id,
					'notification' => $n['name'],
					'from_name'    => $from_name,
				)
			);
		}
	}

	private static function parse_recipients( $list ) {
		$out = array();
		foreach ( preg_split( '/[,;\s]+/', (string) $list ) as $email ) {
			$email = sanitize_email( $email );
			if ( is_email( $email ) ) {
				$out[] = $email;
			}
		}
		return $out;
	}

	private static function wrap_html( $content, $form ) {
		return '<!doctype html><html><body style="margin:0;padding:24px;background:#F0F0F1"><div style="max-width:640px;margin:0 auto;background:#FFFFFF;border:1px solid #DCDCDE;border-radius:8px;padding:24px;font-family:-apple-system,Segoe UI,sans-serif;font-size:14px;color:#1D2327;line-height:1.5">' . $content . '<p style="margin-top:24px;font-size:12px;color:#646970">' . esc_html( sprintf( /* translators: %s: form title */ __( 'Sent by FormForge — %s', 'ignizee-form-builder' ), $form->title ) ) . '</p></div></body></html>';
	}

	/**
	 * Send one email through wp_mail with our transport config, logging the outcome.
	 */
	public static function send( $to, $subject, $body, $headers = array(), $context = array(), $attempt = 1 ) {
		self::$sending    = true;
		self::$last_error = '';
		$from_name        = ! empty( $context['from_name'] ) ? $context['from_name'] : wpfs_setting( 'email.from_name' );
		$from_filter      = function () {
			$from = wpfs_setting( 'email.from_email' );
			return is_email( $from ) ? $from : get_option( 'admin_email' );
		};
		$name_filter      = function () use ( $from_name ) {
			return $from_name ? $from_name : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		};
		add_filter( 'wp_mail_from', $from_filter, 99 );
		add_filter( 'wp_mail_from_name', $name_filter, 99 );
		$ok = wp_mail( $to, $subject, $body, $headers );
		remove_filter( 'wp_mail_from', $from_filter, 99 );
		remove_filter( 'wp_mail_from_name', $name_filter, 99 );
		self::$sending = false;

		$form_id = isset( $context['form_id'] ) ? (int) $context['form_id'] : 0;
		$log_ctx = array(
			'entry_id' => isset( $context['entry_id'] ) ? (int) $context['entry_id'] : 0,
			'to'       => implode( ', ', (array) $to ),
			'subject'  => wpfs_setting( 'email.audit_log', true ) ? $subject : '',
			'attempt'  => $attempt,
			'transport'=> wpfs_setting( 'email.transport', 'wp_mail' ),
		);
		if ( $ok ) {
			wpfs_log( 'success', 'MAIL-250', 'email', sprintf( 'Delivered "%s" to %s', isset( $context['notification'] ) ? $context['notification'] : $subject, $log_ctx['to'] ), $log_ctx, $form_id );
			return true;
		}

		$log_ctx['error'] = self::$last_error;
		if ( ! empty( $context['is_test'] ) ) {
			wpfs_log( 'warning', 'MAIL-TEST', 'email', sprintf( 'Test email to %s failed: %s', $log_ctx['to'], self::$last_error ), $log_ctx, $form_id );
			return false;
		}
		$max              = (int) wpfs_setting( 'email.retry_scheme', 3 );
		if ( wpfs_setting( 'email.failover_queue', true ) && $attempt < $max ) {
			self::enqueue( compact( 'to', 'subject', 'body', 'headers', 'context' ), $attempt + 1 );
			wpfs_log( 'error', 'MAIL-504', 'email', sprintf( 'Delivery to %s failed (attempt %d), queued for retry: %s', $log_ctx['to'], $attempt, self::$last_error ), $log_ctx, $form_id );
		} else {
			wpfs_log( 'critical', 'MAIL-550', 'email', sprintf( 'Delivery to %s permanently failed after %d attempts: %s', $log_ctx['to'], $attempt, self::$last_error ), $log_ctx, $form_id );
		}
		return false;
	}

	public static function capture_failure( $error ) {
		if ( is_wp_error( $error ) ) {
			self::$last_error = $error->get_error_message();
		}
	}

	/**
	 * Exponential backoff: 5m, 15m, 60m.
	 */
	private static function enqueue( array $mail, $attempt ) {
		$delays          = array( 2 => 5, 3 => 15, 4 => 60 );
		$queue           = get_option( self::QUEUE_OPTION, array() );
		$mail['attempt'] = $attempt;
		$mail['due']     = time() + ( isset( $delays[ $attempt ] ) ? $delays[ $attempt ] : 60 ) * MINUTE_IN_SECONDS;
		$queue[]         = $mail;
		update_option( self::QUEUE_OPTION, $queue, false );
		if ( ! wp_next_scheduled( 'wpfs_retry_email_queue' ) ) {
			wp_schedule_single_event( $mail['due'], 'wpfs_retry_email_queue' );
		}
	}

	public static function process_queue() {
		// Atomic lock: add_option fails if another run holds it.
		if ( ! add_option( 'wpfs_email_queue_lock', time(), '', false ) ) {
			if ( (int) get_option( 'wpfs_email_queue_lock' ) > time() - 5 * MINUTE_IN_SECONDS ) {
				return;
			}
			update_option( 'wpfs_email_queue_lock', time(), false );
		}
		try {
			self::drain_queue();
		} finally {
			delete_option( 'wpfs_email_queue_lock' );
		}
	}

	private static function drain_queue() {
		$queue = get_option( self::QUEUE_OPTION, array() );
		update_option( self::QUEUE_OPTION, array(), false );
		$later = array();
		foreach ( $queue as $mail ) {
			if ( $mail['due'] > time() ) {
				$later[] = $mail;
				continue;
			}
			self::send( $mail['to'], $mail['subject'], $mail['body'], $mail['headers'], $mail['context'], $mail['attempt'] );
		}
		if ( $later ) {
			$queue = array_merge( get_option( self::QUEUE_OPTION, array() ), $later );
			update_option( self::QUEUE_OPTION, $queue, false );
			$next = min( wp_list_pluck( $later, 'due' ) );
			wp_schedule_single_event( $next, 'wpfs_retry_email_queue' );
		}
	}

	public static function queue_size() {
		return count( (array) get_option( self::QUEUE_OPTION, array() ) );
	}

	public static function configure_phpmailer( $phpmailer ) {
		if ( ! self::$sending ) {
			return;
		}
		$cfg = wpfs_setting( 'email', array() );
		if ( wpfs_setting( 'email.return_path', true ) && is_email( $cfg['from_email'] ) ) {
			$phpmailer->Sender = $cfg['from_email']; // phpcs:ignore
		}
		if ( 'smtp' !== $cfg['transport'] || empty( $cfg['smtp_host'] ) ) {
			return;
		}
		$phpmailer->isSMTP();
		$phpmailer->Host       = $cfg['smtp_host']; // phpcs:ignore
		$phpmailer->Port       = (int) $cfg['smtp_port']; // phpcs:ignore
		$phpmailer->SMTPSecure = in_array( $cfg['smtp_encryption'], array( 'ssl', 'tls' ), true ) ? $cfg['smtp_encryption'] : ''; // phpcs:ignore
		$phpmailer->SMTPAutoTLS = 'none' !== $cfg['smtp_encryption']; // phpcs:ignore
		$phpmailer->SMTPAuth   = ! empty( $cfg['smtp_auth'] ); // phpcs:ignore
		if ( $phpmailer->SMTPAuth ) { // phpcs:ignore
			$phpmailer->Username = $cfg['smtp_user']; // phpcs:ignore
			$phpmailer->Password = $cfg['smtp_pass']; // phpcs:ignore
		}
		$phpmailer->Timeout = 15; // phpcs:ignore
		if ( null !== self::$debug ) {
			$phpmailer->SMTPDebug   = 2; // phpcs:ignore
			$phpmailer->Debugoutput = function ( $line ) { // phpcs:ignore
				WPFS_Mailer::push_debug( $line );
			};
		}
	}

	public static function push_debug( $line ) {
		if ( null !== self::$debug ) {
			self::$debug[] = rtrim( preg_replace( '/(AUTH \S+ )\S+/', '$1[REDACTED]', $line ) );
		}
	}

	/**
	 * Send a test email; returns array( ok, transcript lines ).
	 */
	public static function test( $to ) {
		self::$debug = array();
		$ok          = self::send(
			$to,
			__( 'FormForge test email', 'ignizee-form-builder' ),
			'<p>' . esc_html__( 'If you can read this, your FormForge mail transport works.', 'ignizee-form-builder' ) . '</p>',
			array( 'Content-Type: text/html; charset=UTF-8' ),
			array( 'notification' => 'Test email', 'is_test' => true )
		);
		$lines       = self::$debug;
		self::$debug = null;
		if ( empty( $lines ) ) {
			$lines[] = 'smtp' === wpfs_setting( 'email.transport' ) ? 'No SMTP transcript captured.' : 'Sent via wp_mail() (PHP mail / other mailer plugin). No SMTP transcript available.';
		}
		if ( ! $ok && self::$last_error ) {
			$lines[] = 'ERROR: ' . self::$last_error;
		}
		return array( $ok, $lines );
	}

	/**
	 * DNS records relevant to deliverability for the From domain.
	 */
	public static function dns_check( $domain ) {
		$result = array(
			'spf'   => array( 'status' => 'missing', 'record' => '' ),
			'dmarc' => array( 'status' => 'missing', 'record' => '' ),
			'mx'    => array( 'status' => 'missing', 'record' => '' ),
		);
		if ( ! function_exists( 'dns_get_record' ) || ! $domain ) {
			return $result;
		}
		$txt = @dns_get_record( $domain, DNS_TXT ); // phpcs:ignore
		foreach ( (array) $txt as $rec ) {
			if ( isset( $rec['txt'] ) && 0 === stripos( $rec['txt'], 'v=spf1' ) ) {
				$result['spf'] = array( 'status' => 'pass', 'record' => $rec['txt'] );
			}
		}
		$dmarc = @dns_get_record( '_dmarc.' . $domain, DNS_TXT ); // phpcs:ignore
		foreach ( (array) $dmarc as $rec ) {
			if ( isset( $rec['txt'] ) && 0 === stripos( $rec['txt'], 'v=DMARC1' ) ) {
				$policy          = preg_match( '/p=(\w+)/i', $rec['txt'], $m ) ? strtolower( $m[1] ) : 'none';
				$result['dmarc'] = array( 'status' => 'none' === $policy ? 'warn' : 'pass', 'record' => $rec['txt'], 'policy' => $policy );
			}
		}
		$mx = @dns_get_record( $domain, DNS_MX ); // phpcs:ignore
		if ( ! empty( $mx ) ) {
			$result['mx'] = array( 'status' => 'pass', 'record' => implode( ', ', wp_list_pluck( $mx, 'target' ) ) );
		}
		return $result;
	}
}
