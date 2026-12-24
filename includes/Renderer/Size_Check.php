<?php
/**
 * Measures the weight of a rendered email.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Renderer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gmail cuts off messages whose HTML is larger than about 102 KB.
 */
class Size_Check {

	const LIMIT = 104448;

	/**
	 * Size of the HTML and whether it passes the limit.
	 *
	 * @param string $html Rendered email.
	 * @return array
	 */
	public static function measure( $html ) {
		$bytes = strlen( $html );
		return array(
			'bytes' => $bytes,
			'limit' => self::LIMIT,
			'over'  => $bytes > self::LIMIT,
		);
	}
}
