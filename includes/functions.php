<?php
/**
 * Global helper functions.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read a global setting using dot notation, e.g. wpfs_setting( 'spam.honeypot' ).
 */
function wpfs_setting( $path, $fallback = null ) {
	return WPFS_Settings::get( $path, $fallback );
}

/**
 * Write a log record.
 *
 * @param string $level     critical|error|warning|info|success
 * @param string $code      Short machine code, e.g. MAIL-401.
 * @param string $subsystem integration|email|spam|payment|submission|system|access|privacy
 */
function wpfs_log( $level, $code, $subsystem, $message, $context = array(), $form_id = 0 ) {
	return WPFS_Logger::log( $level, $code, $subsystem, $message, $context, $form_id );
}

function wpfs_json_decode( $value, $fallback = array() ) {
	if ( is_array( $value ) ) {
		return $value;
	}
	if ( ! is_string( $value ) || '' === $value ) {
		return $fallback;
	}
	$decoded = json_decode( $value, true );
	return is_array( $decoded ) ? $decoded : $fallback;
}

/**
 * Raw visitor IP (REMOTE_ADDR only; proxy headers are spoofable).
 */
function wpfs_client_ip() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$ip = apply_filters( 'wpfs_client_ip', $ip );
	return filter_var( $ip, FILTER_VALIDATE_IP ) ? $ip : '0.0.0.0';
}

/**
 * IP as it should be persisted, per the privacy setting.
 */
function wpfs_stored_ip( $ip = null ) {
	$ip   = null === $ip ? wpfs_client_ip() : $ip;
	$mode = wpfs_setting( 'privacy.ip_mode', 'hash' );
	if ( 'none' === $mode ) {
		return '';
	}
	if ( 'hash' === $mode ) {
		return 'sha256:' . substr( hash_hmac( 'sha256', $ip . gmdate( 'Y-m-d' ), wp_salt( 'auth' ) ), 0, 24 );
	}
	return $ip;
}

function wpfs_user_agent() {
	if ( ! wpfs_setting( 'privacy.log_user_agent', true ) ) {
		return '';
	}
	return isset( $_SERVER['HTTP_USER_AGENT'] ) ? substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 255 ) : '';
}

/**
 * Classify a user agent string into mobile|tablet|desktop.
 */
