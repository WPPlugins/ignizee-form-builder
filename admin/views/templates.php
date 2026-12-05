<?php
/**
 * Template Hub (page: wpfs-templates).
 *
 * Included from WPFS_Admin::render(); use static helpers only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpfs_templates = WPFS_Templates::all();
$wpfs_cats      = WPFS_Templates::categories();
$wpfs_caps      = WPFS_Admin_Forms::cap_labels();
$wpfs_types     = array();
foreach ( WPFS_Forms::field_types() as $wpfs_group ) {
	foreach ( $wpfs_group['types'] as $wpfs_type => $wpfs_def ) {
		$wpfs_types[ $wpfs_type ] = $wpfs_def[0];
	}
}

// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only filter.
$wpfs_cat = sanitize_key( wpfs_get_param( 'cat', 'all' ) );
if ( 'all' !== $wpfs_cat && ! isset( $wpfs_cats[ $wpfs_cat ] ) ) {
	$wpfs_cat = 'all';
}

$wpfs_cat_counts = array_fill_keys( array_keys( $wpfs_cats ), 0 );
$wpfs_spotlight  = null;
foreach ( $wpfs_templates as $wpfs_slug => $wpfs_tpl ) {
	if ( isset( $wpfs_cat_counts[ $wpfs_tpl['category'] ] ) ) {
		$wpfs_cat_counts[ $wpfs_tpl['category'] ]++;
	}
	if ( ! $wpfs_spotlight && ! empty( $wpfs_tpl['spotlight'] ) ) {
		$wpfs_spotlight = $wpfs_slug;
	}
}

$wpfs_actions  = '<button type="button" class="wpfs-btn wpfs-btn--outline" data-modal-open="#wpfs-import-modal">' . wpfs_icon( 'upload' ) . esc_html__( 'Import JSON Schema', 'ignizee-form-builder' ) . '</button>';
$wpfs_actions .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wpfsa-inline-form">';
ob_start();
WPFS_Admin::form_fields( 'form_create_blank' );
$wpfs_actions .= ob_get_clean();
$wpfs_actions .= '<button type="submit" class="wpfs-btn">' . wpfs_icon( 'add_circle' ) . esc_html__( 'Create Blank Form', 'ignizee-form-builder' ) . '</button></form>';

/**
 * Field list + JSON modals for a template.
 */
