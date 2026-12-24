<?php
/**
 * Starting designs of the site emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\SiteEmails;

use WPSmarto\Email\Brand\Kit;
use WPSmarto\Email\Document\Sanitizer;
use WPSmarto\Email\Document\Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Builds the design each site email starts with: brand on top, the message, a footer.
 * The words live here so they can be translated; colors, font and logo come from the brand kit.
 */
class Designs {

	/**
	 * The starting design of a site email.
	 *
	 * @param string $key Type key.
	 * @return array Email document.
	 */
	public static function document( $key ) {
		/**
		 * Filters the blocks a site email starts with. Integrations give the emails of their plugin a design here.
		 *
		 * @param array|null $content top, quote and bottom, each a list of blocks, or null for the built-in design.
		 * @param string     $key     Type key.
		 */
		$content = apply_filters( 'smarto_email_site_email_design', null, $key );
		if ( ! is_array( $content ) || empty( $content['top'] ) ) {
			$content = self::content( $key );
		}
		$top     = array_merge( array( self::brand(), self::block( 'divider', array( 'padding_top' => 0, 'padding_bottom' => 28 ) ) ), $content['top'] );
		$rows    = array( self::row( $top, array( 'padding_y' => 36 ) ) );

		if ( ! empty( $content['quote'] ) ) {
			$rows[] = self::row( $content['quote'], array( 'tone' => 'tint', 'padding_y' => 24 ) );
		}
		if ( ! empty( $content['bottom'] ) ) {
			$rows[] = self::row( $content['bottom'], array( 'padding_y' => 28 ) );
		}
		$rows[] = self::row( self::footer(), array( 'tone' => 'tint', 'padding_y' => 24 ) );

		return Sanitizer::sanitize(
			array(
				'schema_version' => Schema::VERSION,
				'settings'       => Kit::document_settings(),
				'rows'           => $rows,
			)
		);
	}

	/**
	 * A short message in the look of the brand: a heading, some text and, when given, a button and fine print.
	 *
	 * @param string $heading      Heading.
	 * @param array  $paragraphs   Text, one entry per paragraph. May hold merge tags and simple markup.
	 * @param string $button_label Optional. Button label.
	 * @param string $button_url   Optional. Button link.
	 * @param string $note         Optional. Fine print below the button.
	 * @return array Email document.
	 */
	public static function notice( $heading, array $paragraphs, $button_label = '', $button_url = '', $note = '' ) {
		$top = array( self::brand(), self::block( 'divider', array( 'padding_top' => 0, 'padding_bottom' => 28 ) ), self::heading( $heading ) );
		foreach ( $paragraphs as $paragraph ) {
			$top[] = self::text( $paragraph );
		}
		if ( '' !== $button_label && '' !== $button_url ) {
			$top[] = self::button( $button_label, $button_url );
		}
		if ( '' !== $note ) {
			$top[] = self::note( $note );
		}

		return Sanitizer::sanitize(
			array(
				'schema_version' => Schema::VERSION,
				'settings'       => Kit::document_settings(),
				'rows'           => array(
					self::row( $top, array( 'padding_y' => 36 ) ),
					self::row( self::footer(), array( 'tone' => 'tint', 'padding_y' => 24 ) ),
				),
			)
		);
	}

