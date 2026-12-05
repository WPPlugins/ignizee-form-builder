<?php
/**
 * Shared admin AJAX endpoints (builder save, quick toggles).
 * Area-specific endpoints live in includes/admin/*.php and use WPFS_Admin_Ajax::check().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Admin_Ajax {

	public static function init() {
		$actions = array( 'save_form', 'form_status', 'render_preview' );
		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_wpfs_' . $action, array( __CLASS__, $action ) );
		}
	}

	/**
	 * Capability gate for AJAX handlers. Every handler calls check_ajax_referer( 'wpfs_ajax', 'nonce' )
	 * itself first (it stops execution on failure), then this.
	 */
	public static function require_cap( $cap ) {
		if ( ! current_user_can( $cap ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do that.', 'ignizee-form-builder' ) ), 403 );
		}
	}

	/**
	 * Decode a JSON string POST param into an array.
	 */
	public static function json_param( $key ) {
		check_ajax_referer( 'wpfs_ajax', 'nonce' );
		$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- JSON-decoded, then sanitized by the callers.
		return wpfs_json_decode( $raw );
	}

	/**
	 * Builder save: title, fields, settings (partial), status.
	 */
	public static function save_form() {
		check_ajax_referer( 'wpfs_ajax', 'nonce' );
		self::require_cap( 'wpfs_edit_forms' );
		$form_id = isset( $_POST['form_id'] ) ? (int) $_POST['form_id'] : 0;
		$title   = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$fields  = self::json_param( 'fields' );
		$partial = self::json_param( 'settings' );
		$status  = isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] ) : '';

		if ( ! $form_id ) {
			self::require_cap( 'wpfs_create_forms' );
			$form_id = WPFS_Forms::create( $title, $fields );
		} elseif ( ! WPFS_Roles::can_access_form( $form_id ) ) {
			wp_send_json_error( array( 'message' => __( 'You cannot edit this form.', 'ignizee-form-builder' ) ), 403 );
		}

		$form = WPFS_Forms::get( $form_id );
		if ( ! $form ) {
			wp_send_json_error( array( 'message' => __( 'Form not found.', 'ignizee-form-builder' ) ), 404 );
		}

		// Builder only edits a subset of settings; merge onto what is stored.
		$settings = $form->settings;
		foreach ( array( 'heading', 'description', 'eyebrow', 'submit_label' ) as $key ) {
			if ( isset( $partial[ $key ] ) ) {
				$settings[ $key ] = $partial[ $key ];
			}
		}
		$data = array(
			'title'    => $title ? $title : $form->title,
			'fields'   => $fields,
			'settings' => $settings,
		);
		if ( in_array( $status, array( 'published', 'draft' ), true ) ) {
			$data['status'] = $status;
		}
		WPFS_Forms::update( $form_id, $data );
		$form = WPFS_Forms::get( $form_id );

		wp_send_json_success(
			array(
				'form_id'   => $form_id,
				'status'    => $form->status,
				'revision'  => (int) $form->revision,
				'fields'    => $form->fields,
				'shortcode' => WPFS_Forms::shortcode( $form_id ),
				'saved_at'  => wp_date( get_option( 'time_format' ) ),
			)
		);
	}

	public static function form_status() {
		check_ajax_referer( 'wpfs_ajax', 'nonce' );
		self::require_cap( 'wpfs_edit_forms' );
		$form_id = isset( $_POST['form_id'] ) ? (int) $_POST['form_id'] : 0;
		$status  = isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] ) : '';
		if ( ! in_array( $status, array( 'published', 'draft' ), true ) || ! WPFS_Roles::can_access_form( $form_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'ignizee-form-builder' ) ) );
		}
		WPFS_Forms::update( $form_id, array( 'status' => $status ) );
		wp_send_json_success( array( 'status' => $status ) );
	}

	/**
	 * Server-rendered preview HTML for a form (used by styler/settings live preview).
	 */
	public static function render_preview() {
		check_ajax_referer( 'wpfs_ajax', 'nonce' );
		self::require_cap( 'wpfs_edit_forms' );
		$form_id = isset( $_POST['form_id'] ) ? (int) $_POST['form_id'] : 0;
		$styles  = WPFS_Styles::sanitize( self::json_param( 'styles' ) );
		wp_send_json_success( array( 'html' => WPFS_Renderer::render( $form_id, array( 'preview' => true, 'styles' => $styles ) ) ) );
	}
}
