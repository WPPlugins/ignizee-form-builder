<?php
/**
 * Form theme tokens → CSS custom properties.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Styles {

	public static function defaults() {
		return array(
			'preset'           => 'modern',
			'font'             => 'Plus Jakarta Sans',
			'heading_font'     => 'Space Grotesk',
			'label_size'       => 14,
			'input_size'       => 15,
			'uppercase_labels' => false,
			'accent'           => '#2271B1',
			'bg'               => '#FFFFFF',
			'field_bg'         => '#FFFFFF',
			'border'           => '#C3C4C7',
			'text'             => '#1D2327',
			'error'            => '#D63638',
			'success'          => '#008A20',
			'focus_glow'       => '#72AEE6',
			'radius'           => 6,
			'field_height'     => 44,
			'shadow'           => 'none', // none|subtle|inset
			'button_style'     => 'solid', // solid|ghost|gradient|outline
			'button_align'     => 'left', // left|center|full
			'appearance'       => 'light', // light|dark|auto
		);
	}

	public static function presets() {
		return array(
			'modern'    => array(
				'label' => 'WordPress Modern Default',
				'meta'  => 'Core Slate • 6px Radius • Space Grotesk',
				'swatch'=> array( '#1D2327', '#2271B1' ),
				'tokens'=> array( 'accent' => '#2271B1', 'text' => '#1D2327', 'border' => '#C3C4C7', 'bg' => '#FFFFFF', 'field_bg' => '#FFFFFF', 'radius' => 6, 'font' => 'Plus Jakarta Sans', 'heading_font' => 'Space Grotesk', 'appearance' => 'light', 'button_style' => 'solid' ),
			),
			'corporate' => array(
				'label' => 'Clean Corporate Blue',
				'meta'  => 'Structured Blue • 4px Radius • Plus Jakarta',
				'swatch'=> array( '#0F3D6E', '#1E6FD9' ),
				'tokens'=> array( 'accent' => '#1E6FD9', 'text' => '#0F172A', 'border' => '#CBD5E1', 'bg' => '#FFFFFF', 'field_bg' => '#F8FAFC', 'radius' => 4, 'font' => 'Plus Jakarta Sans', 'heading_font' => 'Plus Jakarta Sans', 'appearance' => 'light', 'button_style' => 'solid' ),
			),
			'minimal'   => array(
				'label' => 'Minimalist Slate',
				'meta'  => 'Monochrome • 0px Radius • High Contrast',
				'swatch'=> array( '#111111', '#555555' ),
				'tokens'=> array( 'accent' => '#111111', 'text' => '#111111', 'border' => '#111111', 'bg' => '#FFFFFF', 'field_bg' => '#FFFFFF', 'radius' => 0, 'font' => 'Space Grotesk', 'heading_font' => 'Space Grotesk', 'appearance' => 'light', 'button_style' => 'solid' ),
			),
			'dark'      => array(
				'label' => 'High-Contrast Dark Canvas',
				'meta'  => 'Inverted Onyx • 8px Radius • Bold Glow',
				'swatch'=> array( '#0B1220', '#4F8CFF' ),
				'tokens'=> array( 'accent' => '#4F8CFF', 'text' => '#E5E9F0', 'border' => '#334155', 'bg' => '#0B1220', 'field_bg' => '#111A2C', 'radius' => 8, 'font' => 'Plus Jakarta Sans', 'heading_font' => 'Space Grotesk', 'appearance' => 'dark', 'button_style' => 'solid', 'focus_glow' => '#4F8CFF' ),
			),
			'pastel'    => array(
				'label' => 'Soft Pastel Editorial',
				'meta'  => 'Warm Earth • 16px Radius • System Serif',
				'swatch'=> array( '#7A4E3A', '#E9B99F' ),
				'tokens'=> array( 'accent' => '#B5643C', 'text' => '#3B2A22', 'border' => '#E7D5C8', 'bg' => '#FFF9F4', 'field_bg' => '#FFFFFF', 'radius' => 16, 'font' => 'Georgia', 'heading_font' => 'Georgia', 'appearance' => 'light', 'button_style' => 'solid' ),
			),
		);
	}

	public static function fonts() {
		return array( 'Plus Jakarta Sans', 'Space Grotesk', 'Inter', 'System', 'Georgia' );
	}

	public static function sanitize( $styles ) {
		$styles = (array) $styles;
		$d      = self::defaults();
		$out    = array();
		if ( ! empty( $styles['inherit'] ) ) {
			return array( 'inherit' => true );
		}
		foreach ( $d as $key => $default ) {
			if ( ! array_key_exists( $key, $styles ) ) {
				continue;
			}
			$value = $styles[ $key ];
			switch ( $key ) {
				case 'accent':
				case 'bg':
				case 'field_bg':
				case 'border':
				case 'text':
				case 'error':
				case 'success':
				case 'focus_glow':
					$color = sanitize_hex_color( $value );
					$out[ $key ] = $color ? $color : $default;
					break;
				case 'label_size':
				case 'input_size':
					$out[ $key ] = max( 10, min( 24, (int) $value ) );
					break;
				case 'radius':
					$out[ $key ] = max( 0, min( 32, (int) $value ) );
					break;
				case 'field_height':
					$out[ $key ] = max( 32, min( 64, (int) $value ) );
					break;
				case 'uppercase_labels':
					$out[ $key ] = ! empty( $value ) && 'false' !== $value;
					break;
				case 'font':
				case 'heading_font':
					$out[ $key ] = in_array( $value, self::fonts(), true ) ? $value : $default;
					break;
				case 'preset':
					$out[ $key ] = array_key_exists( $value, self::presets() ) ? $value : 'custom';
					break;
				case 'shadow':
					$out[ $key ] = in_array( $value, array( 'none', 'subtle', 'inset' ), true ) ? $value : 'none';
					break;
				case 'button_style':
					$out[ $key ] = in_array( $value, array( 'solid', 'ghost', 'gradient', 'outline' ), true ) ? $value : 'solid';
					break;
				case 'button_align':
					$out[ $key ] = in_array( $value, array( 'left', 'center', 'full' ), true ) ? $value : 'left';
					break;
				case 'appearance':
					$out[ $key ] = in_array( $value, array( 'light', 'dark', 'auto' ), true ) ? $value : 'light';
					break;
			}
		}
		return $out;
	}

	/**
	 * Effective tokens for a form (form overrides → global → defaults).
	 */
	public static function resolve( $form = null ) {
		$global = array_merge( self::defaults(), (array) wpfs_setting( 'styling', array() ) );
		if ( $form && ! empty( $form->styles ) && empty( $form->styles['inherit'] ) ) {
			return array_merge( $global, $form->styles );
		}
		return $global;
	}

	public static function font_stack( $font ) {
		switch ( $font ) {
			case 'System':
				return '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif';
			case 'Georgia':
				return 'Georgia, "Times New Roman", serif';
			default:
				return '"' . $font . '", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
		}
	}

	public static function css_vars( array $t ) {
		$shadows = array(
			'none'   => 'none',
			'subtle' => '0 1px 2px rgba(29,35,39,.08)',
			'inset'  => 'inset 0 1px 2px rgba(29,35,39,.10)',
		);
		$vars    = array(
			'--wpfs-accent'       => $t['accent'],
			'--wpfs-bg'           => $t['bg'],
			'--wpfs-field-bg'     => $t['field_bg'],
			'--wpfs-border'       => $t['border'],
			'--wpfs-text'         => $t['text'],
			'--wpfs-error'        => $t['error'],
			'--wpfs-success'      => $t['success'],
			'--wpfs-glow'         => $t['focus_glow'],
			'--wpfs-radius'       => (int) $t['radius'] . 'px',
			'--wpfs-field-h'      => (int) $t['field_height'] . 'px',
			'--wpfs-label-sz'     => (int) $t['label_size'] . 'px',
			'--wpfs-input-sz'     => (int) $t['input_size'] . 'px',
			'--wpfs-font'         => self::font_stack( $t['font'] ),
			'--wpfs-heading-font' => self::font_stack( $t['heading_font'] ),
			'--wpfs-shadow'       => isset( $shadows[ $t['shadow'] ] ) ? $shadows[ $t['shadow'] ] : 'none',
		);
		$css = '';
		foreach ( $vars as $name => $value ) {
			$css .= $name . ':' . $value . ';';
		}
		return $css;
	}

	/**
	 * Whether any of the given fonts ships locally in assets/fonts (no third-party requests).
	 */
	public static function uses_bundled_fonts( array $fonts ) {
		return (bool) array_intersect( $fonts, array( 'Plus Jakarta Sans', 'Space Grotesk', 'Inter' ) );
	}
}
