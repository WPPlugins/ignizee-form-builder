<?php
/**
 * Payments & Gateway Integrations.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wpfs_pay      = (array) wpfs_setting( 'payments', array() );
$wpfs_mode     = 'live' === $wpfs_pay['mode'] ? 'live' : 'test';
$wpfs_currency = $wpfs_pay['currency'];
$wpfs_stats    = WPFS_Payments::stats( 30 );
$wpfs_post_url = admin_url( 'admin-post.php' );
$wpfs_has_keys = array(
	'test' => '' !== (string) $wpfs_pay['stripe_test_sk'],
	'live' => '' !== (string) $wpfs_pay['stripe_live_sk'],
);
$wpfs_stripe_ok = $wpfs_has_keys[ $wpfs_mode ];
$wpfs_hook_url  = WPFS_Payments::webhook_url();
$wpfs_zoho_keys = array(
	'test' => WPFS_Payments::zoho_keys( 'test' ),
	'live' => WPFS_Payments::zoho_keys( 'live' ),
);
$wpfs_zoho_ok   = WPFS_Payments::is_configured( 'zoho' );
$wpfs_zoho_hook = WPFS_Payments::zoho_webhook_url();
$wpfs_zoho_ev   = array( 'payment_link.paid', 'payment_link.expired', 'payment_link.canceled' );
$wpfs_zoho_set  = function ( $wpfs_k ) {
	return '' !== $wpfs_k['account'] && '' !== $wpfs_k['client_id'] && '' !== $wpfs_k['client_secret'] && '' !== $wpfs_k['refresh_token'];
};
$wpfs_events    = array( 'checkout.session.completed', 'checkout.session.expired', 'checkout.session.async_payment_succeeded', 'checkout.session.async_payment_failed', 'invoice.payment_failed' );

/* ---------- Header ---------- */
ob_start();
?>
<button type="submit" form="wpfsb-test-stripe" class="wpfs-btn wpfs-btn--outline"<?php disabled( ! $wpfs_stripe_ok ); ?>><?php echo wp_kses( wpfs_icon( 'network_check' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Test Stripe', 'ignizee-form-builder' ); ?></button>
<button type="submit" form="wpfsb-test-zoho" class="wpfs-btn wpfs-btn--outline"<?php disabled( ! $wpfs_zoho_ok ); ?>><?php echo wp_kses( wpfs_icon( 'network_check' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Test Zoho', 'ignizee-form-builder' ); ?></button>
<button type="submit" form="wpfsb-pay-form" class="wpfs-btn"><?php echo wp_kses( wpfs_icon( 'save' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Save Gateway Settings', 'ignizee-form-builder' ); ?></button>
<?php
$wpfs_actions = ob_get_clean();
WPFS_Admin::page_head(
	array(
		'title'    => __( 'Payments & Gateway Integrations', 'ignizee-form-builder' ),
		'subtitle' => __( 'Configure Stripe Checkout and Zoho Payments credentials, payment webhooks, store currency and offline instructions, and review payment activity.', 'ignizee-form-builder' ),
		'crumbs'   => array(
			'FormForge'                       => wpfs_admin_url( 'wpfs-forms' ),
			__( 'Payment Gateways', 'ignizee-form-builder' ) => '',
		),
		'badges'   => 'test' === $wpfs_mode ? wpfs_badge( __( 'Sandbox mode', 'ignizee-form-builder' ), 'warning', true ) : wpfs_badge( __( 'Live mode', 'ignizee-form-builder' ), 'success', true ),
		'actions'  => $wpfs_actions,
	)
);
?>
<form id="wpfsb-test-stripe" method="post" action="<?php echo esc_url( $wpfs_post_url ); ?>" hidden><?php WPFS_Admin::form_fields( 'test_stripe' ); ?></form>
<form id="wpfsb-test-zoho" method="post" action="<?php echo esc_url( $wpfs_post_url ); ?>" hidden><?php WPFS_Admin::form_fields( 'test_zoho' ); ?></form>

<form id="wpfsb-pay-form" method="post" action="<?php echo esc_url( $wpfs_post_url ); ?>">
	<?php WPFS_Admin::form_fields( 'save_payments' ); ?>

	<div class="wpfsb-envbar<?php echo 'test' === $wpfs_mode ? ' is-test' : ' is-live'; ?>">
		<span class="wpfsb-envbar__icon"><?php echo wp_kses( wpfs_icon( 'test' === $wpfs_mode ? 'science' : 'verified' ), wpfs_allowed_html() ); ?></span>
		<div class="wpfsb-envbar__body">
			<?php if ( 'test' === $wpfs_mode ) : ?>
				<strong><?php esc_html_e( 'Sandbox Test Mode is currently active', 'ignizee-form-builder' ); ?></strong> <?php echo wp_kses( wpfs_badge( 'SANDBOX', 'danger' ), wpfs_allowed_html() ); ?>
				<p><?php esc_html_e( 'No real money is charged. Checkout uses your Stripe test keys and your Zoho Payments sandbox account.', 'ignizee-form-builder' ); ?></p>
			<?php else : ?>
				<strong><?php esc_html_e( 'Live mode — real payments are being processed', 'ignizee-form-builder' ); ?></strong>
				<p><?php esc_html_e( 'Checkout uses your Stripe live keys and your live Zoho Payments account.', 'ignizee-form-builder' ); ?></p>
			<?php endif; ?>
			<?php if ( ! $wpfs_stripe_ok && ! $wpfs_zoho_ok ) : ?>
				<p class="wpfs-danger-text">
					<?php
					/* translators: %s: mode */
					echo esc_html( sprintf( __( 'No payment gateway is configured for %s mode — forms with payments will not redirect to checkout.', 'ignizee-form-builder' ), $wpfs_mode ) );
					?>
				</p>
			<?php endif; ?>
		</div>
		<div class="wpfsb-envbar__toggle"><span class="wpfs-label-sm"><?php esc_html_e( 'Environment', 'ignizee-form-builder' ); ?></span><?php echo wp_kses( WPFS_Admin::segment( 'mode', array( 'test' => __( 'Sandbox (Test)', 'ignizee-form-builder' ), 'live' => __( 'Live Production', 'ignizee-form-builder' ) ), $wpfs_mode ), wpfs_allowed_html() ); ?></div>
	</div>

	<div class="wpfs-grid wpfs-grid--4 wpfs-mb">
		<?php
		WPFS_Admin::stat(
			array(
				'label' => __( '30-day processed volume', 'ignizee-form-builder' ),
				'value' => $wpfs_stats['paid'] ? WPFS_Admin_Payments::money( $wpfs_stats['volume'] ) : '—',
				'icon'  => 'account_balance_wallet',
				'tone'  => 'green',
				'foot'  => __( 'Sum of paid entries, store currency', 'ignizee-form-builder' ),
			)
		);
		WPFS_Admin::stat(
			array(
				'label' => __( 'Paid transactions', 'ignizee-form-builder' ),
				'value' => number_format_i18n( $wpfs_stats['paid'] ),
				'icon'  => 'receipt_long',
				/* translators: %d: attempts */
				'foot'  => sprintf( __( '%d checkout attempts in 30 days', 'ignizee-form-builder' ), $wpfs_stats['attempts'] ),
			)
		);
		WPFS_Admin::stat(
			array(
				'label'    => __( 'Checkout conversion', 'ignizee-form-builder' ),
				'value'    => $wpfs_stats['attempts'] ? $wpfs_stats['conversion'] . '%' : '—',
				'icon'     => 'trending_up',
				'tone'     => 'orange',
				'foot'     => __( 'Paid ÷ checkout attempts', 'ignizee-form-builder' ),
				'progress' => $wpfs_stats['attempts'] ? $wpfs_stats['conversion'] : null,
			)
		);
		WPFS_Admin::stat(
			array(
				'label' => __( 'Average payment', 'ignizee-form-builder' ),
				'value' => $wpfs_stats['paid'] ? WPFS_Admin_Payments::money( $wpfs_stats['avg'] ) : '—',
				'icon'  => 'functions',
				'tone'  => 'slate',
				'foot'  => __( 'Per paid entry', 'ignizee-form-builder' ),
			)
		);
		?>
	</div>

	<div class="wpfs-flex wpfs-flex--between wpfs-mb"><h2 class="wpfsb-section-title"><?php echo wp_kses( wpfs_icon( 'cable' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Payment Gateway Connectors', 'ignizee-form-builder' ); ?></h2></div>
	<div class="wpfs-grid wpfs-grid--3 wpfs-mb">
		<?php
		$wpfs_last_hook = WPFS_Logger::query( array( 'subsystem' => 'payment', 'search' => '"event":"checkout.session', 'limit' => 1 ) );
		?>
		<article class="wpfs-tile<?php echo $wpfs_stripe_ok ? ' wpfs-tile--connected' : ''; ?>">
			<div class="wpfs-tile__top"><span class="wpfs-tile__logo wpfsb-logo-stripe">S</span><span class="wpfs-flex"><?php echo wp_kses( wpfs_badge( __( 'Primary', 'ignizee-form-builder' ), 'info' ), wpfs_allowed_html() ); ?><?php echo wp_kses( $wpfs_stripe_ok ? wpfs_badge( __( 'Connected', 'ignizee-form-builder' ), 'success', true ) : wpfs_badge( __( 'Not configured', 'ignizee-form-builder' ), 'warning', true ), wpfs_allowed_html() ); ?></span></div>
			<h3><?php esc_html_e( 'Stripe Checkout', 'ignizee-form-builder' ); ?></h3>
			<div class="wpfs-tile__tags"><span class="wpfs-chip"><?php esc_html_e( 'Hosted Checkout', 'ignizee-form-builder' ); ?></span><span class="wpfs-chip wpfs-chip--blue"><?php esc_html_e( 'Subscriptions', 'ignizee-form-builder' ); ?></span></div>
			<p class="wpfs-tile__desc"><?php esc_html_e( 'Redirects to Stripe-hosted Checkout after submission — cards, wallets and local methods enabled in your Stripe dashboard. Supports one-time and recurring payments.', 'ignizee-form-builder' ); ?></p>
			<div class="wpfs-kv wpfsb-tile-kv">
				<div><span><?php esc_html_e( 'Test keys', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_has_keys['test'] ? '<span class="wpfs-success-text">' . esc_html__( 'Saved', 'ignizee-form-builder' ) . '</span>' : '—', wpfs_allowed_html() ); ?></span></div>
				<div><span><?php esc_html_e( 'Live keys', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_has_keys['live'] ? '<span class="wpfs-success-text">' . esc_html__( 'Saved', 'ignizee-form-builder' ) . '</span>' : '—', wpfs_allowed_html() ); ?></span></div>
				<div><span><?php esc_html_e( 'Webhook signing secret', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_pay['stripe_webhook_sec'] ? esc_html( wpfs_mask( $wpfs_pay['stripe_webhook_sec'], 8 ) ) : '<span class="wpfs-warning-text">' . esc_html__( 'Missing', 'ignizee-form-builder' ) . '</span>', wpfs_allowed_html() ); ?></span></div>
				<div><span><?php esc_html_e( 'Last checkout event', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( $wpfs_last_hook ? wpfs_time_ago( $wpfs_last_hook[0]->created_at ) : '—' ); ?></span></div>
			</div>
			<div class="wpfs-tile__actions">
				<button type="button" class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" data-modal-open="#wpfsb-modal-stripe"><?php echo wp_kses( wpfs_icon( 'key' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Manage Keys', 'ignizee-form-builder' ); ?></button>
				<button type="submit" form="wpfsb-test-stripe" class="wpfs-btn wpfs-btn--outline wpfs-btn--sm"<?php disabled( ! $wpfs_stripe_ok ); ?>><?php echo wp_kses( wpfs_icon( 'sync' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Test', 'ignizee-form-builder' ); ?></button>
			</div>
		</article>

		<article class="wpfs-tile<?php echo $wpfs_zoho_ok ? ' wpfs-tile--connected' : ''; ?>">
			<div class="wpfs-tile__top"><span class="wpfs-tile__logo wpfsb-logo-zoho">Z</span><span class="wpfs-flex"><?php echo wp_kses( $wpfs_zoho_ok ? wpfs_badge( __( 'Connected', 'ignizee-form-builder' ), 'success', true ) : wpfs_badge( __( 'Not configured', 'ignizee-form-builder' ), 'warning', true ), wpfs_allowed_html() ); ?></span></div>
			<h3><?php esc_html_e( 'Zoho Payments', 'ignizee-form-builder' ); ?></h3>
			<div class="wpfs-tile__tags"><span class="wpfs-chip"><?php esc_html_e( 'Payment Links', 'ignizee-form-builder' ); ?></span><span class="wpfs-chip wpfs-chip--blue"><?php esc_html_e( 'UPI · Cards · Net banking', 'ignizee-form-builder' ); ?></span></div>
			<p class="wpfs-tile__desc"><?php esc_html_e( 'Redirects to a Zoho Payments hosted payment link after submission. Payment methods are the ones enabled in your Zoho Payments account. One-time payments only.', 'ignizee-form-builder' ); ?></p>
			<div class="wpfs-kv wpfsb-tile-kv">
				<div><span><?php esc_html_e( 'Data center', 'ignizee-form-builder' ); ?></span><span><?php echo esc_html( WPFS_Payments::ZOHO_DCS[ $wpfs_zoho_keys['test']['dc'] ] ); ?></span></div>
				<div><span><?php esc_html_e( 'Sandbox account', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_zoho_set( $wpfs_zoho_keys['test'] ) ? '<span class="wpfs-success-text">' . esc_html( $wpfs_zoho_keys['test']['account'] ) . '</span>' : '—', wpfs_allowed_html() ); ?></span></div>
				<div><span><?php esc_html_e( 'Live account', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_zoho_set( $wpfs_zoho_keys['live'] ) ? '<span class="wpfs-success-text">' . esc_html( $wpfs_zoho_keys['live']['account'] ) . '</span>' : '—', wpfs_allowed_html() ); ?></span></div>
				<div><span><?php esc_html_e( 'Webhook signing key', 'ignizee-form-builder' ); ?></span><span><?php echo wp_kses( $wpfs_zoho_keys[ $wpfs_mode ]['webhook_key'] ? esc_html( wpfs_mask( $wpfs_zoho_keys[ $wpfs_mode ]['webhook_key'], 6 ) ) : '<span class="wpfs-warning-text">' . esc_html__( 'Missing', 'ignizee-form-builder' ) . '</span>', wpfs_allowed_html() ); ?></span></div>
			</div>
			<div class="wpfs-tile__actions">
				<button type="button" class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" data-modal-open="#wpfsb-modal-zoho"><?php echo wp_kses( wpfs_icon( 'key' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Manage Credentials', 'ignizee-form-builder' ); ?></button>
				<button type="submit" form="wpfsb-test-zoho" class="wpfs-btn wpfs-btn--outline wpfs-btn--sm"<?php disabled( ! $wpfs_zoho_ok ); ?>><?php echo wp_kses( wpfs_icon( 'sync' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Test', 'ignizee-form-builder' ); ?></button>
			</div>
		</article>

		<article class="wpfs-tile<?php echo $wpfs_pay['offline_enabled'] ? ' wpfs-tile--connected' : ''; ?>">
			<div class="wpfs-tile__top"><span class="wpfs-tile__logo"><?php echo wp_kses( wpfs_icon( 'account_balance' ), wpfs_allowed_html() ); ?></span><?php echo wp_kses( $wpfs_pay['offline_enabled'] ? wpfs_badge( __( 'Active', 'ignizee-form-builder' ), 'success', true ) : wpfs_badge( __( 'Off', 'ignizee-form-builder' ), 'neutral' ), wpfs_allowed_html() ); ?></div>
			<h3><?php esc_html_e( 'Offline / Bank Transfer', 'ignizee-form-builder' ); ?></h3>
			<div class="wpfs-tile__tags"><span class="wpfs-chip"><?php esc_html_e( 'Manual', 'ignizee-form-builder' ); ?></span><span class="wpfs-chip wpfs-chip--blue"><?php esc_html_e( 'Wire / Invoice', 'ignizee-form-builder' ); ?></span></div>
			<p class="wpfs-tile__desc"><?php esc_html_e( 'Shows your payment instructions in the confirmation message of forms with payments enabled (when the submitter is not sent to a payment gateway).', 'ignizee-form-builder' ); ?></p>
			<div class="wpfs-kv wpfsb-tile-kv">
				<div><span><?php esc_html_e( 'Instructions', 'ignizee-form-builder' ); ?></span><span><?php echo $wpfs_pay['offline_text'] ? esc_html( sprintf( /* translators: %d: characters */ __( '%d characters', 'ignizee-form-builder' ), strlen( $wpfs_pay['offline_text'] ) ) ) : '—'; ?></span></div>
			</div>
			<div class="wpfs-tile__actions"><a class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" href="#wpfsb-offline"><?php echo wp_kses( wpfs_icon( 'edit_note' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Edit Instructions', 'ignizee-form-builder' ); ?></a></div>
		</article>

	</div>

	<div class="wpfs-grid wpfs-grid--2 wpfs-mb">
		<?php WPFS_Admin::card_open( array( 'title' => __( 'Currency & Formats', 'ignizee-form-builder' ), 'subtitle' => __( 'Charged currency for all forms.', 'ignizee-form-builder' ), 'icon' => 'currency_exchange', 'meta' => wpfs_badge( 'ISO-4217', 'neutral' ) ) ); ?>
			<?php WPFS_Admin::field( __( 'Store currency', 'ignizee-form-builder' ), WPFS_Admin::select( 'currency', WPFS_Payments::currencies(), $wpfs_currency ) ); ?>
			<p class="wpfs-faint wpfs-mt-sm"><?php esc_html_e( 'Amounts are sent to Stripe in the smallest currency unit; zero-decimal currencies (e.g. JPY) are handled automatically. Zoho Payments accounts charge in their own currency — INR for India, USD for the United States.', 'ignizee-form-builder' ); ?></p>
		<?php WPFS_Admin::card_close(); ?>

		<?php WPFS_Admin::card_open( array( 'title' => __( 'Offline / Bank Transfer Instructions', 'ignizee-form-builder' ), 'subtitle' => __( 'Displayed on the thank-you message of forms with payments enabled.', 'ignizee-form-builder' ), 'icon' => 'account_balance', 'id' => 'wpfsb-offline', 'meta' => WPFS_Admin::toggle( 'offline_enabled', $wpfs_pay['offline_enabled'] ) ) ); ?>
			<textarea class="wpfs-input" rows="4" name="offline_text" placeholder="<?php esc_attr_e( 'Please wire funds to … within 48 hours, quoting your entry ID.', 'ignizee-form-builder' ); ?>"><?php echo esc_textarea( $wpfs_pay['offline_text'] ); ?></textarea>
			<p class="wpfs-faint wpfs-mt-sm"><?php esc_html_e( 'Plain text; line breaks are preserved.', 'ignizee-form-builder' ); ?></p>
		<?php WPFS_Admin::card_close(); ?>
	</div>
</form>

<div class="wpfs-layout wpfs-mb">
	<div class="wpfs-stack">
		<?php
		/* ---------- Forms using payments ---------- */
		$wpfs_pay_forms = array();
		foreach ( WPFS_Forms::query() as $wpfs_f ) {
			if ( ! empty( $wpfs_f->settings['payment']['enabled'] ) ) {
				$wpfs_pay_forms[] = $wpfs_f;
			}
		}
		WPFS_Admin::card_open( array( 'title' => __( 'Forms Using Payments', 'ignizee-form-builder' ), 'subtitle' => __( 'Amount and billing settings are configured per form.', 'ignizee-form-builder' ), 'icon' => 'schema', 'class' => 'wpfs-card--flush' ) );
		if ( ! $wpfs_pay_forms ) {
			WPFS_Admin::empty_state( 'credit_card_off', __( 'No forms collect payments yet', 'ignizee-form-builder' ), __( 'Enable payments in a form’s Settings › Payments tab.', 'ignizee-form-builder' ), '<a class="wpfs-btn wpfs-btn--secondary" href="' . esc_url( wpfs_admin_url( 'wpfs-form-settings', array( 'tab' => 'payments' ) ) ) . '">' . esc_html__( 'Open form settings', 'ignizee-form-builder' ) . '</a>' );
		} else {
			echo '<div class="wpfs-table-wrap"><table class="wpfs-table"><thead><tr><th>' . esc_html__( 'Form', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Amount source', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Billing', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Paid (all time)', 'ignizee-form-builder' ) . '</th><th></th></tr></thead><tbody>';
			foreach ( $wpfs_pay_forms as $wpfs_f ) {
				$wpfs_p     = $wpfs_f->settings['payment'];
				$wpfs_block = null;
				foreach ( (array) $wpfs_f->fields as $wpfs_fld ) {
					if ( 'payment' === $wpfs_fld['type'] ) {
						$wpfs_block = $wpfs_fld;
						break;
					}
				}
				if ( $wpfs_block ) {
					$wpfs_source = 'user' === $wpfs_block['amount_mode'] ? sprintf( /* translators: %s: label */ __( 'Payment block “%s” (user amount)', 'ignizee-form-builder' ), $wpfs_block['label'] ) : sprintf( /* translators: %s: amount */ __( 'Payment block (fixed %s)', 'ignizee-form-builder' ), WPFS_Admin_Payments::money( $wpfs_block['amount'] ) );
				} elseif ( 'fixed' === $wpfs_p['amount_type'] ) {
					$wpfs_source = '' !== $wpfs_p['fixed_amount'] ? sprintf( /* translators: %s: amount */ __( 'Fixed %s', 'ignizee-form-builder' ), WPFS_Admin_Payments::money( $wpfs_p['fixed_amount'] ) ) : __( 'Fixed (amount missing)', 'ignizee-form-builder' );
				} else {
					$wpfs_af     = $wpfs_p['amount_field'] ? WPFS_Forms::find_field( $wpfs_f, $wpfs_p['amount_field'] ) : null;
					$wpfs_source = $wpfs_af ? sprintf( /* translators: %s: field label */ __( 'Field “%s”', 'ignizee-form-builder' ), $wpfs_af['label'] ) : __( 'Field (not selected)', 'ignizee-form-builder' );
				}
				$wpfs_gateway = WPFS_Payments::gateway( $wpfs_f );
				$wpfs_billing = 'stripe' === $wpfs_gateway && $wpfs_p['recurring'] ? sprintf( /* translators: 1: interval, 2: trial days */ __( 'Recurring / %1$s%2$s', 'ignizee-form-builder' ), $wpfs_p['interval'], $wpfs_p['trial_days'] ? ' · ' . sprintf( _n( '%d-day trial', '%d-day trial', $wpfs_p['trial_days'], 'ignizee-form-builder' ), $wpfs_p['trial_days'] ) : '' ) : __( 'One-time', 'ignizee-form-builder' );
				$wpfs_billing = WPFS_Payments::gateway_label( $wpfs_gateway ) . ' · ' . $wpfs_billing;
				$wpfs_paid    = WPFS_Entries::count( array( 'form_id' => $wpfs_f->id, 'payment_status' => 'paid' ) );
				$wpfs_url     = wpfs_admin_url( 'wpfs-form-settings', array( 'form_id' => $wpfs_f->id, 'tab' => 'payments' ) );
				echo wp_kses( '<tr><td><a class="wpfs-table__title" href="' . esc_url( $wpfs_url ) . '">' . esc_html( $wpfs_f->title ) . '</a><div class="wpfs-table__sub">#' . (int) $wpfs_f->id . ' · ' . esc_html( ucfirst( $wpfs_f->status ) ) . '</div></td><td>' . esc_html( $wpfs_source ) . '</td><td>' . ( 'stripe' === $wpfs_gateway && $wpfs_p['recurring'] ? wpfs_badge( $wpfs_billing, 'info' ) : esc_html( $wpfs_billing ) ) . '</td><td class="wpfs-mono">' . esc_html( number_format_i18n( $wpfs_paid ) ) . '</td><td class="wpfs-right"><a class="wpfs-btn wpfs-btn--secondary wpfs-btn--sm" href="' . esc_url( $wpfs_url ) . '">' . esc_html__( 'Configure', 'ignizee-form-builder' ) . '</a></td></tr>', wpfs_allowed_html() );
			}
			echo '</tbody></table></div>';
		}
		WPFS_Admin::card_close();
		?>
	</div>
	<aside class="wpfs-stack">
		<?php WPFS_Admin::card_open( array( 'title' => __( 'Stripe Webhook Endpoint', 'ignizee-form-builder' ), 'subtitle' => __( 'Register this URL in Stripe › Developers › Webhooks.', 'ignizee-form-builder' ), 'icon' => 'webhook' ) ); ?>
			<button type="button" class="wpfs-copy wpfsb-copy-block" data-copy="<?php echo esc_attr( $wpfs_hook_url ); ?>"><code><?php echo esc_html( $wpfs_hook_url ); ?></code><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?></button>
			<p class="wpfs-label-sm wpfs-mt"><?php esc_html_e( 'Events to send', 'ignizee-form-builder' ); ?></p>
			<ul class="wpfsb-events"><?php foreach ( $wpfs_events as $wpfs_ev ) : ?><li><code><?php echo esc_html( $wpfs_ev ); ?></code></li><?php endforeach; ?></ul>
			<div class="wpfs-hint<?php echo $wpfs_pay['stripe_webhook_sec'] ? ' wpfs-hint--blue' : ''; ?> wpfs-mt-sm"><?php echo wp_kses( wpfs_icon( $wpfs_pay['stripe_webhook_sec'] ? 'verified' : 'warning' ), wpfs_allowed_html() ); ?><span><?php echo $wpfs_pay['stripe_webhook_sec'] ? esc_html__( 'Signing secret saved — events are verified before processing.', 'ignizee-form-builder' ) : esc_html__( 'Paste the endpoint’s signing secret (whsec_…) under Manage Keys, otherwise webhook events are rejected. Payments are still confirmed when customers return from Checkout.', 'ignizee-form-builder' ); ?></span></div>
		<?php WPFS_Admin::card_close(); ?>
		<?php WPFS_Admin::card_open( array( 'title' => __( 'Zoho Payments Webhook', 'ignizee-form-builder' ), 'subtitle' => __( 'Register this URL in Zoho Payments › Settings › Developer Space › Webhooks.', 'ignizee-form-builder' ), 'icon' => 'webhook' ) ); ?>
			<button type="button" class="wpfs-copy wpfsb-copy-block" data-copy="<?php echo esc_attr( $wpfs_zoho_hook ); ?>"><code><?php echo esc_html( $wpfs_zoho_hook ); ?></code><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?></button>
			<p class="wpfs-label-sm wpfs-mt"><?php esc_html_e( 'Events to send', 'ignizee-form-builder' ); ?></p>
			<ul class="wpfsb-events"><?php foreach ( $wpfs_zoho_ev as $wpfs_ev ) : ?><li><code><?php echo esc_html( $wpfs_ev ); ?></code></li><?php endforeach; ?></ul>
			<div class="wpfs-hint<?php echo $wpfs_zoho_keys[ $wpfs_mode ]['webhook_key'] ? ' wpfs-hint--blue' : ''; ?> wpfs-mt-sm"><?php echo wp_kses( wpfs_icon( $wpfs_zoho_keys[ $wpfs_mode ]['webhook_key'] ? 'verified' : 'info' ), wpfs_allowed_html() ); ?><span><?php echo $wpfs_zoho_keys[ $wpfs_mode ]['webhook_key'] ? esc_html__( 'Signing key saved — events are verified, then the payment link is re-checked with Zoho before an entry is marked paid.', 'ignizee-form-builder' ) : esc_html__( 'Optional but recommended: paste the webhook signing key under Manage Credentials. Without it, payments are still confirmed when customers return from the payment link.', 'ignizee-form-builder' ); ?></span></div>
		<?php WPFS_Admin::card_close(); ?>
	</aside>
</div>

<?php
/* ---------- Payment events ---------- */
$wpfs_logs = WPFS_Logger::query( array( 'subsystem' => 'payment', 'limit' => 15 ) );
WPFS_Admin::card_open( array( 'title' => __( 'Recent Payment Webhooks & Events', 'ignizee-form-builder' ), 'subtitle' => __( 'Checkout sessions, webhook deliveries and failures logged by the payment subsystem.', 'ignizee-form-builder' ), 'icon' => 'receipt_long', 'class' => 'wpfs-card--flush wpfs-mb', 'meta' => current_user_can( 'wpfs_view_logs' ) ? '<a class="wpfs-btn wpfs-btn--ghost wpfs-btn--sm" href="' . esc_url( wpfs_admin_url( 'wpfs-logs', array( 'subsystem' => 'payment' ) ) ) . '">' . esc_html__( 'Open Error Logs', 'ignizee-form-builder' ) . '</a>' : '' ) );
if ( ! $wpfs_logs ) {
	WPFS_Admin::empty_state( 'receipt_long', __( 'No payment events yet', 'ignizee-form-builder' ), __( 'Events appear when a checkout session is created or Stripe sends a webhook.', 'ignizee-form-builder' ) );
} else {
	echo '<div class="wpfs-table-wrap"><table class="wpfs-table"><thead><tr><th>' . esc_html__( 'Status', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Event', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Entry', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Amount', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Time', 'ignizee-form-builder' ) . '</th></tr></thead><tbody>';
	foreach ( $wpfs_logs as $wpfs_lg ) {
		$wpfs_ctx   = wpfs_json_decode( $wpfs_lg->context );
		$wpfs_entry = ! empty( $wpfs_lg->entry_id ) ? (int) $wpfs_lg->entry_id : ( ! empty( $wpfs_ctx['entry_id'] ) ? (int) $wpfs_ctx['entry_id'] : 0 );
		$wpfs_elink = $wpfs_entry ? '<a href="' . esc_url( wpfs_admin_url( 'wpfs-entries', array_filter( array( 'form_id' => (int) $wpfs_lg->form_id, 'entry' => $wpfs_entry ) ) ) ) . '">#' . $wpfs_entry . '</a>' : '—';
		$wpfs_amt   = isset( $wpfs_ctx['amount'] ) && '' !== $wpfs_ctx['amount'] ? WPFS_Admin_Payments::money( $wpfs_ctx['amount'], isset( $wpfs_ctx['currency'] ) ? $wpfs_ctx['currency'] : '' ) : '—';
		echo wp_kses( '<tr><td><span class="wpfs-level wpfs-level--' . esc_attr( $wpfs_lg->level ) . '">' . esc_html( $wpfs_lg->code ) . '</span></td><td>' . ( ! empty( $wpfs_ctx['event'] ) ? '<code>' . esc_html( $wpfs_ctx['event'] ) . '</code>' : '' ) . '<div class="wpfs-table__sub">' . esc_html( $wpfs_lg->message ) . '</div></td><td>' . $wpfs_elink . '</td><td class="wpfs-mono wpfs-nowrap">' . esc_html( $wpfs_amt ) . '</td><td class="wpfs-nowrap">' . esc_html( wpfs_time_ago( $wpfs_lg->created_at ) ) . '</td></tr>', wpfs_allowed_html() );
	}
	echo '</tbody></table></div>';
}
WPFS_Admin::card_close();

/* ---------- Recent paid / pending / failed entries ---------- */
$wpfs_entries = WPFS_Entries::query( array( 'has_payment' => 1, 'limit' => 10 ) );
WPFS_Admin::card_open( array( 'title' => __( 'Recent Payment Entries', 'ignizee-form-builder' ), 'subtitle' => __( 'Latest submissions with a payment status.', 'ignizee-form-builder' ), 'icon' => 'payments', 'class' => 'wpfs-card--flush' ) );
if ( ! $wpfs_entries ) {
	WPFS_Admin::empty_state( 'payments', __( 'No payment entries yet', 'ignizee-form-builder' ) );
} else {
	$wpfs_titles = array();
	$wpfs_tones  = array( 'paid' => 'success', 'pending' => 'warning', 'failed' => 'danger', 'cancelled' => 'neutral', 'refunded' => 'info' );
	echo '<div class="wpfs-table-wrap"><table class="wpfs-table"><thead><tr><th>' . esc_html__( 'Entry', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Form', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Customer', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Status', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Amount', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Gateway', 'ignizee-form-builder' ) . '</th><th>' . esc_html__( 'Submitted', 'ignizee-form-builder' ) . '</th></tr></thead><tbody>';
	foreach ( $wpfs_entries as $wpfs_en ) {
		if ( ! isset( $wpfs_titles[ $wpfs_en->form_id ] ) ) {
			$wpfs_fo                     = WPFS_Forms::get( $wpfs_en->form_id );
			$wpfs_titles[ $wpfs_en->form_id ] = $wpfs_fo ? $wpfs_fo->title : '#' . $wpfs_en->form_id;
		}
		$wpfs_st  = (string) $wpfs_en->payment_status;
		$wpfs_cur = isset( $wpfs_en->meta['currency'] ) ? $wpfs_en->meta['currency'] : '';
		echo wp_kses( '<tr><td><a class="wpfs-mono" href="' . esc_url( wpfs_admin_url( 'wpfs-entries', array( 'form_id' => $wpfs_en->form_id, 'entry' => $wpfs_en->id ) ) ) . '">#' . (int) $wpfs_en->id . '</a></td><td>' . esc_html( $wpfs_titles[ $wpfs_en->form_id ] ) . '</td><td>' . esc_html( $wpfs_en->email ? $wpfs_en->email : '—' ) . '</td><td>' . wpfs_badge( ucfirst( $wpfs_st ), isset( $wpfs_tones[ $wpfs_st ] ) ? $wpfs_tones[ $wpfs_st ] : 'neutral', true ) . '</td><td class="wpfs-mono wpfs-nowrap">' . esc_html( (float) $wpfs_en->payment_amount > 0 ? WPFS_Admin_Payments::money( $wpfs_en->payment_amount, $wpfs_cur ) : '—' ) . '</td><td>' . esc_html( isset( $wpfs_en->meta['gateway'] ) ? ucfirst( $wpfs_en->meta['gateway'] ) . ( isset( $wpfs_en->meta['mode'] ) ? ' (' . $wpfs_en->meta['mode'] . ')' : '' ) : '—' ) . '</td><td class="wpfs-nowrap">' . esc_html( wpfs_time_ago( $wpfs_en->created_at ) ) . '</td></tr>', wpfs_allowed_html() );
	}
	echo '</tbody></table></div>';
}
WPFS_Admin::card_close();

/* ---------- Stripe keys modal ---------- */
$wpfs_key_input = function ( $wpfs_key, $wpfs_label, $wpfs_placeholder ) use ( $wpfs_pay ) {
	$wpfs_stored = (string) $wpfs_pay[ $wpfs_key ];
	$wpfs_ph     = $wpfs_stored ? sprintf( /* translators: %s: masked key */ __( 'Saved: %s — leave blank to keep', 'ignizee-form-builder' ), wpfs_mask( $wpfs_stored, 8 ) ) : $wpfs_placeholder;
	$wpfs_html   = '<div class="wpfs-input-group"><input class="wpfs-input wpfs-input--mono" type="password" autocomplete="new-password" id="wpfsb-' . esc_attr( $wpfs_key ) . '" name="' . esc_attr( $wpfs_key ) . '" value="" placeholder="' . esc_attr( $wpfs_ph ) . '"><button type="button" class="wpfs-btn wpfs-btn--secondary" data-reveal="#wpfsb-' . esc_attr( $wpfs_key ) . '">' . wpfs_icon( 'visibility' ) . '</button></div>';
	if ( $wpfs_stored ) {
		$wpfs_html .= '<label class="wpfs-faint wpfs-flex"><input type="checkbox" name="remove_keys[]" value="' . esc_attr( $wpfs_key ) . '"> ' . esc_html__( 'Remove saved value', 'ignizee-form-builder' ) . '</label>';
	}
	WPFS_Admin::field( $wpfs_label, $wpfs_html );
};
?>
<div class="wpfs-modal" id="wpfsb-modal-stripe" hidden role="dialog" aria-modal="true">
	<div class="wpfs-modal__dialog">
		<div class="wpfs-modal__head"><h2 class="wpfs-flex"><?php echo wp_kses( wpfs_icon( 'key' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Stripe API Keys', 'ignizee-form-builder' ); ?></h2><button type="button" class="wpfs-btn wpfs-btn--icon" data-modal-close aria-label="<?php esc_attr_e( 'Close', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'close' ), wpfs_allowed_html() ); ?></button></div>
		<form method="post" action="<?php echo esc_url( $wpfs_post_url ); ?>">
			<div class="wpfs-modal__body wpfs-stack">
				<?php WPFS_Admin::form_fields( 'save_payments' ); ?>
				<p class="wpfs-muted"><?php printf( /* translators: %s: link */ esc_html__( 'Find your keys in the %s. Saved keys are never displayed; leave a field blank to keep its current value.', 'ignizee-form-builder' ), '<a href="https://dashboard.stripe.com/apikeys" target="_blank" rel="noopener">' . esc_html__( 'Stripe dashboard', 'ignizee-form-builder' ) . '</a>' ); ?></p>
				<h3><?php esc_html_e( 'Test mode', 'ignizee-form-builder' ); ?></h3>
				<div class="wpfs-grid wpfs-grid--2">
					<?php $wpfs_key_input( 'stripe_test_pk', __( 'Publishable key', 'ignizee-form-builder' ), 'pk_test_…' ); ?>
					<?php $wpfs_key_input( 'stripe_test_sk', __( 'Secret key', 'ignizee-form-builder' ), 'sk_test_…' ); ?>
				</div>
				<h3><?php esc_html_e( 'Live mode', 'ignizee-form-builder' ); ?></h3>
				<div class="wpfs-grid wpfs-grid--2">
					<?php $wpfs_key_input( 'stripe_live_pk', __( 'Publishable key', 'ignizee-form-builder' ), 'pk_live_…' ); ?>
					<?php $wpfs_key_input( 'stripe_live_sk', __( 'Secret key', 'ignizee-form-builder' ), 'sk_live_…' ); ?>
				</div>
				<h3><?php esc_html_e( 'Webhook', 'ignizee-form-builder' ); ?></h3>
				<div class="wpfs-fieldset"><label class="wpfs-fieldset__label"><?php esc_html_e( 'Endpoint URL', 'ignizee-form-builder' ); ?></label><button type="button" class="wpfs-copy wpfsb-copy-block" data-copy="<?php echo esc_attr( $wpfs_hook_url ); ?>"><code><?php echo esc_html( $wpfs_hook_url ); ?></code><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?></button>
					<p class="wpfs-fieldset__help"><?php echo esc_html__( 'Enable these events:', 'ignizee-form-builder' ) . ' ' . esc_html( implode( ', ', $wpfs_events ) ); ?></p></div>
				<?php $wpfs_key_input( 'stripe_webhook_sec', __( 'Webhook signing secret', 'ignizee-form-builder' ), 'whsec_…' ); ?>
			</div>
			<div class="wpfs-modal__foot">
				<button type="button" class="wpfs-btn wpfs-btn--secondary" data-modal-close><?php esc_html_e( 'Cancel', 'ignizee-form-builder' ); ?></button>
				<button type="submit" class="wpfs-btn"><?php echo wp_kses( wpfs_icon( 'save' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Save Keys', 'ignizee-form-builder' ); ?></button>
			</div>
		</form>
	</div>
</div>

<div class="wpfs-modal" id="wpfsb-modal-zoho" hidden role="dialog" aria-modal="true">
	<div class="wpfs-modal__dialog">
		<div class="wpfs-modal__head"><h2 class="wpfs-flex"><?php echo wp_kses( wpfs_icon( 'key' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Zoho Payments Credentials', 'ignizee-form-builder' ); ?></h2><button type="button" class="wpfs-btn wpfs-btn--icon" data-modal-close aria-label="<?php esc_attr_e( 'Close', 'ignizee-form-builder' ); ?>"><?php echo wp_kses( wpfs_icon( 'close' ), wpfs_allowed_html() ); ?></button></div>
		<form method="post" action="<?php echo esc_url( $wpfs_post_url ); ?>">
			<div class="wpfs-modal__body wpfs-stack">
				<?php WPFS_Admin::form_fields( 'save_payments' ); ?>
				<p class="wpfs-muted">
					<?php
					printf(
						/* translators: 1: OAuth docs link, 2: sandbox docs link */
						esc_html__( 'Create a Self Client in the Zoho API Console and generate a refresh token as described in the %1$s. Sandbox and live are separate Zoho Payments accounts with their own client and token — see %2$s. Saved values are never displayed; leave a field blank to keep it.', 'ignizee-form-builder' ),
						'<a href="https://www.zoho.com/in/payments/api/v1/authentication/" target="_blank" rel="noopener">' . esc_html__( 'Zoho Payments authentication guide', 'ignizee-form-builder' ) . '</a>',
						'<a href="https://www.zoho.com/in/payments/developerdocs/sandbox/setup/" target="_blank" rel="noopener">' . esc_html__( 'Setting up the sandbox', 'ignizee-form-builder' ) . '</a>'
					);
					?>
				</p>
				<div class="wpfs-hint wpfs-hint--blue"><?php echo wp_kses( wpfs_icon( 'info' ), wpfs_allowed_html() ); ?><span><?php esc_html_e( 'Required scopes — live: ZohoPay.payments.CREATE, ZohoPay.payments.READ. Sandbox: ZohoPaySandbox.payments.CREATE, ZohoPaySandbox.payments.READ. The account ID is under Settings › Account Details in Zoho Payments.', 'ignizee-form-builder' ); ?></span></div>
				<?php WPFS_Admin::field( __( 'Data center', 'ignizee-form-builder' ), WPFS_Admin::select( 'zoho_dc', WPFS_Payments::ZOHO_DCS, $wpfs_zoho_keys['test']['dc'] ), __( 'Where your Zoho Payments account is registered.', 'ignizee-form-builder' ) ); ?>
				<?php foreach ( array( 'test' => __( 'Sandbox (test mode)', 'ignizee-form-builder' ), 'live' => __( 'Live mode', 'ignizee-form-builder' ) ) as $wpfs_zm => $wpfs_zlabel ) : ?>
					<h3><?php echo esc_html( $wpfs_zlabel ); ?></h3>
					<div class="wpfs-grid wpfs-grid--2">
						<?php $wpfs_key_input( 'zoho_' . $wpfs_zm . '_account', __( 'Account ID', 'ignizee-form-builder' ), '60012345678' ); ?>
						<?php $wpfs_key_input( 'zoho_' . $wpfs_zm . '_client_id', __( 'Client ID', 'ignizee-form-builder' ), '1000.…' ); ?>
						<?php $wpfs_key_input( 'zoho_' . $wpfs_zm . '_client_secret', __( 'Client secret', 'ignizee-form-builder' ), '••••••••' ); ?>
						<?php $wpfs_key_input( 'zoho_' . $wpfs_zm . '_refresh_token', __( 'Refresh token', 'ignizee-form-builder' ), '1000.….…' ); ?>
					</div>
					<?php $wpfs_key_input( 'zoho_' . $wpfs_zm . '_webhook_key', __( 'Webhook signing key (optional)', 'ignizee-form-builder' ), '••••••••' ); ?>
				<?php endforeach; ?>
				<div class="wpfs-fieldset"><label class="wpfs-fieldset__label"><?php esc_html_e( 'Webhook endpoint URL', 'ignizee-form-builder' ); ?></label><button type="button" class="wpfs-copy wpfsb-copy-block" data-copy="<?php echo esc_attr( $wpfs_zoho_hook ); ?>"><code><?php echo esc_html( $wpfs_zoho_hook ); ?></code><?php echo wp_kses( wpfs_icon( 'content_copy' ), wpfs_allowed_html() ); ?></button>
					<p class="wpfs-fieldset__help"><?php echo esc_html__( 'Subscribe to:', 'ignizee-form-builder' ) . ' ' . esc_html( implode( ', ', $wpfs_zoho_ev ) ); ?></p></div>
			</div>
			<div class="wpfs-modal__foot">
				<button type="button" class="wpfs-btn wpfs-btn--secondary" data-modal-close><?php esc_html_e( 'Cancel', 'ignizee-form-builder' ); ?></button>
				<button type="submit" class="wpfs-btn"><?php echo wp_kses( wpfs_icon( 'save' ), wpfs_allowed_html() ); ?><?php esc_html_e( 'Save Credentials', 'ignizee-form-builder' ); ?></button>
			</div>
		</form>
	</div>
</div>
