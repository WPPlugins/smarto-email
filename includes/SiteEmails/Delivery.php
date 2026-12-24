<?php
/**
 * Gets a designed email through wp_mail() as HTML with a text part.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\SiteEmails;

use WPSmarto\Email\Log\Logger;
use WPSmarto\Email\Sending\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress hands most of its emails over as text only. The designed message is marked,
 * and when wp_mail() picks it up the mark is removed, the email is sent as HTML and the text part is added.
 */
class Delivery {

	const PATTERN = '/<!--smarto-email:([a-z0-9]+)-->/';
	const SENDER  = '/<!--smarto-sender:([a-z0-9]+)-->/';

	/**
	 * Text part, source and subject of the marked messages of this request, by mark.
	 *
	 * @var array
	 */
	private static $queue = array();

	/**
	 * What the designs of this request ask for (sender, tracking, design), by key.
	 *
	 * @var array
	 */
	private static $options = array();

	/**
	 * Text part of the email being sent.
	 *
	 * @var string
	 */
	private static $text = '';

	/**
	 * Whether the hooks are added.
	 *
	 * @var bool
	 */
	private static $booted = false;

	/**
	 * Whether the email being sent is one of ours.
	 *
	 * @var bool
	 */
	private static $designed = false;

	/**
	 * Hooks.
	 */
	public static function boot() {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;
		add_filter( 'wp_mail', array( __CLASS__, 'deliver' ), 1 );
		add_filter( 'wp_mail_content_type', array( __CLASS__, 'content_type' ), 1000 );
		add_action( 'phpmailer_init', array( __CLASS__, 'add_text_part' ), 1000 );
	}

	/**
	 * Keeps a designed email HTML when another plugin sets the content type of its emails through a filter.
	 *
	 * @param string $type Content type.
	 * @return string
	 */
	public static function content_type( $type ) {
		return self::$designed ? 'text/html' : $type;
	}

	/**
	 * Marks a designed message so it is sent as HTML.
	 *
	 * @param string $html   HTML body.
	 * @param string $text   Text body.
	 * @param string $source  Optional. What the email log shows as the source.
	 * @param string $subject Optional. Subject to send the email with, for emails whose subject cannot be changed another way.
	 * @return string The marked HTML.
	 */
	public static function mark( $html, $text, $source = 'site_email', $subject = '' ) {
		self::boot();
		$mark                 = strtolower( wp_generate_password( 12, false ) );
		self::$queue[ $mark ] = array( (string) $text, (string) $source, trim( (string) $subject ) );
		return '<!--smarto-email:' . $mark . '-->' . $html;
	}

	/**
	 * Notes what a design asks for in its HTML, so it is used when that email passes through wp_mail().
	 *
	 * @param string $html    HTML body.
	 * @param array  $options From Options::of(): sender, tracking, design.
	 * @return string
	 */
	public static function with_options( $html, array $options ) {
		if ( ! $options ) {
			return $html;
		}
		self::boot();
		$key                   = strtolower( wp_generate_password( 12, false ) );
		self::$options[ $key ] = $options;
		return '<!--smarto-sender:' . $key . '-->' . $html;
	}

	/**
	 * Sets the text part of the email being sent.
	 *
	 * @param string $text Text body.
	 */
	public static function set_text( $text ) {
		self::$text = (string) $text;
	}

	/**
	 * Turns a marked message into an HTML email.
	 *
	 * @param array $args Arguments of wp_mail().
	 * @return array
	 */
	public static function deliver( $args ) {
		self::$text     = '';
		self::$designed = false;
		Options::design( array() );
		$design = 0;
		if ( ! is_array( $args ) || ! isset( $args['message'] ) || ! is_string( $args['message'] ) ) {
			return $args;
		}
		if ( preg_match( self::SENDER, $args['message'], $from ) ) {
			$args['message'] = str_replace( $from[0], '', $args['message'] );
			$options         = isset( self::$options[ $from[1] ] ) ? self::$options[ $from[1] ] : array();
			$design          = isset( $options['email_id'] ) ? (int) $options['email_id'] : 0;
			Options::design( $options );
		}
		if ( ! preg_match( self::PATTERN, $args['message'], $match ) || ! isset( self::$queue[ $match[1] ] ) ) {
			if ( $design ) {
				Logger::design( $design );
			}
			return $args;
		}

		$args['message'] = str_replace( $match[0], '', $args['message'] );
		$args['headers'] = self::html_headers( isset( $args['headers'] ) ? $args['headers'] : array() );
		if ( '' !== self::$queue[ $match[1] ][2] ) {
			$args['subject'] = self::$queue[ $match[1] ][2];
		}
		self::$text      = self::$queue[ $match[1] ][0];
		self::$designed  = true;
		Logger::tag( self::$queue[ $match[1] ][1] );
		Logger::design( $design );
		return $args;
	}

	/**
	 * The headers of an email with its content type set to HTML.
	 *
	 * @param string|array $headers Headers as given to wp_mail().
	 * @return array
	 */
	public static function html_headers( $headers ) {
		$lines = is_array( $headers ) ? $headers : explode( "\n", str_replace( "\r\n", "\n", (string) $headers ) );
		$clean = array();
		foreach ( $lines as $line ) {
			$line = is_string( $line ) ? trim( $line ) : '';
			if ( '' !== $line && 0 !== stripos( $line, 'content-type:' ) ) {
				$clean[] = $line;
			}
		}
		$clean[] = 'Content-Type: text/html; charset=UTF-8';
		return $clean;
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
		self::$text = '';
	}
}
