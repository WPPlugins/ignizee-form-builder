<?php
/**
 * Admin shell: menus, assets, page routing, shared layout helpers, admin-post router.
 *
 * Views live in admin/views/{view}.php. Area-specific POST/AJAX handlers live in
 * includes/admin/*.php and are auto-loaded; they hook `wpfs_admin_action_{do}`.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Admin {

	public static function init() {
		foreach ( glob( WPFS_DIR . 'includes/admin/*.php' ) as $file ) {
			require_once $file;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_wpfs_admin', array( __CLASS__, 'route_post' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WPFS_FILE ), array( __CLASS__, 'action_links' ) );
		do_action( 'wpfs_admin_init' );
	}

	/**
	 * slug => array( menu title, capability, view, icon )
	 */
	public static function pages() {
		return array(
			'wpfs-forms'         => array( __( 'Forms Manager', 'ignizee-form-builder' ), 'wpfs_edit_forms', 'forms', 'dashboard' ),
			'wpfs-builder'       => array( __( 'Form Builder', 'ignizee-form-builder' ), 'wpfs_edit_forms', 'builder', 'construction' ),
			'wpfs-templates'     => array( __( 'Template Hub', 'ignizee-form-builder' ), 'wpfs_create_forms', 'templates', 'auto_stories' ),
			'wpfs-styler'        => array( __( 'Form Styler', 'ignizee-form-builder' ), 'wpfs_edit_forms', 'styler', 'palette' ),
			'wpfs-form-settings' => array( __( 'Settings & Logic', 'ignizee-form-builder' ), 'wpfs_edit_forms', 'form-settings', 'account_tree' ),
			'wpfs-entries'       => array( __( 'Entries & Analytics', 'ignizee-form-builder' ), 'wpfs_view_entries', 'entries', 'monitoring' ),
			'wpfs-payments'      => array( __( 'Payments & Gateways', 'ignizee-form-builder' ), 'wpfs_manage_payments', 'payments', 'payments' ),
			'wpfs-logs'          => array( __( 'Error Logs', 'ignizee-form-builder' ), 'wpfs_view_logs', 'logs', 'warning' ),
			'wpfs-settings'      => array( __( 'Global Settings', 'ignizee-form-builder' ), 'wpfs_manage_settings', 'settings', 'settings' ),
			'wpfs-help'          => array( __( 'Help & Documentation', 'ignizee-form-builder' ), 'wpfs_edit_forms', 'help', 'help' ),
		);
	}

	public static function menu() {
		$unread = WPFS_Entries::count( array( 'status' => 'unread' ) );
		$bubble = $unread ? ' <span class="awaiting-mod count-' . $unread . '"><span class="pending-count">' . number_format_i18n( $unread ) . '</span></span>' : '';
		add_menu_page(
			__( 'FormForge', 'ignizee-form-builder' ),
			__( 'FormForge', 'ignizee-form-builder' ) . $bubble,
			'wpfs_view_entries',
			'wpfs-forms',
			array( __CLASS__, 'render' ),
			'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#a7aaad"><path d="M12 2 3 7v10l9 5 9-5V7l-9-5Zm0 2.3 6.6 3.7L12 11.7 5.4 8 12 4.3ZM5 9.7l6 3.4v6.6l-6-3.4V9.7Zm8 10v-6.6l6-3.4v6.6l-6 3.4Z"/></svg>' ), // phpcs:ignore
			26
		);
		foreach ( self::pages() as $slug => $page ) {
			add_submenu_page( 'wpfs-forms', $page[0] . ' — FormForge', $page[0], $page[1], $slug, array( __CLASS__, 'render' ) );
		}
	}

	public static function current_page() {
		global $plugin_page; // Set by WordPress core for admin menu pages.
		$page = isset( $plugin_page ) ? sanitize_key( $plugin_page ) : '';
		return array_key_exists( $page, self::pages() ) ? $page : '';
	}

	public static function body_class( $classes ) {
		if ( ! self::current_page() ) {
			return $classes;
		}
		return $classes . ' wpfs-admin-page' . ( self::is_embed() ? ' wpfs-embed' : '' );
	}

	/**
	 * Embedded mode (?wpfs_embed=1): the screen is shown inside the Form Builder workspace,
	 * so WordPress chrome and our top bar are hidden.
	 */
	public static function is_embed() {
		return (bool) wpfs_get_param( 'wpfs_embed', 0 );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( wpfs_admin_url( 'wpfs-settings' ) ) . '">' . esc_html__( 'Settings', 'ignizee-form-builder' ) . '</a>' );
		return $links;
	}

	public static function assets() {
		$page = self::current_page();
		if ( ! $page ) {
			return;
		}
		wp_enqueue_style( 'wpfs-fonts', WPFS_URL . 'assets/css/fonts.css', array(), WPFS_VERSION );
		wp_enqueue_style( 'wpfs-icons', WPFS_URL . 'assets/css/icons.css', array(), WPFS_VERSION );
		wp_enqueue_style( 'wpfs-admin', WPFS_URL . 'assets/css/admin.css', array( 'wpfs-fonts', 'wpfs-icons' ), WPFS_VERSION );
		if ( self::is_embed() ) {
			// No cross-document fade inside the builder workspace frame.
			wp_add_inline_style( 'wpfs-admin', '@view-transition { navigation: none; }' );
		}
		wp_enqueue_script( 'wpfs-admin', WPFS_URL . 'assets/js/admin.js', array( 'jquery' ), WPFS_VERSION, true );
		wp_localize_script(
			'wpfs-admin',
			'WPFSAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wpfs_ajax' ),
				'i18n'    => array(
					'copied'  => __( 'Copied!', 'ignizee-form-builder' ),
					'confirm' => __( 'Are you sure?', 'ignizee-form-builder' ),
					'saved'   => __( 'Saved', 'ignizee-form-builder' ),
					'error'   => __( 'Something went wrong.', 'ignizee-form-builder' ),
					'live'    => __( 'Live', 'ignizee-form-builder' ),
					'draft'   => __( 'Draft', 'ignizee-form-builder' ),
					'nowLive' => __( 'Form is live', 'ignizee-form-builder' ),
					'nowDraft'=> __( 'Form moved to draft', 'ignizee-form-builder' ),
				),
			)
		);

		// Pages that render live form previews need the frontend stylesheet.
		if ( in_array( $page, array( 'wpfs-builder', 'wpfs-styler', 'wpfs-settings', 'wpfs-templates' ), true ) ) {
			wp_enqueue_style( 'wpfs-frontend', WPFS_URL . 'assets/css/frontend.css', array(), WPFS_VERSION );
		}
		if ( 'wpfs-builder' === $page ) {
			wp_enqueue_script( 'jquery-ui-sortable' );
			wp_enqueue_script( 'jquery-ui-draggable' );
			wp_enqueue_script( 'wpfs-builder', WPFS_URL . 'assets/js/builder.js', array( 'jquery', 'jquery-ui-sortable', 'jquery-ui-draggable', 'wpfs-admin' ), WPFS_VERSION, true );
		}
		if ( in_array( $page, array( 'wpfs-styler', 'wpfs-settings' ), true ) ) {
			wp_enqueue_script( 'wpfs-styler', WPFS_URL . 'assets/js/styler.js', array( 'jquery', 'wpfs-admin' ), WPFS_VERSION, true );
		}
		do_action( 'wpfs_admin_enqueue', $page );
	}

	public static function render() {
		$page  = self::current_page();
		$pages = self::pages();
		if ( ! $page || ! current_user_can( $pages[ $page ][1] ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'ignizee-form-builder' ) );
		}
		$view = WPFS_DIR . 'admin/views/' . $pages[ $page ][2] . '.php';
		echo '<div class="wpfs-app" data-page="' . esc_attr( $page ) . '">';
		if ( ! self::is_embed() ) {
			self::topbar( $page );
		}
		echo '<div class="wpfs-page">';
		self::notices();
		if ( file_exists( $view ) ) {
			include $view;
		} else {
			self::empty_state( 'construction', __( 'Screen not available', 'ignizee-form-builder' ), $view );
		}
		echo '</div></div>';
	}

	private static function topbar( $page ) {
		$user = wp_get_current_user();
		$links = array(
			'wpfs-forms'     => __( 'Forms', 'ignizee-form-builder' ),
			'wpfs-templates' => __( 'New Form', 'ignizee-form-builder' ),
			'wpfs-entries'   => __( 'Entries', 'ignizee-form-builder' ),
			'wpfs-settings'  => __( 'Settings', 'ignizee-form-builder' ),
			'wpfs-help'      => __( 'Help & Docs', 'ignizee-form-builder' ),
		);
		$pages = self::pages();
		echo wp_kses( '<header class="wpfs-topbar"><div class="wpfs-topbar__brand">' . wpfs_icon( 'deployed_code' ) . '<span>FormForge</span><em>v' . esc_html( WPFS_VERSION ) . '</em></div><nav class="wpfs-topbar__nav">', wpfs_allowed_html() );
		foreach ( $links as $slug => $label ) {
			if ( ! current_user_can( $pages[ $slug ][1] ) ) {
				continue;
			}
			$icon = 'wpfs-templates' === $slug ? wpfs_icon( 'add' ) : '';
			echo wp_kses( '<a href="' . esc_url( wpfs_admin_url( $slug ) ) . '"' . ( $slug === $page ? ' class="is-active"' : '' ) . '>' . $icon . esc_html( $label ) . '</a>', wpfs_allowed_html() );
		}
		echo wp_kses( '</nav><div class="wpfs-topbar__user"><a href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener">' . wpfs_icon( 'open_in_new' ) . esc_html__( 'View site', 'ignizee-form-builder' ) . '</a><span>' . esc_html( sprintf( /* translators: %s: name */ __( 'Howdy, %s', 'ignizee-form-builder' ), $user->display_name ) ) . '</span></div></header>', wpfs_allowed_html() );
	}

	/**
	 * Flash notices passed via ?wpfs_notice=key or stored transient.
	 */
	private static function notices() {
		$notice = get_transient( 'wpfs_notice_' . get_current_user_id() );
		if ( $notice ) {
			delete_transient( 'wpfs_notice_' . get_current_user_id() );
			echo wp_kses( '<div class="wpfs-notice wpfs-notice--' . esc_attr( $notice['type'] ) . '">' . wpfs_icon( array( 'success' => 'check_circle', 'error' => 'error', 'warning' => 'warning' )[ $notice['type'] ] ?? 'info' ) . '<span>' . wp_kses_post( $notice['message'] ) . '</span></div>', wpfs_allowed_html() );
		}
	}

	/**
	 * Queue a notice for the next admin page load.
	 */
	public static function flash( $message, $type = 'success' ) {
		set_transient( 'wpfs_notice_' . get_current_user_id(), array( 'message' => $message, 'type' => $type ), 60 );
	}

	/**
	 * Router for <form action="admin-post.php"> with action=wpfs_admin & do=xxx.
	 * Nonce: wp_nonce_field( 'wpfs_admin' ); every handler re-checks it with check_admin_referer().
	 */
	public static function route_post() {
		check_admin_referer( 'wpfs_admin' );
		$do = isset( $_REQUEST['do'] ) ? sanitize_key( $_REQUEST['do'] ) : '';
		if ( ! $do ) {
			wp_die( esc_html__( 'Missing action', 'ignizee-form-builder' ) );
		}
		if ( ! has_action( 'wpfs_admin_action_' . $do ) ) {
			wp_die( esc_html( 'Unknown action: ' . $do ) );
		}
		// Keep embedded (builder workspace) screens embedded after redirects.
		$referer = wp_get_referer();
		if ( $referer && false !== strpos( $referer, 'wpfs_embed=1' ) ) {
			add_filter(
				'wp_redirect',
				function ( $location ) {
					if ( false !== strpos( $location, 'page=wpfs-' ) && false === strpos( $location, 'wpfs_embed=' ) ) {
						$location = add_query_arg( 'wpfs_embed', 1, $location );
					}
					return $location;
				}
			);
		}
		do_action( 'wpfs_admin_action_' . $do );
		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : wpfs_admin_url( 'wpfs-forms' ) );
		exit;
	}

	/**
	 * Hidden inputs for a POST form routed through route_post().
	 */
	public static function form_fields( $do ) {
		echo '<input type="hidden" name="action" value="wpfs_admin"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
		wp_nonce_field( 'wpfs_admin' );
	}

	/**
	 * URL for a GET action routed through route_post().
	 */
	public static function action_url( $do, $args = array() ) {
		return wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'wpfs_admin', 'do' => $do ), $args ), admin_url( 'admin-post.php' ) ), 'wpfs_admin' );
	}

	public static function require_cap( $cap ) {
		if ( ! current_user_can( $cap ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'ignizee-form-builder' ), 403 );
		}
	}

	/* ------------------------------------------------------------------
	 * Layout helpers shared by all views.
	 * ------------------------------------------------------------------ */

	/**
	 * Page header: breadcrumb, eyebrow badges, title, subtitle and action buttons (raw HTML).
	 *
	 * @param array $args title, subtitle, crumbs (label=>url|''), badges (html), actions (html)
	 */
	public static function page_head( $args ) {
		$args = array_merge( array( 'title' => '', 'subtitle' => '', 'crumbs' => array(), 'badges' => '', 'actions' => '' ), $args );
		echo '<div class="wpfs-head"><div class="wpfs-head__main">';
		if ( $args['crumbs'] ) {
			echo '<nav class="wpfs-crumbs">';
			$i = 0;
			foreach ( $args['crumbs'] as $label => $url ) {
				echo wp_kses( $i++ ? wpfs_icon( 'chevron_right' ) : '', wpfs_allowed_html() );
				echo $url ? wp_kses( '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>', wpfs_allowed_html() ) : wp_kses( '<span>' . esc_html( $label ) . '</span>', wpfs_allowed_html() );
			}
			echo '</nav>';
		}
		if ( $args['badges'] ) {
			echo wp_kses( '<div class="wpfs-head__badges">' . wp_kses_post( $args['badges'] ) . '</div>', wpfs_allowed_html() );
		}
		echo '<h1 class="wpfs-title">' . esc_html( $args['title'] ) . '</h1>';
		if ( $args['subtitle'] ) {
			echo '<p class="wpfs-subtitle">' . esc_html( $args['subtitle'] ) . '</p>';
		}
		echo '</div>';
		if ( $args['actions'] ) {
			echo wp_kses( '<div class="wpfs-head__actions">' . wp_kses_post( $args['actions'] ) . '</div>', wpfs_allowed_html() );
		}
		echo '</div>';
	}

	/**
	 * Segmented tab nav. $tabs: key => label (or array(label, icon, badge)).
	 */
	public static function tabs( array $tabs, $current, $param = 'tab', $base_args = array() ) {
		echo '<nav class="wpfs-tabs">';
		foreach ( $tabs as $key => $tab ) {
			$tab   = (array) $tab;
			$label = $tab[0];
			$icon  = isset( $tab[1] ) && $tab[1] ? wpfs_icon( $tab[1] ) : '';
			$badge = isset( $tab[2] ) && '' !== $tab[2] ? '<span class="wpfs-tabs__count">' . esc_html( $tab[2] ) . '</span>' : '';
			$url   = wpfs_view_url( array_merge( $base_args, array( $param => $key ) ) );
			$url   = remove_query_arg( array( 'paged', 'wpfs_notice' ), $url );
			echo wp_kses( '<a href="' . esc_url( $url ) . '" class="' . ( $key === $current ? 'is-active' : '' ) . '">' . $icon . esc_html( $label ) . $badge . '</a>', wpfs_allowed_html() );
		}
		echo '</nav>';
	}

	/**
	 * KPI tile.
	 *
	 * @param array $a label, value, icon, delta (html), foot, progress (0-100), tone (blue|green|orange|red|slate)
	 */
	public static function stat( $a ) {
		$a = array_merge( array( 'label' => '', 'value' => '', 'icon' => '', 'delta' => '', 'foot' => '', 'progress' => null, 'tone' => 'blue', 'suffix' => '' ), $a );
		echo '<div class="wpfs-stat wpfs-tone-' . esc_attr( $a['tone'] ) . '"><div class="wpfs-stat__top"><span class="wpfs-stat__label">' . esc_html( $a['label'] ) . '</span>';
		if ( $a['icon'] ) {
			echo wp_kses( '<span class="wpfs-stat__icon">' . wpfs_icon( $a['icon'] ) . '</span>', wpfs_allowed_html() );
		}
		echo wp_kses( '</div><div class="wpfs-stat__value">' . esc_html( $a['value'] ) . ( $a['suffix'] ? '<small>' . esc_html( $a['suffix'] ) . '</small>' : '' ) . ( $a['delta'] ? ' ' . wp_kses_post( $a['delta'] ) : '' ) . '</div>', wpfs_allowed_html() );
		if ( $a['foot'] ) {
			echo '<div class="wpfs-stat__foot">' . wp_kses_post( $a['foot'] ) . '</div>';
		}
		if ( null !== $a['progress'] ) {
			echo '<div class="wpfs-bar"><span style="width:' . esc_attr( max( 0, min( 100, (float) $a['progress'] ) ) ) . '%"></span></div>';
		}
		echo '</div>';
	}

	/**
	 * Open a card. Close with card_close().
	 *
	 * @param array $a title, subtitle, icon, meta (html, right side), class, id
	 */
	public static function card_open( $a = array() ) {
		$a = array_merge( array( 'title' => '', 'subtitle' => '', 'icon' => '', 'meta' => '', 'class' => '', 'id' => '' ), $a );
		echo '<section class="wpfs-card ' . esc_attr( $a['class'] ) . '"' . ( $a['id'] ? ' id="' . esc_attr( $a['id'] ) . '"' : '' ) . '>';
		if ( $a['title'] ) {
			echo '<header class="wpfs-card__head">';
			if ( $a['icon'] ) {
				echo wp_kses( '<span class="wpfs-card__icon">' . wpfs_icon( $a['icon'] ) . '</span>', wpfs_allowed_html() );
			}
			echo '<div class="wpfs-card__titles"><h2>' . esc_html( $a['title'] ) . '</h2>';
			if ( $a['subtitle'] ) {
				echo '<p>' . esc_html( $a['subtitle'] ) . '</p>';
			}
			echo '</div>';
			if ( $a['meta'] ) {
				echo wp_kses( '<div class="wpfs-card__meta">' . wp_kses_post( $a['meta'] ) . '</div>', wpfs_allowed_html() );
			}
			echo '</header>';
		}
		echo '<div class="wpfs-card__body">';
	}

	public static function card_close() {
		echo '</div></section>';
	}

	/**
	 * Toggle switch input.
	 */
	public static function toggle( $name, $checked, $attrs = '' ) {
		return '<label class="wpfs-switch"><input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $checked, true, false ) . ' ' . $attrs . '><span></span></label>';
	}

	/**
	 * Setting row: title + description on the left, control HTML on the right.
	 */
	public static function row( $title, $desc, $control, $icon = '' ) {
		echo wp_kses( '<div class="wpfs-row">' . ( $icon ? '<span class="wpfs-row__icon">' . wpfs_icon( $icon ) . '</span>' : '' ) . '<div class="wpfs-row__text"><strong>' . esc_html( $title ) . '</strong>' . ( $desc ? '<span>' . wp_kses_post( $desc ) . '</span>' : '' ) . '</div><div class="wpfs-row__control">' . wp_kses_post( $control ) . '</div></div>', wpfs_allowed_html() );
	}

	/**
	 * Labelled form control wrapper.
	 */
	public static function field( $label, $control, $help = '', $class = '' ) {
		echo wp_kses( '<div class="wpfs-fieldset ' . esc_attr( $class ) . '"><label class="wpfs-fieldset__label">' . esc_html( $label ) . '</label>' . wp_kses_post( $control ) . ( $help ? '<p class="wpfs-fieldset__help">' . wp_kses_post( $help ) . '</p>' : '' ) . '</div>', wpfs_allowed_html() );
	}

	/**
	 * Segmented radio control. $options: value => label.
	 */
	public static function segment( $name, array $options, $current ) {
		$out = '<div class="wpfs-segment">';
		foreach ( $options as $value => $label ) {
			$out .= '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . checked( (string) $current, (string) $value, false ) . '><span>' . esc_html( $label ) . '</span></label>';
		}
		return $out . '</div>';
	}

	public static function select( $name, array $options, $current, $attrs = '', $class = '' ) {
		$out = '<select class="wpfs-input ' . esc_attr( $class ) . '" name="' . esc_attr( $name ) . '" ' . $attrs . '>';
		foreach ( $options as $value => $label ) {
			$out .= '<option value="' . esc_attr( $value ) . '"' . selected( (string) $current, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		return $out . '</select>';
	}

	public static function input( $name, $value, $attrs = '', $class = '' ) {
		return '<input class="wpfs-input ' . esc_attr( $class ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" ' . $attrs . '>';
	}

	public static function empty_state( $icon, $title, $text = '', $action = '' ) {
		echo wp_kses( '<div class="wpfs-empty">' . wpfs_icon( $icon ) . '<h3>' . esc_html( $title ) . '</h3>' . ( $text ? '<p>' . esc_html( $text ) . '</p>' : '' ) . wp_kses_post( $action ) . '</div>', wpfs_allowed_html() );
	}

	/**
	 * Simple prev/next pagination.
	 */
	public static function pagination( $total, $per_page, $paged ) {
		$pages = max( 1, (int) ceil( $total / $per_page ) );
		if ( $pages <= 1 ) {
			return;
		}
		echo '<nav class="wpfs-pagination">';
		echo wp_kses( '<a class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm' . ( $paged <= 1 ? ' is-disabled' : '' ) . '" href="' . esc_url( wpfs_view_url( array( 'paged' => max( 1, $paged - 1 ) ) ) ) . '">' . wpfs_icon( 'chevron_left' ) . '</a>', wpfs_allowed_html() );
		$start = max( 1, $paged - 2 );
		$end   = min( $pages, $start + 4 );
		for ( $i = $start; $i <= $end; $i++ ) {
			echo '<a class="wpfs-pagination__num' . ( $i === $paged ? ' is-active' : '' ) . '" href="' . esc_url( wpfs_view_url( array( 'paged' => $i ) ) ) . '">' . (int) $i . '</a>';
		}
		echo wp_kses( '<a class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm' . ( $paged >= $pages ? ' is-disabled' : '' ) . '" href="' . esc_url( wpfs_view_url( array( 'paged' => min( $pages, $paged + 1 ) ) ) ) . '">' . wpfs_icon( 'chevron_right' ) . '</a>', wpfs_allowed_html() );
		echo '</nav>';
	}

	/**
	 * Inline SVG sparkline from a numeric series.
	 */
	public static function sparkline( array $series, $width = 80, $height = 22 ) {
		$max = max( 1, max( $series ? $series : array( 0 ) ) );
		$n   = max( 1, count( $series ) - 1 );
		$pts = array();
		foreach ( array_values( $series ) as $i => $v ) {
			$pts[] = round( $i / $n * $width, 1 ) . ',' . round( $height - ( $v / $max ) * ( $height - 2 ) - 1, 1 );
		}
		return '<svg class="wpfs-spark" width="' . (int) $width . '" height="' . (int) $height . '" viewBox="0 0 ' . (int) $width . ' ' . (int) $height . '" aria-hidden="true"><polyline fill="none" stroke="currentColor" stroke-width="1.5" points="' . esc_attr( implode( ' ', $pts ) ) . '"/></svg>';
	}

	/**
	 * Form picker <select> that reloads the page with ?form_id=.
	 */
	public static function form_switcher( $current_id, $page_slug, $include_all = false ) {
		$forms = WPFS_Forms::query();
		echo '<form method="get" class="wpfs-switcher"><input type="hidden" name="page" value="' . esc_attr( $page_slug ) . '">' . wpfs_view_nonce_field() . '<select class="wpfs-input" name="form_id">';
		if ( $include_all ) {
			echo '<option value="0">' . esc_html__( 'All forms', 'ignizee-form-builder' ) . '</option>';
		}
		foreach ( $forms as $form ) {
			echo '<option value="' . esc_attr( $form->id ) . '"' . selected( $current_id, $form->id, false ) . '>' . esc_html( $form->title . ' (#' . $form->id . ')' ) . '</option>';
		}
		echo '</select></form>';
	}

	/**
	 * Resolve ?form_id= for per-form screens; falls back to the most recent form.
	 */
	public static function requested_form() {
		$id = (int) wpfs_get_param( 'form_id', 0 );
		if ( $id ) {
			$form = WPFS_Forms::get( $id );
			if ( $form && WPFS_Roles::can_access_form( $id ) ) {
				return $form;
			}
			return null;
		}
		$recent = WPFS_Forms::query( array( 'limit' => 1 ) );
		return $recent ? $recent[0] : null;
	}
}
