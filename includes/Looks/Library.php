<?php
/**
 * The bundled color looks.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Looks;

use WPSmarto\Email\Document\Sanitizer;
use WPSmarto\Email\Document\Schema;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A look is one JSON file in data/looks: a name and a set of email colors.
 */
class Library {

	/**
	 * Loaded looks.
	 *
	 * @var array|null
	 */
	private static $looks = null;

	/**
	 * All looks in display order.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$looks ) {
			return self::$looks;
		}
		$looks = array();
		$files = glob( SMARTO_EMAIL_PATH . 'data/looks/*.json' );

		foreach ( $files ? $files : array() as $file ) {
			$data = wp_json_file_decode( $file, array( 'associative' => true ) );
			if ( ! is_array( $data ) || empty( $data['colors'] ) || ! is_array( $data['colors'] ) ) {
				continue;
			}
			$colors = Schema::colors();
			foreach ( $colors as $key => $default ) {
				$value = isset( $data['colors'][ $key ] ) ? Sanitizer::color( $data['colors'][ $key ] ) : '';
				if ( '' !== $value ) {
					$colors[ $key ] = $value;
				}
			}
			$looks[] = array(
				'slug'   => sanitize_key( basename( $file, '.json' ) ),
				'title'  => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '',
				'order'  => isset( $data['order'] ) ? (int) $data['order'] : 100,
				'colors' => $colors,
			);
		}

		usort(
			$looks,
			static function ( $a, $b ) {
				return $a['order'] - $b['order'];
			}
		);

		/**
		 * Filters the list of looks.
		 *
		 * @param array $looks Looks, each with slug, title, order and colors.
		 */
		self::$looks = (array) apply_filters( 'smarto_email_looks', $looks );
		return self::$looks;
	}

	/**
	 * Colors of one look, or null.
	 *
	 * @param string $slug Look slug.
	 * @return array|null
	 */
	public static function colors( $slug ) {
		foreach ( self::all() as $look ) {
			if ( $look['slug'] === $slug ) {
				return $look['colors'];
			}
		}
		return null;
	}
}
