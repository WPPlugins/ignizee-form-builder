<?php
/**
 * Frontend form rendering: shortcode, preview page, assets.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Renderer {

	private static $assets_needed = false;
	private static $fonts         = array();
	private static $captcha       = false;

	public static function init() {
		add_shortcode( 'wpfs_form', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
		add_action( 'template_redirect', array( __CLASS__, 'maybe_preview' ) );
	}

	public static function register_assets() {
		wp_register_style( 'wpfs-frontend', WPFS_URL . 'assets/css/frontend.css', array(), WPFS_VERSION );
		wp_register_script( 'wpfs-frontend', WPFS_URL . 'assets/js/frontend.js', array(), WPFS_VERSION, true );
		wp_localize_script(
			'wpfs-frontend',
			'WPFS',
			array(
				'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
				'captcha'  => wpfs_setting( 'spam.provider', 'none' ),
				'siteKey'  => self::captcha_site_key(),
				'i18n'     => array(
					'required' => __( 'This field is required.', 'ignizee-form-builder' ),
					'email'    => __( 'Please enter a valid email address.', 'ignizee-form-builder' ),
					'url'      => __( 'Please enter a valid URL.', 'ignizee-form-builder' ),
					'number'   => __( 'Please enter a valid number.', 'ignizee-form-builder' ),
					/* translators: %d: minimum number of characters */
					'min'      => __( 'Please enter at least %d characters.', 'ignizee-form-builder' ),
					/* translators: %d: maximum number of characters */
					'max'      => __( 'Please enter no more than %d characters.', 'ignizee-form-builder' ),
					'error'    => __( 'Something went wrong. Please try again.', 'ignizee-form-builder' ),
					'sending'  => __( 'Sending…', 'ignizee-form-builder' ),
				),
			)
		);
		if ( ! wpfs_setting( 'general.conditional_enqueue', true ) ) {
			self::enqueue();
		}
	}

	private static function captcha_site_key() {
		switch ( wpfs_setting( 'spam.provider', 'none' ) ) {
			case 'turnstile':
				return wpfs_setting( 'spam.turnstile_site' );
			case 'recaptcha':
				return wpfs_setting( 'spam.recaptcha_site' );
			case 'hcaptcha':
				return wpfs_setting( 'spam.hcaptcha_site' );
		}
		return '';
	}

	public static function enqueue() {
		if ( ! wp_script_is( 'wpfs-frontend', 'registered' ) ) {
			self::register_assets();
		}
		if ( 'none' !== wpfs_setting( 'general.css_mode', 'full' ) ) {
			wp_enqueue_style( 'wpfs-frontend' );
		}
		wp_enqueue_script( 'wpfs-frontend' );
	}

	private static function enqueue_captcha() {
		$provider = wpfs_setting( 'spam.provider', 'none' );
		$key      = self::captcha_site_key();
		if ( self::$captcha || ! $key ) {
			return;
		}
		self::$captcha = true;
		if ( 'turnstile' === $provider ) {
			wp_enqueue_script( 'wpfs-turnstile', 'https://challenges.cloudflare.com/turnstile/v0/api.js', array(), null, true ); // phpcs:ignore
		} elseif ( 'recaptcha' === $provider ) {
			wp_enqueue_script( 'wpfs-recaptcha', 'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $key ), array(), null, true ); // phpcs:ignore
		} elseif ( 'hcaptcha' === $provider ) {
			wp_enqueue_script( 'wpfs-hcaptcha', 'https://js.hcaptcha.com/1/api.js', array(), null, true ); // phpcs:ignore
		}
	}

	public static function shortcode( $atts ) {
		$atts = shortcode_atts( array( 'id' => 0, 'title' => 'true' ), $atts );
		return self::render( (int) $atts['id'], array( 'show_title' => 'false' !== $atts['title'] ) );
	}

	/**
	 * Render a form.
	 *
	 * @param array $opts show_title, preview (bool: render in admin without counting views), styles (override tokens)
	 */
	public static function render( $form_id, $opts = array() ) {
		$opts = array_merge( array( 'show_title' => true, 'preview' => false, 'styles' => null ), $opts );
		$form = WPFS_Forms::get( $form_id );
		if ( ! $form || 'trash' === $form->status ) {
			return current_user_can( 'wpfs_edit_forms' ) ? '<p class="wpfs-form-notice">' . esc_html__( 'FormForge: form not found.', 'ignizee-form-builder' ) . '</p>' : '';
		}
		$is_editor = current_user_can( 'wpfs_edit_forms' );
		if ( 'published' !== $form->status && ! $is_editor && ! $opts['preview'] ) {
			return '';
		}

		self::enqueue();
		if ( ! $opts['preview'] ) {
			WPFS_Forms::increment_views( $form->id );
		}

		$tokens = $opts['styles'] ? array_merge( WPFS_Styles::resolve( $form ), $opts['styles'] ) : WPFS_Styles::resolve( $form );
		if ( wpfs_setting( 'general.load_fonts', true ) && ! $opts['preview'] ) {
			if ( WPFS_Styles::uses_bundled_fonts( array( $tokens['font'], $tokens['heading_font'] ) ) ) {
				wp_enqueue_style( 'wpfs-fonts', WPFS_URL . 'assets/css/fonts.css', array(), WPFS_VERSION );
			}
		}

		$closed = self::closed_reason( $form );
		$s      = $form->settings;
		$classes = array(
			'wpfs-wrap',
			'wpfs-appearance-' . $tokens['appearance'],
			'wpfs-button-' . $tokens['button_style'],
			'wpfs-button-align-' . $tokens['button_align'],
		);
		if ( ! empty( $tokens['uppercase_labels'] ) ) {
			$classes[] = 'wpfs-upper';
		}
		if ( 'base' === wpfs_setting( 'general.css_mode', 'full' ) ) {
			$classes[] = 'wpfs-base';
		}

		ob_start();
		echo '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" id="wpfs-form-' . esc_attr( $form->id ) . '" style="' . esc_attr( WPFS_Styles::css_vars( $tokens ) ) . '">';
		if ( 'published' !== $form->status && $is_editor && ! $opts['preview'] ) {
			echo '<p class="wpfs-admin-notice">' . esc_html__( 'Draft form — only visible to editors.', 'ignizee-form-builder' ) . '</p>';
		}

		if ( $opts['show_title'] && ( $s['heading'] || $s['description'] || $s['eyebrow'] ) ) {
			echo '<div class="wpfs-form-head">';
			if ( $s['eyebrow'] ) {
				echo '<div class="wpfs-eyebrow">' . esc_html( $s['eyebrow'] ) . '</div>';
			}
			if ( $s['heading'] ) {
				echo '<h2 class="wpfs-form-title">' . esc_html( $s['heading'] ) . '</h2>';
			}
			if ( $s['description'] ) {
				echo '<p class="wpfs-desc">' . esc_html( $s['description'] ) . '</p>';
			}
			echo '</div>';
		}

		if ( $closed && ! $opts['preview'] ) {
			echo '<div class="wpfs-message wpfs-message--info">' . esc_html( $closed ) . '</div></div>';
			return ob_get_clean();
		}

		$flash = self::flash_message( $form->id );
		if ( $flash ) {
			echo wp_kses( $flash, wpfs_allowed_html() );
			if ( ! empty( $s['hide_after_submit'] ) && false !== strpos( $flash, 'wpfs-message--success' ) ) {
				echo '</div>';
				return ob_get_clean();
			}
		}

		$pages = self::paginate( $form->fields );
		$multi = count( $pages ) > 1;
		$token = WPFS_Spam::issue_token( $form->id );

		echo '<form class="wpfs-form" method="post" enctype="multipart/form-data" novalidate action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-form-id="' . esc_attr( $form->id ) . '" data-pages="' . count( $pages ) . '"' . ( $opts['preview'] ? ' data-preview="1"' : '' ) . '>';
		echo '<input type="hidden" name="action" value="wpfs_submit">';
		echo '<input type="hidden" name="wpfs_form_id" value="' . esc_attr( $form->id ) . '">';
		echo '<input type="hidden" name="wpfs_token" value="' . esc_attr( $token ) . '">';
		echo '<input type="hidden" name="_wpfs_nonce" value="' . esc_attr( wp_create_nonce( 'wpfs_submit' ) ) . '">';
		echo '<input type="hidden" name="wpfs_referer" value="' . esc_attr( self::current_url() ) . '">';

		if ( wpfs_setting( 'spam.honeypot', true ) && ! empty( $s['spam']['honeypot'] ) ) {
			echo '<div class="wpfs-hp" aria-hidden="true"><label>' . esc_html__( 'Leave this field empty', 'ignizee-form-builder' ) . '<input type="text" name="wpfs_hp_website" value="" tabindex="-1" autocomplete="off"></label></div>';
		}

		if ( $multi ) {
			echo '<div class="wpfs-progress" aria-hidden="true">';
			foreach ( $pages as $i => $page ) {
				echo '<span class="wpfs-progress__step' . ( 0 === $i ? ' is-active' : '' ) . '"><i></i><b>' . esc_html( $page['title'] ? $page['title'] : sprintf( /* translators: %d step */ __( 'Step %d', 'ignizee-form-builder' ), $i + 1 ) ) . '</b></span>';
			}
			echo '</div>';
		}

		foreach ( $pages as $i => $page ) {
			echo '<div class="wpfs-step" data-page="' . esc_attr( $i ) . '"' . ( $i > 0 ? ' hidden' : '' ) . '><div class="wpfs-fields">';
			foreach ( $page['fields'] as $field ) {
				echo wp_kses( self::field( $field, $form ), wpfs_allowed_html() );
			}
			echo '</div></div>';
		}

		if ( ! empty( $s['spam']['captcha'] ) ) {
			echo wp_kses( self::captcha_markup( $form ), wpfs_allowed_html() );
		}

		echo '<div class="wpfs-actions">';
		if ( $multi ) {
			echo '<button type="button" class="wpfs-button wpfs-button--secondary wpfs-prev" hidden>' . esc_html__( 'Back', 'ignizee-form-builder' ) . '</button>';
			echo '<button type="button" class="wpfs-button wpfs-next">' . esc_html__( 'Next', 'ignizee-form-builder' ) . '</button>';
		}
		echo '<button type="submit" class="wpfs-button wpfs-submit"' . ( $multi ? ' hidden' : '' ) . '>' . esc_html( $s['submit_label'] ? $s['submit_label'] : __( 'Submit', 'ignizee-form-builder' ) ) . '</button>';
		echo '</div>';
		echo '<div class="wpfs-response" role="status" aria-live="polite"></div>';
		echo '</form></div>';

		return ob_get_clean();
	}

	/**
	 * Split fields into pages at "step" blocks. Each page: title, fields.
	 */
	public static function paginate( $fields ) {
		$pages   = array( array( 'title' => '', 'fields' => array() ) );
		$current = 0;
		foreach ( (array) $fields as $field ) {
			if ( 'step' === $field['type'] ) {
				if ( empty( $pages[ $current ]['fields'] ) && 0 === $current ) {
					$pages[0]['title'] = $field['label'];
					continue;
				}
				$current++;
				$pages[ $current ] = array( 'title' => $field['label'], 'fields' => array() );
				continue;
			}
			$pages[ $current ]['fields'][] = $field;
		}
		return $pages;
	}

	private static function closed_reason( $form ) {
		$limits = $form->settings['limits'];
		if ( ! empty( $limits['require_login'] ) && ! is_user_logged_in() ) {
			return __( 'Please log in to submit this form.', 'ignizee-form-builder' );
		}
		if ( ! empty( $limits['max_entries'] ) && WPFS_Entries::count( array( 'form_id' => $form->id ) ) >= (int) $limits['max_entries'] ) {
			return $limits['closed_message'];
		}
		return '';
	}

	private static function flash_message( $form_id ) {
		$key   = isset( $_GET['wpfs_msg'] ) ? sanitize_key( wp_unslash( $_GET['wpfs_msg'] ) ) : '';
		$nonce = isset( $_GET['_wpfs_n'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpfs_n'] ) ) : '';
		if ( ! $key || ! wp_verify_nonce( $nonce, 'wpfs_flash_' . $key ) ) {
			return '';
		}
		if ( ! isset( $_GET['wpfs_done'] ) || absint( wp_unslash( $_GET['wpfs_done'] ) ) !== (int) $form_id ) {
			return '';
		}
		$data = get_transient( 'wpfs_flash_' . $key );
		if ( ! $data ) {
			return '';
		}
		delete_transient( 'wpfs_flash_' . $key );
		if ( ! empty( $data['success'] ) ) {
			return '<div class="wpfs-message wpfs-message--success">' . wp_kses_post( $data['message'] ) . '</div>';
		}
		$out = '<div class="wpfs-message wpfs-message--error">' . esc_html( $data['message'] );
		if ( ! empty( $data['errors'] ) ) {
			$out .= '<ul>';
			foreach ( $data['errors'] as $error ) {
				$out .= '<li>' . esc_html( $error ) . '</li>';
			}
			$out .= '</ul>';
		}
		return $out . '</div>';
	}

	private static function current_url() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		return remove_query_arg( array( 'wpfs_done', 'wpfs_msg', '_wpfs_n' ), home_url( $uri ) );
	}

	private static function captcha_markup( $form ) {
		$provider = wpfs_setting( 'spam.provider', 'none' );
		$key      = self::captcha_site_key();
		if ( 'math' === $provider ) {
			list( $question, $signed ) = WPFS_Spam::math_challenge( $form->id );
			return '<div class="wpfs-field wpfs-field--captcha"><label class="wpfs-label" for="wpfs-math-' . esc_attr( $form->id ) . '">' . esc_html( $question ) . ' <span class="wpfs-req">*</span></label><input class="wpfs-control" type="number" id="wpfs-math-' . esc_attr( $form->id ) . '" name="wpfs_math" required><input type="hidden" name="wpfs_math_sig" value="' . esc_attr( $signed ) . '"></div>';
		}
		if ( ! $key ) {
			return '';
		}
		self::enqueue_captcha();
		if ( 'turnstile' === $provider ) {
			return '<div class="wpfs-captcha"><div class="cf-turnstile" data-sitekey="' . esc_attr( $key ) . '" data-theme="' . esc_attr( wpfs_setting( 'spam.turnstile_theme', 'auto' ) ) . '"></div></div>';
		}
		if ( 'hcaptcha' === $provider ) {
			return '<div class="wpfs-captcha"><div class="h-captcha" data-sitekey="' . esc_attr( $key ) . '"></div></div>';
		}
		if ( 'recaptcha' === $provider ) {
			return '<input type="hidden" name="wpfs_recaptcha" value="">';
		}
		return '';
	}

	/**
	 * Resolve smart tags in default values.
	 */
	private static function default_value( $value ) {
		if ( '' === $value || false === strpos( $value, '{' ) ) {
			return $value;
		}
		$user = wp_get_current_user();
		$map  = array(
			'{user_email}'        => $user->exists() ? $user->user_email : '',
			'{user_display_name}' => $user->exists() ? $user->display_name : '',
			'{user_id}'           => $user->exists() ? (string) $user->ID : '',
			'{page_url}'          => self::current_url(),
			'{page_title}'        => get_the_title(),
		);
		$value = strtr( $value, $map );
		// Pre-fill from a shared link (?name=value). This is public, read-only display data (it can
		// not carry a nonce), so it is read from the parsed request URL, sanitized, and escaped on output.
		$query = array();
		$raw   = isset( $_SERVER['REQUEST_URI'] ) ? wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_QUERY ) : '';
		if ( $raw ) {
			wp_parse_str( $raw, $query );
		}
		return preg_replace_callback(
			'/\{query_var:([a-z0-9_\-]+)\}/i',
			function ( $m ) use ( $query ) {
				return isset( $query[ $m[1] ] ) && is_scalar( $query[ $m[1] ] ) ? sanitize_text_field( (string) $query[ $m[1] ] ) : '';
			},
			$value
		);
	}

	public static function field( array $field, $form ) {
		$id      = $field['id'];
		$type    = $field['type'];
		$dom_id  = 'wpfs-' . $form->id . '-' . $id;
		$name    = 'wpfs[' . $id . ']';
		$req     = ! empty( $field['required'] );
		$classes = array( 'wpfs-field', 'wpfs-field--' . $type, 'wpfs-w-' . $field['width'] );
		if ( ! empty( $field['css'] ) ) {
			$classes[] = $field['css'];
		}
		$logic = ! empty( $field['logic']['enabled'] ) ? ' data-logic="' . esc_attr( wp_json_encode( $field['logic'] ) ) . '"' : '';
		$attrs = ' data-field-id="' . esc_attr( $id ) . '" data-type="' . esc_attr( $type ) . '"' . ( $req ? ' data-required="1"' : '' ) . $logic;
		if ( '' !== $field['min'] ) {
			$attrs .= ' data-min="' . esc_attr( $field['min'] ) . '"';
		}
		if ( '' !== $field['max'] ) {
			$attrs .= ' data-max="' . esc_attr( $field['max'] ) . '"';
		}

		if ( 'divider' === $type ) {
			return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $attrs . '>' . ( $field['label'] ? '<h3 class="wpfs-section-title">' . esc_html( $field['label'] ) . '</h3>' : '' ) . '<hr class="wpfs-divider"></div>';
		}
		if ( 'html' === $type ) {
			return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $attrs . '>' . do_shortcode( wp_kses_post( isset( $field['html'] ) ? $field['html'] : '' ) ) . '</div>';
		}
		if ( 'hidden' === $type ) {
			return '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( self::default_value( $field['default'] ) ) . '" data-field-id="' . esc_attr( $id ) . '">';
		}

		$label = '';
		if ( 'consent' !== $type && '' !== $field['label'] ) {
			$tag   = in_array( $type, array( 'checkbox', 'radio', 'rating', 'address' ), true ) ? 'span' : 'label';
			$label = '<' . $tag . ' class="wpfs-label"' . ( 'label' === $tag ? ' for="' . esc_attr( $dom_id ) . '"' : ' id="' . esc_attr( $dom_id ) . '-label"' ) . '>' . esc_html( $field['label'] ) . ( $req ? ' <span class="wpfs-req" aria-hidden="true">*</span>' : '' ) . '</' . $tag . '>';
		}
		$ph      = $field['placeholder'] ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : '';
		$default = self::default_value( $field['default'] );
		$common  = ' id="' . esc_attr( $dom_id ) . '" name="' . esc_attr( $name ) . '"' . ( $req ? ' required aria-required="true"' : '' ) . ' aria-describedby="' . esc_attr( $dom_id ) . '-help ' . esc_attr( $dom_id ) . '-err"';
		$input   = '';

		switch ( $type ) {
			case 'text':
			case 'email':
			case 'url':
			case 'password':
			case 'phone':
				$html_type = array( 'text' => 'text', 'email' => 'email', 'url' => 'url', 'password' => 'password', 'phone' => 'tel' );
				$auto      = array( 'email' => 'email', 'phone' => 'tel', 'url' => 'url', 'password' => 'new-password' );
				$len       = '';
				if ( in_array( $type, array( 'text', 'password' ), true ) ) {
					$len .= '' !== $field['min'] ? ' minlength="' . (int) $field['min'] . '"' : '';
					$len .= '' !== $field['max'] ? ' maxlength="' . (int) $field['max'] . '"' : '';
				}
				$input = '<input class="wpfs-control" type="' . $html_type[ $type ] . '"' . $common . $ph . $len . ( isset( $auto[ $type ] ) ? ' autocomplete="' . $auto[ $type ] . '"' : '' ) . ' value="' . esc_attr( $default ) . '">';
				break;
			case 'number':
				$range = ( '' !== $field['min'] ? ' min="' . esc_attr( $field['min'] ) . '"' : '' ) . ( '' !== $field['max'] ? ' max="' . esc_attr( $field['max'] ) . '"' : '' );
				$input = '<input class="wpfs-control" type="number" step="any"' . $common . $ph . $range . ' value="' . esc_attr( $default ) . '">';
				break;
			case 'date':
				$input = '<input class="wpfs-control" type="date"' . $common . ' value="' . esc_attr( $default ) . '">';
				break;
			case 'textarea':
				$len   = ( '' !== $field['max'] ? ' maxlength="' . (int) $field['max'] . '"' : '' );
				$input = '<textarea class="wpfs-control wpfs-textarea" rows="4"' . $common . $ph . $len . '>' . esc_textarea( $default ) . '</textarea>';
				break;
			case 'select':
				$input = '<div class="wpfs-select"><select class="wpfs-control"' . $common . '><option value="">' . esc_html( $field['placeholder'] ? $field['placeholder'] : __( '— Select —', 'ignizee-form-builder' ) ) . '</option>';
				foreach ( $field['options'] as $opt ) {
					$input .= '<option value="' . esc_attr( $opt['value'] ) . '"' . selected( $default, $opt['value'], false ) . '>' . esc_html( $opt['label'] ) . '</option>';
				}
				$input .= '</select></div>';
				break;
			case 'checkbox':
			case 'radio':
				$layout = isset( $field['layout'] ) ? $field['layout'] : 'stack';
				$input  = '<div class="wpfs-choices wpfs-choices--' . esc_attr( $layout ) . '" role="' . ( 'radio' === $type ? 'radiogroup' : 'group' ) . '" aria-labelledby="' . esc_attr( $dom_id ) . '-label">';
				foreach ( $field['options'] as $i => $opt ) {
					$opt_id = $dom_id . '-' . $i;
					$input .= '<label class="wpfs-choice" for="' . esc_attr( $opt_id ) . '"><input type="' . $type . '" id="' . esc_attr( $opt_id ) . '" name="' . esc_attr( $name . ( 'checkbox' === $type ? '[]' : '' ) ) . '" value="' . esc_attr( $opt['value'] ) . '"' . checked( $default, $opt['value'], false ) . '><span>' . esc_html( $opt['label'] ) . '</span></label>';
				}
				$input .= '</div>';
				break;
			case 'consent':
				$privacy = (int) wpfs_setting( 'privacy.privacy_page' );
				$text    = esc_html( $field['label'] );
				if ( $privacy && get_permalink( $privacy ) ) {
					$text .= ' <a href="' . esc_url( get_permalink( $privacy ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Privacy policy', 'ignizee-form-builder' ) . '</a>';
				}
				$input = '<label class="wpfs-choice wpfs-consent" for="' . esc_attr( $dom_id ) . '"><input type="checkbox" value="1"' . $common . '><span>' . $text . ( $req ? ' <span class="wpfs-req" aria-hidden="true">*</span>' : '' ) . '</span></label>';
				break;
			case 'file':
				$accept = implode( ',', array_map( function ( $ext ) { return '.' . $ext; }, array_filter( explode( ',', $field['file_types'] ) ) ) );
				$input  = '<label class="wpfs-dropzone" for="' . esc_attr( $dom_id ) . '"><span class="wpfs-dropzone__text">' . esc_html__( 'Click or drop a file to upload', 'ignizee-form-builder' ) . '</span><small>' . esc_html( strtoupper( str_replace( ',', ', ', $field['file_types'] ) ) ) . ' · ' . sprintf( /* translators: %d MB */ esc_html__( 'max %d MB', 'ignizee-form-builder' ), (int) $field['max_mb'] ) . '</small><input type="file" id="' . esc_attr( $dom_id ) . '" name="wpfs_file_' . esc_attr( $id ) . '" accept="' . esc_attr( $accept ) . '" data-max-mb="' . esc_attr( $field['max_mb'] ) . '"' . ( $req ? ' required' : '' ) . '></label>';
				break;
			case 'address':
				$parts = array(
					'street'  => array( __( 'Street address', 'ignizee-form-builder' ), 'full', 'street-address' ),
					'city'    => array( __( 'City', 'ignizee-form-builder' ), 'half', 'address-level2' ),
					'state'   => array( __( 'State / Region', 'ignizee-form-builder' ), 'half', 'address-level1' ),
					'zip'     => array( __( 'ZIP / Postal code', 'ignizee-form-builder' ), 'half', 'postal-code' ),
					'country' => array( __( 'Country', 'ignizee-form-builder' ), 'half', 'country-name' ),
				);
				$input = '<div class="wpfs-address">';
				foreach ( $parts as $part => $meta ) {
					$input .= '<input class="wpfs-control wpfs-w-' . $meta[1] . '" type="text" name="' . esc_attr( $name . '[' . $part . ']' ) . '" placeholder="' . esc_attr( $meta[0] ) . '" aria-label="' . esc_attr( $meta[0] ) . '" autocomplete="' . $meta[2] . '"' . ( $req && 'street' === $part ? ' required' : '' ) . '>';
				}
				$input .= '</div>';
				break;
			case 'rating':
				$max   = max( 3, min( 10, (int) ( $field['max'] ? $field['max'] : 5 ) ) );
				$input = '<div class="wpfs-rating" role="radiogroup" aria-labelledby="' . esc_attr( $dom_id ) . '-label">';
				for ( $i = $max; $i >= 1; $i-- ) {
					$input .= '<input type="radio" id="' . esc_attr( $dom_id . '-' . $i ) . '" name="' . esc_attr( $name ) . '" value="' . $i . '"><label for="' . esc_attr( $dom_id . '-' . $i ) . '" title="' . $i . '">★</label>';
				}
				$input .= '</div>';
				break;
			case 'payment':
				$currency = wpfs_setting( 'payments.currency', 'USD' );
				if ( 'user' === $field['amount_mode'] ) {
					$input = '<div class="wpfs-amount"><span>' . esc_html( $currency ) . '</span><input class="wpfs-control" type="number" min="0.5" step="0.01"' . $common . ' value="' . esc_attr( $field['amount'] ? $field['amount'] : '' ) . '"></div>';
				} else {
					$input = '<div class="wpfs-amount wpfs-amount--fixed"><strong>' . esc_html( number_format_i18n( (float) $field['amount'], 2 ) . ' ' . $currency ) . '</strong></div>';
				}
				break;
		}

		$help = $field['help'] ? '<p class="wpfs-help" id="' . esc_attr( $dom_id ) . '-help">' . esc_html( $field['help'] ) . '</p>' : '';
		$err  = '<p class="wpfs-error" id="' . esc_attr( $dom_id ) . '-err" hidden></p>';

		return '<div class="' . esc_attr( implode( ' ', $classes ) ) . '"' . $attrs . '>' . $label . $input . $help . $err . '</div>';
	}

	/**
	 * Standalone preview page: /?wpfs_preview=ID
	 */
	public static function maybe_preview() {
		if ( ! isset( $_GET['_wpfs_pv'] ) ) {
			return;
		}
		$pv = sanitize_text_field( wp_unslash( $_GET['_wpfs_pv'] ) );
		if ( ! wp_verify_nonce( $pv, 'wpfs_preview' ) ) {
			return;
		}
		if ( ! current_user_can( 'wpfs_edit_forms' ) ) {
			auth_redirect();
		}
		$form_id = isset( $_GET['wpfs_preview'] ) ? absint( wp_unslash( $_GET['wpfs_preview'] ) ) : 0;
		if ( ! $form_id ) {
			return;
		}
		self::register_assets();
		$html = self::render( $form_id, array( 'preview' => false ) );
		$form = WPFS_Forms::get( $form_id );
		wp_register_style( 'wpfs-preview', false, array(), WPFS_VERSION );
		wp_enqueue_style( 'wpfs-preview' );
		wp_add_inline_style( 'wpfs-preview', 'body{margin:0;background:#F0F0F1;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}.wpfs-preview-bar{background:#000d1c;color:#fff;padding:10px 20px;font-size:13px;display:flex;justify-content:space-between}.wpfs-preview-bar a{color:#9ccaff}.wpfs-preview-shell{max-width:720px;margin:32px auto;padding:0 16px}' );
		?><!doctype html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<meta name="robots" content="noindex">
			<title><?php echo esc_html( ( $form ? $form->title : '' ) . ' — ' . __( 'Preview', 'ignizee-form-builder' ) ); ?></title>
			<?php wp_print_styles(); ?>
		</head>
		<body>
			<div class="wpfs-preview-bar"><span><?php esc_html_e( 'FormForge — live preview (submissions are real)', 'ignizee-form-builder' ); ?></span><a href="<?php echo esc_url( wpfs_admin_url( 'wpfs-builder', array( 'form_id' => $form_id ) ) ); ?>"><?php esc_html_e( 'Back to builder', 'ignizee-form-builder' ); ?></a></div>
			<div class="wpfs-preview-shell"><?php echo wp_kses( $html, wpfs_allowed_html() ); ?></div>
			<?php wp_print_footer_scripts(); ?>
		</body>
		</html>
		<?php
		exit;
	}
}
