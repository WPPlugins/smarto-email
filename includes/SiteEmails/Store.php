<?php
/**
 * Which site emails are switched on and which design each one uses.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\SiteEmails;

use WPSmarto\Email\Emails\Post_Type;
use WPSmarto\Email\Emails\Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One option holds the state: array( key => array( 'enabled' => bool, 'email_id' => int ) ).
 * Nothing is switched on until the site owner does it.
 */
class Store {

	const OPTION = 'smarto_email_site_emails';

	/**
	 * The saved state.
	 *
	 * @return array
	 */
	private static function all() {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Saves one entry.
	 *
	 * @param string $key   Type key.
	 * @param array  $entry Values to change.
	 */
	private static function save( $key, array $entry ) {
		$all         = self::all();
		$current     = isset( $all[ $key ] ) && is_array( $all[ $key ] ) ? $all[ $key ] : array();
		$all[ $key ] = array_merge(
			array(
				'enabled'  => false,
				'email_id' => 0,
			),
			$current,
			$entry
		);
		update_option( self::OPTION, $all, true );
	}

	/**
	 * Whether a site email uses our design.
	 *
	 * @param string $key Type key.
	 * @return bool
	 */
	public static function is_enabled( $key ) {
		$all = self::all();
		return ! empty( $all[ $key ]['enabled'] );
	}

	/**
	 * Keys of the site emails that are switched on.
	 *
	 * @return array
	 */
	public static function enabled_keys() {
		$keys = array();
		foreach ( self::all() as $key => $entry ) {
			if ( ! empty( $entry['enabled'] ) ) {
				$keys[] = (string) $key;
			}
		}
		return $keys;
	}

	/**
	 * Switches a site email on or off.
	 *
	 * @param string $key     Type key.
	 * @param bool   $enabled On or off.
	 */
	public static function set_enabled( $key, $enabled ) {
		self::save( $key, array( 'enabled' => (bool) $enabled ) );
	}

	/**
	 * The email that holds the edited design, or 0 when the starting design is in use.
	 *
	 * @param string $key Type key.
	 * @return int
	 */
	public static function email_id( $key ) {
		$all = self::all();
		$id  = isset( $all[ $key ]['email_id'] ) ? (int) $all[ $key ]['email_id'] : 0;
		return $id && Repository::find( $id ) ? $id : 0;
	}

	/**
	 * Links an email to a site email.
	 *
	 * @param string $key Type key.
	 * @param int    $id  Email id.
	 */
	public static function set_email_id( $key, $id ) {
		update_post_meta( (int) $id, Post_Type::META_SITE_KEY, $key );
		self::save( $key, array( 'email_id' => (int) $id ) );
	}

	/**
	 * Removes the edited design, so the starting design is used again.
	 *
	 * @param string $key Type key.
	 */
	public static function reset( $key ) {
		$id = self::email_id( $key );
		if ( $id ) {
			wp_delete_post( $id, true );
		}
		self::save( $key, array( 'email_id' => 0 ) );
	}

	/**
	 * The site email an email belongs to, or ''.
	 *
	 * @param int $id Email id.
	 * @return string
	 */
	public static function key_of_email( $id ) {
		$key = $id ? get_post_meta( (int) $id, Post_Type::META_SITE_KEY, true ) : '';
		return is_string( $key ) && Types::get( $key ) ? $key : '';
	}
}
