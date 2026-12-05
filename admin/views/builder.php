<?php
/**
 * Form Builder (three-pane: block library · canvas · inspector). Behaviour in assets/js/builder.js.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One-line summary of active spam shields for the canvas footer.
 */
if ( ! function_exists( 'wpfs_builder_spam_summary' ) ) {
function wpfs_builder_spam_summary() {
	$wpfs_parts    = array();
	$wpfs_provider = wpfs_setting( 'spam.provider', 'none' );
	$wpfs_names    = array( 'turnstile' => 'Cloudflare Turnstile', 'recaptcha' => 'reCAPTCHA v3', 'hcaptcha' => 'hCaptcha', 'math' => 'Math challenge' );
	if ( wpfs_setting( 'spam.honeypot', true ) ) {
		$wpfs_parts[] = __( 'Honeypot', 'ignizee-form-builder' );
	}
	if ( isset( $wpfs_names[ $wpfs_provider ] ) ) {
		$wpfs_parts[] = $wpfs_names[ $wpfs_provider ];
	}
	if ( wpfs_setting( 'spam.time_gate', true ) ) {
		$wpfs_parts[] = __( 'time-gate', 'ignizee-form-builder' );
	}
	return $wpfs_parts ? sprintf( /* translators: %s: list */ __( 'Protected by %s', 'ignizee-form-builder' ), implode( ' + ', $wpfs_parts ) ) : __( 'No spam protection enabled', 'ignizee-form-builder' );
}
}

$wpfs_form_id = (int) wpfs_get_param( 'form_id', 0 );
$wpfs_form    = $wpfs_form_id ? WPFS_Forms::get( $wpfs_form_id ) : null;

if ( $wpfs_form_id && ( ! $wpfs_form || ! WPFS_Roles::can_access_form( $wpfs_form_id ) ) ) {
	WPFS_Admin::empty_state( 'error', __( 'Form not found', 'ignizee-form-builder' ), __( 'It may have been deleted, or you do not have access to it.', 'ignizee-form-builder' ), '<a class="wpfs-btn" href="' . esc_url( wpfs_admin_url( 'wpfs-forms' ) ) . '">' . esc_html__( 'Back to forms', 'ignizee-form-builder' ) . '</a>' );
	return;
}

// No form chosen: offer recent forms or a blank canvas.
if ( ! $wpfs_form_id && ! wpfs_get_param( 'new' ) ) {
	$wpfs_recent = WPFS_Forms::query( array( 'limit' => 8 ) );
	WPFS_Admin::page_head(
		array(
			'crumbs'   => array( 'FormForge' => wpfs_admin_url( 'wpfs-forms' ), __( 'Form Builder', 'ignizee-form-builder' ) => '' ),
			'title'    => __( 'Form Builder', 'ignizee-form-builder' ),
			'subtitle' => __( 'Pick a form to edit, start from a blueprint, or open a blank canvas.', 'ignizee-form-builder' ),
			'actions'  => '<a class="wpfs-btn wpfs-btn--secondary" href="' . esc_url( wpfs_admin_url( 'wpfs-templates' ) ) . '">' . wpfs_icon( 'auto_stories' ) . esc_html__( 'Templates', 'ignizee-form-builder' ) . '</a><a class="wpfs-btn" href="' . esc_url( wpfs_admin_url( 'wpfs-builder', array( 'new' => 1 ) ) ) . '">' . wpfs_icon( 'add' ) . esc_html__( 'Blank Form', 'ignizee-form-builder' ) . '</a>',
		)
	);
	if ( ! $wpfs_recent ) {
		WPFS_Admin::empty_state( 'dynamic_form', __( 'No forms yet', 'ignizee-form-builder' ), __( 'Start from a blank canvas or a production-ready blueprint.', 'ignizee-form-builder' ), '<a class="wpfs-btn" href="' . esc_url( wpfs_admin_url( 'wpfs-builder', array( 'new' => 1 ) ) ) . '">' . esc_html__( 'Open blank canvas', 'ignizee-form-builder' ) . '</a>' );
		return;
	}
	echo '<div class="wpfs-grid wpfs-grid--4">';
	foreach ( $wpfs_recent as $wpfs_item ) {
		echo wp_kses( '<a class="wpfs-tile" style="text-decoration:none;color:inherit" href="' . esc_url( wpfs_admin_url( 'wpfs-builder', array( 'form_id' => $wpfs_item->id ) ) ) . '"><div class="wpfs-tile__top"><span class="wpfs-tile__logo">' . wpfs_icon( 'dynamic_form' ) . '</span>' . wpfs_badge( 'published' === $wpfs_item->status ? __( 'Live', 'ignizee-form-builder' ) : __( 'Draft', 'ignizee-form-builder' ), 'published' === $wpfs_item->status ? 'success' : 'warning', true ) . '</div><h3>' . esc_html( $wpfs_item->title ) . '</h3><p class="wpfs-tile__desc">' . esc_html( sprintf( /* translators: 1: fields, 2: time */ __( '%1$d fields · edited %2$s', 'ignizee-form-builder' ), count( WPFS_Forms::input_fields( $wpfs_item ) ), wpfs_time_ago( $wpfs_item->updated_at ) ) ) . '</p></a>', wpfs_allowed_html() );
	}
	echo '</div>';
	return;
}

