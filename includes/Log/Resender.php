<?php
/**
 * Sends a logged email again.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Log;

use WP_Error;
use WPSmarto\Email\SiteEmails\Delivery;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Needs the stored content, so it only works for entries logged while "Keep the content" was on.
 * Attachments go along when their files are still on the server. Many are made for one email and deleted right after it.
 */
class Resender {

	/**
	 * Text part of the email being sent again.
	 *
	 * @var string
	 */
	private static $text = '';

	/**
	 * Error of the email being sent again.
	 *
	 * @var WP_Error|null
	 */
	private static $error = null;

	/**
	 * Attachments of the last email sent again: how many went along and how many were gone.
	 *
	 * @var array
	 */
	private static $files = array(
		'attached' => 0,
		'missing'  => 0,
	);

	/**
	 * What happened to the attachments of the last email sent again.
	 *
	 * @return array attached, missing.
	 */
	public static function attachments() {
		return self::$files;
	}

	/**
	 * The attachments of an entry that can still be read.
	 *
	 * @param array $entry Entry from Repository::find().
	 * @return array File paths.
	 */
	public static function files_of( array $entry ) {
		$files = array();
		foreach ( isset( $entry['files'] ) && is_array( $entry['files'] ) ? $entry['files'] : array() as $file ) {
			if ( is_string( $file ) && '' !== $file && is_file( $file ) && is_readable( $file ) ) {
				$files[] = $file;
			}
		}
		return $files;
	}

	/**
	 * Sends the entry to its original recipients.
	 *
	 * @param array $entry Entry from Repository::find().
	 * @return true|WP_Error
	 */
	public static function resend( array $entry ) {
		if ( '' === $entry['body'] ) {
			return new WP_Error( 'smarto_email_no_content', __( 'The content of this email was not kept, so it cannot be sent again.', 'smarto-email' ), array( 'status' => 400 ) );
		}
		$to = array_filter( array_map( 'trim', explode( ',', $entry['to'] ) ) );
		if ( ! $to ) {
			return new WP_Error( 'smarto_email_no_recipient', __( 'This email has no recipient.', 'smarto-email' ), array( 'status' => 400 ) );
		}

		$headers = '' === $entry['headers'] ? array() : explode( "\n", $entry['headers'] );
		if ( $entry['is_html'] ) {
			$headers = Delivery::html_headers( $headers );
		}

		self::$text  = $entry['is_html'] ? $entry['text'] : '';
		self::$error = null;
		add_action( 'phpmailer_init', array( __CLASS__, 'add_text_part' ), 1000 );
		add_action( 'wp_mail_failed', array( __CLASS__, 'capture_error' ) );

		$files       = self::files_of( $entry );
		self::$files = array(
			'attached' => count( $files ),
			'missing'  => max( 0, count( $entry['attachments'] ) - count( $files ) ),
		);

		Logger::tag( 'resend', $entry['id'] );
		$sent = wp_mail( $to, $entry['subject'], $entry['body'], $headers, $files );

		remove_action( 'phpmailer_init', array( __CLASS__, 'add_text_part' ), 1000 );
		remove_action( 'wp_mail_failed', array( __CLASS__, 'capture_error' ) );
		self::$text = '';

		if ( $sent ) {
			return true;
		}
		$reason = self::$error ? self::$error->get_error_message() : '';
		return new WP_Error(
			'smarto_email_send_failed',
			'' !== $reason
				/* translators: %s: error message from the mail system. */
				? sprintf( __( 'The email was not sent: %s', 'smarto-email' ), $reason )
				: __( 'The email was not sent. Check the mail setup of this site.', 'smarto-email' ),
			array( 'status' => 500 )
		);
	}

	/**
	 * Adds the text part to the outgoing message.
	 *
	 * @param object $phpmailer The mailer.
	 */
	public static function add_text_part( $phpmailer ) {
		if ( '' !== self::$text ) {
			// phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- property of the bundled mailer.
			$phpmailer->AltBody = self::$text;
		}
	}

	/**
	 * Keeps the error wp_mail() reports.
	 *
	 * @param WP_Error $error Mail error.
	 */
	public static function capture_error( $error ) {
		if ( $error instanceof WP_Error ) {
			self::$error = $error;
		}
	}
}
