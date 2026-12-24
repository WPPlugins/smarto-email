<?php
/**
 * Sends one email to one subscriber.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Newsletter;

use WP_Error;
use WPSmarto\Email\MergeTags\Resolver;
use WPSmarto\Email\Renderer\Html_Renderer;
use WPSmarto\Email\Renderer\Text_Renderer;
use WPSmarto\Email\Sending\Options;
use WPSmarto\Email\Sending\Sender;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every email to a subscriber goes out through here, so each one carries a way to unsubscribe.
 */
class Delivery {

	/**
	 * Builds the email for one person and hands it to the mail system.
	 *
	 * @param array  $person      Subscriber: id, email, first_name, last_name, token.
	 * @param string $subject     Subject line. May hold merge tags.
	 * @param array  $document    Email document.
	 * @param string $source      What the email log shows as the source.
	 * @param array  $data        Optional. More values for the merge tags.
	 * @param int    $campaign_id Optional. The campaign the email belongs to.
	 * @param int    $email_id    Optional. The saved email the document belongs to, so its results are counted.
	 * @return true|WP_Error
	 */
	public static function send( array $person, $subject, array $document, $source, array $data = array(), $campaign_id = 0, $email_id = 0 ) {
		$leave = Subscription::unsubscribe_url( $person, $campaign_id );
		$data  = array_merge(
			array(
				'subscriber'      => $person,
				'unsubscribe_url' => $leave,
			),
			$data
		);

		$subject = ( new Resolver( $data ) )->resolve( (string) $subject, Resolver::RAW );
		$args    = array(
			'subject' => $subject,
			'data'    => $data,
		);
		$html    = Html_Renderer::render( $document, $args );
		$text    = Text_Renderer::render( $document, $args );

		// When the design has no unsubscribe link, one is added below it.
		if ( false === strpos( $html, Subscription::UNSUBSCRIBE_ARG ) ) {
			$html = self::with_footer( $html, $leave );
			/* translators: %s: address of the unsubscribe page. */
			$text = rtrim( $text ) . "\n\n" . sprintf( __( 'Unsubscribe: %s', 'smarto-email' ), $leave ) . "\n";
		}

		$headers = array(
			'List-Unsubscribe: <' . esc_url_raw( $leave ) . '>',
			'List-Unsubscribe-Post: List-Unsubscribe=One-Click',
		);
		return Sender::send( $person['email'], $subject, $html, $text, $source, $headers, Options::of( $document, $email_id ) );
	}

	/**
	 * Adds the unsubscribe line below the design.
	 *
	 * @param string $html  Email markup.
	 * @param string $leave Address of the unsubscribe page.
	 * @return string
	 */
	private static function with_footer( $html, $leave ) {
		$line = '<div style="padding:16px 24px 24px;text-align:center;font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:18px;color:#6b6f76;">'
			/* translators: %s: site name. */
			. esc_html( sprintf( __( 'You get this email because you subscribed at %s.', 'smarto-email' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) )
			. ' <a href="' . esc_url( $leave ) . '" style="color:#6b6f76;text-decoration:underline;">' . esc_html__( 'Unsubscribe', 'smarto-email' ) . '</a></div>';
		$at   = strripos( $html, '</body>' );
		return false === $at ? $html . $line : substr( $html, 0, $at ) . $line . substr( $html, $at );
	}
}