	/**
	 * The blocks of each site email.
	 *
	 * @param string $key Type key.
	 * @return array top, quote and bottom, each a list of blocks.
	 */
	private static function content( $key ) {
		$contact = __( 'If this was not you, write to us at <a href="mailto:{{admin_email}}">{{admin_email}}</a>.', 'smarto-email' );
		$comment = array( self::text( '{{comment_content}}', array( 'padding_bottom' => 0 ) ) );

		switch ( $key ) {
			case 'new_user':
				return array(
					'top' => array(
						self::heading( __( 'Welcome to {{site_name}}', 'smarto-email' ) ),
						self::text( __( 'An account was made for you. Your username is <strong>{{username}}</strong>.', 'smarto-email' ) ),
						self::text( __( 'Choose a password to finish setting it up.', 'smarto-email' ) ),
						self::button( __( 'Set your password', 'smarto-email' ), '{{set_password_url}}' ),
						self::note( __( 'After that you can log in at <a href="{{login_url}}">{{login_url}}</a>.', 'smarto-email' ) ),
					),
				);

			case 'password_reset':
				return array(
					'top' => array(
						self::heading( __( 'Reset your password', 'smarto-email' ) ),
						self::text( __( 'Someone asked for a new password for the account <strong>{{username}}</strong> on {{site_name}}.', 'smarto-email' ) ),
						self::button( __( 'Choose a new password', 'smarto-email' ), '{{reset_url}}' ),
						self::note( __( 'If this was not you, ignore this email and nothing will change. The request came from the IP address {{request_ip}}.', 'smarto-email' ) ),
					),
				);

			case 'password_changed':
				return array(
					'top' => array(
						self::heading( __( 'Your password was changed', 'smarto-email' ) ),
						self::text( __( 'The password of the account <strong>{{username}}</strong> on {{site_name}} was changed.', 'smarto-email' ) ),
						self::button( __( 'Log in', 'smarto-email' ), '{{login_url}}' ),
						self::note( $contact ),
					),
				);

			case 'email_changed':
				return array(
					'top' => array(
						self::heading( __( 'Your email address was changed', 'smarto-email' ) ),
						self::text( __( 'The email of the account <strong>{{username}}</strong> on {{site_name}} was changed.', 'smarto-email' ) ),
						self::text( __( 'Old address: {{old_email}}<br>New address: <strong>{{new_email}}</strong>', 'smarto-email' ) ),
						self::note( $contact ),
					),
				);

			case 'new_user_admin':
				return array(
					'top' => array(
						self::heading( __( 'New user registered', 'smarto-email' ) ),
						self::text( __( 'A new account was made on {{site_name}}.', 'smarto-email' ) ),
						self::text( __( 'Username: <strong>{{username}}</strong><br>Email: {{account_email}}', 'smarto-email' ) ),
						self::button( __( 'See all users', 'smarto-email' ), admin_url( 'users.php' ) ),
					),
				);

			case 'password_changed_admin':
				return array(
					'top' => array(
						self::heading( __( 'A user changed their password', 'smarto-email' ) ),
						self::text( __( '<strong>{{username}}</strong> ({{account_email}}) set a new password on {{site_name}}.', 'smarto-email' ), array( 'padding_bottom' => 0 ) ),
					),
				);

			case 'admin_email_changed':
				return array(
					'top' => array(
						self::heading( __( 'The admin email was changed', 'smarto-email' ) ),
						self::text( __( 'The admin email of {{site_name}} was changed.', 'smarto-email' ) ),
						self::text( __( 'Old address: {{old_email}}<br>New address: <strong>{{new_email}}</strong>', 'smarto-email' ) ),
						self::note( __( 'If you did not expect this, log in and check the settings of the site.', 'smarto-email' ) ),
					),
				);

			case 'comment_notification':
				return array(
					'top'    => array(
						self::heading( __( 'New comment on "{{post_title}}"', 'smarto-email' ) ),
						self::text( __( '<strong>{{comment_author}}</strong> ({{comment_author_email}}) wrote:', 'smarto-email' ), array( 'padding_bottom' => 0 ) ),
					),
					'quote'  => $comment,
					'bottom' => array(
						self::button( __( 'See the comment', 'smarto-email' ), '{{comment_url}}', array( 'padding_top' => 0 ) ),
						self::note( __( '<a href="{{trash_url}}">Move it to the trash</a> or <a href="{{spam_url}}">mark it as spam</a>.', 'smarto-email' ) ),
					),
				);

			case 'comment_moderation':
				return array(
					'top'    => array(
						self::heading( __( 'A comment is waiting for approval', 'smarto-email' ) ),
						self::text( __( '<strong>{{comment_author}}</strong> ({{comment_author_email}}) commented on <a href="{{post_url}}">{{post_title}}</a>:', 'smarto-email' ), array( 'padding_bottom' => 0 ) ),
					),
					'quote'  => $comment,
					'bottom' => array(
						self::button( __( 'Approve the comment', 'smarto-email' ), '{{approve_url}}', array( 'padding_top' => 0 ) ),
						self::note( __( '<a href="{{trash_url}}">Move it to the trash</a>, <a href="{{spam_url}}">mark it as spam</a> or <a href="{{moderation_url}}">see everything that is waiting</a>.', 'smarto-email' ) ),
					),
				);

			case 'user_email_confirm':
				return array(
					'top' => array(
						self::heading( __( 'Confirm your new email address', 'smarto-email' ) ),
						self::text( __( 'You asked to change the email of the account <strong>{{username}}</strong> on {{site_name}} to <strong>{{new_email}}</strong>.', 'smarto-email' ) ),
						self::button( __( 'Confirm the new address', 'smarto-email' ), '{{confirm_url}}' ),
						self::note( __( 'If you did not ask for this, ignore this email and nothing will change.', 'smarto-email' ) ),
					),
				);

			case 'admin_email_confirm':
				return array(
					'top' => array(
						self::heading( __( 'Confirm the new admin email', 'smarto-email' ) ),
						self::text( __( '<strong>{{username}}</strong> asked to change the admin email of {{site_name}} to <strong>{{new_email}}</strong>.', 'smarto-email' ) ),
						self::button( __( 'Confirm the new address', 'smarto-email' ), '{{confirm_url}}' ),
						self::note( __( 'The old address stays in use until you confirm. If this is a mistake, ignore this email.', 'smarto-email' ) ),
					),
				);

			case 'core_update':
				return array(
					'top' => array(
						self::heading( __( 'WordPress update report', 'smarto-email' ) ),
						self::text( '<strong>{{update_subject}}</strong>', array( 'padding_bottom' => 0 ) ),
					),
					'quote'  => array( self::text( '{{update_details}}', array( 'padding_bottom' => 0 ) ) ),
					'bottom' => array(
						self::button( __( 'See the updates', 'smarto-email' ), admin_url( 'update-core.php' ), array( 'padding_top' => 0 ) ),
					),
				);

			case 'plugin_theme_update':
				return array(
					'top' => array(
						self::heading( __( 'Plugin and theme update report', 'smarto-email' ) ),
						self::text( '<strong>{{update_subject}}</strong>', array( 'padding_bottom' => 0 ) ),
					),
					'quote'  => array( self::text( '{{update_details}}', array( 'padding_bottom' => 0 ) ) ),
					'bottom' => array(
						self::button( __( 'See the updates', 'smarto-email' ), admin_url( 'update-core.php' ), array( 'padding_top' => 0 ) ),
					),
				);

			case 'recovery_mode':
				return array(
					'top' => array(
						self::heading( __( 'Your site is having a technical issue', 'smarto-email' ) ),
						self::text( __( 'WordPress caught an error on {{site_name}}. Recovery mode lets you log in safely and fix it.', 'smarto-email' ) ),
						self::button( __( 'Enter recovery mode', 'smarto-email' ), '{{recovery_url}}' ),
						self::note( __( 'This is the message from WordPress about the error:', 'smarto-email' ) ),
					),
					'quote' => array( self::text( '{{recovery_details}}', array( 'padding_bottom' => 0 ) ) ),
				);

			case 'privacy_confirm':
				return array(
					'top' => array(
						self::heading( __( 'Confirm your request', 'smarto-email' ) ),
						self::text( __( 'A request was made on {{site_name}} for this email address: <strong>{{request_description}}</strong>.', 'smarto-email' ) ),
						self::button( __( 'Confirm the request', 'smarto-email' ), '{{confirm_url}}' ),
						self::note( __( 'If you did not ask for this, ignore this email and nothing will happen.', 'smarto-email' ) ),
					),
				);

			case 'privacy_export_ready':
				return array(
					'top' => array(
						self::heading( __( 'Your personal data is ready', 'smarto-email' ) ),
						self::text( __( 'The copy of your personal data on {{site_name}} that you asked for is ready.', 'smarto-email' ) ),
						self::button( __( 'Download your data', 'smarto-email' ), '{{export_url}}' ),
						self::note( __( 'For your privacy the file is deleted on {{expiration_date}}, so download it before then.', 'smarto-email' ) ),
					),
				);

			case 'privacy_erased':
				return array(
					'top' => array(
						self::heading( __( 'Your personal data was erased', 'smarto-email' ) ),
						self::text( __( 'Your request to erase your personal data on {{site_name}} is done.', 'smarto-email' ) ),
						self::note( __( 'If you have questions, write to us at <a href="mailto:{{admin_email}}">{{admin_email}}</a>.', 'smarto-email' ) ),
					),
				);

			case 'privacy_confirmed_admin':
				return array(
					'top' => array(
						self::heading( __( 'A privacy request was confirmed', 'smarto-email' ) ),
						self::text( __( '<strong>{{request_email}}</strong> confirmed this request on {{site_name}}: <strong>{{request_description}}</strong>.', 'smarto-email' ) ),
						self::button( __( 'See the request', 'smarto-email' ), '{{manage_url}}' ),
						self::note( __( 'The request waits there until you carry it out.', 'smarto-email' ) ),
					),
				);

			case 'ms_signup_user':
				return array(
					'top' => array(
						self::heading( __( 'Activate your account', 'smarto-email' ) ),
						self::text( __( 'Your username on {{site_name}} is <strong>{{username}}</strong>. Activate the account to finish signing up.', 'smarto-email' ) ),
						self::button( __( 'Activate the account', 'smarto-email' ), '{{activate_url}}' ),
						self::note( __( 'After that you get another email with your login details.', 'smarto-email' ) ),
					),
				);

			case 'ms_signup_site':
				return array(
					'top' => array(
						self::heading( __( 'Activate your site', 'smarto-email' ) ),
						self::text( __( 'You asked for the site <strong>{{new_site_title}}</strong> at {{new_site_url}}. Activate it to finish signing up.', 'smarto-email' ) ),
						self::button( __( 'Activate the site', 'smarto-email' ), '{{activate_url}}' ),
						self::note( __( 'After that you get another email with your login details.', 'smarto-email' ) ),
					),
				);

			case 'ms_welcome_user':
				return array(
					'top' => array(
						self::heading( __( 'Your account is ready', 'smarto-email' ) ),
						self::text( __( 'Your account on {{site_name}} is active.', 'smarto-email' ) ),
						self::text( __( 'Username: <strong>{{username}}</strong><br>Password: {{password}}', 'smarto-email' ) ),
						self::button( __( 'Log in', 'smarto-email' ), '{{login_url}}' ),
					),
				);

			case 'ms_welcome_site':
				return array(
					'top' => array(
						self::heading( __( 'Your site is ready', 'smarto-email' ) ),
						self::text( __( 'Your new site <strong>{{new_site_title}}</strong> is set up at <a href="{{new_site_url}}">{{new_site_url}}</a>.', 'smarto-email' ) ),
						self::text( __( 'Username: <strong>{{username}}</strong><br>Password: {{password}}', 'smarto-email' ) ),
						self::button( __( 'Log in', 'smarto-email' ), '{{login_url}}' ),
					),
				);

			case 'ms_invite_user':
				return array(
					'top' => array(
						self::heading( __( 'You are invited', 'smarto-email' ) ),
						self::text( __( 'You are invited to join <strong>{{site_name}}</strong> as: <strong>{{role_name}}</strong>.', 'smarto-email' ) ),
						self::button( __( 'Accept the invitation', 'smarto-email' ), '{{accept_url}}' ),
						self::note( __( 'You log in with the account you already have. If you do not want to join, ignore this email. The invitation ends after a few days.', 'smarto-email' ) ),
					),
				);

			case 'ms_admin_new_site':
				return array(
					'top' => array(
						self::heading( __( 'A new site was activated', 'smarto-email' ) ),
						self::text( __( 'Site: <strong>{{new_site_title}}</strong><br>Address: <a href="{{new_site_url}}">{{new_site_url}}</a><br>IP address: {{remote_ip}}', 'smarto-email' ) ),
						self::button( __( 'See the site', 'smarto-email' ), '{{manage_url}}' ),
						self::note( __( 'You can turn these notices off in the <a href="{{settings_url}}">network settings</a>.', 'smarto-email' ) ),
					),
				);

			case 'ms_admin_new_user':
				return array(
					'top' => array(
						self::heading( __( 'A new user was activated', 'smarto-email' ) ),
						self::text( __( 'Username: <strong>{{username}}</strong><br>Email: {{account_email}}<br>IP address: {{remote_ip}}', 'smarto-email' ) ),
						self::button( __( 'See the user', 'smarto-email' ), '{{manage_url}}' ),
						self::note( __( 'You can turn these notices off in the <a href="{{settings_url}}">network settings</a>.', 'smarto-email' ) ),
					),
				);

			case 'ms_admin_site_created':
				return array(
					'top' => array(
						self::heading( __( 'A site was added to the network', 'smarto-email' ) ),
						self::text( __( 'Site: <strong>{{new_site_title}}</strong><br>Address: <a href="{{new_site_url}}">{{new_site_url}}</a><br>Admin of the site: {{username}}', 'smarto-email' ) ),
						self::button( __( 'See the site', 'smarto-email' ), '{{manage_url}}' ),
					),
				);
		}

		return array(
			'top' => array(
				self::heading(
					'{{email_subject}}',
					array(
						'level' => 'h2',
						'size'  => 22,
					)
				),
				self::text( '{{email_content}}', array( 'padding_bottom' => 0 ) ),
			),
		);
	}

