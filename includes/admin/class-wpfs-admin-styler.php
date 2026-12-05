<?php
/**
 * Theme Studio save handler.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Admin_Styler {

	public static function init() {
		add_action( 'wpfs_admin_action_save_styles', array( __CLASS__, 'save' ) );
	}

	public static function save() {
		check_admin_referer( 'wpfs_admin' );
		$form_id = isset( $_POST['form_id'] ) ? (int) $_POST['form_id'] : 0; // phpcs:ignore -- nonce checked by router
		$reset   = ! empty( $_POST['reset'] ); // phpcs:ignore
		$raw     = isset( $_POST['styles'] ) ? (array) wp_unslash( $_POST['styles'] ) : array(); // phpcs:ignore

		if ( ! $form_id ) {
			WPFS_Admin::require_cap( 'wpfs_manage_settings' );
			$styles = $reset ? WPFS_Styles::defaults() : array_merge( WPFS_Styles::defaults(), WPFS_Styles::sanitize( $raw ) );
			WPFS_Settings::set( 'styling', $styles );
			WPFS_Admin::flash( $reset ? __( 'Global theme reset to defaults.', 'ignizee-form-builder' ) : __( 'Global theme saved. Forms without their own theme now use it.', 'ignizee-form-builder' ) );
			return;
		}

		if ( ! WPFS_Roles::can_access_form( $form_id ) ) {
			wp_die( esc_html__( 'You cannot edit this form.', 'ignizee-form-builder' ), 403 );
		}
		if ( $reset || ! empty( $_POST['inherit'] ) ) { // phpcs:ignore
			WPFS_Forms::update( $form_id, array( 'styles' => array( 'inherit' => true ) ) );
			WPFS_Admin::flash( __( 'This form now follows the global theme.', 'ignizee-form-builder' ) );
			return;
		}
		WPFS_Forms::update( $form_id, array( 'styles' => $raw ) );
		WPFS_Admin::flash( __( 'Form theme saved.', 'ignizee-form-builder' ) );
	}
}

WPFS_Admin_Styler::init();
