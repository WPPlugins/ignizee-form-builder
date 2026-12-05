<?php
/**
 * GDPR tooling: retention purge, WordPress personal-data exporter/eraser.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Privacy {

	public static function init() {
		add_action( 'wpfs_daily_maintenance', array( __CLASS__, 'run_retention' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy_text' ) );
		if ( ! wp_next_scheduled( 'wpfs_daily_maintenance' ) ) {
			self::schedule();
		}
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( 'wpfs_daily_maintenance' ) ) {
			wp_schedule_event( strtotime( 'tomorrow 02:00 UTC' ), 'daily', 'wpfs_daily_maintenance' );
		}
	}

	/**
	 * Delete entries older than the retention window. Returns number purged.
	 */
	public static function run_retention( $days = null ) {
		global $wpdb;
		$days = null === $days ? (int) wpfs_setting( 'privacy.retention_days', 0 ) : (int) $days;
		if ( $days <= 0 ) {
			return 0;
		}

		$cache_key = 'wpfs_retention_' . $days;
		$ids       = wp_cache_get( $cache_key, 'wpfs_privacy' );
		if ( false === $ids ) {
			$table = WPFS_Install::table( 'entries' );
			if ( ! $table ) {
				return 0;
			}

			$ids = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . esc_sql( $table ) . ' WHERE created_at < %s', gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table access is required and cached.
			wp_cache_set( $cache_key, $ids, 'wpfs_privacy', HOUR_IN_SECONDS );
		}

		if ( $ids ) {
			WPFS_Entries::delete( $ids );
			wpfs_log( 'info', 'GDPR-PURGE', 'privacy', sprintf( 'Retention purge removed %d entries older than %d days', count( $ids ), $days ), array( 'count' => count( $ids ) ) );
		}
		return count( $ids );
	}

	public static function count_expiring() {
		$days = (int) wpfs_setting( 'privacy.retention_days', 0 );
		if ( $days <= 0 ) {
			return 0;
		}
		return WPFS_Entries::count( array( 'until' => gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) );
	}

	/**
	 * Remove upload files that no entry references. Returns array( files, bytes ).
	 */
	public static function scrub_orphans( $dry_run = false ) {
		global $wpdb;
		if ( $dry_run ) {
			$cached = get_transient( 'wpfs_orphan_scan' );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		} else {
			delete_transient( 'wpfs_orphan_scan' );
		}
		$base = WPFS_Install::upload_dir();
		if ( ! is_dir( $base ) ) {
			return array( 0, 0 );
		}

		$table = WPFS_Install::table( 'entries' );
		if ( ! $table ) {
			return array( 0, 0 );
		}

		$cache_key = 'wpfs_orphan_file_paths';
		$known     = wp_cache_get( $cache_key, 'wpfs_privacy' );
		if ( false === $known ) {
			$known = array();
			$like  = '%' . $wpdb->esc_like( '"files"' ) . '%';
			foreach ( $wpdb->get_col( $wpdb->prepare( 'SELECT data FROM ' . esc_sql( $table ) . ' WHERE data LIKE %s', $like ) ) as $json ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table access is required and cached.
				foreach ( wpfs_json_decode( $json ) as $item ) {
					if ( isset( $item['files'] ) ) {
						foreach ( $item['files'] as $file ) {
							$known[ $file['path'] ] = true;
						}
					}
				}
			}
			wp_cache_set( $cache_key, $known, 'wpfs_privacy', HOUR_IN_SECONDS );
		}
		$count = 0;
		$bytes = 0;
		$iter  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $iter as $file ) {
			$rel = ltrim( str_replace( $base, '', $file->getPathname() ), '/' );
			if ( in_array( basename( $rel ), array( 'index.php', '.htaccess' ), true ) || isset( $known[ $rel ] ) ) {
				continue;
			}
			// Leave files younger than a day alone; an upload may be mid-submission.
			if ( $file->getMTime() > time() - DAY_IN_SECONDS ) {
				continue;
			}
			$count++;
			$bytes += $file->getSize();
			if ( ! $dry_run ) {
				wp_delete_file( $file->getPathname() );
			}
		}
		if ( $dry_run ) {
			set_transient( 'wpfs_orphan_scan', array( $count, $bytes ), HOUR_IN_SECONDS );
		}
		return array( $count, $bytes );
	}

	public static function register_exporter( $exporters ) {
		if ( wpfs_setting( 'privacy.wp_exporter', true ) ) {
			$exporters['ignizee-form-builder'] = array(
				'exporter_friendly_name' => __( 'FormForge Entries', 'ignizee-form-builder' ),
				'callback'               => array( __CLASS__, 'export' ),
			);
		}
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		if ( wpfs_setting( 'privacy.wp_eraser', true ) ) {
			$erasers['ignizee-form-builder'] = array(
				'eraser_friendly_name' => __( 'FormForge Entries', 'ignizee-form-builder' ),
				'callback'             => array( __CLASS__, 'erase' ),
			);
		}
		return $erasers;
	}

	public static function export( $email, $page = 1 ) {
		$per     = 50;
		$entries = WPFS_Entries::query( array( 'email' => $email, 'limit' => $per, 'offset' => ( $page - 1 ) * $per ) );
		$items   = array();
		foreach ( $entries as $entry ) {
			$form = WPFS_Forms::get( $entry->form_id );
			$data = array(
				array( 'name' => __( 'Form', 'ignizee-form-builder' ), 'value' => $form ? $form->title : '#' . $entry->form_id ),
				array( 'name' => __( 'Submitted', 'ignizee-form-builder' ), 'value' => $entry->created_at . ' UTC' ),
			);
			foreach ( $entry->data as $item ) {
				$data[] = array( 'name' => $item['label'], 'value' => WPFS_Entries::display_value( $item ) );
			}
			$items[] = array(
				'group_id'    => 'wpfs-entries',
				'group_label' => __( 'Form Submissions', 'ignizee-form-builder' ),
				'item_id'     => 'wpfs-entry-' . $entry->id,
				'data'        => $data,
			);
		}
		if ( 1 === (int) $page && $entries ) {
			wpfs_log( 'info', 'GDPR-EXPORT', 'privacy', sprintf( 'Personal data export for %s included %d entries', $email, count( $entries ) ), array( 'email' => $email ) );
		}
		return array( 'data' => $items, 'done' => count( $entries ) < $per );
	}

	public static function erase( $email, $page = 1 ) {
		$entries = WPFS_Entries::query( array( 'email' => $email, 'limit' => 100 ) );
		if ( $entries ) {
			WPFS_Entries::delete( wp_list_pluck( $entries, 'id' ) );
			wpfs_log( 'info', 'GDPR-ERASE', 'privacy', sprintf( 'Erasure request for %s wiped %d entries', $email, count( $entries ) ), array( 'email' => $email ) );
		}
		return array(
			'items_removed'  => count( $entries ),
			'items_retained' => false,
			'messages'       => array(),
			'done'           => count( $entries ) < 100,
		);
	}

	public static function privacy_policy_text() {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				'FormForge',
				wp_kses_post( wpautop( __( 'When you submit a form on this site, we store the information you enter along with the submission date. Depending on configuration, a hashed or full IP address and browser user agent may also be stored to prevent spam. Entries are kept until deleted by an administrator or the configured retention period expires.', 'ignizee-form-builder' ) ) )
			);
		}
	}

	/**
	 * Recent WordPress core privacy requests (export/erase).
	 */
	public static function recent_requests( $limit = 5 ) {
		return get_posts(
			array(
				'post_type'      => 'user_request',
				'post_status'    => 'any',
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
	}
}