	/**
	 * The logo, or the company name when there is no logo.
	 *
	 * @return array
	 */
	private static function brand() {
		$kit = Kit::all();
		if ( '' !== $kit['logo_url'] ) {
			return self::block(
				'image',
				array(
					'url'            => $kit['logo_url'],
					'alt'            => '' !== $kit['logo_alt'] ? $kit['logo_alt'] : '{{company_name}}',
					'width'          => $kit['logo_width'],
					'align'          => 'left',
					'link'           => '{{site_url}}',
					'padding_bottom' => 20,
				)
			);
		}
		return self::text(
			'<strong>{{company_name}}</strong>',
			array(
				'size'           => 18,
				'padding_bottom' => 20,
			)
		);
	}

	/**
	 * The footer blocks.
	 *
	 * @return array
	 */
	private static function footer() {
		$kit    = Kit::all();
		$blocks = array(
			self::text(
				/* translators: the tags are replaced when the email is sent; keep them as they are. */
				__( 'This email was sent by <a href="{{site_url}}">{{company_name}}</a>.', 'smarto-email' ),
				array(
					'size'           => 12,
					'padding_bottom' => '' !== $kit['address'] ? 6 : 0,
				)
			),
		);
		if ( '' !== $kit['address'] ) {
			$blocks[] = self::text(
				'{{company_address}}',
				array(
					'size'           => 12,
					'padding_bottom' => 0,
				)
			);
		}
		return $blocks;
	}

