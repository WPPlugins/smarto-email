<?php
/**
 * The email that asks a new subscriber to confirm.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WPSmarto\Email\Core\Settings;
use WPSmarto\Email\Emails\Post_Type;
use WPSmarto\Email\Emails\Repository as Emails;
use WPSmarto\Email\SiteEmails\Designs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The site owner can design this email in the builder. A design without the confirmation link would lock
 * every new subscriber out, so the built-in email is sent in its place until the link is there.
 */
class Confirmation {

	const TAG  = 'confirm_url';
	const META = '_smarto_email_confirmation';

	/**
	 * What to send to someone who has to confirm.
	 *
	 * @return array subject, document and email_id (0 for the built-in email).
	 */
	public static function message() {
		$id = self::own();
		if ( $id ) {
			$subject = trim( (string) get_post_meta( $id, Post_Type::META_SUBJECT, true ) );
			return array(
				'subject'  => '' !== $subject ? $subject : self::subject(),
				'document' => Emails::document( $id ),
				'email_id' => $id,
			);
		}
		return array(
			'subject'  => self::subject(),
			'document' => self::design(),
			'email_id' => 0,
		);
	}

	/**
	 * The id of the email the site owner designed, when it can be used.
	 *
	 * @return int 0 when the built-in email is sent.
	 */
	public static function own() {
		$id = (int) Settings::get( 'confirm_email_id' );
		return $id && self::ready( $id ) ? $id : 0;
	}

	/**
	 * Whether an email exists and carries the confirmation link.
	 *
	 * @param int $id Email id.
	 * @return bool
	 */
	public static function ready( $id ) {
		$post = Emails::find( $id );
		if ( ! $post || 'publish' !== $post->post_status ) {
			return false;
		}
		return false !== strpos( (string) get_post_meta( $post->ID, Post_Type::META_DOCUMENT, true ), self::TAG );
	}

	/**
	 * Gives the site owner an email to design and chooses it. An email made here before is used again.
	 *
	 * @return int|\WP_Error Email id.
	 */
	public static function start() {
		$found = get_posts(
			array(
				'post_type'      => Post_Type::NAME,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one small lookup when the site owner presses the button.
				'orderby'        => 'ID',
				'order'          => 'DESC',
			)
		);
		$id    = $found ? (int) $found[0] : 0;
		if ( ! $id ) {
			$id = Emails::create( __( 'Subscription confirmation', 'smarto-email' ), self::subject(), self::design() );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			update_post_meta( $id, self::META, 1 );
		}
		Settings::update( array( 'confirm_email_id' => $id ) );
		return (int) $id;
	}

	/**
	 * What the settings screen shows about this email.
	 *
	 * @return array email_id, title, ready, and the addresses of the pages to look at.
	 */
	public static function state() {
		$id   = (int) Settings::get( 'confirm_email_id' );
		$post = $id ? Emails::find( $id ) : null;
		return array(
			'email_id' => $post ? $id : 0,
			'title'    => $post ? $post->post_title : '',
			'ready'    => $post ? self::ready( $id ) : false,
			'pages'    => array(
				'confirm'     => add_query_arg( Subscription::CONFIRM_ARG, 'preview', home_url( '/' ) ),
				'unsubscribe' => add_query_arg( Subscription::UNSUBSCRIBE_ARG, 'preview', home_url( '/' ) ),
			),
		);
	}

	/**
	 * The built-in subject line.
	 *
	 * @return string
	 */
	private static function subject() {
		/* translators: {{site_name}} is replaced when the email is sent; keep it as it is. */
		return __( 'Confirm your subscription to {{site_name}}', 'smarto-email' );
	}

	/**
	 * The built-in design. The button leads to the tag, so the same design is the start in the builder.
	 *
	 * @return array Email document.
	 */
	private static function design() {
		return Designs::notice(
			__( 'Confirm your subscription', 'smarto-email' ),
			array(
				/* translators: {{site_name}} is replaced when the email is sent; keep it as it is. */
				esc_html__( 'You asked to get emails from {{site_name}}. Confirm that this is your address and you are on the list.', 'smarto-email' ),
			),
			__( 'Confirm subscription', 'smarto-email' ),
			'{{' . self::TAG . '}}',
			esc_html__( 'If this was not you, ignore this email. You will not get anything else from us.', 'smarto-email' )
		);
	}
}
