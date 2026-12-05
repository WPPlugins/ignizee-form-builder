<?php
/**
 * Help & Developer Documentation.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpfs_env      = WPFS_Admin_Help::environment();
$wpfs_webhook  = WPFS_Payments::webhook_url();
$wpfs_zoho_webhook = WPFS_Payments::zoho_webhook_url();
$wpfs_upload   = str_replace( ABSPATH, '', trailingslashit( WPFS_Install::upload_dir() ) );

WPFS_Admin::page_head(
	array(
		'title'    => __( 'Help Center & Developer Documentation', 'ignizee-form-builder' ),
		'subtitle' => __( 'Guides for building and embedding forms, payments, conditional logic, privacy tooling, and a directory of every PHP hook FormForge exposes.', 'ignizee-form-builder' ),
		'crumbs'   => array(
			'FormForge'                          => wpfs_admin_url( 'wpfs-forms' ),
			__( 'Help & Knowledge Base', 'ignizee-form-builder' ) => '',
		),
		'badges'   => '<span class="wpfs-badge wpfs-badge--info">v' . esc_html( WPFS_VERSION ) . '</span>',
		'actions'  => '<a class="wpfs-btn wpfs-btn--secondary" href="#wpfs-help-report">' . wpfs_icon( 'monitor_heart' ) . esc_html__( 'System report', 'ignizee-form-builder' ) . '</a><a class="wpfs-btn" href="https://wordpress.org/support/forums/" target="_blank" rel="noopener">' . wpfs_icon( 'support_agent' ) . esc_html__( 'Get support', 'ignizee-form-builder' ) . '</a>',
	)
);

/* ---------------------------------------------------------------------
 * FAQ content (accurate to this plugin build).
 * ------------------------------------------------------------------- */