	/**
	 * A one column row.
	 *
	 * @param array $blocks Blocks.
	 * @param array $args   Row values that differ from the defaults.
	 * @return array
	 */
	private static function row( array $blocks, array $args = array() ) {
		return array_merge(
			Schema::row(),
			array( 'padding_x' => 40 ),
			$args,
			array(
				'columns' => array(
					array(
						'width'  => 100,
						'blocks' => $blocks,
					),
				),
			)
		);
	}

	/**
	 * A block.
	 *
	 * @param string $type  Block type.
	 * @param array  $attrs Attributes that differ from the defaults.
	 * @return array
	 */
	public static function block( $type, array $attrs = array() ) {
		return array(
			'type'  => $type,
			'attrs' => $attrs,
		);
	}

	/**
	 * A heading block.
	 *
	 * @param string $text  Heading.
	 * @param array  $attrs Other attributes.
	 * @return array
	 */
	public static function heading( $text, array $attrs = array() ) {
		return self::block(
			'heading',
			array_merge(
				array(
					'text' => $text,
					'size' => 26,
				),
				$attrs
			)
		);
	}

	/**
	 * A text block.
	 *
	 * @param string $html  Text.
	 * @param array  $attrs Other attributes.
	 * @return array
	 */
	public static function text( $html, array $attrs = array() ) {
		return self::block( 'text', array_merge( array( 'html' => $html ), $attrs ) );
	}

	/**
	 * A small text block for the fine print.
	 *
	 * @param string $html Text.
	 * @return array
	 */
	public static function note( $html ) {
		return self::text(
			$html,
			array(
				'size'           => 13,
				'padding_top'    => 8,
				'padding_bottom' => 0,
			)
		);
	}

	/**
	 * A button block.
	 *
	 * @param string $label Label.
	 * @param string $url   Link or merge tag.
	 * @param array  $attrs Other attributes.
	 * @return array
	 */
	public static function button( $label, $url, array $attrs = array() ) {
		return self::block(
			'button',
			array_merge(
				array(
					'label' => $label,
					'url'   => $url,
				),
				$attrs
			)
		);
	}
}
