<?php
/**
 * Entry repository and analytics aggregates.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Entries {

	public static function create( $form_id, array $data, array $meta = array(), array $extra = array() ) {
		global $wpdb;
		$row = array_merge(
			array(
				'form_id'    => (int) $form_id,
				'data'       => wp_json_encode( $data ),
				'meta'       => wp_json_encode( $meta ),
				'status'     => 'unread',
				'ip'         => wpfs_stored_ip(),
				'user_agent' => wpfs_user_agent(),
				'device'     => wpfs_device_type( isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '' ),
				'user_id'    => get_current_user_id(),
				'created_at' => wpfs_now(),
			),
			$extra
		);
		$wpdb->insert( WPFS_Install::table( 'entries' ), $row ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Plugin-owned custom table; no core API exists.
		return (int) $wpdb->insert_id;
	}

	public static function get( $id ) {
		global $wpdb;
		$table = WPFS_Install::table( 'entries' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore
		return $row ? self::hydrate( $row ) : null;
	}

	private static function hydrate( $row ) {
		$row->id      = (int) $row->id;
		$row->form_id = (int) $row->form_id;
		$row->data    = wpfs_json_decode( $row->data );
		$row->meta    = wpfs_json_decode( $row->meta );
		return $row;
	}

	/**
	 * @param array $args form_id, status (unread|read|starred), search, since, until, limit, offset
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		list( $where, $params ) = self::where( $args );
		$table  = WPFS_Install::table( 'entries' );
		$limit  = isset( $args['limit'] ) ? max( 1, (int) $args['limit'] ) : 20;
		$offset = isset( $args['offset'] ) ? max( 0, (int) $args['offset'] ) : 0;
		$sql    = "SELECT * FROM {$table} {$where} ORDER BY id DESC LIMIT %d OFFSET %d";
		$params[] = $limit;
		$params[] = $offset;
		return array_map( array( __CLASS__, 'hydrate' ), $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) ); // phpcs:ignore
	}

	public static function count( $args = array() ) {
		global $wpdb;
		list( $where, $params ) = self::where( $args );
		$table = WPFS_Install::table( 'entries' );
		$sql   = "SELECT COUNT(*) FROM {$table} {$where}";
		return (int) ( $params ? $wpdb->get_var( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_var( $sql ) ); // phpcs:ignore
	}

	private static function where( $args ) {
		global $wpdb;
		$clauses = array();
		$params  = array();
		if ( ! empty( $args['form_id'] ) ) {
			$clauses[] = 'form_id = %d';
			$params[]  = (int) $args['form_id'];
		}
		if ( ! empty( $args['status'] ) ) {
			if ( 'starred' === $args['status'] ) {
				$clauses[] = 'starred = 1';
			} else {
				$clauses[] = 'status = %s';
				$params[]  = $args['status'];
			}
		}
		if ( ! empty( $args['payment_status'] ) ) {
			$clauses[] = 'payment_status = %s';
			$params[]  = $args['payment_status'];
		}
		if ( ! empty( $args['has_payment'] ) ) {
			$clauses[] = "payment_status <> ''";
		}
		if ( ! empty( $args['email'] ) ) {
			$clauses[] = 'email = %s';
			$params[]  = $args['email'];
		}
		if ( ! empty( $args['since'] ) ) {
			$clauses[] = 'created_at >= %s';
			$params[]  = $args['since'];
		}
		if ( ! empty( $args['until'] ) ) {
			$clauses[] = 'created_at < %s';
			$params[]  = $args['until'];
		}
		if ( ! empty( $args['search'] ) ) {
			$like      = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$clauses[] = '(data LIKE %s OR email LIKE %s OR id = %d)';
			array_push( $params, $like, $like, (int) $args['search'] );
		}
		return array( $clauses ? 'WHERE ' . implode( ' AND ', $clauses ) : '', $params );
	}

	public static function update( $id, array $row ) {
		global $wpdb;
		if ( isset( $row['meta'] ) && is_array( $row['meta'] ) ) {
			$row['meta'] = wp_json_encode( $row['meta'] );
		}
		if ( isset( $row['data'] ) && is_array( $row['data'] ) ) {
			$row['data'] = wp_json_encode( $row['data'] );
		}
		return $wpdb->update( WPFS_Install::table( 'entries' ), $row, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Write to a plugin-owned custom table; nothing to cache.
	}

	public static function merge_meta( $id, array $meta ) {
		$entry = self::get( $id );
		if ( ! $entry ) {
			return;
		}
		self::update( $id, array( 'meta' => array_merge( $entry->meta, $meta ) ) );
	}

	public static function delete( $ids ) {
		global $wpdb;
		foreach ( (array) $ids as $id ) {
			$entry = self::get( $id );
			if ( $entry && wpfs_setting( 'privacy.purge_files', true ) ) {
				self::delete_files( $entry );
			}
			$wpdb->delete( WPFS_Install::table( 'entries' ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Write to a plugin-owned custom table; nothing to cache.
		}
	}

	public static function delete_files( $entry ) {
		$base = trailingslashit( WPFS_Install::upload_dir() );
		foreach ( (array) $entry->data as $value ) {
			if ( is_array( $value ) && isset( $value['files'] ) ) {
				foreach ( $value['files'] as $file ) {
					$path = $base . ltrim( $file['path'], '/' );
					if ( 0 === strpos( realpath( $path ) ?: '', realpath( $base ) ) ) {
						wp_delete_file( $path );
					}
				}
			}
		}
	}

	public static function set_status( $ids, $status ) {
		global $wpdb;
		$table = WPFS_Install::table( 'entries' );
		foreach ( (array) $ids as $id ) {
			$wpdb->update( $table, array( 'status' => $status ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Write to a plugin-owned custom table; nothing to cache.
		}
	}

	public static function toggle_star( $id ) {
		global $wpdb;
		$table = WPFS_Install::table( 'entries' );
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET starred = 1 - starred WHERE id = %d", $id ) ); // phpcs:ignore
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT starred FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore
	}

	/**
	 * Counts per form: array( form_id => array( total, unread ) ).
	 */
	public static function counts_by_form() {
		global $wpdb;
		$table = WPFS_Install::table( 'entries' );
		$rows  = $wpdb->get_results( "SELECT form_id, COUNT(*) AS total, SUM(status = 'unread') AS unread FROM {$table} GROUP BY form_id" ); // phpcs:ignore
		$out   = array();
		foreach ( $rows as $row ) {
			$out[ (int) $row->form_id ] = array(
				'total'  => (int) $row->total,
				'unread' => (int) $row->unread,
			);
		}
		return $out;
	}

	/**
	 * Daily counts for the last N days for sparklines: list of ints oldest→newest.
	 */
	public static function daily_series( $form_id = 0, $days = 14 ) {
		global $wpdb;
		$table  = WPFS_Install::table( 'entries' );
		$since  = gmdate( 'Y-m-d 00:00:00', time() - ( $days - 1 ) * DAY_IN_SECONDS );
		$where  = 'created_at >= %s';
		$params = array( $since );
		if ( $form_id ) {
			$where   .= ' AND form_id = %d';
			$params[] = (int) $form_id;
		}
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT DATE(created_at) AS d, COUNT(*) AS n FROM {$table} WHERE {$where} GROUP BY DATE(created_at)", $params ) ); // phpcs:ignore
		$map    = wp_list_pluck( $rows, 'n', 'd' );
		$series = array();
		for ( $i = $days - 1; $i >= 0; $i-- ) {
			$day      = gmdate( 'Y-m-d', time() - $i * DAY_IN_SECONDS );
			$series[] = isset( $map[ $day ] ) ? (int) $map[ $day ] : 0;
		}
		return $series;
	}

	public static function device_breakdown( $form_id = 0 ) {
		global $wpdb;
		$table = WPFS_Install::table( 'entries' );
		$sql   = "SELECT device, COUNT(*) AS n FROM {$table}" . ( $form_id ? ' WHERE form_id = %d' : '' ) . ' GROUP BY device';
		$rows  = $form_id ? $wpdb->get_results( $wpdb->prepare( $sql, $form_id ) ) : $wpdb->get_results( $sql ); // phpcs:ignore
		$out   = array( 'mobile' => 0, 'desktop' => 0, 'tablet' => 0 );
		foreach ( $rows as $row ) {
			if ( isset( $out[ $row->device ] ) ) {
				$out[ $row->device ] = (int) $row->n;
			}
		}
		return $out;
	}

	public static function avg_duration( $form_id = 0 ) {
		global $wpdb;
		$table = WPFS_Install::table( 'entries' );
		$sql   = "SELECT AVG(duration) AS avg_d, MIN(NULLIF(duration,0)) AS min_d FROM {$table} WHERE duration > 0" . ( $form_id ? ' AND form_id = %d' : '' );
		$row   = $form_id ? $wpdb->get_row( $wpdb->prepare( $sql, $form_id ) ) : $wpdb->get_row( $sql ); // phpcs:ignore
		return array( $row ? (int) round( (float) $row->avg_d ) : 0, $row ? (int) $row->min_d : 0 );
	}

	/**
	 * Fill rate per input field: how many entries contain a non-empty value.
	 * Returns list of array( field, filled, rate ).
	 */
	public static function field_fill_rates( $form ) {
		$entries = self::query( array( 'form_id' => $form->id, 'limit' => 2000 ) );
		$total   = count( $entries );
		$rates   = array();
		foreach ( WPFS_Forms::input_fields( $form ) as $field ) {
			if ( in_array( $field['type'], array( 'hidden' ), true ) ) {
				continue;
			}
			$filled = 0;
			foreach ( $entries as $entry ) {
				$value = isset( $entry->data[ $field['id'] ]['value'] ) ? $entry->data[ $field['id'] ]['value'] : '';
				if ( ( is_array( $value ) && ! empty( $value ) ) || ( ! is_array( $value ) && '' !== trim( (string) $value ) ) ) {
					$filled++;
				}
			}
			$rates[] = array(
				'field'  => $field,
				'filled' => $filled,
				'rate'   => wpfs_percent( $filled, $total ),
			);
		}
		return array( $total, $rates );
	}

	/**
	 * Plain-text value of a stored field for display/export.
	 */
	public static function display_value( $item ) {
		if ( ! is_array( $item ) ) {
			return (string) $item;
		}
		$value = isset( $item['value'] ) ? $item['value'] : '';
		if ( isset( $item['files'] ) ) {
			return implode( ', ', wp_list_pluck( $item['files'], 'url' ) );
		}
		if ( is_array( $value ) ) {
			return implode( ', ', array_map( 'strval', $value ) );
		}
		return (string) $value;
	}
}
