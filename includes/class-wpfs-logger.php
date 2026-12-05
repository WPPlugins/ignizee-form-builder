<?php
/**
 * Diagnostics log storage, querying and critical alerting.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Logger {

	const LEVELS = array( 'critical', 'error', 'warning', 'info', 'success' );

	public static function init() {
		add_action( 'wpfs_daily_maintenance', array( __CLASS__, 'prune' ) );
	}

	public static function log( $level, $code, $subsystem, $message, $context = array(), $form_id = 0 ) {
		global $wpdb;
		$level = in_array( $level, self::LEVELS, true ) ? $level : 'info';

		// Info/success noise is only kept in verbose mode, except for dispatch events which power dashboards.
		$always = array( 'integration', 'email', 'payment', 'spam', 'access', 'privacy' );
		if ( in_array( $level, array( 'info', 'success' ), true ) && ! in_array( $subsystem, $always, true ) && ! wpfs_setting( 'logs.verbose', false ) ) {
			return 0;
		}

		$entry_id = 0;
		if ( is_array( $context ) && isset( $context['entry_id'] ) ) {
			$entry_id = (int) $context['entry_id'];
		}

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Plugin-owned custom table; no core API exists.
			WPFS_Install::table( 'logs' ),
			array(
				'level'      => $level,
				'code'       => substr( (string) $code, 0, 40 ),
				'subsystem'  => substr( (string) $subsystem, 0, 40 ),
				'message'    => (string) $message,
				'context'    => wp_json_encode( self::redact( $context ) ),
				'form_id'    => (int) $form_id,
				'entry_id'   => $entry_id,
				'created_at' => wpfs_now(),
			)
		);
		$id = (int) $wpdb->insert_id;

		if ( 'critical' === $level ) {
			self::maybe_alert( $code, $message );
		}
		return $id;
	}

	/**
	 * Strip obvious secrets from logged context.
	 */
	private static function redact( $context ) {
		if ( ! is_array( $context ) ) {
			return $context;
		}
		foreach ( $context as $key => $value ) {
			if ( is_array( $value ) ) {
				$context[ $key ] = self::redact( $value );
			} elseif ( is_string( $key ) && preg_match( '/(authorization|secret|password|token|api_key|sk_)/i', $key ) ) {
				$context[ $key ] = '[REDACTED]';
			}
		}
		return $context;
	}

	private static function maybe_alert( $code, $message ) {
		$alerts = wpfs_setting( 'alerts', array() );
		if ( empty( $alerts['enabled'] ) || empty( $alerts['email'] ) ) {
			return;
		}
		if ( get_transient( 'wpfs_alert_sent' ) ) {
			return;
		}
		$window = max( 1, (int) $alerts['window'] );
		$count  = self::count( array( 'level' => 'critical', 'since' => gmdate( 'Y-m-d H:i:s', time() - $window * MINUTE_IN_SECONDS ) ) );
		if ( $count < max( 1, (int) $alerts['threshold'] ) ) {
			return;
		}
		set_transient( 'wpfs_alert_sent', 1, $window * MINUTE_IN_SECONDS );
		wp_mail(
			$alerts['email'],
			sprintf( '[%s] FormForge: %d critical errors', wp_specialchars_decode( get_bloginfo( 'name' ) ), $count ),
			sprintf( "%d critical errors were logged in the last %d minutes.\n\nLatest: [%s] %s\n\nReview: %s", $count, $window, $code, $message, wpfs_admin_url( 'wpfs-logs' ) )
		);
	}

	/**
	 * @param array $args level, subsystem, form_id, search, since, limit, offset
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		list( $where, $params ) = self::where( $args );
		$limit  = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 20;
		$offset = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;
		$table  = WPFS_Install::table( 'logs' );
		$sql    = "SELECT * FROM {$table} {$where} ORDER BY id DESC LIMIT %d OFFSET %d";
		$params[] = $limit;
		$params[] = $offset;
		return $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore
	}

	public static function count( $args = array() ) {
		global $wpdb;
		list( $where, $params ) = self::where( $args );
		$table = WPFS_Install::table( 'logs' );
		$sql   = "SELECT COUNT(*) FROM {$table} {$where}";
		return (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_var( $sql ) ); // phpcs:ignore
	}

	public static function get( $id ) {
		global $wpdb;
		$table = WPFS_Install::table( 'logs' );
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore
	}

	private static function where( $args ) {
		$clauses = array();
		$params  = array();
		if ( ! empty( $args['level'] ) ) {
			$levels    = (array) $args['level'];
			$clauses[] = 'level IN (' . implode( ',', array_fill( 0, count( $levels ), '%s' ) ) . ')';
			$params    = array_merge( $params, $levels );
		}
		if ( ! empty( $args['subsystem'] ) ) {
			$clauses[] = 'subsystem = %s';
			$params[]  = $args['subsystem'];
		}
		if ( ! empty( $args['code'] ) ) {
			$clauses[] = 'code = %s';
			$params[]  = $args['code'];
		}
		if ( ! empty( $args['service'] ) ) {
			global $wpdb;
			$clauses[] = 'context LIKE %s';
			$params[]  = '%' . $wpdb->esc_like( '"service":"' . sanitize_key( $args['service'] ) . '"' ) . '%';
		}
		if ( ! empty( $args['form_id'] ) ) {
			$clauses[] = 'form_id = %d';
			$params[]  = (int) $args['form_id'];
		}
		if ( ! empty( $args['since'] ) ) {
			$clauses[] = 'created_at >= %s';
			$params[]  = $args['since'];
		}
		if ( ! empty( $args['search'] ) ) {
			global $wpdb;
			$like      = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$clauses[] = '(message LIKE %s OR code LIKE %s OR context LIKE %s)';
			array_push( $params, $like, $like, $like );
		}
		return array( $clauses ? 'WHERE ' . implode( ' AND ', $clauses ) : '', $params );
	}

	public static function clear() {
		global $wpdb;
		$wpdb->query( 'TRUNCATE TABLE ' . WPFS_Install::table( 'logs' ) ); // phpcs:ignore
	}

	public static function prune() {
		global $wpdb;
		$days = (int) wpfs_setting( 'logs.retention_days', 30 );
		if ( $days <= 0 ) {
			return;
		}
		$table = WPFS_Install::table( 'logs' );
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore
	}

	/**
	 * Approximate storage used by the logs table in bytes.
	 */
	public static function storage_bytes() {
		global $wpdb;
		$size = wp_cache_get( 'logs_storage_bytes', 'ignizee-form-builder' );
		if ( false === $size ) {
			$row  = $wpdb->get_row( $wpdb->prepare( 'SELECT data_length + index_length AS size FROM information_schema.TABLES WHERE table_schema = %s AND table_name = %s', DB_NAME, WPFS_Install::table( 'logs' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Table size lookup; cached below.
			$size = $row ? (int) $row->size : 0;
			wp_cache_set( 'logs_storage_bytes', $size, 'ignizee-form-builder', 5 * MINUTE_IN_SECONDS );
		}
		return (int) $size;
	}

	/**
	 * Success ratio for a subsystem over N days: array( success, failed, ratio ).
	 */
	public static function success_ratio( $subsystem, $days = 7, $service = '' ) {
		$since  = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$ok     = self::count( array( 'subsystem' => $subsystem, 'service' => $service, 'level' => array( 'success', 'info' ), 'since' => $since ) );
		$failed = self::count( array( 'subsystem' => $subsystem, 'service' => $service, 'level' => array( 'error', 'critical' ), 'since' => $since ) );
		if ( 'email' === $subsystem ) {
			// "Queued for retry" is not a final outcome; only permanent failures count.
			$failed -= self::count( array( 'subsystem' => 'email', 'code' => 'MAIL-504', 'since' => $since ) );
		}
		$total  = $ok + $failed;
		return array( $ok, $failed, $total ? round( $ok / $total * 100, 1 ) : null );
	}
}