$wpfs_faq = array(
	'start'   => array(
		array(
			'q'   => __( 'How do I embed a form on a page?', 'ignizee-form-builder' ),
			'tag' => __( 'Basics', 'ignizee-form-builder' ),
			'a'   => sprintf(
				/* translators: 1: shortcode, 2: block name */
				__( 'Use the shortcode %1$s (copy it from the Forms Manager) in any post, page or widget, or insert the “FormForge” block (%2$s) in the block editor and pick the form from its sidebar. Add %3$s to the shortcode to hide the heading.', 'ignizee-form-builder' ),
				'<code>[wpfs_form id="X"]</code>',
				'<code>wpfs/form</code>',
				'<code>title="false"</code>'
			),
		),
		array(
			'q'   => __( 'How do I build a multi-step form?', 'ignizee-form-builder' ),
			'tag' => __( 'Builder', 'ignizee-form-builder' ),
			'a'   => __( 'In the Form Builder, drag a <strong>Step Break</strong> block (Layout & Flow group) between fields. Each Step Break starts a new page; visitors get Next/Back buttons and fields are validated step by step before the final submit.', 'ignizee-form-builder' ),
		),
		array(
			'q'   => __( 'Where are entries stored, and how do I export them?', 'ignizee-form-builder' ),
			'tag' => __( 'Entries', 'ignizee-form-builder' ),
			'a'   => __( 'Entries live in the plugin’s own database table and are listed under <strong>Entries & Analytics</strong>. Users with the “Export Submissions (CSV)” capability can export the current filter as CSV.', 'ignizee-form-builder' ),
		),
		array(
			'q'   => __( 'Where are uploaded files stored?', 'ignizee-form-builder' ),
			'tag' => __( 'Uploads', 'ignizee-form-builder' ),
			/* translators: %s: path */
			'a'   => sprintf( __( 'File Upload fields save into %s organised by year/month, with randomised file names. An .htaccess and index.php block directory listing and script execution. Files are deleted with their entry when “Purge uploaded file attachments” is enabled.', 'ignizee-form-builder' ), '<code>' . esc_html( $wpfs_upload ) . '</code>' ),
		),
	),
	'flows'   => array(
		array(
			'q'   => __( 'How do I set up Stripe payments and webhooks?', 'ignizee-form-builder' ),
			'tag' => 'Stripe',
			/* translators: %s: webhook url */
			'a'   => sprintf( __( 'Add your test/live secret keys under Payments & Gateways. In the Stripe Dashboard create a webhook endpoint pointing to %s for checkout.session.completed (plus invoice events for subscriptions) and paste the signing secret (whsec_…). A 400/401 in the logs usually means the signing secret does not match the endpoint.', 'ignizee-form-builder' ), '<code>' . esc_html( $wpfs_webhook ) . '</code>' ),
		),
		array(
			'q'   => __( 'How do I set up Zoho Payments?', 'ignizee-form-builder' ),
			'tag' => 'Zoho Payments',
			/* translators: %s: webhook url */
			'a'   => sprintf( __( 'Under Payments & Gateways › Zoho Payments › Manage Credentials, pick your data center and enter the account ID, client ID, client secret and refresh token for sandbox and/or live (they are separate Zoho Payments accounts). Then choose “Zoho Payments” as the gateway in a form’s Settings & Logic › Payments tab. Submitters are sent to a Zoho payment link; the entry is marked paid after FormForge confirms the link status with Zoho when they return. For extra reliability, add a webhook pointing to %s for payment_link.paid, payment_link.expired and payment_link.canceled, and paste its signing key.', 'ignizee-form-builder' ), '<code>' . esc_html( $wpfs_zoho_webhook ) . '</code>' ),
		),
		array(
			'q'   => __( 'Notifications are not arriving — what should I check?', 'ignizee-form-builder' ),
			'tag' => 'SMTP',
			'a'   => __( 'Open Global Settings → Email & Deliverability. Switch to Custom SMTP with your provider’s relay credentials, run the Test Email Dispatcher to see the SMTP transcript, and use “Check DNS” to confirm SPF/DMARC for your From domain. Failed sends are retried from the failover queue and logged under the Email subsystem.', 'ignizee-form-builder' ),
		),
	),
	'logic'   => array(
		array(
			'q'   => __( 'How do I show or hide fields conditionally?', 'ignizee-form-builder' ),
			'tag' => __( 'Logic', 'ignizee-form-builder' ),
			'a'   => __( 'Select a field in the Form Builder; the conditional logic section is at the bottom of its Field Settings in the inspector. Enable it, choose Show or Hide, match All or Any, and add rules (equals, contains, greater than, is empty…). Hidden fields are skipped by validation on both the browser and the server.', 'ignizee-form-builder' ),
		),
		array(
			'q'   => __( 'Can I route notifications based on answers?', 'ignizee-form-builder' ),
			'tag' => __( 'Routing', 'ignizee-form-builder' ),
			'a'   => __( 'Yes. In Settings & Logic, add branching rules: when a field matches a condition, add an extra notification recipient, tag the entry, or redirect the visitor to a URL after submission.', 'ignizee-form-builder' ),
		),
		array(
			'q'   => __( 'How is spam blocked?', 'ignizee-form-builder' ),
			'tag' => __( 'Security', 'ignizee-form-builder' ),
			'a'   => __( 'Every form carries a signed render token (time-gate), a hidden honeypot, per-IP rate limiting, a disposable-domain filter and an optional keyword/regex blacklist. You can add Cloudflare Turnstile, reCAPTCHA v3, hCaptcha or a math question in Global Settings → Spam & Security. Blocks are logged with their reason.', 'ignizee-form-builder' ),
		),
		array(
			'q'   => __( 'How does GDPR export/erasure work?', 'ignizee-form-builder' ),
			'tag' => 'GDPR',
			'a'   => __( 'FormForge registers a personal data exporter and eraser with WordPress. When you process a request under Tools → Export/Erase Personal Data, entries whose email matches the requester are included in the export or deleted. Retention purges and IP hashing are configured under Global Settings → Privacy & GDPR.', 'ignizee-form-builder' ),
		),
	),
);

/* ---------------------------------------------------------------------
 * Hook directory — every hook below is called in the plugin source.
 * ------------------------------------------------------------------- */
