<?php
/**
 * Puts one design around every other plain text email.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\SiteEmails;

use WPSmarto\Email\Log\Logger;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs late on wp_mail, so emails that another feature already turned into HTML are left alone.
 */
class Wrapper {

	/**
	 * Hooks.
	 */
	public static function boot() {
		Delivery::boot();
		add_filter( 'wp_mail', array( __CLASS__, 'wrap' ), 1000 );
	}

	/**
	 * Wraps a plain text email.
	 *
	 * @param array $args Arguments of wp_mail().
	 * @return array
	 */
	public static function wrap( $args ) {
		if ( ! is_array( $args ) || ! isset( $args['message'] ) || ! is_string( $args['message'] ) || '' === trim( $args['message'] ) ) {
			return $args;
		}
		$headers = isset( $args['headers'] ) ? $args['headers'] : array();
		if ( ! self::is_plain( $args['message'], $headers ) ) {
			return $args;
		}

		$composed = Composer::compose(
			Types::OTHER,
			array(
				'email_subject' => isset( $args['subject'] ) ? (string) $args['subject'] : '',
				'email_content' => $args['message'],
			)
		);
		if ( ! $composed ) {
			return $args;
		}

		Logger::suggest( 'wrapped' );
		Delivery::set_text( $args['message'] );
		$args['message'] = $composed['html'];
		$args['headers'] = Delivery::html_headers( $headers );
		if ( '' !== trim( $composed['subject'] ) ) {
			$args['subject'] = $composed['subject'];
		}
		return $args;
	}

	/**
	 * Whether an email is plain text.
	 *
	 * @param string       $message Body.
	 * @param string|array $headers Headers as given to wp_mail().
	 * @return bool
	 */
	private static function is_plain( $message, $headers ) {
		$lines = is_array( $headers ) ? $headers : explode( "\n", (string) $headers );
		foreach ( $lines as $line ) {
			if ( is_string( $line ) && 0 === stripos( trim( $line ), 'content-type:' ) && false === stripos( $line, 'text/plain' ) ) {
				return false;
			}
		}

		/** This filter is documented in wp-includes/pluggable.php */
		if ( 'text/plain' !== apply_filters( 'wp_mail_content_type', 'text/plain' ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- reading the core filter to see how the email will be sent.
			return false;
		}

		return ! preg_match( '#<(?:!doctype|html|body|table|div|p|br|a|span|h[1-6])\b#i', $message );
	}
}
