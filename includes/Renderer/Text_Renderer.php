<?php
/**
 * Turns a document into the plain text part of an email.
 *
 * @package WPSmarto\Email
 */

namespace WPSmarto\Email\Renderer;

use WPSmarto\Email\Blocks\Registry as Blocks;
use WPSmarto\Email\Document\Condition;
use WPSmarto\Email\Document\Sanitizer;
use WPSmarto\Email\MergeTags\Resolver;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every email goes out with a text part next to the HTML. Spam filters and text-only mail apps expect one.
 */
class Text_Renderer {

	/**
	 * Renders a document as text.
	 *
	 * @param array $document Email document.
	 * @param array $args     data (array for merge tags), preview (bool).
	 * @return string
	 */
	public static function render( $document, array $args = array() ) {
		$document = Sanitizer::sanitize( $document );
		$registry = Blocks::instance();
		$data     = isset( $args['data'] ) && is_array( $args['data'] ) ? $args['data'] : array();
		$resolver = new Resolver( $data, ! empty( $args['preview'] ), ! empty( $args['keep_tags'] ) );
		$ctx      = new Context( $document['settings'], $resolver, $data, ! empty( $args['preview'] ) );
		$parts    = array();
		$check    = empty( $args['preview'] ) && empty( $args['keep_tags'] );

		foreach ( $document['rows'] as $row ) {
			if ( 'desktop' === $row['hide'] || ( $check && ! Condition::passes( $row['condition'], $data ) ) ) {
				continue;
			}
			if ( $check ) {
				$row = Html_Renderer::passing( $row, $data );
			}
			foreach ( $row['columns'] as $column ) {
				foreach ( $column['blocks'] as $block ) {
					if ( 'desktop' === $block['hide'] ) {
						continue;
					}
					$type = $registry->get( $block['type'] );
					$text = $type ? trim( $type->render_text( $block['attrs'], $ctx ) ) : '';
					if ( '' !== $text ) {
						$parts[] = $text;
					}
				}
			}
		}

		return $resolver->resolve( implode( "\n\n", $parts ), Resolver::RAW );
	}
}
