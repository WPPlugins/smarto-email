<?php
/**
 * Adds open and click tracking to outgoing emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Tracking;

use WPSmarto\Email\Core\Settings;
use WPSmarto\Email\Log\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Works on the message inside the mailer, after the log noted the email, so the log keeps the email as it was written.
 * Only HTML emails that the log follows are tracked. Tests and alerts are left alone, and so are
 * emails whose design has tracking switched off and emails to people who asked not to be tracked.
 */
class Tracker {

	const OPEN_ARG  = 'smarto_email_open';
	const CLICK_ARG = 'smarto_email_click';

	const UNTRACKED_SOURCES = array( 'test', 'alert', 'confirm' );

	/**
	 * Token of the email that was tracked last.
	 *
	 * @var string
	 */
	private static $last = '';

	/**
	 * Whether the email our own code is sending right now asked not to be tracked.
	 *
	 * @var bool
	 */
	private static $held = false;

	/**
	 * Whether the designed WordPress email that is passing through wp_mail() asked not to be tracked.
	 *
	 * @var bool
	 */
	private static $held_design = false;

	/**
	 * Leaves the emails sent from now on untracked, until it is called with false.
	 *
	 * @param bool $held Whether to leave them alone.
	 */
	public static function hold( $held ) {
		self::$held = (bool) $held;
	}

	/**
	 * Leaves the designed WordPress email that is on its way untracked. Reset for every email.
	 *
	 * @param bool $held Whether to leave it alone.
	 */
	public static function hold_design( $held ) {
		self::$held_design = (bool) $held;
	}

	/**
	 * Token of the email that was tracked last, or '' when the last email was not tracked.
	 *
	 * @return string
	 */
	public static function last_token() {
		return self::$last;
	}

	/**
	 * Forgets the last token. Called before an email whose token is read afterwards.
	 */
	public static function forget() {
		self::$last = '';
	}

	/**
	 * Parts of a link that carry a secret or sign someone in. Such links are never tracked or stored.
	 */
	const PRIVATE_ARGS = array( 'key', 'token', 'nonce', '_wpnonce', 'code', 'hash', 'sig', 'signature', 'password', 'pwd', 'secret', 'auth', 'login' );

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'phpmailer_init', array( __CLASS__, 'apply' ), PHP_INT_MAX - 10 );
	}

	/**
	 * Rewrites the links and adds the open image.
	 *
	 * @param object $phpmailer The mailer.
	 */
	public static function apply( $phpmailer ) {
		$opens  = (bool) Settings::get( 'track_opens' );
		$clicks = (bool) Settings::get( 'track_clicks' );
		$mail   = Logger::current();
		if ( ( ! $opens && ! $clicks ) || null === $mail || self::$held || self::$held_design || in_array( $mail['source'], self::UNTRACKED_SOURCES, true ) ) {
			return;
		}
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- properties of the bundled mailer.
		if ( ! is_object( $phpmailer ) || ! isset( $phpmailer->Body, $phpmailer->ContentType ) || 0 !== stripos( (string) $phpmailer->ContentType, 'text/html' ) ) {
			return;
		}
		$html = (string) $phpmailer->Body;
		if ( '' === trim( $html ) || Optout::any( $mail['to'] ) ) {
			return;
		}

		$token = bin2hex( random_bytes( 16 ) );
		if ( $clicks ) {
			$html = self::track_links( $html, $token );
		}
		if ( $opens ) {
			$html = self::add_open_image( $html, $token );
		}

		$phpmailer->Body = $html;
		// phpcs:enable
		Logger::attach_token( $token );
		self::$last = $token;
	}

	/**
	 * Points the links of the email at this site.
	 *
	 * @param string $html  Email markup.
	 * @param string $token Token of the email.
	 * @return string
	 */
	private static function track_links( $html, $token ) {
		$result = preg_replace_callback(
			'/(<a\b[^>]*?\shref\s*=\s*)(["\'])(.*?)\2/is',
			function ( $match ) use ( $token ) {
				$url = trim( wp_specialchars_decode( $match[3], ENT_QUOTES ) );
				if ( ! self::can_track( $url ) ) {
					return $match[0];
				}
				$id = Links::add( $token, $url );
				if ( ! $id ) {
					return $match[0];
				}
				return $match[1] . '"' . esc_url( add_query_arg( self::CLICK_ARG, $token . '-' . $id, home_url( '/' ) ) ) . '"';
			},
			$html
		);
		return is_string( $result ) ? $result : $html;
	}

	/**
	 * Adds the image that counts an open.
	 *
	 * @param string $html  Email markup.
	 * @param string $token Token of the email.
	 * @return string
	 */
	private static function add_open_image( $html, $token ) {
		$image = '<img src="' . esc_url( add_query_arg( self::OPEN_ARG, $token, home_url( '/' ) ) ) . '" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0;">';
		$at    = strripos( $html, '</body>' );
		return false === $at ? $html . $image : substr( $html, 0, $at ) . $image . substr( $html, $at );
	}

	/**
	 * Whether a link may be tracked.
	 *
	 * @param string $url Address of the link.
	 * @return bool
	 */
	private static function can_track( $url ) {
		$track = (bool) preg_match( '#^https?://#i', $url ) && strlen( $url ) <= 2000;
		if ( $track ) {
			$query = (string) wp_parse_url( $url, PHP_URL_QUERY );
			$args  = array();
			wp_parse_str( $query, $args );
			$names = array_map( 'strtolower', array_map( 'strval', array_keys( $args ) ) );
			if ( array_intersect( $names, self::PRIVATE_ARGS ) || preg_grep( '/^smarto_email_/', $names ) || false !== stripos( $url, 'wp-login.php' ) || 0 === stripos( $url, (string) strtok( wp_login_url(), '?' ) ) ) {
				$track = false;
			}
		}

		/**
		 * Filters whether a link in an email is tracked.
		 *
		 * @param bool   $track Whether the link is tracked.
		 * @param string $url   Address of the link.
		 */
		return (bool) apply_filters( 'smarto_email_track_link', $track, $url );
	}
}