$wpfs_modal = static function ( $wpfs_v_slug, $wpfs_v_tpl ) use ( $wpfs_types ) {
	?>
	<div class="wpfs-modal" id="wpfs-tpl-preview-<?php echo esc_attr( $wpfs_v_slug ); ?>" hidden>
		<div class="wpfs-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="wpfs-tpl-preview-title-<?php echo esc_attr( $wpfs_v_slug ); ?>">
			<div class="wpfs-modal__head">
				<h2 id="wpfs-tpl-preview-title-<?php echo esc_attr( $wpfs_v_slug ); ?>"><?php echo esc_html( $wpfs_v_tpl['title'] ); ?></h2>
				<button type="button" class="wpfs-btn wpfs-btn--ghost wpfs-btn--icon" data-modal-close aria-label="<?php esc_attr_e( 'Close', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'close' ), wpfs_allowed_html() ); ?></button>
			</div>
			<div class="wpfs-modal__body">
				<p class="wpfs-muted wpfs-mb"><?php echo esc_html( $wpfs_v_tpl['desc'] ); ?></p>
				<?php if ( ! empty( $wpfs_v_tpl['settings']['heading'] ) ) : ?>
					<p class="wpfs-mb"><span class="wpfs-label-sm"><?php esc_html_e( 'Heading', 'ignizee-form-builder' ); ?></span><br><strong><?php echo esc_html( $wpfs_v_tpl['settings']['heading'] ); ?></strong></p>
				<?php endif; ?>
				<table class="wpfs-table">
					<thead><tr><th>#</th><th><?php esc_html_e( 'Label', 'ignizee-form-builder' ); ?></th><th><?php esc_html_e( 'Type', 'ignizee-form-builder' ); ?></th><th><?php esc_html_e( 'Required', 'ignizee-form-builder' ); ?></th></tr></thead>
					<tbody>
					<?php
					$wpfs_n = 0;
					foreach ( $wpfs_v_tpl['fields'] as $wpfs_field ) :
						if ( 'step' === $wpfs_field['type'] ) :
							?>
							<tr class="wpfsa-step-row"><td colspan="4"><?php echo wp_kses( wpfs_icon( 'view_week' ), wpfs_allowed_html() ); ?><?php echo esc_html( sprintf( /* translators: %s: step label */ __( 'Step: %s', 'ignizee-form-builder' ), $wpfs_field['label'] ) ); ?></td></tr>
							<?php
							continue;
						endif;
						$wpfs_n++;
						$wpfs_v_label = '' !== $wpfs_field['label'] ? $wpfs_field['label'] : ( 'consent' === $wpfs_field['type'] ? __( 'Consent checkbox (site default label)', 'ignizee-form-builder' ) : '—' );
						?>
						<tr>
							<td class="wpfs-faint"><?php echo (int) $wpfs_n; ?></td>
							<td>
								<?php echo esc_html( $wpfs_v_label ); ?>
								<?php if ( ! empty( $wpfs_field['options'] ) ) : ?>
									<div class="wpfs-table__sub"><?php echo esc_html( implode( ', ', wp_list_pluck( $wpfs_field['options'], 'label' ) ) ); ?></div>
								<?php endif; ?>
								<?php if ( ! empty( $wpfs_field['logic']['enabled'] ) ) : ?>
									<div class="wpfs-table__sub"><?php echo wp_kses( wpfs_icon( 'account_tree' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Conditionally shown', 'ignizee-form-builder' ); ?></div>
								<?php endif; ?>
							</td>
							<td><span class="wpfs-chip"><?php echo esc_html( isset( $wpfs_types[ $wpfs_field['type'] ] ) ? $wpfs_types[ $wpfs_field['type'] ] : $wpfs_field['type'] ); ?></span></td>
							<td><?php echo wp_kses( ! empty( $wpfs_field['required'] ) ? wpfs_badge( __( 'Required', 'ignizee-form-builder' ), 'info' ) : '<span class="wpfs-faint">' . esc_html__( 'Optional', 'ignizee-form-builder' ) . '</span>', wpfs_allowed_html() ); ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<form class="wpfs-modal__foot" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php WPFS_Admin::form_fields( 'template_install' ); ?>
				<input type="hidden" name="template" value="<?php echo esc_attr( $wpfs_v_slug ); ?>">
				<button type="button" class="wpfs-btn wpfs-btn--secondary" data-modal-close><?php esc_html_e( 'Close', 'ignizee-form-builder' ); ?></button>
				<button type="submit" class="wpfs-btn"><?php esc_html_e( 'Use Template', 'ignizee-form-builder' ); ?></button>
			</form>
		</div>
	</div>
	<?php
	$wpfs_json = wp_json_encode( $wpfs_v_tpl['fields'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	?>
	<div class="wpfs-modal" id="wpfs-tpl-json-<?php echo esc_attr( $wpfs_v_slug ); ?>" hidden>
		<div class="wpfs-modal__dialog" role="dialog" aria-modal="true">
			<div class="wpfs-modal__head">
				<h2><?php echo esc_html( sprintf( /* translators: %s: template title */ __( '%s — field schema', 'ignizee-form-builder' ), $wpfs_v_tpl['title'] ) ); ?></h2>
				<button type="button" class="wpfs-btn wpfs-btn--ghost wpfs-btn--icon" data-modal-close aria-label="<?php esc_attr_e( 'Close', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'close' ), wpfs_allowed_html() ); ?></button>
			</div>
			<div class="wpfs-modal__body">
				<div class="wpfs-code-head"><span><?php echo esc_html( $wpfs_v_slug . '.json' ); ?></span><button type="button" class="wpfs-link-btn" data-copy="<?php echo esc_attr( $wpfs_json ); ?>"><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Copy', 'ignizee-form-builder' ); ?></button></div>
				<pre class="wpfs-code"><?php echo esc_html( $wpfs_json ); ?></pre>
			</div>
		</div>
	</div>
	<?php
};
?>
<div class="wpfsa-templates">
	<?php
	WPFS_Admin::page_head(
		array(
			'crumbs'   => array(
				__( 'Library & Presets', 'ignizee-form-builder' ) => '',
				__( 'Template Hub', 'ignizee-form-builder' )      => '',
			),
			'title'    => __( 'Template Hub & Accelerators', 'ignizee-form-builder' ),
			'subtitle' => sprintf( /* translators: %d: number of templates */ __( 'Browse %d production-ready form schemas. Each one installs as an editable draft you can customize in the builder.', 'ignizee-form-builder' ), count( $wpfs_templates ) ),
			'actions'  => $wpfs_actions,
		)
	);
	?>

	<section class="wpfs-card wpfs-mb wpfsa-tpl-search">
		<div class="wpfs-card__body wpfs-flex wpfs-flex--wrap">
			<div class="wpfs-search wpfsa-tpl-search__box">
				<?php echo wp_kses( wpfs_icon( 'search' ), wpfs_allowed_html() ); ?>
				<input class="wpfs-input wpfs-input--tint" type="search" id="wpfsa-tpl-q" data-filter=".wpfsa-tpl-item" placeholder="<?php esc_attr_e( 'Search templates by title, slug, capability (e.g. stripe, upload, survey)…', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Search templates', 'ignizee-form-builder' ); ?>">
			</div>
			<div class="wpfs-flex wpfs-flex--wrap">
				<span class="wpfs-label-sm"><?php esc_html_e( 'Quick filter:', 'ignizee-form-builder' ); ?></span>
				<?php foreach ( array( 'stripe', 'multipage', 'logic', 'uploads' ) as $wpfs_q ) : ?>
					<button type="button" class="wpfs-chip wpfsa-chip-btn" data-quick-filter="#<?php echo esc_attr( $wpfs_q ); ?>">#<?php echo esc_html( $wpfs_q ); ?></button>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<?php
	if ( $wpfs_spotlight && 'all' === $wpfs_cat ) :
		$wpfs_tpl    = $wpfs_templates[ $wpfs_spotlight ];
		$wpfs_steps  = WPFS_Admin_Forms::step_count( $wpfs_tpl['fields'] );
		$wpfs_inputs = WPFS_Templates::count_inputs( $wpfs_tpl );
		$wpfs_req    = count(
			array_filter(
				$wpfs_tpl['fields'],
				function ( $wpfs_f ) {
					return ! empty( $wpfs_f['required'] );
				}
			)
		);
		?>
		<section class="wpfs-spotlight wpfsa-spotlight">
			<div>
				<div class="wpfs-flex wpfs-flex--wrap">
					<?php echo wp_kses( wpfs_badge( __( 'Spotlight Template', 'ignizee-form-builder' ), 'info' ), wpfs_allowed_html() ); ?>
					<?php if ( isset( $wpfs_cats[ $wpfs_tpl['category'] ] ) ) : ?>
						<span class="wpfsa-dark-chip"><?php echo esc_html( $wpfs_cats[ $wpfs_tpl['category'] ] ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $wpfs_tpl['badge'] ) ) : ?>
						<span class="wpfsa-dark-chip"><?php echo esc_html( $wpfs_tpl['badge'] ); ?></span>
					<?php endif; ?>
				</div>
				<h2><?php echo esc_html( $wpfs_tpl['title'] ); ?></h2>
				<p><?php echo esc_html( $wpfs_tpl['desc'] ); ?></p>
				<div class="wpfs-spotlight__stats">
					<?php if ( $wpfs_steps ) : ?>
						<div><b><?php echo esc_html( sprintf( /* translators: %d: steps */ _n( '%d Step', '%d Steps', $wpfs_steps, 'ignizee-form-builder' ), $wpfs_steps ) ); ?></b><small><?php esc_html_e( 'Paged with progress bar', 'ignizee-form-builder' ); ?></small></div>
					<?php endif; ?>
					<div><b><?php echo esc_html( number_format_i18n( $wpfs_inputs ) ); ?></b><small><?php esc_html_e( 'Input fields', 'ignizee-form-builder' ); ?></small></div>
					<div><b><?php echo esc_html( number_format_i18n( $wpfs_req ) ); ?></b><small><?php esc_html_e( 'Required fields', 'ignizee-form-builder' ); ?></small></div>
					<?php if ( ! empty( $wpfs_tpl['fill'] ) ) : ?>
						<div><b class="wpfsa-accent"><?php echo esc_html( $wpfs_tpl['fill'] ); ?></b><small><?php esc_html_e( 'Estimated fill time', 'ignizee-form-builder' ); ?></small></div>
					<?php endif; ?>
				</div>
			</div>
			<div class="wpfsa-spotlight__side">
				<div class="wpfsa-schema-box">
					<div class="wpfs-flex wpfs-flex--between">
						<span class="wpfs-label-sm"><?php esc_html_e( 'Blueprint schema', 'ignizee-form-builder' ); ?></span>
						<code><?php echo esc_html( 'template: ' . $wpfs_spotlight ); ?></code>
					</div>
					<div class="wpfsa-schema-box__bars">
						<?php foreach ( $wpfs_caps as $wpfs_cap => $wpfs_cap_def ) : ?>
							<i class="<?php echo in_array( $wpfs_cap, (array) $wpfs_tpl['caps'], true ) ? 'is-on' : ''; ?>"></i>
						<?php endforeach; ?>
					</div>
					<div class="wpfs-flex wpfs-flex--wrap">
						<?php foreach ( (array) $wpfs_tpl['caps'] as $wpfs_cap ) : ?>
							<?php if ( isset( $wpfs_caps[ $wpfs_cap ] ) ) : ?>
								<span class="wpfsa-cap-on"><?php echo wp_kses( wpfs_icon( $wpfs_caps[ $wpfs_cap ][1] ), wpfs_allowed_html() ); ?><?php echo esc_html( $wpfs_caps[ $wpfs_cap ][0] ); ?></span>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</div>
				<form class="wpfs-flex" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php WPFS_Admin::form_fields( 'template_install' ); ?>
					<input type="hidden" name="template" value="<?php echo esc_attr( $wpfs_spotlight ); ?>">
					<button type="submit" class="wpfs-btn wpfsa-btn-light"><?php echo wp_kses( wpfs_icon( 'bolt' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Use This Template', 'ignizee-form-builder' ); ?></button>
					<button type="button" class="wpfs-btn wpfsa-btn-dark-icon" data-modal-open="#wpfs-tpl-preview-<?php echo esc_attr( $wpfs_spotlight ); ?>" title="<?php esc_attr_e( 'Preview fields', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Preview fields', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'visibility' ), wpfs_allowed_html() ); ?></button>
				</form>
			</div>
		</section>
	<?php endif; ?>

	<div class="wpfsa-cat-tabs">
		<?php
		$wpfs_tab_list = array( 'all' => array( __( 'All Templates', 'ignizee-form-builder' ), '', count( $wpfs_templates ) ) );
		foreach ( $wpfs_cats as $wpfs_key => $wpfs_label ) {
			$wpfs_tab_list[ $wpfs_key ] = array( $wpfs_label, '', $wpfs_cat_counts[ $wpfs_key ] );
		}
		WPFS_Admin::tabs( $wpfs_tab_list, $wpfs_cat, 'cat' );
		?>
	</div>

	<div class="wpfs-flex wpfs-flex--wrap wpfs-mb wpfsa-cap-filter">
		<span class="wpfs-label-sm"><?php esc_html_e( 'Capabilities:', 'ignizee-form-builder' ); ?></span>
		<?php foreach ( $wpfs_caps as $wpfs_cap => $wpfs_cap_def ) : ?>
			<button type="button" class="wpfsa-cap-btn" data-cap-filter="<?php echo esc_attr( $wpfs_cap ); ?>" aria-pressed="false"><?php echo wp_kses( wpfs_icon( $wpfs_cap_def[1] ), wpfs_allowed_html() ); ?><?php echo esc_html( $wpfs_cap_def[0] ); ?></button>
		<?php endforeach; ?>
	</div>

	<div class="wpfs-grid wpfs-grid--4 wpfsa-tpl-grid">
		<?php
		$wpfs_shown = 0;
		foreach ( $wpfs_templates as $wpfs_slug => $wpfs_tpl ) :
			if ( 'all' !== $wpfs_cat && $wpfs_tpl['category'] !== $wpfs_cat ) {
				continue;
			}
			$wpfs_shown++;
			$wpfs_cap_names = array();
			foreach ( (array) $wpfs_tpl['caps'] as $wpfs_cap ) {
				if ( isset( $wpfs_caps[ $wpfs_cap ] ) ) {
					$wpfs_cap_names[ $wpfs_cap ] = $wpfs_caps[ $wpfs_cap ][0];
				}
			}
			$wpfs_cat_label = isset( $wpfs_cats[ $wpfs_tpl['category'] ] ) ? $wpfs_cats[ $wpfs_tpl['category'] ] : '';
			$wpfs_haystack  = implode( ' ', array_merge( array( $wpfs_tpl['title'], $wpfs_slug, $wpfs_tpl['desc'], $wpfs_cat_label, isset( $wpfs_tpl['badge'] ) ? $wpfs_tpl['badge'] : '' ), $wpfs_cap_names, array_map( function ( $wpfs_c ) { return '#' . $wpfs_c; }, array_keys( $wpfs_cap_names ) ), wp_list_pluck( $wpfs_tpl['fields'], 'type' ) ) );
			$wpfs_inputs    = WPFS_Templates::count_inputs( $wpfs_tpl );
			?>
			<article class="wpfs-tpl wpfsa-tpl-item" data-search="<?php echo esc_attr( $wpfs_haystack ); ?>" data-caps="<?php echo esc_attr( implode( ' ', array_keys( $wpfs_cap_names ) ) ); ?>">
				<div class="wpfs-tpl__preview">
					<div class="wpfs-tpl__preview-top">
						<span class="wpfsa-cat-pill"><?php echo esc_html( $wpfs_cat_label ); ?></span>
						<span><?php echo esc_html( sprintf( /* translators: %d: fields */ _n( '%d Field', '%d Fields', $wpfs_inputs, 'ignizee-form-builder' ), $wpfs_inputs ) ); ?></span>
					</div>
					<?php echo wp_kses( WPFS_Admin_Forms::template_preview( $wpfs_tpl, 3 ), wpfs_allowed_html() ); ?>
					<div class="wpfs-tpl__preview-top wpfsa-tpl-preview-foot">
						<?php echo wp_kses( ! empty( $wpfs_tpl['badge'] ) ? wpfs_badge( $wpfs_tpl['badge'], 'dark' ) : '<span></span>', wpfs_allowed_html() ); ?>
						<?php if ( ! empty( $wpfs_tpl['fill'] ) ) : ?>
							<span title="<?php esc_attr_e( 'Estimated fill time', 'ignizee-form-builder' ); ?>"><?php echo esc_html( sprintf( /* translators: %s: time */ __( '%s fill', 'ignizee-form-builder' ), $wpfs_tpl['fill'] ) ); ?></span>
						<?php endif; ?>
					</div>
				</div>
				<div class="wpfs-tpl__body">
					<h3><?php echo esc_html( $wpfs_tpl['title'] ); ?></h3>
					<p><?php echo esc_html( $wpfs_tpl['desc'] ); ?></p>
					<div class="wpfs-flex wpfs-flex--wrap wpfsa-tags">
						<?php
						$wpfs_steps = WPFS_Admin_Forms::step_count( $wpfs_tpl['fields'] );
						if ( $wpfs_steps ) {
							echo '<span class="wpfs-chip">' . esc_html( sprintf( /* translators: %d: steps */ __( '%d steps', 'ignizee-form-builder' ), $wpfs_steps ) ) . '</span>';
						}
						foreach ( $wpfs_cap_names as $wpfs_cap => $wpfs_name ) {
							if ( 'multipage' === $wpfs_cap && $wpfs_steps ) {
								continue;
							}
							echo '<span class="wpfs-chip">' . esc_html( $wpfs_name ) . '</span>';
						}
						if ( ! $wpfs_cap_names && ! $wpfs_steps ) {
							echo '<span class="wpfs-chip">' . esc_html__( 'Single page', 'ignizee-form-builder' ) . '</span>';
						}
						?>
					</div>
				</div>
				<form class="wpfs-tpl__foot" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php WPFS_Admin::form_fields( 'template_install' ); ?>
					<input type="hidden" name="template" value="<?php echo esc_attr( $wpfs_slug ); ?>">
					<button type="submit" class="wpfs-btn wpfs-btn--sm"><?php esc_html_e( 'Use Template', 'ignizee-form-builder' ); ?></button>
					<button type="button" class="wpfs-btn wpfs-btn--icon" data-modal-open="#wpfs-tpl-preview-<?php echo esc_attr( $wpfs_slug ); ?>" title="<?php esc_attr_e( 'Preview fields', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Preview fields', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'visibility' ), wpfs_allowed_html() ); ?></button>
					<button type="button" class="wpfs-btn wpfs-btn--icon" data-modal-open="#wpfs-tpl-json-<?php echo esc_attr( $wpfs_slug ); ?>" title="<?php esc_attr_e( 'View JSON', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'View JSON', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'data_object' ), wpfs_allowed_html() ); ?></button>
				</form>
			</article>
		<?php endforeach; ?>
	</div>
	<div class="wpfsa-tpl-none" hidden>
		<?php WPFS_Admin::empty_state( 'search_off', __( 'No templates match', 'ignizee-form-builder' ), __( 'Clear the search or capability filters, or start from a blank form.', 'ignizee-form-builder' ) ); ?>
	</div>

	<div class="wpfs-table-foot wpfsa-tpl-count">
		<span>
			<?php
			/* translators: 1: shown, 2: total */
			echo wp_kses_post( sprintf( __( 'Showing <b data-tpl-visible>%1$d</b> of %2$d templates', 'ignizee-form-builder' ), $wpfs_shown, count( $wpfs_templates ) ) );
			?>
		</span>
	</div>

	<section class="wpfsa-custom-cta">
		<span class="wpfsa-custom-cta__icon"><?php echo wp_kses( wpfs_icon( 'extension' ), wpfs_allowed_html() ); ?></span>
		<div class="wpfsa-custom-cta__body">
			<h3><?php esc_html_e( 'Need a custom blueprint?', 'ignizee-form-builder' ); ?></h3>
			<p class="wpfs-muted"><?php esc_html_e( 'Export your forms as a reusable JSON schema bundle and import it on another site with "Import JSON Schema".', 'ignizee-form-builder' ); ?></p>
		</div>
		<div class="wpfs-flex wpfs-flex--wrap">
			<?php if ( current_user_can( 'wpfs_edit_forms' ) ) : ?>
				<a class="wpfs-btn wpfs-btn--outline" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-help' ) ); ?>"><?php esc_html_e( 'Developer Documentation', 'ignizee-form-builder' ); ?></a>
				<a class="wpfs-btn" href="<?php echo esc_url( WPFS_Admin::action_url( 'forms_export_all' ) ); ?>"><?php echo wp_kses( wpfs_icon( 'download' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Export All Forms', 'ignizee-form-builder' ); ?></a>
			<?php endif; ?>
		</div>
	</section>

	<?php
	foreach ( $wpfs_templates as $wpfs_slug => $wpfs_tpl ) {
		$wpfs_modal( $wpfs_slug, $wpfs_tpl );
	}
	WPFS_Admin_Forms::import_modal();
	?>
</div>
