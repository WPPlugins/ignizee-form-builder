<?php
/**
 * Entries & Analytics (page: wpfs-entries).
 *
 * Included from WPFS_Admin::render(); use static helpers only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only GET filters.
list( $wpfs_args, $wpfs_range ) = WPFS_Admin_Entries::filter_args( wp_slash( wpfs_get_all() ) );
$wpfs_paged    = max( 1, absint( wpfs_get_param( 'paged', 1 ) ) );
$wpfs_entry_id = absint( wpfs_get_param( 'entry', 0 ) );
// phpcs:enable
$wpfs_per_page = 10;

$wpfs_form    = null;
$wpfs_form_id = $wpfs_args['form_id'];
if ( $wpfs_form_id ) {
	$wpfs_form = WPFS_Forms::get( $wpfs_form_id );
	if ( ! $wpfs_form || ! WPFS_Roles::can_access_form( $wpfs_form_id, 'wpfs_view_entries' ) ) {
		WPFS_Admin::empty_state( 'lock', __( 'Form unavailable', 'ignizee-form-builder' ), __( 'This form does not exist or you do not have access to its entries.', 'ignizee-form-builder' ), '<a class="wpfs-btn" href="' . esc_url( wpfs_admin_url( 'wpfs-entries' ) ) . '">' . esc_html__( 'View all entries', 'ignizee-form-builder' ) . '</a>' );
		return;
	}
}

$wpfs_can_export = current_user_can( 'wpfs_export_entries' );
$wpfs_can_delete = current_user_can( 'wpfs_delete_entries' );
$wpfs_base_args  = array_filter(
	array(
		'form_id' => $wpfs_form_id,
		'range'   => $wpfs_range,
		'status'  => $wpfs_args['status'],
		's'       => $wpfs_args['search'],
	)
);

/* ---------- Focused entry (marks read on view) ---------- */
$wpfs_entry = null;
if ( $wpfs_entry_id ) {
	$wpfs_entry = WPFS_Entries::get( $wpfs_entry_id );
	if ( $wpfs_entry && ! WPFS_Roles::can_access_form( $wpfs_entry->form_id, 'wpfs_view_entries' ) ) {
		$wpfs_entry = null;
	}
	if ( $wpfs_entry && 'unread' === $wpfs_entry->status ) {
		WPFS_Entries::set_status( $wpfs_entry->id, 'read' );
		$wpfs_entry->status = 'read';
	}
}

/* ---------- KPIs ---------- */
$wpfs_scope    = $wpfs_form_id ? array( 'form_id' => $wpfs_form_id ) : array();
$wpfs_in_range = WPFS_Entries::count( array_merge( $wpfs_scope, array( 'since' => $wpfs_args['since'] ) ) );
$wpfs_delta    = '';
$wpfs_prev     = null;
if ( 'all' !== $wpfs_range ) {
	$wpfs_days  = (int) $wpfs_range;
	$wpfs_prev  = WPFS_Entries::count(
		array_merge(
			$wpfs_scope,
			array(
				'since' => gmdate( 'Y-m-d H:i:s', time() - 2 * $wpfs_days * DAY_IN_SECONDS ),
				'until' => $wpfs_args['since'],
			)
		)
	);
	$wpfs_delta = WPFS_Admin_Entries::delta( $wpfs_in_range, $wpfs_prev );
}

$wpfs_lifetime = WPFS_Entries::count( $wpfs_scope );
$wpfs_views    = 0;
if ( $wpfs_form ) {
	$wpfs_views = $wpfs_form->views;
} else {
	foreach ( WPFS_Forms::query( array( 'status' => 'all' ) ) as $wpfs_f ) {
		$wpfs_views += $wpfs_f->views;
	}
}
$wpfs_completion = $wpfs_views ? min( 100, wpfs_percent( $wpfs_lifetime, $wpfs_views ) ) : null;

list( $wpfs_avg_d, $wpfs_min_d ) = WPFS_Entries::avg_duration( $wpfs_form_id );

$wpfs_unread    = WPFS_Entries::count( array_merge( $wpfs_scope, array( 'status' => 'unread' ) ) );
$wpfs_today_gmt = get_gmt_from_date( wp_date( 'Y-m-d 00:00:00' ) );
$wpfs_today     = WPFS_Entries::count( array_merge( $wpfs_scope, array( 'since' => $wpfs_today_gmt ) ) );

/* ---------- List ---------- */
$wpfs_total_rows = WPFS_Entries::count( $wpfs_args );
$wpfs_pages      = max( 1, (int) ceil( $wpfs_total_rows / $wpfs_per_page ) );
$wpfs_paged      = min( $wpfs_paged, $wpfs_pages );
$wpfs_rows       = WPFS_Entries::query(
	array_merge(
		$wpfs_args,
		array(
			'limit'  => $wpfs_per_page,
			'offset' => ( $wpfs_paged - 1 ) * $wpfs_per_page,
		)
	)
);
$wpfs_hl_fields  = $wpfs_form ? WPFS_Admin_Entries::highlight_fields( $wpfs_form ) : array();
$wpfs_titles     = array();
foreach ( array_merge( WPFS_Forms::query( array( 'status' => 'all' ) ), WPFS_Forms::query( array( 'status' => 'trash' ) ) ) as $wpfs_f ) {
	$wpfs_titles[ $wpfs_f->id ] = $wpfs_f->title;
}
$wpfs_tab_counts = array(
	''        => WPFS_Entries::count( array_merge( $wpfs_args, array( 'status' => '' ) ) ),
	'unread'  => WPFS_Entries::count( array_merge( $wpfs_args, array( 'status' => 'unread' ) ) ),
	'starred' => WPFS_Entries::count( array_merge( $wpfs_args, array( 'status' => 'starred' ) ) ),
);

