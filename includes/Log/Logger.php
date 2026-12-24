<?php
/**
 * Writes every email of the site to the log.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Log;

use WP_Error;
use WPSmarto\Email\Core\Settings;
use WPSmarto\Email\Tracking\Totals;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Follows an email through wp_mail(): what was handed over, how the mailer was set up, and the result.
 * Emails can be sent while another one is on its way (an alert about a failure), so the open ones are stacked.
 */
class Logger {

	/**
	 * Emails that entered wp_mail() and have no result yet.
	 *
	 * @var array
	 */
	private static $open = array();

	/**
	 * Where the next email comes from, set by the feature that sends it.
	 *
	 * @var array
	 */
	private static $next = array(
		'source'      => '',
		'resent_from' => 0,
		'email_id'    => 0,
	);

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_filter( 'wp_mail', array( __CLASS__, 'start' ), PHP_INT_MAX );
		add_filter( 'pre_wp_mail', array( __CLASS__, 'short_circuit' ), PHP_INT_MAX );
		add_action( 'phpmailer_init', array( __CLASS__, 'inspect' ), PHP_INT_MAX );
		add_action( 'wp_mail_succeeded', array( __CLASS__, 'succeeded' ) );
		add_action( 'wp_mail_failed', array( __CLASS__, 'failed' ) );
	}

	/**
	 * Names the source of the next email: site_email, wrapped, test, resend, alert, campaign or confirm.
	 *
	 * @param string $source      Source key.
	 * @param int    $resent_from Log entry this email repeats, or 0.
	 */
	public static function tag( $source, $resent_from = 0 ) {
		self::$next = array(
			'source'      => sanitize_key( $source ),
			'resent_from' => absint( $resent_from ),
			'email_id'    => 0,
		);
	}

	/**
	 * Names the email design the next email is made from. Call it after tag().
	 *
	 * @param int $email_id Email design, or 0.
	 */
	public static function design( $email_id ) {
		self::$next['email_id'] = absint( $email_id );
	}

	/**
	 * The email that is on its way right now.
	 *
	 * @return array|null
	 */
	public static function current() {
		return self::$open ? self::$open[ count( self::$open ) - 1 ] : null;
	}

	/**
	 * Notes the tracking token of the email that is on its way.
	 *
	 * @param string $token Token.
	 */
	public static function attach_token( $token ) {
		if ( self::$open ) {
			self::$open[ count( self::$open ) - 1 ]['token'] = (string) $token;
		}
	}

	/**
	 * Names the source of the next email unless a feature already named it.
	 *
	 * @param string $source Source key.
	 */
	public static function suggest( $source ) {
		if ( '' === self::$next['source'] ) {
			self::$next['source'] = sanitize_key( $source );
		}
	}

	/**
	 * Notes an email as it enters wp_mail(), after every other plugin changed it.
	 *
	 * @param array $args Arguments of wp_mail().
	 * @return array
	 */
	public static function start( $args ) {
		$mail         = is_array( $args ) ? $args : array();
		self::$open[] = array(
			'to'          => isset( $mail['to'] ) ? $mail['to'] : '',
			'subject'     => isset( $mail['subject'] ) ? (string) $mail['subject'] : '',
			'message'     => isset( $mail['message'] ) && is_string( $mail['message'] ) ? $mail['message'] : '',
			'headers'     => isset( $mail['headers'] ) ? $mail['headers'] : '',
			'attachments' => isset( $mail['attachments'] ) ? $mail['attachments'] : array(),
			'source'      => self::$next['source'],
			'resent_from' => self::$next['resent_from'],
			'email_id'    => self::$next['email_id'],
			'token'       => '',
			'from'        => '',
			'text'        => '',
			'is_html'     => null,
		);
		self::tag( '' );
		return $args;
	}

	/**
	 * Logs an email that another plugin sent itself instead of wp_mail().
	 *
	 * @param null|bool $result Null when wp_mail() goes on, otherwise the result of the other plugin.
	 * @return null|bool
	 */
	public static function short_circuit( $result ) {
		if ( null !== $result && self::$open ) {
			self::write( array_pop( self::$open ), $result ? 'sent' : 'failed' );
		}
		return $result;
	}

	/**
	 * Reads the sender and the parts from the mailer, right before it sends.
	 *
	 * @param object $phpmailer The mailer.
	 */
	public static function inspect( $phpmailer ) {
		$last = count( self::$open ) - 1;
		if ( $last < 0 || ! is_object( $phpmailer ) ) {
			return;
		}
		// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- properties of the bundled mailer.
		$name    = isset( $phpmailer->FromName ) ? trim( (string) $phpmailer->FromName ) : '';
		$address = isset( $phpmailer->From ) ? (string) $phpmailer->From : '';

		self::$open[ $last ]['from']    = '' !== $name ? $name . ' <' . $address . '>' : $address;
		self::$open[ $last ]['text']    = isset( $phpmailer->AltBody ) ? (string) $phpmailer->AltBody : '';
		self::$open[ $last ]['is_html'] = isset( $phpmailer->ContentType ) && 0 === stripos( (string) $phpmailer->ContentType, 'text/html' );
		// phpcs:enable
	}

	/**
	 * The email went out.
	 *
	 * @param array $mail_data What wp_mail() sent.
	 */
	public static function succeeded( $mail_data ) {
		self::write( self::close( $mail_data ), 'sent' );
	}

	/**
	 * The email was not sent.
	 *
	 * @param WP_Error $error Mail error.
	 */
	public static function failed( $error ) {
		$is_error = $error instanceof WP_Error;
		self::write( self::close( $is_error ? $error->get_error_data() : array() ), 'failed', $is_error ? $error->get_error_message() : '' );
	}

	/**
	 * Takes the email that just finished off the stack.
	 *
	 * @param mixed $mail_data What wp_mail() reports, used when the email was not seen entering.
	 * @return array
	 */
	private static function close( $mail_data ) {
		if ( self::$open ) {
			return array_pop( self::$open );
		}
		$mail = is_array( $mail_data ) ? $mail_data : array();
		return array(
			'to'          => isset( $mail['to'] ) ? $mail['to'] : '',
			'subject'     => isset( $mail['subject'] ) ? (string) $mail['subject'] : '',
			'message'     => isset( $mail['message'] ) && is_string( $mail['message'] ) ? $mail['message'] : '',
			'headers'     => isset( $mail['headers'] ) ? $mail['headers'] : '',
			'attachments' => isset( $mail['attachments'] ) ? $mail['attachments'] : array(),
			'source'      => '',
			'resent_from' => 0,
			'email_id'    => 0,
			'token'       => '',
			'from'        => '',
			'text'        => '',
			'is_html'     => null,
		);
	}

	/**
	 * Saves the entry.
	 *
	 * @param array  $mail   The email.
	 * @param string $status sent or failed.
	 * @param string $error  Why it failed.
	 */
	private static function write( array $mail, $status, $error = '' ) {
		$headers = self::lines( $mail['headers'] );
		$is_html = $mail['is_html'];
		if ( null === $is_html ) {
			$is_html = (bool) preg_grep( '#^content-type:\s*text/html#i', $headers );
		}
		$keep  = (bool) Settings::get( 'log_content' );
		$files = self::lines( $mail['attachments'] );

		Repository::insert(
			array(
				'status'       => $status,
				'recipients'   => implode( ', ', self::lines( $mail['to'], ',' ) ),
				'subject'      => $mail['subject'],
				'from_address' => $mail['from'],
				'headers'      => implode( "\n", $headers ),
				'body'         => $keep ? $mail['message'] : '',
				'alt_body'     => $keep ? $mail['text'] : '',
				'is_html'      => $is_html ? 1 : 0,
				'source'       => $mail['source'],
				'error'        => wp_strip_all_tags( (string) $error ),
				'attachments'  => implode( "\n", array_map( 'wp_basename', $files ) ),
				'attachment_paths' => $keep ? implode( "\n", $files ) : '',
				'resent_from'  => $mail['resent_from'],
				'email_id'     => $mail['email_id'],
				'token'        => 'sent' === $status ? $mail['token'] : '',
			)
		);

		if ( 'sent' === $status && $mail['email_id'] && 'test' !== $mail['source'] ) {
			Totals::count_sent( $mail['email_id'], '' !== $mail['token'] );
		}
	}

	/**
	 * A list of trimmed, non empty strings from what wp_mail() accepts as a list.
	 *
	 * @param string|array $value     List or separated string.
	 * @param string       $separator Separator of the string form.
	 * @return array
	 */
	private static function lines( $value, $separator = "\n" ) {
		$items = is_array( $value ) ? $value : explode( $separator, str_replace( "\r\n", "\n", (string) $value ) );
		$clean = array();
		foreach ( $items as $item ) {
			$item = is_string( $item ) ? trim( $item ) : '';
			if ( '' !== $item ) {
				$clean[] = $item;
			}
		}
		return $clean;
	}
}
