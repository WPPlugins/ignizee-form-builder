<?php
/**
 * Settings & Logic (per-form settings and automations).
 *
 * @var string $page
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpfs_form = WPFS_Admin::requested_form();

if ( ! $wpfs_form ) {
	WPFS_Admin::page_head(
		array(
			'title'    => __( 'Settings & Automations', 'ignizee-form-builder' ),
			'subtitle' => __( 'Notifications, confirmations, branching rules, spam protection and payments for each form.', 'ignizee-form-builder' ),
		)
	);
	echo '<div class="wpfs-card">';
	WPFS_Admin::empty_state(
		'account_tree',
		__( 'No forms yet', 'ignizee-form-builder' ),
		__( 'Create a form from the Template Hub, then come back here to configure its notifications, logic and payments.', 'ignizee-form-builder' ),
		'<a class="wpfs-btn" href="' . esc_url( wpfs_admin_url( 'wpfs-templates' ) ) . '">' . wpfs_icon( 'add' ) . esc_html__( 'Open Template Hub', 'ignizee-form-builder' ) . '</a>'
	);
	echo '</div>';
	return;
}

if ( ! WPFS_Roles::can_access_form( $wpfs_form->id ) ) {
	echo '<div class="wpfs-card">';
	WPFS_Admin::empty_state( 'lock', __( 'You cannot edit this form', 'ignizee-form-builder' ), __( 'An administrator restricted access to this form.', 'ignizee-form-builder' ) );
	echo '</div>';
	return;
}

$wpfs_s       = $wpfs_form->settings;
$wpfs_inputs  = WPFS_Forms::input_fields( $wpfs_form );
$wpfs_fid     = (int) $wpfs_form->id;
$wpfs_tab     = sanitize_key( wpfs_get_param( 'tab', 'general' ) );


$wpfs_tabs = array(
	'general'       => array( __( 'General', 'ignizee-form-builder' ), 'tune' ),
	'notifications' => array( __( 'Notifications & Emails', 'ignizee-form-builder' ), 'mail', count( $wpfs_s['notifications'] ) ),
	'confirmations' => array( __( 'Confirmations', 'ignizee-form-builder' ), 'alt_route' ),
	'logic'         => array( __( 'Conditional Logic', 'ignizee-form-builder' ), 'account_tree', $wpfs_s['branching'] ? count( $wpfs_s['branching'] ) : '' ),
	'spam'          => array( __( 'Anti-Spam & Limits', 'ignizee-form-builder' ), 'shield' ),
	'payments'      => array( __( 'Payments', 'ignizee-form-builder' ), 'payments' ),
);
if ( ! isset( $wpfs_tabs[ $wpfs_tab ] ) ) {
	$wpfs_tab = 'general';
}

$wpfs_status_tone = 'published' === $wpfs_form->status ? 'success' : ( 'draft' === $wpfs_form->status ? 'warning' : 'neutral' );
$wpfs_badges      = wpfs_badge( sprintf( /* translators: %d: form id */ __( 'FORM ID #%d', 'ignizee-form-builder' ), $wpfs_fid ), 'dark' )
	. wpfs_badge( ucfirst( $wpfs_form->status ), $wpfs_status_tone, true )
	. wpfs_badge( sprintf( /* translators: %s: time ago */ __( 'Updated %s', 'ignizee-form-builder' ), wpfs_time_ago( $wpfs_form->updated_at ) ), 'neutral' );

ob_start();
WPFS_Admin::form_switcher( $wpfs_fid, 'wpfs-form-settings' );
$wpfs_switcher = ob_get_clean();
$wpfs_actions  = $wpfs_switcher
	. '<a class="wpfs-btn wpfs-btn--outline" href="' . esc_url( wpfs_admin_url( 'wpfs-builder', array( 'form_id' => $wpfs_fid ) ) ) . '">' . wpfs_icon( 'construction' ) . esc_html__( 'Form Builder', 'ignizee-form-builder' ) . '</a>'
	. '<button type="submit" form="wpfs-settings-form" class="wpfs-btn">' . wpfs_icon( 'save' ) . esc_html__( 'Save Settings', 'ignizee-form-builder' ) . '</button>';

WPFS_Admin::page_head(
	array(
		/* translators: %s: form title */
		'title'   => sprintf( __( 'Settings & Automations: %s', 'ignizee-form-builder' ), $wpfs_form->title ),
		'crumbs'  => array(
			__( 'Forms', 'ignizee-form-builder' )            => wpfs_admin_url( 'wpfs-forms' ),
			__( 'Settings & Logic', 'ignizee-form-builder' ) => '',
		),
		'badges'  => $wpfs_badges,
		'actions' => $wpfs_actions,
	)
);

WPFS_Admin::tabs( $wpfs_tabs, $wpfs_tab, 'tab', array( 'form_id' => $wpfs_fid ) );

/* ---------- Small render helpers ---------- */

$wpfs_field_select_opts = WPFS_Admin_Form_Settings::field_options( $wpfs_form, array(), __( '— Select field —', 'ignizee-form-builder' ) );