$wpfs_hooks = array(
	array( 'filter', 'wpfs_entry_data', '$data, $form_id, $form', 'includes/class-wpfs-submission.php', __( 'Mutate validated field data before the entry is stored, emailed and dispatched. $data is field_id => [label, type, key, value].', 'ignizee-form-builder' ), "add_filter( 'wpfs_entry_data', function ( \$data, \$form_id, \$form ) {\n\tforeach ( \$data as \$id => \$item ) {\n\t\tif ( 'email' === \$item['type'] ) {\n\t\t\t\$data[ \$id ]['value'] = strtolower( \$item['value'] );\n\t\t}\n\t}\n\treturn \$data;\n}, 10, 3 );" ),
	array( 'filter', 'wpfs_validation_errors', '$errors, $form, $data', 'includes/class-wpfs-submission.php', __( 'Add or remove form-level validation errors (field_id => message). Any error aborts the submission.', 'ignizee-form-builder' ), "add_filter( 'wpfs_validation_errors', function ( \$errors, \$form, \$data ) {\n\tif ( 12 === (int) \$form->id && empty( \$errors ) ) {\n\t\t// \$errors['fld_abc123'] = 'This code is not valid.';\n\t}\n\treturn \$errors;\n}, 10, 3 );" ),
	array( 'filter', 'wpfs_validate_field', '$valid, $value, $field', 'includes/class-wpfs-submission.php', __( 'Validate a single field. Return a WP_Error to reject the value with a message.', 'ignizee-form-builder' ), "add_filter( 'wpfs_validate_field', function ( \$valid, \$value, \$field ) {\n\tif ( 'vat_number' === \$field['key'] && ! preg_match( '/^[A-Z]{2}[0-9A-Z]{8,12}\$/', (string) \$value ) ) {\n\t\treturn new WP_Error( 'vat', __( 'Enter a valid VAT number.' ) );\n\t}\n\treturn \$valid;\n}, 10, 3 );" ),
	array( 'filter', 'wpfs_email_headers', '$headers, $form, $notification, $data', 'includes/class-wpfs-mailer.php', __( 'Adjust the header array of each notification email (Cc, Bcc, Reply-To…).', 'ignizee-form-builder' ), "add_filter( 'wpfs_email_headers', function ( \$headers, \$form, \$notification, \$data ) {\n\t\$headers[] = 'Bcc: archive@example.com';\n\treturn \$headers;\n}, 10, 4 );" ),
	array( 'filter', 'wpfs_stripe_checkout_args', '$body, $form, $entry_id', 'includes/class-wpfs-payments.php', __( 'Customise the Stripe Checkout Session request (metadata, tax, allowed methods…).', 'ignizee-form-builder' ), "add_filter( 'wpfs_stripe_checkout_args', function ( \$body, \$form, \$entry_id ) {\n\t\$body['automatic_tax'] = array( 'enabled' => 'true' );\n\treturn \$body;\n}, 10, 3 );" ),
	array( 'filter', 'wpfs_disposable_domains', '$domains', 'includes/class-wpfs-spam.php', __( 'Extend or replace the list of blocked disposable email domains.', 'ignizee-form-builder' ), "add_filter( 'wpfs_disposable_domains', function ( \$domains ) {\n\t\$domains[] = 'example-burner.com';\n\treturn \$domains;\n} );" ),
	array( 'filter', 'wpfs_templates', '$templates', 'includes/class-wpfs-templates.php', __( 'Register custom templates in the Template Hub (slug => title, category, desc, fields, settings).', 'ignizee-form-builder' ), "add_filter( 'wpfs_templates', function ( \$templates ) {\n\t\$templates['callback'] = array(\n\t\t'title'    => 'Request a Callback',\n\t\t'category' => 'lead',\n\t\t'desc'     => 'Name and phone number.',\n\t\t'fields'   => array(\n\t\t\tarray( 'id' => 'fld_name01', 'type' => 'text', 'label' => 'Name', 'key' => 'name', 'required' => true ),\n\t\t\tarray( 'id' => 'fld_phone1', 'type' => 'phone', 'label' => 'Phone', 'key' => 'phone', 'required' => true ),\n\t\t),\n\t);\n\treturn \$templates;\n} );" ),
	array( 'filter', 'wpfs_client_ip', '$ip', 'includes/functions.php', __( 'Resolve the visitor IP behind a trusted proxy/CDN (REMOTE_ADDR is used by default).', 'ignizee-form-builder' ), "add_filter( 'wpfs_client_ip', function ( \$ip ) {\n\t// Only trust this header if Cloudflare is really in front of the site.\n\treturn isset( \$_SERVER['HTTP_CF_CONNECTING_IP'] ) ? sanitize_text_field( wp_unslash( \$_SERVER['HTTP_CF_CONNECTING_IP'] ) ) : \$ip;\n} );" ),
	array( 'action', 'wpfs_entry_saved', '$entry_id, $form, $data', 'includes/class-wpfs-submission.php', __( 'Fires right after an entry is stored (before notifications). $entry_id is 0 when entry storage is disabled.', 'ignizee-form-builder' ), "add_action( 'wpfs_entry_saved', function ( \$entry_id, \$form, \$data ) {\n\terror_log( sprintf( 'Entry %d saved for form %s', \$entry_id, \$form->title ) );\n}, 10, 3 );" ),
	array( 'action', 'wpfs_after_submission', '$entry_id, $form, $data', 'includes/class-wpfs-submission.php', __( 'Fires after notifications ran, before any payment redirect.', 'ignizee-form-builder' ), "add_action( 'wpfs_after_submission', function ( \$entry_id, \$form, \$data ) {\n\t// Push to an internal queue, analytics, etc.\n}, 10, 3 );" ),
	array( 'action', 'wpfs_payment_completed', '$entry_id, $form_id, $stripe_object', 'includes/class-wpfs-payments.php', __( 'Fires when Stripe confirms a payment for an entry (checkout return or webhook).', 'ignizee-form-builder' ), "add_action( 'wpfs_payment_completed', function ( \$entry_id, \$form_id, \$object ) {\n\t// Grant access, issue a licence, etc.\n}, 10, 3 );" ),
	array( 'action', 'wpfs_daily_maintenance', '', 'includes/class-wpfs-privacy.php', __( 'Daily WP-Cron event that runs entry retention purges and log pruning. Hook in for your own housekeeping.', 'ignizee-form-builder' ), "add_action( 'wpfs_daily_maintenance', function () {\n\t// Your nightly cleanup.\n} );" ),
	array( 'action', 'wpfs_admin_enqueue', '$page', 'includes/class-wpfs-admin.php', __( 'Fires while enqueueing assets on FormForge admin screens; $page is the screen slug.', 'ignizee-form-builder' ), "add_action( 'wpfs_admin_enqueue', function ( \$page ) {\n\tif ( 'wpfs-entries' === \$page ) {\n\t\twp_enqueue_style( 'my-entries', plugins_url( 'entries.css', __FILE__ ) );\n\t}\n} );" ),
);

