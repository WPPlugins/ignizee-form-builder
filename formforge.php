<?php
/**
 * Plugin Name:       Ignizee Form Builder
 * Plugin URI:        https://ignizee.com/plugins/ignizee-form-builder/
 * Contributors:      ignizee
 * Description:       Drag-and-drop form builder with multi-step forms, conditional logic, entries, Stripe and Zoho Payments, spam protection and privacy tools.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            ignizee
 * Author URI:        https://ignizee.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ignizee-form-builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPFS_VERSION', '1.0.0' );
define( 'WPFS_DB_VERSION', '1' );
define( 'WPFS_FILE', __FILE__ );
define( 'WPFS_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPFS_URL', plugin_dir_url( __FILE__ ) );

require_once WPFS_DIR . 'includes/functions.php';
require_once WPFS_DIR . 'includes/class-wpfs-install.php';
require_once WPFS_DIR . 'includes/class-wpfs-settings.php';
require_once WPFS_DIR . 'includes/class-wpfs-logger.php';
require_once WPFS_DIR . 'includes/class-wpfs-forms.php';
require_once WPFS_DIR . 'includes/class-wpfs-entries.php';
require_once WPFS_DIR . 'includes/class-wpfs-roles.php';
require_once WPFS_DIR . 'includes/class-wpfs-conditional.php';
require_once WPFS_DIR . 'includes/class-wpfs-styles.php';
require_once WPFS_DIR . 'includes/class-wpfs-renderer.php';
require_once WPFS_DIR . 'includes/class-wpfs-spam.php';
require_once WPFS_DIR . 'includes/class-wpfs-mailer.php';
require_once WPFS_DIR . 'includes/class-wpfs-payments.php';
require_once WPFS_DIR . 'includes/class-wpfs-submission.php';
require_once WPFS_DIR . 'includes/class-wpfs-privacy.php';
require_once WPFS_DIR . 'includes/class-wpfs-templates.php';
require_once WPFS_DIR . 'includes/class-wpfs-block.php';

if ( is_admin() ) {
	require_once WPFS_DIR . 'includes/class-wpfs-admin.php';
	require_once WPFS_DIR . 'includes/class-wpfs-admin-ajax.php';
}

register_activation_hook( __FILE__, array( 'WPFS_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WPFS_Install', 'deactivate' ) );

add_action( 'plugins_loaded', 'wpfs_boot' );

function wpfs_boot() {
	WPFS_Install::maybe_upgrade();
	WPFS_Renderer::init();
	WPFS_Submission::init();
	WPFS_Mailer::init();
	WPFS_Payments::init();
	WPFS_Privacy::init();
	WPFS_Block::init();
	WPFS_Logger::init();

	if ( is_admin() ) {
		WPFS_Admin::init();
		WPFS_Admin_Ajax::init();
	}
}
