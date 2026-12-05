<?php
/**
 * System Diagnostics & Error Logs.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpfs_f        = WPFS_Admin_Logs::request_filters();
$wpfs_paged    = max( 1, absint( wpfs_get_param( 'paged', 1 ) ) );
$wpfs_per      = WPFS_Admin_Logs::PER_PAGE;
list( $wpfs_rows, $wpfs_total ) = WPFS_Admin_Logs::fetch( $wpfs_f, $wpfs_per, ( $wpfs_paged - 1 ) * $wpfs_per );
$wpfs_can_cfg  = current_user_can( 'wpfs_manage_settings' );
$wpfs_env      = WPFS_Admin_Help::environment();
$wpfs_forms    = WPFS_Forms::query( array( 'status' => 'all' ) );
$wpfs_titles   = array();
foreach ( $wpfs_forms as $wpfs_form ) {
	$wpfs_titles[ $wpfs_form->id ] = $wpfs_form->title;
}
$wpfs_subs     = WPFS_Admin_Logs::subsystems();
$wpfs_filtered = array_filter( array( $wpfs_f['level'], $wpfs_f['subsystem'], $wpfs_f['form_id'], 'all' !== $wpfs_f['horizon'] ? $wpfs_f['horizon'] : '', $wpfs_f['s'] ) );

/* KPIs */
$wpfs_d1       = WPFS_Admin_Logs::since( DAY_IN_SECONDS );
$wpfs_crit_24  = WPFS_Logger::count( array( 'level' => 'critical', 'since' => $wpfs_d1 ) );
$wpfs_crit_prv = max( 0, WPFS_Logger::count( array( 'level' => 'critical', 'since' => WPFS_Admin_Logs::since( 2 * DAY_IN_SECONDS ) ) ) - $wpfs_crit_24 );
$wpfs_warn_24  = WPFS_Logger::count( array( 'level' => 'warning', 'since' => $wpfs_d1 ) );
$wpfs_spam_24  = WPFS_Logger::count( array( 'level' => 'warning', 'subsystem' => 'spam', 'since' => $wpfs_d1 ) );
list( $wpfs_mail_ok, $wpfs_mail_bad, $wpfs_mail_ratio ) = WPFS_Logger::success_ratio( 'email', 30 );
$wpfs_latest_crit = WPFS_Logger::query( array( 'level' => 'critical', 'since' => $wpfs_d1, 'limit' => 1 ) );

$wpfs_delta = $wpfs_crit_24 - $wpfs_crit_prv;
if ( 0 === $wpfs_delta ) {
	$wpfs_delta_html = '<span class="wpfs-delta wpfs-delta--flat">' . esc_html__( '= yesterday', 'ignizee-form-builder' ) . '</span>';
} else {
	/* translators: %s: signed number */
	$wpfs_delta_html = '<span class="wpfs-delta ' . ( $wpfs_delta > 0 ? 'wpfs-delta--down' : 'wpfs-delta--up' ) . '">' . esc_html( sprintf( __( '%s vs prior 24h', 'ignizee-form-builder' ), ( $wpfs_delta > 0 ? '+' : '' ) . $wpfs_delta ) ) . '</span>';
}

$wpfs_export_url = WPFS_Admin::action_url( 'logs_export', array_filter( array( 'level' => $wpfs_f['level'], 'subsystem' => $wpfs_f['subsystem'], 'form_id' => $wpfs_f['form_id'], 'horizon' => $wpfs_f['horizon'], 's' => $wpfs_f['s'] ) ) );
ob_start();
?>
<label class="wpfs-btn wpfs-btn--outline wpfsc-autorefresh" title="<?php esc_attr_e( 'Reload this page every 10 seconds', 'ignizee-form-builder' ); ?>">
	<span class="wpfs-switch wpfs-switch--blue"><input type="checkbox" data-autorefresh="10"><span></span></span><?php esc_html_e( 'Auto-refresh (10s)', 'ignizee-form-builder' ); ?>