$wpfs_cats = array(
	'start'  => array( 'rocket_launch', '01 / BASICS', __( 'Getting started & setup', 'ignizee-form-builder' ), __( 'Embedding via shortcode or block, multi-step forms, entries and file storage.', 'ignizee-form-builder' ), count( $wpfs_faq['start'] ) . ' ' . __( 'guides', 'ignizee-form-builder' ) ),
	'flows'  => array( 'sync_alt', '02 / FLOWS', __( 'Payments & delivery', 'ignizee-form-builder' ), __( 'Stripe and Zoho Payments webhooks, SMTP delivery.', 'ignizee-form-builder' ), count( $wpfs_faq['flows'] ) . ' ' . __( 'guides', 'ignizee-form-builder' ) ),
	'logic'  => array( 'account_tree', '03 / RULES', __( 'Conditional logic & compliance', 'ignizee-form-builder' ), __( 'Show/hide rules, notification routing, spam shields and GDPR tooling.', 'ignizee-form-builder' ), count( $wpfs_faq['logic'] ) . ' ' . __( 'guides', 'ignizee-form-builder' ) ),
	'hooks'  => array( 'terminal', '04 / DEV API', __( 'Developer hooks', 'ignizee-form-builder' ), __( 'Filters and actions to mutate entries, payloads, emails and payments.', 'ignizee-form-builder' ), count( $wpfs_hooks ) . ' ' . __( 'hooks', 'ignizee-form-builder' ) ),
);
$wpfs_sections = array(
	'start' => __( 'Getting started & setup', 'ignizee-form-builder' ),
	'flows' => __( 'Payments & delivery', 'ignizee-form-builder' ),
	'logic' => __( 'Conditional logic & compliance', 'ignizee-form-builder' ),
);
$wpfs_kses = array(
	'code'   => array(),
	'strong' => array(),
	'em'     => array(),
);
?>
<section class="wpfs-card wpfs-card--tint wpfs-mb">
	<div class="wpfs-card__body">
		<label class="wpfs-search wpfsc-help-search">
			<?php echo wp_kses( wpfs_icon( 'search' ), wpfs_allowed_html() ); ?>
			<input class="wpfs-input" type="search" data-help-search placeholder="<?php esc_attr_e( 'Search guides and hooks (e.g. “Stripe webhook”, “wpfs_entry_data”, “multi-step”)…', 'ignizee-form-builder' ); ?>">
		</label>
		<div class="wpfs-flex wpfs-flex--wrap wpfs-mt-sm">
			<span class="wpfs-label-sm"><?php esc_html_e( 'Quick lookups:', 'ignizee-form-builder' ); ?></span>
			<?php foreach ( array( 'Stripe webhook', 'Step Break', 'shortcode', 'wpfs_entry_data', 'GDPR' ) as $wpfs_q ) : ?>
				<button type="button" class="wpfs-chip wpfsc-chip-btn" data-help-query="<?php echo esc_attr( $wpfs_q ); ?>"><?php echo esc_html( $wpfs_q ); ?></button>
			<?php endforeach; ?>
		</div>
		<p class="wpfs-faint wpfs-mt-sm" data-help-empty hidden><?php esc_html_e( 'No matching help topics.', 'ignizee-form-builder' ); ?></p>
	</div>
