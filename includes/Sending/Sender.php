<?php
/**
 * Sends emails.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Sending;

use WP_Error;
use WPSmarto\Email\Log\Logger;
use WPSmarto\Email\MergeTags\Resolver;
use WPSmarto\Email\Renderer\Html_Renderer;
use WPSmarto\Email\Renderer\Text_Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The single way out. Everything is handed to wp_mail(), so the site's own mail setup delivers it.
 */
class Sender {

	/**
	 * Text part for the message being sent.
	 *
	 * @var string
	 */
	private static $text = '';

	/**
	 * Error of the message being sent.
	 *
	 * @var WP_Error|null
	 */
	private static $error = null;

	/**
	 * Renders a document and sends it.
	 *
	 * @param string $to       Recipient address.
	 * @param string $subject  Subject, may hold merge tags.
	 * @param array  $document Email document.
	 * @param array  $data     Data for merge tags.
	 * @param string $source   Optional. What the email log shows as the source.
	 * @param int    $email_id Optional. The saved email the document belongs to, so its results are counted.
	 * @return true|WP_Error
	 */
	public static function send_document( $to, $subject, $document, array $data = array(), $source = '', $email_id = 0 ) {
		$resolver = new Resolver( $data );
		$subject  = $resolver->resolve( $subject, Resolver::RAW );
		$args     = array(
			'subject' => $subject,
			'data'    => $data,
		);
		return self::send( $to, $subject, Html_Renderer::render( $document, $args ), Text_Renderer::render( $document, $args ), $source, array(), Options::of( $document, $email_id ) );
	}

	/**
	 * Sends an HTML email with a text part.
	 *
	 * @param string $to      Recipient address.
	 * @param string $subject Subject.
	 * @param string $html    HTML body.
	 * @param string $text    Text body.
	 * @param string $source  Optional. What the email log shows as the source.
	 * @param array  $headers Optional. Extra mail headers.
	 * @param array  $options Optional. What the design asks for, from Options::of(): sender, tracking, design.
	 * @return true|WP_Error
	 */
	public static function send( $to, $subject, $html, $text = '', $source = '', array $headers = array(), array $options = array() ) {
		if ( ! is_email( $to ) ) {
			return new WP_Error( 'smarto_email_bad_address', __( 'That email address is not valid.', 'smarto-email' ) );
		}

		self::$text  = (string) $text;
		self::$error = null;

		add_action( 'phpmailer_init', array( __CLASS__, 'add_text_part' ), 1000 );
		add_action( 'wp_mail_failed', array( __CLASS__, 'capture_error' ) );

		Logger::tag( $source );
		Options::open( $options );
		$sent = wp_mail( $to, $subject, $html, array_merge( array( 'Content-Type: text/html; charset=UTF-8' ), $headers ) );
		Options::close();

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
				: __( 'The email was not sent. Check the mail setup of this site.', 'smarto-email' )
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
