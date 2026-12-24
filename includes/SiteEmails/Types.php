<?php
/**
 * The emails WordPress sends by itself.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\SiteEmails;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One entry per email: what it is, who gets it, its starting subject and the merge tags it can use.
 * The hooks that swap each email live in Takeover, the starting designs in Designs.
 */
class Types {

	const OTHER = 'other_emails';

	/**
	 * Loaded types.
	 *
	 * @var array|null
	 */
	private static $types = null;

	/**
	 * Group key => label, in display order.
	 *
	 * @return array
	 */
	public static function groups() {
		$groups = array(
			'account'  => __( 'Accounts', 'smarto-email' ),
			'admin'    => __( 'Notices to the site admin', 'smarto-email' ),
			'privacy'  => __( 'Privacy requests', 'smarto-email' ),
			'comments' => __( 'Comments', 'smarto-email' ),
			'network'  => __( 'Network of sites', 'smarto-email' ),
			'other'    => __( 'Everything else', 'smarto-email' ),
		);
		if ( ! is_multisite() ) {
			unset( $groups['network'] );
		}

		/**
		 * Filters the groups the site emails are listed in.
		 *
		 * @param array $groups Group key => label, in display order.
		 */
		return (array) apply_filters( 'smarto_email_site_email_groups', $groups );
	}

	/**
	 * Forgets the loaded types, so the next call builds the list again.
	 */
	public static function flush() {
		self::$types = null;
	}