$wpfs_render_notification = function ( $wpfs_i, $wpfs_n ) use ( $wpfs_form ) {
	$wpfs_n    = array_merge( array( 'id' => '', 'enabled' => true, 'name' => '', 'to' => '', 'subject' => '', 'from_name' => '', 'reply_to' => '', 'message' => '' ), (array) $wpfs_n );
	$wpfs_base = 'settings[notifications][' . $wpfs_i . ']';
	$wpfs_tag  = '<button type="button" class="wpfs-link-btn wpfsb-tag-btn" data-smart-tag>' . wpfs_icon( 'add_circle' ) . esc_html__( 'Insert smart tag', 'ignizee-form-builder' ) . '</button>';
	ob_start();
	?>
	<section class="wpfs-card wpfsb-notify" data-repeater-item>
		<header class="wpfs-card__head">
			<span class="wpfs-card__icon"><?php echo wp_kses( wpfs_icon( 'forward_to_inbox' ), wpfs_allowed_html() ); ?></span>
			<div class="wpfs-card__titles">
				<input class="wpfsb-title-input" name="<?php echo esc_attr( $wpfs_base ); ?>[name]" value="<?php echo esc_attr( $wpfs_n['name'] ); ?>" placeholder="<?php esc_attr_e( 'Notification name', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Notification name', 'ignizee-form-builder' ); ?>">
				<p><?php esc_html_e( 'Sent immediately after a submission passes validation and spam checks.', 'ignizee-form-builder' ); ?>
					<?php if ( $wpfs_n['id'] ) : ?><code><?php echo esc_html( 'ID: ' . $wpfs_n['id'] ); ?></code><?php endif; ?></p>
			</div>
			<div class="wpfs-card__meta">
				<?php echo wp_kses( WPFS_Admin::toggle( $wpfs_base . '[enabled]', $wpfs_n['enabled'] ), wpfs_allowed_html() ); ?>
				<button type="button" class="wpfs-btn wpfs-btn--icon" data-repeater-remove title="<?php esc_attr_e( 'Remove notification', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'delete' ), wpfs_allowed_html() ); ?></button>
			</div>
		</header>
		<div class="wpfs-card__body wpfs-stack">
			<input type="hidden" name="<?php echo esc_attr( $wpfs_base ); ?>[id]" value="<?php echo esc_attr( $wpfs_n['id'] ); ?>">
			<div class="wpfs-fieldset">
				<div class="wpfs-flex wpfs-flex--between"><label class="wpfs-fieldset__label"><?php esc_html_e( 'Send To Email Recipients', 'ignizee-form-builder' ); ?> <span class="wpfs-danger-text">*</span></label><?php echo wp_kses( $wpfs_tag, wpfs_allowed_html() ); ?></div>
				<input class="wpfs-input wpfs-input--tint" name="<?php echo esc_attr( $wpfs_base ); ?>[to]" value="<?php echo esc_attr( $wpfs_n['to'] ); ?>" placeholder="{admin_email}, sales@example.com">
				<p class="wpfs-fieldset__help"><?php esc_html_e( 'Comma-separated addresses or smart tags such as {admin_email} or {field:email}.', 'ignizee-form-builder' ); ?></p>
			</div>
			<div class="wpfs-grid wpfs-grid--2">
				<div class="wpfs-fieldset">
					<div class="wpfs-flex wpfs-flex--between"><label class="wpfs-fieldset__label"><?php esc_html_e( 'Reply-To Header', 'ignizee-form-builder' ); ?></label><?php echo wp_kses( $wpfs_tag, wpfs_allowed_html() ); ?></div>
					<input class="wpfs-input wpfs-input--tint" name="<?php echo esc_attr( $wpfs_base ); ?>[reply_to]" value="<?php echo esc_attr( $wpfs_n['reply_to'] ); ?>" placeholder="{field:email}">
				</div>
				<div class="wpfs-fieldset">
					<div class="wpfs-flex wpfs-flex--between"><label class="wpfs-fieldset__label"><?php esc_html_e( 'From Name', 'ignizee-form-builder' ); ?></label><?php echo wp_kses( $wpfs_tag, wpfs_allowed_html() ); ?></div>
					<input class="wpfs-input wpfs-input--tint" name="<?php echo esc_attr( $wpfs_base ); ?>[from_name]" value="<?php echo esc_attr( $wpfs_n['from_name'] ); ?>" placeholder="<?php echo esc_attr( wpfs_setting( 'email.from_name' ) ); ?>">
				</div>
			</div>
			<div class="wpfs-fieldset">
				<div class="wpfs-flex wpfs-flex--between"><label class="wpfs-fieldset__label"><?php esc_html_e( 'Email Subject Line', 'ignizee-form-builder' ); ?></label><?php echo wp_kses( $wpfs_tag, wpfs_allowed_html() ); ?></div>
				<input class="wpfs-input wpfs-input--tint" name="<?php echo esc_attr( $wpfs_base ); ?>[subject]" value="<?php echo esc_attr( $wpfs_n['subject'] ); ?>">
			</div>
			<div class="wpfs-fieldset">
				<div class="wpfs-flex wpfs-flex--between wpfs-flex--wrap">
					<label class="wpfs-fieldset__label"><?php esc_html_e( 'Email Message Template', 'ignizee-form-builder' ); ?></label>
					<span class="wpfsb-quicktags">
						<?php
						$wpfs_quick = array( '{all_fields}', '{date_submitted}' );
						foreach ( array_slice( WPFS_Forms::input_fields( $wpfs_form ), 0, 3 ) as $wpfs_qf ) {
							$wpfs_quick[] = '{field:' . $wpfs_qf['key'] . '}';
						}
						foreach ( $wpfs_quick as $wpfs_q ) {
							echo '<button type="button" class="wpfs-chip" data-insert-tag="' . esc_attr( $wpfs_q ) . '">' . esc_html( $wpfs_q ) . '</button>';
						}
						echo wp_kses( $wpfs_tag, wpfs_allowed_html() );
						?>
					</span>
				</div>
				<textarea class="wpfs-input wpfs-input--mono wpfsb-code-area" rows="8" name="<?php echo esc_attr( $wpfs_base ); ?>[message]"><?php echo esc_textarea( $wpfs_n['message'] ); ?></textarea>
				<p class="wpfs-fieldset__help"><?php esc_html_e( 'HTML allowed. {all_fields} renders a formatted table of every submitted value.', 'ignizee-form-builder' ); ?></p>
			</div>
		</div>
	</section>
	<?php
	return ob_get_clean();
};

$wpfs_action_types = array(
	'email'    => __( 'Route a notification copy to email', 'ignizee-form-builder' ),
	'tag'      => __( 'Attach tag to the entry', 'ignizee-form-builder' ),
	'redirect' => __( 'Redirect submitter to URL', 'ignizee-form-builder' ),
);

