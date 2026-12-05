<?php
/**
 * Gutenberg block: wpfs/form (dynamic, server-rendered).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Block {

	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
	}

	public static function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		wp_register_script(
			'wpfs-block',
			WPFS_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			WPFS_VERSION,
			true
		);
		wp_register_style( 'wpfs-frontend', WPFS_URL . 'assets/css/frontend.css', array(), WPFS_VERSION );

		register_block_type(
			'wpfs/form',
			array(
				'api_version'     => 2,
				'editor_script'   => 'wpfs-block',
				'editor_style'    => 'wpfs-frontend',
				'render_callback' => array( __CLASS__, 'render' ),
				'attributes'      => array(
					'formId'    => array( 'type' => 'number', 'default' => 0 ),
					'showTitle' => array( 'type' => 'boolean', 'default' => true ),
				),
			)
		);

		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
	}

	public static function editor_data() {
		$forms = array();
		foreach ( WPFS_Forms::query() as $form ) {
			$forms[] = array( 'id' => $form->id, 'title' => $form->title, 'status' => $form->status );
		}
		wp_localize_script(
			'wpfs-block',
			'WPFSBlock',
			array(
				'forms'   => $forms,
				'newUrl'  => wpfs_admin_url( 'wpfs-templates' ),
			)
		);
	}

	public static function render( $attrs ) {
		$id = isset( $attrs['formId'] ) ? (int) $attrs['formId'] : 0;
		if ( ! $id ) {
			return '';
		}
		$preview = defined( 'REST_REQUEST' ) && REST_REQUEST; // ServerSideRender in the editor.
		return WPFS_Renderer::render( $id, array( 'show_title' => ! isset( $attrs['showTitle'] ) || $attrs['showTitle'], 'preview' => $preview ) );
	}
}
