<?php
/**
 * The condition of a row.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Document;

use WPSmarto\Email\MergeTags\Registry;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A row can depend on a merge tag: it is sent only when the value of the tag fits.
 */
class Condition {

	const OPS = array( 'filled', 'empty', 'is', 'is_not', 'contains' );

	/**
	 * A condition that always passes.
	 *
	 * @return array
	 */
	public static function none() {
		return array(
			'tag'   => '',
			'op'    => 'filled',
			'value' => '',
		);
	}

	/**
	 * Rebuilds a condition from known keys.
	 *
	 * @param mixed $input Raw condition.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$clean = self::none();
		if ( ! is_array( $input ) ) {
			return $clean;
		}
		$tag = isset( $input['tag'] ) && is_string( $input['tag'] ) ? strtolower( trim( $input['tag'], " \t{}" ) ) : '';
		if ( preg_match( '/^[a-z0-9_]{1,60}$/', $tag ) ) {
			$clean['tag'] = $tag;
		}
		if ( isset( $input['op'] ) && in_array( $input['op'], self::OPS, true ) ) {
			$clean['op'] = $input['op'];
		}
		$clean['value'] = isset( $input['value'] ) ? sanitize_text_field( (string) $input['value'] ) : '';
		return $clean;
	}

	/**
	 * Whether the row is sent.
	 *
	 * @param array $condition Clean condition.
	 * @param array $data      Send data, the same the merge tags get.
	 * @return bool
	 */
	public static function passes( array $condition, array $data ) {
		if ( empty( $condition['tag'] ) ) {
			return true;
		}
		$registry = Registry::instance();
		$actual   = $registry->has( $condition['tag'] ) ? trim( (string) $registry->value( $condition['tag'], $data ) ) : '';
		$wanted   = trim( (string) $condition['value'] );

		switch ( $condition['op'] ) {
			case 'empty':
				return '' === $actual;
			case 'is':
				return 0 === strcasecmp( $actual, $wanted );
			case 'is_not':
				return 0 !== strcasecmp( $actual, $wanted );
			case 'contains':
				return '' !== $wanted && false !== stripos( $actual, $wanted );
		}
		return '' !== $actual;
	}
}
