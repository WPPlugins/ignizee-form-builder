<?php
/**
 * Forms Manager + Template Hub handlers: bulk/row actions, template install,
 * blank form creation, JSON import/export, and shared view helpers.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Admin_Forms {

	const EXPORT_FORMAT = 'formforge/forms';
	const MAX_IMPORT_BYTES = 5242880; // 5 MB
	const MAX_IMPORT_FORMS = 200;

	public static function init() {
		$actions = array(
			'forms_bulk'        => 'handle_bulk',
			'form_duplicate'    => 'handle_duplicate',
			'form_trash'        => 'handle_trash',
			'form_restore'      => 'handle_restore',
			'form_delete'       => 'handle_delete',
			'form_export'       => 'handle_export',
			'forms_export_all'  => 'handle_export_all',
			'forms_import'      => 'handle_import',
			'template_install'  => 'handle_template_install',
			'form_create_blank' => 'handle_create_blank',
		);
		foreach ( $actions as $do => $method ) {
			add_action( 'wpfs_admin_action_' . $do, array( __CLASS__, $method ) );
		}
		add_action( 'wpfs_admin_enqueue', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Page-specific assets for the Forms / Templates / Entries screens.
	 */
	public static function enqueue( $page ) {
		if ( ! in_array( $page, array( 'wpfs-forms', 'wpfs-templates', 'wpfs-entries' ), true ) ) {
			return;
		}
		wp_enqueue_style( 'wpfs-admin-a', WPFS_URL . 'assets/css/admin-a.css', array( 'wpfs-admin' ), WPFS_VERSION );
		wp_enqueue_script( 'wpfs-admin-a', WPFS_URL . 'assets/js/admin-a.js', array( 'jquery', 'wpfs-admin' ), WPFS_VERSION, true );
		wp_localize_script(
			'wpfs-admin-a',
			'WPFSAdminA',
			array(
				'i18n' => array(
					'selectRows'   => __( 'Select at least one row first.', 'ignizee-form-builder' ),
					'selectAction' => __( 'Choose a bulk action first.', 'ignizee-form-builder' ),
					'confirmBulk'  => __( 'This cannot be undone. Continue?', 'ignizee-form-builder' ),
					'starred'      => __( 'Starred', 'ignizee-form-builder' ),
					'unstarred'    => __( 'Star removed', 'ignizee-form-builder' ),
				),
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * Requested form ids (POST ids[] or GET form_id) filtered by per-form access.
	 */
	private static function requested_ids( $cap ) {
		check_admin_referer( 'wpfs_admin' );
		$ids = array();
		if ( isset( $_REQUEST['ids'] ) ) { // phpcs:ignore
			$ids = array_map( 'absint', (array) wp_unslash( $_REQUEST['ids'] ) ); // phpcs:ignore
		} elseif ( isset( $_REQUEST['form_id'] ) ) { // phpcs:ignore
			$ids = array( absint( $_REQUEST['form_id'] ) ); // phpcs:ignore
		}
		$ids = array_values( array_unique( array_filter( $ids ) ) );
		return array_values(
			array_filter(
				$ids,
				function ( $id ) use ( $cap ) {
					return WPFS_Roles::can_access_form( $id, $cap );
				}
			)
		);
	}

	private static function redirect( $url ) {
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Portable representation of a form for JSON export.
	 */
	public static function export_item( $form ) {
		return array(
			'title'    => $form->title,
			'status'   => $form->status,
			'fields'   => $form->fields,
			'settings' => $form->settings,
			'styles'   => $form->styles,
		);
	}

	private static function stream_json( $filename, array $forms ) {
		$payload = array(
			'format'      => self::EXPORT_FORMAT,
			'version'     => WPFS_VERSION,
			'exported_at' => gmdate( 'c' ),
			'site'        => home_url( '/' ),
			'forms'       => array_map( array( __CLASS__, 'export_item' ), $forms ),
		);
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON file download, not HTML.
		exit;
	}

	/**
	 * Short descriptors for the forms table subline.
	 */
	public static function form_notes( $form ) {
		$notes  = array();
		$inputs = WPFS_Forms::input_fields( $form );
		/* translators: %d: number of fields */
		$notes[] = sprintf( _n( '%d field', '%d fields', count( $inputs ), 'ignizee-form-builder' ), count( $inputs ) );
		$steps = 0;
		$logic = false;
		$files = false;
		foreach ( (array) $form->fields as $field ) {
			if ( isset( $field['type'] ) && 'step' === $field['type'] ) {
				$steps++;
			}
			if ( isset( $field['type'] ) && 'file' === $field['type'] ) {
				$files = true;
			}
			if ( ! empty( $field['logic']['enabled'] ) ) {
				$logic = true;
			}
		}
		if ( $steps ) {
			$notes[] = __( 'Multi-step', 'ignizee-form-builder' );
		}
		if ( $logic ) {
			$notes[] = __( 'Conditional logic on', 'ignizee-form-builder' );
		}
		if ( $files ) {
			$notes[] = __( 'File uploads', 'ignizee-form-builder' );
		}
		if ( ! empty( $form->settings['payment']['enabled'] ) ) {
			$notes[] = __( 'Payments', 'ignizee-form-builder' );
		}
		return $notes;
	}

	/**
	 * Human labels for template capability slugs.
	 */
	public static function cap_labels() {
		return array(
			'multipage' => array( __( 'Multi-Page', 'ignizee-form-builder' ), 'view_week' ),
			'logic'     => array( __( 'Conditional Logic', 'ignizee-form-builder' ), 'account_tree' ),
			'stripe'    => array( __( 'Stripe Payments', 'ignizee-form-builder' ), 'credit_card' ),
			'uploads'   => array( __( 'File Uploads', 'ignizee-form-builder' ), 'upload_file' ),
		);
	}

	/**
	 * Mini mock preview of a template built from its first input fields.
	 */
	public static function template_preview( $tpl, $limit = 3 ) {
		$out   = '';
		$shown = 0;
		foreach ( $tpl['fields'] as $field ) {
			if ( $shown >= $limit ) {
				break;
			}
			if ( in_array( $field['type'], array( 'step', 'divider', 'html', 'hidden' ), true ) ) {
				continue;
			}
			$label = '' !== $field['label'] ? $field['label'] : ( 'consent' === $field['type'] ? __( 'Consent', 'ignizee-form-builder' ) : ucfirst( $field['type'] ) );
			$out  .= '<div class="wpfsa-mock">';
			$out  .= '<span class="wpfsa-mock__label">' . esc_html( wp_html_excerpt( $label, 38, '…' ) ) . ( ! empty( $field['required'] ) ? ' <i>*</i>' : '' ) . '</span>';
			switch ( $field['type'] ) {
				case 'radio':
				case 'checkbox':
					$out .= '<span class="wpfsa-mock__choices">';
					foreach ( array_slice( (array) ( isset( $field['options'] ) ? $field['options'] : array() ), 0, 4 ) as $opt ) {
						$out .= '<em>' . esc_html( wp_html_excerpt( $opt['label'], 16, '…' ) ) . '</em>';
					}
					$out .= '</span>';
					break;
				case 'select':
					$first = isset( $field['options'][0]['label'] ) ? $field['options'][0]['label'] : '';
					$out  .= '<span class="wpfsa-mock__input">' . esc_html( $first ) . wpfs_icon( 'expand_more' ) . '</span>';
					break;
				case 'file':
					$out .= '<span class="wpfsa-mock__drop">' . wpfs_icon( 'cloud_upload' ) . esc_html( strtoupper( str_replace( ',', ' · ', isset( $field['file_types'] ) ? $field['file_types'] : '' ) ) ) . '</span>';
					break;
				case 'rating':
					$out .= '<span class="wpfsa-mock__stars">' . str_repeat( wpfs_icon( 'star' ), max( 1, min( 10, isset( $field['max'] ) ? (int) $field['max'] : 5 ) ) ) . '</span>';
					break;
				case 'textarea':
					$out .= '<span class="wpfsa-mock__input wpfsa-mock__input--area">' . esc_html( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ) . '</span>';
					break;
				case 'consent':
					$out .= '<span class="wpfsa-mock__check"><b></b>' . esc_html__( 'I agree', 'ignizee-form-builder' ) . '</span>';
					break;
				case 'payment':
					$out .= '<span class="wpfsa-mock__input">' . esc_html( isset( $field['amount'] ) ? number_format_i18n( (float) $field['amount'], 2 ) : '' ) . wpfs_icon( 'payments' ) . '</span>';
					break;
				case 'date':
					$out .= '<span class="wpfsa-mock__input">' . wpfs_icon( 'calendar_month' ) . '</span>';
					break;
				default:
					$out .= '<span class="wpfsa-mock__input">' . esc_html( isset( $field['placeholder'] ) ? $field['placeholder'] : '' ) . '</span>';
			}
			$out .= '</div>';
			$shown++;
		}
		return $out;
	}

	/**
	 * Number of steps in a template/form field list (0 when single page).
	 */
	public static function step_count( array $fields ) {
		$breaks = 0;
		foreach ( $fields as $i => $field ) {
			if ( isset( $field['type'] ) && 'step' === $field['type'] ) {
				$breaks++;
			}
		}
		if ( ! $breaks ) {
			return 0;
		}
		// A leading step break labels the first page rather than adding a page.
		$first = reset( $fields );
		return ( isset( $first['type'] ) && 'step' === $first['type'] ) ? $breaks : $breaks + 1;
	}

	/**
	 * Shared "Import JSON" modal (Forms Manager + Template Hub).
	 */
	public static function import_modal() {
		if ( ! current_user_can( 'wpfs_create_forms' ) ) {
			return;
		}
		?>
		<div class="wpfs-modal" id="wpfs-import-modal" hidden>
			<form class="wpfs-modal__dialog" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<?php WPFS_Admin::form_fields( 'forms_import' ); ?>
				<div class="wpfs-modal__head">
					<h2><?php esc_html_e( 'Import Form JSON', 'ignizee-form-builder' ); ?></h2>
					<button type="button" class="wpfs-btn wpfs-btn--ghost wpfs-btn--icon" data-modal-close aria-label="<?php esc_attr_e( 'Close', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'close' ), wpfs_allowed_html() ); ?></button>
				</div>
				<div class="wpfs-modal__body wpfs-stack">
					<p class="wpfs-muted"><?php esc_html_e( 'Upload a .json file exported from FormForge, a single form object ({title, fields, settings, styles}) or an array of them. Imported forms are created as drafts.', 'ignizee-form-builder' ); ?></p>
					<label class="wpfsa-dropzone">
						<?php echo wp_kses( wpfs_icon( 'upload_file' ), wpfs_allowed_html() ); ?>
						<strong><?php esc_html_e( 'Choose a JSON file', 'ignizee-form-builder' ); ?></strong>
						<span class="wpfs-faint"><?php echo esc_html( sprintf( /* translators: %s: size */ __( 'Max %s', 'ignizee-form-builder' ), size_format( self::MAX_IMPORT_BYTES ) ) ); ?></span>
						<input type="file" name="wpfs_import" accept=".json,application/json" required>
					</label>
				</div>
				<div class="wpfs-modal__foot">
					<button type="button" class="wpfs-btn wpfs-btn--secondary" data-modal-close><?php esc_html_e( 'Cancel', 'ignizee-form-builder' ); ?></button>
					<button type="submit" class="wpfs-btn"><?php echo wp_kses( wpfs_icon( 'upload' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Import Forms', 'ignizee-form-builder' ); ?></button>
				</div>
			</form>
		</div>
		<?php
	}

	/* ------------------------------------------------------------------
	 * Handlers
	 * ------------------------------------------------------------------ */

	public static function handle_bulk() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( 'wpfs_edit_forms' );
		$action = isset( $_POST['bulk_action'] ) ? sanitize_key( $_POST['bulk_action'] ) : ''; // phpcs:ignore
		$map    = array(
			'publish' => 'wpfs_edit_forms',
			'draft'   => 'wpfs_edit_forms',
			'trash'   => 'wpfs_delete_forms',
			'restore' => 'wpfs_delete_forms',
			'delete'  => 'wpfs_delete_forms',
		);
		if ( ! isset( $map[ $action ] ) ) {
			WPFS_Admin::flash( __( 'Choose a bulk action.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		WPFS_Admin::require_cap( $map[ $action ] );
		$ids = self::requested_ids( $map[ $action ] );
		if ( ! $ids ) {
			WPFS_Admin::flash( __( 'No forms selected (or you cannot edit the selected forms).', 'ignizee-form-builder' ), 'error' );
			return;
		}
		$done = 0;
		foreach ( $ids as $id ) {
			$form = WPFS_Forms::get( $id );
			if ( ! $form ) {
				continue;
			}
			switch ( $action ) {
				case 'publish':
					if ( 'trash' !== $form->status ) {
						WPFS_Forms::update( $id, array( 'status' => 'published' ) );
						$done++;
					}
					break;
				case 'draft':
					if ( 'trash' !== $form->status ) {
						WPFS_Forms::update( $id, array( 'status' => 'draft' ) );
						$done++;
					}
					break;
				case 'trash':
					WPFS_Forms::update( $id, array( 'status' => 'trash' ) );
					$done++;
					break;
				case 'restore':
					if ( 'trash' === $form->status ) {
						WPFS_Forms::update( $id, array( 'status' => 'draft' ) );
						$done++;
					}
					break;
				case 'delete':
					if ( 'trash' === $form->status ) {
						WPFS_Forms::delete( $id );
						$done++;
					}
					break;
			}
		}
		if ( 'delete' === $action && $done ) {
			wpfs_log( 'warning', 'FORM-DELETE', 'access', sprintf( 'User %s permanently deleted %d form(s): %s', wp_get_current_user()->user_login, $done, implode( ',', $ids ) ) );
		}
		$labels = array(
			/* translators: %d: number of forms */
			'publish' => __( '%d form(s) published.', 'ignizee-form-builder' ),
			/* translators: %d: number of forms */
			'draft'   => __( '%d form(s) moved to draft.', 'ignizee-form-builder' ),
			/* translators: %d: number of forms */
			'trash'   => __( '%d form(s) moved to trash.', 'ignizee-form-builder' ),
			/* translators: %d: number of forms */
			'restore' => __( '%d form(s) restored as drafts.', 'ignizee-form-builder' ),
			/* translators: %d: number of forms */
			'delete'  => __( '%d form(s) permanently deleted with their entries.', 'ignizee-form-builder' ),
		);
		WPFS_Admin::flash( sprintf( $labels[ $action ], $done ), $done ? 'success' : 'info' );
	}

	public static function handle_duplicate() {
		WPFS_Admin::require_cap( 'wpfs_create_forms' );
		$ids = self::requested_ids( 'wpfs_edit_forms' );
		if ( ! $ids ) {
			WPFS_Admin::flash( __( 'Form not found.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		$new = WPFS_Forms::duplicate( $ids[0] );
		WPFS_Admin::flash( $new ? sprintf( /* translators: %d: form id */ __( 'Form duplicated as draft #%d.', 'ignizee-form-builder' ), $new ) : __( 'Could not duplicate the form.', 'ignizee-form-builder' ), $new ? 'success' : 'error' );
	}

	public static function handle_trash() {
		WPFS_Admin::require_cap( 'wpfs_delete_forms' );
		$ids = self::requested_ids( 'wpfs_delete_forms' );
		foreach ( $ids as $id ) {
			WPFS_Forms::update( $id, array( 'status' => 'trash' ) );
		}
		WPFS_Admin::flash( $ids ? __( 'Form moved to trash.', 'ignizee-form-builder' ) : __( 'Form not found.', 'ignizee-form-builder' ), $ids ? 'success' : 'error' );
	}

	public static function handle_restore() {
		WPFS_Admin::require_cap( 'wpfs_delete_forms' );
		$ids = self::requested_ids( 'wpfs_delete_forms' );
		foreach ( $ids as $id ) {
			WPFS_Forms::update( $id, array( 'status' => 'draft' ) );
		}
		WPFS_Admin::flash( $ids ? __( 'Form restored as a draft.', 'ignizee-form-builder' ) : __( 'Form not found.', 'ignizee-form-builder' ), $ids ? 'success' : 'error' );
	}

	public static function handle_delete() {
		WPFS_Admin::require_cap( 'wpfs_delete_forms' );
		$ids  = self::requested_ids( 'wpfs_delete_forms' );
		$done = 0;
		foreach ( $ids as $id ) {
			$form = WPFS_Forms::get( $id );
			if ( $form && 'trash' === $form->status ) {
				WPFS_Forms::delete( $id );
				$done++;
			}
		}
		if ( $done ) {
			wpfs_log( 'warning', 'FORM-DELETE', 'access', sprintf( 'User %s permanently deleted form(s): %s', wp_get_current_user()->user_login, implode( ',', $ids ) ) );
		}
		WPFS_Admin::flash( $done ? __( 'Form permanently deleted.', 'ignizee-form-builder' ) : __( 'Only trashed forms can be deleted permanently.', 'ignizee-form-builder' ), $done ? 'success' : 'error' );
	}

	public static function handle_export() {
		WPFS_Admin::require_cap( 'wpfs_edit_forms' );
		$ids  = self::requested_ids( 'wpfs_edit_forms' );
		$form = $ids ? WPFS_Forms::get( $ids[0] ) : null;
		if ( ! $form ) {
			WPFS_Admin::flash( __( 'Form not found.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		self::stream_json( 'wpfs-form-' . $form->id . '-' . sanitize_title( $form->title ) . '.json', array( $form ) );
	}

	public static function handle_export_all() {
		WPFS_Admin::require_cap( 'wpfs_edit_forms' );
		$forms = array_values(
			array_filter(
				WPFS_Forms::query(),
				function ( $form ) {
					return WPFS_Roles::can_access_form( $form->id );
				}
			)
		);
		if ( ! $forms ) {
			WPFS_Admin::flash( __( 'There are no forms to export yet.', 'ignizee-form-builder' ), 'info' );
			return;
		}
		self::stream_json( 'wpfs-forms-' . gmdate( 'Y-m-d' ) . '.json', $forms );
	}

	public static function handle_template_install() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( 'wpfs_create_forms' );
		$slug = isset( $_REQUEST['template'] ) ? sanitize_key( wp_unslash( $_REQUEST['template'] ) ) : ''; // phpcs:ignore
		if ( ! WPFS_Templates::get( $slug ) ) {
			WPFS_Admin::flash( __( 'Unknown template.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		$id = WPFS_Templates::install( $slug );
		if ( ! $id ) {
			WPFS_Admin::flash( __( 'The form could not be created.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		WPFS_Admin::flash( __( 'Form created from template. Customize it, then publish.', 'ignizee-form-builder' ) );
		self::redirect( wpfs_admin_url( 'wpfs-builder', array( 'form_id' => $id ) ) );
	}

	public static function handle_create_blank() {
		WPFS_Admin::require_cap( 'wpfs_create_forms' );
		$id = WPFS_Forms::create( __( 'Untitled Form', 'ignizee-form-builder' ), array() );
		if ( ! $id ) {
			WPFS_Admin::flash( __( 'The form could not be created.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		self::redirect( wpfs_admin_url( 'wpfs-builder', array( 'form_id' => $id ) ) );
	}

	public static function handle_import() {
		check_admin_referer( 'wpfs_admin' );
		WPFS_Admin::require_cap( 'wpfs_create_forms' );
		$file = isset( $_FILES['wpfs_import'] ) ? $_FILES['wpfs_import'] : null; // phpcs:ignore
		if ( ! $file || ! isset( $file['error'], $file['tmp_name'], $file['size'] ) || is_array( $file['error'] ) ) {
			WPFS_Admin::flash( __( 'Please choose a JSON file to import.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		if ( UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
			WPFS_Admin::flash( __( 'The upload failed. Please try again.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		if ( (int) $file['size'] <= 0 || (int) $file['size'] > self::MAX_IMPORT_BYTES ) {
			WPFS_Admin::flash( sprintf( /* translators: %s: size */ __( 'The file must be a non-empty JSON file under %s.', 'ignizee-form-builder' ), size_format( self::MAX_IMPORT_BYTES ) ), 'error' );
			return;
		}
		$ext = strtolower( pathinfo( isset( $file['name'] ) ? (string) $file['name'] : '', PATHINFO_EXTENSION ) );
		if ( 'json' !== $ext ) {
			WPFS_Admin::flash( __( 'Only .json files can be imported.', 'ignizee-form-builder' ), 'error' );
			return;
		}
		$raw = file_get_contents( $file['tmp_name'] ); // phpcs:ignore
		$raw = is_string( $raw ) ? preg_replace( '/^\xEF\xBB\xBF/', '', $raw ) : '';
		$data = json_decode( $raw, true, 64 );
		if ( ! is_array( $data ) ) {
			WPFS_Admin::flash( sprintf( /* translators: %s: JSON error */ __( 'The file is not valid JSON (%s).', 'ignizee-form-builder' ), json_last_error_msg() ), 'error' );
			return;
		}

		$result = self::import_payload( $data );
		if ( is_wp_error( $result ) ) {
			WPFS_Admin::flash( $result->get_error_message(), 'error' );
			return;
		}
		list( $created, $skipped, $dropped_fields ) = $result;

		$msg = sprintf( /* translators: %d: count */ _n( '%d form imported as draft.', '%d forms imported as drafts.', count( $created ), 'ignizee-form-builder' ), count( $created ) );
		if ( $skipped ) {
			$msg .= ' ' . sprintf( /* translators: %d: count */ _n( '%d entry was skipped because it is not a valid form.', '%d entries were skipped because they are not valid forms.', $skipped, 'ignizee-form-builder' ), $skipped );
		}
		if ( $dropped_fields ) {
			$msg .= ' ' . sprintf( /* translators: %d: count */ _n( '%d field with an unknown type was dropped.', '%d fields with unknown types were dropped.', $dropped_fields, 'ignizee-form-builder' ), $dropped_fields );
		}
		wpfs_log( 'info', 'FORM-IMPORT', 'access', sprintf( 'User %s imported %d form(s) from %s', wp_get_current_user()->user_login, count( $created ), sanitize_file_name( (string) $file['name'] ) ) );
		WPFS_Admin::flash( $msg, $created ? 'success' : 'error' );
		self::redirect( wpfs_admin_url( 'wpfs-forms', array( 'status' => 'draft' ) ) );
	}

	/**
	 * Validate and create forms from decoded JSON.
	 *
	 * @return array|WP_Error array( created ids, skipped count, dropped field count )
	 */
	public static function import_payload( array $data ) {
		// Accept: export envelope {forms:[...]}, a single form object, or a list of forms.
		if ( isset( $data['forms'] ) && is_array( $data['forms'] ) ) {
			$items = $data['forms'];
		} elseif ( isset( $data['fields'] ) ) {
			$items = array( $data );
		} elseif ( ! $data || wp_is_numeric_array( $data ) ) {
			$items = $data;
		} else {
			return new WP_Error( 'wpfs_import', __( 'Unrecognised file: expected a form object with a "fields" list, an array of forms, or a FormForge export.', 'ignizee-form-builder' ) );
		}
		if ( ! $items ) {
			return new WP_Error( 'wpfs_import', __( 'The file contains no forms.', 'ignizee-form-builder' ) );
		}
		if ( count( $items ) > self::MAX_IMPORT_FORMS ) {
			return new WP_Error( 'wpfs_import', sprintf( /* translators: %d: max */ __( 'Too many forms in one file (max %d).', 'ignizee-form-builder' ), self::MAX_IMPORT_FORMS ) );
		}

		$created = array();
		$skipped = 0;
		$dropped = 0;
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) || ! isset( $item['fields'] ) || ! is_array( $item['fields'] ) ) {
				$skipped++;
				continue;
			}
			if ( isset( $item['title'] ) && ! is_scalar( $item['title'] ) ) {
				$skipped++;
				continue;
			}
			if ( ( isset( $item['settings'] ) && ! is_array( $item['settings'] ) ) || ( isset( $item['styles'] ) && ! is_array( $item['styles'] ) ) ) {
				$skipped++;
				continue;
			}
			$fields = array_values( array_filter( $item['fields'], 'is_array' ) );
			$clean  = WPFS_Forms::sanitize_fields( $fields );
			$dropped += max( 0, count( $item['fields'] ) - count( $clean ) );

			$title    = isset( $item['title'] ) ? sanitize_text_field( (string) $item['title'] ) : '';
			$title    = '' !== $title ? wp_html_excerpt( $title, 200 ) : __( 'Imported Form', 'ignizee-form-builder' );
			$settings = WPFS_Forms::sanitize_settings( isset( $item['settings'] ) ? $item['settings'] : array() );
			$styles   = ! empty( $item['styles'] ) ? WPFS_Styles::sanitize( $item['styles'] ) : array();

			$id = WPFS_Forms::create( $title, $clean, $settings, $styles, 'draft' );
			if ( $id ) {
				$created[] = $id;
			} else {
				$skipped++;
			}
		}
		if ( ! $created ) {
			return new WP_Error( 'wpfs_import', __( 'No valid forms were found in the file. Each form needs a "fields" array.', 'ignizee-form-builder' ) );
		}
		return array( $created, $skipped, $dropped );
	}
}

WPFS_Admin_Forms::init();