</section>

<div class="wpfs-grid wpfs-grid--4 wpfs-mb">
	<?php foreach ( $wpfs_cats as $wpfs_id => $wpfs_c ) : ?>
		<a class="wpfs-card wpfsc-cat" href="#wpfs-help-<?php echo esc_attr( $wpfs_id ); ?>">
			<div class="wpfs-card__body">
				<div class="wpfs-flex wpfs-flex--between"><span class="wpfsc-cat__icon"><?php echo wp_kses( wpfs_icon( $wpfs_c[0] ), wpfs_allowed_html() ); ?></span><span class="wpfs-label-sm"><?php echo esc_html( $wpfs_c[1] ); ?></span></div>
				<h3 class="wpfs-mt"><?php echo esc_html( $wpfs_c[2] ); ?></h3>
				<p class="wpfs-muted wpfs-mt-sm"><?php echo esc_html( $wpfs_c[3] ); ?></p>
				<div class="wpfs-flex wpfs-flex--between wpfs-mt"><span class="wpfsc-cat__count"><?php echo esc_html( $wpfs_c[4] ); ?></span><?php echo wp_kses( wpfs_icon( 'arrow_forward' ), wpfs_allowed_html() ); ?></div>
			</div>
		</a>
	<?php endforeach; ?>
</div>