$wpfs_types = array();
foreach ( WPFS_Forms::field_types() as $wpfs_group_key => $wpfs_group ) {
	foreach ( $wpfs_group['types'] as $wpfs_type => $wpfs_meta ) {
		$wpfs_types[ $wpfs_type ] = array( 'label' => $wpfs_meta[0], 'icon' => $wpfs_meta[1], 'group' => $wpfs_group_key );
	}
}

$wpfs_boot = array(
	'formId'      => $wpfs_form ? $wpfs_form->id : 0,
	'title'       => $wpfs_form ? $wpfs_form->title : __( 'Untitled Form', 'ignizee-form-builder' ),
	'status'      => $wpfs_form ? $wpfs_form->status : 'draft',
	'revision'    => $wpfs_form ? (int) $wpfs_form->revision : 0,
	'updated'     => $wpfs_form ? wpfs_time_ago( $wpfs_form->updated_at ) : '',
	'fields'      => $wpfs_form ? $wpfs_form->fields : array(),
	'settings'    => $wpfs_form ? array_intersect_key( $wpfs_form->settings, array_flip( array( 'heading', 'description', 'eyebrow', 'submit_label' ) ) ) : array( 'heading' => __( 'Get in Touch', 'ignizee-form-builder' ), 'description' => '', 'eyebrow' => '', 'submit_label' => __( 'Submit', 'ignizee-form-builder' ) ),
	'types'       => $wpfs_types,
	'operators'   => WPFS_Conditional::operators(),
	'consent'     => wpfs_setting( 'privacy.consent_label' ),
	'currency'    => wpfs_setting( 'payments.currency', 'USD' ),
	'builderUrl'  => wpfs_admin_url( 'wpfs-builder' ),
	'previewUrl'  => add_query_arg( array( 'wpfs_preview' => '__ID__', '_wpfs_pv' => wp_create_nonce( 'wpfs_preview' ) ), home_url( '/' ) ),
	'settingsUrl' => wpfs_admin_url( 'wpfs-form-settings' ),
	'stylerUrl'   => wpfs_admin_url( 'wpfs-styler' ),
	'entriesUrl'  => wpfs_admin_url( 'wpfs-entries' ),
	'workspace'   => array(
		'settings' => wpfs_admin_url( 'wpfs-form-settings', array( 'wpfs_embed' => 1 ) ),
		'styler'   => wpfs_admin_url( 'wpfs-styler', array( 'wpfs_embed' => 1 ) ),
		'entries'  => wpfs_admin_url( 'wpfs-entries', array( 'wpfs_embed' => 1 ) ),
	),
	'canPublish'  => current_user_can( 'wpfs_edit_forms' ),
);
?>
<?php wp_add_inline_script( 'wpfs-builder', 'window.WPFSBuilderBoot = ' . wp_json_encode( $wpfs_boot ) . ';', 'before' ); ?>

