<?php
/**
 * Theme Studio: global default tokens (no form_id) or per-form overrides (?form_id=X).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpfs_form_id = (int) wpfs_get_param( 'form_id', 0 );
$wpfs_form    = $wpfs_form_id ? WPFS_Forms::get( $wpfs_form_id ) : null;
if ( $wpfs_form_id && ( ! $wpfs_form || ! WPFS_Roles::can_access_form( $wpfs_form_id ) ) ) {
	WPFS_Admin::empty_state( 'error', __( 'Form not found', 'ignizee-form-builder' ) );
	return;
}
$wpfs_is_global = ! $wpfs_form;
if ( $wpfs_is_global && ! current_user_can( 'wpfs_manage_settings' ) ) {
	$wpfs_recent = WPFS_Forms::query( array( 'limit' => 1 ) );
	if ( ! $wpfs_recent ) {
		WPFS_Admin::empty_state( 'palette', __( 'No forms to style yet', 'ignizee-form-builder' ) );
		return;
	}
	$wpfs_form      = $wpfs_recent[0];
	$wpfs_is_global = false;
}

$wpfs_inherit = $wpfs_form && ( empty( $wpfs_form->styles ) || ! empty( $wpfs_form->styles['inherit'] ) );
$wpfs_tokens  = WPFS_Styles::resolve( $wpfs_form );
$wpfs_presets = WPFS_Styles::presets();

// Preview form: the form being styled, or the most recent form for global defaults.
$wpfs_preview_form = $wpfs_form;
if ( ! $wpfs_preview_form ) {
	$wpfs_recent       = WPFS_Forms::query( array( 'limit' => 1 ) );
	$wpfs_preview_form = $wpfs_recent ? $wpfs_recent[0] : null;
}

$wpfs_crumbs = array( 'FormForge' => wpfs_admin_url( 'wpfs-forms' ) );
if ( $wpfs_form ) {
	$wpfs_crumbs[ $wpfs_form->title ] = wpfs_admin_url( 'wpfs-builder', array( 'form_id' => $wpfs_form->id ) );
}
$wpfs_crumbs[ __( 'Theme Studio', 'ignizee-form-builder' ) ] = '';

$wpfs_forms_list = WPFS_Forms::query();
$wpfs_switch     = '<form method="get" class="wpfs-switcher"><input type="hidden" name="page" value="wpfs-styler">' . wpfs_view_nonce_field() . '<select class="wpfs-input" name="form_id">';
if ( current_user_can( 'wpfs_manage_settings' ) ) {
	$wpfs_switch .= '<option value="0">' . esc_html__( 'Global defaults (all forms)', 'ignizee-form-builder' ) . '</option>';
}
foreach ( $wpfs_forms_list as $wpfs_item ) {
	$wpfs_switch .= '<option value="' . esc_attr( $wpfs_item->id ) . '"' . selected( $wpfs_form ? $wpfs_form->id : 0, $wpfs_item->id, false ) . '>' . esc_html( $wpfs_item->title . ' (#' . $wpfs_item->id . ')' ) . '</option>';
}
$wpfs_switch .= '</select></form>';

WPFS_Admin::page_head(
	array(
		'crumbs'   => $wpfs_crumbs,
		'badges'   => $wpfs_is_global ? wpfs_badge( __( 'Global defaults', 'ignizee-form-builder' ), 'dark' ) : ( $wpfs_inherit ? wpfs_badge( __( 'Inheriting global theme', 'ignizee-form-builder' ), 'info', true ) : wpfs_badge( __( 'Custom theme', 'ignizee-form-builder' ), 'success', true ) ),
		'title'    => $wpfs_is_global ? __( 'Global Form Styling & Design Engine', 'ignizee-form-builder' ) : __( 'Theme Studio', 'ignizee-form-builder' ),
		'subtitle' => $wpfs_is_global ? __( 'Default typography, colour tokens, field geometry and button styles applied to every form that does not override them.', 'ignizee-form-builder' ) : __( 'Override the global theme for this form only. Changes preview instantly.', 'ignizee-form-builder' ),
		'actions'  => $wpfs_switch,
	)
);

$wpfs_color_fields = array(
	'accent'     => array( __( 'Brand accent & focus', 'ignizee-form-builder' ), '--wpfs-accent' ),
	'bg'         => array( __( 'Form base canvas', 'ignizee-form-builder' ), '--wpfs-bg' ),
	'field_bg'   => array( __( 'Field surface fill', 'ignizee-form-builder' ), '--wpfs-field-bg' ),
	'border'     => array( __( 'Border & divider', 'ignizee-form-builder' ), '--wpfs-border' ),
	'text'       => array( __( 'Text & heading', 'ignizee-form-builder' ), '--wpfs-text' ),
	'focus_glow' => array( __( 'Active focus glow', 'ignizee-form-builder' ), '--wpfs-glow' ),
	'error'      => array( __( 'Validation error', 'ignizee-form-builder' ), '--wpfs-error' ),
	'success'    => array( __( 'Success confirmation', 'ignizee-form-builder' ), '--wpfs-success' ),
);
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="wpfs-styler" data-presets="<?php echo esc_attr( wp_json_encode( wp_list_pluck( $wpfs_presets, 'tokens' ) ) ); ?>">
	<?php WPFS_Admin::form_fields( 'save_styles' ); ?>
	<input type="hidden" name="form_id" value="<?php echo esc_attr( $wpfs_form ? $wpfs_form->id : 0 ); ?>">
	<input type="hidden" name="styles[preset]" value="<?php echo esc_attr( $wpfs_tokens['preset'] ); ?>" data-token="preset">

	<div class="wpfs-layout wpfs-layout--wide-aside" style="grid-template-columns:minmax(0,1fr) minmax(0,1.15fr)">
		<div class="wpfs-stack">
			<?php if ( ! $wpfs_is_global ) : ?>
				<?php WPFS_Admin::card_open(); ?>
					<?php WPFS_Admin::row( __( 'Use global theme', 'ignizee-form-builder' ), __( 'When on, this form follows Global Settings and the controls below are ignored.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'inherit', $wpfs_inherit, 'id="wpfs-inherit"' ), 'link' ); ?>
				<?php WPFS_Admin::card_close(); ?>
			<?php endif; ?>

			<div class="wpfs-stack" id="wpfs-style-controls">
			<?php WPFS_Admin::card_open( array( 'title' => __( 'Preset Archetypes', 'ignizee-form-builder' ), 'subtitle' => __( 'Typography, corner geometry and colour tokens in one click.', 'ignizee-form-builder' ), 'icon' => 'palette', 'meta' => '<span class="wpfs-faint">' . count( $wpfs_presets ) . ' ' . esc_html__( 'curated', 'ignizee-form-builder' ) . '</span>' ) ); ?>
				<div class="wpfs-stack wpfs-stack--sm">
					<?php foreach ( $wpfs_presets as $wpfs_key => $wpfs_preset ) : ?>
						<label class="wpfs-option wpfs-option--light">
							<input type="radio" name="wpfs_preset_pick" value="<?php echo esc_attr( $wpfs_key ); ?>" <?php checked( $wpfs_tokens['preset'], $wpfs_key ); ?> data-preset>
							<span class="wpfs-option__box" style="flex-direction:row;align-items:center;gap:12px">
								<span class="wpfs-swatches"><?php foreach ( $wpfs_preset['swatch'] as $wpfs_c ) : ?><i style="background:<?php echo esc_attr( $wpfs_c ); ?>"></i><?php endforeach; ?></span>
								<span style="flex:1"><strong style="color:inherit"><?php echo esc_html( $wpfs_preset['label'] ); ?></strong><span style="display:block"><?php echo esc_html( $wpfs_preset['meta'] ); ?></span></span>
								<?php echo wp_kses( wpfs_icon( 'arrow_forward' ), wpfs_allowed_html() ); ?>
							</span>
						</label>
					<?php endforeach; ?>
				</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php WPFS_Admin::card_open( array( 'title' => __( 'Typography Hierarchy', 'ignizee-form-builder' ), 'icon' => 'text_fields' ) ); ?>
				<div class="wpfs-grid wpfs-grid--2">
					<?php WPFS_Admin::field( __( 'Body / input font', 'ignizee-form-builder' ), WPFS_Admin::select( 'styles[font]', array_combine( WPFS_Styles::fonts(), WPFS_Styles::fonts() ), $wpfs_tokens['font'], 'data-token="font"' ) ); ?>
					<?php WPFS_Admin::field( __( 'Heading font', 'ignizee-form-builder' ), WPFS_Admin::select( 'styles[heading_font]', array_combine( WPFS_Styles::fonts(), WPFS_Styles::fonts() ), $wpfs_tokens['heading_font'], 'data-token="heading_font"' ) ); ?>
					<div class="wpfs-fieldset"><label class="wpfs-fieldset__label wpfs-flex wpfs-flex--between"><?php esc_html_e( 'Label size', 'ignizee-form-builder' ); ?> <span class="wpfs-mono" id="ro-label"><?php echo (int) $wpfs_tokens['label_size']; ?>px</span></label><input type="range" min="11" max="20" name="styles[label_size]" value="<?php echo esc_attr( $wpfs_tokens['label_size'] ); ?>" data-token="label_size" data-readout="#ro-label" data-unit="px"></div>
					<div class="wpfs-fieldset"><label class="wpfs-fieldset__label wpfs-flex wpfs-flex--between"><?php esc_html_e( 'Input text size', 'ignizee-form-builder' ); ?> <span class="wpfs-mono" id="ro-input"><?php echo (int) $wpfs_tokens['input_size']; ?>px</span></label><input type="range" min="12" max="20" name="styles[input_size]" value="<?php echo esc_attr( $wpfs_tokens['input_size'] ); ?>" data-token="input_size" data-readout="#ro-input" data-unit="px"></div>
				</div>
				<div class="wpfs-mt"><?php WPFS_Admin::row( __( 'Uppercase micro-labels', 'ignizee-form-builder' ), __( 'Tracked, uppercase labels for an architectural rhythm.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'styles[uppercase_labels]', $wpfs_tokens['uppercase_labels'], 'data-token="uppercase_labels"' ) ); ?></div>
			<?php WPFS_Admin::card_close(); ?>

			<?php WPFS_Admin::card_open( array( 'title' => __( 'Color Tokens & Glow', 'ignizee-form-builder' ), 'icon' => 'colorize', 'meta' => '<span class="wpfs-faint">CSS custom properties</span>' ) ); ?>
				<div class="wpfs-grid wpfs-grid--2">
					<?php foreach ( $wpfs_color_fields as $wpfs_key => $wpfs_meta ) : ?>
						<div class="wpfs-fieldset">
							<label class="wpfs-label-sm"><?php echo esc_html( $wpfs_meta[0] ); ?></label>
							<div class="wpfs-color"><input type="color" value="<?php echo esc_attr( $wpfs_tokens[ $wpfs_key ] ); ?>" aria-label="<?php echo esc_attr( $wpfs_meta[0] ); ?>"><input type="text" class="wpfs-input" name="styles[<?php echo esc_attr( $wpfs_key ); ?>]" value="<?php echo esc_attr( strtoupper( $wpfs_tokens[ $wpfs_key ] ) ); ?>" data-token="<?php echo esc_attr( $wpfs_key ); ?>" maxlength="7"></div>
							<span class="wpfs-faint"><?php echo esc_html( $wpfs_meta[1] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="wpfs-mt"><?php WPFS_Admin::field( __( 'Appearance', 'ignizee-form-builder' ), WPFS_Admin::segment( 'styles[appearance]', array( 'light' => __( 'Light', 'ignizee-form-builder' ), 'dark' => __( 'Dark', 'ignizee-form-builder' ), 'auto' => __( 'Follow visitor OS', 'ignizee-form-builder' ) ), $wpfs_tokens['appearance'] ), __( '“Follow visitor OS” swaps to a dark palette when the visitor’s device is in dark mode.', 'ignizee-form-builder' ) ); ?></div>
			<?php WPFS_Admin::card_close(); ?>

			<?php WPFS_Admin::card_open( array( 'title' => __( 'Field Geometry, Density & Hit-Targets', 'ignizee-form-builder' ), 'icon' => 'square_foot' ) ); ?>
				<div class="wpfs-fieldset"><label class="wpfs-fieldset__label wpfs-flex wpfs-flex--between"><?php esc_html_e( 'Corner radius', 'ignizee-form-builder' ); ?> <span class="wpfs-mono" id="ro-radius"><?php echo (int) $wpfs_tokens['radius']; ?>px</span></label><input type="range" min="0" max="24" name="styles[radius]" value="<?php echo esc_attr( $wpfs_tokens['radius'] ); ?>" data-token="radius" data-readout="#ro-radius" data-unit="px"><div class="wpfs-flex wpfs-flex--between wpfs-faint"><span>Sharp 0px</span><span>Smooth 8px</span><span>Pill 24px</span></div></div>
				<div class="wpfs-mt"><?php WPFS_Admin::field( __( 'Field height & touch target', 'ignizee-form-builder' ), WPFS_Admin::segment( 'styles[field_height]', array( '38' => 'Compact 38', '44' => 'Comfort 44', '52' => 'Spacious 52' ), (string) $wpfs_tokens['field_height'] ), __( '44px meets WCAG 2.2 target-size guidance.', 'ignizee-form-builder' ) ); ?></div>
				<div class="wpfs-mt"><?php WPFS_Admin::field( __( 'Field base shadow', 'ignizee-form-builder' ), WPFS_Admin::segment( 'styles[shadow]', array( 'none' => __( 'None', 'ignizee-form-builder' ), 'subtle' => __( 'Subtle', 'ignizee-form-builder' ), 'inset' => __( 'Inset', 'ignizee-form-builder' ) ), $wpfs_tokens['shadow'] ) ); ?></div>
			<?php WPFS_Admin::card_close(); ?>

			<?php WPFS_Admin::card_open( array( 'title' => __( 'Submit Button & CTA', 'ignizee-form-builder' ), 'icon' => 'smart_button' ) ); ?>
				<?php WPFS_Admin::field( __( 'Button style', 'ignizee-form-builder' ), WPFS_Admin::segment( 'styles[button_style]', array( 'solid' => __( 'Solid', 'ignizee-form-builder' ), 'gradient' => __( 'Gradient', 'ignizee-form-builder' ), 'outline' => __( 'Outline', 'ignizee-form-builder' ), 'ghost' => __( 'Ghost tone', 'ignizee-form-builder' ) ), $wpfs_tokens['button_style'] ) ); ?>
				<div class="wpfs-mt"><?php WPFS_Admin::field( __( 'Alignment', 'ignizee-form-builder' ), WPFS_Admin::segment( 'styles[button_align]', array( 'left' => __( 'Left', 'ignizee-form-builder' ), 'center' => __( 'Center', 'ignizee-form-builder' ), 'full' => __( 'Full width', 'ignizee-form-builder' ) ), $wpfs_tokens['button_align'] ) ); ?></div>
				<?php if ( $wpfs_form ) : ?>
					<p class="wpfs-faint wpfs-mt"><?php printf( /* translators: %s: link */ esc_html__( 'The button label is edited in the %s.', 'ignizee-form-builder' ), '<a href="' . esc_url( wpfs_admin_url( 'wpfs-builder', array( 'form_id' => $wpfs_form->id ) ) ) . '">' . esc_html__( 'Form Builder', 'ignizee-form-builder' ) . '</a>' ); ?></p>
				<?php endif; ?>
			<?php WPFS_Admin::card_close(); ?>

			<details class="wpfs-card" style="padding:0">
				<div class="wpfs-card__head" style="padding-bottom:18px"><span class="wpfs-card__icon"><?php echo wp_kses( wpfs_icon( 'code' ), wpfs_allowed_html() ); ?></span><div class="wpfs-card__titles"><h2><?php esc_html_e( 'Generated CSS Variables', 'ignizee-form-builder' ); ?></h2><p><?php esc_html_e( 'Review the current theme tokens used by the form.', 'ignizee-form-builder' ); ?></p></div></div>
				<div class="wpfs-card__body">
					<div class="wpfs-code-head wpfs-mt"><span><?php esc_html_e( 'Generated variables', 'ignizee-form-builder' ); ?></span><button type="button" class="wpfs-btn wpfs-btn--xs wpfs-btn--secondary" id="wpfs-copy-vars"><?php esc_html_e( 'Copy CSS', 'ignizee-form-builder' ); ?></button></div>
					<pre class="wpfs-code" id="wpfs-vars-out"></pre>
				</div>
			</details>
			</div>
		</div>

		<div class="wpfs-stack wpfs-sticky">
			<?php
			WPFS_Admin::card_open(
				array(
					'title' => __( 'Live Canvas Preview', 'ignizee-form-builder' ),
					'icon'  => 'visibility',
					'meta'  => '<div class="wpfs-builder__group"><button type="button" class="is-active" data-device="desktop" data-target="#wpfs-stage" title="Desktop">' . wpfs_icon( 'desktop_windows' ) . '</button><button type="button" data-device="tablet" data-target="#wpfs-stage" title="Tablet">' . wpfs_icon( 'tablet_mac' ) . '</button><button type="button" data-device="mobile" data-target="#wpfs-stage" title="Mobile">' . wpfs_icon( 'smartphone' ) . '</button></div><button type="button" class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" id="wpfs-test-validation">' . wpfs_icon( 'rule' ) . esc_html__( 'Test validation', 'ignizee-form-builder' ) . '</button>',
				)
			);
			?>
				<div class="wpfs-preview-stage" id="wpfs-stage" data-device="desktop">
					<div class="wpfs-preview-frame" id="wpfs-preview">
						<?php
						if ( $wpfs_preview_form ) {
							echo wp_kses( WPFS_Renderer::render( $wpfs_preview_form->id, array( 'preview' => true ) ), wpfs_allowed_html() );
						} else {
							WPFS_Admin::empty_state( 'dynamic_form', __( 'No form to preview', 'ignizee-form-builder' ), __( 'Create a form first; it will be used as the live preview.', 'ignizee-form-builder' ) );
						}
						?>
					</div>
				</div>
			<?php WPFS_Admin::card_close(); ?>

			<div class="wpfs-grid wpfs-grid--3">
				<div class="wpfs-stat"><span class="wpfs-stat__label"><?php esc_html_e( 'Text contrast', 'ignizee-form-builder' ); ?></span><div class="wpfs-stat__value" style="font-size:22px" id="wpfs-contrast-text">—</div><div class="wpfs-stat__foot" id="wpfs-contrast-text-note"></div></div>
				<div class="wpfs-stat"><span class="wpfs-stat__label"><?php esc_html_e( 'Button contrast', 'ignizee-form-builder' ); ?></span><div class="wpfs-stat__value" style="font-size:22px" id="wpfs-contrast-btn">—</div><div class="wpfs-stat__foot" id="wpfs-contrast-btn-note"></div></div>
				<div class="wpfs-stat"><span class="wpfs-stat__label"><?php esc_html_e( 'Field border', 'ignizee-form-builder' ); ?></span><div class="wpfs-stat__value" style="font-size:22px" id="wpfs-contrast-border">—</div><div class="wpfs-stat__foot"><?php esc_html_e( 'WCAG 1.4.11 needs 3:1', 'ignizee-form-builder' ); ?></div></div>
			</div>
		</div>
	</div>

	<div class="wpfs-savebar">
		<div><strong><?php echo esc_html( $wpfs_is_global ? __( 'Global theme', 'ignizee-form-builder' ) : $wpfs_form->title ); ?></strong> · <span id="wpfs-style-dirty"><?php esc_html_e( 'No unsaved changes', 'ignizee-form-builder' ); ?></span></div>
		<div class="wpfs-flex">
			<button type="submit" name="reset" value="1" class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" data-confirm="<?php esc_attr_e( 'Reset these styles to their defaults?', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'restart_alt' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Reset defaults', 'ignizee-form-builder' ); ?></button>
			<button type="submit" class="wpfs-btn wpfs-btn--blue wpfs-btn--sm"><?php echo wp_kses( wpfs_icon( 'check' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Save & Apply Styles', 'ignizee-form-builder' ); ?></button>
		</div>
	</div>
</form>
