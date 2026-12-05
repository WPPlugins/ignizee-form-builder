<?php
/**
 * Entries & Analytics handlers: bulk status, delete, CSV export, star toggle,
 * plus view helpers shared by admin/views/entries.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Admin_Entries {

	public static function init() {
		add_action( 'wpfs_admin_action_entries_bulk', array( __CLASS__, 'handle_bulk' ) );
		add_action( 'wpfs_admin_action_entry_unread', array( __CLASS__, 'handle_unread' ) );
		add_action( 'wpfs_admin_action_entry_delete', array( __CLASS__, 'handle_delete' ) );
		add_action( 'wpfs_admin_action_entries_export', array( __CLASS__, 'handle_export' ) );
		add_action( 'wp_ajax_wpfs_entry_star', array( __CLASS__, 'ajax_star' ) );
	}

	/* ------------------------------------------------------------------
	 * View helpers
	 * ------------------------------------------------------------------ */

	public static function ranges() {
		return array(
			'7'   => __( 'Last 7 days', 'ignizee-form-builder' ),
			'30'  => __( 'Last 30 days', 'ignizee-form-builder' ),
			'90'  => __( 'Last 90 days', 'ignizee-form-builder' ),
			'all' => __( 'All time', 'ignizee-form-builder' ),
		);
	}

	public static function sanitize_range( $range ) {
		$range = sanitize_key( (string) $range );
		return array_key_exists( $range, self::ranges() ) ? $range : '30';
	}

	/**
	 * GMT lower bound for a range ('' for all time).
	 */
	public static function range_since( $range ) {
		return 'all' === $range ? '' : gmdate( 'Y-m-d H:i:s', time() - (int) $range * DAY_IN_SECONDS );
	}

	/**
	 * Read the current list filter from a request array (GET on views, POST/GET on export).
	 */
	public static function filter_args( array $src ) {
		$status = isset( $src['status'] ) ? sanitize_key( $src['status'] ) : '';
		$range  = self::sanitize_range( isset( $src['range'] ) ? $src['range'] : '30' );
		$args   = array(
			'form_id' => isset( $src['form_id'] ) ? absint( $src['form_id'] ) : 0,
			'status'  => in_array( $status, array( 'unread', 'starred' ), true ) ? $status : '',
			'search'  => isset( $src['s'] ) ? sanitize_text_field( wp_unslash( $src['s'] ) ) : '',
			'since'   => self::range_since( $range ),
		);
		return array( $args, $range );
	}

	public static function format_duration( $seconds ) {
		$seconds = (int) $seconds;
		if ( $seconds <= 0 ) {
			return '—';
		}
		if ( $seconds < 60 ) {
			return $seconds . 's';
		}
		if ( $seconds < 3600 ) {
			return floor( $seconds / 60 ) . 'm ' . ( $seconds % 60 ) . 's';
		}
		return floor( $seconds / 3600 ) . 'h ' . floor( ( $seconds % 3600 ) / 60 ) . 'm';
	}

	/**
	 * Delta badge HTML comparing two counts.
	 */
	public static function delta( $current, $previous ) {
		if ( ! $previous ) {
			return $current ? '<span class="wpfs-delta wpfs-delta--up">' . wpfs_icon( 'trending_up' ) . esc_html__( 'new', 'ignizee-form-builder' ) . '</span>' : '';
		}
		$pct = round( ( $current - $previous ) / $previous * 100, 1 );
		if ( 0.0 === (float) $pct ) {
			return '<span class="wpfs-delta wpfs-delta--flat">0%</span>';
		}
		$up = $pct > 0;
		return '<span class="wpfs-delta wpfs-delta--' . ( $up ? 'up' : 'down' ) . '">' . wpfs_icon( $up ? 'trending_up' : 'trending_down' ) . esc_html( ( $up ? '+' : '' ) . number_format_i18n( $pct, 1 ) . '%' ) . '</span>';
	}

	/**
	 * Contact name + email for an entry.
	 */
	public static function contact( $entry ) {
		$name  = '';
		$email = $entry->email;
		$first = '';
		foreach ( (array) $entry->data as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['type'] ) ) {
				continue;
			}
			$value = isset( $item['value'] ) && is_scalar( $item['value'] ) ? trim( (string) $item['value'] ) : '';
			if ( '' === $value ) {
				continue;
			}
			if ( 'email' === $item['type'] && '' === $email ) {
				$email = $value;
			}
			if ( 'text' === $item['type'] ) {
				$hay = strtolower( ( isset( $item['key'] ) ? $item['key'] : '' ) . ' ' . ( isset( $item['label'] ) ? $item['label'] : '' ) );
				if ( '' === $name && false !== strpos( $hay, 'name' ) && false === strpos( $hay, 'company' ) ) {
					$name = $value;
				}
				if ( '' === $first ) {
					$first = $value;
				}
			}
		}
		if ( '' === $name ) {
			$name = '' !== $email ? strstr( $email, '@', true ) : $first;
		}
		return array( $name, $email );
	}

	public static function initials( $name ) {
		$parts = preg_split( '/[\s._-]+/', trim( (string) $name ) );
		$out   = '';
		foreach ( array_slice( array_filter( $parts ), 0, 2 ) as $p ) {
			$out .= function_exists( 'mb_substr' ) ? mb_substr( $p, 0, 1 ) : substr( $p, 0, 1 );
		}
		$out = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $out ) : strtoupper( $out );
		return '' !== $out ? $out : '?';
	}

	/**
	 * Two most informative columns for a form: first choice field + first number/payment field
	 * (falling back to other short input fields).
	 */
	public static function highlight_fields( $form ) {
		$inputs = WPFS_Forms::input_fields( $form );
		$pick   = array();
		foreach ( array( array( 'select', 'radio' ), array( 'number', 'payment', 'rating' ) ) as $types ) {
			foreach ( $inputs as $f ) {
				if ( in_array( $f['type'], $types, true ) ) {
					$pick[ $f['id'] ] = $f;
					break;
				}
			}
		}
		if ( count( $pick ) < 2 ) {
			// Prefer further choice fields, then other short inputs.
			usort(
				$inputs,
				function ( $a, $b ) {
					$ca = in_array( $a['type'], array( 'select', 'radio', 'checkbox' ), true ) ? 0 : 1;
					$cb = in_array( $b['type'], array( 'select', 'radio', 'checkbox' ), true ) ? 0 : 1;
					return $ca - $cb;
				}
			);
			foreach ( $inputs as $f ) {
				if ( count( $pick ) >= 2 ) {
					break;
				}
				if ( isset( $pick[ $f['id'] ] ) || in_array( $f['type'], array( 'email', 'textarea', 'hidden', 'password', 'consent', 'file' ), true ) ) {
					continue;
				}
				$hay = strtolower( $f['key'] . ' ' . $f['label'] );
				if ( 'text' === $f['type'] && false !== strpos( $hay, 'name' ) && false === strpos( $hay, 'company' ) ) {
					continue;
				}
				$pick[ $f['id'] ] = $f;
			}
		}
		return array_values( $pick );
	}

	/**
	 * First choice value for an entry when no specific form is selected.
	 */
	public static function entry_highlight( $entry ) {
		foreach ( (array) $entry->data as $item ) {
			if ( is_array( $item ) && isset( $item['type'] ) && in_array( $item['type'], array( 'select', 'radio', 'number', 'payment' ), true ) ) {
				$v = WPFS_Entries::display_value( $item );
				if ( '' !== $v ) {
					return array( isset( $item['label'] ) ? $item['label'] : '', $v );
				}
			}
		}
		return array( '', '' );
	}

	/* ------------------------------------------------------------------
	 * Handlers
	 * ------------------------------------------------------------------ */

	/**
	 * Entry ids from the request the user may act on.
	 */
	private static function requested_ids( $cap ) {
		check_admin_referer( 'wpfs_admin' );
		$ids = array();
		if ( isset( $_REQUEST['ids'] ) ) { // phpcs:ignore
			$ids = array_map( 'absint', (array) wp_unslash( $_REQUEST['ids'] ) ); // phpcs:ignore
		} elseif ( isset( $_REQUEST['entry'] ) ) { // phpcs:ignore
			$ids = array( absint( $_REQUEST['entry'] ) ); // phpcs:ignore
		}
		$out = array();
		foreach ( array_unique( array_filter( $ids ) ) as $id ) {
			$entry = WPFS_Entries::get( $id );
			if ( $entry && WPFS_Roles::can_access_form( $entry->form_id, $cap ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	public static function handle_bulk() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( 'wpfs_view_entries' );
		$action = isset( $_POST['bulk_action'] ) ? sanitize_key( $_POST['bulk_action'] ) : ''; // phpcs:ignore
		if ( ! in_array( $action, array( 'read', 'unread', 'delete' ), true ) ) {
			WPFS_Admin::flash( __( 'Choose a bulk action.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		$cap = 'delete' === $action ? 'wpfs_delete_entries' : 'wpfs_view_entries';
		WPFS_Admin::require_cap( $cap );
		$ids = self::requested_ids( $cap );
		if ( ! $ids ) {
			WPFS_Admin::flash( __( 'No entries selected.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		if ( 'delete' === $action ) {
			WPFS_Entries::delete( $ids );
			wpfs_log( 'warning', 'ENTRY-DELETE', 'privacy', sprintf( 'User %s deleted %d entr(ies): %s', wp_get_current_user()->user_login, count( $ids ), implode( ',', $ids ) ) );
			/* translators: %d: count */
			WPFS_Admin::flash( sprintf( _n( '%d entry deleted.', '%d entries deleted.', count( $ids ), 'ignizee-form-builder' ), count( $ids ) ) );
			// The referer may point at a now-deleted entry; drop it.
			$back = wp_get_referer();
			wp_safe_redirect( $back ? remove_query_arg( 'entry', $back ) : wpfs_admin_url( 'wpfs-entries' ) );
			exit;
		}
		WPFS_Entries::set_status( $ids, $action );
		/* translators: 1: count, 2: read|unread */
		WPFS_Admin::flash( sprintf( _n( '%1$d entry marked as %2$s.', '%1$d entries marked as %2$s.', count( $ids ), 'ignizee-form-builder' ), count( $ids ), 'read' === $action ? __( 'read', 'ignizee-form-builder' ) : __( 'unread', 'ignizee-form-builder' ) ) );
	}

	public static function handle_unread() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( 'wpfs_view_entries' );
		$ids = self::requested_ids( 'wpfs_view_entries' );
		if ( ! $ids ) {
			WPFS_Admin::flash( __( 'Entry not found.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		WPFS_Entries::set_status( $ids, 'unread' );
		WPFS_Admin::flash( __( 'Entry marked as unread.', 'ignizee-form-builder' ) );
		// Leave the detail view, otherwise re-opening it would immediately mark it read again.
		$back = wp_get_referer();
		wp_safe_redirect( $back ? remove_query_arg( 'entry', $back ) : wpfs_admin_url( 'wpfs-entries' ) );
		exit;
	}

	public static function handle_delete() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( 'wpfs_delete_entries' );
		$ids = self::requested_ids( 'wpfs_delete_entries' );
		if ( ! $ids ) {
			WPFS_Admin::flash( __( 'Entry not found.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		WPFS_Entries::delete( $ids );
		wpfs_log( 'warning', 'ENTRY-DELETE', 'privacy', sprintf( 'User %s deleted entry #%s', wp_get_current_user()->user_login, implode( ',', $ids ) ) );
		WPFS_Admin::flash( __( 'Entry deleted.', 'ignizee-form-builder' ) );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? remove_query_arg( 'entry', $back ) : wpfs_admin_url( 'wpfs-entries' ) );
		exit;
	}

	/**
	 * Neutralise spreadsheet formula injection.
	 */
	private static function csv_cell( $value ) {
		$value = (string) $value;
		if ( '' !== $value && in_array( $value[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			$value = "'" . $value;
		}
		return $value;
	}

	/**
	 * Column identity used to merge equivalent fields across forms in an all-forms export.
	 */
	private static function column_key( $label, $type ) {
		$label = strtolower( trim( (string) $label ) );
		return 'col:' . ( '' !== $label ? $label : (string) $type ) . '|' . ( 'consent' === $type ? 'consent' : ( in_array( $type, array( 'text', 'email', 'phone' ), true ) ? 'line' : (string) $type ) );
	}

	public static function handle_export() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( 'wpfs_export_entries' );
		list( $args ) = self::filter_args( $_REQUEST ); // Nonce verified above.
		$form = $args['form_id'] ? WPFS_Forms::get( $args['form_id'] ) : null;
		if ( $args['form_id'] && ( ! $form || ! WPFS_Roles::can_access_form( $form->id, 'wpfs_export_entries' ) ) ) {
			WPFS_Admin::flash( __( 'You cannot export entries for this form.', 'ignizee-form-builder' ), 'error' );
			return;
		}

		// Columns: one per input field. Single form → keyed by field id; all forms → union keyed by label + type.
		$columns = array();
		$forms   = $form ? array( $form ) : WPFS_Forms::query( array( 'status' => 'all' ) );
		if ( ! $form ) {
			$forms = array_merge( $forms, WPFS_Forms::query( array( 'status' => 'trash' ) ) );
		}
		$titles = array();
		foreach ( $forms as $f ) {
			$titles[ $f->id ] = $f->title;
			foreach ( WPFS_Forms::input_fields( $f ) as $field ) {
				$col = $form ? $field['id'] : self::column_key( $field['label'], $field['type'] );
				if ( ! isset( $columns[ $col ] ) ) {
					$columns[ $col ] = '' !== $field['label'] ? $field['label'] : ucfirst( $field['type'] );
				}
			}
		}

		$name = 'wpfs-entries-' . ( $form ? $form->id . '-' . sanitize_title( $form->title ) : 'all' ) . '-' . gmdate( 'Y-m-d' ) . '.csv';
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $name ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore -- UTF-8 BOM for Excel.

		$head = array( 'entry_id' );
		if ( ! $form ) {
			$head[] = 'form';
		}
		$head = array_merge( $head, array_values( $columns ), array( 'created_at', 'status', 'payment_status' ) );
		fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), $head ), ',', '"', '\\' );

		$rows   = 0;
		$offset = 0;
		do {
			$batch = WPFS_Entries::query( array_merge( $args, array( 'limit' => 500, 'offset' => $offset ) ) );
			foreach ( $batch as $entry ) {
				if ( ! $form && ! WPFS_Roles::can_access_form( $entry->form_id, 'wpfs_export_entries' ) ) {
					continue;
				}
				$by = array();
				foreach ( (array) $entry->data as $fid => $item ) {
					$col = $form ? $fid : ( is_array( $item ) ? self::column_key( isset( $item['label'] ) ? $item['label'] : '', isset( $item['type'] ) ? $item['type'] : '' ) : $fid );
					if ( ! isset( $by[ $col ] ) ) {
						$by[ $col ] = WPFS_Entries::display_value( $item );
					}
				}
				$line = array( $entry->id );
				if ( ! $form ) {
					$line[] = isset( $titles[ $entry->form_id ] ) ? $titles[ $entry->form_id ] : '#' . $entry->form_id;
				}
				foreach ( array_keys( $columns ) as $col ) {
					$line[] = isset( $by[ $col ] ) ? $by[ $col ] : '';
				}
				$line[] = get_date_from_gmt( $entry->created_at, 'Y-m-d H:i:s' );
				$line[] = $entry->status;
				$line[] = $entry->payment_status;
				fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), $line ), ',', '"', '\\' );
				$rows++;
			}
			$offset += 500;
		} while ( count( $batch ) === 500 );
		fclose( $out ); // phpcs:ignore

		wpfs_log( 'info', 'ENTRY-EXPORT', 'privacy', sprintf( 'User %s exported %d entr(ies) to CSV%s', wp_get_current_user()->user_login, $rows, $form ? ' from form #' . $form->id : '' ), array(), $form ? $form->id : 0 );
		exit;
	}

	public static function ajax_star() {
		check_ajax_referer( 'wpfs_ajax', 'nonce' );
		WPFS_Admin_Ajax::require_cap( 'wpfs_view_entries' );
		$id    = isset( $_POST['entry'] ) ? absint( $_POST['entry'] ) : 0;
		$entry = $id ? WPFS_Entries::get( $id ) : null;
		if ( ! $entry || ! WPFS_Roles::can_access_form( $entry->form_id, 'wpfs_view_entries' ) ) {
			wp_send_json_error( array( 'message' => __( 'Entry not found.', 'ignizee-form-builder' ) ), 404 );
		}
		wp_send_json_success( array( 'starred' => WPFS_Entries::toggle_star( $id ) ) );
	}
}

WPFS_Admin_Entries::init();
