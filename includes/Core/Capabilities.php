<?php
/**
 * The plugin's capability.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One capability guards every screen and REST route.
 */
class Capabilities {

	const MANAGE = 'smarto_email_manage';

	/**
	 * Gives the capability to administrators.
	 */
	public static function grant() {
		$role = get_role( 'administrator' );
		if ( $role && ! $role->has_cap( self::MANAGE ) ) {
			$role->add_cap( self::MANAGE );
		}
	}

	/**
	 * Whether the current user may manage emails.
	 *
	 * @return bool
	 */
	public static function can() {
		return current_user_can( self::MANAGE );
	}
}