<div class="wpfs-layout">
	<div class="wpfs-stack">
		<?php
		$wpfs_first = true;
		foreach ( $wpfs_sections as $wpfs_sid => $wpfs_label ) :
			WPFS_Admin::card_open(
				array(
					'id'    => 'wpfs-help-' . $wpfs_sid,
					'title' => $wpfs_label,
					'icon'  => $wpfs_cats[ $wpfs_sid ][0],
					'class' => 'wpfsc-help-section',
					'meta'  => '<span class="wpfs-faint">' . esc_html__( 'FAQ', 'ignizee-form-builder' ) . '</span>',
				)
			);
			foreach ( $wpfs_faq[ $wpfs_sid ] as $wpfs_item ) :
				?>
				<details class="wpfs-acc" data-help-item<?php echo $wpfs_first ? ' open' : ''; ?>>
					<summary><?php echo wp_kses( wpfs_icon( 'help', 'wpfsc-blue' ), wpfs_allowed_html() ); ?><span class="wpfsc-acc-q"><?php echo esc_html( $wpfs_item['q'] ); ?></span><span class="wpfs-badge wpfs-badge--neutral"><?php echo esc_html( $wpfs_item['tag'] ); ?></span></summary>
					<div class="wpfs-acc__body"><p><?php echo wp_kses( $wpfs_item['a'], $wpfs_kses ); ?></p></div>
				</details>
				<?php
				$wpfs_first = false;
			endforeach;
			WPFS_Admin::card_close();
		endforeach;
		?>

		<?php
		WPFS_Admin::card_open(
			array(
				'id'       => 'wpfs-help-hooks',
				'title'    => __( 'Hook & filter directory', 'ignizee-form-builder' ),
				'subtitle' => __( 'Every hook listed here is called in the plugin source. Paste snippets into a small custom plugin or your child theme’s functions.php.', 'ignizee-form-builder' ),
				'icon'     => 'data_object',
				'class'    => 'wpfsc-help-section',
				'meta'     => '<span class="wpfs-badge wpfs-badge--neutral">' . esc_html( count( $wpfs_hooks ) . ' hooks' ) . '</span>',
			)
		);
		?>
		<div class="wpfsc-hook-chips">
			<?php foreach ( $wpfs_hooks as $wpfs_i => $wpfs_h ) : ?>
				<a href="#wpfs-hook-<?php echo esc_attr( $wpfs_h[1] ); ?>" class="wpfsc-hook-chip" data-open-hook="wpfs-hook-<?php echo esc_attr( $wpfs_h[1] ); ?>"><code><?php echo esc_html( $wpfs_h[1] ); ?></code><small><?php echo esc_html( ucfirst( $wpfs_h[0] ) ); ?></small></a>
			<?php endforeach; ?>
		</div>
		<div class="wpfs-mt">
			<?php
			foreach ( $wpfs_hooks as $wpfs_i => $wpfs_h ) :
				$wpfs_code = "<?php\n" . $wpfs_h[5];
				?>
				<details class="wpfs-acc" id="wpfs-hook-<?php echo esc_attr( $wpfs_h[1] ); ?>" data-help-item data-search="<?php echo esc_attr( $wpfs_h[1] . ' ' . $wpfs_h[0] . ' ' . $wpfs_h[4] . ' ' . $wpfs_h[3] ); ?>"<?php echo 0 === $wpfs_i ? ' open' : ''; ?>>
					<summary><span class="wpfs-badge <?php echo 'filter' === $wpfs_h[0] ? 'wpfs-badge--info' : 'wpfs-badge--success'; ?>"><?php echo esc_html( $wpfs_h[0] ); ?></span><code class="wpfsc-acc-q"><?php echo esc_html( $wpfs_h[1] ); ?></code></summary>
					<div class="wpfs-acc__body">
						<p><?php echo esc_html( $wpfs_h[4] ); ?></p>
						<p class="wpfs-faint wpfs-mt-sm"><?php echo esc_html( ( 'filter' === $wpfs_h[0] ? 'apply_filters' : 'do_action' ) . "( '" . $wpfs_h[1] . "'" . ( $wpfs_h[2] ? ', ' . $wpfs_h[2] : '' ) . ' )' ); ?> · <code><?php echo esc_html( $wpfs_h[3] ); ?></code></p>
						<div class="wpfs-mt-sm">
							<div class="wpfs-code-head"><span class="wpfs-flex"><i class="wpfsc-traffic"></i><?php echo esc_html( $wpfs_h[0] . ': ' . $wpfs_h[1] ); ?></span><button type="button" class="wpfs-link-btn wpfsc-on-dark" data-copy="<?php echo esc_attr( $wpfs_code ); ?>"><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Copy snippet', 'ignizee-form-builder' ); ?></button></div>
							<pre class="wpfs-code"><?php echo esc_html( $wpfs_code ); ?></pre>
						</div>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
		<?php WPFS_Admin::card_close(); ?>

		<?php
		WPFS_Admin::card_open(
			array(
				'id'       => 'wpfs-help-tags',
				'title'    => __( 'Smart tags reference', 'ignizee-form-builder' ),
				'subtitle' => __( 'Use these in notification subjects, messages, recipients and confirmation messages.', 'ignizee-form-builder' ),
				'icon'     => 'sell',
				'class'    => 'wpfsc-help-section',
			)
		);
		?>
		<div class="wpfsc-tags">
			<?php foreach ( WPFS_Mailer::smart_tags_help() as $wpfs_tag => $wpfs_desc ) : ?>
				<div data-help-item data-search="<?php echo esc_attr( $wpfs_tag . ' ' . $wpfs_desc . ' smart tag' ); ?>">
					<button type="button" class="wpfs-copy" data-copy="<?php echo esc_attr( $wpfs_tag ); ?>"><code><?php echo esc_html( $wpfs_tag ); ?></code><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?></button>
					<span class="wpfs-muted"><?php echo esc_html( $wpfs_desc ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<?php WPFS_Admin::card_close(); ?>
	</div>

	<aside class="wpfs-stack">
		<section class="wpfs-card wpfs-card--dark">
			<header class="wpfs-card__head"><span class="wpfs-card__icon"><?php echo wp_kses( wpfs_icon( 'support_agent' ), wpfs_allowed_html() ); ?></span><div class="wpfs-card__titles"><h2><?php esc_html_e( 'Get support', 'ignizee-form-builder' ); ?></h2><p><?php esc_html_e( 'Community-supported, self-hosted build.', 'ignizee-form-builder' ); ?></p></div></header>
			<div class="wpfs-card__body">
				<p class="wpfs-muted"><?php esc_html_e( 'Before asking, check Error Logs for the failing event and copy the system report below — most issues (SMTP, Stripe webhooks) are diagnosable from those two.', 'ignizee-form-builder' ); ?></p>
				<div class="wpfs-stack wpfs-stack--sm wpfs-mt">
					<a class="wpfsc-link-row" href="https://wordpress.org/support/forums/" target="_blank" rel="noopener"><?php echo wp_kses( wpfs_icon( 'forum' ), wpfs_allowed_html() ); ?><span><strong><?php esc_html_e( 'WordPress.org support forums', 'ignizee-form-builder' ); ?></strong><small><?php esc_html_e( 'Community help for WordPress & plugins', 'ignizee-form-builder' ); ?></small></span><?php echo wp_kses( wpfs_icon( 'north_east' ), wpfs_allowed_html() ); ?></a>
					<?php if ( current_user_can( 'wpfs_view_logs' ) ) : ?>
						<a class="wpfsc-link-row" href="<?php echo esc_url( wpfs_admin_url( 'wpfs-logs', array( 'level' => 'critical' ) ) ); ?>"><?php echo wp_kses( wpfs_icon( 'bug_report' ), wpfs_allowed_html() ); ?><span><strong><?php esc_html_e( 'Critical errors in Error Logs', 'ignizee-form-builder' ); ?></strong><small><?php esc_html_e( 'Payloads, responses and retry', 'ignizee-form-builder' ); ?></small></span><?php echo wp_kses( wpfs_icon( 'arrow_forward' ), wpfs_allowed_html() ); ?></a>
					<?php endif; ?>
					<a class="wpfsc-link-row" href="#wpfs-help-hooks"><?php echo wp_kses( wpfs_icon( 'menu_book' ), wpfs_allowed_html() ); ?><span><strong><?php esc_html_e( 'Developer documentation', 'ignizee-form-builder' ); ?></strong><small><?php esc_html_e( 'Hook directory & smart tags on this page', 'ignizee-form-builder' ); ?></small></span><?php echo wp_kses( wpfs_icon( 'arrow_downward' ), wpfs_allowed_html() ); ?></a>
				</div>
			</div>
		</section>

		<?php
		WPFS_Admin::card_open(
			array(
				'id'       => 'wpfs-help-report',
				'title'    => __( 'System diagnostic report', 'ignizee-form-builder' ),
				'subtitle' => __( 'Include this when asking for help.', 'ignizee-form-builder' ),
				'icon'     => 'memory',
			)
		);
		?>
		<div class="wpfsc-env-grid">
			<div><span><?php esc_html_e( 'WordPress', 'ignizee-form-builder' ); ?></span><b><?php echo esc_html( $wpfs_env['wp'] . ( $wpfs_env['multisite'] ? ' (Multisite)' : ' (Single)' ) ); ?></b></div>
			<div><span><?php esc_html_e( 'PHP runtime', 'ignizee-form-builder' ); ?></span><b><?php echo esc_html( $wpfs_env['php'] . ' ' . strtoupper( $wpfs_env['sapi'] ) ); ?></b></div>
			<div><span><?php esc_html_e( 'Memory', 'ignizee-form-builder' ); ?></span><b><?php echo esc_html( size_format( $wpfs_env['mem_usage'] ) . ' / ' . ( $wpfs_env['mem_limit'] ? size_format( $wpfs_env['mem_limit'] ) : '∞' ) ); ?></b></div>
			<div><span><?php esc_html_e( 'cURL & SSL', 'ignizee-form-builder' ); ?></span><b><?php echo esc_html( $wpfs_env['curl'] ? $wpfs_env['curl'] . ' · ' . $wpfs_env['ssl'] : '—' ); ?></b></div>
			<div><span><?php esc_html_e( 'MySQL', 'ignizee-form-builder' ); ?></span><b><?php echo esc_html( $wpfs_env['mysql'] ); ?></b></div>
			<div><span><?php esc_html_e( 'Plugin', 'ignizee-form-builder' ); ?></span><b><?php echo esc_html( 'v' . $wpfs_env['plugin'] . ' · DB ' . ( $wpfs_env['db_version'] ? $wpfs_env['db_version'] : '—' ) ); ?></b></div>
			<div class="wpfsc-env-grid__wide"><span><?php esc_html_e( 'Active theme', 'ignizee-form-builder' ); ?></span><b><?php echo esc_html( $wpfs_env['theme'] ); ?></b></div>
			<div class="wpfsc-env-grid__wide"><span>OpenSSL</span><b><?php echo esc_html( $wpfs_env['openssl'] ? $wpfs_env['openssl'] : '—' ); ?></b></div>
		</div>
		<button type="button" class="wpfs-btn wpfs-btn--secondary wpfs-btn--block wpfs-mt" data-copy="<?php echo esc_attr( WPFS_Admin_Help::system_report() ); ?>"><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Copy system report', 'ignizee-form-builder' ); ?></button>
		<?php WPFS_Admin::card_close(); ?>

		<?php WPFS_Admin::card_open( array( 'title' => __( 'Useful endpoints', 'ignizee-form-builder' ), 'icon' => 'link' ) ); ?>
		<div class="wpfs-stack wpfs-stack--sm">
			<?php
			$wpfs_endpoints = array(
				__( 'Stripe webhook endpoint', 'ignizee-form-builder' ) => $wpfs_webhook,
				__( 'Zoho Payments webhook endpoint', 'ignizee-form-builder' ) => $wpfs_zoho_webhook,
				__( 'REST namespace', 'ignizee-form-builder' )          => $wpfs_env['rest'],
				__( 'Shortcode', 'ignizee-form-builder' )               => '[wpfs_form id="X"]',
			);
			foreach ( $wpfs_endpoints as $wpfs_label => $wpfs_value ) :
				?>
				<div>
					<div class="wpfs-label-sm"><?php echo esc_html( $wpfs_label ); ?></div>
					<button type="button" class="wpfs-copy wpfsc-copy-block" data-copy="<?php echo esc_attr( $wpfs_value ); ?>"><code><?php echo esc_html( $wpfs_value ); ?></code><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?></button>
				</div>
			<?php endforeach; ?>
		</div>
		<?php WPFS_Admin::card_close(); ?>
	</aside>
</div>