	/**
	 * All types by key.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$types ) {
			return self::$types;
		}

		$username = array( 'username' => __( 'Username', 'smarto-email' ) );
		$login    = array( 'login_url' => __( 'Login page link', 'smarto-email' ) );
		$account  = array(
			'username'      => __( 'Username', 'smarto-email' ),
			'account_name'  => __( 'Name on the account', 'smarto-email' ),
			'account_email' => __( 'Email on the account', 'smarto-email' ),
		);
		$emails   = array(
			'old_email' => __( 'Old email address', 'smarto-email' ),
			'new_email' => __( 'New email address', 'smarto-email' ),
		);
		$comment  = array(
			'post_title'           => __( 'Post title', 'smarto-email' ),
			'post_url'             => __( 'Post link', 'smarto-email' ),
			'comment_author'       => __( 'Comment author', 'smarto-email' ),
			'comment_author_email' => __( 'Comment author email', 'smarto-email' ),
			'comment_content'      => __( 'Comment text', 'smarto-email' ),
			'comment_url'          => __( 'Comment link', 'smarto-email' ),
			'approve_url'          => __( 'Approve link', 'smarto-email' ),
			'trash_url'            => __( 'Trash link', 'smarto-email' ),
			'spam_url'             => __( 'Spam link', 'smarto-email' ),
			'moderation_url'       => __( 'Moderation page link', 'smarto-email' ),
		);

		$sample_user    = array(
			'username'      => 'alex',
			'account_name'  => 'Alex Morgan',
			'account_email' => 'alex@example.com',
			'login_url'     => wp_login_url(),
		);
		$sample_comment = array(
			'post_title'           => __( 'Hello world', 'smarto-email' ),
			'post_url'             => home_url( '/' ),
			'comment_author'       => 'Alex Morgan',
			'comment_author_email' => 'alex@example.com',
			'comment_content'      => __( "Thanks for writing this, it cleared things up for me.\nOne question: does it also work on older versions?", 'smarto-email' ),
			'comment_url'          => home_url( '/' ),
			'approve_url'          => admin_url( 'edit-comments.php' ),
			'trash_url'            => admin_url( 'edit-comments.php' ),
			'spam_url'             => admin_url( 'edit-comments.php' ),
			'moderation_url'       => admin_url( 'edit-comments.php?comment_status=moderated' ),
		);

		$types = array(
			'new_user'               => array(
				'group'       => 'account',
				'title'       => __( 'New account', 'smarto-email' ),
				'description' => __( 'Sent to a person when an account is made for them, with a link to set a password.', 'smarto-email' ),
				'recipient'   => __( 'The new user', 'smarto-email' ),
				'subject'     => __( 'Your {{site_name}} account is ready', 'smarto-email' ),
				'tags'        => $username + $login + array( 'set_password_url' => __( 'Set password link', 'smarto-email' ) ),
				'sample'      => $sample_user + array( 'set_password_url' => wp_login_url() ),
			),
			'password_reset'         => array(
				'group'       => 'account',
				'title'       => __( 'Password reset', 'smarto-email' ),
				'description' => __( 'Sent when someone asks for a new password on the login page.', 'smarto-email' ),
				'recipient'   => __( 'The user', 'smarto-email' ),
				'subject'     => __( 'Reset your {{site_name}} password', 'smarto-email' ),
				'tags'        => $username + array(
					'reset_url'  => __( 'Reset password link', 'smarto-email' ),
					'request_ip' => __( 'IP address of the request', 'smarto-email' ),
				),
				'sample'      => $sample_user + array(
					'reset_url'  => wp_login_url(),
					'request_ip' => '203.0.113.24',
				),
			),
			'password_changed'       => array(
				'group'       => 'account',
				'title'       => __( 'Password changed', 'smarto-email' ),
				'description' => __( 'Sent to a user after the password of their account was changed.', 'smarto-email' ),
				'recipient'   => __( 'The user', 'smarto-email' ),
				'subject'     => __( 'Your {{site_name}} password was changed', 'smarto-email' ),
				'tags'        => $username + $login,
				'sample'      => $sample_user,
			),
			'email_changed'          => array(
				'group'       => 'account',
				'title'       => __( 'Email address changed', 'smarto-email' ),
				'description' => __( 'Sent to the old address after the email of an account was changed.', 'smarto-email' ),
				'recipient'   => __( 'The user, at the old address', 'smarto-email' ),
				'subject'     => __( 'The email on your {{site_name}} account was changed', 'smarto-email' ),
				'tags'        => $username + $emails,
				'sample'      => $sample_user + array(
					'old_email' => 'alex@example.com',
					'new_email' => 'alex.morgan@example.com',
				),
			),
			'user_email_confirm'     => array(
				'group'       => 'account',
				'title'       => __( 'Confirm a new email address', 'smarto-email' ),
				'description' => __( 'Sent to the new address when a user changes the email of their account, with a link to confirm it.', 'smarto-email' ),
				'recipient'   => __( 'The user, at the new address', 'smarto-email' ),
				'subject'     => __( 'Confirm your new email address on {{site_name}}', 'smarto-email' ),
				'tags'        => $username + array(
					'new_email' => __( 'New email address', 'smarto-email' ),
					'confirm_url' => __( 'Confirmation link', 'smarto-email' ),
				),
				'sample'      => $sample_user + array(
					'new_email' => 'alex.morgan@example.com',
					'confirm_url' => admin_url( 'profile.php' ),
				),
			),
			'new_user_admin'         => array(
				'group'       => 'admin',
				'title'       => __( 'New user registered', 'smarto-email' ),
				'description' => __( 'Tells the site admin that a new account was made.', 'smarto-email' ),
				'recipient'   => __( 'The site admin', 'smarto-email' ),
				'subject'     => __( 'New user on {{site_name}}: {{username}}', 'smarto-email' ),
				'tags'        => $account,
				'sample'      => $sample_user,
			),
			'password_changed_admin' => array(
				'group'       => 'admin',
				'title'       => __( 'A user changed their password', 'smarto-email' ),
				'description' => __( 'Tells the site admin that a user set a new password after a reset.', 'smarto-email' ),
				'recipient'   => __( 'The site admin', 'smarto-email' ),
				'subject'     => __( 'Password changed on {{site_name}}: {{username}}', 'smarto-email' ),
				'tags'        => $account,
				'sample'      => $sample_user,
			),
			'admin_email_changed'    => array(
				'group'       => 'admin',
				'title'       => __( 'Site admin email changed', 'smarto-email' ),
				'description' => __( 'Sent to the old admin address after the admin email of the site was changed.', 'smarto-email' ),
				'recipient'   => __( 'The old admin address', 'smarto-email' ),
				'subject'     => __( 'The admin email of {{site_name}} was changed', 'smarto-email' ),
				'tags'        => $emails,
				'sample'      => array(
					'old_email' => 'office@example.com',
					'new_email' => 'hello@example.com',
				),
			),
			'admin_email_confirm' => array(
				'group'       => 'admin',
				'title'       => __( 'Confirm the new admin email', 'smarto-email' ),
				'description' => __( 'Sent to the new address when the admin email of the site is changed, with a link to confirm it.', 'smarto-email' ),
				'recipient'   => __( 'The new admin address', 'smarto-email' ),
				'subject'     => __( 'Confirm the new admin email of {{site_name}}', 'smarto-email' ),
				'tags'        => $username + array(
					'new_email' => __( 'New email address', 'smarto-email' ),
					'confirm_url' => __( 'Confirmation link', 'smarto-email' ),
				),
				'sample'      => array( 'username' => 'alex' ),
			),
			'core_update' => array(
				'group'       => 'admin',
				'title'       => __( 'WordPress update report', 'smarto-email' ),
				'description' => __( 'Sent after WordPress updated itself in the background, or tried to and could not.', 'smarto-email' ),
				'recipient'   => __( 'The site admin', 'smarto-email' ),
				'subject'     => '{{update_subject}}',
				'tags'        => array(
					'update_subject' => __( 'Subject WordPress gave the report', 'smarto-email' ),
					'update_details' => __( 'Text of the report', 'smarto-email' ),
				),
				'multiline'   => array( 'update_details' ),
				'sample'      => array(
					'update_subject' => __( 'Your site was updated automatically', 'smarto-email' ),
					'update_details' => __( "These updates were installed:\n\n- Example plugin, version 2.4.1\n- Example theme, version 1.8\n\nNo action is needed.", 'smarto-email' ),
				),
			),
			'plugin_theme_update' => array(
				'group'       => 'admin',
				'title'       => __( 'Plugin and theme update report', 'smarto-email' ),
				'description' => __( 'Sent after plugins or themes were updated in the background, or an update failed.', 'smarto-email' ),
				'recipient'   => __( 'The site admin', 'smarto-email' ),
				'subject'     => '{{update_subject}}',
				'tags'        => array(
					'update_subject' => __( 'Subject WordPress gave the report', 'smarto-email' ),
					'update_details' => __( 'Text of the report', 'smarto-email' ),
				),
				'multiline'   => array( 'update_details' ),
				'sample'      => array(),
			),
			'recovery_mode' => array(
				'group'       => 'admin',
				'title'       => __( 'Site error and recovery mode', 'smarto-email' ),
				'description' => __( 'Sent when the site hits a fatal error, with a link to log in safely and fix it.', 'smarto-email' ),
				'recipient'   => __( 'The site admin', 'smarto-email' ),
				'subject'     => __( '{{site_name}} is having a technical issue', 'smarto-email' ),
				'tags'        => array(
					'recovery_url' => __( 'Recovery mode link', 'smarto-email' ),
					'recovery_details' => __( 'Message from WordPress about the error', 'smarto-email' ),
				),
				'multiline'   => array( 'recovery_details' ),
				'sample'      => array(
					'recovery_url' => wp_login_url(),
					'recovery_details' => __( "WordPress caught an error with one of your plugins, Example plugin.\n\nError details: an error of type E_ERROR was caused in line 12 of the file example.php.", 'smarto-email' ),
				),
			),
			'privacy_confirm' => array(
				'group'       => 'privacy',
				'title'       => __( 'Confirm a privacy request', 'smarto-email' ),
				'description' => __( 'Asks a person to confirm their request to export or erase their personal data.', 'smarto-email' ),
				'recipient'   => __( 'The person who made the request', 'smarto-email' ),
				'subject'     => __( 'Confirm your request on {{site_name}}', 'smarto-email' ),
				'tags'        => array(
					'request_description' => __( 'What was requested', 'smarto-email' ),
					'confirm_url' => __( 'Confirmation link', 'smarto-email' ),
				),
				'sample'      => array(
					'request_description' => __( 'Export Personal Data', 'smarto-email' ),
				),
			),
			'privacy_export_ready' => array(
				'group'       => 'privacy',
				'title'       => __( 'Personal data export', 'smarto-email' ),
				'description' => __( 'Sends a person the link to download the copy of their personal data.', 'smarto-email' ),
				'recipient'   => __( 'The person who made the request', 'smarto-email' ),
				'subject'     => __( 'Your personal data from {{site_name}}', 'smarto-email' ),
				'tags'        => array(
					'export_url' => __( 'Download link', 'smarto-email' ),
					'expiration_date' => __( 'Date the file is deleted', 'smarto-email' ),
				),
				'sample'      => array(
					'export_url' => home_url( '/' ),
					'expiration_date' => date_i18n( get_option( 'date_format' ), time() + 3 * DAY_IN_SECONDS ),
				),
			),
			'privacy_erased' => array(
				'group'       => 'privacy',
				'title'       => __( 'Personal data erased', 'smarto-email' ),
				'description' => __( 'Tells a person that their personal data was erased.', 'smarto-email' ),
				'recipient'   => __( 'The person who made the request', 'smarto-email' ),
				'subject'     => __( 'Your personal data on {{site_name}} was erased', 'smarto-email' ),
				'tags'        => array(
					'privacy_policy_url' => __( 'Privacy policy link', 'smarto-email' ),
				),
				'sample'      => array(
					'privacy_policy_url' => home_url( '/' ),
				),
			),
			'privacy_confirmed_admin' => array(
				'group'       => 'privacy',
				'title'       => __( 'Privacy request confirmed', 'smarto-email' ),
				'description' => __( 'Tells the site admin that a person confirmed their privacy request, so it can be carried out.', 'smarto-email' ),
				'recipient'   => __( 'The site admin', 'smarto-email' ),
				'subject'     => __( 'Privacy request confirmed on {{site_name}}', 'smarto-email' ),
				'tags'        => array(
					'request_email' => __( 'Email of the person', 'smarto-email' ),
					'request_description' => __( 'What was requested', 'smarto-email' ),
					'manage_url' => __( 'Link to the request', 'smarto-email' ),
				),
				'sample'      => array(
					'request_email' => 'alex@example.com',
					'manage_url' => admin_url( 'export-personal-data.php' ),
				),
			),
			'comment_notification'   => array(
				'group'       => 'comments',
				'title'       => __( 'New comment', 'smarto-email' ),
				'description' => __( 'Tells the author of a post that a comment was published on it.', 'smarto-email' ),
				'recipient'   => __( 'The post author', 'smarto-email' ),
				'subject'     => __( 'New comment on "{{post_title}}"', 'smarto-email' ),
				'tags'        => $comment,
				'multiline'   => array( 'comment_content' ),
				'sample'      => $sample_comment,
			),
			'comment_moderation'     => array(
				'group'       => 'comments',
				'title'       => __( 'Comment waiting for approval', 'smarto-email' ),
				'description' => __( 'Asks the site admin to approve, trash or mark a held comment as spam.', 'smarto-email' ),
				'recipient'   => __( 'The site admin and the post author', 'smarto-email' ),
				'subject'     => __( 'Please moderate: "{{post_title}}"', 'smarto-email' ),
				'tags'        => $comment,
				'multiline'   => array( 'comment_content' ),
				'sample'      => $sample_comment,
			),
			self::OTHER              => array(
				'group'       => 'other',
				'title'       => __( 'All other plain emails', 'smarto-email' ),
				'description' => __( 'Puts one design around every plain text email this site sends, from WordPress or from any plugin. Emails that already have a design are left alone.', 'smarto-email' ),
				'recipient'   => __( 'Whoever the email is for', 'smarto-email' ),
				'subject'     => '{{email_subject}}',
				'tags'        => array(
					'email_subject' => __( 'Subject of the email', 'smarto-email' ),
					'email_content' => __( 'Text of the email', 'smarto-email' ),
				),
				'multiline'   => array( 'email_content' ),
				'sample'      => array(
					'email_subject' => __( 'Your request was received', 'smarto-email' ),
					'email_content' => __( "Hello,\n\nThis is how a plain email from your site looks inside this design.\n\nLinks stay clickable: https://example.com/\n\nThank you.", 'smarto-email' ),
				),
			),
		);

		if ( is_multisite() ) {
			$new_site    = array(
				'new_site_title' => __( 'Title of the new site', 'smarto-email' ),
				'new_site_url' => __( 'Link to the new site', 'smarto-email' ),
			);
			$sample_site = array(
				'new_site_title' => __( 'My new site', 'smarto-email' ),
				'new_site_url' => home_url( '/' ),
			);
			$network        = array(
				'remote_ip' => __( 'IP address of the person', 'smarto-email' ),
				'manage_url' => __( 'Link to manage it', 'smarto-email' ),
				'settings_url' => __( 'Network settings link', 'smarto-email' ),
			);
			$sample_network = array(
				'remote_ip' => '203.0.113.24',
				'manage_url' => network_admin_url( 'sites.php' ),
				'settings_url' => network_admin_url( 'settings.php' ),
			);
			$other       = array( self::OTHER => $types[ self::OTHER ] );
			unset( $types[ self::OTHER ] );
			$types += array(
				'ms_signup_user' => array(
					'group'       => 'network',
					'title'       => __( 'Activate a new account', 'smarto-email' ),
					'description' => __( 'Sent to a person who signed up on the network, with a link to activate the account.', 'smarto-email' ),
					'recipient'   => __( 'The new user', 'smarto-email' ),
					'subject'     => __( 'Activate your {{site_name}} account', 'smarto-email' ),
					'tags'        => $username + array(
						'account_email' => __( 'Email on the account', 'smarto-email' ),
						'activate_url' => __( 'Activation link', 'smarto-email' ),
					),
					'sample'      => $sample_user + array(
						'activate_url' => wp_login_url(),
					),
				),
				'ms_signup_site' => array(
					'group'       => 'network',
					'title'       => __( 'Activate a new site', 'smarto-email' ),
					'description' => __( 'Sent to a person who signed up for a site on the network, with a link to activate it.', 'smarto-email' ),
					'recipient'   => __( 'The new user', 'smarto-email' ),
					'subject'     => __( 'Activate your site {{new_site_title}}', 'smarto-email' ),
					'tags'        => $username + array(
						'account_email' => __( 'Email on the account', 'smarto-email' ),
						'activate_url' => __( 'Activation link', 'smarto-email' ),
					) + $new_site,
					'sample'      => $sample_user + $sample_site,
				),
				'ms_welcome_user' => array(
					'group'       => 'network',
					'title'       => __( 'New account is ready', 'smarto-email' ),
					'description' => __( 'Sent after a person activated their account on the network, with their login details.', 'smarto-email' ),
					'recipient'   => __( 'The new user', 'smarto-email' ),
					'subject'     => __( 'Your {{site_name}} account is ready', 'smarto-email' ),
					'tags'        => $username + $login + array(
						'password' => __( 'Password', 'smarto-email' ),
					),
					'sample'      => $sample_user + array(
						'password' => 'k7Vq2mXw9RtL',
					),
				),
				'ms_welcome_site' => array(
					'group'       => 'network',
					'title'       => __( 'New site is ready', 'smarto-email' ),
					'description' => __( 'Sent after a new site on the network was activated, with the login details.', 'smarto-email' ),
					'recipient'   => __( 'The owner of the new site', 'smarto-email' ),
					'subject'     => __( 'Your site {{new_site_title}} is ready', 'smarto-email' ),
					'tags'        => $username + $login + array(
						'password' => __( 'Password', 'smarto-email' ),
					) + $new_site,
					'sample'      => $sample_user + $sample_site,
				),
				'ms_invite_user' => array(
					'group'       => 'network',
					'title'       => __( 'Invitation to a site', 'smarto-email' ),
					'description' => __( 'Sent to a person who already has an account on the network and is added to this site, with a link to accept.', 'smarto-email' ),
					'recipient'   => __( 'The invited user', 'smarto-email' ),
					'subject'     => __( 'You are invited to join {{site_name}}', 'smarto-email' ),
					'tags'        => $username + array(
						'role_name' => __( 'Role on the site', 'smarto-email' ),
						'accept_url' => __( 'Link to accept', 'smarto-email' ),
					),
					'sample'      => $sample_user + array(
						'role_name' => __( 'Editor', 'smarto-email' ),
						'accept_url' => home_url( '/' ),
					),
				),
				'ms_admin_new_site' => array(
					'group'       => 'network',
					'title'       => __( 'A person signed up for a site', 'smarto-email' ),
					'description' => __( 'Sent to the network admin when a site a person signed up for was activated.', 'smarto-email' ),
					'recipient'   => __( 'The network admin', 'smarto-email' ),
					'subject'     => __( 'New site on {{site_name}}: {{new_site_title}}', 'smarto-email' ),
					'tags'        => $new_site + $network,
					'sample'      => $sample_site + $sample_network,
				),
				'ms_admin_new_user' => array(
					'group'       => 'network',
					'title'       => __( 'A person signed up for an account', 'smarto-email' ),
					'description' => __( 'Sent to the network admin when a new account on the network was activated.', 'smarto-email' ),
					'recipient'   => __( 'The network admin', 'smarto-email' ),
					'subject'     => __( 'New user on {{site_name}}: {{username}}', 'smarto-email' ),
					'tags'        => $username + array(
						'account_email' => __( 'Email on the account', 'smarto-email' ),
					) + $network,
					'sample'      => $sample_user + $sample_network,
				),
				'ms_admin_site_created' => array(
					'group'       => 'network',
					'title'       => __( 'A site was added to the network', 'smarto-email' ),
					'description' => __( 'Sent to the network admin when a site was added in the network admin.', 'smarto-email' ),
					'recipient'   => __( 'The network admin', 'smarto-email' ),
					'subject'     => __( 'New site on {{site_name}}: {{new_site_title}}', 'smarto-email' ),
					'tags'        => $username + $new_site + array(
						'manage_url' => __( 'Link to manage it', 'smarto-email' ),
					),
					'sample'      => $sample_user + $sample_site + array(
						'manage_url' => network_admin_url( 'sites.php' ),
					),
				),
			) + $other;
		}

		/**
		 * Filters the list of site emails that can be redesigned.
		 *
		 * @param array $types Types by key, each with group, title, description, recipient, subject, tags and sample.
		 */
		self::$types = (array) apply_filters( 'smarto_email_site_email_types', $types );
		return self::$types;
	}

	/**
	 * One type, or null.
	 *
	 * @param string $key Type key.
	 * @return array|null
	 */
	public static function get( $key ) {
		$types = self::all();
		return isset( $types[ $key ] ) ? $types[ $key ] : null;
	}

	/**
	 * Sample values of every tag, for previews and test sends.
	 *
	 * @return array
	 */
	public static function samples() {
		$samples = array();
		foreach ( self::all() as $type ) {
			$samples += isset( $type['sample'] ) && is_array( $type['sample'] ) ? $type['sample'] : array();
		}
		return $samples;
	}
}