/* ---------- Header ---------- */
$wpfs_badges = '';
if ( $wpfs_form ) {
	$wpfs_badges .= wpfs_badge( sprintf( /* translators: %d: id */ __( 'Form ID: %d', 'ignizee-form-builder' ), $wpfs_form->id ), 'info' );
	$wpfs_badges .= 'published' === $wpfs_form->status ? wpfs_badge( __( 'Live', 'ignizee-form-builder' ), 'success', true ) : wpfs_badge( ucfirst( $wpfs_form->status ), 'neutral', true );
} else {
	$wpfs_badges .= wpfs_badge( __( 'All forms', 'ignizee-form-builder' ), 'info' );
}

ob_start();
?>
<form method="get" class="wpfs-flex">
	<input type="hidden" name="page" value="wpfs-entries">
<?php echo wpfs_view_nonce_field(); // phpcs:ignore WordPress.Security.EscapeOutput -- core nonce field markup. ?>
	<?php if ( $wpfs_form_id ) : ?>
		<input type="hidden" name="form_id" value="<?php echo esc_attr( $wpfs_form_id ); ?>">
	<?php endif; ?>
	<?php if ( $wpfs_args['status'] ) : ?>
		<input type="hidden" name="status" value="<?php echo esc_attr( $wpfs_args['status'] ); ?>">
	<?php endif; ?>
	<?php echo wp_kses( WPFS_Admin::select( 'range', WPFS_Admin_Entries::ranges(), $wpfs_range, 'data-autosubmit aria-label="' . esc_attr__( 'Date range', 'ignizee-form-builder' ) . '"' ), wpfs_allowed_html() ); ?>