$wpfs_render_action = function ( $wpfs_r, $wpfs_a, $wpfs_action ) use ( $wpfs_action_types ) {
	$wpfs_action = array_merge( array( 'type' => 'email', 'value' => '' ), (array) $wpfs_action );
	$wpfs_base   = 'settings[branching][' . $wpfs_r . '][actions][' . $wpfs_a . ']';
	$wpfs_icons  = array( 'email' => 'alternate_email', 'tag' => 'sell', 'redirect' => 'open_in_new' );
	return '<div class="wpfsb-action" data-action-item><span class="wpfsb-action__icon">' . wpfs_icon( isset( $wpfs_icons[ $wpfs_action['type'] ] ) ? $wpfs_icons[ $wpfs_action['type'] ] : 'bolt' ) . '</span>'
		. WPFS_Admin::select( $wpfs_base . '[type]', $wpfs_action_types, $wpfs_action['type'], 'data-action-type' )
		. WPFS_Admin::input( $wpfs_base . '[value]', $wpfs_action['value'], 'placeholder="' . esc_attr__( 'Email, tag or URL', 'ignizee-form-builder' ) . '"' )
		. '<button type="button" class="wpfs-btn wpfs-btn--icon" data-action-remove title="' . esc_attr__( 'Remove action', 'ignizee-form-builder' ) . '">' . wpfs_icon( 'delete' ) . '</button></div>';
};

