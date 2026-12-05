<?php
/**
 * Global Settings & Engine Preferences (tabs: general, email, spam, privacy, access).
 *
 * @var string $page Current page slug (set by WPFS_Admin::render()).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpfs_tabs = array(
	'general' => array( __( 'General & Styling', 'ignizee-form-builder' ), 'palette' ),
	'email'   => array( __( 'Email & Deliverability', 'ignizee-form-builder' ), 'forward_to_inbox' ),
	'spam'    => array( __( 'Spam & Security', 'ignizee-form-builder' ), 'shield' ),
	'privacy' => array( __( 'Privacy & GDPR', 'ignizee-form-builder' ), 'admin_panel_settings' ),
	'access'  => array( __( 'Access & Roles', 'ignizee-form-builder' ), 'manage_accounts' ),
);
$wpfs_tab = sanitize_key( wpfs_get_param( 'tab', 'general' ) );
$wpfs_tab = array_key_exists( $wpfs_tab, $wpfs_tabs ) ? $wpfs_tab : 'general';
$wpfs_s   = WPFS_Settings::all();
$wpfs_fid = 'wpfs-settings-form';

/**
 * Self-contained POST button form (for operations outside the settings form).
 */
$wpfs_mini_form = function ( $wpfs_do, $wpfs_button, array $wpfs_hidden = array(), $wpfs_class = '' ) {
	ob_start();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="wpfsc-inline-form ' . esc_attr( $wpfs_class ) . '">';
	WPFS_Admin::form_fields( $wpfs_do );
	foreach ( $wpfs_hidden as $wpfs_k => $wpfs_v ) {
		echo '<input type="hidden" name="' . esc_attr( $wpfs_k ) . '" value="' . esc_attr( $wpfs_v ) . '">';
	}
	echo wp_kses( $wpfs_button, wpfs_allowed_html() );
	echo '</form>';
	return ob_get_clean();
};

/** Masked secret placeholder text — never prints the secret itself. */
$wpfs_secret_placeholder = function ( $wpfs_value ) {
	return '' !== (string) $wpfs_value
		? __( '•••••••••••• stored — leave blank to keep', 'ignizee-form-builder' )
		: __( 'Not set', 'ignizee-form-builder' );
};

$wpfs_titles = array(
	'general' => array( __( 'Global Settings & Engine Preferences', 'ignizee-form-builder' ), __( 'Configure plugin-wide defaults, frontend asset delivery, critical alerting, diagnostics retention and maintenance operations.', 'ignizee-form-builder' ) ),
	'email'   => array( __( 'Email & Deliverability Settings', 'ignizee-form-builder' ), __( 'Configure the mail transport, sender identity, retry queue and DNS deliverability checks used for form notifications.', 'ignizee-form-builder' ) ),
	'spam'    => array( __( 'Spam Shields & Security Defense', 'ignizee-form-builder' ), __( 'Protect forms against automated bot submissions with a challenge provider, heuristic shields, keyword blacklists and rate limiting.', 'ignizee-form-builder' ) ),
	'privacy' => array( __( 'Privacy, GDPR & Data Retention', 'ignizee-form-builder' ), __( 'Control how visitor data is stored, how long entries are kept and how FormForge plugs into the WordPress personal data tools.', 'ignizee-form-builder' ) ),
	'access'  => array( __( 'Role Capabilities & Access Governance', 'ignizee-form-builder' ), __( 'Manage which WordPress roles can build forms, read entries, export personal data and change plugin configuration.', 'ignizee-form-builder' ) ),
);

$wpfs_export_btn = '<a class="wpfs-btn wpfs-btn--secondary" href="' . esc_url( WPFS_Admin::action_url( 'settings_export' ) ) . '">' . wpfs_icon( 'download' ) . esc_html__( 'Export configuration', 'ignizee-form-builder' ) . '</a>';
if ( 'access' === $wpfs_tab ) {
	$wpfs_actions = $wpfs_mini_form( 'settings_reset_roles', '<button type="submit" class="wpfs-btn wpfs-btn--secondary" data-confirm="' . esc_attr__( 'Remove FormForge capabilities from every role except Administrator?', 'ignizee-form-builder' ) . '">' . wpfs_icon( 'restart_alt' ) . esc_html__( 'Reset to default roles', 'ignizee-form-builder' ) . '</button>' )
		. '<button type="submit" form="' . esc_attr( $wpfs_fid ) . '" class="wpfs-btn">' . wpfs_icon( 'verified_user' ) . esc_html__( 'Save role permissions', 'ignizee-form-builder' ) . '</button>';
} else {
	$wpfs_actions = $wpfs_export_btn . '<button type="submit" form="' . esc_attr( $wpfs_fid ) . '" class="wpfs-btn">' . wpfs_icon( 'save' ) . esc_html__( 'Save changes', 'ignizee-form-builder' ) . '</button>';
}

$wpfs_crumbs = array(
	'FormForge'                          => wpfs_admin_url( 'wpfs-forms' ),
	__( 'Global Settings', 'ignizee-form-builder' ) => 'general' === $wpfs_tab ? '' : wpfs_admin_url( 'wpfs-settings' ),
);
if ( 'general' !== $wpfs_tab ) {
	$wpfs_crumbs[ $wpfs_tabs[ $wpfs_tab ][0] ] = '';
}

WPFS_Admin::page_head(
	array(
		'title'    => $wpfs_titles[ $wpfs_tab ][0],
		'subtitle' => $wpfs_titles[ $wpfs_tab ][1],
		'crumbs'   => $wpfs_crumbs,
		'actions'  => $wpfs_actions,
	)
);
WPFS_Admin::tabs( $wpfs_tabs, $wpfs_tab );

$wpfs_open_form = function () use ( $wpfs_fid, $wpfs_tab ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="' . esc_attr( $wpfs_fid ) . '" class="wpfs-stack" autocomplete="off">';
	WPFS_Admin::form_fields( 'save_settings_' . $wpfs_tab );
};

/* ======================================================================
 * GENERAL
 * ==================================================================== */