<div class="wpfs-builder__bar" id="wpfs-bar">
	<a class="wpfs-btn wpfs-btn--ghost wpfs-btn--sm" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-forms' ) ); ?>"><?php echo wp_kses( wpfs_icon( 'arrow_back' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Forms', 'ignizee-form-builder' ); ?></a>
	<input type="text" class="wpfs-input wpfs-builder__title" id="wpfs-title" aria-label="<?php esc_attr_e( 'Form title', 'ignizee-form-builder' ); ?>">
	<span id="wpfs-status-badge"></span>
	<span class="wpfs-faint" id="wpfs-save-state"></span>
	<span class="wpfs-toolbar__spacer"></span>
	<div class="wpfs-builder__group" role="group" aria-label="<?php esc_attr_e( 'Preview width', 'ignizee-form-builder' ); ?>">
		<button type="button" class="is-active" data-canvas-device="desktop" title="<?php esc_attr_e( 'Desktop', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'desktop_windows' ), wpfs_allowed_html() ); ?></button>
		<button type="button" data-canvas-device="tablet" title="<?php esc_attr_e( 'Tablet', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'tablet_mac' ), wpfs_allowed_html() ); ?></button>
		<button type="button" data-canvas-device="mobile" title="<?php esc_attr_e( 'Mobile', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'smartphone' ), wpfs_allowed_html() ); ?></button>
	</div>
	<div class="wpfs-builder__group" role="group" aria-label="<?php esc_attr_e( 'History', 'ignizee-form-builder' ); ?>">
		<button type="button" id="wpfs-undo" title="<?php esc_attr_e( 'Undo (Ctrl+Z)', 'ignizee-form-builder' ); ?>" disabled><?php echo wp_kses( wpfs_icon( 'undo' ), wpfs_allowed_html() ); ?></button>
		<button type="button" id="wpfs-redo" title="<?php esc_attr_e( 'Redo (Ctrl+Shift+Z)', 'ignizee-form-builder' ); ?>" disabled><?php echo wp_kses( wpfs_icon( 'redo' ), wpfs_allowed_html() ); ?></button>
	</div>
	<button type="button" class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" id="wpfs-shortcode" hidden><?php echo wp_kses( wpfs_icon( 'code' ), wpfs_allowed_html() ); ?><span></span></button>
	<a class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" id="wpfs-preview" target="_blank" rel="noopener" hidden><?php echo wp_kses( wpfs_icon( 'visibility' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Preview', 'ignizee-form-builder' ); ?></a>
	<button type="button" class="wpfs-btn wpfs-btn--outline wpfs-btn--sm" id="wpfs-save-draft"><?php esc_html_e( 'Save Draft', 'ignizee-form-builder' ); ?></button>
	<button type="button" class="wpfs-btn wpfs-btn--sm" id="wpfs-publish"><?php echo wp_kses( wpfs_icon( 'cloud_upload' ), wpfs_allowed_html() ); ?><span><?php esc_html_e( 'Save & Publish', 'ignizee-form-builder' ); ?></span></button>
</div>

