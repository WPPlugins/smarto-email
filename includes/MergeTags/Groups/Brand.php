<?php
/**
 * Merge tags from the brand kit.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\MergeTags\Groups;

use WPSmarto\Email\Brand\Kit;
use WPSmarto\Email\MergeTags\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Company name and postal address.
 */
class Brand {

	/**
	 * Registers the tags.
	 *
	 * @param Registry $registry Merge tag registry.
	 */
	public static function register( Registry $registry ) {
		$group = __( 'Brand', 'smarto-email' );

		$registry->register(
			'company_name',
			__( 'Company name', 'smarto-email' ),
			$group,
			static function () {
				$kit = Kit::all();
				return '' !== $kit['company_name'] ? $kit['company_name'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
			}
		);
		$registry->register(
			'company_address',
			__( 'Company address', 'smarto-email' ),
			$group,
			static function () {
				$kit = Kit::all();
				return $kit['address'];
			},
			array( 'multiline' => true )
		);
	}
}
