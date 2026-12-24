<?php
/**
 * Sender name, sender address and reply address.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Sending;

use WPSmarto\Email\Core\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Applies the sender settings to every email of the site. With nothing set, nothing changes.
 * Unless "force" is on, only the WordPress default sender is replaced, so a sender another plugin chose stays.
 */
class Identity {

	/**
	 * Sender of the email our own code is sending right now.
	 *
	 * @var array
	 */
	private static $explicit = array();

	/**
	 * Sender of the designed WordPress email that is passing through wp_mail().
	 *
	 * @var array
	 */
	private static $designed = array();

	/**
	 * The sender an email design asks for: name, email and reply_to, only the ones that are set.
	 *
	 * @param mixed $document Email document.
	 * @return array
	 */
	public static function of( $document ) {
		$sender = is_array( $document ) && isset( $document['settings']['sender'] ) && is_array( $document['settings']['sender'] ) ? $document['settings']['sender'] : array();
		return self::clean( $sender );
	}

	/**
	 * Sets the sender for the emails sent from now on. An empty array goes back to the sender of the site.
	 *
	 * @param array $sender name, email, reply_to.
	 */
	public static function use_sender( array $sender ) {
		self::$explicit = self::clean( $sender );
	}

	/**
	 * Sets the sender of the designed WordPress email that is on its way. Reset for every email.
	 *
	 * @param array $sender name, email, reply_to.
	 */
	public static function use_design_sender( array $sender ) {
		self::$designed = self::clean( $sender );
	}

	/**
	 * One value of the sender chosen for this email, or an empty string.
	 *
	 * @param string $key name, email or reply_to.
	 * @return string
	 */
	private static function own( $key ) {
		$sender = self::$explicit ? self::$explicit : self::$designed;
		return isset( $sender[ $key ] ) ? $sender[ $key ] : '';
	}

	/**
	 * Keeps the values of a sender that can be used.
	 *
	 * @param array $sender Raw sender.
	 * @return array
	 */
	private static function clean( array $sender ) {
		$clean = array();
		$name  = isset( $sender['name'] ) ? trim( sanitize_text_field( (string) $sender['name'] ) ) : '';
		if ( '' !== $name ) {
			$clean['name'] = $name;
		}
		foreach ( array( 'email', 'reply_to' ) as $key ) {
			if ( isset( $sender[ $key ] ) && is_email( $sender[ $key ] ) ) {
				$clean[ $key ] = (string) $sender[ $key ];
			}
		}
		return $clean;
	}

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_filter( 'wp_mail_from', array( __CLASS__, 'from_email' ), 20 );
		add_filter( 'wp_mail_from_name', array( __CLASS__, 'from_name' ), 20 );
		add_filter( 'wp_mail', array( __CLASS__, 'reply_to' ), 20 );
	}

	/**
	 * Sender address.
	 *
	 * @param string $current Address chosen so far.
	 * @return string
	 */
	public static function from_email( $current ) {
		if ( '' !== self::own( 'email' ) ) {
			return self::own( 'email' );
		}
		$address = (string) Settings::get( 'from_email' );
		if ( '' === $address || ! is_email( $address ) ) {
			return $current;
		}
		if ( Settings::get( 'force_from' ) || 0 === strcasecmp( (string) $current, self::default_address() ) ) {
			return $address;
		}
		return $current;
	}

	/**
	 * Sender name.
	 *
	 * @param string $current Name chosen so far.
	 * @return string
	 */
	public static function from_name( $current ) {
		if ( '' !== self::own( 'name' ) ) {
			return self::own( 'name' );
		}
		$name = (string) Settings::get( 'from_name' );
		if ( '' === $name ) {
			return $current;
		}
		if ( Settings::get( 'force_from' ) || 'WordPress' === $current ) {
			return $name;
		}
		return $current;
	}

	/**
	 * Adds the reply address to emails that have none.
	 *
	 * @param array $args Arguments of wp_mail().
	 * @return array
	 */
	public static function reply_to( $args ) {
		$own     = self::own( 'reply_to' );
		$address = '' !== $own ? $own : (string) Settings::get( 'reply_to' );
		if ( '' === $address || ! is_array( $args ) ) {
			return $args;
		}

		$headers = isset( $args['headers'] ) ? $args['headers'] : array();
		$lines   = is_array( $headers ) ? $headers : explode( "\n", str_replace( "\r\n", "\n", (string) $headers ) );
		$clean   = array();
		foreach ( $lines as $line ) {
			$line = is_string( $line ) ? trim( $line ) : '';
			if ( 0 === stripos( $line, 'reply-to:' ) ) {
				if ( '' === $own ) {
					return $args;
				}
				continue;
			}
			if ( '' !== $line ) {
				$clean[] = $line;
			}
		}

		$clean[]         = 'Reply-To: ' . $address;
		$args['headers'] = $clean;
		return $args;
	}

	/**
	 * The address WordPress sends from when nothing else is set.
	 *
	 * @return string
	 */
	public static function default_address() {
		$host = strtolower( (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) );
		if ( 0 === strpos( $host, 'www.' ) ) {
			$host = substr( $host, 4 );
		}
		return 'wordpress@' . $host;
	}
}
