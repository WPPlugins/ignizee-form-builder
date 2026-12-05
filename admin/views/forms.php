<?php
/**
 * Forms Manager (page: wpfs-forms).
 *
 * Included from WPFS_Admin::render(); use static helpers only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only GET filters.
$wpfs_status = sanitize_key( wpfs_get_param( 'status', 'all' ) );
if ( ! in_array( $wpfs_status, array( 'all', 'published', 'draft', 'trash' ), true ) ) {
	$wpfs_status = 'all';
}
$wpfs_search   = sanitize_text_field( wpfs_get_param( 's', '' ) );
$wpfs_paged    = max( 1, absint( wpfs_get_param( 'paged', 1 ) ) );
$wpfs_per_page = 10;
// phpcs:enable

$wpfs_counts     = WPFS_Forms::count_by_status();
$wpfs_entry_by   = WPFS_Entries::counts_by_form();
$wpfs_can_create = current_user_can( 'wpfs_create_forms' );
$wpfs_can_delete = current_user_can( 'wpfs_delete_forms' );

/* ---------- KPIs (real data only) ---------- */
$wpfs_total_entries = WPFS_Entries::count();
$wpfs_now_ts        = time();
$wpfs_last30        = WPFS_Entries::count( array( 'since' => gmdate( 'Y-m-d H:i:s', $wpfs_now_ts - 30 * DAY_IN_SECONDS ) ) );
$wpfs_prev30        = WPFS_Entries::count(
	array(
		'since' => gmdate( 'Y-m-d H:i:s', $wpfs_now_ts - 60 * DAY_IN_SECONDS ),
		'until' => gmdate( 'Y-m-d H:i:s', $wpfs_now_ts - 30 * DAY_IN_SECONDS ),
	)
);

$wpfs_pub_views   = 0;
$wpfs_pub_entries = 0;
foreach ( WPFS_Forms::query( array( 'status' => 'published' ) ) as $wpfs_f ) {
	$wpfs_pub_views   += $wpfs_f->views;
	$wpfs_pub_entries += isset( $wpfs_entry_by[ $wpfs_f->id ] ) ? $wpfs_entry_by[ $wpfs_f->id ]['total'] : 0;
}
$wpfs_conv = $wpfs_pub_views ? wpfs_percent( $wpfs_pub_entries, $wpfs_pub_views ) : null;


/* ---------- Table data ---------- */
$wpfs_all_rows = WPFS_Forms::query(
	array(
		'status' => $wpfs_status,
		'search' => $wpfs_search,
	)
);
$wpfs_total_rows = count( $wpfs_all_rows );
$wpfs_pages      = max( 1, (int) ceil( $wpfs_total_rows / $wpfs_per_page ) );
$wpfs_paged      = min( $wpfs_paged, $wpfs_pages );
$wpfs_rows       = array_slice( $wpfs_all_rows, ( $wpfs_paged - 1 ) * $wpfs_per_page, $wpfs_per_page );

