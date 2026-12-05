<?php
/**
 * Custom capabilities and the role capability matrix.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Roles {

	public static function caps() {
		return array(
			'wpfs_manage_settings'     => array( __( 'Manage Plugin Settings', 'ignizee-form-builder' ), '' ),
			'wpfs_create_forms'        => array( __( 'Create & Design Forms', 'ignizee-form-builder' ), '' ),
			'wpfs_edit_forms'          => array( __( 'Edit Any Form', 'ignizee-form-builder' ), '' ),
			'wpfs_delete_forms'        => array( __( 'Delete Forms', 'ignizee-form-builder' ), '' ),
			'wpfs_view_entries'        => array( __( 'View Entry Submissions', 'ignizee-form-builder' ), '' ),
			'wpfs_export_entries'      => array( __( 'Export Submissions (CSV)', 'ignizee-form-builder' ), 'PII GATE' ),
			'wpfs_delete_entries'      => array( __( 'Delete / Purge Entries', 'ignizee-form-builder' ), '' ),
			'wpfs_view_logs'           => array( __( 'View Error & Diagnostics Logs', 'ignizee-form-builder' ), '' ),
			'wpfs_manage_payments'     => array( __( 'Manage Payment Gateways & API Keys', 'ignizee-form-builder' ), 'CRITICAL' ),
		);
	}

	public static function grant_defaults() {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array_keys( self::caps() ) as $cap ) {
				$admin->add_cap( $cap );
			}
		}
	}

	/**
	 * Roles shown in the matrix (administrator is always full access).
	 */
	public static function roles() {
		$roles = wp_roles()->roles;
		$out   = array();
		foreach ( $roles as $slug => $role ) {
			if ( in_array( $slug, array( 'subscriber', 'customer' ), true ) ) {
				continue;
			}
			$out[ $slug ] = translate_user_role( $role['name'] );
		}
		return $out;
	}

	/**
	 * @param array $matrix role => array( cap => bool )
	 */
	public static function save_matrix( array $matrix ) {
		$changes = array();
		foreach ( self::roles() as $slug => $name ) {
			if ( 'administrator' === $slug ) {
				continue;
			}
			$role = get_role( $slug );
			if ( ! $role ) {
				continue;
			}
			foreach ( array_keys( self::caps() ) as $cap ) {
				$want = ! empty( $matrix[ $slug ][ $cap ] );
				$has  = $role->has_cap( $cap );
				if ( $want && ! $has ) {
					$role->add_cap( $cap );
					$changes[] = sprintf( 'granted %s to %s', $cap, $slug );
				} elseif ( ! $want && $has ) {
					$role->remove_cap( $cap );
					$changes[] = sprintf( 'revoked %s from %s', $cap, $slug );
				}
			}
		}
		foreach ( $changes as $change ) {
			$user = wp_get_current_user();
			wpfs_log( 'info', 'CAP-CHANGE', 'access', sprintf( 'User %s %s', $user->user_login, $change ), array( 'ip' => wpfs_stored_ip() ) );
		}
		return $changes;
	}

	public static function reset() {
		foreach ( self::roles() as $slug => $name ) {
			$role = get_role( $slug );
			if ( ! $role || 'administrator' === $slug ) {
				continue;
			}
			foreach ( array_keys( self::caps() ) as $cap ) {
				$role->remove_cap( $cap );
			}
		}
		self::grant_defaults();
		wpfs_log( 'warning', 'CAP-RESET', 'access', 'Role capabilities reset to defaults' );
	}

	/**
	 * Whether the current user can act on a given form, honouring form-level isolation overrides.
	 */
	public static function can_access_form( $form_id, $cap = 'wpfs_edit_forms' ) {
		if ( ! current_user_can( $cap ) ) {
			return false;
		}
		$overrides = (array) wpfs_setting( 'access.form_overrides', array() );
		if ( isset( $overrides[ $form_id ] ) && $overrides[ $form_id ] && ! current_user_can( 'manage_options' ) ) {
			$user = wp_get_current_user();
			return in_array( $overrides[ $form_id ], (array) $user->roles, true );
		}
		return true;
	}
}
