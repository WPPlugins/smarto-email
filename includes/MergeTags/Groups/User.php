<?php
/**
 * Merge tags about the person the email goes to.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\MergeTags\Groups;

use WP_User;
use WPSmarto\Email\MergeTags\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Name and email of the recipient, read from the "user" entry of the send data.
 */
class User {

	/**
	 * Registers the tags.
	 *
	 * @param Registry $registry Merge tag registry.
	 */
	public static function register( Registry $registry ) {
		$group = __( 'Recipient', 'smarto-email' );
		$tags  = array(
			'first_name'   => __( 'First name', 'smarto-email' ),
			'last_name'    => __( 'Last name', 'smarto-email' ),
			'display_name' => __( 'Display name', 'smarto-email' ),
			'user_email'   => __( 'Email address', 'smarto-email' ),
		);

		foreach ( $tags as $tag => $label ) {
			$registry->register(
				$tag,
				$label,
				$group,
				static function ( $data ) use ( $tag ) {
					$user = isset( $data['user'] ) && $data['user'] instanceof WP_User ? $data['user'] : null;
					if ( ! $user && isset( $data['subscriber'] ) && is_array( $data['subscriber'] ) ) {
						return self::of_subscriber( $data['subscriber'], $tag );
					}
					return $user ? (string) $user->get( $tag ) : '';
				}
			);
		}
	}

	/**
	 * Value of a tag for a newsletter subscriber, who has no account on the site.
	 *
	 * @param array  $person Subscriber.
	 * @param string $tag    Tag name.
	 * @return string
	 */
	private static function of_subscriber( array $person, $tag ) {
		$first = isset( $person['first_name'] ) ? (string) $person['first_name'] : '';
		$last  = isset( $person['last_name'] ) ? (string) $person['last_name'] : '';
		switch ( $tag ) {
			case 'first_name':
				return $first;
			case 'last_name':
				return $last;
			case 'display_name':
				return trim( $first . ' ' . $last );
			default:
				return isset( $person['email'] ) ? (string) $person['email'] : '';
		}
	}
}
