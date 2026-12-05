<?php
/**
 * Conditional logic evaluation (mirrors assets/js/frontend.js).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Conditional {

	public static function operators() {
		return array(
			'is'           => __( 'Equals', 'ignizee-form-builder' ),
			'is_not'       => __( 'Does not equal', 'ignizee-form-builder' ),
			'contains'     => __( 'Contains', 'ignizee-form-builder' ),
			'not_contains' => __( 'Does not contain', 'ignizee-form-builder' ),
			'gt'           => __( 'Greater than', 'ignizee-form-builder' ),
			'lt'           => __( 'Less than', 'ignizee-form-builder' ),
			'empty'        => __( 'Is empty', 'ignizee-form-builder' ),
			'not_empty'    => __( 'Is not empty', 'ignizee-form-builder' ),
		);
	}

	public static function sanitize_operator( $op ) {
		return array_key_exists( $op, self::operators() ) ? $op : 'is';
	}

	public static function sanitize_logic( $logic ) {
		$logic = is_array( $logic ) ? $logic : array();
		$rules = array();
		foreach ( (array) ( isset( $logic['rules'] ) ? $logic['rules'] : array() ) as $rule ) {
			if ( empty( $rule['field'] ) ) {
				continue;
			}
			$rules[] = array(
				'field'    => sanitize_key( $rule['field'] ),
				'operator' => self::sanitize_operator( isset( $rule['operator'] ) ? $rule['operator'] : 'is' ),
				'value'    => sanitize_text_field( isset( $rule['value'] ) ? $rule['value'] : '' ),
			);
		}
		return array(
			'enabled' => ! empty( $logic['enabled'] ) && ! empty( $rules ),
			'action'  => isset( $logic['action'] ) && 'hide' === $logic['action'] ? 'hide' : 'show',
			'match'   => isset( $logic['match'] ) && 'any' === $logic['match'] ? 'any' : 'all',
			'rules'   => $rules,
		);
	}

	public static function compare( $actual, $operator, $expected ) {
		$values = is_array( $actual ) ? array_map( 'strval', $actual ) : array( (string) $actual );
		$joined = strtolower( implode( ', ', $values ) );
		$exp    = strtolower( (string) $expected );
		switch ( $operator ) {
			case 'is':
				return in_array( $exp, array_map( 'strtolower', $values ), true );
			case 'is_not':
				return ! in_array( $exp, array_map( 'strtolower', $values ), true );
			case 'contains':
				return '' !== $exp && false !== strpos( $joined, $exp );
			case 'not_contains':
				return '' === $exp || false === strpos( $joined, $exp );
			case 'gt':
				return is_numeric( $values[0] ) && (float) $values[0] > (float) $expected;
			case 'lt':
				return is_numeric( $values[0] ) && (float) $values[0] < (float) $expected;
			case 'empty':
				return '' === trim( $joined );
			case 'not_empty':
				return '' !== trim( $joined );
		}
		return false;
	}

	/**
	 * @param array $values field_id => raw submitted value
	 */
	public static function rules_match( array $rules, $match, array $values ) {
		if ( empty( $rules ) ) {
			return true;
		}
		$results = array();
		foreach ( $rules as $rule ) {
			$actual    = isset( $values[ $rule['field'] ] ) ? $values[ $rule['field'] ] : '';
			$results[] = self::compare( $actual, $rule['operator'], $rule['value'] );
		}
		return 'any' === $match ? in_array( true, $results, true ) : ! in_array( false, $results, true );
	}

	/**
	 * Whether a field is visible given the submitted values.
	 */
	public static function is_visible( array $field, array $values ) {
		if ( empty( $field['logic']['enabled'] ) ) {
			return true;
		}
		$matched = self::rules_match( $field['logic']['rules'], $field['logic']['match'], $values );
		return 'show' === $field['logic']['action'] ? $matched : ! $matched;
	}
}
