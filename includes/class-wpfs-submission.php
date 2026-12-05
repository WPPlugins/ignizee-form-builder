<?php
/**
 * Submission pipeline: spam → validation → uploads → entry → routing → notifications → payment.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Submission {

	public static function init() {
		add_action( 'wp_ajax_wpfs_submit', array( __CLASS__, 'handle_ajax' ) );
		add_action( 'wp_ajax_nopriv_wpfs_submit', array( __CLASS__, 'handle_ajax' ) );
		add_action( 'admin_post_wpfs_submit', array( __CLASS__, 'handle_post' ) );
		add_action( 'admin_post_nopriv_wpfs_submit', array( __CLASS__, 'handle_post' ) );
		add_action( 'wp_ajax_wpfs_nonce', array( __CLASS__, 'ajax_nonce' ) );
		add_action( 'wp_ajax_nopriv_wpfs_nonce', array( __CLASS__, 'ajax_nonce' ) );
	}

	/**
	 * Fresh submit nonce for the front-end script (keeps cached pages working: a nonce printed in
	 * cached HTML would eventually expire). Never cached.
	 */
	public static function ajax_nonce() {
		nocache_headers();
		wp_send_json_success( array( 'nonce' => wp_create_nonce( 'wpfs_submit' ) ) );
	}

	public static function handle_ajax() {
		check_ajax_referer( 'wpfs_submit', '_wpfs_nonce', false );
		$post   = wp_unslash( $_POST );
		$result = self::process( $post, $_FILES );
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
					'errors'  => is_array( $data ) && isset( $data['fields'] ) ? $data['fields'] : array(),
				),
				200
			);
		}
		wp_send_json_success( $result );
	}

	/**
	 * No-JS fallback: process then redirect back with a flash message.
	 */
	public static function handle_post() {
		check_admin_referer( 'wpfs_submit', '_wpfs_nonce' );
		$post    = wp_unslash( $_POST );
		$form_id = isset( $post['wpfs_form_id'] ) ? (int) $post['wpfs_form_id'] : 0;
		$back    = isset( $post['wpfs_referer'] ) ? esc_url_raw( $post['wpfs_referer'] ) : home_url( '/' );
		$back    = wp_validate_redirect( $back, home_url( '/' ) );
		$result  = self::process( $post, $_FILES );
		$key      = strtolower( wp_generate_password( 12, false ) );
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			set_transient( 'wpfs_flash_' . $key, array( 'success' => false, 'message' => $result->get_error_message(), 'errors' => is_array( $data ) && isset( $data['fields'] ) ? array_values( $data['fields'] ) : array() ), 10 * MINUTE_IN_SECONDS );
		} else {
			if ( ! empty( $result['redirect'] ) ) {
				wp_redirect( $result['redirect'] ); // phpcs:ignore -- may be Stripe Checkout, a Zoho payment link or a configured URL
				exit;
			}
			set_transient( 'wpfs_flash_' . $key, array( 'success' => true, 'message' => $result['message'] ), 10 * MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( wpfs_flash_url( $back, $form_id, $key ) );
		exit;
	}

	/**
	 * @return array|WP_Error array( message, redirect, entry_id )
	 */
	public static function process( array $post, array $files ) {
		$form_id = isset( $post['wpfs_form_id'] ) ? (int) $post['wpfs_form_id'] : 0;
		$form    = WPFS_Forms::get( $form_id );
		if ( ! $form || 'trash' === $form->status || ( 'published' !== $form->status && ! current_user_can( 'wpfs_edit_forms' ) ) ) {
			return new WP_Error( 'wpfs_form', __( 'This form is not available.', 'ignizee-form-builder' ) );
		}
		$limits = $form->settings['limits'];
		if ( ! empty( $limits['require_login'] ) && ! is_user_logged_in() ) {
			return new WP_Error( 'wpfs_login', __( 'Please log in to submit this form.', 'ignizee-form-builder' ) );
		}
		if ( ! empty( $limits['max_entries'] ) && WPFS_Entries::count( array( 'form_id' => $form->id ) ) >= (int) $limits['max_entries'] ) {
			return new WP_Error( 'wpfs_closed', $limits['closed_message'] );
		}

		$raw    = isset( $post['wpfs'] ) && is_array( $post['wpfs'] ) ? $post['wpfs'] : array();
		$values = array();
		foreach ( WPFS_Forms::input_fields( $form ) as $field ) {
			$values[ $field['id'] ] = isset( $raw[ $field['id'] ] ) ? $raw[ $field['id'] ] : '';
		}

		$spam = WPFS_Spam::check( $form, $post, $values );
		if ( is_wp_error( $spam ) ) {
			return $spam;
		}

		$errors = array();
		$data   = array();
		foreach ( WPFS_Forms::input_fields( $form ) as $field ) {
			if ( ! WPFS_Conditional::is_visible( $field, $values ) ) {
				continue; // Hidden by logic: neither validated nor stored.
			}
			$result = self::validate_field( $field, $values[ $field['id'] ], $files );
			if ( is_wp_error( $result ) ) {
				$errors[ $field['id'] ] = $result->get_error_message();
				continue;
			}
			if ( null === $result ) {
				continue;
			}
			$data[ $field['id'] ] = array_merge(
				array(
					'label' => $field['label'] ? $field['label'] : ucfirst( $field['type'] ),
					'type'  => $field['type'],
					'key'   => $field['key'],
				),
				$result
			);
		}

		$errors = apply_filters( 'wpfs_validation_errors', $errors, $form, $data );
		if ( $errors ) {
			return new WP_Error( 'wpfs_invalid', __( 'Please correct the highlighted fields.', 'ignizee-form-builder' ), array( 'fields' => $errors ) );
		}

		// Uploads happen only after validation passes.
		foreach ( $data as $field_id => $item ) {
			if ( 'file' === $item['type'] && ! empty( $item['_upload'] ) ) {
				$stored = self::store_upload( $item['_upload'], $form->id );
				if ( is_wp_error( $stored ) ) {
					return new WP_Error( 'wpfs_invalid', $stored->get_error_message(), array( 'fields' => array( $field_id => $stored->get_error_message() ) ) );
				}
				$data[ $field_id ]['files'] = array( $stored );
				$data[ $field_id ]['value'] = $stored['name'];
				unset( $data[ $field_id ]['_upload'] );
			}
		}

		$data = apply_filters( 'wpfs_entry_data', $data, $form->id, $form );

		$rendered = WPFS_Spam::verify_token( $form->id, isset( $post['wpfs_token'] ) ? $post['wpfs_token'] : '' );
		$page_url = isset( $post['wpfs_referer'] ) ? esc_url_raw( $post['wpfs_referer'] ) : '';
		$email    = '';
		foreach ( $data as $item ) {
			if ( 'email' === $item['type'] && is_email( $item['value'] ) ) {
				$email = $item['value'];
				break;
			}
		}

		// Conditional routing rules.
		$extra_to = array();
		$tags     = array();
		$redirect = '';
		$flat     = array();
		foreach ( $data as $id => $item ) {
			$flat[ $id ] = $item['value'];
		}
		foreach ( (array) $form->settings['branching'] as $rule ) {
			$actual = isset( $flat[ $rule['field'] ] ) ? $flat[ $rule['field'] ] : '';
			if ( ! WPFS_Conditional::compare( $actual, $rule['operator'], $rule['value'] ) ) {
				continue;
			}
			foreach ( $rule['actions'] as $action ) {
				if ( 'email' === $action['type'] && is_email( $action['value'] ) ) {
					$extra_to[] = $action['value'];
				} elseif ( 'tag' === $action['type'] ) {
					$tags[] = $action['value'];
				} elseif ( 'redirect' === $action['type'] ) {
					$redirect = esc_url_raw( $action['value'] );
				}
			}
		}

		$meta = array(
			'page_url' => $page_url,
			'tags'     => array_values( array_unique( $tags ) ),
			'revision' => isset( $form->revision ) ? (int) $form->revision : 1,
		);

		$entry_id = 0;
		if ( ! empty( $form->settings['store_entries'] ) || ! empty( $form->settings['payment']['enabled'] ) ) {
			$entry_id = WPFS_Entries::create(
				$form->id,
				$data,
				$meta,
				array(
					'email'    => $email,
					'duration' => $rendered ? max( 0, time() - $rendered ) : 0,
				)
			);
		}

		WPFS_Spam::record_submission();
		do_action( 'wpfs_entry_saved', $entry_id, $form, $data );

		$extra = array( 'page_url' => $page_url );
		WPFS_Mailer::send_notifications( $form, $entry_id, $data, $extra_to, $extra );

		do_action( 'wpfs_after_submission', $entry_id, $form, $data );

		// Payment hand-off.
		if ( ! empty( $form->settings['payment']['enabled'] ) && WPFS_Payments::is_configured( WPFS_Payments::gateway( $form ) ) && WPFS_Payments::amount_for( $form, $data ) > 0 ) {
			$url = WPFS_Payments::create_checkout( $form, $entry_id, $data, $page_url ? $page_url : home_url( '/' ) );
			if ( is_wp_error( $url ) ) {
				return new WP_Error( 'wpfs_payment', __( 'We saved your submission but could not start the payment. Please contact us.', 'ignizee-form-builder' ) );
			}
			return array( 'message' => __( 'Redirecting to secure checkout…', 'ignizee-form-builder' ), 'redirect' => $url, 'entry_id' => $entry_id );
		}

		$s       = $form->settings;
		$message = WPFS_Mailer::smart_tags( $s['success_message'], $form, $data, $entry_id, true, $extra );
		if ( wpfs_setting( 'payments.offline_enabled' ) && ! empty( $s['payment']['enabled'] ) && wpfs_setting( 'payments.offline_text' ) ) {
			$message .= '<div class="wpfs-offline">' . wpautop( esc_html( wpfs_setting( 'payments.offline_text' ) ) ) . '</div>';
		}
		if ( ! $redirect ) {
			if ( 'redirect' === $s['success_type'] && $s['redirect_url'] ) {
				$redirect = $s['redirect_url'];
			} elseif ( 'page' === $s['success_type'] && $s['redirect_page'] ) {
				$redirect = get_permalink( $s['redirect_page'] );
			}
		}

		return array(
			'message'  => wp_kses_post( $message ),
			'redirect' => $redirect ? $redirect : '',
			'entry_id' => $entry_id,
			'hide'     => ! empty( $s['hide_after_submit'] ),
		);
	}

	/**
	 * Validate and normalise one field value.
	 *
	 * @return array|null|WP_Error array( value => … ) or null to skip storing.
	 */
	private static function validate_field( array $field, $value, array $files ) {
		$type     = $field['type'];
		$required = ! empty( $field['required'] );
		$label    = $field['label'] ? $field['label'] : __( 'This field', 'ignizee-form-builder' );

		if ( 'file' === $type ) {
			$key  = 'wpfs_file_' . $field['id'];
			$file = isset( $files[ $key ] ) ? $files[ $key ] : null;
			if ( ! $file || UPLOAD_ERR_NO_FILE === $file['error'] ) {
				return $required ? new WP_Error( 'req', __( 'Please attach a file.', 'ignizee-form-builder' ) ) : null;
			}
			if ( UPLOAD_ERR_OK !== $file['error'] ) {
				return new WP_Error( 'upload', __( 'The file failed to upload.', 'ignizee-form-builder' ) );
			}
			if ( $file['size'] > (int) $field['max_mb'] * MB_IN_BYTES ) {
				/* translators: %d: MB */
				return new WP_Error( 'size', sprintf( __( 'File exceeds the %d MB limit.', 'ignizee-form-builder' ), $field['max_mb'] ) );
			}
			$allowed = array_filter( explode( ',', $field['file_types'] ) );
			$check   = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'] );
			$ext     = $check['ext'] ? strtolower( $check['ext'] ) : '';
			if ( ! $ext || ! in_array( $ext, $allowed, true ) ) {
				wpfs_log( 'warning', 'UPLOAD-MIME', 'submission', sprintf( 'Restricted file extension blocked: "%s"', sanitize_file_name( $file['name'] ) ), array( 'file' => sanitize_file_name( $file['name'] ) ) );
				return new WP_Error( 'type', __( 'This file type is not allowed.', 'ignizee-form-builder' ) );
			}
			return array( 'value' => sanitize_file_name( $file['name'] ), '_upload' => array_merge( $file, array( 'ext' => $ext ) ) );
		}

		if ( 'address' === $type ) {
			$parts = array();
			foreach ( array( 'street', 'city', 'state', 'zip', 'country' ) as $part ) {
				$parts[ $part ] = isset( $value[ $part ] ) ? sanitize_text_field( $value[ $part ] ) : '';
			}
			if ( $required && '' === $parts['street'] ) {
				return new WP_Error( 'req', __( 'This field is required.', 'ignizee-form-builder' ) );
			}
			$joined = trim( implode( ', ', array_filter( $parts ) ) );
			return array( 'value' => $joined, 'parts' => $parts );
		}

		if ( 'checkbox' === $type ) {
			$value   = array_values( array_filter( array_map( 'sanitize_text_field', (array) $value ), 'strlen' ) );
			$allowed = wp_list_pluck( $field['options'], 'value' );
			$value   = array_values( array_intersect( $value, $allowed ) );
			if ( $required && empty( $value ) ) {
				return new WP_Error( 'req', __( 'Please select at least one option.', 'ignizee-form-builder' ) );
			}
			return array( 'value' => $value );
		}

		if ( is_array( $value ) ) {
			$value = '';
		}
		$value = 'textarea' === $type ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		$value = trim( $value );

		if ( 'payment' === $type && 'fixed' === $field['amount_mode'] ) {
			return array( 'value' => (string) (float) $field['amount'] );
		}

		if ( '' === $value ) {
			if ( $required || 'consent' === $type && $required ) {
				return new WP_Error( 'req', 'consent' === $type ? __( 'You must accept to continue.', 'ignizee-form-builder' ) : __( 'This field is required.', 'ignizee-form-builder' ) );
			}
			return array( 'value' => '' );
		}

		switch ( $type ) {
			case 'email':
				if ( ! is_email( $value ) ) {
					return new WP_Error( 'email', __( 'Please enter a valid email address.', 'ignizee-form-builder' ) );
				}
				$value = sanitize_email( $value );
				break;
			case 'url':
				if ( ! wp_http_validate_url( $value ) && ! wp_http_validate_url( 'https://' . $value ) ) {
					return new WP_Error( 'url', __( 'Please enter a valid URL.', 'ignizee-form-builder' ) );
				}
				$value = esc_url_raw( preg_match( '#^https?://#i', $value ) ? $value : 'https://' . $value );
				break;
			case 'number':
			case 'payment':
				if ( ! is_numeric( $value ) ) {
					return new WP_Error( 'number', __( 'Please enter a valid number.', 'ignizee-form-builder' ) );
				}
				if ( '' !== $field['min'] && (float) $value < (float) $field['min'] ) {
					/* translators: %s: minimum */
					return new WP_Error( 'min', sprintf( __( 'Minimum value is %s.', 'ignizee-form-builder' ), $field['min'] ) );
				}
				if ( '' !== $field['max'] && (float) $value > (float) $field['max'] ) {
					/* translators: %s: maximum */
					return new WP_Error( 'max', sprintf( __( 'Maximum value is %s.', 'ignizee-form-builder' ), $field['max'] ) );
				}
				break;
			case 'phone':
				if ( ! preg_match( '/^[0-9+\-\s().]{5,25}$/', $value ) ) {
					return new WP_Error( 'phone', __( 'Please enter a valid phone number.', 'ignizee-form-builder' ) );
				}
				break;
			case 'date':
				if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ) {
					return new WP_Error( 'date', __( 'Please enter a valid date.', 'ignizee-form-builder' ) );
				}
				break;
			case 'select':
			case 'radio':
				if ( ! in_array( $value, wp_list_pluck( $field['options'], 'value' ), true ) ) {
					return new WP_Error( 'option', __( 'Please choose a valid option.', 'ignizee-form-builder' ) );
				}
				break;
			case 'rating':
				$value = (string) max( 1, min( (int) ( $field['max'] ? $field['max'] : 5 ), (int) $value ) );
				break;
			case 'text':
			case 'textarea':
			case 'password':
				$len = function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value );
				if ( '' !== $field['min'] && $len < (int) $field['min'] ) {
					/* translators: %d: characters */
					return new WP_Error( 'min', sprintf( __( 'Please enter at least %d characters.', 'ignizee-form-builder' ), $field['min'] ) );
				}
				if ( '' !== $field['max'] && $len > (int) $field['max'] ) {
					/* translators: %d: characters */
					return new WP_Error( 'max', sprintf( __( 'Please enter no more than %d characters.', 'ignizee-form-builder' ), $field['max'] ) );
				}
				if ( 'password' === $type ) {
					$value = wp_hash_password( $value ); // Never store plain-text passwords.
				}
				break;
		}

		$custom = apply_filters( 'wpfs_validate_field', true, $value, $field );
		if ( is_wp_error( $custom ) ) {
			return $custom;
		}
		return array( 'value' => $value );
	}

	private static function store_upload( array $file, $form_id ) {
		$sub  = gmdate( 'Y/m' );
		$dir  = trailingslashit( WPFS_Install::upload_dir() ) . $sub;
		if ( ! wp_mkdir_p( $dir ) ) {
			return new WP_Error( 'upload', __( 'Upload directory is not writable.', 'ignizee-form-builder' ) );
		}
		$name   = sanitize_file_name( pathinfo( $file['name'], PATHINFO_FILENAME ) );
		$target = wp_unique_filename( $dir, $form_id . '-' . wp_generate_password( 10, false ) . '-' . $name . '.' . $file['ext'] );

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		// Point core's uploader at the protected FormForge directory for this one file.
		$url        = trailingslashit( WPFS_Install::upload_url() ) . $sub; // Resolved outside the filter to avoid recursion.
		$upload_dir = function ( $dirs ) use ( $dir, $url, $sub ) {
			$dirs['path']   = $dir;
			$dirs['url']    = $url;
			$dirs['subdir'] = '/' . $sub;
			return $dirs;
		};
		add_filter( 'upload_dir', $upload_dir );
		$moved = wp_handle_upload(
			array_intersect_key( $file, array_flip( array( 'name', 'type', 'tmp_name', 'error', 'size' ) ) ),
			array(
				'test_form'                => false,
				'unique_filename_callback' => function () use ( $target ) {
					return $target;
				},
			)
		);
		remove_filter( 'upload_dir', $upload_dir );
		if ( empty( $moved['file'] ) || ! empty( $moved['error'] ) ) {
			return new WP_Error( 'upload', __( 'The file could not be saved.', 'ignizee-form-builder' ) );
		}
		return array(
			'name' => sanitize_file_name( $file['name'] ),
			'path' => $sub . '/' . $target,
			'url'  => trailingslashit( WPFS_Install::upload_url() ) . $sub . '/' . $target,
			'size' => (int) $file['size'],
		);
	}
}