</label>
<a class="wpfs-btn wpfs-btn--outline" href="<?php echo esc_url( $wpfs_export_url ); ?>"><?php echo wp_kses( wpfs_icon( 'download' ), wpfs_allowed_html() ); ?><?php echo $wpfs_filtered ? esc_html__( 'Download filtered CSV', 'ignizee-form-builder' ) : esc_html__( 'Download CSV', 'ignizee-form-builder' ); ?></a>
<?php if ( $wpfs_can_cfg ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpfsc-inline-form">
		<?php WPFS_Admin::form_fields( 'logs_clear' ); ?>
		<button type="submit" class="wpfs-btn wpfs-btn--danger" data-confirm="<?php esc_attr_e( 'Delete ALL log records? This cannot be undone.', 'ignizee-form-builder' ); ?>"<?php disabled( 0 === WPFS_Logger::count() ); ?>><?php echo wp_kses( wpfs_icon( 'delete_sweep' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Clear buffer', 'ignizee-form-builder' ); ?></button>
	</form>
<?php endif; ?>
<?php
$wpfs_head_actions = ob_get_clean();

WPFS_Admin::page_head(
	array(
		'title'    => __( 'System Diagnostics & Error Logs', 'ignizee-form-builder' ),
		'subtitle' => __( 'Execution telemetry for SMTP delivery, payments, spam gates and access changes — with request payloads.', 'ignizee-form-builder' ),
		'crumbs'   => array(
			'FormForge'                                   => wpfs_admin_url( 'wpfs-forms' ),
			__( 'System Activity & Error Logs', 'ignizee-form-builder' ) => '',
		),
		'actions'  => $wpfs_head_actions,
	)
);

$wpfs_bytes   = WPFS_Logger::storage_bytes();
$wpfs_all_n   = WPFS_Logger::count();
$wpfs_verbose = (bool) wpfs_setting( 'logs.verbose', false );
$wpfs_ret     = (int) wpfs_setting( 'logs.retention_days', 30 );
?>
<section class="wpfs-card wpfsc-engine wpfs-mb">
	<div class="wpfs-card__body wpfs-flex wpfs-flex--between wpfs-flex--wrap">
		<div class="wpfs-flex">
			<span class="wpfsc-engine__icon"><?php echo wp_kses( wpfs_icon( 'database' ), wpfs_allowed_html() ); ?></span>
			<div>
				<strong class="wpfsc-engine__title">
					<?php echo $wpfs_verbose ? esc_html__( 'Logging engine: verbose mode', 'ignizee-form-builder' ) : esc_html__( 'Logging engine: standard mode', 'ignizee-form-builder' ); ?>
					<?php echo wp_kses( $wpfs_verbose ? wpfs_badge( __( 'Info & success kept', 'ignizee-form-builder' ), 'warning' ) : wpfs_badge( __( 'Production safe', 'ignizee-form-builder' ), 'success' ), wpfs_allowed_html() ); ?>
				</strong>
				<div class="wpfs-faint">
					<?php
					$wpfs_ret_txt = $wpfs_ret > 0
						/* translators: %d: days */
						? sprintf( __( 'Records auto-purge after %d days.', 'ignizee-form-builder' ), $wpfs_ret )
						: __( 'Records are kept until cleared (no retention set).', 'ignizee-form-builder' );
					/* translators: 1: retention sentence, 2: size, 3: rows */
					echo esc_html( sprintf( __( '%1$s Table storage: %2$s across %3$s records.', 'ignizee-form-builder' ), $wpfs_ret_txt, $wpfs_bytes ? size_format( $wpfs_bytes, 1 ) : '—', number_format_i18n( $wpfs_all_n ) ) );
					?>
				</div>
			</div>
		</div>
		<?php if ( $wpfs_can_cfg ) : ?>
			<a class="wpfs-link-btn" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-settings', array( 'tab' => 'general' ) ) . '#logs' ); ?>"><?php echo wp_kses( wpfs_icon( 'settings' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Logging settings', 'ignizee-form-builder' ); ?></a>
		<?php endif; ?>
	</div>
</section>

<div class="wpfs-grid wpfs-grid--4 wpfs-mb">
	<?php
	WPFS_Admin::stat(
		array(
			'label' => __( 'Critical failures (24h)', 'ignizee-form-builder' ),
			'value' => number_format_i18n( $wpfs_crit_24 ),
			'icon'  => 'error',
			'tone'  => $wpfs_crit_24 ? 'red' : 'slate',
			'delta' => $wpfs_delta_html,
			'foot'  => $wpfs_latest_crit ? esc_html( wp_trim_words( $wpfs_latest_crit[0]->message, 8 ) ) : esc_html__( 'No critical events', 'ignizee-form-builder' ),
		)
	);
	WPFS_Admin::stat(
		array(
			'label' => __( 'Warnings (24h)', 'ignizee-form-builder' ),
			'value' => number_format_i18n( $wpfs_warn_24 ),
			'icon'  => 'warning',
			'tone'  => 'orange',
			/* translators: %s: count */
			'foot'  => esc_html( sprintf( __( '%s from spam & bot defences', 'ignizee-form-builder' ), number_format_i18n( $wpfs_spam_24 ) ) ),
		)
	);
	WPFS_Admin::stat(
		array(
			'label'    => __( 'Email delivery (30d)', 'ignizee-form-builder' ),
			'value'    => null === $wpfs_mail_ratio ? '—' : number_format_i18n( $wpfs_mail_ratio, 1 ) . '%',
			'suffix'   => null === $wpfs_mail_ratio ? '' : $wpfs_mail_ok . ' / ' . ( $wpfs_mail_ok + $wpfs_mail_bad ),
			'icon'     => 'mark_email_read',
			'tone'     => 'blue',
			'progress' => $wpfs_mail_ratio,
			/* translators: %s: transport */
			'foot'     => esc_html( sprintf( __( 'Transport: %s', 'ignizee-form-builder' ), 'smtp' === wpfs_setting( 'email.transport' ) ? 'SMTP' : 'wp_mail()' ) ),
		)
	);
	?>
</div>

<div class="wpfs-layout">
	<div class="wpfs-stack">
		<section class="wpfs-card">
			<form method="get" class="wpfs-card__body wpfsc-filters">
				<input type="hidden" name="page" value="wpfs-logs">
<?php echo wpfs_view_nonce_field(); // phpcs:ignore WordPress.Security.EscapeOutput -- core nonce field markup. ?>
				<?php
				$wpfs_lvl_opts = array( '' => __( 'All levels', 'ignizee-form-builder' ) );
				foreach ( WPFS_Logger::LEVELS as $wpfs_lv ) {
					$wpfs_lvl_opts[ $wpfs_lv ] = ucfirst( $wpfs_lv );
				}
				$wpfs_sub_opts  = array( '' => __( 'All subsystems', 'ignizee-form-builder' ) ) + $wpfs_subs;
				$wpfs_form_opts = array( '0' => __( 'All forms', 'ignizee-form-builder' ) );
				foreach ( $wpfs_titles as $wpfs_id => $wpfs_title ) {
					$wpfs_form_opts[ $wpfs_id ] = $wpfs_title . ' (#' . $wpfs_id . ')';
				}
				$wpfs_hz_opts = array();
				foreach ( WPFS_Admin_Logs::horizons() as $wpfs_k => $wpfs_h ) {
					$wpfs_hz_opts[ $wpfs_k ] = $wpfs_h[0];
				}
				WPFS_Admin::field( __( 'Log level', 'ignizee-form-builder' ), WPFS_Admin::select( 'level', $wpfs_lvl_opts, $wpfs_f['level'], 'data-autosubmit' ) );
				WPFS_Admin::field( __( 'Subsystem', 'ignizee-form-builder' ), WPFS_Admin::select( 'subsystem', $wpfs_sub_opts, $wpfs_f['subsystem'], 'data-autosubmit' ) );
				WPFS_Admin::field( __( 'Target form', 'ignizee-form-builder' ), WPFS_Admin::select( 'form_id', $wpfs_form_opts, $wpfs_f['form_id'], 'data-autosubmit' ) );
				WPFS_Admin::field( __( 'Time horizon', 'ignizee-form-builder' ), WPFS_Admin::select( 'horizon', $wpfs_hz_opts, $wpfs_f['horizon'], 'data-autosubmit' ) );
				?>
				<div class="wpfsc-filters__search">
					<label class="wpfs-search"><?php echo wp_kses( wpfs_icon( 'search' ), wpfs_allowed_html() ); ?><input class="wpfs-input" type="search" name="s" value="<?php echo esc_attr( $wpfs_f['s'] ); ?>" placeholder="<?php esc_attr_e( 'Filter by code (MAIL-401), message, payload keys, or #trace id', 'ignizee-form-builder' ); ?>"></label>
					<button type="submit" class="wpfs-btn wpfs-btn--secondary"><?php esc_html_e( 'Apply', 'ignizee-form-builder' ); ?></button>
					<?php if ( $wpfs_filtered ) : ?>
						<a class="wpfs-link-btn" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-logs' ) ); ?>"><?php esc_html_e( 'Reset', 'ignizee-form-builder' ); ?></a>
					<?php endif; ?>
				</div>
			</form>
		</section>

		<section class="wpfs-card wpfs-card--flush">
			<div class="wpfs-card__body">
				<?php if ( ! $wpfs_rows ) : ?>
					<?php WPFS_Admin::empty_state( 'task_alt', $wpfs_filtered ? __( 'No log records match these filters', 'ignizee-form-builder' ) : __( 'The log buffer is empty', 'ignizee-form-builder' ), $wpfs_filtered ? __( 'Try widening the time horizon or clearing the search.', 'ignizee-form-builder' ) : __( 'Integration dispatches, email deliveries, spam blocks and errors will appear here.', 'ignizee-form-builder' ) ); ?>
				<?php else : ?>
					<div class="wpfs-table-wrap">
						<table class="wpfs-table wpfsc-logs">
							<thead><tr>
								<th><?php esc_html_e( 'Time (UTC)', 'ignizee-form-builder' ); ?></th>
								<th><?php esc_html_e( 'Level', 'ignizee-form-builder' ); ?></th>
								<th><?php esc_html_e( 'Code', 'ignizee-form-builder' ); ?></th>
								<th><?php esc_html_e( 'Subsystem', 'ignizee-form-builder' ); ?></th>
								<th><?php esc_html_e( 'Message & context', 'ignizee-form-builder' ); ?></th>
								<th class="wpfs-right"><?php esc_html_e( 'Details', 'ignizee-form-builder' ); ?></th>
							</tr></thead>
							<tbody>
							<?php
							$wpfs_level_icons = array( 'critical' => 'error', 'error' => 'cancel', 'warning' => 'warning', 'info' => 'info', 'success' => 'check_circle' );
							foreach ( $wpfs_rows as $wpfs_log ) :
								$wpfs_ctx    = wpfs_json_decode( $wpfs_log->context );
								$wpfs_rid    = 'wpfs-log-' . (int) $wpfs_log->id;
								$wpfs_fid    = (int) $wpfs_log->form_id;
								$wpfs_is_new = strtotime( $wpfs_log->created_at . ' UTC' ) > time() - DAY_IN_SECONDS;
								?>
								<tr>
									<td class="wpfs-nowrap"><span class="wpfsc-mono"><?php echo esc_html( mysql2date( $wpfs_is_new ? 'H:i:s' : 'M j, H:i', $wpfs_log->created_at ) ); ?></span><div class="wpfs-table__sub"><?php echo esc_html( wpfs_time_ago( $wpfs_log->created_at ) ); ?></div></td>
									<td><span class="wpfs-level wpfs-level--<?php echo esc_attr( $wpfs_log->level ); ?>"><?php echo wp_kses( wpfs_icon( $wpfs_level_icons[ $wpfs_log->level ] ?? 'info' ), wpfs_allowed_html() ); ?><?php echo esc_html( $wpfs_log->level ); ?></span></td>
									<td class="wpfs-nowrap"><a class="wpfsc-code-link" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-logs', array( 's' => $wpfs_log->code ) ) ); ?>">#<?php echo esc_html( $wpfs_log->code ); ?></a></td>
									<td><?php echo esc_html( isset( $wpfs_subs[ $wpfs_log->subsystem ] ) ? $wpfs_subs[ $wpfs_log->subsystem ] : $wpfs_log->subsystem ); ?><?php echo ! empty( $wpfs_ctx['service'] ) ? '<div class="wpfs-table__sub">' . esc_html( $wpfs_ctx['service'] ) . '</div>' : ''; ?></td>
									<td class="wpfsc-logs__msg">
										<strong><?php echo esc_html( $wpfs_log->message ); ?></strong>
										<div class="wpfs-flex wpfs-flex--wrap wpfs-mt-sm">
											<?php if ( $wpfs_fid ) : ?>
												<span class="wpfs-chip"><?php echo esc_html( sprintf( /* translators: %s: form title */ __( 'Form: %s', 'ignizee-form-builder' ), isset( $wpfs_titles[ $wpfs_fid ] ) ? $wpfs_titles[ $wpfs_fid ] : '#' . $wpfs_fid ) ); ?></span>
											<?php endif; ?>
											<?php if ( ! empty( $wpfs_ctx['endpoint'] ) ) : ?>
												<span class="wpfs-faint wpfsc-ellipsis wpfsc-mono"><?php echo esc_html( ( ! empty( $wpfs_ctx['method'] ) ? $wpfs_ctx['method'] . ' ' : '' ) . $wpfs_ctx['endpoint'] ); ?></span>
											<?php endif; ?>
										</div>
									</td>
									<td class="wpfs-right"><button type="button" class="wpfs-btn wpfs-btn--icon" data-expand="#<?php echo esc_attr( $wpfs_rid ); ?>" aria-label="<?php esc_attr_e( 'Toggle details', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'expand_circle_down' ), wpfs_allowed_html() ); ?></button></td>
								</tr>
								<tr id="<?php echo esc_attr( $wpfs_rid ); ?>" class="wpfsc-detail" hidden>
									<td colspan="6">
										<div class="wpfsc-detail__bar">
											<span><?php esc_html_e( 'Trace ID', 'ignizee-form-builder' ); ?>: <b>#<?php echo (int) $wpfs_log->id; ?></b></span>
											<?php if ( isset( $wpfs_ctx['status'] ) && $wpfs_ctx['status'] ) : ?>
												<span><?php esc_html_e( 'HTTP', 'ignizee-form-builder' ); ?>: <b><?php echo (int) $wpfs_ctx['status']; ?></b></span>
											<?php endif; ?>
											<?php if ( isset( $wpfs_ctx['latency'] ) ) : ?>
												<span><?php esc_html_e( 'Duration', 'ignizee-form-builder' ); ?>: <b><?php echo esc_html( number_format_i18n( (int) $wpfs_ctx['latency'] ) . 'ms' ); ?></b></span>
											<?php endif; ?>
											<?php if ( ! empty( $wpfs_ctx['ip'] ) ) : ?>
												<span>IP: <b><?php echo esc_html( $wpfs_ctx['ip'] ); ?></b></span>
											<?php endif; ?>
											<span><?php esc_html_e( 'Logged', 'ignizee-form-builder' ); ?>: <b><?php echo esc_html( $wpfs_log->created_at . ' UTC' ); ?></b></span>
										</div>
										<div class="wpfs-flex wpfs-flex--wrap wpfs-mt-sm">
											<button type="button" class="wpfs-btn wpfs-btn--outline wpfs-btn--xs" data-copy="<?php echo esc_attr( '#' . $wpfs_log->id ); ?>"><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Copy trace ID', 'ignizee-form-builder' ); ?></button>
											<?php if ( (int) $wpfs_log->entry_id && current_user_can( 'wpfs_view_entries' ) ) : ?>
												<a class="wpfs-btn wpfs-btn--outline wpfs-btn--xs" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-entries', array( 'entry' => (int) $wpfs_log->entry_id ) ) ); ?>"><?php echo wp_kses( wpfs_icon( 'description' ), wpfs_allowed_html() ); ?><?php echo esc_html( sprintf( /* translators: %d: entry id */ __( 'Open entry #%d', 'ignizee-form-builder' ), $wpfs_log->entry_id ) ); ?></a>
											<?php endif; ?>
										</div>
										<?php
										$wpfs_json  = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
										$wpfs_req   = array();
										foreach ( array( 'endpoint', 'method' ) as $wpfs_k ) {
											if ( ! empty( $wpfs_ctx[ $wpfs_k ] ) ) {
												$wpfs_req[ $wpfs_k ] = $wpfs_ctx[ $wpfs_k ];
											}
										}
										if ( isset( $wpfs_ctx['payload'] ) && null !== $wpfs_ctx['payload'] ) {
											$wpfs_req['payload'] = $wpfs_ctx['payload'];
										}
										$wpfs_res   = isset( $wpfs_ctx['response'] ) && null !== $wpfs_ctx['response'] ? $wpfs_ctx['response'] : null;
										$wpfs_other = array_diff_key( $wpfs_ctx, array_flip( array( 'endpoint', 'method', 'payload', 'response', 'status', 'latency', 'ip', 'retryable', 'service', 'entry_id' ) ) );
										?>
										<div class="wpfs-grid <?php echo ( $wpfs_req && null !== $wpfs_res ) ? 'wpfs-grid--2' : ''; ?> wpfs-mt">
											<?php if ( $wpfs_req ) : ?>
												<div>
													<div class="wpfs-code-head"><span><?php esc_html_e( 'Request dispatch payload', 'ignizee-form-builder' ); ?></span><button type="button" class="wpfs-link-btn" data-copy="<?php echo esc_attr( wp_json_encode( $wpfs_req, $wpfs_json ) ); ?>"><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?></button></div>
													<pre class="wpfs-code"><?php echo esc_html( wp_json_encode( $wpfs_req, $wpfs_json ) ); ?></pre>
												</div>
											<?php endif; ?>
											<?php if ( null !== $wpfs_res ) : ?>
												<div>
													<div class="wpfs-code-head"><span><?php esc_html_e( 'Remote response', 'ignizee-form-builder' ); ?></span><span class="<?php echo ( (int) ( $wpfs_ctx['status'] ?? 0 ) >= 400 || 0 === (int) ( $wpfs_ctx['status'] ?? 0 ) ) ? 'wpfs-danger-text' : 'wpfs-success-text'; ?>"><?php echo ! empty( $wpfs_ctx['status'] ) ? esc_html( 'HTTP ' . (int) $wpfs_ctx['status'] ) : esc_html__( 'No HTTP status', 'ignizee-form-builder' ); ?></span></div>
													<pre class="wpfs-code wpfs-code--console"><?php echo esc_html( is_string( $wpfs_res ) ? $wpfs_res : wp_json_encode( $wpfs_res, $wpfs_json ) ); ?></pre>
												</div>
											<?php endif; ?>
										</div>
										<?php if ( $wpfs_other ) : ?>
											<div class="wpfs-mt">
												<div class="wpfs-code-head"><span><?php esc_html_e( 'Context', 'ignizee-form-builder' ); ?></span></div>
												<pre class="wpfs-code wpfs-code--console"><?php echo esc_html( wp_json_encode( $wpfs_other, $wpfs_json ) ); ?></pre>
											</div>
										<?php elseif ( ! $wpfs_req && null === $wpfs_res ) : ?>
											<p class="wpfs-faint wpfs-mt-sm"><?php esc_html_e( 'No additional context was recorded for this event.', 'ignizee-form-builder' ); ?></p>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
							</tbody>
						</table>
					</div>
					<div class="wpfs-table-foot">
						<span>
							<?php
							/* translators: 1: shown, 2: total, 3: page, 4: pages */
							echo esc_html( sprintf( __( 'Showing %1$s of %2$s log events · Page %3$d of %4$d', 'ignizee-form-builder' ), number_format_i18n( count( $wpfs_rows ) ), number_format_i18n( $wpfs_total ), $wpfs_paged, max( 1, (int) ceil( $wpfs_total / $wpfs_per ) ) ) );
							?>
						</span>
						<?php WPFS_Admin::pagination( $wpfs_total, $wpfs_per, $wpfs_paged ); ?>
					</div>
				<?php endif; ?>
			</div>
		</section>
	</div>

	<aside class="wpfs-stack">
		<?php
		$wpfs_mem_pct = $wpfs_env['mem_limit'] ? round( $wpfs_env['mem_usage'] / $wpfs_env['mem_limit'] * 100 ) : null;
		$wpfs_cron_ok = ! $wpfs_env['cron_off'] && $wpfs_env['cron_next'] && $wpfs_env['cron_next'] > time() - HOUR_IN_SECONDS;
		$wpfs_healthy = $wpfs_cron_ok && $wpfs_env['curl'] && version_compare( $wpfs_env['php'], '7.4', '>=' );
		WPFS_Admin::card_open( array( 'title' => __( 'Runtime environment health', 'ignizee-form-builder' ), 'icon' => 'dns', 'meta' => $wpfs_healthy ? wpfs_badge( __( 'Passing', 'ignizee-form-builder' ), 'success' ) : wpfs_badge( __( 'Check', 'ignizee-form-builder' ), 'warning' ) ) );
		$wpfs_ok_icon  = wpfs_icon( 'check_circle', 'wpfs-success-text' );
		$wpfs_bad_icon = wpfs_icon( 'error', 'wpfs-warning-text' );
		?>
		<div class="wpfs-kv wpfs-kv--plain wpfsc-kv-icons">
			<div><span><?php esc_html_e( 'PHP', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( $wpfs_env['php'] . ' ' . strtoupper( $wpfs_env['sapi'] ) ); ?> <?php echo wp_kses( version_compare( $wpfs_env['php'], '7.4', '>=' ) ? $wpfs_ok_icon : $wpfs_bad_icon, wpfs_allowed_html() ); ?></span></div>
			<div><span><?php esc_html_e( 'cURL & transport', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_env['curl'] ? esc_html( $wpfs_env['curl'] . ' (' . $wpfs_env['ssl'] . ')' ) . ' ' . $wpfs_ok_icon : esc_html__( 'Not available', 'ignizee-form-builder' ) . ' ' . $wpfs_bad_icon, wpfs_allowed_html() ); ?></span></div>
			<div><span><?php esc_html_e( 'Memory', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( size_format( $wpfs_env['mem_usage'] ) . ' / ' . ( $wpfs_env['mem_limit'] ? size_format( $wpfs_env['mem_limit'] ) : __( 'unlimited', 'ignizee-form-builder' ) ) . ( null !== $wpfs_mem_pct ? ' (' . $wpfs_mem_pct . '%)' : '' ) ); ?></span></div>
			<div><span><?php esc_html_e( 'WP-Cron', 'ignizee-form-builder' ); ?></span><span>
				<?php
				if ( $wpfs_env['cron_off'] ) {
					echo wp_kses( esc_html__( 'DISABLE_WP_CRON (system cron)', 'ignizee-form-builder' ) . ' ' . $wpfs_bad_icon, wpfs_allowed_html() );
				} else {
					/* translators: %s: relative time */
					echo esc_html( $wpfs_env['cron_next'] ? sprintf( __( 'Active (next %s)', 'ignizee-form-builder' ), WPFS_Admin_Help::relative( $wpfs_env['cron_next'] ) ) : __( 'Maintenance not scheduled', 'ignizee-form-builder' ) ) . ' ' . ( $wpfs_cron_ok ? $wpfs_ok_icon : $wpfs_bad_icon ); // phpcs:ignore
				}
				?>
			</span></div>
			<div><span><?php esc_html_e( 'Email retry run', 'ignizee-form-builder' ); ?></span><span><?php echo $wpfs_env['queue_next'] ? esc_html( WPFS_Admin_Help::relative( $wpfs_env['queue_next'] ) ) : '—'; ?></span></div>
			<div><span><?php esc_html_e( 'REST namespace', 'ignizee-form-builder' ); ?></span><span><a href="<?php echo esc_url( $wpfs_env['rest'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( wp_parse_url( $wpfs_env['rest'], PHP_URL_PATH ) ); ?></a></span></div>
		</div>
		<?php WPFS_Admin::card_close(); ?>

		<?php if ( $wpfs_can_cfg ) : ?>
			<?php
			$wpfs_qsize  = WPFS_Mailer::queue_size();
			$wpfs_tcount = WPFS_Admin_Settings::count_transients();
			$wpfs_prune  = WPFS_Admin_Logs::prunable();
			$wpfs_tool   = function ( $wpfs_do, $wpfs_title, $wpfs_sub, $wpfs_label, $wpfs_enabled = true, $wpfs_confirm = '' ) {
				?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpfsc-tool">
					<?php WPFS_Admin::form_fields( $wpfs_do ); ?>
					<div><strong><?php echo esc_html( $wpfs_title ); ?></strong><span class="wpfs-faint"><?php echo esc_html( $wpfs_sub ); ?></span></div>
					<button type="submit" class="wpfs-btn wpfs-btn--outline wpfs-btn--sm"<?php disabled( ! $wpfs_enabled ); ?><?php echo $wpfs_confirm ? ' data-confirm="' . esc_attr( $wpfs_confirm ) . '"' : ''; ?>><?php echo esc_html( $wpfs_label ); ?></button>
				</form>
				<?php
			};
			WPFS_Admin::card_open( array( 'title' => __( 'Self-healing toolkit', 'ignizee-form-builder' ), 'icon' => 'healing', 'subtitle' => __( 'Run maintenance jobs now instead of waiting for WP-Cron.', 'ignizee-form-builder' ) ) );
			echo '<div class="wpfs-stack wpfs-stack--sm">';
			/* translators: %d: queued emails */
			$wpfs_tool( 'logs_process_queue', __( 'Email retry queue', 'ignizee-form-builder' ), sprintf( _n( '%d message waiting', '%d messages waiting', $wpfs_qsize, 'ignizee-form-builder' ), $wpfs_qsize ), __( 'Process now', 'ignizee-form-builder' ), $wpfs_qsize > 0 );
			/* translators: %d: transients */
			$wpfs_tool( 'settings_flush_transients', __( 'Plugin transients', 'ignizee-form-builder' ), sprintf( __( '%d cached values (caches, rate limits, lockouts)', 'ignizee-form-builder' ), $wpfs_tcount ), __( 'Flush', 'ignizee-form-builder' ), true );
			/* translators: %d: rows */
			$wpfs_tool( 'logs_prune', __( 'Old log records', 'ignizee-form-builder' ), $wpfs_ret > 0 ? sprintf( __( '%d records older than the retention window', 'ignizee-form-builder' ), $wpfs_prune ) : __( 'No retention period set', 'ignizee-form-builder' ), __( 'Prune', 'ignizee-form-builder' ), $wpfs_prune > 0, __( 'Delete log records older than the retention window?', 'ignizee-form-builder' ) );
			echo '</div>';
			WPFS_Admin::card_close();
			?>
		<?php endif; ?>

		<?php
		$wpfs_al     = wpfs_setting( 'alerts', array() );
		$wpfs_window = max( 1, (int) $wpfs_al['window'] );
		$wpfs_in_win = WPFS_Logger::count( array( 'level' => 'critical', 'since' => WPFS_Admin_Logs::since( $wpfs_window * MINUTE_IN_SECONDS ) ) );
		WPFS_Admin::card_open( array( 'title' => __( 'Critical alerting', 'ignizee-form-builder' ), 'icon' => 'campaign', 'meta' => ! empty( $wpfs_al['enabled'] ) && ! empty( $wpfs_al['email'] ) ? wpfs_badge( __( 'Enabled', 'ignizee-form-builder' ), 'success' ) : wpfs_badge( __( 'Disabled', 'ignizee-form-builder' ), 'neutral' ) ) );
		?>
		<p class="wpfs-muted">
			<?php
			if ( ! empty( $wpfs_al['enabled'] ) && ! empty( $wpfs_al['email'] ) ) {
				/* translators: 1: threshold, 2: minutes */
				echo esc_html( sprintf( __( 'An email is sent when %1$d or more critical errors occur within %2$d minutes (at most one alert per window).', 'ignizee-form-builder' ), (int) $wpfs_al['threshold'], $wpfs_window ) );
			} else {
				esc_html_e( 'Critical error alert emails are currently turned off.', 'ignizee-form-builder' );
			}
			?>
		</p>
		<div class="wpfs-kv wpfs-mt-sm">
			<div><span><?php esc_html_e( 'Recipient', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( ! empty( $wpfs_al['email'] ) ? $wpfs_al['email'] : '—' ); ?></span></div>
			<div><span><?php esc_html_e( 'Spike counter', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( $wpfs_in_win . ' / ' . (int) $wpfs_al['threshold'] . ' ' . __( 'in window', 'ignizee-form-builder' ) ); ?></span></div>
			<div><span><?php esc_html_e( 'Cool-down active', 'ignizee-form-builder' ); ?></span><span><?php echo get_transient( 'wpfs_alert_sent' ) ? esc_html__( 'Yes — alert recently sent', 'ignizee-form-builder' ) : esc_html__( 'No', 'ignizee-form-builder' ); ?></span></div>
		</div>
		<?php if ( $wpfs_can_cfg ) : ?>
			<a class="wpfs-link-btn wpfs-mt-sm" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-settings', array( 'tab' => 'general' ) ) . '#alerts' ); ?>"><?php esc_html_e( 'Configure alerting', 'ignizee-form-builder' ); ?><?php echo wp_kses( wpfs_icon( 'arrow_forward' ), wpfs_allowed_html() ); ?></a>
		<?php endif; ?>
		<?php WPFS_Admin::card_close(); ?>
	</aside>
</div>
