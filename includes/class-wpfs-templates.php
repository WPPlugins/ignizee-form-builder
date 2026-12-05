<?php
/**
 * Built-in form blueprints for the Template Hub.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WPFS_Templates {

	public static function categories() {
		return array(
			'lead'        => __( 'Lead Generation & Sales', 'ignizee-form-builder' ),
			'contact'     => __( 'Contact & Feedback', 'ignizee-form-builder' ),
			'commerce'    => __( 'E-Commerce & Payments', 'ignizee-form-builder' ),
			'event'       => __( 'Event Registration', 'ignizee-form-builder' ),
			'survey'      => __( 'Surveys & CSAT', 'ignizee-form-builder' ),
			'hr'          => __( 'HR & Applications', 'ignizee-form-builder' ),
			'steps'       => __( 'Conversational & Steps', 'ignizee-form-builder' ),
			'healthcare'  => __( 'Healthcare', 'ignizee-form-builder' ),
			'education'   => __( 'Education', 'ignizee-form-builder' ),
			'realestate'  => __( 'Real Estate & Property', 'ignizee-form-builder' ),
			'nonprofit'   => __( 'Nonprofit & Community', 'ignizee-form-builder' ),
			'hospitality' => __( 'Hospitality & Travel', 'ignizee-form-builder' ),
			'operations'  => __( 'IT & Operations', 'ignizee-form-builder' ),
		);
	}

	private static function f( $type, $label, $extra = array() ) {
		static $n = 0;
		$n++;
		$key = isset( $extra['key'] ) ? $extra['key'] : sanitize_key( str_replace( ' ', '_', strtolower( $label ) ) );
		return array_merge(
			array(
				'id'       => 'fld_' . substr( md5( $label . $n ), 0, 6 ),
				'type'     => $type,
				'label'    => $label,
				'key'      => $key ? $key : 'field_' . $n,
				'required' => false,
				'width'    => 'full',
			),
			$extra
		);
	}

	private static function opts( array $labels ) {
		return array_map(
			function ( $l ) {
				return array( 'label' => $l, 'value' => $l );
			},
			$labels
		);
	}

	public static function all() {
		$t = array();

		$t['simple-contact'] = array(
			'title'    => 'Simple Contact',
			'category' => 'contact',
			'desc'     => 'Name, email, inquiry selector and message — the essential contact form.',
			'badge'    => 'Essential',
			'caps'     => array(),
			'fill'     => '~45s',
			'fields'   => array(
				self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half', 'placeholder' => 'Jane Doe' ) ),
				self::f( 'email', 'Email Address', array( 'required' => true, 'width' => 'half', 'placeholder' => 'name@company.com' ) ),
				self::f( 'select', 'Inquiry Type', array( 'options' => self::opts( array( 'General question', 'Sales', 'Support', 'Partnership' ) ) ) ),
				self::f( 'textarea', 'Message', array( 'required' => true, 'placeholder' => 'How can we help?' ) ),
			),
			'settings' => array( 'heading' => 'Get in Touch', 'description' => 'We respond within one business day.', 'submit_label' => 'Send Message' ),
		);

		$cl = self::f( 'radio', 'Project Budget Range', array( 'layout' => 'cards', 'options' => self::opts( array( '$5k - $15k', '$15k - $40k', '$40k+' ) ) ) );
		$si = self::f( 'select', 'Service Inquiry', array( 'required' => true, 'options' => self::opts( array( 'Custom Web Design', 'Plugin Support', 'SEO & Marketing', 'Headless Integration' ) ) ) );
		$cl['logic'] = array( 'enabled' => true, 'action' => 'show', 'match' => 'all', 'rules' => array( array( 'field' => $si['id'], 'operator' => 'is_not', 'value' => 'Plugin Support' ) ) );
		$t['lead-intake'] = array(
			'title'    => 'Client Intake & Quote Request',
			'category' => 'lead',
			'desc'     => 'Lead capture with service selector, budget tiers shown via conditional logic, and clean field keys.',
			'badge'    => 'Logic',
			'caps'     => array( 'logic' ),
			'fill'     => '~1.2 min',
			'fields'   => array(
				self::f( 'text', 'Full Name', array( 'required' => true, 'key' => 'full_name', 'placeholder' => 'Jane Doe', 'help' => 'Your legal or preferred name.' ) ),
				self::f( 'email', 'Business Email', array( 'required' => true, 'key' => 'business_email', 'placeholder' => 'name@organization.com' ) ),
				self::f( 'phone', 'Phone', array( 'key' => 'phone', 'width' => 'half' ) ),
				self::f( 'text', 'Company', array( 'key' => 'company', 'width' => 'half' ) ),
				$si,
				$cl,
				self::f( 'textarea', 'Project Scope & Deliverables', array( 'key' => 'project_scope', 'placeholder' => 'Outline goals, timelines, deliverables…' ) ),
				self::f( 'consent', '', array( 'required' => true ) ),
			),
			'settings' => array( 'eyebrow' => 'Lead Pipeline', 'heading' => 'Get in Touch', 'description' => 'We respond within 24 hours to review your project scope.', 'submit_label' => 'Send Inquiry' ),
		);

		$t['multistep-qualifier'] = array(
			'title'    => 'Enterprise Multi-step Lead Qualifier',
			'category' => 'steps',
			'desc'     => 'Three-step qualifier: contact, company profile, and needs — with progress bar and per-step validation.',
			'badge'    => 'Multi-Step',
			'caps'     => array( 'multipage', 'logic' ),
			'fill'     => '~2.2 min',
			'spotlight'=> true,
			'fields'   => array(
				self::f( 'step', 'Contact' ),
				self::f( 'text', 'Full Name', array( 'required' => true, 'key' => 'full_name' ) ),
				self::f( 'email', 'Work Email', array( 'required' => true, 'key' => 'work_email' ) ),
				self::f( 'step', 'Company' ),
				self::f( 'text', 'Company Name', array( 'required' => true, 'key' => 'company' ) ),
				self::f( 'select', 'Team Size', array( 'required' => true, 'options' => self::opts( array( '1 - 10', '10 - 50', '50 - 250', '250+' ) ) ) ),
				self::f( 'url', 'Website', array( 'key' => 'website' ) ),
				self::f( 'step', 'Needs' ),
				self::f( 'checkbox', 'Interested In', array( 'options' => self::opts( array( 'Online Forms', 'Payments', 'Analytics', 'Custom Development' ) ) ) ),
				self::f( 'select', 'Timeline', array( 'options' => self::opts( array( 'This month', 'This quarter', 'Later' ) ) ) ),
				self::f( 'textarea', 'Anything else?' ),
			),
			'settings' => array( 'heading' => 'Book a Demo', 'description' => 'Tell us about your team — takes about two minutes.', 'submit_label' => 'Request Demo' ),
		);

		$t['csat-nps'] = array(
			'title'    => 'CSAT & NPS Survey',
			'category' => 'survey',
			'desc'     => 'Star rating, likelihood-to-recommend score, and open feedback.',
			'badge'    => 'Survey',
			'caps'     => array(),
			'fill'     => '~45s',
			'fields'   => array(
				self::f( 'rating', 'How satisfied are you overall?', array( 'required' => true, 'max' => 5 ) ),
				self::f( 'radio', 'How likely are you to recommend us?', array( 'layout' => 'inline', 'required' => true, 'options' => self::opts( array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10' ) ) ) ),
				self::f( 'textarea', 'What could we do better?' ),
				self::f( 'email', 'Email (optional, for follow-up)' ),
			),
			'settings' => array( 'heading' => 'How did we do?', 'submit_label' => 'Send Feedback' ),
		);

		$t['stripe-checkout'] = array(
			'title'    => 'Product Order & Checkout',
			'category' => 'commerce',
			'desc'     => 'Plan selector with Stripe Checkout hand-off, billing details and receipt email.',
			'badge'    => 'Stripe',
			'caps'     => array( 'stripe' ),
			'fill'     => '~2 min',
			'fields'   => array(
				self::f( 'radio', 'Plan', array( 'required' => true, 'layout' => 'cards', 'key' => 'plan', 'options' => array( array( 'label' => 'Starter — $19', 'value' => '19' ), array( 'label' => 'Standard — $49', 'value' => '49' ), array( 'label' => 'Pro — $99', 'value' => '99' ) ) ) ),
				self::f( 'text', 'Full Name', array( 'required' => true, 'key' => 'full_name' ) ),
				self::f( 'email', 'Email', array( 'required' => true, 'key' => 'email' ) ),
				self::f( 'address', 'Billing Address', array( 'key' => 'billing_address' ) ),
			),
			'settings' => array( 'heading' => 'Checkout', 'submit_label' => 'Continue to Payment', 'payment' => array( 'enabled' => true, 'amount_type' => 'field' ) ),
		);

		$t['job-application'] = array(
			'title'    => 'Job Application & Resume',
			'category' => 'hr',
			'desc'     => 'Applicant details, role selector, portfolio link and resume upload with file-type limits.',
			'badge'    => 'Uploads',
			'caps'     => array( 'uploads' ),
			'fill'     => '~3 min',
			'fields'   => array(
				self::f( 'text', 'Full Name', array( 'required' => true ) ),
				self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'phone', 'Phone', array( 'width' => 'half' ) ),
				self::f( 'select', 'Position', array( 'required' => true, 'options' => self::opts( array( 'Frontend Engineer', 'Backend Engineer', 'Product Designer', 'Customer Success' ) ) ) ),
				self::f( 'url', 'LinkedIn / Portfolio' ),
				self::f( 'file', 'Resume (PDF)', array( 'required' => true, 'file_types' => 'pdf,doc,docx', 'max_mb' => 10 ) ),
				self::f( 'textarea', 'Cover Letter' ),
				self::f( 'consent', '', array( 'required' => true ) ),
			),
			'settings' => array( 'heading' => 'Apply Now', 'submit_label' => 'Submit Application' ),
		);

		$t['event-rsvp'] = array(
			'title'    => 'Event RSVP & Tickets',
			'category' => 'event',
			'desc'     => 'Attendance, ticket tier, guest count and dietary preferences.',
			'badge'    => 'Events',
			'caps'     => array( 'logic' ),
			'fill'     => '~1.5 min',
			'fields'   => array(
				self::f( 'text', 'Full Name', array( 'required' => true ) ),
				self::f( 'email', 'Email', array( 'required' => true ) ),
				self::f( 'radio', 'Ticket', array( 'required' => true, 'layout' => 'cards', 'options' => self::opts( array( 'General', 'VIP' ) ) ) ),
				self::f( 'number', 'Number of Guests', array( 'min' => 0, 'max' => 5, 'default' => '0' ) ),
				self::f( 'checkbox', 'Dietary Preferences', array( 'options' => self::opts( array( 'Vegetarian', 'Vegan', 'Gluten-free', 'None' ) ) ) ),
			),
			'settings' => array( 'heading' => 'RSVP', 'submit_label' => 'Reserve My Spot' ),
		);

		$t['newsletter'] = array(
			'title'    => 'Newsletter Opt-in',
			'category' => 'lead',
			'desc'     => 'Compact subscribe block with email and consent.',
			'badge'    => 'Newsletter',
			'caps'     => array(),
			'fill'     => '~20s',
			'fields'   => array(
				self::f( 'email', 'Email', array( 'required' => true, 'placeholder' => 'email@domain.com' ) ),
				self::f( 'consent', 'Yes, send me product updates.', array( 'required' => true ) ),
			),
			'settings' => array( 'submit_label' => 'Subscribe', 'success_message' => 'Thanks! Please check your inbox to confirm.' ),
		);

		$t['support-ticket'] = array(
			'title'    => 'Support Ticket',
			'category' => 'contact',
			'desc'     => 'Priority, product area, screenshot upload and description.',
			'badge'    => 'Helpdesk',
			'caps'     => array( 'uploads' ),
			'fill'     => '~1.5 min',
			'fields'   => array(
				self::f( 'text', 'Name', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'select', 'Priority', array( 'required' => true, 'options' => self::opts( array( 'Low', 'Normal', 'High', 'Urgent' ) ) ) ),
				self::f( 'text', 'Subject', array( 'required' => true ) ),
				self::f( 'textarea', 'Describe the issue', array( 'required' => true ) ),
				self::f( 'file', 'Screenshot', array( 'file_types' => 'png,jpg,jpeg,gif,pdf', 'max_mb' => 5 ) ),
			),
			'settings' => array( 'heading' => 'Open a Support Ticket', 'submit_label' => 'Submit Ticket' ),
		);

		$t['appointment'] = array(
			'title'    => 'Booking & Consultation',
			'category' => 'event',
			'desc'     => 'Preferred date, time slot, consultation type and notes.',
			'badge'    => 'Scheduling',
			'caps'     => array(),
			'fill'     => '~1 min',
			'fields'   => array(
				self::f( 'text', 'Full Name', array( 'required' => true ) ),
				self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'phone', 'Phone', array( 'width' => 'half' ) ),
				self::f( 'date', 'Preferred Date', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'select', 'Time Slot', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'Morning (9–12)', 'Afternoon (12–4)', 'Evening (4–7)' ) ) ) ),
				self::f( 'radio', 'Consultation Type', array( 'options' => self::opts( array( 'Video call', 'Phone', 'In person' ) ) ) ),
				self::f( 'textarea', 'Notes' ),
			),
			'settings' => array( 'heading' => 'Book a Consultation', 'submit_label' => 'Request Booking' ),
		);

		$t['medical-intake'] = array(
			'title'    => 'Patient Intake & Consent',
			'category' => 'healthcare',
			'desc'     => 'Patient details, visit reason and explicit consent. Pair with SHA-256 IP hashing and retention.',
			'badge'    => 'Consent',
			'caps'     => array(),
			'fill'     => '~2.5 min',
			'fields'   => array(
				self::f( 'text', 'Patient Name', array( 'required' => true ) ),
				self::f( 'date', 'Date of Birth', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'phone', 'Phone', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'email', 'Email' ),
				self::f( 'textarea', 'Reason for Visit', array( 'required' => true ) ),
				self::f( 'consent', 'I consent to the processing of my health information for this appointment.', array( 'required' => true ) ),
			),
			'settings' => array( 'heading' => 'Patient Intake', 'submit_label' => 'Submit' ),
		);

		$t['donation'] = array(
			'title'    => 'Donation',
			'category' => 'nonprofit',
			'desc'     => 'Donor-chosen amount with Stripe Checkout and optional monthly giving.',
			'badge'    => 'Stripe',
			'caps'     => array( 'stripe' ),
			'fill'     => '~1 min',
			'fields'   => array(
				self::f( 'payment', 'Donation Amount', array( 'amount_mode' => 'user', 'amount' => 25, 'required' => true ) ),
				self::f( 'text', 'Full Name', array( 'required' => true ) ),
				self::f( 'email', 'Email', array( 'required' => true ) ),
			),
			'settings' => array( 'heading' => 'Support Our Work', 'submit_label' => 'Donate', 'payment' => array( 'enabled' => true ) ),
		);

		$t['callback-request'] = array(
			'title'    => 'Callback Request',
			'category' => 'lead',
			'desc'     => 'Short form for prospects who prefer a phone call, with best time to reach them.',
			'badge'    => 'Quick',
			'caps'     => array(),
			'fill'     => '~30s',
			'fields'   => array(
				self::f( 'text', 'Name', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'phone', 'Phone Number', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'select', 'Best Time to Call', array( 'options' => self::opts( array( 'Morning', 'Afternoon', 'Evening' ) ) ) ),
				self::f( 'text', 'What would you like to discuss?' ),
			),
			'settings' => array( 'heading' => 'Request a Callback', 'description' => 'Leave your number and we’ll call you back.', 'submit_label' => 'Call Me Back' ),
		);

		$wt = self::f( 'radio', 'Will you need ongoing maintenance?', array( 'layout' => 'inline', 'options' => self::opts( array( 'Yes', 'No', 'Not sure' ) ) ) );
		$pt = self::f( 'select', 'Project Type', array( 'required' => true, 'options' => self::opts( array( 'New website', 'Redesign', 'E-commerce store', 'Landing page' ) ) ) );
		$wt['logic'] = array( 'enabled' => true, 'action' => 'show', 'match' => 'any', 'rules' => array( array( 'field' => $pt['id'], 'operator' => 'is', 'value' => 'New website' ), array( 'field' => $pt['id'], 'operator' => 'is', 'value' => 'E-commerce store' ) ) );
		$t['website-quote'] = array(
			'title'    => 'Website Project Quote',
			'category' => 'lead',
			'desc'     => 'Project type, page count, deadline and budget — maintenance question appears only for new builds.',
			'badge'    => 'Logic',
			'caps'     => array( 'logic' ),
			'fill'     => '~1.5 min',
			'fields'   => array(
				self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
				$pt,
				self::f( 'number', 'Estimated Number of Pages', array( 'min' => 1, 'max' => 500, 'width' => 'half' ) ),
				self::f( 'date', 'Target Launch Date', array( 'width' => 'half' ) ),
				$wt,
				self::f( 'url', 'Current Website' ),
				self::f( 'textarea', 'Project Details' ),
			),
			'settings' => array( 'heading' => 'Get a Website Quote', 'submit_label' => 'Request Quote' ),
		);

		$t['product-feedback'] = array(
			'title'    => 'Product Feedback',
			'category' => 'contact',
			'desc'     => 'Feature area, rating, what users love and what they would change.',
			'badge'    => 'Feedback',
			'caps'     => array(),
			'fill'     => '~1 min',
			'fields'   => array(
				self::f( 'select', 'Which part of the product?', array( 'required' => true, 'options' => self::opts( array( 'Onboarding', 'Dashboard', 'Reports', 'Mobile app', 'Other' ) ) ) ),
				self::f( 'rating', 'Overall rating', array( 'required' => true, 'max' => 5 ) ),
				self::f( 'textarea', 'What do you like most?' ),
				self::f( 'textarea', 'What would you change?' ),
				self::f( 'email', 'Email (optional)' ),
			),
			'settings' => array( 'heading' => 'Share Your Feedback', 'submit_label' => 'Send Feedback' ),
		);

		$t['bug-report'] = array(
			'title'    => 'Bug Report',
			'category' => 'contact',
			'desc'     => 'Steps to reproduce, expected vs actual behaviour, environment and screenshot.',
			'badge'    => 'Uploads',
			'caps'     => array( 'uploads' ),
			'fill'     => '~2 min',
			'fields'   => array(
				self::f( 'email', 'Your Email', array( 'required' => true ) ),
				self::f( 'select', 'Severity', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'Minor', 'Major', 'Blocker' ) ) ) ),
				self::f( 'text', 'Browser / Device', array( 'width' => 'half', 'placeholder' => 'Chrome 129 on macOS' ) ),
				self::f( 'textarea', 'Steps to Reproduce', array( 'required' => true, 'placeholder' => "1. Go to…\n2. Click…" ) ),
				self::f( 'textarea', 'Expected Result' ),
				self::f( 'textarea', 'Actual Result', array( 'required' => true ) ),
				self::f( 'file', 'Screenshot or Recording', array( 'file_types' => 'png,jpg,jpeg,gif,pdf', 'max_mb' => 10 ) ),
			),
			'settings' => array( 'heading' => 'Report a Bug', 'submit_label' => 'Submit Report' ),
		);

		$t['workshop-registration'] = array(
			'title'    => 'Workshop Registration',
			'category' => 'event',
			'desc'     => 'Session picker, experience level and accessibility needs for classes and workshops.',
			'badge'    => 'Events',
			'caps'     => array(),
			'fill'     => '~1 min',
			'fields'   => array(
				self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'radio', 'Session', array( 'required' => true, 'layout' => 'cards', 'options' => self::opts( array( 'Morning session', 'Afternoon session' ) ) ) ),
				self::f( 'select', 'Experience Level', array( 'options' => self::opts( array( 'Beginner', 'Intermediate', 'Advanced' ) ) ) ),
				self::f( 'textarea', 'Accessibility or other requirements' ),
			),
			'settings' => array( 'heading' => 'Register for the Workshop', 'submit_label' => 'Register' ),
		);

		$t['post-event-survey'] = array(
			'title'    => 'Post-Event Survey',
			'category' => 'survey',
			'desc'     => 'Rate the event, speakers and venue, and collect suggestions for next time.',
			'badge'    => 'Survey',
			'caps'     => array(),
			'fill'     => '~1 min',
			'fields'   => array(
				self::f( 'rating', 'Overall event', array( 'required' => true, 'max' => 5 ) ),
				self::f( 'rating', 'Speakers & content', array( 'max' => 5 ) ),
				self::f( 'rating', 'Venue & organisation', array( 'max' => 5 ) ),
				self::f( 'radio', 'Would you attend again?', array( 'layout' => 'inline', 'options' => self::opts( array( 'Yes', 'Maybe', 'No' ) ) ) ),
				self::f( 'textarea', 'Suggestions for next time' ),
			),
			'settings' => array( 'heading' => 'How was the event?', 'submit_label' => 'Submit' ),
		);

		$t['employee-satisfaction'] = array(
			'title'    => 'Employee Satisfaction Survey',
			'category' => 'survey',
			'desc'     => 'Anonymous pulse check on workload, management, growth and wellbeing.',
			'badge'    => 'Anonymous',
			'caps'     => array(),
			'fill'     => '~2 min',
			'fields'   => array(
				self::f( 'select', 'Department', array( 'options' => self::opts( array( 'Engineering', 'Sales', 'Marketing', 'Operations', 'Other' ) ) ) ),
				self::f( 'rating', 'I feel valued at work', array( 'required' => true, 'max' => 5 ) ),
				self::f( 'rating', 'My workload is manageable', array( 'required' => true, 'max' => 5 ) ),
				self::f( 'rating', 'I have opportunities to grow', array( 'required' => true, 'max' => 5 ) ),
				self::f( 'rating', 'My manager supports me', array( 'required' => true, 'max' => 5 ) ),
				self::f( 'textarea', 'What one thing would improve your experience?' ),
			),
			'settings' => array( 'heading' => 'Team Pulse Survey', 'description' => 'Responses are anonymous — no name or email is collected.', 'submit_label' => 'Submit Anonymously' ),
		);

		$t['leave-request'] = array(
			'title'    => 'Leave Request',
			'category' => 'hr',
			'desc'     => 'Leave type, start and end dates, cover arrangements and manager details.',
			'badge'    => 'Internal',
			'caps'     => array(),
			'fill'     => '~1 min',
			'fields'   => array(
				self::f( 'text', 'Employee Name', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'email', 'Work Email', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'select', 'Leave Type', array( 'required' => true, 'options' => self::opts( array( 'Annual leave', 'Sick leave', 'Parental leave', 'Unpaid leave', 'Other' ) ) ) ),
				self::f( 'date', 'Start Date', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'date', 'End Date', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'text', 'Who will cover your work?' ),
				self::f( 'textarea', 'Notes for your manager' ),
			),
			'settings' => array( 'heading' => 'Request Time Off', 'submit_label' => 'Submit Request' ),
		);

		$t['volunteer-signup'] = array(
			'title'    => 'Volunteer Sign-up',
			'category' => 'steps',
			'desc'     => 'Two-step sign-up: contact details, then availability, interests and skills.',
			'badge'    => 'Multi-Step',
			'caps'     => array( 'multipage' ),
			'fill'     => '~1.5 min',
			'fields'   => array(
				self::f( 'step', 'About You' ),
				self::f( 'text', 'Full Name', array( 'required' => true ) ),
				self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'phone', 'Phone', array( 'width' => 'half' ) ),
				self::f( 'step', 'How You Can Help' ),
				self::f( 'checkbox', 'Availability', array( 'required' => true, 'options' => self::opts( array( 'Weekday mornings', 'Weekday evenings', 'Weekends' ) ) ) ),
				self::f( 'checkbox', 'Areas of Interest', array( 'options' => self::opts( array( 'Events', 'Fundraising', 'Outreach', 'Admin support' ) ) ) ),
				self::f( 'textarea', 'Relevant skills or experience' ),
			),
			'settings' => array( 'heading' => 'Become a Volunteer', 'submit_label' => 'Sign Me Up' ),
		);

		$t['restaurant-reservation'] = array(
			'title'    => 'Restaurant Reservation',
			'category' => 'hospitality',
			'desc'     => 'Date, time, party size, seating preference and special occasions.',
			'badge'    => 'Booking',
			'caps'     => array(),
			'fill'     => '~45s',
			'fields'   => array(
				self::f( 'text', 'Name', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'phone', 'Phone', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'date', 'Date', array( 'required' => true, 'width' => 'half' ) ),
				self::f( 'select', 'Time', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( '6:00 PM', '6:30 PM', '7:00 PM', '7:30 PM', '8:00 PM', '8:30 PM' ) ) ) ),
				self::f( 'number', 'Party Size', array( 'required' => true, 'min' => 1, 'max' => 20, 'default' => '2' ) ),
				self::f( 'radio', 'Seating Preference', array( 'layout' => 'inline', 'options' => self::opts( array( 'Indoor', 'Outdoor', 'No preference' ) ) ) ),
				self::f( 'textarea', 'Special requests or occasion' ),
			),
			'settings' => array( 'heading' => 'Reserve a Table', 'submit_label' => 'Book Table' ),
		);

		$t = array_merge( $t, self::more(), self::industries() );

		return apply_filters( 'wpfs_templates', $t );
	}

	private static function tpl( $title, $category, $badge, $caps, $fill, $desc, $fields, $settings ) {
		return array(
			'title'    => $title,
			'category' => $category,
			'desc'     => $desc,
			'badge'    => $badge,
			'caps'     => $caps,
			'fill'     => $fill,
			'fields'   => $fields,
			'settings' => $settings,
		);
	}

	private static function logic_show( $field, $source, $value ) {
		$field['logic'] = array( 'enabled' => true, 'action' => 'show', 'match' => 'all', 'rules' => array( array( 'field' => $source['id'], 'operator' => 'is', 'value' => $value ) ) );
		return $field;
	}

	/**
	 * Industry-specific blueprints.
	 */
	private static function industries() {
		$t = array();

		/* ---------- Healthcare ---------- */
		$t['doctor-appointment'] = self::tpl( 'Doctor Appointment Request', 'healthcare', 'Scheduling', array(), '~1 min', 'New or returning patient, reason for visit, preferred date and insurance provider.', array(
			self::f( 'text', 'Patient Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Date of Birth', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'width' => 'half' ) ),
			self::f( 'radio', 'Patient Type', array( 'required' => true, 'layout' => 'inline', 'options' => self::opts( array( 'New patient', 'Returning patient' ) ) ) ),
			self::f( 'date', 'Preferred Date', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Preferred Time', array( 'width' => 'half', 'options' => self::opts( array( 'Morning', 'Afternoon', 'Evening' ) ) ) ),
			self::f( 'text', 'Insurance Provider' ),
			self::f( 'textarea', 'Reason for Visit', array( 'required' => true ) ),
		), array( 'heading' => 'Request an Appointment', 'submit_label' => 'Request Appointment' ) );

		$t['prescription-refill'] = self::tpl( 'Prescription Refill Request', 'healthcare', 'Pharmacy', array(), '~45s', 'Patient details, medication, dosage and preferred pharmacy.', array(
			self::f( 'text', 'Patient Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Date of Birth', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'required' => true ) ),
			self::f( 'text', 'Medication Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Dosage', array( 'width' => 'half', 'placeholder' => 'e.g. 20mg once daily' ) ),
			self::f( 'text', 'Preferred Pharmacy' ),
			self::f( 'radio', 'Pickup or Delivery', array( 'layout' => 'inline', 'options' => self::opts( array( 'Pickup', 'Delivery' ) ) ) ),
		), array( 'heading' => 'Request a Refill', 'submit_label' => 'Submit Request' ) );

		$t['dental-registration'] = self::tpl( 'Dental Patient Registration', 'healthcare', 'Consent', array(), '~2 min', 'Patient details, dental history, concerns and treatment consent.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Date of Birth', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'width' => 'half' ) ),
			self::f( 'address', 'Address' ),
			self::f( 'date', 'Date of Last Dental Visit' ),
			self::f( 'checkbox', 'Current Concerns', array( 'options' => self::opts( array( 'Tooth pain', 'Sensitivity', 'Bleeding gums', 'Cosmetic', 'Routine check-up' ) ) ) ),
			self::f( 'textarea', 'Medical conditions, allergies or medications' ),
			self::f( 'consent', 'I consent to examination and the processing of my health information.', array( 'required' => true ) ),
		), array( 'heading' => 'New Patient Registration', 'submit_label' => 'Register' ) );

		/* ---------- Education ---------- */
		$t['parent-teacher-meeting'] = self::tpl( 'Parent-Teacher Meeting', 'education', 'Scheduling', array(), '~45s', 'Book a meeting slot with a teacher, with topics to discuss.', array(
			self::f( 'text', 'Parent / Guardian Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Student Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Class / Grade', array( 'width' => 'half' ) ),
			self::f( 'text', 'Teacher Name' ),
			self::f( 'date', 'Preferred Date', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'radio', 'Meeting Format', array( 'width' => 'half', 'layout' => 'inline', 'options' => self::opts( array( 'In person', 'Video call' ) ) ) ),
			self::f( 'textarea', 'Topics to discuss' ),
		), array( 'heading' => 'Book a Parent-Teacher Meeting', 'submit_label' => 'Request Meeting' ) );

		$t['scholarship-application'] = self::tpl( 'Scholarship Application', 'education', 'Uploads', array( 'uploads' ), '~4 min', 'Academic details, essay, transcript and recommendation letter uploads.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'School / University', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Current GPA / Grade', array( 'width' => 'half' ) ),
			self::f( 'text', 'Intended Field of Study', array( 'required' => true ) ),
			self::f( 'textarea', 'Personal Essay (why you deserve this scholarship)', array( 'required' => true ) ),
			self::f( 'file', 'Academic Transcript', array( 'required' => true, 'file_types' => 'pdf', 'max_mb' => 10 ) ),
			self::f( 'file', 'Recommendation Letter', array( 'file_types' => 'pdf,doc,docx', 'max_mb' => 10 ) ),
		), array( 'heading' => 'Apply for the Scholarship', 'submit_label' => 'Submit Application' ) );

		$t['tutoring-request'] = self::tpl( 'Tutoring Request', 'education', 'Lessons', array(), '~1 min', 'Subject, level, schedule and lesson format for tutoring services.', array(
			self::f( 'text', 'Student Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Contact Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Subject', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'Mathematics', 'Science', 'English', 'Languages', 'Test prep', 'Other' ) ) ) ),
			self::f( 'select', 'Level', array( 'width' => 'half', 'options' => self::opts( array( 'Primary', 'Middle school', 'High school', 'University', 'Adult learner' ) ) ) ),
			self::f( 'checkbox', 'Availability', array( 'options' => self::opts( array( 'Weekday afternoons', 'Weekday evenings', 'Weekends' ) ) ) ),
			self::f( 'radio', 'Lesson Format', array( 'layout' => 'inline', 'options' => self::opts( array( 'Online', 'In person' ) ) ) ),
			self::f( 'textarea', 'Learning goals' ),
		), array( 'heading' => 'Find a Tutor', 'submit_label' => 'Request Tutoring' ) );

		/* ---------- Real Estate & Property ---------- */
		$t['home-valuation'] = self::tpl( 'Home Valuation Request', 'realestate', 'Seller Lead', array(), '~1 min', 'Property address, type, size and selling timeline for a free valuation.', array(
			self::f( 'address', 'Property Address', array( 'required' => true ) ),
			self::f( 'select', 'Property Type', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'House', 'Apartment / Condo', 'Townhouse', 'Land' ) ) ) ),
			self::f( 'select', 'Bedrooms', array( 'width' => 'half', 'options' => self::opts( array( '1', '2', '3', '4', '5+' ) ) ) ),
			self::f( 'number', 'Approx. Size (sq ft)', array( 'min' => 0 ) ),
			self::f( 'select', 'When are you planning to sell?', array( 'options' => self::opts( array( 'Within 3 months', '3 - 6 months', '6 - 12 months', 'Just curious' ) ) ) ),
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
		), array( 'heading' => 'What’s Your Home Worth?', 'submit_label' => 'Get My Valuation' ) );

		$t['property-listing'] = self::tpl( 'Property Listing Submission', 'realestate', 'Uploads', array( 'uploads' ), '~3 min', 'Owners submit a property for sale or rent with price, features and photos.', array(
			self::f( 'text', 'Owner Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'radio', 'Listing Type', array( 'required' => true, 'layout' => 'inline', 'options' => self::opts( array( 'For sale', 'For rent' ) ) ) ),
			self::f( 'address', 'Property Address', array( 'required' => true ) ),
			self::f( 'text', 'Asking Price / Rent', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Bedrooms', array( 'width' => 'half', 'options' => self::opts( array( 'Studio', '1', '2', '3', '4', '5+' ) ) ) ),
			self::f( 'checkbox', 'Features', array( 'options' => self::opts( array( 'Parking', 'Garden', 'Pool', 'Furnished', 'Pet friendly', 'Air conditioning' ) ) ) ),
			self::f( 'textarea', 'Description' ),
			self::f( 'file', 'Property Photos', array( 'file_types' => 'jpg,jpeg,png', 'max_mb' => 10 ) ),
		), array( 'heading' => 'List Your Property', 'submit_label' => 'Submit Listing' ) );

		$t['maintenance-request'] = self::tpl( 'Tenant Maintenance Request', 'realestate', 'Uploads', array( 'uploads' ), '~1 min', 'Unit, issue category, urgency, access permission and photo upload.', array(
			self::f( 'text', 'Tenant Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Unit / Property', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'required' => true ) ),
			self::f( 'select', 'Issue Category', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'Plumbing', 'Electrical', 'Heating / cooling', 'Appliance', 'Pest control', 'Other' ) ) ) ),
			self::f( 'select', 'Urgency', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'Emergency', 'Urgent (48h)', 'Routine' ) ) ) ),
			self::f( 'textarea', 'Describe the issue', array( 'required' => true ) ),
			self::f( 'radio', 'May we enter if you are not home?', array( 'layout' => 'inline', 'options' => self::opts( array( 'Yes', 'No' ) ) ) ),
			self::f( 'file', 'Photo of the issue', array( 'file_types' => 'jpg,jpeg,png', 'max_mb' => 10 ) ),
		), array( 'heading' => 'Request Maintenance', 'submit_label' => 'Submit Request' ) );

		$t['open-house-signin'] = self::tpl( 'Open House Sign-in', 'realestate', 'Quick', array(), '~20s', 'Fast visitor sign-in for open houses, with agent and pre-approval questions.', array(
			self::f( 'text', 'Name', array( 'required' => true ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'width' => 'half' ) ),
			self::f( 'radio', 'Are you working with an agent?', array( 'layout' => 'inline', 'options' => self::opts( array( 'Yes', 'No' ) ) ) ),
			self::f( 'radio', 'Are you pre-approved for a mortgage?', array( 'layout' => 'inline', 'options' => self::opts( array( 'Yes', 'No', 'Paying cash' ) ) ) ),
		), array( 'heading' => 'Welcome! Please Sign In', 'submit_label' => 'Sign In' ) );

		/* ---------- Nonprofit & Community ---------- */
		$t['monthly-giving'] = self::tpl( 'Monthly Giving', 'nonprofit', 'Recurring', array( 'stripe' ), '~1 min', 'Recurring monthly donation with donor-chosen amount via Stripe.', array(
			self::f( 'payment', 'Monthly Amount', array( 'amount_mode' => 'user', 'amount' => 20, 'required' => true ) ),
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'checkbox', 'Preferences', array( 'options' => self::opts( array( 'Keep my donation anonymous', 'Send me impact updates' ) ) ) ),
		), array( 'heading' => 'Become a Monthly Donor', 'submit_label' => 'Give Monthly', 'payment' => array( 'enabled' => true, 'recurring' => true, 'interval' => 'month' ) ) );

		$t['petition'] = self::tpl( 'Petition Signature', 'nonprofit', 'Advocacy', array(), '~20s', 'Collect petition signatures with location and an optional comment.', array(
			self::f( 'text', 'First Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Last Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true ) ),
			self::f( 'text', 'City / Postcode', array( 'width' => 'half' ) ),
			self::f( 'text', 'Country', array( 'width' => 'half' ) ),
			self::f( 'textarea', 'Why are you signing? (optional)' ),
			self::f( 'consent', 'Keep me updated on this campaign.' ),
		), array( 'heading' => 'Sign the Petition', 'submit_label' => 'Add My Name', 'success_message' => 'Thank you for adding your voice!' ) );

		$t['in-kind-donation'] = self::tpl( 'In-Kind Donation', 'nonprofit', 'Donations', array(), '~1 min', 'Offer goods instead of money — item type, condition, quantity and pickup.', array(
			self::f( 'text', 'Donor Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone' ),
			self::f( 'select', 'Item Category', array( 'required' => true, 'options' => self::opts( array( 'Clothing', 'Food', 'Furniture', 'Electronics', 'Books & toys', 'Other' ) ) ) ),
			self::f( 'textarea', 'Item Description & Quantity', array( 'required' => true ) ),
			self::f( 'radio', 'Condition', array( 'layout' => 'inline', 'options' => self::opts( array( 'New', 'Like new', 'Used' ) ) ) ),
			self::f( 'radio', 'Drop-off or Pickup', array( 'layout' => 'inline', 'options' => self::opts( array( 'I will drop off', 'Please pick up' ) ) ) ),
			self::f( 'address', 'Pickup Address' ),
		), array( 'heading' => 'Donate Goods', 'submit_label' => 'Offer Donation' ) );

		$t['grant-application'] = self::tpl( 'Grant Application', 'nonprofit', 'Multi-Step', array( 'multipage', 'uploads' ), '~6 min', 'Organisation, project and budget steps with proposal upload.', array(
			self::f( 'step', 'Organisation' ),
			self::f( 'text', 'Organisation Name', array( 'required' => true ) ),
			self::f( 'text', 'Registration / Charity Number', array( 'width' => 'half' ) ),
			self::f( 'url', 'Website', array( 'width' => 'half' ) ),
			self::f( 'text', 'Contact Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Contact Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'step', 'Project' ),
			self::f( 'text', 'Project Title', array( 'required' => true ) ),
			self::f( 'textarea', 'Project Summary', array( 'required' => true ) ),
			self::f( 'textarea', 'Expected Impact', array( 'required' => true ) ),
			self::f( 'step', 'Budget' ),
			self::f( 'number', 'Amount Requested', array( 'required' => true, 'min' => 0, 'width' => 'half' ) ),
			self::f( 'date', 'Project Start Date', array( 'width' => 'half' ) ),
			self::f( 'file', 'Full Proposal & Budget', array( 'required' => true, 'file_types' => 'pdf,doc,docx,xls,xlsx', 'max_mb' => 20 ) ),
		), array( 'heading' => 'Grant Application', 'submit_label' => 'Submit Application' ) );

		/* ---------- Hospitality & Travel ---------- */
		$t['hotel-booking'] = self::tpl( 'Hotel Room Booking', 'hospitality', 'Booking', array(), '~1 min', 'Check-in/out dates, guests, room type and special requests.', array(
			self::f( 'text', 'Guest Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone' ),
			self::f( 'date', 'Check-in', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Check-out', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'number', 'Adults', array( 'required' => true, 'min' => 1, 'max' => 10, 'default' => '2', 'width' => 'half' ) ),
			self::f( 'number', 'Children', array( 'min' => 0, 'max' => 10, 'default' => '0', 'width' => 'half' ) ),
			self::f( 'radio', 'Room Type', array( 'required' => true, 'layout' => 'cards', 'options' => self::opts( array( 'Standard', 'Deluxe', 'Suite' ) ) ) ),
			self::f( 'textarea', 'Special Requests' ),
		), array( 'heading' => 'Book Your Stay', 'submit_label' => 'Check Availability' ) );

		$t['guest-feedback'] = self::tpl( 'Guest Feedback', 'hospitality', 'Survey', array(), '~1 min', 'Post-stay ratings for room, service, cleanliness and value.', array(
			self::f( 'date', 'Date of Stay' ),
			self::f( 'rating', 'Room comfort', array( 'max' => 5 ) ),
			self::f( 'rating', 'Cleanliness', array( 'max' => 5 ) ),
			self::f( 'rating', 'Staff & service', array( 'max' => 5 ) ),
			self::f( 'rating', 'Value for money', array( 'max' => 5 ) ),
			self::f( 'rating', 'Overall experience', array( 'required' => true, 'max' => 5 ) ),
			self::f( 'textarea', 'Tell us more about your stay' ),
			self::f( 'email', 'Email (optional)' ),
		), array( 'heading' => 'How Was Your Stay?', 'submit_label' => 'Send Feedback' ) );

		$t['private-dining'] = self::tpl( 'Private Dining Inquiry', 'hospitality', 'Events', array(), '~1 min', 'Occasion, date, party size, menu style and budget for private events.', array(
			self::f( 'text', 'Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone' ),
			self::f( 'select', 'Occasion', array( 'options' => self::opts( array( 'Birthday', 'Anniversary', 'Business dinner', 'Celebration', 'Other' ) ) ) ),
			self::f( 'date', 'Date', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'number', 'Party Size', array( 'required' => true, 'min' => 6, 'max' => 200, 'width' => 'half' ) ),
			self::f( 'radio', 'Menu Style', array( 'layout' => 'inline', 'options' => self::opts( array( 'Set menu', 'Buffet', 'Canapés', 'Undecided' ) ) ) ),
			self::f( 'textarea', 'Additional details' ),
		), array( 'heading' => 'Private Dining & Events', 'submit_label' => 'Send Inquiry' ) );

		/* ---------- IT & Operations ---------- */
		$t['incident-report'] = self::tpl( 'Incident Report', 'operations', 'Uploads', array( 'uploads' ), '~2 min', 'Date, location, incident type, people involved, actions taken and evidence.', array(
			self::f( 'text', 'Reported By', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Date of Incident', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Location', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Incident Type', array( 'required' => true, 'options' => self::opts( array( 'Injury', 'Near miss', 'Property damage', 'Security', 'IT outage', 'Other' ) ) ) ),
			self::f( 'textarea', 'What happened?', array( 'required' => true ) ),
			self::f( 'text', 'People involved / witnesses' ),
			self::f( 'textarea', 'Immediate actions taken' ),
			self::f( 'file', 'Photos or Documents', array( 'file_types' => 'jpg,jpeg,png,pdf', 'max_mb' => 10 ) ),
		), array( 'heading' => 'Report an Incident', 'submit_label' => 'Submit Report' ) );

		$t['access-request'] = self::tpl( 'System Access Request', 'operations', 'Internal', array(), '~1 min', 'Request access to tools and systems with role, access level and approver.', array(
			self::f( 'text', 'Employee Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Work Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'System / Application', array( 'required' => true ) ),
			self::f( 'radio', 'Access Level', array( 'required' => true, 'layout' => 'inline', 'options' => self::opts( array( 'Read only', 'Editor', 'Admin' ) ) ) ),
			self::f( 'text', 'Manager / Approver Email' ),
			self::f( 'date', 'Access Needed By', array( 'width' => 'half' ) ),
			self::f( 'date', 'Access Expires', array( 'width' => 'half' ) ),
			self::f( 'textarea', 'Business Justification', array( 'required' => true ) ),
		), array( 'heading' => 'Request System Access', 'submit_label' => 'Submit Request' ) );

		$t['purchase-request'] = self::tpl( 'Purchase Request', 'operations', 'Finance', array( 'uploads' ), '~1.5 min', 'Item, vendor, quantity, estimated cost, budget code and quote upload.', array(
			self::f( 'text', 'Requested By', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Department', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'Engineering', 'Sales', 'Marketing', 'Operations', 'Finance', 'Other' ) ) ) ),
			self::f( 'text', 'Item / Service', array( 'required' => true ) ),
			self::f( 'text', 'Preferred Vendor', array( 'width' => 'half' ) ),
			self::f( 'number', 'Quantity', array( 'min' => 1, 'default' => '1', 'width' => 'half' ) ),
			self::f( 'number', 'Estimated Total Cost', array( 'required' => true, 'min' => 0, 'width' => 'half' ) ),
			self::f( 'text', 'Budget / Cost Code', array( 'width' => 'half' ) ),
			self::f( 'textarea', 'Justification' ),
			self::f( 'file', 'Vendor Quote', array( 'file_types' => 'pdf,jpg,jpeg,png', 'max_mb' => 10 ) ),
		), array( 'heading' => 'Purchase Request', 'submit_label' => 'Submit for Approval' ) );

		$t['change-request'] = self::tpl( 'Change Request', 'operations', 'Internal', array(), '~2 min', 'Proposed change, affected systems, risk level, rollback plan and schedule.', array(
			self::f( 'text', 'Requester', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Change Title', array( 'required' => true ) ),
			self::f( 'textarea', 'Description of Change', array( 'required' => true ) ),
			self::f( 'text', 'Affected Systems' ),
			self::f( 'radio', 'Risk Level', array( 'required' => true, 'layout' => 'inline', 'options' => self::opts( array( 'Low', 'Medium', 'High' ) ) ) ),
			self::f( 'date', 'Proposed Date', array( 'required' => true ) ),
			self::f( 'textarea', 'Rollback Plan', array( 'required' => true ) ),
		), array( 'heading' => 'Submit a Change Request', 'submit_label' => 'Submit Change' ) );

		return $t;
	}

	/**
	 * Extended library of ready-made blueprints.
	 */
	private static function more() {
		$t = array();

		/* ---------- Lead Generation & Sales ---------- */
		$t['free-consultation'] = self::tpl( 'Free Consultation Request', 'lead', 'Lead', array(), '~1 min', 'Name, contact details, service of interest and preferred contact method.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone' ),
			self::f( 'select', 'Service of Interest', array( 'required' => true, 'options' => self::opts( array( 'Strategy', 'Design', 'Development', 'Marketing', 'Not sure yet' ) ) ) ),
			self::f( 'radio', 'Preferred Contact Method', array( 'layout' => 'inline', 'options' => self::opts( array( 'Email', 'Phone', 'Video call' ) ) ) ),
			self::f( 'textarea', 'Tell us about your goals' ),
		), array( 'heading' => 'Book a Free Consultation', 'submit_label' => 'Request Consultation' ) );

		$t['property-inquiry'] = self::tpl( 'Property Inquiry', 'realestate', 'Real Estate', array(), '~1 min', 'Buyer or renter inquiry with budget, bedrooms, move-in date and viewing request.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true ) ),
			self::f( 'radio', 'I am looking to', array( 'required' => true, 'layout' => 'inline', 'options' => self::opts( array( 'Buy', 'Rent' ) ) ) ),
			self::f( 'select', 'Bedrooms', array( 'width' => 'half', 'options' => self::opts( array( 'Studio', '1', '2', '3', '4+' ) ) ) ),
			self::f( 'text', 'Budget', array( 'width' => 'half', 'placeholder' => 'e.g. $350,000' ) ),
			self::f( 'date', 'Preferred Move-in Date' ),
			self::f( 'checkbox', 'Request', array( 'options' => self::opts( array( 'Schedule a viewing', 'Send similar listings' ) ) ) ),
		), array( 'heading' => 'Inquire About This Property', 'submit_label' => 'Send Inquiry' ) );

		$t['ebook-download'] = self::tpl( 'Ebook / Whitepaper Download', 'lead', 'Gated Content', array(), '~20s', 'Gate a downloadable resource behind name, work email, company and role.', array(
			self::f( 'text', 'First Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Work Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Company', array( 'width' => 'half' ) ),
			self::f( 'select', 'Role', array( 'width' => 'half', 'options' => self::opts( array( 'Founder / Executive', 'Manager', 'Individual contributor', 'Student', 'Other' ) ) ) ),
			self::f( 'consent', 'Send me occasional emails about related content.' ),
		), array( 'heading' => 'Get Your Free Guide', 'submit_label' => 'Download Now', 'success_message' => 'Thanks! Your download link is on its way to your inbox.' ) );

		$t['partnership-inquiry'] = self::tpl( 'Partnership Inquiry', 'lead', 'B2B', array(), '~1.5 min', 'Organisation details, partnership type and proposal summary.', array(
			self::f( 'text', 'Contact Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Organisation', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'url', 'Website', array( 'width' => 'half' ) ),
			self::f( 'select', 'Partnership Type', array( 'required' => true, 'options' => self::opts( array( 'Reseller', 'Technology', 'Affiliate', 'Co-marketing', 'Sponsorship' ) ) ) ),
			self::f( 'textarea', 'Proposal Summary', array( 'required' => true ) ),
		), array( 'heading' => 'Partner With Us', 'submit_label' => 'Submit Proposal' ) );

		$t['free-trial-signup'] = self::tpl( 'Free Trial Signup', 'lead', 'SaaS', array(), '~30s', 'Lean trial signup with team size and primary use case.', array(
			self::f( 'text', 'Full Name', array( 'required' => true ) ),
			self::f( 'email', 'Work Email', array( 'required' => true ) ),
			self::f( 'text', 'Company Name', array( 'width' => 'half' ) ),
			self::f( 'select', 'Team Size', array( 'width' => 'half', 'options' => self::opts( array( 'Just me', '2 - 10', '11 - 50', '51 - 200', '200+' ) ) ) ),
			self::f( 'select', 'Primary Use Case', array( 'options' => self::opts( array( 'Lead capture', 'Customer feedback', 'Internal requests', 'Payments', 'Other' ) ) ) ),
			self::f( 'consent', 'I agree to the Terms of Service and Privacy Policy.', array( 'required' => true ) ),
		), array( 'heading' => 'Start Your Free Trial', 'description' => 'No credit card required.', 'submit_label' => 'Start Trial' ) );

		$it = self::f( 'radio', 'Insurance Type', array( 'required' => true, 'layout' => 'cards', 'options' => self::opts( array( 'Auto', 'Home', 'Life', 'Health' ) ) ) );
		$t['insurance-quote'] = self::tpl( 'Insurance Quote Request', 'lead', 'Logic', array( 'logic' ), '~1.5 min', 'Policy type picker — vehicle or property questions appear only for the matching type.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone' ),
			$it,
			self::logic_show( self::f( 'text', 'Vehicle Make & Model' ), $it, 'Auto' ),
			self::logic_show( self::f( 'number', 'Vehicle Year', array( 'min' => 1980, 'max' => 2030 ) ), $it, 'Auto' ),
			self::logic_show( self::f( 'address', 'Property Address' ), $it, 'Home' ),
			self::f( 'date', 'Date of Birth' ),
			self::f( 'textarea', 'Anything else we should know?' ),
		), array( 'heading' => 'Get an Insurance Quote', 'submit_label' => 'Get My Quote' ) );

		$t['wholesale-application'] = self::tpl( 'Wholesale Account Application', 'lead', 'B2B', array( 'uploads' ), '~2 min', 'Business details, tax ID, expected order volume and resale certificate upload.', array(
			self::f( 'text', 'Business Name', array( 'required' => true ) ),
			self::f( 'text', 'Contact Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'width' => 'half' ) ),
			self::f( 'text', 'Tax ID / VAT Number', array( 'width' => 'half' ) ),
			self::f( 'address', 'Business Address', array( 'required' => true ) ),
			self::f( 'select', 'Expected Monthly Order Volume', array( 'options' => self::opts( array( 'Under $1,000', '$1,000 - $5,000', '$5,000 - $20,000', '$20,000+' ) ) ) ),
			self::f( 'file', 'Resale Certificate', array( 'file_types' => 'pdf,jpg,jpeg,png', 'max_mb' => 5 ) ),
		), array( 'heading' => 'Apply for a Wholesale Account', 'submit_label' => 'Submit Application' ) );

		$t['referral-program'] = self::tpl( 'Referral Program', 'lead', 'Referral', array(), '~45s', 'Let customers refer a friend or colleague, with both parties’ details.', array(
			self::f( 'text', 'Your Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Your Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Friend’s Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Friend’s Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'textarea', 'Personal message (optional)' ),
		), array( 'heading' => 'Refer a Friend', 'submit_label' => 'Send Referral' ) );

		/* ---------- Contact & Feedback ---------- */
		$t['website-feedback'] = self::tpl( 'Website Feedback', 'contact', 'Feedback', array(), '~45s', 'Quick rating of the site, what visitors came for and whether they found it.', array(
			self::f( 'rating', 'How would you rate our website?', array( 'required' => true, 'max' => 5 ) ),
			self::f( 'text', 'What did you come here to do?' ),
			self::f( 'radio', 'Did you find what you were looking for?', array( 'layout' => 'inline', 'options' => self::opts( array( 'Yes', 'Partly', 'No' ) ) ) ),
			self::f( 'textarea', 'How can we improve?' ),
		), array( 'heading' => 'Help Us Improve', 'submit_label' => 'Send Feedback' ) );

		$t['customer-complaint'] = self::tpl( 'Customer Complaint', 'contact', 'Uploads', array( 'uploads' ), '~2 min', 'Order reference, complaint category, details, desired resolution and evidence upload.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Order / Reference Number', array( 'width' => 'half' ) ),
			self::f( 'date', 'Date of Incident', array( 'width' => 'half' ) ),
			self::f( 'select', 'Category', array( 'required' => true, 'options' => self::opts( array( 'Product quality', 'Delivery', 'Billing', 'Staff behaviour', 'Other' ) ) ) ),
			self::f( 'textarea', 'What happened?', array( 'required' => true ) ),
			self::f( 'select', 'Desired Resolution', array( 'options' => self::opts( array( 'Refund', 'Replacement', 'Apology / explanation', 'Other' ) ) ) ),
			self::f( 'file', 'Supporting Evidence', array( 'file_types' => 'png,jpg,jpeg,pdf', 'max_mb' => 10 ) ),
		), array( 'heading' => 'File a Complaint', 'submit_label' => 'Submit Complaint' ) );

		$t['press-inquiry'] = self::tpl( 'Media & Press Inquiry', 'contact', 'Press', array(), '~1 min', 'Journalist details, outlet, deadline and request type.', array(
			self::f( 'text', 'Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Publication / Outlet', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Deadline', array( 'width' => 'half' ) ),
			self::f( 'select', 'Request Type', array( 'options' => self::opts( array( 'Interview', 'Statement / comment', 'Press kit', 'Product sample', 'Other' ) ) ) ),
			self::f( 'textarea', 'Details', array( 'required' => true ) ),
		), array( 'heading' => 'Press Inquiries', 'submit_label' => 'Send Inquiry' ) );

		$t['report-content'] = self::tpl( 'Report Content / Abuse', 'contact', 'Moderation', array(), '~1 min', 'Collect a link to the content, the reason and supporting details for moderators.', array(
			self::f( 'url', 'Link to the content', array( 'required' => true ) ),
			self::f( 'select', 'Reason', array( 'required' => true, 'options' => self::opts( array( 'Spam', 'Harassment', 'Copyright infringement', 'Inappropriate content', 'Misinformation', 'Other' ) ) ) ),
			self::f( 'textarea', 'Additional details' ),
			self::f( 'email', 'Your email (optional, for follow-up)' ),
		), array( 'heading' => 'Report Content', 'submit_label' => 'Submit Report' ) );

		$t['testimonial'] = self::tpl( 'Testimonial Submission', 'contact', 'Social Proof', array( 'uploads' ), '~1.5 min', 'Collect a star rating, written testimonial, photo and permission to publish.', array(
			self::f( 'text', 'Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Company / Title', array( 'width' => 'half' ) ),
			self::f( 'rating', 'Rating', array( 'required' => true, 'max' => 5 ) ),
			self::f( 'textarea', 'Your Testimonial', array( 'required' => true ) ),
			self::f( 'file', 'Photo (optional)', array( 'file_types' => 'jpg,jpeg,png', 'max_mb' => 5 ) ),
			self::f( 'consent', 'I give permission to publish my testimonial on your website.', array( 'required' => true ) ),
		), array( 'heading' => 'Share Your Experience', 'submit_label' => 'Submit Testimonial' ) );

		$t['suggestion-box'] = self::tpl( 'Anonymous Suggestion Box', 'contact', 'Anonymous', array(), '~30s', 'A simple, anonymous idea box — no name or email collected.', array(
			self::f( 'select', 'Topic', array( 'options' => self::opts( array( 'Product', 'Service', 'Workplace', 'Other' ) ) ) ),
			self::f( 'textarea', 'Your Suggestion', array( 'required' => true ) ),
		), array( 'heading' => 'Suggestion Box', 'description' => 'Your suggestion is completely anonymous.', 'submit_label' => 'Submit Suggestion' ) );

		$dp = self::f( 'select', 'Department', array( 'required' => true, 'options' => self::opts( array( 'Sales', 'Support', 'Billing', 'Careers' ) ) ) );
		$t['department-contact'] = self::tpl( 'Department Contact', 'contact', 'Logic', array( 'logic' ), '~1 min', 'Route by department — order and job fields appear only when relevant.', array(
			self::f( 'text', 'Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			$dp,
			self::logic_show( self::f( 'text', 'Order or Invoice Number' ), $dp, 'Billing' ),
			self::logic_show( self::f( 'text', 'Position you are interested in' ), $dp, 'Careers' ),
			self::f( 'textarea', 'Message', array( 'required' => true ) ),
		), array( 'heading' => 'Contact the Right Team', 'submit_label' => 'Send Message' ) );

		$t['cancellation-feedback'] = self::tpl( 'Cancellation Feedback', 'contact', 'Churn', array(), '~45s', 'Understand why customers leave and whether anything would bring them back.', array(
			self::f( 'email', 'Account Email', array( 'required' => true ) ),
			self::f( 'radio', 'Main reason for cancelling', array( 'required' => true, 'options' => self::opts( array( 'Too expensive', 'Missing features', 'Switched to a competitor', 'No longer needed', 'Poor experience', 'Other' ) ) ) ),
			self::f( 'textarea', 'What could we have done better?' ),
			self::f( 'radio', 'Would you consider coming back?', array( 'layout' => 'inline', 'options' => self::opts( array( 'Yes', 'Maybe', 'No' ) ) ) ),
		), array( 'heading' => 'Sorry to See You Go', 'submit_label' => 'Submit' ) );

		/* ---------- E-Commerce & Payments ---------- */
		$t['tshirt-order'] = self::tpl( 'Custom T-Shirt Order', 'commerce', 'Stripe', array( 'stripe', 'uploads' ), '~2 min', 'Size, colour, quantity, artwork upload and a fixed Stripe payment.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Size', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'XS', 'S', 'M', 'L', 'XL', 'XXL' ) ) ) ),
			self::f( 'select', 'Colour', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'White', 'Black', 'Navy', 'Heather grey' ) ) ) ),
			self::f( 'file', 'Artwork', array( 'file_types' => 'png,jpg,jpeg,pdf', 'max_mb' => 10 ) ),
			self::f( 'address', 'Shipping Address', array( 'required' => true ) ),
			self::f( 'payment', 'Price', array( 'amount_mode' => 'fixed', 'amount' => 25 ) ),
		), array( 'heading' => 'Order Your Custom Tee', 'submit_label' => 'Continue to Payment', 'payment' => array( 'enabled' => true ) ) );

		$t['ticket-purchase'] = self::tpl( 'Event Ticket Purchase', 'commerce', 'Stripe', array( 'stripe' ), '~1 min', 'Attendee details with a fixed-price ticket paid through Stripe Checkout.', array(
			self::f( 'text', 'Attendee Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone' ),
			self::f( 'checkbox', 'Dietary Requirements', array( 'options' => self::opts( array( 'Vegetarian', 'Vegan', 'Gluten-free', 'Halal' ) ) ) ),
			self::f( 'payment', 'Ticket Price', array( 'amount_mode' => 'fixed', 'amount' => 49 ) ),
		), array( 'heading' => 'Buy Your Ticket', 'submit_label' => 'Pay & Reserve', 'payment' => array( 'enabled' => true ) ) );

		$t['course-enrollment'] = self::tpl( 'Online Course Enrollment', 'education', 'Stripe', array( 'stripe' ), '~1 min', 'Student details, experience level and a fixed course fee.', array(
			self::f( 'text', 'Full Name', array( 'required' => true ) ),
			self::f( 'email', 'Email', array( 'required' => true ) ),
			self::f( 'select', 'Experience Level', array( 'options' => self::opts( array( 'Beginner', 'Intermediate', 'Advanced' ) ) ) ),
			self::f( 'textarea', 'What do you hope to learn?' ),
			self::f( 'payment', 'Course Fee', array( 'amount_mode' => 'fixed', 'amount' => 199 ) ),
			self::f( 'consent', 'I agree to the course terms and refund policy.', array( 'required' => true ) ),
		), array( 'heading' => 'Enroll Now', 'submit_label' => 'Enroll & Pay', 'payment' => array( 'enabled' => true ) ) );

		$t['membership-signup'] = self::tpl( 'Membership Signup', 'commerce', 'Recurring', array( 'stripe' ), '~1 min', 'Member details with a monthly subscription through Stripe.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'width' => 'half' ) ),
			self::f( 'date', 'Date of Birth', array( 'width' => 'half' ) ),
			self::f( 'address', 'Address' ),
			self::f( 'payment', 'Monthly Membership', array( 'amount_mode' => 'fixed', 'amount' => 15 ) ),
		), array( 'heading' => 'Become a Member', 'submit_label' => 'Join Now', 'payment' => array( 'enabled' => true, 'recurring' => true, 'interval' => 'month' ) ) );

		$rr = self::f( 'radio', 'Preferred Resolution', array( 'required' => true, 'layout' => 'inline', 'options' => self::opts( array( 'Refund', 'Exchange', 'Store credit' ) ) ) );
		$t['product-return'] = self::tpl( 'Product Return (RMA)', 'commerce', 'Returns', array( 'logic', 'uploads' ), '~1.5 min', 'Order number, reason, photos and refund or exchange — exchange item field appears only when needed.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Order Number', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Purchase Date', array( 'width' => 'half' ) ),
			self::f( 'select', 'Reason for Return', array( 'required' => true, 'options' => self::opts( array( 'Damaged / defective', 'Wrong item received', 'Does not fit', 'Changed my mind', 'Other' ) ) ) ),
			$rr,
			self::logic_show( self::f( 'text', 'Item / size you would like instead' ), $rr, 'Exchange' ),
			self::f( 'file', 'Photos of the item', array( 'file_types' => 'png,jpg,jpeg', 'max_mb' => 10 ) ),
		), array( 'heading' => 'Start a Return', 'submit_label' => 'Submit Return Request' ) );

		$t['gift-card'] = self::tpl( 'Gift Card Purchase', 'commerce', 'Stripe', array( 'stripe' ), '~1 min', 'Buyer-chosen amount, recipient details and a personal message.', array(
			self::f( 'payment', 'Gift Card Amount', array( 'amount_mode' => 'user', 'amount' => 50, 'required' => true ) ),
			self::f( 'text', 'Your Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Your Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Recipient Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Recipient Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Delivery Date' ),
			self::f( 'textarea', 'Personal Message' ),
		), array( 'heading' => 'Send a Gift Card', 'submit_label' => 'Buy Gift Card', 'payment' => array( 'enabled' => true ) ) );

		$t['catering-order'] = self::tpl( 'Catering Order Request', 'hospitality', 'Orders', array(), '~2 min', 'Event date, guest count, menu choices, dietary needs and delivery address.', array(
			self::f( 'text', 'Contact Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true ) ),
			self::f( 'date', 'Event Date', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'number', 'Number of Guests', array( 'required' => true, 'min' => 1, 'max' => 2000, 'width' => 'half' ) ),
			self::f( 'checkbox', 'Menu Options', array( 'options' => self::opts( array( 'Breakfast', 'Lunch buffet', 'Dinner', 'Desserts', 'Beverages' ) ) ) ),
			self::f( 'checkbox', 'Dietary Needs', array( 'options' => self::opts( array( 'Vegetarian', 'Vegan', 'Gluten-free', 'Nut-free' ) ) ) ),
			self::f( 'address', 'Delivery Address' ),
			self::f( 'textarea', 'Special Instructions' ),
		), array( 'heading' => 'Request Catering', 'submit_label' => 'Request Quote' ) );

		$t['service-deposit'] = self::tpl( 'Service Deposit Payment', 'commerce', 'Stripe', array( 'stripe' ), '~45s', 'Collect a fixed booking deposit with client and project reference.', array(
			self::f( 'text', 'Client Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Project / Booking Reference' ),
			self::f( 'payment', 'Deposit', array( 'amount_mode' => 'fixed', 'amount' => 100 ) ),
			self::f( 'consent', 'I understand the deposit is non-refundable within 48 hours of the booking.', array( 'required' => true ) ),
		), array( 'heading' => 'Pay Your Deposit', 'submit_label' => 'Pay Deposit', 'payment' => array( 'enabled' => true ) ) );

		/* ---------- Event Registration ---------- */
		$t['conference-registration'] = self::tpl( 'Conference Registration', 'event', 'Events', array(), '~2 min', 'Attendee profile, pass type, sessions of interest and t-shirt size.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Company', array( 'width' => 'half' ) ),
			self::f( 'text', 'Job Title', array( 'width' => 'half' ) ),
			self::f( 'radio', 'Pass Type', array( 'required' => true, 'layout' => 'cards', 'options' => self::opts( array( 'Day pass', 'Full conference', 'Virtual' ) ) ) ),
			self::f( 'checkbox', 'Tracks of Interest', array( 'options' => self::opts( array( 'Engineering', 'Product', 'Design', 'Leadership' ) ) ) ),
			self::f( 'select', 'T-Shirt Size', array( 'options' => self::opts( array( 'S', 'M', 'L', 'XL', 'XXL' ) ) ) ),
		), array( 'heading' => 'Register for the Conference', 'submit_label' => 'Register' ) );

		$t['webinar-registration'] = self::tpl( 'Webinar Registration', 'event', 'Online', array(), '~30s', 'Short signup for live online sessions, with an optional question for the host.', array(
			self::f( 'text', 'First Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Company', array( 'width' => 'half' ) ),
			self::f( 'select', 'Time Zone', array( 'width' => 'half', 'options' => self::opts( array( 'Americas', 'Europe / Africa', 'Asia / Pacific' ) ) ) ),
			self::f( 'textarea', 'Question for the host (optional)' ),
		), array( 'heading' => 'Save Your Seat', 'submit_label' => 'Register Free' ) );

		$wa = self::f( 'radio', 'Will you attend?', array( 'required' => true, 'layout' => 'cards', 'options' => self::opts( array( 'Joyfully accept', 'Regretfully decline' ) ) ) );
		$t['wedding-rsvp'] = self::tpl( 'Wedding RSVP', 'event', 'Logic', array( 'logic' ), '~45s', 'Attendance, guest names, meal choice and a note for the couple.', array(
			self::f( 'text', 'Full Name', array( 'required' => true ) ),
			self::f( 'email', 'Email' ),
			$wa,
			self::logic_show( self::f( 'number', 'Number of Guests (including you)', array( 'min' => 1, 'max' => 6, 'default' => '1' ) ), $wa, 'Joyfully accept' ),
			self::logic_show( self::f( 'select', 'Meal Choice', array( 'options' => self::opts( array( 'Beef', 'Fish', 'Vegetarian', 'Kids meal' ) ) ) ), $wa, 'Joyfully accept' ),
			self::f( 'textarea', 'Note for the couple' ),
		), array( 'heading' => 'RSVP', 'submit_label' => 'Send RSVP' ) );

		$t['sports-league-registration'] = self::tpl( 'Sports League Registration', 'event', 'Sports', array(), '~2 min', 'Player details, age group, position, emergency contact and waiver.', array(
			self::f( 'text', 'Player Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Date of Birth', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Age Group', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'Under 10', 'Under 14', 'Under 18', 'Adult' ) ) ) ),
			self::f( 'select', 'Preferred Position', array( 'width' => 'half', 'options' => self::opts( array( 'Forward', 'Midfield', 'Defence', 'Goalkeeper', 'No preference' ) ) ) ),
			self::f( 'text', 'Emergency Contact Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Emergency Contact Phone', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'textarea', 'Medical conditions or allergies' ),
			self::f( 'consent', 'I accept the liability waiver and code of conduct.', array( 'required' => true ) ),
		), array( 'heading' => 'Join the League', 'submit_label' => 'Register Player' ) );

		$t['fitness-class-booking'] = self::tpl( 'Fitness Class Booking', 'event', 'Scheduling', array(), '~45s', 'Class type, date, time slot and fitness level.', array(
			self::f( 'text', 'Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Class', array( 'required' => true, 'options' => self::opts( array( 'Yoga', 'Pilates', 'HIIT', 'Spin', 'Strength' ) ) ) ),
			self::f( 'date', 'Date', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Time', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( '7:00 AM', '12:00 PM', '6:00 PM' ) ) ) ),
			self::f( 'radio', 'Fitness Level', array( 'layout' => 'inline', 'options' => self::opts( array( 'Beginner', 'Intermediate', 'Advanced' ) ) ) ),
		), array( 'heading' => 'Book a Class', 'submit_label' => 'Book Now' ) );

		$t['venue-hire'] = self::tpl( 'Venue Hire Request', 'event', 'Booking', array(), '~1.5 min', 'Event type, date, guest count, layout and equipment needs.', array(
			self::f( 'text', 'Organiser Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone' ),
			self::f( 'select', 'Event Type', array( 'required' => true, 'options' => self::opts( array( 'Wedding', 'Corporate', 'Birthday', 'Conference', 'Other' ) ) ) ),
			self::f( 'date', 'Event Date', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'number', 'Expected Guests', array( 'min' => 1, 'max' => 1000, 'width' => 'half' ) ),
			self::f( 'checkbox', 'Equipment Needed', array( 'options' => self::opts( array( 'Projector', 'Sound system', 'Stage', 'Catering kitchen' ) ) ) ),
			self::f( 'textarea', 'Additional Requirements' ),
		), array( 'heading' => 'Hire Our Venue', 'submit_label' => 'Check Availability' ) );

		$t['call-for-speakers'] = self::tpl( 'Call for Speakers', 'event', 'Uploads', array( 'uploads' ), '~3 min', 'Talk title, abstract, format, speaker bio and slide upload.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Talk Title', array( 'required' => true ) ),
			self::f( 'textarea', 'Abstract', array( 'required' => true ) ),
			self::f( 'radio', 'Format', array( 'required' => true, 'layout' => 'inline', 'options' => self::opts( array( 'Lightning (10 min)', 'Talk (30 min)', 'Workshop (90 min)' ) ) ) ),
			self::f( 'textarea', 'Speaker Bio' ),
			self::f( 'url', 'Previous talk / portfolio link' ),
			self::f( 'file', 'Slides or Outline (optional)', array( 'file_types' => 'pdf,ppt,pptx', 'max_mb' => 20 ) ),
		), array( 'heading' => 'Submit a Talk', 'submit_label' => 'Submit Proposal' ) );

		/* ---------- Surveys & CSAT ---------- */
		$t['market-research'] = self::tpl( 'Market Research Survey', 'survey', 'Survey', array(), '~2 min', 'Demographics, buying habits and feature priorities.', array(
			self::f( 'select', 'Age Range', array( 'options' => self::opts( array( '18 - 24', '25 - 34', '35 - 44', '45 - 54', '55+' ) ) ) ),
			self::f( 'select', 'How often do you buy products like ours?', array( 'options' => self::opts( array( 'Weekly', 'Monthly', 'A few times a year', 'Rarely' ) ) ) ),
			self::f( 'checkbox', 'What matters most when choosing?', array( 'options' => self::opts( array( 'Price', 'Quality', 'Brand', 'Reviews', 'Sustainability' ) ) ) ),
			self::f( 'radio', 'Where do you usually shop?', array( 'options' => self::opts( array( 'Online', 'In store', 'Both' ) ) ) ),
			self::f( 'textarea', 'What would make you switch brands?' ),
		), array( 'heading' => 'Quick Market Survey', 'submit_label' => 'Submit Answers' ) );

		$t['course-evaluation'] = self::tpl( 'Course Evaluation', 'education', 'Education', array(), '~1.5 min', 'Rate content, instructor and pacing, plus open comments.', array(
			self::f( 'text', 'Course Name' ),
			self::f( 'rating', 'Course content', array( 'required' => true, 'max' => 5 ) ),
			self::f( 'rating', 'Instructor', array( 'required' => true, 'max' => 5 ) ),
			self::f( 'radio', 'Pace of the course', array( 'layout' => 'inline', 'options' => self::opts( array( 'Too slow', 'Just right', 'Too fast' ) ) ) ),
			self::f( 'textarea', 'What was most valuable?' ),
			self::f( 'textarea', 'What should be improved?' ),
		), array( 'heading' => 'Course Evaluation', 'submit_label' => 'Submit Evaluation' ) );

		$t['usability-survey'] = self::tpl( 'Website Usability Survey', 'survey', 'UX', array(), '~1.5 min', 'Ease of use, navigation, visual design and device used.', array(
			self::f( 'rating', 'How easy was the site to use?', array( 'required' => true, 'max' => 5 ) ),
			self::f( 'rating', 'How easy was it to find information?', array( 'max' => 5 ) ),
			self::f( 'rating', 'How would you rate the visual design?', array( 'max' => 5 ) ),
			self::f( 'radio', 'Which device are you using?', array( 'layout' => 'inline', 'options' => self::opts( array( 'Desktop', 'Tablet', 'Phone' ) ) ) ),
			self::f( 'textarea', 'Anything confusing or frustrating?' ),
		), array( 'heading' => 'Usability Survey', 'submit_label' => 'Submit' ) );

		$t['customer-effort-score'] = self::tpl( 'Customer Effort Score (CES)', 'survey', 'CSAT', array(), '~20s', 'One-question effort score with an optional follow-up comment.', array(
			self::f( 'radio', 'How easy was it to resolve your issue today?', array( 'required' => true, 'layout' => 'inline', 'options' => self::opts( array( '1 - Very difficult', '2', '3', '4', '5', '6', '7 - Very easy' ) ) ) ),
			self::f( 'textarea', 'What could have made it easier?' ),
		), array( 'heading' => 'How Easy Was It?', 'submit_label' => 'Send' ) );

		$t['quick-poll'] = self::tpl( 'Quick Poll', 'survey', 'Poll', array(), '~10s', 'A single multiple-choice question — perfect for sidebars and posts.', array(
			self::f( 'radio', 'Which topic should we cover next?', array( 'required' => true, 'options' => self::opts( array( 'Option A', 'Option B', 'Option C', 'Option D' ) ) ) ),
		), array( 'heading' => 'Cast Your Vote', 'submit_label' => 'Vote', 'success_message' => 'Thanks for voting!' ) );

		$t['product-market-fit'] = self::tpl( 'Product-Market Fit Survey', 'survey', 'Product', array(), '~1 min', 'The classic “how disappointed would you be” question with follow-ups.', array(
			self::f( 'radio', 'How would you feel if you could no longer use our product?', array( 'required' => true, 'options' => self::opts( array( 'Very disappointed', 'Somewhat disappointed', 'Not disappointed' ) ) ) ),
			self::f( 'textarea', 'What type of people would benefit most from our product?' ),
			self::f( 'textarea', 'What is the main benefit you get from it?' ),
			self::f( 'textarea', 'How can we improve it for you?' ),
		), array( 'heading' => 'Help Shape Our Product', 'submit_label' => 'Submit' ) );

		$t['patient-satisfaction'] = self::tpl( 'Patient Satisfaction Survey', 'healthcare', 'Healthcare', array(), '~1 min', 'Rate scheduling, wait time, staff and overall care.', array(
			self::f( 'date', 'Date of Visit' ),
			self::f( 'rating', 'Ease of scheduling', array( 'max' => 5 ) ),
			self::f( 'rating', 'Wait time', array( 'max' => 5 ) ),
			self::f( 'rating', 'Friendliness of staff', array( 'max' => 5 ) ),
			self::f( 'rating', 'Overall quality of care', array( 'required' => true, 'max' => 5 ) ),
			self::f( 'textarea', 'Comments' ),
		), array( 'heading' => 'Tell Us About Your Visit', 'submit_label' => 'Submit Survey' ) );

		/* ---------- HR & Applications ---------- */
		$t['exit-interview'] = self::tpl( 'Employee Exit Survey', 'hr', 'Internal', array(), '~2 min', 'Reason for leaving, role satisfaction and suggestions for the team.', array(
			self::f( 'text', 'Name (optional)' ),
			self::f( 'select', 'Department', array( 'options' => self::opts( array( 'Engineering', 'Sales', 'Marketing', 'Operations', 'Other' ) ) ) ),
			self::f( 'select', 'Primary reason for leaving', array( 'required' => true, 'options' => self::opts( array( 'Career growth', 'Compensation', 'Management', 'Work-life balance', 'Relocation', 'Other' ) ) ) ),
			self::f( 'rating', 'Overall satisfaction with your role', array( 'max' => 5 ) ),
			self::f( 'radio', 'Would you recommend us as an employer?', array( 'layout' => 'inline', 'options' => self::opts( array( 'Yes', 'Maybe', 'No' ) ) ) ),
			self::f( 'textarea', 'What could we do better?' ),
		), array( 'heading' => 'Exit Survey', 'submit_label' => 'Submit' ) );

		$t['internship-application'] = self::tpl( 'Internship Application', 'hr', 'Uploads', array( 'uploads' ), '~3 min', 'Student details, school, availability, CV upload and motivation.', array(
			self::f( 'text', 'Full Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'University / School', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Field of Study', array( 'width' => 'half' ) ),
			self::f( 'date', 'Available From', array( 'width' => 'half' ) ),
			self::f( 'select', 'Duration', array( 'width' => 'half', 'options' => self::opts( array( '3 months', '6 months', '12 months' ) ) ) ),
			self::f( 'file', 'CV / Resume', array( 'required' => true, 'file_types' => 'pdf,doc,docx', 'max_mb' => 10 ) ),
			self::f( 'textarea', 'Why do you want to intern with us?' ),
		), array( 'heading' => 'Apply for an Internship', 'submit_label' => 'Submit Application' ) );

		$t['employee-referral'] = self::tpl( 'Employee Referral', 'hr', 'Internal', array( 'uploads' ), '~1.5 min', 'Refer a candidate with their details, role and resume.', array(
			self::f( 'text', 'Your Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Your Work Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Candidate Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Candidate Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Position Referred For', array( 'required' => true ) ),
			self::f( 'textarea', 'Why are they a great fit?' ),
			self::f( 'file', 'Candidate Resume', array( 'file_types' => 'pdf,doc,docx', 'max_mb' => 10 ) ),
		), array( 'heading' => 'Refer a Candidate', 'submit_label' => 'Submit Referral' ) );

		$t['expense-reimbursement'] = self::tpl( 'Expense Reimbursement', 'hr', 'Finance', array( 'uploads' ), '~1.5 min', 'Expense date, category, amount, description and receipt upload.', array(
			self::f( 'text', 'Employee Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Work Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Expense Date', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Category', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'Travel', 'Meals', 'Accommodation', 'Equipment', 'Other' ) ) ) ),
			self::f( 'number', 'Amount', array( 'required' => true, 'min' => 0 ) ),
			self::f( 'textarea', 'Business Purpose', array( 'required' => true ) ),
			self::f( 'file', 'Receipt', array( 'required' => true, 'file_types' => 'pdf,jpg,jpeg,png', 'max_mb' => 10 ) ),
		), array( 'heading' => 'Submit an Expense', 'submit_label' => 'Submit for Approval' ) );

		$t['self-review'] = self::tpl( 'Performance Self-Review', 'hr', 'Internal', array(), '~5 min', 'Achievements, challenges, goals and a self-rating for review cycles.', array(
			self::f( 'text', 'Employee Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Review Period', array( 'width' => 'half', 'placeholder' => 'e.g. H1 2026' ) ),
			self::f( 'textarea', 'Key achievements this period', array( 'required' => true ) ),
			self::f( 'textarea', 'Challenges you faced' ),
			self::f( 'textarea', 'Goals for next period', array( 'required' => true ) ),
			self::f( 'rating', 'Overall self-rating', array( 'max' => 5 ) ),
			self::f( 'textarea', 'Support you need from your manager' ),
		), array( 'heading' => 'Self-Review', 'submit_label' => 'Submit Review' ) );

		$t['training-request'] = self::tpl( 'Training Request', 'hr', 'Internal', array(), '~1 min', 'Course name, provider, cost, dates and business justification.', array(
			self::f( 'text', 'Employee Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Work Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'text', 'Course / Certification', array( 'required' => true ) ),
			self::f( 'url', 'Course Link' ),
			self::f( 'number', 'Estimated Cost', array( 'min' => 0, 'width' => 'half' ) ),
			self::f( 'date', 'Start Date', array( 'width' => 'half' ) ),
			self::f( 'textarea', 'How will this help your role?', array( 'required' => true ) ),
		), array( 'heading' => 'Request Training', 'submit_label' => 'Submit Request' ) );

		$t['it-equipment-request'] = self::tpl( 'IT Equipment Request', 'operations', 'Internal', array(), '~1 min', 'Equipment type, urgency, justification and delivery location.', array(
			self::f( 'text', 'Employee Name', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Work Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'checkbox', 'Equipment Needed', array( 'required' => true, 'options' => self::opts( array( 'Laptop', 'Monitor', 'Keyboard / mouse', 'Headset', 'Phone', 'Software licence' ) ) ) ),
			self::f( 'select', 'Urgency', array( 'options' => self::opts( array( 'Low', 'Normal', 'High' ) ) ) ),
			self::f( 'textarea', 'Justification' ),
			self::f( 'text', 'Delivery Location / Office' ),
		), array( 'heading' => 'Request Equipment', 'submit_label' => 'Submit Request' ) );

		/* ---------- Conversational & Steps ---------- */
		$es = self::f( 'radio', 'Employment Status', array( 'required' => true, 'layout' => 'inline', 'options' => self::opts( array( 'Employed', 'Self-employed', 'Unemployed', 'Retired' ) ) ) );
		$t['loan-application'] = self::tpl( 'Loan Application', 'steps', 'Multi-Step', array( 'multipage', 'logic' ), '~4 min', 'Three steps: personal details, employment and income, then loan request.', array(
			self::f( 'step', 'Personal' ),
			self::f( 'text', 'Full Name', array( 'required' => true ) ),
			self::f( 'date', 'Date of Birth', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'email', 'Email', array( 'required' => true ) ),
			self::f( 'address', 'Home Address', array( 'required' => true ) ),
			self::f( 'step', 'Employment' ),
			$es,
			self::logic_show( self::f( 'text', 'Employer Name' ), $es, 'Employed' ),
			self::f( 'number', 'Annual Income', array( 'required' => true, 'min' => 0 ) ),
			self::f( 'step', 'Loan' ),
			self::f( 'number', 'Loan Amount Requested', array( 'required' => true, 'min' => 100 ) ),
			self::f( 'select', 'Loan Purpose', array( 'required' => true, 'options' => self::opts( array( 'Home improvement', 'Debt consolidation', 'Car', 'Education', 'Business', 'Other' ) ) ) ),
			self::f( 'select', 'Repayment Term', array( 'options' => self::opts( array( '12 months', '24 months', '36 months', '60 months' ) ) ) ),
			self::f( 'consent', 'I authorise a credit check and confirm the information is accurate.', array( 'required' => true ) ),
		), array( 'heading' => 'Apply for a Loan', 'submit_label' => 'Submit Application' ) );

		$t['rental-application'] = self::tpl( 'Rental Application', 'steps', 'Multi-Step', array( 'multipage', 'uploads' ), '~4 min', 'Applicant, rental history and income steps with ID upload.', array(
			self::f( 'step', 'Applicant' ),
			self::f( 'text', 'Full Name', array( 'required' => true ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Desired Move-in Date', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'number', 'Number of Occupants', array( 'min' => 1, 'max' => 10, 'width' => 'half' ) ),
			self::f( 'step', 'Rental History' ),
			self::f( 'address', 'Current Address', array( 'required' => true ) ),
			self::f( 'text', 'Current Landlord Name' ),
			self::f( 'phone', 'Landlord Phone' ),
			self::f( 'radio', 'Do you have pets?', array( 'layout' => 'inline', 'options' => self::opts( array( 'No', 'Cat', 'Dog', 'Other' ) ) ) ),
			self::f( 'step', 'Income & ID' ),
			self::f( 'text', 'Employer', array( 'width' => 'half' ) ),
			self::f( 'number', 'Monthly Income', array( 'min' => 0, 'width' => 'half' ) ),
			self::f( 'file', 'Photo ID', array( 'required' => true, 'file_types' => 'pdf,jpg,jpeg,png', 'max_mb' => 10 ) ),
			self::f( 'consent', 'I authorise a background and reference check.', array( 'required' => true ) ),
		), array( 'heading' => 'Rental Application', 'submit_label' => 'Submit Application' ) );

		$t['student-admission'] = self::tpl( 'Student Admission', 'steps', 'Multi-Step', array( 'multipage', 'uploads' ), '~5 min', 'Student, guardian and academic steps with transcript upload.', array(
			self::f( 'step', 'Student' ),
			self::f( 'text', 'Student Full Name', array( 'required' => true ) ),
			self::f( 'date', 'Date of Birth', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'select', 'Grade Applying For', array( 'required' => true, 'width' => 'half', 'options' => self::opts( array( 'Kindergarten', 'Grade 1 - 5', 'Grade 6 - 8', 'Grade 9 - 12' ) ) ) ),
			self::f( 'step', 'Parent / Guardian' ),
			self::f( 'text', 'Guardian Name', array( 'required' => true ) ),
			self::f( 'email', 'Guardian Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Guardian Phone', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'address', 'Home Address' ),
			self::f( 'step', 'Academics' ),
			self::f( 'text', 'Current / Previous School' ),
			self::f( 'file', 'Latest Report Card / Transcript', array( 'file_types' => 'pdf,jpg,jpeg,png', 'max_mb' => 10 ) ),
			self::f( 'textarea', 'Special needs or additional information' ),
		), array( 'heading' => 'Admission Application', 'submit_label' => 'Submit Application' ) );

		$t['vendor-registration'] = self::tpl( 'Vendor Registration', 'steps', 'Multi-Step', array( 'multipage', 'uploads' ), '~4 min', 'Company, contact and banking/compliance steps for supplier onboarding.', array(
			self::f( 'step', 'Company' ),
			self::f( 'text', 'Company Name', array( 'required' => true ) ),
			self::f( 'text', 'Registration / Tax Number', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'url', 'Website', array( 'width' => 'half' ) ),
			self::f( 'address', 'Registered Address', array( 'required' => true ) ),
			self::f( 'checkbox', 'Products / Services Offered', array( 'options' => self::opts( array( 'Raw materials', 'Software', 'Logistics', 'Professional services', 'Other' ) ) ) ),
			self::f( 'step', 'Contact' ),
			self::f( 'text', 'Primary Contact Name', array( 'required' => true ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'width' => 'half' ) ),
			self::f( 'step', 'Compliance' ),
			self::f( 'file', 'Certificate of Incorporation', array( 'file_types' => 'pdf', 'max_mb' => 10 ) ),
			self::f( 'file', 'Insurance Certificate', array( 'file_types' => 'pdf', 'max_mb' => 10 ) ),
			self::f( 'consent', 'I confirm the information provided is accurate and agree to the supplier code of conduct.', array( 'required' => true ) ),
		), array( 'heading' => 'Become a Vendor', 'submit_label' => 'Register' ) );

		$t['travel-booking-request'] = self::tpl( 'Travel Booking Request', 'steps', 'Multi-Step', array( 'multipage' ), '~3 min', 'Traveller details, trip dates and destination, then preferences and budget.', array(
			self::f( 'step', 'Traveller' ),
			self::f( 'text', 'Lead Traveller Name', array( 'required' => true ) ),
			self::f( 'email', 'Email', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'phone', 'Phone', array( 'width' => 'half' ) ),
			self::f( 'number', 'Number of Travellers', array( 'required' => true, 'min' => 1, 'max' => 20, 'default' => '2' ) ),
			self::f( 'step', 'Trip' ),
			self::f( 'text', 'Destination', array( 'required' => true ) ),
			self::f( 'date', 'Departure Date', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'date', 'Return Date', array( 'required' => true, 'width' => 'half' ) ),
			self::f( 'step', 'Preferences' ),
			self::f( 'checkbox', 'Include', array( 'options' => self::opts( array( 'Flights', 'Hotel', 'Car rental', 'Tours', 'Travel insurance' ) ) ) ),
			self::f( 'select', 'Budget per Person', array( 'options' => self::opts( array( 'Under $1,000', '$1,000 - $2,500', '$2,500 - $5,000', '$5,000+' ) ) ) ),
			self::f( 'textarea', 'Special Requests' ),
		), array( 'heading' => 'Plan Your Trip', 'submit_label' => 'Request Itinerary' ) );

		return $t;
	}

	public static function get( $slug ) {
		$all = self::all();
		return isset( $all[ $slug ] ) ? $all[ $slug ] : null;
	}

	/**
	 * Create a form from a template. Returns form id.
	 */
	public static function install( $slug ) {
		$tpl = self::get( $slug );
		if ( ! $tpl ) {
			return 0;
		}
		$fields = $tpl['fields'];
		// Give every field a fresh id but keep logic references intact.
		$map = array();
		foreach ( $fields as $i => $field ) {
			$new                 = wpfs_uid();
			$map[ $field['id'] ] = $new;
			$fields[ $i ]['id']  = $new;
		}
		foreach ( $fields as $i => $field ) {
			if ( ! empty( $field['logic']['rules'] ) ) {
				foreach ( $field['logic']['rules'] as $r => $rule ) {
					if ( isset( $map[ $rule['field'] ] ) ) {
						$fields[ $i ]['logic']['rules'][ $r ]['field'] = $map[ $rule['field'] ];
					}
				}
			}
		}
		$settings = isset( $tpl['settings'] ) ? $tpl['settings'] : array();
		if ( ! empty( $settings['payment']['enabled'] ) && 'field' === ( isset( $settings['payment']['amount_type'] ) ? $settings['payment']['amount_type'] : '' ) ) {
			foreach ( $fields as $field ) {
				if ( 'plan' === $field['key'] ) {
					$settings['payment']['amount_field'] = $field['id'];
				}
			}
		}
		return WPFS_Forms::create( $tpl['title'], $fields, $settings );
	}

	public static function count_inputs( $tpl ) {
		return count(
			array_filter(
				$tpl['fields'],
				function ( $f ) {
					return ! in_array( $f['type'], WPFS_Forms::non_input_types(), true );
				}
			)
		);
	}
}
