<?php
/**
 * Answers the open image and the tracked links of sent emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Tracking;

use WPSmarto\Email\Log\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Always on, also when tracking is switched off, so links in emails that were already sent keep working.
 * Nothing about the visitor is stored: only a count and the time.
 */
class Endpoint {

	const IMAGE = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'handle' ), 0 );
	}

	/**
	 * Handles a request that carries one of the two tracking arguments.
	 */
	public static function handle() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public links inside sent emails, there is no session to verify.
		if ( isset( $_GET[ Tracker::CLICK_ARG ] ) ) {
			self::click( sanitize_text_field( wp_unslash( $_GET[ Tracker::CLICK_ARG ] ) ) );
		}
		if ( isset( $_GET[ Tracker::OPEN_ARG ] ) ) {
			self::open( sanitize_text_field( wp_unslash( $_GET[ Tracker::OPEN_ARG ] ) ) );
		}
		// phpcs:enable
	}

	/**
	 * Counts a click and sends the visitor on.
	 *
	 * @param string $value Token and link id, joined by a dash.
	 */
	private static function click( $value ) {
		$url = '';
		if ( preg_match( '/^([a-f0-9]{32})-(\d{1,20})$/', $value, $match ) ) {
			$url = Links::click( $match[1], (int) $match[2] );
			if ( '' !== $url ) {
				Repository::count_click( $match[1] );

				/**
				 * Fires when a tracked link of an email was clicked.
				 *
				 * @param string $token Token of the email.
				 * @param string $url   Address the link leads to.
				 */
				do_action( 'smarto_email_link_clicked', $match[1], $url );
			}
		}

		nocache_headers();
		if ( '' === $url ) {
			wp_safe_redirect( home_url( '/' ), 302, 'Smarto Email' );
			exit;
		}
		// phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the address was read from an email this site sent, never from the request.
		wp_redirect( $url, 302, 'Smarto Email' );
		exit;
	}

	/**
	 * Counts an open and answers with a transparent image.
	 *
	 * @param string $token Token of the email.
	 */
	private static function open( $token ) {
		if ( preg_match( '/^[a-f0-9]{32}$/', $token ) ) {
			Repository::count_open( $token );

			/**
			 * Fires when a tracked email was opened.
			 *
			 * @param string $token Token of the email.
			 */
			do_action( 'smarto_email_email_opened', $token );
		}

		nocache_headers();
		header( 'Content-Type: image/gif' );
		header( 'X-Robots-Tag: noindex' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- a fixed one pixel image.
		echo base64_decode( self::IMAGE );
		exit;
	}
}