if ( 'general' === $wpfs_tab ) :
	$wpfs_g      = $wpfs_s['general'];
	$wpfs_styles = WPFS_Styles::resolve();
	$wpfs_preset = WPFS_Styles::presets();
	$wpfs_env    = WPFS_Admin_Help::environment();
	?>
	<div class="wpfs-layout">
		<div class="wpfs-stack">
			<?php $wpfs_open_form(); ?>
			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Engine Defaults & Frontend Assets', 'ignizee-form-builder' ),
					'subtitle' => __( 'Control frontend stylesheet generation, asset loading and font delivery.', 'ignizee-form-builder' ),
					'icon'     => 'tune',
					'meta'     => '<span class="wpfs-badge wpfs-badge--key">wpfs_settings</span>',
				)
			);
			?>
			<p class="wpfsc-label"><?php esc_html_e( 'Frontend CSS delivery mode', 'ignizee-form-builder' ); ?></p>
			<div class="wpfs-options wpfsc-options-3">
				<?php
				$wpfs_modes = array(
					'full' => array( __( 'Full theme engine', 'ignizee-form-builder' ), __( 'Layout, typography, colours and states from the global styling tokens.', 'ignizee-form-builder' ) ),
					'base' => array( __( 'Base layout only', 'ignizee-form-builder' ), __( 'Structural layout without colours, so your active theme styles the inputs.', 'ignizee-form-builder' ) ),
					'none' => array( __( 'Raw / unstyled', 'ignizee-form-builder' ), __( 'No plugin stylesheet. Plain semantic markup for fully custom builds.', 'ignizee-form-builder' ) ),
				);
				foreach ( $wpfs_modes as $wpfs_value => $wpfs_m ) :
					?>
					<label class="wpfs-option wpfs-option--light">
						<input type="radio" name="general[css_mode]" value="<?php echo esc_attr( $wpfs_value ); ?>" <?php checked( $wpfs_g['css_mode'], $wpfs_value ); ?>>
						<span class="wpfs-option__box"><strong><?php echo esc_html( $wpfs_m[0] ); ?><i class="wpfsc-radio"></i></strong><span><?php echo esc_html( $wpfs_m[1] ); ?></span></span>
					</label>
				<?php endforeach; ?>
			</div>
			<div class="wpfs-grid wpfs-grid--2 wpfs-mt">
				<?php
				WPFS_Admin::row( __( 'Conditional enqueueing', 'ignizee-form-builder' ), __( 'Only load CSS/JS on pages that contain a form block or shortcode.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'general[conditional_enqueue]', $wpfs_g['conditional_enqueue'] ) );
				WPFS_Admin::row( __( 'Load bundled fonts', 'ignizee-form-builder' ), __( 'Load the locally bundled Plus Jakarta Sans / Space Grotesk / Inter font files when a form uses them. No requests are made to Google.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'general[load_fonts]', $wpfs_g['load_fonts'] ) );
				?>
			</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			$wpfs_preset_label = isset( $wpfs_preset[ $wpfs_styles['preset'] ] ) ? $wpfs_preset[ $wpfs_styles['preset'] ]['label'] : __( 'Custom', 'ignizee-form-builder' );
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Global form styling', 'ignizee-form-builder' ),
					'subtitle' => __( 'Default design tokens inherited by every form that does not override its own style.', 'ignizee-form-builder' ),
					'icon'     => 'palette',
					'meta'     => '<a class="wpfs-btn wpfs-btn--outline wpfs-btn--sm" href="' . esc_url( wpfs_admin_url( 'wpfs-styler' ) ) . '">' . wpfs_icon( 'brush' ) . esc_html__( 'Open Form Styler', 'ignizee-form-builder' ) . '</a>',
				)
			);
			?>
			<div class="wpfsc-style-summary">
				<span class="wpfs-swatches wpfsc-swatches-lg">
					<?php foreach ( array( 'accent', 'text', 'bg', 'field_bg', 'border' ) as $wpfs_tok ) : ?>
						<i style="background:<?php echo esc_attr( $wpfs_styles[ $wpfs_tok ] ); ?>" title="<?php echo esc_attr( $wpfs_tok . ' ' . $wpfs_styles[ $wpfs_tok ] ); ?>"></i>
					<?php endforeach; ?>
				</span>
				<div class="wpfs-dl-inline">
					<div><span><?php esc_html_e( 'Preset', 'ignizee-form-builder' ); ?></span><?php echo esc_html( $wpfs_preset_label ); ?></div>
					<div><span><?php esc_html_e( 'Accent', 'ignizee-form-builder' ); ?></span><code><?php echo esc_html( $wpfs_styles['accent'] ); ?></code></div>
					<div><span><?php esc_html_e( 'Font', 'ignizee-form-builder' ); ?></span><?php echo esc_html( $wpfs_styles['font'] ); ?></div>
					<div><span><?php esc_html_e( 'Radius', 'ignizee-form-builder' ); ?></span><?php echo esc_html( (int) $wpfs_styles['radius'] . 'px' ); ?></div>
					<div><span><?php esc_html_e( 'Appearance', 'ignizee-form-builder' ); ?></span><?php echo esc_html( ucfirst( $wpfs_styles['appearance'] ) ); ?></div>
				</div>
			</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			$wpfs_a = $wpfs_s['alerts'];
			WPFS_Admin::card_open(
				array(
					'id'       => 'alerts',
					'title'    => __( 'Critical alerting', 'ignizee-form-builder' ),
					'subtitle' => __( 'Email an administrator when critical errors spike within a time window.', 'ignizee-form-builder' ),
					'icon'     => 'campaign',
					'meta'     => $wpfs_a['enabled'] ? wpfs_badge( __( 'Enabled', 'ignizee-form-builder' ), 'success', true ) : wpfs_badge( __( 'Disabled', 'ignizee-form-builder' ), 'neutral' ),
				)
			);
			WPFS_Admin::row( __( 'Send critical error alerts', 'ignizee-form-builder' ), __( 'At most one alert email per window, sent with wp_mail().', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'alerts[enabled]', $wpfs_a['enabled'] ) );
			?>
			<div class="wpfs-grid wpfs-grid--3 wpfs-mt">
				<?php
				WPFS_Admin::field( __( 'Alert recipient', 'ignizee-form-builder' ), WPFS_Admin::input( 'alerts[email]', $wpfs_a['email'], 'type="email"' ) );
				WPFS_Admin::field( __( 'Threshold (critical errors)', 'ignizee-form-builder' ), WPFS_Admin::input( 'alerts[threshold]', $wpfs_a['threshold'], 'type="number" min="1" max="100"' ) );
				WPFS_Admin::field( __( 'Window (minutes)', 'ignizee-form-builder' ), WPFS_Admin::input( 'alerts[window]', $wpfs_a['window'], 'type="number" min="1" max="1440"' ) );
				?>
			</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			$wpfs_l = $wpfs_s['logs'];
			WPFS_Admin::card_open(
				array(
					'id'       => 'logs',
					'title'    => __( 'Diagnostics log retention', 'ignizee-form-builder' ),
					'subtitle' => __( 'How long log records are kept and how much is recorded.', 'ignizee-form-builder' ),
					'icon'     => 'receipt_long',
					'meta'     => '<a class="wpfs-link-btn" href="' . esc_url( wpfs_admin_url( 'wpfs-logs' ) ) . '">' . esc_html__( 'Open logs', 'ignizee-form-builder' ) . wpfs_icon( 'arrow_forward' ) . '</a>',
				)
			);
			?>
			<div class="wpfs-grid wpfs-grid--2">
				<?php WPFS_Admin::field( __( 'Retention (days, 0 = keep forever)', 'ignizee-form-builder' ), WPFS_Admin::input( 'logs[retention_days]', $wpfs_l['retention_days'], 'type="number" min="0" max="365"' ), __( 'Older records are pruned by the daily maintenance task.', 'ignizee-form-builder' ) ); ?>
				<div>
					<?php WPFS_Admin::row( __( 'Verbose logging', 'ignizee-form-builder' ), __( 'Also keep info/success records for submissions and system events.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'logs[verbose]', $wpfs_l['verbose'] ) ); ?>
				</div>
			</div>
			<?php WPFS_Admin::card_close(); ?>
			</form>
		</div>

		<aside class="wpfs-stack">
			<?php
			WPFS_Admin::card_open( array( 'title' => __( 'Runtime environment', 'ignizee-form-builder' ), 'meta' => '<i class="wpfs-dot wpfsc-dot-ok"></i>' ) );
			?>
			<div class="wpfs-kv">
				<div><span><?php esc_html_e( 'PHP version', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( $wpfs_env['php'] . ' (' . $wpfs_env['sapi'] . ')' ); ?></span></div>
				<div><span><?php esc_html_e( 'WordPress', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( $wpfs_env['wp'] ); ?></span></div>
				<div><span><?php esc_html_e( 'REST namespace', 'ignizee-form-builder' ); ?></span><span><a href="<?php echo esc_url( $wpfs_env['rest'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_parse_url( $wpfs_env['rest'], PHP_URL_PATH ) ); ?></a></span></div>
				<div><span><?php esc_html_e( 'Object cache', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_env['obj_cache'] ? wpfs_badge( __( 'External', 'ignizee-form-builder' ), 'info' ) : esc_html__( 'None (database)', 'ignizee-form-builder' ), wpfs_allowed_html() ); ?></span></div>
				<div><span><?php esc_html_e( 'max_input_vars', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( number_format_i18n( $wpfs_env['max_vars'] ) ); ?></span></div>
				<div><span><?php esc_html_e( 'Memory limit', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( ( $wpfs_env['mem_limit'] ? size_format( $wpfs_env['mem_limit'] ) : __( 'Unlimited', 'ignizee-form-builder' ) ) . ' · WP ' . $wpfs_env['wp_mem'] ); ?></span></div>
				<div><span><?php esc_html_e( 'Next daily maintenance', 'ignizee-form-builder' ); ?></span><span><?php echo $wpfs_env['cron_next'] ? esc_html( wp_date( 'M j, H:i', $wpfs_env['cron_next'] ) . ' (' . WPFS_Admin_Help::relative( $wpfs_env['cron_next'] ) . ')' ) : esc_html__( 'Not scheduled', 'ignizee-form-builder' ); ?></span></div>
			</div>
			<?php if ( $wpfs_env['cron_off'] ) : ?>
				<div class="wpfs-hint wpfs-mt-sm"><?php echo wp_kses( wpfs_icon( 'warning' ), wpfs_allowed_html() ); ?><span><?php esc_html_e( 'DISABLE_WP_CRON is set — make sure a system cron calls wp-cron.php, or maintenance tasks will not run.', 'ignizee-form-builder' ); ?></span></div>
			<?php endif; ?>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			$wpfs_roles      = WPFS_Roles::roles();
			$wpfs_mini_roles = array_slice( $wpfs_roles, 0, 3, true );
			$wpfs_mini_caps  = array(
				'wpfs_create_forms'    => __( 'Create forms', 'ignizee-form-builder' ),
				'wpfs_view_entries'    => __( 'View entries', 'ignizee-form-builder' ),
				'wpfs_export_entries'  => __( 'Export CSV', 'ignizee-form-builder' ),
				'wpfs_manage_settings' => __( 'Edit settings', 'ignizee-form-builder' ),
			);
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Role capabilities', 'ignizee-form-builder' ),
					'subtitle' => __( 'Read-only summary of the current matrix.', 'ignizee-form-builder' ),
					'meta'     => '<a class="wpfs-btn wpfs-btn--icon" href="' . esc_url( wpfs_view_url( array( 'tab' => 'access' ) ) ) . '" title="' . esc_attr__( 'Edit in Access & Roles', 'ignizee-form-builder' ) . '">' . wpfs_icon( 'manage_accounts' ) . '</a>',
				)
			);
			?>
			<table class="wpfs-table wpfs-matrix wpfsc-mini-matrix">
				<thead><tr><th><?php esc_html_e( 'Capability', 'ignizee-form-builder' ); ?></th>
					<?php foreach ( $wpfs_mini_roles as $wpfs_name ) : ?>
						<th><?php echo esc_html( $wpfs_name ); ?></th>
					<?php endforeach; ?>
				</tr></thead>
				<tbody>
				<?php foreach ( $wpfs_mini_caps as $wpfs_cap => $wpfs_label ) : ?>
					<tr><td><?php echo esc_html( $wpfs_label ); ?></td>
						<?php
						foreach ( $wpfs_mini_roles as $wpfs_slug => $wpfs_name ) :
							$wpfs_role = get_role( $wpfs_slug );
							?>
							<td><input type="checkbox" disabled <?php checked( $wpfs_role && $wpfs_role->has_cap( $wpfs_cap ) ); ?> aria-label="<?php echo esc_attr( $wpfs_name . ': ' . $wpfs_label ); ?>"></td>
						<?php endforeach; ?>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ( count( $wpfs_roles ) > 3 ) : ?>
				<p class="wpfs-faint wpfs-mt-sm">
					<?php
					/* translators: %d: number of roles */
					echo esc_html( sprintf( __( '+%d more roles in the full matrix.', 'ignizee-form-builder' ), count( $wpfs_roles ) - 3 ) );
					?>
					<a href="<?php echo esc_url( wpfs_view_url( array( 'tab' => 'access' ) ) ); ?>"><?php esc_html_e( 'Edit access', 'ignizee-form-builder' ); ?></a>
				</p>
			<?php endif; ?>
			<?php WPFS_Admin::card_close(); ?>

			<?php WPFS_Admin::card_open( array( 'title' => __( 'Maintenance operations', 'ignizee-form-builder' ) ) ); ?>
			<div class="wpfs-stack wpfs-stack--sm">
				<?php
				$wpfs_tcount = WPFS_Admin_Settings::count_transients();
				echo wp_kses( $wpfs_mini_form( 'settings_flush_transients', '<button type="submit" class="wpfsc-op">' . wpfs_icon( 'mop' ) . '<span>' . esc_html__( 'Flush transients', 'ignizee-form-builder' ) . '<small>' . esc_html__( 'Caches, rate-limit counters and lockouts', 'ignizee-form-builder' ) . '</small></span><em>' . esc_html( sprintf( /* translators: %d: count */ _n( '%d stored', '%d stored', $wpfs_tcount, 'ignizee-form-builder' ), $wpfs_tcount ) ) . '</em></button>' ), wpfs_allowed_html() );
				echo wp_kses( $wpfs_mini_form( 'settings_run_maintenance', '<button type="submit" class="wpfsc-op">' . wpfs_icon( 'autorenew' ) . '<span>' . esc_html__( 'Run daily maintenance now', 'ignizee-form-builder' ) . '<small>' . esc_html__( 'Entry retention purge + log pruning', 'ignizee-form-builder' ) . '</small></span>' . wpfs_icon( 'chevron_right' ) . '</button>' ), wpfs_allowed_html() );
				echo wp_kses( $wpfs_mini_form( 'settings_reset', '<button type="submit" class="wpfsc-op wpfsc-op--danger" data-confirm="' . esc_attr__( 'Reset all global settings to their defaults? Payment keys are kept.', 'ignizee-form-builder' ) . '">' . wpfs_icon( 'restart_alt' ) . '<span>' . esc_html__( 'Reset settings to defaults', 'ignizee-form-builder' ) . '<small>' . esc_html__( 'Keeps payment credentials', 'ignizee-form-builder' ) . '</small></span>' . wpfs_icon( 'warning' ) . '</button>' ), wpfs_allowed_html() );
				?>
			</div>
			<?php WPFS_Admin::card_close(); ?>
		</aside>
	</div>
	<?php

/* ======================================================================
 * EMAIL
 * ==================================================================== */
elseif ( 'email' === $wpfs_tab ) :
	$wpfs_e        = $wpfs_s['email'];
	$wpfs_presets  = WPFS_Admin_Settings::smtp_presets();
	$wpfs_active_p = '';
	foreach ( $wpfs_presets as $wpfs_key => $wpfs_p ) {
		if ( 'smtp' === $wpfs_e['transport'] && $wpfs_e['smtp_host'] === $wpfs_p['host'] ) {
			$wpfs_active_p = $wpfs_key;
		}
	}
	list( $wpfs_ok_n, $wpfs_fail_n, $wpfs_ratio ) = WPFS_Logger::success_ratio( 'email', 30 );
	$wpfs_queued = WPFS_Mailer::queue_size();
	$wpfs_domain = WPFS_Admin_Settings::from_domain();
	$wpfs_cached = $wpfs_domain ? get_transient( 'wpfs_dns_' . md5( $wpfs_domain ) ) : false;
	$wpfs_me     = wp_get_current_user();
	?>
	<div class="wpfs-layout">
		<div class="wpfs-stack">
			<?php $wpfs_open_form(); ?>
			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Mail dispatch engine', 'ignizee-form-builder' ),
					'subtitle' => __( 'Select the transport used for form notifications.', 'ignizee-form-builder' ),
					'icon'     => 'dns',
					'meta'     => 'smtp' === $wpfs_e['transport'] ? wpfs_badge( __( 'SMTP relay', 'ignizee-form-builder' ), 'success' ) : wpfs_badge( 'wp_mail()', 'neutral' ),
				)
			);
			?>
			<div class="wpfs-options">
				<label class="wpfs-option wpfs-option--light">
					<input type="radio" name="email[transport]" value="wp_mail" <?php checked( $wpfs_e['transport'], 'wp_mail' ); ?> data-transport>
					<span class="wpfs-option__box"><strong><?php esc_html_e( 'WordPress default', 'ignizee-form-builder' ); ?><i class="wpfsc-radio"></i></strong><span><code>wp_mail()</code> — <?php esc_html_e( 'PHP mail() or whatever mailer plugin is active. Deliverability depends on your host.', 'ignizee-form-builder' ); ?></span></span>
				</label>
				<label class="wpfs-option wpfs-option--light">
					<input type="radio" name="email[transport]" value="smtp" <?php checked( $wpfs_e['transport'], 'smtp' ); ?> data-transport>
					<span class="wpfs-option__box"><strong><?php esc_html_e( 'Custom SMTP', 'ignizee-form-builder' ); ?><i class="wpfsc-radio"></i></strong><span><?php esc_html_e( 'Authenticated relay through PHPMailer SMTP. Applies only to FormForge emails.', 'ignizee-form-builder' ); ?></span></span>
				</label>
			</div>
			<p class="wpfsc-label wpfs-mt"><?php esc_html_e( 'Provider SMTP presets', 'ignizee-form-builder' ); ?> <span class="wpfs-faint"><?php esc_html_e( '— prefill host & port for the provider’s SMTP relay (their HTTP APIs are not used).', 'ignizee-form-builder' ); ?></span></p>
			<div class="wpfsc-presets">
				<?php foreach ( $wpfs_presets as $wpfs_key => $wpfs_p ) : ?>
					<button type="button" class="wpfsc-preset<?php echo $wpfs_key === $wpfs_active_p ? ' is-active' : ''; ?>" data-smtp-preset="<?php echo esc_attr( $wpfs_p['host'] ); ?>" data-port="<?php echo esc_attr( $wpfs_p['port'] ); ?>">
						<strong><?php echo esc_html( $wpfs_p['label'] ); ?></strong>
						<span><?php echo esc_html( $wpfs_p['host'] . ':' . $wpfs_p['port'] ); ?></span>
						<small><?php echo esc_html( $wpfs_p['note'] ); ?></small>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="wpfsc-subpanel wpfs-mt<?php echo 'smtp' !== $wpfs_e['transport'] ? ' is-muted' : ''; ?>" data-smtp-panel>
				<div class="wpfs-flex wpfs-flex--between wpfs-mb"><strong class="wpfs-flex"><?php echo wp_kses( wpfs_icon( 'settings_ethernet' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Custom SMTP connection parameters', 'ignizee-form-builder' ); ?></strong><span class="wpfs-badge wpfs-badge--neutral">RFC 5321</span></div>
				<div class="wpfsc-grid-host">
					<?php
					WPFS_Admin::field( __( 'SMTP host', 'ignizee-form-builder' ), WPFS_Admin::input( 'email[smtp_host]', $wpfs_e['smtp_host'], 'placeholder="smtp.example.com" data-smtp-host spellcheck="false"' ) );
					WPFS_Admin::field(
						__( 'Port', 'ignizee-form-builder' ),
						'<div class="wpfs-flex">' . '<input class="wpfs-input wpfsc-port" name="email[smtp_port]" value="' . esc_attr( $wpfs_e['smtp_port'] ) . '" type="number" min="1" max="65535" data-smtp-port>' . '<span class="wpfsc-quick">'
						. '<button type="button" data-port-quick="587">587</button><button type="button" data-port-quick="465">465</button><button type="button" data-port-quick="25">25</button></span></div>'
					);
					?>
				</div>
				<div class="wpfs-grid wpfs-grid--2 wpfs-mt">
					<?php WPFS_Admin::field( __( 'Encryption', 'ignizee-form-builder' ), WPFS_Admin::segment( 'email[smtp_encryption]', array( 'none' => __( 'None', 'ignizee-form-builder' ), 'ssl' => 'SSL', 'tls' => 'TLS (STARTTLS)' ), $wpfs_e['smtp_encryption'] ), __( '587 → TLS · 465 → SSL', 'ignizee-form-builder' ) ); ?>
					<div><?php WPFS_Admin::row( __( 'SMTP authentication', 'ignizee-form-builder' ), __( 'Send username & password (SASL).', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'email[smtp_auth]', $wpfs_e['smtp_auth'] ) ); ?></div>
				</div>
				<div class="wpfs-grid wpfs-grid--2 wpfs-mt">
					<?php
					WPFS_Admin::field( __( 'SMTP username', 'ignizee-form-builder' ), WPFS_Admin::input( 'email[smtp_user]', $wpfs_e['smtp_user'], 'autocomplete="off" spellcheck="false"' ) );
					WPFS_Admin::field(
						__( 'SMTP password / secret', 'ignizee-form-builder' ),
						'<div class="wpfs-input-group"><input class="wpfs-input" type="password" id="wpfs-smtp-pass" name="email[smtp_pass]" value="" autocomplete="new-password" placeholder="' . esc_attr( $wpfs_secret_placeholder( $wpfs_e['smtp_pass'] ) ) . '"><button type="button" class="wpfs-btn wpfs-btn--secondary" data-reveal="#wpfs-smtp-pass" aria-label="' . esc_attr__( 'Show password', 'ignizee-form-builder' ) . '">' . wpfs_icon( 'visibility' ) . '</button></div>'
						. ( '' !== $wpfs_e['smtp_pass'] ? '<label class="wpfsc-check"><input type="checkbox" name="email[smtp_pass_clear]" value="1"> ' . esc_html__( 'Remove stored password', 'ignizee-form-builder' ) . '</label>' : '' )
					);
					?>
				</div>
			</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Global sender identity', 'ignizee-form-builder' ),
					'subtitle' => __( 'Default envelope headers for all form notifications.', 'ignizee-form-builder' ),
					'icon'     => 'badge',
				)
			);
			?>
			<div class="wpfs-grid wpfs-grid--2">
				<?php
				WPFS_Admin::field( __( 'From name', 'ignizee-form-builder' ), WPFS_Admin::input( 'email[from_name]', $wpfs_e['from_name'] ), __( 'Shown as the sender name in the inbox. A notification can override it.', 'ignizee-form-builder' ) );
				WPFS_Admin::field( __( 'From email', 'ignizee-form-builder' ), WPFS_Admin::input( 'email[from_email]', $wpfs_e['from_email'], 'type="email"' ), __( 'Should belong to a domain covered by your SPF/DKIM records.', 'ignizee-form-builder' ) );
				?>
			</div>
			<div class="wpfs-mt">
				<?php
				WPFS_Admin::row( __( 'Reply-To the submitter', 'ignizee-form-builder' ), __( 'When a notification has no explicit Reply-To, replies go to the first email field of the entry.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'email[reply_to_submitter]', $wpfs_e['reply_to_submitter'] ) );
				WPFS_Admin::row( __( 'Set Return-Path to the From email', 'ignizee-form-builder' ), __( 'Bounces return to your From address instead of the server’s default mailbox.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'email[return_path]', $wpfs_e['return_path'] ) );
				?>
			</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			$wpfs_dns_rows = array(
				'spf'   => __( 'SPF record', 'ignizee-form-builder' ),
				'dmarc' => __( 'DMARC policy', 'ignizee-form-builder' ),
				'mx'    => __( 'MX records', 'ignizee-form-builder' ),
			);
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Domain security & DNS health', 'ignizee-form-builder' ),
					'subtitle' => __( 'Live DNS lookup for the domain of your From email.', 'ignizee-form-builder' ),
					'icon'     => 'verified_user',
					'meta'     => ( $wpfs_domain ? '<span class="wpfs-chip">' . esc_html( $wpfs_domain ) . '</span>' : '' ) . '<button type="button" class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" data-dns-check' . ( $wpfs_domain ? '' : ' disabled' ) . '>' . wpfs_icon( 'sync' ) . esc_html__( 'Check DNS', 'ignizee-form-builder' ) . '</button>',
				)
			);
			?>
			<div class="wpfsc-dns" data-dns-list>
				<?php
				foreach ( $wpfs_dns_rows as $wpfs_key => $wpfs_label ) :
					$wpfs_r      = $wpfs_cached ? $wpfs_cached['result'][ $wpfs_key ] : null;
					$wpfs_status = $wpfs_r ? $wpfs_r['status'] : '';
					?>
					<div class="wpfsc-dns__row" data-dns="<?php echo esc_attr( $wpfs_key ); ?>">
						<span class="wpfsc-dns__icon is-<?php echo esc_attr( $wpfs_status ? $wpfs_status : 'unknown' ); ?>"><?php echo wp_kses( wpfs_icon( 'pass' === $wpfs_status ? 'check' : ( 'warn' === $wpfs_status ? 'priority_high' : ( 'missing' === $wpfs_status ? 'close' : 'help' ) ) ), wpfs_allowed_html() ); ?></span>
						<div class="wpfsc-dns__main">
							<strong><?php echo esc_html( $wpfs_label ); ?> <span data-dns-badge><?php echo wp_kses( $wpfs_r ? wpfs_badge( 'pass' === $wpfs_status ? __( 'Pass', 'ignizee-form-builder' ) : ( 'warn' === $wpfs_status ? 'p=none' : __( 'Missing', 'ignizee-form-builder' ) ), 'pass' === $wpfs_status ? 'success' : ( 'warn' === $wpfs_status ? 'warning' : 'danger' ) ) : '', wpfs_allowed_html() ); ?></span></strong>
							<code data-dns-record><?php echo $wpfs_r ? esc_html( $wpfs_r['record'] ? $wpfs_r['record'] : __( 'No record found', 'ignizee-form-builder' ) ) : esc_html__( 'Not checked yet', 'ignizee-form-builder' ); ?></code>
						</div>
						<span class="wpfsc-dns__meta" data-dns-meta><?php echo ( $wpfs_r && 'dmarc' === $wpfs_key && ! empty( $wpfs_r['policy'] ) ) ? esc_html( 'p=' . $wpfs_r['policy'] ) : ''; ?></span>
					</div>
				<?php endforeach; ?>
				<div class="wpfsc-dns__row">
					<span class="wpfsc-dns__icon is-unknown"><?php echo wp_kses( wpfs_icon( 'key' ), wpfs_allowed_html() ); ?></span>
					<div class="wpfsc-dns__main"><strong><?php esc_html_e( 'DKIM signature', 'ignizee-form-builder' ); ?></strong><span class="wpfs-faint"><?php esc_html_e( 'Not auto-checked: the DNS selector depends on your mail provider (e.g. s1._domainkey). Verify it in your provider’s dashboard.', 'ignizee-form-builder' ); ?></span></div>
				</div>
			</div>
			<p class="wpfs-faint wpfs-mt-sm" data-dns-checked>
				<?php
				if ( $wpfs_cached ) {
					/* translators: %s: time ago */
					echo esc_html( sprintf( __( 'Last checked %s ago.', 'ignizee-form-builder' ), human_time_diff( $wpfs_cached['at'], time() ) ) );
				} elseif ( ! $wpfs_domain ) {
					esc_html_e( 'Set a valid From email to run DNS checks.', 'ignizee-form-builder' );
				}
				?>
			</p>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Failover queue & resilience', 'ignizee-form-builder' ),
					'subtitle' => __( 'Failed sends are stored and retried by WP-Cron with exponential backoff.', 'ignizee-form-builder' ),
					'icon'     => 'alt_route',
				)
			);
			WPFS_Admin::row( __( 'Automatic retry queue', 'ignizee-form-builder' ), __( 'When a send fails, persist the message and retry it later instead of dropping it.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'email[failover_queue]', $wpfs_e['failover_queue'] ) );
			?>
			<div class="wpfs-grid wpfs-grid--2 wpfs-mt">
				<?php
				WPFS_Admin::field(
					__( 'Delivery attempts', 'ignizee-form-builder' ),
					WPFS_Admin::select(
						'email[retry_scheme]',
						array(
							'1' => __( '1 attempt (no retry)', 'ignizee-form-builder' ),
							'2' => __( '2 attempts (retry after 5m)', 'ignizee-form-builder' ),
							'3' => __( '3 attempts (5m, 15m)', 'ignizee-form-builder' ),
							'4' => __( '4 attempts (5m, 15m, 1h)', 'ignizee-form-builder' ),
						),
						$wpfs_e['retry_scheme']
					)
				);
				?>
				<div><?php WPFS_Admin::row( __( 'Outbound audit log', 'ignizee-form-builder' ), __( 'Store subject lines with each email log record.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'email[audit_log]', $wpfs_e['audit_log'] ) ); ?></div>
			</div>
			<?php WPFS_Admin::card_close(); ?>
			</form>
		</div>

		<aside class="wpfs-stack">
			<section class="wpfs-card">
				<div class="wpfs-card__body">
					<div class="wpfs-flex wpfs-flex--between"><span class="wpfs-label-sm"><?php esc_html_e( '30-day delivery health', 'ignizee-form-builder' ); ?></span><?php echo wp_kses( wpfs_icon( 'trending_up' ), wpfs_allowed_html() ); ?></div>
					<div class="wpfsc-big"><?php echo null === $wpfs_ratio ? '—' : esc_html( number_format_i18n( $wpfs_ratio, 1 ) . '%' ); ?></div>
					<div class="wpfs-bar wpfs-bar--lg wpfs-bar--green"><span style="width:<?php echo esc_attr( null === $wpfs_ratio ? 0 : $wpfs_ratio ); ?>%"></span></div>
					<div class="wpfsc-trio wpfs-mt">
						<div><b><?php echo esc_html( number_format_i18n( $wpfs_ok_n ) ); ?></b><small><?php esc_html_e( 'Delivered', 'ignizee-form-builder' ); ?></small></div>
						<div class="wpfs-warning-text"><b><?php echo esc_html( number_format_i18n( $wpfs_queued ) ); ?></b><small><?php esc_html_e( 'Queued', 'ignizee-form-builder' ); ?></small></div>
						<div class="wpfs-danger-text"><b><?php echo esc_html( number_format_i18n( $wpfs_fail_n ) ); ?></b><small><?php esc_html_e( 'Failed', 'ignizee-form-builder' ); ?></small></div>
					</div>
					<?php if ( null === $wpfs_ratio ) : ?>
						<p class="wpfs-faint wpfs-mt-sm"><?php esc_html_e( 'No email activity logged in the last 30 days.', 'ignizee-form-builder' ); ?></p>
					<?php endif; ?>
				</div>
			</section>

			<?php WPFS_Admin::card_open( array( 'title' => __( 'Test email dispatcher', 'ignizee-form-builder' ), 'icon' => 'bolt', 'subtitle' => __( 'Sends through the saved transport settings.', 'ignizee-form-builder' ) ) ); ?>
			<div class="wpfs-stack wpfs-stack--sm">
				<?php WPFS_Admin::field( __( 'Recipient', 'ignizee-form-builder' ), '<input class="wpfs-input wpfs-input--tint" type="email" data-test-email-to value="' . esc_attr( $wpfs_me->user_email ) . '">' ); ?>
				<div class="wpfs-kv"><div><span><?php esc_html_e( 'Routing', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( 'smtp' === $wpfs_e['transport'] && $wpfs_e['smtp_host'] ? 'SMTP ' . $wpfs_e['smtp_host'] . ':' . $wpfs_e['smtp_port'] : 'wp_mail()' ); ?></span></div></div>
				<button type="button" class="wpfs-btn wpfs-btn--block" data-test-email><?php echo wp_kses( wpfs_icon( 'send' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Send test email', 'ignizee-form-builder' ); ?></button>
				<div data-test-email-out hidden>
					<div class="wpfs-code-head"><span><?php esc_html_e( 'Transport console', 'ignizee-form-builder' ); ?></span><span data-test-email-status></span></div>
					<pre class="wpfs-code wpfs-code--console" data-test-email-console></pre>
				</div>
			</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			$wpfs_mail_logs = WPFS_Logger::query( array( 'subsystem' => 'email', 'limit' => 6 ) );
			WPFS_Admin::card_open( array( 'title' => __( 'Live outbound log', 'ignizee-form-builder' ), 'icon' => 'outbox', 'meta' => '<span class="wpfs-faint">' . esc_html__( 'Latest 6', 'ignizee-form-builder' ) . '</span>' ) );
			if ( $wpfs_mail_logs ) :
				?>
				<div class="wpfs-feed">
					<?php
					foreach ( $wpfs_mail_logs as $wpfs_log ) :
						$wpfs_ctx  = wpfs_json_decode( $wpfs_log->context );
						$wpfs_tone = 'success' === $wpfs_log->level ? 'success' : ( 'critical' === $wpfs_log->level ? 'danger' : ( 'error' === $wpfs_log->level ? 'warning' : 'info' ) );
						$wpfs_lbl  = 'success' === $wpfs_log->level ? __( 'Delivered', 'ignizee-form-builder' ) : ( 'critical' === $wpfs_log->level ? __( 'Failed', 'ignizee-form-builder' ) : ( 'error' === $wpfs_log->level ? __( 'Retrying', 'ignizee-form-builder' ) : ucfirst( $wpfs_log->level ) ) );
						$wpfs_subj = ! empty( $wpfs_ctx['subject'] ) ? $wpfs_ctx['subject'] : $wpfs_log->code;
						?>
						<div class="wpfs-feed__item">
							<div class="wpfs-feed__main">
								<strong class="wpfsc-ellipsis"><?php echo esc_html( $wpfs_subj ); ?></strong>
								<div class="wpfs-faint wpfsc-ellipsis"><?php echo esc_html( ! empty( $wpfs_ctx['to'] ) ? $wpfs_ctx['to'] : '—' ); ?></div>
							</div>
							<div class="wpfs-right"><?php echo wp_kses( wpfs_badge( $wpfs_lbl, $wpfs_tone ), wpfs_allowed_html() ); ?><div class="wpfs-feed__meta"><?php echo esc_html( wpfs_time_ago( $wpfs_log->created_at ) ); ?></div></div>
						</div>
					<?php endforeach; ?>
				</div>
				<a class="wpfs-link-btn wpfs-mt-sm" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-logs', array( 'subsystem' => 'email' ) ) ); ?>"><?php esc_html_e( 'View detailed deliverability logs', 'ignizee-form-builder' ); ?><?php echo wp_kses( wpfs_icon( 'arrow_forward' ), wpfs_allowed_html() ); ?></a>
			<?php else : ?>
				<?php WPFS_Admin::empty_state( 'outbox', __( 'No emails logged yet', 'ignizee-form-builder' ), __( 'Deliveries and failures appear here after the first notification is sent.', 'ignizee-form-builder' ) ); ?>
			<?php endif; ?>
			<?php WPFS_Admin::card_close(); ?>
		</aside>
	</div>
	<?php

/* ======================================================================
 * SPAM
 * ==================================================================== */
elseif ( 'spam' === $wpfs_tab ) :
	$wpfs_sp        = $wpfs_s['spam'];
	$wpfs_providers = array(
		'none'      => array( __( 'No challenge', 'ignizee-form-builder' ), __( 'Heuristics only', 'ignizee-form-builder' ), __( 'Rely on honeypot, time-gate, blacklist and rate limits.', 'ignizee-form-builder' ), '—' ),
		'turnstile' => array( 'Turnstile', 'Cloudflare', __( 'Mostly invisible, privacy-friendly challenge. Requires site & secret key.', 'ignizee-form-builder' ), 'CF' ),
		'recaptcha' => array( 'reCAPTCHA v3', 'Google score', __( 'Invisible score-based check; submissions under the threshold are rejected.', 'ignizee-form-builder' ), 'G3' ),
		'hcaptcha'  => array( 'hCaptcha', 'Intuition Machines', __( 'Privacy-focused puzzle challenge. Requires site & secret key.', 'ignizee-form-builder' ), 'hC' ),
		'math'      => array( __( 'Math challenge', 'ignizee-form-builder' ), __( 'No external API', 'ignizee-form-builder' ), __( 'Signed server-side arithmetic question. No third-party scripts.', 'ignizee-form-builder' ), '1+2' ),
	);
	$wpfs_needs_keys = array( 'turnstile', 'recaptcha', 'hcaptcha' );
	$wpfs_domains    = count( WPFS_Spam::disposable_domains() );
	$wpfs_akismet_ok = WPFS_Admin_Settings::akismet_ready();
	$wpfs_today      = gmdate( 'Y-m-d 00:00:00' );
	$wpfs_stats      = WPFS_Spam::stats( $wpfs_today );
	$wpfs_week       = array_sum( WPFS_Spam::stats( gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS ) ) );
	$wpfs_blocked    = array_sum( $wpfs_stats );
	$wpfs_reasons    = array(
		'honeypot'   => __( 'Honeypot triggers', 'ignizee-form-builder' ),
		'timegate'   => __( 'Time-gate (too fast)', 'ignizee-form-builder' ),
		'disposable' => __( 'Disposable emails', 'ignizee-form-builder' ),
		'blacklist'  => __( 'Blacklisted keywords', 'ignizee-form-builder' ),
		'captcha'    => __( 'Failed challenges', 'ignizee-form-builder' ),
		'ratelimit'  => __( 'Rate limit exceeded', 'ignizee-form-builder' ),
		'locked'     => __( 'Locked-out IPs', 'ignizee-form-builder' ),
		'token'      => __( 'Invalid/expired token', 'ignizee-form-builder' ),
		'akismet'    => __( 'Akismet flagged', 'ignizee-form-builder' ),
	);
	?>
	<div class="wpfs-layout">
		<div class="wpfs-stack">
			<?php $wpfs_open_form(); ?>
			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Primary bot defense provider', 'ignizee-form-builder' ),
					'subtitle' => __( 'Challenge shown on forms that have “CAPTCHA” enabled in their spam settings.', 'ignizee-form-builder' ),
					'icon'     => 'fingerprint',
					'meta'     => '<span class="wpfs-badge wpfs-badge--neutral">' . esc_html( sprintf( /* translators: %d: count */ __( '%d engines', 'ignizee-form-builder' ), count( $wpfs_providers ) ) ) . '</span>',
				)
			);
			?>
			<div class="wpfs-options wpfsc-options-3">
				<?php
				foreach ( $wpfs_providers as $wpfs_key => $wpfs_p ) :
					$wpfs_missing = in_array( $wpfs_key, $wpfs_needs_keys, true ) && ( '' === (string) $wpfs_sp[ $wpfs_key . '_site' ] || '' === (string) $wpfs_sp[ $wpfs_key . '_secret' ] );
					?>
					<label class="wpfs-option wpfs-option--light">
						<input type="radio" name="spam[provider]" value="<?php echo esc_attr( $wpfs_key ); ?>" <?php checked( $wpfs_sp['provider'], $wpfs_key ); ?> data-provider>
						<span class="wpfs-option__box">
							<strong><span class="wpfs-flex"><span class="wpfsc-logo"><?php echo esc_html( $wpfs_p[3] ); ?></span><span><?php echo esc_html( $wpfs_p[0] ); ?><small class="wpfsc-sub"><?php echo esc_html( $wpfs_p[1] ); ?></small></span></span><i class="wpfsc-radio"></i></strong>
							<span><?php echo esc_html( $wpfs_p[2] ); ?></span>
							<span class="wpfsc-status">
								<?php
								if ( $wpfs_key === $wpfs_sp['provider'] ) {
									echo wp_kses( $wpfs_missing ? wpfs_badge( __( 'Active · keys missing', 'ignizee-form-builder' ), 'warning', true ) : wpfs_badge( __( 'Active engine', 'ignizee-form-builder' ), 'success', true ), wpfs_allowed_html() );
								} else {
									echo $wpfs_missing ? esc_html__( 'Not configured', 'ignizee-form-builder' ) : esc_html__( 'Standby', 'ignizee-form-builder' );
								}
								?>
							</span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>

			<?php
			foreach ( $wpfs_needs_keys as $wpfs_key ) :
				$wpfs_label = $wpfs_providers[ $wpfs_key ][0];
				?>
				<div class="wpfsc-subpanel wpfs-mt" data-provider-panel="<?php echo esc_attr( $wpfs_key ); ?>"<?php echo $wpfs_key !== $wpfs_sp['provider'] ? ' hidden' : ''; ?>>
					<div class="wpfs-flex wpfs-flex--between wpfs-mb">
						<strong class="wpfs-flex"><?php echo wp_kses( wpfs_icon( 'tune' ), wpfs_allowed_html() ); ?><?php /* translators: %s: provider */ echo esc_html( sprintf( __( '%s parameters', 'ignizee-form-builder' ), $wpfs_label ) ); ?></strong>
						<?php echo wp_kses( ( '' !== (string) $wpfs_sp[ $wpfs_key . '_site' ] && '' !== (string) $wpfs_sp[ $wpfs_key . '_secret' ] ) ? wpfs_badge( __( 'Keys stored', 'ignizee-form-builder' ), 'success' ) : wpfs_badge( __( 'Keys missing — challenge is skipped (fail-open)', 'ignizee-form-builder' ), 'warning' ), wpfs_allowed_html() ); ?>
					</div>
					<div class="wpfs-grid wpfs-grid--2">
						<?php
						WPFS_Admin::field( __( 'Site key (public)', 'ignizee-form-builder' ), '<input class="wpfs-input wpfs-input--mono" name="spam[' . esc_attr( $wpfs_key ) . '_site]" value="' . esc_attr( $wpfs_sp[ $wpfs_key . '_site' ] ) . '" spellcheck="false">' );
						WPFS_Admin::field(
							__( 'Secret key (server-side)', 'ignizee-form-builder' ),
							'<div class="wpfs-input-group"><input class="wpfs-input wpfs-input--mono" type="password" id="wpfs-' . esc_attr( $wpfs_key ) . '-secret" name="spam[' . esc_attr( $wpfs_key ) . '_secret]" value="" autocomplete="new-password" placeholder="' . esc_attr( $wpfs_secret_placeholder( $wpfs_sp[ $wpfs_key . '_secret' ] ) ) . '"><button type="button" class="wpfs-btn wpfs-btn--secondary" data-reveal="#wpfs-' . esc_attr( $wpfs_key ) . '-secret">' . wpfs_icon( 'visibility' ) . '</button></div>'
							. ( '' !== (string) $wpfs_sp[ $wpfs_key . '_secret' ] ? '<label class="wpfsc-check"><input type="checkbox" name="spam[' . esc_attr( $wpfs_key ) . '_secret_clear]" value="1"> ' . esc_html__( 'Remove stored secret', 'ignizee-form-builder' ) . '</label>' : '' )
						);
						?>
					</div>
					<?php if ( 'turnstile' === $wpfs_key ) : ?>
						<div class="wpfs-mt"><?php WPFS_Admin::field( __( 'Theme rendering mode', 'ignizee-form-builder' ), WPFS_Admin::segment( 'spam[turnstile_theme]', array( 'auto' => __( 'Auto', 'ignizee-form-builder' ), 'light' => __( 'Light', 'ignizee-form-builder' ), 'dark' => __( 'Dark', 'ignizee-form-builder' ) ), $wpfs_sp['turnstile_theme'] ) ); ?></div>
					<?php elseif ( 'recaptcha' === $wpfs_key ) : ?>
						<div class="wpfs-mt"><?php WPFS_Admin::field( __( 'Minimum score (0–1)', 'ignizee-form-builder' ), WPFS_Admin::input( 'spam[recaptcha_score]', $wpfs_sp['recaptcha_score'], 'type="number" min="0" max="1" step="0.1" style="max-width:140px"' ), __( 'Google returns 1.0 for likely humans and 0.0 for likely bots.', 'ignizee-form-builder' ) ); ?></div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
			<div class="wpfs-hint wpfs-hint--blue wpfs-mt" data-provider-panel="math"<?php echo 'math' !== $wpfs_sp['provider'] ? ' hidden' : ''; ?>><?php echo wp_kses( wpfs_icon( 'info' ), wpfs_allowed_html() ); ?><span><?php esc_html_e( 'The math challenge needs no keys: the answer is verified with an HMAC signature on the server.', 'ignizee-form-builder' ); ?></span></div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Multi-layer heuristic shields', 'ignizee-form-builder' ),
					'subtitle' => __( 'Zero-friction checks applied before a submission is stored.', 'ignizee-form-builder' ),
					'icon'     => 'security',
				)
			);
			WPFS_Admin::row( __( 'Invisible honeypot trap', 'ignizee-form-builder' ), __( 'A hidden field bots tend to fill. Can be disabled per form.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'spam[honeypot]', $wpfs_sp['honeypot'] ), 'pest_control' );
			WPFS_Admin::row(
				__( 'Time-gate submission velocity', 'ignizee-form-builder' ),
				__( 'Reject submissions sent faster than a human could fill the form (signed render timestamp).', 'ignizee-form-builder' ),
				'<span class="wpfs-input-group wpfsc-inline-num">' . WPFS_Admin::input( 'spam[time_gate_seconds]', $wpfs_sp['time_gate_seconds'], 'type="number" min="0" max="60" step="0.5" aria-label="' . esc_attr__( 'Seconds', 'ignizee-form-builder' ) . '"' ) . '<span class="wpfs-addon">s</span></span>' . WPFS_Admin::toggle( 'spam[time_gate]', $wpfs_sp['time_gate'] ),
				'speed'
			);
			WPFS_Admin::row(
				__( 'Disposable & burner email filter', 'ignizee-form-builder' ),
				/* translators: %d: number of domains */
				sprintf( __( 'Block %d known throwaway domains (extend with the wpfs_disposable_domains filter).', 'ignizee-form-builder' ), $wpfs_domains ),
				wpfs_badge( sprintf( /* translators: %d: count */ __( '%d domains', 'ignizee-form-builder' ), $wpfs_domains ), 'info' ) . WPFS_Admin::toggle( 'spam[disposable]', $wpfs_sp['disposable'] ),
				'mark_email_unread'
			);
			?>
			<div class="wpfs-mt">
				<?php WPFS_Admin::field( __( 'Spam keyword & regex blacklist', 'ignizee-form-builder' ), '<textarea class="wpfs-input wpfs-input--mono" name="spam[blacklist]" rows="4" spellcheck="false" placeholder="casino&#10;crypto pump&#10;/\b(viagra|cialis)\b/i">' . esc_textarea( $wpfs_sp['blacklist'] ) . '</textarea>', __( 'One string or /regex/flags per line (commas also separate). Matching submissions are rejected and logged.', 'ignizee-form-builder' ) ); ?>
			</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Akismet anti-spam integration', 'ignizee-form-builder' ),
					'subtitle' => __( 'Cross-check textual payloads with Automattic’s Akismet service.', 'ignizee-form-builder' ),
					'icon'     => 'cloud_sync',
					'meta'     => $wpfs_akismet_ok ? wpfs_badge( __( 'Akismet connected', 'ignizee-form-builder' ), 'success', true ) : wpfs_badge( __( 'Akismet not configured', 'ignizee-form-builder' ), 'neutral' ),
				)
			);
			WPFS_Admin::row(
				__( 'Send submissions to Akismet', 'ignizee-form-builder' ),
				$wpfs_akismet_ok
					? __( 'Transmits submitter IP, user agent, email and text fields to Akismet for spam scoring.', 'ignizee-form-builder' )
					: __( 'Install and activate the Akismet plugin and enter its API key to enable this option.', 'ignizee-form-builder' ),
				WPFS_Admin::toggle( 'spam[akismet]', $wpfs_akismet_ok && $wpfs_sp['akismet'], $wpfs_akismet_ok ? '' : 'disabled' )
			);
			WPFS_Admin::card_close();
			?>

			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Rate limiting & IP defense', 'ignizee-form-builder' ),
					'subtitle' => __( 'Throttle repeated submissions from one IP address.', 'ignizee-form-builder' ),
					'icon'     => 'lock_clock',
				)
			);
			?>
			<div class="wpfs-grid wpfs-grid--3">
				<?php
				WPFS_Admin::field( __( 'Max submissions per IP', 'ignizee-form-builder' ), '<span class="wpfs-input-group">' . WPFS_Admin::input( 'spam[rate_limit]', $wpfs_sp['rate_limit'], 'type="number" min="0" max="1000"' ) . '<span class="wpfs-addon">' . esc_html__( 'req', 'ignizee-form-builder' ) . '</span></span>', __( '0 disables rate limiting.', 'ignizee-form-builder' ) );
				WPFS_Admin::field( __( 'Rolling window', 'ignizee-form-builder' ), '<span class="wpfs-input-group">' . WPFS_Admin::input( 'spam[rate_window]', $wpfs_sp['rate_window'], 'type="number" min="1" max="1440"' ) . '<span class="wpfs-addon">' . esc_html__( 'minutes', 'ignizee-form-builder' ) . '</span></span>' );
				WPFS_Admin::field( __( 'Temporary lockout', 'ignizee-form-builder' ), '<span class="wpfs-input-group">' . WPFS_Admin::input( 'spam[lockout_minutes]', $wpfs_sp['lockout_minutes'], 'type="number" min="1" max="10080"' ) . '<span class="wpfs-addon">' . esc_html__( 'minutes', 'ignizee-form-builder' ) . '</span></span>', __( 'Applied when the limit is exceeded.', 'ignizee-form-builder' ) );
				?>
			</div>
			<p class="wpfs-faint wpfs-mt-sm"><?php esc_html_e( 'IPs are read from REMOTE_ADDR only. Behind a proxy/CDN, map the real client IP with the wpfs_client_ip filter.', 'ignizee-form-builder' ); ?></p>
			<?php WPFS_Admin::card_close(); ?>
			</form>
		</div>

		<aside class="wpfs-stack">
			<?php WPFS_Admin::card_open( array( 'title' => __( 'Threat telemetry', 'ignizee-form-builder' ), 'icon' => 'monitoring' ) ); ?>
			<div class="wpfsc-tint-box">
				<span class="wpfs-label-sm"><?php esc_html_e( 'Blocked today (UTC)', 'ignizee-form-builder' ); ?></span>
				<div class="wpfsc-big"><?php echo esc_html( number_format_i18n( $wpfs_blocked ) ); ?></div>
				<span class="wpfs-faint">
					<?php
					/* translators: %s: count */
					echo esc_html( sprintf( __( '%s blocked in the last 7 days', 'ignizee-form-builder' ), number_format_i18n( $wpfs_week ) ) );
					?>
				</span>
			</div>
			<?php if ( $wpfs_stats ) : ?>
				<div class="wpfs-funnel wpfs-mt">
					<?php
					arsort( $wpfs_stats );
					foreach ( $wpfs_stats as $wpfs_reason => $wpfs_n ) :
						$wpfs_pct = wpfs_percent( $wpfs_n, $wpfs_blocked );
						?>
						<div class="wpfs-funnel__row">
							<div class="wpfs-funnel__meta"><span><?php echo esc_html( isset( $wpfs_reasons[ $wpfs_reason ] ) ? $wpfs_reasons[ $wpfs_reason ] : ucfirst( $wpfs_reason ) ); ?></span><b><?php echo esc_html( number_format_i18n( $wpfs_n ) . ' (' . $wpfs_pct . '%)' ); ?></b></div>
							<div class="wpfs-bar<?php echo in_array( $wpfs_reason, array( 'captcha', 'ratelimit', 'locked' ), true ) ? ' wpfs-bar--red' : ' wpfs-bar--dark'; ?>"><span style="width:<?php echo esc_attr( $wpfs_pct ); ?>%"></span></div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="wpfs-faint wpfs-mt-sm"><?php esc_html_e( 'No blocked submissions recorded today.', 'ignizee-form-builder' ); ?></p>
			<?php endif; ?>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			$wpfs_htaccess = file_exists( trailingslashit( WPFS_Install::upload_dir() ) . '.htaccess' );
			$wpfs_prov_ok  = 'none' === $wpfs_sp['provider'] || 'math' === $wpfs_sp['provider'] || ( '' !== (string) $wpfs_sp[ $wpfs_sp['provider'] . '_site' ] && '' !== (string) $wpfs_sp[ $wpfs_sp['provider'] . '_secret' ] );
			$wpfs_diag     = array(
				array( 'lock', __( 'SSL / HTTPS', 'ignizee-form-builder' ), is_ssl() ),
				array( 'speed', __( 'Submission rate limiter', 'ignizee-form-builder' ), (int) $wpfs_sp['rate_limit'] > 0 ),
				array( 'folder_managed', __( 'Uploads directory protected (.htaccess)', 'ignizee-form-builder' ), $wpfs_htaccess ),
				array( 'key', __( 'Challenge provider keys', 'ignizee-form-builder' ), $wpfs_prov_ok ),
				array( 'pest_control', __( 'Honeypot enabled', 'ignizee-form-builder' ), (bool) $wpfs_sp['honeypot'] ),
			);
			WPFS_Admin::card_open( array( 'title' => __( 'Security diagnostics', 'ignizee-form-builder' ), 'icon' => 'shield' ) );
			?>
			<div class="wpfs-check-list">
				<?php foreach ( $wpfs_diag as $wpfs_d ) : ?>
					<div><span class="wpfs-flex"><?php echo wp_kses( wpfs_icon( $wpfs_d[0] ), wpfs_allowed_html() ); ?><?php echo esc_html( $wpfs_d[1] ); ?></span><?php echo wp_kses( $wpfs_d[2] ? wpfs_badge( __( 'Pass', 'ignizee-form-builder' ), 'success' ) : wpfs_badge( __( 'Attention', 'ignizee-form-builder' ), 'warning' ), wpfs_allowed_html() ); ?></div>
				<?php endforeach; ?>
			</div>
			<?php if ( ! $wpfs_htaccess ) : ?>
				<p class="wpfs-faint wpfs-mt-sm"><?php esc_html_e( 'The .htaccess guard is created on activation; on Nginx, deny script execution in uploads/wpfs in your server config.', 'ignizee-form-builder' ); ?></p>
			<?php endif; ?>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			$wpfs_attacks = WPFS_Logger::query( array( 'subsystem' => 'spam', 'limit' => 5 ) );
			WPFS_Admin::card_open( array( 'title' => __( 'Live attack stream', 'ignizee-form-builder' ), 'icon' => 'radar' ) );
			if ( $wpfs_attacks ) :
				foreach ( $wpfs_attacks as $wpfs_log ) :
					$wpfs_ctx = wpfs_json_decode( $wpfs_log->context );
					?>
					<div class="wpfsc-attack">
						<div class="wpfs-flex wpfs-flex--between"><span class="wpfs-faint"><?php echo esc_html( mysql2date( 'M j, H:i:s', $wpfs_log->created_at ) . ' UTC' ); ?></span><span class="wpfsc-attack__code"><?php echo esc_html( $wpfs_log->code ); ?></span></div>
						<div class="wpfsc-mono"><?php echo esc_html( 'IP ' . ( ! empty( $wpfs_ctx['ip'] ) ? $wpfs_ctx['ip'] : '—' ) ); ?></div>
						<div class="wpfs-faint"><?php echo esc_html( $wpfs_log->message ); ?></div>
					</div>
				<?php endforeach; ?>
				<a class="wpfs-link-btn wpfs-mt-sm" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-logs', array( 'subsystem' => 'spam' ) ) ); ?>"><?php esc_html_e( 'View full security logs', 'ignizee-form-builder' ); ?><?php echo wp_kses( wpfs_icon( 'arrow_forward' ), wpfs_allowed_html() ); ?></a>
			<?php else : ?>
				<?php WPFS_Admin::empty_state( 'verified_user', __( 'No blocked attempts yet', 'ignizee-form-builder' ) ); ?>
			<?php endif; ?>
			<?php WPFS_Admin::card_close(); ?>
		</aside>
	</div>
	<?php

/* ======================================================================
 * PRIVACY
 * ==================================================================== */
elseif ( 'privacy' === $wpfs_tab ) :
	$wpfs_pv        = $wpfs_s['privacy'];
	$wpfs_next_cron = wp_next_scheduled( 'wpfs_daily_maintenance' );
	$wpfs_consent_n = 0;
	$wpfs_forms     = WPFS_Forms::query();
	foreach ( $wpfs_forms as $wpfs_form ) {
		if ( WPFS_Forms::first_field_of_type( $wpfs_form, 'consent' ) ) {
			$wpfs_consent_n++;
		}
	}
	$wpfs_expiring             = WPFS_Privacy::count_expiring();
	list( $wpfs_orph, $wpfs_obytes ) = WPFS_Privacy::scrub_orphans( true );
	$wpfs_checks               = array(
		array( __( 'IP addresses hashed or not stored', 'ignizee-form-builder' ), 'full' !== $wpfs_pv['ip_mode'] ),
		array( __( 'Retention schedule set', 'ignizee-form-builder' ) . ( $wpfs_pv['retention_days'] ? ' (' . (int) $wpfs_pv['retention_days'] . 'd)' : '' ), (int) $wpfs_pv['retention_days'] > 0 ),
		/* translators: 1: forms with consent, 2: total forms */
		array( sprintf( __( 'Consent field used (%1$d of %2$d forms)', 'ignizee-form-builder' ), $wpfs_consent_n, count( $wpfs_forms ) ), $wpfs_consent_n > 0 ),
		array( __( 'Site served over HTTPS', 'ignizee-form-builder' ), is_ssl() ),
		array( __( 'Privacy policy page linked', 'ignizee-form-builder' ), (int) $wpfs_pv['privacy_page'] > 0 && 'publish' === get_post_status( (int) $wpfs_pv['privacy_page'] ) ),
		array( __( 'WP exporter & eraser connected', 'ignizee-form-builder' ), $wpfs_pv['wp_exporter'] && $wpfs_pv['wp_eraser'] ),
	);
	$wpfs_passed = count( array_filter( wp_list_pluck( $wpfs_checks, 1 ) ) );
	$wpfs_score  = (int) round( $wpfs_passed / count( $wpfs_checks ) * 100 );
	?>
	<div class="wpfs-layout">
		<div class="wpfs-stack">
			<?php $wpfs_open_form(); ?>
			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Data storage & IP anonymization', 'ignizee-form-builder' ),
					'subtitle' => __( 'Control how visitor network identifiers and browser metadata are persisted.', 'ignizee-form-builder' ),
					'icon'     => 'fingerprint',
					'meta'     => '<span class="wpfs-badge wpfs-badge--key">GDPR Art. 25</span>',
				)
			);
			?>
			<p class="wpfsc-label"><?php esc_html_e( 'Submitter IP address handling', 'ignizee-form-builder' ); ?></p>
			<div class="wpfsc-radio-rows">
				<?php
				$wpfs_ip_modes = array(
					'hash' => array( __( 'Hash IP address (HMAC-SHA256, daily salt)', 'ignizee-form-builder' ), __( 'Stores a salted hash that rotates daily — enough for abuse correlation on the same day without keeping the raw address.', 'ignizee-form-builder' ), wpfs_badge( __( 'Recommended', 'ignizee-form-builder' ), 'info' ) ),
					'none' => array( __( 'Do not store IP addresses', 'ignizee-form-builder' ), __( 'Omits the IP from entries, logs and smart tags. Rate limiting still works in memory/transients.', 'ignizee-form-builder' ), '' ),
					'full' => array( __( 'Store full IP address', 'ignizee-form-builder' ), __( 'Keeps raw IPv4/IPv6 strings. Needs a lawful basis and disclosure in your privacy policy.', 'ignizee-form-builder' ), wpfs_badge( __( 'Non-compliant', 'ignizee-form-builder' ), 'danger' ) ),
				);
				foreach ( $wpfs_ip_modes as $wpfs_value => $wpfs_m ) :
					?>
					<label class="wpfsc-radio-row">
						<input type="radio" name="privacy[ip_mode]" value="<?php echo esc_attr( $wpfs_value ); ?>" <?php checked( $wpfs_pv['ip_mode'], $wpfs_value ); ?>>
						<span><strong><?php echo esc_html( $wpfs_m[0] ); ?> <?php echo wp_kses( $wpfs_m[2], wpfs_allowed_html() ); ?></strong><small><?php echo esc_html( $wpfs_m[1] ); ?></small></span>
					</label>
				<?php endforeach; ?>
			</div>
			<div class="wpfs-mt"><?php WPFS_Admin::row( __( 'User agent & browser metadata logging', 'ignizee-form-builder' ), __( 'Store the browser user-agent with entries (used for device analytics).', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'privacy[log_user_agent]', $wpfs_pv['log_user_agent'] ) ); ?></div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Automated data retention', 'ignizee-form-builder' ),
					'subtitle' => __( 'Storage limitation (GDPR Art. 5(1)(e)) enforced by the daily cron task.', 'ignizee-form-builder' ),
					'icon'     => 'auto_delete',
					'meta'     => $wpfs_next_cron ? wpfs_badge( __( 'Cron scheduled', 'ignizee-form-builder' ), 'success', true ) : wpfs_badge( __( 'Cron not scheduled', 'ignizee-form-builder' ), 'warning' ),
				)
			);
			$wpfs_ret_opts = array();
			foreach ( WPFS_Admin_Settings::retention_options() as $wpfs_d ) {
				/* translators: %d: days */
				$wpfs_ret_opts[ $wpfs_d ] = $wpfs_d ? sprintf( __( '%d days', 'ignizee-form-builder' ), $wpfs_d ) : __( 'Never', 'ignizee-form-builder' );
			}
			WPFS_Admin::field( __( 'Auto-purge entries older than', 'ignizee-form-builder' ), str_replace( 'wpfs-segment', 'wpfs-segment wpfs-segment--block', WPFS_Admin::segment( 'privacy[retention_days]', $wpfs_ret_opts, (int) $wpfs_pv['retention_days'] ) ) );
			?>
			<div class="wpfs-hint wpfs-hint--blue wpfs-mt"><?php echo wp_kses( wpfs_icon( 'schedule' ), wpfs_allowed_html() ); ?><span>
				<?php
				if ( $wpfs_next_cron ) {
					/* translators: 1: next run time, 2: hook */
					printf( esc_html__( 'The purge runs with the daily WP-Cron task (%2$s). Next run: %1$s. WP-Cron only fires when the site receives traffic.', 'ignizee-form-builder' ), esc_html( wp_date( get_option( 'date_format' ) . ' H:i', $wpfs_next_cron ) ), '<code>wpfs_daily_maintenance</code>' );
				} else {
					esc_html_e( 'The daily maintenance task is not scheduled; it is re-scheduled automatically on the next page load.', 'ignizee-form-builder' );
				}
				?>
			</span></div>
			<div class="wpfs-mt"><?php WPFS_Admin::row( __( 'Purge uploaded file attachments', 'ignizee-form-builder' ), __( 'Delete files in uploads/wpfs together with their entry.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'privacy[purge_files]', $wpfs_pv['purge_files'] ) ); ?></div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Consent & agreement defaults', 'ignizee-form-builder' ),
					'subtitle' => __( 'Default label used by GDPR Consent fields that have no label of their own.', 'ignizee-form-builder' ),
					'icon'     => 'check_box',
				)
			);
			WPFS_Admin::field( __( 'Consent field label text', 'ignizee-form-builder' ), WPFS_Admin::input( 'privacy[consent_label]', $wpfs_pv['consent_label'] ) );
			$wpfs_pages = wp_dropdown_pages(
				array(
					'name'              => 'privacy[privacy_page]',
					'id'                => 'wpfs-privacy-page',
					'class'             => 'wpfs-input',
					'selected'          => (int) $wpfs_pv['privacy_page'],
					'show_option_none'  => esc_html__( '— Select a page —', 'ignizee-form-builder' ),
					'option_none_value' => '0',
					'post_status'       => array( 'publish', 'draft', 'private' ),
					'echo'              => 0,
				)
			);
			echo '<div class="wpfs-mt">';
			WPFS_Admin::field( __( 'Privacy policy page', 'ignizee-form-builder' ), $wpfs_pages ? $wpfs_pages : '<p class="wpfs-faint">' . esc_html__( 'No pages found.', 'ignizee-form-builder' ) . '</p>', __( 'Linked from consent fields.', 'ignizee-form-builder' ) );
			echo '</div>';
			WPFS_Admin::card_close();
			?>

			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Core WordPress privacy tools integration', 'ignizee-form-builder' ),
					'subtitle' => __( 'Hooks into Tools → Export / Erase Personal Data.', 'ignizee-form-builder' ),
					'icon'     => 'sync_lock',
					'meta'     => '<span class="wpfs-badge wpfs-badge--neutral">WP ' . esc_html( get_bloginfo( 'version' ) ) . '</span>',
				)
			);
			WPFS_Admin::row( __( 'Integrate with “Erase Personal Data”', 'ignizee-form-builder' ), __( 'Registers an eraser via <code>wp_privacy_personal_data_erasers</code> that deletes entries matching the requester’s email.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'privacy[wp_eraser]', $wpfs_pv['wp_eraser'] ) );
			WPFS_Admin::row( __( 'Integrate with “Export Personal Data”', 'ignizee-form-builder' ), __( 'Registers an exporter via <code>wp_privacy_personal_data_exporters</code> that adds matching entries to the export ZIP.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'privacy[wp_exporter]', $wpfs_pv['wp_exporter'] ) );
			WPFS_Admin::row( __( 'Delete all data on uninstall', 'ignizee-form-builder' ), __( 'When FormForge is deleted from the Plugins screen, permanently remove its forms, entries, logs, settings, capabilities and uploaded files. Leave off to keep your data.', 'ignizee-form-builder' ), WPFS_Admin::toggle( 'privacy[delete_on_uninstall]', ! empty( $wpfs_pv['delete_on_uninstall'] ) ) );
			WPFS_Admin::card_close();
			?>
			</form>
		</div>

		<aside class="wpfs-stack">
			<?php WPFS_Admin::card_open( array( 'title' => __( 'Compliance health', 'ignizee-form-builder' ), 'icon' => 'health_and_safety', 'meta' => '<span class="wpfs-badge wpfs-badge--neutral">' . esc_html( $wpfs_score . '%' ) . '</span>' ) ); ?>
			<div class="wpfsc-tint-box wpfs-flex">
				<div class="wpfs-ring" style="--p:<?php echo esc_attr( $wpfs_score ); ?>"><span><?php echo esc_html( $wpfs_passed . '/' . count( $wpfs_checks ) ); ?></span></div>
				<div><strong><?php echo $wpfs_passed === count( $wpfs_checks ) ? esc_html__( 'All checks passing', 'ignizee-form-builder' ) : esc_html__( 'Some checks need attention', 'ignizee-form-builder' ); ?></strong><div class="wpfs-faint"><?php esc_html_e( 'Computed from your current settings and forms. Not legal advice.', 'ignizee-form-builder' ); ?></div></div>
			</div>
			<div class="wpfs-check-list wpfs-mt">
				<?php foreach ( $wpfs_checks as $wpfs_c ) : ?>
					<div><span><?php echo esc_html( $wpfs_c[0] ); ?></span><?php echo wp_kses( wpfs_icon( $wpfs_c[1] ? 'check_circle' : 'error', $wpfs_c[1] ? 'wpfs-success-text' : 'wpfs-warning-text' ), wpfs_allowed_html() ); ?></div>
				<?php endforeach; ?>
			</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php WPFS_Admin::card_open( array( 'title' => __( 'Manual data sanitation', 'ignizee-form-builder' ), 'icon' => 'cleaning_services', 'subtitle' => __( 'Run now instead of waiting for the scheduled task.', 'ignizee-form-builder' ) ) ); ?>
			<div class="wpfs-stack wpfs-stack--sm">
				<?php
				if ( (int) $wpfs_pv['retention_days'] > 0 ) {
					/* translators: 1: days, 2: count */
					$wpfs_purge_sub = sprintf( _n( '%2$d entry older than %1$d days', '%2$d entries older than %1$d days', $wpfs_expiring, 'ignizee-form-builder' ), (int) $wpfs_pv['retention_days'], $wpfs_expiring );
				} else {
					$wpfs_purge_sub = __( 'Set a retention period first', 'ignizee-form-builder' );
				}
				echo wp_kses( $wpfs_mini_form( 'settings_privacy_purge', '<button type="submit" class="wpfsc-op"' . ( $wpfs_expiring ? ' data-confirm="' . esc_attr__( 'Permanently delete these entries now?', 'ignizee-form-builder' ) . '"' : ' disabled' ) . '>' . wpfs_icon( 'delete_sweep' ) . '<span>' . esc_html__( 'Purge expired entries now', 'ignizee-form-builder' ) . '<small>' . esc_html( $wpfs_purge_sub ) . '</small></span>' . wpfs_icon( 'play_arrow' ) . '</button>' ), wpfs_allowed_html() );
				/* translators: 1: files, 2: size */
				$wpfs_scrub_sub = $wpfs_orph ? sprintf( __( '%1$d unreferenced files (%2$s), older than 24h', 'ignizee-form-builder' ), $wpfs_orph, size_format( $wpfs_obytes ) ) : __( 'No orphaned uploads found', 'ignizee-form-builder' );
				echo wp_kses( $wpfs_mini_form( 'settings_privacy_scrub', '<button type="submit" class="wpfsc-op"' . ( $wpfs_orph ? ' data-confirm="' . esc_attr__( 'Delete orphaned upload files?', 'ignizee-form-builder' ) . '"' : ' disabled' ) . '>' . wpfs_icon( 'folder_delete' ) . '<span>' . esc_html__( 'Scrub orphaned uploads', 'ignizee-form-builder' ) . '<small>' . esc_html( $wpfs_scrub_sub ) . '</small></span>' . wpfs_icon( 'play_arrow' ) . '</button>' ), wpfs_allowed_html() );
				?>
			</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			$wpfs_requests = WPFS_Privacy::recent_requests( 5 );
			$wpfs_statuses = array(
				'request-pending'   => array( __( 'Pending', 'ignizee-form-builder' ), 'warning' ),
				'request-confirmed' => array( __( 'Confirmed', 'ignizee-form-builder' ), 'info' ),
				'request-failed'    => array( __( 'Failed', 'ignizee-form-builder' ), 'danger' ),
				'request-completed' => array( __( 'Completed', 'ignizee-form-builder' ), 'success' ),
			);
			WPFS_Admin::card_open( array( 'title' => __( 'Recent compliance requests', 'ignizee-form-builder' ), 'icon' => 'assignment' ) );
			if ( $wpfs_requests ) :
				foreach ( $wpfs_requests as $wpfs_req ) :
					$wpfs_is_erase = 'remove_personal_data' === $wpfs_req->post_name;
					$wpfs_st       = isset( $wpfs_statuses[ $wpfs_req->post_status ] ) ? $wpfs_statuses[ $wpfs_req->post_status ] : array( $wpfs_req->post_status, 'neutral' );
					?>
					<div class="wpfsc-request">
						<div class="wpfs-flex wpfs-flex--between">
							<span class="wpfs-flex"><?php echo wp_kses( wpfs_badge( $wpfs_is_erase ? __( 'Erasure', 'ignizee-form-builder' ) : __( 'Export', 'ignizee-form-builder' ), $wpfs_is_erase ? 'danger' : 'info' ), wpfs_allowed_html() ); ?><span class="wpfs-faint">#<?php echo (int) $wpfs_req->ID; ?></span></span>
							<span class="wpfs-faint"><?php echo esc_html( wpfs_time_ago( $wpfs_req->post_date_gmt ) ); ?></span>
						</div>
						<div class="wpfs-flex wpfs-flex--between wpfs-mt-sm"><span class="wpfsc-ellipsis"><?php echo esc_html( $wpfs_req->post_title ); ?></span><?php echo wp_kses( wpfs_badge( $wpfs_st[0], $wpfs_st[1] ), wpfs_allowed_html() ); ?></div>
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<p class="wpfs-faint"><?php esc_html_e( 'No personal data requests have been created on this site.', 'ignizee-form-builder' ); ?></p>
			<?php endif; ?>
			<div class="wpfs-flex wpfs-flex--wrap wpfs-mt">
				<a class="wpfs-btn wpfs-btn--outline wpfs-btn--sm" href="<?php echo esc_url( admin_url( 'export-personal-data.php' ) ); ?>"><?php echo wp_kses( wpfs_icon( 'download' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Export Personal Data', 'ignizee-form-builder' ); ?></a>
				<a class="wpfs-btn wpfs-btn--outline wpfs-btn--sm" href="<?php echo esc_url( admin_url( 'erase-personal-data.php' ) ); ?>"><?php echo wp_kses( wpfs_icon( 'person_remove' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Erase Personal Data', 'ignizee-form-builder' ); ?></a>
			</div>
			<?php WPFS_Admin::card_close(); ?>
		</aside>
	</div>
	<?php

/* ======================================================================
 * ACCESS
 * ==================================================================== */
else :
	$wpfs_caps      = WPFS_Roles::caps();
	$wpfs_roles     = WPFS_Roles::roles();
	$wpfs_all_roles = array();
	foreach ( wp_roles()->roles as $wpfs_slug => $wpfs_r ) {
		$wpfs_all_roles[ $wpfs_slug ] = translate_user_role( $wpfs_r['name'] );
	}
	$wpfs_overrides = (array) wpfs_setting( 'access.form_overrides', array() );
	$wpfs_forms     = WPFS_Forms::query();
	$wpfs_titles_by = array();
	foreach ( $wpfs_forms as $wpfs_form ) {
		$wpfs_titles_by[ $wpfs_form->id ] = $wpfs_form->title;
	}
	$wpfs_users = count_users();
	$wpfs_who   = function ( $wpfs_cap ) use ( $wpfs_all_roles ) {
		$wpfs_out = array();
		foreach ( $wpfs_all_roles as $wpfs_slug => $wpfs_name ) {
			$wpfs_role = get_role( $wpfs_slug );
			if ( $wpfs_role && $wpfs_role->has_cap( $wpfs_cap ) ) {
				$wpfs_out[] = $wpfs_name;
			}
		}
		return $wpfs_out;
	};
	?>
	<div class="wpfs-layout">
		<div class="wpfs-stack">
			<?php $wpfs_open_form(); ?>
			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'WordPress core & FormForge capabilities', 'ignizee-form-builder' ),
					'subtitle' => __( 'Evaluated with current_user_can() on every admin screen, AJAX and REST request.', 'ignizee-form-builder' ),
					'icon'     => 'key',
					'class'    => 'wpfs-card--flush',
					'meta'     => '<span class="wpfs-badge wpfs-badge--neutral">' . esc_html( sprintf( /* translators: %d: roles */ __( '%d roles', 'ignizee-form-builder' ), count( $wpfs_roles ) ) ) . '</span><span class="wpfs-badge wpfs-badge--dark">' . esc_html( sprintf( /* translators: %d: caps */ __( '%d caps managed', 'ignizee-form-builder' ), count( $wpfs_caps ) ) ) . '</span>',
				)
			);
			?>
			<div class="wpfs-table-wrap wpfs-mt">
				<table class="wpfs-table wpfs-matrix">
					<thead><tr><th><?php esc_html_e( 'Capability', 'ignizee-form-builder' ); ?></th>
						<?php foreach ( $wpfs_roles as $wpfs_name ) : ?>
							<th><?php echo esc_html( $wpfs_name ); ?></th>
						<?php endforeach; ?>
					</tr></thead>
					<tbody>
					<?php foreach ( $wpfs_caps as $wpfs_cap => $wpfs_meta ) : ?>
						<tr>
							<td>
								<strong><?php echo esc_html( $wpfs_meta[0] ); ?></strong>
								<?php if ( $wpfs_meta[1] ) : ?>
									<?php echo wp_kses( wpfs_badge( $wpfs_meta[1], 'CRITICAL' === $wpfs_meta[1] ? 'danger' : 'info' ), wpfs_allowed_html() ); ?>
								<?php endif; ?>
								<div class="wpfs-table__sub wpfsc-mono"><?php echo esc_html( $wpfs_cap ); ?></div>
							</td>
							<?php
							foreach ( $wpfs_roles as $wpfs_slug => $wpfs_name ) :
								$wpfs_role = get_role( $wpfs_slug );
								$wpfs_is_a = 'administrator' === $wpfs_slug;
								?>
								<td><input type="checkbox" name="<?php echo esc_attr( 'caps[' . $wpfs_slug . '][' . $wpfs_cap . ']' ); ?>" value="1" <?php checked( $wpfs_is_a || ( $wpfs_role && $wpfs_role->has_cap( $wpfs_cap ) ) ); ?> <?php disabled( $wpfs_is_a ); ?> aria-label="<?php echo esc_attr( $wpfs_name . ': ' . $wpfs_meta[0] ); ?>"></td>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
			<div class="wpfs-table-foot"><span class="wpfs-flex"><?php echo wp_kses( wpfs_icon( 'info' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Administrators always keep every capability. Subscriber-level roles are not shown.', 'ignizee-form-builder' ); ?></span><button type="submit" class="wpfs-btn wpfs-btn--sm"><?php esc_html_e( 'Save role permissions', 'ignizee-form-builder' ); ?></button></div>
			<?php WPFS_Admin::card_close(); ?>
			</form>

			<?php
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Form-level granular overrides', 'ignizee-form-builder' ),
					'subtitle' => __( 'Restrict a sensitive form so only users with a specific role (plus administrators) can edit it or read its entries.', 'ignizee-form-builder' ),
					'icon'     => 'lock_person',
				)
			);
			?>
			<div class="wpfsc-tint-box wpfs-flex wpfs-flex--between">
				<span class="wpfs-flex"><i class="wpfs-dot"></i>
					<?php
					/* translators: %d: count */
					echo esc_html( sprintf( _n( '%d form currently enforcing strict isolation', '%d forms currently enforcing strict isolation', count( $wpfs_overrides ), 'ignizee-form-builder' ), count( $wpfs_overrides ) ) );
					?>
				</span>
			</div>
			<?php
			foreach ( $wpfs_overrides as $wpfs_ofid => $wpfs_orole ) :
				$wpfs_exists = isset( $wpfs_titles_by[ $wpfs_ofid ] );
				?>
				<div class="wpfsc-override">
					<span class="wpfsc-override__icon"><?php echo wp_kses( wpfs_icon( 'lock' ), wpfs_allowed_html() ); ?></span>
					<div class="wpfsc-override__main">
						<strong><?php echo esc_html( $wpfs_exists ? $wpfs_titles_by[ $wpfs_ofid ] : __( '(deleted form)', 'ignizee-form-builder' ) ); ?></strong>
						<span class="wpfs-faint"><?php echo esc_html( sprintf( /* translators: %d: form id */ __( 'Form ID #%d', 'ignizee-form-builder' ), $wpfs_ofid ) ); ?></span>
					</div>
					<span class="wpfs-badge wpfs-badge--dark"><?php echo esc_html( sprintf( /* translators: %s: role */ __( '%s role only', 'ignizee-form-builder' ), isset( $wpfs_all_roles[ $wpfs_orole ] ) ? $wpfs_all_roles[ $wpfs_orole ] : $wpfs_orole ) ); ?></span>
					<?php echo wp_kses( $wpfs_mini_form( 'settings_remove_override', '<button type="submit" class="wpfs-btn wpfs-btn--icon" title="' . esc_attr__( 'Remove override', 'ignizee-form-builder' ) . '" data-confirm="' . esc_attr__( 'Remove this form restriction?', 'ignizee-form-builder' ) . '">' . wpfs_icon( 'delete' ) . '</button>', array( 'form_id' => $wpfs_ofid ) ), wpfs_allowed_html() ); ?>
				</div>
			<?php endforeach; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpfsc-override-add">
				<?php WPFS_Admin::form_fields( 'settings_add_override' ); ?>
				<?php
				$wpfs_form_opts = array( '' => __( '— Select a form —', 'ignizee-form-builder' ) );
				foreach ( $wpfs_forms as $wpfs_form ) {
					$wpfs_form_opts[ $wpfs_form->id ] = $wpfs_form->title . ' (#' . $wpfs_form->id . ')';
				}
				$wpfs_role_opts = array_diff_key( $wpfs_all_roles, array( 'administrator' => 1 ) );
				WPFS_Admin::field( __( 'Restrict a form', 'ignizee-form-builder' ), WPFS_Admin::select( 'form_id', $wpfs_form_opts, '', 'required' ) );
				WPFS_Admin::field( __( 'To role', 'ignizee-form-builder' ), WPFS_Admin::select( 'role', $wpfs_role_opts, 'editor' ) );
				?>
				<button type="submit" class="wpfs-btn wpfs-btn--blue"<?php disabled( empty( $wpfs_forms ) ); ?>><?php echo wp_kses( wpfs_icon( 'add' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Restrict', 'ignizee-form-builder' ); ?></button>
			</form>
			<p class="wpfs-faint wpfs-mt-sm"><?php esc_html_e( 'Users with manage_options always bypass form-level overrides. The role still needs the matching capability above.', 'ignizee-form-builder' ); ?></p>
			<?php WPFS_Admin::card_close(); ?>
		</div>

		<aside class="wpfs-stack">
			<?php WPFS_Admin::card_open( array( 'title' => __( 'Active users breakdown', 'ignizee-form-builder' ), 'icon' => 'group', 'meta' => '<span class="wpfs-badge wpfs-badge--neutral">' . esc_html( sprintf( /* translators: %d: users */ __( '%d total', 'ignizee-form-builder' ), $wpfs_users['total_users'] ) ) . '</span>' ) ); ?>
			<div class="wpfs-stack wpfs-stack--sm">
				<?php
				$wpfs_shown = 0;
				foreach ( $wpfs_users['avail_roles'] as $wpfs_slug => $wpfs_n ) :
					if ( ! $wpfs_n || 'none' === $wpfs_slug ) {
						continue;
					}
					$wpfs_shown++;
					$wpfs_granted = array();
					$wpfs_role    = get_role( $wpfs_slug );
					foreach ( $wpfs_caps as $wpfs_cap => $wpfs_meta ) {
						if ( $wpfs_role && $wpfs_role->has_cap( $wpfs_cap ) ) {
							$wpfs_granted[] = $wpfs_cap;
						}
					}
					?>
					<div class="wpfsc-user-row">
						<div><strong><?php echo esc_html( isset( $wpfs_all_roles[ $wpfs_slug ] ) ? $wpfs_all_roles[ $wpfs_slug ] : $wpfs_slug ); ?></strong>
							<span class="wpfs-faint">
								<?php
								/* translators: 1: granted, 2: total */
								echo esc_html( sprintf( __( '%1$d of %2$d plugin capabilities', 'ignizee-form-builder' ), count( $wpfs_granted ), count( $wpfs_caps ) ) );
								?>
							</span>
						</div>
						<span class="wpfs-badge wpfs-badge--neutral"><?php echo esc_html( sprintf( /* translators: %d: users */ _n( '%d user', '%d users', $wpfs_n, 'ignizee-form-builder' ), $wpfs_n ) ); ?></span>
					</div>
				<?php endforeach; ?>
				<?php if ( ! $wpfs_shown ) : ?>
					<p class="wpfs-faint"><?php esc_html_e( 'No users found.', 'ignizee-form-builder' ); ?></p>
				<?php endif; ?>
				<a class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm wpfs-btn--block" href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>"><?php echo wp_kses( wpfs_icon( 'manage_search' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Inspect users in WP Users panel', 'ignizee-form-builder' ); ?></a>
			</div>
			<?php WPFS_Admin::card_close(); ?>

			<?php
			$wpfs_exporters = $wpfs_who( 'wpfs_export_entries' );
			$wpfs_payers    = $wpfs_who( 'wpfs_manage_payments' );
			$wpfs_admins    = $wpfs_who( 'wpfs_manage_settings' );
			$wpfs_least     = 1 === count( $wpfs_exporters ) && 1 === count( $wpfs_payers );
			?>
			<section class="wpfs-card wpfs-card--dark">
				<div class="wpfs-card__body">
					<div class="wpfs-label-sm wpfs-flex wpfsc-on-dark"><?php echo wp_kses( wpfs_icon( 'policy' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Policy advisory', 'ignizee-form-builder' ); ?></div>
					<h3 class="wpfsc-advisory-title"><?php echo $wpfs_least ? esc_html__( 'Least privilege in effect for PII & payments', 'ignizee-form-builder' ) : esc_html__( 'Review sensitive capability grants', 'ignizee-form-builder' ); ?></h3>
					<ul class="wpfsc-facts">
						<?php /* translators: %s: role list */ ?>
						<li><?php echo esc_html( sprintf( __( 'Can export entries (PII): %s', 'ignizee-form-builder' ), implode( ', ', $wpfs_exporters ) ? implode( ', ', $wpfs_exporters ) : '—' ) ); ?></li>
						<?php /* translators: %s: role list */ ?>
						<li><?php echo esc_html( sprintf( __( 'Can manage payment keys: %s', 'ignizee-form-builder' ), implode( ', ', $wpfs_payers ) ? implode( ', ', $wpfs_payers ) : '—' ) ); ?></li>
						<?php /* translators: %s: role list */ ?>
						<li><?php echo esc_html( sprintf( __( 'Can change plugin settings: %s', 'ignizee-form-builder' ), implode( ', ', $wpfs_admins ) ? implode( ', ', $wpfs_admins ) : '—' ) ); ?></li>
						<?php /* translators: %d: overrides */ ?>
						<li><?php echo esc_html( sprintf( _n( '%d form has a role restriction.', '%d forms have role restrictions.', count( $wpfs_overrides ), 'ignizee-form-builder' ), count( $wpfs_overrides ) ) ); ?></li>
					</ul>
				</div>
			</section>

			<?php
			$wpfs_audit = WPFS_Logger::query( array( 'subsystem' => 'access', 'limit' => 6 ) );
			WPFS_Admin::card_open( array( 'title' => __( 'Capability audit log', 'ignizee-form-builder' ), 'icon' => 'history' ) );
			if ( $wpfs_audit ) :
				?>
				<div class="wpfs-feed">
					<?php
					foreach ( $wpfs_audit as $wpfs_log ) :
						$wpfs_ctx = wpfs_json_decode( $wpfs_log->context );
						?>
						<div class="wpfs-feed__item">
							<i class="wpfs-dot <?php echo 'warning' === $wpfs_log->level ? 'wpfs-warning-text' : ''; ?>"></i>
							<div class="wpfs-feed__main"><?php echo esc_html( $wpfs_log->message ); ?>
								<div class="wpfs-feed__meta"><?php echo esc_html( wpfs_time_ago( $wpfs_log->created_at ) . ( ! empty( $wpfs_ctx['ip'] ) ? ' · IP ' . $wpfs_ctx['ip'] : '' ) ); ?></div>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
				<a class="wpfs-link-btn wpfs-mt-sm" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-logs', array( 'subsystem' => 'access' ) ) ); ?>"><?php esc_html_e( 'View complete security log history', 'ignizee-form-builder' ); ?><?php echo wp_kses( wpfs_icon( 'arrow_forward' ), wpfs_allowed_html() ); ?></a>
			<?php else : ?>
				<p class="wpfs-faint"><?php esc_html_e( 'No capability changes have been recorded yet.', 'ignizee-form-builder' ); ?></p>
			<?php endif; ?>
			<?php WPFS_Admin::card_close(); ?>
		</aside>
	</div>
	<?php
endif;
