<?php
/**
 * The bundled starter templates.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Templates;

use WPSmarto\Email\Document\Sanitizer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A template is one JSON file in data/templates: a name, a subject and a document.
 */
class Library {

	/**
	 * Loaded templates.
	 *
	 * @var array|null
	 */
	private static $templates = null;

	/**
	 * All templates in display order.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null !== self::$templates ) {
			return self::$templates;
		}
		$templates = array();
		$files     = glob( SMARTO_EMAIL_PATH . 'data/templates/*.json' );

		foreach ( $files ? $files : array() as $file ) {
			$data = wp_json_file_decode( $file, array( 'associative' => true ) );
			if ( ! is_array( $data ) || empty( $data['document'] ) ) {
				continue;
			}
			$templates[] = array(
				'slug'        => sanitize_key( basename( $file, '.json' ) ),
				'title'       => isset( $data['title'] ) ? sanitize_text_field( $data['title'] ) : '',
				'category'    => isset( $data['category'] ) ? sanitize_text_field( $data['category'] ) : '',
				'description' => isset( $data['description'] ) ? sanitize_text_field( $data['description'] ) : '',
				'subject'     => isset( $data['subject'] ) ? sanitize_text_field( $data['subject'] ) : '',
				'order'       => isset( $data['order'] ) ? (int) $data['order'] : 100,
				'document'    => Sanitizer::sanitize( $data['document'] ),
			);
		}

		usort(
			$templates,
			static function ( $a, $b ) {
				return $a['order'] - $b['order'];
			}
		);

		/**
		 * Filters the list of starter templates.
		 *
		 * @param array $templates Templates, each with slug, title, category, description, subject, order and document.
		 */
		self::$templates = (array) apply_filters( 'smarto_email_templates', $templates );
		return self::$templates;
	}

	/**
	 * One template, or null.
	 *
	 * @param string $slug Template slug.
	 * @return array|null
	 */
	public static function get( $slug ) {
		if ( Own::is_slug( $slug ) ) {
			return Own::get( $slug );
		}
		foreach ( self::all() as $template ) {
			if ( $template['slug'] === $slug ) {
				return $template;
			}
		}
		return null;
	}
}