<nav class="wpfs-tabs wpfs-workspace-tabs" id="wpfs-workspace-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Form workspace', 'ignizee-form-builder' ); ?>">
	<button type="button" class="is-active" role="tab" aria-selected="true" data-workspace="build"><?php echo wp_kses( wpfs_icon( 'construction' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Build', 'ignizee-form-builder' ); ?></button>
	<button type="button" role="tab" aria-selected="false" data-workspace="settings"><?php echo wp_kses( wpfs_icon( 'account_tree' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Settings & Logic', 'ignizee-form-builder' ); ?></button>
	<button type="button" role="tab" aria-selected="false" data-workspace="styler"><?php echo wp_kses( wpfs_icon( 'palette' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Theme & Styling', 'ignizee-form-builder' ); ?></button>
	<button type="button" role="tab" aria-selected="false" data-workspace="entries"><?php echo wp_kses( wpfs_icon( 'monitoring' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Entries & Analytics', 'ignizee-form-builder' ); ?></button>
</nav>

<div class="wpfs-workspace" id="wpfs-workspace" hidden>
	<div class="wpfs-workspace__loading" id="wpfs-workspace-loading"><?php esc_html_e( 'Loading…', 'ignizee-form-builder' ); ?></div>
	<iframe id="wpfs-workspace-frame" title="<?php esc_attr_e( 'Form workspace', 'ignizee-form-builder' ); ?>"></iframe>
</div>

<div class="wpfs-builder" id="wpfs-build-pane">
	<aside class="wpfs-panel" aria-label="<?php esc_attr_e( 'Block library', 'ignizee-form-builder' ); ?>">
		<div class="wpfs-panel__head"><h2><?php echo wp_kses( wpfs_icon( 'library_add' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Block Library', 'ignizee-form-builder' ); ?></h2><span class="wpfs-faint"><?php echo esc_html( sprintf( /* translators: %d: count */ __( '%d blocks', 'ignizee-form-builder' ), count( $wpfs_types ) ) ); ?></span></div>
		<div class="wpfs-panel__body">
			<div class="wpfs-search" style="max-width:none"><?php echo wp_kses( wpfs_icon( 'search' ), wpfs_allowed_html() ); ?><input type="search" class="wpfs-input wpfs-input--sm" placeholder="<?php esc_attr_e( 'Search blocks…', 'ignizee-form-builder' ); ?>" data-filter=".wpfs-lib-item"></div>
			<?php foreach ( WPFS_Forms::field_types() as $wpfs_group_key => $wpfs_group ) : ?>
				<details class="wpfs-lib-group" open>
					<summary><?php echo wp_kses( wpfs_icon( $wpfs_group['icon'] ), wpfs_allowed_html() ); ?><?php echo esc_html( $wpfs_group['label'] ); ?></summary>
					<div class="wpfs-lib-grid">
						<?php foreach ( $wpfs_group['types'] as $wpfs_type => $wpfs_meta ) : ?>
							<button type="button" class="wpfs-lib-item" data-type="<?php echo esc_attr( $wpfs_type ); ?>" data-search="<?php echo esc_attr( $wpfs_meta[0] . ' ' . $wpfs_type ); ?>" title="<?php esc_attr_e( 'Click or drag onto the canvas', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( $wpfs_meta[1] ), wpfs_allowed_html() ); ?><?php echo esc_html( $wpfs_meta[0] ); ?></button>
						<?php endforeach; ?>
					</div>
				</details>
			<?php endforeach; ?>
			<p class="wpfs-faint wpfs-mt"><?php esc_html_e( 'Tip: drag blocks to reorder. Step Break splits the form into pages.', 'ignizee-form-builder' ); ?></p>
		</div>
	</aside>

	<main>
		<div class="wpfs-canvas" id="wpfs-canvas" data-device="desktop">
			<div class="wpfs-canvas__head">
				<input type="text" class="wpfs-canvas__eyebrow" id="wpfs-eyebrow" placeholder="<?php esc_attr_e( 'EYEBROW (OPTIONAL)', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Eyebrow', 'ignizee-form-builder' ); ?>">
				<input type="text" class="wpfs-canvas__heading" id="wpfs-heading" placeholder="<?php esc_attr_e( 'Form heading', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Heading', 'ignizee-form-builder' ); ?>">
				<textarea class="wpfs-canvas__desc" id="wpfs-description" rows="2" placeholder="<?php esc_attr_e( 'Short description shown above the form (optional)', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Description', 'ignizee-form-builder' ); ?>"></textarea>
			</div>
			<div class="wpfs-blocks" id="wpfs-blocks" aria-label="<?php esc_attr_e( 'Form fields', 'ignizee-form-builder' ); ?>"></div>
			<div class="wpfs-canvas__submit">
				<input type="text" id="wpfs-submit-label" aria-label="<?php esc_attr_e( 'Submit button label', 'ignizee-form-builder' ); ?>">
				<span class="wpfs-faint"><?php echo wp_kses( wpfs_icon( 'shield' ), wpfs_allowed_html() ); ?> <?php echo esc_html( wpfs_builder_spam_summary() ); ?></span>
			</div>
			<div class="wpfs-dropzone-add" id="wpfs-add-zone">
				<span class="wpfs-add-circle"><?php echo wp_kses( wpfs_icon( 'add' ), wpfs_allowed_html() ); ?></span>
				<div><strong><?php esc_html_e( 'Click or drag blocks here to expand the schema', 'ignizee-form-builder' ); ?></strong></div>
				<div class="wpfs-faint"><?php esc_html_e( 'Supports multi-step pages, conditional logic and custom field keys', 'ignizee-form-builder' ); ?></div>
			</div>
		</div>
	</main>

	<aside class="wpfs-panel wpfs-inspector" aria-label="<?php esc_attr_e( 'Inspector', 'ignizee-form-builder' ); ?>">
		<div class="wpfs-inspector-tabs" role="tablist">
			<button type="button" class="is-active" data-inspector-tab="field"><?php esc_html_e( 'Field Settings', 'ignizee-form-builder' ); ?></button>
			<button type="button" data-inspector-tab="form"><?php esc_html_e( 'Form', 'ignizee-form-builder' ); ?></button>
		</div>
		<div class="wpfs-panel__body" id="wpfs-inspector-field"></div>
		<div class="wpfs-panel__body" id="wpfs-inspector-form" hidden>
			<div class="wpfs-fieldset wpfs-mt"><label class="wpfs-fieldset__label"><?php esc_html_e( 'Form ID', 'ignizee-form-builder' ); ?></label><div id="wpfs-form-id-display" class="wpfs-mono">—</div></div>
			<div class="wpfs-fieldset wpfs-mt"><label class="wpfs-fieldset__label"><?php esc_html_e( 'Embed', 'ignizee-form-builder' ); ?></label><p class="wpfs-fieldset__help"><?php esc_html_e( 'Use the shortcode, or add the “FormForge” block in the block editor.', 'ignizee-form-builder' ); ?></p><div id="wpfs-embed"></div></div>
			<hr class="wpfs-sep">
			<div class="wpfs-stack wpfs-stack--sm" id="wpfs-form-links"></div>
		</div>
	</aside>
</div>