/* ---------- Header ---------- */
$wpfs_actions = '';
if ( $wpfs_can_create ) {
	$wpfs_actions .= '<button type="button" class="wpfs-btn wpfs-btn--secondary" data-modal-open="#wpfs-import-modal">' . wpfs_icon( 'swap_horiz' ) . esc_html__( 'Import JSON', 'ignizee-form-builder' ) . '</button>';
	$wpfs_actions .= '<a class="wpfs-btn wpfs-btn--secondary" href="' . esc_url( wpfs_admin_url( 'wpfs-templates' ) ) . '">' . wpfs_icon( 'grid_view' ) . esc_html__( 'Templates', 'ignizee-form-builder' ) . '</a>';
	$wpfs_actions .= '<a class="wpfs-btn" href="' . esc_url( wpfs_admin_url( 'wpfs-templates' ) ) . '">' . wpfs_icon( 'add' ) . esc_html__( 'Add New Form', 'ignizee-form-builder' ) . '</a>';
}
?>
<div class="wpfsa-forms">
	<div class="wpfs-head">
		<div class="wpfs-head__main">
			<h1 class="wpfs-title wpfsa-title-inline"><?php esc_html_e( 'All Forms', 'ignizee-form-builder' ); ?>
				<?php echo wp_kses( wpfs_badge( sprintf( /* translators: %s: count */ __( '%s Total', 'ignizee-form-builder' ), number_format_i18n( $wpfs_counts['all'] ) ), 'neutral' ), wpfs_allowed_html() ); ?>
			</h1>
			<p class="wpfs-subtitle"><?php esc_html_e( 'Manage schema-driven forms, shortcode deployment and pipeline telemetry.', 'ignizee-form-builder' ); ?></p>
		</div>
		<?php if ( $wpfs_actions ) : ?>
			<div class="wpfs-head__actions"><?php echo wp_kses( $wpfs_actions, wpfs_allowed_html() ); ?></div>
		<?php endif; ?>
	</div>

	<div class="wpfs-grid wpfs-grid--3 wpfs-mb">
		<?php
		$wpfs_delta = '';
		if ( $wpfs_prev30 ) {
			$wpfs_pct   = round( ( $wpfs_last30 - $wpfs_prev30 ) / $wpfs_prev30 * 100, 1 );
			$wpfs_delta = '<span class="wpfs-delta wpfs-delta--' . ( $wpfs_pct > 0 ? 'up' : ( $wpfs_pct < 0 ? 'down' : 'flat' ) ) . '">' . wpfs_icon( $wpfs_pct >= 0 ? 'trending_up' : 'trending_down' ) . esc_html( ( $wpfs_pct > 0 ? '+' : '' ) . number_format_i18n( $wpfs_pct, 1 ) . '%' ) . '</span>';
		}
		WPFS_Admin::stat(
			array(
				'label' => __( 'Total Submissions', 'ignizee-form-builder' ),
				'value' => number_format_i18n( $wpfs_total_entries ),
				'icon'  => 'mark_email_unread',
				'delta' => $wpfs_delta,
				/* translators: 1: last 30 days count, 2: previous 30 days count */
				'foot'  => sprintf( __( '%1$s in the last 30 days vs %2$s in the prior 30', 'ignizee-form-builder' ), number_format_i18n( $wpfs_last30 ), number_format_i18n( $wpfs_prev30 ) ),
			)
		);
		WPFS_Admin::stat(
			array(
				'label'    => __( 'Avg. Conversion Rate', 'ignizee-form-builder' ),
				'value'    => null === $wpfs_conv ? '—' : number_format_i18n( $wpfs_conv, 1 ) . '%',
				'icon'     => 'query_stats',
				'foot'     => $wpfs_pub_views
					/* translators: 1: entries, 2: views */
					? sprintf( __( '%1$s entries from %2$s views on published forms', 'ignizee-form-builder' ), number_format_i18n( $wpfs_pub_entries ), number_format_i18n( $wpfs_pub_views ) )
					: __( 'No form views recorded yet', 'ignizee-form-builder' ),
				'progress' => null === $wpfs_conv ? null : min( 100, $wpfs_conv ),
				'tone'     => 'slate',
			)
		);
		WPFS_Admin::stat(
			array(
				'label'  => __( 'Active Forms', 'ignizee-form-builder' ),
				'value'  => number_format_i18n( $wpfs_counts['published'] ),
				'suffix' => '/ ' . number_format_i18n( $wpfs_counts['all'] ),
				'icon'   => 'toggle_on',
				/* translators: 1: drafts, 2: trashed */
				'foot'   => sprintf( __( '%1$s drafts, %2$s in trash', 'ignizee-form-builder' ), number_format_i18n( $wpfs_counts['draft'] ), number_format_i18n( $wpfs_counts['trash'] ) ),
				'tone'   => 'green',
			)
		);
		?>
	</div>

	<?php if ( ! $wpfs_counts['all'] && ! $wpfs_counts['trash'] ) : ?>
		<section class="wpfs-card">
			<?php
			WPFS_Admin::empty_state(
				'dynamic_form',
				__( 'No forms yet', 'ignizee-form-builder' ),
				__( 'Start from a production-ready blueprint in the Template Hub or create a blank form.', 'ignizee-form-builder' ),
				$wpfs_can_create ? '<a class="wpfs-btn" href="' . esc_url( wpfs_admin_url( 'wpfs-templates' ) ) . '">' . wpfs_icon( 'auto_stories' ) . esc_html__( 'Open Template Hub', 'ignizee-form-builder' ) . '</a>' : ''
			);
			?>
		</section>
	<?php else : ?>
		<section class="wpfs-card wpfs-card--flush wpfsa-forms-table">
			<div class="wpfs-card__body">
				<div class="wpfs-toolbar">
					<nav class="wpfs-filter-tabs">
						<?php
						$wpfs_tabs = array(
							'all'       => __( 'All', 'ignizee-form-builder' ),
							'published' => __( 'Published', 'ignizee-form-builder' ),
							'draft'     => __( 'Drafts', 'ignizee-form-builder' ),
							'trash'     => __( 'Trash', 'ignizee-form-builder' ),
						);
						foreach ( $wpfs_tabs as $wpfs_key => $wpfs_label ) {
							$wpfs_url = wpfs_admin_url( 'wpfs-forms', array_filter( array( 'status' => 'all' === $wpfs_key ? '' : $wpfs_key, 's' => $wpfs_search ) ) );
							echo '<a href="' . esc_url( $wpfs_url ) . '" class="' . ( $wpfs_key === $wpfs_status ? 'is-active' : '' ) . '">' . esc_html( $wpfs_label ) . ' (' . esc_html( number_format_i18n( $wpfs_counts[ $wpfs_key ] ) ) . ')</a>';
						}
						?>
					</nav>
					<span class="wpfs-toolbar__spacer"></span>
					<form method="get" class="wpfs-search" role="search">
						<input type="hidden" name="page" value="wpfs-forms">
