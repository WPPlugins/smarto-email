<?php
/**
 * Merge tags about the site.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\MergeTags\Groups;

use WPSmarto\Email\MergeTags\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Site name, address, admin email and the year.
 */
class Site {

	/**
	 * Registers the tags.
	 *
	 * @param Registry $registry Merge tag registry.
	 */
	public static function register( Registry $registry ) {
		$group = __( 'Site', 'smarto-email' );

		$registry->register(
			'site_name',
			__( 'Site name', 'smarto-email' ),
			$group,
			static function () {
				return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
			}
		);
		$registry->register(
			'site_url',
			__( 'Site address', 'smarto-email' ),
			$group,
			static function () {
				return home_url( '/' );
			}
		);
		$registry->register(
			'admin_email',
			__( 'Admin email', 'smarto-email' ),
			$group,
			static function () {
				return get_option( 'admin_email' );
			}
		);
		$registry->register(
			'current_year',
			__( 'Current year', 'smarto-email' ),
			$group,
			static function () {
				return wp_date( 'Y' );
			}
		);
	}
}
