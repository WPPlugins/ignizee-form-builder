<?php
/**
 * Error Logs screen handlers: filters, CSV export, buffer clear, retry dispatch,
 * email queue processing and pruning.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Admin_Logs {

	const PER_PAGE = 20;

	public static function init() {
		$actions = array(
			'logs_clear'         => 'handle_clear',
			'logs_export'        => 'handle_export',
			'logs_process_queue' => 'handle_process_queue',
			'logs_prune'         => 'handle_prune',
		);
		foreach ( $actions as $do => $method ) {
			add_action( 'wpfs_admin_action_' . $do, array( __CLASS__, $method ) );
		}
	}

	public static function subsystems() {
		return array(
			'integration' => __( 'Integrations', 'ignizee-form-builder' ),
			'email'       => __( 'Email', 'ignizee-form-builder' ),
			'spam'        => __( 'Spam & bots', 'ignizee-form-builder' ),
			'payment'     => __( 'Payments', 'ignizee-form-builder' ),
			'submission'  => __( 'Submissions', 'ignizee-form-builder' ),
			'system'      => __( 'System', 'ignizee-form-builder' ),
			'access'      => __( 'Access', 'ignizee-form-builder' ),
			'privacy'     => __( 'Privacy', 'ignizee-form-builder' ),
		);
	}

	public static function horizons() {
		return array(
			'1h'  => array( __( 'Last hour', 'ignizee-form-builder' ), HOUR_IN_SECONDS ),
			'24h' => array( __( 'Last 24 hours', 'ignizee-form-builder' ), DAY_IN_SECONDS ),
			'7d'  => array( __( 'Last 7 days', 'ignizee-form-builder' ), 7 * DAY_IN_SECONDS ),
			'30d' => array( __( 'Last 30 days', 'ignizee-form-builder' ), 30 * DAY_IN_SECONDS ),
			'all' => array( __( 'All time', 'ignizee-form-builder' ), 0 ),
		);
	}

	/**
	 * Raw filter values from the request (GET), sanitized.
	 */
	public static function request_filters() {
		$g       = wpfs_get_all();
		$level   = isset( $g['level'] ) ? sanitize_key( $g['level'] ) : '';
		$sub     = isset( $g['subsystem'] ) ? sanitize_key( $g['subsystem'] ) : '';
		$horizon = isset( $g['horizon'] ) ? sanitize_key( $g['horizon'] ) : 'all';
		return array(
			'level'     => in_array( $level, WPFS_Logger::LEVELS, true ) ? $level : '',
			'subsystem' => array_key_exists( $sub, self::subsystems() ) ? $sub : '',
			'form_id'   => isset( $g['form_id'] ) ? absint( $g['form_id'] ) : 0,
			'horizon'   => array_key_exists( $horizon, self::horizons() ) ? $horizon : 'all',
			's'         => isset( $g['s'] ) ? sanitize_text_field( $g['s'] ) : '',
		);
	}

	/**
	 * Convert request filters into WPFS_Logger::query() args.
	 */
	public static function query_args( array $f ) {
		$args = array();
		if ( $f['level'] ) {
			$args['level'] = $f['level'];
		}
		if ( $f['subsystem'] ) {
			$args['subsystem'] = $f['subsystem'];
		}
		if ( $f['form_id'] ) {
			$args['form_id'] = $f['form_id'];
		}
		$h = self::horizons();
		if ( $h[ $f['horizon'] ][1] ) {
			$args['since'] = gmdate( 'Y-m-d H:i:s', time() - $h[ $f['horizon'] ][1] );
		}
		if ( '' !== $f['s'] && null === self::trace_id( $f['s'] ) ) {
			$args['search'] = $f['s'];
		}
		return $args;
	}

	/**
	 * "#123" searches are treated as a trace (log record) id lookup.
	 */
	public static function trace_id( $search ) {
		return preg_match( '/^#(\d+)$/', trim( (string) $search ), $m ) ? (int) $m[1] : null;
	}

	/**
	 * Rows + total for the current filters (honours "#id" trace lookups).
	 */
	public static function fetch( array $f, $limit, $offset ) {
		$trace = self::trace_id( $f['s'] );
		if ( null !== $trace ) {
			$row = WPFS_Logger::get( $trace );
			return array( $row ? array( $row ) : array(), $row ? 1 : 0 );
		}
		$args           = self::query_args( $f );
		$total          = WPFS_Logger::count( $args );
		$args['limit']  = $limit;
		$args['offset'] = $offset;
		return array( WPFS_Logger::query( $args ), $total );
	}

	public static function since( $seconds ) {
		return gmdate( 'Y-m-d H:i:s', time() - $seconds );
	}

	public static function handle_clear() {
		WPFS_Admin::require_cap( 'wpfs_view_logs' );
		WPFS_Admin::require_cap( 'wpfs_manage_settings' );
		$n = WPFS_Logger::count();
		WPFS_Logger::clear();
		wpfs_log( 'warning', 'LOG-CLEAR', 'system', sprintf( 'Log buffer (%d records) cleared by %s', $n, wp_get_current_user()->user_login ) );
		/* translators: %d: records */
		WPFS_Admin::flash( sprintf( __( 'Cleared %d log records.', 'ignizee-form-builder' ), $n ) );
	}

	public static function handle_export() {
		WPFS_Admin::require_cap( 'wpfs_view_logs' );
		list( $rows ) = self::fetch( self::request_filters(), 5000, 0 );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="wpfs-logs-' . gmdate( 'Ymd-His' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'id', 'created_at_utc', 'level', 'code', 'subsystem', 'message', 'form_id', 'entry_id', 'context' ), ',', '"', '\\' );
		foreach ( $rows as $r ) {
			$line = array( $r->id, $r->created_at, $r->level, $r->code, $r->subsystem, $r->message, $r->form_id, $r->entry_id, $r->context );
			// Neutralise spreadsheet formula injection.
			foreach ( $line as $i => $cell ) {
				if ( is_string( $cell ) && '' !== $cell && in_array( $cell[0], array( '=', '+', '-', '@' ), true ) ) {
					$line[ $i ] = "'" . $cell;
				}
			}
			fputcsv( $out, $line, ',', '"', '\\' );
		}
		fclose( $out ); // phpcs:ignore
		exit;
	}

	public static function handle_process_queue() {
		WPFS_Admin::require_cap( 'wpfs_manage_settings' );
		$before = WPFS_Mailer::queue_size();
		WPFS_Mailer::process_queue();
		$after = WPFS_Mailer::queue_size();
		/* translators: 1: processed, 2: remaining */
		WPFS_Admin::flash( sprintf( __( 'Email retry queue processed: %1$d due messages attempted, %2$d still waiting (not yet due or re-queued).', 'ignizee-form-builder' ), max( 0, $before - $after ), $after ) );
	}

	/** Number of log rows older than the retention window. */
	public static function prunable() {
		$days = (int) wpfs_setting( 'logs.retention_days', 30 );
		if ( $days <= 0 ) {
			return 0;
		}
		return max( 0, WPFS_Logger::count() - WPFS_Logger::count( array( 'since' => self::since( $days * DAY_IN_SECONDS ) ) ) );
	}

	public static function handle_prune() {
		WPFS_Admin::require_cap( 'wpfs_manage_settings' );
		$before = WPFS_Logger::count();
		WPFS_Logger::prune();
		/* translators: %d: rows */
		WPFS_Admin::flash( sprintf( __( 'Pruned %d log records older than the retention window.', 'ignizee-form-builder' ), max( 0, $before - WPFS_Logger::count() ) ) );
	}
}

WPFS_Admin_Logs::init();
