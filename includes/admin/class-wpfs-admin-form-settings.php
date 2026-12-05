<?php
/**
 * Settings & Logic screen (per-form settings): save handler, AJAX helpers, assets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Admin_Form_Settings {

	/**
	 * Settings keys owned by each tab. Saving a tab only replaces these keys.
	 * Keys listed in LIST_KEYS become empty lists when nothing is submitted (all rows removed).
	 */
	const TAB_KEYS = array(
		'general'       => array( 'heading', 'eyebrow', 'description', 'submit_label', 'store_entries', 'limits' ),
		'notifications' => array( 'notifications' ),
		'confirmations' => array( 'success_type', 'success_message', 'redirect_url', 'redirect_page', 'hide_after_submit' ),
		'logic'         => array( 'branching' ),
		'spam'          => array( 'spam' ),
		'payments'      => array( 'payment' ),
	);

	const LIST_KEYS = array( 'notifications', 'branching' );

	public static function init() {
		add_action( 'wpfs_admin_action_save_form_settings', array( __CLASS__, 'save' ) );
		add_action( 'wpfs_admin_enqueue', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Shared page assets for the Settings & Logic and Payments screens.
	 */
	public static function enqueue( $page ) {
		if ( ! in_array( $page, array( 'wpfs-form-settings', 'wpfs-payments' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'wpfs-admin-b', WPFS_URL . 'assets/css/admin-b.css', array( 'wpfs-admin' ), WPFS_VERSION );
		wp_enqueue_script( 'wpfs-admin-b', WPFS_URL . 'assets/js/admin-b.js', array( 'jquery', 'wpfs-admin' ), WPFS_VERSION, true );
		wp_localize_script(
			'wpfs-admin-b',
			'WPFSB',
			array(
				'i18n' => array(
					'removeRow' => __( 'Remove this item?', 'ignizee-form-builder' ),
				),
			)
		);
	}

	/**
	 * POST: save one tab of a form's settings, merged onto what is stored.
	 */
	public static function save() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( 'wpfs_edit_forms' );
		$form_id = isset( $_POST['form_id'] ) ? (int) $_POST['form_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification -- verified by router.
		$tab     = isset( $_POST['tab'] ) ? sanitize_key( $_POST['tab'] ) : ''; // phpcs:ignore
		$form    = $form_id ? WPFS_Forms::get( $form_id ) : null;
		if ( ! $form || ! WPFS_Roles::can_access_form( $form_id ) ) {
			WPFS_Admin::flash( __( 'Form not found or you cannot edit it.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		if ( ! isset( self::TAB_KEYS[ $tab ] ) ) {
			WPFS_Admin::flash( __( 'Unknown settings section.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		// Raw values; WPFS_Forms::sanitize_settings() sanitizes every key on update.
		$submitted = isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array(); // phpcs:ignore

		$settings = self::merge_tab( $form->settings, $submitted, $tab );

		WPFS_Forms::update( $form_id, array( 'settings' => $settings ) );
		/* translators: %s: form title */
		WPFS_Admin::flash( sprintf( __( 'Settings saved for “%s”.', 'ignizee-form-builder' ), esc_html( $form->title ) ) );

		wp_safe_redirect( wpfs_admin_url( 'wpfs-form-settings', array( 'form_id' => $form_id, 'tab' => $tab ) ) );
		exit;
	}

	/**
	 * Replace the keys owned by $tab in $stored with the submitted values.
	 */
	public static function merge_tab( array $stored, array $submitted, $tab ) {
		foreach ( self::TAB_KEYS[ $tab ] as $key ) {
			if ( in_array( $key, self::LIST_KEYS, true ) ) {
				$stored[ $key ] = isset( $submitted[ $key ] ) && is_array( $submitted[ $key ] ) ? array_values( $submitted[ $key ] ) : array();
				if ( 'branching' === $key ) {
					foreach ( $stored[ $key ] as $i => $rule ) {
						$stored[ $key ][ $i ]['actions'] = isset( $rule['actions'] ) && is_array( $rule['actions'] ) ? array_values( $rule['actions'] ) : array();
					}
				}
				continue;
			}
			if ( ! array_key_exists( $key, $submitted ) ) {
				continue;
			}
			if ( is_array( $submitted[ $key ] ) && isset( $stored[ $key ] ) && is_array( $stored[ $key ] ) ) {
				// Nested sections (limits, spam, payment): merge one level deeper.
				foreach ( $submitted[ $key ] as $sub => $value ) {
					$stored[ $key ][ $sub ] = $value;
				}
			} else {
				$stored[ $key ] = $submitted[ $key ];
			}
		}
		return $stored;
	}

	/* ------------------------------------------------------------------
	 * View helpers.
	 * ------------------------------------------------------------------ */

	/**
	 * id => "Label (type)" for input fields, optionally filtered by type.
	 */
	public static function field_options( $form, $types = array(), $empty = '' ) {
		$out = array();
		if ( '' !== $empty ) {
			$out[''] = $empty;
		}
		foreach ( WPFS_Forms::input_fields( $form ) as $field ) {
			if ( $types && ! in_array( $field['type'], $types, true ) ) {
				continue;
			}
			$out[ $field['id'] ] = ( $field['label'] ? $field['label'] : $field['id'] ) . ' (' . $field['type'] . ')';
		}
		return $out;
	}
}

WPFS_Admin_Form_Settings::init();