$wpfs_render_rule = function ( $wpfs_r, $wpfs_rule ) use ( $wpfs_field_select_opts, $wpfs_render_action ) {
	$wpfs_rule = array_merge( array( 'id' => '', 'field' => '', 'operator' => 'is', 'value' => '', 'actions' => array() ), (array) $wpfs_rule );
	$wpfs_base = 'settings[branching][' . $wpfs_r . ']';
	$wpfs_opts = $wpfs_field_select_opts;
	if ( $wpfs_rule['field'] && ! isset( $wpfs_opts[ $wpfs_rule['field'] ] ) ) {
		$wpfs_opts[ $wpfs_rule['field'] ] = sprintf( /* translators: %s: field id */ __( 'Missing field (%s)', 'ignizee-form-builder' ), $wpfs_rule['field'] );
	}
	$wpfs_actions = $wpfs_rule['actions'] ? $wpfs_rule['actions'] : array( array( 'type' => 'email', 'value' => '' ) );
	ob_start();
	?>
	<div class="wpfsb-rule" data-repeater-item data-rule-index="<?php echo esc_attr( $wpfs_r ); ?>">
		<input type="hidden" name="<?php echo esc_attr( $wpfs_base ); ?>[id]" value="<?php echo esc_attr( $wpfs_rule['id'] ); ?>">
		<div class="wpfsb-rule__if">
			<span class="wpfsb-rule__badge">IF</span>
			<?php echo wp_kses( WPFS_Admin::select( $wpfs_base . '[field]', $wpfs_opts, $wpfs_rule['field'] ), wpfs_allowed_html() ); ?>
			<?php echo wp_kses( WPFS_Admin::select( $wpfs_base . '[operator]', WPFS_Conditional::operators(), $wpfs_rule['operator'] ), wpfs_allowed_html() ); ?>
			<?php echo wp_kses( WPFS_Admin::input( $wpfs_base . '[value]', $wpfs_rule['value'], 'placeholder="' . esc_attr__( 'Value', 'ignizee-form-builder' ) . '"' ), wpfs_allowed_html() ); ?>
			<button type="button" class="wpfs-btn wpfs-btn--icon" data-repeater-remove title="<?php esc_attr_e( 'Remove rule', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'delete' ), wpfs_allowed_html() ); ?></button>
		</div>
		<div class="wpfsb-rule__pipe"><span class="wpfs-label-sm"><?php esc_html_e( 'Execution pipeline', 'ignizee-form-builder' ); ?></span></div>
		<div class="wpfsb-rule__then">
			<span class="wpfsb-rule__badge wpfsb-rule__badge--then">THEN</span>
			<div class="wpfsb-rule__actions" data-actions>
				<?php
				foreach ( array_values( $wpfs_actions ) as $wpfs_a => $wpfs_action ) {
					echo wp_kses( $wpfs_render_action( $wpfs_r, $wpfs_a, $wpfs_action ), wpfs_allowed_html() );
				}
				?>
				<button type="button" class="wpfs-link-btn" data-action-add><?php echo wp_kses( wpfs_icon( 'add' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Add action', 'ignizee-form-builder' ); ?></button>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
};

?>

<form id="wpfs-settings-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpfsb-settings" data-form-id="<?php echo esc_attr( $wpfs_fid ); ?>">
	<?php WPFS_Admin::form_fields( 'save_form_settings' ); ?>
	<input type="hidden" name="form_id" value="<?php echo esc_attr( $wpfs_fid ); ?>">
	<input type="hidden" name="tab" value="<?php echo esc_attr( $wpfs_tab ); ?>">

	<div class="wpfs-layout">
		<div class="wpfs-stack">

<?php /* ================= GENERAL ================= */ if ( 'general' === $wpfs_tab ) : ?>
			<?php WPFS_Admin::card_open( array( 'title' => __( 'Form Header & Submit Button', 'ignizee-form-builder' ), 'subtitle' => __( 'Text shown above the fields and on the submit button.', 'ignizee-form-builder' ), 'icon' => 'title' ) ); ?>
				<div class="wpfs-stack">
					<div class="wpfs-grid wpfs-grid--2">
						<?php WPFS_Admin::field( __( 'Eyebrow', 'ignizee-form-builder' ), WPFS_Admin::input( 'settings[eyebrow]', $wpfs_s['eyebrow'], 'placeholder="' . esc_attr__( 'e.g. Get in touch', 'ignizee-form-builder' ) . '"' ) ); ?>
						<?php WPFS_Admin::field( __( 'Heading', 'ignizee-form-builder' ), WPFS_Admin::input( 'settings[heading]', $wpfs_s['heading'] ) ); ?>
					</div>
					<?php WPFS_Admin::field( __( 'Description', 'ignizee-form-builder' ), '<textarea class="wpfs-input" rows="3" name="settings[description]">' . esc_textarea( $wpfs_s['description'] ) . '</textarea>' ); ?>
					<?php WPFS_Admin::field( __( 'Submit button label', 'ignizee-form-builder' ), WPFS_Admin::input( 'settings[submit_label]', $wpfs_s['submit_label'] ) ); ?>
				</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php WPFS_Admin::card_open( array( 'title' => __( 'Storage & Access', 'ignizee-form-builder' ), 'subtitle' => __( 'Control whether entries are stored and who may submit.', 'ignizee-form-builder' ), 'icon' => 'database' ) ); ?>
				<?php
				WPFS_Admin::row( __( 'Store entries in the database', 'ignizee-form-builder' ), __( 'When off, submissions are only emailed (forms with payments always store entries).', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'settings[store_entries]', $wpfs_s['store_entries'] ), 'inventory_2' );
				WPFS_Admin::row( __( 'Require login', 'ignizee-form-builder' ), __( 'Only logged-in users can see and submit this form.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'settings[limits][require_login]', $wpfs_s['limits']['require_login'] ), 'lock' );
				?>
				<div class="wpfs-grid wpfs-grid--2 wpfs-mt">
					<?php WPFS_Admin::field( __( 'Maximum entries', 'ignizee-form-builder' ), WPFS_Admin::input( 'settings[limits][max_entries]', $wpfs_s['limits']['max_entries'], 'type="number" min="0" step="1"' ), __( '0 = unlimited. The form closes once this many entries exist.', 'ignizee-form-builder' ) ); ?>
					<?php WPFS_Admin::field( __( 'Closed message', 'ignizee-form-builder' ), WPFS_Admin::input( 'settings[limits][closed_message]', $wpfs_s['limits']['closed_message'] ) ); ?>
				</div>
			<?php WPFS_Admin::card_close(); ?>

<?php /* ================= NOTIFICATIONS ================= */ elseif ( 'notifications' === $wpfs_tab ) : ?>
			<div id="wpfsb-notifications" class="wpfs-stack" data-repeater-list>
				<?php
				foreach ( array_values( $wpfs_s['notifications'] ) as $wpfs_i => $wpfs_n ) {
					echo wp_kses( $wpfs_render_notification( $wpfs_i, $wpfs_n ), wpfs_allowed_html() );
				}
				?>
			</div>
			<?php if ( ! $wpfs_s['notifications'] ) : ?>
				<div class="wpfs-card" data-repeater-empty><?php WPFS_Admin::empty_state( 'mail', __( 'No notifications', 'ignizee-form-builder' ), __( 'No emails are sent for this form. Add a notification to alert your team or the submitter.', 'ignizee-form-builder' ) ); ?></div>
			<?php endif; ?>
			<button type="button" class="wpfsb-add-row" data-repeater-add="#wpfsb-tpl-notification" data-target="#wpfsb-notifications"><?php echo wp_kses( wpfs_icon( 'add_circle' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Add Notification', 'ignizee-form-builder' ); ?></button>
			<template id="wpfsb-tpl-notification">
				<?php
				echo wp_kses( $wpfs_render_notification(
						'__i__',
						array(
							'name'    => __( 'New notification', 'ignizee-form-builder' ),
							'to'      => '{admin_email}',
							'subject' => __( 'New entry: {form_title}', 'ignizee-form-builder' ),
							'message' => '{all_fields}',
						)
					), wpfs_allowed_html() );
				?>
			</template>

<?php /* ================= CONFIRMATIONS ================= */ elseif ( 'confirmations' === $wpfs_tab ) : ?>
			<?php WPFS_Admin::card_open( array( 'title' => __( 'Confirmation & Redirects', 'ignizee-form-builder' ), 'subtitle' => __( 'What the submitter sees after a successful submission.', 'ignizee-form-builder' ), 'icon' => 'alt_route' ) ); ?>
				<div class="wpfs-stack">
					<?php
					WPFS_Admin::field(
						__( 'Confirmation type', 'ignizee-form-builder' ),
						WPFS_Admin::segment(
							'settings[success_type]',
							array(
								'message'  => __( 'Show message', 'ignizee-form-builder' ),
								'redirect' => __( 'Redirect to URL', 'ignizee-form-builder' ),
								'page'     => __( 'Go to a WordPress page', 'ignizee-form-builder' ),
							),
							$wpfs_s['success_type']
						)
					);
					?>
					<div data-when-name="settings[success_type]" data-when-value="message">
						<?php WPFS_Admin::field( __( 'Confirmation message', 'ignizee-form-builder' ), '<textarea class="wpfs-input" rows="5" name="settings[success_message]">' . esc_textarea( $wpfs_s['success_message'] ) . '</textarea>', __( 'Basic HTML is allowed. Smart tags are supported.', 'ignizee-form-builder' ) ); ?>
					</div>
					<div data-when-name="settings[success_type]" data-when-value="redirect">
						<?php WPFS_Admin::field( __( 'Redirect URL', 'ignizee-form-builder' ), WPFS_Admin::input( 'settings[redirect_url]', $wpfs_s['redirect_url'], 'type="url" placeholder="https://"' ) ); ?>
					</div>
					<div data-when-name="settings[success_type]" data-when-value="page">
						<?php
						$wpfs_pages_dd = wp_dropdown_pages(
							array(
								'name'              => 'settings[redirect_page]',
								'selected'          => (int) $wpfs_s['redirect_page'],
								'echo'              => 0,
								'show_option_none'  => esc_html__( '— Select a page —', 'ignizee-form-builder' ),
								'option_none_value' => '0',
								'class'             => 'wpfs-input',
							)
						);
						WPFS_Admin::field( __( 'Page', 'ignizee-form-builder' ), $wpfs_pages_dd ? $wpfs_pages_dd : '<input type="hidden" name="settings[redirect_page]" value="0"><p class="wpfs-muted">' . esc_html__( 'No published pages found.', 'ignizee-form-builder' ) . '</p>' );
						?>
					</div>
					<?php WPFS_Admin::row( __( 'Hide form after submit', 'ignizee-form-builder' ), __( 'Replace the form with the confirmation message instead of resetting it.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'settings[hide_after_submit]', $wpfs_s['hide_after_submit'] ), 'visibility_off' ); ?>
					<?php if ( wpfs_setting( 'payments.offline_enabled' ) && ! empty( $wpfs_s['payment']['enabled'] ) ) : ?>
						<div class="wpfs-hint wpfs-hint--blue"><?php echo wp_kses( wpfs_icon( 'info' ), wpfs_allowed_html() ); ?><span><?php esc_html_e( 'Offline payment instructions from Payments & Gateways are appended to the confirmation message for this form.', 'ignizee-form-builder' ); ?></span></div>
					<?php endif; ?>
				</div>
			<?php WPFS_Admin::card_close(); ?>

<?php /* ================= LOGIC ================= */ elseif ( 'logic' === $wpfs_tab ) : ?>
			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Conditional Branching Rules', 'ignizee-form-builder' ),
					'subtitle' => __( 'Execute actions based on submitted values.', 'ignizee-form-builder' ),
					'icon'     => 'call_split',
					/* translators: %d: number of rules */
					'meta'     => wpfs_badge( sprintf( _n( '%d rule', '%d rules', count( $wpfs_s['branching'] ), 'ignizee-form-builder' ), count( $wpfs_s['branching'] ) ), $wpfs_s['branching'] ? 'info' : 'neutral' ),
				)
			);
			?>
				<div class="wpfs-hint wpfs-hint--blue wpfs-mb"><?php echo wp_kses( wpfs_icon( 'info' ), wpfs_allowed_html() ); ?><span>
					<?php
					printf(
						/* translators: %s: link to builder */
						esc_html__( 'Rules run on the server after submission. Per-field show/hide logic is edited in the %s (select a field → Logic).', 'ignizee-form-builder' ),
						'<a href="' . esc_url( wpfs_admin_url( 'wpfs-builder', array( 'form_id' => $wpfs_fid ) ) ) . '">' . esc_html__( 'Form Builder', 'ignizee-form-builder' ) . '</a>'
					);
					?>
				</span></div>
				<?php if ( ! $wpfs_inputs ) : ?>
					<?php WPFS_Admin::empty_state( 'input', __( 'This form has no input fields yet', 'ignizee-form-builder' ), __( 'Add fields in the Form Builder before creating rules.', 'ignizee-form-builder' ) ); ?>
				<?php else : ?>
					<div id="wpfsb-rules" class="wpfs-stack" data-repeater-list>
						<?php
						foreach ( array_values( $wpfs_s['branching'] ) as $wpfs_r => $wpfs_rule ) {
							echo wp_kses( $wpfs_render_rule( $wpfs_r, $wpfs_rule ), wpfs_allowed_html() );
						}
						?>
					</div>
					<button type="button" class="wpfsb-add-row wpfs-mt" data-repeater-add="#wpfsb-tpl-rule" data-target="#wpfsb-rules"><?php echo wp_kses( wpfs_icon( 'add_circle' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Add Conditional Branch Rule', 'ignizee-form-builder' ); ?></button>
					<template id="wpfsb-tpl-rule"><?php echo wp_kses( $wpfs_render_rule( '__i__', array() ), wpfs_allowed_html() ); ?></template>
					<template id="wpfsb-tpl-action"><?php echo wp_kses( $wpfs_render_action( '__r__', '__a__', array() ), wpfs_allowed_html() ); ?></template>
					<p class="wpfs-faint wpfs-mt"><?php esc_html_e( 'Email actions add the address as an extra recipient of this form’s notifications. Tags are stored on the entry. The last matching redirect wins. Actions with an empty value are dropped on save.', 'ignizee-form-builder' ); ?></p>
				<?php endif; ?>
			<?php WPFS_Admin::card_close(); ?>

<?php /* ================= SPAM ================= */ elseif ( 'spam' === $wpfs_tab ) : ?>
			<?php
			$wpfs_g        = wpfs_setting( 'spam', array() );
			$wpfs_provider = isset( $wpfs_g['provider'] ) ? $wpfs_g['provider'] : 'none';
			$wpfs_pnames   = array(
				'none'      => __( 'None', 'ignizee-form-builder' ),
				'turnstile' => 'Cloudflare Turnstile',
				'recaptcha' => 'Google reCAPTCHA v3',
				'hcaptcha'  => 'hCaptcha',
				'math'      => __( 'Math challenge', 'ignizee-form-builder' ),
			);
			WPFS_Admin::card_open( array( 'title' => __( 'Spam Defense for this Form', 'ignizee-form-builder' ), 'subtitle' => __( 'Per-form switches layered on top of the global spam settings.', 'ignizee-form-builder' ), 'icon' => 'shield' ) );
			WPFS_Admin::row(
				__( 'Invisible honeypot', 'ignizee-form-builder' ),
				empty( $wpfs_g['honeypot'] ) ? '<span class="wpfs-warning-text">' . esc_html__( 'Disabled globally — this switch has no effect until it is enabled in Global Settings.', 'ignizee-form-builder' ) . '</span>' : __( 'Adds a hidden field that bots fill in.', 'ignizee-form-builder' ),
				WPFS_Admin::toggle( 'settings[spam][honeypot]', $wpfs_s['spam']['honeypot'] ),
				'pest_control'
			);
			WPFS_Admin::row(
				__( 'CAPTCHA challenge', 'ignizee-form-builder' ),
				'none' === $wpfs_provider ? '<span class="wpfs-warning-text">' . esc_html__( 'No CAPTCHA provider is configured globally — this switch has no effect yet.', 'ignizee-form-builder' ) . '</span>' : sprintf( /* translators: %s: provider */ esc_html__( 'Uses the global provider: %s.', 'ignizee-form-builder' ), esc_html( isset( $wpfs_pnames[ $wpfs_provider ] ) ? $wpfs_pnames[ $wpfs_provider ] : $wpfs_provider ) ),
				WPFS_Admin::toggle( 'settings[spam][captcha]', $wpfs_s['spam']['captcha'] ),
				'verified_user'
			);
			WPFS_Admin::card_close();

			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Global Spam Settings', 'ignizee-form-builder' ),
					'subtitle' => __( 'Read-only summary — applies to every form.', 'ignizee-form-builder' ),
					'icon'     => 'public',
					'meta'     => current_user_can( 'wpfs_manage_settings' ) ? '<a class="wpfs-btn wpfs-btn--outline wpfs-btn--sm" href="' . esc_url( wpfs_admin_url( 'wpfs-settings', array( 'tab' => 'spam' ) ) ) . '">' . wpfs_icon( 'settings' ) . esc_html__( 'Global Settings › Spam', 'ignizee-form-builder' ) . '</a>' : '',
				)
			);
			$wpfs_onoff = function ( $wpfs_v ) {
				return $wpfs_v ? wpfs_badge( __( 'On', 'ignizee-form-builder' ), 'success' ) : wpfs_badge( __( 'Off', 'ignizee-form-builder' ), 'neutral' );
			};
			?>
				<div class="wpfs-kv">
					<div><span><?php esc_html_e( 'CAPTCHA provider', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( isset( $wpfs_pnames[ $wpfs_provider ] ) ? $wpfs_pnames[ $wpfs_provider ] : $wpfs_provider ); ?></span></div>
					<div><span><?php esc_html_e( 'Honeypot', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_onoff( ! empty( $wpfs_g['honeypot'] ) ), wpfs_allowed_html() ); ?></span></div>
					<div><span><?php esc_html_e( 'Time gate', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( ! empty( $wpfs_g['time_gate'] ) ? esc_html( sprintf( /* translators: %s: seconds */ __( 'On (%ss minimum)', 'ignizee-form-builder' ), $wpfs_g['time_gate_seconds'] ) ) : $wpfs_onoff( false ), wpfs_allowed_html() ); ?></span></div>
					<div><span><?php esc_html_e( 'Rate limit', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( ! empty( $wpfs_g['rate_limit'] ) ? esc_html( sprintf( /* translators: 1: count, 2: minutes */ __( '%1$d submissions / %2$d min per IP', 'ignizee-form-builder' ), $wpfs_g['rate_limit'], $wpfs_g['rate_window'] ) ) : $wpfs_onoff( false ), wpfs_allowed_html() ); ?></span></div>
					<div><span><?php esc_html_e( 'Disposable email blocking', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_onoff( ! empty( $wpfs_g['disposable'] ) ), wpfs_allowed_html() ); ?></span></div>
					<div><span><?php esc_html_e( 'Akismet', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_onoff( ! empty( $wpfs_g['akismet'] ) ), wpfs_allowed_html() ); ?></span></div>
					<div><span><?php esc_html_e( 'Keyword blacklist', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( trim( (string) ( isset( $wpfs_g['blacklist'] ) ? $wpfs_g['blacklist'] : '' ) ) ? sprintf( /* translators: %d: number */ _n( '%d term', '%d terms', count( array_filter( preg_split( '/[\r\n,]+/', $wpfs_g['blacklist'] ) ) ), 'ignizee-form-builder' ), count( array_filter( preg_split( '/[\r\n,]+/', $wpfs_g['blacklist'] ) ) ) ) : '—' ); ?></span></div>
				</div>
				<p class="wpfs-faint wpfs-mt-sm"><?php esc_html_e( 'Entry limits and login requirements are on the General tab.', 'ignizee-form-builder' ); ?></p>
			<?php WPFS_Admin::card_close(); ?>

<?php /* ================= PAYMENTS ================= */ elseif ( 'payments' === $wpfs_tab ) : ?>
			<?php
			$wpfs_p           = $wpfs_s['payment'];
			$wpfs_has_block   = (bool) WPFS_Forms::first_field_of_type( $wpfs_form, 'payment' );
			$wpfs_pay_url     = wpfs_admin_url( 'wpfs-payments' );
			$wpfs_amount_opts = WPFS_Admin_Form_Settings::field_options( $wpfs_form, array( 'number', 'payment', 'select', 'radio' ), __( '— Select field —', 'ignizee-form-builder' ) );
			$wpfs_gateway     = WPFS_Payments::gateway( $wpfs_form );
			?>
			<?php foreach ( WPFS_Payments::GATEWAYS as $wpfs_gw ) : ?>
				<?php if ( ! WPFS_Payments::is_configured( $wpfs_gw ) ) : ?>
				<div class="wpfs-banner wpfs-banner--warning" data-when-name="settings[payment][gateway]" data-when-value="<?php echo esc_attr( $wpfs_gw ); ?>"><span class="wpfs-banner__icon"><?php echo wp_kses( wpfs_icon( 'warning' ), wpfs_allowed_html() ); ?></span><div class="wpfs-banner__body">
					<h2><?php echo esc_html( sprintf( /* translators: %s: gateway name */ __( '%s is not configured', 'ignizee-form-builder' ), WPFS_Payments::gateway_label( $wpfs_gw ) ) ); ?></h2><p>
					<?php
					/* translators: 1: gateway name, 2: test|live */
					echo esc_html( sprintf( __( 'No %1$s credentials are saved for %2$s mode, so submissions will not be sent to checkout.', 'ignizee-form-builder' ), WPFS_Payments::gateway_label( $wpfs_gw ), wpfs_setting( 'payments.mode', 'test' ) ) );
					?>
				</p></div><?php if ( current_user_can( 'wpfs_manage_payments' ) ) : ?><a class="wpfs-btn" href="<?php echo esc_url( $wpfs_pay_url ); ?>"><?php esc_html_e( 'Configure Payments', 'ignizee-form-builder' ); ?></a><?php endif; ?></div>
				<?php endif; ?>
			<?php endforeach; ?>

			<?php WPFS_Admin::card_open( array( 'title' => __( 'Checkout', 'ignizee-form-builder' ), 'subtitle' => sprintf( /* translators: %s: currency */ __( 'Send the submitter to a hosted payment page after submission. Store currency: %s.', 'ignizee-form-builder' ), wpfs_setting( 'payments.currency', 'USD' ) ), 'icon' => 'credit_card', 'meta' => WPFS_Admin::toggle( 'settings[payment][enabled]', $wpfs_p['enabled'] ) ) ); ?>
				<div class="wpfs-stack">
					<?php WPFS_Admin::field( __( 'Payment gateway', 'ignizee-form-builder' ), WPFS_Admin::segment( 'settings[payment][gateway]', array( 'stripe' => __( 'Stripe Checkout', 'ignizee-form-builder' ), 'zoho' => __( 'Zoho Payments', 'ignizee-form-builder' ) ), $wpfs_gateway ) ); ?>
					<?php if ( $wpfs_has_block ) : ?>
						<div class="wpfs-hint wpfs-hint--blue"><?php echo wp_kses( wpfs_icon( 'info' ), wpfs_allowed_html() ); ?><span><?php esc_html_e( 'This form contains a Payment Amount block — its amount takes precedence over the amount settings below.', 'ignizee-form-builder' ); ?></span></div>
					<?php endif; ?>
					<?php WPFS_Admin::field( __( 'Amount source', 'ignizee-form-builder' ), WPFS_Admin::segment( 'settings[payment][amount_type]', array( 'field' => __( 'From a form field', 'ignizee-form-builder' ), 'fixed' => __( 'Fixed amount', 'ignizee-form-builder' ) ), $wpfs_p['amount_type'] ) ); ?>
					<div class="wpfs-grid wpfs-grid--2">
						<div data-when-name="settings[payment][amount_type]" data-when-value="field"><?php WPFS_Admin::field( __( 'Amount field', 'ignizee-form-builder' ), WPFS_Admin::select( 'settings[payment][amount_field]', $wpfs_amount_opts, $wpfs_p['amount_field'] ), __( 'Number, payment, dropdown or multiple-choice field. Values like “$5,000” are parsed.', 'ignizee-form-builder' ) ); ?></div>
						<div data-when-name="settings[payment][amount_type]" data-when-value="fixed"><?php WPFS_Admin::field( __( 'Fixed amount', 'ignizee-form-builder' ), '<div class="wpfs-input-group">' . WPFS_Admin::input( 'settings[payment][fixed_amount]', $wpfs_p['fixed_amount'], 'type="number" min="0" step="0.01"' ) . '<span class="wpfs-addon">' . esc_html( wpfs_setting( 'payments.currency', 'USD' ) ) . '</span></div>' ); ?></div>
						<?php WPFS_Admin::field( __( 'Product description', 'ignizee-form-builder' ), WPFS_Admin::input( 'settings[payment][description]', $wpfs_p['description'], 'placeholder="' . esc_attr( $wpfs_form->title ) . '"' ), __( 'Shown to the payer on the checkout page.', 'ignizee-form-builder' ) ); ?>
					</div>
					<div class="wpfs-grid wpfs-grid--2">
						<?php WPFS_Admin::field( __( 'Customer email field', 'ignizee-form-builder' ), WPFS_Admin::select( 'settings[payment][email_field]', WPFS_Admin_Form_Settings::field_options( $wpfs_form, array( 'email' ), __( 'First email field (auto)', 'ignizee-form-builder' ) ), $wpfs_p['email_field'] ), __( 'Pre-fills the checkout page and receives the gateway’s receipt.', 'ignizee-form-builder' ) ); ?>
						<?php WPFS_Admin::field( __( 'Customer name field', 'ignizee-form-builder' ), WPFS_Admin::select( 'settings[payment][name_field]', WPFS_Admin_Form_Settings::field_options( $wpfs_form, array( 'text' ), __( '— None —', 'ignizee-form-builder' ) ), $wpfs_p['name_field'] ) ); ?>
					</div>
				</div>
			<?php WPFS_Admin::card_close(); ?>

			<div class="wpfs-hint" data-when-name="settings[payment][gateway]" data-when-value="zoho"><?php echo wp_kses( wpfs_icon( 'info' ), wpfs_allowed_html() ); ?><span><?php esc_html_e( 'Zoho Payments payment links are one-time payments. Recurring billing is available with Stripe Checkout.', 'ignizee-form-builder' ); ?></span></div>
			<div data-when-name="settings[payment][gateway]" data-when-value="stripe">
			<?php WPFS_Admin::card_open( array( 'title' => __( 'Recurring Billing', 'ignizee-form-builder' ), 'subtitle' => __( 'Create a Stripe subscription instead of a one-time payment.', 'ignizee-form-builder' ), 'icon' => 'autorenew', 'meta' => WPFS_Admin::toggle( 'settings[payment][recurring]', $wpfs_p['recurring'] ) ) ); ?>
				<div class="wpfs-grid wpfs-grid--2" data-when-name="settings[payment][recurring]" data-when-value="1">
					<?php WPFS_Admin::field( __( 'Billing interval', 'ignizee-form-builder' ), WPFS_Admin::select( 'settings[payment][interval]', array( 'day' => __( 'Daily', 'ignizee-form-builder' ), 'week' => __( 'Weekly', 'ignizee-form-builder' ), 'month' => __( 'Monthly', 'ignizee-form-builder' ), 'year' => __( 'Yearly', 'ignizee-form-builder' ) ), $wpfs_p['interval'] ) ); ?>
					<?php WPFS_Admin::field( __( 'Free trial', 'ignizee-form-builder' ), '<div class="wpfs-input-group">' . WPFS_Admin::input( 'settings[payment][trial_days]', $wpfs_p['trial_days'], 'type="number" min="0" step="1"' ) . '<span class="wpfs-addon">' . esc_html__( 'days', 'ignizee-form-builder' ) . '</span></div>' ); ?>
				</div>
				<p class="wpfs-faint" data-when-name="settings[payment][recurring]" data-when-value="0"><?php esc_html_e( 'One-time payment.', 'ignizee-form-builder' ); ?></p>
			<?php WPFS_Admin::card_close(); ?>
			</div>
<?php endif; ?>
		</div>

		<?php /* ================= ASIDE ================= */ ?>
		<aside class="wpfs-stack">
			<?php if ( 'notifications' === $wpfs_tab || 'confirmations' === $wpfs_tab ) : ?>
				<?php WPFS_Admin::card_open( array( 'title' => __( 'Smart Tags', 'ignizee-form-builder' ), 'subtitle' => __( 'Click to insert into the last focused field.', 'ignizee-form-builder' ), 'icon' => 'data_object' ) ); ?>
					<div class="wpfsb-taglist" id="wpfsb-taglist">
						<?php foreach ( WPFS_Mailer::smart_tags_help() as $wpfs_t => $wpfs_desc ) : ?>
							<?php
							if ( '{field:KEY}' === $wpfs_t ) {
								continue;
							}
							?>
							<button type="button" data-insert-tag="<?php echo esc_attr( $wpfs_t ); ?>"><code><?php echo esc_html( $wpfs_t ); ?></code><span><?php echo esc_html( $wpfs_desc ); ?></span></button>
						<?php endforeach; ?>
						<?php foreach ( $wpfs_inputs as $wpfs_field ) : ?>
							<button type="button" data-insert-tag="<?php echo esc_attr( '{field:' . $wpfs_field['key'] . '}' ); ?>"><code><?php echo esc_html( '{field:' . $wpfs_field['key'] . '}' ); ?></code><span><?php echo esc_html( $wpfs_field['label'] ? $wpfs_field['label'] : $wpfs_field['type'] ); ?></span></button>
						<?php endforeach; ?>
					</div>
				<?php WPFS_Admin::card_close(); ?>
			<?php endif; ?>

			<?php
			WPFS_Admin::card_open( array( 'title' => __( 'Embed', 'ignizee-form-builder' ), 'icon' => 'code' ) );
			echo wp_kses( '<button type="button" class="wpfs-copy" data-copy="' . esc_attr( WPFS_Forms::shortcode( $wpfs_fid ) ) . '"><code>' . esc_html( WPFS_Forms::shortcode( $wpfs_fid ) ) . '</code>' . wpfs_icon( 'content_copy' ) . '</button>', wpfs_allowed_html() );
			echo '<div class="wpfs-kv wpfs-mt">';
			echo '<div><span>' . esc_html__( 'Entries stored', 'ignizee-form-builder' ) . '</span><span>' . esc_html( number_format_i18n( WPFS_Entries::count( array( 'form_id' => $wpfs_fid ) ) ) ) . '</span></div>';
			echo '<div><span>' . esc_html__( 'Notifications', 'ignizee-form-builder' ) . '</span><span>' . esc_html( count( array_filter( wp_list_pluck( $wpfs_s['notifications'], 'enabled' ) ) ) . ' / ' . count( $wpfs_s['notifications'] ) ) . '</span></div>';
			echo '<div><span>' . esc_html__( 'Branching rules', 'ignizee-form-builder' ) . '</span><span>' . esc_html( count( $wpfs_s['branching'] ) ) . '</span></div>';
			echo '<div><span>' . esc_html__( 'Payments', 'ignizee-form-builder' ) . '</span><span>' . ( $wpfs_s['payment']['enabled'] ? esc_html__( 'Enabled', 'ignizee-form-builder' ) : esc_html__( 'Off', 'ignizee-form-builder' ) ) . '</span></div>';
			echo '</div>';
			WPFS_Admin::card_close();
			?>
		</aside>
	</div>

	<div class="wpfs-savebar">
		<div class="wpfs-flex">
			<span class="wpfsb-savebar__icon"><?php echo wp_kses( wpfs_icon( 'sync' ), wpfs_allowed_html() ); ?></span>
			<div><strong><?php esc_html_e( 'Live Configuration Environment', 'ignizee-form-builder' ); ?></strong><div class="wpfsb-savebar__sub">
				<?php
				/* translators: %s: tab label */
				echo esc_html( sprintf( __( 'Saving updates the “%s” section only. Changes apply to every embed of this form immediately.', 'ignizee-form-builder' ), $wpfs_tabs[ $wpfs_tab ][0] ) );
				?>
				<span data-dirty-flag hidden> · <?php esc_html_e( 'Unsaved changes', 'ignizee-form-builder' ); ?></span>
			</div></div>
		</div>
		<div class="wpfs-flex">
			<a class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-form-settings', array( 'form_id' => $wpfs_fid, 'tab' => $wpfs_tab ) ) ); ?>"><?php esc_html_e( 'Discard Changes', 'ignizee-form-builder' ); ?></a>
			<button type="submit" class="wpfs-btn wpfs-btn--blue wpfs-btn--sm"><?php echo wp_kses( wpfs_icon( 'check' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Save Settings', 'ignizee-form-builder' ); ?></button>
		</div>
	</div>
</form>

<div class="wpfsb-tagmenu" id="wpfsb-tagmenu" hidden>
	<?php foreach ( WPFS_Mailer::smart_tags_help() as $wpfs_t => $wpfs_desc ) : ?>
		<?php
		if ( '{field:KEY}' === $wpfs_t ) {
			continue;
		}
		?>
		<button type="button" data-menu-tag="<?php echo esc_attr( $wpfs_t ); ?>"><code><?php echo esc_html( $wpfs_t ); ?></code><span><?php echo esc_html( $wpfs_desc ); ?></span></button>
	<?php endforeach; ?>
	<?php foreach ( $wpfs_inputs as $wpfs_field ) : ?>
		<button type="button" data-menu-tag="<?php echo esc_attr( '{field:' . $wpfs_field['key'] . '}' ); ?>"><code><?php echo esc_html( '{field:' . $wpfs_field['key'] . '}' ); ?></code><span><?php echo esc_html( $wpfs_field['label'] ); ?></span></button>
	<?php endforeach; ?>
</div>
