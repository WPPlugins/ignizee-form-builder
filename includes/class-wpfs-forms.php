<?php
/**
 * Form repository. Forms are stored as JSON schemas in {prefix}wpfs_forms.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Forms {

	const STATUSES = array( 'published', 'draft', 'trash' );

	/**
	 * Field types the builder and renderer understand.
	 */
	public static function field_types() {
		return array(
			'standard' => array(
				'label' => __( 'Standard Fields', 'ignizee-form-builder' ),
				'icon'  => 'text_fields',
				'types' => array(
					'text'     => array( 'Text Field', 'short_text' ),
					'email'    => array( 'Email', 'alternate_email' ),
					'phone'    => array( 'Phone', 'call' ),
					'number'   => array( 'Number', 'pin' ),
					'textarea' => array( 'Paragraph', 'notes' ),
					'select'   => array( 'Dropdown', 'arrow_drop_down_circle' ),
					'checkbox' => array( 'Checkboxes', 'check_box' ),
					'radio'    => array( 'Multi Choice', 'radio_button_checked' ),
				),
			),
			'advanced' => array(
				'label' => __( 'Advanced Schema', 'ignizee-form-builder' ),
				'icon'  => 'hub',
				'types' => array(
					'file'     => array( 'File Upload', 'upload_file' ),
					'date'     => array( 'Date / Time', 'calendar_month' ),
					'address'  => array( 'Address', 'location_on' ),
					'url'      => array( 'Website URL', 'language' ),
					'rating'   => array( 'Rating Stars', 'star' ),
					'password' => array( 'Password', 'password' ),
					'hidden'   => array( 'Hidden', 'visibility_off' ),
					'consent'  => array( 'GDPR Consent', 'verified_user' ),
				),
			),
			'layout'   => array(
				'label' => __( 'Layout & Flow', 'ignizee-form-builder' ),
				'icon'  => 'account_tree',
				'types' => array(
					'step'    => array( 'Step Break', 'view_week' ),
					'divider' => array( 'Divider', 'horizontal_rule' ),
					'html'    => array( 'HTML / Shortcode', 'code' ),
				),
			),
			'payment'  => array(
				'label' => __( 'Payment', 'ignizee-form-builder' ),
				'icon'  => 'credit_card',
				'types' => array(
					'payment' => array( 'Payment Amount', 'payments' ),
				),
			),
		);
	}

	/**
	 * Types that collect no user input.
	 */
	public static function non_input_types() {
		return array( 'step', 'divider', 'html' );
	}

	public static function default_settings() {
		return array(
			'heading'          => '',
			'description'      => '',
			'eyebrow'          => '',
			'submit_label'     => __( 'Submit', 'ignizee-form-builder' ),
			'success_type'     => 'message', // message|redirect|page
			'success_message'  => __( 'Thanks! Your submission has been received.', 'ignizee-form-builder' ),
			'redirect_url'     => '',
			'redirect_page'    => 0,
			'hide_after_submit'=> true,
			'store_entries'    => true,
			'notifications'    => array(
				array(
					'id'       => 'notify_admin',
					'enabled'  => true,
					'name'     => __( 'Admin Email Notification', 'ignizee-form-builder' ),
					'to'       => '{admin_email}',
					'subject'  => __( 'New entry: {form_title}', 'ignizee-form-builder' ),
					'from_name'=> '',
					'reply_to' => '',
					'message'  => '{all_fields}',
				),
			),
			'branching'        => array(), // [{id, field, operator, value, actions:[{type:email|tag, value}]}]
			'payment'          => array(
				'enabled'      => false,
				'gateway'      => 'stripe', // stripe|zoho
				'amount_type'  => 'field', // field|fixed
				'amount_field' => '',
				'fixed_amount' => '',
				'email_field'  => '',
				'name_field'   => '',
				'description'  => '',
				'recurring'    => false,
				'interval'     => 'month',
				'trial_days'   => 0,
			),
			'spam'             => array(
				'honeypot' => true,
				'captcha'  => true,
			),
			'limits'           => array(
				'max_entries'   => 0,
				'require_login' => false,
				'closed_message'=> __( 'This form is no longer accepting submissions.', 'ignizee-form-builder' ),
			),
		);
	}

	public static function get( $id ) {
		global $wpdb;
		$table = WPFS_Install::table( 'forms' );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore
		return $row ? self::hydrate( $row ) : null;
	}

	private static function hydrate( $row ) {
		$row->id       = (int) $row->id;
		$row->views    = (int) $row->views;
		$row->fields   = wpfs_json_decode( $row->fields );
		$raw           = wpfs_json_decode( $row->settings );
		$row->settings = array_replace_recursive( self::default_settings(), $raw );
		// Lists must not be merged index-by-index with the defaults.
		foreach ( array( 'notifications', 'branching' ) as $list ) {
			if ( isset( $raw[ $list ] ) && is_array( $raw[ $list ] ) ) {
				$row->settings[ $list ] = array_values( $raw[ $list ] );
			}
		}
		$row->styles = wpfs_json_decode( $row->styles );
		return $row;
	}

	/**
	 * @param array $args status, search, limit, offset, orderby
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$table  = WPFS_Install::table( 'forms' );
		$where  = array();
		$params = array();
		if ( ! empty( $args['status'] ) && 'all' !== $args['status'] ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		} else {
			$where[] = "status <> 'trash'";
		}
		if ( ! empty( $args['search'] ) ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '(title LIKE %s OR id = %d)';
			$params[] = $like;
			$params[] = (int) $args['search'];
		}
		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . ' ORDER BY updated_at DESC';
		if ( ! empty( $args['limit'] ) ) {
			$sql     .= ' LIMIT %d OFFSET %d';
			$params[] = (int) $args['limit'];
			$params[] = isset( $args['offset'] ) ? (int) $args['offset'] : 0;
		}
		$rows = $params ? $wpdb->get_results( $wpdb->prepare( $sql, $params ) ) : $wpdb->get_results( $sql ); // phpcs:ignore
		return array_map( array( __CLASS__, 'hydrate' ), $rows );
	}

	public static function count_by_status() {
		global $wpdb;
		$table  = WPFS_Install::table( 'forms' );
		$rows   = $wpdb->get_results( "SELECT status, COUNT(*) AS n FROM {$table} GROUP BY status" ); // phpcs:ignore
		$counts = array( 'published' => 0, 'draft' => 0, 'trash' => 0 );
		foreach ( $rows as $row ) {
			$counts[ $row->status ] = (int) $row->n;
		}
		$counts['all'] = $counts['published'] + $counts['draft'];
		return $counts;
	}

	public static function create( $title, $fields = array(), $settings = array(), $styles = array(), $status = 'draft' ) {
		global $wpdb;
		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Plugin-owned custom table; no core API exists.
			WPFS_Install::table( 'forms' ),
			array(
				'title'      => $title ? $title : __( 'Untitled Form', 'ignizee-form-builder' ),
				'status'     => in_array( $status, self::STATUSES, true ) ? $status : 'draft',
				'fields'     => wp_json_encode( self::sanitize_fields( $fields ) ),
				'settings'   => wp_json_encode( self::sanitize_settings( $settings ) ),
				'styles'     => wp_json_encode( WPFS_Styles::sanitize( $styles ) ),
				'author_id'  => get_current_user_id(),
				'created_at' => wpfs_now(),
				'updated_at' => wpfs_now(),
			)
		);
		return (int) $wpdb->insert_id;
	}

	public static function update( $id, $data ) {
		global $wpdb;
		$row = array( 'updated_at' => wpfs_now() );
		if ( isset( $data['title'] ) ) {
			$row['title'] = sanitize_text_field( $data['title'] );
		}
		if ( isset( $data['status'] ) && in_array( $data['status'], self::STATUSES, true ) ) {
			$row['status'] = $data['status'];
		}
		if ( isset( $data['fields'] ) ) {
			$row['fields'] = wp_json_encode( self::sanitize_fields( $data['fields'] ) );
		}
		if ( isset( $data['settings'] ) ) {
			$row['settings'] = wp_json_encode( self::sanitize_settings( $data['settings'] ) );
		}
		if ( isset( $data['styles'] ) ) {
			$row['styles'] = wp_json_encode( WPFS_Styles::sanitize( $data['styles'] ) );
		}
		$table = WPFS_Install::table( 'forms' );
		if ( isset( $data['fields'] ) ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET revision = revision + 1 WHERE id = %d", $id ) ); // phpcs:ignore
		}
		return false !== $wpdb->update( $table, $row, array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Write to a plugin-owned custom table; nothing to cache.
	}

	public static function delete( $id ) {
		global $wpdb;
		$wpdb->delete( WPFS_Install::table( 'forms' ), array( 'id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Write to a plugin-owned custom table; nothing to cache.
		$wpdb->delete( WPFS_Install::table( 'entries' ), array( 'form_id' => (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Write to a plugin-owned custom table; nothing to cache.
	}

	public static function duplicate( $id ) {
		$form = self::get( $id );
		if ( ! $form ) {
			return 0;
		}
		/* translators: %s: form title */
		return self::create( sprintf( __( '%s (Copy)', 'ignizee-form-builder' ), $form->title ), $form->fields, $form->settings, $form->styles, 'draft' );
	}

	public static function increment_views( $id ) {
		global $wpdb;
		$table = WPFS_Install::table( 'forms' );
		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET views = views + 1 WHERE id = %d", $id ) ); // phpcs:ignore
	}

	/**
	 * Return the input fields only (excludes layout blocks).
	 */
	public static function input_fields( $form ) {
		$fields = is_object( $form ) ? $form->fields : $form;
		return array_values(
			array_filter(
				(array) $fields,
				function ( $f ) {
					return isset( $f['type'] ) && ! in_array( $f['type'], WPFS_Forms::non_input_types(), true );
				}
			)
		);
	}

	public static function find_field( $form, $field_id ) {
		foreach ( (array) $form->fields as $field ) {
			if ( isset( $field['id'] ) && $field['id'] === $field_id ) {
				return $field;
			}
		}
		return null;
	}

	/**
	 * First email-type field id, used for reply-to/payment defaults.
	 */
	public static function first_field_of_type( $form, $type ) {
		foreach ( (array) $form->fields as $field ) {
			if ( isset( $field['type'] ) && $type === $field['type'] ) {
				return $field['id'];
			}
		}
		return '';
	}

	public static function sanitize_fields( $fields ) {
		$types = array();
		foreach ( self::field_types() as $group ) {
			$types = array_merge( $types, array_keys( $group['types'] ) );
		}
		$clean = array();
		$seen  = array();
		foreach ( (array) $fields as $field ) {
			if ( ! is_array( $field ) || empty( $field['type'] ) || ! in_array( $field['type'], $types, true ) ) {
				continue;
			}
			$id = isset( $field['id'] ) ? sanitize_key( $field['id'] ) : '';
			if ( '' === $id || isset( $seen[ $id ] ) ) {
				$id = wpfs_uid();
			}
			$seen[ $id ] = true;
			$item        = array(
				'id'          => $id,
				'type'        => $field['type'],
				'label'       => isset( $field['label'] ) ? sanitize_text_field( $field['label'] ) : '',
				'key'         => isset( $field['key'] ) && '' !== $field['key'] ? sanitize_key( $field['key'] ) : $id,
				'placeholder' => isset( $field['placeholder'] ) ? sanitize_text_field( $field['placeholder'] ) : '',
				'help'        => isset( $field['help'] ) ? sanitize_text_field( $field['help'] ) : '',
				'required'    => ! empty( $field['required'] ),
				'width'       => isset( $field['width'] ) && 'half' === $field['width'] ? 'half' : 'full',
				'css'         => isset( $field['css'] ) ? implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $field['css'] ) ) ) : '',
				'default'     => isset( $field['default'] ) ? sanitize_text_field( $field['default'] ) : '',
				'min'         => isset( $field['min'] ) && '' !== $field['min'] ? (float) $field['min'] : '',
				'max'         => isset( $field['max'] ) && '' !== $field['max'] ? (float) $field['max'] : '',
			);
			if ( in_array( $field['type'], array( 'select', 'checkbox', 'radio' ), true ) ) {
				$item['options'] = array();
				foreach ( (array) ( isset( $field['options'] ) ? $field['options'] : array() ) as $opt ) {
					$label = is_array( $opt ) ? ( isset( $opt['label'] ) ? $opt['label'] : '' ) : $opt;
					$value = is_array( $opt ) && isset( $opt['value'] ) && '' !== $opt['value'] ? $opt['value'] : $label;
					if ( '' === trim( (string) $label ) ) {
						continue;
					}
					$item['options'][] = array(
						'label' => sanitize_text_field( $label ),
						'value' => sanitize_text_field( $value ),
					);
				}
				$item['layout'] = isset( $field['layout'] ) && in_array( $field['layout'], array( 'stack', 'inline', 'cards' ), true ) ? $field['layout'] : 'stack';
			}
			if ( 'file' === $field['type'] ) {
				$item['file_types'] = isset( $field['file_types'] ) ? preg_replace( '/[^a-z0-9,]/', '', strtolower( $field['file_types'] ) ) : 'pdf,doc,docx,jpg,jpeg,png';
				$item['max_mb']     = isset( $field['max_mb'] ) ? max( 1, min( 100, (int) $field['max_mb'] ) ) : 10;
			}
			if ( 'html' === $field['type'] ) {
				$item['html'] = isset( $field['html'] ) ? wp_kses_post( $field['html'] ) : '';
			}
			if ( 'rating' === $field['type'] ) {
				$item['max'] = $item['max'] ? (int) $item['max'] : 5;
			}
			if ( 'payment' === $field['type'] ) {
				$item['amount_mode'] = isset( $field['amount_mode'] ) && 'user' === $field['amount_mode'] ? 'user' : 'fixed';
				$item['amount']      = isset( $field['amount'] ) ? (float) $field['amount'] : 0;
			}
			if ( 'consent' === $field['type'] && '' === $item['label'] ) {
				$item['label'] = wpfs_setting( 'privacy.consent_label' );
			}
			$item['logic'] = WPFS_Conditional::sanitize_logic( isset( $field['logic'] ) ? $field['logic'] : array() );
			$clean[]       = $item;
		}
		return $clean;
	}

	public static function sanitize_settings( $settings ) {
		$s   = array_replace_recursive( self::default_settings(), (array) $settings );
		$out = array(
			'heading'           => sanitize_text_field( $s['heading'] ),
			'description'       => sanitize_textarea_field( $s['description'] ),
			'eyebrow'           => sanitize_text_field( $s['eyebrow'] ),
			'submit_label'      => sanitize_text_field( $s['submit_label'] ),
			'success_type'      => in_array( $s['success_type'], array( 'message', 'redirect', 'page' ), true ) ? $s['success_type'] : 'message',
			'success_message'   => wp_kses_post( $s['success_message'] ),
			'redirect_url'      => esc_url_raw( $s['redirect_url'] ),
			'redirect_page'     => (int) $s['redirect_page'],
			'hide_after_submit' => ! empty( $s['hide_after_submit'] ),
			'store_entries'     => ! empty( $s['store_entries'] ),
			'notifications'     => array(),
			'branching'         => array(),
			'payment'           => array(),
			'spam'              => array(
				'honeypot' => ! empty( $s['spam']['honeypot'] ),
				'captcha'  => ! empty( $s['spam']['captcha'] ),
			),
			'limits'            => array(
				'max_entries'    => max( 0, (int) $s['limits']['max_entries'] ),
				'require_login'  => ! empty( $s['limits']['require_login'] ),
				'closed_message' => sanitize_text_field( $s['limits']['closed_message'] ),
			),
		);

		// Lists come straight from the submitted settings, not merged with defaults.
		$raw_notifications = isset( $settings['notifications'] ) ? (array) $settings['notifications'] : $s['notifications'];
		foreach ( $raw_notifications as $n ) {
			$out['notifications'][] = array(
				'id'        => isset( $n['id'] ) && $n['id'] ? sanitize_key( $n['id'] ) : wpfs_uid( 'notify_' ),
				'enabled'   => ! empty( $n['enabled'] ),
				'name'      => sanitize_text_field( isset( $n['name'] ) ? $n['name'] : '' ),
				'to'        => sanitize_text_field( isset( $n['to'] ) ? $n['to'] : '' ),
				'subject'   => sanitize_text_field( isset( $n['subject'] ) ? $n['subject'] : '' ),
				'from_name' => sanitize_text_field( isset( $n['from_name'] ) ? $n['from_name'] : '' ),
				'reply_to'  => sanitize_text_field( isset( $n['reply_to'] ) ? $n['reply_to'] : '' ),
				'message'   => wp_kses_post( isset( $n['message'] ) ? $n['message'] : '' ),
			);
		}
		$raw_branching = isset( $settings['branching'] ) ? (array) $settings['branching'] : array();
		foreach ( $raw_branching as $rule ) {
			$actions = array();
			foreach ( (array) ( isset( $rule['actions'] ) ? $rule['actions'] : array() ) as $action ) {
				if ( empty( $action['value'] ) ) {
					continue;
				}
				$actions[] = array(
					'type'  => isset( $action['type'] ) && in_array( $action['type'], array( 'email', 'tag', 'redirect' ), true ) ? $action['type'] : 'email',
					'value' => sanitize_text_field( $action['value'] ),
				);
			}
			if ( empty( $rule['field'] ) ) {
				continue;
			}
			$out['branching'][] = array(
				'id'       => isset( $rule['id'] ) && $rule['id'] ? sanitize_key( $rule['id'] ) : wpfs_uid( 'rule_' ),
				'field'    => sanitize_key( $rule['field'] ),
				'operator' => WPFS_Conditional::sanitize_operator( isset( $rule['operator'] ) ? $rule['operator'] : 'is' ),
				'value'    => sanitize_text_field( isset( $rule['value'] ) ? $rule['value'] : '' ),
				'actions'  => $actions,
			);
		}

		$p              = $s['payment'];
		$out['payment'] = array(
			'enabled'      => ! empty( $p['enabled'] ),
			'gateway'      => isset( $p['gateway'] ) && in_array( $p['gateway'], WPFS_Payments::GATEWAYS, true ) ? $p['gateway'] : 'stripe',
			'amount_type'  => 'fixed' === $p['amount_type'] ? 'fixed' : 'field',
			'amount_field' => sanitize_key( $p['amount_field'] ),
			'fixed_amount' => '' === $p['fixed_amount'] ? '' : (float) $p['fixed_amount'],
			'email_field'  => sanitize_key( $p['email_field'] ),
			'name_field'   => sanitize_key( $p['name_field'] ),
			'description'  => sanitize_text_field( $p['description'] ),
			'recurring'    => ! empty( $p['recurring'] ),
			'interval'     => in_array( $p['interval'], array( 'day', 'week', 'month', 'year' ), true ) ? $p['interval'] : 'month',
			'trial_days'   => max( 0, (int) $p['trial_days'] ),
		);
		return $out;
	}

	public static function shortcode( $id ) {
		return '[wpfs_form id="' . (int) $id . '"]';
	}
}