</form>
<?php if ( $wpfs_can_export ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php WPFS_Admin::form_fields( 'entries_export' ); ?>
		<?php foreach ( $wpfs_base_args as $wpfs_k => $wpfs_v ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $wpfs_k ); ?>" value="<?php echo esc_attr( $wpfs_v ); ?>">
		<?php endforeach; ?>
		<button type="submit" class="wpfs-btn wpfs-btn--outline" <?php disabled( ! $wpfs_total_rows ); ?>><?php echo wp_kses( wpfs_icon( 'download' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Export CSV', 'ignizee-form-builder' ); ?></button>
	</form>
<?php endif; ?>
<?php
$wpfs_actions = ob_get_clean();
?>
<div class="wpfsa-entries">
	<div class="wpfs-head">
		<div class="wpfs-head__main">
			<div class="wpfs-head__badges"><?php echo wp_kses( $wpfs_badges, wpfs_allowed_html() ); ?></div>
			<div class="wpfs-flex wpfs-flex--wrap wpfsa-entries-title">
				<h1 class="wpfs-title"><?php esc_html_e( 'Submissions & Field Analytics', 'ignizee-form-builder' ); ?></h1>
				<?php WPFS_Admin::form_switcher( $wpfs_form_id, 'wpfs-entries', true ); ?>
			</div>
		</div>
		<div class="wpfs-head__actions"><?php echo wp_kses( $wpfs_actions, wpfs_allowed_html() ); ?></div>
	</div>

	<div class="wpfs-grid wpfs-grid--4 wpfs-mb">
		<?php
		WPFS_Admin::stat(
			array(
				'label' => __( 'Total Submissions', 'ignizee-form-builder' ),
				'value' => number_format_i18n( $wpfs_in_range ),
				'icon'  => 'inbox',
				'delta' => $wpfs_delta,
				'foot'  => null === $wpfs_prev
					? WPFS_Admin_Entries::ranges()[ $wpfs_range ]
					/* translators: 1: count, 2: days */
					: sprintf( __( 'vs. %1$s in the previous %2$d days', 'ignizee-form-builder' ), number_format_i18n( $wpfs_prev ), (int) $wpfs_range ),
			)
		);
		WPFS_Admin::stat(
			array(
				'label'    => __( 'Completion Rate', 'ignizee-form-builder' ),
				'value'    => null === $wpfs_completion ? '—' : number_format_i18n( $wpfs_completion, 1 ) . '%',
				'icon'     => 'task_alt',
				'foot'     => $wpfs_views
					/* translators: 1: entries, 2: views */
					? sprintf( __( '%1$s submissions from %2$s form views (all time)', 'ignizee-form-builder' ), number_format_i18n( $wpfs_lifetime ), number_format_i18n( $wpfs_views ) )
					: __( 'No form views recorded yet', 'ignizee-form-builder' ),
				'progress' => $wpfs_completion,
				'tone'     => 'green',
			)
		);
		WPFS_Admin::stat(
			array(
				'label' => __( 'Avg Completion Time', 'ignizee-form-builder' ),
				'value' => WPFS_Admin_Entries::format_duration( $wpfs_avg_d ),
				'icon'  => 'schedule',
				'foot'  => $wpfs_min_d
					/* translators: %s: duration */
					? sprintf( __( 'Fastest: %s', 'ignizee-form-builder' ), WPFS_Admin_Entries::format_duration( $wpfs_min_d ) )
					: __( 'No timing data yet', 'ignizee-form-builder' ),
				'tone'  => 'slate',
			)
		);
		WPFS_Admin::stat(
			array(
				'label' => __( 'Unread', 'ignizee-form-builder' ),
				'value' => number_format_i18n( $wpfs_unread ),
				'icon'  => 'mark_email_unread',
				'delta' => $wpfs_today ? '<span class="wpfs-delta wpfs-delta--flat wpfsa-delta-amber">' . esc_html( sprintf( /* translators: %s: count */ __( '+%s today', 'ignizee-form-builder' ), number_format_i18n( $wpfs_today ) ) ) . '</span>' : '',
				'foot'  => $wpfs_unread ? __( 'Awaiting review', 'ignizee-form-builder' ) : __( 'Inbox zero', 'ignizee-form-builder' ),
				'tone'  => 'orange',
			)
		);
		?>
	</div>

	<div class="wpfs-layout wpfs-layout--wide-aside">
		<div class="wpfs-stack">
			<section class="wpfs-card wpfs-card--flush">
				<div class="wpfs-card__body">
					<div class="wpfs-toolbar">
						<form method="get" class="wpfs-search" role="search">
							<input type="hidden" name="page" value="wpfs-entries">
<?php echo wpfs_view_nonce_field(); // phpcs:ignore WordPress.Security.EscapeOutput -- core nonce field markup. ?>
							<?php foreach ( array_diff_key( $wpfs_base_args, array( 's' => 1 ) ) as $wpfs_k => $wpfs_v ) : ?>
								<input type="hidden" name="<?php echo esc_attr( $wpfs_k ); ?>" value="<?php echo esc_attr( $wpfs_v ); ?>">
							<?php endforeach; ?>
							<?php echo wp_kses( wpfs_icon( 'search' ), wpfs_allowed_html() ); ?>
							<input class="wpfs-input" type="search" name="s" value="<?php echo esc_attr( $wpfs_args['search'] ); ?>" placeholder="<?php esc_attr_e( 'Search by name, email, value or #ID…', 'ignizee-form-builder' ); ?>">
						</form>
						<nav class="wpfs-filter-tabs">
							<?php
							$wpfs_ftabs = array(
								''        => __( 'All', 'ignizee-form-builder' ),
								'unread'  => __( 'Unread', 'ignizee-form-builder' ),
								'starred' => __( 'Starred', 'ignizee-form-builder' ),
							);
							foreach ( $wpfs_ftabs as $wpfs_key => $wpfs_label ) {
								$wpfs_url = wpfs_admin_url( 'wpfs-entries', array_filter( array_merge( $wpfs_base_args, array( 'status' => $wpfs_key ) ) ) );
								echo '<a href="' . esc_url( $wpfs_url ) . '" class="' . ( $wpfs_key === $wpfs_args['status'] ? 'is-active' : '' ) . '">' . esc_html( $wpfs_label ) . ' <span class="wpfs-tabs__count">' . esc_html( number_format_i18n( $wpfs_tab_counts[ $wpfs_key ] ) ) . '</span></a>';
							}
							?>
						</nav>
					</div>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpfsa-bulk-form">
						<?php WPFS_Admin::form_fields( 'entries_bulk' ); ?>
						<div class="wpfs-toolbar wpfsa-entries-bulk">
							<span class="wpfs-label-sm">
								<?php
								/* translators: 1: shown, 2: total, 3: page, 4: pages */
								echo esc_html( sprintf( __( 'Showing %1$d of %2$s submissions · Page %3$d of %4$d', 'ignizee-form-builder' ), count( $wpfs_rows ), number_format_i18n( $wpfs_total_rows ), $wpfs_paged, $wpfs_pages ) );
								?>
							</span>
							<span class="wpfs-toolbar__spacer"></span>
							<button type="submit" name="bulk_action" value="read" class="wpfs-link-btn" data-bulk-apply><?php echo wp_kses( wpfs_icon( 'mark_email_read' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Mark read', 'ignizee-form-builder' ); ?></button>
							<button type="submit" name="bulk_action" value="unread" class="wpfs-link-btn" data-bulk-apply><?php echo wp_kses( wpfs_icon( 'mark_email_unread' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Mark unread', 'ignizee-form-builder' ); ?></button>
							<?php if ( $wpfs_can_delete ) : ?>
								<button type="submit" name="bulk_action" value="delete" class="wpfs-link-btn wpfs-link-btn--danger" data-bulk-apply data-bulk-confirm><?php echo wp_kses( wpfs_icon( 'delete' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Delete', 'ignizee-form-builder' ); ?></button>
							<?php endif; ?>
						</div>

						<?php if ( ! $wpfs_rows ) : ?>
							<?php
							if ( $wpfs_args['search'] || $wpfs_args['status'] ) {
								WPFS_Admin::empty_state( 'search_off', __( 'No matching submissions', 'ignizee-form-builder' ), __( 'Try clearing the search or switching filters.', 'ignizee-form-builder' ) );
							} else {
								WPFS_Admin::empty_state( 'inbox', __( 'No submissions in this period', 'ignizee-form-builder' ), 'all' === $wpfs_range ? __( 'Entries appear here as soon as visitors submit your form.', 'ignizee-form-builder' ) : __( 'Try a wider date range.', 'ignizee-form-builder' ) );
							}
							?>
						<?php else : ?>
							<div class="wpfs-table-wrap">
								<table class="wpfs-table wpfsa-table wpfsa-entries-table">
									<thead>
										<tr>
											<th class="wpfsa-col-check"><input type="checkbox" data-check-all=".wpfsa-entry-check" aria-label="<?php esc_attr_e( 'Select all', 'ignizee-form-builder' ); ?>"></th>
											<th class="wpfsa-col-star"><span class="screen-reader-text"><?php esc_html_e( 'Star', 'ignizee-form-builder' ); ?></span></th>
											<th><?php esc_html_e( 'ID', 'ignizee-form-builder' ); ?></th>
											<th><?php esc_html_e( 'Contact', 'ignizee-form-builder' ); ?></th>
											<?php if ( $wpfs_form ) : ?>
												<?php foreach ( $wpfs_hl_fields as $wpfs_hf ) : ?>
													<th><?php echo esc_html( wp_html_excerpt( $wpfs_hf['label'] ? $wpfs_hf['label'] : ucfirst( $wpfs_hf['type'] ), 24, '…' ) ); ?></th>
												<?php endforeach; ?>
											<?php else : ?>
												<th><?php esc_html_e( 'Form', 'ignizee-form-builder' ); ?></th>
												<th><?php esc_html_e( 'Highlight', 'ignizee-form-builder' ); ?></th>
											<?php endif; ?>
											<th><?php esc_html_e( 'Status', 'ignizee-form-builder' ); ?></th>
											<th><?php esc_html_e( 'Date', 'ignizee-form-builder' ); ?></th>
										</tr>
									</thead>
									<tbody>
									<?php
									foreach ( $wpfs_rows as $wpfs_row ) :
										if ( ! $wpfs_form && ! WPFS_Roles::can_access_form( $wpfs_row->form_id, 'wpfs_view_entries' ) ) {
											continue;
										}
										list( $wpfs_name, $wpfs_email ) = WPFS_Admin_Entries::contact( $wpfs_row );
										$wpfs_href = wpfs_admin_url( 'wpfs-entries', array_merge( $wpfs_base_args, array( 'entry' => $wpfs_row->id, 'paged' => $wpfs_paged > 1 ? $wpfs_paged : null ) ) ) . '#wpfs-entry-detail';
										$wpfs_cls  = array();
										if ( 'unread' === $wpfs_row->status ) {
											$wpfs_cls[] = 'is-unread';
										}
										if ( $wpfs_entry && $wpfs_entry->id === $wpfs_row->id ) {
											$wpfs_cls[] = 'is-selected';
										}
										?>
										<tr class="<?php echo esc_attr( implode( ' ', $wpfs_cls ) ); ?>" data-href="<?php echo esc_url( $wpfs_href ); ?>">
											<td class="wpfsa-col-check"><input type="checkbox" class="wpfsa-entry-check" name="ids[]" value="<?php echo esc_attr( $wpfs_row->id ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: id */ __( 'Select entry #%d', 'ignizee-form-builder' ), $wpfs_row->id ) ); ?>"></td>
											<td class="wpfsa-col-star">
												<button type="button" class="wpfsa-star<?php echo $wpfs_row->starred ? ' is-on' : ''; ?>" data-star="<?php echo esc_attr( $wpfs_row->id ); ?>" aria-pressed="<?php echo $wpfs_row->starred ? 'true' : 'false'; ?>" aria-label="<?php esc_attr_e( 'Toggle star', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'star' ), wpfs_allowed_html() ); ?></button>
											</td>
											<td class="wpfs-nowrap"><a class="wpfs-mono" href="<?php echo esc_url( $wpfs_href ); ?>">#<?php echo esc_html( $wpfs_row->id ); ?></a></td>
											<td>
												<div class="wpfs-flex wpfsa-contact">
													<span class="wpfs-avatar"><?php echo esc_html( WPFS_Admin_Entries::initials( $wpfs_name ) ); ?></span>
													<div>
														<div class="wpfs-table__title wpfsa-contact__name"><?php echo esc_html( '' !== $wpfs_name ? $wpfs_name : __( 'Anonymous', 'ignizee-form-builder' ) ); ?></div>
														<?php if ( $wpfs_email ) : ?>
															<div class="wpfs-table__sub"><?php echo esc_html( $wpfs_email ); ?></div>
														<?php endif; ?>
													</div>
												</div>
											</td>
											<?php if ( $wpfs_form ) : ?>
												<?php
												foreach ( $wpfs_hl_fields as $wpfs_i => $wpfs_hf ) :
													$wpfs_val = isset( $wpfs_row->data[ $wpfs_hf['id'] ] ) ? WPFS_Entries::display_value( $wpfs_row->data[ $wpfs_hf['id'] ] ) : '';
													?>
													<td>
														<?php if ( '' === $wpfs_val ) : ?>
															<span class="wpfs-faint">—</span>
														<?php elseif ( 0 === $wpfs_i ) : ?>
															<span class="wpfs-chip"><?php echo esc_html( wp_html_excerpt( $wpfs_val, 40, '…' ) ); ?></span>
														<?php else : ?>
															<span class="wpfsa-val"><?php echo esc_html( wp_html_excerpt( $wpfs_val, 40, '…' ) ); ?></span>
														<?php endif; ?>
													</td>
												<?php endforeach; ?>
											<?php else : ?>
												<?php list( $wpfs_hl_label, $wpfs_hl_val ) = WPFS_Admin_Entries::entry_highlight( $wpfs_row ); ?>
												<td><a href="<?php echo esc_url( wpfs_admin_url( 'wpfs-entries', array( 'form_id' => $wpfs_row->form_id, 'range' => $wpfs_range ) ) ); ?>"><?php echo esc_html( isset( $wpfs_titles[ $wpfs_row->form_id ] ) ? $wpfs_titles[ $wpfs_row->form_id ] : '#' . $wpfs_row->form_id ); ?></a></td>
												<td>
													<?php if ( '' !== $wpfs_hl_val ) : ?>
														<span class="wpfs-chip" title="<?php echo esc_attr( $wpfs_hl_label ); ?>"><?php echo esc_html( wp_html_excerpt( $wpfs_hl_val, 32, '…' ) ); ?></span>
													<?php else : ?>
														<span class="wpfs-faint">—</span>
													<?php endif; ?>
												</td>
											<?php endif; ?>
											<td>
												<?php
												echo wp_kses( 'unread' === $wpfs_row->status ? wpfs_badge( __( 'Unread', 'ignizee-form-builder' ), 'info', true ) : wpfs_badge( __( 'Read', 'ignizee-form-builder' ), 'neutral' ), wpfs_allowed_html() );
												if ( $wpfs_row->payment_status ) {
													echo wp_kses( ' ' . wpfs_badge( ucfirst( $wpfs_row->payment_status ), 'paid' === $wpfs_row->payment_status ? 'success' : 'warning' ), wpfs_allowed_html() );
												}
												?>
											</td>
											<td class="wpfs-nowrap wpfs-muted" title="<?php echo esc_attr( get_date_from_gmt( $wpfs_row->created_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?>"><?php echo esc_html( wpfs_time_ago( $wpfs_row->created_at ) ); ?></td>
										</tr>
									<?php endforeach; ?>
									</tbody>
								</table>
							</div>
						<?php endif; ?>
					</form>
					<?php if ( $wpfs_pages > 1 ) : ?>
						<div class="wpfs-table-foot">
							<span><?php echo esc_html( sprintf( /* translators: 1: page, 2: pages */ __( 'Page %1$d / %2$d', 'ignizee-form-builder' ), $wpfs_paged, $wpfs_pages ) ); ?></span>
							<?php WPFS_Admin::pagination( $wpfs_total_rows, $wpfs_per_page, $wpfs_paged ); ?>
						</div>
					<?php endif; ?>
				</div>
			</section>

			<?php if ( $wpfs_entry_id && ! $wpfs_entry ) : ?>
				<div class="wpfs-notice wpfs-notice--warning"><?php echo wp_kses( wpfs_icon( 'info' ), wpfs_allowed_html() ); ?><span><?php esc_html_e( 'That submission no longer exists or you cannot view it.', 'ignizee-form-builder' ); ?></span></div>
			<?php elseif ( $wpfs_entry ) : ?>
				<?php
				$wpfs_eform = WPFS_Forms::get( $wpfs_entry->form_id );
				list( $wpfs_ename, $wpfs_eemail ) = WPFS_Admin_Entries::contact( $wpfs_entry );
				$wpfs_meta  = (array) $wpfs_entry->meta;
				$wpfs_close = wpfs_admin_url( 'wpfs-entries', array_merge( $wpfs_base_args, array( 'paged' => $wpfs_paged > 1 ? $wpfs_paged : null ) ) );
				WPFS_Admin::card_open(
					array(
						/* translators: %d: entry id */
						'title'    => sprintf( __( 'Focused Submission Inspection: #%d', 'ignizee-form-builder' ), $wpfs_entry->id ),
						'subtitle' => sprintf(
							/* translators: 1: form title, 2: date */
							__( '%1$s · submitted %2$s', 'ignizee-form-builder' ),
							$wpfs_eform ? $wpfs_eform->title : '#' . $wpfs_entry->form_id,
							get_date_from_gmt( $wpfs_entry->created_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) )
						),
						'icon'     => 'quick_reference',
						'id'       => 'wpfs-entry-detail',
						'class'    => 'wpfs-card--tint wpfsa-detail',
						'meta'     => ( $wpfs_entry->starred ? wpfs_badge( __( 'Starred', 'ignizee-form-builder' ), 'warning' ) : '' ) . '<a class="wpfs-btn wpfs-btn--ghost wpfs-btn--icon" href="' . esc_url( $wpfs_close ) . '" aria-label="' . esc_attr__( 'Close', 'ignizee-form-builder' ) . '">' . wpfs_icon( 'close' ) . '</a>',
					)
				);
				?>
				<div class="wpfsa-detail__grid">
					<div class="wpfsa-detail__fields">
						<?php if ( ! $wpfs_entry->data ) : ?>
							<p class="wpfs-muted"><?php esc_html_e( 'This submission has no stored field values.', 'ignizee-form-builder' ); ?></p>
						<?php endif; ?>
						<?php
						foreach ( (array) $wpfs_entry->data as $wpfs_item ) :
							if ( ! is_array( $wpfs_item ) ) {
								continue;
							}
							$wpfs_lbl = isset( $wpfs_item['label'] ) && '' !== $wpfs_item['label'] ? $wpfs_item['label'] : ( isset( $wpfs_item['type'] ) ? ucfirst( $wpfs_item['type'] ) : '' );
							?>
							<div class="wpfsa-detail__field">
								<span class="wpfs-label-sm"><?php echo esc_html( $wpfs_lbl ); ?></span>
								<div>
									<?php if ( ! empty( $wpfs_item['files'] ) && is_array( $wpfs_item['files'] ) ) : ?>
										<?php foreach ( $wpfs_item['files'] as $wpfs_file ) : ?>
											<a href="<?php echo esc_url( isset( $wpfs_file['url'] ) ? $wpfs_file['url'] : '' ); ?>" target="_blank" rel="noopener noreferrer" class="wpfsa-file"><?php echo wp_kses( wpfs_icon( 'attach_file' ), wpfs_allowed_html() ); ?><?php echo esc_html( isset( $wpfs_file['name'] ) ? $wpfs_file['name'] : __( 'File', 'ignizee-form-builder' ) ); ?></a>
										<?php endforeach; ?>
									<?php else : ?>
										<?php
										$wpfs_v = WPFS_Entries::display_value( $wpfs_item );
										if ( '' === $wpfs_v ) {
											echo '<span class="wpfs-faint">' . esc_html__( '(empty)', 'ignizee-form-builder' ) . '</span>';
										} elseif ( isset( $wpfs_item['type'] ) && 'email' === $wpfs_item['type'] && is_email( $wpfs_v ) ) {
											echo '<a href="' . esc_url( 'mailto:' . $wpfs_v ) . '">' . esc_html( $wpfs_v ) . '</a>';
										} elseif ( isset( $wpfs_item['type'] ) && 'url' === $wpfs_item['type'] && wp_http_validate_url( $wpfs_v ) ) {
											echo '<a href="' . esc_url( $wpfs_v ) . '" target="_blank" rel="noopener noreferrer nofollow">' . esc_html( $wpfs_v ) . '</a>';
										} else {
											echo wp_kses( nl2br( esc_html( $wpfs_v ) ), wpfs_allowed_html() );
										}
										?>
									<?php endif; ?>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="wpfsa-detail__meta">
						<div class="wpfs-kv">
							<?php
							$wpfs_kv = array(
								__( 'Status', 'ignizee-form-builder' )    => ucfirst( $wpfs_entry->status ),
								__( 'Page URL', 'ignizee-form-builder' )  => isset( $wpfs_meta['page_url'] ) ? $wpfs_meta['page_url'] : '',
								__( 'Device', 'ignizee-form-builder' )    => $wpfs_entry->device ? ucfirst( $wpfs_entry->device ) : '',
								__( 'Duration', 'ignizee-form-builder' )  => $wpfs_entry->duration ? WPFS_Admin_Entries::format_duration( $wpfs_entry->duration ) : '',
								__( 'IP (as stored)', 'ignizee-form-builder' ) => $wpfs_entry->ip,
								__( 'User agent', 'ignizee-form-builder' ) => $wpfs_entry->user_agent,
								__( 'Tags', 'ignizee-form-builder' )      => ! empty( $wpfs_meta['tags'] ) ? implode( ', ', array_map( 'strval', (array) $wpfs_meta['tags'] ) ) : '',
							);
							if ( $wpfs_entry->user_id ) {
								$wpfs_u = get_userdata( $wpfs_entry->user_id );
								$wpfs_kv[ __( 'WordPress user', 'ignizee-form-builder' ) ] = $wpfs_u ? $wpfs_u->user_login : '#' . $wpfs_entry->user_id;
							}
							if ( $wpfs_entry->payment_status ) {
								$wpfs_kv[ __( 'Payment', 'ignizee-form-builder' ) ] = ucfirst( $wpfs_entry->payment_status ) . ( (float) $wpfs_entry->payment_amount ? ' · ' . number_format_i18n( (float) $wpfs_entry->payment_amount, 2 ) . ( isset( $wpfs_meta['currency'] ) ? ' ' . $wpfs_meta['currency'] : '' ) : '' );
							}
							$wpfs_remote = array(
								'stripe_session' => __( 'Stripe session', 'ignizee-form-builder' ),
								'payment_intent' => __( 'Payment intent', 'ignizee-form-builder' ),
								'subscription'   => __( 'Subscription', 'ignizee-form-builder' ),
								'zoho_link'      => __( 'Zoho payment link', 'ignizee-form-builder' ),
								'zoho_payment'   => __( 'Zoho payment', 'ignizee-form-builder' ),
								'zoho_method'    => __( 'Payment method', 'ignizee-form-builder' ),
							);
							foreach ( $wpfs_meta as $wpfs_mk => $wpfs_mv ) {
								if ( ! is_scalar( $wpfs_mv ) || '' === (string) $wpfs_mv ) {
									continue;
								}
								if ( isset( $wpfs_remote[ $wpfs_mk ] ) ) {
									$wpfs_kv[ $wpfs_remote[ $wpfs_mk ] ] = (string) $wpfs_mv;
								} elseif ( '_id' === substr( (string) $wpfs_mk, -3 ) ) {
									$wpfs_kv[ ucwords( str_replace( '_', ' ', (string) $wpfs_mk ) ) ] = (string) $wpfs_mv;
								}
							}
							foreach ( $wpfs_kv as $wpfs_k => $wpfs_v ) :
								?>
								<div><span><?php echo esc_html( $wpfs_k ); ?></span><span><?php echo '' === (string) $wpfs_v ? '<span class="wpfs-faint">—</span>' : esc_html( $wpfs_v ); ?></span></div>
							<?php endforeach; ?>
						</div>
						<div class="wpfs-flex wpfs-flex--wrap wpfs-mt">
							<?php if ( $wpfs_eemail && is_email( $wpfs_eemail ) ) : ?>
								<a class="wpfs-btn wpfs-btn--blue wpfs-btn--sm" href="<?php echo esc_url( 'mailto:' . $wpfs_eemail . '?subject=' . rawurlencode( 'Re: ' . ( $wpfs_eform ? $wpfs_eform->title : '' ) ) ); ?>"><?php echo wp_kses( wpfs_icon( 'reply' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Reply by email', 'ignizee-form-builder' ); ?></a>
							<?php endif; ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php WPFS_Admin::form_fields( 'entry_unread' ); ?>
								<input type="hidden" name="entry" value="<?php echo esc_attr( $wpfs_entry->id ); ?>">
								<button type="submit" class="wpfs-btn wpfs-btn--outline wpfs-btn--sm"><?php echo wp_kses( wpfs_icon( 'mark_email_unread' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Mark unread', 'ignizee-form-builder' ); ?></button>
							</form>
							<?php if ( $wpfs_can_delete ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<?php WPFS_Admin::form_fields( 'entry_delete' ); ?>
									<input type="hidden" name="entry" value="<?php echo esc_attr( $wpfs_entry->id ); ?>">
									<button type="submit" class="wpfs-btn wpfs-btn--danger-soft wpfs-btn--sm" data-confirm="<?php esc_attr_e( 'Delete this submission and its uploaded files? This cannot be undone.', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'delete' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Delete', 'ignizee-form-builder' ); ?></button>
								</form>
							<?php endif; ?>
						</div>
					</div>
				</div>
				<?php WPFS_Admin::card_close(); ?>
			<?php endif; ?>
		</div>

		<aside class="wpfs-stack">
			<?php
			if ( $wpfs_form ) :
				list( $wpfs_fill_total, $wpfs_rates ) = WPFS_Entries::field_fill_rates( $wpfs_form );
				$wpfs_low = null;
				foreach ( $wpfs_rates as $wpfs_i => $wpfs_r ) {
					if ( null === $wpfs_low || $wpfs_r['rate'] < $wpfs_rates[ $wpfs_low ]['rate'] ) {
						$wpfs_low = $wpfs_i;
					}
				}
				if ( null !== $wpfs_low && ( ! $wpfs_fill_total || $wpfs_rates[ $wpfs_low ]['rate'] >= 100 ) ) {
					$wpfs_low = null;
				}
				WPFS_Admin::card_open(
					array(
						'title'    => __( 'Field Fill Rate', 'ignizee-form-builder' ),
						/* translators: %s: count */
						'subtitle' => sprintf( __( 'Share of %s submissions with a value in each field', 'ignizee-form-builder' ), number_format_i18n( $wpfs_fill_total ) ),
						'meta'     => wpfs_badge( __( 'All time', 'ignizee-form-builder' ), 'neutral' ),
					)
				);
				if ( ! $wpfs_rates ) {
					WPFS_Admin::empty_state( 'list_alt', __( 'No input fields', 'ignizee-form-builder' ), __( 'Add fields in the builder to see fill rates.', 'ignizee-form-builder' ) );
				} elseif ( ! $wpfs_fill_total ) {
					WPFS_Admin::empty_state( 'analytics', __( 'No submissions yet', 'ignizee-form-builder' ), __( 'Fill rates appear once this form receives entries.', 'ignizee-form-builder' ) );
				} else {
					echo '<div class="wpfs-funnel">';
					foreach ( $wpfs_rates as $wpfs_i => $wpfs_r ) {
						$wpfs_alert = $wpfs_i === $wpfs_low;
						$wpfs_flbl  = '' !== $wpfs_r['field']['label'] ? $wpfs_r['field']['label'] : ucfirst( $wpfs_r['field']['type'] );
						echo '<div class="wpfs-funnel__row' . ( $wpfs_alert ? ' wpfs-funnel__row--alert' : '' ) . '">';
						echo wp_kses( '<div class="wpfs-funnel__meta"><span>' . esc_html( sprintf( '%02d. ', $wpfs_i + 1 ) . wp_html_excerpt( $wpfs_flbl, 40, '…' ) ) . ( $wpfs_alert ? ' ' . wpfs_badge( __( 'Lowest', 'ignizee-form-builder' ), 'danger' ) : '' ) . '</span>', wpfs_allowed_html() );
						echo '<span class="wpfs-faint">' . esc_html( sprintf( /* translators: %s: count */ __( '%s filled', 'ignizee-form-builder' ), number_format_i18n( $wpfs_r['filled'] ) ) ) . ' <b class="wpfsa-rate">' . esc_html( number_format_i18n( $wpfs_r['rate'], 1 ) . '%' ) . '</b></span></div>';
						echo '<div class="wpfs-bar wpfs-bar--lg' . ( $wpfs_alert ? ' wpfs-bar--red' : '' ) . '"><span style="width:' . esc_attr( (float) $wpfs_r['rate'] ) . '%"></span></div>';
						echo '</div>';
					}
					echo '</div>';
					if ( null !== $wpfs_low ) {
						$wpfs_lf    = $wpfs_rates[ $wpfs_low ]['field'];
						$wpfs_lname = '' !== $wpfs_lf['label'] ? $wpfs_lf['label'] : ucfirst( $wpfs_lf['type'] );
						$wpfs_empty = round( 100 - $wpfs_rates[ $wpfs_low ]['rate'], 1 );
						echo wp_kses( '<div class="wpfs-hint wpfs-mt">' . wpfs_icon( 'lightbulb' ) . '<div><strong>' . esc_html__( 'Optimization opportunity', 'ignizee-form-builder' ) . '</strong><br>', wpfs_allowed_html() );
						if ( ! empty( $wpfs_lf['logic']['enabled'] ) ) {
							/* translators: 1: field label, 2: percent */
							echo esc_html( sprintf( __( 'Field "%1$s" is left empty in %2$s%% of submissions. It is shown conditionally, so some empties are expected — check the logic rules if this looks too high.', 'ignizee-form-builder' ), $wpfs_lname, number_format_i18n( $wpfs_empty, 1 ) ) );
						} else {
							/* translators: 1: field label, 2: percent */
							echo esc_html( sprintf( __( 'Field "%1$s" is left empty in %2$s%% of submissions — consider making it optional or shortening it.', 'ignizee-form-builder' ), $wpfs_lname, number_format_i18n( $wpfs_empty, 1 ) ) );
						}
						echo '</div></div>';
					}
				}
				WPFS_Admin::card_close();
			else :
				$wpfs_by_form = WPFS_Entries::counts_by_form();
				uasort(
					$wpfs_by_form,
					function ( $wpfs_a, $wpfs_b ) {
						return $wpfs_b['total'] - $wpfs_a['total'];
					}
				);
				$wpfs_max = 0;
				foreach ( $wpfs_by_form as $wpfs_c ) {
					$wpfs_max = max( $wpfs_max, $wpfs_c['total'] );
				}
				WPFS_Admin::card_open(
					array(
						'title'    => __( 'Submissions by Form', 'ignizee-form-builder' ),
						'subtitle' => __( 'All-time entries per form. Select a form for field-level analytics.', 'ignizee-form-builder' ),
					)
				);
				if ( ! $wpfs_by_form ) {
					WPFS_Admin::empty_state( 'analytics', __( 'No submissions yet', 'ignizee-form-builder' ) );
				} else {
					echo '<div class="wpfs-funnel">';
					foreach ( $wpfs_by_form as $wpfs_fid => $wpfs_c ) {
						if ( ! WPFS_Roles::can_access_form( $wpfs_fid, 'wpfs_view_entries' ) ) {
							continue;
						}
						$wpfs_t = isset( $wpfs_titles[ $wpfs_fid ] ) ? $wpfs_titles[ $wpfs_fid ] : sprintf( /* translators: %d: id */ __( 'Deleted form #%d', 'ignizee-form-builder' ), $wpfs_fid );
						echo '<div class="wpfs-funnel__row"><div class="wpfs-funnel__meta"><a href="' . esc_url( wpfs_admin_url( 'wpfs-entries', array( 'form_id' => $wpfs_fid, 'range' => $wpfs_range ) ) ) . '">' . esc_html( wp_html_excerpt( $wpfs_t, 40, '…' ) ) . '</a>';
						echo '<span class="wpfs-faint">' . ( $wpfs_c['unread'] ? esc_html( sprintf( /* translators: %s: count */ __( '%s unread', 'ignizee-form-builder' ), number_format_i18n( $wpfs_c['unread'] ) ) ) . ' · ' : '' ) . '<b class="wpfsa-rate">' . esc_html( number_format_i18n( $wpfs_c['total'] ) ) . '</b></span></div>';
						echo '<div class="wpfs-bar wpfs-bar--lg wpfs-bar--dark"><span style="width:' . esc_attr( $wpfs_max ? round( $wpfs_c['total'] / $wpfs_max * 100, 1 ) : 0 ) . '%"></span></div></div>';
					}
					echo '</div>';
				}
				WPFS_Admin::card_close();
			endif;

			/* ---------- Device & traffic ---------- */
			$wpfs_dev       = WPFS_Entries::device_breakdown( $wpfs_form_id );
			$wpfs_dev_total = array_sum( $wpfs_dev );
			WPFS_Admin::card_open(
				array(
					'title'    => __( 'Device & Traffic', 'ignizee-form-builder' ),
					'subtitle' => __( 'Device type of submitters (all time)', 'ignizee-form-builder' ),
					'meta'     => '<span class="wpfs-faint">' . wpfs_icon( 'devices' ) . '</span>',
				)
			);
			if ( ! $wpfs_dev_total ) {
				WPFS_Admin::empty_state( 'devices', __( 'No device data yet', 'ignizee-form-builder' ), __( 'Device mix is recorded with each submission.', 'ignizee-form-builder' ) );
			} else {
				$wpfs_dev_meta = array(
					'mobile'  => array( __( 'Smartphone', 'ignizee-form-builder' ), '#0062a1' ),
					'desktop' => array( __( 'Desktop', 'ignizee-form-builder' ), '#44474a' ),
					'tablet'  => array( __( 'Tablet', 'ignizee-form-builder' ), '#008a20' ),
				);
				$wpfs_stops = array();
				$wpfs_acc   = 0;
				$wpfs_top   = 'mobile';
				foreach ( $wpfs_dev as $wpfs_k => $wpfs_n ) {
					$wpfs_p       = $wpfs_n / $wpfs_dev_total * 100;
					$wpfs_stops[] = $wpfs_dev_meta[ $wpfs_k ][1] . ' ' . round( $wpfs_acc, 2 ) . '% ' . round( $wpfs_acc + $wpfs_p, 2 ) . '%';
					$wpfs_acc    += $wpfs_p;
					if ( $wpfs_n > $wpfs_dev[ $wpfs_top ] ) {
						$wpfs_top = $wpfs_k;
					}
				}
				?>
				<div class="wpfs-flex wpfsa-donut-wrap">
					<div class="wpfs-donut" style="background: conic-gradient(<?php echo esc_attr( implode( ', ', $wpfs_stops ) ); ?>);">
						<div><span><b><?php echo esc_html( round( $wpfs_dev[ $wpfs_top ] / $wpfs_dev_total * 100 ) . '%' ); ?></b><small><?php echo esc_html( $wpfs_dev_meta[ $wpfs_top ][0] ); ?></small></span></div>
					</div>
					<div class="wpfs-legend">
						<?php foreach ( $wpfs_dev as $wpfs_k => $wpfs_n ) : ?>
							<?php $wpfs_p = wpfs_percent( $wpfs_n, $wpfs_dev_total, 0 ); ?>
							<div class="wpfs-legend__row">
								<div><span><i class="wpfsa-swatch" style="background: <?php echo esc_attr( $wpfs_dev_meta[ $wpfs_k ][1] ); ?>"></i><?php echo esc_html( $wpfs_dev_meta[ $wpfs_k ][0] ); ?></span><span><b><?php echo esc_html( $wpfs_p . '%' ); ?></b> <span class="wpfs-faint">(<?php echo esc_html( number_format_i18n( $wpfs_n ) ); ?>)</span></span></div>
								<div class="wpfs-bar"><span style="width:<?php echo esc_attr( $wpfs_p ); ?>%; background: <?php echo esc_attr( $wpfs_dev_meta[ $wpfs_k ][1] ); ?>"></span></div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
				<?php
				$wpfs_unknown = $wpfs_lifetime - $wpfs_dev_total;
				if ( $wpfs_unknown > 0 ) {
					echo '<p class="wpfs-faint wpfs-mt">' . esc_html( sprintf( /* translators: %s: count */ _n( '%s submission had no detectable device.', '%s submissions had no detectable device.', $wpfs_unknown, 'ignizee-form-builder' ), number_format_i18n( $wpfs_unknown ) ) ) . '</p>';
				}
			}
			WPFS_Admin::card_close();
			?>
		</aside>
	</div>
</div>