function wpfs_device_type( $ua ) {
	if ( '' === (string) $ua ) {
		return 'unknown';
	}
	if ( preg_match( '/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $ua ) ) {
		return 'tablet';
	}
	if ( preg_match( '/mobile|iphone|ipod|android|blackberry|opera mini|iemobile/i', $ua ) ) {
		return 'mobile';
	}
	return 'desktop';
}

function wpfs_admin_url( $page, $args = array() ) {
	$args['_wpfs_view'] = wp_create_nonce( 'wpfs_view' );
	return add_query_arg( array_merge( array( 'page' => $page ), $args ), admin_url( 'admin.php' ) );
}

/**
 * Add the admin "view" nonce to a URL (tabs, pagination, filters).
 */
function wpfs_view_url( $args = array(), $url = false ) {
	$args['_wpfs_view'] = wp_create_nonce( 'wpfs_view' );
	return $url ? add_query_arg( $args, $url ) : add_query_arg( $args );
}

/**
 * Hidden nonce input for GET filter forms.
 */
function wpfs_view_nonce_field() {
	return wp_nonce_field( 'wpfs_view', '_wpfs_view', false, false );
}

/**
 * Admin screen query args (tabs, filters, paging, ?form_id=).
 * Values are only returned when the request carries a valid view nonce and the user is
 * allowed into the admin; otherwise the screen falls back to its defaults.
 *
 * @return array Unslashed request args (still unsanitized: callers sanitize).
 */
function wpfs_get_all() {
	if ( ! is_admin() || ! current_user_can( 'read' ) ) {
		return array();
	}
	$nonce = isset( $_GET['_wpfs_view'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpfs_view'] ) ) : '';
	if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wpfs_view' ) ) {
		return array();
	}
	return wp_unslash( $_GET );
}

/**
 * Single verified admin query arg.
 */
function wpfs_get_param( $key, $default = '' ) {
	$all = wpfs_get_all();
	return isset( $all[ $key ] ) ? $all[ $key ] : $default;
}

/**
 * Material Symbols icon markup.
 */
function wpfs_icon( $name, $class = '' ) {
	return '<span class="material-symbols-outlined wpfs-icon ' . esc_attr( $class ) . '" aria-hidden="true">' . esc_html( $name ) . '</span>';
}

function wpfs_time_ago( $mysql_gmt ) {
	if ( empty( $mysql_gmt ) || '0000-00-00 00:00:00' === $mysql_gmt ) {
		return '—';
	}
	$ts = strtotime( $mysql_gmt . ' UTC' );
	return sprintf(
		/* translators: %s: human time difference */
		__( '%s ago', 'ignizee-form-builder' ),
		human_time_diff( $ts, time() )
	);
}

function wpfs_now() {
	return current_time( 'mysql', true );
}

/**
 * Status/telemetry pill markup.
 *
 * @param string $tone success|warning|info|danger|neutral|dark
 */
function wpfs_badge( $label, $tone = 'neutral', $dot = false ) {
	return '<span class="wpfs-badge wpfs-badge--' . esc_attr( $tone ) . '">' . ( $dot ? '<i class="wpfs-dot"></i>' : '' ) . esc_html( $label ) . '</span>';
}

function wpfs_percent( $part, $whole, $decimals = 1 ) {
	if ( ! $whole ) {
		return 0;
	}
	return round( ( $part / $whole ) * 100, $decimals );
}

/**
 * Mask a secret for display, keeping a short prefix.
 */
function wpfs_mask( $secret, $keep = 6 ) {
	$secret = (string) $secret;
	if ( '' === $secret ) {
		return '';
	}
	return substr( $secret, 0, $keep ) . str_repeat( '•', 12 );
}

/**
 * Generate a short random id for fields/rules.
 */
function wpfs_uid( $prefix = 'fld_' ) {
	return $prefix . strtolower( wp_generate_password( 6, false, false ) );
}

/**
 * Allowed HTML for FormForge admin markup and rendered forms: post content plus
 * form controls and the inline SVG used by sparklines.
 */
function wpfs_allowed_html() {
	static $allowed = null;
	if ( null !== $allowed ) {
		return $allowed;
	}

	$global = array(
		'class'            => true,
		'id'               => true,
		'style'            => true,
		'title'            => true,
		'role'             => true,
		'hidden'           => true,
		'tabindex'         => true,
		'data-*'           => true,
		'aria-controls'    => true,
		'aria-current'     => true,
		'aria-describedby' => true,
		'aria-expanded'    => true,
		'aria-hidden'      => true,
		'aria-label'       => true,
		'aria-labelledby'  => true,
		'aria-live'        => true,
		'aria-modal'       => true,
		'aria-pressed'     => true,
		'aria-required'    => true,
		'aria-selected'    => true,
		'aria-invalid'     => true,
	);

	$extra = array(
		'form'     => array( 'action' => true, 'method' => true, 'enctype' => true, 'autocomplete' => true, 'novalidate' => true, 'name' => true, 'target' => true ),
		'input'    => array( 'type' => true, 'name' => true, 'value' => true, 'checked' => true, 'disabled' => true, 'readonly' => true, 'required' => true, 'placeholder' => true, 'min' => true, 'max' => true, 'step' => true, 'minlength' => true, 'maxlength' => true, 'pattern' => true, 'accept' => true, 'multiple' => true, 'autocomplete' => true, 'spellcheck' => true, 'size' => true, 'form' => true, 'list' => true, 'inputmode' => true ),
		'select'   => array( 'name' => true, 'multiple' => true, 'disabled' => true, 'required' => true, 'size' => true, 'autocomplete' => true, 'form' => true ),
		'option'   => array( 'value' => true, 'selected' => true, 'disabled' => true, 'label' => true ),
		'optgroup' => array( 'label' => true, 'disabled' => true ),
		'textarea' => array( 'name' => true, 'rows' => true, 'cols' => true, 'placeholder' => true, 'disabled' => true, 'readonly' => true, 'required' => true, 'maxlength' => true, 'minlength' => true, 'spellcheck' => true, 'autocomplete' => true, 'form' => true ),
		'button'   => array( 'type' => true, 'name' => true, 'value' => true, 'disabled' => true, 'form' => true ),
		'label'    => array( 'for' => true ),
		'fieldset' => array( 'disabled' => true, 'name' => true ),
		'legend'   => array(),
		'details'  => array( 'open' => true ),
		'summary'  => array(),
		'output'   => array( 'for' => true, 'name' => true ),
		'progress' => array( 'value' => true, 'max' => true ),
		'svg'      => array( 'xmlns' => true, 'width' => true, 'height' => true, 'viewbox' => true, 'fill' => true, 'stroke' => true, 'focusable' => true ),
		'path'     => array( 'd' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true ),
		'polyline' => array( 'points' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true ),
		'circle'   => array( 'cx' => true, 'cy' => true, 'r' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true ),
		'rect'     => array( 'x' => true, 'y' => true, 'width' => true, 'height' => true, 'rx' => true, 'fill' => true, 'stroke' => true ),
		'g'        => array( 'fill' => true, 'stroke' => true, 'transform' => true ),
	);

	$allowed = wp_kses_allowed_html( 'post' );
	foreach ( $extra as $tag => $attrs ) {
		$allowed[ $tag ] = array_merge( isset( $allowed[ $tag ] ) ? $allowed[ $tag ] : array(), $attrs );
	}
	foreach ( $allowed as $tag => $attrs ) {
		$allowed[ $tag ] = array_merge( $global, is_array( $attrs ) ? $attrs : array() );
	}

	/**
	 * Filter the HTML FormForge allows when printing admin markup and forms.
	 *
	 * @param array $allowed wp_kses() allowed-HTML array.
	 */
	$allowed = apply_filters( 'wpfs_allowed_html', $allowed );
	return $allowed;
}

/**
 * URL of the page a visitor is sent back to after a submission / payment, carrying the
 * flash key and a nonce bound to it (read by WPFS_Renderer::flash_message()).
 */
function wpfs_flash_url( $url, $form_id, $key ) {
	$url = remove_query_arg( array( 'wpfs_done', 'wpfs_msg', '_wpfs_n' ), $url );
	return add_query_arg(
		array(
			'wpfs_done' => (int) $form_id,
			'wpfs_msg'  => $key,
			'_wpfs_n'   => wp_create_nonce( 'wpfs_flash_' . $key ),
		),
		$url
	) . '#wpfs-form-' . (int) $form_id;
}
