<?php
/**
 * Tells the site owner when an email was not sent.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Log;

use WP_Error;
use WPSmarto\Email\Admin\Menu;
use WPSmarto\Email\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One plain alert an hour at most. It travels through the same mail setup as every other email of the site.
 */
class Alerts {

	const THROTTLE = 'smarto_email_failure_alert';

	/**
	 * True while the alert itself is being sent, so its own failure does not start another one.
	 *
	 * @var bool
	 */
	private static $sending = false;

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'wp_mail_failed', array( __CLASS__, 'notify' ), 20 );
	}

	/**
	 * Sends the alert.
	 *
	 * @param WP_Error $error Mail error.
	 */
	public static function notify( $error ) {
		if ( self::$sending || ! Settings::get( 'failure_alert' ) || get_transient( self::THROTTLE ) ) {
			return;
		}
		$to = (string) Settings::get( 'failure_alert_to' );
		if ( '' === $to ) {
			$to = (string) get_option( 'admin_email' );
		}
		if ( ! is_email( $to ) ) {
			return;
		}
		set_transient( self::THROTTLE, 1, HOUR_IN_SECONDS );

		$data       = $error instanceof WP_Error ? $error->get_error_data() : array();
		$recipients = is_array( $data ) && isset( $data['to'] ) ? implode( ', ', (array) $data['to'] ) : '';
		$subject    = is_array( $data ) && isset( $data['subject'] ) ? (string) $data['subject'] : '';
		$site       = wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES );

		$lines = array(
			/* translators: %s: site name. */
			sprintf( __( 'An email from %s was not sent.', 'smarto-email' ), $site ),
			'',
			/* translators: %s: recipient addresses. */
			sprintf( __( 'To: %s', 'smarto-email' ), $recipients ),
			/* translators: %s: subject line. */
			sprintf( __( 'Subject: %s', 'smarto-email' ), $subject ),
			/* translators: %s: error message. */
			sprintf( __( 'Reason: %s', 'smarto-email' ), $error instanceof WP_Error ? wp_strip_all_tags( $error->get_error_message() ) : '' ),
			'',
			/* translators: %s: address of the email log. */
			sprintf( __( 'See the email log: %s', 'smarto-email' ), admin_url( 'admin.php?page=' . Menu::SLUG . '-log' ) ),
			'',
			__( 'You get this alert once an hour at most, also when more emails fail.', 'smarto-email' ),
		);

		self::$sending = true;
		Logger::tag( 'alert' );
		/* translators: %s: site name. */
		wp_mail( $to, sprintf( __( '[%s] An email was not sent', 'smarto-email' ), $site ), implode( "\n", $lines ) );
		self::$sending = false;
	}
}