<?php echo wpfs_view_nonce_field(); // phpcs:ignore WordPress.Security.EscapeOutput -- core nonce field markup. ?>
						<?php if ( 'all' !== $wpfs_status ) : ?>
							<input type="hidden" name="status" value="<?php echo esc_attr( $wpfs_status ); ?>">
						<?php endif; ?>
						<?php echo wp_kses( wpfs_icon( 'search' ), wpfs_allowed_html() ); ?>
						<input class="wpfs-input" type="search" name="s" value="<?php echo esc_attr( $wpfs_search ); ?>" placeholder="<?php esc_attr_e( 'Search forms by name or ID…', 'ignizee-form-builder' ); ?>">
					</form>
				</div>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wpfsa-bulk-form">
					<?php WPFS_Admin::form_fields( 'forms_bulk' ); ?>
					<div class="wpfs-toolbar">
						<?php
						$wpfs_bulk = array( '' => __( 'Bulk Actions', 'ignizee-form-builder' ) );
						if ( 'trash' === $wpfs_status ) {
							if ( $wpfs_can_delete ) {
								$wpfs_bulk['restore'] = __( 'Restore', 'ignizee-form-builder' );
								$wpfs_bulk['delete']  = __( 'Delete permanently', 'ignizee-form-builder' );
							}
						} else {
							$wpfs_bulk['publish'] = __( 'Publish', 'ignizee-form-builder' );
							$wpfs_bulk['draft']   = __( 'Move to draft', 'ignizee-form-builder' );
							if ( $wpfs_can_delete ) {
								$wpfs_bulk['trash'] = __( 'Move to trash', 'ignizee-form-builder' );
							}
						}
						echo wp_kses( WPFS_Admin::select( 'bulk_action', $wpfs_bulk, '', 'aria-label="' . esc_attr__( 'Bulk actions', 'ignizee-form-builder' ) . '"' ), wpfs_allowed_html() );
						?>
						<button type="submit" class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" data-bulk-apply><?php esc_html_e( 'Apply', 'ignizee-form-builder' ); ?></button>
						<span class="wpfs-toolbar__spacer"></span>
						<span class="wpfs-faint">
							<?php
							if ( $wpfs_total_rows ) {
								/* translators: 1: first row, 2: last row, 3: total */
								echo esc_html( sprintf( __( 'Showing %1$d–%2$d of %3$d forms', 'ignizee-form-builder' ), ( $wpfs_paged - 1 ) * $wpfs_per_page + 1, min( $wpfs_total_rows, $wpfs_paged * $wpfs_per_page ), $wpfs_total_rows ) );
							}
							?>
						</span>
					</div>

					<?php if ( ! $wpfs_rows ) : ?>
						<?php
						WPFS_Admin::empty_state(
							'search_off',
							$wpfs_search ? __( 'No forms match your search', 'ignizee-form-builder' ) : __( 'Nothing here', 'ignizee-form-builder' ),
							$wpfs_search ? __( 'Try a different title or form ID.', 'ignizee-form-builder' ) : __( 'No forms have this status.', 'ignizee-form-builder' )
						);
						?>
					<?php else : ?>
						<div class="wpfs-table-wrap">
							<table class="wpfs-table wpfsa-table">
								<thead>
									<tr>
										<th class="wpfsa-col-check"><input type="checkbox" data-check-all=".wpfsa-form-check" aria-label="<?php esc_attr_e( 'Select all', 'ignizee-form-builder' ); ?>"></th>
										<th><?php esc_html_e( 'Form Title & Details', 'ignizee-form-builder' ); ?></th>
										<th><?php esc_html_e( 'Shortcode', 'ignizee-form-builder' ); ?></th>
										<th><?php esc_html_e( 'Live Status', 'ignizee-form-builder' ); ?></th>
										<th><?php esc_html_e( 'Submissions', 'ignizee-form-builder' ); ?></th>
										<th><?php esc_html_e( 'Conversion Rate', 'ignizee-form-builder' ); ?></th>
										<th><?php esc_html_e( 'Last Modified', 'ignizee-form-builder' ); ?></th>
										<th class="wpfs-right"><?php esc_html_e( 'Actions', 'ignizee-form-builder' ); ?></th>
									</tr>
								</thead>
								<tbody>
								<?php
								foreach ( $wpfs_rows as $wpfs_form ) :
									$wpfs_access  = WPFS_Roles::can_access_form( $wpfs_form->id );
									$wpfs_total   = isset( $wpfs_entry_by[ $wpfs_form->id ] ) ? $wpfs_entry_by[ $wpfs_form->id ]['total'] : 0;
									$wpfs_unread  = isset( $wpfs_entry_by[ $wpfs_form->id ] ) ? $wpfs_entry_by[ $wpfs_form->id ]['unread'] : 0;
									$wpfs_rate    = $wpfs_form->views ? wpfs_percent( $wpfs_total, $wpfs_form->views ) : null;
									$wpfs_notes   = WPFS_Admin_Forms::form_notes( $wpfs_form );
									$wpfs_short   = WPFS_Forms::shortcode( $wpfs_form->id );
									$wpfs_is_live = 'published' === $wpfs_form->status;
									$wpfs_fid     = array( 'form_id' => $wpfs_form->id );
									?>
									<tr>
										<td class="wpfsa-col-check"><input type="checkbox" class="wpfsa-form-check" name="ids[]" value="<?php echo esc_attr( $wpfs_form->id ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: title */ __( 'Select %s', 'ignizee-form-builder' ), $wpfs_form->title ) ); ?>" <?php disabled( ! $wpfs_access ); ?>></td>
										<td class="wpfsa-col-title">
											<div class="wpfs-flex wpfs-flex--wrap">
												<?php if ( $wpfs_access && 'trash' !== $wpfs_form->status ) : ?>
													<a class="wpfs-table__title" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-builder', $wpfs_fid ) ); ?>"><?php echo esc_html( $wpfs_form->title ); ?></a>
												<?php else : ?>
													<span class="wpfs-table__title"><?php echo esc_html( $wpfs_form->title ); ?></span>
												<?php endif; ?>
												<span class="wpfs-chip"><?php echo esc_html( sprintf( /* translators: %d: id */ __( 'ID: %d', 'ignizee-form-builder' ), $wpfs_form->id ) ); ?></span>
											</div>
											<div class="wpfs-table__sub">
												<?php echo esc_html( implode( ' • ', $wpfs_notes ) ); ?>
											</div>
											<?php if ( 'draft' === $wpfs_form->status ) : ?>
												<div class="wpfs-mt-sm"><?php echo wp_kses( wpfs_badge( __( 'Unpublished Draft', 'ignizee-form-builder' ), 'neutral' ), wpfs_allowed_html() ); ?></div>
											<?php elseif ( 'trash' === $wpfs_form->status ) : ?>
												<div class="wpfs-mt-sm"><?php echo wp_kses( wpfs_badge( __( 'In Trash', 'ignizee-form-builder' ), 'danger' ), wpfs_allowed_html() ); ?></div>
											<?php endif; ?>
										</td>
										<td>
											<button type="button" class="wpfs-copy" data-copy="<?php echo esc_attr( $wpfs_short ); ?>" title="<?php esc_attr_e( 'Copy shortcode', 'ignizee-form-builder' ); ?>"><code><?php echo esc_html( $wpfs_short ); ?></code><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?></button>
										</td>
										<td>
											<?php if ( 'trash' === $wpfs_form->status ) : ?>
												<span class="wpfs-faint">—</span>
											<?php else : ?>
												<label class="wpfs-live">
													<span class="wpfs-switch"><input type="checkbox" data-status-toggle="<?php echo esc_attr( $wpfs_form->id ); ?>" <?php checked( $wpfs_is_live ); ?> <?php disabled( ! $wpfs_access ); ?> aria-label="<?php esc_attr_e( 'Toggle live status', 'ignizee-form-builder' ); ?>"><span></span></span>
													<span data-status-label><?php echo $wpfs_is_live ? esc_html__( 'Live', 'ignizee-form-builder' ) : esc_html__( 'Draft', 'ignizee-form-builder' ); ?></span>
												</label>
											<?php endif; ?>
										</td>
										<td class="wpfs-nowrap">
											<span class="wpfsa-num"><?php echo esc_html( number_format_i18n( $wpfs_total ) ); ?></span>
											<?php if ( $wpfs_unread ) : ?>
												<a class="wpfsa-unread" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-entries', array( 'form_id' => $wpfs_form->id, 'status' => 'unread', 'range' => 'all' ) ) ); ?>"><?php echo esc_html( sprintf( /* translators: %s: count */ __( '%s unread', 'ignizee-form-builder' ), number_format_i18n( $wpfs_unread ) ) ); ?></a>
											<?php endif; ?>
										</td>
										<td class="wpfs-nowrap">
											<?php if ( null === $wpfs_rate ) : ?>
												<span class="wpfs-faint">—</span>
												<div class="wpfs-table__sub"><?php esc_html_e( 'No views yet', 'ignizee-form-builder' ); ?></div>
											<?php else : ?>
												<div class="wpfs-flex">
													<span class="wpfsa-num"><?php echo esc_html( number_format_i18n( $wpfs_rate, 1 ) . '%' ); ?></span>
													<?php echo wp_kses( WPFS_Admin::sparkline( WPFS_Entries::daily_series( $wpfs_form->id, 14 ) ), wpfs_allowed_html() ); ?>
												</div>
												<div class="wpfs-table__sub"><?php echo esc_html( sprintf( /* translators: %s: views */ _n( '%s view', '%s views', $wpfs_form->views, 'ignizee-form-builder' ), number_format_i18n( $wpfs_form->views ) ) ); ?> · <?php esc_html_e( '14d trend', 'ignizee-form-builder' ); ?></div>
											<?php endif; ?>
										</td>
										<td class="wpfs-nowrap wpfs-muted" title="<?php echo esc_attr( get_date_from_gmt( $wpfs_form->updated_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?>"><?php echo esc_html( wpfs_time_ago( $wpfs_form->updated_at ) ); ?></td>
										<td>
											<div class="wpfs-table__actions">
											<?php if ( $wpfs_access ) : ?>
												<?php if ( 'trash' === $wpfs_form->status ) : ?>
													<?php if ( $wpfs_can_delete ) : ?>
														<a class="wpfs-btn wpfs-btn--icon" href="<?php echo esc_url( WPFS_Admin::action_url( 'form_restore', $wpfs_fid ) ); ?>" title="<?php esc_attr_e( 'Restore', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Restore', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'restore_from_trash' ), wpfs_allowed_html() ); ?></a>
														<a class="wpfs-btn wpfs-btn--icon wpfsa-danger" href="<?php echo esc_url( WPFS_Admin::action_url( 'form_delete', $wpfs_fid ) ); ?>" data-confirm="<?php esc_attr_e( 'Permanently delete this form and all of its entries? This cannot be undone.', 'ignizee-form-builder' ); ?>" title="<?php esc_attr_e( 'Delete permanently', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Delete permanently', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'delete_forever' ), wpfs_allowed_html() ); ?></a>
													<?php endif; ?>
												<?php else : ?>
													<a class="wpfs-btn wpfs-btn--icon" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-builder', $wpfs_fid ) ); ?>" title="<?php esc_attr_e( 'Edit', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Edit', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'edit' ), wpfs_allowed_html() ); ?></a>
													<?php if ( current_user_can( 'wpfs_view_entries' ) ) : ?>
														<a class="wpfs-btn wpfs-btn--icon" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-entries', $wpfs_fid ) ); ?>" title="<?php esc_attr_e( 'Entries', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Entries', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'inbox' ), wpfs_allowed_html() ); ?></a>
													<?php endif; ?>
													<a class="wpfs-btn wpfs-btn--icon" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-form-settings', $wpfs_fid ) ); ?>" title="<?php esc_attr_e( 'Settings & Logic', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Settings & Logic', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'settings' ), wpfs_allowed_html() ); ?></a>
													<a class="wpfs-btn wpfs-btn--icon" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-styler', $wpfs_fid ) ); ?>" title="<?php esc_attr_e( 'Style', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Style', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'palette' ), wpfs_allowed_html() ); ?></a>
													<?php if ( $wpfs_can_create ) : ?>
														<a class="wpfs-btn wpfs-btn--icon" href="<?php echo esc_url( WPFS_Admin::action_url( 'form_duplicate', $wpfs_fid ) ); ?>" title="<?php esc_attr_e( 'Duplicate', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Duplicate', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?></a>
													<?php endif; ?>
													<a class="wpfs-btn wpfs-btn--icon" href="<?php echo esc_url( WPFS_Admin::action_url( 'form_export', $wpfs_fid ) ); ?>" title="<?php esc_attr_e( 'Export JSON', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Export JSON', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'data_object' ), wpfs_allowed_html() ); ?></a>
													<?php if ( $wpfs_can_delete ) : ?>
														<a class="wpfs-btn wpfs-btn--icon wpfsa-danger" href="<?php echo esc_url( WPFS_Admin::action_url( 'form_trash', $wpfs_fid ) ); ?>" title="<?php esc_attr_e( 'Move to trash', 'ignizee-form-builder' ); ?>" aria-label="<?php esc_attr_e( 'Move to trash', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'delete' ), wpfs_allowed_html() ); ?></a>
													<?php endif; ?>
												<?php endif; ?>
											<?php else : ?>
												<span class="wpfs-faint" title="<?php esc_attr_e( 'Restricted by form-level access rules', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'lock' ), wpfs_allowed_html() ); ?></span>
											<?php endif; ?>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</form>

				<div class="wpfs-table-foot">
					<span><?php esc_html_e( 'Bulk actions affect all selected rows.', 'ignizee-form-builder' ); ?></span>
					<?php WPFS_Admin::pagination( $wpfs_total_rows, $wpfs_per_page, $wpfs_paged ); ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php
	/* ---------- Starter blueprints ---------- */
	if ( $wpfs_can_create ) :
		$wpfs_all_tpl  = WPFS_Templates::all();
		$wpfs_featured = array();
		foreach ( array( 'simple-contact', 'multistep-qualifier', 'stripe-checkout', 'appointment' ) as $wpfs_slug ) {
			if ( isset( $wpfs_all_tpl[ $wpfs_slug ] ) ) {
				$wpfs_featured[ $wpfs_slug ] = $wpfs_all_tpl[ $wpfs_slug ];
			}
		}
		foreach ( $wpfs_all_tpl as $wpfs_slug => $wpfs_tpl ) {
			if ( count( $wpfs_featured ) >= 4 ) {
				break;
			}
			if ( ! isset( $wpfs_featured[ $wpfs_slug ] ) ) {
				$wpfs_featured[ $wpfs_slug ] = $wpfs_tpl;
			}
		}
		$wpfs_cats = WPFS_Templates::categories();
		?>
		<div class="wpfsa-section-head">
			<h2><?php echo wp_kses( wpfs_icon( 'auto_stories' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Starter Blueprints & Accelerators', 'ignizee-form-builder' ); ?></h2>
			<a href="<?php echo esc_url( wpfs_admin_url( 'wpfs-templates' ) ); ?>" class="wpfsa-link-strong">
				<?php echo esc_html( sprintf( /* translators: %d: count */ __( 'Explore Template Hub (%d)', 'ignizee-form-builder' ), count( $wpfs_all_tpl ) ) ); ?><?php echo wp_kses( wpfs_icon( 'arrow_forward' ), wpfs_allowed_html() ); ?>
			</a>
		</div>
		<div class="wpfs-grid wpfs-grid--4">
			<?php foreach ( $wpfs_featured as $wpfs_slug => $wpfs_tpl ) : ?>
				<article class="wpfs-tpl wpfsa-blueprint">
					<div class="wpfs-tpl__preview">
						<div class="wpfs-tpl__preview-top">
							<span><?php echo esc_html( isset( $wpfs_cats[ $wpfs_tpl['category'] ] ) ? $wpfs_cats[ $wpfs_tpl['category'] ] : '' ); ?></span>
							<?php if ( ! empty( $wpfs_tpl['badge'] ) ) : ?>
								<?php echo wp_kses( wpfs_badge( $wpfs_tpl['badge'], 'dark' ), wpfs_allowed_html() ); ?>
							<?php endif; ?>
						</div>
						<?php echo wp_kses( WPFS_Admin_Forms::template_preview( $wpfs_tpl, 2 ), wpfs_allowed_html() ); ?>
					</div>
					<div class="wpfs-tpl__body">
						<h3><?php echo esc_html( $wpfs_tpl['title'] ); ?></h3>
						<p><?php echo esc_html( $wpfs_tpl['desc'] ); ?></p>
					</div>
					<form class="wpfsa-blueprint__foot" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<?php WPFS_Admin::form_fields( 'template_install' ); ?>
						<input type="hidden" name="template" value="<?php echo esc_attr( $wpfs_slug ); ?>">
						<span class="wpfs-label-sm"><?php echo esc_html( sprintf( /* translators: %d: count */ _n( '%d form block', '%d form blocks', WPFS_Templates::count_inputs( $wpfs_tpl ), 'ignizee-form-builder' ), WPFS_Templates::count_inputs( $wpfs_tpl ) ) ); ?></span>
						<button type="submit" class="wpfs-link-btn"><?php esc_html_e( 'Use Blueprint', 'ignizee-form-builder' ); ?><?php echo wp_kses( wpfs_icon( 'chevron_right' ), wpfs_allowed_html() ); ?></button>
					</form>
				</article>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php WPFS_Admin_Forms::import_modal(); ?>
</div>
